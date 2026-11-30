<?php
namespace Opencart\Catalog\Model\Account;
/**
 * Class Profile
 *
 * Can be called using $this->load->model('account/patient_profile');
 *
 * @package Opencart\Catalog\Model\Account
 */
class Profile extends \Opencart\System\Engine\Model {
	/**
	 * Add Profile
	 *
	 * @param int                  $customer_id primary key of the customer record
	 * @param array<string, mixed> $data        array of data
	 *
	 * @return int returns the primary key of the new address record
	 *
	 * @example
	 *
	 * $address_data = [
	 *     'firstname'    => 'John',
	 *     'lastname'     => 'Doe',
	 *     'company'      => '',
	 *     'address_1'    => 'Address 1',
	 *     'address_2'    => 'Address 2',
	 *     'postcode'     => '',
	 *     'city'         => '',
	 *     'zone_id'      => 1,
	 *     'country_id'   => 1,
	 *     'custom_field' => [],
	 *     'default'      => 0
	 * ];
	 *
	 * $this->load->model('account/address');
	 *
	 * $this->model_account_address->addAddress($customer_id, $address_data);
	 */
	public function addProfile(int $customer_id, array $data): int {
		$this->db->query(
			"INSERT INTO `" . DB_PREFIX . "profile` SET 
			`customer_id` = '" . (int)$customer_id . "', 
			`profile_type` = '" . $this->db->escape($data['profile_type']) . "', 
			`patient_firstname` = '" . $this->db->escape($data['firstname']) . "', 
			`patient_lastname` = '" . $this->db->escape($data['lastname']) . "', 
			`telephone` = '" . $this->db->escape($data['telephone']) . "', 
			`birthday` = '" . $this->db->escape($data['birthday']) . "',  
			`gender` = '" . $this->db->escape($data['gender']) . "', 
			`pat_suburb` = '" . $this->db->escape($data['city']) . "', 
			`pat_address_1` = '" . $this->db->escape($data['address_1']) . "', 
			`pat_postcode` = '" . $this->db->escape($data['postcode']) . "', 
			`pat_state` = '" . (int)$data['zone_id'] . "', 
			`pat_country` = '" . (int)$data['country_id'] . "', 
			`pet_name` = '" . $this->db->escape($data['pet_name']) . "', 
			`pet_animal_type` = '" . $this->db->escape($data['pet_animal_type']) . "', 
			`pet_breed` = '" . $this->db->escape($data['pet_breed']) . "', 
			`pet_weight` = '" . $this->db->escape($data['pet_weight']) . "', 
			`pet_age` = '" . $this->db->escape($data['pet_age']) . "'"
		);

		$notif_text = $data['firstname']." ".$data['lastname']." has registered an account and is awaiting your review. Please check the registration details and approve or reject the account as needed.";

		
		$this->db->query("INSERT INTO `". DB_PREFIX ."notification` SET `title` = 'A new account needs approval', text = '". $notif_text ."', status = 0, date_added = NOW()");

		$profile_id = $this->db->getLastId();

		return $profile_id;
	}
	
	public function editProfile(int $customer_id, int $profile_id, array $data): void {
		$this->db->query(
			"UPDATE `" . DB_PREFIX . "profile` SET 
			`customer_id` = '" . (int)$customer_id . "', 
			`patient_firstname` = '" . $this->db->escape($data['firstname']) . "', 
			`patient_lastname` = '" . $this->db->escape($data['lastname']) . "', 
			`telephone` = '" . $this->db->escape($data['telephone']) . "', 
			`birthday` = '" . $this->db->escape($data['birthday']) . "',  
			`gender` = '" . $this->db->escape($data['gender']) . "', 
			`pat_address_1` = '" . $this->db->escape($data['address_1']) . "', 
			`pat_suburb` = '" . $this->db->escape($data['city']) . "', 
			`pat_postcode` = '" . $this->db->escape($data['postcode']) . "', 
			`pat_state` = '" . (int)$data['zone_id'] . "', 
			`pat_country` = '" . (int)$data['country_id'] . "', 
			`pet_name` = '" . $this->db->escape($data['pet_name']) . "', 
			`pet_animal_type` = '" . $this->db->escape($data['pet_animal_type']) . "', 
			`pet_breed` = '" . $this->db->escape($data['pet_breed']) . "', 
			`pet_weight` = '" . $this->db->escape($data['pet_weight']) . "', 
			`pet_age` = '" . $this->db->escape($data['pet_age']) . 
			
			"' WHERE `profile_id` = '" . (int)$profile_id . "' AND `customer_id` = '" . (int)$customer_id . "'");
		
	}
	
	/**
	 * Delete Profile
	 *
	 * @param int $customer_id primary key of the customer record
	 * @param int $address_id  primary key of the address record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('account/address');
	 *
	 * $this->model_account_address->deleteAddress($customer_id, $address_id);
	 */
	public function deleteProfile(int $customer_id, int $profile_id = 0): void {
		$sql = "DELETE FROM `" . DB_PREFIX . "profile` WHERE `customer_id` = '" . (int)$customer_id . "'";

		if ($profile_id) {
			$sql .= " AND `profile_id` = '" . (int)$profile_id . "'";
		}

		$this->db->query($sql);
	}
	
	public function getTotalProfile(int $customer_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "profile` WHERE `customer_id` = '" . (int)$customer_id . "'");

		return (int)$query->row['total'];
	}

	public function getProfiles(int $customer_id = 0, string $profile_type = ''): array {
		$profile_data = array();
		$sql = "SELECT * FROM " . DB_PREFIX . "profile WHERE customer_id = '" . (int)$this->customer->getId() . "'";

		if(!empty($profile_type)){
			$sql .= " AND profile_type = '" . $this->db->escape($profile_type) . "'";
		}

		$query = $this->db->query($sql);

		foreach ($query->rows as $result) {
			$country_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "country` c JOIN `". DB_PREFIX . "country_description` cd ON `c`.`country_id` = `cd`.`country_id` WHERE `c`.`country_id` = '" . (int)$result['pat_country'] . "' AND `cd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'");

			if ($country_query->num_rows) {
				$country = $country_query->row['name'];
				$iso_code_2 = $country_query->row['iso_code_2'];
				$iso_code_3 = $country_query->row['iso_code_3'];
				$address_format_id = $country_query->row['address_format_id'];
			} else {
				$country = '';
				$iso_code_2 = '';
				$iso_code_3 = '';
				$address_format_id = '';
			}

			$zone_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "zone` z JOIN `". DB_PREFIX . "zone_description` zd ON `z`.`zone_id` = `zd`.`zone_id` WHERE `z`.`zone_id` = '" . (int)$result['pat_state'] . "' AND `zd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'");

			if ($zone_query->num_rows) {
				$zone = $zone_query->row['name'];
			 	$zone_code = $zone_query->row['code'];
			} else {
			 	$zone = '';
			 	$zone_code = '';
			}


			if($address_format_id){
				$address_format_query =  $this->db->query("SELECT * FROM `" . DB_PREFIX . "address_format` WHERE address_format_id = '" . (int)$address_format_id."'");
				if($address_format_query->row){
					$address_format = $address_format_query->row['address_format'];
				} else {
					$address_format = "";
				}
			}

			$profile_data[$result['profile_id']] = array(
				'profile_id'     		=> $result['profile_id'],
				'customer_id'      		=> $result['customer_id'],
				'patient_firstname' 	=> $result['patient_firstname'],
				'patient_lastname'  	=> $result['patient_lastname'],
				'birthday'      		=> $result['birthday'],
				'gender'      			=> $result['gender'],
				'pat_suburb'      		=> $result['pat_suburb'],
				'pat_postcode'      	=> $result['pat_postcode'],
				'pat_country'       	=> $result['pat_country'],
				'generic'           	=> $result['pat_generic'],
				'country'        		=> $country,
				'pat_street'     	=> $result['pat_street'],
				'address_format' 		=> isset($address_format) ? $address_format : '',
				'med_card_num'      	=> $result['med_card_num'],
				'med_inv'           	=> $result['med_inv'],
				'med_exp'           	=> $result['med_exp'],
				'med_contact'			=> $result['med_contact'],
				'con_card_num'       	=> $result['con_exp'],
				'doc_firstname'         => $result['doc_firstname'],
				'doc_surname'           => $result['doc_surname'],
				'doc_street'           	=> $result['doc_street'],
				'doc_suburb'           	=> $result['doc_suburb'],
				'doc_state'           	=> $result['doc_state'],
				'doc_postcode'          => $result['doc_postcode'],
				'doc_country'           => $result['doc_country'],
				'profile_type'          => $result['profile_type'],
				'pet_name'              => $result['pet_name'],
				'pet_animal_type'       => $result['pet_animal_type'],
				'pet_breed'             => $result['pet_breed'],
				'pet_weight'            => $result['pet_weight'],
				'pet_age'               => $result['pet_age'],
				//'allergiesSelection'  => explode(",", $result['allergiesSelection']),
				'allergy_other'         => $result['allergy_other'],
				//'conditionsSelection' => explode(",", $result['conditionsSelection']),
				'conditions_other'      => $result['conditions_other'],
				'medication_details'    => $result['medication_details'],
				'pat_state'        		=> $result['pat_state'],
				'zone'           		=> $zone,
				'zone_code'      		=> $zone_code
				//'custom_field'   => json_decode($result['custom_field'], true)
			);
		}

		return $profile_data;
	}
	
	public function getCustomerAddress($customer_id): array {
		$query = $this->db->query("
		  SELECT A.*, Z.code AS zone_state
		  FROM " . DB_PREFIX . "address A LEFT JOIN " . DB_PREFIX . "zone Z ON A.zone_id = Z.zone_id
		  WHERE customer_id = '" . (int)$customer_id . "'
		  ORDER BY address_id DESC
		  LIMIT 0, 1
		");
		
		
		return $query->row;
	}
	
	public function getProfile($profile_id):array {
		$profile_query = $this->db->query("SELECT DISTINCT * FROM " . DB_PREFIX . "profile WHERE profile_id = '" . (int)$profile_id . "' AND customer_id = '" . (int)$this->customer->getId() . "'");

		if ($profile_query->num_rows) {
			$country_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "country` c JOIN `". DB_PREFIX . "country_description` cd ON `c`.`country_id` = `cd`.`country_id` WHERE `c`.`country_id` = '" . (int)$profile_query->row['pat_country'] . "' AND `cd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'");

			$country_query_doc = $this->db->query("SELECT * FROM `" . DB_PREFIX . "country` c JOIN `". DB_PREFIX . "country_description` cd ON `c`.`country_id` = `cd`.`country_id` WHERE `c`.`country_id` = '" . (int)$profile_query->row['doc_country'] . "' AND `cd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'");

			// Patient's Country codes
			if ($country_query->num_rows) {
				$country = $country_query->row['name'];
				$iso_code_2 = $country_query->row['iso_code_2'];
				$iso_code_3 = $country_query->row['iso_code_3'];
				$address_format_id = $country_query->row['address_format_id'];
			} else {
				$country = '';
				$iso_code_2 = '';
				$iso_code_3 = '';
				$address_format_id = '';
			}
			
			if($address_format_id){
				$address_format_query =  $this->db->query("SELECT * FROM `" . DB_PREFIX . "address_format` WHERE address_format_id = '" . (int)$address_format_id."'");
				if($address_format_query->row){
					$address_format = $address_format_query->row['address_format'];
				} else {
					$address_format = "";
				}
			}
			
			$zone_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "zone` z JOIN `". DB_PREFIX . "zone_description` zd ON `z`.`zone_id` = `zd`.`zone_id` WHERE `z`.`zone_id` = '" . (int)$profile_query->row['pat_state'] . "' AND `zd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'");

			if ($zone_query->num_rows) {
				$zone = $zone_query->row['name'];
			 	$zone_code = $zone_query->row['code'];
			 } else {
			 	$zone = '';
			 	$zone_code = '';
			 }

			$profile_data = array(
				'profile_id'     		=> $profile_query->row['profile_id'],
				'customer_id'      		=> $profile_query->row['customer_id'],
				'patient_firstname' 	=> $profile_query->row['patient_firstname'],
				'patient_lastname'  	=> $profile_query->row['patient_lastname'],
				'birthday'      		=> $profile_query->row['birthday'],
				'gender'      			=> $profile_query->row['gender'],
				'telephone'       		=> $profile_query->row['telephone'],
				'pat_postcode'      	=> $profile_query->row['pat_postcode'],
				'pat_country'       	=> $profile_query->row['pat_country'],
				'country'        		=> $country,
				'pat_street'     		=> $profile_query->row['pat_street'],
				'pat_suburb'     		=> $profile_query->row['pat_suburb'],
				'pat_address_1'     	=> $profile_query->row['pat_address_1'],
				'pat_state'     		=> $profile_query->row['pat_state'],
				'address_format' 		=> isset($address_format) ? $address_format : '',
				'zone'           		=> $zone,
				'zone_code'      		=> $zone_code,
				'pet_name'              => $profile_query->row['pet_name'],
				'pet_animal_type'       => $profile_query->row['pet_animal_type'],
				'pet_breed'             => $profile_query->row['pet_breed'],
				'pet_weight'            => $profile_query->row['pet_weight'],
				'pet_age'               => $profile_query->row['pet_age'],
			);
			return $profile_data;
		} else {
			return false;
		}
	}
}
