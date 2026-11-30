<?php
namespace Opencart\Catalog\Model\Extension\Mequickordereditor;
class Mequickorder extends \Opencart\System\Engine\Model {

	public function deleteoldcarts() {

		if (VERSION > '4.0.2.3') {
			$sql = "`store_id` = '" . (int)$this->config->get('config_store_id') . "'";
		} else {
			$sql = "api_id = '" . (isset($this->session->data['api_id']) ? (int)$this->session->data['api_id'] : 0) . "'";
		}

		$query = $this->db->query("SELECT cart_id FROM " . DB_PREFIX . "cart WHERE ".$sql." AND customer_id = '" . (int)$this->customer->getId() . "' AND session_id = '" . $this->db->escape($this->session->getId()) . "'");
		
		
		foreach ($query->rows as $row) {
			$this->db->query("DELETE FROM " . DB_PREFIX . "me_cart WHERE cart_id = '" . (int)$row['cart_id'] . "'");
		}
	}
	
	public function addproduct($product_id, $quantity = 1, $option = array(), $recurring_id = 0,$price = 0) {
		if (VERSION > '4.0.2.3') {
			$sql = "`store_id` = '" . (int)$this->config->get('config_store_id') . "'";
		} else {
			$sql = "api_id = '" . (isset($this->session->data['api_id']) ? (int)$this->session->data['api_id'] : 0) . "'";
		}
		$query = $this->db->query("SELECT cart_id FROM " . DB_PREFIX . "cart WHERE ".$sql." AND customer_id = '" . (int)$this->customer->getId() . "' AND session_id = '" . $this->db->escape($this->session->getId()) . "' AND product_id = '" . (int)$product_id . "' AND `option` = '" . $this->db->escape(json_encode($option)) . "'");

		if ($query->num_rows) {
			$cart_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "me_cart WHERE cart_id = '" . (int)$query->row['cart_id'] . "'");
			
			if ($cart_query->num_rows) {
				$this->db->query("UPDATE " . DB_PREFIX . "me_cart SET price = '" . (float)$price . "' WHERE cart_id = '" . (int)$cart_query->row['cart_id'] . "'");
			}else{
				$this->db->query("INSERT " . DB_PREFIX . "me_cart SET cart_id = '" . (int)$query->row['cart_id'] . "', price = '" . (float)$price . "'");
			}
		}
	}
	
	public function add($product_id, $quantity = 1, $option = array(), $recurring_id = 0) {
		if (VERSION > '4.0.2.3') {
			$sql = "`store_id` = '" . (int)$this->config->get('config_store_id') . "'";
		} else {
			$sql = "api_id = '" . (isset($this->session->data['api_id']) ? (int)$this->session->data['api_id'] : 0) . "'";
		}	

			echo "INSERT INTO `" . DB_PREFIX . "cart` SET ".$sql.", `customer_id` = '" . (int)$this->customer->getId() . "', `session_id` = '" . $this->db->escape($this->session->getId()) . "', `product_id` = '" . (int)$product_id . "', `option` = '" . $this->db->escape(json_encode($option)) . "', `quantity` = '" . (int)$quantity . "', `date_added` = NOW()"; die();
		$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "cart` WHERE ".$sql." AND `customer_id` = '" . (int)$this->customer->getId() . "' AND `session_id` = '" . $this->db->escape($this->session->getId()) . "' AND `product_id` = '" . (int)$product_id . "' AND `option` = '" . $this->db->escape(json_encode($option)) . "'");

		if (!$query->row['total']) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "cart` SET ".$sql.", `customer_id` = '" . (int)$this->customer->getId() . "', `session_id` = '" . $this->db->escape($this->session->getId()) . "', `product_id` = '" . (int)$product_id . "', `option` = '" . $this->db->escape(json_encode($option)) . "', `quantity` = '" . (int)$quantity . "', `date_added` = NOW()");
		} else {
			$this->db->query("UPDATE `" . DB_PREFIX . "cart` SET `quantity` = (quantity + " . (int)$quantity . ") WHERE ".$sql." AND `customer_id` = '" . (int)$this->customer->getId() . "' AND `session_id` = '" . $this->db->escape($this->session->getId()) . "' AND `product_id` = '" . (int)$product_id . "' AND `option` = '" . $this->db->escape(json_encode($option)) . "'");
		}
	}
	
	
	public function getproductprice($product_id,$quantity,$option) {
		$product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_to_store p2s LEFT JOIN " . DB_PREFIX . "product p ON (p2s.product_id = p.product_id) LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id) WHERE p2s.store_id = '" . (int)$this->config->get('config_store_id') . "' AND p2s.product_id = '" . (int)$product_id . "' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "' AND p.date_available <= NOW() AND p.status = '1'");
		
		$totalprice = 0;
		if ($product_query->num_rows && ($quantity > 0)) {
			$option_price = 0;
			$option_points = 0;
			$option_weight = 0;

			$option_data = array();

			foreach ($option as $product_option_id => $value) {
				$option_query = $this->db->query("SELECT po.product_option_id, po.option_id, od.name, o.type FROM " . DB_PREFIX . "product_option po LEFT JOIN `" . DB_PREFIX . "option` o ON (po.option_id = o.option_id) LEFT JOIN " . DB_PREFIX . "option_description od ON (o.option_id = od.option_id) WHERE po.product_option_id = '" . (int)$product_option_id . "' AND po.product_id = '" . (int)$product_id . "' AND od.language_id = '" . (int)$this->config->get('config_language_id') . "'");

				if ($option_query->num_rows) {
					if ($option_query->row['type'] == 'select' || $option_query->row['type'] == 'radio') {
						$option_value_query = $this->db->query("SELECT pov.option_value_id, ovd.name, pov.quantity, pov.subtract, pov.price, pov.price_prefix, pov.points, pov.points_prefix, pov.weight, pov.weight_prefix FROM " . DB_PREFIX . "product_option_value pov LEFT JOIN " . DB_PREFIX . "option_value ov ON (pov.option_value_id = ov.option_value_id) LEFT JOIN " . DB_PREFIX . "option_value_description ovd ON (ov.option_value_id = ovd.option_value_id) WHERE pov.product_option_value_id = '" . (int)$value . "' AND pov.product_option_id = '" . (int)$product_option_id . "' AND ovd.language_id = '" . (int)$this->config->get('config_language_id') . "'");

						if ($option_value_query->num_rows) {
							if ($option_value_query->row['price_prefix'] == '+') {
								$option_price += $option_value_query->row['price'];
							} elseif ($option_value_query->row['price_prefix'] == '-') {
								$option_price -= $option_value_query->row['price'];
							}
						}
					} elseif ($option_query->row['type'] == 'checkbox' && is_array($value)) {
						foreach ($value as $product_option_value_id) {
							$option_value_query = $this->db->query("SELECT pov.option_value_id, pov.quantity, pov.subtract, pov.price, pov.price_prefix, pov.points, pov.points_prefix, pov.weight, pov.weight_prefix, ovd.name FROM " . DB_PREFIX . "product_option_value pov LEFT JOIN " . DB_PREFIX . "option_value_description ovd ON (pov.option_value_id = ovd.option_value_id) WHERE pov.product_option_value_id = '" . (int)$product_option_value_id . "' AND pov.product_option_id = '" . (int)$product_option_id . "' AND ovd.language_id = '" . (int)$this->config->get('config_language_id') . "'");

							if ($option_value_query->num_rows) {
								if ($option_value_query->row['price_prefix'] == '+') {
									$option_price += $option_value_query->row['price'];
								} elseif ($option_value_query->row['price_prefix'] == '-') {
									$option_price -= $option_value_query->row['price'];
								}
							}
						}
					} elseif ($option_query->row['type'] == 'text' || $option_query->row['type'] == 'textarea' || $option_query->row['type'] == 'file' || $option_query->row['type'] == 'date' || $option_query->row['type'] == 'datetime' || $option_query->row['type'] == 'time') {
						
					}
				}
			}

			$price = $product_query->row['price'];

			if (VERSION > '4.0.2.3') {
				$sql = "`store_id` = '" . (int)$this->config->get('config_store_id') . "'";
			} else {
				$sql = "api_id = '" . (isset($this->session->data['api_id']) ? (int)$this->session->data['api_id'] : 0) . "'";
			}	
			
			$cart_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "cart` WHERE ".$sql." AND `customer_id` = '" . (int)$this->customer->getId() . "' AND `session_id` = '" . $this->db->escape($this->session->getId()) . "'");

			// Product Discounts
			$discount_quantity = 0;

			foreach ($cart_query->rows as $cart_2) {
				if ($cart_2['product_id'] == $product_id) {
					$discount_quantity += $cart_2['quantity'];
				}
			}

			$product_discount_query = $this->db->query("SELECT price FROM " . DB_PREFIX . "product_discount WHERE product_id = '" . (int)$product_id . "' AND customer_group_id = '" . (int)$this->config->get('config_customer_group_id') . "' AND quantity <= '" . (int)$discount_quantity . "' AND ((date_start = '0000-00-00' OR date_start < NOW()) AND (date_end = '0000-00-00' OR date_end > NOW())) ORDER BY quantity DESC, priority ASC, price ASC LIMIT 1");

			if ($product_discount_query->num_rows) {
				$price = $product_discount_query->row['price'];
			}

			// Product Specials
			$product_special_query = $this->db->query("SELECT price FROM " . DB_PREFIX . "product_discount WHERE product_id = '" . (int)$product_id . "' AND customer_group_id = '" . (int)$this->config->get('config_customer_group_id') . "' AND ((date_start = '0000-00-00' OR date_start < NOW()) AND (date_end = '0000-00-00' OR date_end > NOW())) AND `special` = '1' ORDER BY priority ASC, price ASC LIMIT 1");

			if ($product_special_query->num_rows) {
				$price = $product_special_query->row['price'];
			}
			
			$totalprice = ($price + $option_price);
		}
		
		return $totalprice;
	}
	
	public function getPaymentMethods($address){
		$methods = array();
		$payment_methods = $this->config->get('module_me_quick_order_setting_payment_method');
		if($payment_methods){
			foreach($payment_methods as $payment_method){
				$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone_to_geo_zone WHERE geo_zone_id = '" . (int)$payment_method['geo_zone_id'] . "' AND country_id = '" . (int)$address['country_id'] . "' AND (zone_id = '" . (int)$address['zone_id'] . "' OR zone_id = '0')");

				if (!$payment_method['geo_zone_id']) {
					$status = true;
				} elseif ($query->num_rows) {
					$status = true;
				} else {
					$status = false;
				}

				$method_data = array();

				if ($status) {
					$method_data = array(
						'code'       => 'custom_me_payment'.$payment_method['payment_method_id'],
						'name'      => $payment_method['name'],
						'terms'      => '',
						'sort_order' => $payment_method['sort_order']
					);
					$methods['custom_me_payment'.$payment_method['payment_method_id']] = $method_data;
				}
			}
		}
		
		return $methods;
	}
	
	public function getShippingMethods($address){
		$methods = array();
		$shipping_methods = $this->config->get('module_me_quick_order_setting_shipping_method');
		if($shipping_methods){
			foreach($shipping_methods as $shipping_method){
				$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone_to_geo_zone WHERE geo_zone_id = '" . (int)$shipping_method['geo_zone_id'] . "' AND country_id = '" . (int)$address['country_id'] . "' AND (zone_id = '" . (int)$address['zone_id'] . "' OR zone_id = '0')");

				if (!$shipping_method['geo_zone_id']) {
					$status = true;
				} elseif ($query->num_rows) {
					$status = true;
				} else {
					$status = false;
				}

				$method_data = array();

				if ($status) {
					$quote_data = array();

					$quote_data['custom_me_shipping'.$shipping_method['shipping_method_id']] = array(
						'code'         => 'custom_me_shipping'.$shipping_method['shipping_method_id'].'.'.'custom_me_shipping'.$shipping_method['shipping_method_id'],
						'name'        => $shipping_method['name'],
						'cost'         => $shipping_method['price'] ? $shipping_method['price'] : 0,
						'tax_class_id' => $shipping_method['tax_class_id'],
						'text'         => $this->currency->format($this->tax->calculate($shipping_method['price'] ? $shipping_method['price'] : 0, $shipping_method['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency'])
					);

					$method_data = array(
						'code'       => 'custom_me_shipping'.$shipping_method['shipping_method_id'],
						'name'      => $shipping_method['name'],
						'quote'      => $quote_data,
						'sort_order' => $shipping_method['sort_order'],
						'error'      => false
					);
					
					$methods['custom_me_shipping'.$shipping_method['shipping_method_id']] = $method_data;
				}
			}
		}
		return $methods;
	}

	public function getCoupon(string $code): array {
		$this->load->model('marketing/coupon');
		$status = true;

		$coupon_info = $this->model_marketing_coupon->getCouponByCode($code);

		if ($coupon_info && ($coupon_info['date_start'] == '0000-00-00' || strtotime($coupon_info['date_start']) < strtotime(date('Y-m-d H:i:s'))) && ($coupon_info['date_end'] == '0000-00-00' || strtotime($coupon_info['date_end']) > strtotime(date('Y-m-d H:i:s')))) {
			if ($coupon_info['total'] > $this->cart->getSubTotal()) {
				$status = false;
			}

			$coupon_total = $this->model_marketing_coupon->getTotalHistories($coupon_info['coupon_id']);

			if ($coupon_info['uses_total'] > 0 && ($coupon_total >= $coupon_info['uses_total'])) {
				$status = false;
			}

			if ($coupon_info['logged'] && !$this->customer->getId()) {
				$status = false;
			}

			if ($this->customer->getId()) {
				$customer_total = $this->model_marketing_coupon->getTotalHistoriesByCustomerId($coupon_info['coupon_id'], $this->customer->getId());

				if ($coupon_info['uses_customer'] > 0 && ($customer_total >= $coupon_info['uses_customer'])) {
					$status = false;
				}
			}

			$coupon_total = $this->model_marketing_coupon->getTotalHistories($coupon_info['coupon_id']);
		    if ($coupon_info['uses_total'] > 0 && ($coupon_total == $coupon_info['uses_total'])) {
				$status = true;
			}
			if ($this->customer->getId()) {
    			$customer_total = $this->model_marketing_coupon->getTotalHistoriesByCustomerId($coupon_info['coupon_id'], $this->customer->getId());
    			if ($coupon_info['uses_customer'] > 0 && ($customer_total == $coupon_info['uses_customer'])) {
    				$status = true;
    			}
			}

			// Products
			$coupon_product_data = $this->model_marketing_coupon->getProducts($coupon_info['coupon_id']);

			// Categories
			$coupon_category_data = $this->model_marketing_coupon->getCategories($coupon_info['coupon_id']);

			$product_data = [];

			if ($coupon_product_data || $coupon_category_data) {
				$this->load->model('catalog/product');

				foreach ($this->cart->getProducts() as $product) {
					$matched = false;

					if (in_array($product['product_id'], $coupon_product_data)) {
						$matched = true;
					} else {
						foreach ($coupon_category_data as $category_id) {
							$product_total = $this->model_catalog_product->getTotalCategoriesByCategoryId($product['product_id'], $category_id);

							if ($product_total) {
								$matched = true;
								break;
							}
						}
					}

					if ($matched && $this->model_marketing_coupon->isProductPrescriptionCouponEligible($product)) {
						$product_data[] = $product['product_id'];
					}
				}

				if (!$product_data) {
					$status = false;
				}
			} else {
				foreach ($this->cart->getProducts() as $product) {
					if ($this->model_marketing_coupon->isProductPrescriptionCouponEligible($product)) {
						$product_data[] = $product['product_id'];
					}
				}

				if (!$product_data) {
					$status = false;
				}
			}
		} else {
			$status = false;
		}

		if ($status) {
			return ['product' => $product_data] + $coupon_info;
		} else {
			return [];
		}
	}

	/* Code changed on 25-03-2023 start */
	public function getPaymentLink($code){
		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "me_payorder WHERE code = '" . $this->db->escape($code) . "' AND (code_expire = '0000-00-00' OR code_expire > NOW())");

		return $query->row;
	}

	public function getPaymentLinkbyid($order_id){
		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "me_payorder WHERE order_id = '" . (int)$order_id . "' AND (code_expire = '0000-00-00' OR code_expire > NOW())");

		return $query->row;
	}

	public function deletepayorder($order_id) {
		$this->db->query("DELETE FROM " . DB_PREFIX . "me_payorder WHERE order_id = '" . (int)$order_id . "'");
	}
	/* Code changed on 25-03-2023 end */
}