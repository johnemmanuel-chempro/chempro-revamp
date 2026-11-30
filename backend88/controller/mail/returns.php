<?php
namespace Opencart\Admin\Controller\Mail;
/**
 * Class Returns
 *
 * @package Opencart\Admin\Controller\Mail
 */
class Returns extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * admin/model/sale/returns.addHistory/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @throws \Exception
	 *
	 * @return void
	 */
	public function index(string &$route, array &$args, &$output): void {
		if (isset($args[0])) {
			$return_id = $args[0];
		} else {
			$return_id = '';
		}

		if (isset($args[1])) {
			$return_status_id = $args[1];
		} else {
			$return_status_id = '';
		}

		if (isset($args[2])) {
			$comment = $args[2];
		} else {
			$comment = '';
		}

		if (isset($args[3])) {
			$notify = $args[3];
		} else {
			$notify = '';
		}

		if ($notify) {
			$this->load->model('sale/returns');

			$return_info = $this->model_sale_returns->getReturn($return_id);

			if ($return_info) {
				// Order
				$this->load->model('sale/order');

				$order_info = $this->model_sale_order->getOrder($return_info['order_id']);

				if ($order_info) {
					$store_name = html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8');
					$store_url = $order_info['store_url'];
				} else {
					$store_name = html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
					$store_url = HTTP_CATALOG;
				}

				// Send the email in the correct language
				$this->load->model('localisation/language');

				$language_info = $this->model_localisation_language->getLanguage($return_info['language_id']);

				if ($language_info) {
					$language_code = $language_info['code'];
				} else {
					$language_code = $this->config->get('config_language');
				}

				$this->load->language('default', 'mail', $language_code);
				$this->load->language('mail/returns', 'mail', $language_code);

				$subject = sprintf($this->language->get('mail_text_subject'), $store_name, $return_id);

				$language_id = !empty($return_info['language_id']) ? (int)$return_info['language_id'] : (int)$this->config->get('config_language_id');

				$return_status_query = $this->db->query("SELECT `name` FROM `" . DB_PREFIX . "return_status` WHERE `return_status_id` = '" . (int)$return_status_id . "' AND `language_id` = '" . $language_id . "'");

				if ($return_status_query->num_rows) {
					$return_status_name = $return_status_query->row['name'];
				} elseif (!empty($return_info['return_status'])) {
					$return_status_name = $return_info['return_status'];
				} else {
					$return_status_name = '';
				}

				$data['return_id'] = $return_id;
				$data['date_added'] = date($this->language->get('date_format_short'), strtotime($return_info['date_modified']));
				$data['return_status'] = $return_status_name;
				$data['comment'] = nl2br($comment);

				$data['store'] = $store_name;
				$data['store_url'] = $store_url;

				if ($this->config->get('config_mail_engine')) {
					$mail_option = [
						'parameter'     => $this->config->get('config_mail_parameter'),
						'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
						'smtp_username' => $this->config->get('config_mail_smtp_username'),
						'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
						'smtp_port'     => $this->config->get('config_mail_smtp_port'),
						'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
					];

					$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
					$mail->setTo($return_info['email']);
					$mail->setFrom($this->config->get('config_email'));
					$mail->setSender($store_name);
					$mail->setSubject($subject);
					$mail->setHtml($this->load->view('mail/returns', $data));
					//$mail->send();


					$order_id = $return_info['order_id'];
 
					$this->load->model('sale/order');
			  
					if (isset($return_info['order_id'])) {
					  $order_info = $this->model_sale_order->getOrder($return_info['order_id']);
					} else if (isset($return_query->row['order_id'])) {
					  $order_info = $this->model_sale_order->getOrder($return_query->row['order_id']);
					} else {
					  $order_info = false;
					}
					
					/*
					if (isset($return_info['customer_id'])) {
					  $store_query = $this->db->query("SELECT store_id FROM `" . DB_PREFIX . "customer` WHERE customer_id = '" . (int)$return_info['customer_id'] . "'")->row;
					} else if (isset($return_query->row['customer_id'])) {
					  $store_query = $this->db->query("SELECT store_id FROM `" . DB_PREFIX . "customer` WHERE customer_id = '" . (int)$return_query->row['customer_id'] . "'")->row;
					}
					*/
					
					$email_params = array(
					  'type' => 'order.return',
					  'mail' => $mail,
					  'store_id' => isset($order_info['store_id']) ? $order_info['store_id'] : 0,
					  'order_info' => $order_info,
					  'data' => array(
						'return_id' => $return_id,
						'return_status_id' => (int)$return_status_id,
						'return_status' => $return_status_name,
						'message' => $data['comment'],
					   ),
					  'conditions' => array(
						'message' => !empty($data['comment']),
					   ),
					);
					
				   if (version_compare(VERSION, '4', '>=')) {
					  $this->load->model('extension/pro_email/tool/pro_email');
					  $this->model_extension_pro_email_tool_pro_email->generate($email_params);
					} else {
					  $this->load->model('tool/pro_email');
					  $this->model_tool_pro_email->generate($email_params);
					}




				}
			}
		}
	}

	/**
	 * Product
	 *
	 * admin/model/sale/returns.addReturn/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @return void
	 */
	public function product(string &$route, array &$args, &$output): void {
		$return_id = (int)$output;

		if (!$return_id || !$this->config->get('config_mail_engine')) {
			return;
		}

		$this->load->model('sale/returns');

		$return_info = $this->model_sale_returns->getReturn($return_id);

		if (!$return_info || empty($return_info['email'])) {
			return;
		}

		$this->load->model('sale/order');

		$order_info = $this->model_sale_order->getOrder((int)$return_info['order_id']);

		if ($order_info) {
			$store_name = html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8');
		} else {
			$store_name = html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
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
		$mail->setTo($return_info['email']);
		$mail->setFrom($this->config->get('config_email'));
		$mail->setSender($store_name);

		$email_data = [
			'return_id'        => $return_id,
			'order_id'         => (int)$return_info['order_id'],
			'product_id'       => (int)$return_info['product_id'],
			'customer_id'      => (int)$return_info['customer_id'],
			'firstname'        => $return_info['firstname'],
			'lastname'         => $return_info['lastname'],
			'email'            => $return_info['email'],
			'telephone'        => $return_info['telephone'],
			'product'          => $return_info['product'],
			'model'            => $return_info['model'],
			'product_code'     => $return_info['model'],
			'qty'              => (int)$return_info['quantity'],
			'opened'           => (int)$return_info['opened'] ? 'Yes' : 'No',
			'return_reason_id' => (int)$return_info['return_reason_id'],
			'return_status_id' => (int)$return_info['return_status_id'],
			'comment'          => $return_info['comment'],
			'date_ordered'     => $return_info['date_ordered'],
			'date_added'       => $return_info['date_added'],
			'date_modified'    => $return_info['date_modified']
		];

		$email_params = [
			'type'       => 'customer.product_return',
			'mail'       => $mail,
			'store_id'   => $order_info ? (int)$order_info['store_id'] : 0,
			'order_info' => $order_info ?: [],
			'data'       => $email_data
		];

		if (version_compare(VERSION, '4', '>=')) {
			$this->load->model('extension/pro_email/tool/pro_email');
			$this->model_extension_pro_email_tool_pro_email->generate($email_params);
		} else {
			$this->load->model('tool/pro_email');
			$this->model_tool_pro_email->generate($email_params);
		}
	}
}
