<?php
namespace Opencart\Catalog\Controller\Feed;
/**
 * JSON stats for multi-site dashboard (shared secret via oc_dashboard_allsite_config).
 *
 * GET index.php?route=feed/dashboard&range=week&api_key=...&api_username=...
 */
class Dashboard extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$json = [];

		$auth_error = $this->validateApiRequest($this->request->get);

		if ($auth_error !== null) {
			$json['error'] = $auth_error;
		} else {
			$range = isset($this->request->get['range']) ? (string)$this->request->get['range'] : 'week';
			$site_code = isset($this->request->get['site_code']) ? (string)$this->request->get['site_code'] : '';
			$date_from = isset($this->request->get['date_from']) ? (string)$this->request->get['date_from'] : null;
			$date_to = isset($this->request->get['date_to']) ? (string)$this->request->get['date_to'] : null;

			$status_filters = \Opencart\System\Library\DashboardStats::parseStatusFiltersFromRequest($this->request->get);

			$stats = new \Opencart\System\Library\DashboardStats($this->registry);
			$stats->setStatusFilters($status_filters['orders'], $status_filters['sales']);

			$json = $stats->getPayload($range, $site_code, $date_from, $date_to);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function getApiKey(): string {
		$query = $this->db->query("SELECT `api_key` FROM `" . DB_PREFIX . "dashboard_allsite_config` LIMIT 1");

		if ($query->num_rows) {
			return (string)$query->row['api_key'];
		}

		return '';
	}

	public function getApiUsername(): string {
		$query = $this->db->query("SELECT `api_username` FROM `" . DB_PREFIX . "dashboard_allsite_config` LIMIT 1");

		if ($query->num_rows) {
			return (string)$query->row['api_username'];
		}

		return '';
	}

	/**
	 * @param array<string, mixed> $get
	 *
	 * @return string|null Error message, or null when credentials are valid
	 */
	public function validateApiRequest(array $get): ?string {
		$expected_key = $this->getApiKey();
		$expected_username = $this->getApiUsername();

		if ($expected_key === '') {
			return 'Dashboard API is not configured on this store.';
		}

		if (!isset($get['api_key']) || !hash_equals($expected_key, (string)$get['api_key'])) {
			return 'Invalid API key.';
		}

		if ($expected_username !== '' && (!isset($get['api_username']) || !hash_equals($expected_username, (string)$get['api_username']))) {
			return 'Invalid API username.';
		}

		return null;
	}
}
