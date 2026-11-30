<?php
namespace Opencart\Admin\Model\Catalog;

use Opencart\System\Library\Mail;

class CategoryAccess extends \Opencart\System\Engine\Model {

    public function getCode(int $access_id): string {
        $query = $this->db->query(
            "SELECT upload_code 
             FROM " . DB_PREFIX . "category_access 
             WHERE access_id = " . (int)$access_id
        );

        return $query->row['upload_code'] ?? '';
    }

    public function deleteAccess(int $access_id): void {
        $this->db->query(
            "DELETE FROM " . DB_PREFIX . "category_access 
             WHERE access_id = " . (int)$access_id
        );
    }

    public function approveAccess(int $access_id): void {
        $this->db->query(
            "UPDATE " . DB_PREFIX . "category_access 
             SET status = 1,
                 approved_by = " . (int)$this->user->getId() . ",
                 approved_when = NOW()
             WHERE access_id = " . (int)$access_id
        );

        $res = $this->db->query("
            SELECT a.*, cd.name, c.firstname, c.lastname, c.email,
                   CONCAT(c.firstname, ' ', c.lastname) AS fullname
            FROM " . DB_PREFIX . "category_access a
            JOIN " . DB_PREFIX . "category ca ON ca.category_id = a.category_id
            JOIN " . DB_PREFIX . "category_description cd ON cd.category_id = a.category_id
            JOIN " . DB_PREFIX . "customer c ON c.customer_id = a.customer_id
            WHERE a.access_id = " . (int)$access_id . "
        ");

        if (!$res->row || empty($res->row['email'])) {
            return;
        }

        $category_url = HTTP_CATALOG . 'index.php?route=product/category&path=' . $res->row['category_id'];
		$data['category_url'] = $category_url;
		$data['category_name'] = $res->row['name'];
		$data['firstname'] = $res->row['firstname'];
		$data['email'] = $res->row['email'];

        $mail_option = [
            'parameter'     => $this->config->get('config_mail_parameter'),
            'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
            'smtp_username' => $this->config->get('config_mail_smtp_username'),
            'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
            'smtp_port'     => $this->config->get('config_mail_smtp_port'),
            'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
        ];

        $mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
        $mail->setTo($res->row['email']);
        $mail->setFrom($this->config->get('config_email'));
        $mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
        $mail->setSubject('Access Approved');
        /*
        $mail->setHtml("
            <p>Hi {$res->row['firstname']},</p>
            <p>Your request to access 
               <a href='{$category_url}'><b>{$res->row['name']}</b></a>
               has been approved.</p>
        "); */

        $email_params = array(
            'type' => 'customer.category_access',
            'mail' => $mail,
            'data' => $data,
        );

        if (version_compare(VERSION, '4', '>=')) {
            $this->load->model('extension/pro_email/tool/pro_email');
            $this->model_extension_pro_email_tool_pro_email->generate($email_params);
        } else {
            $this->load->model('tool/pro_email');
            $this->model_tool_pro_email->generate($email_params);
        }


        //$mail->send();
		
	}

    public function revokeAccess(int $access_id): void {
        $res = $this->db->query("
            SELECT a.*, cd.name, c.firstname, c.lastname, c.email
            FROM " . DB_PREFIX . "category_access a
            JOIN " . DB_PREFIX . "category ca ON ca.category_id = a.category_id
            JOIN " . DB_PREFIX . "category_description cd ON cd.category_id = a.category_id
            JOIN " . DB_PREFIX . "customer c ON c.customer_id = a.customer_id
            WHERE a.access_id = " . (int)$access_id . "
        ");

        if (!$res->row || empty($res->row['email'])) {
            return;
        }

        $mail_option = [
            'parameter'     => $this->config->get('config_mail_parameter'),
            'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
            'smtp_username' => $this->config->get('config_mail_smtp_username'),
            'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
            'smtp_port'     => $this->config->get('config_mail_smtp_port'),
            'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
        ];

        $mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
        $mail->setTo($res->row['email']);
        $mail->setFrom($this->config->get('config_email'));
        $mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
        $mail->setSubject('Access Denied');
        $data['category_url'] = HTTP_CATALOG . 'index.php?route=product/category&path=' . $res->row['category_id'];
		$data['category_name'] = $res->row['name'];
		$data['firstname'] = $res->row['firstname'];
		$data['email'] = $res->row['email'];
        /*
        $mail->setHtml("
            <p>Hi {$res->row['firstname']},</p>
            <p>Your request to access 
               <a href='{$data['category_url']}'><b>{$data['category_name']}</b></a>
               has been denied.</p>
        "); */

        $email_params = array(
            'type' => 'customer.category_access_denied',
            'mail' => $mail,
            'data' => $data,
        );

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
            FROM " . DB_PREFIX . "category_access a
            JOIN " . DB_PREFIX . "customer c ON c.customer_id = a.customer_id
            WHERE 1 = 1
        ";

        if (!empty($data['filter_customer'])) {
            $sql .= " AND CONCAT(c.firstname,' ',c.lastname) LIKE '" . $this->db->escape($data['filter_customer']) . "%'";
        }

        if (!empty($data['filter_email'])) {
            $sql .= " AND c.email LIKE '%" . $this->db->escape($data['filter_email']) . "%'";
        }

        if (!empty($data['filter_category_id'])) {
            $sql .= " AND a.category_id = " . (int)$data['filter_category_id'];
        }

        if ($data['filter_status'] !== '' && $data['filter_status'] !== null) {
            $sql .= " AND a.status = " . (int)$data['filter_status'];
        }

        return (int)$this->db->query($sql)->row['total'];
    }

    public function getRecords(array $data = []): array {
        $sql = "
            SELECT a.*, c.firstname, c.lastname, c.email,
                   CONCAT(c.firstname,' ',c.lastname) AS fullname, c.telephone
            FROM " . DB_PREFIX . "category_access a
            JOIN " . DB_PREFIX . "customer c ON c.customer_id = a.customer_id
            WHERE 1 = 1
        ";

        if (!empty($data['filter_customer'])) {
            $sql .= " AND CONCAT(c.firstname,' ',c.lastname) LIKE '" . $this->db->escape($data['filter_customer']) . "%'";
        }

        if (!empty($data['filter_email'])) {
            $sql .= " AND c.email LIKE '%" . $this->db->escape($data['filter_email']) . "%'";
        }

        if (!empty($data['filter_category_id'])) {
            $sql .= " AND a.category_id = " . (int)$data['filter_category_id'];
        }

        if ($data['filter_status'] !== '' && $data['filter_status'] !== null) {
            $sql .= " AND a.status = " . (int)$data['filter_status'];
        }

        $sql .= " ORDER BY c.firstname ASC";

        if (isset($data['start'], $data['limit'])) {
            $sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
        }

        return $this->db->query($sql)->rows;
    }

    public function getTotalCategoryAccess(): int {
		$query = $this->db->query("
			SELECT COUNT(*) AS total
			FROM " . DB_PREFIX . "category_access
			WHERE status = -1 && category_id = 549 && customer_id > 0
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
