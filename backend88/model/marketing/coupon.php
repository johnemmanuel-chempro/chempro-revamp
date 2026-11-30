<?php
namespace Opencart\Admin\Model\Marketing;
/**
 * Class Coupon
 *
 * Can be loaded using $this->load->model('marketing/coupon');
 *
 * @package Opencart\Admin\Model\Marketing
 */
class Coupon extends \Opencart\System\Engine\Model {
	/**
	 * Get auto-created newsletter coupon IDs that are expired.
	 *
	 * @param string $name_prefix
	 *
	 * @return array<int, int>
	 */
	public function getExpiredCouponIdsByNamePrefix(string $name_prefix): array {
		$coupon_ids = [];

		$query = $this->db->query("SELECT `coupon_id` FROM `" . DB_PREFIX . "coupon` WHERE `name` LIKE '" . $this->db->escape($name_prefix) . "%' AND `date_end` != '0000-00-00' AND `date_end` < CURDATE()");

		foreach ($query->rows as $row) {
			$coupon_ids[] = (int)$row['coupon_id'];
		}

		return $coupon_ids;
	}

	/**
	 * Add Coupon
	 *
	 * Create a new coupon record in the database.
	 *
	 * @param array<string, mixed> $data array of data
	 *
	 * @return int
	 *
	 * @example
	 *
	 * $coupon_data = [
	 *     'name'       => 'Coupon Name',
	 *     'code'       => 'Coupon Code',
	 *     'discount'   => 0.0000,
	 *     'type'       => 'F',
	 *     'total'      => 0.0000,
	 *     'logged'     => 0,
	 *     'shipping'   => 0,
	 *     'date_start' => '2021-01-01',
	 *     'date_end'   => '2021-01-31'
	 * ];
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $coupon_id = $this->model_marketing_coupon->addCoupon($coupon_data);
	 */
	public function addCoupon(array $data): int {
		$show_in_cart_sql = $this->ensureShowInCartColumn() ? ", `show_in_cart` = '" . (int)!empty($data['show_in_cart']) . "'" : '';

		$this->db->query("INSERT INTO `" . DB_PREFIX . "coupon` SET `name` = '" . $this->db->escape((string)$data['name']) . "', `code` = '" . $this->db->escape((string)$data['code']) . "', `discount` = '" . (float)$data['discount'] . "', `type` = '" . $this->db->escape((string)$data['type']) . "', `total` = '" . (float)$data['total'] . "', `logged` = '" . (isset($data['logged']) ? (bool)$data['logged'] : 0) . "', `shipping` = '" . (isset($data['shipping']) ? (bool)$data['shipping'] : 0) . "', `new_user_only` = '" . (isset($data['new_user_only']) ? (bool)$data['new_user_only'] : 0) . "', `date_start` = '" . $this->db->escape((string)$data['date_start']) . "', `date_end` = '" . $this->db->escape((string)$data['date_end']) . "', `uses_total` = '" . (int)$data['uses_total'] . "', `uses_customer` = '" . (int)$data['uses_customer'] . "', `status` = '" . (bool)($data['status'] ?? 0) . "'" . $show_in_cart_sql . ", `date_added` = NOW()");

		$coupon_id = $this->db->getLastId();

		if (isset($data['coupon_product'])) {
			foreach ($data['coupon_product'] as $product_id) {
				$this->addProduct($coupon_id, $product_id);
			}
		}

		if (isset($data['coupon_category'])) {
			foreach ($data['coupon_category'] as $category_id) {
				$this->addCategory($coupon_id, $category_id);
			}
		}

		if (isset($data['coupon_exclude_product'])) {
			foreach ($data['coupon_exclude_product'] as $product_id) {
				$this->addExcludeProduct($coupon_id, $product_id);
			}
		}

		if (isset($data['coupon_exclude_category'])) {
			foreach ($data['coupon_exclude_category'] as $category_id) {
				$this->addExcludeCategory($coupon_id, $category_id);
			}
		}

		return $coupon_id;
	}

	/**
	 * Edit Coupon
	 *
	 * Edit coupon record in the database.
	 *
	 * @param int                  $coupon_id primary key of the coupon record
	 * @param array<string, mixed> $data      array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $coupon_data = [
	 *     'name'       => 'Coupon Name',
	 *     'code'       => 'Coupon Code',
	 *     'discount'   => 0.0000,
	 *     'type'       => 'F',
	 *     'total'      => 0.0000,
	 *     'logged'     => 0,
	 *     'shipping'   => 0,
	 *     'date_start' => '2021-01-01',
	 *     'date_end'   => '2021-01-31'
	 * ];
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->editCoupon($coupon_id, $coupon_data);
	 */
	public function editCoupon(int $coupon_id, array $data): void {
		$show_in_cart_sql = $this->ensureShowInCartColumn() ? ", `show_in_cart` = '" . (int)!empty($data['show_in_cart']) . "'" : '';

		$this->db->query("UPDATE `" . DB_PREFIX . "coupon` SET `name` = '" . $this->db->escape((string)$data['name']) . "', `code` = '" . $this->db->escape((string)$data['code']) . "', `discount` = '" . (float)$data['discount'] . "', `type` = '" . $this->db->escape((string)$data['type']) . "', `total` = '" . (float)$data['total'] . "', `logged` = '" . (isset($data['logged']) ? (bool)$data['logged'] : 0) . "', `shipping` = '" . (isset($data['shipping']) ? (bool)$data['shipping'] : 0) . "', `new_user_only` = '" . (isset($data['new_user_only']) ? (bool)$data['new_user_only'] : 0) . "', `date_start` = '" . $this->db->escape((string)$data['date_start']) . "', `date_end` = '" . $this->db->escape((string)$data['date_end']) . "', `uses_total` = '" . (int)$data['uses_total'] . "', `uses_customer` = '" . (int)$data['uses_customer'] . "', `status` = '" . (bool)($data['status'] ?? 0) . "'" . $show_in_cart_sql . " WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		$this->deleteProducts($coupon_id);

		if (isset($data['coupon_product'])) {
			foreach ($data['coupon_product'] as $product_id) {
				$this->addProduct($coupon_id, $product_id);
			}
		}

		$this->deleteCategories($coupon_id);

		if (isset($data['coupon_category'])) {
			foreach ($data['coupon_category'] as $category_id) {
				$this->addCategory($coupon_id, $category_id);
			}
		}

		$this->deleteExcludeProducts($coupon_id);

		if (isset($data['coupon_exclude_product'])) {
			foreach ($data['coupon_exclude_product'] as $product_id) {
				$this->addExcludeProduct($coupon_id, $product_id);
			}
		}

		$this->deleteExcludeCategories($coupon_id);

		if (isset($data['coupon_exclude_category'])) {
			foreach ($data['coupon_exclude_category'] as $category_id) {
				$this->addExcludeCategory($coupon_id, $category_id);
			}
		}
	}

	/**
	 * Delete Coupon
	 *
	 * Delete coupon record in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->deleteCoupon($coupon_id);
	 */
	public function deleteCoupon(int $coupon_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		$this->deleteProducts($coupon_id);
		$this->deleteCategories($coupon_id);
		$this->deleteExcludeProducts($coupon_id);
		$this->deleteExcludeCategories($coupon_id);
		$this->deleteHistories($coupon_id);
	}

	/**
	 * Get Coupon
	 *
	 * Get the record of the coupon record in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return array<string, mixed> coupon record that has coupon ID
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $coupon_info = $this->model_marketing_coupon->getCoupon($coupon_id);
	 */
	public function getCoupon(int $coupon_id): array {
		$this->ensureShowInCartColumn();

		$query = $this->db->query("SELECT DISTINCT * FROM `" . DB_PREFIX . "coupon` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		return $query->row;
	}

	/**
	 * Get Coupon By Code
	 *
	 * @param string $code
	 *
	 * @return array<string, mixed>
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $coupon_info = $this->model_marketing_coupon->getCouponByCode($code);
	 */
	public function getCouponByCode(string $code): array {
		$query = $this->db->query("SELECT DISTINCT * FROM `" . DB_PREFIX . "coupon` WHERE `code` = '" . $this->db->escape($code) . "'");

		return $query->row;
	}

	/**
	 * Get assigned newsletter customers for coupon list rows.
	 *
	 * @param array<int, int|string> $coupon_ids
	 * @param array<int, string>     $codes
	 *
	 * @return array<int, string> customer name/email keyed by coupon ID
	 */
	public function getAssignedCustomers(array $coupon_ids, array $codes = []): array {
		$ids = [];

		foreach ($coupon_ids as $coupon_id) {
			$coupon_id = (int)$coupon_id;

			if ($coupon_id > 0) {
				$ids[] = $coupon_id;
			}
		}

		$normalized_codes = [];

		foreach ($codes as $code) {
			$code = trim((string)$code);

			if ($code !== '') {
				$normalized_codes[] = $code;
			}
		}

		if (!$ids && !$normalized_codes) {
			return [];
		}

		$implode = [];

		if ($ids) {
			$implode[] = "`nc`.`coupon_id` IN (" . implode(',', $ids) . ")";
		}

		if ($normalized_codes) {
			$escaped = [];

			foreach ($normalized_codes as $code) {
				$escaped[] = "'" . $this->db->escape($code) . "'";
			}

			$implode[] = "`nc`.`code` IN (" . implode(',', $escaped) . ")";
		}

		$query = $this->db->query("SELECT `nc`.`coupon_id`, `nc`.`code`, `nc`.`email`, TRIM(CONCAT(IFNULL(`cu`.`firstname`, ''), ' ', IFNULL(`cu`.`lastname`, ''))) AS `customer` FROM `" . DB_PREFIX . "newsletter_coupon` `nc` LEFT JOIN `" . DB_PREFIX . "customer` `cu` ON (`cu`.`customer_id` = `nc`.`customer_id`) WHERE (" . implode(' OR ', $implode) . ") ORDER BY `nc`.`newsletter_coupon_id` DESC");

		$code_to_coupon_id = [];

		foreach ($coupon_ids as $index => $coupon_id) {
			$coupon_id = (int)$coupon_id;
			$code = trim((string)($codes[$index] ?? ''));

			if ($coupon_id && $code !== '') {
				$code_to_coupon_id[$code] = $coupon_id;
			}
		}

		$assigned = [];

		foreach ($query->rows as $row) {
			$name = trim((string)$row['customer']);

			if ($name === '') {
				$name = trim((string)$row['email']);
			}

			if ($name === '') {
				continue;
			}

			$coupon_id = (int)$row['coupon_id'];

			if ($coupon_id && !isset($assigned[$coupon_id])) {
				$assigned[$coupon_id] = $name;
			}

			$code = (string)$row['code'];

			if ($code !== '' && isset($code_to_coupon_id[$code]) && !isset($assigned[$code_to_coupon_id[$code]])) {
				$assigned[$code_to_coupon_id[$code]] = $name;
			}
		}

		return $assigned;
	}

	/**
	 * Get Coupons
	 *
	 * Get the record of the coupon records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> coupon records
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'sort'  => 'name',
	 *     'order' => 'DESC',
	 *     'start' => 0,
	 *     'limit' => 10
	 * ];
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $results = $this->model_marketing_coupon->getCoupons($filter_data);
	 */
	public function getCoupons(array $data = []): array {
		$sql = "SELECT `c`.`coupon_id`, `c`.`name`, `c`.`code`, `c`.`type`, `c`.`discount`, `c`.`date_start`, `c`.`date_end`, `c`.`date_added`, `c`.`status` FROM `" . DB_PREFIX . "coupon` `c`";
		$sql .= $this->getCouponFilterSql($data);

		$sort_data = [
			'name',
			'code',
			'discount',
			'date_start',
			'date_end',
			'date_added',
			'status'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY `c`.`" . $data['sort'] . "`";
		} else {
			$sql .= " ORDER BY `c`.`name`";
		}

		if (isset($data['order']) && ($data['order'] == 'DESC')) {
			$sql .= " DESC";
		} else {
			$sql .= " ASC";
		}

		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		$query = $this->db->query($sql);

		return $query->rows;
	}

	/**
	 * Add Product
	 *
	 * Create a new coupon product record in the database.
	 *
	 * @param int $coupon_id  primary key of the coupon record
	 * @param int $product_id primary key of the product record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->addProduct($coupon_id, $product_id);
	 */
	public function addProduct(int $coupon_id, int $product_id): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "coupon_product` SET `coupon_id` = '" . (int)$coupon_id . "', `product_id` = '" . (int)$product_id . "'");
	}

	/**
	 * Delete Products
	 *
	 * Delete coupon product records in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->deleteProducts($coupon_id);
	 */
	public function deleteProducts(int $coupon_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon_product` WHERE `coupon_id` = '" . (int)$coupon_id . "'");
	}

	/**
	 * Delete Products By Product ID
	 *
	 * Delete coupon products by product records in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->deleteProductsByProductId($product_id);
	 */
	public function deleteProductsByProductId(int $product_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon_product` WHERE `product_id` = '" . (int)$product_id . "'");
	}

	/**
	 * Get Products
	 *
	 * Get the record of the coupon product records in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return array<int, int> product records that have coupon ID
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $products = $this->model_marketing_coupon->getProducts($coupon_id);
	 */
	public function getProducts(int $coupon_id): array {
		$coupon_product_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon_product` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		foreach ($query->rows as $result) {
			$coupon_product_data[] = $result['product_id'];
		}

		return $coupon_product_data;
	}

	/**
	 * Add Category
	 *
	 * Create a new coupon category record in the database.
	 *
	 * @param int $coupon_id   primary key of the coupon record
	 * @param int $category_id primary key of the category record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->addCategory($coupon_id, $category_id);
	 */
	public function addCategory(int $coupon_id, int $category_id): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "coupon_category` SET `coupon_id` = '" . (int)$coupon_id . "', `category_id` = '" . (int)$category_id . "'");
	}

	/**
	 * Delete Categories
	 *
	 * Delete coupon category records in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->deleteCategories($coupon_id);
	 */
	public function deleteCategories(int $coupon_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon_category` WHERE `coupon_id` = '" . (int)$coupon_id . "'");
	}

	/**
	 * Delete Categories By Category ID
	 *
	 * Delete coupon category by category records in the database.
	 *
	 * @param int $category_id primary key of the category record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->deleteCategoriesByCategoryId($category_id);
	 */
	public function deleteCategoriesByCategoryId(int $category_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon_category` WHERE `category_id` = '" . (int)$category_id . "'");
	}

	/**
	 * Get Categories
	 *
	 * Get the record of the coupon category records in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return array<int, int> category records that have coupon ID
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $categories = $this->model_marketing_coupon->getCategories($coupon_id);
	 */
	public function getCategories(int $coupon_id): array {
		$coupon_category_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon_category` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		foreach ($query->rows as $result) {
			$coupon_category_data[] = $result['category_id'];
		}

		return $coupon_category_data;
	}

	public function addExcludeProduct(int $coupon_id, int $product_id): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "coupon_exclude_product` SET `coupon_id` = '" . (int)$coupon_id . "', `product_id` = '" . (int)$product_id . "'");
	}

	public function deleteExcludeProducts(int $coupon_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon_exclude_product` WHERE `coupon_id` = '" . (int)$coupon_id . "'");
	}

	public function getExcludeProducts(int $coupon_id): array {
		$data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon_exclude_product` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		foreach ($query->rows as $result) {
			$data[] = (int)$result['product_id'];
		}

		return $data;
	}

	public function addExcludeCategory(int $coupon_id, int $category_id): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "coupon_exclude_category` SET `coupon_id` = '" . (int)$coupon_id . "', `category_id` = '" . (int)$category_id . "'");
	}

	public function deleteExcludeCategories(int $coupon_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon_exclude_category` WHERE `coupon_id` = '" . (int)$coupon_id . "'");
	}

	public function getExcludeCategories(int $coupon_id): array {
		$data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon_exclude_category` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		foreach ($query->rows as $result) {
			$data[] = (int)$result['category_id'];
		}

		return $data;
	}

	/**
	 * Get Total Coupons
	 *
	 * Get the total number of total coupon records in the database.
	 *
	 * @return int total number of coupon records
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $coupon_total = $this->model_marketing_coupon->getTotalCoupons();
	 */
	public function getTotalCoupons(array $data = []): int {
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "coupon` `c`";
		$sql .= $this->getCouponFilterSql($data);

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Coupon list/total WHERE clause.
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return string
	 */
	private function getCouponFilterSql(array $data): string {
		$implode = [];

		if (!empty($data['filter_name'])) {
			$implode[] = "`c`.`name` LIKE '" . $this->db->escape((string)$data['filter_name']) . "%'";
		}

		if (!empty($data['filter_code'])) {
			$implode[] = "`c`.`code` LIKE '" . $this->db->escape((string)$data['filter_code']) . "%'";
		}

		if (!empty($data['filter_type'])) {
			$implode[] = "`c`.`type` = '" . $this->db->escape((string)$data['filter_type']) . "'";
		}

		if (!empty($data['filter_assign_to'])) {
			$search = $this->db->escape(oc_strtolower((string)$data['filter_assign_to']));

			$implode[] = "EXISTS (SELECT 1 FROM `" . DB_PREFIX . "newsletter_coupon` `nc` LEFT JOIN `" . DB_PREFIX . "customer` `cu` ON (`cu`.`customer_id` = `nc`.`customer_id`) WHERE (`nc`.`coupon_id` = `c`.`coupon_id` OR `nc`.`code` = `c`.`code`) AND (LCASE(CONCAT(IFNULL(`cu`.`firstname`, ''), ' ', IFNULL(`cu`.`lastname`, ''))) LIKE '%" . $search . "%' OR LCASE(`nc`.`email`) LIKE '%" . $search . "%'))";
		}

		if (!empty($data['filter_date_added_from'])) {
			$implode[] = "DATE(`c`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_added_from']) . "')";
		}

		if (!empty($data['filter_date_added_to'])) {
			$implode[] = "DATE(`c`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_added_to']) . "')";
		}

		if (!empty($data['filter_date_start'])) {
			$implode[] = "DATE(`c`.`date_start`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$implode[] = "DATE(`c`.`date_end`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		if ($implode) {
			return " WHERE " . implode(" AND ", $implode);
		}

		return '';
	}

	/**
	 * Get Histories
	 *
	 * Orders that used this coupon, read from order_total (title "Coupon (CODE)").
	 * Avoids relying on coupon_history, which is often missing when payment lands on NEW.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 * @param int $start
	 * @param int $limit
	 *
	 * @return array<int, array<string, mixed>> history records that have coupon ID
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $results = $this->model_marketing_coupon->getHistories($coupon_id, $start, $limit);
	 */
	public function getHistories(int $coupon_id, int $start = 0, int $limit = 10): array {
		if ($start < 0) {
			$start = 0;
		}

		if ($limit < 1) {
			$limit = 10;
		}

		$coupon_info = $this->getCoupon($coupon_id);

		if (!$coupon_info) {
			return [];
		}

		$code = $this->db->escape($coupon_info['code']);

		$query = $this->db->query(
			"SELECT `ot`.`order_id`,
				CONCAT(`o`.`firstname`, ' ', `o`.`lastname`) AS `customer`,
				`ot`.`value` AS `amount`,
				`o`.`date_added`,
				COALESCE(`os`.`name`, '') AS `order_status`
			FROM `" . DB_PREFIX . "order_total` `ot`
			INNER JOIN `" . DB_PREFIX . "order` `o` ON (`ot`.`order_id` = `o`.`order_id`)
			LEFT JOIN `" . DB_PREFIX . "order_status` `os` ON (`o`.`order_status_id` = `os`.`order_status_id` AND `os`.`language_id` = '" . (int)$this->config->get('config_language_id') . "')
			WHERE `ot`.`code` = 'coupon'
				AND `o`.`order_status_id` > '0'
				AND `ot`.`title` LIKE '%(" . $code . ")'
			ORDER BY `o`.`date_added` DESC
			LIMIT " . (int)$start . "," . (int)$limit
		);

		return $query->rows;
	}

	/**
	 * Delete Coupon Histories
	 *
	 * Delete coupon history records in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->deleteHistories($coupon_id);
	 */
	public function deleteHistories(int $coupon_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon_history` WHERE `coupon_id` = '" . (int)$coupon_id . "'");
	}

	/**
	 * Get Total Histories
	 *
	 * Count of orders that used this coupon (from order_total), for History pagination.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return int total number of history records
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $history_total = $this->model_marketing_coupon->getTotalHistories($coupon_id);
	 */
	public function getTotalHistories(int $coupon_id): int {
		$coupon_info = $this->getCoupon($coupon_id);

		if (!$coupon_info) {
			return 0;
		}

		$code = $this->db->escape($coupon_info['code']);

		$query = $this->db->query(
			"SELECT COUNT(DISTINCT `ot`.`order_id`) AS `total`
			FROM `" . DB_PREFIX . "order_total` `ot`
			INNER JOIN `" . DB_PREFIX . "order` `o` ON (`ot`.`order_id` = `o`.`order_id`)
			WHERE `ot`.`code` = 'coupon'
				AND `o`.`order_status_id` > '0'
				AND `ot`.`title` LIKE '%(" . $code . ")'"
		);

		return (int)$query->row['total'];
	}

	private function ensureShowInCartColumn(): bool {
		if ($this->couponColumnExists('show_in_cart')) {
			return true;
		}

		try {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "coupon` ADD `show_in_cart` TINYINT(1) NOT NULL DEFAULT 0");
		} catch (\Throwable $e) {
			return $this->couponColumnExists('show_in_cart', true);
		}

		return $this->couponColumnExists('show_in_cart', true);
	}

	private function couponColumnExists(string $column, bool $refresh = false): bool {
		static $columns = [];

		if ($refresh) {
			unset($columns[$column]);
		}

		if (isset($columns[$column])) {
			return $columns[$column];
		}

		try {
			$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "coupon` LIKE '" . $this->db->escape($column) . "'");
			$columns[$column] = !empty($query->num_rows);
		} catch (\Throwable $e) {
			$columns[$column] = false;
		}

		return $columns[$column];
	}
}
