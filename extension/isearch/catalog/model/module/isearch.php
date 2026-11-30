<?php
namespace Opencart\Catalog\Model\Extension\iSearch\Module;

class iSearch extends \Opencart\System\Engine\Model
{
	protected $filter_data;
	protected $total = 0;

	public function __construct($registry)
	{
		parent::__construct($registry);

		$this->loadExtLibrary();
		$this->isearch->getActiveEngine();

		if ($this->isearch->getData('engine.status')) {
			include_once DIR_EXTENSION . 'isearch/system/library/cache.php';
			include_once DIR_EXTENSION . 'isearch/system/library/categorycache.php';
		}
	}

	public function shouldUseStandardResults(): bool
	{
		return (bool)$this->isearch->getData('engine.status')
			&& (bool)$this->isearch->getData('engine.standard');
	}

	/**
	 * Match instant ajax dropdown filters/sort on the product/search results page.
	 */
	public function prepareStandardSearchFilterData(array $filter_data, bool $use_engine_sort = true): array
	{
		if (!empty($filter_data['filter_search']) && empty($filter_data['filter_name'])) {
			$filter_data['filter_name'] = $filter_data['filter_search'];
		}

		$this->load->model('catalog/category');

		$medcan_category_id = (int)$this->config->get('config_medcan_category_id');

		if ($medcan_category_id && !$this->model_catalog_category->hasAccessIfMedican($medcan_category_id)) {
			$filter_data['filter_medcan'] = true;
		}

		$at_category_id = (int)$this->config->get('config_smoking_cessation_at_category_id');

		if ($at_category_id < 1) {
			$at_category_id = 552;
		}

		if ($at_category_id && !$this->model_catalog_category->hasAccessIfSmokingCessation($at_category_id)) {
			$filter_data['filter_smoking_cessation_at'] = true;
		}

		if ($use_engine_sort) {
			unset($filter_data['sort'], $filter_data['order']);
		}

		return $filter_data;
	}

	public function getProducts(array $filter_data)
	{
		$this->setFilterData($filter_data);

		$products = $this->cachedSearch();

		if ($products && isset($filter_data['filter_name'])) {
			$this->saveSuggestion($filter_data['filter_name'], $this->total);
		}

		// {HOOK_GET_PRODUCTS}

		return $products;
	}

	public function getCategories($search) {
		$this->filter_data = array('filter_name' => $search);
		$categories = $this->getCache('isearch_category');

		if (!$categories) {
			$categories = array();
			$keywords   = array_map('trim', explode(' ', $search));

			if ($keywords && (bool)$this->isearch->getData('engine.category_search')) {
				$where = array();
				$keywords_where = array();

				$column = 'iscc.search_data_' . $this->config->get('config_language_id');
				if ($this->isearch->getData('engine.language') == 'all') {
					$column = 'iscc.search_data';
				}

				foreach ($keywords as $word) {
					if ((bool)$this->isearch->getData('engine.fulltext') && $this->inFulltextLimit($word)) {
						if ($this->isearch->getData('engine.strictness') == 'high') {
							$fulltext_match = "\"" . $this->db->escape($word) . "\"";
						} else {
							$fulltext_match = "+" . $this->db->escape($word) . "*";
						}

						$keywords_where[] = "MATCH(" . $column . ") AGAINST ('" . $fulltext_match . "' IN BOOLEAN MODE)";
					} else {
						$keywords_where[] = $column . " LIKE '%" . $this->db->escape($word) . "%'";
					}
				}

				if (!empty($keywords_where)) {
					if ($this->isearch->getData('engine.strictness') == 'low') {
						$where[] = '(' . implode(' OR ', $keywords_where) . ')';
					} else {
						$where[] = '(' . implode(' AND ', $keywords_where) . ')';
					}
				}

				$categoryCache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $this->isearch->getData('engine.module_id'));

				$sql = "SELECT c.category_id, cd.name, IF (c.sort_order > 0, c.sort_order, 99999) as category_order
					FROM `" . DB_PREFIX . "category` c
						LEFT JOIN `" . DB_PREFIX . "category_description` cd ON (c.category_id = cd.category_id)
						LEFT JOIN `" . $categoryCache->getTableName() . "` iscc ON (c.category_id = iscc.category_id)";

				$sql .= " WHERE cd.language_id = '" . (int)$this->config->get('config_language_id') . "'";
				if (!empty($where)) {
					$sql .= ' AND ' . implode(' AND ', $where);
				}

				$sql .= " GROUP BY c.category_id";
				$sql .= " ORDER BY category_order ASC, cd.name ASC";
				$sql .= " LIMIT 0, 5";

				$results = $this->db->query($sql);

				foreach ($results->rows as $category) {
					$categories[] = array(
						'category_id' => $category['category_id'],
						'name'        => htmlspecialchars(htmlspecialchars_decode($category['name'], ENT_QUOTES), ENT_QUOTES),
						'href'        => preg_replace('~^https?:~i', '', html_entity_decode($this->url->link('product/category', 'path=' . $category['category_id'], true)))
					);
				}

				$this->setCache('isearch_category', $categories);
			}
		}

		return $categories;
	}

	public function getAllProducts() {
		$this->db->query("SET SESSION group_concat_max_len = 1000000;");

		$sql = "SELECT p.product_id, p.sort_order, p.medcan";
		$sql .= $this->selectSearchIns();
		$sql .= $this->selectLengthSorts();
		$sql .= $this->selectMatchSorts();
		$sql .= " FROM `" . DB_PREFIX . "product_to_store` p2s";
		$sql .= " LEFT JOIN " . DB_PREFIX . "product p ON (p.product_id = p2s.product_id) WHERE p.status = '1' AND p.date_available <= NOW() AND (COALESCE(p.admin_only_product, 0) = 0) AND (COALESCE(p.freebie, 0) = 0) AND p2s.store_id = " . $this->config->get('config_store_id');
		$this->load->model('catalog/product');
		$sql .= $this->model_catalog_product->excludeCompoundedMedicineSql('p');

		if ($exclude_where = $this->getExcludeWheres()) {
			$sql .= " AND " . implode(" AND ", $exclude_where);
		}

		$sql .= " GROUP BY p.product_id ORDER BY p.product_id ASC LIMIT 0,10000";

		return $this->db->query($sql)->rows;
	}

	public function getTotalProducts(array $filter_data)
	{
		$this->setFilterData($filter_data);

		$this->cachedSearch();

		return $this->total;
	}

	public function saveSuggestion(string $keyword, $products)
	{
		$exists_longer = 0 < (int)$this->db->query("SELECT COUNT(*) as count FROM " . DB_PREFIX . "isearch_suggestion WHERE keyword LIKE '" . $this->db->escape($keyword) . "%' AND keyword != '" . $this->db->escape($keyword) . "'")->row['count'];

		if (!$exists_longer) {
			$this->db->query(
				"DELETE FROM " . DB_PREFIX . "isearch_suggestion
				WHERE '" . $this->db->escape($keyword) . "' LIKE CONCAT(keyword, '%')
					AND keyword != '" . $this->db->escape($keyword) . "'"
			);
			$this->db->query(
				"INSERT INTO " . DB_PREFIX . "isearch_suggestion
				SET keyword='" . $this->db->escape($keyword) . "',
					products = '" . (int)$products . "' ON DUPLICATE KEY UPDATE products = '" . (int)$products . "'"
			);
		}
	}

	public function getSuggestions(string $keyword)
	{
		$sql = "SELECT a.keyword FROM `" . DB_PREFIX . "isearch_suggestion` a
				WHERE a.keyword LIKE '" . $this->db->escape($keyword) . "%'
					AND a.keyword != '" . $this->db->escape($keyword) . "'
				GROUP BY a.products
				ORDER BY a.products ASC LIMIT 0, " . min(100, (int)abs($this->isearch->getData('engine.suggestion_limit')));

		return $this->db->query($sql)->rows;
	}

	protected $allowed_sort = array(
        'pd.name',
        'p.model',
        'p.quantity',
        'p.price',
        'rating',
        'p.number_sales',
        'p.date_added'
    );

	protected function setFilterData($filter_data)
	{
		$this->setInternalEncoding('UTF-8');

		// {HOOK_SET_FILTER_DATA}

		// Keyword search improvements
		if (isset($filter_data['filter_tag'])) {
			$filter_data['filter_tag'] = $this->improveKeywords($filter_data['filter_tag']);
		}

		// Backward compatible OC 4.0.2.1 n 4.0.2.2
		if (!empty($filter_data['filter_search']) && empty($filter_data['filter_name'])) {
			$filter_data['filter_name'] = $filter_data['filter_search'];
		}
		if (isset($filter_data['filter_name'])) {
			$filter_data['filter_name'] = $this->improveKeywords($filter_data['filter_name']);
		}

		// Sanitize filter data
		if (isset($filter_data['sort']) && !in_array($filter_data['sort'], $this->allowed_sort)) {
			unset($filter_data['sort']);
		}

		if (isset($filter_data['order']) && !in_array($filter_data['order'], array('ASC', 'DESC'))) {
			$filter_data['order'] = 'ASC';
		}

		if (isset($filter_data['filter_category_id']) && !is_numeric($filter_data['filter_category_id'])) {
			$filter_data['filter_category_id'] = 0;
		}

		if (isset($filter_data['filter_sub_category'])) {
			$filter_data['filter_sub_category'] = !empty($filter_data['filter_sub_category']);
		}

		// Set filter data
		$this->filter_data = $filter_data;
	}

	/**
	 * OC4: specials live in product_discount (special = 1), not product_special.
	 */
	protected function getPriceSortDiscountSelect(): string
	{
		return "(SELECT (CASE WHEN `pd2`.`type` = 'P' THEN (`p`.`price` - (`p`.`price` * (`pd2`.`price` / 100))) WHEN `pd2`.`type` = 'S' THEN (`p`.`price` - `pd2`.`price`) ELSE `pd2`.`price` END) FROM `" . DB_PREFIX . "product_discount` `pd2` WHERE `pd2`.`product_id` = `p`.`product_id` AND `pd2`.`customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `pd2`.`quantity` = '1' AND `pd2`.`special` = '0' AND ((`pd2`.`date_start` = '0000-00-00' OR `pd2`.`date_start` < NOW()) AND (`pd2`.`date_end` = '0000-00-00' OR `pd2`.`date_end` > NOW())) ORDER BY `pd2`.`priority` ASC, `pd2`.`price` ASC LIMIT 1) AS `discount`";
	}

	protected function getPriceSortSpecialSelect(): string
	{
		return "(SELECT (CASE WHEN `ps`.`type` = 'P' THEN (`p`.`price` - (`p`.`price` * (`ps`.`price` / 100))) WHEN `ps`.`type` = 'S' THEN (`p`.`price` - `ps`.`price`) ELSE `ps`.`price` END) FROM `" . DB_PREFIX . "product_discount` `ps` WHERE `ps`.`product_id` = `p`.`product_id` AND `ps`.`customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `ps`.`quantity` = '1' AND `ps`.`special` = '1' AND ((`ps`.`date_start` = '0000-00-00' OR `ps`.`date_start` < NOW()) AND (`ps`.`date_end` = '0000-00-00' OR `ps`.`date_end` > NOW())) ORDER BY `ps`.`priority` ASC, `ps`.`price` ASC LIMIT 1) AS `special`";
	}

	protected function standardSearch()
	{
		$sql = "SELECT SQL_CALC_FOUND_ROWS p.product_id";

		if ((isset($this->filter_data['sort']) && $this->filter_data['sort'] == 'rating')) {
			$sql .= ", (SELECT AVG(rating) AS total FROM " . DB_PREFIX . "review r1 WHERE r1.product_id = p.product_id AND r1.status = '1' GROUP BY r1.product_id) AS rating";
		}

		if (isset($this->filter_data['sort']) && $this->filter_data['sort'] == 'p.price') {
			$sql .= ', ' . $this->getPriceSortDiscountSelect() . ', ' . $this->getPriceSortSpecialSelect();
		}

		if (!empty($this->filter_data['filter_category_id'])) {
			$sql .= " FROM " . DB_PREFIX . "category_path cp LEFT JOIN " . DB_PREFIX . "product_to_category p2c ON (cp.category_id = p2c.category_id)";

			if (!empty($this->filter_data['filter_filter'])) {
				$sql .= " LEFT JOIN " . DB_PREFIX . "product_filter pf ON (p2c.product_id = pf.product_id) LEFT JOIN " . DB_PREFIX . "product p ON (pf.product_id = p.product_id)";
			} else {
				$sql .= " LEFT JOIN " . DB_PREFIX . "product p ON (p2c.product_id = p.product_id)";
			}
		} else {
			$sql .= " FROM " . DB_PREFIX . "product p";
		}

		if ((isset($this->filter_data['sort']) && $this->filter_data['sort'] == 'p.number_sales')) {
			$sql .= " LEFT JOIN `" . DB_PREFIX . "order_product` AS `op` ON `op`.`product_id` = `p`.`product_id`";
		}

		$sql .= " LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id) LEFT JOIN " . DB_PREFIX . "product_to_store p2s ON (p.product_id = p2s.product_id) WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "' AND p.status = '1' AND p.date_available <= NOW() AND (COALESCE(p.admin_only_product, 0) = 0) AND p2s.store_id = " . $this->config->get('config_store_id');
		$this->load->model('catalog/product');
		$sql .= $this->model_catalog_product->excludeCompoundedMedicineSql('p');

		if (!empty($this->filter_data['filter_category_id'])) {
			if (!empty($this->filter_data['filter_sub_category'])) {
				$sql .= " AND cp.path_id = '" . (int)$this->filter_data['filter_category_id'] . "'";
			} else {
				$sql .= " AND p2c.category_id = '" . (int)$this->filter_data['filter_category_id'] . "'";
			}

			if (!empty($this->filter_data['filter_filter'])) {
				$implode = [];

				$filters = explode(',', $this->filter_data['filter_filter']);

				foreach ($filters as $filter_id) {
					$implode[] = (int)$filter_id;
				}

				$sql .= " AND pf.filter_id IN (" . implode(',', $implode) . ")";
			}
		}

		if ($this->hasKeywords() || !empty($this->filter_data['filter_tag'])) {
			$sql .= " AND p.product_id IN (" . $this->filterSubquery() . ")";
		}

		if (!empty($this->filter_data['filter_manufacturer_id'])) {
			$sql .= " AND p.manufacturer_id = '" . (int)$this->filter_data['filter_manufacturer_id'] . "'";
		}

		// Exclude medcan (restricted) products for unauthorized users
		if (isset($this->filter_data['filter_medcan']) && $this->filter_data['filter_medcan'] === true) {
			$sql .= " AND p.medcan = 0";
		}

		// Exclude Alternative Therapy products for unauthorized users
		if (isset($this->filter_data['filter_smoking_cessation_at']) && $this->filter_data['filter_smoking_cessation_at'] === true) {
			$at_category_id = (int)$this->config->get('config_smoking_cessation_at_category_id');

			if ($at_category_id < 1) {
				$at_category_id = 552;
			}

			$sql .= " AND p.product_id NOT IN (
				SELECT DISTINCT p2c.product_id
				FROM `" . DB_PREFIX . "product_to_category` p2c
				INNER JOIN `" . DB_PREFIX . "category_path` cp ON (cp.category_id = p2c.category_id)
				WHERE cp.path_id = '" . (int)$at_category_id . "'
			)";
		}

		// Exclude freebie products (promotion freebies) from search
		$sql .= " AND (COALESCE(p.freebie, 0) = 0)";

		$sql .= " GROUP BY p.product_id";

		$sql .= " ORDER BY";

		if (isset($this->filter_data['sort']) && in_array($this->filter_data['sort'], $this->allowed_sort)) {
			if ($this->filter_data['sort'] == 'p.number_sales') {
				$sql .= " SUM(op.`quantity`)";
			} elseif ($this->filter_data['sort'] == 'pd.name' || $this->filter_data['sort'] == 'p.model') {
				$sql .= " LCASE(" . $this->filter_data['sort'] . ")";
			} elseif ($this->filter_data['sort'] == 'p.price') {
				$sql .= " (CASE WHEN special IS NOT NULL THEN special WHEN discount IS NOT NULL THEN discount ELSE p.price END)";
			} else {
				$sql .= " " . $this->filter_data['sort'];
			}

			if (isset($this->filter_data['order']) && ($this->filter_data['order'] == 'DESC')) {
				$sql .= " DESC";
			} else {
				$sql .= " ASC";
			}
		} else if ($this->hasKeywords()) {
			// {HOOK_ISEARCHCORP_SORTING}

			// Default sorting according to the iSearch settings
			if (strpos($this->isearch->getData('engine.sort'), 'match_') === 0) {
				// Match logic goes here
				$match_field = substr($this->isearch->getData('engine.sort'), 6);

				$sql .= $this->getSortByMatch($match_field);
			} else if (strpos($this->isearch->getData('engine.sort'), 'length_') === 0) {
				// Length logic goes here
				$length_field = substr($this->isearch->getData('engine.sort'), 7);

				$sql .= " (" . $this->loadField($length_field)->selectSortByLength($this->config->get('config_language_id')) . ") ASC";
			} else {
				$sql .= " " . $this->getSortGeneral();
			}
		} else {
			// No keywords, so revert to sort_order
			$sql .= " p.sort_order ASC";
		}

		$sql .= ", p.product_id ASC";

		if (isset($this->filter_data['start']) || isset($this->filter_data['limit'])) {
			if ($this->filter_data['start'] < 0) {
				$this->filter_data['start'] = 0;
			}

			if ($this->filter_data['limit'] < 1) {
				$this->filter_data['limit'] = 20;
			}

			$sql .= " LIMIT " . (int)$this->filter_data['start'] . "," . (int)$this->filter_data['limit'];
		}

		$product_data = [];

		$query = $this->db->query($sql);

		$this->calculateTotal();

		$this->load->model('catalog/product');

		foreach ($query->rows as $result) {
			$product_data[$result['product_id']] = $this->model_catalog_product->getProduct($result['product_id']);
		}

		return $product_data;
	}

	protected function getSortGeneral()
	{
		switch ($this->isearch->getData('engine.sort')) {
			case 'general_sort_order_asc' : {
				return "p.sort_order ASC";
			}
			case 'general_quantity_asc' : {
				return "p.quantity ASC";
			}
			case 'general_price_asc' : {
				return "(CASE WHEN special IS NOT NULL THEN special WHEN discount IS NOT NULL THEN discount ELSE p.price END) ASC";
			}
			case 'general_sales_asc' : {
				return "SUM(op.`quantity`) ASC";
			}
			case 'general_views_asc' : {
				return "p.viewed ASC";
			}
			case 'general_in_stock_asc' : {
				return "p.quantity > 0 ASC";
			}
			case 'general_sort_order_desc' : {
				return "p.sort_order DESC";
			}
			case 'general_quantity_desc' : {
				return "p.quantity DESC";
			}
			case 'general_price_desc' : {
				return "(CASE WHEN special IS NOT NULL THEN special WHEN discount IS NOT NULL THEN discount ELSE p.price END) DESC";
			}
			case 'general_sales_desc' : {
				return "SUM(op.`quantity`) DESC";
			}
			case 'general_views_desc' : {
				return "p.viewed DESC";
			}
			case 'general_in_stock_desc' : {
				return "p.quantity > 0 DESC";
			}
			default : {
				return "p.sort_order ASC";
			}
		}
	}

	protected function loadField($field)
	{
		return $this->isearch->loadField((string)$field);
	}

	protected function insertWhere(&$where, $field, $word)
	{
		$where[] = $this->getWhere($field, $word);
	}

	protected function insertJoin(&$join, $field)
	{
		if (!array_key_exists($field, $join)) {
			$join[$field] = $this->getJoin($field);
		}
	}

	protected function getWhere($field, $word)
	{
		return $this->loadField($field)->where($word);
	}

	protected function getJoin($field)
	{
		return $this->loadField($field)->join($this->isearch->getData('engine.language') == 'all');
	}

	protected function getSortByMatch($field_name)
	{
		$full_phrase = implode(' ', $this->getKeywords());
		$keywords = explode(' ', $full_phrase);
		$magnitude = count($keywords);
		$field = $this->loadField($field_name);

		return " (CASE " .
			" WHEN EXISTS (". $field->matchPhraseBeginning($full_phrase) . ") THEN " . ($magnitude * 3 + 1) .
			" WHEN EXISTS (". $field->matchPhraseAnywhere($full_phrase) . ") THEN " . ($magnitude * 2 + 1) .
			" WHEN EXISTS (". $field->matchAnyKeywordBeginning($keywords) . ") THEN (" . $magnitude . " + (" . $field->matchSumKeywords($keywords) . "))" .
			" ELSE (" . $field->matchSumKeywords($keywords) . ") END) DESC";
	}

	protected function calculateTotal()
	{
		$total = (int)$this->db->query("SELECT FOUND_ROWS() as total")->row['total'];

		$this->setCache('isearch.total', $total);

		$this->total = $total;
	}

	protected function hasDescriptionFilter()
	{
		return !empty($this->filter_data['filter_description']);
	}

	protected function hasKeywords()
	{
		return !empty($this->filter_data['filter_name']);
	}

	protected function getKeywords()
	{
		if ($this->isearch->getData('engine.strictness') == 'high') {
			return array($this->filter_data['filter_name']);
		} else {
			return explode(' ', $this->filter_data['filter_name']);
		}
	}

	protected function getExcludeWheres()
	{
		$where = [];
		$not_where = [];

		if ($_excludes = $this->isearch->getData('engine.exclude')) {
			foreach ($_excludes as $rule) {
				switch ($rule['type']) {
					case 'quantity' : {
						$not_where[] = 'p.quantity ' . $this->getRuleOperator($rule['data']['operator']) . ' ' . (int)trim($rule['data']['value']);
					} break;
					case 'status' : {
						$not_where[] = 'p.status = ' . (int)trim($rule['data']['value']);
					} break;
					case 'category_status' : {
						$not_where[] = 'p.product_id IN (SELECT p2ct2.product_id FROM `' . DB_PREFIX . 'product_to_category` p2ct2 LEFT JOIN `' . DB_PREFIX . 'category` ct ON (ct.category_id = p2ct2.category_id) WHERE ct.status = ' . (int)trim($rule['data']['value']) . ')';
					} break;
					case 'category' : {
						$category_ids = $this->getRuleCategoryIds($rule['data']);

						if (!empty($category_ids)) {
							$not_where[] = 'p.product_id IN (SELECT p2ct.product_id FROM `' . DB_PREFIX . 'product_to_category` p2ct WHERE p2ct.category_id IN (' . implode(',', $category_ids) . '))';
						}
					} break;
					case 'product' : {
						$product_ids = $this->getRuleProductIds($rule['data']);

						if (!empty($product_ids)) {
							$not_where[] = 'p.product_id IN (' . implode(',', $product_ids) . ')';
						}
					} break;
					case 'stock_status' : {
						$not_where[] = 'p.stock_status_id = ' . (int)trim($rule['data']['stock_status_id']);
					} break;
				}
			}
		}

		if (!empty($not_where)) {
			$where[] = '!(' . implode(' OR ', $not_where) . ')';
		}

		return $where;
	}

	protected function getRuleOperator(string $candidate)
	{
		switch ($candidate) {
			case 'lt' : return '<';
			case 'gt' : return '>';
			case 'eq' : return '=';
			case 'ne' : return '!=';
		}
	}

	protected function getRuleCategoryIds(array $data)
	{
		$result = [];

		foreach ($data as $item) {
			$result[] = $item['category_id'];
		}

		return $result;
	}

	protected function getRuleProductIds(array $data)
	{
		$result = [];

		foreach ($data as $item) {
			$result[] = $item['product_id'];
		}

		return $result;
	}

	// Produces a relation containing only product_ids meeting the search criteria, without limit and sort order
	public function filterSubquery($override_filter_data = null)
	{
		// Not used in the standard iSearch extension, but may be useful when called from a filter
		if (!is_null($override_filter_data)) {
			$this->setFilterData($override_filter_data);
		}

		$join = [];
		$where = $this->getExcludeWheres();

		if ($this->hasKeywords()) {
			// Searching in any field
			$keywords_where = [];

			if ($this->isearch->getData('engine.language') == 'all') {
				$column = 'isc.search_data';
			} else {
				$column = 'isc.search_data_' . $this->config->get('config_language_id');
			}

			foreach ($this->getKeywords() as $word) {
				if ((bool)$this->isearch->getData('engine.fulltext') && $this->inFulltextLimit($word)) {
					if ($this->isearch->getData('engine.strictness') == 'high') {
						$fulltext_match = "\"" . $this->db->escape($word) . "\"";
					} else {
						$fulltext_match = "+" . $this->db->escape($word) . "*";
					}

					$keywords_where[] = "MATCH(" . $column . ") AGAINST ('" . $fulltext_match . "' IN BOOLEAN MODE)";
				} else {
					$keywords_where[] = $column . " LIKE '%" . $this->db->escape($word) . "%'";
				}
			}

			if (!empty($keywords_where)) {
				if ($this->isearch->getData('engine.strictness') == 'low') {
					$where[] = '(' . implode(' OR ', $keywords_where) . ')';
				} else {
					$where[] = '(' . implode(' AND ', $keywords_where) . ')';
				}
			}
		} else if (!empty($this->filter_data['filter_tag'])) {
			// Searching only in tags
			$this->insertJoin($join, 'description');
			$this->insertWhere($where, 'tag', $this->filter_data['filter_tag']);
		}

		$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $this->isearch->getData('engine.module_id'));


		$sql = "SELECT DISTINCT isc.product_id FROM `" . $cache->getTableName() . "` isc LEFT JOIN `" . DB_PREFIX . "product` p ON (p.product_id = isc.product_id)";

		// Exclude freebie products (promotion freebies) from search
		$where[] = '(COALESCE(p.freebie, 0) = 0)';

		if (!empty($join)) {
			$sql .= ' ' . implode(' ', $join);
		}

		if (!empty($where)) {
			$sql .= ' WHERE ' . implode(' AND ', $where);
		}

		return $sql;
	}

	protected function inFulltextLimit($word)
	{
		return $this->strlen($word) >= $this->getFulltextMinWordLength();
	}

	protected function getFulltextMinWordLength()
	{
		$sql = "SHOW VARIABLES LIKE 'ft_min_word_len'";

		return (int)$this->db->query($sql)->row['Value'];
	}

	public function isSearchIn($key)
	{
		if ($search_in = $this->isearch->getData('engine.search_in', [])) {
			return isset($search_in[$key]);
		}

		return false;
	}

	protected function selectSearchIns()
	{
		$result = ', CONCAT_WS(" "';

		foreach (array_keys($this->isearch->getData('engine.search_in')) as $field) {
			$result .= ', (' . $this->loadField($field)->select($this->isearch->getData('engine.language') == 'all') . ')';
		}

		$result .= ") as search_data";

		return $result;
	}

	protected function selectLengthSorts()
	{
		if (strpos($this->isearch->getData('engine.sort'), 'length_') === FALSE) {
			return '';
		} else {
			$field = substr($this->isearch->getData('engine.sort'), 7);

			$result = '';

			$this->load->model('localisation/language');

			foreach ($this->model_localisation_language->getLanguages() as $language) {
				$result .= ', IFNULL((' . $this->loadField($field)->selectSortByLength($language['language_id']) . '), 0) as sort_' . $language['language_id'];
			}

			return $result;
		}
	}

	protected function selectMatchSorts()
	{
		if (strpos($this->isearch->getData('engine.sort'), 'match_') === FALSE) {
			return '';
		} else {
			$field = substr($this->isearch->getData('engine.sort'), 6);

			$result = '';

			$this->load->model('localisation/language');

			foreach ($this->model_localisation_language->getLanguages() as $language) {
				$result .= ', (' . $this->loadField($field)->selectSortByMatch($language['language_id']) . ') as sort_' . $language['language_id'];
			}

			return $result;
		}
	}

	protected function improveKeywords($keywords)
	{
		$keywords = $this->convertIosSymbols($keywords);
		$keywords = $this->convertEncoding($keywords, 'UTF-8');

		// Custom spell check
		if ($_engineSpell = $this->isearch->getData('engine.spell', [])) {
			foreach ($_engineSpell as $values) {
				if (!empty($values['search'])) {
					$replace = (($values['replace'] ?? '') === '') ? ' ' : $values['replace'];

					if ($values['search'][0] == '/') {
						$keywords = preg_replace($values['search'], $replace, $keywords);
					} else {
						$keywords = str_replace($values['search'], $replace, $keywords);
					}
				}
			}
		}

		// Singularize (works only when strict search is disabled)
		if ((bool)$this->isearch->getData('engine.singularization') && $this->isearch->getData('engine.strictness') != 'high') {
			$words = explode(' ', $keywords);

			foreach ($words as &$word) {
				$word = preg_replace('/(s|es)$/', '', $word);
			}

			$keywords = implode(' ', $words);
		}

		// Remove any extra white spaces
		if ($this->isearch->getData('engine.strictness') != 'high') {
			$keywords = trim(preg_replace('~\s+~', ' ', $keywords));
		}

		// Set to lowercase
		$keywords = $this->strtolower($keywords);

		return $keywords;
	}

	protected function convertIosSymbols($str)
	{
		$chr_map = array(
			// Windows codepage 1252
			"\xC2\x82" => "'", // U+0082⇒U+201A single low-9 quotation mark
			"\xC2\x84" => '"', // U+0084⇒U+201E double low-9 quotation mark
			"\xC2\x8B" => "'", // U+008B⇒U+2039 single left-pointing angle quotation mark
			"\xC2\x91" => "'", // U+0091⇒U+2018 left single quotation mark
			"\xC2\x92" => "'", // U+0092⇒U+2019 right single quotation mark
			"\xC2\x93" => '"', // U+0093⇒U+201C left double quotation mark
			"\xC2\x94" => '"', // U+0094⇒U+201D right double quotation mark
			"\xC2\x9B" => "'", // U+009B⇒U+203A single right-pointing angle quotation mark

			// Regular Unicode     // U+0022 quotation mark (")
								   // U+0027 apostrophe     (')
			"\xC2\xAB"     => '"', // U+00AB left-pointing double angle quotation mark
			"\xC2\xBB"     => '"', // U+00BB right-pointing double angle quotation mark
			"\xE2\x80\x98" => "'", // U+2018 left single quotation mark
			"\xE2\x80\x99" => "'", // U+2019 right single quotation mark
			"\xE2\x80\x9A" => "'", // U+201A single low-9 quotation mark
			"\xE2\x80\x9B" => "'", // U+201B single high-reversed-9 quotation mark
			"\xE2\x80\x9C" => '"', // U+201C left double quotation mark
			"\xE2\x80\x9D" => '"', // U+201D right double quotation mark
			"\xE2\x80\x9E" => '"', // U+201E double low-9 quotation mark
			"\xE2\x80\x9F" => '"', // U+201F double high-reversed-9 quotation mark
			"\xE2\x80\xB9" => "'", // U+2039 single left-pointing angle quotation mark
			"\xE2\x80\xBA" => "'", // U+203A single right-pointing angle quotation mark
		);
		$chr = array_keys  ($chr_map); // but: for efficiency you should
		$rpl = array_values($chr_map); // pre-calculate these two arrays

		return str_replace($chr, $rpl, $str);
	}

	protected function cachedSearch()
	{
		if ($total = $this->getCache('isearch.total')) {
			$this->total = $total;
		}

		if ($result = $this->getCache('isearch')) {
			return $result;
		}

		$result = $this->standardSearch();

		$this->setCache('isearch', $result);

		return $result;
	}

	// =========================================================================

	protected function setInternalEncoding($encoding)
	{
		// Set internal multibyte encoding to UTF-8
		if (function_exists('mb_internal_encoding')) {
			mb_internal_encoding($encoding);
		}
	}

	protected function convertEncoding($keywords, $encoding)
	{
		if (function_exists('mb_convert_encoding')) {
			$keywords = mb_convert_encoding($keywords, $encoding);
		}

		return $keywords;
	}

	// Multibyte functions

	public function strtolower($string)
	{
		return (function_exists('mb_strtolower')) ? mb_strtolower($string) : strtolower($string);
	}

	public function strlen($string)
	{
		return (function_exists('mb_strlen')) ? mb_strlen($string) : strlen($string);
	}

	public function substr($string, $start)
	{
		$arg = func_get_args();
		if (isset($arg[2])) return (function_exists('mb_substr')) ? mb_substr($string, $start, $arg[2]) : substr($string, $start, $arg[2]);
		else return (function_exists('mb_substr')) ? mb_substr($string, $start) : substr($string, $start);
	}

	public function strstr($string, $needle)
	{
		$arg = func_get_args();
		if (isset($arg[2])) return (function_exists('mb_strstr')) ? mb_strstr($string, $needle, $arg[2]) : strstr($string, $needle, $arg[2]);
		else return (function_exists('mb_strstr')) ? mb_strstr($string, $needle) : strstr($string, $needle);
	}

	// Cache functions

	protected function setCache($key, $data)
	{
		$this->cache->set('product.' . $key . '.' . $this->getCacheKey(), $data);
	}

	protected function getCache($key)
	{
		return $this->cache->get('product.' . $key . '.' . $this->getCacheKey());
	}

	protected function getCacheKey()
	{
		$params = '';
		$params .= (int)$this->config->get('config_customer_price');
		$params .= (int)$this->getCustomerGroupId();
		$params .= (int)$this->config->get('config_language_id');
		$params .= (int)$this->config->get('config_store_id');
		$params .= serialize($this->filter_data);
		$params .= $this->session->data['currency'];

		return md5($params);
	}

	protected function getCustomerGroupId() {
		if ($this->customer->isLogged()) {
			return $this->customer->getGroupId();
		} else {
			return $this->config->get('config_customer_group_id');
		}
	}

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
