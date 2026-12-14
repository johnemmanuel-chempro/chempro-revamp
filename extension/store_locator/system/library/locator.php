<?php
namespace Opencart\System\Library\Extension\StoreLocator;

class Locator {
	public static function ensureServices(object $db): bool {
		$db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "store_service` (
			`store_service_id` int NOT NULL AUTO_INCREMENT,
			`name` varchar(128) NOT NULL,
			`sort_order` int NOT NULL DEFAULT 0,
			PRIMARY KEY (`store_service_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		self::ensureBookColumn($db);

		$count = $db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "store_service`");

		if ((int)$count->row['total'] > 0) {
			return false;
		}

		$defaults = [
			'Blood pressure monitoring',
			'Medication packing – Webster',
			'Baby clinic',
			'Medication reviews – MedsChecks',
			'Hearing checks',
			'Vaccination',
			'Health advice',
			'Weight loss programs'
		];
		$legacy = [
			'blood_pressure' => 'Blood pressure monitoring',
			'packing' => 'Medication packing – Webster',
			'vaccinations' => 'Vaccination',
			'consult' => 'Health advice'
		];
		$by_name = [];

		foreach ($defaults as $index => $name) {
			$db->query("INSERT INTO `" . DB_PREFIX . "store_service` SET `name` = '" . $db->escape($name) . "', `sort_order` = '" . ($index + 1) . "'");
			$by_name[$name] = (int)$db->getLastId();
		}

		$table = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . DB_PREFIX . "store_location'");

		if (!$table->num_rows) {
			return true;
		}

		$stores = $db->query("SELECT `store_location_id`, `services` FROM `" . DB_PREFIX . "store_location`");

		foreach ($stores->rows as $store) {
			$list = json_decode((string)$store['services'], true);

			if (!is_array($list)) {
				continue;
			}

			$ids = [];

			foreach ($list as $item) {
				if (is_int($item) || (is_string($item) && ctype_digit($item))) {
					$ids[] = (int)$item;
					continue;
				}

				$name = $legacy[(string)$item] ?? '';

				if ($name !== '' && isset($by_name[$name])) {
					$ids[] = $by_name[$name];
				}
			}

			$db->query("UPDATE `" . DB_PREFIX . "store_location` SET `services` = '" . $db->escape(json_encode(array_values(array_unique($ids)))) . "' WHERE `store_location_id` = '" . (int)$store['store_location_id'] . "'");
		}

		return true;
	}

	public static function ensureBookColumn(object $db): void {
		$column = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "store_service` LIKE 'book'");

		if (!$column->num_rows) {
			$db->query("ALTER TABLE `" . DB_PREFIX . "store_service` ADD `book` tinyint(1) NOT NULL DEFAULT 0 AFTER `sort_order`");
		}
	}

	public static function ensureImageColumn(object $db): void {
		$table = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . DB_PREFIX . "store_location'");

		if (!$table->num_rows) {
			return;
		}

		$column = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "store_location` LIKE 'image'");

		if (!$column->num_rows) {
			$db->query("ALTER TABLE `" . DB_PREFIX . "store_location` ADD `image` varchar(255) NOT NULL DEFAULT '' AFTER `name`");
		}
	}

	public static function ensureBookingsColumn(object $db): void {
		$table = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . DB_PREFIX . "store_location'");

		if (!$table->num_rows) {
			return;
		}

		$column = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "store_location` LIKE 'bookings'");

		if (!$column->num_rows) {
			$db->query("ALTER TABLE `" . DB_PREFIX . "store_location` ADD `bookings` text NOT NULL AFTER `services`");
		}
	}

	public static function services(object $db): array {
		self::ensureServices($db);
		self::ensureBookColumn($db);
		$query = $db->query("SELECT * FROM `" . DB_PREFIX . "store_service` ORDER BY `sort_order` ASC, `name` ASC");
		$rows = [];

		foreach ($query->rows as $row) {
			$rows[] = [
				'id' => (int)$row['store_service_id'],
				'name' => $row['name'],
				'book' => !empty($row['book']),
				'sort_order' => (int)$row['sort_order']
			];
		}

		return $rows;
	}

	public function geocode(string $query): array {
		$query = trim(preg_replace('/\s+/', ' ', $query) ?? '');

		if (strlen($query) < 3 || strlen($query) > 120) {
			return [];
		}

		$url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=au&q=' . rawurlencode($query);
		$ch = curl_init($url);

		if ($ch === false) {
			return [];
		}

		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT => 5,
			CURLOPT_CONNECTTIMEOUT => 3,
			CURLOPT_HTTPHEADER => [
				'Accept: application/json',
				'User-Agent: ChemproStoreLocator/1.0 (pharmacy store locator)'
			]
		]);

		$body = curl_exec($ch);
		curl_close($ch);

		if (!is_string($body) || $body === '') {
			return [];
		}

		$data = json_decode($body, true);

		if (empty($data[0]['lat']) || empty($data[0]['lon'])) {
			return [];
		}

		return [
			'lat' => (float)$data[0]['lat'],
			'lng' => (float)$data[0]['lon'],
			'label' => (string)($data[0]['display_name'] ?? $query)
		];
	}
}
