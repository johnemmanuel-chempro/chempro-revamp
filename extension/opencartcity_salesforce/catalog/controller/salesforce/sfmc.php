<?php
namespace Opencart\Catalog\Controller\Extension\OpencartcitySalesforce\Salesforce;

/**
 * Process SFMC Journey events for abandoned orders.
 *
 * Finds abandoned orders, creates a minimal Draft Salesforce Order if needed
 * (Account + Order only — no products/line items), then triggers SFMC.
 *
 * GET index.php?route=extension/opencartcity_salesforce/salesforce/sfmc.process&key=YOUR_CLIENT_SECRET
 */
class Sfmc extends \Opencart\System\Engine\Controller {
	public function process(): void {
		$this->response->addHeader('Content-Type: application/json');

		try {
			if (!$this->config->get('module_opc_salesforce_status')) {
				$this->response->setOutput(json_encode(['success' => false, 'error' => 'Salesforce module disabled']));
				return;
			}

			if (!$this->config->get('module_opc_salesforce_sfmc_status')) {
				$this->response->setOutput(json_encode(['success' => false, 'error' => 'SFMC Journey disabled']));
				return;
			}

			$key = isset($this->request->get['key']) ? (string)$this->request->get['key'] : '';
			$expected = (string)$this->config->get('module_opc_salesforce_client_secret');

			if ($expected === '' || $key === '' || !hash_equals($expected, $key)) {
				$this->response->setOutput(json_encode(['success' => false, 'error' => 'Unauthorized']));
				return;
			}

			$rows = $this->getAbandonedOrderRows();

			$this->load->model('checkout/order');
			$this->load->model('account/order');

			$registry = [$this->registry];
			$salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);
			$sfmc = $this->load->library('extension/opencartcity_salesforce/sfmc', $registry);

			$triggered = 0;
			$skipped = 0;
			$failed = 0;

			foreach ($rows as $row) {
				$order_id = (int)$row['order_id'];

				// Already sent to SFMC — skip
				if ($sfmc->hasTriggered($order_id)) {
					$skipped++;
					continue;
				}

				$order_info = $this->model_checkout_order->getOrder($order_id);

				if (!$order_info) {
					$failed++;
					continue;
				}

				// Need a Salesforce Order Id for the Journey payload
				$salesforce_order_id = (string)($row['salesforce_order_id'] ?? '');
				$salesforce_customer_id = (string)($row['salesforce_customer_id'] ?? '');

				if ($salesforce_order_id === '') {
					$salesforce_order_id = $salesforce->syncAbandonedOrderForSfmc($order_info);

					if ((int)($order_info['customer_id'] ?? 0) > 0) {
						$customer_map = $salesforce->getSyncCustomer((int)$order_info['customer_id']);
						$salesforce_customer_id = !empty($customer_map['salesforce_customer_id']) ? (string)$customer_map['salesforce_customer_id'] : $salesforce_customer_id;
					}
				}

				if ($salesforce_order_id === '') {
					$failed++;
					continue;
				}

				// Local map stores Person Account Id; SFMC needs Contact Id
				if ($salesforce_customer_id !== '') {
					$salesforce_customer_id = $salesforce->getPersonContactId($salesforce_customer_id);
				}

				$products = $this->model_account_order->getProducts($order_id);
				$totals = $this->model_account_order->getTotals($order_id);

				try {
					$ok = $sfmc->triggerAbandonedOrderEvent([
						'order_id' => $order_id,
						'customer_id' => (int)($order_info['customer_id'] ?? 0),
						'salesforce_customer_id' => $salesforce_customer_id,
						'salesforce_order_id' => $salesforce_order_id,
						'firstname' => (string)($order_info['firstname'] ?? ''),
						'lastname' => (string)($order_info['lastname'] ?? ''),
						'email' => (string)($order_info['email'] ?? ''),
						'products' => $products,
						'totals' => $totals,
					]);

					if ($ok) {
						$triggered++;
					} else {
						$failed++;
					}
				} catch (\Throwable $e) {
					$this->log->write('SFMC Journey process (order_id=' . $order_id . '): ' . $e->getMessage());
					$failed++;
				}
			}

			$this->response->setOutput(json_encode([
				'success' => true,
				'found' => count($rows),
				'triggered' => $triggered,
				'skipped' => $skipped,
				'failed' => $failed,
			]));
		} catch (\Throwable $e) {
			$this->log->write('SFMC Journey process: ' . $e->getMessage());
			$this->response->setOutput(json_encode(['success' => false, 'error' => 'Server error']));
		}
	}

	/**
	 * Abandoned carts not yet sent to SFMC (status 0, old enough, latest per customer).
	 */
	private function getAbandonedOrderRows(): array {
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

		$sql = "SELECT o.`order_id`, o.`customer_id`, so.`salesforce_order_id`, sc.`salesforce_customer_id`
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

		return $query->rows;
	}
}
