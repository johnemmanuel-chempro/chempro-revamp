<?php
namespace Opencart\Admin\Model\Extension\UniversalImport\GkdExport;

class ProcessorCsv extends \Opencart\System\Engine\Model {
  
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
    $config['start'] = 0;
    $config['limit'] = 1;
    
    $columns = $this->{self::$MODEL_PATH . 'gkd_export_driver_'.$config['export_type']}->getItems($config);
    
    $delimiter = !empty($config['export_separator']) ? $config['export_separator'] : ',';
    
    if (isset($columns[0])) {
      $this->write_csv($fh, array_keys($columns[0]), $delimiter);
    }
  }
  
  public function writeBody($fh, $config) {
    $items = $this->{self::$MODEL_PATH . 'gkd_export_driver_'.$config['export_type']}->getItems($config);

    $delimiter = !empty($config['export_separator']) ? $config['export_separator'] : ',';
    
    $row = 0;
    
    foreach ($items as $item) {
      $this->write_csv($fh, $item, $delimiter);
      
      $row++;
    }
    
    // return false when no more items
    return count($items);
  }
  
  public function writeFooter($fh) {}
  
  private function write_csv($fh, array $fields, $delimiter = ',', $enclosure = '"', $mysql_null = false) {
    if ($delimiter == 'tab') {
      $delimiter = "\t";
    }
    
    fputcsv($fh, array_map(array($this, 'escapeLineBreaks'), $fields), $delimiter, $enclosure, '');
    
    return;
    /* write method with delimiter for numbers starting by 0 (to be able to view in excel)
    $delimiter_esc = preg_quote($delimiter, '/');
    $enclosure_esc = preg_quote($enclosure, '/');

    $output = array();
    foreach ($fields as $field) {
        if ($field === null && $mysql_null) {
            $output[] = 'NULL';
            continue;
        }
        
        if (is_numeric($field) && $field[0] === '0') {
          $output[] = $enclosure . $field . $enclosure;
        } else {
          $output[] = preg_match("/(?:${delimiter_esc}|${enclosure_esc}|\s)/", $field) ? (
              $enclosure . str_replace($enclosure, $enclosure . $enclosure, $field) . $enclosure
          ) : $field;
        }
    }

    fwrite($fh, join($delimiter, $output) . "\n");
    */
  }
  
  private function escapeLineBreaks($v) {
    if (!is_null($v) && is_scalar($v)) {
      return html_entity_decode(str_replace(array("\r\n","\n", "\r"), '', $v), ENT_QUOTES, 'UTF-8');
    } else {
      return '';
    }
    
    return $v;
    //return preg_replace("/\r*\n/", "\\n", $v);
  }
}