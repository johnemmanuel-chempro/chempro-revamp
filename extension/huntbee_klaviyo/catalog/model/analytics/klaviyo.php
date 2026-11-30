<?php  
namespace Opencart\Catalog\Model\Extension\HuntbeeKlaviyo\Analytics;
class Klaviyo extends \Opencart\System\Engine\Model {	

	public function addlog($text = ''){
		if (!file_exists(DIR_LOGS . 'huntbee_klaviyo_logs')) {
			mkdir(DIR_LOGS . 'huntbee_klaviyo_logs', 0777, true);
		}

		$file = DIR_LOGS . 'huntbee_klaviyo_logs/klaviyo_logs.txt';

		if (file_exists($file)) {
			$size = filesize($file);
			if ($size > 5242880) {
				$handle = fopen($file, 'w+');
				fclose($handle);
			}
		}

		$fp = fopen($file, 'a');
		fwrite($fp, "\r\n" . date('d-M-Y G:i:s A') . ' - ' . $text);
		fclose($fp);
	}

	public function getProductCategoryNames($product_id) {
		$query = $this->db->query("SELECT cd.category_id, cd.name FROM " . DB_PREFIX . "product_to_category ptc JOIN " . DB_PREFIX . "category_description cd on ptc.category_id = cd.category_id WHERE product_id = '" . (int)$product_id . "' AND cd.language_id = '" . (int)$this->config->get('config_language_id') . "'");
	
		$category_names = array();
	
		foreach ($query->rows as $record) {
			// Replace special characters.
			$category_names[] = str_replace('&amp;', '&', $record['name']);
		}
	
		return $category_names;
	}

	public function getProductSku($product_id) {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product` WHERE product_id = '" . (int)$product_id . "' LIMIT 1");
		if ($query->row) {
			if ($query->row['sku'] == '') {
				return 'Product ID: ' . $product_id . ' - Model: ' . $query->row['model'];
			} else {
				return $query->row['sku'];
			}
		} else {
		  return $product_id;
		}
	}

	public function getProductBrand($product_id) {
		$query = $this->db->query("SELECT b.name FROM `" . DB_PREFIX . "product` a, `" . DB_PREFIX . "manufacturer` b WHERE a.manufacturer_id = b.manufacturer_id AND a.product_id = '" . (int)$product_id . "' LIMIT 1");
		if ($query->row) {
			return $query->row['name'];
		} else {
		  	return '';
		}
	}
	
	public function totalProducts() {
		$query = $this->db->query("SELECT count(*) as count FROM " . DB_PREFIX . "product a, " . DB_PREFIX . "product_to_store b WHERE a.product_id = b.product_id AND b.store_id = '" . (int)$this->config->get('config_store_id') . "' AND a.status = '1'");
		return $query->row['count'];
	}

	public function getProducts($data = array()) {
		$this->load->model('catalog/product');
	
		$sql = "SELECT p.product_id FROM " . DB_PREFIX . "product p LEFT JOIN " . DB_PREFIX . "product_to_store p2s ON (p.product_id = p2s.product_id) WHERE p.status = '1' AND p.date_available <= NOW() AND p2s.store_id = '" . (int)$this->config->get('config_store_id') . "' ORDER BY p.date_added DESC";
	
		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}
		
			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}
		
			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}
	
		$product_data = array();
	
		$query = $this->db->query($sql);
	
		foreach ($query->rows as $result) {
		  	$product_data[$result['product_id']] = $this->model_catalog_product->getProduct($result['product_id']);
		}
	
		return $product_data;
	}

	public function getProductsbyCategory($category_id) {
		$this->load->model('catalog/product');

		$sql = "SELECT p.product_id FROM " . DB_PREFIX . "product p LEFT JOIN " . DB_PREFIX . "product_to_category p2c ON (p2c.product_id = p.product_id) LEFT JOIN " . DB_PREFIX . "product_to_store p2s ON (p.product_id = p2s.product_id) WHERE p2c.category_id = '" . (int)$category_id . "' AND p.status = '1' AND p.date_available <= NOW() AND p2s.store_id = '" . (int)$this->config->get('config_store_id') . "' ORDER BY p.date_added DESC";

		$product_data = array();

		$query = $this->db->query($sql);

		foreach ($query->rows as $result) {
			$product_data[$result['product_id']] = $this->model_catalog_product->getProduct($result['product_id']);
		}

		return $product_data;
	}

	public function build_order_properties($order_info) {
		$this->load->model('catalog/product');
	
		$property         =  array();
		$Items            = array();
		$BillingAddress   =  array();
		$ShippingAddress   =  array();
		$all_categories   = array();
		$all_product_names = array();
	
		$BillingAddress = array(
		  'FirstName'    => $order_info['payment_firstname'],
		  'LastName'    => $order_info['payment_lastname'],
		  'Address1'    => $order_info['payment_address_1'],
		  'Address2'    => $order_info['payment_address_2'],
		  'City'        => $order_info['payment_city'],
		  'Country'      => $order_info['payment_country'],
		  'CountryCode'  => $order_info['payment_iso_code_3'],
		  'Zip'          => $order_info['payment_postcode'],
		  'Phone'        => $order_info['telephone']
		);
	
		$ShippingAddress = array(
		  'FirstName'    => $order_info['shipping_firstname'],
		  'LastName'    => $order_info['shipping_lastname'],
		  'Address1'    => $order_info['shipping_address_1'],
		  'Address2'    => $order_info['shipping_address_2'],
		  'City'        => $order_info['shipping_city'],
		  'Country'      => $order_info['shipping_country'],
		  'CountryCode'  => $order_info['shipping_iso_code_3'],
		  'Zip'          => $order_info['shipping_postcode'],
		  'Phone'        => $order_info['telephone']
		);
	
		$order_product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_id = '" . (int)$order_info['order_id'] . "'");
	
		$this->load->model('tool/upload');
	
		$products = array();
	
		foreach ($order_product_query->rows as $product) {
			$product_id = $product['product_id'];
			$product_info = $this->model_catalog_product->getProduct($product_id);
			$product_image = null;
			if (is_array($product_info)) {
				$rel_image = $product_info['image'] ?? '';
				if ($rel_image !== '' && is_file(DIR_IMAGE . $rel_image)) {
					$product_image = $this->config->get('config_url') . 'image/' . $rel_image;
				}
			}
		
			$itemprice  = $product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0);
			$itemprice = number_format($itemprice, 2, '.', '');
		
			$rowtotal   = $product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0);
			$rowtotal = number_format($rowtotal, 2, '.', '');
		
			$categories = $this->getProductCategoryNames($product_id);
		
			foreach ($categories as $category) {
				if (!in_array($category, $all_categories)) {
					$all_categories[] = $category;
				}
			}
		
			$product_name = $product['name'];
			if (!in_array($product_name, $all_product_names)) {
				$all_product_names[] = $product_name;  // Add unique product name to list
			}
		
			$products[] = array(
				'ProductID'     => $product_id,
				'SKU'           => $this->getProductSku($product_id),
				'ProductName'   => $product_name,
				'Quantity'      => (int)$product['quantity'],
				'ItemPrice'     => (float)$itemprice,
				'RowTotal'      => (float)$rowtotal,
				'ProductURL'    => $this->url->link('product/product', 'product_id=' . $product_id),
				'ImageURL'      => $product_image,
				'Categories'    => $categories,
				'Brand'         => $this->getProductBrand($product_id)
			);
		}
	
		$this->load->model('localisation/language');
		$language_data = $this->model_localisation_language->getLanguage($order_info['language_id']);
	
		$property = array(
		  'OrderId'			=> $order_info['order_id'],
		  'Categories'      => $all_categories,
		  'ItemNames'		=> $all_product_names,
		  'shipping_method' => $order_info['shipping_method'],
		  'payment_method' 	=> $order_info['payment_method'],
		  'Items'			=> $products,
		  'BillingAddress'  => $BillingAddress,
		  'ShippingAddress'	=> $ShippingAddress,
		  'language_code'   => $language_data['code'],
		);
	
		return $property;
	}
	
	public function build_order_profile($order_info) {
		$data = array(
		  'type'          => 'profile',
		  'attributes'    =>  array('email' => $order_info['email'], 'first_name' => $order_info['firstname'], 'last_name' => $order_info['lastname'], /*'phone_number' => $order_info['telephone']*/)
		);
	
		return $data;
	}

	public function klaviyoTimeFormat($datetime) {
		if (empty($datetime)) {
			return 'Invalid date';
		}
	
		try {
			$date = new \DateTime($datetime, new \DateTimeZone('UTC'));
			return $date->format('Y-m-d\TH:i:s\Z');
		} catch (\Exception $e) {
			$timestamp = strtotime($datetime);
			if ($timestamp === false) {
				return 'Invalid date';
			}
			return gmdate('Y-m-d\TH:i:s\Z', $timestamp);
		}
	}

	public function placed_order($order_id) {
		$url = 'https://a.klaviyo.com/api/events/';
	
		$this->load->model('checkout/order');
		$order_info = $this->model_checkout_order->getOrder($order_id);
	
		$order_total = number_format($order_info['total'], 2, '.', '');
	
		$data = array(
		  	'type'        	=>  'event',
		  	'attributes'  	=>  array(
			'properties'  	=> $this->build_order_properties($order_info),
			'time'        	=> $this->klaviyoTimeFormat($order_info['date_added']),
			'value'			=> (float)$order_total,
			'value_currency'=> $order_info['currency_code'],
			'unique_id'		=> $order_info['order_id'],
			'metric'		=> array('data' => array('type' => 'metric', 'attributes' => array('name' => 'Placed Order'))),
			'profile'		=> array('data' => $this->build_order_profile($order_info))
		  )
		);
	
		$payload = json_encode(["data" => $data]);
	
		$response = $this->sendApiRequest($url, $payload, $this->config->get('analytics_klaviyo_private_api'));
	
		$this->addlog($payload);
		$this->addlog($response);
	
		return $response;
	}

	public function order_event($event, $order_id) {
		$url = 'https://a.klaviyo.com/api/events/';
	
		$this->load->model('checkout/order');
		$order_info = $this->model_checkout_order->getOrder($order_id);
	
		$order_total = number_format($order_info['total'], 2, '.', '');
	
		$data = array(
		  	'type'				=>  'event',
		  	'attributes'		=>  array(
			'properties'		=> $this->build_order_properties($order_info),
			'time'				=> $this->klaviyoTimeFormat($order_info['date_modified']),
			'value'				=> (float)$order_total,
			'value_currency'	=> $order_info['currency_code'],
			'unique_id'			=> $order_info['order_id'],
			'metric'			=> array('data' => array('type' => 'metric', 'attributes' => array('name' => $event))),
			'profile'			=> array('data' => $this->build_order_profile($order_info))
			)
		);
	
		$payload = json_encode(["data" => $data]);
	
		$response = $this->sendApiRequest($url, $payload, $this->config->get('analytics_klaviyo_private_api'));
	
		$this->addlog($response);
	
		return $response;
	}

	public function sendApiRequest($url, $payload, $apiKey) {
		$curl = curl_init();
	
		// Encode payload to JSON if it is an array or object
		if (is_array($payload) || is_object($payload)) {
			$payload = json_encode($payload);
		}
	
		curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => "POST",
			CURLOPT_POSTFIELDS => $payload,
			CURLOPT_HTTPHEADER => [
				"Authorization: Klaviyo-API-Key " . $apiKey,
				"Accept: application/json",
				"Content-Type: application/json",
				"Revision: 2024-02-15"
			],
		]);
	
		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		$err = curl_error($curl);
	
		curl_close($curl);
	
		if ($err) {
			return "Klaviyo cURL Error #:" . $err;
		} elseif ($httpCode >= 200 && $httpCode < 300) {
			return $response;
		} else {
			return "API Request failed with HTTP code " . $httpCode . ". Response: " . $response;
		}
	}
	
	public function subscribe($data) {
		$url = 'https://a.klaviyo.com/api/profile-subscription-bulk-create-jobs/';
		$this->addlog('Subscribing Profile');
	
		$body_data = [
			'data' => [
				'type' => 'profile-subscription-bulk-create-job',
				'attributes' => [
					//'custom_source' => 'Marketing Event',
					'profiles' => [
						'data' => [
							[
								'type' => 'profile',
								//'id' => '01GDDKASAP8TKDDA2GRZDSVP4H',
								'attributes' => [
									'email' =>  $data['email'],
									//'phone_number' => '+15005550006',
									'subscriptions' => ['email' => ['marketing' => ['consent' => 'SUBSCRIBED']]],
									/*'sms' => ['marketing' => ['consent' => 'SUBSCRIBED']]*/
								]
							]
						]
					]
				],
				'relationships' => [
					'list' => [
						'data' => [
							'type' => 'list',
							'id' => $data['list_id']
						]
					]
				]
			]
		];
	
		$payload = json_encode($body_data, JSON_UNESCAPED_UNICODE);
	
		$this->addlog($payload);
	
		$response = $this->sendApiRequest($url, $payload, $this->config->get('analytics_klaviyo_private_api'));
		$this->addlog($response);
	}

	public function unsubscribe($data) {
		$url = 'https://a.klaviyo.com/api/profile-subscription-bulk-delete-jobs/';
		$this->addlog('Unsubscribing Profile');
	
		$body_data = [
			'data' => [
				'type' => 'profile-subscription-bulk-delete-job',
				'attributes' => [
					'profiles' => [
							'data' => [
								[
									'type' => 'profile',
									'attributes' => [
									'email' => $data['email'],
									//'phone_number' => '+15005550006'
								]
							]
						]
					]
				],
				'relationships' => [
					'list' => [
						'data' => [
							'type' => 'list',
							'id' => $data['list_id']
						]
					]
				]
		  	]
		];
	
		$payload = json_encode($body_data, JSON_UNESCAPED_UNICODE);
	
		$this->addlog($payload);
	
		$response = $this->sendApiRequest($url, $payload, $this->config->get('analytics_klaviyo_private_api'));
	
		$this->addlog($response);
	}

	public function addprofile($data) {
		$url = 'https://a.klaviyo.com/api/profiles/';
		$this->addlog('Creating Profile');
	
		$body_data = [
		  	'data' => [
				'type' => 'profile',
				'attributes' => [
			  		'email' => $data['email'],
			  		//'phone_number' => $data['telephone'],
			  		//'external_id' => '63f64a2b-c6bf-40c7-b81f-bed08162edbe',
			  		'first_name' => $data['firstname'],
			  		'last_name' => $data['lastname'],
			  		/*'properties' => [
							'newKey' => 'New Value' //can use this for customer group
						]*/
				]
		  	]
		];
	
		$payload = json_encode($body_data, JSON_UNESCAPED_UNICODE);
		$this->addlog($payload);

		$response = $this->sendApiRequest($url, $payload, $this->config->get('analytics_klaviyo_private_api'));
		$this->addlog($response);
	}
	
	public function editprofile($data) {
		$this->addlog('Retrieving Profile Data');
		$profileId = false;
	
		$curl = curl_init();
	
		curl_setopt_array($curl, [
			CURLOPT_URL => 'https://a.klaviyo.com/api/profiles/?filter=equals(email,"' . $data['previous_email'] . '")',
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => "GET",
			CURLOPT_HTTPHEADER => [
				"Authorization: Klaviyo-API-Key " . $this->config->get('analytics_klaviyo_private_api'),
				"accept: application/json",
				"revision: 2024-02-15"
			],
		]);
	
		$response = curl_exec($curl);
		$err = curl_error($curl);
	
		$this->addlog($response);
		curl_close($curl);
	
		if ($err) {
		  	$this->addlog("cURL Error #:" . $err);
		} else {
			$response_data = json_decode($response, true);
		
			// Extract the ID of the profile
			$profileId = $response_data['data'][0]['id'];
			$this->addlog($profileId);
		}
	
		if ($profileId) {
		  	$this->addlog('Updating Profile Data');
	
		  	$curl = curl_init();
	
		  	curl_setopt_array($curl, [
				CURLOPT_URL => "https://a.klaviyo.com/api/profiles/" . $profileId . "/",
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => "PATCH",
				CURLOPT_POSTFIELDS => json_encode([
				'data' => [
					'type' => 'profile',
					'id' => $profileId,
					'attributes' => [
					'email' => $data['new_email'],
					//'phone_number' => $data['new_telephone'],
					'first_name' => $data['new_firstname'],
					'last_name' => $data['new_lastname'],
					],
				]
				]),
				CURLOPT_HTTPHEADER => [
				"Authorization: Klaviyo-API-Key " . $this->config->get('analytics_klaviyo_private_api'),
				"accept: application/json",
				"content-type: application/json",
				"revision: 2024-02-15"
				],
		  	]);
	
		  	$response = curl_exec($curl);
		  	$err = curl_error($curl);
	
		  	curl_close($curl);
	
		  	if ($err) {
				$this->addlog("cURL Error #:" . $err);
		  	} else {
				$this->addlog($response);
		  	}
		}
	}  
	
}
?>