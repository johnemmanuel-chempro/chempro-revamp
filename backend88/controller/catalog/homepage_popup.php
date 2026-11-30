<?php
namespace Opencart\Admin\Controller\Catalog;
/**
 * Class HomepagePopup
 *
 * Can be loaded using $this->load->controller('catalog/homepage_popup');
 *
 * @package Opencart\Admin\Controller\Catalog
 */
class HomepagePopup extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('catalog/homepage_popup');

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
			'href' => $this->url->link('catalog/homepage_popup', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['add'] = $this->url->link('catalog/homepage_popup.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('catalog/homepage_popup.delete', 'user_token=' . $this->session->data['user_token']);

		$data['list'] = $this->load->controller('catalog/homepage_popup.getList');

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/homepage_popup', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('catalog/homepage_popup');

		$this->response->setOutput($this->load->controller('catalog/homepage_popup.getList'));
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
			$sort = 'id.title';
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

		$data['action'] = $this->url->link('catalog/homepage_popup.list', 'user_token=' . $this->session->data['user_token'] . $url);

		// Homepage Popup
		$data['homepage_popups'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' => $this->config->get('config_pagination_admin')
		];

		$this->load->model('catalog/homepage_popup');

		$results = $this->model_catalog_homepage_popup->getHomepagePopups($filter_data);
		

		foreach ($results as $result) {
			$data['homepage_popups'][] = ['edit' => $this->url->link('catalog/homepage_popup.form', 'user_token=' . $this->session->data['user_token'] . '&homepage_popup_id=' . $result['homepage_popup_id'] . $url)] + $result;
		}

		$url = '';

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_title'] = $this->url->link('catalog/homepage_popup.list', 'user_token=' . $this->session->data['user_token'] . '&sort=id.title' . $url);
		$data['sort_sort_order'] = $this->url->link('catalog/homepage_popup.list', 'user_token=' . $this->session->data['user_token'] . '&sort=i.sort_order' . $url);

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$homepage_popup_total = $this->model_catalog_homepage_popup->getTotalHomepagePopups();

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $homepage_popup_total,
			'page'  => $page,
		'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('catalog/homepage_popup.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($homepage_popup_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($homepage_popup_total - $this->config->get('config_pagination_admin'))) ? $homepage_popup_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $homepage_popup_total, ceil($homepage_popup_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;


		return $this->load->view('catalog/homepage_popup_list', $data);
	}

	/**
	 * Form
	 *
	 * @return void
	 */
	public function form(): void {
		$this->load->language('catalog/homepage_popup');
		$this->load->model('tool/image');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->document->addScript('view/javascript/ckeditor/ckeditor.js');
		$this->document->addScript('view/javascript/ckeditor/adapters/jquery.js');

		$data['text_form'] = !isset($this->request->get['homepage_popup_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');
		$data['placeholder'] = $this->model_tool_image->resize('no_image.png', $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));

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
			'href' => $this->url->link('catalog/homepage_popup', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['save'] = $this->url->link('catalog/homepage_popup.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('catalog/homepage_popup', 'user_token=' . $this->session->data['user_token'] . $url);

		if (isset($this->request->get['homepage_popup_id'])) {
			$this->load->model('catalog/homepage_popup');

			$homepage_popup_info = $this->model_catalog_homepage_popup->getHomepagePopup((int)$this->request->get['homepage_popup_id']);
		}
		

		if (!empty($homepage_popup_info)) {
			$data['homepage_popup_id'] = $homepage_popup_info['homepage_popup_id'];
		} else {
			$data['homepage_popup_id'] = 0;
		}

		// Language
		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		if (!empty($homepage_popup_info)) {
			$data['status'] = $homepage_popup_info['status'];
			$data['start_date'] = $homepage_popup_info['start_date'];
			$data['end_date'] = $homepage_popup_info['end_date'];
			$data['link'] = $homepage_popup_info['link'];
			$data['title'] = $homepage_popup_info['title'];
			$data['sort_order'] = $homepage_popup_info['sort_order'];
			$data['image_web'] = $homepage_popup_info['image_web'];
			$data['image_mobile'] = $homepage_popup_info['image_mobile'];
		} else {
			$data['status'] = true;
			$data['start_date'] = date('Y-m-d H:i:s');
			$data['end_date'] = '';
			$data['link'] = '';
			$data['title'] = '';
			$data['sort_order'] = '';
			$data['image_web'] = '';
			$data['image_mobile'] = '';
		}


		// Image Web
		if (!empty($homepage_popup_info) && $homepage_popup_info['image_web'] && is_file(DIR_IMAGE . html_entity_decode($homepage_popup_info['image_web'], ENT_QUOTES, 'UTF-8'))) {
			$data['thumb_image_web'] = $this->model_tool_image->resize($homepage_popup_info['image_web'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		} else {
			$data['thumb_image_web'] = $data['placeholder'];
		}

		// Image Mobile
		if (!empty($homepage_popup_info) && $homepage_popup_info['image_mobile'] && is_file(DIR_IMAGE . html_entity_decode($homepage_popup_info['image_mobile'], ENT_QUOTES, 'UTF-8'))) {
			$data['thumb_image_mobile'] = $this->model_tool_image->resize($homepage_popup_info['image_mobile'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		} else {
			$data['thumb_image_mobile'] = $data['placeholder'];
		}

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');
		
		$this->response->setOutput($this->load->view('catalog/homepage_popup_form', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('catalog/homepage_popup');
		$this->load->model('catalog/homepage_popup');


		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/homepage_popup')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$required = [
			'homepage_popup_id'       => 0,
			'sort_order'              => 0,
			'image_web'               => 0,
			'image_mobile'            => 0,
			'status'                  => 0,
			'title'                   => '',
			'link'                    => '',
		];

		$post_info = $this->request->post + $required;

		$getTotalHomepagePopups = $this->model_catalog_homepage_popup->getTotalHomepagePopups();
		if (!$post_info['homepage_popup_id'] &&$getTotalHomepagePopups >= 2) {
			$json['error'] = $this->language->get('error_homepage_popup_total');
		}elseif (!oc_validate_length($post_info['title'], 1, 100)) {
			$json['error'] = $this->language->get('error_title');
		}elseif(empty($post_info['start_date']) || empty($post_info['end_date'])){
			$json['error'] = $this->language->get('error_date');
		}elseif($post_info['end_date'] < $post_info['start_date']){
			$json['error'] = $this->language->get('start_date_must_be_greater_than_end_date');
		}
		elseif(!oc_validate_url($post_info['link'])) {
			$json['error'] = $this->language->get('error_link');
		}elseif(empty($post_info['image_web']) || !is_file(DIR_IMAGE . html_entity_decode($post_info['image_web'], ENT_QUOTES, 'UTF-8'))){//validate image web
			$json['error'] = $this->language->get('error_image_web');
		}elseif (empty($post_info['image_mobile']) || !is_file(DIR_IMAGE . html_entity_decode($post_info['image_mobile'], ENT_QUOTES, 'UTF-8'))){
			$json['error'] = $this->language->get('error_image_mobile');
		}

		if (!$json) {
			if (!$post_info['homepage_popup_id']) {
				$json['homepage_popup_id'] = $this->model_catalog_homepage_popup->addHomepagePopup($post_info);
			} else {
				$this->model_catalog_homepage_popup->editHomepagePopup($post_info['homepage_popup_id'], $post_info);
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
		$this->load->language('catalog/homepage_popup');

		$json = [];

		if (isset($this->request->post['selected'])) {
			$selected = (array)$this->request->post['selected'];
		} else {
			$selected = [];
		}

		if (!$this->user->hasPermission('modify', 'catalog/homepage_popup')) {
			$json['error'] = $this->language->get('error_permission');
		}

		// Store
		$this->load->model('setting/store');

		foreach ($selected as $homepage_popup_id) {
			if ($this->config->get('config_account_id') == $homepage_popup_id) {
				$json['error'] = $this->language->get('error_account');
			}

			if ($this->config->get('config_checkout_id') == $homepage_popup_id) {
				$json['error'] = $this->language->get('error_checkout');
			}

			if ($this->config->get('config_affiliate_id') == $homepage_popup_id) {
				$json['error'] = $this->language->get('error_affiliate');
			}

			if ($this->config->get('config_return_id') == $homepage_popup_id) {
				$json['error'] = $this->language->get('error_return');
			}

			$store_total = $this->model_setting_store->getTotalStoresByHomepagePopupId($homepage_popup_id);

			if ($store_total) {
				$json['error'] = sprintf($this->language->get('error_store'), $store_total);
			}
		}

		if (!$json) {
			$this->load->model('catalog/homepage_popup');

			foreach ($selected as $homepage_popup_id) {
				$this->model_catalog_homepage_popup->deleteHomepagePopup($homepage_popup_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
