<?php
namespace Opencart\Admin\Controller\B2b;
/**
 * Class Enquiry
 *
 * @package Opencart\Admin\Controller\B2b
 */
class Enquiry extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('b2b/enquiry');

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
			'href' => $this->url->link('b2b/enquiry', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['delete'] = $this->url->link('b2b/enquiry.delete', 'user_token=' . $this->session->data['user_token']);
		$data['list'] = $this->load->controller('b2b/enquiry.getList');
		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('b2b/enquiry', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('b2b/enquiry');

		$this->response->setOutput($this->load->controller('b2b/enquiry.getList'));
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
			$sort = 'date_added';
		}

		if (isset($this->request->get['order'])) {
			$order = (string)$this->request->get['order'];
		} else {
			$order = 'DESC';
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

		$data['action'] = $this->url->link('b2b/enquiry.list', 'user_token=' . $this->session->data['user_token'] . $url);

		$data['enquiries'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' => $this->config->get('config_pagination_admin')
		];

		$this->load->model('b2b/enquiry');

		$results = $this->model_b2b_enquiry->getEnquiries($filter_data);

		foreach ($results as $result) {
			$data['enquiries'][] = [
				'b2b_enquiry_id' => $result['b2b_enquiry_id'],
				'business_name'  => $result['business_name'],
				'contact_name'   => $result['contact_name'],
				'email'          => $result['email'],
				'telephone'      => $result['telephone'],
				'date_added'     => date($this->language->get('date_format_short'), strtotime($result['date_added'])),
				'view'           => $this->url->link('b2b/enquiry.form', 'user_token=' . $this->session->data['user_token'] . '&b2b_enquiry_id=' . $result['b2b_enquiry_id'] . $url)
			];
		}

		$url = '';

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_business_name'] = $this->url->link('b2b/enquiry.list', 'user_token=' . $this->session->data['user_token'] . '&sort=business_name' . $url);
		$data['sort_contact_name'] = $this->url->link('b2b/enquiry.list', 'user_token=' . $this->session->data['user_token'] . '&sort=contact_name' . $url);
		$data['sort_email'] = $this->url->link('b2b/enquiry.list', 'user_token=' . $this->session->data['user_token'] . '&sort=email' . $url);
		$data['sort_date_added'] = $this->url->link('b2b/enquiry.list', 'user_token=' . $this->session->data['user_token'] . '&sort=date_added' . $url);

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$enquiry_total = $this->model_b2b_enquiry->getTotalEnquiries();

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $enquiry_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('b2b/enquiry.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($enquiry_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($enquiry_total - $this->config->get('config_pagination_admin'))) ? $enquiry_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $enquiry_total, ceil($enquiry_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('b2b/enquiry_list', $data);
	}

	/**
	 * Form (view only)
	 *
	 * @return void
	 */
	public function form(): void {
		$this->load->language('b2b/enquiry');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['text_form'] = $this->language->get('text_view');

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
			'href' => $this->url->link('b2b/enquiry', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['back'] = $this->url->link('b2b/enquiry', 'user_token=' . $this->session->data['user_token'] . $url);

		$enquiry_info = [];

		if (isset($this->request->get['b2b_enquiry_id'])) {
			$this->load->model('b2b/enquiry');

			$enquiry_info = $this->model_b2b_enquiry->getEnquiry((int)$this->request->get['b2b_enquiry_id']);
		}

		$data['business_name'] = $enquiry_info['business_name'] ?? '';
		$data['business_type'] = $enquiry_info['business_type'] ?? '';
		$data['contact_name'] = $enquiry_info['contact_name'] ?? '';
		$data['email'] = $enquiry_info['email'] ?? '';
		$data['telephone'] = $enquiry_info['telephone'] ?? '';
		$data['message'] = $enquiry_info['message'] ?? '';
		$data['newsletter'] = !empty($enquiry_info['newsletter']) ? $this->language->get('text_yes') : $this->language->get('text_no');
		$data['ip'] = $enquiry_info['ip'] ?? '';
		$data['date_added'] = !empty($enquiry_info['date_added']) ? date($this->language->get('datetime_format'), strtotime($enquiry_info['date_added'])) : '';

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('b2b/enquiry_form', $data));
	}

	/**
	 * Delete
	 *
	 * @return void
	 */
	public function delete(): void {
		$this->load->language('b2b/enquiry');

		$json = [];

		if (isset($this->request->post['selected'])) {
			$selected = (array)$this->request->post['selected'];
		} else {
			$selected = [];
		}

		if (!$this->user->hasPermission('modify', 'b2b/enquiry')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('b2b/enquiry');

			foreach ($selected as $b2b_enquiry_id) {
				$this->model_b2b_enquiry->deleteEnquiry((int)$b2b_enquiry_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
