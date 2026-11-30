<?php
namespace Opencart\Catalog\Model\Catalog;
/**
 * Class B2bEnquiry
 *
 * @package Opencart\Catalog\Model\Catalog
 */
class B2bEnquiry extends \Opencart\System\Engine\Model {
	/**
	 * Add Enquiry
	 *
	 * @param array<string, mixed> $data
	 *
	 * @return int
	 */
	public function addEnquiry(array $data): int {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "b2b_enquiry` SET
			`business_name` = '" . $this->db->escape((string)$data['business_name']) . "',
			`business_type` = '" . $this->db->escape((string)$data['business_type']) . "',
			`contact_name` = '" . $this->db->escape((string)$data['contact_name']) . "',
			`email` = '" . $this->db->escape((string)$data['email']) . "',
			`telephone` = '" . $this->db->escape((string)$data['telephone']) . "',
			`message` = '" . $this->db->escape((string)$data['message']) . "',
			`newsletter` = '" . (int)($data['newsletter'] ?? 0) . "',
			`ip` = '" . $this->db->escape((string)($this->request->server['REMOTE_ADDR'] ?? '')) . "',
			`date_added` = NOW()
		");

		return $this->db->getLastId();
	}
}
