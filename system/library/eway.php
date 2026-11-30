<?php
namespace Opencart\System\Library;

/**
 * eWAY Payment Gateway Library
 * Supports eWAY Rapid 3.1 API
 */
class Eway {
	/**
	 * @var string API Key
	 */
	private $api_key;

	/**
	 * @var string API Password
	 */
	private $api_password;

	/**
	 * @var bool Test mode
	 */
	private $test_mode;

	/**
	 * @var array API endpoints
	 */
	private $endpoint = [
		'production' => 'https://api.ewaypayments.com/',
		'sandbox' => 'https://api.sandbox.ewaypayments.com/'
	];

	/**
	 * @var array Last error
	 */
	private $error = [];

	/**
	 * Constructor
	 *
	 * @param string $api_key
	 * @param string $api_password
	 * @param bool $test_mode
	 */
	public function __construct(string $api_key, string $api_password, bool $test_mode = false) {
		$this->api_key = $api_key;
		$this->api_password = $api_password;
		$this->test_mode = $test_mode;
	}

	/**
	 * Get API endpoint
	 *
	 * @param string $type
	 * @return string
	 */
	private function getEndpoint(string $type = 'api'): string {
		$base = $this->test_mode ? $this->endpoint['sandbox'] : $this->endpoint['production'];

		if ($type == 'payment') {
			return $base . 'Payment.json';
		} elseif ($type == 'access') {
			return $base . 'AccessCodes.json';
		} elseif ($type == 'transaction') {
			return $base . 'Transaction/';
		}

		return $base;
	}

	/**
	 * Create Access Code for Transparent Redirect or IFrame
	 *
	 * @param array $payment_data
	 * @param string $redirect_url
	 * @param string $method (TransparentRedirect, ResponsiveShared)
	 * @return array|false
	 */
	public function createAccessCode(array $payment_data, string $redirect_url, string $method = 'TransparentRedirect') {
		$endpoint = $this->getEndpoint('api');

		$request_data = [
			'Payment' => [
				'TotalAmount' => (int)round($payment_data['amount'] * 100),
				'CurrencyCode' => $payment_data['currency'],
				'InvoiceNumber' => $payment_data['invoice_ref'] ?? '',
				'InvoiceDescription' => $payment_data['invoice_description'] ?? '',
				'InvoiceReference' => $payment_data['order_id'] ?? ''
			],
			'RedirectUrl' => $redirect_url,
			'Method' => $method,
			'TransactionType' => 'Purchase',
			'Customer' => [
				'Reference' => $payment_data['customer_ref'] ?? '',
				'Title' => '',
				'FirstName' => $payment_data['customer_firstname'] ?? '',
				'LastName' => $payment_data['customer_lastname'] ?? '',
				'CompanyName' => '',
				'JobDescription' => '',
				'Street1' => $payment_data['customer_address'] ?? '',
				'Street2' => '',
				'City' => $payment_data['customer_city'] ?? '',
				'State' => $payment_data['customer_state'] ?? '',
				'PostalCode' => $payment_data['customer_postcode'] ?? '',
				'Country' => $payment_data['customer_country'] ?? 'au',
				'Email' => $payment_data['customer_email'] ?? '',
				'Phone' => $payment_data['customer_phone'] ?? '',
				'Mobile' => '',
				'Comments' => '',
				'Fax' => '',
				'Url' => ''
			],
			'ShippingAddress' => [
				'ShippingMethod' => 'NextDay',
				'FirstName' => $payment_data['shipping_firstname'] ?? $payment_data['customer_firstname'] ?? '',
				'LastName' => $payment_data['shipping_lastname'] ?? $payment_data['customer_lastname'] ?? '',
				'Street1' => $payment_data['shipping_address'] ?? '',
				'Street2' => '',
				'City' => $payment_data['shipping_city'] ?? '',
				'State' => $payment_data['shipping_state'] ?? '',
				'PostalCode' => $payment_data['shipping_postcode'] ?? '',
				'Country' => $payment_data['shipping_country'] ?? 'au'
			],
			'Options' => [
				'Version' => '1.0',
				'StoreCard' => false
			],
			'DeviceID' => '',
			'PartnerID' => ''
		];

		$url = $endpoint . 'AccessCodes.json';

		$ch = curl_init($url);

		if ($ch === false) {
			$this->error = ['message' => 'Failed to initialize cURL'];
			return false;
		}

		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'Authorization: Basic ' . base64_encode($this->api_key . ':' . $this->api_password)
		]);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request_data));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
		curl_setopt($ch, CURLOPT_TIMEOUT, 30);

		$response = curl_exec($ch);
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		if ($curl_error) {
			$this->error = ['message' => 'cURL Error: ' . $curl_error];
			return false;
		}

		if ($http_code !== 200) {
			$this->error = ['message' => 'HTTP Error: ' . $http_code];
			return false;
		}

		$result = json_decode($response, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			$this->error = ['message' => 'Invalid JSON response'];
			return false;
		}

		return $result;
	}

	/**
	 * Get Access Code result
	 *
	 * @param string $access_code
	 * @return array|false
	 */
	public function getAccessCodeResult(string $access_code) {
		$endpoint = $this->getEndpoint('api');

		$url = $endpoint . 'AccessCode/' . $access_code;

		$ch = curl_init($url);

		if ($ch === false) {
			$this->error = ['message' => 'Failed to initialize cURL'];
			return false;
		}

		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Authorization: Basic ' . base64_encode($this->api_key . ':' . $this->api_password)
		]);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
		curl_setopt($ch, CURLOPT_TIMEOUT, 30);

		$response = curl_exec($ch);
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		if ($curl_error) {
			$this->error = ['message' => 'cURL Error: ' . $curl_error];
			return false;
		}

		if ($http_code !== 200) {
			$this->error = ['message' => 'HTTP Error: ' . $http_code];
			return false;
		}

		$result = json_decode($response, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			$this->error = ['message' => 'Invalid JSON response'];
			return false;
		}

		return $result;
	}

	/**
	 * Query transaction by InvoiceReference
	 *
	 * @param string $invoice_reference
	 * @return array|false
	 */
	public function queryInvoiceReference(string $invoice_reference) {
		$url = $this->getEndpoint('transaction') . 'InvoiceRef/' . rawurlencode($invoice_reference);

		$ch = curl_init($url);

		if ($ch === false) {
			$this->error = ['message' => 'Failed to initialize cURL'];
			return false;
		}

		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Authorization: Basic ' . base64_encode($this->api_key . ':' . $this->api_password)
		]);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
		curl_setopt($ch, CURLOPT_TIMEOUT, 30);

		$response = curl_exec($ch);
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		if ($curl_error) {
			$this->error = ['message' => 'cURL Error: ' . $curl_error];
			return false;
		}

		if ($http_code !== 200) {
			$decoded = is_string($response) ? json_decode($response, true) : null;
			if (is_array($decoded) && !empty($decoded['Errors'])) {
				$this->error = ['message' => (string)$decoded['Errors']];
			} else {
				$this->error = ['message' => 'HTTP Error: ' . $http_code];
			}
			return false;
		}

		$result = json_decode((string)$response, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			$this->error = ['message' => 'Invalid JSON response'];
			return false;
		}

		return $result;
	}

	/**
	 * Get Transparent Redirect URL
	 *
	 * @return string
	 */
	public function getTransparentRedirectUrl(): string {
		if ($this->test_mode) {
			return 'https://secure.sandbox.ewaypayments.com/AccessCode/Start';
		}
		return 'https://secure.ewaypayments.com/AccessCode/Start';
	}

	/**
	 * Get IFrame URL
	 *
	 * @return string
	 */
	public function getIframeUrl(): string {
		if ($this->test_mode) {
			return 'https://secure.sandbox.ewaypayments.com/AccessCode/Start';
		}
		return 'https://secure.ewaypayments.com/AccessCode/Start';
	}

	/**
	 * Process payment
	 *
	 * @param array $payment_data
	 * @return array|false
	 */
	public function processPayment(array $payment_data) {
		$endpoint = $this->getEndpoint();

		// Prepare request data for eWAY Rapid 3.1
		$request_data = [
			'Payment' => [
				'TotalAmount' => (int)round($payment_data['amount'] * 100), // Convert to cents
				'CurrencyCode' => $payment_data['currency'],
				'InvoiceNumber' => $payment_data['invoice_ref'],
				'InvoiceDescription' => $payment_data['invoice_description'],
				'InvoiceReference' => $payment_data['order_id']
			],
			'Customer' => [
				'CardName' => $payment_data['card_name'],
				'CardNumber' => $payment_data['card_number'],
				'CardExpiryMonth' => substr($payment_data['card_expiry'], 0, 2),
				'CardExpiryYear' => substr($payment_data['card_expiry'], -2),
				'CardStartMonth' => '',
				'CardStartYear' => '',
				'CardIssueNumber' => '',
				'CardCVV' => $payment_data['card_cvv'],
				'TokenCustomerID' => '',
				'Reference' => $payment_data['customer_ref'],
				'Title' => '',
				'FirstName' => $payment_data['customer_name'],
				'LastName' => '',
				'CompanyName' => '',
				'JobDescription' => '',
				'Street1' => '',
				'Street2' => '',
				'City' => '',
				'State' => '',
				'PostalCode' => '',
				'Country' => 'au',
				'Email' => $payment_data['customer_email'],
				'Phone' => $payment_data['customer_phone'],
				'Mobile' => '',
				'Comments' => '',
				'Fax' => '',
				'Url' => ''
			],
			'ShippingAddress' => [
				'ShippingMethod' => 'NextDay',
				'FirstName' => $payment_data['customer_name'],
				'LastName' => '',
				'Street1' => '',
				'Street2' => '',
				'City' => '',
				'State' => '',
				'PostalCode' => '',
				'Country' => 'au'
			],
			'SecuredCardData' => [],
			'Options' => [
				'Version' => '1.0',
				'StoreCard' => false
			],
			'DeviceID' => '',
			'PartnerID' => '',
			'Method' => 'ProcessPayment',
			'TransactionType' => 'Purchase'
		];

		$url = $endpoint . 'DirectPayment.json';

		$ch = curl_init($url);

		if ($ch === false) {
			$this->error = ['message' => 'Failed to initialize cURL'];
			return false;
		}

		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'Authorization: Basic ' . base64_encode($this->api_key . ':' . $this->api_password)
		]);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request_data));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
		curl_setopt($ch, CURLOPT_TIMEOUT, 30);

		$response = curl_exec($ch);
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		if ($curl_error) {
			$this->error = ['message' => 'cURL Error: ' . $curl_error];
			return false;
		}

		if ($http_code !== 200) {
			$this->error = ['message' => 'HTTP Error: ' . $http_code];
			return false;
		}

		$result = json_decode($response, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			$this->error = ['message' => 'Invalid JSON response'];
			return false;
		}

		return $result;
	}

	/**
	 * Get last error
	 *
	 * @return array
	 */
	public function getError(): array {
		return $this->error;
	}

	/**
	 * Validate card number
	 *
	 * @param string $card_number
	 * @return bool
	 */
	public function validateCardNumber(string $card_number): bool {
		// Remove spaces and dashes
		$card_number = preg_replace('/[\s-]/', '', $card_number);

		// Check length
		if (strlen($card_number) < 13 || strlen($card_number) > 19) {
			return false;
		}

		// Luhn algorithm
		$sum = 0;
		$alternate = false;

		for ($i = strlen($card_number) - 1; $i >= 0; $i--) {
			$digit = (int)$card_number[$i];

			if ($alternate) {
				$digit *= 2;

				if ($digit > 9) {
					$digit -= 9;
				}
			}

			$sum += $digit;
			$alternate = !$alternate;
		}

		return ($sum % 10 === 0);
	}

	/**
	 * Get card type from number
	 *
	 * @param string $card_number
	 * @return string
	 */
	public function getCardType(string $card_number): string {
		$card_number = preg_replace('/[\s-]/', '', $card_number);

		$patterns = [
			'visa' => '/^4/',
			'mastercard' => '/^5[1-5]/',
			'amex' => '/^3[47]/',
			'diners' => '/^3(?:0[0-5]|[68])/',
			'jcb' => '/^(?:2131|1800|35)/'
		];

		foreach ($patterns as $type => $pattern) {
			if (preg_match($pattern, $card_number)) {
				return $type;
			}
		}

		return 'unknown';
	}

	/**
	 * Validate expiry date
	 *
	 * @param string $month
	 * @param string $year
	 * @return bool
	 */
	public function validateExpiry(string $month, string $year): bool {
		$month = (int)$month;
		$year = (int)$year;

		if ($month < 1 || $month > 12) {
			return false;
		}

		$current_year = (int)date('y');
		$current_month = (int)date('n');

		if ($year < $current_year) {
			return false;
		}

		if ($year == $current_year && $month < $current_month) {
			return false;
		}

		return true;
	}

	/**
	 * Validate CVV
	 *
	 * @param string $cvv
	 * @return bool
	 */
	public function validateCVV(string $cvv): bool {
		return preg_match('/^[0-9]{3,4}$/', $cvv) === 1;
	}
}
