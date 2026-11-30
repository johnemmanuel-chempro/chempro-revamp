<?php
namespace Opencart\Catalog\Controller\Information;

class Campaign extends \Opencart\System\Engine\Controller {
	private function languageParam(): string {
		return 'language=' . $this->config->get('config_language');
	}

	public function index(): void {
		$this->load->language('information/campaign');
		$this->load->model('information/campaign');

		$lang = $this->languageParam();
		$campaign = $this->model_information_campaign->getTheActiveCampaign();

		if (!$campaign) {
			$this->document->setTitle($this->language->get('heading_title'));
			$this->document->setDescription($this->language->get('meta_description'));

			$data['breadcrumbs'] = [
				[
					'text' => $this->language->get('text_home'),
					'href' => $this->url->link('common/home', $lang),
				],
				[
					'text' => $this->language->get('heading_title'),
					'href' => $this->url->link('information/campaign', $lang),
				],
			];

			$data['heading_title'] = $this->language->get('heading_title');
			$data['text_launch_eyebrow'] = $this->language->get('text_launch_eyebrow');
			$data['text_launch_line2'] = $this->language->get('text_launch_line2');
			$data['text_launch_line3'] = $this->language->get('text_launch_line3');
			$data['text_launch_alt'] = $this->language->get('text_launch_alt');
			$data['text_empty_detail'] = $this->language->get('text_empty_detail');
			$data['button_home'] = $this->language->get('button_home');
			$data['continue'] = $this->url->link('common/home', $lang);

			$this->load->model('tool/image');

			$banner_web_w = 1920;
			$banner_web_h = 350;
			$banner_mobile_w = 1080;
			$banner_mobile_h = 1080;

			$default_web = 'catalog/banners/campaign_banner.jpg';
			$default_mobile = 'catalog/banners/campaign_banner_mobile.jpg';

			$data['banner_web'] = '';
			$data['banner_mobile'] = '';
			$data['image_alt'] = $this->language->get('heading_title');

			if (is_file(DIR_IMAGE . html_entity_decode($default_web, ENT_QUOTES, 'UTF-8'))) {
				$data['banner_web'] = $this->model_tool_image->resize($default_web, $banner_web_w, $banner_web_h);
			}

			if (is_file(DIR_IMAGE . html_entity_decode($default_mobile, ENT_QUOTES, 'UTF-8'))) {
				$data['banner_mobile'] = $this->model_tool_image->resize($default_mobile, $banner_mobile_w, $banner_mobile_h);
			}

			if ($data['banner_mobile'] === '' && $data['banner_web'] !== '') {
				$data['banner_mobile'] = $this->model_tool_image->resize($default_web, $banner_mobile_w, $banner_mobile_h);
			}

			$data['content_top'] = $this->load->controller('common/content_top');
			$data['content_bottom'] = $this->load->controller('common/content_bottom');
			$data['footer'] = $this->load->controller('common/footer');
			$data['header'] = $this->load->controller('common/header');

			$this->response->setOutput($this->load->view('information/campaign_empty', $data));

			return;
		}

		$campaign_id = (int)$campaign['campaign_id'];

		$this->document->setTitle($campaign['title']);
		$plain = trim(strip_tags(html_entity_decode((string)($campaign['description'] ?? ''), ENT_QUOTES, 'UTF-8')));
		$this->document->setDescription(oc_substr($plain, 0, 300));

		$data['breadcrumbs'] = [
			[
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home', $lang),
			],
			[
				'text' => $campaign['title'],
				'href' => $this->url->link('information/campaign', $lang),
			],
		];

		$data['heading_title'] = $campaign['title'];
		$data['image_alt'] = $campaign['title'];
		$data['campaign_description'] = trim(html_entity_decode((string)($campaign['description'] ?? ''), ENT_QUOTES, 'UTF-8'));

		$this->load->model('tool/image');

		$banner_web_w = 1920;
		$banner_web_h = 350;
		$banner_mobile_w = 1080;
		$banner_mobile_h = 1080;

		$data['banner_web'] = '';
		$data['banner_mobile'] = '';
		$web = (string)($campaign['landing_banner_web'] ?? '');
		$mobile = (string)($campaign['landing_banner_mobile'] ?? '');

		if ($web !== '' && is_file(DIR_IMAGE . html_entity_decode($web, ENT_QUOTES, 'UTF-8'))) {
			$data['banner_web'] = $this->model_tool_image->resize($web, $banner_web_w, $banner_web_h);
		}

		if ($mobile !== '' && is_file(DIR_IMAGE . html_entity_decode($mobile, ENT_QUOTES, 'UTF-8'))) {
			$data['banner_mobile'] = $this->model_tool_image->resize($mobile, $banner_mobile_w, $banner_mobile_h);
		}

		if ($data['banner_mobile'] === '' && $web !== '' && is_file(DIR_IMAGE . html_entity_decode($web, ENT_QUOTES, 'UTF-8'))) {
			$data['banner_mobile'] = $this->model_tool_image->resize($web, $banner_mobile_w, $banner_mobile_h);
		}

		$this->load->model('catalog/category');
		$this->load->model('catalog/manufacturer');

		$data['category_links'] = [];

		$thumb_size = 500;

		foreach ($this->model_information_campaign->getCampaignCategories($campaign_id) as $cc) {
			$category_info = $this->model_catalog_category->getCategory($cc['category_id']);

			if (!$category_info) {
				continue;
			}

			$path_query = $this->db->query("SELECT GROUP_CONCAT(`path_id` ORDER BY `level` ASC SEPARATOR '_') AS `path` FROM `" . DB_PREFIX . "category_path` WHERE `category_id` = '" . (int)$cc['category_id'] . "'");
			$path = (string)($path_query->row['path'] ?? $cc['category_id']);

			if (!empty($category_info['image'])) {
				$thumb = $this->model_tool_image->resize(html_entity_decode($category_info['image'], ENT_QUOTES, 'UTF-8'), $thumb_size, $thumb_size);
			} else {
				$thumb = $this->model_tool_image->resize('placeholder.png', $thumb_size, $thumb_size);
			}

			$data['category_links'][] = [
				'name'  => $category_info['name'],
				'href'  => $this->url->link('product/category', $lang . '&path=' . $path),
				'thumb' => $thumb,
			];
		}

		$data['manufacturer_links'] = [];

		foreach ($this->model_information_campaign->getCampaignManufacturers($campaign_id) as $cm) {
			$manufacturer_info = $this->model_catalog_manufacturer->getManufacturer($cm['manufacturer_id']);

			if (!$manufacturer_info) {
				continue;
			}

			if (!empty($manufacturer_info['image'])) {
				$m_thumb = $this->model_tool_image->resize(html_entity_decode($manufacturer_info['image'], ENT_QUOTES, 'UTF-8'), $thumb_size, $thumb_size);
			} else {
				$m_thumb = $this->model_tool_image->resize('placeholder.png', $thumb_size, $thumb_size);
			}

			$data['manufacturer_links'][] = [
				'name'  => $manufacturer_info['name'],
				'href'  => $this->url->link('product/manufacturer.info', $lang . '&manufacturer_id=' . (int)$cm['manufacturer_id']),
				'thumb' => $m_thumb,
			];
		}

		$this->document->addLink($this->url->link('information/campaign', $lang), 'canonical');

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('information/campaign_info', $data));
	}

	/**
	 * Legacy URL: redirect to single campaign page.
	 */
	public function info(): void {
		$this->response->redirect($this->url->link('information/campaign', $this->languageParam(), true));
	}
}
