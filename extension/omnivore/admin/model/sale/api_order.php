<?php
namespace Opencart\Admin\Model\Extension\Omnivore\Sale;

/**
 * Local cache of orders returned from Omnivore GET .../orders/list.
 */
class ApiOrder extends \Opencart\System\Engine\Model {
	private const AMAZON_SHIPMENT_BATCH = 15;
	private const AMAZON_SHIPMENT_SPACING_SECONDS = 3;
	private const AMAZON_SHIPMENT_MAX_ATTEMPTS = 12;
	private const AMAZON_SHIPMENT_STALE_MINUTES = 10;

	/**
	 * @return array<string, mixed>
	 */
	public function getOrderByRetailerAndId(string $retailer_code, int $omnivore_order_id): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return [];
		}

		$q = $this->db->query(
			"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `omnivore_order_id` = '" . (int)$omnivore_order_id . "' LIMIT 1"
		);

		return $q->num_rows ? $q->row : [];
	}

	/**
	 * Omnivore cache row linked to an OpenCart order (retailer_order_id).
	 *
	 * @return array<string, mixed>
	 */
	public function getOrderByRetailerAndRetailerOrderId(string $retailer_code, int $retailer_order_id): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $retailer_order_id < 1) {
			return [];
		}

		$q = $this->db->query(
			"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `retailer_order_id` = '" . (int)$retailer_order_id . "' LIMIT 1"
		);

		return $q->num_rows ? $q->row : [];
	}

	/**
	 * Omnivore order IDs already present for this retailer (used to skip re-upsert during list sync).
	 *
	 * @param array<int, int|string> $omnivore_order_ids
	 * @return array<int, true> map omnivore_order_id => true
	 */
	public function getExistingOmnivoreOrderIdsForRetailer(string $retailer_code, array $omnivore_order_ids): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_ids === []) {
			return [];
		}

		$ids = [];
		foreach ($omnivore_order_ids as $raw) {
			$id = (int)$raw;
			if ($id > 0) {
				$ids[$id] = true;
			}
		}

		if ($ids === []) {
			return [];
		}

		$existing = [];
		$r = $this->db->escape($retailer_code);

		foreach (array_chunk(array_keys($ids), 500) as $chunk) {
			$in = implode(',', array_map('intval', $chunk));
			$q = $this->db->query(
				"SELECT `omnivore_order_id` FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $r . "' AND `omnivore_order_id` IN (" . $in . ")"
			);

			foreach ($q->rows as $row) {
				$existing[(int)$row['omnivore_order_id']] = true;
			}
		}

		return $existing;
	}

	/**
	 * Multi-line text for `omnivore_api_order.payment_address` / `shipping_address` from one address fragment.
	 *
	 * @param array<string, mixed> $fragment billing_address or shipping_address shape (e.g. after admin form merge).
	 */
	public function formatOmnivoreAddressColumnFromFragment(array $fragment): string {
		return $this->formatOmnivoreAddressAsText($fragment);
	}

	/**
	 * Persists the decoded Omnivore order JSON blob (local cache only).
	 *
	 * @param string|null              $customer_name            When not null, also updates the summary `customer_name` column.
	 * @param string|null              $payment_address_column   When not null, stored as `payment_address` (e.g. built from the billing form save).
	 * @param string|null              $shipping_address_column  When not null, stored as `shipping_address` (e.g. built from the shipping form save).
	 */
	public function updateOmnivoreOrderPayload(
		string $retailer_code,
		int $omnivore_order_id,
		array $payload_array,
		?string $customer_name = null,
		?string $payment_address_column = null,
		?string $shipping_address_column = null
	): bool {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return false;
		}

		$this->ensureTable();

		$payload_json = json_encode($payload_array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($payload_json === false) {
			$payload_json = '{}';
		}

		$addr = $this->formatPaymentShippingAddressColumns($payload_array);
		if ($payment_address_column !== null) {
			$addr['payment_address'] = $payment_address_column;
		}
		if ($shipping_address_column !== null) {
			$addr['shipping_address'] = $shipping_address_column;
		}
		$pay_esc = $this->db->escape($addr['payment_address']);
		$ship_esc = $this->db->escape($addr['shipping_address']);

		$pay_fragment = $this->pickOmnivoreAddressFragment($payload_array, 'payment');
		$pay_break = $this->normalizePaymentBreakdownFields($pay_fragment);
		$ship_fragment = $this->pickOmnivoreAddressFragment($payload_array, 'shipping');
		$ship_break = $this->normalizeShippingBreakdownFields($ship_fragment);

		$sql = "UPDATE `" . DB_PREFIX . "omnivore_api_order` SET
			`payload` = '" . $this->db->escape($payload_json) . "',
			`payment_address` = '" . $pay_esc . "',
			`shipping_address` = '" . $ship_esc . "'";
		foreach ($pay_break as $col => $val) {
			$sql .= ", `" . $col . "` = '" . $this->db->escape($val) . "'";
		}
		foreach ($ship_break as $col => $val) {
			$sql .= ", `" . $col . "` = '" . $this->db->escape($val) . "'";
		}
		if ($customer_name !== null) {
			$sql .= ", `customer_name` = '" . $this->db->escape($customer_name) . "'";
		}
		$sql .= " WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `omnivore_order_id` = '" . (int)$omnivore_order_id . "'";

		$this->db->query($sql);

		return true;
	}

	public function ensureTable(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "omnivore_api_order` (
			`omnivore_order_id` int(11) UNSIGNED NOT NULL,
			`retailer_code` varchar(64) NOT NULL DEFAULT '',
			`marketplace_code` varchar(64) NOT NULL DEFAULT '',
			`order_number` varchar(128) NOT NULL DEFAULT '',
			`alt_order_number` varchar(128) NOT NULL DEFAULT '',
			`retailer_order_id` int(11) UNSIGNED NOT NULL DEFAULT '0',
			`status` varchar(64) NOT NULL DEFAULT '',
			`customer_name` varchar(512) NOT NULL DEFAULT '',
			`total` decimal(15,4) NOT NULL DEFAULT '0.0000',
			`currency_code` varchar(8) NOT NULL DEFAULT '',
			`created_api` varchar(64) NOT NULL DEFAULT '',
			`created_unix` int(11) UNSIGNED NOT NULL DEFAULT '0',
			`payload` longtext NOT NULL,
			`date_synced` int(11) UNSIGNED NOT NULL DEFAULT '0',
			PRIMARY KEY (`omnivore_order_id`, `retailer_code`),
			KEY `idx_status` (`status`),
			KEY `idx_marketplace` (`marketplace_code`),
			KEY `idx_created_unix` (`created_unix`),
			KEY `idx_order_number` (`order_number`(64))
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->ensureNumPrintsColumn();
		$this->ensureOmnivoreOrderAddressColumns();
		$this->ensureOmnivorePaymentBreakdownColumns();
		$this->ensureOmnivoreShippingBreakdownColumns();
		$this->ensureChildTables();
		$this->ensureOmnivoreOrderHistoryUserIdColumn();
		$this->ensureInventoryDeductionTable();
		$this->ensureAmazonShipmentQueue();
	}

	/**
	 * Adds local print counter column used by Omnivore print flows.
	 */
	private function ensureNumPrintsColumn(): void {
		$q = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "omnivore_api_order` LIKE 'num_prints'");

		if (!$q->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "omnivore_api_order` ADD `num_prints` int(11) NOT NULL DEFAULT '0' AFTER `status`");
		}
	}

	/**
	 * Admin user who last added a row to local Omnivore order history (extension/omnivore/sale/order.info).
	 */
	private function ensureOmnivoreOrderHistoryUserIdColumn(): void {
		$table = '`' . DB_PREFIX . 'omnivore_api_order_history`';
		$q = $this->db->query('SHOW COLUMNS FROM ' . $table . " LIKE 'user_id'");

		if (!$q->num_rows) {
			$this->db->query('ALTER TABLE ' . $table . " ADD `user_id` int(11) NOT NULL DEFAULT '0' AFTER `notify`");
		}
	}

	/**
	 * Adds denormalised payment/shipping address text columns for reporting and quick admin reads.
	 */
	private function ensureOmnivoreOrderAddressColumns(): void {
		$table = '`' . DB_PREFIX . 'omnivore_api_order`';

		$q = $this->db->query('SHOW COLUMNS FROM ' . $table . " LIKE 'payment_address'");
		if (!$q->num_rows) {
			$this->db->query('ALTER TABLE ' . $table . " ADD `payment_address` text NOT NULL AFTER `customer_name`");
		}

		$q2 = $this->db->query('SHOW COLUMNS FROM ' . $table . " LIKE 'shipping_address'");
		if (!$q2->num_rows) {
			$this->db->query('ALTER TABLE ' . $table . " ADD `shipping_address` text NOT NULL AFTER `payment_address`");
		}
	}

	/**
	 * Structured payment / billing fields after `payment_address` (before `shipping_address`).
	 */
	private function ensureOmnivorePaymentBreakdownColumns(): void {
		$table = '`' . DB_PREFIX . 'omnivore_api_order`';

		$q = $this->db->query('SHOW COLUMNS FROM ' . $table . " LIKE 'payment_first_name'");
		if ($q->num_rows) {
			return;
		}

		$this->db->query(
			'ALTER TABLE ' . $table . '
			ADD `payment_first_name` varchar(128) NOT NULL DEFAULT \'\' AFTER `payment_address`,
			ADD `payment_last_name` varchar(128) NOT NULL DEFAULT \'\' AFTER `payment_first_name`,
			ADD `payment_line_1` varchar(255) NOT NULL DEFAULT \'\' AFTER `payment_last_name`,
			ADD `payment_line_2` varchar(255) NOT NULL DEFAULT \'\' AFTER `payment_line_1`,
			ADD `payment_city` varchar(128) NOT NULL DEFAULT \'\' AFTER `payment_line_2`,
			ADD `payment_state` varchar(128) NOT NULL DEFAULT \'\' AFTER `payment_city`,
			ADD `payment_postcode` varchar(32) NOT NULL DEFAULT \'\' AFTER `payment_state`,
			ADD `payment_country_code` varchar(8) NOT NULL DEFAULT \'\' AFTER `payment_postcode`,
			ADD `payment_country_name` varchar(128) NOT NULL DEFAULT \'\' AFTER `payment_country_code`,
			ADD `payment_phone` varchar(64) NOT NULL DEFAULT \'\' AFTER `payment_country_name`'
		);
	}

	/**
	 * @param array<string, mixed> $fragment billing / payment_address-shaped array (may be empty).
	 *
	 * @return array<string, string> DB column => value for payment_* breakdown fields.
	 */
	private function normalizePaymentBreakdownFields(array $fragment): array {
		if ($fragment === []) {
			return [
				'payment_first_name'   => '',
				'payment_last_name'    => '',
				'payment_line_1'       => '',
				'payment_line_2'       => '',
				'payment_city'         => '',
				'payment_state'        => '',
				'payment_postcode'     => '',
				'payment_country_code' => '',
				'payment_country_name' => '',
				'payment_phone'        => '',
			];
		}

		return [
			'payment_first_name'   => substr(trim((string)($fragment['first_name'] ?? '')), 0, 128),
			'payment_last_name'    => substr(trim((string)($fragment['last_name'] ?? '')), 0, 128),
			'payment_line_1'       => substr(trim((string)($fragment['line1'] ?? $fragment['address_1'] ?? '')), 0, 255),
			'payment_line_2'       => substr(trim((string)($fragment['line2'] ?? $fragment['address_2'] ?? '')), 0, 255),
			'payment_city'         => substr(trim((string)($fragment['city'] ?? '')), 0, 128),
			'payment_state'        => substr(trim((string)($fragment['state'] ?? $fragment['region'] ?? '')), 0, 128),
			'payment_postcode'     => substr(trim((string)($fragment['postcode'] ?? $fragment['postal_code'] ?? $fragment['zip'] ?? '')), 0, 32),
			'payment_country_code' => strtoupper(substr(trim((string)($fragment['country_code'] ?? '')), 0, 8)),
			'payment_country_name' => substr(trim((string)($fragment['country_name'] ?? '')), 0, 128),
			'payment_phone'        => substr(trim((string)($fragment['phone'] ?? $fragment['telephone'] ?? '')), 0, 64),
		];
	}

	/**
	 * Structured shipping fields (searchable / reporting) after `shipping_address`.
	 */
	private function ensureOmnivoreShippingBreakdownColumns(): void {
		$table = '`' . DB_PREFIX . 'omnivore_api_order`';

		$q = $this->db->query('SHOW COLUMNS FROM ' . $table . " LIKE 'shipping_first_name'");
		if ($q->num_rows) {
			return;
		}

		$this->db->query(
			'ALTER TABLE ' . $table . '
			ADD `shipping_first_name` varchar(128) NOT NULL DEFAULT \'\' AFTER `shipping_address`,
			ADD `shipping_last_name` varchar(128) NOT NULL DEFAULT \'\' AFTER `shipping_first_name`,
			ADD `shipping_line_1` varchar(255) NOT NULL DEFAULT \'\' AFTER `shipping_last_name`,
			ADD `shipping_line_2` varchar(255) NOT NULL DEFAULT \'\' AFTER `shipping_line_1`,
			ADD `shipping_city` varchar(128) NOT NULL DEFAULT \'\' AFTER `shipping_line_2`,
			ADD `shipping_state` varchar(128) NOT NULL DEFAULT \'\' AFTER `shipping_city`,
			ADD `shipping_postcode` varchar(32) NOT NULL DEFAULT \'\' AFTER `shipping_state`,
			ADD `shipping_country_code` varchar(8) NOT NULL DEFAULT \'\' AFTER `shipping_postcode`,
			ADD `shipping_country_name` varchar(128) NOT NULL DEFAULT \'\' AFTER `shipping_country_code`,
			ADD `shipping_phone` varchar(64) NOT NULL DEFAULT \'\' AFTER `shipping_country_name`'
		);
	}

	/**
	 * @param array<string, mixed> $fragment shipping_address-shaped array (may be empty).
	 *
	 * @return array<string, string> DB column => value for shipping_* breakdown fields.
	 */
	private function normalizeShippingBreakdownFields(array $fragment): array {
		if ($fragment === []) {
			return [
				'shipping_first_name'   => '',
				'shipping_last_name'    => '',
				'shipping_line_1'       => '',
				'shipping_line_2'       => '',
				'shipping_city'         => '',
				'shipping_state'        => '',
				'shipping_postcode'     => '',
				'shipping_country_code' => '',
				'shipping_country_name' => '',
				'shipping_phone'        => '',
			];
		}

		return [
			'shipping_first_name'   => substr(trim((string)($fragment['first_name'] ?? '')), 0, 128),
			'shipping_last_name'    => substr(trim((string)($fragment['last_name'] ?? '')), 0, 128),
			'shipping_line_1'       => substr(trim((string)($fragment['line1'] ?? $fragment['address_1'] ?? '')), 0, 255),
			'shipping_line_2'       => substr(trim((string)($fragment['line2'] ?? $fragment['address_2'] ?? '')), 0, 255),
			'shipping_city'         => substr(trim((string)($fragment['city'] ?? '')), 0, 128),
			'shipping_state'        => substr(trim((string)($fragment['state'] ?? $fragment['region'] ?? '')), 0, 128),
			'shipping_postcode'     => substr(trim((string)($fragment['postcode'] ?? $fragment['postal_code'] ?? $fragment['zip'] ?? '')), 0, 32),
			'shipping_country_code' => strtoupper(substr(trim((string)($fragment['country_code'] ?? '')), 0, 8)),
			'shipping_country_name' => substr(trim((string)($fragment['country_name'] ?? '')), 0, 128),
			'shipping_phone'        => substr(trim((string)($fragment['phone'] ?? $fragment['telephone'] ?? '')), 0, 64),
		];
	}

	/**
	 * @param array<string, mixed> $payload_or_order Decoded payload or raw Omnivore order array.
	 *
	 * @return array{payment_address: string, shipping_address: string}
	 */
	private function formatPaymentShippingAddressColumns(array $payload_or_order): array {
		$billing = $this->pickOmnivoreAddressFragment($payload_or_order, 'payment');
		$shipping = $this->pickOmnivoreAddressFragment($payload_or_order, 'shipping');

		return [
			'payment_address'  => $this->formatOmnivoreAddressAsText($billing),
			'shipping_address' => $this->formatOmnivoreAddressAsText($shipping),
		];
	}

	/**
	 * @param array<string, mixed> $src
	 */
	private function pickOmnivoreAddressFragment(array $src, string $kind): array {
		$keys = $kind === 'payment'
			? ['billing_address', 'payment_address']
			: ['shipping_address', 'delivery_address'];

		foreach ($keys as $key) {
			$v = $src[$key] ?? null;
			if (is_array($v)) {
				return $v;
			}
		}

		$customer = $src['customer'] ?? null;
		if (!is_array($customer)) {
			return [];
		}

		foreach ($keys as $key) {
			$v = $customer[$key] ?? null;
			if (is_array($v)) {
				return $v;
			}
		}

		return [];
	}

	/**
	 * @param array<string, mixed> $a
	 */
	private function formatOmnivoreAddressAsText(array $a): string {
		if ($a === []) {
			return '';
		}

		$lines = [];
		$fn = trim((string)($a['first_name'] ?? ''));
		$ln = trim((string)($a['last_name'] ?? ''));
		$name = trim($fn . ' ' . $ln);
		if ($name !== '') {
			$lines[] = $name;
		}

		$l1 = trim((string)($a['line1'] ?? $a['address_1'] ?? ''));
		if ($l1 !== '') {
			$lines[] = $l1;
		}

		$l2 = trim((string)($a['line2'] ?? $a['address_2'] ?? ''));
		if ($l2 !== '') {
			$lines[] = $l2;
		}

		$city = trim((string)($a['city'] ?? ''));
		$state = trim((string)($a['state'] ?? $a['region'] ?? ''));
		$postcode = trim((string)($a['postcode'] ?? $a['postal_code'] ?? $a['zip'] ?? ''));
		$city_line = $city;
		if ($state !== '') {
			$city_line .= ($city_line !== '' ? ', ' : '') . $state;
		}
		if ($postcode !== '') {
			$city_line .= ($city_line !== '' ? ' ' : '') . $postcode;
		}
		if ($city_line !== '') {
			$lines[] = $city_line;
		}

		$country = trim((string)($a['country_name'] ?? ''));
		$cc = trim((string)($a['country_code'] ?? ''));
		if ($country !== '' && $cc !== '' && strcasecmp($country, $cc) !== 0) {
			$lines[] = $country . ' (' . $cc . ')';
		} elseif ($country !== '') {
			$lines[] = $country;
		} elseif ($cc !== '') {
			$lines[] = $cc;
		}

		$phone = trim((string)($a['phone'] ?? $a['telephone'] ?? ''));
		if ($phone !== '') {
			$lines[] = $phone;
		}

		return implode("\n", $lines);
	}

	private function ensureChildTables(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "omnivore_api_order_product` (
			`omnivore_api_order_product_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			`omnivore_order_id` int(11) UNSIGNED NOT NULL,
			`retailer_code` varchar(64) NOT NULL DEFAULT '',
			`omnivore_line_item_id` int(11) UNSIGNED NOT NULL DEFAULT '0',
			`product_id` int(11) NOT NULL DEFAULT '0',
			`master_id` int(11) NOT NULL DEFAULT '0',
			`name` varchar(255) NOT NULL DEFAULT '',
			`model` varchar(64) NOT NULL DEFAULT '',
			`quantity` int(11) NOT NULL DEFAULT '1',
			`price` decimal(15,4) NOT NULL DEFAULT '0.0000',
			`total` decimal(15,4) NOT NULL DEFAULT '0.0000',
			`tax` decimal(15,4) NOT NULL DEFAULT '0.0000',
			`reward` int(8) NOT NULL DEFAULT '0',
			PRIMARY KEY (`omnivore_api_order_product_id`),
			KEY `idx_omnivore_order` (`omnivore_order_id`, `retailer_code`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "omnivore_api_order_total` (
			`omnivore_api_order_total_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			`omnivore_order_id` int(11) UNSIGNED NOT NULL,
			`retailer_code` varchar(64) NOT NULL DEFAULT '',
			`extension` varchar(255) NOT NULL DEFAULT '',
			`code` varchar(32) NOT NULL DEFAULT '',
			`title` varchar(255) NOT NULL DEFAULT '',
			`value` decimal(15,4) NOT NULL DEFAULT '0.0000',
			`sort_order` int(3) NOT NULL DEFAULT '0',
			PRIMARY KEY (`omnivore_api_order_total_id`),
			KEY `idx_omnivore_order` (`omnivore_order_id`, `retailer_code`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "omnivore_api_order_history` (
			`omnivore_api_order_history_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			`omnivore_order_id` int(11) UNSIGNED NOT NULL,
			`retailer_code` varchar(64) NOT NULL DEFAULT '',
			`order_status_id` int(11) NOT NULL DEFAULT '0',
			`status_label` varchar(128) NOT NULL DEFAULT '',
			`notify` tinyint(1) NOT NULL DEFAULT '0',
			`user_id` int(11) NOT NULL DEFAULT '0',
			`comment` text NOT NULL,
			`date_added` datetime NOT NULL,
			PRIMARY KEY (`omnivore_api_order_history_id`),
			KEY `idx_omnivore_order` (`omnivore_order_id`, `retailer_code`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "omnivore_api_order_option` (
			`omnivore_api_order_option_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			`omnivore_order_id` int(11) UNSIGNED NOT NULL,
			`retailer_code` varchar(64) NOT NULL DEFAULT '',
			`omnivore_api_order_product_id` int(11) UNSIGNED NOT NULL DEFAULT '0',
			`product_option_id` int(11) NOT NULL DEFAULT '0',
			`product_option_value_id` int(11) NOT NULL DEFAULT '0',
			`name` varchar(255) NOT NULL DEFAULT '',
			`value` text NOT NULL,
			`type` varchar(32) NOT NULL DEFAULT '',
			PRIMARY KEY (`omnivore_api_order_option_id`),
			KEY `idx_product` (`omnivore_api_order_product_id`),
			KEY `idx_omnivore_order` (`omnivore_order_id`, `retailer_code`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
	}

	/**
	 * Persists which Omnivore orders have already reduced local product stock,
	 * so a later sync or webhook cannot subtract the same order twice.
	 */
	private function ensureInventoryDeductionTable(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "omnivore_api_order_inventory` (
			`omnivore_order_id` int(11) UNSIGNED NOT NULL,
			`retailer_code` varchar(64) NOT NULL DEFAULT '',
			`date_added` datetime NOT NULL,
			PRIMARY KEY (`omnivore_order_id`, `retailer_code`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
	}

	/**
	 * Mark every currently cached Omnivore order as already stock-processed.
	 * Must run before new orders are inserted, so only later additions reduce inventory.
	 */
	public function backfillInventoryDeductionFromExistingOrders(): void {
		$this->ensureInventoryDeductionTable();

		$this->db->query(
			"INSERT IGNORE INTO `" . DB_PREFIX . "omnivore_api_order_inventory` (`omnivore_order_id`, `retailer_code`, `date_added`)
			 SELECT `omnivore_order_id`, `retailer_code`, NOW() FROM `" . DB_PREFIX . "omnivore_api_order`"
		);
	}

	/**
	 * Reduce OpenCart product quantity (and omnivore_quantity when present) for a newly cached Omnivore order.
	 * Existing / previously processed orders are skipped via `omnivore_api_order_inventory`.
	 *
	 * @param array<string, mixed> $order
	 * @return array{skipped: bool, updated: int, unmatched: array<int, string>}
	 */
	public function subtractLocalInventoryForNewOrder(string $retailer_code, array $order): array {
		$empty = ['skipped' => true, 'updated' => 0, 'unmatched' => []];

		$retailer_code = trim($retailer_code);
		$oid = (int)($order['id'] ?? 0);
		if ($retailer_code === '' || $oid < 1) {
			return $empty;
		}

		$this->ensureInventoryDeductionTable();

		$r = $this->db->escape($retailer_code);
		$this->db->query(
			"INSERT IGNORE INTO `" . DB_PREFIX . "omnivore_api_order_inventory` SET
				`omnivore_order_id` = '" . $oid . "',
				`retailer_code` = '" . $r . "',
				`date_added` = NOW()"
		);

		if ($this->db->countAffected() < 1) {
			return $empty;
		}

		$status = strtolower(str_replace('_', '-', trim((string)($order['status'] ?? ''))));
		$skip_statuses = ['cancelled', 'canceled', 'refunded', 'refunded-online', 'rejected', 'returned', 'void'];
		if (in_array($status, $skip_statuses, true)) {
			return ['skipped' => false, 'updated' => 0, 'unmatched' => []];
		}

		$line_items = $order['line_items'] ?? null;
		if (!is_array($line_items) || $line_items === []) {
			return ['skipped' => false, 'updated' => 0, 'unmatched' => []];
		}

		$updated = 0;
		$unmatched = [];
		$history_lines = [];
		$has_omnivore_qty = $this->productHasColumn('omnivore_quantity');
		$has_omnivore_synced = $this->productHasColumn('omnivore_synced') && $this->productHasColumn('omnivore_product_id');

		foreach ($line_items as $item) {
			if (!is_array($item)) {
				continue;
			}

			$qty = (int)($item['quantity'] ?? 1);
			if ($qty < 1) {
				$qty = 1;
			}

			$product_id = $this->resolveLocalProductIdFromOmnivoreLineItem($item);
			$sku_label = $this->firstOmnivoreLineItemSku($item);

			if ($product_id < 1) {
				if ($sku_label !== '') {
					$unmatched[] = $sku_label;
				}

				continue;
			}

			$ids = [$product_id];
			$pq = $this->db->query(
				"SELECT `master_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . (int)$product_id . "' LIMIT 1"
			);
			$master_id = (int)($pq->row['master_id'] ?? 0);
			if ($master_id > 0) {
				$ids[] = $master_id;
			}

			foreach ($ids as $pid) {
				$sets = [
					"`quantity` = (`quantity` - " . $qty . ")",
					"`date_modified` = NOW()"
				];

				if ($has_omnivore_qty) {
					$sets[] = "`omnivore_quantity` = GREATEST(0, `omnivore_quantity` - " . $qty . ")";
				}

				if ($has_omnivore_synced) {
					$sets[] = "`omnivore_synced` = IF(`omnivore_product_id` > 0, '0', `omnivore_synced`)";
				}

				$this->db->query(
					"UPDATE `" . DB_PREFIX . "product` SET " . implode(', ', $sets) . " WHERE `product_id` = '" . (int)$pid . "'"
				);
			}

			$opts = $item['options'] ?? $item['product_options'] ?? null;
			if (is_array($opts)) {
				foreach ($opts as $opt) {
					if (!is_array($opt)) {
						continue;
					}

					$povid = (int)($opt['product_option_value_id'] ?? 0);
					if ($povid > 0) {
						$this->db->query(
							"UPDATE `" . DB_PREFIX . "product_option_value` SET `quantity` = (`quantity` - " . $qty . ") WHERE `product_option_value_id` = '" . $povid . "' AND `subtract` = '1'"
						);
					}
				}
			}

			$updated++;
			$history_lines[] = ($sku_label !== '' ? $sku_label : ('#' . $product_id)) . ' −' . $qty;
		}

		if ($history_lines !== []) {
			$comment = 'Local inventory reduced for newly synced Omnivore order:' . "\n- " . implode("\n- ", $history_lines);
			$this->addOrderHistory($retailer_code, $oid, 0, '', 0, $comment, 0);
		}

		return ['skipped' => false, 'updated' => $updated, 'unmatched' => array_values(array_unique($unmatched))];
	}

	/**
	 * @param array<string, mixed> $item
	 */
	private function resolveLocalProductIdFromOmnivoreLineItem(array $item): int {
		$omnivore_pid = (int)($item['omnivore_product_id'] ?? $item['retailer_product_id'] ?? 0);
		if ($omnivore_pid < 1 && isset($item['product_id']) && is_numeric($item['product_id'])) {
			$omnivore_pid = (int)$item['product_id'];
		}

		if ($omnivore_pid > 0 && $this->productHasColumn('omnivore_product_id')) {
			$q = $this->db->query(
				"SELECT `product_id` FROM `" . DB_PREFIX . "product` WHERE `omnivore_product_id` = '" . $omnivore_pid . "' LIMIT 1"
			);
			if ($q->num_rows) {
				return (int)$q->row['product_id'];
			}
		}

		foreach ($this->omnivoreLineItemSkuCandidates($item) as $sku) {
			$pid = $this->resolveLocalProductIdFromOmnivoreSku($sku);
			if ($pid > 0) {
				return $pid;
			}
		}

		return 0;
	}

	/**
	 * @param array<string, mixed> $item
	 * @return array<int, string>
	 */
	private function omnivoreLineItemSkuCandidates(array $item): array {
		$out = [];
		foreach (['product_sku', 'variant_sku', 'sku', 'marketplace_sku', 'retailer_sku', 'model'] as $key) {
			$v = trim((string)($item[$key] ?? ''));
			if ($v !== '' && !in_array($v, $out, true)) {
				$out[] = $v;
			}
		}

		return $out;
	}

	/**
	 * @param array<string, mixed> $item
	 */
	private function firstOmnivoreLineItemSku(array $item): string {
		$candidates = $this->omnivoreLineItemSkuCandidates($item);

		return $candidates[0] ?? '';
	}

	private function resolveLocalProductIdFromOmnivoreSku(string $sku): int {
		$sku = trim($sku);
		if ($sku === '') {
			return 0;
		}

		$esc = $this->db->escape($sku);

		$q = $this->db->query(
			"SELECT `product_id` FROM `" . DB_PREFIX . "product` WHERE `model` = '" . $esc . "' LIMIT 1"
		);
		if ($q->num_rows) {
			return (int)$q->row['product_id'];
		}

		$q = $this->db->query(
			"SELECT `product_id` FROM `" . DB_PREFIX . "product` WHERE `sku` = '" . $esc . "' LIMIT 1"
		);
		if ($q->num_rows) {
			return (int)$q->row['product_id'];
		}

		$q = $this->db->query(
			"SELECT `product_id` FROM `" . DB_PREFIX . "product` WHERE `ean` = '" . $esc . "' OR `upc` = '" . $esc . "' OR `mpn` = '" . $esc . "' LIMIT 1"
		);
		if ($q->num_rows) {
			return (int)$q->row['product_id'];
		}

		foreach (['sku', 'ean'] as $code) {
			$q = $this->db->query(
				"SELECT `product_id` FROM `" . DB_PREFIX . "product_code` WHERE `code` = '" . $this->db->escape($code) . "' AND `value` = '" . $esc . "' LIMIT 1"
			);
			if ($q->num_rows) {
				return (int)$q->row['product_id'];
			}
		}

		return 0;
	}

	private function productHasColumn(string $column): bool {
		static $cache = [];

		$column = preg_replace('/[^a-z0-9_]/', '', strtolower($column)) ?? '';
		if ($column === '') {
			return false;
		}

		if (array_key_exists($column, $cache)) {
			return $cache[$column];
		}

		$q = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product` LIKE '" . $this->db->escape($column) . "'");
		$cache[$column] = $q->num_rows > 0;

		return $cache[$column];
	}

	private function deleteChildRowsForOrder(string $retailer_code, int $omnivore_order_id): void {
		$r = $this->db->escape(trim($retailer_code));
		$oid = (int)$omnivore_order_id;
		if ($r === '' || $oid < 1) {
			return;
		}

		$this->db->query("DELETE FROM `" . DB_PREFIX . "omnivore_api_order_option` WHERE `omnivore_order_id` = '" . $oid . "' AND `retailer_code` = '" . $r . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "omnivore_api_order_product` WHERE `omnivore_order_id` = '" . $oid . "' AND `retailer_code` = '" . $r . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "omnivore_api_order_total` WHERE `omnivore_order_id` = '" . $oid . "' AND `retailer_code` = '" . $r . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "omnivore_api_order_history` WHERE `omnivore_order_id` = '" . $oid . "' AND `retailer_code` = '" . $r . "'");
	}

	/**
	 * Removes one cached Omnivore order and its normalized child rows (local cache only).
	 */
	public function deleteOrder(string $retailer_code, int $omnivore_order_id): bool {
		$r = trim($retailer_code);
		$oid = (int)$omnivore_order_id;

		if ($r === '' || $oid < 1) {
			return false;
		}

		if ($this->getOrderByRetailerAndId($r, $oid) === []) {
			return false;
		}

		$this->ensureChildTables();
		$this->deleteChildRowsForOrder($r, $oid);
		$this->db->query(
			"DELETE FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `omnivore_order_id` = '" . $oid . "' AND `retailer_code` = '" . $this->db->escape($r) . "'"
		);

		return true;
	}

	/**
	 * @param array<int, int|string> $omnivore_order_ids
	 */
	public function deleteOrdersByIds(string $retailer_code, array $omnivore_order_ids): int {
		$deleted = 0;

		foreach ($omnivore_order_ids as $id) {
			if (!is_numeric($id)) {
				continue;
			}

			$oid = (int)$id;

			if ($oid < 1) {
				continue;
			}

			if ($this->deleteOrder($retailer_code, $oid)) {
				$deleted++;
			}
		}

		return $deleted;
	}

	/**
	 * Normalizes Omnivore order JSON into child tables (products, options, totals, history).
	 *
	 * @param array<string, mixed> $order
	 */
	private function syncChildRowsFromOrderArray(string $retailer_code, int $omnivore_order_id, array $order): void {
		$this->ensureChildTables();
		$this->deleteChildRowsForOrder($retailer_code, $omnivore_order_id);

		$retailer_esc = $this->db->escape(trim($retailer_code));
		$oid = (int)$omnivore_order_id;

		$line_items = $order['line_items'] ?? null;
		if (is_array($line_items)) {
			foreach ($line_items as $item) {
				if (!is_array($item)) {
					continue;
				}

				$line_id = (int)($item['id'] ?? 0);
				$name = (string)($item['title'] ?? $item['name'] ?? '');
				$model = (string)($item['marketplace_sku'] ?? $item['sku'] ?? $item['product_sku'] ?? '');
				$qty = (int)($item['quantity'] ?? 1);
				if ($qty < 1) {
					$qty = 1;
				}

				$local_product_id = $this->resolveLocalProductIdFromOmnivoreLineItem($item);

				$price = 0.0;
				$tax = 0.0;
				$up = $item['unit_price'] ?? null;
				if (is_array($up)) {
					$price = (float)($up['with_tax'] ?? $up['amount'] ?? 0);
					$tax = (float)($up['tax'] ?? 0);
				}

				$tpItem = $item['total_price'] ?? null;
				$line_total = is_array($tpItem) ? (float)($tpItem['with_tax'] ?? 0) : ($price * $qty);

				$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_product` SET
					`omnivore_order_id` = '" . $oid . "',
					`retailer_code` = '" . $retailer_esc . "',
					`omnivore_line_item_id` = '" . (int)$line_id . "',
					`product_id` = '" . (int)$local_product_id . "',
					`master_id` = '0',
					`name` = '" . $this->db->escape($name) . "',
					`model` = '" . $this->db->escape($model) . "',
					`quantity` = '" . $qty . "',
					`price` = '" . (float)$price . "',
					`total` = '" . (float)$line_total . "',
					`tax` = '" . (float)$tax . "',
					`reward` = '0'");

				$opid = (int)$this->db->getLastId();

				$opts = $item['options'] ?? $item['product_options'] ?? null;
				if (is_array($opts)) {
					foreach ($opts as $opt) {
						if (!is_array($opt)) {
							continue;
						}

						$on = (string)($opt['name'] ?? $opt['title'] ?? '');
						$ov = (string)($opt['value'] ?? $opt['display_value'] ?? '');
						$ot = (string)($opt['type'] ?? 'text');
						$poid = (int)($opt['product_option_id'] ?? 0);
						$povid = (int)($opt['product_option_value_id'] ?? 0);

						if ($on === '' && $ov === '') {
							continue;
						}

						$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_option` SET
							`omnivore_order_id` = '" . $oid . "',
							`retailer_code` = '" . $retailer_esc . "',
							`omnivore_api_order_product_id` = '" . $opid . "',
							`product_option_id` = '" . $poid . "',
							`product_option_value_id` = '" . $povid . "',
							`name` = '" . $this->db->escape($on) . "',
							`value` = '" . $this->db->escape($ov) . "',
							`type` = '" . $this->db->escape($ot) . "'");
					}
				}
			}
		}

		$sort = 0;

		$shipping_block = $order['shipping'] ?? null;
		$shipping_with_tax = null;
		if (is_array($shipping_block)) {
			$ship_price = $shipping_block['price'] ?? null;
			if (is_array($ship_price) && array_key_exists('with_tax', $ship_price)) {
				$shipping_with_tax = (float)$ship_price['with_tax'];
			} elseif (array_key_exists('with_tax', $shipping_block)) {
				$shipping_with_tax = (float)$shipping_block['with_tax'];
			}
		}

		if ($shipping_with_tax !== null) {
			$sort++;
			$ship_title = 'Shipping';
			$carrier = isset($shipping_block['carrier']) && is_string($shipping_block['carrier']) ? trim($shipping_block['carrier']) : '';
			$method = isset($shipping_block['method']) && is_string($shipping_block['method']) ? trim($shipping_block['method']) : '';
			if ($carrier !== '' && $method !== '') {
				$ship_title = $carrier . ' — ' . $method;
			} elseif ($carrier !== '') {
				$ship_title = $carrier;
			} elseif ($method !== '') {
				$ship_title = $method;
			}

			$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_total` SET
				`omnivore_order_id` = '" . $oid . "',
				`retailer_code` = '" . $retailer_esc . "',
				`extension` = '',
				`code` = 'shipping',
				`title` = '" . $this->db->escape($ship_title) . "',
				`value` = '" . (float)$shipping_with_tax . "',
				`sort_order` = '" . $sort . "'");
		}

		$tp = $order['total_price'] ?? null;
		if (is_array($tp)) {
			$sort++;
			$wt = (float)($tp['with_tax'] ?? 0);
			$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_total` SET
				`omnivore_order_id` = '" . $oid . "',
				`retailer_code` = '" . $retailer_esc . "',
				`extension` = '',
				`code` = 'total',
				`title` = 'Total',
				`value` = '" . $wt . "',
				`sort_order` = '" . $sort . "'");
		}

		$af = $order['additional_fee'] ?? null;
		if (is_array($af) && isset($af['amount'])) {
			$amt = (float)$af['amount'];
			if ($amt != 0.0) {
				$sort++;
				$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_total` SET
					`omnivore_order_id` = '" . $oid . "',
					`retailer_code` = '" . $retailer_esc . "',
					`extension` = '',
					`code` = 'fee',
					`title` = 'Additional fee',
					`value` = '" . $amt . "',
					`sort_order` = '" . $sort . "'");
			}
		}

		$at = $order['additional_tax'] ?? null;
		if (is_array($at) && isset($at['amount'])) {
			$amt = (float)$at['amount'];
			if ($amt != 0.0) {
				$sort++;
				$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_total` SET
					`omnivore_order_id` = '" . $oid . "',
					`retailer_code` = '" . $retailer_esc . "',
					`extension` = '',
					`code` = 'tax',
					`title` = 'Additional tax',
					`value` = '" . $amt . "',
					`sort_order` = '" . $sort . "'");
			}
		}

		// Local-only key used by seedSampleRows(); stripped from JSON payload in upsertFromApiOrder().
		$events = $order['sample_history_events'] ?? null;
		if (is_array($events)) {
			foreach ($events as $ev) {
				if (!is_array($ev)) {
					continue;
				}

				$osid = (int)($ev['order_status_id'] ?? 0);
				$sl = (string)($ev['status_label'] ?? '');
				$notify = !empty($ev['notify']) ? 1 : 0;
				$comment = (string)($ev['comment'] ?? '');
				$da = (string)($ev['date_added'] ?? '');
				if ($da === '') {
					$da = date('Y-m-d H:i:s');
				}

				$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_history` SET
					`omnivore_order_id` = '" . $oid . "',
					`retailer_code` = '" . $retailer_esc . "',
					`order_status_id` = '" . $osid . "',
					`status_label` = '" . $this->db->escape($sl) . "',
					`notify` = '" . $notify . "',
					`user_id` = '0',
					`comment` = '" . $this->db->escape($comment) . "',
					`date_added` = '" . $this->db->escape($da) . "'");
			}
		}

		$status = (string)($order['status'] ?? '');
		$now = date('Y-m-d H:i:s');
		$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_history` SET
			`omnivore_order_id` = '" . $oid . "',
			`retailer_code` = '" . $retailer_esc . "',
			`order_status_id` = '0',
			`status_label` = '" . $this->db->escape($status) . "',
			`notify` = '0',
			`user_id` = '0',
			`comment` = '" . $this->db->escape('Synced from Omnivore API.') . "',
			`date_added` = '" . $this->db->escape($now) . "'");
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrderProducts(string $retailer_code, int $omnivore_order_id): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return [];
		}

		$q = $this->db->query(
			"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order_product` WHERE `omnivore_order_id` = '" . (int)$omnivore_order_id . "' AND `retailer_code` = '" . $this->db->escape($retailer_code) . "' ORDER BY `omnivore_api_order_product_id` ASC"
		);

		return $q->rows;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrderOptionsForProduct(int $omnivore_api_order_product_id): array {
		if ($omnivore_api_order_product_id < 1) {
			return [];
		}

		$q = $this->db->query(
			"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order_option` WHERE `omnivore_api_order_product_id` = '" . (int)$omnivore_api_order_product_id . "' ORDER BY `omnivore_api_order_option_id` ASC"
		);

		return $q->rows;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrderTotals(string $retailer_code, int $omnivore_order_id): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return [];
		}

		$q = $this->db->query(
			"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order_total` WHERE `omnivore_order_id` = '" . (int)$omnivore_order_id . "' AND `retailer_code` = '" . $this->db->escape($retailer_code) . "' ORDER BY `sort_order` ASC, `omnivore_api_order_total_id` ASC"
		);

		return $q->rows;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrderHistory(string $retailer_code, int $omnivore_order_id): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return [];
		}

		$q = $this->db->query(
			"SELECT h.*, u.`username` AS `admin_username`
			 FROM `" . DB_PREFIX . "omnivore_api_order_history` h
			 LEFT JOIN `" . DB_PREFIX . "user` u ON (h.`user_id` = u.`user_id`)
			 WHERE h.`omnivore_order_id` = '" . (int)$omnivore_order_id . "' AND h.`retailer_code` = '" . $this->db->escape($retailer_code) . "'
			 ORDER BY h.`omnivore_api_order_history_id` DESC"
		);

		return $q->rows;
	}

	/**
	 * Whether local Omnivore order history already records a successful Shippit push
	 * (same wording as appended after mark-processed / Shippit integration).
	 */
	public function orderHistoryHasShippitPush(string $retailer_code, int $omnivore_order_id): bool {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return false;
		}

		$this->ensureTable();

		$r = $this->db->escape($retailer_code);
		$oid = (int)$omnivore_order_id;
		$m1 = $this->db->escape('Order has been pushed to Shippit.');
		$m2 = $this->db->escape('La commande a été envoyée à Shippit.');

		$q = $this->db->query(
			"SELECT 1 FROM `" . DB_PREFIX . "omnivore_api_order_history`
			 WHERE `omnivore_order_id` = '" . $oid . "'
			 AND `retailer_code` = '" . $r . "'
			 AND (`comment` LIKE '%" . $m1 . "%' OR `comment` LIKE '%" . $m2 . "%')
			 LIMIT 1"
		);

		return $q->num_rows > 0;
	}

	/**
	 * Exclusive lock for one Omnivore order's Shippit push.
	 * Held on this DB connection until release, so a second request cannot start another consignment.
	 */
	public function acquireShippitPushLock(string $retailer_code, int $omnivore_order_id): bool {
		$name = $this->shippitPushLockName($retailer_code, $omnivore_order_id);
		if ($name === '') {
			return false;
		}

		$q = $this->db->query("SELECT GET_LOCK('" . $this->db->escape($name) . "', 0) AS `ok`");

		return isset($q->row['ok']) && (string)$q->row['ok'] === '1';
	}

	public function releaseShippitPushLock(string $retailer_code, int $omnivore_order_id): void {
		$name = $this->shippitPushLockName($retailer_code, $omnivore_order_id);
		if ($name === '') {
			return;
		}

		$this->db->query("SELECT RELEASE_LOCK('" . $this->db->escape($name) . "')");
	}

	private function shippitPushLockName(string $retailer_code, int $omnivore_order_id): string {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return '';
		}

		return 'ov_shippit_' . md5($retailer_code . ':' . $omnivore_order_id);
	}

	/**
	 * Latest Shippit tracking number from local Omnivore order history (after push).
	 */
	public function getShippitTrackingNumberFromHistory(string $retailer_code, int $omnivore_order_id): string {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return '';
		}

		$this->ensureTable();

		$r = $this->db->escape($retailer_code);
		$oid = (int)$omnivore_order_id;
		$m1 = $this->db->escape('Order has been pushed to Shippit.');
		$m2 = $this->db->escape('La commande a été envoyée à Shippit.');

		$q = $this->db->query(
			"SELECT `comment` FROM `" . DB_PREFIX . "omnivore_api_order_history`
			 WHERE `omnivore_order_id` = '" . $oid . "'
			 AND `retailer_code` = '" . $r . "'
			 AND (`comment` LIKE '%" . $m1 . "%' OR `comment` LIKE '%" . $m2 . "%')
			 ORDER BY `omnivore_api_order_history_id` DESC"
		);

		foreach ($q->rows as $row) {
			$tracking = \Opencart\System\Library\ShippitLabel::extractTrackingNumberFromComment((string)($row['comment'] ?? ''));
			if ($tracking !== '') {
				return $tracking;
			}
		}

		return '';
	}

	public function orderHistoryHasShippitLabel(string $retailer_code, int $omnivore_order_id): bool {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return false;
		}

		$this->ensureTable();

		$r = $this->db->escape($retailer_code);
		$oid = (int)$omnivore_order_id;
		$marker = $this->db->escape(\Opencart\System\Library\ShippitLabel::HISTORY_MARKER);

		$q = $this->db->query(
			"SELECT 1 FROM `" . DB_PREFIX . "omnivore_api_order_history`
			 WHERE `omnivore_order_id` = '" . $oid . "'
			 AND `retailer_code` = '" . $r . "'
			 AND `comment` LIKE '%" . $marker . "%'
			 LIMIT 1"
		);

		return $q->num_rows > 0;
	}

	/**
	 * Latest printable Shippit label URL from local Omnivore order history.
	 */
	public function getShippitLabelUrlFromHistory(string $retailer_code, int $omnivore_order_id): string {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return '';
		}

		$this->ensureTable();

		$r = $this->db->escape($retailer_code);
		$oid = (int)$omnivore_order_id;
		$marker = $this->db->escape(\Opencart\System\Library\ShippitLabel::HISTORY_MARKER);

		$q = $this->db->query(
			"SELECT `comment` FROM `" . DB_PREFIX . "omnivore_api_order_history`
			 WHERE `omnivore_order_id` = '" . $oid . "'
			 AND `retailer_code` = '" . $r . "'
			 AND `comment` LIKE '%" . $marker . "%'
			 ORDER BY `omnivore_api_order_history_id` DESC
			 LIMIT 1"
		);

		if (!$q->num_rows) {
			return '';
		}

		return \Opencart\System\Library\ShippitLabel::extractLabelUrlFromComment((string)($q->row['comment'] ?? ''));
	}

	/**
	 * Appends a manual admin note to the local Omnivore order history cache.
	 */
	public function addOrderHistory(
		string $retailer_code,
		int $omnivore_order_id,
		int $order_status_id,
		string $status_label,
		int $notify,
		string $comment,
		int $user_id = 0
	): bool {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_id < 1) {
			return false;
		}

		$this->ensureTable();

		$r = $this->db->escape($retailer_code);
		$oid = (int)$omnivore_order_id;
		$now = date('Y-m-d H:i:s');

		$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order_history` SET
			`omnivore_order_id` = '" . $oid . "',
			`retailer_code` = '" . $r . "',
			`order_status_id` = '" . (int)$order_status_id . "',
			`status_label` = '" . $this->db->escape($status_label) . "',
			`notify` = '" . ($notify ? 1 : 0) . "',
			`user_id` = '" . (int)$user_id . "',
			`comment` = '" . $this->db->escape($comment) . "',
			`date_added` = '" . $this->db->escape($now) . "'");

		if (trim($status_label) !== '') {
			$this->db->query(
				"UPDATE `" . DB_PREFIX . "omnivore_api_order` SET `status` = '" . $this->db->escape($status_label) . "' WHERE `retailer_code` = '" . $r . "' AND `omnivore_order_id` = '" . $oid . "'"
			);
		}

		return true;
	}

	/**
	 * POST marketplace order/update: GET order/view when possible for shipping fallbacks,
	 * then sends a minimal JSON body per Omnivore (order_number, marketplace_code, status; shipped + shipping).
	 *
	 * @param array<string, mixed> $payload_decoded Decoded `omnivore_api_order.payload` (fallback if view fails)
	 * @param array<string, mixed> $refund_options  refunded-online: reason, reference, mode, total_refund_amount, line_items
	 * @return array{ok: bool, message: string}
	 */
	public function pushOrderStatusToOmnivoreApi(
		string $retailer_code,
		string $marketplace_code,
		array $payload_decoded,
		string $new_status,
		string $ship_carrier = '',
		string $ship_tracking = '',
		array $refund_options = []
	): array {
		$retailer_code = trim($retailer_code);
		$marketplace_code = trim($marketplace_code);
		$new_status = trim($new_status);
		$ship_carrier = trim($ship_carrier);
		$ship_tracking = trim($ship_tracking);

		if ($retailer_code === '' || $marketplace_code === '' || $new_status === '') {
			return ['ok' => false, 'message' => 'Retailer, marketplace, and status are required'];
		}

		$omnivore = $this->createOmnivoreV2Client();
		if ($omnivore === null) {
			return ['ok' => false, 'message' => 'Omnivore API client is not configured'];
		}

		$order_number = trim((string)($payload_decoded['order_number'] ?? ''));
		if ($order_number === '') {
			return ['ok' => false, 'message' => 'Order payload is missing order_number (required for Omnivore order/view)'];
		}

		$from_live_view = false;
		$body = null;
		$view = $omnivore->viewMarketplaceOrder($retailer_code, $marketplace_code, $order_number);
		if ($view !== false) {
			$body = $this->extractOrderArrayFromOmnivoreEnvelope($view);
			if ($body !== null && $body !== []) {
				$from_live_view = true;
			}
		}

		if ($body === null || $body === []) {
			$body = $this->prepareOmnivoreOrderUpdateBodyFromCache($payload_decoded);
			$from_live_view = false;
		}

		if ($body === [] || trim((string)($body['order_number'] ?? '')) === '') {
			$err = $omnivore->getError();
			$hint = $view === false ? (string)($err['message'] ?? '') : '';

			return ['ok' => false, 'message' => 'Could not build a valid order for Omnivore update (need marketplace order_number). Re-sync the order.' . ($hint !== '' ? ' (' . $hint . ')' : '')];
		}

		unset($body['sample_history_events']);
		if (trim((string)($body['marketplace_code'] ?? '')) === '') {
			$body['marketplace_code'] = $marketplace_code;
		}

		$current_status = strtolower(str_replace('_', '-', trim((string)($body['status'] ?? ''))));

		if ($new_status === 'shipped' && $this->isOmnivoreRemoteStatusShipped($current_status)) {
			return ['ok' => true, 'message' => '', 'already_shipped' => true];
		}

		if ($new_status === 'shipped' && $from_live_view && $this->isOmnivoreRemoteStatusClosed($current_status)) {
			return [
				'ok'        => false,
				'skipped'   => true,
				'message'   => 'Omnivore order is ' . $current_status . ', so the shipment was not sent.',
				'http_code' => 0,
			];
		}

		// Omnivore forbids created → pending-shipped. Retailer acknowledgement is
		// pending-retailer-confirmation → pending-shipped (created → PRC is also allowed from the retailer API).
		if ($new_status === 'pending-shipped') {
			$already_acked = [
				'pending-shipped',
				'processed',
				'shipped',
				'ready-for-pick-up',
				'picked-up',
				'shippit-label-ready',
			];
			if (in_array($current_status, $already_acked, true)) {
				return ['ok' => true, 'message' => ''];
			}

			$needs_park = [
				'',
				'created',
				'pending-payment-confirmed',
			];
			if (in_array($current_status, $needs_park, true)) {
				$park = $this->postMarketplaceOrderStatusUpdate(
					$omnivore,
					$retailer_code,
					$marketplace_code,
					$body,
					'pending-retailer-confirmation',
					'',
					''
				);
				if (empty($park['ok'])) {
					$park_msg = trim((string)($park['message'] ?? ''));

					return [
						'ok'      => false,
						'message' => 'Omnivore has not released this order for acknowledgement yet (still '
							. ($current_status !== '' ? $current_status : 'created')
							. '). Wait a few minutes and mark as processed again.'
							. ($park_msg !== '' ? ' (' . $park_msg . ')' : ''),
					];
				}

				$body['status'] = 'pending-retailer-confirmation';
			}
		}

		if ($new_status === 'refunded-online') {
			$current_status = strtolower(str_replace('_', '-', trim((string)($body['status'] ?? ''))));
			$refundable = ['pending-shipped', 'processed', 'shipped', 'picked-up'];

			if ($current_status === 'refunded-online') {
				return ['ok' => true, 'message' => ''];
			}

			if (!in_array($current_status, $refundable, true)) {
				return [
					'ok'      => false,
					'message' => 'Omnivore only allows refunds from pending-shipped, shipped, or picked-up (current: '
						. ($current_status !== '' ? $current_status : 'unknown')
						. ').',
				];
			}

			if (trim((string)($refund_options['reference'] ?? '')) === '') {
				return ['ok' => false, 'message' => 'Refund reference is required'];
			}
		}

		return $this->postMarketplaceOrderStatusUpdate(
			$omnivore,
			$retailer_code,
			$marketplace_code,
			$body,
			$new_status,
			$ship_carrier,
			$ship_tracking,
			$refund_options
		);
	}

	/**
	 * Live marketplace status from Omnivore order/view (lowercase, dashes).
	 *
	 * @param array<string, mixed> $payload_decoded
	 */
	public function fetchLiveMarketplaceOrderStatus(string $retailer_code, string $marketplace_code, array $payload_decoded): string {
		$retailer_code = trim($retailer_code);
		$marketplace_code = trim($marketplace_code);
		$order_number = trim((string)($payload_decoded['order_number'] ?? ''));

		if ($retailer_code === '' || $marketplace_code === '' || $order_number === '') {
			return '';
		}

		$omnivore = $this->createOmnivoreV2Client();

		if ($omnivore === null) {
			return '';
		}

		$view = $omnivore->viewMarketplaceOrder($retailer_code, $marketplace_code, $order_number);

		if ($view === false) {
			return '';
		}

		$body = $this->extractOrderArrayFromOmnivoreEnvelope($view);

		if ($body === null || $body === []) {
			return '';
		}

		return strtolower(str_replace('_', '-', trim((string)($body['status'] ?? ''))));
	}

	public function isOmnivoreRemoteStatusShipped(string $status): bool {
		$status = strtolower(str_replace('_', '-', trim($status)));

		return in_array($status, ['shipped', 'picked-up'], true);
	}

	public function isOmnivoreRemoteStatusClosed(string $status): bool {
		$status = strtolower(str_replace('_', '-', trim($status)));

		return in_array($status, ['refunded-online', 'retailer-cancellation', 'cancelled', 'canceled', 'cancellation-requested'], true);
	}

	public function isAmazonMarketplace(string $marketplace_code): bool {
		$code = strtolower(trim($marketplace_code));

		return $code === 'amazon' || str_starts_with($code, 'amazon');
	}

	/**
	 * Save one Amazon shipment for the cron worker. A second request for the same order updates tracking and does not add another send.
	 *
	 * @param array<string, mixed> $email_payload Customer tracking email, sent only after Amazon accepts the shipment
	 * @return array{ok: bool, message?: string, queued?: bool, updated?: bool, already_sent?: bool}
	 */
	public function enqueueAmazonShipment(
		string $retailer_code,
		string $marketplace_code,
		int $omnivore_order_id,
		string $order_number,
		string $carrier,
		string $tracking_code,
		string $source,
		array $email_payload = []
	): array {
		$retailer_code = trim($retailer_code);
		$marketplace_code = trim($marketplace_code);
		$order_number = trim($order_number);
		$carrier = trim($carrier);
		$tracking_code = trim($tracking_code);
		$source = trim($source);

		if (!$this->isAmazonMarketplace($marketplace_code)) {
			return ['ok' => false, 'message' => 'Shipment queue is only used for Amazon'];
		}

		if ($retailer_code === '' || $omnivore_order_id < 1 || $order_number === '') {
			return ['ok' => false, 'message' => 'Retailer, order id, and order number are required'];
		}

		if ($tracking_code === '') {
			return ['ok' => false, 'message' => 'Tracking code is required before an Amazon shipment can be queued'];
		}

		if ($carrier === '') {
			$carrier = 'Shippit';
		}

		$this->ensureAmazonShipmentQueue();

		$email_json = $this->encodeAmazonShipmentEmailPayload($email_payload);
		$r = $this->db->escape($retailer_code);
		$oid = (int)$omnivore_order_id;

		$this->db->query("INSERT IGNORE INTO `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
			`retailer_code` = '" . $r . "',
			`marketplace_code` = '" . $this->db->escape($marketplace_code) . "',
			`omnivore_order_id` = '" . $oid . "',
			`order_number` = '" . $this->db->escape($order_number) . "',
			`carrier` = '" . $this->db->escape($carrier) . "',
			`tracking_code` = '" . $this->db->escape($tracking_code) . "',
			`source` = '" . $this->db->escape($source) . "',
			`status` = 'pending',
			`attempts` = '0',
			`next_attempt_at` = NOW(),
			`last_error` = '',
			`email_payload` = '" . $this->db->escape($email_json) . "',
			`date_added` = NOW(),
			`date_modified` = NOW()");

		if ($this->db->countAffected() > 0) {
			return ['ok' => true, 'queued' => true];
		}

		$existing = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_amazon_shipment_queue`
			WHERE `retailer_code` = '" . $r . "' AND `omnivore_order_id` = '" . $oid . "'
			LIMIT 1");

		if (!$existing->num_rows) {
			return ['ok' => false, 'message' => 'Could not save the Amazon shipment queue row'];
		}

		$row = $existing->row;
		$status = (string)($row['status'] ?? '');

		if ($status === 'sent') {
			return ['ok' => true, 'already_sent' => true];
		}

		$email_sql = $email_json !== ''
			? "`email_payload` = '" . $this->db->escape($email_json) . "',"
			: '';
		$retry_sql = $status === 'failed'
			? "`status` = 'pending', `attempts` = '0', `next_attempt_at` = NOW(), `last_error` = '',"
			: '';

		$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
			`marketplace_code` = '" . $this->db->escape($marketplace_code) . "',
			`order_number` = '" . $this->db->escape($order_number) . "',
			`carrier` = '" . $this->db->escape($carrier) . "',
			`tracking_code` = '" . $this->db->escape($tracking_code) . "',
			`source` = '" . $this->db->escape($source) . "',
			" . $email_sql . "
			" . $retry_sql . "
			`date_modified` = NOW()
			WHERE `retailer_code` = '" . $r . "' AND `omnivore_order_id` = '" . $oid . "'");

		return ['ok' => true, 'queued' => true, 'updated' => true, 'requeued' => $status === 'failed'];
	}

	/**
	 * Send due Amazon shipments one at a time. Stops the batch when Amazon returns a quota error.
	 *
	 * @param callable|null $send_email function(array $order_row, array $email_payload): bool
	 * @return array{ok: bool, locked: bool, sent: int, failed: int, retried: int, throttled: bool}
	 */
	public function processAmazonShipmentQueue(?callable $send_email = null): array {
		@set_time_limit(120);

		$result = ['ok' => true, 'locked' => false, 'sent' => 0, 'failed' => 0, 'retried' => 0, 'throttled' => false];

		$this->ensureAmazonShipmentQueue();

		$lock = $this->db->query("SELECT GET_LOCK('ov_amazon_ship_drain', 0) AS `ok`");
		if (!isset($lock->row['ok']) || (string)$lock->row['ok'] !== '1') {
			$result['locked'] = true;

			return $result;
		}

		try {
			$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
				`status` = 'pending',
				`date_modified` = NOW()
				WHERE `status` = 'processing'
				AND `date_modified` < DATE_SUB(NOW(), INTERVAL " . (int)self::AMAZON_SHIPMENT_STALE_MINUTES . " MINUTE)");

			$due = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_amazon_shipment_queue`
				WHERE `status` = 'pending'
				AND `attempts` < '" . (int)self::AMAZON_SHIPMENT_MAX_ATTEMPTS . "'
				AND `next_attempt_at` <= NOW()
				ORDER BY `next_attempt_at` ASC, `amazon_shipment_queue_id` ASC
				LIMIT " . (int)self::AMAZON_SHIPMENT_BATCH);

			$attempted = 0;

			foreach ($due->rows as $job) {
				if ($attempted > 0) {
					sleep(self::AMAZON_SHIPMENT_SPACING_SECONDS);
				}

				$id = (int)($job['amazon_shipment_queue_id'] ?? 0);
				if ($id < 1) {
					continue;
				}

				$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
					`status` = 'processing',
					`attempts` = `attempts` + 1,
					`date_modified` = NOW()
					WHERE `amazon_shipment_queue_id` = '" . $id . "'
					AND `status` = 'pending'");

				if (!$this->db->countAffected()) {
					continue;
				}

				$attempted++;
				$claimed = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_amazon_shipment_queue`
					WHERE `amazon_shipment_queue_id` = '" . $id . "' LIMIT 1");
				$job = $claimed->num_rows ? $claimed->row : $job;

				$outcome = $this->sendQueuedAmazonShipment($job, $send_email);

				if ($outcome === 'sent') {
					$result['sent']++;
					continue;
				}

				if ($outcome === 'throttled') {
					$result['throttled'] = true;
					break;
				}

				if ($outcome === 'retry') {
					$result['retried']++;
					continue;
				}

				$result['failed']++;
			}
		} finally {
			$this->db->query("SELECT RELEASE_LOCK('ov_amazon_ship_drain')");
		}

		return $result;
	}

	/**
	 * @return array{rows: list<array<string, mixed>>, total: int}
	 */
	public function getAmazonShipmentQueue(int $start = 0, int $limit = 20, string $status = ''): array {
		$this->ensureAmazonShipmentQueue();

		$where = $this->amazonShipmentQueueStatusWhere($status);
		$start = max(0, $start);
		$limit = max(1, $limit);

		$total = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "omnivore_amazon_shipment_queue` " . $where);
		$rows = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_amazon_shipment_queue` " . $where . "
			ORDER BY `amazon_shipment_queue_id` DESC
			LIMIT " . (int)$start . "," . (int)$limit);

		return [
			'rows'  => $rows->rows,
			'total' => (int)($total->row['total'] ?? 0),
		];
	}

	/**
	 * Send one queued Amazon shipment immediately.
	 *
	 * @param callable|null $send_email function(array $order_row, array $email_payload): bool
	 * @return array{ok: bool, message: string}
	 */
	public function sendAmazonShipmentNow(int $queue_id, ?callable $send_email = null): array {
		$this->ensureAmazonShipmentQueue();

		if ($queue_id < 1) {
			return ['ok' => false, 'message' => 'Missing queue id'];
		}

		$lock = $this->db->query("SELECT GET_LOCK('ov_amazon_ship_drain', 3) AS `ok`");
		if (!isset($lock->row['ok']) || (string)$lock->row['ok'] !== '1') {
			return ['ok' => false, 'message' => 'The queue is already sending. Wait for that run to finish.'];
		}

		try {
			$row = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_amazon_shipment_queue`
				WHERE `amazon_shipment_queue_id` = '" . (int)$queue_id . "' LIMIT 1");

			if (!$row->num_rows) {
				return ['ok' => false, 'message' => 'Queue row was not found'];
			}

			$job = $row->row;
			$status = (string)($job['status'] ?? '');

			if ($status === 'sent') {
				return ['ok' => true, 'message' => 'This shipment was already sent.'];
			}

			if ($status === 'processing') {
				$modified = strtotime((string)($job['date_modified'] ?? ''));
				if ($modified !== false && $modified > time() - 120) {
					return ['ok' => false, 'message' => 'This shipment is already being sent.'];
				}
			}

			$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
				`status` = 'pending',
				`next_attempt_at` = NOW(),
				`date_modified` = NOW()
				WHERE `amazon_shipment_queue_id` = '" . (int)$queue_id . "'
				AND `status` != 'sent'");

			$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
				`status` = 'processing',
				`attempts` = `attempts` + 1,
				`date_modified` = NOW()
				WHERE `amazon_shipment_queue_id` = '" . (int)$queue_id . "'
				AND `status` = 'pending'");

			if (!$this->db->countAffected()) {
				return ['ok' => false, 'message' => 'This shipment could not be claimed.'];
			}

			$claimed = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_amazon_shipment_queue`
				WHERE `amazon_shipment_queue_id` = '" . (int)$queue_id . "' LIMIT 1");
			$job = $claimed->num_rows ? $claimed->row : $job;
			$outcome = $this->sendQueuedAmazonShipment($job, $send_email, true);
			$order_number = (string)($job['order_number'] ?? '');

			if ($outcome === 'sent') {
				return ['ok' => true, 'message' => 'Shipment sent for order ' . $order_number . '.'];
			}

			if ($outcome === 'throttled') {
				return ['ok' => false, 'message' => 'Amazon quota was exceeded. Order ' . $order_number . ' stays queued and will be retried later.'];
			}

			if ($outcome === 'retry') {
				return ['ok' => false, 'message' => 'Omnivore did not accept order ' . $order_number . ' yet. It stays queued for another try.'];
			}

			$failed = $this->db->query("SELECT `last_error` FROM `" . DB_PREFIX . "omnivore_amazon_shipment_queue`
				WHERE `amazon_shipment_queue_id` = '" . (int)$queue_id . "' LIMIT 1");
			$error = trim((string)($failed->row['last_error'] ?? ''));

			return ['ok' => false, 'message' => $error !== '' ? $error : 'Shipment was not sent.'];
		} finally {
			$this->db->query("SELECT RELEASE_LOCK('ov_amazon_ship_drain')");
		}
	}

	private function amazonShipmentQueueStatusWhere(string $status): string {
		$allowed = ['pending', 'processing', 'sent', 'failed'];
		$status = strtolower(trim($status));

		if (!in_array($status, $allowed, true)) {
			return '';
		}

		return "WHERE `status` = '" . $this->db->escape($status) . "'";
	}

	/**
	 * @param array<string, mixed> $job
	 * @param callable|null        $send_email
	 */
	private function sendQueuedAmazonShipment(array $job, ?callable $send_email, bool $manual = false): string {
		$id = (int)($job['amazon_shipment_queue_id'] ?? 0);
		$retailer = trim((string)($job['retailer_code'] ?? ''));
		$marketplace = trim((string)($job['marketplace_code'] ?? ''));
		$oid = (int)($job['omnivore_order_id'] ?? 0);
		$carrier = trim((string)($job['carrier'] ?? ''));
		$tracking = trim((string)($job['tracking_code'] ?? ''));
		$attempts = (int)($job['attempts'] ?? 1);
		$order = $oid > 0 && $retailer !== '' ? $this->getOrderByRetailerAndId($retailer, $oid) : [];

		$payload = [];
		if (!empty($order['payload']) && is_string($order['payload'])) {
			$decoded = json_decode($order['payload'], true);
			$payload = is_array($decoded) ? $decoded : [];
		}

		if ($payload === [] || $tracking === '') {
			$message = $tracking === '' ? 'Tracking code is missing.' : 'Order payload is missing. Re-sync the order.';
			$this->failAmazonShipment($job, $order, $message);

			return 'failed';
		}

		$push = $this->pushOrderStatusToOmnivoreApi($retailer, $marketplace, $payload, 'shipped', $carrier, $tracking);

		if (!empty($push['ok'])) {
			$this->completeAmazonShipment($job, $order, !empty($push['already_shipped']), $send_email);

			return 'sent';
		}

		$message = trim((string)($push['message'] ?? 'Unknown error'));

		$attempt_limit_reached = !$manual && $attempts >= self::AMAZON_SHIPMENT_MAX_ATTEMPTS;

		if (!empty($push['skipped']) || !$this->isRetryableAmazonShipmentError($push) || $attempt_limit_reached) {
			$this->failAmazonShipment($job, $order, $message);

			if ($this->isAmazonQuotaError($push)) {
				$this->holdAmazonShipmentLane($this->amazonShipmentBackoffSeconds($attempts));
				$this->writeAmazonShipmentCronLog('Omnivore Amazon shipment throttled omnivore_order_id=' . $oid . ' ' . $message);

				return 'throttled';
			}

			return 'failed';
		}

		$delay = $this->amazonShipmentBackoffSeconds($attempts);
		$until = date('Y-m-d H:i:s', time() + $delay);
		$quota = $this->isAmazonQuotaError($push);

		$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
			`status` = 'pending',
			`next_attempt_at` = '" . $this->db->escape($until) . "',
			`last_error` = '" . $this->db->escape($this->truncateAmazonShipmentError($message)) . "',
			`date_modified` = NOW()
			WHERE `amazon_shipment_queue_id` = '" . $id . "'");

		if ($quota) {
			$this->holdAmazonShipmentLane($delay);
			$this->writeAmazonShipmentCronLog('Omnivore Amazon shipment throttled omnivore_order_id=' . $oid . ' retry_at=' . $until . ' ' . $message);

			return 'throttled';
		}

		$this->writeAmazonShipmentCronLog('Omnivore Amazon shipment retry omnivore_order_id=' . $oid . ' retry_at=' . $until . ' ' . $message);

		return 'retry';
	}

	/**
	 * @param array<string, mixed> $job
	 * @param array<string, mixed> $order
	 * @param callable|null        $send_email
	 */
	private function completeAmazonShipment(array $job, array $order, bool $already_shipped, ?callable $send_email): void {
		$id = (int)($job['amazon_shipment_queue_id'] ?? 0);
		$retailer = trim((string)($job['retailer_code'] ?? ''));
		$oid = (int)($job['omnivore_order_id'] ?? 0);
		$carrier = trim((string)($job['carrier'] ?? ''));
		$tracking = trim((string)($job['tracking_code'] ?? ''));

		$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
			`status` = 'sent',
			`last_error` = '',
			`date_sent` = NOW(),
			`date_modified` = NOW()
			WHERE `amazon_shipment_queue_id` = '" . $id . "'");

		$email_note = '';
		$email_payload = $this->decodeAmazonShipmentEmailPayload((string)($job['email_payload'] ?? ''));
		$email = trim((string)($email_payload['email'] ?? ''));

		if ($email !== '' && $send_email !== null && $order !== []) {
			try {
				$emailed = $send_email($order, $email_payload);
				$email_note = $emailed ? 'Tracking email sent to ' . $email . '.' : 'Tracking email failed.';
			} catch (\Throwable $e) {
				$email_note = 'Tracking email failed.';
				$this->writeAmazonShipmentCronLog('Omnivore Amazon shipment email failed omnivore_order_id=' . $oid . ' ' . $e->getMessage());
			}
		}

		if ($order === [] || $oid < 1) {
			return;
		}

		$comment = $already_shipped
			? 'Amazon already had this order as shipped. Local status updated.'
			: 'Amazon shipment accepted by Omnivore.';

		if ($carrier !== '' && $tracking !== '') {
			$comment .= "\n" . $carrier . ': ' . $tracking;
		}

		if ($email_note !== '') {
			$comment .= "\n" . $email_note;
		}

		$this->addOrderHistory($retailer, $oid, 0, 'shipped', 0, $comment, 0);
		$this->writeAmazonShipmentCronLog('Omnivore Amazon shipment sent omnivore_order_id=' . $oid . ' carrier=' . $carrier . ' tracking_code=' . $tracking);
	}

	/**
	 * @param array<string, mixed> $job
	 * @param array<string, mixed> $order
	 */
	private function failAmazonShipment(array $job, array $order, string $message): void {
		$id = (int)($job['amazon_shipment_queue_id'] ?? 0);
		$retailer = trim((string)($job['retailer_code'] ?? ''));
		$oid = (int)($job['omnivore_order_id'] ?? 0);
		$message = $this->truncateAmazonShipmentError($message);

		$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
			`status` = 'failed',
			`last_error` = '" . $this->db->escape($message) . "',
			`date_modified` = NOW()
			WHERE `amazon_shipment_queue_id` = '" . $id . "'");

		if ($order !== [] && $oid > 0 && $retailer !== '') {
			$this->addOrderHistory($retailer, $oid, 0, 'shipment-failed', 0, 'Amazon shipment was not sent. ' . $message, 0);
		}

		$this->writeAmazonShipmentCronLog('Omnivore Amazon shipment failed omnivore_order_id=' . $oid . ' ' . $message);
	}

	/**
	 * @param array<string, mixed> $push
	 */
	private function isAmazonQuotaError(array $push): bool {
		$http = (int)($push['http_code'] ?? 0);
		$msg = strtolower((string)($push['message'] ?? ''));

		return $http === 429
			|| str_contains($msg, 'quota')
			|| str_contains($msg, 'too many requests')
			|| preg_match('/\b429\b/', $msg) === 1;
	}

	/**
	 * @param array<string, mixed> $push
	 */
	private function isRetryableAmazonShipmentError(array $push): bool {
		if ($this->isAmazonQuotaError($push)) {
			return true;
		}

		$http = (int)($push['http_code'] ?? 0);
		$msg = strtolower((string)($push['message'] ?? ''));

		if (str_contains($msg, 'curl error')) {
			return true;
		}

		return in_array($http, [500, 502, 503, 504], true);
	}

	private function holdAmazonShipmentLane(int $seconds): void {
		$until = date('Y-m-d H:i:s', time() + max(1, $seconds));

		$this->db->query("UPDATE `" . DB_PREFIX . "omnivore_amazon_shipment_queue` SET
			`next_attempt_at` = '" . $this->db->escape($until) . "',
			`date_modified` = NOW()
			WHERE `status` = 'pending'
			AND `next_attempt_at` < '" . $this->db->escape($until) . "'");
	}

	private function amazonShipmentBackoffSeconds(int $attempts): int {
		$attempts = max(1, $attempts);

		return min(900, 60 * (2 ** min(4, $attempts - 1)));
	}

	private function writeAmazonShipmentCronLog(string $message): void {
		$log = new \Opencart\System\Library\Log('cron.log');
		$log->write($message);
	}

	private function truncateAmazonShipmentError(string $message): string {
		$message = trim($message);

		if (strlen($message) > 500) {
			return substr($message, 0, 500);
		}

		return $message;
	}

	/**
	 * @param array<string, mixed> $email_payload
	 */
	private function encodeAmazonShipmentEmailPayload(array $email_payload): string {
		$email = trim((string)($email_payload['email'] ?? ''));

		if ($email === '') {
			return '';
		}

		$json = json_encode([
			'email'            => $email,
			'firstname'        => trim((string)($email_payload['firstname'] ?? '')),
			'lastname'         => trim((string)($email_payload['lastname'] ?? '')),
			'courier_job_id'   => trim((string)($email_payload['courier_job_id'] ?? '')),
			'tracking_number'  => trim((string)($email_payload['tracking_number'] ?? '')),
		], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

		return $json !== false ? $json : '';
	}

	/**
	 * @return array<string, mixed>
	 */
	private function decodeAmazonShipmentEmailPayload(string $json): array {
		$json = trim($json);

		if ($json === '') {
			return [];
		}

		$decoded = json_decode($json, true);

		return is_array($decoded) ? $decoded : [];
	}

	private function ensureAmazonShipmentQueue(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "omnivore_amazon_shipment_queue` (
			`amazon_shipment_queue_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			`retailer_code` varchar(64) NOT NULL DEFAULT '',
			`marketplace_code` varchar(64) NOT NULL DEFAULT '',
			`omnivore_order_id` int(11) UNSIGNED NOT NULL DEFAULT '0',
			`order_number` varchar(128) NOT NULL DEFAULT '',
			`carrier` varchar(128) NOT NULL DEFAULT '',
			`tracking_code` varchar(128) NOT NULL DEFAULT '',
			`source` varchar(32) NOT NULL DEFAULT '',
			`status` varchar(16) NOT NULL DEFAULT 'pending',
			`attempts` int(11) NOT NULL DEFAULT '0',
			`next_attempt_at` datetime NOT NULL,
			`last_error` varchar(512) NOT NULL DEFAULT '',
			`email_payload` mediumtext NOT NULL,
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			`date_sent` datetime DEFAULT NULL,
			PRIMARY KEY (`amazon_shipment_queue_id`),
			UNIQUE KEY `uniq_retailer_order` (`retailer_code`, `omnivore_order_id`),
			KEY `idx_due` (`status`, `next_attempt_at`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		try {
			$this->load->model('setting/cron');

			if ($this->model_setting_cron->getCronByCode('omnivore_amazon_shipment')) {
				return;
			}

			$this->model_setting_cron->addCron(
				'omnivore_amazon_shipment',
				'Send queued Amazon shipment updates to Omnivore one at a time',
				'minute',
				'cron/omnivore_amazon_shipment',
				true
			);
		} catch (\Throwable $e) {
			$this->log->write('Omnivore Amazon shipment cron register failed: ' . $e->getMessage());
		}
	}

	/**
	 * POST order/update for one lifecycle status.
	 *
	 * @param \Opencart\System\Library\Extension\Omnivore\OmnivoreV2 $omnivore
	 * @param array<string, mixed>                                    $body
	 * @param array<string, mixed>                                    $refund_options
	 * @return array{ok: bool, message: string}
	 */
	private function postMarketplaceOrderStatusUpdate(
		$omnivore,
		string $retailer_code,
		string $marketplace_code,
		array $body,
		string $new_status,
		string $ship_carrier = '',
		string $ship_tracking = '',
		array $refund_options = []
	): array {
		$body['status'] = $new_status;
		$this->normalizeTopLevelShippingAliasesOnOrderBody($body);
		$this->applyShippedCarrierTrackingToOrderBody($body, $ship_carrier, $ship_tracking);
		if ($new_status === 'shipped') {
			$this->ensureShippingBlockForShippedOrder($body, $ship_carrier, $ship_tracking);
		}
		if ($new_status === 'refunded-online') {
			$this->applyRefundedOnlineFieldsToOrderBody($body, $refund_options);
		}

		$update_body = $this->buildMarketplaceOrderUpdateRequestBody($marketplace_code, $body, $new_status);
		if ($update_body === []) {
			return ['ok' => false, 'message' => 'Could not build Omnivore order/update JSON (order_number and marketplace_code required).'];
		}

		$result = $omnivore->updateMarketplaceOrder($retailer_code, $marketplace_code, $update_body);
		if ($result === false) {
			$err = $omnivore->getError();
			$msg = (string)($err['message'] ?? 'Unknown error');
			$detail = '';
			if (!empty($err['response']) && is_array($err['response'])) {
				$detail = $this->formatOmnivoreApiErrorDetail($err['response']);
			}
			if ($detail !== '') {
				$msg .= ' — ' . $detail;
			}

			return [
				'ok'        => false,
				'message'   => $msg,
				'http_code' => (int)($err['http_code'] ?? 0),
			];
		}

		return ['ok' => true, 'message' => ''];
	}

	/**
	 * @param array<string, mixed> $envelope Raw JSON from order/view (or similar)
	 * @return array<string, mixed>|null
	 */
	private function extractOrderArrayFromOmnivoreEnvelope(array $envelope): ?array {
		foreach (['order', 'Order'] as $k) {
			if (!empty($envelope[$k]) && is_array($envelope[$k])) {
				$o = $envelope[$k];
				if ((int)($o['id'] ?? 0) > 0 || trim((string)($o['order_number'] ?? '')) !== '') {
					return $o;
				}
			}
		}

		if ((int)($envelope['id'] ?? 0) > 0 || trim((string)($envelope['order_number'] ?? '')) !== '') {
			return $envelope;
		}

		if (!empty($envelope['data']) && is_array($envelope['data'])) {
			return $this->extractOrderArrayFromOmnivoreEnvelope($envelope['data']);
		}

		return null;
	}

	/**
	 * Omnivore POST order/update expects a small JSON body (order_number + marketplace_code + status;
	 * shipped adds shipping.carrier / shipping.tracking_code). Sending the full order/view object can fail.
	 *
	 * @see https://support.omnivore.com.au/support/solutions/articles/17000097822-creating-and-updating-orders
	 *
	 * @param array<string, mixed> $prepared Full order used only to read fields; already has status/shipping applied.
	 * @return array<string, mixed>
	 */
	private function buildMarketplaceOrderUpdateRequestBody(string $marketplace_code, array $prepared, string $new_status): array {
		$mc = trim($marketplace_code);
		$on = trim((string)($prepared['order_number'] ?? ''));
		if ($mc === '' || $on === '') {
			return [];
		}

		$out = [
			'marketplace_code' => $mc,
			'order_number'       => $on,
			'status'             => $new_status,
		];

		$ron = trim((string)($prepared['retailer_order_number'] ?? ''));
		if ($ron !== '') {
			$out['retailer_order_number'] = $ron;
		}

		$roid = (int)($prepared['retailer_order_id'] ?? 0);
		if ($roid > 0) {
			$out['retailer_order_id'] = $roid;
		}

		if ($new_status === 'shipped') {
			$ship = $prepared['shipping'] ?? null;
			if (!is_array($ship)) {
				$ship = [];
			}

			$out['shipping'] = [
				'carrier'        => (string)($ship['carrier'] ?? ''),
				'tracking_code'  => (string)($ship['tracking_code'] ?? ''),
			];
		}

		if ($new_status === 'refunded-online') {
			$refund = $prepared['refund'] ?? null;
			if (is_array($refund)) {
				$out['refund'] = $refund;
			}

			if (!empty($prepared['omnivore_refund_line_items']) && is_array($prepared['omnivore_refund_line_items'])) {
				$out['line_items'] = $prepared['omnivore_refund_line_items'];
			}

			if (isset($prepared['total_refund_amount']) && $prepared['total_refund_amount'] !== '') {
				$out['total_refund_amount'] = $prepared['total_refund_amount'];
			}
		}

		return $out;
	}

	/**
	 * Apply refunded-online fields without sending the original order line_items graph.
	 *
	 * @param array<string, mixed> $body
	 * @param array<string, mixed> $refund_options
	 */
	private function applyRefundedOnlineFieldsToOrderBody(array &$body, array $refund_options): void {
		$reason = trim((string)($refund_options['reason'] ?? ''));
		$reference = trim((string)($refund_options['reference'] ?? ''));

		$body['refund'] = [
			'reference' => $reference
		];

		if ($reason !== '') {
			$body['refund']['reason'] = $reason;
		}

		unset($body['line_items'], $body['omnivore_refund_line_items'], $body['total_refund_amount']);

		$mode = trim((string)($refund_options['mode'] ?? 'full'));

		if ($mode === 'partial_amount') {
			$amount = trim((string)($refund_options['total_refund_amount'] ?? ''));

			if ($amount !== '') {
				$body['total_refund_amount'] = $amount;
			}
		} elseif ($mode === 'partial_lines' && !empty($refund_options['line_items']) && is_array($refund_options['line_items'])) {
			$body['omnivore_refund_line_items'] = $refund_options['line_items'];
		}
	}

	/**
	 * @param array<string, mixed> $cached
	 * @return array<string, mixed>
	 */
	private function prepareOmnivoreOrderUpdateBodyFromCache(array $cached): array {
		$body = $cached;
		unset($body['sample_history_events']);

		foreach (['orders', 'total_count', 'current_count', 'offset', 'max'] as $k) {
			unset($body[$k]);
		}

		$this->normalizeTopLevelShippingAliasesOnOrderBody($body);

		return $body;
	}

	/**
	 * Omnivore examples use shipping.carrier and shipping.tracking_code, not top-level shipping_* keys.
	 *
	 * @param array<string, mixed> $body
	 */
	private function normalizeTopLevelShippingAliasesOnOrderBody(array &$body): void {
		$c = trim((string)($body['shipping_carrier'] ?? ''));
		$t = trim((string)($body['shipping_tracking_code'] ?? ''));
		if ($c === '' && $t === '') {
			return;
		}

		if (!isset($body['shipping']) || !is_array($body['shipping'])) {
			$body['shipping'] = [];
		}

		if ($c !== '') {
			$body['shipping']['carrier'] = $c;
		}
		if ($t !== '') {
			$body['shipping']['tracking_code'] = $t;
		}

		unset($body['shipping_carrier'], $body['shipping_tracking_code']);
	}

	/**
	 * @param array<string, mixed> $body
	 */
	private function applyShippedCarrierTrackingToOrderBody(array &$body, string $carrier, string $tracking): void {
		if ($carrier === '' && $tracking === '') {
			return;
		}

		if (!isset($body['shipping']) || !is_array($body['shipping'])) {
			$body['shipping'] = [];
		}

		if ($carrier !== '') {
			$body['shipping']['carrier'] = $carrier;
		}
		if ($tracking !== '') {
			$body['shipping']['tracking_code'] = $tracking;
		}

		unset($body['shipping_carrier'], $body['shipping_tracking_code']);
	}

	/**
	 * Omnivore shipment updates require a shipping object with carrier and tracking_code (see order/update examples).
	 *
	 * @see https://support.omnivore.com.au/support/solutions/articles/17000097822-creating-and-updating-orders
	 *
	 * @param array<string, mixed> $body
	 */
	private function ensureShippingBlockForShippedOrder(array &$body, string $post_carrier, string $post_tracking): void {
		$ship = $body['shipping'] ?? null;
		if (!is_array($ship)) {
			$ship = [];
		}

		if (isset($ship['tracking']) && trim((string)$ship['tracking']) !== '') {
			if (!isset($ship['tracking_code']) || trim((string)$ship['tracking_code']) === '') {
				$ship['tracking_code'] = trim((string)$ship['tracking']);
			}
		}
		unset($ship['tracking']);

		$carrier = trim((string)($ship['carrier'] ?? ''));
		if ($carrier === '') {
			$carrier = trim($post_carrier);
		}
		if ($carrier === '') {
			$sm = $body['shipping_method'] ?? '';
			if (is_array($sm)) {
				$carrier = trim((string)($sm['name'] ?? $sm['title'] ?? ''));
			} else {
				$carrier = trim((string)$sm);
			}
		}
		if ($carrier === '') {
			$carrier = 'Shippit';
		}
		$ship['carrier'] = substr($carrier, 0, 128);

		$tc = trim((string)($ship['tracking_code'] ?? ''));
		if ($tc === '') {
			$tc = trim($post_tracking);
		}
		$ship['tracking_code'] = substr($tc, 0, 255);

		$body['shipping'] = $ship;
	}

	/**
	 * @param array<string, mixed> $resp
	 */
	private function formatOmnivoreApiErrorDetail(array $resp): string {
		foreach (['error', 'message', 'errorMessage'] as $k) {
			if (isset($resp[$k]) && is_string($resp[$k]) && trim($resp[$k]) !== '') {
				return trim($resp[$k]);
			}
		}

		if (isset($resp['errors']) && is_array($resp['errors'])) {
			$j = json_encode($resp['errors'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

			return $j !== false && strlen($j) < 500 ? $j : '';
		}

		return '';
	}

	/**
	 * @return \Opencart\System\Library\Extension\Omnivore\OmnivoreV2|null
	 */
	private function createOmnivoreV2Client() {
		$class = '\Opencart\System\Library\Extension\Omnivore\OmnivoreV2';

		if (!class_exists($class, false)) {
			$ext_file = DIR_EXTENSION . 'omnivore/system/library/omnivore_v2.php';
			if (is_file($ext_file)) {
				require_once $ext_file;
			}
		}

		if (!class_exists($class, false)) {
			return null;
		}

		$client_id = trim((string)$this->config->get('module_omnivore_api_connector_client_id'));
		$client_secret = trim((string)$this->config->get('module_omnivore_api_connector_client_secret'));

		if ($client_id === '' || $client_secret === '') {
			return null;
		}

		$url = trim((string)$this->config->get('module_omnivore_api_connector_api_base_url'));
		if ($url === '') {
			$url = $class::DEFAULT_BASE_URL;
		} else {
			$url = rtrim($url, '/');
		}

		return new $class(
			$client_id,
			$client_secret,
			$url,
			$class::DEFAULT_TIMEOUT,
			false,
			false,
			trim((string)$this->config->get('module_omnivore_api_connector_retailer_code')),
			'',
			trim((string)($this->config->get('module_omnivore_api_connector_session_cookie') ?? ''))
		);
	}

	/**
	 * @param array<string, mixed> $order Omnivore order object from list API
	 */
	public function upsertFromApiOrder(string $retailer_code, array $order): bool {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '') {
			return false;
		}

		$this->ensureTable();

		$id = (int)($order['id'] ?? 0);
		if ($id < 1) {
			return false;
		}

		$marketplace = (string)($order['marketplace_code'] ?? '');
		$order_number = (string)($order['order_number'] ?? '');
		$alt = (string)($order['alt_order_number'] ?? '');
		$retailer_order_id = (int)($order['retailer_order_id'] ?? 0);
		$status = (string)($order['status'] ?? '');

		$customer = $order['customer'] ?? [];
		$customer = is_array($customer) ? $customer : [];
		$fn = (string)($customer['first_name'] ?? '');
		$ln = (string)($customer['last_name'] ?? '');
		$customer_name = trim($fn . ' ' . $ln);

		$total = 0.0;
		$currency = '';
		$tp = $order['total_price'] ?? null;
		if (is_array($tp)) {
			$total = (float)($tp['with_tax'] ?? 0);
			$currency = (string)($tp['currency'] ?? '');
		}

		$created_api = (string)($order['created'] ?? '');
		$created_unix = $created_api !== '' ? (int)strtotime($created_api) : 0;
		if ($created_unix < 0) {
			$created_unix = 0;
		}

		$order_for_payload = $order;
		unset($order_for_payload['sample_history_events']);

		$payload = json_encode($order_for_payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($payload === false) {
			$payload = '{}';
		}

		$addr = $this->formatPaymentShippingAddressColumns($order_for_payload);
		$pay_esc = $this->db->escape($addr['payment_address']);
		$ship_esc = $this->db->escape($addr['shipping_address']);
		$pay_break = $this->normalizePaymentBreakdownFields($this->pickOmnivoreAddressFragment($order_for_payload, 'payment'));
		$ship_break = $this->normalizeShippingBreakdownFields($this->pickOmnivoreAddressFragment($order_for_payload, 'shipping'));

		$now = time();

		$this->db->query("INSERT INTO `" . DB_PREFIX . "omnivore_api_order` SET
			`omnivore_order_id` = '" . (int)$id . "',
			`retailer_code` = '" . $this->db->escape($retailer_code) . "',
			`marketplace_code` = '" . $this->db->escape($marketplace) . "',
			`order_number` = '" . $this->db->escape($order_number) . "',
			`alt_order_number` = '" . $this->db->escape($alt) . "',
			`retailer_order_id` = '" . (int)$retailer_order_id . "',
			`status` = '" . $this->db->escape($status) . "',
			`customer_name` = '" . $this->db->escape($customer_name) . "',
			`payment_address` = '" . $pay_esc . "',
			`payment_first_name` = '" . $this->db->escape($pay_break['payment_first_name']) . "',
			`payment_last_name` = '" . $this->db->escape($pay_break['payment_last_name']) . "',
			`payment_line_1` = '" . $this->db->escape($pay_break['payment_line_1']) . "',
			`payment_line_2` = '" . $this->db->escape($pay_break['payment_line_2']) . "',
			`payment_city` = '" . $this->db->escape($pay_break['payment_city']) . "',
			`payment_state` = '" . $this->db->escape($pay_break['payment_state']) . "',
			`payment_postcode` = '" . $this->db->escape($pay_break['payment_postcode']) . "',
			`payment_country_code` = '" . $this->db->escape($pay_break['payment_country_code']) . "',
			`payment_country_name` = '" . $this->db->escape($pay_break['payment_country_name']) . "',
			`payment_phone` = '" . $this->db->escape($pay_break['payment_phone']) . "',
			`shipping_address` = '" . $ship_esc . "',
			`shipping_first_name` = '" . $this->db->escape($ship_break['shipping_first_name']) . "',
			`shipping_last_name` = '" . $this->db->escape($ship_break['shipping_last_name']) . "',
			`shipping_line_1` = '" . $this->db->escape($ship_break['shipping_line_1']) . "',
			`shipping_line_2` = '" . $this->db->escape($ship_break['shipping_line_2']) . "',
			`shipping_city` = '" . $this->db->escape($ship_break['shipping_city']) . "',
			`shipping_state` = '" . $this->db->escape($ship_break['shipping_state']) . "',
			`shipping_postcode` = '" . $this->db->escape($ship_break['shipping_postcode']) . "',
			`shipping_country_code` = '" . $this->db->escape($ship_break['shipping_country_code']) . "',
			`shipping_country_name` = '" . $this->db->escape($ship_break['shipping_country_name']) . "',
			`shipping_phone` = '" . $this->db->escape($ship_break['shipping_phone']) . "',
			`total` = '" . (float)$total . "',
			`currency_code` = '" . $this->db->escape($currency) . "',
			`created_api` = '" . $this->db->escape($created_api) . "',
			`created_unix` = '" . (int)$created_unix . "',
			`payload` = '" . $this->db->escape($payload) . "',
			`date_synced` = '" . (int)$now . "'
			ON DUPLICATE KEY UPDATE
			`marketplace_code` = VALUES(`marketplace_code`),
			`order_number` = VALUES(`order_number`),
			`alt_order_number` = VALUES(`alt_order_number`),
			`retailer_order_id` = VALUES(`retailer_order_id`),
			`status` = VALUES(`status`),
			`customer_name` = VALUES(`customer_name`),
			`payment_address` = VALUES(`payment_address`),
			`payment_first_name` = VALUES(`payment_first_name`),
			`payment_last_name` = VALUES(`payment_last_name`),
			`payment_line_1` = VALUES(`payment_line_1`),
			`payment_line_2` = VALUES(`payment_line_2`),
			`payment_city` = VALUES(`payment_city`),
			`payment_state` = VALUES(`payment_state`),
			`payment_postcode` = VALUES(`payment_postcode`),
			`payment_country_code` = VALUES(`payment_country_code`),
			`payment_country_name` = VALUES(`payment_country_name`),
			`payment_phone` = VALUES(`payment_phone`),
			`shipping_address` = VALUES(`shipping_address`),
			`shipping_first_name` = VALUES(`shipping_first_name`),
			`shipping_last_name` = VALUES(`shipping_last_name`),
			`shipping_line_1` = VALUES(`shipping_line_1`),
			`shipping_line_2` = VALUES(`shipping_line_2`),
			`shipping_city` = VALUES(`shipping_city`),
			`shipping_state` = VALUES(`shipping_state`),
			`shipping_postcode` = VALUES(`shipping_postcode`),
			`shipping_country_code` = VALUES(`shipping_country_code`),
			`shipping_country_name` = VALUES(`shipping_country_name`),
			`shipping_phone` = VALUES(`shipping_phone`),
			`total` = VALUES(`total`),
			`currency_code` = VALUES(`currency_code`),
			`created_api` = VALUES(`created_api`),
			`created_unix` = VALUES(`created_unix`),
			`payload` = VALUES(`payload`),
			`date_synced` = VALUES(`date_synced`)");

		$this->syncChildRowsFromOrderArray($retailer_code, $id, $order);

		return true;
	}

	/**
	 * Count and sales total for a retailer, optional calendar dates (Y-m-d) and statuses.
	 *
	 * @param array<int, string> $statuses
	 * @return array{orders: int, sales: float}
	 */
	public function summarizeOrders(string $retailer, string $date_from = '', string $date_to = '', array $statuses = []): array {
		$empty = ['orders' => 0, 'sales' => 0.0];

		if ($retailer === '') {
			return $empty;
		}

		$sql = "SELECT COUNT(*) AS `orders`, COALESCE(SUM(`total`), 0) AS `sales` FROM `" . DB_PREFIX . "omnivore_api_order` `oao` WHERE `oao`.`retailer_code` = '" . $this->db->escape($retailer) . "'";
		$sql .= $this->sqlStatusFilter(implode(',', $statuses));

		if ($date_from !== '') {
			$sql .= " AND `oao`.`created_unix` >= UNIX_TIMESTAMP('" . $this->db->escape($date_from) . " 00:00:00')";
		}

		if ($date_to !== '') {
			$sql .= " AND `oao`.`created_unix` <= UNIX_TIMESTAMP('" . $this->db->escape($date_to) . " 23:59:59')";
		}

		$row = $this->db->query($sql)->row;

		return [
			'orders' => (int)($row['orders'] ?? 0),
			'sales'  => (float)($row['sales'] ?? 0)
		];
	}

	/**
	 * Order counts for each Y-m-d date, using the same day bounds as the orders list.
	 *
	 * @param array<int, string> $dates
	 * @return array<string, int>
	 */
	public function getOrderCountsByDates(string $retailer, array $dates): array {
		$counts = [];

		foreach ($dates as $date) {
			$counts[$date] = 0;
		}

		if ($retailer === '' || !$dates) {
			return $counts;
		}

		$parts = [];
		$index = 0;

		foreach ($dates as $date) {
			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
				continue;
			}

			$escaped = $this->db->escape($date);
			$parts[] = "SUM(CASE WHEN `created_unix` >= UNIX_TIMESTAMP('" . $escaped . " 00:00:00') AND `created_unix` <= UNIX_TIMESTAMP('" . $escaped . " 23:59:59') THEN 1 ELSE 0 END) AS `d" . $index . "`";
			$index++;
		}

		if (!$parts) {
			return $counts;
		}

		$sql = "SELECT " . implode(', ', $parts) . " FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer) . "'";
		$row = $this->db->query($sql)->row;
		$index = 0;

		foreach ($dates as $date) {
			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
				continue;
			}

			$counts[$date] = (int)($row['d' . $index] ?? 0);
			$index++;
		}

		return $counts;
	}

	/**
	 * One status, or a comma-separated list (dashboard "orders to ship" links).
	 */
	private function sqlStatusFilter(string $status): string {
		$statuses = array_values(array_filter(array_map('trim', explode(',', $status)), static function (string $value): bool {
			return $value !== '';
		}));

		if (!$statuses) {
			return '';
		}

		if (count($statuses) === 1) {
			return " AND `oao`.`status` = '" . $this->db->escape($statuses[0]) . "'";
		}

		$quoted = [];

		foreach ($statuses as $value) {
			$quoted[] = "'" . $this->db->escape($value) . "'";
		}

		return ' AND `oao`.`status` IN (' . implode(',', $quoted) . ')';
	}

	/**
	 * @param array<string, mixed> $data filter_order_id = Omnivore id; filter_status = Omnivore status string
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrders(array $data = []): array {
		if (empty($data['retailer_code'])) {
			return [];
		}

		$sql = "SELECT * FROM `" . DB_PREFIX . "omnivore_api_order` `oao` WHERE 1=1";

		if (!empty($data['retailer_code'])) {
			$sql .= " AND `oao`.`retailer_code` = '" . $this->db->escape((string)$data['retailer_code']) . "'";
		}

		if (!empty($data['filter_order_id'])) {
			$sql .= " AND `oao`.`omnivore_order_id` = '" . (int)$data['filter_order_id'] . "'";
		}

		if (!empty($data['filter_order_number'])) {
			$sql .= " AND (`oao`.`order_number` LIKE '" . $this->db->escape('%' . (string)$data['filter_order_number'] . '%') . "' OR `oao`.`alt_order_number` LIKE '" . $this->db->escape('%' . (string)$data['filter_order_number'] . '%') . "')";
		}

		if (!empty($data['filter_customer'])) {
			$sql .= " AND LCASE(`oao`.`customer_name`) LIKE '" . $this->db->escape('%' . oc_strtolower((string)$data['filter_customer']) . '%') . "'";
		}

		if (!empty($data['filter_search'])) {
			$s = trim((string)$data['filter_search']);
			if ($s !== '') {
				$like = "'" . $this->db->escape('%' . $s . '%') . "'";
				$like_lc = "'" . $this->db->escape('%' . oc_strtolower($s) . '%') . "'";
				$parts = [
					"`oao`.`order_number` LIKE " . $like,
					"`oao`.`alt_order_number` LIKE " . $like,
					"LCASE(`oao`.`customer_name`) LIKE " . $like_lc
				];
				if (ctype_digit($s)) {
					$parts[] = "`oao`.`omnivore_order_id` = '" . (int)$s . "'";
				}
				$sql .= ' AND (' . implode(' OR ', $parts) . ')';
			}
		}

		if (!empty($data['filter_item'])) {
			$item = trim((string)$data['filter_item']);
			if ($item !== '') {
				$sql .= " AND `oao`.`payload` LIKE '" . $this->db->escape('%' . $item . '%') . "'";
			}
		}

		if (isset($data['filter_total_min']) && $data['filter_total_min'] !== '' && is_numeric($data['filter_total_min'])) {
			$sql .= " AND `oao`.`total` >= '" . (float)$data['filter_total_min'] . "'";
		}

		if (isset($data['filter_total_max']) && $data['filter_total_max'] !== '' && is_numeric($data['filter_total_max'])) {
			$sql .= " AND `oao`.`total` <= '" . (float)$data['filter_total_max'] . "'";
		}

		$sql .= $this->sqlStatusFilter((string)($data['filter_status'] ?? ''));

		if (!empty($data['filter_date_from'])) {
			$sql .= " AND `oao`.`created_unix` >= UNIX_TIMESTAMP('" . $this->db->escape((string)$data['filter_date_from']) . " 00:00:00')";
		}

		if (!empty($data['filter_date_to'])) {
			$sql .= " AND `oao`.`created_unix` <= UNIX_TIMESTAMP('" . $this->db->escape((string)$data['filter_date_to']) . " 23:59:59')";
		}

		$sort_data = [
			'oao.omnivore_order_id',
			'oao.customer_name',
			'oao.status',
			'oao.total',
			'oao.created_unix',
			'oao.marketplace_code',
			'oao.order_number',
			'oao.date_synced'
		];

		if (!empty($data['sort']) && in_array($data['sort'], $sort_data, true)) {
			$sql .= " ORDER BY " . $data['sort'];
		} else {
			$sql .= " ORDER BY `oao`.`omnivore_order_id`";
		}

		$sql .= (!empty($data['order']) && strtoupper((string)$data['order']) === 'ASC') ? " ASC" : " DESC";

		$start = isset($data['start']) ? (int)$data['start'] : 0;
		$limit = isset($data['limit']) ? (int)$data['limit'] : 20;
		if ($start < 0) {
			$start = 0;
		}
		if ($limit < 1) {
			$limit = 20;
		}

		$sql .= " LIMIT " . $start . "," . $limit;

		return $this->db->query($sql)->rows;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public function getTotalOrders(array $data = []): int {
		if (empty($data['retailer_code'])) {
			return 0;
		}

		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "omnivore_api_order` `oao` WHERE 1=1";

		if (!empty($data['retailer_code'])) {
			$sql .= " AND `oao`.`retailer_code` = '" . $this->db->escape((string)$data['retailer_code']) . "'";
		}

		if (!empty($data['filter_order_id'])) {
			$sql .= " AND `oao`.`omnivore_order_id` = '" . (int)$data['filter_order_id'] . "'";
		}

		if (!empty($data['filter_order_number'])) {
			$sql .= " AND (`oao`.`order_number` LIKE '" . $this->db->escape('%' . (string)$data['filter_order_number'] . '%') . "' OR `oao`.`alt_order_number` LIKE '" . $this->db->escape('%' . (string)$data['filter_order_number'] . '%') . "')";
		}

		if (!empty($data['filter_customer'])) {
			$sql .= " AND LCASE(`oao`.`customer_name`) LIKE '" . $this->db->escape('%' . oc_strtolower((string)$data['filter_customer']) . '%') . "'";
		}

		if (!empty($data['filter_search'])) {
			$s = trim((string)$data['filter_search']);
			if ($s !== '') {
				$like = "'" . $this->db->escape('%' . $s . '%') . "'";
				$like_lc = "'" . $this->db->escape('%' . oc_strtolower($s) . '%') . "'";
				$parts = [
					"`oao`.`order_number` LIKE " . $like,
					"`oao`.`alt_order_number` LIKE " . $like,
					"LCASE(`oao`.`customer_name`) LIKE " . $like_lc
				];
				if (ctype_digit($s)) {
					$parts[] = "`oao`.`omnivore_order_id` = '" . (int)$s . "'";
				}
				$sql .= ' AND (' . implode(' OR ', $parts) . ')';
			}
		}

		if (!empty($data['filter_item'])) {
			$item = trim((string)$data['filter_item']);
			if ($item !== '') {
				$sql .= " AND `oao`.`payload` LIKE '" . $this->db->escape('%' . $item . '%') . "'";
			}
		}

		if (isset($data['filter_total_min']) && $data['filter_total_min'] !== '' && is_numeric($data['filter_total_min'])) {
			$sql .= " AND `oao`.`total` >= '" . (float)$data['filter_total_min'] . "'";
		}

		if (isset($data['filter_total_max']) && $data['filter_total_max'] !== '' && is_numeric($data['filter_total_max'])) {
			$sql .= " AND `oao`.`total` <= '" . (float)$data['filter_total_max'] . "'";
		}

		$sql .= $this->sqlStatusFilter((string)($data['filter_status'] ?? ''));

		if (!empty($data['filter_date_from'])) {
			$sql .= " AND `oao`.`created_unix` >= UNIX_TIMESTAMP('" . $this->db->escape((string)$data['filter_date_from']) . " 00:00:00')";
		}

		if (!empty($data['filter_date_to'])) {
			$sql .= " AND `oao`.`created_unix` <= UNIX_TIMESTAMP('" . $this->db->escape((string)$data['filter_date_to']) . " 23:59:59')";
		}

		return (int)$this->db->query($sql)->row['total'];
	}

	/**
	 * Distinct Omnivore status values for filter dropdown (current retailer).
	 *
	 * @return array<int, array{status: string}>
	 */
	public function getDistinctStatuses(string $retailer_code): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '') {
			return [];
		}

		$q = $this->db->query("SELECT DISTINCT `status` FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `status` <> '' ORDER BY `status` ASC");

		return $q->rows;
	}

	/**
	 * Order counts for statuses that already have orders for this retailer.
	 *
	 * @return array<int, array{status: string, total: int}>
	 */
	public function getOrderCountsByStatus(string $retailer_code): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '') {
			return [];
		}

		$q = $this->db->query("SELECT `status`, COUNT(*) AS `total` FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `status` <> '' GROUP BY `status` ORDER BY `total` DESC, `status` ASC");

		$rows = [];
		foreach ($q->rows as $row) {
			$rows[] = [
				'status' => (string)($row['status'] ?? ''),
				'total'  => (int)($row['total'] ?? 0)
			];
		}

		return $rows;
	}

	/**
	 * Linked OpenCart order IDs from Omnivore cache that are still in NEW status (order_status_id = 17).
	 *
	 * @return array<int>
	 */
	public function getLinkedNewRetailerOrderIds(string $retailer_code): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '') {
			return [];
		}

		$q = $this->db->query(
			"SELECT DISTINCT `oao`.`retailer_order_id`
			FROM `" . DB_PREFIX . "omnivore_api_order` `oao`
			INNER JOIN `" . DB_PREFIX . "order` `o` ON (`o`.`order_id` = `oao`.`retailer_order_id`)
			WHERE `oao`.`retailer_code` = '" . $this->db->escape($retailer_code) . "'
				AND `oao`.`retailer_order_id` > 0
				AND `o`.`order_status_id` = '17'
			ORDER BY `oao`.`retailer_order_id` ASC"
		);

		$order_ids = [];
		foreach ($q->rows as $row) {
			$id = (int)($row['retailer_order_id'] ?? 0);
			if ($id > 0) {
				$order_ids[] = $id;
			}
		}

		return $order_ids;
	}

	/**
	 * Omnivore orders in "created" status (cache only; no join to oc_order).
	 * retailer_order_id may be zero if not yet linked to OpenCart.
	 *
	 * @return array<int, array{omnivore_order_id: int, retailer_order_id: int}>
	 */
	public function getLinkedCreatedOrdersForPrint(string $retailer_code): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '') {
			return [];
		}

		$q = $this->db->query("SELECT * FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND LCASE(TRIM(`status`)) = 'created' ORDER BY `omnivore_order_id` ASC");

		

		$rows = [];
		foreach ($q->rows as $row) {
			$oid = (int)($row['omnivore_order_id'] ?? 0);
			$rid = (int)($row['retailer_order_id'] ?? 0);
			if ($oid > 0) {
				
				$rows[] = [
					'omnivore_order_id' => $oid,
					'retailer_order_id' => $rid
				];
			}
		}


		return $rows;
	}

	/**
	 * Cached Created and Pending Retailer Confirmation orders, optionally limited to the given ids (current page).
	 *
	 * @param array<int> $omnivore_order_ids
	 * @return array<int, array{omnivore_order_id: int, retailer_order_id: int}>
	 */
	public function getPendingRetailerConfirmationOrdersForPrint(string $retailer_code, array $omnivore_order_ids = []): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '') {
			return [];
		}

		$id_sql = '';

		if ($omnivore_order_ids !== []) {
			$ids = [];

			foreach ($omnivore_order_ids as $raw) {
				$id = (int)$raw;

				if ($id > 0) {
					$ids[$id] = $id;
				}
			}

			if ($ids === []) {
				return [];
			}

			$id_sql = ' AND `omnivore_order_id` IN (' . implode(',', array_map('intval', array_values($ids))) . ')';
		}

		$q = $this->db->query(
			"SELECT `omnivore_order_id`, `retailer_order_id` FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "'" . $id_sql . " AND REPLACE(REPLACE(LCASE(TRIM(`status`)), '_', '-'), ' ', '-') IN ('created', 'pending-retailer-confirmation') ORDER BY `omnivore_order_id` ASC"
		);

		$rows = [];

		foreach ($q->rows as $row) {
			$oid = (int)($row['omnivore_order_id'] ?? 0);
			$rid = (int)($row['retailer_order_id'] ?? 0);

			if ($oid > 0) {
				$rows[] = [
					'omnivore_order_id' => $oid,
					'retailer_order_id' => $rid
				];
			}
		}

		return $rows;
	}

	/**
	 * Status values that must not be printed (local Omnivore cache).
	 *
	 * @return array<int, string>
	 */
	public function getNonPrintableOrderStatuses(): array {
		return ['invoiced', 'processed', 'local:11', 'processed-print-label'];
	}

	/**
	 * Status values that may reprint merged invoice + picking slip (already invoiced).
	 *
	 * @return array<int, string>
	 */
	public function getReprintableOrderStatuses(): array {
		return ['invoiced', 'processed', 'local:11', 'processed-print-label', 'pending-shipped', 'shipped', 'shipment-queued', 'shipment-failed'];
	}

	/**
	 * Cached Omnivore orders by id for admin print (excludes invoiced and processed).
	 *
	 * @param array<int> $omnivore_order_ids
	 * @return array<int, array{omnivore_order_id: int, retailer_order_id: int}>
	 */
	public function getOrdersForPrintByIds(string $retailer_code, array $omnivore_order_ids): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_ids === []) {
			return [];
		}

		$ids = [];

		foreach ($omnivore_order_ids as $raw) {
			$id = (int)$raw;

			if ($id > 0) {
				$ids[$id] = $id;
			}
		}

		if ($ids === []) {
			return [];
		}

		$in = implode(',', array_map('intval', array_values($ids)));
		$blocked = array_map(function (string $status): string {
			return "'" . $this->db->escape($status) . "'";
		}, $this->getNonPrintableOrderStatuses());

		$q = $this->db->query(
			"SELECT `omnivore_order_id`, `retailer_order_id` FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `omnivore_order_id` IN (" . $in . ") AND LCASE(TRIM(`status`)) NOT IN (" . implode(',', $blocked) . ") ORDER BY `omnivore_order_id` ASC"
		);

		$rows = [];

		foreach ($q->rows as $row) {
			$oid = (int)($row['omnivore_order_id'] ?? 0);
			$rid = (int)($row['retailer_order_id'] ?? 0);

			if ($oid > 0) {
				$rows[] = [
					'omnivore_order_id' => $oid,
					'retailer_order_id' => $rid
				];
			}
		}

		return $rows;
	}

	/**
	 * Cached Omnivore orders by id for admin reprint (invoiced / processed / pending-shipped / shipped only).
	 *
	 * @param array<int> $omnivore_order_ids
	 * @return array<int, array{omnivore_order_id: int, retailer_order_id: int}>
	 */
	public function getOrdersForReprintByIds(string $retailer_code, array $omnivore_order_ids): array {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_ids === []) {
			return [];
		}

		$ids = [];

		foreach ($omnivore_order_ids as $raw) {
			$id = (int)$raw;

			if ($id > 0) {
				$ids[$id] = $id;
			}
		}

		if ($ids === []) {
			return [];
		}

		$in = implode(',', array_map('intval', array_values($ids)));
		$allowed = array_map(function (string $status): string {
			return "'" . $this->db->escape($status) . "'";
		}, $this->getReprintableOrderStatuses());
		$allowed[] = "'invoice'";

		$q = $this->db->query(
			"SELECT `omnivore_order_id`, `retailer_order_id` FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `omnivore_order_id` IN (" . $in . ") AND LCASE(TRIM(`status`)) IN (" . implode(',', $allowed) . ") ORDER BY `omnivore_order_id` ASC"
		);

		$rows = [];

		foreach ($q->rows as $row) {
			$oid = (int)($row['omnivore_order_id'] ?? 0);
			$rid = (int)($row['retailer_order_id'] ?? 0);

			if ($oid > 0) {
				$rows[] = [
					'omnivore_order_id' => $oid,
					'retailer_order_id' => $rid
				];
			}
		}

		return $rows;
	}

	/**
	 * Marks cached Omnivore orders as invoiced.
	 *
	 * @param array<int> $omnivore_order_ids
	 */
	public function markOrdersAsInvoiced(string $retailer_code, array $omnivore_order_ids): void {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '' || $omnivore_order_ids === []) {
			return;
		}

		$ids = [];
		foreach ($omnivore_order_ids as $id) {
			$id = (int)$id;
			if ($id > 0) {
				$ids[$id] = $id;
			}
		}

		if ($ids === []) {
			return;
		}

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "omnivore_api_order`
			SET `status` = 'invoiced'
			WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "'
				AND `omnivore_order_id` IN (" . implode(',', $ids) . ")"
		);
	}

	/**
	 * Inserts three demo orders (Omnivore-shaped JSON) for the given retailer, including line_items
	 * with options, order totals (total + optional fees/tax), and sample history rows in child tables.
	 * Uses Omnivore ids 991001–991003 to reduce overlap with production ids.
	 *
	 * @return int Rows upserted
	 */
	public function seedSampleRows(string $retailer_code): int {
		$retailer_code = trim($retailer_code);
		if ($retailer_code === '') {
			return 0;
		}

		$this->ensureTable();

		$samples = [
			[
				'id'                 => 991001,
				'marketplace_code'   => 'amazon',
				'order_number'       => 'AMZ-DEMO-10001',
				'alt_order_number'   => 'ALT-001',
				'retailer_order_id'  => 0,
				'status'             => 'created',
				'total_price'        => [
					'with_tax'    => '56.8400',
					'without_tax' => '51.65',
					'tax'         => '5.19',
					'currency'    => 'AUD'
				],
				'additional_fee'     => [
					'amount'   => 9.95,
					'currency' => 'AUD',
					'label'    => 'Shipping (demo)'
				],
				'additional_tax'     => [
					'amount'   => 0.90,
					'currency' => 'AUD'
				],
				'customer'           => [
					'first_name' => 'Jane',
					'last_name'  => 'Sample'
				],
				'line_items'         => [
					[
						'id'                => 910011,
						'marketplace_sku'   => 'DEMO-SKU-001',
						'title'             => 'Multivitamin tablets (demo)',
						'quantity'          => 2,
						'unit_price'        => [
							'with_tax'    => 22.995,
							'without_tax' => 20.90,
							'tax'         => 2.095,
							'currency'    => 'AUD'
						],
						'total_price'       => [
							'with_tax'    => 45.99,
							'without_tax' => 41.80,
							'tax'         => 4.19,
							'currency'    => 'AUD'
						],
						'options'           => [
							[
								'name'                  => 'Pack size',
								'value'                 => '120 tablets',
								'type'                  => 'select',
								'product_option_id'     => 101,
								'product_option_value_id' => 1001
							],
							[
								'name'  => 'Prescription linked',
								'value' => 'No',
								'type'  => 'text'
							]
						]
					]
				],
				'sample_history_events' => [
					[
						'order_status_id' => 1,
						'status_label'    => 'created',
						'notify'          => 0,
						'comment'         => 'Demo: order captured from marketplace.',
						'date_added'      => '2025-01-15 09:00:00'
					],
					[
						'order_status_id' => 2,
						'status_label'    => 'payment-received',
						'notify'          => 1,
						'comment'         => 'Demo: payment authorised.',
						'date_added'      => '2025-01-15 09:05:00'
					]
				],
				'created'             => '2025-01-15T09:30:00'
			],
			[
				'id'                 => 991002,
				'marketplace_code'   => 'amazon',
				'order_number'       => 'AMZ-DEMO-10002',
				'alt_order_number'   => '',
				'retailer_order_id'  => 0,
				'status'             => 'pending-shipped',
				'total_price'        => [
					'with_tax' => '118.4000',
					'currency' => 'AUD'
				],
				'additional_fee'     => [
					'amount'   => 9.95,
					'currency' => 'AUD'
				],
				'customer'           => [
					'first_name' => 'Alex',
					'last_name'  => 'Demo'
				],
				'line_items'         => [
					[
						'id'              => 920021,
						'marketplace_sku' => 'DEMO-SKU-100',
						'title'           => 'Sunscreen SPF50+ 200ml',
						'quantity'        => 1,
						'unit_price'      => [
							'with_tax' => 34.95,
							'tax'      => 3.18,
							'currency' => 'AUD'
						],
						'total_price'     => [
							'with_tax' => 34.95,
							'currency' => 'AUD'
						],
						'product_options' => [
							[
								'title'         => 'Scent',
								'display_value' => 'Unscented',
								'type'          => 'radio'
							]
						]
					],
					[
						'id'              => 920022,
						'marketplace_sku' => 'DEMO-SKU-101',
						'title'           => 'Electrolyte sachets x20',
						'quantity'        => 3,
						'unit_price'      => [
							'with_tax' => 24.50,
							'tax'      => 2.23,
							'currency' => 'AUD'
						],
						'total_price'     => [
							'with_tax' => 73.50,
							'currency' => 'AUD'
						]
					]
				],
				'sample_history_events' => [
					[
						'order_status_id' => 1,
						'status_label'    => 'created',
						'notify'          => 0,
						'comment'         => 'Demo: multi-line order.',
						'date_added'      => '2025-01-18 13:50:00'
					],
					[
						'order_status_id' => 5,
						'status_label'    => 'pending-shipped',
						'notify'          => 0,
						'comment'         => 'Demo: awaiting dispatch.',
						'date_added'      => '2025-01-18 13:55:00'
					]
				],
				'created'             => '2025-01-18T14:00:00'
			],
			[
				'id'                 => 991003,
				'marketplace_code'   => 'ebay',
				'order_number'       => 'EBAY-DEMO-555',
				'alt_order_number'   => '12-34567-89012',
				'retailer_order_id'  => 0,
				'status'             => 'shipped',
				'total_price'        => [
					'with_tax' => '26.5000',
					'currency' => 'AUD'
				],
				'additional_fee'     => [
					'amount'   => 4.50,
					'currency' => 'AUD'
				],
				'customer'           => [
					'first_name' => 'Sam',
					'last_name'  => 'Testorder'
				],
				'line_items'         => [
					[
						'id'              => 930031,
						'marketplace_sku' => 'EBAY-DEMO-ONE',
						'title'           => 'Compression socks pair',
						'quantity'        => 1,
						'unit_price'      => [
							'with_tax' => 22.00,
							'tax'      => 2.00,
							'currency' => 'AUD'
						],
						'total_price'     => [
							'with_tax' => 22.00,
							'currency' => 'AUD'
						],
						'options'         => [
							[
								'name'  => 'Size',
								'value' => 'Large',
								'type'  => 'select'
							],
							[
								'name'  => 'Colour',
								'value' => 'Navy',
								'type'  => 'select'
							]
						]
					]
				],
				'sample_history_events' => [
					[
						'order_status_id' => 1,
						'status_label'    => 'created',
						'notify'          => 0,
						'comment'         => 'Demo: eBay order imported.',
						'date_added'      => '2025-02-01 10:00:00'
					],
					[
						'order_status_id' => 3,
						'status_label'    => 'shipped',
						'notify'          => 1,
						'comment'         => 'Demo: tracking uploaded.',
						'date_added'      => '2025-02-01 10:30:00'
					]
				],
				'created'             => '2025-02-01T11:15:00'
			]
		];

		$n = 0;
		foreach ($samples as $row) {
			if ($this->upsertFromApiOrder($retailer_code, $row)) {
				$n++;
			}
		}

		return $n;
	}
}
