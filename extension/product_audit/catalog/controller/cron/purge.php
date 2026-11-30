<?php
namespace Opencart\Catalog\Controller\Extension\ProductAudit\Cron;

/**
 * Daily retention job. Failures stay inside this job.
 */
class Purge extends \Opencart\System\Engine\Controller {
	public function index(int $cron_id = 0, string $code = '', string $cycle = '', string $date_added = '', string $date_modified = ''): void {
		try {
			$days = (int)$this->config->get('product_audit_retention_days');
			$audit = new \Opencart\System\Library\Extension\ProductAudit\ProductAudit($this->db);
			$audit->purge($days);
		} catch (\Throwable $e) {
			try {
				if ($this->registry->has('log')) {
					$message = $e->getMessage();
					$this->log->write('Product audit purge skipped: ' . substr($message, 0, 500));
				}
			} catch (\Throwable $ignored) {
			}
		}
	}
}
