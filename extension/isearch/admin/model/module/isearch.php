<?php
namespace Opencart\Admin\Model\Extension\iSearch\Module;

class iSearch extends \Opencart\System\Engine\Model
{
	public function getEngineStores(array $stores)
	{
		$result = array();

		$this->load->model('setting/store');

		foreach ($stores as $store_id) {
			if ($store_id == 0) {
				$name = $this->config->get('config_name');
			} else {
				$store_info = $this->model_setting_store->getStore($store_id);
				$name = $store_info['name'];
			}

			$result[$store_id] = array(
				'name' => $name,
				'is_default' => $store_id == 0
			);
		}

		return $result;
	}

	public function clearSuggestions(int $module_id)
	{
		$this->db->query("TRUNCATE TABLE `" . DB_PREFIX . "isearch_suggestion`");
	}

	public function hasFulltextStopWords()
	{
		$sql = "SHOW VARIABLES LIKE 'ft_stopword_file'";
		return !empty($this->db->query($sql)->row['Value']);
	}

	public function getFulltextMinWordLength()
	{
		$sql = "SHOW VARIABLES LIKE 'ft_min_word_len'";
		return $this->db->query($sql)->row['Value'];
	}

	public function getLastProductId()
	{
		return (int)$this->db->query(
			"SELECT product_id FROM `" . DB_PREFIX . "product` ORDER BY product_id DESC LIMIT 0,1"
		)->row['product_id'];
	}

	public function updateCachePerProductIds(array $product_ids)
	{
		$this->load->model('setting/module');
		$modules = $this->model_setting_module->getModulesByCode('isearch.isearch');

		foreach ($modules as $module) {
			$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $module['module_id']);
			$cache->updateCachePerProductIds($product_ids);
		}
	}

	public function updateCachePerCategoryIds($category_ids) {
		$this->load->model('setting/module');
		$modules = $this->model_setting_module->getModulesByCode('isearch.isearch');

		foreach ($modules as $module) {
			if ($this->checkTable('isearch_category_cache_' . $module['module_id'])) {
				$categoryCache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $module['module_id']);
				$categoryCache->updateCachePerCategoryIds($category_ids);
			}
		}
	}

	public function checkTable($table)
	{
		$tables = $this->db->query("SHOW TABLES LIKE '" . DB_PREFIX . $table . "';");

		if ($tables->num_rows) {
			return true;
		}
		return false;
	}

	public function dropCacheTable($module_id) {
		$cache_name = \ISenseLabs\Library\iSearch\Cache::generateTableName($module_id);

		$sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME LIKE '" . $cache_name . "' AND TABLE_SCHEMA='" . DB_DATABASE . "'";

		$result = $this->db->query($sql);

		if ($result->num_rows > 0) {
			foreach ($result->rows as $row) {
				$this->db->query("DROP TABLE IF EXISTS `" . $row['TABLE_NAME'] . "`");
			}
		}

		$category_cache_name = \ISenseLabs\Library\iSearch\CategoryCache::generateTableName($module_id);
		$sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME LIKE '" . $category_cache_name . "' AND TABLE_SCHEMA='" . DB_DATABASE . "'";
		$result = $this->db->query($sql);

		if ($result->num_rows > 0) {
			foreach ($result->rows as $row) {
				$this->db->query("DROP TABLE IF EXISTS `" . $row['TABLE_NAME'] . "`");
			}
		}
	}

	// =========================================================================

	private $indexes = array(
		array(
			'table'  => 'product_option_value',
			'column' => 'product_option_id',
			'length' => null,
		),
		array(
			'table'  => 'product_option_value',
			'column' => 'product_id',
			'length' => null,
		),
		array(
			'table'  => 'product_option_value',
			'column' => 'option_id',
			'length' => null,
		),
		array(
			'table'  => 'product_option',
			'column' => 'option_id',
			'length' => null,
		),
		array(
			'table'  => 'product_option',
			'column' => 'product_id',
			'length' => null,
		),
		array(
			'table'  => 'tax_rule',
			'column' => 'based',
			'length' => 10
		),
		array(
			'table'  => 'zone_to_geo_zone',
			'column' => 'country_id',
			'length' => null
		),
		array(
			'table'  => 'attribute_description',
			'column' => 'name',
			'length' => 10
		),
		array(
			'table'  => 'product_attribute',
			'column' => 'text',
			'length' => 10
		),
		array(
			'table'  => 'seo_url',
			'column' => 'keyword',
			'length' => 10
		)
	);

	public function install()
	{
		$this->db->query(
			"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "isearch_suggestion` (
				`isearch_suggestion_id` int(11) NOT NULL AUTO_INCREMENT,
				`keyword` varchar(255) NOT NULL,
				`products` int(11) NOT NULL,
				PRIMARY KEY (`isearch_suggestion_id`),
				UNIQUE KEY `keyword` (`keyword`),
				KEY `products` (`products`)
			)"
		);

		$this->createIndexes();
		$this->setupEvents();
	}

	public function uninstall()
	{
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "isearch_suggestion`");
		$this->dropCacheTable("%");

		$this->dropIndexes();
		$this->deleteEvents();

		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `code` = 'module_isearch'");
	}

	public function createIndexes()
	{
		foreach ($this->indexes as $index) {
			$name   = 'isearch_' . $index['column'];
			$table  = DB_PREFIX . $index['table'];
			$length = is_null($index['length']) ? "" : "(" . $index['length'] . ")";

			if (!$this->indexExists($table, $name)) {
				$this->db->query("ALTER TABLE `" . $table . "` ADD INDEX " . $name . " (" . $index['column'] . $length . ")");
			}
		}
	}

	public function indexExists($table, $name)
	{
		foreach ($this->db->query("SHOW INDEX FROM " . $table)->rows as $index) {
			if ($index['Key_name'] == $name) {
				return true;
			}
		}

		return false;
	}

	public function dropIndexes()
	{
		foreach ($this->indexes as $index) {
			$name = 'isearch_' . $index['column'];
			$table = DB_PREFIX . $index['table'];

			if ($this->indexExists($table, $name)) {
				$this->db->query("ALTER TABLE `" . $table . "` DROP INDEX " . $name);
			}
		}
	}

	public function setupEvents()
	{
		$this->deleteEvents();
		$this->addEvents();
	}

	public function deleteEvents()
	{
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('isearch');
	}

	public function addEvents()
	{
		$this->load->model('setting/event');

		// Front site
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'iSearch init',
			'trigger'     => 'catalog/view/common/search/after',
			'action'      => 'extension/isearch/module/isearch.eventInit',
			'status'      => true,
			'sort_order'  => 0,
		]);
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Load required assets',
			'trigger'     => 'catalog/controller/common/header/before',
			'action'      => 'extension/isearch/module/isearch.eventLoadAssets',
			'status'      => true,
			'sort_order'  => 0,
		]);
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Get products list',
			'trigger'     => 'catalog/model/catalog/product/getProducts/before',
			'action'      => 'extension/isearch/module/isearch.eventGetProducts',
			'status'      => true,
			'sort_order'  => 0,
		]);
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Get total products',
			'trigger'     => 'catalog/model/catalog/product/getTotalProducts/before',
			'action'      => 'extension/isearch/module/isearch.eventGetTotalProducts',
			'status'      => true,
			'sort_order'  => 0,
		]);

		// Admin site
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Update DB cache if product changed',
			'trigger'     => 'admin/model/setting/module/deleteModule/after',
			'action'      => 'extension/isearch/module/isearch.eventDeleteModule',
			'status'      => true,
			'sort_order'  => 0,
		]);

		// Admin site - product
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Update DB cache if product changed',
			'trigger'     => 'admin/model/catalog/product/addProduct/after',
			'action'      => 'extension/isearch/module/isearch.eventAddProduct',
			'status'      => true,
			'sort_order'  => 0,
		]);
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Update DB cache if product changed',
			'trigger'     => 'admin/model/catalog/product/editProduct/after',
			'action'      => 'extension/isearch/module/isearch.eventEditProduct',
			'status'      => true,
			'sort_order'  => 0,
		]);
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Update DB cache if product changed',
			'trigger'     => 'admin/model/catalog/product/deleteProduct/after',
			'action'      => 'extension/isearch/module/isearch.eventEditProduct',
			'status'      => true,
			'sort_order'  => 0,
		]);
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Update DB cache if product changed',
			'trigger'     => 'admin/model/catalog/product/copyProduct/after',
			'action'      => 'extension/isearch/module/isearch.eventCopyProduct',
			'status'      => true,
			'sort_order'  => 0,
		]);

		// Admin site - category
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Update DB cache if category changed',
			'trigger'     => 'admin/model/catalog/category/addCategory/after',
			'action'      => 'extension/isearch/module/isearch.eventAddCategory',
			'status'      => true,
			'sort_order'  => 0,
		]);
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Update DB cache if category changed',
			'trigger'     => 'admin/model/catalog/category/editCategory/after',
			'action'      => 'extension/isearch/module/isearch.eventEditCategory',
			'status'      => true,
			'sort_order'  => 0,
		]);
		$this->model_setting_event->addEvent([
			'code'        => 'isearch',
			'description' => 'Update DB cache if category changed',
			'trigger'     => 'admin/model/catalog/category/deleteCategory/after',
			'action'      => 'extension/isearch/module/isearch.eventEditCategory',
			'status'      => true,
			'sort_order'  => 0,
		]);
	}
}
