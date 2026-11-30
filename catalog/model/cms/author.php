<?php
namespace Opencart\Catalog\Model\Cms;
/**
 * Public CMS author profile (read-only).
 */
class Author extends \Opencart\System\Engine\Model {
	/**
	 * @return array<string, mixed>
	 */
	public function getAuthor(int $cms_author_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "cms_author` WHERE `cms_author_id` = '" . (int)$cms_author_id . "' AND `status` = '1'");

		return $query->row;
	}
}
