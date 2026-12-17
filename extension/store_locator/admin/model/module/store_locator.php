<?php
namespace Opencart\Admin\Model\Extension\StoreLocator\Module;

class StoreLocator extends \Opencart\System\Engine\Model {
	public function install(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "store_location` (
			`store_location_id` int NOT NULL AUTO_INCREMENT,
			`name` varchar(255) NOT NULL,
			`image` varchar(255) NOT NULL DEFAULT '',
			`address` varchar(512) NOT NULL,
			`suburb` varchar(128) NOT NULL DEFAULT '',
			`state` varchar(8) NOT NULL DEFAULT '',
			`postcode` varchar(8) NOT NULL DEFAULT '',
			`phone` varchar(32) NOT NULL DEFAULT '',
			`hours` text NOT NULL,
			`services` text NOT NULL,
			`latitude` decimal(10,7) NOT NULL DEFAULT 0,
			`longitude` decimal(10,7) NOT NULL DEFAULT 0,
			`status` tinyint(1) NOT NULL DEFAULT 1,
			`sort_order` int NOT NULL DEFAULT 0,
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`store_location_id`),
			KEY `status_name` (`status`, `sort_order`, `name`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->ensureServicesColumn();
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureServices($this->db);

		$count = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "store_location`");

		if ((int)$count->row['total'] > 0) {
			return;
		}

		$legacy = $this->db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . DB_PREFIX . "wk_store_locater'");

		if ($legacy->num_rows) {
			$rows = $this->db->query("SELECT * FROM `" . DB_PREFIX . "wk_store_locater` WHERE `wk_store_locater_status` = 'enable'")->rows;

			foreach ($rows as $row) {
				$latitude = (float)$row['wk_store_locater_latitude'];
				$longitude = (float)$row['wk_store_locater_longitude'];

				if ($latitude == 0.0 && $longitude == 0.0) {
					continue;
				}

				$address = trim((string)$row['wk_store_locater_address']);
				$place = $this->placeFromAddress($address);

				$this->insert([
					'name' => trim((string)$row['wk_store_locater_title']) ?: trim((string)$row['wk_store_locater_name']),
					'address' => $address,
					'suburb' => $place['suburb'],
					'state' => $place['state'],
					'postcode' => $place['postcode'],
					'phone' => '',
					'hours' => '',
					'services' => '[]',
					'latitude' => $latitude,
					'longitude' => $longitude,
					'status' => 1,
					'sort_order' => 0
				]);
			}

			return;
		}

		$this->insert([
			'name' => 'Inala Chempro Chemist',
			'address' => 'Shop 8-11 Inala Central Shopping Centre, Kittyhawk Ave, Inala QLD 4077',
			'suburb' => 'Inala',
			'state' => 'QLD',
			'postcode' => '4077',
			'phone' => '',
			'hours' => '',
			'services' => '[]',
			'latitude' => -27.5994550,
			'longitude' => 152.9734290,
			'status' => 1,
			'sort_order' => 0
		]);

		$this->insert([
			'name' => 'Ipswich Limestone Chempro Chemist',
			'address' => '2/10 Brisbane Street, Ipswich QLD 4305',
			'suburb' => 'Ipswich',
			'state' => 'QLD',
			'postcode' => '4305',
			'phone' => '',
			'hours' => '',
			'services' => '[]',
			'latitude' => -27.6422702,
			'longitude' => 152.7520932,
			'status' => 1,
			'sort_order' => 0
		]);
	}

	public function addStore(array $data): int {
		$this->insert($data);
		$this->cache->delete('store_locator.list');

		return $this->db->getLastId();
	}

	public function editStore(int $store_location_id, array $data): void {
		$this->ensureServicesColumn();
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureImageColumn($this->db);
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureBookingsColumn($this->db);
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureDescriptionColumn($this->db);
		$this->db->query("UPDATE `" . DB_PREFIX . "store_location` SET
			`name` = '" . $this->db->escape($data['name']) . "',
			`address` = '" . $this->db->escape($data['address']) . "',
			`suburb` = '" . $this->db->escape($data['suburb']) . "',
			`state` = '" . $this->db->escape($data['state']) . "',
			`postcode` = '" . $this->db->escape($data['postcode']) . "',
			`image` = '" . $this->db->escape((string)($data['image'] ?? '')) . "',
			`phone` = '" . $this->db->escape($data['phone']) . "',
			`hours` = '" . $this->db->escape($data['hours']) . "',
			`description` = '" . $this->db->escape((string)($data['description'] ?? '')) . "',
			`services` = '" . $this->db->escape((string)($data['services'] ?? '[]')) . "',
			`bookings` = '" . $this->db->escape((string)($data['bookings'] ?? '[]')) . "',
			`latitude` = '" . (float)$data['latitude'] . "',
			`longitude` = '" . (float)$data['longitude'] . "',
			`status` = '" . (int)$data['status'] . "',
			`sort_order` = '" . (int)$data['sort_order'] . "',
			`date_modified` = NOW()
			WHERE `store_location_id` = '" . (int)$store_location_id . "'");

		$this->cache->delete('store_locator.list');
	}

	public function deleteStore(int $store_location_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "store_location` WHERE `store_location_id` = '" . (int)$store_location_id . "'");
		$this->deleteSeo($store_location_id);
		$this->cache->delete('store_locator.list');
	}

	public function getSeo(int $store_location_id): string {
		$query = $this->db->query("SELECT `keyword` FROM `" . DB_PREFIX . "seo_url` WHERE `key` = 'store_location_id' AND `value` = '" . (int)$store_location_id . "' LIMIT 1");

		return (string)($query->row['keyword'] ?? '');
	}

	public function seoTaken(string $keyword, int $store_location_id): bool {
		$query = $this->db->query("SELECT `seo_url_id` FROM `" . DB_PREFIX . "seo_url` WHERE `keyword` = '" . $this->db->escape($keyword) . "' AND NOT (`key` = 'store_location_id' AND `value` = '" . (int)$store_location_id . "') LIMIT 1");

		return (bool)$query->num_rows;
	}

	public function saveSeo(int $store_location_id, string $keyword): void {
		$this->deleteSeo($store_location_id);

		if ($keyword === '') {
			return;
		}

		$languages = $this->db->query("SELECT `language_id` FROM `" . DB_PREFIX . "language`")->rows;

		foreach ($languages as $language) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "seo_url` SET `store_id` = '0', `language_id` = '" . (int)$language['language_id'] . "', `key` = 'store_location_id', `value` = '" . (int)$store_location_id . "', `keyword` = '" . $this->db->escape($keyword) . "', `sort_order` = '1'");
		}
	}

	private function deleteSeo(int $store_location_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "seo_url` WHERE `key` = 'store_location_id' AND `value` = '" . (int)$store_location_id . "'");
	}

	public function getStore(int $store_location_id): array {
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureImageColumn($this->db);
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureBookingsColumn($this->db);
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureDescriptionColumn($this->db);
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "store_location` WHERE `store_location_id` = '" . (int)$store_location_id . "'");

		return $query->row;
	}

	public function getStores(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "store_location`";
		$where = $this->filter($data);

		if ($where) {
			$sql .= " WHERE " . $where;
		}

		$sql .= " ORDER BY `name` ASC";

		if (isset($data['start']) || isset($data['limit'])) {
			$start = (int)($data['start'] ?? 0);
			$limit = (int)($data['limit'] ?? 20);
			$sql .= " LIMIT " . max(0, $start) . "," . max(1, $limit);
		}

		return $this->db->query($sql)->rows;
	}

	public function getTotalStores(array $data = []): int {
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "store_location`";
		$where = $this->filter($data);

		if ($where) {
			$sql .= " WHERE " . $where;
		}

		return (int)$this->db->query($sql)->row['total'];
	}

	public function placeFromAddress(string $address): array {
		$place = ['suburb' => '', 'state' => '', 'postcode' => ''];

		if (preg_match_all('/([A-Za-z][A-Za-z \'.-]{1,60}?)\s+(QLD|NSW|VIC|SA|WA|TAS|NT|ACT)\s+(\d{4})/i', $address, $matches, PREG_SET_ORDER)) {
			$last = $matches[count($matches) - 1];
			$place['suburb'] = trim($last[1], " ,");
			$place['state'] = strtoupper($last[2]);
			$place['postcode'] = $last[3];
		}

		return $place;
	}

	public function services(): array {
		$this->ensureServicesColumn();

		return \Opencart\System\Library\Extension\StoreLocator\Locator::services($this->db);
	}

	public function saveServices(array $posted, string $new_name, string $new_icon = '', string $new_description = ''): void {
		$this->ensureServicesColumn();
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureServices($this->db);

		foreach ($posted as $id => $row) {
			$id = (int)$id;

			if ($id < 1 || !is_array($row)) {
				continue;
			}

			if (!empty($row['delete'])) {
				$this->db->query("DELETE FROM `" . DB_PREFIX . "store_service` WHERE `store_service_id` = '" . $id . "'");
				$this->removeServiceFromStores($id);
				continue;
			}

			$name = trim((string)($row['name'] ?? ''));

			if ($name === '' || strlen($name) > 128) {
				continue;
			}

			$icon = \Opencart\System\Library\Extension\StoreLocator\Locator::icon((string)($row['icon'] ?? ''));
			$description = \Opencart\System\Library\Extension\StoreLocator\Locator::description((string)($row['description'] ?? ''));
			$this->db->query("UPDATE `" . DB_PREFIX . "store_service` SET `name` = '" . $this->db->escape($name) . "', `description` = '" . $this->db->escape($description) . "', `icon` = '" . $this->db->escape($icon) . "', `sort_order` = '" . (int)($row['sort_order'] ?? 0) . "' WHERE `store_service_id` = '" . $id . "'");
		}

		$new_name = trim($new_name);

		if ($new_name !== '' && strlen($new_name) <= 128) {
			$sort = $this->db->query("SELECT MAX(`sort_order`) AS `sort_order` FROM `" . DB_PREFIX . "store_service`");
			$next = (int)($sort->row['sort_order'] ?? 0) + 1;
			$icon = \Opencart\System\Library\Extension\StoreLocator\Locator::icon($new_icon);
			$description = \Opencart\System\Library\Extension\StoreLocator\Locator::description($new_description);
			$this->db->query("INSERT INTO `" . DB_PREFIX . "store_service` SET `name` = '" . $this->db->escape($new_name) . "', `description` = '" . $this->db->escape($description) . "', `icon` = '" . $this->db->escape($icon) . "', `sort_order` = '" . $next . "'");
		}

		$this->cache->delete('store_locator.list');
	}

	public function ensureServicesColumn(): void {
		$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "store_location` LIKE 'services'");

		if (!$column->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "store_location` ADD `services` text NOT NULL AFTER `hours`");
			$this->cache->delete('store_locator.list');
		}
	}

	private function insert(array $data): void {
		$this->ensureServicesColumn();
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureImageColumn($this->db);
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureBookingsColumn($this->db);
		\Opencart\System\Library\Extension\StoreLocator\Locator::ensureDescriptionColumn($this->db);
		$this->db->query("INSERT INTO `" . DB_PREFIX . "store_location` SET
			`name` = '" . $this->db->escape((string)$data['name']) . "',
			`image` = '" . $this->db->escape((string)($data['image'] ?? '')) . "',
			`address` = '" . $this->db->escape((string)$data['address']) . "',
			`suburb` = '" . $this->db->escape((string)$data['suburb']) . "',
			`state` = '" . $this->db->escape((string)$data['state']) . "',
			`postcode` = '" . $this->db->escape((string)$data['postcode']) . "',
			`phone` = '" . $this->db->escape((string)$data['phone']) . "',
			`hours` = '" . $this->db->escape((string)$data['hours']) . "',
			`description` = '" . $this->db->escape((string)($data['description'] ?? '')) . "',
			`services` = '" . $this->db->escape((string)($data['services'] ?? '[]')) . "',
			`bookings` = '" . $this->db->escape((string)($data['bookings'] ?? '[]')) . "',
			`latitude` = '" . (float)$data['latitude'] . "',
			`longitude` = '" . (float)$data['longitude'] . "',
			`status` = '" . (int)$data['status'] . "',
			`sort_order` = '" . (int)$data['sort_order'] . "',
			`date_added` = NOW(),
			`date_modified` = NOW()");
	}

	private function removeServiceFromStores(int $service_id): void {
		$query = $this->db->query("SELECT `store_location_id`, `services` FROM `" . DB_PREFIX . "store_location`");

		foreach ($query->rows as $row) {
			$list = json_decode((string)$row['services'], true);

			if (!is_array($list)) {
				continue;
			}

			$next = [];

			foreach ($list as $id) {
				if ((int)$id !== $service_id) {
					$next[] = (int)$id;
				}
			}

			if (count($next) === count($list)) {
				continue;
			}

			$this->db->query("UPDATE `" . DB_PREFIX . "store_location` SET `services` = '" . $this->db->escape(json_encode(array_values($next))) . "' WHERE `store_location_id` = '" . (int)$row['store_location_id'] . "'");
		}
	}

	private function filter(array $data): string {
		$filter_name = trim((string)($data['filter_name'] ?? ''));

		if ($filter_name === '') {
			return '';
		}

		$escaped = $this->db->escape($filter_name);

		return "(`name` LIKE '%" . $escaped . "%' OR `suburb` LIKE '%" . $escaped . "%' OR `postcode` LIKE '%" . $escaped . "%' OR `address` LIKE '%" . $escaped . "%')";
	}
}
