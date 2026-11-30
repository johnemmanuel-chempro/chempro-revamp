<?php
namespace Opencart\Admin\Model\Extension\Opencart\Dashboard;
/**
 * Total order counts by period; can exclude rows by `order_status_id` from extension settings.
 *
 * @package Opencart\Admin\Model\Extension\Opencart\Dashboard
 */
class TotalOrderGraph extends \Opencart\System\Engine\Model {
	/**
	 * Order status IDs to exclude (comma-separated list in setting `dashboard_total_order_graph_exclude_status`).
	 *
	 * @return array<int, int>
	 */
	public function getExcludedOrderStatusIds(): array {
		$raw = (string)$this->config->get('dashboard_total_order_graph_exclude_status');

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
	 * SQL fragment: valid orders only, excluding configured status IDs.
	 */
	private function getOrderFilterSql(): string {
		$sql = " `order_status_id` > '0'";

		$exclude = $this->getExcludedOrderStatusIds();

		if ($exclude) {
			$sql .= " AND `order_status_id` NOT IN(" . implode(',', $exclude) . ")";
		}

		return $sql;
	}

	/**
	 * @return array<int, array<string, int>>
	 */
	public function getTotalOrdersByDay(): array {
		$filter = $this->getOrderFilterSql();

		$order_data = [];

		for ($i = 0; $i < 24; $i++) {
			$order_data[$i] = [
				'hour'  => $i,
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, HOUR(`date_added`) AS hour FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) = DATE(NOW()) GROUP BY HOUR(`date_added`) ORDER BY `date_added` ASC");

		foreach ($query->rows as $result) {
			$order_data[$result['hour']] = [
				'hour'  => $result['hour'],
				'total' => $result['total']
			];
		}

		return $order_data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	public function getTotalOrdersByWeek(): array {
		$filter = $this->getOrderFilterSql();

		$order_data = [];

		$date_start = strtotime('-' . date('w') . ' days');

		for ($i = 0; $i < 7; $i++) {
			$date = date('Y-m-d', $date_start + ($i * 86400));

			$order_data[date('w', strtotime($date))] = [
				'day'   => date('D', strtotime($date)),
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape(date('Y-m-d', $date_start)) . "') GROUP BY DAYNAME(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('w', strtotime($result['date_added']))] = [
				'day'   => date('D', strtotime($result['date_added'])),
				'total' => $result['total']
			];
		}

		return $order_data;
	}

	/**
	 * Previous Sun–Sat window (same week boundaries as getTotalOrdersByWeek, one week earlier).
	 *
	 * @return array<int, array<string, int|string>>
	 */
	public function getTotalOrdersByLastWeek(): array {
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
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($start_sql) . "') AND DATE(`date_added`) <= DATE('" . $this->db->escape($end_sql) . "') GROUP BY DAYNAME(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('w', strtotime($result['date_added']))] = [
				'day'   => date('D', strtotime($result['date_added'])),
				'total' => $result['total']
			];
		}

		return $order_data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	public function getTotalOrdersByMonth(): array {
		$filter = $this->getOrderFilterSql();

		$order_data = [];

		for ($i = 1; $i <= date('t'); $i++) {
			$date = date('Y') . '-' . date('m') . '-' . $i;

			$order_data[date('j', strtotime($date))] = [
				'day'   => date('d', strtotime($date)),
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape(date('Y') . '-' . date('m') . '-1') . "') GROUP BY DATE(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('j', strtotime($result['date_added']))] = [
				'day'   => date('d', strtotime($result['date_added'])),
				'total' => $result['total']
			];
		}

		return $order_data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	public function getTotalOrdersByYear(): array {
		$filter = $this->getOrderFilterSql();

		$order_data = [];

		for ($i = 1; $i <= 12; $i++) {
			$order_data[$i] = [
				'month' => date('M', mktime(0, 0, 0, $i, 1)),
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND YEAR(`date_added`) = YEAR(NOW()) GROUP BY MONTH(`date_added`)");

		foreach ($query->rows as $result) {
			$order_data[date('n', strtotime($result['date_added']))] = [
				'month' => date('M', strtotime($result['date_added'])),
				'total' => $result['total']
			];
		}

		return $order_data;
	}
}
