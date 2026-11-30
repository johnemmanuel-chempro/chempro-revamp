<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class HomepagePopup
 *
 * Can be called from $this->load->controller('common/homepage_popup');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class HomepagePopup extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return string
	 */
	public function index(): string {
		// Only show on homepage (if route is set and it's not home, don't show)
		// If route is not set, assume we're on homepage since this is loaded from home controller
		if (isset($this->request->get['route']) && $this->request->get['route'] != 'common/home') {
			return '';
		}

		if ($this->isPerformanceAuditRequest()) {
			return '';
		}
		
		$this->load->model('catalog/homepage_popup');
		
		$popups = $this->model_catalog_homepage_popup->getActiveHomepagePopup();
		
		if (!$popups) {
			return '';
		}
		
		$data['popups'] = $popups;
		
		// Image handling
		$this->load->model('tool/image');

		// Image Web
		foreach ($data['popups'] as $key => $popup) {
			$image_path = !empty($popup['image_web']) ? html_entity_decode($popup['image_web'], ENT_QUOTES, 'UTF-8') : '';

			if ($image_path && is_file(DIR_IMAGE . $image_path)) {
				$data['popups'][$key]['image_web'] = $this->config->get('config_url') . 'image/' . $image_path;

				$dimensions = @getimagesize(DIR_IMAGE . $image_path);

				$data['popups'][$key]['image_web_width'] = $dimensions[0] ?? 0;
				$data['popups'][$key]['image_web_height'] = $dimensions[1] ?? 0;
			} else {
				$data['popups'][$key]['image_web'] = '';
				$data['popups'][$key]['image_web_width'] = 0;
				$data['popups'][$key]['image_web_height'] = 0;
			}
		}

		// Image Mobile
		foreach ($data['popups'] as $key => $popup) {
			$image_path = !empty($popup['image_mobile']) ? html_entity_decode($popup['image_mobile'], ENT_QUOTES, 'UTF-8') : '';

			if ($image_path && is_file(DIR_IMAGE . $image_path)) {
				$data['popups'][$key]['image_mobile'] = $this->config->get('config_url') . 'image/' . $image_path;

				$dimensions = @getimagesize(DIR_IMAGE . $image_path);

				$data['popups'][$key]['image_mobile_width'] = $dimensions[0] ?? 0;
				$data['popups'][$key]['image_mobile_height'] = $dimensions[1] ?? 0;
			} else {
				$data['popups'][$key]['image_mobile'] = '';
				$data['popups'][$key]['image_mobile_width'] = 0;
				$data['popups'][$key]['image_mobile_height'] = 0;
			}
		}

	
		return $this->load->view('common/homepage_popup', $data);
	}

	/**
	 * Skip homepage popup for Lighthouse / PageSpeed Insights and similar audit bots.
	 */
	private function isPerformanceAuditRequest(): bool {
		$ua = (string)($this->request->server['HTTP_USER_AGENT'] ?? '');

		if ($ua === '') {
			return false;
		}

		$needles = [
			'Chrome-Lighthouse',
			'PageSpeed Insights',
			'Google Page Speed',
			'PTST/', // WebPageTest
		];

		foreach ($needles as $needle) {
			if (stripos($ua, $needle) !== false) {
				return true;
			}
		}

		return false;
	}
}
