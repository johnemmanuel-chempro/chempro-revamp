<?php
namespace Opencart\Catalog\Model\Extension\Opencart\Module;

class PromotionManager extends \Opencart\System\Engine\Model {
	private const OPTION_FREEBIE_KEY = 'promotion_freebie';

	/** Path segment before promotion SEO slug (e.g. /special-offers/my-promo). */
	public const SEO_PATH_PREFIX = 'special-offers';

	/**
	 * Get promotions that are active (enabled, within date range) with prerequisites and freebies.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getActivePromotions(): array {
		$today = date('Y-m-d');
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion`
			WHERE `status` = 1
			AND `date_start` <= '" . $this->db->escape($today) . "'
			AND `date_end` >= '" . $this->db->escape($today) . "'
			ORDER BY `sort_order` ASC, `promotion_id` DESC");
		$promotions = [];
		foreach ($query->rows as $row) {
			$promotions[(int)$row['promotion_id']] = $this->formatActivePromotionRow($row);
		}
		return $promotions;
	}

	/**
	 * Single active promotion by id (for landing page), or empty array if not found/inactive.
	 *
	 * @return array<string, mixed>
	 */
	public function getActivePromotion(int $promotion_id): array {
		$today = date('Y-m-d');
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion`
			WHERE `promotion_id` = '" . (int)$promotion_id . "'
			AND `status` = 1
			AND `date_start` <= '" . $this->db->escape($today) . "'
			AND `date_end` >= '" . $this->db->escape($today) . "'");
		if (!$query->num_rows) {
			return [];
		}

		return $this->formatActivePromotionRow($query->row);
	}

	/**
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	protected function formatActivePromotionRow(array $row): array {
		$promotion_id = (int)$row['promotion_id'];

		return [
			'promotion_id'          => $promotion_id,
			'name'                  => $row['name'],
			'description'           => (string)($row['description'] ?? ''),
			'seo_url'               => (string)($row['seo_url'] ?? ''),
			'sort_order'            => (int)($row['sort_order'] ?? 0),
			'date_start'            => $row['date_start'],
			'date_end'              => $row['date_end'],
			'status'                => (int)$row['status'],
			'prerequisite_any'      => (int)($row['prerequisite_any'] ?? 0),
			'prerequisite_any_qty'  => (int)($row['prerequisite_any_qty'] ?? 0),
			'brand_any_qty'         => (int)($row['brand_any_qty'] ?? 0),
			'category_any_qty'      => (int)($row['category_any_qty'] ?? 0),
			'minimum_total'         => (float)($row['minimum_total'] ?? 0),
			'thumb_banner'          => (string)($row['thumb_banner'] ?? ''),
			'landing_banner_web'    => (string)($row['landing_banner_web'] ?? ''),
			'landing_banner_mobile' => (string)($row['landing_banner_mobile'] ?? ''),
			'prerequisites'         => $this->getPrerequisites($promotion_id),
			'freebies'              => $this->getFreebies($promotion_id),
			'manufacturers'         => $this->getManufacturers($promotion_id),
			'categories'            => $this->getCategories($promotion_id),
			'exclude_products'      => $this->getExcludeProductIds($promotion_id),
			'exclude_categories'    => $this->getExcludeCategoryIds($promotion_id),
		];
	}

	/**
	 * SEO slug stored on the promotion row (for public URLs).
	 */
	public function getPromotionSeoSlug(int $promotion_id): string {
		$query = $this->db->query("SELECT `seo_url` FROM `" . DB_PREFIX . "promotion` WHERE `promotion_id` = '" . (int)$promotion_id . "' LIMIT 1");
		if (!$query->num_rows) {
			return '';
		}

		return trim((string)($query->row['seo_url'] ?? ''));
	}

	/**
	 * Active promotion id matching a public SEO slug, or 0.
	 */
	public function getPromotionIdBySeoUrl(string $slug): int {
		$slug = trim($slug);
		if ($slug === '' || !oc_validate_path($slug)) {
			return 0;
		}

		$today = date('Y-m-d');
		$query = $this->db->query("SELECT `promotion_id` FROM `" . DB_PREFIX . "promotion`
			WHERE `seo_url` = '" . $this->db->escape($slug) . "'
			AND `status` = '1'
			AND `date_start` <= '" . $this->db->escape($today) . "'
			AND `date_end` >= '" . $this->db->escape($today) . "'
			LIMIT 1");

		return $query->num_rows ? (int)$query->row['promotion_id'] : 0;
	}

	public function getPrerequisites(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion_prerequisite`
			WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->rows;
	}

	public function getFreebies(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion_freebie`
			WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->rows;
	}

	/**
	 * Get manufacturer_ids selected for this promotion (brands).
	 *
	 * @param int $promotion_id
	 * @return array<int>
	 */
	public function getManufacturers(int $promotion_id): array {
		$query = $this->db->query("SELECT `manufacturer_id` FROM `" . DB_PREFIX . "promotion_manufacturer` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$ids = [];
		foreach ($query->rows as $row) {
			$ids[] = (int)$row['manufacturer_id'];
		}
		return $ids;
	}

	/**
	 * Get manufacturer_ids of products currently in cart (non-freebie). Used for brand condition.
	 *
	 * @param array<int, int> $cart_quantities product_id => quantity
	 * @return array<int>
	 */
	protected function getCartManufacturerIds(array $cart_quantities): array {
		$product_ids = array_keys($cart_quantities);
		if (empty($product_ids)) {
			return [];
		}
		$ids = array_map('intval', $product_ids);
		$query = $this->db->query("SELECT DISTINCT `manufacturer_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` IN (" . implode(',', $ids) . ") AND `manufacturer_id` > 0");
		$result = [];
		foreach ($query->rows as $row) {
			$result[] = (int)$row['manufacturer_id'];
		}
		return $result;
	}

	/**
	 * Get combined quantity of cart products that belong to selected manufacturers.
	 *
	 * @param array<int, int> $cart_quantities product_id => quantity
	 * @param array<int>      $manufacturer_ids
	 * @return int
	 */
	protected function getCartBrandQuantity(array $cart_quantities, array $manufacturer_ids): int {
		if (empty($cart_quantities) || empty($manufacturer_ids)) {
			return 0;
		}
		$product_ids = array_keys($cart_quantities);
		$ids = array_map('intval', $product_ids);
		$allowed = array_flip(array_map('intval', $manufacturer_ids));
		$total = 0;
		$query = $this->db->query("SELECT `product_id`, `manufacturer_id` FROM `" . DB_PREFIX . "product` WHERE `product_id` IN (" . implode(',', $ids) . ") AND `manufacturer_id` > 0");
		foreach ($query->rows as $row) {
			$pid = (int)$row['product_id'];
			$mid = (int)$row['manufacturer_id'];
			if (isset($allowed[$mid]) && isset($cart_quantities[$pid])) {
				$total += (int)$cart_quantities[$pid];
			}
		}
		return $total;
	}

	/**
	 * Get category_ids selected for this promotion.
	 *
	 * @param int $promotion_id
	 * @return array<int>
	 */
	public function getCategories(int $promotion_id): array {
		$query = $this->db->query("SELECT `category_id` FROM `" . DB_PREFIX . "promotion_category` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$ids = [];
		foreach ($query->rows as $row) {
			$ids[] = (int)$row['category_id'];
		}
		return $ids;
	}

	/**
	 * Product IDs for catalog listing on promotion landing: prerequisites + brands + categories (incl. subcategories).
	 *
	 * @param array<string, mixed> $promotion Row from getActivePromotion() / formatActivePromotionRow()
	 * @return array<int>
	 */
	public function getPromotionListingProductIds(array $promotion): array {
		$this->load->model('catalog/product');
		$store_id = (int)$this->config->get('config_store_id');
		$ids = [];

		foreach ($promotion['prerequisites'] ?? [] as $row) {
			$pid = (int)($row['product_id'] ?? 0);
			if ($pid > 0) {
				$ids[] = $pid;
			}
		}

		$mids = array_values(array_unique(array_filter(array_map('intval', $promotion['manufacturers'] ?? []))));
		if ($mids !== []) {
			$query = $this->db->query(
				"SELECT DISTINCT `p`.`product_id` FROM `" . DB_PREFIX . "product` `p` " .
				"INNER JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p`.`product_id` = `p2s`.`product_id` AND `p2s`.`store_id` = '" . $store_id . "') " .
				"WHERE `p`.`status` = '1' AND `p`.`date_available` <= NOW() " .
				"AND (COALESCE(`p`.`admin_only_product`, 0) = 0) " .
				$this->model_catalog_product->excludeCompoundedMedicineSql() . " " .
				"AND `p`.`manufacturer_id` IN (" . implode(',', $mids) . ")"
			);
			foreach ($query->rows as $row) {
				$ids[] = (int)$row['product_id'];
			}
		}

		$cids = array_values(array_unique(array_filter(array_map('intval', $promotion['categories'] ?? []))));
		if ($cids !== []) {
			$query = $this->db->query(
				"SELECT DISTINCT `p`.`product_id` FROM `" . DB_PREFIX . "product` `p` " .
				"INNER JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p`.`product_id` = `p2s`.`product_id` AND `p2s`.`store_id` = '" . $store_id . "') " .
				"INNER JOIN `" . DB_PREFIX . "product_to_category` `p2c` ON (`p`.`product_id` = `p2c`.`product_id`) " .
				"INNER JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`) " .
				"WHERE `p`.`status` = '1' AND `p`.`date_available` <= NOW() " .
				"AND (COALESCE(`p`.`admin_only_product`, 0) = 0) " .
				$this->model_catalog_product->excludeCompoundedMedicineSql() . " " .
				"AND `cp`.`path_id` IN (" . implode(',', $cids) . ")"
			);
			foreach ($query->rows as $row) {
				$ids[] = (int)$row['product_id'];
			}
		}

		$ids = array_values(array_unique(array_filter($ids)));

		$exclude_pids = array_values(array_unique(array_filter(array_map('intval', $promotion['exclude_products'] ?? []))));
		if ($exclude_pids !== [] && $ids !== []) {
			$exclude_set = array_flip($exclude_pids);
			$ids = array_values(array_filter($ids, static function (int $id) use ($exclude_set): bool {
				return !isset($exclude_set[$id]);
			}));
		}

		$exclude_cids = array_values(array_unique(array_filter(array_map('intval', $promotion['exclude_categories'] ?? []))));
		if ($exclude_cids !== [] && $ids !== []) {
			$ids_int = array_map('intval', $ids);
			$query = $this->db->query(
				"SELECT DISTINCT `p2c`.`product_id` FROM `" . DB_PREFIX . "product_to_category` `p2c` " .
				"INNER JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`) " .
				"WHERE `p2c`.`product_id` IN (" . implode(',', $ids_int) . ") " .
				"AND `cp`.`path_id` IN (" . implode(',', $exclude_cids) . ")"
			);
			$excluded_by_category = [];
			foreach ($query->rows as $row) {
				$excluded_by_category[(int)$row['product_id']] = true;
			}
			if ($excluded_by_category !== []) {
				$ids = array_values(array_filter($ids, static function (int $id) use ($excluded_by_category): bool {
					return !isset($excluded_by_category[$id]);
				}));
			}
		}

		return $ids;
	}

	/**
	 * Get category_ids of products currently in cart (from product_to_category). Used for category condition.
	 *
	 * @param array<int, int> $cart_quantities product_id => quantity
	 * @return array<int>
	 */
	protected function getCartCategoryIds(array $cart_quantities): array {
		$product_ids = array_keys($cart_quantities);
		if (empty($product_ids)) {
			return [];
		}
		$ids = array_map('intval', $product_ids);
		$query = $this->db->query("SELECT DISTINCT `category_id` FROM `" . DB_PREFIX . "product_to_category` WHERE `product_id` IN (" . implode(',', $ids) . ")");
		$result = [];
		foreach ($query->rows as $row) {
			$result[] = (int)$row['category_id'];
		}
		return $result;
	}

	/**
	 * Get combined quantity of cart products that belong to selected categories.
	 *
	 * A product that matches multiple selected categories is counted once.
	 *
	 * @param array<int, int> $cart_quantities product_id => quantity
	 * @param array<int>      $category_ids
	 * @return int
	 */
	protected function getCartCategoryQuantity(array $cart_quantities, array $category_ids): int {
		if (empty($cart_quantities) || empty($category_ids)) {
			return 0;
		}
		$product_ids = array_keys($cart_quantities);
		$ids = array_map('intval', $product_ids);
		$allowed = array_flip(array_map('intval', $category_ids));
		$total = 0;
		$counted = [];
		$query = $this->db->query("SELECT `product_id`, `category_id` FROM `" . DB_PREFIX . "product_to_category` WHERE `product_id` IN (" . implode(',', $ids) . ")");
		foreach ($query->rows as $row) {
			$pid = (int)$row['product_id'];
			$cid = (int)$row['category_id'];
			if (isset($allowed[$cid]) && isset($cart_quantities[$pid]) && !isset($counted[$pid])) {
				$total += (int)$cart_quantities[$pid];
				$counted[$pid] = true;
			}
		}
		return $total;
	}

	/**
	 * Get product_ids excluded for this promotion.
	 *
	 * @param int $promotion_id
	 * @return array<int>
	 */
	public function getExcludeProductIds(int $promotion_id): array {
		$query = $this->db->query("SELECT `product_id` FROM `" . DB_PREFIX . "promotion_exclude_product` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$ids = [];
		foreach ($query->rows as $row) {
			$ids[] = (int)$row['product_id'];
		}
		return $ids;
	}

	/**
	 * Get category_ids excluded for this promotion.
	 *
	 * @param int $promotion_id
	 * @return array<int>
	 */
	public function getExcludeCategoryIds(int $promotion_id): array {
		$query = $this->db->query("SELECT `category_id` FROM `" . DB_PREFIX . "promotion_exclude_category` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$ids = [];
		foreach ($query->rows as $row) {
			$ids[] = (int)$row['category_id'];
		}
		return $ids;
	}

	/**
	 * Filter cart product quantities down to only eligible products (not excluded by product or category).
	 *
	 * @param array<int, int> $cart_quantities product_id => quantity
	 * @param array<int>      $exclude_products
	 * @param array<int>      $exclude_categories
	 * @return array<int, int> eligible product_id => quantity
	 */
	protected function getEligibleCartQuantities(array $cart_quantities, array $exclude_products, array $exclude_categories): array {
		if (empty($cart_quantities)) {
			return [];
		}

		$eligible = $cart_quantities;

		// Remove directly excluded products
		if (!empty($exclude_products)) {
			$exclude_set = array_flip(array_map('intval', $exclude_products));
			foreach (array_keys($eligible) as $pid) {
				if (isset($exclude_set[(int)$pid])) {
					unset($eligible[$pid]);
				}
			}
		}

		// Remove products that belong to excluded categories (including subcategories)
		if (!empty($exclude_categories) && !empty($eligible)) {
			$ids = array_map('intval', array_keys($eligible));
			$exclude_cids = array_map('intval', $exclude_categories);
			$query = $this->db->query(
				"SELECT DISTINCT `p2c`.`product_id` FROM `" . DB_PREFIX . "product_to_category` `p2c` " .
				"INNER JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`) " .
				"WHERE `p2c`.`product_id` IN (" . implode(',', $ids) . ") " .
				"AND `cp`.`path_id` IN (" . implode(',', $exclude_cids) . ")"
			);
			$has_excluded_cat = [];
			foreach ($query->rows as $row) {
				$has_excluded_cat[(int)$row['product_id']] = true;
			}
			foreach (array_keys($eligible) as $pid) {
				if (isset($has_excluded_cat[(int)$pid])) {
					unset($eligible[$pid]);
				}
			}
		}

		return $eligible;
	}

	/**
	 * Cart product IDs (from eligible quantities) that belong to selected manufacturers.
	 *
	 * @param array<int, int> $eligible_quantities
	 * @param array<int>      $manufacturer_ids
	 * @return array<int, true>
	 */
	protected function getCartProductIdsMatchingManufacturers(array $eligible_quantities, array $manufacturer_ids): array {
		if (empty($eligible_quantities) || empty($manufacturer_ids)) {
			return [];
		}
		$ids = array_map('intval', array_keys($eligible_quantities));
		$mids = array_map('intval', $manufacturer_ids);
		$query = $this->db->query(
			"SELECT `product_id` FROM `" . DB_PREFIX . "product` " .
			"WHERE `product_id` IN (" . implode(',', $ids) . ") " .
			"AND `manufacturer_id` IN (" . implode(',', $mids) . ")"
		);
		$result = [];
		foreach ($query->rows as $row) {
			$result[(int)$row['product_id']] = true;
		}
		return $result;
	}

	/**
	 * Cart product IDs (from eligible quantities) in selected categories (incl. subcategories).
	 *
	 * @param array<int, int> $eligible_quantities
	 * @param array<int>      $category_ids
	 * @return array<int, true>
	 */
	protected function getCartProductIdsMatchingCategories(array $eligible_quantities, array $category_ids): array {
		if (empty($eligible_quantities) || empty($category_ids)) {
			return [];
		}
		$ids = array_map('intval', array_keys($eligible_quantities));
		$cids = array_map('intval', $category_ids);
		$query = $this->db->query(
			"SELECT DISTINCT `p2c`.`product_id` FROM `" . DB_PREFIX . "product_to_category` `p2c` " .
			"INNER JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`) " .
			"WHERE `p2c`.`product_id` IN (" . implode(',', $ids) . ") " .
			"AND `cp`.`path_id` IN (" . implode(',', $cids) . ")"
		);
		$result = [];
		foreach ($query->rows as $row) {
			$result[(int)$row['product_id']] = true;
		}
		return $result;
	}

	/**
	 * Product IDs whose line totals count toward minimum_total for this promotion.
	 *
	 * When prerequisites, brands, or categories are configured, only matching cart products
	 * (that are not excluded) are included. Otherwise all eligible cart products count.
	 *
	 * @param array<string, mixed> $promotion
	 * @param array<int, int>      $eligible_quantities
	 * @return array<int, true>
	 */
	protected function getMinimumTotalScopeProductIds(array $promotion, array $eligible_quantities): array {
		if (empty($eligible_quantities)) {
			return [];
		}

		$prerequisites = $promotion['prerequisites'] ?? [];
		$manufacturer_ids = $promotion['manufacturers'] ?? [];
		$category_ids = $promotion['categories'] ?? [];

		$has_scope = !empty($prerequisites) || !empty($manufacturer_ids) || !empty($category_ids);
		if (!$has_scope) {
			$scope = [];
			foreach (array_keys($eligible_quantities) as $pid) {
				$scope[(int)$pid] = true;
			}
			return $scope;
		}

		$scope = [];

		foreach ($prerequisites as $req) {
			$pid = (int)($req['product_id'] ?? 0);
			if ($pid > 0 && isset($eligible_quantities[$pid])) {
				$scope[$pid] = true;
			}
		}

		if (!empty($manufacturer_ids)) {
			$scope = array_replace($scope, $this->getCartProductIdsMatchingManufacturers($eligible_quantities, $manufacturer_ids));
		}

		if (!empty($category_ids)) {
			$scope = array_replace($scope, $this->getCartProductIdsMatchingCategories($eligible_quantities, $category_ids));
		}

		return $scope;
	}

	/**
	 * Sum cart line totals for products in the minimum-total scope (non-excluded, scope-filtered).
	 *
	 * @param array<int, true> $scope_product_ids
	 * @return float
	 */
	protected function getCartSubtotalForProductIds(array $scope_product_ids): float {
		if (empty($scope_product_ids)) {
			return 0.0;
		}
		$subtotal = 0.0;
		foreach ($this->cart->getProducts() as $product) {
			if (!empty($product['is_freebie'])) {
				continue;
			}
			$pid = (int)$product['product_id'];
			if (!isset($scope_product_ids[$pid])) {
				continue;
			}
			$subtotal += (float)$product['total'];
		}
		return $subtotal;
	}

	/**
	 * Check if cart quantities satisfy the promotion's prerequisite requirements.
	 *
	 * @param array<string, mixed> $promotion
	 * @param array<int, int>      $cart_quantities product_id => quantity (excluding freebie items)
	 * @return bool
	 */
	public function validatePromotionAgainstCart(array $promotion, array $cart_quantities): bool {
		$exclude_products = $promotion['exclude_products'] ?? [];
		$exclude_categories = $promotion['exclude_categories'] ?? [];

		// Work with eligible (non-excluded) products only
		$eligible_quantities = $this->getEligibleCartQuantities($cart_quantities, $exclude_products, $exclude_categories);

		$minimum_total = round((float)($promotion['minimum_total'] ?? 0), 2);
		if ($minimum_total > 0) {
			$scope_product_ids = $this->getMinimumTotalScopeProductIds($promotion, $eligible_quantities);
			$subtotal = round($this->getCartSubtotalForProductIds($scope_product_ids), 2);
			if ($subtotal < $minimum_total) {
				return false;
			}
		}

		$prerequisites = $promotion['prerequisites'] ?? [];
		$manufacturer_ids = $promotion['manufacturers'] ?? [];
		$category_ids = $promotion['categories'] ?? [];
		$brand_any_qty = (int)($promotion['brand_any_qty'] ?? 0);
		$category_any_qty = (int)($promotion['category_any_qty'] ?? 0);

		// No prerequisite products: qualify by manufacturer (brands), category, and/or minimum total — all selected conditions must be fulfilled
		if (empty($prerequisites)) {
			if (empty($manufacturer_ids) && empty($category_ids)) {
				// Only minimum_total may be set; we already checked it above
				return true;
			}
			// Manufacturer: if set, cart must contain products from selected brands and meet quantity (if configured)
			if (!empty($manufacturer_ids)) {
				$total_brand_qty = $this->getCartBrandQuantity($eligible_quantities, $manufacturer_ids);
				$required = max(0, $brand_any_qty);
				if ($required === 0 && $total_brand_qty < 1) {
					return false;
				}
				if ($required > 0 && $total_brand_qty < $required) {
					return false;
				}
			}
			// Category: if set, cart must contain products from selected categories and meet quantity (if configured)
			if (!empty($category_ids)) {
				$total_cat_qty = $this->getCartCategoryQuantity($eligible_quantities, $category_ids);
				$required_cat = max(0, $category_any_qty);
				if ($required_cat === 0 && $total_cat_qty < 1) {
					return false;
				}
				if ($required_cat > 0 && $total_cat_qty < $required_cat) {
					return false;
				}
			}
			return true;
		}

		$any_mode = !empty($promotion['prerequisite_any']);
		$any_qty = (int)($promotion['prerequisite_any_qty'] ?? 0);

		// When Any is ON and Prerequisite Qty (any) > 0: total combined quantity of prerequisite products must meet the required qty
		if ($any_mode && $any_qty > 0) {
			$total = 0;
			foreach ($prerequisites as $req) {
				$pid = (int)$req['product_id'];
				$total += (int)($cart_quantities[$pid] ?? 0);
			}
			if ($total < $any_qty) {
				return false;
			}
		} else {
			// Any ON (no combined qty): at least one prerequisite satisfied
			// Any OFF: all prerequisites must be satisfied
			foreach ($prerequisites as $req) {
				$pid = (int)$req['product_id'];
				$required = (int)($req['quantity'] ?? 1);
				$in_cart = (int)($eligible_quantities[$pid] ?? 0);
				$satisfied = $in_cart >= $required;
				if ($any_mode) {
					if ($satisfied) {
						break;
					}
				} else {
					if (!$satisfied) {
						return false;
					}
				}
			}
			if ($any_mode) {
				$at_least_one = false;
				foreach ($prerequisites as $req) {
					$pid = (int)$req['product_id'];
					$required = (int)($req['quantity'] ?? 1);
					if ((int)($eligible_quantities[$pid] ?? 0) >= $required) {
						$at_least_one = true;
						break;
					}
				}
				if (!$at_least_one) {
					return false;
				}
			}
		}

		// If promotion has brands (manufacturers) set, cart must contain products from selected brands and meet quantity (if configured)
		if (!empty($manufacturer_ids)) {
			$total_brand_qty = $this->getCartBrandQuantity($eligible_quantities, $manufacturer_ids);
			$required = max(0, $brand_any_qty);
			if ($required === 0 && $total_brand_qty < 1) {
				return false;
			}
			if ($required > 0 && $total_brand_qty < $required) {
				return false;
			}
		}

		// If promotion has categories set, cart must contain products from selected categories and meet quantity (if configured)
		if (!empty($category_ids)) {
			$total_cat_qty = $this->getCartCategoryQuantity($eligible_quantities, $category_ids);
			$required_cat = max(0, $category_any_qty);
			if ($required_cat === 0 && $total_cat_qty < 1) {
				return false;
			}
			if ($required_cat > 0 && $total_cat_qty < $required_cat) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Get product_id => quantity from current cart, excluding promotion freebie rows.
	 *
	 * @return array<int, int>
	 */
	public function getCartProductQuantities(): array {
		$quantities = [];
		$store_id = (int)$this->config->get('config_store_id');
		$customer_id = $this->customer->getId();
		$session_id = $this->session->getId();

		$query = $this->db->query("SELECT `product_id`, `quantity`, `option` FROM `" . DB_PREFIX . "cart`
			WHERE `store_id` = '" . $store_id . "'
			AND `customer_id` = '" . (int)$customer_id . "'
			AND `session_id` = '" . $this->db->escape($session_id) . "'");

		foreach ($query->rows as $row) {
			$option = json_decode($row['option'], true);
			if (is_array($option) && isset($option[self::OPTION_FREEBIE_KEY])) {
				continue;
			}
			$pid = (int)$row['product_id'];
			$quantities[$pid] = (int)($quantities[$pid] ?? 0) + (int)$row['quantity'];
		}
		return $quantities;
	}

	/**
	 * Get product_ids already in cart as freebies for this promotion (to avoid duplicate add).
	 *
	 * @param int $promotion_id
	 * @return array<int, int> product_id => 1
	 */
	public function getFreebieProductIdsInCart(int $promotion_id): array {
		$store_id = (int)$this->config->get('config_store_id');
		$customer_id = $this->customer->getId();
		$session_id = $this->session->getId();
		$option_json = json_encode([self::OPTION_FREEBIE_KEY => $promotion_id]);
		$query = $this->db->query("SELECT `product_id` FROM `" . DB_PREFIX . "cart`
			WHERE `store_id` = '" . $store_id . "'
			AND `customer_id` = '" . (int)$customer_id . "'
			AND `session_id` = '" . $this->db->escape($session_id) . "'
			AND `option` = '" . $this->db->escape($option_json) . "'");
		$ids = [];
		foreach ($query->rows as $row) {
			$ids[(int)$row['product_id']] = 1;
		}
		return $ids;
	}

	/**
	 * Add freebie products for a promotion to the cart (price 0, qty 1, no duplicates).
	 *
	 * @param array<string, mixed> $promotion
	 * @return void
	 */
	public function addFreebiesForPromotion(array $promotion): void {
		$promotion_id = (int)$promotion['promotion_id'];
		$freebies = $promotion['freebies'] ?? [];
		if (empty($freebies)) {
			return;
		}
		$already_in_cart = $this->getFreebieProductIdsInCart($promotion_id);
		$option = [self::OPTION_FREEBIE_KEY => $promotion_id];
		$override = ['price' => 0, 'promotion_id' => $promotion_id, 'is_freebie' => 1];

		foreach ($freebies as $row) {
			$product_id = (int)$row['product_id'];
			if (isset($already_in_cart[$product_id])) {
				continue;
			}
			if (!$this->hasProductQuantity($product_id)) {
				continue;
			}
			$this->cart->add($product_id, 1, $option, 0, $override);
		}
	}

	/**
	 * Check whether a product has available quantity.
	 *
	 * @param int $product_id
	 * @return bool
	 */
	protected function hasProductQuantity(int $product_id): bool {
		$query = $this->db->query("SELECT `quantity` FROM `" . DB_PREFIX . "product`
			WHERE `product_id` = '" . (int)$product_id . "'
			AND `status` = '1'
			LIMIT 1");

		if (!$query->num_rows) {
			return false;
		}

		return (int)$query->row['quantity'] > 0;
	}

	/**
	 * Get cart_ids that are freebies for a given promotion.
	 *
	 * @param int $promotion_id
	 * @return array<int>
	 */
	public function getFreebieCartIdsByPromotion(int $promotion_id): array {
		$store_id = (int)$this->config->get('config_store_id');
		$customer_id = $this->customer->getId();
		$session_id = $this->session->getId();
		$option_json = json_encode([self::OPTION_FREEBIE_KEY => $promotion_id]);
		$query = $this->db->query("SELECT `cart_id` FROM `" . DB_PREFIX . "cart`
			WHERE `store_id` = '" . $store_id . "'
			AND `customer_id` = '" . (int)$customer_id . "'
			AND `session_id` = '" . $this->db->escape($session_id) . "'
			AND `option` = '" . $this->db->escape($option_json) . "'");
		$ids = [];
		foreach ($query->rows as $row) {
			$ids[] = (int)$row['cart_id'];
		}
		return $ids;
	}

	/**
	 * Remove all freebie cart items for a promotion.
	 *
	 * @param int $promotion_id
	 * @return void
	 */
	public function removeFreebiesForPromotion(int $promotion_id): void {
		$cart_ids = $this->getFreebieCartIdsByPromotion($promotion_id);
		foreach ($cart_ids as $cart_id) {
			$this->cart->remove($cart_id);
		}
	}

	/**
	 * For each active promotion, if prerequisites are no longer met, remove its freebies from the cart.
	 * Call after edit, remove, increment_quantity, decrement_quantity, remove_cart.
	 *
	 * @return void
	 */
	public function removeFreebiesWhenPrerequisitesNotMet(): void {
		$promotions = $this->getActivePromotions();
		if (empty($promotions)) {
			return;
		}
		$cart_quantities = $this->getCartProductQuantities();
		foreach ($promotions as $promotion) {
			if (!$this->validatePromotionAgainstCart($promotion, $cart_quantities)) {
				$this->removeFreebiesForPromotion((int)$promotion['promotion_id']);
			}
		}
	}

	/**
	 * If any active promotion's prerequisites are satisfied by the current cart, add its freebies.
	 * Call after adding a product to the cart.
	 *
	 * @return void
	 */
	public function applyPromotionsAfterAdd(): void {
		$promotions = $this->getActivePromotions();
		if (empty($promotions)) {
			return;
		}
		$cart_quantities = $this->getCartProductQuantities();
		foreach ($promotions as $promotion) {
			if ($this->validatePromotionAgainstCart($promotion, $cart_quantities)) {
				$this->addFreebiesForPromotion($promotion);
			}
		}
	}
}
