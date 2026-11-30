<?php
namespace Opencart\Admin\Model\Extension\Module;

use Opencart\System\Engine\Model;

class ProductLabel extends Model {

	public function addProductLabel(array $data): int {
		$this->ensureDisplayColumns();

		$this->db->query("
			INSERT INTO " . DB_PREFIX . "product_label 
			SET label_name = '" . $this->db->escape($data['label_name']) . "',
				color_hex = '" . $this->db->escape($data['color_hex']) . "',
				label_position = '" . $this->db->escape($this->sanitizeLabelPosition((string)($data['label_position'] ?? ''))) . "',
				text_color = '" . $this->db->escape($this->sanitizeLabelColor((string)($data['text_color'] ?? ''), '#ffffff')) . "',
				free_ship = '" . (int)$data['free_ship'] . "',
				special = '" . (int)$data['special'] . "',
				sort = '" . (int)$data['sort'] . "',
				animal_prescription = '" . (int)$data['animal_prescription'] . "',
				fridgeline = '" . (int)$data['fridgeline'] . "',
				medcan = '" . (int)$data['medcan'] . "',
				prescription = '" . (int)$data['prescription'] . "',
				compounding = '" . (int)$data['compounding'] . "',
				practitioner = '" . (int)$data['practitioner'] . "',
				dangerous_good = '" . (int)$data['dangerous_good'] . "',
				out_of_stock = '" . (int)$data['out_of_stock'] . "',
				date_start = '" . $this->db->escape($data['date_start']) . "',
				date_end = '" . $this->db->escape($data['date_end']) . "',
				status = '" . (int)$data['status'] . "',
				date_added = NOW()
		");

		$label_id = $this->db->getLastId();

		if (!empty($data['product_label_product'])) {
			foreach ($data['product_label_product'] as $product_id) {
				$this->db->query("
					INSERT INTO " . DB_PREFIX . "product_label_product 
					SET label_id = '" . (int)$label_id . "',
						product_id = '" . (int)$product_id . "',
						`exclude` = 0
				");
			}
		}

		if (!empty($data['product_label_product_exclude'])) {
			foreach ($data['product_label_product_exclude'] as $product_id) {
				$this->db->query("
					INSERT INTO " . DB_PREFIX . "product_label_product 
					SET label_id = '" . (int)$label_id . "',
						product_id = '" . (int)$product_id . "',
						`exclude` = 1
				");
			}
		}

		if (!empty($data['product_label_category'])) {
			foreach ($data['product_label_category'] as $category_id) {
				$this->db->query("
					INSERT INTO " . DB_PREFIX . "product_label_category 
					SET label_id = '" . (int)$label_id . "',
						category_id = '" . (int)$category_id . "'
				");
			}
		}

		return $label_id;
	}

	public function editProductLabel(int $label_id, array $data): void {
		$this->ensureDisplayColumns();

		$this->db->query("
			UPDATE " . DB_PREFIX . "product_label 
			SET label_name = '" . $this->db->escape($data['label_name']) . "',
				color_hex = '" . $this->db->escape($data['color_hex']) . "',
				label_position = '" . $this->db->escape($this->sanitizeLabelPosition((string)($data['label_position'] ?? ''))) . "',
				text_color = '" . $this->db->escape($this->sanitizeLabelColor((string)($data['text_color'] ?? ''), '#ffffff')) . "',
				free_ship = '" . (int)$data['free_ship'] . "',
				special = '" . (int)$data['special'] . "',
				sort = '" . (int)$data['sort'] . "',
				animal_prescription = '" . (int)$data['animal_prescription'] . "',
				fridgeline = '" . (int)$data['fridgeline'] . "',
				medcan = '" . (int)$data['medcan'] . "',
				prescription = '" . (int)$data['prescription'] . "',
				compounding = '" . (int)$data['compounding'] . "',
				practitioner = '" . (int)$data['practitioner'] . "',
				dangerous_good = '" . (int)$data['dangerous_good'] . "',
				out_of_stock = '" . (int)$data['out_of_stock'] . "',
				date_start = '" . $this->db->escape($data['date_start']) . "',
				date_end = '" . $this->db->escape($data['date_end']) . "',
				status = '" . (int)$data['status'] . "'
			WHERE label_id = '" . (int)$label_id . "'
		");

		$this->db->query("DELETE FROM " . DB_PREFIX . "product_label_product WHERE label_id = '" . (int)$label_id . "' AND `exclude` = 0");

		if (!empty($data['product_label_product'])) {
			foreach ($data['product_label_product'] as $product_id) {
				$this->db->query("
					INSERT INTO " . DB_PREFIX . "product_label_product 
					SET label_id = '" . (int)$label_id . "',
						product_id = '" . (int)$product_id . "',
						`exclude` = 0
				");
			}
		}

		$this->db->query("DELETE FROM " . DB_PREFIX . "product_label_product WHERE label_id = '" . (int)$label_id . "' AND `exclude` = 1");

		if (!empty($data['product_label_product_exclude'])) {
			foreach ($data['product_label_product_exclude'] as $product_id) {
				$this->db->query("
					INSERT INTO " . DB_PREFIX . "product_label_product 
					SET label_id = '" . (int)$label_id . "',
						product_id = '" . (int)$product_id . "',
						`exclude` = 1
				");
			}
		}

		$this->db->query("DELETE FROM " . DB_PREFIX . "product_label_category WHERE label_id = '" . (int)$label_id . "'");

		if (!empty($data['product_label_category'])) {
			foreach ($data['product_label_category'] as $category_id) {
				$this->db->query("
					INSERT INTO " . DB_PREFIX . "product_label_category 
					SET label_id = '" . (int)$label_id . "',
						category_id = '" . (int)$category_id . "'
				");
			}
		}
	}

	public function deleteProductLabel(int $label_id): void {
		$this->db->query("DELETE FROM " . DB_PREFIX . "product_label WHERE label_id = '" . (int)$label_id . "'");
		$this->db->query("DELETE FROM " . DB_PREFIX . "product_label_product WHERE label_id = '" . (int)$label_id . "'");
		$this->db->query("DELETE FROM " . DB_PREFIX . "product_label_category WHERE label_id = '" . (int)$label_id . "'");
	}

	public function getProductLabel(int $label_id): array {
		$this->ensureDisplayColumns();

		return $this->db->query("
			SELECT * FROM " . DB_PREFIX . "product_label 
			WHERE label_id = '" . (int)$label_id . "'
		")->row;
	}

	public function getProductLabelByName(string $label_name): array {
		return $this->db->query("
			SELECT * FROM " . DB_PREFIX . "product_label 
			WHERE label_name = '" . $this->db->escape($label_name) . "'
		")->row;
	}

	public function getProductLabels(array $data = []): array {
		$sql = "SELECT label_id, label_name, color_hex, sort, status, date_added, date_start, date_end
				FROM " . DB_PREFIX . "product_label";

		$sort_data = ['label_name', 'color_hex', 'date_start', 'date_end', 'status'];

		$sql .= " ORDER BY " . (in_array($data['sort'] ?? '', $sort_data) ? $data['sort'] : 'sort');
		$sql .= (($data['order'] ?? 'ASC') === 'DESC') ? ' DESC' : ' ASC';

		if (isset($data['start'], $data['limit'])) {
			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		return $this->db->query($sql)->rows;
	}

	public function getProductLabelProducts(int $label_id): array {
		$rows = $this->db->query("
			SELECT product_id FROM " . DB_PREFIX . "product_label_product 
			WHERE label_id = '" . (int)$label_id . "' AND `exclude` = 0
		")->rows;

		return array_column($rows, 'product_id');
	}

	public function getProductLabelProductsExclude(int $label_id): array {
		$rows = $this->db->query("
			SELECT product_id FROM " . DB_PREFIX . "product_label_product 
			WHERE label_id = '" . (int)$label_id . "' AND `exclude` = 1
		")->rows;

		return array_column($rows, 'product_id');
	}

	public function getProductLabelCategories(int $label_id): array {
		$rows = $this->db->query("
			SELECT category_id FROM " . DB_PREFIX . "product_label_category 
			WHERE label_id = '" . (int)$label_id . "'
		")->rows;

		return array_column($rows, 'category_id');
	}

	public function getTotalProductLabels(): int {
		return (int)$this->db->query("
			SELECT COUNT(*) AS total FROM " . DB_PREFIX . "product_label
		")->row['total'];
	}

	private function sanitizeLabelPosition(string $position): string {
		return $position === 'bottom' ? 'bottom' : 'top_right';
	}

	private function sanitizeLabelColor(string $color, string $default): string {
		$color = trim($color);

		if ($color === '' || strlen($color) > 50) {
			return $default;
		}

		if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color)) {
			return $color;
		}

		if (preg_match('/^rgba?\(\s*(?:\d{1,3}\s*,\s*){2}\d{1,3}(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\)$/', $color)) {
			return $color;
		}

		return $default;
	}

	private function ensureDisplayColumns(): void {
		static $ready = false;

		if ($ready) {
			return;
		}

		$position = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product_label` LIKE 'label_position'");

		if (!$position->num_rows) {
			try {
				$this->db->query("ALTER TABLE `" . DB_PREFIX . "product_label` ADD `label_position` varchar(16) NOT NULL DEFAULT 'top_right' AFTER `color_hex`");
			} catch (\Throwable $e) {
				$position = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product_label` LIKE 'label_position'");

				if (!$position->num_rows) {
					throw $e;
				}
			}
		}

		$text = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product_label` LIKE 'text_color'");

		if (!$text->num_rows) {
			try {
				$this->db->query("ALTER TABLE `" . DB_PREFIX . "product_label` ADD `text_color` varchar(50) NOT NULL DEFAULT '#ffffff' AFTER `label_position`");
			} catch (\Throwable $e) {
				$text = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product_label` LIKE 'text_color'");

				if (!$text->num_rows) {
					throw $e;
				}
			}
		}

		$flag = DIR_STORAGE . 'cache/product_label_display_v1.flag';

		if (!is_file($flag)) {
			file_put_contents($flag, '1');
		}

		$ready = true;
	}
}
