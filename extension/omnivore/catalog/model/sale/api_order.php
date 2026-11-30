<?php
namespace Opencart\Catalog\Model\Extension\Omnivore\Sale;

if (!class_exists(\Opencart\Admin\Model\Extension\Omnivore\Sale\ApiOrder::class, false)) {
	require_once DIR_EXTENSION . 'omnivore/admin/model/sale/api_order.php';
}

/**
 * Catalog entry point for Omnivore order cache writes (e.g. inbound webhook).
 * Delegates to the admin model implementation.
 */
class ApiOrder extends \Opencart\Admin\Model\Extension\Omnivore\Sale\ApiOrder {
}
