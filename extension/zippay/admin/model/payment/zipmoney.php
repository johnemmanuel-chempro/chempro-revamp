<?php
namespace Opencart\Admin\Model\Extension\Zippay\Payment;

/**
 * Zipmoney Payment Model
 * OpenCart 4.1.0.3 Compatible
 */
class Zipmoney extends \Opencart\System\Engine\Model {

	public function __construct($registry) {
		parent::__construct($registry);

		if (!class_exists('ZipmoneyUtil')) {
			require_once(DIR_EXTENSION . 'zippay/system/library/zipmoney_util.php');
		}
		\ZipmoneyUtil::initialMerchantApi($this->config);
	}

	/**
	 * Install extension - create tables
	 */
	public function install(): void {
		// Create the setting table
		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "zipmoney_setting` (
				  `zipmoney_setting_id` int(11) NOT NULL AUTO_INCREMENT,
				  `zipmoney_setting_type` VARCHAR(128) NOT NULL,
				  `zipmoney_setting_key` VARCHAR(128) NOT NULL,
				  `zipmoney_setting_value` VARCHAR(128) DEFAULT NULL,
				  PRIMARY KEY (`zipmoney_setting_id`)
				) ENGINE=MyISAM DEFAULT COLLATE=utf8_general_ci
		");

		// Check if the order status has been set and insert the required status
		$getStatusScript = "SELECT * FROM %s WHERE `language_id` = '%s' AND `name` = '%s' LIMIT 1;";
		$insertStatusScript = "INSERT INTO %s (`language_id`, `name`) VALUES ('%s', '%s');";

		$language_id = $this->config->get('config_language_id');
		$authorisedStatus = $this->db->query(sprintf($getStatusScript, DB_PREFIX . 'order_status', $language_id, \ZipmoneyUtil::ORDER_STATUS_AUTHORIZED))->row;

		if (empty($authorisedStatus)) {
			$this->db->query(sprintf($insertStatusScript, DB_PREFIX . 'order_status', $language_id, \ZipmoneyUtil::ORDER_STATUS_AUTHORIZED));
		}

		$this->cache->delete('order_status');

		// Create the zipmoney checkout
		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "zipmoney_order` (
			  `zipmoney_order_id` int(11) NOT NULL AUTO_INCREMENT,
			  `order_id` int(11) NOT NULL,
			  `checkout_id` VARCHAR(128) DEFAULT NULL,
			  `charge_id` VARCHAR(128) DEFAULT NULL,
			  `checkout_object` TEXT DEFAULT NULL,
			  PRIMARY KEY (`zipmoney_order_id`)
			) ENGINE=MyISAM DEFAULT COLLATE=utf8_general_ci
		");

		// Create the transactions
		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "zipmoney_transaction` (
			  `zipmoney_transaction_id` INT(11) NOT NULL AUTO_INCREMENT,
			  `order_id` INT(11) NOT NULL,
			  `type` varchar(255),
			  `id` varchar(255),
			  `date_created` DATETIME NOT NULL,
			  `amount` DECIMAL( 10, 2 ) NOT NULL,
			  PRIMARY KEY (`zipmoney_transaction_id`)
			) ENGINE=MyISAM DEFAULT COLLATE=utf8_general_ci;
		");
	}

	/**
	 * Uninstall extension - drop tables
	 */
	public function uninstall(): void {
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "zipmoney_order`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "zipmoney_transaction`");
	}

	/**
	 * Initialize Charges API
	 */
	public function initChargesApi(): \zipMoney\Api\ChargesApi {
		return new \zipMoney\Api\ChargesApi();
	}

	/**
	 * Cancel payment
	 */
	public function cancel(int $orderId, \zipMoney\Api\ChargesApi $chargesApi): array {
		$result = [
			'result' => false
		];

		try {
			// Get order detail
			$this->load->model('sale/order');
			$order = $this->model_sale_order->getOrder($orderId);

			if (empty($order)) {
				// Unable to find the order
				throw new \Exception('ERROR: Unable to find order: ' . $orderId);
			}

			

			// Get the zipmoney order record
			$zipMoneyOrder = \ZipmoneyUtil::getZipMoneyOrderByOrderId($this->db, $orderId);

			\ZipmoneyUtil::log('Cancelling charge...');

			$body = $this->getCaptureChargeRequestBody($zipMoneyOrder);

			\ZipmoneyUtil::log('Request cancelling charge: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($body)));

			$charge = $chargesApi->chargesCancel($zipMoneyOrder['charge_id'], \ZipmoneyUtil::get_uuid());

			\ZipmoneyUtil::log('Received cancelling charge response: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($charge)));

			if ($charge->getState() == 'cancelled') {
				\ZipmoneyUtil::log('Charge cancelled. charge_id: ' . $charge->getId());

				$admin_user_id = $this->user && method_exists($this->user, 'getId') ? (int)$this->user->getId() : 0;
				\ZipmoneyUtil::addOrderHistory(
					$orderId,
					\ZipmoneyUtil::getOrderStatusId($this->db, \ZipmoneyUtil::ORDER_STATUS_CANCELLED),
					"Charge has been successfully cancelled. charge_id: " . $charge->getId(),
					$this->config->get('config_secure'),
					true,
					$admin_user_id
				);

				$result['result'] = true;
			} else {
				\ZipmoneyUtil::log('Failed to cancel charge. charge_id: ' . $charge->getId());
				$result['message'] = 'Failed to cancel charge';
			}

		} catch (\zipMoney\ApiException $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());
			\ZipmoneyUtil::log($exception->getResponseBody());

			$result['message'] = $exception->getCode() . $exception->getMessage();
		} catch (\Exception $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());

			$result['message'] = $exception->getCode() . $exception->getMessage();
		}

		return $result;
	}

	/**
	 * Capture charge
	 */
	public function capture(int $orderId, \zipMoney\Api\ChargesApi $chargesApi): array {
		$result = [
			'result' => false
		];

		try {
			// Get order detail
			$this->load->model('sale/order');
			$order = $this->model_sale_order->getOrder($orderId);

			if (empty($order)) {
				// Unable to find the order
				throw new \Exception('ERROR: Unable to find order: ' . $orderId);
			}

			if ($order['order_status_id'] != \ZipmoneyUtil::getOrderStatusId($this->db, \ZipmoneyUtil::ORDER_STATUS_AUTHORIZED)) {
				// If it's not processing status, then we won't do refund
				throw new \Exception('ERROR: The order: ' . $orderId . ' is not in authorised state.');
			}

			// Get the zipmoney order record
			$zipMoneyOrder = \ZipmoneyUtil::getZipMoneyOrderByOrderId($this->db, $orderId);

			\ZipmoneyUtil::log('Capturing charge...');

			$body = $this->getCaptureChargeRequestBody($zipMoneyOrder);

			\ZipmoneyUtil::log('Request capturing charge: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($body)));

			$charge = $chargesApi->chargesCapture($zipMoneyOrder['charge_id'], $body, \ZipmoneyUtil::get_uuid());

			\ZipmoneyUtil::log('Received capturing charge response: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($charge)));

			if ($charge->getState() == 'captured' || $charge->getState() == 'approved') {
				\ZipmoneyUtil::log('Has captured. charge_id: ' . $charge->getId());
				\ZipmoneyUtil::log($this->config->get('payment_zipmoney_order_status_option'));

				$admin_user_id = $this->user && method_exists($this->user, 'getId') ? (int)$this->user->getId() : 0;
				\ZipmoneyUtil::addOrderHistory(
					$orderId,
					$this->config->get('payment_zipmoney_order_status_option'),
					"Order has been successfully charge. charge_id: " . $charge->getId(),
					$this->config->get('config_secure'),
					true,
					$admin_user_id
				);

				// Create a transaction
				\ZipmoneyUtil::createTransaction(
					$this->db,
					$orderId,
					\ZipmoneyUtil::TRANSACTION_TYPE_CHARGE,
					$charge->getId(),
					$charge->getAmount()
				);

				$result['result'] = true;
			} else {
				\ZipmoneyUtil::log('Charge failed. charge_id: ' . $charge->getId());
				$result['message'] = 'Charge failed';
			}

		} catch (\zipMoney\ApiException $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());
			\ZipmoneyUtil::log($exception->getResponseBody());

			$result['message'] = $exception->getCode() . $exception->getMessage();
		} catch (\Exception $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());

			$result['message'] = $exception->getCode() . $exception->getMessage();
		}

		return $result;
	}

	/**
	 * Get capture charge request body
	 */
	private function getCaptureChargeRequestBody(array $zipMoneyOrder): \zipMoney\Model\CaptureChargeRequest {
		$checkoutObject = json_decode($zipMoneyOrder['checkout_object'], true);

		if (empty($zipMoneyOrder) || empty($checkoutObject)) {
			// Return null if it can't find anything
			throw new \Exception('Unable to find checkout object');
		}

		return new \zipMoney\Model\CaptureChargeRequest(['amount' => \ZipmoneyUtil::roundNumber($checkoutObject['order']['amount'])]);
	}

	/**
	 * Initialize Refund API
	 */
	public function initRefundApi(): \zipMoney\Api\RefundsApi {
		return new \zipMoney\Api\RefundsApi();
	}

	/**
	 * Refund payment
	 */
	public function refund(int $orderId, float $refundAmount, string $refundReason, \zipMoney\Api\RefundsApi $refundsApi, bool $notify = false): array {
		$result = [
			'result' => false
		];

		\ZipmoneyUtil::log('Creating refund...');
		try {
			// Get order detail
			$this->load->model('sale/order');
			$order = $this->model_sale_order->getOrder($orderId);

			if (empty($order)) {
				// Unable to find the order
				throw new \Exception('ERROR: Unable to find order: ' . $orderId);
			}

			// Get the zipmoney order record
			$zipMoneyOrder = \ZipmoneyUtil::getZipMoneyOrderByOrderId($this->db, $orderId);

			if (empty($zipMoneyOrder) || empty($zipMoneyOrder['charge_id'])) {
				throw new \Exception('ERROR: No Zip charge found for this order. Refunds require a captured charge.');
			}

			// Create the refund object
			$createRefundRequest = $this->getRefundRequestBody($zipMoneyOrder, $refundReason, $refundAmount);

			\ZipmoneyUtil::log('Request refund: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($createRefundRequest)));

			$refundResponse = $refundsApi->refundsCreate($createRefundRequest, \ZipmoneyUtil::get_uuid());
			\ZipmoneyUtil::log('Received refund response: ' . json_encode(\zipMoney\ObjectSerializer::sanitizeForSerialization($createRefundRequest)));

			// Create a transaction
			\ZipmoneyUtil::createTransaction($this->db, $orderId, \ZipmoneyUtil::TRANSACTION_TYPE_REFUND, $refundResponse->getId(), $refundAmount * -1);

			// Update order status and add order history directly in admin (full refund = 11, partial = 36, with user_id)
			$admin_user_id = $this->user && method_exists($this->user, 'getId') ? (int)$this->user->getId() : 0;
			$is_full_refund = (\ZipmoneyUtil::getOrderAvailableFund($this->db, $orderId) <= 0);
			$order_status_id = $is_full_refund ? 11 : 36;
			$comment = $is_full_refund
				? sprintf("Order fully refunded. Amount: $%s. Reason: %s. Refund id: %s.", $refundAmount, $refundReason, $refundResponse->getId())
				: sprintf("Order partially refunded. Amount: $%s. Reason: %s. Refund id: %s.", $refundAmount, $refundReason, $refundResponse->getId());

			$this->db->query("UPDATE `" . DB_PREFIX . "order` SET `order_status_id` = '" . (int)$order_status_id . "' WHERE `order_id` = '" . (int)$orderId . "'");
			$this->db->query("INSERT INTO `" . DB_PREFIX . "order_history` SET `order_id` = '" . (int)$orderId . "', `order_status_id` = '" . (int)$order_status_id . "', `notify` = '" . (int)$notify . "', `comment` = '" . $this->db->escape($comment) . "', `date_added` = NOW(), `user_id` = '" . (int)$admin_user_id . "'");

			$result['result'] = true;
		} catch (\zipMoney\ApiException $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());
			\ZipmoneyUtil::log($exception->getResponseBody());

			$result['message'] = $exception->getCode() . $exception->getMessage();
		} catch (\Exception $exception) {
			\ZipmoneyUtil::log($exception->getCode() . $exception->getMessage());

			$result['message'] = $exception->getCode() . $exception->getMessage();
		}

		return $result;
	}

	/**
	 * Get refund request body
	 */
	private function getRefundRequestBody(array $zipMoneyOrder, string $refundReason, float $refundAmount): \zipMoney\Model\CreateRefundRequest {
		return new \zipMoney\Model\CreateRefundRequest([
			'charge_id' => $zipMoneyOrder['charge_id'],
			'reason' => $refundReason,
			'amount' => $refundAmount
		]);
	}

	/**
	 * Get transactions for order
	 */
	public function getTransactions(int $orderId): array {
		return \ZipmoneyUtil::getOrderTransactions($this->db, $orderId);
	}

	/**
	 * Get order authorized status ID
	 */
	public function getOrderAuthorizedStatusId(): int {
		$status_id = \ZipmoneyUtil::getOrderStatusId(
			$this->db,
			\ZipmoneyUtil::ORDER_STATUS_AUTHORIZED
		);
	
		return (int)($status_id ?? 0);
	}

	/**
	 * Get order available fund
	 */
	public function getOrderAvailableFund(int $orderId): float {
		return \ZipmoneyUtil::getOrderAvailableFund($this->db, $orderId);
	}
}
