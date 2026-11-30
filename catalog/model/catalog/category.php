<?php
namespace Opencart\Catalog\Model\Catalog;
/**
 * Class Category
 *
 * Can be called using $this->load->model('catalog/category');
 *
 * @package Opencart\Catalog\Model\Catalog
 */
class Category extends \Opencart\System\Engine\Model {
	/**
	 * Get Category
	 *
	 * Get the record of the category record in the database.
	 *
	 * @param int $category_id primary key of the category record
	 *
	 * @return array<string, mixed> category record that has category ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/category');
	 *
	 * $category_info = $this->model_catalog_category->getCategory($category_id);
	 */
	public function getCategory(int $category_id): array {
		$query = $this->db->query("SELECT DISTINCT * FROM `" . DB_PREFIX . "category` `c` LEFT JOIN `" . DB_PREFIX . "category_description` `cd` ON (`c`.`category_id` = `cd`.`category_id`) LEFT JOIN `" . DB_PREFIX . "category_to_store` `c2s` ON (`c`.`category_id` = `c2s`.`category_id`) WHERE `c`.`category_id` = '" . (int)$category_id . "' AND `cd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `c2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `c`.`status` = '1'");

		// SEO Package - multistore category description override
		if ($this->config->get('mlseo_enabled') && $query->num_rows && $this->config->get('mlseo_multistore') && $this->config->get('config_store_id')) {
			$this->load->model('extension/complete_seo/tool/seo_package');
			$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
			
			$seoDescription = $modelToolSeoPackage->getSeoDescription('category', $query->row['category_id']);
			
			if (!empty($seoDescription['meta_title'])) { $query->row['meta_title'] = $seoDescription['meta_title']; }
			if (!empty($seoDescription['meta_description'])) { $query->row['meta_description'] = $seoDescription['meta_description']; }
			if (!empty($seoDescription['meta_keyword'])) { $query->row['meta_keyword'] = $seoDescription['meta_keyword']; }
			if (!empty($seoDescription['name'])) { $query->row['name'] = $seoDescription['name']; }
			if (isset($seoDescription['description']) && trim(strip_tags($seoDescription['description']))) { $query->row['description'] = $seoDescription['description']; }
			if (!empty($seoDescription['seo_h1'])) { $query->row['seo_h1'] = $seoDescription['seo_h1']; }
			if (!empty($seoDescription['seo_h2'])) { $query->row['seo_h2'] = $seoDescription['seo_h2']; }
			if (!empty($seoDescription['seo_h3'])) { $query->row['seo_h3'] = $seoDescription['seo_h3']; }
		}

		return $query->row;
	}

	/**
	 * Get Categories
	 *
	 * Get the record of the category records in the database.
	 *
	 * @param int $parent_id primary key of the parent category record
	 *
	 * @return array<int, array<string, mixed>> category records that have parent ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/category');
	 *
	 * $categories = $this->model_catalog_category->getCategories();
	 */
	public function getCategories(int $parent_id = 0): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "category` `c` LEFT JOIN `" . DB_PREFIX . "category_description` `cd` ON (`c`.`category_id` = `cd`.`category_id`) LEFT JOIN `" . DB_PREFIX . "category_to_store` `c2s` ON (`c`.`category_id` = `c2s`.`category_id`) WHERE `c`.`parent_id` = '" . (int)$parent_id . "' AND `cd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `c2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `c`.`status` = '1' ORDER BY `c`.`sort_order`, LCASE(`cd`.`name`)");

		// SEO Package - multistore category names override
		if ($this->config->get('mlseo_enabled') && $query->num_rows && $this->config->get('mlseo_multistore') && $this->config->get('config_store_id')) {
			$this->load->model('extension/complete_seo/tool/seo_package');
			$modelToolSeoPackage = $this->model_extension_complete_seo_tool_seo_package;
			
			foreach ($query->rows as &$row) {
				$seoDescription = $modelToolSeoPackage->getSeoDescription('category', $row['category_id']);
				if (!empty($seoDescription['name'])) {
					$row['name'] = $seoDescription['name'];
				}
			}
		}

		return $query->rows;
	}

	/**
	 * Get All Categories Grouped By Parent
	 *
	 * Fetches ALL active categories in a single query and groups them by parent_id.
	 *
	 * @return array<int, array<int, array<string, mixed>>> categories grouped by parent_id
	 */
	public function getAllCategoriesGroupedByParent(): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "category` `c` LEFT JOIN `" . DB_PREFIX . "category_description` `cd` ON (`c`.`category_id` = `cd`.`category_id`) LEFT JOIN `" . DB_PREFIX . "category_to_store` `c2s` ON (`c`.`category_id` = `c2s`.`category_id`) WHERE `cd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `c2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `c`.`status` = '1' ORDER BY `c`.`sort_order`, LCASE(`cd`.`name`)");

		$grouped = [];

		foreach ($query->rows as $row) {
			if($row['category_id'] != 553){
			   $grouped[(int)$row['parent_id']][] = $row;
			}
		}

		return $grouped;
	}

	/**
	 * Get Filters
	 *
	 * Get the record of the category filter records in the database.
	 *
	 * @param int $category_id primary key of the category record
	 *
	 * @return array<int, array<string, mixed>> filter records that have category ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/category');
	 *
	 * $results = $this->model_catalog_category->getFilters($category_id);
	 */
	public function getFilters(int $category_id): array {
		$implode = [];

		$query = $this->db->query("SELECT `filter_id` FROM `" . DB_PREFIX . "category_filter` WHERE `category_id` = '" . (int)$category_id . "'");

		foreach ($query->rows as $result) {
			$implode[] = (int)$result['filter_id'];
		}

		$filter_group_data = [];

		if ($implode) {
			$filter_group_query = $this->db->query("SELECT DISTINCT `f`.`filter_group_id`, `fgd`.`name`, `fg`.`sort_order` FROM `" . DB_PREFIX . "filter` `f` LEFT JOIN `" . DB_PREFIX . "filter_group` `fg` ON (`f`.`filter_group_id` = `fg`.`filter_group_id`) LEFT JOIN `" . DB_PREFIX . "filter_group_description` `fgd` ON (`fg`.`filter_group_id` = `fgd`.`filter_group_id`) WHERE `f`.`filter_id` IN (" . implode(',', $implode) . ") AND `fgd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' GROUP BY `f`.`filter_group_id` ORDER BY `fg`.`sort_order`, LCASE(`fgd`.`name`)");

			foreach ($filter_group_query->rows as $filter_group) {
				$filter_query = $this->db->query("SELECT DISTINCT `f`.`filter_id`, `fd`.`name` FROM `" . DB_PREFIX . "filter` `f` LEFT JOIN `" . DB_PREFIX . "filter_description` `fd` ON (`f`.`filter_id` = `fd`.`filter_id`) WHERE `f`.`filter_id` IN (" . implode(',', $implode) . ") AND `f`.`filter_group_id` = '" . (int)$filter_group['filter_group_id'] . "' AND `fd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `f`.`sort_order`, LCASE(`fd`.`name`)");

				if ($filter_query->num_rows) {
					$filter_group_data[] = ['filter' => $filter_query->rows] + $filter_group;
				}
			}
		}

		return $filter_group_data;
	}

	/**
	 * Get Layout ID
	 *
	 * Get the record of the category layout record in the database.
	 *
	 * @param int $category_id primary key of the category record
	 *
	 * @return int layout record that has category ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/category');
	 *
	 * $layout_id = $this->model_catalog_category->getLayoutId($category_id);
	 */
	public function getLayoutId(int $category_id): int {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "category_to_layout` WHERE `category_id` = '" . (int)$category_id . "' AND `store_id` = '" . (int)$this->config->get('config_store_id') . "'");

		if ($query->num_rows) {
			return (int)$query->row['layout_id'];
		} else {
			return 0;
		}
	}

	public function getMedcanCategory(): int {
		return (int) $this->config->get('config_medcan_category_id');
	}

	public function getSmokingCessationCategoryId(): int {
		$id = (int)$this->config->get('config_smoking_cessation_category_id');

		return $id > 0 ? $id : 68;
	}

	public function getSmokingCessationNrtCategoryId(): int {
		$id = (int)$this->config->get('config_smoking_cessation_nrt_category_id');

		return $id > 0 ? $id : 550;
	}

	public function getSmokingCessationSdcCategoryId(): int {
		$id = (int)$this->config->get('config_smoking_cessation_sdc_category_id');

		return $id > 0 ? $id : 551;
	}

	public function getSmokingCessationAtCategoryId(): int {
		$id = (int)$this->config->get('config_smoking_cessation_at_category_id');

		return $id > 0 ? $id : 552;
	}

	/**
	 * Build OpenCart path for the main Quit Smoking category, optionally with a child.
	 */
	public function getSmokingCessationCategoryPath(int $child_category_id = 0): string {
		$main_category_id = $this->getSmokingCessationCategoryId();

		if ($child_category_id > 0 && $child_category_id !== $main_category_id) {
			return $main_category_id . '_' . $child_category_id;
		}

		return (string)$main_category_id;
	}

	/**
	 * Any smoking cessation menu category (NRT, SDC, AT).
	 */
	public function isSmokingCessationCategory($category_id): bool {
		$category_id = (int)$category_id;

		if ($category_id < 1) {
			return false;
		}

		return in_array($category_id, [
			$this->getSmokingCessationNrtCategoryId(),
			$this->getSmokingCessationSdcCategoryId(),
			$this->getSmokingCessationAtCategoryId(),
		], true);
	}

	/**
	 * Only Alternative Therapy requires prescription access (separate from medcan).
	 */
	public function isSmokingCessationRestrictedCategory($category_id): bool {
		$at_category_id = $this->getSmokingCessationAtCategoryId();

		return $at_category_id > 0 && $at_category_id === (int)$category_id;
	}

	public function hasAccessIfSmokingCessation(int $category_id): bool {
		if (!$this->isSmokingCessationRestrictedCategory($category_id)) {
			return true;
		}

		return $this->hasApprovedAccessToCategoryId($category_id);
	}

	public function checkPendingSmokingCessationAccess(int $category_id): bool {
		if (!$this->isSmokingCessationRestrictedCategory($category_id)) {
			return false;
		}

		return $this->hasPendingAccessToCategoryId($category_id);
	}

	/**
	 * Product belongs to Alternative Therapy category (or its subcategories).
	 */
	public function isProductInSmokingCessationRestrictedCategory(int $product_id): bool {
		$at_category_id = $this->getSmokingCessationAtCategoryId();

		if ($product_id < 1 || $at_category_id < 1) {
			return false;
		}

		$query = $this->db->query("
			SELECT COUNT(*) AS `total`
			FROM `" . DB_PREFIX . "product_to_category` `p2c`
			INNER JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`)
			WHERE `p2c`.`product_id` = '" . (int)$product_id . "'
			AND `cp`.`path_id` = '" . (int)$at_category_id . "'
		");

		return isset($query->row['total']) && (int)$query->row['total'] > 0;
	}

	/**
	 * Whether AT products should be hidden from listings/search/cart.
	 */
	public function shouldFilterSmokingCessationAtProducts(): bool {
		$at_category_id = $this->getSmokingCessationAtCategoryId();

		if ($at_category_id < 1) {
			return false;
		}

		return !$this->hasAccessIfSmokingCessation($at_category_id);
	}

	/**
	 * Product IDs in Alternative Therapy category tree.
	 *
	 * @return array<int, int>
	 */
	public function getSmokingCessationAtProductIds(): array {
		$at_category_id = $this->getSmokingCessationAtCategoryId();

		if ($at_category_id < 1) {
			return [];
		}

		$query = $this->db->query("
			SELECT DISTINCT `p2c`.`product_id`
			FROM `" . DB_PREFIX . "product_to_category` `p2c`
			INNER JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`)
			WHERE `cp`.`path_id` = '" . (int)$at_category_id . "'
		");

		$product_ids = [];

		foreach ($query->rows as $row) {
			$product_ids[(int)$row['product_id']] = (int)$row['product_id'];
		}

		return $product_ids;
	}

	/**
	 * Approved category_access row for a specific category (not tied to medcan config match).
	 */
	public function hasApprovedAccessToCategoryId(int $category_id): bool {
		if ($category_id < 1) {
			return false;
		}

		$customer_id = (int)$this->customer->getId();

		if ($customer_id < 1) {
			return false;
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "category_access` `c` WHERE `c`.`customer_id` = '" . $customer_id . "' AND `c`.`category_id` = '" . (int)$category_id . "' AND `c`.`status` = '1'");

		return isset($query->row['total']) && (int)$query->row['total'] > 0;
	}

	public function hasPendingAccessToCategoryId(int $category_id): bool {
		if ($category_id < 1) {
			return false;
		}

		$customer_id = (int)$this->customer->getId();

		if ($customer_id < 1) {
			return false;
		}

		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "category_access` `c` WHERE `c`.`customer_id` = '" . $customer_id . "' AND `c`.`category_id` = '" . (int)$category_id . "' AND `c`.`status` = -1");

		return isset($query->row['total']) && (int)$query->row['total'] > 0;
	}

	public function isMedcanCategory($category_id) {
		$medcan_category_id = $this->getMedcanCategory(); 
		if ($medcan_category_id && $medcan_category_id == $category_id){
		  return true;
		}
	
		return false;
	}

	public function hasAccessIfMedican(int $category_id): bool {
		if (!$this->isMedcanCategory($category_id)) {
		  return true;
		}
		
		$medcan_category_id = $this->getMedcanCategory();
		$customer_id = $this->customer->getId();
	
	
		$sql = "SELECT COUNT(*) AS total FROM " . DB_PREFIX . "category_access c ";
		$sql .= " WHERE c.customer_id = '" . (int)$customer_id . "'";
		$sql .= "  AND c.category_id = '". $medcan_category_id ."'";
		$sql .= "  AND c.status='1'";
		$query = $this->db->query($sql);
		
		$total =  $query->row['total'];
	
		if ($total >  0 ) {
		  return true;
		}
	
		return false;
	}

	public function hasRequestBeenMade($category_id) {
		if (!$this->isMedcanCategory($category_id)) {
			return true;
		}

		$medcan_category_id = (int) $this->config->get('config_medcan_category_id');
		$customer_id = $this->customer->getId();
		
		$sql = "SELECT COUNT(*) AS total FROM " . DB_PREFIX . "category_access c ";
		$sql .= " WHERE c.customer_id = '" . (int)$customer_id . "'";
		$sql .= "  AND c.category_id = '". $medcan_category_id ."'";
		$query = $this->db->query($sql);
		
		$total =  $query->row['total'];
		if ($total >  0 ) {
			return true;
		}

		return false;
  	}

	public function checkPendingAccess(): int {
		$medcan_category_id = (int) $this->config->get('config_medcan_category_id');
		if (!$this->isMedcanCategory($medcan_category_id)) {
			return 0;
		}
		
		$customer_id = $this->customer->getId();
		
		$sql = "SELECT COUNT(*) AS total FROM " . DB_PREFIX . "category_access c ";
		$sql .= " WHERE c.customer_id = '" . (int)$customer_id . "'";
		$sql .= "  AND c.category_id = '". $medcan_category_id ."'";
		$sql .= "  AND c.status = -1";

		$query = $this->db->query($sql);
		
		$total =  $query->row['total'];
		if ($total >  0 ) {
			return true;
		}

		return false;
	}

	public function requestAccess($category_id, $upload_code, $customer_id):void {
		$this->db->query("INSERT INTO " . DB_PREFIX . "category_access SET category_id = '".$this->db->escape($category_id)."', customer_id = '".$this->db->escape($customer_id)."', upload_code = '".$this->db->escape($upload_code)."', requested_when = NOW()
		");
  		$query = $this->db->query("SELECT upload_id, filename, name FROM " . DB_PREFIX . "upload WHERE code = '".$this->db->escape($this->request->post['upload_code'])."'");
		$uploaded_filename = $query->row['filename'];
		$real_filename = $query->row['name'];
		$upload_id = $query->row['upload_id'];
		copy(DIR_UPLOAD.$uploaded_filename, DIR_UPLOAD.$real_filename);

		$mail_data = array();
		$this->load->model('account/customer');
		$customer_info = $this->model_account_customer->getCustomer($customer_id);
		$mail_data['customer'] = $customer_info;
		$this->load->model('catalog/category');
  		$category_info = $this->model_catalog_category->getCategory($category_id);
  		$mail_data['category'] = $category_info;

		$mail_data['request_date'] = date("d/m/y @ h:i a");
		$mail_data['firstname'] = $customer_info['firstname'];
		$mail_data['lastname'] = $customer_info['lastname'];
		$mail_data['email'] = $customer_info['email'];
		$mail_data['telephone'] = $customer_info['telephone'];
		

		

		if ($this->config->get('config_mail_engine')) {
			$subject = "A customer is requesting access to a Medican Products";
			$mail_option = [
				'parameter'     => $this->config->get('config_mail_parameter'),
				'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
				'smtp_username' => $this->config->get('config_mail_smtp_username'),
				'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
				'smtp_port'     => $this->config->get('config_mail_smtp_port'),
				'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
			];

			$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
			$mail->setTo($this->config->get('config_email'));
			$mail->setFrom($this->config->get('config_email'));
			$mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
			$mail->setSubject($subject);
			$mail->addAttachment(DIR_UPLOAD.$real_filename, $real_filename);
			//$mail->setHtml($this->load->view('mail/category_access_request', $mail_data));
			//$mail->send();

			$email_params = array(
				'type' => 'admin.category_access_request',
				'mail' => $mail,
				'data' => $mail_data,
			);

			if (version_compare(VERSION, '4', '>=')) {
				$this->load->model('extension/pro_email/tool/pro_email');
				$this->model_extension_pro_email_tool_pro_email->generate($email_params);
			} else {
				$this->load->model('tool/pro_email');
				$this->model_tool_pro_email->generate($email_params);
			}
			
		}

  		# Delete the upload
  		$this->load->model('tool/upload');
  		$this->model_tool_upload->deleteUpload($upload_id);
  		unlink(DIR_UPLOAD.$real_filename);
		
		
	}

	public function requestSmokingCessationAccess($category_id, $upload_code, $customer_id): void {
		$this->db->query("INSERT INTO " . DB_PREFIX . "category_access SET category_id = '".$this->db->escape($category_id)."', customer_id = '".$this->db->escape($customer_id)."', upload_code = '".$this->db->escape($upload_code)."', requested_when = NOW()
		");
  		$query = $this->db->query("SELECT upload_id, filename, name FROM " . DB_PREFIX . "upload WHERE code = '".$this->db->escape($this->request->post['upload_code'])."'");
		$uploaded_filename = $query->row['filename'];
		$real_filename = $query->row['name'];
		$upload_id = $query->row['upload_id'];
		copy(DIR_UPLOAD.$uploaded_filename, DIR_UPLOAD.$real_filename);

		$mail_data = array();
		$this->load->model('account/customer');
		$customer_info = $this->model_account_customer->getCustomer($customer_id);
		$mail_data['customer'] = $customer_info;
		$this->load->model('catalog/category');
  		$category_info = $this->model_catalog_category->getCategory($category_id);
  		$mail_data['category'] = $category_info;

		$mail_data['request_date'] = date("d/m/y @ h:i a");
		$mail_data['firstname'] = $customer_info['firstname'];
		$mail_data['lastname'] = $customer_info['lastname'];
		$mail_data['email'] = $customer_info['email'];
		$mail_data['telephone'] = $customer_info['telephone'];

		if ($this->config->get('config_mail_engine')) {
			$subject = "A customer is requesting access to Smoking Cessation Alternative Therapy";
			$mail_option = [
				'parameter'     => $this->config->get('config_mail_parameter'),
				'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
				'smtp_username' => $this->config->get('config_mail_smtp_username'),
				'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
				'smtp_port'     => $this->config->get('config_mail_smtp_port'),
				'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
			];

			$mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
			$mail->setTo($this->config->get('config_email'));
			$mail->setFrom($this->config->get('config_email'));
			$mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
			$mail->setSubject($subject);
			$mail->addAttachment(DIR_UPLOAD.$real_filename, $real_filename);

			$email_params = array(
				'type' => 'admin.smoking_cessation_access_request',
				'mail' => $mail,
				'data' => $mail_data,
			);

			if (version_compare(VERSION, '4', '>=')) {
				$this->load->model('extension/pro_email/tool/pro_email');
				$this->model_extension_pro_email_tool_pro_email->generate($email_params);
			} else {
				$this->load->model('tool/pro_email');
				$this->model_tool_pro_email->generate($email_params);
			}
		}

  		$this->load->model('tool/upload');
  		$this->model_tool_upload->deleteUpload($upload_id);
  		unlink(DIR_UPLOAD.$real_filename);
	}

	/**
	 * Is Adult Content Category
	 *
	 * Identify if the category is a adult content category.
	 *
	 * @param int $category_id primary key of the category record
	 *
	 * @return int category_id if the category is a adult content category, 0 otherwise
	 *
	 * @example
	 *
	 * $this->load->model('catalog/category');
	 *
	 * $adult_content = $this->model_catalog_category->isAdultContentCategory($category_id);
	 */
	public function isAdultContentCategory(int $category_id): int {
		while(true){
			$query = $this->getCategory($category_id);
			if(isset($query['adult_content']) && $query['adult_content'] == 1){
				return $category_id;
			} else {
				if(isset($query['parent_id']) && $query['parent_id'] != 0){
					$category_id = $query['parent_id'];
					continue;
				} else {
					return 0;
				}
			}
		}
	}

	public function isQuitSmokingWarningCategory(int $category_id): int {
		while(true){
			$query = $this->getCategory($category_id);
			if(isset($query['smoking_warning']) && $query['smoking_warning'] == 1){
				return $category_id;
			} else {
				if(isset($query['parent_id']) && $query['parent_id'] != 0){
					$category_id = $query['parent_id'];
					continue;
				} else {
					return 0;
				}
			}
		}
	}

	public function deleteUpload($upload_id) {
		$this->db->query("DELETE FROM " . DB_PREFIX . "upload WHERE upload_id = '" . (int)$upload_id . "'");
	}

}
