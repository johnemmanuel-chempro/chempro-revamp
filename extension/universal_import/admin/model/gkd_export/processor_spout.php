<?php
namespace Opencart\Admin\Model\Extension\UniversalImport\GkdExport;

// spout 3
use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Common\Entity\Row;

// spout 2
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Writer\WriterFactory;
use Box\Spout\Common\Type;

class ProcessorSpout extends \Opencart\System\Engine\Model {
  
  static $MODEL_PATH = 'model_';
  static $LIBRARY_PATH = DIR_SYSTEM . 'library/';
  
  public function __construct($registry) {
		parent::__construct($registry);
    
    if (version_compare(VERSION, '4', '>=')) {
      self::$MODEL_PATH = 'model_extension_universal_import_';
      self::$LIBRARY_PATH = DIR_EXTENSION . 'universal_import/system/library/';
    }
    
    if (version_compare(PHP_VERSION, '8', '>=')) {
      require_once self::$LIBRARY_PATH.'vendor/autoload.php';
    } else if (version_compare(PHP_VERSION, '8', '>=')) {
      require_once self::$LIBRARY_PATH.'Spout3/Autoloader/autoload.php';
    } else {
      require_once self::$LIBRARY_PATH.'Spout/Autoloader/autoload.php';
    }
  }
  
  public function getFile($file, $create = false) {
    return $file;
  }
  
  public function closeFile($file) {}
  
  public function getTotalItems($config) {
    return $this->{self::$MODEL_PATH . 'gkd_export_driver_'.$config['export_type']}->getTotalItems($config);
  }
  
  public function writeHeader($file, $config) {
    
    if (version_compare(PHP_VERSION, '8', '>=')) {
      switch (pathinfo($file, PATHINFO_EXTENSION)) {
        case 'csv' :
          $writer = new \OpenSpout\Writer\CSV\Writer();
         break;
        case 'xls' :
        case 'xlsx' :
          $writer = new \OpenSpout\Writer\XLSX\Writer();
         break;
        case 'ods' :
          $writer = new \OpenSpout\Writer\ODS\Writer();
         break;
      }
    } else if (version_compare(PHP_VERSION, '8', '>=')) {
      switch (pathinfo($file, PATHINFO_EXTENSION)) {
        case 'csv' :
          $writer = WriterEntityFactory::createCSVWriter();
         break;
        case 'xls' :
        case 'xlsx' :
          $writer = WriterEntityFactory::createXLSXWriter();
         break;
        case 'ods' :
          $writer = WriterEntityFactory::createODSWriter();
         break;
      }
    } else {
      switch (pathinfo($file, PATHINFO_EXTENSION)) {
        case 'csv' :
          $writer = \WriterFactory::create(Type::CSV);
         break;
        case 'xls' :
        case 'xlsx' :
          $writer = \WriterFactory::create(Type::XLSX);
         break;
        case 'ods' :
          $writer = \Box\Spout\Writer\WriterFactory::create(Type::ODS);
         break;
      }
    }
    
    if (version_compare(PHP_VERSION, '8.1', '<')) {
      //$writer->setTempFolder(DIR_CACHE.'universal_import/');
    }
    
    //$writer->setCreator('GeekoDev Universal Import/Export');
    $writer->openToFile($file);
    
    $config['start'] = 0;
    $config['limit'] = 1;
    
    $columns = $this->{self::$MODEL_PATH . 'gkd_export_driver_'.$config['export_type']}->getItems($config);
    
    $col = 0;
    
    if (isset($columns[0])) {
      if (version_compare(PHP_VERSION, '8', '>=')) {
        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(array_keys($columns[0])));
      } else if (version_compare(PHP_VERSION, '8', '>=')) {
        $writer->addRow(WriterEntityFactory::createRowFromArray(array_keys($columns[0])));
      } else {
        $writer->addRow(array_keys($columns[0]));
      }
    }

    $writer->close();
  }
  
  public function writeBody($file, $config) {
    $items = $this->{self::$MODEL_PATH . 'gkd_export_driver_'.$config['export_type']}->getItems($config);
    
    $isExcel = false;
    
    if (version_compare(PHP_VERSION, '8', '>=')) {
      switch (pathinfo($file, PATHINFO_EXTENSION)) {
        case 'csv' :
          $reader = new \OpenSpout\Reader\CSV\Reader();
          $writer = new \OpenSpout\Writer\CSV\Writer();
         break;
        case 'xls' :
        case 'xlsx' :
          $reader = new \OpenSpout\Reader\XLSX\Reader();
          $writer = new \OpenSpout\Writer\XLSX\Writer();
          $isExcel = true;
         break;
        case 'ods' :
          $reader = new \OpenSpout\Reader\ODS\Reader();
          $writer = new \OpenSpout\Writer\ODS\Writer();
         break;
      }
    } else if (version_compare(PHP_VERSION, '8', '>=')) {
      $reader = ReaderEntityFactory::createReaderFromFile($file);
      
      switch (pathinfo($file, PATHINFO_EXTENSION)) {
        case 'csv' :
          $writer = WriterEntityFactory::createCSVWriter();
         break;
        case 'xls' :
        case 'xlsx' :
          $writer = WriterEntityFactory::createXLSXWriter();
          $isExcel = true;
         break;
        case 'ods' :
          $writer = WriterEntityFactory::createODSWriter();
         break;
      }
    } else {
      switch (pathinfo($file, PATHINFO_EXTENSION)) {
        case 'csv' :
          $reader = \ReaderFactory::create(Type::CSV);
          $writer = \WriterFactory::create(Type::CSV);
         break;
        case 'xls' :
        case 'xlsx' :
          $reader = \ReaderFactory::create(Type::XLSX);
          $writer = \WriterFactory::create(Type::XLSX);
          $isExcel = true;
         break;
        case 'ods' :
          $reader = \ReaderFactory::create(Type::ODS);
          $writer = \WriterFactory::create(Type::ODS);
         break;
      }
    }
    
    $reader->open($file);
    
    if (version_compare(PHP_VERSION, '8', '<')) {
      $reader->setShouldFormatDates(true);
      //$writer->setTempFolder(DIR_CACHE.'universal_import/');
    }
    
    //$writer->setCreator('GeekoDev Universal Import/Export');
    $writer->openToFile(DIR_CACHE.base64_encode($file));

    foreach ($reader->getSheetIterator() as $sheetIndex => $sheet) {
      if ($sheetIndex !== 1) {
        $writer->addNewSheetAndMakeItCurrent();
      }

      foreach ($sheet->getRowIterator() as $row) {
        //$writer->addRow(array_map(array($this, 'escapeLineBreaks'), $row));
        if (version_compare(PHP_VERSION, '8', '>=')) {
          $writer->addRow($row);
        } else if (version_compare(PHP_VERSION, '8', '>=')) {
          $writer->addRow(WriterEntityFactory::createRowFromArray($row));
        } else {
          $writer->addRows($row);
        }
      }
    }

    // check for too long description in excel export
    if ($isExcel) {
      foreach ($items as $k => $item) {
        foreach ($item as $k => $v) {
          if (substr($k, 0, 4) == 'desc' && strlen($v) > 32000) {
            echo "The '".$k."' field of following item is too long (>32k) and cannot be stored in excel field.\nTo fix that you must reduce description size or use another format to export your data (CSV or XML will work).\n\n";
            print_r($item);
            die;
          }
        }
      }
    }
    
    if (version_compare(PHP_VERSION, '8', '>=')) {
      foreach ($items as $row) {
        foreach ($row as $k => &$v) {
          if (is_array($v)) {
            $v = implode('|', $v);
          }
        }
        
        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues($row));
      }
    } else if (version_compare(PHP_VERSION, '8', '>=')) {
      foreach ($items as $row) {
        $writer->addRow(WriterEntityFactory::createRowFromArray($row));
      }
    } else {
      $writer->addRows($items);
    }
    
    $reader->close();
    $writer->close();
    
    unlink($file);
    rename(DIR_CACHE.base64_encode($file), $file);

    // return false when no more items
    return count($items);
  }
  
  public function writeFooter($fh) {}
  
  private function escapeLineBreaks($v) {
    return html_entity_decode(str_replace(array("\r\n","\n", "\r"), '', $v), ENT_QUOTES);
  }
}