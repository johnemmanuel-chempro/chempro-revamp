<?php
namespace Opencart\System\Library;
/**
 * Order/sales aggregates for multi-site dashboard API (shared by catalog feed + admin).
 */
class DashboardStats {
	/** @var \Opencart\System\Engine\Registry */
	private \Opencart\System\Engine\Registry $registry;

	/** @var \Opencart\System\Library\DB */
	private $db;

	/** @var \Opencart\System\Engine\Config */
	private $config;

	/** @var string|null Y-m-d for range=custom */
	private ?string $customFrom = null;

	/** @var string|null Y-m-d for range=custom */
	private ?string $customTo = null;

	/** @var string hour|day|month */
	private string $customBucket = 'day';

	/** @var array<int, int>|null When set, orders count only these status IDs */
	private ?array $ordersIncludeStatusIds = null;

	/** @var array<int, int>|null When set, sales sum only these status IDs */
	private ?array $salesIncludeStatusIds = null;

	private const MAX_CUSTOM_DAYS = 366;

	/** Up to this many days: one bar per day */
	private const BUCKET_DAY_MAX_DAYS = 31;

	/** Up to this many days: one bar per week (Sun–Sat); beyond: by month */
	private const BUCKET_WEEK_MAX_DAYS = 120;

	public function __construct(\Opencart\System\Engine\Registry $registry) {
		$this->registry = $registry;
		$this->db = $registry->get('db');
		$this->config = $registry->get('config');
	}

	/**
	 * @return list<string>
	 */
	public static function allowedRanges(): array {
		return ['day', 'week', 'last_week', 'month', 'year', 'custom'];
	}

	public function normalizeRange(string $range): string {
		return in_array($range, self::allowedRanges(), true) ? $range : 'week';
	}

	/**
	 * @param array<int, int>|null $ordersIncludeStatusIds null = all valid orders (status &gt; 0)
	 * @param array<int, int>|null $salesIncludeStatusIds  null = all valid orders (status &gt; 0)
	 */
	public function setStatusFilters(?array $ordersIncludeStatusIds, ?array $salesIncludeStatusIds): void {
		$this->ordersIncludeStatusIds = $ordersIncludeStatusIds;
		$this->salesIncludeStatusIds = $salesIncludeStatusIds;
	}

	/**
	 * @param array<string, mixed> $get
	 *
	 * @return array{orders: array<int, int>|null, sales: array<int, int>|null}
	 */
	public static function parseStatusFiltersFromRequest(array $get): array {
		return [
			'orders' => self::parseStatusIdList($get, 'orders_status'),
			'sales'  => self::parseStatusIdList($get, 'sales_status')
		];
	}

	/**
	 * @param array<string, mixed> $get
	 *
	 * @return array<int, int>|null null = parameter not sent (use widget defaults)
	 */
	private static function parseStatusIdList(array $get, string $key): ?array {
		if (!isset($get[$key])) {
			return null;
		}

		$ids = [];

		foreach ((array)$get[$key] as $value) {
			$id = (int)$value;

			if ($id > 0) {
				$ids[$id] = $id;
			}
		}

		return array_values($ids);
	}

	/**
	 * @return array{from?: string, to?: string, bucket?: string, days?: int, error?: string}
	 */
	public function resolveCustomRange(?string $date_from, ?string $date_to): array {
		$from = $this->sanitizeDate($date_from);
		$to = $this->sanitizeDate($date_to);

		if ($from === null || $to === null) {
			return ['error' => 'Please choose a valid start and end date.'];
		}

		if ($from > $to) {
			return ['error' => 'Start date must be on or before the end date.'];
		}

		$days = (int)((strtotime($to) - strtotime($from)) / 86400) + 1;

		if ($days > self::MAX_CUSTOM_DAYS) {
			return ['error' => 'Custom range cannot exceed ' . self::MAX_CUSTOM_DAYS . ' days.'];
		}

		$bucket = 'day';

		if ($days === 1) {
			$bucket = 'hour';
		} elseif ($days > self::BUCKET_WEEK_MAX_DAYS) {
			$bucket = 'month';
		} elseif ($days > self::BUCKET_DAY_MAX_DAYS) {
			$bucket = 'week';
		}

		return [
			'from'   => $from,
			'to'     => $to,
			'bucket' => $bucket,
			'days'   => $days
		];
	}

	private function sanitizeDate(?string $value): ?string {
		if ($value === null || $value === '') {
			return null;
		}

		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
			return null;
		}

		$dt = \DateTime::createFromFormat('Y-m-d', $value);

		if (!$dt || $dt->format('Y-m-d') !== $value) {
			return null;
		}

		return $value;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getPayload(string $range, string $site_code = '', ?string $date_from = null, ?string $date_to = null): array {
		if ($range === 'custom') {
			$resolved = $this->resolveCustomRange($date_from, $date_to);

			if (!empty($resolved['error'])) {
				return [
					'success'   => false,
					'error'     => $resolved['error'],
					'site_code' => $site_code,
					'range'     => 'custom'
				];
			}

			$this->customFrom = $resolved['from'];
			$this->customTo = $resolved['to'];
			$this->customBucket = $resolved['bucket'];
		} else {
			$range = $this->normalizeRange($range);
			$this->customFrom = null;
			$this->customTo = null;
		}

		$order_rows = $this->getOrderSeries($range);
		$sales_rows = $this->getSalesSeries($range);

		$order_chart = $this->buildOrderChart($range, $order_rows);
		$sales_chart = $this->buildSalesChart($range, $sales_rows);

		$order_count = 0;

		foreach ($order_rows as $row) {
			$order_count += (int)($row['total'] ?? 0);
		}

		$sales_total = 0.0;

		foreach ($sales_rows as $row) {
			$sales_total += (float)($row['total'] ?? 0);
		}

		$period_filter = $this->getPeriodFilterLabel($range);

		if ($range === 'custom') {
			$period_filter .= ' · ' . $this->getCustomBucketLabel();
		}

		return [
			'success'        => true,
			'site_code'      => $site_code,
			'range'          => $range,
			'period_filter'  => $period_filter,
			'period_dates'   => $this->getPeriodDateRange($range),
			'summary'        => [
				'order_count' => $order_count,
				'sales_total' => round($sales_total, 2)
			],
			'orders'         => $order_chart,
			'sales'          => $sales_chart
		];
	}

	private function getOrderFilterSql(): string {
		if ($this->ordersIncludeStatusIds !== null) {
			if (!$this->ordersIncludeStatusIds) {
				return " `order_status_id` = '0'";
			}

			return " `order_status_id` IN(" . implode(',', $this->ordersIncludeStatusIds) . ")";
		}

		return " `order_status_id` > '0'";
	}

	private function getSalesFilterSql(): string {
		if ($this->salesIncludeStatusIds !== null) {
			if (!$this->salesIncludeStatusIds) {
				return "`order_status_id` = '0'";
			}

			return "`order_status_id` IN(" . implode(',', $this->salesIncludeStatusIds) . ")";
		}

		return "`order_status_id` > '0'";
	}

	/**
	 * @return array<int, array<string, int>>
	 */
	private function getOrderSeries(string $range): array {
		$filter = $this->getOrderFilterSql();

		switch ($range) {
			case 'day':
				return $this->queryOrderByHour($filter);
			case 'week':
				return $this->queryOrderByWeekDays($filter, strtotime('-' . date('w') . ' days'));
			case 'last_week':
				$current_week_start = strtotime('-' . date('w') . ' days');

				return $this->queryOrderByWeekDays($filter, $current_week_start - 7 * 86400, date('Y-m-d', $current_week_start - 86400));
			case 'month':
				return $this->queryOrderByMonthDays($filter);
			case 'year':
				return $this->queryOrderByYearMonths($filter);
			case 'custom':
				return $this->getOrderSeriesCustom($filter);
		}

		return [];
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function getOrderSeriesCustom(string $filter): array {
		if ($this->customFrom === null || $this->customTo === null) {
			return [];
		}

		switch ($this->customBucket) {
			case 'hour':
				return $this->queryOrderByHourOnDate($filter, $this->customFrom);
			case 'week':
				return $this->queryOrderByDateSpanWeek($filter, $this->customFrom, $this->customTo);
			case 'month':
				return $this->queryOrderByDateSpanMonth($filter, $this->customFrom, $this->customTo);
			default:
				return $this->queryOrderByDateSpanDay($filter, $this->customFrom, $this->customTo);
		}
	}

	/**
	 * @return array<int, array<string, float|int>>
	 */
	private function getSalesSeries(string $range): array {
		$filter = $this->getSalesFilterSql();

		switch ($range) {
			case 'day':
				return $this->querySalesByHour($filter);
			case 'week':
				return $this->querySalesByWeekDays($filter, strtotime('-' . date('w') . ' days'));
			case 'last_week':
				$current_week_start = strtotime('-' . date('w') . ' days');

				return $this->querySalesByWeekDays($filter, $current_week_start - 7 * 86400, date('Y-m-d', $current_week_start - 86400));
			case 'month':
				return $this->querySalesByMonthDays($filter);
			case 'year':
				return $this->querySalesByYearMonths($filter);
			case 'custom':
				return $this->getSalesSeriesCustom($filter);
		}

		return [];
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	private function getSalesSeriesCustom(string $filter): array {
		if ($this->customFrom === null || $this->customTo === null) {
			return [];
		}

		switch ($this->customBucket) {
			case 'hour':
				return $this->querySalesByHourOnDate($filter, $this->customFrom);
			case 'week':
				return $this->querySalesByDateSpanWeek($filter, $this->customFrom, $this->customTo);
			case 'month':
				return $this->querySalesByDateSpanMonth($filter, $this->customFrom, $this->customTo);
			default:
				return $this->querySalesByDateSpanDay($filter, $this->customFrom, $this->customTo);
		}
	}

	/**
	 * Sunday-based week buckets between two dates (inclusive).
	 *
	 * @return array{data: array<int, array<string, int|string>>, by_week_start: array<string, int>}
	 */
	private function buildWeekBuckets(string $startYmd, string $endYmd): array {
		$startTs = strtotime($startYmd);
		$endTs = strtotime($endYmd);
		$dow = (int)date('w', $startTs);
		$weekStartTs = $startTs - ($dow * 86400);

		$data = [];
		$byWeekStart = [];
		$idx = 0;

		for ($ws = $weekStartTs; $ws <= $endTs; $ws += 7 * 86400) {
			$weekEndTs = min($ws + 6 * 86400, $endTs);
			$labelStart = max($ws, $startTs);
			$key = date('Y-m-d', $ws);

			$byWeekStart[$key] = $idx;
			$data[$idx] = [
				'key'   => $idx,
				'label' => date('j M', $labelStart) . '-' . date('j M', $weekEndTs),
				'total' => 0
			];
			$idx++;
		}

		return ['data' => $data, 'by_week_start' => $byWeekStart];
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function queryOrderByDateSpanWeek(string $filter, string $startYmd, string $endYmd): array {
		$buckets = $this->buildWeekBuckets($startYmd, $endYmd);
		$data = $buckets['data'];
		$byWeekStart = $buckets['by_week_start'];

		$query = $this->db->query("SELECT COUNT(*) AS `total`, MIN(`date_added`) AS `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($startYmd) . "') AND DATE(`date_added`) <= DATE('" . $this->db->escape($endYmd) . "') GROUP BY YEARWEEK(`date_added`, 0)");

		foreach ($query->rows as $result) {
			$orderTs = strtotime((string)$result['date_added']);
			$dow = (int)date('w', $orderTs);
			$key = date('Y-m-d', strtotime(date('Y-m-d', $orderTs)) - ($dow * 86400));

			if (isset($byWeekStart[$key])) {
				$data[$byWeekStart[$key]]['total'] = (int)$result['total'];
			}
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	private function querySalesByDateSpanWeek(string $filter, string $startYmd, string $endYmd): array {
		$buckets = $this->buildWeekBuckets($startYmd, $endYmd);
		$data = $buckets['data'];
		$byWeekStart = $buckets['by_week_start'];

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, MIN(`date_added`) AS `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($startYmd) . "') AND DATE(`date_added`) <= DATE('" . $this->db->escape($endYmd) . "') GROUP BY YEARWEEK(`date_added`, 0)");

		foreach ($query->rows as $result) {
			$orderTs = strtotime((string)$result['date_added']);
			$dow = (int)date('w', $orderTs);
			$key = date('Y-m-d', strtotime(date('Y-m-d', $orderTs)) - ($dow * 86400));

			if (isset($byWeekStart[$key])) {
				$data[$byWeekStart[$key]]['total'] = (float)($result['total'] ?? 0);
			}
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, int>>
	 */
	private function queryOrderByHour(string $filter): array {
		$data = [];

		for ($i = 0; $i < 24; $i++) {
			$data[$i] = ['hour' => $i, 'total' => 0];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, HOUR(`date_added`) AS hour FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) = DATE(NOW()) GROUP BY HOUR(`date_added`)");

		foreach ($query->rows as $result) {
			$data[(int)$result['hour']] = ['hour' => (int)$result['hour'], 'total' => (int)$result['total']];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, int|float>>
	 */
	private function querySalesByHour(string $filter): array {
		$data = [];

		for ($i = 0; $i < 24; $i++) {
			$data[$i] = ['hour' => $i, 'total' => 0.0];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, HOUR(`date_added`) AS hour FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) = DATE(NOW()) GROUP BY HOUR(`date_added`)");

		foreach ($query->rows as $result) {
			$data[(int)$result['hour']] = ['hour' => (int)$result['hour'], 'total' => (float)($result['total'] ?? 0)];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function queryOrderByHourOnDate(string $filter, string $ymd): array {
		$data = [];

		for ($i = 0; $i < 24; $i++) {
			$data[$i] = ['key' => $i, 'label' => (string)$i, 'total' => 0];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, HOUR(`date_added`) AS hour FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) = DATE('" . $this->db->escape($ymd) . "') GROUP BY HOUR(`date_added`)");

		foreach ($query->rows as $result) {
			$h = (int)$result['hour'];

			$data[$h] = ['key' => $h, 'label' => (string)$h, 'total' => (int)$result['total']];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	private function querySalesByHourOnDate(string $filter, string $ymd): array {
		$data = [];

		for ($i = 0; $i < 24; $i++) {
			$data[$i] = ['key' => $i, 'label' => (string)$i, 'total' => 0.0];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, HOUR(`date_added`) AS hour FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) = DATE('" . $this->db->escape($ymd) . "') GROUP BY HOUR(`date_added`)");

		foreach ($query->rows as $result) {
			$h = (int)$result['hour'];

			$data[$h] = ['key' => $h, 'label' => (string)$h, 'total' => (float)($result['total'] ?? 0)];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function queryOrderByDateSpanDay(string $filter, string $startYmd, string $endYmd): array {
		$startTs = strtotime($startYmd);
		$endTs = strtotime($endYmd);
		$data = [];

		for ($ts = $startTs, $idx = 0; $ts <= $endTs; $ts += 86400, $idx++) {
			$data[$idx] = [
				'key'   => $idx,
				'label' => date('j M', $ts),
				'total' => 0
			];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($startYmd) . "') AND DATE(`date_added`) <= DATE('" . $this->db->escape($endYmd) . "') GROUP BY DATE(`date_added`)");

		foreach ($query->rows as $result) {
			$dayTs = strtotime(date('Y-m-d', strtotime($result['date_added'])));
			$key = (int)(($dayTs - $startTs) / 86400);

			if (isset($data[$key])) {
				$data[$key]['total'] = (int)$result['total'];
			}
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	private function querySalesByDateSpanDay(string $filter, string $startYmd, string $endYmd): array {
		$startTs = strtotime($startYmd);
		$endTs = strtotime($endYmd);
		$data = [];

		for ($ts = $startTs, $idx = 0; $ts <= $endTs; $ts += 86400, $idx++) {
			$data[$idx] = [
				'key'   => $idx,
				'label' => date('j M', $ts),
				'total' => 0.0
			];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($startYmd) . "') AND DATE(`date_added`) <= DATE('" . $this->db->escape($endYmd) . "') GROUP BY DATE(`date_added`)");

		foreach ($query->rows as $result) {
			$dayTs = strtotime(date('Y-m-d', strtotime($result['date_added'])));
			$key = (int)(($dayTs - $startTs) / 86400);

			if (isset($data[$key])) {
				$data[$key]['total'] = (float)($result['total'] ?? 0);
			}
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function queryOrderByDateSpanMonth(string $filter, string $startYmd, string $endYmd): array {
		$data = [];
		$byYm = [];

		$cursor = new \DateTime($startYmd);
		$cursor->modify('first day of this month');
		$end = new \DateTime($endYmd);
		$end->modify('first day of this month');

		$idx = 0;

		while ($cursor <= $end) {
			$ym = $cursor->format('Y-m');

			$byYm[$ym] = $idx;
			$data[$idx] = [
				'key'   => $idx,
				'label' => $cursor->format('M Y'),
				'total' => 0
			];

			$cursor->modify('+1 month');
			$idx++;
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($startYmd) . "') AND DATE(`date_added`) <= DATE('" . $this->db->escape($endYmd) . "') GROUP BY YEAR(`date_added`), MONTH(`date_added`)");

		foreach ($query->rows as $result) {
			$ym = date('Y-m', strtotime($result['date_added']));

			if (isset($byYm[$ym])) {
				$data[$byYm[$ym]]['total'] = (int)$result['total'];
			}
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	private function querySalesByDateSpanMonth(string $filter, string $startYmd, string $endYmd): array {
		$data = [];
		$byYm = [];

		$cursor = new \DateTime($startYmd);
		$cursor->modify('first day of this month');
		$end = new \DateTime($endYmd);
		$end->modify('first day of this month');

		$idx = 0;

		while ($cursor <= $end) {
			$ym = $cursor->format('Y-m');

			$byYm[$ym] = $idx;
			$data[$idx] = [
				'key'   => $idx,
				'label' => $cursor->format('M Y'),
				'total' => 0.0
			];

			$cursor->modify('+1 month');
			$idx++;
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($startYmd) . "') AND DATE(`date_added`) <= DATE('" . $this->db->escape($endYmd) . "') GROUP BY YEAR(`date_added`), MONTH(`date_added`)");

		foreach ($query->rows as $result) {
			$ym = date('Y-m', strtotime($result['date_added']));

			if (isset($byYm[$ym])) {
				$data[$byYm[$ym]]['total'] = (float)($result['total'] ?? 0);
			}
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function queryOrderByWeekDays(string $filter, int $week_start_ts, ?string $end_ymd = null): array {
		$data = [];

		for ($i = 0; $i < 7; $i++) {
			$date = date('Y-m-d', $week_start_ts + ($i * 86400));

			$data[date('w', strtotime($date))] = [
				'day'   => date('D', strtotime($date)),
				'total' => 0
			];
		}

		$start_sql = date('Y-m-d', $week_start_ts);
		$sql = "SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($start_sql) . "')";

		if ($end_ymd !== null) {
			$sql .= " AND DATE(`date_added`) <= DATE('" . $this->db->escape($end_ymd) . "')";
		}

		$sql .= " GROUP BY DAYNAME(`date_added`)";

		$query = $this->db->query($sql);

		foreach ($query->rows as $result) {
			$data[date('w', strtotime($result['date_added']))] = [
				'day'   => date('D', strtotime($result['date_added'])),
				'total' => (int)$result['total']
			];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	private function querySalesByWeekDays(string $filter, int $week_start_ts, ?string $end_ymd = null): array {
		$data = [];

		for ($i = 0; $i < 7; $i++) {
			$date = date('Y-m-d', $week_start_ts + ($i * 86400));

			$data[date('w', strtotime($date))] = [
				'day'   => date('D', strtotime($date)),
				'total' => 0.0
			];
		}

		$start_sql = date('Y-m-d', $week_start_ts);
		$sql = "SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape($start_sql) . "')";

		if ($end_ymd !== null) {
			$sql .= " AND DATE(`date_added`) <= DATE('" . $this->db->escape($end_ymd) . "')";
		}

		$sql .= " GROUP BY DAYNAME(`date_added`)";

		$query = $this->db->query($sql);

		foreach ($query->rows as $result) {
			$data[date('w', strtotime($result['date_added']))] = [
				'day'   => date('D', strtotime($result['date_added'])),
				'total' => (float)($result['total'] ?? 0)
			];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function queryOrderByMonthDays(string $filter): array {
		$data = [];

		for ($i = 1; $i <= (int)date('t'); $i++) {
			$date = date('Y') . '-' . date('m') . '-' . $i;

			$data[$i] = ['day' => date('d', strtotime($date)), 'total' => 0];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape(date('Y') . '-' . date('m') . '-1') . "') GROUP BY DATE(`date_added`)");

		foreach ($query->rows as $result) {
			$data[(int)date('j', strtotime($result['date_added']))] = [
				'day'   => date('d', strtotime($result['date_added'])),
				'total' => (int)$result['total']
			];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	private function querySalesByMonthDays(string $filter): array {
		$data = [];

		for ($i = 1; $i <= (int)date('t'); $i++) {
			$date = date('Y') . '-' . date('m') . '-' . $i;

			$data[$i] = ['day' => date('d', strtotime($date)), 'total' => 0.0];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND DATE(`date_added`) >= DATE('" . $this->db->escape(date('Y') . '-' . date('m') . '-1') . "') GROUP BY DATE(`date_added`)");

		foreach ($query->rows as $result) {
			$data[(int)date('j', strtotime($result['date_added']))] = [
				'day'   => date('d', strtotime($result['date_added'])),
				'total' => (float)($result['total'] ?? 0)
			];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function queryOrderByYearMonths(string $filter): array {
		$data = [];

		for ($i = 1; $i <= 12; $i++) {
			$data[$i] = ['month' => date('M', mktime(0, 0, 0, $i, 1)), 'total' => 0];
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND YEAR(`date_added`) = YEAR(NOW()) GROUP BY MONTH(`date_added`)");

		foreach ($query->rows as $result) {
			$data[(int)date('n', strtotime($result['date_added']))] = [
				'month' => date('M', strtotime($result['date_added'])),
				'total' => (int)$result['total']
			];
		}

		return $data;
	}

	/**
	 * @return array<int, array<string, float|int|string>>
	 */
	private function querySalesByYearMonths(string $filter): array {
		$data = [];

		for ($i = 1; $i <= 12; $i++) {
			$data[$i] = ['month' => date('M', mktime(0, 0, 0, $i, 1)), 'total' => 0.0];
		}

		$query = $this->db->query("SELECT SUM(`total`) AS `total`, `date_added` FROM `" . DB_PREFIX . "order` WHERE " . $filter . " AND YEAR(`date_added`) = YEAR(NOW()) GROUP BY MONTH(`date_added`)");

		foreach ($query->rows as $result) {
			$data[(int)date('n', strtotime($result['date_added']))] = [
				'month' => date('M', strtotime($result['date_added'])),
				'total' => (float)($result['total'] ?? 0)
			];
		}

		return $data;
	}

	/**
	 * @param array<int, array<string, int|string>> $rows
	 * @return array<string, mixed>
	 */
	private function buildOrderChart(string $range, array $rows): array {
		$chart = ['label' => 'Orders', 'data' => [], 'xaxis' => []];

		switch ($range) {
			case 'day':
				foreach ($rows as $key => $value) {
					$chart['data'][] = [$key, (int)$value['total']];
				}

				for ($i = 0; $i < 24; $i++) {
					$chart['xaxis'][] = [$i, (string)$i];
				}

				break;
			case 'week':
			case 'last_week':
				foreach ($rows as $key => $value) {
					$chart['data'][] = [$key, (int)$value['total']];
				}

				$week_start = ($range === 'last_week')
					? strtotime('-' . date('w') . ' days') - 7 * 86400
					: strtotime('-' . date('w') . ' days');

				for ($i = 0; $i < 7; $i++) {
					$date = date('Y-m-d', $week_start + ($i * 86400));
					$ts = strtotime($date);

					$chart['xaxis'][] = [date('w', $ts), date('D, j M', $ts)];
				}

				break;
			case 'month':
				foreach ($rows as $key => $value) {
					$chart['data'][] = [$key, (int)$value['total']];
				}

				for ($i = 1; $i <= (int)date('t'); $i++) {
					$date = date('Y') . '-' . date('m') . '-' . $i;

					$chart['xaxis'][] = [date('j', strtotime($date)), date('d', strtotime($date))];
				}

				break;
			case 'year':
				foreach ($rows as $key => $value) {
					$chart['data'][] = [$key, (int)$value['total']];
				}

				for ($i = 1; $i <= 12; $i++) {
					$chart['xaxis'][] = [$i, date('M', mktime(0, 0, 0, $i, 1, (int)date('Y')))];
				}

				break;
			case 'custom':
				foreach ($rows as $key => $value) {
					$x = isset($value['key']) ? (int)$value['key'] : (int)$key;
					$label = (string)($value['label'] ?? $x);

					$chart['data'][] = [$x, (int)$value['total']];
					$chart['xaxis'][] = [$x, $label];
				}

				break;
		}

		return $chart;
	}

	/**
	 * @param array<int, array<string, float|int|string>> $rows
	 * @return array<string, mixed>
	 */
	private function buildSalesChart(string $range, array $rows): array {
		$chart = ['label' => 'Sales', 'data' => [], 'xaxis' => []];

		switch ($range) {
			case 'day':
				foreach ($rows as $key => $value) {
					$chart['data'][] = [$key, round((float)$value['total'], 2)];
				}

				for ($i = 0; $i < 24; $i++) {
					$chart['xaxis'][] = [$i, (string)$i];
				}

				break;
			case 'week':
			case 'last_week':
				foreach ($rows as $key => $value) {
					$chart['data'][] = [$key, round((float)$value['total'], 2)];
				}

				$week_start = ($range === 'last_week')
					? strtotime('-' . date('w') . ' days') - 7 * 86400
					: strtotime('-' . date('w') . ' days');

				for ($i = 0; $i < 7; $i++) {
					$date = date('Y-m-d', $week_start + ($i * 86400));
					$ts = strtotime($date);

					$chart['xaxis'][] = [date('w', $ts), date('D, j M', $ts)];
				}

				break;
			case 'month':
				foreach ($rows as $key => $value) {
					$chart['data'][] = [$key, round((float)$value['total'], 2)];
				}

				for ($i = 1; $i <= (int)date('t'); $i++) {
					$date = date('Y') . '-' . date('m') . '-' . $i;

					$chart['xaxis'][] = [date('j', strtotime($date)), date('d', strtotime($date))];
				}

				break;
			case 'year':
				foreach ($rows as $key => $value) {
					$chart['data'][] = [$key, round((float)$value['total'], 2)];
				}

				for ($i = 1; $i <= 12; $i++) {
					$chart['xaxis'][] = [$i, date('M', mktime(0, 0, 0, $i, 1, (int)date('Y')))];
				}

				break;
			case 'custom':
				foreach ($rows as $key => $value) {
					$x = isset($value['key']) ? (int)$value['key'] : (int)$key;
					$label = (string)($value['label'] ?? $x);

					$chart['data'][] = [$x, round((float)$value['total'], 2)];
					$chart['xaxis'][] = [$x, $label];
				}

				break;
		}

		return $chart;
	}

	private function getCustomBucketLabel(): string {
		switch ($this->customBucket) {
			case 'hour':
				return 'By hour';
			case 'week':
				return 'By week';
			case 'month':
				return 'By month';
			default:
				return 'By day';
		}
	}

	public function getPeriodFilterLabel(string $range): string {
		switch ($range) {
			case 'day':
				return 'Today';
			case 'week':
				return 'This week';
			case 'last_week':
				return 'Last week';
			case 'month':
				return 'This month';
			case 'year':
				return 'This year';
			case 'custom':
				return 'Custom range';
			default:
				return '';
		}
	}

	public function getPeriodDateRange(string $range): string {
		if ($range === 'custom' && $this->customFrom && $this->customTo) {
			return $this->formatDateSpan($this->customFrom, $this->customTo);
		}

		switch ($range) {
			case 'day':
				return date('l, j F Y');
			case 'week':
				$week_start = strtotime('-' . date('w') . ' days');

				return $this->formatDateSpan(date('Y-m-d', $week_start), date('Y-m-d', $week_start + 6 * 86400));
			case 'last_week':
				$current_week_start = strtotime('-' . date('w') . ' days');
				$last_week_start = $current_week_start - 7 * 86400;

				return $this->formatDateSpan(date('Y-m-d', $last_week_start), date('Y-m-d', $last_week_start + 6 * 86400));
			case 'month':
				return date('F Y');
			case 'year':
				$y = date('Y');

				return $this->formatDateSpan($y . '-01-01', $y . '-12-31');
			default:
				return '';
		}
	}

	/**
	 * Location aggregates (shipping address) for multi-site dashboard.
	 *
	 * @return array<string, mixed>
	 */
	public function getLocationPayload(string $range, string $site_code = '', ?string $date_from = null, ?string $date_to = null, string $postcode = '', int $zone_id = 0): array {
		if ($range === 'custom') {
			$resolved = $this->resolveCustomRange($date_from, $date_to);

			if (!empty($resolved['error'])) {
				return [
					'success'   => false,
					'error'     => $resolved['error'],
					'site_code' => $site_code,
					'range'     => 'custom'
				];
			}

			$this->customFrom = $resolved['from'];
			$this->customTo = $resolved['to'];
			$this->customBucket = $resolved['bucket'];
		} else {
			$range = $this->normalizeRange($range);
			$this->customFrom = null;
			$this->customTo = null;
		}

		$bounds = $this->getPeriodFromTo($range);

		if ($bounds === null) {
			return [
				'success'   => false,
				'error'     => 'Could not resolve date range.',
				'site_code' => $site_code,
				'range'     => $range
			];
		}

		$extra = $this->buildLocationExtraFilterSql($postcode, $zone_id);
		$zones = $this->queryLocationByZone($bounds['from'], $bounds['to'], $extra);
		$postcodes = $this->queryLocationByPostcode($bounds['from'], $bounds['to'], $extra, 50);

		$order_count = 0;
		$sales_total = 0.0;

		foreach ($zones as $row) {
			$order_count += (int)$row['orders'];
			$sales_total += (float)$row['sales'];
		}

		$period_filter = $this->getPeriodFilterLabel($range);

		if ($range === 'custom') {
			$period_filter .= ' · ' . $this->getCustomBucketLabel();
		}

		return [
			'success'       => true,
			'site_code'     => $site_code,
			'range'         => $range,
			'period_filter' => $period_filter,
			'period_dates'  => $this->getPeriodDateRange($range),
			'address_type'  => 'shipping',
			'zones'         => $zones,
			'postcodes'     => $postcodes,
			'summary'       => [
				'order_count' => $order_count,
				'sales_total' => round($sales_total, 2)
			]
		];
	}

	/**
	 * Daily report rows: Date × Postcode × State (site name added by hub).
	 *
	 * @return array<string, mixed>
	 */
	public function getReportPayload(string $range, string $site_code = '', ?string $date_from = null, ?string $date_to = null): array {
		if ($range === 'custom') {
			$resolved = $this->resolveCustomRange($date_from, $date_to);

			if (!empty($resolved['error'])) {
				return [
					'success'   => false,
					'error'     => $resolved['error'],
					'site_code' => $site_code,
					'range'     => 'custom'
				];
			}

			$this->customFrom = $resolved['from'];
			$this->customTo = $resolved['to'];
			$this->customBucket = $resolved['bucket'];
		} else {
			$range = $this->normalizeRange($range);
			$this->customFrom = null;
			$this->customTo = null;
		}

		$bounds = $this->getPeriodFromTo($range);

		if ($bounds === null) {
			return [
				'success'   => false,
				'error'     => 'Could not resolve date range.',
				'site_code' => $site_code,
				'range'     => $range
			];
		}

		$rows = $this->queryDailyReportRows($bounds['from'], $bounds['to']);

		$period_filter = $this->getPeriodFilterLabel($range);

		if ($range === 'custom') {
			$period_filter .= ' · ' . $this->getCustomBucketLabel();
		}

		return [
			'success'       => true,
			'site_code'     => $site_code,
			'range'         => $range,
			'period_filter' => $period_filter,
			'period_dates'  => $this->getPeriodDateRange($range),
			'rows'          => $rows
		];
	}

	/**
	 * Gross sales include GST. COGS uses the current product.unit_cost.
	 *
	 * @return array<string, mixed>
	 */
	public function getProductPayload(string $range, string $site_code = '', ?string $date_from = null, ?string $date_to = null): array {
		if ($range === 'custom') {
			$resolved = $this->resolveCustomRange($date_from, $date_to);

			if (!empty($resolved['error'])) {
				return [
					'success'   => false,
					'error'     => $resolved['error'],
					'site_code' => $site_code,
					'range'     => 'custom'
				];
			}

			$this->customFrom = $resolved['from'];
			$this->customTo = $resolved['to'];
			$this->customBucket = $resolved['bucket'];
		} else {
			$range = $this->normalizeRange($range);
			$this->customFrom = null;
			$this->customTo = null;
		}

		$bounds = $this->getPeriodFromTo($range);

		if ($bounds === null) {
			return [
				'success'   => false,
				'error'     => 'Could not resolve date range.',
				'site_code' => $site_code,
				'range'     => $range
			];
		}

		$rows = $this->queryProductRows($bounds['from'], $bounds['to']);

		$period_filter = $this->getPeriodFilterLabel($range);

		if ($range === 'custom') {
			$period_filter .= ' · ' . $this->getCustomBucketLabel();
		}

		return [
			'success'       => true,
			'site_code'     => $site_code,
			'range'         => $range,
			'period_filter' => $period_filter,
			'period_dates'  => $this->getPeriodDateRange($range),
			'rows'          => $rows
		];
	}

	/**
	 * One row per date and product. Uses the sales status filter.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function queryProductRows(string $from, string $to): array {
		$filter = str_replace('`order_status_id`', '`o`.`order_status_id`', $this->getSalesFilterSql());

		$sql = "SELECT DATE(`o`.`date_added`) AS `order_date`,
				MAX(TRIM(IFNULL(`pc`.`value`, ''))) AS `barcode`,
				MAX(`op`.`name`) AS `product_name`,
				MAX(IFNULL(`m`.`name`, '')) AS `brand`,
				COUNT(DISTINCT `o`.`order_id`) AS `orders`,
				SUM(`op`.`quantity`) AS `units`,
				SUM((`op`.`price` + `op`.`tax`) * `op`.`quantity`) AS `gross_sales`,
				SUM(`op`.`quantity` * IFNULL(`p`.`unit_cost`, 0)) AS `cogs`,
				SUM(`op`.`tax` * `op`.`quantity`) AS `gst`
			FROM `" . DB_PREFIX . "order` `o`
			INNER JOIN `" . DB_PREFIX . "order_product` `op` ON (`o`.`order_id` = `op`.`order_id`)
			LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`op`.`product_id` = `p`.`product_id`)
			LEFT JOIN `" . DB_PREFIX . "product_code` `pc` ON (`op`.`product_id` = `pc`.`product_id` AND `pc`.`code` = 'ean')
			LEFT JOIN `" . DB_PREFIX . "manufacturer` `m` ON (`p`.`manufacturer_id` = `m`.`manufacturer_id`)
			WHERE " . $filter . "
			AND DATE(`o`.`date_added`) >= DATE('" . $this->db->escape($from) . "')
			AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape($to) . "')
			GROUP BY DATE(`o`.`date_added`), `op`.`product_id`
			ORDER BY `order_date`, `product_name`";

		$rows = [];

		foreach ($this->db->query($sql)->rows as $row) {
			$rows[] = [
				'date'         => (string)$row['order_date'],
				'barcode'      => (string)($row['barcode'] ?? ''),
				'product_name' => (string)($row['product_name'] ?? ''),
				'brand'        => (string)($row['brand'] ?? ''),
				'orders'       => (int)($row['orders'] ?? 0),
				'units'        => (int)($row['units'] ?? 0),
				'gross_sales'  => round((float)($row['gross_sales'] ?? 0), 2),
				'cogs'         => round((float)($row['cogs'] ?? 0), 2),
				'gst'          => round((float)($row['gst'] ?? 0), 2)
			];
		}

		return $rows;
	}

	/**
	 * Build Date × Postal × State rows with orders, items, sales, cogs, gst.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function queryDailyReportRows(string $from, string $to): array {
		// Prefix status filter for aliased order table (`o`).
		$filter = str_replace('`order_status_id`', '`o`.`order_status_id`', $this->getSalesFilterSql());
		$date_sql = " DATE(`o`.`date_added`) >= DATE('" . $this->db->escape($from) . "')
			AND DATE(`o`.`date_added`) <= DATE('" . $this->db->escape($to) . "')";

		$map = [];

		// 1) Orders + sales
		$orders_sql = "SELECT DATE(`o`.`date_added`) AS `order_date`,
				`o`.`shipping_postcode`,
				`o`.`shipping_zone`,
				COUNT(*) AS `orders`,
				SUM(`o`.`total`) AS `sales`
			FROM `" . DB_PREFIX . "order` `o`
			WHERE " . $filter . " AND " . $date_sql . "
			GROUP BY DATE(`o`.`date_added`), `o`.`shipping_postcode`, `o`.`shipping_zone`";

		foreach ($this->db->query($orders_sql)->rows as $row) {
			$key = $this->reportRowKey((string)$row['order_date'], (string)$row['shipping_postcode'], (string)$row['shipping_zone']);

			$map[$key] = [
				'date'     => (string)$row['order_date'],
				'postcode' => $this->locationPostcodeValue((string)$row['shipping_postcode']),
				'state'    => $this->locationZoneName((string)$row['shipping_zone']),
				'orders'   => (int)$row['orders'],
				'items'    => 0,
				'sales'    => round((float)($row['sales'] ?? 0), 2),
				'cogs'     => 0.0,
				'gst'      => 0.0
			];
		}

		// 2) Items + COGS (current product.unit_cost)
		$items_sql = "SELECT DATE(`o`.`date_added`) AS `order_date`,
				`o`.`shipping_postcode`,
				`o`.`shipping_zone`,
				SUM(`op`.`quantity`) AS `items`,
				SUM(`op`.`quantity` * IFNULL(`p`.`unit_cost`, 0)) AS `cogs`
			FROM `" . DB_PREFIX . "order` `o`
			INNER JOIN `" . DB_PREFIX . "order_product` `op` ON (`o`.`order_id` = `op`.`order_id`)
			LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`op`.`product_id` = `p`.`product_id`)
			WHERE " . $filter . " AND " . $date_sql . "
			GROUP BY DATE(`o`.`date_added`), `o`.`shipping_postcode`, `o`.`shipping_zone`";

		foreach ($this->db->query($items_sql)->rows as $row) {
			$key = $this->reportRowKey((string)$row['order_date'], (string)$row['shipping_postcode'], (string)$row['shipping_zone']);

			if (!isset($map[$key])) {
				$map[$key] = [
					'date'     => (string)$row['order_date'],
					'postcode' => $this->locationPostcodeValue((string)$row['shipping_postcode']),
					'state'    => $this->locationZoneName((string)$row['shipping_zone']),
					'orders'   => 0,
					'items'    => 0,
					'sales'    => 0.0,
					'cogs'     => 0.0,
					'gst'      => 0.0
				];
			}

			$map[$key]['items'] = (int)($row['items'] ?? 0);
			$map[$key]['cogs'] = round((float)($row['cogs'] ?? 0), 2);
		}

		// 3) GST from order_total tax lines
		$gst_sql = "SELECT DATE(`o`.`date_added`) AS `order_date`,
				`o`.`shipping_postcode`,
				`o`.`shipping_zone`,
				SUM(`ot`.`value`) AS `gst`
			FROM `" . DB_PREFIX . "order` `o`
			INNER JOIN `" . DB_PREFIX . "order_total` `ot` ON (`o`.`order_id` = `ot`.`order_id`)
			WHERE " . $filter . " AND " . $date_sql . "
			AND `ot`.`code` = 'tax'
			GROUP BY DATE(`o`.`date_added`), `o`.`shipping_postcode`, `o`.`shipping_zone`";

		foreach ($this->db->query($gst_sql)->rows as $row) {
			$key = $this->reportRowKey((string)$row['order_date'], (string)$row['shipping_postcode'], (string)$row['shipping_zone']);

			if (!isset($map[$key])) {
				continue;
			}

			$map[$key]['gst'] = round((float)($row['gst'] ?? 0), 2);
		}

		$list = array_values($map);

		usort($list, static function (array $a, array $b): int {
			if ($a['date'] !== $b['date']) {
				return strcmp($a['date'], $b['date']);
			}

			if ($a['state'] !== $b['state']) {
				return strcmp($a['state'], $b['state']);
			}

			return strcmp($a['postcode'], $b['postcode']);
		});

		return $list;
	}

	private function reportRowKey(string $date, string $postcode, string $state): string {
		return $date . '|' . strtolower(trim($postcode)) . '|' . strtolower(trim($state));
	}

	/**
	 * @return array{from: string, to: string}|null
	 */
	private function getPeriodFromTo(string $range): ?array {
		if ($range === 'custom' && $this->customFrom && $this->customTo) {
			return [
				'from' => $this->customFrom,
				'to'   => $this->customTo
			];
		}

		switch ($range) {
			case 'day':
				$today = date('Y-m-d');

				return ['from' => $today, 'to' => $today];
			case 'week':
				$week_start = strtotime('-' . date('w') . ' days');

				return [
					'from' => date('Y-m-d', $week_start),
					'to'   => date('Y-m-d', $week_start + 6 * 86400)
				];
			case 'last_week':
				$current_week_start = strtotime('-' . date('w') . ' days');
				$last_week_start = $current_week_start - 7 * 86400;

				return [
					'from' => date('Y-m-d', $last_week_start),
					'to'   => date('Y-m-d', $last_week_start + 6 * 86400)
				];
			case 'month':
				return [
					'from' => date('Y-m-01'),
					'to'   => date('Y-m-t')
				];
			case 'year':
				$y = date('Y');

				return [
					'from' => $y . '-01-01',
					'to'   => $y . '-12-31'
				];
			default:
				return null;
		}
	}

	private function buildLocationExtraFilterSql(string $postcode, int $zone_id): string {
		$sql = '';

		if ($zone_id > 0) {
			$sql .= " AND `shipping_zone_id` = '" . (int)$zone_id . "'";
		}

		$postcode = trim($postcode);

		if ($postcode !== '') {
			$sql .= " AND `shipping_postcode` LIKE '%" . $this->db->escape($postcode) . "%'";
		}

		return $sql;
	}

	/**
	 * Orders counted with orders status filter; sales summed with sales status filter.
	 *
	 * @return list<array{zone_id: int, zone: string, orders: int, sales: float}>
	 */
	private function queryLocationByZone(string $from, string $to, string $extra_sql): array {
		$rows = [];

		$orders_sql = "SELECT `shipping_zone_id`, `shipping_zone`, COUNT(*) AS `orders`
			FROM `" . DB_PREFIX . "order`
			WHERE " . $this->getOrderFilterSql() . "
			AND DATE(`date_added`) >= DATE('" . $this->db->escape($from) . "')
			AND DATE(`date_added`) <= DATE('" . $this->db->escape($to) . "')" . $extra_sql . "
			GROUP BY `shipping_zone_id`, `shipping_zone`";

		foreach ($this->db->query($orders_sql)->rows as $row) {
			$key = $this->locationZoneKey((int)$row['shipping_zone_id'], (string)$row['shipping_zone']);

			$rows[$key] = [
				'zone_id' => (int)$row['shipping_zone_id'],
				'zone'    => $this->locationZoneName((string)$row['shipping_zone']),
				'orders'  => (int)$row['orders'],
				'sales'   => 0.0
			];
		}

		$sales_sql = "SELECT `shipping_zone_id`, `shipping_zone`, SUM(`total`) AS `sales`
			FROM `" . DB_PREFIX . "order`
			WHERE " . $this->getSalesFilterSql() . "
			AND DATE(`date_added`) >= DATE('" . $this->db->escape($from) . "')
			AND DATE(`date_added`) <= DATE('" . $this->db->escape($to) . "')" . $extra_sql . "
			GROUP BY `shipping_zone_id`, `shipping_zone`";

		foreach ($this->db->query($sales_sql)->rows as $row) {
			$key = $this->locationZoneKey((int)$row['shipping_zone_id'], (string)$row['shipping_zone']);

			if (!isset($rows[$key])) {
				$rows[$key] = [
					'zone_id' => (int)$row['shipping_zone_id'],
					'zone'    => $this->locationZoneName((string)$row['shipping_zone']),
					'orders'  => 0,
					'sales'   => 0.0
				];
			}

			$rows[$key]['sales'] = round((float)($row['sales'] ?? 0), 2);
		}

		$list = array_values($rows);

		usort($list, static function (array $a, array $b): int {
			return $b['orders'] <=> $a['orders'];
		});

		return $list;
	}

	/**
	 * @return list<array{zone_id: int, zone: string, postcode: string, suburb: string, orders: int, sales: float}>
	 */
	private function queryLocationByPostcode(string $from, string $to, string $extra_sql, int $limit): array {
		$orders_map = [];

		$orders_sql = "SELECT `shipping_zone_id`, `shipping_zone`, `shipping_postcode`, `shipping_city`, COUNT(*) AS `orders`
			FROM `" . DB_PREFIX . "order`
			WHERE " . $this->getOrderFilterSql() . "
			AND DATE(`date_added`) >= DATE('" . $this->db->escape($from) . "')
			AND DATE(`date_added`) <= DATE('" . $this->db->escape($to) . "')" . $extra_sql . "
			GROUP BY `shipping_zone_id`, `shipping_zone`, `shipping_postcode`, `shipping_city`";

		foreach ($this->db->query($orders_sql)->rows as $row) {
			$key = $this->locationPostcodeKey(
				(int)$row['shipping_zone_id'],
				(string)$row['shipping_zone'],
				(string)$row['shipping_postcode'],
				(string)$row['shipping_city']
			);

			$orders_map[$key] = [
				'zone_id'  => (int)$row['shipping_zone_id'],
				'zone'     => $this->locationZoneName((string)$row['shipping_zone']),
				'postcode' => $this->locationPostcodeValue((string)$row['shipping_postcode']),
				'suburb'   => trim((string)$row['shipping_city']),
				'orders'   => (int)$row['orders'],
				'sales'    => 0.0
			];
		}

		$sales_sql = "SELECT `shipping_zone_id`, `shipping_zone`, `shipping_postcode`, `shipping_city`, SUM(`total`) AS `sales`
			FROM `" . DB_PREFIX . "order`
			WHERE " . $this->getSalesFilterSql() . "
			AND DATE(`date_added`) >= DATE('" . $this->db->escape($from) . "')
			AND DATE(`date_added`) <= DATE('" . $this->db->escape($to) . "')" . $extra_sql . "
			GROUP BY `shipping_zone_id`, `shipping_zone`, `shipping_postcode`, `shipping_city`";

		foreach ($this->db->query($sales_sql)->rows as $row) {
			$key = $this->locationPostcodeKey(
				(int)$row['shipping_zone_id'],
				(string)$row['shipping_zone'],
				(string)$row['shipping_postcode'],
				(string)$row['shipping_city']
			);

			if (!isset($orders_map[$key])) {
				$orders_map[$key] = [
					'zone_id'  => (int)$row['shipping_zone_id'],
					'zone'     => $this->locationZoneName((string)$row['shipping_zone']),
					'postcode' => $this->locationPostcodeValue((string)$row['shipping_postcode']),
					'suburb'   => trim((string)$row['shipping_city']),
					'orders'   => 0,
					'sales'    => 0.0
				];
			}

			$orders_map[$key]['sales'] = round((float)($row['sales'] ?? 0), 2);
		}

		$rows = array_values($orders_map);

		usort($rows, static function (array $a, array $b): int {
			return $b['orders'] <=> $a['orders'];
		});

		if ($limit > 0 && count($rows) > $limit) {
			$rows = array_slice($rows, 0, $limit);
		}

		return $rows;
	}

	private function locationZoneKey(int $zone_id, string $zone): string {
		return $zone_id . '|' . strtolower(trim($zone));
	}

	private function locationPostcodeKey(int $zone_id, string $zone, string $postcode, string $city): string {
		return $this->locationZoneKey($zone_id, $zone) . '|' . strtolower(trim($postcode)) . '|' . strtolower(trim($city));
	}

	private function locationZoneName(string $zone): string {
		$zone = trim($zone);

		return $zone !== '' ? $zone : 'Unknown';
	}

	private function locationPostcodeValue(string $postcode): string {
		$postcode = trim($postcode);

		return $postcode !== '' ? $postcode : 'Unknown';
	}

	/**
	 * @return array{success: bool, statuses?: list<array{order_status_id: int, name: string}>, error?: string}
	 */
	public function getStatusesPayload(): array {
		$language_id = (int)$this->config->get('config_language_id');

		$query = $this->db->query("SELECT `order_status_id`, `name` FROM `" . DB_PREFIX . "order_status` WHERE `language_id` = '" . (int)$language_id . "' ORDER BY `name`");

		$statuses = [];

		foreach ($query->rows as $row) {
			$statuses[] = [
				'order_status_id' => (int)$row['order_status_id'],
				'name'            => (string)$row['name']
			];
		}

		return [
			'success'  => true,
			'statuses' => $statuses
		];
	}

	private function formatDateSpan(string $startYmd, string $endYmd): string {
		$t1 = strtotime($startYmd);
		$t2 = strtotime($endYmd);

		if ($t1 === false || $t2 === false) {
			return '';
		}

		if (date('Y', $t1) === date('Y', $t2)) {
			return date('j M', $t1) . ' - ' . date('j M Y', $t2);
		}

		return date('j M Y', $t1) . ' - ' . date('j M Y', $t2);
	}
}
