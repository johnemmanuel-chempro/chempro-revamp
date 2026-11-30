<?php
//==============================================================================
// Edit Order Line Items v2025-4-07
// 
// Author: Clear Thinking, LLC
// E-mail: johnathan@getclearthinking.com
// Website: http://www.getclearthinking.com
// 
// All code within this file is copyright Clear Thinking, LLC.
// You may not copy or reuse code within this file without written permission.
//==============================================================================

$_['version'] = 'v2025-4-07';

//------------------------------------------------------------------------------
// Heading
//------------------------------------------------------------------------------
$_['heading_title']						= 'Edit Order Line Items';

//------------------------------------------------------------------------------
// Buttons
//------------------------------------------------------------------------------
$_['button_edit_line_items']			= 'Edit Line Items';
$_['button_create_new_order']			= 'Create New Order';

//------------------------------------------------------------------------------
// Latest Orders
//------------------------------------------------------------------------------
$_['heading_latest_orders']				= 'Latest Orders';

$_['column_order_id']					= 'Order ID';
$_['column_customer']					= 'Customer';
$_['column_status']						= 'Status';
$_['column_total']						= 'Total';
$_['column_date_added']					= 'Date Added';
$_['column_date_modified']				= 'Date Modified';
$_['column_action']						= 'Action';

$_['button_view']						= 'View';

//------------------------------------------------------------------------------
// Editing Page
//------------------------------------------------------------------------------
$_['heading_edit_line_items']			= 'Edit Line Items for Order #';

$_['button_order_info']					= 'Order Info';
$_['button_order_list']					= 'Order List';

$_['text_stock_will_be_subtracted']		= 'Product stock <b>WILL</b> be changed after saving. Because stock for this order has already been subtracted, only products you add, remove, or change the quantity of will have their stock affected.';
$_['text_stock_wont_be_subtracted']		= 'Product stock will <b>NOT</b> be changed after saving, because stock for this order has not yet been subtracted (since the order does not match the "Processing" or "Complete" status in System > Settings > Option).';

$_['column_id']							= 'ID';
$_['column_image']						= 'Image';
$_['column_product']					= 'Product';
$_['column_model']						= 'Model';
$_['column_quantity']					= 'Quantity';

$_['error_quantity_zero']				= 'Product quantity must be at least 1. To remove a product from the order, use the delete (trash) button for that line.';
$_['column_unit_price']					= 'Unit Price';
$_['column_tax']						= 'Tax';
$_['column_total']						= 'Total';

$_['button_add_product']				= 'Add Product';
$_['button_load_options']				= 'Load Options<br><span style=\'font-size: 11px\'>(This will save any current<br>changes to the order.)</span>';
$_['button_delete_product']				= 'Delete Product';
$_['text_add_a_new_product']			= 'Add a new product before deleting the final product on an order.';
$_['placeholder_typeahead']				= 'Start typing a name or model';
$_['help_product_tax']					= 'This field is not used for anything except display purposes in the admin order view. The value is automatically calculated based on the tax rate for the product at the time when the order was placed, which was ';

$_['button_add_line_item']				= 'Add Line Item';
$_['button_delete_line_item']			= 'Delete Line Item';
$_['placeholder_line_item_text']		= 'Line Item Text';

$_['help_line_item_text']				= (version_compare(VERSION, '2.0', '<')) ? '' : 'Leave this field blank to have orders automatically display the calculated total value (e.g. $5.00 for a value of 5.0000). If filled in, this text will be displayed instead of that calculated value.';

$_['text_add_comment_to_order_history']	= 'Add Comment to Order History:';
$_['text_send_customer_an_email']		= 'Send customer an<br>e-mail with this comment';
$_['text_email_template']				= "Order [order_id] has been updated with the following comment: \n\n [comment] \n\n To view your order click on the link below: \n\n [store_url]index.php?route=account/order/info&order_id=[order_id] \n\n Please reply to this e-mail if you have any questions. Thank you! \n\n [store_name] \n [store_url]";

$_['text_recalculate_taxes']			= 'Recalculate Taxes:';
$_['help_tax_rate']						= 'This value is based on the title of the &quot;Tax&quot; line item on the order. OpenCart does not store tax information related to orders, so the extension cannot know which line items were taxable at the time the order was placed.<br><br>If you click &quot;Recalculate&quot; it will update the &quot;Tax&quot; line item based on all line items that come before it on the order, regardless of whether they were taxed originally. <b>This is not meant to be a full-featured tax calculator</b>, so if you have complicated taxes make sure you calculate them manually.';
$_['button_recalculate']				= 'Recalculate';

// Edit Vouchers
$_['button_edit_gift_vouchers']			= 'Edit Gift Vouchers';
$_['heading_edit_gift_vouchers']		= 'Edit Gift Vouchers';

$_['column_description_and_code']		= 'Description and Code';
$_['column_from_name_and_email']		= 'From Name and E-mail';
$_['column_to_name_and_email']			= 'To Name and E-mail';
$_['column_theme']						= 'Theme';
$_['column_message']					= 'Message';
$_['column_amount']						= 'Amount';

$_['button_add_voucher']				= 'Add Voucher';
$_['button_delete_voucher']				= 'Delete Voucher';

// Edit Other Order Data
$_['button_edit_other_order_data']		= 'Edit Other Order Data';
$_['heading_edit_other_order_data']		= 'Edit Other Order Data';
$_['text_edit_other_order_data']		= 'Warning: the data for these fields is not validated when saving new values. Make sure you use the correct data format for the field when editing a value, or it could result in errors for other areas that load order data. <b>Use with caution.</b>';
$_['entry_load_customer_data']			= '<div class="text-danger">Load Customer Data:</div>';
$_['placeholder_load_customer_data']	= 'Start typing a customer name';

//------------------------------------------------------------------------------
// Standard Text
//------------------------------------------------------------------------------
$_['contact_url']						= 'https://www.getclearthinking.com/contact?storeurl=' . str_replace('www.', '', $_SERVER['HTTP_HOST']) . '&version=' . VERSION;
$_['copyright']							= '<hr><div class="text-center" style="margin: 15px">' . $_['heading_title'] . ' (' . $_['version'] . ') &copy; <a target="_blank" href="' . $_['contact_url'] . '">Clear Thinking, LLC</a></div>';

$_['standard_autosaving_enabled']		= 'Auto-Saving Enabled';
$_['standard_confirm']					= 'This operation cannot be undone. Continue?';
$_['standard_error']					= '<strong>Error:</strong> You do not have permission to modify ' . $_['heading_title'] . '!';
$_['standard_max_input_vars']			= '<strong>Warning:</strong> The number of settings is close to your <code>max_input_vars</code> server value. You should enable auto-saving to avoid losing any data.';
$_['standard_please_wait']				= 'Please wait...';
$_['standard_saved']					= 'Saved!';
$_['standard_saving']					= 'Saving...';
$_['standard_select']					= '--- Select ---';
$_['standard_success']					= 'Success!';
$_['standard_testing_mode']				= "Your log is too large to open! If you need to archive it, you can download it using the button above.\n\nTo start a new log, (1) click the Clear Log button, (2) reload the admin panel page, then (3) run your test again.";

$_['standard_check_for_updates']		= 'Check For Updates';
$_['standard_contact_clear_thinking']	= 'Contact Clear Thinking';
$_['standard_error_checking']			= 'There was an error checking for the latest version.';
$_['standard_using_latest']				= 'You are using the latest version';
$_['standard_new_version']				= 'A new version is available!';
$_['standard_your_version']				= 'Your Version:';
$_['standard_latest_version']			= 'Latest Version:';
$_['standard_release_notes']			= 'View release notes';
$_['standard_continue']					= 'Continue';
$_['standard_update_warning']			= '<ul><li>Before updating, it is highly recommended to <b>back up your website files</b>.</li><br><li>To update, enter your license key below and click "Update". A license comes with 1 year of free updates, so you may not qualify for the latest version if you are beyond that period. If that is the case, you will be notified after attempting to update.</li><br><li>Updating the extension will <b>overwrite all current extension files</b>. If you have made modifications to any files, make sure you back up your edits before updating.</li><br><li>If any issues occur during or after updating, download and reinstall the extension manually.</li><br><li>If you have lost your license key or download link, you can retrieve them <a target="_blank" href="https://www.getclearthinking.com/downloads/license">on this page</a>.</li></ul><br>';
$_['standard_update']					= 'Update';
$_['standard_updating']					= 'Updating...';
$_['standard_license_key']				= 'License Key:';

$_['standard_module']					= 'Modules';
$_['standard_shipping']					= 'Shipping';
$_['standard_payment']					= 'Payments';
$_['standard_total']					= 'Order Totals';
$_['standard_feed']						= 'Feeds';
?>