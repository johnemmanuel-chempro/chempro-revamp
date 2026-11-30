<?php
namespace Opencart\System\Library\Extension\OpencartcitySalesforce;

class Sfmc {
  private const CURL_CONNECT_TIMEOUT = 5;
  private const CURL_TIMEOUT = 15;
  private const TOKEN_BUFFER_SECONDS = 60;

  private object $db;
  private object $log;
  private object $config;
  private object $session;
  private ?string $accessToken = null;
  private int $accessTokenExpiresAt = 0;

  public function __construct($registry) {
    if (is_array($registry)) {
      $registry = $registry[0];
    }

    $this->db = $registry->get('db');
    $this->log = $registry->get('log');
    $this->config = $registry->get('config');
    $this->session = $registry->get('session');
  }

  public function isEnabled(): bool {
    return (bool)$this->config->get('module_opc_salesforce_sfmc_status');
  }

  public function hasTriggered(int $order_id): bool {
    $query = $this->db->query("SELECT `id` FROM `" . DB_PREFIX . "salesforce_sfmc_journey` WHERE `oc_order_id` = " . (int)$order_id . " LIMIT 1");

    return $query->num_rows > 0;
  }

  public function triggerAbandonedOrderEvent(array $order, bool $force = false, bool $force_log = false): bool {
    if (!$force && !$this->isEnabled()) {
      return false;
    }

    $order_id = (int)($order['order_id'] ?? 0);

    if ($order_id < 1 || (!$force && $this->hasTriggered($order_id))) {
      return false;
    }

    $rest_url = rtrim((string)$this->config->get('module_opc_salesforce_sfmc_rest_url'), '/');
    $event_definition_key = (string)$this->config->get('module_opc_salesforce_sfmc_event_definition_key');
    $email = (string)($order['email'] ?? '');

    if ($rest_url === '' || $event_definition_key === '' || $email === '') {
      $this->logApi('Abandoned journey skipped for order ' . $order_id . ': missing REST URL, event definition key, or email.');

      return false;
    }

    $token = $this->getAccessToken($force_log);

    if (!$token) {
      return false;
    }

    $salesforce_customer_id = (string)($order['salesforce_customer_id'] ?? '');

    $payload = [
      'ContactKey' => $salesforce_customer_id !== '' ? $salesforce_customer_id : $email,
      'EventDefinitionKey' => $event_definition_key,
      'Data' => [
        'order_id' => (string)($order['order_id'] ?? ''),
        'customer_id' => (string)($order['customer_id'] ?? ''),
        'salesforce_customer_id' => $salesforce_customer_id,
        'salesforce_order_id' => (string)($order['salesforce_order_id'] ?? ''),
        'firstname' => (string)($order['firstname'] ?? ''),
        'lastname' => (string)($order['lastname'] ?? ''),
        'email' => $email,
        'products' => json_encode($order['products'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'totals' => json_encode($order['totals'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
      ],
    ];

    $url = $rest_url . '/interaction/v1/events';
    $result = $this->request('POST', $url, $payload, $token, $force_log);

    if (($result['http_code'] ?? 0) === 201) {
      if (!$this->hasTriggered($order_id)) {
        $this->db->query("INSERT INTO `" . DB_PREFIX . "salesforce_sfmc_journey` SET `oc_order_id` = " . (int)$order_id . ", `date_triggered` = NOW()");
      }

      return true;
    }

    return false;
  }

  public function testAuthentication(bool $force_log = true): bool {
    $this->clearAccessTokenCache();

    return $this->getAccessToken($force_log) !== null;
  }

  private function clearAccessTokenCache(): void {
    $this->accessToken = null;
    $this->accessTokenExpiresAt = 0;

    unset($this->session->data['sfmc_access_token'], $this->session->data['sfmc_access_token_expires_at']);
  }

  private function getAccessToken(bool $force_log = false): ?string {
    if ($this->accessToken && $this->accessTokenExpiresAt > (time() + self::TOKEN_BUFFER_SECONDS)) {
      return $this->accessToken;
    }

    $cached_token = $this->session->data['sfmc_access_token'] ?? '';
    $expires_at = (int)($this->session->data['sfmc_access_token_expires_at'] ?? 0);

    if ($cached_token && $expires_at > (time() + self::TOKEN_BUFFER_SECONDS)) {
      $this->accessToken = (string)$cached_token;
      $this->accessTokenExpiresAt = $expires_at;

      return $this->accessToken;
    }

    $auth_url = rtrim((string)$this->config->get('module_opc_salesforce_sfmc_auth_url'), '/');
    $client_id = (string)$this->config->get('module_opc_salesforce_sfmc_client_id');
    $client_secret = (string)$this->config->get('module_opc_salesforce_sfmc_client_secret');

    if ($auth_url === '' || $client_id === '' || $client_secret === '') {
      $this->logApi('Authentication skipped: missing auth URL, client ID, or client secret.', '', [], 0, null, $force_log);

      return null;
    }

    $url = $auth_url . '/v2/token';
    $body = [
      'grant_type' => 'client_credentials',
      'client_id' => $client_id,
      'client_secret' => $client_secret,
    ];

    $result = $this->request('POST', $url, $body, null, $force_log);

    if (($result['http_code'] ?? 0) !== 200 || empty($result['body']['access_token'])) {
      $this->logApi('Authentication failed.', $url, $body, $result['http_code'] ?? 0, $result['body'] ?? null, $force_log);

      return null;
    }

    $expires_in = (int)($result['body']['expires_in'] ?? 1200);

    if ($expires_in < 60) {
      $expires_in = 60;
    }

    $this->session->data['sfmc_access_token'] = $result['body']['access_token'];
    $this->session->data['sfmc_access_token_expires_at'] = time() + $expires_in;
    $this->accessToken = (string)$result['body']['access_token'];
    $this->accessTokenExpiresAt = time() + $expires_in;

    return $this->accessToken;
  }

  private function request(string $method, string $url, array $body = [], ?string $access_token = null, bool $force_log = false): array {
    $headers = [
      'Accept: application/json',
      'Content-Type: application/json',
    ];

    if ($access_token) {
      $headers[] = 'Authorization: Bearer ' . $access_token;
    }

    $curl = curl_init();

    curl_setopt_array($curl, [
      CURLOPT_URL => $url,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CUSTOMREQUEST => $method,
      CURLOPT_CONNECTTIMEOUT => self::CURL_CONNECT_TIMEOUT,
      CURLOPT_TIMEOUT => self::CURL_TIMEOUT,
      CURLOPT_SSL_VERIFYHOST => false,
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_HTTPHEADER => $headers,
      CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);

    $response_body = curl_exec($curl);
    $curl_error = curl_error($curl);
    $http_code = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    $decoded = null;

    if (is_string($response_body) && $response_body !== '') {
      $decoded = json_decode($response_body, true);
    }

    $log_body = $body;

    if (isset($log_body['client_secret'])) {
      $log_body['client_secret'] = '[redacted]';
    }

    if ($curl_error) {
      $this->logApi('Request error: ' . $curl_error, $url, $log_body, $http_code, $decoded ?? $response_body, $force_log);
    } else {
      $this->logApi('API response received.', $url, $log_body, $http_code, $decoded ?? $response_body, $force_log);
    }

    return [
      'http_code' => $http_code,
      'body' => $decoded,
      'raw' => $response_body,
      'error' => $curl_error,
    ];
  }

  private function logApi(string $message, string $url = '', array $request_body = [], int $http_code = 0, $response_body = null, bool $force_log = false): void {
    if (!$force_log && !$this->config->get('module_opc_salesforce_sfmc_logging')) {
      return;
    }

    $parts = ['SFMC Journey: ' . $message];

    if ($url !== '') {
      $parts[] = 'URL: ' . $url;
    }

    if ($request_body) {
      if (isset($request_body['client_secret'])) {
        $request_body['client_secret'] = '[redacted]';
      }

      $parts[] = 'Request: ' . json_encode($request_body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    if ($http_code) {
      $parts[] = 'HTTP Status: ' . $http_code;
    }

    if ($response_body !== null) {
      if (is_array($response_body)) {
        $parts[] = 'Response: ' . json_encode($response_body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      } else {
        $parts[] = 'Response: ' . (string)$response_body;
      }
    }

    $this->log->write(implode(' | ', $parts));
  }
}
