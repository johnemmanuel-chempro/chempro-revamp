<?php
namespace Opencart\Catalog\Controller\Error;
/**
 * Class Not Found
 *
 * @package Opencart\Catalog\Controller\Error
 */
class NotFound extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
  // SEO Package - 404 logging
  if ($this->config->get('mlseo_404') && $this->config->get('mlseo_404_log')) {
    $logUrl = true;
    
    if ($this->config->get('mlseo_404_filter')) {
      foreach (explode('|', $this->config->get('mlseo_404_filter')) as $part) {
        if (!$part) continue;
        if (strpos($_SERVER['REQUEST_URI'], $part) !== false) {
          $logUrl = false;
        }
      }
    }
    
    if ($this->config->get('mlseo_404_filter_ip')) {
      $ipaddress = '';
      
      if (getenv('HTTP_CLIENT_IP'))
        $ipaddress = getenv('HTTP_CLIENT_IP');
      else if(getenv('HTTP_X_FORWARDED_FOR'))
        $ipaddress = getenv('HTTP_X_FORWARDED_FOR');
      else if(getenv('HTTP_X_FORWARDED'))
        $ipaddress = getenv('HTTP_X_FORWARDED');
      else if(getenv('HTTP_FORWARDED_FOR'))
        $ipaddress = getenv('HTTP_FORWARDED_FOR');
      else if(getenv('HTTP_FORWARDED'))
        $ipaddress = getenv('HTTP_FORWARDED');
      else if(getenv('REMOTE_ADDR'))
        $ipaddress = getenv('REMOTE_ADDR');
      else $ipaddress = 'UNKNOWN';

      if (in_array($ipaddress, explode('|', $this->config->get('mlseo_404_filter_ip')))) {
        $logUrl = false;
      }
    }
    
    if ($this->config->get('mlseo_404_filter_ext')) {
      if (pathinfo($_SERVER['REQUEST_URI'], PATHINFO_EXTENSION)) {
        if (in_array(pathinfo($_SERVER['REQUEST_URI'], PATHINFO_EXTENSION), explode('|', $this->config->get('mlseo_404_filter_ext')))) {
          $logUrl = false;
        }
      }
    }
    
    if ($logUrl) {
      if (version_compare(VERSION, '4', '>=')) {
        $this->load->model('extension/complete_seo/tool/seo_package');
        $modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
      } else {
        $this->load->model('tool/seo_package');
        $modelToolSeoPackage = $this->model_tool_seo_package;
      }
      
      $modelToolSeoPackage->addUrl404(urldecode('http' . (!empty($_SERVER['HTTPS']) ? 's' : '') . '://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']));
    }
  }
  
  // SEO Package - 404 redirect to search
  if ($this->config->get('mlseo_404') && $this->config->get('mlseo_404_redir')) {
    $seoSortNames = $this->config->get('mlseo_sortname_'.$this->config->get('config_language_id')) ? $this->config->get('mlseo_sortname_'.$this->config->get('config_language_id')) : 'name|price|rating|model';
    $seoSortOrders = $this->config->get('mlseo_order_'.$this->config->get('config_language_id')) ? $this->config->get('mlseo_order_'.$this->config->get('config_language_id')) : 'asc|desc';
    $seoSortKeyword = $this->config->get('mlseo_sort_'.$this->config->get('config_language_id')) ? $this->config->get('mlseo_sort_'.$this->config->get('config_language_id')) : 'sort';
    
    $parts = explode('/', $_SERVER['REQUEST_URI']);
    
    foreach ($parts as $key => $part) {
      if (preg_match('~^'.$seoSortKeyword.'-('.$seoSortNames.')-('.$seoSortOrders.')$~', $part)) {
        unset($parts[$key]);
      } else if (preg_match('~^'.($this->config->get('mlseo_limit_'.$this->config->get('config_language_id')) ? $this->config->get('mlseo_limit_'.$this->config->get('config_language_id')) : 'limit').'-(\d{1,3})$~', $part)) {
        unset($parts[$key]);
      } else if (preg_match('/page-(\d+)/', $part, $page)) {
        unset($parts[$key]);
      }
    }
    
    if (end($parts)) {
      $last_part = trim(str_replace(array('-', '_', $this->config->get('mlseo_extension')), ' ', end($parts)));
      if (strpos($last_part, '?')) {
        $last_part = strstr($last_part, '?', true);
      }
      
      if ($this->config->get('mlseo_404_redir') == 'first_word') {
        $words = explode(' ', $last_part);
        $search_404 = reset($words);
      } else if ($this->config->get('mlseo_404_redir') == 'last_word') {
        $words = explode(' ', $last_part);
        $search_404 = end($words);
      } else {
        $search_404 = $last_part;
      }
      
      if (substr($search_404, -5) == '.html') {
        $search_404 = substr($search_404, 0, -5);
      } else if (substr($search_404, -4) == '.php') {
        $search_404 = substr($search_404, 0, -4);
      }
      
      if (true) {
        $redir = $this->url->link('product/search', 'search='.urlencode($search_404).'&description=1');
        $this->response->redirect($redir);
      } else {
        $this->request->get['search'] = urldecode($search_404);
        $this->request->get['description'] = 1;
        $this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . ' 404 Not Found');
        
        if (version_compare(VERSION, '4', '>=')) {
          $action = new \Opencart\System\Engine\Action('product/search');
          $args = [];
          $action->execute($this->registry, $args);
          $this->response->output();
          exit;
        }
      }
    }
  }

		$this->load->language('error/not_found');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		if (isset($this->request->get['route'])) {
			$url_data = $this->request->get;

			$route = $url_data['route'];

			unset($url_data['route']);

			$url = '';

			if ($url_data) {
				$url .= '&' . urldecode(http_build_query($url_data, '', '&'));
			}

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('heading_title'),
				'href' => $this->url->link($route, $url)
			];
		}

		$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . ' 404 Not Found');

		$this->response->setOutput($this->load->view('error/not_found', $data));
	}
}
