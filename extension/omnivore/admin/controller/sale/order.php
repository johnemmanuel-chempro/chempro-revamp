<?php
namespace Opencart\Admin\Controller\Extension\Omnivore\Sale;

class Order extends \Opencart\System\Engine\Controller {
	/** @var array<string, string>|null */
	private ?array $omnivore_status_name_map = null;

	/**
	 * Appends one entry to storage/logs/omnivore_push_audit.log identifying the admin user that ran this push action.
	 *
	 * @param string                                               $action  short verb, e.g. "order.history.add", "order.mark_processed"
	 * @param string                                               $status  "success" | "failed" | "skipped" | "partial" | "denied"
	 * @param string                                               $message optional human-readable detail
	 * @param array<string, scalar|array<int|string, scalar>|null> $context extra structured details (retailer, omnivore_order_id, status_label, ...)
	 */
	private function auditOmnivorePush(string $action, string $status, string $message = '', array $context = []): void {
		$class = '\Opencart\System\Library\Extension\Omnivore\OmnivoreAuditLog';

		if (!class_exists($class, false)) {
			$file = DIR_EXTENSION . 'omnivore/system/library/omnivore_audit_log.php';

			if (is_file($file)) {
				require_once $file;
			}

			if (!class_exists($class, false)) {
				return;
			}
		}

		\Opencart\System\Library\Extension\Omnivore\OmnivoreAuditLog::record(
			$action,
			$status,
			$message,
			$context,
			\Opencart\System\Library\Extension\Omnivore\OmnivoreAuditLog::actorFromUser(
				$this->user ?? null,
				$this->request ?? null
			)
		);
	}

	public function index(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		if (
			!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->load->controller('extension/omnivore/module/omnivore_api_connector.ensureAdminMenu');

		$this->load->language('sale/order');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');
		$this->load->language('extension/omnivore/sale/order');
		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		$filter_order_id_input = isset($this->request->get['filter_order_id']) ? trim((string)$this->request->get['filter_order_id']) : '';
		$filter_order_id = 0;
		if ($filter_order_id_input !== '' && ctype_digit($filter_order_id_input)) {
			$filter_order_id = (int)$filter_order_id_input;
		}

		$filter_search = isset($this->request->get['filter_search']) ? trim((string)$this->request->get['filter_search']) : '';
		$filter_order_number = isset($this->request->get['filter_order_number']) ? trim((string)$this->request->get['filter_order_number']) : '';
		$filter_customer = isset($this->request->get['filter_customer']) ? trim((string)$this->request->get['filter_customer']) : '';
		$filter_item = isset($this->request->get['filter_item']) ? trim((string)$this->request->get['filter_item']) : '';
		$filter_status = isset($this->request->get['filter_status']) ? trim((string)$this->request->get['filter_status']) : '';

		$filter_total_min = '';
		if (isset($this->request->get['filter_total_min']) && $this->request->get['filter_total_min'] !== '') {
			$tm = trim((string)$this->request->get['filter_total_min']);
			if ($tm !== '' && is_numeric($tm)) {
				$filter_total_min = (string)(float)$tm;
			}
		}

		$filter_total_max = '';
		if (isset($this->request->get['filter_total_max']) && $this->request->get['filter_total_max'] !== '') {
			$tx = trim((string)$this->request->get['filter_total_max']);
			if ($tx !== '' && is_numeric($tx)) {
				$filter_total_max = (string)(float)$tx;
			}
		}

		$filter_date_from = '';
		if (!empty($this->request->get['filter_date_from'])) {
			$df = trim((string)$this->request->get['filter_date_from']);
			if ($df !== '') {
				$dt_from = \DateTimeImmutable::createFromFormat('Y-m-d', $df);
				if ($dt_from !== false && $dt_from->format('Y-m-d') === $df) {
					$filter_date_from = $df;
				}
			}
		}

		$filter_date_to = '';
		if (!empty($this->request->get['filter_date_to'])) {
			$dto_raw = trim((string)$this->request->get['filter_date_to']);
			if ($dto_raw !== '') {
				$dt_to = \DateTimeImmutable::createFromFormat('Y-m-d', $dto_raw);
				if ($dt_to !== false && $dt_to->format('Y-m-d') === $dto_raw) {
					$filter_date_to = $dto_raw;
				}
			}
		}

		$sort = $this->request->get['sort'] ?? 'oao.omnivore_order_id';
		$order = $this->request->get['order'] ?? 'DESC';
		$page = isset($this->request->get['page']) ? (int)$this->request->get['page'] : 1;

		$filter_query = '';
		if ($filter_order_id > 0) {
			$filter_query .= '&filter_order_id=' . $filter_order_id;
		}
		if ($filter_search !== '') {
			$filter_query .= '&filter_search=' . urlencode($filter_search);
		}
		if ($filter_order_number !== '') {
			$filter_query .= '&filter_order_number=' . urlencode($filter_order_number);
		}
		if ($filter_customer !== '') {
			$filter_query .= '&filter_customer=' . urlencode($filter_customer);
		}
		if ($filter_item !== '') {
			$filter_query .= '&filter_item=' . urlencode($filter_item);
		}
		if ($filter_total_min !== '') {
			$filter_query .= '&filter_total_min=' . urlencode($filter_total_min);
		}
		if ($filter_total_max !== '') {
			$filter_query .= '&filter_total_max=' . urlencode($filter_total_max);
		}
		if ($filter_status !== '') {
			$filter_query .= '&filter_status=' . urlencode($filter_status);
		}
		if ($filter_date_from !== '') {
			$filter_query .= '&filter_date_from=' . urlencode($filter_date_from);
		}
		if ($filter_date_to !== '') {
			$filter_query .= '&filter_date_to=' . urlencode($filter_date_to);
		}

		$url = $filter_query;
		foreach (['sort', 'order', 'page'] as $param) {
			if (isset($this->request->get[$param]) && $this->request->get[$param] !== '') {
				$url .= '&' . $param . '=' . urlencode((string)$this->request->get[$param]);
			}
		}

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_amazon_order'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', 'user_token=' . $this->session->data['user_token'])
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$filter_data = [
			'retailer_code' => $retailer,
			'filter_order_id' => $filter_order_id > 0 ? $filter_order_id : '',
			'filter_search' => $filter_search,
			'filter_order_number' => $filter_order_number,
			'filter_customer' => $filter_customer,
			'filter_item' => $filter_item,
			'filter_total_min' => $filter_total_min,
			'filter_total_max' => $filter_total_max,
			'filter_status' => $filter_status,
			'filter_date_from' => $filter_date_from,
			'filter_date_to' => $filter_date_to,
			'sort' => $sort,
			'order' => $order,
			'start' => ($page - 1) * (int)$this->config->get('config_pagination_admin'),
			'limit' => (int)$this->config->get('config_pagination_admin')
		];

		$results = $this->model_extension_omnivore_sale_api_order->getOrders($filter_data);
		$order_total = $this->model_extension_omnivore_sale_api_order->getTotalOrders($filter_data);

		$query = $filter_query;
		$can_modify_orders = $this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector');

		$data['orders'] = [];
		foreach ($results as $result) {
			$rid = (int)($result['retailer_order_id'] ?? 0);
			$cc = trim((string)($result['currency_code'] ?? ''));
			if ($cc === '') {
				$cc = (string)$this->config->get('config_currency');
			}

			$oid = (int)($result['omnivore_order_id'] ?? 0);
			$view = '';
			if ($oid > 0 && $retailer !== '') {
				$view = $this->url->link(
					'extension/omnivore/sale/order.info',
					'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $oid . $query
				);
			}

			$view_oc = '';
			if ($rid > 0) {
				$view_oc = $this->url->link(
					'sale/order.info',
					'user_token=' . $this->session->data['user_token'] . '&order_id=' . $rid . $query
				);
			}

			$status_lc = $this->normalizeOmnivoreListStatus((string)($result['status'] ?? ''));
			$can_print_invoice = $oid > 0 && in_array($status_lc, ['created', 'pending-retailer-confirmation'], true);
			$can_reprint_invoice = $oid > 0 && in_array($status_lc, $this->model_extension_omnivore_sale_api_order->getReprintableOrderStatuses(), true);
			$reprint_invoice = '';
			if ($can_reprint_invoice) {
				$reprint_invoice = $this->url->link(
					'extension/omnivore/module/omnivore_api_connector.reprintInvoice',
					'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $oid
				);
			}

			$data['orders'][] = [
				'omnivore_order_id'         => $oid,
				'status_code'               => $status_lc,
				'marketplace_code'          => (string)($result['marketplace_code'] ?? ''),
				'order_number'              => (string)($result['order_number'] ?? ''),
				'customer'                  => (string)($result['customer_name'] ?? ''),
				'order_status'              => $this->formatOmnivoreHistoryStatusLabel((string)($result['status'] ?? '')),
				'can_print'                 => $can_print_invoice,
				'can_print_invoice'         => $can_print_invoice,
				'can_reprint_invoice'       => $can_reprint_invoice,
				'reprint_invoice'           => $reprint_invoice,
				'can_mark_processed_row'    => $can_modify_orders && $oid > 0 && $status_lc === 'invoiced',
				'can_mark_processed_and_label_row' => $can_modify_orders && $oid > 0 && !$this->isProcessedOmnivoreStatus($status_lc) && $this->canProcessAndPrintLabelStatus($status_lc),
				'can_mark_shipped'          => $can_modify_orders && $oid > 0 && in_array($status_lc, ['processed', 'local:11', 'processed-print-label', 'shippit-label-ready', 'shipment-failed'], true),
				'total'                     => $this->currency->format((float)($result['total'] ?? 0), $cc, 0),
				'date_added'                => !empty($result['created_unix']) ? date($this->language->get('date_format_short'), (int)$result['created_unix']) : (string)($result['created_api'] ?? ''),
				'date_synced'               => !empty($result['date_synced']) ? date($this->language->get('date_format_short'), (int)$result['date_synced']) : '',
				'retailer_order_id'         => $rid,
				'view'                      => $view,
				'view_oc'                   => $view_oc
			];
		}

		$url_sort = $query . '&order=' . ($order == 'ASC' ? 'DESC' : 'ASC');
		$data['sort_order_id'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . '&sort=oao.omnivore_order_id' . $url_sort);
		$data['sort_marketplace'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . '&sort=oao.marketplace_code' . $url_sort);
		$data['sort_order_number'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . '&sort=oao.order_number' . $url_sort);
		$data['sort_customer'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . '&sort=oao.customer_name' . $url_sort);
		$data['sort_status'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . '&sort=oao.status' . $url_sort);
		$data['sort_total'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . '&sort=oao.total' . $url_sort);
		$data['sort_date_added'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . '&sort=oao.created_unix' . $url_sort);
		$data['sort_date_synced'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . '&sort=oao.date_synced' . $url_sort);

		$limit = (int)$this->config->get('config_pagination_admin');
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link(
				'extension/omnivore/module/omnivore_api_connector.orders',
				'user_token=' . $this->session->data['user_token'] . $query . '&sort=' . $sort . '&order=' . $order . '&page={page}'
			)
		]);
		$data['results'] = sprintf(
			$this->language->get('text_pagination'),
			($order_total) ? (($page - 1) * $limit) + 1 : 0,
			((($page - 1) * $limit) > ($order_total - $limit)) ? $order_total : ((($page - 1) * $limit) + $limit),
			$order_total,
			ceil($order_total / $limit)
		);

		$status_query = [];
		foreach ([
			'filter_order_id'     => $filter_order_id > 0 ? (string)$filter_order_id : '',
			'filter_search'       => $filter_search,
			'filter_order_number' => $filter_order_number,
			'filter_customer'     => $filter_customer,
			'filter_item'         => $filter_item,
			'filter_total_min'    => $filter_total_min,
			'filter_total_max'    => $filter_total_max,
			'filter_date_from'    => $filter_date_from,
			'filter_date_to'      => $filter_date_to,
			'sort'                => (string)($this->request->get['sort'] ?? ''),
			'order'               => (string)($this->request->get['order'] ?? '')
		] as $param => $value) {
			if ($value !== '') {
				$status_query[] = $param . '=' . rawurlencode($value);
			}
		}
		$status_query_string = $status_query ? '&' . implode('&', $status_query) : '';
		$data['status_counts_all'] = $this->url->link(
			'extension/omnivore/module/omnivore_api_connector.orders',
			'user_token=' . $this->session->data['user_token'] . $status_query_string
		);
		$data['status_counts'] = [];
		if ($retailer !== '') {
			foreach ($this->model_extension_omnivore_sale_api_order->getOrderCountsByStatus($retailer) as $row) {
				$code = (string)$row['status'];
				if ($code === '' || (int)$row['total'] < 1) {
					continue;
				}
				$data['status_counts'][] = [
					'status' => $code,
					'name'   => $this->formatOmnivoreHistoryStatusLabel($code),
					'total'  => (int)$row['total'],
					'color'  => $this->omnivoreStatusCountColor($code),
					'href'   => $this->url->link(
						'extension/omnivore/module/omnivore_api_connector.orders',
						'user_token=' . $this->session->data['user_token'] . $status_query_string . '&filter_status=' . rawurlencode($code)
					)
				];
			}
		}
		$data['status_filter_label'] = '';
		$data['status_filter_color'] = '#6c757d';
		if ($filter_status !== '' && !str_contains($filter_status, ',')) {
			$data['status_filter_label'] = $this->formatOmnivoreHistoryStatusLabel($filter_status);
			$data['status_filter_color'] = $this->omnivoreStatusCountColor($filter_status);
		} elseif (str_contains($filter_status, ',')) {
			$data['status_filter_label'] = $this->language->get('text_filter_status_group');
		}
		$data['text_status_all'] = $this->language->get('text_status_all');

		$data['omnivore_statuses'] = [];
		$seen_status = [];
		foreach ($this->getOmnivoreHistoryStatuses() as $code) {
			$seen_status[$code] = true;
			$data['omnivore_statuses'][] = [
				'status' => $code,
				'name'   => $this->formatOmnivoreHistoryStatusLabel($code)
			];
		}
		if ($retailer !== '') {
			foreach ($this->model_extension_omnivore_sale_api_order->getDistinctStatuses($retailer) as $row) {
				$code = (string)($row['status'] ?? '');
				if ($code === '' || isset($seen_status[$code])) {
					continue;
				}
				$seen_status[$code] = true;
				$data['omnivore_statuses'][] = [
					'status' => $code,
					'name'   => $this->formatOmnivoreHistoryStatusLabel($code)
				];
			}
		}

		$data['filter_order_id'] = $filter_order_id_input;
		$data['filter_search'] = $filter_search;
		$data['filter_order_number'] = $filter_order_number;
		$data['filter_customer'] = $filter_customer;
		$data['filter_item'] = $filter_item;
		$data['filter_total_min'] = $filter_total_min;
		$data['filter_total_max'] = $filter_total_max;
		$data['filter_status'] = $filter_status;
		$data['filter_status_multiple'] = str_contains($filter_status, ',');
		$data['text_filter_status_group'] = $this->language->get('text_filter_status_group');
		$data['filter_date_from'] = $filter_date_from;
		$data['filter_date_to'] = $filter_date_to;
		$data['filters_advanced_open'] = (
			$filter_date_from !== ''
			|| $filter_date_to !== ''
			|| $filter_total_min !== ''
			|| $filter_total_max !== ''
			|| $filter_item !== ''
			|| $filter_customer !== ''
			|| $filter_order_number !== ''
			|| $filter_order_id_input !== ''
		);
		$data['sort'] = $sort;
		$data['order'] = $order;
		$data['user_token'] = $this->session->data['user_token'];
		$data['retailer_code'] = $retailer;

		$data['heading_title'] = $this->language->get('heading_title');
		$data['text_list'] = $this->language->get('text_list');
		$data['text_no_results'] = $this->language->get('text_no_results');
		$data['text_filter'] = $this->language->get('text_filter');
		$data['button_filter'] = $this->language->get('button_filter');
		$data['button_view'] = $this->language->get('button_view');
		$data['button_sync_omnivore_orders'] = $this->language->get('button_sync_omnivore_orders');
		$data['text_omnivore_order_sync_hint'] = $this->language->get('text_omnivore_order_sync_hint');
		$data['button_sample_omnivore_orders'] = $this->language->get('button_sample_omnivore_orders');
		$data['text_omnivore_order_sample_hint'] = $this->language->get('text_omnivore_order_sample_hint');
		
		$data['column_omnivore_id'] = $this->language->get('column_omnivore_id');
		$data['column_marketplace'] = $this->language->get('column_marketplace');
		$data['column_order_number'] = $this->language->get('column_order_number');
		$data['column_customer'] = $this->language->get('column_customer');
		$data['column_status'] = $this->language->get('column_status');
		$data['column_total'] = $this->language->get('column_total');
		$data['column_date_added'] = $this->language->get('column_date_added');
		$data['column_synced'] = $this->language->get('column_synced');
		$data['column_action'] = $this->language->get('column_action');
		$data['column_select'] = $this->language->get('column_select');
		$data['button_print'] = $this->language->get('button_print');
		$data['button_last_printed'] = $this->language->get('button_last_printed');
		$data['text_print_menu_batch'] = $this->language->get('text_print_menu_batch');
		$data['text_print_menu_selected'] = $this->language->get('text_print_menu_selected');
		$data['button_print_selected'] = $this->language->get('button_print_selected');
		$data['text_print_selected_title'] = $this->language->get('text_print_selected_title');
		$data['text_print_selected_confirm'] = $this->language->get('text_print_selected_confirm');
		$data['button_print_checked'] = $this->language->get('button_print_checked');
		$data['text_print_checked_title'] = $this->language->get('text_print_checked_title');
		$data['text_print_checked_confirm'] = $this->language->get('text_print_checked_confirm');
		$data['error_print_no_selection'] = $this->language->get('error_print_no_selection');
		$data['error_print_page_none'] = $this->language->get('error_print_page_none');
		$data['button_delete'] = $this->language->get('button_delete');
		$data['text_confirm_delete'] = $this->language->get('text_confirm_delete_omnivore_orders');
		$data['error_delete_no_selection'] = $this->language->get('error_delete_no_selection');

		$data['entry_order_id'] = $this->language->get('entry_omnivore_order_id');
		$data['entry_order_number'] = $this->language->get('entry_order_number');
		$data['entry_customer'] = $this->language->get('entry_customer');
		$data['entry_omnivore_status'] = $this->language->get('entry_omnivore_status');
		$data['entry_date_from'] = $this->language->get('entry_date_from');
		$data['entry_date_to'] = $this->language->get('entry_date_to');
		$data['text_filter_search_placeholder'] = $this->language->get('text_filter_search_placeholder');
		$data['button_filters'] = $this->language->get('button_filters');
		$data['button_search'] = $this->language->get('button_search');
		$data['text_date_range'] = $this->language->get('text_date_range');
		$data['text_total_range'] = $this->language->get('text_total_range');
		$data['entry_total_min'] = $this->language->get('entry_total_min');
		$data['entry_total_max'] = $this->language->get('entry_total_max');
		$data['text_item_keyword_placeholder'] = $this->language->get('text_item_keyword_placeholder');
		$data['button_apply_filter'] = $this->language->get('button_apply_filter');
		$data['text_clear_all_filters'] = $this->language->get('text_clear_all_filters');
		$data['text_clear'] = $this->language->get('text_clear');
		$data['entry_order_status_list'] = $this->language->get('entry_order_status_list');
		$data['button_view_oc_order'] = $this->language->get('button_view_oc_order');
		$data['button_more_actions'] = $this->language->get('button_more_actions');
		$data['button_mark_processed'] = $this->language->get('button_mark_processed');
		$data['button_mark_processed_and_label'] = $this->language->get('button_mark_processed_and_label');
		$data['text_mark_processed_and_label_title'] = $this->language->get('text_mark_processed_and_label_title');
		$data['text_mark_processed_and_label_help'] = $this->language->get('text_mark_processed_and_label_help');
		$data['text_mark_processed_and_label_loading'] = $this->language->get('text_mark_processed_and_label_loading');
		$data['entry_mark_processed_and_label_order_id'] = $this->language->get('entry_mark_processed_and_label_order_id');
		$data['text_confirm_mark_processed_and_label_row'] = $this->language->get('text_confirm_mark_processed_and_label_row');
		$data['error_mark_processed_and_label_request'] = $this->language->get('error_mark_processed_and_label_request');
		$data['button_print_invoice'] = $this->language->get('button_print_invoice');
		$data['button_reprint_invoice'] = $this->language->get('button_reprint_invoice');
		$data['button_reprint_selected'] = $this->language->get('button_reprint_selected');
		$data['text_reprint_selected_title'] = $this->language->get('text_reprint_selected_title');
		$data['text_reprint_selected_confirm'] = $this->language->get('text_reprint_selected_confirm');
		$data['error_reprint_no_selection'] = $this->language->get('error_reprint_no_selection');
		$data['button_mark_shipped'] = $this->language->get('button_mark_shipped');
		$data['text_confirm_print_invoice'] = $this->language->get('text_confirm_print_invoice');
		$data['text_confirm_mark_processed_row'] = $this->language->get('text_confirm_mark_processed_row');
		$data['text_confirm_mark_shipped'] = $this->language->get('text_confirm_mark_shipped');
		$data['text_mark_processed_title'] = $this->language->get('text_mark_processed_title');
		$data['entry_mark_processed_order_id'] = $this->language->get('entry_mark_processed_order_id');
		$data['text_status_processed'] = $this->formatOmnivoreHistoryStatusLabel('processed');
		$data['text_status_processed_print_label'] = $this->formatOmnivoreHistoryStatusLabel('local:11');
		$data['mark_shipped_omnivore_action'] = $this->url->link(
			'extension/omnivore/sale/order.markShippedOmnivore',
			'user_token=' . $this->session->data['user_token']
		);

		foreach ([
			'help_heading_instructions',
			'help_heading_uses',
			'help_heading_notes',
			'help_processed_ins_1',
			'help_processed_ins_2',
			'help_processed_use',
			'help_processed_note',
			'help_process_label_ins_1',
			'help_process_label_ins_2',
			'help_process_label_use',
			'help_process_label_note',
			'help_print_ins_1',
			'help_print_ins_2',
			'help_print_use',
			'help_print_note',
			'help_print_checked_ins_1',
			'help_print_checked_ins_2',
			'help_print_checked_use',
			'help_print_checked_note',
			'help_reprint_ins_1',
			'help_reprint_ins_2',
			'help_reprint_use',
			'help_reprint_note',
			'help_sync_ins_1',
			'help_sync_ins_2',
			'help_sync_use',
			'help_sync_note',
			'help_delete_ins_1',
			'help_delete_ins_2',
			'help_delete_use',
			'help_delete_note'
		] as $help_key) {
			$data[$help_key] = $this->language->get($help_key);
		}

		$data['route_omnivore_orders_list'] = 'extension/omnivore/module/omnivore_api_connector.orders';

		$data['filter_action'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token']);
		$data['filter_clear'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token']);
		$data['sync_action'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.syncOmnivoreOrders', 'user_token=' . $this->session->data['user_token']);
		$data['print_all_new'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.printAllNew', 'user_token=' . $this->session->data['user_token']);
		$data['last_printed'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.getLastPrinted', 'user_token=' . $this->session->data['user_token']);
		$data['reprint_selected'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.reprintSelected', 'user_token=' . $this->session->data['user_token']);
		$data['can_sync_omnivore_orders'] = $this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector');
		$data['can_mark_processed'] = $this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector');
		$data['can_delete_omnivore_orders'] = $this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector');
		$data['delete'] = $this->url->link('extension/omnivore/sale/order.delete', 'user_token=' . $this->session->data['user_token']);
		$data['list_return_hidden'] = [];
		foreach (['filter_order_id', 'filter_search', 'filter_order_number', 'filter_customer', 'filter_item', 'filter_total_min', 'filter_total_max', 'filter_status', 'filter_date_from', 'filter_date_to', 'sort', 'order', 'page'] as $param) {
			$value = '';
			if ($param === 'filter_order_id') {
				$value = $filter_order_id_input;
			} elseif ($param === 'filter_search') {
				$value = $filter_search;
			} elseif ($param === 'filter_order_number') {
				$value = $filter_order_number;
			} elseif ($param === 'filter_customer') {
				$value = $filter_customer;
			} elseif ($param === 'filter_item') {
				$value = $filter_item;
			} elseif ($param === 'filter_total_min') {
				$value = $filter_total_min;
			} elseif ($param === 'filter_total_max') {
				$value = $filter_total_max;
			} elseif ($param === 'filter_status') {
				$value = $filter_status;
			} elseif ($param === 'filter_date_from') {
				$value = $filter_date_from;
			} elseif ($param === 'filter_date_to') {
				$value = $filter_date_to;
			} elseif ($param === 'sort') {
				$value = (string)$sort;
			} elseif ($param === 'order') {
				$value = (string)$order;
			} elseif ($param === 'page') {
				$value = (string)$page;
			}
			if ($value !== '') {
				$data['list_return_hidden'][] = [
					'name'  => 'return_' . $param,
					'value' => $value
				];
			}
		}
		$data['mark_processed_omnivore_action'] = $this->url->link(
			'extension/omnivore/sale/order.markProcessedOmnivore',
			'user_token=' . $this->session->data['user_token']
		);
		$data['mark_processed_and_label_action'] = $this->url->link(
			'extension/omnivore/sale/order.markProcessedAndPrintLabelOmnivore',
			'user_token=' . $this->session->data['user_token']
		);
		$data['print_shippit_label_action'] = $this->url->link(
			'extension/omnivore/sale/order.printShippitLabelOmnivore',
			'user_token=' . $this->session->data['user_token']
		);

		if (isset($this->session->data['error'])) {
			$data['error_warning'] = $this->session->data['error'];
			unset($this->session->data['error']);
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		if ($retailer === '') {
			$data['error_warning'] = ($data['error_warning'] !== '' ? $data['error_warning'] . ' ' : '') . $this->language->get('error_omnivore_order_sync_credentials');
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/sale/order', $data));
	}

	public function info(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		if (
			!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->load->controller('extension/omnivore/module/omnivore_api_connector.ensureAdminMenu');

		$this->load->language('sale/order');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');
		$this->load->language('extension/omnivore/sale/order');

		$omnivore_order_id = isset($this->request->get['omnivore_order_id']) ? (int)$this->request->get['omnivore_order_id'] : 0;
		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		$query = '';
		foreach (['filter_order_id', 'filter_search', 'filter_order_number', 'filter_customer', 'filter_item', 'filter_total_min', 'filter_total_max', 'filter_status', 'filter_date_from', 'filter_date_to', 'sort', 'order', 'page'] as $param) {
			if (isset($this->request->get[$param]) && $this->request->get[$param] !== '') {
				$query .= '&' . $param . '=' . urlencode((string)$this->request->get[$param]);
			}
		}

		if ($omnivore_order_id < 1 || $retailer === '') {
			$this->session->data['error'] = $this->language->get('error_omnivore_order_not_found');
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $query, true));

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$row = $this->model_extension_omnivore_sale_api_order->getOrderByRetailerAndId($retailer, $omnivore_order_id);

		if ($row === []) {
			$this->session->data['error'] = $this->language->get('error_omnivore_order_not_found');
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $query, true));

			return;
		}

		if (isset($this->session->data['error'])) {
			$data['error_warning'] = (string)$this->session->data['error'];
			unset($this->session->data['error']);
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->session->data['success'])) {
			$data['success'] = (string)$this->session->data['success'];
			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$this->document->setTitle(sprintf($this->language->get('text_omnivore_order_info_title'), (string)$omnivore_order_id));

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_amazon_order'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', 'user_token=' . $this->session->data['user_token'])
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $query)
		];
		$data['breadcrumbs'][] = [
			'text' => sprintf($this->language->get('text_omnivore_order_info_title'), (string)$omnivore_order_id),
			'href' => $this->url->link(
				'extension/omnivore/sale/order.info',
				'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $query
			)
		];

		$data['back'] = $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $query);

		$payload = [];
		if (!empty($row['payload']) && is_string($row['payload'])) {
			$decoded = json_decode($row['payload'], true);
			$payload = is_array($decoded) ? $decoded : [];
		}

		$data['payment_address_lines'] = $this->extractOmnivoreAddressLines($this->omnivoreOrderAddressFromPayload($payload, 'payment'));
		$data['shipping_address_lines'] = $this->extractOmnivoreAddressLines($this->omnivoreOrderAddressFromPayload($payload, 'shipping'));
		$data['omnivore_billing_form'] = $this->flattenOmnivoreAddressForForm($this->omnivoreOrderAddressFromPayload($payload, 'payment'));
		$data['omnivore_shipping_form'] = $this->flattenOmnivoreAddressForForm($this->omnivoreOrderAddressFromPayload($payload, 'shipping'));

		$this->load->model('localisation/country');
		$this->load->model('localisation/zone');
		$data['countries'] = [];
		foreach ($this->model_localisation_country->getCountries() as $c) {
			$data['countries'][] = [
				'country_id' => (int)($c['country_id'] ?? 0),
				'name'       => (string)($c['name'] ?? '')
			];
		}

		$data['omnivore_billing_country_id'] = $this->resolveOmnivoreCountryIdFromIso2((string)($data['omnivore_billing_form']['country_code'] ?? ''));
		$data['omnivore_billing_zone_id'] = $this->resolveOmnivoreZoneId(
			$data['omnivore_billing_country_id'],
			(string)($data['omnivore_billing_form']['state'] ?? '')
		);
		$data['omnivore_billing_zones'] = $data['omnivore_billing_country_id'] > 0
			? $this->model_localisation_zone->getZonesByCountryId($data['omnivore_billing_country_id'])
			: [];

		$data['omnivore_shipping_country_id'] = $this->resolveOmnivoreCountryIdFromIso2((string)($data['omnivore_shipping_form']['country_code'] ?? ''));
		$data['omnivore_shipping_zone_id'] = $this->resolveOmnivoreZoneId(
			$data['omnivore_shipping_country_id'],
			(string)($data['omnivore_shipping_form']['state'] ?? '')
		);
		$data['omnivore_shipping_zones'] = $data['omnivore_shipping_country_id'] > 0
			? $this->model_localisation_zone->getZonesByCountryId($data['omnivore_shipping_country_id'])
			: [];

		$data['url_country_zone_json'] = str_replace('&amp;', '&', $this->url->link('localisation/country.country', 'user_token=' . $this->session->data['user_token'], true));

		$rid = (int)($row['retailer_order_id'] ?? 0);
		$data['view_oc'] = $rid > 0
			? $this->url->link('sale/order.info', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $rid . $query)
			: '';

		$shipping_method_display = '';
		if ($rid > 0) {
			$this->load->model('sale/order');
			$oc_order = $this->model_sale_order->getOrder($rid);
			if ($oc_order !== []) {
				$shipping_method_display = $this->formatOpenCartShippingMethodLabel($oc_order);
			}
		}
		if ($shipping_method_display === '') {
			$shipping_method_display = $this->formatOmnivorePayloadShippingMethod($payload);
		}

		$cc = trim((string)($row['currency_code'] ?? ''));
		if ($cc === '') {
			$cc = (string)$this->config->get('config_currency');
		}

		$data['summary'] = [
			'omnivore_order_id' => (int)($row['omnivore_order_id'] ?? 0),
			'retailer_code'     => (string)($row['retailer_code'] ?? ''),
			'marketplace_code'  => (string)($row['marketplace_code'] ?? ''),
			'order_number'      => (string)($row['order_number'] ?? ''),
			'shipping_method'   => $shipping_method_display,
			'status'            => $this->formatOmnivoreHistoryStatusLabel((string)($row['status'] ?? '')),
			'customer_name'     => (string)($row['customer_name'] ?? ''),
			'total'             => $this->currency->format((float)($row['total'] ?? 0), $cc, 0),
			'created_display'   => !empty($row['created_unix']) ? date($this->language->get('date_format_short'), (int)$row['created_unix']) : (string)($row['created_api'] ?? ''),
			'synced_display'    => !empty($row['date_synced']) ? date($this->language->get('date_format_short'), (int)$row['date_synced']) : ''
		];

		$data['summary_rows'] = [
			['label' => $this->language->get('column_omnivore_id'), 'value' => (string)$data['summary']['omnivore_order_id']],
			['label' => $this->language->get('text_retailer_code'), 'value' => $data['summary']['retailer_code']],
			['label' => $this->language->get('column_marketplace'), 'value' => $data['summary']['marketplace_code']],
			['label' => $this->language->get('column_order_number'), 'value' => $data['summary']['order_number']],
			['label' => $this->language->get('column_shipping_method'), 'value' => $data['summary']['shipping_method'] !== '' ? $data['summary']['shipping_method'] : '—'],
			['label' => $this->language->get('column_status'), 'value' => $data['summary']['status']],
			['label' => $this->language->get('column_customer'), 'value' => $data['summary']['customer_name']],
			['label' => $this->language->get('column_total'), 'value' => $data['summary']['total']],
			['label' => $this->language->get('column_date_added'), 'value' => $data['summary']['created_display']],
			['label' => $this->language->get('column_synced'), 'value' => $data['summary']['synced_display']]
		];

		$products = $this->model_extension_omnivore_sale_api_order->getOrderProducts($retailer, $omnivore_order_id);
		if ($products !== []) {
			$data['line_items'] = [];
			foreach ($products as $p) {
				$opts = [];
				foreach ($this->model_extension_omnivore_sale_api_order->getOrderOptionsForProduct((int)($p['omnivore_api_order_product_id'] ?? 0)) as $o) {
					$opts[] = [
						'name'  => (string)($o['name'] ?? ''),
						'value' => (string)($o['value'] ?? '')
					];
				}

				$data['line_items'][] = [
					'sku'         => (string)($p['model'] ?? ''),
					'title'       => (string)($p['name'] ?? ''),
					'name'        => (string)($p['name'] ?? ''),
					'quantity'    => (string)($p['quantity'] ?? ''),
					'unit_price'  => $this->currency->format((float)($p['price'] ?? 0), $cc, 0),
					'line_total'  => $this->currency->format((float)($p['total'] ?? 0), $cc, 0),
					'options'     => $opts
				];
			}
		} else {
			$data['line_items'] = $this->extractOmnivoreLineItemsForInfo($payload);
		}

		$data['order_totals'] = [];
		foreach ($this->model_extension_omnivore_sale_api_order->getOrderTotals($retailer, $omnivore_order_id) as $t) {
			$data['order_totals'][] = [
				'title' => (string)($t['title'] ?? ''),
				'text'  => $this->currency->format((float)($t['value'] ?? 0), $cc, 0)
			];
		}

		$omnivore_history_statuses = $this->getOmnivoreHistoryStatuses();
		$data['order_statuses'] = [];
		foreach ($omnivore_history_statuses as $name) {
			if ($name === 'refunded-online') {
				continue;
			}

			$data['order_statuses'][] = [
				'order_status_id' => $name,
				'name'            => $this->formatOmnivoreHistoryStatusLabel($name)
			];
		}

		$history_rows = $this->model_extension_omnivore_sale_api_order->getOrderHistory($retailer, $omnivore_order_id);
		$data['refund'] = $this->buildOmnivoreRefundTabData($row, $history_rows, $cc);

		$data['order_history'] = [];
		foreach ($history_rows as $h) {
			$ts = strtotime((string)($h['date_added'] ?? ''));
			$status_display = trim((string)($h['status_label'] ?? ''));
			if ($status_display !== '') {
				$status_display = $this->formatOmnivoreHistoryStatusLabel($status_display);
			}
			if ($status_display === '') {
				$hid = (int)($h['order_status_id'] ?? 0);
				$status_display = $hid > 0
					? sprintf($this->language->get('text_omnivore_order_status_id_missing'), $hid)
					: '—';
			}
			$data['order_history'][] = [
				'date_added'   => $ts ? date($this->language->get('date_format_short'), $ts) : (string)($h['date_added'] ?? ''),
				'order_status' => $status_display,
				'comment'      => (string)($h['comment'] ?? ''),
				'user'         => $this->formatOmnivoreHistoryUser($h)
			];
		}

		$data['shippit_push_in_history'] = $this->model_extension_omnivore_sale_api_order->orderHistoryHasShippitPush($retailer, $omnivore_order_id);
		$confirm_msg = $this->language->get('text_confirm_reprocess_shippit');
		$enc = json_encode($confirm_msg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
		$data['confirm_reprocess_shippit_message_json'] = $enc !== false ? $enc : '""';

		$pretty = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$data['payload_pretty'] = $pretty !== false ? $pretty : (string)($row['payload'] ?? '');

		$data['heading_title'] = sprintf($this->language->get('text_omnivore_order_info_title'), (string)$omnivore_order_id);
		$data['text_form'] = $data['heading_title'];
		$data['text_raw_payload'] = $this->language->get('text_raw_payload');
		$data['text_no_order_totals'] = $this->language->get('text_no_order_totals');
		$data['text_no_order_history'] = $this->language->get('text_no_order_history');
		$data['button_back'] = $this->language->get('button_back');
		$data['button_view_oc_order'] = $this->language->get('button_view_oc_order');

		$data['column_product'] = $this->language->get('column_product');
		$data['column_quantity'] = $this->language->get('column_quantity');
		$data['column_price'] = $this->language->get('column_price');
		$data['column_total'] = $this->language->get('column_total');
		$data['text_model'] = $this->language->get('text_model');
		$data['text_no_results'] = $this->language->get('text_no_results');

		$data['text_payment_address'] = $this->language->get('text_payment_address');
		$data['text_shipping_address'] = $this->language->get('text_shipping_address');
		$data['text_history'] = $this->language->get('text_history');
		$data['text_history_add'] = $this->language->get('text_history_add');
		$data['button_history_add'] = $this->language->get('button_history_add');
		$data['entry_comment'] = $this->language->get('entry_comment');
		$data['entry_order_status'] = $this->language->get('entry_order_status');
		$data['entry_history_push_omnivore'] = $this->language->get('entry_history_push_omnivore');
		$data['help_history_push_omnivore'] = $this->language->get('help_history_push_omnivore');
		$data['tab_history'] = $this->language->get('tab_history');
		$data['tab_additional'] = $this->language->get('tab_additional');
		$data['tab_refund'] = $this->language->get('tab_refund');
		$data['text_payment_info'] = $this->language->get('text_payment_info');
		$data['text_order_total'] = $this->language->get('text_order_total');
		$data['text_total_refunded'] = $this->language->get('text_total_refunded');
		$data['text_transactions'] = $this->language->get('text_transactions');
		$data['text_column_transactionid'] = $this->language->get('text_column_transactionid');
		$data['text_column_created'] = $this->language->get('text_column_created');
		$data['text_column_type'] = $this->language->get('text_column_type');
		$data['text_column_amount'] = $this->language->get('text_column_amount');
		$data['text_refund'] = $this->language->get('text_refund');
		$data['btn_refund'] = $this->language->get('btn_refund');
		$data['text_no_refund_transactions'] = $this->language->get('text_no_refund_transactions');
		$data['error_omnivore_refund_not_available'] = $this->language->get('error_omnivore_refund_not_available');
		$data['active_tab'] = trim((string)($this->request->get['tab'] ?? ''));
		$data['column_comment'] = $this->language->get('column_comment');
		$data['column_marketplace'] = $this->language->get('column_marketplace');
		$data['column_order_number'] = $this->language->get('column_order_number');
		$data['column_status'] = $this->language->get('column_status');
		$data['column_date_added'] = $this->language->get('column_date_added');
		$data['column_history_date'] = $this->language->get('column_history_date');
		$data['column_synced'] = $this->language->get('column_synced');
		$data['column_user'] = $this->language->get('column_user');
		$data['column_omnivore_id'] = $this->language->get('column_omnivore_id');
		$data['text_retailer_code'] = $this->language->get('text_retailer_code');
		$data['column_shipping_method'] = $this->language->get('column_shipping_method');
		$data['column_customer'] = $this->language->get('column_customer');
		$data['text_omnivore_order_status_none'] = $this->language->get('text_omnivore_order_status_none');

		$track = $this->omnivoreOrderShippingTrackingFromPayload($payload);
		$data['history_shipping_carrier'] = $track['carrier'];
		$data['history_shipping_tracking'] = $track['tracking'];
		$data['entry_history_shipping_carrier'] = $this->language->get('entry_history_shipping_carrier');
		$data['entry_history_shipping_tracking'] = $this->language->get('entry_history_shipping_tracking');
		$data['help_history_shipping_tracking'] = $this->language->get('help_history_shipping_tracking');

		$data['refund_line_items'] = $this->extractOmnivoreRefundLineItemsFromPayload($payload);
		if ($data['refund_line_items'] === []) {
			foreach ($this->model_extension_omnivore_sale_api_order->getOrderProducts($retailer, $omnivore_order_id) as $p) {
				$model = trim((string)($p['model'] ?? ''));
				if ($model === '') {
					continue;
				}

				$qty = (int)($p['quantity'] ?? 0);
				if ($qty < 1) {
					$qty = 1;
				}

				$data['refund_line_items'][] = [
					'name'        => trim((string)($p['name'] ?? $model)),
					'product_sku' => $model,
					'variant_sku' => '',
					'quantity'    => $qty
				];
			}
		}
		$data['history_refund_reference'] = trim((string)($data['summary']['order_number'] ?? $row['order_number'] ?? $payload['order_number'] ?? ''));
		$data['entry_history_refund_reason'] = $this->language->get('entry_history_refund_reason');
		$data['entry_history_refund_reference'] = $this->language->get('entry_history_refund_reference');
		$data['help_history_refund_reference'] = $this->language->get('help_history_refund_reference');
		$data['help_history_refund'] = $this->language->get('help_history_refund');
		$confirm_refund = $this->language->get('text_confirm_refunded_online');
		$enc_refund = json_encode($confirm_refund, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
		$data['confirm_refunded_online_message_json'] = $enc_refund !== false ? $enc_refund : '""';

		$data['user_token'] = $this->session->data['user_token'];
		$data['omnivore_order_id'] = $omnivore_order_id;
		$data['can_add_history'] = $this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector');
		$data['can_edit_addresses'] = $data['can_add_history'];
		$data['add_history_action'] = $this->url->link(
			'extension/omnivore/sale/order.addHistory',
			'user_token=' . $this->session->data['user_token']
		);
		$data['save_address_action'] = $this->url->link(
			'extension/omnivore/sale/order.saveOmnivoreAddress',
			'user_token=' . $this->session->data['user_token']
		);

		$data['entry_firstname'] = $this->language->get('entry_firstname');
		$data['entry_lastname'] = $this->language->get('entry_lastname');
		$data['entry_address_1'] = $this->language->get('entry_address_1');
		$data['entry_address_2'] = $this->language->get('entry_address_2');
		$data['entry_city'] = $this->language->get('entry_city');
		$data['entry_postcode'] = $this->language->get('entry_postcode');
		$data['entry_zone'] = $this->language->get('entry_zone');
		$data['entry_country'] = $this->language->get('entry_country');
		$data['button_save_address'] = $this->language->get('button_save_address');
		$data['text_telephone'] = $this->language->get('text_telephone');
		$data['text_select'] = $this->language->get('text_select');
		$data['text_none'] = $this->language->get('text_none');

		$data['history_return_hidden'] = [];
		foreach (['filter_order_id', 'filter_search', 'filter_order_number', 'filter_customer', 'filter_item', 'filter_total_min', 'filter_total_max', 'filter_status', 'filter_date_from', 'filter_date_to', 'sort', 'order', 'page'] as $param) {
			if (isset($this->request->get[$param]) && $this->request->get[$param] !== '') {
				$data['history_return_hidden'][] = [
					'name'  => 'return_' . $param,
					'value' => (string)$this->request->get[$param]
				];
			}
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/omnivore/sale/order_info', $data));
	}

	/**
	 * @param array<string, mixed> $row Row from getOrderHistory (includes admin_username when joined).
	 */
	private function formatOmnivoreHistoryUser(array $row): string {
		$uid = (int)($row['user_id'] ?? 0);

		if ($uid < 1) {
			return $this->language->get('text_omnivore_history_user_system_initiated');
		}

		$username = trim((string)($row['admin_username'] ?? ''));

		if ($username !== '') {
			return sprintf($this->language->get('text_omnivore_history_user_format'), $username, $uid);
		}

		return sprintf($this->language->get('text_omnivore_history_user_id_only'), $uid);
	}

	/**
	 * Same Omnivore "processed" flow as order.info → add history with status processed:
	 * pending-shipped to Omnivore API, Shippit push, then comment append (caller writes local history).
	 *
	 * @return array{ok: bool, message: string, comment: string, tracking_number: string, retailer_order_id: int}
	 */
	private function applyOmnivoreProcessedStatus(string $retailer, int $omnivore_order_id, array $row, string $comment, bool $push_status_to_omnivore = true): array {
		$this->load->language('extension/omnivore/sale/order');

		$marketplace = trim((string)($row['marketplace_code'] ?? ''));
		if ($marketplace === '') {
			return ['ok' => false, 'message' => $this->language->get('error_omnivore_history_status_marketplace'), 'comment' => $comment, 'tracking_number' => '', 'retailer_order_id' => 0];
		}

		$payload = [];
		if (!empty($row['payload']) && is_string($row['payload'])) {
			$decoded = json_decode($row['payload'], true);
			$payload = is_array($decoded) ? $decoded : [];
		}

		if ($payload === []) {
			return ['ok' => false, 'message' => $this->language->get('error_omnivore_history_status_payload'), 'comment' => $comment, 'tracking_number' => '', 'retailer_order_id' => 0];
		}

		if ($push_status_to_omnivore) {
			$push = $this->model_extension_omnivore_sale_api_order->pushOrderStatusToOmnivoreApi(
				$retailer,
				$marketplace,
				$payload,
				'pending-shipped',
				'',
				''
			);

			if (empty($push['ok'])) {
				return [
					'ok' => false,
					'message' => sprintf($this->language->get('error_omnivore_history_status_api'), (string)($push['message'] ?? '')),
					'comment' => $comment,
					'tracking_number' => '',
					'retailer_order_id' => 0,
				];
			}
		}

		$ship_file = DIR_EXTENSION . 'omnivore/catalog/model/integration/shippit_order_push.php';
		if (!is_file($ship_file)) {
			return ['ok' => false, 'message' => $this->language->get('error_omnivore_shippit_model'), 'comment' => $comment, 'tracking_number' => '', 'retailer_order_id' => 0];
		}

		require_once $ship_file;
		/** @var \Opencart\Catalog\Model\Extension\Omnivore\Integration\ShippitOrderPush $ship */
		$ship = new \Opencart\Catalog\Model\Extension\Omnivore\Integration\ShippitOrderPush($this->registry);

		$ship_push = ['ok' => false, 'message' => '', 'tracking_number' => '', 'tracking_url' => ''];
		$rid = (int)($row['retailer_order_id'] ?? 0);
		$mp_order_no = trim((string)($row['order_number'] ?? $payload['order_number'] ?? ''));

		// Shippit retailer_invoice / webhook ref must be the marketplace order # (e.g. 249-7210838-7771827),
		// not OpenCart order_id or Omnivore internal id, so ready_for_pickup can mark the right Omnivore order shipped.
		if ($mp_order_no !== '') {
			$ship_push = $ship->pushFromOmnivorePayload($payload, $comment, $omnivore_order_id, $mp_order_no);
		} elseif ($rid > 0) {
			$this->load->model('sale/order');
			$oc_order = $this->model_sale_order->getOrder($rid);
			if ($oc_order !== []) {
				$ship_push = $ship->pushOrder($oc_order);
			}
		}

		if (empty($ship_push['ok']) && $mp_order_no === '') {
			$ship_push = $ship->pushFromOmnivorePayload($payload, $comment, $omnivore_order_id, $mp_order_no);
		}

		if (empty($ship_push['ok'])) {
			return [
				'ok' => false,
				'message' => sprintf($this->language->get('error_omnivore_shippit'), (string)($ship_push['message'] ?? '')),
				'comment' => $comment,
				'tracking_number' => '',
				'retailer_order_id' => 0,
			];
		}

		$tn = trim((string)($ship_push['tracking_number'] ?? ''));
		$tu = trim((string)($ship_push['tracking_url'] ?? ''));
		if ($tn !== '' && $tu !== '') {
			$comment .= "\n\n" . sprintf($this->language->get('text_omnivore_shippit_appended'), $tu, $tn);
		}

		$comment .= "\n\n" . $this->language->get('text_omnivore_processed_omnivore_note');

		return [
			'ok'                => true,
			'message'           => '',
			'comment'           => $comment,
			'tracking_number'   => $tn,
			'retailer_order_id' => $rid,
		];
	}

	public function markProcessedOmnivore(): void {
		$this->response->addHeader('Content-Type: application/json');
		$json = [];

		if (!isset($this->session->data['user_token'])) {
			$json = ['success' => false, 'message' => 'Unauthorized'];
			$this->auditOmnivorePush('order.mark_processed', 'denied', (string)$json['message']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);
		if (!$token || $token !== $this->session->data['user_token']) {
			$json = ['success' => false, 'message' => 'Unauthorized: invalid token'];
			$this->auditOmnivorePush('order.mark_processed', 'denied', (string)$json['message']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (
			!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$json = ['success' => false, 'message' => 'Permission denied'];
			$this->auditOmnivorePush('order.mark_processed', 'denied', (string)$json['message']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->load->language('extension/omnivore/sale/order');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$omnivore_order_id = (int)($this->request->get['omnivore_order_id'] ?? $this->request->post['omnivore_order_id'] ?? 0);
		if ($omnivore_order_id < 1) {
			$json = ['success' => false, 'message' => 'Missing omnivore_order_id'];
			$this->auditOmnivorePush('order.mark_processed', 'failed', (string)$json['message']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		if ($retailer === '') {
			$json = ['success' => false, 'message' => $this->language->get('error_omnivore_order_sync_credentials')];
			$this->auditOmnivorePush('order.mark_processed', 'failed', (string)$json['message'], [
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$row = $this->model_extension_omnivore_sale_api_order->getOrderByRetailerAndId($retailer, $omnivore_order_id);
		if ($row === []) {
			$json = ['success' => false, 'message' => sprintf($this->language->get('error_omnivore_mark_processed_not_found'), $omnivore_order_id)];
			$this->auditOmnivorePush('order.mark_processed', 'failed', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (!$this->model_extension_omnivore_sale_api_order->acquireShippitPushLock($retailer, $omnivore_order_id)) {
			$json = ['success' => false, 'message' => $this->language->get('error_omnivore_shippit_push_busy')];
			$this->auditOmnivorePush('order.mark_processed', 'skipped', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		try {
			if ($this->model_extension_omnivore_sale_api_order->orderHistoryHasShippitPush($retailer, $omnivore_order_id)) {
				$confirm = (int)($this->request->get['confirm_reprocess_shippit'] ?? $this->request->post['confirm_reprocess_shippit'] ?? 0) === 1;
				if (!$confirm) {
					$this->auditOmnivorePush('order.mark_processed', 'skipped', 'Awaiting Shippit reprocess confirmation.', [
						'retailer'          => $retailer,
						'omnivore_order_id' => $omnivore_order_id
					]);
					$this->response->setOutput(json_encode([
						'success'                   => false,
						'confirm_shippit_reprocess' => true,
						'message'                   => $this->language->get('text_confirm_reprocess_shippit')
					]));

					return;
				}
			}

			$comment = trim((string)$this->language->get('text_omnivore_mark_processed_list_comment'));
			if ($comment === '') {
				$comment = 'Marked as processed.';
			}

			$done = $this->applyOmnivoreProcessedStatus($retailer, $omnivore_order_id, $row, $comment);
			if (!$done['ok']) {
				$json = ['success' => false, 'message' => $done['message']];
				$this->auditOmnivorePush('order.mark_processed', 'failed', (string)$done['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id
				]);
				$this->response->setOutput(json_encode($json));

				return;
			}

			$user_id = (int)$this->user->getId();

			$this->model_extension_omnivore_sale_api_order->addOrderHistory(
				$retailer,
				$omnivore_order_id,
				0,
				'processed',
				0,
				$done['comment'],
				$user_id
			);

			$json = [
				'success' => true,
				'message' => sprintf($this->language->get('text_omnivore_mark_processed_success'), $omnivore_order_id)
			];

			$this->auditOmnivorePush('order.mark_processed', 'success', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id,
				'status'            => 'processed'
			]);

			$this->response->setOutput(json_encode($json));
		} finally {
			$this->model_extension_omnivore_sale_api_order->releaseShippitPushLock($retailer, $omnivore_order_id);
		}
	}

	/**
	 * Mark an Omnivore order processed, push it to Shippit, confirm the label, and return the printable URL.
	 */
	public function markProcessedAndPrintLabelOmnivore(): void {
		@set_time_limit(120);

		if (!isset($this->session->data['user_token'])) {
			$this->jsonResponse(['success' => false, 'message' => 'Unauthorized']);
			$this->auditOmnivorePush('order.mark_processed_and_label', 'denied', 'Unauthorized');

			return;
		}

		$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);
		if (!$token || $token !== $this->session->data['user_token']) {
			$this->jsonResponse(['success' => false, 'message' => 'Unauthorized: invalid token']);
			$this->auditOmnivorePush('order.mark_processed_and_label', 'denied', 'Unauthorized: invalid token');

			return;
		}

		if (
			!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$this->jsonResponse(['success' => false, 'message' => 'Permission denied']);
			$this->auditOmnivorePush('order.mark_processed_and_label', 'denied', 'Permission denied');

			return;
		}

		$this->load->language('sale/order');
		$this->load->language('extension/omnivore/sale/order');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$omnivore_order_id = (int)($this->request->post['omnivore_order_id'] ?? $this->request->get['omnivore_order_id'] ?? 0);
		if ($omnivore_order_id < 1) {
			$this->jsonResponse(['success' => false, 'message' => 'Missing omnivore_order_id']);
			$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', 'Missing omnivore_order_id');

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		if ($retailer === '') {
			$json = ['success' => false, 'message' => $this->language->get('error_omnivore_order_sync_credentials')];
			$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', (string)$json['message'], [
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->jsonResponse($json);

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$row = $this->model_extension_omnivore_sale_api_order->getOrderByRetailerAndId($retailer, $omnivore_order_id);
		if ($row === []) {
			$json = ['success' => false, 'message' => sprintf($this->language->get('error_omnivore_mark_processed_not_found'), $omnivore_order_id)];
			$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->jsonResponse($json);

			return;
		}

		$status_lc = $this->normalizeOmnivoreListStatus((string)($row['status'] ?? ''));
		if (!$this->canProcessAndPrintLabelStatus($status_lc)) {
			$json = [
				'success' => false,
				'message' => sprintf(
					$this->language->get('error_omnivore_print_label_status'),
					$this->formatOmnivoreHistoryStatusLabel($status_lc !== '' ? $status_lc : (string)($row['status'] ?? ''))
				)
			];
			$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id,
				'status'            => $status_lc
			]);
			$this->jsonResponse($json);

			return;
		}

		if (!$this->model_extension_omnivore_sale_api_order->acquireShippitPushLock($retailer, $omnivore_order_id)) {
			$json = ['success' => false, 'message' => $this->language->get('error_omnivore_print_label_busy')];
			$this->auditOmnivorePush('order.mark_processed_and_label', 'skipped', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->jsonResponse($json);

			return;
		}

		try {
			$confirm = (int)($this->request->post['confirm_reprocess_shippit'] ?? $this->request->get['confirm_reprocess_shippit'] ?? 0) === 1;
			$tracking_number = $this->model_extension_omnivore_sale_api_order->getShippitTrackingNumberFromHistory($retailer, $omnivore_order_id);
			$label_url = $this->model_extension_omnivore_sale_api_order->getShippitLabelUrlFromHistory($retailer, $omnivore_order_id);
			$user_id = (int)$this->user->getId();
			$oc_order_id = (int)($row['retailer_order_id'] ?? 0);

			// Saved label: reprint only. No second Shippit shipment and no marketplace update.
			if ($label_url !== '' && !$confirm) {
				$json = [
					'success'   => true,
					'message'   => sprintf($this->language->get('text_omnivore_print_label_existing_success'), $omnivore_order_id),
					'label_url' => $label_url,
					'reprint'   => true
				];
				$this->auditOmnivorePush('order.mark_processed_and_label', 'success', (string)$json['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id,
					'reprint'           => true
				]);
				$this->jsonResponse($json);

				return;
			}

			// Shippit push already recorded, label not stored yet: fetch that label. Do not push again.
			if ($tracking_number !== '' && $label_url === '' && !$confirm) {
				$saved = $this->confirmAndStoreOmnivoreShippitLabel($retailer, $omnivore_order_id, $tracking_number, $oc_order_id, $user_id);
				if (!$saved['ok']) {
					$json = ['success' => false, 'message' => $saved['message']];
					$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', (string)$saved['message'], [
						'retailer'          => $retailer,
						'omnivore_order_id' => $omnivore_order_id,
						'tracking_number'   => $tracking_number
					]);
					$this->jsonResponse($json);

					return;
				}

				$json = [
					'success'   => true,
					'message'   => sprintf($this->language->get('text_omnivore_print_label_existing_success'), $omnivore_order_id),
					'label_url' => $saved['label_url']
				];
				$this->auditOmnivorePush('order.mark_processed_and_label', 'success', (string)$json['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id,
					'status'            => 'local:11',
					'tracking_number'   => $tracking_number
				]);
				$this->jsonResponse($json);

				return;
			}

			// Processed locally but never pushed: confirm before creating a Shippit shipment.
			if ($tracking_number === '' && in_array($status_lc, ['processed', 'local:11', 'processed-print-label', 'shippit-label-ready'], true) && !$confirm) {
				$this->auditOmnivorePush('order.mark_processed_and_label', 'skipped', 'Awaiting Shippit reprocess confirmation.', [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id
				]);
				$this->jsonResponse([
					'success'                   => false,
					'confirm_shippit_reprocess' => true,
					'message'                   => $this->language->get('text_confirm_reprocess_shippit')
				]);

				return;
			}

			$comment = trim((string)$this->language->get('text_omnivore_mark_processed_and_label_comment'));
			if ($comment === '') {
				$comment = 'Marked as processed from Process & Print Label.';
			}

			$done = $this->applyOmnivoreProcessedStatus($retailer, $omnivore_order_id, $row, $comment);
			if (!$done['ok']) {
				$json = ['success' => false, 'message' => $done['message']];
				$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', (string)$done['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id
				]);
				$this->jsonResponse($json);

				return;
			}

			$this->model_extension_omnivore_sale_api_order->addOrderHistory(
				$retailer,
				$omnivore_order_id,
				0,
				'processed',
				0,
				$done['comment'],
				$user_id
			);

			$tracking_number = trim((string)($done['tracking_number'] ?? ''));
			if ($tracking_number === '') {
				$tracking_number = $this->model_extension_omnivore_sale_api_order->getShippitTrackingNumberFromHistory($retailer, $omnivore_order_id);
			}

			if ($tracking_number === '') {
				$json = ['success' => false, 'message' => $this->language->get('error_omnivore_shippit_label_no_tracking')];
				$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', (string)$json['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id
				]);
				$this->jsonResponse($json);

				return;
			}

			$oc_order_id = (int)($done['retailer_order_id'] ?? $oc_order_id);
			$saved = $this->confirmAndStoreOmnivoreShippitLabel($retailer, $omnivore_order_id, $tracking_number, $oc_order_id, $user_id);
			if (!$saved['ok']) {
				$json = ['success' => false, 'message' => $saved['message']];
				$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', (string)$saved['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id,
					'tracking_number'   => $tracking_number
				]);
				$this->jsonResponse($json);

				return;
			}

			$json = [
				'success'   => true,
				'message'   => sprintf($this->language->get('text_omnivore_mark_processed_and_label_success'), $omnivore_order_id),
				'label_url' => $saved['label_url']
			];

			$this->auditOmnivorePush('order.mark_processed_and_label', 'success', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id,
				'status'            => 'local:11',
				'tracking_number'   => $tracking_number
			]);

			$this->jsonResponse($json);
		} catch (\Throwable $e) {
			$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', substr($e->getMessage(), 0, 500), [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->jsonResponse([
				'success' => false,
				'message' => $this->language->get('error_mark_processed_and_label_request')
			]);
		} finally {
			$this->model_extension_omnivore_sale_api_order->releaseShippitPushLock($retailer, $omnivore_order_id);
		}
	}

	/**
	 * Confirm an existing Shippit tracking number and store the printable label locally.
	 *
	 * @return array{ok: bool, message: string, label_url: string}
	 */
	private function confirmAndStoreOmnivoreShippitLabel(string $retailer, int $omnivore_order_id, string $tracking_number, int $oc_order_id, int $user_id): array {
		$tracking_number = trim($tracking_number);
		if ($tracking_number === '') {
			return ['ok' => false, 'message' => $this->language->get('error_omnivore_shippit_label_no_tracking'), 'label_url' => ''];
		}

		$ship_file = DIR_EXTENSION . 'omnivore/catalog/model/integration/shippit_order_push.php';
		if (!is_file($ship_file)) {
			return ['ok' => false, 'message' => $this->language->get('error_omnivore_shippit_model'), 'label_url' => ''];
		}

		require_once $ship_file;
		/** @var \Opencart\Catalog\Model\Extension\Omnivore\Integration\ShippitOrderPush $ship */
		$ship = new \Opencart\Catalog\Model\Extension\Omnivore\Integration\ShippitOrderPush($this->registry);
		$label_result = $ship->confirmLabel($tracking_number);

		if (empty($label_result['ok'])) {
			$message = trim((string)($label_result['message'] ?? ''));
			if ($message === '') {
				$message = sprintf($this->language->get('error_omnivore_shippit_label'), '');
			}

			return ['ok' => false, 'message' => $message, 'label_url' => ''];
		}

		$label_url = trim((string)($label_result['label_url'] ?? ''));
		if ($label_url === '') {
			return ['ok' => false, 'message' => $this->language->get('error_shippit_label_not_ready'), 'label_url' => ''];
		}

		$label_comment = 'Shippit label confirmed.' . "\n\n" . $ship->buildLabelReadyHistoryComment($label_url);

		$this->model_extension_omnivore_sale_api_order->addOrderHistory(
			$retailer,
			$omnivore_order_id,
			0,
			'local:11',
			0,
			$label_comment,
			$user_id
		);

		$this->syncOpenCartPrintLabelStatus($oc_order_id, $label_comment, $user_id);

		return ['ok' => true, 'message' => '', 'label_url' => $label_url];
	}

	/**
	 * Stream a Shippit label PDF through admin so a hidden iframe can print without opening a new tab.
	 */
	public function printShippitLabelOmnivore(): void {
		$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

		if (!$token || !isset($this->session->data['user_token']) || $token !== $this->session->data['user_token']) {
			$this->response->addHeader('HTTP/1.1 403 Forbidden');
			$this->response->setOutput('Unauthorized');

			return;
		}

		if (
			!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$this->response->addHeader('HTTP/1.1 403 Forbidden');
			$this->response->setOutput('Permission denied');

			return;
		}

		$omnivore_order_id = (int)($this->request->get['omnivore_order_id'] ?? 0);
		if ($omnivore_order_id < 1) {
			$this->response->addHeader('HTTP/1.1 400 Bad Request');
			$this->response->setOutput('Missing omnivore_order_id');

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		if ($retailer === '') {
			$this->response->addHeader('HTTP/1.1 400 Bad Request');
			$this->response->setOutput('Missing retailer code');

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$label_url = $this->model_extension_omnivore_sale_api_order->getShippitLabelUrlFromHistory($retailer, $omnivore_order_id);
		if ($label_url === '' || !$this->isAllowedShippitLabelUrl($label_url)) {
			$this->response->addHeader('HTTP/1.1 404 Not Found');
			$this->response->setOutput('No printable Shippit label found for this order.');

			return;
		}

		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL            => $label_url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 5,
			CURLOPT_TIMEOUT        => 60,
			CURLOPT_HTTPHEADER     => ['Accept: application/pdf,*/*'],
		]);

		$body = curl_exec($curl);
		$curl_err = curl_error($curl);
		$http = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
		$content_type = (string)curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
		curl_close($curl);

		if ($body === false || $http !== 200) {
			$this->response->addHeader('HTTP/1.1 502 Bad Gateway');
			$this->response->setOutput('Could not download label from Shippit.' . ($curl_err !== '' ? ' ' . $curl_err : ''));

			return;
		}

		if ($content_type === '' || !str_contains(strtolower($content_type), 'pdf')) {
			$content_type = 'application/pdf';
		}

		$this->response->addHeader('Content-Type: ' . $content_type);
		$this->response->addHeader('Content-Disposition: inline; filename="shippit-label-' . $omnivore_order_id . '.pdf"');
		$this->response->addHeader('Cache-Control: no-store, no-cache, must-revalidate');
		$this->response->setOutput((string)$body);
	}

	public function markShippedOmnivore(): void {
		$this->response->addHeader('Content-Type: application/json');
		$json = [];

		if (!isset($this->session->data['user_token'])) {
			$json = ['success' => false, 'message' => 'Unauthorized'];
			$this->auditOmnivorePush('order.mark_shipped', 'denied', (string)$json['message']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

		if (!$token || $token !== $this->session->data['user_token']) {
			$json = ['success' => false, 'message' => 'Unauthorized: invalid token'];
			$this->auditOmnivorePush('order.mark_shipped', 'denied', (string)$json['message']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (
			!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$json = ['success' => false, 'message' => 'Permission denied'];
			$this->auditOmnivorePush('order.mark_shipped', 'denied', (string)$json['message']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->load->language('extension/omnivore/sale/order');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$omnivore_order_id = (int)($this->request->get['omnivore_order_id'] ?? $this->request->post['omnivore_order_id'] ?? 0);

		if ($omnivore_order_id < 1) {
			$json = ['success' => false, 'message' => 'Missing omnivore_order_id'];
			$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)$json['message']);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$json = ['success' => false, 'message' => $this->language->get('error_omnivore_order_sync_credentials')];
			$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)$json['message'], [
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$row = $this->model_extension_omnivore_sale_api_order->getOrderByRetailerAndId($retailer, $omnivore_order_id);

		if ($row === []) {
			$json = ['success' => false, 'message' => sprintf($this->language->get('error_omnivore_mark_processed_not_found'), $omnivore_order_id)];
			$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$status_lc = $this->normalizeOmnivoreListStatus((string)($row['status'] ?? ''));

		if (!in_array($status_lc, ['processed', 'local:11', 'processed-print-label', 'shippit-label-ready', 'shipment-failed'], true)) {
			$json = ['success' => false, 'message' => $this->language->get('error_omnivore_mark_shipped_status')];
			$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id,
				'status'            => $status_lc
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$marketplace = trim((string)($row['marketplace_code'] ?? ''));

		if ($marketplace === '') {
			$json = ['success' => false, 'message' => $this->language->get('error_omnivore_history_status_marketplace')];
			$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$payload = [];

		if (!empty($row['payload']) && is_string($row['payload'])) {
			$decoded = json_decode($row['payload'], true);
			$payload = is_array($decoded) ? $decoded : [];
		}

		if ($payload === []) {
			$json = ['success' => false, 'message' => $this->language->get('error_omnivore_history_status_payload')];
			$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)$json['message'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->setOutput(json_encode($json));

			return;
		}

		$ship_tracking = $this->model_extension_omnivore_sale_api_order->getShippitTrackingNumberFromHistory($retailer, $omnivore_order_id);
		$existing_ship = $this->omnivoreOrderShippingTrackingFromPayload($payload);

		if ($ship_tracking === '') {
			$ship_tracking = trim((string)($existing_ship['tracking'] ?? ''));
		}

		$ship_carrier = trim((string)($existing_ship['carrier'] ?? ''));

		if ($ship_carrier === '') {
			$ship_carrier = 'Shippit';
		}

		$already_shipped_remote = false;
		$live_status = '';

		if ($this->model_extension_omnivore_sale_api_order->isAmazonMarketplace($marketplace)) {
			if ($ship_tracking === '') {
				$json = ['success' => false, 'message' => $this->language->get('error_omnivore_shippit_label_no_tracking')];
				$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)$json['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id
				]);
				$this->response->setOutput(json_encode($json));

				return;
			}

			$order_number = trim((string)($row['order_number'] ?? $payload['order_number'] ?? ''));
			$queued = $this->model_extension_omnivore_sale_api_order->enqueueAmazonShipment(
				$retailer,
				$marketplace,
				$omnivore_order_id,
				$order_number,
				$ship_carrier,
				$ship_tracking,
				'mark_shipped'
			);

			if (empty($queued['ok'])) {
				$json = ['success' => false, 'message' => sprintf($this->language->get('error_omnivore_history_status_api'), (string)($queued['message'] ?? ''))];
				$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)($queued['message'] ?? 'Queue failed'), [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id,
					'status'            => 'shipment-queued'
				]);
				$this->response->setOutput(json_encode($json));

				return;
			}

			if (empty($queued['already_sent'])) {
				$comment = trim((string)$this->language->get('text_omnivore_amazon_shipment_queued_comment'));

				if ($comment === '') {
					$comment = 'Amazon shipment queued.';
				}

				if ($ship_carrier !== '' && $ship_tracking !== '') {
					$comment .= "\n" . $ship_carrier . ': ' . $ship_tracking;
				}

				$this->model_extension_omnivore_sale_api_order->addOrderHistory(
					$retailer,
					$omnivore_order_id,
					0,
					'shipment-queued',
					0,
					$comment,
					(int)$this->user->getId()
				);

				$json = [
					'success' => true,
					'message' => sprintf($this->language->get('text_omnivore_amazon_shipment_queued_success'), $omnivore_order_id)
				];

				$this->auditOmnivorePush('order.mark_shipped', 'success', (string)$json['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id,
					'status'            => 'shipment-queued',
					'shipping_carrier'  => $ship_carrier,
					'shipping_tracking' => $ship_tracking
				]);

				$this->response->setOutput(json_encode($json));

				return;
			}

			$already_shipped_remote = true;
		} else {
		$live_status = $this->model_extension_omnivore_sale_api_order->fetchLiveMarketplaceOrderStatus($retailer, $marketplace, $payload);
		$already_shipped_remote = $this->model_extension_omnivore_sale_api_order->isOmnivoreRemoteStatusShipped($live_status);

		if (!$already_shipped_remote) {
			if ($ship_tracking === '') {
				$json = ['success' => false, 'message' => $this->language->get('error_omnivore_shippit_label_no_tracking')];
				$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)$json['message'], [
					'retailer'          => $retailer,
					'omnivore_order_id' => $omnivore_order_id
				]);
				$this->response->setOutput(json_encode($json));

				return;
			}

			$push = $this->model_extension_omnivore_sale_api_order->pushOrderStatusToOmnivoreApi(
				$retailer,
				$marketplace,
				$payload,
				'shipped',
				$ship_carrier,
				$ship_tracking
			);

			if (empty($push['ok'])) {
				$live_after = $this->model_extension_omnivore_sale_api_order->fetchLiveMarketplaceOrderStatus($retailer, $marketplace, $payload);

				if ($this->model_extension_omnivore_sale_api_order->isOmnivoreRemoteStatusShipped($live_after)) {
					$already_shipped_remote = true;
				} else {
					$json = ['success' => false, 'message' => sprintf($this->language->get('error_omnivore_history_status_api'), (string)($push['message'] ?? ''))];
					$this->auditOmnivorePush('order.mark_shipped', 'failed', (string)($push['message'] ?? 'API push failed'), [
						'retailer'          => $retailer,
						'omnivore_order_id' => $omnivore_order_id,
						'status'            => 'shipped',
						'live_status'       => $live_after !== '' ? $live_after : $live_status
					]);
					$this->response->setOutput(json_encode($json));

					return;
				}
			} elseif (!empty($push['already_shipped'])) {
				$already_shipped_remote = true;
			}
		}
		}

		$comment = trim((string)$this->language->get($already_shipped_remote ? 'text_omnivore_mark_shipped_already_comment' : 'text_omnivore_mark_shipped_comment'));

		if ($comment === '') {
			$comment = $already_shipped_remote ? 'Already shipped on Omnivore. Local status updated.' : 'Marked as shipped.';
		}

		if ($ship_carrier !== '' && $ship_tracking !== '') {
			$comment .= "\n" . $ship_carrier . ': ' . $ship_tracking;
		}

		$this->model_extension_omnivore_sale_api_order->addOrderHistory(
			$retailer,
			$omnivore_order_id,
			0,
			'shipped',
			0,
			$comment,
			(int)$this->user->getId()
		);

		$json = [
			'success' => true,
			'message' => sprintf(
				$this->language->get($already_shipped_remote ? 'text_omnivore_mark_shipped_already_success' : 'text_omnivore_mark_shipped_success'),
				$omnivore_order_id
			)
		];

		$this->auditOmnivorePush('order.mark_shipped', 'success', (string)$json['message'], [
			'retailer'          => $retailer,
			'omnivore_order_id' => $omnivore_order_id,
			'status'            => 'shipped',
			'shipping_carrier'  => $ship_carrier,
			'shipping_tracking' => $ship_tracking,
			'already_shipped'   => $already_shipped_remote,
			'live_status'       => $live_status
		]);

		$this->response->setOutput(json_encode($json));
	}

	public function addHistory(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		$this->load->language('extension/omnivore/sale/order');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		if (
			!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('order.history.add', 'denied', (string)$this->session->data['error']);

			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$omnivore_order_id = isset($this->request->post['omnivore_order_id']) ? (int)$this->request->post['omnivore_order_id'] : 0;
		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		$return_q = $this->buildOmnivoreOrderListReturnQuery($this->request->post);
		if (trim((string)($this->request->post['return_tab'] ?? '')) === 'refund') {
			$return_q .= '&tab=refund';
		}

		if ($omnivore_order_id < 1 || $retailer === '') {
			$this->session->data['error'] = $this->language->get('error_omnivore_order_not_found');
			$this->auditOmnivorePush('order.history.add', 'failed', (string)$this->session->data['error'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $return_q, true));

			return;
		}

		$comment = trim((string)($this->request->post['history_comment'] ?? ''));
		$selected_status = trim((string)($this->request->post['history_order_status_id'] ?? ''));
		$notify = !empty($this->request->post['history_notify']);
		$push_to_omnivore = !isset($this->request->post['history_push_omnivore']) || !empty($this->request->post['history_push_omnivore']);

		$order_status_id = 0;
		$status_label = '';
		if ($selected_status !== '' && $selected_status !== '0') {
			$allowed = $this->getOmnivoreHistoryStatuses();
			if (in_array($selected_status, $allowed, true)) {
				$status_label = $selected_status;
			}
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$row = $this->model_extension_omnivore_sale_api_order->getOrderByRetailerAndId($retailer, $omnivore_order_id);
		if ($row === []) {
			$this->session->data['error'] = $this->language->get('error_omnivore_order_not_found');
			$this->auditOmnivorePush('order.history.add', 'failed', (string)$this->session->data['error'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id
			]);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $return_q, true));

			return;
		}

		$shippit_label_oc_order_id = 0;
		$hold_shippit_push_lock = false;
		$amazon_shipment_queued = false;

		if ($status_label !== '' && $this->omnivoreHistoryStatusShouldPush($status_label)) {
			if ($status_label === 'shippit-label-ready') {
				if ($this->model_extension_omnivore_sale_api_order->orderHistoryHasShippitLabel($retailer, $omnivore_order_id)) {
					$this->session->data['error'] = $this->language->get('error_omnivore_shippit_label_already');
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}

				$tracking_number = $this->model_extension_omnivore_sale_api_order->getShippitTrackingNumberFromHistory($retailer, $omnivore_order_id);
				if ($tracking_number === '') {
					$this->session->data['error'] = $this->language->get('error_omnivore_shippit_label_no_tracking');
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}

				$ship_file = DIR_EXTENSION . 'omnivore/catalog/model/integration/shippit_order_push.php';
				if (!is_file($ship_file)) {
					$this->session->data['error'] = $this->language->get('error_omnivore_shippit_model');
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}

				require_once $ship_file;
				/** @var \Opencart\Catalog\Model\Extension\Omnivore\Integration\ShippitOrderPush $ship */
				$ship = new \Opencart\Catalog\Model\Extension\Omnivore\Integration\ShippitOrderPush($this->registry);
				$label_result = $ship->confirmLabel($tracking_number);
				if (empty($label_result['ok'])) {
					$this->session->data['error'] = sprintf(
						$this->language->get('error_omnivore_shippit_label'),
						(string)($label_result['message'] ?? '')
					);
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}

				$label_comment = $ship->buildLabelReadyHistoryComment((string)$label_result['label_url']);
				if ($comment !== '') {
					$comment .= "\n\n";
				}
				$comment .= $label_comment;
				$shippit_label_oc_order_id = (int)($row['retailer_order_id'] ?? 0);
			} elseif ($status_label === 'processed') {
				if (!$this->model_extension_omnivore_sale_api_order->acquireShippitPushLock($retailer, $omnivore_order_id)) {
					$this->session->data['error'] = $this->language->get('error_omnivore_shippit_push_busy');
					$this->auditOmnivorePush('order.history.add', 'skipped', (string)$this->session->data['error'], [
						'retailer'          => $retailer,
						'omnivore_order_id' => $omnivore_order_id,
						'status'            => $status_label
					]);
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}

				$confirm_reprocess = (int)($this->request->post['confirm_reprocess_shippit'] ?? 0) === 1;
				if ($this->model_extension_omnivore_sale_api_order->orderHistoryHasShippitPush($retailer, $omnivore_order_id) && !$confirm_reprocess) {
					$this->model_extension_omnivore_sale_api_order->releaseShippitPushLock($retailer, $omnivore_order_id);
					$this->session->data['error'] = $this->language->get('error_omnivore_processed_shippit_repeat');
					$this->auditOmnivorePush('order.history.add', 'skipped', (string)$this->session->data['error'], [
						'retailer'          => $retailer,
						'omnivore_order_id' => $omnivore_order_id,
						'status'            => $status_label
					]);
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}
				$done = $this->applyOmnivoreProcessedStatus($retailer, $omnivore_order_id, $row, $comment, $push_to_omnivore);
				if (!$done['ok']) {
					$this->model_extension_omnivore_sale_api_order->releaseShippitPushLock($retailer, $omnivore_order_id);
					$this->session->data['error'] = $done['message'];
					$this->auditOmnivorePush('order.history.add', 'failed', (string)$done['message'], [
						'retailer'          => $retailer,
						'omnivore_order_id' => $omnivore_order_id,
						'status'            => $status_label
					]);
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}
				$comment = $done['comment'];
				$hold_shippit_push_lock = true;
			} else {
				$marketplace = trim((string)($row['marketplace_code'] ?? ''));
				if ($marketplace === '') {
					$this->session->data['error'] = $this->language->get('error_omnivore_history_status_marketplace');
					$this->auditOmnivorePush('order.history.add', 'failed', (string)$this->session->data['error'], [
						'retailer'          => $retailer,
						'omnivore_order_id' => $omnivore_order_id,
						'status'            => $status_label
					]);
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}

				$payload = [];
				if (!empty($row['payload']) && is_string($row['payload'])) {
					$decoded = json_decode($row['payload'], true);
					$payload = is_array($decoded) ? $decoded : [];
				}

				if ($payload === []) {
					$this->session->data['error'] = $this->language->get('error_omnivore_history_status_payload');
					$this->auditOmnivorePush('order.history.add', 'failed', (string)$this->session->data['error'], [
						'retailer'          => $retailer,
						'omnivore_order_id' => $omnivore_order_id,
						'status'            => $status_label
					]);
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}

				$ship_carrier = '';
				$ship_tracking = '';
				$refund_options = [];
				if ($status_label === 'shipped') {
					$ship_carrier = trim((string)($this->request->post['history_shipping_carrier'] ?? ''));
					$ship_tracking = trim((string)($this->request->post['history_shipping_tracking'] ?? ''));
					if ($ship_carrier === '') {
						$ship_carrier = 'Shippit';
					}
				} elseif ($status_label === 'refunded-online') {
					$refund_collected = $this->collectOmnivoreRefundFromRequest($payload);
					if (empty($refund_collected['ok'])) {
						$this->session->data['error'] = (string)$refund_collected['message'];
						$this->auditOmnivorePush('order.history.add', 'failed', (string)$this->session->data['error'], [
							'retailer'          => $retailer,
							'omnivore_order_id' => $omnivore_order_id,
							'status'            => $status_label
						]);
						$this->response->redirect($this->url->link(
							'extension/omnivore/sale/order.info',
							'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
							true
						));

						return;
					}

					$refund_options = $refund_collected['options'];
					if ($comment !== '') {
						$comment .= "\n\n";
					}
					$comment .= (string)$refund_collected['comment'];
				}

				if ($push_to_omnivore && $status_label === 'shipped' && $this->model_extension_omnivore_sale_api_order->isAmazonMarketplace($marketplace)) {
					if ($ship_tracking === '') {
						$this->session->data['error'] = $this->language->get('error_omnivore_shippit_label_no_tracking');
						$this->auditOmnivorePush('order.history.add', 'failed', (string)$this->session->data['error'], [
							'retailer'          => $retailer,
							'omnivore_order_id' => $omnivore_order_id,
							'status'            => $status_label
						]);
						$this->response->redirect($this->url->link(
							'extension/omnivore/sale/order.info',
							'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
							true
						));

						return;
					}

					$order_number = trim((string)($row['order_number'] ?? $payload['order_number'] ?? ''));
					$queued = $this->model_extension_omnivore_sale_api_order->enqueueAmazonShipment(
						$retailer,
						$marketplace,
						$omnivore_order_id,
						$order_number,
						$ship_carrier,
						$ship_tracking,
						'history'
					);

					if (empty($queued['ok'])) {
						$this->session->data['error'] = sprintf(
							$this->language->get('error_omnivore_history_status_api'),
							(string)($queued['message'] ?? '')
						);
						$this->auditOmnivorePush('order.history.add', 'failed', (string)($queued['message'] ?? 'Queue failed'), [
							'retailer'          => $retailer,
							'marketplace_code'  => $marketplace,
							'omnivore_order_id' => $omnivore_order_id,
							'status'            => 'shipment-queued'
						]);
						$this->response->redirect($this->url->link(
							'extension/omnivore/sale/order.info',
							'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
							true
						));

						return;
					}

					if (empty($queued['already_sent'])) {
						$status_label = 'shipment-queued';
						$amazon_shipment_queued = true;
						$queued_note = trim((string)$this->language->get('text_omnivore_amazon_shipment_queued_comment'));

						if ($queued_note === '') {
							$queued_note = 'Amazon shipment queued.';
						}

						if ($comment !== '') {
							$comment .= "\n\n";
						}

						$comment .= $queued_note;

						if ($ship_carrier !== '' && $ship_tracking !== '') {
							$comment .= "\n" . $ship_carrier . ': ' . $ship_tracking;
						}
					}

					$this->auditOmnivorePush('order.history.add', 'success', $amazon_shipment_queued ? 'Amazon shipment queued.' : 'Amazon shipment was already sent.', [
						'retailer'          => $retailer,
						'marketplace_code'  => $marketplace,
						'omnivore_order_id' => $omnivore_order_id,
						'status'            => $status_label,
						'shipping_carrier'  => $ship_carrier,
						'shipping_tracking' => $ship_tracking
					]);
				} elseif ($push_to_omnivore) {
				$push = $this->model_extension_omnivore_sale_api_order->pushOrderStatusToOmnivoreApi(
					$retailer,
					$marketplace,
					$payload,
					$status_label,
					$ship_carrier,
					$ship_tracking,
					$refund_options
				);

				if (empty($push['ok'])) {
					$this->session->data['error'] = sprintf(
						$this->language->get('error_omnivore_history_status_api'),
						(string)($push['message'] ?? '')
					);
					$this->auditOmnivorePush('order.history.add', 'failed', (string)($push['message'] ?? 'API push failed'), [
						'retailer'          => $retailer,
						'marketplace_code'  => $marketplace,
						'omnivore_order_id' => $omnivore_order_id,
						'status'            => $status_label,
						'shipping_carrier'  => $ship_carrier,
						'shipping_tracking' => $ship_tracking,
						'refund_mode'       => (string)($refund_options['mode'] ?? ''),
						'refund_reference'  => (string)($refund_options['reference'] ?? '')
					]);
					$this->response->redirect($this->url->link(
						'extension/omnivore/sale/order.info',
						'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
						true
					));

					return;
				}

				$this->auditOmnivorePush('order.history.add', 'success', 'Pushed order status to Omnivore.', [
					'retailer'          => $retailer,
					'marketplace_code'  => $marketplace,
					'omnivore_order_id' => $omnivore_order_id,
					'status'            => $status_label,
					'shipping_carrier'  => $ship_carrier,
					'shipping_tracking' => $ship_tracking,
					'refund_mode'       => (string)($refund_options['mode'] ?? ''),
					'refund_reference'  => (string)($refund_options['reference'] ?? '')
				]);
				}
			}
		}

		$user_id = (int)$this->user->getId();

		$this->model_extension_omnivore_sale_api_order->addOrderHistory(
			$retailer,
			$omnivore_order_id,
			$order_status_id,
			$status_label,
			$notify ? 1 : 0,
			$comment,
			$user_id
		);

		if ($hold_shippit_push_lock) {
			$this->model_extension_omnivore_sale_api_order->releaseShippitPushLock($retailer, $omnivore_order_id);
			$hold_shippit_push_lock = false;
		}

		if ($status_label === 'shippit-label-ready' && $shippit_label_oc_order_id > 0) {
			$this->load->model('sale/order');
			$label_status_id = \Opencart\System\Library\ShippitLabel::ORDER_STATUS_PRINT_LABEL;
			$this->model_sale_order->addHistoryThruAPI(
				$shippit_label_oc_order_id,
				$label_status_id,
				0,
				$comment,
				$user_id
			);
			$this->db->query(
				"UPDATE `" . DB_PREFIX . "order` SET `order_status_id` = '" . (int)$label_status_id . "'
				 WHERE `order_id` = '" . (int)$shippit_label_oc_order_id . "'"
			);
		}

		$pushed_to_omnivore = $status_label !== '' && $push_to_omnivore && $this->omnivoreHistoryStatusShouldPush($status_label);
		if ($amazon_shipment_queued) {
			$this->session->data['success'] = $this->language->get('text_omnivore_amazon_shipment_queued_history');
		} else {
			$this->session->data['success'] = ($status_label !== '' && !$pushed_to_omnivore)
				? $this->language->get('text_omnivore_history_added_local')
				: $this->language->get('text_omnivore_history_added');
		}

		$this->auditOmnivorePush('order.history.add', 'success', (string)$this->session->data['success'], [
			'retailer'          => $retailer,
			'omnivore_order_id' => $omnivore_order_id,
			'status'            => $status_label,
			'notify'            => (bool)$notify,
			'order_status_id'   => $order_status_id,
			'pushed'            => $pushed_to_omnivore
		]);

		$this->response->redirect($this->url->link(
			'extension/omnivore/sale/order.info',
			'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
			true
		));
	}

	public function saveOmnivoreAddress(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		$this->load->language('extension/omnivore/sale/order');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		if (
			!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('order.address.save', 'denied', (string)$this->session->data['error']);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$omnivore_order_id = isset($this->request->post['omnivore_order_id']) ? (int)$this->request->post['omnivore_order_id'] : 0;
		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		$return_q = $this->buildOmnivoreOrderListReturnQuery($this->request->post);
		$kind = (string)($this->request->post['omnivore_address_kind'] ?? '');

		if ($omnivore_order_id < 1 || $retailer === '' || ($kind !== 'payment' && $kind !== 'shipping')) {
			$this->session->data['error'] = $this->language->get('error_omnivore_order_not_found');
			$this->auditOmnivorePush('order.address.save', 'failed', (string)$this->session->data['error'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id,
				'kind'              => $kind
			]);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $return_q, true));

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$row = $this->model_extension_omnivore_sale_api_order->getOrderByRetailerAndId($retailer, $omnivore_order_id);
		if ($row === []) {
			$this->session->data['error'] = $this->language->get('error_omnivore_order_not_found');
			$this->auditOmnivorePush('order.address.save', 'failed', (string)$this->session->data['error'], [
				'retailer'          => $retailer,
				'omnivore_order_id' => $omnivore_order_id,
				'kind'              => $kind
			]);
			$this->response->redirect($this->url->link('extension/omnivore/module/omnivore_api_connector.orders', 'user_token=' . $this->session->data['user_token'] . $return_q, true));

			return;
		}

		$payload = [];
		if (!empty($row['payload']) && is_string($row['payload'])) {
			$decoded = json_decode($row['payload'], true);
			$payload = is_array($decoded) ? $decoded : [];
		}

		$key = $kind === 'payment' ? 'billing_address' : 'shipping_address';
		$in = $kind === 'payment'
			? ($this->request->post['omnivore_billing'] ?? [])
			: ($this->request->post['omnivore_shipping'] ?? []);
		if (!is_array($in)) {
			$in = [];
		}

		$existing = $payload[$key] ?? null;
		$existing = is_array($existing) ? $existing : [];

		$country_id = (int)($in['country_id'] ?? 0);
		$zone_id = (int)($in['zone_id'] ?? 0);
		unset($in['country_id'], $in['zone_id']);

		$payload[$key] = array_merge(
			$existing,
			$this->sanitizePostedOmnivoreAddress($in),
			$this->buildOmnivoreAddressCountryFields($country_id, $zone_id)
		);

		$customer_name_for_db = null;
		if ($kind === 'payment') {
			$ba = isset($payload['billing_address']) && is_array($payload['billing_address']) ? $payload['billing_address'] : [];
			$fn = trim((string)($ba['first_name'] ?? ''));
			$ln = trim((string)($ba['last_name'] ?? ''));
			$cn = trim($fn . ' ' . $ln);
			$c = $payload['customer'] ?? null;
			$payload['customer'] = is_array($c) ? $c : [];
			if ($fn !== '') {
				$payload['customer']['first_name'] = $fn;
			}
			if ($ln !== '') {
				$payload['customer']['last_name'] = $ln;
			}
			if ($cn !== '') {
				$customer_name_for_db = $cn;
			}
		}

		$payment_column = null;
		$shipping_column = null;
		if ($kind === 'payment') {
			$ba = isset($payload['billing_address']) && is_array($payload['billing_address']) ? $payload['billing_address'] : [];
			$payment_column = $this->model_extension_omnivore_sale_api_order->formatOmnivoreAddressColumnFromFragment($ba);
		} else {
			$sa = isset($payload['shipping_address']) && is_array($payload['shipping_address']) ? $payload['shipping_address'] : [];
			$shipping_column = $this->model_extension_omnivore_sale_api_order->formatOmnivoreAddressColumnFromFragment($sa);
		}

		$this->model_extension_omnivore_sale_api_order->updateOmnivoreOrderPayload(
			$retailer,
			$omnivore_order_id,
			$payload,
			$customer_name_for_db,
			$payment_column,
			$shipping_column
		);

		$this->session->data['success'] = $this->language->get('text_omnivore_addresses_saved');

		$this->auditOmnivorePush('order.address.save', 'success', (string)$this->session->data['success'], [
			'retailer'          => $retailer,
			'omnivore_order_id' => $omnivore_order_id,
			'kind'              => $kind,
			'country_id'        => $country_id,
			'zone_id'           => $zone_id
		]);

		$this->response->redirect($this->url->link(
			'extension/omnivore/sale/order.info',
			'user_token=' . $this->session->data['user_token'] . '&omnivore_order_id=' . $omnivore_order_id . $return_q,
			true
		));
	}

	/**
	 * @param array<string, mixed> $source Typically $this->request->post from the add-history form.
	 */
	public function delete(): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		$this->load->language('extension/omnivore/sale/order');
		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$return_q = $this->buildOmnivoreOrderListReturnQuery($this->request->post);
		$list_url = $this->url->link(
			'extension/omnivore/module/omnivore_api_connector.orders',
			'user_token=' . $this->session->data['user_token'] . $return_q,
			true
		);

		if (
			!$this->user->hasPermission('modify', 'extension/omnivore/module/omnivore_api_connector')
			|| !$this->user->hasPermission('access', 'sale/order')
		) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->auditOmnivorePush('order.delete', 'denied', (string)$this->session->data['error']);
			$this->response->redirect($list_url);

			return;
		}

		$selected_raw = isset($this->request->post['selected']) ? (array)$this->request->post['selected'] : [];
		$selected_ids = [];

		foreach ($selected_raw as $value) {
			if (is_numeric($value)) {
				$oid = (int)$value;
				if ($oid > 0) {
					$selected_ids[$oid] = $oid;
				}
			}
		}

		if ($selected_ids === []) {
			$this->session->data['error'] = $this->language->get('error_delete_no_selection');
			$this->auditOmnivorePush('order.delete', 'skipped', (string)$this->session->data['error']);
			$this->response->redirect($list_url);

			return;
		}

		$retailer = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));

		if ($retailer === '') {
			$this->session->data['error'] = $this->language->get('error_omnivore_order_sync_credentials');
			$this->auditOmnivorePush('order.delete', 'failed', (string)$this->session->data['error']);
			$this->response->redirect($list_url);

			return;
		}

		$this->load->model('extension/omnivore/sale/api_order');
		$this->model_extension_omnivore_sale_api_order->ensureTable();

		$deleted = $this->model_extension_omnivore_sale_api_order->deleteOrdersByIds($retailer, array_values($selected_ids));

		if ($deleted < 1) {
			$this->session->data['error'] = $this->language->get('error_omnivore_orders_delete_none');
			$this->auditOmnivorePush('order.delete', 'failed', (string)$this->session->data['error'], [
				'retailer' => $retailer,
				'selected' => array_values($selected_ids)
			]);
		} else {
			$this->session->data['success'] = sprintf($this->language->get('text_omnivore_orders_deleted'), $deleted);
			$this->auditOmnivorePush('order.delete', 'success', (string)$this->session->data['success'], [
				'retailer' => $retailer,
				'deleted'  => $deleted,
				'selected' => array_values($selected_ids)
			]);
		}

		$this->response->redirect($list_url);
	}

	private function buildOmnivoreOrderListReturnQuery(array $source): string {
		$q = '';
		foreach (['filter_order_id', 'filter_search', 'filter_order_number', 'filter_customer', 'filter_item', 'filter_total_min', 'filter_total_max', 'filter_status', 'filter_date_from', 'filter_date_to', 'sort', 'order', 'page'] as $param) {
			$key = 'return_' . $param;
			if (isset($source[$key]) && $source[$key] !== '') {
				$q .= '&' . $param . '=' . urlencode((string)$source[$key]);
			}
		}

		return $q;
	}

	/**
	 * @param array<string, mixed>               $row
	 * @param array<int, array<string, mixed>>   $history_rows
	 *
	 * @return array<string, mixed>
	 */
	private function buildOmnivoreRefundTabData(array $row, array $history_rows, string $currency_code): array {
		$order_total = (float)($row['total'] ?? 0);
		$status = strtolower(str_replace('_', '-', trim((string)($row['status'] ?? ''))));
		$datetime_format = (string)$this->language->get('datetime_format');
		if ($datetime_format === '' || $datetime_format === 'datetime_format') {
			$datetime_format = 'Y-m-d H:i:s';
		}

		$transactions = [];
		$total_refunded = 0.0;

		foreach ($history_rows as $h) {
			$label = strtolower(str_replace('_', '-', trim((string)($h['status_label'] ?? ''))));
			if ($label !== 'refunded-online') {
				continue;
			}

			$comment = (string)($h['comment'] ?? '');
			$amount = 0.0;
			$is_full = (bool)preg_match('/full order|commande entière/i', $comment);

			if (preg_match('/(?:Amount|Montant)\s*:\s*([0-9]+(?:\.[0-9]+)?)/i', $comment, $m)) {
				$amount = (float)$m[1];
			} elseif ($is_full) {
				$amount = $order_total;
			}

			$reference = trim((string)($row['order_number'] ?? ''));
			if (preg_match('/(?:Reference|Référence)\s*:\s*(.+)$/im', $comment, $m)) {
				$reference = trim($m[1]);
			}

			$ts = strtotime((string)($h['date_added'] ?? ''));
			$transactions[] = [
				'reference' => $reference !== '' ? $reference : '—',
				'created'   => $ts ? date($datetime_format, $ts) : (string)($h['date_added'] ?? ''),
				'type'      => $this->language->get('text_refund'),
				'amount'    => $this->currency->format($amount, $currency_code, 0)
			];

			$total_refunded += $amount;
			if ($is_full) {
				$total_refunded = max($total_refunded, $order_total);
			}
		}

		if ($status === 'refunded-online' && $total_refunded < 0.01 && $order_total > 0) {
			$total_refunded = $order_total;
		}

		if ($total_refunded > $order_total && $order_total > 0) {
			$total_refunded = $order_total;
		}

		$remaining = round(max(0, $order_total - $total_refunded), 2);
		$refundable = in_array($status, ['pending-shipped', 'processed', 'shipped', 'picked-up', 'refunded-online'], true);

		return [
			'order_total_formatted'     => $this->currency->format($order_total, $currency_code, 0),
			'total_refunded_formatted'  => $this->currency->format($total_refunded, $currency_code, 0),
			'remaining'                 => number_format($remaining, 2, '.', ''),
			'already_refunded'          => $total_refunded > 0.009,
			'can_refund'                => $refundable && $remaining > 0.009,
			'refundable'                => $refundable,
			'transactions'              => $transactions
		];
	}

	/**
	 * @param array<string, mixed> $payload
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function extractOmnivoreRefundLineItemsFromPayload(array $payload): array {
		$raw = $payload['line_items'] ?? null;
		if (!is_array($raw)) {
			return [];
		}

		$out = [];
		foreach ($raw as $item) {
			if (!is_array($item)) {
				continue;
			}

			$product_sku = trim((string)($item['product_sku'] ?? ''));
			$variant_sku = trim((string)($item['variant_sku'] ?? ''));
			$marketplace_sku = trim((string)($item['marketplace_sku'] ?? $item['sku'] ?? ''));

			if ($product_sku === '') {
				$product_sku = $marketplace_sku;
			}

			$name = trim((string)($item['name'] ?? $item['title'] ?? $product_sku));
			$qty = (int)($item['quantity'] ?? 0);
			if ($qty < 1) {
				$qty = 1;
			}

			$out[] = [
				'name'         => $name !== '' ? $name : $product_sku,
				'product_sku'  => $product_sku,
				'variant_sku'  => $variant_sku,
				'quantity'     => $qty
			];
		}

		return $out;
	}

	/**
	 * @param array<string, mixed> $payload
	 *
	 * @return array{ok: bool, message: string, options: array<string, mixed>, comment: string}
	 */
	private function collectOmnivoreRefundFromRequest(array $payload): array {
		$reason = trim((string)($this->request->post['history_refund_reason'] ?? ''));
		$reference = trim((string)($this->request->post['history_refund_reference'] ?? ''));
		$mode = trim((string)($this->request->post['history_refund_mode'] ?? 'full'));

		if (!in_array($mode, ['full', 'partial_amount', 'partial_lines'], true)) {
			$mode = 'full';
		}

		if ($reference === '') {
			$reference = trim((string)($payload['order_number'] ?? ''));
		}

		if ($reference === '') {
			return [
				'ok'      => false,
				'message' => $this->language->get('error_omnivore_refund_reference'),
				'options' => [],
				'comment' => ''
			];
		}

		$options = [
			'reason'    => $reason,
			'reference' => $reference,
			'mode'      => $mode
		];

		$comment_bits = [
			sprintf($this->language->get('text_omnivore_refund_comment_mode_' . $mode), $reference)
		];

		if ($reason !== '') {
			$comment_bits[] = sprintf($this->language->get('text_omnivore_refund_comment_reason'), $reason);
		}

		if ($mode === 'partial_amount') {
			$amount = trim((string)($this->request->post['history_refund_total_amount'] ?? ''));
			$amount = str_replace(',', '', $amount);

			if ($amount === '' || !is_numeric($amount) || (float)$amount <= 0) {
				return [
					'ok'      => false,
					'message' => $this->language->get('error_omnivore_refund_total_amount'),
					'options' => [],
					'comment' => ''
				];
			}

			$options['total_refund_amount'] = number_format((float)$amount, 2, '.', '');
			$comment_bits[] = sprintf($this->language->get('text_omnivore_refund_comment_amount'), $options['total_refund_amount']);
		} elseif ($mode === 'full') {
			$amount = trim((string)($this->request->post['history_refund_total_amount'] ?? ''));
			$amount = str_replace(',', '', $amount);
			if ($amount !== '' && is_numeric($amount) && (float)$amount > 0) {
				$comment_bits[] = sprintf($this->language->get('text_omnivore_refund_comment_amount'), number_format((float)$amount, 2, '.', ''));
			}
		} elseif ($mode === 'partial_lines') {
			$available = $this->extractOmnivoreRefundLineItemsFromPayload($payload);
			$available_by_sku = [];
			foreach ($available as $row) {
				$key = (string)($row['product_sku'] ?? '') . '|' . (string)($row['variant_sku'] ?? '');
				$available_by_sku[$key] = $row;
			}

			$posted = $this->request->post['history_refund_lines'] ?? [];
			if (!is_array($posted)) {
				$posted = [];
			}

			$line_items = [];
			foreach ($posted as $post_row) {
				if (!is_array($post_row)) {
					continue;
				}

				$product_sku = trim((string)($post_row['product_sku'] ?? ''));
				$variant_sku = trim((string)($post_row['variant_sku'] ?? ''));
				$key = $product_sku . '|' . $variant_sku;
				$max_qty = (int)($available_by_sku[$key]['quantity'] ?? 0);
				$qty_refunded = (int)($post_row['quantity_refunded'] ?? 0);
				$refund_amount = trim((string)($post_row['refund_amount'] ?? ''));
				$refund_amount = str_replace(',', '', $refund_amount);

				if ($qty_refunded < 1 && ($refund_amount === '' || !is_numeric($refund_amount) || (float)$refund_amount <= 0)) {
					continue;
				}

				if ($product_sku === '') {
					return [
						'ok'      => false,
						'message' => $this->language->get('error_omnivore_refund_line_sku'),
						'options' => [],
						'comment' => ''
					];
				}

				if ($max_qty > 0 && $qty_refunded > $max_qty) {
					return [
						'ok'      => false,
						'message' => sprintf($this->language->get('error_omnivore_refund_line_qty'), $product_sku, $max_qty),
						'options' => [],
						'comment' => ''
					];
				}

				$line = [
					'product_sku' => $product_sku
				];

				if ($variant_sku !== '') {
					$line['variant_sku'] = $variant_sku;
				}

				$summary = $product_sku;

				if ($qty_refunded > 0) {
					$line['quantityRefunded'] = $qty_refunded;
					$summary .= ' x' . $qty_refunded;
				}

				if ($refund_amount !== '' && is_numeric($refund_amount) && (float)$refund_amount > 0) {
					$line['refund_amount'] = number_format((float)$refund_amount, 2, '.', '');
					$summary .= ' $' . $line['refund_amount'];
				}

				$line_items[] = $line;
				$comment_bits[] = sprintf($this->language->get('text_omnivore_refund_comment_line'), $summary);
			}

			if ($line_items === []) {
				return [
					'ok'      => false,
					'message' => $this->language->get('error_omnivore_refund_lines'),
					'options' => [],
					'comment' => ''
				];
			}

			$options['line_items'] = $line_items;
		}

		$comment_bits[] = $this->language->get('text_omnivore_refund_comment_marketplace');

		return [
			'ok'      => true,
			'message' => '',
			'options' => $options,
			'comment' => implode("\n", $comment_bits)
		];
	}

	/**
	 * @param array<string, mixed> $payload
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function extractOmnivoreLineItemsForInfo(array $payload): array {
		$raw = $payload['line_items'] ?? null;
		if (!is_array($raw)) {
			return [];
		}

		$out = [];
		foreach ($raw as $item) {
			if (!is_array($item)) {
				continue;
			}

			$sku = (string)($item['marketplace_sku'] ?? $item['sku'] ?? '');
			$title = (string)($item['title'] ?? $item['name'] ?? '');
			$qty = isset($item['quantity']) ? (string)$item['quantity'] : '';

			$price_str = '';
			$up = $item['unit_price'] ?? null;
			if (is_array($up)) {
				$amt = (string)($up['with_tax'] ?? $up['amount'] ?? $up['without_tax'] ?? '');
				$cur = (string)($up['currency'] ?? '');
				$price_str = $amt !== '' ? ($cur !== '' ? $amt . ' ' . $cur : $amt) : '';
			}

			$line_total_str = '';
			$tp = $item['total_price'] ?? null;
			if (is_array($tp)) {
				$lt = (string)($tp['with_tax'] ?? $tp['amount'] ?? '');
				$cur = (string)($tp['currency'] ?? '');
				$line_total_str = $lt !== '' ? ($cur !== '' ? $lt . ' ' . $cur : $lt) : '';
			}

			$opts = [];
			$rawOpts = $item['options'] ?? $item['product_options'] ?? null;
			if (is_array($rawOpts)) {
				foreach ($rawOpts as $opt) {
					if (!is_array($opt)) {
						continue;
					}

					$on = (string)($opt['name'] ?? $opt['title'] ?? '');
					$ov = (string)($opt['value'] ?? $opt['display_value'] ?? '');
					if ($on === '' && $ov === '') {
						continue;
					}

					$opts[] = ['name' => $on, 'value' => $ov];
				}
			}

			$out[] = [
				'sku'         => $sku,
				'title'       => $title,
				'name'        => $title,
				'quantity'    => $qty,
				'unit_price'  => $price_str,
				'line_total'  => $line_total_str,
				'options'     => $opts
			];
		}

		return $out;
	}

	/**
	 * @param array<string, mixed> $payload Decoded Omnivore order JSON from local cache.
	 */
	private function omnivoreOrderAddressFromPayload(array $payload, string $kind): ?array {
		$keys = $kind === 'payment'
			? ['billing_address', 'payment_address']
			: ['shipping_address', 'delivery_address'];

		foreach ($keys as $key) {
			$v = $payload[$key] ?? null;
			if (is_array($v)) {
				return $v;
			}
		}

		$customer = $payload['customer'] ?? null;
		if (!is_array($customer)) {
			return null;
		}

		foreach ($keys as $key) {
			$v = $customer[$key] ?? null;
			if (is_array($v)) {
				return $v;
			}
		}

		return null;
	}

	/**
	 * @param array<string, mixed>|null $raw Omnivore address object (line1, city, …).
	 *
	 * @return array<int, string> Non-empty lines for display.
	 */
	private function extractOmnivoreAddressLines(?array $raw): array {
		if ($raw === null) {
			return [];
		}

		$lines = [];

		$fn = trim((string)($raw['first_name'] ?? ''));
		$ln = trim((string)($raw['last_name'] ?? ''));
		$name = trim($fn . ' ' . $ln);
		if ($name !== '') {
			$lines[] = $name;
		}

		$l1 = trim((string)($raw['line1'] ?? $raw['address_1'] ?? $raw['address_line1'] ?? ''));
		if ($l1 !== '') {
			$lines[] = $l1;
		}

		$l2 = trim((string)($raw['line2'] ?? $raw['address_2'] ?? $raw['address_line2'] ?? ''));
		if ($l2 !== '') {
			$lines[] = $l2;
		}

		$city = trim((string)($raw['city'] ?? $raw['suburb'] ?? ''));
		$state = trim((string)($raw['state'] ?? $raw['region'] ?? $raw['state_or_region'] ?? ''));
		$postcode = trim((string)($raw['postcode'] ?? $raw['postal_code'] ?? $raw['zip'] ?? ''));
		$city_line = $city;
		if ($state !== '') {
			$city_line .= ($city_line !== '' ? ', ' : '') . $state;
		}
		if ($postcode !== '') {
			$city_line .= ($city_line !== '' ? ' ' : '') . $postcode;
		}
		if ($city_line !== '') {
			$lines[] = $city_line;
		}

		$country = trim((string)($raw['country_name'] ?? ''));
		$cc = trim((string)($raw['country_code'] ?? ''));
		if ($country !== '' && $cc !== '' && strcasecmp($country, $cc) !== 0) {
			$lines[] = $country . ' (' . $cc . ')';
		} elseif ($country !== '') {
			$lines[] = $country;
		} elseif ($cc !== '') {
			$lines[] = $cc;
		}

		$phone = trim((string)($raw['phone'] ?? $raw['telephone'] ?? ''));
		if ($phone !== '') {
			$lines[] = $phone;
		}

		return $lines;
	}

	/**
	 * @param array<string, mixed>|null $raw Address fragment from Omnivore payload.
	 *
	 * @return array<string, string>
	 */
	private function flattenOmnivoreAddressForForm(?array $raw): array {
		if ($raw === null) {
			$raw = [];
		}

		$pick = static function (array $a, string $k, string ...$alts): string {
			foreach (array_merge([$k], $alts) as $key) {
				if (isset($a[$key]) && $a[$key] !== null && $a[$key] !== '') {
					return trim((string)$a[$key]);
				}
			}

			return '';
		};

		return [
			'first_name'   => $pick($raw, 'first_name', 'firstname'),
			'last_name'    => $pick($raw, 'last_name', 'lastname'),
			'line1'        => $pick($raw, 'line1', 'address_1', 'address_line1', 'street'),
			'line2'        => $pick($raw, 'line2', 'address_2', 'address_line2'),
			'city'         => $pick($raw, 'city', 'suburb', 'town'),
			'state'        => $pick($raw, 'state', 'region', 'state_or_region', 'province', 'state_code'),
			'postcode'     => $pick($raw, 'postcode', 'postal_code', 'zip', 'zip_code'),
			'country_name' => $pick($raw, 'country_name'),
			'country_code' => $pick($raw, 'country_code', 'country_iso', 'iso_code_2'),
			'phone'        => $pick($raw, 'phone', 'telephone', 'mobile', 'phone_number'),
		];
	}

	/**
	 * @param array<string, mixed> $in Raw POST fragment (omnivore_billing / omnivore_shipping).
	 *
	 * @return array<string, string> Keys match Omnivore address JSON.
	 */
	private function sanitizePostedOmnivoreAddress(array $in): array {
		$t = static function (array $a, string $k, int $max): string {
			return substr(trim((string)($a[$k] ?? '')), 0, $max);
		};

		return [
			'first_name' => $t($in, 'first_name', 128),
			'last_name'  => $t($in, 'last_name', 128),
			'line1'      => $t($in, 'line1', 255),
			'line2'      => $t($in, 'line2', 255),
			'city'       => $t($in, 'city', 128),
			'postcode'   => $t($in, 'postcode', 32),
			'phone'      => $t($in, 'phone', 64),
		];
	}

	/**
	 * Maps OpenCart country / zone to Omnivore address fields.
	 *
	 * @return array{country_code: string, country_name: string, state: string}
	 */
	private function buildOmnivoreAddressCountryFields(int $country_id, int $zone_id): array {
		$out = [
			'country_code' => '',
			'country_name' => '',
			'state'        => '',
		];

		if ($country_id > 0) {
			$this->load->model('localisation/country');
			$c = $this->model_localisation_country->getCountry($country_id);
			if (is_array($c)) {
				$out['country_code'] = strtoupper(substr((string)($c['iso_code_2'] ?? ''), 0, 2));
				$out['country_name'] = (string)($c['name'] ?? '');
			}
		}

		if ($zone_id > 0) {
			$this->load->model('localisation/zone');
			$z = $this->model_localisation_zone->getZone($zone_id);
			if (is_array($z)) {
				$code = strtoupper(trim((string)($z['code'] ?? '')));
				$out['state'] = $code !== '' ? $code : (string)($z['name'] ?? '');
			}
		}

		return $out;
	}

	private function resolveOmnivoreCountryIdFromIso2(string $iso): int {
		$iso = strtoupper(trim($iso));
		if (strlen($iso) !== 2) {
			return 0;
		}

		$this->load->model('localisation/country');
		foreach ($this->model_localisation_country->getCountries() as $row) {
			if (strtoupper((string)($row['iso_code_2'] ?? '')) === $iso) {
				return (int)($row['country_id'] ?? 0);
			}
		}

		return 0;
	}

	/**
	 * @param array<string, mixed> $order_info Result of model_sale_order->getOrder()
	 */
	private function formatOpenCartShippingMethodLabel(array $order_info): string {
		$sm = $order_info['shipping_method'] ?? null;
		if ($sm === null || $sm === [] || $sm === '') {
			return '';
		}
		if (is_array($sm)) {
			return trim((string)($sm['name'] ?? ''));
		}

		return trim((string)$sm);
	}

	/**
	 * @param array<string, mixed> $payload Decoded Omnivore order JSON
	 */
	/**
	 * Carrier / tracking fields used when pushing `shipped` to Omnivore (order object or nested `shipping`).
	 *
	 * @param array<string, mixed> $payload
	 * @return array{carrier: string, tracking: string}
	 */
	private function omnivoreOrderShippingTrackingFromPayload(array $payload): array {
		$carrier = '';
		foreach (['shipping_carrier', 'carrier'] as $k) {
			$v = $payload[$k] ?? null;
			if (is_string($v) && trim($v) !== '') {
				$carrier = trim($v);
				break;
			}
		}

		$tracking = '';
		foreach (['shipping_tracking_code', 'shipping_tracking', 'tracking_number', 'tracking_code'] as $k) {
			$v = $payload[$k] ?? null;
			if (is_string($v) && trim($v) !== '') {
				$tracking = trim($v);
				break;
			}
		}

		$ship = $payload['shipping'] ?? null;
		if (is_array($ship)) {
			if ($carrier === '') {
				foreach (['carrier', 'shipping_carrier'] as $k) {
					$v = $ship[$k] ?? null;
					if (is_string($v) && trim($v) !== '') {
						$carrier = trim($v);
						break;
					}
				}
			}
			if ($tracking === '') {
				foreach (['tracking_code', 'tracking_number', 'shipping_tracking_code'] as $k) {
					$v = $ship[$k] ?? null;
					if (is_string($v) && trim($v) !== '') {
						$tracking = trim($v);
						break;
					}
				}
			}
		}

		if ($carrier === '') {
			$carrier = 'Shippit';
		}

		return ['carrier' => $carrier, 'tracking' => $tracking];
	}

	private function formatOmnivorePayloadShippingMethod(array $payload): string {
		foreach (['shipping_method_name', 'shipping_service_name', 'ship_service_name', 'carrier_name'] as $k) {
			$v = $payload[$k] ?? null;
			if (is_string($v) && trim($v) !== '') {
				return trim($v);
			}
		}

		$sm = $payload['shipping_method'] ?? null;
		if (is_string($sm) && trim($sm) !== '') {
			return trim($sm);
		}
		if (is_array($sm)) {
			$n = trim((string)($sm['name'] ?? $sm['title'] ?? ''));
			if ($n !== '') {
				return $n;
			}
		}

		return '';
	}

	private function resolveOmnivoreZoneId(int $country_id, string $state_label): int {
		if ($country_id < 1 || trim($state_label) === '') {
			return 0;
		}

		$want = mb_strtolower(trim($state_label));
		$this->load->model('localisation/zone');
		foreach ($this->model_localisation_zone->getZonesByCountryId($country_id) as $row) {
			$n = mb_strtolower(trim((string)($row['name'] ?? '')));
			$c = mb_strtolower(trim((string)($row['code'] ?? '')));
			if ($n === $want || $c === $want) {
				return (int)($row['zone_id'] ?? 0);
			}
		}

		return 0;
	}

	/**
	 * @param array<string, mixed> $json
	 */
	private function jsonResponse(array $json): void {
		$this->response->addHeader('Content-Type: application/json; charset=utf-8');

		$encoded = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

		if ($encoded === false) {
			$encoded = json_encode([
				'success' => false,
				'message' => 'Could not encode JSON response.'
			], JSON_UNESCAPED_UNICODE);
		}

		$this->response->setOutput((string)$encoded);
	}

	private function syncOpenCartPrintLabelStatus(int $oc_order_id, string $comment, int $user_id): void {
		if ($oc_order_id < 1) {
			return;
		}

		try {
			$exists = $this->db->query(
				"SELECT `order_id` FROM `" . DB_PREFIX . "order` WHERE `order_id` = '" . (int)$oc_order_id . "' LIMIT 1"
			);
			if (!$exists->num_rows) {
				return;
			}

			$this->load->model('sale/order');
			$label_status_id = \Opencart\System\Library\ShippitLabel::ORDER_STATUS_PRINT_LABEL;
			$this->model_sale_order->addHistoryThruAPI(
				$oc_order_id,
				$label_status_id,
				0,
				$comment,
				$user_id
			);
			$this->db->query(
				"UPDATE `" . DB_PREFIX . "order` SET `order_status_id` = '" . (int)$label_status_id . "'
				 WHERE `order_id` = '" . (int)$oc_order_id . "'"
			);
		} catch (\Throwable $e) {
			$this->auditOmnivorePush('order.mark_processed_and_label', 'failed', 'OpenCart label status was not updated: ' . substr($e->getMessage(), 0, 400), [
				'oc_order_id' => $oc_order_id
			]);
		}
	}

	private function isAllowedShippitLabelUrl(string $url): bool {
		$parts = parse_url($url);
		if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
			return false;
		}

		if (!in_array(strtolower((string)$parts['scheme']), ['http', 'https'], true)) {
			return false;
		}

		$host = strtolower((string)$parts['host']);

		$allowed_hosts = [
			'shippit.com',
			'app.shippit.com',
			'app.staging.shippit.com',
		];

		foreach ($allowed_hosts as $allowed) {
			if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
				return true;
			}
		}

		if (str_contains($host, 'amazonaws.com') || str_ends_with($host, '.cloudfront.net')) {
			return true;
		}

		return false;
	}

	/**
	 * True when the cached status is the Processed lifecycle status.
	 * The per-order Process & Print Label button is hidden for that status.
	 */
	private function isProcessedOmnivoreStatus(string $status_lc): bool {
		$status_lc = $this->normalizeOmnivoreListStatus($status_lc);

		if ($status_lc === 'processed') {
			return true;
		}

		$this->loadOmnivoreOrderStatusModel();
		$model = $this->model_extension_omnivore_localisation_order_status;

		if (!$model->isLocalHistoryValue($status_lc)) {
			return false;
		}

		$id = (int)substr($status_lc, strlen('local:'));

		if ($id < 1) {
			return false;
		}

		if ($id === $model->getOrderStatusIdByCode('processed')) {
			return true;
		}

		$row = $model->getOrderStatus($id);

		return $model->normalizeCode((string)($row['code'] ?? '')) === 'processed';
	}

	/**
	 * Toolbar and row Process & Print Label statuses.
	 * Processed itself is excluded from the row button by isProcessedOmnivoreStatus().
	 */
	private function canProcessAndPrintLabelStatus(string $status_lc): bool {
		$status_lc = $this->normalizeOmnivoreListStatus($status_lc);

		$allowed = ['invoiced', 'processed', 'local:11', 'processed-print-label', 'shippit-label-ready'];

		if (in_array($status_lc, $allowed, true)) {
			return true;
		}

		$this->loadOmnivoreOrderStatusModel();
		$model = $this->model_extension_omnivore_localisation_order_status;

		if (!$model->isLocalHistoryValue($status_lc)) {
			return false;
		}

		$id = (int)substr($status_lc, strlen('local:'));

		if ($id < 1) {
			return false;
		}

		if ($id === $model->getOrderStatusIdByCode('processed') || $id === $model->getOrderStatusIdByCode('invoiced')) {
			return true;
		}

		$row = $model->getOrderStatus($id);
		$code = $model->normalizeCode((string)($row['code'] ?? ''));

		return in_array($code, ['processed', 'invoiced'], true);
	}

	private function omnivoreStatusCountColor(string $status): string {
		$colors = [
			'processed'                      => '#1E88E5',
			'processing'                     => '#1E88E5',
			'created'                        => '#ff1cef',
			'pending-retailer-confirmation'  => '#ff1cef',
			'invoiced'                       => '#26A69A',
			'shipped'                        => '#00c30f'
		];

		return $colors[$this->normalizeOmnivoreListStatus($status)] ?? '#6c757d';
	}

	private function normalizeOmnivoreListStatus(string $status): string {
		$status = strtolower(trim($status));
		$status = str_replace(['_', ' '], '-', $status);

		if ($status === 'invoice') {
			return 'invoiced';
		}

		return $status;
	}

	/**
	 * Display label for an Omnivore lifecycle status. Uses localisation names when configured.
	 */
	private function formatOmnivoreHistoryStatusLabel(string $status): string {
		$status = trim($status);
		if ($status === '') {
			return '';
		}

		$map = $this->getOmnivoreStatusNameMap();
		if (isset($map[$status]) && trim($map[$status]) !== '') {
			return $map[$status];
		}

		$custom = [
			'shippit-label-ready'         => 'text_omnivore_status_shippit_label_ready',
			'shipment-queued'             => 'text_omnivore_status_shipment_queued',
			'shipment-failed'             => 'text_omnivore_status_shipment_failed',
			'pending-payment-confirmed'   => 'text_omnivore_status_pending_payment_confirmed',
			'local:11'                    => 'text_omnivore_status_processed_print_label',
			'processed-print-label'       => 'text_omnivore_status_processed_print_label'
		];
		if (isset($custom[$status])) {
			return $this->language->get($custom[$status]);
		}

		$words = preg_split('/[-_\s]+/', strtolower($status), -1, PREG_SPLIT_NO_EMPTY);
		if ($words === false || $words === []) {
			return ucfirst(strtolower($status));
		}

		foreach ($words as $i => $word) {
			$words[$i] = ucfirst($word);
		}

		return implode(' ', $words);
	}

	/**
	 * Statuses shown in the Omnivore order history dropdown (from localisation settings).
	 *
	 * @return array<int, string>
	 */
	private function getOmnivoreHistoryStatuses(): array {
		$this->loadOmnivoreOrderStatusModel();

		$codes = $this->model_extension_omnivore_localisation_order_status->getOrderStatusCodes();

		if ($codes !== []) {
			return $codes;
		}

		return [
			'created',
			'invoiced',
			'processed',
			'pending-shipped',
			'shipped',
			'hold',
			'pending-payment-confirmed',
			'pending-retailer-confirmation',
			'retailer-cancellation',
			'refunded-online'
		];
	}

	private function omnivoreHistoryStatusShouldPush(string $status_label): bool {
		$this->loadOmnivoreOrderStatusModel();

		return $this->model_extension_omnivore_localisation_order_status->shouldPushToOmnivore($status_label);
	}

	/**
	 * @return array<string, string> code => display name
	 */
	private function getOmnivoreStatusNameMap(): array {
		if ($this->omnivore_status_name_map !== null) {
			return $this->omnivore_status_name_map;
		}

		$this->loadOmnivoreOrderStatusModel();

		$this->omnivore_status_name_map = $this->model_extension_omnivore_localisation_order_status->getNameMap();

		return $this->omnivore_status_name_map;
	}

	private function loadOmnivoreOrderStatusModel(): void {
		$this->load->model('extension/omnivore/localisation/order_status');
		$this->model_extension_omnivore_localisation_order_status->ensureTable();
	}
}
