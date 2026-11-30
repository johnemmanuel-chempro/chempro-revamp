<?php
namespace Opencart\Catalog\Controller\Extension\Useractivity\Module;
class Useractivity extends \Opencart\System\Engine\Controller {
	public function addActivity($route = '', $data = array(), $output = '') {
		if ($this->config->get('module_useractivity_status')) {
			if (isset($this->session->data['api_id']) && isset($this->request->get['user_id'])) {
				$users = (array)$this->config->get('module_useractivity_users');

				$user_id = $this->request->get['user_id'];

				if (in_array($user_id, $users)) {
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
					$name	= '';

					if ($route == 'checkout/order/addHistory' && isset($this->request->post['order_status_id'])) {
						$this->load->model('localisation/order_status');

						$order_status_info = $this->model_localisation_order_status->getOrderStatus($this->request->post['order_status_id']);

						if ($order_status_info) {
							$name = $order_status_info['name'];
						}
					}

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

					$activity_data = array(
						'user_id'	=> $user_id,
						'item'		=> $item,
						'label'		=> $label,
						'name'		=> $name,
						'item_id'	=> $item_id,
						'ip'		=> $ip
					);

					$this->model_extension_useractivity_module_useractivity->addActivity($activity_data);
				}
			}
		}
	}
}