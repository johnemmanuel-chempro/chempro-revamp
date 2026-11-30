<?php

namespace Opencart\Admin\Model\Extension\Aafterpay\Payment;

class Aafterpay extends \Opencart\System\Engine\Model {

	/**
	 * Call Afterpay refund API (v1) for partial or full refund.
	 *
	 * @param string $afterpay_order_id Afterpay payment/order ID from capture response
	 * @param float $amount Refund amount
	 * @param string $currency Currency code (e.g. AUD)
	 * @param string $merchant_reference Unique reference for this refund (e.g. order_id-refund-timestamp)
	 * @return array{success: bool, error?: string, response?: array}
	 */
	public function refund(string $afterpay_order_id, float $amount, string $currency, string $merchant_reference): array {
		$merchant_id = $this->config->get('payment_aafterpay_merchant_id');
		$secret_key = $this->config->get('payment_aafterpay_secret_key');

		if (empty($merchant_id) || empty($secret_key)) {
			return ['success' => false, 'error' => 'Afterpay credentials not configured'];
		}

		$is_sandbox = (int)$this->config->get('payment_aafterpay_mode') === 0;
		$base_url = $is_sandbox
			? 'https://api-sandbox.secure-afterpay.com.au'
			: 'https://api.secure-afterpay.com.au';

		$url = $base_url . '/v1/payments/' . $afterpay_order_id . '/refund';

		$request_id = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			mt_rand(0, 0xffff), mt_rand(0, 0xffff),
			mt_rand(0, 0xffff), mt_rand(0, 0x0fff) | 0x4000,
			mt_rand(0, 0x3fff) | 0x8000, mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
		);

		$payload = [
			'requestId' => $request_id,
			'amount' => [
				'amount' => number_format($amount, 2, '.', ''),
				'currency' => $currency
			],
			'merchantReference' => $merchant_reference
		];

		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => json_encode($payload),
			CURLOPT_USERPWD => $merchant_id . ':' . $secret_key,
			CURLOPT_HTTPHEADER => [
				'Content-Type: application/json; charset=utf-8',
				'User-Agent: OpenCart-Afterpay-Refund/1.0'
			],
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_SSL_VERIFYPEER => 1,
			CURLOPT_TIMEOUT => 30
		]);

		$result = curl_exec($ch);
		$http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		if ($result === false) {
			return ['success' => false, 'error' => 'CURL Error: ' . $curl_error];
		}

		$response = json_decode($result, true);

		if ($http_code >= 200 && $http_code < 300) {
			return ['success' => true, 'response' => $response];
		}

		$error_msg = is_array($response) && isset($response['errorId'], $response['message'])
			? $response['message']
			: (is_array($response) && !empty($response['message']) ? $response['message'] : $result);
		return ['success' => false, 'error' => 'Afterpay API (' . $http_code . '): ' . $error_msg];
	}

	/**
	 * Update order's afterpay_refunded_amount and return new total refunded.
	 */
	public function addRefundedAmount(int $order_id, float $refund_amount): float {
		$order = $this->db->query("SELECT afterpay_refunded_amount FROM `" . DB_PREFIX . "order` WHERE order_id = " . (int)$order_id);
		if (!$order->num_rows) {
			return 0;
		}
		$new_total = (float)$order->row['afterpay_refunded_amount'] + $refund_amount;
		$this->db->query("UPDATE `" . DB_PREFIX . "order` SET afterpay_refunded_amount = " . (float)$new_total . " WHERE order_id = " . (int)$order_id);
		return $new_total;
	}
}
