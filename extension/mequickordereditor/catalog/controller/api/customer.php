<?php
namespace Opencart\Catalog\Controller\Extension\Mequickordereditor\Api;
use \Opencart\System\Helper as Helper;
class Customer extends \Opencart\System\Engine\Controller {
	use AddressDecode;
	
	public function index() {
		$this->load->language('api/sale/customer');
		$this->load->language('api/customer');

		// remove ALL existing order-related data from session when switching customers
		// to prevent data from a previous customer/order leaking into the new one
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

		$json = array();

		//if (!isset($this->session->data['api_id'])) {
			//$json['error']['warning'] = $this->language->get('error_permission');
		//} else {
			// Add keys for missing post vars
			$keys = array(
				'customer_id',
				'customer_group_id',
				'firstname',
				'lastname',
				'email',
				'telephone',
			);

			foreach ($keys as $key) {
				if (!isset($this->request->post[$key])) {
					$this->request->post[$key] = '';
				}
			}

			$this->decodeCustomerPostFields();

			// Customer
			if ($this->request->post['customer_id']) {
				$this->load->model('account/customer');

				$customer_info = $this->model_account_customer->getCustomer($this->request->post['customer_id']);
				// if (!$customer_info || !$this->customer->login($customer_info['email'], '', true)) {
				// 	$json['error']['warning'] = $this->language->get('error_customer');
				// }

				if (!$customer_info || !$customer_info['status']) {
					$json['error']['warning'] = $this->language->get('error_customer');
				} else {
					// set session customer_id directly using the known customer_id
					$this->session->data['customer_id'] = (int)$customer_info['customer_id'];
				}
			}

			if ((oc_strlen(trim($this->request->post['firstname'])) < 1) || (oc_strlen(trim($this->request->post['firstname'])) > 32)) {
				$json['error']['firstname'] = $this->language->get('error_firstname');
			}

			if ((oc_strlen(trim($this->request->post['lastname'])) < 1) || (oc_strlen(trim($this->request->post['lastname'])) > 32)) {
				$json['error']['lastname'] = $this->language->get('error_lastname');
			}

			if ((oc_strlen($this->request->post['email']) > 96) || (!filter_var($this->request->post['email'], FILTER_VALIDATE_EMAIL))) {
				$json['error']['email'] = $this->language->get('error_email');
			}

			if ((oc_strlen($this->request->post['telephone']) < 3) || (oc_strlen($this->request->post['telephone']) > 32)) {
				$json['error']['telephone'] = $this->language->get('error_telephone');
			}

			// Customer Group
			if(isset($this->request->post['customer_group_id'])){
				$customer_group_id = $this->request->post['customer_group_id'];
			} else {
				$customer_group_id = $this->config->get('config_customer_group_id');
			}

			// Custom field validation
			$this->load->model('account/custom_field');

			$custom_fields = $this->model_account_custom_field->getCustomFields($customer_group_id);

			foreach ($custom_fields as $custom_field) {
				if ($custom_field['location'] == 'account') { 
					if ($custom_field['required'] && empty(trim($this->request->post['custom_field'][$custom_field['location']][$custom_field['custom_field_id']]))) {
						$json['error']['custom_field' . $custom_field['custom_field_id']] = sprintf($this->language->get('error_custom_field'), $custom_field['name']);
					} elseif (($custom_field['type'] == 'text') && !empty($custom_field['validation']) && !filter_var($this->request->post['custom_field'][$custom_field['location']][$custom_field['custom_field_id']], FILTER_VALIDATE_REGEXP, array('options' => array('regexp' => $custom_field['validation'])))) {
						$json['error']['custom_field' . $custom_field['custom_field_id']] = sprintf($this->language->get('error_custom_field'), $custom_field['name']);
					}
				}
			}

			if (!$json) {
				// Log the customer in
				$this->customer->login($this->request->post['email'], '', true);
				$this->session->data['customer'] = array(
					'customer_id'       => $this->request->post['customer_id'],
					'customer_group_id' => $customer_group_id,
					'firstname'         => $this->request->post['firstname'],
					'lastname'          => $this->request->post['lastname'],
					'email'             => $this->request->post['email'],
					'telephone'         => $this->request->post['telephone'],
					'custom_field'      => isset($this->request->post['custom_field']['account']) ? $this->request->post['custom_field']['account'] : array()
				);

				$json['success'] = $this->language->get('text_success');
			}
		//}
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
