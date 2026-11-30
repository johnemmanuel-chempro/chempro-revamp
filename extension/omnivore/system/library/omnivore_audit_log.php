<?php
namespace Opencart\System\Library\Extension\Omnivore;

/**
 * Append-only audit log for Omnivore push / sync actions triggered by admin users.
 *
 * One line is written per call to {@see self::record()} into
 * storage/logs/omnivore_push_audit.log so the file is picked up by the
 * Omnivore Logs admin page (which globs storage/logs/omnivore_*.log).
 *
 * Format (single line, key=value, value-quoted when needed):
 *
 *   [2026-05-12T13:45:00+08:00] user=admin#1 ip=127.0.0.1 action=product.push
 *     status=success product_id=42 omnivore_product_id=100 retailer=chempro-test
 *     message="Pushed product update"
 *
 * Multi-line values are sanitized to single-line so each event is greppable.
 */
class OmnivoreAuditLog {
	public const FILENAME = 'omnivore_push_audit.log';

	/**
	 * Append one event to the audit log.
	 *
	 * @param string                                                 $action  short namespaced verb, e.g. "product.push", "order.sync"
	 * @param string                                                 $status  "success" | "failed" | "skipped" | "partial" | "denied" | "info"
	 * @param string                                                 $message human-readable detail (sanitized to one line)
	 * @param array<string, scalar|array<int|string, scalar>|null>   $context extra key/value details (product_id, order_id, retailer, counts, ...)
	 * @param array{user_id?: int|null, username?: string|null, ip?: string|null} $actor caller metadata; falls back to "system" when fields are empty
	 */
	public static function record(
		string $action,
		string $status,
		string $message = '',
		array $context = [],
		array $actor = []
	): void {
		if (!defined('DIR_LOGS')) {
			return;
		}

		$line = self::formatLine($action, $status, $message, $context, $actor);

		$file = DIR_LOGS . self::FILENAME;

		@file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
	}

	/**
	 * Build the actor array from an OpenCart admin User instance plus an optional Request (for client IP).
	 *
	 * @param object|null $user    typically $this->user (Opencart\System\Library\Cart\User)
	 * @param object|null $request typically $this->request (for IP lookup)
	 *
	 * @return array{user_id: int|null, username: string|null, ip: string|null}
	 */
	public static function actorFromUser(?object $user, ?object $request = null): array {
		$user_id = null;
		$username = null;

		if ($user !== null) {
			if (method_exists($user, 'getId')) {
				$id = $user->getId();
				if ($id !== null && $id !== '') {
					$user_id = (int)$id;
				}
			}

			if (method_exists($user, 'getUserName')) {
				$raw = $user->getUserName();
				if (is_string($raw) && $raw !== '') {
					$username = $raw;
				}
			}
		}

		return [
			'user_id'  => $user_id,
			'username' => $username,
			'ip'       => self::detectClientIp($request)
		];
	}

	/**
	 * @param array<string, scalar|array<int|string, scalar>|null>           $context
	 * @param array{user_id?: int|null, username?: string|null, ip?: string|null} $actor
	 */
	private static function formatLine(string $action, string $status, string $message, array $context, array $actor): string {
		$ts = date('c');

		$user_id  = $actor['user_id']  ?? null;
		$username = $actor['username'] ?? null;
		$ip       = $actor['ip']       ?? null;

		$user_label = self::buildUserLabel($username, $user_id);
		$ip_label = ($ip !== null && $ip !== '') ? $ip : '-';

		$action = self::sanitizeToken($action !== '' ? $action : 'unknown');
		$status = self::sanitizeToken($status !== '' ? $status : 'info');

		$parts = [
			'[' . $ts . ']',
			'user=' . $user_label,
			'ip=' . $ip_label,
			'action=' . $action,
			'status=' . $status
		];

		foreach ($context as $key => $value) {
			$kv = self::formatContextPair((string)$key, $value);
			if ($kv !== null) {
				$parts[] = $kv;
			}
		}

		if ($message !== '') {
			$parts[] = 'message=' . self::quoteValue(self::singleLine($message));
		}

		return implode(' ', $parts);
	}

	private static function buildUserLabel(?string $username, ?int $user_id): string {
		$name = ($username !== null && $username !== '') ? self::sanitizeToken($username) : 'system';
		$id_suffix = ($user_id !== null && $user_id > 0) ? ('#' . $user_id) : '';

		return $name . $id_suffix;
	}

	/**
	 * @param scalar|array<int|string, scalar>|null $value
	 */
	private static function formatContextPair(string $key, $value): ?string {
		$key = self::sanitizeToken($key);
		if ($key === '') {
			return null;
		}

		if ($value === null) {
			return $key . '=-';
		}

		if (is_bool($value)) {
			return $key . '=' . ($value ? 'true' : 'false');
		}

		if (is_int($value) || is_float($value)) {
			return $key . '=' . (string)$value;
		}

		if (is_array($value)) {
			$encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			$str = $encoded === false ? '' : $encoded;
		} else {
			$str = (string)$value;
		}

		return $key . '=' . self::quoteValue(self::singleLine($str));
	}

	/**
	 * Returns the value either bare (when it has no whitespace or quotes) or wrapped in double quotes (escaping " and \).
	 */
	private static function quoteValue(string $value): string {
		if ($value === '') {
			return '""';
		}

		$needs_quotes = preg_match('/[\s"]/', $value) === 1;

		if (!$needs_quotes) {
			return $value;
		}

		return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
	}

	private static function sanitizeToken(string $token): string {
		$token = preg_replace('/[\r\n\t\x00-\x1F\x7F]+/u', '_', $token) ?? '';
		$token = preg_replace('/\s+/u', '_', $token) ?? '';

		return trim($token);
	}

	private static function singleLine(string $value): string {
		return (string)preg_replace('/[\r\n\t]+/u', ' ', $value);
	}

	private static function detectClientIp(?object $request): ?string {
		if ($request !== null && isset($request->server) && is_array($request->server)) {
			foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'] as $key) {
				$candidate = (string)($request->server[$key] ?? '');
				if ($candidate === '') {
					continue;
				}

				if (strpos($candidate, ',') !== false) {
					$candidate = trim(explode(',', $candidate)[0]);
				}

				if ($candidate !== '') {
					return $candidate;
				}
			}
		}

		foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'] as $key) {
			$candidate = isset($_SERVER[$key]) ? (string)$_SERVER[$key] : '';
			if ($candidate === '') {
				continue;
			}

			if (strpos($candidate, ',') !== false) {
				$candidate = trim(explode(',', $candidate)[0]);
			}

			if ($candidate !== '') {
				return $candidate;
			}
		}

		return null;
	}
}
