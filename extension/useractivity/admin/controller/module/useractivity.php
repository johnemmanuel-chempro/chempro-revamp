<?php
namespace Opencart\Admin\Controller\Extension\Useractivity\Module;
class Useractivity extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('extension/useractivity/module/useractivity');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/useractivity/module/useractivity', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/useractivity/module/useractivity.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

		$data['module_useractivity_status'] = $this->config->get('module_useractivity_status');
		$data['module_useractivity_menu'] = $this->config->get('module_useractivity_menu');
		$data['module_useractivity_sort_order'] = $this->config->get('module_useractivity_sort_order');

		$this->load->model('user/user');

		$data['users'] = array();

		$users = $this->model_user_user->getUsers();

		foreach ($users as $user) {
			$data['users'][] = array(
				'user_id'	=> $user['user_id'],
				'name'		=> $user['firstname'] . ' ' . $user['lastname']
			);
		}

		$data['module_useractivity_users'] = array_filter((array)$this->config->get('module_useractivity_users'));

		$data['module_useractivity_events'] = array_filter((array)$this->config->get('module_useractivity_events'));

		if (version_compare(VERSION, '4.0.2.3') > 0) {
			$method_separator = '.';
		} else {
			$method_separator = '/';
		}

		if (empty($data['module_useractivity_events'])) {
			$data['module_useractivity_events'] = array(
				array(
					'item' 		=> $this->language->get('text_item_product'),
					'label' 	=> $this->language->get('text_label_add'),
					'trigger' 	=> 'admin/model/catalog/product' . $method_separator . 'addProduct/after',
					'featured'	=> '1'
				),
				array(
					'item' 		=> $this->language->get('text_item_product'),
					'label' 	=> $this->language->get('text_label_edit'),
					'trigger' 	=> 'admin/model/catalog/product' . $method_separator . 'editProduct/after',
					'featured'	=> '1'
				),
				array(
					'item' 		=> $this->language->get('text_item_product'),
					'label' 	=> $this->language->get('text_label_delete'),
					'trigger' 	=> 'admin/model/catalog/product' . $method_separator . 'deleteProduct/before',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_category'),
					'label' 	=> $this->language->get('text_label_add'),
					'trigger' 	=> 'admin/model/catalog/category' . $method_separator . 'addCategory/after',
					'featured'	=> '1'
				),
				array(
					'item' 		=> $this->language->get('text_item_category'),
					'label' 	=> $this->language->get('text_label_edit'),
					'trigger' 	=> 'admin/model/catalog/category' . $method_separator . 'editCategory/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_category'),
					'label' 	=> $this->language->get('text_label_delete'),
					'trigger' 	=> 'admin/model/catalog/category' . $method_separator . 'deleteCategory/before',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_manufacturer'),
					'label' 	=> $this->language->get('text_label_add'),
					'trigger' 	=> 'admin/model/catalog/manufacturer' . $method_separator . 'addManufacturer/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_manufacturer'),
					'label' 	=> $this->language->get('text_label_edit'),
					'trigger' 	=> 'admin/model/catalog/manufacturer' . $method_separator . 'editManufacturer/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_manufacturer'),
					'label' 	=> $this->language->get('text_label_delete'),
					'trigger' 	=> 'admin/model/catalog/manufacturer' . $method_separator . 'deleteManufacturer/before',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_customer'),
					'label' 	=> $this->language->get('text_label_edit'),
					'trigger' 	=> 'admin/model/customer/customer' . $method_separator . 'editCustomer/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_information'),
					'label' 	=> $this->language->get('text_label_edit'),
					'trigger' 	=> 'admin/model/catalog/information' . $method_separator . 'editInformation/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_review'),
					'label' 	=> $this->language->get('text_label_edit'),
					'trigger' 	=> 'admin/model/catalog/review' . $method_separator . 'editReview/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_order'),
					'label' 	=> $this->language->get('text_label_add'),
					'trigger' 	=> 'catalog/model/checkout/order' . $method_separator . 'addOrder/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_order'),
					'label' 	=> $this->language->get('text_label_edit'),
					'trigger' 	=> 'catalog/model/checkout/order' . $method_separator . 'editOrder/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_order'),
					'label' 	=> $this->language->get('text_label_delete'),
					'trigger' 	=> 'catalog/model/checkout/order' . $method_separator . 'deleteOrder/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_order'),
					'label' 	=> $this->language->get('text_label_add_history'),
					'trigger' 	=> 'catalog/model/checkout/order' . $method_separator . 'addHistory/after',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_user'),
					'label' 	=> $this->language->get('text_label_login'),
					'trigger' 	=> 'admin/controller/common/login/before',
					'featured'	=> ''
				),
				array(
					'item' 		=> $this->language->get('text_item_user'),
					'label' 	=> $this->language->get('text_label_logout'),
					'trigger' 	=> 'admin/controller/common/logout/before',
					'featured'	=> ''
				)
			);
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/useractivity/module/useractivity', $data));
	}

	public function addActivity($route = '', $data = array(), $output = '') {
		if ($this->config->get('module_useractivity_status')) {
			$users = (array)$this->config->get('module_useractivity_users');

			if (!empty($this->user->getId()) && in_array($this->user->getId(), $users)) {
				$this->load->model('extension/useractivity/module/useractivity');

				if (isset($data[0]) && is_numeric($data[0])) {
					$item_id = $data[0];
				} elseif(is_numeric($output)) {
					$item_id = $output;
				} else {
					$item_id = 0;
				}

				$item	= '';
				$label	= '';
				$name = '';
				$model = '';

				foreach ((array)$this->config->get('module_useractivity_events') as $event) {
					if (strpos($event['trigger'], $route) !== false) {
						$item	= oc_strtolower($event['item']);
						$label	= $event['label'];

						break;
					}
				}

				if (isset($this->request->server['REMOTE_ADDR'])) {
					$ip = $this->request->server['REMOTE_ADDR'];
				} else {
					$ip = '';
				}

				if ($item_id && $item) {
					if ($item == 'product') {
						$this->load->model('catalog/product');

						$product_info = $this->model_catalog_product->getProduct($item_id);

						if ($product_info) {
							$name = $product_info['name'];
							$model = $product_info['model'];
						}
					}

					if ($item == 'category') {
						$this->load->model('catalog/category');

						$category_info = $this->model_catalog_category->getCategory($item_id);

						if ($category_info) {
							$name = $category_info['name'];
						}
					}

					if ($item == 'manufacturer') {
						$this->load->model('catalog/manufacturer');

						$manufacturer_info = $this->model_catalog_manufacturer->getManufacturer($item_id);

						if ($manufacturer_info) {
							$name = $manufacturer_info['name'];
						}
					}

					if ($item == 'customer') {
						$this->load->model('customer/customer');

						$customer_info = $this->model_customer_customer->getCustomer($item_id);

						if ($customer_info) {
							$name = $customer_info['firstname'] . ' ' . $customer_info['lastname'];
						}
					}

					if ($item == 'information') {
						$this->load->model('catalog/information');

						$information_info = $this->model_catalog_information->getInformationDescriptions($item_id);

						if (!empty($information_info[$this->config->get('config_language_id')]['title'])) {
							$name = $information_info[$this->config->get('config_language_id')]['title'];
						}
					}
				}

				$activity_data = array(
					'user_id'	=> $this->user->getId(),
					'item'		=> $item,
					'label'		=> $label,
					'name'		=> $name,
					'model'		=> $model,
					'item_id'	=> $item_id,
					'ip'		=> $ip
				);

				$this->model_extension_useractivity_module_useractivity->addActivity($activity_data);
			}
		}
	}

	/**
	 * Log admin users (when tracked) opening ME Quick Order or Edit Order Line Items.
	 * Registered from save() via registerToolViewEvents().
	 */
	public function logToolView($route = '', $data = array()): void {
		if (!$this->config->get('module_useractivity_status')) {
			return;
		}

		$users = (array)$this->config->get('module_useractivity_users');

		if (!$this->user->getId() || !in_array($this->user->getId(), $users)) {
			return;
		}

		$req_route = is_string($route) ? $route : '';

		$item = '';

		if (str_starts_with($req_route, 'extension/mequickordereditor/tool/me_quick_order')) {
			$item = 'me_quick_order';
		} elseif ($req_route === 'extension/edit_order_line_items/module/edit_order_line_items') {
			$item = 'edit_order_line_items';
		}

		if (!$item) {
			return;
		}

		$this->load->language('extension/useractivity/module/useractivity');

		$label = $this->language->get('text_label_view');
		$item_id = 0;
		$name = '';

		if (isset($this->request->get['order_id'])) {
			$oid = $this->request->get['order_id'];

			if ($oid === 'new') {
				$name = $this->language->get('text_tool_view_new_order');
			} elseif (is_numeric($oid)) {
				$item_id = (int)$oid;
				$name = sprintf($this->language->get('text_tool_view_order'), $item_id);
			}
		}

		if ($name === '' && $item === 'edit_order_line_items') {
			$name = $this->language->get('text_tool_view_order_list');
		}

		if ($name === '' && $item === 'me_quick_order') {
			$name = $this->language->get('text_tool_view_quick_order');
		}

		$ip = $this->request->server['REMOTE_ADDR'] ?? '';

		$this->load->model('extension/useractivity/module/useractivity');

		$this->model_extension_useractivity_module_useractivity->addActivity([
			'user_id' => $this->user->getId(),
			'item'    => $item,
			'label'   => $label,
			'name'    => $name,
			'model'   => '',
			'item_id' => $item_id,
			'ip'      => $ip
		]);
	}

	/**
	 * Log successful save from extension/edit_order_line_items saveSettings() (after DB updates).
	 */
	public function logEditOrderLineItemsSave(): void {
		if (!$this->config->get('module_useractivity_status')) {
			return;
		}

		$users = (array)$this->config->get('module_useractivity_users');

		if (!$this->user->getId() || !in_array($this->user->getId(), $users)) {
			return;
		}

		if (empty($this->request->post['order_id']) || !is_numeric($this->request->post['order_id'])) {
			return;
		}

		$this->load->language('extension/useractivity/module/useractivity');

		$order_id = (int)$this->request->post['order_id'];
		$name = sprintf($this->language->get('text_tool_view_order'), $order_id);
		$ip = $this->request->server['REMOTE_ADDR'] ?? '';

		$this->load->model('extension/useractivity/module/useractivity');

		$this->model_extension_useractivity_module_useractivity->addActivity([
			'user_id' => $this->user->getId(),
			'item'    => 'edit_order_line_items',
			'label'   => $this->language->get('text_label_save'),
			'name'    => $name,
			'model'   => '',
			'item_id' => $order_id,
			'ip'      => $ip
		]);
	}

	public function addUserId($route = '', $data = array(), &$output = '') {
		if ($this->config->get('module_useractivity_status')) {
			$users = (array)$this->config->get('module_useractivity_users');

			if (!empty($this->user->getId()) && in_array($this->user->getId(), $users)) {
				$output = str_replace('?route=sale/order.call', '?user_id=' . $this->user->getId() . '&route=sale/order.call', $output);
			}
		}
	}

	public function adminMenu(&$route = '', &$data = array(), &$output = '') {
		// Add to admin menu even if module status is disabled.
		if ($this->config->get('module_useractivity_menu')) {
			if ($this->user->hasPermission('access', 'extension/useractivity/module/useractivity')) {
				$this->load->language('extension/useractivity/module/useractivity');

				$this->load->model('tool/image');

				$this->load->model('user/user');

				// User Activity
				$useractivity = array();

				if ($this->user->hasPermission('access', 'extension/useractivity/module/useractivity')) {
					$useractivity[] = array(
						'name'	   => $this->language->get('text_settings'),
						'href'     => $this->url->link('extension/useractivity/module/useractivity', 'user_token=' . $this->session->data['user_token'], true),
						'children' => array()
					);
				}

				// Users
				$user = array();

				if ($this->user->hasPermission('access', 'report/report')) {
					$user[] = array(
						'name'	   => $this->language->get('text_all_users'),
						'href'     => $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=useractivity', true),
						'children' => array()
					);

					$admins = $this->model_user_user->getUsers();

					foreach ($admins as $admin) {
						if (is_file(DIR_IMAGE . $admin['image'])) {
							$image = $this->model_tool_image->resize($admin['image'], 20, 20);
						} else {
							$image = false;
						}

						$user[] = array(
							'name'	   => ($image ? '<img src="' . $image . '" class="img-circle" /> ' : '') . $admin['firstname'] . ' ' . $admin['lastname'],
							'href'     => $this->url->link('report/report', 'user_token=' . $this->session->data['user_token'] . '&code=useractivity&filter_user_id=' . $admin['user_id'], true),
							'children' => array()
						);
					}
				}

				if ($user) {
					$useractivity[] = array(
						'name'	   => $this->language->get('text_reports'),
						'href'     => '',
						'children' => $user
					);
				}

				if ($useractivity) {
					$useractivity_menu = array(
						'id'       => 'menu-user-activity',
						'icon'	   => 'fas fa-history',
						'name'	   => $this->language->get('text_useractivity'),
						'href'     => '',
						'children' => $useractivity
					);

					array_splice($data['menus'], max(0, ((int)$this->config->get('module_useractivity_sort_order') - 1)), 0, array($useractivity_menu));
				}
			}
		}
	}

	public function install(): void {
		$this->load->model('extension/useractivity/module/useractivity');

		$this->model_extension_useractivity_module_useractivity->install();

		$this->load->model('setting/extension');

		$this->model_setting_extension->install('report', 'useractivity', 'useractivity');

		$this->load->model('setting/setting');

		$report_data = [
			'report_useractivity_status' => 1,
			'report_useractivity_sort_order' => 10
		];

		$this->model_setting_setting->editSetting('report_useractivity', $report_data);
	}

	public function uninstall(): void {
		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode('useractivity');
	}

	/**
	 * Binds controller/before hooks for extension tool views (re-applied on each module save).
	 */
	private function registerToolViewEvents(): void {
		$tool_events = [
			[
				'trigger' => 'admin/controller/extension/mequickordereditor/tool/me_quick_order/before',
				'action'  => 'extension/useractivity/module/useractivity.logToolView'
			],
			[
				'trigger' => 'admin/controller/extension/mequickordereditor/tool/me_quick_order.edit/before',
				'action'  => 'extension/useractivity/module/useractivity.logToolView'
			],
			[
				'trigger' => 'admin/controller/extension/edit_order_line_items/module/edit_order_line_items/before',
				'action'  => 'extension/useractivity/module/useractivity.logToolView'
			]
		];

		foreach ($tool_events as $tool_event) {
			$this->model_setting_event->addEvent([
				'code'        => 'useractivity',
				'description' => '',
				'trigger'     => $tool_event['trigger'],
				'action'      => $tool_event['action'],
				'status'      => true,
				'sort_order'  => 0
			]);
		}
	}

	public function save(): void {
		$this->load->language('extension/useractivity/module/useractivity');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/useractivity/module/useractivity')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('module_useractivity', $this->request->post);

			$this->load->model('setting/event');

			$this->model_setting_event->deleteEventByCode('useractivity');

			$this->model_setting_event->addEvent([
				'code' => 'useractivity',
				'description' => '',
				'trigger' => 'admin/view/common/column_left/before',
				'action' => 'extension/useractivity/module/useractivity.adminMenu',
				'status' => true,
				'sort_order' => 0
			]);

			$this->model_setting_event->addEvent([
				'code' => 'useractivity',
				'description' => '',
				'trigger' => 'admin/view/sale/order/after',
				'action' => 'extension/useractivity/module/useractivity.addUserId',
				'status' => true,
				'sort_order' => 0
			]);

			$this->model_setting_event->addEvent([
				'code' => 'useractivity',
				'description' => '',
				'trigger' => 'admin/view/sale/order_info/after',
				'action' => 'extension/useractivity/module/useractivity.addUserId',
				'status' => true,
				'sort_order' => 0
			]);

			if (!empty($this->request->post['module_useractivity_events'])) {
				foreach ($this->request->post['module_useractivity_events'] as $event) {
					$trigger = trim($event['trigger']);

					if ($trigger) {
						$this->model_setting_event->addEvent([
							'code' => 'useractivity',
							'description' => '',
							'trigger' => $trigger,
							'action' => 'extension/useractivity/module/useractivity.addActivity',
							'status' => true,
							'sort_order' => 0
						]);
					}
				}
			}

			$this->registerToolViewEvents();

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}