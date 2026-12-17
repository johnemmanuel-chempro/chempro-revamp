<?php
namespace Opencart\Catalog\Controller\Product;
/**
 * Class Product
 *
 * @package Opencart\Catalog\Controller\Product
 */
class Product extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return ?\Opencart\System\Engine\Action
	 */
	public function index(): ?\Opencart\System\Engine\Action {
		$this->load->language('product/product');

		if (isset($this->request->get['product_id'])) {
			$product_id = (int)$this->request->get['product_id'];
		} else {
			$product_id = 0;
		}

		$this->document->addStyle('catalog/view/javascript/jquery/slick/slick.min.css');
    	$this->document->addScript('catalog/view/javascript/jquery/slick/slick.min.js', 'footer');

		$this->load->model('catalog/product');

		$product_info = $this->model_catalog_product->getProduct($product_id);

		if ($product_info) {
			// Freebie products are not viewable (promotion freebies only)
			if ((int)($product_info['freebie'] ?? 0) === 1) {
				return new \Opencart\System\Engine\Action('error/not_found');
			}
			if ((int)($product_info['medcan'] ?? 0) === 1) {
				$this->load->model('catalog/category');

				$medcan_access_category_id = 549;

				if (!$this->customer->isLogged()) {
					return new \Opencart\System\Engine\Action('error/not_found');
				}

				if (!$this->model_catalog_category->hasApprovedAccessToCategoryId($medcan_access_category_id)) {
					return new \Opencart\System\Engine\Action('error/not_found');
				}
			}

			// SEO Package - enhanced title with image alt/title support
			if ($this->config->get('mlseo_enabled')) {
				$this->document->setTitle(!empty($product_info['meta_title']) ? $product_info['meta_title'] : $product_info['name']);
				if (version_compare(VERSION, '2', '>=')) {
					$data['image_alt'] = !empty($product_info['image_alt']) ? $product_info['image_alt'] : '';
					$data['image_title'] = !empty($product_info['image_title']) ? $product_info['image_title'] : '';
				}
			} else {
				$this->document->setTitle($product_info['meta_title']);
			}

			$this->document->setDescription($product_info['meta_description']);
			$this->document->setKeywords($product_info['meta_keyword']);
			$this->document->addLink($this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id), 'canonical');

			

			$data['breadcrumbs'] = [];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
			];

			// Category
			$this->load->model('catalog/category');

		// SEO Package - path manager
		/*
		if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/complete_seo/tool/path_manager');
			$modelToolPathManager = $this->model_extension_complete_seo_tool_path_manager;
		} else {
			$this->load->model('tool/path_manager');
			$modelToolPathManager = $this->model_tool_path_manager;
		}
		*/
		// SEO Package - full product path breadcrumbs
		if (isset($this->request->get['product_id']) && ((!isset($this->request->get['path']) && $this->config->get('mlseo_fpp_breadcrumbs') == '1') || ($this->config->get('mlseo_fpp_breadcrumbs') == '2')) && is_array($this->request->get)) {
			unset($this->request->get['path']);
			$this->request->get = $modelToolPathManager->getFullProductPath($this->request->get['product_id'], true) + $this->request->get;
		}

		if (isset($this->request->get['path'])) {
				$path = '';

				$parts = explode('_', (string)$this->request->get['path']);

				$category_id = (int)array_pop($parts);

				foreach ($parts as $path_id) {
					if (!$path) {
						$path = $path_id;
					} else {
						$path .= '_' . $path_id;
					}

					$category_info = $this->model_catalog_category->getCategory((int)$path_id);

					if ($category_info) {
						$data['breadcrumbs'][] = [
							'text' => $category_info['name'],
							'href' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $path)
						];
					}
				}

				// Set the last category breadcrumb
				$category_info = $this->model_catalog_category->getCategory($category_id);

				if ($category_info) {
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

				$data['breadcrumbs'][] = [
					'text' => $category_info['name'],
					'href' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->request->get['path'] . (!isset($this->request->get['manufacturer_id']) && !isset($this->request->get['search']) && !isset($this->request->get['tag']) ? $url : ''))
				];
			}
		}

		// Manufacturer
			$this->load->model('catalog/manufacturer');

			if (isset($this->request->get['manufacturer_id'])) {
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

				$manufacturer_info = $this->model_catalog_manufacturer->getManufacturer($this->request->get['manufacturer_id'] ?? 0);

				if ($manufacturer_info) {
					$data['breadcrumbs'][] = [
						'text' => $manufacturer_info['name'],
						'href' => $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $this->request->get['manufacturer_id'] . $url)
					];
				}
			}

			if (isset($this->request->get['search']) || isset($this->request->get['tag'])) {
				$url = '';

				if (isset($this->request->get['search'])) {
					$url .= '&search=' . $this->request->get['search'];
				}

				if (isset($this->request->get['tag'])) {
					$url .= '&tag=' . $this->request->get['tag'];
				}

				if (isset($this->request->get['description'])) {
					$url .= '&description=' . $this->request->get['description'];
				}

				if (isset($this->request->get['category_id'])) {
					$url .= '&category_id=' . $this->request->get['category_id'];
				}

				if (isset($this->request->get['sub_category'])) {
					$url .= '&sub_category=' . $this->request->get['sub_category'];
				}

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

				$data['breadcrumbs'][] = [
					'text' => $this->language->get('text_search'),
					'href' => $this->url->link('product/search', 'language=' . $this->config->get('config_language') . $url)
				];
			}

			$url = '';

			if (isset($this->request->get['path'])) {
				$url .= '&path=' . $this->request->get['path'];
			}

			if (isset($this->request->get['filter'])) {
				$url .= '&filter=' . $this->request->get['filter'];
			}

			if (isset($this->request->get['manufacturer_id'])) {
				$url .= '&manufacturer_id=' . $this->request->get['manufacturer_id'];
			}

			if (isset($this->request->get['search'])) {
				$url .= '&search=' . $this->request->get['search'];
			}

			if (isset($this->request->get['tag'])) {
				$url .= '&tag=' . $this->request->get['tag'];
			}

			if (isset($this->request->get['description'])) {
				$url .= '&description=' . $this->request->get['description'];
			}

			if (isset($this->request->get['category_id'])) {
				$url .= '&category_id=' . $this->request->get['category_id'];
			}

			if (isset($this->request->get['sub_category'])) {
				$url .= '&sub_category=' . $this->request->get['sub_category'];
			}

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

			$data['breadcrumbs'][] = [
				'text' => $product_info['name'],
				'href' => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . $url . '&product_id=' . $product_id)
			];

			$this->document->setTitle($product_info['meta_title']);
			$this->document->setDescription($product_info['meta_description']);
			$this->document->setKeywords($product_info['meta_keyword']);
			$this->document->addLink($this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id), 'canonical');

			$this->document->addScript('catalog/view/javascript/jquery/magnific/jquery.magnific-popup.min.js', 'footer');
			$this->document->addStyle('catalog/view/javascript/jquery/magnific/magnific-popup.css');

			$data['heading_title'] = $product_info['name'];

			// SEO Package - heading title override + seo headings + meta robots + reviews + last-modified
			if ($this->config->get('mlseo_fpp_noprodbreadcrumb')) {
				array_pop($data['breadcrumbs']);
			}
			
			$data["heading_title"] = !empty($product_info['seo_h1']) && $this->config->get('mlseo_enabled') ? $product_info['seo_h1'] : $product_info['name'];
			$data['seo_h1'] = !empty($product_info['seo_h1']) ? $product_info['seo_h1'] : '';
			$data['seo_h2'] = !empty($product_info['seo_h2']) ? $product_info['seo_h2'] : '';
			$data['seo_h3'] = !empty($product_info['seo_h3']) ? $product_info['seo_h3'] : '';
			
			$this->load->model('catalog/review');
			
			$data['seo_reviews'] = '';
			
			if ($this->config->get('mlseo_reviews')) {
				$gkd_seo_reviews = $this->model_catalog_review->getReviewsByProductId($this->request->get['product_id'], 0, (int)$this->config->get('mlseo_reviews'));
				
				if (count($gkd_seo_reviews)) {
					$data['seo_reviews'] .= '<div class="seo_reviews">';
					foreach ($gkd_seo_reviews as $review) {
						$data['seo_reviews'] .= '<table class="table table-striped table-bordered seo_review">';
						$data['seo_reviews'] .= '<tr>';
						$data['seo_reviews'] .= '  <td style="width: 50%;"><strong>' . $review['author']. '</strong></td>';
						$data['seo_reviews'] .= '  <td class="text-right">' . $review['date_added']. '</td>';
						$data['seo_reviews'] .= '</tr>';
						$data['seo_reviews'] .= '<tr>';
						$data['seo_reviews'] .= '  <td colspan="2"><p>' . $review['text']. '</p>';
						for ($i = 1; $i <= 5; $i++) { 
							if ($review['rating'] < $i) {
								$data['seo_reviews'] .= '    <span class="fa fa-stack"><i class="fa fa-star-o fa-stack-2x"></i></span>';
							} else {
								$data['seo_reviews'] .= '    <span class="fa fa-stack"><i class="fa fa-star fa-stack-2x"></i><i class="fa fa-star-o fa-stack-2x"></i></span>';
							}
						}
						$data['seo_reviews'] .= '  </td>';
						$data['seo_reviews'] .= '</tr>';
						$data['seo_reviews'] .= '</table>';
					}
					$data['seo_reviews'] .= '</div>';
				}
			}
			
			if (!empty($product_info['meta_robots'])) {
				$this->document->addSeoMeta('<meta name="robots" content="'.$product_info['meta_robots'].'"/>'."\n");
			}
			
			if ($this->config->get('mlseo_header_lm_product')) {
				$array_lm = array(strtotime($product_info['date_modified']));
				
				if (strtotime($product_info['date_available']) < strtotime(date('Y-m-d'))) {
					$array_lm[] = strtotime($product_info['date_available']);
				}
				
				$special_query = $this->db->query("SELECT date_start, date_end FROM " . DB_PREFIX . "product_special ps WHERE ps.product_id = '".(int)$product_id."' AND ps.customer_group_id = '" . (int)$this->config->get('config_customer_group_id') . "' AND ((ps.date_start = '0000-00-00' OR ps.date_start < NOW()) AND (ps.date_end = '0000-00-00' OR ps.date_end > NOW()))")->row;
				
				if (!empty($special_query['date_start']) && strtotime($special_query['date_start']) < strtotime(date('Y-m-d'))) {
					$array_lm[] = strtotime($special_query['date_start']);
				}
				
				if (!empty($special_query['date_end']) && strtotime($special_query['date_end']) < strtotime(date('Y-m-d'))) {
					$array_lm[] = strtotime($special_query['date_end']);
				}
				
				$review_query = $this->db->query("SELECT date_modified FROM " . DB_PREFIX . "review WHERE product_id = '" . (int)$product_id . "' AND status = '1' ORDER BY date_modified DESC LIMIT 1")->row;
				
				if (!empty($review_query['date_modified']) && strtotime($review_query['date_modified']) < strtotime(date('Y-m-d'))) {
					$array_lm[] = strtotime($review_query['date_modified']);
				}
				
				$gkd_header_lm_date = max($array_lm);
				
				$this->response->addHeader('Last-Modified: '.date('D, d M Y H:i:s', $gkd_header_lm_date).' GMT');
			}

			$data['text_minimum'] = sprintf($this->language->get('text_minimum'), $product_info['minimum']);
			$data['text_login'] = sprintf($this->language->get('text_login'), $this->url->link('account/login', 'language=' . $this->config->get('config_language')), $this->url->link('account/register', 'language=' . $this->config->get('config_language')));
			$data['text_reviews'] = sprintf($this->language->get('text_reviews'), (int)$product_info['reviews']);

			$data['tab_review'] = sprintf($this->language->get('tab_review'), $product_info['reviews']);

			$data['error_upload_size'] = sprintf($this->language->get('error_upload_size'), $this->config->get('config_file_max_size'));

			$data['config_file_max_size'] = ((int)$this->config->get('config_file_max_size') * 1024 * 1024);

			$this->session->data['upload_token'] = oc_token(32);

			$data['upload'] = $this->url->link('tool/upload', 'language=' . $this->config->get('config_language') . '&upload_token=' . $this->session->data['upload_token']);

			$data['product_id'] = $product_id;

			$manufacturer_info = $this->model_catalog_manufacturer->getManufacturer($product_info['manufacturer_id'] ?? 0);

			if ($manufacturer_info) {
				$data['manufacturer'] = $manufacturer_info['name'];
			} else {
				$data['manufacturer'] = '';
			}

			$data['manufacturers'] = $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $product_info['manufacturer_id']);
			$data['model'] = $product_info['model'];

			$data['expiration_date'] = '';
			$expiration_raw = $product_info['expiration_date'] ?? '';

			if ($expiration_raw && $expiration_raw !== '0000-00-00') {
				$data['expiration_date'] = date('M d, Y', strtotime($expiration_raw));
			}

			$data['product_codes'] = [];

			$results = $this->model_catalog_product->getCodes($product_id);

			foreach ($results as $result) {
				if ($result['status']) {
					$data['product_codes'][] = $result;
				}
			}

			$data['reward'] = $product_info['reward'];
			$data['points'] = $product_info['points'];
			$data['description'] = html_entity_decode($product_info['description'] ?? '', ENT_QUOTES, 'UTF-8');

			// SEO Package - seo headings in description
			$seoHeadings = $this->config->get('mlseo_headings');
			
			if ($this->config->get('mlseo_enabled')) {
				$extraTopDesc = $extraBottomDesc = '';
				
				foreach (array('h1', 'h2', 'h3') as $headingType) {
					if (!empty($seoHeadings['product'][$headingType]['pos']) && !empty($product_info['seo_'.$headingType]) && $seoHeadings['product'][$headingType]['pos'] == 'topdesc') {
						$extraTopDesc .= '<'.$headingType.' class="seo_'.$headingType.'"'.(!empty($seoHeadings['product'][$headingType]['css']) ? ' style="'.$seoHeadings['product'][$headingType]['css'].'"' : '').'>'.$product_info['seo_'.$headingType].'</'.$headingType.'>';
					}
					
					if (!empty($seoHeadings['product'][$headingType]['pos']) && !empty($product_info['seo_'.$headingType]) && $seoHeadings['product'][$headingType]['pos'] == 'botdesc') {
						$extraBottomDesc .= '<'.$headingType.' class="seo_'.$headingType.'"'.(!empty($seoHeadings['product'][$headingType]['css']) ? ' style="'.$seoHeadings['product'][$headingType]['css'].'"' : '').'>'.$product_info['seo_'.$headingType].'</'.$headingType.'>';
					}
				}
				
				if ($this->config->get('mlseo_autolink')) {
					$autolinks = $this->db->query("SELECT * FROM " . DB_PREFIX . "url_autolink WHERE language_id = '". (int)$this->config->get('config_language_id') . "'")->rows;
					
					foreach ($autolinks as $autolink) {
						$data["description"] = preg_replace('/<a\b[^>]*>[^<]*<\/a>(*SKIP)(*FAIL)|\b('.$autolink['query'].')\b/u', '<a href="'.$autolink['redirect'].'">$1</a>', $data['description']);
					}
				}
				
				$data["description"] = $extraTopDesc . $data['description'] . $extraBottomDesc;
			}

			$data['quick_facts'] = html_entity_decode($product_info['quick_facts'] ?? '', ENT_QUOTES, 'UTF-8');
			$data['ingredients'] = html_entity_decode($product_info['ingredients'] ?? '', ENT_QUOTES, 'UTF-8');
			$data['directions'] = html_entity_decode($product_info['directions'] ?? '', ENT_QUOTES, 'UTF-8');
			$data['warnings'] = html_entity_decode($product_info['warnings'] ?? '', ENT_QUOTES, 'UTF-8');
			$data['how_to'] = html_entity_decode($product_info['howto'] ?? '', ENT_QUOTES, 'UTF-8');
			// Stock Status
			if ($product_info['quantity'] <= 0) {
				$stock_status_id = $product_info['stock_status_id'];
			} elseif (!$this->config->get('config_stock_display')) {
				$stock_status_id = (int)$this->config->get('config_stock_status_id');
			} else {
				$stock_status_id = 0;
			}

			// Stock Status
			$this->load->model('localisation/stock_status');

			$stock_status_info = $this->model_localisation_stock_status->getStockStatus($stock_status_id);


			if ($product_info['quantity'] > 0) {
				$data['stock_status'] = "In Stock";
			} else {
				$data['stock_status'] = $stock_status_info['name'];
			}

			$data['stock_quantity'] = $product_info['quantity'];

			$data['sale_end'] = '';

			$sale_query = $this->db->query("SELECT `date_end` FROM `" . DB_PREFIX . "product_discount` WHERE `product_id` = '" . (int)$product_id . "' AND `customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `quantity` = '1' AND ((`date_start` = '0000-00-00' OR `date_start` < NOW()) AND (`date_end` = '0000-00-00' OR `date_end` > NOW())) ORDER BY `special` DESC, `priority` ASC, `price` ASC LIMIT 1");

			if (!empty($sale_query->row['date_end']) && $sale_query->row['date_end'] != '0000-00-00') {
				$data['sale_end'] = date('M d, Y', strtotime($sale_query->row['date_end'] . ' -1 day'));
			}

			$data['rating'] = (int)$product_info['rating'];
			$data['review_count'] = (int)$product_info['reviews'];
			$data['review_status'] = (int)$this->config->get('config_review_status');
			$data['review'] = $this->load->controller('product/review');
			$data['price_match'] = $this->url->link('information/price_match', 'language=' . $this->config->get('config_language'));
			$data['delivery_info'] = $this->url->link('information/information', 'language=' . $this->config->get('config_language') . '&information_id=4');

			$data['wishlist'] = $this->url->link('account/wishlist', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
			$data['wishlist_add'] = $this->url->link('account/wishlist.add', 'language=' . $this->config->get('config_language'));
			$data['customer_token'] = $this->session->data['customer_token'] ?? '';
			$data['compare_add'] = $this->url->link('product/compare.add', 'language=' . $this->config->get('config_language'));

			// Check if product is already in wishlist
			$data['in_wishlist'] = false;

			if ($this->customer->isLogged()) {
				$this->load->model('account/wishlist');

				$wishlist = $this->model_account_wishlist->getWishlist($this->customer->getId());

				foreach ($wishlist as $wishlist_item) {
					if ($wishlist_item['product_id'] == $product_id) {
						$data['in_wishlist'] = true;
						break;
					}
				}
			} elseif (isset($this->session->data['wishlist']) && in_array($product_id, $this->session->data['wishlist'])) {
				$data['in_wishlist'] = true;
			}

			// Image
			$this->load->model('tool/image');

			if ($product_info['image'] && is_file(DIR_IMAGE . html_entity_decode($product_info['image'], ENT_QUOTES, 'UTF-8'))) {
				$data['popup'] = $this->model_tool_image->resize($product_info['image'], $this->config->get('config_image_popup_width'), $this->config->get('config_image_popup_height'));
				$data['thumb'] = $this->model_tool_image->resize($product_info['image'], $this->config->get('config_image_thumb_width'), $this->config->get('config_image_thumb_height'));
			} else {
				$data['popup'] = '';
				$data['thumb'] = '';
			}

			$data['images'] = [];

			if ($product_info['image'] && is_file(DIR_IMAGE . html_entity_decode($product_info['image'], ENT_QUOTES, 'UTF-8'))) {
			$data['images'][] = [
						'popup' => $this->model_tool_image->resize($product_info['image'], $this->config->get('config_image_popup_width'), $this->config->get('config_image_popup_height')),
						'thumb' => $this->model_tool_image->resize($product_info['image'], $this->config->get('config_image_additional_width'), $this->config->get('config_image_additional_height')),
						'zoom' => $this->model_tool_image->resize($product_info['image'], 0, 0)
					];

			}

			$data['no_image'] = $this->model_tool_image->resize('placeholder.png', $this->config->get('config_image_popup_width'), $this->config->get('config_image_popup_height'));

			// Image dimensions for width/height attributes — prevents CLS
			$data['popup_width'] = (int)$this->config->get('config_image_popup_width');
			$data['popup_height'] = (int)$this->config->get('config_image_popup_height');
			$data['thumb_width'] = (int)$this->config->get('config_image_thumb_width');
			$data['thumb_height'] = (int)$this->config->get('config_image_thumb_height');
			$data['additional_width'] = (int)$this->config->get('config_image_additional_width');
			$data['additional_height'] = (int)$this->config->get('config_image_additional_height');
			
			$results = $this->model_catalog_product->getImages($product_id);

			foreach ($results as $result) {
				if ($result['image'] && is_file(DIR_IMAGE . html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'))) {
					$data['images'][] = [
						'popup' => $this->model_tool_image->resize($result['image'], $this->config->get('config_image_popup_width'), $this->config->get('config_image_popup_height')),
						'thumb' => $this->model_tool_image->resize($result['image'], $this->config->get('config_image_additional_width'), $this->config->get('config_image_additional_height')),
						'zoom' => $this->model_tool_image->resize($result['image'], 0, 0)
					];
				}
			}

			if (($this->customer->isLogged() || !$this->config->get('config_customer_price'))) {
				$data['price'] = $this->currency->format($this->tax->calculate($product_info['price'], $product_info['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$data['price'] = false;
			}
			if (($this->customer->isLogged() || !$this->config->get('config_customer_price')) && $product_info['retail_price'] > 0) {
				$data['retail_price'] = $this->currency->format($this->tax->calculate($product_info['retail_price'], $product_info['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$data['retail_price'] = false;
			}
			

			if ((float)$product_info['special']) {
				$data['special'] = $this->currency->format($this->tax->calculate($product_info['special'], $product_info['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$data['special'] = false;
			}


			if ($product_info['prescription_type_id']) {
				$data['prescription_type_id'] = $product_info['prescription_type_id'];
			} else {
				$data['prescription_type_id'] = "";
			}

			if ($this->customer->isLogged()) {
				$data['logged'] = true;
				$is_logged = true;
			} else {
				$data['logged'] = false;
				$is_logged = false;
			}

			$data['upload_token'] = $this->session->data['upload_token'];

			$data['smoking_cessation_device'] = $product_info['smoking_cessation_device'] ?? 0;
			$data['nicotine_replacement'] = $product_info['nicotine_replacement'] ?? 0;
			$data['nicotine_vaping'] = $product_info['nicotine_vaping'] ?? 0;
			$animal_prescription = $product_info['animal_prescription'] ?? 0;
			$data['animal_prescription'] = $animal_prescription;
			$data['prescription_product'] = $product_info['prescription'] ?? 0;
			
			$data['patientprofiles'] = [];
			$data['show_profile'] = false;
			$data['pending_access'] = false;
			$data['profile_state'] = '';
			$data['show_instascription'] = false;
			$data['show_escript_token'] = false;
			$data['product_login'] = "";
			$data['access_request_action'] = "";
			$data['practitioner_exclusive'] = $product_info['practitioner_exclusive'] ?? 0;
			$data['practitioner'] = $product_info['practitioner'] ?? 0;
			$has_access = 1;
			
			$data['medcan'] = isset($product_info['medcan']) && $product_info['medcan'] == 1 ? true : false;

			// AT category products inherit patient profile + prescription UI from Smoking Cessation AT Category ID setting
			$is_at_product = $this->model_catalog_category->isProductInSmokingCessationRestrictedCategory($product_id);
			$requires_patient_profile = in_array((string)$product_info['prescription_type_id'], ['3', '4', '8'], true)
				|| (int)$data['nicotine_vaping'] === 1
				|| $is_at_product;

			if ($requires_patient_profile) {
				if ($is_logged) {
					if ((int)$product_info['nicotine_vaping'] === 1) {
						$has_access = (int)($this->model_catalog_product->getProductAccessByID($product_id) > 0);
					} elseif (!$is_at_product) {
						$has_access = $product_info['has_access'] ?? 0;
					}
					// AT category access is already enforced above; leave $has_access = 1

					if ($has_access == 0) {
						$pending_access = $this->model_catalog_product->isPendingAccess($product_id);

						if ($pending_access) {
							$data['pending_access'] = true;
						} else {
							$data['pending_access'] = false;
							$data['profile_state'] = 'login_required';
							$data['access_request_action'] = $this->url->link('product/product.access_request', 'language=' . $this->config->get('config_language') . '&product_id=' . $this->request->get['product_id'] . '&upload_token=' . $this->session->data['upload_token']);
						}
					}

					if ($animal_prescription != 1 && (int)$data['nicotine_vaping'] !== 1 && !$is_at_product && $data['practitioner'] != 1 && $data['practitioner_exclusive'] != 1) {
						$data['show_instascription'] = true;
					}

					$data['show_profile'] = true;
				} else {
					$data['profile_state'] = 'login_required';
					$data['product_login'] = $this->load->controller('account/product_login.index');
					$has_access = 0;
				}
			}

			$data['has_access'] = $has_access;
			if($animal_prescription){
				$profile_type = 'pet';
				$data['new_profile'] = $this->url->link('account/profile_pet', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
			} else {
				$profile_type = 'patient';
				$data['new_profile'] = $this->url->link('account/profile', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
			}


			$this->load->model('account/profile');
			$patientprofiles = $this->model_account_profile->getProfiles($this->customer->getId(), $profile_type);
			$data['patientprofiles'] = $patientprofiles;
			if(!empty($patientprofiles)){
				$data['profile_state'] = 'select';
			} 
		
			$data['thumb_swap'] = "";

			if ($product_info['nicotine_vaping'] == 1 || $product_info['smoking_cessation_device'] == 1) {
				$at_category_id = $this->model_catalog_category->getSmokingCessationAtCategoryId();
				$has_approved_smoking_cessation_access = $this->customer->isLogged() && $this->model_catalog_category->hasAccessIfSmokingCessation($at_category_id);

				if (!$has_approved_smoking_cessation_access) {
					$data['thumb_swap'] = $this->model_tool_image->resize('quit.jpg', $this->config->get('config_image_thumb_width'), $this->config->get('config_image_thumb_height'));
				}
			}
			
			if(!empty($this->session->getId())){
				$data['session_id'] = $this->session->getId();
			} else{
				$data['session_id'] = "";
			}

			if(isset($this->session->data['ap_product_id']) && $this->session->data['ap_product_id'] != ""){
				if (in_array($product_id, $this->session->data['ap_product_id'], true)) {
					$data['ap_product_id'] = 1;
				} else {
					$data['ap_product_id'] = 0;
				}
			} else {
				$data['ap_product_id'] = 0;
			}
			


			if($product_info['practitioner'] == 1){
				$data['practitioner_form'] = $this->load->view('product/practitioner_form', $data);
				$data['show_profile'] = false;
			}
			
			$data['maximum'] = $product_info['maximum'] ?? '';
		
			$data['config_email'] = $this->config->get('config_email');
			$data['config_name'] = $this->config->get('config_name');
			$data['config_prescription_address'] = $this->config->get('config_prescr_address');
			$data['config_prescription_telephone'] = $this->config->get('config_prescr_telephone');
			$data['config_proprietor'] = $this->config->get('config_proprietor');
			$data['config_abn'] = $this->config->get('config_abn');
			$data['config_prescription_email'] = $this->config->get('config_prescr_email');
			$data['config_animal_prescription_email'] = $this->config->get('config_prescr_email');
			

			$practitioner_warnings = $this->language->get('practitioner_warnings');
			$data['practitioner_warnings'] = str_replace("{{ prescription_number }}", $data['config_prescription_telephone'], $practitioner_warnings);
			$data['login_url'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
			$data['register_url'] = $this->url->link('account/register', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
			
			//include templates
			if($animal_prescription){
				$data['patient_profile'] = $this->load->view('product/pet_profile', $data);
				$data['sending_prescription'] = $this->load->view('product/animal_prescription', $data);
			} else {
				$data['patient_profile'] = $this->load->view('product/patient_profile', $data);
				$data['sending_prescription'] = $this->load->view('product/sending_prescription', $data);
			}
			$data['product_access_form'] = $this->load->view('product/product_access', $data);
			$data['product_pending_access_form'] = $this->load->view('product/product_pending_access', $data);
			$data['escript_token'] = $this->load->view('product/escript_token', $data);
			
			

			$tax_class_id = $product_info['tax_class_id'];

			if (!empty($product_info['special'])) {
			    $price_with_tax   = $this->tax->calculate($product_info['special'], $product_info['tax_class_id'], $this->config->get('config_tax'));
			    $retail_with_tax  = $this->tax->calculate($product_info['retail_price'], $product_info['tax_class_id'], $this->config->get('config_tax'));

			    $saved_price = $retail_with_tax - $price_with_tax;
			} else {
			    $price_with_tax   = $this->tax->calculate($product_info['price'], $product_info['tax_class_id'], $this->config->get('config_tax'));
			    $retail_with_tax  = $this->tax->calculate($product_info['retail_price'], $product_info['tax_class_id'], $this->config->get('config_tax'));

			    $saved_price = $retail_with_tax - $price_with_tax;
			}
			
			if($saved_price > 0){
				$data['saved_price'] = $this->currency->format($saved_price, $this->session->data['currency']);
			} else {
				$data['saved_price'] = 0;
			}

			$data['discount_percent'] = ((float)$price_with_tax > 0 && (float)$retail_with_tax > (float)$price_with_tax)
				? (int)round((($retail_with_tax - $price_with_tax) / $retail_with_tax) * 100)
				: 0;


			if ($this->config->get('config_tax')) {
				$data['tax'] = $this->currency->format((float)$product_info['special'] ? $product_info['special'] : $product_info['price'], $this->session->data['currency']);
			} else {
				$data['tax'] = false;
			}

			$discounts = $this->model_catalog_product->getDiscounts($product_id);

			$data['discounts'] = [];

			if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
				$effective_base_price = (float)$product_info['special'] ? (float)$product_info['special'] : (float)$product_info['price'];
				$base_unit_price = $this->tax->calculate($effective_base_price, $product_info['tax_class_id'], $this->config->get('config_tax'));

				foreach ($discounts as $discount) {
					$discount_unit_price = $this->tax->calculate((float)$discount['price'], $product_info['tax_class_id'], $this->config->get('config_tax'));
					$discount_quantity = (int)$discount['quantity'];
					$base_unit_price_display = round((float)$base_unit_price, 2);
					$discount_unit_price_display = round((float)$discount_unit_price, 2);
					$unit_save = max(0, $base_unit_price_display - $discount_unit_price_display);
					$save_on_quantity = round($unit_save * $discount_quantity, 2);
					$discount_total_price = round($discount_unit_price_display * $discount_quantity, 2);

					$data['discounts'][] = [
						'price' => $this->currency->format($discount_unit_price_display, $this->session->data['currency']),
						'total_price' => $this->currency->format($discount_total_price, $this->session->data['currency']),
						'save_on_quantity' => $this->currency->format($save_on_quantity, $this->session->data['currency']),
						'save_on_quantity_value' => $save_on_quantity
					] + $discount;
				}
			}

			$this->load->model('extension/module/product_label');
			$data['product_labels'] = $this->model_extension_module_product_label->getProductLabelsForDisplay($product_id, $product_info);

			$data['options'] = [];

			// Check if product is variant
			if ($product_info['master_id']) {
				$master_id = (int)$product_info['master_id'];
			} else {
				$master_id = (int)$this->request->get['product_id'];
			}

			$product_options = $this->model_catalog_product->getOptions($master_id);

			foreach ($product_options as $option) {
				if ((int)$this->request->get['product_id'] && !isset($product_info['override']['variant'][$option['product_option_id']])) {
					$product_option_value_data = [];

					foreach ($option['product_option_value'] as $option_value) {
						if (!$option_value['subtract'] || ($option_value['quantity'] > 0)) {
							if ((($this->config->get('config_customer_price') && $this->customer->isLogged()) || !$this->config->get('config_customer_price')) && (float)$option_value['price']) {
								$price = $this->currency->format($this->tax->calculate($option_value['price'], $product_info['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
							} else {
								$price = false;
							}

							if ($option_value['image'] && is_file(DIR_IMAGE . html_entity_decode($option_value['image'], ENT_QUOTES, 'UTF-8'))) {
								$image = $option_value['image'];
							} else {
								$image = '';
							}

							$product_option_value_data[] = [
								'image' => $this->model_tool_image->resize($image, 50, 50),
								'price' => $price
							] + $option_value;
						}
					}

					$data['options'][] = ['product_option_value' => $product_option_value_data] + $option;
				}
			}

			// Subscriptions
			$data['subscription_plans'] = [];

			$results = $this->model_catalog_product->getSubscriptions($product_id);

			foreach ($results as $result) {
				$description = '';

				if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
					if ($result['duration']) {
						$price = ($product_info['special'] ?: $product_info['price']) / $result['duration'];
					} else {
						$price = ($product_info['special'] ?: $product_info['price']);
					}

					$price = $this->currency->format($this->tax->calculate($price, $product_info['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
					$cycle = $result['cycle'];
					$frequency = $this->language->get('text_' . $result['frequency']);
					$duration = $result['duration'];

					if ($duration) {
						$description = sprintf($this->language->get('text_subscription_duration'), $price, $cycle, $frequency, $duration);
					} else {
						$description = sprintf($this->language->get('text_subscription_cancel'), $price, $cycle, $frequency);
					}
				}

				$data['subscription_plans'][] = ['description' => $description] + $result;
			}

			$data['psa_enable'] = false;
			$data['notify_embed_type'] = false;
			$data['notifyform_inline'] = '';

			if ($this->config->get('module_psa_status')) {
				$this->load->model('extension/huntbee_psa/module/psa');

				$data['notify_button_p'] = $this->model_extension_huntbee_psa_module_psa->getNotifyButtonProductLabel();
				$data['notify_button_o'] = $this->model_extension_huntbee_psa_module_psa->getNotifyButtonListingLabel();
				$data['quantity'] = $product_info['quantity'];

				$notify_form_type = ($this->config->get('psa_form_type')) ? $this->config->get('psa_form_type') : 'popup';
				if ($notify_form_type == 'embed') {
					$data['notify_embed_type'] = true;
					$data['notifyform_inline'] = $this->load->controller('extension/huntbee_psa/module/psa.notify_embed');
				}

				$query = $this->db->query("SELECT stock_status_id FROM `" . DB_PREFIX . "product` WHERE product_id = '".(int)$product_id."'");
				$data['stock_status_id'] = (int)$query->row['stock_status_id'];

				$data['psa_enable'] = $this->model_extension_huntbee_psa_module_psa->shouldShowProductNotify(
					(int)$product_info['quantity'],
					(int)$query->row['stock_status_id'],
					(int)$product_id,
					!empty($data['options'])
				);
			}

			if ($product_info['minimum']) {
				$data['minimum'] = $product_info['minimum'];
			} else {
				$data['minimum'] = 1;
			}

			$data['share'] = $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . (int)$this->request->get['product_id']);

			$data['attribute_groups'] = $this->model_catalog_product->getAttributes($product_id);

			$data['related'] = $this->load->controller('product/related');
			$data['alternative'] = $this->load->controller('product/alternative');
			$data['bundled_products'] = $this->load->controller('product/bundled_products');

			$data['tags'] = [];

			if ($product_info['tag']) {
				$tags = explode(',', $product_info['tag']);

				foreach ($tags as $tag) {
					$data['tags'][] = [
						'tag'  => trim($tag),
						'href' => $this->url->link('product/search', 'language=' . $this->config->get('config_language') . '&tag=' . trim($tag))
					];
				}
			}

			if ($this->config->get('config_product_report_status')) {
				$this->model_catalog_product->addReport($this->request->get['product_id'], oc_get_ip());
			}

			$data['language'] = $this->config->get('config_language');

			$data['column_left'] = $this->load->controller('common/column_left');

			// SEO Package - rich snippets (OpenGraph, Twitter Card, Microdata) + price in title
			if ($this->config->get('mlseo_enabled')) {
				$this->load->model('extension/complete_seo/tool/seo_package');
				$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
				
				$this->document->setTitle(str_replace(array('{price}', '{currency}'), array(($product_info['special'] ? $product_info['special'] : $data['price']), (isset($this->session->data['currency']) ? $this->session->data['currency'] : $this->config->get('config_currency'))), $this->document->getTitle()));
				$this->document->setDescription(str_replace(array('{price}'), array(($product_info['special'] ? $product_info['special'] : $data['price'])), $this->document->getDescription()));
				
				if ($this->config->get('mlseo_opengraph')) {
					$this->document->addSeoMeta($modelToolSeoPackage->rich_snippet('opengraph', 'product', $data + array('product_info' => $product_info)));
				}

				if ($this->config->get('mlseo_tcard')) {
					$this->document->addSeoMeta($modelToolSeoPackage->rich_snippet('tcard', 'product', $data + array('product_info' => $product_info)));
				}

				if ($this->config->get('mlseo_microdata')) {
					$this->document->addSeoMeta($modelToolSeoPackage->rich_snippet('microdata', 'product', $data + array('product_info' => $product_info)));
				}
			}

			$data['column_right'] = $this->load->controller('common/column_right');
			$data['content_top'] = $this->load->controller('common/content_top');
			$data['content_bottom'] = $this->load->controller('common/content_bottom');
			$data['footer'] = $this->load->controller('common/footer');
			$data['header'] = $this->load->controller('common/header');

			
			//Load adult content modal if enabled in parent category
			$adult_content_category_id = $this->model_catalog_category->isAdultContentCategory($category_id ?? 0);

			$data['adult_content'] = $adult_content_category_id > 0 ? true : false;

			if ($data['adult_content']) {
				$data['adult_content_category_key'] = md5($adult_content_category_id);
				$data['adult_content_modal'] = $this->load->view('product/adult_content_modal', $data);
			} else {
				$data['adult_content_modal'] = '';
			}

			// smoking_warning popup removed — content shown inline on alternative therapy category
			$data['smoking_warning'] = false;
			$data['smoking_warning_modal'] = '';

			if ($product_info['practitioner_exclusive'] == 1) { // TODO: To make this dynamic
				$data['pharmacist_only_modal'] = $this->load->view('product/pharmacist_only_modal', $data);
			} else {
				$data['pharmacist_only_modal'] = '';
			}

			$data['home'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));

			$data['schema_product'] = $this->load->controller('common/schema/product', (int)$product_id);
			$data['schema_breadcrumb'] = $this->load->controller('common/schema/breadcrumb', $data['breadcrumbs']);

			if(isset($product_info['categories']) && !empty($product_info['categories'])){
				foreach($product_info['categories'] as $key => $category) {
					if (isset($category['category_id'])) {
						// Build full category path (e.g., "20_30") for proper SEO hierarchy
						$path_query = $this->db->query("SELECT GROUP_CONCAT(`path_id` ORDER BY `level` ASC SEPARATOR '_') AS `path` FROM `" . DB_PREFIX . "category_path` WHERE `category_id` = '" . (int)$category['category_id'] . "'");
						$full_path = !empty($path_query->row['path']) ? $path_query->row['path'] : $category['category_id'];
						$product_info['categories'][$key]['link'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $full_path);
					} else {
						$product_info['categories'][$key]['link'] = '#';
					}
				}
			}

			$data['manufacturer_name'] = $product_info['manufacturer_name'] ?? '';
			$data['manufacturer_link'] = isset($product_info['manufacturer_id']) ? $this->url->link('product/manufacturer.info', 'language=' . $this->config->get('config_language') . '&manufacturer_id=' . $product_info['manufacturer_id']) : '#';
			$data['categories'] = $product_info['categories'] ?? [];
			//$data['stock_status'] = $product_info['stock_status'] ?? '';

			// GTM Data Layer - Product View (GA4 view_item)
			$view_price = (float)($product_info['special'] ?: $product_info['price']);
			$view_price = $this->tax->calculate($view_price, $product_info['tax_class_id'], $this->config->get('config_tax'));
			$category_names = array_column($data['categories'], 'name');
			$data['gtm_product_view'] = [
				'event'     => 'view_item',
				'ecommerce' => [
					'currency' => $this->session->data['currency'],
					'value'    => round($view_price, 2),
					'items'    => [
						[
							'item_id'       => (string)$product_id,
							'item_name'     => $product_info['name'],
							'item_brand'    => $data['manufacturer_name'],
							'item_category' => $category_names[0] ?? '',
							'item_category2'=> $category_names[1] ?? '',
							'item_category3'=> $category_names[2] ?? '',
							'price'         => round($view_price, 2),
							'quantity'      => 1,
							'index'         => 0,
						]
					]
				]
			];

			$data['gtm_add_to_cart'] = [
				'event'     => 'add_to_cart',
				'ecommerce' => [
					'currency' => $this->session->data['currency'],
					'value'    => round($view_price, 2),
					'items'    => [
						[
							'item_id'       => (string)$product_id,
							'item_name'     => $product_info['name'],
							'item_brand'    => $data['manufacturer_name'],
							'item_category' => $category_names[0] ?? '',
							'item_category2'=> $category_names[1] ?? '',
							'item_category3'=> $category_names[2] ?? '',
							'price'         => round($view_price, 2),
							'quantity'      => 1,
							'index'         => 0,
						]
					]
				]
			];

			$this->response->setOutput($this->load->view('product/product', $data));
		} else {
			// AT/smoking cessation products are hidden from getProduct() without access — send to AT category instead of 404
			$this->load->model('catalog/category');

			if ($product_id && $this->model_catalog_category->isProductInSmokingCessationRestrictedCategory($product_id)) {
				$at_category_id = $this->model_catalog_category->getSmokingCessationAtCategoryId();
				$this->response->redirect($this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->model_catalog_category->getSmokingCessationCategoryPath($at_category_id)));

				return null;
			}

			return new \Opencart\System\Engine\Action('error/not_found');
		}

		return null;
	}

	public function access_request(): void {
		if(isset($this->request->post['upload_code']) && $this->request->post['upload_code'] != ""){
			$this->load->model('catalog/product');
			if($this->customer->isLogged()){
				$product_id = $this->request->get['product_id'];
				$upload_code = $this->request->post['upload_code'];
				$this->model_catalog_product->requestAccess($product_id, $upload_code, $this->customer->getId());
			}
			
			$this->response->redirect($this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $this->request->get['product_id']));
		} else {
			$this->response->redirect($this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $this->request->get['product_id']));
			exit;
		}
	}
}


