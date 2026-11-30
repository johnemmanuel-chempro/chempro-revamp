<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Report;

use Opencart\Admin\Controller\Report\ExportResponse;

/**
 * Class Product Purchased
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Report
 */
class ProductPurchased extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/report/product_purchased');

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
			'href' => $this->url->link('extension/opencart/report/product_purchased', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/opencart/report/product_purchased.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=report');

		$data['report_product_purchased_status'] = $this->config->get('report_product_purchased_status');
		$data['report_product_purchased_sort_order'] = $this->config->get('report_product_purchased_sort_order');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/report/product_purchased_form', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/opencart/report/product_purchased');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/opencart/report/product_purchased')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			// Setting
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('report_product_purchased', $this->request->post);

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
		$this->load->language('extension/opencart/report/product_purchased');

		$data['list'] = $this->getReport();

		// Order Status
		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		$data['user_token'] = $this->session->data['user_token'];

		$filters = $this->getProductPurchasedRequestFilters();

		$data['filter_date_start'] = $filters['filter_date_start'];
		$data['filter_date_end'] = $filters['filter_date_end'];
		$data['filter_order_status_ids'] = $filters['filter_order_status_ids'];
		$data['filter_product_id'] = $filters['filter_product_id'];

		$data['filter_product'] = '';

		if ($filters['filter_product_id']) {
			$this->load->model('catalog/product');

			$product_info = $this->model_catalog_product->getProduct($filters['filter_product_id']);

			if ($product_info) {
				$data['filter_product'] = $product_info['name'];
			}
		}

		$this->response->setOutput($this->load->view('extension/opencart/report/product_purchased', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('extension/opencart/report/product_purchased');

		$this->response->setOutput($this->getReport());
	}

	/**
	 * @return void
	 */
	public function export(): void {
		$this->load->language('extension/opencart/report/product_purchased');

		if (!$this->user->hasPermission('access', 'extension/opencart/report/product_purchased')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$filters = $this->getProductPurchasedRequestFilters();

		$filter_data = [
			'filter_date_start' => $filters['filter_date_start'],
			'filter_date_end'   => $filters['filter_date_end'],
			'filter_product_id' => $filters['filter_product_id'],
		];

		if ($filters['filter_order_status_ids'] !== []) {
			$filter_data['filter_order_status_ids'] = $filters['filter_order_status_ids'];
		}

		$this->load->model('extension/opencart/report/product_purchased');

		$results = $this->model_extension_opencart_report_product_purchased->getPurchased($filter_data);

		$rows = [];

		foreach ($results as $result) {
			$rows[] = [
				$result['name'],
				$result['model'],
				$result['quantity'],
				$this->currency->format($result['total'], $this->config->get('config_currency')),
			];
		}

		ExportResponse::csv($this->response, 'product_purchased', [
			$this->language->get('column_name'),
			$this->language->get('column_model'),
			$this->language->get('column_quantity'),
			$this->language->get('column_total'),
		], $rows);
	}

	/**
	 * Get Report
	 *
	 * @return string
	 */
	public function getReport(): string {
		$filters = $this->getProductPurchasedRequestFilters();

		$filter_date_start = $filters['filter_date_start'];
		$filter_date_end = $filters['filter_date_end'];
		$filter_order_status_ids = $filters['filter_order_status_ids'];
		$filter_product_id = $filters['filter_product_id'];

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		// Product Purchased
		$data['products'] = [];

		$filter_data = [
			'filter_date_start' => $filter_date_start,
			'filter_date_end'   => $filter_date_end,
			'filter_product_id' => $filter_product_id,
			'start'             => ($page - 1) * $this->config->get('config_pagination'),
			'limit'             => $this->config->get('config_pagination')
		];

		if ($filter_order_status_ids !== []) {
			$filter_data['filter_order_status_ids'] = $filter_order_status_ids;
		}

		$this->load->model('extension/opencart/report/product_purchased');

		$product_total = $this->model_extension_opencart_report_product_purchased->getTotalPurchased($filter_data);

		$results = $this->model_extension_opencart_report_product_purchased->getPurchased($filter_data);

		$orders_filter_query = '';

		if ($filter_date_start !== '') {
			$orders_filter_query .= '&filter_date_start=' . rawurlencode($filter_date_start);
		}

		if ($filter_date_end !== '') {
			$orders_filter_query .= '&filter_date_end=' . rawurlencode($filter_date_end);
		}

		if ($filter_order_status_ids !== []) {
			$orders_filter_query .= '&filter_order_status_id=' . rawurlencode(implode(',', $filter_order_status_ids));
		}

		foreach ($results as $result) {
			$product_id = (int)($result['product_id'] ?? 0);

			$data['products'][] = [
				'product_id'  => $product_id,
				'name'        => $result['name'],
				'model'       => $result['model'],
				'quantity'    => $result['quantity'],
				'total'       => $this->currency->format($result['total'], $this->config->get('config_currency')),
				'orders_href' => $product_id ? $this->url->link('extension/opencart/report/product_purchased_orders', 'user_token=' . $this->session->data['user_token'] . '&product_id=' . $product_id . $orders_filter_query) : ''
			];
		}

		$url = '';

		if (isset($this->request->get['filter_date_start'])) {
			$url .= '&filter_date_start=' . $this->request->get['filter_date_start'];
		}

		if (isset($this->request->get['filter_date_end'])) {
			$url .= '&filter_date_end=' . $this->request->get['filter_date_end'];
		}

		if ($filter_order_status_ids !== []) {
			$url .= '&filter_order_status_id=' . rawurlencode(implode(',', $filter_order_status_ids));
		}

		if (!empty($filter_product_id)) {
			$url .= '&filter_product_id=' . $filter_product_id;
		}

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $product_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination'),
			'url'   => $this->url->link('extension/opencart/report/product_purchased.list', 'user_token=' . $this->session->data['user_token'] . '&code=product_purchased' . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($product_total) ? (($page - 1) * $this->config->get('config_pagination')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination')) > ($product_total - $this->config->get('config_pagination'))) ? $product_total : ((($page - 1) * $this->config->get('config_pagination')) + $this->config->get('config_pagination')), $product_total, ceil($product_total / $this->config->get('config_pagination')));

		$data['filter_date_start'] = $filter_date_start;
		$data['filter_date_end'] = $filter_date_end;
		$data['filter_order_status_ids'] = $filter_order_status_ids;
		$data['filter_product_id'] = $filter_product_id;

		$data['user_token'] = $this->session->data['user_token'];

		return $this->load->view('extension/opencart/report/product_purchased_list', $data);
	}

	/**
	 * Read report filter parameters from the request.
	 *
	 * @return array<string, mixed>
	 */
	private function getProductPurchasedRequestFilters(): array {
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

		if (isset($this->request->get['filter_product_id'])) {
			$filter_product_id = (int)$this->request->get['filter_product_id'];
		} else {
			$filter_product_id = 0;
		}

		return [
			'filter_date_start'       => $filter_date_start,
			'filter_date_end'         => $filter_date_end,
			'filter_order_status_ids' => $filter_order_status_ids,
			'filter_product_id'       => $filter_product_id
		];
	}
}
