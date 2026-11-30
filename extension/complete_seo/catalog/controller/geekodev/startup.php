<?php
namespace Opencart\Catalog\Controller\Extension\CompleteSeo\Geekodev;

class Startup extends \Opencart\System\Engine\Controller {
  
	public function seoProcessEnd() {
    if (version_compare(VERSION, '4', '>=')) {
      require_once(DIR_EXTENSION.'complete_seo/catalog/model/tool/seo_package.php');
      $modelToolSeoPackage = new \Opencart\Catalog\Model\Extension\CompleteSeo\Tool\SeoPackage($this->registry);
    } else {
      $this->load->model('tool/seo_package');
      $modelToolSeoPackage = $this->model_tool_seo_package;
    }
    
    $modelToolSeoPackage->seoProcessEnd();
  }
}