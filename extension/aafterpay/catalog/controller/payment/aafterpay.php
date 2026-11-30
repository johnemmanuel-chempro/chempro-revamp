<?php



namespace Opencart\Catalog\Controller\Extension\Aafterpay\Payment;



class Aafterpay extends \Opencart\System\Engine\Controller

{

    public function index(){

        if ($this->config->get('payment_aafterpay_mode') == 0){
            $data['afterpay_script'] = '<script src="https://www-sandbox.secure-afterpay.com.au/afterpay.js" async></script>';
        } else if ($this->config->get('payment_aafterpay_mode') == 1) {
            $data['afterpay_script'] = '<script src="https://www.secure-afterpay.com.au/afterpay.js" async></script>';
        }

        $this->load->language('extension/aafterpay/payment/aafterpay');
        return $this->load->view('extension/aafterpay/payment/aafterpay', $data);

    }



    public function send()
    

    {
        
        $this->load->language('extension/aafterpay/payment/aafterpay');

        $this->load->model('checkout/order');

        $this->load->model('account/order');

        $this->load->model('catalog/product');

        $this->load->model('setting/setting');

        $order_id = $this->session->data['order_id'];

        $order_info = $this->model_checkout_order->getOrder($order_id);

        $products = $this->model_account_order->getProducts($order_id);

        if ($order_info) {

            foreach ($products as $product) {

                $product_details = $this->model_catalog_product->getProduct($product['product_id']);

                $ordered_products[] = array('name' => $product['name'], 'sku' => $order_id, 'quantity' => $product['quantity'], 'price' => array('amount' => number_format((float) $product_details['price'], 2, '.', ''), 'currency' => 'AUD'));

            }

            $total_tax = 0;

            foreach ($this->cart->getTaxes() as $tax) {

                $total_tax = $tax + $total_tax;

            }

            foreach ($ordered_products as $product) {
                $afterpay_items[] = [
                    'name'     => $product['name'],
                    'quantity' => $product['quantity'],
                    'price' => [
                        'amount'   => $product['price']['amount'],
                        'currency' => 'AUD'
                    ]
                ];
            }

            $total_amount = number_format((float) $order_info['total'], 2, '.', '');

            $email = $order_info["email"];

            $first_name = $order_info["firstname"];

            $last_name = $order_info["lastname"];



            $payment_address = $order_info["payment_address_1"];

            $payment_city = $order_info["payment_city"];

            $payment_zone = $order_info["payment_zone"];

            $payment_postcode = $order_info["payment_postcode"];

            $payment_countryCode = $order_info["payment_iso_code_2"];



            $shipping_address = $order_info["shipping_address_1"];

            $shipping_city = $order_info["shipping_city"];

            $shipping_zone = $order_info["shipping_zone"];

            $shipping_postcode = $order_info["shipping_postcode"];

            $shipping_countryCode = $order_info["shipping_iso_code_2"];



            $afterpay_status = $this->config->get('payment_aafterpay_status');

            $merchant_id  = $this->config->get('payment_aafterpay_merchant_id');

            $secret_key = $this->config->get('payment_aafterpay_secret_key');
			
            if ($afterpay_status == 1) {

                // --------------------------------------------------
                // 1. Decide API endpoint (Sandbox / Live)
                // --------------------------------------------------
                if ($this->config->get('payment_aafterpay_mode') != 1) {
                    // Sandbox
                    $api_path = 'https://api-sandbox.secure-afterpay.com.au/v1/orders';
                } else {
                    // Live
                    $api_path = 'https://api.secure-afterpay.com.au/v1/orders';
                }
            
                // --------------------------------------------------
                // 2. Build payload safely (NO string JSON!)
                // --------------------------------------------------
                $payload = [
                    'totalAmount' => [
                        'amount'   => number_format($total_amount, 2, '.', ''),
                        'currency' => 'AUD'
                    ],
            
                    'items' => $afterpay_items, // MUST be an array
            
                    'consumer' => [
                        'givenNames' => $first_name,
                        'surname'   => $last_name,
                        'email'     => $email
                    ],
            
                    'billing' => [
                        'name'        => $first_name . ' ' . $last_name,
                        'line1'       => $shipping_address,
                        'suburb'      => $payment_city,
                        'state'       => $payment_zone,
                        'postcode'    => $shipping_postcode,
                        'countryCode' => $shipping_countryCode
                    ],
            
                    'shipping' => [
                        'name'        => $first_name . ' ' . $last_name,
                        'line1'       => $shipping_address,
                        'suburb'      => $shipping_city,
                        'state'       => $shipping_zone,
                        'postcode'    => $shipping_postcode,
                        'countryCode' => $shipping_countryCode
                    ],
            
                    'merchant' => [
                        'redirectConfirmUrl' => $this->url->link(
                            'extension/aafterpay/payment/aafterpay|ProcessMoney',
                            '',
                            true
                        ),
                        'redirectCancelUrl' => $this->url->link(
                            'extension/aafterpay/payment/aafterpay|cancel',
                            '',
                            true
                        )
                    ],
            
                    'merchantReference' => (string)$order_id,
            
                    'taxAmount' => [
                        'amount'   => number_format($total_tax, 2, '.', ''),
                        'currency' => 'AUD'
                    ]
                ];
            
                // --------------------------------------------------
                // 3. Init CURL
                // --------------------------------------------------
                $ch = curl_init($api_path);
            
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => json_encode($payload),
                    CURLOPT_USERPWD        => $merchant_id . ':' . $secret_key,
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/json; charset=utf-8'
                    ],
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_SSL_VERIFYPEER => 1,
                    CURLOPT_TIMEOUT        => 30
                ]);
            
                // --------------------------------------------------
                // 4. Execute request
                // --------------------------------------------------
                $result = curl_exec($ch);
            
                if ($result === false) {
                    $error = curl_error($ch);
                    curl_close($ch);
                    exit('Afterpay CURL Error: ' . $error);
                }
            
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
            
                // --------------------------------------------------
                // 5. Decode response
                // --------------------------------------------------
                $response = json_decode($result, true);
            
                if ($http_code !== 200 && $http_code !== 201) {
                    exit('Afterpay API Error (' . $http_code . '): ' . $result);
                }
            
                // --------------------------------------------------
                // 6. Save token & return it
                // --------------------------------------------------
                if (!empty($response['token'])) {
            
                    $afterpay_token = $response['token'];
            
                    $this->db->query(
                        "UPDATE " . DB_PREFIX . "order 
                         SET afterpay_token = '" . $this->db->escape($afterpay_token) . "' 
                         WHERE order_id = " . (int)$order_id
                    );

                    
            
                    echo $afterpay_token;
                    exit;
                }
             
                exit('Afterpay error: Token not returned');
            }

        }

    }



    public function ProcessMoney()

    {

        $token = $_GET['orderToken'];

        $status = $_GET['status'];

        $this->load->model('setting/setting');

        if ($status == 'SUCCESS') {

            $afterpay_status = $this->config->get('payment_aafterpay_status');

            $marchat_id = $this->config->get('payment_aafterpay_merchant_id');

            $secret_key = $this->config->get('payment_aafterpay_secret_key');

            if ($afterpay_status == 1) {

                if ($this->config->get('payment_aafterpay_mode') == 0) {

                    $api_path = 'https://api-sandbox.secure-afterpay.com.au/v1/payments/capture';

                } else {

                    $api_path = 'https://api.secure-afterpay.com.au/v1/payments/capture';

                }

                $ch = curl_init($api_path);

                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");

                curl_setopt($ch, CURLOPT_USERPWD, "$marchat_id:$secret_key");

                curl_setopt($ch, CURLOPT_POST, 1);

                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

                curl_setopt($ch, CURLOPT_POSTFIELDS, '{

              "token" : "' . $token . '"

              }');

                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

                curl_setopt($ch, CURLOPT_HEADER, false);

                curl_setopt($ch, CURLOPT_HTTPHEADER, array(

                    'Content-Type: application/json; charset=utf-8'

                )

                );

                $result = curl_exec($ch);

                curl_close($ch);

                $data_result = json_decode($result);



                if (isset($data_result->errorCode) && $data_result->errorCode == 'declined')

                    $this->decline();

                if (isset($data_result->status) && $data_result->status == 'APPROVED'){
                        $this->load->model('checkout/order');
                		$this->model_checkout_order->editOrderStatusId($this->session->data['order_id'], $this->config->get('payment_aafterpay_order_status_id'));
                        $this->model_checkout_order->addHistory(
                			$this->session->data['order_id'],
                			$this->config->get('payment_aafterpay_order_status_id'),
                			'',
                			true
                		);

                        // Store Afterpay payment/order ID for refunds in admin
                        $afterpay_order_id = isset($data_result->id) ? $data_result->id : (isset($data_result->orderId) ? $data_result->orderId : '');
                        if ($afterpay_order_id !== '') {
                            $this->db->query("UPDATE " . DB_PREFIX . "order SET afterpay_order_id = '" . $this->db->escape($afterpay_order_id) . "' WHERE order_id = " . (int)$this->session->data['order_id']);
                        }

                    $this->response->redirect($this->url->link('checkout/success', '', true));
                }
            } else {

                $this->response->redirect($this->url->link('checkout/checkout', '', true));

            }

        } else {

            $this->response->redirect($this->url->link('checkout/checkout', '', true));

        }

    }



    public function confirm(){
  
		$this->load->model('checkout/order');
		$this->model_checkout_order->editOrderStatusId($this->session->data['order_id'], $this->config->get('payment_aafterpay_order_status_id'));
        $this->model_checkout_order->addHistory(
			$this->session->data['order_id'],
			$this->config->get('payment_aafterpay_order_status_id'),
			'',
			false
		);
    }



    public function decline(){
        $this->response->redirect($this->url->link('checkout/checkout', '', true));
    }



    public function cancel(){
        $this->response->redirect($this->url->link('checkout/checkout', '', true));
    }

}