<?php
namespace Opencart\Catalog\Controller\Product;
/**
 * Class Special
 *
 * @package Opencart\Catalog\Controller\Product
 */
class Special extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('product/special');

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

		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->setDescription($this->language->get('heading_description'));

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

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		if (isset($this->request->get['limit'])) {
			$url .= '&limit=' . $this->request->get['limit'];
		}

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . $url)
		];

		// Product
		$data['products'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $limit,
			'limit' => $limit
		];

		$this->load->model('catalog/product');

		// Image
		$this->load->model('tool/image');

		$language_id        = (int)$this->config->get('config_language_id');
		$psa_stock_status   = $this->config->get('psa_stock_status');
		$psa_product_qty    = max(1, (int)$this->config->get('psa_product_qty'));

		if (empty($psa_stock_status)){
			$psa_stock_status = array(0);
		}

		$this->load->model('extension/module/product_label');
		$results = $this->model_catalog_product->getSpecials($filter_data);
		$product_labels_det = [];
		$gtm_index = 0;
		$gtm_view_items = [];
		foreach ($results as $result) {
			$saved_price = 0;
			if(isset($result) && $result === []) {
				continue;
			}

			$product_labels_det = $this->model_extension_module_product_label->getProductLabelsForDisplay($result['product_id'], $result);
			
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
			
			if ($saved_price > 0) {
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

			$price_numeric = $this->tax->calculate((float)($result['special'] ?: $result['price']), $result['tax_class_id'], $this->config->get('config_tax'));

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
				'thumb_swap'  =>  $thumb_swap,
				'retail_price' => $data['retail_price'],
				'minimum'     => $result['minimum'] > 0 ? $result['minimum'] : 1,
				'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'] . $url),
				'gtm_price_numeric'  => $price_numeric,
				'gtm_index'          => $gtm_index,
				'gtm_item_list_name' => 'Special Offers',
				'gtm_item_list_id'   => 'special',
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
				'item_list_name' => 'Special Offers',
				'item_list_id'   => 'special',
				'items'          => $gtm_view_items,
			]
		];

		$url = '';

		if (isset($this->request->get['limit'])) {
			$url .= '&limit=' . $this->request->get['limit'];
		}

		$data['sorts'] = [];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_default'),
			'value' => 'p.sort_order-ASC',
			'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=p.sort_order&order=ASC' . $url)
		];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_name_asc'),
			'value' => 'pd.name-ASC',
			'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=pd.name&order=ASC' . $url)
		];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_name_desc'),
			'value' => 'pd.name-DESC',
			'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=pd.name&order=DESC' . $url)
		];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_price_asc'),
			'value' => 'ps.price-ASC',
			'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=ps.price&order=ASC' . $url)
		];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_price_desc'),
			'value' => 'ps.price-DESC',
			'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=ps.price&order=DESC' . $url)
		];

		if ($this->config->get('config_review_status')) {
			$data['sorts'][] = [
				'text'  => $this->language->get('text_rating_desc'),
				'value' => 'rating-DESC',
				'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=rating&order=DESC' . $url)
			];

			$data['sorts'][] = [
				'text'  => $this->language->get('text_rating_asc'),
				'value' => 'rating-ASC',
				'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=rating&order=ASC' . $url)
			];
		}

		$data['sorts'][] = [
			'text'  => $this->language->get('text_model_asc'),
			'value' => 'p.model-ASC',
			'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=p.model&order=ASC' . $url)
		];

		$data['sorts'][] = [
			'text'  => $this->language->get('text_model_desc'),
			'value' => 'p.model-DESC',
			'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&sort=p.model&order=DESC' . $url)
		];

		$url = '';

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
				'href'  => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . $url . '&limit=' . $value)
			];
		}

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

		$product_total = $this->model_catalog_product->getTotalSpecials();

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $product_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('product/special', 'language=' . $this->config->get('config_language') . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($product_total - $limit)) ? $product_total : ((($page - 1) * $limit) + $limit), $product_total, ceil($product_total / $limit));

		// https://developers.google.com/search/blog/2011/09/pagination-with-relnext-and-relprev
		if ($page == 1) {
			$this->document->addLink($this->url->link('product/special', 'language=' . $this->config->get('config_language')), 'canonical');
		} else {
			$this->document->addLink($this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&page=' . $page), 'canonical');
		}

		if ($page > 1) {
			$this->document->addLink($this->url->link('product/special', 'language=' . $this->config->get('config_language') . (($page - 2) ? '&page=' . ($page - 1) : '')), 'prev');
		}

		if ($limit && ceil($product_total / $limit) > $page) {
			$this->document->addLink($this->url->link('product/special', 'language=' . $this->config->get('config_language') . '&page=' . ($page + 1)), 'next');
		}

		$data['sort'] = $sort;
		$data['order'] = $order;
		$data['limit'] = $limit;

		$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('product/special', $data));
	}
}
