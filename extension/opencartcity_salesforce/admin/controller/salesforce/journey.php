<?php
namespace Opencart\Admin\Controller\Extension\OpencartcitySalesforce\Salesforce;

class Journey extends \Opencart\System\Engine\Controller {
  public function index(): void {
    $this->ensurePermissions();

    $this->load->model('extension/opencartcity_salesforce/salesforce/opc_salesforce');

    $this->model_extension_opencartcity_salesforce_salesforce_opc_salesforce->upgradeTable();

    $this->load->language('extension/opencartcity_salesforce/salesforce/journey');

    $this->document->setTitle($this->language->get('heading_title'));

    $data['breadcrumbs'] = [];

    $data['breadcrumbs'][] = [
      'text' => $this->language->get('text_home'),
      'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
    ];

    $data['breadcrumbs'][] = [
      'text' => $this->language->get('text_salesforce'),
      'href' => $this->url->link('extension/opencartcity_salesforce/module/opc_salesforce', 'user_token=' . $this->session->data['user_token'])
    ];

    $data['breadcrumbs'][] = [
      'text' => $this->language->get('heading_title'),
      'href' => $this->url->link('extension/opencartcity_salesforce/salesforce/journey', 'user_token=' . $this->session->data['user_token'])
    ];

    $data['save'] = $this->url->link('extension/opencartcity_salesforce/salesforce/journey.save', 'user_token=' . $this->session->data['user_token']);
    $data['test_auth'] = $this->url->link('extension/opencartcity_salesforce/salesforce/journey.testAuth', 'user_token=' . $this->session->data['user_token']);
    $data['trigger_order'] = $this->url->link('extension/opencartcity_salesforce/salesforce/journey.triggerOrder', 'user_token=' . $this->session->data['user_token']);
    $data['back'] = $this->url->link('extension/opencartcity_salesforce/module/opc_salesforce', 'user_token=' . $this->session->data['user_token']);

    if ($this->request->server['HTTPS']) {
      $data['sfmc_cron_url'] = \HTTPS_CATALOG . 'index.php?route=extension/opencartcity_salesforce/salesforce/sfmc.process&key=YOUR_CLIENT_SECRET';
      $data['abandoned_preview_url'] = \HTTPS_CATALOG . 'index.php?route=extension/opencartcity_salesforce/salesforce/abandoned&key=YOUR_CLIENT_SECRET';
    } else {
      $data['sfmc_cron_url'] = \HTTP_CATALOG . 'index.php?route=extension/opencartcity_salesforce/salesforce/sfmc.process&key=YOUR_CLIENT_SECRET';
      $data['abandoned_preview_url'] = \HTTP_CATALOG . 'index.php?route=extension/opencartcity_salesforce/salesforce/abandoned&key=YOUR_CLIENT_SECRET';
    }

    $config_keys = [
      'status',
      'auth_url',
      'rest_url',
      'client_id',
      'client_secret',
      'event_definition_key',
      'logging',
    ];

    foreach ($config_keys as $key) {
      $setting_key = 'module_opc_salesforce_sfmc_' . $key;

      if (isset($this->request->post[$setting_key])) {
        $data[$setting_key] = $this->request->post[$setting_key];
      } else {
        $data[$setting_key] = $this->config->get($setting_key);
      }
    }

    $data['header'] = $this->load->controller('common/header');
    $data['column_left'] = $this->load->controller('common/column_left');
    $data['footer'] = $this->load->controller('common/footer');

    $this->response->setOutput($this->load->view('extension/opencartcity_salesforce/salesforce/journey', $data));
  }

  public function save(): void {
    $this->load->language('extension/opencartcity_salesforce/salesforce/journey');

    $json = [];

    if (!$this->user->hasPermission('modify', 'extension/opencartcity_salesforce/salesforce/journey')) {
      $json['error'] = $this->language->get('error_permission');
    }

    $enabled = !empty($this->request->post['module_opc_salesforce_sfmc_status']);

    if ($enabled) {
      $required_fields = [
        'auth_url' => 'error_auth_url',
        'rest_url' => 'error_rest_url',
        'client_id' => 'error_client_id',
        'client_secret' => 'error_client_secret',
        'event_definition_key' => 'error_event_definition_key',
      ];

      foreach ($required_fields as $field => $error_key) {
        $setting_key = 'module_opc_salesforce_sfmc_' . $field;

        if (!isset($this->request->post[$setting_key]) || trim((string)$this->request->post[$setting_key]) === '') {
          $json['error'][str_replace('_', '-', $field)] = $this->language->get($error_key);
        }
      }
    }

    if (!$json) {
      $this->load->model('setting/setting');

      $this->model_setting_setting->editSetting('module_opc_salesforce_sfmc', $this->request->post);

      $json['success'] = $this->language->get('text_success');
    }

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  public function testAuth(): void {
    $this->load->language('extension/opencartcity_salesforce/salesforce/journey');

    $json = [];

    if (!$this->user->hasPermission('modify', 'extension/opencartcity_salesforce/salesforce/journey')) {
      $json['error'] = $this->language->get('error_permission');
    }

    if (!$json) {
      $this->applyPostedSettings();

      $registry = [$this->registry];
      $sfmc = $this->load->library('extension/opencartcity_salesforce/sfmc', $registry);

      if ($sfmc->testAuthentication(true)) {
        $json['success'] = $this->language->get('text_test_auth_success');
      } else {
        $json['error'] = $this->language->get('error_test_auth');
      }
    }

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  public function triggerOrder(): void {
    $this->load->language('extension/opencartcity_salesforce/salesforce/journey');

    $json = [];

    if (!$this->user->hasPermission('modify', 'extension/opencartcity_salesforce/salesforce/journey')) {
      $json['error'] = $this->language->get('error_permission');
    }

    $order_id = (int)($this->request->post['order_id'] ?? 0);

    if (!$json && $order_id < 1) {
      $json['error'] = $this->language->get('error_order_id');
    }

    if (!$json) {
      $this->applyPostedSettings();

      $this->load->model('sale/order');

      $order_info = $this->model_sale_order->getOrder($order_id);

      if (!$order_info) {
        $json['error'] = $this->language->get('error_order_not_found');
      }
    }

    if (!$json) {
      $salesforce_order = $this->db->query("SELECT `salesforce_order_id` FROM `" . DB_PREFIX . "salesforce_order` WHERE `oc_order_id` = " . (int)$order_id . " LIMIT 1")->row;
      $salesforce_order_id = (string)($salesforce_order['salesforce_order_id'] ?? '');

      if ($salesforce_order_id === '') {
        $json['error'] = sprintf($this->language->get('error_order_not_synced'), $order_id);
      }
    }

    if (!$json) {
      $products = $this->model_sale_order->getProducts($order_id);
      $totals = $this->model_sale_order->getTotals($order_id);

      foreach ($products as $key => $product) {
        $sf_product = $this->db->query("SELECT `salesforce_product_id` FROM `" . DB_PREFIX . "salesforce_product` WHERE `oc_product_id` = " . (int)$product['product_id'] . " LIMIT 1")->row;
        $products[$key]['salesforce_product_id'] = $sf_product['salesforce_product_id'] ?? '';
      }

      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);
      $sfmc = $this->load->library('extension/opencartcity_salesforce/sfmc', $registry);

      $salesforce_customer_id = '';
      $customer_map = $salesforce->getSyncCustomer((int)$order_info['customer_id']);

      if (!empty($customer_map['salesforce_customer_id'])) {
        $salesforce_customer_id = $salesforce->getPersonContactId((string)$customer_map['salesforce_customer_id']);
      }

      if ($sfmc->triggerAbandonedOrderEvent([
        'order_id' => $order_id,
        'customer_id' => (int)$order_info['customer_id'],
        'salesforce_customer_id' => $salesforce_customer_id,
        'salesforce_order_id' => $salesforce_order_id,
        'firstname' => $order_info['firstname'],
        'lastname' => $order_info['lastname'],
        'email' => $order_info['email'],
        'products' => $products,
        'totals' => $totals,
      ], true, true)) {
        $json['success'] = sprintf($this->language->get('text_trigger_success'), $order_id);
      } else {
        $json['error'] = sprintf($this->language->get('error_trigger_failed'), $order_id);
      }
    }

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  private function applyPostedSettings(): void {
    $keys = [
      'module_opc_salesforce_sfmc_status',
      'module_opc_salesforce_sfmc_auth_url',
      'module_opc_salesforce_sfmc_rest_url',
      'module_opc_salesforce_sfmc_client_id',
      'module_opc_salesforce_sfmc_client_secret',
      'module_opc_salesforce_sfmc_event_definition_key',
      'module_opc_salesforce_sfmc_logging',
    ];

    foreach ($keys as $key) {
      if (isset($this->request->post[$key])) {
        $this->config->set($key, $this->request->post[$key]);
      }
    }
  }

  private function ensurePermissions(): void {
    $this->load->model('user/user_group');

    $route = 'extension/opencartcity_salesforce/salesforce/journey';

    if (!$this->user->hasPermission('access', $route)) {
      $this->model_user_user_group->addPermission($this->user->getGroupId(), 'access', $route);
      $this->model_user_user_group->addPermission($this->user->getGroupId(), 'modify', $route);
    }
  }
}
