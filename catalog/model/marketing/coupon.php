<?php
namespace Opencart\Catalog\Model\Marketing;
/**
 * Class Coupon
 *
 * Can be called using $this->load->model('marketing/coupon');
 *
 * @package Opencart\Catalog\Model\Marketing
 */
class Coupon extends \Opencart\System\Engine\Model {
	/**
	 * Get Coupon
	 *
	 * @param string $code
	 *
	 * @return array<string, mixed>
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $coupon_info = $this->model_marketing_coupon->getCoupon($code);
	 */
	public function getCoupon(string $code): array {
		$status = true;

		$coupon_info = $this->model_marketing_coupon->getCouponByCode($code);
		$cart_total = 0;
		if ($coupon_info && ($coupon_info['date_start'] == '0000-00-00' || strtotime($coupon_info['date_start']) < strtotime(date('Y-m-d H:i:s'))) && ($coupon_info['date_end'] == '0000-00-00' || strtotime($coupon_info['date_end']) > strtotime(date('Y-m-d H:i:s')))) {
			

			if(isset($this->session->data['shipping_method']['cost'])){
				$cart_total = $this->cart->getTotal() + $this->session->data['shipping_method']['cost'];
			} else {
				$cart_total = $this->cart->getTotal();
			}


			if ($coupon_info['total'] > $cart_total) {
				$status = false;
			}

			$coupon_total = $this->model_marketing_coupon->getTotalHistories($coupon_info['coupon_id']);

			if ($coupon_info['uses_total'] > 0 && ($coupon_total >= $coupon_info['uses_total'])) {
				$status = false;
			}

			if ($coupon_info['logged'] && !$this->customer->getId()) {
				$status = false;
			}

			// New user only (new_user_only = 1): only newly registered customers (logged in, zero orders) can use
			if (!empty($coupon_info['new_user_only'])) {
				if (!$this->customer->getId()) {
					$status = false; // Must be logged in (registered) to use this coupon
				} else {
					$this->load->model('account/order');
					if ($this->model_account_order->getTotalOrders() > 0) {
						$status = false; // Only customers with no completed orders can use
					}
				}
			}

			if ($this->customer->getId()) {
				$customer_total = $this->model_marketing_coupon->getTotalHistoriesByCustomerId($coupon_info['coupon_id'], $this->customer->getId());

				if ($coupon_info['uses_customer'] > 0 && ($customer_total >= $coupon_info['uses_customer'])) {
					$status = false;
				}
			}

			// Products
			$coupon_product_data = $this->getProducts($coupon_info['coupon_id']);

			// Categories
			$coupon_category_data = $this->getCategories($coupon_info['coupon_id']);

			// Exclude Products
			$coupon_exclude_product_data = $this->getExcludeProducts($coupon_info['coupon_id']);

			// Exclude Categories
			$coupon_exclude_category_data = $this->getExcludeCategories($coupon_info['coupon_id']);

			$product_data = [];

			// If includes are set, only allow included products/categories.
			// If no includes are set but exclusions are set, allow everything except excluded.
			if ($coupon_product_data || $coupon_category_data || $coupon_exclude_product_data || $coupon_exclude_category_data) {
				$this->load->model('catalog/product');

				foreach ($this->cart->getProducts() as $product) {
					$product_id = (int)$product['product_id'];

					$allowed = true;

					// Inclusion rules
					if ($coupon_product_data || $coupon_category_data) {
						$allowed = false;

						if (in_array($product_id, $coupon_product_data)) {
							$allowed = true;
						} else {
							foreach ($coupon_category_data as $category_id) {
								$product_total = $this->model_catalog_product->getTotalCategoriesByCategoryId($product_id, $category_id);

								if ($product_total) {
									$allowed = true;
									break;
								}
							}
						}
					}

					// Exclusion rules
					if ($allowed) {
						if (in_array($product_id, $coupon_exclude_product_data)) {
							$allowed = false;
						} else {
							foreach ($coupon_exclude_category_data as $category_id) {
								$product_total = $this->model_catalog_product->getTotalCategoriesByCategoryId($product_id, $category_id);

								if ($product_total) {
									$allowed = false;
									break;
								}
							}
						}
					}

					if ($allowed && $this->isProductPrescriptionCouponEligible($product)) {
						$product_data[] = $product_id;
					}
				}

				if (!$product_data) {
					$status = false;
				}
			} else {
				foreach ($this->cart->getProducts() as $product) {
					if ($this->isProductPrescriptionCouponEligible($product)) {
						$product_data[] = (int)$product['product_id'];
					}
				}

				if (!$product_data) {
					$status = false;
				}
			}
		} else {
			$status = false;
		}

		if ($status) {
			return ['product' => $product_data] + $coupon_info;
		} else {
			return [];
		}
	}

	/**
	 * Cart lines with prescription_type_id 3, 4, or 8 do not receive coupon discounts (other lines may).
	 *
	 * @param array<string, mixed> $product Cart line / product row including prescription_type_id
	 */
	public function isProductPrescriptionCouponEligible(array $product): bool {
		$blocked_prescription_type_ids = [3, 4, 8];
		$prescription_type_id = (int)($product['prescription_type_id'] ?? 0);

		return !$prescription_type_id || !in_array($prescription_type_id, $blocked_prescription_type_ids, true);
	}

	/**
	 * Get Coupon By Code
	 *
	 * @param string $code
	 *
	 * @return array<string, mixed>
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $coupon_info = $this->model_marketing_coupon->getCouponByCode($code);
	 */
	public function getCouponByCode(string $code): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon` WHERE `code` = '" . $this->db->escape($code) . "' AND `status` = '1'");

		return $query->row;
	}

	/**
	 * Whether this email already has a newsletter welcome coupon log row (past subscription / prior coupon).
	 *
	 * @param string $email
	 * @return bool
	 */
	public function hasNewsletterCouponForEmail(string $email): bool {
		$email = trim($email);

		if ($email === '') {
			return false;
		}

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "newsletter_coupon` WHERE LOWER(`email`) = LOWER('" . $this->db->escape($email) . "') LIMIT 1");

		return !empty($query->num_rows);
	}

	/**
	 * Footer / marketing: email is already an active subscriber (account newsletter on, or guest row with subscribe = 1).
	 *
	 * @param string $email
	 * @return bool
	 */
	public function isEmailAlreadyActiveNewsletterSubscriber(string $email): bool {
		$email = trim($email);

		if ($email === '') {
			return false;
		}

		$esc = $this->db->escape($email);

		$query = $this->db->query("SELECT `customer_id` FROM `" . DB_PREFIX . "customer` WHERE LOWER(`email`) = LOWER('" . $esc . "') AND `newsletter` = '1' LIMIT 1");

		if (!empty($query->num_rows)) {
			return true;
		}

		$query = $this->db->query("SELECT `newsletter_coupon_id` FROM `" . DB_PREFIX . "newsletter_coupon` WHERE LOWER(`email`) = LOWER('" . $esc . "') AND `subscribe` = '1' LIMIT 1");

		return !empty($query->num_rows);
	}

	/**
	 * Create a newsletter-subscription coupon for a customer.
	 *
	 * @param int    $customer_id (optional) customer id this coupon is generated for
	 * @param string $email       (optional) customer email; if empty and customer_id set, loaded from account
	 * @param array  $profile     optional firstname, lastname, contact_number for guest/footer subscribers
	 *
	 * @return array<string, mixed> ['coupon_id' => int, 'code' => string, ...profile fields]
	 */
	public function createNewsletterCouponForCustomer(int $customer_id = 0, string $email = '', array $profile = []): array {
		// Generate unique code NL + 6-character uppercase alphanumeric
		$characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

		do {
			$random = '';

			for ($i = 0; $i < 6; $i++) {
				$random .= $characters[mt_rand(0, strlen($characters) - 1)];
			}

			$code = 'NL' . $random;

			// Ensure the generated code is not already in use (active coupons)
			$existing = $this->getCouponByCode($code);
		} while (!empty($existing));

		$name = 'Newsletter Coupon (Auto-Created): ' . $code;

		$date_start = date('Y-m-d');
		$date_end = date('Y-m-d', strtotime('+5 days'));

		$this->db->query("INSERT INTO `" . DB_PREFIX . "coupon` SET `name` = '" . $this->db->escape($name) . "', `code` = '" . $this->db->escape($code) . "', `discount` = '10', `type` = 'P', `total` = '50', `logged` = '0', `shipping` = '0', `new_user_only` = '0', `date_start` = '" . $this->db->escape($date_start) . "', `date_end` = '" . $this->db->escape($date_end) . "', `uses_total` = '1', `uses_customer` = '1', `status` = '1', `date_added` = NOW()");

		$coupon_id = $this->db->getLastId();

		// Exclude specific categories from auto-created newsletter coupon.
		// Note: getExcludeCategories() will also exclude descendant categories.
		$excluded_category_ids = [71, 459, 549];
		foreach ($excluded_category_ids as $category_id) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "coupon_exclude_category` SET `coupon_id` = '" . (int)$coupon_id . "', `category_id` = '" . (int)$category_id . "'");
		}

		// Resolve email for log row
		if ($email === '' && $customer_id > 0) {
			$this->load->model('account/customer');
			$customer = $this->model_account_customer->getCustomer($customer_id);
			$email = !empty($customer['email']) ? (string)$customer['email'] : '';
		}

		$profile = $this->resolveNewsletterProfile($customer_id, $profile);

		// Log newsletter subscription coupon creation (customer_id + email + subscribe date + coupon status).
		$this->db->query("INSERT INTO `" . DB_PREFIX . "newsletter_coupon` SET `customer_id` = '" . (int)$customer_id . "', `email` = '" . $this->db->escape($email) . "', `firstname` = '" . $this->db->escape($profile['firstname']) . "', `lastname` = '" . $this->db->escape($profile['lastname']) . "', `contact_number` = '" . $this->db->escape($profile['contact_number']) . "', `coupon_id` = '" . (int)$coupon_id . "', `code` = '" . $this->db->escape($code) . "', `status` = '1', `subscribe` = '1', `date_subscribed` = NOW(), `date_added` = NOW()");

		$result = [
			'coupon_id'      => $coupon_id,
			'code'           => $code,
			'firstname'      => $profile['firstname'],
			'lastname'       => $profile['lastname'],
			'contact_number' => $profile['contact_number'],
		];

		$this->syncNewsletterSubscriberToSalesforce($customer_id, $email, $profile, $code);

		return $result;
	}

	/**
	 * Log a newsletter subscription without creating a coupon (e.g. coupons disabled).
	 *
	 * @param int    $customer_id
	 * @param string $email
	 * @param array  $profile
	 *
	 * @return void
	 */
	public function logNewsletterSubscription(int $customer_id = 0, string $email = '', array $profile = []): void {
		$email = trim($email);

		if ($email === '') {
			return;
		}

		$profile = $this->resolveNewsletterProfile($customer_id, $profile);

		$this->db->query("INSERT INTO `" . DB_PREFIX . "newsletter_coupon` SET `customer_id` = '" . (int)$customer_id . "', `email` = '" . $this->db->escape($email) . "', `firstname` = '" . $this->db->escape($profile['firstname']) . "', `lastname` = '" . $this->db->escape($profile['lastname']) . "', `contact_number` = '" . $this->db->escape($profile['contact_number']) . "', `coupon_id` = '0', `code` = '', `status` = '1', `subscribe` = '1', `date_subscribed` = NOW(), `date_added` = NOW()");

		$this->syncNewsletterSubscriberToSalesforce($customer_id, $email, $profile);
	}

	/**
	 * Sync newsletter subscriber to Salesforce (direct call — does not rely on oc_event).
	 *
	 * @param int    $customer_id
	 * @param string $email
	 * @param array  $profile
	 * @param string $welcome_code
	 *
	 * @return void
	 */
	private function syncNewsletterSubscriberToSalesforce(int $customer_id, string $email, array $profile, string $welcome_code = ''): void {
		try {
			if (!$this->config->get('module_opc_salesforce_status')) {
				return;
			}

			$registry = [$this->registry];
			$salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

			$salesforce->syncNewsletterSubscriberToSalesforce($customer_id, $email, $profile, $welcome_code);
		} catch (\Throwable $e) {
			$this->log->write('Salesforce newsletter subscriber sync (email=' . $email . '): ' . $e->getMessage());
		}
	}

	/**
	 * @param int   $customer_id
	 * @param array $profile
	 *
	 * @return array{firstname: string, lastname: string, contact_number: string}
	 */
	private function resolveNewsletterProfile(int $customer_id, array $profile): array {
		$resolved = [
			'firstname'      => trim((string)($profile['firstname'] ?? '')),
			'lastname'       => trim((string)($profile['lastname'] ?? '')),
			'contact_number' => trim((string)($profile['contact_number'] ?? '')),
		];

		if ($customer_id > 0) {
			$this->load->model('account/customer');
			$customer = $this->model_account_customer->getCustomer($customer_id);

			if ($customer) {
				if ($resolved['firstname'] === '' && !empty($customer['firstname'])) {
					$resolved['firstname'] = trim((string)$customer['firstname']);
				}

				if ($resolved['lastname'] === '' && !empty($customer['lastname'])) {
					$resolved['lastname'] = trim((string)$customer['lastname']);
				}

				if ($resolved['contact_number'] === '' && !empty($customer['telephone'])) {
					$resolved['contact_number'] = trim((string)$customer['telephone']);
				}
			}
		}

		return $resolved;
	}

	/**
	 * Send welcome-coupon email to customer after newsletter coupon creation (wdflow / pro_email template).
	 *
	 * Uses pro_email generate() with type wdflow.newsletter_coupon (same pattern as affiliate.approve).
	 *
	 * @param int    $customer_id   Customer ID (0 for guest footer subscribe)
	 * @param string $coupon_code   The created coupon code to include in the email
	 * @param string $send_to_email Optional: send to this address (e.g. footer guest); if empty, uses account email when customer_id set
	 * @param string $firstname     Optional first name when using send_to_email (guest)
	 * @return bool True if email was sent, false otherwise
	 */
	public function sendNewsletterCouponEmail(int $customer_id, string $coupon_code, string $send_to_email = '', string $firstname = ''): bool {
		$to = trim($send_to_email);
		$fn = trim($firstname);

		if ($to === '' && $customer_id > 0) {
			$this->load->model('account/customer');
			$customer = $this->model_account_customer->getCustomer($customer_id);
			$to = trim((string)($customer['email'] ?? ''));
			$fn = trim((string)($customer['firstname'] ?? ''));
		}

		if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
			return false;
		}

		if ($fn === '') {
			$fn = 'there';
		}

		$store_name = html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
		$store_url = $this->config->get('config_url') ?: (defined('HTTP_CATALOG') ? HTTP_CATALOG : '');

		if (!$this->config->get('config_mail_engine')) {
			return false;
		}

		$mail_option = [
			'parameter'     => $this->config->get('config_mail_parameter'),
			'smtp_hostname'  => $this->config->get('config_mail_smtp_hostname'),
			'smtp_username'  => $this->config->get('config_mail_smtp_username'),
			'smtp_password'  => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
			'smtp_port'      => $this->config->get('config_mail_smtp_port'),
			'smtp_timeout'   => $this->config->get('config_mail_smtp_timeout'),
		];

		$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
		$mail->setTo($to);
		$mail->setFrom($this->config->get('config_email'));
		$mail->setSender($store_name);
		$mail->setSubject($store_name . ' - Your welcome coupon');

		$email_params = [
			'type' => 'wdflow.newsletter_coupon',
			'mail' => $mail,
			'data' => [
				'firstname'   => $fn,
				'coupon_code' => $coupon_code,
				'store_name'  => $store_name,
				'store_url'   => $store_url,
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
	 * Get active "new user only" coupon codes (for auto-apply after registration).
	 *
	 * @return array<int, string> coupon codes
	 */
	public function getActiveNewUserOnlyCouponCodes(): array {
		$codes = [];
		$query = $this->db->query("SELECT `code` FROM `" . DB_PREFIX . "coupon` WHERE `status` = '1' AND `new_user_only` = '1' " .
			"AND (`date_start` = '0000-00-00' OR `date_start` < NOW()) AND (`date_end` = '0000-00-00' OR `date_end` > NOW()) ORDER BY `coupon_id` ASC");
		if ($query->num_rows) {
			foreach ($query->rows as $row) {
				$codes[] = $row['code'];
			}
		}
		return $codes;
	}

	/**
	 * Get Products
	 *
	 * Get the record of the coupon product records in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return array<int, int> product records that have coupon ID
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $products = $this->model_marketing_coupon->getProducts($coupon_id);
	 */
	public function getProducts(int $coupon_id): array {
		$product_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon_product` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		foreach ($query->rows as $product) {
			$product_data[] = $product['product_id'];
		}

		return $product_data;
	}

	/**
	 * Get Categories
	 *
	 * Get the record of the coupon category records in the database.
	 *
	 * @param int $coupon_id primary key of the coupon record
	 *
	 * @return array<int, int> category records that have coupon ID
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $categories = $this->model_marketing_coupon->getCategories($coupon_id);
	 */
	public function getCategories(int $coupon_id): array {
		$category_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon_category` `cc` LEFT JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cc`.`category_id` = `cp`.`path_id`) WHERE `cc`.`coupon_id` = '" . (int)$coupon_id . "'");

		foreach ($query->rows as $category) {
			$category_data[] = $category['category_id'];
		}

		return $category_data;
	}

	public function getExcludeProducts(int $coupon_id): array {
		$product_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon_exclude_product` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		foreach ($query->rows as $product) {
			$product_data[] = (int)$product['product_id'];
		}

		return $product_data;
	}

	public function getExcludeCategories(int $coupon_id): array {
		$category_ids = [];

		// Always include the exact excluded category ids.
		$base_query = $this->db->query("SELECT `category_id` FROM `" . DB_PREFIX . "coupon_exclude_category` WHERE `coupon_id` = '" . (int)$coupon_id . "'");

		$base_ids = [];

		foreach ($base_query->rows as $row) {
			$base_id = (int)$row['category_id'];
			if ($base_id) {
				$category_ids[$base_id] = true;
				$base_ids[] = $base_id;
			}
		}

		if (!$base_ids) {
			return [];
		}

		// Also include descendant categories (so excluding a parent category works).
		$in = implode(',', array_map('intval', $base_ids));

		$desc_query = $this->db->query("SELECT DISTINCT `cp`.`category_id` FROM `" . DB_PREFIX . "category_path` `cp` WHERE `cp`.`path_id` IN (" . $in . ")");

		foreach ($desc_query->rows as $row) {
			$cid = (int)$row['category_id'];
			if ($cid) {
				$category_ids[$cid] = true;
			}
		}

		return array_keys($category_ids);
	}

	/**
	 * Add History
	 *
	 * Create a new coupon history record in the database.
	 *
	 * @param int   $coupon_id   primary key of the coupon record
	 * @param int   $order_id    primary key of the order record
	 * @param int   $customer_id primary key of the customer record
	 * @param float $amount
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->addHistory($coupon_id, $order_id, $customer_id, $amount);
	 */
	public function addHistory(int $coupon_id, int $order_id, int $customer_id, float $amount = 0.00): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "coupon_history` SET `coupon_id` = '" . (int)$coupon_id . "', `order_id` = '" . (int)$order_id . "', `customer_id` = '" . (int)$customer_id . "', `amount` = '" . (float)$amount . "', `date_added` = NOW()");
	}

	/**
	 * Delete Coupon Histories By Order ID
	 *
	 * Delete coupon history by order records in the database.
	 *
	 * @param int $order_id primary key of the order record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $this->model_marketing_coupon->deleteHistoriesByOrderId($order_id);
	 */
	public function deleteHistoriesByOrderId(int $order_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "coupon_history` WHERE `order_id` = '" . (int)$order_id . "'");
	}

	/**
	 * Get Total Histories
	 *
	 * Get the total number of total coupon history records in the database.
	 *
	 * @param string $coupon_id primary key of the coupon record
	 *
	 * @return int total number of history records that have coupon ID
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $history_total = $this->model_marketing_coupon->getTotalHistories($coupon_id);
	 */
	public function getTotalHistories(string $coupon_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "coupon_history` `ch` LEFT JOIN `" . DB_PREFIX . "coupon` `c` ON (`ch`.`coupon_id` = `c`.`coupon_id`) WHERE `c`.`coupon_id` = '" . $this->db->escape($coupon_id) . "'");

		return (int)$query->row['total'];
	}

	/**
	 * Get Total Histories By Customer ID
	 *
	 * Get the total number of total coupon history by customer records in the database.
	 *
	 * @param int $coupon_id   primary key of the coupon record
	 * @param int $customer_id primary key of the customer record
	 *
	 * @return int total number of history records that have coupon ID, customer ID
	 *
	 * @example
	 *
	 * $this->load->model('marketing/coupon');
	 *
	 * $history_total = $this->model_marketing_coupon->getTotalHistoriesByCustomerId($coupon_id, $customer_id);
	 */
	public function getTotalHistoriesByCustomerId(int $coupon_id, int $customer_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "coupon_history` `ch` LEFT JOIN `" . DB_PREFIX . "coupon` `c` ON (`ch`.`coupon_id` = `c`.`coupon_id`) WHERE `c`.`coupon_id` = '" . (int)$coupon_id . "' AND `ch`.`customer_id` = '" . (int)$customer_id . "'");

		return (int)$query->row['total'];
	}

	/**
	 * Voucher cards for the cart and checkout.
	 *
	 * Display only. Does not change coupon validation or the session coupon.
	 * A card is included only when every coupon rule is already met: active,
	 * dates, usage, login, cart products, and minimum spend. Personal
	 * newsletter codes are limited to their owner.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getCartCouponOffers(): array {
		try {
			if (!$this->cart->getProducts()) {
				return [];
			}

			$this->ensureShowInCartColumn();

			$offers = [];
			$seen = [];

			foreach ($this->getActiveNewUserOnlyCouponCodes() as $code) {
				$this->pushCartCouponOffer($offers, $seen, $code, 'welcome');
			}

			if ($this->customer->isLogged()) {
				$email = (string)$this->customer->getEmail();
				$customer_id = (int)$this->customer->getId();
				$query = $this->db->query("SELECT `code` FROM `" . DB_PREFIX . "newsletter_coupon` WHERE `code` != '' AND (`customer_id` = '" . $customer_id . "'" . ($email !== '' ? " OR LOWER(`email`) = LOWER('" . $this->db->escape($email) . "')" : "") . ") ORDER BY `newsletter_coupon_id` DESC");

				foreach ($query->rows as $row) {
					$this->pushCartCouponOffer($offers, $seen, (string)$row['code'], 'welcome');
				}
			}

			if ($this->couponColumnExists('show_in_cart')) {
				$query = $this->db->query("SELECT `code` FROM `" . DB_PREFIX . "coupon` WHERE `status` = '1' AND `show_in_cart` = '1' AND `new_user_only` = '0' AND `coupon_id` NOT IN (SELECT `coupon_id` FROM `" . DB_PREFIX . "newsletter_coupon` WHERE `coupon_id` > 0) AND (`date_start` = '0000-00-00' OR `date_start` < NOW()) AND (`date_end` = '0000-00-00' OR `date_end` > NOW()) ORDER BY `coupon_id` ASC");

				foreach ($query->rows as $row) {
					$this->pushCartCouponOffer($offers, $seen, (string)$row['code'], 'promo');
				}
			}

			return array_slice($offers, 0, 5);
		} catch (\Throwable $e) {
			return [];
		}
	}

	/**
	 * @param array<int, array<string, mixed>> $offers
	 * @param array<int, bool>                 $seen
	 */
	private function pushCartCouponOffer(array &$offers, array &$seen, string $code, string $kind): void {
		$code = trim($code);

		if ($code === '') {
			return;
		}

		$coupon = $this->getCouponByCode($code);

		if (!$coupon || empty($coupon['status'])) {
			return;
		}

		$coupon_id = (int)$coupon['coupon_id'];

		if (isset($seen[$coupon_id])) {
			return;
		}

		$offer = $this->buildCartCouponOffer($coupon, $kind);

		if (!$offer) {
			return;
		}

		if ($offer['login'] !== '') {
			foreach ($offers as $existing) {
				if ($existing['login'] !== '') {
					$seen[$coupon_id] = true;

					return;
				}
			}
		}

		$seen[$coupon_id] = true;
		$offers[] = $offer;
	}

	/**
	 * @param array<string, mixed> $coupon
	 *
	 * @return array<string, mixed>|null
	 */
	private function buildCartCouponOffer(array $coupon, string $kind): ?array {
		if (!$this->cartCouponIsActive($coupon)) {
			return null;
		}

		if (!$this->cartCouponHasEligibleProduct((int)$coupon['coupon_id'])) {
			return null;
		}

		$is_welcome = ($kind === 'welcome') || !empty($coupon['new_user_only']);
		$customer_id = (int)$this->customer->getId();

		if (!empty($coupon['new_user_only'])) {
			if (!$customer_id) {
				return null;
			}

			$this->load->model('account/order');

			if ($this->model_account_order->getTotalOrders() > 0) {
				return null;
			}
		}

		if (!empty($coupon['logged']) && !$customer_id) {
			return null;
		}

		if ((float)$coupon['total'] - $this->cartCouponSpendTotal() > 0.0001) {
			return null;
		}

		$applied = isset($this->session->data['coupon']) && strcasecmp((string)$this->session->data['coupon'], (string)$coupon['code']) === 0;

		if ($applied) {
			return $this->formatCartCouponOffer($coupon, $is_welcome ? 'welcome' : 'promo', (string)$coupon['code'], '', 'Applied', false, '');
		}

		return $this->formatCartCouponOffer($coupon, $is_welcome ? 'welcome' : 'promo', (string)$coupon['code'], '', 'Use Coupon', true, '');
	}

	/**
	 * @param array<string, mixed> $coupon
	 *
	 * @return array<string, mixed>
	 */
	private function formatCartCouponOffer(array $coupon, string $kind, string $code, string $detail, string $button, bool $can_apply, string $login): array {
		$currency = $this->session->data['currency'] ?? $this->config->get('config_currency');
		$parts = [];

		if ((float)$coupon['total'] > 0) {
			$parts[] = 'Min. spend ' . $this->currency->format((float)$coupon['total'], $currency);
		}

		if (!empty($coupon['new_user_only'])) {
			$parts[] = 'First order only';
		}

		$valid = '';

		if (!empty($coupon['date_end']) && $coupon['date_end'] != '0000-00-00') {
			$valid = 'Valid until ' . date('j M Y', strtotime((string)$coupon['date_end']));
		}

		if ($coupon['type'] === 'P') {
			$discount = (float)$coupon['discount'];
			$amount = (floor($discount) == $discount ? (string)(int)$discount : rtrim(rtrim(number_format($discount, 2, '.', ''), '0'), '.')) . '%';
		} elseif (!empty($coupon['shipping']) && (float)$coupon['discount'] <= 0) {
			$amount = 'Free delivery';
		} else {
			$amount = $this->currency->format((float)$coupon['discount'], $currency);
		}

		$name = (string)$coupon['name'];

		if ($detail === '') {
			$detail = oc_strlen($name) > 42 ? oc_substr($name, 0, 42) . '...' : $name;
		}

		return [
			'title'     => $kind === 'welcome' ? 'Welcome code' : '',
			'detail'    => $detail,
			'amount'    => $amount,
			'condition' => implode(' · ', $parts),
			'valid'     => $valid,
			'button'    => $button,
			'code'      => $code,
			'can_apply' => $can_apply,
			'applied'   => $button === 'Applied',
			'login'     => $login
		];
	}

	/**
	 * @param array<string, mixed> $coupon
	 */
	private function cartCouponIsActive(array $coupon): bool {
		$now = strtotime(date('Y-m-d H:i:s'));
		$date_start = (string)($coupon['date_start'] ?? '');
		$date_end = (string)($coupon['date_end'] ?? '');

		if (!($date_start === '0000-00-00' || $date_start === '' || strtotime($date_start) < $now)) {
			return false;
		}

		if (!($date_end === '0000-00-00' || $date_end === '' || strtotime($date_end) > $now)) {
			return false;
		}

		if ((int)$coupon['uses_total'] > 0 && $this->getTotalHistories((string)$coupon['coupon_id']) >= (int)$coupon['uses_total']) {
			return false;
		}

		if ($this->customer->isLogged() && (int)$coupon['uses_customer'] > 0 && $this->getTotalHistoriesByCustomerId((int)$coupon['coupon_id'], (int)$this->customer->getId()) >= (int)$coupon['uses_customer']) {
			return false;
		}

		return true;
	}

	private function cartCouponHasEligibleProduct(int $coupon_id): bool {
		$coupon_product_data = $this->getProducts($coupon_id);
		$coupon_category_data = $this->getCategories($coupon_id);
		$coupon_exclude_product_data = $this->getExcludeProducts($coupon_id);
		$coupon_exclude_category_data = $this->getExcludeCategories($coupon_id);
		$restricted = $coupon_product_data || $coupon_category_data || $coupon_exclude_product_data || $coupon_exclude_category_data;

		if ($restricted) {
			$this->load->model('catalog/product');
		}

		foreach ($this->cart->getProducts() as $product) {
			if (!$this->isProductPrescriptionCouponEligible($product)) {
				continue;
			}

			$product_id = (int)$product['product_id'];
			$allowed = true;

			if ($coupon_product_data || $coupon_category_data) {
				$allowed = in_array($product_id, $coupon_product_data);

				if (!$allowed) {
					foreach ($coupon_category_data as $category_id) {
						if ($this->model_catalog_product->getTotalCategoriesByCategoryId($product_id, $category_id)) {
							$allowed = true;
							break;
						}
					}
				}
			}

			if ($allowed && $coupon_exclude_product_data && in_array($product_id, $coupon_exclude_product_data)) {
				$allowed = false;
			}

			if ($allowed && $coupon_exclude_category_data) {
				foreach ($coupon_exclude_category_data as $category_id) {
					if ($this->model_catalog_product->getTotalCategoriesByCategoryId($product_id, $category_id)) {
						$allowed = false;
						break;
					}
				}
			}

			if ($allowed) {
				return true;
			}
		}

		return false;
	}

	private function cartCouponSpendTotal(): float {
		$total = (float)$this->cart->getTotal();

		if (isset($this->session->data['shipping_method']['cost'])) {
			$total += (float)$this->session->data['shipping_method']['cost'];
		}

		return $total;
	}

	private function ensureShowInCartColumn(): bool {
		if ($this->couponColumnExists('show_in_cart')) {
			return true;
		}

		try {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "coupon` ADD `show_in_cart` TINYINT(1) NOT NULL DEFAULT 0");
		} catch (\Throwable $e) {
			return $this->couponColumnExists('show_in_cart', true);
		}

		return $this->couponColumnExists('show_in_cart', true);
	}

	private function couponColumnExists(string $column, bool $refresh = false): bool {
		static $columns = [];

		if ($refresh) {
			unset($columns[$column]);
		}

		if (isset($columns[$column])) {
			return $columns[$column];
		}

		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "coupon` LIKE '" . $this->db->escape($column) . "'");
		$columns[$column] = !empty($query->num_rows);

		return $columns[$column];
	}
}
