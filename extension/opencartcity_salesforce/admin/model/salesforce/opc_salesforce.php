<?php
namespace Opencart\Admin\Model\Extension\OpencartcitySalesforce\Salesforce;
class OpcSalesforce extends \Opencart\System\Engine\Model {
  public function createTable() {
    $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "salesforce_customer (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `oc_customer_id` int(11) NOT NULL,
      `salesforce_customer_id` varchar(100) NOT NULL,
      `salesforce_contract_id` varchar(100) NOT NULL DEFAULT '',
      PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

    $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "salesforce_product (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `oc_product_id` int(11) NOT NULL,
      `salesforce_product_id` varchar(100) NOT NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

    $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "salesforce_order (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `oc_order_id` int(11) NOT NULL,
      `salesforce_order_id` varchar(100) NOT NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

    $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "salesforce_sfmc_journey (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `oc_order_id` int(11) NOT NULL,
      `date_triggered` datetime NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `oc_order_id` (`oc_order_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

    $this->upgradeTable();
  }

  public function upgradeTable(): void {
    $query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "salesforce_customer` LIKE 'salesforce_contract_id'");

    if (!$query->num_rows) {
      $this->db->query("ALTER TABLE `" . DB_PREFIX . "salesforce_customer` ADD `salesforce_contract_id` varchar(100) NOT NULL DEFAULT '' AFTER `salesforce_customer_id`");
    }

    $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "salesforce_sfmc_journey (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `oc_order_id` int(11) NOT NULL,
      `date_triggered` datetime NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `oc_order_id` (`oc_order_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
  }

  public function dropTable() {
    $this->db->query("DROP TABLE IF EXISTS " . DB_PREFIX . "salesforce_customer");
    $this->db->query("DROP TABLE IF EXISTS " . DB_PREFIX . "salesforce_product");
    $this->db->query("DROP TABLE IF EXISTS " . DB_PREFIX . "salesforce_order");
    $this->db->query("DROP TABLE IF EXISTS " . DB_PREFIX . "salesforce_sfmc_journey");
  }
}
