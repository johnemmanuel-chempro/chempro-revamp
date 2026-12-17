<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Menu
 *
 * Can be called from $this->load->controller('common/menu');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Menu extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return string
	 */
	public function index(): string {
		$this->load->language('common/menu');

		// Category
		$this->load->model('catalog/category');

		// Product
		$this->load->model('catalog/product');

		$cache_key = 'menu.categories.' . (int)$this->config->get('config_store_id') . '.' . (int)$this->config->get('config_language_id');
		$data['categories'] = $this->cache->get($cache_key);
		
		$data['contact'] = $this->url->link('information/contact', 'language=' . $this->config->get('config_language'));
		$data['catalogue'] = $this->url->link('information/catalogue', 'language=' . $this->config->get('config_language'));
		$data['b2b'] = $this->url->link('information/b2b', 'language=' . $this->config->get('config_language'));

		$data['blog'] = $this->url->link('cms/blog', 'language=' . $this->config->get('config_language'));
		$data['prescription'] = $this->url->link('information/prescription', 'language=' . $this->config->get('config_language'));
		$data['restricted'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language').'&path=549');
		$data['compound'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language').'&path=71_548');
		$data['smoking'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->model_catalog_category->getSmokingCessationCategoryId());
		$data['animal_script'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language').'&path=71_459');
		$data['manufacturer'] = $this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language'));

		$data['on_sale'] = $this->url->link('product/special', 'language=' . $this->config->get('config_language'));
		$data['clearance'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language').'&path=553');
		$data['special_offers'] = $this->url->link('information/promotions', 'language=' . $this->config->get('config_language'));
		$data['campaign'] = $this->url->link('information/campaign', 'language=' . $this->config->get('config_language'));

		$data['campaign_name'] = 'Campaign';

		try {
			$this->load->model('information/campaign');

			$campaign_menu_name = $this->model_information_campaign->getMenuName();

			if ($campaign_menu_name !== '') {
				$data['campaign_name'] = $campaign_menu_name;
			}
		} catch (\Throwable $e) {
		}

		foreach ([
			'text_nav',
			'text_product',
			'text_clearance',
			'text_brand',
			'text_catalogue',
			'text_prescriptions',
			'text_compounding',
			'text_quit_smoking',
			'text_instore_services',
			'text_whats_on',
			'text_on_sale',
			'text_special_offers',
			'text_view_all',
			'text_shop_by_brand',
			'text_shop_all',
			'text_find_stores',
			'text_postcode',
			'text_use_location',
			'text_find_store',
			'text_search'
		] as $menu_key) {
			$data[$menu_key] = $this->language->get($menu_key);
		}

		$data['stores'] = $this->url->link('extension/store_locator/store/locator', 'language=' . $this->config->get('config_language'));
		$data['services'] = [];

		foreach (\Opencart\System\Library\Extension\StoreLocator\Locator::services($this->db) as $service) {
			$href = $data['stores'];
			$href .= (str_contains($href, '?') ? '&' : '?') . 'service=' . $service['id'];
			$data['services'][] = [
				'name' => $service['name'],
				'text' => $service['description'],
				'icon' => 'fa-solid ' . $service['icon'],
				'href' => $href
			];
		}

		$data['whats_on'] = [
			[
				'name' => $data['text_on_sale'],
				'href' => $data['on_sale']
			],
			[
				'name' => $data['text_special_offers'],
				'href' => $data['special_offers']
			],
			[
				'name' => $data['campaign_name'],
				'href' => $data['campaign']
			]
		];

			if (!$data['categories']) {
			$data['categories'] = [];

			// Fetch ALL categories in a single query, grouped by parent_id
			$categories_by_parent = $this->model_catalog_category->getAllCategoriesGroupedByParent();

			// Fetch ALL product counts in a single query (if product count display is enabled)
			$product_counts = [];

			if ($this->config->get('config_product_count')) {
				$product_counts = $this->model_catalog_product->getAllSubcategoryProductCounts();
			}

			$categories = $categories_by_parent[0] ?? [];

			foreach ($categories as $category) {
				// Level 2
				$children_data = [];
				$children = $categories_by_parent[$category['category_id']] ?? [];

				foreach ($children as $child) {
					// Level 3
					$level_3_children_data = [];
					$level_3_children = $categories_by_parent[$child['category_id']] ?? [];

					foreach ($level_3_children as $level_3_child) {
						// Level 4
						$level_4_children_data = [];
						$level_4_children = $categories_by_parent[$level_3_child['category_id']] ?? [];

						foreach ($level_4_children as $level_4_child) {
							$level_4_children_data[] = [
								'name' => $level_4_child['name'] . ($this->config->get('config_product_count') ? ' (' . ($product_counts[$level_4_child['category_id']] ?? 0) . ')' : ''),
								'href' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $category['category_id'] . '_' . $child['category_id'] . '_' . $level_3_child['category_id'] . '_' . $level_4_child['category_id'])
							];
						}

						$level_3_count = $product_counts[$level_3_child['category_id']] ?? 0;

						$level_3_children_data[] = [
							'name'    => $level_3_child['name'] . ($this->config->get('config_product_count') ? ' (' . $level_3_count . ')' : ''),
							'href'    => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $category['category_id'] . '_' . $child['category_id'] . '_' . $level_3_child['category_id']),
							'level_4' => $level_4_children_data,
							'count'   => $level_3_count
						];
					}

					$level_2_count = $product_counts[$child['category_id']] ?? 0;

					$children_data[] = [
						'name'    => $child['name'] . ($this->config->get('config_product_count') ? ' (' . $level_2_count . ')' : ''),
						'href'    => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $category['category_id'] . '_' . $child['category_id']),
						'level_3' => $level_3_children_data,
						'count'   => $level_2_count
					];
				}

				// Level 1
				$data['categories'][] = [
					'level_2' => $children_data,
					'href'    => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $category['category_id'])
				] + $category;
			}

			$this->cache->set($cache_key, $data['categories']);
		}

		$brand_key = 'menu.brands.' . (int)$this->config->get('config_store_id') . '.' . (int)$this->config->get('config_language_id');
		$data['brands'] = $this->cache->get($brand_key);

		if (!$data['brands']) {
			$data['brands'] = [];

			$module = $this->db->query("SELECT `setting` FROM `" . DB_PREFIX . "module` WHERE `code` = 'opencart.brands' ORDER BY `module_id` ASC LIMIT 1");
			$setting = $module->row ? json_decode($module->row['setting'], true) : [];
			$banner_id = (int)($setting['banner_id'] ?? 0);

			if ($banner_id) {
				$this->load->model('design/banner');
				$this->load->model('tool/image');

				$now = time();

				foreach ($this->model_design_banner->getBanner($banner_id) as $banner) {
					if (count($data['brands']) >= 8) {
						break;
					}

					$image = $this->model_tool_image->resize(html_entity_decode((string)($banner['image'] ?? ''), ENT_QUOTES, 'UTF-8'), 0, 0);

					if ($image === '') {
						continue;
					}

					$start = !empty($banner['start_date']) && $banner['start_date'] != '0000-00-00 00:00:00' ? strtotime($banner['start_date']) : 0;
					$end = !empty($banner['end_date']) && $banner['end_date'] != '0000-00-00 00:00:00' ? strtotime($banner['end_date']) : 0;

					if (($start && $now < $start) || ($end && $now > $end)) {
						continue;
					}

					$data['brands'][] = [
						'name'  => $banner['title'],
						'image' => $image,
						'href'  => $banner['link']
					];
				}
			}

			if ($data['brands']) {
				$this->cache->set($brand_key, $data['brands']);
			}
		}

		return $this->load->view('common/menu', $data);
	
	}
}
