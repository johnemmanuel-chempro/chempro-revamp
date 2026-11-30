<?php
namespace Opencart\Admin\Model\Extension\Useractivity\Module;
class Useractivity extends \Opencart\System\Engine\Model {
	public function addActivity($data) {
		$this->db->query("INSERT INTO " . DB_PREFIX . "user_activity SET user_id = '" . (int)$data['user_id'] . "', item = '" . $this->db->escape($data['item']) . "', label = '" . $this->db->escape($data['label']) . "', name = '" . $this->db->escape($data['name']) . "', model = '" . $this->db->escape($data['model']) . "', item_id = '" . (int)$data['item_id'] . "', `ip` = '" . $this->db->escape($data['ip']) . "', date_added = NOW()");
	}

	public function install() {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "user_activity` (`user_activity_id` int(11) NOT NULL AUTO_INCREMENT, `user_id` int(11) NOT NULL, `item` varchar(32) NOT NULL, `label` varchar(32) NOT NULL, `item_id` int(11) NOT NULL, `ip` varchar(40) NOT NULL, `date_added` datetime NOT NULL, PRIMARY KEY (`user_activity_id`), KEY `user_id` (`user_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci");

		$query = $this->db->query("DESCRIBE `" . DB_PREFIX . "user_activity` `name`");

		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "user_activity` ADD `name` varchar(255) DEFAULT NULL");
		}

		$query = $this->db->query("DESCRIBE `" . DB_PREFIX . "user_activity` `model`");

		if (!$query->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "user_activity` ADD `model` varchar(255) DEFAULT NULL");
		}
	}
}