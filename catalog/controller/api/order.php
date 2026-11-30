<?php
namespace Opencart\Catalog\Controller\Api;
/**
 * Class Order
 *
 * Order API
 *
 * @package Opencart\Catalog\Controller\Api
 */
class Order extends \Opencart\System\Engine\Controller {

	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('api/order');

		if (isset($this->request->get['call'])) {
			$call = $this->request->get['call'];
		} else {
			$call = '';
		}

		// Allowed calls
		switch ($call) {
			case 'customer':
				$output = $this->setCustomer();
				break;
			case 'cart':
				$output = $this->getCart();
				break;
			case 'product_add':
				$output = $this->addProduct();
				break;
			case 'payment_address':
				$output = $this->setPaymentAddress();
				break;
			case 'shipping_address':
				$output = $this->setShippingAddress();
				break;
			case 'shipping_method':
				$output = $this->setShippingMethod();
				break;
			case 'shipping_methods':
				$output = $this->getShippingMethods();
				break;
			case 'payment_method':
				$output = $this->setPaymentMethod();
				break;
			case 'payment_methods':
				$output = $this->getPaymentMethods();
				break;
			case 'extension':
				$output = $this->extension();
				break;
			case 'affiliate':
				$output = $this->setAffiliate();
				break;
			case 'confirm':
				$output = $this->confirm();
				break;
			case 'history_add':
				$output = $this->addHistory();
				break;
			default:
				$output = ['error' => $this->language->get('error_call')]; // JSON error message if call not found
				break;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($output));
	}

	/**
	 * Set customer
	 *
	 * @return array
	 */
	protected function setCustomer(): array {
		return $this->load->controller('api/customer');
	}

	/**
	 * Set Payment Address
	 *
	 * @return array
	 */
	protected function setPaymentAddress(): array {
		return $this->load->controller('api/payment_address');
	}

	/**
	 * Set Shipping Address
	 *
	 * @return array
	 */
	protected function setShippingAddress(): array {
		$output = $this->load->controller('api/cart');

		if (isset($output['error'])) {
			return $output;
		}

		return $this->load->controller('api/shipping_address');
	}

	/**
	 * Get Shipping Methods
	 *
	 * @return array
	 */
	protected function getShippingMethods(): array {
		$this->load->controller('api/customer');

		$output = $this->load->controller('api/cart');

		if (isset($output['error'])) {
			return $output;
		}

		$this->load->controller('api/payment_address');
		$this->load->controller('api/shipping_address');

		return $this->load->controller('api/shipping_method.getShippingMethods');
	}

	/**
	 * Set Shipping Method
	 *
	 * @return array
	 */
	protected function setShippingMethod(): array {
		$this->load->controller('api/customer');

		$output = $this->load->controller('api/cart');

		if (isset($output['error'])) {
			return $output;
		}

		$this->load->controller('api/shipping_address');
		$this->load->controller('api/payment_address');

		$output = $this->load->controller('api/shipping_method');

		// Extension
		$this->load->model('setting/extension');

		$extensions = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($extensions as $extension) {
			$this->load->controller('extension/' . $extension['extension'] . '/api/' . $extension['code']);
		}

		$output['products'] = $this->load->controller('api/cart.getProducts');
		$output['totals'] = $this->load->controller('api/cart.getTotals');
		$output['shipping_required'] = $this->cart->hasShipping();

		return $output;
	}

	/**
	 * Get Payment Methods
	 *
	 * @return array
	 */
	protected function getPaymentMethods(): array {
		$this->load->controller('api/customer');

		$output = $this->load->controller('api/cart');

		if (isset($output['error'])) {
			return $output;
		}

		$this->load->controller('api/payment_address');
		$this->load->controller('api/shipping_address');
		$this->load->controller('api/shipping_method');

		return $this->load->controller('api/payment_method.getPaymentMethods');
	}

	/**
	 * Set Payment Method
	 *
	 * @return array
	 */
	protected function setPaymentMethod(): array {
		$this->load->controller('api/customer');

		$output = $this->load->controller('api/cart');

		if (isset($output['error'])) {
			return $output;
		}

		$this->load->controller('api/payment_address');
		$this->load->controller('api/shipping_address');
		$this->load->controller('api/shipping_method');

		$output = $this->load->controller('api/payment_method');

		// Extension
		$this->load->model('setting/extension');

		$extensions = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($extensions as $extension) {
			$this->load->controller('extension/' . $extension['extension'] . '/api/' . $extension['code']);
		}

		$output['products'] = $this->load->controller('api/cart.getProducts');
		$output['totals'] = $this->load->controller('api/cart.getTotals');
		$output['shipping_required'] = $this->cart->hasShipping();

		return $output;
	}

	/**
	 * Extension
	 *
	 * @return array
	 */
	protected function extension(): array {
		$this->load->controller('api/customer');
		$this->load->controller('api/cart');
		$this->load->controller('api/payment_address');
		$this->load->controller('api/shipping_address');
		$this->load->controller('api/shipping_method');
		$this->load->controller('api/payment_method');
		$this->load->controller('api/affiliate');

		if (isset($this->request->get['code'])) {
			$code = (string)$this->request->get['code'];
		} else {
			$code = '';
		}

		$output = [];

		// Extension
		$this->load->model('setting/extension');

		$extensions = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($extensions as $extension) {
			$result = $this->load->controller('extension/' . $extension['extension'] . '/api/' . $extension['code']);

			if (!$result instanceof \Exception && $extension['code'] == $code) {
				$output = $result;
			}
		}

		$output['products'] = $this->load->controller('api/cart.getProducts');
		$output['totals'] = $this->load->controller('api/cart.getTotals');
		$output['shipping_required'] = $this->cart->hasShipping();

		return $output;
	}

	/**
	 * Set Affiliate
	 *
	 * @return array
	 */
	protected function setAffiliate(): array {
		return $this->load->controller('api/affiliate');
	}

	/**
	 * Get Cart
	 *
	 * @return array
	 */
	protected function getCart(): array {
		$this->load->controller('api/customer');

		// If any errors at the cart level such as products don't exist then we want to return the error
		$output = $this->load->controller('api/cart');

		$this->load->controller('api/payment_address');
		$this->load->controller('api/shipping_address');

		// Extension
		$this->load->model('setting/extension');

		$extensions = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($extensions as $extension) {
			$this->load->controller('extension/' . $extension['extension'] . '/api/' . $extension['code']);
		}

		$this->load->controller('api/shipping_method');
		$this->load->controller('api/payment_method');

		$output['products'] = $this->load->controller('api/cart.getProducts');
		$output['totals'] = $this->load->controller('api/cart.getTotals');
		$output['shipping_required'] = $this->cart->hasShipping();

		return $output;
	}

	/**
	 * Add Product
	 *
	 * @return array
	 */
	protected function addProduct(): array {
		$this->load->controller('api/customer');

		$output = $this->load->controller('api/cart');

		if (isset($output['error'])) {
			return $output;
		}

		$this->load->controller('api/payment_address');
		$this->load->controller('api/shipping_address');

		$output = $this->load->controller('api/cart.addProduct');

		$this->load->controller('api/shipping_method');
		$this->load->controller('api/payment_method');

		// Extension
		$this->load->model('setting/extension');

		$extensions = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($extensions as $extension) {
			$this->load->controller('extension/' . $extension['extension'] . '/api/' . $extension['code']);
		}

		$output['products'] = $this->load->controller('api/cart.getProducts');
		$output['totals'] = $this->load->controller('api/cart.getTotals');
		$output['shipping_required'] = $this->cart->hasShipping();

		return $output;
	}

	/**
	 * Confirm Order
	 *
	 * @return array
	 */
	protected function confirm(): array {
		$this->load->controller('api/customer');

		// Validate cart has products and has stock.
		$output = $this->load->controller('api/cart');

		if (isset($output['error'])) {
			return $output;
		}

		$required = [
			'order_id'        => 0,
			'affiliate_id'    => 0,
			'comment'         => '',
			'leave_at_door'   => 0,
			'order_status_id' => 0
		];

		$post_info = $this->request->post + $required;

		$this->load->controller('api/payment_address');
		$this->load->controller('api/shipping_address');
		$this->load->controller('api/shipping_method');
		$this->load->controller('api/payment_method');
		$this->load->controller('api/affiliate');

		$this->load->language('api/order');

		$output = [];

		// 1. Validate customer data exists
		if (!isset($this->session->data['customer'])) {
			$output['error']['customer'] = $this->language->get('error_customer');
		}

		// 2. Validate cart has products.
		if (!$this->cart->hasProducts()) {
			$output['error']['product'] = $this->language->get('error_product');
		}

		// 3. Validate cart has products and has stock
		if ((!$this->cart->hasStock() && !$this->config->get('config_stock_checkout')) || !$this->cart->hasMinimum()) {
			$output['error']['product'] = $this->language->get('error_stock');
		}

		// 4. Validate payment address if required
		if ($this->config->get('config_checkout_payment_address') && !isset($this->session->data['payment_address'])) {
			$output['error']['payment_address'] = $this->language->get('error_payment_address');
		}

		// 5. Validate shipping address and method if required
		if ($this->cart->hasShipping()) {
			// Shipping Address
			if (!isset($this->session->data['shipping_address'])) {
				$output['error']['shipping_address'] = $this->language->get('error_shipping_address');
			}

			// Validate shipping method
			if (!isset($this->session->data['shipping_method'])) {
				$output['error']['shipping_method'] = $this->language->get('error_shipping_method');
			}
		} else {
			unset($this->session->data['shipping_address']);
			unset($this->session->data['shipping_method']);
		}

		// 6. Validate payment method
		if (!isset($this->session->data['payment_method'])) {
			$output['error']['payment_method'] = $this->language->get('error_payment_method');
		}

		// 7. Validate affiliate if set
		if (isset($thid->request->post['affiliate_id']) && !isset($this->session->data['affiliate_id'])) {
			$output['error']['affiliate'] = $this->language->get('error_affiliate');
		}

		// 8. Validate coupons, rewards
		$this->load->model('setting/extension');

		$extensions = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($extensions as $extension) {
			$result = $this->load->controller('extension/' . $extension['extension'] . '/api/' . $extension['code']);

			if (!$result instanceof \Exception && isset($result['error'])) {
				$this->load->language('extension/' . $extension['extension'] . '/api/' . $extension['code'], 'total');

				$output['error'][$extension['code']] = $this->language->get('total_error_confirm');
			}
		}

		if (!$output) {
			$order_data = [];

			// Store Details
			$order_data['invoice_prefix'] = $this->config->get('config_invoice_prefix');
			$order_data['subscription_id'] = 0;

			$order_data['store_id'] = $this->config->get('config_store_id');
			$order_data['store_name'] = $this->config->get('config_name');
			$order_data['store_url'] = $this->config->get('config_url');

			// Customer Details
			$order_data['customer_id'] = $this->session->data['customer']['customer_id'];
			$order_data['customer_group_id'] = $this->session->data['customer']['customer_group_id'];
			$order_data['firstname'] = $this->session->data['customer']['firstname'];
			$order_data['lastname'] = $this->session->data['customer']['lastname'];
			$order_data['email'] = $this->session->data['customer']['email'];
			$order_data['telephone'] = $this->session->data['customer']['telephone'];
			$order_data['custom_field'] = $this->session->data['customer']['custom_field'] ?? [];

			// Payment Details
			if (isset($this->session->data['payment_address'])) {
				$order_data['payment_address_id'] = $this->session->data['payment_address']['address_id'];
				$order_data['payment_firstname'] = $this->session->data['payment_address']['firstname'];
				$order_data['payment_lastname'] = $this->session->data['payment_address']['lastname'];
				$order_data['payment_company'] = $this->session->data['payment_address']['company'];
				$order_data['payment_address_1'] = $this->session->data['payment_address']['address_1'];
				$order_data['payment_address_2'] = $this->session->data['payment_address']['address_2'];
				$order_data['payment_city'] = $this->session->data['payment_address']['city'];
				$order_data['payment_postcode'] = $this->session->data['payment_address']['postcode'];
				$order_data['payment_zone'] = $this->session->data['payment_address']['zone'];
				$order_data['payment_zone_id'] = $this->session->data['payment_address']['zone_id'];
				$order_data['payment_country'] = $this->session->data['payment_address']['country'];
				$order_data['payment_country_id'] = $this->session->data['payment_address']['country_id'];
				$order_data['payment_address_format'] = $this->session->data['payment_address']['address_format'];
				$order_data['payment_custom_field'] = $this->session->data['payment_address']['custom_field'] ?? [];
			} else {
				$order_data['payment_address_id'] = 0;
				$order_data['payment_firstname'] = '';
				$order_data['payment_lastname'] = '';
				$order_data['payment_company'] = '';
				$order_data['payment_address_1'] = '';
				$order_data['payment_address_2'] = '';
				$order_data['payment_city'] = '';
				$order_data['payment_postcode'] = '';
				$order_data['payment_zone'] = '';
				$order_data['payment_zone_id'] = 0;
				$order_data['payment_country'] = '';
				$order_data['payment_country_id'] = 0;
				$order_data['payment_address_format'] = '';
				$order_data['payment_custom_field'] = [];
			}

			$order_data['payment_method'] = $this->session->data['payment_method'];

			// Shipping Details
			if ($this->cart->hasShipping()) {
				$order_data['shipping_address_id'] = $this->session->data['shipping_address']['address_id'];
				$order_data['shipping_firstname'] = $this->session->data['shipping_address']['firstname'];
				$order_data['shipping_lastname'] = $this->session->data['shipping_address']['lastname'];
				$order_data['shipping_company'] = $this->session->data['shipping_address']['company'];
				$order_data['shipping_address_1'] = $this->session->data['shipping_address']['address_1'];
				$order_data['shipping_address_2'] = $this->session->data['shipping_address']['address_2'];
				$order_data['shipping_city'] = $this->session->data['shipping_address']['city'];
				$order_data['shipping_postcode'] = $this->session->data['shipping_address']['postcode'];
				$order_data['shipping_zone'] = $this->session->data['shipping_address']['zone'];
				$order_data['shipping_zone_id'] = $this->session->data['shipping_address']['zone_id'];
				$order_data['shipping_country'] = $this->session->data['shipping_address']['country'];
				$order_data['shipping_country_id'] = $this->session->data['shipping_address']['country_id'];
				$order_data['shipping_address_format'] = $this->session->data['shipping_address']['address_format'];
				$order_data['shipping_custom_field'] = $this->session->data['shipping_address']['custom_field'] ?? [];

				$order_data['shipping_method'] = $this->session->data['shipping_method'];
			} else {
				$order_data['shipping_address_id'] = 0;
				$order_data['shipping_firstname'] = '';
				$order_data['shipping_lastname'] = '';
				$order_data['shipping_company'] = '';
				$order_data['shipping_address_1'] = '';
				$order_data['shipping_address_2'] = '';
				$order_data['shipping_city'] = '';
				$order_data['shipping_postcode'] = '';
				$order_data['shipping_zone'] = '';
				$order_data['shipping_zone_id'] = 0;
				$order_data['shipping_country'] = '';
				$order_data['shipping_country_id'] = 0;
				$order_data['shipping_address_format'] = '';
				$order_data['shipping_custom_field'] = [];

				$order_data['shipping_method'] = [];
			}

			$points = 0;

			// Products
			$order_data['products'] = [];

			$products = $this->cart->getProducts();

			foreach ($products as $product) {
				$subscription_data = [];

				if ($product['subscription']) {
					$subscription_data = [
						'trial_tax' => $this->tax->getTax($product['subscription']['trial_price'], $product['tax_class_id']),
						'tax'       => $this->tax->getTax($product['subscription']['price'], $product['tax_class_id'])
					] + $product['subscription'];
				}

				$order_data['products'][] = [
					'subscription' => $subscription_data,
					'tax'          => $this->tax->getTax($product['price'], $product['tax_class_id'])
				] + $product;

				$points += $product['reward'];
			}

			if (isset($post_info['comment'])) {
				$order_data['comment'] = (string)$post_info['comment'];
			} else {
				$order_data['comment'] = '';
			}

			$order_data['leave_at_door'] = !empty($post_info['leave_at_door']) ? 1 : 0;

			// Order Totals
			$totals = [];
			$taxes = $this->cart->getTaxes();
			$total = 0;

			// Cart
			$this->load->model('checkout/cart');

			($this->model_checkout_cart->getTotals)($totals, $taxes, $total);

			$total_data = [
				'totals' => $totals,
				'taxes'  => $taxes,
				'total'  => $total
			];

			$order_data = array_merge($order_data, $total_data);

			$order_data['affiliate_id'] = 0;
			$order_data['commission'] = 0;
			$order_data['marketing_id'] = 0;
			$order_data['tracking'] = '';

			if (isset($this->session->data['affiliate_id'])) {
				$subtotal = $this->cart->getSubTotal();

				// Affiliate
				$this->load->model('account/affiliate');

				$affiliate_info = $this->model_account_affiliate->getAffiliate($this->session->data['affiliate_id']);

				if ($affiliate_info) {
					$order_data['affiliate_id'] = $affiliate_info['customer_id'];
					$order_data['commission'] = ($subtotal / 100) * $affiliate_info['commission'];
					$order_data['tracking'] = $affiliate_info['tracking'];
				}
			}

			// We use session to store language code for API access
			$order_data['language_id'] = $this->config->get('config_language_id');
			$order_data['language_code'] = $this->config->get('config_language');

			$order_data['currency_id'] = $this->currency->getId($this->session->data['currency']);
			$order_data['currency_code'] = $this->session->data['currency'];
			$order_data['currency_value'] = $this->currency->getValue($this->session->data['currency']);

			$order_data['ip'] = oc_get_ip();

			if (!empty($this->request->server['HTTP_X_FORWARDED_FOR'])) {
				$order_data['forwarded_ip'] = $this->request->server['HTTP_X_FORWARDED_FOR'];
			} elseif (!empty($this->request->server['HTTP_CLIENT_IP'])) {
				$order_data['forwarded_ip'] = $this->request->server['HTTP_CLIENT_IP'];
			} else {
				$order_data['forwarded_ip'] = '';
			}

			if (isset($this->request->server['HTTP_USER_AGENT'])) {
				$order_data['user_agent'] = $this->request->server['HTTP_USER_AGENT'];
			} else {
				$order_data['user_agent'] = '';
			}

			if (isset($this->request->server['HTTP_ACCEPT_LANGUAGE'])) {
				$order_data['accept_language'] = $this->request->server['HTTP_ACCEPT_LANGUAGE'];
			} else {
				$order_data['accept_language'] = '';
			}

			if (isset($post_info['order_id'])) {
				$order_id = (int)$post_info['order_id'];
			} else {
				$order_id = 0;
			}

			// Order
			$this->load->model('checkout/order');

			if (!$order_id) {
				$order_id = $this->model_checkout_order->addOrder($order_data);

				// Set the order history only for new orders
				if (isset($this->request->post['order_status_id'])) {
					$order_status_id = (int)$this->request->post['order_status_id'];
				} else {
					$order_status_id = (int)$this->config->get('config_order_status_id');
				}

				$this->model_checkout_order->addHistory($order_id, $order_status_id);

				$this->logOrderUserActivity((int)($this->request->post['admin_id'] ?? 0), $order_id, 'add');
			} else {
				$order_info = $this->model_checkout_order->getOrder($order_id);

				if ($order_info) {
					$edit_summary = $this->buildOrderEditSummary($order_info, $order_data);
					$this->model_checkout_order->editOrder($order_id, $order_data);
					$this->logOrderUserActivity((int)($this->request->post['admin_id'] ?? 0), $order_id, 'edit', $edit_summary);
				}
			}

			$output['order_id'] = $order_id;

			// Set the order history
			// if (isset($post_info['order_status_id'])) {
			// 	$order_status_id = (int)$post_info['order_status_id'];
			// } else {
			// 	$order_status_id = (int)$this->config->get('config_order_status_id');
			// }

			// $this->model_checkout_order->addHistory($order_id, $order_status_id);

			$output['success'] = $this->language->get('text_success');

			$output['points'] = $points;

			if (isset($order_data['affiliate_id'])) {
				$output['commission'] = $this->currency->format($order_data['commission'], $this->config->get('config_currency'));
			}
		}

		$output['products'] = $this->load->controller('api/cart.getProducts');
		$output['totals'] = $this->load->controller('api/cart.getTotals');
		$output['shipping_required'] = $this->cart->hasShipping();

		return $output;
	}

	/**
	 * Add History
	 *
	 * @return array
	 */
	protected function addHistory(): array {
		$this->load->language('api/order');

		$output = [];

		// Add keys for missing post vars
		$required = [
			'order_id'                   => 0,
			'order_status_id'            => 0,
			'comment'                    => '',
			'notify'                     => 0,
			'user_id'                    => 0,
			'override'                   => 0,
			'confirm_reprocess_shippit'  => 0,
		];

		$post_info = $this->request->post + $required;

		$admin_user_id = (int)($post_info['admin_id'] ?? 0);
		if ($admin_user_id < 1) {
			$admin_user_id = (int)($post_info['user_id'] ?? 0);
		}

		// Order
		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder((int)$post_info['order_id']);

		if (!$order_info) {
			$output['error'] = $this->language->get('error_order');
		}

		if (!$output) {
			$refunded_order_status_id = 11;
			$refunded_block_target_status_ids = [2, 3, 5, 15, 28, 32];

			if ((int)$order_info['order_status_id'] === $refunded_order_status_id && in_array((int)$post_info['order_status_id'], $refunded_block_target_status_ids, true)) {
				$output['error'] = $this->language->get('error_refunded_status_transition');
			}
		}

		// Shippit duplicate guard: only for call=history_add (admin / API order edits). Checkout uses confirm()
		// and calls model_checkout_order->addHistory() directly — it never enters this method.
		if (!$output) {
			$processed_status_id = 15;
			if ((int)$post_info['order_status_id'] === $processed_status_id) {
				$confirm_reprocess = (int)$post_info['confirm_reprocess_shippit'] === 1;
				if ($this->model_checkout_order->orderHistoryHasShippitPush((int)$post_info['order_id']) && !$confirm_reprocess && !$this->internationalSplitHasPending($order_info)) {
					return [
						'confirm_shippit_reprocess' => true,
						'message'                   => $this->language->get('text_confirm_reprocess_shippit'),
					];
				}
			}
		}

		if (!$output) {
			$order_status_id = (int)$post_info['order_status_id'];
			$totals_confirm_error = $this->model_checkout_order->getTotalsConfirmError((int)$post_info['order_id'], $order_status_id);

			if ($totals_confirm_error !== '') {
				$output['error'] = $totals_confirm_error;
			}
		}

		if (!$output) {
			$valid_shipping_method = ['custom.cflat','shippit.EparcelInternational0','shippit.EparcelInternationalExpress0','shippit.EparcelExpress0','custom.ctollpriority', 'custom.cstartrackexpress', 'shippit.StarTrackPremium0'];
			$shipping_method = $order_info['shipping_method'] ?? [];
			$shipping_code = is_array($shipping_method) ? (string)($shipping_method['code'] ?? '') : '';
			$order_status_id = (int)$post_info['order_status_id'];
			// Admin-initiated status changes should not be silently overridden by anti-fraud.
			$override = (bool)$post_info['override'] || $admin_user_id > 0;
			$label_status_id = \Opencart\System\Library\ShippitLabel::ORDER_STATUS_PRINT_LABEL;

			if ($order_status_id === $label_status_id) {
				$order_id = (int)$post_info['order_id'];

				// Label already in history: sync order to status 45 without re-fetching from Shippit.
				if ($this->model_checkout_order->orderHistoryHasShippitLabel($order_id)) {
					$this->model_checkout_order->addHistory(
						$order_id,
						$order_status_id,
						trim((string)$post_info['comment']),
						(bool)$post_info['notify'],
						$override,
						$admin_user_id
					);
				} else {
					$label = $this->buildShippitLabelHistoryComment($order_id);
					if ($label['error'] !== '') {
						$output['error'] = $label['error'];
					} else {
						$comment = trim((string)$post_info['comment']);
						if ($comment !== '' && $label['comment'] !== '') {
							$comment .= "\n\n";
						}
						$comment .= $label['comment'];

						$this->model_checkout_order->addHistory(
							$order_id,
							$order_status_id,
							$comment,
							(bool)$post_info['notify'],
							$override,
							$admin_user_id
						);
					}
				}
			} elseif ($order_status_id === 15 && $shipping_code !== '' && in_array($shipping_code, $valid_shipping_method, true)) {
				$push = $this->shippit_order_push($order_status_id, $order_info, $admin_user_id);
				if (($push['error'] ?? '') !== '') {
					$output['error'] = htmlspecialchars((string)$push['error'], ENT_QUOTES, 'UTF-8');
				}
			} else {
				$this->model_checkout_order->addHistory(
					(int)$post_info['order_id'],
					$order_status_id,
					(string)$post_info['comment'],
					(bool)$post_info['notify'],
					$override,
					$admin_user_id
				);
			}

			if (!isset($output['error'])) {
				$output['success'] = $this->language->get('text_success');
			}
		}

		return $output;
	}

	public function convertToKilograms($weight, $unit) { 
	    // Convert the weight to kilograms based on the unit
	    switch ($unit) {
	        case 5:
	            // 1 pound = 0.453592 kilograms
	            return $weight * 0.453592;
	        case 6:
	            // 1 ounce = 0.0283495 kilograms
	            return $weight * 0.0283495;
	        case 2:
	            // 1 gram = 0.001 kilograms
	            return $weight * 0.001;
	        case 1:
	            // 1 kilogram = 1 kilogram
	            return $weight; // No conversion needed if it's already in kilograms
	    }
	}


	/**
	 * @param array<string, mixed> $order_info
	 *
	 * @return array{error: string}
	 */
	protected function shippit_order_push($order_status_id, $order_info, $user_id): array {
	
		$this->load->model('checkout/order');
		$this->load->model('catalog/product');
	
		$ordered_products = array();
		$ordered_product_attributes = array();
		$weight = 0;
		$ean = '';
		$dangerous_goods = [];
		foreach($order_info['products'] as $product){
			
			$product_details = $this->model_catalog_product->getspecialProduct($product['product_id']);
			
			$weight_converted	= $this->convertToKilograms($product_details['weight'],$product_details['weight_class_id']);
			
			$weight = $weight + ($product['quantity'] * $weight_converted);
			$ean = $this->model_catalog_product->getProductEan($product['product_id']);
			$dangerous_goods = $this->model_catalog_product->dangerousGoodsExists($product['product_id']);


			if($dangerous_goods['dangerous_good']){
				$dg_description = $this->model_checkout_order->getDangerousGoodsClassDescription($dangerous_goods['dangerous_good_id']);
				$dg_values = explode(':', $dg_description);
				if(isset($dg_values[0])){
					$dgcode = trim(str_replace( array( 'Class '), '', $dg_values[0]));
				}

				
				if(isset($dg_values[1])){
					$dg_code_desc = $dg_values[1];
				}

				$ordered_products[] = array(
					'price' => $product['price'],
					'quantity'  => $product['quantity'],
					'packed'  => (int)$product['quantity'],
					'title'  => $product['name'],
					'sku'  => $ean,
					'product_line_id'  => $product['product_id'],
					'dangerous_goods_code' =>  $dgcode,
					'dangerous_goods_text' =>  $dg_code_desc,
					'dangerous_goods_class' => $dgcode,
				);

				$dangerous_goods_code = $dgcode;
				$dangerous_goods_text = $dg_code_desc;
				$dangerous_goods_class = $dgcode;
			}else{
				$ordered_products[] = array(
					'price' => $product['price'],
					'quantity'  => $product['quantity'],
					'packed'  => (int)$product['quantity'],
					'title'  => $product['name'],
					'sku'  => $ean,
					'product_line_id'  => $product['product_id'],
				);
			}
			
		}

		$courier_delivery_instructions = trim(strip_tags((string)($order_info['comment'] ?? '')));
		$courier_delivery_instructions = preg_replace('/\s+/u', ' ', $courier_delivery_instructions);
		$courier_delivery_instructions = trim($courier_delivery_instructions);
		$description = '';

		


		
		if(isset($dangerous_goods_code)){
			$ordered_product_attributes[] = array(
					'qty' => 1,
					'weight'  => $weight,
					'dangerous_goods_code' =>  $dangerous_goods_code,
					'dangerous_goods_text' =>  $dangerous_goods_text,
					'dangerous_goods_class' => $dangerous_goods_class,
			);	
		}else{
			$ordered_product_attributes[] = array(
					'qty' => 1,
					'weight'  => $weight,
			);	
		}

		
		$leave = $order_info['leave_at_door'] ?? '0';
		$auth_to_leave = ($leave === '1' || $leave === 1 || $leave === 'Y') ? 'Yes' : 'No';


		$shipping_method = $order_info['shipping_method'] ?? [];
		if (!is_array($shipping_method)) {
			$shipping_method = [];
		}

		$shippingmethod = (string)($shipping_method['name'] ?? '');
		$shippingcode = (string)($shipping_method['code'] ?? '');
		$shipping_courier_allocation = "";
		
		$shipping_courier = "Express";
		if($shippingcode == "shippit.EparcelInternational0"){
			$shipping_courier = "International";
			$shipping_courier_allocation = "EparcelInternational";
		} else if($shippingcode == "shippit.EparcelInternationalExpress0"){
			$shipping_courier = "International";
			$shipping_courier_allocation = "EparcelInternationalExpress";
		} else if($shippingcode == "shippit.EparcelExpress0"){
			$shipping_courier = "Express";
			$shipping_courier_allocation = "EparcelExpress";
		} else if($shippingcode == "custom.ctollpriority"){
			$shipping_courier = "Express";
			$shipping_courier_allocation = "TollPriority";
		} else if($shippingcode == "shippit.StarTrackPremium0" || $shippingcode == "custom.cstartrackexpress"){
			$shipping_courier = "Express";
			$shipping_courier_allocation = "StarTrackPremium";
		} else if($shippingcode == "custom.cflat"){
			$shipping_courier = "Standard";
			$shipping_courier_allocation = "Eparcel";
		}

		// Shippit customs goods description for international eParcel
		if (
			$shippingcode === 'shippit.EparcelInternational0'
			|| $shippingcode === 'shippit.EparcelInternationalExpress0'
			|| $shipping_courier_allocation === 'EparcelInternational'
			|| $shipping_courier_allocation === 'EparcelInternationalExpress'
		) {
			$description = 'General Goods';
		}

		$api_key = $this->config->get('shipping_shippit_api');
		$environment = $this->config->get('shipping_shippit_environment');
		if($environment){
			$envi = 'https://app.shippit.com/api/3/orders';
			$envi_tracking = 'https://app.shippit.com/tracking/';
		}else{
			$envi = 'https://app.staging.shippit.com/api/3/orders';
			$envi_tracking = 'https://app.staging.shippit.com/tracking/';
		}
		

		$post_payload = [
			'order' => [
				'courier_type' => $shipping_courier,
				'courier_allocation' => $shipping_courier_allocation,
				'delivery_address' => trim(($order_info['shipping_address_1'] ?? '') . ' ' . ($order_info['shipping_address_2'] ?? '')),
				'delivery_company' => (string)($order_info['shipping_company'] ?? ''),
				'delivery_postcode' => (string)($order_info['shipping_postcode'] ?? ''),
				'delivery_state' => (string)($order_info['shipping_zone_code'] ?? ''),
				'delivery_country_code' => (string)($order_info['shipping_iso_code_2'] ?? ''),
				'delivery_suburb' => (string)($order_info['shipping_city'] ?? ''),
				'authority_to_leave' => $auth_to_leave,
				'retailer_invoice' => (string)(int)($order_info['order_id'] ?? 0),
				'receiver_name' => trim(($order_info['shipping_firstname'] ?? '') . ' ' . ($order_info['shipping_lastname'] ?? '')),
				'receiver_contact_number' => (string)($order_info['telephone'] ?? ''),
				'description' => $description,
				'delivery_instructions' => $courier_delivery_instructions,
				'parcel_attributes' => $ordered_product_attributes,
				'product_attributes' => $ordered_products,
				'user_attributes' => [
					'email' => (string)($order_info['email'] ?? ''),
					'first_name' => (string)($order_info['firstname'] ?? ''),
					'last_name' => (string)($order_info['lastname'] ?? ''),
				],
			],
		];

		if (\Opencart\System\Library\ShippitInternationalSplit::isInternationalCode($shippingcode)) {
			\Opencart\System\Library\ShippitInternationalSplit::applyConfig($this->config);
			$split = $this->dispatchInternationalSplit(
				(int)($order_info['order_id'] ?? 0),
				$this->buildInternationalSplitLines($order_info),
				$post_payload,
				$envi,
				$envi_tracking,
				(string)$api_key,
				(int)$order_status_id,
				(int)$user_id
			);

			if (!empty($split['handled'])) {
				return ['error' => (string)($split['error'] ?? '')];
			}
		}

		$curl = curl_init();

		curl_setopt_array($curl, array(
		CURLOPT_URL => $envi,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => 0,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => 'POST',
		CURLOPT_POSTFIELDS => json_encode($post_payload),
			CURLOPT_HTTPHEADER => array(
				'Content-Type: application/json',
				'Authorization: Bearer '.$api_key,
			),
		));

		$response = curl_exec($curl);
		curl_close($curl);
		
		if ($response) {
			$response_parts = json_decode($response, true);
			$log = new \Opencart\System\Library\Log('shippit.log');
			if (isset($response_parts['error'])) {
				$error = $response_parts['error'];
				$log->write('PUSH ERROR: ' . $error);
			} else {	
				$log->write('PUSH ORDER: ' . $response);
				$tracking_number = (string)$response_parts['response']['tracking_number'];
				$tracking_https = $envi_tracking . $tracking_number;
				$comment = 'Order has been pushed to Shippit. | Shippit ID:<a target="_blank" href="' . $tracking_https . '">' . $tracking_number . '</a>';
				$admin_user_id = (int)$user_id;
				$this->model_checkout_order->addHistory(
					$order_info['order_id'],
					$order_status_id,
					$comment,
					false,
					$admin_user_id > 0,
					$admin_user_id
				);
			}
		}

		return ['error' => ''];
	}

	/**
	 * Website international orders only. A single parcel that fits the limits keeps the existing payload.
	 *
	 * @param array<int, array<string, mixed>> $lines
	 * @param array<string, mixed> $post_payload
	 *
	 * @return array{handled: bool, error: string}
	 */
	private function dispatchInternationalSplit(int $order_id, array $lines, array $post_payload, string $envi, string $envi_tracking, string $api_key, int $order_status_id, int $user_id): array {
		$plan = \Opencart\System\Library\ShippitInternationalSplit::plan($order_id, $lines);

		if (empty($plan['ok'])) {
			$message = (string)$plan['message'];
			$this->recordInternationalSplitNote($order_id, $order_status_id, $user_id, \Opencart\System\Library\ShippitInternationalSplit::blockComment(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')));

			return ['handled' => true, 'error' => $message];
		}

		if (empty($plan['split'])) {
			return ['handled' => false, 'error' => ''];
		}

		$pushed = \Opencart\System\Library\ShippitInternationalSplit::parsePushComments($this->shippitOrderHistoryComments($order_id));
		if (!empty($pushed['legacy'])) {
			return ['handled' => true, 'error' => 'This order was already sent to Shippit as one shipment, so it was not split again.'];
		}

		$pending = \Opencart\System\Library\ShippitInternationalSplit::pendingParcels($plan, $pushed);
		if ($pending === []) {
			return ['handled' => true, 'error' => ''];
		}

		foreach ($pending as $parcel) {
			$payload = $post_payload;
			$payload['order']['retailer_invoice'] = (string)$parcel['reference'];
			$payload['order']['parcel_attributes'] = \Opencart\System\Library\ShippitInternationalSplit::parcelAttributes($parcel);
			$payload['order']['product_attributes'] = $parcel['products'];
			if (trim((string)($payload['order']['description'] ?? '')) === '') {
				$payload['order']['description'] = 'General Goods';
			}

			$result = $this->postShippitOrder($envi, $api_key, $payload);
			if (empty($result['ok'])) {
				$message = 'Parcel ' . $parcel['reference'] . ' was not accepted by Shippit. ' . $result['error'];
				$this->recordInternationalSplitNote($order_id, $order_status_id, $user_id, \Opencart\System\Library\ShippitInternationalSplit::blockComment(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')));

				return ['handled' => true, 'error' => $message];
			}

			$comment = \Opencart\System\Library\ShippitInternationalSplit::pushComment(
				(string)$parcel['reference'],
				$envi_tracking . $result['tracking_number'],
				$result['tracking_number']
			);
			$this->model_checkout_order->addHistory($order_id, $order_status_id, $comment, false, $user_id > 0, $user_id);
		}

		return ['handled' => true, 'error' => ''];
	}

	/**
	 * @param array<string, mixed> $order_info
	 */
	private function internationalSplitHasPending(array $order_info): bool {
		$shipping_method = $order_info['shipping_method'] ?? [];
		$shipping_code = is_array($shipping_method) ? (string)($shipping_method['code'] ?? '') : '';
		if (!\Opencart\System\Library\ShippitInternationalSplit::isInternationalCode($shipping_code)) {
			return false;
		}

		\Opencart\System\Library\ShippitInternationalSplit::applyConfig($this->config);
		$order_id = (int)($order_info['order_id'] ?? 0);
		$plan = \Opencart\System\Library\ShippitInternationalSplit::plan($order_id, $this->buildInternationalSplitLines($order_info));
		$pushed = \Opencart\System\Library\ShippitInternationalSplit::parsePushComments($this->shippitOrderHistoryComments($order_id));

		return \Opencart\System\Library\ShippitInternationalSplit::pendingParcels($plan, $pushed) !== [];
	}

	/**
	 * @param array<string, mixed> $order_info
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function buildInternationalSplitLines(array $order_info): array {
		$this->load->model('catalog/product');
		$this->load->model('checkout/order');

		$lines = [];
		foreach ($order_info['products'] ?? [] as $product) {
			if (!is_array($product)) {
				continue;
			}

			$product_id = (int)($product['product_id'] ?? 0);
			$details = $product_id > 0 ? $this->model_catalog_product->getspecialProduct($product_id) : [];
			if (!is_array($details)) {
				$details = [];
			}

			$unit = [
				'price'           => $product['price'] ?? 0,
				'quantity'        => 1,
				'packed'          => 1,
				'title'           => (string)($product['name'] ?? ''),
				'sku'             => $product_id > 0 ? $this->model_catalog_product->getProductEan($product_id) : '',
				'product_line_id' => $product_id,
			];

			if ($product_id > 0) {
				$dangerous_goods = $this->model_catalog_product->dangerousGoodsExists($product_id);
				if (!empty($dangerous_goods['dangerous_good'])) {
					$dg_description = (string)$this->model_checkout_order->getDangerousGoodsClassDescription((int)($dangerous_goods['dangerous_good_id'] ?? 0));
					$dg_values = explode(':', $dg_description);
					$dgcode = isset($dg_values[0]) ? trim(str_replace(['Class '], '', $dg_values[0])) : '';
					$dg_text = (string)($dg_values[1] ?? '');
					$unit['dangerous_goods_code'] = $dgcode;
					$unit['dangerous_goods_text'] = $dg_text;
					$unit['dangerous_goods_class'] = $dgcode;
				}
			}

			$length_class_id = (int)($details['length_class_id'] ?? 1);
			$lines[] = [
				'title'      => (string)($product['name'] ?? ''),
				'quantity'   => (int)($product['quantity'] ?? 0),
				'weight_kg'  => \Opencart\System\Library\ShippitInternationalSplit::toKilograms((float)($details['weight'] ?? 0), (int)($details['weight_class_id'] ?? 1)),
				'length_cm'  => \Opencart\System\Library\ShippitInternationalSplit::toCentimetres((float)($details['length'] ?? 0), $length_class_id),
				'width_cm'   => \Opencart\System\Library\ShippitInternationalSplit::toCentimetres((float)($details['width'] ?? 0), $length_class_id),
				'height_cm'  => \Opencart\System\Library\ShippitInternationalSplit::toCentimetres((float)($details['height'] ?? 0), $length_class_id),
				'product'    => $unit,
			];
		}

		return $lines;
	}

	/**
	 * @return array<int, string>
	 */
	private function shippitOrderHistoryComments(int $order_id): array {
		$query = $this->db->query("SELECT `comment` FROM `" . DB_PREFIX . "order_history` WHERE `order_id` = '" . (int)$order_id . "' ORDER BY `order_history_id` ASC");
		$comments = [];

		foreach ($query->rows as $row) {
			$comments[] = (string)($row['comment'] ?? '');
		}

		return $comments;
	}

	private function recordInternationalSplitNote(int $order_id, int $order_status_id, int $user_id, string $comment): void {
		foreach ($this->shippitOrderHistoryComments($order_id) as $existing) {
			if (trim($existing) === trim($comment)) {
				return;
			}
		}

		$this->load->model('checkout/order');
		$this->model_checkout_order->addHistory($order_id, $order_status_id, $comment, false, $user_id > 0, $user_id);
	}

	/**
	 * @param array<string, mixed> $payload
	 *
	 * @return array{ok: bool, error: string, tracking_number: string}
	 */
	private function postShippitOrder(string $url, string $api_key, array $payload): array {
		$body = json_encode($payload);
		if ($body === false) {
			return ['ok' => false, 'error' => 'Could not encode the Shippit request.', 'tracking_number' => ''];
		}

		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING       => '',
			CURLOPT_MAXREDIRS      => 10,
			CURLOPT_TIMEOUT        => 60,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST  => 'POST',
			CURLOPT_POSTFIELDS     => $body,
			CURLOPT_HTTPHEADER     => [
				'Content-Type: application/json',
				'Authorization: Bearer ' . $api_key,
			],
		]);

		$response = curl_exec($curl);
		$curl_error = curl_error($curl);
		curl_close($curl);

		$log = new \Opencart\System\Library\Log('shippit.log');
		if ($response === false || $response === '') {
			$log->write('PUSH ERROR: ' . $curl_error);

			return ['ok' => false, 'error' => $curl_error !== '' ? $curl_error : 'Shippit did not respond.', 'tracking_number' => ''];
		}

		$decoded = json_decode((string)$response, true);
		if (!is_array($decoded)) {
			$log->write('PUSH ERROR: invalid JSON');

			return ['ok' => false, 'error' => 'Shippit returned an invalid response.', 'tracking_number' => ''];
		}

		if (isset($decoded['error'])) {
			$error = $decoded['error'];
			$error = is_scalar($error) ? (string)$error : (string)json_encode($error);
			$log->write('PUSH ERROR: ' . $error);

			return ['ok' => false, 'error' => $error, 'tracking_number' => ''];
		}

		$tracking = trim((string)($decoded['response']['tracking_number'] ?? ''));
		if ($tracking === '') {
			$log->write('PUSH ERROR: missing tracking_number');

			return ['ok' => false, 'error' => 'Shippit did not return a tracking number.', 'tracking_number' => ''];
		}

		$log->write('PUSH ORDER: ' . (string)$response);

		return ['ok' => true, 'error' => '', 'tracking_number' => $tracking];
	}

	/**
	 * Confirm order in Shippit and build a single order-history comment (status 45).
	 *
	 * @return array{error: string, comment: string}
	 */
	protected function buildShippitLabelHistoryComment(int $order_id): array {
		$order_id = (int)$order_id;
		if ($order_id < 1) {
			return ['error' => $this->language->get('error_shippit_label_order'), 'comment' => ''];
		}

		$tracking_number = $this->model_checkout_order->getShippitTrackingNumberFromHistory($order_id);
		if ($tracking_number === '') {
			return ['error' => $this->language->get('error_shippit_label_no_tracking'), 'comment' => ''];
		}

		$label = new \Opencart\System\Library\ShippitLabel($this->registry);
		$label_result = $label->fetchLabel($tracking_number);
		if (empty($label_result['ok'])) {
			$message = trim((string)($label_result['message'] ?? ''));

			return [
				'error'   => $message !== '' ? $message : $this->language->get('error_shippit_label_failed'),
				'comment' => '',
			];
		}

		return [
			'error'   => '',
			'comment' => $label->buildHistoryComment((string)$label_result['label_url']),
		];
	}

	/**
	 * Build a short summary of what changed in an order edit (for user activity report model column).
	 *
	 * @param array $order_info Existing order (from getOrder)
	 * @param array $order_data New order data being saved
	 * @return string Edit details summary
	 */
	protected function buildOrderEditSummary(array $order_info, array $order_data): string {
		$parts = [];
		$max_len = 250;

		$old_products = $order_info['products'] ?? [];
		$new_products = $order_data['products'] ?? [];
		$old_by_key = [];
		foreach ($old_products as $p) {
			$key = (int)$p['product_id'];
			if (!isset($old_by_key[$key])) {
				$old_by_key[$key] = ['qty' => 0, 'model' => $p['model'] ?? $p['name'] ?? ''];
			}
			$old_by_key[$key]['qty'] += (int)($p['quantity'] ?? 0);
		}
		$new_by_key = [];
		foreach ($new_products as $p) {
			$key = (int)$p['product_id'];
			if (!isset($new_by_key[$key])) {
				$new_by_key[$key] = ['qty' => 0, 'model' => $p['model'] ?? $p['name'] ?? ''];
			}
			$new_by_key[$key]['qty'] += (int)($p['quantity'] ?? 0);
		}
		$added = [];
		$removed = [];
		$qty_changes = [];
		foreach ($new_by_key as $pid => $new_p) {
			$model = $new_p['model'] ?: 'PID' . $pid;
			if (!isset($old_by_key[$pid])) {
				$added[] = $model . ($new_p['qty'] > 1 ? ' x' . $new_p['qty'] : '');
			} else {
				$old_qty = $old_by_key[$pid]['qty'];
				if ($old_qty != $new_p['qty']) {
					$qty_changes[] = $model . ' ' . $old_qty . '→' . $new_p['qty'];
				}
			}
		}
		foreach ($old_by_key as $pid => $old_p) {
			if (!isset($new_by_key[$pid])) {
				$removed[] = ($old_p['model'] ?: 'PID' . $pid);
			}
		}
		if (!empty($added)) {
			$parts[] = 'Added: ' . implode(', ', array_slice($added, 0, 5));
		}
		if (!empty($removed)) {
			$parts[] = 'Removed: ' . implode(', ', array_slice($removed, 0, 5));
		}
		if (!empty($qty_changes)) {
			$parts[] = 'Qty: ' . implode('; ', array_slice($qty_changes, 0, 3));
		}

		$cust = [
			trim(($order_info['firstname'] ?? '') . ' ' . ($order_info['lastname'] ?? '')),
			$order_info['email'] ?? '',
			$order_info['telephone'] ?? ''
		];
		$cust_new = [
			trim(($order_data['firstname'] ?? '') . ' ' . ($order_data['lastname'] ?? '')),
			$order_data['email'] ?? '',
			$order_data['telephone'] ?? ''
		];
		if ($cust !== $cust_new) {
			$parts[] = 'Customer';
		}

		$pay_old = trim(($order_info['payment_address_1'] ?? '') . ($order_info['payment_city'] ?? ''));
		$pay_new = trim(($order_data['payment_firstname'] ?? '') . ($order_data['payment_address_1'] ?? '') . ($order_data['payment_city'] ?? ''));
		if ($pay_old !== $pay_new) {
			$parts[] = 'Payment addr';
		}
		$ship_old = trim(($order_info['shipping_address_1'] ?? '') . ($order_info['shipping_city'] ?? ''));
		$ship_new = trim(($order_data['shipping_firstname'] ?? '') . ($order_data['shipping_address_1'] ?? '') . ($order_data['shipping_city'] ?? ''));
		if ($ship_old !== $ship_new) {
			$parts[] = 'Shipping addr';
		}

		$old_status = (int)($order_info['order_status_id'] ?? 0);
		$new_status = (int)($this->request->post['order_status_id'] ?? $order_data['order_status_id'] ?? 0);
		if ($new_status && $old_status != $new_status) {
			$parts[] = 'Status ' . $old_status . '→' . $new_status;
		}

		$comment_old = trim($order_info['comment'] ?? '');
		$comment_new = trim($order_data['comment'] ?? '');
		if ($comment_old !== $comment_new) {
			$parts[] = 'Comment';
		}

		$summary = implode('. ', $parts);
		if (strlen($summary) > $max_len) {
			$summary = substr($summary, 0, $max_len - 3) . '…';
		}
		return $summary ?: 'Details updated';
	}

	/**
	 * Log admin user activity when adding or editing an order via Sale > Order (order info).
	 *
	 * @param int $admin_user_id Admin user ID
	 * @param int $order_id Order ID
	 * @param string $action 'add' or 'edit'
	 * @param string $model_detail Optional edit summary (stored in user_activity.model)
	 */
	protected function logOrderUserActivity(int $admin_user_id, int $order_id, string $action, string $model_detail = ''): void {
		if (!$admin_user_id || !$this->config->get('module_useractivity_status')) {
			return;
		}
		$users = (array)$this->config->get('module_useractivity_users');
		if (empty($users) || !in_array($admin_user_id, array_map('intval', $users), true)) {
			return;
		}
		$label = $action === 'add' ? 'Order Add' : 'Order Edit';
		$ip = $this->request->server['REMOTE_ADDR'] ?? '';
		$data = [
			'user_id' => $admin_user_id,
			'item'    => 'order',
			'label'   => $label,
			'name'    => 'Order #' . $order_id,
			'item_id' => $order_id,
			'ip'      => $ip
		];
		if ($model_detail !== '') {
			$data['model'] = $model_detail;
		}
		$this->load->model('extension/useractivity/module/useractivity');
		$this->model_extension_useractivity_module_useractivity->addActivity($data);
	}
}
