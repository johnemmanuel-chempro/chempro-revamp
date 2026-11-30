<?php
namespace Opencart\Admin\Model\Extension\Opencart\Dashboard;
/**
 * Sum of order totals by period; filters by included `order_status_id` list from settings (optional).
 *
 * @package Opencart\Admin\Model\Extension\Opencart\Dashboard
 */
class TotalSalesGraph extends \Opencart\System\Engine\Model {
	/**
	 * Order status IDs to include (comma-separated `dashboard_total_sales_graph_include_status`).
	 * When empty, all rows with `order_status_id` > 0 are included.
	 *
	 * @return array<int, int>
	 */
	public function getIncludedOrderStatusIds(): array {
		$raw = (string)$this->config->get('dashboard_total_sales_graph_include_status');

		if ($raw === '') {
			return [];
		}

		$ids = [];

		foreach (explode(',', $raw) as $part) {
			$id = (int)trim($part);

			if ($id > 0) {
				$ids[$id] = $id;
			}
		}

		return array_values($ids);
	}

	/**
	 * SQL fragment for which orders count toward sales.
	 */
	private function getOrderFilterSql(): string {
		$include = $this->getIncludedOrderStatusIds();

		if ($include) {
			return "`order_status_id` IN(" . implode(',', $include) . ")";
		}

		return "`order_status_id` > '0'";
	}

	/**
	 * @return array<int, array<string, float|int>>
	 */
	public function getTotalSalesByDay(): array {
		$filter = $this->getOrderFilterSql();

		$order_data = [];

		for ($i = 0; $i < 24; $i++) {
			$order_data[$i] = [
				'hour'  => $i,
				'total' => 0.0
			];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, HOUR(`date_added`) AS hour FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) = DATE(NOW()) GROUP BY HOUR(`date_added`) ORDER BY `date_added` ASC");

		foreach ($query->rows as $result) {
			$order_data[$result['hour']] = [
				'hour'  => $result['hour'],
				'total' => (float)($result['total'] ?? 0)
			];
		}

		return $order_data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	public function getTotalSalesByWeek(): array {
		$filter = $this->getOrderFilterSql();

		$order_data = [];

		$date_start = strtotime('-' . date('w') . ' days');

		for ($i = 0; $i < 7; $i++) {
			$date = date('Y-m-d', $date_start + ($i * 86400));

			$order_data[date('w', strtotime($date))] = [
				'day'   => date('D', strtotime($date)),
				'total' => 0.0
			];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape(date('Y-m-d', $date_start)) . "') GROUP BY DAYNAME(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('w', strtotime($result['date_added']))] = [
				'day'   => date('D', strtotime($result['date_added'])),
				'total' => (float)($result['total'] ?? 0)
			];
		}

		return $order_data;
	}

	/**
	 * Previous Sun–Sat window (same week boundaries as getTotalSalesByWeek, one week earlier).
	 *
	 * @return array<int, array<string, float|int|string>>
	 */
	public function getTotalSalesByLastWeek(): array {
		$filter = $this->getOrderFilterSql();

		$current_week_start = strtotime('-' . date('w') . ' days');
		$last_week_start = $current_week_start - 7 * 86400;
		$last_week_end = $current_week_start - 86400;

		$start_sql = date('Y-m-d', $last_week_start);
		$end_sql = date('Y-m-d', $last_week_end);

		$order_data = [];

		for ($i = 0; $i < 7; $i++) {
			$date = date('Y-m-d', $last_week_start + ($i * 86400));

			$order_data[date('w', strtotime($date))] = [
				'day'   => date('D', strtotime($date)),
				'total' => 0.0
			];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($start_sql) . "') AND DATE(`date_added`) <= DATE('" . $this->db->escape($end_sql) . "') GROUP BY DAYNAME(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('w', strtotime($result['date_added']))] = [
				'day'   => date('D', strtotime($result['date_added'])),
				'total' => (float)($result['total'] ?? 0)
			];
		}

		return $order_data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	public function getTotalSalesByMonth(): array {
		$filter = $this->getOrderFilterSql();

		$order_data = [];

		for ($i = 1; $i <= date('t'); $i++) {
			$date = date('Y') . '-' . date('m') . '-' . $i;

			$order_data[date('j', strtotime($date))] = [
				'day'   => date('d', strtotime($date)),
				'total' => 0.0
			];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape(date('Y') . '-' . date('m') . '-1') . "') GROUP BY DATE(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('j', strtotime($result['date_added']))] = [
				'day'   => date('d', strtotime($result['date_added'])),
				'total' => (float)($result['total'] ?? 0)
			];
		}

		return $order_data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	public function getTotalSalesByYear(): array {
		$filter = $this->getOrderFilterSql();

		$order_data = [];

		for ($i = 1; $i <= 12; $i++) {
			$order_data[$i] = [
				'month' => date('M', mktime(0, 0, 0, $i, 1)),
				'total' => 0.0
			];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND YEAR(`date_added`) = YEAR(NOW()) GROUP BY MONTH(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('n', strtotime($result['date_added']))] = [
				'month' => date('M', strtotime($result['date_added'])),
				'total' => (float)($result['total'] ?? 0)
			];
		}

		return $order_data;
	}
}
