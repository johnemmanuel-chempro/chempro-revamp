<?php
namespace Opencart\Admin\Controller\Report;
/**
 * Class Report
 *
 * @package Opencart\Admin\Controller\Report
 */
class Report extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('report/report');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'])
		];

		if (isset($this->request->get['code'])) {
			$data['code'] = $this->request->get['code'];
		} else {
			$data['code'] = '';
		}

		// Reports
		$data['reports'] = [];

		// Extension
		$this->load->model('setting/extension');

		// Get a list of installed modules
		$results = $this->model_setting_extension->getExtensionsByType('report');

		// Add all the modules which have multiple settings for each module
		foreach ($results as $result) {
			if ($this->config->get('report_' . $result['code'] . '_status') && $this->user->hasPermission('access', 'extension/' . $result['extension'] . '/report/' . $result['code'])) {
				$this->load->language('extension/' . $result['extension'] . '/report/' . $result['code'], $result['code']);

				$data['reports'][] = [
					'text'       => $this->language->get($result['code'] . '_heading_title'),
					'code'       => $result['code'],
					'extension'  => $result['extension'],
					'sort_order' => $this->config->get('report_' . $result['code'] . '_sort_order'),
					'href'       => $this->url->link('extension/' . $result['extension'] . '/report/' . $result['code'] . '.report', 'user_token=' . $this->session->data['user_token'])
				];
			}
		}

		$sort_order = [];

		foreach ($data['reports'] as $key => $value) {
			$sort_order[$key] = $value['sort_order'];
		}

		array_multisort($sort_order, SORT_ASC, $data['reports']);

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('report/report', $data));
	}

	/**
	 * Dispatch CSV export to the selected report extension (same filters as GET query string).
	 *
	 * @return void
	 */
	public function export(): void {
		$extension = isset($this->request->get['extension']) ? (string)$this->request->get['extension'] : '';
		$code = isset($this->request->get['code']) ? (string)$this->request->get['code'] : '';

		if (!preg_match('/^[a-z0-9_]+$/', $extension) || !preg_match('/^[a-z0-9_]+$/', $code)) {
			$this->response->redirect($this->url->link('report/report', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->load->model('setting/extension');

		$allowed = false;

		foreach ($this->model_setting_extension->getExtensionsByType('report') as $result) {
			if ($result['extension'] === $extension && $result['code'] === $code) {
				$allowed = true;

				break;
			}
		}

		if (!$allowed || !$this->config->get('report_' . $code . '_status')) {
			$this->response->redirect($this->url->link('report/report', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$permission = 'extension/' . $extension . '/report/' . $code;

		if (!$this->user->hasPermission('access', $permission)) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$output = $this->load->controller('extension/' . $extension . '/report/' . $code . '.export');

		if ($output instanceof \Exception) {
			$this->response->redirect($this->url->link('report/report', 'user_token=' . $this->session->data['user_token'], true));
		}
	}
}
