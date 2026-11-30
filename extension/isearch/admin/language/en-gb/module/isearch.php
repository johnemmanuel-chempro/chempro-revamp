<?php

$_['heading_title']         = 'iSearch Corporate';

$_['text_extension']        = 'Extensions';
$_['text_dashboard']        = 'Dashboard';
$_['text_engines']          = 'Engines';
$_['text_help_support']     = 'Help & Support';

// Page Dashboard
$_['text_name']             = 'Name';
$_['text_status']           = 'Status';
$_['text_store']            = 'Store';

$_['text_engine']           = 'Engine';
$_['text_new_engine']       = 'New Engine';
$_['text_edit_engine']      = 'Edit Engine';
$_['text_delete_engine']    = 'Delete Engine';
$_['text_no_results']       = 'No engines found! <a href="%s">Click here</a> to add the first one.';
$_['text_suggestion_clear'] = 'Clear Search Term Suggestions';

// Page Edit Engine
$_['tab_setting']           = 'Setting';
$_['tab_advanced']          = 'Advanced';
$_['tab_design']            = 'Design';
$_['tab_localisation']      = 'Localisation';

// Edit Engine: Section Cache
$_['text_engine_cache']     = 'Database Cache';
$_['text_engine_cron']      = 'Scheduled Re-Cache';
$_['text_engine_success']   = 'Success! This engine has been modified.';

$_['text_cache_aborting']            = 'Aborting... Please wait...';
$_['text_cache_ajax_error']          = 'An AJAX error has occurred.';
$_['text_cache_finalizing']          = 'Finalizing... Please wait...';
$_['text_cache_initializing']        = 'Initializing... Please wait...';
$_['text_cache_loading']             = 'Loading...';
$_['text_cache_products_per_second'] = 'Products per second: <strong>%s</strong>';
$_['text_cache_required']            = 'iSearch Corporate needs Database Cache to run.';
$_['text_cache_success']             = 'Success! Caching done.';
$_['text_cache_time_remaining']      = 'Time remaining: <strong>%s</strong>';
$_['text_cache_working']             = 'Caching... This may take a while...';
$_['text_setup_cron_intro']          = 'Automatically refresh cache.';
$_['text_intro_cache_missing']       = 'There are <strong>%s</strong> non-cached products/ categories. Click the button below to set up database cache only for them. This action will not do updates to the already cached products.';
$_['text_intro_fresh_cache']         = 'Click the button below to fully re-create the Database Cache. This action will delete all existing iSearch Database Cache and it will start fresh.';
$_['text_cached']                    = 'Cached';
$_['text_not_cached']                = 'Not Cached';
$_['text_last_cache']                = 'Last update: %s';
$_['button_fresh_cache']             = 'Full Re-Cache';
$_['button_cache_abort']             = 'Abort';
$_['button_cache_missing']           = 'Resume Caching';
$_['button_cache_missing_start']     = 'Start Caching (Required)';

$_['text_how_to_setup_cron']         = 'How to setup the cron job?';
$_['text_cache_cron_job']            = 'If your server supports cron jobs, use this line to set up the CRON job for the module to be executed every day at 00:00.';
$_['text_cache_cron_url']            = 'If your server does not support cron jobs, you can try using services such as <b>easycron.com</b>, <b>setcronjob.com</b> or others which can provide you this feature.';
$_['text_cache_cron_url_2']          = 'In order to do that, you have to register in the selected service and use this URL for execution:';
$_['text_cache_cron_log']            = 'Module cron jobs log available at:';
$_['help_cache_sensitive']           = 'This setting has been changed. Click &quot;Save&quot; to re-create your cache.';

$_['text_modal_save']                = 'Cache-Sensitive Settings';
$_['text_modal_save_intro']          = 'Editing these settings will affect your iSearch Database Cache:';
$_['text_modal_save_outro_1']        = 'Revert the settings that affect the cache. The rest of the modified settings will be saved. <br><br><em>Your iSearch Database Cache will not be altered.</em>';
$_['text_modal_save_outro_2']        = 'Save all modified settings. <br><br><br><em>This will delete and recreate your iSearch Database Cache automatically after saving.</em>';
$_['button_modal_save_all']          = 'Save &amp; Re-Cache';
$_['button_modal_save_revert']       = 'Revert &amp; Save';

// Edit Engine: Tab Setting
$_['entry_status']    = 'Status';
$_['entry_name']      = 'Name';
$_['entry_name_help'] = 'Used only for internal reference. Required field. Maximum length: 64 symbols.';
$_['entry_store']     = 'Search In Store(s)';
$_['entry_search_in'] = 'Search In Field(s)';

$_['field_name_attribute']        = 'Attribute Name';
$_['field_name_attribute_group']  = 'Attribute Group';
$_['field_name_attribute_value']  = 'Attribute Value';
$_['field_name_category']         = 'Category Name';
$_['field_name_description']      = 'Description';
$_['field_name_ean']              = 'EAN';
$_['field_name_filter']           = 'Filter Name';
$_['field_name_filter_group']     = 'Filter Group';
$_['field_name_isbn']             = 'ISBN';
$_['field_name_jan']              = 'JAN';
$_['field_name_location']         = 'Location';
$_['field_name_manufacturer']     = 'Manufacturer Name';
$_['field_name_meta_description'] = 'Meta Description';
$_['field_name_meta_keyword']     = 'Meta Keyword';
$_['field_name_meta_title']       = 'Meta Title';
$_['field_name_model']            = 'Model';
$_['field_name_mpn']              = 'MPN';
$_['field_name_name']             = 'Product Name';
$_['field_name_option']           = 'Option Name';
$_['field_name_option_value']     = 'Option Value';
$_['field_name_sku']              = 'SKU';
$_['field_name_tag']              = 'Tag';
$_['field_name_upc']              = 'UPC';

$_['entry_category_search']    = 'Search Category';
$_['entry_category_search_in'] = 'Search Category In Field(s)';
$_['field_name_category_name']             = 'Name';
$_['field_name_category_description']      = 'Description';
$_['field_name_category_meta_title']       = 'Meta Title';
$_['field_name_category_meta_description'] = 'Meta Description';
$_['field_name_category_meta_keyword']     = 'Meta Keyword';

// Edit Engine: Tab Advanced
$_['entry_language']        = 'Search In Language(s)';
$_['text_single_language']  = 'Single Language';
$_['text_all_language']     = 'All Languages';
$_['entry_language_help']   = 'Search in the current customer language or  in all available store languages.';
$_['entry_instant']         = 'Instant Results';
$_['entry_instant_help']    = 'iSearch will display instant results on each keystroke. The instant results will be searched in the available Database Cache.';
$_['entry_standard']        = 'Standard Results';
$_['entry_standard_help']   = 'Select which search engine will be used in the standard results page. <em>(product/search, after pressing ENTER)</em>';
$_['entry_fulltext']        = 'Full-Text';
$_['entry_fulltext_help']   = 'Full-Text improves the search performance on large product bases (above 10,000 products). <br>It has limitations - to learn more about them, <a href="#" data-bs-toggle="modal" data-bs-target="#isearch-modal-fulltext-limitation"><i class="fa fa-info-circle"></i> Full-Text Limitation</a>.';
$_['text_fulltext_limitations'] = 'Full-Text Limitations';
$_['text_info_fulltext_min_keyword'] = '<h4>Minimum Keyword Length</h4><p>Full-Text is only being used for keywords of <strong>at least %s characters</strong>. To modify this, please contact your web hosting provider and ask them to decrease the value of the MySQL setting <strong>ft_min_word_len</strong>. After that, refresh your iSearch Database Cache.</p>';
$_['text_info_fulltext_stopwords'] = '<h4>Stop-Words</h4><p>If Full-Text encounters a stop-word in the search terms, <strong>it will not return any results</strong>. This will make iSearch appear broken for some common words. <a href="https://dev.mysql.com/doc/refman/8.0/en/fulltext-stopwords.html" target="_blank">Click here</a> to see a default list of the Full-Text stop-words. To disable stop-words, contact your web hosting provider and ask them to set an empty value for the MySQL setting <strong>ft_stopword_file</strong>. After that, refresh your iSearch Database Cache.</p>';
$_['entry_keyword_length']  = 'Keyword Length';
$_['entry_keyword_length_help'] = 'Minimum characters before start searching.';
$_['entry_strictness']      = 'Strictness Level';
$_['entry_strictness_help'] = '
<strong>High</strong> - Products matching the exact search phrase.<br>
<strong>Moderate</strong> - Products matching all search keywords anywhere in the product.<br>
<strong>Low</strong> - Products matching at least one keyword.';
$_['entry_sort']            = 'Default Sorting';
$_['entry_sort_help']       = 'Select how the search results will be ordered by default.';
$_['entry_singularization'] = 'Singularization';
$_['entry_singularization_help'] = 'Should iSearch remove the trailing <b><em>e</em></b> and <b><em>es</em></b> letters from every search term?';
$_['entry_exclude']         = 'Exclude';
$_['entry_exclude_help']    = 'Exclude products meeting any of the specified criteria.';
$_['entry_category']        = 'Category Name (autocomplete)';
$_['entry_product']         = 'Product Name (autocomplete)';
$_['entry_spell']           = 'Spell Check';
$_['entry_spell_help']      = 'iSearch will convert the search keywords according to the rules you specify here.<br><br>
<strong>For advanced users:</strong><br>
You may also use regular expressions with capture groups. For example:<br>
Search: <strong>/.*foo-(bar)/i</strong><br>
Replace: <strong>awesome $1</strong><br><br>
Visitor searching "foo-bar" would actually see results for "awesome bar"';

$_['text_enabled_ajax']     = 'Enabled: AJAX Search';
$_['text_enabled_browser']  = 'Enabled: Non-AJAX Search';
$_['text_default_opencart'] = 'Default OpenCart Engine';
$_['text_isearch_engine']   = 'iSearch Engine';
$_['text_high']             = 'High';
$_['text_moderate']         = 'Moderate';
$_['text_low']              = 'Low';
$_['text_length']           = 'FIELD LENGTH';
$_['text_general']          = 'GENERAL';
$_['text_match']            = 'MATCHES IN FIELD';
$_['text_sort_order']       = 'Sort Order';
$_['text_sort_length']      = 'Length of %s';
$_['text_sort_match']       = 'Match in %s';
$_['text_sort_order_asc']   = 'Sort Order (Lowest &gt; Highest)';
$_['text_sort_order_desc']  = 'Sort Order (Highest &gt; Lowest)';
$_['text_price_asc']        = 'Price (Lowest &gt; Highest)';
$_['text_price_desc']       = 'Price (Highest &gt; Lowest)';
$_['text_quantity_asc']     = 'Quantity (Lowest &gt; Highest)';
$_['text_quantity_desc']    = 'Quantity (Highest &gt; Lowest)';
$_['text_sales_asc']        = 'Sales (Lowest &gt; Highest)';
$_['text_sales_desc']       = 'Sales (Highest &gt; Lowest)';
$_['text_views_asc']        = 'Views (Lowest &gt; Highest)';
$_['text_views_desc']       = 'Views (Highest &gt; Lowest)';
$_['text_in_stock_asc']     = 'In Stock (Lowest &gt; Highest)';
$_['text_in_stock_desc']    = 'In Stock (Highest &gt; Lowest)';

$_['button_add_exclude']    = 'New Rule';
$_['text_product']          = 'Product';
$_['text_quantity']         = 'Quantity';
$_['text_category']         = 'Category';
$_['text_category_status']  = 'Category Status';
$_['text_preparing_browser_data'] = 'Preparing data for non-AJAX searching. This may take longer depending on the amount of products in your store.';
$_['text_stock_status']     = 'Out Of Stock Status';
$_['button_add_spell']      = 'New Replacement';
$_['placeholder_search']    = 'Search';
$_['placeholder_replace']   = 'Replace';

// Edit Engine: Tab Design
$_['entry_selector']           = 'Search Input Selector';
$_['placeholder_selector']     = '#search input';
$_['entry_selector_help']      = 'iSearch hooks the instant results to this input field selector. Change this if you are sure what you are doing. Default value: <em>#search input</em>';
$_['entry_width']              = 'Results Box Width';
$_['entry_width_help']         = '<strong>Fixed</strong><br>The results box will appear with a fixed width. Insert a value in either <em>px, em</em> or <em>%</em>. For example: <em>370px</em><br><strong>Responsive</strong><br>The results box will automatically resize to the width of the search input.';
$_['entry_height']             = 'Results Box Height';
$_['entry_height_help']        = '<strong>Maximum</strong><br>The results box height will be limited to a maximum value. Insert a value in either <em>px, em</em> or <em>%</em>. For example: <em>400px</em><br><strong>Automatic</strong><br>The results box will automatically resize according to the contained results.';
$_['entry_highlight']          = 'Highlight Matches';
$_['entry_highlight_help']     = 'Select whether search keyword matches will be highlighted in the instant results.';
$_['entry_product_limit']      = 'Results Limit';
$_['entry_product_limit_help'] = 'Select how many products will be shown in the instant results dropdown. This value must be between 1 and 100. The default value is 5.';
$_['entry_suggestion']         = 'Show Suggestions';
$_['entry_suggestion_help']    = 'Select whether instant results will also display search term suggestions. Insert the number of search term suggestions you want to display. This value must be between 1 and 100. The default value is 5.';
$_['entry_image']              = 'Show Images';
$_['entry_image_help']         = 'Select whether instant results will display product images. Insert the image dimensions (Width x Height), in pixels. The default value is 64 x 64.';
$_['entry_model']              = 'Show Models';
$_['entry_model_help']         = 'Show product models in the instant results?';
$_['entry_price']              = 'Show Prices';
$_['entry_price_help']         = 'Show product prices in the instant results?';
$_['entry_product_total']      = 'Show Number of Found Products';
$_['entry_product_total_help'] = 'Display the total number of found products?';
$_['entry_css']                = 'Custom CSS';
$_['entry_css_help']           = 'Apply custom CSS rules to iSearch. For a full list of supported CSS selectors, please refer to the iSearch documentation.';

$_['text_fixed']                   = 'Fixed';
$_['text_responsive']              = 'Responsive';
$_['text_maximum']                 = 'Maximum';
$_['text_auto']                    = 'Automatic';
$_['placeholder_width_value']      = '370';
$_['placeholder_height_value']     = '400';
$_['placeholder_highlight_value']  = '#FFFAAA';
$_['placeholder_product_limit']    = '5';
$_['placeholder_suggestion_limit'] = '5';
$_['placeholder_image_height']     = '80';
$_['placeholder_image_width']      = '80';
$_['placeholder_css']              = 'Custom CSS rules';

// Edit Engine: Tab Localization
$_['entry_heading_suggestion']       = 'Heading: Search Term Suggestions';
$_['placeholder_heading_suggestion'] = 'Search Term Suggestions';
$_['entry_heading_categories']       = 'Heading: Category Results';
$_['placeholder_heading_categories'] = 'Category Results';
$_['entry_heading_results']          = 'Heading: Instant Product Results';
$_['placeholder_heading_results']    = 'Top Product Results';
$_['entry_more']                     = 'Button: View All Results';
$_['placeholder_more']               = 'View All Results';
$_['entry_total_products']           = 'Text: %s product(s)';
$_['placeholder_total_products']     = '%s product(s)';
$_['entry_loading']                  = 'Text: Loading. Please wait...';
$_['placeholder_loading']            = 'Loading. Please wait...';
$_['entry_nothing']                  = 'Text: No Results Found';
$_['placeholder_nothing']            = 'No Results Found';

// Page Helps
$_['license_your_license']       = 'Your License';
$_['license_enter_code']         = 'Please enter your product purchase license code:';
$_['license_placeholder']        = 'License Code e.g. XXXXXX-XXXXXX-XXXXXX-XXXXXX-XXXXXX';
$_['license_activate']           = 'Activate License';
$_['license_get_code']           = 'Not having a code? Get it from here.';
$_['license_holder']             = 'License Holder';
$_['license_registered_domains'] = 'Registered Domains';
$_['license_expires']            = 'License Expires on';
$_['license_valid']              = 'VALID LICENSE';
$_['license_manage']             = 'Manage';
$_['license_get_support']        = 'Get Support';
$_['license_community']          = 'Community';
$_['license_community_info']     = 'Ask the community about your issue on the iSenseLabs forum.';
$_['license_forums']             = 'Browse forums';
$_['license_tickets']            = 'Tickets';
$_['license_tickets_info']       = 'Want to comminicate one-to-one with our tech people? Then open a support ticket.';
$_['license_tickets_open']       = 'Open a support ticket';
$_['license_presale']            = 'Pre-sale';
$_['license_presale_info']       = 'Have a brilliant idea for your webstore? Our team of top-notch developers can make it real.';
$_['license_presale_bump']       = 'Bump the sales';
$_['license_missing']            = '<h4>Warning! Unlicensed version of the module!</h4>
<p>You are running an unlicensed version of this module! You need to enter your license code to ensure proper functioning, access to support and updates.</p>
<a class="btn btn-danger" href="%s">Enter your license code</a>';

// Notifications
$_['text_success']                  = 'Success: You have modified iSearch!';
$_['text_success_create']           = 'Success! A new engine has been created.';
$_['text_success_delete']           = 'Success! This engine has been deleted.';
$_['text_success_suggestion_clear'] = 'Success! You cleared the search term suggestions.';

$_['error_form']                    = 'Warning: Please check the form carefully for errors!';
$_['error_name']                    = 'Engine Name must be between 1 and 64 characters.';
$_['error_search_in']               = 'Please select at least 1 field.';
$_['error_store']                   = 'Please select at least 1 store.';
$_['error_warning']                 = 'Warning: Please check the form carefully for errors!';
$_['error_engine_not_found']        = 'Error: Unable to found the engine data!';
$_['error_permission']              = 'Warning: You do not have permission to modify iSearch!';
