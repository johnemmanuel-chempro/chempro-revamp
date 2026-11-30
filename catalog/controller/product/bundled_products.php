<?php
namespace Opencart\Catalog\Controller\Product;
/**
 * Class BundledProducts
 *
 * Can be loaded using $this->load->controller('product/bundled_products');
 *
 * @package Opencart\Catalog\Controller\Product
 */
class BundledProducts extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return string
	 */
	public function index(): string {
		$this->load->language('product/bundled_products');

		if (isset($this->request->get['product_id'])) {
			$product_id = (int)$this->request->get['product_id'];
		} else {
			$product_id = 0;
		}

		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$data['products'] = [];

		$results = $this->model_catalog_product->getBundledProducts($product_id);

		foreach ($results as $result) {
			if (isset($result) && $result === []) {
				continue;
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

			if (!empty($result['special'])) {
				$price_with_tax = $this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax'));
				$retail_with_tax = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$saved_price = $retail_with_tax - $price_with_tax;
			} else {
				$price_with_tax = $this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$retail_with_tax = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$saved_price = $retail_with_tax - $price_with_tax;
			}

			if ($saved_price > 0) {
				$saved_price = $this->currency->format($saved_price, $this->session->data['currency']);
			} else {
				$saved_price = false;
			}

			if (($this->customer->isLogged() || !$this->config->get('config_customer_price')) && $result['retail_price'] > 0) {
				$retail_price = $this->currency->format($this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$retail_price = false;
			}

			$subtitle = trim($result['model'] ?? '');

			if (!$subtitle) {
				$description = trim(strip_tags(html_entity_decode($result['description'] ?? '', ENT_QUOTES, 'UTF-8')));

				if (oc_strlen($description) > 80) {
					$subtitle = oc_substr($description, 0, 80) . '..';
				} else {
					$subtitle = $description;
				}
			}

			$data['products'][] = [
				'product_id'   => $result['product_id'],
				'name'         => $result['name'],
				'subtitle'     => $subtitle,
				'thumb'        => $this->model_tool_image->resize($image, $this->config->get('config_image_related_width'), $this->config->get('config_image_related_height')),
				'price'        => $price,
				'special'      => $special,
				'retail_price' => $retail_price,
				'saved_price'  => $saved_price,
				'href'         => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'])
			];
		}

		return $this->load->view('product/bundled_products', $data);
	}
}
