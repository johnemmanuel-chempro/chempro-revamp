<?php
namespace Opencart\Catalog\Controller\Extension\Opencart\Module;

class Faq extends \Opencart\System\Engine\Controller {

	public function index(array $setting): string {
		if (empty($setting['status'])) {
			return '';
		}

		$data['module_title'] = $setting['module_title'] ?? '';
		$data['faqs'] = $setting['faqs'] ?? [];
        
        foreach ($data['faqs'] as &$faq) {
            foreach ($faq['items'] as &$item) {
                $item['answer'] = html_entity_decode($item['answer'], ENT_QUOTES, 'UTF-8');
            }
            unset($item);
        }
        unset($faq);

		if (!$data['faqs']) {
			return '';
		}

        // Sort main categories by sort_order
        usort($data['faqs'], function ($a, $b) {
            return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
        });

        // Sort items by sort_order
        foreach ($data['faqs'] as &$main) {
            if (!empty($main['items']) && is_array($main['items'])) {
                usort($main['items'], function ($a, $b) {
                    return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
                });
            }
        }
        unset($main); 


		return $this->load->view('extension/opencart/module/faq', $data);
	}
}
