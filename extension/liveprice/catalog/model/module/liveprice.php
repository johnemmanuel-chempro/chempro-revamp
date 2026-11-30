<?php
namespace Opencart\Catalog\Model\Extension\LivePrice\Module;
class LivePrice extends \Opencart\System\Engine\Model {
	public function calculate(array $product_info, array $data): array {
		if (isset($data['quantity'])) {
			$quantity = (int)$data['quantity'];
		}

		if (empty($quantity)) {
			$quantity = 1;
		}

		$option_price = 0;
		$option_points = 0;
		$option_prefix = '';

		if (!empty($data['option'])) {
			foreach ($data['option'] as $product_option_id => $value) {
				$option_query = $this->db->query("SELECT po.product_option_id, po.option_id, od.name, o.type FROM " . DB_PREFIX . "product_option po LEFT JOIN `" . DB_PREFIX . "option` o ON (po.option_id = o.option_id) LEFT JOIN " . DB_PREFIX . "option_description od ON (o.option_id = od.option_id) WHERE po.product_option_id = '" . (int)$product_option_id . "' AND po.product_id = '" . (int)$product_info['product_id'] . "' AND od.language_id = '" . (int)$this->config->get('config_language_id') . "'");

				if ($option_query->num_rows) {
					if ($option_query->row['type'] == 'select' || $option_query->row['type'] == 'radio') {
						$option_value_query = $this->db->query("SELECT pov.option_value_id, ovd.name, pov.quantity, pov.subtract, pov.price, pov.price_prefix, pov.points, pov.points_prefix, pov.weight, pov.weight_prefix FROM " . DB_PREFIX . "product_option_value pov LEFT JOIN " . DB_PREFIX . "option_value ov ON (pov.option_value_id = ov.option_value_id) LEFT JOIN " . DB_PREFIX . "option_value_description ovd ON (ov.option_value_id = ovd.option_value_id) WHERE pov.product_option_value_id = '" . (int)$value . "' AND pov.product_option_id = '" . (int)$product_option_id . "' AND ovd.language_id = '" . (int)$this->config->get('config_language_id') . "'");

						if ($option_value_query->num_rows) { 
							if ($option_value_query->row['price_prefix'] == '+') {
								$option_price += $option_value_query->row['price'];
								$option_prefix = '+';
							} elseif ($option_value_query->row['price_prefix'] == '-') {
								$option_price -= $option_value_query->row['price'];
								$option_prefix = '-';
							} elseif ($option_value_query->row['price_prefix'] == '=') {
								$option_price = $option_value_query->row['price'];
								$option_prefix = '=';
							}
                            
							if ($option_value_query->row['points_prefix'] == '+') {
								$option_points += $option_value_query->row['points'];
							} elseif ($option_value_query->row['points_prefix'] == '-') {
								$option_points -= $option_value_query->row['points'];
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

								if ($option_value_query->row['points_prefix'] == '+') {
									$option_points += $option_value_query->row['points'];
								} elseif ($option_value_query->row['points_prefix'] == '-') {
									$option_points -= $option_value_query->row['points'];
								}
							}
						}
					}
				}
			}
		}

		$price = $product_info['price'];
		$special = $product_info['special'];
		
		if (version_compare(VERSION, '4.0.2.3') > 0) {
			$product_discount_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_discount` WHERE `product_id` = '" . (int)$product_info['product_id'] . "' AND `customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND (`quantity` > 1 AND `quantity` <= '" . (int)$quantity . "') AND ((`date_start` = '0000-00-00' OR `date_start` < NOW()) AND (`date_end` = '0000-00-00' OR `date_end` > NOW())) ORDER BY `quantity` DESC, `priority` ASC, `price` ASC LIMIT 1");

			if ($product_discount_query->num_rows) {
				if ($product_discount_query->row['type'] == 'F') {
					// Fixed Price
					if ($special) {
						$special = $product_discount_query->row['price'];
					} else {
						$price = $product_discount_query->row['price'];
					}
				} elseif ($product_discount_query->row['type'] == 'P') {
					// Percentage
					if ($special) {
						$special = $price - ($price * ($product_discount_query->row['price'] / 100));
					} else {
						$price = $price - ($price * ($product_discount_query->row['price'] / 100));
					}

					$option_price = $option_price - ($option_price * ($product_discount_query->row['price'] / 100));
				} elseif ($product_discount_query->row['type'] == 'S') {
					// Subtract
					if ($special) {
						$special = $price - $product_discount_query->row['price'];
					} else {
						$price = $price - $product_discount_query->row['price'];
					}
				}
			}
		} else {
			$product_discount_query = $this->db->query("SELECT price FROM " . DB_PREFIX . "product_discount WHERE product_id = '" . (int)$product_info['product_id'] . "' AND customer_group_id = '" . (int)$this->config->get('config_customer_group_id') . "' AND quantity <= '" . (int)$quantity . "' AND ((date_start = '0000-00-00' OR date_start < NOW()) AND (date_end = '0000-00-00' OR date_end > NOW())) ORDER BY quantity DESC, priority ASC, price ASC LIMIT 1");

			if ($product_discount_query->num_rows) {
				$price = $product_discount_query->row['price'];
			}
		}
        
		
        if ($option_prefix == '+') {
        	$price_with_options = $price + $option_price; 
        } elseif ($option_prefix == '-') {
        	$price_with_options = $price + $option_price; 
        } elseif ($option_prefix == '=') {
        	$price_with_options = $option_price; 
        }else{
           $price_with_options = $price + $option_price;  
        }

		if ($price_with_options < 0) {
			$price_with_options = 0;
		}

		$special_with_options = $special + $option_price;

		if ($special_with_options < 0) {
			$special_with_options = 0;
		}

		$total_points = $product_info['points'] ? ($product_info['points'] + $option_points) : 0;

		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			$new_price = $this->currency->format((($this->tax->calculate($price_with_options, $product_info['tax_class_id'], $this->config->get('config_tax'))) * $quantity), $this->session->data['currency']);
			$new_special = $this->currency->format((($this->tax->calculate($special_with_options, $product_info['tax_class_id'], $this->config->get('config_tax'))) * $quantity), $this->session->data['currency']);

			if ($special) {
				$new_tax = $this->currency->format(($special_with_options * $quantity), $this->session->data['currency']);
			} else {
				$new_tax = $this->currency->format(($price_with_options * $quantity), $this->session->data['currency']);
			}
		} else {
			$new_price		= false;
			$new_special	= false;
			$new_tax		= false;
		}

		return [
			'price'		=> $new_price,
			'special'	=> $new_special,
			'tax'		=> $new_tax,
			'points'	=> $total_points * $quantity,
			'discount'	=> $product_discount_query->num_rows
		];
	}
}