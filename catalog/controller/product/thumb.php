<?php
namespace Opencart\Catalog\Controller\Product;
/**
 * Class Thumb
 *
 * Can be loaded using $this->load->controller('product/thumb', $product_data);
 *
 * @example
 *
 * $product_data = [
 *     'description' => '',
 *     'thumb'       => '',
 *     'price'       => 1.00,
 *     'special'     => 0.00,
 *     'tax'         => 0.00,
 *     'minimum'     => 1,
 *     'href'        => ''
 * ];
 *
 * @package Opencart\Catalog\Controller\Product
 */
class Thumb extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @param array<string, mixed> $data array of data
	 *
	 * @return string
	 */
	public function index(array $data): string {
		$this->load->language('product/thumb');

		if (!$this->config->get('module_psa_status')) {
			$data['notify_enable'] = false;
		}

		$data['cart'] = $this->url->link('common/cart.info', 'language=' . $this->config->get('config_language'));

		$data['cart_add'] = $this->url->link('checkout/cart.add', 'language=' . $this->config->get('config_language'));
		$data['wishlist_add'] = $this->url->link('account/wishlist.add', 'language=' . $this->config->get('config_language'));
		$data['compare_add'] = $this->url->link('product/compare.add', 'language=' . $this->config->get('config_language'));

		$data['review_status'] = (int)$this->config->get('config_review_status');

		static $assets = false;

		$data['thumb_css'] = false;

		if (!$assets) {
			$data['thumb_css'] = true;
			$assets = true;
		}

		$current = (float)($data['gtm_price_numeric'] ?? 0);

		if ($current <= 0) {
			$current = (float)preg_replace('/[^0-9.]/', '', (string)($data['special'] ?: ($data['price'] ?? '')));
		}

		$retail = (float)preg_replace('/[^0-9.]/', '', (string)($data['retail_price'] ?? ''));
		$data['discount_percent'] = ($current > 0 && $retail > $current) ? (int)round((($retail - $current) / $retail) * 100) : 0;

		// GTM select_item - GA4 ecommerce event when user clicks product
		$price_numeric = isset($data['gtm_price_numeric']) ? (float)$data['gtm_price_numeric'] : 0;
		$item_list = $data['gtm_item_list_name'] ?? 'Product List';
		$item_list_id = $data['gtm_item_list_id'] ?? '';
		$index = isset($data['gtm_index']) ? (int)$data['gtm_index'] : 0;
		$item_category = $data['gtm_item_category'] ?? '';

		$data['gtm_select_item'] = [
			'event'     => 'select_item',
			'ecommerce' => [
				'items' => [
					[
						'item_id'       => (string)($data['product_id'] ?? ''),
						'item_name'     => (string)($data['name'] ?? ''),
						'item_brand'    => (string)($data['manufacturer_name'] ?? ''),
						'item_category' => $item_category,
						'item_list_name'=> $item_list,
						'item_list_id'  => $item_list_id,
						'price'         => round($price_numeric, 2),
						'quantity'      => 1,
						'index'         => $index,
					]
				]
			]
		];

		$qty = (int)($data['minimum'] ?? 1);
		$value = round($price_numeric * $qty, 2);
		$data['gtm_add_to_cart'] = [
			'event'     => 'add_to_cart',
			'ecommerce' => [
				'currency' => $this->session->data['currency'],
				'value'    => $value,
				'items'    => [
					[
						'item_id'       => (string)($data['product_id'] ?? ''),
						'item_name'     => (string)($data['name'] ?? ''),
						'item_brand'    => (string)($data['manufacturer_name'] ?? ''),
						'item_category' => $item_category,
						'price'         => round($price_numeric, 2),
						'quantity'      => $qty,
						'index'         => 0,
					]
				]
			]
		];

		return $this->load->view('product/thumb', $data);
	}
}
