<?php
$_['heading_title']    = 'Promotion Manager';

$_['text_extension']   = 'Extensions';
$_['text_list']        = 'Promotion List';
$_['text_add']         = 'Add Promotion';
$_['text_edit']        = 'Edit Promotion';
$_['text_no_results']  = 'No results found.';
$_['text_success']     = 'Success: You have modified promotions!';
$_['text_confirm']     = 'Are you sure?';
$_['text_pagination']  = 'Showing %d to %d of %d (%d Pages)';

$_['tab_general']      = 'General';
$_['tab_products']     = 'Products';
$_['tab_brands']       = 'Brands';
$_['tab_category']     = 'Category';
$_['tab_total']        = 'Total';
$_['tab_exclude']      = 'Exclude';
$_['tab_banners']      = 'Banners';

$_['column_name']      = 'Promotion Name';
$_['column_sort_order'] = 'Sort Order';
$_['column_date_start']= 'Date Available';
$_['column_date_end']  = 'Date End';
$_['column_action']    = 'Action';

$_['entry_name']       = 'Promotion Name';
$_['entry_description'] = 'Description';
$_['entry_seo_url']     = 'SEO URL';
$_['entry_sort_order'] = 'Sort Order';
$_['entry_date_start'] = 'Date Available';
$_['entry_date_end']   = 'Date End';
$_['entry_status']     = 'Status';
$_['entry_any']        = 'Any';
$_['entry_prerequisite_any_qty'] = 'Prerequisite Qty (any)';
$_['entry_prerequisite'] = 'Prerequisite Products';
$_['entry_freebie']    = 'Freebie Products';
$_['entry_brands']     = 'Brands';
$_['entry_category']   = 'Category';
$_['entry_brand_any_qty']    = 'Prerequisite Qty (brands)';
$_['entry_category_any_qty'] = 'Prerequisite Qty (categories)';
$_['entry_minimum_total']    = 'Minimum amount total to meet';
$_['entry_exclude_product']  = 'Exclude products';
$_['entry_exclude_category'] = 'Exclude categories';
$_['entry_thumb_banner']           = 'Thumb banner';
$_['entry_landing_banner_web']     = 'Landing page banner (web)';
$_['entry_landing_banner_mobile']  = 'Landing page banner (mobile)';

$_['help_brands']      = 'Select brands (manufacturers) for this promotion. Use the field above to search and add manufacturers.';
$_['help_category']    = 'Select categories for this promotion. Use the field above to search and add categories.';
$_['help_any']         = 'When ON: only one prerequisite product (at required quantity) is needed to add the freebie, or use combined quantity below. When OFF: all prerequisite products must be in the cart.';
$_['help_prerequisite_any_qty'] = 'When Any is ON and this is &gt; 0: freebie is given if the total combined quantity of all prerequisite products in the cart meets this number (e.g. 2 = Product A 1 + Product B 1, or Product A 2).';
$_['help_brand_any_qty']    = 'If &gt; 0, require the combined cart quantity of products from the selected brands to meet this number. 0 = just require at least one product from a selected brand.';
$_['help_category_any_qty'] = 'If &gt; 0, require the combined cart quantity of products from the selected categories to meet this number. 0 = just require at least one product from a selected category.';
$_['help_minimum_total']     = 'Minimum cart subtotal required to qualify for this promotion. Leave 0 for no minimum. When prerequisite products, brands, or categories are configured, only matching cart products (excluding excluded products and categories) count toward this total.';
$_['help_exclude_product']   = 'Cart must not contain any of these products for the promotion to apply.';
$_['help_exclude_category']  = 'Cart must not contain any product from these categories for the promotion to apply.';
$_['help_prerequisite']= 'Products that must be in cart (with required quantity) to qualify. Add product and set quantity per product.';
$_['help_freebie']     = 'Products given as freebies when promotion applies. Quantity is 1 per product.';
$_['help_seo_url']               = 'Optional URL keyword (letters, numbers, hyphens and underscores only). When set, the promotion page is linked as /special-offers/your-keyword (with SEO URLs enabled). Leave blank to use the default link with promotion_id.';
$_['help_sort_order']            = 'Lower numbers appear first in admin lists and on the catalog promotions page.';

$_['help_thumb_banner']           = 'Small image for promotion listings or cards.';
$_['help_landing_banner_web']     = 'Full-width style banner for the promotion landing page on desktop.';
$_['help_landing_banner_mobile']  = 'Banner for the promotion landing page on small screens.';

$_['button_add']       = 'Add New';
$_['button_edit']      = 'Edit';
$_['button_delete']    = 'Delete';
$_['button_save']      = 'Save';
$_['button_back']      = 'Back';
$_['button_edit']      = 'Edit';
$_['button_clear']     = 'Clear';

$_['error_permission'] = 'You do not have permission to modify Promotion Manager.';
$_['error_name']       = 'Promotion Name must be between 1 and 255 characters.';
$_['error_seo_url']    = 'SEO URL must be 255 characters or fewer and use only allowed characters (letters, numbers, hyphens and underscores).';
$_['error_date']            = 'Date is required.';
$_['error_minimum_total']   = 'Minimum amount total must be a valid number (0 or greater).';
$_['error_warning']    = 'Please check the form carefully for errors.';

$_['text_enabled']     = 'Enabled';
$_['text_disabled']    = 'Disabled';
