<?php
namespace Opencart\Admin\Model\Extension\UniversalImport\GkdExport;

class ProcessorXml extends \Opencart\System\Engine\Model {
  
  static $MODEL_PATH = 'model_';
  static $LIBRARY_PATH = DIR_SYSTEM . 'library/';
  
  public function __construct($registry) {
		parent::__construct($registry);
    
    if (version_compare(VERSION, '4', '>=')) {
      self::$MODEL_PATH = 'model_extension_universal_import_';
      self::$LIBRARY_PATH = DIR_EXTENSION . 'universal_import/system/library/';
    }
  }
  
  public function getFile($file, $create = false) {
    if ($create) {
      $fh = fopen($file, 'w');
    } else {
      $fh = fopen($file, 'a');
    }
    
    return $fh;
  }
  
  public function closeFile($fh) {
    fclose($fh);
  }
  
  public function getTotalItems($config) {
    return $this->{self::$MODEL_PATH . 'gkd_export_driver_'.$config['export_type']}->getTotalItems($config);
  }
  
  public function writeHeader($fh, $config) {
    fwrite($fh, '<?xml version="1.0"?>'."\n".
                '<itemlist>'."\n".
                '<title>XML Export - '.date($this->language->get('datetime_format')).'</title>');
  }
  
  public function writeBody($fh, $config) {
    $products = $this->{self::$MODEL_PATH . 'gkd_export_driver_'.$config['export_type']}->getItems($config, false, true);

    $row = 0;
    
    foreach ($products as $product) {
      $output = "\n".'<item>';
      
      $nodeNames = false;
      
      if (!empty($config['export_fieldnames']) && trim($config['export_fieldnames'])) {
        $nodeNames = explode(',', $config['export_fieldnames']);
        $nodeNames = array_map('trim', $nodeNames);
      }
      
      $i = 0;
      
      foreach ($product as $k => $v) {
        if ($v !== '') {
          if (is_array($v)) {
            switch ($k) {
              case 'additional_images': $subnode = 'image'; break;
              case 'product_filter': $subnode = 'filter'; break;
              case 'product_attribute': $subnode = 'attribute'; break;
              case 'product_category': $subnode = 'category'; break;
              case 'product_discount': $subnode = 'discount'; break;
              case 'product_special': $subnode = 'special'; break;
              case 'product_option': $subnode = 'option'; break;
              case 'related_product_id': $subnode = 'id'; break;
              case 'related_product_name': $subnode = 'name'; break;
              case 'store': $subnode = 'store'; $k = 'stores'; break;
              case 'products': $subnode = 'product'; break;
              case 'totals': $subnode = 'total'; break;
              case 'car_parts': $subnode = 'part'; break;
              default: $subnode = 'item'; break;
            }
            
            if (is_array($v)) {
              $output .= "\n\t".'<'.$k.'>';
              
              foreach ($v as $arrKey => $arrValues) {
                if (is_array($arrValues)) {
                  if ($k == 'product_discount_') {
                    $subnode = str_replace(' ', '_', $arrKey);
                  }
                  
                  $output .= "\n\t\t".'<'.$subnode.'>';
                  
                  foreach ($arrValues as $subKey => $subVal) {
                    if (is_array($subVal) && $subKey == 'options') {
                      // options array                     
                      foreach ($subVal as $subVal2) {
                        $output .= "\n\t\t\t".'<option>';
                        foreach ($subVal2 as $optName => $optVal) {
                          $output .= "\n\t\t\t\t".'<'.$optName.'>'.str_replace('&', '&amp;', html_entity_decode($optVal, ENT_QUOTES, 'UTF-8')).'</'.$optName.'>';
                        }
                        $output .= "\n\t\t\t".'</option>';
                      }
                    }
                    if (is_scalar($subVal)) {
                      $output .= "\n\t\t\t".'<'.$subKey.'>'.str_replace('&', '&amp;', html_entity_decode($subVal, ENT_QUOTES, 'UTF-8')).'</'.$subKey.'>';
                    }
                  }
                  
                  $output .= "\n\t\t".'</'.$subnode.'>';
                } else if (is_scalar($arrValues)) {
                  if (in_array($k, array('product_category'))) {
                    $output .= "\n\t\t".'<'.$subnode.' id="'.(int) $arrKey.'"><![CDATA['.str_replace('&', '&amp;', html_entity_decode($arrValues, ENT_QUOTES, 'UTF-8')).']]></'.$subnode.'>';
                  } else {
                    $output .= "\n\t\t".'<'.$subnode.'><![CDATA['.str_replace('&', '&amp;', html_entity_decode($arrValues, ENT_QUOTES, 'UTF-8')).']]></'.$subnode.'>';
                  }
                }
              }
              
              $output .= "\n\t".'</'.$k.'>';
            } else {
              $values = explode('|', $v);
              $output .= "\n\t".'<'.$k.'>';
              foreach ($values as $value) {
                $output .= "\n\t\t".'<'.$subnode.'>'.str_replace(array('&', '<![CDATA[', ']]>'), array('&amp;', '', ''), html_entity_decode($value, ENT_QUOTES, 'UTF-8')).'</'.$subnode.'>';
              }
              $output .= "\n\t".'</'.$k.'>';
            }
          } else {
            if ($nodeNames && isset($nodeNames[$i])) {
              $k = $nodeNames[$i];
            }
            
            $v = !is_null($v) ? $v : ''; 
            
            $v = html_entity_decode($v, ENT_QUOTES, 'UTF-8');
            
            $k = preg_replace('/([^A-Za-z0-9_\-\.])|(\s)|(\t+)|(\c+)/', '', $k);
            
            if (strpos($v, '<') !== false || strpos($v, '&') !== false || strpos($v, '<![CDATA[') !== false || strpos($v, ']]>') !== false) {
              $output .= "\n\t".'<'.$k.'><![CDATA['.str_replace(array('&', '<![CDATA[', ']]>'), array('&amp;', '', ''), $v).']]></'.$k.'>';
            } else if (strpos($v, '<') !== false || strpos($v, '&') !== false) {
              $output .= "\n\t".'<'.$k.'><![CDATA['.str_replace('&', '&amp;', $v).']]></'.$k.'>';
            } else {
              $output .= "\n\t".'<'.$k.'>'.str_replace('&', '&amp;', $v).'</'.$k.'>';
            }
          //$output .= '<'.$k.'><![CDATA[' . htmlentities($v, ENT_QUOTES, 'UTF-8', 0) . ']]></'.$k.'>';
          }
        } else {
          $k = preg_replace('/([^A-Za-z0-9_\-\.])|(\s)|(\t+)|(\c+)/', '', $k);
          
          $output .= "\n\t".'<'.$k.'/>';
        }
        
        $i++;
      }
      
      $output .= "\n".'</item>';
      
      fwrite($fh, $output);
      
      $row++;
    }
    
    // return false when no more products
    return count($products);
  }
  
  public function writeFooter($fh) {
    fwrite($fh, '</itemlist>');
  }
  
}