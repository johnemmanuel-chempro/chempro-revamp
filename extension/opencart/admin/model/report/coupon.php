<?php
namespace Opencart\Admin\Model\Extension\Opencart\Report;
/**
 * Class Coupon
 *
 * Can be called from $this->load->model('extension/opencart/report/coupon');
 *
 * @package Opencart\Admin\Model\Extension\Opencart\Report
 */
class Coupon extends \Opencart\System\Engine\Model {
	/**
	 * Get Coupons
	 *
	 * Orders / totals from order_total (title "Coupon (CODE)"), not coupon_history.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @example
	 *
	 * $results = $this->model_extension_opencart_report_coupon->getCoupons();
	 */
	public function getCoupons(array $data = []): array {
		$sql = "SELECT `c`.`coupon_id`, `c`.`name`, `c`.`code`, COUNT(DISTINCT `ot`.`order_id`) AS `orders`, SUM(`ot`.`value`) AS `total`
			FROM `" . DB_PREFIX . "order_total` `ot`
			INNER JOIN `" . DB_PREFIX . "order` `o` ON (`ot`.`order_id` = `o`.`order_id`)
			INNER JOIN `" . DB_PREFIX . "coupon` `c` ON (`ot`.`title` LIKE CONCAT('%(', `c`.`code`, ')'))
			WHERE `ot`.`code` = 'coupon'
				AND `o`.`order_status_id` > '0'";

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`o`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		$sql .= " GROUP BY `c`.`coupon_id` ORDER BY `total` DESC";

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
	 * Get Total Coupons
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of coupon records
	 *
	 * @example
	 *
	 * $coupon_total = $this->model_extension_opencart_report_coupon->getTotalCoupons()
	 */
	public function getTotalCoupons(array $data = []): int {
		$sql = "SELECT COUNT(DISTINCT `c`.`coupon_id`) AS `total`
			FROM `" . DB_PREFIX . "order_total` `ot`
			INNER JOIN `" . DB_PREFIX . "order` `o` ON (`ot`.`order_id` = `o`.`order_id`)
			INNER JOIN `" . DB_PREFIX . "coupon` `c` ON (`ot`.`title` LIKE CONCAT('%(', `c`.`code`, ')'))
			WHERE `ot`.`code` = 'coupon'
				AND `o`.`order_status_id` > '0'";

		if (!empty($data['filter_date_start'])) {
			$sql .= " AND DATE(`o`.`date_added`) >= DATE('" . $this->db->escape((string)$data['filter_date_start']) . "')";
		}

		if (!empty($data['filter_date_end'])) {
			$sql .= " AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape((string)$data['filter_date_end']) . "')";
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}
}
