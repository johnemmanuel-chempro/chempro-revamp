<?php
namespace Opencart\Catalog\Controller\Extension\Omnivore\Catalog;

class Shippit extends \Opencart\System\Engine\Controller {
	/**
	 * Shippit webhook for Omnivore orders stored in oc_omnivore_api_order only (no OpenCart checkout order).
	 * Route: index.php?route=extension/omnivore/catalog/shippit.shippit_webhook
	 * Also invoked from: index.php?route=webhook/shippit.shippit_webhook (unified URL — Omnivore first, then OpenCart)
	 * Test:  index.php?route=extension/omnivore/catalog/shippit.test_webhook&order_number=744-2697991-4963624&reset=1
	 *
	 * Mirrors catalog/controller/webhook/shippit.php status handling; matched by marketplace order_number /
	 * alt_order_number (or legacy OV-{omnivore_order_id}). Skips are written to webhook_shippit_omnivore.log.
	 */
	public function shippit_webhook(): void {
		if ($_SERVER['REQUEST_METHOD'] != 'POST') {
			return;
		}

		$log = new \Opencart\System\Library\Log('webhook_shippit_omnivore.log');

		try {
			$info = json_decode(html_entity_decode(file_get_contents('php://input')), true);

			if (!is_array($info)) {
				$this->logWebhookSkip($log, $this->extractWebhookOrderRefForLog($info), 'invalid or empty JSON body');

				return;
			}

			if (!$this->handleShippitWebhookPayload($info)) {
				$this->logWebhookSkip($log, $this->extractWebhookOrderRefForLog($info), 'no matching omnivore_api_order row (direct omnivore webhook URL)');
			}
		} catch (\Throwable $e) {
			$log->write('Omnivore webhook error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
		}
	}

	/**
	 * Process a parsed Shippit webhook for Omnivore marketplace orders.
	 * Called from extension/omnivore/catalog/shippit.shippit_webhook and catalog webhook/shippit.shippit_webhook.
	 *
	 * @param array<string, mixed> $info
	 *
	 * @return bool True when retailer ref matched oc_omnivore_api_order (handled here); false to fall through to OpenCart checkout webhook.
	 */
	public function handleShippitWebhookPayload(array $info): bool {
		if (!$this->matchesOmnivoreShippitRef($info)) {
			return false;
		}

		$log = new \Opencart\System\Library\Log('webhook_shippit_omnivore.log');

		try {
			$this->processShippitWebhookPayload($info, $log);
		} catch (\Throwable $e) {
			$log->write('Omnivore webhook error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $info
	 */
	private function matchesOmnivoreShippitRef(array $info): bool {
		if (!(int)$this->config->get('module_omnivore_api_connector_status')) {
			return false;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			return false;
		}

		$raw_retailer_order = trim((string)($info['retailer_order_number'] ?? ''));
		$raw_retailer_invoice = trim((string)($info['retailer_invoice'] ?? ''));

		$retailer_order_number = $this->normalizeShippitOrderRef($raw_retailer_order);

		if ($retailer_order_number === '') {
			$retailer_order_number = $this->normalizeShippitOrderRef($raw_retailer_invoice);
		}

		if ($retailer_order_number === '') {
			return false;
		}

		return $this->getOmnivoreCacheRowForShippitRef($retailer, $retailer_order_number) !== [];
	}

	/**
	 * Manual Shippit webhook test for Omnivore orders (same path as live webhook).
	 * URL: index.php?route=extension/omnivore/catalog/shippit.test_webhook&order_number=744-2697991-4963624
	 *
	 * Optional query params:
	 * - order_number  Marketplace order ref (default 744-2697991-4963624)
	 * - reset=1       Reset local status to processed so ready_for_pickup can run again
	 * - status        Comma-separated status_history entries (default order_placed,in_transit,ready_for_pickup)
	 * - courier_name  Default Australia Post
	 * - courier_job_id / tracking_number  Auto-generated when omitted
	 * - skip_email=1  Skip Pro Email send (faster local testing)
	 */
	public function test_webhook(): void {
		$this->response->addHeader('Content-Type: text/plain; charset=utf-8');

		$order_number = $this->normalizeShippitOrderRef(
			trim((string)($this->request->get['order_number'] ?? '744-2697991-4963624'))
		);

		if ($order_number === '') {
			$this->response->setOutput('order_number is required.');

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		$om_row = $this->getOmnivoreCacheRowForShippitRef($retailer, $order_number);

		if ($om_row === []) {
			$this->response->setOutput('Omnivore order not found for order_number=' . $order_number);

			return;
		}

		$lines = [];
		$lines[] = 'Omnivore Shippit webhook test';
		$lines[] = 'order_number=' . $order_number;
		$lines[] = 'omnivore_order_id=' . (int)($om_row['omnivore_order_id'] ?? 0);
		$lines[] = 'status before=' . (string)($om_row['status'] ?? '');

		if (!empty($this->request->get['reset'])) {
			$this->resetOmnivoreOrderStatusForWebhookTest($retailer, $om_row, 'processed');
			$om_row['status'] = 'processed';
			$lines[] = 'reset=1: local status set to processed';
		}

		$status_csv = trim((string)($this->request->get['status'] ?? 'order_placed,in_transit,ready_for_pickup'));
		$statuses = array_values(array_filter(array_map('trim', explode(',', $status_csv))));

		if ($statuses === []) {
			$statuses = ['ready_for_pickup'];
		}

		$status_history = [];
		$offset = count($statuses);

		foreach ($statuses as $i => $status) {
			$status_history[] = [
				'status'    => $status,
				'timestamp' => date('c', strtotime('-' . ($offset - $i) . ' days')),
			];
		}

		$suffix = date('YmdHis');
		$info = [
			'retailer_order_number' => $order_number,
			'courier_name'          => trim((string)($this->request->get['courier_name'] ?? 'Australia Post')),
			'courier_job_id'        => trim((string)($this->request->get['courier_job_id'] ?? 'TEST-WEBHOOK-' . $suffix)),
			'tracking_number'       => trim((string)($this->request->get['tracking_number'] ?? 'PP3TEST' . substr($suffix, -6))),
			'status_history'        => $status_history,
		];

		$lines[] = '';
		$lines[] = 'Payload:';
		$lines[] = json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

		$log_file = DIR_LOGS . 'webhook_shippit_omnivore.log';
		$log_offset = is_file($log_file) ? filesize($log_file) : 0;

		$log = new \Opencart\System\Library\Log('webhook_shippit_omnivore.log');

		$prev_mail_engine = $this->config->get('config_mail_engine');
		if (!empty($this->request->get['skip_email'])) {
			$this->config->set('config_mail_engine', '');
			$lines[] = 'skip_email=1: Pro Email send disabled for this test run';
		}

		try {
			$this->processShippitWebhookPayload($info, $log);
		} catch (\Throwable $e) {
			$log->write('Omnivore webhook error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
			$lines[] = '';
			$lines[] = 'ERROR: ' . $e->getMessage();
		}

		if (!empty($this->request->get['skip_email'])) {
			$this->config->set('config_mail_engine', $prev_mail_engine);
		}

		$om_row_after = $this->getOmnivoreCacheRowForShippitRef($retailer, $order_number);
		$lines[] = '';
		$lines[] = 'status after=' . (string)($om_row_after['status'] ?? '');

		if (is_file($log_file) && filesize($log_file) > $log_offset) {
			$lines[] = '';
			$lines[] = 'Log tail (webhook_shippit_omnivore.log):';
			$handle = fopen($log_file, 'rb');
			if ($handle) {
				fseek($handle, $log_offset);
				$lines[] = trim((string)stream_get_contents($handle));
				fclose($handle);
			}
		}

		$lines[] = '';
		$lines[] = 'Done. Re-run with &reset=1 to test ready_for_pickup again on an already-shipped order.';

		$this->response->setOutput(implode("\n", $lines));
	}

	/**
	 * @param array<string, mixed> $info
	 */
	private function processShippitWebhookPayload(array $info, \Opencart\System\Library\Log $log): void {
		$environment = $this->config->get('shipping_shippit_environment');
		if ($environment) {
			$envi_tracking = 'https://app.shippit.com/tracking/';
		} else {
			$envi_tracking = 'https://app.staging.shippit.com/tracking/';
		}

		$raw_retailer_order = trim((string)($info['retailer_order_number'] ?? ''));
		$raw_retailer_invoice = trim((string)($info['retailer_invoice'] ?? ''));

		$retailer_order_number = $this->normalizeShippitOrderRef($raw_retailer_order);

		if ($retailer_order_number === '') {
			$retailer_order_number = $this->normalizeShippitOrderRef($raw_retailer_invoice);
		}

		if ($retailer_order_number === '') {
			$this->logWebhookSkip($log, '(none)', 'missing retailer_order_number and retailer_invoice', [
				'retailer_order_number' => $raw_retailer_order,
				'retailer_invoice'      => $raw_retailer_invoice,
			]);

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$this->logWebhookSkip($log, $retailer_order_number, 'module_omnivore_api_connector_retailer_code is not configured');

			return;
		}

		$om_row = $this->getOmnivoreCacheRowForShippitRef($retailer, $retailer_order_number);

		if ($om_row === []) {
			$this->logWebhookSkip($log, $retailer_order_number, 'no matching omnivore_api_order row', [
				'retailer_code'              => $retailer,
				'raw_retailer_order_number'  => $raw_retailer_order,
				'raw_retailer_invoice'       => $raw_retailer_invoice,
				'normalized_ref'             => $retailer_order_number,
			]);

			return;
		}

		$log->write('Omnivore Webhook Update: ' . print_r($info, 1));
		$log->write('Omnivore retailer order number (Shippit ref): ' . $retailer_order_number);
		$log->write('Matched omnivore_order_id=' . (int)($om_row['omnivore_order_id'] ?? 0) . ' order_number=' . (string)($om_row['order_number'] ?? ''));

		$payload = $this->decodeOmnivoreOrderPayload($om_row);
		$cust = $this->extractShippitCustomerFromOmnivore($payload, $om_row);
		$iscompleted = false;
		$comment = '';
		$status_history = (array)($info['status_history'] ?? []);

		if ($status_history === []) {
			$this->logWebhookSkip($log, $retailer_order_number, 'status_history is empty', [
				'omnivore_order_id' => (int)($om_row['omnivore_order_id'] ?? 0),
				'local_status'      => (string)($om_row['status'] ?? ''),
			]);
		}

		$latest_del_stats = array_reverse($status_history, true);

		foreach ($latest_del_stats as $status) {
			$status_text = str_replace('_', ' ', (string)($status['status'] ?? ''));
			$comment = 'Shippit Delivery Status: ' . strtoupper($status_text) . PHP_EOL;

			if ((string)($status['status'] ?? '') === 'ready_for_pickup') {
				if ($this->isOmnivoreOrderAlreadyShipped($om_row)) {
					$this->logWebhookSkip($log, $retailer_order_number, 'ready_for_pickup ignored: order already shipped', [
						'omnivore_order_id' => (int)($om_row['omnivore_order_id'] ?? 0),
						'local_status'      => (string)($om_row['status'] ?? ''),
					]);
				} else {
					$marketplace = trim((string)($om_row['marketplace_code'] ?? ''));

					if ($this->marketplaceIsAmazon($marketplace)) {
						$queue_state = $this->queueAmazonShipmentFromReadyForPickup($om_row, $retailer, $marketplace, $info, $cust, $comment, $log);

						if ($queue_state !== 'failed') {
							$iscompleted = true;
						}
					} else {
					$log->write('Omnivore Webhook ready_for_pickup: pushing shipped status to Omnivore API.');

					$shipped_pushed = $this->pushOmnivoreShippedFromShippitWebhook($om_row, $retailer, $info, $log);

					if ($shipped_pushed) {
						$iscompleted = true;
						$om_row['status'] = 'shipped';

						if ($cust['email'] !== '') {
							$tracking_https = $envi_tracking . (string)($info['tracking_number'] ?? '');

							if ($this->config->get('config_mail_engine')) {
								try {
									$mail_option = [
										'parameter'     => $this->config->get('config_mail_parameter'),
										'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
										'smtp_username' => $this->config->get('config_mail_smtp_username'),
										'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
										'smtp_port'     => $this->config->get('config_mail_smtp_port'),
										'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout'),
									];

									$store_name = html_entity_decode((string)$this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
									$subject = html_entity_decode('Your order is on its way!', ENT_QUOTES, 'UTF-8');

									$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
									$mail->setTo($cust['email']);
									$mail->setFrom($this->config->get('config_email'));
									$mail->setSender($store_name);
									$mail->setSubject($subject);
									$mail->setHtml('');

									$order_info = $this->buildSyntheticOrderInfoForShippitEmail($om_row, $cust);

									$email_params = [
										'name'        => 'order tracking email',
										'mail'        => $mail,
										'store_id'    => 0,
										'customer_id' => false,
										'order_info'  => $order_info,
										'data'        => [
											'orderno'                => (string)($om_row['order_number'] ?? $om_row['omnivore_order_id'] ?? ''),
											'tracking_no'            => (string)($info['courier_job_id'] ?? ''),
											'date_ordered'           => date('d/m/y', strtotime($order_info['date_added'])),
											'customer_fullname'      => trim($cust['firstname'] . ' ' . $cust['lastname']),
											'customer_firstname'     => $cust['firstname'],
											'customer_lastname'      => $cust['lastname'],
											'customer_email_address' => $cust['email'],
											'order_tracking_link'    => '<a target="_blank" href="' . $tracking_https . '">' . (string)($info['tracking_number'] ?? '') . '</a>',
										],
									];

									if (version_compare(VERSION, '4', '>=')) {
										$this->load->model('extension/pro_email/tool/pro_email');
										$this->model_extension_pro_email_tool_pro_email->generate($email_params);
									} else {
										$this->load->model('tool/pro_email');
										$this->model_tool_pro_email->generate($email_params);
									}
								} catch (\Throwable $e) {
									$log->write('ready_for_pickup: tracking email failed: ' . $e->getMessage());
									$comment .= 'Order Shipped / Completed. tracking email failed.';
									$this->appendOmnivoreWebhookHistory($retailer, $om_row, 'shipped', $comment, $log);

									continue;
								}
							}

							$log->write('test the tracking link: ' . print_r('<a target="_blank" href="' . $tracking_https . '">' . (string)($info['tracking_number'] ?? '') . '</a>', 1));
							$comment .= 'Order Shipped / Completed. email sent to ' . $cust['email'];
							$this->appendOmnivoreWebhookHistory($retailer, $om_row, 'shipped', $comment, $log);
						} else {
							$log->write('ready_for_pickup: no customer email in Omnivore payload; skip tracking email.');
							$comment .= 'Order Shipped / Completed.';
							$this->appendOmnivoreWebhookHistory($retailer, $om_row, 'shipped', $comment, $log);
						}
					} else {
						$this->logWebhookSkip($log, $retailer_order_number, 'ready_for_pickup shipped push failed; skipping history and email', [
							'omnivore_order_id' => (int)($om_row['omnivore_order_id'] ?? 0),
							'local_status'      => (string)($om_row['status'] ?? ''),
						]);
					}
					}
				}
			}

			if (in_array((string)($status['status'] ?? ''), ['cancelled', 'order_placed', 'completed', 'with_driver', 'in_transit'], true)) {
				$iscompleted = true;
				$log->write('Omnivore Webhook Status update: ' . print_r($status['status'], 1));
			}
		}

		if ($iscompleted != true) {
			$log->write('Comment data: ' . print_r($comment, 1));
			$comment .= 'Shippit Courier: ' . (string)($info['courier_name'] ?? '') . PHP_EOL;
			$comment .= 'Shippit Courier Tracking ID: ' . (string)($info['courier_job_id'] ?? '') . PHP_EOL;
			$this->appendOmnivoreWebhookHistory($retailer, $om_row, '', $comment, $log);
			$log->write('Omnivore Webhook processed: order_ref=' . $retailer_order_number . ' action=delivery_status_history_only');
		} else {
			$log->write('Omnivore Webhook processed: order_ref=' . $retailer_order_number . ' omnivore_order_id=' . (int)($om_row['omnivore_order_id'] ?? 0) . ' action=completed');
		}
	}

	/**
	 * @param mixed $info
	 */
	private function extractWebhookOrderRefForLog($info): string {
		if (!is_array($info)) {
			return '(none)';
		}

		$ref = $this->normalizeShippitOrderRef(trim((string)($info['retailer_order_number'] ?? '')));

		if ($ref === '') {
			$ref = $this->normalizeShippitOrderRef(trim((string)($info['retailer_invoice'] ?? '')));
		}

		return $ref !== '' ? $ref : '(none)';
	}

	/**
	 * @param array<string, scalar|null> $context
	 */
	private function logWebhookSkip(\Opencart\System\Library\Log $log, string $order_ref, string $reason, array $context = []): void {
		$order_ref = trim($order_ref);
		if ($order_ref === '') {
			$order_ref = '(none)';
		}

		$line = 'Omnivore Webhook skipped: order_ref=' . $order_ref . ' reason=' . $reason;

		if ($context !== []) {
			$line .= ' context=' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		}

		$log->write($line);
	}

	/**
	 * @param array<string, mixed> $om_row
	 */
	private function resetOmnivoreOrderStatusForWebhookTest(string $retailer, array $om_row, string $status): void {
		$retailer = trim($retailer);
		$oid = (int)($om_row['omnivore_order_id'] ?? 0);
		$status = trim($status);

		if ($retailer === '' || $oid < 1 || $status === '') {
			return;
		}

		$this->db->query(
			"UPDATE `" . DB_PREFIX . "omnivore_api_order` SET `status` = '" . $this->db->escape($status) . "'
			 WHERE `retailer_code` = '" . $this->db->escape($retailer) . "' AND `omnivore_order_id` = '" . $oid . "'"
		);
	}

	/**
	 * @param array<string, mixed> $om_row
	 *
	 * @return array<string, mixed>
	 */
	private function decodeOmnivoreOrderPayload(array $om_row): array {
		if (empty($om_row['payload']) || !is_string($om_row['payload'])) {
			return [];
		}

		$decoded = json_decode($om_row['payload'], true);

		return is_array($decoded) ? $decoded : [];
	}

	/**
	 * @param array<string, mixed> $payload
	 * @param array<string, mixed> $om_row
	 *
	 * @return array{email: string, firstname: string, lastname: string}
	 */
	private function extractShippitCustomerFromOmnivore(array $payload, array $om_row): array {
		$email = trim((string)$this->scalarFromPayloadPaths($payload, ['customer.email', 'email']));

		$firstname = trim((string)$this->scalarFromPayloadPaths($payload, ['customer.first_name', 'billing_address.first_name']));
		$lastname = trim((string)$this->scalarFromPayloadPaths($payload, ['customer.last_name', 'billing_address.last_name']));

		if ($firstname === '' && $lastname === '') {
			$cn = trim((string)($om_row['customer_name'] ?? ''));
			if ($cn !== '') {
				$parts = preg_split('/\s+/', $cn, 2);
				$firstname = (string)($parts[0] ?? '');
				$lastname = trim((string)($parts[1] ?? ''));
			}
		}

		return [
			'email'     => $email,
			'firstname' => $firstname,
			'lastname'  => $lastname,
		];
	}

	/**
	 * @param array<int, string> $paths Dot paths under $payload
	 */
	private function scalarFromPayloadPaths(array $payload, array $paths): ?string {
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
	 * @param array<string, mixed> $om_row
	 * @param array{email: string, firstname: string, lastname: string} $cust
	 *
	 * @return array<string, mixed>
	 */
	private function buildSyntheticOrderInfoForShippitEmail(array $om_row, array $cust): array {
		$created = (int)($om_row['created_unix'] ?? 0);
		$date_added = $created > 0 ? date('Y-m-d H:i:s', $created) : date('Y-m-d H:i:s');

		return [
			'order_id'       => (int)($om_row['omnivore_order_id'] ?? 0),
			'invoice_no'     => '',
			'store_id'       => 0,
			'store_name'     => (string)$this->config->get('config_name'),
			'store_url'      => (string)($this->config->get('config_url') ?: $this->config->get('config_ssl')),
			'customer_id'    => 0,
			'firstname'      => $cust['firstname'],
			'lastname'       => $cust['lastname'],
			'email'          => $cust['email'],
			'telephone'      => '',
			'total'          => (float)($om_row['total'] ?? 0),
			'currency_code'  => (string)($om_row['currency_code'] ?? $this->config->get('config_currency')),
			'currency_value' => 1.0,
			'date_added'     => $date_added,
		];
	}

	/**
	 * @param array<string, mixed> $om_row
	 */
	private function appendOmnivoreWebhookHistory(string $retailer, array $om_row, string $status_label, string $comment, \Opencart\System\Library\Log $log): void {
		$retailer = trim($retailer);
		$oid = (int)($om_row['omnivore_order_id'] ?? 0);

		if ($retailer === '' || $oid < 1 || trim($comment) === '') {
			return;
		}

		$api_file = DIR_EXTENSION . 'omnivore/admin/model/sale/api_order.php';

		if (!is_file($api_file)) {
			$log->write('Omnivore history append skipped: admin api_order model file missing.');

			return;
		}

		require_once $api_file;

		$api = new \Opencart\Admin\Model\Extension\Omnivore\Sale\ApiOrder($this->registry);
		$api->ensureTable();
		$api->addOrderHistory($retailer, $oid, 0, $status_label, 0, $comment, 0);
	}

	/**
	 * @param array<string, mixed> $om_row
	 */
	private function isOmnivoreOrderAlreadyShipped(array $om_row): bool {
		return strtolower(trim((string)($om_row['status'] ?? ''))) === 'shipped';
	}

	/**
	 * Strip common prefixes Shippit or staff may include on marketplace order refs.
	 */
	private function normalizeShippitOrderRef(string $ref): string {
		$ref = trim($ref);
		if ($ref === '') {
			return '';
		}

		$ref = preg_replace('/^order\s*#\s*/i', '', $ref);
		$ref = ltrim($ref, '#');

		return trim((string)$ref);
	}

	/**
	 * Match Shippit retailer_order_number / retailer_invoice to a local omnivore_api_order row
	 * by marketplace order_number or alt_order_number (not omnivore_order_id).
	 *
	 * @return array<string, mixed>
	 */
	private function getOmnivoreCacheRowForShippitRef(string $retailer, string $ref): array {
		$retailer = trim($retailer);
		$ref = $this->normalizeShippitOrderRef($ref);

		if ($retailer === '' || $ref === '') {
			return [];
		}

		$r = $this->db->escape($retailer);
		$ref_esc = $this->db->escape($ref);

		$q = $this->db->query(
			"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order`
			 WHERE `retailer_code` = '" . $r . "'
			 AND (`order_number` = '" . $ref_esc . "' OR `alt_order_number` = '" . $ref_esc . "')
			 LIMIT 1"
		);

		if ($q->num_rows) {
			return $q->row;
		}

		// Legacy Shippit pushes without a marketplace order # used OV-{omnivore_order_id}.
		if (preg_match('/^OV-(\d+)$/i', $ref, $m)) {
			$id = (int)$m[1];
			if ($id > 0) {
				$q_legacy = $this->db->query(
					"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order`
					 WHERE `retailer_code` = '" . $r . "' AND `omnivore_order_id` = '" . $id . "'
					 LIMIT 1"
				);

				return $q_legacy->num_rows ? $q_legacy->row : [];
			}
		}

		return [];
	}

	private function marketplaceIsAmazon(string $marketplace_code): bool {
		$code = strtolower(trim($marketplace_code));

		return $code === 'amazon' || str_starts_with($code, 'amazon');
	}

	/**
	 * Queue an Amazon shipment instead of calling Omnivore during the webhook.
	 *
	 * @param array<string, mixed> $om_row
	 * @param array<string, mixed> $info
	 * @param array{email: string, firstname: string, lastname: string} $cust
	 *
	 * @return string queued|updated|sent|failed
	 */
	private function queueAmazonShipmentFromReadyForPickup(array $om_row, string $retailer, string $marketplace, array $info, array $cust, string $comment, \Opencart\System\Library\Log $log): string {
		$api_file = DIR_EXTENSION . 'omnivore/admin/model/sale/api_order.php';

		if (!is_file($api_file)) {
			$log->write('Omnivore Amazon shipment queue skipped: admin api_order model file missing.');

			return 'failed';
		}

		require_once $api_file;

		$api = new \Opencart\Admin\Model\Extension\Omnivore\Sale\ApiOrder($this->registry);
		$api->ensureTable();

		$carrier = trim((string)($info['courier_name'] ?? ''));

		if ($carrier === '') {
			$carrier = 'Shippit';
		}

		$tracking = trim((string)($info['courier_job_id'] ?? ''));
		$oid = (int)($om_row['omnivore_order_id'] ?? 0);

		if ($tracking === '') {
			$log->write('Omnivore Amazon shipment queue skipped: missing courier_job_id omnivore_order_id=' . $oid);

			return 'failed';
		}

		$email_payload = [];

		if ($cust['email'] !== '') {
			$email_payload = [
				'email'           => $cust['email'],
				'firstname'       => $cust['firstname'],
				'lastname'        => $cust['lastname'],
				'courier_job_id'  => (string)($info['courier_job_id'] ?? ''),
				'tracking_number' => (string)($info['tracking_number'] ?? ''),
			];
		}

		$order_number = trim((string)($om_row['order_number'] ?? ''));
		$queued = $api->enqueueAmazonShipment($retailer, $marketplace, $oid, $order_number, $carrier, $tracking, 'webhook', $email_payload);

		if (empty($queued['ok'])) {
			$log->write('Omnivore Amazon shipment queue failed: ' . (string)($queued['message'] ?? '') . ' omnivore_order_id=' . $oid);

			return 'failed';
		}

		if (!empty($queued['already_sent'])) {
			$log->write('Omnivore Amazon shipment already sent omnivore_order_id=' . $oid);

			return 'sent';
		}

		if (!empty($queued['updated'])) {
			$log->write('Omnivore Amazon shipment queue updated omnivore_order_id=' . $oid . ' tracking_code=' . $tracking);

			if (!empty($queued['requeued'])) {
				$comment .= 'Amazon shipment queued.' . PHP_EOL . $carrier . ': ' . $tracking;
				$this->appendOmnivoreWebhookHistory($retailer, $om_row, 'shipment-queued', $comment, $log);

				return 'queued';
			}

			return 'updated';
		}

		$comment .= 'Amazon shipment queued.' . PHP_EOL . $carrier . ': ' . $tracking;
		$this->appendOmnivoreWebhookHistory($retailer, $om_row, 'shipment-queued', $comment, $log);
		$log->write('Omnivore Amazon shipment queued omnivore_order_id=' . $oid . ' tracking_code=' . $tracking);

		return 'queued';
	}

	/**
	 * Customer tracking email, sent after Amazon has accepted the shipment.
	 *
	 * @param array<string, mixed> $om_row
	 * @param array<string, mixed> $email_payload
	 */
	public function sendShippitTrackingEmail(array $om_row, array $email_payload): bool {
		$email = trim((string)($email_payload['email'] ?? ''));

		if ($email === '' || !$this->config->get('config_mail_engine')) {
			return false;
		}

		$cust = [
			'email'     => $email,
			'firstname' => trim((string)($email_payload['firstname'] ?? '')),
			'lastname'  => trim((string)($email_payload['lastname'] ?? '')),
		];
		$environment = $this->config->get('shipping_shippit_environment');
		$tracking_base = $environment ? 'https://app.shippit.com/tracking/' : 'https://app.staging.shippit.com/tracking/';
		$tracking_number = (string)($email_payload['tracking_number'] ?? '');
		$tracking_https = $tracking_base . $tracking_number;

		$mail_option = [
			'parameter'     => $this->config->get('config_mail_parameter'),
			'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
			'smtp_username' => $this->config->get('config_mail_smtp_username'),
			'smtp_password' => html_entity_decode((string)$this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
			'smtp_port'     => $this->config->get('config_mail_smtp_port'),
			'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout'),
		];

		$store_name = html_entity_decode((string)$this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
		$subject = html_entity_decode('Your order is on its way!', ENT_QUOTES, 'UTF-8');

		$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
		$mail->setTo($email);
		$mail->setFrom($this->config->get('config_email'));
		$mail->setSender($store_name);
		$mail->setSubject($subject);
		$mail->setHtml('');

		$order_info = $this->buildSyntheticOrderInfoForShippitEmail($om_row, $cust);

		$email_params = [
			'name'        => 'order tracking email',
			'mail'        => $mail,
			'store_id'    => 0,
			'customer_id' => false,
			'order_info'  => $order_info,
			'data'        => [
				'orderno'                => (string)($om_row['order_number'] ?? $om_row['omnivore_order_id'] ?? ''),
				'tracking_no'            => (string)($email_payload['courier_job_id'] ?? ''),
				'date_ordered'           => date('d/m/y', strtotime((string)$order_info['date_added'])),
				'customer_fullname'      => trim($cust['firstname'] . ' ' . $cust['lastname']),
				'customer_firstname'     => $cust['firstname'],
				'customer_lastname'      => $cust['lastname'],
				'customer_email_address' => $email,
				'order_tracking_link'    => '<a target="_blank" href="' . $tracking_https . '">' . $tracking_number . '</a>',
			],
		];

		if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/pro_email/tool/pro_email');
			$this->model_extension_pro_email_tool_pro_email->generate($email_params);
		} else {
			$this->load->model('tool/pro_email');
			$this->model_tool_pro_email->generate($email_params);
		}

		return true;
	}

	/**
	 * @param array<string, mixed>   $omnivore_row Local omnivore_api_order row
	 * @param array<string, mixed> $info
	 */
	private function pushOmnivoreShippedFromShippitWebhook(array $omnivore_row, string $retailer, array $info, \Opencart\System\Library\Log $log): bool {
		if ($omnivore_row === []) {
			return false;
		}

		if (!(int)$this->config->get('module_omnivore_api_connector_status')) {
			$log->write('Omnivore shipped push skipped: Omnivore module disabled.');

			return false;
		}

		$api_file = DIR_EXTENSION . 'omnivore/admin/model/sale/api_order.php';

		if (!is_file($api_file)) {
			$log->write('Omnivore shipped push skipped: admin api_order model file missing.');

			return false;
		}

		require_once $api_file;

		$api = new \Opencart\Admin\Model\Extension\Omnivore\Sale\ApiOrder($this->registry);
		$api->ensureTable();

		$retailer = trim($retailer);

		if ($retailer === '') {
			$log->write('Omnivore shipped push skipped: retailer_code not configured.');

			return false;
		}

		$row = $omnivore_row;
		$marketplace = trim((string)($row['marketplace_code'] ?? ''));

		if ($marketplace === '') {
			$log->write('Omnivore shipped push skipped: missing marketplace_code on cache row.');

			return false;
		}

		$payload = $this->decodeOmnivoreOrderPayload($row);

		if ($payload === []) {
			$log->write('Omnivore shipped push skipped: empty or invalid payload — re-sync the order.');

			return false;
		}

		$carrier = trim((string)($info['courier_name'] ?? ''));

		if ($carrier === '') {
			$carrier = 'Shippit';
		}

		$tracking = trim((string)($info['courier_job_id'] ?? ''));

		$push = $api->pushOrderStatusToOmnivoreApi($retailer, $marketplace, $payload, 'shipped', $carrier, $tracking);

		if (empty($push['ok'])) {
			$log->write('Omnivore shipped push failed: ' . (string)($push['message'] ?? ''));

			return false;
		}

		$oid = (int)($row['omnivore_order_id'] ?? 0);

		$log->write('Omnivore shipped push OK omnivore_order_id=' . $oid . ' carrier=' . $carrier . ' tracking_code=' . $tracking);

		return true;
	}
}
