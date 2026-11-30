<?php
namespace Opencart\Admin\Controller\Salesforce;
/**
 * Salesforce integration settings (stored in oc_setting, code `salesforce`).
 */
class Salesforce extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('salesforce/salesforce');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('salesforce/salesforce', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('salesforce/salesforce.save', 'user_token=' . $this->session->data['user_token']);

		$data['salesforce_status'] = $this->config->get('salesforce_status');
		$data['salesforce_redirect_uri'] = (string)$this->config->get('salesforce_redirect_uri');
		$data['salesforce_base_url'] = (string)$this->config->get('salesforce_base_url');
		$data['salesforce_client_id'] = (string)$this->config->get('salesforce_client_id');

		$catalog_root = '';

		if (defined('HTTPS_CATALOG')) {
			$catalog_root = HTTPS_CATALOG;
		} elseif (defined('HTTP_CATALOG')) {
			$catalog_root = HTTP_CATALOG;
		}

		$data['suggested_redirect_uri'] = $catalog_root ? rtrim($catalog_root, '/') . '/index.php?route=api/salesforce/callback' : '';

		$data['salesforce_client_secret'] = (string)$this->config->get('salesforce_client_secret');
		$data['salesforce_access_token'] = (string)$this->config->get('salesforce_access_token');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('salesforce/salesforce', $data));
	}

	public function save(): void {
		$this->load->language('salesforce/salesforce');

		$json = [];

		if (!$this->user->hasPermission('modify', 'salesforce/salesforce')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('setting/setting');

			$existing = $this->model_setting_setting->getSetting('salesforce', 0);

			$base_url = rtrim(trim($this->request->post['salesforce_base_url'] ?? ''), '/');

			$data = [
				'salesforce_status'         => !empty($this->request->post['salesforce_status']) ? '1' : '0',
				'salesforce_redirect_uri'   => trim($this->request->post['salesforce_redirect_uri'] ?? ''),
				'salesforce_base_url'       => $base_url,
				'salesforce_client_id'      => trim($this->request->post['salesforce_client_id'] ?? ''),
				'salesforce_client_secret'  => trim($this->request->post['salesforce_client_secret'] ?? ''),
				'salesforce_access_token'   => trim($this->request->post['salesforce_access_token'] ?? ''),
			];

			$merged = array_merge($existing, $data);
			$final = [];

			foreach ($merged as $key => $value) {
				if (str_starts_with((string)$key, 'salesforce')) {
					$final[$key] = $value;
				}
			}

			$this->model_setting_setting->editSetting('salesforce', $final);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * List OpenCart customers that have a Salesforce Account Id stored locally.
	 */
	public function customer(): void {
		$this->load->language('salesforce/salesforce');

		$this->document->setTitle($this->language->get('heading_synced_customers'));

		$url = '';

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . (int)$this->request->get['page'];
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('salesforce/salesforce', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_synced_customers'),
			'href' => $this->url->link('salesforce/salesforce.customer', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		if ($page < 1) {
			$page = 1;
		}

		$limit = (int)$this->config->get('config_pagination_admin');
		if ($limit < 1) {
			$limit = 20;
		}

		$total_query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "salesforce_customer`");
		$total = (int)($total_query->row['total'] ?? 0);

		$offset = ($page - 1) * $limit;

		$list_query = $this->db->query(
			"SELECT s.`id`, s.`oc_customer_id`, s.`salesforce_customer_id`, c.`firstname`, c.`lastname`, c.`email`, c.`status` " .
			"FROM `" . DB_PREFIX . "salesforce_customer` s " .
			"LEFT JOIN `" . DB_PREFIX . "customer` c ON c.`customer_id` = s.`oc_customer_id` " .
			"ORDER BY s.`id` DESC LIMIT " . (int)$offset . "," . (int)$limit
		);

		$data['customers'] = [];

		foreach ($list_query->rows as $row) {
			$name = trim((string)($row['firstname'] ?? '') . ' ' . (string)($row['lastname'] ?? ''));

			if ($name === '') {
				$name = '—';
			}

			$data['customers'][] = [
				'id'                     => (int)$row['id'],
				'oc_customer_id'         => (int)$row['oc_customer_id'],
				'salesforce_customer_id' => $row['salesforce_customer_id'],
				'name'                   => $name,
				'email'                  => (string)($row['email'] ?? ''),
				'status_text'            => !empty($row['status']) ? $this->language->get('text_enabled') : $this->language->get('text_disabled'),
				'edit'                   => $this->url->link('customer/customer.form', 'user_token=' . $this->session->data['user_token'] . '&customer_id=' . (int)$row['oc_customer_id'])
			];
		}

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('salesforce/salesforce.customer', 'user_token=' . $this->session->data['user_token'] . '&page={page}')
		]);

		$from = $total ? $offset + 1 : 0;
		$to = min($offset + $limit, $total);

		$data['results'] = sprintf(
			$this->language->get('text_pagination'),
			$from,
			$to,
			$total,
			$limit ? (int)ceil($total / $limit) : 0
		);

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('salesforce/customer', $data));
	}
}
