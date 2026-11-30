<?php
namespace Opencart\Catalog\Model\Information;
/**
 * Single storefront campaign (admin Campaign Manager).
 *
 * @package Opencart\Catalog\Model\Information
 */
class Campaign extends \Opencart\System\Engine\Model {
	private function sqlActiveWhere(): string {
		return "`status` = '1' AND (`date_start` IS NULL OR `date_start` = '0000-00-00' OR `date_start` <= CURDATE()) AND (`date_end` IS NULL OR `date_end` = '0000-00-00' OR `date_end` >= CURDATE())";
	}

	/**
	 * The one active campaign (lowest campaign_id that matches the active rule).
	 *
	 * @return array<string, mixed>
	 */
	public function getTheActiveCampaign(): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "campaign` WHERE " . $this->sqlActiveWhere() . " ORDER BY `campaign_id` ASC LIMIT 1");

		return $query->row ? $query->row : [];
	}

	/**
	 * Menu label for the single campaign, including when it is outside its dates.
	 * Missing column or a query failure keeps the storefront menu on its default label.
	 */
	public function getMenuName(): string {
		try {
			$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "campaign` LIKE 'menu_name'");

			if (!$column->num_rows) {
				return '';
			}

			$query = $this->db->query("SELECT `menu_name` FROM `" . DB_PREFIX . "campaign` ORDER BY `campaign_id` ASC LIMIT 1");
		} catch (\Throwable $e) {
			return '';
		}

		return $query->row ? trim((string)$query->row['menu_name']) : '';
	}

	/**
	 * @return array<int, array<string, int>>
	 */
	public function getCampaignCategories(int $campaign_id): array {
		$query = $this->db->query("SELECT `category_id`, `sort_order` FROM `" . DB_PREFIX . "campaign_category` WHERE `campaign_id` = '" . (int)$campaign_id . "' ORDER BY `sort_order` ASC, `category_id` ASC");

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
	 * @return array<int, array<string, int>>
	 */
	public function getCampaignManufacturers(int $campaign_id): array {
		$query = $this->db->query("SELECT `manufacturer_id`, `sort_order` FROM `" . DB_PREFIX . "campaign_manufacturer` WHERE `campaign_id` = '" . (int)$campaign_id . "' ORDER BY `sort_order` ASC, `manufacturer_id` ASC");

		$rows = [];

		foreach ($query->rows as $row) {
			$rows[] = [
				'manufacturer_id' => (int)$row['manufacturer_id'],
				'sort_order'      => (int)$row['sort_order']
			];
		}

		return $rows;
	}
}
