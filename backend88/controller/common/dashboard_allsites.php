<?php
namespace Opencart\Admin\Controller\Common;
/**
 * Central dashboard aggregating stats from this store and configured remote sites.
 */
class DashboardAllsites extends \Opencart\System\Engine\Controller {

	/**
	 * @return void
	 */
	public function index(): void {
		$this->load->language('common/dashboard_allsites');
		$this->document->setTitle($this->language->get('heading_title'));
		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('common/dashboard_allsites', 'user_token=' . $this->session->data['user_token'])
		];
		$data['user_token'] = $this->session->data['user_token'];
		$data['can_modify'] = $this->user->hasPermission('modify', 'common/dashboard_allsites');
		$this->load->model('common/dashboard_allsites');
		$form = $this->model_common_dashboard_allsites->getFormConfig();
		$data['sites'] = $this->model_common_dashboard_allsites->getEnabledSites();
		$data['sites_config'] = $form['sites'];
		$data['location_status'] = !empty($form['location_status']);
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');
		$this->response->setOutput($this->load->view('common/dashboard_allsites', $data));
	}

	/**
	 * JSON aggregate for all configured sites.
	 *
	 * @return void
	 */
	public function stats(): void {
		$this->load->language('common/dashboard_allsites');
		$json = [];
		try {
			if (!$this->user->hasPermission('access', 'common/dashboard_allsites')) {
				$json['error'] = $this->language->get('error_permission');
			} else {
				$range = isset($this->request->get['range']) ? (string)$this->request->get['range'] : 'week';
				$date_from = isset($this->request->get['date_from']) ? (string)$this->request->get['date_from'] : null;
				$date_to = isset($this->request->get['date_to']) ? (string)$this->request->get['date_to'] : null;
				$stats = new \Opencart\System\Library\DashboardStats($this->registry);
				$this->load->model('common/dashboard_allsites');
				if ($range === 'custom') {

					$resolved = $stats->resolveCustomRange($date_from, $date_to);
					if (!empty($resolved['error'])) {
						$json['error'] = $resolved['error'];
					} else {
						$json = $this->model_common_dashboard_allsites->fetchAll('custom', $resolved['from'], $resolved['to']);
					}
				} else {
					$range = $stats->normalizeRange($range);
					$json = $this->model_common_dashboard_allsites->fetchAll($range);
				}
			}
		} catch (\Throwable $e) {
			$json['error'] = $e->getMessage();
		}
		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * JSON location aggregate (shipping zone / postcode) for all configured sites.
	 *
	 * @return void
	 */
	public function location(): void {
		$this->load->language('common/dashboard_allsites');
		$json = [];

		try {
			if (!$this->user->hasPermission('access', 'common/dashboard_allsites')) {
				$json['error'] = $this->language->get('error_permission');
			} else {
				$this->load->model('common/dashboard_allsites');

				if (!$this->model_common_dashboard_allsites->isLocationEnabled()) {
					$json['error'] = $this->language->get('error_location_disabled');
				} else {
					$range = isset($this->request->get['range']) ? (string)$this->request->get['range'] : 'week';
					$date_from = isset($this->request->get['date_from']) ? (string)$this->request->get['date_from'] : null;
					$date_to = isset($this->request->get['date_to']) ? (string)$this->request->get['date_to'] : null;
					$postcode = isset($this->request->get['postcode']) ? (string)$this->request->get['postcode'] : '';
					$zone_id = isset($this->request->get['zone_id']) ? (int)$this->request->get['zone_id'] : 0;
					$stats = new \Opencart\System\Library\DashboardStats($this->registry);

					if ($range === 'custom') {
						$resolved = $stats->resolveCustomRange($date_from, $date_to);

						if (!empty($resolved['error'])) {
							$json['error'] = $resolved['error'];
						} else {
							$json = $this->model_common_dashboard_allsites->fetchAllLocation('custom', $resolved['from'], $resolved['to'], $postcode, $zone_id);
						}
					} else {
						$range = $stats->normalizeRange($range);
						$json = $this->model_common_dashboard_allsites->fetchAllLocation($range, null, null, $postcode, $zone_id);
					}
				}
			}
		} catch (\Throwable $e) {
			$json['error'] = $e->getMessage();
		}

		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * JSON daily report (Date / Site / Orders / Items / Sales / COGS / GST / Postcode / State).
	 *
	 * @return void
	 */
	public function report(): void {
		$this->load->language('common/dashboard_allsites');
		$json = [];

		try {
			if (!$this->user->hasPermission('access', 'common/dashboard_allsites')) {
				$json['error'] = $this->language->get('error_permission');
			} else {
				$this->load->model('common/dashboard_allsites');

				if (!$this->model_common_dashboard_allsites->isLocationEnabled()) {
					$json['error'] = $this->language->get('error_location_disabled');
				} else {
					$range = isset($this->request->get['range']) ? (string)$this->request->get['range'] : 'week';
					$date_from = isset($this->request->get['date_from']) ? (string)$this->request->get['date_from'] : null;
					$date_to = isset($this->request->get['date_to']) ? (string)$this->request->get['date_to'] : null;
					$stats = new \Opencart\System\Library\DashboardStats($this->registry);

					if ($range === 'custom') {
						$resolved = $stats->resolveCustomRange($date_from, $date_to);

						if (!empty($resolved['error'])) {
							$json['error'] = $resolved['error'];
						} else {
							$json = $this->model_common_dashboard_allsites->fetchAllReport('custom', $resolved['from'], $resolved['to']);
						}
					} else {
						$range = $stats->normalizeRange($range);
						$json = $this->model_common_dashboard_allsites->fetchAllReport($range);
					}
				}
			}
		} catch (\Throwable $e) {
			$json['error'] = $e->getMessage();
		}

		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * JSON product sales (Date / Barcode / Product / Brand / Site / Orders / Units / Gross Sales / COGS / GST).
	 *
	 * @return void
	 */
	public function product(): void {
		$this->load->language('common/dashboard_allsites');
		$json = [];

		try {
			if (!$this->user->hasPermission('access', 'common/dashboard_allsites')) {
				$json['error'] = $this->language->get('error_permission');
			} else {
				$this->load->model('common/dashboard_allsites');

				$range = isset($this->request->get['range']) ? (string)$this->request->get['range'] : 'week';
				$date_from = isset($this->request->get['date_from']) ? (string)$this->request->get['date_from'] : null;
				$date_to = isset($this->request->get['date_to']) ? (string)$this->request->get['date_to'] : null;
				$stats = new \Opencart\System\Library\DashboardStats($this->registry);

				if ($range === 'custom') {
					$resolved = $stats->resolveCustomRange($date_from, $date_to);

					if (!empty($resolved['error'])) {
						$json['error'] = $resolved['error'];
					} else {
						$json = $this->model_common_dashboard_allsites->fetchAllProduct('custom', $resolved['from'], $resolved['to']);
					}
				} else {
					$range = $stats->normalizeRange($range);
					$json = $this->model_common_dashboard_allsites->fetchAllProduct($range);
				}
			}
		} catch (\Throwable $e) {
			$json['error'] = $e->getMessage();
		}

		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Order statuses for one site (local DB or remote feed/dashboard_statuses).
	 *
	 * @return void
	 */
	public function siteStatuses(): void {
		$this->load->language('common/dashboard_allsites');
		$json = [];
		if (!$this->user->hasPermission('access', 'common/dashboard_allsites')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$this->load->model('common/dashboard_allsites');
			$site_index = isset($this->request->get['site_index']) ? (int)$this->request->get['site_index'] : -1;
			$sites = $this->model_common_dashboard_allsites->getSites();
			if ($site_index >= 0 && isset($sites[$site_index])) {
				$site = $sites[$site_index];
			} else {
				$site = [
					'local'        => !empty($this->request->get['local']),
					'url'          => isset($this->request->get['url']) ? (string)$this->request->get['url'] : '',
					'api_key'      => isset($this->request->get['api_key']) ? (string)$this->request->get['api_key'] : '',
					'api_username' => isset($this->request->get['api_username']) ? (string)$this->request->get['api_username'] : ''
				];
			}
			$json = $this->model_common_dashboard_allsites->fetchSiteStatuses($site);
		}
		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Save dashboard API key and site list from modal form.
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('common/dashboard_allsites');
		$json = [];

		if (!$this->user->hasPermission('modify', 'common/dashboard_allsites')) {
			$json['error'] = $this->language->get('error_modify');
		} else {
			$sites = isset($this->request->post['sites']) && is_array($this->request->post['sites']) ? $this->request->post['sites'] : [];
			$location_status = !empty($this->request->post['location_status']);
			$this->load->model('common/dashboard_allsites');
			$error = $this->model_common_dashboard_allsites->saveFormConfig($sites);
			if ($error !== null) {
				$json['error'] = $error;
			} else {
				$this->model_common_dashboard_allsites->saveLocationEnabled($location_status);
				$json['success'] = $this->language->get('text_success');
			}
		}
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

}

