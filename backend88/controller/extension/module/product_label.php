<?php
	namespace Opencart\Admin\Controller\Extension\Module;
	class ProductLabel extends \Opencart\System\Engine\Controller {
		public function index(): void {

			$this->load->language('extension/module/product_label');

			$this->document->setTitle($this->language->get('heading_title'));

			$url = '';

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}

			$data['breadcrumbs'] = [];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
			];

			$data['breadcrumbs'][] = [
				'text' => $this->language->get('heading_title'),
				'href' => $this->url->link('extension/module/product_label', 'user_token=' . $this->session->data['user_token'] . $url)
			];

			$data['add'] = $this->url->link('extension/module/product_label.form', 'user_token=' . $this->session->data['user_token'] . $url);
			$data['delete'] = $this->url->link('extension/module/product_label.delete', 'user_token=' . $this->session->data['user_token']);

			$data['list'] = $this->getList();

			$data['user_token'] = $this->session->data['user_token'];

			$data['header'] = $this->load->controller('common/header');
			$data['column_left'] = $this->load->controller('common/column_left');
			$data['footer'] = $this->load->controller('common/footer');

			$this->response->setOutput($this->load->view('extension/module/product_label/product_label', $data));
		}

		public function list(): void {
			$this->load->language('extension/module/product_label');
	
			$this->response->setOutput($this->getList());
		}
	
		/**
		 * Get List
		 *
		 * @return string
		 */
		public function getList(): string {
		
			if (isset($this->request->get['sort'])) {
				$sort = (string)$this->request->get['sort'];
			} else {
				$sort = 'label_name';
			}
	
			if (isset($this->request->get['order'])) {
				$order = (string)$this->request->get['order'];
			} else {
				$order = 'ASC';
			}
	
			if (isset($this->request->get['page'])) {
				$page = (int)$this->request->get['page'];
			} else {
				$page = 1;
			}
	
			$url = '';
	
			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}
	
			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}
	
			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}
	
			$data['action'] = $this->url->link('extension/module/product_label.list', 'user_token=' . $this->session->data['user_token'] . $url);
	
			// Product Labels
			$data['product_labels'] = [];
	
			$filter_data = [
				'sort'  => $sort,
				'order' => $order,
				'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
				'limit' => $this->config->get('config_pagination_admin')
			];

			$this->load->model('extension/module/product_label');

			$results = $this->model_extension_module_product_label->getProductLabels($filter_data);

			foreach ($results as $result) {
				$data['product_labels'][] = [
					'label_id' => $result['label_id'],
					'label_name' => $result['label_name'],
					'color_hex' => $result['color_hex'],
					'sort' => $result['sort'],
					'status' => $result['status'] ? $this->language->get('text_enabled') : $this->language->get('text_disabled'),
					'date_added' => $result['date_added'],
					'date_start' => $result['date_start'],
					'date_end' => $result['date_end'],
					'edit' => $this->url->link('extension/module/product_label.form', 'user_token=' . $this->session->data['user_token'] . '&product_label_id=' . $result['label_id'] . $url)
				];
			}

			$url = '';

			if ($order == 'ASC') {
				$url .= '&order=DESC';
			} else {
				$url .= '&order=ASC';
			}


			$data['sort_name'] = $this->url->link('extension/module/product_label.list', 'user_token=' . $this->session->data['user_token'] . '&sort=label_name' . $url);
			$data['sort_color'] = $this->url->link('extension/module/product_label.list', 'user_token=' . $this->session->data['user_token'] . '&sort=color_hex' . $url);
			$data['sort_date_start'] = $this->url->link('extension/module/product_label.list', 'user_token=' . $this->session->data['user_token'] . '&sort=date_start' . $url);
			$data['sort_date_end'] = $this->url->link('extension/module/product_label.list', 'user_token=' . $this->session->data['user_token'] . '&sort=date_end' . $url);
			$data['sort_status'] = $this->url->link('extension/module/product_label.list', 'user_token=' . $this->session->data['user_token'] . '&sort=status' . $url);
			

			$url = '';

			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}

			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}

			$product_label_total = $this->model_extension_module_product_label->getTotalProductLabels();

			$data['pagination'] = $this->load->controller('common/pagination', [
				'total' => $product_label_total,
				'page'  => $page,
				'limit' => $this->config->get('config_pagination_admin'),
				'url'   => $this->url->link('extension/module/product_label.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
			]);
	
			$data['results'] = sprintf($this->language->get('text_pagination'), ($product_label_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($product_label_total - $this->config->get('config_pagination_admin'))) ? $product_label_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $product_label_total, ceil($product_label_total / $this->config->get('config_pagination_admin')));
	
			$data['sort'] = $sort;
			$data['order'] = $order;

			return $this->load->view('extension/module/product_label/product_label_list', $data);
		}

		public function form(): void {
			$this->load->language('extension/module/product_label');
	
			$this->document->setTitle($this->language->get('heading_title'));
	
			$data['text_form'] = !isset($this->request->get['product_label_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');
	
			$url = '';
	
			if (isset($this->request->get['page'])) {
				$url .= '&page=' . $this->request->get['page'];
			}
	
			if (isset($this->request->get['sort'])) {
				$url .= '&sort=' . $this->request->get['sort'];
			}
	
			if (isset($this->request->get['order'])) {
				$url .= '&order=' . $this->request->get['order'];
			}
	
			$data['breadcrumbs'] = [];
	
			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
			];
	
			$data['breadcrumbs'][] = [
				'text' => $this->language->get('heading_title'),
				'href' => $this->url->link('extension/module/product_label', 'user_token=' . $this->session->data['user_token'] . $url)
			];
	
			$data['save'] = $this->url->link('extension/module/product_label.save', 'user_token=' . $this->session->data['user_token']);
			$data['back'] = $this->url->link('extension/module/product_label', 'user_token=' . $this->session->data['user_token'] . $url);
	
			if (isset($this->request->get['product_label_id'])) {
				$this->load->model('extension/module/product_label');
	
				$product_label_info = $this->model_extension_module_product_label->getProductLabel($this->request->get['product_label_id']);
			}
	
			if (!empty($product_label_info)) {
				$data['product_label_id'] = $product_label_info['label_id'];
			} else {
				$data['product_label_id'] = 0;
			}
	
			if (!empty($product_label_info)) {
				$data['label_name'] = $product_label_info['label_name'];
			} else {
				$data['label_name'] = '';
			}

			if (!empty($product_label_info)) {
				$data['color_hex'] = $product_label_info['color_hex'];
			} else {
				$data['color_hex'] = '#28a745';
			}

			if (!empty($product_label_info['text_color'])) {
				$data['text_color'] = $product_label_info['text_color'];
			} else {
				$data['text_color'] = '#ffffff';
			}

			if (!empty($product_label_info['label_position']) && $product_label_info['label_position'] === 'bottom') {
				$data['label_position'] = 'bottom';
			} else {
				$data['label_position'] = 'top_right';
			}
	
			// Product
			if (!empty($product_label_info)) {
				$products = $this->model_extension_module_product_label->getProductLabelProducts($product_label_info['label_id']);
			} else {
				$products = [];
			}
	
			$this->load->model('catalog/product');
	
			$data['product_label_products'] = [];
	
			foreach ($products as $product_id) {
				$product_info = $this->model_catalog_product->getProduct($product_id);
	
				if ($product_info) {
					$data['product_label_products'][] = [
						'product_id' => $product_info['product_id'],
						'name'       => $product_info['name']
					];
				}
			}
	
			// Category
			if (!empty($product_label_info)) {
				$categories = $this->model_extension_module_product_label->getProductLabelCategories($product_label_info['label_id']);
			} else {
				$categories = [];
			}
	
			$this->load->model('catalog/category');
	
			$data['product_label_categories'] = [];
	
			foreach ($categories as $category_id) {
				$category_info = $this->model_catalog_category->getCategory($category_id);
	
				if ($category_info) {
					$data['product_label_categories'][] = [
						'category_id' => $category_info['category_id'],
						'name'        => ($category_info['path'] ? $category_info['path'] . ' &gt; ' : '') . $category_info['name']
					];
				}
			}

			// Product
			if (!empty($product_label_info)) {
				$product_exclude = $this->model_extension_module_product_label->getProductLabelProductsExclude($product_label_info['label_id']);
			} else {
				$product_exclude = [];
			}
	
			$this->load->model('catalog/product');
	
			$data['label_products_exclude'] = [];
	
			foreach ($product_exclude as $exclude_product_id) {
				$product_exclude_info = $this->model_catalog_product->getProduct($exclude_product_id);
	
				if ($product_exclude_info) {
					$data['label_products_exclude'][] = [
						'product_id' => $product_exclude_info['product_id'],
						'name'       => $product_exclude_info['name']
					];
				}
			}
			
	
			if (!empty($product_label_info)) {
				$data['date_start'] = ($product_label_info['date_start'] != '0000-00-00' ? $product_label_info['date_start'] : '');
			} else {
				$data['date_start'] = '0000-00-00';
			}
	
			if (!empty($product_label_info)) {
				$data['date_end'] = ($product_label_info['date_end'] != '0000-00-00' ? $product_label_info['date_end'] : '');
			} else {
				$data['date_end'] = '0000-00-00';
			}
			
			if (!empty($product_label_info)) {
				$data['free_ship'] = $product_label_info['free_ship'];
			} else {
				$data['free_ship'] = 0;
			}


			if (!empty($product_label_info)) {
				$data['special'] = $product_label_info['special'];
			} else {
				$data['special'] = 0;
			}

			if (!empty($product_label_info)) {
				$data['out_of_stock'] = $product_label_info['out_of_stock'];
			} else {
				$data['out_of_stock'] = 0;
			}

			if (!empty($product_label_info)) {
				$data['dangerous_good'] = $product_label_info['dangerous_good'];
			} else {
				$data['dangerous_good'] = 0;
			}

			if (!empty($product_label_info)) {
				$data['practitioner'] = $product_label_info['practitioner'];
			} else {
				$data['practitioner'] = 0;
			}

			if (!empty($product_label_info)) {
				$data['compounding'] = $product_label_info['compounding'];
			} else {
				$data['compounding'] = 0;
			}

			if (!empty($product_label_info)) {
				$data['prescription'] = $product_label_info['prescription'];
			} else {
				$data['prescription'] = 0;
			}
			

			if (!empty($product_label_info)) {
				$data['medcan'] = $product_label_info['medcan'];
			} else {
				$data['medcan'] = 0;
			}

			if (!empty($product_label_info)) {
				$data['fridgeline'] = $product_label_info['fridgeline'];
			} else {
				$data['fridgeline'] = 0;
			}

			if (!empty($product_label_info)) {
				$data['animal_prescription'] = $product_label_info['animal_prescription'];
			} else {
				$data['animal_prescription'] = 0;
			}

			if (!empty($product_label_info)) {
				$data['sort'] = $product_label_info['sort'];
			} else {
				$data['sort'] = 0;
			}
			
			if (!empty($product_label_info)) {
				$data['status'] = $product_label_info['status'];
			} else {
				$data['status'] = true;
			}
	
	
			$data['user_token'] = $this->session->data['user_token'];
	
			$data['header'] = $this->load->controller('common/header');
			$data['column_left'] = $this->load->controller('common/column_left');
			$data['footer'] = $this->load->controller('common/footer');
	
			$this->response->setOutput($this->load->view('extension/module/product_label/product_label_form', $data));
		}


		public function save(): void {
			$this->load->language('extension/module/product_label');

			$json = [];

			if (!$this->user->hasPermission('modify', 'extension/module/product_label')) {
				$json['error']['warning'] = $this->language->get('error_permission');
			}

			$required = [
				'product_label_id'  => 0,
				'label_name'       => '',
				'color_hex'  => '',
				'text_color' => '#ffffff',
				'label_position' => 'top_right',
				'date_start' => '',
				'date_end'   => '',
				'free_ship'  => 0,
				'special'    => 0,
				'out_of_stock' => 0,
				'dangerous_good' => 0,
				'practitioner' => 0,
				'compounding' => 0,
				'prescription' => 0,
				'medcan' => 0,
				'fridgeline' => 0,
				'animal_prescription' => 0,
				'sort' => 0,
				'status' => 0
			];

			$post_info = $this->request->post + $required;

			if (!oc_validate_length($post_info['label_name'], 3, 128)) {
				$json['error']['name'] = $this->language->get('error_name');
			}

			$this->load->model('extension/module/product_label');

			$product_label_info = $this->model_extension_module_product_label->getProductLabelByName($post_info['label_name']);

			if ($product_label_info && (!$post_info['product_label_id'] || ($product_label_info['label_id'] != (int)$post_info['product_label_id']))) {
				$json['error']['name'] = $this->language->get('error_exists');
			}

			if (!$json) {
				if (!$post_info['product_label_id']) {
					$json['product_label_id'] = $this->model_extension_module_product_label->addProductLabel($post_info);
				} else {
					$this->model_extension_module_product_label->editProductLabel($post_info['product_label_id'], $post_info);
				}

				$json['success'] = $this->language->get('text_success');
			}

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));
		}

		public function delete(): void {
			$this->load->language('extension/module/product_label');
	
			$json = [];
	
			if (isset($this->request->post['selected'])) {
				$selected = (array)$this->request->post['selected'];
			} else {
				$selected = [];
			}
	
			if (!$this->user->hasPermission('modify', 'extension/module/product_label')) {
				$json['error']['warning'] = $this->language->get('error_permission');
			}
	
			if (!$json) {
				$this->load->model('extension/module/product_label');
	
				foreach ($selected as $label_id) {
					$this->model_extension_module_product_label->deleteProductLabel($label_id);
				}
	
				$json['success'] = $this->language->get('text_success');
			}
	
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));
		}

	}
?>
