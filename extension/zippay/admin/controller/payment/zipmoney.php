<?php
namespace Opencart\Admin\Controller\Extension\Zippay\Payment;

/**
 * Zipmoney Payment Controller
 * OpenCart 4.1.0.3 Compatible
 */
class Zipmoney extends \Opencart\System\Engine\Controller {
	private array $error = [];

	/**
	 * Display settings form
	 */
	public function index(): void {
		if (!class_exists('ZipmoneyUtil')) {
			require_once(DIR_EXTENSION . 'zippay/system/library/zipmoney_util.php');
		}

		$this->load->language('extension/zippay/payment/zipmoney');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		$this->load->model('extension/zippay/payment/zipmoney');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			\ZipmoneyUtil::log($this->request->post);
			$this->model_setting_setting->editSetting('payment_zipmoney', $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true));
		}

		$data['heading_title'] = $this->language->get('heading_title');

		// Set the title keys
		$data_title_keys = [
			'text_title'
		];
		foreach ($data_title_keys as $data_title_key) {
			$data[$data_title_key] = $this->language->get($data_title_key);
		}

		// Set the values
		$data_value_keys = [
			'payment_zipmoney_status' => '0',
			'payment_zipmoney_title' => '<span data-zm-asset="checkouttitle" data-zm-widget="inline">Zip - Own it now pay later</span>',
			'payment_zipmoney_mode' => 'production',
			'payment_zipmoney_sandbox_merchant_public_key' => '',
			'payment_zipmoney_sandbox_merchant_private_key' => '',
			'payment_zipmoney_live_merchant_public_key' => '',
			'payment_zipmoney_live_merchant_private_key' => '',
			'payment_zipmoney_order_status_option' => '',
			'payment_zipmoney_charge_capture_option' => 1,
			'payment_zipmoney_log_message_level' => 1,
			'payment_zipmoney_iframe_checkout' => 1,
			'payment_zipmoney_minimum_order_total' => 1.0,
			'payment_zipmoney_sort_order' => 1
		];

		// Use a foreach loop to set the values
		foreach ($data_value_keys as $key => $value) {
			if (isset($this->request->post[$key])) {
				$data[$key] = $this->request->post[$key];
			} elseif ($this->config->get($key)) {
				$data[$key] = $this->config->get($key);
			} else {
				$data[$key] = $value;
			}
		}

		$this->load->model('localisation/order_status');
		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		// Set the error values for form validation
		$error_value_keys = [
			'error_zipmoney_sandbox_merchant_public_key',
			'error_zipmoney_sandbox_merchant_private_key',
			'error_zipmoney_live_merchant_public_key',
			'error_zipmoney_live_merchant_private_key',
			'error_warning'
		];
		foreach ($error_value_keys as $error_value_key) {
			$data[$error_value_key] = $this->error[$error_value_key] ?? '';
		}

		$data['text_edit'] = $this->language->get('text_edit');
		$data['button_cancel'] = $this->language->get('button_cancel');
		$data['button_save'] = $this->language->get('button_save');

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true),
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true),
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/zippay/payment/zipmoney', 'user_token=' . $this->session->data['user_token'], true),
		];

		$data['action'] = $this->url->link('extension/zippay/payment/zipmoney', 'user_token=' . $this->session->data['user_token'], true);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/zippay/payment/zipmoney', $data));
	}

	/**
	 * Install extension
	 */
	public function install(): void {
		$this->load->model('extension/zippay/payment/zipmoney');
		$this->model_extension_zippay_payment_zipmoney->install();
	}

	/**
	 * Uninstall extension
	 */
	public function uninstall(): void {
		$this->load->model('extension/zippay/payment/zipmoney');
		$this->model_extension_zippay_payment_zipmoney->uninstall();
	}

	/**
	 * Order info tab
	 */
	public function order(): string {
		if ($this->config->get('payment_zipmoney_status')) {
			$this->load->model('extension/zippay/payment/zipmoney');
			$this->load->model('sale/order');

			$order_id = $this->request->get['order_id'] ?? 0;

			$data = [];
			$data['transactions'] = $this->model_extension_zippay_payment_zipmoney->getTransactions($order_id);
			$data['available_refund_amount'] = $this->model_extension_zippay_payment_zipmoney->getOrderAvailableFund($order_id);

			$data['order_info'] = $this->model_sale_order->getOrder($order_id);

			$data['authorized_status_id'] = $this->model_extension_zippay_payment_zipmoney->getOrderAuthorizedStatusId($order_id);
			$data['processing_status_id'] = $this->config->get('payment_zipmoney_order_status_option');
		
			$data['refundable_status_ids'] = [0,11,35,16];

			// Use relative URLs so AJAX is same-origin and session/token are accepted (avoids 401)
			$data['user_token'] = $this->session->data['user_token'];
			$data['refund_url'] = $this->url->link('extension/zippay/payment/zipmoney.refund', 'user_token=' . $this->session->data['user_token'], false);
			$data['capture_url'] = $this->url->link('extension/zippay/payment/zipmoney.capture', 'user_token=' . $this->session->data['user_token'], false);
			$data['cancel_url'] = $this->url->link('extension/zippay/payment/zipmoney.cancel', 'user_token=' . $this->session->data['user_token'], false);

			return $this->load->view('extension/zippay/payment/zipmoney_order', $data);
		}

		return '';
	}

	/**
	 * Process refund
	 */
	public function refund(): void {
		$this->response->addHeader('Content-Type: application/json; charset=utf-8');

		$response = [
			'result' => false
		];

		// Check the required fields
		if (empty($this->request->post['order_id'])) {
			$response['message'] = 'ERROR: order id is not set';
		} elseif (!is_numeric($this->request->post['refund_amount']) || (float)$this->request->post['refund_amount'] <= 0) {
			$response['message'] = 'ERROR: Invalid refund amount';
		}

		if (!empty($response['message'])) {
			$this->response->setOutput(json_encode($response));
			return;
		}

		$this->load->model('extension/zippay/payment/zipmoney');

		$order_id = (int)$this->request->post['order_id'];
		$refund_amount = (float)$this->request->post['refund_amount'];
		$refund_reason = !empty($this->request->post['refund_reason']) ? (string)$this->request->post['refund_reason'] : 'No reason';
		$notify = !empty($this->request->post['zip_notify']);

		$refundApi = $this->model_extension_zippay_payment_zipmoney->initRefundApi();
		$result = $this->model_extension_zippay_payment_zipmoney->refund(
			$order_id,
			$refund_amount,
			$refund_reason,
			$refundApi,
			$notify
		);

		\ZipmoneyUtil::log($result);
		if (!empty($result['result'])) {
			$this->session->data['success'] = 'Zip refund completed successfully.';
		}
		$this->response->setOutput(json_encode($result));
	}

	/**
	 * Cancel payment
	 */
	public function cancel(): void {
		$response = [
			'result' => false
		];

		// Check the required fields
		if (empty($this->request->post['order_id'])) {
			$response['message'] = 'ERROR: order id is not set';
		}

		if (!empty($response['message'])) {
			$this->response->addHeader('Content-Type: application/json; charset=utf-8');
			$this->response->setOutput(json_encode($response));
			return;
		}
		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->load->model('extension/zippay/payment/zipmoney');
		$chargesApi = $this->model_extension_zippay_payment_zipmoney->initChargesApi();
		$result = $this->model_extension_zippay_payment_zipmoney->cancel(
			(int)$this->request->post['order_id'],
			$chargesApi
		);
		$this->response->setOutput(json_encode($result));
	}

	/**
	 * Capture payment
	 */
	public function capture(): void {
		$response = [
			'result' => false
		];

		// Check the required fields
		if (empty($this->request->post['order_id'])) {
			$response['message'] = 'ERROR: order id is not set';
		}

		if (!empty($response['message'])) {
			$this->response->setOutput(json_encode($response));
		} else {
			$this->load->model('extension/zippay/payment/zipmoney');

			$chargesApi = $this->model_extension_zippay_payment_zipmoney->initChargesApi();
			$result = $this->model_extension_zippay_payment_zipmoney->capture(
				$this->request->post['order_id'],
				$chargesApi
			);

			$this->response->setOutput(json_encode($result));
		}
	}

	/**
	 * Validate settings form
	 */
	protected function validate(): bool {
		$this->load->model('localisation/currency');

		if (!$this->user->hasPermission('modify', 'extension/zippay/payment/zipmoney')) {
			$this->error['warning'] = 'You do not have permissions to modify this module';
		}

		return !$this->error;
	}
}
