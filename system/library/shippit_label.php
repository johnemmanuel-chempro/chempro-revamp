<?php
namespace Opencart\System\Library;

/**
 * Shippit GET /api/3/orders/{tracking_number}/label — confirm order and retrieve label URL.
 *
 * @see https://developer.shippit.com/api_guide/label.html
 */
class ShippitLabel {
	public const HISTORY_MARKER = 'Shippit label ready';

	/** OpenCart order_status_id: confirm / print Shippit label (separate from status 15 push). */
	public const ORDER_STATUS_PRINT_LABEL = 48;

	private \Opencart\System\Engine\Registry $registry;
	private object $config;

	public function __construct(\Opencart\System\Engine\Registry $registry) {
		$this->registry = $registry;
		$this->config = $registry->get('config');
	}

	/**
	 * Poll Shippit until the label is ready or attempts are exhausted.
	 *
	 * @return array{ok: bool, message: string, label_url: string, http_code: int}
	 */
	public function fetchLabel(string $tracking_number, int $max_attempts = 10, int $sleep_seconds = 2): array {
		$tracking_number = trim($tracking_number);
		if ($tracking_number === '') {
			return ['ok' => false, 'message' => 'Missing tracking number.', 'label_url' => '', 'http_code' => 0];
		}

		if (!(int)$this->config->get('shipping_shippit_status')) {
			return ['ok' => false, 'message' => 'Shippit shipping is disabled.', 'label_url' => '', 'http_code' => 0];
		}

		$api_key = trim((string)$this->config->get('shipping_shippit_api'));
		if ($api_key === '') {
			return ['ok' => false, 'message' => 'Shippit API key is not configured.', 'label_url' => '', 'http_code' => 0];
		}

		$base = (int)$this->config->get('shipping_shippit_environment')
			? 'https://app.shippit.com'
			: 'https://app.staging.shippit.com';

		$url = $base . '/api/3/orders/' . rawurlencode($tracking_number) . '/label';
		$log = new Log('shippit.log');
		$max_attempts = max(1, $max_attempts);
		$sleep_seconds = max(1, $sleep_seconds);

		$last_message = '';
		$last_http = 0;

		for ($attempt = 1; $attempt <= $max_attempts; $attempt++) {
			$curl = curl_init();
			curl_setopt_array($curl, [
				CURLOPT_URL            => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING       => '',
				CURLOPT_MAXREDIRS      => 10,
				CURLOPT_TIMEOUT        => 60,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST  => 'GET',
				CURLOPT_HTTPHEADER     => [
					'Accept: application/json',
					'Authorization: Bearer ' . $api_key,
				],
			]);

			$response = curl_exec($curl);
			$curl_err = curl_error($curl);
			$http = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
			curl_close($curl);

			$last_http = $http;

			if ($response === false) {
				$last_message = 'Shippit label request failed: ' . $curl_err;
				$log->write('LABEL ERROR (attempt ' . $attempt . '): ' . $last_message);

				if ($attempt < $max_attempts) {
					sleep($sleep_seconds);
				}

				continue;
			}

			$parts = json_decode((string)$response, true);
			if (!is_array($parts)) {
				$last_message = 'Shippit label returned invalid JSON.';
				$log->write('LABEL ERROR (attempt ' . $attempt . '): ' . $last_message . ' body=' . substr((string)$response, 0, 500));

				if ($attempt < $max_attempts) {
					sleep($sleep_seconds);
				}

				continue;
			}

			if ($http === 200) {
				$label_url = $this->extractLabelUrl($parts);
				if ($label_url === '') {
					$last_message = 'Shippit label response did not include a printable URL.';
					$log->write('LABEL ERROR (attempt ' . $attempt . '): ' . $last_message . ' body=' . (string)$response);

					if ($attempt < $max_attempts) {
						sleep($sleep_seconds);
					}

					continue;
				}

				$log->write('LABEL READY: ' . $tracking_number . ' url=' . $label_url);

				return ['ok' => true, 'message' => '', 'label_url' => $label_url, 'http_code' => 200];
			}

			if ($http === 422) {
				$err = is_scalar($parts['error'] ?? null) ? (string)$parts['error'] : '';
				$desc = (string)($parts['error_description'] ?? '');
				$raw_message = $desc !== '' ? $desc : ($err !== '' ? $err : 'Order not yet available to label.');
				$last_message = $this->humanizeLabelError($raw_message, $err);
				$log->write('LABEL PENDING (attempt ' . $attempt . '/' . $max_attempts . '): ' . $tracking_number . ' — ' . $raw_message);

				if ($attempt < $max_attempts) {
					sleep($sleep_seconds);
				}

				continue;
			}

			$err = is_scalar($parts['error'] ?? null) ? (string)$parts['error'] : '';
			$desc = (string)($parts['error_description'] ?? '');
			$raw_message = $desc !== '' ? $desc : ($err !== '' ? $err : 'Shippit label request failed (HTTP ' . $http . ').');
			$last_message = $this->humanizeLabelError($raw_message, $err);
			$log->write('LABEL ERROR: HTTP ' . $http . ' ' . $tracking_number . ' — ' . $raw_message);

			return ['ok' => false, 'message' => $last_message, 'label_url' => '', 'http_code' => $http];
		}

		return [
			'ok'        => false,
			'message'   => $last_message !== '' ? $last_message : 'Shippit label was not ready after ' . $max_attempts . ' attempts.',
			'label_url' => '',
			'http_code' => $last_http,
		];
	}

	/**
	 * Map Shippit label API errors to clearer messages for staff (raw text is still logged).
	 */
	public function humanizeLabelError(string $message, string $error_code = ''): string {
		$haystack = strtolower(trim($message . ' ' . $error_code));

		if ($haystack === '') {
			return $message;
		}

		if (str_contains($haystack, 'label_failed_invalid_quote')
			|| str_contains($haystack, 'no valid quotes')
			|| str_contains($haystack, 'invalid quote')) {
			return $this->labelLanguageString(
				'error_shippit_label_no_valid_quote',
				'Order is pushed to Shippit but there is no valid shipping quote or carrier for it. Unable to print label. Check the order in Shippit (address, weight, and courier).'
			);
		}

		if (str_contains($haystack, 'order_not_available_to_label')
			|| str_contains($haystack, 'not yet available to label')
			|| str_contains($haystack, 'not available to label')) {
			return $this->labelLanguageString(
				'error_shippit_label_not_ready',
				'Order is pushed to Shippit but the label is not ready yet. Wait a moment and try Process Print Label again.'
			);
		}

		return $message;
	}

	private function labelLanguageString(string $key, string $fallback): string {
		$language = $this->registry->get('language');

		if ($language instanceof \Opencart\System\Library\Language) {
			$text = (string)$language->get($key);

			if ($text !== '' && $text !== $key) {
				return $text;
			}
		}

		return $fallback;
	}

	public function buildHistoryComment(string $label_url, string $parcel_reference = ''): string {
		$label_url = trim($label_url);
		$safe_url = htmlspecialchars($label_url, ENT_QUOTES, 'UTF-8');
		$prefix = self::HISTORY_MARKER . '.';
		if ($parcel_reference !== '') {
			$prefix .= ' Parcel ' . $parcel_reference;
		}

		return $prefix . ' | <a target="_blank" href="' . $safe_url . '">Download label</a>';
	}

	/**
	 * Parse Shippit tracking number from an order-history comment (push or tracking link).
	 */
	public static function extractTrackingNumberFromComment(string $comment): string {
		$comment = trim($comment);
		if ($comment === '') {
			return '';
		}

		if (preg_match('#/tracking/([^"\'<>\s]+)#i', $comment, $matches)) {
			return trim(rawurldecode($matches[1]));
		}

		if (preg_match('#Shippit ID:\s*<a[^>]*>([^<]+)</a>#i', $comment, $matches)) {
			return trim($matches[1]);
		}

		if (preg_match('#ID Shippit\s*:\s*<a[^>]*>([^<]+)</a>#i', $comment, $matches)) {
			return trim($matches[1]);
		}

		return '';
	}

	/**
	 * Parse printable label URL from an order-history comment (label-ready entry).
	 */
	public static function extractLabelUrlFromComment(string $comment): string {
		$comment = trim($comment);
		if ($comment === '') {
			return '';
		}

		if (preg_match('#href=(["\'])([^"\']+)\1#i', $comment, $matches)) {
			return trim(html_entity_decode($matches[2], ENT_QUOTES, 'UTF-8'));
		}

		if (preg_match('#(https?://[^\s<>"\']+)#i', $comment, $matches)) {
			return trim($matches[1]);
		}

		return '';
	}

	/**
	 * @param array<string, mixed> $parts Decoded label API JSON
	 */
	private function extractLabelUrl(array $parts): string {
		// Successful Shippit v3 responses wrap payload in { "response": { "qualified_url", "order": { "documents": ... } } }
		if (isset($parts['response']) && is_array($parts['response'])) {
			$parts = $parts['response'];
		}

		$candidates = [];

		foreach (['qualified_url', 'label_url', 'url'] as $key) {
			if (!empty($parts[$key]) && is_string($parts[$key])) {
				$candidates[] = $parts[$key];
			}
		}

		$this->collectDocumentUrls($parts['documents'] ?? null, $candidates);

		$order = $parts['order'] ?? null;
		if (is_array($order)) {
			if (!empty($order['qualified_url']) && is_string($order['qualified_url'])) {
				$candidates[] = $order['qualified_url'];
			}

			$this->collectDocumentUrls($order['documents'] ?? null, $candidates);
		}

		foreach ($candidates as $url) {
			$url = trim($url);
			if ($url !== '' && $this->isPrintableUrl($url)) {
				return $url;
			}
		}

		return '';
	}

	/**
	 * @param array<string, mixed>|null $documents
	 * @param list<string>              $candidates
	 */
	private function collectDocumentUrls(?array $documents, array &$candidates): void {
		if (!is_array($documents)) {
			return;
		}

		foreach (['shipping_label', 'label', 'archive_awb', 'customs_invoice'] as $key) {
			if (!empty($documents[$key]['url']) && is_string($documents[$key]['url'])) {
				$candidates[] = $documents[$key]['url'];
			}
		}
	}

	private function isPrintableUrl(string $url): bool {
		if (filter_var($url, FILTER_VALIDATE_URL)) {
			return true;
		}

		// Some Shippit S3 URLs omit a scheme in edge cases; allow https-prefixed hosts.
		return (bool)preg_match('#^https?://#i', $url);
	}
}
