<?php
namespace Opencart\Admin\Controller\Catalog;
/**
 * Class Order
 *
 * @package Opencart\Admin\Controller\Sale
 */
class CategoryAccess extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('catalog/category_access');

		if (isset($this->request->get['filter_category'])) {
			$filter_category = $this->request->get['filter_category'];
		} else {
			$filter_category = '';
		}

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

		if (isset($this->request->get['filter_category'])) {
			$url .= '&filter_category=' . urlencode(html_entity_decode($this->request->get['filter_category'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_status'])) {
			$url .= '&filter_status=' . $this->request->get['filter_status'];
		}

		if (isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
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
			'href' => $this->url->link('catalog/category_access', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['list'] = $this->getList();

		$data['filter_category'] = $filter_category;
		$data['filter_customer'] = $filter_customer;
		$data['filter_status'] = $filter_status;
		$data['filter_email'] = $filter_email;
		$data['sort'] = $sort;
		$data['order'] = $order;
		$data['page'] = $page;

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/category_access', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('catalog/category_access');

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

		if (isset($this->request->get['filter_category'])) {
			$filter_category = $this->request->get['filter_category'];
		} else {
			$filter_category = '';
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

		if (isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_category'])) {
			$url .= '&filter_category=' . urlencode(html_entity_decode($this->request->get['filter_category'], ENT_QUOTES, 'UTF-8'));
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


		$data['action'] = $this->url->link('catalog/category_access.list', 'user_token=' . $this->session->data['user_token'] . $url);

		// Order
		$data['records'] = [];

		$filter_data = array(
			'filter_customer' => $filter_customer,
			'filter_email'    => $filter_email,
			'filter_category'  => $filter_category,
			'filter_category_id' => (int)$this->config->get('config_medcan_category_id') ?: 549,
			'filter_status'  => $filter_status,
			'sort'            => $sort,
			'order'           => $order,
			'start'           => ($page - 1) * (int)$this->config->get('config_pagination_admin'),
			'limit'           => (int)$this->config->get('config_pagination_admin')
		);

		$this->load->model('catalog/category_access');

		$results = $this->model_catalog_category_access->getRecords($filter_data);

		foreach ($results as $result) {
			if($result['approved_when']) {
				$approved_ago = $this->model_catalog_category_access->get_timeago(strtotime($result['approved_when']));
			} else {
				$approved_ago = '';
			}
			$data['records'][] = [
					'access_id'     => $result['access_id'],
					'customer_id'    => $result['customer_id'],
					'firstname'     => $result['firstname'],
					'lastname'      => $result['lastname'],
					'fullname'      => $result['fullname'],
					'telephone'     => $result['telephone'],
					'email'         => $result['email'],
					'status'        => $result['status'],
					'requested'     => $result['requested_when'],
					'requested_ago' => $this->model_catalog_category_access->get_timeago(strtotime($result['requested_when'])),
					'approved_when' => $result['approved_when'],
					'approved_ago'  => $approved_ago,
					//'num_purchases' => $result['num_purchases'],
					'delete'        => $this->url->link('catalog/category_access.delete', 'user_token=' . $this->session->data['user_token'] . '&access_id=' . $result['access_id'] . $url, true),
					'approve'       => $this->url->link('catalog/category_access.approve', 'user_token=' . $this->session->data['user_token'] . '&access_id=' . $result['access_id'] . $url, true),
					'revoke'        => $this->url->link('catalog/category_access.revoke', 'user_token=' . $this->session->data['user_token'] . '&access_id=' . $result['access_id'] . $url, true),
			] + $result;
		}

		$data['user_token'] = $this->session->data['user_token'];

		$url = '';

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_category'])) {
			$url .= '&filter_category=' . urlencode(html_entity_decode($this->request->get['filter_category'], ENT_QUOTES, 'UTF-8'));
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

		if (isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_category'])) {
			$url .= '&filter_category=' . urlencode(html_entity_decode($this->request->get['filter_category'], ENT_QUOTES, 'UTF-8'));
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

		$record_total = $this->model_catalog_category_access->getTotalRecords($filter_data);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $record_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('catalog/category_access.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($record_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($record_total - $this->config->get('config_pagination_admin'))) ? $record_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $record_total, ceil($record_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('catalog/category_access_list', $data);
	}


	public function approve() {
		$this->load->model('catalog/category_access');
		$this->load->language('catalog/category_access');

		if (isset($this->request->get['access_id'])) {
			$access_id = $this->request->get['access_id'];
			$this->model_catalog_category_access->approveAccess($access_id);
			$this->session->data['success'] = $this->language->get('text_approved_msg');
		} else {
			$this->error['warning'] = $this->language->get('text_no_id');
		}

		$url = '';

		if (isset($this->request->get['filter_customer'])) {
			$url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}

		if (isset($this->request->get['filter_category'])) {
			$url .= '&filter_category=' . $this->request->get['filter_category'];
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

		$this->response->redirect($this->url->link('catalog/category_access', 'user_token=' . $this->session->data['user_token'] . $url, true));
	}

	public function delete() {
		$this->load->model('catalog/category_access');
		//$this->load->model('tool/upload');
  
		  $this->load->language('catalog/category_access');
  
		  if (isset($this->request->get['access_id'])) {
			  $access_id = $this->request->get['access_id'];
		  } else {
			  $access_id = 0;
		  }
  
		  $this->model_catalog_category_access->deleteAccess($access_id);
  
		  $this->session->data['success'] = $this->language->get('text_deleted_msg');
  
		  $url = '';
  
		  if (isset($this->request->get['filter_customer'])) {
			  $url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		  }

		  if (isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}
  
		  if (isset($this->request->get['filter_category'])) {
			  $url .= '&filter_category=' . $this->request->get['filter_category'];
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
  
		  $this->response->redirect($this->url->link('catalog/category_access', 'user_token=' . $this->session->data['user_token'] . $url, true));
	  }
  
	  public function revoke() {
		$this->load->model('catalog/category_access');
		//$this->load->model('tool/upload');
		  $this->load->language('catalog/category_access');
  
		  if (isset($this->request->get['access_id'])) {
			$access_id = $this->request->get['access_id'];
			$this->model_catalog_category_access->revokeAccess($access_id);
			$this->model_catalog_category_access->deleteAccess($access_id);
			$this->session->data['success'] = $this->language->get('text_revoked_msg');
		  } else {
			$this->error['warning'] = $this->language->get('text_no_id');
		  }
  
		  $url = '';
  
		  if (isset($this->request->get['filter_customer'])) {
			  $url .= '&filter_customer=' . urlencode(html_entity_decode($this->request->get['filter_customer'], ENT_QUOTES, 'UTF-8'));
		  }

		  if (isset($this->request->get['filter_email'])) {
			$url .= '&filter_email=' . urlencode(html_entity_decode($this->request->get['filter_email'], ENT_QUOTES, 'UTF-8'));
		}
  
		  if (isset($this->request->get['filter_category'])) {
			  $url .= '&filter_category=' . $this->request->get['filter_category'];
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
  
		  $this->response->redirect($this->url->link('catalog/category_access', 'user_token=' . $this->session->data['user_token'] . $url, true));
	  }
  

	  public function change_status(): void {
		$this->load->model('catalog/category_access');
		if($this->request->post['category_id']) {
		  $this->model_catalog_category_access->updateStatus($this->request->post['category_id'], $this->request->post['new_status']);
		}
		echo json_encode(array("success" => true));
	  }

	
}
