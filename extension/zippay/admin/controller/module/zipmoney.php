<?php
namespace Opencart\Admin\Controller\Extension\Zippay\Module;

/**
 * Zipmoney Widget Module Controller
 * OpenCart 4.1.0.3 Compatible
 */
class Zipmoney extends \Opencart\System\Engine\Controller {
	private array $error = [];

	public function index(): void {
		if (!class_exists('ZipmoneyUtil')) {
			require_once(DIR_EXTENSION . 'zippay/system/library/zipmoney_util.php');
		}

		$this->load->language('extension/zippay/module/zipmoney');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/module');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			if (!isset($this->request->get['module_id'])) {
				$this->model_setting_module->addModule('zipmoney', $this->request->post);
			} else {
				$this->model_setting_module->editModule($this->request->get['module_id'], $this->request->post);
			}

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
			$data['error_name'] = '';
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
		];

		if (!isset($this->request->get['module_id'])) {
			$data['breadcrumbs'][] = [
				'text' => $this->language->get('heading_title'),
				'href' => $this->url->link('extension/zippay/module/zipmoney', 'user_token=' . $this->session->data['user_token'], true)
			];
		} else {
			$data['breadcrumbs'][] = [
				'text' => $this->language->get('heading_title'),
				'href' => $this->url->link('extension/zippay/module/zipmoney', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $this->request->get['module_id'], true)
			];
		}

		if (!isset($this->request->get['module_id'])) {
			$data['action'] = $this->url->link('extension/zippay/module/zipmoney', 'user_token=' . $this->session->data['user_token'], true);
		} else {
			$data['action'] = $this->url->link('extension/zippay/module/zipmoney', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $this->request->get['module_id'], true);
		}

		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

		$data['button_save'] = $this->language->get('button_save');
		$data['button_cancel'] = $this->language->get('button_cancel');

		$data['heading_title'] = $this->language->get('heading_title');

		if (isset($this->request->get['module_id']) && ($this->request->server['REQUEST_METHOD'] != 'POST')) {
			$module_info = $this->model_setting_module->getModule($this->request->get['module_id']);
		}

		// Set the settings
		if (isset($this->request->post['zipmoney_page_script'])) {
			$data['zipmoney_page_script'] = $this->request->post['zipmoney_page_script'];
		} elseif (!empty($module_info)) {
			$data['zipmoney_page_script'] = $module_info['zipmoney_page_script'];
		} else {
			$data['zipmoney_page_script'] = '';
		}

		$data_value_keys = [
			'name' => '',
			'status' => ''
		];

		foreach ($data_value_keys as $key => $value) {
			if (isset($this->request->post[$key])) {
				$data[$key] = $this->request->post[$key];
			} elseif (!empty($module_info[$key])) {
				$data[$key] = $module_info[$key];
			} else {
				$data[$key] = $value;
			}
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/zippay/module/zipmoney', $data));
	}

	protected function validate(): bool {
		if (!$this->user->hasPermission('modify', 'extension/zippay/module/zipmoney')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if ((mb_strlen($this->request->post['name']) < 3) || (mb_strlen($this->request->post['name']) > 64)) {
			$this->error['name'] = $this->language->get('error_name');
		}

		return !$this->error;
	}

	public function install(): void {
		// Installation logic if needed
	}

	public function uninstall(): void {
		// Uninstallation logic if needed
	}
}
