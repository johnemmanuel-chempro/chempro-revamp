<?php
namespace Opencart\Catalog\Model\Extension\StoreLocator\Store;

class Locator extends \Opencart\System\Engine\Model {
	public function getStore(int $store_location_id): array {
		$this->prepareServices();

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "store_location` WHERE `store_location_id` = '" . (int)$store_location_id . "' AND `status` = '1'");

		if (!$query->num_rows) {
			return [];
		}

		return $this->format($query->row);
	}

	public function getStores(): array {
		$this->prepareServices();
		$cached = $this->cache->get('store_locator.list');

		if (is_array($cached) && array_key_exists('stores', $cached) && !$this->staleServices($cached['stores'])) {
			return $cached['stores'];
		}

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "store_location` WHERE `status` = '1' ORDER BY `sort_order` ASC, `name` ASC");

		$stores = [];

		foreach ($query->rows as $row) {
			$stores[] = $this->format($row);
		}

		$this->cache->set('store_locator.list', ['stores' => $stores], 3600);

		return $stores;
	}

	private function format(array $row): array {
		$services = json_decode((string)($row['services'] ?? ''), true);
		$ids = [];

		foreach ((array)$services as $id) {
			$id = (int)$id;

			if ($id > 0) {
				$ids[] = (string)$id;
			}
		}

		return [
			'id' => (int)$row['store_location_id'],
			'name' => $row['name'],
			'address' => $row['address'],
			'suburb' => $row['suburb'],
			'state' => $row['state'],
			'postcode' => $row['postcode'],
			'phone' => $row['phone'],
			'hours' => $row['hours'],
			'services' => $ids,
			'lat' => (float)$row['latitude'],
			'lng' => (float)$row['longitude']
		];
	}

	private function staleServices(array $stores): bool {
		foreach ($stores as $store) {
			foreach ((array)($store['services'] ?? []) as $id) {
				if (!ctype_digit((string)$id)) {
					return true;
				}
			}
		}

		return false;
	}

	private function prepareServices(): void {
		$this->ensureServicesColumn();

		if (\Opencart\System\Library\Extension\StoreLocator\Locator::ensureServices($this->db)) {
			$this->cache->delete('store_locator.list');
		}
	}

	private function ensureServicesColumn(): void {
		$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "store_location` LIKE 'services'");

		if (!$column->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "store_location` ADD `services` text NOT NULL AFTER `hours`");
			$this->cache->delete('store_locator.list');
		}
	}
}
