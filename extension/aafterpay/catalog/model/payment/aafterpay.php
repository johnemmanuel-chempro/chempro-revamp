<?php



namespace Opencart\Catalog\Model\Extension\Aafterpay\Payment;

class Aafterpay extends \Opencart\System\Engine\Model {
    public function getMethods(array $address = []): array {
		$this->load->language('extension/aafterpay/payment/aafterpay');

		if ($this->config->get('payment_aafterpay_status')) {
			
			if (!$this->config->get('payment_aafterpay_standard_geo_zone_id')) {
				$status = true;
			}else {
				$status = false;
			}
		} else {
			$status = false;
		}

		$method_data = array();

		if ($status) {
			$option_data['aafterpay'] = [
				'code' => 'aafterpay.aafterpay',
				'name' =>$this->language->get('text_title')
			];

			$method_data = [
				'code'       => 'aafterpay',
				'name'       => $this->language->get('text_title'),
				'option'     => $option_data,
				'sort_order' => $this->config->get('payment_aafterpay_sort_order')
			];
		}
       
		return $method_data;
	}
}