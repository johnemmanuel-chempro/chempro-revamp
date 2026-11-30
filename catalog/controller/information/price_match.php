<?php
namespace Opencart\Catalog\Controller\Information;
/**
 * Class PriceMatch
 *
 * @package Opencart\Catalog\Controller\Information
 */
class PriceMatch extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return ?\Opencart\System\Engine\Action
	 */
	public function index() {

		$this->load->language('information/price_match');

		$this->document->setTitle($this->language->get('heading_title'));
		
		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('information/price_match', 'language=' . $this->config->get('config_language') )
		];

		$data['heading_title'] = $this->language->get('heading_title');

        $this->load->model('tool/image');
        $data['price_match_image'] = $this->model_tool_image->resize('catalog/elements/information-pricematch/price_match_image.webp', 751, 501);

        $data['procedure'] = [
            [
                'title' => '1. Document the lower price',
                'description' => 'Save proof of the lower advertised price. We accept photos, screenshots, or links to the product page.',
                'image' => $this->model_tool_image->resize('catalog/elements/information-pricematch/icon/document.png', 65, 65)
            ],
            [
                'title' => '2. Get in touch with us',
                'description' => 'Contact our team through email, chat, or text and share your proof with us.',
                'image' => $this->model_tool_image->resize('catalog/elements/information-pricematch/icon/contact.png', 65, 65)
            ],
            [
                'title' => '3. Wait for verification',
                'description' => 'Our team will first verify your request. Please allow up to 1 working day for a response.',
                'image' => $this->model_tool_image->resize('catalog/elements/information-pricematch/icon/verification.png', 65, 65)
            ],
            [
                'title' => '4. Enjoy your savings',
                'description' => 'Once approved, we’ll update your order with the matched price.',
                'image' => $this->model_tool_image->resize('catalog/elements/information-pricematch/icon/saving.png', 65, 65)
            ],
            
        ];

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');
		
		$this->response->setOutput($this->load->view('information/price_match', $data));
	}
}
