<?php
namespace Opencart\Catalog\Model\Extension\Opencart\Feed;

class GoogleBase extends \Opencart\System\Engine\Model {

    public function getFeedProducts(int $start = 0, int $limit = 1000): array {
        $sql = "
            SELECT
            p.product_id,
            pd.name,
            pd.description,
            m.name AS manufacturer,
            p.model,
            p.price AS base_price,
            p.quantity,
            p.image,
            p.weight,
            p.weight_class_id,
            p.tax_class_id,

            (
                SELECT
                    CASE
                        WHEN d.type = 'P'
                            THEN (p.price - (p.price * d.price / 100))
                        ELSE d.price
                    END
                FROM " . DB_PREFIX . "product_discount d
                WHERE d.product_id = p.product_id
                AND d.special = 1
                AND d.customer_group_id = " . (int)$this->config->get('config_customer_group_id') . "
                AND d.quantity = 1
                AND (d.date_start IS NULL OR d.date_start <= CURDATE())
                AND (d.date_end IS NULL OR d.date_end >= CURDATE())
                ORDER BY d.priority ASC, d.price ASC
                LIMIT 1
            ) AS special_price,

            GROUP_CONCAT(DISTINCT cd.name ORDER BY cp.level SEPARATOR ' > ') AS category_path

        FROM " . DB_PREFIX . "product p
        JOIN " . DB_PREFIX . "product_description pd
            ON pd.product_id = p.product_id
            AND pd.language_id = " . (int)$this->config->get('config_language_id') . "
        LEFT JOIN " . DB_PREFIX . "manufacturer m
            ON m.manufacturer_id = p.manufacturer_id
        LEFT JOIN " . DB_PREFIX . "product_to_category pc
            ON pc.product_id = p.product_id
        LEFT JOIN " . DB_PREFIX . "category_path cp
            ON cp.category_id = pc.category_id
        LEFT JOIN " . DB_PREFIX . "category_description cd
            ON cd.category_id = cp.path_id
            AND cd.language_id = " . (int)$this->config->get('config_language_id') . "

        WHERE
            p.status = 1

        GROUP BY p.product_id
        LIMIT " . (int)$start . "," . (int)$limit;


        return $this->db->query($sql)->rows;
    }

    public function getTotalCategories(): array {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "google_base_category_to_category`");

		return $query->row['total'];
    }

    public function getProductEan(int $product_id): string {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_code` WHERE `product_id` = '" . (int)$product_id . "' && code = 'ean'");
        
        return $query->row['value'];
    }

    public function getProductMpn(int $product_id): string {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_code` WHERE `product_id` = '" . (int)$product_id . "' && code = 'mpn'");
        
        return $query->row['value'];
    }

    /**
     * Batch load EAN and MPN for multiple products (reduces N+1 queries)
     */
    public function getProductCodesBatch(array $product_ids): array {
        if (empty($product_ids)) {
            return [];
        }
        $ids = implode(',', array_map('intval', $product_ids));
        $query = $this->db->query("SELECT product_id, code, value FROM `" . DB_PREFIX . "product_code`
            WHERE product_id IN (" . $ids . ") AND code IN ('ean','mpn')");
        $result = [];
        foreach ($query->rows as $row) {
            $pid = (int)$row['product_id'];
            if (!isset($result[$pid])) {
                $result[$pid] = ['ean' => '', 'mpn' => ''];
            }
            $result[$pid][$row['code']] = $row['value'] ?? '';
        }
        return $result;
    }

    /**
     * Batch load category path strings for multiple category IDs (reduces N+1 queries)
     */
    public function getCategoryPathStrings(array $category_ids): array {
        if (empty($category_ids)) {
            return [];
        }
        $ids = implode(',', array_map('intval', $category_ids));
        $lang_id = (int)$this->config->get('config_language_id');
        $query = $this->db->query("SELECT cp.category_id, GROUP_CONCAT(cd.name ORDER BY cp.level SEPARATOR ' > ') AS path
            FROM `" . DB_PREFIX . "category_path` cp
            LEFT JOIN `" . DB_PREFIX . "category_description` cd ON cd.category_id = cp.path_id AND cd.language_id = " . $lang_id . "
            WHERE cp.category_id IN (" . $ids . ")
            GROUP BY cp.category_id");
        $result = [];
        foreach ($query->rows as $row) {
            $result[(int)$row['category_id']] = $row['path'] ?? '';
        }
        return $result;
    }

    /**
     * Batch load category_id → google_base_category_id (for g:google_product_category)
     * Uses google_base_category_to_category mapping (admin maps store categories to Google taxonomy).
     */
    public function getCategoryToGoogleBaseCategoryBatch(array $category_ids): array {
        if (empty($category_ids)) {
            return [];
        }
        $ids = implode(',', array_map('intval', $category_ids));
        $query = $this->db->query("SELECT category_id, google_base_category_id FROM `" . DB_PREFIX . "google_base_category_to_category` WHERE category_id IN (" . $ids . ")");
        $result = [];
        foreach ($query->rows as $row) {
            $result[(int)$row['category_id']] = (int)$row['google_base_category_id'];
        }
        return $result;
    }

    /**
     * Batch load special/discount sale amounts for feed use.
     * Date start/end are ignored so expired specials still return a price.
     * Prefers special=1 over special=0; lowest priority then lowest price.
     *
     * @return array<int, array{amount: float, date_start: string, date_end: string}>
     */
    public function getSalePricesBatch(array $product_ids): array {
        if (empty($product_ids)) {
            return [];
        }

        $ids = implode(',', array_map('intval', $product_ids));
        $customer_group_id = (int)$this->config->get('config_customer_group_id');

        $query = $this->db->query("
            SELECT
                d.product_id,
                d.special,
                d.priority,
                d.date_start,
                d.date_end,
                (CASE
                    WHEN d.type = 'P' THEN (p.price - (p.price * (d.price / 100)))
                    WHEN d.type = 'S' THEN (p.price - d.price)
                    ELSE d.price
                END) AS sale_amount
            FROM `" . DB_PREFIX . "product_discount` d
            INNER JOIN `" . DB_PREFIX . "product` p ON (p.product_id = d.product_id)
            WHERE d.product_id IN (" . $ids . ")
                AND d.customer_group_id = '" . $customer_group_id . "'
                AND d.quantity = '1'
            ORDER BY d.product_id ASC, d.special DESC, d.priority ASC, sale_amount ASC
        ");

        $result = [];
        foreach ($query->rows as $row) {
            $pid = (int)$row['product_id'];
            if (isset($result[$pid])) {
                continue;
            }
            $amount = (float)$row['sale_amount'];
            if ($amount > 0) {
                $result[$pid] = [
                    'amount'     => $amount,
                    'date_start' => (string)($row['date_start'] ?? ''),
                    'date_end'   => (string)($row['date_end'] ?? ''),
                ];
            }
        }

        return $result;
    }

    /**
     * Batch load product-to-category assignments for multiple products
     */
    public function getProductToCategoriesBatch(array $product_ids): array {
        if (empty($product_ids)) {
            return [];
        }
        $ids = implode(',', array_map('intval', $product_ids));
        $query = $this->db->query("SELECT product_id, category_id FROM `" . DB_PREFIX . "product_to_category` WHERE product_id IN (" . $ids . ")");
        $result = [];
        foreach ($query->rows as $row) {
            $pid = (int)$row['product_id'];
            $cid = (int)$row['category_id'];
            if (!isset($result[$pid])) {
                $result[$pid] = [];
            }
            $result[$pid][] = $cid;
        }
        return $result;
    }

}
