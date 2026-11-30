<?php
namespace Opencart\Catalog\Model\Account;
/**
 * Class OrderOld
 *
 * Can be called using $this->load->model('account/order_old');
 *
 * @package Opencart\Catalog\Model\Account
 */
class OrderOld extends \Opencart\System\Engine\Model {
	protected array $orders_cache = [];
	protected string $api_token = '';

	public function getTotalOrders(int $customer_id): int {
		return count($this->getAllOrders($customer_id));
	}

	public function getOrders(int $customer_id, int $start = 0, int $limit = 10): array {
		$orders = $this->getAllOrders($customer_id);

		if ($start < 0) {
			$start = 0;
		}

		if ($limit < 1) {
			$limit = 10;
		}

		return array_slice($orders, $start, $limit);
	}

	public function getOrder(int $customer_id, int $order_id): array {
		foreach ($this->getAllOrders($customer_id) as $order) {
			if ((int)$order['order_id'] === $order_id) {
				return $order;
			}
		}

		return [];
	}

	protected function getAllOrders(int $customer_id): array {
		if (isset($this->orders_cache[$customer_id])) {
			return $this->orders_cache[$customer_id];
		}

		$config = $this->getApiConfig();

		if (
			$config['url'] === '' ||
			$config['login_url'] === '' ||
			$config['username'] === '' ||
			$config['key'] === '' ||
			$customer_id < 1
		) {
			$this->orders_cache[$customer_id] = [];
			return [];
		}

		$api_token = $this->fetchApiToken($config);

		if ($api_token === '') {
			$this->orders_cache[$customer_id] = [];
			return [];
		}

		$page = 1;
		$limit = 100;
		$total_orders = 0;
		$normalized = [];

		do {
			$response = $this->requestApi($config['url'], [
				'key'   		=> $api_token,
				'customer_id' 	=> $customer_id,
				'page'        => $page,
				'limit'       => $limit
			]);

			if (!$response['success']) {
				break;
			}

			$total_orders = (int)$response['total_orders'];
			$orders = is_array($response['orders']) ? $response['orders'] : [];

			if (!$orders) {
				break;
			}

			foreach ($orders as $order) {
				if (!is_array($order) || $this->isPendingOrder($order)) {
					continue;
				}

				$normalized[] = $this->normalizeOrder($order);
			}

			$page++;

			// Safety cap if API pagination is broken.
			if ($page > 1000) {
				break;
			}
		} while (count($normalized) < $total_orders);

		usort($normalized, function(array $a, array $b): int {
			$a_time = strtotime((string)$a['date_added']) ?: 0;
			$b_time = strtotime((string)$b['date_added']) ?: 0;

			if ($a_time === $b_time) {
				return (int)$b['order_id'] <=> (int)$a['order_id'];
			}

			return $b_time <=> $a_time;
		});

		$this->orders_cache[$customer_id] = $normalized;

		return $this->orders_cache[$customer_id];
	}

	protected function normalizeOrder(array $order): array {
		$products = [];

		foreach ((array)($order['products'] ?? []) as $product) {
			if (!is_array($product)) {
				continue;
			}

			$products[] = [
				'order_product_id' => (int)($product['order_product_id'] ?? 0),
				'product_id'       => (int)($product['product_id'] ?? 0),
				'name'             => (string)($product['name'] ?? ''),
				'model'            => (string)($product['model'] ?? ''),
				'quantity'         => (int)($product['quantity'] ?? 0),
				'price'            => (float)($product['price'] ?? 0),
				'total'            => (float)($product['total'] ?? 0)
			];
		}

		$order_totals = [];

		foreach ((array)($order['order_totals'] ?? []) as $total) {
			if (!is_array($total)) {
				continue;
			}

			$order_totals[] = [
				'title'     => (string)($total['title'] ?? ''),
				'value'     => (float)($total['value'] ?? 0),
				'sort_order'=> (int)($total['sort_order'] ?? 0)
			];
		}

		usort($order_totals, fn(array $a, array $b): int => (int)$a['sort_order'] <=> (int)$b['sort_order']);

		return [
			'order_id'         => (int)($order['order_id'] ?? 0),
			'invoice_no'       => (string)($order['invoice_no'] ?? ''),
			'date_added'       => (string)($order['date_added'] ?? ''),
			'order_status_id'  => (int)($order['order_status_id'] ?? 0),
			'order_status'     => (string)($order['status'] ?? ''),
			'total'            => (float)($order['total'] ?? 0),
			'currency_code'    => (string)($order['currency_code'] ?? ''),
			'currency_value'   => (float)($order['currency_value'] ?? 1),
			'payment_method'   => (string)($order['payment_method'] ?? ''),
			'shipping_method'  => (string)($order['shipping_method'] ?? ''),
			'payment_address'  => (string)($order['payment_address'] ?? ''),
			'shipping_address' => (string)($order['shipping_address'] ?? ''),
			'comment'          => (string)($order['comment'] ?? ''),
			'products'         => $products,
			'product_total'    => $this->getProductTotal($products),
			'order_totals'     => $order_totals
		];
	}

	protected function getProductTotal(array $products): int {
		$total = 0;

		foreach ($products as $product) {
			$total += (int)($product['quantity'] ?? 0);
		}

		return $total;
	}

	protected function isPendingOrder(array $order): bool {
		if ((int)($order['order_status_id'] ?? 0) === 1) {
			return true;
		}

		$status = strtolower(trim((string)($order['status'] ?? '')));

		return $status === 'pending';
	}

	protected function requestApi(string $base_url, array $params): array {
		$curl = curl_init($base_url);

		if ($curl === false) {
			return ['success' => false, 'orders' => [], 'total_orders' => 0];
		}

		curl_setopt_array($curl, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => http_build_query($params),
			CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_TIMEOUT        => 20,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_SSL_VERIFYPEER => false
		]);

		$response = curl_exec($curl);
		$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);

		curl_close($curl);

		if ($response === false || ($status !== 200 && $status !== 0)) {
			return ['success' => false, 'orders' => [], 'total_orders' => 0];
		}

		$decoded = json_decode((string)$response, true);

		if (!is_array($decoded) || empty($decoded['success'])) {
			return ['success' => false, 'orders' => [], 'total_orders' => 0];
		}

		return [
			'success'      => true,
			'orders'       => is_array($decoded['orders'] ?? null) ? $decoded['orders'] : [],
			'total_orders' => (int)($decoded['total_orders'] ?? 0)
		];
	}

	protected function fetchApiToken(array $config): string {
		if ($this->api_token !== '') {
			return $this->api_token;
		}

		$curl = curl_init($config['login_url']);

		if ($curl === false) {
			return '';
		}

		curl_setopt_array($curl, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => http_build_query([
				'username' => $config['username'],
				'key'      => $config['key']
			]),
			CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_TIMEOUT        => 20,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_SSL_VERIFYPEER => false
		]);

		$response = curl_exec($curl);
		$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);

		curl_close($curl);

		if ($response === false || ($status !== 200 && $status !== 0)) {
			return '';
		}

		$decoded = json_decode((string)$response, true);

		if (!is_array($decoded) || empty($decoded['api_token'])) {
			return '';
		}

		$this->api_token = (string)$decoded['api_token'];

		return $this->api_token;
	}

	protected function getApiConfig(): array {
		$url = defined('OLD_ORDER_API_URL') ? (string)constant('OLD_ORDER_API_URL') : '';
		$login_url = defined('OLD_ORDER_API_LOGIN_URL') ? (string)constant('OLD_ORDER_API_LOGIN_URL') : '';
		$username = defined('OLD_ORDER_API_USERNAME') ? (string)constant('OLD_ORDER_API_USERNAME') : '';
		$key = defined('OLD_ORDER_API_KEY') ? (string)constant('OLD_ORDER_API_KEY') : '';

		if ($url === '') {
			$url = (string)($this->config->get('old_orders_api_url') ?? '');
		}

		if ($login_url === '') {
			$login_url = (string)($this->config->get('old_orders_api_login_url') ?? '');
		}

		if ($username === '') {
			$username = (string)($this->config->get('old_orders_api_username') ?? '');
		}

		if ($key === '') {
			$key = (string)($this->config->get('old_orders_api_key') ?? '');
		}

		// Legacy aliases in case settings were stored under different names.
		if ($url === '') {
			$url = (string)($this->config->get('legacy_orders_api_url') ?? '');
		}

		if ($login_url === '') {
			$login_url = (string)($this->config->get('legacy_orders_api_login_url') ?? '');
		}

		if ($username === '') {
			$username = (string)($this->config->get('legacy_orders_api_username') ?? '');
		}

		if ($key === '') {
			$key = (string)($this->config->get('legacy_orders_api_key') ?? '');
		}

		if ($login_url === '' && $url !== '') {
			$login_url = preg_replace('/route=api\/customerorderhistory/i', 'route=api/login', $url) ?? '';
		}

		return [
			'url'       => trim($url),
			'login_url' => trim($login_url),
			'username'  => trim($username),
			'key'       => trim($key)
		];
	}
}
