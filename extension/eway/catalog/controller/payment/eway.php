<?php
namespace Opencart\Catalog\Controller\Extension\Eway\Payment;
class Eway extends \Opencart\System\Engine\Controller{
	public function index() {
		$this->load->language('extension/eway/payment/eway');

		$this->load->model('extension/eway/payment/eway');

		$data['payment_type'] = $this->config->get('payment_eway_payment_type');
		// Do not use method_exists() on OC model proxies; it returns false and skipped getECryptScriptUrl().
		$data['ecrypt_script'] = $this->getECryptScriptUrl();

	    return $this->load->view('extension/eway/payment/eway_payment', $data);
	}
	
	public function confirm() {
		$this->load->language('extension/eway/payment/eway');

		$data['payment_type'] = $this->config->get('payment_eway_payment_type');

		$data['months'] = array();

		for ($i = 1; $i <= 12; $i++) {
			$data['months'][] = array(
				'text'  => sprintf('%02d', $i),
				'value' => sprintf('%02d', $i)
			);
		}

		$today = getdate();

		$data['year_expire'] = array();

		for ($i = $today['year']; $i < $today['year'] + 11; $i++) {
			$data['year_expire'][] = array(
			
				
				'text'  => date('Y', mktime(0, 0, 0, 1, 1, $i)),
                 'value' => date('Y', mktime(0, 0, 0, 1, 1, $i))
			);
		}

		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder($this->session->data['order_id']);
	

		$amount = $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value'], false);
		if ($this->config->get('payment_eway_test')) {
			$data['text_testing'] = $this->language->get('text_testing');
			$data['Endpoint'] = 'Sandbox';
		} else {
			$data['text_testing'] = '';
			$data['Endpoint'] = 'Production';
		}

		$this->load->model('localisation/zone');

		$payment_zone_info = $this->model_localisation_zone->getZone($order_info['payment_zone_id']);
		$payment_zone_code = isset($payment_zone_info['code']) ? $payment_zone_info['code'] : '';

		$shipping_zone_info = $this->model_localisation_zone->getZone($order_info['shipping_zone_id']);
		$shipping_zone_code = isset($shipping_zone_info['code']) ? $shipping_zone_info['code'] : '';

		$request = new \stdClass();

		$request->Customer = new \stdClass();
		$request->Customer->Title = 'Mr.';
		$request->Customer->FirstName = (string)substr($order_info['payment_firstname'], 0, 50);
		$request->Customer->LastName = (string)substr($order_info['payment_lastname'], 0, 50);
		$request->Customer->CompanyName = (string)substr($order_info['payment_company'], 0, 50);
		$request->Customer->Street1 = (string)substr($order_info['payment_address_1'], 0, 50);
		$request->Customer->Street2 = (string)substr($order_info['payment_address_2'], 0, 50);
		$request->Customer->City = (string)substr($order_info['payment_city'], 0, 50);
		$request->Customer->State = (string)substr($payment_zone_code, 0, 50);
		$request->Customer->PostalCode = (string)substr($order_info['payment_postcode'], 0, 30);
		$request->Customer->Country = strtolower($order_info['payment_iso_code_2']);
		$request->Customer->Email = $order_info['email'];
		$request->Customer->Phone = (string)substr($order_info['telephone'], 0, 32);

		$request->ShippingAddress = new \stdClass();
		$request->ShippingAddress->FirstName = (string)substr($order_info['shipping_firstname'], 0, 50);
		$request->ShippingAddress->LastName = (string)substr($order_info['shipping_lastname'], 0, 50);
		$request->ShippingAddress->Street1 = (string)substr($order_info['shipping_address_1'], 0, 50);
		$request->ShippingAddress->Street2 = (string)substr($order_info['shipping_address_2'], 0, 50);
		$request->ShippingAddress->City = (string)substr($order_info['shipping_city'], 0, 50);
		$request->ShippingAddress->State = (string)substr($shipping_zone_code, 0, 50);
		$request->ShippingAddress->PostalCode = (string)substr($order_info['shipping_postcode'], 0, 30);
		$request->ShippingAddress->Country = strtolower($order_info['shipping_iso_code_2']);
		$request->ShippingAddress->Email = $order_info['email'];
		$request->ShippingAddress->Phone = (string)substr($order_info['telephone'], 0, 32);
		$request->ShippingAddress->ShippingMethod = "Unknown";

		$invoice_desc = '';
		foreach ($this->cart->getProducts() as $product) {
			//($order_info['total'], 'CNY', 0, false)
			$item_price = $this->currency->format($product['price'], $order_info['currency_code'], false, 0, false);
			$item_total = $this->currency->format($product['total'], $order_info['currency_code'], false,  0, false);
			$item = new \stdClass();
			$item->SKU = (string)substr($product['product_id'], 0, 12);
			$item->Description = (string)substr($product['name'], 0, 26);
			$item->Quantity = strval($product['quantity']);
			$item->UnitCost = $this->lowestDenomination($item_price, $order_info['currency_code']);
			$item->Total = $this->lowestDenomination($item_total, $order_info['currency_code']);

			$request->Items[] = $item;
			$invoice_desc .= $product['name'] . ', ';
		}
		$invoice_desc = (string)substr($invoice_desc, 0, -2);
		if (strlen($invoice_desc) > 64) {
			$invoice_desc = (string)substr($invoice_desc, 0, 61) . '...';
		}
		$order_info['total'] = (float)$order_info['total'];
		$sub_total = (float)$this->cart->getSubTotal();
		$shipping_total = round($order_info['total'] - $sub_total, 2);

		// Avoid microscopic float residues (e.g. 2.8421709430404E-14) being sent to BCMath.
		if (abs($shipping_total) < 0.00001) {
			$shipping_total = 0.0;
		}

		$shipping = $this->currency->format($shipping_total, $order_info['currency_code'], false,0, false);
	    
	    if ($shipping > 0) {
			$item = new \stdClass();
			$item->SKU = '';
			$item->Description = (string)substr($this->language->get('text_shipping'), 0, 26);
			$item->Quantity = 1;
			$item->UnitCost = $this->lowestDenomination($shipping, $order_info['currency_code']);
			$item->Total = $this->lowestDenomination($shipping, $order_info['currency_code']);

			$request->Items[] = $item;
		}

		$opt1 = new \stdClass();
		$opt1->Value = $order_info['order_id'];
		$request->Options = array($opt1);

		$request->Payment = new \stdClass();
		$request->Payment->TotalAmount = $this->lowestDenomination($amount, $order_info['currency_code']);
		$request->Payment->InvoiceNumber = $this->session->data['order_id'];
		$request->Payment->InvoiceDescription = $invoice_desc;
		$request->Payment->InvoiceReference = (string)substr($this->config->get('config_name'), 0, 40) . ' - #' . $order_info['order_id'];
		$request->Payment->CurrencyCode ='AUD'; //$order_info['currency_code'];
        
		$request->RedirectUrl = $this->url->link('extension/eway/payment/eway.callback', '', true);
		if ($this->config->get('payment_eway_transaction_method') == 'auth') {
			$request->Method = 'Authorise';
		} else {
			$request->Method = 'ProcessPayment';
		}
		$request->TransactionType = 'Purchase';
		$request->DeviceID = 'opencart-' . VERSION . ' eway-trans-2.1.2';
		$request->CustomerIP = $this->request->server['REMOTE_ADDR'];
		$request->PartnerID = '0f1bec3642814f89a2ea06e7d2800b7f';

		$this->load->model('extension/eway/payment/eway');

		$request->CancelUrl = $this->url->link(
			'checkout/checkout',
			'',
			true
		);

		$request->CustomerReadOnly = true;

		$result = $this->model_extension_eway_payment_eway->getSharedAccessCode($request);
	
		if (isset($result->Errors)) {
			$this->response->setOutput(json_encode([
				'error' => $result->Errors
			]));
			return;
		}

		$callback = $this->url->link('extension/eway/payment/eway.callback', 'AccessCode=' . $result->AccessCode, true);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode([
			'SharedPaymentUrl' => $result->SharedPaymentUrl,
			'AccessCode'       => $result->AccessCode,
			'callback'         => $callback
		]));
		
	}

	/**
	 * eCrypt script URL for checkout (sandbox when Test Mode On, live when Off).
	 * Kept on the controller so payment HTML does not depend on model proxy method_exists().
	 */
	private function getECryptScriptUrl(): string {
		if ($this->config->get('payment_eway_test')) {
			return 'https://secure-au.sandbox.ewaypayments.com/scripts/2.2.0/eCrypt.min.js';
		}

		return 'https://secure.ewaypayments.com/scripts/2.2.0/eCrypt.min.js';
	}

	public function lowestDenomination($value, $currency) {
		$power = $this->currency->getDecimalPlace($currency);

		$value = (float)$value;

		return (int)round($value * pow(10, $power));
	}

	private function resolveEwayOrderStatusId(bool $fraud): int {
		$order_status_id = 0;

		if ($fraud) {
			$order_status_id = (int)$this->config->get('payment_eway_order_status_fraud_id');
		} elseif ($this->config->get('payment_eway_transaction_method') == 'payment') {
			$order_status_id = (int)$this->config->get('payment_eway_order_status_id');
		} else {
			$order_status_id = (int)$this->config->get('payment_eway_order_status_auth_id');
		}

		if ($order_status_id <= 0) {
			$processing = (array)$this->config->get('config_processing_status');
			$complete = (array)$this->config->get('config_complete_status');
			$fallback = array_merge($processing, $complete);
			$order_status_id = !empty($fallback) ? (int)$fallback[0] : (int)$this->config->get('config_order_status_id');

			if ($order_status_id <= 0) {
				$order_status_id = 1;
			}
		}

		return $order_status_id;
	}

	public function ValidateDenomination($value, $currency) {
		$power = $this->currency->getDecimalPlace($currency);

		$value = (float)$value;

		return (int)($value * pow(10, '-' . $power));
	}

	public function callback() {
		$this->load->language('extension/eway/payment/eway');

		if (isset($this->request->get['AccessCode']) || isset($this->request->get['amp;AccessCode'])) {

			$this->load->model('extension/eway/payment/eway');

			if (isset($this->request->get['amp;AccessCode'])) {
				$access_code = $this->request->get['amp;AccessCode'];
			} else {
				$access_code = $this->request->get['AccessCode'];
			}

			$result = $this->model_extension_eway_payment_eway->getAccessCodeResult($access_code);

			$is_error = false;

			// Check if any error returns
			if (isset($result->Errors)) {
				$error_array = explode(",", $result->Errors);
				$is_error = true;
				$lbl_error = '';
				foreach ($error_array as $error) {
					$error = $this->language->get('text_card_message_' . $error);
					$lbl_error .= $error . ", ";
				}
				$this->log->write('eWAY error: ' . $lbl_error);
			}
			if (!$is_error) {
				$fraud = false;
				if (!$result->TransactionStatus) {
					$error_array = explode(", ", $result->ResponseMessage);
					$is_error = true;
					$lbl_error = '';
					$log_error = '';
					foreach ($error_array as $error) {
						// Don't show fraud issues to customers
						if (stripos($error, 'F') === false) {
							$lbl_error .= $this->language->get('text_card_message_' . $error);
						} else {
							$fraud = true;
						}
						$log_error .= $this->language->get('text_card_message_' . $error) . ", ";
					}
					$log_error = substr($log_error, 0, -2);
					$this->log->write('eWAY payment failed: ' . $log_error);
				}
			}

			$this->load->model('checkout/order');

			if ($is_error) {
				if ($fraud) {
					$this->response->redirect($this->url->link('checkout/failure', '', true));
				} else {
					$this->session->data['error'] = $this->language->get('text_transaction_failed');
					$this->response->redirect($this->url->link('checkout/checkout', '', true));
				}
			} else {
				$order_id = (int)$result->Options[0]->Value;
				$transaction_id = (string)$result->TransactionID;

				$order_info = $this->model_checkout_order->getOrder($order_id);

				if (!$order_info) {
					$this->log->write('eWAY callback: order not found for order_id ' . $order_id);
					$this->response->redirect($this->url->link('checkout/checkout', '', true));

					return;
				}

				$already_processed = $this->model_extension_eway_payment_eway->hasProcessedTransaction($order_id, $transaction_id);
				$order_status_missing = (int)$order_info['order_status_id'] <= 0;

				if ($already_processed && !$order_status_missing) {
					$this->log->write('eWAY callback: duplicate transaction ' . $transaction_id . ' for order ' . $order_id . ', skipping status update');
					$this->response->redirect($this->url->link('checkout/success', '', true));

					return;
				}

				$error_array = explode(", ", $result->ResponseMessage);
				$log_error = '';
				foreach ($error_array as $error) {
					if (stripos($error, 'F') !== false) {
						$fraud = true;
						$log_error .= $this->language->get('text_card_message_' . $error) . ", ";
					}
				}
				$log_error = substr($log_error, 0, -2);

				if (!$already_processed) {
					$debug_payload = json_decode(json_encode($result), true);
					if (!is_array($debug_payload)) {
						$debug_payload = [];
					}
					// Stored for admin re-query (same as Rapid SDK queryTransaction(AccessCode)).
					$debug_payload['EwayAccessCode'] = $access_code;
					$eway_order_data = array(
						'order_id' => $order_id,
						'transaction_id' => $transaction_id,
						'amount' => $this->ValidateDenomination($result->TotalAmount, $order_info['currency_code']),
						'currency_code' => $order_info['currency_code'],
						'debug_data' => json_encode($debug_payload)
					);

					$eway_order_id = $this->model_extension_eway_payment_eway->addOrder($eway_order_data);
					$this->model_extension_eway_payment_eway->addTransaction($eway_order_id, $this->config->get('payment_eway_transaction_method'), $transaction_id, $order_info);
				}

				if ($fraud) {
					$message = 'Suspected fraud order: ' . $log_error . "\n";
				} else {
					$message = "eWAY Payment accepted\n";
				}
				$message .= 'Transaction ID: ' . $transaction_id . "\n";
				$message .= 'Authorisation Code: ' . $result->AuthorisationCode . "\n";
				$message .= 'Card Response Code: ' . $result->ResponseCode . "\n";

				$eway_payment_type = '';
				if (!empty($result->PaymentInstrument->PaymentType)) {
					$eway_payment_type = (string)$result->PaymentInstrument->PaymentType;
				} elseif (!empty($result->PaymentInstrument->paymentType)) {
					$eway_payment_type = (string)$result->PaymentInstrument->paymentType;
				}
				if ($eway_payment_type !== '') {
					$eway_payment_type_label = $eway_payment_type;
					if (strcasecmp($eway_payment_type, 'ApplePay') === 0) {
						$eway_payment_type_label = 'apple pay';
					} elseif (strcasecmp($eway_payment_type, 'GooglePay') === 0) {
						$eway_payment_type_label = 'google pay';
					} elseif (strcasecmp($eway_payment_type, 'CreditCard') === 0) {
						$eway_payment_type_label = 'credit card';
					}
					$message .= 'Payment Type: ' . $eway_payment_type_label . "\n";
				}

				$order_status_id = $this->resolveEwayOrderStatusId($fraud);

				$this->model_checkout_order->addHistory($order_id, $order_status_id, $message);

				if (!$already_processed && !empty($result->Customer->TokenCustomerID) && $this->customer->isLogged() && !$this->model_extension_eway_payment_eway->checkToken((string)$result->Customer->TokenCustomerID)) {
					$card_data = array();
					$card_data['customer_id'] = $this->customer->getId();
					$card_data['Token'] = $result->Customer->TokenCustomerID;
					$card_data['Last4Digits'] = substr(str_replace(' ', '', $result->Customer->CardDetails->Number), -4, 4);
					$card_data['ExpiryDate'] = $result->Customer->CardDetails->ExpiryMonth . '/' . $result->Customer->CardDetails->ExpiryYear;
					$card_data['CardType'] = '';
					$this->model_extension_eway_payment_eway->addFullCard($order_id, $card_data);
				}

				$this->response->redirect($this->url->link('checkout/success', '', true));
			}
		}
	}

	/**
	 * Server-to-server order history (used by admin eWAY Payments report). Secured with order_history_token derived from eWAY API credentials.
	 */
	public function addOrderHistory(): void {
		$data = array(
			'success' => false,
		);

		$token_in = (string)($this->request->get['order_history_token'] ?? '');
		$expected = hash('sha256', 'eway_payments_history|' . (string)$this->config->get('payment_eway_username') . '|' . (string)$this->config->get('payment_eway_password'));

		if ($token_in === '' || !hash_equals($expected, $token_in)) {
			$data['error'] = 'token';
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($data));

			return;
		}

		$order_id = (int)($this->request->post['order_id'] ?? 0);
		$order_status_id = (int)($this->request->post['order_status_id'] ?? 17);

		if ($order_id < 1 || $order_status_id < 1) {
			$data['error'] = 'order';
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($data));

			return;
		}

		$comment = isset($this->request->post['comment']) ? (string)$this->request->post['comment'] : '';
		$notify = 0;
		$user_id = isset($this->request->post['user_id']) ? (int)$this->request->post['user_id'] : 0;

		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder($order_id);

		if (!$order_info) {
			$data['error'] = 'order';
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($data));

			return;
		}

		try {
			$this->model_checkout_order->addHistory($order_id, $order_status_id, $comment, $notify, false, $user_id);
		} catch (\Throwable $e) {
			$data['error'] = 'exception';
			$data['message'] = $e->getMessage();
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($data));

			return;
		}

		$data['success'] = true;
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($data));
	}

	/**
	 * Cron: same settlement sync as admin settlements(), for yesterday (today minus one calendar day).
	 * GET key = sha256 of eway_settlement_cron|payment_eway_cron_token.
	 * Backward compatible fallback: config_encryption.
	 */
	public function settlementsCron(): void {
		$cron_log = new \Opencart\System\Library\Log('cron.log');
		$key_in = (string)($this->request->get['key'] ?? '');
		$cron_token = (string)$this->config->get('payment_eway_cron_token');
		$expected = hash('sha256', 'eway_settlement_cron|' . ($cron_token !== '' ? $cron_token : (string)$this->config->get('config_encryption')));
		$request_ip = (string)($this->request->server['REMOTE_ADDR'] ?? 'unknown');

		$cron_log->write('Eway settlementsCron: request started (ip=' . $request_ip . ')');

		if ($key_in === '' || !hash_equals($expected, $key_in)) {
			$cron_log->write('Eway settlementsCron: forbidden request (ip=' . $request_ip . ')');
			$this->response->addHeader('Content-Type: application/json');
			$this->response->addHeader('HTTP/1.1 403 Forbidden');
			$this->response->setOutput(json_encode(array('ok' => false, 'error' => 'forbidden')));

			return;
		}

		$this->load->model('extension/eway/payment/eway_settlement');

		$settlement_date = date('Y-m-d', strtotime('-1 day'));
		$cron_log->write('Eway settlementsCron: syncing settlement date ' . $settlement_date);

		try {
			$sync = $this->model_extension_eway_payment_eway_settlement->runSettlementSync(array($settlement_date));
		} catch (\Throwable $e) {
			$cron_log->write('Eway settlementsCron: sync failed for ' . $settlement_date . ' - ' . $e->getMessage());
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode(array(
				'ok' => false,
				'date' => $settlement_date,
				'error' => 'sync_failed'
			)));

			return;
		}

		$cron_log->write('Eway settlementsCron: sync completed for ' . $settlement_date . ' (persisted=' . (int)$sync['persisted'] . ', transaction_rows=' . count($sync['settlement_transactions']) . ', summary_rows=' . count($sync['summaries']) . ')');

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode(array(
			'ok' => true,
			'date' => $settlement_date,
			'persisted' => $sync['persisted'],
			'transaction_rows' => count($sync['settlement_transactions']),
			'summary_rows' => count($sync['summaries']),
			'warnings' => $sync['warnings'],
			'transaction_warnings' => $sync['transaction_warnings'],
		)));
	}

}