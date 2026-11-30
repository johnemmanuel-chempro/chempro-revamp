<?php
namespace Opencart\Admin\Controller\Catalog;

class Catalogue extends \Opencart\System\Engine\Controller {
	private array $error = [];

	public function index(): void {

		$this->load->language('catalog/catalogue');
		$this->load->model('setting/setting');

		$data['heading_title'] = $this->language->get('heading_title');
		$data['error_warning'] = $this->error['warning'] ?? '';
		$data['success'] = $this->session->data['success'] ?? '';

		unset($this->session->data['success']);

		$token = $this->session->data['user_token'];

		$data['breadcrumbs'] = [
			[
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/dashboard', 'user_token=' . $token)
			],
			[
				'text' => $data['heading_title'],
				'href' => $this->url->link('catalog/catalogue', 'user_token=' . $token)
			]
		];

		$data['action'] = $this->url->link('catalog/catalogue', 'user_token=' . $token);

		$settings = $this->model_setting_setting->getSetting('catalogue');

		$data['pdf_upload_date_start'] = $this->request->post['pdf_upload_date_start']
			?? ($settings['catalogue_start_date'] ?? '');

		$data['pdf_upload_date_end'] = $this->request->post['pdf_upload_date_end']
			?? ($settings['catalogue_end_date'] ?? '');

		/* ======================
		   Handle POST
		====================== */
		if ($this->request->server['REQUEST_METHOD'] === 'POST') {

			$save = [
				'catalogue_start_date' => $data['pdf_upload_date_start'],
				'catalogue_end_date'   => $data['pdf_upload_date_end']
			];

			/* PDF Upload */
			if (!empty($this->request->files['pdf_upload']['name'])) {

				$file = $this->request->files['pdf_upload'];
				$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

				if ($ext === 'pdf') {
					$filename = uniqid('catalogue_', true) . '.pdf';
					move_uploaded_file($file['tmp_name'], DIR_STORAGE . 'upload/' . $filename);
					$save['catalogue_pdf'] = $filename;
				} else {
					$this->error['warning'] = 'Invalid file type. PDF only.';
				}
			} else {
				$save['catalogue_pdf'] = $settings['catalogue_pdf'];
			}

			if (!$this->error) {
				$this->model_setting_setting->editSetting('catalogue', $save);
				$this->session->data['success'] = $this->language->get('text_success');
				$this->response->redirect($this->url->link('catalog/catalogue', 'user_token=' . $token));
			}
		}

		$data['catalogue_pdf'] = $this->url->link(
			'catalog/catalogue.getPdf',
			'user_token=' . $token
		);

		$data['filename'] = !empty($settings['catalogue_pdf'])
			? DIR_STORAGE . 'upload/' . $settings['catalogue_pdf']
			: '';

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput(
			$this->load->view('catalog/catalogue', $data)
		);
	}

	public function getPdf(): void {
		$this->load->model('setting/setting');

		$settings = $this->model_setting_setting->getSetting('catalogue');
		$filename = $settings['catalogue_pdf'] ?? '';

		$file = 'storage_pharmacydirect/cache/pdf/' . $filename;

		if (is_file($file)) {
			$this->response->addHeader('Content-Type: application/pdf');
			$this->response->addHeader('Content-Disposition: inline; filename="' . basename($file) . '"');
			$this->response->addHeader('Content-Length: ' . filesize($file));
			readfile($file);
			exit;
		}

		//$this->response->setStatus(404);
		$this->response->setOutput('File not found.');
	}
}
