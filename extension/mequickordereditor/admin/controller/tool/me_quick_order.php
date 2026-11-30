<?php
namespace Opencart\Admin\Controller\Extension\Mequickordereditor\Tool;
class Mequickorder extends \Opencart\System\Engine\Controller {
	
	private $error = array();

	public function index() {
		$this->load->language('extension/mequickordereditor/me_quick_order');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('sale/order');
		$this->load->model('extension/mequickordereditor/me_quick_order');
		$this->model_extension_mequickordereditor_me_quick_order->Createtable();

		$this->getForm();
	}

	public function edit() {
		$this->load->language('extension/mequickordereditor/me_quick_order');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('sale/order');

		$this->getForm();
	}
	
	public function getForm() {
		// generate a unique token for this Quick Order form instance.
		// each tab/form gets its own token so multiple tabs don't share
		// same catalog session, preventing order data from mixing.
		$data['quick_order_token'] = bin2hex(random_bytes(16));
		$data['show_qo_debug'] = isset($this->request->get['qo_debug']) && $this->request->get['qo_debug'] == '1';

		$data['text_form'] = !isset($this->request->get['order_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

		$url = '';

		if (isset($this->request->get['filter_order_id'])) {
			$url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
		}

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_order_status'])) {
			$url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
		}
		
		if (isset($this->request->get['filter_order_status_id'])) {
			$url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
		}
			
		if (isset($this->request->get['filter_total'])) {
			$url .= '&filter_total=' . $this->request->get['filter_total'];
		}

		if (isset($this->request->get['filter_date_added'])) {
			$url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
		}

		if (isset($this->request->get['filter_date_modified'])) {
			$url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/mequickordereditor/tool/me_quick_order', 'user_token=' . $this->session->data['user_token'] . $url, true)
		);

		$data['cancel'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'] . $url, true);
		$data['settings'] = $this->url->link('extension/mequickordereditor/module/me_quick_order_setting', 'user_token=' . $this->session->data['user_token'], true);

		$data['user_token'] = $this->session->data['user_token'];
		$data['admin_id'] = $this->user->getId();

		if (isset($this->request->get['order_id'])) {
			$order_info = $this->model_sale_order->getOrder($this->request->get['order_id']);
		}
		
		if(isset($this->request->get['order_default']) && $this->request->get['order_default'] == 1){
			$data['location'] = str_replace('&amp;','&',$this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'], true));
		}else{
			$data['location'] = str_replace('&amp;','&',$this->url->link('extension/meordermanager/me_order_manager', 'user_token=' . $this->session->data['user_token'], true));
		}

		if (VERSION >= '4.0.2.1') {
			$data['seperator'] = '.';
		} else {
			$data['seperator'] = '|';
		}

		/* Code changed on 25-03-2023 start */
		$order_default = isset($this->request->get['order_default']) ? '&order_default=1' : '';
		$data['location_paymentlink'] = str_replace('&amp;','&',$this->url->link('extension/mequickordereditor/tool/me_quick_order', 'user_token=' . $this->session->data['user_token'] . $order_default, true));
		$data['me_quick_order_setting_plstatus'] = $this->config->get('module_me_quick_order_setting_plstatus');
		/* Code changed on 25-03-2023 end */
		
		$data['me_quick_order_setting_payment_same_shipping'] = $this->config->get('module_me_quick_order_setting_payment_same_shipping');
		$data['me_quick_order_setting_payment_field'] = $this->config->get('module_me_quick_order_setting_payment_field');
		$data['me_quick_order_setting_shipping_field'] = $this->config->get('module_me_quick_order_setting_shipping_field');
		
		if (!empty($order_info)) {
			$data['order_id'] = $this->request->get['order_id'];
			$data['order_total'] = $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value']);
			$data['store_id'] = $order_info['store_id'];
			$data['store_url'] = HTTP_CATALOG;

			$data['customer'] = $order_info['firstname'].' '.$order_info['lastname'];
			$data['customer_id'] = $order_info['customer_id'];
			$data['customer_group_id'] = $order_info['customer_group_id'];
			$data['firstname'] = $order_info['firstname'];
			$data['lastname'] = $order_info['lastname'] ? $order_info['lastname'] : '.';
			$data['email'] = $order_info['email'];
			$data['telephone'] = $order_info['telephone'];
			$data['account_custom_field'] = $order_info['custom_field'];
			
			$this->load->model('customer/customer');

			$data['addresses'] = $this->model_customer_customer->getAddresses($order_info['customer_id']);
			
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
				'firstname' => $order_info['payment_firstname'],
				'lastname'  => $order_info['payment_lastname'],
				'company'   => $order_info['payment_company'],
				'address_1' => $order_info['payment_address_1'],
				'address_2' => $order_info['payment_address_2'],
				'city'      => $order_info['payment_city'],
				'postcode'  => $order_info['payment_postcode'],
				'zone'      => $order_info['payment_zone'],
				'zone_code' => $order_info['payment_zone_code'],
				'country'   => $order_info['payment_country']
			);

			$data['payment_address'] = str_replace(array("\r\n", "\r", "\n"), ', ', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), ', ', trim(str_replace($find, $replace, $format))));
			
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
				'firstname' => $order_info['shipping_firstname'],
				'lastname'  => $order_info['shipping_lastname'],
				'company'   => $order_info['shipping_company'],
				'address_1' => $order_info['shipping_address_1'],
				'address_2' => $order_info['shipping_address_2'],
				'city'      => $order_info['shipping_city'],
				'postcode'  => $order_info['shipping_postcode'],
				'zone'      => $order_info['shipping_zone'],
				'zone_code' => $order_info['shipping_zone_code'],
				'country'   => $order_info['shipping_country']
			);

			$data['shipping_address'] = str_replace(array("\r\n", "\r", "\n"), ', ', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), ', ', trim(str_replace($find, $replace, $format))));

			$data['payment_address_id'] = $order_info['payment_address_id'];
			$data['payment_firstname'] = $order_info['payment_firstname'];
			$data['payment_lastname'] = $order_info['payment_lastname'];
			$data['payment_company'] = $order_info['payment_company'];
			$data['payment_address_1'] = $order_info['payment_address_1'];
			$data['payment_address_2'] = $order_info['payment_address_2'];
			$data['payment_city'] = $order_info['payment_city'];
			$data['payment_postcode'] = $order_info['payment_postcode'];
			$data['payment_country_id'] = $order_info['payment_country_id'];
			$data['payment_zone_id'] = $order_info['payment_zone_id'];
			$data['payment_custom_field'] = $order_info['payment_custom_field'];
			
			if (is_array($order_info['payment_method'])) {
				$data['payment_code'] = $order_info['payment_method']['code'] ?? $order_info['payment_code'] ?? '';
				$data['payment_method'] = $order_info['payment_method']['name'] ?? '';
			} else {
				$data['payment_code'] = $order_info['payment_code'];
				$data['payment_method'] = $order_info['payment_method'];
			}

			$data['shipping_address_id'] = $order_info['shipping_address_id'];
			$data['shipping_firstname'] = $order_info['shipping_firstname'];
			$data['shipping_lastname'] = $order_info['shipping_lastname'];
			$data['shipping_company'] = $order_info['shipping_company'];
			$data['shipping_address_1'] = $order_info['shipping_address_1'];
			$data['shipping_address_2'] = $order_info['shipping_address_2'];
			$data['shipping_city'] = $order_info['shipping_city'];
			$data['shipping_postcode'] = $order_info['shipping_postcode'];
			$data['shipping_country_id'] = $order_info['shipping_country_id'];
			$data['shipping_zone_id'] = $order_info['shipping_zone_id'];
			$data['shipping_custom_field'] = $order_info['shipping_custom_field'];
			
			if (is_array($order_info['shipping_method'])) {
				$data['shipping_code'] = $order_info['shipping_method']['code'] ?? $order_info['shipping_code'] ?? '';
				$data['shipping_method'] = $order_info['shipping_method']['name'] ?? '';
			} else {
				$data['shipping_code'] = $order_info['shipping_code'];
				$data['shipping_method'] = $order_info['shipping_method'];
			}

			$data['custom_shipping_price'] = (isset($order_info['custom_shipping_price']) && $order_info['custom_shipping_price'] != '0.0000') ? $order_info['custom_shipping_price'] : '';

			// Products
			$data['order_products'] = array();

			$products = $this->model_sale_order->getProducts($this->request->get['order_id']);

			foreach ($products as $product) {
				$this->load->model('catalog/product');
				$this->load->model('tool/image');
				$product_info = $this->model_catalog_product->getProduct($product['product_id']);
				if ($product_info) {
					if ($product_info['image']) {
						$image = $this->model_tool_image->resize($product_info['image'], 50, 50);
					} else {
						$image = $this->model_tool_image->resize('placeholder.png', 50, 50);
					}
				}else {
					$image = $this->model_tool_image->resize('placeholder.png', 50, 50);
				}
				
				$order_options = $this->model_sale_order->getOptions($this->request->get['order_id'], $product['order_product_id']);

				// Map custom option names (product_option_id = 0) to their cart string keys
				$name_to_key = [
					'Patient Profile' => 'patient_profile',
					'Script Detail'   => 'script_detail',
					'E-Script Token'  => 'e_script_token',
					'Pet Name'        => 'petname',
					'Prescript Detail' => 'prescription_status',
					'Has your healthcare practitioner recommended this product?' => 'practitioner_recom',
					'Are you currently taking any medications or supplements?'   => 'practitioner_q1',
					'Are you pregnant, planning to become pregnant, or currently breastfeeding?' => 'practitioner_q2',
					'Do you have any known allergies or sensitivities?' => 'practitioner_q3',
				];

				foreach ($order_options as &$order_option) {
					if ($order_option['product_option_id'] == 0 && isset($name_to_key[$order_option['name']])) {
						$order_option['option_key'] = $name_to_key[$order_option['name']];
					} else {
						$order_option['option_key'] = $order_option['product_option_id'];
					}
				}
				unset($order_option);

				$data['order_products'][] = array(
					'product_id' => $product['product_id'],
					'name'       => $product['name'],
					'model'      => $product['model'],
					'sku'      => isset($product['sku']) ? $product['sku'] : '',
					'is_fridgeline' => !empty($product_info['fridgeline']),
					'is_dangerous_good' => !empty($product_info['dangerous_good']),
					'image'      => $image,
					'option'     => $order_options,
					'quantity'   => $product['quantity'],
					'price'      => $product['price'],
					'total'      => $product['total'],
					'reward'     => $product['reward']
				);
			}

			// Vouchers
			//$data['order_vouchers'] = $this->model_sale_order->getVouchers($this->request->get['order_id']);

			$data['coupon'] = '';
			$data['voucher'] = '';
			$data['reward'] = '';

			$data['order_totals'] = array();

			$order_totals = $this->model_sale_order->getTotals($this->request->get['order_id']);

			foreach ($order_totals as $order_total) {
				$data['order_totals'][] = array(
					'title' => $order_total['title'],
					'text'  => $this->currency->format($order_total['value'], $order_info['currency_code'], $order_info['currency_value'])
				);
				// If coupon, voucher or reward points
				$start = strpos($order_total['title'], '(') + 1;
				$end = strrpos($order_total['title'], ')');

				if ($start && $end) {
					$data[$order_total['code']] = substr($order_total['title'], $start, $end - $start);
				}
			}
			$this->load->model('extension/mequickordereditor/me_quick_order');
			$data['custom_totals'] = $this->model_extension_mequickordereditor_me_quick_order->getcustomtotalbyorderid($this->request->get['order_id']);

			$data['order_status_id'] = $order_info['order_status_id'];
			$data['comment'] = $order_info['comment'];
			$data['affiliate_id'] = $order_info['affiliate_id'];
			if ($data['affiliate_id']) {
				$data['affiliate'] = $order_info['affiliate_firstname'] . ' ' . $order_info['affiliate_lastname'];
			}
			$data['currency_code'] = $order_info['currency_code'];
			$data['language_id'] = $order_info['language_id'];
			$data['credit'] = $this->model_extension_mequickordereditor_me_quick_order->getstorecredit($order_info['order_id']);
			/* Code changed on 25-03-2023 start */
			$paymentlinkinfo = $this->model_extension_mequickordereditor_me_quick_order->getPaymentLink($order_info['order_id']);
			if ($paymentlinkinfo) {
				$data['paymentlinkinfo'] = HTTP_CATALOG.'index.php?route=extension/mequickordereditor/mepayorder&code='.base64_encode($paymentlinkinfo['code']);
			} else {
				$data['paymentlinkinfo'] = '';
			}
			/* Code changed on 25-03-2023 end */
		} else {
			$data['order_id'] = 0;
			$data['order_total'] = 0;
			$data['store_id'] = 0;
			$data['store_url'] = HTTP_CATALOG;
			
			$data['customer'] = '';
			$data['customer_id'] = '';
			$data['customer_group_id'] = $this->config->get('config_customer_group_id');
			$data['firstname'] = '';
			$data['lastname'] = '';
			$data['email'] = '';
			$data['telephone'] = '';
			$data['customer_custom_field'] = array();

			$data['addresses'] = array();

			$data['payment_firstname'] = '';
			$data['payment_lastname'] = '';
			$data['payment_company'] = '';
			$data['payment_address_1'] = '';
			$data['payment_address_2'] = '';
			$data['payment_city'] = '';
			$data['payment_postcode'] = '';
			$data['payment_country_id'] = $this->config->get('module_me_quick_order_setting_country_id');
			$data['payment_zone_id'] = $this->config->get('module_me_quick_order_setting_zone_id');
			$data['payment_custom_field'] = array();
			$data['payment_method'] = '';
			$data['payment_code'] = '';

			$data['shipping_firstname'] = '';
			$data['shipping_lastname'] = '';
			$data['shipping_company'] = '';
			$data['shipping_address_1'] = '';
			$data['shipping_address_2'] = '';
			$data['shipping_city'] = '';
			$data['shipping_postcode'] = '';
			$data['shipping_country_id'] = $this->config->get('module_me_quick_order_setting_country_id');
			$data['shipping_zone_id'] = $this->config->get('module_me_quick_order_setting_zone_id');
			$data['shipping_custom_field'] = array();
			$data['shipping_method'] = '';
			$data['shipping_code'] = '';

			$data['order_products'] = array();
			$data['order_vouchers'] = array();
			$data['order_totals'] = array();

			$data['order_status_id'] = $this->config->get('config_order_status_id');
			$data['comment'] = '';
			$data['affiliate_id'] = '';
			$data['affiliate'] = '';
			$data['currency_code'] = $this->config->get('config_currency');
			$data['language_id'] = $this->config->get('config_language_id');

			$data['coupon'] = '';
			$data['voucher'] = '';
			$data['reward'] = '';
			$data['credit'] = '';
			$data['custom_shipping_price'] = '';
			/* Code changed on 25-03-2023 start */
			$data['paymentlinkinfo'] = '';
			/* Code changed on 25-03-2023 end */
		}

		$data['country_id'] = $this->config->get('me_quick_order_setting_country_id');
		
		// Stores
		$this->load->model('setting/store');

		$data['stores'] = array();

		$data['stores'][] = array(
			'store_id' => 0,
			'name'     => $this->language->get('text_default')
		);

		$results = $this->model_setting_store->getStores();

		foreach ($results as $result) {
			$data['stores'][] = array(
				'store_id' => $result['store_id'],
				'name'     => $result['name']
			);
		}

		// Customer Groups
		$this->load->model('customer/customer_group');

		$data['customer_groups'] = $this->model_customer_customer_group->getCustomerGroups();

		// Custom Fields
		$this->load->model('customer/custom_field');

		$data['custom_fields'] = array();

		$filter_data = array(
			'sort'  => 'cf.sort_order',
			'order' => 'ASC'
		);

		$custom_fields = $this->model_extension_mequickordereditor_me_quick_order->getallCustomFields($filter_data);

		foreach ($custom_fields as $custom_field) {
			$data['custom_fields'][] = array(
				'custom_field_id'    => $custom_field['custom_field_id'],
				'custom_field_value' => $this->model_customer_custom_field->getCustomFieldValues($custom_field['custom_field_id']),
				'name'               => $custom_field['name'],
				'value'              => $custom_field['value'],
				'type'               => $custom_field['type'],
				'location'           => $custom_field['location'],
				'sort_order'         => $custom_field['sort_order']
			);
		}

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();
		
		/* Code changed on 20-11-2022 start */
		$this->load->model('localisation/tax_class');

		$data['tax_classes'] = $this->model_localisation_tax_class->getTaxClasses();
		/* Code changed on 20-11-2022 end */

		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		$this->load->model('localisation/country');

		$data['countries'] = $this->model_localisation_country->getCountries();

		$this->load->model('localisation/currency');

		$data['currencies'] = $this->model_localisation_currency->getCurrencies();

		$data['voucher_min'] = $this->config->get('config_voucher_min');

		// $this->load->model('sale/voucher_theme');

		// $data['voucher_themes'] = $this->model_sale_voucher_theme->getVoucherThemes();

		// API login
		$data['catalog'] = HTTP_CATALOG;
		
		$data['me_quick_order_setting_cstatus'] = $this->config->get('module_me_quick_order_setting_cstatus');
		$data['me_quick_order_setting_vstatus'] = $this->config->get('module_me_quick_order_setting_vstatus');
		$data['me_quick_order_setting_rstatus'] = $this->config->get('module_me_quick_order_setting_rstatus');
		$data['me_quick_order_setting_astatus'] = $this->config->get('module_me_quick_order_setting_astatus');
		$data['me_quick_order_setting_crstatus'] = $this->config->get('module_me_quick_order_setting_crstatus');
		$data['me_quick_order_setting_customfeedisstatus'] = $this->config->get('module_me_quick_order_setting_customfeedisstatus');
		$data['me_quick_order_setting_override_price'] = $this->config->get('module_me_quick_order_setting_override_price');
		$data['me_quick_order_setting_override_shipping_price'] = $this->config->get('module_me_quick_order_setting_override_shipping_price');

		if (!$data['me_quick_order_setting_override_shipping_price']) {
			$data['custom_shipping_price'] = '';
		}

		if (VERSION > '4.0.2.3') {
			$data['address_sep'] = 'address';
		} else {
			$data['address_sep'] = 'customer';
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/mequickordereditor/me_quick_order', $data));
	}
	
	public function addCustomer() {
		$this->load->language('extension/mequickordereditor/me_quick_order');

		$json = array();
		
		if ($this->request->server['REQUEST_METHOD'] == 'POST') {
			$this->load->model('extension/mequickordereditor/me_quick_order');

			foreach (['firstname', 'lastname', 'email', 'telephone'] as $field) {
				if (isset($this->request->post[$field]) && is_string($this->request->post[$field])) {
					$this->request->post[$field] = oc_decode_entities($this->request->post[$field]);
				}
			}

			if ((oc_strlen(trim($this->request->post['firstname'])) < 1) || (oc_strlen(trim($this->request->post['firstname'])) > 32)) {
				$json['error']['firstname'] = $this->language->get('error_firstname');
			}

			if ((oc_strlen(trim($this->request->post['lastname'])) < 1) || (oc_strlen(trim($this->request->post['lastname'])) > 32)) {
				$json['error']['lastname'] = $this->language->get('error_lastname');
			}

			if ((oc_strlen($this->request->post['email']) > 96) || !filter_var($this->request->post['email'], FILTER_VALIDATE_EMAIL)) {
				$json['error']['email'] = $this->language->get('error_email');
			}

			if ($this->model_extension_mequickordereditor_me_quick_order->getTotalCustomersByEmail($this->request->post['email'])) {
				$json['error']['warning'] = $this->language->get('error_exists');
			}

			if ((oc_strlen($this->request->post['telephone']) < 3) || (oc_strlen($this->request->post['telephone']) > 32)) {
				$json['error']['telephone'] = $this->language->get('error_telephone');
			}
			
			if ((oc_strlen(html_entity_decode($this->request->post['password'], ENT_QUOTES, 'UTF-8')) < 4) || (oc_strlen(html_entity_decode($this->request->post['password'], ENT_QUOTES, 'UTF-8')) > 40)) {
				$json['error']['password'] = $this->language->get('error_password');
			}
			
			// Customer Group
			if(isset($this->request->post['customer_group_id'])){
				$customer_group_id = $this->request->post['customer_group_id'];
			} else {
				$customer_group_id = $this->config->get('config_customer_group_id');
			}

			// Custom field validation
			$custom_fields = $this->model_extension_mequickordereditor_me_quick_order->getCustomFields($customer_group_id);

			foreach ($custom_fields as $custom_field) {
				if ($custom_field['location'] == 'account') { 
					if ($custom_field['required'] && empty(trim($this->request->post['custom_field'][$custom_field['location']][$custom_field['custom_field_id']]))) {
						$json['error']['custom_field' . $custom_field['custom_field_id']] = sprintf($this->language->get('error_custom_field'), $custom_field['name']);
					} elseif (($custom_field['type'] == 'text') && !empty($custom_field['validation']) && !filter_var($this->request->post['custom_field'][$custom_field['location']][$custom_field['custom_field_id']], FILTER_VALIDATE_REGEXP, array('options' => array('regexp' => $custom_field['validation'])))) {
						$json['error']['custom_field' . $custom_field['custom_field_id']] = sprintf($this->language->get('error_custom_field'), $custom_field['name']);
					}
				}
			}

			if (!isset($json['error'])) {
				$this->model_extension_mequickordereditor_me_quick_order->addCustomer($this->request->post);

				$json['success'] = $this->language->get('text_success');
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	// Change log 25-11-2022 begin
	public function addAddress() {
		$this->load->language('extension/mequickordereditor/me_quick_order');

		$json = array();
		
		if(isset($this->request->get['customer_id'])){
			$customer_id = $this->request->get['customer_id'];
		}else{
			$customer_id = 0;
		}
		
		if(isset($this->request->get['customer_group_id'])){
			$customer_group_id = $this->request->get['customer_group_id'];
		}else{
			$customer_group_id = 0;
		}
		
		if ($this->request->server['REQUEST_METHOD'] == 'POST') {
			$this->load->model('extension/mequickordereditor/me_quick_order');

			foreach (['firstname', 'lastname', 'company', 'address_1', 'address_2', 'city', 'postcode'] as $field) {
				if (isset($this->request->post[$field]) && is_string($this->request->post[$field])) {
					$this->request->post[$field] = oc_decode_entities($this->request->post[$field]);
				}
			}
			
			if(!$customer_id){
				$json['error']['not_register'] = $this->language->get('error_not_register');
			}

			if ((oc_strlen(trim($this->request->post['firstname'])) < 1) || (oc_strlen(trim($this->request->post['firstname'])) > 32)) {
				$json['error']['firstname'] = $this->language->get('error_firstname');
			}

			if ((oc_strlen(trim($this->request->post['lastname'])) < 1) || (oc_strlen(trim($this->request->post['lastname'])) > 32)) {
				$json['error']['lastname'] = $this->language->get('error_lastname');
			}

			if ((oc_strlen(trim($this->request->post['address_1'])) < 3) || (oc_strlen(trim($this->request->post['address_1'])) > 128)) {
				$json['error']['address_1'] = $this->language->get('error_address_1');
			}

			if ((oc_strlen(trim($this->request->post['city'])) < 2) || (oc_strlen(trim($this->request->post['city'])) > 128)) {
				$json['error']['city'] = $this->language->get('error_city');
			}

			$this->load->model('localisation/country');
			$this->load->model('customer/customer');

			$country_info = $this->model_localisation_country->getCountry($this->request->post['country_id']);

			if ($country_info && $country_info['postcode_required'] && (oc_strlen(trim($this->request->post['postcode'])) < 2 || oc_strlen(trim($this->request->post['postcode'])) > 10)) {
				$json['error']['postcode'] = $this->language->get('error_postcode');
			}

			if ($this->request->post['country_id'] == '' || !is_numeric($this->request->post['country_id'])) {
				$json['error']['country'] = $this->language->get('error_country');
			}

			if (!isset($this->request->post['zone_id']) || $this->request->post['zone_id'] == '' || !is_numeric($this->request->post['zone_id'])) {
				$json['error']['zone'] = $this->language->get('error_zone');
			}

			// Custom field validation
			$custom_fields = $this->model_extension_mequickordereditor_me_quick_order->getCustomFields($customer_group_id);

			foreach ($custom_fields as $custom_field) {
				if ($custom_field['location'] == 'address') {
					if ($custom_field['required'] && empty($this->request->post['custom_field'][$custom_field['location']][$custom_field['custom_field_id']])) {
						$json['error']['custom_field'][$custom_field['custom_field_id']] = sprintf($this->language->get('error_custom_field'), $custom_field['name']);
					} elseif (($custom_field['type'] == 'text') && !empty($custom_field['validation']) && !filter_var($this->request->post['custom_field'][$custom_field['location']][$custom_field['custom_field_id']], FILTER_VALIDATE_REGEXP, array('options' => array('regexp' => $custom_field['validation'])))) {
						$json['error']['custom_field'][$custom_field['custom_field_id']] = sprintf($this->language->get('error_custom_field'), $custom_field['name']);
					}
				}
			}

			if (!isset($json['error'])) {
				$this->model_extension_mequickordereditor_me_quick_order->addAddress($this->request->post,$customer_id);

				$json['success'] = $this->language->get('text_success_addess');
				$json['address']  = $this->model_customer_customer->getAddresses($customer_id);
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	// Change log 25-11-2022 finish
	
	public function pautocomplete() {
		$json = array();

		if (isset($this->request->get['filter_name']) || isset($this->request->get['filter_model'])) {
			$this->load->model('catalog/product');
			$this->load->model('catalog/option');
			$this->load->model('extension/mequickordereditor/me_quick_order');
			$this->load->model('tool/image');

			if (isset($this->request->get['page'])) {
				$page = (int)$this->request->get['page'];
			} else {
				$page = 1;
			}

			if (isset($this->request->get['filter_name'])) {
				$filter_name = $this->request->get['filter_name'];
			} else {
				$filter_name = '';
			}

			if (isset($this->request->get['filter_model'])) {
				$filter_model = $this->request->get['filter_model'];
			} else {
				$filter_model = '';
			}

			if (isset($this->request->get['limit'])) {
				$limit = (int)$this->request->get['limit'];
			} else {
				$limit = 5;
			}

			$filter_data = array(
				'filter_name'  => $filter_name,
				'filter_model' => $filter_model,
				'start'        => ($page - 1) * $limit,
				'limit'        => $limit
			);

			$product_total = $this->model_extension_mequickordereditor_me_quick_order->getTotalProducts($filter_data);

			$results = $this->model_extension_mequickordereditor_me_quick_order->getProducts($filter_data);
			$json['products'] = array();
			foreach ($results as $result) {
				$option_data = array();

				$product_options = $this->model_catalog_product->getOptions($result['product_id']);

				foreach ($product_options as $product_option) {
					$option_info = $this->model_catalog_option->getOption($product_option['option_id']);

					if ($option_info) {
						$product_option_value_data = array();

						foreach ($product_option['product_option_value'] as $product_option_value) {
							$option_value_info = $this->model_catalog_option->getValue($product_option_value['option_value_id']);

							if ($option_value_info) {
								$product_option_value_data[] = array(
									'product_option_value_id' => $product_option_value['product_option_value_id'],
									'option_value_id'         => $product_option_value['option_value_id'],
									'name'                    => $option_value_info['name'],
									'price'                   => (float)$product_option_value['price'] ? $this->currency->format($product_option_value['price'], $this->config->get('config_currency')) : false,
									'price_prefix'            => $product_option_value['price_prefix']
								);
							}
						}

						$option_data[] = array(
							'product_option_id'    => $product_option['product_option_id'],
							'product_option_value' => $product_option_value_data,
							'option_id'            => $product_option['option_id'],
							'name'                 => $option_info['name'],
							'type'                 => $option_info['type'],
							'value'                => $product_option['value'],
							'required'             => $product_option['required']
						);
					}
				}
				
				if (is_file(DIR_IMAGE . $result['image'])) {
					$image = $this->model_tool_image->resize($result['image'], 80, 80);
				} else {
					$image = $this->model_tool_image->resize('no_image.png', 80, 80);
				}

				$json['products'][] = array(
					'product_id' => $result['product_id'],
					'image' => $image,
					'name'       => strip_tags(html_entity_decode($result['name'], ENT_QUOTES, 'UTF-8')),
					'model'      => $result['model'],
					'option'     => $option_data,
					'price'      => $result['price']
				);
			}

			$url = '';

			if (isset($this->request->get['filter_name'])) {
				$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
			}

			if (isset($this->request->get['filter_model'])) {
				$url .= '&filter_model=' . urlencode(html_entity_decode($this->request->get['filter_model'], ENT_QUOTES, 'UTF-8'));
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['limit'])) {
				$url .= '&limit=' . $this->request->get['limit'];
			}

			if (VERSION >= '4.0.2.1') {
				$data['seperator'] = '.';
			} else {
				$data['seperator'] = '|';
			}

			$json['pagination'] = $this->load->controller('common/pagination', [
				'total' => $product_total,
				'page'  => $page,
				'limit' => $this->config->get('config_pagination_admin'),
				'url'   => $this->url->link('extension/mequickordereditor/me_quick_order'.$data['seperator'].'pautocomplete', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
			]);

			$json['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($product_total - $limit)) ? $product_total : ((($page - 1) * $limit) + $limit), $product_total, ceil($product_total / $limit));
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function getproductprice($product_id,$quantity,$option,$customer_group_id) {
		$product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_to_store p2s LEFT JOIN " . DB_PREFIX . "product p ON (p2s.product_id = p.product_id) LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id) WHERE p2s.store_id = '" . (int)$this->config->get('config_store_id') . "' AND p2s.product_id = '" . (int)$product_id . "' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "' AND p.date_available <= NOW() AND p.status = '1'");
		
		$totalprice = 0;
		if ($product_query->num_rows && ($quantity > 0)) {
			$option_price = 0;
			$option_points = 0;
			$option_weight = 0;

			$option_data = array();

			foreach ($option as $product_option_id => $value) {
				$option_query = $this->db->query("SELECT po.product_option_id, po.option_id, od.name, o.type FROM " . DB_PREFIX . "product_option po LEFT JOIN `" . DB_PREFIX . "option` o ON (po.option_id = o.option_id) LEFT JOIN " . DB_PREFIX . "option_description od ON (o.option_id = od.option_id) WHERE po.product_option_id = '" . (int)$product_option_id . "' AND po.product_id = '" . (int)$product_id . "' AND od.language_id = '" . (int)$this->config->get('config_language_id') . "'");

				if ($option_query->num_rows) {
					if ($option_query->row['type'] == 'select' || $option_query->row['type'] == 'radio') {
						$option_value_query = $this->db->query("SELECT pov.option_value_id, ovd.name, pov.quantity, pov.subtract, pov.price, pov.price_prefix, pov.points, pov.points_prefix, pov.weight, pov.weight_prefix FROM " . DB_PREFIX . "product_option_value pov LEFT JOIN " . DB_PREFIX . "option_value ov ON (pov.option_value_id = ov.option_value_id) LEFT JOIN " . DB_PREFIX . "option_value_description ovd ON (ov.option_value_id = ovd.option_value_id) WHERE pov.product_option_value_id = '" . (int)$value . "' AND pov.product_option_id = '" . (int)$product_option_id . "' AND ovd.language_id = '" . (int)$this->config->get('config_language_id') . "'");

						if ($option_value_query->num_rows) {
							if ($option_value_query->row['price_prefix'] == '+') {
								$option_price += $option_value_query->row['price'];
							} elseif ($option_value_query->row['price_prefix'] == '-') {
								$option_price -= $option_value_query->row['price'];
							}
						}
					} elseif ($option_query->row['type'] == 'checkbox' && is_array($value)) {
						foreach ($value as $product_option_value_id) {
							$option_value_query = $this->db->query("SELECT pov.option_value_id, pov.quantity, pov.subtract, pov.price, pov.price_prefix, pov.points, pov.points_prefix, pov.weight, pov.weight_prefix, ovd.name FROM " . DB_PREFIX . "product_option_value pov LEFT JOIN " . DB_PREFIX . "option_value_description ovd ON (pov.option_value_id = ovd.option_value_id) WHERE pov.product_option_value_id = '" . (int)$product_option_value_id . "' AND pov.product_option_id = '" . (int)$product_option_id . "' AND ovd.language_id = '" . (int)$this->config->get('config_language_id') . "'");

							if ($option_value_query->num_rows) {
								if ($option_value_query->row['price_prefix'] == '+') {
									$option_price += $option_value_query->row['price'];
								} elseif ($option_value_query->row['price_prefix'] == '-') {
									$option_price -= $option_value_query->row['price'];
								}
							}
						}
					} elseif ($option_query->row['type'] == 'text' || $option_query->row['type'] == 'textarea' || $option_query->row['type'] == 'file' || $option_query->row['type'] == 'date' || $option_query->row['type'] == 'datetime' || $option_query->row['type'] == 'time') {
						
					}
				}
			}

			$price = $product_query->row['price'];
			
			$cart_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "cart WHERE api_id = '" . (isset($this->session->data['api_id']) ? (int)$this->session->data['api_id'] : 0) . "' AND customer_id = '" . (int)$this->customer->getId() . "' AND session_id = '" . $this->db->escape($this->session->getId()) . "'");

			// Product Discounts
			$discount_quantity = 0;

			foreach ($cart_query->rows as $cart_2) {
				if ($cart_2['product_id'] == $product_id) {
					$discount_quantity += $cart_2['quantity'];
				}
			}

			$product_discount_query = $this->db->query("SELECT price FROM " . DB_PREFIX . "product_discount WHERE product_id = '" . (int)$product_id . "' AND customer_group_id = '" . (int)$customer_group_id . "' AND quantity <= '" . (int)$discount_quantity . "' AND ((date_start = '0000-00-00' OR date_start < NOW()) AND (date_end = '0000-00-00' OR date_end > NOW())) ORDER BY quantity DESC, priority ASC, price ASC LIMIT 1");

			if ($product_discount_query->num_rows) {
				$price = $product_discount_query->row['price'];
			}

			// Product Specials
			$product_special_query = $this->db->query("SELECT price FROM " . DB_PREFIX . "product_special WHERE product_id = '" . (int)$product_id . "' AND customer_group_id = '" . (int)$customer_group_id . "' AND ((date_start = '0000-00-00' OR date_start < NOW()) AND (date_end = '0000-00-00' OR date_end > NOW())) ORDER BY priority ASC, price ASC LIMIT 1");

			if ($product_special_query->num_rows) {
				$price = $product_special_query->row['price'];
			}
			
			$totalprice = ($price + $option_price);
		}
		
		return $totalprice;
	}
	
	public function getspecial(){
		$json = array();

		$this->load->model('customer/custom_field');

		// Customer Group
		if (isset($this->request->get['customer_group_id'])) {
			$customer_group_id = $this->request->get['customer_group_id'];
		} else {
			$customer_group_id = $this->config->get('config_customer_group_id');
		}
		
		if (isset($this->request->post['product'])) {
			foreach($this->request->post['product'] as $product){
				if(isset($product['option'])){
					$option = $product['option'];
				}else{
					$option = array();
				}
				$json['products'][] = $this->getproductprice($product['product_id'],$product['quantity'],$option,$customer_group_id);
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/* Code changed on 25-03-2023 start */
	public function createPaymentLink(){
		$json = array();

		$this->load->model('extension/mequickordereditor/me_quick_order');

		// Customer Group
		if (isset($this->request->get['order_id'])) {
			$order_id = $this->request->get['order_id'];
		} else {
			$order_id = 0;
		}
		
		$this->model_extension_mequickordereditor_me_quick_order->addPaymentLink($order_id);
		$paymentlinkinfo = $this->model_extension_mequickordereditor_me_quick_order->getPaymentLink($order_id);
		if ($paymentlinkinfo) {
			$json['paymentlink'] = HTTP_CATALOG.'index.php?route=extension/mequickordereditor/mepayorder&code='.base64_encode($paymentlinkinfo['code']);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function deletePaymentLink(){
		$json = array();

		$this->load->model('extension/mequickordereditor/me_quick_order');

		// Customer Group
		if (isset($this->request->get['order_id'])) {
			$order_id = $this->request->get['order_id'];
		} else {
			$order_id = 0;
		}
		
		$paymentlinkinfo = $this->model_extension_mequickordereditor_me_quick_order->getPaymentLink($order_id);
		if ($paymentlinkinfo) {
			$this->model_extension_mequickordereditor_me_quick_order->deletepayorder($order_id);
			$json['success'] = true;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function sendPaymentLink(){
		$json = array();

		$this->load->model('extension/mequickordereditor/me_quick_order');
		$this->load->language('extension/mequickordereditor/me_quick_order');

		// Customer Group
		if (isset($this->request->get['order_id'])) {
			$order_id = $this->request->get['order_id'];
		} else {
			$order_id = 0;
		}
		
		$paymentlinkinfo = $this->model_extension_mequickordereditor_me_quick_order->getPaymentLink($order_id);
		
		if ($paymentlinkinfo) {
			$this->sendPaymentLinkMail($order_id);
			$json['success'] = $this->language->get('text_paymentlink_success');
		}

		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function sendPaymentLinkMail($order_id) {
		$this->load->model('sale/order');
		$this->load->model('tool/upload');
		$this->load->model('extension/mequickordereditor/me_quick_order');
		
		$order_info = $this->model_sale_order->getOrder($order_id);
		$paymentlinkinfo = $this->model_extension_mequickordereditor_me_quick_order->getPaymentLink($order_id);

		// Load the language for any mails that might be required to be sent out
		$this->load->model('localisation/language');

		$language_info = $this->model_localisation_language->getLanguage($order_info['language_id']);

		if ($language_info) {
			$language_code = $language_info['code'];
		} else {
			$language_code = $this->config->get('config_language');
		}

		// Load the language for any mails using a different country code and prefixing it so it does not pollute the main data pool.
		$this->load->language('default', 'mail', $language_code);
		$this->load->language('extension/mequickordereditor/me_quick_order', 'mail', $language_code);

		// Add language vars to the template folder
		$results = $this->language->all('mail');

		foreach ($results as $key => $value) {
			$data[$key] = $value;
		}

		$download_status = false;
		// HTML Mail
		$data['title'] = sprintf($this->language->get('text_subject'), $order_info['store_name'], $order_info['order_id']);

		$data['text_greeting'] = sprintf($this->language->get('text_greeting'), $order_info['store_name']);
		$data['text_link'] = $this->language->get('text_link');
		$data['text_download'] = $this->language->get('text_download');
		$data['text_order_detail'] = $this->language->get('text_order_detail');
		$data['text_instruction'] = $this->language->get('text_instruction');
		$data['text_order_id'] = $this->language->get('text_order_id');
		$data['text_date_added'] = $this->language->get('text_date_added');
		$data['text_payment_method'] = $this->language->get('text_payment_method');
		$data['text_shipping_method'] = $this->language->get('text_shipping_method');
		$data['text_email'] = $this->language->get('text_email');
		$data['text_telephone'] = $this->language->get('text_telephone');
		$data['text_ip'] = $this->language->get('text_ip');
		$data['text_order_status'] = $this->language->get('text_order_status');
		$data['text_payment_address'] = $this->language->get('text_payment_address');
		$data['text_shipping_address'] = $this->language->get('text_shipping_address');
		$data['text_product'] = $this->language->get('text_product');
		$data['text_model'] = $this->language->get('text_model');
		$data['text_quantity'] = $this->language->get('text_quantity');
		$data['text_price'] = $this->language->get('text_price');
		$data['text_total'] = $this->language->get('text_total');
		$data['text_footer'] = $this->language->get('text_footer');

		$data['logo'] = $order_info['store_url'] . 'image/' . $this->config->get('config_logo');
		$data['store_name'] = $order_info['store_name'];
		$data['store_url'] = $order_info['store_url'];
		$data['customer_id'] = $order_info['customer_id'];
		$data['link'] = $order_info['store_url'] . 'index.php?route=account/order/info&order_id=' . $order_info['order_id'];
		$code = $paymentlinkinfo['code'];
		$data['paymentlink'] = $order_info['store_url'] . 'index.php?route=extension/mequickordereditor/mepayorder&code=' . base64_encode($code);
		$order_info['code'] = $code;
		
		if ($download_status) {
			$data['download'] = $order_info['store_url'] . 'index.php?route=account/download';
		} else {
			$data['download'] = '';
		}

		$data['order_id'] = $order_info['order_id'];
		$data['date_added'] = date($this->language->get('date_format_short'), strtotime($order_info['date_added']));
		$data['payment_method'] = $order_info['payment_method'];
		$data['shipping_method'] = $order_info['shipping_method'];
		$data['email'] = $order_info['email'];
		$data['telephone'] = $order_info['telephone'];
		$data['ip'] = $order_info['ip'];

		$order_status_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_status WHERE order_status_id = '" . (int)$order_info['order_status_id'] . "' AND language_id = '" . (int)$order_info['language_id'] . "'");
	
		if ($order_status_query->num_rows) {
			$data['order_status'] = $order_status_query->row['name'];
		} else {
			$data['order_status'] = '';
		}

		$data['comment'] = '';
		$comment = $order_info['comment'];

		if ($order_info['payment_address_format']) {
			$format = $order_info['payment_address_format'];
		} else {
			$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
		}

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
			'firstname' => $order_info['payment_firstname'],
			'lastname'  => $order_info['payment_lastname'],
			'company'   => $order_info['payment_company'],
			'address_1' => $order_info['payment_address_1'],
			'address_2' => $order_info['payment_address_2'],
			'city'      => $order_info['payment_city'],
			'postcode'  => $order_info['payment_postcode'],
			'zone'      => $order_info['payment_zone'],
			'zone_code' => $order_info['payment_zone_code'],
			'country'   => $order_info['payment_country']
		);

		$data['payment_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

		if ($order_info['shipping_address_format']) {
			$format = $order_info['shipping_address_format'];
		} else {
			$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
		}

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
			'firstname' => $order_info['shipping_firstname'],
			'lastname'  => $order_info['shipping_lastname'],
			'company'   => $order_info['shipping_company'],
			'address_1' => $order_info['shipping_address_1'],
			'address_2' => $order_info['shipping_address_2'],
			'city'      => $order_info['shipping_city'],
			'postcode'  => $order_info['shipping_postcode'],
			'zone'      => $order_info['shipping_zone'],
			'zone_code' => $order_info['shipping_zone_code'],
			'country'   => $order_info['shipping_country']
		);

		$data['shipping_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

		$this->load->model('tool/upload');

		// Products
		$data['products'] = array();

		$order_products = $this->model_sale_order->getProducts($order_info['order_id']);

		foreach ($order_products as $order_product) {
			$option_data = array();

			$order_options = $this->model_sale_order->getOptions($order_info['order_id'], $order_product['order_product_id']);

			foreach ($order_options as $order_option) {
				if ($order_option['type'] != 'file') {
					$value = $order_option['value'];
				} else {
					$upload_info = $this->model_tool_upload->getUploadByCode($order_option['value']);

					if ($upload_info) {
						$value = $upload_info['name'];
					} else {
						$value = '';
					}
				}

				$option_data[] = array(
					'name'  => $order_option['name'],
					'value' => (oc_strlen($value) > 20 ? utf8_substr($value, 0, 20) . '..' : $value)
				);
			}

			$data['products'][] = array(
				'name'     => $order_product['name'],
				'model'    => $order_product['model'],
				'option'   => $option_data,
				'quantity' => $order_product['quantity'],
				'price'    => $this->currency->format($order_product['price'] + ($this->config->get('config_tax') ? $order_product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
				'total'    => $this->currency->format($order_product['total'] + ($this->config->get('config_tax') ? ($order_product['tax'] * $order_product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value'])
			);
		}

		// Vouchers
		$data['vouchers'] = array();

		// $order_vouchers = $this->model_sale_order->getVouchers($order_info['order_id']);

		// foreach ($order_vouchers as $order_voucher) {
		// 	$data['vouchers'][] = array(
		// 		'description' => $order_voucher['description'],
		// 		'amount'      => $this->currency->format($order_voucher['amount'], $order_info['currency_code'], $order_info['currency_value']),
		// 	);
		// }

		// Order Totals
		$data['totals'] = array();
		
		$order_totals = $this->model_sale_order->getTotals($order_info['order_id']);

		foreach ($order_totals as $order_total) {
			$data['totals'][] = array(
				'title' => $order_total['title'],
				'text'  => $this->currency->format($order_total['value'], $order_info['currency_code'], $order_info['currency_value']),
			);
		}
	
		$this->load->model('setting/setting');
		
		$from = $this->model_setting_setting->getValue('config_email', $order_info['store_id']);
		
		if (!$from) {
			$from = $this->config->get('config_email');
		}

		if ($this->config->get('config_mail_engine')) {
			$mail_option = [
				'parameter'     => $this->config->get('config_mail_parameter'),
				'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
				'smtp_username' => $this->config->get('config_mail_smtp_username'),
				'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
				'smtp_port'     => $this->config->get('config_mail_smtp_port'),
				'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
			];

			$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
			$mail->setTo($order_info['email']);
			$mail->setFrom($from);
			$mail->setSender(html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8'));
			$mail->setSubject(html_entity_decode(sprintf($this->language->get('text_subject'), $order_info['store_name'], $order_info['order_id']), ENT_QUOTES, 'UTF-8'));
			//$mail->setHtml($this->load->view('extension/mequickordereditor/mepayorder', $data));
			//$mail->send();

			$email_params = array(
				'type' => 'order.payment_link',
				'mail' => $mail,
				'order_info' => $order_info,
				'order_comment' => nl2br($comment),
			);
			  
			if (version_compare(VERSION, '4', '>=')) {
			  $this->load->model('extension/pro_email/tool/pro_email');
			  $this->model_extension_pro_email_tool_pro_email->generate($email_params);
			} else {
			  $this->load->model('tool/pro_email');
			  $this->model_tool_pro_email->generate($email_params);
			}
		}
	}

	
	/* Code changed on 25-03-2023 end */

	public function cautocomplete() {
		$json = array();

		if (isset($this->request->get['filter_name']) || isset($this->request->get['filter_email'])) {
			if (isset($this->request->get['filter_name'])) {
				$filter_name = $this->request->get['filter_name'];
			} else {
				$filter_name = '';
			}

			if (isset($this->request->get['filter_email'])) {
				$filter_email = $this->request->get['filter_email'];
			} else {
				$filter_email = '';
			}

			if (isset($this->request->get['filter_affiliate'])) {
				$filter_affiliate = $this->request->get['filter_affiliate'];
			} else {
				$filter_affiliate = '';
			}

			$this->load->model('customer/customer');
			$this->load->model('extension/mequickordereditor/me_quick_order');

			$filter_data = array(
				'filter_name'      => $filter_name,
				'filter_email'     => $filter_email,
				'filter_affiliate' => $filter_affiliate,
				'start'            => 0,
				'limit'            => 5
			);

			$results = $this->model_extension_mequickordereditor_me_quick_order->getCustomers($filter_data);

			foreach ($results as $result) {
				$name = $result['name'].', '.$result['email'].', '.$result['telephone'];
				$json[] = array(
					'customer_id'       => $result['customer_id'],
					'customer_group_id' => $result['customer_group_id'],
					'name'              => strip_tags(html_entity_decode($name, ENT_QUOTES, 'UTF-8')),
					'customer'              => strip_tags(html_entity_decode($result['name'], ENT_QUOTES, 'UTF-8')),
					'customer_group'    => $result['customer_group'],
					'firstname'         => $result['firstname'],
					'lastname'          => $result['lastname'],
					'email'             => $result['email'],
					'telephone'         => $result['telephone'],
					'custom_field'      => json_decode($result['custom_field'], true),
					'address'           => $this->model_customer_customer->getAddresses($result['customer_id'])
				);
			}
		}

		$sort_order = array();

		foreach ($json as $key => $value) {
			$sort_order[$key] = $value['name'];
		}

		array_multisort($sort_order, SORT_ASC, $json);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// Method to call the store front API and return a response.
	public function call(): void {
		$json = [];
		if (isset($this->request->get['store_id'])) {
			$store_id = (int)$this->request->get['store_id'];
		} else {
			$store_id = 0;
		}

		if (isset($this->request->get['language'])) {
			$language = (string)$this->request->get['language'];
		} else {
			$language = (string)$this->config->get('config_language');
		}

		if (isset($this->request->get['currency'])) {
			$currency = (string)$this->request->get['currency'];
		} else {
			$currency = (string)$this->config->get('config_currency');
		}

		if (isset($this->request->get['action'])) {
			$action = $this->request->get['action'];
		} else {
			$action = '';
		}

		// Use the per-form token directly as the catalog session ID.
		// Each Quick Order form instance gets its own token (generated in getForm),
		// so multiple tabs each have their own independent catalog session.
		// Using the token AS the session_id (instead of a mapping) avoids race
		// conditions when multiple tabs write to the admin session simultaneously.
		$qo_token = isset($this->request->get['qo_token']) ? (string)$this->request->get['qo_token'] : '';

		// Never fall back to the shared storefront/admin cookie session.
		// Missing/invalid token would cause cross-tab data leakage.
		if (!$qo_token || !preg_match('/^[a-f0-9]{32}$/', $qo_token)) {
			$json['error'] = 'Invalid Quick Order session token. Please refresh the page.';
		}

		$session_id = $qo_token;

		$this->load->model('user/api');

		$api_info = $this->model_user_api->getApi((int)$this->config->get('config_api_id'));

		if (!$api_info) {
			$json['error'] = $this->language->get('error_api');
		}

		if (!$json) { 
			if ($action) {
				// 1. Create a store instance using loader class to call controllers, models, views, libraries
				$store = $this->createStoreInstance($store_id, $language, $session_id);
				$this->load->model('setting/store');

				// Set the store ID.
				$store->config->set('config_store_id', $store_id);

				$store->session->data['currency'] = $currency;

				// Keep Quick Order cart state isolated per form token (qo_token)
				// so opening/editing multiple order forms in parallel tabs does not
				// rebind cart rows between tabs.
				unset($store->session->data['customer_id']);
				if (isset($store->customer) && method_exists($store->customer, 'isLogged') && $store->customer->isLogged() && method_exists($store->customer, 'logout')) {
					$store->customer->logout();
				}
				
				// 2. Remove the unneeded keys.
				$request_data = $this->request->get;

				unset($request_data['user_token']);

				// 3. Add the request GET vars.
				$store->request->get = $request_data;
				$store->request->post = $this->request->post;
				// Inject admin_id for order history tracking (server-side, cannot be spoofed)
				$store->request->post['admin_id'] = $this->user->getId();

				$store->request->get['route'] = 'extension/mequickordereditor/' . $action;
				
				unset($store->request->get['user_token']);

				// Call the required api controller
				$store->load->controller($store->request->get['route']);

				// 6. Call the required API controller and get the output.
				$output = $store->response->getOutput();

				//explicitly save the catalog session NOW
				$store->session->close();
			}
		} else {
			$output = json_encode($json);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput($output);
		
	}

	private function createStoreInstance(int $store_id = 0, string $language = '', string $session_id = ''): \Opencart\System\Engine\Registry {
		// Autoloader
		$this->autoloader->register('Opencart\Catalog', DIR_CATALOG);

		// Registry
		$registry = new \Opencart\System\Engine\Registry();
		$registry->set('autoloader', $this->autoloader);

		$config = new \Opencart\System\Engine\Config();
		$registry->set('config', $config);

		// Load the default config
		$config->addPath(DIR_CONFIG);
		$config->load('default');
		$config->load('catalog');
		$config->set('application', 'Catalog');

		// Store
		$config->set('config_store_id', $store_id);

		// Logging
		$registry->set('log', $this->log);

		// Event
		$event = new \Opencart\System\Engine\Event($registry);
		$registry->set('event', $event);

		// Event Register
		if ($config->has('action_event')) {
			foreach ($config->get('action_event') as $key => $value) {
				foreach ($value as $priority => $action) {
					$event->register($key, new \Opencart\System\Engine\Action($action), $priority);
				}
			}
		}

		// Factory
		$registry->set('factory', new \Opencart\System\Engine\Factory($registry));

		// Loader
		$loader = new \Opencart\System\Engine\Loader($registry);
		$registry->set('load', $loader);

		// Create a dummy request class, so we can feed the data to the order editor
		$request = new \stdClass();
		$request->get = [];
		$request->post = [];
		$request->server = $this->request->server;
		$request->cookie = [];

		// Keep the per-form Quick Order session stable even if catalog startup/session
		// is executed later by startup/startup and re-reads session id from cookies.
		if ($session_id) {
			$request->cookie[$config->get('session_name')] = $session_id;
		}
		// Request
		$registry->set('request', $request);

		// Response
		$response = new \Opencart\System\Library\Response();
		$registry->set('response', $response);

		// Database
		$registry->set('db', $this->db);

		// Cache
		$registry->set('cache', $this->cache);

		// Session
		$session = new \Opencart\System\Library\Session($config->get('session_engine'), $registry);
		$registry->set('session', $session);

		$session->start($session_id);

		// To use the order API it requires an API ID.
		//$session->data['api_id'] = (int)$this->config->get('config_api_id');

		// Template
		$template = new \Opencart\System\Library\Template($config->get('template_engine'));
		$template->addPath(DIR_CATALOG . 'view/template/');
		$registry->set('template', $template);

		// Adding language var to the GET variable so there is a default language
		if ($language) {
			$request->get['language'] = $language;
		} else {
			$request->get['language'] = $config->get('language_code');
		}

		// Language
		$language = new \Opencart\System\Library\Language($request->get['language']);
		$language->addPath(DIR_CATALOG . 'language/');
		$language->load('default');
		$registry->set('language', $language);

		// Url
		$registry->set('url', new \Opencart\System\Library\Url($config->get('site_url')));

		// Document
		$registry->set('document', new \Opencart\System\Library\Document());

		// Run pre actions to load key settings and classes.
		$pre_actions = [
			'startup/setting',
			'startup/language',
			'startup/extension',
			'startup/customer',
			'startup/tax',
			'startup/currency',
			'startup/application',
			'startup/startup',
			'startup/event'
		];

		// Pre Actions
		foreach ($pre_actions as $pre_action) {
			$loader->controller($pre_action);
		}

		// Customer
		//$customer = new \Opencart\System\Library\Cart\Customer($this->registry);
		//$registry->set('customer', $customer);

		return $registry;
	}
}
