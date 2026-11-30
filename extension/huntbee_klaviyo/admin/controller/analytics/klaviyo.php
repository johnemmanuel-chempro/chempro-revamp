<?php
namespace Opencart\Admin\Controller\Extension\HuntbeeKlaviyo\Analytics;
class Klaviyo extends \Opencart\System\Engine\Controller {
	//protected $registry;
	private $error = array();

	private $extension_version 	= '3.0.0';
	private $developer_website 	= 'https://www.huntbee.com/';
	private $docs 				= 'https://www.huntbee.com/resources/docs/klaviyo-marketing-automation/';

	public function __construct($registry) {
        parent::__construct($registry);
		//$this->registry = $registry;
		$this->load->language('extension/huntbee_klaviyo/analytics/klaviyo');
		$this->load->model('extension/huntbee_klaviyo/analytics/klaviyo');
    }

	public function index(): void {
		if (isset($this->request->get['store_id'])){
			$data['store_id'] = (int)$this->request->get['store_id'];
		}else{
			$data['store_id'] = 0;
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$data['copyright'] = $this->language->get('heading_title').' - '. $this->extension_version . '&nbsp;&copy;&nbsp;<a href="'.$this->developer_website.'">'.$this->developer_website.'</a>';

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=analytics')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/huntbee_klaviyo/analytics/klaviyo', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/huntbee_klaviyo/analytics/klaviyo.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=analytics');
		
		$data['user_token'] = $this->session->data['user_token'];

		$this->load->model('setting/store');
		$data['stores'] = $this->model_setting_store->getStores();

		$this->load->model('setting/setting');
		$extn_info = $this->model_setting_setting->getSetting('analytics_klaviyo', $data['store_id']);

		$data['clear'] 				= $this->url->link('extension/huntbee_klaviyo/analytics/klaviyo.clear_logs', 'user_token=' . $this->session->data['user_token'], true);

		//$data['analytics_klaviyo_api_key'] 			= isset($extn_info['analytics_klaviyo_api_key'])?$extn_info['analytics_klaviyo_api_key']:'';
		$data['analytics_klaviyo_enable_tracking'] 	= isset($extn_info['analytics_klaviyo_enable_tracking'])?$extn_info['analytics_klaviyo_enable_tracking']:'';
		$data['analytics_klaviyo_public_api'] 		= isset($extn_info['analytics_klaviyo_public_api'])?$extn_info['analytics_klaviyo_public_api']:'';
		$data['analytics_klaviyo_private_api'] 		= isset($extn_info['analytics_klaviyo_private_api'])?$extn_info['analytics_klaviyo_private_api']:'';
		$data['analytics_klaviyo_newsletter_list_id'] = isset($extn_info['analytics_klaviyo_newsletter_list_id'])?$extn_info['analytics_klaviyo_newsletter_list_id']:'';
		$data['analytics_klaviyo_status'] 			= isset($extn_info['analytics_klaviyo_status'])?$extn_info['analytics_klaviyo_status']:'';

		//EVENTS
		$data['order_events'] = array('shipped', 'fulfilled', 'cancelled', 'refunded');

		foreach ($data['order_events'] as $event) {
			$data['analytics_klaviyo_order_status'][$event] 		= isset($extn_info['analytics_klaviyo_order_status_'.$event])?$extn_info['analytics_klaviyo_order_status_'.$event]:'5';
		}
		
		$this->load->model('localisation/order_status');
		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();
		
		$data['klaviyo_accepted_order_status'] = array('Complete', 'Shipped', 'Processed','Processing', 'Pending', 'Cancelled');
		
		foreach ($data['order_statuses'] as $order_status) {
			$order_status_id = $order_status['order_status_id'];
			$data['analytics_klaviyo_order_status'][$order_status_id] = $this->config->get('analytics_klaviyo_order_status_'.$order_status_id);			
		}

		$data['klaviyo_api_events'] = array('klaviyo_profile_add','klaviyo_profile_edit','klaviyo_newsletter_update','klaviyo_order_update');

		foreach ($data['klaviyo_api_events'] as $event) {
			$data['klaviyo_events'][]  = array(
				'text'		=> $this->language->get('text_event_'.$event),
				'code'		=> $event,
				'status'	=>  $this->model_extension_huntbee_klaviyo_analytics_klaviyo->isEventEnabled($event)
			);
		}

		$data['event_profile_edit'] 		= $this->model_extension_huntbee_klaviyo_analytics_klaviyo->isEventEnabled('klaviyo_profile_edit');
		$data['event_profile_add'] 			= $this->model_extension_huntbee_klaviyo_analytics_klaviyo->isEventEnabled('klaviyo_profile_add');
		$data['event_newsletter_update'] 	= $this->model_extension_huntbee_klaviyo_analytics_klaviyo->isEventEnabled('klaviyo_newsletter_update');
		$data['event_order_update'] 		= $this->model_extension_huntbee_klaviyo_analytics_klaviyo->isEventEnabled('klaviyo_order_update');

		//CATALOG FEED URL
		if ($data['store_id'] == 0){ 
			$data['store_url'] 	= HTTP_CATALOG;
		}else{
			$results = $this->model_setting_store->getStore($data['store_id']);
			$data['store_url'] = $results['url'];
		}
		
		$data['all_products_feed'] = $data['store_url'].'index.php?route=extension/huntbee_klaviyo/analytics/klaviyo.feed';
		
		$data['category_feed'] =  array();
		
		$categories = $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getCategories($data['store_id']);

		foreach ($categories as $category) {
			//check if the category has products
			$product_count = $this->model_extension_huntbee_klaviyo_analytics_klaviyo->category_product_count($category['category_id']);

			if ($product_count > 0) {
				$data['category_feed'][] = array(
					'category_id'	=> $category['category_id'],
					'name'			=> $category['name'],
					'feed'			=> $data['store_url'].'index.php?route=extension/huntbee_klaviyo/analytics/klaviyo.feed&category_id='.$category['category_id'],
					'product_count'	=> $product_count
				);
			}
		}

		$data['docs_link'] 		= $this->docs;

		$data['header'] 		= $this->load->controller('common/header');
		$data['column_left'] 	= $this->load->controller('common/column_left');
		$data['footer'] 		= $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/huntbee_klaviyo/analytics/klaviyo', $data));
	}

	public function logs(): void {
		if (!file_exists(DIR_LOGS . 'huntbee_klaviyo_logs')) {
			mkdir(DIR_LOGS . 'huntbee_klaviyo_logs', 0777, true);
		}

		$file = DIR_LOGS . 'huntbee_klaviyo_logs/klaviyo_logs.txt';
		if (file_exists($file)) {
			$data['log'] = file_get_contents($file, FILE_USE_INCLUDE_PATH, null);
		}else{
			$data['log'] = '';
		}

		$data['user_token'] = $this->session->data['user_token'];

		$this->response->setOutput($this->load->view('extension/huntbee_klaviyo/analytics/klaviyo_worklog', $data));
	}

	public function clear_logs() {
		if (!$this->validate()) {
			$this->session->data['error'] = $this->language->get('error_permission');
		} else {
			$file = DIR_LOGS . 'huntbee_klaviyo_logs/klaviyo_logs.txt';

			$handle = fopen($file, 'w+');

			fclose($handle);

			$this->session->data['success'] =  $this->language->get('text_success_logs');
		}

		$this->response->redirect($this->url->link('extension/huntbee_klaviyo/analytics/klaviyo', 'user_token=' . $this->session->data['user_token'], true));
	}

	public function export2csv_customer(){		
		$filename = 'huntbee_klaviyo_customer_'.date("Y-m-d-H-i-s").'.csv';

        $fp = fopen('php://output', 'w');
        
        header('Content-type: application/csv');
        header('Content-Disposition: attachment; filename='.$filename);

        fputs( $fp, "\xEF\xBB\xBF" );

        $rows = $this->model_extension_huntbee_klaviyo_analytics_klaviyo->export_customer();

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

	public function export2csv_subscriber(){		
		$filename = 'huntbee_klaviyo_subscriber_'.date("Y-m-d-H-i-s").'.csv';

        $fp = fopen('php://output', 'w');
        
        header('Content-type: application/csv');
        header('Content-Disposition: attachment; filename='.$filename);

        fputs( $fp, "\xEF\xBB\xBF" );

        $rows = $this->model_extension_huntbee_klaviyo_analytics_klaviyo->export_subscriber();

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

	public function export2csv_unsubscriber(){		
		$filename = 'huntbee_klaviyo_unsubscriber_'.date("Y-m-d-H-i-s").'.csv';

        $fp = fopen('php://output', 'w');
        
        header('Content-type: application/csv');
        header('Content-Disposition: attachment; filename='.$filename);

        fputs( $fp, "\xEF\xBB\xBF" );

        $rows = $this->model_extension_huntbee_klaviyo_analytics_klaviyo->export_unsubscriber();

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

	public function enable_event(){
		$code = $this->request->get['code'];
		$this->model_extension_huntbee_klaviyo_analytics_klaviyo->enableEvent($code);
		$json['success'] = $this->language->get('text_event_updated');

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function disable_event(){
		$code = $this->request->get['code'];
		$this->model_extension_huntbee_klaviyo_analytics_klaviyo->disableEvent($code);
		$json['success'] = $this->language->get('text_event_updated');
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function save(): void {
		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/huntbee_klaviyo/analytics/klaviyo')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		/*if (!$this->request->post['analytics_klaviyo_api_key']) {
			$json['error']['synckey'] = $this->language->get('error_synckey');
		}*/

		if (!$this->request->post['analytics_klaviyo_public_api']) {
			$json['error']['publicapi'] = $this->language->get('error_publicapi');
		}

		if (!$this->request->post['analytics_klaviyo_private_api']) {
			$json['error']['privatekey'] = $this->language->get('error_privateapi');
		}

		if (!$this->request->post['analytics_klaviyo_newsletter_list_id']) {
			$json['error']['listid'] = $this->language->get('error_listid');
		}

		if (!$json) {
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('analytics_klaviyo', $this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function validate($permission = 'modify') {
        if (!$this->user->hasPermission($permission, 'extension/huntbee_klaviyo/analytics/klaviyo')) {
            $this->error['warning'] = $this->language->get('error_permission');
            return false;
        }

        return true;
    }

	public function install(): void {	
		$this->model_extension_huntbee_klaviyo_analytics_klaviyo->install();
	}

    public function uninstall(): void {
		$this->model_extension_huntbee_klaviyo_analytics_klaviyo->uninstall();
    }
}
