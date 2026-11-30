<?php

class PeakhourClient {
    private $apiUrl;
    private $apiKey;
    private $domain;

    public function __construct(array $setting = []) {
        $this->apiUrl = isset($setting['module_peakhour_peakhour_url']) ? rtrim((string)$setting['module_peakhour_peakhour_url'], '/') . '/' : '';
        $this->apiKey = isset($setting['module_peakhour_api_key']) ? (string)$setting['module_peakhour_api_key'] : '';
        $this->domain = isset($setting['module_peakhour_peakhour_domain']) ? (string)$setting['module_peakhour_peakhour_domain'] : '';
    }

    public function isConfigured(): bool {
        return $this->apiUrl !== '' && $this->apiKey !== '' && $this->domain !== '';
    }

    public function purgeAll(): array {
        $body = [
            'paths' => [],
            'flush_type' => 'all',
            'purge_all' => true
        ];

        return $this->request('DELETE', $this->getResourcesUrl(), $body);
    }

    public function purgeUrls(array $urls): array {
        $paths = [];

        foreach ($urls as $url) {
            $url = trim((string)$url);

            if ($url === '') {
                continue;
            }

            $parsed = parse_url($url);

            if ($parsed === false) {
                continue;
            }

            $path = isset($parsed['path']) ? $parsed['path'] : '/';

            if (isset($parsed['query']) && $parsed['query'] !== '') {
                $path .= '?' . $parsed['query'];
            }

            $paths[] = $path;
        }

        $paths = array_values(array_unique($paths));

        $body = [
            'paths' => $paths,
            'flush_type' => 'all',
            'purge_all' => false
        ];

        return $this->request('DELETE', $this->getResourcesUrl(), $body);
    }

    public function purgeTags(array $tags): array {
        $clean = [];

        foreach ($tags as $tag) {
            $tag = trim((string)$tag);

            if ($tag !== '') {
                $clean[] = $tag;
            }
        }

        $clean = array_values(array_unique($clean));

        if (!$clean) {
            return ['success' => true, 'error' => '', 'body' => ''];
        }

        return $this->request('DELETE', $this->getTagsUrl(), ['tags' => $clean]);
    }

    public function testConnection(): array {
        return $this->request('OPTIONS', $this->getResourcesUrl(), null);
    }

    private function getResourcesUrl(): string {
        return $this->apiUrl . 'domains/' . rawurlencode($this->domain) . '/services/rp/cdn/resources';
    }

    private function getTagsUrl(): string {
        return $this->apiUrl . 'domains/' . rawurlencode($this->domain) . '/services/rp/cdn/tag';
    }

    private function request(string $method, string $url, ?array $body): array {
        $requestMeta = [
            'method' => $method,
            'url' => $url,
            'payload' => $body
        ];

        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Peakhour API is not configured. Please set API URL, API Key, and Domain.',
                'body' => '',
                'request' => $requestMeta
            ];
        }

        if (!function_exists('curl_init')) {
            return ['success' => false, 'error' => 'cURL extension is required.', 'body' => '', 'request' => $requestMeta];
        }

        $ch = curl_init($url);

        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json'
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20
        ];

        if (!is_null($body)) {
            $options[CURLOPT_POSTFIELDS] = json_encode($body);
        }

        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            return ['success' => false, 'error' => $error, 'body' => '', 'request' => $requestMeta];
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            return ['success' => true, 'error' => '', 'body' => (string)$response, 'request' => $requestMeta];
        }

        return [
            'success' => false,
            'error' => 'HTTP ' . $httpCode . ': ' . (string)$response,
            'body' => (string)$response,
            'request' => $requestMeta
        ];
    }
}

