/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-condition', {
	
	mixins: [ ocme.ext('vue.mixins.field') ],
	
	template: '<div :class="{ \'panel panel-default\': true, \'panel-loading\': ! ready || busy == \'display_module\' }">' +
		'<div class="panel-heading">' +
			'<div class="pull-left panel-heading-title" v-html="title"></div>' +
			'<div class="panel-heading-btn pull-right" v-if="canDisplay(\'button_remove\')">' +
				'<button type="button" class="btn btn-xs btn-danger" data-toggle="tooltip" v-on:click="remove()" title="' + ocme.trans('global.remove') + '"><i class="fa fa-trash"></i></button>' +
			'</div>' +
			'<ul class="nav nav-tabs pull-right">' +
				'<li :class="{ active: tab == \'general\' }">' +
					'<a href="#general" v-on:click.prevent.stop="displayTab">' +
						ocme.trans('text_general') +
					'</a>' +
				'</li>' +
				'<li :class="{ active: tab == \'settings\' }" v-show="ready">' +
					'<a href="#settings" v-on:click.prevent.stop="displayTab">' +
						ocme.trans('text_settings') +
					'</a>' +
				'</li>' +
				'<li v-if="canDisplay(\'tab_autocomplete\')" :class="{ active: tab == \'autocomplete\' }" v-show="ready">' +
					'<a href="#autocomplete" v-on:click.prevent.stop="displayTab" :class="{ \'text-strike\': !canDisplay(\'tab_autocomplete_content\') }">' +
						ocme.trans('text_autocomplete') +
					'</a>' +
				'</li>' +
				'<li v-if="canDisplay(\'tab_select\')" :class="{ active: tab == \'select\' }" v-show="ready">' +
					'<a href="#select" v-on:click.prevent.stop="displayTab" :class="{ \'text-strike\': !canDisplay(\'tab_select_content\') }">' +
						ocme.trans('text_select') +
					'</a>' +
				'</li>' +
				'<li v-if="canDisplay(\'tab_slider\')" :class="{ active: tab == \'slider\' }" v-show="ready">' +
					'<a href="#slider" v-on:click.prevent.stop="displayTab" :class="{ \'text-strike\': !canDisplay(\'tab_slider_content\') }">' +
						ocme.trans('text_slider') +
					'</a>' +
				'</li>' +
			'</ul>' +
			'<div class="clearfix"></div>' +
		'</div>' +
		'<div class="panel-body form-horizontal p-0">' +
			'<div class="tab-content">' +
				'<div :class="{ \'tab-pane\': true, active: tab == \'general\'}">' +
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'type\')" ref="type_cnt" v-show="displayType">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_type') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group :namespace="fullName" name="type"></ocme-btn-group>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'slider_mode\')" ref="slider_mode_cnt" v-show="can_show_slider_mode">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_slider_mode') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group :namespace="fullName + \'.setting\'" name="slider_mode"></ocme-btn-group>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_status') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group :namespace="fullName" name="status"></ocme-btn-group>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-5 pb-10">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_sort_order') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<div class="pull-left width-150">' +
								'<ocme-input input_class="form-control" :namespace="fullName" name="sort_order" :step="1" type="number" :inherit_namespaces="inherit_namespaces"></ocme-input>' +
							'</div>' +
							'<div class="pull-right pt-4">' +
								'<button class="btn btn-xs btn-default mt-5" v-on:click.prevent.stop="displayTab(\'settings\')" v-show="ready">' + ocme.trans('text_more') + '...</button>' +
							'</div>' +
						'</div>' +
					'</div>' + 
				'</div>' +
				'<div :class="{ \'tab-pane\': true, active: tab == \'settings\'}">' +
					'<fieldset class="ocme-form-section">' +
						'<legend>' + ocme.trans('text_header') + '</legend>' +
						'<div class="form-group m-0 pt-10 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_title') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-multilanguage-text :namespace="fullName + \'.setting\'" :inherit_namespaces="[\'global.trans.conditions.\'+condition_type+\'.\'+name+\'.setting\']" :languages="languages" name="title" placeholder="' + ocme.jsTrans('text_title_guide') + '"></ocme-multilanguage-text>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-10 pb-10">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_icon') + '</label>' +
							'<div class="col-lg-10">' +
								'<ocme-icon :namespace="fullName + \'.setting\'" :inherit_namespaces="settingInheritNamespaces" />' +
							'</div>' + 
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_header') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group name="show_header" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
					'</fieldset>' +
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'mode\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_mode') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group v-show="can_show_mode" name="mode" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group>' +
							'<div v-show="!can_show_mode" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-10 pb-10" v-if="canDisplay(\'in_stock_text\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_in_stock_text') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-multilanguage-text :namespace="fullName + \'.setting\'" :languages="languages" name="in_stock_text" placeholder="' + ocme.jsTrans('text_change_guide') + '"></ocme-multilanguage-text>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-10 pb-10" v-if="canDisplay(\'out_of_stock_text\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_out_of_stock_text') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-multilanguage-text :namespace="fullName + \'.setting\'" :languages="languages" name="out_of_stock_text" placeholder="' + ocme.jsTrans('text_change_guide') + '"></ocme-multilanguage-text>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-10 pb-10" v-if="canDisplay(\'display_in_groups\')">' +
						'<label class="control-label col-lg-2">' + ocme.trans('text_display_in_groups') + '</label>' +
						'<div class="control-content col-lg-10">' +
							'<ocme-btn-group :namespace="fullName + \'.setting\'" name="display_in_groups"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_display_in_groups_help') + '</div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_collapsed') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group v-show="! canDisplay(\'mode\') || can_show_collapsed || ! can_show_mode" name="collapsed" type="checkbox" :namespace="fullName + \'.setting\'"></ocme-btn-group>' +
							'<div v-show="canDisplay(\'mode\') && ! can_show_collapsed && can_show_mode" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_available_only_for_standard_mode') + '</div></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'hide_input\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_hide_input') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="hide_input" type="radio" :namespace="fullName + \'.setting\'" v-show="can_hide_input"></ocme-btn-group>' +
							'<div v-show="!can_hide_input" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'calculate_count\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_calculate_count') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="calculate_count" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_calculate_count"></ocme-btn-group>' +
							'<div class="ocme-bd-callout ocme-bd-callout-info" v-show="can_show_calculate_count">' + ocme.trans('text_calculate_count_help') + '</div>' +
							'<div v-show="!can_show_calculate_count" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'show_count_badge\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_count_badge') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="show_count_badge" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_count_badge && calculate_count_is_enabled"></ocme-btn-group>' +
							'<div v-show="!can_show_count_badge" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
							'<div v-show="can_show_count_badge && !calculate_count_is_enabled" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_available_only_if_calculate_count_is_enabled') + '</div></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'hide_inactive_values\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_hide_inactive_values') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="hide_inactive_values" type="radio" :namespace="fullName + \'.setting\'" v-show="can_hide_inactive_values && calculate_count_is_enabled"></ocme-btn-group>' +
							'<div class="ocme-bd-callout ocme-bd-callout-info" v-show="can_hide_inactive_values && calculate_count_is_enabled">' + ocme.trans('text_hide_inactive_values_help') + '</div>' +
							'<div v-show="!can_hide_inactive_values" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
							'<div v-show="can_hide_inactive_values && !calculate_count_is_enabled" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_available_only_if_calculate_count_is_enabled') + '</div></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'hide_if_one_value\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_hide_if_one_value') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="hide_if_one_value" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_hide_if_one_value"></ocme-btn-group>' +
							'<div v-show="!can_show_hide_if_one_value" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'display_selected_values_first\')">' +
						'<label class="col-lg-2 control-label fs-13"><span>' + ocme.trans('text_display_selected_values_first') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="display_selected_values_first" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_display_selected_values_first"></ocme-btn-group>' +
							'<div class="ocme-bd-callout ocme-bd-callout-info" v-show="can_show_display_selected_values_first">' + ocme.trans('text_display_selected_values_first_help') + '</div>' +
							'<div v-show="!can_show_display_selected_values_first" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'show_currency\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_currency') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="show_currency" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group>' +
						'</div>' +
					'</div>' + 
					/*'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'show_price_suggestions\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_price_suggestions') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="show_price_suggestions" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_price_suggestions"></ocme-btn-group>' +
							'<div v-show="!can_show_price_suggestions" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + '</div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\',[\'with_slider\',\'without_slider\'])">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'max_suggestions\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_max_price_suggestions') + '</span></label>' +
						'<div :class="{ \'col-lg-1\': can_show_max_suggestions, \'col-lg-10\': !can_show_max_suggestions }">' +
							'<ocme-input value="" input_class="form-control" :step="1" :min="1" type="number" :namespace="fullName + \'.setting\'" :inherit_namespaces="inherit_namespaces" name="max_price_suggestions" v-show="can_show_max_suggestions" />' +
							'<div v-show="!can_show_max_suggestions" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + '</div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\',[\'with_slider\',\'without_slider\'])">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + */
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'display\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_display') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="display" type="checkbox" :namespace="fullName + \'.setting\'" v-show="can_show_display"></ocme-btn-group>' +
							'<div class="ocme-bd-callout ocme-bd-callout-info" v-show="displayHelp" v-html="displayHelp"></div>' +
							'<div v-show="!can_show_display" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
							
							'<div class="form-group mt-10" v-show="can_show_display && can_show_image_size">' +
								'<label class="control-label col-lg-2">' + ocme.trans('text_image_size') + '</label>' +
								'<div class="control-content col-lg-3">' +
									'<div class="input-group">' +
										'<ocme-input type="number" input_class="form-control" :namespace="fullName + \'.setting\'" name="image_width" :step="10" :min="1" :inherit_namespaces="inherit_namespaces"></ocme-input>' +
										'<span class="input-group-addon">X</span>' +
										'<ocme-input type="number" input_class="form-control" :namespace="fullName + \'.setting\'" name="image_height" :step="10" :min="1" :inherit_namespaces="inherit_namespaces"></ocme-input>' +
										'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
									'</div>' +
								'</div>' +
							'</div>' +

							'<div class="form-group mt-10" v-show="can_show_display && can_show_color_size">' +
								'<label class="control-label col-lg-2">' + ocme.trans('text_color_size') + '</label>' +
								'<div class="control-content col-lg-3">' +
									'<div class="input-group">' +
										'<ocme-input type="number" input_class="form-control" :namespace="fullName + \'.setting\'" name="color_width" :step="10" :min="1" :inherit_namespaces="inherit_namespaces"></ocme-input>' +
										'<span class="input-group-addon">X</span>' +
										'<ocme-input type="number" input_class="form-control" :namespace="fullName + \'.setting\'" name="color_height" :step="10" :min="1" :inherit_namespaces="inherit_namespaces"></ocme-input>' +
										'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
									'</div>' +
								'</div>' +
							'</div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'display_list_of_items\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_display_list_of_items') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="display_list_of_items" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_display_list_of_items"></ocme-btn-group>' +
							
							'<div class="form-group m-0 pt-8 pb-10" v-show="can_show_display_list_of_items && can_show_limit_of_items">' +
								'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_limit_of_items') + '</span></label>' +
								'<div class="col-lg-10">' +
									'<div class="width-150">' +
										'<ocme-input input_class="form-control" :namespace="fullName + \'.setting\'" name="limit_of_items" :inherit_namespaces="inherit_namespaces" :step="1" :min="1" type="number" />' +
									'</div>' +
								'</div>' +
							'</div>' + 
							
							'<div v-show="!can_show_display_list_of_items" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'layout\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_layout_of_items') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="layout" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_layout"></ocme-btn-group>' +
							'<div v-show="!can_show_layout" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
							'<div v-show="can_show_layout && can_show_layout_cols" class="pl-10 pr-10 pb-20">' +
								'<hr class="mt-10 mb-10" />' +

								'<ocme-sizes ' +
									':config="config" ' +
									':inherit_namespaces="inherit_namespaces" ' +
									'name="layout_cols" ' +
									':namespace="fullName + \'.setting\'" ' +
								'>' +
									'<template v-slot:tab="slotProps">' +
										'<div class="pb-20">' +
											'<ocme-slider ' +
												':namespace="fullName + \'.setting.layout_cols\'" ' +
												':name="slotProps.id" ' +
												':adsorb="true" ' +
												':data="ocme.predefopts.layout_cols( slotProps.value == \'default\' ? true : 1, slotProps.value != \'default\' )" ' +
												':process="false" ' +
												':lazy="true" ' +
												'data-label="label" ' +
											'></ocme-slider> ' +
										'</div> ' +
									'</template> ' +
								'</ocme-sizes> ' +
								
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_layout_of_items_help') + '</div>' +
							'</div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'live_filter\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_live_filter') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="live_filter" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_live_filter"></ocme-btn-group>' +
							'<div v-show="!can_show_live_filter" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'only_available\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_only_available') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="only_available" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group>' +
							'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_only_available_options_help') + '</div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_search_button') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="show_search_button" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group>' +
							'<hr class="mt-10 mb-10" />' +
							'<div class="pull-left pr-10 pt-8">' +
								ocme.trans('text_icon') + ':' +
							'</div>' +
							'<div class="pull-left">' +
								'<ocme-icon name="search_button_icon" status="1" :show_status="false" :position="false" :namespace="fullName + \'.setting\'" :inherit_namespaces="settingInheritNamespaces" />' +
							'</div>' +
							'<div class="clearfix"></div>' +
							'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_show_search_button_help') + '</div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'button_select_deselect_all\')">' +
						'<label class="col-lg-2 control-label fs-13"><span>' + ocme.trans('text_button_select_deselect_all') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="button_select_deselect_all" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_button_select_deselect_all"></ocme-btn-group>' +
							'<div v-show="can_show_button_select_deselect_all" class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_button_select_deselect_all_help') + '</div>' +
							'<div v-show="!can_show_button_select_deselect_all" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'button_go_to_top\')">' +
						'<label class="col-lg-2 control-label fs-13"><span>' + ocme.trans('text_button_go_to_top') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<ocme-btn-group name="button_go_to_top" type="radio" :namespace="fullName + \'.setting\'" v-show="can_show_button_go_to_top"></ocme-btn-group>' +
							'<div v-show="!can_show_button_go_to_top" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\',\'tree\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-5 pb-10" v-if="canDisplay(\'max_height\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_max_height') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<div v-show="can_show_max_height" class="input-group width-150">' +
								'<ocme-input input_class="form-control" :namespace="fullName + \'.setting\'" :inherit_namespaces="inherit_namespaces" name="max_height" :step="10" :min="10" type="number" />' +
								'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
							'</div>' +
							'<div v-show="can_show_max_height" class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_max_height_help') + '</div>' +
							'<div v-if="!can_show_max_height" class="d-inline-block fs-12 mt-2 pt-5"><div class="bg-warning p-3 pl-5 pr-5 d-inline-block">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-5 pb-10" v-if="canDisplay(\'max_items\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_max_items') + '</span></label>' +
						'<div class="col-lg-10">' +
							'<div v-show="can_show_max_items" class="width-150">' +
								'<ocme-input input_class="form-control" :namespace="fullName + \'.setting\'" name="max_items" :inherit_namespaces="inherit_namespaces" :step="1" :min="1" type="number" />' +
							'</div>' +
							'<div v-show="can_show_max_items" class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_max_items_help') + '</div>' +
							'<div v-if="!can_show_max_items" class="d-inline-block fs-12 mt-2 pt-5"><div class="bg-warning p-3 pl-5 pr-5 d-inline-block">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'values_rounding\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_values_rounding') + '</span></label>' +
						'<div class="control-content col-lg-10">' +
							'<ocme-btn-group name="values_rounding" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group> ' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'values_type\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_values_type') + '</span></label>' +
						'<div class="control-content col-lg-10">' +
							'<ocme-btn-group name="values_type" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group> ' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'values_sort_order\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_values_sort_order') + '</span></label>' +
						'<div class="control-content col-lg-10">' +
							'<ocme-btn-group v-show="can_show_sort_order" name="values_sort_order" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group> ' +
							'<ocme-btn-group v-show="can_show_sort_order" name="values_sort_order_type" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group>' +
							'<div v-show="can_show_sort_order" class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_values_sort_order_help') + '</div>' +
							'<div v-if="!can_show_sort_order" class="d-inline-block fs-12 mt-2 pt-5"><div class="bg-warning p-3 pl-5 pr-5 d-inline-block">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
					'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'condition_between_values\')">' +
						'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_condition_between_values') + '</span></label>' +
						'<div class="control-content col-lg-10">' +
							'<ocme-btn-group v-show="can_show_condition_between_values" name="condition_between_values" type="radio" :namespace="fullName + \'.setting\'"></ocme-btn-group> ' +
							'<div v-if="!can_show_condition_between_values" class="d-inline-block fs-12 mt-2 pt-5"><div class="bg-warning p-3 pl-5 pr-5 d-inline-block">' + ocme.trans('text_option_isnt_available_for_selected_type') + ': <strong>{{ typeName }}</strong></div> - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\')">' + ocme.trans('text_change_type') + '</a></div>' +
						'</div>' +
					'</div>' + 
				'</div>' +
				'<div v-if="canDisplay(\'tab_autocomplete\')" :class="{ \'tab-pane\': true, active: tab == \'autocomplete\'}">' +
					'<div v-show="!canDisplay(\'tab_autocomplete_content\')" class="p-10 text-center">' + ocme.trans('text_please_select_type_to_use_this_feature', { type: ocme.trans('text_text')}) + ' - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\',\'text\')">' + ocme.trans('text_change_type') + '</a></div>' +
					'<div v-show="canDisplay(\'tab_autocomplete_content\')">' + 
						'<div class="form-group m-0 pt-8 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_status') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.autocomplete\'" name="status"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						/*
						'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'autocomplete_show_image\')">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_image') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.autocomplete\'" name="show_image"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'autocomplete_image_size\')">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_image_size') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<div class="input-group col-lg-3">' +
									'<ocme-input value="" input_class="form-control" :step="1" :min="1" type="number" :namespace="fullName + \'.setting.autocomplete\'" name="image_width" />' +
									'<span class="input-group-addon">x</span>' +
									'<ocme-input value="" input_class="form-control" :step="1" :min="1" type="number" :namespace="fullName + \'.setting.autocomplete\'" name="image_height" />' +
									'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
								'</div>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'autocomplete_show_price\')">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_price') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.autocomplete\'" name="show_price"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'autocomplete_show_manufacturer_name\')">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_manufacturer_name') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.autocomplete\'" name="show_manufacturer_name"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'autocomplete_show_model_name\')">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_model_name') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.autocomplete\'" name="show_model_name"></ocme-btn-group>' +
							'</div>' +
						'</div>' + */
						'<div class="form-group m-0 pt-8 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_loading_icon') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.autocomplete\'" name="show_loading_icon"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'autocomplete_calculate_count\')">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_calculate_count') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group name="calculate_count" type="radio" :namespace="fullName + \'.setting.autocomplete\'"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'autocomplete_show_count_badge\')">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_count_badge') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group name="show_count_badge" type="radio" :namespace="fullName + \'.setting.autocomplete\'" v-show="autocomplete_calculate_count_is_enabled"></ocme-btn-group>' +
								'<div v-show="!autocomplete_calculate_count_is_enabled" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_available_only_if_calculate_count_is_enabled') + '</div></div>' +
							'</div>' +
						'</div>' +  
						'<div class="form-group m-0 pt-8 pb-10" v-if="canDisplay(\'autocomplete_show_clear_button\')">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_show_clear_button') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group name="show_clear_button" type="radio" :namespace="fullName + \'.setting.autocomplete\'"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_max_suggestions') + '</span></label>' +
							'<div class="col-lg-1 pt-5">' +
								'<ocme-input input_class="form-control" :step="1" :min="1" type="number" :namespace="fullName + \'.setting.autocomplete\'" name="max_suggestions" />' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' +
				'<div v-if="canDisplay(\'tab_select\')" :class="{ \'tab-pane\': true, active: tab == \'select\'}">' +
					'<div v-show="!canDisplay(\'tab_select_content\')" class="p-10 text-center">' + ocme.trans('text_please_select_type_to_use_this_feature', { type: ocme.trans('text_select')}) + ' - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\',\'select\')">' + ocme.trans('text_change_type') + '</a></div>' +
					'<div v-show="canDisplay(\'tab_select_content\')">' + 
						'<div class="form-group m-0 pt-8 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_multiple') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.select\'" name="multiple"></ocme-btn-group>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_multiple_help') + '</div>' +
							'</div>' +
						'</div>' +  
						'<div class="form-group m-0 pt-8 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_close_on_select') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.select\'" name="close_on_select"></ocme-btn-group>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_close_on_select_help') + '</div>' +
							'</div>' +
						'</div>' +  
						'<div class="form-group m-0 pt-8 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_deselect_from_dropdown') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.select\'" name="deselect_from_dropdown"></ocme-btn-group>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_deselect_from_dropdown_help') + '</div>' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' +
				'<div v-if="canDisplay(\'tab_slider\')" :class="{ \'tab-pane\': true, active: tab == \'slider\'}">' +
					'<div v-show="!canDisplay(\'tab_slider_content\')" v-if="type!=\'range\'" class="p-10 text-center">' + ocme.trans('text_please_select_type_to_use_this_feature', { type: ocme.trans('text_range') }) + ' - <a href="#" v-on:click.prevent.stop="changeHighlight(\'type\',\'range\')">' + ocme.trans('text_change_type') + '</a></div>' +
					'<div v-show="!canDisplay(\'tab_slider_content\')" v-else class="p-10 text-center">' + ocme.trans('text_please_select_slider_mode_to_use_this_feature', { slider_range: ocme.trans('text_with_slider') + ', ' + ocme.trans('text_only_slider') }) + ' - <a href="#" v-on:click.prevent.stop="changeHighlight(\'slider_mode\',[\'with_slider\',\'only_slider\'])">' + ocme.trans('text_change_slider_mode') + '</a></div>' +
					'<div v-show="canDisplay(\'tab_slider_content\')">' +
						'<div class="form-group m-0 pt-8 pb-10">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_tooltip') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.slider\'" name="tooltip"></ocme-btn-group>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_slider_tooltip_help') + '</div>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10" v-show="can_show_slider_marks">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_marks') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.slider\'" name="marks"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<div class="form-group m-0 pt-8 pb-10" v-show="can_show_slider_marks_count">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_marks_count') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-btn-group :namespace="fullName + \'.setting.slider\'" name="marks_count"></ocme-btn-group>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_slider_marks_count_help') + '</div>' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' +
			'</div>' +
		'</div>' +
	'</div>',

	props: {
		
	//	module: Object,
		
		config: Object,
		
		data: Object,
		
		title: {
			type: String
		},
		
		languages: {
			type: Array
		},
		
		condition_type: String,
		
		busy: [ String, Boolean ]
		
	},
	
	watch: {
		
		can_show_slider_marks: function(v){
			var vm = this;
			
			if( ! v ) {
				vm.can_show_slider_marks_count = false;
			}
		}
		
	},
	
	computed: {
		
		typeName: function(){
			var vm = this;
			
			if( typeof vm.type != 'undefined' ) {
				return ocme.trans( 'text_' + vm.type );
			}
			
			return '-';
		},
		
		settingInheritNamespaces: function(){ 
			var vm = this;
			
			return _.map(vm.inherit_namespaces, function(v){
				return v + '.setting';
			});
		},
		
		displayType: function(){
			var vm = this;
			
			return _.filter(vm.types, function(v){
				return v.value !== null;
			}).length > 1;
		},
		
		displayHelp: function(){
			var vm = this,
				help = [];
			
			if( vm.can_show_display && vm.data ) {
				if( _.get(vm.data, 'with_image') != '1' ) {
					help.push( ocme.trans( 'text_image') );
				}

				if( _.get(vm.data, 'with_color') != '1' ) {
					help.push( ocme.trans('text_color') );
				}
			}
			
			if( ! help.length ) {
				return;
			}
			
			return ocme.trans('text_for_this_element_values_are_not_enabled')
				.replace( ':name', vm.title )
				.replace( ':values', '<code>' + help.join( '</code> ' + ocme.trans('text_and') + ' <code>' ) + '</code>' ) +
				' <u>' + ocme.trans('text_to_change_go_to_edit_form') + '</u>';
		}
	},
	
	data: function(){
		return {
			
			ready: false,
			
			tab: 'general',
			
			type: undefined,
			slider_mode: undefined,
			
			types: [],
			
			can_show_slider_mode: true,
			
			can_show_collapsed: true,
			
			can_show_mode: true,
			
			can_hide_input: true,
			
			can_show_count_badge: true,
			
			can_hide_inactive_values: true,
			
			can_show_display: true,
			
			can_show_live_filter: true,
			
			can_show_calculate_count: true,
			
			can_show_hide_if_one_value: true,
			
			can_show_display_selected_values_first: true,
			
			can_show_display_list_of_items: true,
			
			can_show_limit_of_items: true,
			
			can_show_image_size: true,
			
			can_show_color_size: true,
			
			can_show_layout: true,
			
			can_show_max_height: true,
			
			can_show_max_items: true,
			
			can_show_button_select_deselect_all: true,
			
			can_show_button_go_to_top: true,
			
			can_show_layout_cols: false,
			
			can_show_price_suggestions: true,
			can_show_max_suggestions: true,
			
			can_show_sort_order: true,
			
			can_show_condition_between_values: true,
			
			can_show_slider_marks: true,
			can_show_slider_marks_count: true,
			
			calculate_count_is_enabled: false,
			autocomplete_calculate_count_is_enabled: false,
			
			fields: []
			
		};
	},
	
	beforeMount: function(){
		var vm = this;
		
		/**
		 * Type
		 */
		if( 
			_.indexOf( [ 'attribute', 'attribute_group', 'option', 'filter_group', 'feature' ], vm.condition_type ) > -1 
				|| 
			( vm.condition_type == 'property' && ! _.includes( [ 'quantity' ], vm.name ) )
				||
			( vm.condition_type == 'base_attribute' && ! _.includes( [ 'price', 'search' ], vm.name ) )
		) {
			vm.types = [
				{
					value: null,
					label: ocme.trans('text_inherit')
				},
				{
					value: 'checkbox',
					label: ocme.trans('text_checkbox')
				},
				{
					value: 'radio',
					label: ocme.trans('text_radio')
				},
				{
					value: 'select',
					label: ocme.trans('text_select')
				}
			];
			
			/* @todo
			if( vm.condition_type == 'base_attribute' && vm.name == 'category' ) {
				vm.types.push({
					value: 'tree',
					label: ocme.trans('text_tree')
				});
			}*/
		} else if( 
			( vm.condition_type == 'base_attribute' && vm.name == 'price' )
				||
			( vm.condition_type == 'property' && vm.name == 'quantity' )
		) {
			vm.types = [
				{
					value: null,
					label: ocme.trans('text_inherit')
				},
				{
					value: 'range',
					label: ocme.trans('text_range')
				}
			];
		}
		
		if( 
			_.indexOf( [ 'attribute', 'attribute_group', 'option', 'filter_group', 'feature' ], vm.condition_type ) > -1 
				|| 
			( vm.condition_type == 'base_attribute' && _.indexOf( [ 'manufacturer' ], vm.name ) > -1 ) 
				|| 
			( vm.condition_type == 'property' && _.indexOf( [ 'model', 'sku', 'upc', 'ean', 'jan', 'isbn', 'mpn', 'location', 'length', 'width', 'height', 'weight' ], vm.name ) > -1 ) 
		) {
			vm.types.push({
				value: 'text',
				label: ocme.trans('text_text')
			});
		}
		
		if( 
			( vm.condition_type == 'property' && _.indexOf( [ 'length', 'width', 'height', 'weight' ], vm.name ) > -1 )
				||
			_.contains(['integer', 'float'], _.get(vm.data, 'values_type'))
				||
			( vm.condition_type == 'option' && _.contains( [ 'date', 'datetime', 'time' ], _.get(vm.data, 'type') ) )
		) {
			vm.types.push({
				value: 'range',
				label: ocme.trans('text_range')
			});
		}
	},
	
	mounted: function(){
		var vm = this,
			settingInheritNamespaces = _.map(vm.inherit_namespaces, function(v){
				return _.startsWith(v, 'global.conditions') && ! _.startsWith(v, 'global.conditions.' + vm.name) ? v + '.setting' : v;
			});
			
		/**
		 * Type
		 */
		if( vm.canDisplay('type') ) {
			vm.registerField( 'type', {
				inherit_namespaces: _.filter(vm.inherit_namespaces, function(v){
					if( vm.condition_type == 'base_attribute' && vm.name == 'price' ) {
						return /^global\./.test( v );
					}
					
					return true;
				}),
				allowed_no_value: false,
				value: [ vm.types[0].value ],
				options: vm.types
			});
		}
		
		/**
		 * Slider
		 */
		if( vm.canDisplay('slider_mode') ) {
			vm.registerField( 'setting.slider_mode', {
				inherit_namespaces: settingInheritNamespaces,
				allowed_no_value: false,
				value: [ null ],
				options: [
					{
						value: null,
						label: ocme.trans('text_inherit')
					},
					{
						value: 'with_slider',
						label: ocme.trans('text_with_slider')
					},
					{
						value: 'without_slider',
						label: ocme.trans('text_without_slider')
					},
					{
						value: 'only_slider',
						label: ocme.trans('text_only_slider')
					}
				]
			});
		}
		
		/**
		 * Status
		 */
		vm.registerField( 'status', {
			inherit_namespaces: _.indexOf( [ 'attribute', 'attribute_group', 'option', 'filter_group', 'feature' ], vm.condition_type ) > -1 ? vm.inherit_namespaces : [],
			allowed_no_value: false,
			value: [ vm.condition_type == 'base_attribute' && vm.name == 'price' ? '1' : ( _.indexOf( [ 'attribute', 'attribute_group', 'option', 'filter_group', 'feature' ], vm.condition_type ) > -1 ? null : '0' ) ],
			options: ocme.predefopts.status( false, _.indexOf( [ 'attribute', 'attribute_group', 'option', 'filter_group', 'feature' ], vm.condition_type ) > -1 )
		});
		
		/**
		 * Mode
		 */
		if( vm.canDisplay('mode') ) {
			vm.registerField( 'setting.mode', {
				inherit_namespaces: settingInheritNamespaces,
				allowed_no_value: false,
				value: [ null ],
				options: ocme.predefopts.mode( true )
			});
		}
		
		/**
		 * Collapsed
		 */
		vm.registerField( 'setting.collapsed', {
			inherit_namespaces: settingInheritNamespaces,
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			text_no_value: ocme.trans('text_inherit'),
			value_no_value: null,
			options: _.concat({
				value: '0',
				label: ocme.trans('text_disabled'),
				single: true
			}, ocme.predefopts.collapsed()),
			value: [ null ]
		});
		
		/**
		 * Show Header
		 */
		vm.registerField( 'setting.show_header', {
			inherit_namespaces: settingInheritNamespaces,
			value: [ null ],
			options: ocme.predefopts.yes_no( true )
		});
		
		vm.registerField( 'setting.show_search_button', {
			inherit_namespaces: settingInheritNamespaces,
			value: [ null ],
			options: ocme.predefopts.yes_no( true )
		});
		
		if( 
			_.indexOf( [ 'attribute', 'attribute_group', 'option', 'filter_group', 'feature' ], vm.condition_type ) > -1
				||
			vm.canDisplay( 'tab_autocomplete' )
		) {				
			var autocomplete_inherit_namespaces = _.map(settingInheritNamespaces, function(v){
				return v + '.autocomplete';
			});
		
			_.forEach([
				'show_image', 'show_price', 'show_manufacturer_name', 'show_model_name', 'show_loading_icon'
			], function(v){
				vm.registerField( 'setting.autocomplete.' + v, {
					inherit_namespaces: autocomplete_inherit_namespaces,
					value: [ null ],
					options: ocme.predefopts.yes_no( true )
				});
			});
			
			/**
			 * Autocomplete status
			 */
			vm.registerField( 'setting.autocomplete.status', {
				inherit_namespaces: autocomplete_inherit_namespaces,
				allowed_no_value: false,
				value: [ null ],
				options: ocme.predefopts.status( false, true )
			});

			_.forEach(['max_suggestions', 'image_width', 'image_height'], function(v){
				ocme.eventHub.$emit('field:' + vm.fullName + '.setting.autocomplete.' + v, {
					inherit_namespaces: autocomplete_inherit_namespaces
				});
			});
		}
		
		if( vm.canDisplay( 'tab_select' ) ) {
			var select_inherit_namespaces = _.map(settingInheritNamespaces, function(v){
				return v + '.select';
			});
		
			_.forEach([
				'multiple'
			], function(v){
				vm.registerField( 'setting.select.' + v, {
					inherit_namespaces: select_inherit_namespaces,
					value: [ null ],
					options: ocme.predefopts.yes_no( true )
				});
			});
		
			_.forEach([
				'close_on_select', 'deselect_from_dropdown'
			], function(v){
				vm.registerField( 'setting.select.' + v, {
					inherit_namespaces: select_inherit_namespaces,
					value: [ null ],
					options: ocme.predefopts.inherit([
						{
							value: 'default',
							label: ocme.trans('text_default')
						},
						{
							value: '1',
							label: ocme.trans('text_yes')
						},
						{
							value: '0',
							label: ocme.trans('text_no')
						}
					])
				});
			});
		}
		
		_.forEach(['button_go_to_top'], function(v){
			if( vm.canDisplay( v ) ) {
				vm.registerField( 'setting.' + v, {
					value: [ '0' ],
					options: [
						{
							value: '0',
							label: ocme.trans('text_no')
						},
						{
							value: '1',
							label: ocme.trans('text_always_if_possible')
						}
					]
				});
			}
		});
		
		if( vm.canDisplay('display_in_groups') ) {
			vm.registerField( 'setting.display_in_groups', {
				inherit_namespaces: settingInheritNamespaces,
				value: [ null ],
				options: ocme.predefopts.yes_no( true )
			});
		}
		
		if( vm.canDisplay('only_available') ) {
			vm.registerField( 'setting.only_available', {
				inherit_namespaces: settingInheritNamespaces,
				value: [ null ],
				options: ocme.predefopts.yes_no( true )
			});
		}
		
		
		_.forEach([
			'hide_input', 'show_count_badge', 'hide_inactive_values', 'live_filter', 'calculate_count', 'hide_if_one_value', 'display_selected_values_first', 'button_select_deselect_all',
			'autocomplete.calculate_count', 'autocomplete.show_count_badge', 'autocomplete.show_clear_button'
		], function(v){
			if( vm.canDisplay( v.replace(/\./g,'_') ) ) {
				vm.registerField( 'setting.' + v, {
					inherit_namespaces: /^autocomplete/.test(v) ? autocomplete_inherit_namespaces : settingInheritNamespaces,
					value: [ null ],
					options: ocme.predefopts.yes_no( true )
				});
			}
		});
		
		/**
		 * Display
		 */
		if( vm.canDisplay('display') ) {
			vm.registerField( 'setting.display', {
				inherit_namespaces: settingInheritNamespaces,
				inputs: true,
				allowed_no_value: false,
				if_no_value: 'empty',
				text_no_value: ocme.trans('text_inherit'),
				value_no_value: null,
				options: _.map( _.filter(ocme.predefopts.display(), function(o){
					if( o.value == 'color' && vm.condition_type == 'base_attribute' ) {
						return false;
					}
					
					if( _.contains(['color', 'image'], o.value) && vm.condition_type == 'property' ) {
						return false;
					}
					
					return true;
				}), function(o){
					switch( o.value ) {
						case 'image':
						case 'color': {
							if( typeof vm.data != 'undefined' && _.get(vm.data, 'with_'+o.value) != '1' ) {
								o.disabled = true;
							}
							
							break;
						}
					}
					
					return o;
				}),
				value: [ null ]
			});
		}
			
		_.forEach(['display_list_of_items', 'layout', 'values_type', 'values_sort_order', 'values_sort_order_type', 'condition_between_values'], function(v){
			if( vm.canDisplay(v) ) {
				vm.registerField( 'setting.' + v, {
					inherit_namespaces: settingInheritNamespaces,
					value: [ null ],
					options: ocme.predefopts[v]( true )
				});
			}
		});
		
		if( vm.canDisplay('values_rounding') ) {
			vm.registerField( 'setting.values_rounding', {
				inherit_namespaces: settingInheritNamespaces,
				value: [ null ],
				options: ocme.predefopts.values_rounding( true )
			});
		}
		
		_.forEach(['show_currency', 'show_price_suggestions'], function(v){
			if( vm.canDisplay(v) ) {
				vm.registerField( 'setting.' + v, {
					inherit_namespaces: settingInheritNamespaces,
					value: [ null ],
					options: ocme.predefopts.yes_no( true )
				});
			}
		});
		
		if( vm.canDisplay( 'tab_slider' ) ) {
			var slider_inherit_namespaces = _.map(vm.inherit_namespaces, function(v){					
				v += '.setting.slider';

				return v;
			});
			
			vm.registerField( 'setting.slider.tooltip', {
				inherit_namespaces: slider_inherit_namespaces,
				value: [ null ],
				options: ocme.predefopts.inherit([
					{
						value: 'none',
						label: ocme.trans('text_none')
					},
					{
						value: 'always',
						label: ocme.trans('text_always')
					},
					{
						value: 'hover',
						label: ocme.trans('text_hover')
					},
					{
						value: 'focus',
						label: ocme.trans('text_focus')
					},
					{
						value: 'active',
						label: ocme.trans('text_active')
					}
				])
			});
			
			vm.registerField( 'setting.slider.marks', {
				inherit_namespaces: slider_inherit_namespaces,
				value: [ null ],
				options: ocme.predefopts.yes_no( true )
			});
			
			ocme.eventHub.$emit('field:' + vm.fullName + '.setting.slider.marks_count', {
				inherit_namespaces: slider_inherit_namespaces,
				value: [ null ],
				options: ocme.predefopts.inherit([
					{
						value: '2',
						label: '2'
					},
					{
						value: '3',
						label: '3'
					},
					{
						value: '4',
						label: '4'
					},
					{
						value: '5',
						label: '5'
					},
					{
						value: '6',
						label: '6'
					}
				])
			});
		}
		
		//ocme.eventHub.$on( 'fieldChangedValue', vm.fieldChangedValue );
		ocme.eventHub.$on( vm.namespacePrefix + '.resetToDefaultValue', vm.listenerResetToDefaultValue);
		ocme.eventHub.$on( 'module.reset', vm.listenerReset );
		
		_.forEach( vm.inheritNamespacesKeys(), function( key ){				
			ocme.eventHub.$on(key + '.type', vm.checkType);
			
			_.forEach(['mode', 'slider_mode', 'layout', 'display', 'display_list_of_items', 'calculate_count', 'autocomplete.calculate_count'], function(v){
				var method = 'check' + ocme.str.studly( ocme.str.ucfirst( v.replace(/\./g, '_') ) );
				
				ocme.eventHub.$on(key + '.' + v, vm[method]);
				ocme.eventHub.$on(key + '.setting.' + v, vm[method]);
			});
			
			ocme.eventHub.$on(key + '.setting.slider.marks', vm.checkSliderMarks);
		});
		
		ocme.eventHub.$on( 'setValue:' + vm.fullName, vm.isReady );
		//ocme.eventHub.$on( vm.namespacePrefix + '.setting.layout.setValue', vm.checkLayout );
	},

	beforeDestroy: function(){
		var vm = this;

		//ocme.eventHub.$off( 'fieldChangedValue', vm.fieldChangedValue );
		ocme.eventHub.$off( vm.namespacePrefix + '.resetToDefaultValue', vm.listenerResetToDefaultValue );
		ocme.eventHub.$off( 'module.reset', vm.listenerReset );
		//ocme.eventHub.$off( vm.namespacePrefix + '.setting.layout.setValue', vm.checkLayout );

		_.forEach( vm.inheritNamespacesKeys(), function( key ){
			ocme.eventHub.$off(key + '.type', vm.checkType);
			
			_.forEach(['mode', 'slider_mode', 'layout', 'display', 'display_list_of_items', 'calculate_count', 'autocomplete_calculate_count'], function(v){
				var method = 'check' + ocme.str.studly( ocme.str.ucfirst( v ) );
				
				ocme.eventHub.$off(key + '.' + v, vm[method]);
				ocme.eventHub.$off(key + '.setting.' + v, vm[method]);
			});
			
			ocme.eventHub.$off(key + '.setting.slider.marks', vm.checkSliderMarks);
		});
	},
	
	methods: {
		
		inheritNamespacesKeys: function(){
			var vm = this,
				keys = [];
		
			_.forEach( vm.inheritNamespaces( undefined, vm.namespace ), function( v ){
				var names = [ v ];

				if( /^module\./.test( v ) ) {
					names.push( v + '.' + vm.name );
				}

				_.forEach(names, function( name ){
					keys.push('setValue:' + name);
					keys.push('changedValue:' + name);
				});
			});
			
			return keys;
		},
		
		isReady: function(){
			var vm = this;
			
			if( ! vm.ready ) {
				setTimeout(function(){
					vm.ready = true;
				}, 500);
			}
			
			ocme.eventHub.$off( 'setValue:' + vm.fullName, vm.isReady );
		},

		/**
		 * Listeners ///////////////////////////////////////////////////////////
		 */
			
		_listenerResetToDefaultValue: function(){
			var vm = this;
			
			_.forEach( vm.fields, function( v ){
				ocme.eventHub.$emit('field:' + v + '.resetToDefaultValue');
			});
		},
			
		listenerResetToDefaultValue: function(){
			this._listenerResetToDefaultValue();
		},
		
		listenerReset: function(){
			this.tab = 'general';
		},
		
		////////////////////////////////////////////////////////////////////////
		
		updateSliderValue: function( name, size ){
			var vm = this,
				key = vm.fullName + '.setting.' + name + '.' + size,
				value = vm.$refs[name + '_' + size].getValue();
			
			ocme.eventHub.$emit('fieldChangedValue', key, value);
		},
		
		registerField: function( name, options ){
			var vm = this;
			
			name = vm.fullName + '.' + name;

			if( ! _.includes(vm.fields, name) ) {	
				vm.fields.push( name );
			}

			ocme.eventHub.$emit('registerField', 'field:' + name, options);
		},
		
		remove: function( confirmed ){
			var vm = this;
			
			if( ! confirmed ) {
				Swal.fire({
					title: vm.trans('text_are_you_sure_remove'),
					icon: 'warning',
					confirmButtonColor: '#d33',
					showCancelButton: true
				}).then(function( result ){
					if( result.isConfirmed ) {
						vm.remove( true );
					}
				});
				
				return;
			}
			
			vm.$emit('remove');
		},
		
		canDisplay: function( name ) {
			var vm = this;
			
			if( _.contains([
					'values_rounding'
				], name) 
			) {
				if( vm.condition_type == 'base_attribute' && _.contains(['price'], vm.name) ) {
					return true;
				}
				
				if( vm.condition_type == 'property' && _.contains(['length', 'width', 'height', 'weight'], vm.name) ) {
					return true;
				}
				
				return false;
			}
			
			if( _.contains([
					'values_type'
				], name) 
			) {
				if( _.contains(['base_attribute', 'attribute', 'attribute_group', 'option', 'filter_group', 'feature'], vm.condition_type) ) {
					return false;
				}
				
				if( vm.condition_type == 'property' && _.contains(['length', 'width', 'height', 'weight'], vm.name) ) {
					return false;
				}
				
				return true;
			}
			
			if( _.contains([
					'display_in_groups'
				], name) 
			) {
				return _.indexOf( [ 'attribute_group' ], vm.condition_type ) > -1;
			}			
			
			if( _.contains([
					'button_remove'
				], name) 
			) {
				return _.indexOf( [ 'attribute', 'attribute_group', 'option', 'filter_group', 'feature' ], vm.condition_type ) > -1;
			}
			
			if( _.contains([
				'only_available'
				], name )
			) {
				return _.indexOf( [ 'option' ], vm.condition_type ) > -1;
			}
			
			if( _.contains([
					'tab_autocomplete'
				], name) 
			) {
				return ( vm.condition_type == 'base_attribute' && vm.name == 'search' ) || _.find( vm.types, { value: 'text' } );
			}
			
			if( _.contains([
					'tab_select'
				], name) 
			) {
				return _.find( vm.types, { value: 'select' } );
			}
			
			if( _.contains([
					'condition_between_values'
				], name) 
			) {
				if( 
					_.indexOf( [ 'attribute', 'attribute_group', 'option', 'filter_group', 'feature' ], vm.condition_type ) < 0
						&&
					! ( vm.condition_type == 'base_attribute' && _.contains(['tags'], vm.name) )
				) {
					return false;
				}
				
				return _.find( vm.types, { value: 'checkbox' } ) || _.find( vm.types, { value: 'select' } );
			}
			
			if( _.contains([
					'tab_autocomplete_content'
				], name) 
			) {
				return ( vm.condition_type == 'base_attribute' && vm.name == 'search' ) || _.indexOf( [ 'text' ], vm.type ) > -1;
			}
			
			if( _.contains([
					'tab_select_content'
				], name) 
			) {
				return _.indexOf( [ 'select' ], vm.type ) > -1;
			}
			
			if( _.contains([
					'tab_slider'
				], name) 
			) {
				return vm.canDisplay('slider_mode');
			}
			
			if( _.contains([
					'tab_slider_content'
				], name) 
			) {
				return ( vm.type == 'range' || ( vm.condition_type == 'base_attribute' && _.contains(['price','quantity'], vm.name) ) ) && _.indexOf( [ 'with_slider', 'only_slider' ], vm.slider_mode ) > -1;
			}
			
			if( _.contains(_.map([
					'show_image', 'image_size', 'show_price', 'show_manufacturer_name', 'show_model'
				], function(v){ return 'autocomplete_' + v; }), name) 
			) {
				return vm.condition_type == 'base_attribute' && _.contains(['search'], vm.name);
			}
			
			if( name == 'type' ) {
				return vm.types.length ? true : false;
			}
			
			if( name == 'slider_mode' ) {
				return _.find( vm.types, { value: 'range' } );
			}
			
			if( _.contains([
					'in_stock_text', 'out_of_stock_text'
				], name) 
			) {
				return vm.condition_type == 'base_attribute' && _.contains(['availability'], vm.name);
			}
			
			if( _.contains([
					'display'
				], name) 
			) {
				if( vm.condition_type == 'property' && _.contains(['quantity'], vm.name) ) {
					return false;
				}
				
				return vm.condition_type != 'base_attribute' || ! _.contains(['price', 'search', 'tags', 'availability'], vm.name);
			}
			
			if( _.contains([
					'button_go_to_top'
				], name) 
			) {
				return vm.condition_type == 'base_attribute' &&  _.contains(['category'], vm.name);
			}
			
			if( _.contains([
					'type', 'hide_input', 'show_count_badge', 'hide_inactive_values', 'display_list_of_items', 'layout', 'live_filter', 
					'calculate_count', 'hide_if_one_value', 'display_selected_values_first', 'button_select_deselect_all', 'max_height', 'max_items', 'values_sort_order', 'values_sort_order_type'
				], name) 
			) {
				if( vm.condition_type == 'property' && _.contains(['quantity'], vm.name) ) {
					return false;
				}
				
				return vm.condition_type != 'base_attribute' || ! _.contains(['price', 'search'], vm.name);
			}
			
			if( _.contains([
					'autocomplete_calculate_count', 'autocomplete_show_count_badge', 'autocomplete_show_clear_button'
				], name) 
			) {
				if( vm.condition_type == 'property' && _.contains(['quantity'], vm.name) ) {
					return false;
				}
				
				return vm.condition_type != 'base_attribute' || ! _.contains(['price'], vm.name);
			}
			
			if( _.contains([
					'show_search_button'
				], name) 
			) {
				return ( vm.condition_type == 'base_attribute' && _.contains(['search'], vm.name) ) || vm.type == 'text';
			}
			
			if( _.contains([
					'mode'
				], name) 
			) {
				return true;//vm.condition_type != 'base_attribute' || ! _.contains(['search'], vm.name);
			}
			
			if( _.contains([
					'show_currency', 'show_price_suggestions', 'max_suggestions'
				], name) 
			) {
				return vm.condition_type == 'base_attribute' && _.contains(['price'], vm.name);
			}
		},
		
		displayTab: function( e ) {
			var vm = this,
				tab = _.isString( e ) ? e : jQuery(e.target).attr('href').split('#')[1];

			vm.tab = tab;
		},
		
		changeHighlight: function( type, value ){
			var vm = this,
				cnt = jQuery(vm.$refs[type + '_cnt']).removeClass('ocme-item-highlight').addClass('ocme-item-highlight');
			
			if( typeof value != 'undefined' ) {
				if( ! _.isArray( value ) ) {
					value = [ value ];
				}
				
				_.forEach(value, function(v){
					cnt.find('input[value="' + v + '"]').parent().removeClass('ocme-btn-highlight').addClass('ocme-btn-highlight');
				});
			}
			
			setTimeout(function(){
				cnt.removeClass('ocme-item-highlight').find('.ocme-btn-highlight').removeClass('ocme-btn-highlight');
			}, 2000);
			
			vm.displayTab('general');
		},
		
		fieldChangedValue: function( key, value ) {
			var vm = this;
			
			/*setTimeout(function(){
				switch( true ) {
					case _.includes( vm.inheritNamespaces( 'type' ), key ) : {
						vm.checkType();
						
						break;
					}
					case _.includes( vm.inheritNamespaces( 'layout' ), key ) :
					case _.includes( vm.inheritNamespaces( 'setting.layout' ), key ) : {
						vm.checkLayout();
						
						break;
					}
				}
			}, 10);*/
			
			if( _.includes( vm.inheritNamespaces(), key.split('.').slice(0, -1).join('.') ) ) {
				vm.is_modified = true;
			}
		},
		
		checkMode: function(){
			var vm = this;
			
			ocme.eventHub.$emit( 'module.get', vm.fullName + '.setting.mode', function( v ){
				vm.can_show_collapsed = ( typeof v == 'undefined' || v === null ? vm.inheritValue('mode') : v ) == 'standard';
			});
		},
		
		checkDisplay: function(v){
			var vm = this;
			
			ocme.eventHub.$emit( 'module.get', vm.fullName + '.setting.display', function( v ){
				vm.can_show_image_size = _.includes(v, 'image') && ( ! vm.data || _.get(vm.data, 'with_image') == '1' );
				vm.can_show_color_size = _.includes(v, 'color') && ( ! vm.data || _.get(vm.data, 'with_color') == '1' );
			});
		},
		
		checkDisplayListOfItems: function(v,k){
			var vm = this;
			
			ocme.eventHub.$emit( 'module.get', vm.fullName + '.setting.display_list_of_items', function( v ){
				vm.can_show_limit_of_items = v == 'with_more_button';
			});
		},
		
		checkLayout: function(){
			var vm = this;
			
			ocme.eventHub.$emit( 'module.get', vm.fullName + '.setting.layout', function( v ){
				vm.can_show_layout_cols = ( typeof v == 'undefined' || v === null ? vm.inheritValue('layout') : v ) == 'grid';
			});
		},
		
		checkCalculateCount: function(){
			var vm = this;
			
			ocme.eventHub.$emit( 'module.get', vm.fullName + '.setting.calculate_count', function( v ){
				vm.calculate_count_is_enabled = ( typeof v == 'undefined' || v === null ? vm.inheritValue('calculate_count') : v ) == '1';
			});
			
			if( _.indexOf( vm.fields, vm.fullName + '.setting.values_sort_order' ) > -1 ) {
				ocme.eventHub.$emit( 'field:' + vm.fullName + '.setting.values_sort_order', {
					options: _.map( ocme.predefopts.values_sort_order( true ), function( v ){
						if( ! vm.calculate_count_is_enabled && v.value == 'number_of_products' ) {
							v.disabled = true;
						}
						
						return v;
					})
				});
			}
		},
		
		checkAutocompleteCalculateCount: function(){
			var vm = this;
			
			ocme.eventHub.$emit( 'module.get', vm.fullName + '.setting.autocomplete.calculate_count', function( v ){
				vm.autocomplete_calculate_count_is_enabled = ( typeof v == 'undefined' || v === null ? vm.inheritValue('autocomplete.calculate_count') : v ) == '1';
			});
		},
		
		checkSliderMarks: function(){
			var vm = this;
			
			ocme.eventHub.$emit( 'module.get', vm.fullName + '.setting.slider.marks', function( v ){
				vm.can_show_slider_marks_count = ( typeof v == 'undefined' || v === null ? vm.inheritValue('slider.marks') : v ) == '1';
			});
		},
		
		checkSliderMode: function(){
			var vm = this;
			
			ocme.eventHub.$emit( 'module.get', vm.fullName + '.setting.slider_mode', function( v ){
				vm.slider_mode = typeof v == 'undefined' || v === null ? vm.inheritValue('slider_mode') : v;
			});
		},
		
		checkType: function() {
			var vm = this;
			
			vm.type = vm.inheritValue( vm.name + '.type', undefined, vm.namespace ) || vm.inheritValue( 'type', undefined, vm.namespace );
			
			vm.can_show_button_go_to_top = _.includes( [ 'tree' ], vm.type );
			
			vm.can_show_display = _.includes( [ 'checkbox', 'radio', 'select', 'tree' ], vm.type );
			
			vm.can_show_button_select_deselect_all = _.includes( [ 'checkbox' ], vm.type );
			
			vm.can_hide_input = 
			vm.can_show_display_list_of_items = 
			vm.can_show_layout = _.includes( [ 'checkbox', 'radio' ], vm.type );
		
			vm.can_show_slider_marks = ! ( vm.condition_type == 'option' && _.contains( [ 'date', 'datetime', 'time' ], _.get(vm.data, 'type') ) ) && vm.type == 'range';
		
			vm.can_show_mode = true;//_.includes( [ 'checkbox', 'radio', 'tree' ], vm.type ) || ( vm.condition_type == 'base_attribute' && _.contains(['price','search'], vm.name) );
		
			vm.can_show_sort_order =
			vm.can_hide_inactive_values =
			vm.can_show_count_badge = _.includes( [ 'checkbox', 'radio', 'select', 'tree' ], vm.type );
		
			vm.can_show_condition_between_values = _.includes( [ 'checkbox', 'select' ], vm.type );
			
			vm.can_show_max_height = 
			vm.can_show_live_filter =
			vm.can_show_max_items = 
			vm.can_show_calculate_count =
			vm.can_show_display_selected_values_first = 
			vm.can_show_hide_if_one_value = _.includes( [ 'checkbox', 'radio', 'select' ], vm.type );
		
			vm.can_show_slider_mode = _.includes( [ 'range' ], vm.type );
		
			/*vm.can_show_max_suggestions =
			vm.can_show_price_suggestions = _.includes( [ 'with_slider', 'without_slider' ], vm.type );*/
		}
		
	}
	
});