<?php
namespace Opencart\Catalog\Controller\Common\Schema;

class Breadcrumb extends \Opencart\System\Engine\Controller {

    /**
     * @param array $breadcrumbs Expecting OC breadcrumb array:
     *  [
     *    ['text' => 'Home', 'href' => '...'],
     *    ...
     *  ]
     */
    public function index(array $breadcrumbs = []): string {
        if (empty($breadcrumbs) || !is_array($breadcrumbs)) {
            return '';
        }

        $items = [];
        $pos = 1;

        foreach ($breadcrumbs as $crumb) {
            if (empty($crumb['text']) || empty($crumb['href'])) {
                continue;
            }

            $items[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => trim(strip_tags(html_entity_decode((string)$crumb['text'], ENT_QUOTES, 'UTF-8'))),
                'item' => (string)$crumb['href']
            ];
        }

        if (!$items) {
            return '';
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            '@id' => $items[count($items) - 1]['item'] . '#breadcrumb',
            'itemListElement' => $items
        ];

        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
