<?php
namespace Opencart\Catalog\Model\Cms;
/**
 * Class Article
 *
 * Can be called using $this->load->model('cms/article');
 *
 * @package Opencart\Catalog\Model\Cms
 */
class Article extends \Opencart\System\Engine\Model {
	/**
	 * SQL expression for displayed byline: CMS author name, else legacy `article.author`, else store name / Pharmacy Direct.
	 */
	private function sqlAuthorDisplay(): string {
		$default = trim((string)$this->config->get('config_name'));

		if ($default === '') {
			$default = 'Pharmacy Direct';
		}

		return "IFNULL(NULLIF(TRIM(IFNULL(`ca`.`name`, '')), ''), IFNULL(NULLIF(TRIM(IFNULL(`a`.`author`, '')), ''), '" . $this->db->escape($default) . "'))";
	}

	/**
	 * Get Article
	 *
	 * Get the record of the article record in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return array<string, mixed> article record that has article ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $article_info = $this->model_cms_article->getArticle($article_id);
	 */
	public function getArticle(int $article_id): array {
		$query = $this->db->query("
		SELECT `a`.*, `ad`.*, `a2s`.*, " . $this->sqlAuthorDisplay() . " AS `author`, `ca`.`excerpt` AS `cms_author_excerpt`,
		`ca`.`image` AS `author_image`
		FROM `" . DB_PREFIX . "article` `a`
		LEFT JOIN `" . DB_PREFIX . "article_description` `ad` ON (`a`.`article_id` = `ad`.`article_id`) 
		LEFT JOIN `" . DB_PREFIX . "article_to_store` `a2s` ON (`a`.`article_id` = `a2s`.`article_id`) 
		LEFT JOIN `" . DB_PREFIX . "cms_author` `ca` ON (`a`.`author_id` = `ca`.`cms_author_id`) 
		WHERE `a`.`article_id` = '" . (int)$article_id . "' 
		AND `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' 
		AND `a2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' 
		AND `a`.`status` = '1' 
		AND (`a`.`start_date` IS NULL OR `a`.`start_date` <= NOW()) 
		AND (`a`.`end_date` IS NULL OR `a`.`end_date` >= NOW())");

		return $query->row;
	}

	/**
	 * Get Articles
	 *
	 * Get the record of the article records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> article records
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $results = $this->model_cms_article->getArticles();
	 */
	public function getArticles(array $data = []): array {
		$sql = "SELECT `a`.*, `ad`.*, `a2s`.*, " . $this->sqlAuthorDisplay() . " AS `author` FROM `" . DB_PREFIX . "article` `a` LEFT JOIN `" . DB_PREFIX . "article_description` `ad` ON (`a`.`article_id` = `ad`.`article_id`) LEFT JOIN `" . DB_PREFIX . "article_to_store` `a2s` ON (`a`.`article_id` = `a2s`.`article_id`) LEFT JOIN `" . DB_PREFIX . "cms_author` `ca` ON (`a`.`author_id` = `ca`.`cms_author_id`) WHERE `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `a2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `a`.`status` = '1' AND (`a`.`start_date` IS NULL OR `a`.`start_date` <= NOW()) AND (`a`.`end_date` IS NULL OR `a`.`end_date` >= NOW())";

		// Tag filtering
		if (!empty($data['tag'])) {
			$sql .= " AND FIND_IN_SET('" . $this->db->escape($data['tag']) . "', `ad`.`tag`)";
		}
		if (!empty($data['tags']) && is_array($data['tags'])) {
			$tagFilters = [];
			foreach ($data['tags'] as $tag) {
				$tagFilters[] = "FIND_IN_SET('" . $this->db->escape($tag) . "', `ad`.`tag`)";
			}
			if ($tagFilters) {
				$sql .= " AND (" . implode(' OR ', $tagFilters) . ")";
			}
		}

		if (!empty($data['filter_search'])) {
			$sql .= " AND (";

			$implode = [];

			$words = explode(' ', trim(preg_replace('/\s+/', ' ', $data['filter_search'])));
			$words = array_filter($words);

			foreach ($words as $word) {
				$implode[] = "`ad`.`name` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
			}

			if ($implode) {
				$sql .= " (" . implode(" OR ", $implode) . ")";
			}

			$sql .= " OR `ad`.`description` LIKE '" . $this->db->escape('%' . (string)$data['filter_search'] . '%') . "'";
			$sql .= " OR `ad`.`excerpt` LIKE '" . $this->db->escape('%' . (string)$data['filter_search'] . '%') . "'";

			$implode = [];

			foreach ($words as $word) {
				$implode[] = "`ad`.`tag` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
			}

			if ($implode) {
				$sql .= " OR (" . implode(" OR ", $implode) . ")";
			}

			$sql .= ")";
		}

		if (!empty($data['filter_topic_id'])) {
			$sql .= " AND `a`.`topic_id` = '" . (int)$data['filter_topic_id'] . "'";
		}
		if (!empty($data['filter_topic_ids']) && is_array($data['filter_topic_ids'])) {
			$topic_ids = array_map('intval', $data['filter_topic_ids']);
			$topic_ids = array_filter($topic_ids);
			if ($topic_ids) {
				$sql .= " AND `a`.`topic_id` IN (" . implode(',', $topic_ids) . ")";
			}
		}

		if (!empty($data['filter_author'])) {
			$sql .= " AND `ca`.`name` = '" . $this->db->escape($data['filter_author']) . "'";
		}

		if (!empty($data['filter_author_id'])) {
			$sql .= " AND `a`.`author_id` = '" . (int)$data['filter_author_id'] . "'";
		}

		$sort_data = [
			'rating',
			'date_added'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY `a`.`" . $data['sort'] . "`";
		} else {
			$sql .= " ORDER BY `a`.`date_added`";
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

		$key = md5($sql . '|' . date('YmdHi'));

		$article_data = $this->cache->get('article.' . $key);

		if (!$article_data) {
			$query = $this->db->query($sql);

			$article_data = $query->rows;

			$this->cache->set('article.' . $key, $article_data);
		}

		return $article_data;
	}

	/**
	 * Edit Rating
	 *
	 * Edit article rating record in the database.
	 *
	 * @param int $article_id primary key of the article record
	 * @param int $rating
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->editRating($article_id, $rating);
	 */
	public function editRating(int $article_id, int $rating): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "article` SET `rating` = '" . (int)$rating . "' WHERE `article_id` = '" . (int)$article_id . "'");
	}

	/**
	 * Get Total Articles
	 *
	 * Get the total number of total article records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of article records
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $article_total = $this->model_cms_article->getTotalArticles();
	 */
	public function getTotalArticles(array $data = []): int {
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "article` `a` LEFT JOIN `" . DB_PREFIX . "article_description` `ad` ON (`a`.`article_id` = `ad`.`article_id`) LEFT JOIN `" . DB_PREFIX . "article_to_store` `a2s` ON (`a`.`article_id` = `a2s`.`article_id`) LEFT JOIN `" . DB_PREFIX . "cms_author` `ca` ON (`a`.`author_id` = `ca`.`cms_author_id`) WHERE `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `a2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `a`.`status` = '1' AND (`a`.`start_date` IS NULL OR `a`.`start_date` <= NOW()) AND (`a`.`end_date` IS NULL OR `a`.`end_date` >= NOW())";

		// Tag filtering
		if (!empty($data['tag'])) {
			$sql .= " AND FIND_IN_SET('" . $this->db->escape($data['tag']) . "', `ad`.`tag`)";
		}
		if (!empty($data['tags']) && is_array($data['tags'])) {
			$tagFilters = [];
			foreach ($data['tags'] as $tag) {
				$tagFilters[] = "FIND_IN_SET('" . $this->db->escape($tag) . "', `ad`.`tag`)";
			}
			if ($tagFilters) {
				$sql .= " AND (" . implode(' OR ', $tagFilters) . ")";
			}
		}

		if (!empty($data['filter_search'])) {
			$sql .= " AND (";

			$implode = [];

			$words = explode(' ', trim(preg_replace('/\s+/', ' ', $data['filter_search'])));
			$words = array_filter($words);

			foreach ($words as $word) {
				$implode[] = "`ad`.`name` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
			}

			if ($implode) {
				$sql .= " (" . implode(" OR ", $implode) . ")";
			}

			$sql .= " OR `ad`.`description` LIKE '" . $this->db->escape('%' . (string)$data['filter_search'] . '%') . "'";
			$sql .= " OR `ad`.`excerpt` LIKE '" . $this->db->escape('%' . (string)$data['filter_search'] . '%') . "'";

			$implode = [];

			foreach ($words as $word) {
				$implode[] = "`ad`.`tag` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
			}

			if ($implode) {
				$sql .= " OR (" . implode(" OR ", $implode) . ")";
			}

			$sql .= ")";
		}

		if (!empty($data['filter_topic_id'])) {
			$sql .= " AND `a`.`topic_id` = '" . (int)$data['filter_topic_id'] . "'";
		}
		if (!empty($data['filter_topic_ids']) && is_array($data['filter_topic_ids'])) {
			$topic_ids = array_map('intval', $data['filter_topic_ids']);
			$topic_ids = array_filter($topic_ids);
			if ($topic_ids) {
				$sql .= " AND `a`.`topic_id` IN (" . implode(',', $topic_ids) . ")";
			}
		}

		if (!empty($data['filter_author'])) {
			$sql .= " AND `ca`.`name` = '" . $this->db->escape($data['filter_author']) . "'";
		}

		if (!empty($data['filter_author_id'])) {
			$sql .= " AND `a`.`author_id` = '" . (int)$data['filter_author_id'] . "'";
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Get Layout ID
	 *
	 * Get the record of the article layout record in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return int total number of layout records that have article ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $layout_id = $this->model_cms_article->getLayoutId($article_id);
	 */
	public function getLayoutId(int $article_id): int {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "article_to_layout` WHERE `article_id` = '" . (int)$article_id . "' AND `store_id` = '" . (int)$this->config->get('config_store_id') . "'");

		if ($query->num_rows) {
			return (int)$query->row['layout_id'];
		} else {
			return 0;
		}
	}

	/**
	 * Add Comment
	 *
	 * Create a new article comment record in the database.
	 *
	 * @param int                  $article_id primary key of the article record
	 * @param array<string, mixed> $data       array of data
	 *
	 * @return int
	 *
	 * @example
	 *
	 * $article_data = [
	 *     'parent_id' => 0,
	 *     'author'    => 'Author Name',
	 *     'comment'   => '',
	 *     'ip'        => '',
	 *     'status'    => 0
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->addComment($article_id, $article_data);
	 */
	public function addComment(int $article_id, array $data): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "article_comment` SET `article_id` = '" . (int)$article_id . "', `parent_id` = '" . (int)$data['parent_id'] . "', `customer_id` = '" . (int)$this->customer->getId() . "', `author` = '" . $this->db->escape($data['author']) . "', `comment` = '" . $this->db->escape($data['comment']) . "', `ip` = '" . $this->db->escape(oc_get_ip()) . "', `status` = '" . (bool)!empty($data['status']) . "', `date_added` = NOW()");

		$this->cache->delete('comment');

		return $this->db->getLastId();
	}

	/**
	 * Edit Comment Rating
	 *
	 * Edit article comment rating record in the database.
	 *
	 * @param int $article_id         primary key of the article record
	 * @param int $article_comment_id primary key of the article comment record
	 * @param int $rating
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->editCommentRating($article_id, $article_comment_id, $rating);
	 */
	public function editCommentRating(int $article_id, int $article_comment_id, int $rating): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "article_comment` SET `rating` = '" . (int)$rating . "' WHERE `article_comment_id` = '" . (int)$article_comment_id . "' AND `article_id` = '" . (int)$article_id . "'");
	}

	/**
	 * Get Comment
	 *
	 * Get the record of the article comment record in the database.
	 *
	 * @param int $article_comment_id primary key of the article comment record
	 *
	 * @return array<string, mixed> comment record that has article comment ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $comment_info = $this->model_cms_article->getComment($article_comment_id);
	 */
	public function getComment(int $article_comment_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "article_comment` WHERE `article_comment_id` = '" . (int)$article_comment_id . "' AND `status` = '1'");

		return $query->row;
	}

	/**
	 * Get Comments
	 *
	 * Get the record of the article comment records in the database.
	 *
	 * @param int                  $article_id primary key of the article record
	 * @param array<string, mixed> $data       array of filters
	 *
	 * @return array<int, array<string, mixed>> comment records that have article ID
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'parent_id' => 0,
	 *     'sort'      => 'date_added',
	 *     'order'     => 'DESC',
	 *     'start'     => 0,
	 *     'limit'     => 10
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $results = $this->model_cms_article->getComments($article_id, $filter_data);
	 */
	public function getComments(int $article_id, array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "article_comment` WHERE `article_id` = '" . (int)$article_id . "'";

		if (!empty($data['customer_id'])) {
			$sql .= " AND `customer_id` = '" . (int)$data['customer_id'] . "'";
		}

		if (isset($data['parent_id'])) {
			$sql .= " AND `parent_id` = '" . (int)$data['parent_id'] . "'";
		}

		$sql .= " AND `status` = '1'";

		$sort_data = [
			'rating',
			'date_added'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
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
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		$key = md5($sql);

		$comment_data = $this->cache->get('comment.' . $key);

		if (!$comment_data) {
			$query = $this->db->query($sql);

			$comment_data = $query->rows;

			$this->cache->set('comment.' . $key, $comment_data);
		}

		return $comment_data;
	}

	/**
	 * Get Total Comments
	 *
	 * Get the total number of total article comment records in the database.
	 *
	 * @param int                  $article_id primary key of the article record
	 * @param array<string, mixed> $data       array of filters
	 *
	 * @return int total number of comment records that have article ID
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'parent_id' => 0,
	 *     'sort'      => 'date_added',
	 *     'order'     => 'DESC',
	 *     'start'     => 0,
	 *     'limit'     => 10
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $comment_total = $this->model_cms_article->getTotalComments($article_id, $filter_data);
	 */
	public function getTotalComments(int $article_id, array $data = []): int {
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "article_comment` WHERE `article_id` = '" . (int)$article_id . "'";

		if (!empty($data['customer_id'])) {
			$sql .= " AND `customer_id` = '" . (int)$data['customer_id'] . "'";
		}

		if (isset($data['parent_id'])) {
			$sql .= " AND `parent_id` = '" . (int)$data['parent_id'] . "'";
		}

		$sql .= " AND `status` = '1'";

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Add Rating
	 *
	 * Create a new article rating record in the database.
	 *
	 * @param int  $article_id         primary key of the article record
	 * @param int  $article_comment_id primary key of the article comment record
	 * @param bool $rating
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->addRating($article_id, $article_comment_id, $rating);
	 */
	public function addRating(int $article_id, int $article_comment_id, bool $rating): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "article_rating` SET `article_comment_id` = '" . (int)$article_comment_id . "', `article_id` = '" . (int)$article_id . "', `store_id` = '" . (int)$this->config->get('config_store_id') . "', `customer_id` = '" . (int)$this->customer->getId() . "', `rating` = '" . (bool)$rating . "', `ip` = '" . $this->db->escape(oc_get_ip()) . "', `date_added` = NOW()");
	}

	/**
	 * Delete Rating
	 *
	 * Delete article rating record in the database.
	 *
	 * @param int $article_id         primary key of the article record
	 * @param int $article_comment_id primary key of the article comment record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteRating($article_id, $article_comment_id);
	 */
	public function deleteRating(int $article_id, int $article_comment_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_rating` WHERE `article_comment_id` = '" . (int)$article_comment_id . "' AND `article_id` = '" . (int)$article_id . "' AND `customer_id` = '" . (int)$this->customer->getId() . "'");
	}

	/**
	 * Get Ratings
	 *
	 * Get the record of the article rating records in the database.
	 *
	 * @param int $article_id         primary key of the article record
	 * @param int $article_comment_id primary key of the article comment record
	 *
	 * @return array<int, array<string, mixed>> rating records that have article ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $results = $this->model_cms_article->getRatings($article_id, $article_comment_id);
	 */
	public function getRatings(int $article_id, int $article_comment_id = 0): array {
		$sql = "SELECT `rating`, COUNT(*) AS `total` FROM `" . DB_PREFIX . "article_rating` WHERE `article_id` = '" . (int)$article_id . "'";

		if ($article_comment_id) {
			$sql .= " AND `article_comment_id` = '" . (int)$article_comment_id . "'";
		}

		$sql .= " GROUP BY `rating`";

		$query = $this->db->query($sql);

		return $query->rows;
	}

	/**
	 * Get All Tags
	 *
	 * Returns all unique tags from articles (comma-separated tags are split).
	 * @return array<int, string> Unique tags
	 */
	public function getAllTags(): array {
		$query = $this->db->query("SELECT DISTINCT `tag` FROM `" . DB_PREFIX . "article_description` WHERE `tag` != '' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "'");
		$tags = [];
		foreach ($query->rows as $row) {
			foreach (explode(',', $row['tag']) as $tag) {
				$tag = trim($tag);
				if ($tag !== '') {
					$tags[] = $tag;
				}
			}
		}
		return array_unique($tags);
	}

	/**
	 * Sections for the published article, in the current language.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function getSections(int $article_id): array {
		if (!$this->tableExists('article_section') || !$this->tableExists('article_section_column')) {
			return [];
		}

		try {
			return $this->loadSections($article_id);
		} catch (\Exception $e) {
			return [];
		}
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function loadSections(int $article_id): array {
		$language_id = (int)$this->config->get('config_language_id');
		$query = $this->db->query("SELECT `s`.`article_section_id`, `s`.`column_count`, `s`.`section_type`, `s`.`css`, `s`.`sort_order`, `c`.`column_no`, `c`.`content` FROM `" . DB_PREFIX . "article_section` `s` LEFT JOIN `" . DB_PREFIX . "article_section_column` `c` ON (`s`.`article_section_id` = `c`.`article_section_id`) WHERE `s`.`article_id` = '" . (int)$article_id . "' AND `s`.`language_id` = '" . (int)$language_id . "' ORDER BY `s`.`sort_order` ASC, `s`.`article_section_id` ASC, `c`.`column_no` ASC");

		$grouped = [];

		foreach ($query->rows as $result) {
			$section_id = (int)$result['article_section_id'];

			if (!isset($grouped[$section_id])) {
				$section_type = ($result['section_type'] === 'product') ? 'product' : 'content';
				$column_count = (int)$result['column_count'];

				if ($section_type === 'product') {
					$column_count = 1;
				} elseif ($column_count < 1 || $column_count > 3) {
					$column_count = 1;
				}

				$grouped[$section_id] = [
					'section_type' => $section_type,
					'column_count' => $column_count,
					'css'          => (string)$result['css'],
					'columns'      => [],
					'product_ids'  => []
				];
			}

			if ($grouped[$section_id]['section_type'] === 'product') {
				continue;
			}

			$column_no = (int)$result['column_no'];

			if ($column_no >= 1 && $column_no <= $grouped[$section_id]['column_count']) {
				$grouped[$section_id]['columns'][] = [
					'content' => html_entity_decode((string)$result['content'], ENT_QUOTES, 'UTF-8')
				];
			}
		}

		if ($grouped) {
			$product_query = $this->db->query("SELECT `ap`.`article_section_id`, `ap`.`product_id` FROM `" . DB_PREFIX . "article_product` `ap` LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`ap`.`product_id` = `pd`.`product_id` AND `pd`.`language_id` = '" . (int)$language_id . "') WHERE `ap`.`article_section_id` IN (" . implode(',', array_map('intval', array_keys($grouped))) . ") ORDER BY `pd`.`name` ASC, `ap`.`product_id` ASC");

			foreach ($product_query->rows as $product) {
				$section_id = (int)$product['article_section_id'];

				if (!isset($grouped[$section_id]) || $grouped[$section_id]['section_type'] !== 'product') {
					continue;
				}

				$grouped[$section_id]['product_ids'][] = (int)$product['product_id'];
			}
		}

		return array_values($grouped);
	}

	/**
	 * Published articles assigned as related to this article.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function getRelated(int $article_id): array {
		if (!$this->tableExists('article_related')) {
			return [];
		}

		try {
			$query = $this->db->query("SELECT `a`.`article_id`, `a`.`date_added`, `ad`.`name`, `ad`.`image` FROM `" . DB_PREFIX . "article_related` `ar` INNER JOIN `" . DB_PREFIX . "article` `a` ON (`ar`.`related_id` = `a`.`article_id`) INNER JOIN `" . DB_PREFIX . "article_description` `ad` ON (`a`.`article_id` = `ad`.`article_id`) INNER JOIN `" . DB_PREFIX . "article_to_store` `a2s` ON (`a`.`article_id` = `a2s`.`article_id`) WHERE `ar`.`article_id` = '" . (int)$article_id . "' AND `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `a2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `a`.`status` = '1' AND (`a`.`start_date` IS NULL OR `a`.`start_date` <= NOW()) AND (`a`.`end_date` IS NULL OR `a`.`end_date` >= NOW()) ORDER BY `ar`.`sort_order` ASC, `ad`.`name` ASC");

			return $query->rows;
		} catch (\Exception $e) {
			return [];
		}
	}

	private function tableExists(string $table): bool {
		try {
			$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `information_schema`.`tables` WHERE `table_schema` = DATABASE() AND `table_name` = '" . $this->db->escape(DB_PREFIX . $table) . "'");

			return !empty($query->row['total']);
		} catch (\Exception $e) {
			return false;
		}
	}
}
