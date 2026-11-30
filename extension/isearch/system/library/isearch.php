<?php
namespace ISenseLabs\Library;

use \Opencart\System\Helper as Helper;

/**
 * Table of Content:
 * 
 * @author  iSenseLabs
 * @link    https://www.isenselabs.com
 */
class iSearch extends \Opencart\System\Engine\Model
{
	private $version = '5.0.0';
	private static $data = [];

	public $defaultSetting = [
		'status'     => '0',
		'license'    => [],
		'licensedOn' => '',
	];
	public $defaultEngine = [
		// Tab Setting
		'status'    => 0,
		'name'      => 'New Engine',
		'store'     => [0],
		'search_in' => [
			'name'             => 1,
			'model'            => 1,
			'meta_description' => 1,
			'meta_keyword'     => 1,
			'meta_title'       => 1,
			'sku'              => 1,
			'tag'              => 1
		],
		'category_search' => 0,
		'category_search_in' => [
			'name'             => 1,
			'description'      => 1,
		],

		// Tab Advanced
		'language'        => 'single',
		'instant'         => 1,
		'standard'        => 1,
		'fulltext'        => 1,
		'keyword_length'  => 3,
		'strictness'      => 'moderate',
		'sort'            => 'general_sort_order_asc',
		'singularization' => 0,
		'exclude'         => [],
		'spell'           => [
			[
				'search'  => '/\s+and\s+/i',
				'replace' => ' '
			],
			[
				'search'  => '/\s+or\s+/i',
				'replace' => ' '
			],
			[
				'search'  => 'cnema',
				'replace' => 'cinema'
			],
		],

		// Design
		'selector'         => '#search input',
		'width'            => 'fixed',
		'width_value'      => 100,
		'width_unit'       => '%',
		'height'           => 'auto',
		'height_value'     => 400,
		'height_unit'      => 'px',
		'highlight'        => 1,
		'highlight_value'  => '#FFFAAA',
		'product_limit'    => 5,
		'suggestion'       => 1,
		'suggestion_limit' => 5,
		'image'            => 1,
		'image_width'      => 64,
		'image_height'     => 64,
		'model'            => false,
		'price'            => 1,
		'product_total'    => 1,
		'css'              => '',

		// Tab Localisation
		'text' => [
			0 => [
				'heading_suggestion' => 'Search Term Suggestions',
				'heading_categories' => 'Category Results',
				'heading_results'    => 'Top Product Results',
				'more'               => 'View All Results',
				'total_products'     => '%s product(s)',
				'loading'            => 'Loading. Please wait...',
				'nothing'            => 'No Results Found',
			],
		],
	];

	public function __construct($registry) {
		$this->registry = $registry;

		include_once(DIR_EXTENSION . 'isearch/system/library/library.php');
		include_once(DIR_EXTENSION . 'isearch/system/library/query.php');

		self::$data = &$this->session->data['isl_isearch'];
	}

	public function getVersion()
	{
		return $this->version;
	}

	public function getSetting(int $store_id = 0)
	{
		$this->load->model('setting/setting');

		$data = [];
		$settings = $this->model_setting_setting->getSetting('module_isearch', $store_id);

		foreach ($this->defaultSetting as $key => $value) {
			$data[$key] = $value;

			if (isset($settings['module_isearch_' . $key])) {
				$data[$key] = $settings['module_isearch_' . $key];
			}
		}

		return $data;
	}

	/**
	 * Get engines with status enabled for current store
	 *
	 * @return array
	 */
	public function getActiveEngine()
	{
		$engine  = [];
		$modules = $this->db->query("SELECT * FROM `" . DB_PREFIX . "module` WHERE `code` = 'isearch.isearch' ORDER BY `module_id` DESC")->rows;

		foreach ($modules as $module) {
			if (!$engine) {
				$engineInfo = json_decode($module['setting'], true);
				if ($engineInfo['status'] && in_array($this->config->get('config_store_id'), $engineInfo['store'])) {
					$engine = $engineInfo;
					$engine['module_id'] = $module['module_id'];

					if (!empty($engineInfo['text'][$this->config->get('config_language_id')])) {
						$engine['text'] = $engineInfo['text'][$this->config->get('config_language_id')];
					}
				}
			}
		}

		$this->setData('engine', $engine);

		return $engine;
	}

	public function iterateFields(string $folder = 'field')
	{
		$fields = [];
		$files  = scandir(DIR_EXTENSION . 'isearch/system/library/' . $folder);

		foreach ($files as $file) {
			if (in_array($file, array('.', '..'))) {
				continue;
			}

			$key = basename($file, '.php');
			$fields[] = [
				'name'  => $key,
				'class' => 'ISenseLabs\\Library\\iSearch\\Field\\' . $key,
				'file'  => DIR_EXTENSION . 'isearch/system/library/field/' . $file,
			];
		}


		return $fields;
	}

	public function loadField(string $field)
	{
		include_once DIR_EXTENSION . 'isearch/system/library/field/' . $field . '.php';
		$class = 'ISenseLabs\\Library\\iSearch\\Field\\' . $field;

		return new $class($this->registry);
	}

	// =========================================================================
	// Helper functions
	// =========================================================================

	public function getData($key = '', $default = null)
	{
		if (!$key) {
			return self::$data ?? [];
		}

		$nodes = self::$data;
		foreach (explode('.', $key) as $segment) {
			if (!is_array($nodes) || !$this->hasData($segment, $nodes)) {
				return $default;
			}

			$nodes = &$nodes[$segment];
		}

		return $nodes;
	}

	public function setData($key, $value)
	{
		self::$data[$key] = $value;
	}

	public function hasData($key, $pool = [])
	{
		if ($pool === []) {
			$pool = self::$data;
		}
		return array_key_exists($key, $pool);
	}

	public function removeData($key)
	{
		unset(self::$data[$key]);
	}

	public function clearData()
	{
		self::$data = [];
	}
}
