<?php
namespace Opencart\Catalog\Controller\Webhook;

class Shippit extends \Opencart\System\Engine\Controller {
	/**
	 * Legacy alias — same handler as shippit_webhook().
	 * Route: index.php?route=webhook/shippit
	 */
	public function index(): void {
		$this->shippit_webhook();
	}

	/**
	 * Unified Shippit webhook: Omnivore marketplace orders first, then OpenCart checkout orders.
	 * Route: index.php?route=webhook/shippit.shippit_webhook
	 */
	public function shippit_webhook(): void {
		if ($_SERVER['REQUEST_METHOD'] != 'POST') {
			return;
		}

		$log = new \Opencart\System\Library\Log('webhook_shippit.log');

		try {
			$info = json_decode(html_entity_decode(file_get_contents('php://input')), true);

			if (!is_array($info)) {
				$log->write('Webhook skipped: invalid or empty JSON body');

				return;
			}

			$log->write(' Webhook Update: ' . print_r($info, 1));

			$handled = $this->load->controller('extension/omnivore/catalog/shippit.handleShippitWebhookPayload', $info);

			if ($handled === true) {
				$log->write('Webhook routed to Omnivore handler (see webhook_shippit_omnivore.log).');

				return;
			}

			$this->processOpenCartShippitWebhookPayload($info, $log);
		} catch (\Throwable $e) {
			$log->write('Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
		}
	}

	/**
	 * @param array<string, mixed> $info
	 */
	private function processOpenCartShippitWebhookPayload(array $info, \Opencart\System\Library\Log $log): void {
		$order_id = $this->resolveOpenCartOrderIdFromShippitPayload($info);

		if ($order_id < 1) {
			$log->write('Webhook skipped: no numeric OpenCart order id in retailer_order_number or retailer_invoice.');

			return;
		}

		$environment = $this->config->get('shipping_shippit_environment');
		if ($environment) {
			$envi_tracking = 'https://app.shippit.com/tracking/';
		} else {
			$envi_tracking = 'https://app.staging.shippit.com/tracking/';
		}

		$this->load->model('checkout/order');

		$log->write(' info retailer (OpenCart order_id): ' . $order_id);

		$iscompleted = false;
		$comment = '';
		$latest_del_stats = array_reverse((array)($info['status_history'] ?? []), true);

		foreach ($latest_del_stats as $status) {
			$status_text = str_replace('_', ' ', (string)($status['status'] ?? ''));
			$comment = 'Shippit Delivery Status: ' . strtoupper($status_text) . PHP_EOL;

			if ((string)($status['status'] ?? '') === 'ready_for_pickup') {
				$order_info = $this->model_checkout_order->getOrder($order_id);

				if (!empty($order_info['email']) && ($order_info['order_status_id'] ?? 0) != 5) {
					if ($this->shippitPayloadIsSplitParcel($order_id, $info)) {
						$this->recordSplitParcelAndMaybeComplete($order_id, $order_info, $info, $envi_tracking, $log);
						$iscompleted = true;
					} else {
					$iscompleted = true;
					$order_status_id = 5;
					$tracking_https = $envi_tracking . (string)($info['tracking_number'] ?? '');

					if ($this->config->get('config_mail_engine')) {
						$mail_option = [
							'parameter'     => $this->config->get('config_mail_parameter'),
							'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
							'smtp_username' => $this->config->get('config_mail_smtp_username'),
							'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
							'smtp_port'     => $this->config->get('config_mail_smtp_port'),
							'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout'),
						];

						$store_name = html_entity_decode(!empty($order_info['store_name']) ? $order_info['store_name'] : $this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
						$subject = html_entity_decode('Your order is on its way!', ENT_QUOTES, 'UTF-8');

						$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
						$mail->setTo($order_info['email']);
						$mail->setFrom($this->config->get('config_email'));
						$mail->setSender($store_name);
						$mail->setSubject($subject);
						$mail->setHtml('');

						$email_params = [
							'name'        => 'order tracking email',
							'mail'        => $mail,
							'store_id'    => isset($order_info['store_id']) ? (int) $order_info['store_id'] : 0,
							'customer_id' => !empty($order_info['customer_id']) ? (int) $order_info['customer_id'] : false,
							'order_info'  => $order_info,
							'data'        => [
								'orderno'                => $order_info['order_id'],
								'tracking_no'            => (string)($info['courier_job_id'] ?? ''),
								'date_ordered'           => date('d/m/y', strtotime($order_info['date_added'])),
								'customer_fullname'      => $order_info['firstname'] . ' ' . $order_info['lastname'],
								'customer_firstname'     => $order_info['firstname'],
								'customer_lastname'      => $order_info['lastname'],
								'customer_email_address' => $order_info['email'],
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
					}

					$log->write('test the tracking link: ' . print_r('<a target="_blank" href="' . $tracking_https . '">' . (string)($info['tracking_number'] ?? '') . '</a>', 1));
					$comment .= 'Order Shipped / Completed. email sent to ' . $order_info['email'];
					$this->model_checkout_order->addHistory($order_id, $order_status_id, $comment, false, false, false);
					}
				}
			}

			if (in_array((string)($status['status'] ?? ''), ['cancelled', 'order_placed', 'completed', 'with_driver', 'in_transit'], true)) {
				$iscompleted = true;
				$log->write(' Webhook Status update: ' . print_r($status['status'], 1));
			}
		}

		if ($iscompleted != true) {
			$log->write('Comment data: ' . print_r($comment, 1));
			$comment .= 'Shippit Courier: ' . (string)($info['courier_name'] ?? '') . PHP_EOL;
			$comment .= 'Shippit Courier Tracking ID: ' . (string)($info['courier_job_id'] ?? '') . PHP_EOL;
			$order_status_id = 15;
			$this->model_checkout_order->addHistory($order_id, $order_status_id, $comment, false, false, false);
		}
	}

	/**
	 * @param array<string, mixed> $info
	 */
	private function shippitPayloadIsSplitParcel(int $order_id, array $info): bool {
		foreach (['retailer_order_number', 'retailer_invoice'] as $key) {
			if (\Opencart\System\Library\ShippitInternationalSplit::parcelReferenceFromInvoice((string)($info[$key] ?? '')) !== '') {
				return true;
			}
		}

		$pushed = \Opencart\System\Library\ShippitInternationalSplit::parsePushComments($this->orderHistoryComments($order_id));

		return $pushed['references'] !== [];
	}

	/**
	 * @param array<string, mixed> $order_info
	 * @param array<string, mixed> $info
	 */
	private function recordSplitParcelAndMaybeComplete(int $order_id, array $order_info, array $info, string $envi_tracking, \Opencart\System\Library\Log $log): void {
		$parcel_ref = '';
		foreach (['retailer_order_number', 'retailer_invoice'] as $key) {
			$parcel_ref = \Opencart\System\Library\ShippitInternationalSplit::parcelReferenceFromInvoice((string)($info[$key] ?? ''));
			if ($parcel_ref !== '') {
				break;
			}
		}

		$comments = $this->orderHistoryComments($order_id);
		$ready = \Opencart\System\Library\ShippitInternationalSplit::parseReadyComments($comments);
		$current_status = (int)($order_info['order_status_id'] ?? 15);

		if ($parcel_ref !== '' && !isset($ready[$parcel_ref])) {
			$comment = \Opencart\System\Library\ShippitInternationalSplit::readyComment(
				$parcel_ref,
				(string)($info['tracking_number'] ?? ''),
				(string)($info['courier_job_id'] ?? '')
			);
			$this->model_checkout_order->addHistory($order_id, $current_status, $comment, false, true, 0);
			$comments = $this->orderHistoryComments($order_id);
			$ready = \Opencart\System\Library\ShippitInternationalSplit::parseReadyComments($comments);
		}

		$expected = \Opencart\System\Library\ShippitInternationalSplit::parsePushComments($comments)['references'];
		if ($expected === []) {
			$log->write('Split parcel recorded. Order ' . $order_id . ' stays open until the Shippit push history is present.');

			return;
		}

		foreach ($expected as $reference) {
			if (!isset($ready[$reference])) {
				$log->write('Parcel ' . $parcel_ref . ' is ready. Order ' . $order_id . ' stays open until every parcel is ready.');

				return;
			}
		}

		$order_info = $this->model_checkout_order->getOrder($order_id);
		if ((int)($order_info['order_status_id'] ?? 0) === 5) {
			return;
		}

		if ($this->config->get('config_mail_engine')) {
			foreach ($expected as $reference) {
				$this->sendOrderTrackingEmail(
					$order_info,
					(string)$ready[$reference]['tracking'],
					(string)$ready[$reference]['courier_job'],
					$envi_tracking . (string)$ready[$reference]['tracking']
				);
			}
		}

		$comment = 'Shippit Delivery Status: READY FOR PICKUP' . PHP_EOL;
		$comment .= 'Order Shipped / Completed. Tracking email sent for each parcel to ' . $order_info['email'];
		$this->model_checkout_order->addHistory($order_id, 5, $comment, false, false, false);
		$log->write('All split parcels are ready for order ' . $order_id);
	}

	/**
	 * @param array<string, mixed> $order_info
	 */
	private function sendOrderTrackingEmail(array $order_info, string $tracking_number, string $courier_job_id, string $tracking_url): void {
		if (!$this->config->get('config_mail_engine') || empty($order_info['email'])) {
			return;
		}

		$mail_option = [
			'parameter'     => $this->config->get('config_mail_parameter'),
			'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
			'smtp_username' => $this->config->get('config_mail_smtp_username'),
			'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
			'smtp_port'     => $this->config->get('config_mail_smtp_port'),
			'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout'),
		];

		$store_name = html_entity_decode(!empty($order_info['store_name']) ? $order_info['store_name'] : $this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
		$subject = html_entity_decode('Your order is on its way!', ENT_QUOTES, 'UTF-8');

		$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
		$mail->setTo($order_info['email']);
		$mail->setFrom($this->config->get('config_email'));
		$mail->setSender($store_name);
		$mail->setSubject($subject);
		$mail->setHtml('');

		$email_params = [
			'name'        => 'order tracking email',
			'mail'        => $mail,
			'store_id'    => isset($order_info['store_id']) ? (int)$order_info['store_id'] : 0,
			'customer_id' => !empty($order_info['customer_id']) ? (int)$order_info['customer_id'] : false,
			'order_info'  => $order_info,
			'data'        => [
				'orderno'                => $order_info['order_id'],
				'tracking_no'            => $courier_job_id,
				'date_ordered'           => date('d/m/y', strtotime((string)$order_info['date_added'])),
				'customer_fullname'      => $order_info['firstname'] . ' ' . $order_info['lastname'],
				'customer_firstname'     => $order_info['firstname'],
				'customer_lastname'      => $order_info['lastname'],
				'customer_email_address' => $order_info['email'],
				'order_tracking_link'    => '<a target="_blank" href="' . $tracking_url . '">' . $tracking_number . '</a>',
			],
		];

		if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/pro_email/tool/pro_email');
			$this->model_extension_pro_email_tool_pro_email->generate($email_params);
		} else {
			$this->load->model('tool/pro_email');
			$this->model_tool_pro_email->generate($email_params);
		}
	}

	/**
	 * @return array<int, string>
	 */
	private function orderHistoryComments(int $order_id): array {
		$query = $this->db->query("SELECT `comment` FROM `" . DB_PREFIX . "order_history` WHERE `order_id` = '" . (int)$order_id . "' ORDER BY `order_history_id` ASC");
		$comments = [];

		foreach ($query->rows as $row) {
			$comments[] = (string)($row['comment'] ?? '');
		}

		return $comments;
	}

	/**
	 * OpenCart checkout orders use retailer_invoice = order id, or order id plus a parcel letter.
	 *
	 * @param array<string, mixed> $info
	 */
	private function resolveOpenCartOrderIdFromShippitPayload(array $info): int {
		foreach (['retailer_order_number', 'retailer_invoice'] as $key) {
			$order_id = \Opencart\System\Library\ShippitInternationalSplit::orderIdFromRetailerReference((string)($info[$key] ?? ''));
			if ($order_id > 0) {
				return $order_id;
			}
		}

		return 0;
	}

	/**
	 * Manual Pro Email “order tracking email” test (same path as live webhook).
	 * URL: index.php?route=webhook/shippit/test_email&order_id=994 (order_id optional, default 994)
	 */
	public function test_email(): void {
		$this->load->model('checkout/order');

		$order_id = isset($this->request->get['order_id']) ? (int) $this->request->get['order_id'] : 27273;
		$order_info = $this->model_checkout_order->getOrder($order_id);

		if (empty($order_info['order_id'])) {
			$this->response->addHeader('Content-Type: text/plain; charset=utf-8');
			$this->response->setOutput('Order not found: ' . $order_id);

			return;
		}

		if (!$this->config->get('config_mail_engine')) {
			$this->response->addHeader('Content-Type: text/plain; charset=utf-8');
			$this->response->setOutput('config_mail_engine is empty; enable mail in System → Settings → Mail.');

			return;
		}

		$mail_option = [
			'parameter'     => $this->config->get('config_mail_parameter'),
			'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
			'smtp_username' => $this->config->get('config_mail_smtp_username'),
			'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
			'smtp_port'     => $this->config->get('config_mail_smtp_port'),
			'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout'),
		];

		$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);

		$store_name = html_entity_decode(!empty($order_info['store_name']) ? $order_info['store_name'] : $this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
		$subject = html_entity_decode('Your order is on its way!', ENT_QUOTES, 'UTF-8');

		$environment = $this->config->get('shipping_shippit_environment');
		$tracking_base = $environment ? 'https://app.shippit.com/tracking/' : 'https://app.staging.shippit.com/tracking/';
		$tracking_code = 'PP3rUj4evoaTz';
		$tracking_https = $tracking_base . $tracking_code;

		$mail->setTo($order_info['email']);
		$mail->setFrom($this->config->get('config_email'));
		$mail->setSender($store_name);
		$mail->setSubject($subject);
		$mail->setHtml('');

		$email_params = [
			'name'        => 'order tracking email',
			'mail'        => $mail,
			'store_id'    => isset($order_info['store_id']) ? (int) $order_info['store_id'] : 0,
			'customer_id' => !empty($order_info['customer_id']) ? (int) $order_info['customer_id'] : false,
			'order_info'  => $order_info,
			'data'        => [
				'orderno'                 => $order_info['order_id'],
				'tracking_no'             => $tracking_code,
				'date_ordered'            => date('d/m/y', strtotime($order_info['date_added'])),
				'customer_fullname'       => $order_info['firstname'] . ' ' . $order_info['lastname'],
				'customer_firstname'      => $order_info['firstname'],
				'customer_lastname'       => $order_info['lastname'],
				'customer_email_address'  => $order_info['email'],
				'order_tracking_link'     => '<a target="_blank" href="' . $tracking_https . '">' . $tracking_code . '</a>',
			],
		];

		if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/pro_email/tool/pro_email');
			$this->model_extension_pro_email_tool_pro_email->generate($email_params);
		} else {
			$this->load->model('tool/pro_email');
			$this->model_tool_pro_email->generate($email_params);
		}

		$this->response->addHeader('Content-Type: text/plain; charset=utf-8');
		$this->response->setOutput('Pro Email generate() ran for order_id=' . (int) $order_info['order_id'] . ' to ' . $order_info['email'] . '. Check inbox and logs if mail did not arrive.');
	}
}
