<?php
namespace Opencart\Admin\Controller\Extension\LivePrice\Module;
class LivePrice extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('extension/liveprice/module/liveprice');

		$this->document->setTitle($this->language->get('heading_title'));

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
			'href' => $this->url->link('extension/liveprice/module/liveprice', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/liveprice/module/liveprice.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

		$data['module_liveprice_status'] = $this->config->get('module_liveprice_status');

		$data['module_liveprice_highlight'] = $this->config->get('module_liveprice_highlight');

		if (!is_null($this->config->get('module_liveprice_color'))) {
			$data['module_liveprice_color'] = $this->config->get('module_liveprice_color');
		} else {
			$data['module_liveprice_color'] = '#87D37C';
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/liveprice/module/liveprice', $data));
	}

	public function install(): void {
		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode('liveprice');

		$this->model_setting_event->addEvent([
			'code' => 'liveprice',
			'description' => 'Live Price',
			'trigger' => 'catalog/view/product/product/before',
			'action' => 'extension/liveprice/module/liveprice',
			'status' => true,
			'sort_order' => 0
		]);
	}

	public function uninstall(): void {
		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode('liveprice');
	}

	public function save(): void {
		$this->load->language('extension/liveprice/module/liveprice');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/liveprice/module/liveprice')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('module_liveprice', $this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}