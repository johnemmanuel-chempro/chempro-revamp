<?php
namespace Opencart\Catalog\Controller\Extension\Mequickordereditor\Api;
use \Opencart\System\Helper as Helper;
class Order extends \Opencart\System\Engine\Controller {
	use AddressDecode;

	public function add() {
		$this->load->language('api/order');

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {

			$this->decodeCustomerPostFields();
			$this->decodeAddressPostFields('payment');
			$this->decodeAddressPostFields('shipping');

			// Sync customer data from POST to session so the latest form values are always saved
			if (isset($this->request->post['firstname']) && isset($this->request->post['lastname']) && isset($this->session->data['customer'])) {
				$this->session->data['customer']['firstname']         = $this->request->post['firstname'];
				$this->session->data['customer']['lastname']          = $this->request->post['lastname'];
				$this->session->data['customer']['email']             = isset($this->request->post['email']) ? $this->request->post['email'] : $this->session->data['customer']['email'];
				$this->session->data['customer']['telephone']         = isset($this->request->post['telephone']) ? $this->request->post['telephone'] : $this->session->data['customer']['telephone'];
				$this->session->data['customer']['customer_group_id'] = isset($this->request->post['customer_group_id']) ? $this->request->post['customer_group_id'] : $this->session->data['customer']['customer_group_id'];
				if (isset($this->request->post['customer_id'])) {
					$this->session->data['customer']['customer_id'] = $this->request->post['customer_id'];
				}
			}

			// Payment Method
			if (!$json && !empty($this->request->post['payment_method'])) {
				if (empty($this->session->data['payment_methods'])) {
					$json['error']['payment_method'] = $this->language->get('error_no_payment');
				} elseif (!isset($this->session->data['payment_methods'][$this->request->post['payment_method']])) {
					$json['error']['payment_method'] = $this->language->get('error_payment_method');
				}

				if (!$json) {
					$this->session->data['payment_method'] = $this->session->data['payment_methods'][$this->request->post['payment_method']];
				}
			}

			if (!isset($this->session->data['payment_method'])) {
				$json['error']['payment_method'] = $this->language->get('error_payment_method');
			}

			// Shipping
			if ($this->cart->hasShipping()) {
				// Shipping Method
				if (!$json && !empty($this->request->post['shipping_method'])) {
					if (empty($this->session->data['shipping_methods'])) {
						$json['error']['shipping_method'] = $this->language->get('error_no_shipping');
					} else {
						$shipping = explode('.', $this->request->post['shipping_method']);

						if (!isset($shipping[0]) || !isset($shipping[1]) || !isset($this->session->data['shipping_methods'][$shipping[0]]['quote'][$shipping[1]])) {
							$json['error']['shipping_method'] = $this->language->get('error_shipping_method');
						}
					}

					if (!$json) {
						$this->session->data['shipping_method'] = $this->session->data['shipping_methods'][$shipping[0]]['quote'][$shipping[1]];
					}
				}

				// Shipping Method
				if (!isset($this->session->data['shipping_method'])) {
					$json['error']['shipping_method'] = $this->language->get('error_shipping_method');
				}
				
				// Shipping Address
				if (!isset($this->session->data['shipping_address'])) {
					$json['error']['shipping_address'] = $this->language->get('error_shipping_address');
				}
			} else {
				unset($this->session->data['shipping_address']);
				unset($this->session->data['shipping_method']);
				unset($this->session->data['shipping_methods']);
			}
			
			// Payment Address
			if (!isset($this->session->data['payment_address'])) {
				$json['error']['payment_address'] = $this->language->get('error_payment_address');
			}

			// Cart
			if ((!$this->cart->hasProducts() && empty($this->session->data['vouchers'])) || (!$this->cart->hasStock() && !$this->config->get('module_me_quick_order_setting_allow_outofstock'))) {
				$json['error']['product'] = $this->language->get('error_stock');
			}
			
			if ((!$this->cart->hasProducts() && empty($this->session->data['vouchers']))) {
				$json['error']['product'] = 'Shipping Cart is Empty';
			}

			// Validate minimum quantity requirements.
			$products = $this->cart->getProducts();

			foreach ($products as $product) {
				$product_total = 0;

				foreach ($products as $product_2) {
					if ($product_2['product_id'] == $product['product_id']) {
						$product_total += $product_2['quantity'];
					}
				}

				if ($product['minimum'] > $product_total) {
					$json['error']['product'] = sprintf($this->language->get('error_minimum'), $product['name'], $product['minimum']);

					break;
				}
			}
			
			// Customer
			if (!isset($this->session->data['customer'])) {
				$json['error']['customer'] = $this->language->get('error_customer');
			}

			if (!$json) {
				$json['success'] = $this->language->get('text_success');

				$this->decodeCustomerSession();
				$this->decodeAddressSession('payment_address');
				$this->decodeAddressSession('shipping_address');
				
				$order_data = array();

				// Store Details
				$order_data['invoice_prefix'] = $this->config->get('config_invoice_prefix');
				$order_data['store_id'] = $this->config->get('config_store_id');
				$order_data['store_name'] = $this->config->get('config_name');
				$order_data['store_url'] = $this->config->get('config_url');
				$order_data['subscription_id'] = 0;

				// Customer Details
				$order_data['customer_id'] = $this->session->data['customer']['customer_id'];
				$order_data['customer_group_id'] = $this->session->data['customer']['customer_group_id'];
				$order_data['firstname'] = $this->session->data['customer']['firstname'];
				$order_data['lastname'] = $this->session->data['customer']['lastname'];
				$order_data['email'] = $this->session->data['customer']['email'];
				$order_data['telephone'] = $this->session->data['customer']['telephone'];
				$order_data['custom_field'] = $this->session->data['customer']['custom_field'];

				// Payment Details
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
				$order_data['payment_custom_field'] = (isset($this->session->data['payment_address']['custom_field']) ? $this->session->data['payment_address']['custom_field'] : array());

				if (isset($this->session->data['payment_method'])) {
					$order_data['payment_method'] = $this->session->data['payment_method'];
				} else {
					$order_data['payment_method'] = '';
				}

				if (isset($this->session->data['payment_method']['code'])) {
					$order_data['payment_code'] = $this->session->data['payment_method']['code'];
				} else {
					$order_data['payment_code'] = '';
				}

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
					$order_data['shipping_custom_field'] = (isset($this->session->data['shipping_address']['custom_field']) ? $this->session->data['shipping_address']['custom_field'] : array());

					if (isset($this->session->data['shipping_method'])) {
						$order_data['shipping_method'] = $this->session->data['shipping_method'];
					} else {
						$order_data['shipping_method'] = '';
					}

					if (isset($this->session->data['shipping_method']['code'])) {
						$order_data['shipping_code'] = $this->session->data['shipping_method']['code'];
					} else {
						$order_data['shipping_code'] = '';
					}
				} else {
					$order_data['shipping_address_id'] = '';
					$order_data['shipping_firstname'] = '';
					$order_data['shipping_lastname'] = '';
					$order_data['shipping_company'] = '';
					$order_data['shipping_address_1'] = '';
					$order_data['shipping_address_2'] = '';
					$order_data['shipping_city'] = '';
					$order_data['shipping_postcode'] = '';
					$order_data['shipping_zone'] = '';
					$order_data['shipping_zone_id'] = '';
					$order_data['shipping_country'] = '';
					$order_data['shipping_country_id'] = '';
					$order_data['shipping_address_format'] = '';
					$order_data['shipping_custom_field'] = array();
					$order_data['shipping_method'] = '';
					$order_data['shipping_code'] = '';
				}

				// Products
				$order_data['products'] = array();

				foreach ($this->cart->getProducts() as $product) {
					$option_data = array();

					foreach ($product['option'] as $option) {
						$option_data[] = array(
							'product_option_id'       => $option['product_option_id'],
							'product_option_value_id' => $option['product_option_value_id'],
							'option_id'               => $option['option_id'],
							'option_value_id'         => $option['option_value_id'],
							'name'                    => $option['name'],
							'value'                   => $option['value'],
							'type'                    => $option['type']
						);
					}

					$subscription_data = [];

					if ($product['subscription']) {
						$subscription_data = [
							'subscription_plan_id' => $product['subscription']['subscription_plan_id'],
							'name'                 => $product['subscription']['name'],
							'trial_price'          => $product['subscription']['trial_price'],
							'trial_tax'            => $this->tax->getTax($product['subscription']['trial_price'], $product['tax_class_id']),
							'trial_frequency'      => $product['subscription']['trial_frequency'],
							'trial_cycle'          => $product['subscription']['trial_cycle'],
							'trial_duration'       => $product['subscription']['trial_duration'],
							'trial_remaining'      => $product['subscription']['trial_remaining'],
							'trial_status'         => $product['subscription']['trial_status'],
							'price'                => $product['subscription']['price'],
							'tax'                  => $this->tax->getTax($product['subscription']['price'], $product['tax_class_id']),
							'frequency'            => $product['subscription']['frequency'],
							'cycle'                => $product['subscription']['cycle'],
							'duration'             => $product['subscription']['duration']
						];
					}

					$order_data['products'][] = array(
						'product_id' => $product['product_id'],
						'master_id' => $product['master_id'],
						'name'       => $product['name'],
						'model'      => $product['model'],
						'option'     => $option_data,
						'subscription' => $subscription_data,
						'download'   => $product['download'],
						'quantity'   => $product['quantity'],
						'subtract'   => $product['subtract'],
						'price'      => $product['price'],
						'total'      => $product['total'],
						'tax'        => $this->tax->getTax($product['price'], $product['tax_class_id']),
						'reward'     => $product['reward']
					);
				}

				// Gift Voucher
				$order_data['vouchers'] = array();

				if (!empty($this->session->data['vouchers'])) {
					foreach ($this->session->data['vouchers'] as $voucher) {
						$order_data['vouchers'][] = array(
							'description'      => $voucher['description'],
							'code'             => token(10),
							'to_name'          => $voucher['to_name'],
							'to_email'         => $voucher['to_email'],
							'from_name'        => $voucher['from_name'],
							'from_email'       => $voucher['from_email'],
							'voucher_theme_id' => $voucher['voucher_theme_id'],
							'message'          => $voucher['message'],
							'amount'           => $voucher['amount']
						);
					}
				}

				// Order Totals
				$totals = [];
				$taxes = $this->cart->getTaxes();
				$total = 0;

				$this->load->model('checkout/cart');

				($this->model_checkout_cart->getTotals)($totals, $taxes, $total);

				$total_data = [
					'totals' => $totals,
					'taxes'  => $taxes,
					'total'  => $total
				];

				$order_data = array_merge($order_data, $total_data);

				if (isset($this->request->post['comment'])) {
					$order_data['comment'] = $this->request->post['comment'];
				} else {
					$order_data['comment'] = '';
				}

				if (isset($this->request->post['affiliate_id']) && isset($this->session->data['tracking'])) {
					$subtotal = $this->cart->getSubTotal();

					if ($this->config->get('config_affiliate_status')) {
						$this->load->model('account/affiliate');

						$affiliate_info = $this->model_account_affiliate->getAffiliateByTracking($this->session->data['tracking']);

						if ($affiliate_info) {
							$order_data['affiliate_id'] = $affiliate_info['customer_id'];
							$order_data['commission'] = ($subtotal / 100) * $affiliate_info['commission'];
							$order_data['tracking'] = $this->session->data['tracking'];
						}
					}

					// Marketing
					$order_data['marketing_id'] = 0;
					$order_data['tracking'] = '';
				} else {
					$order_data['affiliate_id'] = 0;
					$order_data['commission'] = 0;
					$order_data['marketing_id'] = 0;
					$order_data['tracking'] = '';
				}

				$order_data['language_id'] = $this->config->get('config_language_id');
				$order_data['language_code'] = $this->config->get('config_language');
				$order_data['currency_id'] = $this->currency->getId($this->session->data['currency']);
				$order_data['currency_code'] = $this->session->data['currency'];
				$order_data['currency_value'] = $this->currency->getValue($this->session->data['currency']);
				$order_data['ip'] = $this->request->server['REMOTE_ADDR'];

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

				$this->load->model('checkout/order');

				$order_data = $this->decodeOrderData($order_data);

				$json['order_id'] = $this->model_checkout_order->addOrder($order_data);

				// Set the order history
				if (isset($this->request->post['order_status_id'])) {
					$order_status_id = $this->request->post['order_status_id'];
				} else {
					$order_status_id = $this->config->get('config_order_status_id');
				}

				/* Code changed on 25-03-2023 start */
				if($this->config->get('module_me_quick_order_setting_plstatus')){
				if (isset($this->request->get['plink'])) {
					$plvalidity = $this->config->get('module_me_quick_order_setting_plvalidity');

					$code = 'pl_'.rand(10000,100000);
					
					$statdate = date('Y-m-d'); 
					
					if($plvalidity){
						$end_date = date('Y-m-d', strtotime($statdate. ' + '.$plvalidity.' days')); 
					}else{
						$end_date = date('Y-m-d', strtotime($statdate. ' + 30 days')); 
					}

					$this->db->query("INSERT INTO " . DB_PREFIX . "me_payorder SET order_id = '" . (int)$json['order_id'] . "', code = '" . $this->db->escape($code) . "', code_expire = '" . $end_date . "'");

					$json['paymentlink'] = HTTP_CATALOG.'index.php?route=extension/mequickordereditor/mepayorder&code='.base64_encode($code);
				}
				}
				/* Code changed on 25-03-2023 end */
				
				/* Code changed on 20-11-2022 start */
				if(isset($this->session->data['me_custom_total'])){
					$this->db->query("DELETE FROM " . DB_PREFIX . "me_quick_order_total WHERE order_id = '" . (int)$json['order_id'] . "'");
					foreach($this->session->data['me_custom_total'] as $custom_total){
						$this->db->query("INSERT INTO " . DB_PREFIX . "me_quick_order_total SET name = '" . $this->db->escape($custom_total['title']) . "', discount = '" . (float)$custom_total['amt'] . "', type = '" . $this->db->escape($custom_total['type']) . "',dtype = '" . $this->db->escape($custom_total['dtype']) . "', order_id = '" . (int)$json['order_id'] . "',tax_class_id = '" . (int)$custom_total['tax_class_id'] . "'");
					}
				}
				/* Code changed on 20-11-2022 end */
				if(isset($this->session->data['custom_shipping_price'])){
					$this->db->query("UPDATE `" . DB_PREFIX . "order` SET custom_shipping_price = '" . (float)$this->session->data['custom_shipping_price'] . "' WHERE order_id = '" . (int)$json['order_id'] . "'");
				}
				// Only send email when notify_customer_1 is selected; do not send when notify_customer_0 is checked
				$notify = (isset($this->request->post['notify_customer']) && $this->request->post['notify_customer'] === 'notify_customer_1');
				$this->model_checkout_order->addHistory($json['order_id'], $order_status_id, $order_data['comment'], $notify);
				if (!empty($this->request->post['admin_id'])) {
					$this->model_checkout_order->addHistoryUserID($json['order_id'], $order_status_id, (int)$this->request->post['admin_id']);
				}

				$this->logQuickOrderUserActivity((int)$this->request->post['admin_id'], $json['order_id'], 'add');

				// clear cart and all order-related session data since the order has been saved
				$this->load->model('extension/mequickordereditor/me_quick_order');
				$this->model_extension_mequickordereditor_me_quick_order->deleteoldcarts();
				$this->cart->clear();

				unset($this->session->data['customer']);
				unset($this->session->data['shipping_address']);
				unset($this->session->data['shipping_methods']);
				unset($this->session->data['shipping_method']);
				unset($this->session->data['payment_address']);
				unset($this->session->data['payment_methods']);
				unset($this->session->data['payment_method']);
				unset($this->session->data['coupon']);
				unset($this->session->data['voucher']);
				unset($this->session->data['vouchers']);
				unset($this->session->data['reward']);
				unset($this->session->data['credit']);
				unset($this->session->data['custom_shipping_price']);
				unset($this->session->data['me_custom_total']);
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function getqty(){
		foreach ($this->cart->getProducts() as $product) {
			if ($product['quantity'] < 0) {
				return false;
			}
		}
		
		return true;
	}

	public function edit() {
		$this->load->language('api/order');

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error'] = $this->language->get('error_permission');
		//} else {
			$this->load->model('checkout/order');

			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$order_info = $this->model_checkout_order->getOrder($order_id);

			if ($order_info) {

				$this->decodeCustomerPostFields();
				$this->decodeAddressPostFields('payment');
				$this->decodeAddressPostFields('shipping');

				// Sync customer data from POST to session so the latest form values are always saved
				if (isset($this->request->post['firstname']) && isset($this->request->post['lastname']) && isset($this->session->data['customer'])) {
					$this->session->data['customer']['firstname']         = $this->request->post['firstname'];
					$this->session->data['customer']['lastname']          = $this->request->post['lastname'];
					$this->session->data['customer']['email']             = isset($this->request->post['email']) ? $this->request->post['email'] : $this->session->data['customer']['email'];
					$this->session->data['customer']['telephone']         = isset($this->request->post['telephone']) ? $this->request->post['telephone'] : $this->session->data['customer']['telephone'];
					$this->session->data['customer']['customer_group_id'] = isset($this->request->post['customer_group_id']) ? $this->request->post['customer_group_id'] : $this->session->data['customer']['customer_group_id'];
					if (isset($this->request->post['customer_id'])) {
						$this->session->data['customer']['customer_id'] = $this->request->post['customer_id'];
					}
				}

				// Payment Method
				if (!$json && !empty($this->request->post['payment_method'])) {
					if (empty($this->session->data['payment_methods'])) {
						$json['error']['payment_method'] = $this->language->get('error_no_payment');
					} elseif (!isset($this->session->data['payment_methods'][$this->request->post['payment_method']])) {
						$json['error']['payment_method'] = $this->language->get('error_payment_method');
					}

					if (!$json) {
						$this->session->data['payment_method'] = $this->session->data['payment_methods'][$this->request->post['payment_method']];
					}
				}

				if (!isset($this->session->data['payment_method'])) {
					$json['error']['payment_method'] = $this->language->get('error_payment_method');
				}

				// Shipping
				if ($this->cart->hasShipping()) {
					// Shipping Method
					if (!$json && !empty($this->request->post['shipping_method'])) {
						if (empty($this->session->data['shipping_methods'])) {
							$json['error']['shipping_method'] = $this->language->get('error_no_shipping');
						} else {
							$shipping = explode('.', $this->request->post['shipping_method']);

							if (!isset($shipping[0]) || !isset($shipping[1]) || !isset($this->session->data['shipping_methods'][$shipping[0]]['quote'][$shipping[1]])) {
								$json['error']['shipping_method'] = $this->language->get('error_shipping_method');
							}
						}

						if (!$json) {
							$this->session->data['shipping_method'] = $this->session->data['shipping_methods'][$shipping[0]]['quote'][$shipping[1]];
						}
					}

					// Shipping Method
					if (!isset($this->session->data['shipping_method'])) {
						$json['error']['shipping_method'] = $this->language->get('error_shipping_method');
					}
					
					// Shipping Address
					if (!isset($this->session->data['shipping_address'])) {
						$json['error']['shipping_address'] = $this->language->get('error_shipping_address');
					}
				} else {
					unset($this->session->data['shipping_address']);
					unset($this->session->data['shipping_method']);
					unset($this->session->data['shipping_methods']);
				}
				
				// Payment Address
				if (!isset($this->session->data['payment_address'])) {
					$json['error']['payment_address'] = $this->language->get('error_payment_address');
				}

				// Cart
				if ((!$this->cart->hasProducts() && empty($this->session->data['vouchers'])) || (!$this->cart->hasStock() && !$this->config->get('module_me_quick_order_setting_allow_outofstock'))) {
					if (!$this->getqty()) {
						$json['error']['product'] = $this->language->get('error_stock');
					}
				}
				
				if ((!$this->cart->hasProducts() && empty($this->session->data['vouchers']))) {
					$json['error']['product'] = 'Shipping Cart is Empty';
				}

				// Validate minimum quantity requirements.
				$products = $this->cart->getProducts();

				foreach ($products as $product) {
					$product_total = 0;

					foreach ($products as $product_2) {
						if ($product_2['product_id'] == $product['product_id']) {
							$product_total += $product_2['quantity'];
						}
					}

					if ($product['minimum'] > $product_total) {
						$json['error']['product'] = sprintf($this->language->get('error_minimum'), $product['name'], $product['minimum']);

						break;
					}
				}
				
				// Customer
				if (!isset($this->session->data['customer'])) {
					$json['error']['customer'] = $this->language->get('error_customer');
				}

				if (!$json) {
					$json['success'] = $this->language->get('text_success');
					if($order_id){
						$json['order_id'] = $order_id;
					}

					$this->decodeCustomerSession();
					$this->decodeAddressSession('payment_address');
					$this->decodeAddressSession('shipping_address');
					
					$order_data = array();

					// Store Details
					$order_data['invoice_prefix'] = $this->config->get('config_invoice_prefix');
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
					$order_data['custom_field'] = $this->session->data['customer']['custom_field'];

					// Payment Details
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
					$order_data['payment_custom_field'] = $this->session->data['payment_address']['custom_field'];

					if (isset($this->session->data['payment_method'])) {
						$order_data['payment_method'] = $this->session->data['payment_method'];
					} else {
						$order_data['payment_method'] = '';
					}

					if (isset($this->session->data['payment_method']['code'])) {
						$order_data['payment_code'] = $this->session->data['payment_method']['code'];
					} else {
						$order_data['payment_code'] = '';
					}

					// Shipping Details
					if ($this->cart->hasShipping()) {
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
						$order_data['shipping_custom_field'] = $this->session->data['shipping_address']['custom_field'];

						if (isset($this->session->data['shipping_method'])) {
							$order_data['shipping_method'] = $this->session->data['shipping_method'];
						} else {
							$order_data['shipping_method'] = '';
						}

						if (isset($this->session->data['shipping_method']['code'])) {
							$order_data['shipping_code'] = $this->session->data['shipping_method']['code'];
						} else {
							$order_data['shipping_code'] = '';
						}
					} else {
						$order_data['shipping_firstname'] = '';
						$order_data['shipping_lastname'] = '';
						$order_data['shipping_company'] = '';
						$order_data['shipping_address_1'] = '';
						$order_data['shipping_address_2'] = '';
						$order_data['shipping_city'] = '';
						$order_data['shipping_postcode'] = '';
						$order_data['shipping_zone'] = '';
						$order_data['shipping_zone_id'] = '';
						$order_data['shipping_country'] = '';
						$order_data['shipping_country_id'] = '';
						$order_data['shipping_address_format'] = '';
						$order_data['shipping_custom_field'] = array();
						$order_data['shipping_method'] = '';
						$order_data['shipping_code'] = '';
					}

					// Products
					$order_data['products'] = array();

					foreach ($this->cart->getProducts() as $product) {
						$option_data = array();

						foreach ($product['option'] as $option) {
							$option_data[] = array(
								'product_option_id'       => $option['product_option_id'],
								'product_option_value_id' => $option['product_option_value_id'],
								'option_id'               => $option['option_id'],
								'option_value_id'         => $option['option_value_id'],
								'name'                    => $option['name'],
								'value'                   => $option['value'],
								'type'                    => $option['type']
							);
						}

						$subscription_data = [];

						if ($product['subscription']) {
							$subscription_data = [
								'subscription_plan_id' => $product['subscription']['subscription_plan_id'],
								'name'                 => $product['subscription']['name'],
								'trial_price'          => $product['subscription']['trial_price'],
								'trial_tax'            => $this->tax->getTax($product['subscription']['trial_price'], $product['tax_class_id']),
								'trial_frequency'      => $product['subscription']['trial_frequency'],
								'trial_cycle'          => $product['subscription']['trial_cycle'],
								'trial_duration'       => $product['subscription']['trial_duration'],
								'trial_remaining'      => $product['subscription']['trial_remaining'],
								'trial_status'         => $product['subscription']['trial_status'],
								'price'                => $product['subscription']['price'],
								'tax'                  => $this->tax->getTax($product['subscription']['price'], $product['tax_class_id']),
								'frequency'            => $product['subscription']['frequency'],
								'cycle'                => $product['subscription']['cycle'],
								'duration'             => $product['subscription']['duration']
							];
						}

						$order_data['products'][] = array(
							'product_id' => $product['product_id'],
							'master_id'    => $product['master_id'],
							'name'       => $product['name'],
							'model'      => $product['model'],
							'option'     => $option_data,
							'subscription' => $subscription_data,
							'download'   => $product['download'],
							'quantity'   => $product['quantity'],
							'subtract'   => $product['subtract'],
							'price'      => $product['price'],
							'total'      => $product['total'],
							'tax'        => $this->tax->getTax($product['price'], $product['tax_class_id']),
							'reward'     => $product['reward']
						);
					}

					// Gift Voucher
					$order_data['vouchers'] = array();

					if (!empty($this->session->data['vouchers'])) {
						foreach ($this->session->data['vouchers'] as $voucher) {
							$order_data['vouchers'][] = array(
								'description'      => $voucher['description'],
								'code'             => token(10),
								'to_name'          => $voucher['to_name'],
								'to_email'         => $voucher['to_email'],
								'from_name'        => $voucher['from_name'],
								'from_email'       => $voucher['from_email'],
								'voucher_theme_id' => $voucher['voucher_theme_id'],
								'message'          => $voucher['message'],
								'amount'           => $voucher['amount']
							);
						}
					}

					// Order Totals
					$totals = [];
					$taxes = $this->cart->getTaxes();
					$total = 0;

					$this->load->model('checkout/cart');

					($this->model_checkout_cart->getTotals)($totals, $taxes, $total);

					$total_data = [
						'totals' => $totals,
						'taxes'  => $taxes,
						'total'  => $total
					];

					$order_data = array_merge($order_data, $total_data);

					$order_data = array_merge($order_data, $total_data);

					if (isset($this->request->post['comment'])) {
						$order_data['comment'] = $this->request->post['comment'];
					} else {
						$order_data['comment'] = '';
					}

					if (isset($this->request->post['affiliate_id']) && isset($this->request->post['tracking'])) {
						$subtotal = $this->cart->getSubTotal();

						// Affiliate
						if ($this->config->get('config_affiliate_status')) {
							$this->load->model('account/affiliate');

							$affiliate_info = $this->model_account_affiliate->getAffiliateByTracking($this->session->data['tracking']);

							if ($affiliate_info) {
								$order_data['affiliate_id'] = $affiliate_info['customer_id'];
								$order_data['commission'] = ($subtotal / 100) * $affiliate_info['commission'];
								$order_data['tracking'] = $this->session->data['tracking'];
							}
						}
					} else {
						$order_data['affiliate_id'] = 0;
						$order_data['commission'] = 0;
					}

					$order_data = $this->decodeOrderData($order_data);

					$edit_summary = $this->buildOrderEditSummary($order_info, $order_data);

					$this->model_checkout_order->editOrder($order_id, $order_data);

					// Set the order history
					if (isset($this->request->post['order_status_id'])) {
						$order_status_id = $this->request->post['order_status_id'];
					} else {
						$order_status_id = $this->config->get('config_order_status_id');
					}
					/* Code changed on 20-11-2022 start */
					if(isset($this->session->data['me_custom_total'])){
						$this->db->query("DELETE FROM " . DB_PREFIX . "me_quick_order_total WHERE order_id = '" . (int)$order_id . "'");
						foreach($this->session->data['me_custom_total'] as $custom_total){
							$this->db->query("INSERT INTO " . DB_PREFIX . "me_quick_order_total SET name = '" . $this->db->escape($custom_total['title']) . "', discount = '" . (float)$custom_total['amt'] . "', type = '" . $this->db->escape($custom_total['type']) . "',dtype = '" . $this->db->escape($custom_total['dtype']) . "', order_id = '" . (int)$order_id . "',tax_class_id = '" . (int)$custom_total['tax_class_id'] . "'");
						}
					}
					/* Code changed on 20-11-2022 end */
					if(isset($this->session->data['custom_shipping_price'])){
						$this->db->query("UPDATE `" . DB_PREFIX . "order` SET custom_shipping_price = '" . (float)$this->session->data['custom_shipping_price'] . "' WHERE order_id = '" . (int)$order_id . "'");
					}
					// Only send email when notify_customer_1 is selected; do not send when notify_customer_0 is checked
					$notify = (isset($this->request->post['notify_customer']) && $this->request->post['notify_customer'] === 'notify_customer_1');
					$this->model_checkout_order->addHistory($order_id, $order_status_id, '', $notify);
					if (!empty($this->request->post['admin_id'])) {
						$this->model_checkout_order->addHistoryUserID($order_id, $order_status_id, (int)$this->request->post['admin_id']);
					}

					$this->logQuickOrderUserActivity((int)$this->request->post['admin_id'], $order_id, 'edit', $edit_summary);

					// Clear all order-related session data after successful edit
					unset($this->session->data['customer']);
					unset($this->session->data['shipping_address']);
					unset($this->session->data['shipping_methods']);
					unset($this->session->data['shipping_method']);
					unset($this->session->data['payment_address']);
					unset($this->session->data['payment_methods']);
					unset($this->session->data['payment_method']);
					unset($this->session->data['coupon']);
					unset($this->session->data['voucher']);
					unset($this->session->data['vouchers']);
					unset($this->session->data['reward']);
					unset($this->session->data['credit']);
					unset($this->session->data['custom_shipping_price']);
					unset($this->session->data['me_custom_total']);
				}
			} else {
				$json['error'] = $this->language->get('error_not_found');
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function delete() {
		$this->load->language('api/order');

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error'] = $this->language->get('error_permission');
		//} else {
			$this->load->model('checkout/order');

			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$order_info = $this->model_checkout_order->getOrder($order_id);

			if ($order_info) {
				$this->model_checkout_order->deleteOrder($order_id);

				$json['success'] = $this->language->get('text_success');
			} else {
				$json['error'] = $this->language->get('error_not_found');
			}
		//}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function me_storecredit(){
		$this->load->language('extension/mequickordereditor/me_quick_order');
		$json = array();
		
		unset($this->session->data['credit']);
		
		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			if (empty($this->request->post['credit'])) {
				$json['error'] = $this->language->get('error_credit');
			}
			if(!$json){
				$this->session->data['credit'] = $this->request->post['credit'];
				$json['success'] = $this->language->get('text_credit_success');
			}
		//}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function saveshippingprice() {
		$this->load->language('extension/mequickordereditor/me_quick_order');

		// Delete past shipping_price in case there is an error
		unset($this->session->data['custom_shipping_price']);

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error'] = $this->language->get('error_permission');
		//} else {
			if (isset($this->request->post['shipping_price'])) {
				$shipping_price = $this->request->post['shipping_price'];
			} else {
				$shipping_price = '';
			}

			if ($shipping_price) {
				$this->session->data['custom_shipping_price'] = $this->request->post['shipping_price'];
				$this->session->data['shipping_method']['cost'] = $this->session->data['custom_shipping_price'];
				$this->session->data['shipping_method']['tax_class_id'] = 0;
				$json['success'] = $this->language->get('text_shipping_price_success');
			} else {
				$json['error'] = $this->language->get('error_coupon');
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function removeshippingprice(){
		$this->load->language('extension/mequickordereditor/me_quick_order');
		$json = array();
		
		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			unset($this->session->data['custom_shipping_price']);
			if(isset($this->request->post['order_id']) && $this->request->post['order_id'] > 0){
				$this->db->query("UPDATE `" . DB_PREFIX . "order` SET custom_shipping_price = '' WHERE order_id = '" . (int)$this->request->post['order_id'] . "'");
			}
			$json['success'] = $this->language->get('text_shipping_price_success');
		//}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function savecustomtotal(){
		$this->load->language('extension/mequickordereditor/me_quick_order');
		$json = array();
		
		if(isset($this->session->data['me_custom_total'])){
			unset($this->session->data['me_custom_total']);
		} 
		
		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			$keys = array(
				'custom_total_title',
				'custom_total_amt'
			);
			
			foreach($this->request->post['custom_total'] as $key => $custom_total){
				if ((utf8_strlen(trim($custom_total['title'])) < 1) || (utf8_strlen(trim($custom_total['title'])) > 32)) {
					$json['error'][$key]['custom_total_title'] = $this->language->get('error_custom_total_title');
				}
				
				if ((utf8_strlen(trim($custom_total['amt'])) < 1) || (utf8_strlen(trim($custom_total['amt'])) > 32)) {
					$json['error'][$key]['custom_total_amt'] = $this->language->get('error_custom_total_amt');
				}
			}
			
			if(!$json){
				foreach($this->request->post['custom_total'] as $key => $custom_total){
					$this->session->data['me_custom_total'][] = array(
						'title'      => $custom_total['title'],
						'type'      => $custom_total['type'],
						'dtype'      => $custom_total['dtype'],
						'amt'      => $custom_total['amt'],
						/* Code changed on 20-11-2022 start */
						'tax_class_id'      => $custom_total['tax_class_id']
						/* Code changed on 20-11-2022 end */
					);
				}
				$json['me_custom_total'] = $this->session->data['me_custom_total'];
			}
		//}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function removecustomtotal(){
		$this->load->language('extension/mequickordereditor/me_quick_order');
		$json = array();
		
		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			unset($this->session->data['me_custom_total'][$this->request->get['row']]);
			if(isset($this->request->post['order_id']) && $this->request->post['order_id'] > 0 && isset($this->request->post['custom_total'][$this->request->get['row']]['custom_total_id'])){
				$this->db->query("DELETE FROM " . DB_PREFIX . "me_quick_order_total WHERE order_id = '" . (int)$this->request->post['order_id'] . "' AND quick_order_total_id = '" . $this->request->post['custom_total'][$this->request->get['row']]['custom_total_id'] . "'");
			}
			$json['success'] = true;
		//}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function totals() {
		$this->load->language('api/cart');

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			if(!isset($this->session->data['credit']) && $this->request->post['credit']){
				$this->session->data['credit'] = $this->request->post['credit'];
			}
			if(!isset($this->session->data['reward']) && $this->request->post['reward']){
				$this->session->data['reward'] = abs($this->request->post['reward']);
			}
			if(!isset($this->session->data['custom_shipping_price']) && $this->request->post['shipping_price']){
				$this->session->data['custom_shipping_price'] = $this->request->post['shipping_price'];
			}
			if((!isset($this->session->data['shipping_methods']) || empty($this->session->data['shipping_methods']))){
				if (!isset($this->session->data['shipping_address'])) {
					$this->decodeAddressPostFields('shipping');

					$this->load->model('localisation/country');
					if(isset($this->request->post['order_id']) && $this->request->post['order_id'] > 0){
						$this->load->model('checkout/order');
						$order_info = $this->model_checkout_order->getOrder($this->request->post['order_id']);
						if (!isset($this->request->post['shipping_zone_id']) || $this->request->post['shipping_zone_id'] == '') {
							if(isset($order_info['shipping_zone_id']) && $order_info['shipping_zone_id'] != ''){
								$this->request->post['shipping_zone_id'] = $order_info['shipping_zone_id'];
							}
						}
						
						if (!isset($this->request->post['shipping_country_id']) || $this->request->post['shipping_country_id'] == '') {
							if(isset($order_info['shipping_country_id']) && $order_info['shipping_country_id'] != ''){
								$this->request->post['shipping_country_id'] = $order_info['shipping_country_id'];
							}
						}
					}
					$country_info = $this->model_localisation_country->getCountry($this->request->post['shipping_country_id']);

					if ($country_info) {
						$country = $country_info['name'];
						$iso_code_2 = $country_info['iso_code_2'];
						$iso_code_3 = $country_info['iso_code_3'];
						$address_format = $country_info['address_format'];
					} else {
						$country = '';
						$iso_code_2 = '';
						$iso_code_3 = '';
						$address_format = '';
					}

					$this->load->model('localisation/zone');

					$zone_info = $this->model_localisation_zone->getZone($this->request->post['shipping_zone_id']);

					if ($zone_info) {
						$zone = $zone_info['name'];
						$zone_code = $zone_info['code'];
					} else {
						$zone = '';
						$zone_code = '';
					}
					$this->session->data['shipping_address'] = array(
						'address_id'     => isset($this->request->post['shipping_address']) ? $this->request->post['shipping_address'] : 0,
						'firstname'      => $this->request->post['shipping_firstname'],
						'lastname'       => $this->request->post['shipping_lastname'],
						'company'        => '',
						'address_1'      => $this->request->post['shipping_address_1'],
						'address_2'      => $this->request->post['shipping_address_2'],
						'postcode'       => $this->request->post['shipping_postcode'],
						'city'           => $this->request->post['shipping_city'],
						'zone_id'        => $this->request->post['shipping_zone_id'],
						'zone'           => $zone,
						'zone_code'      => $zone_code,
						'country_id'     => $this->request->post['shipping_country_id'],
						'country'        => $country,
						'iso_code_2'     => $iso_code_2,
						'iso_code_3'     => $iso_code_3,
						'address_format' => $address_format,
						'custom_field'   => isset($this->request->post['shipping_custom_field']['address']) ? $this->request->post['shipping_custom_field']['address'] : array()
					);
				}
				$shipping_methods = array();

				$this->load->model('setting/extension');

				$results = $this->model_setting_extension->getExtensions('shipping');

				foreach ($results as $result) {
					if ($this->config->get('shipping_' . $result['code'] . '_status')) {
						$this->load->model('extension/shipping/' . $result['code']);

						$quote = $this->{'model_extension_shipping_' . $result['code']}->getQuote($this->session->data['shipping_address']);

						if ($quote) {
							$shipping_methods[$result['code']] = array(
								'title'      => $quote['title'],
								'quote'      => $quote['quote'],
								'sort_order' => $quote['sort_order'],
								'error'      => $quote['error']
							);
						}
					}
				}
				
				$this->load->model('extension/mequickordereditor/me_quick_order');
				$custom_shipping_methods = $this->model_extension_mequickordereditor_me_quick_order->getShippingMethods($this->session->data['shipping_address']);
				
				if($custom_shipping_methods){
					$shipping_methods = array_merge($shipping_methods,$custom_shipping_methods);
				}

				$sort_order = array();

				foreach ($shipping_methods as $key => $value) {
					$sort_order[$key] = $value['sort_order'];
				}

				array_multisort($sort_order, SORT_ASC, $shipping_methods);

				if ($shipping_methods) {
					$this->session->data['shipping_methods'] = $shipping_methods;
				}
			}
				
			if(!isset($this->session->data['shipping_method']) && isset($this->session->data['shipping_methods'])){
				$shipping = explode('.', $this->request->get['shipping_method']);
				if($this->request->get['shipping_method'] != ''){
					$this->session->data['shipping_method'] = $this->session->data['shipping_methods'][$shipping[0]]['quote'][$shipping[1]];
				}
			}
			
			if(!isset($this->session->data['payment_methods'])){
				if (!isset($this->session->data['payment_address'])) {
					$this->decodeAddressPostFields('payment');

					$this->load->model('localisation/country');
					if(isset($this->request->post['order_id']) && $this->request->post['order_id'] > 0){
						$this->load->model('checkout/order');
						$order_info = $this->model_checkout_order->getOrder($this->request->post['order_id']);
						if (!isset($this->request->post['payment_zone_id']) || $this->request->post['payment_zone_id'] == '') {
							if(isset($order_info['payment_zone_id']) && $order_info['payment_zone_id'] != ''){
								$this->request->post['payment_zone_id'] = $order_info['payment_zone_id'];
							}
						}
						
						if (!isset($this->request->post['payment_country_id']) || $this->request->post['payment_country_id'] == '') {
							if(isset($order_info['payment_country_id']) && $order_info['payment_country_id'] != ''){
								$this->request->post['payment_country_id'] = $order_info['payment_country_id'];
							}
						}
					}

					$country_info = $this->model_localisation_country->getCountry($this->request->post['payment_country_id']);

					if ($country_info) {
						$country = $country_info['name'];
						$iso_code_2 = $country_info['iso_code_2'];
						$iso_code_3 = $country_info['iso_code_3'];
						$address_format = $country_info['address_format'];
					} else {
						$country = '';
						$iso_code_2 = '';
						$iso_code_3 = '';
						$address_format = '';
					}

					$this->load->model('localisation/zone');

					$zone_info = $this->model_localisation_zone->getZone($this->request->post['payment_zone_id']);

					if ($zone_info) {
						$zone = $zone_info['name'];
						$zone_code = $zone_info['code'];
					} else {
						$zone = '';
						$zone_code = '';
					}
					
					$this->session->data['payment_address'] = array(
						'address_id'     => isset($this->request->post['payment_address']) ? $this->request->post['payment_address'] : 0,
						'firstname'      => $this->request->post['payment_firstname'],
						'lastname'       => $this->request->post['payment_lastname'],
						'company'        => '',
						'address_1'      => $this->request->post['payment_address_1'],
						'address_2'      => $this->request->post['payment_address_2'],
						'postcode'       => $this->request->post['payment_postcode'],
						'city'           => $this->request->post['payment_city'],
						'zone_id'        => $this->request->post['payment_zone_id'],
						'zone'           => $zone,
						'zone_code'      => $zone_code,
						'country_id'     => $this->request->post['payment_country_id'],
						'country'        => $country,
						'iso_code_2'     => $iso_code_2,
						'iso_code_3'     => $iso_code_3,
						'address_format' => $address_format,
						'custom_field'   => isset($this->request->post['payment_custom_field']['address']) ? $this->request->post['payment_custom_field']['address'] : array()
					);
				}
				// Totals
				$totals = array();
				$taxes = $this->cart->getTaxes();
				$total = 0;

				// Because __call can not keep var references so we put them into an array. 
				$total_data = array(
					'totals' => &$totals,
					'taxes'  => &$taxes,
					'total'  => &$total
				);

				$this->load->model('setting/extension');

				$sort_order = array();

				$results = $this->model_setting_extension->getExtensions('total');

				foreach ($results as $key => $value) {
					$sort_order[$key] = $this->config->get('total_' . $value['code'] . '_sort_order');
				}

				array_multisort($sort_order, SORT_ASC, $results);

				foreach ($results as $result) {
					if ($this->config->get('total_' . $result['code'] . '_status')) {
						$this->load->model('extension/total/' . $result['code']);
						
						// We have to put the totals in an array so that they pass by reference.
						$this->{'model_extension_total_' . $result['code']}->getTotal($total_data);
					}
				}
				
				$payment_methods = array();

				$this->load->model('setting/extension');

				$results = $this->model_setting_extension->getExtensions('payment');

				$recurring = $this->cart->hasRecurringProducts();

				foreach ($results as $result) {
					if ($this->config->get('payment_' . $result['code'] . '_status')) {
						$this->load->model('extension/payment/' . $result['code']);

						$method = $this->{'model_extension_payment_' . $result['code']}->getMethod($this->session->data['payment_address'], $total);

						if ($method) {
							if ($recurring) {
								if (property_exists($this->{'model_extension_payment_' . $result['code']}, 'recurringPayments') && $this->{'model_extension_payment_' . $result['code']}->recurringPayments()) {
									$payment_methods[$result['code']] = $method;
								}
							} else {
								$payment_methods[$result['code']] = $method;
							}
						}
					}
				}
				
				$this->load->model('extension/mequickordereditor/me_quick_order');
				$custom_payment_methods = $this->model_extension_mequickordereditor_me_quick_order->getPaymentMethods($this->session->data['payment_address'], $total);
				
				if($custom_payment_methods){
					$payment_methods = array_merge($payment_methods,$custom_payment_methods);
				}

				$sort_order = array();

				foreach ($payment_methods as $key => $value) {
					$sort_order[$key] = $value['sort_order'];
				}

				array_multisort($sort_order, SORT_ASC, $payment_methods);

				if ($payment_methods) {
					$this->session->data['payment_methods'] = $payment_methods;
				} 
			}
			
			if(!isset($this->session->data['payment_method']) && isset($this->session->data['payment_methods'])){
				if($this->request->get['payment_method'] != ''){
					$this->session->data['payment_method'] = $this->session->data['payment_methods'][$this->request->get['payment_method']];
				}
			}
			
			// Stock
			if (!$this->cart->hasStock() && (!$this->config->get('module_me_quick_order_setting_allow_outofstock'))) {
				if (!$this->getqty()) {
					$json['error']['stock'] = $this->language->get('error_stock');
				}
			}

			// Products
			$json['products'] = array();

			$products = $this->cart->getProducts();

			foreach ($products as $product) {
				$product_total = 0;

				foreach ($products as $product_2) {
					if ($product_2['product_id'] == $product['product_id']) {
						$product_total += $product_2['quantity'];
					}
				}

				if ($product['minimum'] > $product_total) {
					$json['error']['minimum'][] = sprintf($this->language->get('error_minimum'), $product['name'], $product['minimum']);
				}

				$option_data = array();

				foreach ($product['option'] as $option) {
					$option_data[] = array(
						'product_option_id'       => $option['product_option_id'],
						'product_option_value_id' => $option['product_option_value_id'],
						'name'                    => $option['name'],
						'value'                   => $option['value'],
						'type'                    => $option['type']
					);
				}
				
				$this->load->model('catalog/product');
				$this->load->model('tool/image');
				$product_info = $this->model_catalog_product->getProduct($product['product_id']);
				if (!$product_info) {
					$product_info = $this->model_catalog_product->getProduct($product['product_id'], true);
				}
				if ($product_info) {
					if ($product_info['image']) {
						$image = $this->model_tool_image->resize($product_info['image'], 50, 50);
					} else {
						$image = $this->model_tool_image->resize('placeholder.png', 50, 50);
					}
				} else {
					$image = $this->model_tool_image->resize('placeholder.png', 50, 50);
				}

				$json['products'][] = array(
					'cart_id'    => $product['cart_id'],
					'product_id' => $product['product_id'],
					'name'       => $product['name'],
					'model'      => $product['model'],
					'sku'      => isset($product_info['sku']) ? $product_info['sku'] : '',
					'image'     => $image,
					'option'     => $option_data,
					'quantity'   => $product['quantity'],
					'stock'      => $product['stock'] ? true : !(!$this->config->get('module_me_quick_order_setting_allow_outofstock')),
					'shipping'   => $product['shipping'],
					'price'      => $this->currency->format($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']),
					'total'      => $this->currency->format($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')) * $product['quantity'], $this->session->data['currency']),
					'reward'     => $product['reward']
				);
			}

			// Voucher
			$json['vouchers'] = array();

			if (!empty($this->session->data['vouchers'])) {
				foreach ($this->session->data['vouchers'] as $key => $voucher) {
					$json['vouchers'][] = array(
						'code'             => $voucher['code'],
						'description'      => $voucher['description'],
						'from_name'        => $voucher['from_name'],
						'from_email'       => $voucher['from_email'],
						'to_name'          => $voucher['to_name'],
						'to_email'         => $voucher['to_email'],
						'voucher_theme_id' => $voucher['voucher_theme_id'],
						'message'          => $voucher['message'],
						'price'            => $this->currency->format($voucher['amount'], $this->session->data['currency']),			
						'amount'           => $voucher['amount']
					);
				}
			}
			
			// Totals
			$this->load->model('setting/extension');

			$totals = array();
			$taxes = $this->cart->getTaxes();
			$total = 0;

			// Because __call can not keep var references so we put them into an array. 
			$total_data = array(
				'totals' => &$totals,
				'taxes'  => &$taxes,
				'total'  => &$total
			);
			
			$sort_order = array();

			$results = $this->model_setting_extension->getExtensions('total');

			foreach ($results as $key => $value) {
				$sort_order[$key] = $this->config->get('total_' . $value['code'] . '_sort_order');
			}

			array_multisort($sort_order, SORT_ASC, $results);

			foreach ($results as $result) {
				if ($this->config->get('total_' . $result['code'] . '_status')) {
					$this->load->model('extension/total/' . $result['code']);
					
					// We have to put the totals in an array so that they pass by reference.
					$this->{'model_extension_total_' . $result['code']}->getTotal($total_data);
				}
			}

			$sort_order = array();

			foreach ($totals as $key => $value) {
				$sort_order[$key] = $value['sort_order'];
			}

			array_multisort($sort_order, SORT_ASC, $totals);

			$json['totals'] = array();

			foreach ($totals as $total) {
				$json['totals'][] = array(
					'title' => $total['title'],
					'text'  => $this->currency->format($total['value'], $this->session->data['currency'])
				);
			}
		//}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function info() {
		$this->load->language('api/order');

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error'] = $this->language->get('error_permission');
		//} else {
			$this->load->model('checkout/order');

			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$order_info = $this->model_checkout_order->getOrder($order_id);

			if ($order_info) {
				$json['order'] = $order_info;

				$json['success'] = $this->language->get('text_success');
			} else {
				$json['error'] = $this->language->get('error_not_found');
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function history() {
		$this->load->language('api/order');

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error'] = $this->language->get('error_permission');
		//} else {
			// Add keys for missing post vars
			$keys = array(
				'order_status_id',
				'notify',
				'override',
				'comment'
			);

			foreach ($keys as $key) {
				if (!isset($this->request->post[$key])) {
					$this->request->post[$key] = '';
				}
			}

			$this->load->model('checkout/order');

			if (isset($this->request->get['order_id'])) {
				$order_id = $this->request->get['order_id'];
			} else {
				$order_id = 0;
			}

			$order_info = $this->model_checkout_order->getOrder($order_id);

			if ($order_info) {
				$totals_confirm_error = $this->model_checkout_order->getTotalsConfirmError((int)$order_id, (int)$this->request->post['order_status_id']);

				if ($totals_confirm_error !== '') {
					$json['error'] = $totals_confirm_error;
				} else {
					$this->model_checkout_order->addHistory($order_id, $this->request->post['order_status_id'], $this->request->post['comment'], $this->request->post['notify'], $this->request->post['override']);

					$json['success'] = $this->language->get('text_success');
				}
			} else {
				$json['error'] = $this->language->get('error_not_found');
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Build a short summary of what changed in an order edit (for user activity report model column).
	 * Compares old order state with new order_data; returns string up to 255 chars.
	 *
	 * @param array $order_info Existing order (from getOrder)
	 * @param array $order_data New order data being saved
	 * @return string Edit details summary
	 */
	private function buildOrderEditSummary(array $order_info, array $order_data): string {
		$parts = [];
		$max_len = 250;

		// Products: added, removed, qty changed (by product model)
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

		// Customer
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

		// Payment / Shipping address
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

		// Order status
		$old_status = (int)($order_info['order_status_id'] ?? 0);
		$new_status = (int)($this->request->post['order_status_id'] ?? $order_data['order_status_id'] ?? 0);
		if ($new_status && $old_status != $new_status) {
			$parts[] = 'Status ' . $old_status . '→' . $new_status;
		}

		// Comment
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
	 * Log admin user activity when adding or editing an order via Quick Order Editor.
	 * Records appear in Reports > User Activity when the user is in the tracked users list.
	 *
	 * @param int $admin_user_id Admin user ID (from request post admin_id)
	 * @param int $order_id Order ID
	 * @param string $action 'add' or 'edit'
	 * @param string $model_detail Optional edit summary (stored in user_activity.model for edits)
	 */
	private function logQuickOrderUserActivity(int $admin_user_id, int $order_id, string $action, string $model_detail = ''): void {
		if (!$admin_user_id || !$this->config->get('module_useractivity_status')) {
			return;
		}
		$users = (array)$this->config->get('module_useractivity_users');
		if (empty($users) || !in_array($admin_user_id, array_map('intval', $users), true)) {
			return;
		}
		$label = $action === 'add' ? 'Quick Order Add' : 'Quick Order Edit';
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