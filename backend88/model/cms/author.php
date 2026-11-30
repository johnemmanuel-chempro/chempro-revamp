<?php
namespace Opencart\Admin\Model\Cms;
/**
 * Blog authors; articles reference `article.author_id` → `cms_author_id`.
 */
class Author extends \Opencart\System\Engine\Model {
	public function addAuthor(array $data): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "cms_author` SET `name` = '" . $this->db->escape($data['name']) . "', `excerpt` = '" . $this->db->escape($data['excerpt'] ?? '') . "', `description` = '" . $this->db->escape($data['description'] ?? '') . "', `image` = '" . $this->db->escape($data['image'] ?? '') . "', `sort_order` = '" . (int)$data['sort_order'] . "', `status` = '" . (bool)($data['status'] ?? 0) . "', `date_added` = NOW(), `date_modified` = NOW()");

		$this->cache->delete('article');

		return (int)$this->db->getLastId();
	}

	public function editAuthor(int $cms_author_id, array $data): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "cms_author` SET `name` = '" . $this->db->escape($data['name']) . "', `excerpt` = '" . $this->db->escape($data['excerpt'] ?? '') . "', `description` = '" . $this->db->escape($data['description'] ?? '') . "', `image` = '" . $this->db->escape($data['image'] ?? '') . "', `sort_order` = '" . (int)$data['sort_order'] . "', `status` = '" . (bool)($data['status'] ?? 0) . "', `date_modified` = NOW() WHERE `cms_author_id` = '" . (int)$cms_author_id . "'");

		$this->cache->delete('article');
	}

	public function deleteAuthor(int $cms_author_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "cms_author` WHERE `cms_author_id` = '" . (int)$cms_author_id . "'");

		$this->cache->delete('article');
	}

	public function getAuthor(int $cms_author_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "cms_author` WHERE `cms_author_id` = '" . (int)$cms_author_id . "'");

		return $query->row;
	}

	public function getAuthors(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "cms_author` `ca` WHERE 1=1";

		$sort_data = [
			'ca.name',
			'ca.sort_order'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data, true)) {
			$sql .= " ORDER BY " . $data['sort'];
		} else {
			$sql .= " ORDER BY `ca`.`sort_order`, `ca`.`name`";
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

		return $query->rows;
	}

	public function getTotalAuthors(): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "cms_author`");

		return (int)$query->row['total'];
	}

	/**
	 * Enabled authors for article form dropdown (sort order, then name).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getAuthorsForSelect(): array {
		$query = $this->db->query("SELECT `cms_author_id`, `name` FROM `" . DB_PREFIX . "cms_author` WHERE `status` = '1' ORDER BY `sort_order`, `name`");

		return $query->rows;
	}

	public function isEnabledAuthorId(int $cms_author_id): bool {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "cms_author` WHERE `status` = '1' AND `cms_author_id` = '" . (int)$cms_author_id . "'");

		return (int)$query->row['total'] > 0;
	}

	/**
	 * Enabled authors plus the current article author row if disabled (for admin dropdown).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getAuthorsForArticleForm(int $author_id = 0): array {
		$sql = "SELECT `cms_author_id`, `name`, `status` FROM `" . DB_PREFIX . "cms_author` WHERE `status` = '1'";

		if ($author_id) {
			$sql .= " OR `cms_author_id` = '" . (int)$author_id . "'";
		}

		$sql .= " ORDER BY `sort_order`, `name`";

		$query = $this->db->query($sql);

		return $query->rows;
	}

	public function nameExists(string $name, int $exclude_cms_author_id = 0): bool {
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "cms_author` WHERE `name` = '" . $this->db->escape($name) . "'";

		if ($exclude_cms_author_id) {
			$sql .= " AND `cms_author_id` <> '" . (int)$exclude_cms_author_id . "'";
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'] > 0;
	}

	public function getTotalArticlesByAuthorId(int $cms_author_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "article` WHERE `author_id` = '" . (int)$cms_author_id . "'");

		return (int)$query->row['total'];
	}
}
