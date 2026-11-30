<?php
//==============================================================================
// Edit Order Line Items v2025-4-07
// 
// Author: Clear Thinking, LLC
// E-mail: johnathan@getclearthinking.com
// Website: http://www.getclearthinking.com
// 
// All code within this file is copyright Clear Thinking, LLC.
// You may not copy or reuse code within this file without written permission.
//==============================================================================

namespace Opencart\Admin\Controller\Extension\EditOrderLineItems\Module;
class EditOrderLineItems extends \Opencart\System\Engine\Controller {

//class ControllerExtensionModuleEditOrderLineItems extends Controller {
	
	private $type = 'module';
	private $name = 'edit_order_line_items';
	
	//==============================================================================
	// uninstall()
	//==============================================================================
	public function uninstall() {
		if (version_compare(VERSION, '4.0', '>=')) {
			$this->load->model('setting/event');
			$this->model_setting_event->deleteEventByCode($this->name);
		}
	}
	
	//==============================================================================
	// index()
	//==============================================================================
	public function index() {
		$data = array(
			'type'			=> $this->type,
			'name'			=> $this->name,
			'autobackup'	=> false,
			'save_type'		=> 'reload',
			'permission'	=> $this->hasPermission('modify'),
		);
		
		$data = array_merge($data, $this->loadLanguage($this->type . '/' . $this->name));
		
		// Add Event hooks
		if (version_compare(VERSION, '4.0', '>=')) {
			$this->load->model('setting/event');
			if (!empty($this->request->get['save'])) {
				$this->model_setting_event->deleteEventByCode($this->name);
			}
			$event = $this->model_setting_event->getEventByCode($this->name);
			
			if (empty($event)) {
				$extension_base = 'extension/' . $this->name . '/' . $this->type . '/' . $this->name;
				$separator = (version_compare(VERSION, '4.0.2.0', '<')) ? '|' : '.';
				
				$triggers = array(
					'admin/view/sale/order/before'				=> $extension_base . $separator . 'addButton',
					'admin/view/sale/order_list/before'			=> $extension_base . $separator . 'addButton',
					'admin/view/sale/order_info/before'			=> $extension_base . $separator . 'addButton',
					'admin/view/customer/customer_list/before'	=> $extension_base . $separator . 'addButton',
				);
				
				foreach ($triggers as $trigger => $action) {
					$this->model_setting_event->addEvent(array(
						'code'			=> $this->name,
						'description'	=> 'Event hook for the ' . $data['heading_title'] . ' extension by Clear Thinking',
						'trigger'		=> $trigger,
						'action'		=> $action,
						'status'		=> 1,
						'sort_order'	=> 0,
					));
				}
			}
		}
		
		// extension-specific
		$prefix = (version_compare(VERSION, '3.0', '<')) ? '' : $this->type . '_';
		$setting_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "setting WHERE `key` = '" . $this->db->escape($prefix . $this->name . '_status') . "'");
		if (!$setting_query->num_rows) {
			$this->db->query("INSERT INTO " . DB_PREFIX . "setting SET store_id = 0, `code` = '" . $this->db->escape($prefix . $this->name) . "', `key` = '" . $this->db->escape($prefix . $this->name . '_status') . "', `value` = 1, serialized = 0");
		}
		
		$handling_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "extension` WHERE `type` = 'total' AND `code` = 'handling'");
		if (!$handling_query->num_rows) {
			if (version_compare(VERSION, '4.0', '<')) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "extension` SET `type` = 'total', `code` = 'handling'");
			} else {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "extension` SET `extension` = 'opencart', `type` = 'total', `code` = 'handling'");
			}
		}
		
		$get = $this->request->get;
		unset($get['order_id']);
		unset($get['route']);
		unset($get['token']);
		unset($get['user_token']);
		
		$data['token'] = $this->session->data[version_compare(VERSION, '3.0', '<') ? 'token' : 'user_token'];
		$data['extension_route'] = 'extension/' . (version_compare(VERSION, '4.0', '<') ? '' : $this->name . '/') . $this->type . '/' . $this->name;
		$data['exit'] = html_entity_decode($this->url->link('sale/order&token=' . $data['token'], http_build_query($get), 'SSL'), ENT_QUOTES, 'UTF-8');
		
		//------------------------------------------------------------------------------
		// Data Arrays
		//------------------------------------------------------------------------------
		$data['country_array'] = array($this->config->get('config_country_id') => '');
		$this->load->model('localisation/country');
		foreach ($this->model_localisation_country->getCountries() as $country) {
			$data['country_array'][$country['country_id']] = $country['name'];
		}
		
		$data['customer_group_array'] = array($this->config->get('config_customer_group_id') => '');
		$this->load->model((version_compare(VERSION, '2.1', '<') ? 'sale' : 'customer') . '/customer_group');
		foreach ($this->{'model_' . (version_compare(VERSION, '2.1', '<') ? 'sale' : 'customer') . '_customer_group'}->getCustomerGroups() as $customer_group) {
			$data['customer_group_array'][$customer_group['customer_group_id']] = $customer_group['name'];
		}
		
		$config_language = (!empty($this->config->get('config_language_admin'))) ? $this->config->get('config_language_admin') : $this->config->get('config_language');
		$data['language_array'] = array($config_language => '');
		$data['language_flags'] = array();
		$this->load->model('localisation/language');
		foreach ($this->model_localisation_language->getLanguages() as $language) {
			$data['language_array'][$language['code']] = $language['name'];
			if (version_compare(VERSION, '2.2', '<')) {
				$data['language_flags'][$language['code']] = 'view/image/flags/' . $language['image'];
			} elseif (empty($language['extension'])) {
				$data['language_flags'][$language['code']] = 'language/' . $language['code'] . '/' . $language['code'] . '.png';
			} else {
				$data['language_flags'][$language['code']] = '../extension/' . $language['extension'] . '/admin/language/' . $language['code'] . '/' . $language['code'] . '.png';
			}
		}
		
		$data['order_status_array'] = array();
		$this->load->model('localisation/order_status');
		foreach ($this->model_localisation_order_status->getOrderStatuses() as $order_status) {
			$data['order_status_array'][$order_status['order_status_id']] = $order_status['name'];
		}
		
		$this->load->model('sale/order');
		
		if (version_compare(VERSION, '4.0', '<')) {
			$separator = '/';
		} elseif (version_compare(VERSION, '4.0.2.0', '<')) {
			$separator = '|';
		} else {
			$separator = '.';
		}
		
		//------------------------------------------------------------------------------
		// Latest Orders
		//------------------------------------------------------------------------------
		$data['settings'] = array();
		
		$data['settings'][] = array(
			'type'		=> 'html',
			'content'	=> '
				<style>
					.tooltip-inner {
						width: auto !important;
					}
					.table td, .table th {
						padding-left: 10px !important;
						padding-right: 10px !important;
						vertical-align: middle !important;
						white-space: nowrap;
					}
					@media (max-width: 1300px) {
						#column-left {
							display: none !important;
						}
						#content {
							margin-left: 0 !important;
						}
					}
					#check-for-updates {
						display: none;
					}
				</style>
			',
		);
		
		if (empty($this->request->get['order_id'])) {
			
			$order_id = 0;
			$data['save_type'] = 'none';
			
			$data['settings'][] = array(
				'key'		=> 'latest_orders',
				'type'		=> 'heading',
			);
			$data['settings'][] = array(
				'type'		=> 'html',
				'content'	=> '
					<style>
						.table tr > *:first-child,
						.table tr > *:last-child,
						.table tr > *:nth-child(4) {
							text-align: right;
						}
						#check-for-updates {
							display: block;
						}
					</style>
					<script>
						$(".btn-default").before(\'<a class="btn btn-primary" href="' . $this->url->link($data['extension_route'], 'order_id=new&token=' . $data['token'], 'SSL') . '"><i class="fa fa-plus"></i> ' . $data['button_create_new_order'] . '</a> \');
					</script>
				',
			);
			
			$filter_data = array(
				'sort'	=> 'o.order_id',
				'order'	=> 'DESC',
				'start'	=> 0,
				'limit' => $this->config->get('config_limit_admin'),
			);
			
			$order_total = $this->model_sale_order->getTotalOrders($filter_data);
			$results = $this->model_sale_order->getOrders($filter_data);
			
			$data['settings'][] = array(
				'key'		=> 'orders',
				'type'		=> 'table_start',
				'columns'	=> array('order_id', 'customer', 'status', 'total', 'date_added', 'date_modified', 'action'),
				'class'		=> 'table-bordered',
			);
			foreach ($results as $result) {
				$data['settings'][] = array(
					'type'		=> 'row_start',
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> $result['order_id'],
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> $result['customer'],
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> $result[version_compare(VERSION, '2.2', '<') ? 'status' : 'order_status'],
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> $this->currency->format($result['total'], $result['currency_code'], $result['currency_value']),
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> date($data['date_format_short'], strtotime($result['date_added'])),
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> date($data['date_format_short'], strtotime($result['date_modified'])),
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> '
						<a class="btn btn-info" data-help="' . $data['button_view'] . '" href="' . html_entity_decode($this->url->link('sale/order' . $separator . 'info', 'order_id=' . $result['order_id'] . '&token=' . $data['token'], 'SSL'), ENT_QUOTES, 'UTF-8') . '">
							<i class="fa fa-eye"></i>
						</a>
						<a class="btn btn-warning" data-help="' . $data['button_edit_line_items'] . '" href="' . html_entity_decode($this->url->link($data['extension_route'], 'order_id=' . $result['order_id'] . '&token=' . $data['token'], 'SSL'), ENT_QUOTES, 'UTF-8') . '">
							<i class="fa fa-pencil-square-o fa-pencil-square"></i>
						</a>
					',
				);
				$data['settings'][] = array(
					'type'		=> 'row_end',
				);
			}
			$data['settings'][] = array(
				'type'		=> 'table_end',
				'buttons'	=> '',
			);
					
		} elseif ($this->request->get['order_id'] == 'new') {
		
			//------------------------------------------------------------------------------
			// New Order Data
			//------------------------------------------------------------------------------
			// Set up customer info
			$customer = array();
			
			if (isset($this->request->get['customer_id'])) {
				if (version_compare(VERSION, '4.0', '<')) {
					$customer_query = $this->db->query("SELECT *, a.firstname AS address_firstname, a.lastname AS address_lastname, a.custom_field AS address_custom_field FROM " . DB_PREFIX . "customer c LEFT JOIN " . DB_PREFIX . "address a ON (a.address_id = c.address_id) WHERE c.customer_id = " . (int)$this->request->get['customer_id']);
				} else {
					$customer_query = $this->db->query("SELECT *, a.firstname AS address_firstname, a.lastname AS address_lastname, a.custom_field AS address_custom_field FROM " . DB_PREFIX . "customer c LEFT JOIN " . DB_PREFIX . "address a ON (a.customer_id = c.customer_id) WHERE a.default = 1 AND c.customer_id = " . (int)$this->request->get['customer_id']);
				}
				
				if ($customer_query->num_rows) {
					$customer = $customer_query->row;
					
					if (version_compare(VERSION, '4.1', '<')) {
						$country_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "country WHERE country_id = " . (int)$customer['country_id']);
						$zone_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone WHERE zone_id = " . (int)$customer['zone_id']);
					} else {
						$country_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "country c LEFT JOIN " . DB_PREFIX . "country_description cd ON (cd.country_id = c.country_id) WHERE c.country_id = " . (int)$customer['country_id'] . " AND cd.language_id = " . (int)$this->config->get('config_language_id'));
						$zone_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone z LEFT JOIN " . DB_PREFIX . "zone_description zd ON (zd.zone_id = z.zone_id) WHERE z.zone_id = " . (int)$customer['zone_id'] . " AND zd.language_id = " . (int)$this->config->get('config_language_id'));
					}
					
					$customer['country'] = (!empty($country_query->row['name'])) ? $country_query->row['name'] : '';
					$customer['zone'] = (!empty($zone_query->row['name'])) ? $zone_query->row['name'] : '';
					
					if ($country_query->num_rows) {
						if (version_compare(VERSION, '4.0', '<')) {
							$customer['address_format'] = $country_query->row['address_format'];
						} else {
							$address_format_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "address_format WHERE address_format_id = " . (int)$country_query->row['address_format_id']);
							$customer['address_format'] = (!empty($address_format_query->row['address_format'])) ? $address_format_query->row['address_format'] : '';
						}
					} else {
						$customer['address_format'] = '';
					}
				}
			}
			
			if (empty($customer)) {
				$customer = array(
					'customer_id'			=> 0,
					'customer_group_id'		=> (int)$this->config->get('config_customer_group_id'),
					'firstname'				=> '',
					'lastname'				=> '',
					'email'					=> '',
					'telephone'				=> '',
					'fax'					=> '',
					'custom_field'			=> '',
					'ip'					=> '',
					'address_firstname'		=> '',
					'address_lastname'		=> '',
					'company'				=> '',
					'address_1'				=> '',
					'address_2'				=> '',
					'city'					=> '',
					'postcode'				=> '',
					'country_id'			=> 0,
					'country'				=> '',
					'zone_id'				=> 0,
					'zone'					=> '',
					'address_format'		=> '',
					'address_custom_field'	=> '',
				);
			}
			
			// Add data to "order" table
			$currency_id = $this->db->query("SELECT * FROM " . DB_PREFIX . "currency WHERE `code` = '" . $this->db->escape($this->config->get('config_currency')) . "'")->row['currency_id'];
			
			$this->db->query("INSERT INTO `" . DB_PREFIX . "order` SET
				invoice_no = 0,
				invoice_prefix = '" . $this->db->escape($this->config->get('config_invoice_prefix')) . "',
				store_id = 0,
				store_name = '" . $this->db->escape($this->config->get('config_name')) . "',
				store_url = '" . HTTP_CATALOG . "',
				customer_id = " . (int)$customer['customer_id'] . ",
				customer_group_id = " . (int)$customer['customer_group_id'] . ",
				firstname = '" . $this->db->escape($customer['firstname']) . "',
				lastname = '" . $this->db->escape($customer['lastname']) . "',
				email = '" . $this->db->escape($customer['email']) . "',
				telephone = '" . $this->db->escape($customer['telephone']) . "',
				" . (version_compare(VERSION, '4.0', '<') ? "fax = '" . $this->db->escape($customer['fax']) . "'," : "") . "
				custom_field = '" . $this->db->escape($customer['custom_field']) . "',
				payment_firstname = '" . $this->db->escape($customer['address_firstname']) . "',
				payment_lastname = '" . $this->db->escape($customer['address_lastname']) . "',
				payment_company = '" . $this->db->escape($customer['company']) . "',
				payment_address_1 = '" . $this->db->escape($customer['address_1']) . "',
				payment_address_2 = '" . $this->db->escape($customer['address_2']) . "',
				payment_city = '" . $this->db->escape($customer['city']) . "',
				payment_postcode = '" . $this->db->escape($customer['postcode']) . "',
				payment_country = '" . $this->db->escape($customer['country']) . "',
				payment_country_id = " . (int)$customer['country_id'] . ",
				payment_zone = '" . $this->db->escape($customer['zone']) . "',
				payment_zone_id = " . (int)$customer['zone_id'] . ",
				payment_address_format = '" . $this->db->escape($customer['address_format']) . "',
				payment_custom_field = '" . $this->db->escape($customer['address_custom_field']) . "',
				payment_method = '',
				" . (version_compare(VERSION, '4.0.2.0', '<') ? "payment_code = ''," : "") . "
				shipping_firstname = '" . $this->db->escape($customer['address_firstname']) . "',
				shipping_lastname = '" . $this->db->escape($customer['address_lastname']) . "',
				shipping_company = '" . $this->db->escape($customer['company']) . "',
				shipping_address_1 = '" . $this->db->escape($customer['address_1']) . "',
				shipping_address_2 = '" . $this->db->escape($customer['address_2']) . "',
				shipping_city = '" . $this->db->escape($customer['city']) . "',
				shipping_postcode = '" . $this->db->escape($customer['postcode']) . "',
				shipping_country = '" . $this->db->escape($customer['country']) . "',
				shipping_country_id = " . (int)$customer['country_id'] . ",
				shipping_zone = '" . $this->db->escape($customer['zone']) . "',
				shipping_zone_id = " . (int)$customer['zone_id'] . ",
				shipping_address_format = '" . $this->db->escape($customer['address_format']) . "',
				shipping_custom_field = '" . $this->db->escape($customer['address_custom_field']) . "',
				shipping_method = '',
				" . (version_compare(VERSION, '4.0.2.0', '<') ? "shipping_code = ''," : "") . "
				comment = '',
				order_status_id = 0,
				affiliate_id = 0,
				commission = 0,
				marketing_id = 0,
				tracking = '',
				language_id = " . (int)$this->config->get('config_language_id') . ",
				" . (version_compare(VERSION, '4.0', '<') ? "" : "language_code = '" . $this->db->escape($this->config->get('config_language_admin')) . "',") . "
				currency_id = " . (int)$currency_id . ",
				currency_code = '" . $this->db->escape($this->config->get('config_currency')) . "',
				currency_value = 1,
				ip = '" . $this->db->escape($customer['ip']) . "',
				forwarded_ip = '',
				user_agent = '',
				accept_language = '',
				date_added = NOW(),
				date_modified = NOW(),
				total = 0
			");
			
			$order_id = $this->db->getLastId();
			
			// Add data to "order_total" table
			$this->db->query("INSERT INTO " . DB_PREFIX . "order_total SET order_id = " . (int)$order_id . ", `code` = 'sub_total', title = 'Sub-Total', `value` = 0, sort_order = 1");
			$this->db->query("INSERT INTO " . DB_PREFIX . "order_total SET order_id = " . (int)$order_id . ", `code` = 'shipping', title = 'Shipping', `value` = 0, sort_order = 2");
			$this->db->query("INSERT INTO " . DB_PREFIX . "order_total SET order_id = " . (int)$order_id . ", `code` = 'tax', title = 'Tax', `value` = 0, sort_order = 3");
			$this->db->query("INSERT INTO " . DB_PREFIX . "order_total SET order_id = " . (int)$order_id . ", `code` = 'total', title = 'Total', `value` = 0, sort_order = 9");
			
			// Refresh page
			$token = (version_compare(VERSION, '3.0', '<')) ? '&token=' . $data['token'] : '&user_token=' . $data['token'];
			$this->response->redirect(html_entity_decode($this->url->link($data['extension_route'], 'order_id=' . $order_id . $token, 'SSL'), ENT_QUOTES, 'UTF-8'));
			
		} else {
			
			//------------------------------------------------------------------------------
			// Edit Line Items
			//------------------------------------------------------------------------------
			// Set up order data
			$data['typeaheads'] = array('product', 'customer');
			
			$order_id = $this->request->get['order_id'];
			$order_info = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order` WHERE order_id = " . (int)$order_id)->row;
			
			if (empty($order_info['order_status_id'])) {
				$processing_status_id = $this->config->get('config_processing_status');
				$order_info['order_status_id'] = $processing_status_id[0];
			}
			
			if (version_compare(VERSION, '4.0', '<')) {
				$order_products = $this->model_sale_order->getOrderProducts($order_id);
			} else {
				$order_products = $this->model_sale_order->getProducts($order_id);
			}
			
			if (empty($order_products)) {
				$order_products = array(
					array(
						'order_product_id'	=> '~0',
						'order_id'			=> $order_id,
						'product_id'		=> 0,
						'name'				=> '',
						'model'				=> '',
						'quantity'			=> 1,
						'price'				=> 0,
						'total'				=> 0,
						'tax'				=> 0,
					)
				);
			}
			
			if (version_compare(VERSION, '4.0', '<')) {
				$order_totals = $this->model_sale_order->getOrderTotals($order_id);
			} else {
				$order_totals = $this->model_sale_order->getTotals($order_id);
			}
			
			$order_totals_keys = array_keys($order_totals);
			$first_order_total = reset($order_totals_keys);
			$last_order_total = end($order_totals_keys);
			
			$voucher_themes = array();
			if (version_compare(VERSION, '4.1', '<')) {
				$order_vouchers = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_voucher WHERE order_id = " . (int)$order_id)->rows;
				$voucher_theme_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "voucher_theme_description WHERE language_id = " . (int)$order_info['language_id']);
				foreach ($voucher_theme_query->rows as $voucher_theme) {
					$voucher_themes[$voucher_theme['voucher_theme_id']] = $voucher_theme['name'];
				}
			}
			
			// Convert prices
			$currency = $this->db->query("SELECT * FROM " . DB_PREFIX . "currency WHERE `code` = '" . $this->db->escape($order_info['currency_code']) . "'")->row;
			
			foreach ($order_products as &$order_product) {
				$order_product['price'] = number_format($order_product['price'] * $order_info['currency_value'], 4, '.', '');
				$order_product['tax'] = number_format($order_product['tax'] * $order_info['currency_value'], 4, '.', '');
				$order_product['total'] = number_format($order_product['total'] * $order_info['currency_value'], 4, '.', '');
			}
			foreach ($order_totals as &$order_total) {
				$order_total['value'] = number_format($order_total['value'] * $order_info['currency_value'], 4, '.', '');
			}
			
			// Change Back button
			$data['settings'][] = array(
				'type'		=> 'html',
				'content'	=> '<script>$(".btn-default").html(\'<i class="fa fa-reply-all pad-right-sm"></i> ' . $data['button_order_list'] . '\').before(\'<a class="btn btn-default btn-light" href="' . str_replace('sale/order', 'sale/order' . $separator . 'info&order_id=' . $order_id, $data['exit']) . '"><i class="fa fa-reply pad-right-sm"></i> ' . $data['button_order_info'] . '</a> \');</script>',
			);
			
			// Check for stock subtraction
			$complete_statuses = array_merge($this->config->get('config_processing_status'), $this->config->get('config_complete_status'));
			$subtract_stock = in_array($order_info['order_status_id'], $complete_statuses);
			
			if ($subtract_stock) {
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> '<div class="alert alert-warning">' . $data['text_stock_will_be_subtracted'] . '</div>',
				);
			} else {
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> '<div class="alert alert-info">' . $data['text_stock_wont_be_subtracted'] . '</div>',
				);
			}
			
			// Edit Gift Vouchers
			if (version_compare(VERSION, '4.1', '<')) {
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> '<a id="edit-vouchers" class="btn btn-primary" style="float: right; position: relative; top: 5px; right: 5px;" onclick="$(this).hide(); $(this).parent().next().slideDown().next().slideDown();">' . $data['button_edit_gift_vouchers'] . '</a>',
				);
				$data['settings'][] = array(
					'type'		=> 'heading',
					'text'		=> $data['heading_edit_gift_vouchers'],
					'attributes'=> array('style' => 'display: none'),
				);
				$data['settings'][] = array(
					'key'		=> 'edit_vouchers',
					'type'		=> 'table_start',
					'columns'	=> array('id', 'description_and_code', 'from_name_and_email', 'to_name_and_email', 'theme', 'message', 'amount'),
					'class'		=> 'table-bordered',
					'attributes'=> array('style' => 'display: none'),
				);
				
				if (empty($order_vouchers)) {
					$order_vouchers = array(array(
						'order_voucher_id'	=> '0',
						'voucher_id'		=> '',
						'description'		=> '',
						'code'				=> '',
						'from_name'			=> '',
						'from_email'		=> '',
						'to_name'			=> '',
						'to_email'			=> '',
						'voucher_theme_id'	=> '',
						'message'			=> '',
						'amount'			=> '',
					));
				}
				
				foreach ($order_vouchers as $voucher) {
					$data['settings'][] = array(
						'type'		=> 'row_start',
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][voucher_id]',
						'type'		=> 'text',
						'default'	=> $voucher['voucher_id'],
						'class'		=> 'short',
						'attributes'=> array('disabled' => 'disabled'),
					);
					$data['settings'][] = array(
						'type'		=> 'column',
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][description]',
						'type'		=> 'text',
						'default'	=> html_entity_decode($voucher['description'], ENT_QUOTES, 'UTF-8'),
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][code]',
						'type'		=> 'text',
						'default'	=> $voucher['code'],
						'attributes'=> array('maxlength' => '10', 'style' => 'width: 100px !important'),
					);
					$data['settings'][] = array(
						'type'		=> 'column',
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][from_name]',
						'type'		=> 'text',
						'default'	=> $voucher['from_name'],
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][from_email]',
						'type'		=> 'text',
						'default'	=> $voucher['from_email'],
					);
					$data['settings'][] = array(
						'type'		=> 'column',
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][to_name]',
						'type'		=> 'text',
						'default'	=> $voucher['to_name'],
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][to_email]',
						'type'		=> 'text',
						'default'	=> $voucher['to_email'],
					);
					$data['settings'][] = array(
						'type'		=> 'column',
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][voucher_theme_id]',
						'type'		=> 'select',
						'options'	=> $voucher_themes,
						'default'	=> $voucher['voucher_theme_id'],
					);
					$data['settings'][] = array(
						'type'		=> 'column',
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][message]',
						'type'		=> 'textarea',
						'default'	=> $voucher['message'],
					);
					$data['settings'][] = array(
						'type'		=> 'column',
					);
					$data['settings'][] = array(
						'key'		=> 'order_voucher[' . $voucher['order_voucher_id'] . '][amount]',
						'type'		=> 'text',
						'default'	=> $voucher['amount'],
						'class'		=> 'voucher-amount',
						'attributes'=> array('style' => 'width: 100px !important'),
						'before'	=> $currency['symbol_left'],
						'after'		=> $currency['symbol_right'] . ' &nbsp; <a class="btn btn-danger btn-xs" onclick="deleteVoucher($(this), \'' . $voucher['order_voucher_id'] . '\')" data-help="' . $data['button_delete_voucher'] . '"><i class="fa fa-trash"></i></a>',
					);
					$data['settings'][] = array(
						'type'		=> 'row_end',
					);
				}
				
				$data['settings'][] = array(
					'type'		=> 'row_start',
					'td_attributes' => array('colspan' => 7),
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> '<a class="btn btn-success" onclick="addVoucher($(this))"><i class="fa fa-plus"></i> ' . $data['button_add_voucher'] . '</a>',
				);
				$data['settings'][] = array(
					'type'		=> 'row_end',
				);
				
				$data['settings'][] = array(
					'type'		=> 'table_end',
				);
			}
			
			// heading
			$data['settings'][] = array(
				'type'		=> 'heading',
				'text'		=> $data['heading_edit_line_items'] . $order_id,
			);
			$data['settings'][] = array(
				'key'		=> 'order_id',
				'type'		=> 'hidden',
				'default'	=> $order_id,
			);
			
			$data['settings'][] = array(
				'key'		=> 'edit_order',
				'type'		=> 'table_start',
				'columns'	=> array('id', 'image', 'product', 'model', 'quantity', 'unit_price', 'tax', 'total'),
				'class'		=> 'table-bordered',
			);
			
			// order products
			$this->load->model('catalog/product');
			$this->load->model('tool/image');
			
			foreach ($order_products as $product) {
				// options
				if (version_compare(VERSION, '4.0', '<')) {
					$product_options = $this->model_catalog_product->getProductOptions($product['product_id']);
				} else {
					$product_options = $this->model_catalog_product->getOptions($product['product_id']);
				}
				
				$option_html = '<a style="display: none" class="btn btn-info btn-xs" onclick="$(\'#save-button\').click()" data-help="' . $data['button_load_options'] . '"><i class="fa fa-pencil"></i></a><table class="product-options">';
				$i = 1;
				
				$included_option_cost = 0;
				
				foreach ($product_options as $option) {
					if ($option['type'] == 'file') continue;
					
					$required = ($option['required']) ? '<span style="color: red">*</span> ' : '';
					$option_html .= '<tr><td>' . $required . $option['name'] . ':</td><td>';
					
					$order_option_id = '~' . $product['order_product_id'] . '-' . $option['product_option_id'] . '-' . $i;
					
					// compare order options
					$order_options = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_id = " . (int)$order_id . " AND order_product_id = " . (int)$product['order_product_id'] . " AND product_option_id = " . (int)$option['product_option_id'])->rows;
					foreach ($order_options as $order_option) {
						if ($order_option['type'] != 'checkbox') {
							$order_option_id = $order_option['order_option_id'];
						}
						if (empty($order_option['product_option_value_id'])) {
							$option['value'] = $order_option['value'];
						}
					}
					
					foreach ($option['product_option_value'] as $key => $value) {
						$option['product_option_value'][$key]['set'] = false;
						$option['product_option_value'][$key]['name'] = $this->db->query("SELECT * FROM " . DB_PREFIX . "option_value_description WHERE option_value_id = " . (int)$value['option_value_id'] . " AND language_id = " . (int)$this->config->get('config_language_id'))->row['name'];
						
						$option['product_option_value'][$key]['name_with_price'] = $option['product_option_value'][$key]['name'];
						if (empty($value['quantity'])) {
							$option['product_option_value'][$key]['name_with_price'] .= ' [out of stock]';
						}
						if (!empty($value['price'])) {
							$option_price = $this->currency->format($value['price'], $order_info['currency_code']);
							$option['product_option_value'][$key]['name_with_price'] .= ' (' . $value['price_prefix'] . $option_price . ')';
						}
						
						foreach ($order_options as $order_option) {
							if ($order_option['order_product_id'] == $product['order_product_id'] && $order_option['product_option_value_id'] == $value['product_option_value_id']) {
								$option['product_option_value'][$key]['set'] = true;
							}
						}
					}
					
					// set option html
					if ($option['type'] != 'checkbox') {
						$option_html .= '<input type="hidden" name="order_option[' . $order_option_id . '][name]" value="' . $option['name'] . '" />';
						$option_html .= '<input type="hidden" name="order_option[' . $order_option_id . '][type]" value="' . $option['type'] . '" />';
					}
					
					if ($option['type'] == 'checkbox') {
						foreach ($option['product_option_value'] as $pov) {
							$order_option_id = '~' . $product['order_product_id'] . '-' . $option['product_option_id'] . '-' . $i;
							$i++;
							
							$option_html .= '<input type="hidden" name="order_option[' . $order_option_id . '][name]" value="' . $option['name'] . '" />';
							$option_html .= '<input type="hidden" name="order_option[' . $order_option_id . '][type]" value="' . $option['type'] . '" />';
							
							$checked = ($pov['set']) ? 'checked="checked"' : '';
							$option_price = $this->currency->convert($pov['price_prefix'] == '-' ? -$pov['price'] : $pov['price'], $this->config->get('config_currency'), $order_info['currency_code']);
							if ($checked) {
								$included_option_cost += $option_price;
							}
							$option_html .= '<label><input ' . $checked . ' type="' . $option['type'] . '" data-option-price="' . $option_price . '" name="order_option[' . $order_option_id . '][value]" value="' . $pov['product_option_value_id'] . '~' . $pov['name'] . '" /> ' . $pov['name_with_price'] . '</label>';
						}
					} elseif ($option['type'] == 'matrix') {
						foreach ($option['product_option_value'] as $pov) {
							if (!empty($pov['set'])) {
								$option_html .= $pov['name'] . '<input type="hidden" class="form-control" name="order_option[' . $order_option_id . '][value]" value="' . $pov['name'] . '" style="width: 141px !important" />';
							}
						}
					} elseif ($option['type'] == 'radio') {
						foreach ($option['product_option_value'] as $pov) {
							$checked = ($pov['set']) ? 'checked="checked"' : '';
							$option_price = $this->currency->convert($pov['price_prefix'] == '-' ? -$pov['price'] : $pov['price'], $this->config->get('config_currency'), $order_info['currency_code']);
							if ($checked) {
								$included_option_cost += $option_price;
							}
							$option_html .= '<label><input ' . $checked . ' type="' . $option['type'] . '" data-option-price="' . $option_price . '" name="order_option[' . $order_option_id . '][value]" value="' . $pov['product_option_value_id'] . '~' . $pov['name'] . '" /> ' . $pov['name_with_price'] . '</label>';
						}
					} else if ($option['type'] == 'select') {
						$option_html .= '<select class="form-control" name="order_option[' . $order_option_id . '][value]">';
						$option_html .= '<option value="">' . $data['text_none'] . '</option>';
						foreach ($option['product_option_value'] as $pov) {
							$selected = ($pov['set']) ? 'selected="selected"' : '';
							$option_price = $this->currency->convert($pov['price_prefix'] == '-' ? -$pov['price'] : $pov['price'], $this->config->get('config_currency'), $order_info['currency_code']);
							if ($selected) {
								$included_option_cost += $option_price;
							}
							$option_html .= '<option ' . $selected . ' data-option-price="' . $option_price . '" value="' . $pov['product_option_value_id'] . '~' . $pov['name'] . '">' . $pov['name_with_price'] . '</option>';
						}
						$option_html .= '</select>';
					} else if ($option['type'] == 'textarea') {
						$option_html .= '<textarea class="form-control" name="order_option[' . $order_option_id . '][value]">' . $option['value'] . '</textarea>';
					} else {
						$option_html .= '<input type="text" class="form-control" name="order_option[' . $order_option_id . '][value]" value="' . $option['value'] . '" style="width: 141px !important" />';
					}
					
					$option_html .= '</td></tr>';
					$i++;
				}
				
				$option_html .= '</table>';
				
				// products
				$product_info = $this->db->query("SELECT * FROM " . DB_PREFIX . "product WHERE product_id = " . (int)$product['product_id'])->row;
				
				$data['settings'][] = array(
					'type'		=> 'row_start',
				);
				$data['settings'][] = array(
					'key'		=> 'order_product[' . $product['order_product_id'] . '][product_id]',
					'type'		=> 'text',
					'default'	=> $product['product_id'],
					'attributes'=> array('disabled' => 'disabled', 'style' => 'width: 70px !important'),
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> '<img class="product-image pad-right" src="' . (!empty($product_info['image']) ? $this->model_tool_image->resize($product_info['image'], 40, 40) : '') . '" />',
					'class'		=> 'text-center',
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'key'		=> 'order_product[' . $product['order_product_id'] . '][name]',
					'type'		=> 'text',
					'default'	=> html_entity_decode($product['name'], ENT_QUOTES, 'UTF-8'),
					'class'		=> 'typeahead product-name',
					'attributes'=> array('data-type' => 'product', 'placeholder' => $data['placeholder_typeahead']),
					'after'		=> $option_html,
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'key'		=> 'order_product[' . $product['order_product_id'] . '][model]',
					'type'		=> 'text',
					'default'	=> html_entity_decode($product['model'], ENT_QUOTES, 'UTF-8'),
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'key'		=> 'order_product[' . $product['order_product_id'] . '][quantity]',
					'type'		=> 'number',
					'default'	=> $product['quantity'],
					'class'		=> 'short',
					'attributes'=> array('min' => '1', 'step' => '1'),
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'key'		=> 'order_product[' . $product['order_product_id'] . '][price]',
					'type'		=> 'text',
					'default'	=> $product['price'],
					'attributes'=> array('style' => 'width: 100px !important', 'data-base-price' => $product['price'] - $included_option_cost),
					'before'	=> $currency['symbol_left'],
					'after'		=> $currency['symbol_right'],
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				
				$tax_field_attributes = array('style' => 'width: 100px !important');
				if ($product['tax'] > 0) {
					$tax_field_attributes['data-help'] = $data['help_product_tax'] . round(100 * $product['tax'] / $product['price'], 3) . '%';
					$tax_field_attributes['data-taxrate'] = $product['tax'] / $product['price'];
				}
				
				$data['settings'][] = array(
					'key'		=> 'order_product[' . $product['order_product_id'] . '][tax]',
					'type'		=> 'text',
					'default'	=> $product['tax'],
					'attributes'=> $tax_field_attributes,
					'before'	=> $currency['symbol_left'],
					'after'		=> $currency['symbol_right'],
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'key'		=> 'order_product[' . $product['order_product_id'] . '][total]',
					'type'		=> 'text',
					'default'	=> $product['total'],
					'class'		=> 'product-total',
					'attributes'=> array('disabled' => 'disabled', 'style' => 'width: 100px !important'),
					'before'	=> $currency['symbol_left'],
					'after'		=> $currency['symbol_right'] . ' &nbsp; <a class="btn btn-danger btn-xs" onclick="deleteProduct($(this), \'' . $product['order_product_id'] . '\')" data-help="' . $data['button_delete_product'] . '"><i class="fa fa-trash"></i></a>',
				);
				$data['settings'][] = array(
					'type'		=> 'row_end',
				);
			}
			
			$data['settings'][] = array(
				'type'		=> 'row_start',
				'td_attributes' => array('colspan' => 8),
			);
			$data['settings'][] = array(
				'type'		=> 'html',
				'content'	=> '<a class="btn btn-success" onclick="addProduct($(this))"><i class="fa fa-plus"></i> ' . $data['button_add_product'] . '</a>',
			);
			$data['settings'][] = array(
				'type'		=> 'row_end',
			);
			
			// order line items
			$last_total_line_item = '';
			foreach ($order_totals as $key => $line_item) {
				if ($line_item['code'] == 'total') {
					$last_total_line_item = $key;
				}
			}
			
			$tax_rate = '';
			
			foreach ($order_totals as $key => $line_item) {
				if (in_array($line_item['code'], array('tax', 'avalara_integration', 'taxamo_integration', 'taxcloud_integration', 'taxjar_integration'))) {
					$tax_rate_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "tax_rate WHERE `name` = '" . $this->db->escape($line_item['title']) . "'");
					if ($tax_rate_query->num_rows) {
						$tax_rate = round($tax_rate_query->row['rate'], 4);
						if ($tax_rate_query->row['type'] == 'P') {
							$tax_rate .= '%';
						}
					} elseif (strpos($line_item['title'], '%')) {
						$explode = explode('%', $line_item['title']);
						$tax_rate = (float)preg_replace('/[^0-9.]/', '', $explode[0]);
						$tax_rate = fmod($tax_rate, 100) . '%';
					}
				}
				
				$data['settings'][] = array(
					'type'		=> 'row_start',
					'td_attributes' => array('colspan' => 7, 'style' => 'text-align: right'),
				);
				$data['settings'][] = array(
					'key'		=> 'order_total[' . $line_item['order_total_id'] . '][title]',
					'type'		=> 'text',
					'default'	=> html_entity_decode($line_item['title'], ENT_QUOTES, 'UTF-8'),
					'before'	=> '<span class="line-item-code">' . $line_item['code'] . ':</span> ',
					'after'		=> ($key == $last_order_total) ? '&nbsp; &nbsp; &nbsp; &nbsp;' : '&nbsp; <a class="btn btn-success btn-xs" onclick="addLineItem($(this))" data-help="' . $data['button_add_line_item'] . '" style="float: right; position: relative; top: ' . (version_compare(VERSION, '4.0', '<') ? '31px' : '34px') . '; right: 50%; z-index: 2;"><i class="fa fa-plus"></i></a>',
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				
				$array = array(
					'key'		=> 'order_total[' . $line_item['order_total_id'] . '][value]',
					'type'		=> 'text',
					'default'	=> $line_item['value'],
					'class'		=> 'line-item-value line-item-code-' . $line_item['code'],
					'attributes'=> array('style' => 'width: 100px !important', 'data-code' => $line_item['code']),
					'before'	=> $currency['symbol_left'],
					'after'		=> $currency['symbol_right'],
				);
				
				if ($line_item['code'] == 'sub_total' || $key == $last_total_line_item) {
					$array['attributes']['disabled'] = 'disabled';
				}
				
				if ($line_item['code'] != 'sub_total' && $key != $last_total_line_item) {
					$array['after'] = ' &nbsp; <a class="btn btn-danger btn-xs" onclick="deleteLineItem($(this), \'' . $line_item['order_total_id'] . '\')" data-help="' . $data['button_delete_line_item'] . '"><i class="fa fa-trash"></i></a>';
				} else {
					$array['after'] = '';
				}
				
				if ($key != $last_total_line_item && isset($line_item['text'])) {
					$array['after'] = '<input type="text" class="form-control" style="width: 100px !important" name="order_total[' . $line_item['order_total_id'] . '][text]" placeholder="' . $data['placeholder_line_item_text'] . '" data-help="' . $data['help_line_item_text'] . '" value="' . str_replace('"', '&quot;', $line_item['text']) . '">' . $array['after'];
				}
				
				$data['settings'][] = $array;
				
				$data['settings'][] = array(
					'type'		=> 'row_end',
				);
			}
			
			// order history comment
			$data['settings'][] = array(
				'type'		=> 'row_start',
				'td_attributes' => array('colspan' => 7, 'style' => 'text-align: right'),
			);
			$data['settings'][] = array(
				'type'		=> 'html',
				'content'	=> $data['text_add_comment_to_order_history'],
			);
			$data['settings'][] = array(
				'type'		=> 'column',
			);
			$data['settings'][] = array(
				'key'		=> 'order_history[~1][comment]',
				'type'		=> 'textarea',
				'attributes'=> array('style' => 'width: 100% !important'),
			);
			$data['settings'][] = array(
				'key'		=> 'notify',
				'type'		=> 'checkboxes',
				'options'	=> array(1 => $data['text_send_customer_an_email']),
				'after'		=> '<style type="text/css"> .autosave label { color: #555; } </style>',
			);
			$data['settings'][] = array(
				'type'		=> 'row_end',
			);
			
			// refresh taxes button
			if ($tax_rate) {
				$data['settings'][] = array(
					'type'		=> 'row_start',
					'td_attributes' => array('colspan' => 7, 'style' => 'text-align: right'),
				);
				$data['settings'][] = array(
					'type'		=> 'html',
					'content'	=> $data['text_recalculate_taxes'],
				);
				$data['settings'][] = array(
					'type'		=> 'column',
				);
				$data['settings'][] = array(
					'type'		=> 'input',
					'default'	=> $tax_rate,
					'attributes'=> array('style' => 'width: 100px !important', 'data-help' => $data['help_tax_rate']),
					'after'		=> '<a class="btn btn-primary" onclick="recalculateTaxes()">' . $data['button_recalculate'] . '</a>',
				);
				$data['settings'][] = array(
					'type'		=> 'row_end',
				);
			}
			
			// end table
			$data['settings'][] = array(
				'type'		=> 'table_end',
			);
			

			// Edit Other Order Data
			$data['settings'][] = array(
				'type'		=> 'html',
				'content'	=> '<a id="edit-other-order-data" class="btn btn-primary" onclick="$(this).hide(); $(\'.form-group, .text-danger\').slideDown();">' . $data['button_edit_other_order_data'] . '</a>',
			);
			$data['settings'][] = array(
				'key'		=> 'edit_other_order_data',
				'type'		=> 'heading',
				'class'		=> 'form-group',
				'attributes'=> array('style' => 'margin-top: 40px; display: none'),
			);
			$data['settings'][] = array(
				'type'		=> 'html',
				'content'	=> '<div class="text-danger text-center" style="display: none">' . $data['text_edit_other_order_data'] . '</div>',
			);
			
			foreach ($order_info as $key => $value) {
				if (is_null($value)) {
					$value = '';
				}
				
				if ($key == 'order_id' || $key == 'total' || $key == 'payment_country_id' || $key == 'payment_zone_id' || $key == 'shipping_country_id' || $key == 'shipping_zone_id') {
					
					continue;
					
				} elseif ($key == 'customer_id') {
					
					$data['settings'][] = array(
						'key'		=> 'load_customer_data',
						'type'		=> 'text',
						'class'		=> 'nosave typeahead',
						'attributes'=> array('data-type' => 'customer', 'placeholder' => $data['placeholder_load_customer_data'], 'onchange' => 'setCustomerData($(this))'),
					);
					$data['settings'][] = array(
						'key'		=> 'order[' . $order_id . '][' . $key . ']',
						'type'		=> 'text',
						'title'		=> $key . ':',
						'default'	=> (int)$value,
					);
					
				} elseif ($key == 'customer_group_id') {
					
					$data['settings'][] = array(
						'key'		=> 'order[' . $order_id . '][' . $key . ']',
						'type'		=> 'select',
						'options'	=> $data['customer_group_array'],
						'title'		=> str_replace('_id', '', $key) . ':',
						'default'	=> $value,
					);
					
				} elseif ($key == 'payment_country' || $key == 'shipping_country') {
					
					$data['settings'][] = array(
						'key'		=> '',
						'type'		=> 'select',
						'options'	=> $data['country_array'],
						'title'		=> $key . ':',
						'default'	=> $order_info[$key . '_id'],
						'attributes'=> array('id' => $key, 'onchange' => '$(this).next().val($(this).find(\'option:selected\').text()); $(this).next().next().val($(this).val());'),
						'after'		=> '
							<input type="hidden" name="order[' . $order_id . '][' . $key . ']" value="' . html_entity_decode($value, ENT_QUOTES, 'UTF-8') . '">
							<input type="hidden" name="order[' . $order_id . '][' . $key . '_id]" value="' . $order_info[$key . '_id'] . '">
						',
					);
					
				} elseif ($key == 'payment_zone' || $key == 'shipping_zone') {
					
					$data['settings'][] = array(
						'key'		=> '',
						'type'		=> 'select',
						'options'	=> array(),
						'title'		=> $key . ':',
						'attributes'=> array('id' => $key, 'onchange' => '$(this).next().val($(this).find(\'option:selected\').text()); $(this).next().next().val($(this).val());'),
						'after'		=> '
							<input type="hidden" name="order[' . $order_id . '][' . $key . ']" value="' . html_entity_decode($value, ENT_QUOTES, 'UTF-8') . '">
							<input type="hidden" name="order[' . $order_id . '][' . $key . '_id]" value="' . $order_info[$key . '_id'] . '">
						',
					);
					
				} elseif ($key == 'order_status_id') {
					
					$data['settings'][] = array(
						'key'		=> 'order[' . $order_id . '][' . $key . ']',
						'type'		=> 'select',
						'options'	=> $data['order_status_array'],
						'title'		=> str_replace('_id', '', $key) . ':',
						'default'	=> $value,
					);
					
				} elseif ($key == 'custom_field' || $key == 'payment_address_format' || $key == 'shipping_address_format' || $key == 'payment_custom_field' || $key == 'shipping_custom_field') {
					
					$data['settings'][] = array(
						'key'		=> 'order[' . $order_id . '][' . $key . ']',
						'type'		=> 'textarea',
						'title'		=> $key . ':',
						'default'	=> str_replace('&quot;', '\"', $value),
					);
					
				} elseif ($key == 'payment_method' || $key == 'shipping_method') {
					
					$data['settings'][] = array(
						'key'		=> 'order[' . $order_id . '][' . $key . ']',
						'type'		=> (version_compare(VERSION, '4.0.2.0', '<') ? 'text' : 'textarea'),
						'title'		=> $key . ':',
						'default'	=> $value,
					);
					
				} else {
					
					$field_type = (strpos($value, "\n")) ? 'textarea' : 'text';
					$data['settings'][] = array(
						'key'		=> 'order[' . $order_id . '][' . $key . ']',
						'type'		=> $field_type,
						'title'		=> $key . ':',
						'default'	=> html_entity_decode($value, ENT_QUOTES, 'UTF-8'),
					);
					
				}
			}
			
			//------------------------------------------------------------------------------
			// Custom javascript
			//------------------------------------------------------------------------------
			$data['settings'][] = array(
				'type'		=> 'html',
				'content'	=> "
					<input type='hidden' id='delete-products' name='delete_products' />
					<input type='hidden' id='delete-line-items' name='delete_line_items' />
					<input type='hidden' id='delete-vouchers' name='delete_vouchers' />
					
					<script>
						$('.typeahead').on('keydown', function(){
							if (event.which == 38 || event.which == 40) {
								var productInput = $(this);
								setTimeout(function(){
									productInput.val('');
								}, 10);
							}
						});
						
						$('#edit-other-order-data').parent().siblings('.form-group').hide();
						$('#edit-other-order-data').parent().siblings('.setting').find('hr').hide();
						
						$(document).on('keyup', 'input', calculateTotal);
						$(document).on('click', '.btn-danger', calculateTotal);
						
						function calculateTotal() {
							$('.product-total').each(function(){
								quantity = parseFloat($(this).parents('td').prev().prev().prev().find('input').val());
								if (!quantity) quantity = 0;
								
								unitPrice = parseFloat($(this).parents('td').prev().prev().find('input').val());
								if (!unitPrice) unitPrice = 0;
								
								taxField = $(this).parents('td').prev().find('input');
								if (taxField.attr('data-taxrate')) {
									taxField.val((unitPrice * taxField.attr('data-taxrate')).toFixed(4));
								}
								
								$(this).val((quantity * unitPrice).toFixed(4));
							});
							
							var total = 0;
							$('.product-total').each(function(){
								total += ($(this).val()) ? parseFloat($(this).val()) : 0;
							});
							$('.line-item-value[disabled]:first').val(total.toFixed(4));
							
							total = 0;
							$('.line-item-value:not([disabled]:last)').each(function(){
								if ($(this).hasClass('line-item-code-intermediate_order_total')) {
									$(this).val(total.toFixed(4));
									if ($(this).next().hasClass('form-control')) {
										$(this).next().val('" . $currency['symbol_left'] . "' + total.toFixed(2) + '" . $currency['symbol_right'] . "');
									}
								} else {
									total += ($(this).val()) ? parseFloat($(this).val()) : 0;
								}
							});
							$('.voucher-amount').each(function(){
								total += ($(this).val()) ? parseFloat($(this).val()) : 0;
							});
							$('.line-item-value[disabled]:last').val(total.toFixed(4));
						}
						
						$(document).on('focus', '.product-name', splitProductData);
						$(document).on('blur', '.product-name', splitProductData);
						
						function splitProductData() {
							if ($(this).val().indexOf('<br>') == -1) return;
							
							var split = $(this).val().split('&nbsp;');
							
							var productID = $('<div/>').html(split[4]).text().replace(', Product ID: ', '');
							productID = parseInt(productID);
							var productImage = $('<div/>').html(split[0].replace('<b>', ''));
							var productName = $('<div/>').html(split[1]).text();
							var productModel = $('<div/>').html(split[2]).text().slice(1, -1);
							var productPrice = $('<div/>').html(split[3]).text().replace('Price: ', '');
							
							$(this).parents('td').prev().prev().find('input').val(productID);
							$(this).parents('td').prev().html(productImage);
							$(this).val(productName).typeahead('setQuery', productName);
							$(this).parents('td').next().find('input').val(productModel);
							$(this).parents('td').next().next().find('input').val('1');
							$(this).parents('td').next().next().next().find('input').val(productPrice.replace(/[^0-9\.]/g, ''));
							
							$(this).parents('td').find('.btn-info').show();
							$(this).parents('td').find('.product-options').remove();
							
							$(this).keyup();
						}
						
						$(document).on('click', '.product-options input[type=checkbox], .product-options input[type=radio]', addOptionPrices);
						$(document).on('change', '.product-options select', addOptionPrices);
						
						function addOptionPrices() {
							element = $(this);
							var optionPrices = 0;
							
							$(this).parents('.product-options').find('input[type=checkbox], input[type=radio]').each(function(){
								if ($(this).attr('data-option-price') && $(this).is(':checked')) {
									optionPrices += parseFloat($(this).attr('data-option-price'));
								}
							});
							
							$(this).parents('.product-options').find('select').each(function(){
								if ($(this).find(':selected').attr('data-option-price')) {
									optionPrices += parseFloat($(this).find(':selected').attr('data-option-price'));
								}
							});
							
							var priceField = element.parents('.product-options').parent().parent().next().next().next().find('input');
							priceField.val((parseFloat(priceField.attr('data-base-price')) + parseFloat(optionPrices)).toFixed(4));
							calculateTotal();
						}
						
						function addProduct(element) {
							var row = element.parents('tr').prev();
							var clone = row.clone();
							clone.html(clone.html().replace(new RegExp(/\[~?(\d+)\]/, 'g'), '[~' + $('.product-total').length + ']'));
							clone.find('input').val('');
							clone.find('input[type=number]').val('1');
							clone.find('.product-image').remove();
							clone.find('.product-options').remove();
							clone.find('input[data-taxrate]').removeAttr('data-taxrate');
							clone.find('.btn-danger').attr('onclick', 'deleteProduct($(this), 0)');
							clone.find('.tt-query').siblings().remove();
							clone.find('.tt-query').removeClass('tt-query').removeAttr('style').unwrap();
							clone.insertAfter(row).show();
							attachTooltips(clone);
						}
						
						function deleteProduct(element, order_product_id) {
							if ($('.product-total').length == 1) {
								alert('" . $data['text_add_a_new_product'] . "');
							} else {
								if (order_product_id) {
									$('#delete-products').val($('#delete-products').val() + ';' + order_product_id);
								}
								element.parents('tr').remove();
							}
						}
						
						function addLineItem(element) {
							var row = element.parents('tr');
							var clone = row.clone();
							clone.html(clone.html().replace(new RegExp(/\[~?(\d+)\]/, 'g'), '[~' + $('.line-item-value').length + ']'));
							clone.find('input').removeAttr('disabled').val('');
							clone.find('.btn-danger').attr('onclick', '$(this).parents(\'tr\').remove()');
							clone.find('.line-item-code').html('handling:');
							clone.insertAfter(row).show();
							attachTooltips(clone);
						}
						
						function deleteLineItem(element, order_total_id) {
							$('#delete-line-items').val($('#delete-line-items').val() + ';' + order_total_id);
							element.parents('tr').remove();
						}
						
						function addVoucher(element) {
							var row = element.parents('tr').prev();
							var clone = row.clone();
							clone.html(clone.html().replace(new RegExp(/\[~?(\d+)\]/, 'g'), '[~' + $('.voucher-amount').length + ']'));
							clone.find('input, textarea').val('');
							clone.find('.btn-danger').attr('onclick', '$(this).parents(\'tr\').remove()');
							clone.insertAfter(row).show();
							attachTooltips(clone);
						}
						
						function deleteVoucher(element, order_voucher_id) {
							$('#delete-vouchers').val($('#delete-vouchers').val() + ';' + order_voucher_id);
							element.parents('tr').remove();
						}
						
						function recalculateTaxes() {
							var lineItemCode = '';
							var taxRate = $('#input-').val();
							if (taxRate.indexOf('%') == -1) {
								taxAmount = parseFloat(taxRate);
							} else {
								total = 0;
								$('.line-item-value').each(function(){
									if ($(this).attr('data-code') == 'tax' || $(this).attr('data-code') == 'avalara_integration' || $(this).attr('data-code') == 'taxamo_integration' || $(this).attr('data-code') == 'taxcloud_integration' || $(this).attr('data-code') == 'taxjar_integration') {
										lineItemCode = $(this).attr('data-code');
										return false;
									} else {
										total += ($(this).val()) ? parseFloat($(this).val()) : 0;
									}
								});
								taxAmount = total * taxRate.replace('%', '') / 100;
							}
							$('input[data-code=' + lineItemCode + ']').val(taxAmount.toFixed(4));
							$('input[data-code=' + lineItemCode + ']').css('background', '#FFC');
							setTimeout(function(){
								$('input[data-code=' + lineItemCode + ']').css('background', '#FFF');
							}, 500);
							calculateTotal();
						}
						
						function setCustomerData(element) {
							if (element.val().indexOf('[') == -1) {
								return;
							}
							
							var customer_id = element.val().split('[')[1].replace(']', '');
							
							$.ajax({
								url: 'index.php?route=" . $data['extension_route'] . "/getCustomer&customer_id=' + customer_id + '&token=" . $data['token'] . "',
								dataType: 'json',
								success: function(customer) {
									if (!customer.customer_id) {
										return;
									}
									
									$('[name=\"order[" . $order_id . "][customer_id]\"]').val(customer.customer_id);
									$('[name=\"order[" . $order_id . "][customer_group_id]\"]').val(customer.customer_group_id);
									$('[name=\"order[" . $order_id . "][firstname]\"]').val(customer.firstname);
									$('[name=\"order[" . $order_id . "][lastname]\"]').val(customer.lastname);
									$('[name=\"order[" . $order_id . "][email]\"]').val(customer.email);
									$('[name=\"order[" . $order_id . "][telephone]\"]').val(customer.telephone);
									$('[name=\"order[" . $order_id . "][custom_field]\"]').val(customer.custom_field);
									$('[name=\"order[" . $order_id . "][payment_firstname]\"]').val(customer.address_firstname ? customer.address_firstname : customer.firstname);
									$('[name=\"order[" . $order_id . "][payment_lastname]\"]').val(customer.address_lastname ? customer.address_lastname : customer.lastname);
									$('[name=\"order[" . $order_id . "][payment_company]\"]').val(customer.company);
									$('[name=\"order[" . $order_id . "][payment_address_1]\"]').val(customer.address_1);
									$('[name=\"order[" . $order_id . "][payment_address_2]\"]').val(customer.address_2);
									$('[name=\"order[" . $order_id . "][payment_city]\"]').val(customer.city);
									$('[name=\"order[" . $order_id . "][payment_postcode]\"]').val(customer.postcode);
									$('[name=\"order[" . $order_id . "][payment_country]\"]').val(customer.country);
									$('[name=\"order[" . $order_id . "][payment_country_id]\"]').val(customer.country_id);
									$('[name=\"order[" . $order_id . "][payment_zone]\"]').val(customer.zone);
									$('[name=\"order[" . $order_id . "][payment_zone_id]\"]').val(customer.zone_id);
									$('[name=\"order[" . $order_id . "][payment_address_format]\"]').val(customer.address_format);
									$('[name=\"order[" . $order_id . "][payment_custom_field]\"]').val(customer.address_custom_field);
									
									if (customer.country_id) {
										$('#payment_country').val(customer.country_id).change();
										if (customer.zone_id) {
											setTimeout(function(){
												$('#payment_zone').val(customer.zone_id).change();
											}, 2000);
										}
									}
									
									$('[name=\"order[" . $order_id . "][shipping_firstname]\"]').val(customer.address_firstname ? customer.address_firstname : customer.firstname);
									$('[name=\"order[" . $order_id . "][shipping_lastname]\"]').val(customer.address_lastname ? customer.address_lastname : customer.lastname);
									$('[name=\"order[" . $order_id . "][shipping_company]\"]').val(customer.company);
									$('[name=\"order[" . $order_id . "][shipping_address_1]\"]').val(customer.address_1);
									$('[name=\"order[" . $order_id . "][shipping_address_2]\"]').val(customer.address_2);
									$('[name=\"order[" . $order_id . "][shipping_city]\"]').val(customer.city);
									$('[name=\"order[" . $order_id . "][shipping_postcode]\"]').val(customer.postcode);
									$('[name=\"order[" . $order_id . "][shipping_country]\"]').val(customer.country);
									$('[name=\"order[" . $order_id . "][shipping_country_id]\"]').val(customer.country_id);
									$('[name=\"order[" . $order_id . "][shipping_zone]\"]').val(customer.zone);
									$('[name=\"order[" . $order_id . "][shipping_zone_id]\"]').val(customer.zone_id);
									$('[name=\"order[" . $order_id . "][shipping_address_format]\"]').val(customer.address_format);
									$('[name=\"order[" . $order_id . "][shipping_custom_field]\"]').val(customer.address_custom_field);
									
									if (customer.country_id) {
										$('#shipping_country').val(customer.country_id).change();
										if (customer.zone_id) {
											setTimeout(function(){
												$('#shipping_zone').val(customer.zone_id).change();
											}, 2000);
										}
									}
									
									$('[name=\"order[" . $order_id . "][ip]\"]').val(customer.ip);
									element.typeahead('setQuery', '');
								},
								error: function(xhr, status, error) {
									alert(xhr.responseText ? xhr.responseText : error);
								}
							});
							
						}
						
						$('#payment_country').change(function(){
							$('#payment_zone').html('').load('index.php?route=" . $data['extension_route'] . "/getZones&country_id=' + $(this).val() + '&zone_id=" . $order_info['payment_zone_id'] . "&token=" . $data['token'] . "', function(){
								$('#payment_zone').change();
							});
						});
						
						$('#shipping_country').change(function(){
							$('#shipping_zone').html('').load('index.php?route=" . $data['extension_route'] . "/getZones&country_id=' + $(this).val() + '&zone_id=" . $order_info['shipping_zone_id'] . "&token=" . $data['token'] . "', function(){
								$('#shipping_zone').change();
							});
						});
						
						$(document).ready(function(){
							$('#payment_country, #shipping_country').change();
						});
					</script>
				",
			);
		
		} // end Edit Order
		
		//------------------------------------------------------------------------------
		// end settings
		//------------------------------------------------------------------------------
		
		$this->document->setTitle($data['heading_title']);
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');
		
		if (version_compare(VERSION, '4.0', '<')) {
			$template_file = DIR_TEMPLATE . 'extension/' . $this->type . '/' . $this->name . '.twig';
		} elseif (defined('DIR_EXTENSION')) {
			$template_file = DIR_EXTENSION . $this->name . '/admin/view/template/' . $this->type . '/' . $this->name . '.twig';
		}
		
		if (is_file($template_file)) {
			extract($data);
			
			ob_start();
			if (version_compare(VERSION, '4.0', '<')) {
				require(class_exists('VQMod') ? \VQMod::modCheck(modification($template_file)) : modification($template_file));
			} else {
				require(class_exists('VQMod') ? \VQMod::modCheck($template_file) : $template_file);
			}
			$output = ob_get_clean();
			
			if (version_compare(VERSION, '3.0', '>=')) {
				$output = str_replace(array('&token=', '&amp;token='), '&user_token=', $output);
			}
			
			if (version_compare(VERSION, '4.0', '>=')) {
				$separator = (version_compare(VERSION, '4.0.2.0', '<')) ? '|' : '.';
				$output = str_replace($data['extension_route'] . '/', $data['extension_route'] . $separator, $output);
			}
			
			// extension-specific
			$output = str_replace('&q=%QUERY', '&order_id=' . $order_id . '&q=%QUERY', $output);
			// end
			
			echo $output;
		} else {
			echo 'Error loading template file: ' . $template_file;
		}
	}
	
	//==============================================================================
	// Helper functions
	//==============================================================================
	private function hasPermission($permission) {
		if (version_compare(VERSION, '2.3', '<')) {
			return $this->user->hasPermission($permission, $this->type . '/' . $this->name);
		} elseif (version_compare(VERSION, '4.0', '<')) {
			return $this->user->hasPermission($permission, 'extension/' . $this->type . '/' . $this->name);
		} else {
			return $this->user->hasPermission($permission, 'extension/' . $this->name . '/' . $this->type . '/' . $this->name);
		}
	}
	
	private function loadLanguage($path) {
		$_ = array();
		$language = array();
		if (version_compare(VERSION, '2.2', '<')) {
			$admin_language = $this->db->query("SELECT * FROM " . DB_PREFIX . "language WHERE `code` = '" . $this->db->escape($this->config->get('config_admin_language')) . "'")->row['directory'];
		} elseif (version_compare(VERSION, '4.0', '<')) {
			$admin_language = $this->config->get('config_admin_language');
		} else {
			$admin_language = $this->config->get('config_language_admin');
		}
		foreach (array('english', 'en-gb', $admin_language) as $directory) {
			$file = DIR_LANGUAGE . $directory . '/' . $directory . '.php';
			if (file_exists($file)) require(class_exists('VQMod') ? \VQMod::modCheck($file) : $file);
			$file = DIR_LANGUAGE . $directory . '/default.php';
			if (file_exists($file)) require(class_exists('VQMod') ? \VQMod::modCheck($file) : $file);
			$file = DIR_LANGUAGE . $directory . '/' . $path . '.php';
			if (file_exists($file)) require(class_exists('VQMod') ? \VQMod::modCheck($file) : $file);
			$file = DIR_LANGUAGE . $directory . '/extension/' . $path . '.php';
			if (file_exists($file)) require(class_exists('VQMod') ? \VQMod::modCheck($file) : $file);
			if (defined('DIR_EXTENSION')) {
				$file = DIR_EXTENSION . 'opencart/admin/language/' . $directory . '/' . $path . '.php';
				if (file_exists($file)) require(class_exists('VQMod') ? \VQMod::modCheck($file) : $file);
				$explode = explode('/', $path);
				$file = DIR_EXTENSION . $explode[1] . '/admin/language/' . $directory . '/' . $path . '.php';
				if (file_exists($file)) require(class_exists('VQMod') ? \VQMod::modCheck($file) : $file);
				$file = DIR_EXTENSION . $this->name . '/admin/language/' . $directory . '/' . $path . '.php';
				if (file_exists($file)) require(class_exists('VQMod') ? \VQMod::modCheck($file) : $file);
			}
			$language = array_merge($language, $_);
		}
		return $language;
	}
	
	//==============================================================================
	// checkVersion()
	//==============================================================================
	public function checkVersion() {
		$data = $this->loadLanguage($this->type . '/' . $this->name);
		
		$curl = curl_init('https://www.getclearthinking.com/downloads/checkVersion?extension=' . urlencode($data['heading_title']));
		curl_setopt_array($curl, array(
			CURLOPT_CONNECTTIMEOUT	=> 10,
			CURLOPT_RETURNTRANSFER	=> true,
			CURLOPT_TIMEOUT			=> 10,
		));
		$response = curl_exec($curl);
		curl_close($curl);
		
		echo $response;
	}
	
	//==============================================================================
	// update()
	//==============================================================================
	public function update() {
		$data = $this->loadLanguage($this->type . '/' . $this->name);
		
		$curl = curl_init('https://www.getclearthinking.com/downloads/update?extension=' . urlencode($data['heading_title']) . '&domain=' . $this->request->server['HTTP_HOST'] . '&key=' . $this->request->post['license_key']);
		curl_setopt_array($curl, array(
			CURLOPT_CONNECTTIMEOUT	=> 10,
			CURLOPT_RETURNTRANSFER	=> true,
			CURLOPT_TIMEOUT			=> 10,
		));
		$response = curl_exec($curl);
		curl_close($curl);
		
		if (strpos($response, '<i') === 0) {
			echo $response;
			return;
		}
		
		$first_zip = DIR_DOWNLOAD . 'clearthinking.zip';
		$file = fopen($first_zip, 'w+');
		fwrite($file, $response);
		fclose($file);
		
		$temp_directory = DIR_DOWNLOAD . 'clearthinking/';
		$zip = new \ZipArchive();

		if ($zip->open($first_zip) === true) {
			$zip->extractTo($temp_directory);
			$zip->close();
		} else {
			echo 'Invalid zip archive';
			return;
		}
		
		@unlink($first_zip);
		
		if (version_compare(VERSION, '2.0', '<')) {
			$second_zip = $temp_directory . 'OpenCart 1.5 Versions.zip';
		} elseif (version_compare(VERSION, '2.3', '<')) {
			$second_zip = $temp_directory . 'OpenCart 2.0-2.2 Versions.ocmod.zip';
		} elseif (version_compare(VERSION, '4.0', '<')) {
			$second_zip = $temp_directory . 'OpenCart 2.3-3.0 Versions.ocmod.zip';
		} else {
			$second_zip = $temp_directory . 'OpenCart 4 Versions.zip';
		}
		
		$zip = new \ZipArchive();
		
		if (version_compare(VERSION, '4.0', '<')) {
			if ($zip->open($second_zip) === true) {
				$admin_directory = basename(DIR_APPLICATION);
				
				for ($i = 0; $i < $zip->numFiles; $i++) {
					$filepath = str_replace(array('upload/', 'admin/'), array('', $admin_directory . '/'), $zip->getNameIndex($i));
					
					if (strpos($filepath, '.txt')) {
						continue;
					}
					
					if ($filepath === 'install.xml') {
						$xml = $zip->getFromIndex($i);
						
						foreach (array('name', 'code', 'version', 'author', 'link') as $tag) {
							$first_explosion = explode('<' . $tag . '>', $xml);
							$second_explosion = explode('</' . $tag . '>', $first_explosion[1]);
							${'xml_'.$tag} = $second_explosion[0];
						}
						
						$this->db->query("DELETE FROM " . DB_PREFIX . "modification WHERE code = '" . $this->db->escape($xml_code) . "'");
						
						$this->db->query("INSERT INTO " . DB_PREFIX . "modification SET code = '" . $this->db->escape($xml_code) . "', name = '" . $this->db->escape($xml_name) . "', author = '" . $this->db->escape($xml_author) . "', version = '" . $this->db->escape($xml_version) . "', link = '" . $this->db->escape($xml_link) . "', xml = '" . $this->db->escape($xml) . "', status = 1, date_added = NOW()");
						
						continue;
					}
					
					$full_filepath = DIR_APPLICATION . '../' . $filepath;
					
					if (!strpos($filepath, '.')) {
						if (!is_dir($full_filepath)) {
							mkdir($full_filepath, 0777);
						}
						continue;
					}
					
					file_put_contents($full_filepath, $zip->getFromIndex($i));
				}
				
				$zip->close();
			} else {
				echo 'Invalid zip archive';
				return;
			}
		} else {
			if ($zip->open($second_zip) === true) {
				$zip->extractTo($temp_directory);
				$zip->close();
			} else {
				echo 'Invalid zip archive';
				return;
			}
			
			$third_zip = $temp_directory . $this->name . '.ocmod.zip';
			$zip = new \ZipArchive();
			
			if ($zip->open($third_zip) === true) {
				$zip->extractTo(DIR_EXTENSION . $this->name . '/');
				$zip->close();
			} else {
				echo 'Invalid zip archive';
				return;
			}
			
			@unlink($third_zip);
		}
		
		@array_map('unlink', array_filter((array)glob($temp_directory . '*')));
		@rmdir($temp_directory);
		
		echo 'success';
	}
	
	//==============================================================================
	// Custom setting functions
	//==============================================================================
	public function saveSettings() {
		if (!$this->hasPermission('modify')) {
			echo 'PermissionError';
			return;
		}
		
		$data = $this->loadLanguage($this->type . '/' . $this->name);
		$order_id = $this->request->post['order_id'];
		
		// Check for stock subtraction
		$complete_statuses = array_merge($this->config->get('config_processing_status'), $this->config->get('config_complete_status'));
		$subtract_stock = in_array($this->request->post['order'][$order_id]['order_status_id'], $complete_statuses);
		
		$current_order_products = array();
		$current_order_options = array();
		
		$current_order_product_query = $this->db->query("SELECT *, op.quantity FROM " . DB_PREFIX . "order_product op LEFT JOIN " . DB_PREFIX . "product p ON (p.product_id = op.product_id) WHERE op.order_id = " . (int)$order_id);
		foreach ($current_order_product_query->rows as $current_order_product) {
			$current_order_products[$current_order_product['order_product_id']] = $current_order_product;
		}
		
		$current_order_option_query = $this->db->query("SELECT *, pov.quantity FROM " . DB_PREFIX . "order_option oo LEFT JOIN " . DB_PREFIX . "product_option_value pov ON (oo.product_option_value_id = pov.product_option_value_id) WHERE oo.order_id = " . (int)$order_id);
		foreach ($current_order_option_query->rows as $current_order_option) {
			$current_order_options[] = $current_order_option['product_option_value_id'];
		}

		if (!empty($this->request->post['order_product']) && is_array($this->request->post['order_product'])) {
			$deleted_product_ids = [];
			if (!empty($this->request->post['delete_products'])) {
				$explode_deleted = explode(';', (string)$this->request->post['delete_products']);
				array_shift($explode_deleted);
				foreach ($explode_deleted as $del_id) {
					if ($del_id !== '') {
						$deleted_product_ids[(int)$del_id] = true;
					}
				}
			}
			foreach ($this->request->post['order_product'] as $op_id => $columns) {
				if (!is_array($columns) || !array_key_exists('quantity', $columns)) {
					continue;
				}
				if (strpos((string)$op_id, '~') === false && isset($deleted_product_ids[(int)$op_id])) {
					continue;
				}
				if ((int)$columns['quantity'] < 1) {
					echo $data['error_quantity_zero'];
					return;
				}
			}
		}
		
		// Update products and line items
		$line_item_sort_order = 1;
		$last_line_item_total = 0;
		$last_line_item_id = 0;
		
		// delete checkbox options
		$this->db->query("DELETE FROM " . DB_PREFIX . "order_option WHERE order_id = " . (int)$order_id . " AND `type` = 'checkbox'");
		
		// save new data
		foreach ($this->request->post as $key => $value) {
			if ($key == 'order_id' || $key == 'notify') {
				continue;
			}
			
			if ($key == 'delete_products') {
				$explode = explode(';', $value);
				array_shift($explode);
				
				foreach ($explode as $id) {
					if ($subtract_stock && isset($current_order_products[$id])) {
						$this->db->query("UPDATE " . DB_PREFIX . "product SET quantity = quantity + " . (int)$current_order_products[$id]['quantity'] . " WHERE subtract = 1 AND product_id = " . (int)$current_order_products[$id]['product_id']);
						
						$order_options = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_product_id = " . (int)$id)->rows;
						foreach ($order_options as $order_option) {
							if (!$order_option['product_option_value_id']) continue;
							$this->db->query("UPDATE " . DB_PREFIX . "product_option_value SET quantity = quantity + " . (int)$current_order_products[$id]['quantity'] . " WHERE subtract = 1 AND product_option_value_id = " . (int)$order_option['product_option_value_id']);
						}
					}
					
					$this->db->query("DELETE FROM " . DB_PREFIX . "order_product WHERE order_product_id = " . (int)$id);
					$this->db->query("DELETE FROM " . DB_PREFIX . "order_option WHERE order_product_id = " . (int)$id);
				}
				
				continue;
			}
			
			if ($key == 'delete_line_items') {
				$explode = explode(';', $value);
				array_shift($explode);
				foreach ($explode as $id) {
					$this->db->query("DELETE FROM " . DB_PREFIX . "order_total WHERE order_total_id = " . (int)$id);
				}
				continue;
			}
			
			if ($key == 'delete_vouchers') {
				$explode = explode(';', $value);
				array_shift($explode);
				foreach ($explode as $id) {
					$voucher_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_voucher WHERE order_voucher_id = " . (int)$id);
					if (!empty($voucher_query->row['voucher_id'])) {
						$this->db->query("DELETE FROM " . DB_PREFIX . "voucher WHERE voucher_id = " . (int)$voucher_query->row['voucher_id']);
					}
					$this->db->query("DELETE FROM " . DB_PREFIX . "order_voucher WHERE order_voucher_id = " . (int)$id);
				}
				continue;
			}
			
			foreach ($value as $id => $columns) {
				if ($key == 'order_voucher' && empty($columns['amount'])) {
					continue;
				}
				
				if (empty($id)) {
					$id = '~0';
				}
				
				$sql = array();
				
				// generate SQL
				foreach ($columns as $k => $v) {
					if (($key == 'order_product' && in_array($k, array('price', 'tax', 'total'))) || ($key == 'order_total' && $k == 'value') || ($key == 'order_voucher' && $k == 'amount')) {
						if (empty($v)) $v = 0;
						$v /= round($this->request->post['order'][$order_id]['currency_value'], 4);
					}
					
					if ($key == 'order' && strpos($k, 'custom_field') !== false) {
						$v = str_replace('&quot;', '"', $v);
					}
					
					if (version_compare(VERSION, '4.0.2.0', '>=')) {
						if ($key == 'order' && ($k == 'payment_method' || $k == 'shipping_method')) {
							$v = str_replace('&quot;', '"', $v);
						}
					}
					
					if ($key == 'order_total' && $k == 'text') {
						$v = html_entity_decode($v, ENT_QUOTES, 'UTF-8');
					}
					
					if ($key == 'order_option' && empty($columns['value'])) {
						if (strpos($id, '~') === false) {
							$this->db->query("DELETE FROM " . DB_PREFIX . "order_option WHERE order_option_id = " . (int)$id);
						}
						continue 2;
					}
					
					if ($key == 'order_option' && $k == 'value') {
						$id_and_value = explode('~', $v);
						if (isset($id_and_value[1])) {
							$sql[] = "`product_option_value_id` = " . (int)$id_and_value[0];
							$text_value = $id_and_value[1];
						} else {
							$text_value = $id_and_value[0];
						}
						$sql[] = "`value` = '" . $this->db->escape($text_value) . "'";
					} else {
						$sql[] = "`" . $k . "` = '" . $this->db->escape($v) . "'";
					}
				}
				
				// generate additional SQL
				$additional_insert_sql = "";
				
				if ($key == 'order_option') {
					if (strpos($id, '~') !== false) {
						$id_parts = explode('-', substr($id, 1));
						$sql[] = "order_product_id = " . (int)$id_parts[0];
						$sql[] = "product_option_id = " . (int)$id_parts[1];
					} 
				}
				
				if ($key == 'order_history') {
					if (empty($this->request->post['order_history']['~1']['comment'])) {
						continue;
					}
					
					$notify = (empty($this->request->post['notify'])) ? 0 : 1;
					$additional_insert_sql = ", order_status_id = " . (int)$this->request->post['order'][$order_id]['order_status_id'] . ", notify = " . (int)$notify . ", date_added = NOW()";
					
					if ($notify) {
						$this->sendOrderComment($order_id, $this->request->post['order_history']['~1']['comment']);
					}
				}
				
				if ($key == 'order_total') {
					$sql[] = "`sort_order` = " . (int)$line_item_sort_order;
					$line_item_sort_order++;
					
					if (version_compare(VERSION, '4.0', '>=')) {
						$additional_insert_sql = ", `extension` = 'opencart'";
					}
					
					if ((float)$columns['value'] > 0) {
						$last_line_item_total = (float)$v;
						$last_line_item_id = $id;
						$additional_insert_sql = ", `code` = 'handling'";
					} else {
						$additional_insert_sql = ", `code` = 'coupon'";
					}
				}
				
				if ($key == 'order_voucher') {
					$this->load->model('sale/voucher');
					$voucher_data = $columns;
					
					if (strpos($id, '~') === false) {
						$current_voucher_data = $this->model_sale_voucher->getVoucher($voucher_data['voucher_id']);
						$voucher_data['status'] = $current_voucher_data['status'];
						$this->model_sale_voucher->editVoucher($voucher_data['voucher_id'], $voucher_data);
					} else {
						$voucher_data['status'] = 1;
						if (version_compare(VERSION, '2.2', '<')) {
							$this->model_sale_voucher->addVoucher($voucher_data);
							$voucher_id = $this->db->getLastId();
						} else {
							$voucher_id = $this->model_sale_voucher->addVoucher($voucher_data);
						}
						$sql = str_replace("`voucher_id` = ''", "`voucher_id` = '" . $voucher_id . "'", $sql);
						$this->db->query("UPDATE " . DB_PREFIX . "voucher SET order_id = " . (int)$order_id . " WHERE voucher_id = " . (int)$voucher_id);
						if ($subtract_stock) {
							$this->sendVoucherEmail($order_id, $voucher_id);
						}
					}
				}
				
				// run queries
				if (strpos($id, '~') === false) {
					//echo "UPDATE `" . DB_PREFIX . $key . "` SET " . implode(", ", $sql) . " WHERE " . $key . "_id = " . (int)$id . "\n\n";
					$this->db->query("UPDATE `" . DB_PREFIX . $key . "` SET " . implode(", ", $sql) . " WHERE " . $key . "_id = " . (int)$id);
					$last_id = $id;
				} else {
					//echo "INSERT INTO `" . DB_PREFIX . $key . "` SET " . implode(", ", $sql) . ", order_id = " . (int)$order_id . $additional_insert_sql . "\n\n";
					$this->db->query("INSERT INTO `" . DB_PREFIX . $key . "` SET " . implode(", ", $sql) . ", order_id = " . (int)$order_id . $additional_insert_sql);
					$last_id = $this->db->getLastId();
				}
				
				if ($key == 'order_product' && $subtract_stock) {
					$order_product = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_product_id = " . (int)$last_id)->row;
					$stock_difference = (isset($current_order_products[$id])) ? $order_product['quantity'] - $current_order_products[$id]['quantity'] : $order_product['quantity'];
					$this->db->query("UPDATE " . DB_PREFIX . "product SET quantity = quantity - " . (int)$stock_difference . " WHERE subtract = 1 AND product_id = " . (int)$order_product['product_id']);
					
					$order_options = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_product_id = " . (int)$last_id)->rows;
					foreach ($order_options as $order_option) {
						if (!$order_option['product_option_value_id']) continue;
						$this->db->query("UPDATE " . DB_PREFIX . "product_option_value SET quantity = quantity - " . (int)$stock_difference . " WHERE subtract = 1 AND product_option_value_id = " . (int)$order_option['product_option_value_id']);
					}
				}
				
				if ($key == 'order_option') {
					$order_option = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_option_id = " . (int)$last_id)->row;
					
					if ($order_option['product_option_value_id']) {
						$order_product = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_product_id = " . (int)$order_option['order_product_id'])->row;
						$this->db->query("UPDATE " . DB_PREFIX . "product_option_value SET quantity = quantity - " . (int)$order_product['quantity'] . " WHERE subtract = 1 AND product_option_value_id = " . (int)$order_option['product_option_value_id']);
					}
					
					if (in_array($order_option['product_option_value_id'], $current_order_options)) {
						$this->db->query("UPDATE " . DB_PREFIX . "product_option_value SET quantity = quantity + " . (int)$order_product['quantity'] . " WHERE subtract = 1 AND product_option_value_id = " . (int)$order_option['product_option_value_id']);
					}
				}
			}
			
			// update order total
			if ($key == 'order_total') {
				$this->db->query("UPDATE `" . DB_PREFIX . "order` SET total = '" . $this->db->escape($last_line_item_total) . "' WHERE order_id = " . (int)$order_id);
				
				$first_line_item = reset($value);
				if (isset($first_line_item['text'])) {
					$this->db->query("UPDATE `" . DB_PREFIX . "order_total` SET `text` = '" . $this->currency->format($last_line_item_total, $this->request->post['order'][$order_id]['currency_code'], $this->request->post['order'][$order_id]['currency_value']) . "' WHERE order_total_id = " . (int)$last_line_item_id);
				}
			}
		}

		if ($this->config->get('module_useractivity_status')) {
			$this->load->controller('extension/useractivity/module/useractivity.logEditOrderLineItemsSave');
		}
	}
	
	//==============================================================================
	// Private functions
	//==============================================================================
	private function sendOrderComment($order_id, $comment) {
		$this->load->model('sale/order');
		$order_info = $this->model_sale_order->getOrder($order_id);
		$data = $this->loadLanguage($this->type . '/' . $this->name);
		
		$replace = array(
			'[order_id]',
			'[comment]',
			'[store_url]',
			'[store_name]',
		);
		
		$with = array(
			$order_id,
			$comment,
			$order_info['store_url'],
			html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8'),
		);
		
		$html = str_replace($replace, $with, $data['text_email_template']);
		
		$this->sendEmail($order_info['email'], $order_info['store_name'] . ' - Order ' . $order_id . ' Has Been Updated', nl2br($html), $order_info);
	}
	
	private function sendVoucherEmail($order_id, $voucher_id) {
		$this->load->model('sale/order');
		$order_info = $this->model_sale_order->getOrder($order_id);
		
		$voucher = $this->db->query("SELECT *, vtd.name AS theme FROM " . DB_PREFIX . "voucher v LEFT JOIN " . DB_PREFIX . "voucher_theme vt ON (v.voucher_theme_id = vt.voucher_theme_id) LEFT JOIN " . DB_PREFIX . "voucher_theme_description vtd ON (vt.voucher_theme_id = vtd.voucher_theme_id) WHERE v.voucher_id = " . (int)$voucher_id . " AND vtd.language_id = " . (int)$order_info['language_id'])->row;
		
		// Set up HTML
		if (version_compare(VERSION, '4.0', '<')) {
			$language = new Language($order_info['language_code']);
		} else {
			$language = new \Opencart\System\Library\Language($order_info['language_code']);
			$language->addPath(DIR_LANGUAGE);
		}
		
		$language->load($order_info['language_code']);
		$language->load('mail/voucher');
		
		$data = array();
		$data['title'] = sprintf($language->get('text_subject'), $voucher['from_name']);
		$data['text_greeting'] = sprintf($language->get('text_greeting'), $this->currency->format($voucher['amount'], $order_info['currency_code'], $order_info['currency_value']));
		$data['text_from'] = sprintf($language->get('text_from'), $voucher['from_name']);
		$data['text_message'] = $language->get('text_message');
		$data['text_redeem'] = sprintf($language->get('text_redeem'), $voucher['code']);
		$data['text_footer'] = $language->get('text_footer');
		$data['image'] = (is_file(DIR_IMAGE . $voucher['image'])) ? HTTP_CATALOG . 'image/' . $voucher['image'] : '';
		$data['store_name'] = $order_info['store_name'];
		$data['store_url'] = $order_info['store_url'];
		$data['message'] = nl2br($voucher['message']);
		
		// Send e-mail		
		if (version_compare(VERSION, '2.2', '<')) {
			$html = $this->load->view('mail/voucher.tpl', $data);
		} else {
			$html = $this->load->view('mail/voucher', $data);
		}
		
		$this->sendEmail($voucher['to_email'], sprintf($language->get('text_subject'), $voucher['from_name']), $html, $order_info);
	}
	
	private function sendEmail($to, $subject, $message, $order_info) {
		$mail_options = array(
			'parameter'		=> $this->config->get('config_mail_parameter'),
			'smtp_hostname'	=> $this->config->get('config_mail_smtp_hostname'),
			'smtp_username' => $this->config->get('config_mail_smtp_username'),
			'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
			'smtp_port'		=> $this->config->get('config_mail_smtp_port'),
			'smtp_timeout'	=> $this->config->get('config_mail_smtp_timeout'),
		);
		
		if (version_compare(VERSION, '2.0.2', '<')) {
			$mail = new Mail($this->config->get('config_mail'));
		} elseif (version_compare(VERSION, '4.0.2.0', '<')) {
			if (version_compare(VERSION, '3.0', '<')) {
				$mail = new Mail();
				$mail->protocol = $this->config->get('config_mail_protocol');
			} elseif (version_compare(VERSION, '4.0', '<')) {
				$mail = new Mail($this->config->get('config_mail_engine'));
			} else {
				$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'));
			}
			
			foreach ($mail_options as $key => $value) {
				$mail->{$key} = $value;
			}
		} else {
			$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_options);
		}
		
		$mail->setTo($to);
		$mail->setFrom($this->config->get('config_email'));
		$mail->setSender(html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8'));
		$mail->setSubject(html_entity_decode($subject, ENT_QUOTES, 'UTF-8'));
		$mail->setText(strip_tags(str_replace('<br>', "\n", $message)));
		$mail->setHtml($message);
		
		$mail->send();
	}
	
	//==============================================================================
	// Ajax functions
	//==============================================================================
	public function getCustomer() {
		if (version_compare(VERSION, '4.0', '<')) {
			$customer = $this->db->query("SELECT c.customer_id, c.customer_group_id, c.firstname, c.lastname, c.email, c.telephone, c.custom_field, c.ip, a.firstname AS address_firstname, a.lastname AS address_lastname, a.company, a.address_1, a.address_2, a.city, a.postcode, a.country_id, a.zone_id, a.custom_field AS address_custom_field FROM " . DB_PREFIX . "customer c LEFT JOIN " . DB_PREFIX . "address a ON (c.address_id = a.address_id) WHERE c.customer_id = " . (int)$this->request->get['customer_id'])->row;
		} else {
			$customer = $this->db->query("SELECT c.customer_id, c.customer_group_id, c.firstname, c.lastname, c.email, c.telephone, c.custom_field, c.ip, a.firstname AS address_firstname, a.lastname AS address_lastname, a.company, a.address_1, a.address_2, a.city, a.postcode, a.country_id, a.zone_id, a.custom_field AS address_custom_field FROM " . DB_PREFIX . "customer c LEFT JOIN " . DB_PREFIX . "address a ON (a.customer_id = c.customer_id) WHERE a.default = 1 AND c.customer_id = " . (int)$this->request->get['customer_id'])->row;
		}
		
		if (empty($customer['customer_id'])) {
			echo json_encode(array());
			return;
		}
		
		$language_id = $this->config->get('config_language_id');
		
		if (!empty($customer['country_id'])) {
			if (version_compare(VERSION, '4.1', '<')) {
				$country_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "country WHERE country_id = " . (int)$customer['country_id']);
			} else {
				$country_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "country c LEFT JOIN " . DB_PREFIX . "country_description cd ON (cd.country_id = c.country_id) WHERE c.country_id = " . (int)$customer['country_id'] . " AND cd.language_id = " . (int)$language_id);
			}
			
			$customer['country'] = (!empty($country_query->row['name'])) ? $country_query->row['name'] : '';
			
			if (version_compare(VERSION, '4.0', '>=')) {
				$address_format_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "address_format WHERE address_format_id = " . (int)$country_query->row['address_format_id']);
				$customer['address_format'] = (!empty($address_format_query->row['address_format'])) ? $address_format_query->row['address_format'] : '';
			}
		}
		
		if (!empty($customer['zone_id'])) {
			if (version_compare(VERSION, '4.1', '<')) {
				$zone_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone WHERE zone_id = " . (int)$customer['zone_id']);
			} else {
				$zone_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone z LEFT JOIN " . DB_PREFIX . "zone_description zd ON (zd.zone_id = z.zone_id) WHERE z.zone_id = " . (int)$customer['zone_id'] . " AND zd.language_id = " . (int)$language_id);
			}
			
			$customer['zone'] = (!empty($zone_query->row['name'])) ? $zone_query->row['name'] : '';
		}
		
		echo json_encode($customer);
	}
	
	public function getZones() {
		$output = '';
		
		$this->load->model('localisation/zone');
		$zones = $this->model_localisation_zone->getZonesByCountryId($this->request->get['country_id']);
		
		foreach ($zones as $zone) {
			$selected = (!empty($this->request->get['zone_id']) && $this->request->get['zone_id'] == $zone['zone_id']) ? 'selected="selected"' : '';
			$output .= '<option value="' . $zone['zone_id'] . '" ' . $selected . '>' . $zone['name'] . '</option>';
		}
		
		echo $output;
	}
	
	public function typeahead() {
		$search = (strpos($this->request->get['q'], '[')) ? substr($this->request->get['q'], 0, strpos($this->request->get['q'], ' [')) : $this->request->get['q'];
		
		if ($this->request->get['type'] == 'customer') {
			$query = $this->db->query("SELECT customer_id, CONCAT(firstname, ' ', lastname, ' (', email, ')') as name FROM " . DB_PREFIX . "customer WHERE CONCAT(firstname, ' ', lastname, ' (', email, ')') LIKE '%" . $this->db->escape($search) . "%' ORDER BY name ASC LIMIT 0,100");
			
			$customers = array();
			foreach ($query->rows as $customer) {
				$customers[] = $customer['name'] . ' [' . $customer['customer_id'] . ']';
			}
			
			echo '["' . implode('","', str_replace(array('"', '_id', "\t"), array('&quot;', '', ''), $customers)) . '"]';
			return;
		}
		
		if (version_compare(VERSION, '4.0', '<')) {
			$admin_language = $this->config->get('config_admin_language');
		} else {
			$admin_language = $this->config->get('config_language_admin');
		}
		$admin_language_id = $this->db->query("SELECT * FROM `" . DB_PREFIX . "language` WHERE `code` = '" . $this->db->escape($admin_language) . "'")->row['language_id'];
		
		if (!empty($this->request->get['order_id'])) {
			$customer_group_id = $this->db->query("SELECT customer_group_id FROM `" . DB_PREFIX . "order` WHERE order_id = " . (int)$this->request->get['order_id'])->row['customer_group_id'];
		} else {
			$customer_group_id = $this->config->get('config_customer_group_id');
		}
		
		if (version_compare(VERSION, '4.1', '<')) {
			$special_sql = "(SELECT price FROM " . DB_PREFIX . "product_special ps WHERE ps.product_id = p.product_id AND ps.customer_group_id = " . (int)$customer_group_id . " AND (ps.date_start = '0000-00-00' OR ps.date_start < NOW()) AND (ps.date_end = '0000-00-00' OR ps.date_end > NOW()) ORDER BY ps.priority ASC, ps.price ASC LIMIT 1) AS special";
		} else {
			$special_sql = "(SELECT (CASE WHEN ps.type = 'P' THEN (p.price - (p.price * (ps.price / 100))) WHEN ps.type = 'S' THEN (p.price - ps.price) ELSE ps.price END) FROM " . DB_PREFIX . "product_discount ps WHERE ps.product_id = p.product_id AND ps.customer_group_id = " . (int)$customer_group_id . " AND ps.quantity = 1 AND ps.special = 1 AND ((ps.date_start = '0000-00-00' OR ps.date_start < NOW()) AND (ps.date_end = '0000-00-00' OR ps.date_end > NOW())) ORDER BY ps.priority ASC, ps.price ASC LIMIT 1) AS special";
		}
		
		$query = $this->db->query("SELECT *, " . $special_sql . " FROM " . DB_PREFIX . "product p LEFT JOIN " . DB_PREFIX . "product_description pd ON (pd.product_id = p.product_id) WHERE pd.language_id = " . (int)$admin_language_id . " AND (p.model LIKE '%" . $this->db->escape($search) . "%' OR pd.name LIKE '%" . $this->db->escape($search) . "%') ORDER BY pd.name ASC LIMIT 0,100");
		
		$results = $query->rows;
		
		if (empty($results)) {
			$variations = array();
			for ($i = 0; $i < strlen($search); $i++) {
				$variations[] = $this->db->escape(substr_replace($search, '_', $i, 1));
				$variations[] = $this->db->escape(substr_replace($search, '', $i, 1));
				if ($i != strlen($search)-1) {
					$transpose = $search;
					$transpose[$i] = $search[$i+1];
					$transpose[$i+1] = $search[$i];
					$variations[] = $this->db->escape($transpose);
				}
			}
			$query = $this->db->query("SELECT *, " . $special_sql . " FROM " . DB_PREFIX . "product p LEFT JOIN " . DB_PREFIX . "product_description pd ON (pd.product_id = p.product_id) WHERE pd.language_id = " . (int)$admin_language_id . " AND (p.model LIKE '%" . implode("%' OR p.model LIKE '%", $variations) . "%' OR pd.name LIKE '%" . implode("%' OR pd.name LIKE '%", $variations) . "%') ORDER BY pd.name ASC LIMIT 0,100");
			$results = $query->rows;
		}
		
		if (!empty($this->request->get['order_id'])) {
			$page_currency = $this->db->query("SELECT currency_code FROM `" . DB_PREFIX . "order` WHERE order_id = " . (int)$this->request->get['order_id'])->row['currency_code'];
		} else {
			$page_currency = $this->config->get('config_currency');
		}
		$currency = $this->db->query("SELECT * FROM " . DB_PREFIX . "currency WHERE `code` = '" . $this->db->escape($page_currency) . "'")->row;
		
		$this->load->model('tool/image');
		
		$items = array();
		foreach ($results as $result) {
			$symbol = ($currency['symbol_left']) ? $currency['symbol_left'] : $currency['symbol_right'];
			$items[] = '<b>' . '<img class=\'product-image pad-right\' src=\'' . $this->model_tool_image->resize($result['image'], 40, 40) . '\' />&nbsp;' . html_entity_decode($result['name'], ENT_NOQUOTES, 'UTF-8') . '&nbsp;(' . trim($result['model']) . ')</b><br>&nbsp;<em><small>Price: ' . str_replace('.', '', $symbol) . number_format($this->currency->convert($result['special'] ? $result['special'] : $result['price'], $this->config->get('config_currency'), $page_currency), 4, '.', '') . '&nbsp;, Product ID: ' . $result['product_id'] . ', Stock: ' . $result['quantity'] . '</small></em>';
		}
		
		natcasesort($items);
		echo '["' . implode('","', str_replace(array('"', '_id', "\t"), array('&quot;', '', ''), $items)) . '"]';
	}
	
	//==============================================================================
	// Event hooks
	//==============================================================================
	public function addButton(&$route = '', &$input = array()) {
		$data = $this->loadLanguage($this->type . '/' . $this->name);
		$extension_route = 'extension/' . $this->name . '/' . $this->type . '/' . $this->name;
		
		if (version_compare(VERSION, '3.0', '<')) {
			$token = '&token=' . $this->request->get['token'];
		} else {
			$token = '&user_token=' . $this->request->get['user_token'];
		}
		
		// order list page
		if (!empty($input['add'])) {
			$input['add'] = 'index.php?route=' . $extension_route . $token . '&order_id=new" class="btn btn-warning" data-bs-toggle="tooltip" title="' . $data['button_create_new_order'] . ' (' . $data['heading_title'] . ')"><i class="fa fa-pencil-square-o fa-pencil-square"></i></a> <a href="' . $input['add'];
		}
		
		if (!empty($input['orders'])) {
			foreach ($input['orders'] as &$order) {
				$order['view'] = 'index.php?route=' . $extension_route . $token . '&order_id=' . $order['order_id'] . '" class="btn btn-warning" data-bs-toggle="tooltip" title="' . $data['heading_title'] . '"><i class="fa fa-pencil-square-o fa-pencil-square"></i></a> <a href="' . $order['view'];
			}
		}
		
		// order info page
		if (empty($input['add']) && !empty($input['invoice'])) {
			$input['invoice'] =  'index.php?route=' . $extension_route . $token . '&order_id=' . $input['order_id'] . '" class="btn btn-warning" data-bs-toggle="tooltip" title="' . $data['heading_title'] . '"><i class="fa fa-pencil-square-o fa-pencil-square"></i></a> <a href="' . $input['invoice'];
		}
		
		// customer list page
		if (!empty($input['customers'])) {
			foreach ($input['customers'] as &$customer) {
				$customer['edit'] = 'index.php?route=' . $extension_route . $token . '&order_id=new&customer_id=' . $customer['customer_id'] . '" class="btn btn-warning" data-bs-toggle="tooltip" title="' . $data['button_create_new_order'] . '"><i class="fa fa-pencil-square-o fa-pencil-square"></i></a> <a href="' . $customer['edit'];
			}
		}
	}
}
?>