<?php
// Heading
$_['heading_title'] = 'SFMC Journey';

// Text
$_['text_salesforce'] = 'Salesforce';
$_['text_edit'] = 'Edit SFMC Journey Settings';
$_['text_success'] = 'Success: You have modified SFMC Journey settings!';
$_['text_tools'] = 'Tools';
$_['text_test_auth_success'] = 'SFMC authentication successful. API details have been logged.';
$_['text_confirm_trigger'] = 'Trigger SFMC Journey for Order #%s?';
$_['text_trigger_success'] = 'SFMC Journey triggered successfully for order #%s. API details have been logged.';

// Button
$_['button_test_auth'] = 'Test Authentication';
$_['button_trigger_order'] = 'Trigger Journey';

// Entry
$_['entry_status'] = 'SFMC Journey Status';
$_['entry_auth_url'] = 'Auth URL';
$_['entry_rest_url'] = 'REST URL';
$_['entry_client_id'] = 'Client ID';
$_['entry_client_secret'] = 'Client Secret';
$_['entry_event_definition_key'] = 'Event Definition Key';
$_['entry_logging'] = 'API Logging';
$_['entry_test_auth'] = 'Test Authentication';
$_['entry_test_order_id'] = 'Order ID';
$_['entry_sfmc_cron'] = 'SFMC Cron URL';
$_['entry_abandoned_preview'] = 'Abandoned Order Preview URL';

// Help
$_['help_status'] = 'Enable or disable SFMC Journey event triggers only. This does not affect Salesforce order/customer sync.';
$_['help_auth_url'] = 'SFMC authentication URL, for example https://YOUR_SUBDOMAIN.auth.marketingcloudapis.com';
$_['help_rest_url'] = 'SFMC REST URL for Journey events, for example https://YOUR_SUBDOMAIN.rest.marketingcloudapis.com';
$_['help_event_definition_key'] = 'Journey Builder event definition key provided by the SFMC team.';
$_['help_logging'] = 'When enabled, SFMC API request and response details are written to the OpenCart error log. Client secret and access tokens are never logged.';
$_['help_test_auth'] = 'Uses the credentials entered above (saved or unsaved). API request/response details are always logged for this test.';
$_['help_trigger_order'] = 'Manually trigger the SFMC Journey event for a synced order. API request/response details are always logged for this test.';
$_['help_sfmc_cron'] = 'Schedule this URL every 5 minutes. It finds abandoned orders, creates a minimal Draft Salesforce Order if needed (Account + Order only, no line items), then triggers SFMC Journey events. Replace YOUR_CLIENT_SECRET with the Salesforce Client Secret from Salesforce Configuration.';
$_['help_abandoned_preview'] = 'Preview abandoned orders not yet sent to SFMC (batch size = Slot). Uses the same key as the cron URL. Unsynced carts get a minimal Draft Order only (no products/line items).';

// Error
$_['error_permission'] = 'Warning: You do not have permission to modify SFMC Journey settings!';
$_['error_auth_url'] = 'Auth URL is required when SFMC Journey is enabled.';
$_['error_rest_url'] = 'REST URL is required when SFMC Journey is enabled.';
$_['error_client_id'] = 'Client ID is required when SFMC Journey is enabled.';
$_['error_client_secret'] = 'Client Secret is required when SFMC Journey is enabled.';
$_['error_event_definition_key'] = 'Event Definition Key is required when SFMC Journey is enabled.';
$_['error_test_auth'] = 'SFMC authentication failed. Check the OpenCart error log for API details.';
$_['error_order_id'] = 'Please enter an order ID.';
$_['error_order_not_found'] = 'Order not found.';
$_['error_order_not_synced'] = 'Order #%s is not synced to Salesforce yet.';
$_['error_trigger_failed'] = 'SFMC Journey trigger failed for order #%s. Check the OpenCart error log for API details.';
