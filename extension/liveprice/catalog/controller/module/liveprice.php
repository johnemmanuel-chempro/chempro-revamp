<?php
namespace Opencart\Catalog\Controller\Extension\LivePrice\Module;
class LivePrice extends \Opencart\System\Engine\Controller {
	public function index(string $route = '', array &$data = []): void {
		if ($this->config->get('module_liveprice_status')) {
			if (isset($data['header']) && isset($data['footer'])) {
				$this->load->language('extension/liveprice/module/liveprice');

				$data['view'] = 'header';

				$css = $this->load->view('extension/liveprice/module/liveprice', $data);

				$data['header'] = str_replace('</head>', $css . '</head>', $data['header']);

				if (!empty($data['price'])) {
					$data['price'] = '<span id="dc-price-wrapper" class="dc-change-wrapper">' . $data['price'] . '</span>';
				}

				if (!empty($data['special'])) {
					$data['special'] = '<span id="dc-special-wrapper" class="dc-change-wrapper">' . $data['special'] . '</span>';
				}

				if (!empty($data['tax'])) {
					$data['tax'] = '<span id="dc-tax-wrapper" class="dc-change-wrapper">' . $data['tax'] . '</span>';
				}

				if (!empty($data['points'])) {
					$data['points'] = '<span id="dc-points-wrapper" class="dc-change-wrapper">' . $data['points'] . '</span>';
				}

				$data['highlight'] = $this->config->get('module_liveprice_highlight');

				$data['color'] = $this->config->get('module_liveprice_color');

				$data['view'] = 'footer';

				$js = $this->load->view('extension/liveprice/module/liveprice', $data);

				$data['footer'] = $js . $data['footer'];
			}
		}
	}

	public function calculate(): void {
		$json = [];

		if ($this->request->server['REQUEST_METHOD'] == 'POST') {
			if (isset($this->request->post['product_id'])) {
				$this->load->model('catalog/product');

				$product_info = $this->model_catalog_product->getProduct($this->request->post['product_id']);

				if ($product_info) {
					$this->load->language('extension/liveprice/module/liveprice');

					$this->load->model('extension/liveprice/module/liveprice');

					$json = $this->model_extension_liveprice_module_liveprice->calculate($product_info, $this->request->post);
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}