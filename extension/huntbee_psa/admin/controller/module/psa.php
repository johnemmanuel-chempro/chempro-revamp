<?php
namespace Opencart\Admin\Controller\Extension\HuntbeePsa\Module;
class Psa extends \Opencart\System\Engine\Controller {
	//protected $registry;
	private $error = array();

	private $extension_version 	= '4.0.1';
	private $developer_website 	= 'https://www.huntbee.com/';
	private $docs 				= 'https://www.huntbee.com/resources/docs/product-stock-notification/';
	private $shortcodes 		= 'https://www.huntbee.com/resources/docs/product-stock-notification/short-codes/';
	private $psa_notified_color = '';
	private $psa_product_qty = '';

	public function __construct($registry) {
        parent::__construct($registry);
		//$this->registry = $registry;

		if (!isset($_SESSION))  { 
			session_start(); 
		} 
		$_SESSION["hbfm_access_key"]  	= $this->session->data['user_token'];
		$_SESSION["hbfm_store_url"]		= HTTP_CATALOG;

		$this->load->language('extension/huntbee_psa/module/psa');
		$this->load->model('extension/huntbee_psa/module/psa');

		$this->psa_notified_color 	= ($this->config->get('psa_notified_color')) ? $this->config->get('psa_notified_color') : '106933';
		$this->psa_product_qty 		= ($this->config->get('psa_product_qty')) ? $this->config->get('psa_product_qty') : '1';
    }

	public function index(): void {
		if (isset($this->request->get['store_id'])){
			$data['store_id'] = (int)$this->request->get['store_id'];
		}else{
			$data['store_id'] = 0;
		}

		$this->document->addScript('../extension/huntbee_psa/admin/view/javascript/jscolor/jscolor.js');
		$this->document->addScript('https://www.gstatic.com/charts/loader.js');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['copyright'] = $this->language->get('heading_title').' - '. $this->extension_version . '&nbsp;&copy;&nbsp;<a href="'.$this->developer_website.'">'.$this->developer_website.'</a>';

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/huntbee_psa/module/psa', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/huntbee_psa/module/psa.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');
		
		$data['user_token'] = $this->session->data['user_token'];

		$this->load->model('setting/store');
		$data['stores'] = $this->model_setting_store->getStores();

		$this->load->model('setting/setting');
		$extn_info = $this->model_setting_setting->getSetting('psa', $data['store_id']);

		$data['create_template'] 	= $this->url->link('extension/huntbee_psa/module/psa.create_template', 'user_token=' . $this->session->data['user_token'].'&store_id='.$data['store_id'], true);

		$data['preview_link']		= HTTP_CATALOG.'index.php?route=extension/huntbee_psa/module/psa.preview';
		$data['preview_link'] 		= html_entity_decode($data['preview_link'], ENT_QUOTES, 'UTF-8');

		$data['clear'] 				= $this->url->link('extension/huntbee_psa/module/psa.clear_logs', 'user_token=' . $this->session->data['user_token'], true);
		$data['store_url'] 			= HTTP_CATALOG;

		$data['admin_language_id'] = (int)$this->config->get('config_language_id');

		$data['email_templates'] = $this->model_extension_huntbee_psa_module_psa->getEmailTemplates($data['store_id']);
		
		$this->load->model('localisation/stock_status');
		$data['stock_statuses'] = $this->model_localisation_stock_status->getStockStatuses();

		$this->load->model('localisation/language');
		$data['languages'] = $this->model_localisation_language->getLanguages();
		
		foreach ($data['languages'] as $result){
			$language_id = $result['language_id'];	

			$data['psa_backstock_template'][$language_id] 	= isset($extn_info['psa_backstock_template'.$language_id])?$extn_info['psa_backstock_template'.$language_id]:'0';
			$data['psa_ack_template'][$language_id] 		= isset($extn_info['psa_ack_template'.$language_id])?$extn_info['psa_ack_template'.$language_id]:'0';

			$data['psa_backstock_sms'][$language_id] 	= isset($extn_info['psa_backstock_sms'.$language_id])?$extn_info['psa_backstock_sms'.$language_id]:'{name} {model} {selected_option} is back in stock. Visit website to buy it now.';
			$data['psa_ack_sms'][$language_id] 			= isset($extn_info['psa_ack_sms'.$language_id])?$extn_info['psa_ack_sms'.$language_id]:'You have subscribed to {name}. You will be notified as soon as the product is back in stock.';

			$data['psa_notifybtn_p'][$language_id] 				=  isset($extn_info['psa_notifybtn_p'.$language_id])? $extn_info['psa_notifybtn_p'.$language_id]: 'Notify when available';
			$data['psa_notifybtn_f'][$language_id]				=  isset($extn_info['psa_notifybtn_f'.$language_id])? $extn_info['psa_notifybtn_f'.$language_id]: 'Subscribe to this product';
			$data['psa_notifybtn_o'][$language_id] 				=  isset($extn_info['psa_notifybtn_o'.$language_id])? $extn_info['psa_notifybtn_o'.$language_id]: 'Notify';
			$data['psa_t_info'][$language_id] 					=  isset($extn_info['psa_t_info'.$language_id])? $extn_info['psa_t_info'.$language_id]: 'The product is currently Out-of-Stock. Enter your email address below and we will notify you as soon as the product is available.';
			$data['psa_t_info_opt'][$language_id] 				=  isset($extn_info['psa_t_info_opt'.$language_id])? $extn_info['psa_t_info_opt'.$language_id]: '<h3>The Selected option {selected_option} is out-of-stock.</h3>Enter your email address below and we will notify you as soon as the product is available.';

			$data['psa_t_success'][$language_id] 				=  isset($extn_info['psa_t_success'.$language_id])? $extn_info['psa_t_success'.$language_id]: 'Thank you! You will be notified by email as soon as the product is available.';
			$data['psa_t_error_email'][$language_id] 			=  isset($extn_info['psa_t_error_email'.$language_id])? $extn_info['psa_t_error_email'.$language_id]: 'Please enter a valid email address.';
			$data['psa_t_error_name'][$language_id] 			=  isset($extn_info['psa_t_error_name'.$language_id])? $extn_info['psa_t_error_name'.$language_id]: 'Please enter your Name.';
			$data['psa_t_error_phone'][$language_id] 			=  isset($extn_info['psa_t_error_phone'.$language_id])? $extn_info['psa_t_error_phone'.$language_id]: 'Please enter a valid mobile number.';
			$data['psa_t_error_comment'][$language_id] 			=  isset($extn_info['psa_t_error_comment'.$language_id])? $extn_info['psa_t_error_comment'.$language_id]: 'Maximum allowed character for comment is 3000';
			
			$data['psa_t_error_captcha'][$language_id] 			=  isset($extn_info['psa_t_error_captcha'.$language_id])? $extn_info['psa_t_error_captcha'.$language_id]: 'Robot verification failed, please try again!';
			$data['psa_t_warn_captcha'][$language_id] 			=  isset($extn_info['psa_t_warn_captcha'.$language_id])? $extn_info['psa_t_warn_captcha'.$language_id]: 'Please click on the reCAPTCHA box!';

			$data['psa_t_name'][$language_id] 					=  isset($extn_info['psa_t_name'.$language_id])? $extn_info['psa_t_name'.$language_id]: 'Name';
			$data['psa_t_email'][$language_id] 					=  isset($extn_info['psa_t_email'.$language_id])? $extn_info['psa_t_email'.$language_id]: 'Email';
			$data['psa_t_phone'][$language_id] 					=  isset($extn_info['psa_t_phone'.$language_id])? $extn_info['psa_t_phone'.$language_id]: 'Phone';
			$data['psa_t_comment'][$language_id] 				=  isset($extn_info['psa_t_comment'.$language_id])? $extn_info['psa_t_comment'.$language_id]: 'Comments';
			$data['psa_t_name_ph'][$language_id] 				=  isset($extn_info['psa_t_name_ph'.$language_id])? $extn_info['psa_t_name_ph'.$language_id]: 'Enter your Name';
			$data['psa_t_email_ph'][$language_id] 				=  isset($extn_info['psa_t_email_ph'.$language_id])? $extn_info['psa_t_email_ph'.$language_id]: 'Enter your Email';
			$data['psa_t_phone_ph'][$language_id] 				=  isset($extn_info['psa_t_phone_ph'.$language_id])? $extn_info['psa_t_phone_ph'.$language_id]: 'Enter your Phone Number';
			$data['psa_t_comment_ph'][$language_id]				=  isset($extn_info['psa_t_comment_ph'.$language_id])? $extn_info['psa_t_comment_ph'.$language_id]: 'Mention comments (if any)';
			
			$data['psa_t_duplicate'][$language_id] 				=  isset($extn_info['psa_t_duplicate'.$language_id])? $extn_info['psa_t_duplicate'.$language_id]: 'A stock alert has already been registered for this product. You will receive an email notification once the product is back in stock.';
			$data['psa_t_invalid'][$language_id] 				=  isset($extn_info['psa_t_invalid'.$language_id])? $extn_info['psa_t_invalid'.$language_id]: 'Invalid Product ID!';
	   	}

		$data['psa_product_qty'] 		= isset($extn_info['psa_product_qty'])?$extn_info['psa_product_qty']:'1';
		$data['psa_notified_color'] 	= isset($extn_info['psa_notified_color'])?$extn_info['psa_notified_color']:'106933';

		$data['psa_admin_to'] 			= isset($extn_info['psa_admin_to'])?$extn_info['psa_admin_to']: $this->config->get('config_email');
		$data['psa_admin_template'] 	= isset($extn_info['psa_admin_template'])?$extn_info['psa_admin_template']:'0';
		$data['psa_admin_notify'] 		= isset($extn_info['psa_admin_notify'])?$extn_info['psa_admin_notify']: '';

		$data['psa_backstock_status'] 	= isset($extn_info['psa_backstock_status'])?$extn_info['psa_backstock_status']: '';
		$data['psa_ack_status'] 		= isset($extn_info['psa_ack_status'])?$extn_info['psa_ack_status']: '';

		$data['psa_backstock_sms_status'] 	= isset($extn_info['psa_backstock_sms_status'])?$extn_info['psa_backstock_sms_status']: '';
		$data['psa_ack_sms_status'] 		= isset($extn_info['psa_ack_sms_status'])?$extn_info['psa_ack_sms_status']: '';

		$data['psa_sms_http_api'] 		= isset($extn_info['psa_sms_http_api'])?$extn_info['psa_sms_http_api']: '';

		$data['psa_name_show'] 			= isset($extn_info['psa_name_show'])?$extn_info['psa_name_show']: '';
		$data['psa_name_required'] 		= isset($extn_info['psa_name_required'])?$extn_info['psa_name_required']: '';
		$data['psa_email_show'] 		= isset($extn_info['psa_email_show'])?$extn_info['psa_email_show']: '';
		$data['psa_email_required'] 	= isset($extn_info['psa_email_required'])?$extn_info['psa_email_required']: '';
		$data['psa_phone_show'] 		= isset($extn_info['psa_phone_show'])?$extn_info['psa_phone_show']: '';
		$data['psa_phone_required'] 	= isset($extn_info['psa_phone_required'])?$extn_info['psa_phone_required']: '';		
		$data['psa_comment_show'] 		= isset($extn_info['psa_comment_show'])?$extn_info['psa_comment_show']: '';
		$data['psa_captcha_show'] 		= isset($extn_info['psa_captcha_show'])?$extn_info['psa_captcha_show']: '';
		$data['psa_css'] 				= isset($extn_info['psa_css'])?$extn_info['psa_css']: '/* Optional custom overrides — theme styles load from notify-form.css */';
		$data['psa_mobile_validation_min'] 		= isset($extn_info['psa_mobile_validation_min'])?$extn_info['psa_mobile_validation_min']: '10';
		$data['psa_mobile_validation_max'] 		= isset($extn_info['psa_mobile_validation_max'])?$extn_info['psa_mobile_validation_max']: '10';

		$data['psa_form_type'] 			= isset($extn_info['psa_form_type'])?$extn_info['psa_form_type']: 'popup';
		$data['psa_animation'] 			= isset($extn_info['psa_animation'])?$extn_info['psa_animation']: 'mfp-zoom-in';
		$data['psa_incl_magnific'] 		= isset($extn_info['psa_incl_magnific'])?$extn_info['psa_incl_magnific']: '';
		$data['psa_campaign'] 			= isset($extn_info['psa_campaign'])?$extn_info['psa_campaign']: '&utm_source=huntbee_extension&utm_medium=email&utm_campaign=product_stock_notification';
		
		$data['psa_authkey'] 			= isset($extn_info['psa_authkey'])?$extn_info['psa_authkey']: md5(rand());
		$data['psa_cron_command'] 		= 'wget --quiet --delete-after "'.HTTP_CATALOG.'index.php?route=extension/huntbee_psa/module/psa.notify&authkey='.$data['psa_authkey'].'"';
		$data['psa_cron_demand'] 		= 'wget --quiet --delete-after "'.HTTP_CATALOG.'index.php?route=extension/huntbee_psa/module/psa.emaildemandedproducts&authkey='.$data['psa_authkey'].'"';


		$data['psa_stock_status'] 		= isset($extn_info['psa_stock_status'])?$extn_info['psa_stock_status']: array();
		$data['psa_manual_rule'] 		= isset($extn_info['psa_manual_rule'])?$extn_info['psa_manual_rule']: '';
		$data['psa_worklog'] 			= isset($extn_info['psa_worklog'])?$extn_info['psa_worklog']: '';

		$columns = $this->model_extension_huntbee_psa_module_psa->table_columns();
	
		foreach ($columns as $column) {
			$data['psa_col'][$column] 	= isset($extn_info['psa_col_'.$column])?$extn_info['psa_col_'.$column]:'';
			$data['show'][$column] 		= isset($extn_info['psa_col_'.$column])?$extn_info['psa_col_'.$column]:false;

			$data['product_columns'][] = array(
				'column_id'		=> $column,
				'column_name'	=> $this->language->get('text_'.$column),
			);
		}

		//LINK OPTIONAL APPS
		if ($this->model_extension_huntbee_psa_module_psa->isExtensionInstalled('email_templates')) {
			$data['et_extn_linked'] = true;
		}else{
			$data['et_extn_linked'] = false;
		}

		if ($this->model_extension_huntbee_psa_module_psa->isExtensionInstalled('opencart_sms')) {
			$data['sms_extn_linked'] = true;
		}else{
			$data['sms_extn_linked'] = false;
		}

	   	$this->model_extension_huntbee_psa_module_psa->auto_delete_ghost_products();

		$data['docs_link'] 		= $this->docs;

		$data['header'] 		= $this->load->controller('common/header');
		$data['column_left'] 	= $this->load->controller('common/column_left');
		$data['footer'] 		= $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/huntbee_psa/module/psa', $data));
	}

	public function delete_records(){
		$type = $this->request->get['type'];

		$this->model_extension_huntbee_psa_module_psa->deleteRecords($type); 

		$json['success'] = $this->language->get('text_records_deleted');

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function notified_date_fix(){
		$this->model_extension_huntbee_psa_module_psa->fixNotifiedDates(); 

		$json['success'] = $this->language->get('text_date_fixed');

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function reports(){
		$this->load->model('tool/image');
		$this->load->model('catalog/product');
		$this->load->model('catalog/category');
		$this->load->model('localisation/language');
		
		$store_id 				= (isset($this->request->get['store_id'])) ? (int)$this->request->get['store_id']: 0;
		$page 					= (isset($this->request->get['page'])) ? (int)$this->request->get['page'] : 1;
		$search 				= (isset($this->request->get['search'])) ? $this->request->get['search'] : '';
		$search_category_id 	= (isset($this->request->get['search_category_id'])) ? $this->request->get['search_category_id'] : '';
		$search_manufacturer_id = (isset($this->request->get['search_manufacturer_id'])) ? $this->request->get['search_manufacturer_id'] : '';
		$search_status 			= (isset($this->request->get['search_status'])) ? $this->request->get['search_status'] : '';
		$search_notified 		= (isset($this->request->get['search_notified'])) ? $this->request->get['search_notified'] : '';

		$data = array(
			'start' 	=> ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' 	=> $this->config->get('config_pagination_admin'),
			'store_id'	=>	$store_id,
			'search'	=> 	$search,
			'search_category_id'		=> $search_category_id,
			'search_manufacturer_id'	=> $search_manufacturer_id,
			'search_status'				=> $search_status,
			'search_notified'			=> $search_notified,
		);

		$data['user_token'] = $this->session->data['user_token'];	
		
		$product_total = $this->model_extension_huntbee_psa_module_psa->getTotalReports($data); 		
		$results = $this->model_extension_huntbee_psa_module_psa->getReports($data);

		$data['products'] = array();
		foreach ($results as $result) {
			if (is_file(DIR_IMAGE . $result['image'])) {
				$image = $this->model_tool_image->resize($result['image'], 40, 40);
			} else {
				$image = $this->model_tool_image->resize('no_image.png', 40, 40);
			}

			$special = '';

			$product_discounts = $this->model_catalog_product->getDiscounts($result['product_id']);

			foreach ($product_discounts as $product_discount) {
				if (($product_discount['date_start'] == '0000-00-00' || strtotime($product_discount['date_start']) < time()) && ($product_discount['date_end'] == '0000-00-00' || strtotime($product_discount['date_end']) > time())) {
					$special = $this->currency->format($product_discount['price'], $this->config->get('config_currency'));

					break;
				}
			}

			$product_categories = array();
			if ($this->config->get('psa_col_category')) {
				$categories = $this->model_catalog_product->getCategories($result['product_id']);

				foreach ($categories as $category_id) {
					$category_info = $this->model_extension_huntbee_psa_module_psa->getCategory($category_id);

					if ($category_info) {
						$product_categories[] = array(
							'category_id' => $category_info['category_id'],
							'name'        => ($category_info['path']) ? $category_info['path'] . ' / ' . $category_info['name'] : $category_info['name']
						);
					}
				}
			}

			$option_quantity = array();
			$validation_qty = true;
			if ($this->config->get('psa_col_option_quantity')) {
				if ($this->model_extension_huntbee_psa_module_psa->isOptionAvailable($result['product_id'])) {
					$option_quantity = $this->model_extension_huntbee_psa_module_psa->getOptionQuantities($result['product_id']);
					$sum_option_qty = $this->model_extension_huntbee_psa_module_psa->optionQuantitySum($result['product_id']);
					
					if ($sum_option_qty != $result['quantity']){
						$validation_qty = false;
					}
				}
			}

			if ($this->config->get('psa_col_conversion')) {
				$has_purchased = $this->model_extension_huntbee_psa_module_psa->hasPurchased($result['enquiry_date'], $result['email'], $result['product_id']);
			}else{
				$has_purchased = false;
			}

			if ($this->config->get('psa_col_customer_purchases')) {
				$fulfilled_amount = $this->model_extension_huntbee_psa_module_psa->getCustomerTotalPurchases($result['email']);
				$fulfilled_count = $this->model_extension_huntbee_psa_module_psa->getCustomerTotalOrders($result['email']);
			}else{
				$fulfilled_amount = '';
				$fulfilled_count = '';
			}

			$data['products'][] = array(
				'oosn_id'				=> $result['oosn_id'],
				'product_id' 			=> $result['product_id'],
				'image'      			=> $image,
				'name' 					=> $result['name'],
				'product_categories' 	=> $product_categories,
				'option_quantity'		=> $option_quantity,
				'model' 				=> $result['model'],
				'sku' 					=> $result['sku'],
				'upc' 					=> $result['upc'],
				'price'      			=> $this->currency->format($result['price'], $this->config->get('config_currency')),
				'special'    			=> $special,
				'manufacturer' 			=> $result['manufacturer'],
				'quantity' 				=> $result['quantity'],
				'stock_status' 			=> $result['stock_status'],
				'selected_options'  	=> ($result['selected_option'] == '0')?'NA': html_entity_decode($result['selected_option'], ENT_QUOTES, 'UTF-8'),
				'oos_options'   		=> ($result['all_selected_option'] == '0')?'NA':html_entity_decode($result['all_selected_option'], ENT_QUOTES, 'UTF-8'),
				'email'  				=> $result['email'],
				'fname'   				=> $result['fname'],
				'phone'   				=> $result['phone'],
				'comment'   			=> html_entity_decode($result['comment'], ENT_QUOTES, 'UTF-8'),
				'language' 	 			=> $this->model_localisation_language->getLanguage($result['customer_language'])['name'],
				'selected_qty'   		=> $result['qty'],
				'ip'   					=> $result['ip'],
				'store'   				=> $this->model_extension_huntbee_psa_module_psa->getStoreName($result['store_id']),
				'validation_qty' 		=> $validation_qty,
				'status'				=> $result['status'],
				'has_purchased'			=> $has_purchased,
				'customer_since'    	=> $this->model_extension_huntbee_psa_module_psa->getCustomerDays($result['email']),
				'pending_by_email'    	=> sprintf($this->language->get('text_total_pending_alerts'), $this->model_extension_huntbee_psa_module_psa->getTotalPendingAlertsByEmail($result['email'])),
				'pending_by_phone'    	=> sprintf($this->language->get('text_total_pending_alerts'), $this->model_extension_huntbee_psa_module_psa->getTotalPendingAlertsByPhone($result['phone'])),
				'fulfilled_amount'		=> $fulfilled_amount,
				'fulfilled_count'		=> $fulfilled_count,
				'enquiry_date' 			=> date("d M Y g:i A", strtotime($result['enquiry_date'])),
				'notified_date'  		=> (!empty($result['notified_date']))? date("d M Y g:i A", strtotime($result['notified_date'])) : '',
				'edit' 					=> $this->url->link('catalog/product.form', 'user_token=' . $this->session->data['user_token'] . '&product_id=' . $result['product_id'], true),
				'view'					=> HTTP_CATALOG.'index.php?route=product/product&product_id='. $result['product_id']
			);
		}
		
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $product_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('extension/huntbee_psa/module/psa.reports', 'user_token=' . $this->session->data['user_token'] . '&store_id='.$store_id.'&search='.$search.'&search_category_id='.$search_category_id.'&search_manufacturer_id='.$search_manufacturer_id.'&search_status='.$search_status.'&search_notified='.$search_notified.'&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($product_total - $this->config->get('config_pagination_admin'))) ? $product_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $product_total, ceil($product_total / $this->config->get('config_pagination_admin')));


		$text_strings = array(
			'text_oosn_id','text_product_id','text_name','text_image','text_model','text_sku','text_upc','text_manufacturer','text_category','text_price','text_quantity','text_option_quantity','text_status','text_conversion','text_customer','text_action_date','text_date_added','text_date_notified','text_action','text_qty_validation_error','text_no_records','text_enable','text_disable','button_edit','button_view',
			'text_customer','text_customer_purchases','text_customer_ip','text_customer_since','text_customer_name','text_customer_email','text_customer_phone',
		);
		
		foreach ($text_strings as $text) {
			$data[$text] = $this->language->get($text);
		}

		$data['column_set_1'] = array(
			array($this->language->get('text_model'),'model','left'),
			array($this->language->get('text_sku'),'sku','left'),
			array($this->language->get('text_upc'),'upc','left'),
			array($this->language->get('text_manufacturer'),'manufacturer','left'),
			array($this->language->get('text_stock_status'),'stock_status','left'),
			array($this->language->get('text_oos_options'),'oos_options','left'),
			array($this->language->get('text_selected_options'),'selected_options','left'),
			array($this->language->get('text_selected_qty'),'selected_qty','center'),
			array($this->language->get('text_comment'),'comment','left'),
			array($this->language->get('text_language'),'language','left'),
			array($this->language->get('text_store'),'store','left'),
		);

		$data['psa_notified_color'] 	= $this->psa_notified_color;

		$this->response->setOutput($this->load->view('extension/huntbee_psa/module/psa_reports', $data));
	}

	public function delete_selected() {		
		if (isset($this->request->post['selected']) && ($this->validate())) {
			foreach ($this->request->post['selected'] as $id) {
				$this->model_extension_huntbee_psa_module_psa->deleteSelected($id);
			}
			$json['success'] = $this->language->get('text_records_deleted');
		}else{
			$json['warning'] =	$this->language->get('error_no_record_selected');
		}
		
		$this->response->setOutput(json_encode($json));
	}
	
	public function reset_selected() {		
		if (isset($this->request->post['selected']) && ($this->validate())) {
			foreach ($this->request->post['selected'] as $id) {
				$this->model_extension_huntbee_psa_module_psa->resetSelected($id);
			}
			$json['success'] = $this->language->get('text_reset_success');
		}else{
			$json['warning'] =	$this->language->get('error_no_record_selected');
		}
		
		$this->response->setOutput(json_encode($json));
	}

	public function demands(){
		$this->load->model('tool/image');
		$this->load->model('catalog/product');
		$this->load->model('catalog/category');
		
		$store_id 				= (isset($this->request->get['store_id'])) ? (int)$this->request->get['store_id']: 0;
		$page 					= (isset($this->request->get['page'])) ? (int)$this->request->get['page'] : 1;
		$search 				= (isset($this->request->get['search'])) ? $this->request->get['search'] : '';
		$search_category_id 	= (isset($this->request->get['search_category_id'])) ? $this->request->get['search_category_id'] : '';
		$search_manufacturer_id = (isset($this->request->get['search_manufacturer_id'])) ? $this->request->get['search_manufacturer_id'] : '';
		$search_status 			= (isset($this->request->get['search_status'])) ? $this->request->get['search_status'] : '';
		$search_notified 		= (isset($this->request->get['search_notified'])) ? $this->request->get['search_notified'] : '0';

		$data = array(
			'start' 	=> ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' 	=> $this->config->get('config_pagination_admin'),
			'store_id'	=> $store_id,
			'search'	=> $search,
			'search_category_id'		=> $search_category_id,
			'search_manufacturer_id'	=> $search_manufacturer_id,
			'search_status'				=> $search_status,
			'search_notified'			=> $search_notified,
		);

		$data['user_token'] = $this->session->data['user_token'];	
		
		$product_total = $this->model_extension_huntbee_psa_module_psa->getTotalDemands($data); 		
		$results = $this->model_extension_huntbee_psa_module_psa->getDemands($data);

		$data['products'] = array();
		foreach ($results as $result) {
			if (is_file(DIR_IMAGE . $result['image'])) {
				$image = $this->model_tool_image->resize($result['image'], 40, 40);
			} else {
				$image = $this->model_tool_image->resize('no_image.png', 40, 40);
			}

			$special = '';

			$product_discounts = $this->model_catalog_product->getDiscounts($result['product_id']);

			foreach ($product_discounts as $product_discount) {
				if (($product_discount['date_start'] == '0000-00-00' || strtotime($product_discount['date_start']) < time()) && ($product_discount['date_end'] == '0000-00-00' || strtotime($product_discount['date_end']) > time())) {
					$special = $this->currency->format($product_discount['price'], $this->config->get('config_currency'));

					break;
				}
			}

			$product_categories = array();
			if ($this->config->get('psa_col_category')) {
				$categories = $this->model_catalog_product->getCategories($result['product_id']);

				foreach ($categories as $category_id) {
					$category_info = $this->model_extension_huntbee_psa_module_psa->getCategory($category_id);

					if ($category_info) {
						$product_categories[] = array(
							'category_id' => $category_info['category_id'],
							'name'        => ($category_info['path']) ? $category_info['path'] . ' / ' . $category_info['name'] : $category_info['name']
						);
					}
				}
			}

			$option_quantity = array();
			$validation_qty = true;
			if ($this->config->get('psa_col_option_quantity')) {
				if ($this->model_extension_huntbee_psa_module_psa->isOptionAvailable($result['product_id'])) {
					$option_quantity = $this->model_extension_huntbee_psa_module_psa->getOptionQuantities($result['product_id']);
					$sum_option_qty = $this->model_extension_huntbee_psa_module_psa->optionQuantitySum($result['product_id']);
					
					if ($sum_option_qty != $result['quantity']){
						$validation_qty = false;
					}
				}
			}

			$data['products'][] = array(
				'product_id' 			=> $result['product_id'],
				'image'      			=> $image,
				'name' 					=> $result['name'],
				'product_categories' 	=> $product_categories,				
				'option_quantity'		=> $option_quantity,
				'model' 				=> $result['model'],
				'sku' 					=> $result['sku'],
				'upc' 					=> $result['upc'],
				'price'      			=> $this->currency->format($result['price'], $this->config->get('config_currency')),
				'special'    			=> $special,
				'manufacturer' 			=> $result['manufacturer'],
				'quantity' 				=> $result['quantity'],
				'stock_status' 			=> $result['stock_status'],
				'selected_options'  	=> ($result['selected_option'] == '0')?'NA': html_entity_decode($result['selected_option'], ENT_QUOTES, 'UTF-8'),
				'selected_qty'   		=> $result['qty'],
				'total_qty'   			=> $result['total_qty'],
				'total_alerts'   		=> $result['total_alerts'],
				'total_notified'   		=> $result['total_notified'],
				'status'				=> $result['status'],
				'edit' 					=> $this->url->link('catalog/product.form', 'user_token=' . $this->session->data['user_token'] . '&product_id=' . $result['product_id'], true),
				'view'					=> HTTP_CATALOG.'index.php?route=product/product&product_id='. $result['product_id']
			);
		}
		
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $product_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('extension/huntbee_psa/module/psa.demands', 'user_token=' . $this->session->data['user_token'] . '&store_id='.$store_id.'&search='.$search.'&search_category_id='.$search_category_id.'&search_manufacturer_id='.$search_manufacturer_id.'&search_status='.$search_status.'&search_notified='.$search_notified.'&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($product_total - $this->config->get('config_pagination_admin'))) ? $product_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $product_total, ceil($product_total / $this->config->get('config_pagination_admin')));


		$data['column_set_1'] = array(
			array($this->language->get('text_model'),'model','left'),
			array($this->language->get('text_sku'),'sku','left'),
			array($this->language->get('text_upc'),'upc','left'),
			array($this->language->get('text_manufacturer'),'manufacturer','left'),
			array($this->language->get('text_stock_status'),'stock_status','left'),
			array($this->language->get('text_selected_options'),'selected_options','left')
		);

		$data['psa_notified_color'] 	= $this->psa_notified_color;

		$this->response->setOutput($this->load->view('extension/huntbee_psa/module/psa_demands', $data));
	}

	public function products(){
		$this->load->model('tool/image');
		$this->load->model('catalog/product');
		$this->load->model('catalog/category');

		$store_id 				= (isset($this->request->get['store_id'])) ? (int)$this->request->get['store_id']: 0;
		$page 					= (isset($this->request->get['page'])) ? (int)$this->request->get['page'] : 1;
		$search 				= (isset($this->request->get['search'])) ? $this->request->get['search'] : '';
		$search_category_id 	= (isset($this->request->get['search_category_id'])) ? $this->request->get['search_category_id'] : '';
		$search_manufacturer_id = (isset($this->request->get['search_manufacturer_id'])) ? $this->request->get['search_manufacturer_id'] : '';
		$search_status 			= (isset($this->request->get['search_status'])) ? $this->request->get['search_status'] : '';
		$search_alert 			= (isset($this->request->get['search_alert'])) ? $this->request->get['search_alert'] : '';

		$data = array(
			'start' 	=> ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' 	=> $this->config->get('config_pagination_admin'),
			'store_id'	=>	$store_id,
			'search'	=>	$search,
			'search_category_id'		=> $search_category_id,
			'search_manufacturer_id'	=> $search_manufacturer_id,
			'search_status'				=> $search_status,
			'search_alert'				=> $search_alert
		);

		$data['user_token'] = $this->session->data['user_token'];	
		
		$product_total = $this->model_extension_huntbee_psa_module_psa->getTotalProducts($data); 		
		$results = $this->model_extension_huntbee_psa_module_psa->getProducts($data);

		$data['products'] = array();
		foreach ($results as $result) {
			if (is_file(DIR_IMAGE . $result['image'])) {
				$image = $this->model_tool_image->resize($result['image'], 40, 40);
			} else {
				$image = $this->model_tool_image->resize('no_image.png', 40, 40);
			}

			$special = '';

			$product_discounts = $this->model_catalog_product->getDiscounts($result['product_id']);

			foreach ($product_discounts as $product_discount) {
				if (($product_discount['date_start'] == '0000-00-00' || strtotime($product_discount['date_start']) < time()) && ($product_discount['date_end'] == '0000-00-00' || strtotime($product_discount['date_end']) > time())) {
					$special = $this->currency->format($product_discount['price'], $this->config->get('config_currency'));

					break;
				}
			}

			$product_categories = array();
			if ($this->config->get('psa_col_category')) {
				$categories = $this->model_catalog_product->getCategories($result['product_id']);

				foreach ($categories as $category_id) {
					$category_info = $this->model_extension_huntbee_psa_module_psa->getCategory($category_id);

					if ($category_info) {
						$product_categories[] = array(
							'category_id' => $category_info['category_id'],
							'name'        => ($category_info['path']) ? $category_info['path'] . ' / ' . $category_info['name'] : $category_info['name']
						);
					}
				}
			}

			$option_quantity = array();
			$validation_qty = true;
			if ($this->config->get('psa_col_option_quantity')) {
				if ($this->model_extension_huntbee_psa_module_psa->isOptionAvailable($result['product_id'])) {
					$option_quantity = $this->model_extension_huntbee_psa_module_psa->getOptionQuantities($result['product_id']);
					$sum_option_qty = $this->model_extension_huntbee_psa_module_psa->optionQuantitySum($result['product_id']);
					
					if ($sum_option_qty != $result['quantity']){
						$validation_qty = false;
					}
				}
			}

			$data['products'][] = array(
				'product_id' 			=> $result['product_id'],
				'image'      			=> $image,
				'name' 					=> $result['name'],
				'product_categories' 	=> $product_categories,
				'option_quantity'		=> $option_quantity,
				'model' 				=> $result['model'],
				'sku' 					=> $result['sku'],
				'upc' 					=> $result['upc'],
				'stock_status_id' 		=> $result['stock_status_id'],
				'price'      			=> $this->currency->format($result['price'], $this->config->get('config_currency')),
				'special'    			=> $special,
				'manufacturer' 			=> $result['manufacturer'],
				'quantity' 				=> $result['quantity'],
				'validation_qty' 		=> $validation_qty,
				'status'				=> $result['status'],
				'notify'				=> ($result['notify'] != NULL)? true:false,
				'date_added'			=> $result['date_added'],
				'edit' 					=> $this->url->link('catalog/product.form', 'user_token=' . $this->session->data['user_token'] . '&product_id=' . $result['product_id'], true),
				'view'					=> HTTP_CATALOG.'index.php?route=product/product&product_id='. $result['product_id']
			);
		}
		
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $product_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('extension/huntbee_psa/module/psa.products', 'user_token=' . $this->session->data['user_token'] . '&store_id='.$store_id.'&search='.$search.'&search_category_id='.$search_category_id.'&search_manufacturer_id='.$search_manufacturer_id.'&search_status='.$search_status.'&search_alert='.$search_alert.'&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($product_total - $this->config->get('config_pagination_admin'))) ? $product_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $product_total, ceil($product_total / $this->config->get('config_pagination_admin')));


		$data['column_set_1'] = array(
			array($this->language->get('text_model'),'model','left'),
			array($this->language->get('text_sku'),'sku','left'),
			array($this->language->get('text_upc'),'upc','left'),
			array($this->language->get('text_manufacturer'),'manufacturer','left'),
		);

		$data['psa_notified_color'] 	= $this->psa_notified_color;

		$this->load->model('localisation/stock_status');
		$data['stock_statuses'] = $this->model_localisation_stock_status->getStockStatuses();

		if ($this->config->get('psa_manual_rule')){
			$data['manual_rule_enabled'] = true;
		}else{
			$data['manual_rule_enabled'] = false;
		}

		$this->response->setOutput($this->load->view('extension/huntbee_psa/module/psa_products', $data));
	}

	public function update_quantity(){
		$product_id 				= (int)$this->request->post['product_id'];
		$value 						= $this->request->post['value'];
			
		if ($value == '') {
			$json['warning'] = $this->language->get('error_empty_qty_field');
		}else{
			if ($this->validate()) {
				$this->model_extension_huntbee_psa_module_psa->updateQuantity($product_id, $value);
				$json['success'] = $this->language->get('text_qty_updated');

				$json['qty'] = $this->model_extension_huntbee_psa_module_psa->getQuantity($product_id);

			}else{
				$json['warning'] = $this->language->get('error_permission');
			}
		}
		
		$this->response->setOutput(json_encode($json));
	}

	public function update_option_quantity(){
		$product_id 				= (int)$this->request->post['product_id'];
		$product_option_value_id 	= (int)$this->request->post['product_option_value_id'];
		$value 						= $this->request->post['value'];
			
		if ($value == '') {
			$json['warning'] = $this->language->get('error_empty_qty_field');
		}else{
			if ($this->validate()) {
				$this->model_extension_huntbee_psa_module_psa->updateOptionQuantity($product_id, $product_option_value_id, $value);
				$json['success'] 	= $this->language->get('text_qty_updated');
				$json['qty'] 		= $this->model_extension_huntbee_psa_module_psa->getQuantity($product_id);
				$json['option_qty'] = $this->model_extension_huntbee_psa_module_psa->getOptionQuantity($product_option_value_id);
			}else{
				$json['warning'] = $this->language->get('error_permission');
			}
		}		
		
		$this->response->setOutput(json_encode($json));
	}

	public function update_status(){
		$product_id 				= (int)$this->request->post['product_id'];
		$value 						= (int)$this->request->post['value'];
			
		if ($this->validate()) {
			$this->model_extension_huntbee_psa_module_psa->updateStatus($product_id, $value);
			$json['success'] = $this->language->get('text_status_updated');
		}else{
			$json['warning'] = $this->language->get('error_permission');
		}
	
		$this->response->setOutput(json_encode($json));
	}

	public function update_stock_status(){
		$product_id 				= (int)$this->request->post['product_id'];
		$stock_status_id 			= (int)$this->request->post['stock_status_id'];
			
		if ($this->validate()) {
			$this->model_extension_huntbee_psa_module_psa->updateStockStatus($product_id, $stock_status_id);
			$json['success'] = $this->language->get('text_stock_status_updated');
		}else{
			$json['warning'] = $this->language->get('error_permission');
		}
	
		$this->response->setOutput(json_encode($json));
	}

	public function update_notify_status(){
		$product_id 				= (int)$this->request->post['product_id'];
		$notify 					= $this->request->post['notify'];
			
		if ($this->validate()) {
			$this->db->query("DELETE FROM ".DB_PREFIX."out_of_stock_product WHERE product_id = '".(int)$product_id."'");

			if ($notify == 'checked') {
				$this->db->query("INSERT INTO ".DB_PREFIX."out_of_stock_product (product_id) VALUES ('".(int)$product_id."')");
			}
			
			$json['success'] = $this->language->get('text_notify_updated');
		}else{
			$json['warning'] = $this->language->get('error_permission');
		}
	
		$this->response->setOutput(json_encode($json));
	}

	public function stats(){
		$store_id = (isset($this->request->get['store_id'])) ? (int)$this->request->get['store_id']: 0;

		$data['month_rows'] = array();
		$data['pie_data'] = array();
		$data['brand_data'] = array();
		$data['category_data'] = array();
		$data['product_data'] = array();

		$alerts_starting_year = $this->model_extension_huntbee_psa_module_psa->recordStartYear();
		$current_year = date("Y"); 

		$text_strings = array(
			'text_data_insufficient','text_chart_title_total_alerts','text_chart_subtitle_total_alerts','text_chart_title_notification_stats','text_chart_title_brand_demands','text_chart_subtitle_brand_demands',
			'text_chart_title_category_demands','text_chart_subtitle_category_demands','text_chart_title_product_demands','text_chart_subtitle_product_demands',
		);
		
		foreach ($text_strings as $text) {
			$data[$text] = $this->language->get($text);
		}

		$data['year_trend'] = array();
		if ($alerts_starting_year) {
			$year_range_start 	= $current_year;
			$year_range_end 	= $current_year - 4; //5 years range
			if ($alerts_starting_year > $year_range_end){
				$year_range_end = $alerts_starting_year;
			}
			$data['year_range'] = range($year_range_start,$year_range_end);

			foreach ($data['year_range'] as $year) {
				$data['year_trend'][$year] =  $this->model_extension_huntbee_psa_module_psa->getTotalAlertsByYear($year, $store_id);
			}

			for ($i = 1; $i <= 12; $i++) {
				$month[$i] = array('"'.$data['year_trend'][$year][$i]['month'].'"');
				foreach ($data['year_range'] as $year) {
					array_push($month[$i], $data['year_trend'][$year][$i]['total']);
				}				
			}
			
			foreach ($month as $m){
				$data['month_rows'][] = '['.implode(',',$m).']';
			}

			//pie chart
			$total_alert 	= $this->model_extension_huntbee_psa_module_psa->getTotalAlert($store_id);
			$total_notified = $this->model_extension_huntbee_psa_module_psa->getTotalNotified($store_id);
			$total_pending = $total_alert - $total_notified;

			$pie_data[] =  array($this->language->get('text_notify'), $this->language->get('text_total'));
			$pie_data[] =  array($this->language->get('text_total_notified'), $total_notified);
			$pie_data[] =  array($this->language->get('text_total_pending'), $total_pending);
			
			$data['pie_data'] = json_encode($pie_data,JSON_NUMERIC_CHECK );

			//TRENDING BRANDS
			$trending_brands = $this->model_extension_huntbee_psa_module_psa->trendingBrands($store_id);
			
			if ($trending_brands) {
				$brand_data[] =  array($this->language->get('text_manufacturer'), $this->language->get('text_total_items_required'));
				foreach ($trending_brands as $brand){
					$brand_data[] =  array(html_entity_decode($brand['manufacturer'], ENT_QUOTES, 'UTF-8'), $brand['total_qty']);
				}	
				$data['brand_data'] = json_encode($brand_data,JSON_NUMERIC_CHECK );
			}

			//TRENDING CATEGORIES
			$trending_categories = $this->model_extension_huntbee_psa_module_psa->trendingCategories($store_id);
			if ($trending_categories) {
				$category_data[] =  array($this->language->get('text_category'), $this->language->get('text_total_items_required'));
				foreach ($trending_categories as $category){
					$category_data[] =  array(html_entity_decode($category['category'], ENT_QUOTES, 'UTF-8'), $category['total_qty']);
				}	
				$data['category_data'] = json_encode($category_data,JSON_NUMERIC_CHECK );
			}

			//TRENDING PRODUCTS
			$trending_products = $this->model_extension_huntbee_psa_module_psa->trendingProducts($store_id);
			if ($trending_products) {
				$product_data[] =  array($this->language->get('text_name'), $this->language->get('text_total_items_required'));
				foreach ($trending_products as $product){
					$product_data[] =  array(html_entity_decode($product['name'], ENT_QUOTES, 'UTF-8'), $product['total_qty']);
				}	
				$data['product_data'] = json_encode($product_data,JSON_NUMERIC_CHECK );
			}
		}

		$this->response->setOutput($this->load->view('extension/huntbee_psa/module/psa_stats', $data));
	}

	public function export2csv_report(){		
		$search 				= (isset($this->request->get['search'])) ? $this->request->get['search'] : '';
		$search_category_id 	= (isset($this->request->get['search_category_id'])) ? $this->request->get['search_category_id'] : '';
		$search_manufacturer_id = (isset($this->request->get['search_manufacturer_id'])) ? $this->request->get['search_manufacturer_id'] : '';
		$search_status 			= (isset($this->request->get['search_status'])) ? $this->request->get['search_status'] : '';
		$search_notified 		= (isset($this->request->get['search_notified'])) ? $this->request->get['search_notified'] : '';

		$filename = 'huntbee_stock_subscription_'.date("Y-m-d-H-i-s").'.csv';

        $fp = fopen('php://output', 'w');
        
        header('Content-type: application/csv');
        header('Content-Disposition: attachment; filename='.$filename);

        fputs( $fp, "\xEF\xBB\xBF" );

		$data = array(
			'search'	=> $search,
			'search_category_id'		=> $search_category_id,
			'search_manufacturer_id'	=> $search_manufacturer_id,
			'search_status'				=> $search_status,
			'search_notified'			=> $search_notified
		);

        $rows = $this->model_extension_huntbee_psa_module_psa->export_reports($data);

		if (!empty($rows)) {
			$first_row = $rows[0];
			
			foreach ($first_row as $key => $value){
				$columns[] = $key;
			}
			fputcsv($fp, $columns);

			foreach ($rows as $row) {	
				fputcsv($fp, $row);
			}	
		}
  
        fclose($fp);
        exit;
	}

	public function export2csv_demand(){		
		$search 				= (isset($this->request->get['search'])) ? $this->request->get['search'] : '';
		$search_category_id 	= (isset($this->request->get['search_category_id'])) ? $this->request->get['search_category_id'] : '';
		$search_manufacturer_id = (isset($this->request->get['search_manufacturer_id'])) ? $this->request->get['search_manufacturer_id'] : '';
		$search_status 			= (isset($this->request->get['search_status'])) ? $this->request->get['search_status'] : '';
		$search_notified 		= (isset($this->request->get['search_notified'])) ? $this->request->get['search_notified'] : '0';

		$filename = 'huntbee_product_demands_'.date("Y-m-d-H-i-s").'.csv';

        $fp = fopen('php://output', 'w');
        
        header('Content-type: application/csv');
        header('Content-Disposition: attachment; filename='.$filename);

        fputs( $fp, "\xEF\xBB\xBF" );

		$data = array(
			'search'	=> $search,
			'search_category_id'		=> $search_category_id,
			'search_manufacturer_id'	=> $search_manufacturer_id,
			'search_status'				=> $search_status,
			'search_notified'			=> $search_notified
		);

        $rows = $this->model_extension_huntbee_psa_module_psa->export_demands($data);

		if (!empty($rows)) {
			$first_row = $rows[0];
			
			foreach ($first_row as $key => $value){
				$columns[] = $key;
			}
			fputcsv($fp, $columns);

			foreach ($rows as $row) {	
				fputcsv($fp, $row);
			}	
		}
  
        fclose($fp);
        exit;
	}

	public function export2csv_product(){		
		$search 				= (isset($this->request->get['search'])) ? $this->request->get['search'] : '';
		$search_category_id 	= (isset($this->request->get['search_category_id'])) ? $this->request->get['search_category_id'] : '';
		$search_manufacturer_id = (isset($this->request->get['search_manufacturer_id'])) ? $this->request->get['search_manufacturer_id'] : '';
		$search_status 			= (isset($this->request->get['search_status'])) ? $this->request->get['search_status'] : '';
		$search_alert 		= (isset($this->request->get['search_alert'])) ? $this->request->get['search_alert'] : '';

		$filename = 'huntbee_stock_products_'.date("Y-m-d-H-i-s").'.csv';

        $fp = fopen('php://output', 'w');
        
        header('Content-type: application/csv');
        header('Content-Disposition: attachment; filename='.$filename);

        fputs( $fp, "\xEF\xBB\xBF" );

		$data = array(
			'search'	=> $search,
			'search_category_id'		=> $search_category_id,
			'search_manufacturer_id'	=> $search_manufacturer_id,
			'search_status'				=> $search_status,
			'search_alert'				=> $search_alert
		);

        $rows = $this->model_extension_huntbee_psa_module_psa->export_products($data);

		if (!empty($rows)) {
			$first_row = $rows[0];
			
			foreach ($first_row as $key => $value){
				$columns[] = $key;
			}
			fputcsv($fp, $columns);

			foreach ($rows as $row) {	
				fputcsv($fp, $row);
			}	
		}
  
        fclose($fp);
        exit;
	}

	public function templates() { 
		$store_id 	= (isset($this->request->get['store_id'])) ? (int)$this->request->get['store_id']: 0;
		$page 		= (isset($this->request->get['page'])) ? (int)$this->request->get['page']: 1;
		$search 	= (isset($this->request->get['search'])) ? $this->request->get['search']: '';
		
		$data = array(
			'start' 	=> ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' 	=> $this->config->get('config_pagination_admin'),
			'store_id'	=> $store_id,
			'search'	=> $search
		);

		$data['user_token'] 	= $this->session->data['user_token'];	
		
		$records_total 		= $this->model_extension_huntbee_psa_module_psa->getTotalTemplates($data); 		
		$records 			= $this->model_extension_huntbee_psa_module_psa->getTemplates($data);
		$data['records'] 	= array();
		
		foreach ($records as $record) {
			$data['records'][] = array(
				'id' 			=> $record['id'],
				'label' 		=> $record['template_label'],
				'edit'			=> $this->url->link('extension/huntbee_psa/module/psa.edit_template', 'user_token=' . $this->session->data['user_token'].'&id='.$record['id'], true),
				'date_added' 	=> $record['date_added']
			);
		}
		
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $records_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('extension/huntbee_psa/module/psa.templates', 'user_token=' . $this->session->data['user_token'] . '&search='.$search.'&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($records_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($records_total - $this->config->get('config_pagination_admin'))) ? $records_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $records_total, ceil($records_total / $this->config->get('config_pagination_admin')));

		$this->response->setOutput($this->load->view('extension/huntbee_psa/module/psa_templates', $data));
	}

	public function create_template() {
		$store_id = (isset($this->request->get['store_id']))? (int)$this->request->get['store_id']:'0';
		$last_inserted_id = $this->model_extension_huntbee_psa_module_psa->addTemplateInstance('NEW LABEL EN',$store_id);
		$this->response->redirect($this->url->link('extension/huntbee_psa/module/psa.edit_template', 'user_token=' . $this->session->data['user_token'].'&id='.$last_inserted_id, true));
	}
	
	public function delete_template() {
		$id = trim($this->request->post['id']);
		$this->db->query("DELETE FROM `" . DB_PREFIX . "hb_build_template` WHERE `id` = '".(int)$id."'");
		$json['success'] = 'Template deleted successfully';
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function edit_template() {
		//$this->document->addScript('view/javascript/ckeditor/ckeditor.js');
		//$this->document->addScript('view/javascript/ckeditor/adapters/jquery.js');

		$this->document->addScript('../extension/huntbee_psa/admin/view/javascript/hb_ckeditor/ckeditor.js');
		$this->document->addScript('../extension/huntbee_psa/admin/view/javascript/hb_ckeditor.js');

		$this->document->addScript('../extension/huntbee_psa/admin/view/javascript/jscolor/jscolor.js');
		//$this->document->addScript('../extension/huntbee_psa/admin/view/javascript/bootstrap-notify.min.js');
		//$this->document->addScript('https://cdnjs.cloudflare.com/ajax/libs/notify/0.4.2/notify.min.js');

		if (isset($this->request->get['store_id'])){
			$data['store_id'] = (int)$this->request->get['store_id'];
		}else{
			$data['store_id'] = 0;
		}
		
		if (isset($this->request->get['id'])){
			$data['template_id'] = (int)$this->request->get['id'];
		}else{
			$data['template_id'] = 0;
		}
		
		$template_id = $data['template_id'];

		$this->load->model('tool/image');
		
		$this->document->setTitle($this->language->get('heading_title_edit'));

  		$data['breadcrumbs'] = array();

   		$data['breadcrumbs'][] = array(
       		'text'      => $this->language->get('text_home'),
			'href'      => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
   		);
		
		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
		);

   		$data['breadcrumbs'][] = array(
       		'text'      => $this->language->get('heading_title'),
			'href'      => $this->url->link('extension/huntbee_psa/module/psa', 'user_token=' . $this->session->data['user_token'].'&store_id='.$data['store_id'], true)
   		);
		
		$data['breadcrumbs'][] = array(
       		'text'      => $this->language->get('heading_title_edit'),
			'href'      => $this->url->link('extension/huntbee_psa/module/psa.edit_template', 'user_token=' . $this->session->data['user_token'].'&id='.$template_id, true)
   		);
				
		$data['cancel'] = $this->url->link('extension/huntbee_psa/module/psa', 'user_token=' . $this->session->data['user_token'] .'&store_id='.$data['store_id']. '&type=module', true);
		$data['user_token'] = $this->session->data['user_token'];
		
		$data['simple_layouts'] 	= $this->model_extension_huntbee_psa_module_psa->simple_layout_templates(DIR_EXTENSION.'huntbee_psa/system/library/simple_email_layouts');
		$data['simple_contents'] 	= $this->model_extension_huntbee_psa_module_psa->simple_layout_templates(DIR_EXTENSION.'huntbee_psa/system/library/simple_email_contents');
		
		$this->load->model('setting/setting');
		$store_info = $this->model_setting_setting->getSetting('config', $data['store_id']);
		$extn_info = $this->model_setting_setting->getSetting('hb_ose', $data['store_id']);
		
		//get data
		$result = $this->model_extension_huntbee_psa_module_psa->getTemplate($template_id);
		$email_options = array();
		$data['label'] = '';
		if ($result){
			$data['label'] = $result['template_label'];
			$result['email_options'] = trim(preg_replace('/\s+/', ' ', $result['email_options']));
			$email_options = json_decode($result['email_options'], true);
		}

		$data['email_body'] 	= (isset($result['draft_body']))? html_entity_decode($result['draft_body'] ??'') : '';

		$data['email_subject'] 	= (isset($email_options['email_subject']))? $email_options['email_subject'] : 'Your order has been updated to the following status: {order_status}';
		$data['sender_name'] 	= (isset($email_options['sender_name']))? $email_options['sender_name'] : $store_info['config_name'];
		$data['sender_email'] 	= (isset($email_options['sender_email']))? $email_options['sender_email'] : $store_info['config_email'];
		$data['email_replyto'] 	= (isset($email_options['email_replyto']))? $email_options['email_replyto'] : '';
		$data['email_bcc'] 		= (isset($email_options['email_bcc']))? $email_options['email_bcc'] : '';
		
		//preview
		$data['preview_link']		= HTTP_CATALOG.'index.php?route=extension/huntbee_psa/module/psa.preview&template_id='.$data['template_id'];
		$data['preview_link'] 		= html_entity_decode($data['preview_link'], ENT_QUOTES, 'UTF-8');

		$data['shortcodes_link'] 		= $this->shortcodes;

		$data['header'] 		= $this->load->controller('common/header');
		$data['column_left'] 	= $this->load->controller('common/column_left');
		$data['footer'] 		= $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/huntbee_psa/module/psa_template_edit', $data));
	}
	
	public function update_label() {
		$id = (int)$this->request->get['id'];
		$label = trim($this->request->post['label']);
			
		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->db->query("UPDATE `" . DB_PREFIX . "hb_build_template` SET `template_label` = '" . $this->db->escape($label). "' WHERE id = '".(int)$id."'");
			$json['success'] = 'Template Label Updated';
		}else{
			$json['warning'] =  $this->language->get('error_permission');
		}
		
		$this->response->setOutput(json_encode($json));
	}
	
	public function savecontents(){
		$template_id 	= (int)$this->request->get['template_id'];
		//$draft_head 	= '<!DOCTYPE html><html><head><title>{email_subject}</title><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="X-UA-Compatible" content="IE=edge" /></head><body>';
		$draft_head		= '';
		$draft_body 	= $this->request->post['draft_body'];
	
		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->db->query("UPDATE " . DB_PREFIX . "hb_build_template SET `draft_head` = '" . $this->db->escape(html_entity_decode($draft_head)). "', `draft_body` = '" . $this->db->escape(html_entity_decode($draft_body)). "', date_modified = now() WHERE `id` = '".(int)$template_id."'");
			$json['success'] = 'Email Contents Saved Successfully';
		}else{
			$json['warning'] =  $this->language->get('error_permission');
		}
		
		$this->response->setOutput(json_encode($json));
	}

	public function saveemailoptions(){
		$template_id = (int)$this->request->get['template_id'];
			
		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->db->query("UPDATE " . DB_PREFIX . "hb_build_template SET `email_options` = '" . $this->db->escape(json_encode($this->request->post)). "', date_modified = now() WHERE `id` = '".(int)$template_id."'");
			$json['success'] = 'Email Options Saved Successfully';
		}else{
			$json['warning'] =  $this->language->get('error_permission');
		}
		
		$this->response->setOutput(json_encode($json));
	}

	public function loadSimpleLayout(){
		$json['layout'] = ' ';
		
		$data = $this->request->post;
		$this->load->model('setting/setting');
		$config 			= $this->model_setting_setting->getSetting('config', (int)$data['store_id']);
		$data['logo'] 		= isset($config['config_logo'])? HTTP_CATALOG.'image/'.$config['config_logo'] : HTTP_CATALOG.'image/catalog/logo.png';
		$data['store_url'] 	= HTTP_CATALOG;
		$data['store_name'] = isset($config['config_name']) ? $config['config_name'] : $this->config->get('config_name');

		$file = DIR_EXTENSION.'huntbee_psa/system/library/simple_email_layouts/'.$data['selected_template'].'.txt';
		if (file_exists($file)) {
			$json['layout'] = file_get_contents($file, FILE_USE_INCLUDE_PATH, null);
			
			$content_file = DIR_EXTENSION.'huntbee_psa/system/library/simple_email_contents/'.$data['email_type'].'.txt';
			if (file_exists($content_file)) {
				$content = file_get_contents($content_file, FILE_USE_INCLUDE_PATH, null);
			}else{
				$content = '';
			}

			$json['layout'] = str_replace('{content}', $content, $json['layout']);
			
			foreach ($data as $key => $value){
				$json['layout'] = str_replace('{'.$key.'}',$value,$json['layout']);
			}
			
		}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));	
	}

	public function logs(): void {
		if (!file_exists(DIR_LOGS . 'huntbee_psa_logs')) {
			mkdir(DIR_LOGS . 'huntbee_psa_logs', 0777, true);
		}

		$file = DIR_LOGS . 'huntbee_psa_logs/psa_logs.txt';
		if (file_exists($file)) {
			$data['log'] = file_get_contents($file, FILE_USE_INCLUDE_PATH, null);
		}else{
			$data['log'] = '';
		}

		$data['user_token'] = $this->session->data['user_token'];

		$this->response->setOutput($this->load->view('extension/huntbee_psa/module/psa_worklog', $data));
	}

	public function clear_logs() {
		if (!$this->validate()) {
			$this->session->data['error'] = $this->language->get('error_permission');
		} else {
			$file = DIR_LOGS . 'huntbee_psa_logs/psa_logs.txt';

			$handle = fopen($file, 'w+');

			fclose($handle);

			$this->session->data['success'] =  $this->language->get('text_success_logs');
		}

		$this->response->redirect($this->url->link('extension/huntbee_psa/module/psa', 'user_token=' . $this->session->data['user_token'], true));
	}

	public function export2csv() {		
		if (isset($this->request->get['search'])) {
			$search = $this->request->get['search'];
		} else {
			$search = '';
		}

		if (isset($this->request->get['search_category_id'])) {
			$search_category_id = $this->request->get['search_category_id'];
		} else {
			$search_category_id = '';
		}

		if (isset($this->request->get['search_manufacturer_id'])) {
			$search_manufacturer_id = $this->request->get['search_manufacturer_id'];
		} else {
			$search_manufacturer_id = '';
		}

		$filename = 'huntbee_psa_'.date("Y-m-d-H-i-s").'.csv';

        $fp = fopen('php://output', 'w');
        
        header('Content-type: application/csv');
        header('Content-Disposition: attachment; filename='.$filename);

        fputs( $fp, "\xEF\xBB\xBF" );

		$data = array(
			'search'					=> $search,
			'search_category_id'		=> $search_category_id,
			'search_manufacturer_id'	=> $search_manufacturer_id
		);
        $rows = $this->model_extension_huntbee_psa_module_psa->export_products($data);

		if (!empty($rows)) {
			$first_row = $rows[0];
			
			foreach ($first_row as $key => $value){
				$columns[] = $key;
			}
			fputcsv($fp, $columns);

			foreach ($rows as $row) {	
				fputcsv($fp, $row);
			}	
		}
  
        fclose($fp);
        exit;
	}

	public function save(): void {
		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/huntbee_psa/module/psa')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('psa', $this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function admin_link(&$route, &$data, &$template) {
        if (!$this->user->hasPermission('access', 'extension/huntbee_psa/module/psa')) {
            return;
        }

		$this->load->language('extension/huntbee_psa/module/psa');

		if (file_exists(DIR_EXTENSION . 'huntbee_psa/admin/model/module/psa.php')) {
			$psa_count = $this->model_extension_huntbee_psa_module_psa->getTotalPending();
		}else{
			$psa_count = 0;
		}

        $menu = [
			'id'       => 'menu-hbpsa',
			'icon'	   => 'fa fa-bell',
			'name'	   => strip_tags($this->language->get('heading_title')),
			'href'     => $this->url->link('extension/huntbee_psa/module/psa', 'user_token=' . $this->session->data['user_token']),
			'children' => []
		];

		if ($psa_count > 0) {
			$menu['badge'] = (string)$psa_count;
		}

        $data['menus'][] = $menu;
    }

	private function validate($permission = 'modify') {
        if (!$this->user->hasPermission($permission, 'extension/huntbee_psa/module/psa')) {
            $this->error['warning'] = $this->language->get('error_permission');
            return false;
        }

        return true;
    }

	public function install(): void {	
		$this->model_extension_huntbee_psa_module_psa->install();
	}

    public function uninstall(): void {
		$this->model_extension_huntbee_psa_module_psa->uninstall();
    }
}
