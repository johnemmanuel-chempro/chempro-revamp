<?php

namespace Opencart\Admin\Model\Common;

/**
 * Fetches dashboard stats from local DB and remote store APIs.
 */
class DashboardAllsites extends \Opencart\System\Engine\Model {

	/**
	 * @return list<array<string, mixed>>
	 */
	public function getSites(): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "dashboard_allsite` ORDER BY `sort_order` ASC, `site_id` ASC");

		if (!$query->num_rows) {
			return [$this->getDefaultLocalSite()];
		}

		$sites = [];

		foreach ($query->rows as $row) {
			$site_id = (int)$row['site_id'];

			$sites[] = [
				'code'                  => (string)$row['code'],
				'name'                  => (string)$row['name'],
				'url'                   => (string)$row['url'],
				'api_key'               => (string)$row['api_key'],
				'api_username'          => (string)$row['api_username'],
				'local'                 => !empty($row['local']),
				'status'                => (int)$row['status'],
				'default_orders_status' => $this->getSiteStatusIds($site_id, 'orders'),
				'default_sales_status'  => $this->getSiteStatusIds($site_id, 'sales')
			];
		}

		return $sites;
	}

	/**
	 * @return array{sites: list<array<string, mixed>>, location_status: int}
	 */
	public function getFormConfig(): array {
		return [
			'sites'           => $this->getSites(),
			'location_status' => $this->isLocationEnabled() ? 1 : 0
		];
	}

	/**
	 * Orders by location section (and its API calls). Default: enabled.
	 */
	public function isLocationEnabled(): bool {
		$value = $this->config->get('dashboard_allsites_location_status');

		// Not set yet = keep current behaviour (section on).
		if ($value === null || $value === '') {
			return true;
		}

		return (int)$value === 1;
	}

	public function saveLocationEnabled(bool $enabled): void {
		$this->load->model('setting/setting');

		$settings = $this->model_setting_setting->getSetting('dashboard_allsites');

		if (!is_array($settings)) {
			$settings = [];
		}

		$settings['dashboard_allsites_location_status'] = $enabled ? 1 : 0;

		$this->model_setting_setting->editSetting('dashboard_allsites', $settings);
	}

	/**
	 * @param mixed $value
	 *
	 * @return array<int, int> Empty = all statuses for API calls
	 */
	public function normalizeStoredStatusIds($value): array {
		if (!is_array($value)) {
			return [];
		}

		$ids = [];

		foreach ($value as $id) {
			$id = (int)$id;

			if ($id > 0) {
				$ids[$id] = $id;
			}
		}

		return array_values($ids);
	}

	/**
	 * @param array<string, mixed> $site
	 * @param string               $field default_orders_status|default_sales_status
	 *
	 * @return array<int, int>|null null = all valid statuses
	 */
	public function resolveSiteStatusFilter(array $site, string $field): ?array {
		$ids = $this->normalizeStoredStatusIds($site[$field] ?? []);

		if (!$ids) {
			return null;
		}

		return $ids;
	}

	/**
	 * @param list<array<string, mixed>> $sites
	 *
	 * @return string|null Error message, or null on success
	 */
	public function saveFormConfig(array $sites): ?string {
		$normalized = [];

		foreach ($sites as $site) {
			if (!is_array($site)) {
				continue;
			}

			$code = trim((string)($site['code'] ?? ''));

			if ($code === '') {
				continue;
			}

			$local = !empty($site['local']);

			$normalized[] = [
				'code'                  => $code,
				'name'                  => trim((string)($site['name'] ?? $code)),
				'url'                   => $local ? '' : rtrim(trim((string)($site['url'] ?? '')), '/'),
				'api_key'               => $local ? '' : trim((string)($site['api_key'] ?? '')),
				'api_username'          => $local ? '' : trim((string)($site['api_username'] ?? '')),
				'local'                 => $local,
				'status'                => !empty($site['status']) ? 1 : 0,
				'default_orders_status' => $this->normalizeStoredStatusIds($site['default_orders_status'] ?? []),
				'default_sales_status'  => $this->normalizeStoredStatusIds($site['default_sales_status'] ?? [])
			];
		}

		if (!$normalized) {
			return 'At least one site is required.';
		}

		$this->replaceSites($normalized);

		return null;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function getEnabledSites(): array {
		$sites = [];

		foreach ($this->getSites() as $site) {
			if (!empty($site['status'])) {
				$sites[] = $site;
			}
		}

		return $sites;
	}

	/**
	 * @param array<string, mixed> $site
	 *
	 * @return array<string, mixed>
	 */
	public function fetchSiteStatuses(array $site): array {
		if (!empty($site['local']) || empty($site['url'])) {
			$stats = new \Opencart\System\Library\DashboardStats($this->registry);
			return $stats->getStatusesPayload();
		}

		$url = rtrim((string)$site['url'], '/') . '/index.php?route=feed/dashboard_statuses';
		$url = $this->appendRemoteAuthParams($url, $site);

		return $this->httpGetJson($url);
	}

	/**
	 * @param array<string, mixed> $site
	 */
	public function fetchSiteStats(array $site, string $range, ?string $date_from = null, ?string $date_to = null): array {
		$code = (string)($site['code'] ?? '');
		$orders_status_ids = $this->resolveSiteStatusFilter($site, 'default_orders_status');
		$sales_status_ids = $this->resolveSiteStatusFilter($site, 'default_sales_status');

		if (!empty($site['local']) || empty($site['url'])) {
			$stats = new \Opencart\System\Library\DashboardStats($this->registry);
			$stats->setStatusFilters($orders_status_ids, $sales_status_ids);
			return $stats->getPayload($range, $code, $date_from, $date_to);
		}

		$url = rtrim((string)$site['url'], '/') . '/index.php?route=feed/dashboard';
		$url .= '&range=' . urlencode($range);
		$url = $this->appendRemoteAuthParams($url, $site);

		if ($range === 'custom' && $date_from && $date_to) {
			$url .= '&date_from=' . urlencode($date_from);
			$url .= '&date_to=' . urlencode($date_to);
		}

		if ($orders_status_ids !== null) {
			foreach ($orders_status_ids as $id) {
				$url .= '&orders_status[]=' . (int)$id;
			}
		}

		if ($sales_status_ids !== null) {
			foreach ($sales_status_ids as $id) {
				$url .= '&sales_status[]=' . (int)$id;
			}
		}

		if ($code !== '') {
			$url .= '&site_code=' . urlencode($code);
		}

		return $this->httpGetJson($url);
	}

	/**
	 * Fetch location (shipping zone/postcode) stats for one site.
	 *
	 * @param array<string, mixed> $site
	 *
	 * @return array<string, mixed>
	 */
	public function fetchSiteLocation(array $site, string $range, ?string $date_from = null, ?string $date_to = null, string $postcode = '', int $zone_id = 0): array {
		$code = (string)($site['code'] ?? '');
		$orders_status_ids = $this->resolveSiteStatusFilter($site, 'default_orders_status');
		$sales_status_ids = $this->resolveSiteStatusFilter($site, 'default_sales_status');

		if (!empty($site['local']) || empty($site['url'])) {
			$stats = new \Opencart\System\Library\DashboardStats($this->registry);
			$stats->setStatusFilters($orders_status_ids, $sales_status_ids);

			return $stats->getLocationPayload($range, $code, $date_from, $date_to, $postcode, $zone_id);
		}

		$url = rtrim((string)$site['url'], '/') . '/index.php?route=feed/dashboard_location';
		$url .= '&range=' . urlencode($range);
		$url = $this->appendRemoteAuthParams($url, $site);

		if ($range === 'custom' && $date_from && $date_to) {
			$url .= '&date_from=' . urlencode($date_from);
			$url .= '&date_to=' . urlencode($date_to);
		}

		if ($orders_status_ids !== null) {
			foreach ($orders_status_ids as $id) {
				$url .= '&orders_status[]=' . (int)$id;
			}
		}

		if ($sales_status_ids !== null) {
			foreach ($sales_status_ids as $id) {
				$url .= '&sales_status[]=' . (int)$id;
			}
		}

		if ($code !== '') {
			$url .= '&site_code=' . urlencode($code);
		}

		if ($postcode !== '') {
			$url .= '&postcode=' . urlencode($postcode);
		}

		if ($zone_id > 0) {
			$url .= '&zone_id=' . (int)$zone_id;
		}

		return $this->httpGetJson($url);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function fetchAllLocation(string $range, ?string $date_from = null, ?string $date_to = null, string $postcode = '', int $zone_id = 0): array {
		$sites_out = [];
		$zone_rows = [];
		$postcode_rows = [];
		$combined_orders = 0;
		$combined_sales = 0.0;
		$errors = [];

		foreach ($this->getEnabledSites() as $site) {
			$name = (string)($site['name'] ?? $site['code'] ?? 'Site');
			$code = (string)($site['code'] ?? '');
			$payload = $this->fetchSiteLocation($site, $range, $date_from, $date_to, $postcode, $zone_id);

			if (!empty($payload['error'])) {
				$errors[] = $name . ': ' . $payload['error'];
				$sites_out[] = [
					'code'    => $code,
					'name'    => $name,
					'error'   => (string)$payload['error'],
					'summary' => ['order_count' => 0, 'sales_total' => 0]
				];
				continue;
			}

			$order_count = (int)($payload['summary']['order_count'] ?? 0);
			$sales_total = (float)($payload['summary']['sales_total'] ?? 0);
			$combined_orders += $order_count;
			$combined_sales += $sales_total;

			$sites_out[] = [
				'code'          => (string)($payload['site_code'] ?? $code),
				'name'          => $name,
				'period_filter' => (string)($payload['period_filter'] ?? ''),
				'period_dates'  => (string)($payload['period_dates'] ?? ''),
				'summary'       => [
					'order_count' => $order_count,
					'sales_total' => $sales_total
				]
			];

			foreach (($payload['zones'] ?? []) as $row) {
				$zone_rows[] = [
					'site_code' => $code,
					'site_name' => $name,
					'zone_id'   => (int)($row['zone_id'] ?? 0),
					'zone'      => (string)($row['zone'] ?? 'Unknown'),
					'orders'    => (int)($row['orders'] ?? 0),
					'sales'     => round((float)($row['sales'] ?? 0), 2)
				];
			}

			foreach (($payload['postcodes'] ?? []) as $row) {
				$postcode_rows[] = [
					'site_code' => $code,
					'site_name' => $name,
					'zone_id'   => (int)($row['zone_id'] ?? 0),
					'zone'      => (string)($row['zone'] ?? 'Unknown'),
					'postcode'  => (string)($row['postcode'] ?? 'Unknown'),
					'suburb'    => (string)($row['suburb'] ?? ''),
					'orders'    => (int)($row['orders'] ?? 0),
					'sales'     => round((float)($row['sales'] ?? 0), 2)
				];
			}
		}

		$first = $sites_out[0] ?? [];

		return [
			'success'       => empty($errors),
			'range'         => $range,
			'period_filter' => (string)($first['period_filter'] ?? ''),
			'period_dates'  => (string)($first['period_dates'] ?? ''),
			'address_type'  => 'shipping',
			'summary'       => [
				'order_count' => $combined_orders,
				'sales_total' => round($combined_sales, 2)
			],
			'sites'         => $sites_out,
			'zones'         => $zone_rows,
			'postcodes'     => $postcode_rows,
			'errors'        => $errors
		];
	}

	/**
	 * Fetch daily report rows for one site.
	 *
	 * @param array<string, mixed> $site
	 *
	 * @return array<string, mixed>
	 */
	public function fetchSiteReport(array $site, string $range, ?string $date_from = null, ?string $date_to = null): array {
		$code = (string)($site['code'] ?? '');
		$orders_status_ids = $this->resolveSiteStatusFilter($site, 'default_orders_status');
		$sales_status_ids = $this->resolveSiteStatusFilter($site, 'default_sales_status');

		if (!empty($site['local']) || empty($site['url'])) {
			$stats = new \Opencart\System\Library\DashboardStats($this->registry);
			$stats->setStatusFilters($orders_status_ids, $sales_status_ids);

			return $stats->getReportPayload($range, $code, $date_from, $date_to);
		}

		$url = rtrim((string)$site['url'], '/') . '/index.php?route=feed/dashboard_report';
		$url .= '&range=' . urlencode($range);
		$url = $this->appendRemoteAuthParams($url, $site);

		if ($range === 'custom' && $date_from && $date_to) {
			$url .= '&date_from=' . urlencode($date_from);
			$url .= '&date_to=' . urlencode($date_to);
		}

		if ($orders_status_ids !== null) {
			foreach ($orders_status_ids as $id) {
				$url .= '&orders_status[]=' . (int)$id;
			}
		}

		if ($sales_status_ids !== null) {
			foreach ($sales_status_ids as $id) {
				$url .= '&sales_status[]=' . (int)$id;
			}
		}

		if ($code !== '') {
			$url .= '&site_code=' . urlencode($code);
		}

		return $this->httpGetJson($url);
	}

	/**
	 * Merge daily report rows from all enabled sites.
	 *
	 * @return array<string, mixed>
	 */
	public function fetchAllReport(string $range, ?string $date_from = null, ?string $date_to = null): array {
		$rows = [];
		$errors = [];
		$period_filter = '';
		$period_dates = '';

		foreach ($this->getEnabledSites() as $site) {
			$name = (string)($site['name'] ?? $site['code'] ?? 'Site');
			$code = (string)($site['code'] ?? '');
			$payload = $this->fetchSiteReport($site, $range, $date_from, $date_to);

			if (!empty($payload['error'])) {
				$errors[] = $name . ': ' . $payload['error'];
				continue;
			}

			if ($period_filter === '' && !empty($payload['period_filter'])) {
				$period_filter = (string)$payload['period_filter'];
				$period_dates = (string)($payload['period_dates'] ?? '');
			}

			foreach (($payload['rows'] ?? []) as $row) {
				$rows[] = [
					'date'     => (string)($row['date'] ?? ''),
					'site'     => $name,
					'site_code'=> $code,
					'orders'   => (int)($row['orders'] ?? 0),
					'items'    => (int)($row['items'] ?? 0),
					'sales'    => round((float)($row['sales'] ?? 0), 2),
					'cogs'     => round((float)($row['cogs'] ?? 0), 2),
					'gst'      => round((float)($row['gst'] ?? 0), 2),
					'postcode' => (string)($row['postcode'] ?? 'Unknown'),
					'state'    => (string)($row['state'] ?? 'Unknown')
				];
			}
		}

		usort($rows, static function (array $a, array $b): int {
			if ($a['date'] !== $b['date']) {
				return strcmp($a['date'], $b['date']);
			}

			if ($a['site'] !== $b['site']) {
				return strcmp($a['site'], $b['site']);
			}

			if ($a['state'] !== $b['state']) {
				return strcmp($a['state'], $b['state']);
			}

			return strcmp($a['postcode'], $b['postcode']);
		});

		return [
			'success'       => empty($errors),
			'range'         => $range,
			'period_filter' => $period_filter,
			'period_dates'  => $period_dates,
			'rows'          => $rows,
			'errors'        => $errors
		];
	}

	/**
	 * Fetch product sales rows for one site.
	 *
	 * @param array<string, mixed> $site
	 *
	 * @return array<string, mixed>
	 */
	public function fetchSiteProduct(array $site, string $range, ?string $date_from = null, ?string $date_to = null): array {
		$code = (string)($site['code'] ?? '');
		$orders_status_ids = $this->resolveSiteStatusFilter($site, 'default_orders_status');
		$sales_status_ids = $this->resolveSiteStatusFilter($site, 'default_sales_status');

		if (!empty($site['local']) || empty($site['url'])) {
			$stats = new \Opencart\System\Library\DashboardStats($this->registry);
			$stats->setStatusFilters($orders_status_ids, $sales_status_ids);

			return $stats->getProductPayload($range, $code, $date_from, $date_to);
		}

		$url = rtrim((string)$site['url'], '/') . '/index.php?route=feed/dashboard_product';
		$url .= '&range=' . urlencode($range);
		$url = $this->appendRemoteAuthParams($url, $site);

		if ($range === 'custom' && $date_from && $date_to) {
			$url .= '&date_from=' . urlencode($date_from);
			$url .= '&date_to=' . urlencode($date_to);
		}

		if ($orders_status_ids !== null) {
			foreach ($orders_status_ids as $id) {
				$url .= '&orders_status[]=' . (int)$id;
			}
		}

		if ($sales_status_ids !== null) {
			foreach ($sales_status_ids as $id) {
				$url .= '&sales_status[]=' . (int)$id;
			}
		}

		if ($code !== '') {
			$url .= '&site_code=' . urlencode($code);
		}

		return $this->httpGetJson($url);
	}

	/**
	 * Merge product sales rows from all enabled sites.
	 *
	 * @return array<string, mixed>
	 */
	public function fetchAllProduct(string $range, ?string $date_from = null, ?string $date_to = null): array {
		$rows = [];
		$errors = [];
		$period_filter = '';
		$period_dates = '';

		foreach ($this->getEnabledSites() as $site) {
			$name = (string)($site['name'] ?? $site['code'] ?? 'Site');
			$code = (string)($site['code'] ?? '');
			$payload = $this->fetchSiteProduct($site, $range, $date_from, $date_to);

			if (!empty($payload['error'])) {
				$errors[] = $name . ': ' . $payload['error'];
				continue;
			}

			if ($period_filter === '' && !empty($payload['period_filter'])) {
				$period_filter = (string)$payload['period_filter'];
				$period_dates = (string)($payload['period_dates'] ?? '');
			}

			$site_label = $code !== '' ? $code : $name;

			foreach (($payload['rows'] ?? []) as $row) {
				$rows[] = [
					'date'         => (string)($row['date'] ?? ''),
					'barcode'      => (string)($row['barcode'] ?? ''),
					'product_name' => (string)($row['product_name'] ?? ''),
					'brand'        => (string)($row['brand'] ?? ''),
					'site'         => $site_label,
					'site_name'    => $name,
					'orders'       => (int)($row['orders'] ?? 0),
					'units'        => (int)($row['units'] ?? 0),
					'gross_sales'  => round((float)($row['gross_sales'] ?? 0), 2),
					'cogs'         => round((float)($row['cogs'] ?? 0), 2),
					'gst'          => round((float)($row['gst'] ?? 0), 2)
				];
			}
		}

		usort($rows, static function (array $a, array $b): int {
			if ($a['date'] !== $b['date']) {
				return strcmp($a['date'], $b['date']);
			}

			if ($a['product_name'] !== $b['product_name']) {
				return strcmp($a['product_name'], $b['product_name']);
			}

			if ($a['barcode'] !== $b['barcode']) {
				return strcmp($a['barcode'], $b['barcode']);
			}

			return strcmp($a['site'], $b['site']);
		});

		return [
			'success'       => empty($errors),
			'range'         => $range,
			'period_filter' => $period_filter,
			'period_dates'  => $period_dates,
			'rows'          => $rows,
			'errors'        => $errors
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	public function fetchAll(string $range, ?string $date_from = null, ?string $date_to = null): array {
		$sites_out = [];
		$combined_orders = 0;
		$combined_sales = 0.0;
		$errors = [];

		foreach ($this->getEnabledSites() as $site) {
			$name = (string)($site['name'] ?? $site['code'] ?? 'Site');
			$payload = $this->fetchSiteStats($site, $range, $date_from, $date_to);

			if (!empty($payload['error'])) {
				$errors[] = $name . ': ' . $payload['error'];
				$sites_out[] = [
					'code'    => (string)($site['code'] ?? ''),
					'name'    => $name,
					'error'   => (string)$payload['error'],
					'summary' => ['order_count' => 0, 'sales_total' => 0]
				];
				continue;
			}

			$order_count = (int)($payload['summary']['order_count'] ?? 0);
			$sales_total = (float)($payload['summary']['sales_total'] ?? 0);
			$combined_orders += $order_count;
			$combined_sales += $sales_total;

			$sites_out[] = [
				'code'          => (string)($payload['site_code'] ?? $site['code'] ?? ''),
				'name'          => $name,
				'period_filter' => (string)($payload['period_filter'] ?? ''),
				'period_dates'  => (string)($payload['period_dates'] ?? ''),
				'summary'       => [
					'order_count' => $order_count,
					'sales_total' => $sales_total
				],
				'orders'        => $payload['orders'] ?? [],
				'sales'         => $payload['sales'] ?? []
			];
		}

		$first = $sites_out[0] ?? [];

		return [
			'success'       => empty($errors),
			'range'         => $range,
			'period_filter' => (string)($first['period_filter'] ?? ''),
			'period_dates'  => (string)($first['period_dates'] ?? ''),
			'summary'       => [
				'order_count' => $combined_orders,
				'sales_total' => round($combined_sales, 2)
			],
			'sites'         => $sites_out,
			'errors'        => $errors
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	private function getDefaultLocalSite(): array {
		return [
			'code'                  => 'local',
			'name'                  => (string)$this->config->get('config_name'),
			'url'                   => '',
			'api_key'               => '',
			'api_username'          => '',
			'local'                 => true,
			'status'                => 1,
			'default_orders_status' => [],
			'default_sales_status'  => []
		];
	}

	/**
	 * @param array<string, mixed> $site
	 */
	private function appendRemoteAuthParams(string $url, array $site): string {
		$url .= '&api_key=' . urlencode((string)($site['api_key'] ?? ''));
		$url .= '&api_username=' . urlencode((string)($site['api_username'] ?? ''));

		return $url;
	}

	/**
	 * @param list<array<string, mixed>> $sites
	 */
	private function replaceSites(array $sites): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "dashboard_allsite_status`");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "dashboard_allsite`");

		foreach ($sites as $sort_order => $site) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "dashboard_allsite` SET
				`code` = '" . $this->db->escape((string)$site['code']) . "',
				`name` = '" . $this->db->escape((string)$site['name']) . "',
				`url` = '" . $this->db->escape((string)$site['url']) . "',
				`api_key` = '" . $this->db->escape((string)$site['api_key']) . "',
				`api_username` = '" . $this->db->escape((string)$site['api_username']) . "',
				`local` = '" . (!empty($site['local']) ? 1 : 0) . "',
				`status` = '" . (int)$site['status'] . "',
				`sort_order` = '" . (int)$sort_order . "'");

			$site_id = (int)$this->db->getLastId();

			$this->saveSiteStatusIds($site_id, 'orders', $site['default_orders_status']);
			$this->saveSiteStatusIds($site_id, 'sales', $site['default_sales_status']);
		}
	}

	/**
	 * @return array<int, int>
	 */
	private function getSiteStatusIds(int $site_id, string $type): array {
		$query = $this->db->query("SELECT `order_status_id` FROM `" . DB_PREFIX . "dashboard_allsite_status` WHERE `site_id` = '" . (int)$site_id . "' AND `type` = '" . $this->db->escape($type) . "' ORDER BY `order_status_id` ASC");

		$ids = [];

		foreach ($query->rows as $row) {
			$ids[] = (int)$row['order_status_id'];
		}

		return $ids;
	}

	/**
	 * @param array<int, int> $status_ids
	 */
	private function saveSiteStatusIds(int $site_id, string $type, array $status_ids): void {
		foreach ($status_ids as $status_id) {
			$status_id = (int)$status_id;

			if ($status_id <= 0) {
				continue;
			}

			$this->db->query("INSERT INTO `" . DB_PREFIX . "dashboard_allsite_status` SET
				`site_id` = '" . (int)$site_id . "',
				`type` = '" . $this->db->escape($type) . "',
				`order_status_id` = '" . $status_id . "'");
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	private function httpGetJson(string $url): array {
		$ch = curl_init($url);

		if ($ch === false) {
			return ['error' => 'Could not initialize request.'];
		}

		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => 20,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_USERAGENT      => 'PharmacyDirect-Dashboard/1.0'
		]);

		$body = curl_exec($ch);
		$errno = curl_errno($ch);
		$http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($errno) {
			return ['error' => 'Connection failed (curl ' . $errno . ').'];
		}

		if ($http < 200 || $http >= 300) {
			return ['error' => 'HTTP ' . $http];
		}

		$data = json_decode((string)$body, true);

		if (!is_array($data)) {
			return ['error' => 'Invalid JSON response.'];
		}

		return $data;
	}
}
