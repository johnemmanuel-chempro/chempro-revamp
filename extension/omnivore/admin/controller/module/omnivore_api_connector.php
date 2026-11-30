<?php
namespace Opencart\Admin\Controller\Extension\Omnivore\Module;

class OmnivoreApiConnector extends \Opencart\System\Engine\Controller {

	/**
	 * Updates module_omnivore_api_connector_last_product_sync to "now".
	 * Used to reflect product sync activity on the dashboard.
	 */
	private function touchLastProductSync(): void {
		$code = 'module_omnivore_api_connector';
		$store_id = (int)$this->config->get('config_store_id');
		$now_str = (string)time();

		$key = 'module_omnivore_api_connector_last_product_sync';
		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '" . (int)$store_id . "' AND `code` = '" . $this->db->escape($code) . "' AND `key` = '" . $this->db->escape($key) . "'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '" . (int)$store_id . "', `code` = '" . $this->db->escape($code) . "', `key` = '" . $this->db->escape($key) . "', `value` = '" . $this->db->escape($now_str) . "', `serialized` = '0'");
	}

	/**
	 * Appends one entry to storage/logs/omnivore_push_audit.log identifying the admin user that ran this push action.
	 *
	 * @param string                                               $action  short verb, e.g. "product.push", "order.sync"
	 * @param string                                               $status  "success" | "failed" | "skipped" | "partial" | "denied" | "info"
	 * @param string                                               $message optional human-readable detail
	 * @param array<string, scalar|array<int|string, scalar>|null> $context extra structured details (product_id, retailer, counts, ...)
	 */
	private function auditOmnivorePush(string $action, string $status, string $message = '', array $context = []): void {
		if (!$this->ensureOmnivoreAuditLogLoaded()) {
			return;
		}

		\Opencart\System\Library\Extension\Omnivore\OmnivoreAuditLog::record(
			$action,
			$status,
			$message,
			$context,
			\Opencart\System\Library\Extension\Omnivore\OmnivoreAuditLog::actorFromUser(
				$this->user ?? null,
				$this->request ?? null
			)
		);
	}

	/**
	 * Loads the OmnivoreAuditLog class on demand (extension library, not autoloaded by core).
	 */
	private function ensureOmnivoreAuditLogLoaded(): bool {
		$class = '\Opencart\System\Library\Extension\Omnivore\OmnivoreAuditLog';

		if (class_exists($class, false)) {
			return true;
		}

		$file = DIR_EXTENSION . 'omnivore/system/library/omnivore_audit_log.php';

		if (is_file($file)) {
			require_once $file;
		}

		return class_exists($class, false);
	}

	public function install(): void {
		$this->registerAdminColumnLeftMenuEvent();

		$this->load->model('setting/setting');

		$this->model_setting_setting->editSetting('module_omnivore_api_connector', [
			'module_omnivore_api_connector_api_base_url' => $this->getOmnivoreDefaultBaseUrl(),
			'module_omnivore_api_connector_client_id' => '',
			'module_omnivore_api_connector_client_secret' => '',
			'module_omnivore_api_connector_webhook_secret' => '',
			'module_omnivore_api_connector_retailer_code' => '',
			'module_omnivore_api_connector_session_cookie' => '',
			'module_omnivore_api_connector_sync_error_count' => 0,
			'module_omnivore_api_connector_listing_inactive_count' => 0,
			'module_omnivore_api_connector_last_product_sync' => '0',
			'module_omnivore_api_connector_last_order_sync' => '0',
			'module_omnivore_api_connector_status' => 0,
			'module_omnivore_api_connector_push_order_history' => 0,
			'module_omnivore_api_connector_order_history_status_map' => '{}'
		]);

		$this->ensureOmnivoreProductColumns();

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$this->load->model('extension/omnivore/localisation/order_status');
		$this->model_extension_omnivore_localisation_order_status->ensureTable();
	}

	/**
	 * Ensures Omnivore-related columns exist on oc_product.
	 */
	private function ensureOmnivoreProductColumns(): void {
		$this->ensureProductOmnivoreListingStatusColumn();
		$this->ensureProductOmnivoreProductIdColumn();
		$this->ensureProductOmnivorePriceColumn();
		$this->ensureProductOmnivoreQuantityColumn();
		$this->ensureProductOmnivoreStatusColumn();
		$this->ensureProductOmnivoreSyncedColumn();
	}

	/**
	 * Adds oc_product.omnivore_listing_status when missing (used by Amazon Order product grid).
	 */
	private function ensureProductOmnivoreListingStatusColumn(): void {
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product` LIKE 'omnivore_listing_status'");

		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "product` ADD `omnivore_listing_status` VARCHAR(128) NOT NULL DEFAULT ''");
		}
	}

	/**
	 * Adds oc_product.omnivore_product_id (Omnivore API product id from create response) when missing.
	 */
	private function ensureProductOmnivoreProductIdColumn(): void {
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product` LIKE 'omnivore_product_id'");

		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "product` ADD `omnivore_product_id` INT UNSIGNED NOT NULL DEFAULT '0'");
		}
	}

	/**
	 * Adds oc_product.omnivore_price (ex-tax effective sell amount last sent to Omnivore) when missing.
	 */
	private function ensureProductOmnivorePriceColumn(): void {
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product` LIKE 'omnivore_price'");

		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "product` ADD `omnivore_price` DECIMAL(15,4) NOT NULL DEFAULT '0.0000'");
		}
	}

	/**
	 * Adds oc_product.omnivore_quantity (stock sent to Omnivore; separate from store quantity) when missing.
	 */
	private function ensureProductOmnivoreQuantityColumn(): void {
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product` LIKE 'omnivore_quantity'");

		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "product` ADD `omnivore_quantity` INT(11) NOT NULL DEFAULT '0' AFTER `omnivore_price`");
		}
	}

	/**
	 * Adds oc_product.omnivore_status (0=inactive, 1=active, 2=remove) when missing.
	 */
	private function ensureProductOmnivoreStatusColumn(): void {
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product` LIKE 'omnivore_status'");

		if (!$query->num_rows) {
			$this->db->query(
				"ALTER TABLE `" . DB_PREFIX . "product` ADD `omnivore_status` TINYINT(1) DEFAULT NULL COMMENT '0=inactive, 1=active, 2=remove' AFTER `omnivore_quantity`"
			);

			$this->backfillOmnivoreStatusFromListingStatus();
		}
	}

	/**
	 * Adds oc_product.omnivore_synced (1=synced to Omnivore, 0=pending local changes) when missing.
	 */
	private function ensureProductOmnivoreSyncedColumn(): void {
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product` LIKE 'omnivore_synced'");

		if (!$query->num_rows) {
			$this->db->query(
				"ALTER TABLE `" . DB_PREFIX . "product` ADD `omnivore_synced` TINYINT(1) NOT NULL DEFAULT '1' COMMENT '1=synced, 0=pending push' AFTER `omnivore_status`"
			);
		}
	}

	/**
	 * Mark product as having local Omnivore field changes not yet pushed.
	 */
	private function markOmnivoreProductPendingSync(int $product_id): void {
		if ($product_id < 1) {
			return;
		}

		$this->ensureOmnivoreProductColumns();

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_synced` = '0' WHERE `product_id` = '" . (int)$product_id . "' AND `omnivore_product_id` > '0'"
		);
	}

	/**
	 * Mark product Omnivore fields as synced after a successful push/import.
	 */
	private function markOmnivoreProductSynced(int $product_id): void {
		if ($product_id < 1) {
			return;
		}

		$this->ensureOmnivoreProductColumns();

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_synced` = '1' WHERE `product_id` = '" . (int)$product_id . "'"
		);
	}

	/**
	 * Grid display for omnivore_synced column.
	 *
	 * @param array<string, mixed> $product
	 * @return array{synced: ?bool, label: string, badge_class: string}
	 */
	private function resolveOmnivoreSyncDisplayForProductRow(array $product): array {
		if ((int)($product['omnivore_product_id'] ?? 0) < 1 || $this->isOmnivoreProductRemoved($product)) {
			return [
				'synced'       => null,
				'label'        => '',
				'badge_class'  => 'bg-light text-muted border'
			];
		}

		$synced = (int)($product['omnivore_synced'] ?? 1) === 1;

		if ($synced) {
			return [
				'synced'      => true,
				'label'       => $this->language->get('text_omnivore_synced_yes'),
				'badge_class' => 'bg-success'
			];
		}

		return [
			'synced'      => false,
			'label'       => $this->language->get('text_omnivore_synced_pending'),
			'badge_class' => 'bg-warning text-dark'
		];
	}

	/**
	 * @param array<string, mixed> $product
	 * @return array{omnivore_synced: ?bool, omnivore_synced_label: string, omnivore_synced_badge_class: string}
	 */
	private function omnivoreSyncJsonFieldsForProductRow(array $product): array {
		$display = $this->resolveOmnivoreSyncDisplayForProductRow($product);

		return [
			'omnivore_synced'              => $display['synced'],
			'omnivore_synced_label'        => $display['label'],
			'omnivore_synced_badge_class'  => $display['badge_class']
		];
	}

	/**
	 * Map stored listing label to oc_product.omnivore_status (0=inactive, 1=active, 2=remove).
	 */
	private function omnivoreNumericStatusFromListingLabel(string $listing_status): ?int {
		$norm = strtolower(trim($listing_status));

		if ($norm === '') {
			return null;
		}

		if (in_array($norm, ['removed', 'remove', 'deleted'], true)) {
			return 2;
		}

		if ($norm === 'inactive' || str_contains($norm, 'inactive')) {
			return 0;
		}

		return 1;
	}

	/**
	 * Listing label stored in omnivore_listing_status from numeric omnivore_status.
	 */
	private function omnivoreListingLabelFromNumericStatus(int $omnivore_status): string {
		return match ($omnivore_status) {
			0       => 'Inactive',
			1       => 'Active',
			2       => 'Removed',
			default => 'Listed',
		};
	}

	/**
	 * Bootstrap badge class for grid display of omnivore_status.
	 */
	private function omnivoreStatusBadgeClass(?int $omnivore_status): string {
		return match ($omnivore_status) {
			0       => 'bg-secondary',
			1       => 'bg-success',
			2       => 'bg-warning text-dark',
			default => 'bg-light text-muted border',
		};
	}

	/**
	 * Resolve numeric status, label, and badge for Omnivore product grid rows.
	 *
	 * @param array<string, mixed> $product
	 * @return array{status: ?int, label: string, badge_class: string, edit_value: string}
	 */
	private function resolveOmnivoreStatusForProductRow(array $product): array {
		$listing = trim((string)($product['omnivore_listing_status'] ?? ''));

		if (array_key_exists('omnivore_status', $product) && $product['omnivore_status'] !== null && $product['omnivore_status'] !== '') {
			$status = (int)$product['omnivore_status'];
		} else {
			$status = $this->omnivoreNumericStatusFromListingLabel($listing);
		}

		if ($status === null) {
			return [
				'status'      => null,
				'label'       => '',
				'badge_class' => $this->omnivoreStatusBadgeClass(null),
				'edit_value'  => ''
			];
		}

		if ($listing === '') {
			$listing = $this->omnivoreListingLabelFromNumericStatus($status);
		}

		return [
			'status'      => $status,
			'label'       => $listing,
			'badge_class' => $this->omnivoreStatusBadgeClass($status),
			'edit_value'  => (string)$status
		];
	}

	/**
	 * Persist numeric omnivore_status and matching omnivore_listing_status label.
	 */
	private function persistOmnivoreNumericStatusForProduct(int $product_id, ?int $omnivore_status): void {
		$listing_status = $omnivore_status === null ? '' : $this->omnivoreListingLabelFromNumericStatus($omnivore_status);
		$this->persistOmnivoreListingStatusForProduct($product_id, $listing_status);
	}

	/**
	 * True when the product is marked removed in Omnivore (numeric 2 or listing label).
	 *
	 * @param array<string, mixed> $product
	 */
	private function isOmnivoreProductRemoved(array $product): bool {
		if ((int)($product['omnivore_status'] ?? -1) === 2) {
			return true;
		}

		$norm = strtolower(trim((string)($product['omnivore_listing_status'] ?? '')));

		return in_array($norm, ['removed', 'remove', 'deleted'], true);
	}

	/**
	 * Inline grid may edit price / quantity / status only when linked and not removed.
	 *
	 * @param array<string, mixed> $product
	 */
	private function canEditOmnivoreGridFieldsForProduct(array $product): bool {
		return (int)($product['omnivore_product_id'] ?? 0) > 0 && !$this->isOmnivoreProductRemoved($product);
	}

	/**
	 * SQL fragment for oc_product.omnivore_status (NULL when not linked / unknown).
	 */
	private function sqlOmnivoreStatusValue(?int $omnivore_status): string {
		return $omnivore_status === null ? 'NULL' : "'" . (int)$omnivore_status . "'";
	}

	/**
	 * Omnivore product grid listing-status filter (default: active).
	 */
	private function resolveOmnivoreListingStatusFilterFromRequest(): string {
		$filter = (string)($this->request->get['filter_omnivore_listing_status'] ?? 'active');

		return in_array($filter, ['active', 'inactive', 'remove', 'not_listed'], true) ? $filter : 'active';
	}

	/**
	 * Append filter_omnivore_listing_status to admin product grid URLs.
	 */
	private function appendOmnivoreListingStatusFilterUrl(string $url, ?string $filter = null): string {
		if ($filter === null) {
			$filter = $this->resolveOmnivoreListingStatusFilterFromRequest();
		}

		return $url . '&filter_omnivore_listing_status=' . rawurlencode($filter);
	}

	/**
	 * Persist Omnivore listing label and numeric status on oc_product.
	 */
	private function persistOmnivoreListingStatusForProduct(int $product_id, string $listing_status): void {
		$listing_status = trim($listing_status);
		$listing_status = function_exists('mb_substr')
			? mb_substr($listing_status, 0, 128)
			: substr($listing_status, 0, 128);

		$omnivore_status = $this->omnivoreNumericStatusFromListingLabel($listing_status);

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_listing_status` = '" . $this->db->escape($listing_status) . "', `omnivore_status` = " . $this->sqlOmnivoreStatusValue($omnivore_status) . " WHERE `product_id` = '" . (int)$product_id . "'"
		);
	}

	/**
	 * One-time backfill of omnivore_status from omnivore_listing_status after column add.
	 */
	private function backfillOmnivoreStatusFromListingStatus(): void {
		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_status` = CASE
				WHEN LCASE(TRIM(COALESCE(`omnivore_listing_status`, ''))) IN ('removed', 'remove', 'deleted') THEN 2
				WHEN LCASE(TRIM(COALESCE(`omnivore_listing_status`, ''))) IN ('inactive') OR LCASE(TRIM(COALESCE(`omnivore_listing_status`, ''))) LIKE '%inactive%' THEN 0
				WHEN TRIM(COALESCE(`omnivore_listing_status`, '')) <> '' THEN 1
				ELSE NULL
			END"
		);
	}

	/**
	 * Deletes and re-adds the column_left event so the action route stays correct (install / upgrades).
	 */
	private function registerAdminColumnLeftMenuEvent(): void {
		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode('omnivore_admin_column_left_menu');
		$this->model_setting_event->addEvent([
			'code'        => 'omnivore_admin_column_left_menu',
			'description' => 'Omnivore: Amazon Order sidebar menu',
			'trigger'     => 'admin/view/common/column_left/before',
			'action'      => 'extension/omnivore/common/omnivore_menu.columnLeftBefore',
			'status'      => true,
			'sort_order'  => 1
		]);
	}

	/**
	 * Ensures the sidebar event exists and uses extension/omnivore/common/omnivore_menu (migrates old module path).
	 */
	private function ensureAdminColumnLeftMenuEvent(): void {
		$this->load->model('setting/event');

		$expected = 'extension/omnivore/common/omnivore_menu.columnLeftBefore';
		$row = $this->model_setting_event->getEventByCode('omnivore_admin_column_left_menu');

		if ($row && ($row['action'] ?? '') === $expected) {
			return;
		}

		$this->registerAdminColumnLeftMenuEvent();
	}

	/**
	 * Registers or removes the catalog event that pushes Omnivore when OpenCart order history is added.
	 *
	 * @param array<string, mixed>|null $post Pass request POST after save so config reflects new toggles in the same request.
	 */
	private function ensureCatalogOrderHistoryPushEvent(?array $post = null): void {
		$this->load->model('setting/event');

		if ($post !== null) {
			$module_on = !empty($post['module_omnivore_api_connector_status']);
			$push_on = !empty($post['module_omnivore_api_connector_push_order_history']);
		} else {
			$module_on = (bool)(int)$this->config->get('module_omnivore_api_connector_status');
			$push_on = (bool)(int)$this->config->get('module_omnivore_api_connector_push_order_history');
		}

		$this->model_setting_event->deleteEventByCode('omnivore_catalog_order_history_push');

		if (!$module_on || !$push_on) {
			return;
		}

		$this->model_setting_event->addEvent([
			'code'        => 'omnivore_catalog_order_history_push',
			'description' => 'Omnivore: push marketplace order status when OpenCart order history is added',
			'trigger'     => 'catalog/model/checkout/order.addHistory/after',
			'action'      => 'extension/omnivore/catalog/order_history_sync.index',
			'status'      => true,
			'sort_order'  => 5
		]);
	}

	public function uninstall(): void {
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('omnivore_admin_column_left_menu');
		$this->model_setting_event->deleteEventByCode('omnivore_catalog_order_history_push');

		$this->load->model('setting/setting');

		$this->model_setting_setting->deleteSettingsByCode('module_omnivore_api_connector');
	}

	public function index(): void {
		$this->ensureAdminColumnLeftMenuEvent();
		$this->ensureCatalogOrderHistoryPushEvent();

		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

		$data['module_omnivore_api_connector_api_base_url'] = $this->config->get('module_omnivore_api_connector_api_base_url');
		if ($data['module_omnivore_api_connector_api_base_url'] === null || $data['module_omnivore_api_connector_api_base_url'] === '') {
			$data['module_omnivore_api_connector_api_base_url'] = $this->getOmnivoreDefaultBaseUrl();
		}
		$data['omnivore_default_api_base_url'] = $this->getOmnivoreDefaultBaseUrl();
		$data['module_omnivore_api_connector_client_id'] = $this->config->get('module_omnivore_api_connector_client_id');
		$data['module_omnivore_api_connector_client_secret'] = $this->config->get('module_omnivore_api_connector_client_secret');
		$data['module_omnivore_api_connector_webhook_secret'] = (string)($this->config->get('module_omnivore_api_connector_webhook_secret') ?? '');
		$data['omnivore_order_webhook_url'] = $this->getOmnivoreOrderWebhookUrl();
		$data['module_omnivore_api_connector_retailer_code'] = (string)($this->config->get('module_omnivore_api_connector_retailer_code') ?? '');
		$data['module_omnivore_api_connector_session_cookie'] = (string)($this->config->get('module_omnivore_api_connector_session_cookie') ?? '');
		$data['module_omnivore_api_connector_status'] = $this->config->get('module_omnivore_api_connector_status');
		$data['module_omnivore_api_connector_push_order_history'] = (int)$this->config->get('module_omnivore_api_connector_push_order_history');
		$map = $this->config->get('module_omnivore_api_connector_order_history_status_map');
		if ($map === null || $map === '') {
			$data['module_omnivore_api_connector_order_history_status_map'] = '{}';
		} elseif (is_array($map)) {
			$enc = json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

			$data['module_omnivore_api_connector_order_history_status_map'] = $enc !== false ? $enc : '{}';
		} else {
			$data['module_omnivore_api_connector_order_history_status_map'] = (string)$map;
		}

		$data['entry_order_webhook_url'] = $this->language->get('entry_order_webhook_url');
		$data['help_order_webhook_url'] = $this->language->get('help_order_webhook_url');
		$data['entry_order_webhook_secret'] = $this->language->get('entry_order_webhook_secret');
		$data['help_order_webhook_secret'] = $this->language->get('help_order_webhook_secret');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/module/omnivore_api_connector', $data));
	}

	public function dashboard(): void {
		$this->ensureAdminColumnLeftMenuEvent();

		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->document->setTitle($this->language->get('text_dashboard'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_amazon_order'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_dashboard'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['heading_title'] = $this->language->get('text_dashboard');

		$data['module_omnivore_api_connector_status'] = (int)$this->config->get('module_omnivore_api_connector_status');

		$data = array_merge($data, $this->getApiStatusCardData());
		$data = array_merge($data, $this->getOperationalDashboardData());

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/module/omnivore_api_connector_dashboard', $data));
	}

	/**
	 * Product listing (catalog grid without prescription columns; Omnivore status column).
	 */
	public function products(): void {
		$this->ensureAdminColumnLeftMenuEvent();

		$this->load->language('extension/omnivore/module/omnivore_api_connector');
		$this->load->language('catalog/product');

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('access', 'catalog/product')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));
		}

		$this->document->setTitle($this->language->get('text_product_list_title'));

		$this->ensureOmnivoreProductColumns();

		$url = '';

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_model'])) {
			$url .= '&filter_model=' . urlencode(html_entity_decode($this->request->get['filter_model'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_category_id'])) {
			$url .= '&filter_category_id=' . $this->request->get['filter_category_id'];
		}

		if (isset($this->request->get['filter_manufacturer_id'])) {
			$url .= '&filter_manufacturer_id=' . $this->request->get['filter_manufacturer_id'];
		}

		if (isset($this->request->get['filter_price_from'])) {
			$url .= '&filter_price_from=' . $this->request->get['filter_price_from'];
		}

		if (isset($this->request->get['filter_price_to'])) {
			$url .= '&filter_price_to=' . $this->request->get['filter_price_to'];
		}

		if (isset($this->request->get['filter_quantity_from'])) {
			$url .= '&filter_quantity_from=' . $this->request->get['filter_quantity_from'];
		}

		if (isset($this->request->get['filter_quantity_to'])) {
			$url .= '&filter_quantity_to=' . $this->request->get['filter_quantity_to'];
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		$url = $this->appendOmnivoreListingStatusFilterUrl($url);

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_amazon_order'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_product_list_title'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.products', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['list'] = $this->getListOmnivore();

		$data['filter_name'] = $this->request->get['filter_name'] ?? '';
		$data['filter_model'] = $this->request->get['filter_model'] ?? '';
		$data['filter_category_id'] = $this->request->get['filter_category_id'] ?? '';
		$data['filter_manufacturer_id'] = $this->request->get['filter_manufacturer_id'] ?? '';
		$data['filter_price_from'] = $this->request->get['filter_price_from'] ?? '';
		$data['filter_price_to'] = $this->request->get['filter_price_to'] ?? '';
		$data['filter_quantity_from'] = $this->request->get['filter_quantity_from'] ?? '';
		$data['filter_quantity_to'] = $this->request->get['filter_quantity_to'] ?? '';
		$data['filter_status'] = $this->request->get['filter_status'] ?? '';
		$data['filter_omnivore_listing_status'] = $this->resolveOmnivoreListingStatusFilterFromRequest();
		$data['filter_category'] = '';
		$data['filter_manufacturer'] = '';

		foreach ([
			'entry_omnivore_listing_status',
			'text_omnivore_status_active',
			'text_omnivore_status_inactive',
			'text_omnivore_status_remove',
			'text_omnivore_status_not_listed'
		] as $lang_key) {
			$data[$lang_key] = $this->language->get($lang_key);
		}

		if (!empty($data['filter_category_id'])) {
			$this->load->model('catalog/category');

			$category_info = $this->model_catalog_category->getCategory($data['filter_category_id']);

			$data['filter_category'] = !empty($category_info['name']) ? (!empty($category_info['path']) ? implode(' > ', [$category_info['path'], $category_info['name']]) : $category_info['name']) : '';
		}

		if (!empty($data['filter_manufacturer_id'])) {
			$this->load->model('catalog/manufacturer');

			$manufacturer_info = $this->model_catalog_manufacturer->getManufacturer($data['filter_manufacturer_id']);

			$data['filter_manufacturer'] = !empty($manufacturer_info['name']) ? $manufacturer_info['name'] : '';
		}

		$data['user_token'] = $this->session->data['user_token'];
		$data['heading_title'] = $this->language->get('text_product_list_title');
		$data['button_bulk_import_omnivore'] = $this->language->get('button_bulk_import_omnivore');
		$data['button_bulk_import_omnivore_label'] = $this->language->get('button_bulk_import_omnivore_label');
		$data['button_bulk_update_omnivore'] = $this->language->get('button_bulk_update_omnivore');
		$data['button_bulk_update_omnivore_label'] = $this->language->get('button_bulk_update_omnivore_label');
		$data['text_confirm_bulk_push_all_linked_omnivore'] = $this->language->get('text_confirm_bulk_push_all_linked_omnivore');
		$data['text_omnivore_push_in_progress'] = $this->language->get('text_omnivore_push_in_progress');
		$data['text_omnivore_import_in_progress'] = $this->language->get('text_omnivore_import_in_progress');
		$data['text_omnivore_import_attach_image'] = $this->language->get('text_omnivore_import_attach_image');
		$data['text_omnivore_bulk_push_in_progress'] = $this->language->get('text_omnivore_bulk_push_in_progress');
		$data['text_omnivore_bulk_import_in_progress'] = $this->language->get('text_omnivore_bulk_import_in_progress');
		$data['text_omnivore_bulk_push_progress_counts'] = $this->language->get('text_omnivore_bulk_push_progress_counts');
		$data['text_bulk_import_done'] = $this->language->get('text_bulk_import_done');
		$data['text_bulk_update_omnivore_done'] = $this->language->get('text_bulk_update_omnivore_done');
		$data['text_confirm_clear_omnivore_link'] = $this->language->get('text_confirm_clear_omnivore_link');
		$data['text_confirm_import_omnivore'] = $this->language->get('text_confirm_import_omnivore');
		$data['button_import_omnivore_grid_csv'] = $this->language->get('button_import_omnivore_grid_csv');
		$data['button_import_omnivore_grid_csv_label'] = $this->language->get('button_import_omnivore_grid_csv_label');
		$data['button_import_omnivore_bulk_csv'] = $this->language->get('button_import_omnivore_bulk_csv');
		$data['button_import_omnivore_bulk_csv_label'] = $this->language->get('button_import_omnivore_bulk_csv_label');
		$data['button_omnivore_grid_import_sample'] = $this->language->get('button_omnivore_grid_import_sample');
		$data['button_omnivore_bulk_csv_sample'] = $this->language->get('button_omnivore_bulk_csv_sample');
		$data['text_omnivore_grid_import_help'] = $this->language->get('text_omnivore_grid_import_help');
		$data['text_omnivore_bulk_csv_help'] = $this->language->get('text_omnivore_bulk_csv_help');
		$data['url_omnivore_grid_import_sample'] = $this->url->link(
			'extension/omnivore/module/omnivore_api_connector.downloadOmnivoreGridPriceQuantitySample',
			'user_token=' . $this->session->data['user_token']
		);
		$data['url_omnivore_bulk_csv_sample'] = $this->url->link(
			'extension/omnivore/module/omnivore_api_connector.downloadOmnivoreBulkCsvSample',
			'user_token=' . $this->session->data['user_token']
		);

		foreach ([
			'text_omnivore_grid_import_upload_title',
			'text_omnivore_grid_import_dropzone',
			'text_omnivore_grid_import_dropzone_or',
			'text_omnivore_grid_import_browse',
			'text_omnivore_grid_import_accept',
			'text_omnivore_grid_import_uploading',
			'error_omnivore_grid_import_file_type',
			'error_omnivore_grid_import_file_size',
			'text_omnivore_grid_import_preview_title',
			'text_omnivore_grid_import_preview_intro',
			'text_omnivore_bulk_csv_upload_title',
			'text_omnivore_bulk_csv_preview_title',
			'text_omnivore_bulk_csv_preview_intro',
			'column_import_line',
			'column_import_product',
			'column_import_price_change',
			'column_import_qty_change',
			'column_import_listing_change',
			'column_import_listing_current',
			'column_import_status',
			'text_import_status_apply',
			'text_import_status_will_import',
			'text_import_status_skip',
			'text_import_status_error',
			'button_confirm',
			'button_exit',
			'help_omnivore_btn_bulk_csv_1',
			'help_omnivore_btn_bulk_csv_2',
			'help_omnivore_btn_bulk_csv_3',
			'help_omnivore_btn_push_1',
			'help_omnivore_btn_push_2',
			'help_omnivore_btn_push_3',
			'help_omnivore_btn_checkbox_1',
			'help_omnivore_btn_checkbox_2',
			'help_omnivore_btn_checkbox_3',
			'help_omnivore_btn_details_1',
			'help_omnivore_btn_details_2',
			'help_omnivore_btn_details_3'
		] as $lang_key) {
			$data[$lang_key] = $this->language->get($lang_key);
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/module/omnivore_api_connector_products', $data));
	}

	/**
	 * Omnivore custom Order page wrapper.
	 * Delegates to extension/omnivore/sale/order (that controller sets response output; void methods return null from load->controller).
	 */
	public function orders(): void {
		$this->load->controller('extension/omnivore/sale/order.index');
	}

	/**
	 * Returns the filename glob patterns that identify Omnivore-related log files in storage/logs.
	 *
	 * @return array<int, string>
	 */
	private function getOmnivoreLogPatterns(): array {
		return [
			'omnivore_*.log',
			'webhook_*omnivore*.log'
		];
	}

	/**
	 * Returns true when $filename matches one of the Omnivore log patterns (used to guard download/clear).
	 */
	private function isOmnivoreLogFilename(string $filename): bool {
		if ($filename === '' || strpbrk($filename, "/\\") !== false || strpos($filename, '..') !== false) {
			return false;
		}

		foreach ($this->getOmnivoreLogPatterns() as $pattern) {
			if (fnmatch($pattern, $filename)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Returns the full sorted list of Omnivore log files currently present in DIR_LOGS.
	 *
	 * @return array<int, string> absolute file paths
	 */
	private function listOmnivoreLogFiles(): array {
		$files = [];

		foreach ($this->getOmnivoreLogPatterns() as $pattern) {
			$matches = glob(DIR_LOGS . $pattern);
			if ($matches === false) {
				continue;
			}

			foreach ($matches as $path) {
				$files[$path] = $path;
			}
		}

		ksort($files);

		return array_values($files);
	}

	/**
	 * Sidebar Logs page: lists Omnivore-related log files from storage/logs and lets the user view/download/clear them.
	 */
	public function logs(): void {
		$this->ensureAdminColumnLeftMenuEvent();

		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->document->setTitle($this->language->get('text_logs_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_amazon_order'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_logs_title'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.logs', 'user_token=' . $this->session->data['user_token'])
		];

		if (isset($this->session->data['error'])) {
			$data['error_warning'] = $this->session->data['error'];
			unset($this->session->data['error']);
		} else {
			$data['error_warning'] = '';
		}

		$max_bytes = 3145728; // 3 MB inline preview, matches OpenCart tool/log behaviour.

		$data['logs'] = [];

		foreach ($this->listOmnivoreLogFiles() as $file) {
			$filename = basename($file);
			$size = (int)@filesize($file);
			$error = '';

			if ($size >= $max_bytes) {
				$suffix = ['B', 'KB', 'MB', 'GB', 'TB'];
				$display_size = (float)$size;
				$i = 0;

				while ($display_size / 1024 > 1 && $i < count($suffix) - 1) {
					$display_size /= 1024;
					$i++;
				}

				$error = sprintf(
					$this->language->get('error_logs_size'),
					$filename,
					number_format($display_size, 2) . ' ' . $suffix[$i]
				);
			}

			$output = '';
			$handle = @fopen($file, 'r');

			if ($handle !== false) {
				$output = (string)@fread($handle, $max_bytes);
				@fclose($handle);
			}

			$data['logs'][] = [
				'name'     => $filename,
				'size'     => $size,
				'output'   => $output,
				'download' => $this->url->link('extension/omnivore/module/omnivore_api_connector.logDownload', 'user_token=' . $this->session->data['user_token'] . '&filename=' . urlencode($filename)),
				'clear'    => $this->url->link('extension/omnivore/module/omnivore_api_connector.logClear', 'user_token=' . $this->session->data['user_token'] . '&filename=' . urlencode($filename)),
				'error'    => $error
			];
		}

		$data['heading_title'] = $this->language->get('text_logs_title');
		$data['text_logs_list'] = $this->language->get('text_logs_list');
		$data['text_logs_empty'] = $this->language->get('text_logs_empty');
		$data['text_logs_confirm_clear'] = $this->language->get('text_logs_confirm_clear');
		$data['button_logs_download'] = $this->language->get('button_logs_download');
		$data['button_logs_clear'] = $this->language->get('button_logs_clear');

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/module/omnivore_api_connector_logs', $data));
	}

	public function shipmentQueue(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->document->setTitle($this->language->get('text_shipment_queue_title'));
		$this->load->model('extension/omnivore/sale/api_order');

		$filter_status = (string)($this->request->get['filter_status'] ?? '');
		$page = max(1, (int)($this->request->get['page'] ?? 1));
		$limit = (int)$this->config->get('config_pagination_admin');
		if ($limit < 1) {
			$limit = 20;
		}

		$token = 'user_token=' . $this->session->data['user_token'];
		$list = $this->model_extension_omnivore_sale_api_order->getAmazonShipmentQueue(($page - 1) * $limit, $limit, $filter_status);
		$can_modify = $this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector');

		$data['rows'] = [];
		foreach ($list['rows'] as $row) {
			$queue_id = (int)($row['amazon_shipment_queue_id'] ?? 0);
			$oid = (int)($row['omnivore_order_id'] ?? 0);
			$status = (string)($row['status'] ?? '');

			$data['rows'][] = [
				'queue_id'        => $queue_id,
				'order_number'    => (string)($row['order_number'] ?? ''),
				'order_href'      => $oid > 0 ? $this->url->link('extension/omnivore/sale/order.info', $token . '&omnivore_order_id=' . $oid, true) : '',
				'marketplace'     => (string)($row['marketplace_code'] ?? ''),
				'carrier'         => (string)($row['carrier'] ?? ''),
				'tracking_code'   => (string)($row['tracking_code'] ?? ''),
				'status'          => $status,
				'attempts'        => (int)($row['attempts'] ?? 0),
				'next_attempt_at' => (string)($row['next_attempt_at'] ?? ''),
				'last_error'      => (string)($row['last_error'] ?? ''),
				'date_added'      => (string)($row['date_added'] ?? ''),
				'date_sent'       => (string)($row['date_sent'] ?? ''),
				'can_send'        => $can_modify && $status !== 'sent',
				'send_now'        => $this->url->link('extension/omnivore/module/omnivore_api_connector.shipmentQueueSend', $token . '&queue_id=' . $queue_id, true),
			];
		}

		$status_query = $filter_status !== '' ? '&filter_status=' . urlencode($filter_status) : '';
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $list['total'],
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/omnivore/module/omnivore_api_connector.shipmentQueue', $token . $status_query . '&page={page}', true),
		]);
		$data['results'] = sprintf(
			$this->language->get('text_pagination'),
			$list['total'] ? (($page - 1) * $limit) + 1 : 0,
			min($list['total'], (($page - 1) * $limit) + $limit),
			$list['total'],
			$limit > 0 ? (int)ceil($list['total'] / $limit) : 1
		);

		$data['heading_title'] = $this->language->get('text_shipment_queue_title');
		$data['text_shipment_queue_help'] = $this->language->get('text_shipment_queue_help');
		$data['text_shipment_queue_empty'] = $this->language->get('text_shipment_queue_empty');
		$data['text_confirm_send_now'] = $this->language->get('text_confirm_send_now');
		$data['text_confirm_send_due'] = $this->language->get('text_confirm_send_due');
		$data['button_send_now'] = $this->language->get('button_send_now');
		$data['button_send_due'] = $this->language->get('button_send_due');
		$data['button_filter'] = $this->language->get('button_filter');
		$data['column_order_number'] = $this->language->get('column_shipment_order');
		$data['column_carrier'] = $this->language->get('column_shipment_carrier');
		$data['column_tracking'] = $this->language->get('column_shipment_tracking');
		$data['column_status'] = $this->language->get('column_shipment_status');
		$data['column_attempts'] = $this->language->get('column_shipment_attempts');
		$data['column_next_attempt'] = $this->language->get('column_shipment_next');
		$data['column_error'] = $this->language->get('column_shipment_error');
		$data['column_added'] = $this->language->get('column_shipment_added');
		$data['column_action'] = $this->language->get('column_action');
		$data['filter_status'] = $filter_status;
		$data['filter_action'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.shipmentQueue', $token, true);
		$data['send_due'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.shipmentQueueSendDue', $token, true);
		$data['can_modify'] = $can_modify;
		$data['user_token'] = $this->session->data['user_token'];
		$data['success'] = $this->session->data['success'] ?? '';
		$data['error_warning'] = $this->session->data['error'] ?? '';
		unset($this->session->data['success'], $this->session->data['error']);

		$data['statuses'] = [
			''           => $this->language->get('text_shipment_status_all'),
			'pending'    => $this->language->get('text_shipment_status_pending'),
			'processing' => $this->language->get('text_shipment_status_processing'),
			'sent'       => $this->language->get('text_shipment_status_sent'),
			'failed'     => $this->language->get('text_shipment_status_failed'),
		];

		$data['breadcrumbs'] = [
			[
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/dashboard', $token, true),
			],
			[
				'text' => $this->language->get('text_amazon_order'),
				'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', $token, true),
			],
			[
				'text' => $this->language->get('text_shipment_queue_title'),
				'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.shipmentQueue', $token, true),
			],
		];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/module/omnivore_api_connector_shipment_queue', $data));
	}

	public function shipmentQueueSend(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');
		$redirect = $this->url->link('extension/omnivore/module/omnivore_api_connector.shipmentQueue', 'user_token=' . $this->session->data['user_token'], true);

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->response->redirect($redirect);

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$result = $this->model_extension_omnivore_sale_api_order->sendAmazonShipmentNow(
			(int)($this->request->get['queue_id'] ?? 0),
			$this->amazonShipmentEmailSender()
		);

		$this->session->data[$result['ok'] ? 'success' : 'error'] = (string)$result['message'];
		$this->response->redirect($redirect);
	}

	public function shipmentQueueSendDue(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');
		$redirect = $this->url->link('extension/omnivore/module/omnivore_api_connector.shipmentQueue', 'user_token=' . $this->session->data['user_token'], true);

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->response->redirect($redirect);

			return;
		}

		@set_time_limit(120);
		$this->load->model('extension/omnivore/sale/api_order');
		$result = $this->model_extension_omnivore_sale_api_order->processAmazonShipmentQueue($this->amazonShipmentEmailSender());

		if (!empty($result['locked'])) {
			$this->session->data['error'] = $this->language->get('error_shipment_queue_locked');
		} else {
			$message = sprintf(
				$this->language->get('text_shipment_queue_sent_due'),
				(int)$result['sent'],
				(int)$result['retried'],
				(int)$result['failed']
			);

			if (!empty($result['throttled'])) {
				$this->session->data['error'] = $message . ' ' . $this->language->get('error_shipment_queue_throttled');
			} else {
				$this->session->data['success'] = $message;
			}
		}

		$this->response->redirect($redirect);
	}

	private function amazonShipmentEmailSender(): \Closure {
		$shippit_file = DIR_EXTENSION . 'omnivore/catalog/controller/catalog/shippit.php';

		if (!is_file($shippit_file)) {
			return static function (): bool {
				return false;
			};
		}

		require_once $shippit_file;
		$shippit = new \Opencart\Catalog\Controller\Extension\Omnivore\Catalog\Shippit($this->registry);

		return static function (array $order_row, array $email_payload) use ($shippit): bool {
			return $shippit->sendShippitTrackingEmail($order_row, $email_payload);
		};
	}

	/**
	 * Download a single Omnivore log file (restricted to known Omnivore patterns).
	 */
	public function logDownload(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$filename = isset($this->request->get['filename'])
			? basename(html_entity_decode((string)$this->request->get['filename'], ENT_QUOTES, 'UTF-8'))
			: '';

		if (!$this->isOmnivoreLogFilename($filename)) {
			$this->session->data['error'] = sprintf($this->language->get('error_logs_file'), $filename);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.logs', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$file = DIR_LOGS . $filename;

		if (!is_file($file)) {
			$this->session->data['error'] = sprintf($this->language->get('error_logs_file'), $filename);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.logs', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		if (!filesize($file)) {
			$this->session->data['error'] = sprintf($this->language->get('error_logs_empty'), $filename);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.logs', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$download_name = pathinfo($filename, PATHINFO_FILENAME) . '_' . date('Y-m-d_H-i-s') . '.log';

		$this->response->addHeader('Pragma: public');
		$this->response->addHeader('Expires: 0');
		$this->response->addHeader('Content-Description: File Transfer');
		$this->response->addHeader('Content-Type: application/octet-stream');
		$this->response->addHeader('Content-Disposition: attachment; filename="' . $download_name . '"');
		$this->response->addHeader('Content-Transfer-Encoding: binary');

		$this->response->setOutput((string)file_get_contents($file));
	}

	/**
	 * Clear (truncate) a single Omnivore log file via AJAX (restricted to known Omnivore patterns).
	 */
	public function logClear(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$json['error'] = $this->language->get('error_logs_permission');
		}

		$filename = isset($this->request->get['filename'])
			? basename(html_entity_decode((string)$this->request->get['filename'], ENT_QUOTES, 'UTF-8'))
			: '';

		if (!isset($json['error']) && !$this->isOmnivoreLogFilename($filename)) {
			$json['error'] = sprintf($this->language->get('error_logs_file'), $filename);
		}

		if (!isset($json['error'])) {
			$file = DIR_LOGS . $filename;

			if (!is_file($file)) {
				$json['error'] = sprintf($this->language->get('error_logs_file'), $filename);
			} else {
				$handle = @fopen($file, 'w+');

				if ($handle === false) {
					$json['error'] = sprintf($this->language->get('error_logs_file'), $filename);
				} else {
					@fclose($handle);
					$json['success'] = $this->language->get('text_logs_clear_success');
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Print Created and Pending Retailer Confirmation orders from the current page, or selected orders when ids are passed.
	 * PDFs use omnivore_api_order* tables only.
	 */
	public function printAllNew(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->auditOmnivorePush('order.print_all_new', 'denied', 'Permission denied');
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		if ($retailer === '') {
			$this->auditOmnivorePush('order.print_all_new', 'failed', 'Retailer code is not configured.');
			$this->response->setOutput('<h1>Oops!</h1><p>Omnivore retailer code is not configured.</p>');

			return;
		}

		$print_all_new = !empty($this->request->get['print_all_new']) || !empty($this->request->post['print_all_new']);

		$selected_raw = [];

		if (isset($this->request->post['selected'])) {
			$selected_raw = (array)$this->request->post['selected'];
		} elseif (isset($this->request->get['selected'])) {
			$selected_raw = explode(',', (string)$this->request->get['selected']);
		}

		$selected_ids = [];

		foreach ($selected_raw as $value) {
			$value = trim((string)$value);

			if ($value !== '' && ctype_digit($value)) {
				$selected_ids[(int)$value] = (int)$value;
			}
		}

		$this->load->model('extension/omnivore/sale/api_order');

		if ($print_all_new) {
			if ($selected_ids === []) {
				$this->auditOmnivorePush('order.print_all_new', 'skipped', 'No Created or Pending Retailer Confirmation orders on the current page to print.', [
					'retailer' => $retailer
				]);
				$this->response->setOutput('<h1>Oops!</h1><p>There are no <b>Created</b> or <b>Pending Retailer Confirmation</b> orders on this page to print.</p>');

				return;
			}

			$print_rows = $this->model_extension_omnivore_sale_api_order->getPendingRetailerConfirmationOrdersForPrint($retailer, array_values($selected_ids));

			if ($print_rows === []) {
				$this->auditOmnivorePush('order.print_all_new', 'skipped', 'Current page orders are not Created or Pending Retailer Confirmation.', [
					'retailer' => $retailer,
					'selected' => array_values($selected_ids)
				]);
				$this->response->setOutput('<h1>Oops!</h1><p>None of the orders on this page are <b>Created</b> or <b>Pending Retailer Confirmation</b>.</p>');

				return;
			}
		} elseif ($selected_ids === []) {
			$this->auditOmnivorePush('order.print_all_new', 'skipped', 'No Omnivore orders selected for print.', [
				'retailer' => $retailer
			]);
			$this->response->setOutput('<h1>Oops!</h1><p>Please select at least one Omnivore order to print.</p>');

			return;
		} else {
			$print_rows = $this->model_extension_omnivore_sale_api_order->getOrdersForPrintByIds($retailer, array_values($selected_ids));
		}

		if ($print_rows === []) {
			$existing = $this->model_extension_omnivore_sale_api_order->getExistingOmnivoreOrderIdsForRetailer(
				$retailer,
				array_values($selected_ids)
			);

			if ($existing !== []) {
				$this->auditOmnivorePush('order.print_all_new', 'skipped', 'Selected orders are invoiced or processed and cannot be printed.', [
					'retailer' => $retailer,
					'selected' => array_values($selected_ids)
				]);
				$this->response->setOutput('<h1>Oops!</h1><p>Orders with status <b>invoiced</b> or <b>processed</b> cannot be printed. Please select other orders.</p>');
			} else {
				$this->auditOmnivorePush('order.print_all_new', 'skipped', 'Selected Omnivore orders were not found in local cache.', [
					'retailer' => $retailer,
					'selected' => array_values($selected_ids)
				]);
				$this->response->setOutput('<h1>Oops!</h1><p>None of the selected orders were found in the Omnivore cache for this retailer.</p>');
			}

			return;
		}

		$omnivore_order_ids = [];

		foreach ($print_rows as $row) {
			$oid = (int)($row['omnivore_order_id'] ?? 0);
			if ($oid > 0) {
				$omnivore_order_ids[$oid] = $oid;
			}
		}

		if ($omnivore_order_ids === []) {
			$this->auditOmnivorePush('order.print_all_new', 'failed', 'No valid Omnivore order ids for selected rows.', [
				'retailer' => $retailer
			]);
			$this->response->setOutput('<h1>Oops!</h1><p>No valid Omnivore order ids were found for the selected orders.</p>');

			return;
		}

		$generated_files = [];

		foreach ($omnivore_order_ids as $omnivore_order_id) {
			foreach ($this->generateOmnivoreOrderPrintFiles($retailer, (int)$omnivore_order_id) as $file) {
				$generated_files[] = $file;
			}
		}

		if ($generated_files === []) {
			$this->auditOmnivorePush('order.print_all_new', 'failed', 'No printable files were generated.', [
				'retailer'    => $retailer,
				'order_count' => count($omnivore_order_ids)
			]);
			$this->response->setOutput('<h1>Oops!</h1><p>No printable files were generated for the selected Omnivore orders.</p>');

			return;
		}

		$merged = $this->model_extension_omnivore_orders->consolidatePDF($generated_files);
		$this->model_extension_omnivore_sale_api_order->markOrdersAsInvoiced($retailer, array_values($omnivore_order_ids));
		foreach ($omnivore_order_ids as $omnivore_order_id) {
			$this->model_extension_omnivore_sale_api_order->addOrderHistory(
				$retailer,
				(int)$omnivore_order_id,
				0,
				'invoiced',
				0,
				'Status auto-updated to invoiced after print.',
				(int)$this->user->getId()
			);
		}

		$this->auditOmnivorePush('order.print_all_new', 'success', 'Generated invoice/pick PDFs and marked orders as invoiced.', [
			'retailer'        => $retailer,
			'order_count'     => count($omnivore_order_ids),
			'pdf_file_count'  => count($generated_files),
			'merged_filename' => basename((string)$merged)
		]);

		$this->streamPdfOutput(DIR_APPLICATION . 'output/', basename((string)$merged));
	}

	/**
	 * Regenerate and stream merged picking slip + invoice PDF (same as print, without status change).
	 */
	public function reprintInvoice(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		$this->load->language('extension/omnivore/sale/order');

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		if ($retailer === '') {
			$this->response->setOutput('<h1>Oops!</h1><p>Omnivore retailer code is not configured.</p>');

			return;
		}

		$omnivore_order_id = (int)($this->request->get['omnivore_order_id'] ?? 0);
		if ($omnivore_order_id < 1) {
			$this->response->setOutput('<h1>Oops!</h1><p>Invalid Omnivore order.</p>');

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$order = $this->model_extension_omnivore_sale_api_order->getOrderByRetailerAndId($retailer, $omnivore_order_id);
		if ($order === []) {
			$this->response->setOutput('<h1>Oops!</h1><p>That Omnivore order was not found in the local cache.</p>');

			return;
		}

		$status = strtolower(trim(str_replace(['_', ' '], '-', (string)($order['status'] ?? ''))));
		if ($status === 'invoice') {
			$status = 'invoiced';
		}

		if (!in_array($status, $this->model_extension_omnivore_sale_api_order->getReprintableOrderStatuses(), true)) {
			$this->response->setOutput('<h1>Oops!</h1><p>Reprint is only available for orders with status <b>invoiced</b>, <b>processed</b>, <b>pending-shipped</b>, or <b>shipped</b>.</p>');

			return;
		}

		$merged = $this->buildMergedReprintPdf($retailer, [$omnivore_order_id]);
		if ($merged === '') {
			$this->auditOmnivorePush('order.reprint', 'failed', 'No printable files were generated for reprint.', [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->setOutput('<h1>Oops!</h1><p>Could not generate invoice and picking slip for this order.</p>');

			return;
		}

		$this->auditOmnivorePush('order.reprint', 'success', 'Regenerated merged invoice/pick PDF for reprint.', [
			'retailer'          => $retailer,
			'omnivore_order_id' => $omnivore_order_id,
			'merged_filename'   => basename($merged)
		]);

		$this->streamPdfOutput(DIR_APPLICATION . 'output/', basename($merged));
	}

	/**
	 * Reprint merged picking slip + invoice PDFs for selected Omnivore orders (no status change).
	 */
	public function reprintSelected(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		$this->load->language('extension/omnivore/sale/order');

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->auditOmnivorePush('order.reprint_selected', 'denied', 'Permission denied');
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		if ($retailer === '') {
			$this->auditOmnivorePush('order.reprint_selected', 'failed', 'Retailer code is not configured.');
			$this->response->setOutput('<h1>Oops!</h1><p>Omnivore retailer code is not configured.</p>');

			return;
		}

		$selected_raw = [];

		if (isset($this->request->post['selected'])) {
			$selected_raw = (array)$this->request->post['selected'];
		} elseif (isset($this->request->get['selected'])) {
			$selected_raw = explode(',', (string)$this->request->get['selected']);
		}

		$selected_ids = [];

		foreach ($selected_raw as $value) {
			$value = trim((string)$value);

			if ($value !== '' && ctype_digit($value)) {
				$selected_ids[(int)$value] = (int)$value;
			}
		}

		if ($selected_ids === []) {
			$this->auditOmnivorePush('order.reprint_selected', 'skipped', 'No Omnivore orders selected for reprint.', [
				'retailer' => $retailer
			]);
			$this->response->setOutput('<h1>Oops!</h1><p>Please select at least one Omnivore order to reprint.</p>');

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$reprint_rows = $this->model_extension_omnivore_sale_api_order->getOrdersForReprintByIds($retailer, array_values($selected_ids));

		if ($reprint_rows === []) {
			$existing = $this->model_extension_omnivore_sale_api_order->getExistingOmnivoreOrderIdsForRetailer(
				$retailer,
				array_values($selected_ids)
			);

			if ($existing !== []) {
				$this->auditOmnivorePush('order.reprint_selected', 'skipped', 'Selected orders are not in a reprintable status.', [
					'retailer' => $retailer,
					'selected' => array_values($selected_ids)
				]);
				$this->response->setOutput('<h1>Oops!</h1><p>Only orders with status <b>invoiced</b>, <b>processed</b>, <b>pending-shipped</b>, or <b>shipped</b> can be reprinted. Please select other orders.</p>');
			} else {
				$this->auditOmnivorePush('order.reprint_selected', 'skipped', 'Selected Omnivore orders were not found in local cache.', [
					'retailer' => $retailer,
					'selected' => array_values($selected_ids)
				]);
				$this->response->setOutput('<h1>Oops!</h1><p>None of the selected orders were found in the Omnivore cache for this retailer.</p>');
			}

			return;
		}

		$omnivore_order_ids = [];

		foreach ($reprint_rows as $row) {
			$oid = (int)($row['omnivore_order_id'] ?? 0);
			if ($oid > 0) {
				$omnivore_order_ids[$oid] = $oid;
			}
		}

		if ($omnivore_order_ids === []) {
			$this->auditOmnivorePush('order.reprint_selected', 'failed', 'No valid Omnivore order ids for selected rows.', [
				'retailer' => $retailer
			]);
			$this->response->setOutput('<h1>Oops!</h1><p>No valid Omnivore order ids were found for the selected orders.</p>');

			return;
		}

		$merged = $this->buildMergedReprintPdf($retailer, array_values($omnivore_order_ids));
		if ($merged === '') {
			$this->auditOmnivorePush('order.reprint_selected', 'failed', 'No printable files were generated.', [
				'retailer'    => $retailer,
				'order_count' => count($omnivore_order_ids)
			]);
			$this->response->setOutput('<h1>Oops!</h1><p>No printable files were generated for the selected Omnivore orders.</p>');

			return;
		}

		$this->auditOmnivorePush('order.reprint_selected', 'success', 'Regenerated merged invoice/pick PDFs for reprint.', [
			'retailer'        => $retailer,
			'order_count'     => count($omnivore_order_ids),
			'merged_filename' => basename($merged)
		]);

		$this->streamPdfOutput(DIR_APPLICATION . 'output/', basename($merged));
	}

	/**
	 * Re-open the most recent Omnivore invoice/picking PDF from this session.
	 */
	public function getLastPrinted(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		$this->load->language('extension/omnivore/sale/order');

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$output_dir = DIR_APPLICATION . 'output/';
		$filename = basename((string)($this->session->data['omnivore_last_printed_file'] ?? ''));
		$fullpath = $filename !== '' ? $output_dir . $filename : '';

		if ($filename === '' || !is_file($fullpath) || filesize($fullpath) === 0) {
			$filename = $this->findNewestPrintFile($output_dir);
		}

		if ($filename === '') {
			$this->response->setOutput('<h1>Oops!</h1><p>' . $this->language->get('error_last_printed_none') . '</p>');

			return;
		}

		$this->streamPdfOutput($output_dir, $filename);
	}

	/**
	 * @param array<int> $omnivore_order_ids
	 */
	private function buildMergedReprintPdf(string $retailer, array $omnivore_order_ids): string {
		$generated_files = [];

		foreach ($omnivore_order_ids as $omnivore_order_id) {
			foreach ($this->generateOmnivoreOrderPrintFiles($retailer, (int)$omnivore_order_id) as $file) {
				$generated_files[] = $file;
			}
		}

		if ($generated_files === []) {
			return '';
		}

		$this->load->model('extension/omnivore/orders');

		return (string)$this->model_extension_omnivore_orders->consolidatePDF($generated_files);
	}

	/**
	 * @return array<int, string> Absolute paths to generated PDFs (pick slip, then invoice).
	 */
	private function generateOmnivoreOrderPrintFiles(string $retailer, int $omnivore_order_id): array {
		$this->load->model('extension/omnivore/orders');
		$this->model_extension_omnivore_orders->resetNumPrintsByOmnivore($retailer, $omnivore_order_id);

		$generated_files = [];

		$pick_slip = $this->model_extension_omnivore_orders->generatePickSlipFromOmnivore($retailer, $omnivore_order_id);
		if ($pick_slip && file_exists($pick_slip)) {
			$generated_files[] = $pick_slip;
		}

		$invoice = $this->model_extension_omnivore_orders->generateInvoiceFromOmnivore($retailer, $omnivore_order_id);
		if ($invoice && file_exists($invoice)) {
			$generated_files[] = $invoice;
		}

		$this->model_extension_omnivore_orders->incrementNumPrintsByOmnivore($retailer, $omnivore_order_id);

		return $generated_files;
	}

	/**
	 * POST target for adding a row to the local Omnivore order history cache.
	 * Delegates to extension/omnivore/sale/order.addHistory.
	 */
	public function orderAddHistory(): void {
		$this->load->controller('extension/omnivore/sale/order.addHistory');
	}

	public function orderSaveOmnivoreAddress(): void {
		$this->load->controller('extension/omnivore/sale/order.saveOmnivoreAddress');
	}

	/**
	 * Legacy route: Omnivore-only processed flow (same as extension/omnivore/sale/order.markProcessedOmnivore).
	 */
	public function markProcessedOmnivoreOrder(): void {
		$this->load->controller('extension/omnivore/sale/order.markProcessedOmnivore');
	}

	/**
	 * Ensures the Amazon Order sidebar menu event is registered (for Omnivore admin pages loaded outside this controller).
	 */
	public function ensureAdminMenu(): void {
		$this->ensureAdminColumnLeftMenuEvent();
	}

	/**
	 * Pulls orders from Omnivore orders/list (paginated) and inserts new rows into oc_omnivore_api_order.
	 * Existing cached orders are skipped (no upsert). Paginates until the API returns no rows.
	 */
	public function syncOmnivoreOrders(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->auditOmnivorePush('order.sync', 'denied', 'Permission denied');
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();
		$this->model_extension_omnivore_sale_api_order->backfillInventoryDeductionFromExistingOrders();

		$omnivore = $this->createOmnivoreClient();
		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($omnivore === null || $retailer === '') {
			$this->session->data['error'] = $this->language->get('error_omnivore_order_sync_credentials');
			$this->auditOmnivorePush('order.sync', 'failed', (string)$this->session->data['error'], [
				'retailer' => $retailer
			]);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$offset = 0;
		$synced = 0;
		$inventory_lines = 0;
		$unmatched_skus = [];

		do {
			$body = $omnivore->listOrders($retailer, [
				'offset' => $offset,
				'sort'   => 'id',
				'order'  => 'desc'
			]);

			if ($body === false) {
				$this->session->data['error'] = $this->language->get('error_omnivore_order_sync_api') . ' ' . $this->formatOmnivoreClientErrorMessage($omnivore);
				$this->auditOmnivorePush('order.sync', 'failed', (string)$this->session->data['error'], [
					'retailer'      => $retailer,
					'offset'        => $offset,
					'synced_so_far' => $synced
				]);
				$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'], true));

				return;
			}

			$list = $this->extractOmnivoreOrdersArrayFromListResponse($body);

			$page_ids = [];
			foreach ($list as $row) {
				if (!is_array($row)) {
					continue;
				}

				$oid = (int)($row['id'] ?? 0);
				if ($oid > 0) {
					$page_ids[] = $oid;
				}
			}

			$existing = $this->model_extension_omnivore_sale_api_order->getExistingOmnivoreOrderIdsForRetailer($retailer, $page_ids);

			foreach ($list as $row) {
				if (!is_array($row)) {
					continue;
				}

				$oid = (int)($row['id'] ?? 0);
				if ($oid < 1 || isset($existing[$oid])) {
					continue;
				}

				if ($this->model_extension_omnivore_sale_api_order->upsertFromApiOrder($retailer, $row)) {
					$synced++;
					$inv = $this->model_extension_omnivore_sale_api_order->subtractLocalInventoryForNewOrder($retailer, $row);
					$inventory_lines += (int)($inv['updated'] ?? 0);
					foreach ($inv['unmatched'] ?? [] as $sku) {
						$sku = trim((string)$sku);
						if ($sku !== '') {
							$unmatched_skus[$sku] = true;
						}
					}
				}
			}

			$count = count($list);
			$offset += $count;
		} while ($count > 0);

		$this->touchLastOrderSync();
		$this->session->data['success'] = sprintf($this->language->get('text_omnivore_order_sync_done'), $synced);
		if ($inventory_lines > 0) {
			$this->session->data['success'] .= ' ' . sprintf($this->language->get('text_omnivore_order_sync_inventory'), $inventory_lines);
		}
		if ($unmatched_skus !== []) {
			$this->session->data['success'] .= ' ' . sprintf(
				$this->language->get('text_omnivore_order_sync_inventory_unmatched'),
				implode(', ', array_keys($unmatched_skus))
			);
		}

		$this->auditOmnivorePush('order.sync', 'success', (string)$this->session->data['success'], [
			'retailer'        => $retailer,
			'synced'          => $synced,
			'inventory_lines' => $inventory_lines,
			'unmatched_skus'  => array_keys($unmatched_skus)
		]);

		$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'], true));
	}

	/**
	 * Inserts demo rows into oc_omnivore_api_order for the configured retailer (no API call).
	 */
	public function sampleOmnivoreOrders(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$this->auditOmnivorePush('order.sample', 'denied', 'Permission denied');
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$this->session->data['error'] = $this->language->get('error_omnivore_sample_retailer_required');
			$this->auditOmnivorePush('order.sample', 'failed', (string)$this->session->data['error']);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$n = $this->model_extension_omnivore_sale_api_order->seedSampleRows($retailer);

		$this->session->data['success'] = sprintf($this->language->get('text_omnivore_order_sample_done'), $n, $retailer);
		$this->auditOmnivorePush('order.sample', 'success', (string)$this->session->data['success'], [
			'retailer' => $retailer,
			'inserted' => (int)$n
		]);
		$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'], true));
	}

	/**
	 * @param array<string, mixed> $body
	 *
	 * @return array<int, mixed>
	 */
	private function extractOmnivoreOrdersArrayFromListResponse(array $body): array {
		if (!empty($body['orders']) && is_array($body['orders'])) {
			return $body['orders'];
		}

		if (!empty($body['data']['orders']) && is_array($body['data']['orders'])) {
			return $body['data']['orders'];
		}

		return [];
	}

	private function findNewestPrintFile(string $output_dir): string {
		if (!is_dir($output_dir)) {
			return '';
		}

		$newest = '';
		$newest_mtime = 0;

		foreach (scandir($output_dir) ?: [] as $file) {
			if (!preg_match('/^invoice-picking-\d+(?:-original)?\.pdf$/', $file)) {
				continue;
			}

			$path = $output_dir . $file;
			$mtime = filemtime($path);

			if ($mtime !== false && $mtime >= $newest_mtime && is_file($path) && filesize($path) > 0) {
				$newest_mtime = $mtime;
				$newest = $file;
			}
		}

		return $newest;
	}

	private function streamPdfOutput(string $path, string $filename): void {
		$filename = basename($filename);

		if ($filename !== '' && is_file($path . $filename)) {
			$this->session->data['omnivore_last_printed_file'] = $filename;
		}

		$fullpath = $path . $filename;

		if (!is_file($fullpath) || !is_readable($fullpath) || filesize($fullpath) === 0) {
			$this->response->setOutput('PDF file is unavailable.');

			return;
		}

		if (ob_get_length()) {
			ob_end_clean();
		}

		header('Content-Type: application/pdf');
		header('Content-Disposition: inline; filename="' . $filename . '"');
		header('Content-Length: ' . filesize($fullpath));
		readfile($fullpath);
		exit;
	}

	private function touchLastOrderSync(): void {
		$code = 'module_omnivore_api_connector';
		$store_id = (int)$this->config->get('config_store_id');
		$now_str = (string)time();
		$key = 'module_omnivore_api_connector_last_order_sync';

		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '" . (int)$store_id . "' AND `code` = '" . $this->db->escape($code) . "' AND `key` = '" . $this->db->escape($key) . "'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '" . (int)$store_id . "', `code` = '" . $this->db->escape($code) . "', `key` = '" . $this->db->escape($key) . "', `value` = '" . $this->db->escape($now_str) . "', `serialized` = '0'");
	}

	private function formatOmnivoreClientErrorMessage(\Opencart\System\Library\Extension\Omnivore\OmnivoreV2 $omnivore): string {
		$e = $omnivore->getError();
		$parts = [];

		if (!empty($e['message'])) {
			$parts[] = (string)$e['message'];
		}

		if (!empty($e['http_code'])) {
			$parts[] = 'HTTP ' . (string)$e['http_code'];
		}

		if (!empty($e['raw_response']) && is_string($e['raw_response'])) {
			$parts[] = substr($e['raw_response'], 0, 500);
		} elseif (!empty($e['response']) && is_array($e['response'])) {
			$enc = json_encode($e['response'], JSON_UNESCAPED_UNICODE);

			if (is_string($enc) && $enc !== '') {
				$parts[] = substr($enc, 0, 500);
			}
		}

		return $parts === [] ? '' : ('(' . implode(' — ', $parts) . ')');
	}

	/**
	 * AJAX partial for Omnivore product grid (filters, sort, pagination).
	 */
	public function productList(): void {
		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('access', 'catalog/product')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));
		}

		$this->ensureOmnivoreProductColumns();

		$this->response->setOutput($this->getListOmnivore());
	}

	/**
	 * Stores selected product IDs for the Omnivore products grid in session.
	 * Used to persist checkbox selection across pagination/filtering (AJAX).
	 */
	public function saveSelectedProductIds(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('access', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$ids = isset($this->session->data['selected_product']) && is_array($this->session->data['selected_product'])
			? $this->session->data['selected_product']
			: [];

		$normalized_ids = [];
		foreach ($ids as $v) {
			$id = (int)$v;
			if ($id > 0) {
				$normalized_ids[$id] = $id;
			}
		}

		$ids = $normalized_ids;

		$product_id = (int)($this->request->post['product_id'] ?? 0);
		$checked = (string)($this->request->post['checked'] ?? '');

		// Preferred behavior: update one toggled checkbox at a time.
		if ($product_id > 0 && $checked !== '') {
			$is_checked = in_array(strtolower($checked), ['1', 'true', 'yes', 'on'], true);

			if ($is_checked) {
				$ids[$product_id] = $product_id;
			} else {
				unset($ids[$product_id]);
			}
		} else {
			// Backward-compatible fallback: accept complete selected[] payload.
			$raw = $this->request->post['selected'] ?? [];
			if (!is_array($raw)) {
				$raw = [];
			}

			$ids = [];
			foreach ($raw as $v) {
				$id = (int)$v;
				if ($id > 0) {
					$ids[$id] = $id;
				}
			}
		}

		// Keep it bounded to avoid session bloat.
		$ids = array_values($ids);
		if (count($ids) > 2000) {
			$ids = array_slice($ids, 0, 2000);
		}

		$this->session->data['selected_product'] = $ids;

		$json['success'] = true;
		$json['count'] = count($ids);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Returns selected products from session['selected_product'] for popup confirmation.
	 */
	public function getSelectedProducts(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (
			!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'catalog/product')
		) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$ids = isset($this->session->data['selected_product']) && is_array($this->session->data['selected_product'])
			? $this->session->data['selected_product']
			: [];

		$normalized = [];
		foreach ($ids as $value) {
			$product_id = (int)$value;
			if ($product_id > 0) {
				$normalized[$product_id] = $product_id;
			}
		}

		$product_ids = array_values($normalized);

		if ($product_ids === []) {
			$json['products'] = [];
			$json['count'] = 0;
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->load->model('catalog/product');

		$products = [];
		foreach ($product_ids as $product_id) {
			$product = $this->model_catalog_product->getProduct($product_id);

			if (!$product) {
				continue;
			}

			$products[] = [
				'product_id' => (int)$product_id,
				'name'       => (string)($product['name'] ?? ''),
				'model'      => (string)($product['model'] ?? '')
			];
		}

		$json['products'] = $products;
		$json['count'] = count($products);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Inline grid: update oc_product.omnivore_price (ex-tax) for an Omnivore-linked product.
	 */
	public function saveOmnivoreGridPrice(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$product_id = (int)($this->request->post['product_id'] ?? 0);
		$raw_price = str_replace(',', '.', trim((string)($this->request->post['price'] ?? '')));

		if ($product_id < 1) {
			$json['error'] = $this->language->get('error_omnivore_price_product');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if ($raw_price === '' || !is_numeric($raw_price)) {
			$json['error'] = $this->language->get('error_omnivore_price_invalid');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$price = (float)$raw_price;

		if ($price < 0 || $price > 999999999999.9999) {
			$json['error'] = $this->language->get('error_omnivore_price_invalid');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$this->load->model('catalog/product');
		$product = $this->model_catalog_product->getProduct($product_id);

		if (!$product) {
			$json['error'] = $this->language->get('error_omnivore_price_product');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if ((int)($product['omnivore_product_id'] ?? 0) < 1) {
			$json['error'] = $this->language->get('error_omnivore_price_not_linked');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if ($this->isOmnivoreProductRemoved($product)) {
			$json['error'] = $this->language->get('error_omnivore_removed_not_editable');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_price` = '" . (float)$price . "' WHERE `product_id` = '" . (int)$product_id . "'"
		);

		$this->markOmnivoreProductPendingSync($product_id);
		$product = $this->model_catalog_product->getProduct($product_id);

		$json['success'] = $this->language->get('text_omnivore_price_saved');
		$json['omnivore_price_formatted'] = $this->currency->format($price, $this->config->get('config_currency'));
		$trimmed = rtrim(rtrim(sprintf('%.4f', $price), '0'), '.');

		if ($trimmed === '') {
			$trimmed = '0';
		}

		$json['omnivore_price_value'] = $trimmed;
		$json = array_merge($json, $this->omnivoreSyncJsonFieldsForProductRow($product));

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Inline grid: update oc_product.omnivore_quantity for a product.
	 */
	public function saveOmnivoreGridQuantity(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$product_id = (int)($this->request->post['product_id'] ?? 0);
		$raw_quantity = trim((string)($this->request->post['quantity'] ?? ''));

		if ($product_id < 1) {
			$json['error'] = $this->language->get('error_omnivore_quantity_product');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if ($raw_quantity === '' || !preg_match('/^-?\d+$/', $raw_quantity)) {
			$json['error'] = $this->language->get('error_omnivore_quantity_invalid');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$quantity = (int)$raw_quantity;

		if ($quantity < 0 || $quantity > 999999999) {
			$json['error'] = $this->language->get('error_omnivore_quantity_invalid');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$this->load->model('catalog/product');
		$product = $this->model_catalog_product->getProduct($product_id);

		if (!$product) {
			$json['error'] = $this->language->get('error_omnivore_quantity_product');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if ((int)($product['omnivore_product_id'] ?? 0) < 1) {
			$json['error'] = $this->language->get('error_omnivore_quantity_not_linked');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if ($this->isOmnivoreProductRemoved($product)) {
			$json['error'] = $this->language->get('error_omnivore_removed_not_editable');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_quantity` = '" . (int)$quantity . "' WHERE `product_id` = '" . (int)$product_id . "'"
		);

		$this->markOmnivoreProductPendingSync($product_id);
		$product = $this->model_catalog_product->getProduct($product_id);

		$json['success'] = $this->language->get('text_omnivore_quantity_saved');
		$json['omnivore_quantity'] = $quantity;
		$json['omnivore_quantity_value'] = (string)$quantity;
		$json['omnivore_quantity_badge_class'] = $this->omnivoreQuantityBadgeClass($quantity);
		$json = array_merge($json, $this->omnivoreSyncJsonFieldsForProductRow($product));

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Inline grid: update oc_product.omnivore_status (0=inactive, 1=active, 2=remove).
	 */
	public function saveOmnivoreGridStatus(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$product_id = (int)($this->request->post['product_id'] ?? 0);
		$raw_status = trim((string)($this->request->post['status'] ?? ''));

		if ($product_id < 1) {
			$json['error'] = $this->language->get('error_omnivore_status_product');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$omnivore_status = null;

		if ($raw_status !== '') {
			if (!preg_match('/^[01]$/', $raw_status)) {
				$json['error'] = $this->language->get('error_omnivore_status_invalid');
				$this->response->setOutput(json_encode($json));

				return;
			}

			$omnivore_status = (int)$raw_status;
		}

		$this->ensureOmnivoreProductColumns();

		$this->load->model('catalog/product');
		$product = $this->model_catalog_product->getProduct($product_id);

		if (!$product) {
			$json['error'] = $this->language->get('error_omnivore_status_product');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if ((int)($product['omnivore_product_id'] ?? 0) < 1) {
			$json['error'] = $this->language->get('error_omnivore_status_not_linked');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if ($this->isOmnivoreProductRemoved($product)) {
			$json['error'] = $this->language->get('error_omnivore_removed_not_editable');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->persistOmnivoreNumericStatusForProduct($product_id, $omnivore_status);

		$resolved = $this->resolveOmnivoreStatusForProductRow([
			'omnivore_status'         => $omnivore_status,
			'omnivore_listing_status' => $omnivore_status === null ? '' : $this->omnivoreListingLabelFromNumericStatus($omnivore_status)
		]);

		$json['success'] = $this->language->get('text_omnivore_status_saved');
		$json['omnivore_status'] = $resolved['status'];
		$json['omnivore_status_value'] = $resolved['edit_value'];
		$json['omnivore_status_label'] = $resolved['label'];
		$json['omnivore_status_badge_class'] = $resolved['badge_class'];
		$json['omnivore_listing_status'] = $resolved['label'];

		$this->markOmnivoreProductPendingSync($product_id);
		$product = $this->model_catalog_product->getProduct($product_id);
		$json = array_merge($json, $this->omnivoreSyncJsonFieldsForProductRow($product));

		$this->response->setOutput(json_encode($json));
	}

	private function omnivoreQuantityBadgeClass(int $quantity): string {
		if ($quantity <= 0) {
			return 'bg-warning';
		}

		if ($quantity <= 5) {
			return 'bg-danger';
		}

		return 'bg-success';
	}

	/**
	 * Upload CSV/Excel and return a preview of omnivore_price / omnivore_quantity changes (stored in session until confirm).
	 */
	public function previewOmnivoreGridPriceQuantityImport(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (empty($this->request->files['import_file']['tmp_name']) || !is_uploaded_file($this->request->files['import_file']['tmp_name'])) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_file');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$upload = $this->request->files['import_file'];
		$size = (int)($upload['size'] ?? 0);

		if ($size < 1 || $size > 5242880) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_file_size');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$original_name = (string)($upload['name'] ?? 'import.csv');
		$ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

		if (!in_array($ext, ['csv', 'txt', 'tsv', 'xlsx', 'xls', 'ods'], true)) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_file_type');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$parsed = $this->parseOmnivoreGridPriceQuantitySpreadsheet((string)$upload['tmp_name'], $ext);

		if (!empty($parsed['error'])) {
			$json['error'] = (string)$parsed['error'];
			$this->response->setOutput(json_encode($json));

			return;
		}

		$preview = $this->buildOmnivoreGridPriceQuantityImportPreview(
			$parsed['rows'],
			$parsed['has_price_column'],
			$parsed['has_quantity_column'],
			$parsed['has_status_column']
		);

		if ($preview['display_rows'] === []) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_empty');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$token = '';

		if ($preview['apply_count'] > 0) {
			$token = bin2hex(random_bytes(16));

			$this->session->data['omnivore_grid_pq_import'] = [
				'token'      => $token,
				'items'      => $preview['apply_items'],
				'created_at' => time()
			];
		} else {
			unset($this->session->data['omnivore_grid_pq_import']);
		}

		$json['success'] = sprintf(
			$this->language->get('text_omnivore_grid_import_preview_summary'),
			(int)$preview['apply_count'],
			(int)$preview['skip_count'],
			(int)$preview['error_count']
		);
		$json['import_token'] = $token;
		$json['apply_count'] = (int)$preview['apply_count'];
		$json['skip_count'] = (int)$preview['skip_count'];
		$json['error_count'] = (int)$preview['error_count'];
		$json['preview_rows'] = $preview['display_rows'];
		$json['has_price_column'] = (bool)$parsed['has_price_column'];
		$json['has_quantity_column'] = (bool)$parsed['has_quantity_column'];
		$json['has_status_column'] = (bool)$parsed['has_status_column'];

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Apply omnivore_price / omnivore_quantity / omnivore_status updates from a confirmed preview session.
	 */
	public function applyOmnivoreGridPriceQuantityImport(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$token = trim((string)($this->request->post['import_token'] ?? ''));
		$stored = $this->session->data['omnivore_grid_pq_import'] ?? null;

		if ($token === '' || !is_array($stored) || ($stored['token'] ?? '') !== $token) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_expired');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$created = (int)($stored['created_at'] ?? 0);

		if ($created < 1 || (time() - $created) > 3600) {
			unset($this->session->data['omnivore_grid_pq_import']);
			$json['error'] = $this->language->get('error_omnivore_grid_import_expired');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$items = $stored['items'] ?? [];

		if (!is_array($items) || $items === []) {
			unset($this->session->data['omnivore_grid_pq_import']);
			$json['error'] = $this->language->get('error_omnivore_grid_import_empty');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$updated = 0;
		$failed = 0;

		foreach ($items as $item) {
			if (!is_array($item)) {
				continue;
			}

			$product_id = (int)($item['product_id'] ?? 0);

			if ($product_id < 1) {
				$failed++;

				continue;
			}

			$sets = [];

			if (!empty($item['update_price'])) {
				$sets[] = "`omnivore_price` = '" . (float)($item['omnivore_price'] ?? 0) . "'";
			}

			if (!empty($item['update_quantity'])) {
				$sets[] = "`omnivore_quantity` = '" . (int)($item['omnivore_quantity'] ?? 0) . "'";
			}

			if (!empty($item['update_status'])) {
				$new_status = (int)($item['omnivore_status'] ?? 0);
				$sets[] = "`omnivore_status` = '" . $new_status . "'";
				$sets[] = "`omnivore_listing_status` = '" . $this->db->escape($this->omnivoreListingLabelFromNumericStatus($new_status)) . "'";
			}

			if ($sets === []) {
				continue;
			}

			$this->db->query(
				"UPDATE `" . DB_PREFIX . "product` SET " . implode(', ', $sets) . ", `omnivore_synced` = '0' WHERE `product_id` = '" . $product_id . "' AND `omnivore_product_id` > '0'"
			);
			$updated++;
		}

		unset($this->session->data['omnivore_grid_pq_import']);

		$json['success'] = sprintf($this->language->get('text_omnivore_grid_import_applied'), $updated, $failed);
		$json['updated'] = $updated;
		$json['failed'] = $failed;

		$this->auditOmnivorePush('product.grid_import', $failed === 0 ? 'success' : 'partial', (string)$json['success'], [
			'updated' => $updated,
			'failed'  => $failed
		]);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Sample CSV template for omnivore price/qty grid import.
	 */
	public function downloadOmnivoreGridPriceQuantitySample(): void {
		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$lines = [
			'product_id,model,omnivore_price,omnivore_quantity,omnivore_status',
			'42,SKU-EXAMPLE-001,19.95,25,active',
			',SKU-EXAMPLE-002,12.50,10,inactive'
		];
		$csv = implode("\n", $lines) . "\n";

		$this->response->addHeader('Content-Type: text/csv; charset=UTF-8');
		$this->response->addHeader('Content-Disposition: attachment; filename="omnivore-price-quantity-sample.csv"');
		$this->response->addHeader('Content-Length: ' . strlen($csv));
		$this->response->setOutput($csv);
	}

	/**
	 * Upload CSV/Excel of product_id / model rows and return a preview of products to list in Omnivore.
	 */
	public function previewOmnivoreBulkCsvImport(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (empty($this->request->files['import_file']['tmp_name']) || !is_uploaded_file($this->request->files['import_file']['tmp_name'])) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_file');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$upload = $this->request->files['import_file'];
		$size = (int)($upload['size'] ?? 0);

		if ($size < 1 || $size > 5242880) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_file_size');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$original_name = (string)($upload['name'] ?? 'import.csv');
		$ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

		if (!in_array($ext, ['csv', 'txt', 'tsv', 'xlsx', 'xls', 'ods'], true)) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_file_type');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$parsed = $this->parseOmnivoreBulkCsvSpreadsheet((string)$upload['tmp_name'], $ext);

		if (!empty($parsed['error'])) {
			$json['error'] = (string)$parsed['error'];
			$this->response->setOutput(json_encode($json));

			return;
		}

		$preview = $this->buildOmnivoreBulkCsvImportPreview($parsed['rows']);

		if ($preview['display_rows'] === []) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_empty');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$token = '';

		if ($preview['apply_count'] > 0) {
			$token = bin2hex(random_bytes(16));

			$this->session->data['omnivore_bulk_csv_import'] = [
				'token'      => $token,
				'items'      => $preview['apply_items'],
				'created_at' => time()
			];
		} else {
			unset($this->session->data['omnivore_bulk_csv_import']);
		}

		$json['success'] = sprintf(
			$this->language->get('text_omnivore_bulk_csv_preview_summary'),
			(int)$preview['apply_count'],
			(int)$preview['skip_count'],
			(int)$preview['error_count']
		);
		$json['import_token'] = $token;
		$json['apply_count'] = (int)$preview['apply_count'];
		$json['skip_count'] = (int)$preview['skip_count'];
		$json['error_count'] = (int)$preview['error_count'];
		$json['preview_rows'] = $preview['display_rows'];

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Return confirmed product IDs from a CSV bulk-import preview so the catalog can be sent to Omnivore.
	 */
	public function applyOmnivoreBulkCsvImport(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$token = trim((string)($this->request->post['import_token'] ?? ''));
		$stored = $this->session->data['omnivore_bulk_csv_import'] ?? null;

		if ($token === '' || !is_array($stored) || ($stored['token'] ?? '') !== $token) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_expired');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$created = (int)($stored['created_at'] ?? 0);

		if ($created < 1 || (time() - $created) > 3600) {
			unset($this->session->data['omnivore_bulk_csv_import']);
			$json['error'] = $this->language->get('error_omnivore_grid_import_expired');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$items = $stored['items'] ?? [];

		if (!is_array($items) || $items === []) {
			unset($this->session->data['omnivore_bulk_csv_import']);
			$json['error'] = $this->language->get('error_omnivore_grid_import_empty');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$product_ids = [];

		foreach ($items as $item) {
			$product_id = is_array($item) ? (int)($item['product_id'] ?? 0) : (int)$item;

			if ($product_id < 1) {
				continue;
			}

			if (is_array($item)) {
				$sets = [];

				if (!empty($item['update_price'])) {
					$sets[] = "`omnivore_price` = '" . (float)($item['omnivore_price'] ?? 0) . "'";
				}

				if (!empty($item['update_quantity'])) {
					$sets[] = "`omnivore_quantity` = '" . (int)($item['omnivore_quantity'] ?? 0) . "'";
				}

				if ($sets !== []) {
					$this->db->query(
						"UPDATE `" . DB_PREFIX . "product` SET " . implode(', ', $sets) . " WHERE `product_id` = '" . (int)$product_id . "'"
					);
				}
			}

			$product_ids[$product_id] = $product_id;
		}

		$product_ids = array_values($product_ids);

		unset($this->session->data['omnivore_bulk_csv_import']);

		if ($product_ids === []) {
			$json['error'] = $this->language->get('error_omnivore_grid_import_empty');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$json['success'] = true;
		$json['product_ids'] = $product_ids;
		$json['apply_count'] = count($product_ids);

		$this->auditOmnivorePush('product.bulk_csv_import', 'success', 'CSV bulk import confirmed', [
			'apply_count' => count($product_ids)
		]);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Sample CSV template for bulk listing existing OpenCart products in Omnivore.
	 */
	public function downloadOmnivoreBulkCsvSample(): void {
		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$lines = [
			'product_id,model,omnivore_price,omnivore_quantity',
			'42,SKU-EXAMPLE-001,19.95,10',
			',SKU-EXAMPLE-002,,'
		];
		$csv = implode("\n", $lines) . "\n";

		$this->response->addHeader('Content-Type: text/csv; charset=UTF-8');
		$this->response->addHeader('Content-Disposition: attachment; filename="omnivore-bulk-import-sample.csv"');
		$this->response->addHeader('Content-Length: ' . strlen($csv));
		$this->response->setOutput($csv);
	}

	/**
	 * @return array{rows: array<int, array<string, string>>, has_price_column: bool, has_quantity_column: bool, has_status_column: bool, error?: string}
	 */
	private function parseOmnivoreGridPriceQuantitySpreadsheet(string $path, string $ext): array {
		$matrix = [];

		if (in_array($ext, ['csv', 'txt', 'tsv'], true)) {
			$matrix = $this->readOmnivoreGridImportCsvMatrix($path);
		} else {
			if (!$this->loadOmnivoreSpreadsheetReaderAutoload()) {
				return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'has_status_column' => false, 'error' => $this->language->get('error_omnivore_grid_import_xlsx_unavailable')];
			}

			try {
				$matrix = $this->readOmnivoreGridImportSpreadsheetMatrix($path, $ext);
			} catch (\Throwable $e) {
				return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'has_status_column' => false, 'error' => $this->language->get('error_omnivore_grid_import_parse')];
			}
		}

		if ($matrix === []) {
			return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'has_status_column' => false, 'error' => $this->language->get('error_omnivore_grid_import_empty')];
		}

		$header = array_shift($matrix);
		$header = array_map(fn($c) => $this->normalizeOmnivoreGridImportHeader((string)$c), $header);

		$col_product_id = $this->findOmnivoreGridImportColumn($header, ['product_id', 'productid', 'id']);
		$col_model = $this->findOmnivoreGridImportColumn($header, ['model', 'sku', 'product_model', 'productmodel']);
		$col_price = $this->findOmnivoreGridImportColumn($header, ['omnivore_price', 'price', 'omnivoreprice']);
		$col_qty = $this->findOmnivoreGridImportColumn($header, ['omnivore_quantity', 'quantity', 'qty', 'omnivorequantity', 'omnivore_qty']);
		$col_status = $this->findOmnivoreGridImportColumn($header, ['omnivore_status', 'listing_status', 'omnivorestatus', 'status']);

		if ($col_product_id === null && $col_model === null) {
			return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'has_status_column' => false, 'error' => $this->language->get('error_omnivore_grid_import_headers')];
		}

		if ($col_price === null && $col_qty === null && $col_status === null) {
			return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'has_status_column' => false, 'error' => $this->language->get('error_omnivore_grid_import_headers')];
		}

		$rows = [];

		foreach ($matrix as $cells) {
			if (!is_array($cells)) {
				continue;
			}

			$all_empty = true;

			foreach ($cells as $cell) {
				if (trim((string)$cell) !== '') {
					$all_empty = false;

					break;
				}
			}

			if ($all_empty) {
				continue;
			}

			$row = [
				'product_id' => $col_product_id !== null ? trim((string)($cells[$col_product_id] ?? '')) : '',
				'model'      => $col_model !== null ? trim((string)($cells[$col_model] ?? '')) : '',
				'price'      => $col_price !== null ? trim((string)($cells[$col_price] ?? '')) : '',
				'quantity'   => $col_qty !== null ? trim((string)($cells[$col_qty] ?? '')) : '',
				'status'     => $col_status !== null ? trim((string)($cells[$col_status] ?? '')) : ''
			];

			$rows[] = $row;
		}

		return [
			'rows'                => $rows,
			'has_price_column'    => $col_price !== null,
			'has_quantity_column' => $col_qty !== null,
			'has_status_column'   => $col_status !== null
		];
	}

	/**
	 * @return array{rows: array<int, array<string, string>>, has_price_column: bool, has_quantity_column: bool, error?: string}
	 */
	private function parseOmnivoreBulkCsvSpreadsheet(string $path, string $ext): array {
		$matrix = [];

		if (in_array($ext, ['csv', 'txt', 'tsv'], true)) {
			$matrix = $this->readOmnivoreGridImportCsvMatrix($path);
		} else {
			if (!$this->loadOmnivoreSpreadsheetReaderAutoload()) {
				return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'error' => $this->language->get('error_omnivore_grid_import_xlsx_unavailable')];
			}

			try {
				$matrix = $this->readOmnivoreGridImportSpreadsheetMatrix($path, $ext);
			} catch (\Throwable $e) {
				return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'error' => $this->language->get('error_omnivore_grid_import_parse')];
			}
		}

		if ($matrix === []) {
			return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'error' => $this->language->get('error_omnivore_grid_import_empty')];
		}

		$header = array_shift($matrix);
		$header = array_map(fn($c) => $this->normalizeOmnivoreGridImportHeader((string)$c), $header);

		$col_product_id = $this->findOmnivoreGridImportColumn($header, ['product_id', 'productid', 'id']);
		$col_model = $this->findOmnivoreGridImportColumn($header, ['model', 'sku', 'product_model', 'productmodel']);
		$col_price = $this->findOmnivoreGridImportColumn($header, ['omnivore_price', 'price', 'omnivoreprice']);
		$col_qty = $this->findOmnivoreGridImportColumn($header, ['omnivore_quantity', 'quantity', 'qty', 'omnivorequantity', 'omnivore_qty']);

		if ($col_product_id === null && $col_model === null) {
			return ['rows' => [], 'has_price_column' => false, 'has_quantity_column' => false, 'error' => $this->language->get('error_omnivore_bulk_csv_headers')];
		}

		$rows = [];

		foreach ($matrix as $cells) {
			if (!is_array($cells)) {
				continue;
			}

			$all_empty = true;

			foreach ($cells as $cell) {
				if (trim((string)$cell) !== '') {
					$all_empty = false;

					break;
				}
			}

			if ($all_empty) {
				continue;
			}

			$rows[] = [
				'product_id' => $col_product_id !== null ? trim((string)($cells[$col_product_id] ?? '')) : '',
				'model'      => $col_model !== null ? trim((string)($cells[$col_model] ?? '')) : '',
				'price'      => $col_price !== null ? trim((string)($cells[$col_price] ?? '')) : '',
				'quantity'   => $col_qty !== null ? trim((string)($cells[$col_qty] ?? '')) : ''
			];
		}

		return [
			'rows'                => $rows,
			'has_price_column'    => $col_price !== null,
			'has_quantity_column' => $col_qty !== null
		];
	}

	/**
	 * @param array<int, array<string, string>> $parsed_rows
	 *
	 * @return array{
	 *   apply_count: int,
	 *   skip_count: int,
	 *   error_count: int,
	 *   apply_items: array<int, array<string, mixed>>,
	 *   display_rows: array<int, array<string, mixed>>
	 * }
	 */
	private function buildOmnivoreBulkCsvImportPreview(array $parsed_rows): array {
		$this->load->model('catalog/product');

		$language_id = (int)$this->config->get('config_language_id');
		$apply_items = [];
		$display_rows = [];
		$apply_count = 0;
		$skip_count = 0;
		$error_count = 0;
		$seen_product_ids = [];

		foreach ($parsed_rows as $line => $parsed) {
			$line_no = $line + 2;
			$raw_product_id = trim((string)($parsed['product_id'] ?? ''));
			$raw_model = trim((string)($parsed['model'] ?? ''));
			$raw_price = trim((string)($parsed['price'] ?? ''));
			$raw_qty = trim((string)($parsed['quantity'] ?? ''));

			if ($raw_product_id === '' && $raw_model === '') {
				$error_count++;
				$display_rows[] = $this->omnivoreBulkCsvImportDisplayRow($line_no, '', '', '', '', 'error', $this->language->get('error_omnivore_grid_import_row_identifier'));

				continue;
			}

			$product_id = $this->resolveOmnivoreCsvIdentifierProductId($raw_product_id, $raw_model);

			if ($product_id < 1) {
				$error_count++;
				$display_rows[] = $this->omnivoreBulkCsvImportDisplayRow($line_no, $raw_model, $raw_product_id, '', '', 'error', $this->language->get('error_omnivore_grid_import_product_not_found'));

				continue;
			}

			if (isset($seen_product_ids[$product_id])) {
				$error_count++;
				$display_rows[] = $this->omnivoreBulkCsvImportDisplayRow($line_no, $raw_model, (string)$product_id, '', '', 'error', $this->language->get('error_omnivore_grid_import_duplicate'));

				continue;
			}

			$seen_product_ids[$product_id] = true;

			$row = $this->db->query(
				"SELECT `p`.`product_id`, `p`.`model`, `p`.`price`, `p`.`omnivore_price`, `p`.`omnivore_quantity`, `p`.`omnivore_listing_status`, `p`.`omnivore_product_id`, `p`.`omnivore_status`, `pd`.`name`
				 FROM `" . DB_PREFIX . "product` `p`
				 LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id` AND `pd`.`language_id` = '" . $language_id . "')
				 WHERE `p`.`product_id` = '" . (int)$product_id . "'"
			);

			if (!$row->num_rows) {
				$error_count++;
				$display_rows[] = $this->omnivoreBulkCsvImportDisplayRow($line_no, $raw_model, (string)$product_id, '', '', 'error', $this->language->get('error_omnivore_grid_import_product_not_found'));

				continue;
			}

			$product = $row->row;
			$name = trim((string)($product['name'] ?? ''));
			$model = trim((string)($product['model'] ?? ''));
			$listing = trim((string)($product['omnivore_listing_status'] ?? ''));
			$listing_norm = strtolower($listing);
			$listing_label = $listing !== '' ? $listing : $this->language->get('text_omnivore_status_not_listed');
			$stored_price = (float)($product['omnivore_price'] ?? 0);
			$current_price = $this->resolveOmnivoreSellExTaxAmountForPayload($product);
			$current_qty = (int)($product['omnivore_quantity'] ?? 0);
			$update_price = false;
			$update_quantity = false;
			$new_price = $current_price;
			$new_qty = $current_qty;
			$row_error = '';

			if ($raw_price !== '') {
				if (!is_numeric(str_replace(',', '.', $raw_price))) {
					$row_error = $this->language->get('error_omnivore_grid_import_row_price');
				} else {
					$new_price = (float)str_replace(',', '.', $raw_price);

					if ($new_price < 0 || $new_price > 999999999999.9999) {
						$row_error = $this->language->get('error_omnivore_grid_import_row_price');
					} else {
						$update_price = true;
					}
				}
			}

			if ($row_error === '' && $raw_qty !== '') {
				if (!preg_match('/^-?\d+$/', $raw_qty)) {
					$row_error = $this->language->get('error_omnivore_grid_import_row_quantity');
				} else {
					$new_qty = (int)$raw_qty;

					if ($new_qty < 0 || $new_qty > 999999999) {
						$row_error = $this->language->get('error_omnivore_grid_import_row_quantity');
					} else {
						$update_quantity = true;
					}
				}
			}

			$price_changed = $update_price && round($stored_price, 4) !== round($new_price, 4);
			$qty_changed = $update_quantity && $current_qty !== $new_qty;
			$display_new_price = ($update_price && round($current_price, 4) !== round($new_price, 4)) ? $new_price : null;
			$display_new_qty = $qty_changed ? $new_qty : null;

			if ($row_error !== '') {
				$error_count++;
				$display_rows[] = $this->omnivoreBulkCsvImportDisplayRow(
					$line_no,
					$model,
					(string)$product_id,
					$name,
					$listing_label,
					'error',
					$row_error,
					$current_price,
					$update_price ? $new_price : null,
					$current_qty,
					$update_quantity ? $new_qty : null
				);

				continue;
			}

			if ($listing !== '' && $listing_norm !== 'removed') {
				$skip_count++;
				$display_rows[] = $this->omnivoreBulkCsvImportDisplayRow(
					$line_no,
					$model,
					(string)$product_id,
					$name,
					$listing_label,
					'skip',
					$this->language->get('text_omnivore_bulk_csv_row_already_listed'),
					$current_price,
					null,
					$current_qty,
					null
				);

				continue;
			}

			$message = $listing_norm === 'removed' ? $this->language->get('text_omnivore_bulk_csv_row_relist') : '';

			$apply_count++;
			$apply_items[] = [
				'product_id'        => $product_id,
				'update_price'      => $price_changed,
				'update_quantity'   => $qty_changed,
				'omnivore_price'    => $new_price,
				'omnivore_quantity' => $new_qty
			];
			$display_rows[] = $this->omnivoreBulkCsvImportDisplayRow(
				$line_no,
				$model,
				(string)$product_id,
				$name,
				$listing_label,
				'apply',
				$message,
				$current_price,
				$display_new_price,
				$current_qty,
				$display_new_qty
			);
		}

		return [
			'apply_count'  => $apply_count,
			'skip_count'   => $skip_count,
			'error_count'  => $error_count,
			'apply_items'  => $apply_items,
			'display_rows' => $display_rows
		];
	}

	private function resolveOmnivoreCsvIdentifierProductId(string $raw_product_id, string $raw_model): int {
		$product_id = 0;

		if ($raw_product_id !== '' && preg_match('/^\d+$/', $raw_product_id)) {
			$product_id = (int)$raw_product_id;
		}

		if ($product_id < 1 && $raw_model !== '') {
			return $this->resolveOmnivoreGridImportProductIdByModel($raw_model);
		}

		if ($product_id > 0 && $raw_model !== '') {
			$by_id = $this->model_catalog_product->getProduct($product_id);

			if ($by_id && strcasecmp(trim((string)($by_id['model'] ?? '')), $raw_model) !== 0) {
				$alt = $this->resolveOmnivoreGridImportProductIdByModel($raw_model);

				if ($alt > 0) {
					return $alt;
				}
			}
		}

		return $product_id;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function omnivoreBulkCsvImportDisplayRow(
		int $line,
		string $model,
		string $product_id_label,
		string $name,
		string $listing_status,
		string $status,
		string $message,
		?float $current_price = null,
		?float $new_price = null,
		?int $current_qty = null,
		?int $new_qty = null
	): array {
		return [
			'line'            => $line,
			'model'           => $model,
			'product_id'      => $product_id_label,
			'name'            => $name,
			'listing_status'  => $listing_status,
			'status'          => $status,
			'message'         => $message,
			'current_price'   => $current_price !== null ? $this->currency->format($current_price, $this->config->get('config_currency')) : '',
			'new_price'       => $new_price !== null ? $this->currency->format($new_price, $this->config->get('config_currency')) : '',
			'current_qty'     => $current_qty !== null ? (string)$current_qty : '',
			'new_qty'         => $new_qty !== null ? (string)$new_qty : ''
		];
	}

	/**
	 * @return array<int, array<int, string>>
	 */
	private function readOmnivoreGridImportCsvMatrix(string $path): array {
		$raw = file_get_contents($path);

		if ($raw === false || $raw === '') {
			return [];
		}

		$raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
		$first_line = strtok($raw, "\r\n");

		if ($first_line === false) {
			return [];
		}

		$delimiter = ',';

		if (substr_count($first_line, "\t") > substr_count($first_line, ',')) {
			$delimiter = "\t";
		} elseif (substr_count($first_line, ';') > substr_count($first_line, ',')) {
			$delimiter = ';';
		}

		$handle = fopen($path, 'r');

		if ($handle === false) {
			return [];
		}

		$matrix = [];

		while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
			$matrix[] = array_map(static fn($v) => trim((string)$v), $data);
		}

		fclose($handle);

		return $matrix;
	}

	/**
	 * @return array<int, array<int, string>>
	 */
	private function readOmnivoreGridImportSpreadsheetMatrix(string $path, string $ext): array {
		if ($ext === 'xls') {
			throw new \RuntimeException('Legacy .xls is not supported; save as .xlsx or .csv.');
		}

		$reader = \OpenSpout\Reader\Common\Creator\ReaderFactory::createFromFile($path);
		$reader->open($path);
		$matrix = [];

		foreach ($reader->getSheetIterator() as $sheet) {
			foreach ($sheet->getRowIterator() as $row) {
				$cells = [];

				foreach ($row->getCells() as $cell) {
					$cells[] = trim((string)$cell->getValue());
				}

				$matrix[] = $cells;
			}

			break;
		}

		$reader->close();

		return $matrix;
	}

	private function loadOmnivoreSpreadsheetReaderAutoload(): bool {
		static $loaded = null;

		if ($loaded !== null) {
			return $loaded;
		}

		$autoload = DIR_EXTENSION . 'universal_import/system/library/vendor/autoload.php';

		if (is_file($autoload)) {
			require_once $autoload;
		}

		$loaded = class_exists(\OpenSpout\Reader\Common\Creator\ReaderFactory::class);

		return $loaded;
	}

	private function normalizeOmnivoreGridImportHeader(string $value): string {
		$value = strtolower(trim($value));
		$value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? $value;

		return trim($value, '_');
	}

	/**
	 * @param array<int, string> $header
	 * @param array<int, string> $candidates
	 */
	private function findOmnivoreGridImportColumn(array $header, array $candidates): ?int {
		foreach ($header as $idx => $name) {
			if (in_array($name, $candidates, true)) {
				return (int)$idx;
			}
		}

		return null;
	}

	/**
	 * @param array<int, array<string, string>> $parsed_rows
	 *
	 * @return array{
	 *   apply_count: int,
	 *   skip_count: int,
	 *   error_count: int,
	 *   apply_items: array<int, array<string, mixed>>,
	 *   display_rows: array<int, array<string, mixed>>
	 * }
	 */
	private function buildOmnivoreGridPriceQuantityImportPreview(array $parsed_rows, bool $has_price_column, bool $has_quantity_column, bool $has_status_column): array {
		$this->load->model('catalog/product');

		$language_id = (int)$this->config->get('config_language_id');
		$apply_items = [];
		$display_rows = [];
		$apply_count = 0;
		$skip_count = 0;
		$error_count = 0;
		$seen_product_ids = [];

		foreach ($parsed_rows as $line => $parsed) {
			$line_no = $line + 2;
			$raw_product_id = trim((string)($parsed['product_id'] ?? ''));
			$raw_model = trim((string)($parsed['model'] ?? ''));
			$raw_price = trim((string)($parsed['price'] ?? ''));
			$raw_qty = trim((string)($parsed['quantity'] ?? ''));
			$raw_status = trim((string)($parsed['status'] ?? ''));

			if ($raw_product_id === '' && $raw_model === '') {
				$error_count++;
				$display_rows[] = $this->omnivoreGridImportDisplayRow($line_no, '', '', '', null, null, null, null, '', '', 'error', $this->language->get('error_omnivore_grid_import_row_identifier'));

				continue;
			}

			$product_id = 0;

			if ($raw_product_id !== '' && preg_match('/^\d+$/', $raw_product_id)) {
				$product_id = (int)$raw_product_id;
			}

			if ($product_id < 1 && $raw_model !== '') {
				$product_id = $this->resolveOmnivoreGridImportProductIdByModel($raw_model);
			} elseif ($product_id > 0 && $raw_model !== '') {
				$by_id = $this->model_catalog_product->getProduct($product_id);

				if ($by_id && strcasecmp(trim((string)($by_id['model'] ?? '')), $raw_model) !== 0) {
					$alt = $this->resolveOmnivoreGridImportProductIdByModel($raw_model);

					if ($alt > 0) {
						$product_id = $alt;
					}
				}
			}

			if ($product_id < 1) {
				$error_count++;
				$display_rows[] = $this->omnivoreGridImportDisplayRow($line_no, $raw_model, $raw_product_id, '', null, null, null, null, '', '', 'error', $this->language->get('error_omnivore_grid_import_product_not_found'));

				continue;
			}

			if (isset($seen_product_ids[$product_id])) {
				$error_count++;
				$display_rows[] = $this->omnivoreGridImportDisplayRow($line_no, $raw_model, (string)$product_id, '', null, null, null, null, '', '', 'error', $this->language->get('error_omnivore_grid_import_duplicate'));

				continue;
			}

			$seen_product_ids[$product_id] = true;

			$row = $this->db->query(
				"SELECT `p`.`product_id`, `p`.`model`, `p`.`omnivore_price`, `p`.`omnivore_quantity`, `p`.`omnivore_status`, `p`.`omnivore_listing_status`, `p`.`omnivore_product_id`, `pd`.`name`
				 FROM `" . DB_PREFIX . "product` `p`
				 LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id` AND `pd`.`language_id` = '" . $language_id . "')
				 WHERE `p`.`product_id` = '" . (int)$product_id . "'"
			);

			if (!$row->num_rows) {
				$error_count++;
				$display_rows[] = $this->omnivoreGridImportDisplayRow($line_no, $raw_model, (string)$product_id, '', null, null, null, null, '', '', 'error', $this->language->get('error_omnivore_grid_import_product_not_found'));

				continue;
			}

			$product = $row->row;
			$name = trim((string)($product['name'] ?? ''));
			$model = trim((string)($product['model'] ?? ''));
			$current_price = (float)($product['omnivore_price'] ?? 0);
			$current_qty = (int)($product['omnivore_quantity'] ?? 0);
			$resolved_status = $this->resolveOmnivoreStatusForProductRow($product);
			$current_listing_label = $resolved_status['label'];
			$current_status = $resolved_status['status'];

			$update_price = false;
			$update_quantity = false;
			$update_status = false;
			$new_price = $current_price;
			$new_qty = $current_qty;
			$new_status = $current_status;
			$new_listing_label = $current_listing_label;
			$row_error = '';

			if ($has_price_column && $raw_price !== '') {
				if (!is_numeric(str_replace(',', '.', $raw_price))) {
					$row_error = $this->language->get('error_omnivore_grid_import_row_price');
				} else {
					$new_price = (float)str_replace(',', '.', $raw_price);

					if ($new_price < 0 || $new_price > 999999999999.9999) {
						$row_error = $this->language->get('error_omnivore_grid_import_row_price');
					} else {
						$update_price = true;
					}
				}
			}

			if ($row_error === '' && $has_quantity_column && $raw_qty !== '') {
				if (!preg_match('/^-?\d+$/', $raw_qty)) {
					$row_error = $this->language->get('error_omnivore_grid_import_row_quantity');
				} else {
					$new_qty = (int)$raw_qty;

					if ($new_qty < 0 || $new_qty > 999999999) {
						$row_error = $this->language->get('error_omnivore_grid_import_row_quantity');
					} else {
						$update_quantity = true;
					}
				}
			}

			if ($row_error === '' && $has_status_column && $raw_status !== '') {
				$parsed_status = $this->parseOmnivoreGridImportStatusValue($raw_status);

				if ($parsed_status === null) {
					$row_error = $this->language->get('error_omnivore_grid_import_row_status');
				} else {
					$new_status = $parsed_status;
					$new_listing_label = $this->omnivoreListingLabelFromNumericStatus($parsed_status);
					$update_status = true;
				}
			}

			if ($row_error === '' && $update_status && !$this->canEditOmnivoreGridFieldsForProduct($product)) {
				if ((int)($product['omnivore_product_id'] ?? 0) < 1) {
					$row_error = $this->language->get('error_omnivore_status_not_linked');
				} else {
					$row_error = $this->language->get('error_omnivore_removed_not_editable');
				}
			}

			if ($row_error !== '') {
				$error_count++;
				$display_rows[] = $this->omnivoreGridImportDisplayRow(
					$line_no,
					$model,
					(string)$product_id,
					$name,
					$current_price,
					$new_price,
					$current_qty,
					$new_qty,
					$current_listing_label,
					$new_listing_label,
					'error',
					$row_error
				);

				continue;
			}

			$price_changed = $update_price && round($current_price, 4) !== round($new_price, 4);
			$qty_changed = $update_quantity && $current_qty !== $new_qty;
			$status_changed = $update_status && $new_status !== $current_status;

			if (!$price_changed && !$qty_changed && !$status_changed) {
				$skip_count++;
				$display_rows[] = $this->omnivoreGridImportDisplayRow(
					$line_no,
					$model,
					(string)$product_id,
					$name,
					$current_price,
					$new_price,
					$current_qty,
					$new_qty,
					$current_listing_label,
					$new_listing_label,
					'skip',
					$this->language->get('text_omnivore_grid_import_row_unchanged')
				);

				continue;
			}

			$apply_count++;
			$apply_items[] = [
				'product_id'        => $product_id,
				'update_price'      => $price_changed,
				'update_quantity'   => $qty_changed,
				'update_status'     => $status_changed,
				'omnivore_price'    => $new_price,
				'omnivore_quantity' => $new_qty,
				'omnivore_status'   => $new_status
			];

			$display_rows[] = $this->omnivoreGridImportDisplayRow(
				$line_no,
				$model,
				(string)$product_id,
				$name,
				$current_price,
				$price_changed ? $new_price : null,
				$current_qty,
				$qty_changed ? $new_qty : null,
				$current_listing_label,
				$status_changed ? $new_listing_label : '',
				'apply',
				''
			);
		}

		return [
			'apply_count'   => $apply_count,
			'skip_count'    => $skip_count,
			'error_count'   => $error_count,
			'apply_items'   => $apply_items,
			'display_rows'  => $display_rows
		];
	}

	private function resolveOmnivoreGridImportProductIdByModel(string $model): int {
		$model = trim($model);

		if ($model === '') {
			return 0;
		}

		$q = $this->db->query(
			"SELECT `product_id` FROM `" . DB_PREFIX . "product` WHERE `model` = '" . $this->db->escape($model) . "' LIMIT 1"
		);

		if ($q->num_rows) {
			return (int)$q->row['product_id'];
		}

		$q = $this->db->query(
			"SELECT `product_id` FROM `" . DB_PREFIX . "product_code` WHERE `code` = 'sku' AND `value` = '" . $this->db->escape($model) . "' LIMIT 1"
		);

		if ($q->num_rows) {
			return (int)$q->row['product_id'];
		}

		return 0;
	}

	/**
	 * @return array<string, mixed>
	 */
	/**
	 * Parse omnivore_status import cell (active/inactive or 1/0). Returns null when invalid.
	 */
	private function parseOmnivoreGridImportStatusValue(string $raw): ?int {
		$norm = strtolower(trim($raw));

		if ($norm === '') {
			return null;
		}

		if (in_array($norm, ['1', 'active', 'yes', 'true', 'on'], true)) {
			return 1;
		}

		if (in_array($norm, ['0', 'inactive', 'no', 'false', 'off'], true)) {
			return 0;
		}

		return null;
	}

	private function omnivoreGridImportDisplayRow(
		int $line,
		string $model,
		string $product_id_label,
		string $name,
		?float $current_price,
		?float $new_price,
		?int $current_qty,
		?int $new_qty,
		string $current_listing_status,
		string $new_listing_status,
		string $status,
		string $message
	): array {
		return [
			'line'                    => $line,
			'model'                   => $model,
			'product_id'              => $product_id_label,
			'name'                    => $name,
			'current_price'           => $current_price !== null ? $this->currency->format($current_price, $this->config->get('config_currency')) : '',
			'new_price'               => $new_price !== null ? $this->currency->format($new_price, $this->config->get('config_currency')) : '',
			'current_qty'             => $current_qty !== null ? (string)$current_qty : '',
			'new_qty'                 => $new_qty !== null ? (string)$new_qty : '',
			'current_listing_status'  => $current_listing_status,
			'new_listing_status'      => $new_listing_status,
			'status'                  => $status,
			'message'                 => $message
		];
	}

	/**
	 * Product grid HTML for the Omnivore product list (filters, sort, pagination).
	 * Mirrors catalog product getList but uses this module's route and Omnivore list template.
	 */
	public function getListOmnivore(): string {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');
		$this->load->language('catalog/product');

		$this->ensureOmnivoreProductColumns();

		$route_list = 'extension/omnivore/module/omnivore_api_connector.productList';

		if (isset($this->request->get['filter_name'])) {
			$filter_name = $this->request->get['filter_name'];
		} else {
			$filter_name = '';
		}

		if (isset($this->request->get['filter_model'])) {
			$filter_model = $this->request->get['filter_model'];
		} else {
			$filter_model = '';
		}

		if (isset($this->request->get['filter_category_id'])) {
			$filter_category_id = $this->request->get['filter_category_id'];
		} else {
			$filter_category_id = '';
		}

		if (isset($this->request->get['filter_manufacturer_id'])) {
			$filter_manufacturer_id = $this->request->get['filter_manufacturer_id'];
		} else {
			$filter_manufacturer_id = '';
		}

		if (isset($this->request->get['filter_price_from'])) {
			$filter_price_from = $this->request->get['filter_price_from'];
		} else {
			$filter_price_from = '';
		}

		if (isset($this->request->get['filter_price_to'])) {
			$filter_price_to = $this->request->get['filter_price_to'];
		} else {
			$filter_price_to = '';
		}

		if (isset($this->request->get['filter_quantity_from'])) {
			$filter_quantity_from = $this->request->get['filter_quantity_from'];
		} else {
			$filter_quantity_from = '';
		}

		if (isset($this->request->get['filter_quantity_to'])) {
			$filter_quantity_to = $this->request->get['filter_quantity_to'];
		} else {
			$filter_quantity_to = '';
		}

		if (isset($this->request->get['filter_status'])) {
			$filter_status = $this->request->get['filter_status'];
		} else {
			$filter_status = '';
		}

		$filter_omnivore_listing_status = $this->resolveOmnivoreListingStatusFilterFromRequest();

		if (isset($this->request->get['sort'])) {
			$sort = (string)$this->request->get['sort'];
		} else {
			$sort = 'pd.name';
		}

		if (isset($this->request->get['order'])) {
			$order = (string)$this->request->get['order'];
		} else {
			$order = 'ASC';
		}

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		$url = '';

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_model'])) {
			$url .= '&filter_model=' . urlencode(html_entity_decode($this->request->get['filter_model'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_category_id'])) {
			$url .= '&filter_category_id=' . $this->request->get['filter_category_id'];
		}

		if (isset($this->request->get['filter_manufacturer_id'])) {
			$url .= '&filter_manufacturer_id=' . $this->request->get['filter_manufacturer_id'];
		}

		if (isset($this->request->get['filter_price_from'])) {
			$url .= '&filter_price_from=' . $this->request->get['filter_price_from'];
		}

		if (isset($this->request->get['filter_price_to'])) {
			$url .= '&filter_price_to=' . $this->request->get['filter_price_to'];
		}

		if (isset($this->request->get['filter_quantity_from'])) {
			$url .= '&filter_quantity_from=' . $this->request->get['filter_quantity_from'];
		}

		if (isset($this->request->get['filter_quantity_to'])) {
			$url .= '&filter_quantity_to=' . $this->request->get['filter_quantity_to'];
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		$url = $this->appendOmnivoreListingStatusFilterUrl($url, $filter_omnivore_listing_status);

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['action'] = $this->url->link($route_list, 'user_token=' . $this->session->data['user_token'] . $url);

		$data['products'] = [];

		$filter_data = [
			'filter_name'              => $filter_name,
			'filter_model'             => $filter_model,
			'filter_category_id'       => $filter_category_id,
			'filter_manufacturer_id'   => $filter_manufacturer_id,
			'filter_price_from'        => $filter_price_from,
			'filter_price_to'          => $filter_price_to,
			'filter_quantity_from'     => $filter_quantity_from,
			'filter_quantity_to'       => $filter_quantity_to,
			'filter_quantity_column'        => 'omnivore_quantity',
			'filter_status'                 => $filter_status,
			'filter_omnivore_listing_status' => $filter_omnivore_listing_status,
			'sort'                          => $sort,
			'order'                    => $order,
			'start'                    => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit'                    => $this->config->get('config_pagination_admin')
		];

		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$results = $this->model_catalog_product->getProducts($filter_data);

		foreach ($results as $result) {
			if ($result['image'] && is_file(DIR_IMAGE . html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'))) {
				$image = $result['image'];
			} else {
				$image = 'no_image.png';
			}

			$special = '';

			$product_discounts = $this->model_catalog_product->getDiscounts($result['product_id']);

			foreach ($product_discounts as $product_discount) {
				if (($product_discount['date_start'] == '0000-00-00' || strtotime($product_discount['date_start']) < time()) && ($product_discount['date_end'] == '0000-00-00' || strtotime($product_discount['date_end']) > time())) {
					$special = $this->currency->format($product_discount['price'], $this->config->get('config_currency'));

					break;
				}
			}

			$omnivore_price_raw = isset($result['omnivore_price']) ? (float)$result['omnivore_price'] : 0.0;
			$omnivore_price_html = false;

			if ($omnivore_price_raw > 0.0) {
				$omnivore_price_formatted = $this->currency->format($omnivore_price_raw, $this->config->get('config_currency'));
				$omnivore_price_edit = rtrim(rtrim(sprintf('%.4f', $omnivore_price_raw), '0'), '.');
			} else {
				$fallback_ex = $this->getOmnivoreSellPriceExTaxForProductRow($result);
				$omnivore_price_edit = rtrim(rtrim(sprintf('%.4f', $fallback_ex), '0'), '.');

				if ($special !== '') {
					$omnivore_price_formatted = '<span style="text-decoration: line-through;">' . $this->currency->format($result['price'], $this->config->get('config_currency')) . '</span><br/><span class="text-danger">' . $special . '</span>';
					$omnivore_price_html = true;
				} else {
					$omnivore_price_formatted = $this->currency->format($fallback_ex, $this->config->get('config_currency'));
				}
			}

			if ($omnivore_price_edit === '') {
				$omnivore_price_edit = '0';
			}

			$omnivore_qty = (int)($result['omnivore_quantity'] ?? 0);
			$omnivore_status_row = $this->resolveOmnivoreStatusForProductRow($result);
			$omnivore_sync_row = $this->resolveOmnivoreSyncDisplayForProductRow($result);

			$data['products'][] = [
				'product_id'                      => $result['product_id'],
				'image'                           => $this->model_tool_image->resize($image, 40, 40),
				'price'                           => $this->currency->format($result['price'], $this->config->get('config_currency')),
				'special'                         => $special,
				'omnivore_price_html'             => $omnivore_price_html,
				'omnivore_price_edit'             => $omnivore_price_edit,
				'omnivore_price_formatted'        => $omnivore_price_formatted,
				'omnivore_quantity_edit'          => (string)$omnivore_qty,
				'omnivore_quantity_badge_class'   => $this->omnivoreQuantityBadgeClass($omnivore_qty),
				'omnivore_status_edit'            => $omnivore_status_row['edit_value'],
				'omnivore_status_label'           => $omnivore_status_row['label'],
				'omnivore_status_badge_class'     => $omnivore_status_row['badge_class'],
				'omnivore_grid_editable'          => $this->canEditOmnivoreGridFieldsForProduct($result),
				'omnivore_synced_label'           => $omnivore_sync_row['label'],
				'omnivore_synced_badge_class'     => $omnivore_sync_row['badge_class'],
				'omnivore_synced'                 => $omnivore_sync_row['synced'],
				'edit'                     => $this->url->link('catalog/product.form', 'user_token=' . $this->session->data['user_token'] . '&product_id=' . $result['product_id'] . ($result['master_id'] ? '&master_id=' . $result['master_id'] : '') . $url),
				'variant'                  => (!$result['master_id'] ? $this->url->link('catalog/product.form', 'user_token=' . $this->session->data['user_token'] . '&master_id=' . $result['product_id'] . $url) : '')
			] + $result;
		}

		$url = '';

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_model'])) {
			$url .= '&filter_model=' . urlencode(html_entity_decode($this->request->get['filter_model'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_category_id'])) {
			$url .= '&filter_category_id=' . $this->request->get['filter_category_id'];
		}

		if (isset($this->request->get['filter_manufacturer_id'])) {
			$url .= '&filter_manufacturer_id=' . $this->request->get['filter_manufacturer_id'];
		}

		if (isset($this->request->get['filter_price_from'])) {
			$url .= '&filter_price_from=' . $this->request->get['filter_price_from'];
		}

		if (isset($this->request->get['filter_price_to'])) {
			$url .= '&filter_price_to=' . $this->request->get['filter_price_to'];
		}

		if (isset($this->request->get['filter_quantity_from'])) {
			$url .= '&filter_quantity_from=' . $this->request->get['filter_quantity_from'];
		}

		if (isset($this->request->get['filter_quantity_to'])) {
			$url .= '&filter_quantity_to=' . $this->request->get['filter_quantity_to'];
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		$url = $this->appendOmnivoreListingStatusFilterUrl($url, $filter_omnivore_listing_status);

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_name'] = $this->url->link($route_list, 'user_token=' . $this->session->data['user_token'] . '&sort=pd.name' . $url);
		$data['sort_model'] = $this->url->link($route_list, 'user_token=' . $this->session->data['user_token'] . '&sort=p.model' . $url);
		$data['sort_price'] = $this->url->link($route_list, 'user_token=' . $this->session->data['user_token'] . '&sort=p.price' . $url);
		$data['sort_quantity'] = $this->url->link($route_list, 'user_token=' . $this->session->data['user_token'] . '&sort=p.omnivore_quantity' . $url);
		$data['sort_order'] = $this->url->link($route_list, 'user_token=' . $this->session->data['user_token'] . '&sort=p.sort_order' . $url);

		$url = '';

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_model'])) {
			$url .= '&filter_model=' . urlencode(html_entity_decode($this->request->get['filter_model'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_category_id'])) {
			$url .= '&filter_category_id=' . $this->request->get['filter_category_id'];
		}

		if (isset($this->request->get['filter_manufacturer_id'])) {
			$url .= '&filter_manufacturer_id=' . $this->request->get['filter_manufacturer_id'];
		}

		if (isset($this->request->get['filter_price_from'])) {
			$url .= '&filter_price_from=' . $this->request->get['filter_price_from'];
		}

		if (isset($this->request->get['filter_price_to'])) {
			$url .= '&filter_price_to=' . $this->request->get['filter_price_to'];
		}

		if (isset($this->request->get['filter_quantity_from'])) {
			$url .= '&filter_quantity_from=' . $this->request->get['filter_quantity_from'];
		}

		if (isset($this->request->get['filter_quantity_to'])) {
			$url .= '&filter_quantity_to=' . $this->request->get['filter_quantity_to'];
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		$url = $this->appendOmnivoreListingStatusFilterUrl($url, $filter_omnivore_listing_status);

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$product_total = $this->model_catalog_product->getTotalProducts($filter_data);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $product_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link($route_list, 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($product_total - $this->config->get('config_pagination_admin'))) ? $product_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $product_total, ceil($product_total / $this->config->get('config_pagination_admin')));
		$data['user_token'] = $this->session->data['user_token'];
		$data['sort'] = $sort;
		$data['order'] = $order;
		$data['selected'] = isset($this->session->data['selected_product']) && is_array($this->session->data['selected_product'])
			? $this->session->data['selected_product']
			: [];

		$data['can_edit_omnivore_price'] = $this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')
			&& $this->user->hasPermission('modify', 'catalog/product');

		$data = array_merge($this->language->all(), $data);

		return $this->load->view('extension/omnivore/module/omnivore_api_connector_product_list', $data);
	}

	/**
	 * Create retailer product in Omnivore and store listing status on oc_product.
	 */
	public function importProduct(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('product.import', 'denied', (string)$json['error'], [
				'product_id' => (int)($this->request->post['product_id'] ?? 0)
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$product_id = (int)($this->request->post['product_id'] ?? 0);

		if ($product_id < 1) {
			$json['error'] = $this->language->get('error_import_product_id');
			$this->auditOmnivorePush('product.import', 'failed', (string)$json['error'], [
				'product_id' => $product_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$json['error'] = $this->language->get('error_import_retailer_required');
			$this->auditOmnivorePush('product.import', 'failed', (string)$json['error'], [
				'product_id' => $product_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$omnivore = $this->createOmnivoreClient();

		if ($omnivore === null) {
			$json['error'] = $this->language->get('text_omnivore_need_credentials');
			$this->auditOmnivorePush('product.import', 'failed', (string)$json['error'], [
				'product_id' => $product_id,
				'retailer'   => $retailer
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->touchLastProductSync();

		$this->load->model('catalog/product');

		$result = $this->importSingleProductToOmnivore($product_id, $omnivore, $retailer);

		if (!$result['success']) {
			$json['error'] = $result['error'];
			$this->auditOmnivorePush('product.import', 'failed', (string)$result['error'], [
				'product_id' => $product_id,
				'retailer'   => $retailer
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$json['success'] = $this->language->get('text_import_omnivore_success');
		$json['omnivore_listing_status'] = $result['listing_status'];
		$json['omnivore_product_id'] = $result['omnivore_product_id'];
		$json['attach_image'] = !empty($result['attach_image']);

		$this->auditOmnivorePush('product.import', 'success', (string)$json['success'], [
			'product_id'             => $product_id,
			'retailer'               => $retailer,
			'omnivore_product_id'    => (int)$result['omnivore_product_id'],
			'omnivore_listing_status' => (string)$result['listing_status']
		]);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * GET /product/{id}: confirms the retailer product still exists in Omnivore.
	 *
	 * @return array{reliable: bool, exists: bool} reliable=false → do not clear local link (network/API error)
	 */
	private function checkOmnivoreRetailerProductExists(
		\Opencart\System\Library\Extension\Omnivore\OmnivoreV2 $omnivore,
		string $retailer,
		int $omnivore_product_id
	): array {
		if ($omnivore_product_id < 1) {
			return ['reliable' => true, 'exists' => false];
		}

		$result = $omnivore->getRetailerProduct($retailer, $omnivore_product_id);

		if ($result !== false && is_array($result)) {
			return ['reliable' => true, 'exists' => true];
		}

		$err = $omnivore->getError();

		if ($this->omnivoreRetailerProductGetIndicatesMissing($err)) {
			return ['reliable' => true, 'exists' => false];
		}

		return ['reliable' => false, 'exists' => false];
	}

	/**
	 * True when GET /product/{id} failed because the retailer product is absent in Omnivore
	 * (not transient/network). Omnivore often returns 422, 400, or 200+JSON error instead of 404.
	 *
	 * @param array<string, mixed> $err {@see OmnivoreV2::getError()}
	 */
	private function omnivoreRetailerProductGetIndicatesMissing(array $err): bool {
		$http = (int)($err['http_code'] ?? 0);

		if ($http === 404 || $http === 410 || $http === 422) {
			return true;
		}

		$needles = [
			'not found',
			'unknown product',
			'product not found',
			'no such product',
			'does not exist',
			"doesn't exist",
			'invalid product',
			'unable to find',
		];

		$msg = strtolower((string)($err['message'] ?? ''));

		foreach ($needles as $needle) {
			if ($needle !== '' && strpos($msg, $needle) !== false) {
				return true;
			}
		}

		$resp = $err['response'] ?? null;

		if (is_array($resp)) {
			foreach (['error', 'message', 'detail', 'details'] as $k) {
				if (!isset($resp[$k]) || !is_string($resp[$k])) {
					continue;
				}

				$s = strtolower($resp[$k]);

				foreach ($needles as $needle) {
					if (strpos($s, $needle) !== false) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/**
	 * Omnivore sometimes returns HTTP 409 with "Product does not exist: sku: …" on GET product/{id}.
	 *
	 * @param array<string, mixed> $err {@see OmnivoreV2::getError()}
	 */
	private function omnivoreRetailerProductGetIndicatesRemoved409(array $err): bool {
		if ((int)($err['http_code'] ?? 0) !== 409) {
			return false;
		}

		$blobs = [strtolower((string)($err['message'] ?? ''))];
		$resp = $err['response'] ?? null;

		if (is_array($resp)) {
			$enc = json_encode($resp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

			if ($enc !== false) {
				$blobs[] = strtolower($enc);
			}

			foreach (['error', 'message', 'detail', 'details'] as $k) {
				if (isset($resp[$k]) && is_string($resp[$k])) {
					$blobs[] = strtolower($resp[$k]);
				}
			}
		}

		foreach ($blobs as $blob) {
			if ($blob !== '' && strpos($blob, 'product does not exist') !== false) {
				return true;
			}
		}

		return false;
	}

	private function clearOmnivoreProductLinkOnProductRow(int $product_id): void {
		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_product_id` = '0', `omnivore_listing_status` = '', `omnivore_status` = NULL, `omnivore_synced` = '1', `omnivore_price` = '0.0000' WHERE `product_id` = '" . (int)$product_id . "'"
		);
	}

	/**
	 * GET Omnivore product/{id}: refresh stored listing status, or mark as Deleted when the product is gone remotely.
	 *
	 * @return 'updated'|'deleted'|'removed'|'error'
	 */
	private function syncOmnivoreListingStatusFromRemoteForProductId(
		int $product_id,
		int $omnivore_product_id,
		\Opencart\System\Library\Extension\Omnivore\OmnivoreV2 $omnivore,
		string $retailer
	): string {
		$get = $omnivore->getRetailerProduct($retailer, $omnivore_product_id);

		if ($get !== false && is_array($get)) {
			$row = $this->unwrapOmnivoreProductBodyFromGetResponse($get);

			if ($row === null) {
				$this->persistOmnivoreListingStatusForProduct($product_id, 'Deleted');

				return 'deleted';
			}

			$listing_status = $this->resolveOmnivoreListingStatusFromCreateResponse($row);
			$this->persistOmnivoreListingStatusForProduct($product_id, $listing_status);

			return 'updated';
		}

		$err = $omnivore->getError();

		if ($this->omnivoreRetailerProductGetIndicatesRemoved409($err)) {
			$this->persistOmnivoreListingStatusForProduct($product_id, 'Removed');

			return 'removed';
		}

		if ($this->omnivoreRetailerProductGetIndicatesMissing($err)) {
			$this->persistOmnivoreListingStatusForProduct($product_id, 'Deleted');

			return 'deleted';
		}

		return 'error';
	}

	/**
	 * Batch: for linked products (any OpenCart status), re-fetch listing status from Omnivore (or mark missing links as Deleted).
	 */
	public function refreshAllOmnivoreListingStatus(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('bulk.refresh', 'denied', (string)$json['error']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$json['error'] = $this->language->get('error_import_retailer_required');
			$this->auditOmnivorePush('bulk.refresh', 'failed', (string)$json['error']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$omnivore = $this->createOmnivoreClient();

		if ($omnivore === null) {
			$json['error'] = $this->language->get('text_omnivore_need_credentials');
			$this->auditOmnivorePush('bulk.refresh', 'failed', (string)$json['error'], [
				'retailer' => $retailer
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (function_exists('set_time_limit')) {
			@set_time_limit(300);
		}

		$batch_max = 500;
		$rows = $this->db->query(
			"SELECT `product_id`, `omnivore_product_id` FROM `" . DB_PREFIX . "product` WHERE `omnivore_product_id` > 0 AND TRIM(COALESCE(`omnivore_listing_status`, '')) <> '' AND LCASE(TRIM(COALESCE(`omnivore_listing_status`, ''))) NOT IN ('deleted', 'removed') ORDER BY `product_id` ASC LIMIT " . $batch_max
		)->rows;

		$updated = 0;
		$deleted = 0;
		$removed = 0;
		$failed = 0;

		foreach ($rows as $row) {
			$pid = (int)($row['product_id'] ?? 0);
			$oid = (int)($row['omnivore_product_id'] ?? 0);

			if ($pid < 1 || $oid < 1) {
				continue;
			}

			$r = $this->syncOmnivoreListingStatusFromRemoteForProductId($pid, $oid, $omnivore, $retailer);

			if ($r === 'updated') {
				$updated++;
			} elseif ($r === 'deleted') {
				$deleted++;
			} elseif ($r === 'removed') {
				$removed++;
			} else {
				$failed++;
			}
		}

		$remaining = (int)($this->db->query(
			"SELECT COUNT(*) AS `c` FROM `" . DB_PREFIX . "product` WHERE `omnivore_product_id` > 0"
		)->row['c'] ?? 0);

		$json['success'] = sprintf(
			$this->language->get('text_refresh_all_omnivore_done'),
			$updated,
			$deleted,
			$removed,
			$failed
		);
		$json['updated'] = $updated;
		$json['deleted'] = $deleted;
		$json['removed'] = $removed;
		$json['failed'] = $failed;
		$json['remaining_linked'] = $remaining;

		if ($remaining > 0 && count($rows) === $batch_max) {
			$json['success'] .= ' ' . sprintf($this->language->get('text_refresh_all_omnivore_run_again'), $remaining);
		}

		$audit_status = $failed === 0 ? ($updated + $deleted + $removed > 0 ? 'success' : 'skipped') : (($updated + $deleted + $removed) > 0 ? 'partial' : 'failed');
		$this->auditOmnivorePush('bulk.refresh', $audit_status, (string)$json['success'], [
			'retailer'         => $retailer,
			'batch_size'       => count($rows),
			'updated'          => $updated,
			'deleted'          => $deleted,
			'removed'          => $removed,
			'failed'           => $failed,
			'remaining_linked' => $remaining
		]);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Remove Omnivore product id and listing status from OpenCart only (does not delete the product in Omnivore).
	 */
	public function clearLocalOmnivoreLink(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('product.clear_link', 'denied', (string)$json['error'], [
				'product_id' => (int)($this->request->post['product_id'] ?? 0)
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$product_id = (int)($this->request->post['product_id'] ?? 0);

		if ($product_id < 1) {
			$json['error'] = $this->language->get('error_import_product_id');
			$this->auditOmnivorePush('product.clear_link', 'failed', (string)$json['error'], [
				'product_id' => $product_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$row = $this->db->query(
			"SELECT `omnivore_product_id`, `omnivore_listing_status` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . $product_id . "'"
		);

		if (!$row->num_rows) {
			$json['error'] = $this->language->get('error_import_product_not_found');
			$this->auditOmnivorePush('product.clear_link', 'failed', (string)$json['error'], [
				'product_id' => $product_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$omnivore_pid = (int)($row->row['omnivore_product_id'] ?? 0);

		if ($omnivore_pid < 1) {
			$json['error'] = $this->language->get('error_clear_omnivore_link_prereq');
			$this->auditOmnivorePush('product.clear_link', 'skipped', (string)$json['error'], [
				'product_id' => $product_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->clearOmnivoreProductLinkOnProductRow($product_id);

		$json['success'] = $this->language->get('text_clear_omnivore_link_success');

		$this->auditOmnivorePush('product.clear_link', 'success', (string)$json['success'], [
			'product_id'                      => $product_id,
			'previous_omnivore_product_id'    => $omnivore_pid,
			'previous_omnivore_listing_status' => (string)($row->row['omnivore_listing_status'] ?? '')
		]);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Push OpenCart product fields (incl. EAN) to Omnivore (product/update) and refresh stored listing status.
	 *
	 * @return array{success: true, listing_status: string}|array{success: false, skipped?: bool, error: string, omnivore_link_cleared?: bool, omnivore_listing_status?: string}
	 */
	private function performOmnivorePushUpdateForProductId(int $product_id, \Opencart\System\Library\Extension\Omnivore\OmnivoreV2 $omnivore, string $retailer): array {
		$this->ensureOmnivoreProductColumns();

		$status_row = $this->db->query(
			"SELECT `omnivore_listing_status`, `omnivore_product_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . $product_id . "'"
		);

		if (!$status_row->num_rows) {
			return ['success' => false, 'error' => $this->language->get('error_import_product_not_found')];
		}

		$omnivore_pid = (int)($status_row->row['omnivore_product_id'] ?? 0);
		$current_listing = trim((string)($status_row->row['omnivore_listing_status'] ?? ''));

		if ($omnivore_pid < 1 || $current_listing === '') {
			return [
				'success' => false,
				'skipped' => true,
				'error'   => $this->language->get('error_refresh_omnivore_status_prereq')
			];
		}

		$exists_check = $this->checkOmnivoreRetailerProductExists($omnivore, $retailer, $omnivore_pid);

		if ($exists_check['reliable'] && !$exists_check['exists']) {
			$this->clearOmnivoreProductLinkOnProductRow($product_id);

			return [
				'success'               => false,
				'error'                 => $this->language->get('error_omnivore_product_id_stale'),
				'omnivore_link_cleared' => true
			];
		}

		// If GET /product/{id} fails inconclusively (timeout, 5xx, or API quirk), still attempt
		// POST /product/update — the update response is authoritative and may succeed when GET does not.

		$product = $this->getProductForOmnivore($product_id);

		if ($product === null) {
			return ['success' => false, 'error' => $this->language->get('error_import_product_not_found')];
		}

		$payload = $this->buildOmnivoreUpdateProductPayload($product, $omnivore_pid);
		$result = $omnivore->updateProduct($retailer, $payload);

		if ($result === false) {
			$err = $omnivore->getError();
			$http = (int)($err['http_code'] ?? 0);

			if ($this->omnivoreRetailerProductGetIndicatesRemoved409($err)) {
				$this->persistOmnivoreListingStatusForProduct($product_id, 'Removed');

				return [
					'success'                 => false,
					'error'                   => !empty($err['message'])
						? (string)$err['message']
						: $this->language->get('error_omnivore_update_failed'),
					'omnivore_listing_status' => 'Removed'
				];
			}

			if ($http === 404 || $http === 410) {
				$this->clearOmnivoreProductLinkOnProductRow($product_id);

				return [
					'success'               => false,
					'error'                 => $this->language->get('error_omnivore_product_id_stale'),
					'omnivore_link_cleared' => true,
					'omnivore_listing_status' => ''
				];
			}

			return [
				'success' => false,
				'error'   => !empty($err['message'])
					? (string)$err['message']
					: $this->language->get('error_omnivore_update_failed')
			];
		}

		$sync = $this->syncOmnivoreListingStatusFromRemoteForProductId($product_id, $omnivore_pid, $omnivore, $retailer);

		if ($sync === 'error') {
			$listing_status = $this->resolveOmnivoreListingStatusFromCreateResponse(is_array($result) ? $result : []);
			$this->persistOmnivoreListingStatusForProduct($product_id, $listing_status);
		}

		$status_row = $this->db->query(
			"SELECT `omnivore_listing_status`, `omnivore_status` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . (int)$product_id . "'"
		);
		$listing_status = trim((string)($status_row->row['omnivore_listing_status'] ?? ''));

		$this->persistOmnivorePriceExTaxForProductId($product_id, $product);

		$this->markOmnivoreProductSynced($product_id);

		return ['success' => true, 'listing_status' => $listing_status];
	}

	/**
	 * Push OpenCart product fields (name, description, EAN, omnivore_quantity, active/status, price) to Omnivore via product/update, then sync stored listing status.
	 */
	public function refreshListingStatus(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('product.push', 'denied', (string)$json['error'], [
				'product_id' => (int)($this->request->post['product_id'] ?? 0)
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$product_id = (int)($this->request->post['product_id'] ?? 0);

		if ($product_id < 1) {
			$json['error'] = $this->language->get('error_import_product_id');
			$this->auditOmnivorePush('product.push', 'failed', (string)$json['error'], [
				'product_id' => $product_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$json['error'] = $this->language->get('error_import_retailer_required');
			$this->auditOmnivorePush('product.push', 'failed', (string)$json['error'], [
				'product_id' => $product_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$omnivore = $this->createOmnivoreClient();

		if ($omnivore === null) {
			$json['error'] = $this->language->get('text_omnivore_need_credentials');
			$this->auditOmnivorePush('product.push', 'failed', (string)$json['error'], [
				'product_id' => $product_id,
				'retailer'   => $retailer
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->touchLastProductSync();

		$this->load->model('catalog/product');

		$result = $this->performOmnivorePushUpdateForProductId($product_id, $omnivore, $retailer);

		if (!empty($result['skipped'])) {
			$json['error'] = $result['error'];
			$this->auditOmnivorePush('product.push', 'skipped', (string)$result['error'], [
				'product_id' => $product_id,
				'retailer'   => $retailer
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (!$result['success']) {
			$json['error'] = $result['error'] ?? $this->language->get('error_omnivore_update_failed');

			if (!empty($result['omnivore_link_cleared'])) {
				$json['omnivore_link_cleared'] = true;
			}

			if (isset($result['omnivore_listing_status'])) {
				$json['omnivore_listing_status'] = (string)$result['omnivore_listing_status'];
			}

			$this->auditOmnivorePush('product.push', 'failed', (string)$json['error'], [
				'product_id'              => $product_id,
				'retailer'                => $retailer,
				'omnivore_link_cleared'   => !empty($result['omnivore_link_cleared']),
				'omnivore_listing_status' => (string)($result['omnivore_listing_status'] ?? '')
			]);

			$this->response->setOutput(json_encode($json));

			return;
		}

		$json['success'] = $this->language->get('text_refresh_omnivore_status_success');
		$json['omnivore_listing_status'] = $result['listing_status'];

		$this->auditOmnivorePush('product.push', 'success', (string)$json['success'], [
			'product_id'              => $product_id,
			'retailer'                => $retailer,
			'omnivore_listing_status' => (string)$result['listing_status']
		]);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function fetchOmnivoreProductPayloadById(\Opencart\System\Library\Extension\Omnivore\OmnivoreV2 $omnivore, string $retailer, int $omnivore_product_id): ?array {
		$direct = $omnivore->getRetailerProduct($retailer, $omnivore_product_id);

		if ($direct !== false && is_array($direct)) {
			$unwrapped = $this->unwrapOmnivoreProductBodyFromGetResponse($direct);

			if ($unwrapped !== null) {
				return $unwrapped;
			}
		}

		$page_size = 100;

		for ($page = 0; $page < 50; $page++) {
			$list = $omnivore->listProducts($retailer, [
				'offset' => $page * $page_size,
				'max' => $page_size
			]);

			if ($list === false) {
				return null;
			}

			$products = $this->extractProductsArrayFromOmnivoreListBody($list);

			foreach ($products as $p) {
				if (is_array($p) && $this->omnivoreListRowMatchesProductId($p, $omnivore_product_id)) {
					return $p;
				}
			}

			if (count($products) < $page_size) {
				break;
			}
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $body Raw JSON from GET product/{id}
	 *
	 * @return array<string, mixed>|null
	 */
	private function unwrapOmnivoreProductBodyFromGetResponse(array $body): ?array {
		if (isset($body['product']) && is_array($body['product'])) {
			return $body['product'];
		}

		if (isset($body['data']) && is_array($body['data']) && $this->isAssocOmnivoreProductShape($body['data'])) {
			return $body['data'];
		}

		if ($this->isAssocOmnivoreProductShape($body)) {
			return $body;
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $row
	 */
	private function isAssocOmnivoreProductShape(array $row): bool {
		return isset($row['sku']) || isset($row['name']) || isset($row['variants']) || isset($row['id']) || isset($row['product_id']);
	}

	/**
	 * @param array<string, mixed> $body
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function extractProductsArrayFromOmnivoreListBody(array $body): array {
		if (isset($body['products']) && is_array($body['products'])) {
			return $body['products'];
		}

		if (isset($body['data']['products']) && is_array($body['data']['products'])) {
			return $body['data']['products'];
		}

		return [];
	}

	/**
	 * @param array<string, mixed> $p
	 */
	private function omnivoreListRowMatchesProductId(array $p, int $id): bool {
		foreach (['id', 'product_id'] as $k) {
			if (isset($p[$k]) && is_numeric($p[$k]) && (int)$p[$k] === $id) {
				return true;
			}
		}

		if (isset($p['variants'][0]) && is_array($p['variants'][0])) {
			$v = $p['variants'][0];

			foreach (['id', 'product_id', 'sku_id'] as $k) {
				if (isset($v[$k]) && is_numeric($v[$k]) && (int)$v[$k] === $id) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Import multiple selected products via Omnivore products/bulkUpdate (creates missing SKUs).
	 */
	public function bulkImportProducts(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('bulk.import', 'denied', (string)$json['error']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$raw = $this->request->post['selected'] ?? $this->request->post['product_ids'] ?? [];

		if (!is_array($raw)) {
			$raw = [];
		}

		$product_ids = [];

		foreach ($raw as $v) {
			$id = (int)$v;

			if ($id > 0) {
				$product_ids[$id] = $id;
			}
		}

		$product_ids = array_values($product_ids);

		if ($product_ids === []) {
			$json['error'] = $this->language->get('text_bulk_import_select_first');
			$this->auditOmnivorePush('bulk.import', 'failed', (string)$json['error']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$max = 100;

		if (count($product_ids) > $max) {
			$product_ids = array_slice($product_ids, 0, $max);
		}

		$this->ensureOmnivoreProductColumns();

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$json['error'] = $this->language->get('error_import_retailer_required');
			$this->auditOmnivorePush('bulk.import', 'failed', (string)$json['error'], [
				'selected_count' => count($product_ids)
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$omnivore = $this->createOmnivoreClient();

		if ($omnivore === null) {
			$json['error'] = $this->language->get('text_omnivore_need_credentials');
			$this->auditOmnivorePush('bulk.import', 'failed', (string)$json['error'], [
				'retailer'       => $retailer,
				'selected_count' => count($product_ids)
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->touchLastProductSync();

		$this->load->model('catalog/product');

		$this->extendOmnivoreRequestTimeLimit();

		$imported = 0;
		$skipped = 0;
		$failed = 0;
		$errors = [];
		$imported_rows = [];
		$prepared = [];
		$sku_owners = [];

		foreach ($product_ids as $product_id) {
			$status_row = $this->db->query("SELECT `omnivore_listing_status`, `omnivore_product_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . (int)$product_id . "'");

			if (!$status_row->num_rows) {
				$failed++;
				$errors[] = ['product_id' => $product_id, 'error' => $this->language->get('error_import_product_not_found')];

				continue;
			}

			$current = trim((string)($status_row->row['omnivore_listing_status'] ?? ''));
			$current_norm = strtolower($current);

			if ($current !== '' && $current_norm !== 'removed') {
				$skipped++;

				continue;
			}

			if ($current_norm === 'removed') {
				$this->clearOmnivoreProductLinkOnProductRow($product_id);
			}

			$product = $this->getProductForOmnivore($product_id);

			if ($product === null) {
				$failed++;
				$errors[] = ['product_id' => $product_id, 'error' => $this->language->get('error_import_product_not_found')];

				continue;
			}

			$payload = $this->buildOmnivoreCreateProductPayload($product);
			$sku = trim((string)($payload['sku'] ?? ''));

			if ($sku === '') {
				$failed++;
				$errors[] = ['product_id' => $product_id, 'error' => $this->language->get('error_omnivore_import_failed')];

				continue;
			}

			$sku_key = strtolower($sku);

			if (isset($sku_owners[$sku_key])) {
				$failed++;
				$errors[] = ['product_id' => $product_id, 'error' => $this->language->get('error_omnivore_import_failed')];

				continue;
			}

			$sku_owners[$sku_key] = $product_id;
			$prepared[] = [
				'product_id' => $product_id,
				'product'    => $product,
				'payload'    => $payload,
				'sku'        => $sku
			];
		}

		if ($prepared !== []) {
			$payloads = [];

			foreach ($prepared as $item) {
				$payloads[] = $item['payload'];
			}

			$result = $omnivore->bulkUpdateProducts($retailer, ['products' => $payloads]);

			if ($result === false) {
				$err = $omnivore->getError();
				$api_error = !empty($err['message']) ? (string)$err['message'] : $this->language->get('error_omnivore_import_failed');

				foreach ($prepared as $item) {
					$failed++;
					$errors[] = ['product_id' => $item['product_id'], 'error' => $api_error];
				}
			} else {
				$by_sku = $this->indexOmnivoreBulkProductRowsBySku($this->unwrapOmnivoreBulkProductResultRows($result));

				foreach ($prepared as $item) {
					$product_id = (int)$item['product_id'];
					$row = $this->lookupOmnivoreBulkProductRowBySku($by_sku, (string)$item['sku']);

					if ($row === null) {
						$failed++;
						$errors[] = ['product_id' => $product_id, 'error' => $this->language->get('error_omnivore_import_failed')];

						continue;
					}

					$row_error = $this->omnivoreBulkProductRowError($row);

					if ($row_error !== null) {
						$failed++;
						$errors[] = ['product_id' => $product_id, 'error' => $row_error];

						continue;
					}

					$omnivore_product_id = $this->parseOmnivoreProductIdFromCreateResponse($row);

					if ($omnivore_product_id < 1) {
						$failed++;
						$errors[] = ['product_id' => $product_id, 'error' => $this->language->get('error_omnivore_import_failed')];

						continue;
					}

					$listing_status = $this->resolveOmnivoreListingStatusFromCreateResponse($row);

					if ($listing_status === 'Listed') {
						$listing_status = !empty($item['payload']['active']) ? 'Active' : 'Inactive';
					}

					$this->persistOmnivoreImportLink($product_id, $item['product'], $listing_status, $omnivore_product_id);

					$imported++;
					$imported_rows[] = [
						'product_id'          => $product_id,
						'omnivore_product_id' => $omnivore_product_id
					];
				}
			}
		}

		$json['success'] = sprintf(
			$this->language->get('text_bulk_import_done'),
			$imported,
			$skipped,
			$failed
		);
		$json['imported'] = $imported;
		$json['skipped'] = $skipped;
		$json['failed'] = $failed;
		$json['errors'] = $errors;
		$json['imported_products'] = $imported_rows;

		$audit_status = $failed === 0 ? ($imported > 0 ? 'success' : 'skipped') : ($imported > 0 ? 'partial' : 'failed');
		$this->auditOmnivorePush('bulk.import', $audit_status, (string)$json['success'], [
			'retailer'       => $retailer,
			'selected_count' => count($product_ids),
			'imported'       => $imported,
			'skipped'        => $skipped,
			'failed'         => $failed,
			'first_errors'   => array_slice(array_map(static fn($e) => (string)($e['error'] ?? ''), $errors), 0, 3)
		]);

		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Push products that have an Omnivore product ID via products/bulkUpdate, up to 50 per request — not tied to grid checkboxes.
	 */
	public function bulkUpdateOmnivoreProducts(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$this->response->addHeader('Content-Type: application/json');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector') || !$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('bulk.push', 'denied', (string)$json['error']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->ensureOmnivoreProductColumns();

		$max = 50;

		$exclude_ids = [];
		$raw_exclude = $this->request->post['exclude_ids'] ?? [];

		if (is_array($raw_exclude)) {
			foreach ($raw_exclude as $v) {
				$id = (int)$v;

				if ($id > 0) {
					$exclude_ids[$id] = $id;
				}
			}
		}

		$bulk_push_where = "`omnivore_product_id` > '0' AND LCASE(TRIM(COALESCE(`omnivore_listing_status`, ''))) <> 'removed' AND `omnivore_synced` = '0'";

		if ($exclude_ids !== []) {
			$bulk_push_where .= " AND `product_id` NOT IN (" . implode(',', array_map('intval', array_values($exclude_ids))) . ")";
		}

		$total_pending = (int)($this->db->query(
			"SELECT COUNT(*) AS `c` FROM `" . DB_PREFIX . "product` WHERE " . $bulk_push_where
		)->row['c'] ?? 0);

		if ($total_pending < 1) {
			if ($exclude_ids !== []) {
				$json['success'] = sprintf($this->language->get('text_bulk_update_omnivore_done'), 0, 0, count($exclude_ids));
				$json['updated'] = 0;
				$json['skipped'] = 0;
				$json['failed'] = 0;
				$json['errors'] = [];
				$json['failed_ids'] = [];
				$json['remaining_pending'] = 0;
				$json['continue'] = false;
				$this->response->setOutput(json_encode($json));

				return;
			}

			$json['error'] = $this->language->get('error_bulk_omnivore_no_pending');
			$this->auditOmnivorePush('bulk.push', 'failed', (string)$json['error']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$rows = $this->db->query(
			"SELECT `product_id` FROM `" . DB_PREFIX . "product` WHERE " . $bulk_push_where . " ORDER BY `product_id` ASC LIMIT " . $max
		)->rows;

		$product_ids = [];

		foreach ($rows as $row) {
			$pid = (int)($row['product_id'] ?? 0);

			if ($pid > 0) {
				$product_ids[] = $pid;
			}
		}

		if ($product_ids === []) {
			$json['error'] = $this->language->get('error_bulk_omnivore_no_pending');
			$this->auditOmnivorePush('bulk.push', 'failed', (string)$json['error']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$json['error'] = $this->language->get('error_import_retailer_required');
			$this->auditOmnivorePush('bulk.push', 'failed', (string)$json['error'], [
				'batch_size' => count($product_ids)
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$omnivore = $this->createOmnivoreClient();

		if ($omnivore === null) {
			$json['error'] = $this->language->get('text_omnivore_need_credentials');
			$this->auditOmnivorePush('bulk.push', 'failed', (string)$json['error'], [
				'retailer'   => $retailer,
				'batch_size' => count($product_ids)
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->touchLastProductSync();
		$this->extendOmnivoreRequestTimeLimit();

		$this->load->model('catalog/product');

		$updated = 0;
		$skipped = 0;
		$failed = 0;
		$errors = [];
		$failed_ids = [];
		$prepared = [];

		foreach ($product_ids as $product_id) {
			$r = $this->prepareOmnivoreBulkPushItem($product_id);

			if (!empty($r['skipped'])) {
				$skipped++;

				continue;
			}

			if (empty($r['payload'])) {
				$failed++;
				$failed_ids[] = $product_id;
				$errors[] = [
					'product_id' => $product_id,
					'error'      => (string)($r['error'] ?? 'Error')
				];

				continue;
			}

			$prepared[] = $r;
		}

		if ($prepared !== []) {
			$payloads = [];

			foreach ($prepared as $item) {
				$payloads[] = $item['payload'];
			}

			$result = $omnivore->bulkUpdateProducts($retailer, ['products' => $payloads]);

			if ($result === false) {
				$err = $omnivore->getError();
				$api_error = !empty($err['message']) ? (string)$err['message'] : $this->language->get('error_omnivore_update_failed');

				foreach ($prepared as $item) {
					$failed++;
					$failed_ids[] = (int)$item['product_id'];
					$errors[] = [
						'product_id' => (int)$item['product_id'],
						'error'      => $api_error
					];
				}
			} else {
				$by_sku = $this->indexOmnivoreBulkProductRowsBySku($this->unwrapOmnivoreBulkProductResultRows($result));

				foreach ($prepared as $item) {
					$product_id = (int)$item['product_id'];
					$row = $this->lookupOmnivoreBulkProductRowBySku($by_sku, (string)$item['sku']);

					if ($row === null) {
						$failed++;
						$failed_ids[] = $product_id;
						$errors[] = [
							'product_id' => $product_id,
							'error'      => $this->language->get('error_omnivore_update_failed')
						];

						continue;
					}

					$row_error = $this->omnivoreBulkProductRowError($row);

					if ($row_error !== null) {
						$failed++;
						$failed_ids[] = $product_id;
						$errors[] = [
							'product_id' => $product_id,
							'error'      => $row_error
						];

						continue;
					}

					$listing_status = $this->resolveOmnivoreListingStatusFromCreateResponse($row);

					if ($listing_status === 'Listed') {
						$listing_status = !empty($item['payload']['active']) ? 'Active' : 'Inactive';
					}

					$this->persistOmnivoreListingStatusForProduct($product_id, $listing_status);
					$this->persistOmnivorePriceExTaxForProductId($product_id, $item['product']);
					$this->markOmnivoreProductSynced($product_id);
					$updated++;
				}
			}
		}

		$json['success'] = sprintf(
			$this->language->get('text_bulk_update_omnivore_done'),
			$updated,
			$skipped,
			$failed
		);
		$json['updated'] = $updated;
		$json['skipped'] = $skipped;
		$json['failed'] = $failed;
		$json['errors'] = $errors;
		$json['failed_ids'] = $failed_ids;

		$remaining = max(0, $total_pending - $updated - $skipped);
		$json['remaining_pending'] = $remaining;
		$json['continue'] = ($remaining > 0 && $updated > 0);

		if ($remaining > 0 && count($product_ids) === $max) {
			$json['success'] .= ' ' . sprintf($this->language->get('text_refresh_all_omnivore_run_again'), $remaining);
		}

		$audit_status = $failed === 0 ? ($updated > 0 ? 'success' : 'skipped') : ($updated > 0 ? 'partial' : 'failed');
		$this->auditOmnivorePush('bulk.push', $audit_status, (string)$json['success'], [
			'retailer'         => $retailer,
			'batch_size'       => count($product_ids),
			'updated'          => $updated,
			'skipped'          => $skipped,
			'failed'           => $failed,
			'remaining_pending' => $remaining,
			'first_errors'     => array_slice(array_map(static fn($e) => (string)($e['error'] ?? ''), $errors), 0, 3)
		]);

		$this->response->setOutput(json_encode($json));
	}

	private function extendOmnivoreRequestTimeLimit(): void {
		if (function_exists('ignore_user_abort')) {
			ignore_user_abort(true);
		}

		if (function_exists('set_time_limit')) {
			@set_time_limit(180);
		}
	}

	/**
	 * @param array<string, mixed> $result
	 * @return array<int, array<string, mixed>>
	 */
	private function unwrapOmnivoreBulkProductResultRows(array $result): array {
		foreach ([$result, $result['data'] ?? null] as $root) {
			if (!is_array($root) || !isset($root['products']) || !is_array($root['products'])) {
				continue;
			}

			$out = [];

			foreach ($root['products'] as $row) {
				if (is_array($row)) {
					$out[] = $row;
				}
			}

			return $out;
		}

		if (isset($result[0]) && is_array($result[0]) && (isset($result[0]['sku']) || isset($result[0]['id']))) {
			$out = [];

			foreach ($result as $row) {
				if (is_array($row)) {
					$out[] = $row;
				}
			}

			return $out;
		}

		return [];
	}

	/**
	 * @param array<int, array<string, mixed>> $rows
	 * @return array<string, array<string, mixed>>
	 */
	private function indexOmnivoreBulkProductRowsBySku(array $rows): array {
		$out = [];

		foreach ($rows as $row) {
			$sku = trim((string)($row['sku'] ?? ''));

			if ($sku === '') {
				continue;
			}

			$out[$sku] = $row;
			$out[strtolower($sku)] = $row;
		}

		return $out;
	}

	/**
	 * @param array<string, array<string, mixed>> $by_sku
	 * @return array<string, mixed>|null
	 */
	private function lookupOmnivoreBulkProductRowBySku(array $by_sku, string $sku): ?array {
		$sku = trim($sku);

		if ($sku !== '' && isset($by_sku[$sku]) && is_array($by_sku[$sku])) {
			return $by_sku[$sku];
		}

		$key = strtolower($sku);

		if ($key !== '' && isset($by_sku[$key]) && is_array($by_sku[$key])) {
			return $by_sku[$key];
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $row
	 */
	private function omnivoreBulkProductRowError(array $row): ?string {
		$result = strtolower(trim((string)($row['result'] ?? '')));

		if (in_array($result, ['error', 'failed', 'failure', 'rejected'], true)) {
			foreach (['error', 'message', 'detail'] as $k) {
				if (!empty($row[$k]) && is_string($row[$k])) {
					return trim($row[$k]);
				}
			}

			return $this->language->get('error_omnivore_import_failed');
		}

		if (!empty($row['error']) && is_string($row['error'])) {
			return trim($row['error']);
		}

		if (!empty($row['errors']) && is_string($row['errors'])) {
			return trim($row['errors']);
		}

		if (isset($row['errors']) && is_array($row['errors']) && $row['errors'] !== []) {
			$first = reset($row['errors']);

			if (is_string($first) && $first !== '') {
				return $first;
			}
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $product
	 */
	private function persistOmnivoreImportLink(int $product_id, array $product, string $listing_status, int $omnivore_product_id): void {
		$listing_status = function_exists('mb_substr')
			? mb_substr($listing_status, 0, 128)
			: substr($listing_status, 0, 128);

		$omnivore_price_ex = $this->getOmnivoreSellPriceExTaxForProductRow($product);
		$omnivore_status = $this->omnivoreNumericStatusFromListingLabel($listing_status);

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_listing_status` = '" . $this->db->escape($listing_status) . "', `omnivore_status` = " . $this->sqlOmnivoreStatusValue($omnivore_status) . ", `omnivore_product_id` = '" . (int)$omnivore_product_id . "', `omnivore_price` = '" . (float)$omnivore_price_ex . "', `omnivore_synced` = '1' WHERE `product_id` = '" . (int)$product_id . "'"
		);
	}

	/**
	 * @return array{product_id: int, product: array<string, mixed>, payload: array<string, mixed>, sku: string}|array{skipped: true}|array{error: string}
	 */
	private function prepareOmnivoreBulkPushItem(int $product_id): array {
		$status_row = $this->db->query(
			"SELECT `omnivore_listing_status`, `omnivore_product_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . (int)$product_id . "'"
		);

		if (!$status_row->num_rows) {
			return ['error' => $this->language->get('error_import_product_not_found')];
		}

		$omnivore_pid = (int)($status_row->row['omnivore_product_id'] ?? 0);
		$current_listing = trim((string)($status_row->row['omnivore_listing_status'] ?? ''));

		if ($omnivore_pid < 1 || $current_listing === '') {
			return ['skipped' => true];
		}

		$product = $this->getProductForOmnivore($product_id);

		if ($product === null) {
			return ['error' => $this->language->get('error_import_product_not_found')];
		}

		$payload = $this->buildOmnivoreUpdateProductPayload($product, $omnivore_pid);
		$sku = trim((string)($payload['sku'] ?? ''));

		if ($sku === '') {
			return ['error' => $this->language->get('error_omnivore_update_failed')];
		}

		return [
			'product_id' => $product_id,
			'product'    => $product,
			'payload'    => $payload,
			'sku'        => $sku
		];
	}

	/**
	 * @return array{success: true, listing_status: string, omnivore_product_id: int, attach_image?: bool}|array{success: false, error: string}
	 */
	private function importSingleProductToOmnivore(int $product_id, \Opencart\System\Library\Extension\Omnivore\OmnivoreV2 $omnivore, string $retailer): array {
		if ($product_id < 1) {
			return ['success' => false, 'error' => $this->language->get('error_import_product_id')];
		}

		$status_row = $this->db->query("SELECT `omnivore_listing_status`, `omnivore_product_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . $product_id . "'");

		if (!$status_row->num_rows) {
			return ['success' => false, 'error' => $this->language->get('error_import_product_not_found')];
		}

		$current = trim((string)($status_row->row['omnivore_listing_status'] ?? ''));
		$current_norm = strtolower($current);

		if ($current !== '' && $current_norm !== 'removed') {
			return ['success' => false, 'error' => $this->language->get('error_omnivore_already_listed')];
		}

		$stale_omnivore_pid = (int)($status_row->row['omnivore_product_id'] ?? 0);

		if ($current_norm === 'removed') {
			// User explicitly wants re-import from a Removed state; reset local link and re-create directly.
			$this->clearOmnivoreProductLinkOnProductRow($product_id);
			$stale_omnivore_pid = 0;
		}

		if ($stale_omnivore_pid > 0) {
			$chk = $this->checkOmnivoreRetailerProductExists($omnivore, $retailer, $stale_omnivore_pid);

			if (!$chk['reliable']) {
				return [
					'success' => false,
					'error'   => $this->language->get('error_refresh_omnivore_status_fetch')
				];
			}

			if ($chk['exists']) {
				return ['success' => false, 'error' => $this->language->get('error_omnivore_already_listed')];
			}

			$this->clearOmnivoreProductLinkOnProductRow($product_id);
		}

		$product = $this->getProductForOmnivore($product_id);

		if ($product === null) {
			return ['success' => false, 'error' => $this->language->get('error_import_product_not_found')];
		}

		// Create without images first — Omnivore's image fetch is what makes single upload slow/timeout.
		$payload = $this->buildOmnivoreCreateProductPayload($product, false);
		$result = $omnivore->createProduct($retailer, $payload);

		if ($result === false) {
			$err = $omnivore->getError();

			return [
				'success' => false,
				'error'   => !empty($err['message']) ? (string)$err['message'] : $this->language->get('error_omnivore_import_failed')
			];
		}

		$listing_status = $this->resolveOmnivoreListingStatusFromCreateResponse($result);
		$omnivore_product_id = $this->parseOmnivoreProductIdFromCreateResponse($result);

		$this->persistOmnivoreImportLink($product_id, $product, $listing_status, $omnivore_product_id);

		$attach_image = $this->getProductAbsoluteImageUrl($product) !== '';

		if ($attach_image) {
			$this->markOmnivoreProductPendingSync($product_id);
		}

		return [
			'success'             => true,
			'listing_status'      => $listing_status,
			'omnivore_product_id' => $omnivore_product_id,
			'attach_image'        => $attach_image
		];
	}

	/**
	 * Load product row for Omnivore create/update (includes oc_product.omnivore_quantity).
	 *
	 * @return array<string, mixed>|null
	 */
	private function getProductForOmnivore(int $product_id): ?array {
		if ($product_id < 1) {
			return null;
		}

		$this->ensureOmnivoreProductColumns();

		$product = $this->model_catalog_product->getProduct($product_id);

		if ($product === []) {
			return null;
		}

		return $product;
	}

	/**
	 * EAN from oc_product_code (code = ean) for Omnivore variant payloads.
	 */
	private function getProductEanForOmnivore(int $product_id): string {
		if ($product_id < 1) {
			return '';
		}

		$query = $this->db->query(
			"SELECT `value` FROM `" . DB_PREFIX . "product_code` WHERE `product_id` = '" . (int)$product_id . "' AND `code` = 'ean' LIMIT 1"
		);

		$ean = trim((string)($query->row['value'] ?? ''));

		if ($ean === '') {
			return '';
		}

		return preg_replace('/\s+/', '', $ean);
	}

	/**
	 * Stock quantity for Omnivore payloads from oc_product.omnivore_quantity.
	 *
	 * @param array<string, mixed> $product OpenCart product row (e.g. from getProductForOmnivore)
	 */
	private function resolveOmnivoreQuantityForProductRow(array $product): int {
		return (int)($product['omnivore_quantity'] ?? 0);
	}

	/**
	 * Omnivore product/update "active" flag from oc_product.omnivore_status when set, else OpenCart catalog status.
	 *
	 * @param array<string, mixed> $product
	 */
	private function resolveOmnivoreActiveFlagForProductRow(array $product): bool {
		if (array_key_exists('omnivore_status', $product) && $product['omnivore_status'] !== null && $product['omnivore_status'] !== '') {
			return (int)$product['omnivore_status'] === 1;
		}

		return (int)($product['status'] ?? 0) === 1;
	}

	/**
	 * True when oc_product.omnivore_price is set and > 0 (Omnivore payload uses that ex-tax amount exclusively).
	 *
	 * @param array<string, mixed> $product OpenCart product row (e.g. from getProduct)
	 */
	private function isOmnivoreStoredPriceOverrideActive(array $product): bool {
		$stored = isset($product['omnivore_price']) ? (float)$product['omnivore_price'] : 0.0;

		return $stored > 0.0;
	}

	/**
	 * Ex-tax sell amount for Omnivore payloads: if oc_product.omnivore_price > 0, that value is used; otherwise the
	 * effective sell from specials / discounts / base price ({@see resolveOmnivoreEffectiveSellExTaxAmount()}).
	 *
	 * @param array<string, mixed> $product OpenCart product row (e.g. from getProduct)
	 */
	private function resolveOmnivoreSellExTaxAmountForPayload(array $product): float {
		if ($this->isOmnivoreStoredPriceOverrideActive($product)) {
			return round((float)$product['omnivore_price'], 4);
		}

		$product_id = (int)($product['product_id'] ?? 0);
		$base_ex_tax = round((float)($product['price'] ?? 0), 4);

		return round($this->resolveOmnivoreEffectiveSellExTaxAmount($product_id, $base_ex_tax), 4);
	}

	/**
	 * Same value as {@see resolveOmnivoreSellExTaxAmountForPayload()} (used when persisting omnivore_price after push/import).
	 *
	 * @param array<string, mixed> $product
	 */
	private function getOmnivoreSellPriceExTaxForProductRow(array $product): float {
		return $this->resolveOmnivoreSellExTaxAmountForPayload($product);
	}

	/**
	 * Persists {@see getOmnivoreSellPriceExTaxForProductRow()} to oc_product.omnivore_price.
	 *
	 * @param array<string, mixed> $product
	 */
	private function persistOmnivorePriceExTaxForProductId(int $product_id, array $product): void {
		if ($product_id < 1) {
			return;
		}

		$ex = $this->getOmnivoreSellPriceExTaxForProductRow($product);

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "product` SET `omnivore_price` = '" . (float)$ex . "' WHERE `product_id` = '" . (int)$product_id . "'"
		);
	}

	/**
	 * Omnivore v2 product/create expects the same shape as bulk update / support "Example Products":
	 * sku, name, description, active, variants[] with sell_price { with_tax, without_tax, tax, currency } (effective sale price),
	 * variant shipping_options[] (e.g. standard, express per product-api.yaml),
	 * optional variant ean from oc_product_code, variant weight/width/length/height with units (e.g. "0.25 kg", "10 cm") from oc_product,
	 * optional rrp_price (same shape) — currently omitted; see $send_rrp_to_omnivore in this method.
	 * When oc_product.omnivore_price > 0: that ex-tax value drives sell_price and variant price; special_price sent as zero (rrp omitted).
	 * Otherwise sell_price uses computed effective sell (specials / discounts / base price).
	 *
	 * @param array<string, mixed> $product
	 *
	 * @return array<string, mixed>
	 *
	 * @see https://support.omnivore.com.au/support/solutions/articles/17000096261-example-products
	 * Product categories follow Omnivore product-api.yaml (download from https://support.omnivore.com.au/support/solutions/articles/17000097820-set-up ).
	 */
	/**
	 * @return array<int, string>
	 */
	private function getOmnivoreShippingOptionsForPayload(): array {
		return ['standard', 'express'];
	}

	private function buildOmnivoreCreateProductPayload(array $product, bool $include_images = true): array {
		/** @var bool TEMP: set true to include variant rrp_price again */
		$send_rrp_to_omnivore = false;

		$product_id = (int)($product['product_id'] ?? 0);
		$sku = trim((string)($product['model'] ?? ''));

		if ($sku === '') {
			$sku = 'PD-' . $product_id;
		}

		$name = trim((string)($product['name'] ?? ''));

		if ($name === '') {
			$name = $sku;
		}

		$description = trim((string)($product['description'] ?? ''));

		if ($description === '') {
			$description = '<p>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</p>';
		}

		$active = $this->resolveOmnivoreActiveFlagForProductRow($product);
		$base_ex_tax = round((float)($product['price'] ?? 0), 4);
		$sell_ex_tax = $this->resolveOmnivoreSellExTaxAmountForPayload($product);
		$tax_class_id = (int)($product['tax_class_id'] ?? 0);
		$sell_price = $this->buildOmnivoreMoneyBreakdownFromExTaxAmount($sell_ex_tax, $tax_class_id);
		$quantity = $this->resolveOmnivoreQuantityForProductRow($product);

		$variant = [
			'sku'        => $sku,
			'sell_price' => $sell_price,
			'quantity'   => $quantity
		];

		if ($this->isOmnivoreStoredPriceOverrideActive($product)) {
			$zero_money = $this->buildOmnivoreMoneyBreakdownFromExTaxAmount(0.0, $tax_class_id);
			$variant['price'] = $sell_price;
			$variant['special_price'] = $zero_money;
			if ($send_rrp_to_omnivore) {
				$variant['rrp_price'] = $zero_money;
			}
		} elseif ($send_rrp_to_omnivore) {
			$rrp_price = $this->buildOmnivoreRrpVariantBreakdown($product, $base_ex_tax, $sell_ex_tax);

			if ($rrp_price !== null) {
				$variant['rrp_price'] = $rrp_price;
			}
		}

		$ean = $this->getProductEanForOmnivore($product_id);

		if ($ean !== '') {
			$variant['ean'] = $ean;
		}

		if ($include_images) {
			$image_url = $this->getProductAbsoluteImageUrl($product);

			if ($image_url !== '') {
				$variant['images'] = [$image_url];
			}
		}

		$variant['shipping_options'] = $this->getOmnivoreShippingOptionsForPayload();

		$variant = array_merge($variant, $this->buildOmnivoreVariantMeasureFields($product));

		$payload = [
			'sku'         => $sku,
			'name'        => $name,
			'description' => $description,
			'active'      => $active,
			'variants'    => [$variant]
		];

		$categories = $this->buildOmnivoreCategoryPayloadEntries($product_id);

		if ($categories !== []) {
			$payload['categories'] = $categories;
		}

		return $payload;
	}

	/**
	 * Variant weight and dimensions for Omnivore with unit suffix (e.g. "0.25 kg", "10 cm").
	 *
	 * @param array<string, mixed> $product
	 *
	 * @return array{weight: string, width: ?string, length: ?string, height: ?string}
	 */
	private function buildOmnivoreVariantMeasureFields(array $product): array {
		$weight_unit = $this->resolveOmnivoreWeightClassForProductRow($product);
		$length_unit = $this->resolveOmnivoreLengthClassForProductRow($product);

		return [
			'weight' => $this->formatOmnivoreVariantMeasureWithUnit(
				(float)($product['weight'] ?? 0),
				true,
				$weight_unit
			),
			'width'  => $this->formatOmnivoreVariantMeasureWithUnit((float)($product['width'] ?? 0), false, $length_unit),
			'length' => $this->formatOmnivoreVariantMeasureWithUnit((float)($product['length'] ?? 0), false, $length_unit),
			'height' => $this->formatOmnivoreVariantMeasureWithUnit((float)($product['height'] ?? 0), false, $length_unit)
		];
	}

	/**
	 * Omnivore weight_class: OpenCart weight class unit (e.g. kg, g), or store default.
	 *
	 * @param array<string, mixed> $product
	 */
	private function resolveOmnivoreWeightClassForProductRow(array $product): string {
		$weight_class_id = (int)($product['weight_class_id'] ?? 0);

		if ($weight_class_id < 1) {
			$weight_class_id = (int)$this->config->get('config_weight_class_id');
		}

		$unit = $this->getOmnivoreLocalizationClassUnit('weight', $weight_class_id);

		return $unit !== null && $unit !== '' ? $unit : 'kg';
	}

	/**
	 * Omnivore length_class: OpenCart length class unit (e.g. cm, mm), or null when not set.
	 *
	 * @param array<string, mixed> $product
	 */
	private function resolveOmnivoreLengthClassForProductRow(array $product): ?string {
		$length_class_id = (int)($product['length_class_id'] ?? 0);

		if ($length_class_id < 1) {
			$length_class_id = (int)$this->config->get('config_length_class_id');
		}

		if ($length_class_id < 1) {
			return null;
		}

		$has_dimension = ((float)($product['width'] ?? 0) > 0)
			|| ((float)($product['length'] ?? 0) > 0)
			|| ((float)($product['height'] ?? 0) > 0);

		$unit = $this->getOmnivoreLocalizationClassUnit('length', $length_class_id);

		if ($unit === null || $unit === '') {
			return $has_dimension ? 'cm' : null;
		}

		return $unit;
	}

	/**
	 * Unit label from oc_weight_class_description / oc_length_class_description (falls back to title).
	 */
	private function getOmnivoreLocalizationClassUnit(string $type, int $class_id): ?string {
		if ($class_id < 1) {
			return null;
		}

		if ($type === 'weight') {
			$this->load->model('localisation/weight_class');
			$row = $this->model_localisation_weight_class->getWeightClass($class_id);
		} else {
			$this->load->model('localisation/length_class');
			$row = $this->model_localisation_length_class->getLengthClass($class_id);
		}

		if ($row === []) {
			return null;
		}

		$unit = trim((string)($row['unit'] ?? ''));

		if ($unit !== '') {
			return $unit;
		}

		$title = trim((string)($row['title'] ?? ''));

		return $title !== '' ? $title : null;
	}

	/**
	 * Omnivore measure string with unit suffix (e.g. "0.25 kg", "10 cm"); null when zero and not required.
	 */
	private function formatOmnivoreVariantMeasureWithUnit(float $value, bool $include_zero, ?string $unit): ?string {
		if ($value <= 0 && !$include_zero) {
			return null;
		}

		$formatted = rtrim(rtrim(sprintf('%.4f', $value), '0'), '.');

		if ($formatted === '') {
			$formatted = '0';
		}

		$unit = trim((string)($unit ?? ''));

		if ($unit === '') {
			return $formatted;
		}

		return $formatted . ' ' . $unit;
	}

	/**
	 * Maps OpenCart catalog categories to Omnivore Category objects (code, name, optional path, parent_code).
	 *
	 * @return array<int, array{code: string, name: string, path?: string, parent_code?: string}>
	 */
	private function buildOmnivoreCategoryPayloadEntries(int $product_id): array {
		if ($product_id < 1) {
			return [];
		}

		$this->load->model('catalog/category');

		$category_ids = $this->model_catalog_product->getCategories($product_id);

		if ($category_ids === []) {
			return [];
		}

		$out = [];
		$max_chars = 255;

		foreach ($category_ids as $raw_id) {
			$category_id = (int)$raw_id;

			if ($category_id < 1) {
				continue;
			}

			$row = $this->model_catalog_category->getCategory($category_id);

			if (!$row) {
				continue;
			}

			$leaf = trim((string)($row['name'] ?? ''));

			if ($leaf === '') {
				continue;
			}

			$path_only = trim((string)($row['path'] ?? ''));
			$full_path = $path_only !== '' ? $path_only . ' > ' . $leaf : $leaf;

			$entry = [
				'code' => 'oc-cat-' . $category_id,
				'name' => $this->truncateUtf8String($leaf, $max_chars)
			];

			if ($full_path !== '') {
				$trunc_path = $this->truncateUtf8String($full_path, $max_chars);

				if ($trunc_path !== '') {
					$entry['path'] = $trunc_path;
				}
			}

			$parent_id = (int)($row['parent_id'] ?? 0);

			if ($parent_id > 0) {
				$entry['parent_code'] = 'oc-cat-' . $parent_id;
			}

			$out[] = $entry;
		}

		return $out;
	}

	private function truncateUtf8String(string $value, int $max_chars): string {
		if ($max_chars < 1) {
			return '';
		}

		if (function_exists('mb_strlen') && function_exists('mb_substr')) {
			$len = mb_strlen($value, 'UTF-8');

			if ($len <= $max_chars) {
				return $value;
			}

			return mb_substr($value, 0, $max_chars, 'UTF-8');
		}

		if (strlen($value) <= $max_chars) {
			return $value;
		}

		return substr($value, 0, $max_chars);
	}

	/**
	 * Same body as create, plus Omnivore retailer product id for POST /product/update.
	 *
	 * @param array<string, mixed> $product OpenCart getProduct row
	 *
	 * @return array<string, mixed>
	 */
	private function buildOmnivoreUpdateProductPayload(array $product, int $omnivore_product_id): array {
		$payload = $this->buildOmnivoreCreateProductPayload($product);
		$payload['id'] = $omnivore_product_id;

		return $payload;
	}

	/**
	 * Effective ex-tax unit sell price: active special (qty 1), else active non-special discount (qty 1), else base price.
	 * Uses the same product_discount rules as catalog (type P / S / fixed).
	 */
	private function resolveOmnivoreEffectiveSellExTaxAmount(int $product_id, float $base_ex_tax): float {
		$this->load->model('catalog/product');

		$discounts = $this->model_catalog_product->getDiscounts($product_id);
		$customer_group_id = (int)$this->config->get('config_customer_group_id');

		if ($customer_group_id < 1) {
			$customer_group_id = 1;
		}

		$special = $this->pickActiveProductDiscountUnitPrice($base_ex_tax, $discounts, $customer_group_id, true, 1);

		if ($special !== null) {
			return max(0.0, $special);
		}

		$discounted = $this->pickActiveProductDiscountUnitPrice($base_ex_tax, $discounts, $customer_group_id, false, 1);

		if ($discounted !== null) {
			return max(0.0, $discounted);
		}

		return $base_ex_tax;
	}

	/**
	 * @param array<int, array<string, mixed>> $discounts
	 */
	private function pickActiveProductDiscountUnitPrice(
		float $base_ex_tax,
		array $discounts,
		int $customer_group_id,
		bool $want_special,
		int $quantity
	): ?float {
		$candidates = [];

		foreach ($discounts as $row) {
			if ((int)($row['customer_group_id'] ?? 0) !== $customer_group_id) {
				continue;
			}

			if ((int)($row['quantity'] ?? 0) !== $quantity) {
				continue;
			}

			$is_special = (int)($row['special'] ?? 0) === 1;

			if ($is_special !== $want_special) {
				continue;
			}

			if (!$this->isProductDiscountRowCurrentlyActive($row)) {
				continue;
			}

			$candidates[] = $row;
		}

		if ($candidates === []) {
			return null;
		}

		usort(
			$candidates,
			static function (array $a, array $b): int {
				$pa = (int)($a['priority'] ?? 0);
				$pb = (int)($b['priority'] ?? 0);

				if ($pa !== $pb) {
					return $pa <=> $pb;
				}

				$fa = (float)($a['price'] ?? 0);
				$fb = (float)($b['price'] ?? 0);

				if ($fa === $fb) {
					return 0;
				}

				return ($fa < $fb) ? -1 : 1;
			}
		);

		return $this->computeProductDiscountUnitExTax($base_ex_tax, $candidates[0]);
	}

	/**
	 * @param array<string, mixed> $row product_discount row
	 */
	private function isProductDiscountRowCurrentlyActive(array $row): bool {
		$start = trim((string)($row['date_start'] ?? ''));
		$end = trim((string)($row['date_end'] ?? ''));
		$now = time();

		if ($start !== '' && $start !== '0000-00-00' && $start !== '0000-00-00 00:00:00') {
			$ts = strtotime($start);

			if ($ts !== false && $ts > $now) {
				return false;
			}
		}

		if ($end !== '' && $end !== '0000-00-00' && $end !== '0000-00-00 00:00:00') {
			$ts = strtotime($end);

			if ($ts !== false && $ts < $now) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $row product_discount row
	 */
	private function computeProductDiscountUnitExTax(float $base_ex_tax, array $row): float {
		$type = (string)($row['type'] ?? '');
		$p = (float)($row['price'] ?? 0);

		switch ($type) {
			case 'P':
				return round($base_ex_tax - ($base_ex_tax * ($p / 100.0)), 4);

			case 'S':
				return round($base_ex_tax - $p, 4);

			default:
				return round($p, 4);
		}
	}

	/**
	 * rrp_price: retail_price when set; else base list price when sell is below base (special/discount was/now).
	 *
	 * @param array<string, mixed> $product
	 *
	 * @return array{with_tax: string, without_tax: string, tax: string, currency: string}|null
	 */
	private function buildOmnivoreRrpVariantBreakdown(array $product, float $base_ex_tax, float $sell_ex_tax): ?array {
		$tax_class_id = (int)($product['tax_class_id'] ?? 0);
		$retail_without = round((float)($product['retail_price'] ?? 0), 4);

		if ($retail_without > 0.0) {
			return $this->buildOmnivoreMoneyBreakdownFromExTaxAmount($retail_without, $tax_class_id);
		}

		if ($base_ex_tax > 0.0 && $sell_ex_tax + 0.00001 < $base_ex_tax) {
			return $this->buildOmnivoreMoneyBreakdownFromExTaxAmount($base_ex_tax, $tax_class_id);
		}

		return null;
	}

	/**
	 * @return array{with_tax: string, without_tax: string, tax: string, currency: string}
	 */
	private function buildOmnivoreMoneyBreakdownFromExTaxAmount(float $amount_ex_tax, int $tax_class_id): array {
		$tax_amount = 0.0;

		if ($tax_class_id > 0) {
			$tax_lib = new \Opencart\System\Library\Cart\Tax($this->registry);
			$tax_lib->setStoreAddress(
				(int)$this->config->get('config_country_id'),
				(int)$this->config->get('config_zone_id')
			);
			$tax_amount = (float)$tax_lib->getTax($amount_ex_tax, $tax_class_id);
		}

		$without = round($amount_ex_tax, 2);
		$tax = round($tax_amount, 2);
		$with = round($without + $tax, 2);

		$currency = strtoupper(trim((string)$this->config->get('config_currency')));

		if (strlen($currency) !== 3) {
			$currency = 'AUD';
		}

		return [
			'with_tax'    => sprintf('%.2f', $with),
			'without_tax' => sprintf('%.2f', $without),
			'tax'         => sprintf('%.2f', $tax),
			'currency'    => $currency
		];
	}

	/**
	 * @param array<string, mixed> $product
	 */
	/**
	 * Public catalog URL for Omnivore ORDER_CREATED webhook (set this in Omnivore configuration).
	 */
	private function getOmnivoreOrderWebhookUrl(): string {
		$base = '';

		if (defined('HTTPS_CATALOG') && HTTPS_CATALOG !== '') {
			$base = rtrim((string)HTTPS_CATALOG, '/');
		} elseif (defined('HTTP_CATALOG') && HTTP_CATALOG !== '') {
			$base = rtrim((string)HTTP_CATALOG, '/');
		}

		if ($base === '') {
			return '';
		}

		return $base . '/index.php?route=extension/omnivore/catalog/webhook.orderCreated';
	}

	private function getProductAbsoluteImageUrl(array $product): string {
		$rel = isset($product['image']) ? trim((string)$product['image']) : '';

		if ($rel === '' || $rel === 'no_image.png') {
			return '';
		}

		$path = html_entity_decode($rel, ENT_QUOTES, 'UTF-8');

		if ($path === '' || !is_file(DIR_IMAGE . $path)) {
			return '';
		}

		$base = '';

		if (defined('HTTPS_CATALOG') && HTTPS_CATALOG !== '') {
			$base = rtrim((string)HTTPS_CATALOG, '/');
		} elseif (defined('HTTP_CATALOG') && HTTP_CATALOG !== '') {
			$base = rtrim((string)HTTP_CATALOG, '/');
		}

		if ($base === '') {
			return '';
		}

		$norm = str_replace('\\', '/', $path);
		$parts = explode('/', $norm);
		$encoded = implode('/', array_map('rawurlencode', $parts));

		return $base . '/image/' . $encoded;
	}

	/**
	 * @param array<string, mixed> $result
	 */
	private function resolveOmnivoreListingStatusFromCreateResponse(array $result): string {
		$candidates = [$result];

		if (isset($result['data']) && is_array($result['data'])) {
			$candidates[] = $result['data'];
		}

		if (isset($result['product']) && is_array($result['product'])) {
			$candidates[] = $result['product'];
		}

		foreach ($candidates as $row) {
			foreach (['listingStatus', 'listing_status', 'status', 'state'] as $k) {
				if (!empty($row[$k]) && (is_string($row[$k]) || is_numeric($row[$k]))) {
					return trim((string)$row[$k]);
				}
			}

			if (isset($row['active'])) {
				return $row['active'] ? 'Active' : 'Inactive';
			}
		}

		return 'Listed';
	}

	/**
	 * Extract Omnivore internal product id from POST /product/create JSON (shape varies by wrapper).
	 *
	 * @param array<string, mixed> $result
	 */
	private function parseOmnivoreProductIdFromCreateResponse(array $result): int {
		$candidates = [$result];

		if (isset($result['data']) && is_array($result['data'])) {
			$candidates[] = $result['data'];
		}

		if (isset($result['product']) && is_array($result['product'])) {
			$candidates[] = $result['product'];
		}

		foreach ($candidates as $row) {
			foreach (['id', 'product_id', 'sku_id'] as $k) {
				if (!isset($row[$k])) {
					continue;
				}

				if (is_numeric($row[$k])) {
					$id = (int)$row[$k];

					if ($id > 0) {
						return $id;
					}
				}
			}

			if (isset($row['variants'][0]) && is_array($row['variants'][0])) {
				$v = $row['variants'][0];

				foreach (['id', 'product_id', 'sku_id'] as $k) {
					if (isset($v[$k]) && is_numeric($v[$k])) {
						$id = (int)$v[$k];

						if ($id > 0) {
							return $id;
						}
					}
				}
			}
		}

		if (isset($result['products'][0]) && is_array($result['products'][0])) {
			$p = $result['products'][0];

			foreach (['id', 'product_id', 'sku_id'] as $k) {
				if (isset($p[$k]) && is_numeric($p[$k])) {
					$id = (int)$p[$k];

					if ($id > 0) {
						return $id;
					}
				}
			}
		}

		if (isset($result['variants'][0]) && is_array($result['variants'][0])) {
			$v = $result['variants'][0];

			foreach (['id', 'product_id', 'sku_id'] as $k) {
				if (isset($v[$k]) && is_numeric($v[$k])) {
					$id = (int)$v[$k];

					if ($id > 0) {
						return $id;
					}
				}
			}
		}

		return 0;
	}

	/**
	 * JSON API status (same check as dashboard card) for "Check connection".
	 */
	public function apiStatus(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$json = [];

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$json['success'] = true;
			$metrics = $this->getDashboardMetrics();
			$json = array_merge($json, $metrics);
			$json = array_merge($json, $this->getApiStatusCardData());
			$json = array_merge($json, $this->getListingSyncCardsData($metrics));
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Records a manual sync time and returns refreshed dashboard JSON (same shape as apiStatus).
	 */
	public function manualSync(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$json['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('manual.sync', 'denied', (string)$json['error']);
		} else {
			$code = 'module_omnivore_api_connector';
			$store_id = (int)$this->config->get('config_store_id');
			$now = time();
			$now_str = (string)$now;

			foreach (['module_omnivore_api_connector_last_product_sync', 'module_omnivore_api_connector_last_order_sync'] as $key) {
				$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '" . (int)$store_id . "' AND `code` = '" . $this->db->escape($code) . "' AND `key` = '" . $this->db->escape($key) . "'");
				$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '" . (int)$store_id . "', `code` = '" . $this->db->escape($code) . "', `key` = '" . $this->db->escape($key) . "', `value` = '" . $this->db->escape($now_str) . "', `serialized` = '0'");
			}

			$json['success'] = true;
			$json['message'] = $this->language->get('text_manual_sync_done');

			$metrics = $this->getDashboardMetrics();
			$json = array_merge($json, $metrics);
			$json = array_merge($json, $this->getApiStatusCardData());
			$json = array_merge($json, $this->getListingSyncCardsData($metrics, [
				'last_product_sync' => $now,
				'last_order_sync' => $now
			]));

			$this->auditOmnivorePush('manual.sync', 'success', (string)$json['message']);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * @param array<string, mixed> $metrics
	 * @param array<string, int>   $overrides last_product_sync / last_order_sync unix timestamps
	 *
	 * @return array<string, string>
	 */
	private function getListingSyncCardsData(array $metrics, array $overrides = []): array {
		$dash = (string)$this->language->get('text_not_applicable');

		$cfg_active = $this->config->get('module_omnivore_api_connector_listing_active_count');
		if ($cfg_active !== null && $cfg_active !== '') {
			$listing_active_display = (string)(int)$cfg_active;
		} elseif (!empty($metrics['dashboard_metrics_available'])) {
			$listing_active_display = (string)(int)$metrics['stat_products'];
		} else {
			$listing_active_display = $dash;
		}

		$listing_inactive_display = (string)(int)($this->config->get('module_omnivore_api_connector_listing_inactive_count') ?? 0);
		$listing_errors_display = (string)(int)($metrics['stat_sync_errors'] ?? 0);

		$lp = isset($overrides['last_product_sync'])
			? (int)$overrides['last_product_sync']
			: (int)($this->config->get('module_omnivore_api_connector_last_product_sync') ?? 0);
		$lo = isset($overrides['last_order_sync'])
			? (int)$overrides['last_order_sync']
			: (int)($this->config->get('module_omnivore_api_connector_last_order_sync') ?? 0);

		return [
			'listing_active_display' => $listing_active_display,
			'listing_inactive_display' => $listing_inactive_display,
			'listing_errors_display' => $listing_errors_display,
			'sync_last_product_display' => $this->formatSyncTimeAgo($lp),
			'sync_last_order_display' => $this->formatSyncTimeAgo($lo)
		];
	}

	private function formatSyncTimeAgo(int $ts): string {
		if ($ts <= 0) {
			return (string)$this->language->get('text_sync_never');
		}

		$diff = time() - $ts;

		if ($diff < 60) {
			return (string)$this->language->get('text_sync_just_now');
		}

		if ($diff < 3600) {
			return sprintf($this->language->get('text_sync_ago_minutes'), (int)floor($diff / 60));
		}

		if ($diff < 86400) {
			return sprintf($this->language->get('text_sync_ago_hours'), (int)floor($diff / 3600));
		}

		return sprintf($this->language->get('text_sync_ago_days'), (int)floor($diff / 86400));
	}

	/**
	 * @return array<string, mixed>
	 */
	private function getApiStatusCardData(): array {
		$module_status = (int)$this->config->get('module_omnivore_api_connector_status');

		$omnivore = $this->createOmnivoreClient();

		if ($omnivore === null) {
			return [
				'api_status_connected' => false,
				'api_status_message' => $this->language->get('text_omnivore_need_credentials'),
				'api_status_details' => '',
				'api_status_http_display' => $this->language->get('text_not_applicable'),
				'api_status_badge' => 'danger',
				'api_status_label' => $this->language->get('text_api_fail')
			];
		}

		$api_test = $omnivore->testCredentials();

		$data = [
			'api_status_connected' => $api_test['connected'],
			'api_status_message' => $api_test['message'],
			'api_status_details' => $api_test['details'] ?? ''
		];

		$http_code = $api_test['http_code'] ?? null;
		$data['api_status_http_display'] = $http_code !== null
			? (string)(int)$http_code
			: $this->language->get('text_not_applicable');

		$data['api_status_badge'] = $api_test['connected'] ? 'success' : 'danger';
		$data['api_status_label'] = $api_test['connected']
			? $this->language->get('text_api_ok')
			: $this->language->get('text_api_fail');

		if (!$module_status && $api_test['connected']) {
			$data['api_status_badge'] = 'warning';
			$data['api_status_label'] = $this->language->get('text_api_ok');
			$data['api_status_message'] .= ' — ' . $this->language->get('text_module_disabled_api_ok');
		}

		return $data;
	}

	public function save(): void {
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$base_url = isset($this->request->post['module_omnivore_api_connector_api_base_url'])
				? trim((string)$this->request->post['module_omnivore_api_connector_api_base_url'])
				: '';

			if ($base_url !== '' && filter_var($base_url, FILTER_VALIDATE_URL) === false) {
				$json['error'] = $this->language->get('error_api_base_url');
			}
		}

		if (!$json) {
			$map_raw = isset($this->request->post['module_omnivore_api_connector_order_history_status_map'])
				? trim((string)$this->request->post['module_omnivore_api_connector_order_history_status_map'])
				: '{}';

			if ($map_raw === '') {
				$map_raw = '{}';
			}

			$decoded_map = json_decode($map_raw, true);

			if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded_map)) {
				$json['error'] = $this->language->get('error_order_history_status_map_json');
			} else {
				foreach ($decoded_map as $k => $v) {
					if (!is_string($k) && !is_int($k)) {
						$json['error'] = $this->language->get('error_order_history_status_map_json');

						break;
					}

					if (is_array($v)) {
						$json['error'] = $this->language->get('error_order_history_status_map_json');

						break;
					}

					if (!is_string($v) && !is_scalar($v)) {
						$json['error'] = $this->language->get('error_order_history_status_map_json');

						break;
					}
				}
			}

			if (!$json) {
				$this->request->post['module_omnivore_api_connector_order_history_status_map'] = json_encode(
					$decoded_map,
					JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
				);
			}
		}

		if (!$json) {
			$this->load->model('setting/setting');

			if (isset($this->request->post['module_omnivore_api_connector_retailer_code'])) {
				$this->request->post['module_omnivore_api_connector_retailer_code'] = trim((string)$this->request->post['module_omnivore_api_connector_retailer_code']);
			}

			if (isset($this->request->post['module_omnivore_api_connector_session_cookie'])) {
				$this->request->post['module_omnivore_api_connector_session_cookie'] = trim((string)$this->request->post['module_omnivore_api_connector_session_cookie']);
			}

			if (isset($this->request->post['module_omnivore_api_connector_webhook_secret'])) {
				$this->request->post['module_omnivore_api_connector_webhook_secret'] = trim((string)$this->request->post['module_omnivore_api_connector_webhook_secret']);
			}

			$this->model_setting_setting->editSetting('module_omnivore_api_connector', $this->request->post);

			$this->ensureCatalogOrderHistoryPushEvent($this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Ensures the Omnivore extension library class is loadable.
	 */
	private function ensureOmnivoreLibraryLoaded(): bool {
		$class = '\Opencart\System\Library\Extension\Omnivore\OmnivoreV2';

		if (class_exists($class, false)) {
			return true;
		}

		$ext_file = DIR_EXTENSION . 'omnivore/system/library/omnivore_v2.php';
		if (is_file($ext_file)) {
			require_once $ext_file;
		}

		return class_exists($class, false);
	}

	/**
	 * Configured API host, or Omnivore default when empty.
	 */
	private function getResolvedApiBaseUrl(): string {
		$url = trim((string)$this->config->get('module_omnivore_api_connector_api_base_url'));

		if ($url === '') {
			return $this->getOmnivoreDefaultBaseUrl();
		}

		return rtrim($url, '/');
	}

	/**
	 * Library default host.
	 */
	private function getOmnivoreDefaultBaseUrl(): string {
		if (!$this->ensureOmnivoreLibraryLoaded()) {
			// Safe fallback if extension library is missing on disk.
			return 'https://m2.omnivore.com.au';
		}

		return \Opencart\System\Library\Extension\Omnivore\OmnivoreV2::DEFAULT_BASE_URL;
	}

	/**
	 * Operational dashboard: today's figures, the work queue, a 7-day trend, and recent orders.
	 * Counts come from the local order cache and product table so each number opens the same filtered list.
	 *
	 * @return array<string, mixed>
	 */
	private function getOperationalDashboardData(): array {
		$this->ensureOmnivoreProductColumns();

		$token = 'user_token=' . $this->session->data['user_token'];
		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		$today = date('Y-m-d');
		$range = $this->resolveDashboardDateRange();
		$from = $range['from'];
		$to = $range['to'];
		$currency = (string)$this->config->get('config_currency');

		$open_statuses = [
			'created',
			'invoiced',
			'processed',
			'pending-shipped',
			'hold',
			'pending-payment-confirmed',
			'pending-retailer-confirmation'
		];
		$cancellation_statuses = ['retailer-cancellation', 'cancelled', 'canceled'];
		$new_statuses = ['created', 'pending-retailer-confirmation'];

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$today_summary = $this->model_extension_omnivore_sale_api_order->summarizeOrders($retailer, $from, $to);
		$previous_summary = $this->model_extension_omnivore_sale_api_order->summarizeOrders($retailer, $range['previous_from'], $range['previous_to']);
		$open_summary = $this->model_extension_omnivore_sale_api_order->summarizeOrders($retailer, $from, $to, $open_statuses);
		$cancellation_summary = $this->model_extension_omnivore_sale_api_order->summarizeOrders($retailer, $from, $to, $cancellation_statuses);
		$new_orders = $this->model_extension_omnivore_sale_api_order->getTotalOrders([
			'retailer_code' => $retailer,
			'filter_status' => implode(',', $new_statuses)
		]);
		$invoiced_orders = $this->model_extension_omnivore_sale_api_order->getTotalOrders([
			'retailer_code' => $retailer,
			'filter_status' => 'invoiced'
		]);
		$processed_orders = $this->model_extension_omnivore_sale_api_order->getTotalOrders([
			'retailer_code' => $retailer,
			'filter_status' => 'processed'
		]);
		$shipped_orders = $this->model_extension_omnivore_sale_api_order->getTotalOrders([
			'retailer_code' => $retailer,
			'filter_status' => 'shipped'
		]);

		$this->load->model('catalog/product');
		$active_listings = $this->model_catalog_product->getTotalProducts([
			'filter_omnivore_listing_status' => 'active',
			'filter_quantity_column'         => 'omnivore_quantity'
		]);
		$inactive_listings = $this->model_catalog_product->getTotalProducts([
			'filter_omnivore_listing_status' => 'inactive',
			'filter_quantity_column'         => 'omnivore_quantity'
		]);
		$out_of_stock_listings = $this->model_catalog_product->getTotalProducts([
			'filter_omnivore_listing_status' => 'active',
			'filter_quantity_column'         => 'omnivore_quantity',
			'filter_quantity_from'           => '0',
			'filter_quantity_to'             => '0'
		]);
		$unlisted_products = $this->model_catalog_product->getTotalProducts([
			'filter_omnivore_listing_status' => 'not_listed'
		]);
		$last_product_sync = (int)($this->config->get('module_omnivore_api_connector_last_product_sync') ?? 0);
		$last_order_sync = (int)($this->config->get('module_omnivore_api_connector_last_order_sync') ?? 0);
		$stale_after = 86400;

		$dates = $range['dates'];

		$counts_by_date = $this->model_extension_omnivore_sale_api_order->getOrderCountsByDates($retailer, $dates);
		$max_count = 0;

		foreach ($counts_by_date as $count) {
			if ($count > $max_count) {
				$max_count = $count;
			}
		}

		$chart_days = [];

		foreach ($dates as $date) {
			$count = (int)($counts_by_date[$date] ?? 0);
			$chart_days[] = [
				'label'  => date('D', strtotime($date)),
				'day'    => date('j M', strtotime($date)),
				'count'  => $count,
				'height' => $max_count > 0 ? (int)max(8, round($count / $max_count * 100)) : 0,
				'href'   => $this->url->link(
					'extension/omnivore/module/omnivore_api_connector.orders',
					$token . '&filter_date_from=' . $date . '&filter_date_to=' . $date
				)
			];
		}

		$this->load->model('extension/omnivore/localisation/order_status');
		$this->model_extension_omnivore_localisation_order_status->ensureTable();
		$status_names = $this->model_extension_omnivore_localisation_order_status->getNameMap();

		$recent_orders = [];

		foreach ($this->model_extension_omnivore_sale_api_order->getOrders([
			'retailer_code' => $retailer,
			'sort'          => 'oao.created_unix',
			'order'         => 'DESC',
			'start'         => 0,
			'limit'         => 5
		]) as $row) {
			$status = (string)($row['status'] ?? '');
			$order_currency = trim((string)($row['currency_code'] ?? ''));

			if ($order_currency === '') {
				$order_currency = $currency;
			}

			$oid = (int)($row['omnivore_order_id'] ?? 0);
			$recent_orders[] = [
				'order_number' => (string)($row['order_number'] ?? '') !== '' ? (string)$row['order_number'] : (string)$oid,
				'customer'     => (string)($row['customer_name'] ?? ''),
				'status'       => $status_names[$status] ?? $status,
				'total'        => $this->currency->format((float)($row['total'] ?? 0), $order_currency, 0),
				'date'         => !empty($row['created_unix']) ? date('j M, H:i', (int)$row['created_unix']) : '',
				'href'         => $this->url->link(
					'extension/omnivore/sale/order.info',
					$token . '&omnivore_order_id=' . $oid
				)
			];
		}

		$against_yesterday = $range['days'] === 1 && $from === $today;
		$orders_today_delta = $this->formatDashboardDelta((float)$today_summary['orders'], (float)$previous_summary['orders'], false, $currency, $against_yesterday);
		$sales_today_delta = $this->formatDashboardDelta((float)$today_summary['sales'], (float)$previous_summary['sales'], true, $currency, $against_yesterday);
		$range_label_from = date('j M Y', strtotime($from));
		$range_label_to = date('j M Y', strtotime($to));

		return [
			'text_stat_orders_today'          => $against_yesterday ? $this->language->get('text_stat_orders_today') : $this->language->get('text_stat_orders'),
			'text_stat_sales_today'           => $against_yesterday ? $this->language->get('text_stat_sales_today') : $this->language->get('text_stat_sales'),
			'text_date_start'                 => $this->language->get('text_date_start'),
			'text_date_end'                   => $this->language->get('text_date_end'),
			'button_apply_dates'              => $this->language->get('button_apply_dates'),
			'text_stat_open_orders'           => $this->language->get('text_stat_open_orders'),
			'text_stat_cancellations'         => $this->language->get('text_stat_cancellations'),
			'text_stat_open_orders_hint'      => $this->language->get('text_stat_open_orders_hint'),
			'text_stat_cancellations_hint'    => $this->language->get('text_stat_cancellations_hint'),
			'text_queue_new_orders'           => $this->language->get('text_queue_new_orders'),
			'text_queue_invoiced'             => $status_names['invoiced'] ?? $this->language->get('text_queue_invoiced'),
			'text_queue_processed'            => $status_names['processed'] ?? $this->language->get('text_queue_processed'),
			'text_queue_shipped'              => $status_names['shipped'] ?? $this->language->get('text_queue_shipped'),
			'text_product_card'               => $this->language->get('text_product_card'),
			'text_product_active'             => $this->language->get('text_omnivore_status_active'),
			'text_product_inactive'           => $this->language->get('text_omnivore_status_inactive'),
			'text_product_out_of_stock'       => $this->language->get('text_product_out_of_stock'),
			'text_product_unlisted'           => $this->language->get('text_product_unlisted'),
			'text_chart_title'                => $from === $to
				? sprintf($this->language->get('text_chart_day'), $range_label_from)
				: sprintf($this->language->get('text_chart_range'), $range_label_from, $range_label_to),
			'text_recent_orders'              => $this->language->get('text_recent_orders'),
			'text_no_recent_orders'           => $this->language->get('text_no_recent_orders'),
			'text_view_orders'                => $this->language->get('text_view_orders'),
			'text_open_settings'              => $this->language->get('text_open_settings'),
			'text_view_logs'                  => $this->language->get('text_view_logs'),
			'text_sync_activity_title'        => $this->language->get('text_sync_activity_title'),
			'text_last_product_sync'          => $this->language->get('text_last_product_sync'),
			'text_last_order_sync'            => $this->language->get('text_last_order_sync'),
			'text_connection_status'          => $this->language->get('text_connection_status'),
			'text_run_manual_sync'            => $this->language->get('text_run_manual_sync'),
			'text_api_http_status'            => $this->language->get('text_api_http_status'),
			'column_order'                    => $this->language->get('column_dashboard_order'),
			'column_customer'                 => $this->language->get('column_dashboard_customer'),
			'column_status'                   => $this->language->get('column_dashboard_status'),
			'column_total'                    => $this->language->get('column_dashboard_total'),
			'column_date'                     => $this->language->get('column_dashboard_date'),
			'filter_date_from'                => $from,
			'filter_date_to'                  => $to,
			'dashboard_url'                   => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', $token, true),
			'stat_orders_today'               => (int)$today_summary['orders'],
			'stat_orders_today_delta'         => $orders_today_delta['text'],
			'stat_orders_today_delta_class'   => $orders_today_delta['class'],
			'stat_sales_today'                => $this->currency->format((float)$today_summary['sales'], $currency, 0),
			'stat_sales_today_delta'          => $sales_today_delta['text'],
			'stat_sales_today_delta_class'    => $sales_today_delta['class'],
			'stat_open_orders'                => (int)$open_summary['orders'],
			'stat_cancellations'              => (int)$cancellation_summary['orders'],
			'stat_active_listings'            => (int)$active_listings,
			'stat_inactive_listings'          => (int)$inactive_listings,
			'stat_out_of_stock'               => (int)$out_of_stock_listings,
			'stat_unlisted'                   => (int)$unlisted_products,
			'queue_new_orders'                => (int)$new_orders,
			'queue_invoiced'                  => (int)$invoiced_orders,
			'queue_processed'                 => (int)$processed_orders,
			'queue_shipped'                   => (int)$shipped_orders,
			'chart_days'                      => $chart_days,
			'recent_orders'                   => $recent_orders,
			'sync_last_product_display'       => $this->formatSyncTimeAgo($last_product_sync),
			'sync_last_order_display'         => $this->formatSyncTimeAgo($last_order_sync),
			'sync_product_stale'              => $last_product_sync <= 0 || (time() - $last_product_sync) > $stale_after,
			'sync_order_stale'                => $last_order_sync <= 0 || (time() - $last_order_sync) > $stale_after,
			'sync_overdue_message'            => $last_order_sync <= 0
				? $this->language->get('text_sync_never_warning')
				: sprintf($this->language->get('text_sync_overdue'), $this->formatSyncTimeAgo($last_order_sync)),
			'orders_today_url'                => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token . '&filter_date_from=' . $from . '&filter_date_to=' . $to),
			'open_orders_url'                 => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token . '&filter_status=' . rawurlencode(implode(',', $open_statuses)) . '&filter_date_from=' . $from . '&filter_date_to=' . $to),
			'cancellations_url'               => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token . '&filter_status=' . rawurlencode(implode(',', $cancellation_statuses)) . '&filter_date_from=' . $from . '&filter_date_to=' . $to),
			'active_listings_url'             => $this->url->link('extension/omnivore/module/omnivore_api_connector.products', $token . '&filter_omnivore_listing_status=active'),
			'inactive_listings_url'           => $this->url->link('extension/omnivore/module/omnivore_api_connector.products', $token . '&filter_omnivore_listing_status=inactive'),
			'out_of_stock_url'                => $this->url->link('extension/omnivore/module/omnivore_api_connector.products', $token . '&filter_omnivore_listing_status=active&filter_quantity_from=0&filter_quantity_to=0'),
			'unlisted_url'                    => $this->url->link('extension/omnivore/module/omnivore_api_connector.products', $token . '&filter_omnivore_listing_status=not_listed'),
			'new_orders_url'                  => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token . '&filter_status=' . rawurlencode(implode(',', $new_statuses))),
			'invoiced_orders_url'             => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token . '&filter_status=invoiced'),
			'processed_orders_url'            => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token . '&filter_status=processed'),
			'shipped_orders_url'              => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token . '&filter_status=shipped'),
			'logs_url'                        => $this->url->link('extension/omnivore/module/omnivore_api_connector.logs', $token),
			'settings_url'                    => $this->url->link('extension/omnivore/module/omnivore_api_connector', $token),
			'orders_url'                      => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token),
			'manual_sync_url'                 => $this->url->link('extension/omnivore/module/omnivore_api_connector.manualSync', $token)
		];
	}

	/**
	 * Selected dashboard range. First load is the last 7 days, ending today. Compared with the previous stretch of the same length.
	 *
	 * @return array{from: string, to: string, previous_from: string, previous_to: string, days: int, dates: array<int, string>}
	 */
	private function resolveDashboardDateRange(): array {
		$from = (string)($this->request->get['filter_date_from'] ?? '');
		$to = (string)($this->request->get['filter_date_to'] ?? '');
		$has_from = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $from);
		$has_to = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $to);

		if (!$has_from && !$has_to) {
			$to = date('Y-m-d');
			$from = date('Y-m-d', strtotime($to . ' -6 days'));
		} else {
			if (!$has_from) {
				$from = date('Y-m-d');
			}

			if (!$has_to) {
				$to = date('Y-m-d');
			}
		}

		if ($from > $to) {
			$swap = $from;
			$from = $to;
			$to = $swap;
		}

		$start = new \DateTimeImmutable($from);
		$end = new \DateTimeImmutable($to);
		$days = (int)$start->diff($end)->days + 1;

		if ($days > 366) {
			$start = $end->modify('-365 days');
			$from = $start->format('Y-m-d');
			$days = 366;
		}

		$previous_to = $start->modify('-1 day');
		$previous_from = $previous_to->modify('-' . ($days - 1) . ' days');

		$dates = [];
		$cursor = $start;

		while ($cursor <= $end) {
			$dates[] = $cursor->format('Y-m-d');
			$cursor = $cursor->modify('+1 day');
		}

		return [
			'from'          => $from,
			'to'            => $to,
			'previous_from' => $previous_from->format('Y-m-d'),
			'previous_to'   => $previous_to->format('Y-m-d'),
			'days'          => $days,
			'dates'         => $dates
		];
	}

	/**
	 * @return array{text: string, class: string}
	 */
	private function formatDashboardDelta(float $current, float $previous, bool $money, string $currency, bool $against_yesterday = true): array {
		$diff = $current - $previous;
		$same_key = $against_yesterday ? 'text_vs_yesterday_same' : 'text_vs_period_same';
		$up_key = $against_yesterday ? 'text_vs_yesterday_up' : 'text_vs_period_up';
		$down_key = $against_yesterday ? 'text_vs_yesterday_down' : 'text_vs_period_down';

		if (abs($diff) < ($money ? 0.005 : 0.5)) {
			return [
				'text'  => (string)$this->language->get($same_key),
				'class' => 'text-body-secondary'
			];
		}

		$amount = $money
			? $this->currency->format(abs($diff), $currency, 0)
			: (string)(int)abs($diff);

		if ($diff > 0) {
			return [
				'text'  => sprintf($this->language->get($up_key), $amount),
				'class' => 'text-success'
			];
		}

		return [
			'text'  => sprintf($this->language->get($down_key), $amount),
			'class' => 'text-danger'
		];
	}

	/**
	 * @return array<string, int|string>
	 */
	private function getDashboardMetrics(): array {
		$dash = (string)$this->language->get('text_not_applicable');

		$out = [
			'dashboard_metrics_available' => false,
			'stat_products' => $dash,
			'stat_orders_total' => $dash,
			'stat_orders_pending' => $dash,
			'stat_sync_errors' => (int)($this->config->get('module_omnivore_api_connector_sync_error_count') ?? 0)
		];

		$omnivore = $this->createOmnivoreClient();
		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($omnivore === null || $retailer === '') {
			return $out;
		}

		$out['dashboard_metrics_available'] = true;
		$out['stat_products'] = 0;
		$out['stat_orders_total'] = 0;
		$out['stat_orders_pending'] = 0;

		$products = $omnivore->listProducts($retailer, ['offset' => 0, 'max' => 0]);

		if ($products !== false) {
			$out['stat_products'] = $this->extractOmnivoreListTotal($products, 'products');
		}

		$orders = $omnivore->listOrders($retailer, ['offset' => 0, 'max' => 0]);

		if ($orders !== false) {
			$out['stat_orders_total'] = $this->extractOmnivoreListTotal($orders, 'orders');
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();
		$out['stat_orders_pending'] = $this->model_extension_omnivore_sale_api_order->getTotalOrders([
			'retailer_code' => $retailer,
			'filter_status' => 'created'
		]);

		return $out;
	}

	private function createOmnivoreClient(): ?\Opencart\System\Library\Extension\Omnivore\OmnivoreV2 {
		$client_id = trim((string)$this->config->get('module_omnivore_api_connector_client_id'));
		$client_secret = trim((string)$this->config->get('module_omnivore_api_connector_client_secret'));

		if ($client_id === '' || $client_secret === '') {
			return null;
		}

		if (!$this->ensureOmnivoreLibraryLoaded()) {
			return null;
		}

		return new \Opencart\System\Library\Extension\Omnivore\OmnivoreV2(
			$client_id,
			$client_secret,
			$this->getResolvedApiBaseUrl(),
			\Opencart\System\Library\Extension\Omnivore\OmnivoreV2::DEFAULT_TIMEOUT,
			false,
			false,
			trim((string)$this->config->get('module_omnivore_api_connector_retailer_code')),
			'',
			trim((string)($this->config->get('module_omnivore_api_connector_session_cookie') ?? ''))
		);
	}

	/**
	 * @param array<string, mixed> $body
	 */
	private function extractOmnivoreListTotal(array $body, string $listKey): int {
		foreach (['total', 'totalCount', 'totalResults', 'recordCount', 'totalRecords', 'count', 'size'] as $k) {
			if (isset($body[$k]) && is_numeric($body[$k])) {
				return (int)$body[$k];
			}
		}

		if (isset($body['data']) && is_array($body['data'])) {
			$t = $this->extractOmnivoreListTotal($body['data'], $listKey);

			if ($t > 0) {
				return $t;
			}
		}

		if (isset($body[$listKey]) && is_array($body[$listKey])) {
			return count($body[$listKey]);
		}

		return 0;
	}
}

