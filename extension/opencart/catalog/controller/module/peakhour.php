<?php

namespace Opencart\Catalog\Controller\Extension\Opencart\Module;



class Peakhour extends \Opencart\System\Engine\Controller {

    private $peakhourState = null;



    public function onBeforeController(&$route, &$args): void {

        if (strpos((string)$route, 'extension/opencart/module/peakhour') === 0) {

            return;

        }



        $setting = $this->getSetting();



        if (empty($setting['module_peakhour_status'])) {

            return;

        }



        if (!empty($setting['module_peakhour_vary_login']) && $this->customer->isLogged()) {

            $this->ensureLoggedInVaryCookies();

        } elseif (!empty($setting['module_peakhour_vary_login']) && $this->cart->countProducts() > 0) {

            $this->touchPrivateCookie();

        }



        $mainRoute = (string)($this->request->get['route'] ?? 'common/home');



        if ((string)$route !== $mainRoute) {

            return;

        }



        $uri = isset($_SERVER['REQUEST_URI']) ? trim((string)$_SERVER['REQUEST_URI']) : '';

        $cacheable = $this->isRouteCacheable($mainRoute, $uri, $setting);



        $this->peakhourState = [

            'main_route' => $mainRoute,

            'cacheable' => $cacheable,

            'tags' => $this->buildTags($mainRoute),

            'ttl' => (int)($setting['module_peakhour_public_ttl'] ?? 120000),

            'setting' => $setting

        ];



        if (!$cacheable) {

            $this->applySessionResponseHeaders();

            $this->applyVary($setting);

        }

    }



    public function onAfterController(&$route, &$args, &$output): void {

        if (!$this->peakhourState) {

            return;

        }



        if ((string)$route !== $this->peakhourState['main_route']) {

            return;

        }



        $setting = $this->peakhourState['setting'];



        if (!$this->peakhourState['cacheable']) {

            $this->applySessionResponseHeaders();

            $this->applyVary($setting);



            return;

        }



        if (function_exists('http_response_code')) {

            $httpCode = (int)http_response_code();



            if ($httpCode > 201) {

                return;

            }

        }



        $ttl = max(0, (int)$this->peakhourState['ttl']);

        $this->response->addHeader('Peakhour-Cdn-Cache-Control:public,max-age=' . $ttl);

        $this->applyBrowserCacheHeaders();



        $tags = array_values(array_unique(array_filter($this->peakhourState['tags'])));



        if ($tags) {

            $this->response->addHeader('X-OpenCart-Tag:' . implode(',', $tags));

        }



        $this->applyVary($setting);

    }



    public function onLoginAfter(&$route, &$args, &$output): void {

        $setting = $this->getSetting();



        if (empty($setting['module_peakhour_status']) || empty($setting['module_peakhour_vary_login'])) {

            return;

        }



        if ($this->customer->isLogged()) {

            $this->ensureLoggedInVaryCookies();

        }

    }



    public function onLogoutAfter(&$route, &$args, &$output): void {

        $setting = $this->getSetting();



        if (empty($setting['module_peakhour_status'])) {

            return;

        }



        $this->clearLoggedInVaryCookies();

    }



    public function onCartAjaxBefore(&$route, &$args): void {

        $setting = $this->getSetting();

        if (empty($setting['module_peakhour_status'])) {

            return;

        }



        $this->touchPrivateCookie();

        $this->applySessionResponseHeaders();

        $this->applyVary($setting);

    }



    public function onCartAjaxAfter(&$route, &$args, &$output): void {

        $setting = $this->getSetting();

        if (empty($setting['module_peakhour_status'])) {

            return;

        }



        $this->applySessionResponseHeaders();

        $this->applyVary($setting);

    }



    private function isRouteCacheable(string $route, string $uri, array $setting): bool {

        if ($this->isSessionUri($uri) || $this->isDynamicQueryUri($uri)) {

            return false;

        }



        if ($this->isDynamicRoute($route)) {

            return false;

        }



        if ($this->customer->isLogged()) {

            return false;

        }



        $includeUrls = $this->splitLines($setting['module_peakhour_include_urls'] ?? '');

        $excludeLoginUrls = $this->splitLines($setting['module_peakhour_exclude_login_urls'] ?? '');

        $excludeUrls = $this->splitLines($setting['module_peakhour_exclude_urls'] ?? '');



        $forcedAllow = $includeUrls && in_array($uri, $includeUrls, true);

        if ($forcedAllow) {

            if ($this->isDynamicRoute($route) || $this->isSessionUri($uri) || $this->isDynamicQueryUri($uri)) {

                return false;

            }



            return true;

        }



        if ($excludeUrls && in_array($uri, $excludeUrls, true)) {

            return false;

        }



        if ($excludeLoginUrls && in_array($uri, $excludeLoginUrls, true)) {

            return false;

        }



        return in_array($route, [

            'common/home',

            'product/category',

            'product/product',

            'product/manufacturer',

            'product/manufacturer.info',

            'information/information'

        ], true);

    }



    private function buildTags(string $route): array {

        $tags = ['page_' . str_replace(['/', '.'], '_', $route)];



        if (isset($this->request->get['product_id'])) {

            $tags[] = 'P' . (int)$this->request->get['product_id'];

        }



        if (isset($this->request->get['information_id'])) {

            $tags[] = 'I' . (int)$this->request->get['information_id'];

        }



        if (isset($this->request->get['manufacturer_id'])) {

            $tags[] = 'M' . (int)$this->request->get['manufacturer_id'];

        }



        if (isset($this->request->get['path'])) {

            $parts = explode('_', (string)$this->request->get['path']);

            $last = (int)end($parts);

            if ($last > 0) {

                $tags[] = 'C' . $last;

            }

        }



        return $tags;

    }



    private function applyBrowserCacheHeaders(): void {

        $this->response->addHeader('Cache-Control: public, max-age=0, must-revalidate');

        $this->response->addHeader('Pragma: cache');

    }



    private function applyLoggedInResponseHeaders(): void {

        $this->response->addHeader('Peakhour-Cdn-Cache-Control:private,max-age=0');

        $this->response->addHeader('Cache-Control: private, no-store, must-revalidate');

        $this->response->addHeader('Pragma: no-cache');

    }



    private function applySessionResponseHeaders(): void {

        $this->response->addHeader('Peakhour-Cdn-Cache-Control:private,no-store,max-age=0');

        $this->response->addHeader('Cache-Control: private, no-store, no-cache, must-revalidate');

        $this->response->addHeader('Pragma: no-cache');

        $this->response->addHeader('Expires: 0');

    }



    private function isDynamicRoute(string $route): bool {

        if ($route === '') {

            return false;

        }



        foreach (['common/cart', 'checkout/', 'account/', 'api/', 'product/search', 'extension/isearch', 'extension/ajax_quick_checkout'] as $prefix) {

            if ($route === rtrim($prefix, '/') || str_starts_with($route, $prefix)) {

                return true;

            }

        }



        return in_array($route, ['product/compare', 'error/not_found'], true);

    }



    private function isDynamicQueryUri(string $uri): bool {

        $query = parse_url($uri, PHP_URL_QUERY);

        if (!is_string($query) || $query === '') {

            return false;

        }



        parse_str($query, $params);

        $route = isset($params['route']) ? (string)$params['route'] : '';



        return $route !== '' && $this->isDynamicRoute($route);

    }



    private function isSessionUri(string $uri): bool {

        $path = strtolower((string)(parse_url($uri, PHP_URL_PATH) ?: $uri));

        $path = rtrim($path, '/') ?: '/';



        foreach (['/cart', '/checkout', '/search'] as $sessionPath) {

            if ($path === $sessionPath || str_starts_with($path, $sessionPath . '/')) {

                return true;

            }

        }



        return false;

    }



    private function ensureLoggedInVaryCookies(): void {

        $options = $this->getVaryCookieOptions();



        if (!isset($_COOKIE['phc_private'])) {

            setcookie('phc_private', md5((string)mt_rand()), $options);

        }



        $value = $this->buildVaryCookieValue(true);



        if (!isset($_COOKIE['_phcache_vary']) || (string)$_COOKIE['_phcache_vary'] !== $value) {

            setcookie('_phcache_vary', $value, $options);

        }

    }



    private function clearLoggedInVaryCookies(): void {

        $options = array_merge($this->getVaryCookieOptions(), ['expires' => 1]);



        setcookie('_phcache_vary', '', $options);

        setcookie('phc_private', '', $options);

    }



    private function getVaryCookieOptions(): array {

        return [

            'expires' => 0,

            'path' => $this->config->get('session_path') ?: '/',

            'secure' => !empty($this->request->server['HTTPS']),

            'httponly' => false,

            'samesite' => $this->config->get('session_samesite') ?: 'Lax'

        ];

    }



    private function buildVaryCookieValue(bool $loggedIn): string {

        $vary = [];



        if ($loggedIn) {

            $vary['session'] = 'loggedIn';

        }



        // if (isset($this->session->data['currency']) && $this->session->data['currency'] !== $this->config->get('config_currency')) {

        //     $vary['currency'] = $this->session->data['currency'];

        // }



        // if (isset($this->session->data['language']) && $this->session->data['language'] !== $this->config->get('config_language')) {

        //     $vary['language'] = $this->session->data['language'];

        // }



        if (!$loggedIn && !$vary && isset($_COOKIE['phc_private'])) {

            $vary['session'] = 'loggedOut';

        }



        ksort($vary);



        if (!$vary) {

            return '';

        }



        $pairs = [];



        foreach ($vary as $key => $item) {

            $pairs[] = rawurlencode((string)$key) . ':' . rawurlencode((string)$item);

        }



        return implode(',', $pairs);

    }



    private function applyVary(array $setting): void {

        if ($this->customer->isLogged()) {

            if (empty($setting['module_peakhour_vary_login'])) {

                return;

            }



            $this->ensureLoggedInVaryCookies();



            return;

        }



        $value = $this->buildVaryCookieValue(false);



        if ($value === '') {

            if (isset($_COOKIE['_phcache_vary'])) {

                setcookie('_phcache_vary', '', array_merge($this->getVaryCookieOptions(), ['expires' => 1]));

            }



            return;

        }



        $options = $this->getVaryCookieOptions();



        if (!isset($_COOKIE['_phcache_vary']) || (string)$_COOKIE['_phcache_vary'] !== $value) {

            setcookie('_phcache_vary', $value, $options);

        }

    }



    private function touchPrivateCookie(): void {

        if (!isset($_COOKIE['phc_private'])) {

            setcookie('phc_private', md5((string)mt_rand()), $this->getVaryCookieOptions());

        }

    }



    private function splitLines(string $value): array {

        if (trim($value) === '') {

            return [];

        }



        $lines = preg_split('/\r\n|\r|\n/', $value);

        $lines = array_map('trim', $lines ?: []);



        return array_values(array_filter($lines, static function($line) { return $line !== ''; }));

    }



    private function getSetting(): array {

        $this->load->model('setting/setting');



        return $this->model_setting_setting->getSetting('module_peakhour');

    }

    public function onEmptyCart(&$route, &$args, &$output): void {

        if (!$this->isCurrentPageCacheable()) {

            return;

        }



        if ($this->customer->isLogged()) {

            $this->ensureLoggedInVaryCookies();

        }



        $this->load->language('common/cart');



        $currency = $this->session->data['currency'] ?? $this->config->get('config_currency');

        $zero = $this->currency->format(0, $currency);



        $output = $this->load->view('common/cart', [

            'text_items' => sprintf($this->language->get('text_items'), 0),

            'text_total_items' => sprintf($this->language->get('text_total_items'), $zero),

            'products' => [],

            'totals' => [],

            'weight' => '',

            'free_shipping_indicator' => '',

            'cart' => $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language')),

            'checkout' => $this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language')),

            'list' => $this->url->link('common/cart.info', 'language=' . $this->config->get('config_language')),

            'remove' => $this->url->link('common/cart.remove', 'language=' . $this->config->get('config_language')),

            'increment_quantity' => $this->url->link('common/cart.increment_quantity', 'language=' . $this->config->get('config_language')),

            'decrement_quantity' => $this->url->link('common/cart.decrement_quantity', 'language=' . $this->config->get('config_language')),

            'check_route' => (string)($this->request->get['route'] ?? ''),

            'hide_coupon' => false

        ]);

    }


    public function onAddAjax(&$route, &$args, &$output): void {

        if (!$this->isCurrentPageCacheable()) {

            return;

        }



        $cart_info = $this->url->link('common/cart.info', 'language=' . $this->config->get('config_language'));

        $cart_info .= (str_contains($cart_info, '?') ? '&' : '?') . '_nc=' . time();



        $output .= '<script>$(function(){try{$("#cart").load("' . htmlspecialchars($cart_info, ENT_QUOTES, 'UTF-8') . '");}catch(e){}});</script>';

    }



    private function isCurrentPageCacheable(): bool {

        $setting = $this->getSetting();



        if (empty($setting['module_peakhour_status'])) {

            return false;

        }



        $mainRoute = (string)($this->request->get['route'] ?? 'common/home');

        $uri = isset($_SERVER['REQUEST_URI']) ? trim((string)$_SERVER['REQUEST_URI']) : '';



        return $this->isRouteCacheable($mainRoute, $uri, $setting);

    }


}


