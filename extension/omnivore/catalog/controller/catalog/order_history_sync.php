<?php
namespace Opencart\Catalog\Controller\Extension\Omnivore\Catalog;
/**
 * Fires on catalog/model/checkout/order.addHistory/after when auto-push is enabled.
 */
class OrderHistorySync extends \Opencart\System\Engine\Controller {
	/**
	 * @param string            $route
	 * @param array<int, mixed> $model_args Arguments passed to ModelCheckoutOrder::addHistory
	 * @param mixed             $output
	 *
	 * @return void
	 */
	public function index(string &$route, array &$model_args, &$output): void {
		if (!isset($model_args[0], $model_args[1])) {
			return;
		}

		$this->load->model('extension/omnivore/sale/omnivore_order_push');

		$this->model_extension_omnivore_sale_omnivore_order_push->pushFromOpenCartHistory(
			(int)$model_args[0],
			(int)$model_args[1]
		);
	}
}
