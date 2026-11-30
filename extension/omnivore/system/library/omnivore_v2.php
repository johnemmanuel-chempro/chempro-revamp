<?php
namespace Opencart\System\Library\Extension\Omnivore;

/**
 * Omnivore v2 HTTP API client (products, inventory, orders).
 *
 * Auth: X-OMNIVORE-CLIENT-ID, X-OMNIVORE-CLIENT-SECRET
 * Base: https://m2.omnivore.com.au/v2/retailer/{retailer}/...
 *
 * @see https://m2.omnivore.com.au — paths match curl examples (list/create/update/bulk).
 */
class OmnivoreV2 {
	/**
	 * Default host (no trailing slash, no /v2 — added per request).
	 */
	public const DEFAULT_BASE_URL = 'https://m2.omnivore.com.au';

	public const BULK_PRODUCTS_MAX = 100;

	public const BULK_INVENTORY_MAX = 100;

	/** cURL total request timeout (seconds). Product push with images may need longer than 30s. */
	public const DEFAULT_TIMEOUT = 120;

	private string $client_id;

	private string $client_secret;

	private string $base_url;

	private int $timeout;

	private bool $ssl_verify_peer;

	private bool $ssl_verify_host;

	/** @var array<string, mixed> */
	private array $error = [];

	/** Default retailer for {@see testCredentials()} only */
	private string $retailer_code;

	/** Unused; kept for constructor compatibility */
	private string $marketplace_code;

	/**
	 * Optional raw Cookie header value (e.g. JSESSIONID=... from Postman). Most API calls only need ID + SECRET.
	 */
	private string $session_cookie;

	public function __construct(
		string $client_id,
		string $client_secret,
		string $base_url = self::DEFAULT_BASE_URL,
		int $timeout = self::DEFAULT_TIMEOUT,
		bool $ssl_verify_peer = false,
		bool $ssl_verify_host = false,
		string $retailer_code = '',
		string $marketplace_code = '',
		string $session_cookie = ''
	) {
		$this->client_id = trim($client_id);
		$this->client_secret = trim($client_secret);
		$this->timeout = $timeout;
		$this->ssl_verify_peer = $ssl_verify_peer;
		$this->ssl_verify_host = $ssl_verify_host;
		$this->retailer_code = trim($retailer_code);
		$this->marketplace_code = trim($marketplace_code);
		$this->session_cookie = $this->normalizeCookieValue($session_cookie);

		$base_url = rtrim($base_url, '/');
		if (substr($base_url, -3) === '/v2') {
			$base_url = substr($base_url, 0, -3);
		}
		$this->base_url = rtrim($base_url, '/');
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getError(): array {
		return $this->error;
	}

	/**
	 * GET /v2/retailer/{retailer}/products/list
	 *
	 * Query examples: offset, max
	 *
	 * @param array<string, mixed> $query
	 * @return array<string, mixed>|false
	 */
	public function listProducts(string $retailerCode, array $query = []) {
		return $this->request(
			'GET',
			$this->retailerPath($retailerCode, '/products/list'),
			$this->normalizeQuery($query),
			null
		);
	}

	/**
	 * GET /v2/retailer/{retailer}/product/{id}
	 *
	 * @return array<string, mixed>|false
	 */
	public function getRetailerProduct(string $retailerCode, int $productId) {
		if ($productId < 1) {
			return false;
		}

		return $this->request(
			'GET',
			$this->retailerPath($retailerCode, '/product/' . $productId),
			[],
			null
		);
	}

	/**
	 * POST /v2/retailer/{retailer}/product/create
	 *
	 * @param array<string, mixed> $product JSON body (e.g. contents of product.json)
	 * @return array<string, mixed>|false
	 */
	public function createProduct(string $retailerCode, array $product) {
		return $this->request('POST', $this->retailerPath($retailerCode, '/product/create'), [], $product);
	}

	/**
	 * POST /v2/retailer/{retailer}/product/update
	 *
	 * @param array<string, mixed> $product JSON body
	 * @return array<string, mixed>|false
	 */
	public function updateProduct(string $retailerCode, array $product) {
		return $this->request('POST', $this->retailerPath($retailerCode, '/product/update'), [], $product);
	}

	/**
	 * POST /v2/retailer/{retailer}/products/bulkUpdate
	 *
	 * API accepts at most {@see BULK_PRODUCTS_MAX} products per request.
	 * Pass either a numeric list of product objects or `['products' => [...]]`.
	 *
	 * @param array<string, mixed> $body
	 * @return array<string, mixed>|false
	 */
	public function bulkUpdateProducts(string $retailerCode, array $body) {
		if (!$this->assertBulkProductCount($body, self::BULK_PRODUCTS_MAX)) {
			return false;
		}

		return $this->request('POST', $this->retailerPath($retailerCode, '/products/bulkUpdate'), [], $body);
	}

	/**
	 * POST /v2/retailer/{retailer}/inventory/bulkUpdate
	 *
	 * API accepts at most {@see BULK_INVENTORY_MAX} rows per request.
	 * Pass either a numeric list or `['inventory' => [...]]` / `['items' => [...]]` if your JSON uses that shape.
	 *
	 * @param array<string, mixed> $body
	 * @return array<string, mixed>|false
	 */
	public function bulkUpdateInventory(string $retailerCode, array $body) {
		if (!$this->assertBulkInventoryCount($body, self::BULK_INVENTORY_MAX)) {
			return false;
		}

		return $this->request('POST', $this->retailerPath($retailerCode, '/inventory/bulkUpdate'), [], $body);
	}

	/**
	 * GET /v2/retailer/{retailer}/orders/list
	 *
	 * Query examples: status (e.g. pending-shipped), offset, max
	 *
	 * @param array<string, mixed> $query
	 * @return array<string, mixed>|false
	 */
	public function listOrders(string $retailerCode, array $query = []) {
		return $this->request(
			'GET',
			$this->retailerPath($retailerCode, '/orders/list'),
			$this->normalizeQuery($query),
			null
		);
	}

	/**
	 * GET /v2/retailer/{retailer}/marketplace/{marketplace}/order/view?order_number=…
	 *
	 * Canonical order JSON for marketplace updates (preferred over list-cache payloads).
	 *
	 * @return array<string, mixed>|false
	 */
	public function viewMarketplaceOrder(string $retailerCode, string $marketplaceCode, string $orderNumber) {
		$r = trim($retailerCode);
		$m = trim($marketplaceCode);
		$on = trim($orderNumber);

		if ($r === '' || $m === '' || $on === '') {
			$this->error = ['message' => 'Retailer code, marketplace code, and order_number are required for order/view'];

			return false;
		}

		return $this->request(
			'GET',
			$this->retailerPath($r, '/marketplace/' . rawurlencode($m) . '/order/view'),
			['order_number' => $on],
			null
		);
	}

	/**
	 * POST /v2/retailer/{retailer}/marketplace/{marketplace}/order/update
	 *
	 * Body should match Omnivore docs: marketplace_code, order_number, status; optional retailer_order_*;
	 * for shipped add shipping.carrier and shipping.tracking_code (not the full order/view graph).
	 *
	 * @param array<string, mixed> $order JSON body for order/update
	 * @return array<string, mixed>|false
	 */
	public function updateMarketplaceOrder(string $retailerCode, string $marketplaceCode, array $order) {
		$r = trim($retailerCode);
		$m = trim($marketplaceCode);

		if ($r === '' || $m === '') {
			$this->error = ['message' => 'Retailer code and marketplace code are required for order/update'];

			return false;
		}

		return $this->request(
			'POST',
			$this->retailerPath($r, '/marketplace/' . rawurlencode($m) . '/order/update'),
			[],
			$order
		);
	}

	/**
	 * Low-level call: path must start with /v2 or it will be prefixed.
	 *
	 * @param array<string, mixed> $data GET query or POST JSON body
	 * @return array<string, mixed>|false
	 */
	public function sendRequest(string $endpoint, string $method, array $data = []) {
		$endpoint = '/' . ltrim($endpoint, '/');
		$method = strtoupper($method);

		if ($method === 'GET') {
			return $this->request('GET', $endpoint, $data, null);
		}

		if ($method === 'POST') {
			return $this->request('POST', $endpoint, [], $data);
		}

		$this->error = ['message' => 'Unsupported HTTP method: ' . $method];

		return false;
	}

	/**
	 * Admin connectivity check: GET /v2/retailer/{code}/products/list?offset=0&max=1
	 * (same as curl against m2 host; retailer from settings, or placeholder if empty).
	 *
	 * @return array{connected:bool,message:string,http_code?:int|null,details?:string}
	 */
	public function testCredentials(): array {
		$this->error = [];

		if ($this->client_id === '' || $this->client_secret === '') {
			return [
				'connected' => false,
				'message' => 'Client ID and Client Secret are required',
				'http_code' => null
			];
		}

		$segment = $this->retailer_code !== '' ? rawurlencode($this->retailer_code) : '__omnivore_ping__';
		$result = $this->request('GET', '/v2/retailer/' . $segment . '/products/list', ['offset' => 0, 'max' => 1], null);

		if ($result !== false) {
			return [
				'connected' => true,
				'message' => 'API OK',
				'http_code' => 200
			];
		}

		$err = $this->getError();
		$http_code = (int)($err['http_code'] ?? 0);
		$message = (string)($err['message'] ?? 'Unknown error');
		$details = $this->formatErrorResponseBody($err);

		if ($http_code === 401 || $http_code === 403) {
			return [
				'connected' => false,
				'message' => $message,
				'http_code' => $http_code,
				'details' => $details
			];
		}

		if ($http_code === 404 || $http_code === 422) {
			if ($this->retailer_code !== '') {
				return [
					'connected' => false,
					'message' => 'HTTP ' . $http_code . ': retailer code not found or not accessible',
					'http_code' => $http_code,
					'details' => $details
				];
			}

			return [
				'connected' => true,
				'message' => 'API reachable; set retailer code in settings if needed',
				'http_code' => $http_code,
				'details' => $details
			];
		}

		return [
			'connected' => false,
			'message' => $message,
			'http_code' => $http_code ?: null,
			'details' => $details
		];
	}

	/**
	 * Strip leading "Cookie:" if pasted from browser/Postman; trim whitespace.
	 */
	private function normalizeCookieValue(string $raw): string {
		$raw = trim($raw);

		if ($raw === '') {
			return '';
		}

		if (stripos($raw, 'Cookie:') === 0) {
			$raw = trim(substr($raw, strlen('Cookie:')));
		}

		return $raw;
	}

	private function retailerPath(string $retailerCode, string $suffix): string {
		$code = trim($retailerCode);

		return '/v2/retailer/' . rawurlencode($code) . $suffix;
	}

	/**
	 * @param array<string, mixed> $query
	 * @return array<string, mixed>
	 */
	private function normalizeQuery(array $query): array {
		foreach ($query as $k => $v) {
			if (is_bool($v)) {
				$query[$k] = $v ? 'true' : 'false';
			}
		}

		return $query;
	}

	private function buildUrl(string $path): string {
		$path = '/' . ltrim($path, '/');

		if (strpos($path, '/v2/') !== 0 && $path !== '/v2') {
			$path = '/v2' . $path;
		}

		return $this->base_url . $path;
	}

	/**
	 * @param array<string, mixed>|null $query
	 * @param array<string, mixed>|null $body
	 * @return array<string, mixed>|false
	 */
	private function request(string $method, string $path, ?array $query, ?array $body) {
		$this->error = [];
		$method = strtoupper($method);

		$url = $this->buildUrl($path);
		$query = $query ?? [];

		if ($query !== []) {
			$query = $this->normalizeQuery($query);
			$url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
		}

		$ch = curl_init($url);

		if ($ch === false) {
			$this->error = ['message' => 'Failed to initialize cURL'];

			return false;
		}

		$headers = [
			'Accept: application/json',
			'User-Agent: OpenCart-OmnivoreV2/1.0 (+https://www.opencart.com/)',
			'X-OMNIVORE-CLIENT-ID: ' . $this->client_id,
			'X-OMNIVORE-CLIENT-SECRET: ' . $this->client_secret
		];

		if ($this->session_cookie !== '') {
			$headers[] = 'Cookie: ' . $this->session_cookie;
		}

		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_ENCODING, '');
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
		curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(10, $this->timeout));
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->ssl_verify_peer ? 1 : 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->ssl_verify_host ? 2 : 0);

		if ($method === 'POST') {
			$headers[] = 'Content-Type: application/json';
			$payload = $body ?? new \stdClass();
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
		} elseif ($method === 'GET') {
			curl_setopt($ch, CURLOPT_HTTPGET, true);
		} else {
			curl_close($ch);
			$this->error = ['message' => 'Unsupported HTTP method: ' . $method];

			return false;
		}

		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

		$response = curl_exec($ch);
		$http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_errno = curl_errno($ch);
		$curl_error = curl_error($ch);
		curl_close($ch);

		if ($curl_errno !== 0) {
			$this->error = [
				'message' => 'cURL Error: ' . $curl_error,
				'curl_errno' => $curl_errno,
				'http_code' => $http_code
			];

			return false;
		}

		$response_str = (string)$response;
		$decoded = json_decode($response_str, true);
		$json_ok = json_last_error() === JSON_ERROR_NONE;

		if (!$json_ok) {
			$raw_preview = $this->truncateRawResponse($response_str);

			if ($http_code >= 200 && $http_code < 300) {
				$this->error = [
					'message' => 'Invalid JSON response (HTTP ' . $http_code . ')',
					'http_code' => $http_code,
					'raw_response' => $raw_preview
				];
			} elseif ($http_code >= 500) {
				$this->error = [
					'message' => 'HTTP ' . $http_code . ': server error — body was not JSON',
					'http_code' => $http_code,
					'raw_response' => $raw_preview
				];
			} else {
				$this->error = [
					'message' => 'HTTP ' . $http_code . ': response was not valid JSON',
					'http_code' => $http_code,
					'raw_response' => $raw_preview
				];
			}

			return false;
		}

		$api_message = $this->apiErrorMessageFromBody(is_array($decoded) ? $decoded : null);

		if ($http_code < 200 || $http_code >= 300) {
			$msg = 'HTTP Error: ' . $http_code;

			if ($api_message !== null) {
				$msg = $api_message . ' (HTTP ' . $http_code . ')';
			}

			$this->error = [
				'message' => $msg,
				'http_code' => $http_code,
				'response' => $decoded
			];

			return false;
		}

		if ($api_message !== null) {
			$this->error = [
				'message' => $api_message,
				'http_code' => $http_code,
				'response' => $decoded
			];

			return false;
		}

		return $decoded;
	}

	/**
	 * @param array<mixed>|null $decoded
	 */
	private function apiErrorMessageFromBody(?array $decoded): ?string {
		if ($decoded === null) {
			return null;
		}

		if (isset($decoded['error']) && is_string($decoded['error']) && trim($decoded['error']) !== '') {
			return trim($decoded['error']);
		}

		if (isset($decoded['message']) && is_string($decoded['message']) && trim($decoded['message']) !== '') {
			return trim($decoded['message']);
		}

		return null;
	}

	private function truncateRawResponse(string $body): string {
		$body = trim($body);

		if ($body === '') {
			return '(empty response body)';
		}

		$max = 6000;

		if (strlen($body) > $max) {
			return substr($body, 0, $max) . "\n\n… (truncated)";
		}

		return $body;
	}

	/**
	 * @param array<string, mixed> $err
	 */
	private function formatErrorResponseBody(array $err): ?string {
		if (isset($err['raw_response']) && is_string($err['raw_response']) && $err['raw_response'] !== '') {
			return $err['raw_response'];
		}

		if (isset($err['response']) && is_array($err['response'])) {
			$json = json_encode($err['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

			return $json !== false ? $json : null;
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $body
	 */
	private function assertBulkProductCount(array $body, int $max): bool {
		$n = $this->countBulkItems($body, 'products');

		if ($n > $max) {
			$this->error = ['message' => 'Bulk product update accepts at most ' . $max . ' products per request.'];

			return false;
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $body
	 */
	private function assertBulkInventoryCount(array $body, int $max): bool {
		$n = $this->countBulkItems($body, 'inventory');

		if ($n === 0) {
			$n = $this->countBulkItems($body, 'items');
		}

		if ($n > $max) {
			$this->error = ['message' => 'Bulk inventory update accepts at most ' . $max . ' rows per request.'];

			return false;
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $body
	 */
	private function countBulkItems(array $body, string $key): int {
		if (isset($body[$key]) && is_array($body[$key])) {
			return count($body[$key]);
		}

		if ($this->isSequentialArray($body)) {
			return count($body);
		}

		return 0;
	}

	/**
	 * True if array keys are 0..n-1 in order (numeric list).
	 */
	private function isSequentialArray(array $a): bool {
		$expected = 0;

		foreach (array_keys($a) as $k) {
			if ($k !== $expected++) {
				return false;
			}
		}

		return true;
	}
}
