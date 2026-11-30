<?php
namespace Opencart\Catalog\Controller\Information;
/**
 * Class Information
 *
 * @package Opencart\Catalog\Controller\Information
 */
class Information extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return ?\Opencart\System\Engine\Action
	 */
	public function index(): ?\Opencart\System\Engine\Action {
		$this->load->language('information/information');

		if (isset($this->request->get['information_id'])) {
			$information_id = (int)$this->request->get['information_id'];
		} else {
			$information_id = 0;
		}

		$this->load->model('catalog/information');

		$information_info = $this->model_catalog_information->getInformation($information_id);

		if ($information_info) {
			$this->document->setTitle($information_info['meta_title']);
			$this->document->setDescription($information_info['meta_description']);
			$this->document->setKeywords($information_info['meta_keyword']);

			$data['breadcrumbs'] = [];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
			];

			$data['breadcrumbs'][] = [
				'text' => $information_info['title'],
				'href' => $this->url->link('information/information', 'language=' . $this->config->get('config_language') . '&information_id=' . $information_id)
			];

			// SEO Package - heading title + seo headings + rich snippets + meta robots
			$data['heading_title'] = !empty($information_info['seo_h1']) && $this->config->get('mlseo_enabled') ? $information_info['seo_h1'] : $information_info['title'];
			
			$data['seo_h1'] = !empty($information_info['seo_h1']) ? $information_info['seo_h1'] : '';
			$data['seo_h2'] = !empty($information_info['seo_h2']) ? $information_info['seo_h2'] : '';
			$data['seo_h3'] = !empty($information_info['seo_h3']) ? $information_info['seo_h3'] : '';
			
			$this->load->model('extension/complete_seo/tool/seo_package');
			$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;

			if ($this->config->get('mlseo_opengraph')) {
				$this->document->addSeoMeta($modelToolSeoPackage->rich_snippet('opengraph', 'info', $data));
				
				if ($this->config->get('mlseo_microdata')) {
					$this->document->addSeoMeta($modelToolSeoPackage->rich_snippet('microdata', 'information', $data));
				}
			}
			
			if (!empty($information_info['meta_robots'])) {
				$this->document->addSeoMeta('<meta name="robots" content="'.$information_info['meta_robots'].'"/>'."\n");
			}

			$data['description'] = html_entity_decode($information_info['description'], ENT_QUOTES, 'UTF-8');

			// SEO Package - seo headings in information description
			$seoHeadings = $this->config->get('mlseo_headings');
			
			if ($this->config->get('mlseo_enabled')) {
				$extraTopDesc = $extraBottomDesc = '';
				
				foreach (array('h1', 'h2', 'h3') as $headingType) {
					if (!empty($seoHeadings['information'][$headingType]['pos']) && !empty($information_info['seo_'.$headingType]) && $seoHeadings['information'][$headingType]['pos'] == 'topdesc') {
						$extraTopDesc .= '<'.$headingType.' class="seo_'.$headingType.'"'.(!empty($seoHeadings['information'][$headingType]['css']) ? ' style="'.$seoHeadings['information'][$headingType]['css'].'"' : '').'>'.$information_info['seo_'.$headingType].'</'.$headingType.'>';
					}
					
					if (!empty($seoHeadings['information'][$headingType]['pos']) && !empty($information_info['seo_'.$headingType]) && $seoHeadings['information'][$headingType]['pos'] == 'botdesc') {
						$extraBottomDesc .= '<'.$headingType.' class="seo_'.$headingType.'"'.(!empty($seoHeadings['information'][$headingType]['css']) ? ' style="'.$seoHeadings['information'][$headingType]['css'].'"' : '').'>'.$information_info['seo_'.$headingType].'</'.$headingType.'>';
					}
				}
				
				if ($this->config->get('mlseo_autolink')) {
					$autolinks = $this->db->query("SELECT * FROM " . DB_PREFIX . "url_autolink WHERE language_id = '". (int)$this->config->get('config_language_id') . "'")->rows;
					
					foreach ($autolinks as $autolink) {
						$data['description'] = preg_replace('/<a\b[^>]*>[^<]*<\/a>(*SKIP)(*FAIL)|\b('.$autolink['query'].')\b/u', '<a href="'.$autolink['redirect'].'">$1</a>', $data['description']);
					}
				}
				
				$data['description'] = $extraTopDesc . $data['description'] . $extraBottomDesc;
			}

			$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));

			$data['column_left'] = $this->load->controller('common/column_left');
			$data['column_right'] = $this->load->controller('common/column_right');
			$data['content_top'] = $this->load->controller('common/content_top');
			$data['content_bottom'] = $this->load->controller('common/content_bottom');
			$data['footer'] = $this->load->controller('common/footer');
			$data['header'] = $this->load->controller('common/header');

			if ($information_info['information_id'] == 5) {
				$data['returns_note_icon'] = 'image/catalog/elements/returns_note_icon.svg';
				$data['returns_note'] = $this->load->view('information/returns_note', $data);
			}

			$this->response->setOutput($this->load->view('information/information', $data));
		} else {
			return new \Opencart\System\Engine\Action('error/not_found');
		}

		return null;
	}

	/**
	 * Info
	 *
	 * @return void
	 */
	public function info(): void {
		if (isset($this->request->get['information_id'])) {
			$information_id = (int)$this->request->get['information_id'];
		} else {
			$information_id = 0;
		}

		$this->load->model('catalog/information');

		$information_info = $this->model_catalog_information->getInformation($information_id);

		if ($information_info) {
			$data['title'] = $information_info['title'];
			$data['description'] = html_entity_decode($information_info['description'], ENT_QUOTES, 'UTF-8');

			$this->response->addHeader('X-Robots-Tag: noindex');
			$this->response->setOutput($this->load->view('information/information_info', $data));
		}
	}
}
