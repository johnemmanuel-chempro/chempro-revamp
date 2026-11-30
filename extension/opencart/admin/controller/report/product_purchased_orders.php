<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Report;
/**
 * Lists orders for one product using Products Purchased report filters.
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Report
 */
class ProductPurchasedOrders extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/report/product_purchased_orders');

		if (!$this->user->hasPermission('access', 'extension/opencart/report/product_purchased')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$product_id = isset($this->request->get['product_id']) ? (int)$this->request->get['product_id'] : 0;

		if (!$product_id) {
			$this->response->redirect($this->url->link('extension/opencart/report/product_purchased.list', 'user_token=' . $this->session->data['user_token'] . '&code=product_purchased', true));

			return;
		}

		$filters = $this->getReportFilterParams();

		$this->load->model('catalog/product');

		$product_info = $this->model_catalog_product->getProduct($product_id);

		$product_name = $product_info ? $product_info['name'] : $this->language->get('text_product') . ' #' . $product_id;

		$this->document->setTitle(sprintf($this->language->get('heading_title'), $product_name));

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		$limit = (int)$this->config->get('config_pagination');
		if ($limit < 1) {
			$limit = 20;
		}

		$filter_data = [
			'filter_product_id' => $product_id,
			'filter_date_start' => $filters['filter_date_start'],
			'filter_date_end'   => $filters['filter_date_end'],
			'start'             => ($page - 1) * $limit,
			'limit'             => $limit
		];

		if ($filters['filter_order_status_ids'] !== []) {
			$filter_data['filter_order_status_ids'] = $filters['filter_order_status_ids'];
		}

		$this->load->model('extension/opencart/report/product_purchased_orders');

		$order_total = $this->model_extension_opencart_report_product_purchased_orders->getTotalOrdersForProduct($filter_data);

		$results = $this->model_extension_opencart_report_product_purchased_orders->getOrdersForProduct($filter_data);

		$data['orders'] = [];

		foreach ($results as $result) {
			$data['orders'][] = [
				'order_id'   => $result['order_id'],
				'customer'   => trim($result['firstname'] . ' ' . $result['lastname']),
				'email'      => $result['email'],
				'order_status' => $result['order_status'] ?? '',
				'date_added' => date($this->language->get('datetime_format'), strtotime($result['date_added'])),
				'total'      => $this->currency->format((float)$result['total'], $result['currency_code'], $result['currency_value']),
				'view'       => $this->url->link('sale/order.info', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . (int)$result['order_id'])
			];
		}

		$url = $this->buildFilterUrlQuery($filters) . '&product_id=' . $product_id;

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/opencart/report/product_purchased_orders', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($order_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($order_total - $limit)) ? $order_total : ((($page - 1) * $limit) + $limit), $order_total, ceil($order_total / $limit));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_report'),
			'href' => $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=product_purchased' . $this->buildFilterUrlQuery($filters))
		];

		$data['breadcrumbs'][] = [
			'text' => $product_name,
			'href' => $this->url->link('extension/opencart/report/product_purchased_orders', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['back'] = $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=product_purchased' . $this->buildFilterUrlQuery($filters));
		$data['heading_title'] = sprintf($this->language->get('heading_title'), $product_name);
		$data['product_name'] = $product_name;
		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/report/product_purchased_orders', $data));
	}

	/**
	 * @return array<string, mixed>
	 */
	private function getReportFilterParams(): array {
		if (isset($this->request->get['filter_date_start'])) {
			$filter_date_start = (string)$this->request->get['filter_date_start'];
		} else {
			$filter_date_start = '';
		}

		if (isset($this->request->get['filter_date_end'])) {
			$filter_date_end = (string)$this->request->get['filter_date_end'];
		} else {
			$filter_date_end = '';
		}

		$filter_order_status_ids = [];

		if (isset($this->request->get['filter_order_status_id'])) {
			$raw = $this->request->get['filter_order_status_id'];

			if (is_array($raw)) {
				foreach ($raw as $v) {
					$i = (int)$v;

					if ($i > 0) {
						$filter_order_status_ids[] = $i;
					}
				}
			} else {
				foreach (explode(',', (string)$raw) as $part) {
					$i = (int)trim($part);

					if ($i > 0) {
						$filter_order_status_ids[] = $i;
					}
				}
			}

			$filter_order_status_ids = array_values(array_unique($filter_order_status_ids));
		}

		return [
			'filter_date_start'       => $filter_date_start,
			'filter_date_end'         => $filter_date_end,
			'filter_order_status_ids' => $filter_order_status_ids
		];
	}

	/**
	 * @param array<string, mixed> $filters
	 *
	 * @return string query fragment starting with & when non-empty
	 */
	private function buildFilterUrlQuery(array $filters): string {
		$url = '';

		if ($filters['filter_date_start'] !== '') {
			$url .= '&filter_date_start=' . $filters['filter_date_start'];
		}

		if ($filters['filter_date_end'] !== '') {
			$url .= '&filter_date_end=' . $filters['filter_date_end'];
		}

		if ($filters['filter_order_status_ids'] !== []) {
			$url .= '&filter_order_status_id=' . rawurlencode(implode(',', $filters['filter_order_status_ids']));
		}

		return $url;
	}
}
