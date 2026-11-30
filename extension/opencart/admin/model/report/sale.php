<?php
namespace Opencart\Admin\Model\Extension\Opencart\Report;
/**
 * Class Sale
 *
 * Can be called from $this->load->model('extension/opencart/report/sale');
 *
 * @package Opencart\Admin\Model\Extension\Opencart\Report
 */
class Sale extends \Opencart\System\Engine\Model {
	/**
	 * Get Total Sales
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return float total number of sale records
	 *
	 * @example
	 *
	 * $sale_total = $this->model_extension_opencart_report_sale->getTotalSales();
	 */
	public function getTotalSales(array $data = []): float {
		$sql = "SELECT SUM(`total`) AS `total` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` > '0'";

		if (!empty($data['filter_date_added'])) {
			$sql .= " AND DATE(`date_added`) = DATE('" . $this->db->escape((string)$data['filter_date_added']) . "')";
		}

		$query = $this->db->query($sql);

		return (float)$query->row['total'];
	}

	/**
	 * Get Total Orders By Country
	 *
	 * @return array<int, array<string, mixed>> total number of order records by country
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_dashboard_map->getTotalOrdersByCountry();
	 */
	public function getTotalOrdersByCountry(): array {
		$query = $this->db->query("SELECT COUNT(*) AS `total`, SUM(`o`.`total`) AS `amount`, `c`.`iso_code_2` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "country` `c` ON (`o`.`payment_country_id` = `c`.`country_id`) WHERE `o`.`order_status_id` > '0' GROUP BY `o`.`payment_country_id`");

		return $query->rows;
	}

	/**
	 * Get Total Orders By Day
	 *
	 * @return array<int, array<string, int>> total number of order records by day
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_sale->getTotalOrdersByDay();
	 */
	public function getTotalOrdersByDay(): array {
		$implode = [];

		foreach ($this->config->get('config_complete_status') as $order_status_id) {
			$implode[] = "'" . (int)$order_status_id . "'";
		}

		$order_data = [];

		for ($i = 0; $i < 24; $i++) {
			$order_data[$i] = [
				'hour'  => $i,
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, HOUR(`date_added`) AS hour FROM `" . DB_PREFIX . "order` WHERE `order_status_id` IN(" . implode(",", $implode) . ") AND DATE(`date_added`) = DATE(NOW()) GROUP BY HOUR(`date_added`) ORDER BY `date_added` ASC");

		foreach ($query->rows as $result) {
			$order_data[$result['hour']] = [
				'hour'  => $result['hour'],
				'total' => $result['total']
			];
		}

		return $order_data;
	}

	/**
	 * Get Total Orders By Week
	 *
	 * @return array<int, array<string, int>> total number of order records by week
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_sale->getTotalOrdersByWeek();
	 */
	public function getTotalOrdersByWeek(): array {
		$implode = [];

		foreach ($this->config->get('config_complete_status') as $order_status_id) {
			$implode[] = "'" . (int)$order_status_id . "'";
		}

		$order_data = [];

		$date_start = strtotime('-' . date('w') . ' days');

		for ($i = 0; $i < 7; $i++) {
			$date = date('Y-m-d', $date_start + ($i * 86400));

			$order_data[date('w', strtotime($date))] = [
				'day'   => date('D', strtotime($date)),
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` IN(" . implode(",", $implode) . ") AND DATE(`date_added`) >= DATE('" . $this->db->escape(date('Y-m-d', $date_start)) . "') GROUP BY DAYNAME(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('w', strtotime($result['date_added']))] = [
				'day'   => date('D', strtotime($result['date_added'])),
				'total' => $result['total']
			];
		}

		return $order_data;
	}

	/**
	 * Get Total Orders By Month
	 *
	 * @return array<int, array<string, int>> total number of order records by month
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_sale->getTotalOrdersByMonth();
	 */
	public function getTotalOrdersByMonth(): array {
		$implode = [];

		foreach ($this->config->get('config_complete_status') as $order_status_id) {
			$implode[] = "'" . (int)$order_status_id . "'";
		}

		$order_data = [];

		for ($i = 1; $i <= date('t'); $i++) {
			$date = date('Y') . '-' . date('m') . '-' . $i;

			$order_data[date('j', strtotime($date))] = [
				'day'   => date('d', strtotime($date)),
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` IN(" . implode(",", $implode) . ") AND DATE(`date_added`) >= DATE('" . $this->db->escape(date('Y') . '-' . date('m') . '-1') . "') GROUP BY DATE(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('j', strtotime($result['date_added']))] = [
				'day'   => date('d', strtotime($result['date_added'])),
				'total' => $result['total']
			];
		}

		return $order_data;
	}

	/**
	 * Get Total Orders By Year
	 *
	 * @return array<int, array<string, int>> total number of order records by year
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_sale->getTotalOrdersByYear();
	 */
	public function getTotalOrdersByYear(): array {
		$implode = [];

		foreach ($this->config->get('config_complete_status') as $order_status_id) {
			$implode[] = "'" . (int)$order_status_id . "'";
		}

		$order_data = [];

		for ($i = 1; $i <= 12; $i++) {
			$order_data[$i] = [
				'month' => date('M', mktime(0, 0, 0, $i, 1)),
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` IN(" . implode(",", $implode) . ") AND YEAR(`date_added`) = YEAR(NOW()) GROUP BY MONTH(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('n', strtotime($result['date_added']))] = [
				'month' => date('M', strtotime($result['date_added'])),
				'total' => $result['total']
			];
		}

		return $order_data;
	}

	/**
	 * Get Orders
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_sale->getOrders();
	 */
	public function getOrders(array $data = []): array {
		$sql = "SELECT MIN(`o`.`date_added`) AS `date_start`, MAX(`o`.`date_added`) AS `date_end`, COUNT(*) AS `orders`, SUM((SELECT SUM(`op`.`quantity`) FROM `" . DB_PREFIX . "order_product` `op` WHERE `op`.`order_id` = `o`.`order_id` GROUP BY `op`.`order_id`)) AS `products`, SUM((SELECT SUM(`ot`.`value`) FROM `" . DB_PREFIX . "order_total` `ot` WHERE `ot`.`order_id` = `o`.`order_id` AND `ot`.`code` = 'tax' GROUP BY `ot`.`order_id`)) AS `tax`, SUM(`o`.`total`) AS `total`, YEAR(MIN(`o`.`date_added`)) AS `period_year`, MONTH(MIN(`o`.`date_added`)) AS `period_month`, DAY(MIN(`o`.`date_added`)) AS `period_day`, WEEK(MIN(`o`.`date_added`)) AS `period_week` FROM `" . DB_PREFIX . "order` `o`";

		if (!empty($data['filter_order_status_ids']) && is_array($data['filter_order_status_ids'])) {
			$ids = [];

			foreach ($data['filter_order_status_ids'] as $order_status_id) {
				$ids[] = "'" . (int)$order_status_id . "'";
			}

			$sql .= " WHERE `o`.`order_status_id` IN(" . implode(',', $ids) . ")";
		} elseif (!empty($data['filter_order_status_id'])) {
			$sql .= " WHERE `o`.`order_status_id` = '" . (int)$data['filter_order_status_id'] . "'";
		} else {
			$sql .= " WHERE `o`.`order_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`o`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		if (!empty($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		switch ($group) {
			case 'day':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), DAY(`o`.`date_added`)";
				break;
			default:
			case 'week':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), WEEK(`o`.`date_added`)";
				break;
			case 'month':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), MONTH(`o`.`date_added`)";
				break;
			case 'year':
				$sql .= " GROUP BY YEAR(`o`.`date_added`)";
				break;
		}

		$sql .= " ORDER BY `o`.`date_added` DESC";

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
	 * Get Total Orders
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of order records
	 *
	 * @example
	 *
	 * $order_total = $this->model_extension_opencart_report_sale->getTotalOrders();
	 */
	public function getTotalOrders(array $data = []): int {
		if (!empty($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		switch ($group) {
			case 'day':
				$sql = "SELECT COUNT(DISTINCT YEAR(`date_added`), MONTH(`date_added`), DAY(`date_added`)) AS `total` FROM `" . DB_PREFIX . "order`";
				break;
			default:
			case 'week':
				$sql = "SELECT COUNT(DISTINCT YEAR(`date_added`), WEEK(`date_added`)) AS `total` FROM `" . DB_PREFIX . "order`";
				break;
			case 'month':
				$sql = "SELECT COUNT(DISTINCT YEAR(`date_added`), MONTH(`date_added`)) AS `total` FROM `" . DB_PREFIX . "order`";
				break;
			case 'year':
				$sql = "SELECT COUNT(DISTINCT YEAR(`date_added`)) AS `total` FROM `" . DB_PREFIX . "order`";
				break;
		}

		if (!empty($data['filter_order_status_ids']) && is_array($data['filter_order_status_ids'])) {
			$ids = [];

			foreach ($data['filter_order_status_ids'] as $order_status_id) {
				$ids[] = "'" . (int)$order_status_id . "'";
			}

			$sql .= " WHERE `order_status_id` IN(" . implode(',', $ids) . ")";
		} elseif (!empty($data['filter_order_status_id'])) {
			$sql .= " WHERE `order_status_id` = '" . (int)$data['filter_order_status_id'] . "'";
		} else {
			$sql .= " WHERE `order_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Get Taxes
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_sale->getTaxes();
	 */
	public function getTaxes(array $data = []): array {
		$sql = "SELECT MIN(`o`.`date_added`) AS `date_start`, MAX(`o`.`date_added`) AS `date_end`, `ot`.`title`, SUM(`ot`.`value`) AS `total`, COUNT(`o`.`order_id`) AS `orders` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_total` `ot` ON (`ot`.`order_id` = `o`.`order_id`) WHERE `ot`.`code` = 'tax'";

		if (!empty($data['filter_order_status_id'])) {
			$sql .= " AND `o`.`order_status_id` = '" . (int)$data['filter_order_status_id'] . "'";
		} else {
			$sql .= " AND `o`.`order_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`o`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		if (!empty($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		switch ($group) {
			case 'day':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), DAY(`o`.`date_added`), `ot`.`title`";
				break;
			default:
			case 'week':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), WEEK(`o`.`date_added`), `ot`.`title`";
				break;
			case 'month':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), `ot`.`title`";
				break;
			case 'year':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), ot.`title`";
				break;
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
	 * Get Total Taxes
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of tax records
	 *
	 * @example
	 *
	 * $tax_total = $this->model_extension_opencart_report_sale->getTotalTaxes();
	 */
	public function getTotalTaxes(array $data = []): int {
		if (!empty($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		switch ($group) {
			case 'day':
				$sql = "SELECT COUNT(DISTINCT YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), DAY(`o`.`date_added`), `ot`.`title`) AS `total` FROM `" . DB_PREFIX . "order` `o`";
				break;
			default:
			case 'week':
				$sql = "SELECT COUNT(DISTINCT YEAR(`o`.`date_added`), WEEK(`o`.`date_added`), `ot`.`title`) AS `total` FROM `" . DB_PREFIX . "order` `o`";
				break;
			case 'month':
				$sql = "SELECT COUNT(DISTINCT YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), `ot`.`title`) AS `total` FROM `" . DB_PREFIX . "order` `o`";
				break;
			case 'year':
				$sql = "SELECT COUNT(DISTINCT YEAR(`o`.`date_added`), `ot`.`title`) AS `total` FROM `" . DB_PREFIX . "order` `o`";
				break;
		}

		$sql .= " LEFT JOIN `" . DB_PREFIX . "order_total` `ot` ON (`o`.`order_id` = `ot`.`order_id`) WHERE `ot`.`code` = 'tax'";

		if (!empty($data['filter_order_status_id'])) {
			$sql .= " AND `o`.`order_status_id` = '" . (int)$data['filter_order_status_id'] . "'";
		} else {
			$sql .= " AND `o`.`order_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`o`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Get Shipping
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_sale->getShipping();
	 */
	public function getShipping(array $data = []): array {
		$sql = "SELECT MIN(`o`.`date_added`) AS `date_start`, MAX(`o`.`date_added`) AS `date_end`, `ot`.`title`, SUM(`ot`.`value`) AS `total`, COUNT(`o`.`order_id`) AS `orders` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_total` `ot` ON (`o`.`order_id` = `ot`.`order_id`) WHERE `ot`.`code` = 'shipping'";

		if (!empty($data['filter_order_status_id'])) {
			$sql .= " AND `o`.`order_status_id` = '" . (int)$data['filter_order_status_id'] . "'";
		} else {
			$sql .= " AND `o`.`order_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`o`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		if (!empty($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		switch ($group) {
			case 'day':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), DAY(`o`.`date_added`), `ot`.`title`";
				break;
			default:
			case 'week':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), WEEK(`o`.`date_added`), `ot`.`title`";
				break;
			case 'month':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), `ot`.`title`";
				break;
			case 'year':
				$sql .= " GROUP BY YEAR(`o`.`date_added`), `ot`.`title`";
				break;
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
	 * Get Total Shipping
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of shipping records
	 *
	 * @example
	 *
	 * $shipping_total = $this->model_extension_opencart_report_sale->getTotalShipping();
	 */
	public function getTotalShipping(array $data = []): int {
		if (!empty($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		switch ($group) {
			case 'day':
				$sql = "SELECT COUNT(DISTINCT YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), DAY(`o`.`date_added`), `ot`.`title`) AS `total` FROM `" . DB_PREFIX . "order` `o`";
				break;
			default:
			case 'week':
				$sql = "SELECT COUNT(DISTINCT YEAR(`o`.`date_added`), WEEK(`o`.`date_added`), `ot`.`title`) AS `total` FROM `" . DB_PREFIX . "order` `o`";
				break;
			case 'month':
				$sql = "SELECT COUNT(DISTINCT YEAR(`o`.`date_added`), MONTH(`o`.`date_added`), `ot`.`title`) AS `total` FROM `" . DB_PREFIX . "order` `o`";
				break;
			case 'year':
				$sql = "SELECT COUNT(DISTINCT YEAR(`o`.`date_added`), `ot`.`title`) AS `total` FROM `" . DB_PREFIX . "order` `o`";
				break;
		}

		$sql .= " LEFT JOIN `" . DB_PREFIX . "order_total` `ot` ON (`o`.`order_id` = ot.`order_id`) WHERE `ot`.`code` = 'shipping'";

		if (!empty($data['filter_order_status_id'])) {
			$sql .= " AND `o`.order_status_id` = '" . (int)$data['filter_order_status_id'] . "'";
		} else {
			$sql .= " AND `o`.`order_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`o`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Orders in one sales report period.
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrderDetails(array $data = []): array {
		if (empty($data['filter_period_year'])) {
			return [];
		}

		$sql = "SELECT `o`.`order_id`, `o`.`firstname`, `o`.`lastname`, `o`.`email`, `o`.`total`, `o`.`currency_code`, `o`.`currency_value`, `o`.`date_added`, (SELECT `os`.`name` FROM `" . DB_PREFIX . "order_status` `os` WHERE `os`.`order_status_id` = `o`.`order_status_id` AND `os`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') AS `order_status` FROM `" . DB_PREFIX . "order` `o` WHERE 1";

		$sql .= $this->buildSalePeriodFilterSql($data, 'o');

		$sql .= " ORDER BY `o`.`date_added` DESC";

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
	 * Total orders in one sales report period.
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return int
	 */
	public function getTotalOrderDetails(array $data = []): int {
		if (empty($data['filter_period_year'])) {
			return 0;
		}

		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "order` `o` WHERE 1";

		$sql .= $this->buildSalePeriodFilterSql($data, 'o');

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Products sold in one sales report period.
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getProductDetails(array $data = []): array {
		if (empty($data['filter_period_year'])) {
			return [];
		}

		$sql = "SELECT `o`.`order_id`, `o`.`firstname`, `o`.`lastname`, `op`.`name` AS `product`, `op`.`quantity`, `o`.`date_added`, (SELECT `os`.`name` FROM `" . DB_PREFIX . "order_status` `os` WHERE `os`.`order_status_id` = `o`.`order_status_id` AND `os`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') AS `order_status` FROM `" . DB_PREFIX . "order_product` `op` INNER JOIN `" . DB_PREFIX . "order` `o` ON (`op`.`order_id` = `o`.`order_id`) WHERE 1";

		$sql .= $this->buildSalePeriodFilterSql($data, 'o');

		$sql .= " ORDER BY `o`.`date_added` DESC, `op`.`order_product_id` ASC";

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
	 * Total product lines in one sales report period.
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return int
	 */
	public function getTotalProductDetails(array $data = []): int {
		if (empty($data['filter_period_year'])) {
			return 0;
		}

		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "order_product` `op` INNER JOIN `" . DB_PREFIX . "order` `o` ON (`op`.`order_id` = `o`.`order_id`) WHERE 1";

		$sql .= $this->buildSalePeriodFilterSql($data, 'o');

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * @param array<string, mixed> $data
	 * @param string               $alias
	 *
	 * @return string
	 */
	private function buildSalePeriodFilterSql(array $data, string $alias = 'o'): string {
		$sql = '';

		if (!empty($data['filter_order_status_ids']) && is_array($data['filter_order_status_ids'])) {
			$ids = [];

			foreach ($data['filter_order_status_ids'] as $order_status_id) {
				$ids[] = "'" . (int)$order_status_id . "'";
			}

			$sql .= " AND `" . $alias . "`.`order_status_id` IN(" . implode(',', $ids) . ")";
		} elseif (!empty($data['filter_order_status_id'])) {
			$sql .= " AND `" . $alias . "`.`order_status_id` = '" . (int)$data['filter_order_status_id'] . "'";
		} else {
			$sql .= " AND `" . $alias . "`.`order_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`" . $alias . "`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`" . $alias . "`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		if (isset($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		$period_year = isset($data['filter_period_year']) ? (int)$data['filter_period_year'] : 0;
		$period_month = isset($data['filter_period_month']) ? (int)$data['filter_period_month'] : 0;
		$period_day = isset($data['filter_period_day']) ? (int)$data['filter_period_day'] : 0;
		$period_week = isset($data['filter_period_week']) ? (int)$data['filter_period_week'] : 0;

		if ($period_year) {
			switch ($group) {
				case 'day':
					$sql .= " AND YEAR(`" . $alias . "`.`date_added`) = '" . $period_year . "'";
					$sql .= " AND MONTH(`" . $alias . "`.`date_added`) = '" . $period_month . "'";
					$sql .= " AND DAY(`" . $alias . "`.`date_added`) = '" . $period_day . "'";
					break;
				case 'month':
					$sql .= " AND YEAR(`" . $alias . "`.`date_added`) = '" . $period_year . "'";
					$sql .= " AND MONTH(`" . $alias . "`.`date_added`) = '" . $period_month . "'";
					break;
				case 'year':
					$sql .= " AND YEAR(`" . $alias . "`.`date_added`) = '" . $period_year . "'";
					break;
				default:
				case 'week':
					$sql .= " AND YEAR(`" . $alias . "`.`date_added`) = '" . $period_year . "'";
					$sql .= " AND WEEK(`" . $alias . "`.`date_added`) = '" . $period_week . "'";
					break;
			}
		}

		return $sql;
	}
}
