<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Footer
 *
 * Can be called from $this->load->controller('common/footer');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Footer extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return string
	 */
	public function index(): string {
		$this->load->language('common/footer');

		// Article
		$this->load->model('cms/article');

		$article_total = $this->model_cms_article->getTotalArticles();

		if ($article_total) {
			$data['blog'] = $this->url->link('cms/blog', 'language=' . $this->config->get('config_language'));
		} else {
			$data['blog'] = '';
		}

		// Information
		$data['informations'] = [];

		$this->load->model('catalog/information');

		$results = $this->model_catalog_information->getInformations();

		foreach ($results as $result) {
			$data['informations'][] = ['href' => $this->url->link('information/information', 'language=' . $this->config->get('config_language') . '&information_id=' . $result['information_id'])] + $result;
		}
		
		$data['about_us'] = $this->url->link('information/information', '&information_id=1');
		$data['terms'] = $this->url->link('information/information', '&information_id=2');
		$data['privacy'] = $this->url->link('information/information', '&information_id=3');
		$data['delivery_info'] = $this->url->link('information/information', '&information_id=4');
		
		$data['contact'] = $this->url->link('information/contact', 'language=' . $this->config->get('config_language'));
		$data['return'] = $this->url->link('account/returns.add', 'language=' . $this->config->get('config_language'));

		if ($this->config->get('config_gdpr_id')) {
			$data['gdpr'] = $this->url->link('information/gdpr', 'language=' . $this->config->get('config_language'));
		} else {
			$data['gdpr'] = '';
		}

		$data['sitemap'] = $this->url->link('information/sitemap', 'language=' . $this->config->get('config_language'));
		$data['stores'] = $this->url->link('extension/store_locator/store/locator', 'language=' . $this->config->get('config_language'));
		$data['manufacturer'] = $this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language'));

		if ($this->config->get('config_affiliate_status')) {
			$data['affiliate'] = $this->url->link('account/affiliate', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		} else {
			$data['affiliate'] = '';
		}

		$data['special'] = $this->url->link('product/special', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['account'] = $this->url->link('account/account', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['order'] = $this->url->link('account/order', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['wishlist'] = $this->url->link('account/wishlist', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['newsletter'] = $this->url->link('account/newsletter', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));

		$data['powered'] = sprintf($this->language->get('text_powered'), $this->config->get('config_name'), date('Y', time()));

		$data['entry_subscribe_email'] = $this->language->get('entry_subscribe_email');
		$data['entry_subscribe_firstname'] = $this->language->get('entry_subscribe_firstname');
		$data['entry_subscribe_lastname'] = $this->language->get('entry_subscribe_lastname');
		$data['entry_subscribe_contact_number'] = $this->language->get('entry_subscribe_contact_number');
		$data['text_subscribe_cta'] = $this->language->get('text_subscribe_cta');
		$data['text_subscribe_modal_title'] = $this->language->get('text_subscribe_modal_title');
		$data['text_subscribe_modal_confirm'] = $this->language->get('text_subscribe_modal_confirm');
		$data['error_subscribe_email'] = $this->language->get('error_subscribe_email');
		$data['error_subscribe_firstname'] = $this->language->get('error_subscribe_firstname');
		$data['error_subscribe_lastname'] = $this->language->get('error_subscribe_lastname');
		$data['error_subscribe_unavailable'] = $this->language->get('error_subscribe_unavailable');

		// Who's Online
		if ($this->config->get('config_customer_online')) {
			$this->load->model('tool/online');

			if (isset($this->request->server['HTTP_HOST']) && isset($this->request->server['REQUEST_URI'])) {
				$url = ($this->request->server['HTTPS'] ? 'https://' : 'http://') . $this->request->server['HTTP_HOST'] . $this->request->server['REQUEST_URI'];
			} else {
				$url = '';
			}

			if (isset($this->request->server['HTTP_REFERER'])) {
				$referer = $this->request->server['HTTP_REFERER'];
			} else {
				$referer = '';
			}

			$this->model_tool_online->addOnline(oc_get_ip(), $this->customer->getId(), $url, $referer);
		}

		$data['vendor_core_js'] = 'catalog/view/asset/vendor-core.min.js';
		$data['vendor_swal_js'] = 'catalog/view/asset/vendor-swal.min.js';
		$data['vendor_swiper_js'] = 'catalog/view/asset/vendor-swiper.min.js';
		$data['common'] = 'catalog/view/javascript/common.js';
		$data['scripts'] = $this->document->getScripts('footer');
		$data['cookie'] = $this->load->controller('common/cookie');
		
		$this->load->model('setting/module');
		$module_info = $this->model_setting_module->getModule(7);
		$data['disclosure'] = $this->load->controller('extension/opencart/module/html', $module_info);
		if (is_file(DIR_IMAGE . $this->config->get('config_logo'))) {
			$data['logo'] = $this->config->get('config_url') . 'image/' . $this->config->get('config_logo');
		} else {
			$data['logo'] = '';
		}

		$data['address'] = nl2br($this->config->get('config_address'));
		$data['config_email'] = $this->config->get('config_email');
		$data['config_fax'] = $this->config->get('config_fax');
		$data['telephone'] = $this->config->get('config_telephone');
		$data['config_sms'] = $this->config->get('config_sms');
		$data['home_footer'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));
		$data['faq'] = $this->url->link('information/faq', 'language=' . $this->config->get('config_language'));
		$data['price_match'] = $this->url->link('information/price_match', 'language=' . $this->config->get('config_language'));
		$data['return_and_refunds'] = $this->url->link('information/information', '&information_id=5');

		$data['footer_subscribe'] = $this->url->link('common/footer.subscribe', 'language=' . $this->config->get('config_language'));
		$data['footer_newsletter_email'] = '';
		$data['footer_newsletter_firstname'] = '';
		$data['footer_newsletter_lastname'] = '';
		$data['footer_newsletter_contact_number'] = '';

		if ($this->customer->isLogged()) {
			$data['footer_newsletter_email'] = $this->customer->getEmail();
			$data['footer_newsletter_firstname'] = $this->customer->getFirstName();
			$data['footer_newsletter_lastname'] = $this->customer->getLastName();
			$data['footer_newsletter_contact_number'] = $this->customer->getTelephone();
		}

		return $this->load->view('common/footer', $data);
	}

	/**
	 * Footer newsletter signup (guest or logged-in).
	 *
	 * @return void
	 */
	public function subscribe(): void {
		$this->load->language('common/footer');

		$json = [];

		if (isset($this->request->post['website']) && $this->request->post['website'] !== '') {
			$json['success'] = $this->language->get('text_subscribe_success');
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$email = isset($this->request->post['email']) ? trim((string)$this->request->post['email']) : '';
		$firstname = isset($this->request->post['firstname']) ? trim((string)$this->request->post['firstname']) : '';
		$lastname = isset($this->request->post['lastname']) ? trim((string)$this->request->post['lastname']) : '';
		$contact_number = isset($this->request->post['contact_number']) ? trim((string)$this->request->post['contact_number']) : '';

		if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$json['error'] = $this->language->get('error_subscribe_email');
		}

		if (!$json && $firstname === '') {
			$json['error'] = $this->language->get('error_subscribe_firstname');
		}

		if (!$json && $lastname === '') {
			$json['error'] = $this->language->get('error_subscribe_lastname');
		}

		if (!$json) {
			$this->load->model('marketing/coupon');

			if ($this->model_marketing_coupon->isEmailAlreadyActiveNewsletterSubscriber($email)) {
				$json['success'] = $this->language->get('text_subscribe_already');
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));

				return;
			}
		}

		if (!$json) {
			$subscriber_customer_id = $this->customer->isLogged() ? (int)$this->customer->getId() : 0;
			$profile = [
				'firstname'      => $firstname,
				'lastname'       => $lastname,
				'contact_number' => $contact_number,
			];

			if ($subscriber_customer_id > 0 && !$this->customer->getNewsletter()) {
				$this->load->model('account/customer');
				$this->model_account_customer->editNewsletter($subscriber_customer_id, true);
			}

			$send_coupon = (bool)$this->config->get('config_send_coupon_new_subscriber')
				&& !$this->model_marketing_coupon->hasNewsletterCouponForEmail($email);

			if ($send_coupon) {
				$newsletter_coupon_result = $this->model_marketing_coupon->createNewsletterCouponForCustomer($subscriber_customer_id, $email, $profile);
				$newsletter_coupon_code = $newsletter_coupon_result['code'] ?? '';

				if ($newsletter_coupon_code !== '') {
					// Coupon email disabled — voucher is still created & synced to Salesforce.
					// $coupon_firstname = $newsletter_coupon_result['firstname'] ?? $firstname;
					//
					// if ($subscriber_customer_id > 0) {
					// 	$this->model_marketing_coupon->sendNewsletterCouponEmail($subscriber_customer_id, $newsletter_coupon_code);
					// } else {
					// 	$this->model_marketing_coupon->sendNewsletterCouponEmail(0, $newsletter_coupon_code, $email, $coupon_firstname);
					// }
				}
			} else {
				$this->model_marketing_coupon->logNewsletterSubscription($subscriber_customer_id, $email, $profile);
			}

			$json['success'] = $this->language->get('text_subscribe_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
