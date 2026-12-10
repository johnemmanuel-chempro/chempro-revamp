<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Cart
 *
 * Can be called from $this->load->controller('common/cart');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Cart extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return string
	 */
	public function index(): string {
		$this->load->language('common/cart');

		$data['text_shopping_cart'] = $this->language->get('text_shopping_cart');

		$totals = [];
		$taxes = $this->cart->getTaxes();
		$total = 0;

		// Cart
		$this->load->model('checkout/cart');
		$this->load->model('catalog/product');

		// Image
		$this->load->model('tool/image');

		// Display prices
		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			($this->model_checkout_cart->getTotals)($totals, $taxes, $total);

			$price_status = true;
		} else {
			$price_status = false;
		}


		$data['text_items'] = sprintf($this->language->get('text_items'), $this->cart->countProducts(), $this->currency->format($total, $this->session->data['currency']));
		$data['text_total_items'] = sprintf($this->currency->format($total, $this->session->data['currency']));

		// Products
		$data['products'] = [];

		$products = $this->model_checkout_cart->getProducts();
		$total_saved_price = 0;
		$total_rrp = 0;
		$num_medcan_products = 0;
		$num_non_medcan_products = 0;
		$num_animal_prescription_products = 0;
		$num_non_animal_prescription_products = 0;

		foreach ($products as $product) { 
			$isMedcanProduct = $this->model_catalog_product->isMedcanProduct($product['product_id']);
			if($isMedcanProduct){
				$num_medcan_products++;
			} else {
				$num_non_medcan_products++;
			}

			if ($product['option']) {
				foreach ($product['option'] as $key => $option) {
					if ($option['type'] != 'file') {
						$value = $option['value'];
					} else {
						$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

						if ($upload_info) {
							$value = $upload_info['name'];
						} else {
							$value = '';
						}
					}

					$product['option'][$key]['value'] = (oc_strlen($value) > 20 ? oc_substr($value, 0, 20) . '..' : $value);
				}
			}

			$subscription = '';

			if ($product['subscription']) {
				if ($product['subscription']['duration']) {
					$subscription .= sprintf($this->language->get('text_subscription_duration'), $price_status ?? $product['subscription']['price_text'], $product['subscription']['cycle'], $product['subscription']['frequency'], $product['subscription']['duration']);
				} else {
					$subscription .= sprintf($this->language->get('text_subscription_cancel'), $price_status ?? $product['subscription']['price_text'], $product['subscription']['cycle'], $product['subscription']['frequency']);
				}
			}

			if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
				$retail_price = $product['retail_price'];
			} else {
				$retail_price = 0;
			}

			if (!empty($product['special'])) {
                $price_with_tax   = $this->tax->calculate($product['special'], $product['tax_class_id'], $this->config->get('config_tax'));
                $retail_with_tax  = $this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));

                $saved_price = $retail_with_tax - $price_with_tax;
            } else {
                $price_with_tax   = $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax'));
                $retail_with_tax  = $this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));

                $saved_price = $retail_with_tax - $price_with_tax;
            }
			
			if($retail_with_tax > 0){
				$total_saved_price += $saved_price * $product['quantity'];
			}

			if($retail_with_tax > 0){
				$total_rrp += $retail_with_tax * intval($product['quantity']);
			}

			if($product['animal_prescription'] == 1){
				$num_animal_prescription_products++;
			} else {
				$num_non_animal_prescription_products++;
			}

			$remove_value = $price_status ? round($price_with_tax * $product['quantity'], 2) : 0;
			$data['products'][] = [
				'thumb'        => $this->model_tool_image->resize($product['image'], $this->config->get('config_image_cart_width'), $this->config->get('config_image_cart_height')),
				'subscription' => $subscription,
				'price'        => $price_status ? $product['price_text'] : '',
				'retail_price' => $this->currency->format($retail_with_tax, $this->session->data['currency']),
				'retail_price_int' => (int)$retail_with_tax,
				'discount_percent' => (empty($product['is_freebie']) && $retail_with_tax > $price_with_tax && $retail_with_tax > 0) ? (int)round((($retail_with_tax - $price_with_tax) / $retail_with_tax) * 100) : 0,
				'total'        => $price_status ? $product['total_text'] : '',
				'dangerous_good' => $product['dangerous_good'],
				'href'         => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product['product_id']),
				'gtm_remove_from_cart' => $price_status ? [
					'event'     => 'remove_from_cart',
					'ecommerce' => [
						'currency' => $this->session->data['currency'],
						'value'    => $remove_value,
						'items'    => [
							[
								'item_id'       => (string)$product['product_id'],
								'item_name'     => $product['name'],
								'item_brand'    => $product['manufacturer_name'] ?? '',
								'item_category' => '',
								'price'         => round($price_with_tax, 2),
								'quantity'      => (int)$product['quantity'],
								'index'         => 0,
							]
						]
					]
				] : []
			] + $product;
		}

		if($total_saved_price > 0){
			$data['total_saved_price'] = $this->currency->format($total_saved_price, $this->session->data['currency']);
			$data['total_saved_price_int'] = (double)$total_saved_price;
		} else {
			$data['total_saved_price'] = "";
		}

		if($total_rrp > 0){
			$data['total_rrp'] = $this->currency->format($total_rrp, $this->session->data['currency']);
		} else {
			$data['total_rrp'] = "";
		}
		
		
		$data['increment_quantity'] = $this->url->link('common/cart.increment_quantity', 'language=' . $this->config->get('config_language'));
		$data['decrement_quantity'] = $this->url->link('common/cart.decrement_quantity', 'language=' . $this->config->get('config_language'));

		if ($this->config->get('total_coupon_status')) {
			$this->load->language('extension/opencart/checkout/coupon');
			$data['save'] = $this->url->link('common/cart.couponsave', 'language=' . $this->config->get('config_language'), true);
			$data['coupon_remove'] = $this->url->link('common/cart.couponremove', 'language=' . $this->config->get('config_language'), true);
			if (isset($this->session->data['coupon'])) {
				$data['coupon'] = $this->session->data['coupon'];
			} else {
				$data['coupon'] = '';
			}

		}

		// Totals
		$data['totals'] = [];

		foreach ($totals as $total) {
			$data['totals'][] = ['text' => $this->currency->format($total['value'], $this->session->data['currency'])] + $total;
		}

		$data['check_route'] = isset($this->request->get['route']) ? $this->request->get['route'] : '';

		$data['list'] = $this->url->link('common/cart.info', 'language=' . $this->config->get('config_language'));
		$data['remove'] = $this->url->link('common/cart.remove', 'language=' . $this->config->get('config_language'));
		$data['clear'] = $this->url->link('common/cart.clear', 'language=' . $this->config->get('config_language'));

		$data['cart'] = $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'));
		$data['checkout'] = $this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'));

		if($num_medcan_products > 0 && $num_non_medcan_products == 0){
			$data['shipping'] = [];
			$data['hide_coupon'] = true;
		} else {
			$data['shipping'] = $this->freeShippingIndicator();
			$data['hide_coupon'] = false;
		}

		$data['coupon_offers'] = [];

		if ($this->config->get('total_coupon_status') && empty($data['hide_coupon'])) {
			try {
				$this->load->model('marketing/coupon');
				$data['coupon_offers'] = $this->model_marketing_coupon->getCartCouponOffers();
			} catch (\Throwable $e) {
				$data['coupon_offers'] = [];
			}
		}

		


		if ($this->config->get('config_cart_weight')) {
			$data['weight'] = $this->weight->format($this->cart->getWeight(), $this->config->get('config_weight_class_id'), $this->language->get('decimal_point'), $this->language->get('thousand_point'));
		} else {
			$data['weight'] = '';
		}


		if($num_animal_prescription_products > 0){
			if($this->cart->getWeight() > 5){
				$data['shipping'] = [];
			}
		}

		$cart_ids = [];

		foreach ($data['products'] as $product) {
			$cart_ids[] = (int)$product['product_id'];
		}

		$data['suggestions'] = $this->getSuggestions($cart_ids, $price_status);
		$data['cart_add'] = $this->url->link('checkout/cart.add', 'language=' . $this->config->get('config_language'));

		return $this->load->view('common/cart', $data);
	}

	/**
	 * Products from the Featured module named "You'll love this too".
	 *
	 * @param array<int, int> $cart_ids
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getSuggestions(array $cart_ids, bool $price_status): array {
		$query = $this->db->query("SELECT `setting` FROM `" . DB_PREFIX . "module` WHERE `code` = 'opencart.featured' AND `module_id` = '" . $this->db->escape(31) . "' LIMIT 1");

		if (!$query->num_rows) {
			return [];
		}

		$setting = json_decode($query->row['setting'], true);

		if (empty($setting['status']) || empty($setting['product']) || !is_array($setting['product'])) {
			return [];
		}

		$this->load->model('extension/module/product_label');

		$suggestions = [];

		foreach ($setting['product'] as $product_id) {
			if (count($suggestions) >= 12) {
				break;
			}

			$product_id = (int)$product_id;

			if (!$product_id || in_array($product_id, $cart_ids, true)) {
				continue;
			}

			$product = $this->model_catalog_product->getProduct($product_id);

			if (!$product) {
				continue;
			}

			$current = !empty($product['special']) ? (float)$product['special'] : (float)$product['price'];
			$current_tax = $this->tax->calculate($current, $product['tax_class_id'], $this->config->get('config_tax'));
			$retail_tax = $this->tax->calculate((float)$product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));
			$discount_percent = ($price_status && $retail_tax > $current_tax && $retail_tax > 0) ? (int)round((($retail_tax - $current_tax) / $retail_tax) * 100) : 0;
			$labels = $this->model_extension_module_product_label->getProductLabelsForDisplay($product_id, $product);

			$suggestions[] = [
				'product_id'       => $product_id,
				'name'             => $product['name'],
				'thumb'            => $this->model_tool_image->resize($product['image'] ?: 'placeholder.png', 120, 120),
				'price'            => $price_status ? $this->currency->format($current_tax, $this->session->data['currency']) : '',
				'retail_price'     => $price_status ? $this->currency->format($retail_tax, $this->session->data['currency']) : '',
				'discount_percent' => $discount_percent,
				'label'            => $labels[0]['label_name'] ?? '',
				'minimum'          => $product['minimum'] > 0 ? $product['minimum'] : 1,
				'href'             => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id)
			];
		}

		return $suggestions;
	}

	/**
	 * Info
	 *
	 * @return void
	 */
	public function info(): void {
		$this->response->setOutput($this->index());
	}

	/**
	 * Remove Product
	 *
	 * @return void
	 */
	public function remove(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->post['key'])) {
			$key = (int)$this->request->post['key'];
		} else {
			$key = 0;
		}

		if (!$this->cart->has($key)) {
			$json['error'] = $this->language->get('error_product');
		}

		if (!$json) {
			$this->cart->remove($key);

			$this->load->model('extension/opencart/module/promotion_manager');
			$this->model_extension_opencart_module_promotion_manager->removeFreebiesWhenPrerequisitesNotMet();

			$json['success'] = $this->language->get('text_remove');

			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
			unset($this->session->data['reward']);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Clear Cart
	 *
	 * @return void
	 */
	public function clear(): void {
		$this->load->language('checkout/cart');

		$json = [];

		$this->cart->clear();

		unset($this->session->data['shipping_method']);
		unset($this->session->data['shipping_methods']);
		unset($this->session->data['payment_method']);
		unset($this->session->data['payment_methods']);
		unset($this->session->data['reward']);
		unset($this->session->data['coupon']);

		$json['success'] = $this->language->get('text_remove');

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Free Shipping Indicator
	 *
	 * @return array<string, mixed>
	 */
	public function freeShippingIndicator(): array {
		if($this->config->get('shipping_custom_status')) { 
			$this->load->language('checkout/cart');
			// Must match extension/opencart/catalog/model/shipping/custom.php (free std when weight <= 5).
			$free_shipping_max_weight = 5.0;
			$cart_weight = (float)$this->cart->getWeight();

			$contains_prescription = 0;
			$min = 0;
			$cart_item_total = 0;
			$this->load->model('catalog/product');
			foreach ($this->cart->getProducts() as $product) {
				$price = 0;
				if ($this->model_catalog_product->isPrescription($product['product_id']) > 0) {
					if($product['animal_prescription'] != 1){
						$contains_prescription++;
					}
				}

				$special = '';

				$product_discounts = $this->model_catalog_product->getDiscounts($product['product_id']);

				foreach ($product_discounts as $product_discount) {
					if (($product_discount['date_start'] == '0000-00-00' || strtotime($product_discount['date_start']) < time()) && ($product_discount['date_end'] == '0000-00-00' || strtotime($product_discount['date_end']) > time())) {
						$special = $this->currency->format($product_discount['price'], $this->config->get('config_currency'));

						break;
					}
				}

				if($special > 0){
					$price = $special;
				} else {
					$price = $product['price'];
				}



				if($this->model_catalog_product->isMedcanProduct($product['product_id']) == false){
					$cart_item_total += ($this->tax->calculate($price, $product['tax_class_id'], $this->config->get('config_tax')) * $product['quantity']);
				}
				
			}

			if($contains_prescription > 0) {
				$min = (float)$this->config->get('shipping_custom_pbsfreeamt');
			} else {
				$min = (float)$this->config->get('shipping_custom_freeamt');
			}

			$cart_item_total = bcdiv($cart_item_total, '1', 2);
			$balance = $min - $cart_item_total;
			$percentage = 0;

			if ($min > 0 && $cart_item_total > 0) {
				$percentage = min(100, ($cart_item_total / $min) * 100);
			}

			$remaining = '';
			$unlocked = false;
			$blocked = false;

			if ($balance > 0) {
				$remaining = $this->currency->format($balance, $this->session->data['currency']);
			} elseif ($cart_weight <= $free_shipping_max_weight) {
				$unlocked = true;
				$percentage = 100;
			} else {
				$blocked = true;
			}

			return [
				'percentage' => (int)round($percentage),
				'remaining'  => $remaining,
				'unlocked'   => $unlocked,
				'blocked'    => $blocked,
				'zero'       => $this->currency->format(0, $this->session->data['currency'])
			];
		}

		return [];
	}	
	
	/**
	 * Increase Product Quantity
	 *
	 * @return void
	 */
	public function increment_quantity(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->post['key'])) {
			$key = (int)$this->request->post['key'];
		} else {
			$key = 0;
		}

		if (isset($this->request->post['key_product_id'])) {
			$key_product_id = (int)$this->request->post['key_product_id'];
		} else {
			$key_product_id = 0;
		}

		if (isset($this->request->post['quantity'])) {
			$quantity = (int)$this->request->post['quantity'];
			$edit_from_input = true;
		} else {
			$quantity = 1;
			$edit_from_input = false;
		}

		if (!$this->cart->has($key)) {
			$json['error'] = $this->language->get('error_product');
		}
		
		$maximum = $this->cart->getProductMaximum($key_product_id);

		if($maximum > 0){
			if($this->cart->getProductQuantity($key_product_id) >= $maximum){
				$json['error'] = "Oops! You’ve reached the maximum quantity allowed for this product. Max quantity: " . $maximum;
			}
		}

		if (!$json) {
			
			$this->cart->increment_quantity($key, $quantity, $edit_from_input);
			// Invalidate cached shipping so cart dropdown totals (and shipping_cost) refresh on next load
			$this->load->model('extension/opencart/module/promotion_manager');
			$this->model_extension_opencart_module_promotion_manager->applyPromotionsAfterAdd();
			$this->model_extension_opencart_module_promotion_manager->removeFreebiesWhenPrerequisitesNotMet();

			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
				 
			$json['success'] = $this->language->get('text_edit_qty');


		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Decrese Product Quantity
	 *
	 * @return void
	 */
	public function decrement_quantity(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->post['key'])) {
			$key = (int)$this->request->post['key'];
		} else {
			$key = 0;
		}

		if (!$this->cart->has($key)) {
			$json['error'] = $this->language->get('error_product');
		}

		if (!$json) {

			$quantity = 1;
				
			$result = $this->cart->decrement_quantity($key, $quantity);
			$this->load->model('extension/opencart/module/promotion_manager');
			$this->model_extension_opencart_module_promotion_manager->applyPromotionsAfterAdd();
			$this->model_extension_opencart_module_promotion_manager->removeFreebiesWhenPrerequisitesNotMet();

			// Invalidate cached shipping so cart dropdown totals (and shipping_cost) refresh on next load
			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);

			$json['success'] = $this->language->get('text_edit_qty');

		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	/**
	 * Cart Coupon Save
	 *
	 * @return void
	 */
	public function couponsave(): void {
		$this->load->language('extension/opencart/checkout/coupon');

		$json = [];

		if (isset($this->request->post['coupon'])) {
			$coupon = $this->request->post['coupon'];
		} else {
			$coupon = '';
		}

		if (!$this->config->get('total_coupon_status')) {
			$json['error'] = $this->language->get('error_status');
		}

		$this->load->model('marketing/coupon');

		$coupon_info = $this->model_marketing_coupon->getCoupon($coupon);
    
		if (!$coupon_info) {
			$json['error'] = $this->language->get('error_coupon');
			
		}
 
		if (!$json) {
			$json['success'] = $this->language->get('text_success');

			$this->session->data['coupon'] = $coupon;

			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function couponremove(): void {
		$this->load->language('extension/opencart/checkout/coupon');

		$json = [];

		if (!isset($this->session->data['coupon'])) {
			$json['error'] = 'Warning: There is no coupon to remove!';
		}

		if (!$json) {
			$json['success'] = 'Success: Your coupon discount has been removed!';

			unset($this->session->data['coupon']);
			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
}
