<?php
namespace Opencart\Admin\Controller\B2b;
/**
 * Class Setting
 *
 * @package Opencart\Admin\Controller\B2b
 */
class Setting extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('b2b/setting');
		$this->load->model('setting/setting');

		$this->document->setTitle($this->language->get('heading_title'));

		$token = $this->session->data['user_token'];

		if ($this->request->server['REQUEST_METHOD'] == 'POST' && $this->user->hasPermission('modify', 'b2b/setting')) {
			$this->model_setting_setting->editSetting('b2b', [
				'b2b_telephone' => trim((string)($this->request->post['b2b_telephone'] ?? '')),
				'b2b_email'     => trim((string)($this->request->post['b2b_email'] ?? ''))
			]);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('b2b/setting', 'user_token=' . $token));
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $token)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('b2b/setting', 'user_token=' . $token)
		];

		$data['action'] = $this->url->link('b2b/setting', 'user_token=' . $token);
		$data['success'] = $this->session->data['success'] ?? '';
		unset($this->session->data['success']);

		$settings = $this->model_setting_setting->getSetting('b2b');

		$data['b2b_telephone'] = $this->request->post['b2b_telephone'] ?? ($settings['b2b_telephone'] ?? '');
		$data['b2b_email'] = $this->request->post['b2b_email'] ?? ($settings['b2b_email'] ?? '');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('b2b/setting', $data));
	}
}
