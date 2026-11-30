<?php
namespace Opencart\Catalog\Controller\Extension\OpencartcitySalesforce\Salesforce;
class Order extends \Opencart\System\Engine\Controller {
  public function auto_sync(string &$route = '', array &$args = [], &$output = null): void {
    $order_id = !empty($args[0]) ? (int)$args[0] : 0;
    $order_status_id = !empty($args[1]) ? (int)$args[1] : 0;

    if (!$order_id) {
      return;
    }

    // Set by print/invoice flow (New → Invoiced). No Salesforce status change needed.
    if ($this->config->get('salesforce_skip_order_sync')) {
      return;
    }

    try {
      $data = array(
        'order_id' => $order_id,
      );

      $data['filter_order_status'] = $this->config->get('module_opc_salesforce_order_status') ? $this->config->get('module_opc_salesforce_order_status') : '';

      if ($this->config->get('module_opc_salesforce_status')) {
        $registry = [$this->registry];
        $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

        $orders = $salesforce->getOrdersToSync($data);

        $this->load->model('account/order');

        $this->load->model('checkout/order');

        $orders_array = array();

        if ($orders) {
          foreach ($orders as $key => $order) {
            $orders_array[$key] = $this->model_checkout_order->getOrder($order['order_id']);

            if ($order_status_id) {
              $orders_array[$key]['order_status_id'] = $order_status_id;
            } elseif (!empty($order['order_status_id'])) {
              $orders_array[$key]['order_status_id'] = (int)$order['order_status_id'];
            }

            $orders_array[$key]['products'] = $this->model_account_order->getProducts($order['order_id']);

            $orders_array[$key]['order_totals'] = $this->model_account_order->getTotals($order['order_id']);
          }

          $salesforce->syncOrdersToSalesforce($orders_array);
        }
      }
    } catch (\Throwable $e) {
      $this->log->write('Salesforce order auto_sync (order_id=' . $order_id . '): ' . $e->getMessage());
    }
  }
}
