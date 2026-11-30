<?php
namespace Opencart\Admin\Controller\Extension\Omnivore\Localisation;

class OrderStatus extends \Opencart\System\Engine\Controller {
	public function index(): void {
		if (!$this->guardAccess()) {
			return;
		}

		$this->load->controller('extension/omnivore/module/omnivore_api_connector.ensureAdminMenu');

		$this->load->language('extension/omnivore/localisation/order_status');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/omnivore/localisation/order_status');
		$this->model_extension_omnivore_localisation_order_status->ensureTable();

		$url = $this->getListUrl();

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_amazon_order'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/omnivore/localisation/order_status', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['add'] = $this->url->link('extension/omnivore/localisation/order_status.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('extension/omnivore/localisation/order_status.delete', 'user_token=' . $this->session->data['user_token']);

		$data['list'] = $this->getList();

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/localisation/order_status', $data));
	}

	public function list(): void {
		if (!$this->guardAccess()) {
			return;
		}

		$this->load->language('extension/omnivore/localisation/order_status');

		$this->response->setOutput($this->getList());
	}

	public function getList(): string {
		$this->load->language('extension/omnivore/localisation/order_status');

		$sort = isset($this->request->get['sort']) ? (string)$this->request->get['sort'] : 'sort_order';
		$order = isset($this->request->get['order']) ? (string)$this->request->get['order'] : 'ASC';
		$page = isset($this->request->get['page']) ? (int)$this->request->get['page'] : 1;

		$url = $this->getListUrl();

		$data['action'] = $this->url->link('extension/omnivore/localisation/order_status.list', 'user_token=' . $this->session->data['user_token'] . $url);

		$data['order_statuses'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * (int)$this->config->get('config_pagination_admin'),
			'limit' => (int)$this->config->get('config_pagination_admin')
		];

		$this->load->model('extension/omnivore/localisation/order_status');
		$this->model_extension_omnivore_localisation_order_status->ensureTable();

		$results = $this->model_extension_omnivore_localisation_order_status->getOrderStatuses($filter_data);

		foreach ($results as $result) {
			$code = (string)$result['code'];
			$status_id = (int)$result['omnivore_order_status_id'];
			$internal = $status_id === $this->model_extension_omnivore_localisation_order_status->processedPrintLabelStatusId()
				|| $this->model_extension_omnivore_localisation_order_status->isInternalOnlyCode($code);
			$data['order_statuses'][] = [
				'omnivore_order_status_id' => $status_id,
				'name'                     => (string)$result['name'],
				'code'                     => $internal ? '' : $code,
				'sort_order'               => (int)$result['sort_order'],
				'edit'                     => $this->url->link('extension/omnivore/localisation/order_status.form', 'user_token=' . $this->session->data['user_token'] . '&omnivore_order_status_id=' . (int)$result['omnivore_order_status_id'] . $url)
			];
		}

		$url_sort = '';

		if ($order == 'ASC') {
			$url_sort .= '&order=DESC';
		} else {
			$url_sort .= '&order=ASC';
		}

		$data['sort_name'] = $this->url->link('extension/omnivore/localisation/order_status.list', 'user_token=' . $this->session->data['user_token'] . '&sort=name' . $url_sort);
		$data['sort_code'] = $this->url->link('extension/omnivore/localisation/order_status.list', 'user_token=' . $this->session->data['user_token'] . '&sort=code' . $url_sort);
		$data['sort_sort_order'] = $this->url->link('extension/omnivore/localisation/order_status.list', 'user_token=' . $this->session->data['user_token'] . '&sort=sort_order' . $url_sort);

		$url_page = '';

		if (isset($this->request->get['sort'])) {
			$url_page .= '&sort=' . urlencode((string)$this->request->get['sort']);
		}

		if (isset($this->request->get['order'])) {
			$url_page .= '&order=' . urlencode((string)$this->request->get['order']);
		}

		$order_status_total = $this->model_extension_omnivore_localisation_order_status->getTotalOrderStatuses();
		$limit = (int)$this->config->get('config_pagination_admin');

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_status_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/omnivore/localisation/order_status.list', 'user_token=' . $this->session->data['user_token'] . $url_page . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($order_status_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($order_status_total - $limit)) ? $order_status_total : ((($page - 1) * $limit) + $limit), $order_status_total, ceil($order_status_total / $limit) ?: 1);

		$data['sort'] = $sort;
		$data['order'] = $order;
		$data['text_code_local'] = $this->language->get('text_code_local');

		return $this->load->view('extension/omnivore/localisation/order_status_list', $data);
	}

	public function form(): void {
		if (!$this->guardAccess()) {
			return;
		}

		$this->load->controller('extension/omnivore/module/omnivore_api_connector.ensureAdminMenu');

		$this->load->language('extension/omnivore/localisation/order_status');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['text_form'] = !isset($this->request->get['omnivore_order_status_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

		$url = $this->getListUrl();

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_amazon_order'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/omnivore/localisation/order_status', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['save'] = $this->url->link('extension/omnivore/localisation/order_status.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('extension/omnivore/localisation/order_status', 'user_token=' . $this->session->data['user_token'] . $url);

		$order_status_id = isset($this->request->get['omnivore_order_status_id']) ? (int)$this->request->get['omnivore_order_status_id'] : 0;
		$data['omnivore_order_status_id'] = $order_status_id;

		$this->load->model('localisation/language');
		$data['languages'] = $this->model_localisation_language->getLanguages();

		$data['order_status'] = [];
		$data['code'] = '';
		$data['code_internal'] = false;
		$data['sort_order'] = 0;

		if ($order_status_id > 0) {
			$this->load->model('extension/omnivore/localisation/order_status');
			$this->model_extension_omnivore_localisation_order_status->ensureTable();

			$data['order_status'] = $this->model_extension_omnivore_localisation_order_status->getDescriptions($order_status_id);

			foreach ($data['order_status'] as $row) {
				$data['code'] = (string)($row['code'] ?? '');
				$data['sort_order'] = (int)($row['sort_order'] ?? 0);
				break;
			}

			if (
				$order_status_id === $this->model_extension_omnivore_localisation_order_status->processedPrintLabelStatusId()
				|| $this->model_extension_omnivore_localisation_order_status->isInternalOnlyCode($data['code'])
			) {
				$data['code'] = '';
				$data['code_internal'] = true;
			}
		}

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/localisation/order_status_form', $data));
	}

	public function save(): void {
		$this->load->language('extension/omnivore/localisation/order_status');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$required = [
			'omnivore_order_status_id' => 0,
			'code'                     => '',
			'sort_order'               => 0,
			'order_status'             => []
		];

		$post_info = $this->request->post + $required;

		$this->load->model('extension/omnivore/localisation/order_status');
		$this->model_extension_omnivore_localisation_order_status->ensureTable();

		$existing_id = (int)$post_info['omnivore_order_status_id'];
		$existing_code = '';

		if ($existing_id > 0) {
			foreach ($this->model_extension_omnivore_localisation_order_status->getDescriptions($existing_id) as $row) {
				$existing_code = (string)($row['code'] ?? '');
				break;
			}
		}

		$code = $this->model_extension_omnivore_localisation_order_status->normalizeCode((string)$post_info['code']);

		if (
			$existing_id === $this->model_extension_omnivore_localisation_order_status->processedPrintLabelStatusId()
			|| $this->model_extension_omnivore_localisation_order_status->isInternalOnlyCode($existing_code)
		) {
			$code = '';
		}

		if ($code !== '') {
			if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $code) || oc_strlen($code) > 64) {
				$json['error']['code'] = $this->language->get('error_code');
			} else {
				$existing_id = $this->model_extension_omnivore_localisation_order_status->getOrderStatusIdByCode($code, (int)$post_info['omnivore_order_status_id']);

				if ($existing_id > 0) {
					$json['error']['code'] = $this->language->get('error_code_exists');
				}
			}
		}

		foreach ((array)$post_info['order_status'] as $language_id => $value) {
			if (!oc_validate_length((string)($value['name'] ?? ''), 3, 64)) {
				$json['error']['name_' . $language_id] = $this->language->get('error_name');
			}
		}

		if (!$json) {
			$post_info['code'] = $code;
			$post_info['sort_order'] = (int)$post_info['sort_order'];

			if (!(int)$post_info['omnivore_order_status_id']) {
				$json['omnivore_order_status_id'] = $this->model_extension_omnivore_localisation_order_status->addOrderStatus($post_info);
			} else {
				$this->model_extension_omnivore_localisation_order_status->editOrderStatus((int)$post_info['omnivore_order_status_id'], $post_info);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function delete(): void {
		$this->load->language('extension/omnivore/localisation/order_status');

		$json = [];

		$selected = isset($this->request->post['selected']) ? (array)$this->request->post['selected'] : [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$json['error'] = $this->language->get('error_permission');
		}

		$this->load->model('extension/omnivore/localisation/order_status');
		$this->model_extension_omnivore_localisation_order_status->ensureTable();

		foreach ($selected as $order_status_id) {
			$info = $this->model_extension_omnivore_localisation_order_status->getOrderStatus((int)$order_status_id);
			$code = (string)($info['code'] ?? '');
			$assigned = $this->model_extension_omnivore_localisation_order_status->getTotalAssignedByCode($code, (int)$order_status_id);

			if ($assigned > 0) {
				$json['error'] = sprintf($this->language->get('error_order'), $assigned);
				break;
			}
		}

		if (!$json) {
			foreach ($selected as $order_status_id) {
				$this->model_extension_omnivore_localisation_order_status->deleteOrderStatus((int)$order_status_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function guardAccess(): bool {
		if (!isset($this->session->data['user_token'])) {
			return false;
		}

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return false;
		}

		return true;
	}

	private function getListUrl(): string {
		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . urlencode((string)$this->request->get['sort']);
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . urlencode((string)$this->request->get['order']);
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . urlencode((string)$this->request->get['page']);
		}

		return $url;
	}
}
