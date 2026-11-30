<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Report;
/**
 * Lists returns for one period in the Returns Report.
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Report
 */
class SaleReturnDetails extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/report/sale_return_details');

		if (!$this->user->hasPermission('access', 'extension/opencart/report/sale_return')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$filters = $this->getReportFilterParams();

		if (!$filters['filter_period_year']) {
			$this->response->redirect($this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=sale_return', true));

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
			'filter_period_year'      => $filters['filter_period_year'],
			'filter_period_month'     => $filters['filter_period_month'],
			'filter_period_day'       => $filters['filter_period_day'],
			'filter_period_week'      => $filters['filter_period_week'],
			'filter_group'            => $filters['filter_group'],
			'filter_return_status_id' => $filters['filter_return_status_id'],
			'filter_date_start'       => $filters['filter_date_start'],
			'filter_date_end'         => $filters['filter_date_end'],
			'start'                   => ($page - 1) * $limit,
			'limit'                   => $limit
		];

		$this->load->model('extension/opencart/report/returns');

		$return_total = $this->model_extension_opencart_report_returns->getTotalReturnDetails($filter_data);

		$results = $this->model_extension_opencart_report_returns->getReturnDetails($filter_data);

		$data['returns'] = [];

		foreach ($results as $result) {
			$data['returns'][] = [
				'return_id'     => $result['return_id'],
				'order_id'      => $result['order_id'],
				'customer'      => trim($result['firstname'] . ' ' . $result['lastname']),
				'product'       => $result['product'],
				'quantity'      => $result['quantity'],
				'return_status' => $result['return_status'] ?? '',
				'date_added'    => date($this->language->get('datetime_format'), strtotime($result['date_added'])),
				'view_order'    => $this->url->link('sale/order.info', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . (int)$result['order_id']),
				'view_return'   => $this->url->link('sale/returns.form', 'user_token=' . $this->session->data['user_token'] . '&return_id=' . (int)$result['return_id'])
			];
		}

		$url = $this->buildFilterUrlQuery($filters);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $return_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/opencart/report/sale_return_details', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($return_total) ? (($page - 1) * $limit) + 1 : 0, ((($page - 1) * $limit) > ($return_total - $limit)) ? $return_total : ((($page - 1) * $limit) + $limit), $return_total, ceil($return_total / $limit));

		$period_label = $this->getPeriodLabel($filters);

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_report'),
			'href' => $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=sale_return')
		];

		$data['breadcrumbs'][] = [
			'text' => $period_label,
			'href' => $this->url->link('extension/opencart/report/sale_return_details', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['back'] = $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=sale_return' . $this->buildReportFilterUrlQuery($filters));
		$data['heading_title'] = sprintf($this->language->get('heading_title'), $period_label);
		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/report/sale_return_details', $data));
	}

	/**
	 * @return array<string, mixed>
	 */
	private function getReportFilterParams(): array {
		if (isset($this->request->get['filter_period_year'])) {
			$filter_period_year = (int)$this->request->get['filter_period_year'];
		} else {
			$filter_period_year = 0;
		}

		if (isset($this->request->get['filter_period_month'])) {
			$filter_period_month = (int)$this->request->get['filter_period_month'];
		} else {
			$filter_period_month = 0;
		}

		if (isset($this->request->get['filter_period_day'])) {
			$filter_period_day = (int)$this->request->get['filter_period_day'];
		} else {
			$filter_period_day = 0;
		}

		if (isset($this->request->get['filter_period_week'])) {
			$filter_period_week = (int)$this->request->get['filter_period_week'];
		} else {
			$filter_period_week = 0;
		}

		if (isset($this->request->get['filter_group'])) {
			$filter_group = (string)$this->request->get['filter_group'];
		} else {
			$filter_group = 'week';
		}

		if (isset($this->request->get['filter_return_status_id'])) {
			$filter_return_status_id = (int)$this->request->get['filter_return_status_id'];
		} else {
			$filter_return_status_id = 0;
		}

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

		return [
			'filter_period_year'      => $filter_period_year,
			'filter_period_month'     => $filter_period_month,
			'filter_period_day'       => $filter_period_day,
			'filter_period_week'      => $filter_period_week,
			'filter_group'            => $filter_group,
			'filter_return_status_id' => $filter_return_status_id,
			'filter_date_start'       => $filter_date_start,
			'filter_date_end'         => $filter_date_end
		];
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

		if ($filters['filter_return_status_id']) {
			$url .= '&filter_return_status_id=' . $filters['filter_return_status_id'];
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

		if ($filters['filter_return_status_id']) {
			$url .= '&filter_return_status_id=' . $filters['filter_return_status_id'];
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
