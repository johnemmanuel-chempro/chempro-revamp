<?php
namespace Opencart\Catalog\Controller\Cms;
/**
 * Class Blog
 *
 * @package Opencart\Catalog\Controller\Cms
 */
class Blog extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		if (isset($this->request->get['article_id']) && (int)$this->request->get['article_id']) {
			$this->load->language('cms/blog_info');
			$this->load->model('cms/article');
			$article_id = (int)$this->request->get['article_id'];
			$article = $this->model_cms_article->getArticle($article_id);
			if ($article) {
				// Set meta data if available
				if (!empty($article['meta_title'])) {
					$this->document->setTitle($article['meta_title']);
				} else {
					$this->document->setTitle($article['name']);
				}
				if (!empty($article['meta_description'])) {
					$this->document->setDescription($article['meta_description']);
				}
				if (!empty($article['meta_keyword'])) {
					$this->document->setKeywords($article['meta_keyword']);
				}
				$data['heading_title'] = $article['name'];
				$data['description'] = html_entity_decode($article['description'], ENT_QUOTES, 'UTF-8');
				$data['article_css'] = $this->articleContentCss((string)($article['css'] ?? ''));
				$data['sections'] = $this->articleSections($article_id);
				$this->load->language('cms/blog');
				$data['related_articles'] = $this->relatedArticles($article_id);
				$data['text_related'] = $this->language->get('text_related');
				$data['author'] = (string)($article['author'] ?? '');
				$data['show_author'] = !empty($article['show_author']);
				$added = !empty($article['date_added']) ? strtotime((string)$article['date_added']) : false;
				$date_format = (string)$this->language->get('date_format_short');

				if ($date_format === '' || $date_format === 'date_format_short') {
					$date_format = 'd/m/Y';
				}

				$data['date_added'] = $added ? date($date_format, $added) : '';
				$data['reading_time'] = $this->readingMinutes((string)$data['description'], $data['sections']);
				$data['image'] = !empty($article['image']) ? 'image/' . ltrim($article['image'], '/') : '';
				$data['tags'] = [];
				if (!empty($article['tag'])) {
					$tags = explode(',', $article['tag']);
					foreach ($tags as $tag) {
						$data['tags'][] = [
							'tag' => trim($tag),
							'href' => $this->url->link('cms/blog', 'tags[]=' . urlencode(trim($tag)))
						];
					}
				}
			} else {
				$data['heading_title'] = 'Article Not Found';
				$data['description'] = '';
				$data['article_css'] = '';
				$data['sections'] = [];
				$data['related_articles'] = [];
				$data['text_related'] = '';
				$data['date_added'] = '';
				$data['image'] = '';
				$data['tags'] = [];
			}

					// Handle comment POST
					$data['comment_success'] = '';
					$data['comment_error'] = '';
					$data['post'] = [];
					if ($this->request->server['REQUEST_METHOD'] === 'POST') {
						$author = isset($this->request->post['author']) ? trim($this->request->post['author']) : '';
						$email = isset($this->request->post['email']) ? trim($this->request->post['email']) : '';
						$comment = isset($this->request->post['comment']) ? trim($this->request->post['comment']) : '';
						$data['post'] = [
							'author' => $author,
							'email' => $email,
							'comment' => $comment
						];
						if ($author && $email && $comment) {
							// Save comment (implement this in your model)
							$this->load->model('cms/article');
							$save = $this->model_cms_article->addComment($article_id, [
								'author'    => $author,
								'email'     => $email,
								'comment'   => $comment,
								'parent_id' => 0, // top-level comment
								'status'    => 1  // published by default
							]);
							if ($save) {
								$data['comment_success'] = 'Your comment was posted.';
								$data['post'] = [];
							} else {
								$data['comment_error'] = 'Failed to save comment.';
							}
						} else {
							$data['comment_error'] = 'Please fill in all fields.';
						}
					}
					// Get comments for this article
					$this->load->model('cms/article');
					$comments_raw = $this->model_cms_article->getComments($article_id, [
						'parent_id' => 0,
						'sort'      => 'date_added',
						'order'     => 'DESC'
					]);
					$data['comments'] = [];
					foreach ($comments_raw as $c) {
						$comment_time = !empty($c['date_added']) ? strtotime((string)$c['date_added']) : false;
						$data['comments'][] = [
							'author' => $c['author'],
							'text'   => nl2br($c['comment']),
							'date'   => $comment_time ? date('d/m/Y', $comment_time) : '',
							'time'   => $comment_time ? date('H:i', $comment_time) : '',
							'avatar' => '/image/catalog/comment-avatar.png',
						];
					}

					$data['content_top'] = $this->load->controller('common/content_top');
					$data['content_bottom'] = $this->load->controller('common/content_bottom');
					$data['footer'] = $this->load->controller('common/footer');
					$data['header'] = $this->load->controller('common/header');
					$this->response->setOutput($this->load->view('cms/blog_info', $data));
					return;
				}
		$this->load->language('cms/blog');

		if (isset($this->request->get['search'])) {
			$filter_search = (string)$this->request->get['search'];
		} else {
			$filter_search = '';
		}

		// Handle tags as array
		$filter_tags = [];
		if (isset($this->request->get['tags']) && is_array($this->request->get['tags'])) {
			$filter_tags = array_map('trim', $this->request->get['tags']);
			$filter_tags = array_filter($filter_tags); // Remove empty values
		} elseif (isset($this->request->get['tag'])) {
			// Backward compatibility with singular tag
			$filter_tags = [(string)$this->request->get['tag']];
		}

		// Handle topics as array
		$filter_topic_ids = [];
		if (isset($this->request->get['topics']) && is_array($this->request->get['topics'])) {
			$filter_topic_ids = array_map('intval', $this->request->get['topics']);
			$filter_topic_ids = array_filter($filter_topic_ids); // Remove zeros
		} elseif (isset($this->request->get['topic_id'])) {
			// Backward compatibility with singular topic_id
			$filter_topic_id = (int)$this->request->get['topic_id'];
			if ($filter_topic_id > 0) {
				$filter_topic_ids = [$filter_topic_id];
			}
		}
		
		// For backward compatibility, set singular values
		$filter_tag = !empty($filter_tags) ? $filter_tags[0] : '';
		$filter_topic_id = !empty($filter_topic_ids) ? $filter_topic_ids[0] : 0;

		if (isset($this->request->get['author'])) {
			$filter_author = (string)$this->request->get['author'];
		} else {
			$filter_author = '';
		}

		if (isset($this->request->get['sort'])) {
			$sort = (string)$this->request->get['sort'];
		} else {
			$sort = 'date_added';
		}

		if (isset($this->request->get['order'])) {
			$order = (string)$this->request->get['order'];
		} else {
			$order = 'DESC';
		}

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_blog'),
			'href' => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . $url)
		];

		// Topic
		$this->load->model('cms/topic');

		$topic_info = $this->model_cms_topic->getTopic($filter_topic_id);

		if ($topic_info) {
			$url = '';

			if (isset($this->request->get['search'])) {
				$url .= '&search=' . $this->request->get['search'];
			}

			if (isset($this->request->get['tag'])) {
				$url .= '&tag=' . $this->request->get['tag'];
			}

			if (isset($this->request->get['topic_id'])) {
				$url .= '&topic_id=' . $this->request->get['topic_id'];
			}

			if (isset($this->request->get['author'])) {
				$url .= '&author=' . $this->request->get['author'];
			}

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}

			$data['breadcrumbs'][] = [
				'text' => $topic_info['name'],
				'href' => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . $url)
			];
		}

		if ($topic_info) {
			$this->document->setTitle($topic_info['meta_title']);
			$this->document->setDescription($topic_info['meta_description']);
			$this->document->setKeywords($topic_info['meta_keyword']);

			$data['heading_title'] = $topic_info['name'];
		} else {
			$this->document->setTitle($this->language->get('heading_title'));

			$data['heading_title'] = $this->language->get('heading_title');
		}

		if ($topic_info) {
			$data['description'] = html_entity_decode($topic_info['description'], ENT_QUOTES, 'UTF-8');
		} else {
			$this->document->setDescription($this->language->get('meta_description'));
			$data['description'] = '';
		}

		// Image
		$this->load->model('tool/image');

		if (!empty($topic_info['image']) && is_file(DIR_IMAGE . html_entity_decode($topic_info['image'], ENT_QUOTES, 'UTF-8'))) {
			$data['image'] = $this->model_tool_image->resize($topic_info['image'], $this->config->get('config_image_topic_width'), $this->config->get('config_image_topic_height'));
		} else {
			$data['image'] = '';
		}

		$limit = 12; 

		// Article
		$data['articles'] = [];

		$filter_data = [
			'filter_search'   => $filter_search,
			'filter_topic_id' => $filter_topic_id,
			'filter_topic_ids' => $filter_topic_ids,
			'filter_author'   => $filter_author,
			'filter_tag'      => $filter_tag,
			'tags'            => $filter_tags,
			'sort'            => $sort,
			'order'           => $order,
			'start'           => ($page - 1) * $limit,
			'limit'           => $limit
		];

		$this->load->model('cms/article');

		$results = $this->model_cms_article->getArticles($filter_data);

		// build URL for article links without the page parameter
		$article_url = preg_replace('/&page=\d+/', '', $url);

		foreach ($results as $result) {
			$description = $this->articleListingText($result);
			if ($result['image'] && is_file(DIR_IMAGE . html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'))) {
				$image = $this->model_tool_image->resize($result['image'], $this->config->get('config_image_article_width'), $this->config->get('config_image_article_height'));
			} else {
				$image = '';
			}
			// Ensure date_added is in a format Twig can parse
			$date_added = '';
			if (!empty($result['date_added'])) {
				$timestamp = strtotime($result['date_added']);
				if ($timestamp !== false) {
					$date_added = date('Y-m-d H:i:s', $timestamp);
				}
			}
			$data['articles'][] = [
				'description'   => $description,
				'image'         => $image,
				'filter_author' => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&author=' . $result['author'] . $article_url),
				'comment_total' => $this->model_cms_article->getTotalComments($result['article_id'], ['parent_id' => 0]),
				'date_added'    => $date_added,
				'href'          => $this->url->link('cms/blog.info', 'language=' . $this->config->get('config_language') . '&article_id=' . $result['article_id'] . $article_url)
			] + $result;
		}

		$url = '';

		if (isset($this->request->get['search'])) {
			$url .= '&search=' . $this->request->get['search'];
		}

		// Handle tags array in URL
		if (!empty($filter_tags)) {
			foreach ($filter_tags as $tag) {
				$url .= '&tags[]=' . urlencode($tag);
			}
		} elseif (isset($this->request->get['tag'])) {
			$url .= '&tag=' . urlencode($this->request->get['tag']);
		}

		// Handle topics array in URL
		if (!empty($filter_topic_ids)) {
			foreach ($filter_topic_ids as $topic_id) {
				$url .= '&topics[]=' . (int)$topic_id;
			}
		} elseif (isset($this->request->get['topic_id'])) {
			$url .= '&topic_id=' . (int)$this->request->get['topic_id'];
		}

		if (isset($this->request->get['author'])) {
			$url .= '&author=' . (string)$this->request->get['author'];
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		// Remove 'start' and 'limit' from filter_data for total count
		$total_filter_data = $filter_data;
		unset($total_filter_data['start'], $total_filter_data['limit']);
		$article_total = $this->model_cms_article->getTotalArticles($total_filter_data);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $article_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($article_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($article_total - $limit)) ? $article_total : ((($page - 1) * $limit) + $limit), $article_total, ceil($article_total / $limit));

		$data['search'] = $filter_search;
		$data['topic_id'] = $filter_topic_id;

		$data['topics'] = $this->model_cms_topic->getTopics();
		
		// Get all unique tags from articles for filter dropdown
		$this->load->model('cms/article');
		$all_articles = $this->model_cms_article->getArticles([]);
		$all_tags = [];
		foreach ($all_articles as $article) {
			if (!empty($article['tag'])) {
				$tags = explode(',', $article['tag']);
				foreach ($tags as $tag) {
					$tag = trim($tag);
					if (!empty($tag) && !isset($all_tags[$tag])) {
						$all_tags[$tag] = 0;
					}
					if (!empty($tag)) {
						$all_tags[$tag]++;
					}
				}
			}
		}
		ksort($all_tags);
		$data['tags'] = [];
		foreach ($all_tags as $tag_name => $count) {
			$data['tags'][] = [
				'name' => $tag_name,
				'count' => $count
			];
		}
		
		// Set selected tags and topics for template
		$data['tag_selected'] = $filter_tags;
		$data['topic_selected'] = $filter_topic_ids;

		$url = '';

		if (isset($this->request->get['search'])) {
			$url .= '&search=' . $this->request->get['search'];
		}

		// Handle tags array in URL
		if (!empty($filter_tags)) {
			foreach ($filter_tags as $tag) {
				$url .= '&tags[]=' . urlencode($tag);
			}
		} elseif (isset($this->request->get['tag'])) {
			$url .= '&tag=' . urlencode($this->request->get['tag']);
		}

		// Handle topics array in URL
		if (!empty($filter_topic_ids)) {
			foreach ($filter_topic_ids as $topic_id) {
				$url .= '&topics[]=' . (int)$topic_id;
			}
		} elseif (isset($this->request->get['topic_id'])) {
			$url .= '&topic_id=' . (int)$this->request->get['topic_id'];
		}

		if (isset($this->request->get['author'])) {
			$url .= '&author=' . (string)$this->request->get['author'];
		}

		$data['sorts'] = [];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_date_added_asc'),
			'value' => 'date_added-ASC',
			'href'  => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&sort=date_added&order=ASC' . $url)
		];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_date_added_desc'),
			'value' => 'date_added-DESC',
			'href'  => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&sort=date_added&order=DESC' . $url)
		];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_rating_asc'),
			'value' => 'rating-ASC',
			'href'  => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&sort=rating&order=ASC' . $url)
		];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_rating_desc'),
			'value' => 'rating-DESC',
			'href'  => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&sort=rating&order=DESC' . $url)
		];

		$data['sort'] = $sort;
		$data['order'] = $order;

		// https://developers.google.com/search/blog/2011/09/pagination-with-relnext-and-relprev
		if ($page == 1) {
			$this->document->addLink($this->url->link('cms/blog', 'language=' . $this->config->get('config_language')), 'canonical');
		} else {
			$this->document->addLink($this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&page=' . $page), 'canonical');
		}

		if ($page > 1) {
			$this->document->addLink($this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . (($page - 2) ? '&page=' . ($page - 1) : '')), 'prev');
		}

		if (ceil($article_total / $limit) > $page) {
			$this->document->addLink($this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&page=' . ($page + 1)), 'next');
		}

		$data['language'] = $this->config->get('config_language');

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('cms/blog', $data));
	}

	/**
	 * Info
	 *
	 * @return \Opencart\System\Engine\Action|null
	 */
	public function info(): ?\Opencart\System\Engine\Action {
		$this->session->data['comment_token'] = oc_token(32);

		$this->load->language('cms/blog');

		if (isset($this->request->get['article_id'])) {
			$article_id = (int)$this->request->get['article_id'];
		} else {
			$article_id = 0;
		}

		if (isset($this->request->get['topic_id'])) {
			$topic_id = (int)$this->request->get['topic_id'];
		} else {
			$topic_id = 0;
		}

		// Article
		$this->load->model('cms/article');

		$article_info = $this->model_cms_article->getArticle($article_id);

		if ($article_info) {
			$this->document->setTitle($article_info['meta_title']);
			$this->document->setDescription($article_info['meta_description']);
			$this->document->setKeywords($article_info['meta_keyword']);

			$data['breadcrumbs'] = [];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
			];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_blog'),
				'href' => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language'))
			];

			$url = '';

			if (isset($this->request->get['search'])) {
				$url .= '&search=' . $this->request->get['search'];
			}

			if (isset($this->request->get['tag'])) {
				$url .= '&tag=' . $this->request->get['tag'];
			}

			if (isset($this->request->get['topic_id'])) {
				$url .= '&topic_id=' . $this->request->get['topic_id'];
			}

		if (isset($this->request->get['author'])) {
			$url .= '&author=' . $this->request->get['author'];
		}

			// Topic
			$this->load->model('cms/topic');

			$topic_info = $this->model_cms_topic->getTopic($topic_id);

			if ($topic_info) {
				$data['breadcrumbs'][] = [
					'text' => $topic_info['name'],
					'href' => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . $url)
				];
			}

			$data['breadcrumbs'][] = [
				'text' => $article_info['name'],
				'href' => $this->url->link('cms/blog.info', 'language=' . $this->config->get('config_language') . '&article_id=' . $article_id . $url)
			];

			$data['heading_title'] = $article_info['name'];

			// Image
			$this->load->model('tool/image');

			if (!empty($article_info['image']) && is_file(DIR_IMAGE . html_entity_decode($article_info['image'], ENT_QUOTES, 'UTF-8'))) {
				$data['image'] = $this->model_tool_image->resize($article_info['image'], $this->config->get('config_image_article_width'), $this->config->get('config_image_article_height'));
			} else {
				$data['image'] = '';
			}

			$data['banner_width'] = 1920;
			$data['banner_height'] = 350;
			$data['mobile_banner_width'] = 1080;
			$data['mobile_banner_height'] = 1080;

			if (!empty($article_info['banner']) && is_file(DIR_IMAGE . html_entity_decode($article_info['banner'], ENT_QUOTES, 'UTF-8'))) {
				$data['banner'] = $this->model_tool_image->resize($article_info['banner'], $data['banner_width'], $data['banner_height']);
			} else {
				$data['banner'] = '';
			}

			if (!empty($article_info['mobile_banner']) && is_file(DIR_IMAGE . html_entity_decode($article_info['mobile_banner'], ENT_QUOTES, 'UTF-8'))) {
				$data['mobile_banner'] = $this->model_tool_image->resize($article_info['mobile_banner'], $data['mobile_banner_width'], $data['mobile_banner_height']);
			} else {
				$data['mobile_banner'] = '';
			}

			$data['description'] = html_entity_decode($article_info['description'], ENT_QUOTES, 'UTF-8');
			$data['article_css'] = $this->articleContentCss((string)($article_info['css'] ?? ''));
			$data['sections'] = $this->articleSections($article_id);
			$data['related_articles'] = $this->relatedArticles($article_id);
			$data['text_related'] = $this->language->get('text_related');
			$data['author'] = (string)($article_info['author'] ?? '');
			$data['show_author'] = !empty($article_info['show_author']);
			$data['filter_author'] = $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&author=' . $data['author']);
			$added = !empty($article_info['date_added']) ? strtotime((string)$article_info['date_added']) : false;
			$date_format = (string)$this->language->get('date_format_short');

			if ($date_format === '' || $date_format === 'date_format_short') {
				$date_format = 'd/m/Y';
			}

			$data['date_added'] = $added ? date($date_format, $added) : '';
			$data['reading_time'] = $this->readingMinutes((string)$data['description'], $data['sections']);

			$data['tags'] = [];

			if ($article_info['tag']) {
				$tags = explode(',', trim($article_info['tag'], ','));

				foreach ($tags as $tag) {
					$data['tags'][] = [
						'tag'  => trim($tag),
						'href' => $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . '&tag=' . trim($tag))
					];
				}
			}


					// Handle comment form POST
					$data['comment_error'] = '';
					$data['comment_success'] = '';
					if ($this->request->server['REQUEST_METHOD'] == 'POST' && isset($this->request->post['comment'])) {
						$author = trim($this->request->post['author'] ?? '');
						$email = trim($this->request->post['email'] ?? '');
						$comment = trim($this->request->post['comment'] ?? '');
						// Basic validation
						if (oc_strlen($author) < 3 || oc_strlen($author) > 25) {
							$data['comment_error'] = 'Name must be 3-25 characters.';
						} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
							$data['comment_error'] = 'Invalid email address.';
						} elseif (oc_strlen($comment) < 10 || oc_strlen($comment) > 1000) {
							$data['comment_error'] = 'Comment must be 10-1000 characters.';
						} else {
							$comment_data = [
								'parent_id' => 0,
								'author'    => $author,
								'comment'   => $comment,
								'status'    => 1 // auto-approve, or set to 0 for moderation
							];
							$this->model_cms_article->addComment($article_id, $comment_data);
							$data['comment_success'] = 'Thank you for your comment!';
							// Clear POST to prevent resubmission
							$this->request->post = [];
						}
					}

					// Load comments for this article
					$comments = $this->model_cms_article->getComments($article_id, ['parent_id' => 0, 'sort' => 'date_added', 'order' => 'DESC']);
					$data['comments'] = [];
					foreach ($comments as $c) {
						$comment_time = !empty($c['date_added']) ? strtotime((string)$c['date_added']) : false;
						$data['comments'][] = [
							'author' => $c['author'],
							'date'   => $comment_time ? date('l F j', $comment_time) : '',
							'time'   => $comment_time ? date('H:i', $comment_time) : '',
							'text'   => nl2br($c['comment']),
							'avatar' => '/image/catalog/comment-avatar.png', // Placeholder, can be improved
						];
					}
					$data['comment_total'] = count($data['comments']);
					
			$data['author_link'] = '';
			$data['cms_author_excerpt'] = '';
			$data['author_image'] = '';

			if (!empty($article_info['author_id'])) {
				$this->load->model('cms/author');

				$data['cms_author_excerpt'] = $article_info['cms_author_excerpt'] ?? '';
				$author_image = html_entity_decode((string)($article_info['author_image'] ?? ''), ENT_QUOTES, 'UTF-8');

				if ($author_image !== '' && is_file(DIR_IMAGE . $author_image)) {
					try {
						$data['author_image'] = $this->model_tool_image->resize($author_image, 150, 150);
					} catch (\Exception $e) {
						$data['author_image'] = '';
					}
				}
				
				if ($this->model_cms_author->getAuthor((int)$article_info['author_id'])) {
					$data['author_link'] = $this->url->link('cms/author', 'language=' . $this->config->get('config_language') . '&cms_author_id=' . (int)$article_info['author_id']);
				}
			}

			$data['continue'] = $this->url->link('cms/blog', 'language=' . $this->config->get('config_language') . $url);

			$data['column_left'] = $this->load->controller('common/column_left');
			$data['column_right'] = $this->load->controller('common/column_right');
			$data['content_top'] = $this->load->controller('common/content_top');
			$data['content_bottom'] = $this->load->controller('common/content_bottom');
			$data['footer'] = $this->load->controller('common/footer');
			$data['header'] = $this->load->controller('common/header');
			
			$data['comment_token'] = $this->session->data['comment_token'] ?? '';
			$data['article_id'] = $article_id;

			if ($this->customer->isLogged()) {
				$data['customer'] = $this->customer->getFirstName() . ' ' . $this->customer->getLastName();
			} else {
				$data['customer'] = '';
			}

			$this->response->setOutput($this->load->view('cms/blog_info', $data));
		} else {
			return new \Opencart\System\Engine\Action('error/not_found');
		}

		return null;
	}

	/**
	 * Products (JSON)
	 *
	 * Route: cms/blog/products
	 */
	public function products(): void {
		$this->response->addHeader('Content-Type: application/json');

		$this->load->model('catalog/product');
		$this->load->model('tool/image');
		$data = [];

		$data['start'] = isset($this->request->post['start']) ? (int)$this->request->post['start'] : (isset($this->request->get['start']) ? (int)$this->request->get['start'] : 0);
		$data['limit'] = isset($this->request->post['limit']) ? (int)$this->request->post['limit'] : (isset($this->request->get['limit']) ? (int)$this->request->get['limit'] : 20);
		$data['sort'] = isset($this->request->post['sort']) ? $this->request->post['sort'] : (isset($this->request->get['sort']) ? $this->request->get['sort'] : 'p.sort_order');
		$data['order'] = isset($this->request->post['order']) ? $this->request->post['order'] : (isset($this->request->get['order']) ? $this->request->get['order'] : 'ASC');

		$models = [];
		if (isset($this->request->post['filter_product_models']) && is_array($this->request->post['filter_product_models'])) {
			$models = $this->request->post['filter_product_models'];
		} elseif (isset($this->request->get['filter_product_models']) && is_array($this->request->get['filter_product_models'])) {
			$models = $this->request->get['filter_product_models'];
		}

		if (!$models) {
			if (!empty($this->request->post['filter_product_models']) && is_string($this->request->post['filter_product_models'])) {
				$models = array_map('trim', explode(',', $this->request->post['filter_product_models']));
			} elseif (!empty($this->request->get['filter_product_models']) && is_string($this->request->get['filter_product_models'])) {
				$models = array_map('trim', explode(',', $this->request->get['filter_product_models']));
			}
		}

		if ($models) {
			$data['filter_product_models'] = $models;
		}

		// Use minimal fields fetcher
		if (!empty($data['filter_product_models'])) {
			$products = $this->model_catalog_product->getProductsBasicByModels($data['filter_product_models'], (int)$data['start'], (int)$data['limit']);
		} else {
			$products = [];
		}

		// Map to homepage-like pricing (format currency + tax, prefer special when available)
		$img_w = (int)$this->config->get('config_image_product_width');
		$img_h = (int)$this->config->get('config_image_product_height');
		if ($img_w < 1) {
			$img_w = 200;
		}
		if ($img_h < 1) {
			$img_h = 200;
		}

		$html_parts = [];
		$gtm_index = 0;

		foreach ($products as $p) {
			$result = $p;
			// Match catalog listing: effective price when customer group discount applies (no special)
			if (empty($result['special']) && isset($result['discount']) && $result['discount'] !== null && $result['discount'] !== '') {
				$result['price'] = (float)$result['discount'];
			}

			$saved_price = 0;
			$product_labels_det = [];
			$description = '';

			if ($result['image'] && is_file(DIR_IMAGE . html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'))) {
				$image = $result['image'];
			} else {
				$image = 'placeholder.png';
			}

			if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
				$price = $this->currency->format($this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$price = false;
			}

			if ((float)$result['special']) {
				$special = $this->currency->format($this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$special = false;
			}

			if ($this->config->get('config_tax')) {
				$tax = $this->currency->format((float)$result['special'] ? $result['special'] : $result['price'], $this->session->data['currency']);
			} else {
				$tax = false;
			}

			if (!empty($result['special'])) {
				$price_with_tax   = $this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax'));
				$retail_with_tax  = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$saved_price = $retail_with_tax - $price_with_tax;
			} else {
				$price_with_tax   = $this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$retail_with_tax  = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$saved_price = $retail_with_tax - $price_with_tax;
			}

			if ($saved_price > 0) {
				$saved_price = $this->currency->format($saved_price, $this->session->data['currency']);
			} else {
				$saved_price = 0;
			}

			$retail_row = [];
			if (($this->customer->isLogged() || !$this->config->get('config_customer_price')) && $result['retail_price'] > 0) {
				$retail_row['retail_price'] = $this->currency->format($this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$retail_row['retail_price'] = false;
			}

			$thumb_swap = false;
			if ($result['nicotine_vaping'] == 1 || $result['smoking_cessation_device'] == 1) {
				$thumb_swap = $this->model_tool_image->resize('quit.jpg', $this->config->get('config_image_thumb_width'), $this->config->get('config_image_thumb_height'));
			}

			$price_numeric = $this->tax->calculate((float)($result['special'] ?: $result['price']), $result['tax_class_id'], $this->config->get('config_tax'));
			$product_link_query = 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'];

			$product_data = [
				'description'        => $description,
				'thumb'              => $this->model_tool_image->resize($image, $img_w, $img_h),
				'price'              => $price,
				'special'            => $special,
				'product_labels_det' => $product_labels_det,
				'saved_price'        => $saved_price,
				'retail_price'       => $retail_row['retail_price'],
				'tax'                => $tax,
				'thumb_swap'         => $thumb_swap,
				'minimum'            => $result['minimum'] > 0 ? $result['minimum'] : 1,
				'href'               => $this->url->link('product/product', $product_link_query),
				'gtm_price_numeric'  => $price_numeric,
				'gtm_index'          => $gtm_index,
				'gtm_item_list_name' => 'Blog',
				'gtm_item_list_id'   => 'blog',
				'gtm_item_category'  => 'Blog',
			] + $result;

			$html_parts[] = '<div class="swiper-slide"><div class="pp-2">' . $this->load->controller('product/thumb', $product_data) . '</div></div>';
			$gtm_index++;
		}

		if ($html_parts) {
			$html = '<div class="swiper blog-product-swiper">'
				. '<div class="swiper-wrapper">' . implode('', $html_parts) . '</div>'
				. '<div class="swiper-button-next"></div>'
				. '<div class="swiper-button-prev"></div>'
				. '<div class="swiper-pagination"></div>'
				. '</div>';
		} else {
			$html = '';
		}

		$this->response->setOutput(json_encode([
			'success' => true,
			'count'   => count($html_parts),
			'html'    => $html,
		]));
	}

	/**
	 * Listing snippet: optional excerpt, else truncated main description.
	 *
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

	private function articleContentCss(string $css): string {
		$css = trim(html_entity_decode($css, ENT_QUOTES, 'UTF-8'));
		$css = preg_replace('#</?style[^>]*>#i', '', $css) ?? '';
		$css = str_ireplace(['</', '<?', '<script'], '', $css);
		$css = trim($css);

		if ($css === '' || str_contains($css, '{') || str_contains($css, '}')) {
			return '';
		}

		return '#article-content {' . $css . '}';
	}

	/**
	 * Minutes to read the article body. Words in the description and content sections, divided by 200 and rounded up. At least 1 minute when there is any text. Product carousels are not counted.
	 *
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

	/**
	 * Published sections: column HTML and product carousels, with section CSS scoped to that section.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function articleSections(int $article_id): array {
		$sections = $this->model_cms_article->getSections($article_id);
		$prepared = [];
		$index = 0;

		$this->load->model('catalog/product');

		foreach ($sections as $section) {
			$index++;
			$models = [];
			$seen = [];

			foreach ($section['product_ids'] as $product_id) {
				$product_id = (int)$product_id;

				if ($product_id < 1 || isset($seen[$product_id])) {
					continue;
				}

				$seen[$product_id] = true;
				$product = $this->model_catalog_product->getProduct($product_id);

				if (!empty($product['model'])) {
					$models[] = (string)$product['model'];
				}
			}

			$prepared[] = [
				'section_type'   => $section['section_type'],
				'column_count'   => (int)$section['column_count'],
				'css'            => $this->articleSectionCss((string)$section['css'], $index),
				'columns'        => $section['columns'],
				'product_models' => implode(',', $models)
			];
		}

		return $prepared;
	}

	private function articleSectionCss(string $css, int $index): string {
		$css = trim(html_entity_decode($css, ENT_QUOTES, 'UTF-8'));
		$css = preg_replace('#</?style[^>]*>#i', '', $css) ?? '';
		$css = str_ireplace(['</', '<?', '<script'], '', $css);
		$css = trim($css);

		if ($css === '' || str_contains($css, '{') || str_contains($css, '}')) {
			return '';
		}

		return '#article-section-' . $index . ' {' . $css . '}';
	}

	/**
	 * Related articles for the published article page.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function relatedArticles(int $article_id): array {
		$this->load->model('tool/image');

		$width = (int)$this->config->get('config_image_article_width');
		$height = (int)$this->config->get('config_image_article_height');

		if ($width < 1) {
			$width = 400;
		}

		if ($height < 1) {
			$height = 300;
		}

		$articles = [];

		foreach ($this->model_cms_article->getRelated($article_id) as $result) {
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
			$format = (string)$this->language->get('date_format_short');

			if ($format === '' || $format === 'date_format_short') {
				$format = 'd/m/Y';
			}

			$articles[] = [
				'name'       => (string)($result['name'] ?? ''),
				'image'      => $image,
				'date_added' => $timestamp ? date($format, $timestamp) : '',
				'href'       => $this->url->link('cms/blog.info', 'language=' . $this->config->get('config_language') . '&article_id=' . (int)$result['article_id'])
			];
		}

		return $articles;
	}
}
