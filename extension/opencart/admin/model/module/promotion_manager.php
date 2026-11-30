<?php
namespace Opencart\Admin\Model\Extension\Opencart\Module;

class PromotionManager extends \Opencart\System\Engine\Model {
	public function install(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "promotion` (
			`promotion_id` int(11) NOT NULL AUTO_INCREMENT,
			`name` varchar(255) NOT NULL,
			`description` text NOT NULL,
			`seo_url` varchar(255) NOT NULL DEFAULT '',
			`sort_order` int(11) NOT NULL DEFAULT 0,
			`date_start` date NOT NULL,
			`date_end` date NOT NULL,
			`status` tinyint(1) NOT NULL DEFAULT 1,
			`prerequisite_any` tinyint(1) NOT NULL DEFAULT 0,
			`prerequisite_any_qty` int(11) NOT NULL DEFAULT 0,
			`brand_any_qty` int(11) NOT NULL DEFAULT 0,
			`category_any_qty` int(11) NOT NULL DEFAULT 0,
			`minimum_total` decimal(15,2) NOT NULL DEFAULT 0.00,
			`thumb_banner` varchar(255) NOT NULL DEFAULT '',
			`landing_banner_web` varchar(255) NOT NULL DEFAULT '',
			`landing_banner_mobile` varchar(255) NOT NULL DEFAULT '',
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`promotion_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		// Add prerequisite_any column for existing installations
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'prerequisite_any'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `prerequisite_any` tinyint(1) NOT NULL DEFAULT 0 AFTER `status`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'prerequisite_any_qty'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `prerequisite_any_qty` int(11) NOT NULL DEFAULT 0 AFTER `prerequisite_any`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'brand_any_qty'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `brand_any_qty` int(11) NOT NULL DEFAULT 0 AFTER `prerequisite_any_qty`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'category_any_qty'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `category_any_qty` int(11) NOT NULL DEFAULT 0 AFTER `brand_any_qty`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'minimum_total'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `minimum_total` decimal(15,2) NOT NULL DEFAULT 0.00 AFTER `category_any_qty`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'thumb_banner'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `thumb_banner` varchar(255) NOT NULL DEFAULT '' AFTER `minimum_total`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'landing_banner_web'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `landing_banner_web` varchar(255) NOT NULL DEFAULT '' AFTER `thumb_banner`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'landing_banner_mobile'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `landing_banner_mobile` varchar(255) NOT NULL DEFAULT '' AFTER `landing_banner_web`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'description'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `description` text NOT NULL AFTER `name`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'seo_url'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `seo_url` varchar(255) NOT NULL DEFAULT '' AFTER `description`");
		}
		$query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "promotion` LIKE 'sort_order'");
		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "promotion` ADD COLUMN `sort_order` int(11) NOT NULL DEFAULT 0 AFTER `description`");
		}

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "promotion_prerequisite` (
			`promotion_id` int(11) NOT NULL,
			`product_id` int(11) NOT NULL,
			`quantity` int(11) NOT NULL DEFAULT 1,
			PRIMARY KEY (`promotion_id`,`product_id`),
			KEY `product_id` (`product_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "promotion_freebie` (
			`promotion_id` int(11) NOT NULL,
			`product_id` int(11) NOT NULL,
			PRIMARY KEY (`promotion_id`,`product_id`),
			KEY `product_id` (`product_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "promotion_manufacturer` (
			`promotion_id` int(11) NOT NULL,
			`manufacturer_id` int(11) NOT NULL,
			PRIMARY KEY (`promotion_id`,`manufacturer_id`),
			KEY `manufacturer_id` (`manufacturer_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "promotion_category` (
			`promotion_id` int(11) NOT NULL,
			`category_id` int(11) NOT NULL,
			PRIMARY KEY (`promotion_id`,`category_id`),
			KEY `category_id` (`category_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "promotion_exclude_product` (
			`promotion_id` int(11) NOT NULL,
			`product_id` int(11) NOT NULL,
			PRIMARY KEY (`promotion_id`,`product_id`),
			KEY `product_id` (`product_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "promotion_exclude_category` (
			`promotion_id` int(11) NOT NULL,
			`category_id` int(11) NOT NULL,
			PRIMARY KEY (`promotion_id`,`category_id`),
			KEY `category_id` (`category_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
	}

	public function uninstall(): void {
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "promotion_exclude_category`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "promotion_exclude_product`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "promotion_category`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "promotion_manufacturer`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "promotion_freebie`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "promotion_prerequisite`");
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "promotion`");
	}

	public function addPromotion(array $data): int {
		$prerequisite_any = isset($data['prerequisite_any']) && $data['prerequisite_any'] ? 1 : 0;
		$prerequisite_any_qty = max(0, (int)($data['prerequisite_any_qty'] ?? 0));
		$brand_any_qty = max(0, (int)($data['brand_any_qty'] ?? 0));
		$category_any_qty = max(0, (int)($data['category_any_qty'] ?? 0));
		$minimum_total = max(0, (float)($data['minimum_total'] ?? 0));
		$thumb_banner = $this->db->escape((string)($data['thumb_banner'] ?? ''));
		$landing_banner_web = $this->db->escape((string)($data['landing_banner_web'] ?? ''));
		$landing_banner_mobile = $this->db->escape((string)($data['landing_banner_mobile'] ?? ''));
		$description = $this->db->escape((string)($data['description'] ?? ''));
		$seo_url = $this->db->escape((string)($data['seo_url'] ?? ''));
		$sort_order = (int)($data['sort_order'] ?? 0);
		$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion` SET
			`name` = '" . $this->db->escape((string)$data['name']) . "',
			`description` = '" . $description . "',
			`seo_url` = '" . $seo_url . "',
			`sort_order` = '" . $sort_order . "',
			`date_start` = '" . $this->db->escape((string)$data['date_start']) . "',
			`date_end` = '" . $this->db->escape((string)$data['date_end']) . "',
			`status` = '" . (int)(isset($data['status']) ? $data['status'] : 1) . "',
			`prerequisite_any` = '" . (int)$prerequisite_any . "',
			`prerequisite_any_qty` = '" . (int)$prerequisite_any_qty . "',
			`brand_any_qty` = '" . (int)$brand_any_qty . "',
			`category_any_qty` = '" . (int)$category_any_qty . "',
			`minimum_total` = '" . (float)$minimum_total . "',
			`thumb_banner` = '" . $thumb_banner . "',
			`landing_banner_web` = '" . $landing_banner_web . "',
			`landing_banner_mobile` = '" . $landing_banner_mobile . "',
			`date_added` = NOW(),
			`date_modified` = NOW()");
		$promotion_id = (int)$this->db->getLastId();

		if (!empty($data['promotion_prerequisite'])) {
			foreach ($data['promotion_prerequisite'] as $row) {
				$product_id = (int)($row['product_id'] ?? 0);
				$quantity = (int)($row['quantity'] ?? 1);
				if ($product_id && $quantity >= 1) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_prerequisite` SET
						`promotion_id` = '" . $promotion_id . "',
						`product_id` = '" . $product_id . "',
						`quantity` = '" . $quantity . "'");
				}
			}
		}

		if (!empty($data['promotion_freebie'])) {
			foreach ($data['promotion_freebie'] as $product_id) {
				$product_id = (int)$product_id;
				if ($product_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_freebie` SET
						`promotion_id` = '" . $promotion_id . "',
						`product_id` = '" . $product_id . "'");
				}
			}
		}

		if (!empty($data['promotion_manufacturer'])) {
			foreach ($data['promotion_manufacturer'] as $manufacturer_id) {
				$manufacturer_id = (int)$manufacturer_id;
				if ($manufacturer_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_manufacturer` SET
						`promotion_id` = '" . $promotion_id . "',
						`manufacturer_id` = '" . $manufacturer_id . "'");
				}
			}
		}

		if (!empty($data['promotion_category'])) {
			foreach ($data['promotion_category'] as $category_id) {
				$category_id = (int)$category_id;
				if ($category_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_category` SET
						`promotion_id` = '" . $promotion_id . "',
						`category_id` = '" . $category_id . "'");
				}
			}
		}

		if (!empty($data['promotion_exclude_product'])) {
			foreach ($data['promotion_exclude_product'] as $product_id) {
				$product_id = (int)$product_id;
				if ($product_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_exclude_product` SET
						`promotion_id` = '" . $promotion_id . "',
						`product_id` = '" . $product_id . "'");
				}
			}
		}

		if (!empty($data['promotion_exclude_category'])) {
			foreach ($data['promotion_exclude_category'] as $category_id) {
				$category_id = (int)$category_id;
				if ($category_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_exclude_category` SET
						`promotion_id` = '" . $promotion_id . "',
						`category_id` = '" . $category_id . "'");
				}
			}
		}

		return $promotion_id;
	}

	public function editPromotion(int $promotion_id, array $data): void {
		$prerequisite_any = isset($data['prerequisite_any']) && $data['prerequisite_any'] ? 1 : 0;
		$prerequisite_any_qty = max(0, (int)($data['prerequisite_any_qty'] ?? 0));
		$brand_any_qty = max(0, (int)($data['brand_any_qty'] ?? 0));
		$category_any_qty = max(0, (int)($data['category_any_qty'] ?? 0));
		$minimum_total = max(0, (float)($data['minimum_total'] ?? 0));
		$thumb_banner = $this->db->escape((string)($data['thumb_banner'] ?? ''));
		$landing_banner_web = $this->db->escape((string)($data['landing_banner_web'] ?? ''));
		$landing_banner_mobile = $this->db->escape((string)($data['landing_banner_mobile'] ?? ''));
		$description = $this->db->escape((string)($data['description'] ?? ''));
		$seo_url = $this->db->escape((string)($data['seo_url'] ?? ''));
		$sort_order = (int)($data['sort_order'] ?? 0);
		$this->db->query("UPDATE `" . DB_PREFIX . "promotion` SET
			`name` = '" . $this->db->escape((string)$data['name']) . "',
			`description` = '" . $description . "',
			`seo_url` = '" . $seo_url . "',
			`sort_order` = '" . $sort_order . "',
			`date_start` = '" . $this->db->escape((string)$data['date_start']) . "',
			`date_end` = '" . $this->db->escape((string)$data['date_end']) . "',
			`status` = '" . (int)(isset($data['status']) ? $data['status'] : 1) . "',
			`prerequisite_any` = '" . (int)$prerequisite_any . "',
			`prerequisite_any_qty` = '" . (int)$prerequisite_any_qty . "',
			`brand_any_qty` = '" . (int)$brand_any_qty . "',
			`category_any_qty` = '" . (int)$category_any_qty . "',
			`minimum_total` = '" . (float)$minimum_total . "',
			`thumb_banner` = '" . $thumb_banner . "',
			`landing_banner_web` = '" . $landing_banner_web . "',
			`landing_banner_mobile` = '" . $landing_banner_mobile . "',
			`date_modified` = NOW()
			WHERE `promotion_id` = '" . (int)$promotion_id . "'");

		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_prerequisite` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		if (!empty($data['promotion_prerequisite'])) {
			foreach ($data['promotion_prerequisite'] as $row) {
				$product_id = (int)($row['product_id'] ?? 0);
				$quantity = (int)($row['quantity'] ?? 1);
				if ($product_id && $quantity >= 1) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_prerequisite` SET
						`promotion_id` = '" . (int)$promotion_id . "',
						`product_id` = '" . $product_id . "',
						`quantity` = '" . $quantity . "'");
				}
			}
		}

		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_freebie` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		if (!empty($data['promotion_freebie'])) {
			foreach ($data['promotion_freebie'] as $product_id) {
				$product_id = (int)$product_id;
				if ($product_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_freebie` SET
						`promotion_id` = '" . (int)$promotion_id . "',
						`product_id` = '" . $product_id . "'");
				}
			}
		}

		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_manufacturer` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		if (!empty($data['promotion_manufacturer'])) {
			foreach ($data['promotion_manufacturer'] as $manufacturer_id) {
				$manufacturer_id = (int)$manufacturer_id;
				if ($manufacturer_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_manufacturer` SET
						`promotion_id` = '" . (int)$promotion_id . "',
						`manufacturer_id` = '" . $manufacturer_id . "'");
				}
			}
		}

		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_category` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		if (!empty($data['promotion_category'])) {
			foreach ($data['promotion_category'] as $category_id) {
				$category_id = (int)$category_id;
				if ($category_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_category` SET
						`promotion_id` = '" . (int)$promotion_id . "',
						`category_id` = '" . $category_id . "'");
				}
			}
		}

		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_exclude_product` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		if (!empty($data['promotion_exclude_product'])) {
			foreach ($data['promotion_exclude_product'] as $product_id) {
				$product_id = (int)$product_id;
				if ($product_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_exclude_product` SET
						`promotion_id` = '" . (int)$promotion_id . "',
						`product_id` = '" . $product_id . "'");
				}
			}
		}

		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_exclude_category` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		if (!empty($data['promotion_exclude_category'])) {
			foreach ($data['promotion_exclude_category'] as $category_id) {
				$category_id = (int)$category_id;
				if ($category_id) {
					$this->db->query("INSERT INTO `" . DB_PREFIX . "promotion_exclude_category` SET
						`promotion_id` = '" . (int)$promotion_id . "',
						`category_id` = '" . $category_id . "'");
				}
			}
		}
	}

	public function deletePromotion(int $promotion_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_prerequisite` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_freebie` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_manufacturer` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_category` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_exclude_product` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "promotion_exclude_category` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
	}

	public function getPromotion(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->row ?: [];
	}

	public function getPromotions(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "promotion`";
		$sort_data = ['name', 'date_start', 'date_end', 'status', 'sort_order'];
		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY `" . $data['sort'] . "`";
		} else {
			$sql .= " ORDER BY `sort_order`, `name`";
		}
		$sql .= (isset($data['order']) && ($data['order'] === 'DESC')) ? " DESC" : " ASC";
		if (isset($data['start']) || isset($data['limit'])) {
			$data['start'] = max(0, (int)($data['start'] ?? 0));
			$data['limit'] = max(1, (int)($data['limit'] ?? 20));
			$sql .= " LIMIT " . $data['start'] . "," . $data['limit'];
		}
		$query = $this->db->query($sql);
		return $query->rows;
	}

	public function getTotalPromotions(): int {
		$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "promotion`");
		return (int)$query->row['total'];
	}

	public function getPrerequisites(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion_prerequisite` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->rows;
	}

	public function getFreebies(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion_freebie` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->rows;
	}

	public function getManufacturers(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion_manufacturer` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->rows;
	}

	public function getCategories(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion_category` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->rows;
	}

	public function getExcludeProducts(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion_exclude_product` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->rows;
	}

	public function getExcludeCategories(int $promotion_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "promotion_exclude_category` WHERE `promotion_id` = '" . (int)$promotion_id . "'");
		return $query->rows;
	}
}
