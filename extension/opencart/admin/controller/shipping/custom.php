<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Shipping;
/**
 * Class Custom
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Shipping
 */
class Custom extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/shipping/custom');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/opencart/shipping/custom', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/opencart/shipping/custom.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping');

	
		// Tax Class
		$this->load->model('localisation/tax_class');

		$data['shipping_custom_tax_class_id'] = (int)$this->config->get('shipping_custom_tax_class_id');

		$data['tax_classes'] = $this->model_localisation_tax_class->getTaxClasses();
		// Geo Zone
		$this->load->model('localisation/geo_zone');

		$data['shipping_custom_geo_zone_id'] = $this->config->get('shipping_custom_geo_zone_id');

		$data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

		$data['shipping_custom_status'] = $this->config->get('shipping_custom_status');
		$data['shipping_custom_freeamt'] = $this->config->get('shipping_custom_freeamt');
		$data['shipping_custom_pbsfreeamt'] = $this->config->get('shipping_custom_pbsfreeamt');
		$data['shipping_custom_sort_order'] = $this->config->get('shipping_custom_sort_order');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/shipping/custom', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/opencart/shipping/custom');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/opencart/shipping/custom')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			// Setting
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('shipping_custom', $this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
