<?php
// Heading
$_['heading_title']       = 'Product Label';

// Text
$_['text_success']        = 'Success: You have modified Product Labels!';
$_['text_list']           = 'Product Label List';
$_['text_add']            = 'Add Product Label';
$_['text_edit']           = 'Edit Product Label';
$_['text_percent']        = 'Percentage';
$_['text_amount']         = 'Fixed Amount';
$_['text_product_label']  = 'Product Label History';
$_['text_both']           = 'Both';
$_['text_position_top_right'] = 'Top Right';
$_['text_position_bottom']    = 'Bottom';

// Column
$_['column_label_name']   = 'Label Name';
$_['column_hex_color']    = 'Hex Color';
$_['column_action']       = 'Action';
$_['column_sort'] 		  = 'Sort';
$_['column_date_added']   = 'Date Added';
$_['column_date_start']   = 'Date Start';
$_['column_date_end']     = 'Date End';
$_['column_status']       = 'Status';

// Entry
$_['entry_label_name']    	= 'Label Name';
$_['entry_color']         	= 'Color';
$_['entry_text_color']      = 'Text Colour';
$_['entry_position']        = 'Label Position';
$_['entry_product']       	= 'Product';
$_['entry_free_ship']       = 'Price over total <br/> for free delivery';
$_['entry_free_ship2']       = 'Price over total. for free delivery';
$_['entry_special']      	= 'Special Prices';
$_['entry_out_of_stock']    = 'Out of Stock Only';
$_['entry_product_exclude']	= 'Excluded Product';
$_['entry_category']      	= 'Category';
$_['entry_sort']		  	= 'Sort';
$_['entry_status']        	= 'Display Status';
$_['entry_validity']	    = 'Validity';
$_['entry_date_start']	    = 'Date Start';
$_['entry_date_end']	    = 'Date End';

$_['entry_compounding']      = 'Compounding Product?';
$_['entry_practitioner']     = 'Practitioner Only Product?';
$_['entry_dangerous']     	 = 'Dangerous Goods?';
$_['entry_maximum']          = 'Maximum Quantity';
$_['entry_rrp_price']      	 = 'RRP Price (Excl. GST)';
$_['entry_prescription']     		= 'Prescription Product?';
$_['entry_prescription_type'] 	= 'Prescription Type';
$_['entry_animal_prescription'] 	= 'Animal Prescription';
$_['entry_prescription']     		= 'Prescription Product?';
$_['entry_medcan']           = 'Medcan Product?';
$_['entry_fridgeline']           = 'Fridge Line Product?';
$_['entry_generic_product'] 		= 'Generic Prescription Product';
$_['entry_warehouse_location']	= 'Warehouse Location';
$_['help_catalogue_id']      = 'This is the identifier for the product added to the distributed catalogue';
$_['help_compounding']       = 'This indicates whether the product is a compounding product';
$_['help_maximum']           = 'Set a maximum order quantity for this product - leave as zero for none';

// Help
$_['help_label_name']     	= 'The text that appears as a label for the product in listings or on the product page.';
$_['help_color']            = 'Choose a background color. If you don\'t select any color, it will automatically use the default color: green.';
$_['help_text_color']       = 'Choose the label text colour. The default is white. Pick a colour that stays readable on the background colour above.';
$_['help_position']         = 'Top Right places the label on the top-right corner of the product image. Bottom places it along the bottom edge of the product image. Existing labels stay at the top right until you change this.';
$_['help_category']      	= 'Choose all products under selected category.';
$_['help_product']        	= 'Choose specific products the Product Label will apply to. Select no products will not apply to any product.';
$_['help_product_exclude']	= 'Choose products to exclude from this Product Label. The label will not appear on any of the selected products.';
$_['help_sort']           	= 'Set the display order for multiple product labels. Lower numbers appear first.';
$_['help_status']         	= 'Enable or disable the display of the product label';
$_['help_free_ship']        = 'Set a minimum price threshold. The label will be applied only to products priced higher than this value. Leave the value as 0 or empty to disable this condition.';
$_['help_special']          = 'Yes shows the label only on products with a special price. No shows it on all products, and the free-delivery threshold uses the regular price. Both shows it either way, and the threshold uses the special price when the product has one.';
$_['help_attribute']        = 'Yes limits the label to products with this attribute. No limits it to products without it. Both applies the label either way.';
$_['help_out_of_stock']     = 'When enabled, the label will only be shown on products that are out of stock (quantity is 0 or less).';
$_['help_validity']         = 'Set the validity period for the product label. The label will be applied only to products within this date range.';

// Error
$_['error_permission']    = 'Warning: You do not have permission to modify Product Labels!';
$_['error_exists']        = 'Warning: Product Label name is already added!';
$_['error_name']          = 'Product Label Name must be between 3 and 20 characters!';