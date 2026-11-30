<?php
namespace Opencart\Admin\Model\Extension\HuntbeePsa\Module;
class Psa extends \Opencart\System\Engine\Model {
	public function install(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `".DB_PREFIX."hb_build_template` (
			`id` int(11) NOT NULL AUTO_INCREMENT,
			`template_label` varchar(250) NOT NULL,
			`store_id` int(11) NOT NULL DEFAULT '0',
			`loaded_template_id` int(11) NOT NULL,			
			`email_type_id` int(11) NOT NULL,
			`editor` VARCHAR(100) NOT NULL,
			`draft_head` text NOT NULL,
			`draft_body` mediumtext NOT NULL,
			`options` text NOT NULL,
			`email_options` text NOT NULL,
			`cross_selling_options` text NOT NULL,
			`date_added` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
			`date_modified` datetime DEFAULT NULL,
			PRIMARY KEY (`id`)
		  ) DEFAULT CHARSET=utf8");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "out_of_stock_notify` (
			`oosn_id` int(11) NOT NULL AUTO_INCREMENT,
			`product_id` int(11) NOT NULL,
			`selected_option_value` TEXT NULL,
			`selected_option` TEXT NULL,
			`all_selected_option` TEXT NULL,
			`email` varchar(96) NOT NULL,
			`fname` varchar(20) NULL,
			`phone` varchar(20) NULL,
			`qty` INT NOT NULL DEFAULT 1,
			`language_id` INT DEFAULT 1,
			`store_id` INT NOT NULL DEFAULT 0,
			`store_url` VARCHAR(150) NULL,
			`comment` TEXT NULL,
			`ip` VARCHAR(40) NULL,
			`enquiry_date` datetime NOT NULL,
			`notified_date` datetime DEFAULT NULL,
			PRIMARY KEY (`oosn_id`)
		  )DEFAULT CHARSET=utf8");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "out_of_stock_product` (
			`oosp_id` int(11) NOT NULL AUTO_INCREMENT,
			`product_id` int(11) NOT NULL,
			PRIMARY KEY (`oosp_id`)
		  )DEFAULT CHARSET=utf8");

		$table_hb_email_types = $this->db->query("SHOW TABLES LIKE '" . DB_PREFIX . "hb_email_types'");
		if ($table_hb_email_types->num_rows){
			$this->db->query("DELETE FROM `" . DB_PREFIX . "hb_email_types` WHERE email_type_id = 9");
			$this->db->query("INSERT INTO `" . DB_PREFIX . "hb_email_types` (`email_type_id`, `label`, `mandatory`) VALUES ('9', 'Product Stock Alert', '1')");
			
			$this->load->model('localisation/language');
			$languages = $this->model_localisation_language->getLanguages();
			
			foreach ($languages as $language){
				$this->db->query("INSERT INTO `" . DB_PREFIX . "hb_email_types_description` (`email_type_id`,`description`,`language_id`) VALUES ('9', 'Product Stock Alert Emails', '".(int)$language['language_id']."')");
			}
		}

		//$this->db->query("DELETE FROM `" . DB_PREFIX . "hb_build_template` WHERE email_type_id = 9");
		$this->install_sql();
		
		$this->db->query("INSERT INTO `".DB_PREFIX."setting` (`code`, `key`, `value`, `serialized`) VALUES ('module_psa','module_psa_status', '1','0')");

		//events
		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode('hb_psa_add_module');
		$this->model_setting_event->deleteEventByCode('hb_psa_menu');

		$event_data = [];

		$event_data[] = array(
			'code' 			=> 'hb_psa_menu',
			'description'	=> 'Adds menu link to the admin left column',
			'trigger'		=> 'admin/view/common/column_left/before',
			'action'		=> 'extension/huntbee_psa/module/psa.admin_link',
			'status' 		=> TRUE,
			'sort_order'	=>	'1'
		);

		$event_data[] = array(
			'code' 			=> 'hb_psa_add_module',
			'description'	=> 'Adds the form module to the common footer template',
			'trigger'		=> 'catalog/view/common/footer/after',
			'action'		=> 'extension/huntbee_psa/module/psa.event_post_view_footer',
			'status' 		=> TRUE,
			'sort_order'	=>	'1'
		);

		foreach ($event_data as $data){
			$this->model_setting_event->addEvent($data);
		}

		//copy vqmod file
		if (!file_exists(DIR_OPENCART . 'vqmod/xml')) {
			mkdir(DIR_LOGS . 'vqmod/xml', 0777, true);
		}
		
		$source_vqmod_file = DIR_EXTENSION . 'huntbee_seo_url/system/library/vqmod/hb-psa-core-oc4.vqmod.xml';

		if (file_exists($source_vqmod_file)){
			$destination_vqmod_file = DIR_OPENCART . 'vqmod/xml/hb-psa-core-oc4.vqmod.xml';
			copy($source_vqmod_file, $destination_vqmod_file);
		}

	}
	
	public function uninstall(): void{
		//$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "hb_build_template`"); 
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "out_of_stock_notify`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "out_of_stock_product`");
		
		$this->db->query("DELETE FROM `".DB_PREFIX."setting` WHERE `key` = 'module_psa_status'");

		$this->db->query("DELETE FROM `" . DB_PREFIX . "hb_email_types` WHERE email_type_id = 9");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "hb_build_template` WHERE email_type_id = 9");

		//delete events
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('hb_psa_menu');
		$this->model_setting_event->deleteEventByCode('hb_psa_add_module');

		//disable vqmod
		$destination_vqmod_file = DIR_OPENCART . 'vqmod/xml/hb-psa-core-oc4.vqmod.xml';

		if (file_exists($destination_vqmod_file)){
			$date_now =  date('d-m-Y-h-i-s');
			$rename_vqmod_file = DIR_OPENCART . 'vqmod/xml/hb-psa-core-oc4-'.$date_now.'.vqmod.xml-';
			rename($destination_vqmod_file, $rename_vqmod_file);
		}
	}

	public function update(){

	}

	public function install_sql() : void {
		$file = DIR_EXTENSION . 'huntbee_psa/admin/view/template/module/hb_psa.sql';

		if (file_exists($file)) {
			$lines = file($file);
	
			if ($lines) {
				$sql = '';
	
				foreach($lines as $line) {
					if ($line && (substr($line, 0, 2) != '--') && (substr($line, 0, 1) != '#')) {
						$sql .= $line;
	
						if (preg_match('/;\s*$/', $line)) {
							$sql = str_replace("DROP TABLE IF EXISTS `oc_", "DROP TABLE IF EXISTS `" . DB_PREFIX, $sql);
							$sql = str_replace("CREATE TABLE `oc_", "CREATE TABLE `" . DB_PREFIX, $sql);
							$sql = str_replace("INSERT INTO `oc_", "INSERT INTO `" . DB_PREFIX, $sql);
							$sql = str_replace("{config_email}", $this->config->get('config_email'), $sql);
							$sql = str_replace("{config_name}", $this->config->get('config_name'), $sql);
							$sql = str_replace("{logo}", HTTP_CATALOG.'image/'.$this->config->get('config_logo'), $sql);
	
							$this->db->query($sql);
	
							$sql = '';
						}
					}
				}
			}
		}
	}

	public function isExtensionInstalled($code){
		$query = $this->db->query("SELECT count(*) as total FROM `".DB_PREFIX."extension` WHERE `code` = '".$this->db->escape($code)."'");	
		if ($query->row['total'] > 0){
			return true;
		}else{
			return false;
		}
	}

	public function table_columns(){
		$columns = array('oosn_id','image','model','sku','upc','manufacturer','category','stock_status','oos_options','selected_options','selected_qty','comment','language','store','price','option_quantity','status','customer_name','customer_phone','customer_since','customer_purchases','customer_ip','conversion');
		return $columns;
	}

	public function simple_layout_templates($template_folder_path){
		$files = array_diff(scandir($template_folder_path), array('.', '..'));
		$data['templates'] = array();
		foreach ($files as $file) {
			$file = str_replace('.txt','',$file);
			$data['templates'][] = array(
				'label' => str_replace('_',' ',$file),
				'value'	=> $file
			);
		}
		return $data['templates'];
	}

	public function addTemplateInstance($template_label, $store_id) {
		$email_options = array(
			'sender_name' 	=> $this->config->get('config_name'),
			'sender_email' 	=> $this->config->get('config_email'),
			'email_bcc' 	=> '',
			'email_replyto' => '',
			'email_subject' => 'Enter Subject Line!!!',
			'email_type_id' => '9',
		);
		$this->db->query("INSERT INTO " . DB_PREFIX . "hb_build_template (`template_label`,`store_id`,`loaded_template_id`, `email_type_id`,`editor`, `email_options`) VALUES ('" . $this->db->escape($template_label). "','".(int)$store_id."','9999', '9', 'ckeditor', '".$this->db->escape(json_encode($email_options))."')");
		return $this->db->getLastId();
	}

	public function getEmailTemplates($store_id){
		$results = $this->db->query("SELECT * FROM `".DB_PREFIX."hb_build_template` WHERE `store_id` = '".(int)$store_id."' AND email_type_id = 9 ORDER BY date_modified DESC");
		return $results->rows;
	}


	public function getTemplates($data){
		$sql = "SELECT * FROM `".DB_PREFIX."hb_build_template` WHERE store_id = '".(int)$data['store_id']."' AND email_type_id = 9";
		if (!empty($data['search'])) {
			$sql .= " AND `template_label` LIKE '%".$this->db->escape($data['search'])."%'";
		}
		$sql .= " ORDER BY date_added DESC";
		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}			

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}	

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}	

		$query = $this->db->query($sql);
		return $query->rows;
	}
	
	public function getTotalTemplates($data){
		$sql = "SELECT count(*) as total FROM `".DB_PREFIX."hb_build_template` WHERE store_id = '".(int)$data['store_id']."' AND email_type_id = 9";
		if (!empty($data['search'])) {
			$sql .= " AND `template_label` LIKE '%".$this->db->escape($data['search'])."%'";
		}
		$sql .= " ORDER BY date_added DESC";
		$results = $this->db->query($sql);
		return $results->row['total'];
	}
	
	public function getTemplate($id){
		$results = $this->db->query("SELECT * FROM `".DB_PREFIX."hb_build_template` WHERE id = '".(int)$id."' LIMIT 1");
		return $results->row;
	}

	public function getReports($data){
		$sql = "SELECT *, oosn.product_id as product_id, oosn.language_id as customer_language, (SELECT name FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = p.manufacturer_id) as manufacturer, (SELECT ss.name FROM " . DB_PREFIX . "stock_status ss WHERE ss.stock_status_id = p.stock_status_id AND ss.language_id = '" . (int)$this->config->get('config_language_id') . "') AS stock_status FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN `" . DB_PREFIX . "product` p ON (oosn.product_id = p.product_id) LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (oosn.product_id = pd.product_id) LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (oosn.product_id = p2c.product_id) WHERE oosn.store_id = '".(int)$data['store_id']."' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%' OR oosn.email LIKE '%".$this->db->escape($data['search'])."%' OR oosn.fname LIKE '%".$this->db->escape($data['search'])."%' OR oosn.phone = '".$this->db->escape($data['search'])."')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_notified']) && $data['search_notified'] != '') {
			if ($data['search_notified'] == 0){
				$sql .= " AND (oosn.notified_date IS NULL)";
			}else{
				$sql .= " AND (oosn.notified_date IS NOT NULL)";
			}			
		}

		$sql .= " GROUP BY oosn.oosn_id";
		$sql .= " ORDER BY oosn.enquiry_date DESC";
		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}			

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}	

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}	

		$query = $this->db->query($sql);
		return $query->rows;
	}

	public function getTotalReports($data){
		$sql = "SELECT COUNT(DISTINCT oosn.oosn_id) AS total  FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN `" . DB_PREFIX . "product` p ON (oosn.product_id = p.product_id) LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (oosn.product_id = pd.product_id) LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (oosn.product_id = p2c.product_id) WHERE oosn.store_id = '".(int)$data['store_id']."' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";
		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%' OR oosn.email LIKE '%".$this->db->escape($data['search'])."%' OR oosn.fname LIKE '%".$this->db->escape($data['search'])."%' OR oosn.phone = '".$this->db->escape($data['search'])."')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_notified']) && $data['search_notified'] != '') {
			if ($data['search_notified'] == 0){
				$sql .= " AND (oosn.notified_date IS NULL)";
			}else{
				$sql .= " AND (oosn.notified_date IS NOT NULL)";
			}			
		}

		$results = $this->db->query($sql);
		return $results->row['total'];
	}

	public function export_reports($data){
		$sql = "SELECT oosn.oosn_id, oosn.product_id, pd.name as product_name, p.model, p.sku, p.upc, (SELECT name FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = p.manufacturer_id) as manufacturer, p.quantity as available_total_qty, oosn.email, oosn.fname as customer_name, oosn.phone, oosn.qty as required_qty, oosn.all_selected_option as options_selected, oosn.selected_option as option_out_of_stock, oosn.language_id as customer_language_id, oosn.store_id, oosn.comment, oosn.ip, oosn.enquiry_date, oosn.notified_date FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN `" . DB_PREFIX . "product` p ON (oosn.product_id = p.product_id) LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (oosn.product_id = pd.product_id) LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (oosn.product_id = p2c.product_id) WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%' OR oosn.email LIKE '%".$this->db->escape($data['search'])."%' OR oosn.fname LIKE '%".$this->db->escape($data['search'])."%' OR oosn.phone = '".$this->db->escape($data['search'])."')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_notified']) && $data['search_notified'] != '') {
			if ($data['search_notified'] == 0){
				$sql .= " AND (oosn.notified_date IS NULL)";
			}else{
				$sql .= " AND (oosn.notified_date IS NOT NULL)";
			}			
		}

		$sql .= " ORDER BY date_added DESC";	

		$query = $this->db->query($sql);
		return $query->rows;
	}

	public function deleteRecords($type) {
        if ($type == 'all'){
		    $this->db->query("TRUNCATE " . DB_PREFIX . "out_of_stock_notify");
        }elseif ($type == 'notified'){
            $this->db->query("DELETE FROM " . DB_PREFIX . "out_of_stock_notify WHERE notified_date IS NOT NULL");
        }elseif ($type == 'pending'){
            $this->db->query("DELETE FROM " . DB_PREFIX . "out_of_stock_notify WHERE notified_date IS NULL");
        }
	}

	public function fixNotifiedDates(){
		$this->db->query("UPDATE `" . DB_PREFIX . "out_of_stock_notify` SET `notified_date` = NULL WHERE `notified_date` LIKE '%0000-00-00%';");
	}

	public function getDemands($data){
		$sql = "SELECT *,  sum(oosn.qty) as total_qty, count(oosn.enquiry_date) as total_alerts, count(oosn.notified_date) as total_notified, (SELECT name FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = p.manufacturer_id) as manufacturer, (SELECT ss.name FROM " . DB_PREFIX . "stock_status ss WHERE ss.stock_status_id = p.stock_status_id AND ss.language_id = '" . (int)$this->config->get('config_language_id') . "') AS stock_status FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN `" . DB_PREFIX . "product` p ON (oosn.product_id = p.product_id) LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (oosn.product_id = pd.product_id)";

		if (!empty($data['search_category_id'])) {
			$sql .= " LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (oosn.product_id = p2c.product_id)";
		}

		$sql .= " WHERE oosn.store_id = '".(int)$data['store_id']."' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%' OR oosn.email LIKE '%".$this->db->escape($data['search'])."%' OR oosn.fname LIKE '%".$this->db->escape($data['search'])."%' OR oosn.phone = '".$this->db->escape($data['search'])."')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_notified']) && $data['search_notified'] != '') {
			if ($data['search_notified'] == 0){
				$sql .= " AND (oosn.notified_date IS NULL)";
			}else{
				$sql .= " AND (oosn.notified_date IS NOT NULL)";
			}			
		}

		$sql .= " GROUP BY oosn.product_id, oosn.selected_option";
		$sql .= " ORDER BY total_qty DESC";
		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}			

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}	

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}	

		$query = $this->db->query($sql);
		return $query->rows;
	}

	public function getTotalDemands($data){
		$sql = "SELECT * FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN `" . DB_PREFIX . "product` p ON (oosn.product_id = p.product_id) LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (oosn.product_id = pd.product_id)";
		
		if (!empty($data['search_category_id'])) {
			$sql .= " LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (oosn.product_id = p2c.product_id)";
		}

		$sql .= " WHERE oosn.store_id = '".(int)$data['store_id']."' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";
		
		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%' OR oosn.email LIKE '%".$this->db->escape($data['search'])."%' OR oosn.fname LIKE '%".$this->db->escape($data['search'])."%' OR oosn.phone = '".$this->db->escape($data['search'])."')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_notified']) && $data['search_notified'] != '') {
			if ($data['search_notified'] == 0){
				$sql .= " AND (oosn.notified_date IS NULL)";
			}else{
				$sql .= " AND (oosn.notified_date IS NOT NULL)";
			}			
		}

		$sql .= " GROUP BY oosn.product_id, oosn.selected_option";
		$results = $this->db->query($sql);
		return $results->num_rows;
	}

	public function export_demands($data){
		$sql = "SELECT oosn.product_id, pd.name as product_name, p.model, p.sku, p.upc, oosn.selected_option as option_out_of_stock, (SELECT name FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = p.manufacturer_id) as manufacturer, p.quantity as available_qty_main, sum(oosn.qty) as required_qty, count(oosn.enquiry_date) as total_alerts, count(oosn.notified_date) as total_notified FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN `" . DB_PREFIX . "product` p ON (oosn.product_id = p.product_id) LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (oosn.product_id = pd.product_id) LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (oosn.product_id = p2c.product_id) WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%' OR oosn.email LIKE '%".$this->db->escape($data['search'])."%' OR oosn.fname LIKE '%".$this->db->escape($data['search'])."%' OR oosn.phone = '".$this->db->escape($data['search'])."')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_notified']) && $data['search_notified'] != '') {
			if ($data['search_notified'] == 0){
				$sql .= " AND (oosn.notified_date IS NULL)";
			}else{
				$sql .= " AND (oosn.notified_date IS NOT NULL)";
			}			
		}

		$sql .= " GROUP BY oosn.product_id, oosn.selected_option";
		$sql .= " ORDER BY required_qty DESC";

		$query = $this->db->query($sql);
		return $query->rows;
	}

	public function getProducts($data){
		$sql = "SELECT *, oosp.product_id as notify, p.product_id as product_id, p.price as price, p.quantity as quantity, (SELECT name FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = p.manufacturer_id) as manufacturer FROM ".DB_PREFIX."product p LEFT JOIN ".DB_PREFIX."product_description pd ON (p.product_id = pd.product_id) LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (p.product_id = p2c.product_id) LEFT JOIN ".DB_PREFIX."product_option_value pov ON (p.product_id = pov.product_id) LEFT JOIN ".DB_PREFIX."out_of_stock_product oosp ON (p.product_id = oosp.product_id) LEFT JOIN ".DB_PREFIX."product_to_store p2s ON (p.product_id = p2s.product_id) WHERE p2s.store_id = '".(int)$data['store_id']."' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

		if (!$this->config->get('psa_manual_rule')){
			$sql .= " AND (p.quantity < '".(int)$this->config->get('psa_product_qty')."' OR pov.quantity < '".(int)$this->config->get('psa_product_qty')."')";
			if ($this->config->get('psa_stock_status') && !empty($this->config->get('psa_stock_status'))){
				$sql .= "AND (p.stock_status_id IN (" . implode(',', $this->config->get('psa_stock_status')) . "))";
			}
		}
		
		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_alert']) && $data['search_alert'] != '') {
			if ($data['search_alert'] == 0){
				$sql .= " AND (oosp.product_id IS NULL)";
			}else{
				$sql .= " AND (oosp.product_id IS NOT NULL)";
			}			
		}

		$sql .= " GROUP BY p.product_id";
		$sql .= " ORDER BY date_added DESC";
		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}			

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}	

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}	

		$query = $this->db->query($sql);
		return $query->rows;
	}
	
	public function getTotalProducts($data){
		$sql = "SELECT COUNT(DISTINCT p.product_id) AS total FROM ".DB_PREFIX."product p LEFT JOIN ".DB_PREFIX."product_description pd ON (p.product_id = pd.product_id) LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (p.product_id = p2c.product_id) LEFT JOIN ".DB_PREFIX."product_option_value pov ON (p.product_id = pov.product_id) LEFT JOIN ".DB_PREFIX."out_of_stock_product oosp ON (p.product_id = oosp.product_id) LEFT JOIN ".DB_PREFIX."product_to_store p2s ON (p.product_id = p2s.product_id) WHERE p2s.store_id = '".(int)$data['store_id']."' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";
		
		if (!$this->config->get('psa_manual_rule')){
			$sql .= " AND (p.quantity < '".(int)$this->config->get('psa_product_qty')."' OR pov.quantity < '".(int)$this->config->get('psa_product_qty')."')";
			if ($this->config->get('psa_stock_status') && !empty($this->config->get('psa_stock_status'))){
				$sql .= "AND (p.stock_status_id IN (" . implode(',', $this->config->get('psa_stock_status')) . "))";
			}
		}

		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_alert']) && $data['search_alert'] != '') {
			if ($data['search_alert'] == 0){
				$sql .= " AND (oosp.product_id IS NULL)";
			}else{
				$sql .= " AND (oosp.product_id IS NOT NULL)";
			}			
		}

		$results = $this->db->query($sql);
		return $results->row['total'];
	}

	public function getStoreName($store_id){
		$query = $this->db->query("SELECT name FROM `".DB_PREFIX."store` WHERE store_id = '".(int)$store_id."'");
		if ($query->row) {
			return $query->row['name'];
		}else{
			return $this->config->get('config_name');
		}
	}

	public function hasPurchased($alert_date, $email, $product_id){
		$query = $this->db->query("SELECT * FROM `".DB_PREFIX."order` o LEFT JOIN `".DB_PREFIX."order_product` op ON (o.order_id = op.order_id) WHERE o.order_status_id <> 0 AND o.email = '".$this->db->escape($email)."' AND o.date_added >= '".$this->db->escape($alert_date)."' AND op.product_id = '".(int)$product_id."' ORDER BY o.date_added DESC LIMIT 1");
		if ($query->row) {
			return true;
		}else{
			return false;
		}
	}

	public function getCustomerDays($email){
		$query = $this->db->query("SELECT datediff(now(), date_added) as days FROM  `".DB_PREFIX."customer` WHERE `email` = '".$this->db->escape($email)."'");
		if ($query->row) {
			$days = $query->row['days'];
			//$start_date = new DateTime();
			//$end_date = (new $start_date)->add(new DateInterval("P{$days}D"));
			//$dd = date_diff($start_date, $end_date);
			//return $dd->y." years ". $dd->m." months ". $dd->d." days";
			$start_date = new \DateTime(date("Y/m/d"));
			$end_date = new \DateTime(date("Y/m/d",strtotime("+$days days")));
			$dd = date_diff($start_date,$end_date);
			return "$dd->y year(s) $dd->m month(s) $dd->d day(s)";			
		}else{
			return $this->language->get('text_guest');
		}
	}

	public function getCustomerTotalPurchases($email){
		$query = $this->db->query("SELECT sum(total) as total FROM `".DB_PREFIX."order` WHERE `email` = '".$this->db->escape($email)."' AND order_status_id IN ('".implode("','",$this->config->get('config_complete_status'))."')");	
		$amount = (float)$query->row['total'];
		return $this->currency->format($amount, $this->config->get('config_currency'));
	}

	public function getCustomerTotalOrders($email){
		$query = $this->db->query("SELECT count(*) as total FROM `".DB_PREFIX."order` WHERE `email` = '".$this->db->escape($email)."' AND order_status_id IN ('".implode("','",$this->config->get('config_complete_status'))."')");
		$total = $query->row['total'];
		return $total;
	}

	public function export_products($data){
		$sql = "SELECT p.product_id, pd.name, p.model, p.sku, p.upc, (SELECT name FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = p.manufacturer_id) as manufacturer, p.price, p.quantity as overall_quantity, (SELECT name FROM ".DB_PREFIX."option_description WHERE option_id = pov.option_id AND language_id = '".(int)$this->config->get('config_language_id')."') as option_name, (SELECT name FROM ".DB_PREFIX."option_value_description WHERE option_value_id = pov.option_value_id AND language_id = '".(int)$this->config->get('config_language_id')."') as option_value_name, pov.quantity as option_quantity, p.status, p.date_added, p.date_modified FROM ".DB_PREFIX."product p LEFT JOIN ".DB_PREFIX."product_description pd ON (p.product_id = pd.product_id) LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (p.product_id = p2c.product_id) LEFT JOIN ".DB_PREFIX."product_option_value pov ON (p.product_id = pov.product_id)  LEFT JOIN ".DB_PREFIX."out_of_stock_product oosp ON (p.product_id = oosp.product_id) WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

		if (!$this->config->get('psa_manual_rule')){
			$sql .= " AND (p.quantity < '".(int)$this->config->get('psa_product_qty')."' OR pov.quantity < '".(int)$this->config->get('psa_product_qty')."')";
			if ($this->config->get('psa_stock_status') && !empty($this->config->get('psa_stock_status'))){
				$sql .= "AND (p.stock_status_id IN (" . implode(',', $this->config->get('psa_stock_status')) . "))";
			}
		}
		
		if (!empty($data['search'])) {
			$sql .= " AND (pd.name LIKE '%".$this->db->escape($data['search'])."%' OR p.product_id LIKE '%".$this->db->escape($data['search'])."%' OR p.model LIKE '%".$this->db->escape($data['search'])."%' OR p.sku LIKE '%".$this->db->escape($data['search'])."%' OR p.upc LIKE '%".$this->db->escape($data['search'])."%')";
		}

		if (!empty($data['search_manufacturer_id'])) {
			$sql .= " AND (p.manufacturer_id = '".(int)$data['search_manufacturer_id']."')";
		}

		if (!empty($data['search_category_id'])) {
			$sql .= " AND (p2c.category_id = '".(int)$data['search_category_id']."')";
		}

		if (isset($data['search_status']) && $data['search_status'] != '') {
			$sql .= " AND (p.status = '".(int)$data['search_status']."')";
		}

		if (isset($data['search_alert']) && $data['search_alert'] != '') {
			if ($data['search_alert'] == 0){
				$sql .= " AND (oosp.product_id IS NULL)";
			}else{
				$sql .= " AND (oosp.product_id IS NOT NULL)";
			}			
		}

		$sql .= " ORDER BY date_added DESC";	

		$query = $this->db->query($sql);
		return $query->rows;
	}

	public function getOptionQuantities($product_id){
		$query = $this->db->query("SELECT a.product_option_value_id, a.quantity, (SELECT name FROM ".DB_PREFIX."option_description WHERE option_id = a.option_id AND language_id = '".(int)$this->config->get('config_language_id')."') as option_name, (SELECT name FROM ".DB_PREFIX."option_value_description WHERE option_value_id = a.option_value_id AND language_id = '".(int)$this->config->get('config_language_id')."') as option_value_name FROM `".DB_PREFIX."product_option_value` a where a.product_id = '".(int)$product_id."'");
		if ($query->rows){
			return $query->rows;
		}else{
			return array();
		}
	}

	public function isOptionAvailable($product_id){
		$query = $this->db->query("SELECT count(*) as total FROM `".DB_PREFIX."product_option_value` WHERE product_id = '".(int)$product_id."'");
		if ($query->row['total'] > 0){
			return true;
		}else{
			return false;
		}
	}

	public function optionQuantitySum($product_id){
		$query = $this->db->query("SELECT SUM(quantity) as total FROM `".DB_PREFIX."product_option_value` WHERE product_id = '".(int)$product_id."'");
		return $query->row['total'];
	}

	public function updateOptionQuantity($product_id, $product_option_value_id, $value) {
		$this->db->query("UPDATE `".DB_PREFIX."product_option_value` SET quantity = '".(int)$value."' WHERE product_id = '".(int)$product_id."' AND product_option_value_id = '".(int)$product_option_value_id."'");
		$total_quantity = $this->optionQuantitySum($product_id);
		$this->db->query("UPDATE `".DB_PREFIX."product` SET quantity = '".(int)$total_quantity."', date_modified = now() WHERE product_id = '".(int)$product_id."'");
	
		$this->cache->delete('product');
	}

	public function updateQuantity($product_id, $value) {
		$this->db->query("UPDATE `".DB_PREFIX."product` SET quantity = '".(int)$value."', date_modified = now() WHERE product_id = '".(int)$product_id."'");
		$this->cache->delete('product');
	}

	public function getQuantity($product_id){
		$query = $this->db->query("SELECT quantity FROM `".DB_PREFIX."product` WHERE product_id = '".(int)$product_id."'");
		return $query->row['quantity'];
	}
	
	public function getOptionQuantity($product_option_value_id){
		$query = $this->db->query("SELECT quantity FROM `".DB_PREFIX."product_option_value` WHERE product_option_value_id = '".(int)$product_option_value_id."'");
		return $query->row['quantity'];
	}

	public function updateStatus($product_id, $value) {
		$this->db->query("UPDATE `".DB_PREFIX."product` SET status = '".(int)$value."', date_modified = now() WHERE product_id = '".(int)$product_id."'");
		$this->cache->delete('product');
	}

	public function updateStockStatus($product_id, $value) {
		$this->db->query("UPDATE `".DB_PREFIX."product` SET stock_status_id = '".(int)$value."', date_modified = now() WHERE product_id = '".(int)$product_id."'");
		$this->cache->delete('product');
	}

	public function getCategory($category_id) {
		$query = $this->db->query("SELECT DISTINCT *, (SELECT GROUP_CONCAT(cd1.name ORDER BY level SEPARATOR '&nbsp;&#47;&nbsp;') FROM " . DB_PREFIX . "category_path cp LEFT JOIN " . DB_PREFIX . "category_description cd1 ON (cp.path_id = cd1.category_id AND cp.category_id != cp.path_id) WHERE cp.category_id = c.category_id AND cd1.language_id = '" . (int)$this->config->get('config_language_id') . "' GROUP BY cp.category_id) AS path FROM " . DB_PREFIX . "category c LEFT JOIN " . DB_PREFIX . "category_description cd2 ON (c.category_id = cd2.category_id) WHERE c.category_id = '" . (int)$category_id . "' AND cd2.language_id = '" . (int)$this->config->get('config_language_id') . "'");

		return $query->row;
	}

	public function deleteSelected($id) {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "out_of_stock_notify` WHERE oosn_id = '" . (int)$id . "'");
	}
	
	public function resetSelected($id) {
		$this->db->query("UPDATE `" . DB_PREFIX . "out_of_stock_notify` SET notified_date = NULL WHERE oosn_id = '" . (int)$id . "'");
	}

	public function auto_delete_ghost_products(){
		$this->db->query("DELETE FROM `" . DB_PREFIX . "out_of_stock_notify` WHERE product_id NOT IN (SELECT product_id FROM `" . DB_PREFIX . "product`)");
		$this->fixNotifiedDates();
	}

	public function getTotalPendingAlertsByEmail($email){
		$query = $this->db->query("SELECT count(*) as total FROM `" . DB_PREFIX . "out_of_stock_notify` WHERE email = '".$this->db->escape($email)."' AND notified_date IS NULL");
		return $query->row['total'];
	}

	public function getTotalPendingAlertsByPhone($phone){
		$query = $this->db->query("SELECT count(*) as total FROM `" . DB_PREFIX . "out_of_stock_notify` WHERE phone = '".$this->db->escape($phone)."' AND notified_date IS NULL");
		return $query->row['total'];		
	}

	public function recordStartYear(){
		$query = $this->db->query("SELECT YEAR(min(enquiry_date)) as year FROM `" . DB_PREFIX . "out_of_stock_notify`");
		if ($query->row) {
			return $query->row['year'];
		}else{
			return false;
		}
	}

	public function getTotalAlert($store_id) {
        $query = $this->db->query("SELECT COUNT(*) AS total FROM " . DB_PREFIX . "out_of_stock_notify WHERE store_id = '".(int)$store_id."'");
        return $query->row['total'];
	}

	public function getTotalNotified($store_id) {
        $query = $this->db->query("SELECT COUNT(*) AS total FROM " . DB_PREFIX . "out_of_stock_notify WHERE store_id = '".(int)$store_id."' AND notified_date IS NOT NULL");
        return $query->row['total'];
	}

	public function getTotalPending() {
        $query = $this->db->query("SELECT COUNT(*) AS total FROM " . DB_PREFIX . "out_of_stock_notify WHERE notified_date IS NULL");
        return $query->row['total'];
	}

	public function getTotalAlertsByYear($year, $store_id = 0) {
		$alert_data = array();

		for ($i = 1; $i <= 12; $i++) {
			$alert_data[$i] = array(
				'month' => date('M', mktime(0, 0, 0, $i)),
				'total' => 0
			);
		}

		$query = $this->db->query("SELECT COUNT(*) AS total, enquiry_date FROM `" . DB_PREFIX . "out_of_stock_notify` WHERE store_id = '".(int)$store_id."' AND YEAR(enquiry_date) = '".(int)$year."' GROUP BY MONTH(enquiry_date)");

		foreach ($query->rows as $result) {
			$alert_data[date('n', strtotime($result['enquiry_date']))] = array(
				'month' => date('M', strtotime($result['enquiry_date'])),
				'total' => $result['total']
			);
		}

		return $alert_data;
	}

	public function trendingBrands($store_id){
		$query = $this->db->query("SELECT sum(qty) as total_qty, (SELECT name FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = p.manufacturer_id LIMIT 1) as manufacturer FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN `" . DB_PREFIX . "product` p ON (oosn.product_id = p.product_id) LEFT JOIN `" . DB_PREFIX . "product_to_store` p2s ON (oosn.product_id = p2s.product_id) WHERE p2s.store_id = '".(int)$store_id."' AND p.manufacturer_id != 0 AND oosn.notified_date IS NULL GROUP BY p.manufacturer_id ORDER BY total_qty DESC LIMIT 10");
		if ($query->rows){
			return $query->rows;
		}else{
			return false;
		}
	}

	public function trendingCategories($store_id){
		$query = $this->db->query("SELECT sum(qty) as total_qty, (SELECT name FROM " . DB_PREFIX . "category_description WHERE category_id = p2c.category_id AND language_id = '". (int)$this->config->get('config_language_id') ."' LIMIT 1) as category FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN ".DB_PREFIX."product_to_category p2c ON (oosn.product_id = p2c.product_id) LEFT JOIN `" . DB_PREFIX . "product_to_store` p2s ON (oosn.product_id = p2s.product_id) WHERE p2s.store_id = '".(int)$store_id."' AND oosn.notified_date IS NULL GROUP BY p2c.category_id ORDER BY total_qty DESC LIMIT 10");
		if ($query->rows){
			return $query->rows;
		}else{
			return false;
		}
	}

	public function trendingProducts($store_id){
		$query = $this->db->query("SELECT sum(qty) as total_qty, pd.name FROM `" . DB_PREFIX . "out_of_stock_notify` oosn LEFT JOIN ".DB_PREFIX."product_description pd ON (oosn.product_id = pd.product_id) LEFT JOIN `" . DB_PREFIX . "product_to_store` p2s ON (oosn.product_id = p2s.product_id) WHERE p2s.store_id = '".(int)$store_id."' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "' AND oosn.notified_date IS NULL GROUP BY oosn.product_id ORDER BY total_qty DESC LIMIT 10");
		if ($query->rows){
			return $query->rows;
		}else{
			return false;
		}
	}

}
