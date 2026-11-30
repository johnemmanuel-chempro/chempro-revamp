<?php
namespace Opencart\Admin\Controller\Extension\OpencartcitySalesforce\Salesforce;
class Order extends \Opencart\System\Engine\Controller {
  private $error = array();

  public function index(): void {
    $data = $this->load->language('extension/opencartcity_salesforce/salesforce/order');

    $this->document->setTitle($this->language->get('heading_title'));

    $this->load->model('extension/opencartcity_salesforce/salesforce/order');

    if (isset($this->request->get['filter_order_id'])) {
      $filter_order_id = $this->request->get['filter_order_id'];
    } else {
      $filter_order_id = '';
    }

    if (isset($this->request->get['filter_salesforce_order_id'])) {
      $filter_salesforce_order_id = $this->request->get['filter_salesforce_order_id'];
    } else {
      $filter_salesforce_order_id = '';
    }

    if (isset($this->request->get['filter_customer'])) {
      $filter_customer = $this->request->get['filter_customer'];
    } else {
      $filter_customer = '';
    }

    if (isset($this->request->get['filter_order_status'])) {
      $filter_order_status = $this->request->get['filter_order_status'];
    } else {
      $filter_order_status = '';
    }

    if (isset($this->request->get['filter_order_status_id'])) {
      $filter_order_status_id = $this->request->get['filter_order_status_id'];
    } else {
      $filter_order_status_id = '';
    }

    if (isset($this->request->get['filter_total'])) {
      $filter_total = $this->request->get['filter_total'];
    } else {
      $filter_total = '';
    }

    if (isset($this->request->get['filter_date_added'])) {
      $filter_date_added = $this->request->get['filter_date_added'];
    } else {
      $filter_date_added = '';
    }

    if (isset($this->request->get['filter_date_modified'])) {
      $filter_date_modified = $this->request->get['filter_date_modified'];
    } else {
      $filter_date_modified = '';
    }

    if (isset($this->request->get['sort'])) {
      $sort = $this->request->get['sort'];
    } else {
      $sort = 'o.order_id';
    }

    if (isset($this->request->get['order'])) {
      $order = $this->request->get['order'];
    } else {
      $order = 'DESC';
    }

    if (isset($this->request->get['page'])) {
      $page = $this->request->get['page'];
    } else {
      $page = 1;
    }

    $url = '';

    if (isset($this->request->get['filter_order_id'])) {
      $url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
    }

    if (isset($this->request->get['filter_salesforce_order_id'])) {
      $url .= '&filter_salesforce_order_id=' . $this->request->get['filter_salesforce_order_id'];
    }

    if (isset($this->request->get['filter_customer'])) {
      $url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_order_status'])) {
      $url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
    }

    if (isset($this->request->get['filter_order_status_id'])) {
      $url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
    }

    if (isset($this->request->get['filter_total'])) {
      $url .= '&filter_total=' . $this->request->get['filter_total'];
    }

    if (isset($this->request->get['filter_date_added'])) {
      $url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
    }

    if (isset($this->request->get['filter_date_modified'])) {
      $url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
    }

    if (isset($this->request->get['sort'])) {
      $url .= '&sort=' . $this->request->get['sort'];
    }

    if (isset($this->request->get['order'])) {
      $url .= '&order=' . $this->request->get['order'];
    }

    if (isset($this->request->get['page'])) {
      $url .= '&page=' . $this->request->get['page'];
    }

    $data['breadcrumbs'] = array();

    $data['breadcrumbs'][] = array(
      'text' => $this->language->get('text_home'),
      'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
    );

    $data['breadcrumbs'][] = array(
      'text' => $this->language->get('heading_title'),
      'href' => $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'] . $url, true)
    );

    $data['orders'] = array();

    $filter_data = array(
      'filter_order_id'        => $filter_order_id,
      'filter_salesforce_order_id'     => $filter_salesforce_order_id,
      'filter_customer'	     	 => $filter_customer,
      'filter_order_status'    => $filter_order_status,
      'filter_order_status_id' => $filter_order_status_id,
      'filter_total'           => $filter_total,
      'filter_date_added'      => $filter_date_added,
      'filter_date_modified'   => $filter_date_modified,
      'sort'                   => $sort,
      'order'                  => $order,
      'start'                  => ($page - 1) * $this->config->get('config_pagination_admin'),
      'limit'                  => $this->config->get('config_pagination_admin')
    );

    $order_total = $this->model_extension_opencartcity_salesforce_salesforce_order->getTotalOrders($filter_data);

    $results = $this->model_extension_opencartcity_salesforce_salesforce_order->getOrders($filter_data);

    foreach ($results as $result) {
      $data['orders'][] = array(
        'order_id'      => $result['order_id'],
        'salesforce_order_id'   => $result['salesforce_order_id'],
        'customer'      => $result['customer'],
        'order_status'  => $result['order_status'] ? $result['order_status'] : $this->language->get('text_missing'),
        'total'         => $this->currency->format($result['total'], $result['currency_code'], $result['currency_value']),
        'date_added'    => date($this->language->get('date_format_short'), strtotime($result['date_added'])),
        'date_modified' => date($this->language->get('date_format_short'), strtotime($result['date_modified'])),
        // 'shipping_code' => $result['shipping_code'],
      );
    }

    $data['user_token'] = $this->session->data['user_token'];

    $data['delete'] = $this->url->link('extension/opencartcity_salesforce/salesforce/order|delete', 'user_token=' . $this->session->data['user_token'], true);

    if (isset($this->error['warning'])) {
      $data['error_warning'] = $this->error['warning'];
    } elseif (isset($this->session->data['error'])) {
      $data['error_warning'] = $this->session->data['error'];

      unset($this->session->data['error']);
    } else {
      $data['error_warning'] = '';
    }

    if (isset($this->session->data['success'])) {
      $data['success'] = $this->session->data['success'];

      unset($this->session->data['success']);
    } else {
      $data['success'] = '';
    }

    if (isset($this->request->post['selected'])) {
      $data['selected'] = (array)$this->request->post['selected'];
    } else {
      $data['selected'] = array();
    }

    $url = '';

    if (isset($this->request->get['filter_order_id'])) {
      $url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
    }

    if (isset($this->request->get['filter_salesforce_order_id'])) {
      $url .= '&filter_salesforce_order_id=' . $this->request->get['filter_salesforce_order_id'];
    }

    if (isset($this->request->get['filter_customer'])) {
      $url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_order_status'])) {
      $url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
    }

    if (isset($this->request->get['filter_order_status_id'])) {
      $url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
    }

    if (isset($this->request->get['filter_total'])) {
      $url .= '&filter_total=' . $this->request->get['filter_total'];
    }

    if (isset($this->request->get['filter_date_added'])) {
      $url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
    }

    if (isset($this->request->get['filter_date_modified'])) {
      $url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
    }

    if ($order == 'ASC') {
      $url .= '&order=DESC';
    } else {
      $url .= '&order=ASC';
    }

    if (isset($this->request->get['page'])) {
      $url .= '&page=' . $this->request->get['page'];
    }

    $data['sort_order'] = $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'] . '&sort=o.order_id' . $url, true);
    $data['sort_customer'] = $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'] . '&sort=customer' . $url, true);
    $data['sort_status'] = $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'] . '&sort=order_status' . $url, true);
    $data['sort_total'] = $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'] . '&sort=o.total' . $url, true);
    $data['sort_date_added'] = $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'] . '&sort=o.date_added' . $url, true);
    $data['sort_date_modified'] = $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'] . '&sort=o.date_modified' . $url, true);

    $url = '';

    if (isset($this->request->get['filter_order_id'])) {
      $url .= '&filter_order_id=' . $this->request->get['filter_order_id'];
    }

    if (isset($this->request->get['filter_salesforce_order_id'])) {
      $url .= '&filter_salesforce_order_id=' . $this->request->get['filter_salesforce_order_id'];
    }

    if (isset($this->request->get['filter_customer'])) {
      $url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_order_status'])) {
      $url .= '&filter_order_status=' . $this->request->get['filter_order_status'];
    }

    if (isset($this->request->get['filter_order_status_id'])) {
      $url .= '&filter_order_status_id=' . $this->request->get['filter_order_status_id'];
    }

    if (isset($this->request->get['filter_total'])) {
      $url .= '&filter_total=' . $this->request->get['filter_total'];
    }

    if (isset($this->request->get['filter_date_added'])) {
      $url .= '&filter_date_added=' . $this->request->get['filter_date_added'];
    }

    if (isset($this->request->get['filter_date_modified'])) {
      $url .= '&filter_date_modified=' . $this->request->get['filter_date_modified'];
    }

    if (isset($this->request->get['sort'])) {
      $url .= '&sort=' . $this->request->get['sort'];
    }

    if (isset($this->request->get['order'])) {
      $url .= '&order=' . $this->request->get['order'];
    }

    $data['pagination'] = $this->load->controller('common/pagination', [
      'total' => $order_total,
      'page'  => $page,
      'limit' => $this->config->get('config_pagination_admin'),
      'url'   => $this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'] . '&page={page}')
    ]);

    $data['results'] = sprintf($this->language->get('text_pagination'), ($order_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($order_total - $this->config->get('config_pagination_admin'))) ? $order_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $order_total, ceil($order_total / $this->config->get('config_pagination_admin')));

    $data['filter_order_id'] = $filter_order_id;
    $data['filter_salesforce_order_id'] = $filter_salesforce_order_id;
    $data['filter_customer'] = $filter_customer;
    $data['filter_order_status'] = $filter_order_status;
    $data['filter_order_status_id'] = $filter_order_status_id;
    $data['filter_total'] = $filter_total;
    $data['filter_date_added'] = $filter_date_added;
    $data['filter_date_modified'] = $filter_date_modified;

    $data['sort'] = $sort;
    $data['order'] = $order;

    $this->load->model('localisation/order_status');

    $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();
    $data['header'] = $this->load->controller('common/header');
    $data['column_left'] = $this->load->controller('common/column_left');
    $data['footer'] = $this->load->controller('common/footer');

    $this->response->setOutput($this->load->view('extension/opencartcity_salesforce/salesforce/order', $data));
  }

  public function export(): void {

    $this->load->language('extension/opencartcity_salesforce/salesforce/order');

    $json = array();

    $count = 0;

    $data['start'] = 0;

    $data['limit'] = $this->config->get('module_opc_salesforce_slot') ? $this->config->get('module_opc_salesforce_slot') : 20;

    $data['filter_order_status'] = $this->config->get('module_opc_salesforce_order_status') ? $this->config->get('module_opc_salesforce_order_status') : '';

    $registry = [$this->registry];

    $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

    if ($this->config->get('module_opc_salesforce_status')) {
      unset($this->session->data['salesforce_order_sync_failed']);

      $this->load->model('sale/order');

      while (1) {
        if ($salesforce->isSyncPaused()) {
          $this->log->write("Salesforce Order: sync paused");
          break;
        }

        $orders = $salesforce->getOrdersToSync($data);

        if (!$orders) {
          break;
        }

        $orders_array = array();

        foreach ($orders as $key => $order) {
          $orders_array[$key] = $this->model_sale_order->getOrder($order['order_id']);

          $orders_array[$key]['products'] = $this->model_sale_order->getProducts($order['order_id']);

          $orders_array[$key]['order_totals'] = $this->model_sale_order->getTotals($order['order_id']);
        }

        $synced = $salesforce->syncOrdersToSalesforce($orders_array);

        $count += $synced;

        if (!$synced) {
          break;
        }
      }
    }

    $json['success'] = sprintf($this->language->get('text_success_order'), $count);

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  public function delete(): void {
    $this->load->language('extension/opencartcity_salesforce/salesforce/order');

    $this->document->setTitle($this->language->get('heading_title'));

    if (isset($this->request->post['selected']) && $this->request->post['selected']) {
      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      $count = $salesforce->deleteOrderFromSalesforce($this->request->post['selected']);

      $this->session->data['success'] = sprintf($this->language->get('text_success_delete'), $count);
    } else {
      $this->session->data['error'] = $this->language->get('error_delete');
    }

    $this->response->redirect($this->url->link('extension/opencartcity_salesforce/salesforce/order', 'user_token=' . $this->session->data['user_token'], true));
  }

  public function auto_delete($route = '', $request = '', $response = ''): void {
    $count = 0;

    $order_id = 0;

    if ($response) {
      $order_id = $response;
    } elseif (isset($request[0]) && $request[0]) {
      $order_id = $request[0];
    }

    $data = array(
      $order_id,
    );

    $registry = [$this->registry];

    $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

    if ($this->config->get('module_opc_salesforce_status')) {
      $count = $salesforce->deleteOrderFromSalesforce($data);
    }
  }
}
