<?php
namespace Opencart\Catalog\Controller\Common\Schema;

class Organization extends \Opencart\System\Engine\Controller {

    public function index(): string {
        $this->load->model('localisation/country');
        $this->load->model('localisation/zone');
        $this->load->model('tool/image');

        $base = rtrim((string)$this->config->get('config_url'), '/');

        // Build current URL
        $scheme = (!empty($this->request->server['HTTPS']) && $this->request->server['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host   = $this->request->server['HTTP_HOST'] ?? parse_url($base, PHP_URL_HOST);
        $uri    = $this->request->server['REQUEST_URI'] ?? '/';
        $current_url = $scheme . $host . $uri;

        $route = isset($this->request->get['route']) ? (string)$this->request->get['route'] : 'common/home';

        $store_name   = (string)$this->config->get('config_name');
        $logo_path    = (string)$this->config->get('config_logo');
        $telephone    = (string)$this->config->get('config_telephone');
        $email        = (string)$this->config->get('config_email');
        $address_raw  = (string)$this->config->get('config_address');
        $country_id   = (int)$this->config->get('config_country_id');
        $zone_id      = (int)$this->config->get('config_zone_id');
        $postcode     = (string)$this->config->get('config_postcode');

        // Country and region names
        $country_info = $this->model_localisation_country->getCountry($country_id);
        $country_name = $country_info['name'] ?? '';

        $zone_info = $this->model_localisation_zone->getZone($zone_id);
        $zone_name = $zone_info['name'] ?? '';

        // Language code
        $lang_code = (string)$this->config->get('config_language');
        $in_language = '';
        if ($lang_code) {
            $parts = explode('-', $lang_code);
            $in_language = count($parts) === 2
                ? strtolower($parts[0]) . '-' . strtoupper($parts[1])
                : $lang_code;
        }

        // Address
        $postal_address = [
            '@type' => 'PostalAddress',
            'streetAddress' => trim((string)$address_raw),
            'addressRegion' => $zone_name ?: null,
            'postalCode' => $postcode ?: null,
            'addressCountry' => $country_info['iso_code_2'] ?: null
        ];

        // Logo object
        $logo_url = $logo_path ? ($base . '/image/' . ltrim($logo_path, '/')) : '';
        $logo_object = $logo_url ? [
            '@type' => 'ImageObject',
            '@id'   => $base . '/#logo',
            'url'   => $logo_url,
            'contentUrl' => $logo_url,
            'caption' => $store_name . ' logo'
        ] : null;

        // Social links
        $same_as = [
            "https://www.facebook.com/pharmacydirectau",
            "https://www.instagram.com/pharmacydirectau"
        ];

        // Organization 
        $organization = [
            '@type' => 'Organization',
            '@id'   => $base . '/#organization',
            'name'  => $store_name,
            'url'   => $base . '/',
            'description' => $store_name . ' is an online store providing health and wellness products.',
            'logo'  => $logo_object ? ['@id' => $logo_object['@id']] : null,
            'email' => $email ?: null,
            'telephone' => $telephone ?: null,
            'address' => $postal_address,
            'contactPoint' => [
                [
                    '@type' => 'ContactPoint',
                    'telephone' => $telephone ?: null,
                    'email' => $email ?: null,
                    'contactType' => 'customer support',
                    'areaServed' => $country_name ?: null,
                    'availableLanguage' => $in_language ? [$in_language] : null
                ]
            ],
            'sameAs' => array_values(array_filter($same_as))
        ];

        // WebSite
        $website = [
            '@type' => 'WebSite',
            '@id'   => $base . '/#website',
            'url'   => $base . '/',
            'name'  => $store_name,
            'publisher' => ['@id' => $base . '/#organization'],
            'inLanguage' => $in_language ?: null,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $base . '/index.php?route=product/search&search={search_term_string}',
                'query-input' => 'required name=search_term_string'
            ]
        ];

        // Store
        $store = [
            '@type' => 'Store',
            '@id'   => $base . '/#store',
            'name'  => $store_name,
            'url'   => $base . '/',
            'telephone' => $telephone ?: null,
            'parentOrganization' => ['@id' => $base . '/#organization'],
            'address' => $postal_address,
            'areaServed' => $country_name ? [
                '@type' => 'Country',
                'name' => $country_name
            ] : null
        ];

        //page type
        $page_type = 'WebPage';
        $page_id_suffix = 'webpage';

        if ($route === 'information/contact') {
            $page_type = 'ContactPage';
            $page_id_suffix = 'contactpage';
        } elseif ($route === 'product/category') {
            $page_type = 'CollectionPage';
            $page_id_suffix = 'collectionpage';
        } elseif ($route === 'product/search') {
            $page_type = 'SearchResultsPage';
            $page_id_suffix = 'searchresultspage';
        } elseif ($route === 'common/blog') {
            $page_type = 'CollectionPage';
            $page_id_suffix = 'collectionpage';
        } elseif ($route === 'cms/blog.info' && isset($this->request->get['article_id'])) {
            $page_type = 'WebPage';
            $page_id_suffix = 'webpage';
        }

        /**
         * primaryImageOfPage (dynamic)
         * - default to logo
         * - product: product image
         * - category: category image
         * - blog post: article image
         */
        $primary_image_url = $logo_url ?: '';

        // Product page image
        if ($route === 'product/product' && isset($this->request->get['product_id'])) {
            $this->load->model('catalog/product');

            $p = $this->model_catalog_product->getProduct((int)$this->request->get['product_id']);
            if (!empty($p['image'])) {
                $primary_image_url = $this->model_tool_image->resize($p['image'], 1200, 1200);
            }
        }

        // Category page image
        if ($route === 'product/category' && isset($this->request->get['path'])) {
            $this->load->model('catalog/category');

            $parts = explode('_', (string)$this->request->get['path']);
            $category_id = (int)end($parts);
            $cat = $this->model_catalog_category->getCategory($category_id);

            if (!empty($cat['image'])) {
                $primary_image_url = $this->model_tool_image->resize($cat['image'], 1200, 630);
            }
        }

        // Blog post image
        $article = null;
        if ($route === 'cms/blog.info' && isset($this->request->get['article_id'])) {
            $this->load->model('cms/article');
            $article = $this->model_cms_article->getArticle((int)$this->request->get['article_id']);

            if (!empty($article['image'])) {
                $primary_image_url = $this->model_tool_image->resize($article['image'], 1200, 630);
            }
        }

        $page_image_object = $primary_image_url ? [
            '@type' => 'ImageObject',
            '@id'   => $current_url . '#primaryimage',
            'url'   => $primary_image_url,
            'contentUrl' => $primary_image_url
        ] : null;

        
        $webpage = [
            '@type' => $page_type,
            '@id'   => $current_url . '#' . $page_id_suffix,
            'url'   => $current_url,
            'name'  => $store_name,
            'isPartOf' => ['@id' => $base . '/#website'],
            'about' => ['@id' => $base . '/#organization'],
            'inLanguage' => $in_language ?: null,
            'primaryImageOfPage' => $page_image_object ? ['@id' => $page_image_object['@id']] : null
        ];

        //blog post page
        $blog_posting = null;
        if ($route === 'cms/blog.info' && !empty($article)) {
            $headline = (string)($article['title'] ?? $article['name'] ?? '');
            $desc_raw = (string)($article['description'] ?? $article['intro'] ?? '');
            $desc = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($desc_raw, ENT_QUOTES, 'UTF-8'))));
            if ($desc && mb_strlen($desc) > 200) {
                $desc = mb_substr($desc, 0, 200) . '...';
            }

            $date_published = '';
            if (!empty($article['date_added'])) {
                $date_published = date('Y-m-d', strtotime($article['date_added']));
            } elseif (!empty($article['date_published'])) {
                $date_published = date('Y-m-d', strtotime($article['date_published']));
            }

            $date_modified = '';
            if (!empty($article['date_modified'])) {
                $date_modified = date('Y-m-d', strtotime($article['date_modified']));
            }

            $blog_posting = [
                '@type' => 'BlogPosting',
                '@id'   => $current_url . '#blogposting',
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id'   => $current_url . '#webpage'
                ],
                'headline' => $headline ?: null,
                'description' => $desc ?: null,
                'image' => $primary_image_url ? [$primary_image_url] : null,
                'datePublished' => $date_published ?: null,
                'dateModified' => $date_modified ?: null,
                'author' => ['@id' => $base . '/#organization'],
                'publisher' => ['@id' => $base . '/#organization']
            ];

            // Optional: declare that this page is “about” this BlogPosting
            $webpage['mainEntity'] = ['@id' => $blog_posting['@id']];
        }

        //product page
        if ($route === 'product/product' && isset($this->request->get['product_id'])) {
            $product_id = (int)$this->request->get['product_id'];
            $product_url = $this->url->link('product/product', 'product_id=' . $product_id, true);
            $webpage['mainEntity'] = ['@id' => $product_url . '#product'];
        }

        // Build graph and clean nulls
        $graph = [
            $organization,
            $website,
            $store,
            $webpage,
            $logo_object,
            $page_image_object,
            $blog_posting
        ];

        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => $this->clean_graph($graph)
        ];

        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Remove null/empty values and drop null nodes from graph.
     */
    private function clean_graph(array $graph): array {
        $out = [];
        foreach ($graph as $node) {
            if (!is_array($node)) continue;
            $node = $this->clean_array($node);
            if (!empty($node)) $out[] = $node;
        }
        return $out;
    }

    private function clean_array(array $arr): array {
        foreach ($arr as $k => $v) {
            if (is_array($v)) {
                $v = $this->clean_array($v);
                if ($v === []) {
                    unset($arr[$k]);
                } else {
                    $arr[$k] = $v;
                }
            } else {
                if ($v === null || $v === '') {
                    unset($arr[$k]);
                }
            }
        }
        return $arr;
    }
}
