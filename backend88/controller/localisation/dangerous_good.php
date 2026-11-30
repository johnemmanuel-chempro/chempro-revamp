<?php
namespace Opencart\Admin\Controller\Localisation;
/**
 * Class Order Status
 *
 * @package Opencart\Admin\Controller\Localisation
 */
class DangerousGood extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('localisation/dangerous_good');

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
			'href' => $this->url->link('localisation/dangerous_good', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['add'] = $this->url->link('localisation/dangerous_good.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('localisation/dangerous_good.delete', 'user_token=' . $this->session->data['user_token']);

		$data['list'] = $this->getList();

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('localisation/dangerous_good', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('localisation/dangerous_good');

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

		$data['action'] = $this->url->link('localisation/dangerous_good.list', 'user_token=' . $this->session->data['user_token'] . $url);

		// Order Status
		$data['dangerous_goods'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' => $this->config->get('config_pagination_admin')
		];

		$this->load->model('localisation/dangerous_good');

		$results = $this->model_localisation_dangerous_good->getDangerousGoods($filter_data);

		foreach ($results as $result) {
			$data['dangerous_goods'][] = [
				'name' => $result['name'] . (($result['dangerous_good_id'] == $this->config->get('config_dangerous_good_id')) ? $this->language->get('text_default') : ''),
				'edit' => $this->url->link('localisation/dangerous_good.form', 'user_token=' . $this->session->data['user_token'] . '&dangerous_good_id=' . $result['dangerous_good_id'] . $url)
			] + $result;
		}

		$url = '';

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_name'] = $this->url->link('localisation/dangerous_good.list', 'user_token=' . $this->session->data['user_token'] . '&sort=name' . $url);

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$dangerous_good_total = $this->model_localisation_dangerous_good->getTotalDangerousGoods();

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $dangerous_good_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('localisation/dangerous_good.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($dangerous_good_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($dangerous_good_total - $this->config->get('config_pagination_admin'))) ? $dangerous_good_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $dangerous_good_total, ceil($dangerous_good_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('localisation/dangerous_good_list', $data);
	}

	/**
	 * Form
	 *
	 * @return void
	 */
	public function form(): void {
		$this->load->language('localisation/dangerous_good');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['text_form'] = !isset($this->request->get['dangerous_good_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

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
			'href' => $this->url->link('localisation/dangerous_good', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['save'] = $this->url->link('localisation/dangerous_good.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('localisation/dangerous_good', 'user_token=' . $this->session->data['user_token'] . $url);

		if (isset($this->request->get['dangerous_good_id'])) {
			$data['dangerous_good_id'] = (int)$this->request->get['dangerous_good_id'];
		} else {
			$data['dangerous_good_id'] = 0;
		}

		// Language
		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		if (isset($this->request->get['dangerous_good_id'])) {
			$this->load->model('localisation/dangerous_good');

			$data['dangerous_good'] = $this->model_localisation_dangerous_good->getDescriptions((int)$this->request->get['dangerous_good_id']);
		} else {
			$data['dangerous_good'] = [];
		}

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('localisation/dangerous_good_form', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('localisation/dangerous_good');

		$json = [];

		if (!$this->user->hasPermission('modify', 'localisation/dangerous_good')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$required = [
			'dangerous_good_id' => 0,
			'dangerous_good'    => []
		];

		$post_info = $this->request->post + $required;

		foreach ($post_info['dangerous_good'] as $language_id => $value) {
			if (!oc_validate_length($value['name'], 3, 512)) {
				$json['error']['name_' . $language_id] = $this->language->get('error_name');
			}
		}

		if (!$json) {
			$this->load->model('localisation/dangerous_good');

			if (!$post_info['dangerous_good_id']) {
				$json['dangerous_good_id'] = $this->model_localisation_dangerous_good->addDangerousGoods($post_info);
			} else {
				$this->model_localisation_dangerous_good->editDangerousGoods($post_info['dangerous_good_id'], $post_info);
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
		$this->load->language('localisation/dangerous_good');

		$json = [];

		if (isset($this->request->post['selected'])) {
			$selected = (array)$this->request->post['selected'];
		} else {
			$selected = [];
		}

		if (!$this->user->hasPermission('modify', 'localisation/dangerous_good')) {
			$json['error'] = $this->language->get('error_permission');
		}

		// Store
		$this->load->model('setting/store');

		// Order
		$this->load->model('sale/order');

		/*foreach ($selected as $dangerous_good_id) {
			if ($this->config->get('config_dangerous_goods_id') == $dangerous_good_id) {
				$json['error'] = $this->language->get('error_default');
			}

			$order_total = $this->model_sale_order->getTotalOrdersByDangerousGoodId($dangerous_good_id);

			if ($order_total) {
				$json['error'] = sprintf($this->language->get('error_order'), $order_total);
			}

			$order_total = $this->model_sale_order->getTotalHistoriesByDangerousGoodId($dangerous_good_id);

			if ($order_total) {
				$json['error'] = sprintf($this->language->get('error_order'), $order_total);
			}
		}*/

		if (!$json) {
			$this->load->model('localisation/dangerous_good');

			foreach ($selected as $dangerous_good_id) {
				$this->model_localisation_dangerous_good->deleteDangerousGoods($dangerous_good_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
