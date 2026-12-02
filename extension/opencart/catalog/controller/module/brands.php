<?php
namespace Opencart\Catalog\Controller\Extension\Opencart\Module;
/**
 * Class Brands
 *
 * @package Opencart\Catalog\Controller\Extension\Opencart\Module
 */
class Brands extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @param array<string, mixed> $setting array of filters
	 *
	 * @return string
	 */
	public function index(array $setting): string {
		static $module = 0;

		// Banner
		$this->load->model('design/banner');

		// Image
		$this->load->model('tool/image');

		$data['banners'] = [];

		$data['module_title'] = $setting['name'];

		$results = $this->model_design_banner->getBanner($setting['banner_id']);

		foreach ($results as $result) { 
			if (is_file(DIR_IMAGE . html_entity_decode((string)$result['image'], ENT_QUOTES, 'UTF-8'))) {

				$current_date = date('Y-m-d H:i:s'); 

				$start_raw = $result['start_date'];
				$end_raw   = $result['end_date'];

				$start = ($start_raw == '0000-00-00 00:00:00' || empty($start_raw))
				         ? null : strtotime($start_raw);

				$end   = ($end_raw == '0000-00-00 00:00:00' || empty($end_raw))
				         ? null : strtotime($end_raw);

				$now = strtotime($current_date);

				if ( ($start === null || $now >= $start) &&
				     ($end   === null || $now <= $end) ) {

				$data['banners'][] = [
					'title' => $result['title'],
					'link'  => $result['link'],
					'alt'   => !empty($result['alt']) ? $result['alt'] : $result['title'],
					'image' => $this->model_tool_image->resize(html_entity_decode((string)$result['image'], ENT_QUOTES, 'UTF-8'), $setting['width'], $setting['height']),
					'image_mobile' => $this->model_tool_image->resize(html_entity_decode((string)$result['image_mobile'], ENT_QUOTES, 'UTF-8'), 1080, 1080)
				];
				   
				    
				} 



				
			}
		}

		if ($data['banners']) {
			$data['module'] = $module++;

			if (!$this->config->get('step_slider')) {
				$data['slider_assets'] = true;
				$this->config->set('step_slider', true);
			}

			$data['effect'] = $setting['effect'];
			$data['controls'] = $setting['controls'];
			$data['indicators'] = $setting['indicators'];
			$data['items'] = $setting['items'];
			$data['interval'] = $setting['interval'];
			$data['width'] = $setting['width'];
			$data['height'] = $setting['height'];
			$data['view_all'] = $this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language'));

			return $this->load->view('extension/opencart/module/brands', $data);
		} else {
			return '';
		}
	}
}
