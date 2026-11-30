<?php
namespace Opencart\Admin\Model\Localisation;
/**
 * Class Order Status
 *
 * Can be loaded using $this->load->model('localisation/dangerous_good');
 *
 * @package Opencart\Admin\Model\Localisation
 */
class TgaMessage extends \Opencart\System\Engine\Model {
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
	 * $tga_messages['tga_message'][1] = [
	 *     'title'        => 'Tga Title',
	 *     'message'        => 'Tga Message'
	 * ];
	 *
	 * $this->load->model('localisation/tga_message');
	 *
	 * $tga_message_id = $this->model_localisation_tga_message->addTgaMessage($tga_messages_data);
	 */
	public function addTgaMessage(array $data): ?int {
		$tga_message_id = 0;
		foreach ($data['tga_message'] as $language_id => $tga_message) {
			if (!$tga_message_id) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "tga_messages` SET `tga_language_id` = '" . (int)$language_id . "', `tga_title` = '" . $this->db->escape($tga_message['tga_title']) . "', `tga_message` = '" . $this->db->escape($tga_message['tga_message']) . "'");

				$tga_message_id = $this->db->getLastId();
			} else {
				$this->model_localisation_tga_message->addDescription($tga_message_id, $language_id, $tga_message);
			}
		}

		$this->cache->delete('tga_message');

		return $tga_message_id;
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
	 *     'message'        => 'Order Status Name'
	 * ];
	 *
	 * $this->load->model('localisation/dangerous_good');
	 *
	 * $this->model_localisation_dangerous_good->editOrderStatus($dangerous_good_id, $dangerous_good_data);
	 */
	public function editTgaMessage(int $tga_message_id, array $data): void {
		$this->deleteTgaMessage($tga_message_id);

		foreach ($data['tga_message'] as $language_id => $value) {
			$this->model_localisation_tga_message->addDescription($tga_message_id, $language_id, $value);
		}

		$this->cache->delete('tga_message');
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
	 * $this->model_localisation_tga_message->deleteOrderStatus($tga_message_id);
	 */
	public function deleteTgaMessage(int $tga_message_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "tga_messages` WHERE `tga_message_id` = '" . (int)$tga_message_id . "'");

		$this->cache->delete('tga_message');
	}

	/**	
	 * Delete Tga Message By Language ID
	 *
	 * Delete tga message by language records in the database.
	 *
	 * @param int $language_id primary key of the language record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('localisation/tga_message');
	 *
	 * $this->model_localisation_tga_message->deleteTgaMessageByLanguageId($language_id);
	 */
	public function deleteTgaMessageByLanguageId(int $language_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "tga_messages` WHERE `tga_language_id` = '" . (int)$language_id . "'");

		$this->cache->delete('tga_message');
	}

	/**
	 * Get Order Status
	 *
	 * Get the record of the order status record in the database.
	 *
	 * @param int $tga_message_id primary key of the tga message record
	 *
	 * @return array<string, mixed> tga message record that has tga message ID
	 *
	 * @example
	 *
	 * $this->load->model('localisation/tga_message');
	 *
	 * $tga_message_info = $this->model_localisation_tga_message->getTgaMessage($tga_message_id);
	 */
	public function getTgaMessage(int $tga_message_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "tga_messages` WHERE `tga_message_id` = '" . (int)$tga_message_id . "' AND `tga_language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return $query->row;
	}

	/**
	 * Get Tga Messages
	 *
	 * Get the record of the tga message records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> tga message records
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'sort'  => 'message',
	 *     'order' => 'DESC',
	 *     'start' => 0,
	 *     'limit' => 10
	 * ];
	 *
	 * $this->load->model('localisation/tga_message');
	 *
	 * $results = $this->model_localisation_tga_message->getTgaMessages($filter_data);
	 */
	public function getTgaMessages(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "tga_messages` WHERE `tga_language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `tga_message`";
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

		$tga_message_data = $this->cache->get('tga_message.' . $key);

		if (!$tga_message_data) {
			$query = $this->db->query($sql);

			$tga_message_data = $query->rows;

			$this->cache->set('tga_message.' . $key, $tga_message_data);
		}
		
		return $tga_message_data;
	}

	/**
	 * Add Description
	 *
	 * Create a new order status description record in the database.
	 *
	 * @param int                  $tga_message_id primary key of the tga message record
	 * @param int                  $language_id     primary key of the language record
	 * @param array<string, mixed> $data            array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $tga_message_data = [
	 *     'tga_title'   => 'Tga Title',
	 *     'tga_message' => 'Tga Message'
	 * ];
	 *
	 * $this->load->model('localisation/tga_message');
	 *
	 * $this->model_localisation_tga_message->addDescription($tga_message_id, $language_id, $tga_message_data);
	 */
	public function addDescription(int $tga_message_id, int $language_id, array $data): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "tga_messages` SET `tga_message_id` = '" . (int)$tga_message_id . "', `tga_language_id` = '" . (int)$language_id . "', `tga_title` = '" . $this->db->escape($data['tga_title']) . "', `tga_message` = '" . $this->db->escape($data['tga_message']) . "'");
	}

	/**
	 * Get Descriptions
	 *
	 * Get the record of the order status description records in the database.
	 *
	 * @param int $tga_message_id primary key of the tga message record
	 *
	 * @return array<string, mixed> tga message record that has tga message ID
	 *
	 * @example
	 *
	 * $this->load->model('localisation/tga_message');
	 *
	 * $tga_message = $this->model_localisation_tga_message->getTgaMessagesById($tga_message_id);
	 */
	public function getTgaMessagesById(int $tga_message_id): array {
		$tga_message_data = [];
		$sql = "SELECT * FROM `" . DB_PREFIX . "tga_messages` WHERE `tga_message_id` = '" . (int)$tga_message_id . "'";
		$query = $this->db->query($sql);

		foreach ($query->rows as $result) {
			$tga_message_data[$result['tga_language_id']] = $result;
		}


		return $tga_message_data;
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
	 * $this->load->model('localisation/tga_message');
	 *
	 * $results = $this->model_localisation_tga_message->getDescriptionsByLanguageId($language_id);
	 */
	public function getDescriptionsByLanguageId(int $language_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "tga_messages` WHERE `tga_language_id` = '" . (int)$language_id . "'");

		return $query->rows;
	}

	/**
	 * Get Total Tga Messages
	 *
	 * Get the total number of tga message records in the database.
	 *
	 * @return int total number of tga message records
	 *
	 * @example
	 *
	 * $this->load->model('localisation/tga_message');
	 *
	 * $tga_message_total = $this->model_localisation_tga_message->getTotalTgaMessages();
	 */
	public function getTotalTgaMessages(): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "tga_messages` WHERE `tga_language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return (int)$query->row['total'];
	}
}
