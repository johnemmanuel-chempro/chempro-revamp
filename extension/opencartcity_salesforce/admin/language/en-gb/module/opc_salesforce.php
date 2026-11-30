<?php
// Heading
$_['heading_title']           = 'Opencart Salesforce Connector';

// Text
$_['text_configuration']      = 'Salesforce Configuration';
$_['text_salesforce']         = 'Salesforce';
$_['text_extension']          = 'Extensions';
$_['text_success']            = 'Success: You have modified Opencart Salesforce Connector module!';
$_['text_edit']               = 'Edit Opencart Salesforce Connector Module';
$_['text_customer_salesforce']= 'Sync Customer';
$_['text_product_salesforce'] = 'Sync Product';
$_['text_order_salesforce']   = 'Sync Order';
$_['text_journey_sfmc']       = 'SFMC Journey';

// Entry
$_['entry_status']            = 'Status';
$_['entry_slot']              = 'Batch';
$_['entry_slot_help']         = 'Enter the number between 5 and 50 that will be used to sync the records at one batch';
$_['entry_domain']            = 'Salesforce Domain';
$_['entry_client_id']         = 'Salesforce Client ID/Consumer Key';
$_['entry_client_secret']     = 'Salesforce Client Secret/Consumer Secret';
$_['entry_access_token']      = 'Salesforce Access Token';
$_['entry_redirect_uri']      = 'Redirect URI';
$_['entry_price_book']        = 'Salesforce Price Books For Product Price';
$_['entry_adjustment']        = 'Salesforce Product Id For Adjustment';
$_['entry_order_date']        = 'Start date of Order Sync';
$_['entry_order_status']      = 'Sync Order Statuses';
$_['help_order_status']       = 'OpenCart order statuses that trigger a sync to Salesforce. Include Abandoned (status 0) so incomplete checkouts get a Salesforce Order Id before the abandoned cart API can return them. Leave all unchecked to sync on any status change.';
$_['entry_order_status_activated'] = 'Salesforce Activated Order Statuses';
$_['help_order_status_activated']  = 'When the OpenCart order is in one of these statuses, the Salesforce Order Status is set to Activated. All other synced orders use Draft.';
$_['entry_exclude_customer_emails'] = 'Exclude Customer Emails';
$_['help_exclude_customer_emails']  = 'Comma separated. These emails will be skipped when syncing customers to Salesforce.';
$_['entry_pause_sync']            = 'Pause Sync';
$_['help_pause_sync']             = 'Enable and save while an export or import is running to stop it at the next batch. Disable when ready to sync again.';
$_['entry_abandoned_minutes']     = 'Abandoned Cart Minutes';
$_['help_abandoned_minutes']      = 'Minutes an incomplete order (status 0) must stay inactive before it appears in the abandoned cart API. Default: 30.';
$_['entry_abandoned_date']        = 'Start date of Abandoned Order Sync';
$_['help_abandoned_date']         = 'Only abandoned orders created on or after this date are included. Leave empty to include all.';
$_['text_select_all ']        = 'Select All';
$_['text_unselect_all']       = 'Unselect All';

// Error
$_['error_permission']        = 'Warning: You do not have permission to modify Opencart Salesforce Connector module!';
$_['error_slot']              = 'Slot must be between 5 and 50';
$_['error_domain']            = 'Salesforce Domain Required';
$_['error_client_id']         = 'Salesforce Client ID Required';
$_['error_client_secret']     = 'Salesforce Client Secret Required';
$_['error_access_token']      = 'Salesforce Access Token Required';
