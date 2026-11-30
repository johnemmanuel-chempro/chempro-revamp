<?php
namespace Opencart\Catalog\Controller\Cron;

/**
 * Process queued "invoice status update" emails (deferred from admin print).
 *
 * OpenCart cron (Marketplace → Cron): action cron/invoice_status_email, cycle hour.
 * Also callable via: php cron.php (when the cron row is due).
 */
class InvoiceStatusEmail extends \Opencart\System\Engine\Controller {
	private const BATCH_LIMIT = 50;
	private const MAX_ATTEMPTS = 5;

	/**
	 * @param int    $cron_id
	 * @param string $code
	 * @param string $cycle
	 * @param string $date_added
	 * @param string $date_modified
	 */
	public function index(int $cron_id = 0, string $code = '', string $cycle = '', string $date_added = '', string $date_modified = ''): void {
		$result = $this->processQueue();

		$this->log->write(
			'InvoiceStatusEmail cron: sent=' . count($result['sent'])
			. ' skipped=' . count($result['skipped'])
			. ' failed=' . count($result['failed'])
		);
	}

	/**
	 * @return array{sent: list<int>, skipped: list<array{order_id: int, reason: string}>, failed: list<array{order_id: int, error: string}>}
	 */
	private function processQueue(): array {
		$sent = [];
		$skipped = [];
		$failed = [];

		$this->ensureSchema();

		if (!$this->config->get('config_mail_engine')) {
			return ['sent' => $sent, 'skipped' => $skipped, 'failed' => $failed];
		}

		// Re-queue rows stuck in processing (e.g. print request killed mid-send).
		$this->db->query("UPDATE `" . DB_PREFIX . "invoice_status_email_queue` SET
			`status` = 'pending'
			WHERE `status` = 'processing'
			AND `date_added` < DATE_SUB(NOW(), INTERVAL 15 MINUTE)");

		$query = $this->db->query("SELECT `order_id` FROM `" . DB_PREFIX . "invoice_status_email_queue`
			WHERE `status` IN ('pending', 'failed')
			AND `attempts` < '" . (int)self::MAX_ATTEMPTS . "'
			ORDER BY `date_added` ASC
			LIMIT " . (int)self::BATCH_LIMIT);

		foreach ($query->rows as $row) {
			$order_id = (int)$row['order_id'];

			$this->db->query("UPDATE `" . DB_PREFIX . "invoice_status_email_queue` SET
				`status` = 'processing',
				`attempts` = `attempts` + 1
				WHERE `order_id` = '" . (int)$order_id . "'
				AND `status` IN ('pending', 'failed')");

			if (!$this->db->countAffected()) {
				$skipped[] = ['order_id' => $order_id, 'reason' => 'Already claimed'];
				continue;
			}

			try {
				$result = $this->sendInvoiceStatusUpdate($order_id);

				if ($result['status'] === 'sent') {
					$this->db->query("UPDATE `" . DB_PREFIX . "invoice_status_email_queue` SET
						`status` = 'sent',
						`date_sent` = NOW(),
						`last_error` = NULL
						WHERE `order_id` = '" . (int)$order_id . "'");
					$sent[] = $order_id;
				} else {
					$this->db->query("UPDATE `" . DB_PREFIX . "invoice_status_email_queue` SET
						`status` = 'failed',
						`last_error` = '" . $this->db->escape(substr($result['message'], 0, 250)) . "'
						WHERE `order_id` = '" . (int)$order_id . "'");
					$skipped[] = ['order_id' => $order_id, 'reason' => $result['message']];
				}
			} catch (\Throwable $e) {
				$this->db->query("UPDATE `" . DB_PREFIX . "invoice_status_email_queue` SET
					`status` = 'failed',
					`last_error` = '" . $this->db->escape(substr($e->getMessage(), 0, 250)) . "'
					WHERE `order_id` = '" . (int)$order_id . "'");
				$failed[] = ['order_id' => $order_id, 'error' => $e->getMessage()];
			}
		}

		return ['sent' => $sent, 'skipped' => $skipped, 'failed' => $failed];
	}

	private function ensureSchema(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "invoice_status_email_queue` (
			`order_id` int(11) NOT NULL,
			`status` enum('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
			`attempts` tinyint unsigned NOT NULL DEFAULT 0,
			`date_added` datetime NOT NULL,
			`date_sent` datetime DEFAULT NULL,
			`last_error` varchar(255) DEFAULT NULL,
			PRIMARY KEY (`order_id`),
			KEY `idx_status_added` (`status`, `date_added`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
	}

	/**
	 * @return array{status: string, message: string}
	 */
	private function sendInvoiceStatusUpdate(int $order_id): array {
		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder($order_id);

		if (!$order_info || empty($order_info['email'])) {
			return ['status' => 'skipped', 'message' => 'Order not found or no email'];
		}

		$mail_option = [
			'parameter'     => $this->config->get('config_mail_parameter'),
			'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
			'smtp_username' => $this->config->get('config_mail_smtp_username'),
			'smtp_password' => html_entity_decode((string)$this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
			'smtp_port'     => $this->config->get('config_mail_smtp_port'),
			'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout'),
		];

		$store_name = html_entity_decode(
			!empty($order_info['store_name']) ? (string)$order_info['store_name'] : (string)$this->config->get('config_name'),
			ENT_QUOTES,
			'UTF-8'
		);

		$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
		$mail->setTo($order_info['email']);
		$mail->setFrom($this->config->get('config_email'));
		$mail->setSender($store_name);
		$mail->setSubject(html_entity_decode("We're preparing your order!", ENT_QUOTES, 'UTF-8'));
		$mail->setHtml('');

		$email_params = [
			'name'        => 'invoice status update',
			'mail'        => $mail,
			'order_id'    => (int)$order_id,
			'order_info'  => $order_info,
			'store_id'    => isset($order_info['store_id']) ? (int)$order_info['store_id'] : 0,
			'customer_id' => !empty($order_info['customer_id']) ? (int)$order_info['customer_id'] : false,
		];

		if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/pro_email/tool/pro_email');
			$this->model_extension_pro_email_tool_pro_email->generate($email_params);
		} else {
			$this->load->model('tool/pro_email');
			$this->model_tool_pro_email->generate($email_params);
		}

		return ['status' => 'sent', 'message' => 'OK'];
	}
}
