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
		$this->document->addStyle('extension/store_locator/catalog/view/stylesheet/store_locator.css?v=9');
		$this->document->addScript('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', 'footer');
		$this->document->addScript('extension/store_locator/catalog/view/javascript/store_locator.js?v=7', 'footer');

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
		$this->document->addStyle('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
		$this->document->addStyle('extension/store_locator/catalog/view/stylesheet/store_locator.css?v=9');
		$this->document->addScript('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', 'footer');
		$this->document->addScript('extension/store_locator/catalog/view/javascript/store_info.js?v=1', 'footer');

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
			if (!empty($labels[(string)$id])) {
				$services[] = $labels[(string)$id];
			}
		}

		$hours = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$store['hours']) ?: [])));
		$phone = preg_replace('/[^\d+]/', '', (string)$store['phone']) ?? '';

		$data['heading_title'] = $store['name'];
		$data['back'] = $back;
		$data['text_back'] = $this->language->get('text_back');
		$data['text_hours'] = $this->language->get('text_hours');
		$data['text_services'] = $this->language->get('text_services');
		$data['text_call'] = $this->language->get('text_call');
		$data['text_directions'] = $this->language->get('text_directions');
		$data['address'] = trim(preg_replace('/,\s*Australia$/i', '', $store['address']) ?? $store['address']);
		$place = trim($store['suburb'] . ' ' . $store['state'] . ' ' . $store['postcode']);
		$data['place'] = ($place !== '' && $store['suburb'] !== '' && stripos($data['address'], $store['suburb']) === false) ? $place : '';
		$data['hours'] = $hours;
		$data['services'] = $services;
		$data['telephone'] = $store['phone'];
		$data['call'] = $phone !== '' ? 'tel:' . $phone : '';
		$data['directions'] = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($store['lat'] . ',' . $store['lng']);
		$data['lat'] = $store['lat'];
		$data['lng'] = $store['lng'];
		$data['has_map'] = $store['lat'] != 0.0 || $store['lng'] != 0.0;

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

	private function enabled(): bool {
		$status = $this->config->get('module_store_locator_status');

		return $status === null || $status === '' || (string)$status === '1';
	}
}
