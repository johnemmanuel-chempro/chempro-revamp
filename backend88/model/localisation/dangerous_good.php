<?php
namespace Opencart\Admin\Model\Localisation;
/**
 * Class Order Status
 *
 * Can be loaded using $this->load->model('localisation/dangerous_good');
 *
 * @package Opencart\Admin\Model\Localisation
 */
class DangerousGood extends \Opencart\System\Engine\Model {
	/**
	 * Add Order Status
	 *
	 * Create a new order status record in the database.
	 *
	 * @param array<string, mixed> $data array of data
	 *
	 * @return ?int
	 *
	 * @example
	 *
	 * $dangerous_goods['dangerous_good'][1] = [
	 *     'name'        => 'Order Status Name'
	 * ];
	 *
	 * $this->load->model('localisation/dangerous_goods');
	 *
	 * $dangerous_good_id = $this->model_localisation_dangerous_good->addOrderStatus($dangerous_goods_data);
	 */
	public function addDangerousGoods(array $data): ?int {
		$dangerous_good_id = 0;

		foreach ($data['dangerous_good'] as $language_id => $dangerous_good) {
			if (!$dangerous_good_id) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "dangerous_good` SET `language_id` = '" . (int)$language_id . "', `name` = '" . $this->db->escape($dangerous_good['name']) . "'");

				$dangerous_good_id = $this->db->getLastId();
			} else {
				$this->model_localisation_dangerous_good->addDescription($dangerous_good_id, $language_id, $dangerous_good);
			}
		}

		$this->cache->delete('dangerous_good');

		return $dangerous_good_id;
	}

	/**
	 * Edit Order Status
	 *
	 * Edit order status record in the database.
	 *
	 * @param int                  $dangerous_good_id primary key of the order status record
	 * @param array<string, mixed> $data            array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $dangerous_good_data['dangerous_good'][1] = [
	 *     'name'        => 'Order Status Name'
	 * ];
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $this->model_localisation_dangerous_good->editOrderStatus($dangerous_good_id, $dangerous_good_data);
	 */
	public function editDangerousGoods(int $dangerous_good_id, array $data): void {
		$this->deleteDangerousGoods($dangerous_good_id);

		foreach ($data['dangerous_good'] as $language_id => $value) {
			$this->model_localisation_dangerous_good->addDescription($dangerous_good_id, $language_id, $value);
		}

		$this->cache->delete('dangerous_good');
	}

	/**
	 * Delete Order Status
	 *
	 * Delete order status record in the database.
	 *
	 * @param int $dangerous_good_id primary key of the order status record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $this->model_localisation_dangerous_good->deleteOrderStatus($dangerous_good_id);
	 */
	public function deleteDangerousGoods(int $dangerous_good_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "dangerous_good` WHERE `dangerous_good_id` = '" . (int)$dangerous_good_id . "'");

		$this->cache->delete('dangerous_good');
	}

	/**
	 * Delete Order Statuses By Language ID
	 *
	 * Delete order statuses by language records in the database.
	 *
	 * @param int $language_id primary key of the language record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $this->model_localisation_dangerous_good->deleteOrderStatusesByLanguageId($language_id);
	 */
	public function deleteDangerousGoodsByLanguageId(int $language_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "dangerous_good` WHERE `language_id` = '" . (int)$language_id . "'");

		$this->cache->delete('dangerous_good');
	}

	/**
	 * Get Order Status
	 *
	 * Get the record of the order status record in the database.
	 *
	 * @param int $dangerous_good_id primary key of the order status record
	 *
	 * @return array<string, mixed> order status record that has order status ID
	 *
	 * @example
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $dangerous_good_info = $this->model_localisation_dangerous_good->getOrderStatus($dangerous_good_id);
	 */
	public function getDangerousGood(int $dangerous_good_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "dangerous_good` WHERE `dangerous_good_id` = '" . (int)$dangerous_good_id . "' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return $query->row;
	}

	/**
	 * Get Order Statuses
	 *
	 * Get the record of the order status records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> order status records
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
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $results = $this->model_localisation_dangerous_good->getOrderStatuses($filter_data);
	 */
	public function getDangerousGoods(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "dangerous_good` WHERE `language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `name`";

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

		$key = md5($sql);

		$dangerous_good_data = $this->cache->get('dangerous_good.' . $key);

		if (!$dangerous_good_data) {
			$query = $this->db->query($sql);

			$dangerous_good_data = $query->rows;

			$this->cache->set('dangerous_good.' . $key, $dangerous_good_data);
		}

		return $dangerous_good_data;
	}

	/**
	 * Add Description
	 *
	 * Create a new order status description record in the database.
	 *
	 * @param int                  $dangerous_good_id primary key of the order status record
	 * @param int                  $language_id     primary key of the language record
	 * @param array<string, mixed> $data            array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $dangerous_good_data = [
	 *     'name' => 'Order Status Name'
	 * ];
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $this->model_localisation_dangerous_good->addDescription($dangerous_good_id, $language_id, $dangerous_good_data);
	 */
	public function addDescription(int $dangerous_good_id, int $language_id, array $data): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "dangerous_good` SET `dangerous_good_id` = '" . (int)$dangerous_good_id . "', `language_id` = '" . (int)$language_id . "', `name` = '" . $this->db->escape($data['name']) . "'");
	}

	/**
	 * Get Descriptions
	 *
	 * Get the record of the order status description records in the database.
	 *
	 * @param int $dangerous_good_id primary key of the order status record
	 *
	 * @return array<int, array<string, string>> description records that have order status ID
	 *
	 * @example
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $dangerous_good = $this->model_localisation_dangerous_good->getDescriptions($dangerous_good_id);
	 */
	public function getDescriptions(int $dangerous_good_id): array {
		$dangerous_good_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "dangerous_good` WHERE `dangerous_good_id` = '" . (int)$dangerous_good_id . "'");

		foreach ($query->rows as $result) {
			$dangerous_good_data[$result['language_id']] = $result;
		}

		return $dangerous_good_data;
	}

	/**
	 * Get Descriptions By Language ID
	 *
	 * Get the record of the order status descriptions by language records in the database.
	 *
	 * @param int $language_id primary key of the language record
	 *
	 * @return array<int, array<string, mixed>> description records that have language ID
	 *
	 * @example
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $results = $this->model_localisation_dangerous_good->getDescriptionsByLanguageId($language_id);
	 */
	public function getDescriptionsByLanguageId(int $language_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "dangerous_good` WHERE `language_id` = '" . (int)$language_id . "'");

		return $query->rows;
	}

	/**
	 * Get Total Order Statuses
	 *
	 * Get the total number of order status records in the database.
	 *
	 * @return int total number of order status records
	 *
	 * @example
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $dangerous_good_total = $this->model_localisation_dangerous_good->getTotalOrderStatuses();
	 */
	public function getTotalDangerousGoods(): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "dangerous_good` WHERE `language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return (int)$query->row['total'];
	}
}
