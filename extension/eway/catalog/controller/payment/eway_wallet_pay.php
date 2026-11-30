<?php
namespace Opencart\Catalog\Controller\Extension\Eway\Payment;

/**
 * Standalone test page for eWAY Apple Pay / Google Pay.
 * Uses order_id from the URL. Does not alter normal checkout or payment-link flows.
 *
 * Example: index.php?route=extension/eway/payment/eway_wallet_pay&order_id=12345
 */
class EwayWalletPay extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('extension/eway/payment/eway_wallet_pay');
		$this->load->model('checkout/order');

		$order_id = (int)($this->request->get['order_id'] ?? 0);
		$order_info = $order_id > 0 ? $this->model_checkout_order->getOrder($order_id) : [];

		$this->document->setTitle($this->language->get('heading_title'));

		$data['heading_title'] = $this->language->get('heading_title');
		$data['text_testing_notice'] = $this->language->get('text_testing_notice');
		$data['text_order_id'] = $this->language->get('text_order_id');
		$data['text_customer'] = $this->language->get('text_customer');
		$data['text_email'] = $this->language->get('text_email');
		$data['text_total'] = $this->language->get('text_total');
		$data['text_products'] = $this->language->get('text_products');
		$data['text_wallets'] = $this->language->get('text_wallets');
		$data['button_pay'] = $this->language->get('button_pay');
		$data['error_payment_text'] = $this->language->get('error_payment_text');
		$data['text_pay_mode_hint'] = $this->language->get('text_pay_mode_hint');
		// Script URL is local to this test page only — does not use/change checkout eCrypt setup
		$data['ecrypt_script'] = $this->getWalletECryptScriptUrl();
		$data['order_id'] = $order_id;
		$data['error'] = '';
		$data['order'] = [];
		$data['products'] = [];
		$data['totals'] = [];
		$data['can_pay'] = false;
		$data['page_url'] = $this->url->link('extension/eway/payment/eway_wallet_pay', $order_id > 0 ? 'order_id=' . $order_id : '', true);
		$data['start_url'] = $this->url->link('extension/eway/payment/eway_wallet_pay.start', 'order_id=' . $order_id, true);
		$data['testing'] = (bool)$this->config->get('payment_eway_test');

		if ($order_id < 1) {
			$data['error'] = $this->language->get('error_missing_order_id');
		} elseif (!$order_info) {
			$data['error'] = $this->language->get('error_order_not_found');
		} elseif ($this->isOrderAlreadyComplete($order_info)) {
			$data['error'] = $this->language->get('error_order_already_paid');
			$data['order'] = $this->formatOrderView($order_info);
			$data['products'] = $this->formatProductsView($order_info);
		} else {
			$data['order'] = $this->formatOrderView($order_info);
			$data['products'] = $this->formatProductsView($order_info);
			$data['totals'] = $order_info['totals'] ?? $this->model_checkout_order->getTotals($order_id);
			$data['can_pay'] = true;

			// So existing eway.callback → checkout/success still works after wallet pay
			$this->session->data['order_id'] = $order_id;
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('extension/eway/payment/eway_wallet_pay', $data));
	}

	/**
	 * Create Shared Page from order details and return SharedPaymentUrl (JSON).
	 */
	public function start(): void {
		$this->load->language('extension/eway/payment/eway_wallet_pay');
		$this->load->model('checkout/order');
		$this->load->model('localisation/zone');

		$this->response->addHeader('Content-Type: application/json');

		$order_id = (int)($this->request->get['order_id'] ?? $this->request->post['order_id'] ?? 0);
		$order_info = $order_id > 0 ? $this->model_checkout_order->getOrder($order_id) : [];

		if ($order_id < 1 || !$order_info) {
			$this->response->setOutput(json_encode(['error' => $this->language->get('error_order_not_found')]));

			return;
		}

		if ($this->isOrderAlreadyComplete($order_info)) {
			$this->response->setOutput(json_encode(['error' => $this->language->get('error_order_already_paid')]));

			return;
		}

		$this->session->data['order_id'] = $order_id;

		$request = $this->buildSharedPageRequest($order_info);
		// Own API call with X-EWAY-APIVERSION: 47 — does not use shared model sendCurl
		$result = $this->createSharedAccessCode($request);

		if (!$result || isset($result->Errors)) {
			$error = is_object($result) && isset($result->Errors) ? $result->Errors : $this->language->get('error_payment_text');
			$this->response->setOutput(json_encode(['error' => $error]));

			return;
		}

		if (empty($result->SharedPaymentUrl)) {
			$this->response->setOutput(json_encode(['error' => $this->language->get('error_payment_text')]));

			return;
		}

		$callback = $this->url->link('extension/eway/payment/eway.callback', 'AccessCode=' . $result->AccessCode, true);

		$this->response->setOutput(json_encode([
			'SharedPaymentUrl' => $result->SharedPaymentUrl,
			'AccessCode'       => $result->AccessCode,
			'callback'         => $callback
		]));
	}

	private function buildSharedPageRequest(array $order_info): \stdClass {
		$order_id = (int)$order_info['order_id'];
		$currency_code = !empty($order_info['currency_code']) ? $order_info['currency_code'] : 'AUD';
		$currency_value = isset($order_info['currency_value']) ? (float)$order_info['currency_value'] : 1.0;

		$payment_zone_info = $this->model_localisation_zone->getZone((int)$order_info['payment_zone_id']);
		$payment_zone_code = $payment_zone_info['code'] ?? ($order_info['payment_zone_code'] ?? '');

		$shipping_zone_info = $this->model_localisation_zone->getZone((int)$order_info['shipping_zone_id']);
		$shipping_zone_code = $shipping_zone_info['code'] ?? ($order_info['shipping_zone_code'] ?? '');

		$request = new \stdClass();

		$request->Customer = new \stdClass();
		$request->Customer->Title = 'Mr.';
		$request->Customer->FirstName = (string)substr((string)$order_info['payment_firstname'], 0, 50);
		$request->Customer->LastName = (string)substr((string)$order_info['payment_lastname'], 0, 50);
		$request->Customer->CompanyName = (string)substr((string)$order_info['payment_company'], 0, 50);
		$request->Customer->Street1 = (string)substr((string)$order_info['payment_address_1'], 0, 50);
		$request->Customer->Street2 = (string)substr((string)$order_info['payment_address_2'], 0, 50);
		$request->Customer->City = (string)substr((string)$order_info['payment_city'], 0, 50);
		$request->Customer->State = (string)substr((string)$payment_zone_code, 0, 50);
		$request->Customer->PostalCode = (string)substr((string)$order_info['payment_postcode'], 0, 30);
		$request->Customer->Country = strtolower((string)$order_info['payment_iso_code_2']);
		$request->Customer->Email = (string)$order_info['email'];
		$request->Customer->Phone = (string)substr((string)$order_info['telephone'], 0, 32);

		$request->ShippingAddress = new \stdClass();
		$request->ShippingAddress->FirstName = (string)substr((string)$order_info['shipping_firstname'], 0, 50);
		$request->ShippingAddress->LastName = (string)substr((string)$order_info['shipping_lastname'], 0, 50);
		$request->ShippingAddress->Street1 = (string)substr((string)$order_info['shipping_address_1'], 0, 50);
		$request->ShippingAddress->Street2 = (string)substr((string)$order_info['shipping_address_2'], 0, 50);
		$request->ShippingAddress->City = (string)substr((string)$order_info['shipping_city'], 0, 50);
		$request->ShippingAddress->State = (string)substr((string)$shipping_zone_code, 0, 50);
		$request->ShippingAddress->PostalCode = (string)substr((string)$order_info['shipping_postcode'], 0, 30);
		$request->ShippingAddress->Country = strtolower((string)$order_info['shipping_iso_code_2']);
		$request->ShippingAddress->Email = (string)$order_info['email'];
		$request->ShippingAddress->Phone = (string)substr((string)$order_info['telephone'], 0, 32);
		$request->ShippingAddress->ShippingMethod = 'Unknown';

		$products = $order_info['products'] ?? $this->model_checkout_order->getProducts($order_id);
		$invoice_desc = '';
		$items_sum = 0.0;
		$request->Items = [];

		foreach ($products as $product) {
			$unit = (float)$product['price'];
			$line_total = (float)$product['total'];
			$items_sum += $line_total;

			$item = new \stdClass();
			$item->SKU = (string)substr((string)$product['product_id'], 0, 12);
			$item->Description = (string)substr((string)$product['name'], 0, 26);
			$item->Quantity = (string)(int)$product['quantity'];
			$item->UnitCost = $this->lowestDenomination(
				$this->currency->format($unit, $currency_code, $currency_value, false),
				$currency_code
			);
			$item->Total = $this->lowestDenomination(
				$this->currency->format($line_total, $currency_code, $currency_value, false),
				$currency_code
			);
			$request->Items[] = $item;
			$invoice_desc .= $product['name'] . ', ';
		}

		$invoice_desc = (string)substr($invoice_desc, 0, -2);

		if (strlen($invoice_desc) > 64) {
			$invoice_desc = (string)substr($invoice_desc, 0, 61) . '...';
		}

		$order_total = (float)$order_info['total'];
		$other_total = round($order_total - $items_sum, 2);

		if (abs($other_total) >= 0.00001) {
			$item = new \stdClass();
			$item->SKU = '';
			$item->Description = (string)substr($this->language->get('text_other_charges'), 0, 26);
			$item->Quantity = '1';
			$item->UnitCost = $this->lowestDenomination(
				$this->currency->format($other_total, $currency_code, $currency_value, false),
				$currency_code
			);
			$item->Total = $item->UnitCost;
			$request->Items[] = $item;
		}

		$opt1 = new \stdClass();
		$opt1->Value = (string)$order_id;
		$request->Options = [$opt1];

		$amount = $this->currency->format($order_total, $currency_code, $currency_value, false);

		$request->Payment = new \stdClass();
		$request->Payment->TotalAmount = $this->lowestDenomination($amount, $currency_code);
		$request->Payment->InvoiceNumber = (string)$order_id;
		$request->Payment->InvoiceDescription = $invoice_desc !== '' ? $invoice_desc : ('Order #' . $order_id);
		$request->Payment->InvoiceReference = (string)substr((string)$this->config->get('config_name'), 0, 40) . ' - #' . $order_id;
		// Match existing eWAY confirm behaviour (AUD)
		$request->Payment->CurrencyCode = 'AUD';

		$request->RedirectUrl = $this->url->link('extension/eway/payment/eway.callback', '', true);
		$request->CancelUrl = $this->url->link('extension/eway/payment/eway_wallet_pay', 'order_id=' . $order_id, true);

		if ($this->config->get('payment_eway_transaction_method') == 'auth') {
			$request->Method = 'Authorise';
		} else {
			$request->Method = 'ProcessPayment';
		}

		$request->TransactionType = 'Purchase';
		$request->DeviceID = 'opencart-' . VERSION . ' eway-wallet-pay-test';
		$request->CustomerIP = $this->request->server['REMOTE_ADDR'] ?? '';
		$request->PartnerID = '0f1bec3642814f89a2ea06e7d2800b7f';
		$request->CustomerReadOnly = true;

		return $request;
	}

	private function formatOrderView(array $order_info): array {
		$currency_code = $order_info['currency_code'] ?? $this->config->get('config_currency');

		return [
			'order_id'   => (int)$order_info['order_id'],
			'firstname'  => $order_info['firstname'] ?? $order_info['payment_firstname'],
			'lastname'   => $order_info['lastname'] ?? $order_info['payment_lastname'],
			'email'      => $order_info['email'],
			'total_text' => $this->currency->format(
				(float)$order_info['total'],
				$currency_code,
				(float)($order_info['currency_value'] ?? 1),
				true
			),
			'status'     => $order_info['order_status'] ?? ''
		];
	}

	private function formatProductsView(array $order_info): array {
		$currency_code = $order_info['currency_code'] ?? $this->config->get('config_currency');
		$currency_value = (float)($order_info['currency_value'] ?? 1);
		$products = $order_info['products'] ?? $this->model_checkout_order->getProducts((int)$order_info['order_id']);
		$rows = [];

		foreach ($products as $product) {
			$rows[] = [
				'name'     => $product['name'],
				'quantity' => (int)$product['quantity'],
				'total'    => $this->currency->format((float)$product['total'], $currency_code, $currency_value, true)
			];
		}

		return $rows;
	}

	private function isOrderAlreadyComplete(array $order_info): bool {
		$order_status_id = (int)($order_info['order_status_id'] ?? 0);

		if ($order_status_id <= 0) {
			return false;
		}

		$complete = (array)$this->config->get('config_complete_status');

		return in_array($order_status_id, array_map('intval', $complete), true);
	}

	private function lowestDenomination($value, string $currency): int {
		$power = $this->currency->getDecimalPlace($currency);
		$value = (float)$value;

		return (int)round($value * pow(10, $power));
	}

	/**
	 * eCrypt URL for this wallet test page only.
	 * Independent of checkout templates / getECryptScriptUrl() so prod checkout can stay on old eCrypt.js.
	 */
	private function getWalletECryptScriptUrl(): string {
		if ($this->config->get('payment_eway_test')) {
			return 'https://secure-au.sandbox.ewaypayments.com/scripts/2.2.0/eCrypt.min.js';
		}

		return 'https://secure.ewaypayments.com/scripts/2.2.0/eCrypt.min.js';
	}

	/**
	 * Create Shared Page AccessCode for this wallet page only.
	 * Sends X-EWAY-APIVERSION: 47 without changing the shared eWAY model sendCurl used by checkout.
	 */
	private function createSharedAccessCode(object $request): ?object {
		$url = $this->config->get('payment_eway_test')
			? 'https://api.sandbox.ewaypayments.com/AccessCodesShared'
			: 'https://api.ewaypayments.com/AccessCodesShared';

		$username = html_entity_decode((string)$this->config->get('payment_eway_username'), ENT_QUOTES, 'UTF-8');
		$password = html_entity_decode((string)$this->config->get('payment_eway_password'), ENT_QUOTES, 'UTF-8');

		$ch = curl_init($url);

		if ($ch === false) {
			$error = new \stdClass();
			$error->Errors = 'Unable to initialise eWAY request';

			return $error;
		}

		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'X-EWAY-APIVERSION: 47'
		]);
		curl_setopt($ch, CURLOPT_USERPWD, $username . ':' . $password);
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_TIMEOUT, 60);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
		curl_setopt($ch, CURLOPT_FORBID_REUSE, 1);
		curl_setopt($ch, CURLOPT_FRESH_CONNECT, 1);

		$response = curl_exec($ch);

		if (curl_errno($ch) != CURLE_OK) {
			$error = new \stdClass();
			$error->Errors = 'POST Error: ' . curl_error($ch) . ' URL: ' . $url;
			$this->log->write(['error' => curl_error($ch), 'errno' => curl_errno($ch), 'context' => 'eway_wallet_pay']);
			curl_close($ch);

			return $error;
		}

		$info = curl_getinfo($ch);
		curl_close($ch);

		if (($info['http_code'] ?? 0) != 200) {
			$error = new \stdClass();
			$http_code = (int)($info['http_code'] ?? 0);

			if (in_array($http_code, [401, 403, 404], true)) {
				$error->Errors = 'Please check the API Key and Password';
			} else {
				$error->Errors = 'Error connecting to eWAY: ' . $http_code;
			}

			return $error;
		}

		$decoded = json_decode((string)$response);

		return is_object($decoded) ? $decoded : null;
	}
}
