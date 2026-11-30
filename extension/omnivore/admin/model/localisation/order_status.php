<?php
namespace Opencart\Admin\Model\Extension\Omnivore\Localisation;

class OrderStatus extends \Opencart\System\Engine\Model {
	/**
	 * Creates oc_omnivore_order_status and inserts any missing default Omnivore lifecycle codes.
	 */
	public function ensureTable(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "omnivore_order_status` (
			`omnivore_order_status_id` int(11) NOT NULL AUTO_INCREMENT,
			`language_id` int(11) NOT NULL,
			`name` varchar(64) NOT NULL,
			`code` varchar(64) NOT NULL,
			`sort_order` int(11) NOT NULL DEFAULT '0',
			PRIMARY KEY (`omnivore_order_status_id`, `language_id`),
			KEY `idx_code` (`code`),
			KEY `idx_language_sort` (`language_id`, `sort_order`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->seedMissingDefaultStatuses();
	}

	/**
	 * Inserts any missing hardcoded Omnivore history statuses for every installed language.
	 */
	private function seedMissingDefaultStatuses(): void {
		$this->load->model('localisation/language');

		$languages = $this->model_localisation_language->getLanguages();

		if ($languages === []) {
			return;
		}

		$inserted = false;

		foreach ($this->getDefaultStatusDefinitions() as $def) {
			$code = $this->normalizeCode((string)($def['code'] ?? ''));

			if ($code === '') {
				continue;
			}

			$exists = $this->db->query(
				"SELECT `omnivore_order_status_id` FROM `" . DB_PREFIX . "omnivore_order_status` WHERE `code` = '" . $this->db->escape($code) . "' LIMIT 1"
			);

			if ((int)($exists->row['omnivore_order_status_id'] ?? 0) > 0) {
				continue;
			}

			$status_id = 0;

			foreach ($languages as $language) {
				$language_code = (string)($language['code'] ?? '');
				$language_id = (int)($language['language_id'] ?? 0);

				if ($language_id < 1) {
					continue;
				}

				$name = $def['name'][$language_code] ?? $def['name']['en-gb'];
				$row = [
					'name'       => $name,
					'code'       => $code,
					'sort_order' => $def['sort_order']
				];

				if (!$status_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_order_status` SET
						`language_id` = '" . $language_id . "',
						`name` = '" . $this->db->escape($row['name']) . "',
						`code` = '" . $this->db->escape($row['code']) . "',
						`sort_order` = '" . (int)$row['sort_order'] . "'");

					$status_id = (int)$this->db->getLastId();
					$inserted = true;
				} else {
					$this->addDescription($status_id, $language_id, $row);
				}
			}
		}

		if ($inserted) {
			$this->cache->delete('omnivore_order_status');
		}
	}

	/**
	 * @return array<int, array{code: string, sort_order: int, name: array<string, string>}>
	 */
	private function getDefaultStatusDefinitions(): array {
		return [
			['code' => 'created', 'sort_order' => 10, 'name' => ['en-gb' => 'Created', 'fr-fr' => 'Créée']],
			['code' => 'invoiced', 'sort_order' => 20, 'name' => ['en-gb' => 'Invoiced', 'fr-fr' => 'Facturée']],
			['code' => 'processed', 'sort_order' => 30, 'name' => ['en-gb' => 'Processed', 'fr-fr' => 'Traitée']],
			['code' => 'pending-shipped', 'sort_order' => 40, 'name' => ['en-gb' => 'Pending Shipped', 'fr-fr' => 'En attente d\'expédition']],
			['code' => 'shipped', 'sort_order' => 50, 'name' => ['en-gb' => 'Shipped', 'fr-fr' => 'Expédiée']],
			['code' => 'hold', 'sort_order' => 60, 'name' => ['en-gb' => 'Hold', 'fr-fr' => 'En attente']],
			['code' => 'pending-payment-confirmed', 'sort_order' => 70, 'name' => ['en-gb' => 'Pending Payment Confirmation', 'fr-fr' => 'Confirmation de paiement en attente']],
			['code' => 'pending-retailer-confirmation', 'sort_order' => 80, 'name' => ['en-gb' => 'Pending Retailer Confirmation', 'fr-fr' => 'Confirmation détaillant en attente']],
			['code' => 'retailer-cancellation', 'sort_order' => 90, 'name' => ['en-gb' => 'Retailer Cancellation', 'fr-fr' => 'Annulation détaillant']],
			['code' => 'refunded-online', 'sort_order' => 100, 'name' => ['en-gb' => 'Refunded Online', 'fr-fr' => 'Remboursée en ligne']]
		];
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public function addOrderStatus(array $data): int {
		$this->ensureTable();

		$order_status_id = 0;
		$code = $this->normalizeCode((string)($data['code'] ?? ''));
		$sort_order = (int)($data['sort_order'] ?? 0);

		foreach ((array)($data['order_status'] ?? []) as $language_id => $order_status) {
			$row = [
				'name'       => (string)($order_status['name'] ?? ''),
				'code'       => $code,
				'sort_order' => $sort_order
			];

			if (!$order_status_id) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_order_status` SET
					`language_id` = '" . (int)$language_id . "',
					`name` = '" . $this->db->escape($row['name']) . "',
					`code` = '" . $this->db->escape($row['code']) . "',
					`sort_order` = '" . (int)$row['sort_order'] . "'");

				$order_status_id = (int)$this->db->getLastId();
			} else {
				$this->addDescription($order_status_id, (int)$language_id, $row);
			}
		}

		$this->cache->delete('omnivore_order_status');

		return $order_status_id;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public function editOrderStatus(int $order_status_id, array $data): void {
		$this->ensureTable();

		$code = $this->normalizeCode((string)($data['code'] ?? ''));
		$sort_order = (int)($data['sort_order'] ?? 0);

		$this->deleteOrderStatus($order_status_id);

		foreach ((array)($data['order_status'] ?? []) as $language_id => $value) {
			$this->addDescription($order_status_id, (int)$language_id, [
				'name'       => (string)($value['name'] ?? ''),
				'code'       => $code,
				'sort_order' => $sort_order
			]);
		}

		$this->cache->delete('omnivore_order_status');
	}

	public function deleteOrderStatus(int $order_status_id): void {
		$this->ensureTable();

		$this->db->query("DELETE FROM `" . DB_PREFIX . "omnivore_order_status` WHERE `omnivore_order_status_id` = '" . (int)$order_status_id . "'");

		$this->cache->delete('omnivore_order_status');
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getOrderStatus(int $order_status_id): array {
		$this->ensureTable();

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_order_status` WHERE `omnivore_order_status_id` = '" . (int)$order_status_id . "' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return $query->row;
	}

	/**
	 * @param array<string, mixed> $data
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrderStatuses(array $data = []): array {
		$this->ensureTable();

		$sql = "SELECT * FROM `" . DB_PREFIX . "omnivore_order_status` WHERE `language_id` = '" . (int)$this->config->get('config_language_id') . "'";

		$sort = (string)($data['sort'] ?? 'sort_order');
		$allowed = ['name', 'code', 'sort_order'];

		if (in_array($sort, $allowed, true)) {
			$sql .= " ORDER BY `" . $sort . "`";
		} else {
			$sql .= " ORDER BY `sort_order`";
		}

		if (isset($data['order']) && strtoupper((string)$data['order']) === 'DESC') {
			$sql .= " DESC";
		} else {
			$sql .= " ASC";
		}

		if ($sort !== 'name') {
			$sql .= ", `name` ASC";
		}

		if (isset($data['start']) || isset($data['limit'])) {
			$start = (int)($data['start'] ?? 0);
			$limit = (int)($data['limit'] ?? 20);

			if ($start < 0) {
				$start = 0;
			}

			if ($limit < 1) {
				$limit = 20;
			}

			$sql .= " LIMIT " . $start . "," . $limit;
		}

		$key = md5($sql);
		$cached = $this->cache->get('omnivore_order_status.' . $key);

		if ($cached) {
			return $cached;
		}

		$query = $this->db->query($sql);
		$rows = $query->rows;

		$this->cache->set('omnivore_order_status.' . $key, $rows);

		return $rows;
	}

	/**
	 * History dropdown values in sort order: API codes when set, otherwise local:{id}.
	 *
	 * @return array<int, string>
	 */
	public function getOrderStatusCodes(): array {
		$codes = [];

		foreach ($this->getOrderStatuses(['sort' => 'sort_order', 'order' => 'ASC']) as $row) {
			$value = $this->historyValueFromRow($row);

			if ($value !== '') {
				$codes[] = $value;
			}
		}

		return $codes;
	}

	/**
	 * History dropdown / stored-status value for a localisation row.
	 *
	 * @param array<string, mixed> $row
	 */
	public function historyValueFromRow(array $row): string {
		$id = (int)($row['omnivore_order_status_id'] ?? 0);

		if ($id === $this->processedPrintLabelStatusId()) {
			return $this->localHistoryValue($id);
		}

		$code = trim((string)($row['code'] ?? ''));

		if ($code !== '') {
			return $code;
		}

		$id = (int)($row['omnivore_order_status_id'] ?? 0);

		return $id > 0 ? $this->localHistoryValue($id) : '';
	}

	public function localHistoryValue(int $order_status_id): string {
		return $order_status_id > 0 ? 'local:' . $order_status_id : '';
	}

	public function isLocalHistoryValue(string $status_value): bool {
		return str_starts_with(trim($status_value), 'local:');
	}

	/**
	 * True when this history value has an Omnivore API code and should be pushed.
	 */
	public function shouldPushToOmnivore(string $status_value): bool {
		return $this->apiCodeFromHistoryValue($status_value) !== '';
	}

	/**
	 * API code to send to Omnivore, or empty for local-only statuses.
	 */
	public function apiCodeFromHistoryValue(string $status_value): string {
		$status_value = trim($status_value);

		if ($status_value === '' || $this->isLocalHistoryValue($status_value) || $this->isInternalOnlyCode($status_value)) {
			return '';
		}

		return $this->normalizeCode($status_value);
	}

	/**
	 * Stored on the order for staff only. Never sent to the Omnivore API.
	 */
	public function processedPrintLabelStatusId(): int {
		return 11;
	}

	public function processedPrintLabelStatusValue(): string {
		return $this->localHistoryValue($this->processedPrintLabelStatusId());
	}

	public function isInternalOnlyCode(string $code): bool {
		$code = trim($code);

		return $code === $this->processedPrintLabelStatusValue()
			|| $this->normalizeCode($code) === 'processed-print-label';
	}

	/**
	 * Display name for a lifecycle code (or local:{id}) in the current admin language.
	 */
	public function getNameByCode(string $code): string {
		$code = trim($code);

		if ($code === '') {
			return '';
		}

		$map = $this->getNameMap();

		if (isset($map[$code]) && trim($map[$code]) !== '') {
			return $map[$code];
		}

		$normalized = $this->normalizeCode($code);

		if ($normalized !== $code && isset($map[$normalized]) && trim($map[$normalized]) !== '') {
			return $map[$normalized];
		}

		return '';
	}

	/**
	 * @return array<string, string> history value => name
	 */
	public function getNameMap(): array {
		$map = [];

		foreach ($this->getOrderStatuses() as $row) {
			$name = (string)($row['name'] ?? '');
			$code = trim((string)($row['code'] ?? ''));
			$id = (int)($row['omnivore_order_status_id'] ?? 0);

			if ($code !== '') {
				$map[$code] = $name;
			}

			if ($id > 0) {
				$map[$this->localHistoryValue($id)] = $name;
			}
		}

		return $map;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public function addDescription(int $order_status_id, int $language_id, array $data): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_order_status` SET
			`omnivore_order_status_id` = '" . (int)$order_status_id . "',
			`language_id` = '" . (int)$language_id . "',
			`name` = '" . $this->db->escape((string)($data['name'] ?? '')) . "',
			`code` = '" . $this->db->escape($this->normalizeCode((string)($data['code'] ?? ''))) . "',
			`sort_order` = '" . (int)($data['sort_order'] ?? 0) . "'");
	}

	/**
	 * @return array<int, array<string, mixed>> keyed by language_id
	 */
	public function getDescriptions(int $order_status_id): array {
		$this->ensureTable();

		$order_status_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_order_status` WHERE `omnivore_order_status_id` = '" . (int)$order_status_id . "'");

		foreach ($query->rows as $result) {
			$order_status_data[(int)$result['language_id']] = $result;
		}

		return $order_status_data;
	}

	public function getTotalOrderStatuses(): int {
		$this->ensureTable();

		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "omnivore_order_status` WHERE `language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return (int)($query->row['total'] ?? 0);
	}

	/**
	 * Existing status id that already uses this API code, or 0.
	 */
	public function getOrderStatusIdByCode(string $code, int $exclude_id = 0): int {
		$this->ensureTable();

		$code = $this->normalizeCode($code);

		if ($code === '') {
			return 0;
		}

		$sql = "SELECT `omnivore_order_status_id` FROM `" . DB_PREFIX . "omnivore_order_status` WHERE `code` = '" . $this->db->escape($code) . "'";

		if ($exclude_id > 0) {
			$sql .= " AND `omnivore_order_status_id` <> '" . (int)$exclude_id . "'";
		}

		$sql .= " LIMIT 1";

		$query = $this->db->query($sql);

		return (int)($query->row['omnivore_order_status_id'] ?? 0);
	}

	/**
	 * Orders + history rows still using this lifecycle code or local:{id} key.
	 */
	public function getTotalAssignedByCode(string $code, int $order_status_id = 0): int {
		$labels = [];

		$code = $this->normalizeCode($code);

		if ($code !== '') {
			$labels[] = $code;
		}

		$local = $this->localHistoryValue($order_status_id);

		if ($local !== '') {
			$labels[] = $local;
		}

		if ($labels === []) {
			return 0;
		}

		$total = 0;
		$in = "'" . implode("','", array_map([$this->db, 'escape'], $labels)) . "'";

		if ($this->tableExists('omnivore_api_order')) {
			$q = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `status` IN (" . $in . ")");
			$total += (int)($q->row['total'] ?? 0);
		}

		if ($this->tableExists('omnivore_api_order_history')) {
			$q = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "omnivore_api_order_history` WHERE `status_label` IN (" . $in . ")");
			$total += (int)($q->row['total'] ?? 0);
		}

		return $total;
	}

	public function normalizeCode(string $code): string {
		$code = strtolower(trim($code));
		$code = preg_replace('/[\s_]+/', '-', $code) ?? $code;

		return $code;
	}

	private function tableExists(string $table): bool {
		$like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], DB_PREFIX . $table);
		$query = $this->db->query("SHOW TABLES LIKE '" . $this->db->escape($like) . "'");

		return (bool)$query->num_rows;
	}
}
