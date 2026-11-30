<?php
namespace Opencart\Catalog\Controller\Extension\Zippay\Payment;

use zipMoney\Model\CurrencyUtil;

/**
 * Zipmoney Payment Catalog Controller
 * OpenCart 4.1.0.3 Compatible
 */
class Zipmoney extends \Opencart\System\Engine\Controller {
	public function __construct($registry) {
		parent::__construct($registry);

		if (!class_exists('ZipmoneyUtil')) {
			require_once(DIR_EXTENSION . 'zippay/system/library/zipmoney_util.php');
		}

		\ZipmoneyUtil::initialMerchantApi($this->config);
	}

	public function index(): string {
		$this->load->language('extension/zippay/payment/zipmoney');

		$data['button_continue'] = $this->language->get('button_continue');
		$data['text_loading'] = $this->language->get('text_loading');

		$isItIframe = $this->config->get('payment_zipmoney_iframe_checkout');
		$data['iframe_checkout'] = $isItIframe == "2" ? 1: 0;
		$data['zip_mode'] = $this->config->get('payment_zipmoney_mode');
		$redirectUri = $this->url->link('extension/zippay/payment/zipmoney.complete', '', true);

		if ($data['zip_mode'] == 'sandbox') {
			$data['zip_public_key'] = $this->config->get('payment_zipmoney_sandbox_merchant_public_key');
		} else {
			$data['zip_public_key'] = $this->config->get('payment_zipmoney_live_merchant_public_key');
		}

		$data['checkout_uri'] = $this->url->link('extension/zippay/payment/zipmoney.checkout', '', true);
		$data['redirect_uri'] = $redirectUri;
		$data['cart_uri'] = $this->url->link('checkout/cart', '', true);
		$data['shop_checkout_uri'] = $this->url->link('checkout/checkout', '', true);

		return $this->load->view('extension/zippay/payment/zipmoney_confirm', $data);
	}

	public function checkout(): void {
		$this->load->model('extension/zippay/payment/zipmoney');
		$this->load->model('checkout/order');

		$order_id = $this->session->data['order_id'] ?? 0;
		$order_data = $order_id ? $this->model_checkout_order->getOrder($order_id) : null;

		// Payment link / mepayorder flow: session has order_id but cart may be empty
		$is_payment_link = ($order_id && $order_data && !$this->cart->hasProducts() && empty($this->session->data['vouchers']));

		if ($is_payment_link) {
			// Use order total for minimum check; skip cart checks
			$order_total = (float)$order_data['total'] * (float)$order_data['currency_value'];
			if ($this->config->get('payment_zipmoney_minimum_order_total') > $order_total) {
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode([
					'console_message' => 'Minimum order amount not met',
					'popup_message' => sprintf('Minimum order amount for Zip is %s', $this->currency->format($this->config->get('payment_zipmoney_minimum_order_total'), $this->session->data['currency'])),
					'api_error_message' => 'Minimum order total',
					'redirect_uri' => $this->url->link('checkout/checkout', '', true),
					'success' => false
				]));
				return;
			}
		} else {
			// Standard checkout: require cart and validate
			if ($this->config->get('payment_zipmoney_minimum_order_total') > $this->cart->getTotal()) {
				$this->failure(sprintf('Minimum order amount for zipMoney is %s!', $this->currency->format($this->config->get('payment_zipmoney_minimum_order_total'), $this->session->data['currency'])));
			}

			if ((!$this->cart->hasProducts() && empty($this->session->data['vouchers'])) || (!$this->cart->hasStock() && !$this->config->get('config_stock_checkout'))) {
				$this->response->redirect($this->url->link('checkout/cart'));
			}

			if (!$order_id || !$order_data) {
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode([
					'console_message' => 'Order ID not found in session',
					'popup_message' => 'Order information not found. Please try again.',
					'api_error_message' => 'Order ID missing',
					'redirect_uri' => $this->url->link('checkout/checkout', '', true),
					'success' => false
				]));
				return;
			}
		}

		$checkoutApi = $this->model_extension_zippay_payment_zipmoney->initCheckoutApi();

		$checkout = $this->model_extension_zippay_payment_zipmoney->createCheckout($order_data, $this->cart, $checkoutApi);

		$this->response->addHeader('Content-Type: application/json');

		if (empty($checkout) || !empty($checkout['error'])) {
			$error_message = is_array($checkout['error'] ?? '') ? json_encode($checkout['error']) : ($checkout['error'] ?? 'Unknown error occurred');

			$this->session->data['error_warning'] = $error_message;

			$popup_message = 'Unable to process payment with Zip. Please try again.';
			if (stripos($error_message, 'address') !== false || stripos($error_message, 'billing') !== false || stripos($error_message, 'shipping') !== false) {
				$popup_message = 'Zip requires valid billing and shipping addresses. Please ensure the order has complete address, city, postcode and country (e.g. AU).';
			}

			$this->response->setOutput(json_encode([
				'console_message' => $error_message,
				'popup_message' => $popup_message,
				'api_error_message' => $error_message,
				'redirect_uri' => $this->url->link('checkout/checkout', '', true),
				'success' => false
			]));
		} else {
			$redirectUri = $checkout['checkout']->getUri();
			$is_iframe_flow = $this->config->get('payment_zipmoney_iframe_checkout') == "1" ? 1:0;
			if ($is_iframe_flow == 1 && $this->session->data['currency'] == CurrencyUtil::CURRENCY_NZD) {
				$redirectUri = $checkout['checkout']->getUri() . '&embedded=true';
			}
			$this->response->setOutput(json_encode([
				'message' => 'Redirecting to zipMoney.',
				'redirect_uri' => $redirectUri,
				'success' => true,
				'checkout_id' => $checkout['checkout']->getId()
			]));
		}
	}

	public function addOrderHistory(): void {
		$requiredFields = [
			'order_id',
			'order_status_id',
			'comment'
		];

		if (empty($this->request->post)) {
			return;
		}

		foreach ($requiredFields as $requiredField) {
			if (empty($this->request->post[$requiredField])) {
				return;
			}
		}

		$user_id = isset($this->request->post['user_id']) ? (int)$this->request->post['user_id'] : 0;
		$notify = !empty($this->request->post['notify']);
		$override = $user_id > 0;

		$this->load->model('checkout/order');
		$this->model_checkout_order->addHistory(
			(int)$this->request->post['order_id'],
			(int)$this->request->post['order_status_id'],
			(string)$this->request->post['comment'],
			$notify,
			$override,
			$user_id
		);
	}

	/**
	 * Create charge
	 */
	public function complete(): void {
		$result = [
			'result' => false
		];

		//validate the parameters
		if (isset($_GET['result']) == false || isset($_GET['checkoutId']) == false) {
			$result['title'] = 'Invalid request';
			$result['content'] = 'There are some parameters missing in the request url.';
			$this->result($result);
			return;
		}

		$iframe = isset($_GET['iframe']) ? true : false;
		if ($iframe && $this->session->data['currency'] !== CurrencyUtil::CURRENCY_AUD) {
			$data['state'] = $_GET['result'];
			$data['checkoutId'] = $_GET['checkoutId'];
			$redirectUrl = $this->url->link('extension/zippay/payment/zipmoney.complete?result='.$_GET['result'].'&checkoutId='.$_GET['checkoutId'], '', true);
			$data['redirectUrl'] = $redirectUrl;
			$this->response->setOutput($this->load->view('extension/zippay/payment/zipmoney_iframe', $data));
			return;
		}

		$this->load->model('extension/zippay/payment/zipmoney');

		switch ($_GET['result']) {
			case 'approved':
				$chargeApi = $this->model_extension_zippay_payment_zipmoney->initChargeApi();
				$result = $this->model_extension_zippay_payment_zipmoney->createCharge($_GET['checkoutId'], $chargeApi);

				if ($result['success'] == true) {
					$this->response->redirect($this->url->link('checkout/success', '', true));
					return;
				} else {
					$result['title'] = 'Error';
					$result['content'] = $result['message'];
				}
				break;
			case 'referred':
				$this->response->redirect($this->url->link('checkout/success', '', true));
				$result['title'] = 'The payment is in referred state';
				$result['content'] = 'Your application is currently under review by zipMoney and will be processed very shortly. You can contact the customer care at customercare@zipmoney.com.au for any enquiries.';
				break;
			case 'declined':
				$this->response->redirect($this->url->link('checkout/cart', '', true));
				$result['title'] = 'The checkout is declined';
				$result['content'] = 'Your application has been declined by zipMoney. Please contact zipMoney for further information.';
				break;
			case 'cancelled':
				$this->response->redirect($this->url->link('checkout/cart', '', true));
				$result['title'] = 'The checkout has been cancelled';
				$result['content'] = 'The checkout has been cancelled.';
				break;
		}

		$this->result($result);
	}

	/**
	 * Display result
	 *
	 * @param array $values => array(
	 *                      'title' => '',
	 *                      'content' => ''
	 *                  )
	 */
	protected function result(array $values): void {
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$data['title'] = $values['title'];
		$data['content'] = $values['content'];

		$this->response->setOutput($this->load->view('extension/zippay/payment/zipmoney_result', $data));
	}

	/**
	 * Failure response
	 */
	protected function failure(string $message): void {
		$this->session->data['error_warning'] = $message;
		$this->response->redirect($this->url->link('checkout/cart'));
	}
}
