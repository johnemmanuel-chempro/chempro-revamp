<?php
namespace Opencart\Catalog\Controller\Extension\Mequickordereditor;
class Mepayorder extends \Opencart\System\Engine\Controller {

	public function index() {
		$this->load->model('checkout/order');
		$this->load->model('account/order');
		$this->load->language('extension/mequickordereditor/mepayorder');
		$this->load->model('extension/mequickordereditor/me_quick_order');
		$data['base'] = HTTP_SERVER;

		$data['title'] = $this->language->get('text_order');

		$data['direction'] = $this->language->get('direction');
		$data['lang'] = $this->language->get('code');
		
		if (is_file(DIR_IMAGE . $this->config->get('config_logo'))) {
			$data['logo'] = $this->config->get('config_url') . 'image/' . $this->config->get('config_logo');
		} else {
			$data['logo'] = '';
		}

		$data['heading_title'] = $this->language->get('text_order');

		if (isset($this->request->get['code'])) {
			$code = base64_decode($this->request->get['code']);
			
			$checklink = $this->model_extension_mequickordereditor_me_quick_order->getPaymentLink($code);

			if ($checklink) {
				$order_id = $checklink['order_id'];
				$order_info = $this->model_checkout_order->getOrder($order_id);

				if ($order_info) {
					$this->document->setTitle($this->language->get('text_order'));

					$data['breadcrumbs'] = array();

					$data['breadcrumbs'][] = array(
						'text' => $this->language->get('text_home'),
						'href' => $this->url->link('common/home')
					);

					$data['breadcrumbs'][] = array(
						'text' => $this->language->get('text_order'),
						'href' => $this->url->link('extension/mepayorder', 'code=' . $checklink['code'], true)
					);

					if ($order_info['invoice_no']) {
						$data['invoice_no'] = $order_info['invoice_prefix'] . $order_info['invoice_no'];
					} else {
						$data['invoice_no'] = '';
					}

					$data['order_id'] = (int)$order_id;
					$data['date_added'] = date($this->language->get('date_format_short'), strtotime($order_info['date_added']));
					$data['order_status'] = $order_info['order_status'];

					if (isset($order_info['payment_address_format']) && $order_info['payment_address_format'] != "") {
						$format = $order_info['payment_address_format'];
					} else {
						$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
					}

					$find = array(
						'{firstname}',
						'{lastname}',
						'{company}',
						'{address_1}',
						'{address_2}',
						'{city}',
						'{postcode}',
						'{zone}',
						'{zone_code}',
						'{country}'
					);

					$replace = array(
						'firstname' => $order_info['payment_firstname'],
						'lastname'  => $order_info['payment_lastname'],
						'company'   => $order_info['payment_company'],
						'address_1' => $order_info['payment_address_1'],
						'address_2' => $order_info['payment_address_2'],
						'city'      => $order_info['payment_city'],
						'postcode'  => $order_info['payment_postcode'],
						'zone'      => $order_info['payment_zone'],
						'zone_code' => $order_info['payment_zone_code'],
						'country'   => $order_info['payment_country']
					);

					$data['payment_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

					if (is_array($order_info['payment_method'])) {
						$data['payment_method'] = $order_info['payment_method']['name'];
					} else {
						$data['payment_method'] = $order_info['payment_method'];
					}

					if (isset($order_info['shipping_address_format']) && $order_info['shipping_address_format'] != "") {
						$format = $order_info['shipping_address_format'];
					} else {
						$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
					}

					$find = array(
						'{firstname}',
						'{lastname}',
						'{company}',
						'{address_1}',
						'{address_2}',
						'{city}',
						'{postcode}',
						'{zone}',
						'{zone_code}',
						'{country}'
					);

					$replace = array(
						'firstname' => $order_info['shipping_firstname'],
						'lastname'  => $order_info['shipping_lastname'],
						'company'   => $order_info['shipping_company'],
						'address_1' => $order_info['shipping_address_1'],
						'address_2' => $order_info['shipping_address_2'],
						'city'      => $order_info['shipping_city'],
						'postcode'  => $order_info['shipping_postcode'],
						'zone'      => $order_info['shipping_zone'],
						'zone_code' => $order_info['shipping_zone_code'],
						'country'   => $order_info['shipping_country']
					);

					$data['shipping_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

					if (is_array($order_info['shipping_method'])) {
						$data['shipping_method'] = $order_info['shipping_method']['name'];
					} else {
						$data['shipping_method'] = $order_info['shipping_method'];
					}

					$this->load->model('catalog/product');
					$this->load->model('tool/upload');

					// Products
					$data['products'] = array();

					$products = $this->model_account_order->getProducts($order_id);

					foreach ($products as $product) {
						$option_data = array();

						$options = $this->model_account_order->getOptions($order_id, $product['order_product_id']);

						foreach ($options as $option) {
							if ($option['type'] != 'file') {
								$value = $option['value'];
							} else {
								$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

								if ($upload_info) {
									$value = $upload_info['name'];
								} else {
									$value = '';
								}
							}

							$option_data[] = array(
								'name'  => $option['name'],
								'value' => (oc_strlen($value) > 20 ? oc_substr($value, 0, 20) . '..' : $value)
							);
						}

						$product_info = $this->model_catalog_product->getProduct($product['product_id']);

						if ($product_info) {
							$reorder = $this->url->link('account/order/reorder', 'order_id=' . $order_id . '&order_product_id=' . $product['order_product_id'], true);
						} else {
							$reorder = '';
						}

						$data['products'][] = array(
							'name'     => $product['name'],
							'model'    => $product['model'],
							'option'   => $option_data,
							'quantity' => $product['quantity'],
							'price'    => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
							'total'    => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value']),
							'reorder'  => $reorder,
							'return'   => $this->url->link('account/return/add', 'order_id=' . $order_info['order_id'] . '&product_id=' . $product['product_id'], true)
						);
					}

					// Voucher
					$data['vouchers'] = array();

					// $vouchers = $this->model_account_order->getVouchers($order_id);

					// foreach ($vouchers as $voucher) {
					// 	$data['vouchers'][] = array(
					// 		'description' => $voucher['description'],
					// 		'amount'      => $this->currency->format($voucher['amount'], $order_info['currency_code'], $order_info['currency_value'])
					// 	);
					// }

					// Totals
					$data['totals'] = array();

					$totals = $this->model_account_order->getTotals($order_id);

					foreach ($totals as $total) {
						$data['totals'][] = array(
							'title' => $total['title'],
							'text'  => $this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value']),
						);
					}

					$data['comment'] = nl2br($order_info['comment']);

					// History
					$data['histories'] = array();

					$results = $this->model_account_order->getHistories($order_id);

					foreach ($results as $result) {
						$data['histories'][] = array(
							'date_added' => date($this->language->get('date_format_short'), strtotime($result['date_added'])),
							'status'     => $result['status'],
							'comment'    => $result['notify'] ? nl2br($result['comment']) : ''
						);
					}

					$data['continue'] = $this->url->link('account/order', '', true);
				
					$this->session->data['payment_link_order_id'] = (int)$order_id;
					$this->session->data['order_id'] = (int)$order_id;
					if (is_array($order_info['payment_method'])) {
						$this->session->data['payment_method'] = $order_info['payment_method'];
						$data['payment_code'] = $order_info['payment_method']['code'];
					} else {
						$this->session->data['payment_method']['code'] = $order_info['payment_code'];
						$data['payment_code'] = $order_info['payment_code'];
					}

					$payment_code = $this->session->data['payment_method']['code'];

					// Store payment link code for PayPal cancel URL (return to this page when user cancels on PayPal)
					if (isset($this->request->get['code'])) {
						$this->session->data['payment_link_code'] = $this->request->get['code'];
					}

					$pos = strpos($payment_code, '.');

					if ($pos !== false) {
						$code = oc_substr($payment_code, 0, $pos);
					} else {
						$code = $payment_code;
					}

					$this->load->model('setting/extension');
					$extension_info = $this->model_setting_extension->getExtensionByCode('payment', $code);

					// For PayPal on payment link page: add script with page_code=checkout so PayPal JS works (getData/createOrder use session order)
					$data['paypal_script_url'] = '';
					$data['paypal_css_url'] = '';
					if ($code === 'paypal' && $this->config->get('payment_paypal_status')) {
						$separator = (version_compare(VERSION, '4.0.2.0', '>=')) ? '.' : '|';
						$params = ['page_code' => 'checkout', 'separator' => $separator];
						$data['paypal_script_url'] = $data['base'] . 'extension/paypal/catalog/view/javascript/paypal.js?' . http_build_query($params);
						$data['paypal_css_url'] = $data['base'] . 'extension/paypal/catalog/view/stylesheet/paypal.css';
					}

					if ($extension_info) {
						$data['payment'] = $this->load->controller('extension/' . $extension_info['extension'] . '/payment/' . $extension_info['code']);
					} else {
						$data['payment'] = '';
					}
					
					$this->response->setOutput($this->load->view('extension/mequickordereditor/mepayorder', $data));
				} else {
					return new Action('error/not_found');
				}
			}else {
				return new Action('error/not_found');
			}
		}else {
			return new Action('error/not_found');
		}
	}

	public function confirm() {
		$json = array();
		$code = $this->request->get['code'];
		if (strpos($code, 'custom_me_payment') !== false && isset($this->session->data['payment_method']['code']) && $this->session->data['payment_method']['code'] == $code) {
			$this->load->model('checkout/order');

			$this->model_checkout_order->addHistory($this->session->data['order_id'], $this->config->get('payment_cod_order_status_id'));
		
			$json['redirect'] = $this->url->link('checkout/success');
		}
		
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));		
	}
}
