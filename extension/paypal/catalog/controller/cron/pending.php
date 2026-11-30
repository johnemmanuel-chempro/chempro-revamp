<?php
namespace Opencart\Catalog\Controller\Extension\PayPal\Cron;

/**
 * OpenCart cron (Extensions → Cron Jobs): action extension/paypal/cron/pending, cycle hour.
 */
class Pending extends \Opencart\System\Engine\Controller {
	public function index(int $cron_id = 0, string $code = '', string $cycle = '', string $date_added = '', string $date_modified = ''): void {
		try {
			$this->load->model('extension/paypal/payment/paypal');
			$this->model_extension_paypal_payment_paypal->syncPendingOrders(50, 0, true);
		} catch (\Throwable $e) {
			try {
				if ($this->registry->has('log')) {
					$this->log->write('PayPal pending sync skipped: ' . substr($e->getMessage(), 0, 500));
				}
			} catch (\Throwable $ignored) {
			}
		}
	}
}
