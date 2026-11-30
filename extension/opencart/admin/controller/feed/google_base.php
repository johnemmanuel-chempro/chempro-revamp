<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Feed;
/**
 * Class IP
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Feed
 */
class GoogleBase extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/feed/google_base');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['google_base_heading_title'] = $this->language->get('heading_title');

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=feed')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_feed'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=feed')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/opencart/feed/google_base', 'user_token=' . $this->session->data['user_token'])
		];

		$data['feed_google_base_status'] = $this->config->get('feed_google_base_status');

		$data['user_token'] = $this->session->data['user_token'];

		$data['data_feed'] = HTTP_CATALOG . 'index.php?route=extension/opencart/feed/google_base';

		$data['save'] = $this->url->link('extension/opencart/feed/google_base.save', 'user_token=' . $this->session->data['user_token']);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=feed');

		$this->load->model('extension/opencart/feed/google_base');

		$data['total_google_base_categories'] = $this->model_extension_opencart_feed_google_base->getTotalGoogleBaseCategories();
		$data['text_total_categories'] = sprintf($this->language->get('text_total_categories'), $data['total_google_base_categories']);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/feed/google_base', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/opencart/feed/google_base');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/opencart/feed/google_base')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			// Setting
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('feed_google_base', $this->request->post, 0);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Install
	 *
	 * @return void
	 */
	public function install(): void {
		$this->load->language('extension/opencart/feed/google_base');
		if ($this->user->hasPermission('modify', 'extension/google_base')) {
			$this->load->model('extension/opencart/feed/google_base');

			$this->model_extension_opencart_feed_google_base->install();
		}
	}

	/**
	 * Uninstall
	 *
	 * @return void
	 */
	public function uninstall(): void {
		if ($this->user->hasPermission('modify', 'extension/google_base')) {
			$this->load->model('extension/opencart/feed/google_base');

			$this->model_extension_opencart_feed_google_base->uninstall();
		}
	}

	public function import(): void {
		$this->load->language('extension/opencart/feed/google_base');
	
		$json = [];
	
		if (!$this->user->hasPermission('modify', 'extension/opencart/feed/google_base')) {
			$json['error'] = $this->language->get('error_permission');
		}
	
		if (!$json) {
			if (
				!empty($this->request->files['file']['name']) &&
				is_uploaded_file($this->request->files['file']['tmp_name'])
			) {
				// Request::clean() casts file error to string ("0"), so compare as int
				$upload_error = (int)$this->request->files['file']['error'];

				if ($upload_error !== UPLOAD_ERR_OK) {
					$json['error'] = $this->language->get('error_upload_' . $upload_error);

					if ($json['error'] === 'error_upload_' . $upload_error) {
						$json['error'] = $this->language->get('error_upload');
					}
				} else {
					$filename = basename(
						html_entity_decode($this->request->files['file']['name'], ENT_QUOTES, 'UTF-8')
					);

					if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'txt') {
						$json['error'] = $this->language->get('error_filetype');
					}
				}
			} else {
				$json['error'] = $this->language->get('error_upload');
			}
		}
	
		if (!$json) {
			$this->load->model('extension/opencart/feed/google_base');
	
			$content = file_get_contents($this->request->files['file']['tmp_name']);
	
			$this->model_extension_opencart_feed_google_base->import($content);

			$total = $this->model_extension_opencart_feed_google_base->getTotalGoogleBaseCategories();
	
			$json['success'] = $this->language->get('text_success');
			$json['total'] = $total;
			$json['text_total_categories'] = sprintf($this->language->get('text_total_categories'), $total);
		}
	
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function category(): void {
		$this->load->language('extension/opencart/feed/google_base');
		$this->load->model('extension/opencart/feed/google_base');
	
		$page = (int)($this->request->get['page'] ?? 1);
		$limit = 10;
	
		$data['google_base_categories'] = [];
	
		$results = $this->model_extension_opencart_feed_google_base->getCategories(
			($page - 1) * $limit,
			$limit
		);
	
		foreach ($results as $result) {
			$data['google_base_categories'][] = [
				'google_base_category_id' => $result['google_base_category_id'],
				'google_base_category'    => $result['google_base_category'],
				'category_id'             => $result['category_id'],
				'category'                => $result['category']
			];
		}
	
		$category_total = $this->model_extension_opencart_feed_google_base->getTotalCategories();

		$limit = (int)$limit;
		$page  = (int)$page;

		// calculate start
		$start = ($page - 1) * $limit;

		// NEW pagination (OC4)
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $category_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link(
				'extension/opencart/feed/google_base.category',
				'user_token=' . $this->session->data['user_token'] . '&page={page}'
			)
		]);

		// results text (same logic, OC4 safe)
		$data['results'] = sprintf(
			$this->language->get('text_pagination'),
			($category_total) ? $start + 1 : 0,
			((($start + $limit) > $category_total) ? $category_total : ($start + $limit)),
			$category_total,
			ceil($category_total / $limit)
		);
	
		$this->response->setOutput(
			$this->load->view('extension/opencart/feed/google_base_category', $data)
		);
	}

	public function addCategory(): void {
		$this->load->language('extension/opencart/feed/google_base');
	
		$json = [];
	
		if (!$this->user->hasPermission('modify', 'extension/opencart/feed/google_base')) {
			$json['error'] = $this->language->get('error_permission');
		} elseif (
			!empty($this->request->post['google_base_category_id']) &&
			!empty($this->request->post['category_id'])
		) {
			$this->load->model('extension/opencart/feed/google_base');
			$this->model_extension_opencart_feed_google_base->addCategory($this->request->post);
	
			$json['success'] = $this->language->get('text_success');
		}
	
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function removeCategory(): void {
		$this->load->language('extension/opencart/feed/google_base');
	
		$json = [];
	
		if (!$this->user->hasPermission('modify', 'extension/opencart/feed/google_base')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$this->load->model('extension/opencart/feed/google_base');
			$this->model_extension_opencart_feed_google_base->deleteCategory(
				(int)$this->request->post['category_id']
			);
	
			$json['success'] = $this->language->get('text_success');
		}
	
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function autocomplete(): void {
		$json = [];
	
		if (!empty($this->request->get['filter_name'])) {
			$this->load->model('extension/opencart/feed/google_base');
	
			$filter_data = [
				'filter_name' => html_entity_decode(
					$this->request->get['filter_name'],
					ENT_QUOTES,
					'UTF-8'
				),
				'start' => 0,
				'limit' => 5
			];
	
			$results = $this->model_extension_opencart_feed_google_base->getGoogleBaseCategories($filter_data);
	
			foreach ($results as $result) {
				$json[] = [
					'google_base_category_id' => $result['google_base_category_id'],
					'name' => strip_tags(
						html_entity_decode($result['name'], ENT_QUOTES, 'UTF-8')
					)
				];
			}
		}
	
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	
}
