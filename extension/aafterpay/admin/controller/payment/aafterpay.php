<?php



namespace Opencart\Admin\Controller\Extension\Aafterpay\Payment;



class Aafterpay extends \Opencart\System\Engine\Controller

{

    public function index()

    {

        $this->load->language('extension/aafterpay/payment/aafterpay');



        $this->document->setTitle($this->language->get('heading_title'));



        $data['breadcrumbs'] = [];



        $data['breadcrumbs'][] = [

            'text' => $this->language->get('text_home'),

            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])

        ];



        $data['breadcrumbs'][] = [

            'text' => $this->language->get('text_extension'),

            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment')

        ];



        $data['breadcrumbs'][] = [

            'text' => $this->language->get('heading_title'),

            'href' => $this->url->link('extension/aafterpay/payment/aafterpay', 'user_token=' . $this->session->data['user_token'])

        ];



        $data['save'] = $this->url->link('extension/aafterpay/payment/aafterpay|save', 'user_token=' . $this->session->data['user_token']);

        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment');



        $data['payment_aafterpay_mode'] = $this->config->get('payment_aafterpay_mode');



        $data['payment_aafterpay_secret_key'] = $this->config->get('payment_aafterpay_secret_key');



        $data['payment_aafterpay_merchant_id'] = $this->config->get('payment_aafterpay_merchant_id');



        $this->load->model('localisation/geo_zone');

        $data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

        $data['payment_aafterpay_geo_zone_id'] = $this->config->get('payment_aafterpay_geo_zone_id');



        $this->load->model('localisation/order_status');

        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

        $data['payment_aafterpay_order_status_id'] = $this->config->get('payment_aafterpay_order_status_id');



        $data['payment_aafterpay_status'] = $this->config->get('payment_aafterpay_status');



        $data['payment_aafterpay_sort_order'] = $this->config->get('payment_aafterpay_sort_order');



        $data['header'] = $this->load->controller('common/header');

        $data['column_left'] = $this->load->controller('common/column_left');

        $data['footer'] = $this->load->controller('common/footer');



        $this->response->setOutput($this->load->view('extension/aafterpay/payment/aafterpay', $data));

    }



    public function save(): void

    {

        $this->load->language('extension/aafterpay/payment/aafterpay');



        $json = [];



        if (!$this->user->hasPermission('modify', 'extension/aafterpay/payment/aafterpay')) {

            $json['error']['warning'] = $this->language->get('error_permission');

        }



        if (!$json) {



            $this->load->model('setting/setting');



            $this->model_setting_setting->editSetting('payment_aafterpay', $this->request->post);



            $json['success'] = $this->language->get('text_success');



        }



        $this->response->addHeader('Content-Type: application/json');

        $this->response->setOutput(json_encode($json));

    }

    /**
     * Order tab content for Afterpay refund (partial & full).
     * Called from sale/order info when payment is aafterpay.
     */
    public function order(): string {
        $this->load->language('extension/aafterpay/payment/aafterpay');

        $order_id = (int)($this->request->get['order_id'] ?? 0);
        if (!$order_id) {
            return '';
        }

        $this->load->model('sale/order');
        $order_info = $this->model_sale_order->getOrder($order_id);
        if (!$order_info || empty($order_info['payment_method']['code']) || strpos($order_info['payment_method']['code'], 'aafterpay') === false) {
            return '';
        }

        $order_total = (float)$order_info['total'];
        $currency = $order_info['currency_code'];
        $afterpay_order_id = $order_info['afterpay_order_id'] ?? '';
        $refunded = (float)($order_info['afterpay_refunded_amount'] ?? 0);
        $remaining = $order_total - $refunded;
        $can_refund = !empty($afterpay_order_id) && $remaining > 0;

        $data['text_payment_info'] = $this->language->get('text_payment_info');
        $data['text_order_total'] = $this->language->get('text_order_total');
        $data['text_total_refunded'] = $this->language->get('text_total_refunded');
        $data['text_refund_amount'] = $this->language->get('text_refund_amount');
        $data['text_remaining'] = $this->language->get('text_remaining');
        $data['btn_partial_refund'] = $this->language->get('btn_partial_refund');
        $data['btn_full_refund'] = $this->language->get('btn_full_refund');
        $data['text_confirm_refund'] = $this->language->get('text_confirm_refund');
        $data['text_no_afterpay_id'] = $this->language->get('text_no_afterpay_id');
        $data['text_already_fully_refunded'] = $this->language->get('text_already_fully_refunded');

        $data['order_id'] = $order_id;
        $data['order_total'] = $order_total;
        $data['order_total_formatted'] = $this->currency->format($order_total, $currency, 1, true);
        $data['total_refunded'] = $refunded;
        $data['total_refunded_formatted'] = $this->currency->format($refunded, $currency, 1, true);
        $data['remaining'] = $remaining;
        $data['remaining_formatted'] = $this->currency->format($remaining, $currency, 1, true);
        $data['currency'] = $currency;
        $data['can_refund'] = $can_refund;
        $data['afterpay_order_id'] = $afterpay_order_id;
        $data['user_token'] = $this->session->data['user_token'];
        $data['refund_url'] = $this->url->link('extension/aafterpay/payment/aafterpay|refund', 'user_token=' . $this->session->data['user_token']);
        $data['history_url'] = $this->url->link('sale/order.history', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $order_id);

        return $this->load->view('extension/aafterpay/payment/aafterpay_order', $data);
    }

    /**
     * Process partial or full Afterpay refund (AJAX).
     */
    public function refund(): void {
        $this->load->language('extension/aafterpay/payment/aafterpay');

        $json = ['error' => true, 'message' => ''];

        if (!$this->user->hasPermission('modify', 'extension/aafterpay/payment/aafterpay')) {
            $json['message'] = $this->language->get('error_permission');
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }

        $order_id = (int)($this->request->post['order_id'] ?? 0);
        $refund_amount = (float)($this->request->post['refund_amount'] ?? 0);

        if (!$order_id || $refund_amount <= 0) {
            $json['message'] = $this->language->get('error_refund_amount');
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }

        $this->load->model('sale/order');
        $this->load->model('extension/aafterpay/payment/aafterpay');

        $order_info = $this->model_sale_order->getOrder($order_id);
        if (!$order_info) {
            $json['message'] = 'Order not found.';
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }

        $afterpay_order_id = $order_info['afterpay_order_id'] ?? '';
        if ($afterpay_order_id === '') {
            $json['message'] = $this->language->get('text_no_afterpay_id');
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }

        $order_total = (float)$order_info['total'];
        $refunded_so_far = (float)($order_info['afterpay_refunded_amount'] ?? 0);
        $remaining = $order_total - $refunded_so_far;

        if ($refund_amount > $remaining) {
            $json['message'] = $this->language->get('error_refund_exceeds');
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }

        $currency = $order_info['currency_code'];
        $merchant_ref = 'order-' . $order_id . '-refund-' . time();

        $result = $this->model_extension_aafterpay_payment_aafterpay->refund($afterpay_order_id, $refund_amount, $currency, $merchant_ref);

        if (!$result['success']) {
            $json['message'] = $this->language->get('text_refund_failed') . ($result['error'] ?? 'Unknown error');
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }

        $new_total_refunded = $this->model_extension_aafterpay_payment_aafterpay->addRefundedAmount($order_id, $refund_amount);
        $new_remaining = $order_total - $new_total_refunded;

        $comment = $new_remaining > 0
            ? 'Afterpay partial refund: ' . $this->currency->format($refund_amount, $currency, 1, true)
            : 'Afterpay full refund: ' . $this->currency->format($refund_amount, $currency, 1, true);
        $order_status_id = $new_remaining > 0 ? 36 : 11;

        $this->db->query("INSERT INTO " . DB_PREFIX . "order_history (order_id, order_status_id, notify, comment, date_added, user_id) VALUES (" . (int)$order_id . ", " . (int)$order_status_id . ", 0, '" . $this->db->escape($comment) . "', NOW(), " . (int)$this->user->getId() . ")");
        $this->db->query("UPDATE " . DB_PREFIX . "order SET order_status_id = " . (int)$order_status_id . " WHERE order_id = " . (int)$order_id);

        $json['error'] = false;
        $json['message'] = $this->language->get('text_refund_success');
        $json['data'] = [
            'amount' => number_format($refund_amount, 2, '.', ''),
            'total_refunded_formatted' => $this->currency->format($new_total_refunded, $currency, 1, true),
            'remaining_formatted' => $this->currency->format($new_remaining, $currency, 1, true),
            'remaining' => $new_remaining,
            'total_refunded' => $new_total_refunded,
            'refund_status' => $new_remaining <= 0 ? 1 : 0
        ];

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }
}