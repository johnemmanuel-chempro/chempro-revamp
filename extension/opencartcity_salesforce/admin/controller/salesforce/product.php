<?php
namespace Opencart\Admin\Controller\Extension\OpencartcitySalesforce\Salesforce;
class Product extends \Opencart\System\Engine\Controller {
  private $error = array();

  public function index(): void {
    $data = $this->load->language('extension/opencartcity_salesforce/salesforce/product');

    $this->document->setTitle($this->language->get('heading_title'));

    $this->load->model('extension/opencartcity_salesforce/salesforce/product');

    $filter_array = array('filter_product_id', 'filter_salesforce_product_id', 'filter_name', 'filter_model', 'filter_price', 'filter_quantity', 'filter_status');

    foreach ($filter_array as $value) {
      if (isset($this->request->get[$value])) {
        $$value = $this->request->get[$value];
      } else {
        $$value = '';
      }
    }

    if (isset($this->request->get['sort'])) {
      $sort = $this->request->get['sort'];
    } else {
      $sort = 'pd.name';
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

    if (isset($this->request->get['filter_product_id'])) {
      $url .= '&filter_product_id=' . urlencode(html_entity_decode($this->request->get['filter_product_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_salesforce_product_id'])) {
      $url .= '&filter_salesforce_product_id=' . urlencode(html_entity_decode($this->request->get['filter_salesforce_product_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_name'])) {
      $url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_model'])) {
      $url .= '&filter_model=' . urlencode(html_entity_decode($this->request->get['filter_model'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_price'])) {
      $url .= '&filter_price=' . $this->request->get['filter_price'];
    }

    if (isset($this->request->get['filter_quantity'])) {
      $url .= '&filter_quantity=' . $this->request->get['filter_quantity'];
    }

    if (isset($this->request->get['filter_status'])) {
      $url .= '&filter_status=' . $this->request->get['filter_status'];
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
      'href' => $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'] . $url, true)
    );

    $data['products'] = array();

    $filter_data = array(
      'filter_product_id'	 		=> $filter_product_id,
      'filter_salesforce_product_id'	 		=> $filter_salesforce_product_id,
      'filter_name'	 		=> $filter_name,
      'filter_model'	  => $filter_model,
      'filter_price'	  => $filter_price,
      'filter_quantity' => $filter_quantity,
      'filter_status'   => $filter_status,
      'sort'            => $sort,
      'order'           => $order,
      'start'           => ($page - 1) * $this->config->get('config_pagination_admin'),
      'limit'           => $this->config->get('config_pagination_admin')
    );

    $this->load->model('tool/image');

    $product_total = $this->model_extension_opencartcity_salesforce_salesforce_product->getTotalProducts($filter_data);

    $results = $this->model_extension_opencartcity_salesforce_salesforce_product->getProducts($filter_data);

    foreach ($results as $result) {
      if (is_file(DIR_IMAGE . $result['image'])) {
        $image = $this->model_tool_image->resize($result['image'], 40, 40);
      } else {
        $image = $this->model_tool_image->resize('no_image.png', 40, 40);
      }

      $data['products'][] = array(
        'product_id' => $result['product_id'],
        'salesforce_product_id' => $result['salesforce_product_id'],
        'image'      => $image,
        'name'       => $result['name'],
        'model'      => $result['model'],
        'price'      => $this->currency->format($result['price'], $this->config->get('config_currency')),
        'quantity'   => $result['quantity'],
        'status'     => $result['status'] ? $this->language->get('text_enabled') : $this->language->get('text_disabled'),
      );
    }

    $data['user_token'] = $this->session->data['user_token'];

    $data['delete'] = $this->url->link('extension/opencartcity_salesforce/salesforce/product|delete', 'user_token=' . $this->session->data['user_token'], true);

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

    if (isset($this->request->get['filter_product_id'])) {
      $url .= '&filter_product_id=' . urlencode(html_entity_decode($this->request->get['filter_product_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_salesforce_product_id'])) {
      $url .= '&filter_salesforce_product_id=' . urlencode(html_entity_decode($this->request->get['filter_salesforce_product_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_name'])) {
      $url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_model'])) {
      $url .= '&filter_model=' . urlencode(html_entity_decode($this->request->get['filter_model'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_price'])) {
      $url .= '&filter_price=' . $this->request->get['filter_price'];
    }

    if (isset($this->request->get['filter_quantity'])) {
      $url .= '&filter_quantity=' . $this->request->get['filter_quantity'];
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

    $data['sort_name'] = $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'] . '&sort=pd.name' . $url, true);
    $data['sort_model'] = $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'] . '&sort=p.model' . $url, true);
    $data['sort_price'] = $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'] . '&sort=p.price' . $url, true);
    $data['sort_quantity'] = $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'] . '&sort=p.quantity' . $url, true);
    $data['sort_status'] = $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'] . '&sort=p.status' . $url, true);
    $data['sort_order'] = $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'] . '&sort=p.sort_order' . $url, true);

    $url = '';

    if (isset($this->request->get['filter_product_id'])) {
      $url .= '&filter_product_id=' . urlencode(html_entity_decode($this->request->get['filter_product_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_salesforce_product_id'])) {
      $url .= '&filter_salesforce_product_id=' . urlencode(html_entity_decode($this->request->get['filter_salesforce_product_id'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_name'])) {
      $url .= '&filter_name=' . urlencode(html_entity_decode($this->request->get['filter_name'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_model'])) {
      $url .= '&filter_model=' . urlencode(html_entity_decode($this->request->get['filter_model'], ENT_QUOTES, 'UTF-8'));
    }

    if (isset($this->request->get['filter_price'])) {
      $url .= '&filter_price=' . $this->request->get['filter_price'];
    }

    if (isset($this->request->get['filter_quantity'])) {
      $url .= '&filter_quantity=' . $this->request->get['filter_quantity'];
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
      'total' => $product_total,
      'page'  => $page,
      'limit' => $this->config->get('config_pagination_admin'),
      'url'   => $this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'] . '&page={page}')
    ]);

    $data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($product_total - $this->config->get('config_pagination_admin'))) ? $product_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $product_total, ceil($product_total / $this->config->get('config_pagination_admin')));

    $data['filter_product_id'] = $filter_product_id;
    $data['filter_salesforce_product_id'] = $filter_salesforce_product_id;
    $data['filter_name'] = $filter_name;
    $data['filter_model'] = $filter_model;
    $data['filter_price'] = $filter_price;
    $data['filter_quantity'] = $filter_quantity;
    $data['filter_status'] = $filter_status;

    $data['sort'] = $sort;
    $data['order'] = $order;

    $data['header'] = $this->load->controller('common/header');
    $data['column_left'] = $this->load->controller('common/column_left');
    $data['footer'] = $this->load->controller('common/footer');

    $this->response->setOutput($this->load->view('extension/opencartcity_salesforce/salesforce/product', $data));
  }

  public function export(): void {

    $this->load->language('extension/opencartcity_salesforce/salesforce/product');

    $json = array();

    $count = 0;

    $data['start'] = 0;

    $data['limit'] = $this->config->get('module_opc_salesforce_slot') ? $this->config->get('module_opc_salesforce_slot') : 20;

    $registry = [$this->registry];

    $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

    if ($this->config->get('module_opc_salesforce_status')) {
      while (1) {
        if ($salesforce->isSyncPaused()) {
          $this->log->write("Salesforce Product: sync paused");
          break;
        }

        $products = $salesforce->getProductsToSync($data);

        if (!$products) {
          break;
        } else {
          $count += $salesforce->syncProductsToSalesforce($products);
        }

        //$data['start'] += $data['limit'];
      }
    }

    $json['success'] = sprintf($this->language->get('text_success_product'), $count);

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  public function import(): void {

    $this->load->language('extension/opencartcity_salesforce/salesforce/product');

    $json = array();

    $count = 0;

    if ($this->config->get('module_opc_salesforce_status')) {
      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      $count = $salesforce->importProductFromSalesforce();
    }

    $json['success'] = sprintf($this->language->get('text_success_import'), $count);

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  public function auto_sync($route = '', $request = '', $response = ''): void {
    $count = 0;

    $product_id = 0;

    if ($response) {
      $product_id = $response;
    } elseif (isset($request[0]) && $request[0]) {
      $product_id = $request[0];
    }

    $data = array(
      'product_id' => $product_id,
    );

    $registry = [$this->registry];

    $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

    if ($this->config->get('module_opc_salesforce_status')) {
      $products = $salesforce->getProductsToSync($data);

      if ($products) {
        $count += $salesforce->syncProductsToSalesforce($products);
      }
    }
  }

  public function autocomplete(): void {
    $json = array();

    if (isset($this->request->get['filter_name']) || isset($this->request->get['filter_model'])) {
      $this->load->model('extension/opencartcity_salesforce/salesforce/product');

      if (isset($this->request->get['filter_name'])) {
        $filter_name = $this->request->get['filter_name'];
      } else {
        $filter_name = '';
      }

      if (isset($this->request->get['filter_model'])) {
        $filter_model = $this->request->get['filter_model'];
      } else {
        $filter_model = '';
      }

      if (isset($this->request->get['limit'])) {
        $limit = $this->request->get['limit'];
      } else {
        $limit = 5;
      }

      $filter_data = array(
        'filter_name'  => $filter_name,
        'filter_model' => $filter_model,
        'start'        => 0,
        'limit'        => $limit
      );

      $results = $this->model_extension_opencartcity_salesforce_salesforce_product->getProducts($filter_data);

      foreach ($results as $result) {
        $json[] = array(
          'product_id' => $result['product_id'],
          'name'       => strip_tags(html_entity_decode($result['name'], ENT_QUOTES, 'UTF-8')),
          'model'      => $result['model'],
          'price'      => $result['price']
        );
      }
    }

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  public function delete(): void {
    $this->load->language('extension/opencartcity_salesforce/salesforce/product');

    $this->document->setTitle($this->language->get('heading_title'));

    if (isset($this->request->post['selected']) && $this->request->post['selected']) {
      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      $count = $salesforce->deleteProductFromSalesforce($this->request->post['selected']);

      $this->session->data['success'] = sprintf($this->language->get('text_success_delete'), $count);
    } else {
      $this->session->data['error'] = $this->language->get('error_delete');
    }

    $this->response->redirect($this->url->link('extension/opencartcity_salesforce/salesforce/product', 'user_token=' . $this->session->data['user_token'], true));
  }

  public function auto_delete($route = '', $request = '', $response = ''): void {
    $count = 0;

    $product_id = 0;

    if ($response) {
      $product_id = $response;
    } elseif (isset($request[0]) && $request[0]) {
      $product_id = $request[0];
    }

    $data = array(
      $product_id,
    );

    $registry = [$this->registry];

    $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

    if ($this->config->get('module_opc_salesforce_status')) {
      $count = $salesforce->deleteProductFromSalesforce($data);
    }
  }
}
