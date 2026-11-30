<?php
namespace Opencart\Admin\Controller\Extension\OpencartcitySalesforce\Salesforce;
class Customer extends \Opencart\System\Engine\Controller {
  private $error = array();

  public function index(): void {
    $this->load->language('extension/opencartcity_salesforce/salesforce/customer');

    $this->document->setTitle($this->language->get('heading_title'));

    $this->load->model('extension/opencartcity_salesforce/salesforce/customer');

    if (isset($this->request->get['filter_customer_id'])) {
      $filter_customer_id = $this->request->get['filter_customer_id'];
    } else {
      $filter_customer_id = '';
    }

    if (isset($this->request->get['filter_salesforce_customer_id'])) {
      $filter_salesforce_customer_id = $this->request->get['filter_salesforce_customer_id'];
    } else {
      $filter_salesforce_customer_id = '';
    }

    if (isset($this->request->get['filter_name'])) {
      $filter_name = $this->request->get['filter_name'];
    } else {
      $filter_name = '';
    }

    if (isset($this->request->get['filter_email'])) {
      $filter_email = $this->request->get['filter_email'];
    } else {
      $filter_email = '';
    }

    if (isset($this->request->get['filter_status'])) {
      $filter_status = $this->request->get['filter_status'];
    } else {
      $filter_status = '';
    }

    if (isset($this->request->get['sort'])) {
      $sort = $this->request->get['sort'];
    } else {
      $sort = 'name';
    }

    if (isset($this->request->get['order'])) {
      $order = $this->request->get['order'];
    } else {
      $order = 'ASC';
    }

    if (isset($this->request->get['page'])) {
      $page = $this->request->get['page'];
    } else {
      $page = 1;
    }

    $url = '';

    if (isset($this->request->get['filter_customer_id'])) {
      $url .= '&filter_customer_id=' . urlencode(html_entity_decode($this->request->get['filter_customer_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_salesforce_customer_id'])) {
      $url .= '&filter_salesforce_customer_id=' . urlencode(html_entity_decode($this->request->get['filter_salesforce_customer_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_name'])) {
      $url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_email'])) {
      $url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_status'])) {
      $url .= '&filter_status=' . $this->request->get['filter_status'];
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
      'href' => $this->url->link('extension/opencartcity_salesforce/salesforce/customer', 'user_token=' . $this->session->data['user_token'] . $url, true)
    );

    $data['customers'] = array();

    $filter_data = array(
      'filter_customer_id'     	 => $filter_customer_id,
      'filter_salesforce_customer_id'    => $filter_salesforce_customer_id,
      'filter_name'              => $filter_name,
      'filter_email'             => $filter_email,
      'filter_status'            => $filter_status,
      'sort'                     => $sort,
      'order'                    => $order,
      'start'                    => ($page - 1) * $this->config->get('config_pagination_admin'),
      'limit'                    => $this->config->get('config_pagination_admin')
    );

    $customer_total = $this->model_extension_opencartcity_salesforce_salesforce_customer->getTotalCustomers($filter_data);

    $results = $this->model_extension_opencartcity_salesforce_salesforce_customer->getCustomers($filter_data);

    foreach ($results as $result) {
      $data['customers'][] = array(
        'customer_id'    => $result['customer_id'],
        'salesforce_customer_id'    => $result['salesforce_customer_id'],
        'name'           => $result['name'],
        'email'          => $result['email'],
        'status'         => ($result['status'] ? $this->language->get('text_enabled') : $this->language->get('text_disabled')),
      );
    }

    $data['user_token'] = $this->session->data['user_token'];

    $data['delete'] = $this->url->link('extension/opencartcity_salesforce/salesforce/customer|delete', 'user_token=' . $this->session->data['user_token'], true);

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

    if (isset($this->request->get['filter_customer_id'])) {
      $url .= '&filter_customer_id=' . urlencode(html_entity_decode($this->request->get['filter_customer_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_salesforce_customer_id'])) {
      $url .= '&filter_salesforce_customer_id=' . urlencode(html_entity_decode($this->request->get['filter_salesforce_customer_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_name'])) {
      $url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_email'])) {
      $url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_status'])) {
      $url .= '&filter_status=' . $this->request->get['filter_status'];
    }

    if ($order == 'ASC') {
      $url .= '&order=DESC';
    } else {
      $url .= '&order=ASC';
    }

    if (isset($this->request->get['page'])) {
      $url .= '&page=' . $this->request->get['page'];
    }

    $data['sort_name'] = $this->url->link('extension/opencartcity_salesforce/salesforce/customer', 'user_token=' . $this->session->data['user_token'] . '&sort=name' . $url, true);
    $data['sort_email'] = $this->url->link('extension/opencartcity_salesforce/salesforce/customer', 'user_token=' . $this->session->data['user_token'] . '&sort=c.email' . $url, true);
    $data['sort_status'] = $this->url->link('extension/opencartcity_salesforce/salesforce/customer', 'user_token=' . $this->session->data['user_token'] . '&sort=c.status' . $url, true);

    $url = '';

    if (isset($this->request->get['filter_customer_id'])) {
      $url .= '&filter_customer_id=' . urlencode(html_entity_decode($this->request->get['filter_customer_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_salesforce_customer_id'])) {
      $url .= '&filter_salesforce_customer_id=' . urlencode(html_entity_decode($this->request->get['filter_salesforce_customer_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_name'])) {
      $url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_email'])) {
      $url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_status'])) {
      $url .= '&filter_status=' . $this->request->get['filter_status'];
    }

    if (isset($this->request->get['sort'])) {
      $url .= '&sort=' . $this->request->get['sort'];
    }

    if (isset($this->request->get['order'])) {
      $url .= '&order=' . $this->request->get['order'];
    }

    $data['pagination'] = $this->load->controller('common/pagination', [
      'total' => $customer_total,
      'page'  => $page,
      'limit' => $this->config->get('config_pagination_admin'),
      'url'   => $this->url->link('extension/opencartcity_salesforce/salesforce/customer', 'user_token=' . $this->session->data['user_token'] . '&page={page}')
    ]);

    $data['results'] = sprintf($this->language->get('text_pagination'), ($customer_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($customer_total - $this->config->get('config_pagination_admin'))) ? $customer_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $customer_total, ceil($customer_total / $this->config->get('config_pagination_admin')));

    $data['filter_customer_id'] = $filter_customer_id;
    $data['filter_salesforce_customer_id'] = $filter_salesforce_customer_id;
    $data['filter_name'] = $filter_name;
    $data['filter_email'] = $filter_email;
    $data['filter_status'] = $filter_status;

    $data['sort'] = $sort;
    $data['order'] = $order;

    $data['header'] = $this->load->controller('common/header');
    $data['column_left'] = $this->load->controller('common/column_left');
    $data['footer'] = $this->load->controller('common/footer');

    $this->response->setOutput($this->load->view('extension/opencartcity_salesforce/salesforce/customer', $data));
  }

  public function export(): void {

    $this->load->language('extension/opencartcity_salesforce/salesforce/customer');

    $json = array();

    $count = 0;

    $data['start'] = 0;

    $data['limit'] = $this->config->get('module_opc_salesforce_slot') ? $this->config->get('module_opc_salesforce_slot') : 20;

    $registry = [$this->registry];

    $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

    if ($this->config->get('module_opc_salesforce_status')) {
      while (1) {
        if ($salesforce->isSyncPaused()) {
          $this->log->write("Salesforce Customer: sync paused");
          break;
        }

        $customers = $salesforce->getCustomersToSync($data);
        if (!$customers) {
          break;
        }

        $synced = $salesforce->syncCustomerToSalesforce($customers);

        $count += $synced;

        if (!$synced) {
          break;
        }
      }
    }

    $json['success'] = sprintf($this->language->get('text_success_customer'), $count);

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  public function import(): void {
    $this->load->language('extension/opencartcity_salesforce/salesforce/customer');

    $json = array();

    $count = 0;

    if ($this->config->get('module_opc_salesforce_status')) {
      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      $count = $salesforce->importCustomerFromSalesforce();
    }

    $json['success'] = sprintf($this->language->get('text_success_import'), $count);

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  public function delete(): void {
    $this->load->language('extension/opencartcity_salesforce/salesforce/customer');

    $this->document->setTitle($this->language->get('heading_title'));

    if (isset($this->request->post['selected']) && $this->request->post['selected']) {
      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      $count = $salesforce->deleteCustomerFromSalesforce($this->request->post['selected']);

      $this->session->data['success'] = sprintf($this->language->get('text_success_delete'), $count);
    } else {
      $this->session->data['error'] = $this->language->get('error_delete');
    }

    $this->response->redirect($this->url->link('extension/opencartcity_salesforce/salesforce/customer', 'user_token=' . $this->session->data['user_token'], true));
  }

  public function auto_sync($route = '', $request = '', $response = ''): void {
    $count = 0;

    $customer_id = 0;

    try {
      if (!$this->config->get('module_opc_salesforce_status')) {
        return;
      }

      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      $customer_id = $salesforce->resolveAutoSyncCustomerId(is_array($request) ? $request : [], $response);

      if (!$customer_id) {
        return;
      }

      $customer = $salesforce->getCustomerForSyncById($customer_id);

      if ($customer) {
        $count = $salesforce->syncCustomerToSalesforce([$customer]);
      }
    } catch (\Throwable $e) {
      $this->log->write('Salesforce admin customer auto_sync (customer_id=' . (int)$customer_id . '): ' . $e->getMessage());
    }
  }

  public function auto_delete($route = '', $request = '', $response = ''): void {
    $count = 0;

    $customer_id = 0;

    if ($response) {
      $customer_id = $response;
    } elseif (isset($request[0]) && $request[0]) {
      $customer_id = $request[0];
    }

    try {
      $data = array(
        $customer_id,
      );

      $registry = [$this->registry];

      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      if ($this->config->get('module_opc_salesforce_status')) {
        $count = $salesforce->deleteCustomerFromSalesforce($data);
      }
    } catch (\Throwable $e) {
      $this->log->write('Salesforce admin customer auto_delete (customer_id=' . (int)$customer_id . '): ' . $e->getMessage());
    }
  }

  public function autocomplete(): void {
    $json = array();

    if (isset($this->request->get['filter_name']) || isset($this->request->get['filter_email'])) {
      if (isset($this->request->get['filter_name'])) {
        $filter_name = $this->request->get['filter_name'];
      } else {
        $filter_name = '';
      }

      if (isset($this->request->get['filter_email'])) {
        $filter_email = $this->request->get['filter_email'];
      } else {
        $filter_email = '';
      }

      $this->load->model('extension/opencartcity_salesforce/salesforce/customer');

      $filter_data = array(
        'filter_name'      => $filter_name,
        'filter_email'     => $filter_email,
        'start'            => 0,
        'limit'            => 5
      );

      $results = $this->model_extension_opencartcity_salesforce_salesforce_customer->getCustomers($filter_data);

      foreach ($results as $result) {
        $json[] = array(
          'customer_id'       => $result['customer_id'],
          'name'              => strip_tags(html_entity_decode($result['name'], ENT_QUOTES, 'UTF-8')),
          'firstname'         => $result['firstname'],
          'lastname'          => $result['lastname'],
          'email'             => $result['email'],
          'telephone'         => $result['telephone'],
        );
      }
    }

    $sort_order = array();

    foreach ($json as $key => $value) {
      $sort_order[$key] = $value['name'];
    }

    array_multisort($sort_order, SORT_ASC, $json);

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }
}
