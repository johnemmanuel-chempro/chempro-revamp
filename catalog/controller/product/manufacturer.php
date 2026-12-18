<?php
namespace Opencart\Catalog\Controller\Product;
/**
 * Class Manufacturer
 *
 * @package Opencart\Catalog\Controller\Product
 */
class Manufacturer extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('product/manufacturer');

		$this->load->model('catalog/manufacturer');

		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->setDescription($this->language->get('heading_description'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_brand'),
			'href' => $this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language'))
		];

		$data['categories'] = [];

		$results = $this->model_catalog_manufacturer->getManufacturers();

		// Single query to get product counts for all manufacturers
		$product_counts = $this->model_catalog_manufacturer->getTotalProductsGroupedByManufacturer();

		foreach ($results as $result) {
			$total_products = $product_counts[(int)$result['manufacturer_id']] ?? 0;

			if (is_numeric(oc_substr($result['name'], 0, 1))) {
				$key = '0 - 9';
			} else {
				$key = oc_substr(oc_strtoupper($result['name']), 0, 1);
			}

			if (!isset($data['categories'][$key])) {
				$data['categories'][$key]['name'] = $key;
				$data['categories'][$key]['href'] = $this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language'));
			}
			if($total_products > 0){
				$data['categories'][$key]['manufacturer'][] = ['href' => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $result['manufacturer_id'])] + $result;
			}
		}

		$data['letters'] = [];
		$data['banner_brands'] = [];
		$data['manufacturer_url'] = $this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language'));

		if (!empty($data['categories']['0 - 9']['manufacturer'])) {
			$data['categories']['0 - 9']['anchor'] = '0-9';
			$data['letters'][] = [
				'name' => '0-9',
				'href' => $data['manufacturer_url'] . '#0-9'
			];
		}

		foreach (range('A', 'Z') as $letter) {
			$href = '';

			if (!empty($data['categories'][$letter]['manufacturer'])) {
				$data['categories'][$letter]['anchor'] = $letter;
				$href = $data['manufacturer_url'] . '#' . $letter;
			}

			$data['letters'][] = [
				'name' => $letter,
				'href' => $href
			];
		}

		$module_query = $this->db->query("SELECT `setting` FROM `" . DB_PREFIX . "module` WHERE `code` = 'opencart.brands' ORDER BY `module_id` ASC LIMIT 1");

		if ($module_query->num_rows) {
			$module_setting = json_decode($module_query->row['setting'], true);
			$banner_id = (int)($module_setting['banner_id'] ?? 0);

			if ($banner_id) {
				$this->load->model('design/banner');
				$this->load->model('tool/image');

				$width = max(1, (int)($module_setting['width'] ?? 400));
				$height = max(1, (int)($module_setting['height'] ?? 300));
				$now = time();

				foreach ($this->model_design_banner->getBanner($banner_id) as $banner) {
					$image = html_entity_decode((string)$banner['image'], ENT_QUOTES, 'UTF-8');

					if (!is_file(DIR_IMAGE . $image)) {
						continue;
					}

					$start = ($banner['start_date'] == '0000-00-00 00:00:00' || empty($banner['start_date'])) ? null : strtotime($banner['start_date']);
					$end = ($banner['end_date'] == '0000-00-00 00:00:00' || empty($banner['end_date'])) ? null : strtotime($banner['end_date']);

					if (($start !== null && $now < $start) || ($end !== null && $now > $end)) {
						continue;
					}

					$data['banner_brands'][] = [
						'name'  => $banner['title'],
						'alt'   => !empty($banner['alt']) ? $banner['alt'] : $banner['title'],
						'href'  => $banner['link'],
						'image' => $this->model_tool_image->resize($image, $width, $height)
					];
				}
			}
		}

		$data['search_action'] = $this->url->link('common/search.redirect', 'language=' . $this->config->get('config_language'));

		$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));

		//canonical url for manufacturer list
		$this->document->addLink(
			$this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language')),
			'canonical'
		);

		// SEO Package - microdata for manufacturer list
		if ($this->config->get('mlseo_enabled')) {
			$this->load->model('extension/complete_seo/tool/seo_package');
			$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
			
			if ($this->config->get('mlseo_microdata')) {
				$this->document->addSeoMeta($modelToolSeoPackage->rich_snippet('microdata', 'manufacturer', $data));
			}
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$data['banner_image'] = 'image/catalog/elements/brands_banner.jpg';

		$this->response->setOutput($this->load->view('product/manufacturer_list', $data));
	}

	/**
	 * Info
	 *
	 * @return \Opencart\System\Engine\Action|null
	 */
	public function info(): ?\Opencart\System\Engine\Action {
		$this->load->language('product/manufacturer');

		if (isset($this->request->get['manufacturer_id'])) {
			$manufacturer_id = (int)$this->request->get['manufacturer_id'];
		} else {
			$manufacturer_id = 0;
		}

		if (isset($this->request->get['sort'])) {
			$sort = $this->request->get['sort'];
		} else {
			$sort = 'p.sort_order';
		}

		if (isset($this->request->get['order'])) {
			$order = $this->request->get['order'];
		} else {
			$order = 'ASC';
		}

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		if (isset($this->request->get['limit']) && (int)$this->request->get['limit']) {
			$limit = (int)$this->request->get['limit'];
		} else {
			$limit = (int)$this->config->get('config_pagination');
		}

		if (isset($this->request->get['manufacturer_product_search'])) {
			$filter_search = $this->request->get['manufacturer_product_search'];
		} else {
			$filter_search = '';
		}

		$this->load->model('catalog/manufacturer');

		$manufacturer_info = $this->model_catalog_manufacturer->getManufacturer($manufacturer_id);

		if ($manufacturer_info) {
			// SEO Package - enhanced meta for manufacturer
			$seoPageName = $this->config->get('mlseo_pagination_name_'.$this->config->get('config_language_id')) != 'mlseo_pagination_name_'.$this->config->get('config_language_id') ? $this->config->get('mlseo_pagination_name_'.$this->config->get('config_language_id')) : 'page';
			$page_suffix = (!empty($seoPageName) && !empty($this->request->get['page'])) ? ' - ' . $seoPageName . ' ' . $this->request->get['page'] : '';

			$meta_title = !empty($manufacturer_info['meta_title']) ? $manufacturer_info['meta_title'] : $manufacturer_info['name'];
			$meta_description = $manufacturer_info['meta_description'] ?? '';

			$this->document->setTitle($meta_title . $page_suffix);
			$this->document->setDescription($meta_description . $page_suffix);

			if (!empty($manufacturer_info['meta_keyword'])) {
				$this->document->setKeywords($manufacturer_info['meta_keyword']);
			}

			$data['breadcrumbs'] = [];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
			];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_brand'),
				'href' => $this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language'))
			];

			$url = '';

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}

			if (isset($this->request->get['limit'])) {
				$url .= '&limit=' . $this->request->get['limit'];
			}

			if (isset($this->request->get['manufacturer_product_search'])) {
				$url .= '&manufacturer_product_search=' . $this->request->get['manufacturer_product_search'];
			}

			$data['breadcrumbs'][] = [
				'text' => $manufacturer_info['name'],
				'href' => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . $url)
			];

			// SEO Package - heading title + seo fields + description
			$data['heading_title'] = !empty($manufacturer_info['seo_h1']) && $this->config->get('mlseo_enabled') ? $manufacturer_info['seo_h1'] : $manufacturer_info['name'];
			$data["heading_title"] .= (!empty($seoPageName) && !empty($this->request->get['page'])) ? ' - ' . $seoPageName . ' ' . $this->request->get['page'] : '';
			
			$data['seo_h1'] = !empty($manufacturer_info['seo_h1']) ? $manufacturer_info['seo_h1'] : '';
			$data['seo_h2'] = !empty($manufacturer_info['seo_h2']) ? $manufacturer_info['seo_h2'] : '';
			$data['seo_h3'] = !empty($manufacturer_info['seo_h3']) ? $manufacturer_info['seo_h3'] : '';
			$data['description'] = !empty($manufacturer_info['description']) ? html_entity_decode($manufacturer_info['description'], ENT_QUOTES, 'UTF-8') : '';

			// SEO Package - seo headings in manufacturer description
			$seoHeadings = $this->config->get('mlseo_headings');

			if ($this->config->get('mlseo_enabled') && is_array($seoHeadings)) {
				$extraTopDesc = $extraBottomDesc = '';

				foreach (['h1', 'h2', 'h3'] as $headingType) {
					$headingPos = $seoHeadings['manufacturer'][$headingType]['pos'] ?? '';
					$headingCss = $seoHeadings['manufacturer'][$headingType]['css'] ?? '';

					if ($headingPos === 'topdesc' && !empty($manufacturer_info['seo_' . $headingType])) {
						$extraTopDesc .= '<' . $headingType . ' class="seo_' . $headingType . '"' . ($headingCss ? ' style="' . $headingCss . '"' : '') . '>' . $manufacturer_info['seo_' . $headingType] . '</' . $headingType . '>';
					}

					if ($headingPos === 'botdesc' && !empty($manufacturer_info['seo_' . $headingType])) {
						$extraBottomDesc .= '<' . $headingType . ' class="seo_' . $headingType . '"' . ($headingCss ? ' style="' . $headingCss . '"' : '') . '>' . $manufacturer_info['seo_' . $headingType] . '</' . $headingType . '>';
					}
				}

				if ($this->config->get('mlseo_autolink') && $data['description']) {
					$autolinks = $this->db->query("SELECT * FROM " . DB_PREFIX . "url_autolink WHERE language_id = '" . (int)$this->config->get('config_language_id') . "'")->rows;

					foreach ($autolinks as $autolink) {
						if (empty($autolink['query'])) {
							continue;
						}

						$pattern = '/<a\b[^>]*>[^<]*<\/a>(*SKIP)(*FAIL)|\b(' . preg_quote($autolink['query'], '/') . ')\b/u';
						$replaced = preg_replace($pattern, '<a href="' . $autolink['redirect'] . '">$1</a>', $data['description']);

						if ($replaced !== null) {
							$data['description'] = $replaced;
						}
					}
				}

				$data['description'] = $extraTopDesc . $data['description'] . $extraBottomDesc;
			}

			// Banner Web / Mobile — dimensions reserved in template to prevent CLS
			$banner_web_w = 1920;
			$banner_web_h = 350;
			$banner_mobile_w = 1080;
			$banner_mobile_h = 1080;

			$data['banner_web_width'] = $banner_web_w;
			$data['banner_web_height'] = $banner_web_h;
			$data['banner_mobile_width'] = $banner_mobile_w;
			$data['banner_mobile_height'] = $banner_mobile_h;

			$this->load->model('tool/image');

			if (!empty($manufacturer_info['banner_web']) && is_file(DIR_IMAGE . html_entity_decode($manufacturer_info['banner_web'], ENT_QUOTES, 'UTF-8'))) {
				$data['banner_web'] = $this->model_tool_image->resize($manufacturer_info['banner_web'], $banner_web_w, $banner_web_h);
			} else {
				$data['banner_web'] = '';
			}

			if (!empty($manufacturer_info['banner_mobile']) && is_file(DIR_IMAGE . html_entity_decode($manufacturer_info['banner_mobile'], ENT_QUOTES, 'UTF-8'))) {
				$data['banner_mobile'] = $this->model_tool_image->resize($manufacturer_info['banner_mobile'], $banner_mobile_w, $banner_mobile_h);
			} else {
				$data['banner_mobile'] = '';
			}

			$data['text_compare'] = sprintf($this->language->get('text_compare'), isset($this->session->data['compare']) ? count($this->session->data['compare']) : 0);

			$data['compare'] = $this->url->link('product/compare', 'language=' . $this->config->get('config_language'));

			// Product
			$data['products'] = [];

			$filter_data = [
				'filter_manufacturer_id' => $manufacturer_id,
				'filter_category_search' => $filter_search,
				'sort'                   => $sort,
				'order'                  => $order,
				'start'                  => ($page - 1) * $limit,
				'limit'                  => $limit
			];

			// Product
			$this->load->model('catalog/product');

			// Image
			$this->load->model('tool/image');

			$language_id        = (int)$this->config->get('config_language_id');
			$psa_stock_status   = $this->config->get('psa_stock_status');
			$psa_product_qty    = max(1, (int)$this->config->get('psa_product_qty'));

			if (empty($psa_stock_status)){
				$psa_stock_status = array(0);
			}

			$product_labels = [];
			$this->load->model('extension/module/product_label');
			
			$results = $this->model_catalog_product->getProducts($filter_data);
			$gtm_index = 0;
			$gtm_view_items = [];
			foreach ($results as $result) {
				$saved_price = 0;
				if(isset($result) && $result === []) {
					continue;
				}

				$product_labels_det = [];

				$description = trim(strip_tags(html_entity_decode($result['description'] ?? '', ENT_QUOTES, 'UTF-8')));

				if (oc_strlen($description) > $this->config->get('config_product_description_length')) {
					$description = oc_substr($description, 0, $this->config->get('config_product_description_length')) . '..';
				}

				if ($result['image'] && is_file(DIR_IMAGE . html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'))) {
					$image = $result['image'];
				} else {
					$image = 'placeholder.png';
				}

				if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
					$price = $this->currency->format($this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$price = false;
				}

				if ((float)$result['special']) {
					$special = $this->currency->format($this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$special = false;
				}

				if ($this->config->get('config_tax')) {
					$tax = $this->currency->format((float)$result['special'] ? $result['special'] : $result['price'], $this->session->data['currency']);
				} else {
					$tax = false;
				}

				$tax_class_id = $result['tax_class_id'];

				if (!empty($result['special'])) {
					$price_with_tax   = $this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax'));
					$retail_with_tax  = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));
	
					$saved_price = $retail_with_tax - $price_with_tax;
				} else {
					$price_with_tax   = $this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax'));
					$retail_with_tax  = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));
	
					$saved_price = $retail_with_tax - $price_with_tax;
				}
				
				if($saved_price > 0){
					$saved_price = $this->currency->format($saved_price, $this->session->data['currency']);
				} else {
					$saved_price = 0;
				}

				if (($this->customer->isLogged() || !$this->config->get('config_customer_price')) && $result['retail_price'] > 0) {
					$data['retail_price'] = $this->currency->format($this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$data['retail_price'] = false;
				}

				$thumb_swap = false;
				if($result['nicotine_vaping'] == 1 || $result['smoking_cessation_device'] == 1){
					$thumb_swap = $this->model_tool_image->resize('quit.jpg', $this->config->get('config_image_thumb_width'), $this->config->get('config_image_thumb_height'));
				}

				$product_labels_det = $this->model_extension_module_product_label->getProductLabelsForDisplay($result['product_id'], $result);

				$price_numeric = $this->tax->calculate((float)($result['special'] ?: $result['price']), $result['tax_class_id'], $this->config->get('config_tax'));
				$product_link_query = 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'];

				$psa_m_rule 	= false;
				$psa_m_notify 	= false;
				if ($this->config->get('psa_manual_rule')) {
					$psa_m_rule = true;
					$is_notify = $this->db->query("SELECT count(*) as total FROM `" . DB_PREFIX . "out_of_stock_product` WHERE product_id = '".(int)$result['product_id']."'");
					if ($is_notify->row['total'] > 0) {
						$psa_m_notify = true;
					}
				}

				$notify_enable = ((!$psa_m_rule && ($result['quantity'] < $psa_product_qty) && ((in_array($result['stock_status_id'], $psa_stock_status)) || (in_array(0,$psa_stock_status)) ) || $psa_m_notify))? true : false;

				$product_data = [
					'thumb'       => $this->model_tool_image->resize($image, $this->config->get('config_image_product_width'), $this->config->get('config_image_product_height')),
					'description' => $description,
					'price'       => $price,
					'special'     => $special,
					'tax'         => $tax,
					'product_labels_det' => $product_labels_det,
					'saved_price' => $saved_price,
					'retail_price' => $data['retail_price'],
					'thumb_swap'  =>  $thumb_swap,
					'minimum'     => $result['minimum'] > 0 ? $result['minimum'] : 1,
					// 'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $result['manufacturer_id'] . '&product_id=' . $result['product_id']),
					'href'        => $this->url->link('product/product', $product_link_query),
					'gtm_price_numeric'  => $price_numeric,
					'gtm_index'          => $gtm_index,
					'gtm_item_list_name' => $data['heading_title'] ?? '',
					'gtm_item_list_id'   => 'manufacturer_' . ($this->request->get['manufacturer_id'] ?? ''),
					'button_cart'        => $notify_enable ? $this->config->get('psa_notifybtn_o'.$language_id) : $this->language->get('button_cart'),
					'notify_enable'      => $notify_enable ? true : false,
				] + $result;

				$data['products'][] = $this->load->controller('product/thumb', $product_data);
				$gtm_view_items[] = [
					'item_id'       => (string)$result['product_id'],
					'item_name'     => $result['name'],
					'item_brand'    => $result['manufacturer_name'] ?? '',
					'item_category' => '',
					'price'         => round($price_numeric, 2),
					'quantity'      => 1,
					'index'         => $gtm_index,
				];
				$gtm_index++;
			}

			$data['gtm_view_item_list'] = [
				'event'     => 'view_item_list',
				'ecommerce' => [
					'item_list_name' => $data['heading_title'] ?? '',
					'item_list_id'   => 'manufacturer_' . ($this->request->get['manufacturer_id'] ?? ''),
					'items'          => $gtm_view_items,
				]
			];

			$url = '';

			if (isset($this->request->get['manufacturer_product_search'])) {
				$url .= '&manufacturer_product_search=' . $this->request->get['manufacturer_product_search'];
			}

			if (isset($this->request->get['limit'])) {
				$url .= '&limit=' . $this->request->get['limit'];
			}

			$data['sorts'] = [];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_default'),
				'value' => 'p.sort_order-ASC',
				'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=p.sort_order&order=ASC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_name_asc'),
				'value' => 'pd.name-ASC',
				'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=pd.name&order=ASC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_name_desc'),
				'value' => 'pd.name-DESC',
				'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=pd.name&order=DESC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_price_asc'),
				'value' => 'p.price-ASC',
				'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=p.price&order=ASC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_price_desc'),
				'value' => 'p.price-DESC',
				'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=p.price&order=DESC' . $url)
			];

			if ($this->config->get('config_review_status')) {
				$data['sorts'][] = [
					'text'  => $this->language->get('text_rating_desc'),
					'value' => 'rating-DESC',
					'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=rating&order=DESC' . $url)
				];

				$data['sorts'][] = [
					'text'  => $this->language->get('text_rating_asc'),
					'value' => 'rating-ASC',
					'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=rating&order=ASC' . $url)
				];
			}

			$data['sorts'][] = [
				'text'  => $this->language->get('text_model_asc'),
				'value' => 'p.model-ASC',
				'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=p.model&order=ASC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_model_desc'),
				'value' => 'p.model-DESC',
				'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&sort=p.model&order=DESC' . $url)
			];

			$url = '';

			if (isset($this->request->get['manufacturer_product_search'])) {
				$url .= '&manufacturer_product_search=' . $this->request->get['manufacturer_product_search'];
			}

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			$data['limits'] = [];

			$limits = array_unique([$this->config->get('config_pagination'), 25, 50, 75, 100]);

			sort($limits);

			foreach ($limits as $value) {
				$data['limits'][] = [
					'text'  => $value,
					'value' => $value,
					'href'  => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . $url . '&limit=' . $value)
				];
			}

			$url = '';

			if (isset($this->request->get['manufacturer_product_search'])) {
				$url .= '&manufacturer_product_search=' . $this->request->get['manufacturer_product_search'];
			}

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['limit'])) {
				$url .= '&limit=' . $this->request->get['limit'];
			}

			$product_total = $this->model_catalog_product->getTotalProducts($filter_data);

			$data['pagination'] = $this->load->controller('common/pagination', [
				'total' => $product_total,
				'page'  => $page,
				'limit' => $limit,
				'url'   => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . $url . '&page={page}')
			]);

			$data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($product_total - $limit)) ? $product_total : ((($page - 1) * $limit) + $limit), $product_total, ceil($product_total / $limit));

			// https://developers.google.com/search/blog/2011/09/pagination-with-relnext-and-relprev
			if ($page == 1) {
				$this->document->addLink($this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id']), 'canonical');
			} else {
				$this->document->addLink($this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&page=' . $page), 'canonical');
			}

			if ($page > 1) {
				$this->document->addLink($this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . (($page - 2) ? '&page=' . ($page - 1) : '')), 'prev');
			}

			if ($limit && ceil($product_total / $limit) > $page) {
				$this->document->addLink($this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . '&page=' . ($page + 1)), 'next');
			}

			$data['sort'] = $sort;
			$data['order'] = $order;
			$data['limit'] = $limit;
			$data['search'] = $filter_search;

			$search_url = '';

			if (isset($this->request->get['manufacturer_id'])) {
				$search_url .= '&manufacturer_id=' . $this->request->get['manufacturer_id'];
			}

			if (isset($this->request->get['sort'])) {
				$search_url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$search_url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['limit'])) {
				$search_url .= '&limit=' . $this->request->get['limit'];
			}

			$data['search_url'] = html_entity_decode($this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . $search_url), ENT_QUOTES, 'UTF-8');

			$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));

			$data['column_left'] = $this->load->controller('common/column_left');
			$data['column_right'] = $this->load->controller('common/column_right');
			$data['content_top'] = $this->load->controller('common/content_top');
			$data['content_bottom'] = $this->load->controller('common/content_bottom');
			$data['footer'] = $this->load->controller('common/footer');
			$data['header'] = $this->load->controller('common/header');

			$this->response->setOutput($this->load->view('product/manufacturer_info', $data));
		} else {
			return new \Opencart\System\Engine\Action('error/not_found');
		}

		return null;
	}
}
