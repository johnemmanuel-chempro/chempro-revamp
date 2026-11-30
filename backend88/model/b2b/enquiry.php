<?php
namespace Opencart\Admin\Model\B2b;
/**
 * Class Enquiry
 *
 * @package Opencart\Admin\Model\B2b
 */
class Enquiry extends \Opencart\System\Engine\Model {
	/**
	 * Delete Enquiry
	 *
	 * @param int $b2b_enquiry_id
	 *
	 * @return void
	 */
	public function deleteEnquiry(int $b2b_enquiry_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "b2b_enquiry` WHERE `b2b_enquiry_id` = '" . (int)$b2b_enquiry_id . "'");
	}

	/**
	 * Get Enquiry
	 *
	 * @param int $b2b_enquiry_id
	 *
	 * @return array<string, mixed>
	 */
	public function getEnquiry(int $b2b_enquiry_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "b2b_enquiry` WHERE `b2b_enquiry_id` = '" . (int)$b2b_enquiry_id . "'");

		return $query->row;
	}

	/**
	 * Get Enquiries
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getEnquiries(array $data = []): array {
		$sql = "SELECT * FROM `" . DB_PREFIX . "b2b_enquiry`";

		$sort_data = [
			'business_name',
			'contact_name',
			'email',
			'date_added'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY `" . $data['sort'] . "`";
		} else {
			$sql .= " ORDER BY `date_added`";
		}

		if (isset($data['order']) && ($data['order'] == 'ASC')) {
			$sql .= " ASC";
		} else {
			$sql .= " DESC";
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
	 * Get Total Enquiries
	 *
	 * @return int
	 */
	public function getTotalEnquiries(): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "b2b_enquiry`");

		return (int)$query->row['total'];
	}
}
