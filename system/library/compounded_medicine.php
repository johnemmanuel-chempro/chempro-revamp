<?php
namespace Opencart\System\Library;

/**
 * Storefront product visibility for Compounded Medicine.
 *
 * The category page and menu stay available. Products stay out of listings and search.
 */
class CompoundedMedicine {
	public const CATEGORY_ID = 548;

	public static function excludeProductSql(string $prefix, string $alias = 'p'): string {
		$alias = preg_replace('/[^A-Za-z0-9_]/', '', $alias) ?: 'p';

		return " AND (COALESCE(`" . $alias . "`.`compounding`, 0) = 0)"
			. " AND NOT EXISTS (SELECT 1 FROM `" . $prefix . "product_to_category` `p2c_cmp`"
			. " WHERE `p2c_cmp`.`product_id` = `" . $alias . "`.`product_id`"
			. " AND `p2c_cmp`.`category_id` = '" . self::CATEGORY_ID . "')"
			. " AND NOT EXISTS (SELECT 1 FROM `" . $prefix . "product_description` `pd_cmp`"
			. " WHERE `pd_cmp`.`product_id` = `" . $alias . "`.`product_id`"
			. " AND `pd_cmp`.`name` LIKE '%Compounded%')";
	}
}
