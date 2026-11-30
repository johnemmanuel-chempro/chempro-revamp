<?php
namespace Opencart\Admin\Model\Extension\CompleteSeo\Catalog;

class SeoPackage extends \Opencart\System\Engine\Model {
  private $url_alias = 'seo_url';
  
  public function __construct($registry) {
    parent::__construct($registry);
    
    if (version_compare(VERSION, '3', '<')) {
      $this->url_alias = 'url_alias';
    }
  }
  
  public function getSeoDescriptions($type, $item_id) {
		$seo_description_data = array();
    
    $extra_select = '';
    
    if ($this->config->get('mlseo_enabled')) {
      if (version_compare(VERSION, '4', '>=')) {
        $extra_select = ",(SELECT keyword FROM " . DB_PREFIX . $this->url_alias . " u WHERE `key` = '".$this->db->escape($type)."' AND `value` = '".$this->db->escape($item_id)."' AND (u.language_id = d.language_id) AND (u.store_id = d.store_id) LIMIT 1) AS seo_keyword";
      } else if (version_compare(VERSION, '3', '>=') || ($this->config->get('mlseo_multistore') && $this->config->get('mlseo_ml_mode'))) {
        $extra_select = ",(SELECT keyword FROM " . DB_PREFIX . $this->url_alias . " u WHERE query = '".$this->db->escape($type)."_id=".$item_id."' AND (u.language_id = d.language_id) AND (u.store_id = d.store_id) LIMIT 1) AS seo_keyword";
      } else if ($this->config->get('mlseo_multistore')) {
        $extra_select = ",(SELECT keyword FROM " . DB_PREFIX . $this->url_alias . " u WHERE query = '".$this->db->escape($type)."_id=".$item_id."' AND (u.store_id = d.store_id) LIMIT 1) AS seo_keyword";
      } else if ($this->config->get('mlseo_ml_mode')) {
        $extra_select = ",(SELECT keyword FROM " . DB_PREFIX . $this->url_alias . " u WHERE query = '".$this->db->escape($type)."_id=".$item_id."' AND (u.language_id = d.language_id OR u.language_id = 0) LIMIT 1) AS seo_keyword";
      } else {
        $extra_select = ",(SELECT keyword FROM " . DB_PREFIX . $this->url_alias . " WHERE query = '".$this->db->escape($type)."_id=".$item_id."' LIMIT 1) AS seo_keyword";
      }
    }
    
    try {
     $query = $this->db->query("SELECT * ".$extra_select." FROM " . DB_PREFIX . "seo_".$type."_description d WHERE ".$this->db->escape($type)."_id = '" . (int)$item_id . "'");
 
      // if seo_desc does not exists at least get seo urls
      if (empty($query->rows)) {
        if (version_compare(VERSION, '4', '>=')) {
          $query = $this->db->query("SELECT *, keyword as seo_keyword FROM " . DB_PREFIX . $this->url_alias . " u WHERE `key` = '".$this->db->escape($type)."' AND `value` = '".$this->db->escape($item_id)."'");
        } else {
          $query = $this->db->query("SELECT *, keyword as seo_keyword FROM " . DB_PREFIX . $this->url_alias . " u WHERE query = '".$this->db->escape($type)."_id=".$item_id."'");
        }
      }
      
 		  foreach ($query->rows as $result) {
 			  $seo_description_data[(isset($result['store_id']) ? $result['store_id'] : 0)][$result['language_id']] = $result;
 		  }
    } catch (Exception $e) {
      echo '<div class="alert alert-danger" style="margin:20px"><i class="fa fa-exclamation-triangle"></i> The tables for extended SEO does not exist, please go at least once in module options in order to auto-create them</div>';
    }
    
		return $seo_description_data;
	}
  
  public function getCategorySeoV4($category_id, $language_id, $store_id = 0) {
    $this->load->model('catalog/category');
    
    $keyword = '';
    
    $catSeoData = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "seo_url` WHERE `key` = 'path' AND `value` = '" . $this->db->escape($this->getPath($category_id)) . "'");

		foreach ($query->rows as $result) {
			$catSeoData[$result['store_id']][$result['language_id']] = $result['keyword'];
		}

    
    if (isset($catSeoData[$store_id][$language_id])) {
      $catKeyword = $catSeoData[$store_id][$language_id];
      
      $pos = strrpos($catKeyword, '/');
      
      $keyword = ($pos !== false) ? substr($catKeyword, $pos + 1) : $catKeyword;
    }
    
    return $keyword;
  }
  
  public function setCategorySeoV4($category_id, $keyword, $language_id, $store_id = 0) {
    $this->load->model('catalog/category');
    $path_old = $this->getPath($category_id);
    
    $parentQuery = $this->db->query("SELECT parent_id FROM `" . DB_PREFIX . "category` WHERE `category_id` = '" . (int)$category_id . "'")->row;
    $parent_id = isset($parentQuery['parent_id']) ? $parentQuery['parent_id'] : 0;
    
    // Seo urls on categories need to be done differently to they include the full keyword path
		$path_parent = $this->getPath($parent_id);

		if (!$path_parent) {
			$path_new = $category_id;
		} else {
			$path_new = $path_parent . '_' . $category_id;
		}

		// Get old data to so we know what to replace
    $seo_url_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "seo_url` WHERE `key` = 'path' AND `value` = '" . $this->db->escape($this->getPath($category_id)) . "'");

		foreach ($query->rows as $result) {
			$seo_url_data[$result['store_id']][$result['language_id']] = $result['keyword'];
		}
    
		// Delete the old path
		$this->db->query("DELETE FROM `" . DB_PREFIX . "seo_url` WHERE `key` = 'path' AND `value` = '" . $this->db->escape($path_old) . "' AND `store_id` = '" . (int)$store_id . "' AND `language_id` = '" . (int)$language_id . "'");

		$this->load->model('design/seo_url');
    
    $parent_info = $this->model_design_seo_url->getSeoUrlByKeyValue('path', $path_parent, $store_id, $language_id);

    if ($parent_info) {
      $keyword = $parent_info['keyword'] . '/' . $keyword;
    }

    $this->db->query("INSERT INTO `" . DB_PREFIX . "seo_url` SET `store_id` = '" . (int)$store_id . "', `language_id` = '" . (int)$language_id . "', `key` = 'path', `value` = '" . $this->db->escape($path_new) . "', `keyword` = '" . $this->db->escape($keyword) . "'");

    // Update sub category seo urls
    if (isset($seo_url_data[$store_id][$language_id])) {
      $this->db->query("UPDATE `" . DB_PREFIX . "seo_url` SET `value` = CONCAT('" . $this->db->escape($path_new . '_') . "', SUBSTRING(`value`, " . (strlen($path_old . '_') + 1) . ")), `keyword` = CONCAT('" . $this->db->escape($keyword) . "', SUBSTRING(`keyword`, " . (strlen($seo_url_data[$store_id][$language_id]) + 1) . ")) WHERE `store_id` = '" . (int)$store_id . "' AND `language_id` = '" . (int)$language_id . "' AND `key` = 'path' AND `value` LIKE '" . $this->db->escape($path_old . '_%') . "'");
    }
  }
  
  public function getFormattedSeo($type, $data, $item_id = false, $method = 'edit', $currentKeywords = array()) {
    $res = array();
    
    if (version_compare(VERSION, '4', '>=')) {
      $this->load->model('extension/complete_seo/tool/seo_package');
      $modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
    } else {
      $this->load->model('tool/seo_package');
      $modelToolSeoPackage = $this->model_tool_seo_package;
    }
    
    $data[$type.'_id'] = $item_id; // add item id into dataset for use with patterns
    
    if (version_compare(VERSION, '4', '>=')) {
      foreach ($data[$type.'_seo_url'] as $store_id => $language) {
        foreach ($language as $language_id => $keyword) {
          $seo_kw = '';
          
          if (empty($keyword) && $this->config->get('mlseo_'.$method.'autourl')) {
            $seo_kw = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_url_pattern'), $language_id, $data, $store_id);
          } else if (!empty($keyword)) {
            $seo_kw = html_entity_decode($keyword, ENT_QUOTES, 'UTF-8');
          }
          
          if ($seo_kw) {
            $seo_kw = $modelToolSeoPackage->filter_seo($seo_kw, $type, $item_id, $language_id);
            
            if ($this->config->get('mlseo_backup')) {
              $currentKeyword = isset($currentKeywords[$store_id][$language_id]) ? $currentKeywords[$store_id][$language_id] : '';
              
              if ($currentKeyword && $currentKeyword != $seo_kw) {
                if ($type == 'product') {
                  $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/product&product_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                } else if ($type == 'category') {
                  $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/category&path=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                } else if ($type == 'information') {
                  $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'information/information&information_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                } else if ($type == 'manufacturer') {
                  $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/manufacturer&manufacturer_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                }
              }
            }
          }
          
          $res[$store_id][$language_id] = $seo_kw;
        }
      }
    } else {
      // main store urls
      foreach ($data[$type.'_description'] as $language_id => $value) {
        $seo_kw = '';
        
        if (empty($value['seo_keyword']) && $this->config->get('mlseo_'.$method.'autourl')) {
          $seo_kw = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_url_pattern'), $language_id, $data);
        } else if (!empty($value['seo_keyword'])) {
          $seo_kw = html_entity_decode($value['seo_keyword'], ENT_QUOTES, 'UTF-8');
        }
        
        if ($seo_kw) {
          $seo_kw = $modelToolSeoPackage->filter_seo($seo_kw, $type, $item_id, $language_id);
        }
        
        if ($this->config->get('mlseo_backup')) {
          $currentKeyword = isset($currentKeywords[0][$language_id]) ? $currentKeywords[0][$language_id] : '';
          
          if ($currentKeyword && $currentKeyword != $seo_kw) {
            $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/category&path=" . (int) $category_id . "', language_id = '" . (int) $language_id . "'");
          }
        }
        
        $res[0][$language_id] = $seo_kw;
      }
      
      // sub stores urls
      if ($this->config->get('mlseo_multistore')) {
        if (isset($data['seo_'.$type.'_description'])) {
          foreach ($data['seo_'.$type.'_description'] as $store_id => $languages) {
            foreach ($languages as $language_id => $value) {
              $seo_kw = '';
              
              if (empty($value['seo_keyword']) && $this->config->get('mlseo_'.$method.'autourl')) {
                $seo_kw = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_url_pattern'), $language_id, $data, $store_id);
              } else if (!empty($value['seo_keyword'])) {
                $seo_kw = html_entity_decode($value['seo_keyword'], ENT_QUOTES, 'UTF-8');
              }
              
              if ($seo_kw) {
                $seo_kw = $modelToolSeoPackage->filter_seo($seo_kw, $type, $item_id, $language_id);
                
                if ($this->config->get('mlseo_backup')) {
                  $currentKeyword = isset($currentKeywords[$store_id][$language_id]) ? $currentKeywords[$store_id][$language_id] : '';
                  
                  if ($currentKeyword && $currentKeyword != $seo_kw) {
                    if ($type == 'product') {
                      $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/product&product_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                    } else if ($type == 'category') {
                      $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/category&path=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                    } else if ($type == 'information') {
                      $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'information/information&information_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                    } else if ($type == 'manufacturer') {
                      $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/manufacturer&manufacturer_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                    }
                  }
                }
              }
              
              $res[$store_id][$language_id] = $seo_kw;
            }
          }
        }
      }
    }
    
    return $res;
  }
  
  public function setSeoDescriptions($type, $data, $item_id = false, $method = 'edit', $currentKeywords = array()) {
    if (!$this->config->get('mlseo_enabled')) return;
    
    if (!isset($data['seo_'.$type.'_description'])) return;
    
    if (version_compare(VERSION, '4', '>=')) {
      $this->load->model('extension/complete_seo/tool/seo_package');
      $modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
    } else {
      $this->load->model('tool/seo_package');
      $modelToolSeoPackage = $this->model_tool_seo_package;
    }
    
    $this->db->query("DELETE FROM " . DB_PREFIX . "seo_".$this->db->escape($type)."_description WHERE ".$this->db->escape($type)."_id = '" . (int)$item_id . "'");
    
    foreach ($data['seo_'.$type.'_description'] as $store_id => $languages) {
      foreach ($languages as $language_id => $value) {
        $data[$type.'_id'] = $item_id; // add item id into dataset for use with patterns
        
        $extra_fields = '';
        
        if (!(version_compare(VERSION, '4', '>=') && $type == 'category')) {
          $seo_kw = '';
          
          if (empty($value['seo_keyword']) && $this->config->get('mlseo_'.$method.'autourl')) {
            $seo_kw = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_url_pattern'), $language_id, $data, $store_id);
          } else if (!empty($value['seo_keyword'])) {
            $seo_kw = html_entity_decode($value['seo_keyword'], ENT_QUOTES, 'UTF-8');
          }
          
          
          if ($seo_kw) {
            $seo_kw = $modelToolSeoPackage->filter_seo($seo_kw, $type, $item_id, $language_id);
            
            if ($this->config->get('mlseo_backup')) {
              $currentKeyword = isset($currentKeywords[$store_id][$language_id]) ? $currentKeywords[$store_id][$language_id] : '';
              
              if ($currentKeyword && $currentKeyword != $seo_kw) {
                if ($type == 'product') {
                  $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/product&product_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                } else if ($type == 'category') {
                  $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/category&path=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                } else if ($type == 'information') {
                  $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'information/information&information_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                } else if ($type == 'manufacturer') {
                  $this->db->query("INSERT IGNORE INTO " . DB_PREFIX . "url_redirect SET query = '/" . $this->db->escape($currentKeyword) . "', redirect = 'product/manufacturer&manufacturer_id=" . (int) $item_id . "', language_id = '" . (int) $language_id . "'");
                }
              }
            }
          
            if (version_compare(VERSION, '4', '>=')) {
              $this->db->query("INSERT INTO " . DB_PREFIX . $this->url_alias . " SET `key` = '".$this->db->escape($type)."_id', `value` = '".(int)$item_id."', store_id = '" . (int)$store_id . "', language_id = '" . (int)$language_id . "', keyword = '" . $this->db->escape($seo_kw) . "'");
            } else if (version_compare(VERSION, '3', '>=') || ($this->config->get('mlseo_multistore') && $this->config->get('mlseo_ml_mode'))) {
              $this->db->query("INSERT INTO " . DB_PREFIX . $this->url_alias . " SET query = '".$this->db->escape($type)."_id=" . (int)$item_id . "', store_id = '" . (int)$store_id . "', language_id = '" . (int)$language_id . "', keyword = '" . $this->db->escape($seo_kw) . "'");
            } else if ($this->config->get('mlseo_multistore')) {
              $this->db->query("INSERT INTO " . DB_PREFIX . $this->url_alias . " SET query = '".$this->db->escape($type)."_id=" . (int)$item_id . "', store_id = '" . (int)$store_id . "', keyword = '" . $this->db->escape($seo_kw) . "'");
            } else if ($this->config->get('mlseo_ml_mode')) {
              $this->db->query("INSERT INTO " . DB_PREFIX . $this->url_alias . " SET query = '".$this->db->escape($type)."_id=" . (int)$item_id . "', language_id = '" . (int)$language_id . "', keyword = '" . $this->db->escape($seo_kw) . "'");
            } else {
              $this->db->query("INSERT INTO " . DB_PREFIX . $this->url_alias . " SET query = '".$this->db->escape($type)."_id=" . (int)$item_id . "', keyword = '" . $this->db->escape($seo_kw) . "'");
            }
            /*
            } else if ($type == 'manufacturer') {
              //$this->db->query("INSERT INTO " . DB_PREFIX . $this->url_alias . " SET query = '".$this->db->escape($type)."_id=" . (int)$item_id . "', keyword = '" . $this->db->escape($seo_kw) . "'");
              $this->db->query("INSERT INTO " . DB_PREFIX . $this->url_alias . " SET query = '".$this->db->escape($type)."_id=" . (int)$item_id . "', language_id = '" . (int)$language_id . "', keyword = '" . $this->db->escape($seo_kw) . "'");
            }
            */
          }
        }
        
        foreach (array('meta_title', 'meta_description', 'meta_keyword', 'description', 'seo_h1', 'seo_h2', 'seo_h3', 'image_title', 'image_alt') as $key) {
          if (!isset($value[$key])) {
            $value[$key] = '';
          }
        }
        
        if (empty($value['meta_title']) && $this->config->get('mlseo_'.$method.'autoseotitle')) {
          $value['meta_title'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_title_pattern'), $language_id, $data, $store_id);
        }
        if (!trim(strip_tags(html_entity_decode($value['description'], ENT_QUOTES, 'UTF-8'))) && $this->config->get('mlseo_'.$method.'autodesc')) {
          $value['description'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_full_desc_pattern'), $language_id, $data, $store_id);
        }
        if (empty($value['meta_description']) && $this->config->get('mlseo_'.$method.'autometadesc')) {
          $value['meta_description'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_description_pattern'), $language_id, $data, $store_id);
        }
        if (empty($value['meta_keyword']) && $this->config->get('mlseo_'.$method.'autometakeyword')) {
          $value['meta_keyword'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_keyword_pattern'), $language_id, $data, $store_id);
        }
        if (empty($value['seo_h1']) && $this->config->get('mlseo_'.$method.'autoh1')) {
          $value['seo_h1'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_h1_pattern'), $language_id, $data, $store_id);
        }
        if (empty($value['seo_h2']) && $this->config->get('mlseo_'.$method.'autoh2')) {
          $value['seo_h2'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_h2_pattern'), $language_id, $data, $store_id);
        }
        if (empty($value['seo_h3']) && $this->config->get('mlseo_'.$method.'autoh3')) {
          $value['seo_h3'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_h3_pattern'), $language_id, $data, $store_id);
        }
        if ($type == 'product') {
          if (empty($value['image_title']) && $this->config->get('mlseo_'.$method.'autoimgtitle')) {
            $value['image_title'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_image_title_pattern'), $language_id, $data, $store_id);
          }
          if (empty($value['image_alt']) && $this->config->get('mlseo_'.$method.'autoimgalt')) {
            $value['image_alt'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_image_alt_pattern'), $language_id, $data, $store_id);
          }
          
          $extra_fields .= ", image_alt = '" . $this->db->escape($value['image_alt']) . "', image_title = '" . $this->db->escape($value['image_title']) . "'";
        }
        // if (empty($value['tag']) && $this->config->get('mlseo_'.$method.'autotags')) {
          // $value['tag'] = $modelToolSeoPackage->{'transform'.ucfirst($type)}($this->config->get('mlseo_'.$type.'_tag_pattern'), $language_id, $data, $store_id);
        // }
        
        if (isset($value['description'])) {
          $extra_fields .= ", description = '" . $this->db->escape($value['description']) . "'";
        }
        
        if (isset($value['name'])) {
          $extra_fields .= ", name = '" . $this->db->escape($value['name']) . "'";
        }
        
        
        $this->db->query("INSERT INTO " . DB_PREFIX . "seo_".$this->db->escape($type)."_description SET ".$this->db->escape($type)."_id = '" . (int)$item_id . "', store_id = '" . (int)$store_id . "', language_id = '" . (int)$language_id . "', meta_title = '" . $this->db->escape($value['meta_title']) . "', meta_description = '" . $this->db->escape($value['meta_description']) . "', meta_keyword = '" . $this->db->escape($value['meta_keyword']) . "', seo_h1 = '" . $this->db->escape($value['seo_h1']) . "', seo_h2 = '" . $this->db->escape($value['seo_h2']) . "', seo_h3 = '" . $this->db->escape($value['seo_h3']) . "'" . $extra_fields);
      }
    }
  }
  
  public function getPath(int $category_id): string {
		return implode('_', array_column($this->getPaths($category_id), 'path_id'));
	}
  
	public function getPaths(int $category_id): array {
		$query = $this->db->query("SELECT `category_id`, `path_id`, `level` FROM `" . DB_PREFIX . "category_path` WHERE `category_id` = '" . (int)$category_id . "' ORDER BY `level` ASC");

		return $query->rows;
	}
}