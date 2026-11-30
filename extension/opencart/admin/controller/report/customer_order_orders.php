<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Report;
/**
 * Lists orders for one customer in the Customer Orders Report.
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Report
 */
class CustomerOrderOrders extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/report/customer_order_orders');

		if (!$this->user->hasPermission('access', 'extension/opencart/report/customer_order')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$filters = $this->getReportFilterParams();

		if (!$filters['filter_customer_id']) {
			$this->response->redirect($this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=customer_order', true));

			return;
		}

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
			'filter_customer_id'     => $filters['filter_customer_id'],
			'filter_date_start'      => $filters['filter_date_start'],
			'filter_date_end'        => $filters['filter_date_end'],
			'filter_order_status_id' => $filters['filter_order_status_id'],
			'start'                  => ($page - 1) * $limit,
			'limit'                  => $limit
		];

		$this->load->model('extension/opencart/report/customer');

		$order_total = $this->model_extension_opencart_report_customer->getTotalCustomerOrderDetails($filter_data);

		$results = $this->model_extension_opencart_report_customer->getCustomerOrderDetails($filter_data);

		$data['orders'] = [];

		foreach ($results as $result) {
			$data['orders'][] = [
				'order_id'     => $result['order_id'],
				'customer'     => trim($result['firstname'] . ' ' . $result['lastname']),
				'email'        => $result['email'],
				'order_status' => $result['order_status'] ?? '',
				'date_added'   => date($this->language->get('datetime_format'), strtotime($result['date_added'])),
				'total'        => $this->currency->format((float)$result['total'], $result['currency_code'], $result['currency_value']),
				'view'         => $this->url->link('sale/order.info', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . (int)$result['order_id'])
			];
		}

		$url = $this->buildFilterUrlQuery($filters);
		$customer_name = $this->getCustomerName($filters['filter_customer_id']);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/opencart/report/customer_order_orders', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($order_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($order_total - $limit)) ? $order_total : ((($page - 1) * $limit) + $limit), $order_total, ceil($order_total / $limit));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_report'),
			'href' => $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=customer_order' . $this->buildReportFilterUrlQuery($filters))
		];

		$data['breadcrumbs'][] = [
			'text' => $customer_name,
			'href' => $this->url->link('extension/opencart/report/customer_order_orders', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['back'] = $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=customer_order' . $this->buildReportFilterUrlQuery($filters));
		$data['heading_title'] = sprintf($this->language->get('heading_title'), $customer_name);
		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/report/customer_order_orders', $data));
	}

	/**
	 * @return array<string, mixed>
	 */
	private function getReportFilterParams(): array {
		return [
			'filter_customer_id'     => isset($this->request->get['filter_customer_id']) ? (int)$this->request->get['filter_customer_id'] : 0,
			'filter_date_start'      => isset($this->request->get['filter_date_start']) ? (string)$this->request->get['filter_date_start'] : '',
			'filter_date_end'        => isset($this->request->get['filter_date_end']) ? (string)$this->request->get['filter_date_end'] : '',
			'filter_order_status_id' => isset($this->request->get['filter_order_status_id']) ? (int)$this->request->get['filter_order_status_id'] : 0
		];
	}

	/**
	 * @param array<string, mixed> $filters
	 *
	 * @return string
	 */
	private function buildFilterUrlQuery(array $filters): string {
		$url = '';

		if ($filters['filter_customer_id']) {
			$url .= '&filter_customer_id=' . $filters['filter_customer_id'];
		}

		if ($filters['filter_date_start'] !== '') {
			$url .= '&filter_date_start=' . rawurlencode($filters['filter_date_start']);
		}

		if ($filters['filter_date_end'] !== '') {
			$url .= '&filter_date_end=' . rawurlencode($filters['filter_date_end']);
		}

		if ($filters['filter_order_status_id']) {
			$url .= '&filter_order_status_id=' . $filters['filter_order_status_id'];
		}

		return $url;
	}

	/**
	 * @param array<string, mixed> $filters
	 *
	 * @return string
	 */
	private function buildReportFilterUrlQuery(array $filters): string {
		$url = '';

		if ($filters['filter_date_start'] !== '') {
			$url .= '&filter_date_start=' . rawurlencode($filters['filter_date_start']);
		}

		if ($filters['filter_date_end'] !== '') {
			$url .= '&filter_date_end=' . rawurlencode($filters['filter_date_end']);
		}

		if ($filters['filter_order_status_id']) {
			$url .= '&filter_order_status_id=' . $filters['filter_order_status_id'];
		}

		return $url;
	}

	/**
	 * @param int $customer_id
	 *
	 * @return string
	 */
	private function getCustomerName(int $customer_id): string {
		$this->load->model('customer/customer');

		$customer_info = $this->model_customer_customer->getCustomer($customer_id);

		if ($customer_info) {
			return trim($customer_info['firstname'] . ' ' . $customer_info['lastname']);
		}

		return $this->language->get('text_customer') . ' #' . $customer_id;
	}
}
