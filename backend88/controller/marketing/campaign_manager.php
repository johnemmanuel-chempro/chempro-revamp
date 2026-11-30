<?php
namespace Opencart\Admin\Controller\Marketing;
/**
 * Single campaign editor (no list).
 *
 * @package Opencart\Admin\Controller\Marketing
 */
class CampaignManager extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->model('marketing/campaign_manager');

		$first_id = $this->model_marketing_campaign_manager->getFirstCampaignId();

		if ($first_id) {
			$this->response->redirect($this->url->link('marketing/campaign_manager.form', 'user_token=' . $this->session->data['user_token'] . '&campaign_id=' . $first_id));
		} else {
			$this->response->redirect($this->url->link('marketing/campaign_manager.form', 'user_token=' . $this->session->data['user_token']));
		}
	}

	public function form(): void {
		$this->load->language('marketing/campaign_manager');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->document->addScript('view/javascript/ckeditor/ckeditor.js');
		$this->document->addScript('view/javascript/ckeditor/adapters/jquery.js');

		$this->load->model('marketing/campaign_manager');

		$req_id = isset($this->request->get['campaign_id']) ? (int)$this->request->get['campaign_id'] : 0;

		if ($req_id === 0) {
			$existing_id = $this->model_marketing_campaign_manager->getFirstCampaignId();

			if ($existing_id) {
				$this->response->redirect($this->url->link('marketing/campaign_manager.form', 'user_token=' . $this->session->data['user_token'] . '&campaign_id=' . $existing_id));

				return;
			}
		}

		$data['text_form'] = $req_id ? $this->language->get('text_edit') : $this->language->get('text_add');

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('marketing/campaign_manager', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('marketing/campaign_manager.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token']);

		if ($req_id) {
			$campaign_info = $this->model_marketing_campaign_manager->getCampaign($req_id);
		} else {
			$campaign_info = [];
		}

		if (!empty($campaign_info)) {
			$data['campaign_id'] = (int)$campaign_info['campaign_id'];
		} else {
			$data['campaign_id'] = 0;
		}

		if (!empty($campaign_info)) {
			$data['title'] = $campaign_info['title'];
		} else {
			$data['title'] = '';
		}

		if (!empty($campaign_info)) {
			$data['menu_name'] = (string)($campaign_info['menu_name'] ?? '');
		} else {
			$data['menu_name'] = '';
		}

		if (!empty($campaign_info)) {
			$data['description'] = $campaign_info['description'];
		} else {
			$data['description'] = '';
		}

		if (!empty($campaign_info) && !empty($campaign_info['date_start']) && $campaign_info['date_start'] != '0000-00-00') {
			$data['date_start'] = $campaign_info['date_start'];
		} else {
			$data['date_start'] = '';
		}

		if (!empty($campaign_info) && !empty($campaign_info['date_end']) && $campaign_info['date_end'] != '0000-00-00') {
			$data['date_end'] = $campaign_info['date_end'];
		} else {
			$data['date_end'] = '';
		}

		if (!empty($campaign_info)) {
			$data['status'] = (bool)$campaign_info['status'];
		} else {
			$data['status'] = true;
		}

		if (!empty($campaign_info)) {
			$data['landing_banner_web'] = $campaign_info['landing_banner_web'] ?? '';
		} else {
			$data['landing_banner_web'] = '';
		}

		if (!empty($campaign_info)) {
			$data['landing_banner_mobile'] = $campaign_info['landing_banner_mobile'] ?? '';
		} else {
			$data['landing_banner_mobile'] = '';
		}

		$this->load->model('tool/image');

		$img_w = (int)$this->config->get('config_image_default_width');
		$img_h = (int)$this->config->get('config_image_default_height');

		$data['placeholder'] = $this->model_tool_image->resize('no_image.png', $img_w, $img_h);

		$data['landing_banner_web_thumb'] = $data['placeholder'];

		if (!empty($data['landing_banner_web']) && is_file(DIR_IMAGE . html_entity_decode($data['landing_banner_web'], ENT_QUOTES, 'UTF-8'))) {
			$data['landing_banner_web_thumb'] = $this->model_tool_image->resize(html_entity_decode($data['landing_banner_web'], ENT_QUOTES, 'UTF-8'), $img_w, $img_h);
		}

		$data['landing_banner_mobile_thumb'] = $data['placeholder'];

		if (!empty($data['landing_banner_mobile']) && is_file(DIR_IMAGE . html_entity_decode($data['landing_banner_mobile'], ENT_QUOTES, 'UTF-8'))) {
			$data['landing_banner_mobile_thumb'] = $this->model_tool_image->resize(html_entity_decode($data['landing_banner_mobile'], ENT_QUOTES, 'UTF-8'), $img_w, $img_h);
		}

		$category_rows = [];

		if (!empty($campaign_info)) {
			$stored = $this->model_marketing_campaign_manager->getCategoryRows((int)$campaign_info['campaign_id']);
		} else {
			$stored = [];
		}

		$this->load->model('catalog/category');

		foreach ($stored as $row) {
			$category_info = $this->model_catalog_category->getCategory($row['category_id']);

			if ($category_info) {
				$category_rows[] = [
					'category_id' => $row['category_id'],
					'sort_order'  => $row['sort_order'],
					'name'        => ($category_info['path'] ? $category_info['path'] . ' &gt; ' : '') . $category_info['name']
				];
			}
		}

		$data['campaign_category_rows'] = $category_rows;

		$manufacturer_rows = [];

		if (!empty($campaign_info)) {
			$stored_m = $this->model_marketing_campaign_manager->getManufacturerRows((int)$campaign_info['campaign_id']);
		} else {
			$stored_m = [];
		}

		$this->load->model('catalog/manufacturer');

		foreach ($stored_m as $row) {
			$manufacturer_info = $this->model_catalog_manufacturer->getManufacturer($row['manufacturer_id']);

			if ($manufacturer_info) {
				$manufacturer_rows[] = [
					'manufacturer_id' => $row['manufacturer_id'],
					'sort_order'      => $row['sort_order'],
					'name'            => $manufacturer_info['name']
				];
			}
		}

		$data['campaign_manufacturer_rows'] = $manufacturer_rows;

		$this->load->language('default');

		$ckeditor_lang = (string)$this->language->get('ckeditor');

		$data['ckeditor'] = ($ckeditor_lang !== '' && $ckeditor_lang !== 'ckeditor') ? $ckeditor_lang : 'en';

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('marketing/campaign_manager_form', $data));
	}

	public function save(): void {
		$this->load->language('marketing/campaign_manager');

		$json = [];

		if (!$this->user->hasPermission('modify', 'marketing/marketing')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$post_info = $this->request->post;

		if (!isset($post_info['title']) || !oc_validate_length(trim((string)$post_info['title']), 1, 255)) {
			$json['error']['title'] = $this->language->get('error_title');
		}

		$menu_name = trim(strip_tags((string)($post_info['menu_name'] ?? '')));

		if ($menu_name !== '' && !oc_validate_length($menu_name, 1, 128)) {
			$json['error']['menu_name'] = $this->language->get('error_menu_name');
		}

		$post_info['menu_name'] = $menu_name;

		$category_rows = [];

		if (!empty($post_info['campaign_category_row']) && is_array($post_info['campaign_category_row'])) {
			foreach ($post_info['campaign_category_row'] as $row) {
				if (!empty($row['category_id'])) {
					$category_rows[] = [
						'category_id' => (int)$row['category_id'],
						'sort_order'  => (int)($row['sort_order'] ?? 0)
					];
				}
			}
		}

		$post_info['campaign_category_row'] = $category_rows;

		$manufacturer_rows = [];

		if (!empty($post_info['campaign_manufacturer_row']) && is_array($post_info['campaign_manufacturer_row'])) {
			foreach ($post_info['campaign_manufacturer_row'] as $row) {
				if (!empty($row['manufacturer_id'])) {
					$manufacturer_rows[] = [
						'manufacturer_id' => (int)$row['manufacturer_id'],
						'sort_order'      => (int)($row['sort_order'] ?? 0)
					];
				}
			}
		}

		$post_info['campaign_manufacturer_row'] = $manufacturer_rows;

		if (!isset($post_info['status'])) {
			$post_info['status'] = 0;
		}

		if (!$json) {
			$this->load->model('marketing/campaign_manager');

			$campaign_id = (int)($post_info['campaign_id'] ?? 0);

			if (!$campaign_id) {
				$existing_id = $this->model_marketing_campaign_manager->getFirstCampaignId();

				if ($existing_id) {
					$this->model_marketing_campaign_manager->editCampaign($existing_id, $post_info);
					$json['campaign_id'] = $existing_id;
				} else {
					$json['campaign_id'] = $this->model_marketing_campaign_manager->addCampaign($post_info);
				}
			} else {
				$this->model_marketing_campaign_manager->editCampaign($campaign_id, $post_info);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
