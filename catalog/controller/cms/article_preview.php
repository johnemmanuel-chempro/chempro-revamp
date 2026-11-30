<?php
namespace Opencart\Catalog\Controller\Cms;
/**
 * Storefront preview of an article, including unpublished and unsaved editor content.
 */
class ArticlePreview extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		if (empty($this->request->get['language'])) {
			$this->request->get['language'] = (string)$this->config->get('config_language');
		}

		$this->load->language('cms/blog');
		$this->load->language('cms/article_preview');

		$language_id = (int)($this->request->get['language_id'] ?? 0);
		$descriptions = (isset($this->request->post['article_description']) && is_array($this->request->post['article_description'])) ? $this->request->post['article_description'] : [];
		$posted_sections = (isset($this->request->post['article_section']) && is_array($this->request->post['article_section'])) ? $this->request->post['article_section'] : [];

		if ((!$language_id || !isset($descriptions[$language_id])) && isset($descriptions[(int)$this->config->get('config_language_id')])) {
			$language_id = (int)$this->config->get('config_language_id');
		}

		if ((!$language_id || !isset($descriptions[$language_id])) && $descriptions) {
			$language_id = (int)array_key_first($descriptions);
		}

		$description = (isset($descriptions[$language_id]) && is_array($descriptions[$language_id])) ? $descriptions[$language_id] : [];
		$sections = (isset($posted_sections[$language_id]) && is_array($posted_sections[$language_id])) ? $posted_sections[$language_id] : [];

		$name = (isset($description['name']) && is_scalar($description['name'])) ? (string)$description['name'] : '';
		$body = (isset($description['description']) && is_scalar($description['description'])) ? html_entity_decode((string)$description['description'], ENT_QUOTES, 'UTF-8') : '';

		$this->document->setTitle($name !== '' ? $name : $this->language->get('text_blog'));

		$data['text_preview_notice'] = $this->language->get('text_preview_notice');
		$data['text_preview_empty'] = $this->language->get('text_preview_empty');
		$data['text_preview_no_products'] = $this->language->get('text_preview_no_products');
		$data['heading_title'] = $name !== '' ? $name : $this->language->get('text_blog');
		$data['description'] = $body;
		$data['banner'] = $this->previewImage(isset($description['banner']) ? (string)$description['banner'] : '', 1920, 350);
		$data['mobile_banner'] = $this->previewImage(isset($description['mobile_banner']) ? (string)$description['mobile_banner'] : '', 1080, 1080);
		$data['banner_width'] = 1920;
		$data['banner_height'] = 350;
		$data['author'] = $this->previewAuthor((int)($this->request->post['author_id'] ?? 0));
		$data['show_author'] = !empty($this->request->post['show_author']);
		$data['date_added'] = $this->previewDate((int)($this->request->post['article_id'] ?? 0));
		$data['sections'] = $this->previewSections($sections);
		$data['reading_time'] = $this->readingMinutes($body, $data['sections']);
		$data['article_css'] = $this->articleCss((string)($this->request->post['article_css'] ?? ''));
		$data['text_related'] = $this->language->get('text_related');
		$data['related_articles'] = $this->previewRelated(isset($this->request->post['article_related']) && is_array($this->request->post['article_related']) ? $this->request->post['article_related'] : [], (int)($this->request->post['article_id'] ?? 0));
		$data['has_content'] = ($body !== '' || $data['sections'] || $name !== '');
		$data['config_language'] = (string)$this->config->get('config_language');

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_blog'),
			'href' => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language'))
		];

		if ($name !== '') {
			$data['breadcrumbs'][] = [
				'text' => $name,
				'href' => $this->url->link('cms/article_preview', 'language=' . $this->config->get('config_language'))
			];
		}

		$data['header'] = $this->load->controller('common/header');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('cms/article_preview', $data));
	}

	/**
	 * @param array<int|string, mixed> $sections
	 *
	 * @return list<array<string, mixed>>
	 */
	private function previewSections(array $sections): array {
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

			$section_name = (isset($section['name']) && is_scalar($section['name'])) ? (string)$section['name'] : '';
			$css = (isset($section['css']) && is_scalar($section['css'])) ? (string)$section['css'] : '';
			$columns = [];

			if ($section_type === 'content') {
				$posted_columns = (isset($section['column']) && is_array($section['column'])) ? $section['column'] : [];

				for ($column_no = 1; $column_no <= $column_count; $column_no++) {
					$column = (isset($posted_columns[$column_no]) && is_array($posted_columns[$column_no])) ? $posted_columns[$column_no] : [];
					$columns[] = [
						'content' => (isset($column['content']) && is_scalar($column['content'])) ? html_entity_decode((string)$column['content'], ENT_QUOTES, 'UTF-8') : ''
					];
				}
			}

			$models = [];

			if ($section_type === 'product' && !empty($section['product']) && is_array($section['product'])) {
				$this->load->model('catalog/product');
				$seen = [];

				foreach ($section['product'] as $product_id) {
					if (is_array($product_id)) {
						$product_id = (int)($product_id['product_id'] ?? 0);
					} else {
						$product_id = (int)$product_id;
					}

					if ($product_id < 1 || isset($seen[$product_id])) {
						continue;
					}

					$seen[$product_id] = true;
					$product = $this->model_catalog_product->getProduct($product_id);

					if (!empty($product['model'])) {
						$models[] = (string)$product['model'];
					}
				}
			}

			$prepared[] = [
				'section_type'   => $section_type,
				'column_count'   => $column_count,
				'name'           => $section_name,
				'css'            => $css,
				'sort_order'     => (int)($section['sort_order'] ?? 0),
				'position'       => $position,
				'columns'        => $columns,
				'product_models' => implode(',', $models)
			];

			$position++;
		}

		usort($prepared, function (array $left, array $right): int {
			$order = $left['sort_order'] <=> $right['sort_order'];

			return $order !== 0 ? $order : ($left['position'] <=> $right['position']);
		});

		foreach ($prepared as $index => $section) {
			$prepared[$index]['css'] = $this->previewCss((string)$section['css'], $index + 1);
		}

		return $prepared;
	}

	/**
	 * @param list<array<string, mixed>> $sections
	 */
	private function readingMinutes(string $html, array $sections): int {
		foreach ($sections as $section) {
			if (($section['section_type'] ?? '') === 'product') {
				continue;
			}

			foreach ($section['columns'] ?? [] as $column) {
				if (is_array($column)) {
					$html .= ' ' . (string)($column['content'] ?? '');
				}
			}
		}

		$html = html_entity_decode($html, ENT_QUOTES, 'UTF-8');
		$html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
		$text = trim(strip_tags($html));
		$words = $text === '' ? 0 : str_word_count($text);

		if ($words < 1) {
			return 0;
		}

		return (int)max(1, (int)ceil($words / 200));
	}

	private function articleCss(string $css): string {
		$css = trim(html_entity_decode($css, ENT_QUOTES, 'UTF-8'));
		$css = preg_replace('#</?style[^>]*>#i', '', $css) ?? '';
		$css = str_ireplace(['</', '<?', '<script'], '', $css);
		$css = trim($css);

		if ($css === '' || str_contains($css, '{') || str_contains($css, '}')) {
			return '';
		}

		return '#article-content {' . $css . '}';
	}

	private function previewCss(string $css, int $index): string {
		$css = trim(html_entity_decode($css, ENT_QUOTES, 'UTF-8'));
		$css = preg_replace('#</?style[^>]*>#i', '', $css) ?? '';
		$css = str_ireplace(['</', '<?', '<script'], '', $css);
		$css = trim($css);

		if ($css === '') {
			return '';
		}

		if (!str_contains($css, '{')) {
			return '#article-preview-section-' . $index . ' {' . $css . '}';
		}

		return $css;
	}

	private function previewAuthor(int $author_id): string {
		if ($author_id < 1) {
			return '';
		}

		$query = $this->db->query("SELECT `name` FROM `" . DB_PREFIX . "cms_author` WHERE `cms_author_id` = '" . (int)$author_id . "'");

		return $query->num_rows ? (string)$query->row['name'] : '';
	}

	private function previewDate(int $article_id): string {
		$timestamp = time();

		if ($article_id > 0) {
			$query = $this->db->query("SELECT `date_added` FROM `" . DB_PREFIX . "article` WHERE `article_id` = '" . (int)$article_id . "'");

			if ($query->num_rows && !empty($query->row['date_added'])) {
				$timestamp = strtotime((string)$query->row['date_added']) ?: time();
			}
		}

		return date($this->language->get('date_format_short'), $timestamp);
	}

	/**
	 * Related articles currently selected in the editor, including unsaved choices.
	 *
	 * @param array<int|string, mixed> $related_ids
	 *
	 * @return list<array<string, mixed>>
	 */
	private function previewRelated(array $related_ids, int $article_id): array {
		$ordered_ids = [];

		foreach ($related_ids as $related_id) {
			$related_id = (int)$related_id;

			if ($related_id < 1 || $related_id === $article_id || isset($ordered_ids[$related_id])) {
				continue;
			}

			$ordered_ids[$related_id] = true;
		}

		if (!$ordered_ids) {
			return [];
		}

		try {
			$query = $this->db->query("SELECT `a`.`article_id`, `a`.`date_added`, `ad`.`name`, `ad`.`image` FROM `" . DB_PREFIX . "article` `a` INNER JOIN `" . DB_PREFIX . "article_description` `ad` ON (`a`.`article_id` = `ad`.`article_id`) INNER JOIN `" . DB_PREFIX . "article_to_store` `a2s` ON (`a`.`article_id` = `a2s`.`article_id`) WHERE `a`.`article_id` IN (" . implode(',', array_map('intval', array_keys($ordered_ids))) . ") AND `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `a2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `a`.`status` = '1' AND (`a`.`start_date` IS NULL OR `a`.`start_date` <= NOW()) AND (`a`.`end_date` IS NULL OR `a`.`end_date` >= NOW())");
		} catch (\Exception $e) {
			return [];
		}

		$by_id = [];

		foreach ($query->rows as $result) {
			$by_id[(int)$result['article_id']] = $result;
		}

		$this->load->model('tool/image');

		$width = (int)$this->config->get('config_image_article_width');
		$height = (int)$this->config->get('config_image_article_height');

		if ($width < 1) {
			$width = 400;
		}

		if ($height < 1) {
			$height = 300;
		}

		$format = (string)$this->language->get('date_format_short');

		if ($format === '' || $format === 'date_format_short') {
			$format = 'd/m/Y';
		}

		$articles = [];

		foreach (array_keys($ordered_ids) as $related_id) {
			if (!isset($by_id[$related_id])) {
				continue;
			}

			$result = $by_id[$related_id];
			$image = '';
			$filename = html_entity_decode((string)($result['image'] ?? ''), ENT_QUOTES, 'UTF-8');

			if ($filename !== '' && is_file(DIR_IMAGE . $filename)) {
				try {
					$image = $this->model_tool_image->resize($filename, $width, $height);
				} catch (\Exception $e) {
					$image = '';
				}
			}

			$timestamp = !empty($result['date_added']) ? strtotime((string)$result['date_added']) : false;

			$articles[] = [
				'name'       => (string)($result['name'] ?? ''),
				'image'      => $image,
				'date_added' => $timestamp ? date($format, $timestamp) : '',
				'href'       => $this->url->link('cms/blog.info', 'language=' . $this->config->get('config_language') . '&article_id=' . $related_id)
			];
		}

		return $articles;
	}

	private function previewImage(string $filename, int $width, int $height): string {
		$filename = html_entity_decode($filename, ENT_QUOTES, 'UTF-8');

		if ($filename === '' || !is_file(DIR_IMAGE . $filename)) {
			return '';
		}

		$this->load->model('tool/image');

		return $this->model_tool_image->resize($filename, $width, $height);
	}
}
