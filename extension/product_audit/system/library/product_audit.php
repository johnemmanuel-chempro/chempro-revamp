<?php
namespace Opencart\System\Library\Extension\ProductAudit;

/**
 * Delta comparison and storage for product edits.
 * Reads product rows. Does not call product, cart, or checkout models.
 */
class ProductAudit {
	public const RETENTION_DAYS = 180;
	public const VALUE_LIMIT = 4000;
	public const PURGE_BATCH = 2000;
	public const PURGE_BATCHES = 20;

	private const SCALAR_SKIP = [
		'product_id' => true,
		'date_added' => true,
		'date_modified' => true,
		'viewed' => true
	];

	private const DESCRIPTION_FIELDS = [
		'name' => true,
		'description' => true,
		'quick_facts' => true,
		'ingredients' => true,
		'directions' => true,
		'warnings' => true,
		'howto' => true,
		'tag' => true,
		'meta_title' => true,
		'meta_description' => true,
		'meta_keyword' => true,
		'seo_h1' => true,
		'seo_h2' => true,
		'seo_h3' => true,
		'image_alt' => true,
		'image_title' => true
	];

	private const ID_LISTS = [
		'product_category' => ['product_to_category', 'category_id', false],
		'product_filter' => ['product_filter', 'filter_id', false],
		'product_store' => ['product_to_store', 'store_id', true],
		'product_download' => ['product_to_download', 'download_id', false],
		'product_related' => ['product_related', 'related_id', false],
		'product_alternative' => ['product_alternative', 'alternative_id', false],
		'product_generic' => ['product_generic', 'generic_id', false],
		'product_bundled_products' => ['product_bundled_products', 'bundled_product_id', false]
	];

	private object $db;

	/** @var array<string, array<int, array<string, mixed>>> */
	private array $matchCache = [];

	public function __construct(object $db) {
		$this->db = $db;
	}

	public function installSchema(): void {
		$this->ensureDirectory();
	}

	/**
	 * Point-in-time read used only to diff the incoming edit.
	 * Child tables are read when that part of the payload is present.
	 *
	 * @param array<string, mixed> $payload
	 *
	 * @return array<string, mixed>
	 */
	public function snapshot(int $productId, array $payload): array {
		$state = [
			'found' => false,
			'row' => [],
			'descriptions' => [],
			'lists' => [],
			'codes' => [],
			'images' => [],
			'discounts' => [],
			'seo' => [],
			'layouts' => [],
			'rewards' => [],
			'track' => []
		];

		if ($productId < 1) {
			return $state;
		}

		$query = $this->db->query("SELECT * FROM `" . $this->prefix() . "product` WHERE `product_id` = '" . $productId . "' LIMIT 1");

		if (empty($query->num_rows) || empty($query->row) || !is_array($query->row)) {
			return $state;
		}

		$state['found'] = true;
		$state['row'] = $query->row;

		if (isset($payload['product_description']) && is_array($payload['product_description'])) {
			$this->track($state, 'descriptions', function () use ($productId): array {
				return $this->loadDescriptions($productId);
			});
		}

		foreach (self::ID_LISTS as $key => $definition) {
			if (!isset($payload[$key]) || !is_array($payload[$key])) {
				continue;
			}

			[$table, $column, $allowZero] = $definition;
			$this->track($state, 'lists.' . $key, function () use ($productId, $table, $column, $allowZero): array {
				return $this->loadIds($productId, $table, $column, $allowZero);
			});
		}

		if (isset($payload['product_code']) && is_array($payload['product_code'])) {
			$this->track($state, 'codes', function () use ($productId): array {
				return $this->loadCodes($productId);
			});
		}

		if (isset($payload['product_image']) && is_array($payload['product_image'])) {
			$this->track($state, 'images', function () use ($productId): array {
				return $this->loadImages($productId);
			});
		}

		if (isset($payload['product_discount']) && is_array($payload['product_discount'])) {
			$this->track($state, 'discounts', function () use ($productId): array {
				return $this->loadDiscounts($productId);
			});
		}

		if (isset($payload['product_seo_url']) && is_array($payload['product_seo_url'])) {
			$this->track($state, 'seo', function () use ($productId): array {
				return $this->loadSeo($productId);
			});
		}

		if (isset($payload['product_layout']) && is_array($payload['product_layout'])) {
			$this->track($state, 'layouts', function () use ($productId): array {
				return $this->loadLayouts($productId);
			});
		}

		if (isset($payload['product_reward']) && is_array($payload['product_reward'])) {
			$this->track($state, 'rewards', function () use ($productId): array {
				return $this->loadRewards($productId);
			});
		}

		return $state;
	}

	/**
	 * @param array<string, mixed> $before
	 * @param array<string, mixed> $payload
	 *
	 * @return array<string, array{old: mixed, new: mixed}>
	 */
	public function diff(array $before, array $payload): array {
		if (empty($before['found']) || empty($before['row']) || !is_array($before['row'])) {
			return [];
		}

		$changes = [];

		foreach ($payload as $field => $newValue) {
			if (!is_string($field) || isset(self::SCALAR_SKIP[$field]) || !array_key_exists($field, $before['row'])) {
				continue;
			}

			$oldValue = $before['row'][$field];

			if ($this->valuesEqual($oldValue, $newValue)) {
				continue;
			}

			$this->put($changes, $field, $oldValue, $newValue);
		}

		if (!empty($before['track']['descriptions'])) {
			$this->diffDescriptions($changes, $before['descriptions'] ?? [], $payload['product_description'] ?? []);
		}

		foreach (self::ID_LISTS as $key => $definition) {
			if (empty($before['track']['lists.' . $key])) {
				continue;
			}

			$oldIds = is_array($before['lists'][$key] ?? null) ? $before['lists'][$key] : [];
			$newIds = $this->idList(is_array($payload[$key] ?? null) ? $payload[$key] : [], (bool)$definition[2]);

			if ($oldIds !== $newIds) {
				$this->put($changes, $key, $oldIds, $newIds);
			}
		}

		if (!empty($before['track']['codes'])) {
			$oldCodes = is_array($before['codes'] ?? null) ? $before['codes'] : [];
			$newCodes = $this->canonicalCodes($payload['product_code'] ?? []);

			if ($oldCodes !== $newCodes) {
				$this->put($changes, 'product_code', $oldCodes, $newCodes);
			}
		}

		if (!empty($before['track']['images'])) {
			$oldImages = is_array($before['images'] ?? null) ? $before['images'] : [];
			$newImages = $this->canonicalImages($payload['product_image'] ?? []);

			if ($oldImages !== $newImages) {
				$this->put($changes, 'product_image', $oldImages, $newImages);
			}
		}

		if (!empty($before['track']['discounts'])) {
			$oldDiscounts = is_array($before['discounts'] ?? null) ? $before['discounts'] : [];
			$newDiscounts = $this->canonicalDiscounts($payload['product_discount'] ?? []);

			if ($oldDiscounts !== $newDiscounts) {
				$this->put($changes, 'product_discount', $oldDiscounts, $newDiscounts);
			}
		}

		if (!empty($before['track']['seo'])) {
			$this->diffMap($changes, 'seo', is_array($before['seo'] ?? null) ? $before['seo'] : [], $this->canonicalSeo($payload['product_seo_url'] ?? []));
		}

		if (!empty($before['track']['layouts'])) {
			$oldLayouts = is_array($before['layouts'] ?? null) ? $before['layouts'] : [];
			$newLayouts = $this->canonicalLayouts($payload['product_layout'] ?? []);

			if ($oldLayouts !== $newLayouts) {
				$this->put($changes, 'product_layout', $oldLayouts, $newLayouts);
			}
		}

		if (!empty($before['track']['rewards'])) {
			$oldRewards = is_array($before['rewards'] ?? null) ? $before['rewards'] : [];
			$newRewards = $this->canonicalRewards($payload['product_reward'] ?? []);

			if ($oldRewards !== $newRewards) {
				$this->put($changes, 'product_reward', $oldRewards, $newRewards);
			}
		}

		return $changes;
	}

	/**
	 * @param array<string, array{old: mixed, new: mixed}> $changes
	 */
	public function insert(int $productId, int $userId, string $userName, string $ip, array $changes): void {
		if ($productId < 1 || !$changes) {
			return;
		}

		$userId = max(0, $userId);
		$userName = $this->clip($this->plain($userName), 128);
		$ip = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
		$line = json_encode([
			'at' => date('Y-m-d H:i:s'),
			'product_id' => $productId,
			'user_id' => $userId,
			'user_name' => $userName,
			'ip' => $ip,
			'changes' => $changes
		], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);

		if ($line === '' || $line === '[]' || $line === '{}') {
			return;
		}

		$file = $this->ensureDirectory() . date('Y-m-d') . '.log';
		$written = file_put_contents($file, $line . "\n", FILE_APPEND | LOCK_EX);

		if ($written === false) {
			throw new \RuntimeException('Audit log could not be written.');
		}

		$this->matchCache = [];
	}

	public function purge(int $days, int $batches = self::PURGE_BATCHES): int {
		$days = $this->retentionDays($days);
		$cutoff = date('Y-m-d', strtotime('-' . $days . ' days'));
		$deleted = 0;

		foreach ($this->filesFor([]) as $file) {
			$day = basename($file, '.log');

			if ($day >= $cutoff) {
				continue;
			}

			if (@unlink($file)) {
				$deleted++;
			}
		}

		$this->matchCache = [];

		return $deleted;
	}

	public function retentionDays(int $days): int {
		if ($days < 1) {
			return self::RETENTION_DAYS;
		}

		return min(3650, $days);
	}

	public function latestAt(): string {
		$files = $this->filesFor([]);

		if (!$files) {
			return '';
		}

		$last = '';
		$handle = fopen($files[0], 'rb');

		if ($handle === false) {
			return '';
		}

		while (($line = fgets($handle)) !== false) {
			$trim = trim($line);

			if ($trim !== '') {
				$last = $trim;
			}
		}

		fclose($handle);
		$row = json_decode($last, true);

		return is_array($row) ? (string)($row['at'] ?? '') : '';
	}

	/**
	 * @param array<string, mixed> $filter
	 */
	public function total(array $filter = []): int {
		return count($this->matched($filter));
	}

	/**
	 * @param array<string, mixed> $filter
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function entries(int $start, int $limit, array $filter = []): array {
		$start = max(0, $start);
		$limit = max(1, min(1000, $limit));

		return array_slice($this->matched($filter), $start, $limit);
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function actors(): array {
		$users = [];

		foreach ($this->filesFor([]) as $file) {
			foreach ($this->readRows($file) as $row) {
				$id = (int)($row['user_id'] ?? 0);

				if (!isset($users[$id]) || $users[$id]['user_name'] === '') {
					$users[$id] = [
						'user_id' => $id,
						'user_name' => (string)($row['user_name'] ?? '')
					];
				}
			}
		}

		return array_values($users);
	}

	/**
	 * Deletes log lines that match the filter. An empty filter deletes the log files.
	 *
	 * @param array<string, mixed> $filter
	 */
	public function clear(array $filter): int {
		$deleted = 0;
		$selective = (int)($filter['product_id'] ?? 0) > 0 || (array_key_exists('user_id', $filter) && $filter['user_id'] !== null && $filter['user_id'] !== '');

		foreach ($this->filesFor($filter) as $file) {
			if (!$selective) {
				$deleted += $this->countRows($file);
				@unlink($file);
				continue;
			}

			$deleted += $this->rewriteWithout($file, $filter);
		}

		$this->matchCache = [];

		return $deleted;
	}

	/**
	 * @param array<string, mixed> $filter
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function matched(array $filter): array {
		$key = json_encode($filter);

		if ($key !== false && isset($this->matchCache[$key])) {
			return $this->matchCache[$key];
		}

		$rows = [];

		foreach ($this->filesFor($filter) as $file) {
			foreach ($this->readRows($file) as $row) {
				if ($this->rowMatches($row, $filter)) {
					$rows[] = $this->presentRow($row);
				}
			}
		}

		usort($rows, function (array $a, array $b): int {
			return strcmp((string)$b['created_at'], (string)$a['created_at']);
		});

		if ($key !== false) {
			$this->matchCache[$key] = $rows;
		}

		return $rows;
	}

	/**
	 * @param array<string, mixed> $filter
	 *
	 * @return array<int, string>
	 */
	private function filesFor(array $filter): array {
		$directory = $this->directory();

		if (!is_dir($directory)) {
			return [];
		}

		$start = $this->day($filter['date_start'] ?? '');
		$end = $this->day($filter['date_end'] ?? '');
		$files = glob($directory . '*.log');

		if (!is_array($files)) {
			return [];
		}

		$matched = [];

		foreach ($files as $file) {
			$day = basename($file, '.log');

			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
				continue;
			}

			if ($start !== '' && $day < $start) {
				continue;
			}

			if ($end !== '' && $day > $end) {
				continue;
			}

			$matched[] = $file;
		}

		rsort($matched, SORT_STRING);

		return $matched;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function readRows(string $file): array {
		$rows = [];
		$handle = fopen($file, 'rb');

		if ($handle === false) {
			return [];
		}

		while (($line = fgets($handle)) !== false) {
			$trim = trim($line);

			if ($trim === '') {
				continue;
			}

			$row = json_decode($trim, true);

			if (is_array($row)) {
				$rows[] = $row;
			}
		}

		fclose($handle);

		return $rows;
	}

	/**
	 * @param array<string, mixed> $row
	 * @param array<string, mixed> $filter
	 */
	private function rowMatches(array $row, array $filter): bool {
		$productId = (int)($filter['product_id'] ?? 0);

		if ($productId > 0 && (int)($row['product_id'] ?? 0) !== $productId) {
			return false;
		}

		if (array_key_exists('user_id', $filter) && $filter['user_id'] !== null && $filter['user_id'] !== '') {
			return (int)($row['user_id'] ?? 0) === (int)$filter['user_id'];
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $row
	 *
	 * @return array<string, mixed>
	 */
	private function presentRow(array $row): array {
		$changes = $row['changes'] ?? [];

		if (is_string($changes)) {
			$decoded = json_decode($changes, true);
			$changes = is_array($decoded) ? $decoded : [];
		}

		return [
			'product_id' => (int)($row['product_id'] ?? 0),
			'user_id' => (int)($row['user_id'] ?? 0),
			'user_name' => (string)($row['user_name'] ?? ''),
			'ip' => (string)($row['ip'] ?? ''),
			'changes' => is_array($changes) ? $changes : [],
			'created_at' => (string)($row['at'] ?? $row['created_at'] ?? '')
		];
	}

	private function countRows(string $file): int {
		return count($this->readRows($file));
	}

	/**
	 * @param array<string, mixed> $filter
	 */
	private function rewriteWithout(string $file, array $filter): int {
		$tmp = $file . '.tmp';
		$input = fopen($file, 'rb');
		$output = fopen($tmp, 'wb');

		if ($input === false || $output === false) {
			if (is_resource($input)) {
				fclose($input);
			}

			if (is_resource($output)) {
				fclose($output);
			}

			throw new \RuntimeException('Audit log could not be updated.');
		}

		$deleted = 0;
		$kept = 0;

		while (($line = fgets($input)) !== false) {
			$trim = trim($line);

			if ($trim === '') {
				continue;
			}

			$row = json_decode($trim, true);

			if (is_array($row) && $this->rowMatches($row, $filter)) {
				$deleted++;
				continue;
			}

			fwrite($output, $trim . "\n");
			$kept++;
		}

		fclose($input);
		fclose($output);

		if ($kept === 0) {
			@unlink($tmp);
			@unlink($file);

			return $deleted;
		}

		$backup = $file . '.bak';
		@unlink($backup);

		if (!@rename($file, $backup)) {
			@unlink($tmp);
			throw new \RuntimeException('Audit log could not be updated.');
		}

		if (!@rename($tmp, $file)) {
			@rename($backup, $file);
			throw new \RuntimeException('Audit log could not be updated.');
		}

		@unlink($backup);

		return $deleted;
	}

	private function ensureDirectory(): string {
		$directory = $this->directory();

		if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
			throw new \RuntimeException('Audit log directory is not writable.');
		}

		return $directory;
	}

	private function directory(): string {
		if (!defined('DIR_LOGS')) {
			throw new \RuntimeException('Log directory is not configured.');
		}

		return rtrim((string)DIR_LOGS, '/\\') . DIRECTORY_SEPARATOR . 'product_audit' . DIRECTORY_SEPARATOR;
	}

	private function day(mixed $value): string {
		$value = (string)$value;

		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
			return '';
		}

		$year = (int)substr($value, 0, 4);

		if ($year < 1970 || $year > 2100) {
			return '';
		}

		$time = strtotime($value . ' 00:00:00');

		if ($time === false || date('Y-m-d', $time) !== $value) {
			return '';
		}

		return $value;
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function track(array &$state, string $key, callable $loader): void {
		try {
			$value = $loader();

			if ($key === 'descriptions') {
				$state['descriptions'] = is_array($value) ? $value : [];
			} elseif (str_starts_with($key, 'lists.')) {
				$listKey = substr($key, 6);
				$state['lists'][$listKey] = is_array($value) ? $value : [];
			} else {
				$state[$key] = is_array($value) ? $value : [];
			}

			$state['track'][$key] = true;
		} catch (\Throwable $e) {
			$state['track'][$key] = false;
		}
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function loadDescriptions(int $productId): array {
		$query = $this->db->query("SELECT * FROM `" . $this->prefix() . "product_description` WHERE `product_id` = '" . $productId . "'");
		$rows = [];

		foreach ($query->rows ?? [] as $row) {
			if (!is_array($row) || !isset($row['language_id'])) {
				continue;
			}

			$rows[(int)$row['language_id']] = $row;
		}

		return $rows;
	}

	/**
	 * @return array<int, int>
	 */
	private function loadIds(int $productId, string $table, string $column, bool $allowZero): array {
		$table = $this->ident($table);
		$column = $this->ident($column);
		$query = $this->db->query("SELECT `" . $column . "` AS `id` FROM `" . $this->prefix() . $table . "` WHERE `product_id` = '" . $productId . "'");
		$values = [];

		foreach ($query->rows ?? [] as $row) {
			$values[] = $row['id'] ?? null;
		}

		return $this->idList($values, $allowZero);
	}

	/**
	 * @return array<int, array{code: string, value: string}>
	 */
	private function loadCodes(int $productId): array {
		$query = $this->db->query("SELECT `code`, `value` FROM `" . $this->prefix() . "product_code` WHERE `product_id` = '" . $productId . "'");

		return $this->canonicalCodes($query->rows ?? []);
	}

	/**
	 * @return array<int, array{image: string, sort_order: int}>
	 */
	private function loadImages(int $productId): array {
		$query = $this->db->query("SELECT `image`, `sort_order` FROM `" . $this->prefix() . "product_image` WHERE `product_id` = '" . $productId . "'");

		return $this->canonicalImages($query->rows ?? []);
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function loadDiscounts(int $productId): array {
		$query = $this->db->query("SELECT `customer_group_id`, `quantity`, `priority`, `price`, `type`, `special`, `date_start`, `date_end` FROM `" . $this->prefix() . "product_discount` WHERE `product_id` = '" . $productId . "'");

		return $this->canonicalDiscounts($query->rows ?? []);
	}

	/**
	 * @return array<string, string>
	 */
	private function loadSeo(int $productId): array {
		$query = $this->db->query("SELECT `store_id`, `language_id`, `keyword` FROM `" . $this->prefix() . "seo_url` WHERE `key` = 'product_id' AND `value` = '" . $this->db->escape((string)$productId) . "'");
		$map = [];

		foreach ($query->rows ?? [] as $row) {
			if (!is_array($row)) {
				continue;
			}

			$map[(int)($row['store_id'] ?? 0) . ':' . (int)($row['language_id'] ?? 0)] = trim((string)($row['keyword'] ?? ''));
		}

		ksort($map);

		return $map;
	}

	/**
	 * @return array<int, int>
	 */
	private function loadLayouts(int $productId): array {
		$query = $this->db->query("SELECT `store_id`, `layout_id` FROM `" . $this->prefix() . "product_to_layout` WHERE `product_id` = '" . $productId . "'");
		$rows = [];

		foreach ($query->rows ?? [] as $row) {
			if (!is_array($row)) {
				continue;
			}

			$rows[(int)($row['store_id'] ?? 0)] = (int)($row['layout_id'] ?? 0);
		}

		return $this->canonicalLayouts($rows);
	}

	/**
	 * @return array<int, int>
	 */
	private function loadRewards(int $productId): array {
		$query = $this->db->query("SELECT `customer_group_id`, `points` FROM `" . $this->prefix() . "product_reward` WHERE `product_id` = '" . $productId . "'");
		$rows = [];

		foreach ($query->rows ?? [] as $row) {
			if (!is_array($row)) {
				continue;
			}

			$rows[(int)($row['customer_group_id'] ?? 0)] = ['points' => $row['points'] ?? 0];
		}

		return $this->canonicalRewards($rows);
	}

	/**
	 * @param array<string, array{old: mixed, new: mixed}> $changes
	 * @param array<int, array<string, mixed>>             $oldRows
	 * @param mixed                                        $payload
	 */
	private function diffDescriptions(array &$changes, array $oldRows, mixed $payload): void {
		if (!is_array($payload)) {
			return;
		}

		$languages = [];

		foreach ($oldRows as $languageId => $row) {
			$languages[(int)$languageId] = true;
		}

		foreach ($payload as $languageId => $row) {
			if (is_numeric($languageId)) {
				$languages[(int)$languageId] = true;
			}
		}

		foreach (array_keys($languages) as $languageId) {
			$oldRow = is_array($oldRows[$languageId] ?? null) ? $oldRows[$languageId] : [];
			$newRow = is_array($payload[$languageId] ?? null) ? $payload[$languageId] : [];
			$languageExists = array_key_exists($languageId, $payload);

			foreach (self::DESCRIPTION_FIELDS as $field => $unused) {
				$oldHas = array_key_exists($field, $oldRow);
				$newHas = $languageExists && array_key_exists($field, $newRow);

				if ($oldHas && !$languageExists) {
					if ($this->valuesEqual($oldRow[$field], '')) {
						continue;
					}

					$this->put($changes, 'description.' . $languageId . '.' . $field, $oldRow[$field], '');
					continue;
				}

				if (!$newHas) {
					continue;
				}

				if ($oldHas) {
					if ($this->valuesEqual($oldRow[$field], $newRow[$field])) {
						continue;
					}

					$this->put($changes, 'description.' . $languageId . '.' . $field, $oldRow[$field], $newRow[$field]);
					continue;
				}

				if (!$oldRow && !$this->valuesEqual('', $newRow[$field])) {
					$this->put($changes, 'description.' . $languageId . '.' . $field, '', $newRow[$field]);
				}
			}
		}
	}

	/**
	 * @param array<string, array{old: mixed, new: mixed}> $changes
	 * @param array<string, string>                        $oldMap
	 * @param array<string, string>                        $newMap
	 */
	private function diffMap(array &$changes, string $prefix, array $oldMap, array $newMap): void {
		$keys = array_unique(array_merge(array_keys($oldMap), array_keys($newMap)));
		sort($keys);

		foreach ($keys as $key) {
			$oldValue = $oldMap[$key] ?? '';
			$newValue = $newMap[$key] ?? '';

			if ($this->valuesEqual($oldValue, $newValue)) {
				continue;
			}

			$this->put($changes, $prefix . '.' . $key, $oldValue, $newValue);
		}
	}

	/**
	 * @param array<mixed> $values
	 *
	 * @return array<int, int>
	 */
	private function idList(array $values, bool $allowZero): array {
		$ids = [];

		foreach ($values as $value) {
			if (is_array($value) || is_object($value) || !is_numeric($value)) {
				continue;
			}

			$id = (int)$value;

			if ($id > 0 || ($allowZero && $id === 0)) {
				$ids[$id] = $id;
			}
		}

		$ids = array_values($ids);
		sort($ids);

		return $ids;
	}

	/**
	 * @param mixed $rows
	 *
	 * @return array<int, array{code: string, value: string}>
	 */
	private function canonicalCodes(mixed $rows): array {
		if (!is_array($rows)) {
			return [];
		}

		$codes = [];

		foreach ($rows as $row) {
			if (!is_array($row)) {
				continue;
			}

			$code = trim((string)($row['code'] ?? ''));
			$value = trim((string)($row['value'] ?? ''));

			if ($code === '' && $value === '') {
				continue;
			}

			$codes[] = ['code' => $code, 'value' => $value];
		}

		usort($codes, function (array $a, array $b): int {
			return [$a['code'], $a['value']] <=> [$b['code'], $b['value']];
		});

		return array_values($codes);
	}

	/**
	 * @param mixed $rows
	 *
	 * @return array<int, array{image: string, sort_order: int}>
	 */
	private function canonicalImages(mixed $rows): array {
		if (!is_array($rows)) {
			return [];
		}

		$images = [];

		foreach ($rows as $row) {
			if (!is_array($row)) {
				continue;
			}

			$image = trim((string)($row['image'] ?? ''));

			if ($image === '') {
				continue;
			}

			$images[] = [
				'image' => $image,
				'sort_order' => (int)($row['sort_order'] ?? 0)
			];
		}

		usort($images, function (array $a, array $b): int {
			return [$a['sort_order'], $a['image']] <=> [$b['sort_order'], $b['image']];
		});

		return array_values($images);
	}

	/**
	 * @param mixed $rows
	 *
	 * @return array<int, array<string, int|string>>
	 */
	private function canonicalDiscounts(mixed $rows): array {
		if (!is_array($rows)) {
			return [];
		}

		$discounts = [];

		foreach ($rows as $row) {
			if (!is_array($row)) {
				continue;
			}

			$discounts[] = [
				'customer_group_id' => (int)($row['customer_group_id'] ?? 0),
				'quantity' => (int)($row['quantity'] ?? 0),
				'priority' => (int)($row['priority'] ?? 0),
				'price' => $this->comparable($row['price'] ?? ''),
				'type' => trim((string)($row['type'] ?? '')),
				'special' => $this->valuesEqual($row['special'] ?? 0, 1) ? 1 : 0,
				'date_start' => $this->comparable($row['date_start'] ?? ''),
				'date_end' => $this->comparable($row['date_end'] ?? '')
			];
		}

		usort($discounts, function (array $a, array $b): int {
			return [$a['customer_group_id'], $a['quantity'], $a['priority'], $a['price'], $a['date_start'], $a['date_end']] <=> [$b['customer_group_id'], $b['quantity'], $b['priority'], $b['price'], $b['date_start'], $b['date_end']];
		});

		return array_values($discounts);
	}

	/**
	 * @param mixed $payload
	 *
	 * @return array<string, string>
	 */
	private function canonicalSeo(mixed $payload): array {
		if (!is_array($payload)) {
			return [];
		}

		$map = [];

		foreach ($payload as $storeId => $languages) {
			if (!is_numeric($storeId) || !is_array($languages)) {
				continue;
			}

			foreach ($languages as $languageId => $keyword) {
				if (!is_numeric($languageId) || is_array($keyword) || is_object($keyword)) {
					continue;
				}

				$map[(int)$storeId . ':' . (int)$languageId] = trim((string)$keyword);
			}
		}

		ksort($map);

		return $map;
	}

	/**
	 * @param mixed $payload
	 *
	 * @return array<int, int>
	 */
	private function canonicalLayouts(mixed $payload): array {
		if (!is_array($payload)) {
			return [];
		}

		$map = [];

		foreach ($payload as $storeId => $layoutId) {
			if (!is_numeric($storeId) || is_array($layoutId) || is_object($layoutId)) {
				continue;
			}

			$layout = (int)$layoutId;

			if ($layout > 0) {
				$map[(int)$storeId] = $layout;
			}
		}

		ksort($map);

		return $map;
	}

	/**
	 * @param mixed $payload
	 *
	 * @return array<int, int>
	 */
	private function canonicalRewards(mixed $payload): array {
		if (!is_array($payload)) {
			return [];
		}

		$map = [];

		foreach ($payload as $groupId => $row) {
			if (!is_numeric($groupId)) {
				continue;
			}

			$points = is_array($row) ? (int)($row['points'] ?? 0) : (int)$row;

			if ($points > 0) {
				$map[(int)$groupId] = $points;
			}
		}

		ksort($map);

		return $map;
	}

	/**
	 * @param array<string, array{old: mixed, new: mixed}> $changes
	 */
	private function put(array &$changes, string $field, mixed $oldValue, mixed $newValue): void {
		if (isset($changes[$field]) || count($changes) >= 200) {
			return;
		}

		if (!preg_match('/^[A-Za-z0-9_.:-]{1,80}$/', $field)) {
			return;
		}

		$changes[$field] = [
			'old' => $this->present($oldValue),
			'new' => $this->present($newValue)
		];
	}

	private function valuesEqual(mixed $left, mixed $right): bool {
		$leftComparable = $this->comparable($this->unwrap($left));
		$rightComparable = $this->comparable($this->unwrap($right));

		if ($leftComparable === $rightComparable) {
			return true;
		}

		if ($this->isPlainNumber($leftComparable) && $this->isPlainNumber($rightComparable)) {
			return abs((float)$leftComparable - (float)$rightComparable) < 0.0000001;
		}

		return false;
	}

	private function unwrap(mixed $value): mixed {
		if (is_array($value)) {
			return $value === [] ? '' : $value;
		}

		if (is_object($value) || is_resource($value)) {
			return '';
		}

		if (!is_string($value)) {
			return $value;
		}

		$trim = trim($value);

		if ($trim === '' || $trim === '[]' || $trim === '{}' || $trim === 'null') {
			return '';
		}

		if ($trim[0] === '{' || $trim[0] === '[') {
			$decoded = json_decode($trim, true);

			if (json_last_error() === JSON_ERROR_NONE) {
				return $decoded === [] || $decoded === null ? '' : $decoded;
			}
		}

		return $value;
	}

	private function comparable(mixed $value): string {
		if ($value === null || $value === '') {
			return '';
		}

		if (is_bool($value)) {
			return $value ? '1' : '0';
		}

		if (is_int($value)) {
			return (string)$value;
		}

		if (is_float($value)) {
			if (!is_finite($value)) {
				return '';
			}

			return $this->trimDecimal(number_format($value, 8, '.', ''));
		}

		if (is_array($value)) {
			$encoded = json_encode($this->sortRecursive($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

			return $encoded === false ? '' : $encoded;
		}

		$string = str_replace(["\r\n", "\r"], "\n", (string)$value);
		$trim = trim($string);

		if ($trim === '0000-00-00' || $trim === '0000-00-00 00:00:00') {
			return '';
		}

		if (preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T]00:00:00)?$/', $trim)) {
			return substr($trim, 0, 10);
		}

		if ($this->isPlainNumber($trim)) {
			return $this->trimDecimal($trim);
		}

		return $string;
	}

	private function present(mixed $value): mixed {
		$value = $this->unwrap($value);

		if (is_string($value)) {
			return $this->clip($value, self::VALUE_LIMIT, true);
		}

		if (is_float($value)) {
			if (!is_finite($value)) {
				return null;
			}

			return $this->trimDecimal(number_format($value, 8, '.', ''));
		}

		if (is_array($value)) {
			$encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

			if ($encoded !== false && strlen($encoded) > self::VALUE_LIMIT) {
				return $this->clip($encoded, self::VALUE_LIMIT, true);
			}
		}

		return $value;
	}

	private function clip(string $value, int $limit, bool $mark = false): string {
		$length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);

		if ($length <= $limit) {
			return $value;
		}

		$cut = function_exists('mb_substr') ? mb_substr($value, 0, $limit, 'UTF-8') : substr($value, 0, $limit);

		if (!$mark) {
			return $cut;
		}

		return $cut . '…[truncated ' . $length . ' chars ' . substr(sha1($value), 0, 8) . ']';
	}

	private function plain(string $value): string {
		$clean = preg_replace('/[\x00-\x1F\x7F]/', '', $value);

		return $clean === null ? '' : $clean;
	}

	private function isPlainNumber(string $value): bool {
		return (bool)preg_match('/^-?(?:0|[1-9]\d*)(?:\.\d+)?$/', $value);
	}

	private function trimDecimal(string $value): string {
		if (strpos($value, '.') === false) {
			return $value;
		}

		$trimmed = rtrim(rtrim($value, '0'), '.');

		return ($trimmed === '' || $trimmed === '-') ? '0' : $trimmed;
	}

	/**
	 * @param array<mixed> $value
	 *
	 * @return array<mixed>
	 */
	private function sortRecursive(array $value): array {
		if ($this->isList($value)) {
			$sorted = [];

			foreach ($value as $item) {
				$sorted[] = is_array($item) ? $this->sortRecursive($item) : $item;
			}

			return $sorted;
		}

		ksort($value);

		foreach ($value as $key => $item) {
			if (is_array($item)) {
				$value[$key] = $this->sortRecursive($item);
			}
		}

		return $value;
	}

	/**
	 * @param array<mixed> $value
	 */
	private function isList(array $value): bool {
		if ($value === []) {
			return true;
		}

		return array_keys($value) === range(0, count($value) - 1);
	}

	private function ident(string $name): string {
		if (!preg_match('/^[a-z_]+$/', $name)) {
			throw new \InvalidArgumentException('Unsafe identifier');
		}

		return $name;
	}

	private function prefix(): string {
		$prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';

		if (!preg_match('/^[A-Za-z0-9_]*$/', $prefix)) {
			throw new \RuntimeException('Unsupported table prefix');
		}

		return $prefix;
	}

}
