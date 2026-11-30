<?php
namespace Opencart\Catalog\Controller\Extension\Omnivore\Catalog;

/**
 * ORDER_CREATED webhook receiver (Omnivore pushes new marketplace orders to this URL).
 *
 * @see https://support.omnivore.com.au/support/solutions/articles/17000150712-webhooks
 *
 * Route: index.php?route=extension/omnivore/catalog/webhook.orderCreated
 */
class Webhook extends \Opencart\System\Engine\Controller {
	private const HEADER_HMAC = 'HTTP_X_OMNIVORE_HMAC_SHA256';

	public function orderCreated(): void {
		$log = new \Opencart\System\Library\Log('omnivore_webhook.log');

		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			$this->response->addHeader('HTTP/1.1 405 Method Not Allowed');
			$this->response->setOutput(json_encode(['ok' => false, 'error' => 'method_not_allowed']));

			return;
		}

		$raw = file_get_contents('php://input');
		if ($raw === false) {
			$raw = '';
		}

		if ($raw === '') {
			$this->response->addHeader('HTTP/1.1 400 Bad Request');
			$this->response->setOutput(json_encode(['ok' => false, 'error' => 'empty_body']));
			$log->write('Omnivore webhook: empty body.');

			return;
		}

		$secret = trim((string)$this->config->get('module_omnivore_api_connector_webhook_secret'));
		$hmac_header = isset($_SERVER[self::HEADER_HMAC]) ? trim((string)$_SERVER[self::HEADER_HMAC]) : '';

		if ($secret !== '') {
			if ($hmac_header === '') {
				$this->response->addHeader('HTTP/1.1 401 Unauthorized');
				$this->response->setOutput(json_encode(['ok' => false, 'error' => 'missing_hmac']));
				$log->write('Omnivore webhook: HMAC header missing but secret is configured.');

				return;
			}

			$expected = base64_encode(hash_hmac('sha256', $raw, $secret, true));
			if (!hash_equals($expected, $hmac_header)) {
				$this->response->addHeader('HTTP/1.1 401 Unauthorized');
				$this->response->setOutput(json_encode(['ok' => false, 'error' => 'invalid_hmac']));
				$log->write('Omnivore webhook: HMAC verification failed.');

				return;
			}
		}

		$payload = json_decode($raw, true);
		if (!is_array($payload)) {
			$this->response->addHeader('HTTP/1.1 400 Bad Request');
			$this->response->setOutput(json_encode(['ok' => false, 'error' => 'invalid_json']));
			$log->write('Omnivore webhook: JSON decode error: ' . json_last_error_msg());

			return;
		}

		$event = (string)($payload['event_type'] ?? '');
		if ($event !== 'ORDER_CREATED') {
			$this->response->addHeader('HTTP/1.1 400 Bad Request');
			$this->response->setOutput(json_encode(['ok' => false, 'error' => 'unsupported_event_type']));
			$log->write('Omnivore webhook: unsupported event_type: ' . $event);

			return;
		}

		$order = $payload['order'] ?? null;
		if (!is_array($order)) {
			$this->response->addHeader('HTTP/1.1 400 Bad Request');
			$this->response->setOutput(json_encode(['ok' => false, 'error' => 'missing_order']));
			$log->write('Omnivore webhook: missing order object.');

			return;
		}

		$expected_retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		$payload_retailer = trim((string)($order['retailer_code'] ?? ''));

		if ($expected_retailer === '' || $payload_retailer === '') {
			$this->response->addHeader('HTTP/1.1 403 Forbidden');
			$this->response->setOutput(json_encode(['ok' => false, 'error' => 'retailer_not_configured']));
			$log->write('Omnivore webhook: retailer_code empty (config or payload).');

			return;
		}

		if (!hash_equals($expected_retailer, $payload_retailer)) {
			$this->response->addHeader('HTTP/1.1 403 Forbidden');
			$this->response->setOutput(json_encode(['ok' => false, 'error' => 'retailer_mismatch']));
			$log->write('Omnivore webhook: retailer_code mismatch. Expected ' . $expected_retailer . ', got ' . $payload_retailer);

			return;
		}

		try {
			$this->load->model('extension/omnivore/sale/api_order');
			$this->model_extension_omnivore_sale_api_order->ensureTable();
			$this->model_extension_omnivore_sale_api_order->backfillInventoryDeductionFromExistingOrders();

			$oid = (int)($order['id'] ?? 0);
			$existing = $oid > 0
				? $this->model_extension_omnivore_sale_api_order->getExistingOmnivoreOrderIdsForRetailer($expected_retailer, [$oid])
				: [];

			if (!$this->model_extension_omnivore_sale_api_order->upsertFromApiOrder($expected_retailer, $order)) {
				$this->response->addHeader('HTTP/1.1 400 Bad Request');
				$this->response->setOutput(json_encode(['ok' => false, 'error' => 'order_not_persisted']));
				$log->write('Omnivore webhook: upsertFromApiOrder returned false.');

				return;
			}

			if ($oid > 0 && !isset($existing[$oid])) {
				$inv = $this->model_extension_omnivore_sale_api_order->subtractLocalInventoryForNewOrder($expected_retailer, $order);
				if (!empty($inv['updated'])) {
					$log->write('Omnivore webhook: reduced local inventory for ' . (int)$inv['updated'] . ' line(s) on order ' . $oid . '.');
				}
			}
		} catch (\Throwable $e) {
			$log->write('Omnivore webhook exception: ' . $e->getMessage());
			$this->response->addHeader('HTTP/1.1 500 Internal Server Error');
			$this->response->setOutput(json_encode(['ok' => false, 'error' => 'server_error']));

			return;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode(['ok' => true]));
	}
}
