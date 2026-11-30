<?php
namespace Opencart\Catalog\Model\Catalog;
/**
 * Class HomepagePopup
 *
 * Can be called using $this->load->model('catalog/homepage_popup');
 *
 * @package Opencart\Catalog\Model\Catalog
 */
class HomepagePopup extends \Opencart\System\Engine\Model {
	/**
	 * Get Active HomepagePopup
	 *
	 * Get active homepage popup that should be displayed based on status and date range.
	 *
	 * @return array<string, mixed>|null active homepage popup record or null if none found
	 *
	 * @example
	 *
	 * $this->load->model('catalog/homepage_popup');
	 *
	 * $popup = $this->model_catalog_homepage_popup->getActiveHomepagePopup();
	 */
	public function getActiveHomepagePopup(): ?array {
		$current_date = date('Y-m-d H:i:s');
		
		$sql = "SELECT * FROM `" . DB_PREFIX . "homepage_popup` 
				WHERE `status` = '1' AND (start_date <= '$current_date' AND end_date >= '$current_date')
				ORDER BY `sort_order` ASC, `homepage_popup_id` DESC
				LIMIT 2";
		
		$query = $this->db->query($sql);
		$data = $query->rows;
		
		return $data;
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
}
