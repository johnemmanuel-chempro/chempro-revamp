<?php
namespace Opencart\Admin\Model\Extension\UniversalImport\GkdImport;

class Log extends \Opencart\System\Engine\Model {

	public function ensureTable(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "universal_import_log` (
			`universal_import_log_id` int(11) NOT NULL AUTO_INCREMENT,
			`user_id` int(11) NOT NULL DEFAULT 0,
			`username` varchar(64) NOT NULL DEFAULT '',
			`trigger_type` varchar(16) NOT NULL DEFAULT 'admin',
			`operation` varchar(16) NOT NULL DEFAULT 'import',
			`import_type` varchar(32) NOT NULL DEFAULT '',
			`export_format` varchar(16) NOT NULL DEFAULT '',
			`profile` varchar(128) NOT NULL DEFAULT '',
			`import_label` varchar(128) NOT NULL DEFAULT '',
			`import_file` varchar(255) NOT NULL DEFAULT '',
			`status` varchar(32) NOT NULL DEFAULT 'completed',
			`simulation` tinyint(1) NOT NULL DEFAULT 0,
			`total_rows` int(11) NOT NULL DEFAULT 0,
			`processed` int(11) NOT NULL DEFAULT 0,
			`inserted` int(11) NOT NULL DEFAULT 0,
			`updated` int(11) NOT NULL DEFAULT 0,
			`deleted` int(11) NOT NULL DEFAULT 0,
			`disabled` int(11) NOT NULL DEFAULT 0,
			`skipped` int(11) NOT NULL DEFAULT 0,
			`error_count` int(11) NOT NULL DEFAULT 0,
			`duration_seconds` int(11) NOT NULL DEFAULT 0,
			`ip` varchar(40) NOT NULL DEFAULT '',
			`date_added` datetime NOT NULL,
			PRIMARY KEY (`universal_import_log_id`),
			KEY `date_added` (`date_added`),
			KEY `user_id` (`user_id`),
			KEY `import_type` (`import_type`),
			KEY `operation` (`operation`),
			KEY `status` (`status`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->ensureColumn('operation', "varchar(16) NOT NULL DEFAULT 'import' AFTER `trigger_type`");
		$this->ensureColumn('export_format', "varchar(16) NOT NULL DEFAULT '' AFTER `import_type`");
	}

	private function ensureColumn(string $column, string $definition): void {
		if (!$this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "universal_import_log` LIKE '" . $this->db->escape($column) . "'")->row) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "universal_import_log` ADD `" . $column . "` " . $definition);
		}
	}

	public function addLog(array $data): int {
		$this->ensureTable();

		$this->db->query("INSERT INTO `" . DB_PREFIX . "universal_import_log` SET
			`user_id` = '" . (int)($data['user_id'] ?? 0) . "',
			`username` = '" . $this->db->escape((string)($data['username'] ?? '')) . "',
			`trigger_type` = '" . $this->db->escape((string)($data['trigger_type'] ?? 'admin')) . "',
			`operation` = '" . $this->db->escape((string)($data['operation'] ?? 'import')) . "',
			`import_type` = '" . $this->db->escape((string)($data['import_type'] ?? '')) . "',
			`export_format` = '" . $this->db->escape((string)($data['export_format'] ?? '')) . "',
			`profile` = '" . $this->db->escape((string)($data['profile'] ?? '')) . "',
			`import_label` = '" . $this->db->escape((string)($data['import_label'] ?? '')) . "',
			`import_file` = '" . $this->db->escape(mb_substr((string)($data['import_file'] ?? ''), 0, 255)) . "',
			`status` = '" . $this->db->escape((string)($data['status'] ?? 'completed')) . "',
			`simulation` = '" . (int)(!empty($data['simulation'])) . "',
			`total_rows` = '" . (int)($data['total_rows'] ?? 0) . "',
			`processed` = '" . (int)($data['processed'] ?? 0) . "',
			`inserted` = '" . (int)($data['inserted'] ?? 0) . "',
			`updated` = '" . (int)($data['updated'] ?? 0) . "',
			`deleted` = '" . (int)($data['deleted'] ?? 0) . "',
			`disabled` = '" . (int)($data['disabled'] ?? 0) . "',
			`skipped` = '" . (int)($data['skipped'] ?? 0) . "',
			`error_count` = '" . (int)($data['error_count'] ?? 0) . "',
			`duration_seconds` = '" . (int)($data['duration_seconds'] ?? 0) . "',
			`ip` = '" . $this->db->escape((string)($data['ip'] ?? '')) . "',
			`date_added` = NOW()");

		return (int)$this->db->getLastId();
	}

	public function getLogs(array $filter = [], int $start = 0, int $limit = 20): array {
		$this->ensureTable();

		$sql = "SELECT * FROM `" . DB_PREFIX . "universal_import_log` WHERE 1";
		$sql .= $this->buildFilterSql($filter);
		$sql .= " ORDER BY `date_added` DESC";

		if ($limit > 0) {
			$sql .= " LIMIT " . (int)$start . "," . (int)$limit;
		}

		return $this->db->query($sql)->rows;
	}

	public function getTotalLogs(array $filter = []): int {
		$this->ensureTable();

		$sql = "SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "universal_import_log` WHERE 1";
		$sql .= $this->buildFilterSql($filter);

		return (int)$this->db->query($sql)->row['total'];
	}

	private function buildFilterSql(array $filter): string {
		$sql = '';

		if (!empty($filter['filter_operation'])) {
			$sql .= " AND `operation` = '" . $this->db->escape($filter['filter_operation']) . "'";
		}

		if (!empty($filter['filter_import_type'])) {
			$sql .= " AND `import_type` = '" . $this->db->escape($filter['filter_import_type']) . "'";
		}

		if (!empty($filter['filter_status'])) {
			$sql .= " AND `status` = '" . $this->db->escape($filter['filter_status']) . "'";
		}

		if (!empty($filter['filter_username'])) {
			$sql .= " AND `username` LIKE '%" . $this->db->escape($filter['filter_username']) . "%'";
		}

		if (!empty($filter['filter_date_start'])) {
			$sql .= " AND DATE(`date_added`) >= DATE('" . $this->db->escape($filter['filter_date_start']) . "')";
		}

		if (!empty($filter['filter_date_end'])) {
			$sql .= " AND DATE(`date_added`) <= DATE('" . $this->db->escape($filter['filter_date_end']) . "')";
		}

		return $sql;
	}
}
