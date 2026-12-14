<?php
namespace Opencart\Catalog\Controller\Startup;
/**
 * Class SeoUrl
 *
 * @package Opencart\Catalog\Controller\Startup
 */
class SeoUrl extends \Opencart\System\Engine\Controller {
	/**
	 * @var array<string, string>
	 */
	private array $data = [];

	/** First URL segment before promotion slug; keep aligned with `PromotionManager::SEO_PATH_PREFIX`. */
	private const PROMOTION_SEO_PATH_PREFIX = 'special-offers';

	/**
	 * Active promotion id for SEO slug (mirrors extension model; avoids load->model before startup/extension registers autoload).
	 */
	private function promotionLookUpIdBySeoSlug(string $slug): int {
		$slug = trim($slug);
		if ($slug === '' || !oc_validate_path($slug)) {
			return 0;
		}

		$today = date('Y-m-d');
		$query = $this->db->query("SELECT `promotion_id` FROM `" . DB_PREFIX . "promotion`
			WHERE `seo_url` = '" . $this->db->escape($slug) . "'
			AND `status` = '1'
			AND `date_start` <= '" . $this->db->escape($today) . "'
			AND `date_end` >= '" . $this->db->escape($today) . "'
			LIMIT 1");

		return $query->num_rows ? (int)$query->row['promotion_id'] : 0;
	}

	/**
	 * SEO slug on promotion row (mirrors extension model).
	 */
	private function promotionLookUpSeoSlugById(int $promotion_id): string {
		$query = $this->db->query("SELECT `seo_url` FROM `" . DB_PREFIX . "promotion` WHERE `promotion_id` = '" . (int)$promotion_id . "' LIMIT 1");
		if (!$query->num_rows) {
			return '';
		}

		return trim((string)($query->row['seo_url'] ?? ''));
	}

	/**
	 * Match a friendly path to a route keyword, including OpenCart 4 `.method` suffixes.
	 *
	 * `/account/forgotten` maps to `account/forgotten`.
	 * `/account/forgotten.confirm` maps to `account/forgotten.confirm`.
	 *
	 * @return array<string, mixed>
	 */
	private function getFriendlyRouteByPath(string $path): array {
		$path = trim($path, '/');

		if ($path === '') {
			return [];
		}

		$seo_url_info = $this->model_design_seo_url->getSeoUrlByKeyword($path);

		if ($seo_url_info && ($seo_url_info['key'] ?? '') === 'route') {
			return $seo_url_info;
		}

		if (preg_match('/^(.+)\.([a-zA-Z][a-zA-Z0-9_]*)$/', $path, $matches)) {
			$seo_url_info = $this->model_design_seo_url->getSeoUrlByKeyword($matches[1]);

			if ($seo_url_info && ($seo_url_info['key'] ?? '') === 'route') {
				$seo_url_info['value'] = html_entity_decode((string)$seo_url_info['value'], ENT_QUOTES, 'UTF-8') . '.' . $matches[2];

				return $seo_url_info;
			}
		}

		return [];
	}

	/**
	 * Infer catalog route from decoded SEO keys (product, CMS author, etc.).
	 */
	private function detectCatalogSeoRoute(string $separator): void {
		if (!empty($this->request->get['route'])) {
			return;
		}

		if (!empty($this->request->get['product_id'])) {
			$this->request->get['route'] = 'product/product';
		} elseif (!empty($this->request->get['manufacturer_id'])) {
			$this->request->get['route'] = 'product/manufacturer' . $separator . 'info';
		} elseif (!empty($this->request->get['information_id'])) {
			$this->request->get['route'] = 'information/information';
		} elseif (!empty($this->request->get['promotion_id'])) {
			$this->request->get['route'] = 'information/promotions.info';
		} elseif (!empty($this->request->get['cms_author_id'])) {
			$this->request->get['route'] = 'cms/author';
		} elseif (!empty($this->request->get['article_id'])) {
			$this->request->get['route'] = 'cms/blog.info';
		} elseif (!empty($this->request->get['topic_id'])) {
			$this->request->get['route'] = 'cms/blog';
		} elseif (!empty($this->request->get['store_location_id'])) {
			$this->request->get['route'] = 'extension/store_locator/store/locator.info';
		} elseif (!empty($this->request->get['path'])) {
			$this->request->get['route'] = 'product/category';
		} elseif (empty($this->request->get['_route_'])) {
			$this->request->get['route'] = 'common/home';
		}
	}

	/**
	 * Drop route query once an entity keyword already implies the controller.
	 *
	 * @param array<string, mixed> $query
	 * @param array<int, array<string, mixed>> $paths
	 *
	 * @return array<string, mixed>
	 */
	private function unsetImpliedSeoRouteQuery(array $query, array $paths): array {
		$route = str_replace('|', '.', (string)($query['route'] ?? ''));

		foreach ($paths as $result) {
			$key = (string)($result['key'] ?? '');

			if ($key === 'cms_author_id' && ($route === '' || $route === 'cms/author')) {
				unset($query['route']);
				break;
			}

			if ($key === 'article_id' && ($route === '' || $route === 'cms/blog.info')) {
				unset($query['route']);
				break;
			}

			if ($key === 'topic_id' && ($route === '' || $route === 'cms/blog')) {
				unset($query['route']);
				break;
			}

			if ($key === 'store_location_id' && ($route === '' || $route === 'extension/store_locator/store/locator.info')) {
				unset($query['route']);
				break;
			}
		}

		return $query;
	}

	/**
	 * Index
	 *
	 * @return null
	 */
	public function index() {
		// Add rewrite to URL class
		if ($this->config->get('config_seo_url')) {
			$this->url->addRewrite($this);

			$this->load->model('design/seo_url');
    if (version_compare(VERSION, '4', '>=')) {
      require_once(DIR_EXTENSION.'complete_seo/catalog/model/tool/seo_package.php');
      $modelToolSeoPackage = new \Opencart\Catalog\Model\Extension\CompleteSeo\Tool\SeoPackage($this->registry);

      $separator = version_compare(VERSION, '4.0.2', '>=') ? '.' : '|';
    } else {
      $this->load->model('tool/seo_package');
      $modelToolSeoPackage = $this->model_tool_seo_package;
    }
    
    //$modelToolSeoPackage->checkLanguage(); // moved into startup/language
    $modelToolSeoPackage->redirections();
    $modelToolSeoPackage->seoProcessStart();
    $this->event->register('model/setting/startup/getStartups/after', new \Opencart\System\Engine\Action('extension/complete_seo/geekodev/startup' . $separator . 'seoProcessEnd'));
      

			// Decode URL

      if ($this->config->get('advanced_sitemap_rewrite') && !empty($this->request->get['route']) && $this->request->get['route'] == 'extension/feed/google_sitemap') {
        $this->request->get['route'] = '';
        $this->request->get['_route_'] = 'sitemap.xml';
      }
        
			  /*if ($this->config->get('mlseo_flag') && !isset($this->request->get["_route_"]) && !isset($this->request->get["route"])) {
        if ($this->config->get('mlseo_default_lang') == substr($this->session->data['language'], 0, 2) || $this->config->get('mlseo_default_lang') == $this->session->data['language']) {
          if (version_compare(VERSION, '2', '>=')) return new Action('common/home');
          else return $this->forward('common/home');
        } else {
          if (version_compare(VERSION, '2', '>=')) $this->response->redirect($this->url->link('common/home'));
          else $this->redirect($this->url->link('common/home'));
        }
      }
      */
      
      // Friendly urls
      if ($this->config->get('mlseo_friendly') && !empty($this->request->get['_route_'])) {
        if ($this->config->get('mlseo_extension')) {
          $route = rtrim(str_replace($this->config->get('mlseo_extension'), '', $this->request->get['_route_']), '/');
        } else {
          $route = rtrim($this->request->get['_route_'], '/');
        }
        
        $ml_mode = '';
        
        if ($this->config->get('mlseo_multistore')) {
          $ml_mode .= " AND (`store_id` = '" . (int)$this->config->get('config_store_id') . "' OR `store_id` = 0)";
        }
        
        if ($this->config->get('mlseo_ml_mode')) {
          $ml_mode .= " AND (`language_id` = '" . (int)$this->config->get('config_language_id') . "' OR `language_id` = 0)";
        }
        
        if ($this->config->get('mlseo_multistore') && $this->config->get('mlseo_ml_mode')) {
          $ml_mode .= "ORDER BY store_id DESC, language_id DESC";
        } else if ($this->config->get('mlseo_ml_mode')) {
          $ml_mode .= "ORDER BY language_id DESC";
        } else if ($this->config->get('mlseo_multistore')) {
          $ml_mode .= "ORDER BY store_id DESC";
        }
        
        $seoUrlTable = version_compare(VERSION, '3', '>=') ? 'seo_url' : 'url_alias';
        
        if (version_compare(VERSION, '4', '>=')) {
          $seo_url_info = $this->getFriendlyRouteByPath($route);

          if ($seo_url_info && $seo_url_info['key'] == 'route') {
            $this->request->get[$seo_url_info['key']] = html_entity_decode($seo_url_info['value'], ENT_QUOTES, 'UTF-8');

            if (empty($this->request->get['route']) || !empty($this->request->get['path'])) {
              $this->detectCatalogSeoRoute($separator);
            }

            // Multi-segment keywords (account/forgotten) must not be re-split into leftover 404 parts.
            return null;
          }
        } else {
          $friendly_qry = $this->db->query("SELECT * FROM " . DB_PREFIX . $seoUrlTable . " WHERE query LIKE 'route=%' AND keyword = '" . $this->db->escape($route) . "' " . $ml_mode); 
          
          if (!empty($friendly_qry->row['query'])) {
            $this->request->get['route'] = str_replace('route=', '', $friendly_qry->row['query']);
            
            if (version_compare(VERSION, '3', '>=')) {
              return;
            } else {
              new Action($this->request->get['route']); return;
            }
          }
        }
      }
      
      //if (isset($this->request->get['_route_'])) {
      

      if (empty($this->request->get['_route_']) && empty($this->request->get['route']) && strpos($_SERVER['REQUEST_URI'], 'index.php/') !== false) {
        $this->request->get["route"] = 'error/not_found';
      }
      
      if (!empty($this->request->get['_route_'])) {
        if ($this->config->get('mlseo_extension')) {
          $this->request->get['_route_'] = str_replace($this->config->get('mlseo_extension'), '', $this->request->get['_route_']);
        }

      if ($this->config->get('advanced_sitemap_rewrite')) {
        $uri = str_replace(array($this->config->get('config_url'), $this->config->get('config_ssl')), '', urldecode('http' . (!empty($_SERVER['HTTPS']) ? 's' : '') . '://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']));
        $separator = version_compare(VERSION, '4.0.2', '>=') ? '.' : '|';
        
        // remove language tag
        if (strpos($uri, '/sitemap')!==false) {
          $expl = explode('/', $uri);
          $lang = $expl[0];
          $uri = $expl[1];
        }
        
        $sitemapFolder = '';
        if ($uri == $sitemapFolder.'sitemap.xml') {
          $this->request->get['route'] = version_compare(VERSION, '4', '>=') ? 'extension/complete_seo/feed/advanced_sitemap' : 'feed/advanced_sitemap';
          
          if (version_compare(VERSION, '4.1', '>=')) {
            return null;
          } else if (version_compare(VERSION, '4', '<')) {
            //return new Action($this->request->get['route']);
          }
        } else if (preg_match('/^'.$sitemapFolder.'sitemap(?:-(\w{3,}))?(?:-(\w{2}-\w{2}|[a-z]{2}))?(?:-(\d+))?\.xml$/i', $uri, $advStmpVars)) {
          if (preg_match('/^((\w{2}-\w{2})|\w{2})$/', $advStmpVars[1])) {
            $this->request->get['route'] = version_compare(VERSION, '4', '>=') ? 'extension/complete_seo/feed/advanced_sitemap' : 'feed/advanced_sitemap';
            $this->request->get['lang'] = $advStmpVars[1];
          } else {
            $sitemapConf = $this->config->get('advanced_sitemap_cfg');
            if (!empty($sitemapConf['custom_links_include'])) {
              $sitemapTypes = array();
              foreach (explode("\n", $sitemapConf['custom_links_include']) as $k => $v) {
                if (strpos($v, '@')!==false) {
                  $type = trim(explode('@',$v,2)[0]);
                  if (!in_array($type, $sitemapTypes)) {
                    $sitemapTypes[] = $type;
                  }
                }
              }
            }
            
            if (isset($advStmpVars[1]) && isset($sitemapTypes) && in_array($advStmpVars[1], $sitemapTypes)) {
              $this->request->get['route'] = version_compare(VERSION, '4', '>=') ? 'extension/complete_seo/feed/advanced_sitemap'.$separator.'custom' : 'feed/advanced_sitemap/custom';
              $this->request->get['type'] = $advStmpVars[1];
            } else {
              if (!empty($advStmpVars[1])) {
                $this->request->get['route'] = version_compare(VERSION, '4', '>=') ? 'extension/complete_seo/feed/advanced_sitemap'.$separator.$advStmpVars[1] : 'feed/advanced_sitemap/'.$advStmpVars[1];
              } else {
                $this->request->get['route'] = version_compare(VERSION, '4', '>=') ? 'extension/complete_seo/feed/advanced_sitemap' : 'feed/advanced_sitemap';
              }
              
            }
            $this->request->get['lang'] = isset($advStmpVars[2]) ? $advStmpVars[2] : '';
          }
          
          $this->request->get['page'] = isset($advStmpVars[3]) ? $advStmpVars[3] : 1;
          
          if (version_compare(VERSION, '4.1', '>=')) {
            return null;
          } else if (version_compare(VERSION, '4', '<')) {
            //return new Action($this->request->get['route']);
          }
        } else if (preg_match('/^'.$sitemapFolder.'product-grid(?:-(\d+))?.xml$/', $uri, $advStmpVars)) {
          $this->request->get['route'] = version_compare(VERSION, '4', '>=') ? 'extension/complete_seo/feed/advanced_sitemap'.$separator.'product' : 'feed/advanced_sitemap/product';
          $this->request->get['page'] = isset($advStmpVars[1]) ? $advStmpVars[1] : 1;
          $this->request->get['grid'] = 1;
          
          if (version_compare(VERSION, '4.1', '>=')) {
            return null;
          } else if (version_compare(VERSION, '4', '<')) {
            //return new Action($this->request->get['route']);
          }
        }
      }
        
				$parts = explode('/', $this->request->get['_route_']);

				// remove any empty arrays from trailing
				if (oc_strlen(end($parts)) == 0) {
					array_pop($parts);
				}

				$soIdx = array_search(self::PROMOTION_SEO_PATH_PREFIX, $parts, true);
				if ($soIdx !== false && isset($parts[$soIdx + 1])) {
					$promo_slug = (string)$parts[$soIdx + 1];
					if ($promo_slug !== '' && oc_validate_path($promo_slug)) {
						$promotion_id = $this->promotionLookUpIdBySeoSlug($promo_slug);
						if ($promotion_id) {
							$this->request->get['promotion_id'] = (string)$promotion_id;
							unset($parts[$soIdx], $parts[$soIdx + 1]);
							$parts = array_values($parts);
						}
					}
				}

				foreach ($parts as $key => $value) {
					$seo_url_info = $this->model_design_seo_url->getSeoUrlByKeyword($value);

					if ($seo_url_info) {
						$this->request->get[$seo_url_info['key']] = html_entity_decode($seo_url_info['value'], ENT_QUOTES, 'UTF-8');
						unset($parts[$key]);
					}
				}
				

				$this->detectCatalogSeoRoute($separator);

				if (!isset($this->request->get['route'])) {
					$this->request->get['route'] = $this->config->get('action_default');
				}

				
      if ($parts && strpos($this->request->get['route'], 'extension/complete_seo/feed/advanced_sitemap') === false) {
        
					$this->request->get['route'] = $this->config->get('action_error');
				}
			}
		}

		return null;
	}

	/**
	 * Rewrite
	 *
	 * @param string $link
	 *
	 * @return string
	 */
	public function rewrite(string $link): string {

    if (version_compare(VERSION, '4', '>=')) {
      require_once(DIR_EXTENSION.'complete_seo/catalog/model/tool/seo_package.php');
      $modelToolSeoPackage = new \Opencart\Catalog\Model\Extension\CompleteSeo\Tool\SeoPackage($this->registry);

      $separator = version_compare(VERSION, '4.0.2', '>=') ? '.' : '|';
    } else {
      $this->load->model('tool/seo_package');
      $modelToolSeoPackage = $this->model_tool_seo_package;
    }
      
		$url_info = parse_url(str_replace('&amp;', '&', $link));

		// Build the url
		$url = '';

		if ($url_info['scheme']) {
			$url .= $url_info['scheme'];
		}

		$url .= '://';

		if ($url_info['host']) {
			$url .= $url_info['host'];
		}

		if (isset($url_info['port'])) {
			$url .= ':' . $url_info['port'];
		}

		parse_str($url_info['query'], $query);

		$language_id = $this->config->get('config_language_id');

		// Start changing the URL query into a path
		$paths = [];

		// Parse the query into its separate parts
		$parts = explode('&', $url_info['query']);

      // set always language first
      if ($this->config->get('mlseo_enabled')) {
        $langPartFound = false;
        
        foreach ($parts as $partKey => $searchLangPart) {
          if (substr($searchLangPart, 0, 9) == 'language=') {
            $langPartFound = true;
            $langCode = substr($searchLangPart, 9);
            unset($parts[$partKey]);
            array_unshift($parts, $searchLangPart);
            
            // lang of url is not same than actual
            if ($langCode != $this->config->get('config_language')) {
              $lgCodes = array_flip((array) $this->config->get('mlseo_lang_codes'));
              $origLangCode = $this->config->get('config_language');
              $origLangId = $this->config->get('config_language_id');
              
              if (isset($lgCodes[$langCode])) {
                $this->config->set('config_language_id', $lgCodes[$langCode]);
              }
            }
            
            break;
          }
        }
        
        if ($this->config->get('mlseo_flag_mode') == 'tag' && empty($langPartFound) && isset($query['route']) && strpos($query['route'], 'feed/advanced_sitemap') === false) {
          array_unshift($parts, 'language='.$this->config->get('config_language'));
        }
      }
      

		
      // Friendly urls
      /*
      if ($this->config->get('mlseo_friendly') && !empty($parts[0])) {
        $ml_mode = '';
        
        if ($this->config->get('mlseo_multistore')) {
          $ml_mode .= " AND (`store_id` = '" . (int)$this->config->get('config_store_id') . "' OR `store_id` = 0)";
        }
        
        if ($this->config->get('mlseo_ml_mode')) {
          $ml_mode .= " AND (`language_id` = '" . (int)$this->config->get('config_language_id') . "' OR `language_id` = 0)";
        }
        
        if ($this->config->get('mlseo_multistore') && $this->config->get('mlseo_ml_mode')) {
          $ml_mode .= "ORDER BY store_id DESC, language_id DESC";
        } else if ($this->config->get('mlseo_ml_mode')) {
          $ml_mode .= "ORDER BY language_id DESC";
        } else if ($this->config->get('mlseo_multistore')) {
          $ml_mode .= "ORDER BY store_id DESC";
        }
        
        $seoUrlTable = version_compare(VERSION, '3', '>=') ? 'seo_url' : 'url_alias';
        /*
        $sk_query = $this->db->query("SELECT * FROM " . DB_PREFIX . $seoUrlTable . " WHERE query LIKE '%product/special%'")->row;
        $special_keyword = isset($sk_query['keyword']) ? $sk_query['keyword'] : '';
        
        if ($special_keyword && strpos($this->request->get['_route_'], $special_keyword) !== false) {
          $special_parts = explode('/', $this->request->get['_route_']);
          $this->request->get['_route_'] = $special_keyword;
          
          if (!empty($special_parts[1]) && strpos($special_parts[1], 'page-')!==false) {
            $this->request->get['page'] = str_replace('page-','',$special_parts[1]);
          }
        }
        *
        
        $friendly_qry = $this->db->query("SELECT * FROM " . DB_PREFIX . $seoUrlTable . " WHERE query LIKE 'route=%' AND keyword = '" . $this->db->escape($parts[0]) . "' " . $ml_mode);
        
        if (!empty($friendly_qry->row['query'])) {
          $this->request->get['route'] = str_replace('route=', '', $friendly_qry->row['query']);
          array_shift($parts);
          //return new Action($this->request->get['route']); // do not return to process other data
        }
      }
      */
      
      // Absolute url
      if ($this->config->get('mlseo_url_absolute')) {
        $fullUrl = (!empty($_SERVER['HTTPS']) ? 'https' : 'http').'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
        $fullUrl = str_replace(array($this->config->get('config_url'), $this->config->get('config_ssl')), '', $fullUrl);
        
        $searchWithWildcard = '';
        if (strpos($fullUrl, '?')) {
          $searchWithWildcard = " OR redirect = '" .  $this->db->escape(strstr($fullUrl, '?', true).'*') . "' ";
        } else {
          $searchWithWildcard = " OR redirect = '" .  $this->db->escape($fullUrl.'*') . "' ";
        }
        
        $urlAbsolute = $this->db->query("SELECT query, language_id FROM " . DB_PREFIX . "url_absolute WHERE redirect = '" . $this->db->escape($fullUrl) . "' " . $searchWithWildcard . " LIMIT 1")->row;
        
        if (!empty($urlAbsolute['query'])) {
          parse_str('route='.$urlAbsolute['query'], $this->request->get);
          $parts = array();
        }
      }
      
      if ($this->config->get('mlseo_tag') && !empty($parts[0]) && !empty($parts[1]) && $parts[0] === $this->config->get('mlseo_fpp_tag_'.$this->config->get('config_language_id'))) {
        $this->request->get['route'] = 'product/search';
        $this->request->get['tag'] = str_replace('-', ' ', $parts[1]);
        
        unset($parts[0], $parts[1]);
      }
      
      if ($this->config->get('mlseo_search') && !empty($parts[0]) && $parts[0] === $this->config->get('mlseo_fpp_search_'.$this->config->get('config_language_id'))) {
        $this->request->get['route'] = 'product/search';
        
        if (!empty($parts[1])) {
          $this->request->get['search'] = str_replace('-', ' ', urldecode($parts[1]));
          unset($parts[1]);
        }
        
        unset($parts[0]);
      }

				// Promotion landing: /special-offers/{seo_url} → information/promotions.info
				if (!empty($query['route']) && !empty($query['promotion_id'])) {
					$normalized_route = str_replace('|', '.', (string)$query['route']);
					if ($normalized_route === 'information/promotions.info') {
						$promotion_slug = $this->promotionLookUpSeoSlugById((int)$query['promotion_id']);
						if ($promotion_slug !== '') {
							$paths[] = [
								'keyword'    => self::PROMOTION_SEO_PATH_PREFIX . '/' . $promotion_slug,
								'sort_order' => 0,
								'key'        => 'promotion_id',
								'value'      => (string)(int)$query['promotion_id'],
							];
							unset($query['route'], $query['promotion_id']);
							$parts = array_values(array_filter(array_map(static function ($p) {
								$p = (string)$p;
								if (preg_match('/^route=(.+)$/', $p, $rm)) {
									$rn = str_replace('|', '.', urldecode($rm[1]));
									if ($rn === 'information/promotions.info') {
										return null;
									}
								}
								if (preg_match('/^promotion_id=\d+$/', $p)) {
									return null;
								}

								return $p;
							}, $parts)));
						}
					}
				}
      
      $seoIsCategory = false;
      
      $seoSortNames = $this->config->get('mlseo_sortname_'.$this->config->get('config_language_id')) ? $this->config->get('mlseo_sortname_'.$this->config->get('config_language_id')) : 'name|price|rating|model';
      $seoSortOrders = $this->config->get('mlseo_order_'.$this->config->get('config_language_id')) ? $this->config->get('mlseo_order_'.$this->config->get('config_language_id')) : 'asc|desc';
      $seoSortKeyword = $this->config->get('mlseo_sort_'.$this->config->get('config_language_id')) ? $this->config->get('mlseo_sort_'.$this->config->get('config_language_id')) : 'sort';
      
      $partsIteration = 0;
      
      foreach ($parts as $part) {
        $partsIteration++;
        
        if ($this->config->get('mlseo_enabled') && $this->config->get('mlseo_sort') && preg_match('~^'.$seoSortKeyword.'-('.$seoSortNames.')-('.$seoSortOrders.')$~', $part, $sortParts)) {
          $sortNames = explode('|', $seoSortNames);
          $sortOrders = explode('|', $seoSortOrders);
          
          if (count($sortNames) == 4) {
            if (isset($this->request->get['route']) && $this->request->get['route'] == 'product/special') {
              $sortKey = array_search($sortParts[1], array_combine(array('pd.name', 'ps.price', 'rating', 'p.model'), $sortNames));
            } else {
              $sortKey = array_search($sortParts[1], array_combine(array('pd.name', 'p.price', 'rating', 'p.model'), $sortNames));
            }
          }
          
          if (count($sortOrders) == 2) {
            $sortOrder = array_search($sortParts[2], array_combine(array('ASC', 'DESC'), $sortOrders));
          }
          
          if (isset($sortKey) && in_array($sortKey, array('pd.name', 'ps.price', 'p.price', 'rating', 'p.model'))) {
            $this->request->get['sort'] = $sortKey;
            $this->request->get['order'] = $sortOrder;
          
            continue;
          }
        }
        
        if ($this->config->get('mlseo_enabled') && $this->config->get('mlseo_sort') && preg_match('~^'.($this->config->get('mlseo_limit_'.$this->config->get('config_language_id')) ? $this->config->get('mlseo_limit_'.$this->config->get('config_language_id')) : 'limit').'-(\d{1,3})$~', $part, $sortParts)) {
          $this->request->get['limit'] = $sortParts[1];
          continue;
        }
        
        //if ($this->config->get('mlseo_enabled') && $this->config->get('mlseo_pagination') && (!empty($this->request->get['path']) || !empty($this->request->get['search']) || !empty($this->request->get['manufacturer_id']) || (isset($this->request->get['route']) && $this->request->get['route'] == 'product/special')) && preg_match('/page-(\d+)/', $part, $page)) {
        if ($this->config->get('mlseo_enabled') && $this->config->get('mlseo_pagination') && preg_match('/^page-(\d+)$/', $part, $page)) {
          $this->request->get['page'] = $page[1];
          continue;
        }
        
        if (!$this->config->get('mlseo_multistore') && $this->config->get('config_store_id')) {
          $currentSubStore = $this->config->get('config_store_id');
          $this->config->set('config_store_id', 0);
        }
      

        if ($part === '') continue;
        
        if (strpos('=', $part) === false) {
          //$part .= '='; // generate issue with direct keywords
        }
      
			$pair = explode('=', $part);

			if (isset($pair[0])) {
				$key = (string)$pair[0];
			}

			if (isset($pair[1])) {
				$value = (string)$pair[1];
			} else {
				$value = '';
			}

			$index = $key . '=' . $value;

			if (!isset($this->data[$language_id][$index])) {
				$this->data[$language_id][$index] = $this->model_design_seo_url->getSeoUrlByKeyValue((string)$key, (string)$value);
			}

			if ($this->data[$language_id][$index]) {
				$paths[] = $this->data[$language_id][$index];

				unset($query[$key]);
			}
		}


    if (isset($origLangId)) {
      $this->config->set('config_language_id', $origLangId);
    }
      
		$sort_order = [];

		foreach ($paths as $key => $value) {
			$sort_order[$key] = $modelToolSeoPackage->autoSortOrder($value);
		}

		array_multisort($sort_order, SORT_ASC, $paths);

		// Build the path
		$url .= str_replace('/index.php', '', $url_info['path']);

    $hasPath = false;
    
    foreach (${'paths'} as $res) {
      if ($res['keyword'] === '') continue;
      
      $hasPath = true;
    }
    
    if (!$hasPath) {
      $url .= '/';
    } else {
      $url = rtrim($url, '/');

      foreach ($paths as $result) {
        if ($result['keyword'] === '') continue;
        $url .= '/' . ltrim($result['keyword'], '/');
      }
    }

		$query = $this->unsetImpliedSeoRouteQuery($query, $paths);

		// Rebuild the URL query

        if ($this->config->get('advanced_sitemap_rewrite') && isset($link) && (strpos($link, 'extension/complete_seo/feed/advanced_sitemap|xsl'))) {
          return str_replace('&', '&amp;', $link);
        } else if ($this->config->get('advanced_sitemap_rewrite') && isset($query['route']) && strpos($query['route'], 'feed/advanced_sitemap') !== false) {
          if (substr($url, -1) == '/') {
            $url = substr($url, 0, -1);
          }
          
          $advStmpType = substr(strrchr($query['route'], '|'), 1);
          $sitemapFolder = '';
          
          if (!in_array($advStmpType, array('xslindex', 'xsl', 'xsl_grid'))) {
            if (isset($query['lang'])){
              $lang = '/'.$query['lang'];
            } else {
              $lang = '';
            }
            
            if (!$advStmpType || $advStmpType == 'advanced_sitemap') {
              $url .= $sitemapFolder.'/sitemap';
            } else {
              $url .= $lang . $sitemapFolder.'/sitemap-'.$advStmpType;
            }
            
            if (!empty($query['lang'])) {
              $url .= '-'.$query['lang'];
              unset($query['lang']);
            }
            
            if (!empty($query['page'])) {
              $url .= '-'.$query['page'];
              unset($query['page']);
            }
            
            $url .= '.xml';
            unset(${'query'}['route']);
          }
          
          $seoPkgNoFlag = 1;
        }
        
		if ($query) {
			$url .= '?' . str_replace(['%2F'], ['/'], http_build_query($query));
		}

		return $url;
	}
}
