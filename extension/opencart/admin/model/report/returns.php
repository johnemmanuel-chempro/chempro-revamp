<?php
namespace Opencart\Admin\Model\Extension\Opencart\Report;
/**
 * Class Returns
 *
 * Can be called from $this->load->model('extension/opencart/report/returns');
 *
 * @package Opencart\Admin\Model\Extension\Opencart\Report
 */
class Returns extends \Opencart\System\Engine\Model {
	/**
	 * Get Returns
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_returns->getReturns();
	 */
	public function getReturns(array $data = []): array {
		$sql = "SELECT MIN(`r`.`date_added`) AS `date_start`, MAX(`r`.`date_added`) AS `date_end`, COUNT(`r`.`return_id`) AS `returns`, YEAR(MIN(`r`.`date_added`)) AS `period_year`, MONTH(MIN(`r`.`date_added`)) AS `period_month`, DAY(MIN(`r`.`date_added`)) AS `period_day`, WEEK(MIN(`r`.`date_added`)) AS `period_week` FROM `" . DB_PREFIX . "return` `r`";

		if (!empty($data['filter_return_status_id'])) {
			$sql .= " WHERE `r`.`return_status_id` = '" . (int)$data['filter_return_status_id'] . "'";
		} else {
			$sql .= " WHERE `r`.`return_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`r`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`r`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		if (isset($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		switch ($group) {
			case 'day':
				$sql .= " GROUP BY YEAR(`r`.`date_added`), MONTH(`r`.`date_added`), DAY(`r`.`date_added`)";
				break;
			default:
			case 'week':
				$sql .= " GROUP BY YEAR(`r`.`date_added`), WEEK(`r`.`date_added`)";
				break;
			case 'month':
				$sql .= " GROUP BY YEAR(`r`.`date_added`), MONTH(`r`.`date_added`)";
				break;
			case 'year':
				$sql .= " GROUP BY YEAR(`r`.`date_added`)";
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
	 * Get Total Returns
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of return records
	 *
	 * @example
	 *
	 * $return_total = $this->model_extension_opencart_report_returns->getTotalReturns();
	 */
	public function getTotalReturns(array $data = []): int {
		if (!empty($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		switch ($group) {
			case 'day':
				$sql = "SELECT COUNT(DISTINCT YEAR(`date_added`), MONTH(`date_added`), DAY(`date_added`)) AS `total` FROM `" . DB_PREFIX . "return`";
				break;
			default:
			case 'week':
				$sql = "SELECT COUNT(DISTINCT YEAR(`date_added`), WEEK(`date_added`)) AS `total` FROM `" . DB_PREFIX . "return`";
				break;
			case 'month':
				$sql = "SELECT COUNT(DISTINCT YEAR(`date_added`), MONTH(`date_added`)) AS `total` FROM `" . DB_PREFIX . "return`";
				break;
			case 'year':
				$sql = "SELECT COUNT(DISTINCT YEAR(`date_added`)) AS `total` FROM `" . DB_PREFIX . "return`";
				break;
		}

		if (!empty($data['filter_return_status_id'])) {
			$sql .= " WHERE `return_status_id` = '" . (int)$data['filter_return_status_id'] . "'";
		} else {
			$sql .= " WHERE `return_status_id` > '0'";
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
	 * Returns in one report period (same grouping as getReturns).
	 *
	 * @param array<string, mixed> $data filter_period_anchor (required), filter_group, filter_return_status_id, start, limit
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getReturnDetails(array $data = []): array {
		if (empty($data['filter_period_year']) && empty($data['filter_period_anchor'])) {
			return [];
		}

		$sql = "SELECT `r`.`return_id`, `r`.`order_id`, `r`.`firstname`, `r`.`lastname`, `r`.`product`, `r`.`quantity`, `r`.`date_added`, (SELECT `rs`.`name` FROM `" . DB_PREFIX . "return_status` `rs` WHERE `rs`.`return_status_id` = `r`.`return_status_id` AND `rs`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') AS `return_status` FROM `" . DB_PREFIX . "return` `r` WHERE 1";

		$sql .= $this->buildReturnDetailFilterSql($data);

		$sql .= " ORDER BY `r`.`date_added` DESC";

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
	 * Total returns in one report period.
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return int
	 */
	public function getTotalReturnDetails(array $data = []): int {
		if (empty($data['filter_period_year']) && empty($data['filter_period_anchor'])) {
			return 0;
		}

		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "return` `r` WHERE 1";

		$sql .= $this->buildReturnDetailFilterSql($data);

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * @param array<string, mixed> $data
	 *
	 * @return string
	 */
	private function buildReturnDetailFilterSql(array $data): string {
		$sql = '';

		if (!empty($data['filter_return_status_id'])) {
			$sql .= " AND `r`.`return_status_id` = '" . (int)$data['filter_return_status_id'] . "'";
		} else {
			$sql .= " AND `r`.`return_status_id` > '0'";
		}

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`r`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`r`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		if (isset($data['filter_group'])) {
			$group = $data['filter_group'];
		} else {
			$group = 'week';
		}

		if (isset($data['filter_period_year'])) {
			$period_year = (int)$data['filter_period_year'];
		} else {
			$period_year = 0;
		}

		if (isset($data['filter_period_month'])) {
			$period_month = (int)$data['filter_period_month'];
		} else {
			$period_month = 0;
		}

		if (isset($data['filter_period_day'])) {
			$period_day = (int)$data['filter_period_day'];
		} else {
			$period_day = 0;
		}

		if (isset($data['filter_period_week'])) {
			$period_week = (int)$data['filter_period_week'];
		} else {
			$period_week = 0;
		}

		if ($period_year) {
			switch ($group) {
				case 'day':
					$sql .= " AND YEAR(`r`.`date_added`) = '" . $period_year . "'";
					$sql .= " AND MONTH(`r`.`date_added`) = '" . $period_month . "'";
					$sql .= " AND DAY(`r`.`date_added`) = '" . $period_day . "'";
					break;
				case 'month':
					$sql .= " AND YEAR(`r`.`date_added`) = '" . $period_year . "'";
					$sql .= " AND MONTH(`r`.`date_added`) = '" . $period_month . "'";
					break;
				case 'year':
					$sql .= " AND YEAR(`r`.`date_added`) = '" . $period_year . "'";
					break;
				default:
				case 'week':
					$sql .= " AND YEAR(`r`.`date_added`) = '" . $period_year . "'";
					$sql .= " AND WEEK(`r`.`date_added`) = '" . $period_week . "'";
					break;
			}
		} elseif (!empty($data['filter_period_anchor'])) {
			$anchor = $this->db->escape((string)$data['filter_period_anchor']);

			switch ($group) {
				case 'day':
					$sql .= " AND YEAR(`r`.`date_added`) = YEAR('" . $anchor . "')";
					$sql .= " AND MONTH(`r`.`date_added`) = MONTH('" . $anchor . "')";
					$sql .= " AND DAY(`r`.`date_added`) = DAY('" . $anchor . "')";
					break;
				case 'month':
					$sql .= " AND YEAR(`r`.`date_added`) = YEAR('" . $anchor . "')";
					$sql .= " AND MONTH(`r`.`date_added`) = MONTH('" . $anchor . "')";
					break;
				case 'year':
					$sql .= " AND YEAR(`r`.`date_added`) = YEAR('" . $anchor . "')";
					break;
				default:
				case 'week':
					$sql .= " AND YEAR(`r`.`date_added`) = YEAR('" . $anchor . "')";
					$sql .= " AND WEEK(`r`.`date_added`) = WEEK('" . $anchor . "')";
					break;
			}
		}

		return $sql;
	}
}
