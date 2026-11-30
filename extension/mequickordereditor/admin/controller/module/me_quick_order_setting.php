<?php
namespace Opencart\Admin\Controller\Extension\Mequickordereditor\Module;
class Mequickordersetting extends \Opencart\System\Engine\Controller {

	private $error = array();

	public function uninstall(): void {
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('mequickordereditor');
	}

	public function install(): void {
		$this->uninstall();

		$this->load->model('user/user_group');

        $this->model_user_user_group->addPermission($this->user->getGroupId(), 'access', 'extension/mequickordereditor/tool/me_quick_order');
        $this->model_user_user_group->addPermission($this->user->getGroupId(), 'modify', 'extension/mequickordereditor/tool/me_quick_order');

		
		$this->load->model('setting/event');
		$checkevent = $this->model_setting_event->getEventByCode('mequickordereditor');

		if (VERSION >= '4.0.2.1') {
			$seperator = '.';
		} else {
			$seperator = '|';
		}

		if(!$checkevent){
			if(VERSION > '4.0.0.0'){
				$this->model_setting_event->addEvent(array('code' => 'mequickordereditor','description' => '','trigger' => 'admin/view/sale/order/after','action' => 'extension/mequickordereditor/module/me_quick_order_setting'.$seperator.'view_order_after','status' => 1,'sort_order' => 1));
				$this->model_setting_event->addEvent(array('code' => 'mequickordereditor','description' => '','trigger' => 'admin/view/sale/order_list/after','action' => 'extension/mequickordereditor/module/me_quick_order_setting'.$seperator.'view_order_list_after','status' => 1,'sort_order' => 1));
			}else{
				$this->model_setting_event->addEvent('mequickordereditor','', 'admin/view/sale/order/after', 'extension/mequickordereditor/module/me_quick_order_setting|view_order_after','1','1');
				$this->model_setting_event->addEvent('mequickordereditor','', 'admin/view/sale/order_list/after', 'extension/mequickordereditor/module/me_quick_order_setting|view_order_list_after','1','1');
			}
		}
	}

	public function index() {
		$this->load->language('extension/mequickordereditor/module/me_quick_order_setting');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');
		$this->load->model('setting/event');
		if (VERSION >= '4.0.2.1') {
			$data['seperator'] = '.';
		} else {
			$data['seperator'] = '|';
		}
		$this->load->model('extension/mequickordereditor/me_quick_order');
		$this->model_extension_mequickordereditor_me_quick_order->Createtable();

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->model_setting_setting->editSetting('module_me_quick_order_setting', $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
		}

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}
		
		if (isset($this->error['name'])) {
			$data['error_name'] = $this->error['name'];
		} else {
			$data['error_name'] = array();
		}
		
		if (isset($this->error['payment_name'])) {
			$data['error_payment_name'] = $this->error['payment_name'];
		} else {
			$data['error_payment_name'] = array();
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/mequickordereditor/module/me_quick_order_setting', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/mequickordereditor/module/me_quick_order_setting', 'user_token=' . $this->session->data['user_token'], true);

		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);
		
		$data['user_token'] = $this->session->data['user_token'];

		if (isset($this->request->post['module_me_quick_order_setting_status'])) {
			$data['module_me_quick_order_setting_status'] = $this->request->post['module_me_quick_order_setting_status'];
		} else {
			$data['module_me_quick_order_setting_status'] = $this->config->get('module_me_quick_order_setting_status');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_cstatus'])) {
			$data['module_me_quick_order_setting_cstatus'] = $this->request->post['module_me_quick_order_setting_cstatus'];
		} else {
			$data['module_me_quick_order_setting_cstatus'] = $this->config->get('module_me_quick_order_setting_cstatus');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_vstatus'])) {
			$data['module_me_quick_order_setting_vstatus'] = $this->request->post['module_me_quick_order_setting_vstatus'];
		} else {
			$data['module_me_quick_order_setting_vstatus'] = $this->config->get('module_me_quick_order_setting_vstatus');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_rstatus'])) {
			$data['module_me_quick_order_setting_rstatus'] = $this->request->post['module_me_quick_order_setting_rstatus'];
		} else {
			$data['module_me_quick_order_setting_rstatus'] = $this->config->get('module_me_quick_order_setting_rstatus');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_crstatus'])) {
			$data['module_me_quick_order_setting_crstatus'] = $this->request->post['module_me_quick_order_setting_crstatus'];
		} else {
			$data['module_me_quick_order_setting_crstatus'] = $this->config->get('module_me_quick_order_setting_crstatus');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_astatus'])) {
			$data['module_me_quick_order_setting_astatus'] = $this->request->post['module_me_quick_order_setting_astatus'];
		} else {
			$data['module_me_quick_order_setting_astatus'] = $this->config->get('module_me_quick_order_setting_astatus');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_customfeedisstatus'])) {
			$data['module_me_quick_order_setting_customfeedisstatus'] = $this->request->post['module_me_quick_order_setting_customfeedisstatus'];
		} else {
			$data['module_me_quick_order_setting_customfeedisstatus'] = $this->config->get('module_me_quick_order_setting_customfeedisstatus');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_payment_same_shipping'])) {
			$data['module_me_quick_order_setting_payment_same_shipping'] = $this->request->post['module_me_quick_order_setting_payment_same_shipping'];
		} else {
			$data['module_me_quick_order_setting_payment_same_shipping'] = $this->config->get('module_me_quick_order_setting_payment_same_shipping');
		}

		if (isset($this->request->post['module_me_quick_order_setting_allow_outofstock'])) {
			$data['module_me_quick_order_setting_allow_outofstock'] = $this->request->post['module_me_quick_order_setting_allow_outofstock'];
		} else {
			$data['module_me_quick_order_setting_allow_outofstock'] = $this->config->get('module_me_quick_order_setting_allow_outofstock');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_country_id'])) {
			$data['module_me_quick_order_setting_country_id'] = $this->request->post['module_me_quick_order_setting_country_id'];
		} elseif($this->config->get('module_me_quick_order_setting_country_id')) {
			$data['module_me_quick_order_setting_country_id'] = $this->config->get('module_me_quick_order_setting_country_id');
		}else{
			$data['module_me_quick_order_setting_country_id'] = $this->config->get('config_country_id');
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_zone_id'])) {
			$data['module_me_quick_order_setting_zone_id'] = $this->request->post['module_me_quick_order_setting_zone_id'];
		} elseif($this->config->get('module_me_quick_order_setting_zone_id')) {
			$data['module_me_quick_order_setting_zone_id'] = $this->config->get('module_me_quick_order_setting_zone_id');
		}else{
			$data['module_me_quick_order_setting_zone_id'] = $this->config->get('config_zone_id');
		}

		if (isset($this->request->post['module_me_quick_order_setting_payment_method'])) {
			$data['payment_methods'] = $this->request->post['module_me_quick_order_setting_payment_method'];
		} elseif($this->config->get('module_me_quick_order_setting_payment_method')) {
			$data['payment_methods'] = $this->config->get('module_me_quick_order_setting_payment_method');
		}else{
			$data['payment_methods'] = array();
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_shipping_method'])) {
			$data['shipping_methods'] = $this->request->post['module_me_quick_order_setting_shipping_method'];
		} elseif($this->config->get('module_me_quick_order_setting_shipping_method')) {
			$data['shipping_methods'] = $this->config->get('module_me_quick_order_setting_shipping_method');
		}else{
			$data['shipping_methods'] = array();
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_payment_field'])) {
			$data['module_me_quick_order_setting_payment_field'] = $this->request->post['module_me_quick_order_setting_payment_field'];
		} elseif($this->config->get('module_me_quick_order_setting_payment_field')) {
			$data['module_me_quick_order_setting_payment_field'] = $this->config->get('module_me_quick_order_setting_payment_field');
		}else{
			$data['module_me_quick_order_setting_payment_field'] = array();
		}
		
		if (isset($this->request->post['module_me_quick_order_setting_shipping_field'])) {
			$data['module_me_quick_order_setting_shipping_field'] = $this->request->post['module_me_quick_order_setting_shipping_field'];
		} elseif($this->config->get('module_me_quick_order_setting_shipping_field')) {
			$data['module_me_quick_order_setting_shipping_field'] = $this->config->get('module_me_quick_order_setting_shipping_field');
		}else{
			$data['module_me_quick_order_setting_shipping_field'] = array();
		}

		/* Code changed on 25-03-2023 start */
		if (isset($this->request->post['module_me_quick_order_setting_plstatus'])) {
			$data['module_me_quick_order_setting_plstatus'] = $this->request->post['module_me_quick_order_setting_plstatus'];
		} elseif($this->config->get('module_me_quick_order_setting_plstatus')) {
			$data['module_me_quick_order_setting_plstatus'] = $this->config->get('module_me_quick_order_setting_plstatus');
		}else{
			$data['module_me_quick_order_setting_plstatus'] = '';
		}

		if (isset($this->request->post['module_me_quick_order_setting_plvalidity'])) {
			$data['module_me_quick_order_setting_plvalidity'] = $this->request->post['module_me_quick_order_setting_plvalidity'];
		} elseif($this->config->get('module_me_quick_order_setting_plvalidity')) {
			$data['module_me_quick_order_setting_plvalidity'] = $this->config->get('module_me_quick_order_setting_plvalidity');
		}else{
			$data['module_me_quick_order_setting_plvalidity'] = '30';
		}
		/* Code changed on 25-03-2023 end */

		if (isset($this->request->post['module_me_quick_order_setting_override_price'])) {
			$data['module_me_quick_order_setting_override_price'] = $this->request->post['module_me_quick_order_setting_override_price'];
		} else {
			$data['module_me_quick_order_setting_override_price'] = $this->config->get('module_me_quick_order_setting_override_price');
		}

		if (isset($this->request->post['module_me_quick_order_setting_override_shipping_price'])) {
			$data['module_me_quick_order_setting_override_shipping_price'] = $this->request->post['module_me_quick_order_setting_override_shipping_price'];
		} else {
			$data['module_me_quick_order_setting_override_shipping_price'] = $this->config->get('module_me_quick_order_setting_override_shipping_price');
		}
		
		$data['fields'] = array('firstname' => $this->language->get('entry_firstname'),'lastname' => $this->language->get('entry_lastname'),'company' => $this->language->get('entry_company'),'address_1' => $this->language->get('entry_address_1'),'address_2' => $this->language->get('entry_address_2'),'city' => $this->language->get('entry_city'),'postcode' => $this->language->get('entry_postcode'),'country_id' => $this->language->get('entry_country_id'),'zone_id' => $this->language->get('entry_zone_id'),'custom_field' => $this->language->get('entry_custom_field'));

		$this->load->model('localisation/tax_class');
		$data['tax_classes'] = $this->model_localisation_tax_class->getTaxClasses();
		
		$this->load->model('localisation/geo_zone');
		$data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();
		
		$this->load->model('localisation/country');
		$data['countries'] = $this->model_localisation_country->getCountries();
		
		$this->load->model('localisation/language');
		$data['languages'] = $this->model_localisation_language->getLanguages();

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/mequickordereditor/module/me_quick_order_setting', $data));
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/mequickordereditor/module/me_quick_order_setting')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}
		
		if(isset($this->request->post['module_me_quick_order_setting_shipping_method'])){
			foreach($this->request->post['module_me_quick_order_setting_shipping_method'] as $code => $shipping_method){
				if ((oc_strlen($shipping_method['name']) < 1) || (oc_strlen($shipping_method['name']) > 255)) {
					$this->error['name'][$code] = $this->language->get('error_name');
				}
			}
		}
		
		if(isset($this->request->post['module_me_quick_order_setting_payment_method'])){
			foreach($this->request->post['module_me_quick_order_setting_payment_method'] as $code => $payment_method){
				if ((oc_strlen($payment_method['name']) < 1) || (oc_strlen($payment_method['name']) > 255)) {
					$this->error['payment_name'][$code] = $this->language->get('error_name');
				}
			}
		}
		
		if ($this->error && !isset($this->error['warning'])) {
			$this->error['warning'] = $this->language->get('error_warning');
		}

		return !$this->error;
	}

    public function view_order_after(&$route, &$data,&$output){
		$this->load->language('extension/mequickordereditor/module/me_quick_order_setting');
		$this->load->language('sale/order');

		if (VERSION >= '4.0.2.1') {
			$seperator = '.';
		} else {
			$seperator = '|';
		}

		$data['order_add'] = $this->url->link('extension/mequickordereditor/tool/me_quick_order', 'user_token=' . $this->session->data['user_token'].'&order_default=1', true);

		$order_add = '<a href="'.$data['order_add'].'" data-toggle="tooltip" title="'.$data['button_add'].'" class="btn btn-primary"><i class="fa fa-plus"></i>  Add New Order</a>';

		$search  = '<button type="submit" id="button-invoice"';
		$replace = $order_add.'    <button type="submit" id="button-invoice"';
		
		$output = str_replace( $search, $replace, $output );
	}

	public function view_order_list_after(&$route, &$data,&$output){
		$this->load->language('extension/mequickordereditor/module/me_quick_order_setting');
		$this->load->language('sale/order');

		if (VERSION >= '4.0.2.1') {
			$seperator = '.';
		} else {
			$seperator = '|';
		}

		if ($data['orders']) {
			foreach ($data['orders'] as $order) {
				$order_edit = $this->url->link('extension/mequickordereditor/tool/me_quick_order', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $order['order_id'].'&order_default=1', true);
				$button = '<a href="'.$order_edit.'" data-toggle="tooltip" title="'.$data['button_edit'].'" class="btn btn-primary"><i class="fa fa-pencil-square"></i></a>';

				$search  = '<a href="'.$order['view'].'"';
				$replace = $button.'    <a href="'.$order['view'].'"';
				
				$output = str_replace( $search, $replace, $output );	
			}
		}
	}
}