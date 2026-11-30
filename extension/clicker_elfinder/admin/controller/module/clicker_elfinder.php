<?php
namespace Opencart\Admin\Controller\Extension\ClickerElfinder\Module;
class ClickerElfinder extends \Opencart\System\Engine\Controller {
	private $error = [];
	private $default_settings = [];
	private $el_settings = [];
	public $version;

	public function __construct($registry) {
		parent::__construct($registry);

		$this->el_settings = $this->getSettings();
	}

	public function index() {
		$this->load->language('extension/clicker_elfinder/module/clicker_elfinder');

		$this->document->setTitle(strip_tags($this->language->get('heading_title_setting')));

		$this->checkEvents();

		$this->getForm();
	}

	public function save() {
		$this->load->language('extension/clicker_elfinder/module/clicker_elfinder');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/clicker_elfinder/module/clicker_elfinder')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			// set permission for user_group
			$this->load->model('user/user_group');

			$user_group = $this->model_user_user_group->getUserGroup($this->user->getGroupId());

			if (!(isset($user_group['permission']['access']) && in_array('extension/clicker_elfinder/common/filemanager', $user_group['permission']['access']))) {
				$this->model_user_user_group->addPermission($this->user->getGroupId(), 'access', 'extension/clicker_elfinder/common/filemanager');
				$this->model_user_user_group->addPermission($this->user->getGroupId(), 'modify', 'extension/clicker_elfinder/common/filemanager');
			}

			$store_id = isset($this->request->get['store_id']) ? (int)$this->request->get['store_id'] : 0;

			$this->load->model('setting/setting');

			if (isset($this->request->post['settings'])) { // normalize settings name
				$this->request->post['module_clicker_elfinder_settings'] = $this->request->post['settings'];
				unset($this->request->post['settings']);
			}

			$this->model_setting_setting->editSetting('module_clicker_elfinder', $this->request->post, $store_id);

			$json['success'] = $this->language->get('text_success');
		}

		// $json['post'] = $this->request->post; // debug

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	protected function getForm() {
		$data['heading_title'] = strip_tags($this->language->get('heading_title'));

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->error['name'])) {
			$data['error_name'] = $this->error['name'];
		} else {
			$data['error_name'] = [];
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

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		];

		$data['breadcrumbs'][] = [
			'text' => $data['heading_title'],
			'href' => $this->url->link('extension/clicker_elfinder/module/clicker_elfinder', 'user_token=' . $this->session->data['user_token'] . $url, true)
		];

		$data['module_url'] = $this->url->link('extension/clicker_elfinder/module/clicker_elfinder', 'user_token=' . $this->session->data['user_token']);

		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

		$data['save'] = $this->url->link('extension/clicker_elfinder/module/clicker_elfinder.save', 'user_token=' . $this->session->data['user_token']);

		$data['user_token'] = $this->session->data['user_token'];

		$data['settings'] = $this->getSettings();
		$data['ex_version'] = $this->getVersion();
		$data['oc_version'] = defined('VERSION') ? VERSION : 0;

		// if (isset($this->request->post['module_clicker_elfinder'])) {
		// 	$data['module_clicker_elfinder'] = $this->request->post['module_clicker_elfinder'];
		// } else if ($this->config->has('module_clicker_elfinder')) {
		// 	$data['module_clicker_elfinder'] = $this->config->get('module_clicker_elfinder');
		// } else {
		// 	$data['module_clicker_elfinder'] = $this->default_settings;
		// }

		if (isset($this->request->post['settings'])) {
			$data['settings'] = array_merge($data['settings'], $this->request->post['settings']);
		}

		if (isset($this->request->post['module_clicker_elfinder_status'])) {
			$data['module_clicker_elfinder_status'] = $this->request->post['module_clicker_elfinder_status'];
		} else {
			$data['module_clicker_elfinder_status'] = $this->config->get('module_clicker_elfinder_status');
		}

		// $this->load->model('localisation/language');

		// $data['languages'] = $this->model_localisation_language->getLanguages();

		// $this->load->model('setting/store');

		// $data['stores'] = [];

		// $data['stores'][] = [
		// 	'store_id' => 0,
		// 	'name'     => $this->language->get('text_default')
		// ];

		// $stores = $this->model_settings_store->getStores();

		// foreach ($stores as $store) {
		// 	$data['stores'][] = [
		// 		'store_id' => $store['store_id'],
		// 		'name'     => $store['name']
		// 	];
		// }

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/clicker_elfinder/module/clicker_elfinder', $data));
	}

	protected function validateForm() {
		if (!$this->user->hasPermission('modify', 'extension/clicker_elfinder/module/clicker_elfinder')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		/*foreach ($this->request->post['setting_description'] as $language_id => $value) {
			if ((oc_strlen($value['name']) < 1) || (oc_strlen($value['name']) > 255)) {
				$this->error['name'][$language_id] = $this->language->get('error_name');
			}
		}*/

		if ($this->error && !isset($this->error['warning'])) {
			$this->error['warning'] = $this->language->get('error_warning');
		}

		return !$this->error;
	}















	public function getSettings() {
		$this->load->language('extension/clicker_elfinder/module/clicker_elfinder');

		$this->el_settings = $this->config->has('module_clicker_elfinder_settings') ? $this->config->get('module_clicker_elfinder_settings') : [];

		if (!empty($_SERVER['HTTPS'])) {
			$catalog_url = HTTP_CATALOG;
		} else {
			$catalog_url = HTTP_CATALOG;
		}

		$lang_files = glob(DIR_EXTENSION . 'clicker_elfinder/admin/view/js/elfinder/js/i18n/*.js', GLOB_NOSORT);

		$lang_titles = ['en' => 'English'];
		if ($lang_files) {
			foreach ($lang_files as $filename) {
				$filename = basename($filename);
				//$filename = oc_strtolower($filename);
				$filename = str_replace('elfinder.', '', $filename);
				$filename = str_replace('.js', '', $filename);

				if (in_array($filename, ['fallback', 'LANG'])) continue;

				$lang_titles[$filename] = $filename; // TODO parse language file to get name
			}

			asort($lang_titles);
		}

		$el_default_setting = [
			'debug' => 0,
			'search_autofocus' => 1,
			'select_autoclose' => 1,
			'clear_cache' => 1,
			'relative_url' => 0,
			'path_custom' => 0,
			'trash' => 1,
			'imgLib' => 'auto', // auto, imagick, gd
			// 'mimeDetect' => 'auto', // auto, internal, finfo, mime_content_type
			'mimeDetect' => 'internal', // auto, internal, finfo, mime_content_type
			'tmbSize' => 100,
			'watermark_enable' => 0,
			'watermark_source' => 'opencart-logo.png',
			'sanitizer_enable' => 0,
			'sanitizer_case' => 'lower',
			'sanitizer_case_ext' => 'lower',
			'sanitizer_replace' => 1,
			'sanitizer_replace_chars' => $this->language->get('z_replace_array'),
			'sanitizer_translit' => 0,
			'sanitizer_translit_chars' => $this->language->get('z_translit_array'),
			'sanitizer_trim_chars' => $this->language->get('z_trim_array'),
			'js_loadTmbs' => 20,
			'js_showFiles' => 100,
			'js_showThreshold' => 200,
			//'hidden_prefix' => '.', // . prefix does not work for some hostings
			'hidden_prefix' => '_elf_',
			'lang' => 'en',
			'lang_files' => $lang_titles,
			'custom_json' => '',
		];

		foreach ($el_default_setting as $idx => $value) {
			if (!isset($this->el_settings[$idx]))
			$this->el_settings[$idx] = $value;
		}

		if (isset($this->el_settings['path_custom']) && $this->el_settings['path_custom'] == 0) {
			$this->el_settings['path'] = DIR_IMAGE . 'catalog';
			$this->el_settings['URL'] = $catalog_url . 'image/catalog';
			$this->el_settings['tmpPath'] = DIR_IMAGE . 'cache/catalog/.tmp';
			$this->el_settings['tmbPath'] = DIR_IMAGE . 'cache/catalog/'. $this->el_settings['hidden_prefix'] .'tmb';
			$this->el_settings['tmbURL'] = $catalog_url . 'image/cache/catalog/'. $this->el_settings['hidden_prefix'] .'tmb';
		}
		if (!empty($this->el_settings['path_custom']) && $this->el_settings['path_custom'] == 1) {
			$this->el_settings['path'] = DIR_IMAGE . '';
			$this->el_settings['URL'] = $catalog_url . 'image';
			$this->el_settings['tmpPath'] = DIR_IMAGE . 'cache/.tmp';
			$this->el_settings['tmbPath'] = DIR_IMAGE . 'cache/'. $this->el_settings['hidden_prefix'] .'tmb';
			$this->el_settings['tmbURL'] = $catalog_url . 'image/cache/'. $this->el_settings['hidden_prefix'] .'tmb';
		}

		if (!empty($this->el_settings['sanitizer_replace_chars'])) {
			$this->el_settings['sanitizer_replace_chars'] = html_entity_decode($this->el_settings['sanitizer_replace_chars'], ENT_QUOTES, 'UTF-8');
			$this->el_settings['sanitizer_replace_chars'] = str_replace(["\n\r","\r\n","\n","\r",PHP_EOL], ',', $this->el_settings['sanitizer_replace_chars']);
		}

		if (!empty($this->el_settings['sanitizer_translit_chars'])) {
			$this->el_settings['sanitizer_translit_chars'] = html_entity_decode($this->el_settings['sanitizer_translit_chars'], ENT_QUOTES, 'UTF-8');
			$this->el_settings['sanitizer_translit_chars'] = str_replace(["\n\r","\r\n","\n","\r",PHP_EOL], ',', $this->el_settings['sanitizer_translit_chars']);
		}

		if (!empty($this->el_settings['custom_json'])) {
			$this->el_settings['custom_json'] = html_entity_decode($this->el_settings['custom_json'], ENT_QUOTES, 'UTF-8');
		}

		return $this->el_settings;
	}

	// public function setting() {
	// 	$json = [];

	// 	$this->load->language('common/filemanager');
	// 	$this->load->language('extension/clicker_elfinder/module/clicker_elfinder');

	// 	if (!isset($this->request->post['module_elfinder_setting'])) {
	// 		$json['setting'] = $this->getSettings();

	// 		$data['version'] = $this->getVersion();
	// 		$data['oc_version'] = defined('VERSION') ? VERSION : 0;
	// 		$data['el_settings'] = $json['setting'];
	// 		$json['setting_html'] = $this->load->view('extension/clicker_elfinder/module/clicker_elfinder_setting', $data);

	// 		$json['success'] = 1;
	// 	} else {
	// 		if ($this->user->hasPermission('modify', 'extension/clicker_elfinder/module/clicker_elfinder')) {
	// 			$custom_json = !empty($this->request->post['module_elfinder_setting']['custom_json']) ? trim(html_entity_decode($this->request->post['module_elfinder_setting']['custom_json'], ENT_QUOTES, 'UTF-8')) : '';

	// 			if (!empty($custom_json)) {
	// 				$test = json_decode($custom_json, true);
	// 				$err_no = json_last_error();
	// 				$err_msg = json_last_error_msg();

	// 				if ($err_no) {
	// 					$json['error'] = 1;
	// 					$json['message'] = 'Custom JSON ERROR: ' . $err_no . ': ' . $err_msg;
	// 				} else {
	// 					// $custom_json = json_encode($test, JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK);
	// 					$custom_json = json_encode($test, JSON_PRETTY_PRINT);
	// 					$this->request->post['module_elfinder_setting']['custom_json'] = $custom_json;
	// 				}
	// 			}

	// 			if (empty($json['error'])) {
	// 				$this->load->model('setting/setting');
	// 				$this->model_setting_setting->editSetting('module_elfinder', $this->request->post);
	// 				$json['success'] = 1;
	// 			}
	// 		} else {
	// 			$json['error'] = 1;
	// 			$json['message'] = $this->language->get('error_permission');
	// 		}
	// 	}

	// 	$this->response->addHeader('Content-Type: application/json');
	// 	$this->response->setOutput(json_encode($json));
	// }













	public function install() {
		$this->checkEvents();
	}

	public function uninstall() {
		// delete the event triggers
		$this->load->model('setting/event');

		foreach ($this->events_admin as $code => $event) {
			$this->model_setting_event->deleteEventByCode($code);
		}
	}

	public function event_common_column_left_before(&$route, &$args, &$output = '') {
		$modified = false;

		if (!empty($args['menus']) && $this->config->get('module_clicker_elfinder_status') && $this->user->hasPermission('access', 'extension/clicker_elfinder/common/filemanager')) {
			foreach ($args['menus'] as $idx => $menu) {
				if (!empty($menu['id']) && $menu['id'] == 'menu-extension' && !empty($menu['children'])) {
					$this->load->language('extension/clicker_elfinder/module/clicker_elfinder', 'elfinder');

					$children = [];

					$children[] = [
						'name'	   => $this->language->get('elfinder_text_filemanager'),
						'href'     => $this->url->link('extension/clicker_elfinder/common/filemanager', 'user_token=' . $this->session->data['user_token']),
						'children' => []
					];

					$args['menus'][$idx]['children'] = array_merge($children, $args['menus'][$idx]['children']);

					$modified = true;

					break;
				}
			}
		}

		if ($modified) {
		}
	}

	public function event_common_filemanager_after(&$route, &$args, &$output = '') {
		if (!($this->config->get('module_clicker_elfinder_status') && $this->user->hasPermission('access', 'extension/clicker_elfinder/common/filemanager'))) {
			return true;
		}

		$output = $this->load->controller('extension/clicker_elfinder/common/filemanager.modal', true);
	}

	public function event_catalog_product_form_after(&$route, &$args, &$output = '') {
		if (!($this->config->get('module_clicker_elfinder_status') && $this->user->hasPermission('access', 'extension/clicker_elfinder/common/filemanager'))) {
			return true;
		}

		$data = $this->load->language('extension/clicker_elfinder/module/clicker_elfinder');

		$js = $this->load->view('extension/clicker_elfinder/catalog/product', $data);

		$output = str_replace('<footer ', $js . PHP_EOL . '<footer ', $output);
	}

	public function getVersion() {
		$sql = "SELECT `code`, `version` FROM `" . DB_PREFIX . "extension_install` WHERE `code` = 'clicker_elfinder' ORDER BY `date_added` DESC LIMIT 1";

		$query = $this->db->query($sql);

		return !empty($query->row['version']) ? $query->row['version'] : '';
	}

	protected function checkEvents() {
		$this->load->model('setting/event');

		foreach ($this->events_admin as $code => $event) {
			if (!$this->model_setting_event->getEventByCode($code)) {
				$event['code'] = $code;

				$this->model_setting_event->addEvent($event);
			}
		}
	}

	protected $events_admin = [
		'clicker_elfinder_av_common_column_left_b' => [
			'description' => 'Cl!cker File Manager: Add elFinder to left column menu',
			'trigger' => 'admin/view/common/column_left/before',
			'action' => 'extension/clicker_elfinder/module/clicker_elfinder.event_common_column_left_before',
			'status' => 1,
			'sort_order' => 1
		],
		'clicker_elfinder_av_common_filemanager_a' => [
			'description' => 'Cl!cker File Manager: Replace default file manager with elFinder',
			'trigger' => 'admin/view/common/filemanager/after',
			'action' => 'extension/clicker_elfinder/module/clicker_elfinder.event_common_filemanager_after',
			'status' => 1,
			'sort_order' => 1
		],
		'clicker_elfinder_av_catalog_product_form_a' => [
			'description' => 'Cl!cker File Manager: Add multiple images on product page',
			'trigger' => 'admin/view/catalog/product_form/after',
			'action' => 'extension/clicker_elfinder/module/clicker_elfinder.event_catalog_product_form_after',
			'status' => 1,
			'sort_order' => 1
		],
	];
}