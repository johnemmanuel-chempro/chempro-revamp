<?php
namespace Opencart\Catalog\Model\Catalog;
/**
 * Class Product
 *
 * Can be called using $this->load->model('catalog/product');
 *
 * @package Opencart\Catalog\Model\Catalog
 */
class Product extends \Opencart\System\Engine\Model {
	/**
	 * @var array<string, string>
	 */
	protected array $statement = [];

	/**
	 * Constructor
	 *
	 * @param \Opencart\System\Engine\Registry $registry
	 */
	public function __construct(\Opencart\System\Engine\Registry $registry) {
		$this->registry = $registry;

		// Storing some sub queries so that we are not typing them out multiple times.
		$this->statement['discount'] = "(SELECT (CASE WHEN `pd2`.`type` = 'P' THEN (`p`.`price` - (`p`.`price` * (`pd2`.`price` / 100))) WHEN `pd2`.`type` = 'S' THEN (`p`.`price` - `pd2`.`price`) ELSE `pd2`.`price` END) FROM `" . DB_PREFIX . "product_discount` `pd2` WHERE `pd2`.`product_id` = `p`.`product_id` AND `pd2`.`customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `pd2`.`quantity` = '1' AND `pd2`.`special` = '0' AND ((`pd2`.`date_start` = '0000-00-00' OR `pd2`.`date_start` < NOW()) AND (`pd2`.`date_end` = '0000-00-00' OR `pd2`.`date_end` > NOW())) ORDER BY `pd2`.`priority` ASC, `pd2`.`price` ASC LIMIT 1) AS `discount`";
		$this->statement['special'] = "(SELECT (CASE WHEN `ps`.`type` = 'P' THEN (`p`.`price` - (`p`.`price` * (`ps`.`price` / 100))) WHEN `ps`.`type` = 'S' THEN (`p`.`price` - `ps`.`price`) ELSE `ps`.`price` END) FROM `" . DB_PREFIX . "product_discount` `ps` WHERE `ps`.`product_id` = `p`.`product_id` AND `ps`.`customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `ps`.`quantity` = '1' AND `ps`.`special` = '1' AND ((`ps`.`date_start` = '0000-00-00' OR `ps`.`date_start` < NOW()) AND (`ps`.`date_end` = '0000-00-00' OR `ps`.`date_end` > NOW())) ORDER BY `ps`.`priority` ASC, `ps`.`price` ASC LIMIT 1) AS `special`";
		$this->statement['reward'] = "(SELECT `pr`.`points` FROM `" . DB_PREFIX . "product_reward` `pr` WHERE `pr`.`product_id` = `p`.`product_id` AND `pr`.`customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "') AS `reward`";
		$this->statement['review'] = "(SELECT COUNT(*) FROM `" . DB_PREFIX . "review` `r` WHERE `r`.`product_id` = `p`.`product_id` AND `r`.`status` = '1' GROUP BY `r`.`product_id`) AS `reviews`";
	}

	/**
	 * Edit Product Quantity
	 *
	 * Edit product quantity record in the database.
	 *
	 * @param int                  $product_id primary key of the product record
	 * @param int                  $quantity
	 * @param array<string, mixed> $data       array of data
	 *
	 * @return int
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $this->model_catalog_product->editQuantity($product_id, $quantity);
	 */
	public function editQuantity(int $product_id, int $quantity): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "product` SET `quantity` = '" . (int)$quantity . "' WHERE `product_id` = '" . (int)$product_id . "'");
	}

	/**
	 * Get Product
	 *
	 * Get the record of the product record in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<string, mixed> product record that has product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $product_info = $this->model_catalog_product->getProduct($product_id);
	 */

	public function dangerousGoodsExists(int $product_id): array {
		$query = $this->db->query("SELECT dangerous_good, dangerous_good_id FROM " . DB_PREFIX . "product WHERE product_id = '" . (int)$product_id . "'");
		return $query->row;
	}

	public function getProduct(int $product_id, bool $include_admin_only = false): array {
		$has_access_sql = "(CASE WHEN p.practitioner_exclusive = '0' THEN 1 WHEN p.practitioner_exclusive = '1' THEN 0 END) AS has_access";
		
		if ($this->customer->isLogged()) {
			$has_access_sql = "
				(CASE 
					WHEN p.practitioner_exclusive = '0' THEN 1
					WHEN p.practitioner_exclusive = '1' THEN (SELECT COUNT(*) FROM " . DB_PREFIX . "product_access pa WHERE pa.customer_id = '" . (int)$this->customer->getId() . "' AND pa.product_id = p.product_id AND pa.status = 1) 
				END) AS has_access
			";
		} 
		
		$admin_only_sql = $include_admin_only ? '' : " AND (COALESCE(`p`.`admin_only_product`, 0) = 0)";
		//$freebie_sql = " AND (COALESCE(`p`.`freebie`, 0) = 0)";
		$query = $this->db->query("
			SELECT 
			DISTINCT *,
			`pd`.`name`,
			`p`.`image`, " . $has_access_sql . ", 
			" . $this->statement['discount'] . ", 
			" . $this->statement['special'] . ", 
			" . $this->statement['reward'] . ", 
			" . $this->statement['review'] . " ,
			`m`.`name` AS `manufacturer_name`,
			`m`.`manufacturer_id` AS `manufacturer_id`,
			`ss`.`name` AS `stock_status`
			FROM `" . DB_PREFIX . "product_to_store` `p2s` 
			LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2s`.`product_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW()) 
			LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) 
			LEFT JOIN `" . DB_PREFIX . "manufacturer` `m` ON (`p`.`manufacturer_id` = `m`.`manufacturer_id`) 
			LEFT JOIN `" . DB_PREFIX . "stock_status` `ss` ON (`p`.`stock_status_id` = `ss`.`stock_status_id`)
			WHERE 
			`p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' 
			AND `p2s`.`product_id` = '" . (int)$product_id . "' 
			AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'
			" . $admin_only_sql
		);

		// SEO Package - manufacturer name override
	if ($this->config->get('mlseo_enabled') && $query->num_rows && !empty($query->row['manufacturer_id'])) {
		$this->load->model('extension/complete_seo/tool/seo_package');
		$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
		
		$seoDescription = $modelToolSeoPackage->getSeoDescription('manufacturer', $query->row['manufacturer_id']);
		
		if (!empty($seoDescription['name'])) {
			$query->row['manufacturer'] = $seoDescription['name'];
		}
	}
	
	// SEO Package - multistore product description override
	if ($this->config->get('mlseo_enabled') && $query->num_rows && $this->config->get('mlseo_multistore') && $this->config->get('config_store_id')) {
		$this->load->model('extension/complete_seo/tool/seo_package');
		$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
		
		$seoDescription = $modelToolSeoPackage->getSeoDescription('product', $query->row['product_id']);
		
		if (!empty($seoDescription['meta_title'])) {
			$query->row['meta_title'] = $seoDescription['meta_title'];
		}
		if (!empty($seoDescription['meta_description'])) {
			$query->row['meta_description'] = $seoDescription['meta_description'];
		}
		if (!empty($seoDescription['meta_keyword'])) {
			$query->row['meta_keyword'] = $seoDescription['meta_keyword'];
		}
		if (!empty($seoDescription['image_alt'])) {
			$query->row['image_alt'] = $seoDescription['image_alt'];
		}
		if (!empty($seoDescription['image_title'])) {
			$query->row['image_title'] = $seoDescription['image_title'];
		}
		if (!empty($seoDescription['name'])) {
			$query->row['name'] = $seoDescription['name'];
		}
		if (isset($seoDescription['description']) && trim(strip_tags($seoDescription['description']))) {
			$query->row['description'] = $seoDescription['description'];
		}
		if (!empty($seoDescription['seo_h1'])) {
			$query->row['seo_h1'] = $seoDescription['seo_h1'];
		}
		if (!empty($seoDescription['seo_h2'])) {
			$query->row['seo_h2'] = $seoDescription['seo_h2'];
		}
		if (!empty($seoDescription['seo_h3'])) {
			$query->row['seo_h3'] = $seoDescription['seo_h3'];
		}
	}

	if ($query->num_rows) {
			$product_data = $query->row;

			// SEO Package - add SEO fields
			$product_data['meta_title'] = isset($query->row['meta_title']) ? $query->row['meta_title'] : '';
			$product_data['seo_h1'] = isset($query->row['seo_h1']) ? $query->row['seo_h1'] : '';
			$product_data['seo_h2'] = isset($query->row['seo_h2']) ? $query->row['seo_h2'] : '';
			$product_data['seo_h3'] = isset($query->row['seo_h3']) ? $query->row['seo_h3'] : '';
			$product_data['image_title'] = isset($query->row['image_title']) ? $query->row['image_title'] : '';
			$product_data['image_alt'] = isset($query->row['image_alt']) ? $query->row['image_alt'] : '';
			$product_data['meta_robots'] = isset($query->row['meta_robots']) ? $query->row['meta_robots'] : '';

			$product_data['variant'] = $query->row['variant'] ? json_decode($query->row['variant'], true) : [];
			$product_data['override'] = $query->row['override'] ? json_decode($query->row['override'], true) : [];
			$product_data['price'] = (float)($query->row['discount'] ?: $query->row['price']);
			$product_data['rating'] = (int)$query->row['rating'];
			$product_data['reviews'] = (int)$query->row['reviews'] ? $query->row['reviews'] : 0;
		
			if ((int)$query->row['medcan'] === 1) {
				$route = isset($this->request->get['route']) ? (string)$this->request->get['route'] : '';
				$is_admin_quick_order_context = (
					$route === 'api/order' ||
					strpos($route, 'extension/mequickordereditor/') === 0
				);

				$is_payment_context = (
					strpos($route, 'extension/aafterpay/payment') === 0 
				);

				if (!$is_admin_quick_order_context && !$this->customer->isLogged() && !$is_payment_context) {
					return [];
				}

				if (!$is_admin_quick_order_context) {
					$pending_medcan_access = $this->hasMedcanAccessByCustomer($this->customer->getId());

					if ($pending_medcan_access) {
						return [];
					}
				}
			}

			$this->load->model('catalog/category');

			if ($this->model_catalog_category->isProductInSmokingCessationRestrictedCategory($product_id)) {
				$route = isset($this->request->get['route']) ? (string)$this->request->get['route'] : '';
				$is_admin_quick_order_context = (
					$route === 'api/order' ||
					strpos($route, 'extension/mequickordereditor/') === 0
				);
				$is_payment_context = (
					strpos($route, 'extension/aafterpay/payment') === 0
				);

				if (!$is_admin_quick_order_context && !$this->customer->isLogged() && !$is_payment_context) {
					return [];
				}

				if (!$is_admin_quick_order_context) {
					$at_category_id = $this->model_catalog_category->getSmokingCessationAtCategoryId();

					if (!$this->model_catalog_category->hasApprovedAccessToCategoryId($at_category_id)) {
						return [];
					}
				}
			}

			if ($this->isHiddenCompoundedMedicine($product_id, $query->row)) {
				$route = isset($this->request->get['route']) ? (string)$this->request->get['route'] : '';
				$is_admin_quick_order_context = (
					$route === 'api/order' ||
					strpos($route, 'extension/mequickordereditor/') === 0
				);
				$is_payment_context = (
					strpos($route, 'extension/aafterpay/payment') === 0
				);

				if (!$is_admin_quick_order_context && !$is_payment_context) {
					return [];
				}
			}

			//get categories
			$categories = $this->getCategories($product_id);
			foreach ($categories as $category) {
				$category_info_query = $this->db->query("
				SELECT  `cd`.name as category_name, `cd`.category_id as category_id FROM `" . DB_PREFIX . "category` `c` 
				LEFT JOIN `" . DB_PREFIX . "category_description` `cd` ON (`c`.`category_id` = `cd`.`category_id`) 
				WHERE `c`.`category_id` = '" . (int)$category['category_id'] . "'
				");
				$category_info = $category_info_query->row;
				$product_data['categories'][] = [
					'category_name' => $category_info['category_name'],
					'category_id' => $category_info['category_id'],
				];
			}
			
			return $product_data;
		} else {
			return [];
		}
	}

	public function getspecialProduct(int $product_id): array {
		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product WHERE product_id = '" . (int)$product_id . "'");
		return $query->row;
	}

	public function getProductAccessByID(int $product_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM " . DB_PREFIX . "product_access WHERE  product_id = '" . (int)$product_id . "' and customer_id = '" . (int)$this->customer->getId() . "' and status = 1");
		if ($query->num_rows) {
			return $query->row['total'];
		} else {
			return 0;
		}
	}

	/**
	 * Get Products
	 *
	 * Get the record of the product records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> product records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $products = $this->model_catalog_product->getProducts();
	 */
	public function getProducts(array $data = []): array {
		$sql = "SELECT DISTINCT *, `pd`.`name`, `p`.`image`, " . $this->statement['discount'] . ", " . $this->statement['special'] . ", " . $this->statement['reward'] . ", " . $this->statement['review'];

		if (!empty($data['filter_category_id'])) {
			$sql .= " FROM `" . DB_PREFIX . "category_to_store` `c2s`";

			if (!empty($data['filter_sub_category'])) {
				$sql .= " LEFT JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `c2s`.`category_id` AND `c2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "') LEFT JOIN `" . DB_PREFIX . "product_to_category` `p2c` ON (`p2c`.`category_id` = `cp`.`category_id`)";
			} else {
				$sql .= " LEFT JOIN `" . DB_PREFIX . "product_to_category` `p2c` ON (`p2c`.`category_id` = `c2s`.`category_id` AND `c2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "')";
			}

			$sql .= " LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p2s`.`product_id` = `p2c`.`product_id` AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "')";

			if (!empty($data['filter_filter'])) {
				$sql .= " LEFT JOIN `" . DB_PREFIX . "product_filter` `pf` ON (`pf`.`product_id` = `p2s`.`product_id`) LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `pf`.`product_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW())";
			} else {
				$sql .= " LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2s`.`product_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW())";
			}
		} else {
			$sql .= " FROM `" . DB_PREFIX . "product_to_store` `p2s` LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2s`.`product_id` AND `p`.`status` = '1' AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `p`.`date_available` <= NOW())";
		}

		if (!empty($data['filter_search'])) {
			$sql .= " LEFT JOIN `" . DB_PREFIX . "product_code` `pc` ON (`p`.`product_id` = `pc`.`product_id`)";
		}

		$sql .= " LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`)";

		if (isset($data['sort']) && $data['sort'] == 'purchased_total') {
			$order_status_ids = array_unique(array_merge(
				(array)$this->config->get('config_complete_status'),
				(array)$this->config->get('config_processing_status')
			));
			$order_status_ids = array_values(array_filter(array_map('intval', $order_status_ids)));

			if ($order_status_ids) {
				$status_sql = "`o`.`order_status_id` IN (" . implode(',', $order_status_ids) . ")";
			} else {
				$status_sql = "`o`.`order_status_id` > '0'";
			}

			$sql .= " LEFT JOIN (SELECT `op`.`product_id`, SUM(`op`.`quantity`) AS `total` FROM `" . DB_PREFIX . "order_product` `op` INNER JOIN `" . DB_PREFIX . "order` `o` ON (`op`.`order_id` = `o`.`order_id`) WHERE " . $status_sql . " AND `o`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' GROUP BY `op`.`product_id`) `pb` ON (`pb`.`product_id` = `p`.`product_id`)";
		}

		$sql .= " WHERE `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND (COALESCE(`p`.`admin_only_product`, 0) = 0)";
		$sql .= $this->excludeCompoundedMedicineSql();

		if (!empty($data['filter_category_id'])) {
			if (!empty($data['filter_sub_category'])) {
				$sql .= " AND `cp`.`path_id` = '" . (int)$data['filter_category_id'] . "'";
			} else {
				$sql .= " AND `p2c`.`category_id` = '" . (int)$data['filter_category_id'] . "'";
			}

			if (!empty($data['filter_filter'])) {
				$implode = [];

				$filters = explode(',', $data['filter_filter']);

				foreach ($filters as $filter_id) {
					$implode[] = (int)$filter_id;
				}

				$sql .= " AND `pf`.`filter_id` IN (" . implode(',', $implode) . ")";
			}
		}

		if (!empty($data['filter_search']) || !empty($data['filter_tag'])) {
			$sql .= " AND (";

			if (!empty($data['filter_search'])) {
				$implode = [];

				$words = explode(' ', trim(preg_replace('/\s+/', ' ', $data['filter_search'])));
				$words = array_filter($words);

				foreach ($words as $word) {
					$implode[] = "`pd`.`name` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
				}

				if ($implode) {
					$sql .= " (" . implode(" OR ", $implode) . ")";
				}

				if (!empty($data['filter_description'])) {
					$sql .= " OR `pd`.`description` LIKE '" . $this->db->escape('%' . (string)$data['filter_search'] . '%') . "'";
				}
			}

			if (!empty($data['filter_search']) && !empty($data['filter_tag'])) {
				$sql .= " OR ";
			}

			if (!empty($data['filter_tag'])) {
				$implode = [];

				$words = explode(' ', trim(preg_replace('/\s+/', ' ', $data['filter_tag'])));
				$words = array_filter($words);

				foreach ($words as $word) {
					$implode[] = "`pd`.`tag` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
				}

				if ($implode) {
					$sql .= " (" . implode(" OR ", $implode) . ")";
				}
			}

			if (!empty($data['filter_search'])) {
				$sql .= " OR LCASE(`p`.`model`) = '" . $this->db->escape(oc_strtolower($data['filter_search'])) . "' OR pc.`value` LIKE '" . $this->db->escape((string)$data['filter_search'] . '%') . "'";
			}

			$sql .= ")";
		}

		if (!empty($data['filter_category_search'])) {
			$search = trim(preg_replace('/\s+/', ' ', (string)$data['filter_category_search']));
			$words  = array_filter(explode(' ', $search));
		
			if ($words) {
				$implode = [];
		
				foreach ($words as $word) {
					$implode[] = "`pd`.`name` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
				}
		
				$sql .= " AND (" . implode(" OR ", $implode) . ")";
			}
		}

		if (!empty($data['filter_manufacturer_id'])) {
			$sql .= " AND `p`.`manufacturer_id` = '" . (int)$data['filter_manufacturer_id'] . "'";
		}

		if(isset($data['filter_medcan']) && $data['filter_medcan'] === true) {
			$sql .= " AND `p`.`medcan` = 0";
		}

		if (isset($data['filter_smoking_cessation_at']) && $data['filter_smoking_cessation_at'] === true) {
			$sql .= $this->getSmokingCessationAtExclusionSql();
		}

		if (!empty($data['filter_product_ids']) && is_array($data['filter_product_ids'])) {
			$ids = array_values(array_unique(array_filter(array_map('intval', $data['filter_product_ids']))));
			if ($ids) {
				$sql .= " AND `p`.`product_id` IN (" . implode(',', $ids) . ")";
			}
		}

		$sql .= " GROUP BY `p`.`product_id`";

		$sort_data = [
			'pd.name',
			'p.model',
			'p.quantity',
			'p.price',
			'rating',
			'p.sort_order',
			'p.date_added',
			'purchased_total'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			if ($data['sort'] == 'pd.name' || $data['sort'] == 'p.model') {
				$sql .= " ORDER BY LCASE(" . $data['sort'] . ")";
			} elseif ($data['sort'] == 'p.price') {
				$sql .= " ORDER BY (CASE WHEN `special` IS NOT NULL THEN `special` WHEN `discount` IS NOT NULL THEN `discount` ELSE `p`.`price` END)";
			} elseif ($data['sort'] == 'purchased_total') {
				$sql .= " ORDER BY MAX(COALESCE(`pb`.`total`, 0))";
			} else {
				$sql .= " ORDER BY " . $data['sort'];
			}
		} else {
			$sql .= " ORDER BY `p`.`sort_order`";
		}

		if (isset($data['order']) && ($data['order'] == 'DESC')) {
			$sql .= " DESC, LCASE(`pd`.`name`) DESC";
		} else {
			$sql .= " ASC, LCASE(`pd`.`name`) ASC";
		}

		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		$key = md5($sql);

		$product_data = $this->cache->get('product.' . $key);

		if (!$product_data) {
			$query = $this->db->query($sql);

			$product_data = $query->rows;

			$this->cache->set('product.' . $key, $product_data);
		}

		return $product_data;
	}

	/**
	 * Get Total Products
	 *
	 * Get the total number of total product records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return int total number of product records
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $product_total = $this->model_catalog_product->getTotalProducts();
	 */
	public function getTotalProducts(array $data = []): int {
		$sql = "SELECT COUNT(DISTINCT `p`.`product_id`) AS `total`";

		if (!empty($data['filter_category_id'])) {
			$sql .= " FROM `" . DB_PREFIX . "category_to_store` `c2s`";

			if (!empty($data['filter_sub_category'])) {
				$sql .= " LEFT JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `c2s`.`category_id` AND `c2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "') LEFT JOIN `" . DB_PREFIX . "product_to_category` `p2c` ON (`p2c`.`category_id` = `cp`.`category_id`)";
			} else {
				$sql .= " LEFT JOIN `" . DB_PREFIX . "product_to_category` `p2c` ON (`p2c`.`category_id` = `c2s`.`category_id`)";
			}

			$sql .= " LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p2s`.`product_id` = `p2c`.`product_id`)";

			if (!empty($data['filter_filter'])) {
				$sql .= " LEFT JOIN `" . DB_PREFIX . "product_filter` `pf` ON (`pf`.`product_id` = `p2s`.`product_id`) LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `pf`.`product_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW())";
			} else {
				$sql .= " LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2s`.`product_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "')";
			}
		} else {
			$sql .= " FROM `" . DB_PREFIX . "product_to_store` `p2s` LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2s`.`product_id` AND `p`.`status` = '1' AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `p`.`date_available` <= NOW())";
		}

		$sql .= " LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND (COALESCE(`p`.`admin_only_product`, 0) = 0)";
		$sql .= $this->excludeCompoundedMedicineSql();

		if (!empty($data['filter_category_id'])) {
			if (!empty($data['filter_sub_category'])) {
				$sql .= " AND `cp`.`path_id` = '" . (int)$data['filter_category_id'] . "'";
			} else {
				$sql .= " AND `p2c`.`category_id` = '" . (int)$data['filter_category_id'] . "'";
			}

			if (!empty($data['filter_filter'])) {
				$implode = [];

				$filters = explode(',', $data['filter_filter']);

				foreach ($filters as $filter_id) {
					$implode[] = (int)$filter_id;
				}

				$sql .= " AND `pf`.`filter_id` IN (" . implode(',', $implode) . ")";
			}
		}

		if (!empty($data['filter_search']) || !empty($data['filter_tag'])) {
			$sql .= " AND (";

			if (!empty($data['filter_search'])) {
				$implode = [];

				$words = explode(' ', trim(preg_replace('/\s+/', ' ', $data['filter_search'])));
				$words = array_filter($words);

				foreach ($words as $word) {
					$implode[] = "`pd`.`name` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
				}

				if ($implode) {
					$sql .= " (" . implode(" OR ", $implode) . ")";
				}

				if (!empty($data['filter_description'])) {
					$sql .= " OR `pd`.`description` LIKE '" . $this->db->escape('%' . (string)$data['filter_search'] . '%') . "'";
				}
			}

			if (!empty($data['filter_search']) && !empty($data['filter_tag'])) {
				$sql .= " OR ";
			}

			if (!empty($data['filter_tag'])) {
				$implode = [];

				$words = explode(' ', trim(preg_replace('/\s+/', ' ', $data['filter_tag'])));
				$words = array_filter($words);

				foreach ($words as $word) {
					$implode[] = "`pd`.`tag` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
				}

				if ($implode) {
					$sql .= " (" . implode(" OR ", $implode) . ")";
				}
			}

			if (!empty($data['filter_search'])) {
				$sql .= " OR LCASE(`p`.`model`) = '" . $this->db->escape(oc_strtolower($data['filter_search'])) . "'";
				$sql .= " OR LCASE(`p`.`sku`) = '" . $this->db->escape(oc_strtolower($data['filter_search'])) . "'";
				$sql .= " OR LCASE(`p`.`upc`) = '" . $this->db->escape(oc_strtolower($data['filter_search'])) . "'";
				$sql .= " OR LCASE(`p`.`ean`) = '" . $this->db->escape(oc_strtolower($data['filter_search'])) . "'";
				$sql .= " OR LCASE(`p`.`jan`) = '" . $this->db->escape(oc_strtolower($data['filter_search'])) . "'";
				$sql .= " OR LCASE(`p`.`isbn`) = '" . $this->db->escape(oc_strtolower($data['filter_search'])) . "'";
				$sql .= " OR LCASE(`p`.`mpn`) = '" . $this->db->escape(oc_strtolower($data['filter_search'])) . "'";
			}

			$sql .= ")";
		}

		if (!empty($data['filter_category_search'])) {
			$implode = [];

			$words = explode(' ', trim(preg_replace('/\s+/', ' ', $data['filter_category_search'])));
			$words = array_filter($words);

			foreach ($words as $word) {
				$implode[] = "`pd`.`name` LIKE '" . $this->db->escape('%' . $word . '%') . "'";
			}

			if ($implode) {
				$sql .= " AND (" . implode(" OR ", $implode) . ")";
			}
		}

		if (!empty($data['filter_manufacturer_id'])) {
			$sql .= " AND `p`.`manufacturer_id` = '" . (int)$data['filter_manufacturer_id'] . "'";
		}

		if(isset($data['filter_medcan']) && $data['filter_medcan'] === true) {
			$sql .= " AND `p`.`medcan` = 0";
		}

		if (isset($data['filter_smoking_cessation_at']) && $data['filter_smoking_cessation_at'] === true) {
			$sql .= $this->getSmokingCessationAtExclusionSql();
		}

		if (!empty($data['filter_product_ids']) && is_array($data['filter_product_ids'])) {
			$ids = array_values(array_unique(array_filter(array_map('intval', $data['filter_product_ids']))));
			if ($ids) {
				$sql .= " AND `p`.`product_id` IN (" . implode(',', $ids) . ")";
			}
		}

		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Get All Subcategory Product Counts
	 *
	 * Returns product counts for ALL categories (including subcategory products)
	 * in a single query. 
	 *
	 * @return array<int, int> keyed by category_id => product count
	 */
	public function getAllSubcategoryProductCounts(): array {
		$sql  = "SELECT `cp`.`path_id` AS `category_id`, COUNT(DISTINCT `p`.`product_id`) AS `total`";
		$sql .= " FROM `" . DB_PREFIX . "category_to_store` `c2s`";
		$sql .= " LEFT JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `c2s`.`category_id` AND `c2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "')";
		$sql .= " LEFT JOIN `" . DB_PREFIX . "product_to_category` `p2c` ON (`p2c`.`category_id` = `cp`.`category_id`)";
		$sql .= " LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p2s`.`product_id` = `p2c`.`product_id`)";
		$sql .= " LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2s`.`product_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "')";
		$sql .= " LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`)";
		$sql .= " WHERE `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND (COALESCE(`p`.`admin_only_product`, 0) = 0)";
		$sql .= $this->excludeCompoundedMedicineSql();
		$sql .= " GROUP BY `cp`.`path_id`";

		$query = $this->db->query($sql);

		$counts = [];

		foreach ($query->rows as $row) {
			$counts[(int)$row['category_id']] = (int)$row['total'];
		}

		return $counts;
	}

	/**
	 * Get Categories
	 *
	 * Get the record of the product category records in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> category records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $categories = $this->model_catalog_product->getCategories($product_id);
	 */
	public function getCategories(int $product_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_to_category` WHERE `product_id` = '" . (int)$product_id . "'");

		return $query->rows;
	}

	/**
	 * Get Categories By Category ID
	 *
	 * Get the record of the product categories by category records in the database.
	 *
	 * @param int $product_id  primary key of the product record
	 * @param int $category_id primary key of the category record
	 *
	 * @return array<string, mixed> category record that has product ID, category ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $categories = $this->model_catalog_product->getCategoriesByCategoryId($product_id, $category_id);
	 */
	public function getCategoriesByCategoryId(int $product_id, int $category_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_to_category` WHERE `product_id` = '" . (int)$product_id . "' AND `category_id` = '" . (int)$category_id . "'");

		return $query->row;
	}

	/**
	 * Get Total Categories By Category ID
	 *
	 * Get the total number of total product categories by category records in the database.
	 *
	 * @param int $product_id  primary key of the product record
	 * @param int $category_id primary key of the category record
	 *
	 * @return int total number of product category records that have product ID, category ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $category_total = $this->model_catalog_product->getTotalCategoriesByCategoryId($product_id, $category_id);
	 */
	public function getTotalCategoriesByCategoryId(int $product_id, int $category_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "product_to_category` WHERE `product_id` = '" . (int)$product_id . "' AND `category_id` = '" . (int)$category_id . "'");

		return (int)$query->row['total'];
	}

	/**
	 * Get Codes
	 *
	 * Get the record of the product code records in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> code records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $codes = $this->model_catalog_product->getCodes($product_id);
	 */
	public function getCodes(int $product_id): array {
		$query = $this->db->query("SELECT `pc`.`code`, `pc`.`value`, `i`.`status` FROM `" . DB_PREFIX . "product_code` `pc` LEFT JOIN `" . DB_PREFIX . "identifier` `i` ON (`pc`.code = `i`.`code`) WHERE `product_id` = '" . (int)$product_id . "' AND `pc`.`value` != ''");

		return $query->rows;
	}

	/**
	 * Get Attributes
	 *
	 * Get the record of the product attribute records in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> attribute records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $attribute_groups = $this->model_catalog_product->getAttributes($product_id);
	 */
	public function getAttributes(int $product_id): array {
		$product_attribute_group_data = [];

		$product_attribute_group_query = $this->db->query("SELECT `ag`.`attribute_group_id`, `agd`.`name` FROM `" . DB_PREFIX . "product_attribute` `pa` LEFT JOIN `" . DB_PREFIX . "attribute` `a` ON (`pa`.`attribute_id` = `a`.`attribute_id`) LEFT JOIN `" . DB_PREFIX . "attribute_group` `ag` ON (`a`.`attribute_group_id` = `ag`.`attribute_group_id`) LEFT JOIN `" . DB_PREFIX . "attribute_group_description` `agd` ON (`ag`.`attribute_group_id` = `agd`.`attribute_group_id`) WHERE `pa`.`product_id` = '" . (int)$product_id . "' AND `agd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' GROUP BY `ag`.`attribute_group_id` ORDER BY `ag`.`sort_order`, `agd`.`name`");

		foreach ($product_attribute_group_query->rows as $product_attribute_group) {
			$product_attribute_query = $this->db->query("SELECT `a`.`attribute_id`, `ad`.`name`, `pa`.`text` FROM `" . DB_PREFIX . "product_attribute` `pa` LEFT JOIN `" . DB_PREFIX . "attribute` `a` ON (`pa`.`attribute_id` = `a`.`attribute_id`) LEFT JOIN `" . DB_PREFIX . "attribute_description` `ad` ON (`a`.`attribute_id` = `ad`.`attribute_id`) WHERE `pa`.`product_id` = '" . (int)$product_id . "' AND `a`.`attribute_group_id` = '" . (int)$product_attribute_group['attribute_group_id'] . "' AND `ad`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `pa`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `a`.`sort_order`, `ad`.`name`");

			$product_attribute_group_data[] = ['attribute' => $product_attribute_query->rows] + $product_attribute_group;
		}

		return $product_attribute_group_data;
	}

	/**
	 * Edit Option Quantity
	 *
	 * Edit product option record in the database.
	 *
	 * @param int $product_id              primary key of the product record
	 * @param int $product_option_id       primary key of the product option record
	 * @param int $product_option_value_id primary key of the product option value record
	 * @param int $quantity
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $this->model_catalog_product->editOptionQuantity($product_id, $product_option_id, $product_option_value_id, $quantity);
	 */
	public function editOptionQuantity(int $product_id, int $product_option_id, int $product_option_value_id, int $quantity): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "product_option_value` SET `quantity` = '" . (int)$quantity . "' WHERE `product_id` = '" . (int)$product_id . "' AND `product_option_id` = '" . (int)$product_option_id . "' AND `product_option_value_id` = '" . (int)$product_option_value_id . "'");
	}

	/**
	 * Get Option
	 *
	 * Get the record of the product option record in the database.
	 *
	 * @param int $product_id        primary key of the product record
	 * @param int $product_option_id primary key of the product option record
	 *
	 * @return array<string, mixed> option record that has product ID, product option ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $product_option = $this->model_catalog_product->getOption($product_id, $product_option_id);
	 */
	public function getOption(int $product_id, int $product_option_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_option` `po` LEFT JOIN `" . DB_PREFIX . "option` `o` ON (`po`.`option_id` = `o`.`option_id`) LEFT JOIN `" . DB_PREFIX . "option_description` `od` ON (`o`.`option_id` = `od`.`option_id`) WHERE `po`.`product_id` = '" . (int)$product_id . "' AND `po`.`product_option_id` = '" . (int)$product_option_id . "' AND `od`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return $query->row;
	}

	/**
	 * Get Options
	 *
	 * Get the record of the product option records in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> option records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $product_options = $this->model_catalog_product->getOptions($product_id);
	 */
	public function getOptions(int $product_id): array {
		$product_option_data = [];

		$product_option_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_option` `po` LEFT JOIN `" . DB_PREFIX . "option` `o` ON (`po`.`option_id` = `o`.`option_id`) LEFT JOIN `" . DB_PREFIX . "option_description` `od` ON (`o`.`option_id` = `od`.`option_id`) WHERE `po`.`product_id` = '" . (int)$product_id . "' AND `od`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `o`.`sort_order`");

		foreach ($product_option_query->rows as $product_option) {
			$product_option_data[] = $product_option + ['product_option_value' => $this->getOptionValues($product_id, $product_option['product_option_id'])];
		}

		return $product_option_data;
	}

	/**
	 * Get Option Value
	 *
	 * Get the record of the product option value record in the database.
	 *
	 * @param int $product_id              primary key of the product record
	 * @param int $product_option_value_id primary key of the product option value record
	 *
	 * @return array<string, mixed> option value record that has product ID, product option value ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $product_option_value_info = $this->model_catalog_product->getOptionValue($product_id, $product_option_value_id);
	 */
	public function getOptionValue(int $product_id, int $product_option_value_id): array {
		$query = $this->db->query("SELECT `pov`.`option_value_id`, `ovd`.`name`, `pov`.`quantity`, `pov`.`subtract`, `pov`.`price`, `pov`.`price_prefix`, `pov`.`points`, `pov`.`points_prefix`, `pov`.`weight`, `pov`.`weight_prefix` FROM `" . DB_PREFIX . "product_option_value` `pov` LEFT JOIN `" . DB_PREFIX . "option_value` `ov` ON (`pov`.`option_value_id` = `ov`.`option_value_id`) LEFT JOIN `" . DB_PREFIX . "option_value_description` `ovd` ON (`ov`.`option_value_id` = `ovd`.`option_value_id`) WHERE `pov`.`product_id` = '" . (int)$product_id . "' AND `pov`.`product_option_value_id` = '" . (int)$product_option_value_id . "' AND `ovd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'");

		return $query->row;
	}

	/**
	 * Get Option Values
	 *
	 * Get the record of the product option value records in the database.*
	 *
	 * @param int $product_id        primary key of the product record
	 * @param int $product_option_id primary key of the product option record
	 *
	 * @return array<string, mixed> option value records that have product ID, product option ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $product_option_values = $this->model_catalog_product->getOptionValues($product_id, $product_option_id);
	 */
	public function getOptionValues(int $product_id, int $product_option_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_option_value` `pov` LEFT JOIN `" . DB_PREFIX . "option_value` `ov` ON (`pov`.`option_value_id` = `ov`.`option_value_id`) LEFT JOIN `" . DB_PREFIX . "option_value_description` `ovd` ON (`ov`.`option_value_id` = `ovd`.`option_value_id`) WHERE `pov`.`product_id` = '" . (int)$product_id . "' AND `pov`.`product_option_id` = '" . (int)$product_option_id . "' AND `ovd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `ov`.`sort_order`");

		return $query->rows;
	}

	/**
	 * Get Discounts
	 *
	 * Get the record of the product discount records in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> discount records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $discounts = $this->model_catalog_product->getDiscounts($product_id);
	 */
	public function getDiscounts(int $product_id): array {
		$query = $this->db->query("SELECT `pd`.*, (CASE WHEN `type` = 'P' THEN (`p`.`price` - (`p`.`price` * (`pd`.`price` / 100))) WHEN `pd`.`type` = 'S' THEN (`p`.`price` - `pd`.`price`) ELSE `pd`.`price` END) AS `price` FROM `" . DB_PREFIX . "product_discount` `pd` LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `pd`.`product_id` = '" . (int)$product_id . "' AND `pd`.`customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `pd`.`quantity` > '1' AND ((`pd`.`date_start` = '0000-00-00' OR `pd`.`date_start` < NOW()) AND (`pd`.`date_end` = '0000-00-00' OR `pd`.`date_end` > NOW())) ORDER BY `pd`.`quantity` ASC, `pd`.`priority` ASC, `pd`.`price` ASC");

		return $query->rows;
	}

	/**
	 * Get Images
	 *
	 * Get the record of the product image records in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> image records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $results = $this->model_catalog_product->getImages($product_id);
	 */
	public function getImages(int $product_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_image` WHERE `product_id` = '" . (int)$product_id . "' ORDER BY `sort_order` ASC");

		return $query->rows;
	}

	/**
	 * Get Subscription
	 *
	 * Get the record of the product subscription record in the database.
	 *
	 * @param int $product_id           primary key of the product record
	 * @param int $subscription_plan_id primary key of the subscription plan record
	 *
	 * @return array<string, mixed> subscription record that has product ID, subscription plan ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $product_subscription_info = $this->model_catalog_product->getSubscription($product_id, $subscription_plan_id);
	 */
	public function getSubscription(int $product_id, int $subscription_plan_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_subscription` `ps` LEFT JOIN `" . DB_PREFIX . "subscription_plan` `sp` ON (`ps`.`subscription_plan_id` = `sp`.`subscription_plan_id`) WHERE `ps`.`product_id` = '" . (int)$product_id . "' AND `ps`.`subscription_plan_id` = '" . (int)$subscription_plan_id . "' AND `ps`.`customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `sp`.`status` = '1'");

		return $query->row;
	}

	/**
	 * Get Subscriptions
	 *
	 * Get the record of the product subscription records in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> subscription records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $subscriptions = $this->model_catalog_product->getSubscriptions($product_id);
	 */
	public function getSubscriptions(int $product_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_subscription` `ps` LEFT JOIN `" . DB_PREFIX . "subscription_plan` `sp` ON (`ps`.`subscription_plan_id` = `sp`.`subscription_plan_id`) LEFT JOIN `" . DB_PREFIX . "subscription_plan_description` `spd` ON (`sp`.`subscription_plan_id` = `spd`.`subscription_plan_id`) WHERE `ps`.`product_id` = '" . (int)$product_id . "' AND `ps`.`customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `spd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `sp`.`status` = '1' ORDER BY `sp`.`sort_order` ASC");

		return $query->rows;
	}

	/**
	 * Get Layout ID
	 *
	 * Get the record of the product layout record in the database.
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return int layout record that has product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $layout_id = $this->model_catalog_product->getLayoutId($product_id);
	 */
	public function getLayoutId(int $product_id): int {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_to_layout` WHERE `product_id` = '" . (int)$product_id . "' AND `store_id` = '" . (int)$this->config->get('config_store_id') . "'");

		if ($query->num_rows) {
			return (int)$query->row['layout_id'];
		} else {
			return 0;
		}
	}

	/**
	 * Get Related
	 *
	 * Get the record of the product related record in the database.*
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> related records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $results = $this->model_catalog_product->getRelated($product_id);
	 */
	public function getRelated(int $product_id): array {
		$sql = "SELECT DISTINCT *, `pd`.`name` AS `name`, `p`.`image`, " . $this->statement['discount'] . ", " . $this->statement['special'] . ", " . $this->statement['reward'] . ", " . $this->statement['review'] . " FROM `" . DB_PREFIX . "product_related` `pr` LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p2s`.`product_id` = `pr`.`product_id` AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "') LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `pr`.`related_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND (COALESCE(`p`.`admin_only_product`, 0) = 0)) LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `pr`.`product_id` = '" . (int)$product_id . "' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'" . $this->excludeCompoundedMedicineSql();

		$key = md5($sql);

		$product_data = $this->cache->get('product.' . $key);

		if (!$product_data) {
			$query = $this->db->query($sql);

			$product_data = $query->rows;

			$this->cache->set('product.' . $key, $product_data);
		}

		return (array)$product_data;
	}
	/**
	 * Get Bundled Products
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getBundledProducts(int $product_id): array {
		$sql = "SELECT DISTINCT *, `pd`.`name` AS `name`, `p`.`image`, " . $this->statement['discount'] . ", " . $this->statement['special'] . ", " . $this->statement['reward'] . ", " . $this->statement['review'] . " FROM `" . DB_PREFIX . "product_bundled_products` `pbp` LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p2s`.`product_id` = `pbp`.`product_id` AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "') LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `pbp`.`bundled_product_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND (COALESCE(`p`.`admin_only_product`, 0) = 0)) LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `pbp`.`product_id` = '" . (int)$product_id . "' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'" . $this->excludeCompoundedMedicineSql();

		$key = md5($sql);

		$product_data = $this->cache->get('product.' . $key);

		if (!$product_data) {
			$query = $this->db->query($sql);

			$product_data = $query->rows;

			$this->cache->set('product.' . $key, $product_data);
		}

		return (array)$product_data;
	}
	/**
	 * Get Alternative
	 *
	 * Get the record of the product alternative record in the database.*
	 *
	 * @param int $product_id primary key of the product record
	 *
	 * @return array<int, array<string, mixed>> alternative records that have product ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $results = $this->model_catalog_product->getAlternative($product_id);
	 */
	public function getAlternative(int $product_id): array {
		$sql = "SELECT DISTINCT *, `pd`.`name` AS `name`, `p`.`image`, " . $this->statement['discount'] . ", " . $this->statement['special'] . ", " . $this->statement['reward'] . ", " . $this->statement['review'] . " FROM `" . DB_PREFIX . "product_alternative` `pr` LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p2s`.`product_id` = `pr`.`product_id` AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "') LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `pr`.`alternative_id` AND `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND (COALESCE(`p`.`admin_only_product`, 0) = 0)) LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `pr`.`product_id` = '" . (int)$product_id . "' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'" . $this->excludeCompoundedMedicineSql();

		$key = md5($sql);

		$product_data = $this->cache->get('product.' . $key);

		if (!$product_data) {
			$query = $this->db->query($sql);

			$product_data = $query->rows;

			$this->cache->set('product.' . $key, $product_data);
		}

		return (array)$product_data;
	}
	/**
	 * Get Specials
	 *
	 * Get the record of the product special records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> special records
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $results = $this->model_catalog_product->getSpecials();
	 */
	public function getSpecials(array $data = []): array {
		$sql = "SELECT *, `p`.`price`, `ps`.`price` as `special`, " . $this->statement['discount'] . ", " . $this->statement['reward'] . ", " . $this->statement['review'] . " FROM (SELECT DISTINCT * FROM `" . DB_PREFIX . "product_discount` WHERE `customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `quantity` = '1' AND `special` = '1' AND ((`date_start` = '0000-00-00' OR `date_start` < NOW()) AND (`date_end` = '0000-00-00' OR `date_end` > NOW())) GROUP BY `product_id` ORDER BY `priority` ASC) `ps` LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`ps`.`product_id` = `p2s`.`product_id`) LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p2s`.`product_id` = `p`.`product_id`) LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND (COALESCE(`p`.`admin_only_product`, 0) = 0)" . $this->excludeCompoundedMedicineSql();

		$sort_data = [
			'pd.name',
			'p.model',
			'p.price',
			'rating',
			'p.sort_order'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			if ($data['sort'] == 'pd.name' || $data['sort'] == 'p.model') {
				$sql .= " ORDER BY LCASE(" . $data['sort'] . ")";
			} elseif ($data['sort'] == 'p.price') {
				$sql .= " ORDER BY (CASE WHEN `special` IS NOT NULL THEN `special` WHEN `discount` IS NOT NULL THEN `discount` ELSE `p`.`price` END)";
			} else {
				$sql .= " ORDER BY " . $data['sort'];
			}
		} else {
			$sql .= " ORDER BY `p`.`sort_order`";
		}

		if (isset($data['order']) && ($data['order'] == 'DESC')) {
			$sql .= " DESC, LCASE(`pd`.`name`) DESC";
		} else {
			$sql .= " ASC, LCASE(`pd`.`name`) ASC";
		}

		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		$key = md5($sql);

		$product_data = $this->cache->get('product.' . $key);

		if (!$product_data) {
			$query = $this->db->query($sql);

			$product_data = $query->rows;

			$this->cache->set('product.' . $key, $product_data);
		}

		return (array)$product_data;
	}

	/**
	 * Get Total Specials
	 *
	 * Get the total number of total product special records in the database.
	 *
	 * @return int total number of special records
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $special_total = $this->model_catalog_product->getTotalSpecials();
	 */
	public function getTotalSpecials(): int {
		$query = $this->db->query("SELECT COUNT(`ps`.`product_id`) AS `total` FROM (SELECT DISTINCT * FROM `" . DB_PREFIX . "product_discount` WHERE `customer_group_id` = '" . (int)$this->config->get('config_customer_group_id') . "' AND `quantity` = '1' AND `special` = '1' AND ((`date_end` = '0000-00-00' OR `date_end` > NOW()) AND (`date_start` = '0000-00-00' OR `date_start` < NOW())) GROUP BY `product_id`) `ps` LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`ps`.`product_id` = `p2s`.`product_id`) LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p2s`.`product_id` = `p`.`product_id`) WHERE `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND (COALESCE(`p`.`admin_only_product`, 0) = 0)" . $this->excludeCompoundedMedicineSql());

		if (isset($query->row['total'])) {
			return (int)$query->row['total'];
		} else {
			return 0;
		}
	}

	/**
	 * Add Report
	 *
	 * Create a new product report record in the database.
	 *
	 * @param int    $product_id primary key of the product record
	 * @param string $ip
	 * @param string $country
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/product');
	 *
	 * $this->model_catalog_product->addReport($product_id, $ip, $country);
	 */
	public function addReport(int $product_id, string $ip, string $country = ''): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "product_report` SET `product_id` = '" . (int)$product_id . "', `store_id` = '" . (int)$this->config->get('config_store_id') . "', `ip` = '" . $this->db->escape($ip) . "', `country` = '" . $this->db->escape($country) . "', `date_added` = NOW()");
	}

	public function getProductEan(int $product_id): string {
		$query = $this->db->query("
			SELECT value 
			FROM " . DB_PREFIX . "product_code 
			WHERE product_id = " . (int)$product_id . " AND code = 'ean'"
		);
		return $query->row['value'] ?? '';
	}

	public function requestAccess($product_id, $upload_code, $customer_id):void {
		$this->db->query("INSERT INTO " . DB_PREFIX . "product_access SET product_id = '".$this->db->escape($product_id)."', customer_id = '".$this->db->escape($customer_id)."', upload_code = '".$this->db->escape($upload_code)."', requested_when = NOW()");
		$query = $this->db->query("SELECT upload_id, filename, name FROM " . DB_PREFIX . "upload WHERE code = '".$this->db->escape($this->request->post['upload_code'])."'");
		$uploaded_filename = $query->row['filename'];
		$real_filename = $query->row['name'];
		$upload_id = $query->row['upload_id'];
		copy(DIR_UPLOAD.$uploaded_filename, DIR_UPLOAD.$real_filename);

		$mail_data = array();
		$this->load->model('account/customer');
		$customer_info = $this->model_account_customer->getCustomer($customer_id);
		$mail_data['customer_details'] = $customer_info['firstname'] . ' ' . $customer_info['lastname'] . ' (' . $customer_info['email'] . ')';
		$this->load->model('catalog/product');
		$product_info = $this->model_catalog_product->getProduct($product_id);
		$mail_data['product_id'] = $product_info['product_id'];
		$mail_data['name'] = $product_info['name'];
		$mail_data['firstname'] = $customer_info['firstname'];
		$mail_data['lastname'] = $customer_info['lastname'];
		$mail_data['email'] = $customer_info['email'];
		$mail_data['telephone'] = $customer_info['telephone'];


		$mail_data['ean'] = $this->getProductEan($product_id);
		$mail_data['request_date'] = date("d/m/y @ h:i a");
		

		if ($this->config->get('config_mail_engine')) {
			$subject = "A customer is requesting access to a Restricted Products";
			$mail_option = [
				'parameter'     => $this->config->get('config_mail_parameter'),
				'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
				'smtp_username' => $this->config->get('config_mail_smtp_username'),
				'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
				'smtp_port'     => $this->config->get('config_mail_smtp_port'),
				'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
			];

			$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
			$mail->setTo($this->config->get('config_email'));
			$mail->setFrom($this->config->get('config_email'));
			$mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
			$mail->setSubject($subject);
			//$mail->setHtml($this->load->view('mail/product_access_request', $mail_data));
			$mail->addAttachment(DIR_UPLOAD . $real_filename);
			//$mail->send();
			

			$email_params = array(
				'type' => 'admin.product_access_request',
				'mail' => $mail,
				'data' => $mail_data,
			);

			try {
				if (version_compare(VERSION, '4', '>=')) {
					$this->load->model('extension/pro_email/tool/pro_email');
					$this->model_extension_pro_email_tool_pro_email->generate($email_params);
				} else {
					$this->load->model('tool/pro_email');
					$this->model_tool_pro_email->generate($email_params);
				}
			} catch (\Throwable $e) {
				$this->log->write('Product access request email failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
			}
			
			# Delete the upload
			$this->load->model('tool/upload');
			$this->model_tool_upload->deleteUpload($upload_id);
			unlink(DIR_UPLOAD.$real_filename);
		}
	
	}
	
	public function isPendingAccess($product_id): int {
		if (!$product_id) {
			return 0;
		}
		$query = $this->db->query("
		  SELECT COUNT(*) AS num_pending
		  FROM " . DB_PREFIX . "product p, ".DB_PREFIX."product_access pa
		  WHERE
		    p.product_id = pa.product_id AND
		    p.product_id = {$product_id} AND
		    pa.customer_id = {$this->customer->getId()} AND
		    pa.status = -1
		");
		
		if ($query->num_rows) {
			return (int)$query->row['num_pending'];
		} else {
			return 0;
		}
	}

	public function isPrescription($product_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS num_prescription FROM " . DB_PREFIX . "product WHERE prescription=1 AND prescription_type_id IN ('4','8') AND product_id = '" . (int)$product_id . "'");
    	return $query->row['num_prescription'];
  	} 

	public function hasMedcanAccessByCustomer($customer_id): bool {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM " . DB_PREFIX . "category_access WHERE customer_id = '".$this->db->escape($customer_id)."' AND status = 1");
		if($query->num_rows === 0) {
			return true;
		} else {
			return false;
		}
	}

	public function isMedcanProduct($product_id): int {
		$query = $this->db->query("SELECT medcan FROM " . DB_PREFIX . "product WHERE product_id = '" . (int)$product_id . "'");
		if($query->row['medcan'] == 1){
			return true;
		} else {
			return false;
		}
	}

	private function isHiddenCompoundedMedicine(int $product_id, array $product): bool {
		if ((int)($product['compounding'] ?? 0) === 1) {
			return true;
		}

		if (stripos((string)($product['name'] ?? ''), 'Compounded') !== false) {
			return true;
		}

		$query = $this->db->query("SELECT 1 AS `hit` FROM `" . DB_PREFIX . "product_to_category` WHERE `product_id` = '" . (int)$product_id . "' AND `category_id` = '" . $this->compoundedMedicineCategoryId() . "' LIMIT 1");

		return (bool)$query->num_rows;
	}

	public function excludeCompoundedMedicineSql(string $alias = 'p'): string {
		if ($this->compoundedMedicineLibraryReady()) {
			return \Opencart\System\Library\CompoundedMedicine::excludeProductSql(DB_PREFIX, $alias);
		}

		return $this->excludeCompoundedMedicineSqlFallback($alias);
	}

	private function compoundedMedicineCategoryId(): int {
		if ($this->compoundedMedicineLibraryReady()) {
			return (int)\Opencart\System\Library\CompoundedMedicine::CATEGORY_ID;
		}

		return 548;
	}

	private function compoundedMedicineLibraryReady(): bool {
		static $ready = null;

		if ($ready !== null) {
			return $ready;
		}

		try {
			$file = DIR_SYSTEM . 'library/compounded_medicine.php';
			$ready = is_file($file) && class_exists(\Opencart\System\Library\CompoundedMedicine::class);
		} catch (\Throwable $e) {
			$ready = false;
		}

		return $ready;
	}

	private function excludeCompoundedMedicineSqlFallback(string $alias = 'p'): string {
		$alias = preg_replace('/[^A-Za-z0-9_]/', '', $alias) ?: 'p';

		return " AND (COALESCE(`" . $alias . "`.`compounding`, 0) = 0)"
			. " AND NOT EXISTS (SELECT 1 FROM `" . DB_PREFIX . "product_to_category` `p2c_cmp`"
			. " WHERE `p2c_cmp`.`product_id` = `" . $alias . "`.`product_id`"
			. " AND `p2c_cmp`.`category_id` = '548')"
			. " AND NOT EXISTS (SELECT 1 FROM `" . DB_PREFIX . "product_description` `pd_cmp`"
			. " WHERE `pd_cmp`.`product_id` = `" . $alias . "`.`product_id`"
			. " AND `pd_cmp`.`name` LIKE '%Compounded%')";
	}

	private function getSmokingCessationAtExclusionSql(): string {
		$at_category_id = (int)$this->config->get('config_smoking_cessation_at_category_id');

		if ($at_category_id < 1) {
			$at_category_id = 552;
		}

		return " AND `p`.`product_id` NOT IN (
			SELECT DISTINCT `p2c`.`product_id`
			FROM `" . DB_PREFIX . "product_to_category` `p2c`
			INNER JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`)
			WHERE `cp`.`path_id` = '" . (int)$at_category_id . "'
		)";
	}

	public function isFridgeline($product_id): bool {
		$query = $this->db->query("SELECT fridgeline FROM " . DB_PREFIX . "product WHERE product_id = '" . (int)$product_id . "'");
		return isset($query->row['fridgeline']) && (int)$query->row['fridgeline'] === 1;
	}

	/**
	 * Get minimal product fields by model values
	 *
	 * Returns minimal fields for products matching provided model values.
	 *
	 * @param array<int|string> $models
	 * @param int               $start
	 * @param int               $limit
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getProductsBasicByModels(array $models, int $start = 0, int $limit = 20): array {
		$models = array_values(array_unique(array_filter(array_map('intval', $models))));

		if (!$models) {
			return [];
		}

		if ($start < 0) {
			$start = 0;
		}

		if ($limit < 1) {
			$limit = 20;
		}

		$sql  = "SELECT DISTINCT `p`.`product_id`, `pd`.`name`, `p`.`image`, `p`.`price`, `p`.`tax_class_id`, ";
		$sql .= "`p`.`retail_price`, `p`.`minimum`, `p`.`nicotine_vaping`, `p`.`smoking_cessation_device`, `p`.`rating`, `p`.`freebie`, ";
		$sql .= "`m`.`name` AS `manufacturer_name`, ";
		$sql .= " " . $this->statement['discount'] . ", " . $this->statement['special'];
		$sql .= " FROM `" . DB_PREFIX . "product_to_store` `p2s`";
		$sql .= " LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2s`.`product_id` AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `p`.`status` = '1' AND `p`.`date_available` <= NOW())";
		$sql .= " LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`)";
		$sql .= " LEFT JOIN `" . DB_PREFIX . "manufacturer` `m` ON (`p`.`manufacturer_id` = `m`.`manufacturer_id`)";
		$sql .= " WHERE `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'";
		$sql .= " AND (COALESCE(`p`.`admin_only_product`, 0) = 0)";
		$sql .= $this->excludeCompoundedMedicineSql();
		$sql .= " AND `p`.`model` IN (" . implode(',', $models) . ")";
		$sql .= " GROUP BY `p`.`product_id`";
		$sql .= " ORDER BY `p`.`sort_order` ASC, LCASE(`pd`.`name`) ASC";
		$sql .= " LIMIT " . (int)$start . "," . (int)$limit;

		$query = $this->db->query($sql);

		$products = $query->rows;
		foreach ($products as &$product) {
			$product['href'] = $this->url->link('product/product', 'product_id=' . $product['product_id'], true);
		}
		return $products;
	}
}
