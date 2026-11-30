<?php
namespace Opencart\Admin\Controller\Extension\OpencartcitySalesforce\Module;
class OpcSalesforce extends \Opencart\System\Engine\Controller {
  public function install(): void {
    $this->load->model('extension/opencartcity_salesforce/salesforce/opc_salesforce');

    $this->model_extension_opencartcity_salesforce_salesforce_opc_salesforce->createTable();

    $this->registerEvents();
    $this->registerPermissions();
  }

  public function uninstall(): void {
    $this->load->model('extension/opencartcity_salesforce/salesforce/opc_salesforce');

    $this->load->model('setting/event');

    $this->model_extension_opencartcity_salesforce_salesforce_opc_salesforce->dropTable();

    $this->model_setting_event->deleteEventByCode('opc_salesforce');
  }

  private function registerEvents(): void {
    $this->load->model('setting/event');

    $this->model_setting_event->deleteEventByCode('opc_salesforce');

    $events = [
      [
        'trigger' => 'admin/model/customer/customer.addCustomer/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/customer.auto_sync'
      ],
      [
        'trigger' => 'admin/model/customer/customer.editCustomer/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/customer.auto_sync'
      ],
      [
        'trigger' => 'admin/model/customer/customer.deleteCustomer/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/customer.auto_delete'
      ],
      [
        'trigger' => 'catalog/model/account/customer.addCustomer/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/customer.auto_sync'
      ],
      [
        'trigger' => 'catalog/model/account/customer.editCustomer/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/customer.auto_sync'
      ],
      [
        'trigger' => 'catalog/model/account/customer.editNewsletter/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/customer.auto_sync'
      ],
      [
        'trigger' => 'catalog/model/marketing/coupon.createNewsletterCoupon/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/coupon.sync_welcome_voucher'
      ],
      [
        'trigger' => 'catalog/model/marketing/coupon.logNewsletterSubscription/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/coupon.sync_newsletter_subscriber'
      ],
      [
        'trigger' => 'admin/model/catalog/product.addProduct/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/product.auto_sync'
      ],
      [
        'trigger' => 'admin/model/catalog/product.editProduct/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/product.auto_sync'
      ],
      [
        'trigger' => 'catalog/model/checkout/order.addHistory/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/order.auto_sync'
      ],
      [
        'trigger' => 'admin/model/sale/order.deleteOrder/after',
        'action' => 'extension/opencartcity_salesforce/salesforce/order.auto_delete'
      ],
      [
        'trigger' => 'admin/view/common/column_left/before',
        'action' => 'extension/opencartcity_salesforce/module/opc_salesforce.menu'
      ]
    ];

    foreach ($events as $event) {
      $this->model_setting_event->addEvent([
        'code' => 'opc_salesforce',
        'description' => '',
        'trigger' => $event['trigger'],
        'action' => $event['action'],
        'status' => 1,
        'sort_order' => 0
      ]);
    }
  }

  private function registerPermissions(): void {
    $this->load->model('user/user_group');

    $routes = [
      'extension/opencartcity_salesforce/module/opc_salesforce',
      'extension/opencartcity_salesforce/salesforce/customer',
      'extension/opencartcity_salesforce/salesforce/product',
      'extension/opencartcity_salesforce/salesforce/order',
      'extension/opencartcity_salesforce/salesforce/journey',
    ];

    foreach ($routes as $route) {
      $this->model_user_user_group->addPermission($this->user->getGroupId(), 'access', $route);
      $this->model_user_user_group->addPermission($this->user->getGroupId(), 'modify', $route);
    }
  }

  private function ensureEvents(): void {
    $this->load->model('setting/event');

    $events = array_filter(
      $this->model_setting_event->getEvents(),
      static fn(array $event): bool => ($event['code'] ?? '') === 'opc_salesforce'
    );

    if (!$events) {
      $this->registerEvents();
      $this->registerPermissions();

      return;
    }

    foreach ($events as $event) {
      if (strpos((string)($event['action'] ?? ''), '|') !== false) {
        $this->registerEvents();
        $this->registerPermissions();

        return;
      }
    }

    $order_trigger_registered = false;

    foreach ($events as $event) {
      if (($event['trigger'] ?? '') === 'catalog/model/checkout/order.addHistory/after') {
        $order_trigger_registered = true;
        break;
      }
    }

    if (!$order_trigger_registered) {
      $this->registerEvents();
      $this->registerPermissions();

      return;
    }

    $newsletter_trigger_registered = false;

    foreach ($events as $event) {
      if (($event['trigger'] ?? '') === 'catalog/model/account/customer.editNewsletter/after') {
        $newsletter_trigger_registered = true;
        break;
      }
    }

    if (!$newsletter_trigger_registered) {
      $this->registerEvents();
      $this->registerPermissions();

      return;
    }

    $welcome_voucher_trigger_registered = false;

    foreach ($events as $event) {
      if (($event['trigger'] ?? '') === 'catalog/model/marketing/coupon.createNewsletterCoupon/after') {
        $welcome_voucher_trigger_registered = true;
        break;
      }
    }

    if (!$welcome_voucher_trigger_registered) {
      $this->registerEvents();
      $this->registerPermissions();

      return;
    }

    $newsletter_log_trigger_registered = false;

    foreach ($events as $event) {
      if (($event['trigger'] ?? '') === 'catalog/model/marketing/coupon.logNewsletterSubscription/after') {
        $newsletter_log_trigger_registered = true;
        break;
      }
    }

    if (!$newsletter_log_trigger_registered) {
      $this->registerEvents();
      $this->registerPermissions();

      return;
    }

    $menu_registered = false;

    foreach ($events as $event) {
      if (($event['trigger'] ?? '') === 'admin/view/common/column_left/before' && ($event['action'] ?? '') === 'extension/opencartcity_salesforce/module/opc_salesforce.menu') {
        $menu_registered = true;
        break;
      }
    }

    if (!$menu_registered) {
      $this->registerEvents();
      $this->registerPermissions();
    }
  }

  public function menu(string &$route, array &$data, string &$code, string &$output): void {
    $this->load->language('extension/opencartcity_salesforce/module/opc_salesforce');

    $salesforce = [];

    if ($this->config->get('module_opc_salesforce_status')) {
      if ($this->user->hasPermission('access', 'extension/opencartcity_salesforce/module/opc_salesforce')) {
        $salesforce[] = array(
          'name'	   => $this->language->get('text_configuration'),
          'href'     => $this->url->link('extension/opencartcity_salesforce/module/opc_salesforce', 'user_token=' . $this->session->data['user_token']),
          'children' => array()
        );
      }

      if ($this->user->hasPermission('access', 'extension/opencartcity_salesforce/salesforce/customer')) {
        $salesforce[] = array(
          'name'	   => $this->language->get('text_customer_salesforce'),
          'href'     => $this->url->link('extension/opencartcity_salesforce/salesforce/customer', 'user_token=' . $this->session->data['user_token']),
          'children' => array()
        );
      }

      if ($this->user->hasPermission('access', 'extension/opencartcity_salesforce/salesforce/product')) {
        $salesforce[] = array(
          'name'	   => $this->language->get('text_product_salesforce'),
          'href'     => $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token']),
          'children' => array()
        );
      }

      if ($this->user->hasPermission('access', 'extension/opencartcity_salesforce/salesforce/order')) {
        $salesforce[] = array(
          'name'	   => $this->language->get('text_order_salesforce'),
          'href'     => $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token']),
          'children' => array()
        );
      }

      if ($this->user->hasPermission('access', 'extension/opencartcity_salesforce/salesforce/journey')) {
        $salesforce[] = array(
          'name'	   => $this->language->get('text_journey_sfmc'),
          'href'     => $this->url->link('extension/opencartcity_salesforce/salesforce/journey', 'user_token=' . $this->session->data['user_token']),
          'children' => array()
        );
      }

      if ($salesforce) {
        $data['menus'][] = array(
          'id'       => 'menu-salesforce',
          'icon'	   => 'fas fa-plug',
          'name'	   => $this->language->get('text_salesforce'),
          'href'     => '',
          'children' => $salesforce
        );
      }
    }
  }

  public function index(): void {
    $this->ensureEvents();
    $this->ensureJourneyPermissions();

    $this->load->model('extension/opencartcity_salesforce/salesforce/opc_salesforce');

    $this->model_extension_opencartcity_salesforce_salesforce_opc_salesforce->upgradeTable();

    $this->load->language('extension/opencartcity_salesforce/module/opc_salesforce');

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
      'href' => $this->url->link('extension/opencartcity_salesforce/module/opc_salesforce', 'user_token=' . $this->session->data['user_token'])
    ];

    $data['save'] = $this->url->link('extension/opencartcity_salesforce/module/opc_salesforce.save', 'user_token=' . $this->session->data['user_token']);
    $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

    $opc_module_config = array(
      'status',
      'domain',
      'client_id',
      'client_secret',
      'access_token',
      'slot',
      'date',
      'order_status',
      'order_status_activated',
      'price_book',
      'adjustment',
      'exclude_customer_emails',
      'pause_sync',
      'abandoned_minutes',
      'abandoned_date',
    );

    foreach ($opc_module_config as $key => $value) {
      if (isset($this->request->post['module_opc_salesforce_'.$value])) {
        $data['module_opc_salesforce_'.$value] = $this->request->post['module_opc_salesforce_'.$value];
      } else {
        $data['module_opc_salesforce_'.$value] = $this->config->get('module_opc_salesforce_'.$value);
      }
    }

    if ($data['module_opc_salesforce_abandoned_minutes'] === null || $data['module_opc_salesforce_abandoned_minutes'] === '') {
      $data['module_opc_salesforce_abandoned_minutes'] = 30;
    }

    if (empty($data['module_opc_salesforce_order_status_activated']) || !is_array($data['module_opc_salesforce_order_status_activated'])) {
      $data['module_opc_salesforce_order_status_activated'] = [];
    }

    if ($this->request->server['HTTPS']) {
      $data['redirect_uri'] = \HTTPS_CATALOG . 'index.php?route=extension/opencartcity_salesforce/account/salesforce';
    } else {
      $data['redirect_uri'] = \HTTP_CATALOG . 'index.php?route=extension/opencartcity_salesforce/account/salesforce';
    }

    if ($this->config->get('module_opc_salesforce_client_id') && $this->config->get('module_opc_salesforce_client_secret')) {
      $data['connect_button'] = 1;
    } else {
      $data['connect_button'] = 0;
    }

    $registry = [$this->registry];

    $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

    $data['price_books'] = $salesforce->getPriceBooks();

    $this->load->model('localisation/order_status');

    $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

    // Status 0 is OpenCart's incomplete/abandoned checkout — not stored in order_status table.
    array_unshift($data['order_statuses'], [
      'order_status_id' => '0',
      'name'            => 'Abandoned'
    ]);

    $data['header'] = $this->load->controller('common/header');
    $data['column_left'] = $this->load->controller('common/column_left');
    $data['footer'] = $this->load->controller('common/footer');

    $this->response->setOutput($this->load->view('extension/opencartcity_salesforce/module/opc_salesforce', $data));
  }

  public function save(): void {
    $this->load->language('extension/opencartcity_salesforce/module/opc_salesforce');

    $json = [];

    if (!$this->user->hasPermission('modify', 'extension/opencartcity_salesforce/module/opc_salesforce')) {
      $json['error'] = $this->language->get('error_permission');
    }

    $opc_error = array(
      'domain',
      'client_id',
      'client_secret',
    );

    foreach ($opc_error as $key => $value) {
      if (!isset($this->request->post['module_opc_salesforce_'.$value]) || !$this->request->post['module_opc_salesforce_'.$value]) {
        $json['error'][str_replace('_', '-', $value)] = $this->language->get('error_'.$value);
      }
    }

    $opc_error = array(
      'access_token',
    );

    if ($this->config->get('module_opc_salesforce_client_id') && $this->config->get('module_opc_salesforce_client_secret')) {
      foreach ($opc_error as $key => $value) {
        if (!isset($this->request->post['module_opc_salesforce_'.$value]) || !$this->request->post['module_opc_salesforce_'.$value]) {
          $json['error'][str_replace('_', '-', $value)] = $this->language->get('error_'.$value);
        }
      }
    }

    if (!isset($this->request->post['module_opc_salesforce_slot']) || $this->request->post['module_opc_salesforce_slot'] < 5 || $this->request->post['module_opc_salesforce_slot'] > 50) {
      $json['error']['slot'] = $this->language->get('error_slot');
    }

    if (!isset($this->request->post['module_opc_salesforce_abandoned_minutes']) || (int)$this->request->post['module_opc_salesforce_abandoned_minutes'] < 1) {
      $this->request->post['module_opc_salesforce_abandoned_minutes'] = 30;
    }

    if (!$json) {
      $this->load->model('setting/setting');

      $this->model_setting_setting->editSetting('module_opc_salesforce', $this->request->post);

      $json['success'] = $this->language->get('text_success');
    }

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  private function ensureJourneyPermissions(): void {
    $this->load->model('user/user_group');

    $route = 'extension/opencartcity_salesforce/salesforce/journey';

    if (!$this->user->hasPermission('access', $route)) {
      $this->model_user_user_group->addPermission($this->user->getGroupId(), 'access', $route);
      $this->model_user_user_group->addPermission($this->user->getGroupId(), 'modify', $route);
    }
  }
}
