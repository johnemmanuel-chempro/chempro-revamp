<?php
namespace Opencart\Admin\Model\Marketing;
/**
 * @package Opencart\Admin\Model\Marketing
 */
class CampaignManager extends \Opencart\System\Engine\Model {
	/**
	 * @param array<string, mixed> $data
	 */
	public function addCampaign(array $data): int {
		$this->ensureMenuNameColumn();

		$this->db->query("INSERT INTO `" . DB_PREFIX . "campaign` SET `title` = '" . $this->db->escape((string)($data['title'] ?? '')) . "', `menu_name` = '" . $this->db->escape($this->menuNameValue($data)) . "', `description` = '" . $this->db->escape((string)($data['description'] ?? '')) . "', `date_start` = " . $this->sqlDate($data['date_start'] ?? '') . ", `date_end` = " . $this->sqlDate($data['date_end'] ?? '') . ", `status` = '" . (int)!empty($data['status']) . "', `landing_banner_web` = '" . $this->db->escape((string)($data['landing_banner_web'] ?? '')) . "', `landing_banner_mobile` = '" . $this->db->escape((string)($data['landing_banner_mobile'] ?? '')) . "', `date_added` = NOW(), `date_modified` = NOW()");

		$campaign_id = (int)$this->db->getLastId();

		$this->replaceCategories($campaign_id, $data['campaign_category_row'] ?? []);
		$this->replaceManufacturers($campaign_id, $data['campaign_manufacturer_row'] ?? []);

		return $campaign_id;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public function editCampaign(int $campaign_id, array $data): void {
		$this->ensureMenuNameColumn();

		$this->db->query("UPDATE `" . DB_PREFIX . "campaign` SET `title` = '" . $this->db->escape((string)($data['title'] ?? '')) . "', `menu_name` = '" . $this->db->escape($this->menuNameValue($data)) . "', `description` = '" . $this->db->escape((string)($data['description'] ?? '')) . "', `date_start` = " . $this->sqlDate($data['date_start'] ?? '') . ", `date_end` = " . $this->sqlDate($data['date_end'] ?? '') . ", `status` = '" . (int)!empty($data['status']) . "', `landing_banner_web` = '" . $this->db->escape((string)($data['landing_banner_web'] ?? '')) . "', `landing_banner_mobile` = '" . $this->db->escape((string)($data['landing_banner_mobile'] ?? '')) . "', `date_modified` = NOW() WHERE `campaign_id` = '" . $campaign_id . "'");

		$this->replaceCategories($campaign_id, $data['campaign_category_row'] ?? []);
		$this->replaceManufacturers($campaign_id, $data['campaign_manufacturer_row'] ?? []);
	}

	public function deleteCampaign(int $campaign_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "campaign_category` WHERE `campaign_id` = '" . $campaign_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "campaign_manufacturer` WHERE `campaign_id` = '" . $campaign_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "campaign` WHERE `campaign_id` = '" . $campaign_id . "'");
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getCampaign(int $campaign_id): array {
		$this->ensureMenuNameColumn();

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "campaign` WHERE `campaign_id` = '" . $campaign_id . "'");

		return $query->row ? $query->row : [];
	}

	/**
	 * @param array<string, mixed> $data
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getCampaigns(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "campaign`";

		$sort_data = [
			'title',
			'date_start',
			'date_end',
			'status',
			'date_added'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data, true)) {
			$sql .= " ORDER BY `" . $data['sort'] . "`";
		} else {
			$sql .= " ORDER BY `date_added`";
		}

		if (isset($data['order']) && ($data['order'] == 'DESC')) {
			$sql .= " DESC";
		} else {
			$sql .= " ASC";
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

		$query = $this->db->query($sql);

		return $query->rows;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public function getTotalCampaigns(array $data = []): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "campaign`");

		return (int)$query->row['total'];
	}

	public function getFirstCampaignId(): int {
		$query = $this->db->query("SELECT `campaign_id` FROM `" . DB_PREFIX . "campaign` ORDER BY `campaign_id` ASC LIMIT 1");

		return $query->row ? (int)$query->row['campaign_id'] : 0;
	}

	/**
	 * @return array<int, array<string, int>>
	 */
	public function getCategoryRows(int $campaign_id): array {
		$query = $this->db->query("SELECT `category_id`, `sort_order` FROM `" . DB_PREFIX . "campaign_category` WHERE `campaign_id` = '" . $campaign_id . "' ORDER BY `sort_order` ASC, `category_id` ASC");

		$rows = [];

		foreach ($query->rows as $row) {
			$rows[] = [
				'category_id' => (int)$row['category_id'],
				'sort_order'  => (int)$row['sort_order']
			];
		}

		return $rows;
	}

	/**
	 * @param array<int, array<string, int>> $rows
	 */
	public function replaceCategories(int $campaign_id, array $rows): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "campaign_category` WHERE `campaign_id` = '" . $campaign_id . "'");

		foreach ($rows as $row) {
			$category_id = (int)($row['category_id'] ?? 0);

			if ($category_id > 0) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "campaign_category` SET `campaign_id` = '" . $campaign_id . "', `category_id` = '" . $category_id . "', `sort_order` = '" . (int)($row['sort_order'] ?? 0) . "'");
			}
		}
	}

	/**
	 * @return array<int, array<string, int>>
	 */
	public function getManufacturerRows(int $campaign_id): array {
		$query = $this->db->query("SELECT `manufacturer_id`, `sort_order` FROM `" . DB_PREFIX . "campaign_manufacturer` WHERE `campaign_id` = '" . $campaign_id . "' ORDER BY `sort_order` ASC, `manufacturer_id` ASC");

		$rows = [];

		foreach ($query->rows as $row) {
			$rows[] = [
				'manufacturer_id' => (int)$row['manufacturer_id'],
				'sort_order'      => (int)$row['sort_order']
			];
		}

		return $rows;
	}

	/**
	 * @param array<int, array<string, int>> $rows
	 */
	public function replaceManufacturers(int $campaign_id, array $rows): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "campaign_manufacturer` WHERE `campaign_id` = '" . $campaign_id . "'");

		foreach ($rows as $row) {
			$manufacturer_id = (int)($row['manufacturer_id'] ?? 0);

			if ($manufacturer_id > 0) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "campaign_manufacturer` SET `campaign_id` = '" . $campaign_id . "', `manufacturer_id` = '" . $manufacturer_id . "', `sort_order` = '" . (int)($row['sort_order'] ?? 0) . "'");
			}
		}
	}

	private function menuNameValue(array $data): string {
		$name = trim(strip_tags((string)($data['menu_name'] ?? '')));

		if (strlen($name) > 128) {
			$name = substr($name, 0, 128);
		}

		return $name;
	}

	private function ensureMenuNameColumn(): void {
		$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "campaign` LIKE 'menu_name'");

		if ($column->num_rows) {
			return;
		}

		try {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "campaign` ADD `menu_name` varchar(128) NOT NULL DEFAULT '' AFTER `title`");
		} catch (\Throwable $e) {
			$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "campaign` LIKE 'menu_name'");

			if (!$column->num_rows) {
				throw $e;
			}
		}
	}

	private function sqlDate(string $date): string {
		$date = trim($date);

		if ($date === '' || $date === '0000-00-00') {
			return 'NULL';
		}

		return "'" . $this->db->escape($date) . "'";
	}
}
