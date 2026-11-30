<?php
namespace Opencart\Admin\Controller\Extension\Omnivore\Common;

/**
 * Admin sidebar menu injection (not a marketplace module — lives under common/ so it is not listed in Extensions → Modules).
 */
class OmnivoreMenu extends \Opencart\System\Engine\Controller {
	/**
	 * @param string               $route
	 * @param array<string, mixed> $data
	 * @param string               $code
	 * @param string               $output
	 */
	public function columnLeftBefore(string &$route, array &$data, string &$code, string &$output): void {
		if (!isset($this->session->data['user_token'])) {
			return;
		}

		if (!$this->user->hasPermission('access', 'extension/omnivore/module/omnivore_api_connector')) {
			return;
		}

		$this->load->model('setting/extension');

		if (!$this->model_setting_extension->getExtensionByCode('module', 'omnivore_api_connector')) {
			return;
		}

		$this->load->language('extension/omnivore/module/omnivore_api_connector');

		$token = 'user_token=' . $this->session->data['user_token'];

		$children = [
			[
				'name'     => $this->language->get('text_nav_omnivore_dashboard'),
				'href'     => $this->url->link('extension/omnivore/module/omnivore_api_connector.dashboard', $token),
				'children' => []
			],
			[
				'name'     => $this->language->get('text_nav_omnivore_product'),
				'href'     => $this->url->link('extension/omnivore/module/omnivore_api_connector.products', $token),
				'children' => []
			],
			[
				'name'     => $this->language->get('text_nav_omnivore_order'),
				'href'     => $this->url->link('extension/omnivore/module/omnivore_api_connector.orders', $token),
				'children' => []
			],
			[
				'name'     => $this->language->get('text_nav_omnivore_shipment_queue'),
				'href'     => $this->url->link('extension/omnivore/module/omnivore_api_connector.shipmentQueue', $token),
				'children' => []
			],
			[
				'name'     => $this->language->get('text_nav_omnivore_order_status'),
				'href'     => $this->url->link('extension/omnivore/localisation/order_status', $token),
				'children' => []
			],
			[
				'name'     => $this->language->get('text_nav_omnivore_logs'),
				'href'     => $this->url->link('extension/omnivore/module/omnivore_api_connector.logs', $token),
				'children' => []
			],
			[
				'name'     => $this->language->get('text_nav_omnivore_settings'),
				'href'     => $this->url->link('extension/omnivore/module/omnivore_api_connector', $token),
				'children' => []
			]
		];

		$block = [
			'id'       => 'menu-amazon-order',
			'icon'     => 'fab fa-amazon',
			'name'     => $this->language->get('text_amazon_order'),
			'href'     => '',
			'children' => $children
		];

		if (!isset($data['menus']) || !is_array($data['menus'])) {
			$data['menus'] = [$block];

			return;
		}

		foreach ($data['menus'] as $i => $menu) {
			if (($menu['id'] ?? '') === 'menu-customer') {
				array_splice($data['menus'], $i, 0, [$block]);

				return;
			}
		}

		$data['menus'][] = $block;
	}
}
