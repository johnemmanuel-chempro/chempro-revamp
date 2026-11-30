<?php
namespace Opencart\Catalog\Model\Extension\Opencart\Total;
/**
 * Class Coupon
 *
 * Can be called from $this->load->model('extension/opencart/total/coupon');
 *
 * @package Opencart\Catalog\Model\Extension\Opencart\Total
 */
class Coupon extends \Opencart\System\Engine\Model {
	/**
	 * Get Total
	 *
	 * @param array<int, array<string, mixed>> $totals
	 * @param array<int, float>                $taxes
	 * @param float                            $total
	 *
	 * @return void
	 */
	public function getTotal(array &$totals, array &$taxes, float &$total): void {
		if (isset($this->session->data['coupon'])) {
			$this->load->language('extension/opencart/total/coupon', 'coupon');

			$this->load->model('marketing/coupon');

			$coupon_info = $this->model_marketing_coupon->getCoupon($this->session->data['coupon']);

			if ($coupon_info) {
				$discount_total = 0;

				$products = $this->cart->getProducts();

				if (!$coupon_info['product']) {
					$sub_total = $this->cart->getTotal();
				} else {
					$sub_total = 0;

					foreach ($products as $product) {
						if (in_array($product['product_id'], $coupon_info['product'])) {
							$sub_total += $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')) * $product['quantity'];
						}
					}
				}
				
				if(isset($this->session->data['shipping_method']['cost'])){
					$sub_total = $sub_total + $this->session->data['shipping_method']['cost'];
				}

				if ($coupon_info['type'] == 'F') {
					$coupon_info['discount'] = min($coupon_info['discount'], $sub_total);
				}

				foreach ($products as $product) {
					$discount = 0;
					if($product['medcan'] == 0){
						if (!$coupon_info['product']) {
							$status = true;
						} else {
							$status = in_array($product['product_id'], $coupon_info['product']);
						}

						if ($status) {
							$line_total = $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')) * $product['quantity'];

							if ($coupon_info['type'] == 'F' && $sub_total) {
								// Quick Order Editor - prevent divide by zero
								if($sub_total < 1){
									$sub_total = 1;
								}
								$discount = $coupon_info['discount'] * ($line_total / $sub_total);
							} elseif ($coupon_info['type'] == 'P') {
								$discount = $line_total / 100 * $coupon_info['discount'];
							}
						}
					}	
					$discount_total += $discount;
				}

				

				if ($coupon_info['shipping'] && isset($this->session->data['shipping_method']['cost'])) {
					$discount_total += $this->session->data['shipping_method']['cost'];
				}

				$discount_total = bcdiv($discount_total, '1', 2);

				
				// Cap discount at the GST-inclusive eligible order value (sub-total + GST + shipping).
				if ($discount_total > $sub_total) {
					$discount_total = $sub_total;
				}

				if ($discount_total > 0) {
					$coupon_sort_order = (int)$this->config->get('total_coupon_sort_order');
					$tax_sort_order = (int)$this->config->get('total_tax_sort_order');

					// Show coupon after GST; discount is taken from the order total, not the taxable base.
					if ($tax_sort_order && $coupon_sort_order <= $tax_sort_order) {
						$coupon_sort_order = $tax_sort_order + 1;
					}

					$totals[] = [
						'extension'  => 'opencart',
						'code'       => 'coupon',
						'title'      => sprintf($this->language->get('coupon_text_coupon'), $this->session->data['coupon']),
						'value'      => -$discount_total,
						'sort_order' => $coupon_sort_order
					];

					$total -= $discount_total;
				}
			}
		}
	}

	/**
	 * Confirm
	 *
	 * @param array<string, mixed> $order_info
	 * @param array<string, mixed> $order_total
	 *
	 * @return int
	 */
	public function confirm(array $order_info, array $order_total): int {
		$code = $this->getCouponCodeFromOrderTotal($order_total);

		if ($code === '') {
			return 0;
		}

		if ($this->isCouponRedeemedForOrder((int)$order_info['order_id'], $code)) {
			return 0;
		}

		if ($this->getConfirmError($order_info, $order_total) !== '') {
			return (int)$this->config->get('config_fraud_status_id');
		}

		$this->load->model('marketing/coupon');

		$coupon_info = $this->model_marketing_coupon->getCouponByCode($code);

		$this->model_marketing_coupon->addHistory($coupon_info['coupon_id'], $order_info['order_id'], $order_info['customer_id'], $order_total['value']);

		return 0;
	}

	/**
	 * Return a descriptive error when coupon redemption would fail during order completion.
	 *
	 * @param array<string, mixed> $order_info
	 * @param array<string, mixed> $order_total
	 *
	 * @return string Empty string when coupon redemption is allowed.
	 */
	public function getConfirmError(array $order_info, array $order_total): string {
		$code = $this->getCouponCodeFromOrderTotal($order_total);

		if ($code === '') {
			return '';
		}

		if ($this->isCouponRedeemedForOrder((int)$order_info['order_id'], $code)) {
			return '';
		}

		$this->load->language('extension/opencart/total/coupon', 'coupon');
		$this->load->model('marketing/coupon');

		$coupon_info = $this->model_marketing_coupon->getCouponByCode($code);

		if (!$coupon_info) {
			return sprintf($this->language->get('coupon_error_confirm_not_found'), $code);
		}

		$coupon_total = $this->model_marketing_coupon->getTotalHistories($coupon_info['coupon_id']);

		if ($coupon_info['uses_total'] > 0 && ($coupon_total >= $coupon_info['uses_total'])) {
			return sprintf(
				$this->language->get('coupon_error_confirm_uses_total'),
				$code,
				$coupon_total,
				(int)$coupon_info['uses_total']
			);
		}

		if ($order_info['customer_id']) {
			$customer_total = $this->model_marketing_coupon->getTotalHistoriesByCustomerId($coupon_info['coupon_id'], $order_info['customer_id']);

			if ($coupon_info['uses_customer'] > 0 && ($customer_total >= $coupon_info['uses_customer'])) {
				return sprintf(
					$this->language->get('coupon_error_confirm_uses_customer'),
					$code,
					$customer_total,
					(int)$coupon_info['uses_customer']
				);
			}
		}

		return '';
	}

	/**
	 * @param array<string, mixed> $order_total
	 */
	private function getCouponCodeFromOrderTotal(array $order_total): string {
		$start = strpos($order_total['title'], '(');
		$end = strrpos($order_total['title'], ')');

		if ($start === false || $end === false) {
			return '';
		}

		return substr($order_total['title'], $start + 1, $end - ($start + 1));
	}

	private function isCouponRedeemedForOrder(int $order_id, string $code): bool {
		if ($order_id < 1 || $code === '') {
			return false;
		}

		$this->load->model('marketing/coupon');

		$coupon_info = $this->model_marketing_coupon->getCouponByCode($code);

		if (!$coupon_info) {
			return false;
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "coupon_history` WHERE `order_id` = '" . (int)$order_id . "' AND `coupon_id` = '" . (int)$coupon_info['coupon_id'] . "'");

		return (int)$query->row['total'] > 0;
	}

	/**
	 * Unconfirm
	 *
	 * @param array<string, mixed> $order_info
	 *
	 * @return void
	 */
	public function unconfirm(array $order_info): void {
		$this->load->model('marketing/coupon');

		$this->model_marketing_coupon->deleteHistoriesByOrderId($order_info['order_id']);
	}
}
