<?php
namespace Opencart\Catalog\Controller\Account;
/**
 * Class Order
 *
 * @package Opencart\Catalog\Controller\Account
 */
use Opencart\System\Library\Wdflow\WdFlowDoc;


class Order extends \Opencart\System\Engine\Controller {


	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('account/order');

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		if (!$this->load->controller('account/login.validate')) {
			$this->session->data['redirect'] = $this->url->link('account/order', 'language=' . $this->config->get('config_language'));

			$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$url = '';

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_account'),
			'href' => $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . $url)
		];

		$limit = 10;

		$data['orders'] = [];

		// Order
		$this->load->model('account/order');

		// Order Status
		$this->load->model('localisation/order_status');

		$results = $this->model_account_order->getOrders(($page - 1) * $limit, $limit);

		foreach ($results as $result) {
			$order_status_info = $this->model_localisation_order_status->getOrderStatus($result['order_status_id']);

			if ($order_status_info) {
				$order_status = $order_status_info['name'];
			} else {
				$order_status = '';
			}

			$data['orders'][] = [
				'status'        => $order_status,
				'date_added'    => date($this->language->get('date_format_short'), strtotime($result['date_added'])),
				'product_total' => $this->model_account_order->getTotalProductsByOrderId($result['order_id']),
				'total'         => $this->currency->format($result['total'], $result['currency_code'], $result['currency_value']),
				'view'          => $this->url->link('account/order.info', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&order_id=' . $result['order_id']),
				'invoice'       => $this->url->link('account/order.printInvoice', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&order_id=' . $result['order_id']),
				'num_prints'    => (int)($result['num_prints'] ?? 0),
			] + $result;
		}

		$order_total = $this->model_account_order->getTotalOrders();

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($order_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($order_total - $limit)) ? $order_total : ((($page - 1) * $limit) + $limit), $order_total, ceil($order_total / $limit));

		$data['continue'] = $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');
		$data['order_old'] = $this->url->link('account/order_old', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);

		$this->response->setOutput($this->load->view('account/order_list', $data));
	}

	/**
	 * Info
	 *
	 * @return \Opencart\System\Engine\Action|null
	 */
	public function info(): ?\Opencart\System\Engine\Action {
		$this->load->language('account/order');

		if (isset($this->request->get['order_id'])) {
			$order_id = (int)$this->request->get['order_id'];
		} else {
			$order_id = 0;
		}

		if (!$this->load->controller('account/login.validate')) {
			$this->session->data['redirect'] = $this->url->link('account/order', 'language=' . $this->config->get('config_language'));

			$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
		}

		// Order
		$this->load->model('account/order');

		$order_info = $this->model_account_order->getOrder($order_id);

		if ($order_info) {
			$heading_title = sprintf($this->language->get('text_order'), $order_info['order_id']);

			$this->document->setTitle($heading_title);

			$url = '';

			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}

			$data['breadcrumbs'] = [];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
			];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_account'),
				'href' => $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
			];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('heading_title'),
				'href' => $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . $url)
			];

			$data['breadcrumbs'][] = [
				'text' => $heading_title,
				'href' => $this->url->link('account/order.info', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&order_id=' . $order_id . $url)
			];

			if ($order_info['invoice_no']) {
				$data['invoice_no'] = $order_info['invoice_prefix'] . $order_info['invoice_no'];
			} else {
				$data['invoice_no'] = '';
			}

			$data['order_id'] = $order_id;

			// Order Status
			$this->load->model('localisation/order_status');

			$order_status_info = $this->model_localisation_order_status->getOrderStatus($order_info['order_status_id']);

			if ($order_status_info) {
				$data['order_status'] = $order_status_info['name'];
			} else {
				$data['order_status'] = '';
			}

			$data['date_added'] = date($this->language->get('date_format_short'), strtotime($order_info['date_added']));

			// Payment Address
			if ($order_info['payment_address_format']) {
				$format = $order_info['payment_address_format'];
			} else {
				$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
			}

			$find = [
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
			];

			$replace = [
				'firstname' => $order_info['payment_firstname'],
				'lastname'  => $order_info['payment_lastname'],
				'company'   => $order_info['payment_company'],
				'address_1' => $order_info['payment_address_1'],
				'address_2' => $order_info['payment_address_2'],
				'city'      => $order_info['payment_city'],
				'postcode'  => $order_info['payment_postcode'],
				'zone'      => $order_info['payment_zone'],
				'zone_code' => $order_info['payment_zone_code'] ?? '',
				'country'   => $order_info['payment_country']
			];

			$pattern_1 = [
				"\r\n",
				"\r",
				"\n"
			];

			$pattern_2 = [
				"/\\s\\s+/",
				"/\r\r+/",
				"/\n\n+/"
			];

			$data['payment_address'] = str_replace($pattern_1, '<br/>', preg_replace($pattern_2, '<br/>', trim(str_replace($find, $replace, $format))));

			if (isset($order_info['payment_method']['name'])) {
				$data['payment_method'] = $order_info['payment_method']['name'];
			} else {
				$data['payment_method'] = '';
			}

			// Shipping Address
			if ($order_info['shipping_method']) {
				if ($order_info['shipping_address_format']) {
					$format = $order_info['shipping_address_format'];
				} else {
					$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
				}

				$find = [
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
				];

				$replace = [
					'firstname' => $order_info['shipping_firstname'],
					'lastname'  => $order_info['shipping_lastname'],
					'company'   => $order_info['shipping_company'],
					'address_1' => $order_info['shipping_address_1'],
					'address_2' => $order_info['shipping_address_2'],
					'city'      => $order_info['shipping_city'],
					'postcode'  => $order_info['shipping_postcode'],
					'zone'      => $order_info['shipping_zone'],
					'zone_code' => $order_info['shipping_zone_code'] ?? '',
					'country'   => $order_info['shipping_country']
				];

				$data['shipping_address'] = str_replace($pattern_1, '<br/>', preg_replace($pattern_2, '<br/>', trim(str_replace($find, $replace, $format))));

				$data['shipping_method'] = $order_info['shipping_method']['name'];
			} else {
				$data['shipping_address'] = '';
				$data['shipping_method'] = '';
			}

			// Subscription
			$this->load->model('account/subscription');

			// Product
			$this->load->model('catalog/product');

			// Upload
			$this->load->model('tool/upload');

			// Products
			$data['products'] = [];

			$products = $this->model_account_order->getProducts($order_id);

			// Freebie flags for order products (hide return/reorder for freebies)
			$freebie_map = [];
			if ($products) {
				$ids = array_unique(array_column($products, 'product_id'));
				$query = $this->db->query("SELECT product_id, COALESCE(freebie, 0) AS freebie FROM `" . DB_PREFIX . "product` WHERE product_id IN (" . implode(',', array_map('intval', $ids)) . ")");
				foreach ($query->rows as $row) {
					$freebie_map[(int)$row['product_id']] = (int)$row['freebie'];
				}
			}

			foreach ($products as $product) {
				$option_data = [];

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

					$option_data[] = ['value' => (oc_strlen($value) > 20 ? oc_substr($value, 0, 20) . '..' : $value)] + $option;
				}

				$subscription_plan = '';

				$order_subscription_info = $this->model_account_order->getSubscription($order_id, $product['order_product_id']);

				if ($order_subscription_info) {
					if ($order_subscription_info['trial_status']) {
						$trial_price = $this->currency->format($order_subscription_info['trial_price'] + ($this->config->get('config_tax') ? $order_subscription_info['trial_tax'] : 0), $order_info['currency_code'], $order_info['currency_value']);
						$trial_cycle = $order_subscription_info['trial_cycle'];
						$trial_frequency = $this->language->get('text_' . $order_subscription_info['trial_frequency']);
						$trial_duration = $order_subscription_info['trial_duration'];

						$subscription_plan .= sprintf($this->language->get('text_subscription_trial'), $trial_price, $trial_cycle, $trial_frequency, $trial_duration);
					}

					$price = $this->currency->format($order_subscription_info['price'] + ($this->config->get('config_tax') ? $order_subscription_info['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']);
					$cycle = $order_subscription_info['cycle'];
					$frequency = $this->language->get('text_' . $order_subscription_info['frequency']);
					$duration = $order_subscription_info['duration'];

					if ($order_subscription_info['duration']) {
						$subscription_plan .= sprintf($this->language->get('text_subscription_duration'), $price, $cycle, $frequency, $duration);
					} else {
						$subscription_plan .= sprintf($this->language->get('text_subscription_cancel'), $price, $cycle, $frequency);
					}

					$subscription_plan_id = $order_subscription_info['subscription_plan_id'];
				} else {
					$subscription_plan_id = 0;
				}

				$subscription_info = $this->model_account_subscription->getProductByOrderProductId($order_id, $product['order_product_id']);

				if ($subscription_info) {
					$subscription = $this->url->link('account/subscription.info', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&subscription_id=' . $subscription_info['subscription_id']);
				} else {
					$subscription = '';
				}

				$data['products'][] = [
					'option'               => $option_data,
					'subscription_plan_id' => $subscription_plan_id,
					'subscription_plan'    => $subscription_plan,
					'subscription'         => $subscription,
					'price'                => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
					'total'                => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value']),
					'view'                 => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product['product_id']),
					'return'               => $this->url->link('account/returns.add', 'language=' . $this->config->get('config_language') . '&order_id=' . $order_info['order_id'] . '&return_product_id=' . $product['product_id']),
					'freebie'              => $freebie_map[(int)$product['product_id']] ?? 0
				] + $product;
			}

			// Totals
			$data['totals'] = [];

			$totals = $this->model_account_order->getTotals($order_id);

			foreach ($totals as $total) {
				$data['totals'][] = ['text' => $this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value'])] + $total;
			}

			$data['comment'] = nl2br($order_info['comment']);

			// History
			$data['history'] = $this->getHistory();

			$data['continue'] = $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);

			$data['column_left'] = $this->load->controller('common/column_left');
			$data['column_right'] = $this->load->controller('common/column_right');
			$data['content_top'] = $this->load->controller('common/content_top');
			$data['content_bottom'] = $this->load->controller('common/content_bottom');
			$data['footer'] = $this->load->controller('common/footer');
			$data['header'] = $this->load->controller('common/header');

			$this->response->setOutput($this->load->view('account/order_info', $data));

			return null;
		} else {
			return new \Opencart\System\Engine\Action('error/not_found');
		}
	}

	/**
	 * History
	 *
	 * @return void
	 */
	public function history(): void {
		$this->load->language('account/order');

		if (!$this->load->controller('account/login.validate')) {
			$this->session->data['redirect'] = $this->url->link('account/order', 'language=' . $this->config->get('config_language'));

			$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
		}

		$this->response->setOutput($this->getHistory());
	}

	/**
	 * Get History
	 *
	 * @return string
	 */
	protected function getHistory(): string {
		if (isset($this->request->get['order_id'])) {
			$order_id = (int)$this->request->get['order_id'];
		} else {
			$order_id = 0;
		}

		if (isset($this->request->get['page']) && $this->request->get['route'] == 'account/order.history') {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		$limit = 10;

		if (!$this->load->controller('account/login.validate')) {
			return '';
		}

		// Order
		$this->load->model('account/order');

		$order_info = $this->model_account_order->getOrder($order_id);

		if (!$order_info) {
			return '';
		}

		$data['histories'] = [];

		$results = $this->model_account_order->getHistories($order_id);

		foreach ($results as $result) {
			$data['histories'][] = [
				'comment'    => nl2br($result['comment']),
				'date_added' => date($this->language->get('date_format_short'), strtotime($result['date_added']))
			] + $result;
		}

		$history_total = $this->model_account_order->getTotalHistories($order_id);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $history_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('account/order.history', 'customer_token=' . $this->session->data['customer_token'] . '&order_id=' . $order_id . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($history_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($history_total - $limit)) ? $history_total : ((($page - 1) * $limit) + $limit), $history_total, ceil($history_total / $limit));

		return $this->load->view('account/order_history', $data);
	}

	public function viewInvoice(): void {
		if(isset($this->session->data['invoice_file'])) {
			$file = $this->session->data['invoice_file'];
			if (file_exists($file)) {
				unset($this->session->data['invoice_file']);
				unset($this->session->data['invoice_order_id']);
				header('Content-Type: application/pdf');
				header('Content-Disposition: inline; filename="' . basename($file) . '"');
				header('Content-Length: ' . filesize($file));
				readfile($file);
				
				exit;
			} 
		} else {
			$customer_token = isset($this->session->data['customer_token']) ? $this->session->data['customer_token'] : '';
			$this->response->redirect($this->url->link('account/order', 'customer_token=' . $customer_token . '&language=' . $this->config->get('config_language')));
			exit;
		}
	}

	public function printInvoice(): void {
		$customer_token = isset($this->session->data['customer_token']) ? $this->session->data['customer_token'] : '';

		// Order history: allow invoice for a specific order when the customer owns it
		if (isset($this->request->get['order_id'])) {
			if (!$this->load->controller('account/login.validate')) {
				$this->session->data['redirect'] = $this->url->link('account/order.printInvoice', 'language=' . $this->config->get('config_language') . '&order_id=' . (int)$this->request->get['order_id']);

				$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));

				return;
			}

			$this->load->model('account/order');

			$requested_order_id = (int)$this->request->get['order_id'];
			$order_info = $this->model_account_order->getOrder($requested_order_id);

			if ($order_info) {
				$this->session->data['invoice_order_id'] = $requested_order_id;
			}
		}

		if(isset($this->session->data['invoice_order_id']) && $this->session->data['invoice_order_id'] != '') {
			$order_id = $this->session->data['invoice_order_id'];

			// Reuse PDF if already generated (same path as generateInvoice())
			$filename = (int)$order_id . '-invoice-slip.pdf';
			$output_dir = realpath(DIR_APPLICATION . 'output/');
			$invoice_path = $output_dir ? ($output_dir . DIRECTORY_SEPARATOR . $filename) : (DIR_APPLICATION . 'output/' . $filename);

			if (is_file($invoice_path)) {
				$this->session->data['invoice_file'] = $invoice_path;
				$this->response->redirect($this->url->link('account/order.viewInvoice', 'customer_token=' . $customer_token . '&language=' . $this->config->get('config_language')));

				return;
			}

			$pdf_file = $this->generateInvoice($order_id, false);
			$file =  DIR_APPLICATION . 'output/' . $pdf_file;
			$this->session->data['invoice_file'] = $file;
			$this->response->redirect($this->url->link('account/order.viewInvoice', 'customer_token=' . $customer_token . '&language=' . $this->config->get('config_language')));
			
		} else {
			$this->response->redirect($this->url->link('account/order', 'customer_token=' . $customer_token . '&language=' . $this->config->get('config_language')));
		}
	}

	public function startDoc() {
		require_once(DIR_SYSTEM . 'library/TCPDF/tcpdf.php');
		require_once(DIR_SYSTEM . 'library/wdflow/document.class.php');

		// create new PDF document
		$pdf = new WdFlowDoc(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

		$this->load->language('sale/order');
		$pdf->site_name = $this->language->get('text_invoice');
		$pdf->logo = DIR_IMAGE."catalog/logo.png";

		// $pdf->logo_x = $this->config->get('config_invoice_x');
		// $pdf->logo_y = $this->config->get('config_invoice_y');
		// $pdf->logo_w = $this->config->get('config_invoice_w');
		// $pdf->logo_h = $this->config->get('config_invoice_h');

		$pdf->store_name = $this->config->get('config_name');
		$pdf->abn = $this->config->get('config_abn');

		// set default header data
		$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

		// set header and footer fonts
		$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
		$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

		// set default monospaced font
		$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

		// set margins
		$pdf->SetMargins(15, 45, 15);
		$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
		$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

		// set auto page breaks
		$pdf->SetAutoPageBreak(FALSE, 35);

		// set image scale factor
		$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

		return $pdf;
	}


	public function generateInvoice($order_id, $update_status=false) {
		$pdf = $this->startDoc();

		$this->load->language('checkout/order');
		$data['title'] = $this->language->get('text_invoice');
		$data['direction'] = $this->language->get('direction');
		$data['lang'] = $this->language->get('code');
		$data['text_invoice'] = $this->language->get('text_invoice');
		$data['text_order_detail'] = $this->language->get('text_order_detail');
		$data['text_order_id'] = $this->language->get('text_order_id');
		$data['text_invoice_no'] = $this->language->get('text_invoice_no');
		$data['text_invoice_date'] = $this->language->get('text_invoice_date');
		$data['text_date_added'] = $this->language->get('text_date_added');
		$data['text_telephone'] = $this->language->get('text_telephone');
		$data['text_fax'] = $this->language->get('text_fax');
		$data['text_email'] = $this->language->get('text_email');
		$data['text_website'] = $this->language->get('text_website');
		$data['text_payment_address'] = $this->language->get('text_payment_address');
		$data['text_shipping_address'] = $this->language->get('text_shipping_address');
		$data['text_payment_method'] = $this->language->get('text_payment_method');
		$data['text_shipping_method'] = $this->language->get('text_shipping_method');
		$data['text_comment'] = $this->language->get('text_comment');
		$data['column_product'] = $this->language->get('column_product');
		$data['column_model'] = $this->language->get('column_model');
		$data['column_quantity'] = $this->language->get('column_quantity');
		$data['column_qty'] = $this->language->get('column_qty');
		$data['column_price'] = $this->language->get('column_price');
		$data['column_total'] = $this->language->get('column_total');

		$this->load->model('account/order');
		$this->load->model('setting/setting');

		$data['order'] = array();
		$order_info = $this->model_account_order->getOrder($order_id);

		// Guest checkout fallback: getOrder() excludes customer_id=0, so fetch directly
		// Only allowed when order_id comes from the session (set at checkout success)
		if (!$order_info && !$this->customer->isLogged() && isset($this->session->data['invoice_order_id']) && $this->session->data['invoice_order_id'] == $order_id) {
			$order_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order` WHERE `order_id` = '" . (int)$order_id . "' AND `order_status_id` > '0'");
			if ($order_query->num_rows) {
				$order_info = $order_query->row;
				// Decode JSON fields (same as model getOrder does for logged-in users)
				$order_info['payment_method'] = !empty($order_info['payment_method']) ? json_decode($order_info['payment_method'], true) : [];
				$order_info['shipping_method'] = !empty($order_info['shipping_method']) ? json_decode($order_info['shipping_method'], true) : [];
				$order_info['customer_id'] = 'Guest';
			}
		}

		if ($order_info) {
		// Update the order status where this order is 'New'
		if($order_info['order_status_id']=="17" && $update_status) {
			$this->updateStatusToInvoiced($order_id);
		}

		// Fetch the number of prints
			$num_prints = $this->getNumPrints($order_id);

			$store_info = $this->model_setting_setting->getSetting('config', $order_info['store_id']);
			if ($store_info) {
				$store_address = $store_info['config_address'];
				$store_email = $store_info['config_email'];
				$store_telephone = $store_info['config_telephone'];
				//$fax = $this->config->get('config_fax') ?? '';
			} else {
				$store_address = $this->config->get('config_address');
				$store_email = $this->config->get('config_email');
				$store_telephone = $this->config->get('config_telephone');
				//$store_fax = $this->config->get('config_fax') ?? '';
			}
			if ($order_info['invoice_no'])
				$invoice_no = $order_info['invoice_prefix'] . $order_info['invoice_no'];
			else $invoice_no = '';

			if ($order_info['payment_address_format']) {
				$format = $order_info['payment_address_format'];
			} else {
				$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
			}

			$find = array(
				'{firstname}', '{lastname}', '{company}', '{address_1}', '{address_2}',
				'{city}', '{postcode}', '{zone}', '{zone_code}', '{country}'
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
				'zone_code' => $order_info['payment_zone_code'] ?? '',
				'country'   => $order_info['payment_country']
			);
			$payment_address = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

			if ($order_info['shipping_address_format']) {
				$format = $order_info['shipping_address_format'];
			} else {
				$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
			}

			$find = array(
				'{firstname}', '{lastname}', '{company}', '{address_1}', '{address_2}',
				'{city}', '{postcode}', '{zone}', '{zone_code}', '{country}'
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
				'zone_code' => $order_info['shipping_zone_code'] ?? '',
				'country'   => $order_info['shipping_country']
			);

			$shipping_address = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

			$this->load->model('tool/upload');
			$product_data = array();
			$products = $this->model_account_order->getProducts($order_id);
			foreach ($products as $product) {
				$product['restricted_prescr'] = !empty($product['prescription_type_id']);
				$option_data = array();
				$options = $this->model_account_order->getOptions($order_id, $product['order_product_id']);
				foreach ($options as $option) {
					$allow_generics = false;
					if($option['product_option_id']=="999") {
						$query = $this->db->query("
							SELECT pat_generic FROM `" . DB_PREFIX . "profile`
							WHERE profile_id = ".(int)$option['product_option_value_id']."
						");
						$value = $option['value'];
						if(isset($query->row['pat_generic']) && $query->row['pat_generic']=="Y") $allow_generics = true;
						else $allow_generics = false;
					} else {
						if ($option['type'] != 'file') {
							$value = $option['value'];
						} else {
							$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);
							if ($upload_info) $value = $upload_info['name'];
							else $value = '';
						}
					}
					$option_data[] = array(
						'name'  => $option['name'],
						'value' => $value,
						'allow_generics' => $allow_generics,
					);
				}
				$product_data[] = array(
					'name'     => $product['name'],
					'model'    => $product['model'],
					'option'   => $option_data,
					'quantity' => $product['quantity'],
					'restricted_prescr' => $product['restricted_prescr'],
					'price'    => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
					'total'    => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value'])
				);
			}

			// $voucher_data = [];
			// //$vouchers = $this->model_account_order->getOrderVouchers($order_id);
			// $vouchers = [];

			// foreach ($vouchers as $voucher) {
			//     $voucher_data[] = [
			//         'description' => $this->ensureString($voucher['description']),
			//         'amount'      => $this->ensureString($this->currency->format(
			//             $voucher['amount'],
			//             $order_info['currency_code'],
			//             $order_info['currency_value']
			//         ))
			//     ];
			// }

			$total_data = array();
			$totals = $this->model_account_order->getTotals($order_id);
			foreach ($totals as $total) {
				$total_data[] = array(
					'title' => $this->ensureString($total['title']),
					'text'  => $this->ensureString($this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value'])),
				);
			}

			// if($order_info['payment_code'] == 'zipmoney'){
			// 	$order_info['payment_method'] = 'Zip - Own it now pay later';
			// }

			$data['order'] = array(
				'order_id'	         => $order_id,
				'num_prints'         => $num_prints,
				'invoice_no'         => $invoice_no,
				'date_added'         => date($this->language->get('date_format_short'), strtotime($order_info['date_added'])),
				'store_name'         => $order_info['store_name'],
				'store_url'          => rtrim($order_info['store_url'], '/'),
				'store_address'      => nl2br($store_address),
				'store_email'        => $store_email,
				'store_telephone'    => $store_telephone,
				'customer_id' 		 => $order_info['customer_id'] ?? '',
				//'store_fax'          => $store_fax,
				'email'              => $order_info['email'],
				'telephone'          => $order_info['telephone'],
				'shipping_address'   => $shipping_address,
				'shipping_method'    => $order_info['shipping_method'],
				'payment_address'    => $payment_address,
				'payment_method'     => $order_info['payment_method'],
				'product'            => $product_data,
				'voucher'            => $voucher_data ?? '',
				'total'              => $total_data,
				'comment'            => strip_tags($order_info['comment'])
				//'num_dispense_items' => $order_info['num_dispense_items']
			);
		}

		$pdf->page_title = "Tax Invoice";

		$pdf->AddPage();
		$this->drawInvoiceHeader($pdf, $data);
		$this->drawInvoiceTableHeader($pdf);

		// Data
		$fill = 0;

		foreach($product_data as $product) {
			if(($pdf->GetY()+20)>270) {
						$pdf->AddPage();
						$this->drawInvoiceHeader($pdf, $data, false);
						$this->drawInvoiceTableHeader($pdf);
			}
			$content = $product['name'];
			if(isset($product['option']) && sizeof($product['option'])>0) {
				$content.= '<br>';
				$tmp_cont = array();
				foreach ($product['option'] as $option) {
					if(isset($option['allow_generics'])) $generics_str = " (Generic allowed)";
					else $generics_str = "";
					$tmp_cont[] = '<small><b>'.$this->ensureString($option['name']).'</b>: '.$this->ensureString($option['value']).' '.$generics_str.'</small>';
				}
				$content .= @implode("<br>", $tmp_cont);
			}
			$pdf->SetX(15);
			$start_x = $pdf->GetX();
			$top_y = $pdf->GetY();
			//$pdf->SetX($pdf->GetX()+7);
			$pdf->writeHTMLCell(80.5, '', '', '', $this->ensureString($content), 1, 2, 0, true, 'J', false);
			$bottom_y = $pdf->GetY();
			$cell_height = $bottom_y - $top_y;
			$pdf->SetXY($start_x, $top_y);
			/*
			if($product['restricted_prescr']) {
				$pdf->writeHTMLCell(7, $cell_height, '', '', '<img src="includes/wdflow/dispensary-icon.jpg">', 1, 0, 0, true, 'C', true);
			} else $pdf->Cell(7, $cell_height, '', 0, 0, 'C', 1);
			*/
			$pdf->SetX($pdf->GetX()+80.5);
			$pdf->Cell(34, $cell_height, $this->ensureString($product['model']), 1, 0, 'C', 0, '', 0, false, 'T', 'C');
			$pdf->Cell(12.5, $cell_height, $this->ensureString($product['quantity']), 1, 0, 'C', 0);
			$pdf->Cell(25.5, $cell_height, $this->ensureString($product['price']), 1, 0, 'R', 0);
			$pdf->Cell(0, $cell_height, $this->ensureString($product['total']), 1, 1, 'R', 0);
			$fill=!$fill;
		}

		$pdf->Cell(0, 0, '', 'T');

		$this->drawInvoiceVouchers($data, $pdf);
		$this->drawInvoiceTotals($data, $pdf);

		$filename = $order_id . "-invoice-slip.pdf";
		$output_dir = realpath(DIR_APPLICATION . 'output/');
		if (!$output_dir) {
			mkdir(DIR_APPLICATION . 'output/', 0775, true);
			$output_dir = realpath(DIR_APPLICATION . 'output/');
		}

		$pdf_file = $output_dir . DIRECTORY_SEPARATOR . $filename;

		// Use existing $pdf (TCPDF object)
		$pdf->Output($pdf_file, 'F');

		return $filename;
	}

	public function getNumPrints($order_id) {
		$query = $this->db->query("
			SELECT num_prints FROM `" . DB_PREFIX . "order`
			WHERE order_id = " . (int)$order_id . "
		");

		if (!$query->num_rows) {
			return 0;
		}

		return (int)$query->row['num_prints'];
	}

	private function drawInvoiceHeader($pdf, $data, $draw_header=true) {
		$start_y = $pdf->GetY();

		// Draw Order Barcode
		$pdf->SetTextColor(0,0,0);
		$pdf->SetFillColor(0,0,0);
		$pdf->SetAlpha(1);
		$pdf->SetXY(160, 30);
		$style = array(
			'position' => '',
			'align' => 'R',
			'stretch' => false,
			'fitwidth' => true,
			'cellfitalign' => '',
			'border' => true,
			'hpadding' => 'auto',
			'vpadding' => 'auto',
			'fgcolor' => array(0,0,0),
			'bgcolor' => false, //array(255,255,255),
			'text' => false,
			'font' => 'helvetica',
			'fontsize' => 8,
			'stretchtext' => 4
		);
		$pdf->write1DBarcode($data['order']['order_id']."\r", 'C128', '', '', '', 18, 0.4, $style, 'N');

		// Write Invoice Details
		$pdf->SetY($start_y+10);

		if($draw_header) {
			//Section Title
			$pdf->SetY($start_y + 10);
			$pdf->SetFont('helvetica', 'B', 12);
			$pdf->Cell(0, 14, "Details", 0, true, 'L');

			$inv_no = $this->ensureString($data['order']['invoice_no'] ?? '');
			$inv_date_added = $this->ensureString($data['order']['date_added'] ?? '');
			$inv_payment_method = $this->ensureString($data['order']['payment_method']['name'] ?? '');
			$inv_telephone = $this->ensureString($data['order']['telephone'] ?? '');
			$inv_email = $this->ensureString($data['order']['email'] ?? '');
			$inv_customer_id = $this->ensureString($data['order']['customer_id'] ?? '');
			$shipping_method = $this->ensureString($data['order']['shipping_method']['name'] ?? '');

			//Invoice Details
			$pdf->SetFont('helvetica', '', 10);

			$pdf->Cell(30, 0, "Invoice No:", 0, false, 'L');
			$pdf->Cell(0, 0, $inv_no, 0, true, 'L');

			$pdf->Cell(30, 0, "Date Added:", 0, false, 'L');
			$pdf->Cell(0, 0, $inv_date_added, 0, true, 'L');

			$pdf->Cell(30, 0, "Payment Method:", 0, false, 'L');
			$pdf->Cell(0, 0, $inv_payment_method, 0, true, 'L');

			$pdf->Cell(30, 0, "Telephone", 0, false, 'L');
			$pdf->Cell(0, 0, $inv_telephone, 0, true, 'L');

			$pdf->Cell(30, 0, "Email:", 0, false, 'L');
			$pdf->Cell(0, 0, $inv_email, 0, true, 'L');

			$pdf->Cell(30, 0, "Customer No.", 0, false, 'L');
			$pdf->Cell(0, 0, $inv_customer_id, 0, true, 'L');

			$pdf->Cell(30, 0, "Shipping Method:", 0, false, 'L');
			if ($shipping_method !== '' && stristr($shipping_method, 'Store Pickup')) {
				$pdf->Cell(30, 0, "Store Pickup:", 0, false, 'L');
			} else {
				$pdf->Cell(0, 0, $shipping_method, 0, true, 'L');
			}

			//Optional Pickslip Note
			if (!empty($data['order']['pickslip_note'])) {
				$pdf->SetFont('helvetica', 'B', 10);
				$pdf->MultiCell(30, 6, $this->ensureString($data['order']['pickslip_note']), 0, 'L', 0, 1, 15, ($pdf->GetY() - 2));
				$pdf->SetFont('helvetica', '', 10);
			}


			//Payment Details
			$pdf->Ln();
			$block_y = $pdf->GetY();
			$pdf->SetFont('helvetica', 'B', 12);
			$pdf->Cell(0, 14, "Payment Details", 0, true, 'L');
			$pdf->SetFont('helvetica', '', 10);
			$pdf->writeHTMLCell(90, '', 15, $pdf->GetY(), $this->ensureString($data['order']['payment_address']), 0, 1, 0, true, 'L', true);
			$post_pmt_y = $pdf->GetY();

			//Shipping Details
			$pdf->SetY(110, $block_y);
			$pdf->Ln();
			$pdf->SetFont('helvetica', 'B', 12);
			$pdf->SetXY(110, $block_y);
			$pdf->Cell(0, 14, "Shipping Details", 0, true, 'L');
			$pdf->SetFont('helvetica', '', 10);
			$pdf->SetX(110);
			$pdf->writeHTMLCell(90, '', 110, $pdf->GetY(), $this->ensureString($data['order']['shipping_address']), 0, 1, 0, true, 'L', true);
			$post_shipping_y = $pdf->GetY();


			# Draw Contents Table
			# -------------------------------------------
			$pdf->Ln();
			$pdf->SetFont('helvetica', 'B', 12);
			if($post_pmt_y >= $post_shipping_y) $pdf->SetXY(15,($post_pmt_y+10));
			else $pdf->SetXY(15,($post_shipping_y+10));
			$pdf->Cell(0, 14, "Contents", 0, true, 'L', 0, '', 0, false, 'M', 'M');
			//$data['order']['comment'] = "Lorem ipsum dolor sit amet, consectetur adipiscing elit. Praesent auctor vitae libero id blandit. Sed ultrices nulla justo, tempus blandit lacus molestie quis. Morbi gravida nulla sit amet dolor pellentesque euismod. Nulla luctus velit nulla, ut hendrerit urna aliquam sollicitudin. Donec laoreet dolor id efficitur vestibulum. Morbi eget massa ligula.";
			if(isset($data['order']['comment']) && !empty($data['order']['comment'])) {
				//$pdf->SetFont('helvetica', 'BI', 10);
				//$pdf->Cell(29, 9, "Order Comment: ", 0, false, 'L', 0, '', 0, false, 'M', 'M');
				//$pdf->SetXY($pdf->GetX(), $pdf->GetY()-2);
				$pdf->SetFont('helvetica', 'I', 10);
				$pdf->MultiCell(0, 9, $this->ensureString($data['order']['comment']), 0, 'L', 0);
				$pdf->Ln(1.5);
			}
			$pdf->SetFont('helvetica', '', 10);
			$pdf->SetXY(15, $pdf->GetY());
		}

		$pdf->SetFont('helvetica', '', 10);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->SetTextColor(0);
		$pdf->SetDrawColor(100, 100, 100);
		$pdf->SetLineWidth(0.2);
		$pdf->SetFont('', 'B');
	}

	private function ensureString($value) {
		if (is_array($value)) {
			// Convert array to string with newlines
			return implode("\n", array_map(function($v) {
				return is_array($v) ? implode(", ", $v) : $v;
			}, $value));
		}
		return $value;
	}

	private function drawInvoiceTableHeader($pdf) {
		# Draw Header
		//$pdf->Cell(7, 7, '', 1, 0, 'C', 1);
		$pdf->Cell(80.5, 7, 'Product', 1, 0, 'L', 1);
		$pdf->Cell(34, 7, 'Model', 1, 0, 'C', 1);
		$pdf->Cell(12.5, 7, 'Qty', 1, 0, 'C', 1);
		$pdf->Cell(25.5, 7, 'Unit Price', 1, 0, 'R', 1);
		$pdf->Cell(0, 7, 'Total', 1, 1, 'R', 1);

		// Color and font restoration
		$pdf->SetFillColor(224, 235, 255);
		$pdf->SetTextColor(0);
		$pdf->SetFont('');
	}

	private function drawInvoiceVouchers($data, $pdf) {
		if (!isset($data['order']['voucher']) || empty($data['order']['voucher'])) {
			return; // no vouchers, nothing to render
		}

		$fill = false;

		foreach ($data['order']['voucher'] as $voucher) {
			if (($pdf->GetY() + 20) > 270) {
				$pdf->AddPage();
				$this->drawInvoiceHeader($pdf, $data, false);
			}

			$pdf->SetX(15);
			$pdf->Cell(80.5, 9, $this->ensureString($voucher['description']), 1, 0, 'C', 0, '', 0, false, 'T', 'C');
			$pdf->Cell(34, 9, '', 1, 0, 'C', 0, '', 0, false, 'T', 'C'); // no model for voucher
			$pdf->Cell(12.5, 9, '1', 1, 0, 'C', 0);
			$pdf->Cell(25.5, 9, $this->ensureString($voucher['amount']), 1, 0, 'R', 0);
			$pdf->Cell(0, 9, $this->ensureString($voucher['amount']), 1, 1, 'R', 0);

			$fill = !$fill;
		}
	}

	private function drawInvoiceTotals($data, $pdf) {
		$pdf->Ln(2);
		$fill = 0; // initialize $fill to avoid warnings
		foreach ($data['order']['total'] as $total) {
			if(($pdf->GetY() + 9) > 280) {
				$pdf->AddPage();
				$this->drawInvoiceHeader($pdf, $data, false);
			}

			if($total['title'] == "Total") {
				$pdf->SetFont('helvetica', 'B', 10);
			} else {
				$pdf->SetFont('helvetica', '', 10);
			}

			$pdf->Cell(152.5, 8, $total['title'] . ":", 0, 0, 'R', 0);
			$pdf->Cell(0, 8, $total['text'], 0, 1, 'R', 0);

			$fill = !$fill;
		}
	}
}
