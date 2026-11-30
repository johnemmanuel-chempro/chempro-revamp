<?php
namespace Opencart\Catalog\Controller\Extension\Opencart\Module;
/**
 * Class Special
 *
 * @package Opencart\Catalog\Controller\Extension\Opencart\Module
 */
class Special extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @param array<string, mixed> $setting array of filters
	 *
	 * @return string
	 */
	public function index(array $setting): string {
		$this->load->language('extension/opencart/module/special');

		$data['axis'] = $setting['axis'];
		$data['module_title'] = $setting['name'];

		// Product
		$data['products'] = [];

		$filter_data = [
			'sort'  => 'pd.name',
			'order' => 'ASC',
			'start' => 0,
			'limit' => $setting['limit']
		];

		$this->load->model('catalog/product');

		// Image
		$this->load->model('tool/image');

		$language_id = (int)$this->config->get('config_language_id');
		$psa_stock_status = $this->config->get('psa_stock_status');
		$psa_product_qty = max(1, (int)$this->config->get('psa_product_qty'));

		if (empty($psa_stock_status)){
			$psa_stock_status = array(0);
		}

		$results = $this->model_catalog_product->getSpecials($filter_data);

		if ($results) {

			$product_labels = [];
			$this->load->model('extension/module/product_label');

			foreach ($results as $result) {
				$product_labels_det = [];

				if ($result['image']) {
					$image = $this->model_tool_image->resize(html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'), $setting['width'], $setting['height']);
				} else {
					$image = $this->model_tool_image->resize('placeholder.png', $setting['width'], $setting['height']);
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
					'product_id'  => $result['product_id'],
					'quantity'          => $result['quantity'],
					'stock_status_id'   => $result['stock_status_id'],
					'button_cart'	    => $notify_enable ? $this->config->get('psa_notifybtn_o'.$language_id):$this->language->get('button_cart'),
					'notify_enable'	    => $notify_enable ? true:false,
					'thumb'       => $image,
					'name'        => $result['name'],
					'description' => oc_substr(trim(strip_tags(html_entity_decode($result['description'] ?? '', ENT_QUOTES, 'UTF-8'))), 0, $this->config->get('config_product_description_length')) . '..',
					'price'       => $price,
					'special'     => $special,
					'tax'         => $tax,
					'product_labels_det' => $product_labels_det,
					'saved_price' => $saved_price,
					'thumb_swap'  =>  $thumb_swap,
					'retail_price' => $data['retail_price'],
					'minimum'     => $result['minimum'] > 0 ? $result['minimum'] : 1,
					'rating'      => $result['rating'],
					'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'])
				];

				$data['products'][] = $this->load->controller('product/thumb', $product_data);
			}

			return $this->load->view('extension/opencart/module/special', $data);
		} else {
			return '';
		}
	}
}
