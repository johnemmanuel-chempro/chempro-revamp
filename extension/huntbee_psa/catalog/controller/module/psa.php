<?php  
namespace Opencart\Catalog\Controller\Extension\HuntbeePsa\Module;

class Psa extends \Opencart\System\Engine\Controller {
	private $error = [];
	private $admin_authenticate = false;
		
	public function __construct($registry) {
		parent::__construct($registry);

		if (isset($this->request->get['authkey'])){
			$given_authkey = $this->request->get['authkey'];
			$stored_authkey = $this->config->get('psa_authkey');

			if ($given_authkey == $stored_authkey){
				$this->admin_authenticate = true;
			}
		}
		//$this->load->language('extension/huntbee_psa/module/psa');
		$this->load->model('extension/huntbee_psa/module/psa');
	}

	public function preview(){
		if (isset($this->request->get['template_id'])) {
			$template_id = (int)$this->request->get['template_id'];
		}else{
			$template_id = '0';
		}
		
		if ($this->admin_authenticate) {
			//get a random alert ID
			$query = $this->db->query("SELECT * FROM  `".DB_PREFIX."out_of_stock_notify` LIMIT 1");
			if ($query->row){
				$product_id 			= (int)$query->row['product_id'];

				$alert_data = array(
					'oosn_id'			=> $query->row['oosn_id'],
					'store_id'			=> $query->row['store_id'],
					'language_id'		=> $query->row['language_id'],
					'customer_name'		=> $query->row['fname'],
					'customer_email'	=> $query->row['email'],
					'customer_phone'	=> $query->row['phone'],
					'comment'			=> $query->row['comment'],
					'ip'				=> $query->row['ip'],
					'qty'				=> $query->row['qty'],
					'selected_option'	=> html_entity_decode($query->row['selected_option'], ENT_QUOTES, 'UTF-8'),
					'all_selected_option'	=> html_entity_decode($query->row['all_selected_option'], ENT_QUOTES, 'UTF-8'),
					'product_id' 	=> $product_id,
					'template_id'	=> (int)$template_id,
					'preview'		=> true,
					'alert_type'	=> 'preview'
				);

				$result = $this->model_extension_huntbee_psa_module_psa->alert($alert_data);
			}else{
				$result = 'NO PRODUCT FOUND FOR GENERATING PREVIEW';
			}
			echo $result;
		}else{
			die('You are not authorized to view this!');
		}
	}
	
	public function confirm(){
		$json = array();

		$this->load->model('catalog/product');

		//date_default_timezone_set('Asia/Calcutta');  //time zone for India
		$data['current_local_datetime'] = date("Y-m-d H:i:s");

		//get all details
		$data['product_id'] 			= (int)$this->request->post['product_id'];
		$data['customer_email']			= $this->request->post['email'];
		$data['qty'] 					= (isset($this->request->post['stock_qty']))? (int)$this->request->post['stock_qty'] : 1;
		$data['selected_option_value']  = html_entity_decode($this->model_extension_huntbee_psa_module_psa->cleanstrings($this->request->post['selected_option_value'])); //id values		
		
		$data['selected_option']		= strip_tags($this->model_extension_huntbee_psa_module_psa->cleanstrings($this->request->post['selected_option'])); //text value
		$data['selected_option'] 		= preg_replace('/(\s)+/', ' ', $data['selected_option']);
		
		$data['all_selected_option'] 	= strip_tags($this->model_extension_huntbee_psa_module_psa->cleanstrings($this->request->post['all_selected_option'])); //text value
		$data['all_selected_option'] 	= preg_replace('/(\s)+/', ' ', $data['all_selected_option']);

		if (isset($this->request->post['name'])){
			$data['customer_name'] = strip_tags($this->model_extension_huntbee_psa_module_psa->cleanstrings($this->request->post['name']));
		}else {
			$data['customer_name'] = '';
		}
		
		if (isset($this->request->post['phone'])){
			$data['customer_phone'] = $this->request->post['phone'];
			$data['customer_phone'] = preg_replace('/\D/', '', $data['customer_phone']);
		}else {
			$data['customer_phone'] = '';
		}
		
		if (isset($this->request->post['stock_comment'])){
			$data['comment'] = strip_tags($this->request->post['stock_comment']);
			$data['comment'] = htmlentities($data['comment']);
		}else {
			$data['comment'] = '';
		}

		$data['language_id']	= $this->config->get('config_language_id');
		$data['store_url'] 		= $this->config->get('config_url');
		$data['store_id'] 		= $this->config->get('config_store_id');
		$data['ip'] 			= ($this->request->server['REMOTE_ADDR'])? $this->request->server['REMOTE_ADDR'] : '';

		$product_info = $this->model_catalog_product->getProduct($data['product_id']);

		if (!$product_info) {
			$json['notify_error'] = html_entity_decode($this->config->get('psa_t_invalid'.$data['language_id']));
		}

		if ($this->config->get('psa_email_required') || ($this->config->get('psa_email_show') && !empty($data['customer_email']))) {
			if (!empty($data['customer_email']) && (oc_strlen($data['customer_email']) < 5) || (oc_strlen($data['customer_email']) > 96) || !filter_var($data['customer_email'], FILTER_VALIDATE_EMAIL)) {
				$json['notify_error'] = html_entity_decode($this->config->get('psa_t_error_email'.$data['language_id']));
			}
		}

		if ($this->config->get('psa_name_required') || ($this->config->get('psa_name_show') && !empty($data['customer_name']))) {
			if ((oc_strlen($data['customer_name']) < 3) || (oc_strlen($data['customer_name']) > 20)) {
				$json['notify_error'] = html_entity_decode($this->config->get('psa_t_error_name'.$data['language_id']));
			}
		}

		if (($this->config->get('psa_phone_required')) || ($this->config->get('psa_mobile_show') && !empty($data['customer_phone'])) ) {
			if ((oc_strlen($data['customer_phone']) < $this->config->get('psa_mobile_validation_min')) || (oc_strlen($data['customer_phone']) > $this->config->get('psa_mobile_validation_max'))) {
				$json['notify_error'] = html_entity_decode($this->config->get('psa_t_error_phone'.$data['language_id']));
			}
		}

		if ($this->config->get('psa_comment_show')) {
			if (oc_strlen($data['comment']) > 3000) {
				$json['notify_error'] = html_entity_decode($this->config->get('psa_t_error_comment'.$data['language_id']));
			}
		}

		//captcha
		if ($this->config->get('psa_captcha_show')){
			if(isset($this->request->post['gcaptcha']) && !empty($this->request->post['gcaptcha'])){
				if (version_compare(VERSION,'3.0.0.0','>=' )) {
					$recaptcha = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . urlencode($this->config->get('captcha_google_secret')) . '&response=' . $this->request->post['gcaptcha'] . '&remoteip=' . $this->request->server['REMOTE_ADDR']);
				}else{
					$recaptcha = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . urlencode($this->config->get('google_captcha_secret')) . '&response=' . $this->request->post['gcaptcha'] . '&remoteip=' . $this->request->server['REMOTE_ADDR']);
				}
				$recaptcha = json_decode($recaptcha, true);
				if (!$recaptcha['success']) {
					$json['notify_error'] = html_entity_decode($this->config->get('psa_t_error_captcha'.$data['language_id']));
				}
			}else{
				$json['notify_error'] = html_entity_decode($this->config->get('psa_t_warn_captcha'.$data['language_id']));
			}
		}

		//check duplicate entry
		if (!$json){
			if ($this->model_extension_huntbee_psa_module_psa->is_alert_duplicate($data)){
				$json['notify_warning'] = html_entity_decode($this->config->get('psa_t_duplicate'.$data['language_id']));
			}
		}

		if (!$json){
			//all valiation and sanitization is done. lets save the alert
			$data['oosn_id'] = $this->model_extension_huntbee_psa_module_psa->add_customer_alert($data);

			//send emails confirmations and admin alert
			$data['alert_type'] 		= 'ack';
			$this->model_extension_huntbee_psa_module_psa->alert($data);

			$data['alert_type'] = 'admin';
			$this->model_extension_huntbee_psa_module_psa->alert($data);

			$json['success'] = html_entity_decode($this->config->get('psa_t_success'.$data['language_id']));
		}
		
		if (isset($this->request->server['HTTP_ORIGIN'])) {
			$this->response->addHeader('Access-Control-Allow-Origin: ' . $this->request->server['HTTP_ORIGIN']);
			$this->response->addHeader('Access-Control-Allow-Methods: GET, PUT, POST, DELETE, OPTIONS');
			$this->response->addHeader('Access-Control-Max-Age: 1000');
			$this->response->addHeader('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));	
	}

	public function notify(){
		$this->model_extension_huntbee_psa_module_psa->addlog('');//ADD EMPTY LINE
		$json =  array();
		$output_text = '';
		$givenkey = (isset($this->request->get['authkey']))? $this->request->get['authkey'] : '';

		if ($this->model_extension_huntbee_psa_module_psa->authenticate_key($givenkey) === false)	{
			$this->model_extension_huntbee_psa_module_psa->addlog('Invalid Auth Key!');
			$this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . ' 403 Forbidden');
			die('Invalid Auth Key!');
		}
		if ($this->config->get('psa_manual_rule')) {
			$rule = 'manual';
		}else{
			$rule = 'qty';
		}

		$product_in_stock = false; //initialize
		$records = $this->model_extension_huntbee_psa_module_psa->getPendingRecords(); 
		if ($records) {
			foreach ($records as $record){
				$oosn_id 				= (int)$record['oosn_id'];
				$store_id 				= (int)$record['store_id'];
				$product_id 			= (int)$record['product_id'];
				$selected_option 		= html_entity_decode($record['selected_option'], ENT_QUOTES, 'UTF-8');  // selected option text format 
				$selected_option_value 	= html_entity_decode($record['selected_option_value'], ENT_QUOTES, 'UTF-8');// selected option values json

				if ($rule == 'manual') {
					if ($this->model_extension_huntbee_psa_module_psa->is_alert_enabled($product_id) == false) {
						$notify_customer_result = $this->model_extension_huntbee_psa_module_psa->notify_customer($oosn_id);
						$output_text   .=  $notify_customer_result.'<br>';
						$product_in_stock = true;
					}
				} else {
					$this->load->model('setting/setting');
					$extn_info = $this->model_setting_setting->getSetting('hb_oosn', $store_id);
	
					$psa_stock_status 	= 	(isset($extn_info['psa_stock_status']))? $extn_info['psa_stock_status'] : array();
					$psa_product_qty 	=	(isset($extn_info['psa_product_qty']))? $extn_info['psa_product_qty'] : "1";

					$stockstatus = $this->model_extension_huntbee_psa_module_psa->getStockStatus($product_id); //checks the overall product quantity and stock status id

					if ($stockstatus){
						$total_available_qty 		= $stockstatus['quantity'];
						$assigned_stock_status_id 	= $stockstatus['stock_status_id'];

						if (empty($psa_stock_status)){ 
							$psa_stock_status = array(0);
							$stock_status_id = 0;
							$assigned_stock_status_id = 0;
						}

						$stock_status_id = $assigned_stock_status_id;
						
						if (($selected_option == '0') or (empty($selected_option)) ) { //option check , options dont exists
							if (($total_available_qty >= $psa_product_qty) and (in_array($stock_status_id, $psa_stock_status))){
								$notify_customer_result = $this->model_extension_huntbee_psa_module_psa->notify_customer($oosn_id);
								$output_text   .=  $notify_customer_result.'<br>';
								$product_in_stock 	= true;
							}
						} else { //option exists	
							$option_instock_flag = 1;	//initialize
							$options = explode('|',$selected_option_value);
							foreach ($options as $option){
								$json 			= $option;
								$obj 			= json_decode($json, true);
								
								$product_id 				= $obj['pi'];
								$product_option_id 			= $obj['poi'];
								$product_option_value_id 	= $obj['povi'];
								
								$no_selection_option = 0; //there could be options which has no option value / qty. eg. textfield
								
								$optionstockstatus = $this->model_extension_huntbee_psa_module_psa->getOptionStockStatus($product_id, $product_option_value_id, $product_option_id);
								
								if ($optionstockstatus){
									$optionstockstatus_qty = $optionstockstatus['quantity'];
								}else {
									$optionstockstatus_qty = 0;
									if ($this->model_extension_huntbee_psa_module_psa->validateOptionExists($product_id, $product_option_id, $product_option_value_id) === true) {
										$no_selection_option = 1;
									}else {
										$this->model_extension_huntbee_psa_module_psa->addlog('Alert ID: '.$oosn_id.' Option not found! - product_id :'.$product_id.', product_option_value_id : '.$product_option_value_id.', product_option_id :'.$product_option_id);
									}
								}
								
								if (($optionstockstatus_qty >= $psa_product_qty) or ($no_selection_option == 1)) {
									$option_instock_flag = $option_instock_flag * 1; 
								}else{
									$option_instock_flag = 0; //setting flag to 0 as one of the customer selected option is out of stock
								}
							} //forach options loop end

							if ($option_instock_flag == 1) {
								$notify_customer_result = $this->model_extension_huntbee_psa_module_psa->notify_customer($oosn_id);
								$output_text   .=  $notify_customer_result.'<br>';
								$product_in_stock = true;
							}
						}// option exists, end else
					}
				}
				
			}
			
			if ($product_in_stock === false){
				$output_text   .= 'No product in the list detected as In-Stock. Ensure product quantity is updated. <br>';
				$this->model_extension_huntbee_psa_module_psa->addlog('No product in the list detected as In-Stock. Ensure product quantity is updated.');
			}
		}else{
			$output_text .= 'No eligible record found to notify!';
		}

		echo $output_text;

	}

	public function notify_selected(){
		if ($this->admin_authenticate) {
			$results = array();
			if (isset($this->request->post['selected'])) {
				foreach ($this->request->post['selected'] as $oosn_id) {
					$results[] = $this->model_extension_huntbee_psa_module_psa->notify_customer($oosn_id);
				}
				//$this->log->write($results);
				echo implode('<br>',$results);
			}
		}else{
			die('You are not authorized to view this!');
		}
	}

	public function notify_popup(){
		if (!$this->config->get('module_psa_status')) {
			return '';
		}

		$data = $this->model_extension_huntbee_psa_module_psa->form_data();
		$data['catalog_url'] = rtrim((string)$this->config->get('config_url'), '/') . '/';
		$data['psa_animation'] = $this->config->get('psa_animation') ?: 'mfp-fade';
		$data['notify_button'] = $data['notify_button'] ?: 'Notify when available';
		$data['notify_button_p'] = $data['notify_button_p'] ?: $data['notify_button'];
		$data['include_magnific'] = !in_array($data['psa_incl_magnific'], ['0', 0, false], true);

		if ($data['psa_incl_magnific'] === null || $data['psa_incl_magnific'] === '') {
			$data['include_magnific'] = true;
		}

		return $this->load->view('extension/huntbee_psa/module/notifyform', $data);
	}

	public function notify_embed(){
		$data = $this->model_extension_huntbee_psa_module_psa->form_data();

		$template_file = 'notifyform_inline';

		return $this->load->view('extension/huntbee_psa/module/'.$template_file, $data);
	}

	public function checkstock() {
		$json = array();
	
		if (isset($this->request->post['product_id'])) {
			$product_id = (int)$this->request->post['product_id'];
		} else {
			$product_id = 0;
		}

		$this->load->model('catalog/product');

		$product_info = $this->model_catalog_product->getProduct($product_id);

		if ($product_info) {
			if (isset($this->request->post['quantity']) && ((int)$this->request->post['quantity'] >= $product_info['minimum'])) {
				$quantity = (int)$this->request->post['quantity'];
			} else {
				$quantity = $product_info['minimum'] ? $product_info['minimum'] : 1;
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

			$product_not_in_stock 				= false;
			$customer_selected_all_options 		= array();
			$customer_selected_outstock_option 	= array();
			$user_selected_option_values 		= array();
			
			$psa_product_qty 	= $this->model_extension_huntbee_psa_module_psa->getThresholdQty();
			$language_id 			= $this->config->get('config_language_id');

			$psa_manual_rule 	= false;
			$psa_manual_notify 	= false;
			if ($this->config->get('psa_manual_rule')) {
				$psa_manual_rule = true;
				$is_notify = $this->db->query("SELECT count(*) as total FROM " . DB_PREFIX . "out_of_stock_product WHERE product_id = '".(int)$product_id."'");
				if ($is_notify->row['total'] > 0) {
					$psa_manual_notify = true;
				}
			}

			if (!$json and !empty($option)) { //program first checks if the product has options
				foreach ($product_options as $product_option) {
					$product_option_id 			= $product_option['product_option_id']; //ID of the option
					//check qty of each option value of option
					//$product_option_value 					= $option[$product_option_id]; //ID of the value of the option selected by the user ... this is an important unique property 
					$product_option_value 					= isset($option[$product_option_id]) ? $option[$product_option_id] : array(); //ID of the value of the option selected by the user ... this is an important unique property 
					
					$customer_selected_option_values 		= (array)$product_option_value;
					
					foreach ($customer_selected_option_values as $product_option_value_id){
						$result = $this->db->query("SELECT a.quantity, b.name, c.stock_status_id from ".DB_PREFIX."product_option_value a, ".DB_PREFIX."option_value_description b, ".DB_PREFIX."product c where a.option_value_id = b.option_value_id and a.product_id = c.product_id and a.product_id = '".(int)$product_id."' and a.product_option_id = '".(int)$product_option_id."' and a.product_option_value_id = '".(int)$product_option_value_id."' and b.language_id = '" . (int)$language_id . "' LIMIT 1");
						if ($result->row){
							$option_qty 		= (int)$result->row['quantity'];
							$option_name		= $result->row['name'];
							$stock_status_id 	= $result->row['stock_status_id']; //this is overall product stock status id from product table
							
							//VALIDATION PART
							$customer_selected_all_options[]  = $product_option['name'] . ' : '. $option_name;

							if (($option_qty < $psa_product_qty) && $this->model_extension_huntbee_psa_module_psa->matchesStockStatus((int)$stock_status_id)){ 
								$product_not_in_stock = true;
								$customer_selected_outstock_option[] 	= $product_option['name'] . ' : '. $option_name;
							}
						}else{
							$customer_selected_all_options[]  = $product_option['name'] . ' : '. $product_option_value_id;
						}
						
						$array_selected_options 		= array('pi'=> $product_id, 'poi' => $product_option_id, 'povi' => $product_option_value_id);
						$user_selected_option_values[]  = json_encode($array_selected_options);
					}
				}

				if ($psa_manual_rule) {
					$product_not_in_stock = $psa_manual_notify ? true : false;
				}				
					
				if ($product_not_in_stock === true){
				    $customer_selected_outstock_option_string   = implode(', ', $customer_selected_outstock_option);
					$customer_selected_all_options_string		= implode(', ', $customer_selected_all_options);		
					$user_selected_option_values_string 		= implode('|', $user_selected_option_values);
					
					$json['hb_notify_option']['selectedoption']  = html_entity_decode(str_replace('{selected_option}',$customer_selected_outstock_option_string,$this->config->get('psa_t_info_opt'.$language_id)));
					$json['hb_notify_option']['pid'] 			= $product_id;
					$json['hb_notify_option']['val'] 			= '<input type="hidden" id="option_values_inlineform" value="'.htmlentities($user_selected_option_values_string, ENT_QUOTES).'"><input type="hidden" id="selected_option_inlineform" value="'.htmlentities($customer_selected_outstock_option_string, ENT_QUOTES).'"><input type="hidden" id="all_selected_option_inlineform" value="'.htmlentities($customer_selected_all_options_string, ENT_QUOTES).'">';
				}
			} //option check ends here
		}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));	
	}

	public function emaildemandedproducts(){
		$this->load->model('tool/image');
		$this->load->model('catalog/product');

		$givenkey = (isset($this->request->get['authkey']))? $this->request->get['authkey'] : '';

		if ($this->model_extension_huntbee_psa_module_psa->authenticate_key($givenkey) === false)	{
			$this->model_extension_huntbee_psa_module_psa->addlog('Invalid Auth Key!');
			$this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . ' 403 Forbidden');
			die('Invalid Auth Key!');
		}
		
		$results = $this->model_extension_huntbee_psa_module_psa->getDemandedList();

		$data['demands'] = array();
		foreach ($results as $result) {
			$product_info = $this->model_catalog_product->getProduct($result['product_id']);

			if (is_file(DIR_IMAGE . $result['image'])) {
				$image = $this->model_tool_image->resize($result['image'], 40, 40);
			} else {
				$image = $this->model_tool_image->resize('no_image.png', 40, 40);
			}

			if ((float)$product_info['special']) {
				$special = $this->currency->format($product_info['special'], $this->config->get('config_currency'));
			} else {
				$special = false;
			}

			$data['demands'][] = array(
				'product_id' 			=> $result['product_id'],
				'image'      			=> str_replace(' ','%20',$image),
				'name' 					=> $result['name'],	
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
				'status'				=> ($result['status'] == 1) ? 'Enabled': 'Disabled',
				'view'					=> $this->url->link('product/product', 'product_id=' . $result['product_id'])
			);
		}
		
		$email_subject = 'Demanded Out-of-Stock Products in your store';

		$email_body = $this->load->view('extension/huntbee_psa/module/notify_demands', $data);
		
		$alert = array(
			'to'			=> $this->config->get('psa_admin_to'),
			'from'			=> $this->config->get('config_email'),
			'store_name'	=> $this->config->get('config_name'),
			'subject'		=> $email_subject,
			'content'		=> $email_body
		);

		$this->model_extension_huntbee_psa_module_psa->sendemail($alert);
		$this->model_extension_huntbee_psa_module_psa->addlog('Demanded product email sent to Administrator');
		echo 'Demanded product email sent to Administrator';
	}

	//EVENTS
	//catalog/view/common/footer/after
	public function event_post_view_footer(string &$route, array &$data, string &$output): void {
		if (!$this->config->get('module_psa_status')) {
			return;
		}

		$twig_ref_line = '</body>';

		$module = $this->load->controller('extension/huntbee_psa/module/psa.notify_popup');

		if ($module) {
			$output = str_replace($twig_ref_line, $module . $twig_ref_line, $output);
		}
	}

}
?>