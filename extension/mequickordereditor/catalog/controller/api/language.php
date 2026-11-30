<?php
namespace Opencart\Catalog\Controller\Extension\Mequickordereditor\Api;
use \Opencart\System\Helper as Helper;
class Language extends \Opencart\System\Engine\Controller {
	
	public function index() {
		$this->load->language('extension/me_quick_order');

		$json = array();

		if (!isset($this->session->data['api_id'])) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$this->load->model('localisation/language');

			$language_info = $this->model_localisation_language->getLanguage($this->request->post['language']);

			if ($language_info) {
				$this->session->data['language'] = $language_info['code'];

				$json['success'] = $this->language->get('text_language_success');
			} else {
				$json['error'] = $this->language->get('error_language');
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
