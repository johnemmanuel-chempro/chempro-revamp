<?php
namespace Opencart\Catalog\Model\Extension\Opencart\Shipping;

class Shippit extends \Opencart\System\Engine\Model {

	public function convertToKilograms(float $weight, int $unit): float {
		switch ($unit) {
			case 5: return $weight * 0.453592;   // Pound
			case 6: return $weight * 0.0283495;  // Ounce
			case 2: return $weight * 0.001;      // Gram
			case 1: return $weight;              // Kilogram
			default: return $weight;
		}
	}

	public function convertToMeters(float $length, int $unit): float {
		switch ($unit) {
			case 1: return $length * 0.01;   // cm
			case 3: return $length * 0.0254; // inch
			case 2: return $length * 0.001;  // mm
			default: return $length;
		}
	}

	public function isMedcan(int $product_id): int {
		$query = $this->db->query("
			SELECT COUNT(*) AS total 
			FROM " . DB_PREFIX . "product 
			WHERE prescription = 1 
			AND medcan = 1 
			AND product_id = '" . (int)$product_id . "'
		");

		return (int)$query->row['total'];
	}

	public function isDangerous(int $product_id): int {
		$query = $this->db->query("
			SELECT COUNT(*) AS total 
			FROM " . DB_PREFIX . "product 
			WHERE dangerous_good = 1 
			AND product_id = '" . (int)$product_id . "'
		");

		return (int)$query->row['total'];
	}

	public function isPrescription(int $product_id): int {
		$query = $this->db->query("
			SELECT COUNT(*) AS total 
			FROM " . DB_PREFIX . "product 
			WHERE prescription = 1 
			AND prescription_type_id IN ('4','8') 
			AND product_id = '" . (int)$product_id . "'
		");

		return (int)$query->row['total'];
	}

	public function getQuote(array $address): array {

		$this->load->language('extension/opencart/shipping/shippit');
		$this->load->model('extension/opencart/shipping/custom');
		$standard_cost = null;
		$standard_quote = $this->model_extension_opencart_shipping_custom->getStandardCost($address);

		if (
			isset($standard_quote['quote']['cflat']['cost']) &&
			is_numeric($standard_quote['quote']['cflat']['cost'])
		) {
			$standard_cost = (float)$standard_quote['quote']['cflat']['cost'];
		}
		
		if (
			(!$address['postcode'] || !$address['city']) &&
			$address['iso_code_2'] != 'SG'
		) {
			return [];
		}

		$api_key     = $this->config->get('shipping_shippit_api');
		$environment = $this->config->get('shipping_shippit_environment');

		$url = $environment
			? 'https://app.shippit.com/api/3/quotes'
			: 'https://app.staging.shippit.com/api/3/quotes';

		if ($address['iso_code_2'] == 'SG') {
			$address['zone_code'] = $address['iso_code_2'];
		}

		$order_total = $this->cart->getTotal();
		$products    = $this->cart->getProducts();

		$parcel_attributes = [];

		foreach ($products as $product) {

			$parcel_attributes[] = [
				'qty'    => $product['quantity'],
				'weight' => $this->convertToKilograms(
					$product['weight'] / $product['quantity'],
					$product['weight_class_id']
				),
				'depth'  => $this->convertToMeters($product['height'], $product['length_class_id']),
				'length' => $this->convertToMeters($product['length'], $product['length_class_id']),
				'width'  => $this->convertToMeters($product['width'], $product['length_class_id'])
			];
		}

		$post_data = [
			'quote' => [
				'dropoff_postcode'      => $address['postcode'],
				'dropoff_state'         => $address['zone_code'],
				'dropoff_suburb'        => $address['city'],
				'dropoff_country_code'  => $address['iso_code_2'],
				'return_all_quotes'     => true,
				'dutiable_amount'       => $order_total,
				'parcel_attributes'     => $parcel_attributes
			]
		];

		$curl = curl_init($url);

		curl_setopt_array($curl, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => json_encode($post_data),
			CURLOPT_HTTPHEADER     => [
				'Content-Type: application/json',
				'Authorization: Bearer ' . $api_key
			]
		]);

		$response = curl_exec($curl);
		curl_close($curl);

		if (!$response) {
			return [];
		}

		$response_parts = json_decode($response, true);
		$quote_data = [];
		
		if ($response) {

			$cart_has_medcan = false;
			$cart_has_dangerous = false;
			$cart_has_prescription = false;
		
			// Check cart product restrictions
			foreach ($products as $product) {
		
				if ($this->isMedcan($product['product_id']) > 0) {
					$cart_has_medcan = true;
				}
		
				if ($this->isDangerous($product['product_id']) > 0) {
					$cart_has_dangerous = true;
				}
		
				if ($this->isPrescription($product['product_id']) > 0) {
					$cart_has_prescription = true;
				}
			}
		
			$response_parts = json_decode($response, true);
		
			if (isset($response_parts['error'])) {
		
				$error = $response_parts['error']['errorMessage'] ?? '';
		
			} elseif (!empty($response_parts['response'])) {
		
				foreach ($response_parts['response'] as $response_service) {
		
					if (empty($response_service['quotes'])) {
						continue;
					}
		
					foreach ($response_service['quotes'] as $key => $item) {
		
						$title = preg_replace('/(?<=\\w)(?=[A-Z])/', ' ', $response_service['courier_type']);
						$name  = $response_service['courier_type'] . $key;
						$price = $item['price'] * 1.5;
		
						// ===== AU SHIPPING =====
						if ($address['iso_code_2'] == 'AU') {
		
							if (!$cart_has_medcan && !$cart_has_dangerous && $response_service['courier_type'] == 'EparcelExpress') {

								if ($standard_cost !== null && $price <= $standard_cost) {
									$price = $standard_cost * 1.5; // 50% more than standard if the price is less than the standard cost
								}
		
								$quote_data[$name] = array(
									'code'         => 'shippit.' .  $response_service['courier_type'].$key,
									'name'         => mb_convert_case($title, MB_CASE_TITLE, 'UTF-8'),
									'cost'         => $price,
									'tax_class_id' => 0,
									'text'         => $this->currency->format($price, $this->session->data['currency'])
								);
							}
		
						// ===== INTERNATIONAL SHIPPING =====
						} else {
		
							if (
								!$cart_has_medcan &&
								!$cart_has_dangerous &&
								!$cart_has_prescription &&
								in_array($response_service['courier_type'], [
									'EparcelInternationalExpress',
									'EparcelInternational'
								])
							) {
		
								$quote_data[$name] = array(
									'code'         => 'shippit.' .  $response_service['courier_type'].$key,
									'name'         => mb_convert_case($title, MB_CASE_TITLE, 'UTF-8'),
									'cost'         => $price,
									'tax_class_id' => 0,
									'text'         => $this->currency->format($price, $this->session->data['currency'])
								);
							}
						}
					}
				}
			}
		}

		if (!$quote_data) {
			return [];
		}

		return [
			'code'       => 'shippit',
			'title'      => $this->language->get('heading_title'),
			'quote'      => $quote_data,
			'sort_order' => $this->config->get('shipping_shippit_sort_order'),
			'error'      => ''
		];
	}
}
