<?php
namespace Opencart\Catalog\Controller\Information;

class Promotions extends \Opencart\System\Engine\Controller {
	private function languageParam(): string {
		return 'language=' . $this->config->get('config_language');
	}

	public function index(): void {
		$this->load->language('information/promotions');

		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->setDescription($this->language->get('meta_description'));

		$lang = $this->languageParam();

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', $lang),
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('information/promotions', $lang),
		];

		$data['heading_title'] = $this->language->get('heading_title');
		$data['text_shop_now'] = $this->language->get('text_shop_now');
		$data['text_empty'] = $this->language->get('text_empty');
		$data['text_intro_heading'] = $this->language->get('text_intro_heading');
		$data['text_intro_lead'] = $this->language->get('text_intro_lead');

		$hero_fs = DIR_APPLICATION . 'view/image/promotions-special-offers-hero.png';
		$data['promotions_hero'] = is_file($hero_fs) ? 'catalog/view/image/promotions-special-offers-hero.png' : '';

		$this->load->model('extension/opencart/module/promotion_manager');
		$this->load->model('tool/image');

		$promotions = array_values($this->model_extension_opencart_module_promotion_manager->getActivePromotions());
		usort($promotions, static function (array $a, array $b): int {
			$by_sort = ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
			if ($by_sort !== 0) {
				return $by_sort;
			}

			return ($b['promotion_id'] <=> $a['promotion_id']);
		});

		$thumb_w = 480;
		$thumb_h = 640;

		$data['promotions'] = [];

		foreach ($promotions as $promo) {
			$thumb_src = $promo['thumb_banner'] ?? '';
			if ($thumb_src !== '' && is_file(DIR_IMAGE . html_entity_decode($thumb_src, ENT_QUOTES, 'UTF-8'))) {
				$image = $this->model_tool_image->resize($thumb_src, $thumb_w, $thumb_h);
			} else {
				$image = $this->model_tool_image->resize('no_image.png', $thumb_w, $thumb_h);
			}

			$info_href = $this->url->link('information/promotions.info', 'promotion_id=' . (int)$promo['promotion_id'] . '&' . $lang);

			$data['promotions'][] = [
				'promotion_id' => (int)$promo['promotion_id'],
				'name'         => $promo['name'],
				'image'        => $image,
				'href'         => $info_href,
				'date_start'   => $promo['date_start'],
				'date_end'     => $promo['date_end'],
			];
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('information/promotions', $data));
	}

	public function info(): void {
		$this->load->language('information/promotions');
		$this->load->language('product/category');

		$promotion_id = (int)($this->request->get['promotion_id'] ?? 0);

		$this->load->model('extension/opencart/module/promotion_manager');
		$promotion = $promotion_id ? $this->model_extension_opencart_module_promotion_manager->getActivePromotion($promotion_id) : [];

		if (!$promotion) {
			$this->response->redirect($this->url->link('error/not_found', $this->languageParam()));

			return;
		}

		$lang = $this->languageParam();
		$langCode = $this->config->get('config_language');

		if (isset($this->request->get['sort'])) {
			$sort = (string)$this->request->get['sort'];
		} else {
			$sort = 'p.sort_order';
		}

		if (isset($this->request->get['order'])) {
			$order = (string)$this->request->get['order'];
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

		$this->document->setTitle($promotion['name']);
		$this->document->setDescription($this->language->get('meta_description'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', $lang),
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('information/promotions', $lang),
		];

		$data['breadcrumbs'][] = [
			'text' => $promotion['name'],
			'href' => $this->url->link('information/promotions.info', 'promotion_id=' . $promotion_id . '&' . $lang),
		];

		$data['heading_title'] = $promotion['name'];
		$data['text_continue'] = $this->language->get('text_continue');
		$data['continue'] = $this->url->link('common/home', $lang);
		$data['promotion_description'] = trim(html_entity_decode((string)($promotion['description'] ?? ''), ENT_QUOTES, 'UTF-8'));

		$this->load->model('tool/image');

		// Match product/category: wide desktop banner + square mobile; only landing web/mobile assets (no thumb on desktop).
		$banner_web_w = 1920;
		$banner_web_h = 350;
		$banner_mobile_w = 1080;
		$banner_mobile_h = 1080;

		$data['banner_web'] = '';
		$data['banner_mobile'] = '';
		$web = (string)($promotion['landing_banner_web'] ?? '');
		$mobile = (string)($promotion['landing_banner_mobile'] ?? '');

		if ($web !== '' && is_file(DIR_IMAGE . html_entity_decode($web, ENT_QUOTES, 'UTF-8'))) {
			$data['banner_web'] = $this->model_tool_image->resize($web, $banner_web_w, $banner_web_h);
		}
		if ($mobile !== '' && is_file(DIR_IMAGE . html_entity_decode($mobile, ENT_QUOTES, 'UTF-8'))) {
			$data['banner_mobile'] = $this->model_tool_image->resize($mobile, $banner_mobile_w, $banner_mobile_h);
		}

		if ($data['banner_mobile'] === '' && $web !== '' && is_file(DIR_IMAGE . html_entity_decode($web, ENT_QUOTES, 'UTF-8'))) {
			$data['banner_mobile'] = $this->model_tool_image->resize($web, $banner_mobile_w, $banner_mobile_h);
		}

		$data['image_alt'] = $promotion['name'];

		$listing_product_ids = $this->model_extension_opencart_module_promotion_manager->getPromotionListingProductIds($promotion);

		$this->load->model('catalog/product');

		$data['products'] = [];
		$data['gtm_view_item_list'] = null;

		if ($listing_product_ids) {
			$filter_data = [
				'filter_product_ids' => $listing_product_ids,
				'sort'               => $sort,
				'order'              => $order,
				'start'              => ($page - 1) * $limit,
				'limit'              => $limit,
			];

			$product_total = $this->model_catalog_product->getTotalProducts($filter_data);
			$results = $this->model_catalog_product->getProducts($filter_data);

			$builder = new \Opencart\Catalog\Controller\Product\PromotionPrerequisiteList($this->registry);
			[$data['products'], $data['gtm_view_item_list']] = $builder->build($results, $data, $promotion_id);

			$url = '&promotion_id=' . $promotion_id;

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['limit'])) {
				$url .= '&limit=' . $this->request->get['limit'];
			}

			$data['sorts'] = [];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_default'),
				'value' => 'p.sort_order-ASC',
				'href'  => $this->url->link('information/promotions.info', $lang . $url . '&sort=p.sort_order&order=ASC'),
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_name_asc'),
				'value' => 'pd.name-ASC',
				'href'  => $this->url->link('information/promotions.info', $lang . $url . '&sort=pd.name&order=ASC'),
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_name_desc'),
				'value' => 'pd.name-DESC',
				'href'  => $this->url->link('information/promotions.info', $lang . $url . '&sort=pd.name&order=DESC'),
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_price_asc'),
				'value' => 'p.price-ASC',
				'href'  => $this->url->link('information/promotions.info', $lang . $url . '&sort=p.price&order=ASC'),
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_price_desc'),
				'value' => 'p.price-DESC',
				'href'  => $this->url->link('information/promotions.info', $lang . $url . '&sort=p.price&order=DESC'),
			];

			if ($this->config->get('config_review_status')) {
				$data['sorts'][] = [
					'text'  => $this->language->get('text_rating_desc'),
					'value' => 'rating-DESC',
					'href'  => $this->url->link('information/promotions.info', $lang . $url . '&sort=rating&order=DESC'),
				];

				$data['sorts'][] = [
					'text'  => $this->language->get('text_rating_asc'),
					'value' => 'rating-ASC',
					'href'  => $this->url->link('information/promotions.info', $lang . $url . '&sort=rating&order=ASC'),
				];
			}

			$data['limits'] = [];

			$limits = array_unique([(int)$this->config->get('config_pagination'), 25, 50, 75, 100]);
			sort($limits);

			foreach ($limits as $value) {
				$data['limits'][] = [
					'text'  => (string)$value,
					'value' => $value,
					'href'  => $this->url->link('information/promotions.info', $lang . $url . '&limit=' . (int)$value),
				];
			}

			$data['pagination'] = $this->load->controller('common/pagination', [
				'total' => $product_total,
				'page'  => $page,
				'limit' => $limit,
				'url'   => $this->url->link('information/promotions.info', $lang . $url . '&page={page}'),
			]);

			$data['results'] = sprintf($this->language->get('text_pagination'), $product_total ? (($page - 1) * $limit) + 1 : 0, min($page * $limit, $product_total), $product_total, $limit ? ceil($product_total / $limit) : 0);
		} else {
			$product_total = 0;
			$data['sorts'] = [];
			$data['limits'] = [];
			$data['pagination'] = '';
			$data['results'] = '';
		}

		$data['sort'] = $sort;
		$data['order'] = $order;
		$data['limit'] = $limit;
		$data['search'] = '';
		$data['is_product_search_enabled'] = false;
		$data['is_compounding'] = false;
		$data['how_to_order_content'] = '';
		$data['categories'] = [];
		$data['compare'] = $this->url->link('product/compare', 'language=' . $langCode);
		$data['text_compare'] = sprintf($this->language->get('text_compare'), isset($this->session->data['compare']) ? count($this->session->data['compare']) : 0);
		$data['button_continue'] = $this->language->get('button_continue');
		$data['adult_content_modal'] = '';
		$data['smoking_warning_modal'] = '';
		$data['schema_category'] = '';
		$data['schema_breadcrumb'] = $this->load->controller('common/schema/breadcrumb', $data['breadcrumbs']);

		$search_url = '&promotion_id=' . $promotion_id;
		if (isset($this->request->get['sort'])) {
			$search_url .= '&sort=' . $this->request->get['sort'];
		}
		if (isset($this->request->get['order'])) {
			$search_url .= '&order=' . $this->request->get['order'];
		}
		if (isset($this->request->get['limit'])) {
			$search_url .= '&limit=' . $this->request->get['limit'];
		}
		$data['search_url'] = html_entity_decode($this->url->link('information/promotions.info', 'language=' . $langCode . $search_url), ENT_QUOTES, 'UTF-8');
		$data['enquiry'] = $this->url->link('information/contact', 'language=' . $langCode);

		$this->document->addLink($this->url->link('information/promotions.info', $lang . '&promotion_id=' . $promotion_id), 'canonical');

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('information/promotion_category', $data));
	}
}
