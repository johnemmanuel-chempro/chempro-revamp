<?php
namespace Opencart\Catalog\Controller\Checkout;
/**
 * Class Success
 *
 * @package Opencart\Catalog\Controller\Checkout
 */

class Success extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('checkout/success');
		$data['gtm_purchase'] = [];
		$data['google_customer_reviews'] = null;
		$order_info = [];
		if (isset($this->session->data['order_id'])) {
			$order_id = (int)$this->session->data['order_id'];

			// Checkout log: landing on success page
			try {
				$log = new \Opencart\System\Library\Log('checkout.log');
				$payment_method = '';
				if (isset($this->session->data['payment_method'])) {
					$pm = $this->session->data['payment_method'];
					if (is_array($pm)) {
						$payment_method = $pm['code'] ?? ($pm['title'] ?? json_encode($pm));
					} else {
						$payment_method = (string)$pm;
					}
				}
				$log->write(sprintf('order_id=%s | Success Page | payment_method=%s', (int)$order_id, (string)$payment_method));
			} catch (\Throwable $e) {
				// never block checkout on logging failures
			}

			$this->session->data['ggAnalytics_order_id'] = $this->session->data['order_id'];
			$this->session->data['invoice_order_id'] = $this->session->data['order_id'];

			// GTM Data Layer - purchase (GA4)
			$this->load->model('checkout/order');
			$order_info = $this->model_checkout_order->getOrder($order_id);
			if ($order_info) {
				// Auto-generate invoice_no if not already set
				$this->model_checkout_order->createInvoiceNo($order_id);

				$coupon_code = '';
				$coupon_discount = 0.0;
				$coupon_product_ids = [];
				$eligible_subtotal = 0.0;

				try {
					foreach ($order_info['totals'] ?? [] as $total_row) {
						if (($total_row['code'] ?? '') !== 'coupon') {
							continue;
						}

						$coupon_discount = abs((float)$total_row['value']);

						if (preg_match('/\(([^)]+)\)\s*$/', (string)$total_row['title'], $coupon_match)) {
							$coupon_code = trim($coupon_match[1]);
						} elseif (!empty($this->session->data['coupon'])) {
							$coupon_code = (string)$this->session->data['coupon'];
						}

						break;
					}

					// Item-level coupons: empty product list = whole-order coupon.
					// Use getCouponByCode (not getCoupon) — cart is usually empty on success.
					if ($coupon_code !== '') {
						$this->load->model('marketing/coupon');
						$coupon_row = $this->model_marketing_coupon->getCouponByCode($coupon_code);

						if ($coupon_row) {
							$coupon_product_ids = array_map('intval', $this->model_marketing_coupon->getProducts((int)$coupon_row['coupon_id']));
						}
					}

					foreach ($order_info['products'] as $product) {
						$line_total = (float)$product['price'] * (int)$product['quantity'];

						if ($line_total <= 0) {
							continue;
						}

						if ($coupon_product_ids && !in_array((int)$product['product_id'], $coupon_product_ids, true)) {
							continue;
						}

						$eligible_subtotal += $line_total;
					}
				} catch (\Throwable $e) {
					// Coupon enrichment failed — fall back to original prices, no discount fields.
					$coupon_code = '';
					$coupon_discount = 0.0;
					$coupon_product_ids = [];
					$eligible_subtotal = 0.0;
				}

				$gtm_items = [];
				$idx = 0;

				foreach ($order_info['products'] as $product) {
					$unit_price = (float)$product['price'];
					$quantity = (int)$product['quantity'];
					$line_total = $unit_price * $quantity;
					$unit_discount = 0.0;
					$item_coupon = '';

					$is_eligible = !$coupon_product_ids || in_array((int)$product['product_id'], $coupon_product_ids, true);

					if ($coupon_discount > 0 && $is_eligible && $eligible_subtotal > 0 && $quantity > 0) {
						$line_discount = $coupon_discount * ($line_total / $eligible_subtotal);
						$unit_discount = $line_discount / $quantity;
						$unit_price = max(0, $unit_price - $unit_discount);
						$item_coupon = $coupon_code;
					}

					$item = [
						'item_id'       => (string)$product['product_id'],
						'item_name'     => $product['name'],
						'item_brand'    => $product['manufacturer_name'] ?? '',
						'item_category' => '',
						'price'         => round($unit_price, 2),
						'quantity'      => $quantity,
						'index'         => $idx++,
					];

					if ($unit_discount > 0) {
						$item['discount'] = round($unit_discount, 2);
					}

					if ($item_coupon !== '') {
						$item['coupon'] = $item_coupon;
					}

					$gtm_items[] = $item;
				}

				$email_address = '';

				if ($this->customer->isLogged()) {
					$email_address = $this->customer->getEmail();
				} elseif (!empty($order_info['email'])) {
					$email_address = $order_info['email'];
				}

				$ecommerce = [
					'transaction_id' => (string)$order_id,
					'value'          => round((float)$order_info['total'], 2),
					'currency'       => $order_info['currency_code'],
					'items'          => $gtm_items,
				];

				if ($coupon_code !== '') {
					$ecommerce['coupon'] = $coupon_code;
				}

				if ($coupon_discount > 0) {
					$ecommerce['discount'] = round($coupon_discount, 2);
				}

				$data['gtm_purchase'] = [
					'event'         => 'purchase',
					'email_address' => $email_address,
					'ecommerce'     => $ecommerce,
				];

				// Google Customer Reviews — survey opt-in (Merchant Center)
				$delivery_country = (string)($order_info['shipping_iso_code_2'] ?: $order_info['payment_iso_code_2'] ?: '');
				$estimated_delivery = date('Y-m-d', strtotime('+7 days'));

				$this->load->model('catalog/product');
				$gcr_products = [];

				foreach ($order_info['products'] as $line) {
					$pid = (int)($line['product_id'] ?? 0);

					if ($pid < 1) {
						continue;
					}

					$gtin = trim($this->model_catalog_product->getProductEan($pid));

					if ($gtin === '') {
						$pd = $this->model_catalog_product->getspecialProduct($pid);

						if ($pd) {
							foreach (['ean', 'upc', 'isbn'] as $code_field) {
								if (!empty($pd[$code_field])) {
									$gtin = trim((string)$pd[$code_field]);
									break;
								}
							}
						}
					}

					if ($gtin !== '') {
						$gcr_products[] = ['gtin' => preg_replace('/\s+/', '', $gtin)];
					}
				}

				$gcr_payload = [
					'merchant_id'               => 116831843,
					'order_id'                  => (string)$order_id,
					'email'                     => $email_address,
					'delivery_country'          => $delivery_country,
					'estimated_delivery_date'   => $estimated_delivery,
				];

				if ($gcr_products) {
					$gcr_payload['products'] = $gcr_products;
				}

				if ($gcr_payload['email'] !== '' && $gcr_payload['delivery_country'] !== '') {
					$host = strtolower((string)($this->request->server['HTTP_HOST'] ?? ''));
					$is_local_host = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
					$is_private_host = (bool)preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $host);

					// Avoid loading Google opt-in on local/private hosts where Google returns 404.
					if (!$is_local_host && !$is_private_host) {
						$data['google_customer_reviews'] = $gcr_payload;
					}
				}
			}
			if ($this->session->getId()) {
				$cart_query = $this->db->query("SELECT * FROM `". DB_PREFIX ."cart` WHERE session_id = '" . $this->session->getId() . "' AND ap_file != ''");
				if ($cart_query->num_rows) {
					foreach($cart_query->rows as $carts){
						$ap_image = $this->db->query("SELECT * FROM `". DB_PREFIX ."upload` WHERE code ='". $carts['ap_file'] ."'");
						$file_path = DIR_UPLOAD . $ap_image->row['filename'];
						if (file_exists($file_path)) {
							unlink($file_path);
						}
						$this->db->query("DELETE FROM `". DB_PREFIX ."upload` WHERE name = '". $ap_image->row['filename'] . "'");
						
						unset($this->session->data['ap_product_id']);
					}
				}	
			}

			$this->cart->clear();

			unset($this->session->data['order_id']);
			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			unset($this->session->data['comment']);
			unset($this->session->data['agree']);
			unset($this->session->data['coupon']);
			unset($this->session->data['reward']);
		} else {
			// Success URL hit without order in session — common after session/cookie loss on payment return
			try {
				$log = new \Opencart\System\Library\Log('checkout.log');
				$log->write('Success Page | no order_id in session — checkout completion log skipped (check cookie domain, HTTP vs HTTPS config_url, payment redirect)');
			} catch (\Throwable $e) {
			}
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_basket'),
			'href' => $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_checkout'),
			'href' => $this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_success'),
			'href' => $this->url->link('checkout/success', 'language=' . $this->config->get('config_language'))
		];

		if ($this->customer->isLogged()) {
			$data['text_message'] = sprintf($this->language->get('text_customer'), $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('account/download', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('information/contact', 'language=' . $this->config->get('config_language')));
		} else {
			$data['text_message'] = sprintf($this->language->get('text_guest'), $this->url->link('information/contact', 'language=' . $this->config->get('config_language')));
		}

		$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));
		$data['view_invoice'] = $this->url->link('account/order.viewInvoice', 'language=' . $this->config->get('config_language'));
		$data['email'] = '';
		if(isset($this->session->data['invoice_order_id'])) {
			$data['invoice_order_id'] = $this->session->data['invoice_order_id'];
			if($this->customer->isLogged()) {
				$data['customer_name'] = $this->session->data['customer']['firstname'];
				$data['email'] = $this->customer->getEmail();
			} else {
				$data['customer_name'] = '';
				if (empty($order_info) && $data['invoice_order_id']) {
					$this->load->model('checkout/order');
					$order_info = $this->model_checkout_order->getOrder((int)$data['invoice_order_id']) ?: [];
				}
				if (!empty($order_info['email'])) {
					$data['email'] = $order_info['email'];
				}
			}
		} else {
			$data['invoice_order_id'] = '';
			$data['customer_name'] = '';
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');
		$data['is_checkout_page'] = true;
		$customer_token = isset($this->session->data['customer_token']) ? $this->session->data['customer_token'] : '';
		$data['view_invoice'] = $this->url->link('account/order.printInvoice', 'customer_token=' . $customer_token . '&language=' . $this->config->get('config_language'));

		$this->response->setOutput($this->load->view('common/success', $data));
	}
}
