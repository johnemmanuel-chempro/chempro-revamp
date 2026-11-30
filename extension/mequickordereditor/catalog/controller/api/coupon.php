<?php
namespace Opencart\Catalog\Controller\Extension\Mequickordereditor\Api;
/**
 * Class Coupon
 *
 * @package Opencart\Catalog\Controller\Api\Sale
 */
class Coupon extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$this->load->language('api/sale/coupon');
		$this->load->language('extension/opencart/api/coupon');

		$json = [];

		if (isset($this->request->post['coupon'])) {
			$coupon = (string)$this->request->post['coupon'];
		} else {
			$coupon = '';
		}

		if (empty($this->request->post['coupon'])) {
			$json['error'] = $this->language->get('error_coupon');
		}

		if ($coupon) {
			$this->load->model('marketing/coupon');
			$this->load->model('extension/mequickordereditor/me_quick_order');

			$coupon_info = $this->model_extension_mequickordereditor_me_quick_order->getCoupon($coupon);

			if (!$coupon_info) {
				$json['error'] = $this->language->get('error_coupon');
			}
		}

		if (!$json) {
			if ($coupon) {
				$json['success'] = $this->language->get('text_success');

				$this->session->data['coupon'] = $coupon;
			} else {
				$json['success'] = $this->language->get('text_remove');

				unset($this->session->data['coupon']);
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
