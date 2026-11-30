<?php
namespace Opencart\Admin\Model\Catalog;
/**
 * Class HomepagePopup
 *
 * Can be loaded using $this->load->model('catalog/homepage_popup');
 *
 * @package Opencart\Admin\Model\Catalog
 */
class HomepagePopup extends \Opencart\System\Engine\Model {
	/**
	 * Add HomepagePopup
	 *
	 * Create a new homepage popup record in the database.
	 *
	 * @param array<string, mixed> $data array of data
	 *
	 * @return int returns the primary key of the new homepage popup record
	 *
	 * @example
	 *
	 * $homepage_popup_data = [
	 *     'homepage_popup_description' => [],
	 *     'sort_order'              => 0,
	 *     'status'                  => 0
	 * ];
	 *
	 * $this->load->model('catalog/homepage_popup');
	 *
	 * $homepage_popup_id = $this->model_catalog_homepage_popup->addHomepagePopup($homepage_popup_data);
	 */
	public function addHomepagePopup(array $data): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "homepage_popup` SET `title` = '" . $this->db->escape($data['title']) . "', `link` = '" . $this->db->escape($data['link']) . "', `image_web` = '" . $this->db->escape($data['image_web']) . "', `image_mobile` = '" . $this->db->escape($data['image_mobile']) . "', `start_date` = '" . $this->db->escape($data['start_date']) . "', `end_date` = '" . $this->db->escape($data['end_date']) . "', `sort_order` = '" . (int)$data['sort_order'] . "', `status` = '" . (bool)($data['status'] ?? 0) . "'");

		$homepage_popup_id = $this->db->getLastId();


		$this->cache->delete('homepage_popup');

		return $homepage_popup_id;
	}

	/**
	 * Edit HomepagePopup
	 *
	 * Edit homepage popup record in the database.
	 *
	 * @param int                  $homepage_popup_id primary key of the homepage popup record
	 * @param array<string, mixed> $data           array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $homepage_popup_data = [
	 *     'title' => 'Homepage Popup Title',
	 *     'link' => 'Homepage Popup Link',
	 *     'image_web' => 'Homepage Popup Image Web',
	 *     'image_mobile' => 'Homepage Popup Image Mobile',
	 *     'start_date' => '2026-01-01 00:00:00',
	 *     'end_date' => '2026-01-01 00:00:00',
	 *     'sort_order'              => 0,
	 *     'status'                  => 1
	 * ];
	 *
	 * $this->load->model('catalog/homepage_popup');
	 *
	 * $this->model_catalog_homepage_popup->editHomepagePopup($homepage_popup_id, $homepage_popup_data);
	 */
	public function editHomepagePopup(int $homepage_popup_id, array $data): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "homepage_popup` SET `title` = '" . $this->db->escape($data['title']) . "', `link` = '" . $this->db->escape($data['link']) . "', `image_web` = '" . $this->db->escape($data['image_web']) . "', `image_mobile` = '" . $this->db->escape($data['image_mobile']) . "', `start_date` = '" . $this->db->escape($data['start_date']) . "', `end_date` = '" . $this->db->escape($data['end_date']) . "', `sort_order` = '" . (int)$data['sort_order'] . "', `status` = '" . (bool)($data['status'] ?? 0) . "' WHERE `homepage_popup_id` = '" . (int)$homepage_popup_id . "'");
	}

	/**
	 * Delete HomepagePopup
	 *
	 * Delete homepage popup record in the database.
	 *
	 * @param int $homepage_popup_id primary key of the homepage popup record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/homepage_popup');
	 *
	 * $this->model_catalog_homepage_popup->deleteHomepagePopup($homepage_popup_id);
	 */
	public function deleteHomepagePopup(int $homepage_popup_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "homepage_popup` WHERE `homepage_popup_id` = '" . (int)$homepage_popup_id . "'");

		$this->cache->delete('homepage_popup');
	}

	/**
	 * Get HomepagePopup
	 *
	 * Get the record of the homepage popup record in the database.
	 *
	 * @param int $homepage_popup_id primary key of the homepage popup record
	 *
	 * @return array<string, mixed> homepage popup record that has homepage popup ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/homepage_popup');
	 *
	 * $homepage_popup_info = $this->model_catalog_homepage_popup->getHomepagePopup($homepage_popup_id);
	 */
	public function getHomepagePopup(int $homepage_popup_id): array {
		$sql = "SELECT DISTINCT * FROM `" . DB_PREFIX . "homepage_popup` WHERE `homepage_popup_id` = '" . (int)$homepage_popup_id . "'";

		$query = $this->db->query($sql);

		return $query->row;
	}

	/**
	 * Get HomepagePopup(s)
	 *
	 * Get the record of the homepage popup records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> homepage popup records
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'sort'  => 'homepage_popup_id.title',
	 *     'order' => 'DESC',
	 *     'start' => 0,
	 *     'limit' => 10
	 * ];
	 *
	 * $this->load->model('catalog/homepage_popup');
	 *
	 * $results = $this->model_catalog_homepage_popup->getHomepagePopups($filter_data);
	 */
	public function getHomepagePopups(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "homepage_popup`";

		$sort_data = [
			'title',
			'sort_order'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY " . $data['sort'];
		} else {
			$sql .= " ORDER BY `title`";
		}

		if (isset($data['order']) && ($data['order'] == 'DESC')) {
			$sql .= " DESC";
		} else {
			$sql .= " ASC";
		}

		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		$query = $this->db->query($sql);

		$homepage_popup_data = $query->rows;

			
		return (array)$query->rows;
	}

	/**
	 * Get Total HomepagePopup(s)
	 *
	 * Get the total number of homepage popup records in the database.
	 *
	 * @return int total number of homepage popup records
	 *
	 * @example
	 *
	 * $this->load->model('catalog/homepage_popup');
	 *
	 * $homepage_popup_total = $this->model_catalog_homepage_popup->getTotalHomepagePopups();
	 */
	public function getTotalHomepagePopups(): int {
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "homepage_popup`";
		
		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}
	
}
