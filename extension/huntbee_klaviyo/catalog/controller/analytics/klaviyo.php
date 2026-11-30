<?php  
namespace Opencart\Catalog\Controller\Extension\HuntbeeKlaviyo\Analytics;

class Klaviyo extends \Opencart\System\Engine\Controller {
	private $error = [];
		
	public function __construct($registry) {
		parent::__construct($registry);

		$this->load->model('extension/huntbee_klaviyo/analytics/klaviyo');
	}

	public function index(): string {
		return '';
	}

	private function getPopupImageDimensions(): array {
		$theme = $this->config->get('config_theme');

		$width = (int)$this->config->get('theme_' . $theme . '_image_popup_width');
		$height = (int)$this->config->get('theme_' . $theme . '_image_popup_height');

		if ($width < 1 || $height < 1) {
			$width = (int)$this->config->get('config_image_popup_width');
			$height = (int)$this->config->get('config_image_popup_height');
		}

		if ($width < 1 || $height < 1) {
			$width = 500;
			$height = 500;
		}

		return [$width, $height];
	}

	private function buildVariantOptions(array $options): array {
		$variant = [];

		foreach ($options as $option) {
			if (!is_array($option)) {
				continue;
			}

			$variant[$option['name'] ?? ''] = $option['value'] ?? '';
		}

		return $variant;
	}

	private function buildEmptyProductInfo(int $product_id, int $quantity = 1, array $options = []): array {
		return [
			'ProductID'         => $product_id,
			'SKU'               => $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProductSku($product_id),
			'ProductName'       => '',
			'Quantity'          => $quantity,
			'ItemPrice'         => '0.00',
			'RowTotal'          => '0.00',
			'ProductURL'        => $this->url->link('product/product', 'product_id=' . $product_id),
			'ImageURL'          => '',
			'ProductCategories' => [],
			'variant_options'   => $this->buildVariantOptions($options)
		];
	}

	// Function to send JSON response with headers
	private function sendJsonResponse(array $json) {
		if (isset($this->request->server['HTTP_ORIGIN'])) {
			$this->response->addHeader('Access-Control-Allow-Origin: ' . $this->request->server['HTTP_ORIGIN']);
			$this->response->addHeader('Access-Control-Allow-Methods: GET, PUT, POST, DELETE, OPTIONS');
			$this->response->addHeader('Access-Control-Max-Age: 1000');
			$this->response->addHeader('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json, JSON_UNESCAPED_UNICODE));
	}

	public function added_to_cart() {
		$json = [];
		$items = [];
		$product_names = [];
		$added_to_cart = [];
	
		// Check if product_id is set
		if (!isset($this->request->get['product_id'])) {
			$json['error'] = 'Product ID is required.';
			return $this->sendJsonResponse($json);
		}
	
		$added_product_id = (int)$this->request->get['product_id'];
		$quantity = isset($this->request->get['quantity']) ? (int)$this->request->get['quantity'] : 1;
		$options = $this->request->get['options'] ?? [];
	
		if ($this->cart->hasProducts()) {
			$products = $this->cart->getProducts();
	
			foreach ($products as $product) {
				$items[] = $this->get_product_info($product['product_id'], $product['quantity'], $product['option']);
				$product_names[] = $product['name'];
			}
	
			$product_data = $this->get_product_info($added_product_id, $quantity, $options);
	
			$added_to_cart = [
				'$value' => number_format($this->cart->getTotal(), 2, '.', ''),
				'AddedItemProductName' => $product_data['ProductName'],
				'AddedItemProductID' => $product_data['ProductID'],
				'AddedItemSKU' => $product_data['SKU'],
				'AddedItemCategories' => $product_data['ProductCategories'],
				'AddedItemImageURL' => $product_data['ImageURL'],
				'AddedItemURL' => $product_data['ProductURL'],
				'AddedItemPrice' => number_format($product_data['ItemPrice'], 2, '.', ''),
				'AddedItemQuantity' => $quantity,
				'ItemNames' => $product_names,
				'CheckoutURL' => $this->url->link('checkout/checkout', ''),
				'Items' => $items,
			];
		}
	
		$json['klaviyo_addtocart_items'] = $added_to_cart;
	
		return $this->sendJsonResponse($json);
	}

	public function started_checkout() {
		$json = [];
		$items = [];
		$product_names = [];
		$started_checkout = [];
	
		$timestamp = time();  // Using `time()` instead of `strtotime("now")` for better clarity
	
		if ($this->cart->hasProducts()) {
			$products = $this->cart->getProducts();
	
			foreach ($products as $product) {
				$items[] = $this->get_product_info($product['product_id'], $product['quantity'], $product['option']);
				$product_names[] = $product['name'];
			}
	
			$started_checkout = [
				'$event_id' => $this->session->getId() . '_' . $timestamp,
				'$value' => number_format($this->cart->getTotal(), 2, '.', ''),
				'ItemNames' => $product_names,
				'CheckoutURL' => html_entity_decode($this->url->link('checkout/checkout', 'cart_session_id=' . $this->session->getId()), ENT_QUOTES, 'UTF-8'),
				'Items' => $items,
				'LanguageId' => (int)$this->config->get('config_language_id')
			];
		}
	
		$json['started_checkout'] = $started_checkout;
	
		return $this->sendJsonResponse($json);
	}

	public function added_to_wishlist() {
		$json = [];
	
		
		$this->load->model('catalog/product');
		$this->load->model('tool/image');
	
		$product_id = $this->request->get['product_id'] ?? null;
	
		if ($product_id) {
			$product_info = $this->model_catalog_product->getProduct((int)$product_id);

			if (!$product_info) {
				return $this->sendJsonResponse($json);
			}

			if ((float)$product_info['special']) {
				$price = $this->tax->calculate($product_info['special'], $product_info['tax_class_id'], $this->config->get('config_tax'));
			} else {
				$price = $this->tax->calculate($product_info['price'], $product_info['tax_class_id'], $this->config->get('config_tax'));
			}

			[$popup_width, $popup_height] = $this->getPopupImageDimensions();
			$image_url = $this->model_tool_image->resize($product_info['image'] ?? '', $popup_width, $popup_height);

			$item = [
				'ProductID'    => (int)$product_id,
				'SKU'          => $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProductSku($product_id),
				'ProductName'  => $product_info['name'],
				'Price'        => number_format($price, 2, '.', ''),
				'ImageURL'     => $image_url,
				'Categories'   => $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProductCategoryNames($product_id),
				'URL'          => $this->url->link('product/product', 'product_id=' . $product_id),
				'Brand'        => $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProductBrand($product_id),
			];
	
			$json['klaviyo_wishlisted_items'] = $item;
		}
	
		return $this->sendJsonResponse($json);
	}

	public function get_product_info($product_id, $quantity = 1, $options = []) {
		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$product_id = (int)$product_id;
		$product_info = $this->model_catalog_product->getProduct($product_id);

		if (!$product_info) {
			return $this->buildEmptyProductInfo($product_id, $quantity, $options);
		}

		if ((float)$product_info['special']) {
			$price = $this->tax->calculate($product_info['special'], $product_info['tax_class_id'], $this->config->get('config_tax'));
		} else {
			$price = $this->tax->calculate($product_info['price'], $product_info['tax_class_id'], $this->config->get('config_tax'));
		}

		[$popup_width, $popup_height] = $this->getPopupImageDimensions();
		$image_url = $this->model_tool_image->resize($product_info['image'] ?? '', $popup_width, $popup_height);

		return [
			'ProductID'         => $product_id,
			'SKU'               => $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProductSku($product_id),
			'ProductName'       => $product_info['name'],
			'Quantity'          => $quantity,
			'ItemPrice'         => number_format($price, 2, '.', ''),
			'RowTotal'          => number_format($price * $quantity, 2, '.', ''),
			'ProductURL'        => $this->url->link('product/product', 'product_id=' . $product_id),
			'ImageURL'          => $image_url,
			'ProductCategories' => $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProductCategoryNames($product_id),
			'variant_options'   => $this->buildVariantOptions($options)
		];
	}


	public function feed() {
		$json = [];
		$filter_data = [];
		$products = [];		
	
		// Fetch products based on category_id if present
		if (isset($this->request->get['category_id'])) {
			$results = $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProductsbyCategory($this->request->get['category_id']);
		} else {
			$results = $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProducts($filter_data);
		}
	
		// Process each product
		foreach ($results as $result) {
			if (!file_exists(DIR_IMAGE . $result['image']) || !is_file(DIR_IMAGE . $result['image'])) {
				$image = NULL;
			} else {
				$image = $this->config->get('config_url') . 'image/' . $result['image'];
			}

			$price = $this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax'));

			if ((float)$result['special']) {
				$special = $this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax'));
				$special = number_format($special, 2, '.', '');
			} else {
				$special = false;
			}
			
			if ($special) {
				$final_price = $special;
			}else{
				$final_price = $price;
			}
  
			$final_price = number_format($final_price, 2, '.', '');

			$rating = $this->config->get('config_review_status') ? (int)$result['rating'] : false;
	
			$products[] = [
				'$id'                => $result['product_id'],
				'$title'             => $result['name'],
				'$link'              => $this->url->link('product/product', 'product_id=' . $result['product_id']),
				'$image_link'        => $image,
				'$description'       => trim(strip_tags(html_entity_decode($result['description'] ?? '', ENT_QUOTES, 'UTF-8'))),
				'$price'             => (float)$final_price,
				'categories'         => $this->model_extension_huntbee_klaviyo_analytics_klaviyo->getProductCategoryNames($result['product_id']),
				'inventory_quantity' => (int)$result['quantity'],
				'actual_price'       => (float)$result['price'],
				'special_price'      => (float)($result['special'] ?: 0),
				'rating'             => $rating,
			];
		}
	
		$json = $products;
	
		return $this->sendJsonResponse($json);
	}

	//EVENTS
	public function event_order(&$route, &$args): void {
		return;
		$order_id = $args[0];
		$order_status_id = $args[1];
	
		$status_event_map = [
			$this->config->get('analytics_klaviyo_order_status_shipped') => 'Shipped Order',
			$this->config->get('analytics_klaviyo_order_status_fulfilled') => 'Fulfilled Order',
			$this->config->get('analytics_klaviyo_order_status_cancelled') => 'Cancelled Order',
			$this->config->get('analytics_klaviyo_order_status_refunded') => 'Refunded Order'
		];
	
		if (isset($status_event_map[$order_status_id])) {
			$this->model_extension_huntbee_klaviyo_analytics_klaviyo->order_event($status_event_map[$order_status_id], $order_id);
		}
	}

	public function event_subscribe(&$route, &$args): void {
		return;
		$newsletter = $args[0];

		$data['list_id']	= $this->config->get('analytics_klaviyo_newsletter_list_id');
		$data['email'] 		= $this->customer->getEmail();

		if ($newsletter == 1) {			
			$this->model_extension_huntbee_klaviyo_analytics_klaviyo->subscribe($data);
		}else{
			$this->model_extension_huntbee_klaviyo_analytics_klaviyo->unsubscribe($data);
		}
	}

	public function event_edit_profile(&$route, &$args): void {
		return;
		$data['previous_email'] = $this->customer->getEmail();
		$data['new_email'] 		= $args[1]['email'];
		$data['new_firstname'] 	= $args[1]['firstname'];
		$data['new_lastname'] 	= $args[1]['lastname'];
		$data['new_telephone'] 	= $args[1]['telephone'];

		$this->model_extension_huntbee_klaviyo_analytics_klaviyo->editprofile($data);
	}

	public function event_add_profile(&$route, &$args): void {
		return;
		$data['email'] 		= $args[0]['email'];
		$data['firstname'] 	= $args[0]['firstname'];
		$data['lastname'] 	= $args[0]['lastname'];
		$data['telephone'] 	= $args[0]['telephone'];
		$data['newsletter'] = $args[0]['newsletter'];

		$data['list_id']	= $this->config->get('analytics_klaviyo_newsletter_list_id');
		
		$this->model_extension_huntbee_klaviyo_analytics_klaviyo->addprofile($data);

		if ($data['newsletter'] == 1) {
			$this->model_extension_huntbee_klaviyo_analytics_klaviyo->subscribe($data);
		}
	}

}
?>