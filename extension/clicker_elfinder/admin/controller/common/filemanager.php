<?php
namespace Opencart\Admin\Controller\Extension\ClickerElfinder\Common;
class Filemanager extends \Opencart\System\Engine\Controller {
	private $error = [];
	private $default_settings = [];
	private $el_settings = [];
	public $version;

	public function __construct($registry) {
		parent::__construct($registry);

		$this->el_settings = $this->load->controller('extension/clicker_elfinder/module/clicker_elfinder.getSettings');
	}

	/**
	 * @return void
	 */
	public function index(): void {
		$this->load->language('common/filemanager');
		$this->load->language('extension/clicker_elfinder/module/clicker_elfinder');

		$data['token_name'] = 'user_token';
		$data['user_token'] = $this->session->data[$data['token_name']];

		$this->document->setTitle(strip_tags($this->language->get('text_filemanager')));

		$data['heading_title'] = strip_tags($this->language->get('text_filemanager'));

		$data['el_settings'] = $this->el_settings;
		$data['version'] = $this->load->controller('extension/clicker_elfinder/module/clicker_elfinder.getVersion');
		$data['oc_version'] = defined('VERSION') ? VERSION : 0;

		$data['connector_url'] = $this->url->link('extension/clicker_elfinder/common/filemanager.connector', $data['token_name'] . '=' . $data['user_token'], true);
		$data['settings_url'] = $this->url->link('extension/clicker_elfinder/module/clicker_elfinder', $data['token_name'] . '=' . $data['user_token'], true);

		$data['modal'] = false;
		$data['iframe'] = false;
		$data['multiple'] = '';
		$data['thumb_image'] = '';
		$data['target_image'] = '';
		$data['target_ckeditor'] = '';
		$data['CKEditorFuncNum'] = '';

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/clicker_elfinder/common/modal', $data));
	}

	public function modal($output_html = false) {
		if (!$this->user->hasPermission('access', 'extension/clicker_elfinder/module/clicker_elfinder')) {
			//$this->index_fm();
			$this->load->controller('common/filemanager');
			return;
		}

		$this->language->load('common/filemanager');
		$this->language->load('extension/clicker_elfinder/module/clicker_elfinder');

		$data['heading_title'] = strip_tags($this->language->get('text_filemanager'));

		$data['el_settings'] = $this->el_settings;
		$data['version'] = $this->load->controller('extension/clicker_elfinder/module/clicker_elfinder.getVersion');
		$data['oc_version'] = defined('VERSION') ? VERSION : 0;

		$data['token_name'] = 'user_token';
		$data['user_token'] = $this->session->data[$data['token_name']];

		$data['connector_url'] = $this->url->link('extension/clicker_elfinder/common/filemanager.connector', $data['token_name'] . '=' . $data['user_token'], true);
		$data['settings_url'] = $this->url->link('extension/clicker_elfinder/module/clicker_elfinder', $data['token_name'] . '=' . $data['user_token'], true);

		$data['modal'] = true;
		$data['iframe'] = false;

		$data['thumb_image'] = !empty($this->request->get['thumb']) ? $this->request->get['thumb'] : '';
		$data['target_image'] = !empty($this->request->get['target']) ? $this->request->get['target'] : '';
		$data['target_ckeditor'] = !empty($this->request->get['ckeditor']) ? $this->request->get['ckeditor'] : '';
		$data['multiple'] = !empty($this->request->get['multiple']) ? $this->request->get['multiple'] : '';
		$data['CKEditorFuncNum'] = !empty($this->request->get['CKEditorFuncNum']) ? $this->request->get['CKEditorFuncNum'] : '';

		if (!empty($data['CKEditorFuncNum'])) {
			$data['iframe'] = true;
			//$this->el_iframe();
			//return true;
		}

		$params = !empty($this->request->get) ? $this->request->get : [$data['token_name'] => $data['user_token']];

		if (isset($params['route'])) {
			unset($params['route']);
		}

		$data['iframe_link'] = $this->url->link('extension/clicker_elfinder/common/filemanager.iframe', http_build_query($params), true);

		if ($output_html) {
			return $this->load->view('extension/clicker_elfinder/common/modal', $data);
		} else {
			$this->response->setOutput($this->load->view('extension/clicker_elfinder/common/modal', $data));
		}
	}

	public function iframe() {
		if (!$this->user->hasPermission('access', 'extension/clicker_elfinder/common/filemanager')) {
			die('Permission extension/clicker_elfinder/common/filemanager denied!');
			return;
		}

		$this->language->load('extension/clicker_elfinder/common/filemanager');

		$data['title'] = strip_tags($this->language->get('text_filemanager'));
		$data['lang'] = $this->language->get('code');
		$data['direction'] = $this->language->get('direction');

		$data['el_settings'] = $this->el_settings;
		$data['version'] = $this->load->controller('extension/clicker_elfinder/module/clicker_elfinder.getVersion');
		$data['oc_version'] = defined('VERSION') ? VERSION : 0;

		$data['token_name'] = 'user_token';
		$data['user_token'] = $this->session->data[$data['token_name']];

		$data['connector_url'] = $this->url->link('extension/clicker_elfinder/common/filemanager.connector', $data['token_name'] . '=' . $data['user_token'], true);
		$data['settings_url'] = $this->url->link('extension/clicker_elfinder/module/clicker_elfinder', $data['token_name'] . '=' . $data['user_token'], true);

		$data['iframe'] = true;
		$data['modal'] = false;

		$data['thumb_image'] = !empty($this->request->get['thumb']) ? $this->request->get['thumb'] : '';
		$data['target_image'] = !empty($this->request->get['target']) ? $this->request->get['target'] : '';
		$data['target_ckeditor'] = !empty($this->request->get['ckeditor']) ? $this->request->get['ckeditor'] : '';
		$data['multiple'] = !empty($this->request->get['multiple']) ? $this->request->get['multiple'] : '';
		$data['CKEditorFuncNum'] = !empty($this->request->get['CKEditorFuncNum']) ? $this->request->get['CKEditorFuncNum'] : '';

		$this->response->setOutput($this->load->view('extension/clicker_elfinder/common/iframe', $data));
	}

	public function clear_image_cache() {
		$this->load->language('common/filemanager');
		$this->load->language('extension/clicker_elfinder/module/clicker_elfinder');

		$json = [];

		$modify = $this->user->hasPermission('modify', 'extension/clicker_elfinder/common/filemanager') /*&& $this->user->hasPermission('modify', 'common/filemanager')*/;

		if ($modify) {
			$imgfiles = glob(DIR_IMAGE . 'cache/*');

			if ($imgfiles) {
				foreach ($imgfiles as $imgfile) {
					$this->rmdir_recursive($imgfile);
				}
			}

			// restore empty catalog folder
			if (!is_dir(DIR_IMAGE . 'cache/catalog/')) {
				mkdir(DIR_IMAGE . 'cache/catalog/', 0777, true);
			}

			$json['message'] = $this->language->get('text_success_clear_cache');
			$json['success'] = 1;
		} else {
			$json['message'] = $this->language->get('error_permission');
			$json['error'] = 1;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function rmdir_recursive($dirname) {
		if (file_exists($dirname)) {
			if (is_dir($dirname)) {
				$dir = opendir($dirname);

				while ($filename = readdir($dir)){
					if ($filename != "." && $filename != "..") {
						$file = $dirname . "/" . $filename;
						$this->rmdir_recursive($file);
					}
				}

				closedir($dir);
				@rmdir($dirname);
			} else {
				@unlink($dirname);
			}
		}
	}

	public function connector() {
		if (!empty($_SESSION)) {
			session_write_close();
		}

		$autoload_path = 'clicker_elfinder/admin/model/common/elfinder/autoload.php';
		$autoload_full_path = DIR_EXTENSION . $autoload_path;

		if (!is_file($autoload_full_path)) {
			die('Error! File ' . $autoload_path . ' is absent!');
		}

		require_once($autoload_full_path);

		$modify = $this->user->hasPermission('modify', 'extension/clicker_elfinder/common/filemanager') /*&& $this->user->hasPermission('modify', 'common/filemanager')*/;

		$disabled = [];

		if (!$modify) {
			$disabled = ['rename', 'edit', 'upload', 'mkfile', 'mkdir', 'rm', 'put', 'cut', 'copy', 'duplicate', 'archive', 'extract', 'resize'];
		}

		$upload_allow = trim($this->config->get('config_file_mime_allowed'));

		if (empty($upload_allow)) {
			$upload_allow = "
				text/plain
				image
				application/zip
				application/x-zip
				application/x-zip-compressed
				application/rar
				application/x-rar
				application/x-rar-compressed
				application/octet-stream
				application/vnd.ms-excel
				application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
				application/vnd.oasis.opendocument.spreadsheet
				application/msword
				application/vnd.openxmlformats-officedocument.wordprocessingml.document
				application/vnd.oasis.opendocument.text
				application/pdf
				audio/mpeg
				video/quicktime
			";
		}

		$upload_allow = html_entity_decode(str_replace(["\n\r", "\r\n", "\r", "\n"], PHP_EOL, $upload_allow), ENT_QUOTES, 'UTF-8');
		$upload_allow = array_values(array_unique(array_filter(array_map('trim', explode(PHP_EOL, $upload_allow)))));

		$opts = [
			'debug' => !empty($this->el_settings['debug']),
			'commonTempPath' => $this->el_settings['tmpPath'],
			'uploadTempPath' => $this->el_settings['tmpPath'],
			'bind' => [
				'upload.presave' => []
			],
			'plugins' => [
			],
			'roots' => [
				[
					'driver'          => 'LocalFileSystem',
					'path'            => $this->el_settings['path'],
					'URL'             => $this->el_settings['URL'],
					'tmpPath'         => $this->el_settings['tmpPath'],
					'tmbPath'         => $this->el_settings['tmbPath'],
					'tmbURL'          => $this->el_settings['tmbURL'],
					'tmbCrop'         => false,
					'tmbSize'         => $this->el_settings['tmbSize'], // 100
					'tmbBgColor'      => '#FFFFFF',
					'imgLib'          => $this->el_settings['imgLib'], // auto, imagick, gd
					'mimeDetect'      => $this->el_settings['mimeDetect'], // auto, internal, finfo, mime_content_type
					//'trashHash'       => 't1_Lw', // elFinder's hash of trash folder
					'winHashFix'      => DIRECTORY_SEPARATOR !== '/', // to make hash same to Linux one on windows too
					'utf8fix'         => true,
					'uploadDeny'      => ['all'],
					//'uploadAllow'   => ['image', 'text/plain'),
					'uploadAllow'     => $upload_allow,
					'uploadOrder'     => ['deny', 'allow'],
					'accessControl'   => [$this, 'access'],
					'disabled'        => $disabled,
				],
			],
		];

		if (!empty($this->el_settings['trash'])) {
			$opts['roots'][0]['trashHash'] = 't1_Lw';
			$opts['roots'][] = [
				'id'              => '1',
				'driver'          => 'Trash',
				'path'            => $this->el_settings['path'] . '/'. $this->el_settings['hidden_prefix'] . 'trash',
				'URL'             => $this->el_settings['URL'] . '/'. $this->el_settings['hidden_prefix'] . 'trash',
				'tmbPath'         => $this->el_settings['path'] . '/'. $this->el_settings['hidden_prefix'] . 'trash-tmb/',
				'tmbURL'          => $this->el_settings['URL'] . '/'. $this->el_settings['hidden_prefix'] . 'trash-tmb/',
				'tmbCrop'         => false,
				'tmbSize'         => $this->el_settings['tmbSize'], // 100
				'tmbBgColor'      => '#FFFFFF',
				'imgLib'          => $this->el_settings['imgLib'], // auto, imagick, gd
				'mimeDetect'      => $this->el_settings['mimeDetect'], // auto, internal, finfo, mime_content_type
				'winHashFix'      => DIRECTORY_SEPARATOR !== '/', // to make hash same to Linux one on windows too
				'utf8fix'         => true,
				'uploadDeny'      => ['all'],
				'uploadAllow'     => $upload_allow,
				'uploadOrder'     => ['deny', 'allow'],      // Same as above
				//'accessControl'   => [$this, 'access'),      // grant access to the dot named folder
				//'disabled'        => $disabled,
			];
		}

		if (!empty($opts['commonTempPath']) && !is_dir($opts['commonTempPath'])) {
			mkdir($opts['commonTempPath'], 0777, true);
		}

		if (!empty($opts['uploadTempPath']) && !is_dir($opts['uploadTempPath'])) {
			mkdir($opts['uploadTempPath'], 0777, true);
		}

		if (!empty($opts['roots'])) {
			foreach ($opts['roots'] as $root) {
				if (!empty($root['path']) && !is_dir($root['path'])) {
					mkdir($root['path'], 0777, true);
				}
				if (!empty($root['tmpPath']) && !is_dir($root['tmpPath'])) {
					mkdir($root['tmpPath'], 0777, true);
				}
				if (!empty($root['tmbPath']) && !is_dir($root['tmbPath'])) {
					mkdir($root['tmbPath'], 0777, true);
				}
			}
		}

		if (!empty($this->el_settings['watermark_enable']) && !empty($this->el_settings['watermark_source']) && is_file($this->el_settings['path'] . '/' . $this->el_settings['watermark_source'])) {
			$opts['bind']['upload.presave'][] = 'Plugin.Watermark.onUpLoadPreSave';

			$opts['plugin']['Watermark'] = [
				'enable'         => !empty($this->el_settings['watermark_enable']),       // For control by volume driver
				'source'         => $this->el_settings['path'] . '/' . $this->el_settings['watermark_source'], // Path to Water mark image
				'ratio'          => isset($this->el_settings['watermark_ratio']) ? (float)$this->el_settings['watermark_ratio'] : 0.2,        // Ratio to original image (ratio > 0 and ratio <= 1)
				'position'       => isset($this->el_settings['watermark_position']) ? $this->el_settings['watermark_position'] : 'RB',       // Position L(eft)/C(enter)/R(ight) and T(op)/M(edium)/B(ottom)
				'marginX'        => isset($this->el_settings['watermark_marginX']) ? (int)$this->el_settings['watermark_marginX'] : 20,          // Margin horizontal pixel
				'marginY'        => isset($this->el_settings['watermark_marginY']) ? (int)$this->el_settings['watermark_marginY'] : 20,          // Margin vertical pixel
				'quality'        => isset($this->el_settings['watermark_quality']) ? (int)$this->el_settings['watermark_quality'] : 95,         // JPEG image save quality
				'transparency'   => isset($this->el_settings['watermark_transparency']) ? (int)$this->el_settings['watermark_transparency'] : 60,      // Water mark image transparency ( other than PNG )
				'targetType'     => IMG_WEBP|IMG_GIF|IMG_JPG|IMG_PNG|IMG_WBMP, // Target image formats ( bit-field )
				'targetMinPixel' => isset($this->el_settings['watermark_targetMinPixel']) ? (int)$this->el_settings['watermark_targetMinPixel'] : 200, // Target image minimum pixel size
				'interlace'      => IMG_WEBP|IMG_GIF|IMG_JPG|IMG_PNG, // Set interlacebit image formats ( bit-field )
				'offDropWith'    => !empty($this->el_settings['watermark_offDropWith']) ? (int)$this->el_settings['watermark_offDropWith'] : null,       // Enabled by default. To disable it if it is dropped with pressing the meta key
												// Alt: 8, Ctrl: 4, Meta: 2, Shift: 1 - sum of each value
												// In case of using any key, specify it as an array
				'onDropWith'     => !empty($this->el_settings['watermark_onDropWith']) ? (int)$this->el_settings['watermark_onDropWith'] : null        // Disabled by default. To enable it if it is dropped with pressing the meta key
												// Alt: 8, Ctrl: 4, Meta: 2, Shift: 1 - sum of each value
												// In case of using any key, specify it as an array
			];
		}

		if (!empty($this->el_settings['autoresize_enable'])) {
			$opts['bind']['upload.presave'][] = 'Plugin.AutoResize.onUpLoadPreSave';

			$opts['plugin']['AutoResize'] = [
				'enable'         => !empty($this->el_settings['autoresize_enable']),       // For control by volume driver
				'maxWidth'       => isset($this->el_settings['autoresize_maxWidth']) ? (int)$this->el_settings['autoresize_maxWidth'] : 1600,   // MaxWidth
				'maxHeight'      => isset($this->el_settings['autoresize_maxHeight']) ? (int)$this->el_settings['autoresize_maxHeight'] : 1600, // MaxHeight
				'quality'        => isset($this->el_settings['autoresize_quality']) ? (int)$this->el_settings['autoresize_quality'] : 95,       // JPEG image save quality
				'preserveExif'   => false,      // Preserve EXIF data (Imagick only)
				'forceEffect'    => false,      // For change quality or make progressive JPEG of small images
				'targetType'     => IMG_WEBP|IMG_GIF|IMG_JPG|IMG_PNG|IMG_WBMP, // Target image formats ( bit-field )
				'offDropWith'    => !empty($this->el_settings['autoresize_offDropWith']) ? (int)$this->el_settings['autoresize_offDropWith'] : null,       // Enabled by default. To disable it if it is dropped with pressing the meta key
												// Alt: 8, Ctrl: 4, Meta: 2, Shift: 1 - sum of each value
												// In case of using any key, specify it as an array
				'onDropWith'     => !empty($this->el_settings['autoresize_onDropWith']) ? (int)$this->el_settings['autoresize_onDropWith'] : null        // Disabled by default. To enable it if it is dropped with pressing the meta key
												// Alt: 8, Ctrl: 4, Meta: 2, Shift: 1 - sum of each value
												// In case of using any key, specify it as an array
			];
		}

		if (!empty($this->el_settings['sanitizer_enable'])) {
			// https://github.com/Studio-42/elFinder/blob/master/php/plugins/Sanitizer/plugin.php

			// 'upload.pre mkdir1.pre mkfile.pre rename.pre archive.pre ls.pre'
			$opts['bind']['upload.pre'] = [
				'Plugin.Sanitizer.cmdPreprocess'
			];

			// 'upload.presave paste.copyfrom'
			$opts['bind']['upload.presave paste.copyfrom'] = [
				'Plugin.Sanitizer.onUpLoadPreSave'
			];

			$opts['plugin']['Sanitizer'] = [
				'enable' => true,
				'replace' => '-',
				'callBack' => function($name, $options) {
					return $this->sanitize_filename($name, $options);
				}
			];
		}

		$connector = new \elFinderConnector(new \elFinder($opts));

		$connector->run();
	}

	/**
	 * Simple function to demonstrate how to control file access using "accessControl" callback.
	 * This method will disable accessing files/folders starting from '.' (dot)
	 *
	 * @param  string $attr attribute name (read|write|locked|hidden)
	 * @param  string $path file path relative to volume root directory started with directory separator
	 *
	 * @return bool|null
	 **/
	public function access($attr, $path, $data, $volume) {
		// if file/folder begins with '.' (dot)
		if (strpos(basename($path), '.') === 0) {
			// set read+write to false, other (locked+hidden) set to true
			return !($attr == 'read' || $attr == 'write');
		}

		// if file/folder begins with system '_elf_' prefix (dot)
		if (!empty($this->el_settings['hidden_prefix']) && strpos(basename($path), $this->el_settings['hidden_prefix']) === 0) {
			return !($attr == 'read' || $attr == 'write');
		}

		// elFinder decide it itself
		return null;
	}

	private $translit_array = [];
	private $replace_array = [];

	private function sanitize_filename($filename, $options) {
		if (empty($this->el_settings['sanitizer_enable'])) return $filename;

		$name = pathinfo($filename, PATHINFO_FILENAME);
		$ext = pathinfo($filename, PATHINFO_EXTENSION);

		// Replace chars
		if (!empty($this->el_settings['sanitizer_replace']) && !empty($this->el_settings['sanitizer_replace_chars'])) {
			if (empty($this->replace_array)) {
				$chars = array_unique(explode(',', trim($this->el_settings['sanitizer_replace_chars'], ', ')));
				$chars = array_map('trim', $chars);
				$chars = array_filter($chars);

				foreach ($chars as $char) {
					$char = explode('=>', $char);

					if ($char[0] == '') continue;
					if ($char[0] == '|space|') $char[0] = ' ';
					if ($char[0] == '|comma|') $char[0] = ',';

					$this->replace_array[$char[0]] = !empty($char[1]) ? $char[1] : '';
				}
			}

			$name = str_replace(array_keys($this->replace_array), array_values($this->replace_array), $name);
		}

		// Translit chars
		if (!empty($this->el_settings['sanitizer_translit']) && !empty($this->el_settings['sanitizer_translit_chars'])) {
			if (empty($this->translit_array)) {
				$chars = array_unique(explode(',', trim($this->el_settings['sanitizer_translit_chars'], ', ')));
				$chars = array_map('trim', $chars);
				$chars = array_filter($chars);

				foreach ($chars as $char) {
					$char = explode('=>', $char);

					if ($char[0] == '') continue;

					$this->translit_array[$char[0]] = !empty($char[1]) ? $char[1] : '';
					$upper = oc_strtoupper($char[0]);
					$lower = oc_strtolower($char[0]);

					if ($upper != $char[0]) {
						$this->translit_array[$upper] = !empty($char[1]) ? oc_strtoupper($char[1]) : '';
					}

					if ($lower != $char[0]) {
						$this->translit_array[$lower] = !empty($char[1]) ? oc_strtolower($char[1]) : '';
					}
				}
			}

			$name = str_ireplace(array_keys($this->translit_array), array_values($this->translit_array), $name);
		}

		if (!empty($this->el_settings['sanitizer_case'])) {
			if ($this->el_settings['sanitizer_case'] == 'upper') {
				$name = oc_strtoupper($name);
			} else if ($this->el_settings['sanitizer_case'] == 'lower') {
				$name = oc_strtolower($name);
			} else if ($this->el_settings['sanitizer_case'] == 'capitalize') {
				$name = oc_strtoupper(oc_substr($name, 0, 1)) . oc_strtolower(oc_substr($name, 1));
			}
		}

		if (!empty($this->el_settings['sanitizer_case_ext'])) {
			if ($this->el_settings['sanitizer_case_ext'] == 'upper') {
				$ext = oc_strtoupper($ext);
			} else if ($this->el_settings['sanitizer_case_ext'] == 'lower') {
				$ext = oc_strtolower($ext);
			}
		}

		$name = trim($name);
		if ($this->el_settings['sanitizer_trim_chars']) {
			$name = trim(trim($name, $this->el_settings['sanitizer_trim_chars']));
		}

		$ext = trim($ext);
		if ($this->el_settings['sanitizer_trim_chars']) {
			$ext = trim(trim($ext, $this->el_settings['sanitizer_trim_chars']));
		}

		return $name . (!empty($ext) ? '.' . $ext : '');
	}

}