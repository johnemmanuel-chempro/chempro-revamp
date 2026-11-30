<?php
namespace Opencart\Admin\Model\B2b;
/**
 * Class Testimonial
 *
 * @package Opencart\Admin\Model\B2b
 */
class Testimonial extends \Opencart\System\Engine\Model {
	/**
	 * Add Testimonial
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return int
	 */
	public function addTestimonial(array $data): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "b2b_testimonial` SET
			`quote` = '" . $this->db->escape((string)$data['quote']) . "',
			`name` = '" . $this->db->escape((string)$data['name']) . "',
			`location` = '" . $this->db->escape((string)$data['location']) . "',
			`rating` = '" . (float)($data['rating'] ?? 5) . "',
			`sort_order` = '" . (int)($data['sort_order'] ?? 0) . "',
			`status` = '" . (int)($data['status'] ?? 0) . "',
			`date_added` = NOW()
		");

		return $this->db->getLastId();
	}

	/**
	 * Edit Testimonial
	 *
	 * @param int                  $b2b_testimonial_id
	 * @param array<string, mixed> $data
	 *
	 * @return void
	 */
	public function editTestimonial(int $b2b_testimonial_id, array $data): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "b2b_testimonial` SET
			`quote` = '" . $this->db->escape((string)$data['quote']) . "',
			`name` = '" . $this->db->escape((string)$data['name']) . "',
			`location` = '" . $this->db->escape((string)$data['location']) . "',
			`rating` = '" . (float)($data['rating'] ?? 5) . "',
			`sort_order` = '" . (int)($data['sort_order'] ?? 0) . "',
			`status` = '" . (int)($data['status'] ?? 0) . "'
			WHERE `b2b_testimonial_id` = '" . (int)$b2b_testimonial_id . "'
		");
	}

	/**
	 * Delete Testimonial
	 *
	 * @param int $b2b_testimonial_id
	 *
	 * @return void
	 */
	public function deleteTestimonial(int $b2b_testimonial_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "b2b_testimonial` WHERE `b2b_testimonial_id` = '" . (int)$b2b_testimonial_id . "'");
	}

	/**
	 * Get Testimonial
	 *
	 * @param int $b2b_testimonial_id
	 *
	 * @return array<string, mixed>
	 */
	public function getTestimonial(int $b2b_testimonial_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "b2b_testimonial` WHERE `b2b_testimonial_id` = '" . (int)$b2b_testimonial_id . "'");

		return $query->row;
	}

	/**
	 * Get Testimonials
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getTestimonials(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "b2b_testimonial`";

		$sort_data = [
			'name',
			'sort_order',
			'status',
			'date_added'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY `" . $data['sort'] . "`";
		} else {
			$sql .= " ORDER BY `sort_order`";
		}

		if (isset($data['order']) && ($data['order'] == 'DESC')) {
			$sql .= " DESC";
		} else {
			$sql .= " ASC";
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

		$query = $this->db->query($sql);

		return $query->rows;
	}

	/**
	 * Get Total Testimonials
	 *
	 * @return int
	 */
	public function getTotalTestimonials(): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "b2b_testimonial`");

		return (int)$query->row['total'];
	}
}
