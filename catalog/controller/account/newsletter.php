<?php
namespace Opencart\Catalog\Controller\Account;
/**
 * Class Newsletter
 *
 * @package Opencart\Catalog\Controller\Account
 */
class Newsletter extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('account/newsletter');

		if (!$this->load->controller('account/login.validate')) {
			$this->session->data['redirect'] = $this->url->link('account/newsletter', 'language=' . $this->config->get('config_language'));

			$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_account'),
			'href' => $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_newsletter'),
			'href' => $this->url->link('account/newsletter', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
		];

		$data['save'] = $this->url->link('account/newsletter.save', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
		$data['back'] = $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);

		$data['newsletter'] = $this->customer->getNewsletter();

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('account/newsletter', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('account/newsletter');

		$json = [];

		if (!$this->load->controller('account/login.validate')) {
			$this->session->data['redirect'] = $this->url->link('account/newsletter', 'language=' . $this->config->get('config_language'));

			$json['redirect'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'), true);
		}

		if (!$json) {
			// Customer
			$this->load->model('account/customer');

			$customer_id = (int)$this->customer->getId();
			$was_subscribed = (bool)$this->customer->getNewsletter();
			$now_subscribed = !empty($this->request->post['newsletter']);

			$this->model_account_customer->editNewsletter($customer_id, $now_subscribed);

			// Newly opted in: optional welcome coupon + email (same rules as registration — one per email in oc_newsletter_coupon)
			if ($now_subscribed && !$was_subscribed && (bool)$this->config->get('config_send_coupon_new_subscriber')) {
				$customer = $this->model_account_customer->getCustomer($customer_id);
				$account_email = trim((string)($customer['email'] ?? ''));

				if ($account_email !== '') {
					$this->load->model('marketing/coupon');

					if (!$this->model_marketing_coupon->hasNewsletterCouponForEmail($account_email)) {
						$newsletter_coupon_result = $this->model_marketing_coupon->createNewsletterCouponForCustomer($customer_id, $account_email);
						$newsletter_coupon_code = $newsletter_coupon_result['code'] ?? '';

						if ($newsletter_coupon_code !== '') {
							// Coupon email disabled — voucher is still created & synced to Salesforce.
							// $this->model_marketing_coupon->sendNewsletterCouponEmail($customer_id, $newsletter_coupon_code);
						}
					}
				}
			}

			// Sync newsletter flag to Salesforce (library handles GET/PATCH/POST + email as canonical Account).
			try {
				if ($this->config->get('salesforce_status')) {
					$salesforce_customer = $this->model_account_customer->getCustomer($customer_id);

					if ($salesforce_customer) {
						$salesforce_library = $this->load->library('salesforce', $this->registry);
						$salesforce_library->syncNewsletterToSalesforce($salesforce_customer, $now_subscribed);
					}
				}
			} catch (\Throwable $e) {
				$this->log->write('Salesforce newsletter sync: ' . $e->getMessage());
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
