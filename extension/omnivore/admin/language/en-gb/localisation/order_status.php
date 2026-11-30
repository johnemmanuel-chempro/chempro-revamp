<?php
// Heading
$_['heading_title']    = 'Omnivore Order Statuses';

// Text
$_['text_success']     = 'Success: You have modified Omnivore order statuses!';
$_['text_list']        = 'Omnivore Order Status List';
$_['text_add']         = 'Add Omnivore Order Status';
$_['text_edit']        = 'Edit Omnivore Order Status';

// Column
$_['column_name']      = 'Order Status Name';
$_['column_code']      = 'API Code';
$_['column_sort_order'] = 'Sort Order';
$_['column_action']    = 'Action';

// Entry
$_['entry_name']       = 'Order Status Name';
$_['entry_code']       = 'API Code';
$_['entry_sort_order'] = 'Sort Order';

// Help
$_['help_code']        = 'Optional. Value sent to the Omnivore API (for example pending-shipped). Leave blank to update the local order status only — it will not be pushed to Omnivore. Use lowercase letters, numbers, and dashes.';
$_['text_code_local']  = 'Local only';
$_['help_code_internal'] = 'This status is for staff only. It is not sent to Omnivore.';

// Error
$_['error_permission'] = 'Warning: You do not have permission to modify Omnivore order statuses!';
$_['error_name']       = 'Order Status Name must be between 3 and 64 characters!';
$_['error_code']       = 'API Code must be blank, or 1–64 characters of lowercase letters, numbers, and dashes (e.g. pending-shipped).';
$_['error_code_exists'] = 'Warning: That API code is already assigned to another Omnivore order status!';
$_['error_order']      = 'Warning: This order status cannot be deleted as it is currently assigned to %s Omnivore order(s) or history rows!';
