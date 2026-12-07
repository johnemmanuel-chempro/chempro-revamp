<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Home
 *
 * Can be called from $this->load->controller('common/home');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Home extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$description = $this->config->get('config_description');
		$language_id = $this->config->get('config_language_id');
		$this->document->addLink($this->config->get('config_url'), 'canonical');
    
		if (isset($description[$language_id])) {
			$this->document->setTitle($description[$language_id]['meta_title']);
			$this->document->setDescription($description[$language_id]['meta_description']);
			$this->document->setKeywords($description[$language_id]['meta_keyword']);

  // SEO Package - seo meta (overwrites the previously defined)
  if ($this->config->get('mlseo_enabled')) {
    $seo_meta = $this->config->get('mlseo_store');
    $seo_verif = isset($seo_meta[$this->config->get('config_store_id')]) ? $seo_meta[$this->config->get('config_store_id')] : [];
    
    if (!empty($seo_verif['google'])) {
      $this->document->addSeoMeta(html_entity_decode($seo_verif['google'], ENT_QUOTES, 'UTF-8'));
    }
    
    if (!empty($seo_verif['bing'])) {
      $this->document->addSeoMeta(html_entity_decode($seo_verif['bing'], ENT_QUOTES, 'UTF-8'));
    }
    
    if (!empty($seo_verif['yandex'])) {
      $this->document->addSeoMeta(html_entity_decode($seo_verif['yandex'], ENT_QUOTES, 'UTF-8'));
    }
    
    if (isset($seo_meta[$this->config->get('config_store_id').$this->config->get('config_language_id')])) {
      $seo_meta = $seo_meta[$this->config->get('config_store_id').$this->config->get('config_language_id')];
    }
    
    if (!empty($seo_meta['seo_title'])) {
      ${'this'}->document->setTitle($seo_meta['seo_title']);
    } else if ($this->config->get('config_meta_title')) {
      ${'this'}->document->setTitle($this->config->get('config_meta_title'));
    } else {
      ${'this'}->document->setTitle($this->config->get('config_title'));
    }
    
    if (!empty($seo_meta['description'])) {
      ${'this'}->document->setDescription($seo_meta['description']);
    } else {
      ${'this'}->document->setDescription($this->config->get('config_meta_description'));
    }
    
    if (!empty($seo_meta['keywords'])) {
      ${'this'}->document->setKeywords($seo_meta['keywords']);
    }
    
    if (version_compare(VERSION, '2', '>=')) {
      if (!empty($seo_meta['title'])) {
        $data['heading_title'] = $data['seo_h1'] = $seo_meta['title'];
      } else if ($this->config->get('config_meta_title')) {
        $data['heading_title'] = $data['seo_h1'] = $this->config->get('config_meta_title');
      } else {
        $data['heading_title'] = $data['seo_h1'] = $this->config->get('config_title');
      }
      $data['heading_title'] = $data['seo_h1'] = !empty($seo_meta['title']) ? $seo_meta['title'] : $this->config->get('config_title');
      $data['seo_h2'] = !empty($seo_meta['h2']) ? $seo_meta['h2'] : '';
      $data['seo_h3'] = !empty($seo_meta['h3']) ? $seo_meta['h3'] : '';
    }
  }
  // end - seo meta
      
		}
		$data['articles'] = [];
		$this->load->model('catalog/blogs');
		$articles = $this->model_catalog_blogs->getAllArticles();
		if ($articles) {
			$data['articles'] = $articles;
		}

		$data['vet_script_link'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language').'&path=71_459');
		$data['compounding_link'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language').'&path=71_548');
		$this->load->model('catalog/category');
		$data['smoking_link'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->model_catalog_category->getSmokingCessationCategoryId());
		$data['restricted_link'] = $this->url->link('product/category', 'language=' . $this->config->get('config_language').'&path=549');
		$data['huge_discount_link'] = $this->url->link('information/huge_discount', 'language=' . $this->config->get('config_language'));
		$data['prescription_link'] = $this->url->link('information/prescription', 'language=' . $this->config->get('config_language'));
    $data['catalogue_image'] = 'image/catalog/home/catalogue_book.png';
		$data['catalogue'] = $this->url->link('information/catalogue', 'language=' . $this->config->get('config_language'));
		$data['huge_discount_link'] = $this->url->link('product/special', 'language=' . $this->config->get('config_language'));

		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');
		// $data['homepage_popup'] = $this->load->controller('common/homepage_popup');


    //content top
    $data['content_top'] = $this->load->controller('common/content_top');
    $data['content_bottom'] = $this->load->controller('common/content_bottom');


    $data['services'] = [
      [
        'image' => 'image/catalog/home/services_resources/price_match.png',
        'title' => 'Price Match Guarantee',
        'description' => 'Found a lower price? Check our price match policy and how to request a match.',
        'link' => [
          'text' => 'Explore price match',
          'href' => $this->url->link('information/price_match', 'language=' . $this->config->get('config_language')),
        ]
      ],

      [
        'image' => 'image/catalog/home/services_resources/rewards.png',
        'title' => 'Chempro Rewards',
        'description' => 'Discover the Chempro Rewards program and find out how to join.',
        'link' => [
          'text' => 'Explore Rewards',
          'href' => $this->url->link('information/price_match', 'language=' . $this->config->get('config_language')),
        ]
      ],

      [
        'image' => 'image/catalog/home/services_resources/exclusive_price.png',
        'title' => 'Exclusive Online Price',
        'description' => 'Please note: Chempro Online prices may differ from Chempro Chemists store prices. Prices may vary from store to store.',
        'link' => [
          'text' => 'View Offers',
          'href' => $this->url->link('information/price_match', 'language=' . $this->config->get('config_language')),
        ]
      ],

      [
        'image' => 'image/catalog/home/services_resources/find_store.png',
        'title' => 'Find your nearest Chempro',
        'description' => 'Opening hours, directions and services.',
        'link' => [
          'text' => 'Find a store',
          'href' => $this->url->link('information/price_match', 'language=' . $this->config->get('config_language')),
        ]
      ],


    ];

    $data['home_background'] = 'image/catalog/home/home_background.png';

    //bootstrap css
		$this->response->setOutput($this->load->view('common/home', $data));
	}
}
