<?php
namespace Opencart\Catalog\Controller\Common\Schema;

class Category extends \Opencart\System\Engine\Controller {

    public function index(array $products_data = []): string {
        if (empty($products_data)) return '';

        $this->load->model('catalog/product');

        $scheme = (!empty($this->request->server['HTTPS']) && $this->request->server['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host   = $this->request->server['HTTP_HOST'] ?? '';
        $uri    = $this->request->server['REQUEST_URI'] ?? '';
        $page_url = $scheme . $host . $uri;

        $products = $products_data;

        $item_list = [
            '@type' => 'ItemList',
            '@id'   => $page_url . '#itemlist',
            'itemListOrder' => 'https://schema.org/ItemListUnordered',
            'itemListElement' => []
        ];
        $pos = 1;

        foreach ($products as $key => $product) {
            if(isset($product['product_id'])){
                $product_url = $this->url->link('product/product', 'product_id=' . (int)$product['product_id'], true);

                $item_list['itemListElement'][] = [
                    '@type' => 'ListItem',
                    'position' => $pos++,
                    'url' => $product_url,
                    'name' => (string)$product['name']
                ];
            }
        }

        
        $item_list['mainEntityOfPage'] = [
            '@type' => 'CollectionPage',
            '@id' => $page_url . '#collectionpage'
        ];

        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                $item_list
            ]
        ];

        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
