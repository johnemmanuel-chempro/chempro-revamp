<?php
namespace Opencart\Admin\Model\Cms;
/**
 * Class Article
 *
 * Can be loaded using $this->load->model('cms/article');
 *
 * @package Opencart\Admin\Model\Cms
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
	 * Add Article
	 *
	 * Create a new article record in the database.
	 *
	 * @param array<string, mixed> $data array of data
	 *
	 * @return int returns the primary key of the new article record
	 *
	 * @example
	 *
	 * $article_data = [
	 *     'article_description' => [],
	 *     'author'              => 'Author Name',
	 *     'status'              => 0,
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $article_id = $this->model_cms_article->addArticle($article_data);
	 */
	public function addArticle(array $data): int {
		$this->ensureArticleCss();

		$article_css = $this->articleCssValue($data);

		$this->db->query("INSERT INTO `" . DB_PREFIX . "article` SET `topic_id` = '" . (int)$data['topic_id'] . "', `author_id` = '" . (int)($data['author_id'] ?? 0) . "', `show_author` = '" . (int)($data['show_author'] ?? 0) . "', `start_date` = " . (!empty($data['start_date']) ? "'" . $this->db->escape((string)$data['start_date']) . "'" : "NULL") . ", `end_date` = " . (!empty($data['end_date']) ? "'" . $this->db->escape((string)$data['end_date']) . "'" : "NULL") . ", `status` = '" . (bool)($data['status'] ?? 0) . "', `css` = '" . $this->db->escape($article_css) . "', `date_added` = NOW(), `date_modified` = NOW()");

		$article_id = $this->db->getLastId();

		// Description
		foreach ($data['article_description'] as $language_id => $value) {
			$this->model_cms_article->addDescription($article_id, $language_id, $value);
		}

		// Store
		if (isset($data['article_store'])) {
			foreach ($data['article_store'] as $store_id) {
				$this->model_cms_article->addStore($article_id, $store_id);
			}
		}

		// SEO
		$this->load->model('design/seo_url');

		foreach ($data['article_seo_url'] as $store_id => $language) {
			foreach ($language as $language_id => $keyword) {
				$this->model_design_seo_url->addSeoUrl('article_id', $article_id, $keyword, $store_id, $language_id);
			}
		}

		// Layouts
		if (isset($data['article_layout'])) {
			foreach ($data['article_layout'] as $store_id => $layout_id) {
				if ($layout_id) {
					$this->model_cms_article->addLayout($article_id, $store_id, $layout_id);
				}
			}
		}

		$this->saveSections($article_id, $data);
		$this->saveRelated($article_id, $data);

		$this->cache->delete('article');

		return $article_id;
	}

	/**
	 * Edit Article
	 *
	 * Edit article record in the database.
	 *
	 * @param int                  $article_id primary key of the article record
	 * @param array<string, mixed> $data       array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $article_data = [
	 *     'article_description' => [],
	 *     'author'              => 'Author Name',
	 *     'status'              => 1,
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->editArticle($article_id, $article_data);
	 */
	public function editArticle(int $article_id, array $data): void {
		$this->ensureArticleCss();

		$article_css = $this->articleCssValue($data);

		$this->db->query("UPDATE `" . DB_PREFIX . "article` SET `topic_id` = '" . (int)$data['topic_id'] . "', `author_id` = '" . (int)($data['author_id'] ?? 0) . "', `show_author` = '" . (int)($data['show_author'] ?? 0) . "', `start_date` = " . (!empty($data['start_date']) ? "'" . $this->db->escape((string)$data['start_date']) . "'" : "NULL") . ", `end_date` = " . (!empty($data['end_date']) ? "'" . $this->db->escape((string)$data['end_date']) . "'" : "NULL") . ", `status` = '" . (bool)($data['status'] ?? 0) . "', `css` = '" . $this->db->escape($article_css) . "', `date_modified` = NOW() WHERE `article_id` = '" . (int)$article_id . "'");

		// Description
		$this->model_cms_article->deleteDescriptions($article_id);

		foreach ($data['article_description'] as $language_id => $value) {
			$this->model_cms_article->addDescription($article_id, $language_id, $value);
		}

		// Store
		$this->model_cms_article->deleteStores($article_id);

		if (isset($data['article_store'])) {
			foreach ($data['article_store'] as $store_id) {
				$this->model_cms_article->addStore($article_id, $store_id);
			}
		}

		// SEO
		$this->load->model('design/seo_url');

		$this->model_design_seo_url->deleteSeoUrlsByKeyValue('article_id', $article_id);

		foreach ($data['article_seo_url'] as $store_id => $language) {
			foreach ($language as $language_id => $keyword) {
				$this->model_design_seo_url->addSeoUrl('article_id', $article_id, $keyword, $store_id, $language_id);
			}
		}

		// Layouts
		$this->model_cms_article->deleteLayouts($article_id);

		if (isset($data['article_layout'])) {
			foreach ($data['article_layout'] as $store_id => $layout_id) {
				if ($layout_id) {
					$this->model_cms_article->addLayout($article_id, $store_id, $layout_id);
				}
			}
		}

		$this->saveSections($article_id, $data);
		$this->saveRelated($article_id, $data);

		$this->cache->delete('article');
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
	 * Delete Article
	 *
	 * Delete article record in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteArticle($article_id);
	 */
	public function deleteArticle(int $article_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article` WHERE `article_id` = '" . (int)$article_id . "'");

		$this->model_cms_article->deleteDescriptions($article_id);
		$this->model_cms_article->deleteStores($article_id);
		$this->model_cms_article->deleteCommentsByArticleId($article_id);

		// SEO
		$this->load->model('design/seo_url');

		$this->model_design_seo_url->deleteSeoUrlsByKeyValue('article_id', $article_id);

		$this->model_cms_article->deleteLayouts($article_id);
		$this->deleteSections($article_id);
		$this->deleteRelated($article_id);

		$this->cache->delete('article');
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
		$query = $this->db->query("SELECT `a`.*, `ad`.*, " . $this->sqlAuthorDisplay() . " AS `author` FROM `" . DB_PREFIX . "article` `a` LEFT JOIN `" . DB_PREFIX . "article_description` `ad` ON (`a`.`article_id` = `ad`.`article_id`) LEFT JOIN `" . DB_PREFIX . "cms_author` `ca` ON (`a`.`author_id` = `ca`.`cms_author_id`) WHERE `a`.`article_id` = '" . (int)$article_id . "' AND `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'");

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
	 * $filter_data = [
	 *     'sort'  => 'a.date_added',
	 *     'order' => 'DESC',
	 *     'start' => 0,
	 *     'limit' => 10
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $results = $this->model_cms_article->getArticles($filter_data);
	 */
	public function getArticles(array $data = []): array {
		$sql = "SELECT `a`.*, `ad`.*, " . $this->sqlAuthorDisplay() . " AS `author` FROM `" . DB_PREFIX . "article` `a` LEFT JOIN `" . DB_PREFIX . "article_description` `ad` ON (`a`.`article_id` = `ad`.`article_id`) LEFT JOIN `" . DB_PREFIX . "cms_author` `ca` ON (`a`.`author_id` = `ca`.`cms_author_id`) WHERE `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'";

		if (!empty($data['filter_name'])) {
			$sql .= " AND LCASE(`ad`.`name`) LIKE '" . $this->db->escape(oc_strtolower($data['filter_name'])) . "'";
		}

		$sort_data = [
			'ad.name',
			'ca.name',
			'a.rating',
			'a.date_added'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY " . $data['sort'];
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
	 * Get Total Articles
	 *
	 * Get the total number of article records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of article records
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'sort'  => 'a.date_added',
	 *     'order' => 'DESC',
	 *     'start' => 0,
	 *     'limit' => 10
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $article_total = $this->model_cms_article->getTotalArticles($filter_data);
	 */
	public function getTotalArticles(array $data = []): int {
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "article`";

		if (!empty($data['filter_name'])) {
			$sql .= " AND LCASE(`name`) LIKE '" . $this->db->escape(oc_strtolower($data['filter_name'])) . "'";
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Add Description
	 *
	 * Create a new article description record in the database.
	 *
	 * @param int                  $article_id  primary key of the article record
	 * @param int                  $language_id primary key of the language record
	 * @param array<string, mixed> $data        array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $article_data['article_description'] = [
	 *     'image'            => 'article_image',
	 *     'name'             => 'Article Name',
	 *     'description'      => 'Article Description',
	 *     'tag'              => 'Article Tag',
	 *     'meta_title'       => 'Meta Title',
	 *     'meta_description' => 'Meta Description',
	 *     'meta_keyword'     => 'Meta Keyword'
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->addDescription($article_id, $language_id, $article_data);
	 */
	public function addDescription(int $article_id, int $language_id, array $data): void {
		$this->ensureDescriptionStorage();

		$this->db->query("INSERT INTO `" . DB_PREFIX . "article_description` SET `article_id` = '" . (int)$article_id . "', `language_id` = '" . (int)$language_id . "', `image` = '" . $this->db->escape($data['image']) . "', `banner` = '" . $this->db->escape($data['banner']) . "', `name` = '" . $this->db->escape($data['name']) . "', `description` = '" . $this->db->escape($data['description']) . "', `excerpt` = '" . $this->db->escape($data['excerpt'] ?? '') . "', `tag` = '" . $this->db->escape($data['tag'] ?? '') . "', `meta_title` = '" . $this->db->escape($data['meta_title']) . "', `meta_description` = '" . $this->db->escape($data['meta_description']) . "', `meta_keyword` = '" . $this->db->escape($data['meta_keyword']) . "', `mobile_banner` = '" . $this->db->escape($data['mobile_banner']) . "'");
	}

	/**
	 * Add the excerpt column when an existing article description table does not have it yet.
	 */
	private function ensureDescriptionStorage(): void {
		static $ready = false;

		if ($ready) {
			return;
		}

		$excerpt = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "article_description` LIKE 'excerpt'");

		if (!$excerpt->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "article_description` ADD `excerpt` text NOT NULL AFTER `description`");
		}

		$ready = true;
	}

	/**
	 * Delete Descriptions
	 *
	 * Delete article description records in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteDescriptions($article_id);
	 */
	public function deleteDescriptions(int $article_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_description` WHERE `article_id` = '" . (int)$article_id . "'");
	}

	/**
	 * Delete Descriptions By Language ID
	 *
	 * Delete article descriptions by language records in the database.
	 *
	 * @param int $language_id primary key of the language record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteDescriptionsByLanguageId($language_id);
	 */
	public function deleteDescriptionsByLanguageId(int $language_id): void {
		$this->deleteSectionsByLanguageId($language_id);

		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_description` WHERE `language_id` = '" . (int)$language_id . "'");
	}

	/**
	 * Get Descriptions
	 *
	 * Get the record of the article description records in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return array<int, array<string, mixed>> description records that have article ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $results = $this->model_cms_article->getDescriptions($article_id);
	 */
	public function getDescriptions(int $article_id): array {
		$article_description_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "article_description` WHERE `article_id` = '" . (int)$article_id . "'");

		foreach ($query->rows as $result) {
			$article_description_data[$result['language_id']] = $result;
		}

		return $article_description_data;
	}

	/**
	 * Get Descriptions By Language ID
	 *
	 * Get the record of the article descriptions by language records in the database.
	 *
	 * @param int $language_id primary key of the language record
	 *
	 * @return array<int, array<string, string>> description records that have language ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $article_description = $this->model_cms_article->getDescriptionsByLanguageId($language_id);
	 */
	public function getDescriptionsByLanguageId(int $language_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "article_description` WHERE `language_id` = '" . (int)$language_id . "'");

		return $query->rows;
	}

	/**
	 * Add Store
	 *
	 * Create a new article store record in the database.
	 *
	 * @param int $article_id primary key of the article record
	 * @param int $store_id   primary key of the store record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->addStore($article_id, $store_id);
	 */
	public function addStore(int $article_id, int $store_id): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "article_to_store` SET `article_id` = '" . (int)$article_id . "', `store_id` = '" . (int)$store_id . "'");
	}

	/**
	 * Delete Stores
	 *
	 * Delete article store records in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteStores($article_id);
	 */
	public function deleteStores(int $article_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_to_store` WHERE `article_id` = '" . (int)$article_id . "'");
	}

	/**
	 * Get Stores
	 *
	 * Get the record of the article store records in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return array<int, int> store records that have article ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $article_store = $this->model_cms_article->getStores($article_id);
	 */
	public function getStores(int $article_id): array {
		$article_store_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "article_to_store` WHERE `article_id` = '" . (int)$article_id . "'");

		foreach ($query->rows as $result) {
			$article_store_data[] = $result['store_id'];
		}

		return $article_store_data;
	}

	/**
	 * Add Layout
	 *
	 * Create a new article layout record in the database.
	 *
	 * @param int $article_id primary key of the article record
	 * @param int $store_id   primary key of the store record
	 * @param int $layout_id  primary key of the layout record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->addLayout($article_id, $store_id, $layout_id);
	 */
	public function addLayout(int $article_id, int $store_id, int $layout_id): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "article_to_layout` SET `article_id` = '" . (int)$article_id . "', `store_id` = '" . (int)$store_id . "', `layout_id` = '" . (int)$layout_id . "'");
	}

	/**
	 * Delete Layouts
	 *
	 * Delete article layout records in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteLayouts($article_id);
	 */
	public function deleteLayouts(int $article_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_to_layout` WHERE `article_id` = '" . (int)$article_id . "'");
	}

	/**
	 * Delete Layouts By Layout ID
	 *
	 * Delete article layouts by layout records in the database.
	 *
	 * @param int $layout_id primary key of the layout record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteLayoutsByLayoutId($layout_id);
	 */
	public function deleteLayoutsByLayoutId(int $layout_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_to_layout` WHERE `layout_id` = '" . (int)$layout_id . "'");
	}

	/**
	 * Get Layouts
	 *
	 * Get the record of the article layout records in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return array<int, int> layout records that have article ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $article_layout = $this->model_cms_article->getLayouts($article_id);
	 */
	public function getLayouts(int $article_id): array {
		$article_layout_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "article_to_layout` WHERE `article_id` = '" . (int)$article_id . "'");

		foreach ($query->rows as $result) {
			$article_layout_data[$result['store_id']] = $result['layout_id'];
		}

		return $article_layout_data;
	}

	/**
	 * Get Total Layouts By Layout ID
	 *
	 * Get the total number of article layouts by layout records in the database.
	 *
	 * @param int $layout_id primary key of the layout record
	 *
	 * @return int total number of layout records that have layout ID
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $layout_total = $this->model_cms_article->getTotalLayoutsByLayoutId($layout_id);
	 */
	public function getTotalLayoutsByLayoutId(int $layout_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "article_to_layout` WHERE `layout_id` = '" . (int)$layout_id . "'");

		return (int)$query->row['total'];
	}

	/**
	 * Edit Comment Status
	 *
	 * Edit article comment status record in the database.
	 *
	 * @param int  $article_comment_id primary key of the article comment record
	 * @param bool $status
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->editCommentStatus($article_comment_id, $status);
	 */
	public function editCommentStatus(int $article_comment_id, bool $status): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "article_comment` SET `status` = '" . (bool)$status . "' WHERE `article_comment_id` = '" . (int)$article_comment_id . "'");

		$this->cache->delete('topic');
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
	 * Delete Comment
	 *
	 * Delete article comment record in the database.
	 *
	 * @param int $article_comment_id primary key of the article comment record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteComment($article_comment_id);
	 */
	public function deleteComment(int $article_comment_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_comment` WHERE `article_comment_id` = '" . (int)$article_comment_id . "'");

		$this->cache->delete('topic');
	}

	/**
	 * Delete Comments by article ID
	 *
	 * Delete article comments by article records in the database.
	 *
	 * @param int $article_id primary key of the article record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('cms/article');
	 *
	 * $this->model_cms_article->deleteCommentsByArticleId($article_id);
	 */
	public function deleteCommentsByArticleId(int $article_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_comment` WHERE `article_id` = '" . (int)$article_id . "'");

		$this->cache->delete('topic');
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
		$query = $this->db->query("SELECT DISTINCT * FROM `" . DB_PREFIX . "article_comment` WHERE `article_comment_id` = '" . (int)$article_comment_id . "'");

		return $query->row;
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
		$sql = "SELECT rating, COUNT(*) AS `total` FROM `" . DB_PREFIX . "article_rating` WHERE `article_id` = '" . (int)$article_id . "'";

		if ($article_comment_id) {
			$sql .= " AND `article_comment_id` = '" . (int)$article_comment_id . "'";
		}

		$sql .= " GROUP BY rating";

		$query = $this->db->query($sql);

		return $query->rows;
	}

	/**
	 * Get Comments
	 *
	 * Get the record of the article comment records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> comment records
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'filter_keyword'   => 'Keyword',
	 *     'filter_article'   => 'Article Name',
	 *     'filter_customer'  => 'John Doe',
	 *     'filter_status'    => 1,
	 *     'filter_date_from' => '2021-01-01',
	 *     'filter_date_to'   => '2021-01-31',
	 *     'start'            => 0,
	 *     'limit'            => 10
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $results = $this->model_cms_article->getComments($filter_data);
	 */
	public function getComments(array $data = []): array {
		$sql = "SELECT *, `ac`.`rating`, `ac`.`status`, `ac`.`date_added` FROM `" . DB_PREFIX . "article_comment` `ac` LEFT JOIN `" . DB_PREFIX . "article` `a` ON (`ac`.`article_id` = `a`.`article_id`) LEFT JOIN `" . DB_PREFIX . "article_description` `ad` ON (`ac`.`article_id` = `ad`.`article_id`) WHERE `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'";

		$implode = [];

		if (!empty($data['filter_keyword'])) {
			$sql .= " AND LCASE(`ac`.`comment`) LIKE '" . $this->db->escape('%' . oc_strtolower($data['filter_keyword']) . '%') . "'";
		}

		if (!empty($data['filter_article'])) {
			$sql .= " AND LCASE(`ad`.`name`) LIKE '" . $this->db->escape(oc_strtolower($data['filter_article']) . '%') . "'";
		}

		if (!empty($data['filter_customer_id'])) {
			$sql .= " AND `ac`.`customer_id` = '" . (int)$data['filter_customer_id'] . "'";
		}

		if (!empty($data['filter_author'])) {
			$sql .= " AND LCASE(`ac`.`author`) LIKE '" . $this->db->escape(oc_strtolower($data['filter_author']) . '%') . "'";
		}

		if (!empty($data['filter_status'])) {
			$sql .= " AND `ac`.`status` = '" . (bool)$data['filter_status'] . "'";
		}

		if (!empty($data['filter_date_added'])) {
			$sql .= " AND DATE(`ac`.`date_added`) = DATE('" . $this->db->escape($data['filter_date_added']) . "')";
		}

		$sql .= " ORDER BY `ac`.`date_added` DESC";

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

	/**
	 * Get Total Comments
	 *
	 * Get the total number of article comment records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of comment records
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'filter_keyword'   => 'Keyword',
	 *     'filter_article'   => 'Article Name',
	 *     'filter_customer'  => 'John Doe',
	 *     'filter_status'    => 1,
	 *     'filter_date_from' => '2021-01-01',
	 *     'filter_date_to'   => '2021-01-31',
	 *     'start'            => 0,
	 *     'limit'            => 10
	 * ];
	 *
	 * $this->load->model('cms/article');
	 *
	 * $comment_total = $this->model_cms_article->getTotalComments($filter_data);
	 */
	public function getTotalComments(array $data = []): int {
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "article_comment` `ac` LEFT JOIN `" . DB_PREFIX . "article` `a` ON (`ac`.`article_id` = `a`.`article_id`)";

		$implode = [];

		if (!empty($data['filter_keyword'])) {
			$implode[] = "LCASE(`ac`.`comment`) LIKE '" . $this->db->escape('%' . oc_strtolower($data['filter_keyword']) . '%') . "'";
		}

		if (!empty($data['filter_article'])) {
			$implode[] = "LCASE(`ad`.`name`) LIKE '" . $this->db->escape(oc_strtolower($data['filter_article']) . '%') . "'";
		}

		if (!empty($data['filter_customer_id'])) {
			$implode[] = "`ac`.`customer_id` = '" . (int)$data['filter_customer_id'] . "'";
		}

		if (!empty($data['filter_author'])) {
			$implode[] = "LCASE(`ac`.`author`) LIKE '" . $this->db->escape(oc_strtolower($data['filter_author']) . '%') . "'";
		}

		if (!empty($data['filter_status'])) {
			$implode[] = "`ac`.`status` = '" . (bool)$data['filter_status'] . "'";
		}

		if (!empty($data['filter_date_added'])) {
			$implode[] = "DATE(`ac`.`date_added`) = DATE('" . $this->db->escape($data['filter_date_added']) . "')";
		}

		if ($implode) {
			$sql .= " WHERE " . implode(" AND ", $implode);
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private function articleCssValue(array $data): string {
		$css = (isset($data['article_css']) && is_scalar($data['article_css'])) ? (string)$data['article_css'] : '';

		if (strlen($css) > 20000) {
			$css = substr($css, 0, 20000);
		}

		return $css;
	}

	private function ensureArticleCss(): void {
		$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "article` LIKE 'css'");

		if (!$column->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "article` ADD `css` mediumtext NOT NULL");
		}
	}

	/**
	 * Related articles chosen in the article form.
	 */
	private function ensureRelatedStorage(): bool {
		try {
			$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "article_related` (
				`article_id` int(11) NOT NULL,
				`related_id` int(11) NOT NULL,
				`sort_order` int(3) NOT NULL DEFAULT 0,
				PRIMARY KEY (`article_id`, `related_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
		} catch (\Exception $e) {
		}

		try {
			$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `information_schema`.`tables` WHERE `table_schema` = DATABASE() AND `table_name` = '" . $this->db->escape(DB_PREFIX . "article_related") . "'");

			return !empty($query->row['total']);
		} catch (\Exception $e) {
			return false;
		}
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function getRelated(int $article_id): array {
		if (!$this->ensureRelatedStorage()) {
			return [];
		}

		try {
			$query = $this->db->query("SELECT `ar`.`related_id` AS `article_id`, `ad`.`name` FROM `" . DB_PREFIX . "article_related` `ar` LEFT JOIN `" . DB_PREFIX . "article_description` `ad` ON (`ar`.`related_id` = `ad`.`article_id` AND `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') WHERE `ar`.`article_id` = '" . (int)$article_id . "' ORDER BY `ar`.`sort_order` ASC, `ad`.`name` ASC");

			return $query->rows;
		} catch (\Exception $e) {
			return [];
		}
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private function saveRelated(int $article_id, array $data): void {
		if (!$this->ensureRelatedStorage()) {
			return;
		}

		try {
			$this->db->query("DELETE FROM `" . DB_PREFIX . "article_related` WHERE `article_id` = '" . (int)$article_id . "'");

			if (empty($data['article_related']) || !is_array($data['article_related'])) {
				return;
			}

			$sort_order = 0;
			$seen = [];

			foreach ($data['article_related'] as $related_id) {
				$related_id = (int)$related_id;

				if ($related_id < 1 || $related_id === $article_id || isset($seen[$related_id])) {
					continue;
				}

				$seen[$related_id] = true;

				$this->db->query("INSERT INTO `" . DB_PREFIX . "article_related` SET `article_id` = '" . (int)$article_id . "', `related_id` = '" . (int)$related_id . "', `sort_order` = '" . (int)$sort_order . "'");

				$sort_order++;
			}
		} catch (\Exception $e) {
		}
	}

	private function deleteRelated(int $article_id): void {
		if (!$this->ensureRelatedStorage()) {
			return;
		}

		try {
			$this->db->query("DELETE FROM `" . DB_PREFIX . "article_related` WHERE `article_id` = '" . (int)$article_id . "' OR `related_id` = '" . (int)$article_id . "'");
		} catch (\Exception $e) {
		}
	}

	/**
	 * Create the article section and product tables when they are not present yet.
	 */
	private function ensureSectionStorage(): void {
		static $ready = false;

		if ($ready) {
			return;
		}

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "article_section` (
			`article_section_id` int(11) NOT NULL AUTO_INCREMENT,
			`article_id` int(11) NOT NULL,
			`language_id` int(11) NOT NULL,
			`column_count` tinyint(1) NOT NULL DEFAULT 1,
			`section_type` varchar(16) NOT NULL DEFAULT 'content',
			`name` varchar(255) NOT NULL DEFAULT '',
			`css` mediumtext NOT NULL,
			`sort_order` int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY (`article_section_id`),
			KEY `article_language` (`article_id`, `language_id`, `sort_order`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$section_type = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "article_section` LIKE 'section_type'");

		if (!$section_type->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "article_section` ADD `section_type` varchar(16) NOT NULL DEFAULT 'content' AFTER `column_count`");
		}

		$section_name = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "article_section` LIKE 'name'");

		if (!$section_name->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "article_section` ADD `name` varchar(255) NOT NULL DEFAULT '' AFTER `section_type`");
		}

		$section_css = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "article_section` LIKE 'css'");

		if (!$section_css->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "article_section` ADD `css` mediumtext NOT NULL AFTER `name`");
		}

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "article_section_column` (
			`article_section_id` int(11) NOT NULL,
			`column_no` tinyint(1) NOT NULL,
			`name` varchar(255) NOT NULL DEFAULT '',
			`content` mediumtext NOT NULL,
			PRIMARY KEY (`article_section_id`, `column_no`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "article_product` (
			`article_section_id` int(11) NOT NULL,
			`product_id` int(11) NOT NULL,
			PRIMARY KEY (`article_section_id`, `product_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$product_section = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "article_product` LIKE 'article_section_id'");

		if (!$product_section->num_rows) {
			$this->db->query("DROP TABLE `" . DB_PREFIX . "article_product`");
			$this->db->query("CREATE TABLE `" . DB_PREFIX . "article_product` (
				`article_section_id` int(11) NOT NULL,
				`product_id` int(11) NOT NULL,
				PRIMARY KEY (`article_section_id`, `product_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
		}

		$ready = true;
	}

	/**
	 * Replace the saved sections for an article.
	 *
	 * Sections omitted from the posted data are deleted. Column structure,
	 * names, content, and sort order are stored per language.
	 *
	 * @param array<string, mixed> $data
	 */
	private function saveSections(int $article_id, array $data): void {
		$this->deleteSections($article_id);

		if (empty($data['article_section']) || !is_array($data['article_section'])) {
			return;
		}

		foreach ($data['article_section'] as $language_id => $sections) {
			if (!is_array($sections)) {
				continue;
			}

			$prepared = [];
			$position = 0;

			foreach ($sections as $section) {
				if (!is_array($section)) {
					continue;
				}

				$section_type = (($section['section_type'] ?? '') === 'product') ? 'product' : 'content';
				$column_count = (int)($section['column_count'] ?? 0);

				if ($section_type === 'product') {
					$column_count = 1;
				} elseif ($column_count < 1 || $column_count > 3) {
					continue;
				}

				$section['section_type'] = $section_type;
				$section['column_count'] = $column_count;
				$section['sort_order'] = (int)($section['sort_order'] ?? 0);
				$section['_position'] = $position;
				$prepared[] = $section;
				$position++;
			}

			usort($prepared, function (array $a, array $b): int {
				$order = $a['sort_order'] <=> $b['sort_order'];

				if ($order !== 0) {
					return $order;
				}

				return $a['_position'] <=> $b['_position'];
			});

			foreach ($prepared as $sort_order => $section) {
				$section_name = (isset($section['name']) && is_scalar($section['name'])) ? (string)$section['name'] : '';

				if ($section_name === '' && $section['section_type'] !== 'product' && isset($section['column'][1]['name']) && is_scalar($section['column'][1]['name'])) {
					$section_name = (string)$section['column'][1]['name'];
				}

				if (mb_strlen($section_name, 'UTF-8') > 255) {
					$section_name = mb_substr($section_name, 0, 255, 'UTF-8');
				}

				$css = (isset($section['css']) && is_scalar($section['css'])) ? (string)$section['css'] : '';

				if (strlen($css) > 20000) {
					$css = substr($css, 0, 20000);
				}

				$this->db->query("INSERT INTO `" . DB_PREFIX . "article_section` SET `article_id` = '" . (int)$article_id . "', `language_id` = '" . (int)$language_id . "', `column_count` = '" . (int)$section['column_count'] . "', `section_type` = '" . $this->db->escape($section['section_type']) . "', `name` = '" . $this->db->escape($section_name) . "', `css` = '" . $this->db->escape($css) . "', `sort_order` = '" . (int)$sort_order . "'");

				$article_section_id = (int)$this->db->getLastId();

				if ($section['section_type'] === 'product') {
					$this->saveSectionProducts($article_section_id, $section);
					continue;
				}

				$columns = (isset($section['column']) && is_array($section['column'])) ? $section['column'] : [];

				for ($column_no = 1; $column_no <= (int)$section['column_count']; $column_no++) {
					$column = (isset($columns[$column_no]) && is_array($columns[$column_no])) ? $columns[$column_no] : [];
					$content = (isset($column['content']) && is_scalar($column['content'])) ? (string)$column['content'] : '';

					$this->db->query("INSERT INTO `" . DB_PREFIX . "article_section_column` SET `article_section_id` = '" . (int)$article_section_id . "', `column_no` = '" . (int)$column_no . "', `name` = '', `content` = '" . $this->db->escape($content) . "'");
				}
			}
		}
	}

	/**
	 * Sections grouped by language, in display order.
	 *
	 * @return array<int, array<int, array<string, mixed>>>
	 */
	public function getSections(int $article_id): array {
		$this->ensureSectionStorage();

		$query = $this->db->query("SELECT `s`.`article_section_id`, `s`.`language_id`, `s`.`column_count`, `s`.`section_type`, `s`.`name` AS `section_name`, `s`.`css`, `s`.`sort_order`, `c`.`column_no`, `c`.`name`, `c`.`content` FROM `" . DB_PREFIX . "article_section` `s` LEFT JOIN `" . DB_PREFIX . "article_section_column` `c` ON (`s`.`article_section_id` = `c`.`article_section_id`) WHERE `s`.`article_id` = '" . (int)$article_id . "' ORDER BY `s`.`sort_order` ASC, `s`.`article_section_id` ASC, `c`.`column_no` ASC");

		$grouped = [];

		foreach ($query->rows as $result) {
			$section_id = (int)$result['article_section_id'];

			if (!isset($grouped[$section_id])) {
				$column_count = (int)$result['column_count'];
				$section_type = ($result['section_type'] === 'product') ? 'product' : 'content';

				if ($section_type === 'product') {
					$column_count = 1;
				} elseif ($column_count < 1 || $column_count > 3) {
					$column_count = 1;
				}

				$grouped[$section_id] = [
					'language_id'  => (int)$result['language_id'],
					'column_count' => $column_count,
					'section_type' => $section_type,
					'name'         => (string)$result['section_name'],
					'css'          => (string)$result['css'],
					'sort_order'   => (int)$result['sort_order'],
					'column'       => [],
					'product'      => []
				];
			}

			if ($grouped[$section_id]['section_type'] === 'product') {
				continue;
			}

			$column_no = (int)$result['column_no'];

			if ($column_no >= 1 && $column_no <= 3) {
				$grouped[$section_id]['column'][$column_no] = [
					'name'    => (string)$result['name'],
					'content' => (string)$result['content']
				];
			}
		}

		if ($grouped) {
			$product_query = $this->db->query("SELECT `ap`.`article_section_id`, `ap`.`product_id`, `pd`.`name` FROM `" . DB_PREFIX . "article_product` `ap` LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`ap`.`product_id` = `pd`.`product_id` AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') WHERE `ap`.`article_section_id` IN (" . implode(',', array_map('intval', array_keys($grouped))) . ") ORDER BY `pd`.`name` ASC, `ap`.`product_id` ASC");

			foreach ($product_query->rows as $product) {
				$section_id = (int)$product['article_section_id'];

				if (!isset($grouped[$section_id]) || $grouped[$section_id]['section_type'] !== 'product') {
					continue;
				}

				$grouped[$section_id]['product'][] = [
					'product_id' => (int)$product['product_id'],
					'name'       => (string)$product['name']
				];
			}
		}

		$article_section = [];

		foreach ($grouped as $section) {
			if ($section['section_type'] !== 'product') {
				for ($column_no = 1; $column_no <= $section['column_count']; $column_no++) {
					if (!isset($section['column'][$column_no])) {
						$section['column'][$column_no] = [
							'name'    => '',
							'content' => ''
						];
					} elseif ($section['name'] === '' && $section['column'][$column_no]['name'] !== '') {
						$section['name'] = $section['column'][$column_no]['name'];
					}
				}
			}

			$language_id = $section['language_id'];
			unset($section['language_id']);
			$article_section[$language_id][] = $section;
		}

		return $article_section;
	}

	private function deleteSections(int $article_id): void {
		$this->ensureSectionStorage();

		$this->db->query("DELETE `ap` FROM `" . DB_PREFIX . "article_product` `ap` INNER JOIN `" . DB_PREFIX . "article_section` `s` ON (`ap`.`article_section_id` = `s`.`article_section_id`) WHERE `s`.`article_id` = '" . (int)$article_id . "'");
		$this->db->query("DELETE `c` FROM `" . DB_PREFIX . "article_section_column` `c` INNER JOIN `" . DB_PREFIX . "article_section` `s` ON (`c`.`article_section_id` = `s`.`article_section_id`) WHERE `s`.`article_id` = '" . (int)$article_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_section` WHERE `article_id` = '" . (int)$article_id . "'");
	}

	private function deleteSectionsByLanguageId(int $language_id): void {
		$this->ensureSectionStorage();

		$this->db->query("DELETE `ap` FROM `" . DB_PREFIX . "article_product` `ap` INNER JOIN `" . DB_PREFIX . "article_section` `s` ON (`ap`.`article_section_id` = `s`.`article_section_id`) WHERE `s`.`language_id` = '" . (int)$language_id . "'");
		$this->db->query("DELETE `c` FROM `" . DB_PREFIX . "article_section_column` `c` INNER JOIN `" . DB_PREFIX . "article_section` `s` ON (`c`.`article_section_id` = `s`.`article_section_id`) WHERE `s`.`language_id` = '" . (int)$language_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "article_section` WHERE `language_id` = '" . (int)$language_id . "'");
	}

	/**
	 * Store the products selected inside one product section.
	 *
	 * @param array<string, mixed> $section
	 */
	private function saveSectionProducts(int $article_section_id, array $section): void {
		if (empty($section['product']) || !is_array($section['product'])) {
			return;
		}

		$seen = [];

		foreach ($section['product'] as $product_id) {
			$product_id = (int)$product_id;

			if ($product_id < 1 || isset($seen[$product_id])) {
				continue;
			}

			$seen[$product_id] = true;

			$query = $this->db->query("SELECT `product_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . (int)$product_id . "'");

			if ($query->num_rows) {
				$this->db->query("INSERT INTO `" . DB_PREFIX . "article_product` SET `article_section_id` = '" . (int)$article_section_id . "', `product_id` = '" . (int)$product_id . "'");
			}
		}
	}
}
