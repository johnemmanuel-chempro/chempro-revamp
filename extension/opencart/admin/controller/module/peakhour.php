<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Module;

class Peakhour extends \Opencart\System\Engine\Controller {
    public function index(): void {
        $this->load->language('extension/opencart/module/peakhour');

        $this->document->setTitle($this->language->get('heading_title'));

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/opencart/module/peakhour', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['save'] = $this->url->link('extension/opencart/module/peakhour.save', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');
        $data['purge_all'] = $this->url->link('extension/opencart/module/peakhour.purgeAll', 'user_token=' . $this->session->data['user_token']);

        $setting = $this->getSetting();

        $data['module_peakhour_status'] = !empty($setting['module_peakhour_status']);
        $data['module_peakhour_api_key'] = $setting['module_peakhour_api_key'] ?? '';
        $data['module_peakhour_peakhour_domain'] = $setting['module_peakhour_peakhour_domain'] ?? '';
        $data['module_peakhour_peakhour_url'] = $setting['module_peakhour_peakhour_url'] ?? 'https://www.peakhour.io/api/v1/';
        $data['module_peakhour_public_ttl'] = $setting['module_peakhour_public_ttl'] ?? '7776000';
        $data['module_peakhour_vary_login'] = isset($setting['module_peakhour_vary_login']) ? (bool)$setting['module_peakhour_vary_login'] : true;
        $data['module_peakhour_include_urls'] = $setting['module_peakhour_include_urls'] ?? '';
        $data['module_peakhour_exclude_login_urls'] = $setting['module_peakhour_exclude_login_urls'] ?? '';
        $data['module_peakhour_exclude_urls'] = $setting['module_peakhour_exclude_urls'] ?? '';
        $data['module_peakhour_purge_urls'] = '';

        $data['error_warning'] = $this->session->data['error_warning'] ?? '';
        $data['success'] = $this->session->data['success'] ?? '';

        unset($this->session->data['error_warning']);
        unset($this->session->data['success']);

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/opencart/module/peakhour', $data));
    }

    public function save(): void {
        $this->load->language('extension/opencart/module/peakhour');

        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/opencart/module/peakhour')) {
            $json['error'] = $this->language->get('error_permission');
        }

        if (!$json) {
            $this->load->model('setting/setting');
            $this->model_setting_setting->editSetting('module_peakhour', $this->request->post);

            if (isset($this->request->post['peakhour_action']) && $this->request->post['peakhour_action'] === 'purge_urls') {
                $urlsText = (string)($this->request->post['module_peakhour_purge_urls'] ?? '');
                $result = $this->purgeUrlsFromText($urlsText);
                $urls = preg_split('/\r\n|\r|\n/', $urlsText) ?: [];
                $this->logPurgeApiResult('purge_urls', $result, ['urls' => array_values(array_filter(array_map('trim', $urls)))]);

                if ($result['success']) {
                    $json['success'] = 'Settings saved and URL(s) purged successfully.';
                } else {
                    $json['error'] = $result['error'];
                }
            } else {
                $json['success'] = $this->language->get('text_success');
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function install(): void {
        $this->load->model('user/user_group');
        $this->model_user_user_group->addPermission((int)$this->user->getGroupId(), 'access', 'extension/opencart/module/peakhour');
        $this->model_user_user_group->addPermission((int)$this->user->getGroupId(), 'modify', 'extension/opencart/module/peakhour');

        $this->load->model('setting/event');

        $this->uninstall();

        $this->addEvent('peakhour_init', 'catalog/controller/*/before', 'onBeforeController', 1);
        $this->addEvent('peakhour_finalize', 'catalog/controller/*/after', 'onAfterController', 999);
        $this->addEvent('peakhour_login', 'catalog/controller/account/login/login/after', 'onLoginAfter', 1);
        $this->addEvent('peakhour_logout', 'catalog/controller/account/logout/after', 'onLogoutAfter', 1);
        $this->addEvent('peakhour_empty_cart', 'catalog/controller/common/cart/after', 'onEmptyCart', 999);
        $this->addEvent('peakhour_add_ajax', 'catalog/controller/common/header/after', 'onAddAjax', 999);

        $cartAjaxRoutes = [
            'common/cart.info',
            'common/cart.remove',
            'common/cart.increment_quantity',
            'common/cart.decrement_quantity',
            'common/cart.couponsave',
            'checkout/cart.add',
            'checkout/cart.remove',
            'checkout/cart.edit'
        ];

        foreach ($cartAjaxRoutes as $index => $cartAjaxRoute) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $this->addEvent('peakhour_cart_ajax_before_' . $suffix, 'catalog/controller/' . $cartAjaxRoute . '/before', 'onCartAjaxBefore', 0);
            $this->addEvent('peakhour_cart_ajax_after_' . $suffix, 'catalog/controller/' . $cartAjaxRoute . '/after', 'onCartAjaxAfter', 1000);
        }
        $this->addEvent('peakhour_button_purgeall', 'admin/view/common/header/after', 'onAdminHeaderAfter', 1);

        $this->addEvent('peakhour_product_add', 'admin/model/catalog/product/addProduct/after', 'onProductAdd', 1);
        $this->addEvent('peakhour_product_edit', 'admin/model/catalog/product/editProduct/after', 'onProductEdit', 1);
        $this->addEvent('peakhour_product_delete', 'admin/model/catalog/product/deleteProduct/after', 'onProductDelete', 1);

        $this->addEvent('peakhour_category_add', 'admin/model/catalog/category/addCategory/after', 'onCategoryAdd', 1);
        $this->addEvent('peakhour_category_edit', 'admin/model/catalog/category/editCategory/after', 'onCategoryEdit', 1);
        $this->addEvent('peakhour_category_delete', 'admin/model/catalog/category/deleteCategory/after', 'onCategoryDelete', 1);

        $this->addEvent('peakhour_information_add', 'admin/model/catalog/information/addInformation/after', 'onInformationAdd', 1);
        $this->addEvent('peakhour_information_edit', 'admin/model/catalog/information/editInformation/after', 'onInformationEdit', 1);
        $this->addEvent('peakhour_information_delete', 'admin/model/catalog/information/deleteInformation/after', 'onInformationDelete', 1);

        $this->addEvent('peakhour_manufacturer_add', 'admin/model/catalog/manufacturer/addManufacturer/after', 'onManufacturerAdd', 1);
        $this->addEvent('peakhour_manufacturer_edit', 'admin/model/catalog/manufacturer/editManufacturer/after', 'onManufacturerEdit', 1);
        $this->addEvent('peakhour_manufacturer_delete', 'admin/model/catalog/manufacturer/deleteManufacturer/after', 'onManufacturerDelete', 1);

        $this->load->model('setting/setting');

        $existing = $this->model_setting_setting->getSetting('module_peakhour');
        $defaults = [
            'module_peakhour_status' => '1',
            'module_peakhour_peakhour_url' => 'https://www.peakhour.io/api/v1/',
            'module_peakhour_public_ttl' => '7776000',
            'module_peakhour_vary_login' => '1',
            'module_peakhour_include_urls' => '',
            'module_peakhour_exclude_login_urls' => '',
            'module_peakhour_exclude_urls' => ''
        ];

        $this->model_setting_setting->editSetting('module_peakhour', array_merge($defaults, $existing));
    }

    public function uninstall(): void {
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('peakhour_init');
        $this->model_setting_event->deleteEventByCode('peakhour_finalize');
        $this->model_setting_event->deleteEventByCode('peakhour_login');
        $this->model_setting_event->deleteEventByCode('peakhour_logout');
        $this->model_setting_event->deleteEventByCode('peakhour_empty_cart');
        $this->model_setting_event->deleteEventByCode('peakhour_add_ajax');

        for ($i = 0; $i < 20; $i++) {
            $suffix = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $this->model_setting_event->deleteEventByCode('peakhour_cart_ajax_before_' . $suffix);
            $this->model_setting_event->deleteEventByCode('peakhour_cart_ajax_after_' . $suffix);
        }

        $this->model_setting_event->deleteEventByCode('peakhour_button_purgeall');
        $this->model_setting_event->deleteEventByCode('peakhour_product_add');
        $this->model_setting_event->deleteEventByCode('peakhour_product_edit');
        $this->model_setting_event->deleteEventByCode('peakhour_product_delete');
        $this->model_setting_event->deleteEventByCode('peakhour_category_add');
        $this->model_setting_event->deleteEventByCode('peakhour_category_edit');
        $this->model_setting_event->deleteEventByCode('peakhour_category_delete');
        $this->model_setting_event->deleteEventByCode('peakhour_information_add');
        $this->model_setting_event->deleteEventByCode('peakhour_information_edit');
        $this->model_setting_event->deleteEventByCode('peakhour_information_delete');
        $this->model_setting_event->deleteEventByCode('peakhour_manufacturer_add');
        $this->model_setting_event->deleteEventByCode('peakhour_manufacturer_edit');
        $this->model_setting_event->deleteEventByCode('peakhour_manufacturer_delete');
    }

    public function purgeAll(): void {
        if (!$this->user->hasPermission('modify', 'extension/opencart/module/peakhour')) {
            $this->session->data['error_warning'] = $this->language->get('error_permission');
            $this->response->redirect($this->url->link('extension/opencart/module/peakhour', 'user_token=' . $this->session->data['user_token']));
            return;
        }

        $client = $this->getClient();
        $result = $client->purgeAll();
        $this->logPurgeApiResult('purge_all', $result);

        if ($result['success']) {
            $this->session->data['success'] = 'Purge All request sent successfully.';
        } else {
            $this->session->data['error_warning'] = $result['error'];
        }

        $this->response->redirect($this->url->link('extension/opencart/module/peakhour', 'user_token=' . $this->session->data['user_token']));
    }

    public function onAdminHeaderAfter(&$route, &$args, &$output): void {
        if (!$this->user || !$this->user->hasPermission('modify', 'extension/opencart/module/peakhour')) {
            return;
        }

        $setting = $this->getSetting();

        if (empty($setting['module_peakhour_status'])) {
            return;
        }

        $link = $this->url->link('extension/opencart/module/peakhour.purgeAll', 'user_token=' . $this->session->data['user_token']);
        $label = 'Purge All Peakhour Cache';
        $button = '<li id="nav-peakhour-btn" class="nav-item"><a href="' . $link . '" class="nav-link"><i class="fas fa-hourglass-end"></i> <span class="d-none d-md-inline">' . $label . '</span></a></li>';

        if (strpos($output, '<li id="nav-notification"') !== false) {
            $output = str_replace('<li id="nav-notification"', $button . '<li id="nav-notification"', $output);
            return;
        }

        if (strpos($output, '<li id="nav-logout"') !== false) {
            $output = str_replace('<li id="nav-logout"', $button . '<li id="nav-logout"', $output);
        } elseif (strpos($output, '</ul>') !== false) {
            $output = str_replace('</ul>', $button . '</ul>', $output);
        }
    }

    public function onProductAdd(&$route, &$args, &$output): void {
        $tags = [];

        if (!empty($output)) {
            $tags[] = 'P' . (int)$output;
        }

        if (isset($args[0]['product_category']) && is_array($args[0]['product_category'])) {
            foreach ($args[0]['product_category'] as $category_id) {
                $tags[] = 'C' . (int)$category_id;
            }
        }

        $this->purgeTags($tags);
    }

    public function onProductEdit(&$route, &$args, &$output): void {
        $product_id = (int)($args[0] ?? 0);
        $tags = ['P' . $product_id];

        $setting = $this->getSetting();
        if (!empty($setting['module_peakhour_purge_category'])) {
            $this->load->model('catalog/product');
            $categories = $this->model_catalog_product->getCategories($product_id);

            foreach ($categories as $category_id) {
                $tags[] = 'C' . (int)$category_id;
            }
        }

        $this->purgeTags($tags);
    }

    public function onProductDelete(&$route, &$args, &$output): void {
        $product_id = (int)($args[0] ?? 0);
        $this->purgeTags(['P' . $product_id]);
    }

    public function onCategoryAdd(&$route, &$args, &$output): void {
        $category_id = (int)$output;
        $this->purgeTags(['Category', 'C' . $category_id]);
    }

    public function onCategoryEdit(&$route, &$args, &$output): void {
        $category_id = (int)($args[0] ?? 0);
        $this->purgeTags(['Category', 'C' . $category_id]);
    }

    public function onCategoryDelete(&$route, &$args, &$output): void {
        $category_id = (int)($args[0] ?? 0);
        $this->purgeTags(['Category', 'C' . $category_id]);
    }

    public function onInformationAdd(&$route, &$args, &$output): void {
        $information_id = (int)$output;
        $this->purgeTags(['Information', 'I' . $information_id]);
    }

    public function onInformationEdit(&$route, &$args, &$output): void {
        $information_id = (int)($args[0] ?? 0);
        $this->purgeTags(['Information', 'I' . $information_id]);
    }

    public function onInformationDelete(&$route, &$args, &$output): void {
        $information_id = (int)($args[0] ?? 0);
        $this->purgeTags(['Information', 'I' . $information_id]);
    }

    public function onManufacturerAdd(&$route, &$args, &$output): void {
        $manufacturer_id = (int)$output;
        $this->purgeTags(['Manufacturer', 'M' . $manufacturer_id]);
    }

    public function onManufacturerEdit(&$route, &$args, &$output): void {
        $manufacturer_id = (int)($args[0] ?? 0);
        $this->purgeTags(['Manufacturer', 'M' . $manufacturer_id]);
    }

    public function onManufacturerDelete(&$route, &$args, &$output): void {
        $manufacturer_id = (int)($args[0] ?? 0);
        $this->purgeTags(['Manufacturer', 'M' . $manufacturer_id]);
    }

    private function purgeUrlsFromText(string $urlsText): array {
        $urls = preg_split('/\r\n|\r|\n/', $urlsText);
        $cleanUrls = array_values(array_filter(array_map('trim', $urls ?: [])));

        $this->log->write('[Peakhour API] ' . json_encode([
            'action' => 'purge_urls_requested',
            'count' => count($cleanUrls),
            'urls' => $cleanUrls
        ]));

        $client = $this->getClient();
        return $client->purgeUrls($cleanUrls);
    }

    private function purgeTags(array $tags): void {
        $setting = $this->getSetting();

        if (empty($setting['module_peakhour_status'])) {
            return;
        }

        $client = $this->getClient();
        $result = $client->purgeTags($tags);
        $this->logPurgeApiResult('purge_tags', $result, ['tags' => array_values($tags)]);

        if (!$result['success']) {
            $this->log->write('[Peakhour] Tag purge failed: ' . $result['error']);
        }
    }

    private function getSetting(): array {
        $this->load->model('setting/setting');
        return $this->model_setting_setting->getSetting('module_peakhour');
    }

    private function getClient(): \PeakhourClient {
        include_once(DIR_EXTENSION . 'opencart/system/library/peakhour_client.php');
        return new \PeakhourClient($this->getSetting());
    }

    private function logPurgeApiResult(string $action, array $result, array $context = []): void {
        $success = !empty($result['success']);
        $payload = [
            'action' => $action,
            'success' => $success,
            'error' => $result['error'] ?? '',
            'body' => $result['body'] ?? '',
            'request' => $result['request'] ?? [],
            'context' => $context
        ];

        $this->log->write('[Peakhour API] ' . json_encode($payload));
    }

    private function addEvent(string $code, string $trigger, string $method, int $sortOrder): void {
        $actionBase = 'extension/opencart/module/peakhour';

        if (version_compare(VERSION, '4.0.2.0', '>=')) {
            $this->model_setting_event->addEvent([
                'code' => $code,
                'description' => 'Peakhour',
                'trigger' => $trigger,
                'action' => $actionBase . '.' . $method,
                'status' => true,
                'sort_order' => $sortOrder
            ]);
        } elseif (version_compare(VERSION, '4.0.1.0', '>=')) {
            $this->model_setting_event->addEvent([
                'code' => $code,
                'description' => 'Peakhour',
                'trigger' => $trigger,
                'action' => $actionBase . '|' . $method,
                'status' => true,
                'sort_order' => $sortOrder
            ]);
        } else {
            $this->model_setting_event->addEvent($code, 'Peakhour', $trigger, $actionBase . '|' . $method, true, $sortOrder);
        }
    }
}