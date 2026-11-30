<?php
namespace Opencart\Admin\Controller\Catalog;
/**
 * Class Order
 *
 * @package Opencart\Admin\Controller\Sale
 */
class ProductAccess extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('catalog/product_access');

		if (isset($this->request->get['filter_product'])) {
			$filter_product = $this->request->get['filter_product'];
		} else {
			$filter_product = '';
		}

		if (isset($this->request->get['filter_status'])) {
			$filter_status = $this->request->get['filter_status'];
		} else {
			$filter_status = '';
		}

		if (isset($this->request->get['sort'])) {
			$sort = $this->request->get['sort'];
		} else {
			$sort = "CONCAT(C.firstname, ' ', c.lastname)";
		}

		if (isset($this->request->get['order'])) {
			$order = $this->request->get['order'];
		} else {
			$order = 'ASC';
		}

		if (isset($this->request->get['page'])) {
			$page = $this->request->get['page'];
		} else {
			$page = 1;
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$url = '';

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_product'])) {
			$url .= '&filter_product=' . urlencode(html_entity_decode($this->request->get['filter_product'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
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
			'href' => $this->url->link('catalog/product_access', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['list'] = $this->getList();

		$data['filter_product'] = $filter_product;
		$data['filter_status'] = $filter_status;
		$data['sort'] = $sort;
		$data['order'] = $order;
		$data['page'] = $page;

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/product_access', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('catalog/product_access');

		$this->response->setOutput($this->getList());
	}

	/**
	 * Get List
	 *
	 * @return string
	 */
	public function getList(): string {
		
		if (isset($this->request->get['filter_customer'])) {
			$filter_customer = $this->request->get['filter_customer'];
		} else {
			$filter_customer = '';
		}

		if (isset($this->request->get['filter_email'])) {
			$filter_email = $this->request->get['filter_email'];
		} else {
			$filter_email = '';
		}

		if (isset($this->request->get['filter_product'])) {
			$filter_product = $this->request->get['filter_product'];
		} else {
			$filter_product = '';
		}

		if (isset($this->request->get['filter_status'])) {
			$filter_status = $this->request->get['filter_status'];
		} else {
			$filter_status = '';
		}

		if (isset($this->request->get['sort'])) {
			$sort = $this->request->get['sort'];
		} else {
			$sort = "CONCAT(C.firstname, ' ', c.lastname)";
		}

		if (isset($this->request->get['order'])) {
			$order = $this->request->get['order'];
		} else {
			$order = 'ASC';
		}

		if (isset($this->request->get['page'])) {
			$page = $this->request->get['page'];
		} else {
			$page = 1;
		}

		$url = '';

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_product'])) {
			$url .= '&filter_product=' . urlencode(html_entity_decode($this->request->get['filter_product'], ENT_QUOTES, 'UTF-8'));
		}

		if(isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}


		$data['action'] = $this->url->link('sale/order.list', 'user_token=' . $this->session->data['user_token'] . $url);

		// Order
		$data['records'] = [];

		$filter_data = array(
			'filter_customer' => $filter_customer,
			'filter_product'  => $filter_product,
			'filter_status'  => $filter_status,
			'sort'            => $sort,
			'order'           => $order,
			'start'           => ($page - 1) * (int)$this->config->get('config_pagination_admin'),
			'limit'           => (int)$this->config->get('config_pagination_admin')
		);

		$this->load->model('catalog/product_access');
		
		$results = $this->model_catalog_product_access->getRecords($filter_data);

		foreach ($results as $result) {
			$num_purchases = $this->model_catalog_product_access->getTotalPurchases($result['customer_id'], $result['product_id']);
			$requested_ago = !empty($result['requested']) ? $this->model_catalog_product_access->get_timeago(strtotime($result['requested'])): '';
			$approved_ago = !empty($result['approved_when']) ? $this->model_catalog_product_access->get_timeago(strtotime($result['approved_when'])) : '';
			$product_ean = $this->model_catalog_product_access->getProductEan($result['product_id']);
			
			$data['records'][] = [
					'access_id'     => $result['access_id'],
					'product_id'    => $result['product_id'],
					'product_id'    => $result['customer_id'],
					'name'          => $result['name'],
					'ean'           => $product_ean ?? '',
					'firstname'     => $result['firstname'],
					'lastname'      => $result['lastname'],
					'fullname'      => $result['firstname']." ".$result['lastname'],
					'telephone'     => $result['telephone'],
					'email'         => $result['email'],
					'status'        => $result['status'],
					'requested'     => $result['requested_when'],
					'requested_ago' => $requested_ago,
					'approved_when' => $result['approved_when'],
					'approved_ago'  => $approved_ago,
					'num_purchases' => $num_purchases ?? 0,
					'delete'        => $this->url->link('catalog/product_access.delete', 'user_token=' . $this->session->data['user_token'] . '&access_id=' . $result['access_id'] . $url, true),
					'approve'       => $this->url->link('catalog/product_access.approve', 'user_token=' . $this->session->data['user_token'] . '&access_id=' . $result['access_id'] . $url, true),
					'revoke'        => $this->url->link('catalog/product_access.revoke', 'user_token=' . $this->session->data['user_token'] . '&access_id=' . $result['access_id'] . $url, true),
			] + $result;
		}

		$data['user_token'] = $this->session->data['user_token'];

		$url = '';

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if(isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_product'])) {
			$url .= '&filter_product=' . urlencode(html_entity_decode($this->request->get['filter_product'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$url = '';

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_product'])) {
			$url .= '&filter_product=' . urlencode(html_entity_decode($this->request->get['filter_product'], ENT_QUOTES, 'UTF-8'));
		}

		if(isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		$record_total = $this->model_catalog_product_access->getTotalRecords($filter_data);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $record_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('catalog/product_access', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($record_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($record_total - $this->config->get('config_pagination_admin'))) ? $record_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $record_total, ceil($record_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('catalog/product_access_list', $data);
	}

	public function approve() {
		$this->load->model('catalog/product_access');
		$this->load->language('catalog/product_access');

		if (isset($this->request->get['access_id'])) {
			$access_id = $this->request->get['access_id'];
			$this->model_catalog_product_access->approveAccess($access_id);
			$this->session->data['success'] = $this->language->get('text_approved_msg');
		} else {
			$this->error['warning'] = $this->language->get('text_no_id');
		}

		$url = '';

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if(isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_product'])) {
			$url .= '&filter_product=' . $this->request->get['filter_product'];
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$this->response->redirect($this->url->link('catalog/product_access', 'user_token=' . $this->session->data['user_token'] . $url, true));
	}

	public function delete() {
		$this->load->model('catalog/product_access');
		//$this->load->model('tool/upload');
  
		  $this->load->language('catalog/product_access');
  
		  if (isset($this->request->get['access_id'])) {
			  $access_id = $this->request->get['access_id'];
		  } else {
			  $access_id = 0;
		  }
  
		  $this->model_catalog_product_access->deleteAccess($access_id);
  
		  $this->session->data['success'] = $this->language->get('text_deleted_msg');
  
		  $url = '';
  
		  if (isset($this->request->get['filter_customer'])) {
			  $url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		  }
  
		  if (isset($this->request->get['filter_product'])) {
			  $url .= '&filter_product=' . $this->request->get['filter_product'];
		  }

		  if(isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}
  
		  if (isset($this->request->get['filter_status'])) {
			  $url .= '&filter_status=' . $this->request->get['filter_status'];
		  }
  
		  if (isset($this->request->get['sort'])) {
			  $url .= '&sort=' . $this->request->get['sort'];
		  }
  
		  if (isset($this->request->get['order'])) {
			  $url .= '&order=' . $this->request->get['order'];
		  }
  
		  if (isset($this->request->get['page'])) {
			  $url .= '&page=' . $this->request->get['page'];
		  }
  
		  $this->response->redirect($this->url->link('catalog/product_access', 'user_token=' . $this->session->data['user_token'] . $url, true));
	  }
  
	  public function revoke() {
		$this->load->model('catalog/product_access');
		//$this->load->model('tool/upload');
		  $this->load->language('catalog/product_access');
  
		  if (isset($this->request->get['access_id'])) {
			$access_id = $this->request->get['access_id'];
			$this->model_catalog_product_access->revokeAccess($access_id);
			$this->model_catalog_product_access->deleteAccess($access_id);
			$this->session->data['success'] = $this->language->get('text_revoked_msg');
		  } else {
			$this->error['warning'] = $this->language->get('text_no_id');
		  }
  
		  $url = '';
  
		  if (isset($this->request->get['filter_customer'])) {
			  $url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		  }

		  if(isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}
  
		  if (isset($this->request->get['filter_product'])) {
			  $url .= '&filter_product=' . $this->request->get['filter_product'];
		  }
  
		  if (isset($this->request->get['filter_status'])) {
			  $url .= '&filter_status=' . $this->request->get['filter_status'];
		  }
  
		  if (isset($this->request->get['sort'])) {
			  $url .= '&sort=' . $this->request->get['sort'];
		  }
  
		  if (isset($this->request->get['order'])) {
			  $url .= '&order=' . $this->request->get['order'];
		  }
  
		  if (isset($this->request->get['page'])) {
			  $url .= '&page=' . $this->request->get['page'];
		  }
  
		  $this->response->redirect($this->url->link('catalog/product_access', 'user_token=' . $this->session->data['user_token'] . $url, true));
	  }
  

	  public function change_status(): void {
		$this->load->model('catalog/product');
		if($this->request->post['product_id']) {
		  $this->model_catalog_product->updateStatus($this->request->post['product_id'], $this->request->post['new_status']);
		}
		echo json_encode(array("success" => true));
	  }

	
}
