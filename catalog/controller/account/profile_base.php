<?php
namespace Opencart\Catalog\Controller\Account;

abstract class ProfileBase extends \Opencart\System\Engine\Controller {
    protected string $route_base = 'account/profile';

    protected string $text_profile_key = 'text_profile';
    protected string $text_profile_empty_key = 'text_profile_empty';
    protected string $profile_type = 'patient';

    protected function setCommonValues(array &$data): void {
        $data['heading_title'] = $this->language->get($this->text_profile_key);
        $data['text_profile_empty'] = $this->language->get($this->text_profile_empty_key);
        $data['text_profile'] =  $this->language->get($this->text_profile_key);
    }

    public function index(): void {
        $this->load->language('account/profile');

        if (
            !$this->customer->isLogged()
            || !isset($this->request->get['customer_token'], $this->session->data['customer_token'])
            || ($this->request->get['customer_token'] != $this->session->data['customer_token'])
        ) {
            $this->session->data['redirect'] = $this->url->link('account/address', 'language=' . $this->config->get('config_language'));
            $this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
        }

        $this->load->model('account/profile');

        $this->getList();
    }

    public function getList(): void {
        $this->document->setTitle($this->language->get($this->text_profile_key));

        $data = [];

        $this->setCommonValues($data);

        $data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_account'),
			'href' => $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get($this->text_profile_key),
			'href' => $this->url->link('account/profile', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
		];
		
		$data['button_new_profile'] = $this->language->get('button_new_profile');
		$data['button_edit'] = $this->language->get('button_edit');
		$data['button_delete'] = $this->language->get('button_delete');
		$data['button_back'] = $this->language->get('button_back');
		
		$data['profiles'] = array();

		$results = $this->model_account_profile->getProfiles($this->customer->getId(), $this->profile_type);
		
		foreach ($results as $key => $result) {
			$format = '{patient_firstname} {patient_lastname}' ."\n". 'Born: {birthday}' ."\n". 'Gender: {gender}' ."\n".'Address: {pat_street},'."\n".'{pat_suburb}, {zone}, {pat_postcode}, {country}';

			$find = array(
				 '{patient_firstname}',
				 '{patient_lastname}',
				 '{birthday}',
				 '{gender}',
				 '{pat_street}',
				 '{pat_suburb}',
				 '{zone}',
				 '{pat_postcode}',
				 '{country}'
			);

			$replace = array(
				'patient_firstname' => $result['patient_firstname'],
				'patient_lastname' => $result['patient_lastname'],
				'birthday' => $result['birthday'],
				'gender' => $result['gender'],
				'{pat_street}' => $result['pat_street'],
				'{pat_suburb}' => $result['pat_suburb'],
				'{zone}' => $result['zone'],
				'{pat_postcode}' => $result['pat_postcode'],
				'{country}' => $result['country'],
			);

			$address = implode(', ', array_filter([
				$result['pat_street']   ?? null,
				$result['pat_suburb']   ?? null,
				$result['zone']         ?? null,
				$result['pat_postcode'] ?? null,
				$result['country']      ?? null,
			], fn($v) => trim((string)$v) !== ''));
			
			$data['profiles'][$key] = array(
				'name' => $result['patient_firstname'] . ' ' . $result['patient_lastname'],
				'date_of_birth' => $result['birthday'],
				'gender' => $result['gender'],
				'profile_type' => $result['profile_type'],
				'pet_name' => $result['pet_name'],
				'pet_animal_type' => $result['pet_animal_type'],
				'pet_breed' => $result['pet_breed'],
				'pet_weight' => $result['pet_weight'],
				'pet_age' => $result['pet_age'],
				// 'address' => $result['pat_street'] . ', ' . $result['pat_suburb'] . ', ' . $result['zone'] . ', ' . $result['pat_postcode'] . ', ' . $result['country'],
				'address' => $address,
				'profile_id' => $result['profile_id'],
				'profile'    => str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format)))),
				'update'     => $this->url->link('account/profile.form', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' . $result['profile_id']),
				'delete'     =>  $this->url->link('account/profile.delete', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' .  $result['profile_id'])
			);

			if($this->profile_type == 'patient') {
				$data['profiles'][$key]['update'] = $this->url->link('account/profile.form', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' . $result['profile_id']);
				$data['profiles'][$key]['delete'] = $this->url->link('account/profile.delete', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' . $result['profile_id']);
			} else {
				$data['profiles'][$key]['update'] = $this->url->link('account/profile_pet.form', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' . $result['profile_id']);
				$data['profiles'][$key]['delete'] = $this->url->link('account/profile_pet.delete', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' . $result['profile_id']);
			}
		}
		
		$data['profile_type'] = $this->profile_type;

		if($this->profile_type == 'patient') {
			$data['add'] = $this->url->link('account/profile.form', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
		} else {
			$data['add'] = $this->url->link('account/profile_pet.form', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
		}

		$data['back'] =  $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);		
		
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

        $this->response->setOutput($this->load->view('account/profile_list', $data));
    }

    public function form(): void {
		$this->load->language('account/profile');
		if (!$this->customer->isLogged() || (!isset($this->request->get['customer_token']) || !isset($this->session->data['customer_token']) || ($this->request->get['customer_token'] != $this->session->data['customer_token']))) {
			$this->session->data['redirect'] = $this->url->link('account/address', 'language=' . $this->config->get('config_language'));

			$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
		}


		$this->document->setTitle($this->language->get($this->profile_type == 'patient' ? 'text_profile' : 'text_profile_pet'));

		$data['text_profile'] = !isset($this->request->get['profile_id']) ? $this->language->get('text_add_profile') : $this->language->get('text_edit_profile');

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_account'),
			'href' => $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
		];

		

		if($this->profile_type == 'patient') {
			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_profile'),
				'href' => $this->url->link('account/profile', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
			];
		}else{
			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_profile_pet'),
				'href' => $this->url->link('account/profile_pet', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
			];
		}

		if (!isset($this->request->get['profile_id'])) {
			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_add_profile'),
				'href' => $this->url->link('account/profile.form', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'])
			];
		} else {
			$data['breadcrumbs'][] = [
				'text' => $this->language->get('text_edit_profile'),
				'href' => $this->url->link('account/profile.form', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' . $this->request->get['profile_id'])
			];
		}

		if (!isset($this->request->get['profile_id'])) {
			if($this->profile_type == 'patient') {
				$data['save'] = $this->url->link('account/profile.save', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
			} else {
				$data['save'] = $this->url->link('account/profile_pet.save', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);
			}
			$data['heading_title'] = $this->language->get('text_add_profile');
		} else {
			if($this->profile_type == 'patient') {
				$data['save'] = $this->url->link('account/profile.save', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' . $this->request->get['profile_id']);
			} else {
				$data['save'] = $this->url->link('account/profile_pet.save', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'] . '&profile_id=' . $this->request->get['profile_id']);
			}
			$data['heading_title'] = $this->language->get('text_edit_profile');
		}

		//$this->session->data['upload_token'] = oc_token(32);

		//$data['upload'] = $this->url->link('tool/upload', 'language=' . $this->config->get('config_language') . '&upload_token=' . $this->session->data['upload_token']);

		if (isset($this->request->get['profile_id'])) {
			$this->load->model('account/profile');

			$profile_info = $this->model_account_profile->getProfile($this->request->get['profile_id']);
		}

		if (!empty($profile_info['patient_firstname'])) {
			$data['firstname'] = $profile_info['patient_firstname'];
		} else {
			$data['firstname'] = '';
		}

		if (!empty($profile_info['patient_lastname'])) {
			$data['lastname'] = $profile_info['patient_lastname'];
		} else {
			$data['lastname'] = '';
		}
		
		if (!empty($profile_info['gender'])) {
			$data['gender'] = $profile_info['gender'];
		} else {
			$data['gender'] = '';
		}

		if (!empty($profile_info['birthday'])) {
			$data['birthday'] = $profile_info['birthday'];
		} else {
			$data['birthday'] = '';
		}
		
		if (!empty($profile_info['telephone'])) {
			$data['telephone'] = $profile_info['telephone'];
		} else {
			$data['telephone'] = '';
		}

		if (!empty($profile_info['pat_street'])) {
			$data['pat_street'] = $profile_info['pat_street'];
		} else {
			$data['pat_street'] = '';
		}

		if (!empty($profile_info['pat_suburb'])) {
			$data['pat_suburb'] = $profile_info['pat_suburb'];
		} else {
			$data['pat_suburb'] = '';
		}

		if (!empty($profile_info['pat_address_1'])) {
			$data['pat_address_1'] = $profile_info['pat_address_1'];
		} else {
			$data['pat_address_1'] = '';
		}


		if (!empty($profile_info['pat_postcode'])) {
			$data['postcode'] = $profile_info['pat_postcode'];
		} else {
			$data['postcode'] = '';
		}

		if (!empty($profile_info['pat_suburb'])) {
			$data['city'] = $profile_info['pat_suburb'];
		} else {
			$data['city'] = '';
		}

		if (!empty($profile_info['pat_country'])) {
			$data['country_id'] = $profile_info['pat_country'];
		} else {
			$data['country_id'] = $this->config->get('config_country_id');
		}
		
		if (!empty($profile_info['pet_breed'])) {
			$data['pet_breed'] = $profile_info['pet_breed'];
		} else {
			$data['pet_breed'] = '';
		}

		if (!empty($profile_info['pet_weight'])) {
			$data['pet_weight'] = $profile_info['pet_weight'];
		} else {
			$data['pet_weight'] = '';
		}

		if (!empty($profile_info['pet_age'])) {
			$data['pet_age'] = $profile_info['pet_age'];
		} else {
			$data['pet_age'] = '';
		}

		if (!empty($profile_info['pet_animal_type'])) {
			$data['pet_animal_type'] = $profile_info['pet_animal_type'];
		} else {
			$data['pet_animal_type'] = '';
		}

		if (!empty($profile_info['pet_name'])) {
			$data['pet_name'] = $profile_info['pet_name'];
		} else {
			$data['pet_name'] = '';
		}

		$this->load->model('localisation/country');

		$data['countries'] = $this->model_localisation_country->getCountries();

		if (!empty($profile_info)) {
			$data['zone_id'] = $profile_info['pat_state'];
		} else {
			$data['zone_id'] = 0;
		}

		if (!empty($profile_info['generic'])) {
			$data['generic'] = $profile_info['generic'];
		} else {
			$data['generic'] = '';
		}

		$data['profile_type'] = $this->profile_type;

		$this->load->model('localisation/zone');

		$data['zones'] = $this->model_localisation_zone->getZonesByCountryId($data['country_id']);

		$data['back'] = $this->url->link('account/address', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']);

		$data['language'] = $this->config->get('config_language');

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$data['privacy_policy'] = $this->url->link('information/information', 'information_id=3');
		$data['terms_and_conditions'] = $this->url->link('information/information', 'information_id=2');

		$data['form_inputs'] = $this->load->view($this->profile_type == 'patient' ? 'account/profile_patient_form' : 'account/profile_pet_form', $data);

		$this->response->setOutput($this->load->view('account/profile_form', $data));
	}
	
	/**
	 * Delete
	 *
	 * @return void
	 */
	public function delete(): void {
		
		$this->load->language('account/profile');

		$json = [];

		if (isset($this->request->get['profile_id'])) {
			$profile_id = $this->request->get['profile_id'];
		} else {
			$profile_id = 0;
		}

		if (!$this->customer->isLogged() || (!isset($this->request->get['customer_token']) || !isset($this->session->data['customer_token']) || ($this->request->get['customer_token'] != $this->session->data['customer_token']))) {
			$this->session->data['redirect'] = $this->url->link('account/profile', 'language=' . $this->config->get('config_language'));

			$json['redirect'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'), true);
		}

		if (!$json) {
			$this->load->model('account/profile');

			if ($this->model_account_profile->getTotalProfile($this->customer->getId()) == 1) {
				$json['error'] = $this->language->get('error_delete');
			}
		}

		if (!$json) {
			$this->model_account_profile->deleteProfile($this->customer->getId(), $profile_id);
			
			$json['success'] = $this->language->get('text_delete');
		}
		
		if($this->profile_type == 'patient') {
			$this->response->redirect($this->url->link('account/profile', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']));
		} else {
			$this->response->redirect($this->url->link('account/profile_pet', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']));
		}
	}
	
	public function save(): void {
		$this->load->language('account/profile');

		$json = [];

		if (!$this->customer->isLogged() || (!isset($this->request->get['customer_token']) || !isset($this->session->data['customer_token']) || ($this->request->get['customer_token'] != $this->session->data['customer_token']))) {
			$this->session->data['redirect'] = $this->url->link('account/profile', 'language=' . $this->config->get('config_language'));

			$json['redirect'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'), true);
		}

		if (!$json) {
			$keys = [
				'firstname',
				'lastname',
				'birthday',
				'gender',
				'telephone',
				'address_1',
				'city',
				'postcode',
				'country_id',
				'zone_id',
				'generic',
				'pet_name',
				'pet_animal_type',
				'pet_breed',
				'pet_weight',
				'pet_age',
			];

			foreach ($keys as $key) {
				if (!isset($this->request->post[$key])) {
					$this->request->post[$key] = '';
				}
			}


			$this->load->model('localisation/country');

			$country_info = $this->model_localisation_country->getCountry((int)$this->request->post['country_id']);

			if ($country_info && $country_info['postcode_required'] && !oc_validate_length($this->request->post['postcode'], 2, 10)) {
				$json['error']['postcode'] = $this->language->get('error_postcode');
			}

			

			// validation for patient profile
			if($this->profile_type == 'patient') {
				if (!oc_validate_length($this->request->post['firstname'], 1, 32)) {
					$json['error']['firstname'] = $this->language->get('error_firstname');
				}

				if (!oc_validate_length($this->request->post['lastname'], 1, 32)) {
					$json['error']['lastname'] = $this->language->get('error_lastname');
				}

				if (!oc_validate_length($this->request->post['address_1'], 3, 128)) {
					$json['error']['address_1'] = $this->language->get('error_address_1');
				}
				
				if (!oc_validate_length($this->request->post['birthday'], 3, 128)) {
					$json['error']['birthday'] = $this->language->get('error_birthday');
				}

				if (!oc_validate_length($this->request->post['gender'], 3, 128)) {
					$json['error']['gender'] = $this->language->get('error_gender');
				}
	
				if (!oc_validate_length($this->request->post['postcode'], 3, 128)) {
					$json['error']['postcode'] = $this->language->get('error_postcode');
				}
				
				if (!oc_validate_length($this->request->post['telephone'], 3, 128)) {
					$json['error']['telephone'] = $this->language->get('error_contact_number');
				}

				if (!oc_validate_length($this->request->post['city'], 2, 128)) {
					$json['error']['city'] = $this->language->get('error_city');
				}

				if (!$country_info || $this->request->post['country_id'] == '') {
					$json['error']['country'] = $this->language->get('error_country');
				}
	
				if ($this->request->post['zone_id'] == '') {
					$json['error']['zone'] = $this->language->get('error_zone');
				}
			}


			// validation for pet profile
			if ($this->profile_type == 'pet') {
				if (!oc_validate_length($this->request->post['pet_name'], 1, 32)) {
					$json['error']['pet_name'] = $this->language->get('error_pet_name');
				}

				if (!oc_validate_length($this->request->post['pet_animal_type'], 1, 32)) {
					$json['error']['pet_animal_type'] = $this->language->get('error_pet_animal_type');
				}

				// if (!oc_validate_length($this->request->post['pet_breed'], 1, 32)) {
				// 	$json['error']['pet_breed'] = $this->language->get('error_pet_breed');
				// }

				// if (!is_numeric($this->request->post['pet_weight'])) {
				// 	$json['error']['pet_weight'] = $this->language->get('error_pet_weight');
				// }

				// if (!oc_validate_length($this->request->post['pet_age'], 1, 32)) {
				// 	$json['error']['pet_age'] = $this->language->get('error_pet_age');
				// }

			}

			
			

			
			
			if (!$json) {
				$this->load->model('account/profile');
				
				if (!isset($this->request->get['profile_id'])) {
					$this->request->post['profile_type'] = $this->profile_type;
					$this->model_account_profile->addProfile($this->customer->getId(), $this->request->post);

					$this->session->data['success'] = $this->language->get('text_add');

					if($this->request->post['profile_type'] == 'patient') {
						$json['redirect'] = $this->url->link('account/profile', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'], true);
					} else {
						$json['redirect'] = $this->url->link('account/profile_pet', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'], true);
					}

				}
				
				if (isset($this->request->get['profile_id'])) {
					$this->model_account_profile->editProfile($this->customer->getId(), $this->request->get['profile_id'], $this->request->post);

					$json['success'] = $this->language->get('text_profile_updated');
				}
			}
		}

		

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
