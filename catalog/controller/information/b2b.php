<?php
namespace Opencart\Catalog\Controller\Information;
/**
 * Class B2b
 *
 * @package Opencart\Catalog\Controller\Information
 */
class B2b extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('information/b2b');

		$this->document->setTitle($this->language->get('meta_title'));
		$this->document->setDescription($this->language->get('meta_description'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => 'B2B Wholesale Pharmacy Supply',
			'href' => $this->url->link('information/b2b', 'language=' . $this->config->get('config_language'))
		];

		$data['feartured_data'] = [
			[
				'title' => $this->language->get('text_feature_1_title'),
				'description' => $this->language->get('text_feature_1_description'),
				'icon' => 'image/catalog/elements/b2b/icon_1.png',
			],
			[
				'title' => $this->language->get('text_feature_2_title'),
				'description' => $this->language->get('text_feature_2_description'),
				'icon' => 'image/catalog/elements/b2b/icon_2.png',
			],
			[
				'title' => $this->language->get('text_feature_3_title'),
				'description' => $this->language->get('text_feature_3_description'),
				'icon' => 'image/catalog/elements/b2b/icon_3.png',
			],
			[
				'title' => $this->language->get('text_feature_4_title'),
				'description' => $this->language->get('text_feature_4_description'),
				'icon' => 'image/catalog/elements/b2b/icon_4.png',
			]
		];

		$data['industries_data'] = [
			[
				'title' => $this->language->get('text_industry_1_title'),
				'description' => $this->language->get('text_industry_1_description'),
				'image' => 'image/catalog/elements/b2b/industry_1.jpg',
			],
			[
				'title' => $this->language->get('text_industry_2_title'),
				'description' => $this->language->get('text_industry_2_description'),
				'image' => 'image/catalog/elements/b2b/industry_2.jpg',
			],
			[
				'title' => $this->language->get('text_industry_3_title'),
				'description' => $this->language->get('text_industry_3_description'),
				'image' => 'image/catalog/elements/b2b/industry_3.jpg',
			],
			[
				'title' => $this->language->get('text_industry_4_title'),
				'description' => $this->language->get('text_industry_4_description'),
				'image' => 'image/catalog/elements/b2b/industry_4.jpg',
			],
			[
				'title' => $this->language->get('text_industry_5_title'),
				'description' => $this->language->get('text_industry_5_description'),
				'image' => 'image/catalog/elements/b2b/industry_5.jpg',
			],
			[
				'title' => $this->language->get('text_industry_6_title'),
				'description' => $this->language->get('text_industry_6_description'),
				'image' => 'image/catalog/elements/b2b/industry_6.jpg',
			]
		];

		$data['services_data'] = [
			[
				'title' => $this->language->get('text_service_1_title'),
				'description' => $this->language->get('text_service_1_description'),
				'icon' => 'image/catalog/elements/b2b/service_icon_1.png',
			],
			[
				'title' => $this->language->get('text_service_2_title'),
				'description' => $this->language->get('text_service_2_description'),
				'icon' => 'image/catalog/elements/b2b/service_icon_2.png',
			],
			[
				'title' => $this->language->get('text_service_3_title'),
				'description' => $this->language->get('text_service_3_description'),
				'icon' => 'image/catalog/elements/b2b/service_icon_3.png',
			],
			[
				'title' => $this->language->get('text_service_4_title'),
				'description' => $this->language->get('text_service_4_description'),
				'icon' => 'image/catalog/elements/b2b/service_icon_4.png',
			],
			[
				'title' => $this->language->get('text_service_5_title'),
				'description' => $this->language->get('text_service_5_description'),
				'icon' => 'image/catalog/elements/b2b/service_icon_5.png',
			],
			[
				'title' => $this->language->get('text_service_6_title'),
				'description' => $this->language->get('text_service_6_description'),
				'icon' => 'image/catalog/elements/b2b/service_icon_6.png',
			]
		];

		$data['why_data'] = [
			[
				'title' => $this->language->get('text_why_1_title'),
				'description' => $this->language->get('text_why_1_description'),
			],
			[
				'title' => $this->language->get('text_why_2_title'),
				'description' => $this->language->get('text_why_2_description'),
			],
			[
				'title' => $this->language->get('text_why_3_title'),
				'description' => $this->language->get('text_why_3_description'),
			],
			[
				'title' => $this->language->get('text_why_4_title'),
				'description' => $this->language->get('text_why_4_description'),
			],
			[
				'title' => $this->language->get('text_why_5_title'),
				'description' => $this->language->get('text_why_5_description'),
			]
		];

		$data['owned_image'] = 'image/catalog/elements/b2b/au_flag.png';

		$data['process_data'] = [
			[
				'title' => $this->language->get('text_process_1_title'),
				'description' => $this->language->get('text_process_1_description'),
				'icon' => 'image/catalog/elements/b2b/process_icon_1.png',
			],
			[
				'title' => $this->language->get('text_process_2_title'),
				'description' => $this->language->get('text_process_2_description'),
				'icon' => 'image/catalog/elements/b2b/process_icon_2.png',
			],
			[
				'title' => $this->language->get('text_process_3_title'),
				'description' => $this->language->get('text_process_3_description'),
				'icon' => 'image/catalog/elements/b2b/process_icon_3.png',
			],
			[
				'title' => $this->language->get('text_process_4_title'),
				'description' => $this->language->get('text_process_4_description'),
				'icon' => 'image/catalog/elements/b2b/process_icon_4.png',
			],
			[
				'title' => $this->language->get('text_process_5_title'),
				'description' => $this->language->get('text_process_5_description'),
				'icon' => 'image/catalog/elements/b2b/process_icon_5.png',
			]
		];

		$data['testimonials_data'] = [];

		$this->load->model('catalog/b2b_testimonial');

		foreach ($this->model_catalog_b2b_testimonial->getTestimonials() as $result) {
			$name = (string)$result['name'];
			$parts = preg_split('/\s+/', trim($name)) ?: [];
			$initials = '';

			foreach (array_slice($parts, 0, 2) as $part) {
				$initials .= oc_strtoupper(oc_substr($part, 0, 1));
			}

			if ($initials === '' && $name !== '') {
				$initials = oc_strtoupper(oc_substr($name, 0, 2));
			}

			$data['testimonials_data'][] = [
				'quote'    => $result['quote'],
				'name'     => $name,
				'location' => $result['location'],
				'initials' => $initials,
				'rating'   => number_format((float)$result['rating'], 1) . ' / 5.0',
			];
		}

		$data['supply_data'] = [
			$this->language->get('text_supply_1'),
			$this->language->get('text_supply_2'),
			$this->language->get('text_supply_3'),
			$this->language->get('text_supply_4'),
			$this->language->get('text_supply_5'),
			$this->language->get('text_supply_6'),
			$this->language->get('text_supply_7'),
			$this->language->get('text_supply_8'),
			$this->language->get('text_supply_9'),
		];

		$data['business_types'] = [
			$this->language->get('text_industry_1_title'),
			$this->language->get('text_industry_2_title'),
			$this->language->get('text_industry_3_title'),
			$this->language->get('text_industry_4_title'),
			$this->language->get('text_industry_5_title'),
			$this->language->get('text_industry_6_title'),
		];

		$data['telephone'] = $this->config->get('b2b_telephone') ?: '07 2112 3864';
		$data['send'] = $this->url->link('information/b2b.send', 'language=' . $this->config->get('config_language'));
		$data['enquiry'] = $this->url->link('information/b2b', 'language=' . $this->config->get('config_language')) . '#b2b-enquiry';
		$data['privacy'] = $this->url->link('information/information', 'language=' . $this->config->get('config_language') . '&information_id=3');
		$data['text_form_privacy'] = sprintf($this->language->get('text_form_privacy'), $data['privacy']);

		$data['heading_title'] = $this->language->get('heading_title');
		$data['description'] = $this->language->get('text_description');

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('information/b2b', $data));
	}

	/**
	 * Send enquiry
	 *
	 * @return void
	 */
	public function send(): void {
		$this->load->language('information/b2b');

		$json = [];

		$required = [
			'business_name' => '',
			'business_type' => '',
			'contact_name'  => '',
			'email'         => '',
			'telephone'     => '',
			'message'       => '',
			'newsletter'    => 0
		];

		$post_info = $this->request->post + $required;

		if (!oc_validate_length($post_info['business_name'], 3, 255)) {
			$json['error']['business_name'] = $this->language->get('error_business_name');
		}

		if (!oc_validate_length($post_info['business_type'], 1, 128)) {
			$json['error']['business_type'] = $this->language->get('error_business_type');
		}

		if (!oc_validate_length($post_info['contact_name'], 3, 128)) {
			$json['error']['contact_name'] = $this->language->get('error_contact_name');
		}

		if (!oc_validate_email($post_info['email'])) {
			$json['error']['email'] = $this->language->get('error_email');
		}

		if (!oc_validate_length($post_info['telephone'], 3, 32)) {
			$json['error']['telephone'] = $this->language->get('error_telephone');
		}

		if (!oc_validate_length($post_info['message'], 10, 3000)) {
			$json['error']['message'] = $this->language->get('error_message');
		}

		if (!$json) {
			$this->load->model('catalog/b2b_enquiry');

			$this->model_catalog_b2b_enquiry->addEnquiry([
				'business_name' => $post_info['business_name'],
				'business_type' => $post_info['business_type'],
				'contact_name'  => $post_info['contact_name'],
				'email'         => $post_info['email'],
				'telephone'     => $post_info['telephone'],
				'message'       => $post_info['message'],
				'newsletter'    => !empty($post_info['newsletter']) ? 1 : 0
			]);

			$to = trim((string)$this->config->get('b2b_email'));

			if ($to && $this->config->get('config_mail_engine') && oc_validate_email($to)) {
				$mail_option = [
					'parameter'     => $this->config->get('config_mail_parameter'),
					'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
					'smtp_username' => $this->config->get('config_mail_smtp_username'),
					'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
					'smtp_port'     => $this->config->get('config_mail_smtp_port'),
					'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
				];

				$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
				$mail->setTo($to);
				$mail->setFrom($this->config->get('config_email'));
				$mail->setReplyTo($post_info['email']);
				$mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
				$mail->setSubject(html_entity_decode(sprintf($this->language->get('email_subject'), $post_info['business_name']), ENT_QUOTES, 'UTF-8'));

				$email_params = [
					'type'     => 'admin.information.b2b',
					'mail'     => $mail,
					'reply_to' => $post_info['email'],
					'data'     => [
						'business_name' => html_entity_decode($post_info['business_name'], ENT_QUOTES, 'UTF-8'),
						'business_type' => html_entity_decode($post_info['business_type'], ENT_QUOTES, 'UTF-8'),
						'contact_name'  => html_entity_decode($post_info['contact_name'], ENT_QUOTES, 'UTF-8'),
						'email'         => $post_info['email'],
						'telephone'     => $post_info['telephone'],
						'newsletter'    => !empty($post_info['newsletter']) ? $this->language->get('text_yes') : $this->language->get('text_no'),
						'message'       => nl2br(html_entity_decode($post_info['message'], ENT_QUOTES, 'UTF-8'))
					]
				];

				if (version_compare(VERSION, '4', '>=')) {
					$this->load->model('extension/pro_email/tool/pro_email');
					$this->model_extension_pro_email_tool_pro_email->generate($email_params);
				} else {
					$this->load->model('tool/pro_email');
					$this->model_tool_pro_email->generate($email_params);
				}
			}

			$json['success'] = $this->language->get('text_success_enquiry');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
