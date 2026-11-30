<?php
namespace Opencart\Catalog\Controller\Cron;

/**
 * Post-purchase follow-up email — URL-accessible for server crontab.
 *
 * Batch (records once-only):
 *   index.php?route=cron/post_purchase_followup&key=YOUR_KEY
 *
 * Manual send by order_id (does NOT record in once-only table):
 *   index.php?route=cron/post_purchase_followup.send&order_id=123&key=YOUR_KEY
 */
class PostPurchaseFollowup extends \Opencart\System\Engine\Controller {
	private const COMPLETE_STATUS_ID = 5;
	private const BATCH_LIMIT = 50;
	private const GOLIVE_SETTING_KEY = 'config_post_purchase_followup_golive';
	private const KEY_SETTING_KEY = 'config_post_purchase_followup_key';
	private const LEGACY_GOLIVE_SETTING_KEY = 'post_purchase_followup_golive';
	private const LEGACY_KEY_SETTING_KEY = 'post_purchase_followup_key';

	/**
	 * Server cron entry — eligible Complete orders, send once, record in table.
	 */
	public function index(): void {
		$this->response->addHeader('Content-Type: application/json');

		if (!$this->authorize()) {
			$this->response->setOutput(json_encode(['success' => false, 'error' => 'Unauthorized']));
			return;
		}

		$this->ensureSchema();
		$this->ensureGolive();

		$golive = $this->getSettingValue(self::GOLIVE_SETTING_KEY, self::LEGACY_GOLIVE_SETTING_KEY);

		if ($golive === '') {
			$this->response->setOutput(json_encode(['success' => false, 'error' => 'Go-live not configured']));
			return;
		}

		if (!$this->config->get('config_mail_engine')) {
			$this->response->setOutput(json_encode(['success' => false, 'error' => 'Mail engine disabled']));
			return;
		}

		$sent = [];
		$skipped = [];
		$failed = [];

		foreach ($this->getEligibleOrders($golive) as $order) {
			$order_id = (int)$order['order_id'];
			$result = $this->sendFollowup($order_id, true);

			if ($result['status'] === 'sent') {
				$sent[] = $order_id;
			} elseif ($result['status'] === 'failed') {
				$failed[] = ['order_id' => $order_id, 'error' => $result['message']];
			} else {
				$skipped[] = ['order_id' => $order_id, 'reason' => $result['message']];
			}
		}

		$this->log->write('PostPurchaseFollowup cron: sent=' . count($sent) . ' skipped=' . count($skipped) . ' failed=' . count($failed));

		$this->response->setOutput(json_encode([
			'success' => true,
			'sent'    => $sent,
			'skipped' => $skipped,
			'failed'  => $failed,
		]));
	}

	/**
	 * Manual send for one order. Does NOT write to oc_order_followup_email.
	 */
	public function send(): void {
		$this->response->addHeader('Content-Type: application/json');

		if (!$this->authorize()) {
			$this->response->setOutput(json_encode(['success' => false, 'error' => 'Unauthorized']));
			return;
		}

		$order_id = isset($this->request->get['order_id']) ? (int)$this->request->get['order_id'] : 0;

		if ($order_id < 1) {
			$this->response->setOutput(json_encode(['success' => false, 'error' => 'Missing or invalid order_id']));
			return;
		}

		if (!$this->config->get('config_mail_engine')) {
			$this->response->setOutput(json_encode(['success' => false, 'error' => 'Mail engine disabled']));
			return;
		}

		$result = $this->sendFollowup($order_id, false);

		$this->response->setOutput(json_encode([
			'success'  => $result['status'] === 'sent',
			'order_id' => $order_id,
			'status'   => $result['status'],
			'message'  => $result['message'],
			'recorded' => false,
		]));
	}

	private function authorize(): bool {
		$expected = $this->getOrCreateAccessKey();
		$provided = isset($this->request->get['key']) ? (string)$this->request->get['key'] : '';

		return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
	}

	private function getSettingValue(string $key, string $legacy_key = ''): string {
		$value = (string)$this->config->get($key);

		if ($value !== '') {
			return $value;
		}

		$query = $this->db->query("SELECT `value` FROM `" . DB_PREFIX . "setting`
			WHERE `store_id` = '0' AND `key` = '" . $this->db->escape($key) . "' LIMIT 1");

		if ($query->num_rows) {
			$value = (string)$query->row['value'];
			$this->config->set($key, $value);
			return $value;
		}

		if ($legacy_key === '') {
			return '';
		}

		$query = $this->db->query("SELECT `value` FROM `" . DB_PREFIX . "setting`
			WHERE `store_id` = '0' AND `key` = '" . $this->db->escape($legacy_key) . "' LIMIT 1");

		if ($query->num_rows) {
			$value = (string)$query->row['value'];
			$this->config->set($key, $value);
			return $value;
		}

		return '';
	}

	private function saveConfigSetting(string $key, string $value): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting`
			WHERE `store_id` = '0' AND `key` = '" . $this->db->escape($key) . "'");

		$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET
			`store_id` = '0',
			`code` = 'config',
			`key` = '" . $this->db->escape($key) . "',
			`value` = '" . $this->db->escape($value) . "',
			`serialized` = '0'");

		$this->config->set($key, $value);
	}

	private function getOrCreateAccessKey(): string {
		$key = $this->getSettingValue(self::KEY_SETTING_KEY, self::LEGACY_KEY_SETTING_KEY);

		if ($key !== '') {
			// Persist under System Settings key if only legacy exists
			if (!(string)$this->config->get(self::KEY_SETTING_KEY)) {
				$this->saveConfigSetting(self::KEY_SETTING_KEY, $key);
			}
			return $key;
		}

		$key = bin2hex(random_bytes(16));
		$this->saveConfigSetting(self::KEY_SETTING_KEY, $key);
		$this->log->write('PostPurchaseFollowup: access key created — System Settings → Mail → Post-Purchase Follow-up Key');

		return $key;
	}

	private function ensureSchema(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "order_followup_email` (
			`order_id` int(11) NOT NULL,
			`date_sent` datetime NOT NULL,
			PRIMARY KEY (`order_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
	}

	private function ensureGolive(): void {
		$golive = $this->getSettingValue(self::GOLIVE_SETTING_KEY, self::LEGACY_GOLIVE_SETTING_KEY);

		if ($golive !== '') {
			if (!(string)$this->config->get(self::GOLIVE_SETTING_KEY)) {
				$this->saveConfigSetting(self::GOLIVE_SETTING_KEY, $golive);
			}
			return;
		}

		$golive = date('Y-m-d') . ' 00:00:00';
		$this->saveConfigSetting(self::GOLIVE_SETTING_KEY, $golive);
		$this->log->write('PostPurchaseFollowup: go-live set to ' . $golive);
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function getEligibleOrders(string $golive): array {
		$query = $this->db->query("SELECT o.`order_id`
			FROM `" . DB_PREFIX . "order` o
			INNER JOIN (
				SELECT `order_id`, MIN(`date_added`) AS `completed_at`
				FROM `" . DB_PREFIX . "order_history`
				WHERE `order_status_id` = '" . (int)self::COMPLETE_STATUS_ID . "'
				GROUP BY `order_id`
			) h ON h.`order_id` = o.`order_id`
			LEFT JOIN `" . DB_PREFIX . "order_followup_email` f ON f.`order_id` = o.`order_id`
			WHERE o.`order_status_id` = '" . (int)self::COMPLETE_STATUS_ID . "'
				AND f.`order_id` IS NULL
				AND o.`email` <> ''
				AND h.`completed_at` >= '" . $this->db->escape($golive) . "'
				AND h.`completed_at` <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
			ORDER BY h.`completed_at` ASC
			LIMIT " . (int)self::BATCH_LIMIT);

		return $query->rows;
	}

	/**
	 * @return array{status: string, message: string}
	 */
	private function sendFollowup(int $order_id, bool $record): array {
		if ($record) {
			$this->db->query("INSERT IGNORE INTO `" . DB_PREFIX . "order_followup_email` SET
				`order_id` = '" . (int)$order_id . "',
				`date_sent` = NOW()");

			if (!$this->db->countAffected()) {
				return ['status' => 'skipped', 'message' => 'Already sent'];
			}
		}

		try {
			$this->load->model('checkout/order');
			$order_info = $this->model_checkout_order->getOrder($order_id);

			if (!$order_info || empty($order_info['email'])) {
				if ($record) {
					$this->releaseClaim($order_id);
				}
				return ['status' => 'skipped', 'message' => 'Order not found or no email'];
			}

			if ($record && (int)$order_info['order_status_id'] !== self::COMPLETE_STATUS_ID) {
				$this->log->write('PostPurchaseFollowup: skipped order_id ' . $order_id . ' (no longer Complete)');
				return ['status' => 'skipped', 'message' => 'No longer Complete'];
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
			$mail->setSubject(html_entity_decode('How was your Pharmacy Direct experience?', ENT_QUOTES, 'UTF-8'));
			$mail->setHtml('');

			$email_params = [
				'type'        => 'custom.post_purchase_followup',
				'mail'        => $mail,
				'order_id'    => $order_id,
				'order_info'  => $order_info,
				'store_id'    => isset($order_info['store_id']) ? (int)$order_info['store_id'] : 0,
				'customer_id' => !empty($order_info['customer_id']) ? (int)$order_info['customer_id'] : false,
			];

			$this->load->model('extension/pro_email/tool/pro_email');
			$this->model_extension_pro_email_tool_pro_email->generate($email_params);

			$label = $record ? 'sent' : 'manual send';
			$this->log->write('PostPurchaseFollowup: ' . $label . ' for order_id ' . $order_id . ' to ' . $order_info['email']);

			return ['status' => 'sent', 'message' => 'Email sent to ' . $order_info['email']];
		} catch (\Throwable $e) {
			if ($record) {
				$this->releaseClaim($order_id);
			}
			$this->log->write('PostPurchaseFollowup: failed for order_id ' . $order_id . ' — ' . $e->getMessage());
			return ['status' => 'failed', 'message' => $e->getMessage()];
		}
	}

	private function releaseClaim(int $order_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "order_followup_email` WHERE `order_id` = '" . (int)$order_id . "'");
	}
}
