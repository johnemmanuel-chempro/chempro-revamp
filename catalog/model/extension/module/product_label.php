<?php
namespace Opencart\Catalog\Model\Extension\Module;

use Opencart\System\Engine\Model;

class ProductLabel extends Model {

	public function getProductLabelByProductID(int $product_id): array {
		$product_label_data = [];

		$query = $this->db->query("
			SELECT DISTINCT ocl.label_id, ocl.sort
			FROM " . DB_PREFIX . "product_label ocl
			JOIN " . DB_PREFIX . "product_label_product cplp 
				ON ocl.label_id = cplp.label_id
			WHERE ocl.status = 1 
			  AND cplp.exclude = 0 
			  AND cplp.product_id = '" . (int)$product_id . "'

			UNION

			SELECT DISTINCT ocl.label_id, ocl.sort
			FROM " . DB_PREFIX . "product_to_category opc
			JOIN " . DB_PREFIX . "product_label_category plc 
				ON plc.category_id = opc.category_id
			JOIN " . DB_PREFIX . "product_label ocl 
				ON ocl.label_id = plc.label_id
			WHERE opc.product_id = '" . (int)$product_id . "'
			  AND ocl.status = 1

			UNION

			SELECT DISTINCT cpl.label_id, cpl.sort
			FROM " . DB_PREFIX . "product_label cpl
			WHERE cpl.status = 1
			  AND NOT EXISTS (
				SELECT 1 
				FROM " . DB_PREFIX . "product_label_category plc 
				WHERE plc.label_id = cpl.label_id
			  )
			  AND NOT EXISTS (
				SELECT 1 
				FROM " . DB_PREFIX . "product_label_product plp 
				WHERE plp.label_id = cpl.label_id 
				  AND plp.exclude = 0
			  )

			ORDER BY sort
		");

		foreach ($query->rows as $row) {
			$product_label_data[] = (int)$row['label_id'];
		}

		return $product_label_data;
	}

	public function getProductLabelByLabelID(int $label_id): array {
		$query = $this->db->query("
			SELECT * 
			FROM " . DB_PREFIX . "product_label 
			WHERE label_id = '" . (int)$label_id . "'
		");

		return $query->row ?? [];
	}

	public function getExcludedProduct(int $product_id, int $label_id): int {
		$query = $this->db->query("
			SELECT * 
			FROM " . DB_PREFIX . "product_label_product 
			WHERE product_id = '" . (int)$product_id . "' 
			  AND exclude = 1 
			  AND label_id = '" . (int)$label_id . "'
		");

		return $query->num_rows;
	}

	public function getExtraExcludedSettings(int $product_id, int $label_id): bool {
		$label_query = $this->db->query("
			SELECT 
				dangerous_good,
				animal_prescription,
				fridgeline,
				medcan,
				prescription,
				compounding,
				practitioner
			FROM " . DB_PREFIX . "product_label
			WHERE label_id = '" . (int)$label_id . "'
		");

		$product_query = $this->db->query("
			SELECT 
				dangerous_good,
				animal_prescription,
				fridgeline,
				medcan,
				prescription,
				compounding,
				practitioner
			FROM " . DB_PREFIX . "product
			WHERE product_id = '" . (int)$product_id . "'
		");

		$include_count = 0;
		$exclude_count = 0;

		$fields = [
			'dangerous_good',
			'animal_prescription',
			'fridgeline',
			'medcan',
			'prescription',
			'compounding',
			'practitioner'
		];

		foreach ($fields as $field) {
			$label_val   = (int)($label_query->row[$field] ?? 0);
			$product_val = $product_query->row[$field] ?? 0;

			// 2 = Both: this attribute does not limit the label.
			if ($label_val === 2 || $label_val == $product_val) {
				$include_count++;
			} else {
				$exclude_count++;
			}
		}

		return ($exclude_count === 0 && $include_count > 0);
	}

	public function getProductLabelsForDisplay(int $product_id, array $product): array {
		$this->ensureDisplayColumns();

		$quantity = (int)($product['quantity'] ?? 0);

		if ($quantity <= 0) {
			return $this->getOutOfStockOnlyLabelsForDisplay();
		}

		return $this->getStandardLabelsForDisplay($product_id, $product);
	}

	public function getOutOfStockOnlyLabelsForDisplay(): array {
		$this->ensureDisplayColumns();

		$labels = [];

		$query = $this->db->query("
			SELECT label_id, label_name, color_hex, label_position, text_color
			FROM " . DB_PREFIX . "product_label
			WHERE status = 1
			  AND out_of_stock = 1
			ORDER BY sort
		");

		foreach ($query->rows as $label_info) {
			$labels[] = $this->formatLabel($label_info);
		}

		return $labels;
	}

	public function getStandardLabelsForDisplay(int $product_id, array $product): array {
		$labels = [];

		$product_labels = $this->getProductLabelByProductID($product_id);

		if (!$product_labels) {
			return $labels;
		}

		foreach ($product_labels as $product_label_id) {
			if ($this->getExcludedProduct($product_id, $product_label_id) !== 0) {
				continue;
			}

			$label_info = $this->getProductLabelByLabelID($product_label_id);

			if (!$label_info || !empty($label_info['out_of_stock'])) {
				continue;
			}

			$extra_exclude = $this->getExtraExcludedSettings($product_id, $product_label_id);

			// A free-delivery threshold only applies when the attribute filters match.
			// Both (2) matches either value. Yes/No must match the product.
			if ($label_info['free_ship'] > 0 && !$extra_exclude) {
				continue;
			}

			// Settings match: apply free_ship / special filters (free_ship 0 = disabled).
			if (isset($extra_exclude) && $extra_exclude == true) {
				if ($label_info['free_ship'] > 0) {
					if ($label_info['special'] == 1) {
						if (($product['special'] ?? 0) >= $label_info['free_ship']) {
							$labels[] = $this->formatLabel($label_info);
						}
					} elseif ($label_info['special'] == 2) {
						$selling_price = !empty($product['special']) ? $product['special'] : ($product['price'] ?? 0);

						if ($selling_price >= $label_info['free_ship']) {
							$labels[] = $this->formatLabel($label_info);
						}
					} elseif (($product['price'] ?? 0) >= $label_info['free_ship']) {
						$labels[] = $this->formatLabel($label_info);
					}
				} elseif ($label_info['special'] == 1) {
					if (isset($product['special']) && $product['special'] != '') {
						$labels[] = $this->formatLabel($label_info);
					}
				} else {
					$labels[] = $this->formatLabel($label_info);
				}
			} elseif ($label_info['special'] == 1) {
				if (isset($product['special']) && $product['special'] != '') {
					$labels[] = $this->formatLabel($label_info);
				}
			} else {
				$labels[] = $this->formatLabel($label_info);
			}
		}

		return $labels;
	}

	private function formatLabel(array $label_info): array {
		return [
			'label_id'   => $label_info['label_id'],
			'label_name' => $label_info['label_name'],
			'color_hex'  => $label_info['color_hex'],
			'text_color' => $this->sanitizeLabelColor((string)($label_info['text_color'] ?? ''), '#ffffff'),
			'position'   => $this->sanitizeLabelPosition((string)($label_info['label_position'] ?? '')),
		];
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

	/**
	 * Adds the display columns once. Later product-page requests only check a flag file.
	 */
	private function ensureDisplayColumns(): void {
		static $ready = false;

		if ($ready) {
			return;
		}

		$ready = true;

		$flag = DIR_STORAGE . 'cache/product_label_display_v1.flag';

		if (is_file($flag)) {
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

		file_put_contents($flag, '1');
	}
}