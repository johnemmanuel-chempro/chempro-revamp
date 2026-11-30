<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Blog
 *
 * Can be called from $this->load->controller('common/blog');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Blog extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
    public function index(): void {
    	$description = $this->config->get('config_description');
		$language_id = $this->config->get('config_language_id');

		if (isset($description[$language_id])) {
			$this->document->setTitle($description[$language_id]['meta_title']);
			$this->document->setDescription($description[$language_id]['meta_description']);
			$this->document->setKeywords($description[$language_id]['meta_keyword']);
		}
        // Pagination setup
        $page = isset($this->request->get['page']) ? (int)$this->request->get['page'] : 1;
        if ($page < 1) $page = 1;
        $limit = 6;
        $start = ($page - 1) * $limit;

        $this->load->model('catalog/blogs');
        // Get selected tags from GET
        $tag_selected = [];
        if (isset($this->request->get['tags']) && is_array($this->request->get['tags'])) {
            $tag_selected = $this->request->get['tags'];
        }
        // Filter for 'All' tag: show all blogs, otherwise filter by selected tags
        $filter_tags = $tag_selected;
        // If 'All' is selected or nothing is selected, show all blogs (no tag filter)
        if (empty($filter_tags) || in_array('All', $filter_tags)) {
            $filter_tags = null;
        }
        $total_articles = $this->model_catalog_blogs->getTotalArticles($filter_tags);
        $total_pages = (int)ceil($total_articles / $limit);
        $articles = $this->model_catalog_blogs->getAllArticles($start, $limit, $filter_tags);
        $data['articles'] = $articles;
        $data['page'] = $page;
        $data['total_pages'] = $total_pages;
        // For Twig navigation logic
        $data['start'] = max(2, $page - 2);
        $data['end'] = min($total_pages - 1, $data['start'] + 3);
        if ($data['end'] - $data['start'] < 3) {
            $data['start'] = max(2, $data['end'] - 3);
        }
        $data['tags'] = $this->model_catalog_blogs->getAllTags();
        $data['tag_selected'] = $tag_selected;
    	$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');
        $data['articleid'] = isset($this->request->get['article_id']) ? (int)$this->request->get['article_id'] : 0;
		
		$this->response->setOutput($this->load->view('common/blog', $data));
    }
}