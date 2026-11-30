<?php
namespace Opencart\Catalog\Controller\Extension\Opencart\Feed;

class GoogleBase extends \Opencart\System\Engine\Controller {

    public function index(): void {
        $file = DIR_STORAGE . 'feed/google_base.xml';
    
        if (!file_exists($file)) {
            $this->response->addHeader('Content-Type: text/plain');
            $this->response->setOutput('Feed not ready. Please try later.');
            return;
        }
    
        $last_modified = gmdate('D, d M Y H:i:s', filemtime($file)) . ' GMT';
        $etag = '"' . md5_file($file) . '"';
    
        // Check If-Modified-Since / ETag
        if (
            (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && $_SERVER['HTTP_IF_MODIFIED_SINCE'] === $last_modified) ||
            (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === $etag)
        ) {
            header('HTTP/1.1 304 Not Modified');
            exit;
        }
    
        $this->response->addHeader('Content-Type: application/xml; charset=UTF-8');
        $this->response->addHeader('Last-Modified: ' . $last_modified);
        $this->response->addHeader('ETag: ' . $etag);
        $this->response->addHeader('Cache-Control: public, max-age=3600');
    
        $this->response->setOutput(file_get_contents($file));
    }

    /**
     * Remove products that must not appear in Google Merchant / policy-sensitive feeds.
     */
    private function filterProductsForGoogleFeed(array $products, array $product_categories): array {
        $excluded_categories = [144 => true];
        $flag_fields = [
            'prescription',
            'admin_only_product',
            'compounding',
            'animal_prescription',
            'freebie',
            'dangerous_good_exclude',
            'nicotine_vaping',
            'nicotine_replacement',
            'smoking_cessation_device',
        ];

        return array_values(array_filter($products, function (array $product) use ($product_categories, $excluded_categories, $flag_fields): bool {
            $pid = (int)$product['product_id'];
            if ((int)($product['prescription_type_id'] ?? 0) === 8) {
                return false;
            }
            foreach ($flag_fields as $field) {
                if ((int)($product[$field] ?? 0) === 1) {
                    return false;
                }
            }
            foreach ($product_categories[$pid] ?? [] as $cat_id) {
                if (isset($excluded_categories[(int)$cat_id])) {
                    return false;
                }
            }

            return true;
        }));
    }

    private function clean_string($str) {
        $str = html_entity_decode($str, ENT_QUOTES, 'UTF-8');
        $str = str_replace('<', ' <', $str);
        $str = strip_tags($str);
        $str = htmlspecialchars($str, ENT_NOQUOTES, 'UTF-8');
        $str = preg_replace('/\s+/', ' ', $str);
        $str = trim($str);
        return $str;
    }

    /**
     * Build Google sale_price_effective_date (ISO 8601 start/end).
     * Only when both date_start and date_end are real dates.
     */
    private function formatSalePriceEffectiveDate(string $date_start, string $date_end): string {
        if ($date_start === '' || $date_start === '0000-00-00' || $date_end === '' || $date_end === '0000-00-00') {
            return '';
        }

        try {
            $tz_name = (string)($this->config->get('date_timezone') ?: 'Australia/Sydney');
            $tz = new \DateTimeZone($tz_name);
            $start = new \DateTime($date_start . ' 00:00:00', $tz);
            $end = new \DateTime($date_end . ' 23:59:00', $tz);

            if ($start > $end) {
                return '';
            }

            return $start->format('Y-m-d\TH:iO') . '/' . $end->format('Y-m-d\TH:iO');
        } catch (\Exception $e) {
            return '';
        }
    }


    public function generate(): void {
        $log = new \Opencart\System\Library\Log('cron.log');
        $started_at = microtime(true);
        $log->write('[google_base] generate started');

        $this->load->model('catalog/product');
        $this->load->model('catalog/manufacturer');
        $this->load->model('tool/image');
        $this->load->model('extension/opencart/feed/google_base');
    
        $file = DIR_STORAGE . 'feed/google_base.xml';
    
        // Ensure feed folder exists
        if (!is_dir(DIR_STORAGE . 'feed')) {
            mkdir(DIR_STORAGE . 'feed', 0755, true);
        }
    
        $filter_data = [
            'start' => 0,
            'limit' => 20000
        ];
    
        $products = $this->model_catalog_product->getProducts($filter_data);
        $initial_count = count($products);
        $product_ids = array_column($products, 'product_id');

        // Batch load product→categories first (needed for category-based exclusions)
        $product_categories = $this->model_extension_opencart_feed_google_base->getProductToCategoriesBatch($product_ids);
        $products = $this->filterProductsForGoogleFeed($products, $product_categories);
        $filtered_count = count($products);
        $product_ids = array_column($products, 'product_id');
    
        // Preload manufacturers (1 query instead of N)
        $manufacturers = [];
        foreach ($this->model_catalog_manufacturer->getManufacturers([]) as $m) {
            $manufacturers[(int)$m['manufacturer_id']] = $m['name'] ?? '';
        }
    
        // Batch load EAN/MPN (1 query instead of 2N)
        $product_codes = $this->model_extension_opencart_feed_google_base->getProductCodesBatch($product_ids);

        // Sale prices including expired specials (date filters ignored for feed only)
        $sale_prices = $this->model_extension_opencart_feed_google_base->getSalePricesBatch($product_ids);
    
        $all_category_ids = [];
        foreach ($products as $p) {
            $pid = (int)$p['product_id'];
            foreach ($product_categories[$pid] ?? [] as $cid) {
                $all_category_ids[] = (int)$cid;
            }
        }
        $all_category_ids = array_unique($all_category_ids);
        $category_paths = $this->model_extension_opencart_feed_google_base->getCategoryPathStrings($all_category_ids);
        $category_to_google = $this->model_extension_opencart_feed_google_base->getCategoryToGoogleBaseCategoryBatch($all_category_ids);
    
        // Currency (computed once)
        $allowed = ['USD','EUR','GBP','AUD'];
        if (!empty($this->session->data['currency']) && in_array($this->session->data['currency'], $allowed)) {
            $currency_code  = $this->session->data['currency'];
            $currency_value = $this->currency->getValue($currency_code);
        } else {
            $currency_code  = 'USD';
            $currency_value = $this->currency->getValue('USD');
        }
    
        // Stream to file (lower memory for large catalogs)
        $fp = fopen($file, 'w');
        if ($fp === false) {
            $log->write('[google_base] generate failed: unable to open feed file for writing: ' . $file);
            $this->response->setOutput('Failed to generate feed.');
            return;
        }
        fwrite($fp, '<?xml version="1.0" encoding="UTF-8"?>' . "\n");
        fwrite($fp, '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n");
        fwrite($fp, '<channel>' . "\n");
        fwrite($fp, '<title>' . htmlspecialchars($this->config->get('config_name')) . '</title>' . "\n");
        fwrite($fp, '<link>' . HTTP_SERVER . '</link>' . "\n");
        fwrite($fp, '<description>Google Product Feed</description>' . "\n");
    
        foreach ($products as $product) {
            $pid = (int)$product['product_id'];
            $manufacturer_name = $manufacturers[$product['manufacturer_id']] ?? '';
            $codes = $product_codes[$pid] ?? ['ean' => '', 'mpn' => ''];
            $ean = $codes['ean'] ?? '';
            $mpn = $codes['mpn'] ?? '';
    
            $item = '<item>' . "\n";
            $item .= '<title><![CDATA[' . $this->clean_string($product['name']) . ']]></title>' . "\n";
            $item .= '<link>' . $this->url->link('product/product', 'product_id=' . $product['product_id']) . '</link>' . "\n";
            $item .= '<description><![CDATA[' . $this->clean_string($product['description']) . ']]></description>' . "\n";
            if (!empty($manufacturer_name)) {
                $item .= '<g:brand><![CDATA[' . $this->clean_string($manufacturer_name) . ']]></g:brand>' . "\n";
            }
            $item .= '<g:condition>new</g:condition>' . "\n";
            $item .= '<g:id>' . $product['product_id'] . '</g:id>' . "\n";
            if (!empty($product['location'])) {
                $item .= '<g:warehouse_location>' . $this->clean_string($product['location']) . '</g:warehouse_location>' . "\n";
            }
            if (!empty($product['prescription_type_id'])) {
                $item .= '<g:prescription_type>S' . $this->clean_string($product['prescription_type_id']) . '</g:prescription_type>' . "\n";
            }
            if (!empty($product['retail_price'])) {
                $item .= '<g:rrp>' . $this->clean_string($product['retail_price']) . '</g:rrp>' . "\n";
            }
            if (!empty($product['image'])) {
                $item .= '<g:image_link>' . HTTP_SERVER . 'image/' . $product['image'] . '</g:image_link>' . "\n";
            } else {
                $item .= '<g:image_link></g:image_link>' . "\n";
            }
            $item .= '<g:model_number>' . $product['model'] . '</g:model_number>' . "\n";
            if (!empty($mpn)) {
                $item .= '<g:mpn><![CDATA[' . $mpn . ']]></g:mpn>' . "\n";
            } else {
                $item .= '<g:identifier_exists>false</g:identifier_exists>' . "\n";
            }
            if (!empty($ean)) {
                $item .= '<g:ean>' . $ean . '</g:ean>' . "\n";
            }
            // Regular price always in g:price; special/discount (incl. expired) in g:sale_price
            $price = $this->tax->calculate((float)$product['price'], $product['tax_class_id']);
            $item .= '<g:price>' . $this->currency->format($price, $currency_code, $currency_value, false) . '</g:price>' . "\n";

            $sale = $sale_prices[$pid] ?? null;
            $sale_amount = (float)($sale['amount'] ?? 0);
            if ($sale_amount > 0) {
                $sale_price = $this->tax->calculate($sale_amount, $product['tax_class_id']);
                $item .= '<g:sale_price>' . $this->currency->format($sale_price, $currency_code, $currency_value, false) . '</g:sale_price>' . "\n";

                $effective_date = $this->formatSalePriceEffectiveDate(
                    (string)($sale['date_start'] ?? ''),
                    (string)($sale['date_end'] ?? '')
                );
                if ($effective_date !== '') {
                    $item .= '<g:sale_price_effective_date>' . $effective_date . '</g:sale_price_effective_date>' . "\n";
                }
            }
            $item .= '<g:unit_cost>' . ($product['unit_cost'] ?? '') . '</g:unit_cost>' . "\n";
            $google_product_category = '';
            foreach ($product_categories[$pid] ?? [] as $cat_id) {
                if (isset($category_to_google[$cat_id])) {
                    $google_product_category = (string)$category_to_google[$cat_id];
                    break;
                }
            }
            $item .= '<g:google_product_category>' . $google_product_category . '</g:google_product_category>' . "\n";
            foreach ($product_categories[$pid] ?? [] as $cat_id) {
                $path_str = $category_paths[$cat_id] ?? '';
                if ($path_str !== '') {
                    $item .= '<g:product_type><![CDATA[' . $path_str . ']]></g:product_type>' . "\n";
                }
            }
            $item .= '<g:quantity>' . $product['quantity'] . '</g:quantity>' . "\n";
            $item .= '<g:weight>' . str_replace('kg', ' kg', $this->weight->format($product['weight'], $product['weight_class_id'])) . '</g:weight>' . "\n";
            $item .= '<g:availability><![CDATA[' . ($product['quantity'] ? 'in stock' : 'out of stock') . ']]></g:availability>' . "\n";
            $item .= '</item>' . "\n";
            fwrite($fp, $item);
        }
    
        fwrite($fp, '</channel>' . "\n");
        fwrite($fp, '</rss>');
        fclose($fp);
        $elapsed = round(microtime(true) - $started_at, 3);
        $log->write('[google_base] generate completed: total=' . $initial_count . ', included=' . $filtered_count . ', file=' . $file . ', seconds=' . $elapsed);
    
        $this->response->setOutput('Feed generated successfully.');
    }
}
