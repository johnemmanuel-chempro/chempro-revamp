<?php
namespace Opencart\Catalog\Controller\Information;

class Catalogue extends \Opencart\System\Engine\Controller {

	public function index(): void {
		
		
		$this->load->language('information/catalogue');

		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->setDescription($this->language->get('meta_description'));

		// Breadcrumbs
		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('information/catalogue')
		];

		$data['heading_title'] = $this->language->get('heading_title');
		$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));
		// Layout
		$data['column_left']    = $this->load->controller('common/column_left');
		$data['column_right']   = $this->load->controller('common/column_right');
		$data['content_top']    = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer']         = $this->load->controller('common/footer');
		$data['header']         = $this->load->controller('common/header');

		$this->load->model('setting/setting');
		$catalogue_pdf = $this->model_setting_setting->getSetting('catalogue');

		// Original PDF
		$source = DIR_STORAGE . 'upload/' . $catalogue_pdf['catalogue_pdf'];

		// Cached PDF path
		$cache_dir  = DIR_CACHE . 'pdf/';
		$cache_file = $cache_dir . md5($catalogue_pdf['catalogue_pdf']) . '.pdf';
		
		$now = (new \DateTime('now'))->getTimestamp();

		$start = (new \DateTime($catalogue_pdf['catalogue_start_date']))->getTimestamp();
		$end   = (new \DateTime($catalogue_pdf['catalogue_end_date']))->getTimestamp();



		// 1️⃣ Check if cache exists
		if (!is_file($cache_file)) {

			// 2️⃣ Create cache folder if missing
			if (!is_dir($cache_dir)) {
				mkdir($cache_dir, 0755, true);
			}

			// 3️⃣ Create cached PDF
			if (is_file($source)) {
				copy($source, $cache_file);
			}
		}


		$is_in_range = ($now >= $start && $now <= $end);

		if($is_in_range){
			$data['catalogue_html'] = $this->url->link('information/catalogue.getCachedPdf', 'file=' . basename($catalogue_pdf['catalogue_pdf']));
		}

		$this->response->setOutput($this->load->view('information/catalogue', $data));
	}

	/**
	 * Fetch remote HTML safely
	 */
	private function fetchRemoteHtml(string $url): string {
		if (!filter_var($url, FILTER_VALIDATE_URL)) {
			return '';
		}

		$curl = curl_init($url);

		curl_setopt_array($curl, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_TIMEOUT        => 5,
			CURLOPT_CONNECTTIMEOUT => 3,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_USERAGENT      => 'OpenCart 4 Catalogue Loader'
		]);

		$response = curl_exec($curl);
		$status   = curl_getinfo($curl, CURLINFO_HTTP_CODE);

		curl_close($curl);

		if ($status !== 200 || $response === false) {
			return '';
		}

		return $response;
	}


	public function getProductByID(): void {
        $json = [];

        $product_id = (int)($this->request->get['product_id'] ?? 0);
		$saved_price = 0;

        if (!$product_id) {
            $json['error'] = 'Invalid product ID';
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }

        $this->load->model('catalog/product');
        $this->load->model('tool/image');
		

        $product = $this->model_catalog_product->getProduct($product_id);
		
		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			$price = $this->currency->format($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
		} else {
			$price = false;
		}

		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			$retail_price = $this->currency->format($this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
		} else {
			$retail_price = false;
		}


		if($product['image']){
			$image = $this->model_tool_image->resize($product['image'], $this->config->get('config_image_popup_width'), $this->config->get('config_image_popup_height'));
		} else {
			$image = $this->model_tool_image->resize('placeholder.png', $this->config->get('config_image_popup_width'), $this->config->get('config_image_popup_height'));
		}

		if (!empty($product['special'])) {
			$price_with_tax   = $this->tax->calculate($product['special'], $product['tax_class_id'], $this->config->get('config_tax'));
			$retail_with_tax  = $this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));
			$saved_price = $retail_with_tax - $price_with_tax;
		} else {
			$price_with_tax   = $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax'));
			$retail_with_tax  = $this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));

			$saved_price = $retail_with_tax - $price_with_tax;
		}

		$product_related = $this->model_catalog_product->getRelated($product_id);

		$product_related_data = [];
		foreach ($product_related as $related) {
			$product_related_data[] = [
				'product_id'  => $related['product_id'],
				'name'        => $related['name'],
				'image'       => $this->model_tool_image->resize($related['image'], $this->config->get('config_image_popup_width'), $this->config->get('config_image_popup_height')),
				'minimum'     => $related['minimum'] > 0 ? $related['minimum'] : 1,
				'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $related['product_id'])
			];
		}

        if (!$product) {
            $json['error'] = 'Product not found';
        } else {
            $json = [
                'product_id'  => $product['product_id'],
                'name'        => $product['name'],
                'price'       => $this->currency->format($price_with_tax, $this->config->get('config_currency')),
                'description' => html_entity_decode($product['description'], ENT_QUOTES, 'UTF-8'),
                'image'       => $image,
				'saved_price' => $this->currency->format($saved_price, $this->config->get('config_currency')),
				'retail_price' => $retail_price,
				'related'     => $product_related_data,
                'model'       => $product['model'],
                'sku'         => $product['sku'],
                'quantity'    => $product['quantity'],
				'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product['product_id'])
			
            ];
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

	public function getCachedPdf(): void {
		$file = basename($this->request->get['file'] ?? '');

		if (empty($file)) {
			http_response_code(400);
			exit;
		}

		$source = DIR_STORAGE . 'upload/' . $file;

		if (!is_file($source)) {
			http_response_code(404);
			exit;
		}

		$filesize = filesize($source);

		// clear output buffers 
		while (ob_get_level()) {
			ob_end_clean();
		}

		// headers parameters for the pdf file
		header('Content-Type: application/pdf');
		header('Content-Disposition: inline; filename="' . $file . '"');
		header('Content-Length: ' . $filesize);
		header('Accept-Ranges: bytes');
		header('Cache-Control: public, max-age=86400');

		readfile($source);
		exit;
	}	
}
