<?php
namespace Opencart\Catalog\Model\Extension\Opencart\Total;
/**
 * Class Reward
 *
 * Can be called from $this->load->model('extension/opencart/total/reward');
 *
 * @package Opencart\Catalog\Model\Extension\Opencart\Total
 */
class Reward extends \Opencart\System\Engine\Model {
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
		if (isset($this->session->data['reward'])) {
			$this->load->language('extension/opencart/total/reward', 'reward');

			$points = $this->customer->getRewardPoints();

			if ($this->session->data['reward'] <= $points && $this->session->data['reward'] > 0) {
				$discount_total = 0;

				$points_total = 0;

				foreach ($this->cart->getProducts() as $product) {
					if ($product['points']) {
						$points_total += $product['points'];
					}
				}

				$points = min($points, $points_total);

				foreach ($this->cart->getProducts() as $product) {
					$discount = 0;

					if ($product['points']) {
						$discount = $product['total'] * ($this->session->data['reward'] / $points_total);

						if ($product['tax_class_id']) {
							$tax_rates = $this->tax->getRates($product['total'] - ($product['total'] - $discount), $product['tax_class_id']);

							foreach ($tax_rates as $tax_rate) {
								if ($tax_rate['type'] == 'P') {
									$taxes[$tax_rate['tax_rate_id']] -= $tax_rate['amount'];
								}
							}
						}
					}

					$discount_total += $discount;
				}

				$totals[] = [
					'extension'  => 'opencart',
					'code'       => 'reward',
					'title'      => sprintf($this->language->get('reward_text_reward'), -$this->session->data['reward']),
					'value'      => -$discount_total,
					'sort_order' => (int)$this->config->get('total_reward_sort_order')
				];

				$total -= $discount_total;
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
		$points = $this->getRewardPointsFromOrderTotal($order_total);

		if ($points === 0) {
			return 0;
		}

		if ($this->isRewardRedeemedForOrder((int)$order_info['order_id'])) {
			return 0;
		}

		if ($this->getConfirmError($order_info, $order_total) !== '') {
			return (int)$this->config->get('config_fraud_status_id');
		}

		$this->load->language('extension/opencart/total/reward');
		$this->load->model('account/reward');

		$this->model_account_reward->addReward($order_info['customer_id'], $order_info['order_id'], sprintf($this->language->get('text_order_id'), (int)$order_info['order_id']), $points);

		return 0;
	}

	/**
	 * Return a descriptive error when reward redemption would fail during order completion.
	 *
	 * @param array<string, mixed> $order_info
	 * @param array<string, mixed> $order_total
	 *
	 * @return string Empty string when reward redemption is allowed.
	 */
	public function getConfirmError(array $order_info, array $order_total): string {
		$points = $this->getRewardPointsFromOrderTotal($order_total);

		if ($points === 0) {
			return '';
		}

		if ($this->isRewardRedeemedForOrder((int)$order_info['order_id'])) {
			return '';
		}

		$this->load->language('extension/opencart/total/reward', 'reward');
		$this->load->model('account/reward');

		$points_required = abs($points);

		if (!$order_info['customer_id'] || $this->model_account_reward->getRewardTotal($order_info['customer_id']) < $points_required) {
			return sprintf($this->language->get('reward_error_confirm_insufficient'), $points_required);
		}

		return '';
	}

	/**
	 * Order totals store reward points as a negative value inside parentheses, e.g. "Reward Points (-100)".
	 *
	 * @param array<string, mixed> $order_total
	 */
	private function getRewardPointsFromOrderTotal(array $order_total): int {
		$start = strpos($order_total['title'], '(');
		$end = strrpos($order_total['title'], ')');

		if ($start === false || $end === false) {
			return 0;
		}

		return (int)substr($order_total['title'], $start + 1, $end - ($start + 1));
	}

	private function isRewardRedeemedForOrder(int $order_id): bool {
		if ($order_id < 1) {
			return false;
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "customer_reward` WHERE `order_id` = '" . (int)$order_id . "' AND `points` < 0");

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
		$this->load->model('account/reward');

		$this->model_account_reward->deleteRewardByOrderId($order_info['order_id']);
	}
}
