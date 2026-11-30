<?php
namespace Opencart\Admin\Controller\Extension\CompleteSeo\Feed;

class AdvancedSitemap extends \Opencart\System\Engine\Controller {
	private $error = array();
  private $token;
  private $url_alias;
  
  const MODULE = 'advanced_sitemap';
  const PREFIX = 'advanced_sitemap';
  const MOD_FILE = 'advanced_sitemap';
  const LINK = 'feed/advanced_sitemap';
  const EXT_PATH = 'extension/complete_seo/';
  const OCID = 32577;
  
  static $EXT_PATH = '';
  static $MODEL_PATH = 'model_';
  static $LINK = 'feed/advanced_sitemap';
  static $LINK_SEP = 'feed/advanced_sitemap/';
  static $ASSET_PATH = 'view/advanced_sitemap/';
  
	public function __construct($registry) {
    parent::__construct($registry);
    
    $this->token = isset($this->session->data['user_token']) ? 'user_token='.$this->session->data['user_token'] : 'token='.$this->session->data['token'];
    
    if (version_compare(VERSION, '4', '>=')) {
      self::$LINK = self::EXT_PATH.self::$LINK;
      self::$LINK_SEP = self::$LINK . (version_compare(VERSION, '4', '<') ? '/' : '|');
      self::$EXT_PATH = 'extension/complete_seo/';
      self::$MODEL_PATH = 'model_extension_complete_seo_';
      self::$ASSET_PATH = '../extension/complete_seo/admin/'.self::$ASSET_PATH;
    }
    
    if (version_compare(VERSION, '3', '>=') && version_compare(VERSION, '4', '<')) {
      $this->load->language('extension/'.self::$LINK);
    } else {
      $this->load->language(self::$LINK);
    }
    
    if (version_compare(VERSION, '3', '>=')) {
      $this->url_alias = 'seo_url';
    } else {
      $this->url_alias = 'url_alias';
    }
  }
  
	public function index() {
    $this->load->model('user/user_group');
    /*
    $this->model_user_user_group->addPermission(version_compare(VERSION, '2.0.2', '>=') ? $this->user->getGroupId() : 1, 'access', 'feed/advanced_sitemap');
    $this->model_user_user_group->addPermission(version_compare(VERSION, '2.0.2', '>=') ? $this->user->getGroupId() : 1, 'modify', 'feed/advanced_sitemap');
    if (version_compare(VERSION, '2.3', '>=')) {
      $this->model_user_user_group->addPermission(version_compare(VERSION, '2.0.2', '>=') ? $this->user->getGroupId() : 1, 'access', 'extension/feed/advanced_sitemap');
      $this->model_user_user_group->addPermission(version_compare(VERSION, '2.0.2', '>=') ? $this->user->getGroupId() : 1, 'modify', 'extension/feed/advanced_sitemap');
    }
    */
    
		$data['_language'] = &$this->language;
		$data['_config'] = &$this->config;
		$data['_url'] = &$this->url;
		$data['token'] = $this->token;
    $data['OC_V2'] = version_compare(VERSION, '2', '>=');
    $data['button_clear_cache'] = $this->language->get('button_clear_cache');
    $data['OCID'] = self::OCID;
    $data['module'] = self::MODULE;
		$data['module_route'] = self::$LINK;
    $data['route_sep'] = version_compare(VERSION, '4', '<') ? '/' : '|';
    $data['module_route_sep'] = self::$LINK . $data['route_sep'];
    $data['asset_path'] = self::$ASSET_PATH;
    
    $this->load->model('localisation/language');
    $languages = $data['languages'] = $this->model_localisation_language->getLanguages();
    
    $customSeoFlag = $this->config->get('mlseo_flag_custom');
    
    foreach ($languages as &$language) {
      if (version_compare(VERSION, '2.2', '>=')) {
        $language['image'] = 'language/'.$language['code'].'/'.$language['code'].'.png';
      } else {
        $language['image'] = 'view/image/flags/'. $language['image'];
      }
      
      if (!empty($customSeoFlag[$language['code']])) {
        $language['code'] = $customSeoFlag[$language['code']];
      }
    }
    
    $data['languages'] = $languages;
    
    $lgcodes = array();
    $data['fullcode'] = $fullcode = '';
    
    foreach ($languages as $lang) {
      if (in_array(substr($lang['code'], 0, 2), $lgcodes)) {
        $data['fullcode'] = $fullcode = 1;
      }
      
      $lgcodes[] = substr($lang['code'], 0, 2);
    }
    
		$this->load->model('setting/setting');
    
    $this->document->addScript(self::$ASSET_PATH . 'itoggle.js');
    
    if (version_compare(VERSION, '4', '>=')) {
      $data['style_scoped'] = file_get_contents(self::$ASSET_PATH . 'bootstrap.min.css');
      $data['style_scoped'] .= str_replace('img/', self::$ASSET_PATH . 'img/', file_get_contents(self::$ASSET_PATH . 'gkd-theme.css'));
			$data['style_scoped'] .= str_replace('img/', self::$ASSET_PATH . 'img/', file_get_contents(self::$ASSET_PATH . 'style.css'));
      $this->document->addStyle(self::$ASSET_PATH . 'awesome/css/font-awesome.min.css');
      $this->document->addScript(self::$ASSET_PATH . 'bootstrap.min.js');
    } else if (version_compare(VERSION, '2', '<')) {
      $this->document->addStyle(self::$ASSET_PATH . 'awesome/css/font-awesome.min.css');
      $data['style_scoped'] = file_get_contents(self::$ASSET_PATH . 'bootstrap.min.css');
			$data['style_scoped'] .= str_replace('img/', self::$ASSET_PATH . 'img/', file_get_contents(self::$ASSET_PATH . 'gkd-theme.css'));
			$data['style_scoped'] .= str_replace('img/', self::$ASSET_PATH . 'img/', file_get_contents(self::$ASSET_PATH . 'style.css'));
			$this->document->addScript(self::$ASSET_PATH . 'bootstrap.min.js');
		} else {
      $this->document->addStyle(self::$ASSET_PATH . 'gkd-theme.css');
      $this->document->addStyle(self::$ASSET_PATH . 'style.css');
    }
    
		$this->document->setTitle(strip_tags($this->language->get('heading_title')));

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
      $this->request->post['advanced_sitemap_default_lang'] = $this->config->get('config_language');
			$this->model_setting_setting->editSetting('advanced_sitemap', $this->request->post);		
      
      $this->model_setting_setting->editSetting('feed_'.self::MODULE, array('feed_'.self::MODULE.'_status' => 1));	
      
			$this->session->data['success'] = $this->language->get('text_success');

      if (version_compare(VERSION, '2', '>=')) {
				$this->response->redirect($this->url->link(self::$LINK, $this->token, 'SSL'));
			} else {
				$this->redirect($this->url->link(self::$LINK, $this->token, 'SSL'));
			}
		}
    
    if (!$this->config->get('advanced_sitemap_status')) {
      $this->session->data['error'] = 'Sitemap not active, please save options at least once to enable the sitemap';
    }
    
    // if ($data['seo_package_active'] && file_exists(DIR_APPLICATION . 'controller/feed/seopackage_sitemap.php')) {
      // @rename(DIR_APPLICATION . 'controller/feed/seopackage_sitemap.php', DIR_APPLICATION . 'controller/feed/seopackage_sitemap.php_disabled');
    // }
    

    if (file_exists(DIR_APPLICATION . 'model/journal3/blog_post.php')) {
      $data['journal_active'] = file_exists(DIR_APPLICATION . 'model/journal3/blog_post.php');
    } else {
      $data['journal_active'] = file_exists(DIR_APPLICATION . 'model/journal2/blog.php');
    }
    
    $data['seo_package_active'] = file_exists(DIR_APPLICATION . 'model/tool/seo_package.php');
      
    // multi-stores
		$this->load->model('setting/store');
		$data['stores'] = array();
		$data['stores'][] = array(
			'store_id' => 0,
			'name'     => $this->config->get('config_name'),
			'url'     => HTTP_CATALOG,
		);

		$stores = $this->model_setting_store->getStores();

		foreach ($stores as $store) {
			$action = array();

			$data['stores'][] = array(
				'store_id' => $store['store_id'],
				'name'     => $store['name'],
        'url'     => $store['url'],
			);
		}
    
		$data['cron_url'] = str_replace('system/', '', DIR_SYSTEM).'sitemap_cli.php';
		$data['heading_title'] = $this->language->get('heading_title');

		$data['text_enabled'] = $this->language->get('text_enabled');
		$data['text_disabled'] = $this->language->get('text_disabled');

		$data['button_save'] = $this->language->get('button_save');
		$data['button_cancel'] = $this->language->get('button_cancel');

		$data['tab_general'] = $this->language->get('tab_general');

    if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		} else $data['success'] = '';
		
		if (isset($this->session->data['error'])) {
			$data['error'] = $this->session->data['error'];
			unset($this->session->data['error']);
		} else $data['error'] = '';
    
		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text'      => $this->language->get('text_home'),
			'href'      => $this->url->link('common/home', $this->token, 'SSL'),
			'separator' => false
		);

		if (version_compare(VERSION, '3', '>=')) {
      $extension_link = $this->url->link('marketplace/extension', 'type=feed&' . $this->token, 'SSL');
    } else if (version_compare(VERSION, '2.3', '>=')) {
      $extension_link = $this->url->link('extension/extension', 'type=feed&' . $this->token, 'SSL');
    } else {
      $extension_link = $this->url->link('extension/feed', $this->token, 'SSL');
    }
    
		$data['breadcrumbs'][] = array(
      'text'      => $this->language->get('text_feed'),
      'href'      => $extension_link,
			'separator' => ' :: '
		);

		$data['breadcrumbs'][] = array(
			'text'      => strip_tags($this->language->get('heading_title')),
			'href'      => $this->url->link(self::$LINK, $this->token, 'SSL'),
			'separator' => ' :: '
		);

		$data['action'] = $this->url->link(self::$LINK, $this->token, 'SSL');

		$data['cancel'] = $extension_link;

    if (isset($this->request->post['advanced_sitemap_feeds'])) {
			$data['advanced_sitemap_feeds'] = $this->request->post['advanced_sitemap_feeds'];
		} else {
			$data['advanced_sitemap_feeds'] = $this->config->get('advanced_sitemap_feeds');
		}
    
    if (isset($this->request->post['advanced_sitemap_lang_feeds'])) {
			$data['advanced_sitemap_lang_feeds'] = $this->request->post['advanced_sitemap_lang_feeds'];
		} else {
			$data['advanced_sitemap_lang_feeds'] = $this->config->get('advanced_sitemap_lang_feeds');
		}
    
    if (isset($this->request->post['advanced_sitemap_limit'])) {
			$data['advanced_sitemap_limit'] = $this->request->post['advanced_sitemap_limit'];
		} else {
			$data['advanced_sitemap_limit'] = $this->config->get('advanced_sitemap_limit');
		}
    
    if (isset($this->request->post['advanced_sitemap_rewrite'])) {
			$data['advanced_sitemap_rewrite'] = $this->request->post['advanced_sitemap_rewrite'];
		} else {
			$data['advanced_sitemap_rewrite'] = $this->config->get('advanced_sitemap_rewrite');
		}
    
    if (isset($this->request->post['advanced_sitemap_hreflang'])) {
			$data['advanced_sitemap_hreflang'] = $this->request->post['advanced_sitemap_hreflang'];
		} else {
			$data['advanced_sitemap_hreflang'] = $this->config->get('advanced_sitemap_hreflang');
		}
    
    $default_cfg = array(
      'product' => array(
        'status' => 1,
        'priority' => 0.8,
        'freq' => 'weekly',
      ),
      'category' => array(
        'status' => 1,
        'priority' => 0.8,
        'freq' => 'weekly',
      ),
      'information' => array(
        'status' => 1,
        'priority' => 0.7,
        'freq' => 'monthly',
      ),
      'manufacturer' => array(
        'status' => 1,
        'priority' => 0.7,
        'freq' => 'monthly',
      ),
      'image' => array(
        'status' => 1,
        'priority' => 0.7,
        'freq' => 'monthly',
      ),
      'journal' => array(
        'status' => 0,
        'priority' => 0.7,
        'freq' => 'weekly',
      ),
    );
    
    if (isset($this->request->post['advanced_sitemap_cfg'])) {
			$data['advanced_sitemap_cfg'] = $this->request->post['advanced_sitemap_cfg'];
		} else {
			$data['advanced_sitemap_cfg'] = array_merge($default_cfg, (array) $this->config->get('advanced_sitemap_cfg'));
		}
    
    // total products
    $extra_where = '';
    
    if (!empty($data['advanced_sitemap_cfg']['in_stock'])) {
      $extra_where = " AND p.quantity > 0";
    }
    $total = $this->db->query("SELECT COUNT(DISTINCT p.product_id) AS total FROM " . DB_PREFIX . "product p LEFT JOIN " . DB_PREFIX . "product_to_store p2s ON (p.product_id = p2s.product_id) WHERE p.status = '1' AND p.date_available <= NOW() AND p2s.store_id = '" . (int)$this->config->get('config_store_id') . "'" . $extra_where)->row;
    $total_products = $total['total'];
    $limit = $this->config->get('advanced_sitemap_limit') ? $this->config->get('advanced_sitemap_limit') : 500;
    
    $page = ($total_products > $limit) ? 1 : '';
    $product_pages = array();
    if ($total_products) {
      while ($total_products > 0) {
        if ($this->config->get('advanced_sitemap_rewrite')) {
          $product_pages[] = $page ? '-'.$page++ : '';
        } else {
          $product_pages[] = $page ? '&page='.$page++ : '';
        }
        $total_products -= $limit;
      }
    }

    $data['grid_feeds'] = array();
    
    if ($this->config->get('advanced_sitemap_rewrite')) {
      $data['main_feed'] = 'sitemap.xml';
      
      foreach($languages as $lang) {
        $data['lang_feeds'][] = array(
          'feed' => 'sitemap-'.($fullcode ? $lang['code'] : substr($lang['code'], 0, 2)).'.xml',
          'image' => $lang['image']
        );
      }
      
      foreach($product_pages as $page) {
        $data['grid_feeds'][] = 'product-grid'.$page.'.xml';
      }
    } else {
      $data['main_feed'] = 'index.php?route='.self::$EXT_PATH.'feed/advanced_sitemap';
      
      foreach($languages as $lang) {
        $data['lang_feeds'][] = array(
          'feed' => 'index.php?route='.self::$EXT_PATH.'feed/advanced_sitemap&lang='.($fullcode ? $lang['code'] : substr($lang['code'], 0, 2)),
          'image' => $lang['image']
        );
      }
      
      foreach($product_pages as $page) {
        $data['grid_feeds'][] = 'index.php?route='.self::$EXT_PATH.'feed/advanced_sitemap/product&grid=1'.$page;
      }
    }

		if (version_compare(VERSION, '2', '>=')) {
			$data['header'] = $this->load->controller('common/header');
			$data['column_left'] = $this->load->controller('common/column_left');
			$data['footer'] = $this->load->controller('common/footer');
			
			if (version_compare(VERSION, '4', '>=')) {
        $template = new \Opencart\System\Library\Template('template');
        $template->addPath('extension/complete_seo', DIR_EXTENSION . 'complete_seo/admin/view/template/');
        $this->response->setOutput($template->render('extension/complete_seo/feed/advanced_sitemap', $data));
      } else if (version_compare(VERSION, '3', '>=')) {
        $this->config->set('template_engine', 'template');
        $this->response->setOutput($this->load->view('feed/advanced_sitemap', $data));
      } else {
        $this->response->setOutput($this->load->view('feed/advanced_sitemap.tpl', $data));
      }
		} else {
			$data['column_left'] = '';
			$this->data = &$data;
			$this->template = 'feed/advanced_sitemap.tpl';
			$this->children = array(
				'common/header',
				'common/footer'
			);
					
			$this->response->setOutput($this->render());
		}
	}
  
  public function clearCache() {
    $json = [];
    $files = glob(DIR_CACHE . 'sitemaps/*');
    $counter = 0;
    foreach ($files as $k => $file) {
      unlink($file);
      $counter++;
    }
    $json['counter'] = $counter;
    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }
  
	protected function validate() {
		if (!$this->user->hasPermission('modify', self::$LINK)) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if (!$this->error) {
			return true;
		} else {
			return false;
		}	
	}	
}