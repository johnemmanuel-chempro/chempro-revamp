<?php
namespace Opencart\Catalog\Controller\Common;

/**
 * Class SmokingCessationMenu
 *
 * Can be called from $this->load->controller('common/smoking_cessation_menu', ['category_id' => $category_id]);
 *
 * @package Opencart\Catalog\Controller\Common
 */
class SmokingCessationMenu extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @param array<string, mixed> $setting optional; pass category_id to mark the active tab
	 *
	 * @return string
	 */
	public function index(array $setting = []): string {
		$this->load->model('catalog/category');

		$nrt_category_id = $this->model_catalog_category->getSmokingCessationNrtCategoryId();
		$sdc_category_id = $this->model_catalog_category->getSmokingCessationSdcCategoryId();
		$at_category_id = $this->model_catalog_category->getSmokingCessationAtCategoryId();

		$category_id = (int)($setting['category_id'] ?? 0);

		// Fallback: current category from SEO/path query (product/category pages)
		if (!$category_id && !empty($this->request->get['path'])) {
			$parts = explode('_', (string)$this->request->get['path']);
			$category_id = (int)array_pop($parts);
		}

		$data['NRT_menu_image'] = 'image/catalog/elements/smoking_cessation_menu/smoking_nrt.jpg';
		$data['SDC_menu_image'] = 'image/catalog/elements/smoking_cessation_menu/smoking_scd.jpg';
		$data['AT_menu_image'] = 'image/catalog/elements/smoking_cessation_menu/smoking_at.jpg';

		$lang = 'language=' . $this->config->get('config_language');

		$data['NRT_url'] = $this->url->link('product/category', $lang . '&path=' . $this->model_catalog_category->getSmokingCessationCategoryPath($nrt_category_id));
		$data['SDC_url'] = $this->url->link('product/category', $lang . '&path=' . $this->model_catalog_category->getSmokingCessationCategoryPath($sdc_category_id));
		$data['AT_url'] = $this->url->link('product/category', $lang . '&path=' . $this->model_catalog_category->getSmokingCessationCategoryPath($at_category_id));

		if ($category_id === (int)$nrt_category_id) {
			$data['smoking_cessation_selected'] = 'NRT';
		} elseif ($category_id === (int)$sdc_category_id) {
			$data['smoking_cessation_selected'] = 'SDC';
		} elseif ($category_id === (int)$at_category_id) {
			$data['smoking_cessation_selected'] = 'AT';
		} else {
			$data['smoking_cessation_selected'] = '';
		}

		$data['has_access_to_smoking_cessation'] = $this->model_catalog_category->hasAccessIfSmokingCessation((int)$at_category_id);

		return $this->load->view('common/smoking_cessation_menu', $data);
	}
}
