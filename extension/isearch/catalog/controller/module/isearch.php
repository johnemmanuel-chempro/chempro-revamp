<?php
namespace Opencart\Catalog\Controller\Extension\iSearch\Module;

class iSearch extends \Opencart\System\Engine\Controller
{
	public function __construct($registry)
	{
		parent::__construct($registry);

		$this->load->model('extension/isearch/module/isearch');
		$this->model_isearch = $this->model_extension_isearch_module_isearch;

		if ($this->isearch->getData('engine.status')) {
			$this->load->language('extension/isearch/module/isearch');

			include_once DIR_EXTENSION . 'isearch/system/library/cache.php';
			include_once DIR_EXTENSION . 'isearch/system/library/categorycache.php';
		}
	}

	public function index()
	{
		// Prevent Design > Layout assigned errors.
	}

	/**
	 * Load required assets
	 *
	 * Event trigger:
	 * - catalog/controller/common/header/before
	 */
	public function eventLoadAssets($eventRoute, &$data, &$output = '')
	{
		if ($this->isearch->getData('engine.status')) {
			$this->document->addStyle('extension/isearch/catalog/view/asset/style.css');
		}
	}

	/**
	 * iSearch init
	 *
	 * Event trigger:
	 * - catalog/view/common/search/after
	 */
	public function eventInit($eventRoute, &$data, &$output = '')
	{
		$engine = $this->isearch->getData('engine');

		if (!empty($engine['status']) && !empty($engine['instant'])) {
			$data = $engine;

			$data['url_ajax']       = urldecode($this->url->link('extension/isearch/module/isearch.ajax', 'language=' . $this->config->get('config_language') . '&search={KEYWORD}', true));
			$data['url_more']       = $this->getMoreURL('{KEYWORD}');

			$data['storage_prefix'] = 'isl_isearch_corporate';
			$data['language_id']    = $this->config->get('config_language_id');
			$data['spell']          = json_encode($data['spell']);
			$data['selector']       = html_entity_decode($data['selector']);

			$output .= $this->load->view('extension/isearch/module/isearch', $data);
		}
	}

	/**
	 * Event trigger:
	 * - catalog/model/catalog/product.getProducts/before
	 */
	public function eventGetProducts($eventRoute, &$data, &$output = null)
	{
		$filter_data = $data[0];

		if (
			$this->inSearchRoute()
			&& $this->isearch->getData('engine.status')
			&& (bool)$this->isearch->getData('engine.standard')
			&& $this->hasSearchKeywords($filter_data)
		) {
			$output = $this->model_isearch->getProducts($this->model_isearch->prepareStandardSearchFilterData(
				$filter_data,
				!isset($this->request->get['sort'])
			));
		}
	}

	/**
	 * Event trigger:
	 * - catalog/model/catalog/product.getTotalProducts/before
	 */
	public function eventGetTotalProducts($eventRoute, &$data, &$output = null)
	{
		$filter_data = $data[0];

		if (
			$this->inSearchRoute()
			&& $this->isearch->getData('engine.status')
			&& (bool)$this->isearch->getData('engine.standard')
			&& $this->hasSearchKeywords($filter_data)
		) {
			$output = $this->model_isearch->getTotalProducts($this->model_isearch->prepareStandardSearchFilterData(
				$filter_data,
				!isset($this->request->get['sort'])
			));
		}
	}

	// =========================================================================

	/**
	 * Instant results: Non-AJAX search
	 */
	public function browser()
	{
		session_write_close();

		$data   = [];
		$search = [];
		$engine = $this->isearch->getData('engine');

		$data['stamp_status'] = false;

		if ($engine && $engine['instant'] == 'browser') {
			$engine_id     = $engine['module_id'];
			$stamp         = !empty($this->request->get['stamp']) ? preg_replace('~[^a-z0-9]~i', '', $this->request->get['stamp']) : false;

			// Check restricted product access - use separate cache for filtered results
			$this->load->model('catalog/category');
			$medcan_category_id = (int)$this->config->get('config_medcan_category_id');
			$needs_medcan_filter = false;
			$needs_smoking_cessation_filter = false;
			$smoking_cessation_product_ids = [];

			if ($medcan_category_id) {
				$needs_medcan_filter = !$this->model_catalog_category->hasAccessIfMedican($medcan_category_id);
			}

			$needs_smoking_cessation_filter = $this->model_catalog_category->shouldFilterSmokingCessationAtProducts();

			if ($needs_smoking_cessation_filter) {
				$smoking_cessation_product_ids = $this->model_catalog_category->getSmokingCessationAtProductIds();
			}

			$cache_suffix = ($needs_medcan_filter || $needs_smoking_cessation_filter) ? '.restricted' : '';

			$cache_results = $this->cache->get('product.isearch.browser.' . $this->config->get('config_store_id') . '.' . $engine_id . $cache_suffix);
			$stamp_status  = isset($cache_results['stamp']) && $cache_results['stamp'] == $stamp;

			if ($stamp_status) {
				$data['stamp_status'] = true;
			} else if (isset($cache_results['products'])) {
				$data['products'] = $cache_results['products'];
				$data['stamp']    = $cache_results['stamp'];
				$data['order']    = $cache_results['order'];
			} else {
				$is_length_sort = strpos($engine['sort'], 'length_') === 0;
				$is_match_sort  = strpos($engine['sort'], 'match_') === 0;

				$this->load->model('localisation/language');

				$results   = $this->model_isearch->getAllProducts();
				$languages = $this->model_localisation_language->getLanguages();

				$data['products'] = [];

				foreach ($results as $result) {
					// Skip medcan (restricted) products if user doesn't have access
					if ($needs_medcan_filter && !empty($result['medcan'])) {
						continue;
					}

					if ($needs_smoking_cessation_filter && isset($smoking_cessation_product_ids[(int)$result['product_id']])) {
						continue;
					}

					if ($is_length_sort || $is_match_sort) {
						$sort_data = [];

						foreach ($languages as $language) {
							if ($is_length_sort) {
								$sort_data[$language['language_id']] = (int)$result['sort_' . $language['language_id']];
							} else {
								$sort_data[$language['language_id']] = html_entity_decode($result['sort_' . $language['language_id']]);
							}
						}
					} else {
						$sort_data = (int)$result['sort_order'];
					}

					$data['products'][] = array(
						'i' => (int)$result['product_id'],
						'd' => $result['search_data'],
						's' => $sort_data
					);
				}

				$data['stamp'] = md5(json_encode($data['products']));
				$data['order'] = 'ASC';
				if (strpos($engine['sort'], 'match_') === 0) {
					$data['order'] = 'DESC';
				}

				$this->cache->set('product.isearch.browser.' . $this->config->get('config_store_id') . '.' . $engine_id . $cache_suffix, array(
					'products' => $data['products'],
					'stamp' => $data['stamp'],
					'order' => $data['order']
				));
			}
		}

		$this->response->addHeader('Cache-Control: no-cache, must-revalidate');
		$this->response->addHeader('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
		$this->response->addHeader('Content-type: application/json');
		$this->response->addHeader('Access-Control-Allow-Origin: *');
		$this->response->addHeader('Access-Control-Allow-Headers: X-Requested-With, Content-Type');
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setCompression(4);
		$this->response->setOutput(json_encode($data));
	}

	/**
	 * Instant results: Non-AJAX search
	 */
	public function data()
	{
		session_write_close();

		$keyword = !empty($this->request->post['keyword']) ? $this->request->post['keyword'] : '';

		$data = array(
			'products'    => array(),
			'suggestions' => array(),
			'more'        => $this->getMoreURL($keyword)
		);

		if (isset($this->request->post['product_ids']) && is_array($this->request->post['product_ids'])) {
			$this->load->model('catalog/product');

			$this->load->model('catalog/category');
			$medcan_category_id = (int)$this->config->get('config_medcan_category_id');
			$needs_medcan_filter = false;
			$needs_smoking_cessation_filter = false;

			if ($medcan_category_id) {
				$needs_medcan_filter = !$this->model_catalog_category->hasAccessIfMedican($medcan_category_id);
			}

			$needs_smoking_cessation_filter = $this->model_catalog_category->shouldFilterSmokingCessationAtProducts();

			$results = array();

			foreach (array_slice($this->request->post['product_ids'], 0, 100) as $product_id) {
				$product = $this->model_catalog_product->getProduct($product_id);

				// Skip medcan (restricted) products if user doesn't have access
				if ($needs_medcan_filter && !empty($product['medcan'])) {
					continue;
				}

				if ($needs_smoking_cessation_filter && $this->model_catalog_category->isProductInSmokingCessationRestrictedCategory((int)$product_id)) {
					continue;
				}

				// Skip freebie products (promotion freebies)
				if (!empty($product['freebie'])) {
					continue;
				}

				$results[] = $product;
			}

			$data['products'] = $this->prepareProducts($results, $keyword);
		}

		if (!empty($keyword) && !empty($this->request->post['products'])) {
			$this->model_isearch->saveSuggestion($keyword, $this->request->post['products']);

			$this->logCustomerSearch($keyword, $this->request->post['products']);

			if ($this->isearch->getData('engine.suggestion')) {
				$data['suggestions'] = $this->prepareSuggestions($keyword);
			}
		}

		$this->response->addHeader('Cache-Control: no-cache, must-revalidate');
		$this->response->addHeader('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
		$this->response->addHeader('Content-type: application/json');
		$this->response->addHeader('Access-Control-Allow-Origin: *');
		$this->response->addHeader('Access-Control-Allow-Headers: X-Requested-With, Content-Type');
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($data));
	}

	/**
	 * Instant results: AJAX search
	 */
	public function ajax()
	{
		session_write_close();

		$data   = [];
		$search = [];

		$data['products']       = [];
		$data['total_products'] = 0;
		$data['categories']     = [];
		$data['suggestions']    = [];
		$data['more']           = '';

		if ($this->isearch->getData('engine') && !empty($this->request->get['search'])) {
			$filter_data = array(
				'start' => 0,
				'limit' => min(100, abs((int)$this->isearch->getData('engine.product_limit'))),
				'filter_name'   => $this->request->get['search'],
				'filter_search' => $this->request->get['search'],
			);

			$this->load->model('catalog/category');

			$medcan_category_id = (int)$this->config->get('config_medcan_category_id');
			if ($medcan_category_id && !$this->model_catalog_category->hasAccessIfMedican($medcan_category_id)) {
				$filter_data['filter_medcan'] = true;
			}

			if ($this->model_catalog_category->shouldFilterSmokingCessationAtProducts()) {
				$filter_data['filter_smoking_cessation_at'] = true;
			}

			// {HOOK_FILTER_DATA}

			$results = $this->model_isearch->getProducts($filter_data);
			$total = $this->model_isearch->getTotalProducts($filter_data);

			$data['products'] = $this->prepareProducts($results, $this->request->get['search']);
			$data['total_products'] = $total;

			if ($this->isearch->getData('engine.category_search')) {
				$data['categories'] = $this->model_isearch->getCategories($this->request->get['search']);
			}

			// {HOOK_CATEGORY_SEARCH}

			$this->logCustomerSearch($this->request->get['search'], $total);

			if ($this->isearch->getData('engine.suggestion')) {
				$data['suggestions'] = $this->prepareSuggestions($this->request->get['search']);
			}

			$data['more'] = $this->getMoreURL($this->request->get['search']);
		}

		$this->response->addHeader('Cache-Control: no-cache, must-revalidate');
		$this->response->addHeader('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
		$this->response->addHeader('Content-type: application/json');
		$this->response->addHeader('Access-Control-Allow-Origin: *');
		$this->response->addHeader('Access-Control-Allow-Headers: X-Requested-With, Content-Type');
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($data));
	}

	/**
	 * Rebuild iSearch cache for cron/browser calls.
	 *
	 * URL:
	 * index.php?route=extension/isearch/module/isearch.refreshCache&module_id={module_id}
	 */
	public function refreshCache()
	{
		$json = [
			'success' => false
		];
		$log = new \Opencart\System\Library\Log('cron.log');

		$module_id = (int)($this->request->get['module_id'] ?? 0);
		$log->write('[iSearch refreshCache] Start. module_id=' . $module_id);

		if (!$module_id) {
			$json['error'] = 'Missing module_id.';
		} else {
			$this->load->model('setting/module');
			$module = $this->model_setting_module->getModule($module_id);

			if (!$module) {
				$json['error'] = 'Module not found.';
			}
		}

		if (empty($json['error'])) {
			include_once DIR_EXTENSION . 'isearch/system/library/cache.php';
			include_once DIR_EXTENSION . 'isearch/system/library/categorycache.php';

			$started = microtime(true);

			try {
				$cache = new \ISenseLabs\Library\iSearch\Cache($this->registry, $module_id);

				$cache->initTable();
				$cache->refillTable();

				if (!$cache->belowAlterLimit()) {
					$cache->setFullTextIndexes();
				}

				$max_iterations = 1000;
				$iterations = 0;
				$info = $cache->getInfo();

				while ((int)$info['count_not_cached'] > 0 && $iterations < $max_iterations) {
					$cache->step();
					$info = $cache->getInfo();
					$iterations++;
				}

				if ((int)$info['count_not_cached'] > 0) {
					$log->write('[iSearch refreshCache] Product cache reached max iterations. module_id=' . $module_id . ', remaining=' . (int)$info['count_not_cached']);
				}

				$cache->optimize();
				$this->cache->delete('product');

				if (!empty($module['category_search'])) {
					$category_cache = new \ISenseLabs\Library\iSearch\CategoryCache($this->registry, $module_id);

					$category_cache->initTable();
					$category_cache->refillTable();

					if (!$category_cache->belowAlterLimit()) {
						$category_cache->setFullTextIndexes();
					}

					$category_info = $category_cache->getInfo();
					$category_iterations = 0;

					while ((int)$category_info['category_count_not_cached'] > 0 && $category_iterations < $max_iterations) {
						$category_cache->step();
						$category_info = $category_cache->getInfo();
						$category_iterations++;
					}

					if ((int)$category_info['category_count_not_cached'] > 0) {
						$log->write('[iSearch refreshCache] Category cache reached max iterations. module_id=' . $module_id . ', remaining=' . (int)$category_info['category_count_not_cached']);
					}

					$category_cache->optimize();
					$this->cache->delete('category');

					$json['category_info'] = $category_info;
					$json['category_iterations'] = $category_iterations;
				}

				$json['success'] = true;
				$json['info'] = $info;
				$json['iterations'] = $iterations;
				$json['elapsed_seconds'] = round(microtime(true) - $started, 3);
				$log->write('[iSearch refreshCache] Success. module_id=' . $module_id . ', elapsed=' . $json['elapsed_seconds'] . 's');
			} catch (\Exception $e) {
				$json['error'] = $e->getMessage();
				$log->write('[iSearch refreshCache] Error. module_id=' . $module_id . ', message=' . $e->getMessage());
			}
		}

		if (!empty($json['error'])) {
			$log->write('[iSearch refreshCache] Failed. module_id=' . $module_id . ', reason=' . $json['error']);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	protected function getMoreURL(string $keyword)
	{
		$description = '';
		if (!empty($this->isearch->getData('engine.search_in.description'))) {
			$description = '&description=true';
		}

		return urldecode($this->url->link('product/search', 'language=' . $this->config->get('config_language') . '&search=' . $keyword . $description, true));
	}

	protected function hasSearchKeywords($filter_data)
	{
		return isset($filter_data['filter_name']) || isset($filter_data['filter_search']) || isset($filter_data['filter_tag']);
	}

	protected function inSearchRoute()
	{
		return isset($this->request->get['route']) && $this->request->get['route'] == 'product/search';
	}

	protected function logCustomerSearch(string $keyword, $products)
	{
		if ($this->config->get('config_customer_search')) {
			$this->load->model('account/search');

			$customer_id = 0;
			if ($this->customer->isLogged()) {
				$customer_id = $this->customer->getId();
			}

			$ip = '';
			if (isset($this->request->server['REMOTE_ADDR'])) {
				$ip = $this->request->server['REMOTE_ADDR'];
			}

			$search_data = array(
				'customer_id'   => $customer_id,
				'keyword'       => $keyword,
				'category_id'   => 0,
				'sub_category'  => '',
				'description'   => '',
				'products'      => (int)$products,
				'ip'            => $ip
			);

			$this->model_account_search->addSearch($search_data);
		}
	}

	protected function prepareSuggestions(string $keyword)
	{
		$result = array();

		foreach ($this->model_isearch->getSuggestions($keyword) as $suggestion) {
			$result[] = array(
				'keyword' => $suggestion['keyword'],
				'href' => $this->getMoreURL($suggestion['keyword'])
			);
		}

		return $result;
	}

	protected function prepareProducts(array $results, string $keyword)
	{
		$this->load->model('tool/image');

		$products = [];

		foreach ($results as $result) {
			$image = false;
			$price = false;
			$special = false;
			$saved_price = false;

			if ((bool)$this->isearch->getData('engine.image')) {
				$width = (int)$this->isearch->getData('engine.image_width');
				$height = (int)$this->isearch->getData('engine.image_height');

				$target = 'no_image.png'; 
				//if ($result['image'] && is_file(DIR_IMAGE . $result['image']) && is_readable(DIR_IMAGE . $result['image'])) {
				if ($result['image']) {
				 $target = $result['image'];
				}

				$image = $this->model_tool_image->resize($target, $width ? $width : 80, $height ? $height : 80);
			}

			if ((bool)$this->isearch->getData('engine.price')) {
				if ((float)$result['price']) {
					$price = $this->currency->format($this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				}

				if ((float)$result['special']) {
					$special = $this->currency->format($this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				}
			}

			if (!empty($result['special'])) {
				$price_with_tax   = $this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax'));
				$retail_with_tax  = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));

				$saved_price = $retail_with_tax - $price_with_tax;
			} else {
				$price_with_tax   = $this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax'));
				$retail_with_tax  = $this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax'));

				$saved_price = $retail_with_tax - $price_with_tax;
			}

			
			$discount = '';

			if ($retail_with_tax > 0 && (float)$saved_price > 0) {
				$discount = '-' . (int)round(($saved_price / $retail_with_tax) * 100) . '%';
			}

			if ((float)$saved_price > 0) {
				$saved_price = '<div class="save-badge-search">
						<span class="save-label-search">SAVE</span>
						<span class="save-amount-search">'. $this->currency->format($saved_price, $this->session->data['currency']) .'</span>
					</div>';
			} else {
				$saved_price = '';
			}

			if (round($result['price'], 2) < round($result['retail_price'], 2) && round($result['price'], 2) !== round($result['retail_price'], 2)) {
				$retail_price = '<s class="isearch-old-value">' . $this->currency->format($this->tax->calculate($result['retail_price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']) . '</s>';
			} else {
				$retail_price = '';
			}

			$products[] = array(
				'name'    => htmlspecialchars(htmlspecialchars_decode($result['name'], ENT_QUOTES), ENT_QUOTES),
				'model'   => htmlspecialchars(htmlspecialchars_decode($result['model'], ENT_QUOTES), ENT_QUOTES),
				'image'   => $image,
				'saved_price' => $saved_price,
				'discount' => $discount,
				'retail_price' => $retail_price,
				'price'   => (($this->config->get('config_customer_price') && $this->customer->isLogged()) || !$this->config->get('config_customer_price')) ? $price : '',
				'special' => (($this->config->get('config_customer_price') && $this->customer->isLogged()) || !$this->config->get('config_customer_price')) ? $special : '',
				'href'    => preg_replace('~^https?:~i', '', html_entity_decode($this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'] . '&search=' . $keyword, true)))
			);
		}

		return $products;
	}
}
