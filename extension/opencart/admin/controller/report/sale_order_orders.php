<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Report;
/**
 * Lists orders for one period in the Sales Report.
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Report
 */
class SaleOrderOrders extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/report/sale_order_orders');

		if (!$this->user->hasPermission('access', 'extension/opencart/report/sale_order')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$filters = $this->getReportFilterParams();

		if (!$filters['filter_period_year']) {
			$this->response->redirect($this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=sale_order', true));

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

		$filter_data = $this->buildModelFilterData($filters, $page, $limit);

		$this->load->model('extension/opencart/report/sale');

		$order_total = $this->model_extension_opencart_report_sale->getTotalOrderDetails($filter_data);

		$results = $this->model_extension_opencart_report_sale->getOrderDetails($filter_data);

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

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/opencart/report/sale_order_orders', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($order_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($order_total - $limit)) ? $order_total : ((($page - 1) * $limit) + $limit), $order_total, ceil($order_total / $limit));

		$period_label = $this->getPeriodLabel($filters);

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_report'),
			'href' => $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=sale_order' . $this->buildReportFilterUrlQuery($filters))
		];

		$data['breadcrumbs'][] = [
			'text' => $period_label,
			'href' => $this->url->link('extension/opencart/report/sale_order_orders', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['back'] = $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=sale_order' . $this->buildReportFilterUrlQuery($filters));
		$data['heading_title'] = sprintf($this->language->get('heading_title'), $period_label);
		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/report/sale_order_orders', $data));
	}

	/**
	 * @return array<string, mixed>
	 */
	private function getReportFilterParams(): array {
		$filters = [
			'filter_period_year'        => isset($this->request->get['filter_period_year']) ? (int)$this->request->get['filter_period_year'] : 0,
			'filter_period_month'       => isset($this->request->get['filter_period_month']) ? (int)$this->request->get['filter_period_month'] : 0,
			'filter_period_day'         => isset($this->request->get['filter_period_day']) ? (int)$this->request->get['filter_period_day'] : 0,
			'filter_period_week'        => isset($this->request->get['filter_period_week']) ? (int)$this->request->get['filter_period_week'] : 0,
			'filter_group'              => isset($this->request->get['filter_group']) ? (string)$this->request->get['filter_group'] : 'week',
			'filter_date_start'         => isset($this->request->get['filter_date_start']) ? (string)$this->request->get['filter_date_start'] : '',
			'filter_date_end'           => isset($this->request->get['filter_date_end']) ? (string)$this->request->get['filter_date_end'] : '',
			'filter_order_status_ids'   => []
		];

		if (isset($this->request->get['filter_order_status_id'])) {
			$raw = $this->request->get['filter_order_status_id'];

			if (is_array($raw)) {
				foreach ($raw as $v) {
					$i = (int)$v;

					if ($i > 0) {
						$filters['filter_order_status_ids'][] = $i;
					}
				}
			} else {
				foreach (explode(',', (string)$raw) as $part) {
					$i = (int)trim($part);

					if ($i > 0) {
						$filters['filter_order_status_ids'][] = $i;
					}
				}
			}

			$filters['filter_order_status_ids'] = array_values(array_unique($filters['filter_order_status_ids']));
		}

		return $filters;
	}

	/**
	 * @param array<string, mixed> $filters
	 * @param int                  $page
	 * @param int                  $limit
	 *
	 * @return array<string, mixed>
	 */
	private function buildModelFilterData(array $filters, int $page, int $limit): array {
		$filter_data = [
			'filter_period_year'  => $filters['filter_period_year'],
			'filter_period_month' => $filters['filter_period_month'],
			'filter_period_day'   => $filters['filter_period_day'],
			'filter_period_week'  => $filters['filter_period_week'],
			'filter_group'        => $filters['filter_group'],
			'filter_date_start'   => $filters['filter_date_start'],
			'filter_date_end'     => $filters['filter_date_end'],
			'start'               => ($page - 1) * $limit,
			'limit'               => $limit
		];

		if ($filters['filter_order_status_ids'] !== []) {
			$filter_data['filter_order_status_ids'] = $filters['filter_order_status_ids'];
		}

		return $filter_data;
	}

	/**
	 * @param array<string, mixed> $filters
	 *
	 * @return string
	 */
	private function buildFilterUrlQuery(array $filters): string {
		$url = '';

		if ($filters['filter_period_year']) {
			$url .= '&filter_period_year=' . $filters['filter_period_year'];
		}

		if ($filters['filter_period_month']) {
			$url .= '&filter_period_month=' . $filters['filter_period_month'];
		}

		if ($filters['filter_period_day']) {
			$url .= '&filter_period_day=' . $filters['filter_period_day'];
		}

		if ($filters['filter_period_week']) {
			$url .= '&filter_period_week=' . $filters['filter_period_week'];
		}

		if ($filters['filter_group'] !== '') {
			$url .= '&filter_group=' . rawurlencode($filters['filter_group']);
		}

		if ($filters['filter_order_status_ids'] !== []) {
			$url .= '&filter_order_status_id=' . rawurlencode(implode(',', $filters['filter_order_status_ids']));
		}

		if ($filters['filter_date_start'] !== '') {
			$url .= '&filter_date_start=' . rawurlencode($filters['filter_date_start']);
		}

		if ($filters['filter_date_end'] !== '') {
			$url .= '&filter_date_end=' . rawurlencode($filters['filter_date_end']);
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

		if ($filters['filter_group'] !== '') {
			$url .= '&filter_group=' . rawurlencode($filters['filter_group']);
		}

		if ($filters['filter_order_status_ids'] !== []) {
			$url .= '&filter_order_status_id=' . rawurlencode(implode(',', $filters['filter_order_status_ids']));
		}

		if ($filters['filter_date_start'] !== '') {
			$url .= '&filter_date_start=' . rawurlencode($filters['filter_date_start']);
		}

		if ($filters['filter_date_end'] !== '') {
			$url .= '&filter_date_end=' . rawurlencode($filters['filter_date_end']);
		}

		return $url;
	}

	/**
	 * @param array<string, mixed> $filters
	 *
	 * @return string
	 */
	private function getPeriodLabel(array $filters): string {
		switch ($filters['filter_group']) {
			case 'day':
				return sprintf('%02d/%02d/%d', $filters['filter_period_day'], $filters['filter_period_month'], $filters['filter_period_year']);
			case 'month':
				return sprintf('%02d/%d', $filters['filter_period_month'], $filters['filter_period_year']);
			case 'year':
				return (string)$filters['filter_period_year'];
			default:
			case 'week':
				return sprintf($this->language->get('text_week_of'), $filters['filter_period_week'], $filters['filter_period_year']);
		}
	}
}
