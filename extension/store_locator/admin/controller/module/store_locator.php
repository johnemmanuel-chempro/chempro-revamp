<?php
namespace Opencart\Admin\Controller\Extension\StoreLocator\Module;

class StoreLocator extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('extension/store_locator/module/store_locator');
		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = $this->breadcrumbs();
		$data['add'] = $this->url->link('extension/store_locator/module/store_locator.form', 'user_token=' . $this->session->data['user_token'] . $this->urlQuery());
		$data['delete'] = $this->url->link('extension/store_locator/module/store_locator.delete', 'user_token=' . $this->session->data['user_token']);
		$data['save_status'] = $this->url->link('extension/store_locator/module/store_locator.saveStatus', 'user_token=' . $this->session->data['user_token']);
		$data['storefront'] = HTTP_CATALOG . 'store-locator';
		$data['filter_name'] = trim((string)($this->request->get['filter_name'] ?? ''));
		$data['user_token'] = $this->session->data['user_token'];
		$data['status'] = (string)$this->config->get('module_store_locator_status') !== '0';
		$data['list'] = $this->getList();
		$data['success'] = $this->session->data['success'] ?? '';
		$data['error_warning'] = $this->session->data['error'] ?? '';
		unset($this->session->data['success'], $this->session->data['error']);
		$this->load->model('extension/store_locator/module/store_locator');
		$data['tab'] = (($this->request->get['tab'] ?? '') === 'service') ? 'service' : 'store';
		$data['services'] = $this->model_extension_store_locator_module_store_locator->services();
		$data['service_icons'] = \Opencart\System\Library\Extension\StoreLocator\Locator::icons();
		$data['save_services'] = $this->url->link('extension/store_locator/module/store_locator.saveServices', 'user_token=' . $this->session->data['user_token']);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/store_locator/module/store_locator', $data));
	}

	public function list(): void {
		$this->load->language('extension/store_locator/module/store_locator');
		$this->response->setOutput($this->getList());
	}

	public function form(): void {
		$this->load->language('extension/store_locator/module/store_locator');
		$this->document->setTitle($this->language->get('heading_title'));

		$store_location_id = (int)($this->request->get['store_location_id'] ?? 0);
		$data['text_form'] = $store_location_id ? $this->language->get('text_edit') : $this->language->get('text_add');
		$data['breadcrumbs'] = $this->breadcrumbs($data['text_form']);
		$data['save'] = $this->url->link('extension/store_locator/module/store_locator.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('extension/store_locator/module/store_locator', 'user_token=' . $this->session->data['user_token'] . $this->urlQuery());
		$data['locate'] = $this->url->link('extension/store_locator/module/store_locator.locate', 'user_token=' . $this->session->data['user_token'], true);
		$data['states'] = ['QLD', 'NSW', 'VIC', 'SA', 'WA', 'TAS', 'NT', 'ACT'];
		$data['user_token'] = $this->session->data['user_token'];

		$store = [];

		if ($store_location_id) {
			$this->load->model('extension/store_locator/module/store_locator');
			$store = $this->model_extension_store_locator_module_store_locator->getStore($store_location_id);
		}

		$data['store_location_id'] = (int)($store['store_location_id'] ?? 0);
		$data['name'] = $store['name'] ?? '';
		$data['seo_url'] = $data['store_location_id'] ? $this->model_extension_store_locator_module_store_locator->getSeo($data['store_location_id']) : '';
		$data['address'] = $store['address'] ?? '';
		$data['suburb'] = $store['suburb'] ?? '';
		$data['state'] = $store['state'] ?? '';
		$data['postcode'] = $store['postcode'] ?? '';
		$data['phone'] = $store['phone'] ?? '';
		$data['hours'] = $store['hours'] ?? '';
		$data['description'] = $store['description'] ?? '';
		$selected_services = json_decode((string)($store['services'] ?? ''), true);
		$selected_services = is_array($selected_services) ? array_map('intval', $selected_services) : [];
		$data['service_options'] = [];
		$this->load->model('extension/store_locator/module/store_locator');

		foreach ($this->model_extension_store_locator_module_store_locator->services() as $service) {
			$data['service_options'][] = [
				'id' => $service['id'],
				'name' => $service['name'],
				'checked' => in_array($service['id'], $selected_services, true)
			];
		}

		$data['image'] = (string)($store['image'] ?? '');
		$this->load->model('tool/image');
		$thumb_width = (int)$this->config->get('config_image_default_width') ?: 300;
		$thumb_height = (int)$this->config->get('config_image_default_height') ?: 200;
		$placeholder_file = is_file(DIR_IMAGE . 'no_image.png') ? 'no_image.png' : '';
		$data['placeholder'] = $placeholder_file !== '' ? $this->model_tool_image->resize($placeholder_file, $thumb_width, $thumb_height) : '';

		if ($data['placeholder'] === '') {
			$data['placeholder'] = 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="180"><rect width="100%" height="100%" fill="#e7eef3"/></svg>');
		}

		$data['bookings'] = [];
		$stored_bookings = json_decode((string)($store['bookings'] ?? ''), true);

		foreach (is_array($stored_bookings) ? $stored_bookings : [] as $booking) {
			if (!is_array($booking)) {
				continue;
			}

			$booking_image = (string)($booking['image'] ?? '');
			$data['bookings'][] = [
				'name' => (string)($booking['name'] ?? ''),
				'url' => (string)($booking['url'] ?? ''),
				'image' => $booking_image,
				'thumb' => ($booking_image !== '' && is_file(DIR_IMAGE . $booking_image)) ? $this->model_tool_image->resize($booking_image, $thumb_width, $thumb_height) : $data['placeholder'],
				'status' => !isset($booking['status']) || !empty($booking['status']),
				'sort_order' => (int)($booking['sort_order'] ?? 0)
			];
		}
		$image_file = html_entity_decode($data['image'], ENT_QUOTES, 'UTF-8');

		if ($image_file !== '' && is_file(DIR_IMAGE . $image_file)) {
			$data['thumb'] = $this->model_tool_image->resize($image_file, $thumb_width, $thumb_height);
		} else {
			$data['thumb'] = $data['placeholder'];
		}
		$data['latitude'] = $store['latitude'] ?? '';
		$data['longitude'] = $store['longitude'] ?? '';
		$data['sort_order'] = $store['sort_order'] ?? 0;
		$data['status'] = !isset($store['status']) || (int)$store['status'] === 1;

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/store_locator/module/store_locator_form', $data));
	}

	public function save(): void {
		$this->load->language('extension/store_locator/module/store_locator');
		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/store_locator/module/store_locator')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$post = $this->request->post;
		$name = trim((string)($post['name'] ?? ''));
		$address = trim((string)($post['address'] ?? ''));

		if (!$json && (strlen($name) < 1 || strlen($name) > 255)) {
			$json['error']['name'] = $this->language->get('error_name');
		}

		if (!$json && (strlen($address) < 1 || strlen($address) > 512)) {
			$json['error']['address'] = $this->language->get('error_address');
		}

		$this->load->model('extension/store_locator/module/store_locator');
		$place = ['suburb' => '', 'state' => '', 'postcode' => ''];
		$coords = [];

		if (!$json) {
			$place = $this->model_extension_store_locator_module_store_locator->placeFromAddress($address);
			$coords = $this->coordinates($address, (string)($post['latitude'] ?? ''), (string)($post['longitude'] ?? ''));

			if (!$coords || $coords['lat'] < -90 || $coords['lat'] > 90 || $coords['lng'] < -180 || $coords['lng'] > 180) {
				$json['error']['latitude'] = $this->language->get('error_location');
			}
		}

		$bookings = null;

		$keyword = $this->seoKeyword((string)($post['seo_url'] ?? ''));

		if (!$json) {
			$bookings = $this->bookingJson($post['booking'] ?? []);

			if ($bookings === null) {
				$json['error']['warning'] = $this->language->get('error_booking');
			}
		}

		if (!$json && $keyword !== '' && ($keyword === 'store-locator' || $this->model_extension_store_locator_module_store_locator->seoTaken($keyword, (int)($post['store_location_id'] ?? 0)))) {
			$json['error']['seo_url'] = $this->language->get('error_seo');
		}

		if (!$json) {
			$state = strtoupper(trim((string)($post['state'] ?? '')));
			$allowed = ['QLD', 'NSW', 'VIC', 'SA', 'WA', 'TAS', 'NT', 'ACT', ''];

			if (!in_array($state, $allowed, true)) {
				$state = '';
			}

			$store = [
				'name' => $name,
				'address' => $address,
				'suburb' => trim((string)($post['suburb'] ?? '')) ?: $place['suburb'],
				'state' => $state ?: $place['state'],
				'postcode' => trim((string)($post['postcode'] ?? '')) ?: $place['postcode'],
				'image' => $this->cleanImage((string)($post['image'] ?? '')),
				'phone' => trim((string)($post['phone'] ?? '')),
				'hours' => trim((string)($post['hours'] ?? '')),
				'description' => trim((string)($post['description'] ?? '')),
				'services' => json_encode($this->selectedServices($post['services'] ?? [])),
				'bookings' => $bookings,
				'latitude' => $coords['lat'],
				'longitude' => $coords['lng'],
				'status' => !empty($post['status']) ? 1 : 0,
				'sort_order' => (int)($post['sort_order'] ?? 0)
			];

			$store_location_id = (int)($post['store_location_id'] ?? 0);

			if ($store_location_id) {
				$this->model_extension_store_locator_module_store_locator->editStore($store_location_id, $store);
			} else {
				$store_location_id = $this->model_extension_store_locator_module_store_locator->addStore($store);
			}

			$this->model_extension_store_locator_module_store_locator->saveSeo($store_location_id, $keyword);

			$this->session->data['success'] = $this->language->get('text_success');
			$json['redirect'] = $this->url->link('extension/store_locator/module/store_locator', 'user_token=' . $this->session->data['user_token'] . $this->urlQuery(), true);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function saveServices(): void {
		$this->load->language('extension/store_locator/module/store_locator');

		if (!$this->user->hasPermission('modify', 'extension/store_locator/module/store_locator')) {
			$this->session->data['error'] = $this->language->get('error_permission');
		} else {
			$this->load->model('extension/store_locator/module/store_locator');
			$this->model_extension_store_locator_module_store_locator->saveServices((array)($this->request->post['service'] ?? []), (string)($this->request->post['new_service'] ?? ''), (string)($this->request->post['new_icon'] ?? ''), (string)($this->request->post['new_description'] ?? ''));
			$this->session->data['success'] = $this->language->get('text_success');
		}

		$this->response->redirect($this->url->link('extension/store_locator/module/store_locator', 'user_token=' . $this->session->data['user_token'] . '&tab=service'));
	}

	public function delete(): void {
		$this->load->language('extension/store_locator/module/store_locator');
		$json = [];
		$selected = (array)($this->request->post['selected'] ?? []);

		if (!$this->user->hasPermission('modify', 'extension/store_locator/module/store_locator')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json && !$selected) {
			$json['error'] = $this->language->get('error_select');
		}

		if (!$json) {
			$this->load->model('extension/store_locator/module/store_locator');

			foreach ($selected as $store_location_id) {
				$this->model_extension_store_locator_module_store_locator->deleteStore((int)$store_location_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function saveStatus(): void {
		$this->load->language('extension/store_locator/module/store_locator');
		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/store_locator/module/store_locator')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$this->load->model('setting/setting');
			$this->model_setting_setting->editSetting('module_store_locator', [
				'module_store_locator_status' => !empty($this->request->post['module_store_locator_status']) ? '1' : '0'
			]);
			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function locate(): void {
		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/store_locator/module/store_locator')) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$address = trim((string)($this->request->get['address'] ?? ''));
			$place = (new \Opencart\System\Library\Extension\StoreLocator\Locator())->geocode($address);

			if ($place) {
				$this->load->model('extension/store_locator/module/store_locator');
				$json = $place + $this->model_extension_store_locator_module_store_locator->placeFromAddress($place['label'] . ' ' . $address);
			} else {
				$json['error'] = $this->language->get('error_place');
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function menu(string &$route, array &$data): void {
		if (empty($data['menus']) || !is_array($data['menus'])) {
			return;
		}

		if (!$this->user->hasPermission('access', 'extension/store_locator/module/store_locator')) {
			return;
		}

		$this->load->language('extension/store_locator/module/store_locator');

		$item = [
			'name' => $this->language->get('text_stores'),
			'href' => $this->url->link('extension/store_locator/module/store_locator', 'user_token=' . $this->session->data['user_token']),
			'children' => []
		];

		foreach ($data['menus'] as &$menu) {
			if (($menu['id'] ?? '') === 'menu-catalog') {
				$menu['children'][] = $item;

				return;
			}
		}

		$data['menus'][] = [
			'id' => 'menu-store-locator',
			'icon' => 'fa-solid fa-location-dot',
			'name' => $this->language->get('text_stores'),
			'href' => $item['href'],
			'children' => []
		];
	}

	public function install(): void {
		$this->load->model('extension/store_locator/module/store_locator');
		$this->model_extension_store_locator_module_store_locator->install();

		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('store_locator');
		$this->model_setting_event->addEvent([
			'code' => 'store_locator',
			'description' => 'Store locator admin menu',
			'trigger' => 'admin/view/common/column_left/before',
			'action' => 'extension/store_locator/module/store_locator.menu',
			'status' => true,
			'sort_order' => 0
		]);

		$setting = $this->db->query("SELECT `setting_id` FROM `" . DB_PREFIX . "setting` WHERE `key` = 'module_store_locator_status' LIMIT 1");

		if (!$setting->num_rows) {
			$this->load->model('setting/setting');
			$this->model_setting_setting->editSetting('module_store_locator', [
				'module_store_locator_status' => '1'
			]);
		}

		$language_id = (int)$this->config->get('config_language_id') ?: 1;
		$seo = $this->db->query("SELECT `seo_url_id` FROM `" . DB_PREFIX . "seo_url` WHERE `keyword` = 'store-locator' LIMIT 1");

		if (!$seo->num_rows) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "seo_url` SET `store_id` = '0', `language_id` = '" . $language_id . "', `key` = 'route', `value` = 'extension/store_locator/store/locator', `keyword` = 'store-locator', `sort_order` = '0'");
		}

		$this->grant('access');
		$this->grant('modify');
	}

	public function uninstall(): void {
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('store_locator');
	}

	public function getList(): string {
		$filter_name = trim((string)($this->request->get['filter_name'] ?? ''));
		$page = max(1, (int)($this->request->get['page'] ?? 1));
		$limit = (int)$this->config->get('config_pagination_admin') ?: 20;
		$url = $this->urlQuery();

		$this->load->model('extension/store_locator/module/store_locator');

		$filter = [
			'filter_name' => $filter_name,
			'start' => ($page - 1) * $limit,
			'limit' => $limit
		];

		$data['stores'] = [];

		foreach ($this->model_extension_store_locator_module_store_locator->getStores($filter) as $store) {
			$data['stores'][] = $store + [
				'edit' => $this->url->link('extension/store_locator/module/store_locator.form', 'user_token=' . $this->session->data['user_token'] . '&store_location_id=' . (int)$store['store_location_id'] . $url)
			];
		}

		$total = $this->model_extension_store_locator_module_store_locator->getTotalStores($filter);
		$data['action'] = $this->url->link('extension/store_locator/module/store_locator.list', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $total,
			'page' => $page,
			'limit' => $limit,
			'url' => $this->url->link('extension/store_locator/module/store_locator.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);
		$data['results'] = sprintf(
			$this->language->get('text_pagination'),
			$total ? (($page - 1) * $limit) + 1 : 0,
			min($total, $page * $limit),
			$total,
			max(1, (int)ceil($total / $limit))
		);

		return $this->load->view('extension/store_locator/module/store_locator_list', $data);
	}

	private function cleanImage(string $image): string {
		$image = str_replace('\\', '/', html_entity_decode($image, ENT_QUOTES, 'UTF-8'));
		$image = ltrim($image, '/');

		if ($image === '' || str_contains($image, '..') || !preg_match('/\.(jpe?g|png|gif|webp)$/i', $image)) {
			return '';
		}

		return is_file(DIR_IMAGE . $image) ? $image : '';
	}

	private function seoKeyword(string $value): string {
		$value = strtolower(trim(html_entity_decode($value, ENT_QUOTES, 'UTF-8')));
		$value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';

		return trim($value, '-');
	}

	private function bookingJson(mixed $posted): ?string {
		if (!is_array($posted)) {
			return '[]';
		}

		$rows = [];

		foreach ($posted as $row) {
			if (!is_array($row)) {
				continue;
			}

			$name = trim(html_entity_decode((string)($row['name'] ?? ''), ENT_QUOTES, 'UTF-8'));
			$url = trim(html_entity_decode((string)($row['url'] ?? ''), ENT_QUOTES, 'UTF-8'));

			if ($name === '' && $url === '') {
				continue;
			}

			if ($url !== '' && !preg_match('#^https?://#i', $url)) {
				$url = 'https://' . ltrim($url, '/');
			}

			if ($name === '' || oc_strlen($name) > 128 || !preg_match('#^https?://\S+$#i', $url) || oc_strlen($url) > 512) {
				return null;
			}

			$rows[] = [
				'image' => $this->cleanImage((string)($row['image'] ?? '')),
				'name' => $name,
				'url' => $url,
				'status' => empty($row['status']) ? 0 : 1,
				'sort_order' => (int)($row['sort_order'] ?? 0)
			];
		}

		usort($rows, function (array $a, array $b): int {
			return $a['sort_order'] <=> $b['sort_order'];
		});

		return json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}

	private function breadcrumbs(string $current = ''): array {
		$token = $this->session->data['user_token'] ?? '';
		$crumbs = [[
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $token)
		], [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/store_locator/module/store_locator', 'user_token=' . $token)
		]];

		if ($current) {
			$crumbs[] = [
				'text' => $current,
				'href' => ''
			];
		}

		return $crumbs;
	}

	private function urlQuery(): string {
		$url = '';

		if (isset($this->request->get['filter_name']) && $this->request->get['filter_name'] !== '') {
			$url .= '&filter_name=' . urlencode((string)$this->request->get['filter_name']);
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . (int)$this->request->get['page'];
		}

		return $url;
	}

	private function coordinates(string $address, string $latitude, string $longitude): array {
		if (is_numeric($latitude) && is_numeric($longitude) && ((float)$latitude != 0.0 || (float)$longitude != 0.0)) {
			return ['lat' => (float)$latitude, 'lng' => (float)$longitude];
		}

		$key = 'store_locator.geo.' . md5(strtolower($address));
		$cached = $this->cache->get($key);

		if (!empty($cached['lat']) && isset($cached['lng'])) {
			return ['lat' => (float)$cached['lat'], 'lng' => (float)$cached['lng']];
		}

		$place = (new \Opencart\System\Library\Extension\StoreLocator\Locator())->geocode($address);

		if (!$place) {
			return [];
		}

		$this->cache->set($key, $place, 604800);

		return ['lat' => $place['lat'], 'lng' => $place['lng']];
	}

	private function selectedServices(mixed $posted): array {
		$allowed = array_column(\Opencart\System\Library\Extension\StoreLocator\Locator::services($this->db), 'id');
		$services = [];

		foreach ((array)$posted as $id) {
			$id = (int)$id;

			if (in_array($id, $allowed, true)) {
				$services[] = $id;
			}
		}

		return $services;
	}

	private function grant(string $type): void {
		$group_id = (int)$this->user->getGroupId();

		if (!$group_id) {
			return;
		}

		$query = $this->db->query("SELECT `permission` FROM `" . DB_PREFIX . "user_group` WHERE `user_group_id` = '" . $group_id . "'");
		$permission = json_decode($query->row['permission'] ?? '', true) ?: [];
		$route = 'extension/store_locator/module/store_locator';

		if (in_array($route, $permission[$type] ?? [], true)) {
			return;
		}

		$this->load->model('user/user_group');
		$this->model_user_user_group->addPermission($group_id, $type, $route);
	}
}
