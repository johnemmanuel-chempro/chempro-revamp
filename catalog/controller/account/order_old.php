<?php
namespace Opencart\Catalog\Controller\Account;
/**
 * Class OrderOld
 *
 * @package Opencart\Catalog\Controller\Account
 */
class OrderOld extends \Opencart\System\Engine\Controller {
	protected array $product_link_cache = [];

	public function index(): void {
		$this->load->language('account/order_old');

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		if (!$this->load->controller('account/login.validate')) {
			$this->session->data['redirect'] = $this->url->link('account/order_old', 'language=' . $this->config->get('config_language'));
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
			'text' => 'Order History',
			'href' => $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . $url)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('account/order_old', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . $url)
		];

		$limit = 10;
		$customer_id = (int)$this->customer->getId();

		$this->load->model('account/order_old');

		$data['orders'] = [];
		$results = $this->model_account_order_old->getOrders($customer_id, ($page - 1) * $limit, $limit);

		foreach ($results as $result) {
			$total = $this->currency->format(
				(float)$result['total'],
				(string)$result['currency_code'],
				(float)$result['currency_value']
			);

			$date_added = $result['date_added'];

			if ($result['date_added']) {
				$date_added = date($this->language->get('date_format_short'), strtotime((string)$result['date_added']));
			}

			$data['orders'][] = [
				'order_id'      => (int)$result['order_id'],
				'status'        => (string)$result['order_status'],
				'date_added'    => $date_added,
				'product_total' => isset($result['product_total']) ? (int)$result['product_total'] : $this->getProductTotal((array)$result['products']),
				'total'         => $total,
				'view'          => $this->url->link('account/order_old.info', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&order_id=' . (int)$result['order_id'])
			];
		}

		$order_total = $this->model_account_order_old->getTotalOrders($customer_id);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('account/order_old', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&page={page}')
		]);

		$data['results'] = sprintf(
			$this->language->get('text_pagination'),
			($order_total) ? (($page - 1) * $limit) + 1 : 0,
			((($page - 1) * $limit) > ($order_total - $limit)) ? $order_total : ((($page - 1) * $limit) + $limit),
			$order_total,
			ceil($order_total / $limit)
		);

		$data['continue'] = $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');
		$data['back_link'] = $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);

		$this->response->setOutput($this->load->view('account/order_old_list', $data));
	}

	public function info(): ?\Opencart\System\Engine\Action {
		$this->load->language('account/order_old');

		if (isset($this->request->get['order_id'])) {
			$order_id = (int)$this->request->get['order_id'];
		} else {
			$order_id = 0;
		}

		if (!$this->load->controller('account/login.validate')) {
			$this->session->data['redirect'] = $this->url->link('account/order_old', 'language=' . $this->config->get('config_language'));
			$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
		}

		$this->load->model('account/order_old');

		$order_info = $this->model_account_order_old->getOrder((int)$this->customer->getId(), $order_id);

		if (!$order_info) {
			return new \Opencart\System\Engine\Action('error/not_found');
		}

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
			'text' => 'Order History',
			'href' => $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . $url)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('account/order_old', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . $url)
		];
		$data['breadcrumbs'][] = [
			'text' => $heading_title,
			'href' => $this->url->link('account/order_old.info', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&order_id=' . $order_id . $url)
		];

		$data['invoice_no'] = $order_info['invoice_no'];
		$data['order_id'] = $order_id;
		$data['order_status'] = (string)$order_info['order_status'];

		if ($order_info['date_added']) {
			$data['date_added'] = date($this->language->get('date_format_short'), strtotime((string)$order_info['date_added']));
		} else {
			$data['date_added'] = '';
		}

		$data['payment_address'] = $this->formatAddress((string)$order_info['payment_address']);
		$data['shipping_address'] = $this->formatAddress((string)$order_info['shipping_address']);
		$data['payment_method'] = (string)$order_info['payment_method'];
		$data['shipping_method'] = (string)$order_info['shipping_method'];
		$data['success'] = $this->session->data['success'] ?? '';
		$data['error_warning'] = $this->session->data['error_warning'] ?? '';

		unset($this->session->data['success']);
		unset($this->session->data['error_warning']);

		$data['products'] = [];

		foreach ((array)$order_info['products'] as $product) {
			$product_link = $this->getProductLinkByModel((string)$product['model']);
			$buy_link = '';

			if ($product_link !== '') {
				$buy_link = $this->url->link(
					'account/order_old.buyAgain',
					'language=' . $this->config->get('config_language') .
					'&customer_token=' . $this->session->data['customer_token'] .
					'&order_id=' . $order_id .
					'&model=' . urlencode((string)$product['model']) .
					'&quantity=' . (int)$product['quantity']
				);
			}

			$data['products'][] = [
				'name'     => (string)$product['name'],
				'model'    => (string)$product['model'],
				'quantity' => (int)$product['quantity'],
				'price'    => $this->currency->format((float)$product['price'], (string)$order_info['currency_code'], (float)$order_info['currency_value']),
				'total'    => $this->currency->format((float)$product['total'], (string)$order_info['currency_code'], (float)$order_info['currency_value']),
				'view'     => $product_link,
				'buy'      => $buy_link
			];
		}

		$data['totals'] = [];

		foreach ((array)$order_info['order_totals'] as $total) {
			$data['totals'][] = [
				'title' => (string)$total['title'],
				'text'  => $this->currency->format((float)$total['value'], (string)$order_info['currency_code'], (float)$order_info['currency_value'])
			];
		}

		$data['comment'] = nl2br((string)$order_info['comment']);
		$data['continue'] = $this->url->link('account/order_old', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');
		$data['back_link'] = $this->url->link('account/order_old', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
		$data['language'] = $this->config->get('config_language');
		$data['customer_token'] = $this->session->data['customer_token'];
		$this->response->setOutput($this->load->view('account/order_old_info', $data));

		return null;
	}

	public function buyAgain(): void {
		$this->load->language('account/order_old');
		$json = [];
		$is_ajax = isset($this->request->get['ajax']) && $this->request->get['ajax'] == '1';

		if (!$this->load->controller('account/login.validate')) {
			if ($is_ajax) {
				$json['error'] = $this->language->get('error_not_available');
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			$this->session->data['redirect'] = $this->url->link('account/order_old', 'language=' . $this->config->get('config_language'));
			$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
		}

		$order_id = isset($this->request->post['order_id']) ? (int)$this->request->post['order_id'] : (isset($this->request->get['order_id']) ? (int)$this->request->get['order_id'] : 0);
		$model = isset($this->request->post['model']) ? trim((string)$this->request->post['model']) : (isset($this->request->get['model']) ? trim((string)$this->request->get['model']) : '');
		$quantity = isset($this->request->post['quantity']) ? (int)$this->request->post['quantity'] : (isset($this->request->get['quantity']) ? (int)$this->request->get['quantity'] : 1);

		if ($quantity < 1) {
			$quantity = 1;
		}

		$redirect = $this->url->link(
			'account/order_old.info',
			'language=' . $this->config->get('config_language') .
			'&customer_token=' . $this->session->data['customer_token'] .
			'&order_id=' . $order_id
		);

		if ($order_id < 1 || $model === '') {
			if ($is_ajax) {
				$json['error'] = $this->language->get('error_not_available');
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			$this->session->data['error_warning'] = $this->language->get('error_not_available');
			$this->response->redirect($redirect);
		}

		$this->load->model('account/order_old');
		$order_info = $this->model_account_order_old->getOrder((int)$this->customer->getId(), $order_id);

		if (!$order_info) {
			if ($is_ajax) {
				$json['error'] = $this->language->get('error_not_available');
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			$this->session->data['error_warning'] = $this->language->get('error_not_available');
			$this->response->redirect($redirect);
		}

		if (!$this->hasModelInOrder((array)$order_info['products'], $model)) {
			if ($is_ajax) {
				$json['error'] = $this->language->get('error_not_available');
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			$this->session->data['error_warning'] = $this->language->get('error_not_available');
			$this->response->redirect($redirect);
		}

		$product_id = $this->getAvailableProductIdByModel($model);

		if (!$product_id) {
			if ($is_ajax) {
				$json['error'] = $this->language->get('error_not_available');
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			$this->session->data['error_warning'] = $this->language->get('error_not_available');
			$this->response->redirect($redirect);
		}

		$this->cart->add($product_id, $quantity);
		$this->load->language('checkout/cart');
		$this->load->model('catalog/product');
		$product_info = $this->model_catalog_product->getProduct($product_id);

		if ($product_info) {
			$product_name = $product_info['name'];
		} else {
			$product_name = $model;
		}

		$success_message = sprintf(
			$this->language->get('text_success'),
			$this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id),
			$product_name,
			$this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'))
		);

		if ($is_ajax) {
			$json['success'] = $success_message;
			$json['total'] = $this->cart->countProducts();
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));
			return;
		}

		$this->session->data['success'] = $success_message;
		$this->response->redirect($redirect);
	}

	protected function getProductTotal(array $products): int {
		$total = 0;

		foreach ($products as $product) {
			$total += (int)($product['quantity'] ?? 0);
		}

		return $total;
	}

	protected function formatAddress(string $address): string {
		if ($address === '') {
			return '';
		}

		$pattern_1 = ["\r\n", "\r", "\n"];
		$pattern_2 = ["/\\s\\s+/", "/\r\r+/", "/\n\n+/"];

		return str_replace($pattern_1, '<br/>', preg_replace($pattern_2, '<br/>', trim($address)));
	}

	protected function getProductLinkByModel(string $model): string {
		$product_id = $this->getAvailableProductIdByModel($model);

		if (!$product_id) {
			return '';
		}

		return $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id);
	}

	protected function getAvailableProductIdByModel(string $model): int {
		$model = trim($model);

		if ($model === '') {
			return 0;
		}

		if (array_key_exists($model, $this->product_link_cache)) {
			return (int)$this->product_link_cache[$model];
		}

		$query = $this->db->query("
			SELECT p.product_id
			FROM `" . DB_PREFIX . "product` p
			LEFT JOIN `" . DB_PREFIX . "product_to_store` p2s ON (p2s.product_id = p.product_id)
			WHERE p.model = '" . $this->db->escape($model) . "'
			  AND p.status = '1'
			  AND p.date_available <= NOW()
			  AND p2s.store_id = '" . (int)$this->config->get('config_store_id') . "'
			ORDER BY p.product_id DESC
			LIMIT 1
		");

		if ($query->num_rows) {
			$this->product_link_cache[$model] = (int)$query->row['product_id'];
		} else {
			$this->product_link_cache[$model] = 0;
		}

		return (int)$this->product_link_cache[$model];
	}

	protected function hasModelInOrder(array $products, string $model): bool {
		foreach ($products as $product) {
			if (isset($product['model']) && trim((string)$product['model']) === $model) {
				return true;
			}
		}

		return false;
	}
}
