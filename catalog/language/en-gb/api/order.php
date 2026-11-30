<?php
// Text
$_['text_success']           = 'Success: You have modified orders!';
$_['text_confirm_reprocess_shippit'] = 'This order has already been processed and pushed to Shippit. Do you want to process it again?';

// Error
$_['error_order']            = 'Warning: Order could not be found!';
$_['error_refunded_status_transition'] = 'This order is already refunded. You cannot switch it to the status you selected. Please choose a different status from the list.';
$_['error_customer']         = 'Warning: Customer details required!';
$_['error_payment_address']  = 'Warning: Payment address required!';
$_['error_payment_method']   = 'Warning: Payment method required!';
$_['error_shipping_address'] = 'Warning: Shipping address required!';
$_['error_shipping_method']  = 'Warning: Shipping method required!';
$_['error_product']          = 'Warning: Products required!';
$_['error_stock']            = 'Warning: Products marked with *** are not available in the desired quantity or not in stock!';
$_['error_minimum']          = 'Warning: Minimum order amount for %s is %s!';
$_['error_affiliate']        = 'Warning: Affiliate details required!';
$_['error_call']             = 'API call not found';
$_['error_shippit_label_order'] = 'Warning: Order could not be found for Shippit label.';
$_['error_shippit_label_no_tracking'] = 'Warning: No Shippit tracking number found. Push the order to Shippit first (Processed status).';
$_['error_shippit_label_already'] = 'Warning: A Shippit label has already been recorded for this order.';
$_['error_shippit_label_failed'] = 'Warning: Shippit could not confirm or return a printable label yet. Try again shortly.';
$_['error_shippit_label_no_valid_quote'] = 'Order is pushed to Shippit but there is no valid shipping quote or carrier for it. Unable to print label. Check the order in Shippit (address, weight, and courier).';
$_['error_shippit_label_not_ready'] = 'Order is pushed to Shippit but the label is not ready yet. Wait a moment and try again.';
