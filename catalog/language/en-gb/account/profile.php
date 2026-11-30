<?php
// Heading
$_['heading_title']        = 'Patient Profiles';

// Text
$_['text_account']         		= 'Account';
$_['text_address_book']    		= 'Patient Profile Entries';
$_['text_profile']              = 'My Patient Profiles';
$_['text_profile_empty']        = 'You have no patient profiles in your account.';

$_['text_profile_pet']         = 'My Pet Profiles';
$_['text_profile_pet_empty']   = 'You have no pet profiles in your account.';

$_['text_add_profile']          = 'Add New Profile';
$_['text_edit_profile']         = 'Edit Profile';
//Entry
$_['entry_firstname']  			= 'First name';
$_['entry_lastname']   			= 'Last name';
$_['entry_birthday']   			= 'Birthday';
$_['entry_contact_number']   	= 'Contact Number';
$_['entry_email']   			= 'Email Address';
$_['entry_password']   			= 'Password';
$_['entry_confirm']   			= 'Confirm';


$_['entry_gender']   			= 'Gender';
$_['entry_patient_male']   		= 'Male';
$_['entry_patient_female']   	= 'Female';
$_['entry_patient_other']   	= 'Other';
$_['entry_allow_generic']   	= 'Would you like to substitute your medication(s) with the pharmacy preferred generic brand(s)?';

$_['text_pat_title']        	= 'Address';
$_['entry_pat_address_1']       = 'Address Line 1';
$_['entry_pat_address_2']       = 'Address Line 2';
$_['entry_pat_city']       		= 'Suburb';
$_['entry_pat_state']        	= 'State';
$_['entry_pat_postcode']        = 'Postcode';
$_['entry_pat_country']        	= 'Country';

$_['text_med_title']        	= 'Medicare Details';
$_['entry_med_card_num']        = 'Medicare Card Number';
$_['entry_med_individual']      = 'Medicare Individual Number';
$_['entry_med_expiry_date']     = 'Expiry Date';
$_['entry_med_contact']     	= 'We will only contact Medicare if additional information is required';
$_['value_med_contact']     	= 'true';

$_['text_con_title']        	= 'Concession Card';
$_['entry_con_card_num']        = 'Concession card number';
$_['entry_con_expiry_date']     = 'Expiry Date';

$_['text_doc_title']        	= 'Doctor Details';
$_['entry_doc_firstname']       = 'First name';
$_['entry_doc_surname']        	= 'Surname';
$_['entry_doc_street']        	= 'House no. / Street';
$_['entry_doc_suburb']        	= 'Suburb';
$_['entry_doc_state']        	= 'State';
$_['entry_doc_postcode']        = 'Postcode';
$_['entry_doc_country']        	= 'Country';

$_['text_allergy_title']       	= 'Allergies';
$_['entry_allergy_desc']       	= 'Select any allergies that this person has from the boxes listed below. If there are other important allergies that are not listed, please enter them in the space provided at the bottom of the list.';
$_['entry_allergy_other']       = 'Other Allergies';
//$_['allergies']			= array('Ace Inhibitors', 'Aspirin', 'Benzodiazepines', 'Carbamazepine', 'Cephalosporins', 'Chloramphenicol', 'Codeine', 'Cyclosporin', 'Ergotamine', 'Erythromycin', 'Metoclopramide', 'Metronidazole', 'Morphine Derivs', 'N.S.A.I.D.s', 'Penicillin', 'Pethidine', 'Salicylates', 'Sulfa', 'Sulfonamides', 'Tetracycline', 'Vaccines');

$_['text_conditions_title']    	= 'Conditions';
$_['entry_conditions_desc']    	= 'Select any conditions that this person has from the boxes listed below. If there are other important conditions that are not listed, please enter them in the space provided at the bottom of the list.';
$_['entry_conditions_other']    = 'Other Conditions';
//$_['conditions']				= array('Allergic to bee stings', 'Arthritis', 'Asthma', 'Atrial Fibrillation', 'Ciliac', 'Deep Vein Thrombosis', 'Depression/anxiety', 'Diabetes', 'Epilepsy', 'Fybromyalgia', 'Glaucoma', 'Heart Condition', 'High Blood Pressure', 'High Cholesterol', 'Liver Disease', 'Low Blood Pressure', 'Menopause', 'Migraines', 'Osteoporosis', 'Pregnant', 'Prostate Problems', 'Reflux Oesphagitis', 'Smoker', 'Stomach Ulcers', 'Thyroid');

$_['text_medication_title']    			= 'Medication';
$_['entry_medication_desc']	    		= 'Please enter details of any medication this person is currently taking or has taken recently.';
$_['entry_medication_placeholder']    	= 'Medication';

$_['button_save_profile']    			= 'Save Profile';
$_['button_new_profile']				= 'New Profile';

// Error
$_['error_patient_firstname']      	= 'First Name must be between 1 and 32 characters!';
$_['error_patient_lastname']       	= 'Last Name must be between 1 and 32 characters!';
$_['error_patient_birthday']       	= 'You must enter a birthday for your patient!';
$_['error_patient_generic']      	= 'You must select a substitution for your patient!';
$_['error_patient_street']      	= 'Address must be between 3 and 128 characters!';
$_['error_patient_suburb']      	= 'City must be between 2 and 128 characters!';
$_['error_patient_state']      		= 'You patient needs a state!';
$_['error_patient_postcode']      	= 'Postcode must be between 2 and 10 ';
$_['error_patient_country']      	= 'Please select a country!';
$_['error_patient_country']      	= 'Please select a country!';
$_['error_generic']      	        = 'Please choose whether you want to substitute medication(s) with pharmacy preferred brand(s)!';

$_['error_med_card_num']      		= 'Please enter a valid Medicare card number. This should only contain 10 numbers!';
$_['error_med_individual']      	= 'Please enter a valid Medicare card number. This should only contain 1 number!';
$_['error_med_expiry']      		= 'Please enter an expiray date!';



$_['error_delete']         = 'Warning: You must have at least one profile!';
$_['error_default']        = 'Warning: You can not delete your default profile!';
$_['error_firstname']      = 'First Name must be between 1 and 32 characters!';
$_['error_lastname']       = 'Last Name must be between 1 and 32 characters!';
$_['error_gender']         = 'Please select a gender!';
$_['error_birthday']       = 'Please enter your birthday!';
$_['error_contact_number']      = 'Please enter your contact number!';
$_['error_address_1']      = 'Address must be between 3 and 128 characters!';
$_['error_postcode']       = 'Postcode must be between 2 and 10 characters!';
$_['error_city']           = 'Suburb must be between 2 and 128 characters!';
$_['error_country']        = 'Please select a country!';
$_['error_zone']           = 'Please select a region / state!';
$_['error_custom_field']   = '%s required!';
$_['text_activity_profile_add'] = 'Patient Profile Added';
$_['error_pet_name']        = 'Pet Name must be between 1 and 32 characters!';
$_['error_pet_animal_type'] = 'Pet Animal Type must be between 1 and 32 characters!';
$_['error_pet_breed']       = 'Pet Breed must be between 1 and 32 characters!';
$_['error_pet_age']         = 'Pet Age must be a number!';
$_['error_pet_weight']      = 'Pet Weight must be a number!';

$_['text_add'] = 'Profile added successfully';
$_['text_profile_added'] = 'Profile added successfully';
$_['text_profile_updated'] = 'Profile updated successfully';
$_['text_profile_deleted'] = 'Profile deleted successfully';

