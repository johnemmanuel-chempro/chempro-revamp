<?php
namespace Opencart\Catalog\Controller\Cron;

/**
 * Sends queued Amazon shipment updates to Omnivore one at a time.
 *
 * Registered on the OpenCart cron as action cron/omnivore_amazon_shipment, cycle minute.
 * php cron.php must run at least once a minute for the queue to drain.
 */
class OmnivoreAmazonShipment extends \Opencart\System\Engine\Controller {
	/**
	 * @param int    $cron_id
	 * @param string $code
	 * @param string $cycle
	 * @param string $date_added
	 * @param string $date_modified
	 */
	public function index(int $cron_id = 0, string $code = '', string $cycle = '', string $date_added = '', string $date_modified = ''): void {
		@set_time_limit(120);

		$api_file = DIR_EXTENSION . 'omnivore/admin/model/sale/api_order.php';

		if (!is_file($api_file)) {
			$this->writeCronLog('Omnivore Amazon shipment cron: api_order model missing.');

			return;
		}

		require_once $api_file;

		$shippit_file = DIR_EXTENSION . 'omnivore/catalog/controller/catalog/shippit.php';

		if (!is_file($shippit_file)) {
			$this->writeCronLog('Omnivore Amazon shipment cron: Shippit controller missing.');

			return;
		}

		require_once $shippit_file;

		$api = new \Opencart\Admin\Model\Extension\Omnivore\Sale\ApiOrder($this->registry);
		$api->ensureTable();

		$shippit = new \Opencart\Catalog\Controller\Extension\Omnivore\Catalog\Shippit($this->registry);

		$result = $api->processAmazonShipmentQueue(function (array $order_row, array $email_payload) use ($shippit): bool {
			return $shippit->sendShippitTrackingEmail($order_row, $email_payload);
		});

		$sent = (int)$result['sent'];
		$retried = (int)$result['retried'];
		$failed = (int)$result['failed'];
		$throttled = !empty($result['throttled']);
		$locked = !empty($result['locked']);

		if ($sent < 1 && $retried < 1 && $failed < 1 && !$throttled && !$locked) {
			return;
		}

		$this->writeCronLog(
			'Omnivore Amazon shipment cron: sent=' . $sent
			. ' retried=' . $retried
			. ' failed=' . $failed
			. ' throttled=' . ($throttled ? '1' : '0')
			. ' locked=' . ($locked ? '1' : '0')
		);
	}

	private function writeCronLog(string $message): void {
		$log = new \Opencart\System\Library\Log('cron.log');
		$log->write($message);
	}
}
