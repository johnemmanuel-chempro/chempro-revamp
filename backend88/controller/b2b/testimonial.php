<?php
namespace Opencart\Admin\Controller\B2b;
/**
 * Class Testimonial
 *
 * @package Opencart\Admin\Controller\B2b
 */
class Testimonial extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('b2b/testimonial');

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
			'href' => $this->url->link('b2b/testimonial', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['add'] = $this->url->link('b2b/testimonial.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('b2b/testimonial.delete', 'user_token=' . $this->session->data['user_token']);
		$data['list'] = $this->load->controller('b2b/testimonial.getList');
		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('b2b/testimonial', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('b2b/testimonial');

		$this->response->setOutput($this->load->controller('b2b/testimonial.getList'));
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
			$sort = 'sort_order';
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

		$data['action'] = $this->url->link('b2b/testimonial.list', 'user_token=' . $this->session->data['user_token'] . $url);

		$data['testimonials'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' => $this->config->get('config_pagination_admin')
		];

		$this->load->model('b2b/testimonial');

		$results = $this->model_b2b_testimonial->getTestimonials($filter_data);

		foreach ($results as $result) {
			$data['testimonials'][] = [
				'b2b_testimonial_id' => $result['b2b_testimonial_id'],
				'name'               => $result['name'],
				'location'           => $result['location'],
				'sort_order'         => $result['sort_order'],
				'status'             => $result['status'],
				'edit'               => $this->url->link('b2b/testimonial.form', 'user_token=' . $this->session->data['user_token'] . '&b2b_testimonial_id=' . $result['b2b_testimonial_id'] . $url)
			];
		}

		$url = '';

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_name'] = $this->url->link('b2b/testimonial.list', 'user_token=' . $this->session->data['user_token'] . '&sort=name' . $url);
		$data['sort_sort_order'] = $this->url->link('b2b/testimonial.list', 'user_token=' . $this->session->data['user_token'] . '&sort=sort_order' . $url);
		$data['sort_status'] = $this->url->link('b2b/testimonial.list', 'user_token=' . $this->session->data['user_token'] . '&sort=status' . $url);

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$testimonial_total = $this->model_b2b_testimonial->getTotalTestimonials();

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $testimonial_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('b2b/testimonial.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($testimonial_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($testimonial_total - $this->config->get('config_pagination_admin'))) ? $testimonial_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $testimonial_total, ceil($testimonial_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('b2b/testimonial_list', $data);
	}

	/**
	 * Form
	 *
	 * @return void
	 */
	public function form(): void {
		$this->load->language('b2b/testimonial');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['text_form'] = !isset($this->request->get['b2b_testimonial_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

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
			'href' => $this->url->link('b2b/testimonial', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['save'] = $this->url->link('b2b/testimonial.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('b2b/testimonial', 'user_token=' . $this->session->data['user_token'] . $url);

		$testimonial_info = [];

		if (isset($this->request->get['b2b_testimonial_id'])) {
			$this->load->model('b2b/testimonial');

			$testimonial_info = $this->model_b2b_testimonial->getTestimonial((int)$this->request->get['b2b_testimonial_id']);
		}

		$data['b2b_testimonial_id'] = $testimonial_info['b2b_testimonial_id'] ?? 0;
		$data['quote'] = $testimonial_info['quote'] ?? '';
		$data['name'] = $testimonial_info['name'] ?? '';
		$data['location'] = $testimonial_info['location'] ?? '';
		$data['rating'] = $testimonial_info['rating'] ?? '5.0';
		$data['sort_order'] = $testimonial_info['sort_order'] ?? 0;
		$data['status'] = $testimonial_info['status'] ?? 1;

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('b2b/testimonial_form', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('b2b/testimonial');

		$json = [];

		if (!$this->user->hasPermission('modify', 'b2b/testimonial')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$required = [
			'b2b_testimonial_id' => 0,
			'quote'              => '',
			'name'               => '',
			'location'           => '',
			'rating'             => 5,
			'sort_order'         => 0,
			'status'             => 0
		];

		$post_info = $this->request->post + $required;

		if (!oc_validate_length($post_info['quote'], 10, 2000)) {
			$json['error']['quote'] = $this->language->get('error_quote');
		}

		if (!oc_validate_length($post_info['name'], 1, 128)) {
			$json['error']['name'] = $this->language->get('error_name');
		}

		if (!oc_validate_length($post_info['location'], 1, 128)) {
			$json['error']['location'] = $this->language->get('error_location');
		}

		if (!$json) {
			$this->load->model('b2b/testimonial');

			if (!$post_info['b2b_testimonial_id']) {
				$json['b2b_testimonial_id'] = $this->model_b2b_testimonial->addTestimonial($post_info);
			} else {
				$this->model_b2b_testimonial->editTestimonial((int)$post_info['b2b_testimonial_id'], $post_info);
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
		$this->load->language('b2b/testimonial');

		$json = [];

		if (isset($this->request->post['selected'])) {
			$selected = (array)$this->request->post['selected'];
		} else {
			$selected = [];
		}

		if (!$this->user->hasPermission('modify', 'b2b/testimonial')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('b2b/testimonial');

			foreach ($selected as $b2b_testimonial_id) {
				$this->model_b2b_testimonial->deleteTestimonial((int)$b2b_testimonial_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
