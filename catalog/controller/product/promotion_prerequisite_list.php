<?php
namespace Opencart\Catalog\Controller\Product;

/**
 * Builds category-style product thumbs + GTM list for promotion prerequisite products.
 */
class PromotionPrerequisiteList extends \Opencart\System\Engine\Controller {
	/**
	 * @param array<int, array<string, mixed>> $results Rows from model_catalog_product->getProducts()
	 * @param array<string, mixed>             $data    Must include heading_title; passed by reference for retail_price side effects (unused)
	 * @param int                              $promotionId
	 * @return array{0: array<int, string>, 1: array<string, mixed>}
	 */
	public function build(array $results, array &$data, int $promotionId): array {
		$this->load->model('tool/image');
		$this->load->model('extension/module/product_label');

		$products = [];
		$gtm_index = 0;
		$gtm_view_items = [];
		$lang = $this->config->get('config_language');

		foreach ($results as $result) {
			if (isset($result) && $result === []) {
				continue;
			}

			$product_labels_det = [];

			$description = trim(strip_tags(html_entity_decode($result['description'] ?? '', ENT_QUOTES, 'UTF-8')));

			if (oc_strlen($description) > $this->config->get('config_product_description_length')) {
				$description = oc_substr($description, 0, $this->config->get('config_product_description_length')) . '..';
			}

			if (!empty($result['image']) && is_file(DIR_IMAGE . html_entity_decode($result['image'], ENT_QUOTES, 'UTF-8'))) {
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

			$saved_price = 0;

			if (!empty($result['special'])) {
				$price_with_tax = $this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax'));
				$retail_with_tax = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$saved_price = $retail_with_tax - $price_with_tax;
			} else {
				$price_with_tax = $this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$retail_with_tax = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$saved_price = $retail_with_tax - $price_with_tax;
			}

			if (($this->customer->isLogged() || !$this->config->get('config_customer_price')) && $result['retail_price'] > 0) {
				$retail_price_display = $this->currency->format($this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$retail_price_display = false;
			}

			$product_labels_det = $this->model_extension_module_product_label->getProductLabelsForDisplay($result['product_id'], $result);

			$thumb_swap = false;
			if ((int)($result['nicotine_vaping'] ?? 0) === 1 || (int)($result['smoking_cessation_device'] ?? 0) === 1) {
				$thumb_swap = $this->model_tool_image->resize('quit.jpg', $this->config->get('config_image_thumb_width'), $this->config->get('config_image_thumb_height'));
			}

			if ($saved_price > 0) {
				$saved_price = $this->currency->format($saved_price, $this->session->data['currency']);
			} else {
				$saved_price = 0;
			}

			$price_numeric = $this->tax->calculate((float)($result['special'] ?: $result['price']), $result['tax_class_id'], $this->config->get('config_tax'));
			$product_link_query = 'language=' . $lang . '&product_id=' . $result['product_id'];

			$heading = $data['heading_title'] ?? '';

			$product_data = [
				'description'        => $description,
				'thumb'              => $this->model_tool_image->resize($image, $this->config->get('config_image_product_width'), $this->config->get('config_image_product_height')),
				'price'              => $price,
				'special'            => $special,
				'product_labels_det' => $product_labels_det,
				'saved_price'        => $saved_price,
				'retail_price'       => $retail_price_display,
				'tax'                => $tax,
				'thumb_swap'         => $thumb_swap,
				'nicotine_vaping'    => (int)($result['nicotine_vaping'] ?? 0),
				'minimum'            => $result['minimum'] > 0 ? $result['minimum'] : 1,
				'href'               => $this->url->link('product/product', $product_link_query),
				'gtm_price_numeric'  => $price_numeric,
				'gtm_index'          => $gtm_index,
				'gtm_item_list_name' => $heading,
				'gtm_item_list_id'   => (string)$promotionId,
				'gtm_item_category'  => $heading,
			] + $result;

			$products[] = $this->load->controller('product/thumb', $product_data);

			$gtm_view_items[] = [
				'item_id'       => (string)$result['product_id'],
				'item_name'     => $result['name'],
				'item_brand'    => $result['manufacturer_name'] ?? '',
				'item_category' => $heading,
				'price'         => round($price_numeric, 2),
				'quantity'      => 1,
				'index'         => $gtm_index,
			];
			$gtm_index++;
		}

		$heading = $data['heading_title'] ?? '';

		$gtm = [
			'event'     => 'view_item_list',
			'ecommerce' => [
				'item_list_name' => $heading,
				'item_list_id'   => (string)$promotionId,
				'items'          => $gtm_view_items,
			],
		];

		return [$products, $gtm];
	}
}
