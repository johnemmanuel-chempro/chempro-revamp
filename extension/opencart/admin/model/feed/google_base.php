<?php
namespace Opencart\Admin\Model\Extension\Opencart\Feed;


/**
 * Class Ip
 *
 * Can be called from $this->load->model('extension/opencart/fraud/ip');
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Feed
 */
class GoogleBase extends \Opencart\System\Engine\Model {

	public function install(): void {
		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "google_base_category` (
				`google_base_category_id` INT(11) NOT NULL AUTO_INCREMENT,
				`name` VARCHAR(255) NOT NULL,
				PRIMARY KEY (`google_base_category_id`)
			) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
		");

		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "google_base_category_to_category` (
				`google_base_category_id` INT(11) NOT NULL,
				`category_id` INT(11) NOT NULL,
				PRIMARY KEY (`google_base_category_id`, `category_id`)
			) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
		");
	}

	public function uninstall(): void {
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "google_base_category`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "google_base_category_to_category`");
	}

	public function import(string $content): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "google_base_category`");

		$lines = explode("\n", $content);

		foreach ($lines as $line) {
			$line = trim($line);

			if ($line === '' || str_starts_with($line, '#')) {
				continue;
			}

			$part = explode(' - ', $line, 2);

			if (isset($part[1])) {
				$this->db->query("
					INSERT INTO `" . DB_PREFIX . "google_base_category`
					SET google_base_category_id = '" . (int)$part[0] . "',
						name = '" . $this->db->escape($part[1]) . "'
				");
			}
		}
	}

	public function getGoogleBaseCategories(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "google_base_category` WHERE name LIKE '%" .
			$this->db->escape($data['filter_name'] ?? '') . "%' ORDER BY name ASC";

		$start = (int)($data['start'] ?? 0);
		$limit = (int)($data['limit'] ?? 20);

		if ($start < 0) {
			$start = 0;
		}

		if ($limit < 1) {
			$limit = 20;
		}

		$sql .= " LIMIT " . $start . "," . $limit;

		$query = $this->db->query($sql);

		return $query->rows;
	}

	public function addCategory(array $data): void {
		$this->db->query("
			DELETE FROM `" . DB_PREFIX . "google_base_category_to_category`
			WHERE category_id = '" . (int)$data['category_id'] . "'
		");

		$this->db->query("
			INSERT INTO `" . DB_PREFIX . "google_base_category_to_category`
			SET google_base_category_id = '" . (int)$data['google_base_category_id'] . "',
				category_id = '" . (int)$data['category_id'] . "'
		");
	}

	public function deleteCategory(int $category_id): void {
		$this->db->query("
			DELETE FROM `" . DB_PREFIX . "google_base_category_to_category`
			WHERE category_id = '" . (int)$category_id . "'
		");
	}

	public function getCategories(int $start = 0, int $limit = 10): array {
		$sql = "
			SELECT
				gbc2c.google_base_category_id,
				gbc.name AS google_base_category,
				gbc2c.category_id,
				cd.name AS category
			FROM `" . DB_PREFIX . "google_base_category_to_category` gbc2c
			LEFT JOIN `" . DB_PREFIX . "google_base_category` gbc
				ON gbc.google_base_category_id = gbc2c.google_base_category_id
			LEFT JOIN `" . DB_PREFIX . "category_description` cd
				ON cd.category_id = gbc2c.category_id
				AND cd.language_id = '" . (int)$this->config->get('config_language_id') . "'
			ORDER BY google_base_category ASC
		";

		if ($start < 0) {
			$start = 0;
		}

		if ($limit < 1) {
			$limit = 10;
		}

		$sql .= " LIMIT " . (int)$start . "," . (int)$limit;

		$query = $this->db->query($sql);

		return $query->rows;
	}

	public function getTotalCategories(): int {
		$query = $this->db->query("
			SELECT COUNT(*) AS total
			FROM `" . DB_PREFIX . "google_base_category_to_category`
		");

		return (int)$query->row['total'];
	}

	public function getTotalGoogleBaseCategories(): int {
		$query = $this->db->query("
			SELECT COUNT(*) AS total
			FROM `" . DB_PREFIX . "google_base_category`
		");

		return (int)$query->row['total'];
	}
}
