<?php
// Heading
$_['heading_title']       = 'Multi-Site Dashboard';

// Text
$_['text_home']           = 'Home';
$_['text_orders']         = 'Orders';
$_['text_sales']          = 'Sales';
$_['text_chart_orders']   = 'Orders (all sites)';
$_['text_chart_sales']    = 'Sales (all sites)';
$_['text_combined']       = 'Combined (all sites)';
$_['text_per_site']       = 'Per site';
$_['text_loading']        = 'Loading…';
$_['text_no_sites']       = 'No sites are enabled. Open settings and add at least one site.';
$_['text_day']            = 'Today';
$_['text_today']          = 'Today';
$_['text_total']          = 'Total';
$_['text_week']           = 'This week';
$_['text_last_week']      = 'Last week';
$_['text_month']          = 'This month';
$_['text_year']           = 'This year';
$_['text_custom_range']   = 'Custom range';
$_['text_configure']      = 'Configure sites';
$_['entry_date_from']     = 'From';
$_['entry_date_to']       = 'To';
$_['button_apply_range']  = 'Apply';
$_['button_export_summary'] = 'Export CSV';
$_['button_export_products'] = 'Product sales CSV';
$_['button_export_location'] = 'Export CSV';
$_['text_exporting'] = 'Preparing export…';
$_['text_all']                 = 'All';
$_['text_orders_by_location']  = 'Orders by location';
$_['text_location_shipping']   = 'Based on shipping address';
$_['text_address_type']        = 'Address';
$_['text_shipping']            = 'Shipping';
$_['text_zone']                = 'Zone';
$_['text_all_zones']           = 'All states';
$_['text_postcode']            = 'Postcode';
$_['text_suburb']              = 'Suburb';
$_['text_by_zone']             = 'By zone';
$_['text_by_postcode']         = 'By postcode';
$_['text_top_postcodes']       = 'Top postcodes';
$_['text_pct_of_total']        = '% of total';
$_['text_site_filter']         = 'Site';
$_['text_all_sites']           = 'All sites';
$_['text_no_location_data']    = 'No location data for this period.';
$_['text_click_zone_hint']     = 'Click a zone row to expand and see orders/sales per store.';
$_['text_site_status_defaults'] = 'Graph status filters (per site)';
$_['text_load_statuses_first']  = 'Click “Load statuses” to show this store’s order statuses.';
$_['button_load_statuses']      = 'Load statuses';
$_['text_statuses_loaded']      = 'Statuses loaded.';
$_['text_modal_title']    = 'Multi-site dashboard settings';
$_['text_site_local']     = 'This store (local)';
$_['text_enabled']        = 'Enabled';
$_['text_location_section'] = 'Orders by location';
$_['entry_location_status'] = 'Enable Orders by location';
$_['help_location_status']  = 'Turn off to hide the Orders by location section and stop its API calls. Charts and summary export still work.';
$_['text_success']        = 'Settings saved.';
$_['button_add_site']     = 'Add site';
$_['button_save']         = 'Save';
$_['button_close']        = 'Close';

// Entry
$_['entry_default_orders_status'] = 'Default order statuses';
$_['entry_default_sales_status']  = 'Default sales statuses';
$_['entry_site_code']     = 'Code';
$_['entry_site_name']     = 'Name';
$_['entry_site_url']      = 'Catalog URL';
$_['entry_site_api_key']  = 'API key';
$_['entry_site_api_username'] = 'API username';

// Help
$_['help_site_url']       = 'Base URL of the remote store (e.g. https://example.com/). Leave empty for the local site row — URL, API key, and API username are not used when “This store (local)” is checked.';
$_['help_site_api_credentials'] = 'API key and username must match the values configured in oc_dashboard_allsite_config on the remote store.';
$_['help_site_status_defaults']  = 'Each site uses its own status IDs. Load statuses from that store, then choose which count toward orders and sales on the combined graph. “All” = every valid status on that store.';

// Error
$_['error_permission']    = 'Warning: You do not have permission to view the all-sites dashboard!';
$_['error_modify']        = 'Warning: You do not have permission to modify dashboard settings!';
$_['error_location_disabled'] = 'Orders by location is disabled in settings.';
