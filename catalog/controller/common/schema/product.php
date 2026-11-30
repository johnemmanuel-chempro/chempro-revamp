<?php
namespace Opencart\Catalog\Controller\Common\Schema;

class Product extends \Opencart\System\Engine\Controller {

    public function index(int $product_id = 0): string {
        if (!$product_id) {
            return '';
        }

       
        $this->load->model('catalog/product');
        $this->load->model('tool/image');

        $product_info = $this->model_catalog_product->getProduct($product_id);

        if (!$product_info) {
            return '';
        }

        $base = rtrim((string)$this->config->get('config_url'), '/');
        $currency = $this->session->data['currency'] ?? $this->config->get('config_currency');


        //url
        $product_url = $this->url->link('product/product', 'product_id=' . (int)$product_id, true);

        //image
        $image = '';
        if (!empty($product_info['image'])) {
            $image = $this->model_tool_image->resize($product_info['image'], 800, 800);
        }

        //description
        $desc = trim(html_entity_decode((string)$product_info['description'], ENT_QUOTES, 'UTF-8'));
        $desc = trim(preg_replace('/\s+/', ' ', strip_tags($desc)));
        if (mb_strlen($desc) > 500) {
            $desc = mb_substr($desc, 0, 500) . '...';
        }

        $price_value = null;

        //price
        if (!empty($product_info['special']) && is_numeric($product_info['special'])) {
            $price_value = (float)$product_info['special'];
        } elseif (!empty($product_info['price']) && is_numeric($product_info['price'])) {
            $price_value = (float)$product_info['price'];
        }

        //availability
        $availability = ((int)$product_info['quantity'] > 0)
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock';

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => $product_url . '#product',
            'name' => (string)$product_info['name'],
            'url'  => $product_url,
        ];

        if ($image) {
            $schema['image'] = [$image];
        }

        if ($desc) {
            $schema['description'] = $desc;
        }

       

        //manufacturer
        $this->load->model('catalog/manufacturer');
        $manufacturer_info = $this->model_catalog_manufacturer->getManufacturer($product_info['manufacturer_id'] ?? 0);

        if (!empty($manufacturer_info)) {
            $schema['brand'] = [
                '@type' => 'Brand',
                'name' => (string)$manufacturer_info['name']
            ];
        }

        //model
        if (!empty($product_info['model'])) {
            $schema['sku'] = (string)$product_info['model'];
        }

        //price
        if ($price_value !== null) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'url' => $product_url,
                'priceCurrency' => $currency,
                'price' => number_format($price_value, 2, '.', ''),
                'availability' => $availability,
                'itemCondition' => 'https://schema.org/NewCondition'
            ];
        }

        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
