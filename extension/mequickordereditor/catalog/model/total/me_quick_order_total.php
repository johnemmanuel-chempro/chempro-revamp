<?php
class ModelExtensionTotalMequickordertotal extends Model {
	public function getTotal($total) {
		
		if (isset($this->session->data['api_id']) && !empty($this->session->data['api_id'])) {
			if(isset($this->session->data['me_custom_total'])){
				$i = 0;
				foreach($this->session->data['me_custom_total'] as $key=> $custom_total){
					if($custom_total['dtype']){
						if($custom_total['dtype'] == 'F'){
							$discount = $custom_total['amt'];
						}elseif($custom_total['dtype'] == 'P'){
							$discount = $total['total'] / 100 * $custom_total['amt'];
						}
					}

					$minus_sign = '';
					if($custom_total['type']){
						$minus_sign = '-';
					}
					
					$total['totals'][] = array(
						'code'       => 'me_quick_order_total',
						'title'      => $custom_total['title'],
						'value'      => $minus_sign.$discount,
						'sort_order' => ($this->config->get('total_me_quick_order_total_sort_order') ? $this->config->get('total_me_quick_order_total_sort_order') : 0) + $i
					);
					
					if($custom_total['type']){
						if ($discount > $total['total']) {
							$discount = $total['total'];
						}
						$total['total'] -= $discount;
						/* Code changed on 20-11-2022 start */
						if ($custom_total['tax_class_id']) {
							$tax_rates = $this->tax->getRates($discount, $custom_total['tax_class_id']);

							foreach ($tax_rates as $tax_rate) {
								if (!isset($total['taxes'][$tax_rate['tax_rate_id']])) {
									$total['taxes'][$tax_rate['tax_rate_id']] = 0;
									$total['taxes'][$tax_rate['tax_rate_id']] -= $tax_rate['amount'];
								} else {
									$total['taxes'][$tax_rate['tax_rate_id']] -= $tax_rate['amount'];
								}
							}
						}
						/* Code changed on 20-11-2022 end */
					}else{
						$total['total'] += $discount;
						/* Code changed on 20-11-2022 start */
						if ($custom_total['tax_class_id']) {
							$tax_rates = $this->tax->getRates($discount, $custom_total['tax_class_id']);

							foreach ($tax_rates as $tax_rate) {
								if (!isset($total['taxes'][$tax_rate['tax_rate_id']])) {
									$total['taxes'][$tax_rate['tax_rate_id']] = 0;
									$total['taxes'][$tax_rate['tax_rate_id']] += $tax_rate['amount'];
								} else {
									$total['taxes'][$tax_rate['tax_rate_id']] += $tax_rate['amount'];
								}
							}
						}
						/* Code changed on 20-11-2022 end */
					}
					$i++;
				}
			}
		}
	}
}
