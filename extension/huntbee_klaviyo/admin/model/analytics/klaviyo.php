<?php
namespace Opencart\Admin\Model\Extension\HuntbeeKlaviyo\Analytics;
class Klaviyo extends \Opencart\System\Engine\Model {
	public function install(): void {
		//events
		$this->load->model('setting/event');

		$this->delete_all_events();

		$event_data = [];

		$event_data[] = array(
			'code' 			=> 'klaviyo_profile_add',
			'description'	=> 'Adds new customer profile in Klaviyo',
			'trigger'		=> 'catalog/model/account/customer/addCustomer/after',
			'action'		=> 'extension/huntbee_klaviyo/analytics/klaviyo.event_add_profile',
			'status' 		=> TRUE,
			'sort_order'	=>	'1'
		);

		$event_data[] = array(
			'code' 			=> 'klaviyo_profile_edit',
			'description'	=> 'Updates customer profile in Klaviyo',
			'trigger'		=> 'catalog/model/account/customer/editCustomer/before',
			'action'		=> 'extension/huntbee_klaviyo/analytics/klaviyo.event_edit_profile',
			'status' 		=> TRUE,
			'sort_order'	=>	'1'
		);

		$event_data[] = array(
			'code' 			=> 'klaviyo_newsletter_update',
			'description'	=> 'Updates customer subscription status',
			'trigger'		=> 'catalog/model/account/customer/editNewsletter/after',
			'action'		=> 'extension/huntbee_klaviyo/analytics/klaviyo.event_subscribe',
			'status' 		=> TRUE,
			'sort_order'	=>	'1'
		);

		$event_data[] = array(
			'code' 			=> 'klaviyo_order_update',
			'description'	=> 'Updates order status in klaviyo',
			'trigger'		=> 'catalog/model/checkout/order/addOrderHistory/after',
			'action'		=> 'extension/huntbee_klaviyo/analytics/klaviyo.event_order',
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
		
		$source_vqmod_file = DIR_EXTENSION . 'huntbee_klaviyo/system/library/vqmod/klaviyo-oc4.vqmod.xml';

		if (file_exists($source_vqmod_file)){
			$destination_vqmod_file = DIR_OPENCART . 'vqmod/xml/klaviyo-oc4.vqmod.xml';
			copy($source_vqmod_file, $destination_vqmod_file);
		}

	}
	
	public function uninstall(): void{		
		$this->db->query("DELETE FROM `".DB_PREFIX."setting` WHERE `key` = 'analytics_klaviyo_status'");

		$this->delete_all_events();

		//disable vqmod
		$destination_vqmod_file = DIR_OPENCART . 'vqmod/xml/klaviyo-oc4.vqmod.xml';

		if (file_exists($destination_vqmod_file)){
			$date_now =  date('d-m-Y-h-i-s');
			$rename_vqmod_file = DIR_OPENCART . 'vqmod/xml/klaviyo-oc4-'.$date_now.'.vqmod.xml-';
			rename($destination_vqmod_file, $rename_vqmod_file);
		}
	}

	public function delete_all_events(): void{
		//delete events
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('klaviyo_profile_add');
		$this->model_setting_event->deleteEventByCode('klaviyo_profile_edit');
		$this->model_setting_event->deleteEventByCode('klaviyo_newsletter_update');
		$this->model_setting_event->deleteEventByCode('klaviyo_order_update');
	}

	public function update(){

	}

	public function isExtensionInstalled($code){
		$query = $this->db->query("SELECT count(*) as total FROM `".DB_PREFIX."extension` WHERE `code` = '".$this->db->escape($code)."'");	
		if ($query->row['total'] > 0){
			return true;
		}else{
			return false;
		}
	}

	public function getCategories($store_id): array {
		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category c LEFT JOIN " . DB_PREFIX . "category_description cd ON (c.category_id = cd.category_id) LEFT JOIN " . DB_PREFIX . "category_to_store c2s ON (c2s.category_id = c.category_id) WHERE cd.language_id = '" . (int)$this->config->get('config_language_id') ."' AND status = 1 AND c2s.store_id = '".(int)$store_id."'");
		return $query->rows;
	}

	public function category_product_count($category_id): int {
		$query = $this->db->query("SELECT count(*) as total FROM  " . DB_PREFIX . "product_to_category p2c JOIN " . DB_PREFIX . "product p ON p2c.product_id = p.product_id AND p2c.category_id = '".(int)$category_id."' AND p.status = 1");
		return $query->row['total'];
	}

	public function export_customer(): array{
		$sql = "SELECT email, firstname, lastname, telephone FROM ".DB_PREFIX."customer WHERE status = 1 ORDER BY date_added DESC";

		$query = $this->db->query($sql);
		return $query->rows;
	}

	public function export_subscriber(): array{
		$sql = "SELECT email FROM ".DB_PREFIX."customer WHERE status = 1 AND newsletter = 1 ORDER BY date_added DESC";

		$query = $this->db->query($sql);
		return $query->rows;
	}

	public function export_unsubscriber(): array{
		$sql = "SELECT email FROM ".DB_PREFIX."customer WHERE status = 1 AND newsletter = 0 ORDER BY date_added DESC";

		$query = $this->db->query($sql);
		return $query->rows;
	}

  	public function isEventEnabled($code): bool{
		$query = $this->db->query("SELECT count(*) as total FROM `" . DB_PREFIX . "event` WHERE `code` = '".$this->db->escape($code)."' AND `status` = 1");
		if ($query->row['total'] > 0){
			return true;
		}else{
			return false;
		}
	}

	public function enableEvent($code){
		$this->db->query("UPDATE `" . DB_PREFIX . "event` SET `status` = 1 WHERE `code` = '".$this->db->escape($code)."'");
	}

	public function disableEvent($code){
		$this->db->query("UPDATE `" . DB_PREFIX . "event` SET `status` = 0 WHERE `code` = '".$this->db->escape($code)."'");
	}

}
