<?php
namespace Opencart\Admin\Controller\Extension\ProductAudit\Module;

class ProductAudit extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('extension/product_audit/module/product_audit');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . ($this->session->data['user_token'] ?? ''))
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . ($this->session->data['user_token'] ?? '') . '&type=module')
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/product_audit/module/product_audit', 'user_token=' . ($this->session->data['user_token'] ?? ''))
		];

		$days = (int)$this->config->get('product_audit_retention_days');
		$audit = new \Opencart\System\Library\Extension\ProductAudit\ProductAudit($this->db);
		$data['retention_days'] = $audit->retentionDays($days);
		$data['listeners'] = 0;
		$data['latest'] = '';
		$data['ready'] = false;
		$data['error'] = '';

		$data['user_token'] = (string)($this->session->data['user_token'] ?? '');
		$data['success'] = (string)($this->session->data['success'] ?? '');
		$data['warning'] = (string)($this->session->data['error'] ?? '');
		unset($this->session->data['success'], $this->session->data['error']);

		$filter = $this->filterFrom($this->request->get);
		$data['entries'] = [];
		$data['users'] = [];
		$data['filter_product'] = $filter['product_id'] > 0 ? (string)$filter['product_id'] : '';
		$data['date_start'] = $filter['date_start'];
		$data['date_end'] = $filter['date_end'];
		$data['filter_user'] = $filter['user_id'] === null ? '' : (string)$filter['user_id'];
		$data['filtered'] = $this->hasFilter($filter);
		$data['pagination'] = '';
		$data['results'] = '';
		$data['download'] = $this->url->link('extension/product_audit/module/product_audit.download', $this->filterQuery($filter));
		$data['clear'] = $this->url->link('extension/product_audit/module/product_audit.clear', 'user_token=' . $data['user_token']);
		$data['reset'] = $this->url->link('extension/product_audit/module/product_audit', 'user_token=' . $data['user_token']);
		$data['clear_confirm'] = $data['filtered']
			? 'Delete the audit records that match this filter? This cannot be undone.'
			: 'Delete every audit record? This cannot be undone.';
		$data['clear_confirm_js'] = json_encode($data['clear_confirm'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
		$data['can_clear'] = $this->isPrimaryAdmin();

		try {
			$audit->installSchema();
			$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "event` WHERE `code` = 'product_audit' AND `status` = '1'");
			$data['listeners'] = (int)($query->row['total'] ?? 0);
			$data['latest'] = $audit->latestAt();
			$data['ready'] = true;
			$data['users'] = $this->userOptions($audit);
			$log = $this->logPage($audit, $filter);
			$data['entries'] = $log['entries'];
			$data['pagination'] = $log['pagination'];
			$data['results'] = $log['results'];
		} catch (\Throwable $e) {
			$data['error'] = 'The audit log could not be read.';
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/product_audit/module/product_audit', $data));
	}

	public function download(): void {
		$this->load->language('extension/product_audit/module/product_audit');

		if (!$this->allowed('access')) {
			$this->session->data['error'] = 'You do not have permission to download the audit report.';
			$this->response->redirect($this->url->link('extension/product_audit/module/product_audit', 'user_token=' . (string)($this->session->data['user_token'] ?? '')));

			return;
		}

		$filter = $this->filterFrom($this->request->get);

		try {
			@set_time_limit(0);
			$audit = new \Opencart\System\Library\Extension\ProductAudit\ProductAudit($this->db);
			$handle = fopen('php://temp', 'w+');

			if ($handle === false) {
				throw new \RuntimeException('The report could not be created.');
			}

			fwrite($handle, "\xEF\xBB\xBF");
			fputcsv($handle, ['When', 'User', 'User ID', 'IP', 'Product ID', 'Product', 'Field', 'Old', 'New']);

			$start = 0;
			$batch = 500;

			do {
				$rows = $audit->entries($start, $batch, $filter);
				$names = $this->productNames($rows);

				foreach ($rows as $row) {
					$id = (int)($row['product_id'] ?? 0);
					$userId = (int)($row['user_id'] ?? 0);
					$userName = trim((string)($row['user_name'] ?? ''));

					if ($userName === '') {
						$userName = $userId > 0 ? 'User ' . $userId : 'Unknown user';
					}

					$product = $names[$id] ?? '';
					$changes = $this->formatChanges($row['changes'] ?? '');

					if (!$changes) {
						$changes = [['field' => '', 'old' => '', 'new' => '']];
					}

					foreach ($changes as $change) {
						fputcsv($handle, [
							$this->csvCell((string)($row['created_at'] ?? '')),
							$this->csvCell($userName),
							$userId,
							$this->csvCell((string)($row['ip'] ?? '')),
							$id,
							$this->csvCell($product),
							$this->csvCell($change['field']),
							$this->csvCell($change['old']),
							$this->csvCell($change['new'])
						]);
					}
				}

				$count = count($rows);
				$start += $count;
			} while ($count === $batch);

			rewind($handle);
			$output = stream_get_contents($handle);
			fclose($handle);
		} catch (\Throwable $e) {
			$this->session->data['error'] = 'The report could not be downloaded.';
			$this->response->redirect($this->url->link('extension/product_audit/module/product_audit', $this->filterQuery($filter)));

			return;
		}

		$this->response->addHeader('Content-Type: text/csv; charset=utf-8');
		$this->response->addHeader('Content-Disposition: attachment; filename="product-audit-' . date('Y-m-d') . '.csv"');
		$this->response->setOutput($output === false ? '' : $output);
	}

	public function clear(): void {
		$this->load->language('extension/product_audit/module/product_audit');
		$filter = $this->filterFrom($this->request->post);

		if (!$this->isPrimaryAdmin()) {
			$this->session->data['error'] = 'You do not have permission to clear audit records.';
			$this->response->redirect($this->url->link('extension/product_audit/module/product_audit', $this->filterQuery($filter)));

			return;
		}

		if (($this->request->server['REQUEST_METHOD'] ?? '') !== 'POST') {
			$this->response->redirect($this->url->link('extension/product_audit/module/product_audit', $this->filterQuery($this->filterFrom($this->request->get))));

			return;
		}

		try {
			$audit = new \Opencart\System\Library\Extension\ProductAudit\ProductAudit($this->db);
			$deleted = $audit->clear($filter);
			$remaining = $audit->total($filter);
			$this->session->data['success'] = 'Cleared ' . $deleted . ' audit record' . ($deleted === 1 ? '' : 's') . '.';

			if ($remaining > 0) {
				$this->session->data['success'] .= ' ' . $remaining . ' matching records remain. Clear again to continue.';
			}
		} catch (\Throwable $e) {
			$this->session->data['error'] = 'The audit records could not be cleared.';
		}

		$this->response->redirect($this->url->link('extension/product_audit/module/product_audit', $this->filterQuery($filter)));
	}

	/**
	 * @return array{entries: array<int, array<string, mixed>>, pagination: string, results: string}
	 */
	private function logPage(\Opencart\System\Library\Extension\ProductAudit\ProductAudit $audit, array $filter): array {
		$limit = (int)$this->config->get('config_pagination_admin');

		if ($limit < 1) {
			$limit = 20;
		}

		$page = max(1, (int)($this->request->get['page'] ?? 1));
		$total = $audit->total($filter);
		$pages = max(1, (int)ceil($total / $limit));

		if ($page > $pages) {
			$page = $pages;
		}

		$rows = $audit->entries(($page - 1) * $limit, $limit, $filter);
		$names = $this->productNames($rows);
		$token = (string)($this->session->data['user_token'] ?? '');
		$entries = [];

		foreach ($rows as $row) {
			$id = (int)($row['product_id'] ?? 0);
			$userId = (int)($row['user_id'] ?? 0);
			$userName = trim((string)($row['user_name'] ?? ''));

			if ($userName === '') {
				$userName = $userId > 0 ? 'User ' . $userId : 'Unknown user';
			}

			$entries[] = [
				'created_at' => (string)($row['created_at'] ?? ''),
				'user' => $userName . ($userId > 0 ? ' (#' . $userId . ')' : ''),
				'ip' => (string)($row['ip'] ?? ''),
				'product_id' => $id,
				'product_name' => $names[$id] ?? '',
				'product_edit' => $this->url->link('catalog/product.form', 'user_token=' . $token . '&product_id=' . $id),
				'changes' => $this->formatChanges($row['changes'] ?? '')
			];
		}

		$url = $this->filterQuery($filter);

		$from = $total ? (($page - 1) * $limit) + 1 : 0;
		$to = min($total, $page * $limit);

		return [
			'entries' => $entries,
			'pagination' => $this->load->controller('common/pagination', [
				'total' => $total,
				'page' => $page,
				'limit' => $limit,
				'url' => $this->url->link('extension/product_audit/module/product_audit', $url . '&page={page}')
			]),
			'results' => $total ? 'Showing ' . $from . ' to ' . $to . ' of ' . $total : ''
		];
	}

	/**
	 * @param array<int, array<string, mixed>> $rows
	 *
	 * @return array<int, string>
	 */
	private function productNames(array $rows): array {
		$ids = [];

		foreach ($rows as $row) {
			$id = (int)($row['product_id'] ?? 0);

			if ($id > 0) {
				$ids[$id] = $id;
			}
		}

		if (!$ids) {
			return [];
		}

		$languageId = (int)$this->config->get('config_language_id');
		$sql = "SELECT `product_id`, `name` FROM `" . DB_PREFIX . "product_description` WHERE `product_id` IN (" . implode(',', $ids) . ")";

		if ($languageId > 0) {
			$sql .= " AND `language_id` = '" . $languageId . "'";
		}

		try {
			$query = $this->db->query($sql);
		} catch (\Throwable $e) {
			return [];
		}

		$names = [];

		foreach ($query->rows ?? [] as $row) {
			$names[(int)$row['product_id']] = (string)($row['name'] ?? '');
		}

		return $names;
	}

	/**
	 * @return array<int, array{field: string, old: string, new: string}>
	 */
	private function formatChanges(mixed $changes): array {
		if (is_string($changes)) {
			$decoded = json_decode($changes, true);
		} elseif (is_array($changes)) {
			$decoded = $changes;
		} else {
			$decoded = null;
		}

		if (!is_array($decoded)) {
			return [['field' => 'changes', 'old' => '', 'new' => 'The stored delta could not be read.']];
		}

		$formatted = [];

		foreach ($decoded as $field => $value) {
			if (!is_string($field) && !is_int($field)) {
				continue;
			}

			$old = is_array($value) && array_key_exists('old', $value) ? $value['old'] : '';
			$new = is_array($value) && array_key_exists('new', $value) ? $value['new'] : $value;
			$formatted[] = [
				'field' => (string)$field,
				'old' => $this->displayValue($old),
				'new' => $this->displayValue($new)
			];
		}

		return $formatted;
	}

	private function displayValue(mixed $value): string {
		if ($value === null || $value === '') {
			return '(empty)';
		}

		if (is_bool($value)) {
			return $value ? '1' : '0';
		}

		if (is_array($value)) {
			$encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

			return $encoded === false ? '(empty)' : $encoded;
		}

		return (string)$value;
	}

	/**
	 * @param array<string, mixed> $source
	 *
	 * @return array{product_id: int, date_start: string, date_end: string, user_id: ?int}
	 */
	private function filterFrom(array $source): array {
		$productId = max(0, (int)($source['product_id'] ?? 0));
		$dateStart = $this->validDate((string)($source['date_start'] ?? ''));
		$dateEnd = $this->validDate((string)($source['date_end'] ?? ''));

		if ($dateStart !== '' && $dateEnd !== '' && $dateStart > $dateEnd) {
			$swap = $dateStart;
			$dateStart = $dateEnd;
			$dateEnd = $swap;
		}

		$userId = null;

		if (isset($source['filter_user']) && $source['filter_user'] !== '') {
			$userId = max(0, (int)$source['filter_user']);
		}

		return [
			'product_id' => $productId,
			'date_start' => $dateStart,
			'date_end' => $dateEnd,
			'user_id' => $userId
		];
	}

	/**
	 * @param array{product_id: int, date_start: string, date_end: string, user_id: ?int} $filter
	 */
	private function filterQuery(array $filter): string {
		$parts = ['user_token=' . (string)($this->session->data['user_token'] ?? '')];

		if ($filter['product_id'] > 0) {
			$parts[] = 'product_id=' . $filter['product_id'];
		}

		if ($filter['date_start'] !== '') {
			$parts[] = 'date_start=' . $filter['date_start'];
		}

		if ($filter['date_end'] !== '') {
			$parts[] = 'date_end=' . $filter['date_end'];
		}

		if ($filter['user_id'] !== null) {
			$parts[] = 'filter_user=' . $filter['user_id'];
		}

		return implode('&', $parts);
	}

	/**
	 * @param array{product_id: int, date_start: string, date_end: string, user_id: ?int} $filter
	 */
	private function hasFilter(array $filter): bool {
		return $filter['product_id'] > 0 || $filter['date_start'] !== '' || $filter['date_end'] !== '' || $filter['user_id'] !== null;
	}

	private function validDate(string $value): string {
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
	 * @return array<int, array{user_id: int, name: string}>
	 */
	private function userOptions(\Opencart\System\Library\Extension\ProductAudit\ProductAudit $audit): array {
		$options = [];

		try {
			$query = $this->db->query("SELECT `user_id`, `username`, `firstname`, `lastname` FROM `" . DB_PREFIX . "user` ORDER BY `username` ASC");

			foreach ($query->rows ?? [] as $row) {
				$id = (int)($row['user_id'] ?? 0);

				if ($id < 1) {
					continue;
				}

				$name = trim((string)($row['firstname'] ?? '') . ' ' . (string)($row['lastname'] ?? ''));
				$label = trim((string)($row['username'] ?? ''));

				if ($label === '') {
					$label = 'User ' . $id;
				}

				if ($name !== '') {
					$label .= ' — ' . $name;
				}

				$options[$id] = $label;
			}
		} catch (\Throwable $e) {
		}

		try {
			foreach ($audit->actors() as $row) {
				$id = (int)($row['user_id'] ?? 0);

				if (isset($options[$id])) {
					continue;
				}

				$name = trim((string)($row['user_name'] ?? ''));
				$options[$id] = $id === 0 ? 'Unknown user' : (($name !== '' ? $name : 'User ' . $id) . ' (#' . $id . ')');
			}
		} catch (\Throwable $e) {
		}

		asort($options, SORT_NATURAL | SORT_FLAG_CASE);
		$list = [];

		foreach ($options as $id => $name) {
			$list[] = [
				'user_id' => (int)$id,
				'name' => $name
			];
		}

		return $list;
	}

	private function csvCell(string $value): string {
		$value = str_replace("\0", '', $value);

		if (preg_match('/^[=+\-@\t\r]/', $value)) {
			return "'" . $value;
		}

		return $value;
	}

	private function isPrimaryAdmin(): bool {
		try {
			return $this->registry->has('user') && (int)$this->user->getId() === 1;
		} catch (\Throwable $e) {
			return false;
		}
	}

	private function allowed(string $type): bool {
		try {
			return $this->registry->has('user') && $this->user->hasPermission($type, 'extension/product_audit/module/product_audit');
		} catch (\Throwable $e) {
			return false;
		}
	}

	public function install(): void {
		$audit = new \Opencart\System\Library\Extension\ProductAudit\ProductAudit($this->db);
		$audit->installSchema();

		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('product_audit');

		foreach ($this->events() as $event) {
			$this->model_setting_event->addEvent($event);
		}

		$this->load->model('setting/cron');
		$this->model_setting_cron->deleteCronByCode('product_audit_purge');
		$this->model_setting_cron->addCron('product_audit_purge', 'Delete product audit logs older than the retention window', 'day', 'extension/product_audit/cron/purge', true);
	}

	public function uninstall(): void {
		try {
			$this->load->model('setting/event');
			$this->model_setting_event->deleteEventByCode('product_audit');

			$this->load->model('setting/cron');
			$this->model_setting_cron->deleteCronByCode('product_audit_purge');
		} catch (\Throwable $e) {
		}
	}

	/**
	 * @return array<int, array<string, int|string>>
	 */
	private function events(): array {
		return [
			[
				'code' => 'product_audit',
				'description' => 'Snapshot product fields before an edit',
				'trigger' => 'admin/model/catalog/product.editProduct/before',
				'action' => 'extension/product_audit/event/product.before',
				'status' => 1,
				'sort_order' => 99
			],
			[
				'code' => 'product_audit',
				'description' => 'Snapshot product fields before an edit',
				'trigger' => 'admin/model/catalog/product/editProduct/before',
				'action' => 'extension/product_audit/event/product.before',
				'status' => 1,
				'sort_order' => 99
			],
			[
				'code' => 'product_audit',
				'description' => 'Write the product field delta after an edit',
				'trigger' => 'admin/model/catalog/product.editProduct/after',
				'action' => 'extension/product_audit/event/product.after',
				'status' => 1,
				'sort_order' => 0
			],
			[
				'code' => 'product_audit',
				'description' => 'Write the product field delta after an edit',
				'trigger' => 'admin/model/catalog/product/editProduct/after',
				'action' => 'extension/product_audit/event/product.after',
				'status' => 1,
				'sort_order' => 0
			]
		];
	}
}
