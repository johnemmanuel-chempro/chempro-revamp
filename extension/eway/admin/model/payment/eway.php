<?php
namespace Opencart\Admin\Model\Extension\Eway\Payment;
class Eway extends \Opencart\System\Engine\Model{

	public function install() {
		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "eway_order` (
			  `eway_order_id` int(11) NOT NULL AUTO_INCREMENT,
			  `order_id` int(11) NOT NULL,
			  `created` DATETIME NOT NULL,
			  `modified` DATETIME NOT NULL,
			  `amount` DECIMAL( 10, 2 ) NOT NULL,
			  `currency_code` CHAR(3) NOT NULL,
			  `transaction_id` VARCHAR(24) NOT NULL,
			  `debug_data` TEXT,
			  `capture_status` INT(1) DEFAULT NULL,
			  `void_status` INT(1) DEFAULT NULL,
			  `refund_status` INT(1) DEFAULT NULL,
			  PRIMARY KEY (`eway_order_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "eway_transactions` (
			  `eway_order_transaction_id` int(11) NOT NULL AUTO_INCREMENT,
			  `eway_order_id` int(11) NOT NULL,
			  `transaction_id` VARCHAR(24) NOT NULL,
			  `created` DATETIME NOT NULL,
			  `type` ENUM('auth', 'payment', 'refund', 'void') DEFAULT NULL,
			  `amount` DECIMAL( 10, 2 ) NOT NULL,
			  PRIMARY KEY (`eway_order_transaction_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "eway_card` (
			  `card_id` INT(11) NOT NULL AUTO_INCREMENT,
			  `customer_id` INT(11) NOT NULL,
			  `order_id` INT(11) NOT NULL,
			  `token` VARCHAR(50) NOT NULL,
			  `digits` VARCHAR(4) NOT NULL,
			  `expiry` VARCHAR(5) NOT NULL,
			  `type` VARCHAR(50) NOT NULL,
			  PRIMARY KEY (`card_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

		$this->createSettlementTable();
	}

	public function uninstall() {
		//$this->model_setting_setting->deleteSetting($this->request->get['extension']);
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "eway_order`;");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "eway_transactions`;");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "eway_card`;");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "eway_settlements`;");
	}

	private function createSettlementTable(): void {
		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "eway_settlements` (
			  `eway_settlement_id` int(11) NOT NULL AUTO_INCREMENT,
			  `query_date` DATE NOT NULL,
			  `settlement_id` VARCHAR(64) NOT NULL,
			  `transaction_id` VARCHAR(24) NOT NULL,
			  `txn_reference` VARCHAR(64) NOT NULL,
			  `invoice_reference` VARCHAR(128) NOT NULL,
			  `invoice_number` VARCHAR(64) NOT NULL,
			  `amount` DECIMAL(10, 2) NOT NULL,
			  `currency_code` CHAR(3) NOT NULL,
			  `card_type` VARCHAR(50) NOT NULL,
			  `transaction_type` VARCHAR(32) NOT NULL,
			  `transaction_datetime` DATETIME DEFAULT NULL,
			  `raw_data` TEXT,
			  `date_added` DATETIME NOT NULL,
			  `date_modified` DATETIME NOT NULL,
			  PRIMARY KEY (`eway_settlement_id`),
			  UNIQUE KEY `uq_query_transaction` (`query_date`, `transaction_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}

	/**
	 * Persist only when InvoiceNumber matches an OpenCart order_id and that order is missing status (0) or status 17.
	 */
	public function isSettlementPersistAllowedForInvoiceNumber(string $invoice_number): bool {
		$invoice_number = trim($invoice_number);

		if ($invoice_number === '' || !ctype_digit($invoice_number)) {
			return false;
		}

		$order_id = (int)$invoice_number;

		if ($order_id < 1) {
			return false;
		}

		$query = $this->db->query(
			"SELECT `order_status_id` FROM `" . DB_PREFIX . "order` WHERE `order_id` = '" . (int)$order_id . "' LIMIT 1"
		);

		if (!$query->num_rows) {
			return false;
		}

		$status_id = (int)$query->row['order_status_id'];

		return $status_id === 0 || $status_id === 38;
	}

	/**
	 * @param array<string, mixed> $row
	 */
	public function saveSettlementTransaction(array $row): void {
		$this->createSettlementTable();

		$transaction_id = isset($row['transaction_id']) ? trim((string)$row['transaction_id']) : '';

		// Settlement row without transaction id cannot be reliably upserted.
		if ($transaction_id === '') {
			return;
		}

		$invoice_number_pre = isset($row['invoice_number']) ? (string)$row['invoice_number'] : '';

		if (!$this->isSettlementPersistAllowedForInvoiceNumber($invoice_number_pre)) {
			return;
		}

		$query_date = isset($row['query_date']) ? (string)$row['query_date'] : date('Y-m-d');
		$settlement_id = isset($row['settlement_id']) ? (string)$row['settlement_id'] : '';
		$txn_reference = isset($row['txn_reference']) ? (string)$row['txn_reference'] : '';
		$invoice_reference = isset($row['invoice_reference']) ? (string)$row['invoice_reference'] : '';
		$invoice_number = isset($row['invoice_number']) ? (string)$row['invoice_number'] : '';
		$amount = isset($row['amount']) ? (float)$row['amount'] : 0.0;
		$currency_code = isset($row['currency_code']) ? (string)$row['currency_code'] : '';
		$card_type = isset($row['card_type']) ? (string)$row['card_type'] : '';
		$transaction_type = isset($row['transaction_type']) ? (string)$row['transaction_type'] : '';
		$transaction_datetime = isset($row['transaction_datetime']) ? trim((string)$row['transaction_datetime']) : '';
		$raw_data = isset($row['raw_data']) ? (string)$row['raw_data'] : '';

		$transaction_datetime_sql = $transaction_datetime !== ''
			? ("'" . $this->db->escape($transaction_datetime) . "'")
			: "NULL";
		$existing = $this->db->query(
			"SELECT `eway_settlement_id` FROM `" . DB_PREFIX . "eway_settlements`
			WHERE `transaction_id` = '" . $this->db->escape($transaction_id) . "'
			LIMIT 1"
		);

		if ($existing->num_rows) {
			$this->db->query("UPDATE `" . DB_PREFIX . "eway_settlements`
				SET `query_date` = '" . $this->db->escape($query_date) . "',
					`settlement_id` = '" . $this->db->escape($settlement_id) . "',
					`txn_reference` = '" . $this->db->escape($txn_reference) . "',
					`invoice_reference` = '" . $this->db->escape($invoice_reference) . "',
					`invoice_number` = '" . $this->db->escape($invoice_number) . "',
					`amount` = '" . (double)$amount . "',
					`currency_code` = '" . $this->db->escape($currency_code) . "',
					`card_type` = '" . $this->db->escape($card_type) . "',
					`transaction_type` = '" . $this->db->escape($transaction_type) . "',
					`transaction_datetime` = " . $transaction_datetime_sql . ",
					`raw_data` = '" . $this->db->escape($raw_data) . "',
					`date_modified` = NOW()
				WHERE `transaction_id` = '" . $this->db->escape($transaction_id) . "'");

			return;
		}

		$this->db->query("INSERT INTO `" . DB_PREFIX . "eway_settlements`
			SET `query_date` = '" . $this->db->escape($query_date) . "',
				`settlement_id` = '" . $this->db->escape($settlement_id) . "',
				`transaction_id` = '" . $this->db->escape($transaction_id) . "',
				`txn_reference` = '" . $this->db->escape($txn_reference) . "',
				`invoice_reference` = '" . $this->db->escape($invoice_reference) . "',
				`invoice_number` = '" . $this->db->escape($invoice_number) . "',
				`amount` = '" . (double)$amount . "',
				`currency_code` = '" . $this->db->escape($currency_code) . "',
				`card_type` = '" . $this->db->escape($card_type) . "',
				`transaction_type` = '" . $this->db->escape($transaction_type) . "',
				`transaction_datetime` = " . $transaction_datetime_sql . ",
				`raw_data` = '" . $this->db->escape($raw_data) . "',
				`date_added` = NOW(),
				`date_modified` = NOW()");
	}

	public function getOrder($order_id) {
		$qry = $this->db->query("SELECT * FROM `" . DB_PREFIX . "eway_order` WHERE `order_id` = '" . (int)$order_id . "' LIMIT 1");

		if ($qry->num_rows) {
			$order = $qry->row;
			$order['transactions'] = $this->getTransactions($order['eway_order_id']);
			return $order;
		} else {
			return false;
		}
	}

	public function addRefundRecord($order, $result) {
		$transaction_id = $result->TransactionID;
		$total_amount = $result->Refund->TotalAmount / 100;
		$refund_amount = $order['refund_amount'] + $total_amount;

		if (isset($order['refund_transaction_id']) && !empty($order['refund_transaction_id'])) {
			$order['refund_transaction_id'] .= ',';
		}
		$order['refund_transaction_id'] .= $transaction_id;

		$this->db->query("UPDATE `" . DB_PREFIX . "eway_order` SET `modified` = NOW(), refund_amount = '" . (double)$refund_amount . "', `refund_transaction_id` = '" . $this->db->escape($order['refund_transaction_id']) . "' WHERE eway_order_id = '" . $order['eway_order_id'] . "'");
	}

	public function capture($order_id, $capture_amount, $currency) {
		$eway_order = $this->getOrder($order_id);

		if ($eway_order && $capture_amount > 0 ) {

			$capture_data = new \stdClass();
			$capture_data->Payment = new \stdClass();
			$capture_data->Payment->TotalAmount = (int)(number_format($capture_amount, 2, '.', '') * 100);
			$capture_data->Payment->CurrencyCode = $currency;
			$capture_data->TransactionID = $eway_order['transaction_id'];

			if ($this->config->get('payment_eway_test')) {
				$url = 'https://api.sandbox.ewaypayments.com/CapturePayment';
			} else {
				$url = 'https://api.ewaypayments.com/CapturePayment';
			}

			$response = $this->sendCurl($url, $capture_data);

			return json_decode($response);

		} else {
			return false;
		}
	}

	public function updateCaptureStatus($eway_order_id, $status) {
		$this->db->query("UPDATE `" . DB_PREFIX . "eway_order` SET `capture_status` = '" . (int)$status . "' WHERE `eway_order_id` = '" . (int)$eway_order_id . "'");
	}

	public function updateTransactionId($eway_order_id, $transaction_id) {
		$this->db->query("UPDATE `" . DB_PREFIX . "eway_order` SET `transaction_id` = '" . $transaction_id . "' WHERE `eway_order_id` = '" . (int)$eway_order_id . "'");
	}

	public function void($order_id) {
		$eway_order = $this->getOrder($order_id);
		if ($eway_order) {

			$data = new \stdClass();
			$data->TransactionID = $eway_order['transaction_id'];

			if ($this->config->get('payment_eway_test')) {
				$url = 'https://api.sandbox.ewaypayments.com/CancelAuthorisation';
			} else {
				$url = 'https://api.ewaypayments.com/CancelAuthorisation';
			}

			$response = $this->sendCurl($url, $data);

			return json_decode($response);

		} else {
			return false;
		}
	}

	public function updateVoidStatus($eway_order_id, $status) {
		$this->db->query("UPDATE `" . DB_PREFIX . "eway_order` SET `void_status` = '" . (int)$status . "' WHERE `eway_order_id` = '" . (int)$eway_order_id . "'");
	}

	public function refund($order_id, $refund_amount) {
		$eway_order = $this->getOrder($order_id);
		
		if ($eway_order && $refund_amount > 0) {

			$refund_data = new \stdClass();
			$refund_data->Refund = new \stdClass();
			$refund_data->Refund->TotalAmount = (int)(number_format($refund_amount, 2, '.', '') * 100);
			$refund_data->Refund->TransactionID = $eway_order['transaction_id'];
            $refund_data->Refund->CurrencyCode = $eway_order['currency_code'];

			if ($this->config->get('payment_eway_test')) {
				$url = 'https://api.sandbox.ewaypayments.com/Transaction/' . $eway_order['transaction_id'] . '/Refund';
			} else {
				$url = 'https://api.ewaypayments.com/Transaction/' . $eway_order['transaction_id'] . '/Refund';
			}

			$response = $this->sendCurl($url, $refund_data);

			return json_decode($response);
		} else {
			return false;
		}
	}

	public function updateRefundStatus($eway_order_id, $status) {
		$this->db->query("UPDATE `" . DB_PREFIX . "eway_order` SET `refund_status` = '" . (int)$status . "' WHERE `eway_order_id` = '" . (int)$eway_order_id . "'");
	}

	private function getApiHost(): string {
		return $this->config->get('payment_eway_test')
			? 'https://api.sandbox.ewaypayments.com'
			: 'https://api.ewaypayments.com';
	}

	public function getAccessCodeRequestUrl(string $access_code): string {
		return $this->getApiHost() . '/AccessCode/' . rawurlencode($access_code);
	}

	public function getTransactionRequestUrl(string $transaction_id): string {
		return $this->getApiHost() . '/Transaction/' . rawurlencode($transaction_id);
	}

	public function getInvoiceReferenceRequestUrl(string $invoice_reference): string {
		return 'https://api.sandbox.ewaypayments.com/Transaction/InvoiceRef/' . rawurlencode($invoice_reference);
	}

	/**
	 * Run many eWAY GET lookups in parallel (curl_multi), in batches.
	 *
	 * @param array<int, string|null> $urls Same length as caller’s row list; null = skip request
	 * @param int $concurrency Max simultaneous requests per batch (1–25)
	 * @return array<int, object|null> Decoded JSON per index; null if URL was null/empty
	 */
	public function queryEwayGetsParallel(array $urls, int $concurrency = 12): array {
		$n = count($urls);
		$out = array_fill(0, $n, null);

		if ($n === 0) {
			return $out;
		}

		$concurrency = max(1, min(25, $concurrency));
		$eway_username = html_entity_decode($this->config->get('payment_eway_username'), ENT_QUOTES, 'UTF-8');
		$eway_password = html_entity_decode($this->config->get('payment_eway_password'), ENT_QUOTES, 'UTF-8');

		for ($base = 0; $base < $n; $base += $concurrency) {
			$mh = curl_multi_init();

			if ($mh === false) {
				break;
			}

			$handles = [];

			for ($i = $base; $i < min($base + $concurrency, $n); $i++) {
				$url = $urls[$i];

				if ($url === null || $url === '') {
					continue;
				}

				$ch = curl_init($url);

				if ($ch === false) {
					continue;
				}

				curl_setopt($ch, CURLOPT_HTTPHEADER, array(
					'Content-Type: application/json',
					'X-EWAY-APIVERSION: 47'
				));
				curl_setopt($ch, CURLOPT_USERPWD, $eway_username . ':' . $eway_password);
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
				curl_setopt($ch, CURLOPT_TIMEOUT, 30);
				curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
				curl_multi_add_handle($mh, $ch);
				$handles[$i] = $ch;
			}

			if ($handles !== []) {
				do {
					$mrc = curl_multi_exec($mh, $running);
				} while ($mrc === CURLM_CALL_MULTI_PERFORM);

				while ($running && $mrc === CURLM_OK) {
					$ready = curl_multi_select($mh, 1.0);

					// Some environments sporadically return -1 with no fds; brief sleep then continue.
					if ($ready === -1) {
						usleep(100000);
					}

					do {
						$mrc = curl_multi_exec($mh, $running);
					} while ($mrc === CURLM_CALL_MULTI_PERFORM);
				}

				foreach ($handles as $i => $ch) {
					$response = curl_multi_getcontent($ch);
					$out[$i] = $this->decodeEwayGetResponseBody($ch, $response, (string)$urls[$i]);

					// Retry once in single-curl mode if multi transport failed.
					if ($this->isTransportFailure($out[$i])) {
						$fallback = $this->sendCurl((string)$urls[$i], '', false);

						if ($fallback !== '' && $fallback !== null) {
							$out[$i] = json_decode($fallback);
						}
					}

					curl_multi_remove_handle($mh, $ch);
					curl_close($ch);
				}
			}

			curl_multi_close($mh);
		}

		return $out;
	}

	/**
	 * @param resource|\CurlHandle $ch
	 */
	private function decodeEwayGetResponseBody($ch, $response, string $url): ?object {
		if (curl_errno($ch) !== CURLE_OK) {
			$o = new \stdClass();
			$o->Errors = 'cURL: ' . curl_error($ch) . ' URL: ' . $url;

			return $o;
		}

		$info = curl_getinfo($ch);

		if ((int)$info['http_code'] !== 200) {
			$o = new \stdClass();
			$code = (int)$info['http_code'];

			$decoded_body = null;
			if (is_string($response) && $response !== '') {
				$decoded_body = json_decode($response);
			}

			if (is_object($decoded_body) && isset($decoded_body->Errors) && $decoded_body->Errors !== '' && $decoded_body->Errors !== null) {
				$o->Errors = is_string($decoded_body->Errors) ? $decoded_body->Errors : json_encode($decoded_body->Errors);

				return $o;
			}

			if ($code === 0) {
				$curl_error = curl_error($ch);
				$o->Errors = $curl_error !== '' ? ('cURL: ' . $curl_error . ' URL: ' . $url) : 'Error connecting to eWAY: transport failure';

				return $o;
			}

			if ($code === 401 || $code === 404 || $code === 403) {
				$o->Errors = 'Please check the API Key and Password';
			} else {
				$o->Errors = 'Error connecting to eWAY: ' . $code;
			}

			return $o;
		}

		if ($response === '' || $response === false) {
			return null;
		}

		return json_decode($response);
	}

	private function isTransportFailure($result): bool {
		return is_object($result)
			&& isset($result->Errors)
			&& is_string($result->Errors)
			&& str_contains(strtolower($result->Errors), 'transport failure');
	}

	public function sendCurl($url, $data, $is_post = true) {
		$ch = curl_init($url);

		$eway_username = html_entity_decode($this->config->get('payment_eway_username'), ENT_QUOTES, 'UTF-8');
		$eway_password = html_entity_decode($this->config->get('payment_eway_password'), ENT_QUOTES, 'UTF-8');

		curl_setopt($ch, CURLOPT_HTTPHEADER, array(
			'Content-Type: application/json',
			'X-EWAY-APIVERSION: 47'
		));
		curl_setopt($ch, CURLOPT_USERPWD, $eway_username . ":" . $eway_password);
		if ($is_post) {
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
		} else {
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
		}
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_TIMEOUT, 60);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);

		$response = curl_exec($ch);

		if (curl_errno($ch) != CURLE_OK) {
			$response = new \stdClass();
			$response->Errors = "POST Error: " . curl_error($ch) . " URL: $url";
			$response = json_encode($response);
		} else {
			$info = curl_getinfo($ch);
			if ($info['http_code'] != 200) {
				$raw_response = $response;
				$response = new \stdClass();

				$decoded_body = null;
				if (is_string($raw_response) && $raw_response !== '') {
					$decoded_body = json_decode($raw_response);
				}
				if (is_object($decoded_body) && isset($decoded_body->Errors) && $decoded_body->Errors !== '' && $decoded_body->Errors !== null) {
					$response->Errors = is_string($decoded_body->Errors) ? $decoded_body->Errors : json_encode($decoded_body->Errors);
				} elseif ($info['http_code'] == 401 || $info['http_code'] == 404 || $info['http_code'] == 403) {
					$response->Errors = "Please check the API Key and Password";
				} else {
					$response->Errors = 'Error connecting to eWAY: ' . $info['http_code'];
				}
				$response = json_encode($response);
			}
		}

		curl_close($ch);

		return $response;
	}

	private function getTransactions($eway_order_id) {
		$qry = $this->db->query("SELECT * FROM `" . DB_PREFIX . "eway_transactions` WHERE `eway_order_id` = '" . (int)$eway_order_id . "'");

		if ($qry->num_rows) {
			return $qry->rows;
		} else {
			return false;
		}
	}

	public function addTransaction($eway_order_id, $transactionid, $type, $total, $currency) {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "eway_transactions` SET `eway_order_id` = '" . (int)$eway_order_id . "', `created` = NOW(), `transaction_id` = '" . $this->db->escape($transactionid) . "', `type` = '" . $this->db->escape($type) . "', `amount` = '" . $this->currency->format($total, $currency, false, false) . "'");
	}

	public function getTotalCaptured($eway_order_id) {
		$query = $this->db->query("SELECT SUM(`amount`) AS `total` FROM `" . DB_PREFIX . "eway_transactions` WHERE `eway_order_id` = '" . (int)$eway_order_id . "' AND `type` = 'payment' ");

		return (double)$query->row['total'];
	}

	public function getTotalRefunded($eway_order_id) {
		$query = $this->db->query("SELECT SUM(`amount`) AS `total` FROM `" . DB_PREFIX . "eway_transactions` WHERE `eway_order_id` = '" . (int)$eway_order_id . "' AND `type` = 'refund'");

		return (double)$query->row['total'];
	}

	/**
	 * Get all eWAY orders with OpenCart order and order status for comparison.
	 * Returns rows keyed by order_id: eway data + oc order_status_id, oc status name, and issue flag.
	 *
	 * @param int $start
	 * @param int $limit
	 * @return array
	 */
	public function getEwayOrdersWithOpencartStatus($start = 0, $limit = 20) {
		$start = (int)$start;
		$limit = (int)$limit;

		if ($start < 0) {
			$start = 0;
		}

		if ($limit < 1) {
			$limit = 20;
		}

		$sql = "SELECT e.`order_id`, e.`transaction_id`, e.`amount`, e.`currency_code`, e.`created` AS eway_created,
			o.`order_status_id` AS oc_order_status_id, o.`order_id` AS oc_order_id,
			os.`name` AS oc_order_status_name
			FROM `" . DB_PREFIX . "eway_order` e
			LEFT JOIN `" . DB_PREFIX . "order` o ON (e.`order_id` = o.`order_id`)
			LEFT JOIN `" . DB_PREFIX . "order_status` os ON (o.`order_status_id` = os.`order_status_id` AND o.`language_id` = os.`language_id`)
			ORDER BY e.`order_id` DESC
			LIMIT " . (int)$start . "," . (int)$limit;
		$query = $this->db->query($sql);
		$rows = [];
		foreach ($query->rows as $row) {
			$issue = 'ok';
			if (empty($row['oc_order_id'])) {
				$issue = 'no_oc_order';
			} elseif ((int)$row['oc_order_status_id'] <= 0 || $row['oc_order_status_name'] === null || $row['oc_order_status_name'] === '') {
				$issue = 'no_status';
			}
			$row['issue'] = $issue;
			$rows[] = $row;
		}
		return $rows;
	}

	public function getTotalEwayOrders(): int {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "eway_order`");

		return (int)$query->row['total'];
	}

	/**
	 * eWAY Rapid: same as SDK $client->queryTransaction($accessCode) — GET /AccessCode/{AccessCode}
	 *
	 * @see https://eway.io/api-v3/?php#access-code-query
	 */
	public function queryTransaction(string $access_code) {
		$url = $this->getAccessCodeRequestUrl($access_code);

		$response = $this->sendCurl($url, '', false);

		if ($response === '' || $response === null) {
			return null;
		}

		return json_decode($response);
	}

	/**
	 * Transaction query by Transaction ID (fallback when AccessCode is not stored).
	 *
	 * @see https://eway.io/api-v3/?php#transaction-query
	 */
	public function queryTransactionByTransactionId(string $transaction_id) {
		$url = $this->getTransactionRequestUrl($transaction_id);

		$response = $this->sendCurl($url, '', false);

		if ($response === '' || $response === null) {
			return null;
		}

		return json_decode($response);
	}

	/**
	 * eWAY Rapid query by InvoiceReference (SDK: queryInvoiceReference).
	 */
	public function queryInvoiceReference(string $invoice_reference) {
		$eway_username = html_entity_decode($this->config->get('payment_eway_username'), ENT_QUOTES, 'UTF-8');
		$eway_password = html_entity_decode($this->config->get('payment_eway_password'), ENT_QUOTES, 'UTF-8');
		$eway_test = (bool)$this->config->get('payment_eway_test');

		$client = new \Opencart\System\Library\Eway($eway_username, $eway_password, $eway_test);
		$result = $client->queryInvoiceReference($invoice_reference);

		if ($result === false) {
			$error = $client->getError();
			$output = new \stdClass();
			$output->Errors = isset($error['message']) ? (string)$error['message'] : 'Unknown eWAY error';

			return $output;
		}

		return json_decode(json_encode($result));
	}

	/**
	 * Get OpenCart orders that still have missing status (order_status_id = 0).
	 *
	 * @param int $start
	 * @param int $limit
	 * @return array<int, array<string, mixed>>
	 */
	public function getOrdersWithMissingStatus(int $start = 0, int $limit = 20): array {
		$start = max(0, $start);
		$limit = max(1, min(1000, $limit));

		$sql = "SELECT o.`order_id`, o.`firstname`, o.`lastname`, o.`email`, o.`payment_method`, o.`total`, o.`currency_code`, o.`date_added`
			FROM `" . DB_PREFIX . "order` o
			WHERE o.`order_status_id` = 0
				AND o.`payment_method` LIKE '%eway.eway%'
				AND TRIM(COALESCE(o.`email`, '')) <> ''
				AND TRIM(COALESCE(o.`firstname`, '')) <> ''
				AND TRIM(COALESCE(o.`lastname`, '')) <> ''
			ORDER BY o.`order_id` DESC
			LIMIT " . (int)$start . ", " . (int)$limit;

		$query = $this->db->query($sql);

		return $query->rows;
	}

	public function getTotalOrdersWithMissingStatus(): int {
		$sql = "SELECT COUNT(*) AS `total`
			FROM `" . DB_PREFIX . "order` o
			WHERE o.`order_status_id` = 0
				AND o.`payment_method` LIKE '%eway.eway%'
				AND TRIM(COALESCE(o.`email`, '')) <> ''
				AND TRIM(COALESCE(o.`firstname`, '')) <> ''
				AND TRIM(COALESCE(o.`lastname`, '')) <> ''";

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Rows from {@see saveSettlementTransaction()} for the payments report.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getSettlementsForPaymentsList(int $start = 0, int $limit = 20): array {
		$start = max(0, $start);
		$limit = max(1, min(1000, $limit));

		$query = $this->db->query(
			"SELECT * FROM `" . DB_PREFIX . "eway_settlements`
			ORDER BY COALESCE(`transaction_datetime`, `date_added`) DESC, `eway_settlement_id` DESC
			LIMIT " . (int)$start . ", " . (int)$limit
		);

		return $query->rows;
	}

	public function getTotalSettlements(): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "eway_settlements`");

		return (int)$query->row['total'];
	}

	/**
	 * Count "missing order status" rows shown by the payments report.
	 * Mirrors payments screen logic where missing means no status label.
	 */
	public function getTotalMissingOrdersForPaymentsList(): int {
		$query = $this->db->query(
			"SELECT COUNT(*) AS `total`
			FROM `" . DB_PREFIX . "eway_settlements` es
			LEFT JOIN `" . DB_PREFIX . "order` o
				ON o.`order_id` = CAST(es.`invoice_number` AS UNSIGNED)
			LEFT JOIN `" . DB_PREFIX . "order_status` os
				ON (o.`order_status_id` = os.`order_status_id` AND os.`language_id` = '" . (int)$this->config->get('config_language_id') . "')
			WHERE es.`invoice_number` REGEXP '^[0-9]+$'
				AND (o.`order_id` IS NULL OR TRIM(COALESCE(os.`name`, '')) = '')"
		);

		return (int)$query->row['total'];
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getOrderBriefForPayments(int $order_id): array {
		if ($order_id < 1) {
			return array();
		}

		$query = $this->db->query(
			"SELECT o.`order_id`, o.`firstname`, o.`lastname`, o.`email`, o.`payment_method`, o.`date_added`,
				o.`order_status_id`,
				IFNULL(os.`name`, '') AS `order_status_name`
			FROM `" . DB_PREFIX . "order` o
			LEFT JOIN `" . DB_PREFIX . "order_status` os
				ON (o.`order_status_id` = os.`order_status_id` AND os.`language_id` = '" . (int)$this->config->get('config_language_id') . "')
			WHERE o.`order_id` = '" . (int)$order_id . "'
			LIMIT 1"
		);

		return $query->num_rows ? $query->row : array();
	}

	/**
	 * @param int $limit Max rows to fetch (each may trigger an API call).
	 * @return array<int, array<string, mixed>>
	 */
	public function getEwayOrdersForPaymentReport(int $limit = 100): array {
		$limit = max(1, min(500, $limit));

		$query = $this->db->query(
			"SELECT `order_id`, `transaction_id`, `amount`, `currency_code`, `created`, `debug_data` FROM `"
			. DB_PREFIX . "eway_order` ORDER BY `order_id` DESC LIMIT " . (int)$limit
		);

		return $query->rows;
	}

	/**
	 * Rapid SDK equivalent: $client->settlementSearch([ 'ReportMode' => Both, 'SettlementDate' => 'YYYY-MM-DD' ])
	 *
	 * @see https://eway.io/api-v3/?php#settlement-search
	 */
	public function searchSettlement(string $settlement_date, string $report_mode = 'Both') {
		$query = http_build_query([
			'SettlementDate' => $settlement_date,
			'ReportMode'     => $report_mode,
		], '', '&', PHP_QUERY_RFC3986);

		$url = $this->getApiHost() . '/Search/Settlement?' . $query;

		$response = $this->sendCurl($url, '', false);

		if ($response === '' || $response === null) {
			return null;
		}

		return json_decode($response);
	}

	/**
	 * Fetch full transaction detail from /Transaction/{id}
	 */
	public function queryTransactionById(string $transaction_id) {
		$transaction_id = trim($transaction_id);

		if ($transaction_id === '') {
			return null;
		}

		$url = $this->getTransactionRequestUrl($transaction_id);
		$response = $this->sendCurl($url, '', false);

		if ($response === '' || $response === null) {
			return null;
		}

		return json_decode($response);
	}

	/**
	 * Run settlement search + optional transaction detail + DB persist for each day (same logic as admin settlements UI).
	 *
	 * @param array<int, string> $days Y-m-d
	 * @param array<string, string> $texts Keys: text_no_response, text_transaction_lookup_failed (sprintf: id, detail)
	 * @return array{
	 *   warnings: array<int, string>,
	 *   transaction_warnings: array<int, string>,
	 *   summaries: array<int, array<string, string>>,
	 *   settlement_transactions: array<int, array<string, string>>,
	 *   settlement_has_rows: bool,
	 *   persisted: int
	 * }
	 */
	public function runSettlementSync(array $days, array $texts = array()): array {
		$texts += array(
			'text_no_response' => 'No response from eWAY.',
			'text_transaction_lookup_failed' => 'Transaction ID %s: %s',
		);

		$warnings = array();
		$transaction_detail_warnings = array();
		$summaries = array();
		$settlement_transactions = array();
		$transaction_detail_cache = array();
		$persisted = 0;

		foreach ($days as $day) {
			$result = $this->searchSettlement($day, 'Both');

			if ($result === null) {
				$warnings[] = $day . ': ' . $texts['text_no_response'];

				continue;
			}

			if ($this->settlementEwayHasBlockingErrors($result)) {
				$warnings[] = $day . ': ' . $this->settlementFormatEwayErrors($result->Errors);

				continue;
			}

			if (!empty($result->SettlementSummaries)) {
				$summaries_batch = $result->SettlementSummaries;

				if (is_object($summaries_batch)) {
					$summaries_batch = array($summaries_batch);
				}

				if (is_array($summaries_batch)) {
					foreach ($summaries_batch as $s) {
						if (!is_object($s)) {
							continue;
						}

						$summaries[] = array(
							'query_date' => $day,
							'settlement_id' => isset($s->SettlementID) ? (string)$s->SettlementID : '',
							'currency_code' => isset($s->CurrencyCode) ? (string)$s->CurrencyCode : '',
							'total_credit' => isset($s->TotalCredit) ? number_format((int)$s->TotalCredit / 100, 2, '.', '') : '',
							'total_debit' => isset($s->TotalDebit) ? number_format((int)$s->TotalDebit / 100, 2, '.', '') : '',
							'total_balance' => isset($s->TotalBalance) ? number_format((int)$s->TotalBalance / 100, 2, '.', '') : '',
						);
					}
				}
			}

			if (!empty($result->SettlementTransactions)) {
				$txns = $result->SettlementTransactions;

				if (is_object($txns)) {
					$txns = array($txns);
				}

				if (is_array($txns)) {
					foreach ($txns as $t) {
						if (!is_object($t)) {
							continue;
						}

						$transaction_id = isset($t->TransactionID) ? (string)$t->TransactionID : '';
						$transaction_detail = null;

						if ($transaction_id !== '') {
							if (!array_key_exists($transaction_id, $transaction_detail_cache)) {
								$detail = $this->queryTransactionById($transaction_id);
								$transaction_detail_cache[$transaction_id] = $detail;

								if ($detail === null) {
									$transaction_detail_warnings[] = sprintf(
										$texts['text_transaction_lookup_failed'],
										$transaction_id,
										$texts['text_no_response']
									);
								} elseif ($this->settlementEwayHasBlockingErrors($detail)) {
									$transaction_detail_warnings[] = sprintf(
										$texts['text_transaction_lookup_failed'],
										$transaction_id,
										$this->settlementFormatEwayErrors($detail->Errors)
									);
								}
							}

							$transaction_detail = $transaction_detail_cache[$transaction_id];
						}

						$invoice_reference = $this->settlementMerchantReferences($t, $transaction_detail);
						$invoice_number = $this->settlementInvoiceNumber($t, $transaction_detail);
						$transaction_datetime = $this->settlementFormatJsonDate(isset($t->TransactionDateTime) ? $t->TransactionDateTime : '');

						$settlement_transactions[] = array(
							'query_date' => $day,
							'transaction_id' => $transaction_id,
							'txn_reference' => isset($t->TxnReference) ? (string)$t->TxnReference : '',
							'invoice_reference' => $invoice_reference,
							'invoice_number' => $invoice_number,
							'amount' => isset($t->Amount) ? number_format((int)$t->Amount / 100, 2, '.', '') : '',
							'currency_code' => isset($t->CurrencyCode) ? (string)$t->CurrencyCode : '',
							'card_type' => isset($t->CardType) ? (string)$t->CardType : '',
							'transaction_type' => isset($t->TransactionType) ? (string)$t->TransactionType : '',
							'transaction_datetime' => $transaction_datetime,
						);

						if ($transaction_id !== '' && $this->isSettlementPersistAllowedForInvoiceNumber($invoice_number)) {
							$this->saveSettlementTransaction(array(
								'query_date' => $day,
								'settlement_id' => isset($t->SettlementID) ? (string)$t->SettlementID : '',
								'transaction_id' => $transaction_id,
								'txn_reference' => isset($t->TxnReference) ? (string)$t->TxnReference : '',
								'invoice_reference' => $invoice_reference,
								'invoice_number' => $invoice_number,
								'amount' => isset($t->Amount) ? ((int)$t->Amount / 100) : 0,
								'currency_code' => isset($t->CurrencyCode) ? (string)$t->CurrencyCode : '',
								'card_type' => isset($t->CardType) ? (string)$t->CardType : '',
								'transaction_type' => isset($t->TransactionType) ? (string)$t->TransactionType : '',
								'transaction_datetime' => $transaction_datetime,
								'raw_data' => json_encode(array(
									'settlement_transaction' => $t,
									'transaction_detail' => $transaction_detail,
								)),
							));
							$persisted++;
						}
					}
				}
			}
		}

		return array(
			'warnings' => $warnings,
			'transaction_warnings' => $transaction_detail_warnings,
			'summaries' => $summaries,
			'settlement_transactions' => $settlement_transactions,
			'settlement_has_rows' => $summaries !== array() || $settlement_transactions !== array(),
			'persisted' => $persisted,
		);
	}

	private function settlementEwayHasBlockingErrors($result): bool {
		if (!$result || !isset($result->Errors)) {
			return false;
		}

		$errors = $result->Errors;

		if ($errors === null || $errors === '') {
			return false;
		}

		if (is_array($errors) && $errors === array()) {
			return false;
		}

		return true;
	}

	private function settlementFormatEwayErrors($errors): string {
		if ($errors === null || $errors === '') {
			return '';
		}

		if (is_string($errors)) {
			return $errors;
		}

		if (is_array($errors)) {
			$parts = array();

			foreach ($errors as $item) {
				if (is_object($item)) {
					$code = isset($item->ErrorCode) ? (string)$item->ErrorCode : '';
					$msg = isset($item->Message) ? (string)$item->Message : '';
					$parts[] = trim($code . ($code !== '' && $msg !== '' ? ': ' : '') . $msg);
				} elseif (is_string($item) && $item !== '') {
					$parts[] = $item;
				}
			}

			$parts = array_filter($parts);

			return $parts !== array() ? implode('; ', $parts) : '';
		}

		return json_encode($errors);
	}

	private function settlementMerchantReferences($t, $transaction_detail = null): string {
		if (!is_object($t)) {
			return '';
		}

		$invoice_reference = isset($t->InvoiceReference) ? trim((string)$t->InvoiceReference) : '';
		$invoice_number = isset($t->InvoiceNumber) ? trim((string)$t->InvoiceNumber) : '';
		$your_ref = isset($t->YourReferenceNumber) ? trim((string)$t->YourReferenceNumber) : '';
		$merchant_ref = isset($t->MerchantReference) ? trim((string)$t->MerchantReference) : '';
		$reference = isset($t->Reference) ? trim((string)$t->Reference) : '';

		if (is_object($transaction_detail)) {
			if ($invoice_reference === '' && isset($transaction_detail->InvoiceReference)) {
				$invoice_reference = trim((string)$transaction_detail->InvoiceReference);
			}

			if ($invoice_number === '' && isset($transaction_detail->InvoiceNumber)) {
				$invoice_number = trim((string)$transaction_detail->InvoiceNumber);
			}

			if ($invoice_reference === '' && isset($transaction_detail->Payment) && is_object($transaction_detail->Payment) && isset($transaction_detail->Payment->InvoiceReference)) {
				$invoice_reference = trim((string)$transaction_detail->Payment->InvoiceReference);
			}

			if ($invoice_number === '' && isset($transaction_detail->Payment) && is_object($transaction_detail->Payment) && isset($transaction_detail->Payment->InvoiceNumber)) {
				$invoice_number = trim((string)$transaction_detail->Payment->InvoiceNumber);
			}
		}

		$your = $invoice_reference !== '' ? $invoice_reference : ($your_ref !== '' ? $your_ref : ($merchant_ref !== '' ? $merchant_ref : ($reference !== '' ? $reference : '')));

		if ($your !== '' && $invoice_number !== '' && $invoice_number !== $your) {
			return $your . ' · ' . $invoice_number;
		}

		if ($your !== '') {
			return $your;
		}

		return $invoice_number;
	}

	private function settlementInvoiceNumber($t, $transaction_detail = null): string {
		$invoice_number = is_object($t) && isset($t->InvoiceNumber) ? trim((string)$t->InvoiceNumber) : '';

		if ($invoice_number === '' && is_object($transaction_detail)) {
			if (isset($transaction_detail->InvoiceNumber)) {
				$invoice_number = trim((string)$transaction_detail->InvoiceNumber);
			} elseif (isset($transaction_detail->Payment) && is_object($transaction_detail->Payment) && isset($transaction_detail->Payment->InvoiceNumber)) {
				$invoice_number = trim((string)$transaction_detail->Payment->InvoiceNumber);
			} elseif (isset($transaction_detail->Transactions) && is_array($transaction_detail->Transactions) && isset($transaction_detail->Transactions[0]) && is_object($transaction_detail->Transactions[0]) && isset($transaction_detail->Transactions[0]->InvoiceNumber)) {
				$invoice_number = trim((string)$transaction_detail->Transactions[0]->InvoiceNumber);
			} elseif (isset($transaction_detail->Transactions) && is_array($transaction_detail->Transactions) && isset($transaction_detail->Transactions[0]) && is_object($transaction_detail->Transactions[0]) && isset($transaction_detail->Transactions[0]->Payment) && is_object($transaction_detail->Transactions[0]->Payment) && isset($transaction_detail->Transactions[0]->Payment->InvoiceNumber)) {
				$invoice_number = trim((string)$transaction_detail->Transactions[0]->Payment->InvoiceNumber);
			}
		}

		return $invoice_number;
	}

	private function settlementFormatJsonDate($value): string {
		if (is_string($value) && preg_match('/\\/Date\\((\\d+)\\)\\//', $value, $m)) {
			return date('Y-m-d H:i:s', (int)($m[1] / 1000));
		}

		return $value !== null && $value !== '' ? (string)$value : '';
	}

}