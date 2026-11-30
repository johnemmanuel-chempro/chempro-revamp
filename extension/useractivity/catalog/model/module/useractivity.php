<?php
namespace Opencart\Catalog\Model\Extension\Useractivity\Module;
class Useractivity extends \Opencart\System\Engine\Model {
	public function addActivity($data) {
		$model = isset($data['model']) ? ", model = '" . $this->db->escape($data['model']) . "'" : '';
		$this->db->query("INSERT INTO " . DB_PREFIX . "user_activity SET user_id = '" . (int)$data['user_id'] . "', item = '" . $this->db->escape($data['item']) . "', label = '" . $this->db->escape($data['label']) . "', name = '" . $this->db->escape($data['name']) . "', item_id = '" . (int)$data['item_id'] . "', `ip` = '" . $this->db->escape($data['ip']) . "'" . $model . ", date_added = NOW()");
	}
}