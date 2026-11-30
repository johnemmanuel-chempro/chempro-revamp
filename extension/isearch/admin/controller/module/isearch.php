<?php
namespace Opencart\Admin\Controller\Extension\iSearch\Module;

use \Opencart\System\Helper AS Helper;

class iSearch extends \Opencart\System\Engine\Controller
{
	public function __construct($registry)
	{
		parent::__construct($registry);

		$this->loadExtLibrary();

		$this->load->model('extension/isearch/module/isearch');
		$this->model_isearch = $this->model_extension_isearch_module_isearch;

		$this->load->language('extension/isearch/module/isearch');

		include_once DIR_EXTENSION . 'isearch/system/library/cache.php';
		include_once DIR_EXTENSION . 'isearch/system/library/categorycache.php';
	}

	public function index()
	{
		$module_id = (int)($this->request->get['module_id'] ?? 0);

		if (!$module_id) {
			$this->getDashboard();
		} else {
			$this->getEngine($module_id);
		}
	}

	protected function getDashboard()
	{
		$this->document->setTitle($this->language->get('heading_title') . ' - iSenseLabs');

		$this->document->addScript('../extension/isearch/admin/view/asset/script.js');
		$this->document->addStyle('../extension/isearch/admin/view/asset/style.css');

		$data = [];
		$data['heading_title'] = $this->language->get('heading_title') . ' v' . $this->isearch->getVersion();

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token']),
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module'),
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token']),
		];

		$data['url_help']       = $this->url->link('extension/isearch/module/isearch.help', 'user_token=' . $this->session->data['user_token']);
		$data['url_new_engine'] = $this->url->link('extension/isearch/module/isearch.create', 'user_token=' . $this->session->data['user_token']);
		$data['url_cancel']     = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');
		$data['no_result']      = sprintf($this->language->get('text_no_results'), $data['url_new_engine']);
		$data['setting']        = $this->isearch->getSetting();

		$data['notifications'] = [];
		if (empty($data['setting']['licensedOn'])) {
			$data['notifications'][] = [
				'class'       => 'danger',
				'message'     => sprintf($this->language->get('license_missing'), $data['url_help']),
				'dismissible' => false
			];
		}
		if ($success = $this->isearch->getData('success')) {
			$this->isearch->removeData('success');
			$data['notifications'][] = [
				'class'       => 'success',
				'message'     => $success,
				'dismissible' => true,
			];
		}
		if ($error = $this->isearch->getData('error')) {
			$this->isearch->removeData('error');
			$data['notifications'][] = [
				'class'       => 'danger',
				'message'     => $error,
				'dismissible' => true,
			];
		}

		$this->load->model('setting/module');
		foreach ($this->model_setting_module->getModulesByCode('isearch.isearch') as $module) {
			$moduleInfo = json_decode($module['setting'], true);
			$data['modules'][] = array(
				'name'   => $module['name'],
				'status' => $moduleInfo['status'] ? $this->language->get('text_enabled') : $this->language->get('text_disabled'),
				'stores' => $this->model_isearch->getEngineStores($moduleInfo['store']),
				'edit'   => $this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module['module_id']),
				'delete' => $this->url->link('extension/isearch/module/isearch.delete', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module['module_id']),
			);
		}

		


		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer']      = $this->load->controller('common/footer');
		$data['header']      = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('extension/isearch/module/dashboard', $data));
	}

	protected function getEngine($module_id)
	{
		$data = [
			'module_id' => $module_id,
		];

		$this->load->model('setting/module');
		$data['module'] = $this->model_setting_module->getModule($module_id);

		if (!$data['module']) {
			$this->isearch->setData('error', $this->language->get('error_engine_not_found'));
			$this->response->redirect($this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token']));
		}

		$data['module'] = array_merge(
			$this->isearch->defaultEngine,
			$data['module'],
		);

		$this->document->setTitle($this->language->get('heading_title') . ' - iSenseLabs');

		$this->document->addScript('../extension/isearch/admin/view/asset/chart.min.js');
		$this->document->addScript('../extension/isearch/admin/view/asset/script.js');
		$this->document->addStyle('../extension/isearch/admin/view/asset/style.css');

		$data['heading_title'] = $this->language->get('heading_title') . ' v' . $this->isearch->getVersion();

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token']),
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module'),
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/isearch/module/isearch', '&user_token=' . $this->session->data['user_token']),
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_engine'),
			'href' => $this->url->link('extension/isearch/module/isearch', 'module_id=' . $module_id . '&user_token=' . $this->session->data['user_token']),
		];

		$data['url_save']   = $this->url->link('extension/isearch/module/isearch.save', 'module_id=' . $module_id . '&user_token=' . $this->session->data['user_token']);
		$data['url_help']   = $this->url->link('extension/isearch/module/isearch.help', 'user_token=' . $this->session->data['user_token']);
		$data['url_cancel'] = $this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token'] . '&type=module');
		$data['url_suggestion_clear'] = $this->url->link('extension/isearch/module/isearch.suggestion_clear', 'module_id=' . $module_id . '&user_token=' . $this->session->data['user_token']);
		$data['user_token'] = $this->session->data['user_token'];
		$data['setting']    = $this->isearch->getSetting();

		$data['notifications'] = [];
		if (empty($data['setting']['licensedOn'])) {
			$data['notifications'][] = [
				'class'       => 'danger',
				'message'     => sprintf($this->language->get('license_missing'), $data['url_help']),
				'dismissible' => false
			];
		}
		if ($success = $this->isearch->getData('success')) {
			$this->isearch->removeData('success');
			$data['notifications'][] = [
				'class'       => 'success',
				'message'     => $success,
				'dismissible' => true,
			];
		}
		if ($error = $this->isearch->getData('error')) {
			$this->isearch->removeData('error');
			$data['notifications'][] = [
				'class'       => 'danger',
				'message'     => $error,
				'dismissible' => true,
			];
		}

		$this->load->model('setting/store');

		$data['stores']    = [];
		$data['stores'][0] = [
			'store_id' => 0,
			'name'     => $this->config->get('config_name') . ' ' . $this->language->get('text_default'),
			'url'      => $this->url->link('extension/isearch/module/isearch', 'store_id=0&user_token=' . $this->session->data['user_token']),
		];

		$stores = $this->model_setting_store->getStores();
		foreach ($stores as $store) {
			$data['stores'][(int)$store['store_id']] = [
				'store_id' => $store['store_id'],
				'name'     => $store['name'],
				'url'      => $this->url->link('extension/isearch/module/isearch', 'store_id=' . $store['store_id'] . '&user_token=' . $this->session->data['user_token']),
			];
		}

		$fields = $this->isearch->iterateFields();
		$category_fields = $this->isearch->iterateFields('categoryfield');

		$data['fields'] = [];
		foreach ($fields as $field) {
			$data['fields'][$field['name']] = $this->language->get('field_name_' . $field['name']);
		}

		$data['category_fields'] = [];
		foreach ($category_fields as $field) {
			$data['category_fields'][$field['name']] = $this->language->get('field_name_category_' . $field['name']);
		}

		$data['sort_matches'] = [];
		foreach ($fields as $field) {
			$data['sort_matches']['match_' . $field['name']] = sprintf($this->language->get('text_sort_match'), $this->language->get('field_name_' . $field['name']));
		}

		$data['sort_lengths'] = [];
		foreach ($fields as $field) {
			$data['sort_lengths']['length_' . $field['name']] = sprintf($this->language->get('text_sort_length'), $this->language->get('field_name_' . $field['name']));
		}

		$data['excludes'] = $this->getExcludes($data['module']['exclude']);

		$this->load->model("localisation/stock_status");
		$data['stock_statuses'] = $this->model_localisation_stock_status->getStockStatuses();

		$this->load->model('localisation/language');
		$data['languages'] = $this->model_localisation_language->getLanguages();

		$data['has_fulltext_stopwords'] = $this->model_isearch->hasFulltextStopWords();
		$data['text_info_fulltext_min_keyword'] = sprintf($this->language->get('text_info_fulltext_min_keyword'), $this->model_isearch->getFulltextMinWordLength());

		//=== Tabs
		$tabs = [
			'setting'      => 'fa fa-wrench',
			'advanced'     => 'fa fa-sliders',
			'design'       => 'fa fa-paint-brush',
			'localisation' => 'fa fa-flag',
		];

		$data['tabs'] = [];
		foreach ($tabs as $tab => $icon) {
			$data['tabs'][$tab] = array(
				'title'   => $this->language->get('tab_' . $tab),
				'icon'    => $icon,
				'content' => $this->load->view('extension/isearch/module/engine/' . $tab, $data),
			);
		}

		//=== Sidebar Cache: Generate
		$data['cache_truncate'] = html_entity_decode($this->url->link('extension/isearch/module/isearch.cache_truncate', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module_id, true), ENT_QUOTES, 'UTF-8');
		$data['cache_finalize'] = html_entity_decode($this->url->link('extension/isearch/module/isearch.cache_finalize', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module_id, true), ENT_QUOTES, 'UTF-8');
		$data['cache_init']     = html_entity_decode($this->url->link('extension/isearch/module/isearch.cache_init', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module_id, true), ENT_QUOTES, 'UTF-8');
		$data['cache_refill']   = html_entity_decode($this->url->link('extension/isearch/module/isearch.cache_refill', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module_id, true), ENT_QUOTES, 'UTF-8');
		$data['cache_step']     = html_entity_decode($this->url->link('extension/isearch/module/isearch.cache_step', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module_id, true), ENT_QUOTES, 'UTF-8');

		$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $module_id);
		$cache->initTable();
		$cache_info = $cache->getInfo();

		$data['count_cached'] = $cache_info['count_cached'];
		$data['count_not_cached'] = $cache_info['count_not_cached'];
		$data['last_cache'] = $cache_info['last_cache'];

		$data['force_recache'] = false;
		if (isset($this->session->data['isearch_force_recache'])) {
			$data['force_recache'] = $this->session->data['isearch_force_recache'];
			unset($this->session->data['isearch_force_recache']);
		}

		if (!empty($data['module']['category_search'])) {
			$categoryCache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $module_id);
			$categoryCache->initTable();
			$cache_info = $categoryCache->getInfo();

			$data['count_cached'] = $data['count_cached'] + $cache_info['category_count_cached'];
			$data['count_not_cached'] = $data['count_not_cached'] + $cache_info['category_count_not_cached'];
		}

		$data['cache_html'] = $this->load->view('extension/isearch/module/engine/cache', $data);

		//=== Sidebar Cache: CRON
		$data['cron_command'] = '0 0 * * * ';
		$cron_php_path = 'php ';
		if (function_exists('shell_exec') && trim(shell_exec('echo EXEC')) == 'EXEC') {
			$cron_php_path .= shell_exec("which php") . ' ';
		}

		$data['cron_command'] .= trim($cron_php_path) ? $cron_php_path : 'php ';
		$data['cron_command'] .= DIR_EXTENSION . 'isearch/system/library/cron.php ' . $module_id;
		$data['cron_url'] = HTTP_CATALOG . '/index.php?route=extension/isearch/module/isearch.refreshCache&module_id=' . $module_id;
		$data['cron_log'] = DIR_LOGS . 'isearch_cron.log';

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer']      = $this->load->controller('common/footer');
		$data['header']      = $this->load->controller('common/header');

		$data['user_group'] = $this->user->getGroupId();

		$this->response->setOutput($this->load->view('extension/isearch/module/engine', $data));
	}

	protected function getExcludes(array $moduleExclude) {
		$data = $moduleExclude;

		if ($data) {
			$this->load->model('catalog/product');
			$this->load->model('catalog/category');

			foreach ($data as &$exclude) {
				if (!isset($exclude['data'])) {
					continue;
				}

				switch ($exclude['type']) {
					case 'category' : {
						foreach ($exclude['data'] as &$category) {
							$category_info = $this->model_catalog_category->getCategory($category['category_id']);

							if ($category_info['path']) {
								$category['name'] = $category_info['path'] . ' > ' . $category_info['name'];
							} else {
								$category['name'] = $category_info['name'];
							}
						}
					} break;
					case 'product' : {
						foreach ($exclude['data'] as &$product) {
							$product_info = $this->model_catalog_product->getProduct($product['product_id']);

							$product['name'] = $product_info['name'];
						}
					} break;
				}
			}
		}

		return $data;
	}

	public function create()
	{
		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$this->isearch->setData('error', $this->language->get('error_permission'));
		} else {
			$setting = $this->isearch->defaultEngine;

			$this->load->model('localisation/language');
			foreach ($this->model_localisation_language->getLanguages() as $language) {
				$setting['text'][$language['language_id']] = $setting['text'][0];
			}
			unset($setting['text'][0]);

			$this->load->model('setting/module');
			$this->model_setting_module->addModule('isearch.isearch', $setting);

			$this->isearch->setData('success', $this->language->get('text_success_create'));
		}

		$this->response->redirect($this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token']));
	}

	public function delete()
	{
		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$this->isearch->setData('error', $this->language->get('error_permission'));
		} else {
			$this->load->model('setting/module');
			$this->model_setting_module->deleteModule((int)$this->request->get['module_id']);

			$this->isearch->setData('success', $this->language->get('text_success_delete'));
		}

		$this->response->redirect($this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token']));
	}

	public function save()
	{
		$json = [];
		$post = $this->request->post;
		$module_id = (int)($this->request->get['module_id'] ?? 0);

		// Request::clean() trims POST, so a space-only replace becomes "". Keep a space.
		if (!empty($post['spell']) && is_array($post['spell'])) {
			foreach ($post['spell'] as &$rule) {
				if (isset($rule['replace']) && $rule['replace'] === '') {
					$rule['replace'] = ' ';
				}
			}
			unset($rule);
		}

		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		// Validate
		if (!$json && empty($post['OaXRyb1BhY2sgLSBDb21'])) {
			if (oc_strlen($post['name']) < 1 || oc_strlen($post['name']) > 64) {
				$json['error']['name'] = $this->language->get('error_name');
			}
			if (empty($post['store'])) {
				$json['error']['store'] = $this->language->get('error_store');
			}
			if (empty($post['search_in'])) {
				$json['error']['search-in-field'] = $this->language->get('error_search_in');
			}
			if (!empty($post['category_search']) && empty($post['category_search_in'])) {
				$json['error']['search-in-field-category'] = $this->language->get('error_search_in');
			}

			if ($json) {
				$json['error']['warning'] = $this->language->get('error_form');
			}
		}

		if (!$json) {
			// Page Help n Support
			if (!empty($post['OaXRyb1BhY2sgLSBDb21'])) {
				if (!empty($post['OaXRyb1BhY2sgLSBDb21'])) {
					$post['module_isearch_licensedOn'] = $post['OaXRyb1BhY2sgLSBDb21'];
				}
				if (!empty($post['cHRpbWl6YXRpb24ef4fe'])) {
					$post['module_isearch_license'] = json_decode(base64_decode($post['cHRpbWl6YXRpb24ef4fe']),true);
				}

				$this->load->model('setting/setting');
				$this->model_setting_setting->editSetting('module_isearch', $post, 0);

				$json['success'] = $this->language->get('text_success');

				if (!empty($post['license_code'])) {
					$json['redirect'] = str_replace('&amp;', '&', $this->url->link('extension/isearch/module/isearch.help', 'user_token=' . $this->session->data['user_token']));
				}

			// Module Engine
			} else {
				$this->load->model('setting/module');
				$settings = $this->model_setting_module->getModule($module_id);

				$reload = false;
				if (isset($post['save_alter'])) {
					$reload = true;

					if ($post['save_alter'] == 'revert') {
						unset($post['fulltext']);
						unset($post['search_in']);
						unset($post['category_search']);
						unset($post['category_search_in']);
						unset($post['language']);
						unset($post['store']);
					}

					if ($post['save_alter'] == 'force_recache') {
						$this->session->data['isearch_force_recache'] = true;
					}

					unset($post['save_alter']);
				}

				if (!isset($post['exclude'])) {
					unset($settings['exclude']);
				}
				if (!isset($post['spell'])) {
					unset($settings['spell']);
				}

				$post = array_merge($settings, $post);

				$this->load->model('setting/module');
				$this->model_setting_module->editModule($module_id, $post);

				$json['success'] = $this->language->get('text_success');

				if ($reload) {
					$json['redirect'] = str_replace('&amp;', '&', $this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module_id));
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function suggestion_clear()
	{
		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$this->isearch->setData('error', $this->language->get('error_permission'));
		} else {
			$this->model_isearch->clearSuggestions((int)$this->request->get['module_id']);
			$this->isearch->setData('success', $this->language->get('text_success_suggestion_clear'));
		}

		$this->response->redirect($this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $this->request->get['module_id'], true));
	}

	public function help()
	{
		$this->document->addScript('../extension/isearch/admin/view/asset/script.js');
		$this->document->addStyle('../extension/isearch/admin/view/asset/style.css');

		$this->document->setTitle($this->language->get('heading_title') . ' - iSenseLabs');

		$data = [];
		$data['heading_title'] = $this->language->get('heading_title') . ' v' . $this->isearch->getVersion();

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token']),
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module'),
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token']),
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_help_support'),
			'href' => $this->url->link('extension/isearch/module/isearch.help', 'user_token=' . $this->session->data['user_token']),
		];

		$data['url_save']      = $this->url->link('extension/isearch/module/isearch.save', 'user_token=' . $this->session->data['user_token']);
		$data['url_cancel']    = $this->url->link('extension/isearch/module/isearch', 'user_token=' . $this->session->data['user_token']);
		$data['setting']       = $this->isearch->getSetting();
		$data['notifications'] = [];

		// Support & License
		$data['support'] = [];
		$data['support']['iid'] = 49;
		$data['support']['mid'] = 'XMZCGQEKXN';
		$data['support']['now'] = time();
		$data['support']['license'] = !empty($data['setting']['licensedOn']) ? $data['setting']['license'] : [];
		$data['support']['license_encoded']     = !empty($data['setting']['licensedOn']) ? base64_encode(json_encode($data['setting']['license'])) : '';
		$data['support']['license_expire_date'] = !empty($data['setting']['licensedOn']) ? date("F j, Y",strtotime($data['setting']['license']['licenseExpireDate'])) : '';
		$data['support']['ticket_open_link']    = 'https://isenselabs.com/tickets/open/' . base64_encode('Support Request') . '/' . base64_encode($data['support']['iid']) . '/' . base64_encode($_SERVER['SERVER_NAME']);

		if (empty($data['setting']['licensedOn'])) {
			$data['notifications'][] = [
				'class'       => 'danger',
				'message'     => sprintf($this->language->get('license_missing'), 'javascript:void(0)" onclick="$(\'.licenseCodeBox\').focus();'),
				'dismissible' => false
			];
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer']      = $this->load->controller('common/footer');
		$data['header']      = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('extension/isearch/module/help', $data));
	}

	/**
	 * Get cache information from isearch_cache_x
	 *
	 * @return string   json
	 */
	public function cache_refill()
	{
		$json = array();

		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$module_id = (int)$this->request->get['module_id'];
			$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $module_id);

			try {
				$cache->refillTable();
				$info = $cache->getInfo();

				$json['info'] = $info;
			} catch (\Exception $e) {
				$json['error'] = $e->getMessage();
			}

			$this->load->model('setting/module');
			$moduleSetting = $this->model_setting_module->getModule($module_id);

			if (!empty($moduleSetting['category_search']) && !empty($json['info']) && empty($json['error'])) {
				$categoryCache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $module_id);

				try {
					$categoryCache->refillTable();
					$info = $categoryCache->getInfo();

					$json['info']['count_not_cached'] = $json['info']['count_not_cached'] + $info['category_count_not_cached'];
					$json['info']['count_cached'] = $json['info']['count_cached'] + $info['category_count_cached'];
				} catch (\Exception $e) {
					$json['error'] = $e->getMessage();
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Initializes the cache table
	 *
	 * @return string   json
	 */
	public function cache_init() {
		$json = array();

		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$module_id = (int)$this->request->get['module_id'];
			$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $module_id);

			try {
				if (!$cache->belowAlterLimit()) {
					$cache->setFullTextIndexes();
				}
			} catch (\Exception $e) {
				$json['error'] = $e->getMessage();
			}

			$this->load->model('setting/module');
			$moduleSetting = $this->model_setting_module->getModule($module_id);

			if (!empty($moduleSetting['category_search']) && empty($json['error'])) {
				$categoryCache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $module_id);

				try {
					if (!$categoryCache->belowAlterLimit()) {
						$categoryCache->setFullTextIndexes();
					}
				} catch (\Exception $e) {
					$json['error'] = $e->getMessage();
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Cache process, repeat until done becomes true. Populates in chunks the cache table.
	 *
	 * @return string   json
	 */
	public function cache_step() {
		$json = array();

		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$module_id = (int)$this->request->get['module_id'];
			$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $module_id);

			try {
				$cache->step();
				$info = $cache->getInfo();

				$json['info'] = $info;
				$json['done'] = $info['count_not_cached'] == 0;
			} catch (\Exception $e) {
				//$cache->enableKeys();
				$json['error'] = $e->getMessage();
			}

			$this->load->model('setting/module');
			$moduleSetting = $this->model_setting_module->getModule($module_id);

			if (!empty($moduleSetting['category_search']) && !empty($json['info']) && empty($json['error'])) {
				$categoryCache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $module_id);

				try {
					$categoryCache->step();
					$info = $categoryCache->getInfo();

					$json['info']['count_not_cached'] = $json['info']['count_not_cached'] + $info['category_count_not_cached'];
					$json['info']['count_cached'] = $json['info']['count_cached'] + $info['category_count_cached'];
					$json['done'] = $json['info']['count_not_cached'] == 0;
				} catch (\Exception $e) {
					$json['error'] = $e->getMessage();
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Reset cache
	 *
	 * @return string   json
	 */
	public function cache_truncate() {
		$json = array();

		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$module_id = (int)$this->request->get['module_id'];
			$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $module_id);

			try {
				$cache->truncate();
				$cache->initTable();
				$cache->refillTable();

				$info = $cache->getInfo();

				$json['info'] = $info;
			} catch (\Exception $e) {
				$json['error'] = $e->getMessage();
			}

			$this->load->model('setting/module');
			$moduleSetting = $this->model_setting_module->getModule($module_id);

			if (!empty($moduleSetting['category_search']) && !empty($json['info']) && empty($json['error'])) {
				$categoryCache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $module_id);

				try {
					$categoryCache->truncate();
					$categoryCache->initTable();
					$categoryCache->refillTable();

					$info = $categoryCache->getInfo();

					$json['info']['count_not_cached'] = $json['info']['count_not_cached'] + $info['category_count_not_cached'];
					$json['info']['count_cached'] = $json['info']['count_cached'] + $info['category_count_cached'];
				} catch (\Exception $e) {
					$json['error'] = $e->getMessage();
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Very important - adds indexes and optimizes the table.
	 *
	 * @return string   json
	 */
	public function cache_finalize() {
		$json = array();

		if (!$this->user->hasPermission('modify', 'extension/isearch/module/isearch')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$module_id = (int)$this->request->get['module_id'];
			$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $module_id);

			try {
				if ($cache->belowAlterLimit()) {
					$cache->setFullTextIndexes();
				}
				$cache->optimize();

				$this->cache->delete('product');
			} catch (\Exception $e) {
				$json['error'] = $e->getMessage();
			}

			$this->load->model('setting/module');
			$moduleSetting = $this->model_setting_module->getModule($module_id);

			if (!empty($moduleSetting['category_search']) && !empty($json['info']) && empty($json['error'])) {
				$categoryCache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $module_id);

				try {
					if ($categoryCache->belowAlterLimit()) {
						$categoryCache->setFullTextIndexes();
					}
					$categoryCache->optimize();

					$this->cache->delete('category');
				} catch (\Exception $e) {
					$json['error'] = $e->getMessage();
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// =========================================================================

	/**
	 * Event trigger:
	 * - admin/model/setting/module/deleteModule/after
	 */
	public function eventDeleteModule($eventRoute, &$args, &$output)
	{
		$module_id = $args[0];
		$this->model_isearch->dropCacheTable($module_id);
	}

	/**
	 * Event trigger:
	 * - admin/model/catalog/product/addProduct/after
	 */
	public function eventAddProduct($eventRoute, &$args, &$output)
	{
		$product_id = $output;
		$this->model_isearch->updateCachePerProductIds(array($product_id));
	}

	/**
	 * Event trigger:
	 * - admin/model/catalog/product/editProduct/after
	 * - admin/model/catalog/product/deleteProduct/after
	 */
	public function eventEditProduct($eventRoute, &$args, &$output)
	{
		$product_id = $args[0];
		$this->model_isearch->updateCachePerProductIds(array($product_id));
	}

	/**
	 * Event trigger:
	 * - admin/model/catalog/product/copyProduct/after
	 */
	public function eventCopyProduct($eventRoute, &$args, &$output)
	{
		$product_id = $this->model_isearch->getLastProductId();
		$this->model_isearch->updateCachePerProductIds(array($product_id));
	}

	/**
	 * Event trigger:
	 * - admin/model/catalog/category/addCategory/after
	 */
	public function eventAddCategory($eventRoute, &$args, &$output)
	{
		$category_id = $output;
		$this->model_isearch->updateCachePerCategoryIds(array($category_id));
	}

	/**
	 * Event trigger:
	 * - admin/model/catalog/category/editCategory/after
	 * - admin/model/catalog/category/deleteCategory/after
	 */
	public function eventEditCategory($eventRoute, &$args, &$output)
	{
		$category_id = $args[0];
		$this->model_isearch->updateCachePerCategoryIds(array($category_id));
	}

	// =========================================================================

	public function install()
	{
		$this->model_isearch->install();
	}

	public function uninstall()
	{
		$this->model_isearch->uninstall();
	}

	/**
	 * At other controller use:
	 * $this->load->controller('extension/isearch/module/isearch.loadExtLibrary');
	 */
	public function loadExtLibrary()
	{
		$file = DIR_EXTENSION . 'isearch/system/library/isearch.php';

		if (is_file($file)) {
			include_once($file);
			$this->registry->set('isearch', new \ISenseLabs\Library\iSearch($this->registry));
		} else {
			trigger_error('Error: Could not load library ' . $file . '!');
			exit();
		}
	}
}
