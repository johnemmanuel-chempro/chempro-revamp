<?php
namespace Opencart\Admin\Model\Extension\OpencartcitySalesforce\Salesforce;
class Order extends \Opencart\System\Engine\Model {
  public function getOrders($data = array()) {
    $sql = "
    SELECT qo.*, o.order_id, CONCAT(o.firstname, ' ', o.lastname) AS customer, 
    (SELECT os.name FROM " . DB_PREFIX . "order_status os 
    WHERE os.order_status_id = o.order_status_id AND os.language_id = '" . (int)$this->config->get('config_language_id') . "') AS order_status, 
    o.total, 
    o.currency_code, 
    o.currency_value, 
    o.date_added, 
    o.date_modified 
    FROM " . DB_PREFIX . "salesforce_order qo 
    LEFT JOIN `" . DB_PREFIX . "order` o ON (o.order_id = qo.oc_order_id)";

    if (!empty($data['filter_order_status'])) {
      $implode = array();

      $order_statuses = explode(',', $data['filter_order_status']);

      foreach ($order_statuses as $order_status_id) {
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

    if (!empty($data['filter_order_id'])) {
      $sql .= " AND o.order_id = '" . (int)$data['filter_order_id'] . "'";
    }

    if (!empty($data['filter_salesforce_order_id'])) {
      $sql .= " AND qo.salesforce_order_id = '" . (int)$data['filter_salesforce_order_id'] . "'";
    }

    if (!empty($data['filter_customer'])) {
      $sql .= " AND CONCAT(o.firstname, ' ', o.lastname) LIKE '%" . $this->db->escape($data['filter_customer']) . "%'";
    }

    if (!empty($data['filter_date_added'])) {
      $sql .= " AND DATE(o.date_added) = DATE('" . $this->db->escape($data['filter_date_added']) . "')";
    }

    if (!empty($data['filter_date_modified'])) {
      $sql .= " AND DATE(o.date_modified) = DATE('" . $this->db->escape($data['filter_date_modified']) . "')";
    }

    if (!empty($data['filter_total'])) {
      $sql .= " AND o.total = '" . (float)$data['filter_total'] . "'";
    }

    $sort_data = array(
      'o.order_id',
      'customer',
      'order_status',
      'o.date_added',
      'o.date_modified',
      'o.total'
    );

    if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
      $sql .= " ORDER BY " . $data['sort'];
    } else {
      $sql .= " ORDER BY o.order_id";
    }

    if (isset($data['order']) && ($data['order'] == 'DESC')) {
      $sql .= " DESC";
    } else {
      $sql .= " ASC";
    }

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

  public function getTotalOrders($data = array()) {
    $sql = "
    SELECT qo.*, o.order_id, CONCAT(o.firstname, ' ', o.lastname) AS customer, 
    (SELECT os.name FROM " . DB_PREFIX . "order_status os 
    WHERE os.order_status_id = o.order_status_id 
    AND os.language_id = '" . (int)$this->config->get('config_language_id') . "') AS order_status, 
    o.total, 
    o.currency_code, 
    o.currency_value, 
    o.date_added, 
    o.date_modified 
    FROM " . DB_PREFIX . "salesforce_order qo 
    LEFT JOIN `" . DB_PREFIX . "order` o ON (o.order_id = qo.oc_order_id)"
    ;

    if (!empty($data['filter_order_status'])) {
      $implode = array();

      $order_statuses = explode(',', $data['filter_order_status']);

      foreach ($order_statuses as $order_status_id) {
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

    if (!empty($data['filter_order_id'])) {
      $sql .= " AND o.order_id = '" . (int)$data['filter_order_id'] . "'";
    }

    if (!empty($data['filter_salesforce_order_id'])) {
      $sql .= " AND qo.salesforce_order_id = '" . (int)$data['filter_salesforce_order_id'] . "'";
    }

    if (!empty($data['filter_customer'])) {
      $sql .= " AND CONCAT(o.firstname, ' ', o.lastname) LIKE '%" . $this->db->escape($data['filter_customer']) . "%'";
    }

    if (!empty($data['filter_date_added'])) {
      $sql .= " AND DATE(o.date_added) = DATE('" . $this->db->escape($data['filter_date_added']) . "')";
    }

    if (!empty($data['filter_date_modified'])) {
      $sql .= " AND DATE(o.date_modified) = DATE('" . $this->db->escape($data['filter_date_modified']) . "')";
    }

    if (!empty($data['filter_total'])) {
      $sql .= " AND o.total = '" . (float)$data['filter_total'] . "'";
    }

    $query = $this->db->query($sql);

    return $query->num_rows;
  }
}
