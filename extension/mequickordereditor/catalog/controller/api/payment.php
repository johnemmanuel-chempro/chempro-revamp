<?php
namespace Opencart\Catalog\Controller\Extension\Mequickordereditor\Api;
use \Opencart\System\Helper as Helper;
class Payment extends \Opencart\System\Engine\Controller {
	use AddressDecode;

	public function address() {
		$this->load->language('api/sale/payment_address');
		$this->load->language('api/payment_address');

		// Delete old payment address, payment methods and method so not to cause any issues if there is an error
		unset($this->session->data['payment_address']);
		unset($this->session->data['payment_methods']);
		unset($this->session->data['payment_method']);

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			// Add keys for missing post vars
			$keys = array(
				'payment_firstname',
				'payment_lastname',
				'payment_company',
				'payment_address_1',
				'payment_address_2',
				'payment_postcode',
				'payment_city',
				'payment_zone_id',
				'payment_country_id'
			);

			foreach ($keys as $key) {
				if (!isset($this->request->post[$key])) {
					$this->request->post[$key] = '';
				}
			}

			// If an existing address is selected, only hydrate from DB when no inline payment values were posted
			$has_inline_payment_input = false;
			foreach ($keys as $key) {
				if (trim((string)$this->request->post[$key]) !== '') {
					$has_inline_payment_input = true;
					break;
				}
			}

			if (
				isset($this->request->post['payment_address']) &&
				(int)$this->request->post['payment_address'] > 0 &&
				!$has_inline_payment_input
			) {
				$payment_address_id = (int)$this->request->post['payment_address'];
				$customer_id = 0;

				if (isset($this->request->post['customer_id']) && (int)$this->request->post['customer_id'] > 0) {
					$customer_id = (int)$this->request->post['customer_id'];
				} elseif (isset($this->session->data['customer']['customer_id']) && (int)$this->session->data['customer']['customer_id'] > 0) {
					$customer_id = (int)$this->session->data['customer']['customer_id'];
				} elseif (isset($this->request->post['order_id']) && (int)$this->request->post['order_id'] > 0) {
					$this->load->model('checkout/order');
					$order_info = $this->model_checkout_order->getOrder((int)$this->request->post['order_id']);

					if (!empty($order_info['customer_id'])) {
						$customer_id = (int)$order_info['customer_id'];
					}
				}

				$sql = "SELECT * FROM `" . DB_PREFIX . "address` WHERE `address_id` = '" . $payment_address_id . "'";

				if ($customer_id > 0) {
					$sql .= " AND `customer_id` = '" . $customer_id . "'";
				}

				$sql .= " LIMIT 1";

				$address_query = $this->db->query($sql);

				if ($address_query->num_rows) {
					$address_info = $address_query->row;

					$this->request->post['payment_firstname'] = $address_info['firstname'];
					$this->request->post['payment_lastname'] = $address_info['lastname'];
					$this->request->post['payment_company'] = $address_info['company'];
					$this->request->post['payment_address_1'] = $address_info['address_1'];
					$this->request->post['payment_address_2'] = $address_info['address_2'];
					$this->request->post['payment_postcode'] = $address_info['postcode'];
					$this->request->post['payment_city'] = $address_info['city'];
					$this->request->post['payment_zone_id'] = $address_info['zone_id'];
					$this->request->post['payment_country_id'] = $address_info['country_id'];

					if (!isset($this->request->post['payment_custom_field']) || !is_array($this->request->post['payment_custom_field'])) {
						$this->request->post['payment_custom_field'] = array();
					}

					$payment_custom_field = array();

					if (!empty($address_info['custom_field'])) {
						$decoded_custom_field = json_decode($address_info['custom_field'], true);

						if (is_array($decoded_custom_field)) {
							$payment_custom_field = $decoded_custom_field;
						}
					}

					$this->request->post['payment_custom_field']['address'] = $payment_custom_field;
				}
			}

			$this->decodeAddressPostFields('payment');
			
			$this->load->model('localisation/country');
			
			if (!oc_validate_length((string)$this->request->post['payment_firstname'], 1, 32)) {
				$json['error']['payment_firstname'] = $this->language->get('error_firstname');
				$json['error']['firstname'] = $this->language->get('error_firstname');
			}

			if (!oc_validate_length((string)$this->request->post['payment_lastname'], 1, 32)) {
				$json['error']['payment_lastname'] = $this->language->get('error_lastname');
				$json['error']['lastname'] = $this->language->get('error_lastname');
			}

			if (!oc_validate_length((string)$this->request->post['payment_address_1'], 3, 128)) {
				$json['error']['payment_address_1'] = $this->language->get('error_address_1');
				$json['error']['address_1'] = $this->language->get('error_address_1');
			}

			if (!oc_validate_length((string)$this->request->post['payment_city'], 2, 128)) {
				$json['error']['payment_city'] = $this->language->get('error_city');
				$json['error']['city'] = $this->language->get('error_city');
			}

			$country_info = $this->model_localisation_country->getCountry((int)$this->request->post['payment_country_id']);

			if (!oc_validate_length((string)$this->request->post['payment_postcode'], 2, 10)) {
				$json['error']['payment_postcode'] = $this->language->get('error_postcode');
				$json['error']['postcode'] = $this->language->get('error_postcode');
			}

			if (!$country_info) {
				$json['error']['payment_country'] = $this->language->get('error_country');
				$json['error']['country'] = $this->language->get('error_country');
			}

			$this->load->model('localisation/zone');

			$zone_total = $this->model_localisation_zone->getTotalZonesByCountryId((int)$this->request->post['payment_country_id']);

			if ($zone_total && !(int)$this->request->post['payment_zone_id']) {
				$json['error']['payment_zone'] = $this->language->get('error_zone');
				$json['error']['zone'] = $this->language->get('error_zone');
			}

			// Custom field validation
			$this->load->model('account/custom_field');
			
			if(isset($this->request->post['customer_group_id'])){
				$customer_group_id = $this->request->post['customer_group_id'];
			} else {
				$customer_group_id = $this->config->get('config_customer_group_id');
			}

			$custom_fields = $this->model_account_custom_field->getCustomFields($customer_group_id);

			$payment_custom_field = array();

			if (isset($this->request->post['payment_custom_field']) && is_array($this->request->post['payment_custom_field'])) {
				if (isset($this->request->post['payment_custom_field']['address']) && is_array($this->request->post['payment_custom_field']['address'])) {
					$payment_custom_field = $this->request->post['payment_custom_field']['address'];
				} else {
					$payment_custom_field = $this->request->post['payment_custom_field'];
				}
			}

			foreach ($custom_fields as $custom_field) {
				if ($custom_field['location'] == 'address') {
					$value = $payment_custom_field[$custom_field['custom_field_id']] ?? '';

					if ($custom_field['required'] && empty($value)) {
						$json['error']['payment_custom_field_' . $custom_field['custom_field_id']] = sprintf($this->language->get('error_custom_field'), $custom_field['name']);
						$json['error']['custom_field' . $custom_field['custom_field_id']] = sprintf($this->language->get('error_custom_field'), $custom_field['name']);
					} elseif (($custom_field['type'] == 'text') && !empty($custom_field['validation']) && !oc_validate_regex((string)$value, $custom_field['validation'])) {
						$json['error']['payment_custom_field_' . $custom_field['custom_field_id']] = sprintf($this->language->get('error_regex'), $custom_field['name']);
						$json['error']['custom_field' . $custom_field['custom_field_id']] = sprintf($this->language->get('error_regex'), $custom_field['name']);
					}
				}
			}

			if (!$json) {
				$this->load->model('localisation/country');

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
				
				$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
			
				$find = array(
					'{firstname}',
					'{lastname}',
					'{company}',
					'{address_1}',
					'{address_2}',
					'{city}',
					'{postcode}',
					'{zone}',
					'{zone_code}',
					'{country}'
				);

				$replace = array(
					'firstname'      => $this->request->post['payment_firstname'],
					'lastname'       => $this->request->post['payment_lastname'],
					'company'        => $this->request->post['payment_company'],
					'address_1'      => $this->request->post['payment_address_1'],
					'address_2'      => $this->request->post['payment_address_2'],
					'city'           => $this->request->post['payment_city'],
					'postcode'       => $this->request->post['payment_postcode'],
					'zone'           => $zone,
					'zone_code'      => $zone_code,
					'country'        => $country,
				);

				$payment_address = str_replace(array("\r\n", "\r", "\n"), ', ', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), ', ', trim(str_replace($find, $replace, $format))));

				$this->session->data['payment_address'] = array(
					'address_id'      => $this->request->post['payment_address'],
					'firstname'      => $this->request->post['payment_firstname'],
					'lastname'       => $this->request->post['payment_lastname'],
					'company'        => $this->request->post['payment_company'],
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
				
				if(isset($this->request->post['shipping_address_same']) && $this->cart->hasShipping()){
					unset($this->session->data['shipping_address']);
					unset($this->session->data['shipping_methods']);
					unset($this->session->data['shipping_method']);
					
					$this->session->data['shipping_address'] = $this->session->data['payment_address'];
					$this->tax->setShippingAddress($this->session->data['shipping_address']['country_id'], $this->session->data['shipping_address']['zone_id']);
					$json['shipping_address_same'] = true;
					$json['shipping_address_detail'] = $this->session->data['shipping_address'];
					$json['shipping_address'] = $payment_address;
				}

				$json['success'] = $this->language->get('text_address');
				$json['payment_address'] = $payment_address;
				
				unset($this->session->data['payment_method']);
				unset($this->session->data['payment_methods']);
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function methods() {
		$this->load->language('api/sale/payment_methods');
		$this->load->language('api/payment_methods');
		
		// Delete past shipping methods and method just in case there is an error
		unset($this->session->data['payment_methods']);
		unset($this->session->data['payment_method']);

		if (!isset($this->request->post['payment_country_id'])) {
			$this->request->post['payment_country_id'] = $this->config->get('config_country_id');
		}

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error'] = $this->language->get('error_permission');
		//} else {
			if (!isset($this->session->data['payment_address']) && isset($this->request->post['payment_country_id']) && isset($this->request->post['payment_zone_id'])) {
				$this->decodeAddressPostFields('payment');

				$this->load->model('localisation/country');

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
				
				if(isset($this->request->post['order_id']) && $this->request->post['order_id'] > 0){
					$this->load->model('checkout/order');
					$order_info = $this->model_checkout_order->getOrder($this->request->post['order_id']);
					if ($this->request->post['payment_zone_id'] == '') {
						if(isset($order_info['payment_zone_id']) && $order_info['payment_zone_id'] != ''){
							$this->request->post['payment_zone_id'] = $order_info['payment_zone_id'];
						}
					}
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
					'address_id'      => $this->request->post['payment_address'],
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
			
			if (!isset($this->session->data['payment_address'])) {
				$json['error'] = $this->language->get('error_address');
			}
			
			if (!$json) {
				// Payment Methods
				$json['payment_methods'] = array();

				$this->load->model('setting/extension');

				$results = $this->model_setting_extension->getExtensionsByType('payment');
				
				foreach ($results as $result) {
					if ($this->config->get('payment_' . $result['code'] . '_status')) {
						$this->load->model('extension/'.$result['extension'].'/payment/' . $result['code']);

						$method = $this->{'model_extension_'.$result['extension'].'_payment_' . $result['code']}->getMethods($this->session->data['payment_address']);

						if ($method) {
							$json['payment_methods'][$result['code']] = $method;
						}
					}
				}
				
				$this->load->model('extension/mequickordereditor/me_quick_order');
				$custom_payment_methods = $this->model_extension_mequickordereditor_me_quick_order->getPaymentMethods($this->session->data['payment_address']);
				
				if($custom_payment_methods){
					$json['payment_methods'] = array_merge($json['payment_methods'],$custom_payment_methods);
				}
				
				$sort_order = array();

				foreach ($json['payment_methods'] as $key => $value) {
					$sort_order[$key] = $value['sort_order'];
				}

				array_multisort($sort_order, SORT_ASC, $json['payment_methods']);

				if ($json['payment_methods']) {
					$this->session->data['payment_methods'] = $json['payment_methods'];
				} else {
					$json['error'] = $this->language->get('error_no_payment');
				}
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function method() {
		$this->load->language('api/sale/payment_method');
		$this->load->language('api/payment_method');

		// Delete old payment method so not to cause any issues if there is an error
		unset($this->session->data['payment_method']);

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error'] = $this->language->get('error_permission');
		//} else {
			if(!isset($this->session->data['payment_methods'])){
				if (!isset($this->session->data['payment_address']) && isset($this->request->post['payment_country_id']) && isset($this->request->post['payment_zone_id'])) {
					$this->decodeAddressPostFields('payment');

					$this->load->model('localisation/country');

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
					
					if(isset($this->request->post['order_id']) && $this->request->post['order_id'] > 0){
						$this->load->model('checkout/order');
						$order_info = $this->model_checkout_order->getOrder($this->request->post['order_id']);
						if ($this->request->post['payment_zone_id'] == '') {
							if(isset($order_info['payment_zone_id']) && $order_info['payment_zone_id'] != ''){
								$this->request->post['payment_zone_id'] = $order_info['payment_zone_id'];
							}
						}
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
						'address_id'      => $this->request->post['payment_address'],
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
			
			// Payment Address
			if (!isset($this->session->data['payment_address'])) {
				$json['error'] = $this->language->get('error_address');
			}
			
			// Payment Method
			if (empty($this->session->data['payment_methods'])) {
				$json['error'] = $this->language->get('error_no_payment');
			} elseif (!isset($this->request->get['payment_method'])) {
				$json['error'] = $this->language->get('error_no_payment');
			} elseif (!isset($this->session->data['payment_methods'][$this->request->get['payment_method']])) {
				$json['error'] = $this->language->get('error_no_payment');
			}

			if (!$json) {
				$this->session->data['payment_method'] = $this->session->data['payment_methods'][$this->request->get['payment_method']];

				$json['success'] = $this->language->get('text_success');
			}
		//}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
