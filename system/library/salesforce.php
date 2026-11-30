<?php
namespace Opencart\System\Library;
/**
 * Salesforce REST integration. Uses Bearer token from Admin → Salesforce
 * (`salesforce_access_token`) and instance URL (`salesforce_base_url`).
 */
class Salesforce {
	private object $db;
	private object $config;
	private object $session;
	private object $log;

	public function __construct(\Opencart\System\Engine\Registry $registry) {
		$this->db = $registry->get('db');
		$this->config = $registry->get('config');
		$this->session = $registry->get('session');
		$this->log = $registry->get('log');
	}

	private const TOKEN_SESSION_TTL = 1800;

	/**
	 *
	 * @return array<string, mixed>|false Decoded JSON (includes access_token on success)
	 */
	public function updateAccessToken(): array|false {
		$cached = (string)($this->session->data['salesforce_access_token'] ?? '');
		$cached_at = (int)($this->session->data['salesforce_access_token_time'] ?? 0);

		if ($cached !== '' && $cached_at > 0 && (time() - $cached_at) <= self::TOKEN_SESSION_TTL) {
			return ['access_token' => $cached];
		}

		$client_id = trim((string)$this->config->get('salesforce_client_id'));
		$client_secret = trim((string)$this->config->get('salesforce_client_secret'));
		$base = rtrim((string)$this->config->get('salesforce_base_url'), '/');

		if ($client_id === '' || $client_secret === '' || $base === '') {
			return false;
		}

		$token_url = $base . '/services/oauth2/token';
		$post = http_build_query(['grant_type' => 'client_credentials']);

		$curl = curl_init();

		curl_setopt_array($curl, [
			CURLOPT_URL            => $token_url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => $post,
			CURLOPT_SSL_VERIFYHOST => false,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_HTTPHEADER     => [
				'Accept: application/json',
				'Content-Type: application/x-www-form-urlencoded',
				'Authorization: Basic ' . base64_encode($client_id . ':' . $client_secret),
			],
		]);

		$body = curl_exec($curl);
		$err = curl_error($curl);
		curl_close($curl);

		if ($err || $body === false || $body === '') {
			if ($err !== '') {
				$this->log->write('Salesforce client_credentials request failed: ' . $err);
			}

			return false;
		}

		$result = json_decode($body, true);

		if (!is_array($result) || empty($result['access_token'])) {
			$this->log->write('Salesforce client_credentials: no access_token in response.');

			return false;
		}

		$this->session->data['salesforce_access_token'] = $result['access_token'];
		$this->session->data['salesforce_access_token_time'] = time();

		return $result;
	}

	/**
	 * Bearer for REST: session/client_credentials first, then refresh_token grant, then admin-pasted bearer.
	 */
	private function resolveBearerToken(): string {
		$oauth = $this->updateAccessToken();

		if (is_array($oauth) && !empty($oauth['access_token'])) {
			return (string)$oauth['access_token'];
		}

		$refreshed = $this->tryRefreshAccessToken();

		if ($refreshed !== '') {
			return $refreshed;
		}

		return trim((string)$this->config->get('salesforce_access_token'));
	}

	private function tryRefreshAccessToken(): string {
		$refresh = trim((string)$this->config->get('salesforce_refresh_token'));
		$client_id = trim((string)$this->config->get('salesforce_client_id'));
		$client_secret = trim((string)$this->config->get('salesforce_client_secret'));
		$base = rtrim((string)$this->config->get('salesforce_base_url'), '/');

		if ($refresh === '' || $client_id === '' || $client_secret === '' || $base === '') {
			return '';
		}

		$token_url = $base . '/services/oauth2/token';
		$post = http_build_query([
			'grant_type'    => 'refresh_token',
			'client_id'     => $client_id,
			'client_secret' => $client_secret,
			'refresh_token' => $refresh,
		]);

		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $token_url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => $post,
			CURLOPT_SSL_VERIFYHOST => false,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_HTTPHEADER     => [
				'Accept: application/json',
				'Content-Type: application/x-www-form-urlencoded',
			],
		]);

		$body = curl_exec($curl);
		$err = curl_error($curl);
		curl_close($curl);

		if ($err || !$body) {
			if ($err !== '') {
				$this->log->write('Salesforce refresh_token request failed: ' . $err);
			}

			return '';
		}

		$data = json_decode($body, true);

		if (!is_array($data) || empty($data['access_token'])) {
			$this->log->write('Salesforce refresh_token: invalid response.');

			return '';
		}

		$new_access = (string)$data['access_token'];
		$this->session->data['salesforce_access_token'] = $new_access;
		$this->session->data['salesforce_access_token_time'] = time();
		$this->persistAccessToken($new_access);

		if (!empty($data['refresh_token'])) {
			$this->persistSettingValue('salesforce_refresh_token', (string)$data['refresh_token']);
		}

		return $new_access;
	}

	private function persistSettingValue(string $key, string $value): void {
		$this->config->set($key, $value);
		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `code` = 'salesforce' AND `key` = '" . $this->db->escape($key) . "'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '0', `code` = 'salesforce', `key` = '" . $this->db->escape($key) . "', `value` = '" . $this->db->escape($value) . "', `serialized` = '0'");
	}

	private function persistAccessToken(string $access_token): void {
		$this->persistSettingValue('salesforce_access_token', $access_token);
	}

	/**
	 * REST request with HTTP status (for sync retry on deleted/missing Account Ids).
	 *
	 * @return array{ok: bool, http: int, body: string, decoded: array<int|string, mixed>|null}
	 */
	private function restRequest(string $relativePath, string $method, array $data = []): array {
		$base = rtrim((string)$this->config->get('salesforce_base_url'), '/');
		$token = $this->resolveBearerToken();

		if ($base === '' || $token === '') {
			$this->log->write('Salesforce: Missing salesforce_base_url or bearer token (salesforce_access_token / refresh).');

			return ['ok' => false, 'http' => 0, 'body' => '', 'decoded' => null];
		}

		$url = $base . '/services/data/v58.0/' . ltrim($relativePath, '/');

		$curl = curl_init();
		$opts = [
			CURLOPT_URL            => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CUSTOMREQUEST  => $method,
			CURLOPT_SSL_VERIFYHOST => false,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_HTTPHEADER     => [
				'Accept: application/json',
				'Content-Type: application/json',
				'Authorization: Bearer ' . $token,
			],
		];

		if ($data && in_array($method, ['POST', 'PATCH', 'PUT'], true)) {
			$opts[CURLOPT_POSTFIELDS] = json_encode($data);
		}

		curl_setopt_array($curl, $opts);

		$body = curl_exec($curl);
		$err = curl_error($curl);
		$http = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);

		if ($err) {
			$this->log->write('Salesforce REST error: ' . $err);

			return ['ok' => false, 'http' => 0, 'body' => (string)$body, 'decoded' => null];
		}

		$body_str = ($body === false || $body === '') ? '' : (string)$body;
		$decoded = null;

		if ($body_str !== '') {
			$json = json_decode($body_str, true);
			$decoded = is_array($json) ? $json : null;
		}

		$ok = $http >= 200 && $http < 300;

		if (!$ok) {
			$this->log->write('Salesforce REST HTTP ' . $http . ': ' . $body_str);
		}

		return ['ok' => $ok, 'http' => $http, 'body' => $body_str, 'decoded' => $decoded];
	}

	/**
	 * REST call (after Bearer is resolved).
	 *
	 * @param string               $relativePath e.g. sobjects/Account
	 * @param string               $method       GET, POST, PATCH, ...
	 * @param array<string, mixed> $data         JSON body (empty for none)
	 *
	 * @return array<string, mixed>|false
	 */
	private function rest(string $relativePath, string $method, array $data = []) {
		$r = $this->restRequest($relativePath, $method, $data);

		if (!$r['ok']) {
			return false;
		}

		// PATCH/DELETE often return 204 with an empty body.
		if ($r['body'] === '') {
			return [];
		}

		return is_array($r['decoded']) ? $r['decoded'] : [];
	}

	/**
	 * Whether a GET sobjects/Account/{id} response is a readable Account (has Id, no REST error payload).
	 *
	 * @param mixed $response Return value from {@see execute_curl()}
	 */
	protected function isSalesforceAccountGetSuccessful(mixed $response): bool {
		if ($response === false || !is_array($response)) {
			return false;
		}

		if (isset($response['errorCode'])) {
			return false;
		}

		if (isset($response[0]) && is_array($response[0]) && isset($response[0]['errorCode'])) {
			return false;
		}

		return !empty($response['Id']);
	}

	/**
	 * Salesforce REST call; returns decoded JSON on success or on error body, false on transport/empty error.
	 *
	 * @param string               $relativePath e.g. sobjects/Account/001xxx
	 * @param string               $method       GET, POST, PATCH, ...
	 * @param array<string, mixed> $data         JSON body (not used for GET)
	 *
	 * @return array<string, mixed>|false
	 */
	public function execute_curl(string $relativePath, string $method, array $data = []): array|false {
		$r = $this->restRequest($relativePath, $method, $data);

		if ($r['http'] === 0) {
			return false;
		}

		if ($r['ok']) {
			return is_array($r['decoded']) ? $r['decoded'] : [];
		}

		return is_array($r['decoded']) ? $r['decoded'] : false;
	}

	private function deleteSyncCustomer(int $customer_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "salesforce_customer` WHERE `oc_customer_id` = '" . (int)$customer_id . "'");
	}

	/**
	 * Newsletter opt-in/out: GET mapped Account → PATCH opt-out; else clear mapping; if subscribed, POST and save.
	 *
	 * @param array<string, mixed> $customer_info customer_id, firstname, lastname, email, telephone
	 * @param bool                 $newsletter    True = subscribed (PersonHasOptedOutOfEmail = false)
	 */
	public function syncNewsletterToSalesforce(array $customer_info, bool $newsletter): void {
		if (!$this->config->get('salesforce_status')) {
			return;
		}

		try {
			$customer_id = (int)($customer_info['customer_id'] ?? 0);

			if ($customer_id < 1) {
				return;
			}

			$this->log->write('[Salesforce Newsletter] sync started, customer_id=' . $customer_id);

			if ($this->resolveBearerToken() === '') {
				$this->log->write('[Salesforce Newsletter] skipped: no access token.');

				return;
			}

			$mapping = $this->getSyncCustomer($customer_id);
			$salesforce_id = isset($mapping['salesforce_customer_id']) ? (string)$mapping['salesforce_customer_id'] : '';

			$opted_out = !$newsletter;

			if ($salesforce_id !== '') {
				$account_row = $this->execute_curl('sobjects/Account/' . $salesforce_id, 'GET', []);

				if ($this->isSalesforceAccountGetSuccessful($account_row)) {
					$response = $this->execute_curl(
						'sobjects/Account/' . $salesforce_id,
						'PATCH',
						['PersonHasOptedOutOfEmail' => $opted_out]
					);
					$this->log->write('[Salesforce Newsletter] PATCH customer=' . $customer_id . ' sf=' . $salesforce_id . ' response=' . print_r($response, true));

					return;
				}

				$this->deleteSyncCustomer($customer_id);
				$this->log->write('[Salesforce Newsletter] Account Id not readable in Salesforce (missing/deleted); cleared mapping. GET response=' . print_r($account_row, true));
			}

			if (!$newsletter) {
				return;
			}

			$response = $this->execute_curl(
				'sobjects/Account',
				'POST',
				[
					'FirstName'                => $customer_info['firstname'] ?? '',
					'LastName'                 => $customer_info['lastname'] ?? '',
					'PersonEmail'              => $customer_info['email'] ?? '',
					'PersonMobilePhone'        => $customer_info['telephone'] ?? '',
					'PersonHasOptedOutOfEmail' => $opted_out,
					'Business_Unit__pc'        => $this->config->get('config_name'),
				]
			);

			if (is_array($response) && !empty($response['id'])) {
				$this->saveSyncCustomer($customer_id, (string)$response['id']);
				$this->log->write('[Salesforce Newsletter] Account created customer=' . $customer_id . ' sf=' . $response['id']);
			} else {
				$this->log->write('[Salesforce Newsletter] Account create FAILED customer=' . $customer_id . ' response=' . print_r($response, true));
			}
		} catch (\Throwable $e) {
			$this->log->write('[Salesforce Newsletter] exception customer=' . (int)($customer_info['customer_id'] ?? 0) . ': ' . $e->getMessage());
		}
	}

	/**
	 * Full Account upsert after catalog registration (mailing fields from $address).
	 *
	 * @param array<string, mixed> $customer_info From model_account_customer->getCustomer() after insert
	 * @param array<string, mixed> $address       Keys: address_1, city, zone_name, postcode, country_name
	 */
	public function syncRegistrationToSalesforce(array $customer_info, array $address = []): void {
		if (!$this->config->get('salesforce_status')) {
			return;
		}

		try {
			$customer_id = (int)($customer_info['customer_id'] ?? 0);

			if ($customer_id < 1) {
				return;
			}

			$this->log->write('[Salesforce Registration] sync started, customer_id=' . $customer_id);

			if ($this->resolveBearerToken() === '') {
				$this->log->write('[Salesforce Registration] skipped: no access token.');

				return;
			}

			$customer = $customer_info;
			$customer['address_1'] = $address['address_1'] ?? '';
			$customer['city'] = $address['city'] ?? '';
			$customer['zone_name'] = $address['zone_name'] ?? '';
			$customer['postcode'] = $address['postcode'] ?? '';
			$customer['country_name'] = $address['country_name'] ?? '';
			$customer['mobile_phone'] = trim((string)($customer['telephone'] ?? ''));

			$this->syncCustomerToSalesforce([$customer]);
		} catch (\Throwable $e) {
			$this->log->write('[Salesforce Registration] exception customer=' . (int)($customer_info['customer_id'] ?? 0) . ': ' . $e->getMessage());
		}
	}

	public function syncCustomerToSalesforce(array $customers = []): int {
		$count = 0;

		try {
			if (!$customers || !$this->config->get('salesforce_status')) {
				return 0;
			}

			// Ensure bearer is available before any sync loop (logged if missing).
			if ($this->resolveBearerToken() === '') {
				$this->log->write('Salesforce sync skipped: no access token.');

				return 0;
			}

			foreach ($customers as $customer) {
				if (empty($customer['customer_id'])) {
					continue;
				}

				$this->session->data['max_customer_id'] = $customer['customer_id'];

				$customer_id = (int)$customer['customer_id'];
				$sync_row = $this->getSyncCustomer($customer_id);
				$email = trim((string)($customer['email'] ?? ''));

				// Prefer a live Account in Salesforce matched by email, then stored OpenCart mapping.
				$id_from_email = ($email !== '') ? $this->findSalesforceCustomerIdByEmail($email) : '';
				$id_from_local = !empty($sync_row['salesforce_customer_id']) ? (string)$sync_row['salesforce_customer_id'] : '';
				$salesforce_customer_id = ($id_from_email !== '') ? $id_from_email : $id_from_local;

				if ($id_from_email !== '' && $id_from_email !== $id_from_local) {
					$this->saveSyncCustomer($customer_id, $id_from_email);
				}

				$payload = [
					'FirstName'               => $customer['firstname'] ?? '',
					'LastName'                => $customer['lastname'] ?? '',
					'PersonEmail'             => $customer['email'] ?? '',
					'PersonHasOptedOutOfEmail'=> empty($customer['newsletter'] ?? ''),
					'PersonMailingStreet'     => $customer['address_1'] ?? '',
					'PersonMailingCity'       => $customer['city'] ?? '',
					'PersonMailingState'      => $customer['zone_name'] ?? '',
					'PersonMailingPostalCode' => $customer['postcode'] ?? '',
					'PersonMailingCountry'    => $customer['country_name'] ?? '',
					'Business_Unit__pc'       => $this->config->get('config_name'),
					'PersonMobilePhone'       => $customer['mobile_phone'] ?? ($customer['telephone'] ?? ''),
				];

				$r = ['ok' => false, 'http' => 0, 'body' => '', 'decoded' => null];

				if ($salesforce_customer_id !== '') {
					$account_row = $this->execute_curl('sobjects/Account/' . $salesforce_customer_id, 'GET', []);

					if ($this->isSalesforceAccountGetSuccessful($account_row)) {
						$r = $this->restRequest('sobjects/Account/' . $salesforce_customer_id, 'PATCH', $payload);
					} else {
						$this->deleteSyncCustomer($customer_id);
						$this->log->write('[Salesforce] Account Id not readable in Salesforce (missing/deleted); cleared mapping. customer=' . $customer_id . ' sf=' . $salesforce_customer_id . ' GET response=' . print_r($account_row, true));

						$salesforce_customer_id = ($email !== '') ? $this->findSalesforceCustomerIdByEmail($email) : '';

						if ($salesforce_customer_id !== '') {
							$account_row2 = $this->execute_curl('sobjects/Account/' . $salesforce_customer_id, 'GET', []);

							if ($this->isSalesforceAccountGetSuccessful($account_row2)) {
								$r = $this->restRequest('sobjects/Account/' . $salesforce_customer_id, 'PATCH', $payload);

								if ($r['ok']) {
									$this->saveSyncCustomer($customer_id, $salesforce_customer_id);
								}
							} else {
								$r = $this->restRequest('sobjects/Account', 'POST', $payload);
							}
						} else {
							$r = $this->restRequest('sobjects/Account', 'POST', $payload);
						}
					}
				} else {
					$r = $this->restRequest('sobjects/Account', 'POST', $payload);
				}

				if (!$r['ok']) {
					continue;
				}

				if ($r['http'] === 204) {
					$count++;
				} elseif (is_array($r['decoded']) && !empty($r['decoded']['id'])) {
					$this->saveSyncCustomer($customer_id, (string)$r['decoded']['id']);

					$count++;
				} else {
					$errs = false;

					if (is_array($r['decoded']) && isset($r['decoded'][0]['errorCode'])) {
						$errs = true;

						foreach ($r['decoded'] as $error) {
							if (isset($error['errorCode'], $error['message'])) {
								$this->log->write('Salesforce Customer Error. OpenCart Customer ID:' . $customer_id . '. Error Code: ' . $error['errorCode'] . ' Error Message: ' . $error['message']);
							}
						}
					} elseif (is_array($r['decoded']) && isset($r['decoded']['errorCode'], $r['decoded']['message'])) {
						$errs = true;
						$this->log->write('Salesforce Customer Error. OpenCart Customer ID:' . $customer_id . '. Error Code: ' . $r['decoded']['errorCode'] . ' Error Message: ' . $r['decoded']['message']);
					}

					if (!$errs) {
						$count++;
					}
				}
			}
		} catch (\Throwable $e) {
			$this->log->write('Salesforce sync error: ' . $e->getMessage());
		}

		return $count;
	}

	public function getSyncCustomer(int $customer_id = 0): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "salesforce_customer` WHERE `oc_customer_id` = '" . (int)$customer_id . "'");

		return $query->row ? $query->row : [];
	}

	private function escapeSoqlString(string $value): string {
		return str_replace(["\\", "'"], ["\\\\", "\\'"], $value);
	}

	private function findSalesforceCustomerIdByEmail(string $email): string {
		$email = trim($email);

		if ($email === '') {
			return '';
		}

		$soql = "SELECT Id FROM Account WHERE PersonEmail = '" . $this->escapeSoqlString($email) . "' ORDER BY LastModifiedDate DESC LIMIT 1";
		$response = $this->rest('query?q=' . rawurlencode($soql), 'GET');

		if ($response === false || empty($response['records'][0]['Id'])) {
			return '';
		}

		return (string)$response['records'][0]['Id'];
	}

	public function saveSyncCustomer(int $customer_id = 0, string $salesforce_customer_id = ''): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "salesforce_customer` WHERE `oc_customer_id` = '" . (int)$customer_id . "'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "salesforce_customer` SET `oc_customer_id` = '" . (int)$customer_id . "', `salesforce_customer_id` = '" . $this->db->escape($salesforce_customer_id) . "'");
	}
}
