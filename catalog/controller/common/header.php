<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Header
 *
 * Can be called from $this->load->controller('common/header');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Header extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return string
	 */
	public function index(): string {
		// SEO Package - meta robots, canonical, hreflang, rich snippets, analytics
		$seo_meta = $this->config->get('mlseo_store');
	
		if (!empty($seo_meta[$this->config->get('config_store_id')]['gg_analytics']) && !empty($seo_meta[$this->config->get('config_store_id')]['gg_enhanced'])) {
			$ggAnalyticsCode = html_entity_decode($seo_meta[$this->config->get('config_store_id')]['analytics'], ENT_QUOTES, 'UTF-8');
		
			// Google Analytics 4
			if (substr($ggAnalyticsCode, 0, 2) == 'G-') {
				$this->document->addScript('catalog/view/javascript/gkdAnalytics.js', 'footer');
			} else {
				$this->document->addScript('catalog/view/javascript/gkdAnalyticsGa.js', 'footer');
			}
		}
		
		if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/complete_seo/tool/seo_package');
			$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
		} else {
			$this->load->model('tool/seo_package');
			$modelToolSeoPackage = $this->model_tool_seo_package;
		}
		
		$modelToolSeoPackage->metaRobots();
		$modelToolSeoPackage->checkCanonical();
		$modelToolSeoPackage->hrefLang();
		$modelToolSeoPackage->richSnippets();
		$modelToolSeoPackage->ggAnalytics();
		
		if (version_compare(VERSION, '2', '>=')) {
			$data['mlseo_meta'] = $this->document->renderSeoMeta();
		} else {
			$this->data['mlseo_meta'] = $this->document->renderSeoMeta();
		}
		
		$seoTitlePrefix = $this->config->get('mlseo_title_prefix');
		$seoTitlePrefix = isset($seoTitlePrefix[$this->config->get('config_store_id').$this->config->get('config_language_id')]) ? $seoTitlePrefix[$this->config->get('config_store_id').$this->config->get('config_language_id')] : '';
		
		$seoTitleSuffix = $this->config->get('mlseo_title_suffix');
		$seoTitleSuffix = isset($seoTitleSuffix[$this->config->get('config_store_id').$this->config->get('config_language_id')]) ? $seoTitleSuffix[$this->config->get('config_store_id').$this->config->get('config_language_id')] : '';

		// Analytics
		$data['analytics'] = [];

		if (!$this->config->get('config_cookie_id') || (isset($this->request->cookie['policy']) && $this->request->cookie['policy'])) {
			// Extension
			$this->load->model('setting/extension');

			$analytics = $this->model_setting_extension->getExtensionsByType('analytics');

			foreach ($analytics as $analytic) {
				if ($this->config->get('analytics_' . $analytic['code'] . '_status')) {
					$data['analytics'][] = $this->load->controller('extension/' . $analytic['extension'] . '/analytics/' . $analytic['code'], $this->config->get('analytics_' . $analytic['code'] . '_status'));
				}
			}
		}

		$data['lang'] = $this->language->get('code');
		$data['direction'] = $this->language->get('direction');

		// SEO Package - title with prefix/suffix
		//$data['title'] = $this->document->getTitle();
		if (!empty($this->request->get['route']) && $this->request->get['route'] !== 'common/home') {
			$data["title"] = (isset($seoTitlePrefix) ? $seoTitlePrefix : '') . $this->document->getTitle() . (isset($seoTitleSuffix) ? $seoTitleSuffix : '');
		} else {
			$data["title"] = $this->document->getTitle();
		}
		// Match the current request host so www/non-www mismatches do not break fonts (CORS).
		$scheme = (!empty($this->request->server['HTTPS']) && $this->request->server['HTTPS'] !== 'off') ? 'https' : 'http';
		$data['base'] = $scheme . '://' . $this->request->server['HTTP_HOST'] . rtrim(dirname($this->request->server['PHP_SELF']), '/.\\') . '/';
		$data['description'] = $this->document->getDescription();
		$data['keywords'] = $this->document->getKeywords();

		// Hard coding css, so they can be replaced via the event's system.
		$data['vendor_css'] = 'catalog/view/asset/vendor.min.css';
		$data['vendor_deferred_css'] = 'catalog/view/asset/vendor-deferred.min.css';
		$data['icons'] = 'catalog/view/stylesheet/fonts/fontawesome/css/all.min.css';
		$data['stylesheet'] = 'catalog/view/stylesheet/stylesheet.css';
		$data['header_css'] = 'catalog/view/stylesheet/header.css?v=7';


		// jQuery loads with defer from <head> (preloaded). A small inline stub queues inline body scripts until DOM ready.
		// iSearch uses defer — init runs on DOMContentLoaded after $.fn.iSearch is defined.
		$data['jquery'] = 'catalog/view/javascript/jquery/jquery-3.7.1.min.js';
		$data['isearch_script'] = '';
		$data['isearch_css'] = '';

		if ($this->registry->has('isearch') && $this->registry->get('isearch')->getData('engine.status')) {
			$data['isearch_script'] = 'extension/isearch/catalog/view/asset/script.js';
			$data['isearch_css'] = 'catalog/view/stylesheet/isearch.css';
		}

		$data['links'] = $this->document->getLinks();
		$data['styles'] = $this->document->getStyles();
		$data['scripts'] = $this->document->getScripts('header');

		$data['name'] = $this->config->get('config_name');

		// Fav icon
		if (is_file(DIR_IMAGE . $this->config->get('config_icon'))) {
			$data['icon'] = $this->config->get('config_url') . 'image/' . $this->config->get('config_icon');
		} else {
			$data['icon'] = '';
		}

		if (is_file(DIR_IMAGE . $this->config->get('config_logo'))) {
			$data['logo'] = $this->config->get('config_url') . 'image/' . $this->config->get('config_logo');
		} else {
			$data['logo'] = '';
		}
		if (is_file(DIR_IMAGE . $this->config->get('config_tagline_logo'))) {
			$data['tagline_logo'] = $this->config->get('config_url') . 'image/' . $this->config->get('config_tagline_logo');
		} else {
			$data['tagline_logo'] = '';
		}
		$this->load->language('common/header');

		foreach ([
			'text_price_notice',
			'text_favourites',
			'text_my_items',
			'text_sign_in',
			'text_account_label',
			'text_open_menu',
			'text_skip'
		] as $header_key) {
			$data[$header_key] = $this->language->get($header_key);
		}

		// Wishlist
		if ($this->customer->isLogged()) {
			$this->load->model('account/wishlist');
			$data['text_wishlist'] = sprintf($this->language->get('text_wishlist'), $this->model_account_wishlist->getTotalWishlist($this->customer->getId()));
		} else {
			$data['text_wishlist'] = sprintf($this->language->get('text_wishlist'), (isset($this->session->data['wishlist']) ? count($this->session->data['wishlist']) : 0));
		}

		$data['home'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));
		$data['wishlist'] = $this->url->link('account/wishlist', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['logged'] = $this->customer->isLogged();

		if (!$this->customer->isLogged()) {
			$data['register'] = $this->url->link('account/register', 'language=' . $this->config->get('config_language'));
			$data['login'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'));
		} else {
			$data['account'] = $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
			$data['order'] = $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
			$data['transaction'] = $this->url->link('account/transaction', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
			$data['download'] = $this->url->link('account/download', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
			$data['logout'] = $this->url->link('account/logout', 'language=' . $this->config->get('config_language'));
			$data['wishlist'] = $this->url->link('account/wishlist', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		}

		$data['shopping_cart'] = $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'));
		$data['checkout'] = $this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'));
		$data['contact'] = $this->url->link('information/contact', 'language=' . $this->config->get('config_language'));
		$data['telephone'] = $this->config->get('config_telephone');

		$data['language'] = $this->load->controller('common/language');
		$data['currency'] = $this->load->controller('common/currency');
		$data['search'] = $this->load->controller('common/search');
		$data['cart'] = $this->load->controller('common/cart');
		$data['menu'] = $this->load->controller('common/menu');

		if(isset($this->request->get['route'])){
		$data['page_route'] = str_replace('/', '-',$this->request->get['route']);
		}else{
		$data['page_route'] = 'common-home';	
		}

		$customer_name = strtoupper($this->customer->getFirstName());

		$data['customer_name'] = strlen($customer_name) > 10 ? substr($customer_name, 0, 10) . '...' : $customer_name;
		//Schema.org
		$data['schema_organization'] = $this->load->controller('common/schema/organization');

		$gtm_host = parse_url((string)$this->config->get('config_url'), PHP_URL_HOST);
		$gtm_hosts = ['www.pharmacydirect.com.au', 'pharmacydirect.com.au'];
		$data['gtm_enabled'] = is_string($gtm_host) && in_array(strtolower($gtm_host), $gtm_hosts, true);

		// Google Tag Manager - Data Layer (base page variables)
		$route = isset($this->request->get['route']) ? (string)$this->request->get['route'] : 'common/home';
		$currency_code = $this->session->data['currency'] ?? $this->config->get('config_currency');
		$data['gtm_data_layer'] = [
			'pageType'     => str_replace('/', '_', $route),
			'pageTitle'    => $data['title'] ?? '',
			'pageRoute'    => $data['page_route'] ?? '',
			'language'     => $this->config->get('config_language'),
			'currency'     => $currency_code,
			'currencySymbol' => $this->currency->getSymbolRight($currency_code) ?: $this->currency->getSymbolLeft($currency_code),
			'isLoggedIn'   => $this->customer->isLogged(),
			'storeName'    => $this->config->get('config_name'),
		];
		if ($this->customer->isLogged()) {
			$data['gtm_data_layer']['userId'] = (string)$this->customer->getId();
		}

		$data['bootstrap_css'] = 'catalog/view/stylesheet/bootstrap.css';
		
		return $this->load->view('common/header', $data);
	}
}
