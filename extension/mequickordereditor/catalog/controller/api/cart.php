<?php
namespace Opencart\Catalog\Controller\Extension\Mequickordereditor\Api;
use \Opencart\System\Helper as Helper;
class Cart extends \Opencart\System\Engine\Controller {
	use AddressDecode;

	public function getqty(){
		foreach ($this->cart->getProducts() as $product) {
			if ($product['quantity'] < 0) {
				return false;
			}
		}
		
		return true;
	}

	public function remove() {
		$this->load->language('api/cart');

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error'] = $this->language->get('error_permission');
		//} else {
			// Remove
			if (isset($this->request->post['key'])) {
				$this->cart->remove($this->request->post['key']);

				unset($this->session->data['vouchers'][$this->request->post['key']]);

				$json['success'] = $this->language->get('text_success');

				unset($this->session->data['shipping_method']);
				unset($this->session->data['shipping_methods']);
				unset($this->session->data['payment_method']);
				unset($this->session->data['payment_methods']);
				unset($this->session->data['reward']);
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function add() {
		$this->load->language('api/sale/cart');
		$this->load->language('api/cart');
		$this->load->model('extension/mequickordereditor/me_quick_order');

		$json = array();
			
		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			if (isset($this->request->post['product'])) {
				$this->model_extension_mequickordereditor_me_quick_order->deleteoldcarts();
				$this->cart->clear();

				$apply_price_inc = isset($this->request->post['apply_price_inc']) ? (string)$this->request->post['apply_price_inc'] : '';

				foreach ($this->request->post['product'] as $index => $product) {
					if (isset($product['option'])) {
						$option = array_filter((array)$product['option']);
					} else {
						$option = [];
					}

					if (!isset($product['price'])) {
						$product['price'] = 0;
					}

					if ($apply_price_inc !== '' && (string)$index === $apply_price_inc && isset($product['price_inc']) && $product['price_inc'] !== '') {
						$inc_raw = str_replace([',', '$', ' '], '', (string)$product['price_inc']);

						if (is_numeric($inc_raw)) {
							$tax_class_id = 0;
							$tax_query = $this->db->query("SELECT `tax_class_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . (int)$product['product_id'] . "'");

							if ($tax_query->num_rows) {
								$tax_class_id = (int)$tax_query->row['tax_class_id'];
							}

							$current_inc = $this->displayedMoney((float)$this->tax->calculate((float)$product['price'], $tax_class_id, $this->config->get('config_tax')));
							$typed_inc = number_format((float)$inc_raw, 2, '.', '');

							if ($typed_inc !== $current_inc) {
								$product['price'] = $this->priceExcludingTax((float)$inc_raw, $tax_class_id);
							}
						}
					}
					if($this->config->get('module_me_quick_order_setting_status') && $this->config->get('module_me_quick_order_setting_override_price')){
						$this->cart->add($product['product_id'], $product['quantity'], $option, 0);
					} else {
						$this->cart->add($product['product_id'], $product['quantity'], $option, 0);
					}
					
					//$this->model_extension_mequickordereditor_me_quick_order->add($product['product_id'], $product['quantity'], $option);
					$this->model_extension_mequickordereditor_me_quick_order->addproduct($product['product_id'], $product['quantity'], $option, 0, $product['price']);
				}

				$json['success'] = $this->language->get('text_success');
				if ($this->cart->hasShipping()) {
					$json['has_shipping'] = true;
				}

				unset($this->session->data['shipping_method']);
				unset($this->session->data['shipping_methods']);
				unset($this->session->data['payment_method']);
				unset($this->session->data['payment_methods']);
			} elseif (isset($this->request->post['product_id'])) {
				$this->load->model('catalog/product');

				$product_info = $this->model_catalog_product->getProduct($this->request->post['product_id']);
				// Allow admin-only products: this API is only used by the admin quick order editor
				if (!$product_info) {
					$product_info = $this->model_catalog_product->getProduct($this->request->post['product_id'], true);
				}
				
				// If product is not found, check if it exists in this store
				if (!$product_info) {
					$product_exists_query = $this->db->query("SELECT p.product_id FROM `" . DB_PREFIX . "product_to_store` p2s LEFT JOIN `" . DB_PREFIX . "product` p ON (p2s.product_id = p.product_id) WHERE p2s.store_id = '" . (int)$this->config->get('config_store_id') . "' AND p2s.product_id = '" . (int)$this->request->post['product_id'] . "' AND p.status = '1' AND p.date_available <= NOW() LIMIT 1");
					if ($product_exists_query->num_rows) {
						$product_info = ['product_id' => (int)$this->request->post['product_id']];
					}
				}

				if ($product_info) {
					if (isset($this->request->post['quantity'])) {
						$quantity = $this->request->post['quantity'];
					} else {
						$quantity = 1;
					}

					if (isset($this->request->post['option'])) {
						$option = array_filter($this->request->post['option']);
					} else {
						$option = array();
					}

					$product_options = $this->model_catalog_product->getOptions($this->request->post['product_id']);

					foreach ($product_options as $product_option) {
						if ($product_option['required'] && empty($option[$product_option['product_option_id']])) {
							$json['error']['option'][$product_option['product_option_id']] = sprintf($this->language->get('error_required'), $product_option['name']);
						}
					}

					if (!isset($json['error']['option'])) {
						$this->cart->add($this->request->post['product_id'], $quantity, $option, 0);
						//$this->model_extension_mequickordereditor_me_quick_order->add($this->request->post['product_id'], $quantity, $option);
						$price = $this->model_extension_mequickordereditor_me_quick_order->getproductprice($this->request->post['product_id'], $quantity, $option);
						$this->model_extension_mequickordereditor_me_quick_order->addproduct($this->request->post['product_id'], $quantity, $option, 0, $price);

						$json['success'] = $this->language->get('text_success');
						
						if ($this->cart->hasShipping()) {
							$json['has_shipping'] = true;
						}

						unset($this->session->data['shipping_method']);
						unset($this->session->data['shipping_methods']);
						unset($this->session->data['payment_method']);
						unset($this->session->data['payment_methods']);
					}
				} else {
					$json['error']['store'] = $this->language->get('error_store');
				}
			} else {
				$this->cart->clear();
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function products() {
		$this->load->language('api/sale/cart');
		$this->load->language('api/cart');

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			if(!isset($this->session->data['credit']) && isset($this->request->post['credit']) && $this->request->post['credit']){
				$this->session->data['credit'] = $this->request->post['credit'];
			}
			if(!isset($this->session->data['reward']) && isset($this->request->post['reward']) && $this->request->post['reward']){
				$this->session->data['reward'] = abs($this->request->post['reward']);
			}
			if(!isset($this->session->data['custom_shipping_price']) && isset($this->request->post['shipping_price']) && $this->request->post['shipping_price']){
				$this->session->data['custom_shipping_price'] = $this->request->post['shipping_price'];
			}
			if((!isset($this->session->data['shipping_methods']) || empty($this->session->data['shipping_methods'])) && $this->cart->hasShipping()){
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
						$address_format = isset($country_info['address_format']) ? $country_info['address_format'] : '';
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
					
					$this->tax->setShippingAddress($this->session->data['shipping_address']['country_id'], $this->session->data['shipping_address']['zone_id']);
				}
				$shipping_methods = array();

				$this->load->model('setting/extension');

				$results = $this->model_setting_extension->getExtensionsByType('shipping');

				foreach ($results as $result) {
					if ($this->config->get('shipping_' . $result['code'] . '_status')) {
						$this->load->model('extension/'.$result['extension'].'/shipping/' . $result['code']);

						$quote = $this->{'model_extension_'.$result['extension'].'_shipping_' . $result['code']}->getQuote($this->session->data['shipping_address']);

						if ($quote) {
							$shipping_methods[$result['code']] = $quote;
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
					$json['shipping_methods'] = $this->session->data['shipping_methods'];
				}
			}
				
			if(!isset($this->session->data['shipping_method']) && isset($this->session->data['shipping_methods'])){
				$shipping = explode('.', $this->request->get['shipping_method']);
				if($this->request->get['shipping_method'] != '' && isset($this->session->data['shipping_methods'][$shipping[0]]['quote'][$shipping[1]])){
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
						$address_format = isset($country_info['address_format']) ? $country_info['address_format'] : '';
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
					
					$this->tax->setPaymentAddress($this->session->data['payment_address']['country_id'], $this->session->data['payment_address']['zone_id']);
				}
				
				$payment_methods = array();

				$this->load->model('setting/extension');

				$results = $this->model_setting_extension->getExtensionsByType('payment');

				foreach ($results as $result) {
					if ($this->config->get('payment_' . $result['code'] . '_status')) {
						$this->load->model('extension/'.$result['extension'].'/payment/' . $result['code']);

						$method = $this->{'model_extension_'.$result['extension'].'_payment_' . $result['code']}->getMethods($this->session->data['payment_address']);

						if ($method) {
							$payment_methods[$result['code']] = $method;
						}
					}
				}
				
				$this->load->model('extension/mequickordereditor/me_quick_order');
				$custom_payment_methods = $this->model_extension_mequickordereditor_me_quick_order->getPaymentMethods($this->session->data['payment_address']);
				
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
				if($this->request->get['payment_method'] != '' && isset($this->session->data['payment_methods'][$this->request->get['payment_method']])){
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
					'option_key'              => isset($option['option_key']) ? $option['option_key'] : $option['product_option_id'],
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

				$me_default_price = $product['price'];
				if($this->config->get('module_me_quick_order_setting_status') && $this->config->get('module_me_quick_order_setting_override_price')){
				$quick_order_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "me_cart WHERE cart_id = '" . $product['cart_id'] . "'");
					if($quick_order_query->num_rows){
					     if($quick_order_query->row['price'] > 0){
							$product['price'] = $quick_order_query->row['price'];
						}
					}
				}

				$json['products'][] = array(
					'cart_id'    => $product['cart_id'],
					'product_id' => $product['product_id'],
					'name'       => $product['name'],
					'model'      => $product['model'],
					'sku'      => isset($product_info['sku']) ? $product_info['sku'] : '',
					'is_fridgeline' => !empty($product_info['fridgeline']),
					'is_dangerous_good' => !empty($product_info['dangerous_good']),
					'image'     => $image,
					'option'     => $option_data,
					'quantity'   => $product['quantity'],
					'stock'      => $product['stock'] ? true : !(!$this->config->get('module_me_quick_order_setting_allow_outofstock')),
					'shipping'   => $product['shipping'],
					'oprice'      => $product['price'],
					'oprice_inc' => $this->displayedMoney((float)$this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax'))),
					'price'      => $this->currency->format($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']),
					'price_ex'      => $this->currency->format($product['price'], $this->session->data['currency']),
					'total'      => $product['price'] ? $this->currency->format($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')) * $product['quantity'], $this->session->data['currency']) : $this->currency->format(0, $this->session->data['currency']),
					'total_ex'      => $product['price'] ? $this->currency->format($product['price'] * $product['quantity'], $this->session->data['currency']) : $this->currency->format(0, $this->session->data['currency']),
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
			$totals = [];
			$taxes = $this->cart->getTaxes();
			$total = 0;

			$this->load->model('checkout/cart');

			($this->model_checkout_cart->getTotals)($totals, $taxes, $total);

			// Because __call can not keep var references so we put them into an array. 
			// $totals = [];
			// $taxes = $this->cart->getTaxes();
			// $total = 0;
			
			// $sort_order = array();

			// $results = $this->model_setting_extension->getExtensionsByType('total');

			// foreach ($results as $key => $value) {
			// 	$sort_order[$key] = $this->config->get('total_' . $value['code'] . '_sort_order');
			// }

			// array_multisort($sort_order, SORT_ASC, $results);

			// foreach ($results as $result) {
			// 	if ($this->config->get('total_' . $result['code'] . '_status')) {
			// 		echo $result['code'];
			// 		$this->load->model('extension/'.$result['extension'].'/total/' . $result['code']);
			// 		print_r($totals);
			// 		// We have to put the totals in an array so that they pass by reference.
			// 		$this->{'model_extension_'.$result['extension'].'_total_' . $result['code']}->getTotal($totals, $taxes, $total);
			// 	}
			// }

			// $sort_order = array();

			// foreach ($totals as $key => $value) {
			// 	$sort_order[$key] = $value['sort_order'];
			// }

			// array_multisort($sort_order, SORT_ASC, $totals);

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

	private function displayedMoney(float $amount): string {
		return bcdiv($amount, '1', 2);
	}

	private function priceExcludingTax(float $inc, int $tax_class_id): float {
		if (!$tax_class_id || !$this->config->get('config_tax')) {
			return $inc;
		}

		$percent = 0.0;
		$fixed = 0.0;

		foreach ($this->tax->getRates(0, $tax_class_id) as $rate) {
			if ($rate['type'] == 'F') {
				$fixed += (float)$rate['rate'];
			} elseif ($rate['type'] == 'P') {
				$percent += (float)$rate['rate'];
			}
		}

		$guess = (!$percent && !$fixed) ? $inc : (($inc - $fixed) / (1 + ($percent / 100)));
		$target = number_format($inc, 2, '.', '');

		for ($step = 0; $step <= 50; $step++) {
			foreach ([$step, -$step] as $delta) {
				if ($step === 0 && $delta < 0) {
					continue;
				}

				$try = round($guess + ($delta / 10000), 4);

				if ($try < 0) {
					continue;
				}

				$shown = $this->displayedMoney((float)$this->tax->calculate($try, $tax_class_id, $this->config->get('config_tax')));

				if ($shown === $target) {
					return $try;
				}
			}
		}

		return round($guess, 4);
	}
}
