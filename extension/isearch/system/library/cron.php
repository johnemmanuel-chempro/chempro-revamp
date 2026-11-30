<?php
/**
 * Browser  : https://www.example.com/index.php?route=extension/isearch/module/isearch.refreshCache&module_id={module_id}
 * Terminal : php public_html/extension/isearch/system/library/cron.php {module_id}
 */

if (empty($argc)) exit;

$folder = dirname(dirname(dirname(dirname(dirname(__FILE__)))));

chdir($folder);

$_GET['route'] = 'extension/isearch/module/isearch.refreshCache';
$_GET['module_id'] =  $argv[1];

require_once('index.php');
