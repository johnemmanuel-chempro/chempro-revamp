<?php

class ControllerExtensionModuleZipmoney extends Controller
{
    public function index($setting)
    {
        if (!class_exists('ZipmoneyUtil')) {
            require_once(DIR_SYSTEM . 'library/zipmoney_util.php');
        }
        // no way to add defer and async attribute
        // $this->document->addScript('https://static.zipmoney.com.au/lib/js/zm-widget-js/dist/zip-widget.min.js');

        $zipmoney_mode = $this->config->get('payment_zipmoney_mode');
        $data = $setting;
        $environment = ($zipmoney_mode == 'sandbox') ? 'sandbox' : 'production';
        $price = 0;
        $currencyCode = 'AUD';
        $region = 'au';
        $currencySymbol = '$';

        if (isset($this->request->get['product_id'])) {
            // product page
			$product_id = (int)$this->request->get['product_id'];
            $this->load->model('catalog/product');
		    $productData = $this->model_catalog_product->getProduct($product_id);
            if (isset($productData['price'])) {
                $price = $this->tax->calculate($productData['price'], $productData['tax_class_id'], $this->config->get('config_tax'));
            }
            if (isset($productData['special']) && $productData['special'] > 0) {
                $price = $this->tax->calculate($productData['special'], $productData['tax_class_id'], $this->config->get('config_tax'));
            }
		} else {
            // cart detail page
            $totals = array();
            $taxes = $this->cart->getTaxes();
            $total = 0;

            // Because __call can not keep var references so we put them into an array.
            $total_data = array(
                'totals' => &$totals,
                'taxes'  => &$taxes,
                'total'  => &$total
            );

            $this->getTotals($total_data);
            $price = $total_data['total'];
        }
        // load currency symbol
        if (isset($this->session->data['currency'])) {
            $currencyCode = $this->session->data['currency'];
            $currencySymbol = $this->currency->getSymbolLeft($this->session->data['currency'])
                ? $this->currency->getSymbolLeft($this->session->data['currency'])
                : $this->currency->getSymbolRight($this->session->data['currency']);
        }
        // dynamic set region for merchant
        switch($currencyCode) {
            case 'USD':
                $region = 'us';
                break;
            case 'EUR':
            case 'GBP':
                $region = 'gb';
                break;
            case 'NZD':
                $region = 'nz';
                break;
            case 'ZAR':
                $region = 'za';
                break;
            case 'AUD':
            default:
                $region = 'au';
                break;
        }

        $merchant_public_key = ($zipmoney_mode == 'sandbox')
            ? $this->config->get('payment_zipmoney_sandbox_merchant_public_key')
            : $this->config->get('payment_zipmoney_live_merchant_public_key');

        $data['environment'] = $environment;
        $data['merchant_public_key'] = $merchant_public_key;
        $data['price'] = $this->currency->format($price, $currencyCode, '', false);
        $data['currency_symbol'] = $currencySymbol;
        $data['currency_code'] = $currencyCode;
        $data['region'] = $region;

        return $this->load->view('extension/module/zipmoney_widget', $data);
    }

    public function getTotals(&$total_data) {
        $this->load->model('setting/extension');

        $sort_order = array();

        $results = $this->model_setting_extension->getExtensions('total');

        foreach ($results as $key => $value) {
            $sort_order[$key] = $this->config->get('total_' . $value['code'] . '_sort_order');
        }

        array_multisort($sort_order, SORT_ASC, $results);

        foreach ($results as $result) {
            if ($this->config->get('total_' . $result['code'] . '_status')) {
                $this->load->model('extension/total/' . $result['code']);

                // We have to put the totals in an array so that they pass by reference.
                $this->{'model_extension_total_' . $result['code']}->getTotal($total_data);
            }
        }

        $sort_order = array();

        foreach ($total_data['totals'] as $key => &$value) {
            $value['text'] = $this->currency->format($value['value'], $this->session->data['currency']);

            $sort_order[$key] = $value['sort_order'];
        }

        array_multisort($sort_order, SORT_ASC, $total_data['totals']);
    }

    protected function validate()
    {
        return true;
    }
}
