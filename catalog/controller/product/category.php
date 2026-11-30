<?php
namespace Opencart\Catalog\Controller\Product;
/**
 * Class Category
 *
 * @package Opencart\Catalog\Controller\Product
 */
class Category extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return \Opencart\System\Engine\Action|null
	 */
	public function index(): ?\Opencart\System\Engine\Action {
		$this->load->language('product/category');

		
		// SEO Package - path manager
		if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/complete_seo/tool/path_manager');
			$modelToolPathManager = $this->model_extension_complete_seo_tool_path_manager;
		} else {
			$this->load->model('tool/path_manager');
			$modelToolPathManager = $this->model_tool_path_manager;
		}
		
		// path manager - preserve bc
		if (isset($this->request->get['path']) && $this->config->get('mlseo_fpp_directcat')) {
			$cat_id = strrchr('_'.$this->request->get['path'], '_');
			$cat_id = str_replace('_', '', $cat_id);
			$this->request->get['path'] = $modelToolPathManager->getFullCategoryPath($cat_id);
		}
		
		$seoPageName = $this->config->get('mlseo_pagination_name_'.$this->config->get('config_language_id')) != 'mlseo_pagination_name_'.$this->config->get('config_language_id') ? $this->config->get('mlseo_pagination_name_'.$this->config->get('config_language_id')) : 'page';

		if (isset($this->request->get['path'])) {
			$path = (string)$this->request->get['path'];
		} else {
			$path = '';
		}

		if (isset($this->request->get['filter'])) {
			$filter = $this->request->get['filter'];
		} else {
			$filter = '';
		}

		if (isset($this->request->get['category_product_search'])) {	
			$filter_search = $this->request->get['category_product_search'];
		} else {
			$filter_search = '';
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
			$limit = $this->config->get('config_pagination');
		}

		// Category
		$parts = explode('_', $path);

		$category_id = (int)array_pop($parts);

		if($category_id == 548){
			$data['is_compounding'] = true;
		} else {
			$data['is_compounding'] = false;
		}

		if($category_id == 71){
			$data['is_prescription'] = true;
		} else {
			$data['is_prescription'] = false;
		}

		$data['is_product_search_enabled'] = true;

		$this->load->model('catalog/category');

		$category_info = $this->model_catalog_category->getCategory($category_id);

		if ($category_info) {
			$this->document->setTitle($category_info['meta_title']);
			$this->document->setDescription($category_info['meta_description'] . (!empty($this->request->get['page']) ? ' - ' . $seoPageName . ' ' . $this->request->get['page'] : ''));
			$this->document->setKeywords($category_info['meta_keyword']);

			$data['breadcrumbs'] = [];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
			];

			$url = '';

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['limit'])) {
				$url .= '&limit=' . $this->request->get['limit'];
			}

			if (isset($this->request->get['category_product_search']) && isset($data['is_product_search_enabled']) && $data['is_product_search_enabled']) {	// compounding category
				$url .= '&category_product_search=' . $this->request->get['category_product_search'];
			}

			$path = '';

			foreach ($parts as $path_id) {
				if (!$path) {
					$path = (int)$path_id;
				} else {
					$path .= '_' . (int)$path_id;
				}

				$parent_info = $this->model_catalog_category->getCategory((int)$path_id);

				if ($parent_info) {
					$data['breadcrumbs'][] = [
						'text' => $parent_info['name'],
						'href' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $path . $url)
					];
				}
			}

			$url = '';

			if (isset($this->request->get['path'])) {
				$url .= '&path=' . $this->request->get['path'];
			}

			if (isset($this->request->get['filter'])) {
				$url .= '&filter=' . $this->request->get['filter'];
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

			if (isset($this->request->get['category_product_search']) && isset($data['is_product_search_enabled']) && $data['is_product_search_enabled']) {	// compounding category
				$url .= '&category_product_search=' . $this->request->get['category_product_search'];
			}

			// Set the last category breadcrumb
			$data['breadcrumbs'][] = [
				'text' => $category_info['name'],
				'href' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . $url)
			];

			// SEO Package - heading title override + seo headings + microdata + Last-Modified
			$data["heading_title"] = !empty($category_info['seo_h1']) && $this->config->get('mlseo_enabled') ? $category_info['seo_h1'] : $category_info['name'];
			$data["heading_title"] .= (!empty($seoPageName) && !empty($this->request->get['page'])) ? ' - ' . $seoPageName . ' ' . $this->request->get['page'] : '';
			
			$data['seo_h1'] = !empty($category_info['seo_h1']) ? $category_info['seo_h1'] : '';
			$data['seo_h2'] = !empty($category_info['seo_h2']) ? $category_info['seo_h2'] : '';
			$data['seo_h3'] = !empty($category_info['seo_h3']) ? $category_info['seo_h3'] : '';
			
			if ($this->config->get('mlseo_enabled')) {
				$this->load->model('extension/complete_seo/tool/seo_package');
				$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
				
				if ($this->config->get('mlseo_microdata')) {
					$this->document->addSeoMeta($modelToolSeoPackage->rich_snippet('microdata', 'category', $data));
				}
			}
			
			if ($this->config->get('mlseo_header_lm_category')) {
				$gkd_header_lm_date = strtotime($category_info['date_modified']);
				
				$this->response->addHeader('Last-Modified: '.date('D, d M Y H:i:s', $gkd_header_lm_date).' GMT');
			}

			$data['text_compare'] = sprintf($this->language->get('text_compare'), isset($this->session->data['compare']) ? count($this->session->data['compare']) : 0);

			// SEO Package - pagination breadcrumb
			// if (!empty($this->request->get['page'])) {
			// 	$data['breadcrumbs'][] = array(
			// 		'text' => $category_info['name'] . (!empty($this->request->get['page']) ? ' - ' . $seoPageName . ' ' . $this->request->get['page'] : ''),
			// 		'href' => $this->config->get('config_url').(isset($_GET['_route_']) ? $_GET['_route_'] : '')
			// 	);
			// }

			// Image
			$this->load->model('tool/image');

			$language_id        = (int)$this->config->get('config_language_id');
			$psa_stock_status   = $this->config->get('psa_stock_status');
			$psa_product_qty    = max(1, (int)$this->config->get('psa_product_qty'));

			if (empty($psa_stock_status)){
				$psa_stock_status = array(0);
			}

			if (!empty($category_info['image']) && is_file(DIR_IMAGE . html_entity_decode($category_info['image'], ENT_QUOTES, 'UTF-8'))) {
				$data['image'] = $this->model_tool_image->resize($category_info['image'], $this->config->get('config_image_category_width'), $this->config->get('config_image_category_height'));
			} else {
				$data['image'] = '';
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

			// if (!empty($category_info['banner_web']) && is_file(DIR_IMAGE . html_entity_decode($category_info['banner_web'], ENT_QUOTES, 'UTF-8'))) {
			// 	$data['banner_web'] = $this->model_tool_image->resize($category_info['banner_web'], $banner_web_w, $banner_web_h);
			// } else {
			// 	$data['banner_web'] = '';
			// }

			// if (!empty($category_info['banner_mobile']) && is_file(DIR_IMAGE . html_entity_decode($category_info['banner_mobile'], ENT_QUOTES, 'UTF-8'))) {
			// 	$data['banner_mobile'] = $this->model_tool_image->resize($category_info['banner_mobile'], $banner_mobile_w, $banner_mobile_h);
			// } else {
			// 	$data['banner_mobile'] = '';
			// }
		
			// Adult content
			$adult_content_category_id = $this->model_catalog_category->isAdultContentCategory($category_id ?? 0);

			$data['adult_content'] = $adult_content_category_id > 0 ? true : false;

			if ($data['adult_content']) {
				$data['adult_content_category_key'] = md5($adult_content_category_id);
				$data['adult_content_modal'] = $this->load->view('product/adult_content_modal', $data);
			} else {
				$data['adult_content_modal'] = '';
			}

			// smoking_warning content is shown inline on alternative therapy category (not as modal)
			$smoking_warning_category_id = $this->model_catalog_category->isQuitSmokingWarningCategory($category_id ?? 0);

			$data['smoking_warning'] = $smoking_warning_category_id > 0 ? true : false;
			$data['smoking_warning_icon'] = 'image/catalog/elements/quit_smoking_icon.png';
			$data['smoking_warning_modal'] = '';


			// compounded_expiry_notice popup
			$compounded_category_id = 548;
			if ($category_id == $compounded_category_id) {
				$data['compounded_expiry_notice_category_key'] = md5($compounded_category_id);
				$data['compounded_expiry_notice_modal'] = $this->load->view('product/compounded_expiry_notice_modal', $data);
			} else {
				$data['compounded_expiry_notice_modal'] = '';
				$data['compounded_expiry_notice_category_key'] = '';
			}


			//smoking_cessation
			$main_smoking_cessation_category_id = $this->model_catalog_category->getSmokingCessationCategoryId();
			$nrt_category_id = $this->model_catalog_category->getSmokingCessationNrtCategoryId();
			$sdc_category_id = $this->model_catalog_category->getSmokingCessationSdcCategoryId();
			$at_category_id = $this->model_catalog_category->getSmokingCessationAtCategoryId();

			$is_smoking_cessation_main = ($category_id === $main_smoking_cessation_category_id);
			$data['is_smoking_cessation_main'] = $is_smoking_cessation_main;

			$is_smoking_cessation_menu = in_array($category_id, [
				$main_smoking_cessation_category_id,
				$nrt_category_id,
				$sdc_category_id,
				$at_category_id,
			], true);

			if ($is_smoking_cessation_menu) {
				$data['AT_upload_prescription_icon'] = 'image/catalog/elements/smoking_cessation_menu/upload_prescription_icon.png';
				$data['AT_start_journey_icon'] = 'image/catalog/elements/smoking_cessation_menu/alternative_therapy_icon.png';
				$data['smoking_cessation_menu'] = $this->load->controller('common/smoking_cessation_menu', [
					'category_id' => $category_id
				]);
			}

			// if current category is AT 
			if ($at_category_id == $category_id) {
				$data['is_product_search_enabled'] = false;

				if (!$this->model_catalog_category->hasAccessIfSmokingCessation($category_id)) {
					$data['heading_title'] = 'Get Started with a Quit Smoking Consultation';
				}

				$data['how_to_order_smoking_cessation_data'] = [
					[
						'title' => 'Step 1',
						'subtitle' => 'Login or create an account',
						'image' => 'image/catalog/elements/how_to_order_smoking_cessation/step_1.png',
						'link' => $this->url->link('account/login', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''))
					],
					[
						'title' => 'Step 2',
						'subtitle' => 'Create a patient profile',
						'image' => 'image/catalog/elements/how_to_order_smoking_cessation/step_2.png',
						'link' => $this->url->link('account/profile', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''))
					],
					[
						'title' => 'Step 3',
						'subtitle' => "If you have already have a script; request access and send your script for approval",
						'image' => 'image/catalog/elements/how_to_order_smoking_cessation/step_3.png'
					],
					[
						'title' => 'Step 4',
						'subtitle' => 'If you don\'t have a script; book with our telehealth partner for a consultation',
						'image' => 'image/catalog/elements/how_to_order_smoking_cessation/step_4.png'
					],
					[
						'title' => 'Step 5',
						'subtitle' => "Order online and we post directly to you express",
						'image' => 'image/catalog/elements/how_to_order_smoking_cessation/step_5.png'
					],
				];

				$data['how_to_order_smoking_cessation'] = $this->load->view('product/how_to_order_smoking_cessation', $data);

			}

			//end of smoking_cessation

			// how_to_order_type
			$data['how_to_order_type'] = $category_info['how_to_order_type'] ?? '';
			if (isset($data['how_to_order_type']) && $data['how_to_order_type'] == 'standard_category') {
				$how_to_order_data = [
					[
						'title' => 'Step 1',
						'subtitle' => 'Login or create an account.',
						'image' => 'image/catalog/elements/how_to_order_icons/step_1.svg',
						'link' => $this->url->link('account/login', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : '')	)
					],
					[
						'title' => 'Step 2',
						'subtitle' => 'Create a patient profile.',
						'image' => 'image/catalog/elements/how_to_order_icons/step_2.svg',
						'link' => $this->url->link('account/profile', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : '')	)
					],
					[
						'title' => 'Step 3',
						'subtitle' => 'Browse our catalogue and order.',
						'image' => 'image/catalog/elements/how_to_order_icons/step_3.svg',
						'link' => $this->url->link('information/catalogue', 'language=' . $this->config->get('config_language'))
					],
					[
						'title' => 'Step 4',
						'subtitle' => 'Attach your eScript to your order, or email/post your paper prescription to the dispensary.',
						'image' => 'image/catalog/elements/how_to_order_icons/step_4.svg'
					],
				];
		
				foreach ($how_to_order_data as $key => $item) {
					if (!isset($item['image']) || !is_file(DIR_IMAGE . str_replace('image/', '', $item['image']))) {
						//if image is not set or not found, remove the item from the array
						unset($how_to_order_data[$key]);
					}
				}

				$how_to_order_data = array_values($how_to_order_data);
				$data['how_to_order_data'] = $how_to_order_data;

				$data['how_to_order_content'] = $this->load->view('product/how_to_order_standard_category', $data);

			} else if (isset($data['how_to_order_type']) && $data['how_to_order_type'] == 'restricted_category') {
				$how_to_order_data = [
					[
						'title' => 'Step 1',
						'subtitle' => 'Login or create an account.',
						'image' => 'image/catalog/elements/how_to_order_icons_restricted_category/step_1.svg'
					],
					[
						'title' => 'Step 2',
						'subtitle' => 'Create a patient profile.',
						'image' => 'image/catalog/elements/how_to_order_icons_restricted_category/step_2.svg'
					],
					[
						'title' => 'Step 3',
						'subtitle' => "Request access and send your script or approval. We'll verify and unlock it.",
						'image' => 'image/catalog/elements/how_to_order_icons_restricted_category/step_3.svg'
					],
					[
						'title' => 'Step 4',
						'subtitle' => 'Order online and we post directly to you express',
						'image' => 'image/catalog/elements/how_to_order_icons_restricted_category/step_4.svg'
					],
					[
						'title' => 'Step 5',
						'subtitle' => "If your doctor isn't authorized, include your TGA approval.",
						'image' => 'image/catalog/elements/how_to_order_icons_restricted_category/step_5.svg'
					],
				];
		
				foreach ($how_to_order_data as $key => $item) {
					if (!isset($item['image']) || !is_file(DIR_IMAGE . str_replace('image/', '', $item['image']))) {
						//if image is not set or not found, remove the item from the array
						unset($how_to_order_data[$key]);
					}
				}
				
				$how_to_order_data = array_values($how_to_order_data);
				$data['how_to_order_data'] = $how_to_order_data;

				$data['how_to_order_content'] = $this->load->view('product/how_to_order_restricted_category', $data);

			} else {
				$data['how_to_order_content'] = '';
			} 


			$data['description'] = html_entity_decode($category_info['description'] ?? '', ENT_QUOTES, 'UTF-8');

			// SEO Package - seo headings in category description
			$seoHeadings = $this->config->get('mlseo_headings');
			
			if ($this->config->get('mlseo_enabled')) {
				$extraTopDesc = $extraBottomDesc = '';
				
				foreach (array('h1', 'h2', 'h3') as $headingType) {
					if (!empty($seoHeadings['category'][$headingType]['pos']) && !empty($category_info['seo_'.$headingType]) && $seoHeadings['category'][$headingType]['pos'] == 'topdesc') {
						$extraTopDesc .= '<'.$headingType.' class="seo_'.$headingType.'"'.(!empty($seoHeadings['category'][$headingType]['css']) ? ' style="'.$seoHeadings['category'][$headingType]['css'].'"' : '').'>'.$category_info['seo_'.$headingType].'</'.$headingType.'>';
					}
					
					if (!empty($seoHeadings['category'][$headingType]['pos']) && !empty($category_info['seo_'.$headingType]) && $seoHeadings['category'][$headingType]['pos'] == 'botdesc') {
						$extraBottomDesc .= '<'.$headingType.' class="seo_'.$headingType.'"'.(!empty($seoHeadings['category'][$headingType]['css']) ? ' style="'.$seoHeadings['category'][$headingType]['css'].'"' : '').'>'.$category_info['seo_'.$headingType].'</'.$headingType.'>';
					}
				}
				
				if ($this->config->get('mlseo_autolink')) {
					$autolinks = $this->db->query("SELECT * FROM " . DB_PREFIX . "url_autolink WHERE language_id = '". (int)$this->config->get('config_language_id') . "'")->rows;
					
					foreach ($autolinks as $autolink) {
						$data['description'] = preg_replace('/<a\b[^>]*>[^<]*<\/a>(*SKIP)(*FAIL)|\b('.$autolink['query'].')\b/u', '<a href="'.$autolink['redirect'].'">$1</a>', $data['description']);
					}
				}
				
				$data['description'] = $extraTopDesc . $data['description'] . $extraBottomDesc;
			}

			$data['compare'] = $this->url->link('product/compare', 'language=' . $this->config->get('config_language'));

			$url = '';

			if (isset($this->request->get['filter'])) {
				$url .= '&filter=' . $this->request->get['filter'];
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

			if (isset($this->request->get['category_product_search']) && isset($data['is_product_search_enabled']) && $data['is_product_search_enabled']) {	// product search enabled category
				$url .= '&category_product_search=' . $this->request->get['category_product_search'];
			}

			if($this->customer->isLogged()){
				$data['logged'] = 1;
			} else {
				$data['logged'] = 0;
			}

			$has_access_to_medcan =  $this->model_catalog_category->hasAccessIfMedican($category_id);
			$is_medcan_category =   $this->model_catalog_category->isMedcanCategory($category_id);
			$is_smoking_cessation_restricted = $this->model_catalog_category->isSmokingCessationRestrictedCategory($category_id);
			$has_access_to_smoking_cessation = $this->model_catalog_category->hasAccessIfSmokingCessation($category_id);
			$has_approved_smoking_cessation_access = $this->customer->isLogged() && $this->model_catalog_category->hasAccessIfSmokingCessation($at_category_id);
			
			if(!$has_access_to_medcan && $is_medcan_category) {
				$this->session->data['upload_token'] = oc_token(32);
				$data['access_request_action'] = $this->url->link('product/category.access_request', 'language=' . $this->config->get('config_language') . '&category_id=' . $category_id . '&path=' . $path . '&upload_token=' . $this->session->data['upload_token']);
				$data['upload_token'] = $this->session->data['upload_token'];
				$data['category_pending_access'] = $this->model_catalog_category->checkPendingAccess($category_id);
				$is_not_allowed_to_access = true;
				$filter_data['filter_medcan'] = true;
			} elseif (!$has_access_to_smoking_cessation && $is_smoking_cessation_restricted) {
				$this->session->data['upload_token'] = oc_token(32);
				$data['access_request_action'] = $this->url->link('product/category.smoking_cessation_access_request', 'language=' . $this->config->get('config_language') . '&category_id=' . $category_id . '&upload_token=' . $this->session->data['upload_token']);
				$data['upload_token'] = $this->session->data['upload_token'];
				$data['category_pending_access'] = $this->model_catalog_category->checkPendingSmokingCessationAccess($category_id);
				$is_not_allowed_to_access = true;
				$filter_data['filter_medcan'] = false;
			} else {
				$data['access_request_action'] = '';
				$data['upload_token'] = '';
				$data['category_pending_access'] = 0;
				$is_not_allowed_to_access = false;
				$filter_data['filter_medcan'] = false;
			}

			$data['categories'] = [];

			// Product
			$this->load->model('catalog/product');

			$results = $this->model_catalog_category->getCategories($category_id);

			foreach ($results as $result) {
				$filter_data = [
					'filter_category_id'  => $result['category_id'],
					'filter_sub_category' => false
				];

				$data['categories'][] = [
					'name' => $result['name'] . ($this->config->get('config_product_count') ? ' (' . $this->model_catalog_product->getTotalProducts($filter_data) . ')' : ''),
					'href' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->request->get['path'] . '_' . $result['category_id'] . $url)
				];
			}

			$url = '';

			if (isset($this->request->get['path'])) {
				$url .= '&path=' . $this->request->get['path'];
			}

			if (isset($this->request->get['filter'])) {
				$url .= '&filter=' . $this->request->get['filter'];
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

			if (isset($this->request->get['category_product_search']) && isset($data['is_product_search_enabled']) && $data['is_product_search_enabled']) {	// product search enabled category
				$url .= '&category_product_search=' . $this->request->get['category_product_search'];
			}

			// Product
			$data['products'] = [];

			$filter_data = [
				'filter_category_id'  => $category_id,
				'filter_sub_category' => false,
				'filter_filter'       => $filter,
				'filter_category_search' => $filter_search && isset($data['is_product_search_enabled']) && $data['is_product_search_enabled'] ? $filter_search : '',	// product search enabled category
				'sort'                => $sort,
				'order'               => $order,
				'start'               => ($page - 1) * $limit,
				'limit'               => $limit
			];

			if ($this->model_catalog_category->shouldFilterSmokingCessationAtProducts()) {
				$filter_data['filter_smoking_cessation_at'] = true;
			}

			
			$product_labels = [];
			$this->load->model('extension/module/product_label');

			// Main Quit Smoking category is menu-only — skip product listing
			$results = !empty($is_smoking_cessation_main) ? [] : $this->model_catalog_product->getProducts($filter_data);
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
				if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
					$retail_price = $this->currency->format($this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$retail_price = false;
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

				if (($this->customer->isLogged() || !$this->config->get('config_customer_price')) && $result['retail_price'] > 0) {
					$data['retail_price'] = $this->currency->format($this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$data['retail_price'] = false;
				}

				$product_labels_det = $this->model_extension_module_product_label->getProductLabelsForDisplay($result['product_id'], $result);
				$thumb_swap = false;
				if($result['nicotine_vaping'] == 1 || $result['smoking_cessation_device'] == 1){
					$thumb_swap = $this->model_tool_image->resize('quit.jpg', $this->config->get('config_image_thumb_width'), $this->config->get('config_image_thumb_height'));

					if($has_approved_smoking_cessation_access){
						$thumb_swap = false;
					}
				}

				if($saved_price > 0){
					$saved_price = $this->currency->format($saved_price, $this->session->data['currency']);
				} else {
					$saved_price = 0;
				}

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
					'description' => $description,
					'thumb'       => $this->model_tool_image->resize($image, $this->config->get('config_image_product_width'), $this->config->get('config_image_product_height')),
					'price'       => $price,
					'special'     => $special,
					'product_labels_det' => $product_labels_det,
					'saved_price' => $saved_price,
					'retail_price' => $data['retail_price'],
					'tax'         => $tax,
					'thumb_swap'  =>  $thumb_swap,
					'nicotine_vaping' => $result['nicotine_vaping'],
					'minimum'     => $result['minimum'] > 0 ? $result['minimum'] : 1,
					// 'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'] . $url),
					'href'        => $this->url->link('product/product', $product_link_query),
					'gtm_price_numeric'  => $price_numeric,
					'gtm_index'          => $gtm_index,
					'gtm_item_list_name' => $data['heading_title'] ?? '',
					'gtm_item_list_id'   => (string)$category_id,
					'gtm_item_category'  => $data['heading_title'] ?? '',
					'button_cart'        => $notify_enable ? $this->config->get('psa_notifybtn_o'.$language_id) : $this->language->get('button_cart'),
					'notify_enable'      => $notify_enable ? true : false,
				] + $result;

				$data['products'][] = $this->load->controller('product/thumb', $product_data);
				$gtm_view_items[] = [
					'item_id'       => (string)$result['product_id'],
					'item_name'     => $result['name'],
					'item_brand'    => $result['manufacturer_name'] ?? '',
					'item_category' => $data['heading_title'] ?? '',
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
					'item_list_id'   => (string)$category_id,
					'items'          => $gtm_view_items,
				]
			];

			// Schema breadcrumb
			$data['schema_breadcrumb'] = $this->load->controller('common/schema/breadcrumb', $data['breadcrumbs']);
			$products_data = is_object($results) && method_exists($results, 'toArray') ? $results->toArray() : (array)$results;
			$data['schema_category'] = !empty($is_smoking_cessation_main) ? '' : $this->load->controller('common/schema/category', $products_data);

			$url = '';

			if (isset($this->request->get['path'])) {
				$url .= '&path=' . $this->request->get['path'];
			}

			if (isset($this->request->get['filter'])) {
				$url .= '&filter=' . $this->request->get['filter'];
			}

			if (isset($this->request->get['limit'])) {
				$url .= '&limit=' . $this->request->get['limit'];
			}

			if (isset($this->request->get['category_product_search']) && isset($data['is_product_search_enabled']) && $data['is_product_search_enabled']) {	// product search enabled category
				$url .= '&category_product_search=' . $this->request->get['category_product_search'];
			}

			$data['sorts'] = [];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_default'),
				'value' => 'p.sort_order-ASC',
				'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=p.sort_order&order=ASC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_name_asc'),
				'value' => 'pd.name-ASC',
				'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=pd.name&order=ASC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_name_desc'),
				'value' => 'pd.name-DESC',
				'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=pd.name&order=DESC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_price_asc'),
				'value' => 'p.price-ASC',
				'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=p.price&order=ASC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_price_desc'),
				'value' => 'p.price-DESC',
				'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=p.price&order=DESC' . $url)
			];

			if ($this->config->get('config_review_status')) {
				$data['sorts'][] = [
					'text'  => $this->language->get('text_rating_desc'),
					'value' => 'rating-DESC',
					'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=rating&order=DESC' . $url)
				];

				$data['sorts'][] = [
					'text'  => $this->language->get('text_rating_asc'),
					'value' => 'rating-ASC',
					'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=rating&order=ASC' . $url)
				];
			}

			// $data['sorts'][] = [
			// 	'text'  => $this->language->get('text_model_asc'),
			// 	'value' => 'p.model-ASC',
			// 	'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=p.model&order=ASC' . $url)
			// ];

			// $data['sorts'][] = [
			// 	'text'  => $this->language->get('text_model_desc'),
			// 	'value' => 'p.model-DESC',
			// 	'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&sort=p.model&order=DESC' . $url)
			// ];

			$url = '';

			if (isset($this->request->get['path'])) {
				$url .= '&path=' . $this->request->get['path'];
			}

			if (isset($this->request->get['filter'])) {
				$url .= '&filter=' . $this->request->get['filter'];
			}

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['category_product_search']) && isset($data['is_product_search_enabled']) && $data['is_product_search_enabled']) {	// compounding category
				$url .= '&category_product_search=' . $this->request->get['category_product_search'];
			}

			$data['limits'] = [];

			$limits = array_unique([$this->config->get('config_pagination'), 25, 50, 75, 100]);

			sort($limits);

			foreach ($limits as $value) {
				$data['limits'][] = [
					'text'  => $value,
					'value' => $value,
					'href'  => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . $url . '&limit=' . $value)
				];
			}

			$url = '';

			if (isset($this->request->get['path'])) {
				$url .= '&path=' . $this->request->get['path'];
			}

			if (isset($this->request->get['filter'])) {
				$url .= '&filter=' . $this->request->get['filter'];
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

			if (isset($this->request->get['category_product_search']) && isset($data['is_product_search_enabled']) && $data['is_product_search_enabled']) {	// compounding category
				$url .= '&category_product_search=' . $this->request->get['category_product_search'];
			}

			$product_total = !empty($is_smoking_cessation_main) ? 0 : $this->model_catalog_product->getTotalProducts($filter_data);

			$data['pagination'] = $this->load->controller('common/pagination', [
				'total' => $product_total,
				'page'  => $page,
				'limit' => $limit,
				'url'   => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . $url . '&page={page}')
			]);

			$data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($product_total - $limit)) ? $product_total : ((($page - 1) * $limit) + $limit), $product_total, ceil($product_total / $limit));

			// https://developers.google.com/search/blog/2011/09/pagination-with-relnext-and-relprev
			if ($page == 1) {
				$this->document->addLink($this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->request->get['path']), 'canonical');
			} else {
				$this->document->addLink($this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->request->get['path'] . '&page=' . $page), 'canonical');
			}

			if ($page > 1) {
				$this->document->addLink($this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->request->get['path'] . (($page - 2) ? '&page=' . ($page - 1) : '')), 'prev');
			}

			if ($limit && ceil($product_total / $limit) > $page) {
				$this->document->addLink($this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->request->get['path'] . '&page=' . ($page + 1)), 'next');
			}

			$data['sort'] = $sort;
			$data['order'] = $order;
			$data['limit'] = $limit;
			$data['search'] = $filter_search;

			$search_url = '';

			if (isset($this->request->get['path'])) {
				$search_url .= '&path=' . $this->request->get['path'];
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

			$data['search_url'] = html_entity_decode($this->url->link('product/category', 'language=' . $this->config->get('config_language') . $search_url), ENT_QUOTES, 'UTF-8');

			$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));
			$data['enquiry'] = $this->url->link('information/contact', 'language=' . $this->config->get('config_language'));

			if (!empty($data['is_compounding'])) {
				$data['compounding_telephone'] = (string)$this->config->get('config_telephone');
			}

			$data['column_left'] = $this->load->controller('common/column_left');
			$data['column_right'] = $this->load->controller('common/column_right');
			$data['content_top'] = $this->load->controller('common/content_top');
			$data['content_bottom'] = $this->load->controller('common/content_bottom');
			$data['footer'] = $this->load->controller('common/footer');
			$data['header'] = $this->load->controller('common/header');

			// main smoking cessation category should not have any products or filters 
			if (!empty($is_smoking_cessation_main)) {
				$data['column_left'] = '';
				$data['column_right'] = '';
				$data['content_top'] = '';
				$data['content_bottom'] = '';
			}
			
			if ($is_not_allowed_to_access === true) {
				$this->session->data['login_token'] = oc_token(26);
				$data['login'] = $this->url->link('account/login.login', 'language=' . $this->config->get('config_language') . '&login_token=' . $this->session->data['login_token']);
				$data['redirect'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->request->get['path']);
				$data['register'] = $this->url->link('account/register', 'language=' . $this->config->get('config_language') . ($is_smoking_cessation_restricted ? '&add_profile=1&redirect=' . urlencode($data['redirect']) : ''));
				$data['forgotten'] = $this->url->link('account/forgotten', 'language=' . $this->config->get('config_language'));
				// $data['redirect'] = $this->url->link($this->request->get['route'],http_build_query($this->request->get),true);
				$data['blog'] = $this->url->link('cms/blog', 'language=' . $this->config->get('config_language'));

				//smoking_cessation
				$data['is_smoking_cessation'] = $is_smoking_cessation_restricted;
				if ($is_smoking_cessation_restricted) {
					$data['AT_upload_prescription_icon'] = 'image/catalog/elements/smoking_cessation_menu/upload_prescription_icon.png';
					$data['AT_start_journey_icon'] = 'image/catalog/elements/smoking_cessation_menu/alternative_therapy_icon.png';
					$data['smoking_cessation_menu'] = $this->load->controller('common/smoking_cessation_menu', [
						'category_id' => $category_id
					]);
				}
				
				$this->response->setOutput($this->load->view('product/categoryrestricted', $data));
			} else  {
				$this->response->setOutput($this->load->view('product/category', $data));
			}
		} else {
			return new \Opencart\System\Engine\Action('error/not_found');
		}

		return null;
	}

	public function access_request(): void {
		if(isset($this->request->post['upload_code']) && $this->request->post['upload_code'] != ""){
			$this->load->model('catalog/category');
			if($this->customer->isLogged()){
				$category_id = $this->request->get['category_id'];
				$path = $this->request->get['path'];
				$upload_code = $this->request->post['upload_code'];
				$this->model_catalog_category->requestAccess($category_id, $upload_code, $this->customer->getId());
			}
			
			$this->response->redirect($this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=549'));
		} else {
			$this->response->redirect($this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=549'));
			exit;
		}
	}

	public function smoking_cessation_access_request(): void {
		$this->load->model('catalog/category');

		$at_category_id = $this->model_catalog_category->getSmokingCessationAtCategoryId();
		$redirect = $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->model_catalog_category->getSmokingCessationCategoryPath($at_category_id));

		if (isset($this->request->post['upload_code']) && $this->request->post['upload_code'] != "") {
			if ($this->customer->isLogged()) {
				$category_id = (int)($this->request->get['category_id'] ?? $at_category_id);
				$upload_code = $this->request->post['upload_code'];

				if ($this->model_catalog_category->isSmokingCessationRestrictedCategory($category_id)) {
					$this->model_catalog_category->requestSmokingCessationAccess($category_id, $upload_code, $this->customer->getId());
				}
			}

			$this->response->redirect($redirect);
		} else {
			$this->response->redirect($redirect);
			exit;
		}
	}

}
