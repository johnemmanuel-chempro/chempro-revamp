<?php
namespace Opencart\Catalog\Model\Extension\Eway\Payment;

/**
 * Settlement search + persist for catalog/cron (no admin model dependency).
 */
class EwaySettlement extends \Opencart\System\Engine\Model {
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
	 * Persist only when InvoiceNumber matches an OpenCart order_id and that order is missing status (0) or status 38.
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

	private function getApiHost(): string {
		return $this->config->get('payment_eway_test')
			? 'https://api.sandbox.ewaypayments.com'
			: 'https://api.ewaypayments.com';
	}

	private function getTransactionRequestUrl(string $transaction_id): string {
		return $this->getApiHost() . '/Transaction/' . rawurlencode($transaction_id);
	}

	/**
	 * eWAY Rapid GET/POST (aligned with admin payment model sendCurl).
	 *
	 * @param mixed $data
	 */
	private function settlementCurl(string $url, $data, bool $is_post = true): string {
		$ch = curl_init($url);

		if ($ch === false) {
			return json_encode((object)['Errors' => 'cURL init failed: ' . $url]);
		}

		$eway_username = html_entity_decode($this->config->get('payment_eway_username'), ENT_QUOTES, 'UTF-8');
		$eway_password = html_entity_decode($this->config->get('payment_eway_password'), ENT_QUOTES, 'UTF-8');

		curl_setopt($ch, CURLOPT_HTTPHEADER, array(
			'Content-Type: application/json',
			'X-EWAY-APIVERSION: 47'
		));
		curl_setopt($ch, CURLOPT_USERPWD, $eway_username . ':' . $eway_password);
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
			$response->Errors = 'POST Error: ' . curl_error($ch) . ' URL: ' . $url;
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
					$response->Errors = 'Please check the API Key and Password';
				} else {
					$response->Errors = 'Error connecting to eWAY: ' . $info['http_code'];
				}
				$response = json_encode($response);
			}
		}

		curl_close($ch);

		return $response;
	}

	public function searchSettlement(string $settlement_date, string $report_mode = 'Both') {
		$query = http_build_query([
			'SettlementDate' => $settlement_date,
			'ReportMode'     => $report_mode,
		], '', '&', PHP_QUERY_RFC3986);

		$url = $this->getApiHost() . '/Search/Settlement?' . $query;

		$response = $this->settlementCurl($url, '', false);

		if ($response === '' || $response === null) {
			return null;
		}

		return json_decode($response);
	}

	public function queryTransactionById(string $transaction_id) {
		$transaction_id = trim($transaction_id);

		if ($transaction_id === '') {
			return null;
		}

		$url = $this->getTransactionRequestUrl($transaction_id);
		$response = $this->settlementCurl($url, '', false);

		if ($response === '' || $response === null) {
			return null;
		}

		return json_decode($response);
	}

	/**
	 * @param array<int, string> $days
	 * @param array<string, string> $texts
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
