<?php
namespace Opencart\Catalog\Controller\Extension\Opencart\Module;
/**
 * Class Featured
 *
 * @package Opencart\Catalog\Controller\Extension\Opencart\Module
 */
class Featured extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @param array<string, mixed> $setting array of data
	 *
	 * @return string
	 */
	public function index(array $setting): string {
		$this->load->language('extension/opencart/module/featured');

		$data['axis'] = $setting['axis'];
		$data['heading_title'] = $setting['name'];
		$data['products'] = [];

		// Product
		$this->load->model('catalog/product');

		// Image
		$this->load->model('tool/image');

		$language_id = (int)$this->config->get('config_language_id');
		$psa_stock_status = $this->config->get('psa_stock_status');
		$psa_product_qty = max(1, (int)$this->config->get('psa_product_qty'));

		if (empty($psa_stock_status)){
			$psa_stock_status = array(0);
		}

		if (!empty($setting['product'])) {
			$products = [];

			foreach ($setting['product'] as $product_id) {
				$product_info = $this->model_catalog_product->getProduct($product_id);

				if ($product_info) {
					$products[] = $product_info;
				}
			}

			$product_labels = [];
			$this->load->model('extension/module/product_label');

			foreach ($products as $product) {
				$product_labels_det = [];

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

				$psa_m_rule 	= false;
				$psa_m_notify 	= false;
				if ($this->config->get('psa_manual_rule')) {
					$psa_m_rule = true;
					$is_notify = $this->db->query("SELECT count(*) as total FROM `" . DB_PREFIX . "out_of_stock_product` WHERE product_id = '".(int)$product['product_id']."'");
					if ($is_notify->row['total'] > 0) {
						$psa_m_notify = true;
					}
				}

				$notify_enable = ((!$psa_m_rule && ($product['quantity'] < $psa_product_qty) && ((in_array($product['stock_status_id'], $psa_stock_status)) || (in_array(0,$psa_stock_status)) ) || $psa_m_notify))? true : false;

				$product_data = [
					'product_id'  => $product['product_id'],
					'thumb'       => $image,
					'name'        => $product['name'],
					'quantity'          => $product['quantity'],
					'stock_status_id'   => $product['stock_status_id'],
					'button_cart'	    => $notify_enable ? $this->config->get('psa_notifybtn_o'.$language_id):$this->language->get('button_cart'),
					'notify_enable'	    => $notify_enable ? true:false,
					'description' => oc_substr(trim(strip_tags(html_entity_decode($product['description'], ENT_QUOTES, 'UTF-8'))), 0, $this->config->get('config_product_description_length')) . '..',
					'price'       => $price,
					'special'     => $special,
					'tax'         => $tax,
					'product_labels_det' => $product_labels_det,
					'saved_price' => $saved_price,
					'thumb_swap'  =>  $thumb_swap,
					'retail_price' => $data['retail_price'],
					'minimum'     => $product['minimum'] > 0 ? $product['minimum'] : 1,
					'rating'      => (int)$product['rating'],
					'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product['product_id'])
				];

				$data['products'][] = $this->load->controller('product/thumb', $product_data);
			}
		}

		if ($data['products']) {
			return $this->load->view('extension/opencart/module/featured', $data);
		} else {
			return '';
		}
	}
}
