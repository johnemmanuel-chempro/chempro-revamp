<?php

namespace ISenseLabs\Library\iSearch;

class CategoryCache extends Library
{
	const TABLE_NAME = '%sisearch_category_cache_%s';
	const STEP_LIMIT = 5000;
	const FULLTEXT_ALTER_LIMIT = 100000;

	protected $module_id;
	protected $table_name;

	public function __construct($registry, $module_id) {
		parent::__construct($registry);

		$this->load->model('setting/module');

		$this->module_id = (int)$module_id;
		$this->table_name = self::generateTableName((int)$module_id);
	}

	public static function generateTableName($module_id) {
		return sprintf(self::TABLE_NAME, DB_PREFIX, $module_id);
	}

	/**
	 * Table isearch_cache_N statistic
	 *
	 * @return array
	 */
	public function getInfo() {
		$info = array();

		$module_info = $this->model_setting_module->getModule($this->module_id);

		$info['category_count_not_cached'] = $this->countCacheItems(true);
		$info['category_count_cached'] = $this->countCacheItems(false);
		$info['category_last_cache'] = !empty($module_info['last_cache']) ? (int)$module_info['last_cache'] : 0;
		$info['category_last_cache_step_time'] = !empty($module_info['last_cache_step_time']) ? (int)$module_info['last_cache_step_time'] : 0;

		return $info;
	}

	public function getTableName() {
		return $this->table_name;
	}

	public function dropTable() {
		$this->db->query("DROP TABLE `" . $this->table_name . "`");
	}

	/**
	 * Populates in chunks the cache table (repeat until done becomes true).
	 */
	public function step() {
		// Find self::STEP_LIMIT not cached categories and add them to the cache
		$this->setErrorHandler();

		ini_set('max_execution_time', 450);

		$this->db->query("SET SESSION group_concat_max_len = 1000000;");
		
		$settings = $this->model_setting_module->getModule($this->module_id);

		$start_cache_id = 0;
		$start_id_query = $this->db->query("SELECT iscc.isearch_category_cache_id FROM `" . $this->table_name . "` iscc WHERE iscc.cached=0 ORDER BY iscc.isearch_category_cache_id ASC LIMIT 0,1");

		if (!empty($start_id_query->row['isearch_category_cache_id'])) {
			$start_cache_id = (int)$start_id_query->row['isearch_category_cache_id'];
		}

		$start_id = $start_cache_id;
		$end_id = $start_id + self::STEP_LIMIT;

		$start = microtime(true);
		$this->db->query($this->insertStatement() . " WHERE iscc.cached=0 AND iscc.isearch_category_cache_id >= " . $start_id . " AND iscc.isearch_category_cache_id < " . $end_id);
		$end = microtime(true);

		$settings['last_cache_step_time'] = $end - $start;

		$settings['last_cache'] = time();

		$this->editModule($this->module_id, $settings);

		$this->restoreErrorHandler();
	}

	public function optimize() {
		$this->db->query("OPTIMIZE TABLE `" . $this->table_name . "`");
	}

	public function belowAlterLimit() {
		$result = $this->db->query("SELECT COUNT(iscc.isearch_category_cache_id) as total FROM `" . $this->table_name . "` iscc");

		return (int)$result->row['total'] <= self::FULLTEXT_ALTER_LIMIT;
	}

	public function setFullTextIndexes() {
		$fulltext = array();

		$module_info = $this->model_setting_module->getModule($this->module_id);

		// Search data
		if ($module_info['language'] == 'single') {
			// Single language
			foreach ($this->getLanguageIds() as $language_id) {
				$column_name = 'search_data_' . $language_id;
				$fulltext[] = $column_name;
			}
		} else {
			// All languages
			$column_name = 'search_data';
			$fulltext[] = $column_name;
		}

		if ((bool)$module_info['fulltext']) {
			foreach ($fulltext as $column_name) {
				if (!$this->fulltextIndexExists($column_name)) {
					$this->db->query("ALTER TABLE `" . $this->table_name . "` ADD FULLTEXT `" . $column_name . "` (`" . $column_name . "`)");
				}
			}
		}
	}

	public function truncate() {
		$this->db->query("TRUNCATE TABLE `" . $this->table_name . "`");
	}

	protected function countCacheItems($not_cached) {
		$count = 0;

		$module_info = $this->model_setting_module->getModule($this->module_id);
		$stores = array_keys($module_info['store']);

		if ($not_cached) {
			$condition = "iscc.cached=0";
		} else {
			$condition = "iscc.cached!=0";
		}

		$sql = "SELECT COUNT(iscc.isearch_category_cache_id) as total FROM `" . $this->table_name . "` iscc WHERE " . $condition;

		return (int)$this->db->query($sql)->row['total'];
	}

	protected function fulltextIndexExists($name) {
		$result = $this->db->query("SHOW INDEXES FROM `" . $this->table_name . "`");

		foreach ($result->rows as $index) {
			if ($index['Index_type'] == 'FULLTEXT' && $index['Key_name'] == $name) {
				return true;
			}
		}

		return false;
	}

	protected function editModule($module_id, $data) {
		$this->db->query("UPDATE `" . DB_PREFIX . "module` SET `name` = '" . $this->db->escape($data['name']) . "', `setting` = '" . $this->db->escape(json_encode($data)) . "' WHERE `module_id` = '" . (int)$module_id . "'");
	}

	protected function wrapInBrackets($item) {
		return '(' . $item . ')';
	}

	protected function errorHandler($severity, $message, $file, $line) {
		if (error_reporting() == 0 || $severity == E_STRICT) return;

		throw new \Exception($message . " in file " . $file . " on line " . $line);
	}

	protected function setErrorHandler() {
		set_error_handler(array($this, 'errorHandler'));
	}

	protected function restoreErrorHandler() {
		restore_error_handler();
	}

	protected function getSettingKey() {
		$module_info = $this->model_setting_module->getModule($this->module_id);

		$keys = array(
			'store',
			'category_search_in',
			'language',
			'fulltext'
		);

		$setting_key = array();

		$setting_key['language_ids'] = $this->getLanguageIds();

		foreach ($module_info as $key => $value) {
			if (in_array($key, $keys)) {
				$setting_key[$key] = $value;
			}
		}

		ksort($setting_key);

		return md5(json_encode($setting_key));
	}

	protected function getTable() {
		$sql = "SELECT TABLE_NAME, TABLE_COMMENT FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME='" . $this->table_name . "' AND TABLE_SCHEMA='" . DB_DATABASE . "'";

		$result = $this->db->query($sql);

		if ($result->num_rows > 0) {
			return $result->row;
		}

		return false;
	}

	public function initTable() {
		$setting_key = $this->getSettingKey();

		if (false !== $result = $this->getTable()) {
			if ($result['TABLE_COMMENT'] != $setting_key) {
				$this->dropTable();
			}
		}

		if (false === $this->getTable()) {
			$create = "CREATE TABLE `" . $this->table_name . "` (
			  " . $this->createStatement() . "
			) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='" . $setting_key . "';";

			$this->db->query($create);
		}
	}

	/**
	 * Refill table to match with the number of categories.
	 */
	public function refillTable() {
		$module_info = $this->model_setting_module->getModule($this->module_id);
		$stores = array_keys($module_info['store']);

		$this->db->query("REPLACE DELAYED INTO `" . $this->table_name . "` (category_id) SELECT DISTINCT c2s.category_id FROM `" . DB_PREFIX . "category_to_store` c2s LEFT JOIN `" . $this->table_name . "` iscc ON (c2s.category_id = iscc.category_id) LEFT JOIN `" . DB_PREFIX . "category` c ON (c.category_id = c2s.category_id) WHERE c.category_id IS NOT NULL AND c2s.store_id IN (" . implode(",", $stores) . ") AND iscc.category_id IS NULL");

		$this->db->query("DELETE FROM `" . $this->table_name . "` WHERE category_id NOT IN (SELECT c.category_id FROM `" . DB_PREFIX . "category` c)");
	}

	public function updateCachePerCategoryIds($category_ids) {
		$this->db->query("REPLACE DELAYED INTO `" . $this->table_name . "` (category_id) VALUES " . implode(",", array_map(array($this, 'wrapInBrackets'), $category_ids)));

		$this->db->query($this->insertStatement() . " WHERE iscc.category_id IN (" . implode(",", $category_ids) . ")");
	}

	protected function getLanguageIds() {
		$this->load->model('localisation/language');

		$result = array();

		foreach ($this->model_localisation_language->getLanguages() as $language) {
			$result[] = $language['language_id'];
		}

		return $result;
	}

	protected function insertStatement() {
		$update = array();
		$update[] = "`cached`=1";

		$values = array();
		$fields = array();

		$values[] = "c.category_id as category_id";
		$values[] = "1 as cached";

		$fields[] = "category_id";
		$fields[] = "cached";

		$module_info = $this->model_setting_module->getModule($this->module_id);

		$is_multilingual = $module_info['language'] == 'all';

		if ($is_multilingual) {
			// All languages
			$columns = array();

			foreach (array_keys($module_info['category_search_in']) as $field) {
				$columns[] = $this->loadField($field)->select($is_multilingual, ' ');
			}

			$values[] = "CONCAT_WS(' ', " . implode(',', array_map(array($this, 'wrapInBrackets'), $columns)) . ") as search_data";
			$fields[] = "search_data";
			$update[] = "`search_data`=CONCAT_WS(' ', " . implode(',', array_map(array($this, 'wrapInBrackets'), $columns)) . ")";
		} else {
			$previous_language_id = $this->config->get('config_language_id');

			// Single language
			foreach ($this->getLanguageIds() as $language_id) {
				$this->config->set('config_language_id', $language_id);

				$columns = array();

				foreach (array_keys($module_info['category_search_in']) as $field) {
					$columns[] = $this->loadField($field)->select($is_multilingual, ' ');
				}

				$values[] = "CONCAT_WS(' ', " . implode(',', array_map(array($this, 'wrapInBrackets'), $columns)) . ") as search_data_" . $language_id;
				$fields[] = "search_data_" . $language_id;
				$update[] = "`search_data_" . $language_id . "`=CONCAT_WS(' ', " . implode(',', array_map(array($this, 'wrapInBrackets'), $columns)) . ")";
			}

			$this->config->set('config_language_id', $previous_language_id);
		}

		return "UPDATE LOW_PRIORITY `" . $this->table_name . "` iscc LEFT JOIN `" . DB_PREFIX . "category` c ON (c.category_id = iscc.category_id) SET " . implode(",", $update);
	}

	protected function loadField($field) {
		include_once DIR_EXTENSION . 'isearch/system/library/categoryfield/' . $field . '.php';
		$class = 'ISenseLabs\\Library\\iSearch\\CategoryField\\' . $field;

		return new $class($this->registry);
	}

	protected function createStatement() {
		$columns = array(
			'isearch_category_cache_id' => 'int(11) AUTO_INCREMENT NOT NULL',
			'category_id' => 'int(11) NOT NULL',
			'cached' => 'tinyint(1) NOT NULL DEFAULT "0"'
		);

		$module_info = $this->model_setting_module->getModule($this->module_id);

		// Search data
		if ($module_info['language'] == 'single') {
			// Single language
			foreach ($this->getLanguageIds() as $language_id) {
				$column_name = 'search_data_' . $language_id;
				$columns[$column_name] = 'mediumtext';
			}
		} else {
			// All languages
			$column_name = 'search_data';
			$columns[$column_name] = 'mediumtext';
		}

		// Return result
		$result = array();

		foreach ($columns as $name => $definition) {
			$result[] = '`' . $name . '` ' . $definition; 
		}

		$result[] = "PRIMARY KEY `isearch_category_cache_id` (`isearch_category_cache_id`)";
		$result[] = "UNIQUE KEY `category_id` (`category_id`)";
		$result[] = "KEY `cached` (`cached`)";

		return implode(', ', $result);
	}
}
