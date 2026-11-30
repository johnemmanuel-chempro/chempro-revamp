<?php
namespace Opencart\Catalog\Controller\Checkout;
/**
 * Class Checkout
 *
 * @package Opencart\Catalog\Controller\Checkout
 */
class Checkout extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		if (!empty($this->session->data['payment_link_order_id']) && isset($this->session->data['order_id']) && (int)$this->session->data['order_id'] === (int)$this->session->data['payment_link_order_id']) {
			unset($this->session->data['order_id']);
		}

		// Validate cart to see if it has products and has stock.
		if (!$this->cart->hasProducts() || (!$this->cart->hasStock() && !$this->config->get('config_stock_checkout')) || !$this->cart->hasMinimum()) {
			$this->response->redirect($this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'), true));
		}

		$this->load->language('checkout/checkout');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_cart'),
			'href' => $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'))
		];

		if (!$this->customer->isLogged()) {
			$data['register'] = $this->load->controller('checkout/register');
		} else {
			$data['register'] = '';
		}

		if ($this->customer->isLogged() && $this->config->get('config_checkout_payment_address')) {
			$data['payment_address'] = $this->load->controller('checkout/payment_address');
		} else {
			$data['payment_address'] = '';
		}

		if ($this->customer->isLogged() && $this->cart->hasShipping()) {
			$data['shipping_address'] = $this->load->controller('checkout/shipping_address');
		} else {
			$data['shipping_address'] = '';
		}

		if ($this->cart->hasShipping()) {
			$data['shipping_method'] = $this->load->controller('checkout/shipping_method');
		} else {
			$data['shipping_method'] = '';
		}

		$data['payment_method'] = $this->load->controller('checkout/payment_method');
		$data['confirm'] = $this->load->controller('checkout/confirm');

		// GTM Data Layer - begin_checkout (GA4)
		$data['gtm_begin_checkout'] = [];
		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			$this->load->model('checkout/cart');
			$products = $this->model_checkout_cart->getProducts();
			$gtm_items = [];
			$idx = 0;
			foreach ($products as $product) {
				$unit_price = $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax'));
				$gtm_items[] = [
					'item_id'       => (string)$product['product_id'],
					'item_name'     => $product['name'],
					'item_brand'    => $product['manufacturer_name'] ?? '',
					'item_category' => '',
					'price'         => round($unit_price, 2),
					'quantity'      => (int)$product['quantity'],
					'index'         => $idx++,
				];
			}

			$totals_arr = [];
			$taxes = $this->cart->getTaxes();
			$cart_total = 0;
			($this->model_checkout_cart->getTotals)($totals_arr, $taxes, $cart_total);

			$email_address = '';

			if ($this->customer->isLogged()) {
				$email_address = $this->customer->getEmail();
			} elseif (!empty($this->session->data['guest']['email'])) {
				$email_address = $this->session->data['guest']['email'];
			}

			$data['gtm_begin_checkout'] = [
				'event'         => 'begin_checkout',
				'email_address' => $email_address,
				'ecommerce'     => [
					'currency' => $this->session->data['currency'],
					'value'    => round($cart_total, 2),
					'items'    => $gtm_items,
				]
			];
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('checkout/checkout', $data));
	}

	public function getCountryId(){
		$this->load->model('localisation/country');
		$country_info = $this->model_localisation_country->getCountryUingCountry($this->request->get['country']);
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($country_info));
	}

	public function getZoneId(){
		$this->load->model('localisation/zone');
		$zone_info = $this->model_localisation_zone->getZoneUingZoneCode($this->request->get['country_id'],$this->request->get['zone']);
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($zone_info));
	}
}
