<?php
namespace Opencart\Admin\Model\Extension\Opencart\Report;
/**
 * Orders for a product within Products Purchased report filters (custom).
 *
 * Can be called from $this->load->model('extension/opencart/report/product_purchased_orders');
 *
 * @package Opencart\Admin\Model\Extension\Opencart\Report
 */
class ProductPurchasedOrders extends \Opencart\System\Engine\Model {
	/**
	 * Orders that include the product, matching report filters.
	 *
	 * @param array<string, mixed> $data filter_product_id (required), filter_date_start, filter_date_end, filter_order_status_id, start, limit
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrdersForProduct(array $data = []): array {
		if (empty($data['filter_product_id'])) {
			return [];
		}

		$sql = "SELECT DISTINCT `o`.`order_id`, `o`.`firstname`, `o`.`lastname`, `o`.`email`, `o`.`total`, `o`.`currency_code`, `o`.`currency_value`, `o`.`date_added`, (SELECT `os`.`name` FROM `" . DB_PREFIX . "order_status` `os` WHERE `os`.`order_status_id` = `o`.`order_status_id` AND `os`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') AS `order_status` FROM `" . DB_PREFIX . "order_product` `op` INNER JOIN `" . DB_PREFIX . "order` `o` ON (`op`.`order_id` = `o`.`order_id`) WHERE `op`.`product_id` = '" . (int)$data['filter_product_id'] . "'";

		if (!empty($data['filter_order_status_ids']) && is_array($data['filter_order_status_ids'])) {
			$ids = [];

			foreach ($data['filter_order_status_ids'] as $order_status_id) {
				$ids[] = "'" . (int)$order_status_id . "'";
			}

			$sql .= " AND `o`.`order_status_id` IN(" . implode(',', $ids) . ")";
		} elseif (!empty($data['filter_order_status_id'])) {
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
	 * Total distinct orders for the product with the same filters.
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return int
	 */
	public function getTotalOrdersForProduct(array $data = []): int {
		if (empty($data['filter_product_id'])) {
			return 0;
		}

		$sql = "SELECT COUNT(DISTINCT `o`.`order_id`) AS `total` FROM `" . DB_PREFIX . "order_product` `op` INNER JOIN `" . DB_PREFIX . "order` `o` ON (`op`.`order_id` = `o`.`order_id`) WHERE `op`.`product_id` = '" . (int)$data['filter_product_id'] . "'";

		if (!empty($data['filter_order_status_ids']) && is_array($data['filter_order_status_ids'])) {
			$ids = [];

			foreach ($data['filter_order_status_ids'] as $order_status_id) {
				$ids[] = "'" . (int)$order_status_id . "'";
			}

			$sql .= " AND `o`.`order_status_id` IN(" . implode(',', $ids) . ")";
		} elseif (!empty($data['filter_order_status_id'])) {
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
}
