<?php
namespace Opencart\Admin\Controller\Catalog;
/**
 * Class Manufacturer
 *
 * Can be loaded using $this->load->controller('catalog/manufacturer');
 *
 * @package Opencart\Admin\Controller\Catalog
 */
class Manufacturer extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('catalog/manufacturer');

		$this->document->setTitle($this->language->get('heading_title'));

		if (isset($this->request->get['filter_name'])) {
			$filter_name = (string)$this->request->get['filter_name'];
		} else {
			$filter_name = '';
		}

		$url = '';

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
		}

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
			'href' => $this->url->link('catalog/manufacturer', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['add'] = $this->url->link('catalog/manufacturer.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('catalog/manufacturer.delete', 'user_token=' . $this->session->data['user_token']);

		$data['list'] = $this->load->controller('catalog/manufacturer.getList');

		$data['filter_name'] = $filter_name;

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/manufacturer', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('catalog/manufacturer');

		$this->response->setOutput($this->load->controller('catalog/manufacturer.getList'));
	}

	/**
	 * Get List
	 *
	 * @return string
	 */
	public function getList(): string {
		if (isset($this->request->get['filter_name'])) {
			$filter_name = (string)$this->request->get['filter_name'];
		} else {
			$filter_name = '';
		}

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

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['action'] = $this->url->link('catalog/manufacturer.list', 'user_token=' . $this->session->data['user_token'] . $url);

		// Manufacturer
		$data['manufacturers'] = [];

		$filter_data = [
			'filter_name' => $filter_name,
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' => $this->config->get('config_pagination_admin')
		];

		// Image
		$this->load->model('tool/image');

		$this->load->model('catalog/manufacturer');

		$results = $this->model_catalog_manufacturer->getManufacturers($filter_data);

		foreach ($results as $result) {
			$image = $result['image'] && is_file(DIR_IMAGE . html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'))
				? $result['image']
				: 'no_image.png';

			$data['manufacturers'][] = [
				'image' => $this->model_tool_image->resize($image, 40, 40),
				'edit'  => $this->url->link('catalog/manufacturer.form', 'user_token=' . $this->session->data['user_token'] . '&manufacturer_id=' . $result['manufacturer_id'] . $url),
			] + $result;
		}

		$url = '';

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
		}

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_name'] = $this->url->link('catalog/manufacturer.list', 'user_token=' . $this->session->data['user_token'] . '&sort=name' . $url);
		$data['sort_sort_order'] = $this->url->link('catalog/manufacturer.list', 'user_token=' . $this->session->data['user_token'] . '&sort=sort_order' . $url);

		$url = '';

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$manufacturer_total = $this->model_catalog_manufacturer->getTotalManufacturers($filter_data);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $manufacturer_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('catalog/manufacturer.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($manufacturer_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($manufacturer_total - $this->config->get('config_pagination_admin'))) ? $manufacturer_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $manufacturer_total, ceil($manufacturer_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('catalog/manufacturer_list', $data);
	}

	/**
	 * Form
	 *
	 * @return void
	 */
	public function form(): void {
		$this->load->language('catalog/manufacturer');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['text_form'] = !isset($this->request->get['manufacturer_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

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
			'href' => $this->url->link('catalog/manufacturer', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['save'] = $this->url->link('catalog/manufacturer.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('catalog/manufacturer', 'user_token=' . $this->session->data['user_token'] . $url);

		if (isset($this->request->get['manufacturer_id'])) {
			$this->load->model('catalog/manufacturer');

			$manufacturer_info = $this->model_catalog_manufacturer->getManufacturer((int)$this->request->get['manufacturer_id']);
		}

		if (!empty($manufacturer_info)) {
			$data['manufacturer_id'] = $manufacturer_info['manufacturer_id'];
		} else {
			$data['manufacturer_id'] = 0;
		}

		if (!empty($manufacturer_info)) {
			$data['name'] = $manufacturer_info['name'];
		} else {
			$data['name'] = '';
		}

		// Store
		$data['stores'] = [];

		$data['stores'][] = [
			'store_id' => 0,
			'name'     => $this->language->get('text_default')
		];

		$this->load->model('setting/store');

		$results = $this->model_setting_store->getStores();

		foreach ($results as $result) {
			$data['stores'][] = $result;
		}

		if (!empty($manufacturer_info)) {
			$data['manufacturer_store'] = $this->model_catalog_manufacturer->getStores($manufacturer_info['manufacturer_id']);
		} else {
			$data['manufacturer_store'] = [0];
		}

		// Image
		if (!empty($manufacturer_info)) {
			$data['image'] = $manufacturer_info['image'];
		} else {
			$data['image'] = '';
		}

		$this->load->model('tool/image');

		$data['placeholder'] = $this->model_tool_image->resize('no_image.png', $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));

		if ($data['image'] && is_file(DIR_IMAGE . html_entity_decode($data['image'], ENT_QUOTES, 'UTF-8'))) {
			$data['thumb'] = $this->model_tool_image->resize($data['image'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		} else {
			$data['thumb'] = $data['placeholder'];
		}

		// Banner Web
		if (!empty($manufacturer_info)) {
			$data['banner_web'] = $manufacturer_info['banner_web'] ?? '';
		} else {
			$data['banner_web'] = '';
		}

		if ($data['banner_web'] && is_file(DIR_IMAGE . html_entity_decode($data['banner_web'], ENT_QUOTES, 'UTF-8'))) {
			$data['thumb_banner_web'] = $this->model_tool_image->resize($data['banner_web'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		} else {
			$data['thumb_banner_web'] = $data['placeholder'];
		}

		// Banner Mobile
		if (!empty($manufacturer_info)) {
			$data['banner_mobile'] = $manufacturer_info['banner_mobile'] ?? '';
		} else {
			$data['banner_mobile'] = '';
		}

		if ($data['banner_mobile'] && is_file(DIR_IMAGE . html_entity_decode($data['banner_mobile'], ENT_QUOTES, 'UTF-8'))) {
			$data['thumb_banner_mobile'] = $this->model_tool_image->resize($data['banner_mobile'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		} else {
			$data['thumb_banner_mobile'] = $data['placeholder'];
		}

		if (!empty($manufacturer_info)) {
			$data['sort_order'] = $manufacturer_info['sort_order'];
		} else {
			$data['sort_order'] = '';
		}

		// Language
		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		// SEO
		if (!empty($manufacturer_info)) {
			$this->load->model('design/seo_url');

			$data['manufacturer_seo_url'] = $this->model_design_seo_url->getSeoUrlsByKeyValue('manufacturer_id', $manufacturer_info['manufacturer_id']);
		} else {
			$data['manufacturer_seo_url'] = [];
		}

		// Layout
		$this->load->model('design/layout');

		$data['layouts'] = $this->model_design_layout->getLayouts();

		if (!empty($manufacturer_info)) {
			$data['manufacturer_layout'] = $this->model_catalog_manufacturer->getLayouts($manufacturer_info['manufacturer_id']);
		} else {
			$data['manufacturer_layout'] = [];
		}

		$data['user_token'] = $this->session->data['user_token'];

		// SEO Package - snippets
		$this->load->language('catalog/product');
		$this->load->language('catalog/manufacturer');

		$data['seo_multistore_active'] = $this->config->get('mlseo_multistore');
		$data['seo_enabled'] = $this->config->get('mlseo_enabled');

		if ($data['seo_enabled']) {
			if (version_compare(VERSION, '4', '>=')) {
				$this->load->model('extension/complete_seo/catalog/seo_package');
				$modelSeoPackage = $this->model_extension_complete_seo_catalog_seo_package;
			} else {
				$this->load->model('catalog/seo_package');
				$modelSeoPackage = $this->model_catalog_seo_package;
			}

			// Load SEO manufacturer descriptions (seo_h1, seo_h2, seo_h3, meta_title, etc.)
			if (isset($this->request->post['seo_manufacturer_description'])) {
				$data['seo_manufacturer_description'] = $this->request->post['seo_manufacturer_description'];
			} elseif (isset($this->request->get['manufacturer_id'])) {
				$data['seo_manufacturer_description'] = $modelSeoPackage->getSeoDescriptions('manufacturer', $this->request->get['manufacturer_id']);
			} else {
				$data['seo_manufacturer_description'] = array();
			}

			if (isset($this->request->post['meta_robots'])) {
				$data['meta_robots'] = $this->request->post['meta_robots'];
			} elseif (!empty($manufacturer_info['meta_robots'])) {
				$data['meta_robots'] = $manufacturer_info['meta_robots'];
			} else {
				$data['meta_robots'] = '';
			}

			unset($this->session->data['gkd_seorand']);

			foreach ($data['languages'] as $k => $language) {
				if (version_compare(VERSION, '2.2', '>=')) {
					$data['languages'][$k]['image'] = 'language/'.$language['code'].'/'.$language['code'].'.png';
				} else {
					$data['languages'][$k]['image'] = 'view/image/flags/'. $language['image'];
				}
			}

			if (version_compare(VERSION, '4', '>=')) {
				$this->load->model('extension/complete_seo/tool/gkd_lib');
				$gkdLib = $this->model_extension_complete_seo_tool_gkd_lib;
				$tplVer = '_v4';
			} else {
				$this->load->model('tool/gkd_lib');
				$gkdLib = $this->model_tool_gkd_lib;
				$tplVer = '';
			}

			$data['item_type'] = 'manufacturer';
			$data['seo_package_tab'] = $gkdLib->fetch('module/complete_seo_inc'.$tplVer, $data, 'seo_tab');
			$data['seo_package_snippet_robots'] = $gkdLib->fetch('module/complete_seo_inc'.$tplVer, $data, 'snippet_robots');
			$data['seo_package_snippet_metas'] = $gkdLib->fetch('module/complete_seo_inc'.$tplVer, $data, 'snippet_metas', 'all');
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/manufacturer_form', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('catalog/manufacturer');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/manufacturer')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$required = [
			'manufacturer_id'      => 0,
			'name'                 => '',
			'banner_web'           => '',
			'banner_mobile'        => '',
			'manufacturer_seo_url' => []
		];

		$post_info = $this->request->post + $required;

		if (!oc_validate_length($post_info['name'], 1, 64)) {
			$json['error']['name'] = $this->language->get('error_name');
		}

		// SEO
		// When mlseo is enabled, the URL field is disabled (_disabled suffix) so manufacturer_seo_url won't be in POST (or will be empty).
		// Generate it via SEO Package instead.
		if ((empty($post_info['manufacturer_seo_url']) || !isset($post_info['manufacturer_seo_url'])) && $this->config->get('mlseo_enabled')) {
			if (version_compare(VERSION, '4', '>=')) {
				$this->load->model('extension/complete_seo/catalog/seo_package');
				$modelSeoPackage = $this->model_extension_complete_seo_catalog_seo_package;

				$manufacturer_id = isset($post_info['manufacturer_id']) ? $post_info['manufacturer_id'] : 0;

				$currentKeywordsQuery = $this->db->query("SELECT * FROM " . DB_PREFIX . "seo_url WHERE `key` = 'manufacturer_id' AND `value` = '" . (int)$manufacturer_id . "'")->rows;
				$this->{'db'}->query("DELETE FROM " . DB_PREFIX . "seo_url WHERE `key` = 'manufacturer_id' AND `value` = '" . (int)$manufacturer_id . "'");

				$currentKeywords = array();

				foreach ($currentKeywordsQuery as $curKeyword) {
					$currentKeywords[(isset($curKeyword['store_id']) ? $curKeyword['store_id'] : 0)][(isset($curKeyword['language_id']) ? $curKeyword['language_id'] : 0)] = $curKeyword['keyword'];
				}

				// Seed manufacturer_seo_url from existing keywords so getFormattedSeo has a store/language structure to iterate
				$post_info['manufacturer_seo_url'] = $currentKeywords;

				// If no existing keywords (new manufacturer), build structure from all stores/languages
				if (empty($post_info['manufacturer_seo_url'])) {
					$this->load->model('setting/store');
					$stores = $this->model_setting_store->getStores();
					$store_ids = [0];
					foreach ($stores as $store) {
						$store_ids[] = $store['store_id'];
					}

					$this->load->model('localisation/language');
					$languages = $this->model_localisation_language->getLanguages();

					foreach ($store_ids as $sid) {
						foreach ($languages as $language) {
							$post_info['manufacturer_seo_url'][$sid][$language['language_id']] = '';
						}
					}
				}

				$post_info['manufacturer_seo_url'] = $modelSeoPackage->getFormattedSeo('manufacturer', $post_info, $manufacturer_id, ($manufacturer_id ? 'edit' : 'insert'), $currentKeywords);
			}
		}

		if (isset($post_info['manufacturer_seo_url']) && !empty($post_info['manufacturer_seo_url'])) {
			$this->load->model('design/seo_url');

			foreach ($post_info['manufacturer_seo_url'] as $store_id => $language) {
				foreach ($language as $language_id => $keyword) {
					if (!oc_validate_length($keyword, 1, 64)) {
						$json['error']['keyword_' . $store_id . '_' . $language_id] = $this->language->get('error_keyword');
					}

					if (!oc_validate_path($keyword)) {
						$json['error']['keyword_' . $store_id . '_' . $language_id] = $this->language->get('error_keyword_character');
					}

					$seo_url_info = $this->model_design_seo_url->getSeoUrlByKeyword($keyword, $store_id);

					if ($seo_url_info && ($seo_url_info['key'] != 'manufacturer_id' || !isset($post_info['manufacturer_id']) || $seo_url_info['value'] != (int)$post_info['manufacturer_id'])) {
						$json['error']['keyword_' . $store_id . '_' . $language_id] = $this->language->get('error_keyword_exists');
					}
				}
			}
		}

		if (isset($json['error']) && !isset($json['error']['warning'])) {
			$json['error']['warning'] = $this->language->get('error_warning');
		}

		if (!$json) {
			$this->load->model('catalog/manufacturer');

			if (!$post_info['manufacturer_id']) {
				$json['manufacturer_id'] = $this->model_catalog_manufacturer->addManufacturer($post_info);
			} else {
				$this->model_catalog_manufacturer->editManufacturer($post_info['manufacturer_id'], $post_info);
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
		$this->load->language('catalog/manufacturer');

		$json = [];

		if (isset($this->request->post['selected'])) {
			$selected = (array)$this->request->post['selected'];
		} else {
			$selected = [];
		}

		if (!$this->user->hasPermission('modify', 'catalog/manufacturer')) {
			$json['error'] = $this->language->get('error_permission');
		}

		// Product
		$this->load->model('catalog/product');

		foreach ($selected as $manufacturer_id) {
			$product_total = $this->model_catalog_product->getTotalProductsByManufacturerId($manufacturer_id);

			if ($product_total) {
				$json['error'] = sprintf($this->language->get('error_product'), $product_total);
			}
		}

		if (!$json) {
			$this->load->model('catalog/manufacturer');

			foreach ($selected as $manufacturer_id) {
				$this->model_catalog_manufacturer->deleteManufacturer($manufacturer_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Autocomplete
	 *
	 * @return void
	 */
	public function autocomplete(): void {
		$json = [];

		if (isset($this->request->get['filter_name'])) {
			$this->load->model('catalog/manufacturer');

			$filter_data = [
				'filter_name' => $this->request->get['filter_name'],
				'start'       => 0,
				'limit'       => $this->config->get('config_autocomplete_limit')
			];

			$results = $this->model_catalog_manufacturer->getManufacturers($filter_data);

			foreach ($results as $result) {
				$json[] = [
					'manufacturer_id' => $result['manufacturer_id'],
					'name'            => strip_tags(html_entity_decode($result['name'], ENT_QUOTES, 'UTF-8'))
				];
			}
		}

		$sort_order = [];

		foreach ($json as $key => $value) {
			$sort_order[$key] = $value['name'];
		}

		array_multisort($sort_order, SORT_ASC, $json);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
