<?php
namespace Opencart\Catalog\Controller\Extension\Opencart\Module;
/**
 * Class featured_category
 *
 * @package Opencart\Catalog\Controller\Extension\Opencart\Module
 */
class FeaturedCategory extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @param array<string, mixed> $setting array of data
	 *
	 * @return string
	 */
	public function index(array $setting): string {
		$this->load->language('extension/opencart/module/featured_category');

		$data['categories'] = [];

		$this->load->model('catalog/category');

		$data['module_title'] = $setting['name'];

		// Image
		$this->load->model('tool/image');

		if (!empty($setting['featured_category'])) {
			$data['categories'] = array();

			$featured_category_alt = [];

			if (!empty($setting['featured_category_alt']) && is_array($setting['featured_category_alt'])) {
				$featured_category_alt = $setting['featured_category_alt'];
			}

			foreach ($setting['featured_category'] as $category_id) {
		
				$category_info = $this->model_catalog_category->getCategory($category_id);
				
				if ($category_info['image']) {
					$image = $this->model_tool_image->resize(html_entity_decode($category_info['image'], ENT_QUOTES, 'UTF-8'), 300, 300);
				} else {
					$image = $this->model_tool_image->resize('placeholder.png',  300, 300);
				}

				$thumb_alt = $featured_category_alt[$category_id] ?? '';

				if (!$thumb_alt) {
					$thumb_alt = $category_info['name'];
				}

				$data['categories'][] = [
					'category_id'  => $category_info['category_id'],
					'thumb'        => $image,
					'thumb_alt'    => $thumb_alt,
					'name'         => $category_info['name'],
					'description'  => oc_substr(trim(strip_tags(html_entity_decode($category_info['description'], ENT_QUOTES, 'UTF-8'))), 0, $this->config->get('config_product_description_length')) . '..',
					'href'         => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $category_info['category_id'])
				];
				
			}

		}

		if ($data['categories']) {
			return $this->load->view('extension/opencart/module/featured_category', $data);
		} else {
			return '';
		}
	}
}
