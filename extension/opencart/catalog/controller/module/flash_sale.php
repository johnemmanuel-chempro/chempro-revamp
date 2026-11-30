<?php
namespace Opencart\Catalog\Controller\Extension\Opencart\Module;
/**
 * Class Flash Sale
 *
 * @package Opencart\Catalog\Controller\Extension\Opencart\Module
 */
class FlashSale extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @param array<string, mixed> $setting array of data
	 *
	 * @return string
	 */
	public function index(array $setting): string {
		$this->load->language('extension/opencart/module/flash_sale');

		if (!empty($setting['date_end']) && time() > strtotime($setting['date_end'] . ' 23:59:59')) {
			return '';
		}

		$data['axis'] = $setting['axis'];
		$data['module_title'] = $setting['name'];


		$data['date_start'] = $setting['date_start'];
		$data['date_end'] = $setting['date_end'];

		$data['products'] = [];

		// Product
		$this->load->model('catalog/product');

		// Image
		$this->load->model('tool/image');

		if (!empty($setting['product']) && $data['date_start'] <= date('Y-m-d')) {
			$products = [];

			$product_labels = array();
			$this->load->model('extension/module/product_label');

			foreach ($setting['product'] as $product_id) {
				$product_info = $this->model_catalog_product->getProduct($product_id);

				if ($product_info) {
					$products[] = $product_info;
				}
			}

			$highest_discount = 0;
			
			foreach ($products as $product) {
				$product_labels_det =[];
				
				if ($product['image']) {
					$image = $this->model_tool_image->resize(html_entity_decode($product['image'], ENT_QUOTES, 'UTF-8'), $setting['width'], $setting['height']);
				} else {
					$image = $this->model_tool_image->resize('placeholder.png', $setting['width'], $setting['height']);
				}

				if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
					$price = $this->currency->format($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$price = false;
				}

				if ((float)$product['special']) {
					$special = $this->currency->format($this->tax->calculate($product['special'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$special = false;
				}

				if ($this->config->get('config_tax')) {
					$tax = $this->currency->format((float)$product['special'] ? $product['special'] : $product['price'], $this->session->data['currency']);
				} else {
					$tax = false;
				}
				if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
					$retail_price = $this->currency->format($this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$retail_price = false;
				}

				$sp_percent = 0;

				if ((float)$product['price'] > 0 && (float)$product['special'] > 0 && (float)$product['special'] < (float)$product['price']) {
					$sp_percent = round((((float)$product['price'] - (float)$product['special']) / (float)$product['price']) * 100);
					if($sp_percent > 0){
						if($highest_discount < $sp_percent){
							$highest_discount = round($sp_percent);
						}
					}
				}
					
				$product_labels_det = $this->model_extension_module_product_label->getProductLabelsForDisplay($product['product_id'], $product);

				$tax_class_id = $product['tax_class_id'];

				if (!empty($product['special'])) {
					$price_with_tax   = $this->tax->calculate($product['special'], $product['tax_class_id'], $this->config->get('config_tax'));
					$retail_with_tax  = $this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));
	
					$saved_price = $retail_with_tax - $price_with_tax;
				} else {
					$price_with_tax   = $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax'));
					$retail_with_tax  = $this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));
	
					$saved_price = $retail_with_tax - $price_with_tax;
				}
				
				if($saved_price > 0){
					$saved_price = $this->currency->format($saved_price, $this->session->data['currency']);
				} else {
					$saved_price = 0;
				}

				if (($this->customer->isLogged() || !$this->config->get('config_customer_price')) && $product['retail_price'] > 0) {
					$data['retail_price'] = $this->currency->format($this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$data['retail_price'] = false;
				}

				
				$thumb_swap = false;
				if($product['nicotine_vaping'] == 1 || $product['smoking_cessation_device'] == 1){
					$thumb_swap = $this->model_tool_image->resize('quit.jpg', $this->config->get('config_image_thumb_width'), $this->config->get('config_image_thumb_height'));
				}
				
				
				$data['logged'] = $this->customer->isLogged();
				
				$product_data = [
					'product_id'  => $product['product_id'],
					'thumb'       => $image,
					'product_labels_det' => $product_labels_det,
					'name'        => $product['name'],
					'description' => oc_substr(trim(strip_tags(html_entity_decode($product['description'], ENT_QUOTES, 'UTF-8'))), 0, $this->config->get('config_product_description_length')) . '..',
					'price'       => $price,
					'special'     => $special,
					'tax'         => $tax,
					'product_labels_det' => $product_labels_det,
					'saved_price' => $saved_price,
					'retail_price' => $data['retail_price'],
					'thumb_swap'  =>  $thumb_swap,
					'minimum'     => $product['minimum'] > 0 ? $product['minimum'] : 1,
					'rating'      => (int)$product['rating'],
					'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product['product_id'])
				];

				$data['products'][] = $this->load->controller('product/thumb', $product_data);
			}
		}

		$data['highest_discount'] = $highest_discount;

		if ($data['products']) {
			return $this->load->view('extension/opencart/module/flash_sale', $data);
		} else {
			return '';
		}
	}
}
