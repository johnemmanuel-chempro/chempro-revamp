<?php
namespace Opencart\Catalog\Controller\Extension\OpencartcitySalesforce\Salesforce;

/**
 * List abandoned carts for Salesforce to pull.
 *
 * GET index.php?route=extension/opencartcity_salesforce/salesforce/abandoned&key=YOUR_CLIENT_SECRET
 */
class Abandoned extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->response->addHeader('Content-Type: application/json');

		try {
			if (!$this->config->get('module_opc_salesforce_status')) {
				$this->response->setOutput(json_encode(['success' => false, 'error' => 'Salesforce module disabled']));
				return;
			}

			$key = isset($this->request->get['key']) ? (string)$this->request->get['key'] : '';
			$expected = (string)$this->config->get('module_opc_salesforce_client_secret');

			if ($expected === '' || $key === '' || !hash_equals($expected, $key)) {
				$this->response->setOutput(json_encode(['success' => false, 'error' => 'Unauthorized']));
				return;
			}

			$minutes = (int)$this->config->get('module_opc_salesforce_abandoned_minutes');

			if ($minutes < 1) {
				$minutes = 30;
			}

			$limit = (int)$this->config->get('module_opc_salesforce_slot');

			if ($limit < 5) {
				$limit = 5;
			}

			if ($limit > 50) {
				$limit = 50;
			}

			// Exclude carts already sent to SFMC so LIMIT moves to the next batch
			$sql = "SELECT o.`order_id`, o.`customer_id`, o.`firstname`, o.`lastname`, o.`email`, o.`telephone`,
					o.`total`, o.`currency_code`, o.`date_added`, o.`date_modified`,
					so.`salesforce_order_id`,
					sc.`salesforce_customer_id`
				FROM `" . DB_PREFIX . "order` o
				INNER JOIN (
					SELECT MAX(`order_id`) AS `order_id`
					FROM `" . DB_PREFIX . "order`
					WHERE `customer_id` > 0
					GROUP BY `customer_id`
				) latest ON latest.`order_id` = o.`order_id`
				LEFT JOIN `" . DB_PREFIX . "salesforce_order` so ON (so.`oc_order_id` = o.`order_id`)
				LEFT JOIN `" . DB_PREFIX . "salesforce_customer` sc ON (sc.`oc_customer_id` = o.`customer_id`)
				LEFT JOIN `" . DB_PREFIX . "salesforce_sfmc_journey` j ON (j.`oc_order_id` = o.`order_id`)
				WHERE o.`order_status_id` = '0'
					AND o.`customer_id` > 0
					AND o.`email` <> ''
					AND o.`date_modified` <= DATE_SUB(NOW(), INTERVAL " . (int)$minutes . " MINUTE)
					AND j.`oc_order_id` IS NULL";

			if ($this->config->get('module_opc_salesforce_abandoned_date')) {
				$sql .= " AND DATE(o.`date_added`) >= DATE('" . $this->db->escape($this->config->get('module_opc_salesforce_abandoned_date')) . "')";
			}

			$sql .= " ORDER BY o.`date_modified` ASC LIMIT " . (int)$limit;

			$query = $this->db->query($sql);

			$orders = [];

			$this->load->model('checkout/order');
			$this->load->model('account/order');

			$registry = [$this->registry];
			$salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

			foreach ($query->rows as $row) {
				$order_id = (int)$row['order_id'];
				$salesforce_order_id = (string)($row['salesforce_order_id'] ?? '');
				$salesforce_customer_id = (string)($row['salesforce_customer_id'] ?? '');

				$order_info = $this->model_checkout_order->getOrder($order_id);

				if (!$order_info) {
					continue;
				}

				$products = $this->model_account_order->getProducts($order_id);
				$totals = $this->model_account_order->getTotals($order_id);

				// Minimal sync for abandoned carts: Account + Draft Order only (no products/line items)
				if ($salesforce_order_id === '') {
					$salesforce_order_id = $salesforce->syncAbandonedOrderForSfmc($order_info);

					if ($salesforce_order_id === '') {
						continue;
					}

					if ((int)$row['customer_id'] > 0) {
						$customer_map = $salesforce->getSyncCustomer((int)$row['customer_id']);
						$salesforce_customer_id = !empty($customer_map['salesforce_customer_id']) ? (string)$customer_map['salesforce_customer_id'] : '';
					}
				}

				// Local map stores Person Account Id; SFMC needs Contact Id
				if ($salesforce_customer_id !== '') {
					$salesforce_customer_id = $salesforce->getPersonContactId($salesforce_customer_id);
				}

				$product_rows = [];

				foreach ($products as $product) {
					$sf_product = $this->db->query("SELECT `salesforce_product_id` FROM `" . DB_PREFIX . "salesforce_product` WHERE `oc_product_id` = " . (int)$product['product_id'] . " LIMIT 1")->row;
					$product['salesforce_product_id'] = $sf_product['salesforce_product_id'] ?? '';
					$product_rows[] = $product;
				}

				$coupon_code = '';

				$coupon_query = $this->db->query("SELECT c.`code` FROM `" . DB_PREFIX . "coupon_history` ch
					LEFT JOIN `" . DB_PREFIX . "coupon` c ON (ch.`coupon_id` = c.`coupon_id`)
					WHERE ch.`order_id` = " . (int)$order_id . "
					ORDER BY ch.`date_added` DESC LIMIT 1");

				if ($coupon_query->num_rows) {
					$coupon_code = (string)$coupon_query->row['code'];
				} else {
					foreach ($totals as $total) {
						if (($total['code'] ?? '') === 'coupon' && preg_match('/\(([^)]+)\)/', (string)$total['title'], $match)) {
							$coupon_code = $match[1];
							break;
						}
					}
				}

				$orders[] = [
					'order_id'               => $order_id,
					'salesforce_order_id'    => $salesforce_order_id,
					'customer_id'            => (int)$row['customer_id'],
					'salesforce_customer_id' => $salesforce_customer_id,
					'firstname'              => $row['firstname'],
					'lastname'               => $row['lastname'],
					'email'                  => $row['email'],
					'telephone'              => $row['telephone'],
					'total'                  => (float)$row['total'],
					'currency_code'          => $row['currency_code'],
					'coupon_code'            => $coupon_code,
					'date_added'             => $row['date_added'],
					'date_modified'          => $row['date_modified'],
					'billing_address'        => [
						'firstname'  => $order_info['payment_firstname'] ?? '',
						'lastname'   => $order_info['payment_lastname'] ?? '',
						'company'    => $order_info['payment_company'] ?? '',
						'address_1'  => $order_info['payment_address_1'] ?? '',
						'address_2'  => $order_info['payment_address_2'] ?? '',
						'city'       => $order_info['payment_city'] ?? '',
						'postcode'   => $order_info['payment_postcode'] ?? '',
						'zone'       => $order_info['payment_zone'] ?? '',
						'zone_code'  => $order_info['payment_zone_code'] ?? '',
						'country'    => $order_info['payment_country'] ?? '',
						'iso_code_2' => $order_info['payment_iso_code_2'] ?? '',
					],
					'shipping_address'       => [
						'firstname'  => $order_info['shipping_firstname'] ?? '',
						'lastname'   => $order_info['shipping_lastname'] ?? '',
						'company'    => $order_info['shipping_company'] ?? '',
						'address_1'  => $order_info['shipping_address_1'] ?? '',
						'address_2'  => $order_info['shipping_address_2'] ?? '',
						'city'       => $order_info['shipping_city'] ?? '',
						'postcode'   => $order_info['shipping_postcode'] ?? '',
						'zone'       => $order_info['shipping_zone'] ?? '',
						'zone_code'  => $order_info['shipping_zone_code'] ?? '',
						'country'    => $order_info['shipping_country'] ?? '',
						'iso_code_2' => $order_info['shipping_iso_code_2'] ?? '',
					],
					'products'               => $product_rows,
					'totals'                 => $totals,
				];
			}

			$this->response->setOutput(json_encode([
				'success' => true,
				'minutes' => $minutes,
				'count'   => count($orders),
				'orders'  => $orders,
			]));
		} catch (\Throwable $e) {
			$this->log->write('Salesforce abandoned API: ' . $e->getMessage());
			$this->response->setOutput(json_encode(['success' => false, 'error' => 'Server error']));
		}
	}
}
