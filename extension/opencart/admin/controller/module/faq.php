<?php
namespace Opencart\Admin\Controller\Extension\Opencart\Module;

class Faq extends \Opencart\System\Engine\Controller {

    public function index(): void {

        $this->document->addScript('view/javascript/ckeditor/ckeditor.js');
		$this->document->addScript('view/javascript/ckeditor/adapters/jquery.js');

        $this->load->language('extension/opencart/module/faq');
        $this->document->setTitle($this->language->get('heading_title'));

        $this->load->model('setting/module');

        $module_id = isset($this->request->get['module_id']) ? (int)$this->request->get['module_id'] : 0;

        // Load module instance settings (oc_module)
        if ($module_id && $this->request->server['REQUEST_METHOD'] !== 'POST') {
            $module_info = $this->model_setting_module->getModule($module_id);
        } else {
            $module_info = [];
        }


        // Breadcrumbs
        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')
        ];

        $args = 'user_token=' . $this->session->data['user_token'];
        if ($module_id) {
            $args .= '&module_id=' . $module_id;
        }

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/opencart/module/faq', $args)
        ];

        $data['save'] = $this->url->link('extension/opencart/module/faq.save', $args);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

        $data['module_id'] = $module_id;

        // Single-language values (POST > module_info > default)
        $data['name'] = $this->request->post['name'] ?? ($module_info['name'] ?? $this->language->get('heading_title'));
        $data['status'] = $this->request->post['status'] ?? ($module_info['status'] ?? 0);

        $data['module_title'] = $this->request->post['module_title'] ?? ($module_info['module_title'] ?? '');
        $data['faqs'] = $this->request->post['faqs'] ?? ($module_info['faqs'] ?? []);

        // Common parts
        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/opencart/module/faq', $data));
    }

    public function save(): void {
        $this->load->language('extension/opencart/module/faq');

        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/opencart/module/faq')) {
            $json['error'] = $this->language->get('error_permission');
        }

        if (!$json) {
            $this->load->model('setting/module');

            // IMPORTANT: get module_id from GET or POST (AJAX sometimes drops GET)
            $module_id = 0;
            if (isset($this->request->get['module_id'])) {
                $module_id = (int)$this->request->get['module_id'];
            } elseif (isset($this->request->post['module_id'])) {
                $module_id = (int)$this->request->post['module_id'];
            }

            $post = $this->request->post;

            $save = [];
            $save['name'] = $post['name'] ?? 'FAQ';
            $save['status'] = (int)($post['status'] ?? 0);
            $save['module_title'] = $post['module_title'] ?? '';
            $save['faqs'] = $post['faqs'] ?? [];

            if (!$module_id) {
                $module_id = $this->model_setting_module->addModule('opencart.faq', $save);
            } else {
                $this->model_setting_module->editModule($module_id, $save);
            }

            $json['success'] = $this->language->get('text_success');
            $json['module_id'] = $module_id;
            
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }
}
