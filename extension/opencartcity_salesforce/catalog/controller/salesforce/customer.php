<?php
namespace Opencart\Catalog\Controller\Extension\OpencartcitySalesforce\Salesforce;
class Customer extends \Opencart\System\Engine\Controller {
  public function auto_sync(string &$route = '', array &$args = [], &$output = null): void {
    try {
      if (!$this->config->get('module_opc_salesforce_status')) {
        return;
      }

      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      $customer_id = $salesforce->resolveAutoSyncCustomerId($args, $output);

      if (!$customer_id) {
        return;
      }

      $customer = $salesforce->getCustomerForSyncById($customer_id);

      if ($customer) {
        $salesforce->syncCustomerToSalesforce([$customer]);
      }
    } catch (\Throwable $e) {
      $this->log->write('Salesforce customer auto_sync: ' . $e->getMessage());
    }
  }
}
