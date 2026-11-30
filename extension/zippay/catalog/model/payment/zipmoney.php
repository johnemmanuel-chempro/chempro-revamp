<?php
namespace Opencart\Catalog\Model\Extension\Zippay\Payment;

use zipMoney\Model\CurrencyUtil;

/**
 * Zipmoney Payment Catalog Model
 * OpenCart 4.1.0.3 Compatible
 */
class Zipmoney extends \Opencart\System\Engine\Model {

	public function __construct($registry) {
		parent::__construct($registry);

		if (!class_exists('ZipmoneyUtil')) {
			require_once(DIR_EXTENSION . 'zippay/system/library/zipmoney_util.php');
		}

		\ZipmoneyUtil::initialMerchantApi($this->config);
	}

	/**
	 * Get all payment methods
	 */
	public function getMethods(array $address = []): array {
		$this->load->language('extension/zippay/payment/zipmoney');
		
		$method_data = [];

		if ($this->config->get('payment_zipmoney_status')) {
			$allowed_values = CurrencyUtil::isValidCurrency(strtoupper($this->session->data['currency']));
			if (!$allowed_values['valid']) {
				return $method_data;
			}

			$total = $this->cart->getTotal();

			if ($total < $this->config->get('payment_zipmoney_minimum_order_total')) {
				return $method_data;
			}

			
			
			
			$option_data['zipmoney'] = [
				'code' => 'zipmoney.zipmoney',
				'name' => 'Zip - Own it now pay later',
				'terms' => '',
				'sort_order' => $this->config->get('payment_zipmoney_sort_order') ?? 0
			];

			$method_data = [
				'code' => 'zipmoney',
				'name' => $this->language->get('payment_zipmoney_title'),
				'option' => $option_data,
				'sort_order' => $this->config->get('payment_zipmoney_sort_order') ?? 0
			];
			
			
		}

		return $method_data;
	}

	public function getWidgetJs(): string {
		return 'https://static.zipmoney.com.au/checkout/checkout-v1.js';
	}

	/**
	 * The method will be called on the checkout page
	 */
	public function getMethod(array $address, float $total): array {
		$allowed_values = CurrencyUtil::isValidCurrency(strtoupper($this->session->data['currency']));
		if (!$allowed_values['valid']) {
			return [];
		}

		if ($total < $this->config->get('payment_zipmoney_minimum_order_total')) {
			return [];
		}

		$method_data = [
			'code'       => 'zipmoney',
			'terms'      => '',
			'title'      => html_entity_decode($this->config->get('payment_zipmoney_title')),
			'sort_order' => $this->config->get('payment_zipmoney_sort_order')
		];

		return $method_data;
	}

	public function initChargeApi(): \zipMoney\Api\ChargesApi {
		return new \zipMoney\Api\ChargesApi();
	}

	public function createCharge(string $checkoutId, \zipMoney\Api\ChargesApi $chargesApi): array {
		$response = [
			'success' => false,
			'message' => ''
		];

		$this->load->model('checkout/order');

		$zipmoneyOrder = \ZipmoneyUtil::getZipMoneyObjectById($this->db, $checkoutId);
		if (!$zipmoneyOrder) {
			$zipmoneyOrder = \ZipmoneyUtil::getZipMoneyObjectById($this->db, 'au-' .$checkoutId);
			if($zipmoneyOrder){
				$checkoutId = 'au-'.$checkoutId;
			}
		}
		$checkoutObject = json_decode($zipmoneyOrder['checkout_object'], true);
		$reference_orderId = $zipmoneyOrder['order_id'];

		if (empty($zipmoneyOrder) || empty($checkoutObject)) {
			return [];
		}

		\ZipmoneyUtil::log('Creating charge ...');

		try {
			$body = $this->prepareRequestForCharge($checkoutObject, $reference_orderId);

			\ZipmoneyUtil::log('Request creating charge: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($body)));

			$charge = $chargesApi->chargesCreate($body, \ZipmoneyUtil::get_uuid());

			\ZipmoneyUtil::log('Received charge response: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($charge)));

			//update the charge_id
			\ZipmoneyUtil::setChargeIdToCheckout($this->db, $checkoutId, $charge->getId());
			$shouldCapture = ($this->config->get('payment_zipmoney_charge_capture_option') == \ZipmoneyUtil::CHARGE_OPTION_CAPTURE_IMMEDIATELY) ? true : false;
			if ($charge->getState() == 'captured' || ($charge->getState() == 'approved' && $shouldCapture == true)) {
				$this->model_checkout_order->addHistory(
					$zipmoneyOrder['order_id'],
					$this->config->get('payment_zipmoney_order_status_option'),
					sprintf("Checkout id: %s, Charge id: %s", $checkoutId, $charge->getId())
				);

				//Create a transaction
				\ZipmoneyUtil::createTransaction(
					$this->db,
					$zipmoneyOrder['order_id'],
					\ZipmoneyUtil::TRANSACTION_TYPE_CHARGE,
					$charge->getId(),
					$charge->getAmount()
				);

				$response['success'] = true;
			} elseif ($charge->getState() == 'authorised' || ($charge->getState() == 'approved' && $shouldCapture == false)) {
				$this->model_checkout_order->addHistory(
					$zipmoneyOrder['order_id'],
					\ZipmoneyUtil::getOrderStatusId($this->db, \ZipmoneyUtil::ORDER_STATUS_AUTHORIZED),
					sprintf("Checkout id: %s, Charge id: %s", $checkoutId, $charge->getId())
				);

				$response['success'] = true;
			} else {
				$response['message'] = 'Unable to create charge. The charge state is: ' . $charge->getState();
			}
		} catch (\zipMoney\ApiException $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());
			\ZipmoneyUtil::log($exception->getResponseBody());
			$response['message'] = \ZipmoneyUtil::handleCreateChargeApiException($exception);
		} catch (\Exception $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());
			$response['message'] = $exception->getMessage();
		}

		return $response;
	}

	private function prepareRequestForCharge(array $checkout, int $reference_orderId): \zipMoney\Model\CreateChargeRequest {
		//get the charge order
		$chargeOrder = $this->createChargeOrder($checkout);

		//get authority
		$authority = new \zipMoney\Model\Authority([
			'type' => 'checkout_id',
			'value' => $checkout['id']
		]);

		$shouldCapture = ($this->config->get('payment_zipmoney_charge_capture_option') == \ZipmoneyUtil::CHARGE_OPTION_CAPTURE_IMMEDIATELY) ? true : false;

		return new \zipMoney\Model\CreateChargeRequest([
			'authority' => $authority,
			'amount' => \ZipmoneyUtil::roundNumber($checkout['order']['amount']),
			'currency' => strtoupper($checkout['order']['currency']),
			'reference' => $reference_orderId,
			'order' => $chargeOrder,
			'capture' => $shouldCapture
		]);
	}

	private function createChargeOrder(array $checkout): \zipMoney\Model\ChargeOrder {
		//shipping address
		$shipping_array = $checkout['order']['shipping']['address'];
		$shippingAddress = new \zipMoney\Model\Address([
			'line1' => isset($shipping_array['line1']) ? $shipping_array['line1'] : '',
			'line2' => isset($shipping_array['line2']) ? $shipping_array['line2'] : '',
			'city' => isset($shipping_array['city']) ? $shipping_array['city'] : '',
			'state' => isset($shipping_array['state']) ? $shipping_array['state'] : '',
			'postal_code' => isset($shipping_array['postal_code']) ? $shipping_array['postal_code'] : '',
			'country' => isset($shipping_array['country']) ? $shipping_array['country'] : '',
			'first_name' => isset($shipping_array['first_name']) ? $shipping_array['first_name'] : '',
			'last_name' => isset($shipping_array['last_name']) ? $shipping_array['last_name'] : ''
		]);
		$orderShipping = new \zipMoney\Model\OrderShipping([
			'address' => $shippingAddress
		]);

		//order item
		$items = [];
		foreach ($checkout['order']['items'] as $item) {
			$items[] = new \zipMoney\Model\OrderItem($item);
		}

		return new \zipMoney\Model\ChargeOrder([
			'shipping' => $orderShipping,
			'items' => $items
		]);
	}

	public function initCheckoutApi(): \zipMoney\Api\CheckoutsApi {
		return new \zipMoney\Api\CheckoutsApi();
	}

	/**
	 * Create the checkout for API request
	 */
	public function createCheckout(array $order, \Opencart\System\Library\Cart\Cart $cart, \zipMoney\Api\CheckoutsApi $checkoutsApi): ?array {
		\ZipmoneyUtil::log('Creating checkout...');

		$checkout = [];
		
		$body = $this->prepareRequestForCheckout($order, $cart);
		
		\ZipmoneyUtil::log('Request checkout: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($body)));

		try {
			$checkout['checkout'] = $checkoutsApi->checkoutsCreate($body);

			\ZipmoneyUtil::log('Receive checkout: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($checkout['checkout'])));

			//set checkout id to zipmoney table
			\ZipmoneyUtil::setCheckoutIdToOrder(
				$this->db,
				$order['order_id'],
				$checkout['checkout']->getId(),
				json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($checkout['checkout']))
			);

			return $checkout;
		} catch (\zipMoney\ApiException $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());
			\ZipmoneyUtil::log($exception->getResponseBody());

			$checkout['error'] = $exception->getMessage();
			$this->session->data['error'] = "Unable to process your payment by Zip";
			return $checkout;
		} catch (\Exception $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());
			$this->session->data['error'] = "Unable to process your payment by Zip";
		}

		return null;
	}

	private function prepareRequestForCheckout(array $order, \Opencart\System\Library\Cart\Cart $cart): \zipMoney\Model\CreateCheckoutRequest {
		//config object
		$isItIframe = $this->config->get('payment_zipmoney_iframe_checkout');
		$data['iframe_checkout'] = $isItIframe;
		$redirectUri = $this->url->link('extension/zippay/payment/zipmoney.complete', '', true);
		if ($isItIframe == 1){
			$redirectUri = $this->url->link('extension/zippay/payment/zipmoney.complete&iframe=1', '', true);
		}
		$checkoutConfiguration = new \zipMoney\Model\CheckoutConfiguration([
			'redirect_uri' => $redirectUri
		]);

		//Create checkout request
		return new \zipMoney\Model\CreateCheckoutRequest([
			'shopper' => $this->createShopper($order),
			'order' => $this->createCheckoutOrder($order, $cart),
			'config' => $checkoutConfiguration
		]);
	}

	private function createCheckoutOrder(array $order, \Opencart\System\Library\Cart\Cart $cart): \zipMoney\Model\CheckoutOrder {
		$orderShipping = new \zipMoney\Model\OrderShipping([
			'address' => $this->createAddress($order, "shipping"),
			'pickup' => false
		]);
		//create checkout order
		$order_items = $this->getOrderItems($order, $cart);
		$checkoutOrder = new \zipMoney\Model\CheckoutOrder([
			'reference' => $order['order_id'],
			'amount' => number_format($order['total']*$order['currency_value'], 2,'.',''),
			'currency' => strtoupper($order['currency_code']),
			'shipping' => $orderShipping,
			'items' => $order_items
		]);

		return $checkoutOrder;
	}

	private function getOrderItems(array $order, \Opencart\System\Library\Cart\Cart $cart): array {
		$orderItems = [];

		$this->load->model('catalog/product');
		$this->load->model('tool/image');
		$this->load->model('account/order');

		$itemTotal = 0.0;
		$grandTotal = 0.0;
		$shipping = 0.0;
		$discount = 0.0;
		$surcharge = 0.0;
		$products = $cart->getProducts();

		// Payment link / mepayorder: cart is empty, use order products
		if (empty($products)) {
			$products = $this->model_account_order->getProducts($order['order_id']);
			foreach ($products as $item) {
				$qty = (int)$item['quantity'];
				$item_price = $qty > 0 ? number_format(($item['total'] / $qty) * $order['currency_value'], 2, '.', '') : 0;
				$itemTotal += number_format($item_price * $qty, 2, '.', '');
				$orderItemData = [
					'name' => trim(strip_tags(htmlspecialchars_decode($item['name']))),
					'amount' => $item_price,
					'description' => trim(strip_tags(htmlspecialchars_decode($item['name']))),
					'quantity' => $qty,
					'type' => 'sku',
					'item_uri' => $this->url->link('product/product', ['product_id' => $item['product_id']], true),
					'product_code' => (string)$item['product_id']
				];
				$product_info = $this->model_catalog_product->getProduct($item['product_id']);
				if (!empty($product_info['image'])) {
					if (!empty($this->request->server['HTTPS'])) {
						$orderItemData['image_uri'] = $this->config->get('config_ssl') . 'image/' . $product_info['image'];
					} else {
						$orderItemData['image_uri'] = $this->config->get('config_url') . 'image/' . $product_info['image'];
					}
				}
				$orderItems[] = new \zipMoney\Model\OrderItem($orderItemData);
			}
		} else {
			// Standard checkout: get order item details from cart
			foreach ($products as $item) {
				$item_price = number_format(($item['total'] / $item['quantity'])*$order['currency_value'], 2, '.', '');
				$itemTotal += number_format($item_price * $item['quantity'], 2, '.', '');
				$orderItemData = [
					'name' => trim(strip_tags(htmlspecialchars_decode($item['name']))),
					'amount' => $item_price,
					'description' => trim(strip_tags(htmlspecialchars_decode($item['name']))),
					'quantity' => (int)$item['quantity'],
					'type' => 'sku',
					'item_uri' => $this->url->link('product/product', ['product_id' => $item['product_id']], true),
					'product_code' => (string)$item['product_id']
				];
				if (isset($item['image']) && !empty($item['image'])) {
					if ($this->request->server['HTTPS']) {
						$orderItemData['image_uri'] = $this->config->get('config_ssl') . 'image/' . $item['image'];
					} else {
						$orderItemData['image_uri'] = $this->config->get('config_url') . 'image/' . $item['image'];
					}
				}
				$orderItems[] = new \zipMoney\Model\OrderItem($orderItemData);
			}
		}
		//get all totals
		$orderId = $order['order_id'];
		$totals = $this->getOrderTotalsById($orderId);
		foreach ($totals as $total) {
			if (isset($total['code']) && isset($total['value'])) {
				switch ($total['code']) {
					case "total":
						$grandTotal = (float)$total['value']*$order['currency_value'];
						break;
					case "shipping":
						$shipping = (float)$total['value']*$order['currency_value'];
						break;
					case "sub_total":
					case "tax":
						//do nothing as Opencart GST is wrong
						break;
					default:
						$surcharge += ((float)$total['value'] > 0) ? (float)$total['value']*$order['currency_value'] : 0;
						$discount += ((float)$total['value'] < 0) ? (float)$total['value']*$order['currency_value'] : 0;
						break;
				}
			}
		}
		//check final balance
		if ($surcharge > 0) {
			$shipping += $surcharge;
		}
		$remaining = round($grandTotal - $discount - $shipping - $itemTotal, 2);
		if ($remaining >= 0.01) {
			//add to shipping
			$shipping += $remaining;
		} elseif ($remaining <= -0.01) {
			$discount += $remaining;
		}
		//add shipping
		if ($shipping > 0) {
			$orderItems[] = new \zipMoney\Model\OrderItem([
				'name' => "Shipping and Handling",
				'amount' => round($shipping, 2),
				'quantity' => 1,
				'type' => 'shipping'
			]);
		}
		//add discount
		if ($discount < 0) {
			$orderItems[] = new \zipMoney\Model\OrderItem([
				'name' => "discount",
				'amount' => $discount,
				'quantity' => 1,
				'type' => 'discount'
			]);
		}
		return $orderItems;
	}

	/**
	 * Create shopper object
	 */
	private function createShopper(array $order): \zipMoney\Model\Shopper {
		
	$data = [
			'first_name' => isset($order['payment_firstname']) ? $order['payment_firstname'] : '',
			'last_name' => isset($order['payment_lastname']) ? $order['payment_lastname'] : ''
		];

		if ($this->customer->isLogged()) {
			$data['first_name'] = $this->customer->getFirstname();
			$data['last_name'] = $this->customer->getLastname();
			$data['email'] = $this->customer->getEmail();
			$phone = $this->customer->getTelephone();
		} else {
			$data['email'] = $order['email'];
			$phone = $order['telephone'];
		}

		if (!empty($phone)) {
			$data['phone'] = $phone;
		}

		$data['billing_address'] = $this->createAddress($order, "payment");

		return new \zipMoney\Model\Shopper($data);
	}

	/**
	 * Create billing address object (Zip requires valid billing/shipping for checkout)
	 */
	private function createAddress(array $order, string $type = "payment"): \zipMoney\Model\Address {
		$this->load->model('localisation/country');
		$this->load->model('localisation/zone');

		// Resolve country ISO from country_id when iso_code_2 is missing (e.g. payment-link orders)
		foreach (['payment', 'shipping'] as $prefix) {
			$key_iso = $prefix . '_iso_code_2';
			$key_id = $prefix . '_country_id';
			if (empty($order[$key_iso]) && !empty($order[$key_id])) {
				$country_info = $this->model_localisation_country->getCountry((int)$order[$key_id]);
				if (!empty($country_info['iso_code_2'])) {
					$order[$key_iso] = $country_info['iso_code_2'];
				}
			}
			$zone_key = $prefix . '_zone_code';
			$zone_id_key = $prefix . '_zone_id';
			if (empty($order[$zone_key]) && !empty($order[$zone_id_key])) {
				$zone_info = $this->model_localisation_zone->getZone((int)$order[$zone_id_key]);
				if (!empty($zone_info['code'])) {
					$order[$zone_key] = $zone_info['code'];
				} elseif (!empty($zone_info['name'])) {
					$order[$zone_key] = $zone_info['name'];
				}
			}
		}

		$billingAddress = [
			'first_name' => trim((string)($order['payment_firstname'] ?? '')),
			'last_name' => trim((string)($order['payment_lastname'] ?? '')),
			'line1' => trim((string)($order['payment_address_1'] ?? '')),
			'line2' => trim((string)($order['payment_address_2'] ?? '')),
			'postal_code' => trim((string)($order['payment_postcode'] ?? '')),
			'city' => trim((string)($order['payment_city'] ?? '')),
			'state' => trim((string)($order['payment_zone_code'] ?? '')),
			'country' => strtoupper(trim((string)($order['payment_iso_code_2'] ?? '')))
		];
		$shippingAddress = [
			'first_name' => trim((string)($order['shipping_firstname'] ?? '')),
			'last_name' => trim((string)($order['shipping_lastname'] ?? '')),
			'line1' => trim((string)($order['shipping_address_1'] ?? '')),
			'line2' => trim((string)($order['shipping_address_2'] ?? '')),
			'postal_code' => trim((string)($order['shipping_postcode'] ?? '')),
			'city' => trim((string)($order['shipping_city'] ?? '')),
			'state' => trim((string)($order['shipping_zone_code'] ?? '')),
			'country' => strtoupper(trim((string)($order['shipping_iso_code_2'] ?? '')))
		];

		// Session fallback when order address is empty (e.g. standard checkout)
		if (empty($billingAddress['first_name']) && empty($billingAddress['last_name'])) {
			$billing = $this->session->data["payment_address"] ?? [];
			$shipping_sess = $this->session->data["shipping_address"] ?? [];
			$billingAddress = [
				'first_name' => trim((string)($billing['firstname'] ?? '')),
				'last_name' => trim((string)($billing['lastname'] ?? '')),
				'line1' => trim((string)($billing['address_1'] ?? '')),
				'line2' => trim((string)($billing['address_2'] ?? '')),
				'postal_code' => trim((string)($billing['postcode'] ?? '')),
				'city' => trim((string)($billing['city'] ?? '')),
				'state' => trim((string)($billing['zone_code'] ?? '')),
				'country' => strtoupper(trim((string)($billing['iso_code_2'] ?? '')))
			];
			$shippingAddress = [
				'first_name' => trim((string)($shipping_sess['firstname'] ?? '')),
				'last_name' => trim((string)($shipping_sess['lastname'] ?? '')),
				'line1' => trim((string)($shipping_sess['address_1'] ?? '')),
				'line2' => trim((string)($shipping_sess['address_2'] ?? '')),
				'postal_code' => trim((string)($shipping_sess['postcode'] ?? '')),
				'city' => trim((string)($shipping_sess['city'] ?? '')),
				'state' => trim((string)($shipping_sess['zone_code'] ?? '')),
				'country' => strtoupper(trim((string)($shipping_sess['iso_code_2'] ?? '')))
			];
		}

		// Fill missing required billing fields from shipping (payment-link / mepayorder often has same or only one address)
		if (empty($billingAddress['line1']) && !empty($shippingAddress['line1'])) {
			$billingAddress['line1'] = $shippingAddress['line1'];
			$billingAddress['line2'] = $billingAddress['line2'] ?: $shippingAddress['line2'];
			$billingAddress['city'] = $billingAddress['city'] ?: $shippingAddress['city'];
			$billingAddress['postal_code'] = $billingAddress['postal_code'] ?: $shippingAddress['postal_code'];
			$billingAddress['state'] = $billingAddress['state'] ?: $shippingAddress['state'];
			$billingAddress['country'] = $billingAddress['country'] ?: $shippingAddress['country'];
			$billingAddress['first_name'] = $billingAddress['first_name'] ?: $shippingAddress['first_name'];
			$billingAddress['last_name'] = $billingAddress['last_name'] ?: $shippingAddress['last_name'];
		}
		if (empty($billingAddress['country']) && !empty($shippingAddress['country'])) {
			$billingAddress['country'] = $shippingAddress['country'];
		}

		// Fill missing shipping from billing
		if (empty($shippingAddress['line1']) && !empty($billingAddress['line1'])) {
			$shippingAddress['line1'] = $billingAddress['line1'];
			$shippingAddress['line2'] = $shippingAddress['line2'] ?: $billingAddress['line2'];
			$shippingAddress['city'] = $shippingAddress['city'] ?: $billingAddress['city'];
			$shippingAddress['postal_code'] = $shippingAddress['postal_code'] ?: $billingAddress['postal_code'];
			$shippingAddress['state'] = $shippingAddress['state'] ?: $billingAddress['state'];
			$shippingAddress['country'] = $shippingAddress['country'] ?: $billingAddress['country'];
			$shippingAddress['first_name'] = $shippingAddress['first_name'] ?: $billingAddress['first_name'];
			$shippingAddress['last_name'] = $shippingAddress['last_name'] ?: $billingAddress['last_name'];
		}
		if (empty($shippingAddress['country']) && !empty($billingAddress['country'])) {
			$shippingAddress['country'] = $billingAddress['country'];
		}

		if (
			$type == 'shipping'
			&& !empty($shippingAddress['country'])
			&& !empty($shippingAddress['first_name'])
		) {
			return new \zipMoney\Model\Address($shippingAddress);
		}
		return new \zipMoney\Model\Address($billingAddress);
	}

	protected function getOrderTotalsById(int $orderId): array {
		return $this->db->query(
			sprintf(
				"SELECT * FROM `%sorder_total` WHERE `order_id` = %s",
				DB_PREFIX,
				$this->db->escape($orderId)
			)
		)->rows;
	}
}
