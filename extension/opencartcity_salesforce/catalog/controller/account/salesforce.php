<?php
namespace Opencart\Catalog\Controller\Extension\OpencartcitySalesforce\Account;
class Salesforce extends \Opencart\System\Engine\Controller {
  public function index() {
    $parameters = array(
      'grant_type' => 'client_credentials',
    );

    $headers = array(
      'Accept: application/json',
      'Authorization: Basic ' . base64_encode($this->config->get('module_opc_salesforce_client_id') . ':' . $this->config->get('module_opc_salesforce_client_secret')),
    );

    $curl = curl_init();

    curl_setopt_array($curl, array(
      CURLOPT_URL => "https://" . $this->config->get('module_opc_salesforce_domain') . ".my.salesforce.com/services/oauth2/token",
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CUSTOMREQUEST => "POST",
      CURLOPT_POSTFIELDS => http_build_query($parameters),
      CURLOPT_HTTPHEADER => $headers,
    ));

    $result = json_decode(curl_exec($curl), 1);

    $err = curl_error($curl);

    curl_close($curl);

    if (!$err) {
      if (isset($result['access_token']) && $result['access_token']) {
        $this->db->query("UPDATE " . DB_PREFIX . "setting SET value = '" . $this->db->escape($result['access_token']) . "' WHERE `key` = 'module_opc_salesforce_access_token'");

        $this->config->set('module_opc_salesforce_access_token', $result['access_token']);
      }
    }

    if (!$this->config->get('module_opc_salesforce_adjustment')) {
      $registry = [$this->registry];
      $salesforce = $this->load->library('extension/opencartcity_salesforce/salesforce', $registry);

      $this->session->data['module_opc_salesforce_adjustment'] = $salesforce->createAdjustmentProduct();

      $this->db->query("UPDATE " . DB_PREFIX . "setting SET value = '" . $this->db->escape($this->session->data['module_opc_salesforce_adjustment']) . "' WHERE `key` = 'module_opc_salesforce_adjustment'");

      $this->config->set('module_opc_salesforce_adjustment', $this->session->data['module_opc_salesforce_adjustment']);
    }

    // JS to close popup and refresh parent page
    echo '<script type="text/javascript">
                window.opener.location.href = window.opener.location.href;
                window.close();
              </script>';
  }
}
