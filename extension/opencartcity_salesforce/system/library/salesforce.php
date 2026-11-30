<?php
namespace Opencart\System\Library\Extension\OpencartcitySalesforce;

class Salesforce {
  private object $db;
  private object $log;
  private object $config;
  private object $session;
  private object $request;
  private ?string $personAccountRecordTypeId = null;
  /** @var array<string, array> person accounts by Salesforce Account Id */
  private array $personAccountById = [];

  public function __construct($registry) {
    if (is_array($registry)) {
      $registry = $registry[0];
    }

    $this->db = $registry->get('db');

    $this->log = $registry->get('log');

    $this->config = $registry->get('config');

    $this->session = $registry->get('session');

    $this->request = $registry->get('request');
  }

  public function updateAccessToken() {
    if (isset($this->session->data['salesforce_access_token']) && $this->session->data['salesforce_access_token'] && isset($this->session->data['salesforce_access_token_time']) && $this->session->data['salesforce_access_token_time'] && (time() - $this->session->data['salesforce_access_token_time'] <= (30*60))) {
      $result['access_token'] = $this->session->data['salesforce_access_token'];

      return $result;
    } else {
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

      if (isset($result['access_token']) && $result['access_token']) {
        $this->session->data['salesforce_access_token'] = $result['access_token'];

        $this->session->data['salesforce_access_token_time'] = time();
      }

      if (!$err) {
        return $result;
      }
    }

    return false;
  }

  public function execute_curl($url = '', $method = '', $data = array()) {
    if ($url && $method) {
      $result = $this->updateAccessToken();
      if (isset($result['access_token']) && $result['access_token']) {
        $url = "https://" . $this->config->get('module_opc_salesforce_domain') . ".my.salesforce.com/services/data/v58.0/" . $url;
        $curl = curl_init();
        if ($data) {
          curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_POSTFIELDS =>  json_encode($data),
            CURLOPT_HTTPHEADER => array(
              "Accept: application/json",
              "Content-Type: application/json",
              "Authorization: Bearer ". $result['access_token'],
            ),
          ));
        } else {
          curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER => array(
              "Accept: application/json",
              "Content-Type: application/json",
              "Authorization: Bearer ". $result['access_token'],
            ),
          ));
        }

        $body = curl_exec($curl);
        $err = curl_error($curl);
        $response = json_decode($body, 1);


        $err = curl_error($curl);

        curl_close($curl);

        if (!$err) {
          return $response;
        } else {
          return false;
        }
      }
    }

    return false;
  }

  public function getAccounts() {
    $accounts = array();

    try {
      $salesforce_accounts = $this->execute_curl("query?q=SELECT+Id,Name+from+Account", "GET");

      if (isset($salesforce_accounts['records']) && $salesforce_accounts['records']) {
        foreach ($salesforce_accounts['records'] as $account) {
          $accounts[] = array(
            'id' => $account['Id'],
            'name' => $account['Name'],
          );
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $accounts;
  }

  public function getPriceBooks() {
    $price_books = array();

    try {
      $salesforce_price_books = $this->execute_curl("query?q=SELECT+Id,Name+from+Pricebook2", "GET");

      if (isset($salesforce_price_books['records']) && $salesforce_price_books['records']) {
        foreach ($salesforce_price_books['records'] as $price_book) {
          $price_books[] = array(
            'id' => $price_book['Id'],
            'name' => $price_book['Name'],
          );
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $price_books;
  }

  public function createAdjustmentProduct() {
    $adjustment_product_id = 0;

    try {
      $data = array(
        "Description"	=> "Shipping + Tax - Discount",
        "Name"	=> "Adjustment",
        "ProductCode"	=> "adjustment",
        "IsActive"	=> true,
      );

      $response = $this->execute_curl("sobjects/Product2", "POST", $data);

      if (isset($response['id']) && $response['id']) {
        $adjustment_product_id = $response['id'];
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $adjustment_product_id;
  }

  public function syncCustomerToSalesforce($customers = array()) {
    $count = 0;
    try {
      if ($customers && $this->config->get('module_opc_salesforce_status') && !$this->isSyncPaused()) {
        foreach ($customers as $customer) {
          if ($this->isSyncPaused()) {
            $this->log->write("Salesforce Customer: sync paused");
            break;
          }

          if ($this->syncPersonAccount($customer)) {
            $count++;
          }
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $count;
  }

  private function syncPersonAccount(array $customer): bool {
    $person_account_id = '';
    $customer_id = (int)($customer['customer_id'] ?? 0);
    $local = [];

    if ($customer_id > 0) {
      $local = $this->getSyncCustomer($customer_id);

      if (!empty($local['salesforce_customer_id'])) {
        if ($this->personAccountExists($local['salesforce_customer_id'])) {
          $person_account_id = $local['salesforce_customer_id'];
        } else {
          $this->db->query("DELETE FROM " . DB_PREFIX . "salesforce_customer WHERE oc_customer_id = " . $customer_id);

          $this->log->write("Salesforce Customer: stale Person Account ID removed for OpenCart Customer ID " . $customer_id);
        }
      }
    }

    if ($person_account_id === '' && !empty($customer['email'])) {
      $person_account_id = $this->findPersonAccountIdByEmail($customer['email']);
    }

    if ($person_account_id !== '') {
      $url = "sobjects/Account/" . $person_account_id;
      $method = "PATCH";
      $data = $this->buildPersonAccountPayload($customer, false);
    } else {
      $url = "sobjects/Account";
      $method = "POST";
      $data = $this->buildPersonAccountPayload($customer, true);
    }

    $response = $this->execute_curl($url, $method, $data);

    if ($this->isSalesforceWriteSuccess($response, $method)) {
      $id = ($method === 'POST' && !empty($response['id'])) ? $response['id'] : $person_account_id;

      if ((int)($customer['customer_id'] ?? 0) > 0) {
        $this->saveSyncCustomer($customer['customer_id'], $id);
      }

      return true;
    }

    $resolved_id = $this->resolveFailedPersonAccountSync($customer, $response);

    if ($resolved_id && $this->personAccountEmailMatches($resolved_id, $customer['email'] ?? '')) {
      $patch_response = $this->execute_curl("sobjects/Account/" . $resolved_id, "PATCH", $this->buildPersonAccountPayload($customer, false));

      if ($this->isSalesforceWriteSuccess($patch_response, "PATCH")) {
        if ((int)($customer['customer_id'] ?? 0) > 0) {
          $this->saveSyncCustomer($customer['customer_id'], $resolved_id);
        }

        return true;
      }

      $this->logSalesforceCustomerErrors($customer['customer_id'], $patch_response);
    } else {
      $this->logSalesforceCustomerErrors($customer['customer_id'], $response);
    }

    return false;
  }

  public function saveSyncCustomer($customer_id = 0, $salesforce_customer_id = 0, $salesforce_contract_id = '') {
    if ($salesforce_customer_id) {
      $existing = $this->getSyncCustomer($customer_id);

      if ($salesforce_contract_id === '' && !empty($existing['salesforce_contract_id'])) {
        $salesforce_contract_id = $existing['salesforce_contract_id'];
      }

      $this->db->query("DELETE FROM " . DB_PREFIX . "salesforce_customer WHERE oc_customer_id = " . (int)$customer_id);

      $this->db->query("INSERT INTO " . DB_PREFIX . "salesforce_customer SET oc_customer_id = " . (int)$customer_id . ", salesforce_customer_id = '" . $this->db->escape($salesforce_customer_id) . "', salesforce_contract_id = '" . $this->db->escape($salesforce_contract_id) . "'");
    }
  }

  public function importCustomerFromSalesforce() {
    $count = 0;
    try {
      $per_page = $this->config->get('module_opc_salesforce_slot') ? $this->config->get('module_opc_salesforce_slot') : 20;

      $page = 0;

      while (1) {
        if ($this->isSyncPaused()) {
          $this->log->write("Salesforce Customer: sync paused");
          break;
        }

        $allCustomers = $this->execute_curl("query?q=SELECT+Id,PersonEmail+FROM+Account+WHERE+IsPersonAccount=true+LIMIT+" . $per_page . "+OFFSET+" . $page, "GET");
        if (isset($allCustomers['records']) && $allCustomers['records']) {
          foreach ($allCustomers['records'] as $oneCustomer) {
            if (isset($oneCustomer['Id']) && $oneCustomer['Id'] && isset($oneCustomer['PersonEmail']) && $oneCustomer['PersonEmail']) {
              if (!$this->db->query("SELECT * FROM " . DB_PREFIX . "salesforce_customer WHERE salesforce_customer_id = '" . $this->db->escape($oneCustomer['Id']) . "'")->num_rows) {
                $customer_details = $this->db->query("SELECT customer_id FROM " . DB_PREFIX . "customer WHERE email = '" . $this->db->escape($oneCustomer['PersonEmail']) . "'")->row;

                if ($customer_details) {
                  $this->saveSyncCustomer($customer_details['customer_id'], $oneCustomer['Id']);

                  $count++;
                }
              }
            }
          }

          $page+= $per_page;
        } else {
          break;
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e, 'importCustomerFromSalesforce');
    }

    return $count;
  }

  public function deleteCustomerFromSalesforce($customers = array()) {
    $count = 0;

    try {
      if ($customers) {
        foreach ($customers as $customer) {
          $salesforce_customer = $this->getSyncCustomer($customer);

          if (isset($salesforce_customer['salesforce_customer_id']) && $salesforce_customer['salesforce_customer_id']) {
            $response = $this->execute_curl("sobjects/Account/" . $salesforce_customer['salesforce_customer_id'], "DELETE");

            if ($this->isSalesforceDeleteSuccess($response)) {
              if ($this->responseHasSalesforceErrorCode($response, 'ENTITY_IS_DELETED')) {
                $this->log->write("Salesforce Customer: already deleted in Salesforce. OpenCart Customer ID:" . (int)$customer);
              }

              $this->db->query("DELETE FROM " . DB_PREFIX . "salesforce_customer WHERE oc_customer_id = " . (int)$customer);

              $count++;
            } else {
              $this->logSalesforceCustomerErrors((int)$customer, $response);
            }
          }
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $count;
  }

  public function syncProductsToSalesforce($products = array()) {
    $count = 0;

    try {
      if ($products && !$this->isSyncPaused()) {
        foreach ($products as $product) {
          if ($this->isSyncPaused()) {
            break;
          }

          $this->session->data['max_product_id'] = $product['product_id'];

          $data = array(
            "Description"	=> substr(strip_tags(html_entity_decode($product['description'])), 0, 4000),
            "Name"	=> $product['name'],
            "ProductCode"	=> $product['model'],
            "IsActive"	=> $product['status'] ? true : false,
          );

          $salesforce_product = $this->getSyncProduct($product['product_id']);

          if (isset($salesforce_product['salesforce_product_id']) && $salesforce_product['salesforce_product_id']) {
            $url = "sobjects/Product2/" . $salesforce_product['salesforce_product_id'];

            $method = "PATCH";

            $this->deletePriceBookEntryFromSalesforce($salesforce_product['salesforce_product_id']);
          } else {
            $url = "sobjects/Product2";

            $method = "POST";
          }

          $response = $this->execute_curl($url, $method, $data);

          if (isset($response['id']) && $response['id']) {
            $this->saveSyncProduct($product['product_id'], $response['id']);

            $count++;

            $salesforce_product['salesforce_product_id'] = $response['id'];
          } else {
            if ($response && is_array($response)) {
              foreach ($response as $error) {
                $this->log->write("Salesforce Product Error. OpenCart Product ID:" . $product['product_id'] . ". Error Code: " . $error['errorCode'] . " Error Message: " . $error['message']);
              }
            }
          }

          if (isset($salesforce_product['salesforce_product_id']) && $salesforce_product['salesforce_product_id'] && $this->config->get('module_opc_salesforce_price_book')) {
            $price_book_data = array(
              "Pricebook2Id" => $this->config->get('module_opc_salesforce_price_book'),
              "Product2Id" => $salesforce_product['salesforce_product_id'],
              "UnitPrice" => $product['price'],
              "IsActive" => true,
            );

            $price_book_response = $this->execute_curl("sobjects/PricebookEntry", "POST", $price_book_data);
          }
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $count;
  }

  public function saveSyncProduct($product_id = 0, $salesforce_product_id = 0) {
    if ($salesforce_product_id) {
      $this->db->query("DELETE FROM " . DB_PREFIX . "salesforce_product WHERE oc_product_id = " . (int)$product_id);

      $this->db->query("INSERT INTO " . DB_PREFIX . "salesforce_product SET oc_product_id = " . (int)$product_id . ", salesforce_product_id = '" . $salesforce_product_id . "'");
    }
  }

  public function importProductFromSalesforce() {
    $count = 0;

    try {
      $per_page = $this->config->get('module_opc_salesforce_slot') ? $this->config->get('module_opc_salesforce_slot') : 20;

      $page = 0;

      while (1) {
        if ($this->isSyncPaused()) {
          $this->log->write("Salesforce Product: sync paused");
          break;
        }

        $allProducts = $this->execute_curl("query?q=SELECT+Id,Name,ProductCode,Description,IsActive+from+Product2+limit+" . $per_page . "+offset+" . $page, "GET");

        if (isset($allProducts['records']) && $allProducts['records']) {
          foreach ($allProducts['records'] as $oneProduct) {
            if (isset($oneProduct['ProductCode']) && $oneProduct['ProductCode']) {
              if (!$this->db->query("SELECT * FROM " . DB_PREFIX . "salesforce_product WHERE salesforce_product_id = '" . $oneProduct['Id'] . "'")->num_rows) {
                $data = array(
                  'sku' => $oneProduct['ProductCode'],  
                  'status' => $oneProduct['IsActive'],
                  'name' => $oneProduct['Name'],
                  'description' => $oneProduct['Description'],
                  'price' => 0,
                );

                $price_books = $this->execute_curl("query?q=SELECT+UnitPrice+from+PricebookEntry+WHERE+Product2Id='" . $oneProduct['Id'] . "'", "GET");

                if (isset($price_books['records'][0]['UnitPrice']) && $price_books['records'][0]['UnitPrice']) {
                  $data['price'] = $price_books['records'][0]['UnitPrice'];
                }

                $oc_product = array();

                if ($oneProduct['ProductCode']) {
                  $oc_product = $this->db->query("SELECT product_id FROM " . DB_PREFIX . "product WHERE sku = '" . $this->db->escape($oneProduct['ProductCode']) . "' OR model = '" . $this->db->escape($oneProduct['ProductCode']) . "'")->row;
                } else {
                  $oc_product = $this->db->query("SELECT product_id FROM " . DB_PREFIX . "product_description WHERE language_id = '" . (int)$this->config->get('config_language_id') . "' AND name = '" . $this->db->escape($oneProduct['Name']) . "'")->row;
                }

                if (isset($oc_product['product_id']) && $oc_product['product_id']) {
                  $product_id = $oc_product['product_id'];
                } else {
                  $product_id = $this->addProduct($data);
                }

                $this->saveSyncProduct($product_id, $oneProduct['Id']);

                $count++;
              }
            }
          }

          $page+= $per_page;
        } else {
          break;
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $count;
  }

  public function addProduct($data) {
    $this->db->query("INSERT INTO " . DB_PREFIX . "product SET model = '" . $this->db->escape($data['sku']) . "', sku = '" . $this->db->escape($data['sku']) . "', upc = '" . $data['upc'] . "', ean = '" . $data['ean'] . "', jan = '', isbn = '" . $data['isbn'] . "', mpn = '" . $data['mpn'] . "', location = '', quantity = '" . (int)$data['quantity'] . "', minimum = '1', subtract = '1', stock_status_id = '7', date_available = NOW(), manufacturer_id = '', shipping = '1', price = '" . (float)$data['price'] . "', points = '0', weight = '0', weight_class_id = '1', length = '0', width = '0', height = '0', length_class_id = '1', status = '" . (int)$data['status'] . "', tax_class_id = '0', sort_order = '0', date_added = NOW()");

    $product_id = $this->db->getLastId();

    $this->db->query("INSERT INTO " . DB_PREFIX . "product_description SET product_id = '" . (int)$product_id . "', language_id = '" . (int)$this->config->get('config_language_id') . "', name = '" . $this->db->escape($data['name']) . "', description = '" . $this->db->escape($data['description']) . "', tag = '', meta_title = '" . $this->db->escape($data['sku']) . "', meta_description = '', meta_keyword = ''");

    $this->db->query("INSERT INTO " . DB_PREFIX . "product_to_store SET product_id = '" . (int)$product_id . "', store_id = '0'");

    return $product_id;
  }

  public function deletePriceBookEntryFromSalesforce($salesforce_product_id = 0) {
    $count = 0;

    try {
      if ($salesforce_product_id) {
        $price_books = $this->execute_curl("query?q=SELECT+Id+from+PricebookEntry+WHERE+Product2Id='" . $salesforce_product_id . "'", "GET");

        if (isset($price_books['records']) && $price_books['records']) {
          foreach ($price_books['records'] as $price_book) {
            $this->execute_curl("sobjects/PricebookEntry/" . $price_book['Id'], "DELETE");
          }
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $count;
  }

  public function deleteProductFromSalesforce($products = array()) {
    $count = 0;

    try {
      if ($products) {
        foreach ($products as $product) {
          $salesforce_product = $this->getSyncProduct($product);

          if (isset($salesforce_product['salesforce_product_id']) && $salesforce_product['salesforce_product_id']) {
            $this->deletePriceBookEntryFromSalesforce($salesforce_product['salesforce_product_id']);

            $response = $this->execute_curl("sobjects/Product2/" . $salesforce_product['salesforce_product_id'], "DELETE");

            if ($response && is_array($response)) {
              foreach ($response as $error) {
                $this->log->write("Salesforce Product Error. OpenCart Product ID:" . $product . ". Error Code: " . $error['errorCode'] . " Error Message: " . $error['message']);
              }
            } else {
              $this->db->query("DELETE FROM " . DB_PREFIX . "salesforce_product WHERE oc_product_id = " . (int)$product);

              $count++;
            }
          }
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $count;
  }

  public function syncOrdersToSalesforce($orders = array()) {
    $count = 0;

    try {
      if ($orders && $this->config->get('module_opc_salesforce_price_book') && !$this->isSyncPaused()) {
        foreach ($orders as $order) {
          if ($this->isSyncPaused()) {
            break;
          }

          if (!isset($order['customer_id'])) {
            continue;
          }

          $salesforce_order = $this->getSyncOrder($order['order_id']);
          $salesforce_status = $this->resolveSalesforceOrderStatus($order);

          // Already synced: status-only update. Avoid full rebuild (delete/recreate)
          if (!empty($salesforce_order['salesforce_order_id'])) {
            if ($salesforce_status === 'Activated') {
              $activate_response = $this->execute_curl("sobjects/Order/" . $salesforce_order['salesforce_order_id'], "PATCH", array('Status' => 'Activated'));

              if ($this->isSalesforceWriteSuccess($activate_response, 'PATCH')) {
                $count++;
              } else {
                $this->skipOrderForSession((int)$order['order_id']);
                $this->logSalesforceOrderErrors((int)$order['order_id'], $activate_response);
              }
            }

            continue;
          }

          $person_account_id = $this->resolvePersonAccountForOrder($order);

          if (!$person_account_id) {
            $this->skipOrderForSession((int)$order['order_id']);
            $this->log->write("Salesforce Order Error. OpenCart Order ID:" . $order['order_id'] . ". Error Message: Person Account could not be resolved for this order.");
            continue;
          }

          if (!empty($order['customer_id'])) {
            $this->saveSyncCustomer((int)$order['customer_id'], $person_account_id);
          }

          // First sync only: mark Welcome Voucher Used if order coupon matches Account code.
          $this->markWelcomeVoucherUsedIfMatched($person_account_id, $order);

          $adjustment = 0;

          if ($order['order_totals']) {
            foreach ($order['order_totals'] as $order_total) {
              if ($order_total['code'] == 'shipping') {
                $adjustment += $order_total['value'];
              } elseif ($order_total['code'] == 'tax') {
                $adjustment += $order_total['value'];
              } elseif ($order_total['code'] == 'coupon' || $order_total['code'] == 'discount' || $order_total['code'] == 'gift') {
                $adjustment -= abs($order_total['value']);
              }
            }
          }

          $url = "sobjects/Order";
          $method = "POST";

          $data = array(
            "AccountId" => $person_account_id,
            "Pricebook2Id" => $this->config->get('module_opc_salesforce_price_book'),
            "EffectiveDate" => date("Y-m-d", strtotime($order['date_added'])),
            "Status" => 'Draft',
            "BillingStreet" => $order['payment_address_1'],
            "BillingCity" => $order['payment_city'],
            "BillingState" => $order['payment_zone_code'],
            "BillingPostalCode" => $order['payment_postcode'],
            "BillingCountry" => $order['payment_country'],
            "ShippingStreet" => $order['shipping_address_1'],
            "ShippingCity" => $order['shipping_city'],
            "ShippingState" => $order['shipping_zone_code'],
            "ShippingPostalCode" => $order['shipping_postcode'],
            "ShippingCountry" => $order['shipping_country'],
          );

          $response = $this->execute_curl($url, $method, $data);

          if ($this->isSalesforceWriteSuccess($response, $method)) {
            $salesforce_order_id = ($method === 'POST' && !empty($response['id'])) ? $response['id'] : ($salesforce_order['salesforce_order_id'] ?? '');

            if ($salesforce_order_id) {
              $this->db->query("DELETE FROM " . DB_PREFIX . "salesforce_order WHERE oc_order_id = " . (int)$order['order_id']);

              $this->db->query("INSERT INTO " . DB_PREFIX . "salesforce_order SET oc_order_id = " . (int)$order['order_id'] . ", salesforce_order_id = '" . $this->db->escape($salesforce_order_id) . "'");

              $count++;

              $salesforce_order['salesforce_order_id'] = $salesforce_order_id;
            }
          } else {
            $this->skipOrderForSession((int)$order['order_id']);
            $this->logSalesforceOrderErrors($order['order_id'], $response);
          }

          if (isset($salesforce_order['salesforce_order_id']) && $salesforce_order['salesforce_order_id']) {
            if ($order['products']) {
              foreach ($order['products'] as $product) {
                $this->syncProductsToSalesforce($this->getProductsToSync(array('product_id' => $product['product_id'])));

                $salesforce_product = $this->getSyncProduct($product['product_id']);

                if (isset($salesforce_product['salesforce_product_id']) && $salesforce_product['salesforce_product_id']) {
                  $price_book_entry = $this->getPricebookEntry($salesforce_product['salesforce_product_id'], (float)$product['price']);
                  if ($price_book_entry) {
                    $line_item = array(
                      "OrderId" => $salesforce_order['salesforce_order_id'],
                      "Product2Id" => $salesforce_product['salesforce_product_id'],
                      "PricebookEntryId" => $price_book_entry['Id'],
                      "ListPrice" => $price_book_entry['UnitPrice'],
                      "UnitPrice" => $product['price'],
                      "Quantity" => $product['quantity'],
                    );

                    $this->execute_curl("sobjects/OrderItem", "POST", $line_item);
                  } else {
                    $this->log->write("Salesforce Order Error. OpenCart Order ID:" . $order['order_id'] . ". Error Message: Pricebook entry not found for product ID " . $product['product_id']);
                  }
                }
              }
            }

            if ($adjustment != 0) {
              $price_book_entry = $this->getPricebookEntry($this->config->get('module_opc_salesforce_adjustment'), 0);
              if ($price_book_entry) {
                $adjustment_line = array(
                  "OrderId" => $salesforce_order['salesforce_order_id'],
                  "Product2Id" => $this->config->get('module_opc_salesforce_adjustment'),
                  "PricebookEntryId" => $price_book_entry['Id'],
                  "ListPrice" => $price_book_entry['UnitPrice'],
                  "UnitPrice" => $adjustment,
                  "Quantity" => 1,
                );

                $this->execute_curl("sobjects/OrderItem", "POST", $adjustment_line);
              } else {
                // Low priority log: Not required for now 
                // $this->log->write("Salesforce Order Error. OpenCart Order ID:" . $order['order_id'] . ". Error Message: Pricebook entry not found for adjustment product.");
              }
            }

            if ($salesforce_status === 'Activated') {
              $activate_response = $this->execute_curl("sobjects/Order/" . $salesforce_order['salesforce_order_id'], "PATCH", array('Status' => 'Activated'));

              if (!$this->isSalesforceWriteSuccess($activate_response, 'PATCH')) {
                $this->logSalesforceOrderErrors((int)$order['order_id'], $activate_response);
              }
            }
          }
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $count;
  }

  public function deleteOrderFromSalesforce($orders = array()) {
    $count = 0;

    try {
      if ($orders) {
        foreach ($orders as $order) {
          $salesforce_order = $this->getSyncOrder($order);

          if (isset($salesforce_order['salesforce_order_id']) && $salesforce_order['salesforce_order_id']) {
            $response = $this->execute_curl("sobjects/Order/" . $salesforce_order['salesforce_order_id'], "DELETE");

            if ($this->isSalesforceDeleteSuccess($response)) {
              if ($this->responseHasSalesforceErrorCode($response, 'ENTITY_IS_DELETED')) {
                $this->log->write("Salesforce Order: already deleted in Salesforce. OpenCart Order ID:" . (int)$order);
              }

              $this->db->query("DELETE FROM " . DB_PREFIX . "salesforce_order WHERE oc_order_id = " . (int)$order);

              $count++;
            } else {
              $this->logSalesforceOrderErrors((int)$order, $response);
            }
          }
        }
      }
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return $count;
  }

  public function syncWelcomeVoucherToSalesforce(int $customer_id, string $email, string $code): void {
    $this->syncNewsletterSubscriberToSalesforce($customer_id, $email, [], $code);
  }

  public function syncNewsletterSubscriberToSalesforce(int $customer_id, string $email, array $profile = [], string $welcome_code = ''): void {
    if (!$this->config->get('module_opc_salesforce_status') || $this->isSyncPaused()) {
      return;
    }

    $email = trim($email);

    if ($email === '') {
      return;
    }

    try {
      $customer = [];

      if ($customer_id > 0) {
        $customer = $this->getCustomerForSyncById($customer_id);
      }

      if (!$customer) {
        $customer = [
          'customer_id' => $customer_id,
          'email'       => $email,
          'newsletter'  => 1,
        ];
      }

      if (!empty($profile['firstname'])) {
        $customer['firstname'] = trim((string)$profile['firstname']);
      }

      if (array_key_exists('lastname', $profile)) {
        $customer['lastname'] = trim((string)$profile['lastname']);
      }

      if (!empty($profile['contact_number'])) {
        $customer['contact_number'] = trim((string)$profile['contact_number']);
      }

      if ($welcome_code !== '') {
        $customer['welcome_voucher_code'] = $welcome_code;
      }

      if (empty($customer['newsletter'])) {
        $customer['newsletter'] = 1;
      }

      if (empty($customer['firstname'])) {
        $subscriber = $this->getNewsletterSubscriberProfileByEmail($email);

        if ($subscriber) {
          if (!empty($subscriber['firstname'])) {
            $customer['firstname'] = $subscriber['firstname'];
          }

          if (empty($customer['lastname']) && !empty($subscriber['lastname'])) {
            $customer['lastname'] = $subscriber['lastname'];
          }

          if (empty($customer['contact_number']) && !empty($subscriber['contact_number'])) {
            $customer['contact_number'] = $subscriber['contact_number'];
          }
        }
      }

      $this->syncCustomerToSalesforce([$customer]);
    } catch (\Throwable $e) {
      $this->logSyncException($e, 'syncNewsletterSubscriberToSalesforce');
    }
  }

  private function getNewsletterSubscriberProfileByEmail(string $email): array {
    $email = trim($email);

    if ($email === '') {
      return [];
    }

    $query = $this->db->query("SELECT firstname, lastname, contact_number FROM " . DB_PREFIX . "newsletter_coupon WHERE LOWER(email) = LOWER('" . $this->db->escape($email) . "') AND subscribe = '1' ORDER BY date_added DESC LIMIT 1");

    return $query->row ?: [];
  }

  public function resolveAutoSyncCustomerId(array $args, $output = null): int {
    if (is_numeric($output) && (int)$output > 0) {
      return (int)$output;
    }

    if (isset($args[0]) && is_numeric($args[0]) && (int)$args[0] > 0) {
      return (int)$args[0];
    }

    return 0;
  }

  public function getCustomerForSyncById(int $customer_id): array {
    if ($customer_id < 1) {
      return [];
    }

    $sql = "
    SELECT
    c.customer_id, c.firstname, c.lastname, c.email, c.telephone, c.newsletter, c.status, a.company, a.address_1, a.address_2, a.city, a.postcode, cd.name AS country_name, zd.name AS zone_name
    FROM " . DB_PREFIX . "customer c
    LEFT JOIN " . DB_PREFIX . "address a ON (c.customer_id = a.customer_id AND a.default = 1)
    LEFT JOIN " . DB_PREFIX . "country_description cd ON (a.country_id = cd.country_id AND cd.language_id = '" . (int)$this->config->get('config_language_id') . "')
    LEFT JOIN " . DB_PREFIX . "zone_description zd ON (a.zone_id = zd.zone_id AND zd.language_id = '" . (int)$this->config->get('config_language_id') . "')
    WHERE c.customer_id = " . (int)$customer_id;

    if ($this->config->get('module_opc_salesforce_exclude_customer_emails')) {
      $exclude_emails = explode(',', $this->config->get('module_opc_salesforce_exclude_customer_emails'));

      foreach ($exclude_emails as $exclude_email) {
        $exclude_email = trim($exclude_email);

        if ($exclude_email) {
          $sql .= " AND c.email != '" . $this->db->escape($exclude_email) . "'";
        }
      }
    }

    $query = $this->db->query($sql);

    return $query->row ?: [];
  }

  public function getCustomersToSync($data = array()) {
    
    $sql = "
    SELECT 
    c.customer_id, c.firstname, c.lastname, c.email, c.telephone, c.newsletter, c.status, a.company, a.address_1, a.address_2, a.city, a.postcode, cd.name as country_name, zd.name as zone_name 
    FROM " . DB_PREFIX . "customer c 
    LEFT JOIN " . DB_PREFIX . "customer_group_description cgd ON (c.customer_group_id = cgd.customer_group_id AND cgd.language_id = '" . (int)$this->config->get('config_language_id') . "') 
    LEFT JOIN " . DB_PREFIX . "address a ON (c.customer_id = a.customer_id AND a.default = 1) 
    LEFT JOIN " . DB_PREFIX . "country co ON (a.country_id = co.country_id) 
    LEFT JOIN " . DB_PREFIX . "country_description cd ON (a.country_id = cd.country_id AND cd.language_id = '" . (int)$this->config->get('config_language_id') . "') 
    LEFT JOIN " . DB_PREFIX . "zone z ON (a.zone_id = z.zone_id) 
    LEFT JOIN " . DB_PREFIX . "zone_description zd ON (a.zone_id = zd.zone_id AND zd.language_id = '" . (int)$this->config->get('config_language_id') . "') 
    WHERE 1 = 1";

    if (isset($data['customer_id']) && $data['customer_id']) {
      $sql .= " AND c.customer_id = " . (int)$data['customer_id'];
    } else {
      $sql .= " AND c.customer_id NOT IN (SELECT oc_customer_id FROM " . DB_PREFIX . "salesforce_customer)";
    }

    if ($this->config->get('module_opc_salesforce_exclude_customer_emails')) {
      $exclude_emails = explode(',', $this->config->get('module_opc_salesforce_exclude_customer_emails'));

      foreach ($exclude_emails as $exclude_email) {
        $exclude_email = trim($exclude_email);

        if ($exclude_email) {
          $sql .= " AND c.email != '" . $this->db->escape($exclude_email) . "'";
        }
      }
    }

    $sql .= " ORDER BY c.customer_id ASC ";

    if (isset($data['start']) || isset($data['limit'])) {
      if ($data['start'] < 0) {
        $data['start'] = 0;
      }

      if ($data['limit'] < 1) {
        $data['limit'] = 20;
      }

      $sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
    }

    $query = $this->db->query($sql);

    return $query->rows;
  }

  public function getProductsToSync($data = array()) {
    $sql = "SELECT * FROM " . DB_PREFIX . "product p LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id) WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

    if (isset($data['product_id']) && $data['product_id']) {
      $sql .= " AND p.product_id = " . (int)$data['product_id'];
    } else {
      if (isset($this->session->data['max_product_id']) && $this->session->data['max_product_id']) {
        $sql .= " AND p.product_id > " . $this->session->data['max_product_id'];
      }

      $sql .= " AND p.product_id NOT IN (SELECT oc_product_id FROM " . DB_PREFIX . "salesforce_product)";
    }

    $sql .= " ORDER BY p.product_id ASC ";

    if (isset($data['start']) || isset($data['limit'])) {
      if ($data['start'] < 0) {
        $data['start'] = 0;
      }

      if ($data['limit'] < 1) {
        $data['limit'] = 20;
      }

      $sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
    }

    $query = $this->db->query($sql);

    return $query->rows;
  }

  public function getOrdersToSync($data = array()) {
    $sql = "
    SELECT o.order_id, o.order_status_id, CONCAT(o.firstname, ' ', o.lastname) AS customer, 
      (SELECT os.name FROM " . DB_PREFIX . "order_status os 
      WHERE os.order_status_id = o.order_status_id 
      AND os.language_id = '" . (int)$this->config->get('config_language_id') . "') AS order_status, 
    -- o.shipping_code, 
    o.total, 
    o.currency_code, 
    o.currency_value, 
    o.date_added, 
    o.date_modified 
    FROM `" . DB_PREFIX . "order` o";

    $sync_specific_order = !empty($data['order_id']);

    if ($sync_specific_order) {
      $sql .= " WHERE o.order_id = " . (int)$data['order_id'];
    } elseif (!empty($data['filter_order_status'])) {
      $implode = array();

      foreach ($data['filter_order_status'] as $order_status_id) {
        $implode[] = "o.order_status_id = '" . (int)$order_status_id . "'";
      }

      if ($implode) {
        $sql .= " WHERE (" . implode(" OR ", $implode) . ")";
      }
    } elseif (isset($data['filter_order_status_id']) && $data['filter_order_status_id'] !== '') {
      $sql .= " WHERE o.order_status_id = '" . (int)$data['filter_order_status_id'] . "'";
    } else {
      $sql .= " WHERE o.order_status_id > '0'";
    }

    if (!$sync_specific_order) {
      // if (isset($this->session->data['max_order_id']) && $this->session->data['max_order_id']) {
      //   $sql .= " AND o.order_id > " . $this->session->data['max_order_id'];
      // }

      $sql .= " AND o.order_id NOT IN (SELECT oc_order_id FROM " . DB_PREFIX . "salesforce_order)";
    }

    $this->appendSkippedOrdersSql($sql);

    if ($this->config->get('module_opc_salesforce_date')) {
      $sql .= " AND DATE(o.date_added) >= DATE('" . $this->db->escape($this->config->get('module_opc_salesforce_date')) . "')";
    }

    $sql .= " ORDER BY o.order_id ASC ";

    if (isset($data['start']) || isset($data['limit'])) {
      if ($data['start'] < 0) {
        $data['start'] = 0;
      }

      if ($data['limit'] < 1) {
        $data['limit'] = 20;
      }

      $sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
    }

    $query = $this->db->query($sql);

    return $query->rows;
  }

  public function isSyncPaused(): bool {
    $query = $this->db->query("SELECT `value` FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `key` = 'module_opc_salesforce_pause_sync'");

    if ($query->num_rows) {
      return (bool)$query->row['value'];
    }

    return false;
  }

  private function getPricebookEntry(string $product2_id, float $unit_price = 0): array {
    if ($product2_id === '' || !$this->config->get('module_opc_salesforce_price_book')) {
      return [];
    }

    $query = "query?q=SELECT+Id,UnitPrice+FROM+PricebookEntry+WHERE+Product2Id='" . $this->db->escape($product2_id) . "'+AND+Pricebook2Id='" . $this->db->escape($this->config->get('module_opc_salesforce_price_book')) . "'+LIMIT+1";
    $price_book = $this->execute_curl($query, "GET");
    if (!empty($price_book['records'][0])) {
      return $price_book['records'][0];
    }

    $price_book_data = array(
      "Pricebook2Id" => $this->config->get('module_opc_salesforce_price_book'),
      "Product2Id" => $product2_id,
      "UnitPrice" => $unit_price,
      "IsActive" => true,
    );

    $this->execute_curl("sobjects/PricebookEntry", "POST", $price_book_data);

    $price_book = $this->execute_curl($query, "GET");

    return $price_book['records'][0] ?? [];
  }

  private function skipOrderForSession(int $order_id): void {
    if (!isset($this->session->data['salesforce_order_sync_failed'])) {
      $this->session->data['salesforce_order_sync_failed'] = [];
    }

    if (!in_array($order_id, $this->session->data['salesforce_order_sync_failed'], true)) {
      $this->session->data['salesforce_order_sync_failed'][] = $order_id;
    }
  }

  private function appendSkippedOrdersSql(string &$sql): void {
    if (empty($this->session->data['salesforce_order_sync_failed'])) {
      return;
    }

    $order_ids = array_map('intval', $this->session->data['salesforce_order_sync_failed']);
    if ($order_ids) {
      $sql .= " AND o.order_id NOT IN (" . implode(',', $order_ids) . ")";
    }
  }

  private function logSalesforceOrderErrors(int $order_id, $response): void {
    if ($response && is_array($response)) {
      foreach ($response as $error) {
        if (is_array($error) && isset($error['errorCode'])) {
          $this->log->write("Salesforce Order Error. OpenCart Order ID:" . $order_id . ". Error Code: " . $error['errorCode'] . " Error Message: " . $error['message']);
        }
      }
    }
  }

  private function buildPersonAccountPayload(array $customer, bool $include_record_type = false): array {
    $data = array(
      "FirstName" => $customer['firstname'] ?? '',
      "LastName" => $this->resolvePersonAccountLastName($customer),
      "PersonEmail" => $customer['email'],
      "PersonMobilePhone" => $customer['contact_number'] ?? $customer['telephone'] ?? '',
      "PersonMailingStreet" => $customer['address_1'] ?? '',
      "PersonMailingCity" => $customer['city'] ?? '',
      "PersonMailingState" => $customer['zone_name'] ?? '',
      "PersonMailingPostalCode" => $customer['postcode'] ?? '',
      "PersonMailingCountry" => $customer['country_name'] ?? '',
    );

    $this->appendPersonAccountMarketingFields($data, $customer);

    if ($include_record_type) {
      $record_type_id = $this->getPersonAccountRecordTypeId();

      if ($record_type_id !== '') {
        $data['RecordTypeId'] = $record_type_id;
      }
    }

    return $data;
  }

  private function buildPersonAccountPayloadFromOrder(array $order, bool $include_record_type = false): array {
    $data = array(
      "FirstName" => $order['firstname'] ?? '',
      "LastName" => $this->resolvePersonAccountLastName($order),
      "PersonEmail" => $order['email'] ?? '',
      "PersonMobilePhone" => $order['contact_number'] ?? $order['telephone'] ?? '',
      "PersonMailingStreet" => $order['payment_address_1'] ?? '',
      "PersonMailingCity" => $order['payment_city'] ?? '',
      "PersonMailingState" => $order['payment_zone'] ?? '',
      "PersonMailingPostalCode" => $order['payment_postcode'] ?? '',
      "PersonMailingCountry" => $order['payment_country'] ?? '',
    );

    $this->appendPersonAccountMarketingFields($data, $order);

    if ($include_record_type) {
      $record_type_id = $this->getPersonAccountRecordTypeId();

      if ($record_type_id !== '') {
        $data['RecordTypeId'] = $record_type_id;
      }
    }

    return $data;
  }

  private function appendPersonAccountMarketingFields(array &$data, array $source): void {
    $store_name = $this->config->get('config_name');

    if ($store_name !== '') {
      $data['Business_Unit__pc'] = $store_name;
    }

    $newsletter = $this->isNewsletterSubscribed($source);

    $data['PD_Newsletter_Segment__pc'] = $newsletter;
    $data['PersonHasOptedOutOfEmail'] = !$newsletter;

    $welcome_voucher_code = $this->getWelcomeVoucherCode($source);

    if ($welcome_voucher_code !== '') {
      $data['Welcome_Voucher_Code__pc'] = $welcome_voucher_code;
    }
  }

  private function markWelcomeVoucherUsedIfMatched(string $person_account_id, array $order): void {
    if ($person_account_id === '') {
      return;
    }

    $order_coupon = $this->getOrderCouponCode($order);

    if ($order_coupon === '') {
      return;
    }

    try {
      // Reuse Account GET from personAccountExists when available; otherwise one light GET.
      $account = $this->personAccountById[$person_account_id] ?? null;

      if (!$account) {
        $account = $this->execute_curl(
          "sobjects/Account/" . $person_account_id . "?fields=Id,IsPersonAccount,Welcome_Voucher_Code__pc,Welcome_Voucher_Used__pc",
          "GET"
        );

        if (!empty($account['Id'])) {
          $this->personAccountById[$person_account_id] = $account;
        }
      }

      $sf_code = trim((string)($account['Welcome_Voucher_Code__pc'] ?? ''));

      if ($sf_code === '' || !empty($account['Welcome_Voucher_Used__pc'])) {
        return;
      }

      if (strcasecmp($sf_code, $order_coupon) !== 0) {
        return;
      }

      $this->execute_curl("sobjects/Account/" . $person_account_id, "PATCH", [
        'Welcome_Voucher_Used__pc' => true,
      ]);
    } catch (\Throwable $e) {
      $this->logSyncException($e, 'markWelcomeVoucherUsedIfMatched');
    }
  }

  private function getOrderCouponCode(array $order): string {
    $order_id = (int)($order['order_id'] ?? 0);

    if ($order_id > 0) {
      $query = $this->db->query("SELECT c.`code` FROM `" . DB_PREFIX . "coupon_history` ch
        LEFT JOIN `" . DB_PREFIX . "coupon` c ON (ch.`coupon_id` = c.`coupon_id`)
        WHERE ch.`order_id` = " . (int)$order_id . "
        ORDER BY ch.`date_added` DESC LIMIT 1");

      if ($query->num_rows && !empty($query->row['code'])) {
        return trim((string)$query->row['code']);
      }
    }

    if (!empty($order['order_totals']) && is_array($order['order_totals'])) {
      foreach ($order['order_totals'] as $total) {
        if (($total['code'] ?? '') === 'coupon' && preg_match('/\(([^)]+)\)/', (string)($total['title'] ?? ''), $match)) {
          return trim($match[1]);
        }
      }
    }

    return '';
  }

  private function getWelcomeVoucherCode(array $source): string {
    if (!empty($source['welcome_voucher_code'])) {
      return (string)$source['welcome_voucher_code'];
    }

    $customer_id = (int)($source['customer_id'] ?? 0);
    $email = trim((string)($source['email'] ?? ''));

    if ($customer_id < 1 && $email === '') {
      return '';
    }

    $base_sql = "SELECT code FROM " . DB_PREFIX . "newsletter_coupon WHERE status = '1' AND subscribe = '1' AND code != ''";

    if ($customer_id > 0) {
      $query = $this->db->query($base_sql . " AND customer_id = " . (int)$customer_id . " ORDER BY date_added DESC LIMIT 1");

      if ($query->num_rows) {
        return (string)$query->row['code'];
      }
    }

    if ($email !== '') {
      $query = $this->db->query($base_sql . " AND LOWER(email) = LOWER('" . $this->db->escape($email) . "') ORDER BY date_added DESC LIMIT 1");

      if ($query->num_rows) {
        return (string)$query->row['code'];
      }
    }

    return '';
  }

  private function resolvePersonAccountLastName(array $source): string {
    $lastname = trim((string)($source['lastname'] ?? ''));

    if ($lastname !== '') {
      return $lastname;
    }

    return '.';
  }

  private function isNewsletterSubscribed(array $source): bool {
    if (isset($source['newsletter'])) {
      return (bool)$source['newsletter'];
    }

    if (!empty($source['customer_id'])) {
      $query = $this->db->query("SELECT newsletter FROM " . DB_PREFIX . "customer WHERE customer_id = " . (int)$source['customer_id']);

      if ($query->num_rows) {
        return (bool)$query->row['newsletter'];
      }
    }

    return false;
  }

  private function getPersonAccountRecordTypeId(): string {
    if ($this->personAccountRecordTypeId !== null) {
      return $this->personAccountRecordTypeId;
    }

    $response = $this->execute_curl("query?q=SELECT+Id+FROM+RecordType+WHERE+SObjectType='Account'+AND+IsPersonType=true+LIMIT+1", "GET");

    $this->personAccountRecordTypeId = !empty($response['records'][0]['Id']) ? $response['records'][0]['Id'] : '';

    return $this->personAccountRecordTypeId;
  }

  private function resolvePersonAccountForOrder(array $order): string {
    $person_account_id = '';

    if (!empty($order['customer_id'])) {
      $local = $this->getSyncCustomer($order['customer_id']);

      if (!empty($local['salesforce_customer_id']) && $this->personAccountExists($local['salesforce_customer_id'])) {
        return $local['salesforce_customer_id'];
      }

      $customer = $this->getCustomerForSyncById((int)$order['customer_id']);

      if ($customer) {
        $this->syncCustomerToSalesforce([$customer]);

        $local = $this->getSyncCustomer($order['customer_id']);

        if (!empty($local['salesforce_customer_id']) && $this->personAccountExists($local['salesforce_customer_id'])) {
          return $local['salesforce_customer_id'];
        }
      }
    }

    if (!empty($order['email'])) {
      $person_account_id = $this->findPersonAccountIdByEmail($order['email']);
    }

    if ($person_account_id !== '') {
      return $person_account_id;
    }

    if (empty($order['email'])) {
      return '';
    }

    $response = $this->execute_curl("sobjects/Account", "POST", $this->buildPersonAccountPayloadFromOrder($order, true));

    if (!empty($response['id'])) {
      return $response['id'];
    }

    $resolved_id = $this->resolveFailedPersonAccountSync($order, $response);

    if ($resolved_id && $this->personAccountEmailMatches($resolved_id, $order['email'] ?? '')) {
      $patch_response = $this->execute_curl("sobjects/Account/" . $resolved_id, "PATCH", $this->buildPersonAccountPayloadFromOrder($order, false));

      if ($this->isSalesforceWriteSuccess($patch_response, "PATCH")) {
        return $resolved_id;
      }
    }

    if ($response) {
      $this->logSalesforceOrderErrors((int)$order['order_id'], $response);
    }

    return '';
  }

  private function resolveSalesforceOrderStatus(array $order): string {
    $activated_statuses = $this->config->get('module_opc_salesforce_order_status_activated');

    if (!is_array($activated_statuses)) {
      $activated_statuses = $activated_statuses ? (array)$activated_statuses : [];
    }

    $activated_statuses = array_map('intval', $activated_statuses);

    if (!$activated_statuses) {
      $activated_statuses = array_map('intval', (array)$this->config->get('config_complete_status'));
    }

    $order_status_id = (int)($order['order_status_id'] ?? 0);

    if ($order_status_id && in_array($order_status_id, $activated_statuses, true)) {
      return 'Activated';
    }

    return 'Draft';
  }

  private function personAccountExists(string $account_id): bool {
    if ($account_id === '') {
      return false;
    }

    if (isset($this->personAccountById[$account_id])) {
      $response = $this->personAccountById[$account_id];
    } else {
      // Include voucher fields so markWelcomeVoucherUsedIfMatched can reuse this GET.
      $response = $this->execute_curl(
        "sobjects/Account/" . $account_id . "?fields=Id,IsPersonAccount,Welcome_Voucher_Code__pc,Welcome_Voucher_Used__pc",
        "GET"
      );

      if (!empty($response['Id'])) {
        $this->personAccountById[$account_id] = $response;
      }
    }

    return !empty($response['Id']) && !empty($response['IsPersonAccount']);
  }

  private function findPersonAccountIdByEmail(string $email): string {
    if ($email === '') {
      return '';
    }

    $query = "query?q=SELECT+Id+FROM+Account+WHERE+IsPersonAccount=true+AND+PersonEmail='" . $this->escapeSoqlString($email) . "'+LIMIT+2";
    $response = $this->execute_curl($query, "GET");

    if (empty($response['records'][0]['Id'])) {
      return '';
    }

    if (!empty($response['totalSize']) && (int)$response['totalSize'] > 1) {
      $this->log->write("Salesforce Customer: multiple Person Accounts found for email " . $email . ", using first match.");
    }

    return $response['records'][0]['Id'];
  }

  private function getPersonAccountEmail(string $account_id): string {
    if ($account_id === '') {
      return '';
    }

    $response = $this->execute_curl("sobjects/Account/" . $account_id, "GET");

    return (string)($response['PersonEmail'] ?? '');
  }

  private function personAccountEmailMatches(string $account_id, string $email): bool {
    $email = strtolower(trim($email));

    if ($email === '') {
      return false;
    }

    return strtolower(trim($this->getPersonAccountEmail($account_id))) === $email;
  }

  private function resolveFailedPersonAccountSync(array $customer, $response): string {
    if ($response && is_array($response)) {
      foreach ($response as $error) {
        if (!is_array($error)) {
          continue;
        }

        if (($error['errorCode'] ?? '') === 'DUPLICATES_DETECTED' && !empty($error['duplicateResult']['matchResults'])) {
          foreach ($error['duplicateResult']['matchResults'] as $match_result) {
            if (!empty($match_result['matchRecords'][0]['record']['Id'])) {
              $account_id = $match_result['matchRecords'][0]['record']['Id'];
              $email = $customer['email'] ?? $customer['PersonEmail'] ?? '';

              if ($this->personAccountEmailMatches($account_id, $email)) {
                return $account_id;
              }

              $customer_id = $customer['customer_id'] ?? 0;

              $this->log->write("Salesforce Customer: duplicate rule matched Person Account " . $account_id . " for OpenCart Customer ID " . $customer_id . " but email does not match, skipping link.");
            }
          }
        }
      }
    }

    return '';
  }

  private function escapeSoqlString(string $value): string {
    return str_replace("'", "\\'", $value);
  }

  private function isSalesforceDeleteSuccess($response): bool {
    if ($response === false) {
      return false;
    }

    if ($response === null || $response === '' || $response === []) {
      return true;
    }

    $error_codes = $this->getSalesforceErrorCodes($response);

    if (!$error_codes) {
      return true;
    }

    $already_deleted_codes = array('ENTITY_IS_DELETED', 'INVALID_CROSS_REFERENCE_KEY');

    foreach ($error_codes as $error_code) {
      if (!in_array($error_code, $already_deleted_codes, true)) {
        return false;
      }
    }

    return true;
  }

  private function getSalesforceErrorCodes($response): array {
    if (!is_array($response)) {
      return array();
    }

    if (isset($response[0]) && is_array($response[0])) {
      $errors = $response;
    } elseif (isset($response['errorCode'])) {
      $errors = array($response);
    } else {
      return array();
    }

    $codes = array();

    foreach ($errors as $error) {
      if (is_array($error) && !empty($error['errorCode'])) {
        $codes[] = (string)$error['errorCode'];
      }
    }

    return $codes;
  }

  private function responseHasSalesforceErrorCode($response, string $error_code): bool {
    return in_array($error_code, $this->getSalesforceErrorCodes($response), true);
  }

  private function isSalesforceWriteSuccess($response, string $method): bool {
    if ($method === 'POST') {
      return is_array($response) && !empty($response['id']);
    }

    if ($response === null || $response === '' || $response === [] || $response === false) {
      return $response !== false;
    }

    if (!is_array($response)) {
      return false;
    }

    if (isset($response[0]['errorCode'])) {
      return false;
    }

    return true;
  }


  private function logSyncException(\Throwable $e, string $context = 'sync'): void {
    $this->log->write('Salesforce ' . $context . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
  }

  private function logSalesforceCustomerErrors(int $customer_id, $response): void {
    if ($response === false || $response === null) {
      $this->log->write("Salesforce Customer Error. OpenCart Customer ID:" . $customer_id . ". No API response (check OAuth credentials / domain).");

      return;
    }

    if ($response && is_array($response)) {
      foreach ($response as $error) {
        if (is_array($error) && isset($error['errorCode'])) {
          $this->log->write("Salesforce Customer Error. OpenCart Customer ID:" . $customer_id . ". Error Code: " . $error['errorCode'] . " Error Message: " . $error['message']);
        }
      }
    }
  }

  public function getSyncCustomer($customer_id = 0) {
    return $this->db->query("SELECT * FROM " . DB_PREFIX . "salesforce_customer WHERE oc_customer_id = " . (int)$customer_id)->row;
  }

  // Contact ID usually starts with 003
  public function getPersonContactId(string $person_account_id): string {
    if ($person_account_id === '') {
      return '';
    }

    $response = $this->execute_curl("sobjects/Account/" . $person_account_id . "?fields=PersonContactId", "GET");

    return (string)($response['PersonContactId'] ?? '');
  }

  public function getSyncProduct($product_id = 0) {
    return $this->db->query("SELECT * FROM " . DB_PREFIX . "salesforce_product WHERE oc_product_id = " . (int)$product_id)->row;
  }

  public function getSyncOrder($order_id = 0) {
    return $this->db->query("SELECT * FROM " . DB_PREFIX . "salesforce_order WHERE oc_order_id = " . (int)$order_id)->row;
  }

  /**
   * Create a Draft Salesforce Order for SFMC Journey only.
   * Resolves/creates the Person Account, then POSTs the Order.
   * Does NOT sync products, pricebook entries, or line items.
   *
   * @return string Salesforce Order Id, or empty string on failure
   */
  public function syncAbandonedOrderForSfmc(array $order): string {
    try {
      $order_id = (int)($order['order_id'] ?? 0);

      if ($order_id < 1) {
        return '';
      }

      // Already mapped locally — nothing to call
      $existing = $this->getSyncOrder($order_id);

      if (!empty($existing['salesforce_order_id'])) {
        return (string)$existing['salesforce_order_id'];
      }

      if (!$this->config->get('module_opc_salesforce_price_book') || $this->isSyncPaused()) {
        return '';
      }

      $person_account_id = $this->resolvePersonAccountForOrder($order);

      if ($person_account_id === '') {
        $this->log->write('Salesforce SFMC Order: Person Account could not be resolved for OpenCart Order ID ' . $order_id);

        return '';
      }

      if (!empty($order['customer_id'])) {
        $this->saveSyncCustomer((int)$order['customer_id'], $person_account_id);
      }

      $data = array(
        'AccountId'         => $person_account_id,
        'Pricebook2Id'      => $this->config->get('module_opc_salesforce_price_book'),
        'EffectiveDate'     => date('Y-m-d', strtotime($order['date_added'] ?? 'now')),
        'Status'            => 'Draft',
        'BillingStreet'     => $order['payment_address_1'] ?? '',
        'BillingCity'       => $order['payment_city'] ?? '',
        'BillingState'      => $order['payment_zone_code'] ?? '',
        'BillingPostalCode' => $order['payment_postcode'] ?? '',
        'BillingCountry'    => $order['payment_country'] ?? '',
        'ShippingStreet'    => $order['shipping_address_1'] ?? '',
        'ShippingCity'      => $order['shipping_city'] ?? '',
        'ShippingState'     => $order['shipping_zone_code'] ?? '',
        'ShippingPostalCode'=> $order['shipping_postcode'] ?? '',
        'ShippingCountry'   => $order['shipping_country'] ?? '',
      );

      $response = $this->execute_curl('sobjects/Order', 'POST', $data);

      if ($this->isSalesforceWriteSuccess($response, 'POST') && !empty($response['id'])) {
        $salesforce_order_id = (string)$response['id'];

        $this->db->query("DELETE FROM " . DB_PREFIX . "salesforce_order WHERE oc_order_id = " . (int)$order_id);
        $this->db->query("INSERT INTO " . DB_PREFIX . "salesforce_order SET oc_order_id = " . (int)$order_id . ", salesforce_order_id = '" . $this->db->escape($salesforce_order_id) . "'");

        return $salesforce_order_id;
      }

      $this->logSalesforceOrderErrors($order_id, $response);
    } catch (\Throwable $e) {
      $this->logSyncException($e);
    }

    return '';
  }
}
