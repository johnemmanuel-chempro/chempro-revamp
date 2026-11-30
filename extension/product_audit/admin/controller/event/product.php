<?php
namespace Opencart\Admin\Controller\Extension\ProductAudit\Event;

/**
 * Listens to the admin product edit model. Never writes product data.
 * A failure here is logged and swallowed so the product save still commits.
 */
class Product extends \Opencart\System\Engine\Controller {
	/** @var array<int, array<string, mixed>> */
	private static array $snapshots = [];

	/**
	 * admin/model/catalog/product.editProduct/before
	 *
	 * @param array<int, mixed> $args
	 */
	public function before(string &$route, array &$args, &$output = null): void {
		try {
			$productId = (int)($args[0] ?? 0);
			$payload = $args[1] ?? null;

			if ($productId < 1 || !is_array($payload)) {
				return;
			}

			$audit = new \Opencart\System\Library\Extension\ProductAudit\ProductAudit($this->db);
			self::$snapshots[$productId] = $audit->snapshot($productId, $payload);
		} catch (\Throwable $e) {
			unset(self::$snapshots[(int)($args[0] ?? 0)]);
			$this->silence($e);
		}
	}

	/**
	 * admin/model/catalog/product.editProduct/after
	 *
	 * The product write has already finished. This appends the delta to the log file.
	 *
	 * @param array<int, mixed> $args
	 */
	public function after(string &$route, array &$args, &$output = null): void {
		$productId = (int)($args[0] ?? 0);

		try {
			$payload = $args[1] ?? null;
			$before = self::$snapshots[$productId] ?? null;
			unset(self::$snapshots[$productId]);

			if ($productId < 1 || !is_array($payload) || !is_array($before)) {
				return;
			}

			$audit = new \Opencart\System\Library\Extension\ProductAudit\ProductAudit($this->db);
			$changes = $audit->diff($before, $payload);

			if (!$changes) {
				return;
			}

			$audit->insert($productId, $this->actorId(), $this->actorName(), $this->actorIp(), $changes);
		} catch (\Throwable $e) {
			unset(self::$snapshots[$productId]);
			$this->silence($e);
		}
	}

	private function actorId(): int {
		try {
			if (!$this->registry->has('user')) {
				return 0;
			}

			return max(0, (int)$this->user->getId());
		} catch (\Throwable $e) {
			return 0;
		}
	}

	private function actorName(): string {
		try {
			if (!$this->registry->has('user')) {
				return '';
			}

			$name = trim((string)$this->user->getUserName());

			if ($name === '' && method_exists($this->user, 'getFirstName')) {
				$name = trim((string)$this->user->getFirstName() . ' ' . (string)$this->user->getLastName());
			}

			return $name;
		} catch (\Throwable $e) {
			return '';
		}
	}

	private function actorIp(): string {
		try {
			$ip = function_exists('oc_get_ip') ? (string)oc_get_ip() : (string)($_SERVER['REMOTE_ADDR'] ?? '');
		} catch (\Throwable $e) {
			$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
		}

		return filter_var(trim($ip), FILTER_VALIDATE_IP) ? trim($ip) : '';
	}

	private function silence(\Throwable $e): void {
		try {
			if (!$this->registry->has('log')) {
				return;
			}

			$message = $e->getMessage();

			if (strlen($message) > 500) {
				$message = substr($message, 0, 500);
			}

			$this->log->write('Product audit skipped: ' . $message);
		} catch (\Throwable $ignored) {
		}
	}
}
