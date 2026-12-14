<?php
namespace Opencart\Catalog\Controller\Extension\StoreLocator\Store;

class Locator extends \Opencart\System\Engine\Controller {
	public function index(): void {
		if (!$this->enabled()) {
			$this->response->redirect($this->url->link('common/home', 'language=' . $this->config->get('config_language')));

			return;
		}

		$this->load->language('extension/store_locator/store/locator');
		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->setDescription($this->language->get('meta_description'));

		$this->document->addStyle('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
		$this->document->addStyle('extension/store_locator/catalog/view/stylesheet/store_locator.css?v=18');
		$this->document->addScript('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', 'footer');
		$this->document->addScript('extension/store_locator/catalog/view/javascript/store_locator.js?v=11', 'footer');

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/store_locator/store/locator', 'language=' . $this->config->get('config_language'))
		];

		$data['heading_title'] = $this->language->get('heading_title');
		$data['text_find'] = $this->language->get('text_find');
		$data['text_find_help'] = $this->language->get('text_find_help');
		$data['text_placeholder'] = $this->language->get('text_placeholder');
		$data['text_search'] = $this->language->get('text_search');
		$data['text_filters'] = $this->language->get('text_filters');
		$data['text_hide_filters'] = $this->language->get('text_hide_filters');
		$data['text_select_service'] = $this->language->get('text_select_service');
		$data['text_remove_filter'] = $this->language->get('text_remove_filter');
		$data['text_services'] = $this->language->get('text_services');
		$data['text_results'] = $this->language->get('text_results');
		$data['text_map'] = $this->language->get('text_map');
		$data['text_map_layer'] = $this->language->get('text_map_layer');
		$data['text_satellite'] = $this->language->get('text_satellite');
		$data['filter_services'] = \Opencart\System\Library\Extension\StoreLocator\Locator::services($this->db);

		$this->load->model('extension/store_locator/store/locator');
		$stores = $this->model_extension_store_locator_store_locator->getStores();
		$language = $this->config->get('config_language');

		foreach ($stores as $i => $store) {
			$stores[$i]['href'] = $this->url->link('extension/store_locator/store/locator.info', 'language=' . $language . '&store_location_id=' . (int)$store['id'], true);
		}

		$base = rtrim((string)($this->config->get('config_url') ?: HTTP_SERVER), '/');

		$data['locator_json'] = json_encode([
			'radius' => 50,
			'geocode' => $base . '/index.php?route=extension/store_locator/store/locator.geocode',
			'stores' => $stores,
			'labels' => [
				'store' => $this->language->get('text_store'),
				'stores' => $this->language->get('text_stores'),
				'match' => $this->language->get('text_match'),
				'near' => $this->language->get('text_near_you'),
				'place' => $this->language->get('text_place'),
				'closest' => $this->language->get('text_closest'),
				'around' => $this->language->get('text_around'),
				'view' => $this->language->get('text_view_store'),
				'empty' => $this->language->get('text_empty'),
				'emptyList' => $this->language->get('text_empty_list'),
				'searching' => $this->language->get('text_searching'),
				'placeFail' => $this->language->get('text_place_fail'),
				'geoDenied' => $this->language->get('text_geo_denied'),
				'geoWait' => $this->language->get('text_geo_wait'),
				'directions' => $this->language->get('text_directions'),
				'call' => $this->language->get('text_call'),
				'details' => $this->language->get('text_details'),
				'services' => $this->serviceLabels()
			]
		], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		$list = [];

		foreach ($stores as $store) {
			$list[] = [
				'@type' => 'Pharmacy',
				'name' => $store['name'],
				'address' => $store['address'],
				'telephone' => $store['phone'],
				'geo' => [
					'@type' => 'GeoCoordinates',
					'latitude' => $store['lat'],
					'longitude' => $store['lng']
				]
			];
		}

		$data['json_ld'] = json_encode([
			'@context' => 'https://schema.org',
			'@type' => 'ItemList',
			'name' => $this->language->get('heading_title'),
			'itemListElement' => $list
		], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['header'] = $this->load->controller('common/header');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/store_locator/store/locator', $data));
	}

	public function info(): void {
		if (!$this->enabled()) {
			$this->response->redirect($this->url->link('common/home', 'language=' . $this->config->get('config_language')));

			return;
		}

		$this->load->language('extension/store_locator/store/locator');
		$this->load->model('extension/store_locator/store/locator');

		$store = $this->model_extension_store_locator_store_locator->getStore((int)($this->request->get['store_location_id'] ?? 0));

		if (!$store) {
			$this->response->redirect($this->url->link('extension/store_locator/store/locator', 'language=' . $this->config->get('config_language')));

			return;
		}

		$language = $this->config->get('config_language');
		$back = $this->url->link('extension/store_locator/store/locator', 'language=' . $language);

		$this->document->setTitle($store['name']);
		$this->document->setDescription($store['name'] . ', ' . $store['address']);
		$this->document->addStyle('extension/store_locator/catalog/view/stylesheet/store_locator.css?v=14');
		$this->document->addScript('extension/store_locator/catalog/view/javascript/store_info.js?v=2', 'footer');

		$data['breadcrumbs'] = [
			[
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home', 'language=' . $language)
			],
			[
				'text' => $this->language->get('heading_title'),
				'href' => $back
			],
			[
				'text' => $store['name'],
				'href' => $this->url->link('extension/store_locator/store/locator.info', 'language=' . $language . '&store_location_id=' . $store['id'])
			]
		];

		$labels = $this->serviceLabels();
		$services = [];

		foreach ($store['services'] as $id) {
			if (empty($labels[(string)$id])) {
				continue;
			}

			$name = $labels[(string)$id];
			$services[] = [
				'name' => $name,
				'icon' => $this->serviceIcon($name)
			];
		}

		$hours = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$store['hours']) ?: [])));
		$phone = preg_replace('/[^\d+]/', '', (string)$store['phone']) ?? '';
		$open_week = $hours && !preg_grep('/closed/i', $hours);

		if (preg_match('/^(.*?)\s*(chempro\b.*)$/i', $store['name'], $title) && trim($title[1]) !== '') {
			$data['title_lead'] = trim($title[1]);
			$data['title_rest'] = trim($title[2]);
		} else {
			$parts = preg_split('/\s+/', trim($store['name']), 2) ?: [];
			$data['title_lead'] = $parts[0] ?? $store['name'];
			$data['title_rest'] = $parts[1] ?? '';
		}

		$data['heading_title'] = $store['name'];
		$data['text_about'] = sprintf($this->language->get('text_about'), $store['name']);
		$data['text_about_lead'] = $this->language->get('text_about_lead');
		$data['text_about_more'] = $this->language->get('text_about_more');
		$data['text_our_services'] = $this->language->get('text_our_services');
		$data['text_services_help'] = $this->language->get('text_services_help');
		$data['text_walk_in'] = $this->language->get('text_walk_in');
		$data['text_book'] = $this->language->get('text_book');
		$data['text_enquire'] = $this->language->get('text_enquire');
		$data['text_store_details'] = $this->language->get('text_store_details');
		$data['text_visit'] = $this->language->get('text_visit');
		$data['text_call'] = $this->language->get('text_call');
		$data['text_follow'] = $this->language->get('text_follow');
		$data['text_first_name'] = $this->language->get('text_first_name');
		$data['text_last_name'] = $this->language->get('text_last_name');
		$data['text_email'] = $this->language->get('text_email');
		$data['text_message'] = $this->language->get('text_message');
		$data['text_your_first'] = $this->language->get('text_your_first');
		$data['text_your_last'] = $this->language->get('text_your_last');
		$data['text_your_email'] = $this->language->get('text_your_email');
		$data['text_your_message'] = $this->language->get('text_your_message');
		$data['text_submit'] = $this->language->get('text_submit');
		$data['text_today'] = $this->language->get('text_today');
		$data['text_open_week'] = $this->language->get('text_open_week');
		$data['text_all_hours'] = $this->language->get('text_all_hours');
		$data['address'] = trim(preg_replace('/,\s*Australia$/i', '', $store['address']) ?? $store['address']);
		$place = trim($store['suburb'] . ' ' . $store['state'] . ' ' . $store['postcode']);
		$data['place'] = ($place !== '' && $store['suburb'] !== '' && stripos($data['address'], $store['suburb']) === false) ? $place : '';
		$data['hours'] = $hours;
		$data['today_hours'] = $this->todayLine($hours);
		$data['open_week'] = $open_week;
		$data['services'] = $services;
		$this->load->model('tool/image');
		$bookings = [];

		foreach ($store['bookings'] ?? [] as $booking) {
			$booking_image = (string)$booking['image'];
			$bookings[] = [
				'name' => $booking['name'],
				'url' => $booking['url'],
				'icon' => $this->serviceIcon($booking['name']),
				'image' => $this->bookingImage($booking_image)
			];
		}

		$data['bookings'] = $bookings;
		$photo = html_entity_decode((string)($store['image'] ?? ''), ENT_QUOTES, 'UTF-8');

		if ($photo !== '' && is_file(DIR_IMAGE . $photo)) {
			$data['image'] = $this->model_tool_image->resize($photo, 960, 540);
		} else {
			$data['image'] = '';
		}
		$data['telephone'] = $store['phone'];
		$data['call'] = $phone !== '' ? 'tel:' . $phone : '';
		$data['directions'] = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($store['lat'] . ',' . $store['lng']);
		$data['send'] = $this->url->link('information/contact.send', 'language=' . $language);
		$data['firstname'] = $this->customer->isLogged() ? $this->customer->getFirstName() : '';
		$data['lastname'] = $this->customer->isLogged() ? $this->customer->getLastName() : '';
		$data['email_value'] = $this->customer->isLogged() ? $this->customer->getEmail() : '';
		$data['captcha'] = $this->captcha();

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['header'] = $this->load->controller('common/header');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/store_locator/store/info', $data));
	}

	public function geocode(): void {
		$json = [];

		if (!$this->enabled()) {
			$json['error'] = 'Store locator is unavailable.';
		} else {
			$query = trim(preg_replace('/\s+/', ' ', (string)($this->request->get['q'] ?? '')) ?? '');
			$key = 'store_locator.geo.' . md5(strtolower($query));
			$cached = $this->cache->get($key);

			if (!empty($cached['lat'])) {
				$json = $cached;
			} else {
				$place = (new \Opencart\System\Library\Extension\StoreLocator\Locator())->geocode($query);

				if ($place) {
					$this->cache->set($key, $place, 604800);
					$json = $place;
				} else {
					$json['error'] = 'No place matched that search.';
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function serviceLabels(): array {
		$labels = [];

		foreach (\Opencart\System\Library\Extension\StoreLocator\Locator::services($this->db) as $service) {
			$labels[(string)$service['id']] = $service['name'];
		}

		return $labels;
	}

	private function captcha(): string {
		$this->load->model('setting/extension');
		$code = (string)$this->config->get('config_captcha');
		$extension_info = $this->model_setting_extension->getExtensionByCode('captcha', $code);

		if ($extension_info && $this->config->get('captcha_' . $code . '_status') && in_array('contact', (array)$this->config->get('config_captcha_page'), true)) {
			return (string)$this->load->controller('extension/' . $extension_info['extension'] . '/captcha/' . $extension_info['code']);
		}

		return '';
	}

	private function bookingImage(string $image): string {
		$image = str_replace('\\', '/', $image);

		if ($image === '' || str_contains($image, '..') || !is_file(DIR_IMAGE . $image)) {
			return '';
		}

		$size = getimagesize(DIR_IMAGE . $image);
		$width = 960;
		$height = ($size && $size[0] > 0) ? max(1, (int)round($size[1] * ($width / $size[0]))) : 540;

		return $this->model_tool_image->resize($image, $width, $height);
	}

	private function serviceIcon(string $name): string {
		$icons = [
			'blood' => 'fa-heart-pulse',
			'baby' => 'fa-baby',
			'asthma' => 'fa-lungs',
			'car' => 'fa-car',
			'compound' => 'fa-flask',
			'diabet' => 'fa-droplet',
			'beauty' => 'fa-spa',
			'certif' => 'fa-file-medical',
			'coeliac' => 'fa-vial',
			'vaccin' => 'fa-syringe',
			'weight' => 'fa-weight-scale',
			'hear' => 'fa-ear-listen',
			'pack' => 'fa-pills',
			'advice' => 'fa-user-doctor',
			'review' => 'fa-notes-medical'
		];
		$lower = strtolower($name);

		foreach ($icons as $needle => $icon) {
			if (str_contains($lower, $needle)) {
				return $icon;
			}
		}

		return 'fa-notes-medical';
	}

	private function todayLine(array $lines): string {
		if (!$lines) {
			return '';
		}

		$index = ['sun' => 0, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6];
		$today = (int)date('w');

		foreach ($lines as $line) {
			if ($this->lineCoversDay($line, $today, $index)) {
				return $this->hoursValue($line);
			}
		}

		return $this->hoursValue($lines[0]);
	}

	private function lineCoversDay(string $line, int $today, array $index): bool {
		if (preg_match('/\b(mon|tue|wed|thu|fri|sat|sun)\w*\s*(?:[-–—]|to)\s*(mon|tue|wed|thu|fri|sat|sun)/i', $line, $match)) {
			$start = $index[strtolower(substr($match[1], 0, 3))];
			$end = $index[strtolower(substr($match[2], 0, 3))];
			$day = $start;

			for ($i = 0; $i < 7; $i++) {
				if ($day === $today) {
					return true;
				}

				if ($day === $end) {
					break;
				}

				$day = ($day + 1) % 7;
			}

			return false;
		}

		foreach ($index as $name => $day) {
			if ($day === $today && preg_match('/\b' . $name . '/i', $line)) {
				return true;
			}
		}

		return false;
	}

	private function hoursValue(string $line): string {
		if (preg_match('/\d{1,2}(?::\d{2})?\s*(?:am|pm).*/i', $line, $match)) {
			return trim($match[0]);
		}

		return trim($line);
	}

	private function enabled(): bool {
		$status = $this->config->get('module_store_locator_status');

		return $status === null || $status === '' || (string)$status === '1';
	}
}
