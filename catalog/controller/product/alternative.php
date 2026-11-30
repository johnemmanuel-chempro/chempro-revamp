<?php
namespace Opencart\Catalog\Controller\Product;
/**
 * Class Related
 *
 * Can be loaded using $this->load->controller('product/related');
 *
 * @package Opencart\Catalog\Controller\Product
 */
class Alternative extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return ?\Opencart\System\Engine\Action
	 */
	public function index(): string {
		$this->load->language('product/alternative'); 

		if (isset($this->request->get['product_id'])) {
			$product_id = (int)$this->request->get['product_id'];
		} else {
			$product_id = 0;
		}

		$this->load->model('catalog/product');

		$data['products'] = [];

		$product_labels = [];
		$this->load->model('extension/module/product_label');
		
		
			
		$results = $this->model_catalog_product->getAlternative($product_id);
		$gtm_index = 0;
		$gtm_view_items = [];
		foreach ($results as $result) {
			$saved_price = 0;
			$product_labels_det = [];
			if(isset($result) && $result === []) {
				continue;
			}
			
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


			$product_labels_det = $this->model_extension_module_product_label->getProductLabelsForDisplay($result['product_id'], $result);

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

			$price_numeric = $this->tax->calculate((float)($result['special'] ?: $result['price']), $result['tax_class_id'], $this->config->get('config_tax'));
			$product_data = [
				'thumb'       => $this->model_tool_image->resize($image, $this->config->get('config_image_related_width'), $this->config->get('config_image_related_height')),
				'description' => $description,
				'price'       => $price,
				'special'     => $special,
				'product_labels_det' => $product_labels_det,
				'saved_price' => $saved_price,
				'retail_price' => $data['retail_price'],
				'thumb_swap'  =>  $thumb_swap,
				'tax'         => $tax,
				'minimum'     => $result['minimum'] > 0 ? $result['minimum'] : 1,
				'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id']),
				'gtm_price_numeric'  => $price_numeric,
				'gtm_index'          => $gtm_index,
				'gtm_item_list_name' => 'Alternative Products',
				'gtm_item_list_id'   => 'alternative',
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
				'item_list_name' => 'Alternative Products',
				'item_list_id'   => 'alternative',
				'items'          => $gtm_view_items,
			]
		];

		return $this->load->view('product/alternative', $data);

	}
}
