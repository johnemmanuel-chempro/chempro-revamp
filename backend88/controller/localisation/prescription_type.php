<?php
namespace Opencart\Admin\Controller\Localisation;
/**
 * Class Order Status
 *
 * @package Opencart\Admin\Controller\Localisation
 */
class PrescriptionType extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('localisation/prescription_type');

		$this->document->setTitle($this->language->get('heading_title'));

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('localisation/prescription_type', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['add'] = $this->url->link('localisation/prescription_type.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('localisation/prescription_type.delete', 'user_token=' . $this->session->data['user_token']);

		$data['list'] = $this->getList();

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('localisation/prescription_type', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('localisation/prescription_type');

		$this->response->setOutput($this->getList());
	}

	/**
	 * Get List
	 *
	 * @return string
	 */
	public function getList(): string {
		if (isset($this->request->get['sort'])) {
			$sort = (string)$this->request->get['sort'];
		} else {
			$sort = 'name';
		}

		if (isset($this->request->get['order'])) {
			$order = (string)$this->request->get['order'];
		} else {
			$order = 'ASC';
		}

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['action'] = $this->url->link('localisation/prescription_type.list', 'user_token=' . $this->session->data['user_token'] . $url);

		// Order Status
		$data['prescription_types'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' => $this->config->get('config_pagination_admin')
		];

		$this->load->model('localisation/prescription_type');

		$results = $this->model_localisation_prescription_type->getPrescriptionTypes($filter_data);

		foreach ($results as $result) {
			$data['prescription_types'][] = [
				'name' => $result['name'] . (($result['prescription_type_id'] == $this->config->get('config_prescription_type_id')) ? $this->language->get('text_default') : ''),
				'description' => $result['description'] ?? '',
				'edit' => $this->url->link('localisation/prescription_type.form', 'user_token=' . $this->session->data['user_token'] . '&prescription_type_id=' . $result['prescription_type_id'] . $url)
			] + $result;
		}

		$url = '';

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_name'] = $this->url->link('localisation/prescription_type.list', 'user_token=' . $this->session->data['user_token'] . '&sort=name' . $url);

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$prescription_type_total = $this->model_localisation_prescription_type->getTotalPrescriptionTypes();

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $prescription_type_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('localisation/prescription_type.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($prescription_type_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($prescription_type_total - $this->config->get('config_pagination_admin'))) ? $prescription_type_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $prescription_type_total, ceil($prescription_type_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('localisation/prescription_type_list', $data);
	}

	/**
	 * Form
	 *
	 * @return void
	 */
	public function form(): void {
		$this->load->language('localisation/prescription_type');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['text_form'] = !isset($this->request->get['prescription_type_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('localisation/prescription_type', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['save'] = $this->url->link('localisation/prescription_type.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('localisation/prescription_type', 'user_token=' . $this->session->data['user_token'] . $url);

		if (isset($this->request->get['prescription_type_id'])) {
			$data['prescription_type_id'] = (int)$this->request->get['prescription_type_id'];
		} else {
			$data['prescription_type_id'] = 0;
		}

		// Language
		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		if (isset($this->request->get['prescription_type_id'])) {
			$this->load->model('localisation/prescription_type');

			$data['prescription_type'] = $this->model_localisation_prescription_type->getDescriptions((int)$this->request->get['prescription_type_id']);
			
		} else {
			$data['prescription_type'] = [];
		}

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('localisation/prescription_type_form', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('localisation/prescription_type');

		$json = [];

		if (!$this->user->hasPermission('modify', 'localisation/prescription_type')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$required = [
			'prescription_type_id' => 0,
			'prescription_type'    => []
		];

		$post_info = $this->request->post + $required;

		
		if (!oc_validate_length($post_info['prescription_type'], 3, 512)) {
			$json['error']['name'] = $this->language->get('error_name');
		}

		if (!oc_validate_length($post_info['prescription_description'], 3, 512)) {
			$json['error']['description'] = $this->language->get('error_name');
		}
		

		if (!$json) {
			$this->load->model('localisation/prescription_type');

			if (!$post_info['prescription_type_id']) {
				$json['prescription_type_id'] = $this->model_localisation_prescription_type->addPrescriptionType($post_info);
			} else {
				$this->model_localisation_prescription_type->editPrescriptionType($post_info['prescription_type_id'], $post_info);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Delete
	 *
	 * @return void
	 */
	public function delete(): void {
		$this->load->language('localisation/prescription_type');

		$json = [];

		if (isset($this->request->post['selected'])) {
			$selected = (array)$this->request->post['selected'];
		} else {
			$selected = [];
		}

		if (!$this->user->hasPermission('modify', 'localisation/prescription_type')) {
			$json['error'] = $this->language->get('error_permission');
		}

		// Store
		$this->load->model('setting/store');

		// Order
		$this->load->model('sale/order');

		

		if (!$json) {
			$this->load->model('localisation/prescription_type');

			foreach ($selected as $prescription_type_id) {
				$this->model_localisation_prescription_type->deletePrescriptionType($prescription_type_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
