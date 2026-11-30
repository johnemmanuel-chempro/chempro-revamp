<?php
namespace Opencart\Catalog\Model\Design;
/**
 * Class Seo Url
 *
 * Can be called using $this->load->model('design/seo_url');
 *
 * @package Opencart\Catalog\Model\Design
 */
class SeoUrl extends \Opencart\System\Engine\Model {
	/**
	 * Get Seo Url By Keyword
	 *
	 * @param string $keyword
	 *
	 * @return array<string, mixed>
	 *
	 * @example
	 *
	 * $this->load->model('design/seo_url');
	 *
	 * $seo_url_info = $this->model_design_seo_url->getSeoUrlByKeyword($keyword);
	 */
  public function getSeoUrlByKeyword(string $keyword): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "seo_url` WHERE (`keyword` = '" . $this->db->escape($keyword) . "' OR `keyword` LIKE '" . $this->db->escape('%/' . $keyword) . "') AND `store_id` = '" . (int)$this->config->get('config_store_id') . "'");
    
    $this->config->set('mlseo_absolute', true);
    
    if ($this->config->get('mlseo_absolute') && $query->num_rows > 1) {
      $path = !empty($this->request->get['path']) ? (string)$this->request->get['path'] : '';
      $best = [];

      foreach ($query->rows as $row) {
        if ($path !== '' && !empty($row['value']) && strpos($row['value'], $path . '_') === 0) {
          // Prefer direct child of current path over a deeper nested match
          if (!$best || substr_count($row['value'], '_') < substr_count($best['value'], '_')) {
            $best = $row;
          }
        } elseif ($path === '' && !empty($row['value']) && strpos($row['value'], '_') === false) {
          $query->row = $row;
        }
      }

      if ($best) {
        $query->row = $best;
      }
    }
    
		return $query->row;
	}
  
  public function getSeoUrlByKeyword_orig(string $keyword): array {
		$query = $this->db->query("SELECT DISTINCT * FROM `" . DB_PREFIX . "seo_url` WHERE (`keyword` = '" . $this->db->escape($keyword) . "' OR `keyword` LIKE '" . $this->db->escape('%/' . $keyword) . "') AND `store_id` = '" . (int)$this->config->get('config_store_id') . "' LIMIT 1");

		return $query->row;
	}

	/**
	 * Get Seo Url By Key Value
	 *
	 * @param string $key
	 * @param string $value
	 *
	 * @return array<string, mixed>
	 *
	 * @example
	 *
	 * $this->load->model('design/seo_url');
	 *
	 * $seo_url_info = $this->model_design_seo_url->getSeoUrlByKeyValue($key, $value);
	 */
	public function getSeoUrlByKeyValue(string $key, string $value): array {
		$query = $this->db->query("SELECT DISTINCT * FROM `" . DB_PREFIX . "seo_url` WHERE `key` = '" . $this->db->escape($key) . "' AND `value` = '" . $this->db->escape($value) . "' AND `store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return $query->row;
	}
}
