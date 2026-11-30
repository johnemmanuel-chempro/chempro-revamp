<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Report;

use Opencart\Admin\Controller\Report\ExportResponse;

/**
 * Class Sale Order
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Report
 */
class SaleOrder extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/report/sale_order');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=report')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/opencart/report/sale_order', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/opencart/report/sale_order.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=report');

		$data['report_sale_order_status'] = $this->config->get('report_sale_order_status');
		$data['report_sale_order_sort_order'] = $this->config->get('report_sale_order_sort_order');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/report/sale_order_form', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/opencart/report/sale_order');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/opencart/report/sale_order')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			// Setting
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('report_sale_order', $this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Report
	 *
	 * @return void
	 */
	public function report(): void {
		$this->load->language('extension/opencart/report/sale_order');

		$data['list'] = $this->getReport();

		// Order Status
		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		$data['groups'] = [];

		$data['groups'][] = [
			'text'  => $this->language->get('text_year'),
			'value' => 'year',
		];

		$data['groups'][] = [
			'text'  => $this->language->get('text_month'),
			'value' => 'month',
		];

		$data['groups'][] = [
			'text'  => $this->language->get('text_week'),
			'value' => 'week',
		];

		$data['groups'][] = [
			'text'  => $this->language->get('text_day'),
			'value' => 'day',
		];

		$data['user_token'] = $this->session->data['user_token'];

		$filters = $this->getSaleOrderRequestFilters();

		$data['filter_date_start'] = $filters['filter_date_start'];
		$data['filter_date_end'] = $filters['filter_date_end'];
		$data['filter_group'] = $filters['filter_group'];
		$data['filter_order_status_ids'] = $filters['filter_order_status_ids'];

		$this->response->setOutput($this->load->view('extension/opencart/report/sale_order', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('extension/opencart/report/sale_order');

		$this->response->setOutput($this->getReport());
	}

	/**
	 * @return void
	 */
	public function export(): void {
		$this->load->language('extension/opencart/report/sale_order');

		if (!$this->user->hasPermission('access', 'extension/opencart/report/sale_order')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$filters = $this->getSaleOrderRequestFilters();

		$filter_data = [
			'filter_date_start' => $filters['filter_date_start'],
			'filter_date_end'   => $filters['filter_date_end'],
			'filter_group'      => $filters['filter_group'],
		];

		if ($filters['filter_order_status_ids'] !== []) {
			$filter_data['filter_order_status_ids'] = $filters['filter_order_status_ids'];
		}

		$this->load->model('extension/opencart/report/sale');

		$results = $this->model_extension_opencart_report_sale->getOrders($filter_data);

		$rows = [];

		foreach ($results as $result) {
			$rows[] = [
				date($this->language->get('date_format_short'), strtotime($result['date_start'])),
				date($this->language->get('date_format_short'), strtotime($result['date_end'])),
				$result['orders'],
				$result['products'],
				$this->currency->format((float)$result['tax'], $this->config->get('config_currency')),
				$this->currency->format((float)$result['total'], $this->config->get('config_currency')),
			];
		}

		ExportResponse::csv($this->response, 'sale_order', [
			$this->language->get('column_date_start'),
			$this->language->get('column_date_end'),
			$this->language->get('column_orders'),
			$this->language->get('column_products'),
			$this->language->get('column_tax'),
			$this->language->get('column_total'),
		], $rows);
	}

	/**
	 * Get Report
	 *
	 * @return string
	 */
	public function getReport(): string {
		$filters = $this->getSaleOrderRequestFilters();

		$filter_date_start = $filters['filter_date_start'];
		$filter_date_end = $filters['filter_date_end'];
		$filter_group = $filters['filter_group'];
		$filter_order_status_ids = $filters['filter_order_status_ids'];

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		// Sale
		$data['orders'] = [];

		$filter_data = [
			'filter_date_start' => $filter_date_start,
			'filter_date_end'   => $filter_date_end,
			'filter_group'      => $filter_group,
			'start'             => ($page - 1) * $this->config->get('config_pagination'),
			'limit'             => $this->config->get('config_pagination')
		];

		if ($filter_order_status_ids !== []) {
			$filter_data['filter_order_status_ids'] = $filter_order_status_ids;
		}

		$this->load->model('extension/opencart/report/sale');

		$order_total = $this->model_extension_opencart_report_sale->getTotalOrders($filter_data);

		$results = $this->model_extension_opencart_report_sale->getOrders($filter_data);

		$details_filter_query = '';

		if ($filter_group !== '') {
			$details_filter_query .= '&filter_group=' . rawurlencode($filter_group);
		}

		if ($filter_order_status_ids !== []) {
			$details_filter_query .= '&filter_order_status_id=' . rawurlencode(implode(',', $filter_order_status_ids));
		}

		if ($filter_date_start !== '') {
			$details_filter_query .= '&filter_date_start=' . rawurlencode($filter_date_start);
		}

		if ($filter_date_end !== '') {
			$details_filter_query .= '&filter_date_end=' . rawurlencode($filter_date_end);
		}

		foreach ($results as $result) {
			$orders_count = (int)$result['orders'];
			$products_count = (int)$result['products'];

			$period_query = '&filter_period_year=' . (int)$result['period_year'];

			switch ($filter_group) {
				case 'day':
					$period_query .= '&filter_period_month=' . (int)$result['period_month'];
					$period_query .= '&filter_period_day=' . (int)$result['period_day'];
					break;
				case 'month':
					$period_query .= '&filter_period_month=' . (int)$result['period_month'];
					break;
				case 'year':
					break;
				default:
				case 'week':
					$period_query .= '&filter_period_week=' . (int)$result['period_week'];
					break;
			}

			$data['orders'][] = [
				'date_start'    => date($this->language->get('date_format_short'), strtotime($result['date_start'])),
				'date_end'      => date($this->language->get('date_format_short'), strtotime($result['date_end'])),
				'orders'        => $orders_count,
				'products'      => $products_count,
				'tax'           => $this->currency->format((float)$result['tax'], $this->config->get('config_currency')),
				'total'         => $this->currency->format((float)$result['total'], $this->config->get('config_currency')),
				'orders_href'   => $orders_count ? $this->url->link('extension/opencart/report/sale_order_orders', 'user_token=' . $this->session->data['user_token'] . $period_query . $details_filter_query) : '',
				'products_href' => $products_count ? $this->url->link('extension/opencart/report/sale_order_products', 'user_token=' . $this->session->data['user_token'] . $period_query . $details_filter_query) : ''
			];
		}

		$url = '';

		if (isset($this->request->get['filter_date_start'])) {
			$url .= '&filter_date_start=' . $this->request->get['filter_date_start'];
		}

		if (isset($this->request->get['filter_date_end'])) {
			$url .= '&filter_date_end=' . $this->request->get['filter_date_end'];
		}

		if (isset($this->request->get['filter_group'])) {
			$url .= '&filter_group=' . $this->request->get['filter_group'];
		}

		if ($filter_order_status_ids !== []) {
			$url .= '&filter_order_status_id=' . implode(',', $filter_order_status_ids);
		}

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination'),
			'url'   => $this->url->link('extension/opencart/report/sale_order', 'user_token=' . $this->session->data['user_token'] . '&code=sale_order' . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($order_total) ? (($page - 1) * $this->config->get('config_pagination')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination')) > ($order_total - $this->config->get('config_pagination'))) ? $order_total : ((($page - 1) * $this->config->get('config_pagination')) + $this->config->get('config_pagination')), $order_total, ceil($order_total / $this->config->get('config_pagination')));

		$data['filter_date_start'] = $filter_date_start;
		$data['filter_date_end'] = $filter_date_end;
		$data['filter_group'] = $filter_group;
		$data['filter_order_status_ids'] = $filter_order_status_ids;

		$data['user_token'] = $this->session->data['user_token'];

		return $this->load->view('extension/opencart/report/sale_order_list', $data);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function getSaleOrderRequestFilters(): array {
		if (isset($this->request->get['filter_date_start'])) {
			$filter_date_start = (string)$this->request->get['filter_date_start'];
		} else {
			$filter_date_start = date('Y-m-d', strtotime(date('Y') . '-' . date('m') . '-01'));
		}

		if (isset($this->request->get['filter_date_end'])) {
			$filter_date_end = (string)$this->request->get['filter_date_end'];
		} else {
			$filter_date_end = date('Y-m-d');
		}

		if (isset($this->request->get['filter_group'])) {
			$filter_group = (string)$this->request->get['filter_group'];
		} else {
			$filter_group = 'week';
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
			'filter_date_start'         => $filter_date_start,
			'filter_date_end'           => $filter_date_end,
			'filter_group'              => $filter_group,
			'filter_order_status_ids'   => $filter_order_status_ids
		];
	}
}
