<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Module;

class PromotionManager extends \Opencart\System\Engine\Controller {
	protected function ensureSchema(): void {
		$this->load->model('extension/opencart/module/promotion_manager');
		$this->model_extension_opencart_module_promotion_manager->install();
	}

	public function index(): void {
		$this->ensureSchema();
		$this->load->language('extension/opencart/module/promotion_manager');
		$this->document->setTitle($this->language->get('heading_title'));

		$url = '';
		if (isset($this->request->get['sort'])) $url .= '&sort=' . $this->request->get['sort'];
		if (isset($this->request->get['order'])) $url .= '&order=' . $this->request->get['order'];
		if (isset($this->request->get['page'])) $url .= '&page=' . $this->request->get['page'];

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = ['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])];
		$data['breadcrumbs'][] = ['text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')];
		$data['breadcrumbs'][] = ['text' => $this->language->get('heading_title'), 'href' => $this->url->link('extension/opencart/module/promotion_manager', 'user_token=' . $this->session->data['user_token'] . $url)];

		$data['add'] = $this->url->link('extension/opencart/module/promotion_manager.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('extension/opencart/module/promotion_manager.delete', 'user_token=' . $this->session->data['user_token']);
		$data['list'] = $this->getList();
		$data['user_token'] = $this->session->data['user_token'];
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');
		$this->response->setOutput($this->load->view('extension/opencart/module/promotion_manager', $data));
	}

	public function list(): void {
		$this->load->language('extension/opencart/module/promotion_manager');
		$this->response->setOutput($this->getList());
	}

	protected function getList(): string {
		$sort = (string)($this->request->get['sort'] ?? 'name');
		$order = (string)($this->request->get['order'] ?? 'ASC');
		$page = (int)($this->request->get['page'] ?? 1);
		$url = '';
		if (isset($this->request->get['sort'])) $url .= '&sort=' . $this->request->get['sort'];
		if (isset($this->request->get['order'])) $url .= '&order=' . $this->request->get['order'];
		if (isset($this->request->get['page'])) $url .= '&page=' . $this->request->get['page'];

		$data['action'] = $this->url->link('extension/opencart/module/promotion_manager.list', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['promotions'] = [];

		$this->load->model('extension/opencart/module/promotion_manager');
		$limit = (int)$this->config->get('config_pagination_admin') ?: 20;
		$filter_data = ['sort' => $sort, 'order' => $order, 'start' => ($page - 1) * $limit, 'limit' => $limit];
		$results = $this->model_extension_opencart_module_promotion_manager->getPromotions($filter_data);

		foreach ($results as $result) {
			$data['promotions'][] = [
				'promotion_id' => $result['promotion_id'],
				'name'         => $result['name'],
				'sort_order'   => (int)($result['sort_order'] ?? 0),
				'date_start'   => date($this->language->get('date_format_short'), strtotime($result['date_start'])),
				'date_end'     => date($this->language->get('date_format_short'), strtotime($result['date_end'])),
				'status'       => $result['status'],
				'edit'         => $this->url->link('extension/opencart/module/promotion_manager.form', 'user_token=' . $this->session->data['user_token'] . '&promotion_id=' . $result['promotion_id'] . $url),
			];
		}

		$url = '';
		if (isset($this->request->get['sort'])) $url .= '&sort=' . $this->request->get['sort'];
		if (isset($this->request->get['order'])) $url .= '&order=' . $this->request->get['order'];
		$order_url = ($order === 'ASC') ? '&order=DESC' : '&order=ASC';
		$data['sort_name'] = $this->url->link('extension/opencart/module/promotion_manager.list', 'user_token=' . $this->session->data['user_token'] . '&sort=name' . $order_url . $url);
		$data['sort_sort_order'] = $this->url->link('extension/opencart/module/promotion_manager.list', 'user_token=' . $this->session->data['user_token'] . '&sort=sort_order' . $order_url . $url);
		$data['sort_date_start'] = $this->url->link('extension/opencart/module/promotion_manager.list', 'user_token=' . $this->session->data['user_token'] . '&sort=date_start' . $order_url . $url);
		$data['sort_date_end'] = $this->url->link('extension/opencart/module/promotion_manager.list', 'user_token=' . $this->session->data['user_token'] . '&sort=date_end' . $order_url . $url);

		$total = $this->model_extension_opencart_module_promotion_manager->getTotalPromotions();
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/opencart/module/promotion_manager.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}'),
		]);
		$data['results'] = sprintf($this->language->get('text_pagination'), $total ? (($page - 1) * $limit) + 1 : 0, min($page * $limit, $total), $total, ceil($total / $limit));
		$data['sort'] = $sort;
		$data['order'] = $order;
		return $this->load->view('extension/opencart/module/promotion_manager_list', $data);
	}

	public function form(): void {
		$this->ensureSchema();
		$this->load->language('extension/opencart/module/promotion_manager');
		$this->load->model('tool/image');
		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->addScript('view/javascript/ckeditor/ckeditor.js');
		$this->document->addScript('view/javascript/ckeditor/adapters/jquery.js');
		$data['placeholder'] = $this->model_tool_image->resize('no_image.png', $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));

		$url = '';
		if (isset($this->request->get['sort'])) $url .= '&sort=' . $this->request->get['sort'];
		if (isset($this->request->get['order'])) $url .= '&order=' . $this->request->get['order'];
		if (isset($this->request->get['page'])) $url .= '&page=' . $this->request->get['page'];

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = ['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])];
		$data['breadcrumbs'][] = ['text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')];
		$data['breadcrumbs'][] = ['text' => $this->language->get('heading_title'), 'href' => $this->url->link('extension/opencart/module/promotion_manager', 'user_token=' . $this->session->data['user_token'] . $url)];

		$data['save'] = $this->url->link('extension/opencart/module/promotion_manager.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('extension/opencart/module/promotion_manager', 'user_token=' . $this->session->data['user_token'] . $url);

		$promotion_id = (int)($this->request->get['promotion_id'] ?? 0);
		$data['promotion_id'] = $promotion_id;
		$promotion_info = [];

		if ($promotion_id) {
			$this->load->model('extension/opencart/module/promotion_manager');
			$promotion_info = $this->model_extension_opencart_module_promotion_manager->getPromotion($promotion_id);
		}

		$data['text_form'] = $promotion_id ? $this->language->get('text_edit') : $this->language->get('text_add');
		$data['name'] = $promotion_info['name'] ?? '';
		$data['description'] = (string)($promotion_info['description'] ?? '');
		$data['seo_url'] = (string)($promotion_info['seo_url'] ?? '');
		$data['sort_order'] = isset($promotion_info['sort_order']) ? (int)$promotion_info['sort_order'] : 0;
		$data['date_start'] = isset($promotion_info['date_start']) && $promotion_info['date_start'] !== '0000-00-00' ? $promotion_info['date_start'] : date('Y-m-d');
		$data['date_end'] = isset($promotion_info['date_end']) && $promotion_info['date_end'] !== '0000-00-00' ? $promotion_info['date_end'] : date('Y-m-d', strtotime('+1 month'));
		$data['status'] = isset($promotion_info['status']) ? (bool)$promotion_info['status'] : true;
		$data['prerequisite_any'] = isset($promotion_info['prerequisite_any']) ? (bool)$promotion_info['prerequisite_any'] : false;
		$data['prerequisite_any_qty'] = isset($promotion_info['prerequisite_any_qty']) ? (int)$promotion_info['prerequisite_any_qty'] : 0;
		$data['brand_any_qty'] = isset($promotion_info['brand_any_qty']) ? (int)$promotion_info['brand_any_qty'] : 0;
		$data['category_any_qty'] = isset($promotion_info['category_any_qty']) ? (int)$promotion_info['category_any_qty'] : 0;
		$data['minimum_total'] = isset($promotion_info['minimum_total']) ? (float)$promotion_info['minimum_total'] : 0;

		$data['thumb_banner'] = (string)($promotion_info['thumb_banner'] ?? '');
		$data['landing_banner_web'] = (string)($promotion_info['landing_banner_web'] ?? '');
		$data['landing_banner_mobile'] = (string)($promotion_info['landing_banner_mobile'] ?? '');

		if ($data['thumb_banner'] !== '' && is_file(DIR_IMAGE . html_entity_decode($data['thumb_banner'], ENT_QUOTES, 'UTF-8'))) {
			$data['preview_thumb_banner'] = $this->model_tool_image->resize($data['thumb_banner'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		} else {
			$data['preview_thumb_banner'] = $data['placeholder'];
		}
		if ($data['landing_banner_web'] !== '' && is_file(DIR_IMAGE . html_entity_decode($data['landing_banner_web'], ENT_QUOTES, 'UTF-8'))) {
			$data['preview_landing_banner_web'] = $this->model_tool_image->resize($data['landing_banner_web'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		} else {
			$data['preview_landing_banner_web'] = $data['placeholder'];
		}
		if ($data['landing_banner_mobile'] !== '' && is_file(DIR_IMAGE . html_entity_decode($data['landing_banner_mobile'], ENT_QUOTES, 'UTF-8'))) {
			$data['preview_landing_banner_mobile'] = $this->model_tool_image->resize($data['landing_banner_mobile'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		} else {
			$data['preview_landing_banner_mobile'] = $data['placeholder'];
		}

		$data['promotion_prerequisites'] = [];
		$data['promotion_freebies'] = [];
		$data['promotion_manufacturers'] = [];
		$data['promotion_categories'] = [];
		$data['promotion_exclude_products'] = [];
		$data['promotion_exclude_categories'] = [];

		if ($promotion_id) {
			$this->load->model('extension/opencart/module/promotion_manager');
			$this->load->model('catalog/product');
			$this->load->model('catalog/manufacturer');
			$this->load->model('catalog/category');
			$prereqs = $this->model_extension_opencart_module_promotion_manager->getPrerequisites($promotion_id);
			foreach ($prereqs as $p) {
				$prod = $this->model_catalog_product->getProduct($p['product_id']);
				$data['promotion_prerequisites'][] = [
					'product_id' => $p['product_id'],
					'name'       => $prod ? $prod['name'] : '',
					'quantity'   => (int)$p['quantity'],
				];
			}
			$freebies = $this->model_extension_opencart_module_promotion_manager->getFreebies($promotion_id);
			foreach ($freebies as $f) {
				$prod = $this->model_catalog_product->getProduct($f['product_id']);
				$data['promotion_freebies'][] = [
					'product_id' => $f['product_id'],
					'name'       => $prod ? $prod['name'] : '',
				];
			}
			$manufacturers = $this->model_extension_opencart_module_promotion_manager->getManufacturers($promotion_id);
			foreach ($manufacturers as $m) {
				$manu = $this->model_catalog_manufacturer->getManufacturer($m['manufacturer_id']);
				$data['promotion_manufacturers'][] = [
					'manufacturer_id' => $m['manufacturer_id'],
					'name'            => $manu ? $manu['name'] : '',
				];
			}
			$categories = $this->model_extension_opencart_module_promotion_manager->getCategories($promotion_id);
			foreach ($categories as $c) {
				$cat = $this->model_catalog_category->getCategory($c['category_id']);
				$data['promotion_categories'][] = [
					'category_id' => $c['category_id'],
					'name'        => $cat ? $cat['name'] : '',
				];
			}
			$exclude_products = $this->model_extension_opencart_module_promotion_manager->getExcludeProducts($promotion_id);
			foreach ($exclude_products as $ep) {
				$prod = $this->model_catalog_product->getProduct($ep['product_id']);
				$data['promotion_exclude_products'][] = [
					'product_id' => $ep['product_id'],
					'name'       => $prod ? $prod['name'] : '',
				];
			}
			$exclude_categories = $this->model_extension_opencart_module_promotion_manager->getExcludeCategories($promotion_id);
			foreach ($exclude_categories as $ec) {
				$cat = $this->model_catalog_category->getCategory($ec['category_id']);
				$data['promotion_exclude_categories'][] = [
					'category_id' => $ec['category_id'],
					'name'        => $cat ? $cat['name'] : '',
				];
			}
		}

		$data['user_token'] = $this->session->data['user_token'];
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');
		$this->response->setOutput($this->load->view('extension/opencart/module/promotion_manager_form', $data));
	}

	public function save(): void {
		$this->ensureSchema();
		$this->load->language('extension/opencart/module/promotion_manager');
		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/opencart/module/promotion_manager')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$name = trim((string)($this->request->post['name'] ?? ''));
		if (!oc_validate_length($name, 1, 255)) {
			$json['error']['name'] = $this->language->get('error_name');
		}

		$date_start = (string)($this->request->post['date_start'] ?? '');
		$date_end = (string)($this->request->post['date_end'] ?? '');
		if (!$date_start) $json['error']['date_start'] = $this->language->get('error_date');
		if (!$date_end) $json['error']['date_end'] = $this->language->get('error_date');

		$seo_url = trim((string)($this->request->post['seo_url'] ?? ''));
		if ($seo_url !== '' && !oc_validate_length($seo_url, 1, 255)) {
			$json['error']['seo_url'] = $this->language->get('error_seo_url');
		} elseif ($seo_url !== '' && !oc_validate_path($seo_url)) {
			$json['error']['seo_url'] = $this->language->get('error_seo_url');
		}

		$minimum_total_input = $this->request->post['minimum_total'] ?? 0;
		if ($minimum_total_input !== '' && !is_numeric($minimum_total_input)) {
			$json['error']['minimum_total'] = $this->language->get('error_minimum_total');
		}

		$promotion_prerequisite = [];
		if (!empty($this->request->post['promotion_prerequisite']) && is_array($this->request->post['promotion_prerequisite'])) {
			foreach ($this->request->post['promotion_prerequisite'] as $row) {
				$qty = (int)($row['quantity'] ?? 1);
				if ($qty < 1) $qty = 1;
				$promotion_prerequisite[] = ['product_id' => (int)($row['product_id'] ?? 0), 'quantity' => $qty];
			}
		}
		$promotion_freebie = [];
		if (!empty($this->request->post['promotion_freebie']) && is_array($this->request->post['promotion_freebie'])) {
			foreach ($this->request->post['promotion_freebie'] as $product_id) {
				$promotion_freebie[] = (int)$product_id;
			}
		}
		$promotion_manufacturer = [];
		if (!empty($this->request->post['promotion_manufacturer']) && is_array($this->request->post['promotion_manufacturer'])) {
			foreach ($this->request->post['promotion_manufacturer'] as $manufacturer_id) {
				$promotion_manufacturer[] = (int)$manufacturer_id;
			}
		}
		$promotion_category = [];
		if (!empty($this->request->post['promotion_category']) && is_array($this->request->post['promotion_category'])) {
			foreach ($this->request->post['promotion_category'] as $category_id) {
				$promotion_category[] = (int)$category_id;
			}
		}
		$promotion_exclude_product = [];
		if (!empty($this->request->post['promotion_exclude_product']) && is_array($this->request->post['promotion_exclude_product'])) {
			foreach ($this->request->post['promotion_exclude_product'] as $product_id) {
				$promotion_exclude_product[] = (int)$product_id;
			}
		}
		$promotion_exclude_category = [];
		if (!empty($this->request->post['promotion_exclude_category']) && is_array($this->request->post['promotion_exclude_category'])) {
			foreach ($this->request->post['promotion_exclude_category'] as $category_id) {
				$promotion_exclude_category[] = (int)$category_id;
			}
		}

		if (!$json) {
			$this->load->model('extension/opencart/module/promotion_manager');
			$post = [
				'name'                    => $name,
				'description'             => trim((string)($this->request->post['description'] ?? '')),
				'seo_url'                 => $seo_url,
				'sort_order'              => max(0, (int)($this->request->post['sort_order'] ?? 0)),
				'date_start'              => $date_start,
				'date_end'                => $date_end,
				'status'                  => (int)($this->request->post['status'] ?? 1),
				'prerequisite_any'        => !empty($this->request->post['prerequisite_any']),
				'prerequisite_any_qty'    => max(0, (int)($this->request->post['prerequisite_any_qty'] ?? 0)),
				'brand_any_qty'           => max(0, (int)($this->request->post['brand_any_qty'] ?? 0)),
				'category_any_qty'        => max(0, (int)($this->request->post['category_any_qty'] ?? 0)),
				'minimum_total'           => max(0, (float)($this->request->post['minimum_total'] ?? 0)),
				'thumb_banner'            => trim((string)($this->request->post['thumb_banner'] ?? '')),
				'landing_banner_web'      => trim((string)($this->request->post['landing_banner_web'] ?? '')),
				'landing_banner_mobile'   => trim((string)($this->request->post['landing_banner_mobile'] ?? '')),
				'promotion_prerequisite'  => $promotion_prerequisite,
				'promotion_freebie'       => $promotion_freebie,
				'promotion_manufacturer'    => $promotion_manufacturer,
				'promotion_category'        => $promotion_category,
				'promotion_exclude_product' => $promotion_exclude_product,
				'promotion_exclude_category'=> $promotion_exclude_category,
			];
			$promotion_id = (int)($this->request->post['promotion_id'] ?? 0);
			if (!$promotion_id) {
				$json['promotion_id'] = $this->model_extension_opencart_module_promotion_manager->addPromotion($post);
			} else {
				$post['promotion_id'] = $promotion_id;
				$this->model_extension_opencart_module_promotion_manager->editPromotion($promotion_id, $post);
			}
			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function delete(): void {
		$this->load->language('extension/opencart/module/promotion_manager');
		$json = [];
		$selected = (array)($this->request->post['selected'] ?? []);

		if (!$this->user->hasPermission('modify', 'extension/opencart/module/promotion_manager')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('extension/opencart/module/promotion_manager');
			foreach ($selected as $promotion_id) {
				$this->model_extension_opencart_module_promotion_manager->deletePromotion((int)$promotion_id);
			}
			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function install(): void {
		$this->load->model('extension/opencart/module/promotion_manager');
		$this->model_extension_opencart_module_promotion_manager->install();
		$this->load->model('user/user_group');
		$this->model_user_user_group->addPermission(1, 'access', 'extension/opencart/module/promotion_manager');
		$this->model_user_user_group->addPermission(1, 'modify', 'extension/opencart/module/promotion_manager');
	}

	public function uninstall(): void {
		$this->load->model('extension/opencart/module/promotion_manager');
		$this->model_extension_opencart_module_promotion_manager->uninstall();
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('promotion_manager_cart_add');
		$this->model_setting_event->deleteEventByCode('promotion_manager_cart_edit');
		$this->model_setting_event->deleteEventByCode('promotion_manager_cart_remove');
		$this->model_setting_event->deleteEventByCode('promotion_manager_cart_index');
		$this->model_setting_event->deleteEventByCode('promotion_manager_common_cart');
		$this->model_setting_event->deleteEventByCode('promotion_manager_cart_edit_before');
	}
}
