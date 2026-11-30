<?php
namespace Opencart\Catalog\Model\Catalog;
/**
 * Class B2bTestimonial
 *
 * @package Opencart\Catalog\Model\Catalog
 */
class B2bTestimonial extends \Opencart\System\Engine\Model {
	/**
	 * Get Testimonials
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getTestimonials(): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "b2b_testimonial`
			WHERE `status` = '1'
			ORDER BY `sort_order` ASC, `b2b_testimonial_id` ASC");

		return $query->rows;
	}
}
