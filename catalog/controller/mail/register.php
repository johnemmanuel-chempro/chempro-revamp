<?php
namespace Opencart\Catalog\Controller\Mail;
/**
 * Class Register
 *
 * @package Opencart\Catalog\Controller\Mail
 */
class Register extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * catalog/model/account/customer.addCustomer/after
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
		$this->load->language('mail/register');

		$store_name = html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8');

		$subject = sprintf($this->language->get('text_subject'), $store_name);

		$data['text_welcome'] = sprintf($this->language->get('text_welcome'), $store_name);

		// Customer Group
		$this->load->model('account/customer_group');

		if (isset($args[0]['customer_group_id'])) {
			$customer_group_id = (int)$args[0]['customer_group_id'];
		} else {
			$customer_group_id = (int)$this->config->get('config_customer_group_id');
		}

		$customer_group_info = $this->model_account_customer_group->getCustomerGroup($customer_group_id);

		if ($customer_group_info) {
			$data['approval'] = $customer_group_info['approval'];
		} else {
			$data['approval'] = '';
		}

		$data['login'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'), true);

		$data['store'] = $store_name;
		$data['store_url'] = $this->config->get('config_url');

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
			$mail->setTo($args[0]['email']);
			$mail->setFrom($this->config->get('config_email'));
			$mail->setSender($store_name);
			$mail->setSubject($subject);
			$mail->setHtml($this->load->view('mail/register', $data));
			//$mail->send();


			$customer = $this->db->query("SELECT * FROM " . DB_PREFIX . "customer WHERE LOWER(email) = '" . $this->db->escape(mb_strtolower($args[0]['email'])) . "'")->row;
      
			$email_params = array(
				'type' => 'customer.register',
				'mail' => $mail,
				'data' => $data,
				'customer_id' => isset($customer['customer_id']) ? $customer['customer_id'] : false,
				'conditions' => array('approval' => isset($customer_group_info['approval']) ? $customer_group_info['approval'] : false),
			);
			
			if (version_compare(VERSION, '4', '>=')) {
				$this->load->model('extension/pro_email/tool/pro_email');
				$this->model_extension_pro_email_tool_pro_email->generate($email_params);
			} else {
				$this->load->model('tool/pro_email');
				$this->model_tool_pro_email->generate($email_params);
			}

			// $email_params = array(
			// 	'type' => 'admin.customer.register',
			// 	'mail' => $mail,
			// 	'reply_to' => $args[0]['email'],
			// 	'customer_id' => isset($customer['customer_id']) ? $customer['customer_id'] : false,
			// 	'data' => array(),
			// );
			
			// if (version_compare(VERSION, '4', '>=')) {
			// 	$this->load->model('extension/pro_email/tool/pro_email');
			// 	$this->model_extension_pro_email_tool_pro_email->generate($email_params);
			// } else {
			// 	$this->load->model('tool/pro_email');
			// 	$this->model_tool_pro_email->generate($email_params);
			// }
		}
	}

	/**
	 * Alert
	 *
	 * catalog/model/account/customer.addCustomer/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @throws \Exception
	 *
	 * @return void
	 */
	public function alert(string &$route, array &$args, &$output): void {
		// Send to main admin email if new account email is enabled
		if (in_array('account', (array)$this->config->get('config_mail_alert'))) {
			$this->load->language('mail/register');

			$store_name = html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8');

			$subject = $this->language->get('text_new_customer');

			$data['firstname'] = $args[0]['firstname'];
			$data['lastname'] = $args[0]['lastname'];

			$data['login'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'), true);

			// Customer Group
			$this->load->model('account/customer_group');

			if (isset($args[0]['customer_group_id'])) {
				$customer_group_id = (int)$args[0]['customer_group_id'];
			} else {
				$customer_group_id = (int)$this->config->get('config_customer_group_id');
			}

			$customer_group_info = $this->model_account_customer_group->getCustomerGroup($customer_group_id);

			if ($customer_group_info) {
				$data['customer_group'] = $customer_group_info['name'];
			} else {
				$data['customer_group'] = '';
			}

			$data['email'] = $args[0]['email'];
			$data['telephone'] = $args[0]['telephone'];

			$data['store'] = $store_name;
			$data['store_url'] = $this->config->get('config_url');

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
				$mail->setTo($this->config->get('config_email'));
				$mail->setFrom($this->config->get('config_email'));
				$mail->setSender($store_name);
				$mail->setSubject($subject);
				$mail->setHtml($this->load->view('mail/register_alert', $data));
				//$mail->send();
				
				$customer = $this->db->query("SELECT * FROM " . DB_PREFIX . "customer WHERE LOWER(email) = '" . $this->db->escape(mb_strtolower($args[0]['email'])) . "'")->row;
      
				$email_params = array(
					'type' => 'admin.customer.register',
					'mail' => $mail,
					'data' => $data,
					'customer_id' => isset($customer['customer_id']) ? $customer['customer_id'] : false,
					'conditions' => array('approval' => isset($customer_group_info['approval']) ? $customer_group_info['approval'] : false),
				);
				
				if (version_compare(VERSION, '4', '>=')) {
					$this->load->model('extension/pro_email/tool/pro_email');
					$this->model_extension_pro_email_tool_pro_email->generate($email_params);
				} else {
					$this->load->model('tool/pro_email');
					$this->model_tool_pro_email->generate($email_params);
				}
				
				// Send to additional alert emails if new account email is enabled
				$emails = explode(',', (string)$this->config->get('config_mail_alert_email'));
				foreach ($emails as $email) {
					$this->log->write('Email: ' . $email);
				}

				foreach ($emails as $email) {
					if (oc_strlen($email) > 0 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
						$mail->setTo(trim($email));
						//$mail->send();

						$email_params = array(
							'type' => 'admin.customer.register',
							'mail' => $mail,
							'reply_to' => $data['email'],
							'customer_id' => isset($customer['customer_id']) ? $customer['customer_id'] : false,
							'data' => array(),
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
	}
}
