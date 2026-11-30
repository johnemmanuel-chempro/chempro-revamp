<?php
namespace Opencart\Catalog\Model\Checkout;
/**
 * Class Cart
 *
 * Can be called using $this->load->model('checkout/cart');
 *
 * @package Opencart\Catalog\Model\Checkout
 */
class Cart extends \Opencart\System\Engine\Model {
	/**
	 * Get Products
	 *
	 * @return array<int, array<string, mixed>> product records
	 *
	 * @example
	 *
	 * $this->load->model('checkout/cart');
	 *
	 * $cart = $this->model_checkout_cart->getProducts();
	 */
	public function getProducts(): array {
		$this->load->language('checkout/cart');

		// Upload
		$this->load->model('tool/upload');

		// Products
		$product_data = [];

		$products = $this->cart->getProducts();

		foreach ($products as $product) {
			if ($product['image'] && is_file(DIR_IMAGE . html_entity_decode($product['image'], ENT_QUOTES, 'UTF-8'))) {
				$image = $product['image'];
			} else {
				$image = 'placeholder.png';
			}

			$option_data = [];

			foreach ($product['option'] as $option) {
				$value = $option['value'];

				if ($option['type'] == 'date') {
					$value = date('Y-m-d', strtotime($option['value']));
				}

				if ($option['type'] == 'time') {
					$value = date('H:i:s', strtotime($option['value']));
				}

				if ($option['type'] == 'datetime') {
					$value = date('Y-m-d H:i:s', strtotime($option['value']));
				}

				if ($option['type'] == 'file') {
					$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

					if ($upload_info) {
						$value = $upload_info['code'];
					}
				}

				$option_data[] = ['value' => $value] + $option;
			}

			$subscription_data = [];

			if ($product['subscription']) {
				$subscription_data = [
					'trial_frequency_text' => $this->language->get('text_' . $product['subscription']['trial_frequency']),
					'trial_price_text'     => $this->currency->format($this->tax->calculate($product['subscription']['trial_price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']),
					'frequency_text'       => $this->language->get('text_' . $product['subscription']['frequency']),
					'price_text'           => $this->currency->format($this->tax->calculate($product['subscription']['price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency'])
				] + $product['subscription'];
			}

			$product_data[] = [
				'image'        => $image,
				'subscription' => $subscription_data,
				'option'       => $option_data,
				'price_text'   => $this->currency->format($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']),
				'total_text'   => $this->currency->format($this->tax->calculate($product['total'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency'])
			] + $product;
		}

		return $product_data;
	}

	/**
	 * Get Totals
	 *
	 * @param array<int, array<string, mixed>> $totals
	 * @param array<int, float>                $taxes
	 * @param int                              $total
	 *
	 * @return void
	 */
	public function getTotals(array &$totals, array &$taxes, int &$total): void {
		$sort_order = [];

		// Extension
		$this->load->model('setting/extension');

		$results = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($results as $key => $value) {
			$sort_order[$key] = $this->config->get('total_' . $value['code'] . '_sort_order');
		}

		array_multisort($sort_order, SORT_ASC, $results);

		foreach ($results as $result) {
			if ($this->config->get('total_' . $result['code'] . '_status')) {
				$this->load->model('extension/' . $result['extension'] . '/total/' . $result['code']);

				// __call magic method cannot pass-by-reference so PHP calls it as an anonymous function.
				($this->{'model_extension_' . $result['extension'] . '_total_' . $result['code']}->getTotal)($totals, $taxes, $total);
			}
		}

		$sort_order = [];

		foreach ($totals as $key => $value) {
			$sort_order[$key] = $value['sort_order'];
		}

		array_multisort($sort_order, SORT_ASC, $totals);
	}

	public function removeCustomerCart(int $customer_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "cart` WHERE `customer_id` = '" . (int)$customer_id . "'");
	}
	
	public function updateCartCustomer(string $session_id, int $customer_id): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "cart` SET `customer_id` = '" . (int)$customer_id . "' WHERE `session_id` = '" . $this->db->escape($session_id) . "'");
	}

	/**
	 * Merge guest session cart into the customer's saved cart on login (same rules as Cart::add for duplicates).
	 */
	public function mergeGuestAndSavedCartOnLogin(string $session_id, int $customer_id): void {
		$store_id = (int)$this->config->get('config_store_id');

		$this->db->query("UPDATE `" . DB_PREFIX . "cart` SET `session_id` = '" . $this->db->escape($session_id) . "', `date_added` = NOW() WHERE `store_id` = '" . $store_id . "' AND `customer_id` = '" . (int)$customer_id . "'");

		$this->db->query("UPDATE `" . DB_PREFIX . "cart` SET `customer_id` = '" . (int)$customer_id . "', `date_added` = NOW() WHERE `store_id` = '" . $store_id . "' AND `customer_id` = '0' AND `session_id` = '" . $this->db->escape($session_id) . "'");

		$this->mergeCartDuplicateLines($store_id, $customer_id, $session_id);
	}

	private function mergeCartDuplicateLines(int $store_id, int $customer_id, string $session_id): void {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "cart` WHERE `store_id` = '" . $store_id . "' AND `customer_id` = '" . (int)$customer_id . "' AND `session_id` = '" . $this->db->escape($session_id) . "' ORDER BY `cart_id` ASC");

		$groups = [];

		foreach ($query->rows as $row) {
			$key = (int)$row['product_id'] . ':' . (int)$row['subscription_plan_id'] . ':' . $row['option'];

			if (!isset($groups[$key])) {
				$groups[$key] = [];
			}

			$groups[$key][] = $row;
		}

		foreach ($groups as $rows) {
			if (count($rows) < 2) {
				continue;
			}

			$keep = array_shift($rows);
			$total_qty = (int)$keep['quantity'];

			foreach ($rows as $row) {
				$total_qty += (int)$row['quantity'];
			}

			$this->db->query("UPDATE `" . DB_PREFIX . "cart` SET `quantity` = '" . (int)$total_qty . "', `date_added` = NOW() WHERE `cart_id` = '" . (int)$keep['cart_id'] . "'");

			foreach ($rows as $row) {
				$this->db->query("DELETE FROM `" . DB_PREFIX . "cart` WHERE `cart_id` = '" . (int)$row['cart_id'] . "'");
			}
		}
	}
}
