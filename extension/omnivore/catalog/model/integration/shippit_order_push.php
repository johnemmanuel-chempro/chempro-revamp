<?php
namespace Opencart\Catalog\Model\Extension\Omnivore\Integration;

/**
 * Shippit POST /api/3/orders — from OpenCart order (catalog/controller/api/order.php)
 * or from Omnivore cached JSON when no OpenCart order is linked.
 */
class ShippitOrderPush extends \Opencart\System\Engine\Model {
	/**
	 * @param array<string, mixed> $order_info From admin Model\Sale\Order::getOrder() or checkout equivalent
	 *
	 * @return array{ok: bool, message: string, tracking_number: string, tracking_url: string}
	 */
	public function pushOrder(array $order_info): array {
		$gate = $this->gateShippitConfigured();
		if ($gate !== null) {
			return $gate;
		}

		$shipping = $order_info['shipping_method'] ?? [];
		if (!is_array($shipping)) {
			return ['ok' => false, 'message' => 'Order has no usable shipping method.', 'tracking_number' => '', 'tracking_url' => ''];
		}

		$shippingcode = trim((string)($shipping['code'] ?? ''));
		if (!in_array($shippingcode, $this->validShippitShippingCodes(), true)) {
			return [
				'ok'              => false,
				'message'         => 'This order shipping method is not eligible for Shippit push (code: ' . ($shippingcode !== '' ? $shippingcode : 'empty') . ').',
				'tracking_number' => '',
				'tracking_url'    => '',
			];
		}

		[$courier_type, $courier_allocation] = $this->mapOpenCartShippingCodeToShippitCouriers($shippingcode);

		$this->load->model('catalog/product');

		$ordered_products = [];
		$weight = 0;
		$dangerous_goods_code = null;
		$dangerous_goods_text = null;
		$dangerous_goods_class = null;

		foreach ($order_info['products'] ?? [] as $product) {
			$product_id = (int)($product['product_id'] ?? 0);
			if ($product_id < 1) {
				continue;
			}

			$product_details = $this->model_catalog_product->getspecialProduct($product_id);
			$weight_class_id = (int)($product_details['weight_class_id'] ?? 1);
			$weight_converted = $this->convertToKilograms((float)($product_details['weight'] ?? 0), $weight_class_id);
			$qty = (int)($product['quantity'] ?? 0);
			$weight += $qty * $weight_converted;
			$ean = $this->model_catalog_product->getProductEan($product_id);
			$dangerous_goods = $this->model_catalog_product->dangerousGoodsExists($product_id);

			if (!empty($dangerous_goods['dangerous_good'])) {
				$dg_description = $this->getDangerousGoodsClassDescription((int)($dangerous_goods['dangerous_good_id'] ?? 0));
				$dg_values = explode(':', $dg_description);
				$dgcode = '';
				$dg_code_desc = '';
				if (isset($dg_values[0])) {
					$dgcode = trim(str_replace(['Class '], '', $dg_values[0]));
				}
				if (isset($dg_values[1])) {
					$dg_code_desc = $dg_values[1];
				}

				$ordered_products[] = [
					'price'                 => $product['price'] ?? 0,
					'quantity'              => $qty,
					'packed'                => $qty,
					'title'                 => (string)($product['name'] ?? ''),
					'sku'                   => $ean,
					'product_line_id'       => $product_id,
					'dangerous_goods_code'  => $dgcode,
					'dangerous_goods_text'  => $dg_code_desc,
					'dangerous_goods_class' => $dgcode,
				];

				$dangerous_goods_code = $dgcode;
				$dangerous_goods_text = $dg_code_desc;
				$dangerous_goods_class = $dgcode;
			} else {
				$ordered_products[] = [
					'price'             => $product['price'] ?? 0,
					'quantity'          => $qty,
					'packed'            => $qty,
					'title'             => (string)($product['name'] ?? ''),
					'sku'               => $ean,
					'product_line_id'   => $product_id,
				];
			}
		}

		$courier_delivery_instructions = $this->sanitizeShippitDeliveryInstructions((string)($order_info['comment'] ?? ''));

		if (isset($dangerous_goods_code)) {
			$ordered_product_attributes = [[
				'qty'                   => 1,
				'weight'                => $weight,
				'dangerous_goods_code'  => $dangerous_goods_code,
				'dangerous_goods_text'  => $dangerous_goods_text,
				'dangerous_goods_class' => $dangerous_goods_class,
			]];
		} else {
			$ordered_product_attributes = [[
				'qty'    => 1,
				'weight' => $weight,
			]];
		}

		$leave = $order_info['leave_at_door'] ?? '0';
		$auth_to_leave = ($leave === '1' || $leave === 1 || $leave === 'Y') ? 'Yes' : 'No';

		$post_payload = [
			'order' => [
				'courier_type'                  => $courier_type,
				'courier_allocation'            => $courier_allocation,
				'delivery_address'              => trim((string)($order_info['shipping_address_1'] ?? '') . ' ' . (string)($order_info['shipping_address_2'] ?? '')),
				'delivery_company'              => (string)($order_info['shipping_company'] ?? ''),
				'delivery_postcode'             => (string)($order_info['shipping_postcode'] ?? ''),
				'delivery_state'                => (string)($order_info['shipping_zone_code'] ?? ''),
				'delivery_country_code'         => (string)($order_info['shipping_iso_code_2'] ?? ''),
				'delivery_suburb'               => (string)($order_info['shipping_city'] ?? ''),
				'authority_to_leave'            => $auth_to_leave,
				'retailer_invoice'              => (string)(int)($order_info['order_id'] ?? 0),
				'receiver_name'                 => trim((string)($order_info['shipping_firstname'] ?? '') . ' ' . (string)($order_info['shipping_lastname'] ?? '')),
				'receiver_contact_number'       => (string)($order_info['telephone'] ?? ''),
				'description'                   => in_array($courier_allocation, ['EparcelInternational', 'EparcelInternationalExpress'], true)
					|| in_array($shippingcode, ['shippit.EparcelInternational0', 'shippit.EparcelInternationalExpress0'], true)
						? 'General Goods' : '',
				'delivery_instructions' => $courier_delivery_instructions,
				'parcel_attributes'             => $ordered_product_attributes,
				'product_attributes'            => $ordered_products,
				'user_attributes'               => [
					'email'      => (string)($order_info['email'] ?? ''),
					'first_name' => (string)($order_info['firstname'] ?? ''),
					'last_name'  => (string)($order_info['lastname'] ?? ''),
				],
			],
		];

		return $this->postShippitOrder($post_payload);
	}

	/**
	 * Shippit order from Omnivore order JSON (no OpenCart order). Courier service is inferred from
	 * shipping labels on the payload, defaulting to Standard / Eparcel.
	 *
	 * @param array<string, mixed> $payload Decoded Omnivore order object
	 *
	 * @return array{ok: bool, message: string, tracking_number: string, tracking_url: string}
	 */
	public function pushFromOmnivorePayload(
		array $payload,
		string $history_comment,
		int $omnivore_order_id,
		string $marketplace_order_number
	): array {
		$gate = $this->gateShippitConfigured();
		if ($gate !== null) {
			return $gate;
		}

		$addr = $this->pickOmnivoreShippingAddress($payload);
		if ($addr === null) {
			return [
				'ok'              => false,
				'message'         => 'No shipping or delivery address on the Omnivore order payload.',
				'tracking_number' => '',
				'tracking_url'    => '',
			];
		}

		$line1 = $this->firstNonEmptyString($addr, ['line1', 'address_1', 'address_line1', 'street', 'street_1']);
		$line2 = $this->firstNonEmptyString($addr, ['line2', 'address_2', 'address_line2', 'street_2']);
		$city = $this->firstNonEmptyString($addr, ['city', 'suburb', 'town']);
		$postcode = $this->firstNonEmptyString($addr, ['postcode', 'postal_code', 'zip', 'zip_code']);
		$cc = $this->normalizeCountryCode(
			$this->firstNonEmptyString($addr, ['country_code', 'country_iso', 'iso_code_2'])
			?: $this->firstNonEmptyString($addr, ['country_name', 'country'])
		);
		if (strlen($cc) !== 2 && isset($addr['country']) && is_array($addr['country'])) {
			$cc = $this->normalizeCountryCode(
				$this->firstNonEmptyString($addr['country'], ['code', 'iso_code_2', 'iso', 'country_code'])
				?: $this->firstNonEmptyString($addr['country'], ['name'])
			);
		}
		$state = $this->firstNonEmptyString($addr, ['state', 'region', 'state_or_region', 'province', 'state_code']);
		if ($state === '' && isset($addr['state']) && is_array($addr['state'])) {
			$state = $this->firstNonEmptyString($addr['state'], ['code', 'iso', 'name']);
		}

		[$city, $state, $postcode] = $this->splitAustralianLocality($city, $state, $postcode, $cc);

		if ($line1 === '' || $city === '' || $postcode === '' || strlen($cc) !== 2) {
			return [
				'ok'              => false,
				'message'         => 'Omnivore shipping address is incomplete (need line1, city, postcode, country_code).',
				'tracking_number' => '',
				'tracking_url'    => '',
			];
		}

		$postcode = $this->normalizePostcode($postcode, $cc);
		$state = $this->normalizeDeliveryState($state, $cc, $postcode);
		$city = $this->normalizeDeliverySuburb($city, $state, $postcode);

		if ($state === '') {
			return [
				'ok'              => false,
				'message'         => 'Omnivore shipping address is missing a usable state/region for Shippit (need NSW, QLD, …).',
				'tracking_number' => '',
				'tracking_url'    => '',
			];
		}

		[$courier_type, $courier_allocation] = $this->inferShippitCouriersFromOmnivorePayload($payload, $cc);

		$ordered_products = [];
		$weight = 0.0;
		$line_no = 0;
		foreach ($this->listOmnivoreLineItems($payload) as $item) {
			++$line_no;
			$qty = (int)($item['quantity'] ?? 0);
			if ($qty < 1) {
				$qty = 1;
			}

			$sku = trim((string)($item['marketplace_sku'] ?? $item['sku'] ?? $item['product_sku'] ?? $item['variant_sku'] ?? ''));
			if ($sku === '') {
				$sku = 'SKU-' . $line_no;
			}
			$title = trim((string)($item['title'] ?? $item['name'] ?? ''));
			if ($title === '') {
				$title = $sku;
			}
			$unit = $item['unit_price'] ?? null;
			$price = 0.0;
			if (is_array($unit)) {
				$price = (float)($unit['with_tax'] ?? $unit['amount'] ?? $unit['without_tax'] ?? 0);
			} elseif (is_numeric($item['price'] ?? null)) {
				$price = (float)$item['price'];
			}

			$line_weight = (float)($item['weight_kg'] ?? $item['weight'] ?? 0);
			if ($line_weight <= 0) {
				$line_weight = 0.25 * $qty;
			}
			$weight += $line_weight;

			$line_id = trim((string)($item['id'] ?? $item['line_item_id'] ?? $item['omnivore_line_item_id'] ?? $line_no));
			if ($line_id === '' || $line_id === '0') {
				$line_id = (string)$line_no;
			}

			$ordered_products[] = [
				'price'           => $price,
				'quantity'        => $qty,
				'packed'          => $qty,
				'title'           => $title,
				'sku'             => substr($sku, 0, 128),
				'product_line_id' => $line_id,
			];
		}

		if ($ordered_products === []) {
			$ordered_products[] = [
				'price'           => 0,
				'quantity'        => 1,
				'packed'          => 1,
				'title'           => 'Marketplace order',
				'sku'             => 'OMNIVORE',
				'product_line_id' => (string)($omnivore_order_id > 0 ? $omnivore_order_id : 1),
			];
			$weight = 0.25;
		}

		if ($weight <= 0) {
			$weight = 0.25;
		}

		$ordered_product_attributes = [[
			'qty'    => 1,
			'weight' => round($weight, 3),
		]];

		$fn = $this->firstNonEmptyString($addr, ['first_name', 'firstname']);
		$ln = $this->firstNonEmptyString($addr, ['last_name', 'lastname']);
		$receiver = trim($fn . ' ' . $ln);
		if ($receiver === '') {
			$receiver = $this->firstNonEmptyString($addr, ['name', 'full_name', 'receiver_name']);
		}
		if ($receiver === '') {
			$receiver = $this->receiverNameFromCustomer($payload);
		}
		if ($receiver === '') {
			$receiver = 'Customer';
		}

		[$fn, $ln] = $this->splitPersonName($fn, $ln, $receiver);

		$phone = $this->firstNonEmptyString($addr, ['phone', 'telephone', 'mobile', 'phone_number']);
		if ($phone === '') {
			$phone = trim((string)($this->scalarFromNested($payload, ['customer.phone', 'customer.telephone', 'customer.mobile', 'phone']) ?? ''));
		}
		if ($phone === '') {
			$phone = trim((string)$this->config->get('config_telephone'));
		}

		$email = trim((string)($this->scalarFromNested($payload, [
			'customer.email',
			'customer.email_address',
			'buyer.email',
			'email',
			'shipping_address.email',
		]) ?? ''));
		if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$email = trim((string)$this->config->get('config_email'));
		}
		if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			return [
				'ok'              => false,
				'message'         => 'Shippit requires a customer email. Add one on the order (or set the store email) and try again.',
				'tracking_number' => '',
				'tracking_url'    => '',
			];
		}

		$c_fn = trim((string)($this->scalarFromNested($payload, ['customer.first_name']) ?? ''));
		$c_ln = trim((string)($this->scalarFromNested($payload, ['customer.last_name']) ?? ''));
		if ($c_fn === '') {
			$c_fn = $fn;
		}
		if ($c_ln === '') {
			$c_ln = $ln;
		}
		[$c_fn, $c_ln] = $this->splitPersonName($c_fn, $c_ln, $receiver);

		$invoice = trim($marketplace_order_number) !== '' ? $marketplace_order_number : ('OV-' . (string)max(1, $omnivore_order_id));

		$order = [
			'courier_type'            => $courier_type,
			'delivery_address'        => trim($line1 . ' ' . $line2),
			'delivery_postcode'       => $postcode,
			'delivery_state'          => $state,
			'delivery_country_code'   => $cc,
			'delivery_suburb'         => $city,
			'authority_to_leave'      => 'Yes',
			'retailer_invoice'        => $invoice,
			'receiver_name'           => $receiver,
			'parcel_attributes'       => $ordered_product_attributes,
			'product_attributes'      => $ordered_products,
			'user_attributes'         => [
				'email'      => $email,
				'first_name' => $c_fn,
				'last_name'  => $c_ln,
			],
		];

		if ($courier_allocation !== '') {
			$order['courier_allocation'] = $courier_allocation;
		}

		$company = $this->firstNonEmptyString($addr, ['company', 'company_name']);
		if ($company !== '') {
			$order['delivery_company'] = $company;
		}

		if ($phone !== '') {
			$order['receiver_contact_number'] = $phone;
		}

		if (in_array($courier_allocation, ['EparcelInternational', 'EparcelInternationalExpress'], true)
			|| $courier_type === 'International') {
			$order['description'] = 'General Goods';
		}

		return $this->postShippitOrder(['order' => $order]);
	}

	/**
	 * @return array{ok: bool, message: string, tracking_number: string, tracking_url: string}|null null = ok to continue
	 */
	private function gateShippitConfigured(): ?array {
		if (!(int)$this->config->get('shipping_shippit_status')) {
			return ['ok' => false, 'message' => 'Shippit shipping extension is disabled in settings.', 'tracking_number' => '', 'tracking_url' => ''];
		}

		$api_key = trim((string)$this->config->get('shipping_shippit_api'));
		if ($api_key === '') {
			return ['ok' => false, 'message' => 'Shippit API key is not configured.', 'tracking_number' => '', 'tracking_url' => ''];
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $post_payload Shippit `order` wrapper shape
	 *
	 * @return array{ok: bool, message: string, tracking_number: string, tracking_url: string}
	 */
	private function postShippitOrder(array $post_payload): array {
		$environment = (int)$this->config->get('shipping_shippit_environment');
		if ($environment) {
			$envi = 'https://app.shippit.com/api/3/orders';
			$envi_tracking = 'https://app.shippit.com/tracking/';
		} else {
			$envi = 'https://app.staging.shippit.com/api/3/orders';
			$envi_tracking = 'https://app.staging.shippit.com/tracking/';
		}

		$api_key = trim((string)$this->config->get('shipping_shippit_api'));

		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $envi,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING       => '',
			CURLOPT_MAXREDIRS      => 10,
			CURLOPT_TIMEOUT        => 60,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST  => 'POST',
			CURLOPT_POSTFIELDS     => (string)json_encode($post_payload),
			CURLOPT_HTTPHEADER     => [
				'Content-Type: application/json',
				'Authorization: Bearer ' . $api_key,
			],
		]);

		$response = curl_exec($curl);
		$curl_err = curl_error($curl);
		curl_close($curl);

		if ($response === false) {
			return ['ok' => false, 'message' => 'Shippit request failed: ' . $curl_err, 'tracking_number' => '', 'tracking_url' => ''];
		}

		$response_parts = json_decode((string)$response, true);
		$log = new \Opencart\System\Library\Log('shippit.log');

		if (!is_array($response_parts)) {
			$log->write('PUSH ERROR: invalid JSON response');

			return ['ok' => false, 'message' => 'Shippit returned an invalid response.', 'tracking_number' => '', 'tracking_url' => ''];
		}

		if (isset($response_parts['error'])) {
			$err = $this->formatShippitApiError($response_parts);
			$log->write('PUSH ERROR: ' . $err . ' body=' . (string)$response);
			$log->write('PUSH PAYLOAD: ' . (string)json_encode($post_payload));

			return ['ok' => false, 'message' => 'Shippit: ' . $err, 'tracking_number' => '', 'tracking_url' => ''];
		}

		$tn = trim((string)($response_parts['response']['tracking_number'] ?? ''));
		if ($tn === '') {
			$log->write('PUSH ERROR: missing tracking_number in response');

			return ['ok' => false, 'message' => 'Shippit response did not include a tracking number.', 'tracking_number' => '', 'tracking_url' => ''];
		}

		$log->write('PUSH ORDER: ' . (string)$response);

		return [
			'ok'              => true,
			'message'         => '',
			'tracking_number' => $tn,
			'tracking_url'    => $envi_tracking . $tn,
		];
	}

	private function sanitizeShippitDeliveryInstructions(string $raw): string {
		$instructions = trim(strip_tags($raw));
		$instructions = preg_replace('/\s+/u', ' ', $instructions);

		return trim((string)$instructions);
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	private function omnivoreDeliveryInstructionsFromPayload(array $payload): string {
		$paths = [
			'notes',
			'note',
			'delivery_instructions',
			'shipping_instructions',
			'buyer_note',
			'special_instructions',
			'customer.note',
			'customer.notes',
		];

		foreach ($paths as $path) {
			$value = $this->scalarFromNested($payload, [$path]);
			if ($value !== null) {
				$sanitized = $this->sanitizeShippitDeliveryInstructions($value);
				if ($sanitized !== '') {
					return $sanitized;
				}
			}
		}

		return '';
	}

	/**
	 * @return array{0: string, 1: string} courier_type, courier_allocation
	 */
	private function mapOpenCartShippingCodeToShippitCouriers(string $shippingcode): array {
		if ($shippingcode === 'shippit.EparcelInternational0') {
			return ['International', 'EparcelInternational'];
		}
		if ($shippingcode === 'shippit.EparcelInternationalExpress0') {
			return ['International', 'EparcelInternationalExpress'];
		}
		if ($shippingcode === 'shippit.EparcelExpress0') {
			return ['Express', 'EparcelExpress'];
		}
		if ($shippingcode === 'custom.ctollpriority') {
			return ['Express', 'TollPriority'];
		}
		if ($shippingcode === 'shippit.StarTrackPremium0') {
			return ['Express', 'StarTrackPremium'];
		}

		return ['Standard', 'Eparcel'];
	}

	/**
	 * @return array{0: string, 1: string}
	 */
	private function inferShippitCouriersFromOmnivorePayload(array $payload, string $country_code = 'AU'): array {
		$cc = strtoupper($country_code);
		if ($cc !== '' && $cc !== 'AU') {
			$name = strtolower($this->omnivoreShippingLabel($payload));
			if (str_contains($name, 'express')) {
				return ['International', 'EparcelInternationalExpress'];
			}

			return ['International', 'EparcelInternational'];
		}

		$name = strtolower($this->omnivoreShippingLabel($payload));
		if (str_contains($name, 'international')) {
			if (str_contains($name, 'express')) {
				return ['International', 'EparcelInternationalExpress'];
			}

			return ['International', 'EparcelInternational'];
		}
		if (str_contains($name, 'star') && str_contains($name, 'track')) {
			return ['Express', 'StarTrackPremium'];
		}
		if (str_contains($name, 'express') || str_contains($name, 'eparcel express')) {
			return ['Express', 'EparcelExpress'];
		}
		if (str_contains($name, 'toll') || str_contains($name, 'priority')) {
			return ['Express', 'TollPriority'];
		}

		return ['Standard', 'Eparcel'];
	}

	private function omnivoreShippingLabel(array $payload): string {
		foreach (['shipping_method_name', 'shipping_service_name', 'ship_service_name', 'carrier_name'] as $k) {
			$v = $payload[$k] ?? null;
			if (is_string($v) && trim($v) !== '') {
				return trim($v);
			}
		}

		$sm = $payload['shipping_method'] ?? null;
		if (is_string($sm) && trim($sm) !== '') {
			return trim($sm);
		}
		if (is_array($sm)) {
			$n = trim((string)($sm['name'] ?? $sm['title'] ?? ''));

			return $n;
		}

		return '';
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function pickOmnivoreShippingAddress(array $payload): ?array {
		foreach (['shipping_address', 'delivery_address'] as $key) {
			$v = $payload[$key] ?? null;
			if (is_array($v)) {
				return $v;
			}
		}

		$customer = $payload['customer'] ?? null;
		if (!is_array($customer)) {
			return null;
		}

		foreach (['shipping_address', 'delivery_address'] as $key) {
			$v = $customer[$key] ?? null;
			if (is_array($v)) {
				return $v;
			}
		}

		return null;
	}

	private function receiverNameFromCustomer(array $payload): string {
		$c = $payload['customer'] ?? null;
		if (!is_array($c)) {
			return '';
		}

		return trim((string)($c['first_name'] ?? '') . ' ' . (string)($c['last_name'] ?? ''));
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function listOmnivoreLineItems(array $payload): array {
		$raw = $payload['line_items'] ?? null;
		if (!is_array($raw)) {
			return [];
		}

		$out = [];
		foreach ($raw as $row) {
			if (is_array($row)) {
				$out[] = $row;
			}
		}

		return $out;
	}

	/**
	 * @param array<int, string> $paths e.g. ['customer.email']
	 */
	private function scalarFromNested(array $payload, array $paths): ?string {
		foreach ($paths as $path) {
			$parts = explode('.', $path);
			$cur = $payload;
			$ok = true;
			foreach ($parts as $p) {
				if (!is_array($cur) || !array_key_exists($p, $cur)) {
					$ok = false;
					break;
				}
				$cur = $cur[$p];
			}
			if ($ok && (is_string($cur) || is_numeric($cur)) && trim((string)$cur) !== '') {
				return (string)$cur;
			}
		}

		return null;
	}

	/**
	 * @return array<int, string>
	 */
	private function validShippitShippingCodes(): array {
		return [
			'custom.cflat',
			'shippit.EparcelInternational0',
			'shippit.EparcelInternationalExpress0',
			'shippit.EparcelExpress0',
			'custom.ctollpriority',
			'shippit.StarTrackPremium0',
		];
	}

	private function convertToKilograms(float $weight, int $unit): float {
		switch ($unit) {
			case 5:
				return $weight * 0.453592;
			case 6:
				return $weight * 0.0283495;
			case 2:
				return $weight * 0.001;
			case 1:
			default:
				return $weight;
		}
	}

	private function getDangerousGoodsClassDescription(int $dangerous_good_class_id): string {
		if ($dangerous_good_class_id < 1) {
			return '';
		}

		$q = $this->db->query("SELECT `name` FROM `" . DB_PREFIX . "dangerous_good` WHERE `dangerous_good_id` = '" . (int)$dangerous_good_class_id . "'");

		return (string)($q->row['name'] ?? '');
	}

	/**
	 * @return array{ok: bool, message: string, label_url: string, http_code?: int}
	 */
	public function confirmLabel(string $tracking_number): array {
		$label = new \Opencart\System\Library\ShippitLabel($this->registry);

		return $label->fetchLabel($tracking_number);
	}

	public function buildLabelReadyHistoryComment(string $label_url): string {
		$label = new \Opencart\System\Library\ShippitLabel($this->registry);

		return $label->buildHistoryComment($label_url);
	}

	/**
	 * @param array<string, mixed> $parts
	 */
	private function formatShippitApiError(array $parts): string {
		$code = is_scalar($parts['error'] ?? null) ? trim((string)$parts['error']) : '';
		$desc = trim((string)($parts['error_description'] ?? $parts['error_message'] ?? ''));
		$bits = [];

		if ($desc !== '') {
			$bits[] = $desc;
		} elseif ($code !== '') {
			$bits[] = $code;
		}

		foreach (['messages', 'error_messages', 'errors'] as $key) {
			$extra = $this->flattenShippitErrorMessages($parts[$key] ?? null);
			if ($extra !== '') {
				$bits[] = $extra;
			}
		}

		$field_bits = [];
		foreach ($parts as $field => $value) {
			if (!is_string($field) || in_array($field, ['error', 'error_description', 'error_message', 'messages', 'error_messages', 'errors', 'suggested_address'], true)) {
				continue;
			}
			if (!is_array($value)) {
				continue;
			}
			$joined = $this->flattenShippitErrorMessages($value);
			if ($joined !== '') {
				$field_bits[] = $field . ': ' . $joined;
			}
		}

		if ($field_bits !== []) {
			$bits[] = implode('; ', $field_bits);
		}

		$text = trim(implode(' — ', array_filter($bits, static fn($b) => $b !== '')));
		if ($text === '') {
			return $code !== '' ? $code : 'unknown error';
		}

		if ($code !== '' && !str_contains(strtolower($text), strtolower($code))) {
			return $code . ': ' . $text;
		}

		return $text;
	}

	private function flattenShippitErrorMessages(mixed $messages): string {
		if ($messages === null || $messages === '') {
			return '';
		}

		if (is_scalar($messages)) {
			return trim((string)$messages);
		}

		if (!is_array($messages)) {
			return '';
		}

		$out = [];
		foreach ($messages as $key => $value) {
			if (is_array($value)) {
				$inner = $this->flattenShippitErrorMessages($value);
				if ($inner === '') {
					continue;
				}
				$out[] = is_string($key) ? $key . ' ' . $inner : $inner;
			} elseif (is_scalar($value) && trim((string)$value) !== '') {
				$out[] = is_string($key) ? $key . ' ' . trim((string)$value) : trim((string)$value);
			}
		}

		return implode('; ', $out);
	}

	/**
	 * @param array<string, mixed> $src
	 * @param array<int, string>   $keys
	 */
	private function firstNonEmptyString(array $src, array $keys): string {
		foreach ($keys as $key) {
			if (!array_key_exists($key, $src) || $src[$key] === null || $src[$key] === '') {
				continue;
			}
			if (is_scalar($src[$key])) {
				$value = trim((string)$src[$key]);
				if ($value !== '') {
					return $value;
				}
			}
		}

		return '';
	}

	private function normalizeCountryCode(string $raw): string {
		$raw = strtoupper(trim($raw));
		if ($raw === '') {
			return '';
		}

		$map = [
			'AUS' => 'AU', 'AUSTRALIA' => 'AU',
			'NZL' => 'NZ', 'NEW ZEALAND' => 'NZ',
			'USA' => 'US', 'UNITED STATES' => 'US', 'UNITED STATES OF AMERICA' => 'US',
			'GBR' => 'GB', 'UNITED KINGDOM' => 'GB', 'GREAT BRITAIN' => 'GB',
		];

		if (isset($map[$raw])) {
			return $map[$raw];
		}

		if (strlen($raw) === 2 && ctype_alpha($raw)) {
			return $raw;
		}

		if (strlen($raw) === 3 && ctype_alpha($raw)) {
			return substr($raw, 0, 2);
		}

		try {
			$this->load->model('localisation/country');
			foreach ($this->model_localisation_country->getCountries() as $row) {
				$name = strtoupper(trim((string)($row['name'] ?? '')));
				$iso2 = strtoupper(trim((string)($row['iso_code_2'] ?? '')));
				$iso3 = strtoupper(trim((string)($row['iso_code_3'] ?? '')));
				if ($raw === $name || $raw === $iso2 || $raw === $iso3) {
					return $iso2;
				}
			}
		} catch (\Throwable $e) {
			// Fall through — caller will reject an unusable country code.
		}

		return strlen($raw) >= 2 ? substr($raw, 0, 2) : '';
	}

	private function normalizePostcode(string $postcode, string $country_code): string {
		$postcode = strtoupper(trim($postcode));
		$postcode = preg_replace('/\s+/', '', $postcode) ?? $postcode;

		if (strtoupper($country_code) === 'AU' && preg_match('/^\d{3,4}$/', $postcode)) {
			return str_pad($postcode, 4, '0', STR_PAD_LEFT);
		}

		return $postcode;
	}

	private function normalizeDeliveryState(string $state, string $country_code, string $postcode): string {
		$state = trim($state);
		$cc = strtoupper($country_code);

		if ($cc === 'AU') {
			$au = [
				'nsw' => 'NSW', 'new south wales' => 'NSW',
				'vic' => 'VIC', 'victoria' => 'VIC',
				'qld' => 'QLD', 'queensland' => 'QLD',
				'sa' => 'SA', 'south australia' => 'SA',
				'wa' => 'WA', 'western australia' => 'WA',
				'tas' => 'TAS', 'tasmania' => 'TAS',
				'nt' => 'NT', 'northern territory' => 'NT',
				'act' => 'ACT', 'australian capital territory' => 'ACT',
			];
			$key = mb_strtolower($state);
			if ($state !== '' && isset($au[$key])) {
				return $au[$key];
			}
			if ($state === '') {
				$inferred = $this->australianStateFromPostcode($postcode);
				if ($inferred !== '') {
					return $inferred;
				}
			}
		}

		if ($cc === 'NZ') {
			$nz = [
				'auk' => 'AUK', 'auckland' => 'AUK',
				'bop' => 'BOP', 'bay of plenty' => 'BOP',
				'can' => 'CAN', 'canterbury' => 'CAN',
				'gis' => 'GIS', 'gisborne' => 'GIS',
				'hkb' => 'HKB', "hawke's bay" => 'HKB', 'hawkes bay' => 'HKB',
				'mwt' => 'MWT', 'manawatu-wanganui' => 'MWT', 'manawatu' => 'MWT',
				'mbk' => 'MBK', 'marlborough' => 'MBK',
				'nsn' => 'NSN', 'nelson' => 'NSN',
				'ntl' => 'NTL', 'northland' => 'NTL',
				'ota' => 'OTA', 'otago' => 'OTA',
				'stl' => 'STL', 'southland' => 'STL',
				'tki' => 'TKI', 'taranaki' => 'TKI',
				'tas' => 'TAS', 'tasman' => 'TAS',
				'wko' => 'WKO', 'waikato' => 'WKO',
				'wgn' => 'WGN', 'wellington' => 'WGN',
				'wtc' => 'WTC', 'west coast' => 'WTC',
			];
			$key = mb_strtolower($state);
			if (isset($nz[$key])) {
				return $nz[$key];
			}
		}

		$from_zone = $this->zoneCodeFromLabel($state, $cc);
		if ($from_zone !== '') {
			return $from_zone;
		}

		return strtoupper($state);
	}

	private function australianStateFromPostcode(string $postcode): string {
		if (!preg_match('/^\d{4}$/', $postcode)) {
			return '';
		}

		$n = (int)$postcode;
		if (($n >= 1000 && $n <= 1999) || ($n >= 2000 && $n <= 2599) || ($n >= 2619 && $n <= 2899) || ($n >= 2921 && $n <= 2999)) {
			return 'NSW';
		}
		if (($n >= 200 && $n <= 299) || ($n >= 2600 && $n <= 2618) || ($n >= 2900 && $n <= 2920)) {
			return 'ACT';
		}
		if (($n >= 3000 && $n <= 3999) || ($n >= 8000 && $n <= 8999)) {
			return 'VIC';
		}
		if (($n >= 4000 && $n <= 4999) || ($n >= 9000 && $n <= 9999)) {
			return 'QLD';
		}
		if ($n >= 5000 && $n <= 5999) {
			return 'SA';
		}
		if ($n >= 6000 && $n <= 6999) {
			return 'WA';
		}
		if ($n >= 7000 && $n <= 7999) {
			return 'TAS';
		}
		if ($n >= 800 && $n <= 999) {
			return 'NT';
		}

		return '';
	}

	private function zoneCodeFromLabel(string $state, string $country_code): string {
		$state = trim($state);
		if ($state === '' || strlen($country_code) !== 2) {
			return '';
		}

		try {
			$this->load->model('localisation/country');
			$country_id = 0;
			foreach ($this->model_localisation_country->getCountries() as $row) {
				if (strtoupper((string)($row['iso_code_2'] ?? '')) === strtoupper($country_code)) {
					$country_id = (int)($row['country_id'] ?? 0);
					break;
				}
			}

			if ($country_id < 1) {
				return '';
			}

			$this->load->model('localisation/zone');
			$want = mb_strtolower($state);
			foreach ($this->model_localisation_zone->getZonesByCountryId($country_id) as $row) {
				$name = mb_strtolower(trim((string)($row['name'] ?? '')));
				$code = strtoupper(trim((string)($row['code'] ?? '')));
				if ($name === $want || strtolower($code) === $want) {
					return $code;
				}
			}
		} catch (\Throwable $e) {
			return '';
		}

		return '';
	}

	/**
	 * Split combined locality strings such as "Deagon, qld 4017" into suburb / state / postcode.
	 *
	 * @return array{0: string, 1: string, 2: string}
	 */
	private function splitAustralianLocality(string $city, string $state, string $postcode, string $country_code): array {
		if (strtoupper($country_code) !== 'AU') {
			return [$city, $state, $postcode];
		}

		$states = 'NSW|VIC|QLD|SA|WA|TAS|NT|ACT|NEW SOUTH WALES|VICTORIA|QUEENSLAND|SOUTH AUSTRALIA|WESTERN AUSTRALIA|TASMANIA|NORTHERN TERRITORY|AUSTRALIAN CAPITAL TERRITORY';
		$pattern = '/^(.*?)\s*,\s*(' . $states . ')\s*,?\s*(\d{3,4})?\s*$/i';

		if ($city !== '' && preg_match($pattern, $city, $m)) {
			$city = trim($m[1]);
			if ($state === '') {
				$state = trim($m[2]);
			}
			if ($postcode === '' && isset($m[3]) && $m[3] !== '') {
				$postcode = $m[3];
			}
		}

		return [$city, $state, $postcode];
	}

	private function normalizeDeliverySuburb(string $city, string $state, string $postcode): string {
		$city = trim($city);
		if ($city === '') {
			return '';
		}

		if ($state !== '') {
			$city = preg_replace('/[,\s]+' . preg_quote($state, '/') . '\s*$/i', '', $city) ?? $city;
		}
		if ($postcode !== '') {
			$city = preg_replace('/[,\s]+' . preg_quote($postcode, '/') . '\s*$/i', '', $city) ?? $city;
		}

		return trim($city, " \t\n\r\0\x0B,");
	}

	/**
	 * @return array{0: string, 1: string}
	 */
	private function splitPersonName(string $first, string $last, string $fallback): array {
		$first = trim($first);
		$last = trim($last);

		if ($first !== '' && $last !== '') {
			return [$first, $last];
		}

		$source = $first !== '' ? $first : ($last !== '' ? $last : $fallback);
		$source = trim($source);
		if ($source === '') {
			return ['Customer', 'Customer'];
		}

		$parts = preg_split('/\s+/', $source) ?: [];
		if (count($parts) === 1) {
			return [$parts[0], $parts[0]];
		}

		$last_part = (string)array_pop($parts);

		return [implode(' ', $parts), $last_part];
	}
}
