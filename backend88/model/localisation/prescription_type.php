<?php
namespace Opencart\Admin\Model\Localisation;
/**
 * Class Order Status
 *
 * Can be loaded using $this->load->model('localisation/prescription_type');
 *
 * @package Opencart\Admin\Model\Localisation
 */
class PrescriptionType extends \Opencart\System\Engine\Model {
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
	 * $prescription_type['prescription_type'][1] = [
	 *     'name'        => 'Order Status Name'
	 * ];
	 *
	 * $this->load->model('localisation/dangerous_goods');
	 *
	 * $prescription_type_id = $this->model_localisation_prescription_type->addOrderStatus($prescription_type_data);
	 */
	public function addPrescriptionType(array $data): ?int {
		$prescription_type_id = 0;

		foreach ($data['prescription_type'] as $language_id => $prescription_type) {
			if (!$prescription_type_id) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "prescription_type` SET `language_id` = '" . (int)$language_id . "', `name` = '" . $this->db->escape($prescription_type['name']) . "', `description` = '" . $this->db->escape($prescription_type['description']) . "'");

				$prescription_type_id = $this->db->getLastId();
			} else {
				$this->model_localisation_prescription_type->addDescription($prescription_type_id, $language_id, $prescription_type);
			}
		}

		$this->cache->delete('prescription_type');

		return $prescription_type_id;
	}

	/**
	 * Edit Order Status
	 *
	 * Edit order status record in the database.
	 *
	 * @param int                  $prescription_type_id primary key of the order status record
	 * @param array<string, mixed> $data            array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $prescription_type_data['prescription_type'][1] = [
	 *     'name'        => 'Order Status Name'
	 * ];
	 *
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $this->model_localisation_prescription_type->editOrderStatus($prescription_type_id, $prescription_type_data);
	 */
	public function editPrescriptionType(int $prescription_type_id, array $data): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "prescription_type` SET `language_id` = 1, `name` = '" . $this->db->escape($data['prescription_type']) . "', `description` = '" . $this->db->escape($data['prescription_description']) . "' WHERE prescription_type_id = '". $prescription_type_id ."'");

		$this->cache->delete('prescription_type');
	}

	/**
	 * Delete Order Status
	 *
	 * Delete order status record in the database.
	 *
	 * @param int $prescription_type_id primary key of the order status record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $this->model_localisation_prescription_type->deleteOrderStatus($prescription_type_id);
	 */
	public function deletePrescriptionType(int $prescription_type_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "prescription_type` WHERE `prescription_type_id` = '" . (int)$prescription_type_id . "'");

		$this->cache->delete('prescription_type');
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
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $this->model_localisation_prescription_type->deleteOrderStatusesByLanguageId($language_id);
	 */
	public function deletePrescriptionTypesByLanguageId(int $language_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "prescription_type` WHERE `language_id` = '" . (int)$language_id . "'");

		$this->cache->delete('prescription_type');
	}

	/**
	 * Get Order Status
	 *
	 * Get the record of the order status record in the database.
	 *
	 * @param int $prescription_type_id primary key of the order status record
	 *
	 * @return array<string, mixed> order status record that has order status ID
	 *
	 * @example
	 *
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $prescription_type_info = $this->model_localisation_prescription_type->getOrderStatus($prescription_type_id);
	 */
	public function getPrescriptionType(int $prescription_type_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "prescription_type` WHERE `prescription_type_id` = '" . (int)$prescription_type_id . "' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "'");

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
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $results = $this->model_localisation_prescription_type->getOrderStatuses($filter_data);
	 */
	public function getPrescriptionTypes(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "prescription_type` WHERE `language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `name`";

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

		$prescription_type_data = $this->cache->get('prescription_type.' . $key);

		if (!$prescription_type_data) {
			$query = $this->db->query($sql);

			$prescription_type_data = $query->rows;

			$this->cache->set('prescription_type.' . $key, $prescription_type_data);
		}

		return $prescription_type_data;
	}

	/**
	 * Add Description
	 *
	 * Create a new order status description record in the database.
	 *
	 * @param int                  $prescription_type_id primary key of the order status record
	 * @param int                  $language_id     primary key of the language record
	 * @param array<string, mixed> $data            array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $prescription_type_data = [
	 *     'name' => 'Order Status Name'
	 * ];
	 *
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $this->model_localisation_prescription_type->addDescription($prescription_type_id, $language_id, $prescription_type_data);
	 */
	public function addDescription(int $prescription_type_id, int $language_id, array $data): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "prescription_type` SET `prescription_type_id` = '" . (int)$prescription_type_id . "', `language_id` = '" . (int)$language_id . "', `name` = '" . $this->db->escape($data['name']) . "'");
	}

	/**
	 * Get Descriptions
	 *
	 * Get the record of the order status description records in the database.
	 *
	 * @param int $prescription_type_id primary key of the order status record
	 *
	 * @return array<int, array<string, string>> description records that hav
	 * e order status ID
	 *
	 * @example
	 *
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $prescription_type = $this->model_localisation_prescription_type->getDescriptions($prescription_type_id);
	 */
	public function getDescriptions(int $prescription_type_id): array {
		$prescription_type_data = [];

		$prescription_type_data = $this->db->query("SELECT * FROM `" . DB_PREFIX . "prescription_type` WHERE `prescription_type_id` = '" . (int)$prescription_type_id . "'");

		

		return $prescription_type_data->row;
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
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $results = $this->model_localisation_prescription_type->getDescriptionsByLanguageId($language_id);
	 */
	public function getDescriptionsByLanguageId(int $language_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "prescription_type` WHERE `language_id` = '" . (int)$language_id . "'");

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
	 * $this->load->model('localisation/prescription_type');
	 *
	 * $prescription_type_total = $this->model_localisation_prescription_type->getTotalOrderStatuses();
	 */
	public function getTotalPrescriptionTypes(): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "prescription_type` WHERE `language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return (int)$query->row['total'];
	}
}
