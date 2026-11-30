<?php
namespace Opencart\Catalog\Controller\Extension\OpencartcitySalesforce\Salesforce;
class Coupon extends \Opencart\System\Engine\Controller {
  public function sync_welcome_voucher(string &$route = '', array &$args = [], &$output = null): void {
    $this->sync_newsletter_subscriber($route, $args, $output);
  }

  public function sync_newsletter_subscriber(string &$route = '', array &$args = [], &$output = null): void {
    $customer_id = (int)($args[0] ?? 0);
    $email = trim((string)($args[1] ?? ''));
    $result = [];

    if (is_array($output) && $output) {
      $result = $output;
    } elseif (is_array($args[2] ?? null) && (isset($args[2]['code']) || isset($args[2]['firstname']))) {
      $result = $args[2];
    } else {
      $profile = is_array($args[2] ?? null) ? $args[2] : [];

      $result = [
        'code'           => '',
        'firstname'      => (string)($profile['firstname'] ?? ''),
        'lastname'       => (string)($profile['lastname'] ?? ''),
        'contact_number' => (string)($profile['contact_number'] ?? ''),
      ];
    }

    $code = !empty($result['code']) ? (string)$result['code'] : '';
    $profile = [
      'firstname'      => !empty($result['firstname']) ? (string)$result['firstname'] : '',
      'lastname'       => isset($result['lastname']) ? (string)$result['lastname'] : '',
      'contact_number' => !empty($result['contact_number']) ? (string)$result['contact_number'] : '',
    ];

    if ($email === '' && $customer_id > 0) {
      $this->load->model('account/customer');
      $customer = $this->model_account_customer->getCustomer($customer_id);
      $email = trim((string)($customer['email'] ?? ''));
    }

    try {
      if ($this->config->get('module_opc_salesforce_status')) {
        $registry = [$this->registry];
        $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

        $salesforce->syncNewsletterSubscriberToSalesforce($customer_id, $email, $profile, $code);
      }
    } catch (\Throwable $e) {
      $this->log->write('Salesforce newsletter subscriber sync (customer_id=' . $customer_id . '): ' . $e->getMessage());
    }
  }
}
