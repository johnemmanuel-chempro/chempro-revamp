<?php
namespace Opencart\Admin\Controller\Cms;
/**
 * CMS blog authors (articles use `article.author_id`).
 */
class Author extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('cms/author');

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
			'href' => $this->url->link('cms/author', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['add'] = $this->url->link('cms/author.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('cms/author.delete', 'user_token=' . $this->session->data['user_token']);

		$data['list'] = $this->getList();

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('cms/author', $data));
	}

	public function list(): void {
		$this->load->language('cms/author');

		$this->response->setOutput($this->getList());
	}

	public function getList(): string {
		if (isset($this->request->get['sort'])) {
			$sort = (string)$this->request->get['sort'];
		} else {
			$sort = 'ca.sort_order';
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

		$data['action'] = $this->url->link('cms/author.list', 'user_token=' . $this->session->data['user_token'] . $url);

		$data['authors'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' => $this->config->get('config_pagination_admin')
		];

		$this->load->model('cms/author');

		$results = $this->model_cms_author->getAuthors($filter_data);

		foreach ($results as $result) {
			$data['authors'][] = [
				'edit' => $this->url->link('cms/author.form', 'user_token=' . $this->session->data['user_token'] . '&cms_author_id=' . $result['cms_author_id'] . $url)
			] + $result;
		}

		$url = '';

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_name'] = $this->url->link('cms/author.list', 'user_token=' . $this->session->data['user_token'] . '&sort=ca.name' . $url);
		$data['sort_sort_order'] = $this->url->link('cms/author.list', 'user_token=' . $this->session->data['user_token'] . '&sort=ca.sort_order' . $url);

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$author_total = $this->model_cms_author->getTotalAuthors();

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $author_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('cms/author.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($author_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($author_total - $this->config->get('config_pagination_admin'))) ? $author_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $author_total, ceil($author_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('cms/author_list', $data);
	}

	public function form(): void {
		$this->load->language('cms/author');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->document->addScript('view/javascript/ckeditor/ckeditor.js');
		$this->document->addScript('view/javascript/ckeditor/adapters/jquery.js');

		$data['text_form'] = !isset($this->request->get['cms_author_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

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
			'href' => $this->url->link('cms/author', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['save'] = $this->url->link('cms/author.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('cms/author', 'user_token=' . $this->session->data['user_token'] . $url);

		if (isset($this->request->get['cms_author_id'])) {
			$this->load->model('cms/author');

			$author_info = $this->model_cms_author->getAuthor((int)$this->request->get['cms_author_id']);
		}

		$this->load->model('tool/image');
		$this->load->model('localisation/language');
		$this->load->model('setting/store');
		$this->load->model('design/seo_url');

		$data['placeholder'] = $this->model_tool_image->resize('no_image.png', $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		$data['ckeditor'] = $this->config->get('config_language_admin');
		$data['languages'] = $this->model_localisation_language->getLanguages();

		$data['stores'] = [];
		$data['stores'][] = [
			'store_id' => 0,
			'name'     => $this->language->get('text_default')
		];

		$stores = $this->model_setting_store->getStores();

		foreach ($stores as $store) {
			$data['stores'][] = $store;
		}

		if (!empty($author_info)) {
			$data['name'] = $author_info['name'];
			$data['excerpt'] = $author_info['excerpt'] ?? '';
			$data['description'] = $author_info['description'] ?? '';
			$data['image'] = $author_info['image'] ?? '';
			$data['sort_order'] = (int)$author_info['sort_order'];
			$data['status'] = (bool)$author_info['status'];
			$data['cms_author_id'] = (int)$author_info['cms_author_id'];
			$data['author_seo_url'] = $this->model_design_seo_url->getSeoUrlsByKeyValue('cms_author_id', $data['cms_author_id']);

			if ($data['image'] && is_file(DIR_IMAGE . html_entity_decode($data['image'], ENT_QUOTES, 'UTF-8'))) {
				$data['thumb'] = $this->model_tool_image->resize($data['image'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
			} else {
				$data['thumb'] = $data['placeholder'];
			}
		} else {
			$data['name'] = '';
			$data['excerpt'] = '';
			$data['description'] = '';
			$data['image'] = '';
			$data['thumb'] = $data['placeholder'];
			$data['sort_order'] = 0;
			$data['status'] = true;
			$data['cms_author_id'] = 0;
			$data['author_seo_url'] = [];
		}

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('cms/author_form', $data));
	}

	public function save(): void {
		$this->load->language('cms/author');

		$json = [];

		if (!$this->user->hasPermission('modify', 'cms/author')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$required = [
			'cms_author_id'  => 0,
			'name'           => '',
			'excerpt'        => '',
			'description'    => '',
			'image'          => '',
			'sort_order'     => 0,
			'status'         => 0,
			'author_seo_url' => []
		];

		$post_info = $this->request->post + $required;

		if (!oc_validate_length((string)$post_info['name'], 3, 64)) {
			$json['error']['name'] = $this->language->get('error_name');
		}

		$this->load->model('cms/author');
		$this->load->model('design/seo_url');

		if (!isset($json['error']['name']) && $this->model_cms_author->nameExists((string)$post_info['name'], (int)$post_info['cms_author_id'])) {
			$json['error']['name'] = $this->language->get('error_name_exists');
		}

		if ($post_info['author_seo_url']) {
			foreach ($post_info['author_seo_url'] as $store_id => $language) {
				foreach ($language as $language_id => $keyword) {
					if (!oc_validate_length((string)$keyword, 1, 64)) {
						$json['error']['keyword_' . (int)$store_id . '_' . (int)$language_id] = $this->language->get('error_keyword');
					}

					if (!oc_validate_path((string)$keyword)) {
						$json['error']['keyword_' . (int)$store_id . '_' . (int)$language_id] = $this->language->get('error_keyword_character');
					}

					$seo_url_info = $this->model_design_seo_url->getSeoUrlByKeyword((string)$keyword, (int)$store_id);

					if ($seo_url_info && (!(int)$post_info['cms_author_id'] || $seo_url_info['key'] != 'cms_author_id' || $seo_url_info['value'] != (int)$post_info['cms_author_id'])) {
						$json['error']['keyword_' . (int)$store_id . '_' . (int)$language_id] = $this->language->get('error_keyword_exists');
					}
				}
			}
		}

		if (isset($json['error']) && !isset($json['error']['warning'])) {
			$json['error']['warning'] = $this->language->get('error_warning');
		}

		if (!$json) {
			if (!(int)$post_info['cms_author_id']) {
				$post_info['cms_author_id'] = $this->model_cms_author->addAuthor($post_info);
				$json['cms_author_id'] = $post_info['cms_author_id'];
			} else {
				$this->model_cms_author->editAuthor((int)$post_info['cms_author_id'], $post_info);
			}

			$this->model_design_seo_url->deleteSeoUrlsByKeyValue('cms_author_id', (string)(int)$post_info['cms_author_id']);

			foreach ($post_info['author_seo_url'] as $store_id => $language) {
				foreach ($language as $language_id => $keyword) {
					if ($keyword) {
						$this->model_design_seo_url->addSeoUrl('cms_author_id', (string)(int)$post_info['cms_author_id'], (string)$keyword, (int)$store_id, (int)$language_id);
					}
				}
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function delete(): void {
		$this->load->language('cms/author');

		$json = [];

		if (isset($this->request->post['selected'])) {
			$selected = (array)$this->request->post['selected'];
		} else {
			$selected = [];
		}

		if (!$this->user->hasPermission('modify', 'cms/author')) {
			$json['error'] = $this->language->get('error_permission');
		}

		$this->load->model('cms/author');

		if (!isset($json['error'])) {
			foreach ($selected as $cms_author_id) {
				if ($this->model_cms_author->getTotalArticlesByAuthorId((int)$cms_author_id) > 0) {
					$json['error'] = $this->language->get('error_article');

					break;
				}
			}
		}

		if (!isset($json['error'])) {
			$this->load->model('design/seo_url');

			foreach ($selected as $cms_author_id) {
				$this->model_cms_author->deleteAuthor((int)$cms_author_id);
				$this->model_design_seo_url->deleteSeoUrlsByKeyValue('cms_author_id', (string)(int)$cms_author_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
