<?php
namespace Opencart\Admin\Model\Extension\Useractivity\Report;
class Useractivity extends \Opencart\System\Engine\Model {
	public function getUserActivities($data) {
		$sql = "SELECT ua.*, u.user_group_id, CONCAT(u.firstname, ' ', u.lastname) AS user, (SELECT name FROM " . DB_PREFIX . "user_group WHERE user_group_id = u.user_group_id) AS user_group FROM " . DB_PREFIX . "user_activity ua LEFT JOIN " . DB_PREFIX . "user u ON (u.user_id = ua.user_id)";

		$implode = array();

		if (!empty($data['filter_user_id'])) {
			$implode[] = " ua.user_id = '" . (int)$data['filter_user_id'] . "'";
		}

		if (!empty($data['filter_user_group_id'])) {
			$implode[] = " u.user_group_id = '" . (int)$data['filter_user_group_id'] . "'";
		}

		if (!empty($data['filter_item'])) {
			$implode[] = " LCASE(ua.item) = '" . $this->db->escape(oc_strtolower($data['filter_item'])) . "'";
		}

		if (!empty($data['filter_label'])) {
			$implode[] = " LCASE(ua.label) = '" . $this->db->escape(oc_strtolower($data['filter_label'])) . "'";
		}

		if (!empty($data['filter_name'])) {
			$implode[] = " LCASE(ua.name) LIKE '" . $this->db->escape($data['filter_name']) . "%'";
		}

		if (!empty($data['filter_model'])) {
			$implode[] = " LCASE(ua.model) LIKE '" . $this->db->escape($data['filter_model']) . "%'";
		}

		if (!empty($data['filter_item_id'])) {
			$implode[] = " ua.item_id = '" . (int)$data['filter_item_id'] . "'";
		}

		if (!empty($data['filter_ip'])) {
			$implode[] = " LCASE(ua.ip) = '" . $this->db->escape(oc_strtolower($data['filter_ip'])) . "'";
		}

		if (!empty($data['filter_date_start'])) {
			$implode[] = " DATE(ua.date_added) >= '" . $this->db->escape($data['filter_date_start']) . "'";
		}

		if (!empty($data['filter_date_end'])) {
			$implode[] = " DATE(ua.date_added) <= '" . $this->db->escape($data['filter_date_end']) . "'";
		}

		if ($implode) {
			$sql .= " WHERE " . implode(' AND', $implode);
		}

		$sql .= " ORDER BY ua.date_added DESC";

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

	public function getTotalUserActivities($data) {
		$sql = "SELECT COUNT(*) AS total FROM " . DB_PREFIX . "user_activity ua LEFT JOIN " . DB_PREFIX . "user u ON (u.user_id = ua.user_id)";

		$implode = array();

		if (!empty($data['filter_user_id'])) {
			$implode[] = " ua.user_id = '" . (int)$data['filter_user_id'] . "'";
		}

		if (!empty($data['filter_user_group_id'])) {
			$implode[] = " u.user_group_id = '" . (int)$data['filter_user_group_id'] . "'";
		}

		if (!empty($data['filter_item'])) {
			$implode[] = " LCASE(ua.item) = '" . $this->db->escape(oc_strtolower($data['filter_item'])) . "'";
		}

		if (!empty($data['filter_label'])) {
			$implode[] = " LCASE(ua.label) = '" . $this->db->escape(oc_strtolower($data['filter_label'])) . "'";
		}

		if (!empty($data['filter_name'])) {
			$implode[] = " LCASE(ua.name) LIKE '" . $this->db->escape($data['filter_name']) . "%'";
		}

		if (!empty($data['filter_model'])) {
			$implode[] = " LCASE(ua.model) LIKE '" . $this->db->escape($data['filter_model']) . "%'";
		}

		if (!empty($data['filter_item_id'])) {
			$implode[] = " ua.item_id = '" . (int)$data['filter_item_id'] . "'";
		}

		if (!empty($data['filter_ip'])) {
			$implode[] = " LCASE(ua.ip) = '" . $this->db->escape(oc_strtolower($data['filter_ip'])) . "'";
		}

		if (!empty($data['filter_date_start'])) {
			$implode[] = " DATE(ua.date_added) >= '" . $this->db->escape($data['filter_date_start']) . "'";
		}

		if (!empty($data['filter_date_end'])) {
			$implode[] = " DATE(ua.date_added) <= '" . $this->db->escape($data['filter_date_end']) . "'";
		}

		if ($implode) {
			$sql .= " WHERE " . implode(' AND', $implode);
		}

		$query = $this->db->query($sql);

		return $query->row['total'];
	}

	public function getItems() {
		$query = $this->db->query("SELECT DISTINCT item FROM " . DB_PREFIX . "user_activity ORDER BY item ASC");

		return $query->rows;
	}

	public function getLabels() {
		$query = $this->db->query("SELECT DISTINCT label FROM " . DB_PREFIX . "user_activity ORDER BY label ASC");

		return $query->rows;
	}

	public function deleteActivity($user_activity_id) {
		$this->db->query("DELETE FROM " . DB_PREFIX . "user_activity WHERE user_activity_id = '" . (int)$user_activity_id . "'");
	}

	public function clearActivities($data) {
		$sql = "DELETE ua FROM " . DB_PREFIX . "user_activity ua LEFT JOIN " . DB_PREFIX . "user u ON (u.user_id = ua.user_id)";

		$implode = array();

		if (!empty($data['filter_user_id'])) {
			$implode[] = " ua.user_id = '" . (int)$data['filter_user_id'] . "'";
		}

		if (!empty($data['filter_user_group_id'])) {
			$implode[] = " u.user_group_id = '" . (int)$data['filter_user_group_id'] . "'";
		}

		if (!empty($data['filter_item'])) {
			$implode[] = " LCASE(ua.item) = '" . $this->db->escape(oc_strtolower($data['filter_item'])) . "'";
		}

		if (!empty($data['filter_label'])) {
			$implode[] = " LCASE(ua.label) = '" . $this->db->escape(oc_strtolower($data['filter_label'])) . "'";
		}

		if (!empty($data['filter_name'])) {
			$implode[] = " LCASE(ua.name) LIKE '" . $this->db->escape($data['filter_name']) . "%'";
		}

		if (!empty($data['filter_model'])) {
			$implode[] = " LCASE(ua.model) LIKE '" . $this->db->escape($data['filter_model']) . "%'";
		}

		if (!empty($data['filter_item_id'])) {
			$implode[] = " ua.item_id = '" . (int)$data['filter_item_id'] . "'";
		}

		if (!empty($data['filter_ip'])) {
			$implode[] = " LCASE(ua.ip) = '" . $this->db->escape(oc_strtolower($data['filter_ip'])) . "'";
		}

		if (!empty($data['filter_date_start'])) {
			$implode[] = " DATE(ua.date_added) >= '" . $this->db->escape($data['filter_date_start']) . "'";
		}

		if (!empty($data['filter_date_end'])) {
			$implode[] = " DATE(ua.date_added) <= '" . $this->db->escape($data['filter_date_end']) . "'";
		}

		if ($implode) {
			$sql .= " WHERE " . implode(' AND', $implode);
		}

		$query = $this->db->query($sql);
	}
}