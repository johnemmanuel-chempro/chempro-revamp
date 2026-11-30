<?php
namespace Opencart\Admin\Model\Extension\UniversalImport\GkdExport;

class ProcessorJson extends \Opencart\System\Engine\Model {
  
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
    fwrite($fh, '[');
  }
  
  public function writeBody($fh, $config) {
    $items = $this->{self::$MODEL_PATH . 'gkd_export_driver_'.$config['export_type']}->getItems($config);

    $row = 0;
    
    foreach ($items as $item) {
      $addComa = ($row > 0 || empty($config['init'])) ? ',' : '';
      
      fwrite($fh, $addComa . json_encode($item));
      
      $row++;
    }
    
    // return false when no more items
    return count($items);
  }
  
  public function writeFooter($fh) {
    fwrite($fh, ']');
  }
}