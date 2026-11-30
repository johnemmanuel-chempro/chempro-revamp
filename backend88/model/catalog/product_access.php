<?php
namespace Opencart\Admin\Model\Catalog;

use Opencart\System\Library\Mail;

class ProductAccess extends \Opencart\System\Engine\Model {

	public function getCode(int $access_id): string {
		$query = $this->db->query(
			"SELECT upload_code 
			 FROM " . DB_PREFIX . "product_access 
			 WHERE access_id = " . (int)$access_id
		);

		return $query->row['upload_code'] ?? '';
	}

	public function deleteAccess(int $access_id): void {
		$this->db->query(
			"DELETE FROM " . DB_PREFIX . "product_access 
			 WHERE access_id = " . (int)$access_id
		);
	}

	public function approveAccess(int $access_id): void {
		$this->db->query(
			"UPDATE " . DB_PREFIX . "product_access 
			 SET status = 1,
			     approved_by = " . (int)$this->user->getId() . ",
			     approved_when = NOW()
			 WHERE access_id = " . (int)$access_id
		);

		$this->sendAccessMail($access_id, true);
	}

	public function revokeAccess(int $access_id): void {
		$this->db->query(
			"UPDATE " . DB_PREFIX . "product_access 
			 SET status = 0
			 WHERE access_id = " . (int)$access_id
		);

		$this->sendAccessMail($access_id, false);
	}

	/**
	 * Send approval / denial email
	 */
	private function sendAccessMail(int $access_id, bool $approved): void {

		$query = $this->db->query("
			SELECT a.*, pd.name,
			       c.firstname, c.lastname, c.email,
			       CONCAT(c.firstname, ' ', c.lastname) AS fullname
			FROM " . DB_PREFIX . "product_access a
			LEFT JOIN " . DB_PREFIX . "product_description pd 
			       ON (a.product_id = pd.product_id AND pd.language_id = " . (int)$this->config->get('config_language_id') . ")
			LEFT JOIN " . DB_PREFIX . "customer c 
			       ON (a.customer_id = c.customer_id)
			WHERE a.access_id = " . (int)$access_id
		);

		if (!$query->row || empty($query->row['email'])) {
			return;
		}

		$data['product_url'] = HTTP_CATALOG .'index.php?route=product/product&product_id=' . (int)$query->row['product_id'];
		$data['product_name'] = $query->row['name'];
		$data['firstname'] = $query->row['firstname'];


		$mail_option = [
			'parameter'     => $this->config->get('config_mail_parameter'),
			'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
			'smtp_username' => $this->config->get('config_mail_smtp_username'),
			'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
			'smtp_port'     => $this->config->get('config_mail_smtp_port'),
			'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
		];

		$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
		$mail->setTo($query->row['email']);
		$mail->setFrom($this->config->get('config_email'));
		$mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
		if ($approved) {
			$email_params = array(
				'type' => 'customer.product_access',
				'mail' => $mail,
				'data' => $data,
			);
		} else {
			$email_params = array(
				'type' => 'customer.product_access_denied',
				'mail' => $mail,
				'data' => $data,
			);
		}

		  
		  
		 if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/pro_email/tool/pro_email');
			$this->model_extension_pro_email_tool_pro_email->generate($email_params);
		  } else {
			$this->load->model('tool/pro_email');
			$this->model_tool_pro_email->generate($email_params);
		  }
	}

	public function getTotalRecords(array $data = []): int {
		$sql = "
			SELECT COUNT(*) AS total
			FROM " . DB_PREFIX . "product_access a
			LEFT JOIN " . DB_PREFIX . "product p ON (a.product_id = p.product_id)
			LEFT JOIN " . DB_PREFIX . "customer c ON (a.customer_id = c.customer_id)
			WHERE 1=1
		";

		if (!empty($data['filter_customer'])) {
			$sql .= " AND CONCAT(c.firstname,' ',c.lastname) LIKE '" .
				$this->db->escape($data['filter_customer']) . "%'";
		}

		if (isset($data['filter_status']) && $data['filter_status'] !== '') {
			$sql .= " AND a.status = " . (int)$data['filter_status'];
		}

		return (int)$this->db->query($sql)->row['total'];
	}

	public function getProductEan(int $product_id): string {
		$query = $this->db->query("
			SELECT value 
			FROM " . DB_PREFIX . "product_code 
			WHERE product_id = " . (int)$product_id . " AND code = 'ean'"
		);
		return $query->row['value'] ?? '';
	}

	public function getTotalPurchases(int $customer_id, int $product_id): int {
		$query = $this->db->query("
			SELECT COUNT(*) AS total
			FROM " . DB_PREFIX . "order_product JOIN " . DB_PREFIX . "order ON (" . DB_PREFIX . "order_product.order_id = " . DB_PREFIX . "order.order_id)
			WHERE " . DB_PREFIX . "order.customer_id = " . (int)$customer_id . " AND " . DB_PREFIX . "order.order_status_id > 0 AND " . DB_PREFIX . "order.order_status_id != 16 AND " . DB_PREFIX . "order_product.product_id = " . (int)$product_id
		);
		return (int)$query->row['total'];
	}

	public function getRecords(array $data = []): array {
		$sql = "
			SELECT a.*, pd.name,
			       c.firstname, c.lastname, c.email, c.telephone
			FROM " . DB_PREFIX . "product_access a
			LEFT JOIN " . DB_PREFIX . "product_description pd 
			       ON (a.product_id = pd.product_id AND pd.language_id = " . (int)$this->config->get('config_language_id') . ")
			LEFT JOIN " . DB_PREFIX . "customer c 
			       ON (a.customer_id = c.customer_id)
			WHERE 1=1
		";

		if (!empty($data['filter_customer'])) {
			$sql .= " AND CONCAT(c.firstname,' ',c.lastname) LIKE '" .
				$this->db->escape($data['filter_customer']) . "%'";
		}

		if (!empty($data['filter_product'])) {
			$sql .= " AND pd.name LIKE '" .
				$this->db->escape($data['filter_product']) . "%'";
		}

		if (!empty($data['filter_status'])) {
			$sql .= " AND a.status = " . (int)$data['filter_status'];
				$this->db->escape($data['filter_status']) . "%'";
		}

		$sql .= " ORDER BY pd.name ASC";

		if (isset($data['start'], $data['limit'])) {
			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		return $this->db->query($sql)->rows;
	}

	public function getTotalProductAccess(): int {
		$query = $this->db->query("
			SELECT COUNT(*) AS total
			FROM " . DB_PREFIX . "product_access
			WHERE status = -1
		");
		return (int)$query->row['total'];
	}

	public function get_timeago( $ptime ) {
		$estimate_time = time() - $ptime;
		if( $estimate_time < 1 ) return 'less than 1 second ago';
	
		$condition = array(
		  12 * 30 * 24 * 60 * 60  =>  'year',
		  30 * 24 * 60 * 60       =>  'month',
		  24 * 60 * 60            =>  'day',
		  60 * 60                 =>  'hour',
		  60                      =>  'minute',
		  1                       =>  'second'
		);
	
		foreach( $condition as $secs => $str ) {
		  $d = $estimate_time / $secs;
	
		  if( $d >= 1 ) {
			$r = round( $d );
			return $r . ' ' . $str . ( $r > 1 ? 's' : '' ) . ' ago';
		  }
		}
	}
}
