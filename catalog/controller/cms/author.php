<?php
namespace Opencart\Catalog\Controller\Cms;
/**
 * Author profile: articles by cms_author_id.
 *
 * Route: index.php?route=cms/author&cms_author_id=1
 */
class Author extends \Opencart\System\Engine\Controller {
	public function index(): ?\Opencart\System\Engine\Action {
		$this->load->language('cms/author');

		if (isset($this->request->get['cms_author_id'])) {
			$author_id = (int)$this->request->get['cms_author_id'];
		} elseif (isset($this->request->get['id'])) {
			$author_id = (int)$this->request->get['id'];
		} else {
			$author_id = 0;
		}

		if ($author_id < 1) {
			return new \Opencart\System\Engine\Action('error/not_found');
		}

		$this->load->model('cms/author');

		$author_info = $this->model_cms_author->getAuthor($author_id);

		if (!$author_info) {
			return new \Opencart\System\Engine\Action('error/not_found');
		}

		$lang = 'language=' . $this->config->get('config_language');

		$this->document->setTitle(sprintf($this->language->get('text_meta_title'), $author_info['name']));
		$this->document->setDescription(sprintf($this->language->get('text_meta_description'), $author_info['name']));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', $lang)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_blog'),
			'href' => $this->url->link('cms/blog', $lang)
		];

		$data['breadcrumbs'][] = [
			'text' => $author_info['name'],
			'href' => $this->url->link('cms/author', $lang . '&cms_author_id=' . $author_id)
		];

		$data['heading_title'] = sprintf($this->language->get('heading_title'), $author_info['name']);
		$data['author_name'] = $author_info['name'];
		$this->load->model('tool/image');
		
		if (!empty($author_info['image']) && is_file(DIR_IMAGE . html_entity_decode($author_info['image'], ENT_QUOTES, 'UTF-8'))) {
			$data['image'] = $this->model_tool_image->resize($author_info['image'], 360, 400);
		} else {
			$data['image'] = '';
		}

		$data['description'] = html_entity_decode($author_info['description'], ENT_QUOTES, 'UTF-8');

		if (isset($this->request->get['page'])) {
			$page = max(1, (int)$this->request->get['page']);
		} else {
			$page = 1;
		}

		$limit = 12;

		$this->load->model('cms/article');
		$this->load->model('tool/image');

		$filter_data = [
			'filter_author_id' => $author_id,
			'sort'             => 'date_added',
			'order'            => 'DESC',
			'start'            => ($page - 1) * $limit,
			'limit'            => $limit
		];

		$results = $this->model_cms_article->getArticles($filter_data);

		$data['articles'] = [];

		$url = '&cms_author_id=' . $author_id;

		foreach ($results as $result) {
			$description = $this->articleListingText($result);

			if (!empty($result['image']) && is_file(DIR_IMAGE . html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'))) {
				$image = $this->model_tool_image->resize($result['image'], $this->config->get('config_image_article_width'), $this->config->get('config_image_article_height'));
			} else {
				$image = '';
			}

			$date_added = '';

			if (!empty($result['date_added'])) {
				$timestamp = strtotime($result['date_added']);

				if ($timestamp !== false) {
					$date_added = date('Y-m-d H:i:s', $timestamp);
				}
			}

			$data['articles'][] = [
				'description' => $description,
				'image'       => $image,
				'date_added'  => $date_added,
				'href'        => $this->url->link('cms/blog.info', $lang . '&article_id=' . (int)$result['article_id'])
			] + $result;
		}

		$total_filter = [
			'filter_author_id' => $author_id
		];

		$article_total = $this->model_cms_article->getTotalArticles($total_filter);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $article_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('cms/author', $lang . $url . '&page={page}')
		]);

		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('cms/author', $data));

		return null;
	}

	/**
	 * @param array<string, mixed> $article_row
	 */
	private function articleListingText(array $article_row): string {
		$max = (int)$this->config->get('config_article_description_length');

		if ($max < 1) {
			$max = 300;
		}

		$text = '';

		if (!empty($article_row['excerpt'])) {
			$text = trim(strip_tags(html_entity_decode((string)$article_row['excerpt'], ENT_QUOTES, 'UTF-8')));
		}

		if ($text === '') {
			$text = trim(strip_tags(html_entity_decode((string)($article_row['description'] ?? ''), ENT_QUOTES, 'UTF-8')));
		}

		if (oc_strlen($text) > $max) {
			$text = oc_substr($text, 0, $max) . '..';
		}

		return $text;
	}
}
