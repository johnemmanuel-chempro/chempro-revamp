<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Dashboard;
/**
 * Dashboard widget: total sales (sum of order totals) bar chart.
 *
 * @package Opencart\Admin\Controller\Extension\Opencart\Dashboard
 */
class TotalSalesGraph extends \Opencart\System\Engine\Controller {
	/**
	 * Settings form
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/opencart/dashboard/total_sales_graph');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=dashboard')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/opencart/dashboard/total_sales_graph', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/opencart/dashboard/total_sales_graph.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=dashboard');

		$data['dashboard_total_sales_graph_width'] = $this->config->get('dashboard_total_sales_graph_width');

		$data['columns'] = [];

		for ($i = 3; $i <= 12; $i++) {
			$data['columns'][] = $i;
		}

		$data['dashboard_total_sales_graph_status'] = $this->config->get('dashboard_total_sales_graph_status');
		$data['dashboard_total_sales_graph_sort_order'] = $this->config->get('dashboard_total_sales_graph_sort_order');
		$data['dashboard_total_sales_graph_include_status'] = $this->config->get('dashboard_total_sales_graph_include_status');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/opencart/dashboard/total_sales_graph_form', $data));
	}

	/**
	 * Save settings
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/opencart/dashboard/total_sales_graph');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/opencart/dashboard/total_sales_graph')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('dashboard_total_sales_graph', $this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Dashboard panel HTML
	 *
	 * @return string
	 */
	public function dashboard(): string {
		$this->load->language('extension/opencart/dashboard/total_sales_graph');

		$data['user_token'] = $this->session->data['user_token'];

		return $this->load->view('extension/opencart/dashboard/total_sales_graph_info', $data);
	}

	/**
	 * JSON data for chart (Flot)
	 *
	 * @return void
	 */
	public function chart(): void {
		$this->load->language('extension/opencart/dashboard/total_sales_graph');

		$this->load->model('extension/opencart/dashboard/total_sales_graph');
		$this->load->model('localisation/currency');

		$currency_info = $this->model_localisation_currency->getCurrencyByCode($this->config->get('config_currency'));

		if (!$currency_info) {
			$currency_info = [
				'symbol_left'   => '',
				'symbol_right'  => '',
				'decimal_place' => 2
			];
		}

		$json = [];

		$json['sale'] = [
			'label' => $this->language->get('text_sales'),
			'data'  => []
		];
		$json['xaxis'] = [];
		$json['symbol_left'] = $currency_info['symbol_left'] ?? '';
		$json['symbol_right'] = $currency_info['symbol_right'] ?? '';
		$json['decimal_place'] = isset($currency_info['decimal_place']) ? (int)$currency_info['decimal_place'] : 2;

		if (isset($this->request->get['range']) && $this->request->get['range'] !== '') {
			$range = (string)$this->request->get['range'];
		} else {
			$range = 'last_week';
		}

		if (!in_array($range, ['day', 'week', 'last_week', 'month', 'year'], true)) {
			$range = 'last_week';
		}

		switch ($range) {
			case 'day':
				$results = $this->model_extension_opencart_dashboard_total_sales_graph->getTotalSalesByDay();

				foreach ($results as $key => $value) {
					$json['sale']['data'][] = [$key, $value['total']];
				}

				for ($i = 0; $i < 24; $i++) {
					$json['xaxis'][] = [$i, (string)$i];
				}

				break;
			case 'week':
				$results = $this->model_extension_opencart_dashboard_total_sales_graph->getTotalSalesByWeek();

				foreach ($results as $key => $value) {
					$json['sale']['data'][] = [$key, $value['total']];
				}

				$date_start = strtotime('-' . date('w') . ' days');

				for ($i = 0; $i < 7; $i++) {
					$date = date('Y-m-d', $date_start + ($i * 86400));
					$ts = strtotime($date);

					$json['xaxis'][] = [date('w', $ts), date('D, j M', $ts)];
				}

				break;
			case 'last_week':
				$results = $this->model_extension_opencart_dashboard_total_sales_graph->getTotalSalesByLastWeek();

				foreach ($results as $key => $value) {
					$json['sale']['data'][] = [$key, $value['total']];
				}

				$current_week_start = strtotime('-' . date('w') . ' days');
				$last_week_start = $current_week_start - 7 * 86400;

				for ($i = 0; $i < 7; $i++) {
					$date = date('Y-m-d', $last_week_start + ($i * 86400));
					$ts = strtotime($date);

					$json['xaxis'][] = [date('w', $ts), date('D, j M', $ts)];
				}

				break;
			case 'month':
				$results = $this->model_extension_opencart_dashboard_total_sales_graph->getTotalSalesByMonth();

				foreach ($results as $key => $value) {
					$json['sale']['data'][] = [$key, $value['total']];
				}

				for ($i = 1; $i <= date('t'); $i++) {
					$date = date('Y') . '-' . date('m') . '-' . $i;

					$json['xaxis'][] = [date('j', strtotime($date)), date('d', strtotime($date))];
				}

				break;
			case 'year':
				$results = $this->model_extension_opencart_dashboard_total_sales_graph->getTotalSalesByYear();

				foreach ($results as $key => $value) {
					$json['sale']['data'][] = [$key, $value['total']];
				}

				for ($i = 1; $i <= 12; $i++) {
					$json['xaxis'][] = [$i, date('M', mktime(0, 0, 0, $i, 1, (int)date('Y')))];
				}

				break;
		}

		$json['period_filter'] = $this->getPeriodFilterLabel($range);
		$json['period_dates'] = $this->getPeriodDateRange($range);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Dropdown-style label for the active range.
	 */
	private function getPeriodFilterLabel(string $range): string {
		switch ($range) {
			case 'day':
				return $this->language->get('text_day');
			case 'week':
				return $this->language->get('text_week');
			case 'last_week':
				return $this->language->get('text_last_week');
			case 'month':
				return $this->language->get('text_period_this_month');
			case 'year':
				return $this->language->get('text_period_this_year');
			default:
				return '';
		}
	}

	/**
	 * Concrete calendar span shown next to the filter (same window as the SQL queries).
	 */
	private function getPeriodDateRange(string $range): string {
		switch ($range) {
			case 'day':
				return date('l, j F Y');
			case 'week':
				$week_start = strtotime('-' . date('w') . ' days');

				return $this->formatDateSpan(
					date('Y-m-d', $week_start),
					date('Y-m-d', $week_start + 6 * 86400)
				);
			case 'last_week':
				$current_week_start = strtotime('-' . date('w') . ' days');
				$last_week_start = $current_week_start - 7 * 86400;

				return $this->formatDateSpan(
					date('Y-m-d', $last_week_start),
					date('Y-m-d', $last_week_start + 6 * 86400)
				);
			case 'month':
				return date('F Y');
			case 'year':
				$y = date('Y');

				return $this->formatDateSpan($y . '-01-01', $y . '-12-31');
			default:
				return '';
		}
	}

	/**
	 * @return string e.g. "27 Apr – 3 May 2025"
	 */
	private function formatDateSpan(string $startYmd, string $endYmd): string {
		$t1 = strtotime($startYmd);
		$t2 = strtotime($endYmd);

		if ($t1 === false || $t2 === false) {
			return '';
		}

		$y1 = date('Y', $t1);
		$y2 = date('Y', $t2);

		if ($y1 === $y2) {
			return date('j M', $t1) . ' – ' . date('j M Y', $t2);
		}

		return date('j M Y', $t1) . ' – ' . date('j M Y', $t2);
	}

	/**
	 * Default settings when extension is installed from Extensions → Dashboard
	 *
	 * @return void
	 */
	public function install(): void {
		$this->load->model('setting/setting');

		$this->model_setting_setting->editSetting('dashboard_total_sales_graph', [
			'dashboard_total_sales_graph_width'            => '12',
			'dashboard_total_sales_graph_status'           => '1',
			'dashboard_total_sales_graph_sort_order'       => '7',
			'dashboard_total_sales_graph_include_status'   => ''
		]);
	}
}
