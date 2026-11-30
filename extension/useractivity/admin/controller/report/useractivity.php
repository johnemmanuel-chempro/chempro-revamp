<?php
namespace Opencart\Admin\Controller\Extension\Useractivity\Report;
/**
 * Class User Activity
 *
 * @package Opencart\Admin\Controller\Extension\Useractivity\Report
 */
class UserActivity extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/useractivity/report/useractivity');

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
			'href' => $this->url->link('extension/useractivity/report/useractivity', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/useractivity/report/useractivity.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=report');

		$data['report_useractivity_status'] = $this->config->get('report_useractivity_status');
		$data['report_useractivity_sort_order'] = $this->config->get('report_useractivity_sort_order');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/useractivity/report/useractivity_form', $data));
	}

	/**
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/useractivity/report/useractivity');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/useractivity/report/useractivity')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('report_useractivity', $this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * @return void
	 */
	public function report(): void {
		$this->load->language('extension/useractivity/report/useractivity');

		$this->load->model('extension/useractivity/report/useractivity');

		$this->load->model('user/user');

		$data['users'] = array();

		$users = $this->model_user_user->getUsers();

		foreach ($users as $user) {
			$data['users'][] = array(
				'user_id'	=> $user['user_id'],
				'name' 		=> $user['firstname'] . ' ' . $user['lastname']
			);
		}

		$this->load->model('user/user_group');

		$data['user_groups'] = array();

		$user_groups = $this->model_user_user_group->getUserGroups();

		foreach ($user_groups as $user_group) {
			$data['user_groups'][] = array(
				'user_group_id'	=> $user_group['user_group_id'],
				'name' 			=> $user_group['name']
			);
		}

		$data['items'] = array();

		$items = $this->model_extension_useractivity_report_useractivity->getItems();

		foreach ($items as $item) {
			$data['items'][] = $item['item'];
		}

		$data['labels'] = array();

		$labels = $this->model_extension_useractivity_report_useractivity->getLabels();

		foreach ($labels as $label) {
			$data['labels'][] = $label['label'];
		}

		$data['list'] = $this->getReport();

		$data['user_token'] = $this->session->data['user_token'];

		$this->response->setOutput($this->load->view('extension/useractivity/report/useractivity', $data));
	}

	/**
	 * @return void
	 */
	public function list(): void {
		$this->load->language('extension/useractivity/report/useractivity');

		$this->response->setOutput($this->getReport());
	}

	/**
	 * @return string
	 */
	public function getReport(): string {
		$limit = (int)$this->config->get('config_pagination_admin') ?: (int)$this->config->get('config_pagination') ?: 20;

		if (isset($this->request->get['filter_user_id'])) {
			$filter_user_id = $this->request->get['filter_user_id'];
		} else {
			$filter_user_id = '';
		}

		if (isset($this->request->get['filter_user_group_id'])) {
			$filter_user_group_id = $this->request->get['filter_user_group_id'];
		} else {
			$filter_user_group_id = '';
		}

		if (isset($this->request->get['filter_item'])) {
			$filter_item = $this->request->get['filter_item'];
		} else {
			$filter_item = '';
		}

		if (isset($this->request->get['filter_label'])) {
			$filter_label = $this->request->get['filter_label'];
		} else {
			$filter_label = '';
		}

		if (isset($this->request->get['filter_name'])) {
			$filter_name = $this->request->get['filter_name'];
		} else {
			$filter_name = '';
		}

		if (isset($this->request->get['filter_model'])) {
			$filter_model = $this->request->get['filter_model'];
		} else {
			$filter_model = '';
		}

		if (isset($this->request->get['filter_item_id'])) {
			$filter_item_id = $this->request->get['filter_item_id'];
		} else {
			$filter_item_id = '';
		}

		if (isset($this->request->get['filter_ip'])) {
			$filter_ip = $this->request->get['filter_ip'];
		} else {
			$filter_ip = '';
		}

		if (isset($this->request->get['filter_date_start'])) {
			$filter_date_start = $this->request->get['filter_date_start'];
		} else {
			$filter_date_start = '';
		}

		if (isset($this->request->get['filter_date_end'])) {
			$filter_date_end = $this->request->get['filter_date_end'];
		} else {
			$filter_date_end = '';
		}

		if (isset($this->request->get['page'])) {
			$page = $this->request->get['page'];
		} else {
			$page = 1;
		}

		if (isset($this->request->post['selected'])) {
			$data['selected'] = (array)$this->request->post['selected'];
		} else {
			$data['selected'] = array();
		}

		$this->load->model('extension/useractivity/report/useractivity');

		$data['activities'] = array();

		$filter_data = array(
			'limit'             	=> $limit,
			'start'             	=> ($page - 1) * $limit,
			'filter_ip'         	=> $filter_ip,
			'filter_item'			=> $filter_item,
			'filter_label'   		=> $filter_label,
			'filter_name'   		=> $filter_name,
			'filter_model'   		=> $filter_model,
			'filter_user_id'		=> $filter_user_id,
			'filter_item_id'   		=> $filter_item_id,
			'filter_date_end'		=> $filter_date_end,
			'filter_date_start'		=> $filter_date_start,
			'filter_user_group_id'	=> $filter_user_group_id
		);

		$activity_total = $this->model_extension_useractivity_report_useractivity->getTotalUserActivities($filter_data);

		$results = $this->model_extension_useractivity_report_useractivity->getUserActivities($filter_data);

		foreach ($results as $result) {
			$data['activities'][] = array(
				'ip'         		=> $result['ip'],
				'user'				=> $result['user'],
				'item'				=> $result['item'],
				'label'				=> $result['label'],
				'name'				=> $result['name'],
				'model'				=> $result['model'],
				'item_id'			=> $result['item_id'],
				'user_id'			=> $result['user_id'],
				'user_group'		=> $result['user_group'],
				'date_added' 		=> date($this->language->get('datetime_format'), strtotime($result['date_added'])),
				'user_group_id'		=> $result['user_group_id'],
				'user_activity_id'	=> $result['user_activity_id']
			);
		}

		$data['user_token'] = $this->session->data['user_token'];

		$url = '';

		if (isset($this->request->get['filter_user_id'])) {
			$url .= '&filter_user_id=' . urlencode($this->request->get['filter_user_id']);
		}

		if (isset($this->request->get['filter_user_group_id'])) {
			$url .= '&filter_user_group_id=' . urlencode($this->request->get['filter_user_group_id']);
		}

		if (isset($this->request->get['filter_item'])) {
			$url .= '&filter_item=' . urlencode($this->request->get['filter_item']);
		}

		if (isset($this->request->get['filter_label'])) {
			$url .= '&filter_label=' . urlencode($this->request->get['filter_label']);
		}

		if (isset($this->request->get['filter_name'])) {
			$url .= '&filter_name=' . urlencode($this->request->get['filter_name']);
		}

		if (isset($this->request->get['filter_model'])) {
			$url .= '&filter_model=' . urlencode($this->request->get['filter_model']);
		}

		if (isset($this->request->get['filter_item_id'])) {
			$url .= '&filter_item_id=' . urlencode($this->request->get['filter_item_id']);
		}

		if (isset($this->request->get['filter_ip'])) {
			$url .= '&filter_ip=' . $this->request->get['filter_ip'];
		}

		if (isset($this->request->get['filter_date_start'])) {
			$url .= '&filter_date_start=' . $this->request->get['filter_date_start'];
		}

		if (isset($this->request->get['filter_date_end'])) {
			$url .= '&filter_date_end=' . $this->request->get['filter_date_end'];
		}

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $activity_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/useractivity/report/useractivity.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($activity_total) ? (($page - 1) * $limit) + 1 : 0, min((($page - 1) * $limit) + $limit, $activity_total), $activity_total, (int)ceil($activity_total / $limit));

		$data['button_delete_all'] = sprintf($this->language->get('button_delete_all'), $activity_total);

		$data['delete'] = $this->url->link('extension/useractivity/report/useractivity.delete', 'user_token=' . $this->session->data['user_token'], true);

		$data['clear'] = $this->url->link('extension/useractivity/report/useractivity.clear', 'user_token=' . $this->session->data['user_token'] . $url, true);

		$this->load->model('tool/image');
		$this->load->model('user/user');

		$data['user_info'] = array();

		$url = '';

		if (isset($this->request->get['filter_user_id'])) {
			$url .= '&filter_user_id=' . urlencode($this->request->get['filter_user_id']);
		}

		if (isset($this->request->get['filter_user_group_id'])) {
			$url .= '&filter_user_group_id=' . urlencode($this->request->get['filter_user_group_id']);
		}

		if (isset($this->request->get['filter_item_id'])) {
			$url .= '&filter_item_id=' . urlencode($this->request->get['filter_item_id']);
		}

		if (isset($this->request->get['filter_ip'])) {
			$url .= '&filter_ip=' . $this->request->get['filter_ip'];
		}

		if (isset($this->request->get['filter_date_start'])) {
			$url .= '&filter_date_start=' . $this->request->get['filter_date_start'];
		}

		if (isset($this->request->get['filter_date_end'])) {
			$url .= '&filter_date_end=' . $this->request->get['filter_date_end'];
		}

		if ($filter_user_id) {
			$user_info = $this->model_user_user->getUser($filter_user_id);

			if ($user_info) {
				$data['user_info'] = $user_info;

				if (is_file(DIR_IMAGE . $user_info['image'])) {
					$data['user_info']['image'] = $this->model_tool_image->resize($user_info['image'], 100, 100);
				} else {
					$data['user_info']['image'] = false;
				}

				$data['user_info']['name'] = $user_info['firstname'] . ' ' . $user_info['lastname'];
				$data['user_info']['date_added'] = date($this->language->get('date_format_short'), strtotime($user_info['date_added']));
			}

			$data['tiles'] = array();

			$events = (array)$this->config->get('module_useractivity_events');

			foreach ($events as $event) {
				if (!empty($event['featured'])) {
					$filter_data['filter_item'] = $event['item'];
					$filter_data['filter_label'] = $event['label'];

					$url .= '&filter_item=' . urlencode($event['item']);
					$url .= '&filter_label=' . urlencode($event['label']);

					$data['tiles'][] = array(
						'item'	=> $event['item'],
						'label' => $event['label'],
						'total' => $this->model_extension_useractivity_report_useractivity->getTotalUserActivities($filter_data),
						'view' 	=> $this->url->link('report/report', 'code=useractivity&user_token=' . $this->session->data['user_token'] . $url, true)
					);
				}
			}
		}

		return $this->load->view('extension/useractivity/report/useractivity_list', $data);
	}

	public function csv() {
		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="user-activity-' . (date($this->language->get('datetime_format'))) . '.csv"');

		$fp = fopen('php://output', 'wb');

		$this->load->language('extension/useractivity/report/useractivity');

		fputcsv($fp, array(
			$this->language->get('column_user'),
			$this->language->get('column_user_group'),
			$this->language->get('column_item'),
			$this->language->get('column_label'),
			$this->language->get('column_item_id'),
			$this->language->get('column_name'),
			$this->language->get('column_model'),
			$this->language->get('column_ip'),
			$this->language->get('column_date_added')
		));

		if (isset($this->request->get['filter_user_id'])) {
			$filter_user_id = $this->request->get['filter_user_id'];
		} else {
			$filter_user_id = '';
		}

		if (isset($this->request->get['filter_user_group_id'])) {
			$filter_user_group_id = $this->request->get['filter_user_group_id'];
		} else {
			$filter_user_group_id = '';
		}

		if (isset($this->request->get['filter_item'])) {
			$filter_item = $this->request->get['filter_item'];
		} else {
			$filter_item = '';
		}

		if (isset($this->request->get['filter_label'])) {
			$filter_label = $this->request->get['filter_label'];
		} else {
			$filter_label = '';
		}

		if (isset($this->request->get['filter_name'])) {
			$filter_name = $this->request->get['filter_name'];
		} else {
			$filter_name = '';
		}

		if (isset($this->request->get['filter_model'])) {
			$filter_model = $this->request->get['filter_model'];
		} else {
			$filter_model = '';
		}

		if (isset($this->request->get['filter_item_id'])) {
			$filter_item_id = $this->request->get['filter_item_id'];
		} else {
			$filter_item_id = '';
		}

		if (isset($this->request->get['filter_ip'])) {
			$filter_ip = $this->request->get['filter_ip'];
		} else {
			$filter_ip = '';
		}

		if (isset($this->request->get['filter_date_start'])) {
			$filter_date_start = $this->request->get['filter_date_start'];
		} else {
			$filter_date_start = '';
		}

		if (isset($this->request->get['filter_date_end'])) {
			$filter_date_end = $this->request->get['filter_date_end'];
		} else {
			$filter_date_end = '';
		}

		$this->load->model('extension/useractivity/report/useractivity');

		$activities = array();

		$filter_data = array(
			'filter_ip'         	=> $filter_ip,
			'filter_item'			=> $filter_item,
			'filter_label'   		=> $filter_label,
			'filter_name'   		=> $filter_name,
			'filter_model'   		=> $filter_model,
			'filter_user_id'		=> $filter_user_id,
			'filter_item_id'   		=> $filter_item_id,
			'filter_date_end'		=> $filter_date_end,
			'filter_date_start'		=> $filter_date_start,
			'filter_user_group_id'	=> $filter_user_group_id
		);

		$results = $this->model_extension_useractivity_report_useractivity->getUserActivities($filter_data);

		foreach ($results as $result) {
			fputcsv($fp, array(
				$result['user'],
				$result['user_group'],
				ucfirst($result['item']),
				ucfirst($result['label']),
				$result['item_id'],
				ucfirst($result['name']),
				$result['model'],
				$result['ip'],
				date($this->language->get('datetime_format'), strtotime($result['date_added']))
			));
		}

		fclose($fp);
	}

	public function delete() {
		$this->load->language('extension/useractivity/report/useractivity');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/useractivity/report/useractivity');

		if (isset($this->request->post['selected']) && $this->user->hasPermission('modify', 'extension/useractivity/report/useractivity')) {
			foreach ($this->request->post['selected'] as $user_activity_id) {
				$this->model_extension_useractivity_report_useractivity->deleteActivity($user_activity_id);
			}

			$this->session->data['success'] = $this->language->get('text_success');

			$url = '';

			if (isset($this->request->get['filter_user_id'])) {
				$url .= '&filter_user_id=' . urlencode($this->request->get['filter_user_id']);
			}

			if (isset($this->request->get['filter_user_group_id'])) {
				$url .= '&filter_user_group_id=' . urlencode($this->request->get['filter_user_group_id']);
			}

			if (isset($this->request->get['filter_item'])) {
				$url .= '&filter_item=' . urlencode($this->request->get['filter_item']);
			}

			if (isset($this->request->get['filter_label'])) {
				$url .= '&filter_label=' . urlencode($this->request->get['filter_label']);
			}

			if (isset($this->request->get['filter_name'])) {
				$url .= '&filter_name=' . urlencode($this->request->get['filter_name']);
			}

			if (isset($this->request->get['filter_model'])) {
				$url .= '&filter_model=' . urlencode($this->request->get['filter_model']);
			}

			if (isset($this->request->get['filter_item_id'])) {
				$url .= '&filter_item_id=' . urlencode($this->request->get['filter_item_id']);
			}

			if (isset($this->request->get['filter_ip'])) {
				$url .= '&filter_ip=' . $this->request->get['filter_ip'];
			}

			if (isset($this->request->get['filter_date_start'])) {
				$url .= '&filter_date_start=' . $this->request->get['filter_date_start'];
			}

			if (isset($this->request->get['filter_date_end'])) {
				$url .= '&filter_date_end=' . $this->request->get['filter_date_end'];
			}

			$this->response->redirect($this->url->link('report/report', 'code=useractivity&user_token=' . $this->session->data['user_token'] . $url, true));
		}
	}

	public function clear() {
		$this->load->language('extension/useractivity/report/useractivity');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/useractivity/report/useractivity');

		if (!empty($this->request->post['clear']) && $this->user->hasPermission('modify', 'extension/useractivity/report/useractivity')) {
			if (isset($this->request->get['filter_user_id'])) {
				$filter_user_id = $this->request->get['filter_user_id'];
			} else {
				$filter_user_id = '';
			}

			if (isset($this->request->get['filter_user_group_id'])) {
				$filter_user_group_id = $this->request->get['filter_user_group_id'];
			} else {
				$filter_user_group_id = '';
			}

			if (isset($this->request->get['filter_item'])) {
				$filter_item = $this->request->get['filter_item'];
			} else {
				$filter_item = '';
			}

			if (isset($this->request->get['filter_label'])) {
				$filter_label = $this->request->get['filter_label'];
			} else {
				$filter_label = '';
			}

			if (isset($this->request->get['filter_name'])) {
				$filter_name = $this->request->get['filter_name'];
			} else {
				$filter_name = '';
			}

			if (isset($this->request->get['filter_model'])) {
				$filter_model = $this->request->get['filter_model'];
			} else {
				$filter_model = '';
			}

			if (isset($this->request->get['filter_item_id'])) {
				$filter_item_id = $this->request->get['filter_item_id'];
			} else {
				$filter_item_id = '';
			}

			if (isset($this->request->get['filter_ip'])) {
				$filter_ip = $this->request->get['filter_ip'];
			} else {
				$filter_ip = '';
			}

			if (isset($this->request->get['filter_date_start'])) {
				$filter_date_start = $this->request->get['filter_date_start'];
			} else {
				$filter_date_start = '';
			}

			if (isset($this->request->get['filter_date_end'])) {
				$filter_date_end = $this->request->get['filter_date_end'];
			} else {
				$filter_date_end = '';
			}

			$filter_data = array(
				'filter_ip'         	=> $filter_ip,
				'filter_item'			=> $filter_item,
				'filter_label'   		=> $filter_label,
				'filter_name'   		=> $filter_name,
				'filter_model'   		=> $filter_model,
				'filter_user_id'		=> $filter_user_id,
				'filter_item_id'   		=> $filter_item_id,
				'filter_date_end'		=> $filter_date_end,
				'filter_date_start'		=> $filter_date_start,
				'filter_user_group_id'	=> $filter_user_group_id
			);

			$this->model_extension_useractivity_report_useractivity->clearActivities($filter_data);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('report/report', 'code=useractivity&user_token=' . $this->session->data['user_token'], true));
		}
	}
}
