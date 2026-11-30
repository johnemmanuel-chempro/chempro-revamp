/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerHelper('condition-loading', function($){
	return {
		template: function( vif ) {
			return '<div class="panel panel-default panel-loading" v-for="i in [0,1]" v-if="' + vif + '">' +
				'<div class="panel-heading">' +
					'<div class="panel-heading-title pull-left">###################</div>' +
					'<div class="clearfix"></div>' +
				'</div>' +
				'<div class="panel-body form-horizontal p-0">' +
					'<div class="form-group m-0 pt-8 pb-8" v-for="width in [250,350,150]">' +
						'<label class="col-lg-2 control-label"><span>######</span></label>' +
						'<div class="col-lg-10">' +
							'<div class="pull-left" :style="\'width:\' + width + \'px\'"><input type="text" class="form-control"></div>' +
						'</div>' +
					'</div>' +
				'</div>' +
			'</div>';
		}
	};
});

Vue.component('ocme-conditions', {
	
	template: '<div>' +
		'<div class="pull-left">' +
			'<button class="btn btn-sm btn-primary pull-left mt-10 mr-5" type="button" v-show="! adding && ltab != \'global\'" v-on:click="adding = true"><i class="fa fa-plus-circle"></i> {{ labelOfAddButton }}</button>' +
			'<button class="btn btn-sm btn-primary pull-left mt-10 mr-5" type="button" v-show="adding && ltab != \'global\'" v-on:click="adding = false"><i class="fa fa-chevron-left"></i> ' + ocme.trans('text_back') + '</button>' +
			'<button class="btn btn-sm btn-primary pull-left mt-10" type="button" v-show="adding && ltab != \'global\' && ( queue_to_add.length || queue_to_remove.length )" v-on:click="save()"><i class="fa fa-save"></i> ' + ocme.trans('text_save_and_close') + '</button>' +
		'</div>' +
		'<ul class="nav nav-tabs tabs-top">' +
			'<li :class="{ active: ltab == type + \'s\' }">' +
				'<a :href="\'#\' + type + \'s\'" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_items') +
				'</a>' +
			'</li>' +
			'<li v-if="module_value_groups" :class="{ active: ltab == type + \'_groups\' }">' +
				'<a :href="\'#\' + type + \'_groups\'" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_groups') +
				'</a>' +
			'</li>' +
			'<li :class="{ active: ltab == \'global\' }">' +
				'<a href="#global" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_global') +
				'</a>' +
			'</li>' +
		'</ul>' +
		'<div class="pull-right pt-8 pr-20">' +
			'<ocme-autocomplete' +
				' v-show="! adding && ltab == type + \'s\'"' +
				' v-model="query.value"' +
				' :data="autocomplete_module_values"' +
				' class="width-300"' +
				' input-class="input-sm"' +
				' slot-append-class="input-group-btn"' +
				' :placeholder="trans(\'text_search_\' + type + \'s\')"' +
				' :min-matching-chars="1"' +
				' :serializer="item => item.name"' +
				' :displaySerializer="item => item.name + ( item[type + \'_group\'] ? \'<small>\' + item[type + \'_group\'].name + \'</small>\' : \'\' )"' +
				' @change="autocomplete(\'module_values\')"' +
				' @before="beforeAutocomplete(\'module_values\')"' +
				' @hit="moduleSearch(\'values\')"' +
				' @keyup.enter="moduleSearch(\'values\')"' +
			'>' +
				'<template slot="append">' +
					'<button v-on:click="moduleSearch(\'values\')" type="button" class="btn btn-default btn-sm" :disabled="busy_autocomplete == \'module_values\'"><i :class="{ fa: true, \'fa-search\': busy_autocomplete != \'module_values\', \'fa-spin fa-spinner\': busy_autocomplete == \'module_values\' }"></i></button>' +
					'<button type="button" class="btn btn-default btn-sm" :disabled="busy_autocomplete == \'module_values\'" v-on:click="query.value = \'\'; moduleSearch(\'values\')" v-show="applied_criteria.value"><i class="fa fa-remove"></i></button>' +
				'</template>' +
			'</ocme-autocomplete>' +
			'<ocme-autocomplete' +
				' v-if="module_value_groups"' +
				' v-show="! adding && ltab == type + \'_groups\'"' +
				' v-model="query.value_group"' +
				' :data="autocomplete_module_value_groups"' +
				' class="width-300"' +
				' input-class="input-sm"' +
				' slot-append-class="input-group-btn"' +
				' placeholder="' + ocme.trans('text_search_groups') + '"' +
				' :min-matching-chars="1"' +
				' :serializer="item => item.name"' +
				' :displaySerializer="item => item.name"' +
				' @change="autocomplete(\'module_value_groups\')"' +
				' @before="beforeAutocomplete(\'module_value_groups\')"' +
				' @hit="moduleSearch(\'value_groups\')"' +
				' @keyup.enter="moduleSearch(\'value_groups\')"' +
			'>' +
				'<template slot="append">' +
					'<button v-on:click="moduleSearch(\'value_groups\')" type="button" class="btn btn-default btn-sm" :disabled="busy_autocomplete == \'module_value_groups\'"><i :class="{ fa: true, \'fa-search\': busy_autocomplete != \'module_value_groups\', \'fa-spin fa-spinner\': busy_autocomplete == \'module_value_groups\' }"></i></button>' +
					'<button type="button" class="btn btn-default btn-sm" :disabled="busy_autocomplete == \'module_value_groups\'" v-on:click="query.value_group = \'\'; moduleSearch(\'value_groups\')" v-show="applied_criteria.value_group"><i class="fa fa-remove"></i></button>' +
				'</template>' +
			'</ocme-autocomplete>' +
		'</div>' +
		'<div class="clearfix"></div>' +
		'<div class="tab-content">' +
			'<div :class="{ \'tab-pane\': true, active: ltab == type + \'s\'}">' +
				'<div v-show="!adding" ref="cnt_module_values">' +
					ocmeFramework.helper('condition-loading').template( '!module_values.loaded' ) +
					'<ocme-condition ' + 
						':busy="busy" ' +
						'@remove="remove(\'module_value\', module_value)" ' +
						':condition_type="type" ' +
						':name="module_value[type][type + \'_id\']" ' +
						':languages="languages" ' +
						':config="config" ' +
						':namespace="namespace + \'.\' + type + \'s.items\'" ' +
						':inherit_namespaces="[namespace + \'.\' + type + \'s.groups.\' + module_value[type][type + \'_group_id\'] + \'.setting\', namespace + \'.\' + type + \'s.groups.\' + module_value[type][type + \'_group_id\'],namespace + \'.\' + type + \'s.global\',namespace + \'.global\',\'global.conditions\']" ' +
						':title="module_value[type].name + ( module_value_groups ? \' [\' + module_value[type][type + \'_group\'].name + \']\' : \'\' )" ' +
						':data="module_value[type]" ' +
						'v-for="module_value in module_values.data"' +
					'></ocme-condition>' +
					'<ocme-pagination' +
						' v-if="module_values.last_page > 1"' +
						' v-show="module_values.data.length || module_values.pagination"' +
						' :show_loading_page="true"' +
						' :busy="busy"' +
						' :event="\'module_\' + type + \'s.pagination\'"' +
						' :last_page="module_values.last_page"' +
						' :current_page="module_values.current_page"' +
					'></ocme-pagination>' +
					'<center v-if="module_values.loaded && ! module_values.total">' + ocme.trans('text_list_is_empty') + '</center>' +
				'</div>' +
				'<table class="table table-hover" v-show="adding">' +
					'<thead>' +
						'<tr>' +
							'<th>' + ocme.trans('text_name') + '</th>' +
							'<th v-if="module_value_groups">' + ocme.trans('text_group') + '</th>' +
							'<th width="90"></th>' +
						'</tr>' +
						'<tr>' +
							'<td class="fw-normal"><input type="text" class="form-control" v-model="query.value_name" v-on:keydown.enter.prevent="$event.preventDefault()" v-on:keyup="search($event)" /></td>' +
							'<td v-if="module_value_groups" class="fw-normal"><input type="text" class="form-control" v-model="query.value_group_name" v-on:keydown.enter.prevent="$event.preventDefault()" v-on:keyup="search($event)" /></td>' +
							'<td class="text-center v-middle">' +
								'<button class="btn btn-xs btn-danger mr-3" type="button" v-show="anySearchCriteria()" v-on:click="clearSearchCriteria(\'values\')"><i class="fa fa-remove"></i></button>' +
								'<button class="btn btn-xs btn-primary" type="button" v-on:click="search()"><i class="fa fa-filter"></i></button>' +
							'</td>' +
						'</tr>' +
					'</thead>' +
					'<tbody>' +
						'<tr v-for="value in values.data">' +
							'<td v-html="value.name"></td>' +
							'<td v-if="module_value_groups" v-html="value[type + \'_group\'].name"></td>' +
							'<td class="text-center">' +
								'<button v-show="canAdd(\'value\', value)" class="btn btn-xs btn-primary" type="button" v-on:click="add(\'value\', value)"><i class="fa fa-plus-circle"></i> ' + ocme.trans('text_add') + '</button>' +
								'<button v-show="canRemove(\'value\', value)" class="btn btn-xs btn-danger" type="button" v-on:click="remove(\'value\', value)"><i class="fa fa-minus-circle"></i> ' + ocme.trans('text_remove') + '</button>' +
							'</td>' +
						'</tr>' +
						'<tr v-if="! values.total && values.loaded && ! busy">' +
							'<td :colspan="module_value_groups?3:2" class="text-center">' +
								'<span v-if="anySearchCriteria()">' + 
									ocme.trans('text_there_is_no_results') + 
									'<br /><br />' +
									'<button class="btn btn-xs btn-normal" v-on:click="clearSearchCriteria(\'values\')" type="button">' + ocme.trans('text_clear_search_criteria') + '</button>' +
								'</span>' +
								'<span v-else>' + ocme.trans('text_list_is_empty') + '</span>' +
							'</td>' +
						'</tr>' +
					'</tbody>' +
					'<tfoot v-if="values.last_page > 1">' +
						'<tr>' +
							'<td colspan="2">' +
								'<ocme-pagination' +
									' v-if="values.last_page > 1"' +
									' :show_loading_page="true"' +
									' :busy="busy"' +
									' :event="type + \'s.pagination\'"' +
									' :last_page="values.last_page"' +
									' :current_page="values.current_page"' +
								'></ocme-pagination>' +
							'</td>' +
						'</tr>' +
					'</tfoot>' +
				'</table>' +
			'</div>' +
			'<div v-if="module_value_groups" :class="{ \'tab-pane\': true, active: ltab == type + \'_groups\'}">' +
				'<div v-show="!adding" ref="cnt_module_value_groups">' +
					ocmeFramework.helper('condition-loading').template('!module_value_groups.loaded') +
					'<ocme-condition ' + 
						':busy="busy" ' +
						'@remove="remove(\'module_value_group\', module_value_group)" ' +
						':condition_type="type + \'_group\'" ' +
						':name="module_value_group[type + \'_group\'][type + \'_group_id\']" ' +
						':languages="languages" ' +
						':config="config" ' +
						':namespace="namespace + \'.\' + type + \'s.groups\'" ' +
						':inherit_namespaces="[namespace + \'.\' + type + \'s.global\',namespace + \'.global\',\'global.conditions\']" ' +
						':title="module_value_group[type + \'_group\'].name" ' +
						':data="module_value_group[type + \'_group\']" ' +
						'v-for="module_value_group in module_value_groups.data"' +
					'></ocme-condition>' +
					'<ocme-pagination' +
						' v-if="module_value_groups.last_page > 1"' +
						' v-show="module_value_groups.data.length"' +
						' :show_loading_page="true"' +
						' :busy="busy"' +
						' :event="\'module_\' + type + \'_groups.pagination\'"' +
						' :last_page="module_value_groups.last_page"' +
						' :current_page="module_value_groups.current_page"' +
					'></ocme-pagination>' +
					'<center v-if="module_value_groups.loaded && ! module_value_groups.total">' + ocme.trans('text_list_is_empty') + '</center>' +
				'</div>' +
				'<table class="table table-hover" v-show="adding">' +
					'<thead>' +
						'<tr>' +
							'<th>' + ocme.trans('text_name') + '</th>' +
							'<th width="90"></th>' +
						'</tr>' +
						'<tr>' +
							'<td class="fw-normal"><input type="text" class="form-control" v-model="query.value_group_name" v-on:keydown.enter.prevent="$event.preventDefault()" v-on:keyup="search($event)" /></td>' +
							'<td class="text-center v-middle">' +
								'<button class="btn btn-xs btn-danger mr-3" type="button" v-show="anySearchCriteria()" v-on:click="clearSearchCriteria(\'value_groups\')"><i class="fa fa-remove"></i></button>' +
								'<button class="btn btn-xs btn-primary" type="button" v-on:click="search()"><i class="fa fa-filter"></i></button>' +
							'</td>' +
						'</tr>' +
					'</thead>' +
					'<tbody>' +
						'<tr v-for="value_group in value_groups.data">' +
							'<td>{{ value_group.name }}</td>' +
							'<td class="text-center">' +
								'<button v-show="canAdd(\'value_group\', value_group)" class="btn btn-xs btn-primary" type="button" v-on:click="add(\'value_group\', value_group)"><i class="fa fa-plus-circle"></i> ' + ocme.trans('text_add') + '</button>' +
								'<button v-show="canRemove(\'value_group\', value_group)" class="btn btn-xs btn-danger" type="button" v-on:click="remove(\'value_group\', value_group)"><i class="fa fa-minus-circle"></i> ' + ocme.trans('text_remove') + '</button>' +
							'</td>' +
						'</tr>' +
						'<tr v-if="! value_groups.total && value_groups.loaded && ! busy">' +
							'<td colspan="3" class="text-center">' +
								'<span v-if="anySearchCriteria()">' + 
									ocme.trans('text_there_is_no_results') + 
									'<br /><br />' +
									'<button class="btn btn-xs btn-normal" v-on:click="clearSearchCriteria(\'value_groups\')" type="button">' + ocme.trans('text_clear_search_criteria') + '</button>' +
								'</span>' +
								'<span v-else>' + ocme.trans('text_list_is_empty') + '</span>' +
							'</td>' +
						'</tr>' +
					'</tbody>' +
					'<tfoot v-if="value_groups.last_page > 1">' +
						'<tr>' +
							'<td colspan="2">' +
								'<ocme-pagination' +
									' v-if="value_groups.last_page > 1"' +
									' :show_loading_page="true"' +
									' :busy="busy"' +
									' :event="type + \'_groups.pagination\'"' +
									' :last_page="value_groups.last_page"' +
									' :current_page="value_groups.current_page"' +
								'></ocme-pagination>' +
							'</td>' +
						'</tr>' +
					'</tfoot>' +
				'</table>' +
			'</div>' +
			'<div :class="{ \'tab-pane\': true, active: ltab == \'global\'}">' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_status') + '</label>' +
					'<div class="col-lg-10">' +
						'<ocme-btn-group :namespace="namespace + \'.\' + type + \'s.global\'" name="status"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_mode') + '</label>' +
					'<div class="col-lg-10">' +
						'<ocme-btn-group name="mode" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_type') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group :namespace="namespace + \'.\' + type + \'s.global\'" name="type"></ocme-btn-group>' +
					'</div>' +
				'</div>' +  
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_slider_mode') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="slider_mode" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_option_available_only_for_range_type') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group" v-if="type==\'attribute\'">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_display_in_groups') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group :namespace="namespace + \'.\' + type + \'s.global\'" name="display_in_groups"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_display_in_groups_help') + '</div>' +
					'</div>' +
				'</div>' +
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_collapsed') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="collapsed" type="checkbox" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_option_available_only_for_standard_mode') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_hide_input') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="hide_input" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_calculate_count') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="calculate_count" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_calculate_count_help') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_show_count_badge') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group v-show="calculate_count_is_enabled" name="show_count_badge" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div v-show="!calculate_count_is_enabled" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_available_only_if_calculate_count_is_enabled') + '</div></div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_hide_inactive_values') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group v-show="calculate_count_is_enabled" name="hide_inactive_values" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info" v-show="calculate_count_is_enabled">' + ocme.trans('text_hide_inactive_values_help') + '</div>' +
						'<div v-show="!calculate_count_is_enabled" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_available_only_if_calculate_count_is_enabled') + '</div></div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_hide_if_one_value') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="hide_if_one_value" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="col-lg-2 control-label fs-13">' + ocme.trans('text_display_selected_values_first') + '</label>' +
					'<div class="col-lg-10">' +
						'<ocme-btn-group name="display_selected_values_first" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_display_selected_values_first_help') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_show_header') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="show_header" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_display') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="display" type="checkbox" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_display_list_of_items') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="display_list_of_items" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
							
						'<div class="form-group m-0 pt-8 pb-10" v-show="can_show_limit_of_items">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_limit_of_items') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<div class="width-150">' +
									'<ocme-input input_class="form-control" :namespace="namespace + \'.\' + type + \'s.global\'" name="limit_of_items" :inherit_namespaces="[namespace + \'.global\',\'global.conditions.setting\']" :step="1" :min="1" type="number" />' +
								'</div>' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2 fs-13 pt-5">' + ocme.trans('text_button_select_deselect_all') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="button_select_deselect_all" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2 pt-8">' + ocme.trans('text_max_height') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="input-group width-150">' +
							'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.\' + type + \'s.global\'" :inherit_namespaces="[namespace + \'.global\',\'global.conditions.setting\']" name="max_height" :step="10" :min="10" />' +
							'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
						'</div>' +
					'</div>' +
				'</div>' +
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2 pt-8">' + ocme.trans('text_max_items') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="width-150">' +
							'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.\' + type + \'s.global\'" :inherit_namespaces="[namespace + \'.global\',\'global.conditions.setting\']" name="max_items" :step="1" :min="1" />' +
						'</div>' +
					'</div>' +
				'</div>' +
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_layout') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="layout" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div v-show="can_show_layout_cols" class="pl-10 pr-10 pb-20">' +
							'<hr class="mt-10 mb-10" />' +

							'<ocme-sizes ' +
								':config="config" ' +
								':inherit_namespaces="[namespace + \'.global\',\'global.conditions.setting\']" ' +
								'name="layout_cols" ' +
								':namespace="namespace + \'.\' + type + \'s.global\'" ' +
							'>' +
								'<template v-slot:tab="slotProps">' +
									'<div class="pb-20">' +
										'<ocme-slider ' +
											':namespace="namespace + \'.\' + type + \'s.global.layout_cols\'" ' +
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
						'</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_live_filter') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="live_filter" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group" v-if="type == \'option\'">' +
					'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_only_available') + '</span></label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="only_available" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_only_available_options_help') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_values_sort_order') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="values_sort_order" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group> ' +
						'<ocme-btn-group name="values_sort_order_type" type="radio" :namespace="namespace + \'.\' + type + \'s.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_values_sort_order_help') + '</div>' +
					'</div>' +
				'</div>' + 
			'</div>' +
		'</div>' +
	'</div>',

	props: {
		
		type: String,
		
		namespace: String,
		
		url_autocomplete: String,
		
		busy: [ String, Boolean ],
		
		languages: Array,
		
		module: Object,
		
		config: Object,
		
		module_values: Object,
		
		module_value_groups: {
			type: Object,
			default: null
		},
		
		tab: String,
		
		values: Object,
		
		value_groups: {
			type: Object,
			default: null
		},
		
		editable: Boolean,
		
		validateModifyPermission: Function
		
	},

	data: function(){
		return {
			
			ltab: '',
			page: 1,
			
			busy_autocomplete: false,
			lbusy: [],
			
			autocomplete_module_values: [],
			autocomplete_module_value_groups: [],
			
			adding: false,
			latest: false,
			min_per_page: null,
			
			value_name: '',
			value_group_name: '',
			
			query: {
				value_name: '',
				value_group_name: '',
				
				value: '',
				value_group: ''
			},
			
			search_criteria: {
				values: [ 'value_name', 'value_group_name' ],
				value_groups: [ 'value_group_name' ],
				module_values: {
					q: 'value'
				},
				module_value_groups: {
					q: 'value_group'
				}
			},
			
			applied_criteria: {},
			
			queue_to_add: [],
			queue_to_remove: [],
			
			can_show_limit_of_items: false,
			can_show_layout_cols: false,
			calculate_count_is_enabled: false
			
		};
	},
	
	computed: {
		
		ocme: function(){
			return ocme;
		},
		
		labelOfAddButton: function(){
			var vm = this;
			
			if( vm.ltab == vm.type + '_groups' ) {
				return ocme.trans('text_add_new_group');
			}
			
			return ocme.trans('text_add_new_' + vm.type);
		}
	
	},
	
	watch: {
		
		adding: function(){
			var vm = this,
				key = vm.typeToKey( vm.ltab );
			
			if( vm.adding ) {
				if( ! vm[key].loaded ) {
					vm.load( vm.ltab );
				}
			} else {
				vm.queue_to_add = [];
				vm.queue_to_remove = [];
			}
		},
		
		module: function(){
			var vm = this;
			
			vm.resetSearchCriteria();
			vm.adding = false;
		},
		
		ltab: function( tab, old ){
			var vm = this;
			
			if( ! _.includes( [ vm.type + 's', vm.type + '_groups', 'global' ], tab ) ) {
				vm.ltab = tab = old;
			}
		}
		
	},
	
	created: function(){
		var vm = this;
		
		vm.resetSearchCriteria();
	},
	
	mounted: function(){
		var vm = this;
		
		ocme.eventHub.$on('module.tab', function(v){
			vm.checkTab(v);
		});
		
		ocme.eventHub.$on('module.initialized', function(v){
			if( v ) {
				vm.checkTab();
			}
		});
		
		ocme.eventHub.$on(vm.type + 's.pagination', function( page ){
			vm.load( vm.type + 's', {
				page: page,
				pagination: true
			});
		});
		
		ocme.eventHub.$on(vm.type + '_groups.pagination', function( page ){
			vm.load( vm.type + '_groups', {
				page: page,
				pagination: true
			});
		});
		
		ocme.eventHub.$on('module_' + vm.type + 's.pagination', function( page ){
			vm.loadModule(vm.type + 's', {
				page: page,
				pagination: true
			});
		});
		
		ocme.eventHub.$on('module_' + vm.type + '_groups.pagination', function( page ){
			vm.loadModule( vm.type + '_groups', {
				page: page,
				pagination: true
			});
		});
		
		/**
		 * Type
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.' + vm.type + 's.global.type', {
			inherit_namespaces: [vm.namespace + '.global', 'global.conditions'],
			allowed_no_value: false,
			value: [ null ],
			options: [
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
				},
				{
					value: 'text',
					label: ocme.trans('text_text')
				}
			]
		});
		
		/**
		 * Slider mode
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.' + vm.type + 's.global.slider_mode', {
			inherit_namespaces: [ vm.namespace + '.global', 'global.conditions' ],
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
		
		/**
		 * Status
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.' + vm.type + 's.global.status', {
			//inherit_namespaces: [vm.namespace + '.global', 'global.conditions'],
			allowed_no_value: false,
			value: [ '0' ],
			options: ocme.predefopts.status()
		});
		
		/**
		 * Collapsed
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.' + vm.type + 's.global.collapsed', {
			inherit_namespaces: [vm.namespace + '.global', 'global.conditions.setting'],
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			text_no_value: ocme.trans('text_inherit'),
			value_no_value: null,
			options: _.concat({
				value: '0',
				label: ocme.trans('text_disabled'),
				single: true
			},{
				value: 'x',
				label: ocme.trans('text_disabled'),
				single: true
			}, ocme.predefopts.collapsed()),
			value: [ null ]
		});
		
		if( vm.type == 'attribute' ) {
			ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.' + vm.type + 's.global.display_in_groups', {
				inherit_namespaces: [vm.namespace + '.global', 'global.conditions.setting'],
				value: [ null ],
				options: ocme.predefopts.yes_no( true )
			});
		}
		
		_.forEach(['hide_input', 'calculate_count', 'show_count_badge', 'hide_inactive_values', 'show_header', 'button_select_deselect_all', 'live_filter', 'only_available', 'hide_if_one_value', 'display_selected_values_first'], function(v){
			ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.' + vm.type + 's.global.' + v, {
				inherit_namespaces: [vm.namespace + '.global', 'global.conditions.setting'],
				value: [ null ],
				options: ocme.predefopts.yes_no( true )
			});
		});
		
		/**
		 * Display
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.' + vm.type + 's.global.display', {
			inherit_namespaces: [vm.namespace + '.global', 'global.conditions.setting'],
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			text_no_value: ocme.trans('text_inherit'),
			value_no_value: null,
			options: ocme.predefopts.display(),
			value: [ null ]
		});
		
		_.forEach(['mode', 'display_list_of_items', 'layout', 'values_sort_order', 'values_sort_order_type'], function(v){
			ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.' + vm.type + 's.global.' + v, {
				inherit_namespaces: [vm.namespace + '.global', 'global.conditions.setting'],
				value: [ null ],
				options: ocme.predefopts[v]( true )
			});
		});
		
		ocme.eventHub.$on('fieldChangedValue', vm.fieldChangedValue);
		
		_.forEach(vm.inheritNamespaces(), function(name){
			_.forEach(['setValue', 'changedValue'], function(event){
				if( event == 'setValue' || ! /^global\./.test( name ) ) {
					ocme.eventHub.$on(event + ':' + name + 'display_list_of_items', vm.checkDisplayListOfItems);
					ocme.eventHub.$on(event + ':' + name + 'layout', vm.checkLayout);
					ocme.eventHub.$on(event + ':' + name + 'calculate_count', vm.checkCalculateCount);
				}
			});
		});
	},

	beforeDestroy: function(){
		var vm = this;

		ocme.eventHub.$off('fieldChangedValue', vm.fieldChangedValue);
		
		_.forEach(vm.inheritNamespaces(), function(name){
			_.forEach(['setValue', 'changedValue'], function(event){
				if( event == 'setValue' || ! /^global\./.test( name ) ) {
					ocme.eventHub.$off(event + ':' + name + 'display_list_of_items', vm.checkDisplayListOfItems);
					ocme.eventHub.$off(event + ':' + name + 'layout', vm.checkLayout);
					ocme.eventHub.$off(event + ':' + name + 'calculate_count', vm.checkCalculateCount);
				}
			});
		});
	},
	
	methods: {
		
		checkTab: function(v){
			var vm = this,
				tab = v||vm.tab;
			
			if( _.startsWith(tab, 'conditions.' + vm.type + 's' ) ) {				
				vm.displayTab( tab.replace('conditions.' + vm.type + 's', '').split('.')[1]||vm.type + 's', false );
			}
		},
		
		inheritNamespaces: function( name ){
			var vm = this;
			
			return _.map([
				vm.namespace + '.' + vm.type + 's.global',
				vm.namespace + '.global',
				'global.conditions.setting'
			], function(v){
				return v + '.' + (name||'');
			});
		},
		
		fieldChangedValue: function(key, value){
			var vm = this;
			
			if( ! _.startsWith( key, vm.namespace + '.' + vm.type + 's.' ) ) return;
			
			var parts = key.replace(vm.namespace + '.' + vm.type + 's.', '').split('.'),
				type = parts.shift(),
				id = parts.shift(),
				name = parts.shift(),
				t = type == 'items' ? vm.type : vm.type + '_group',
				k = vm.typeToKey( t ),
				index = ! vm['module_' + k + 's'] ? -1 : _.findIndex( vm['module_' + k + 's'].data, function(v){
					return v[t][t + '_id'] == id;
				}),
				keys = parts;

			if( typeof name == 'undefined' || index < 0 ) {
				return;
			}
			
			// if the key doesn't exists in the [main object], it should be updated in [main object].setting
			if( typeof vm['module_' + k + 's'].data[index][name] == 'undefined' ) {
				keys.unshift( 'setting' );
			}

			keys.unshift( name );

			_.set(vm['module_' + k + 's'].data, index + '.' + keys.join('.'), value);
		},
		
		checkDisplayListOfItems: function(){
			var vm = this;
			
			vm.can_show_limit_of_items = vm.inheritValue('display_list_of_items') == 'with_more_button';
		},
		
		checkLayout: function() {
			var vm = this;
			
			vm.can_show_layout_cols = vm.inheritValue('layout') == 'grid';
		},
		
		checkCalculateCount: function(){
			var vm = this;
			
			vm.calculate_count_is_enabled = vm.inheritValue('calculate_count') == '1';
		},
		
		inheritValue: function( name ){
			var vm = this,
				keys = vm.inheritNamespaces( name ),
				value, i;

			for( i = 0; i < keys.length; i++ ) {
				var key = keys[i];

				ocme.eventHub.$emit( 'module.get', key, function( v ){
					value = v;
				});

				if( typeof value != 'undefined' && value !== null ) {
					break;
				}
			}

			return value;
		},
		
		resetSearchCriteria: function(){
			var vm = this;
			
			_.forEach(vm.search_criteria, function(v, k){
				_.forEach(v, function(v){
					vm.query[v] = '';
					vm.applied_criteria[v] = '';
				});
			});
		},
		
		beforeAutocomplete: function( key ){
			var vm = this;
			
			vm.busy_autocomplete = key;
		},
		
		autocomplete: _.debounce(function( key ){
			var vm = this;
			
			Vue.http.get(vm.url_autocomplete + '&type=' + vm.keyToType( key ) + '&q=' + vm.query[vm.search_criteria[key].q]).then(function( response ){
				vm.busy_autocomplete = false;
				
				vm['autocomplete_' + key] = response.body.data;
			});
		}, 250),
		
		displayTab: function( e, emit ) {
			var vm = this,
				tab = _.isString( e ) ? e : jQuery(e.target).attr('href').split('#')[1],
				key = vm.typeToKey( tab );
			
			if( vm.adding ) {
				vm.adding = false;
			}

			vm.ltab = tab;
			
			if( typeof vm['module_' + key] != 'undefined' && ! vm['module_' + key].loaded ) {
				vm.loadModule( tab );
			}
			
			if( emit !== false ) {
				ocme.eventHub.$emit('module.displayTab', 'conditions.' + vm.type + 's.' + tab);
			}
		},
		
		canAdd: function( type, o ){
			var vm = this;
			
			if( vm.isInQueue(type, o, 'remove') ) {
				return true;
			}
			
			return ( ! o.exists_in_module && ! vm.isInQueue(type, o, 'add') );
		},
		
		canRemove: function( type, o ){
			var vm = this;
			
			if( vm.isInQueue(type, o, 'remove') ) {
				return false;
			}
			
			return o.exists_in_module || vm.isInQueue(type, o, 'add');
		},
		
		save: function( params, callback ){
			var vm = this,
				key = vm.typeToKey( vm.ltab );
			
			if( vm.queue_to_add.length || vm.queue_to_remove.length ) {
				ocme.eventHub.$emit('module.save', 'save_conditions', {
					module_id: vm.module.module_id,
					conditions_to_add: JSON.stringify( _.map( vm.queue_to_add, function(v){
						return {
							condition_type: v.type,
							record_id: v.o[v.type+'_id'],
							status: 1 // default enabled
						};
					})),
					conditions_to_remove: JSON.stringify( _.map( vm.queue_to_remove, function(v){
						return {
							id: v.id
						};
					}))
				}, function( response ){
					if( vm.queue_to_add.length ) {
						vm.latest = true;
						vm.min_per_page = vm.queue_to_add.length;
					}
					
					if( vm.queue_to_remove.length ) {
						_.forEach(vm.queue_to_remove, function(o){
							if( o.type == vm.type + '_group' ) {
								var item = _.find(vm.module_value_groups.data, { id: o.id });
								
								if( typeof item != 'undefined' ) {
									_.set(vm.module.setting, 'conditions.' + vm.type + 's.groups.' + item[vm.type + '_group'][vm.type + '_group_id'], {});
								}
							}
						});
					}
					
					if( typeof callback == 'function' ) {
						callback();
					}
					
					vm.loadModule( vm.ltab, params, function(){
						if( vm.queue_to_add.length ) {
							ocme.eventHub.$emit('module.listenQueue', true);
							
							setTimeout(function(){
								ocme.eventHub.$emit('module.listenQueue', false);
								ocme.eventHub.$emit('module.saveModule');
							}, 450);
						}
						
						vm.adding = false;

						vm[key].loaded = false;
						vm[key].data = [];
					});
				});
			}
		},
		
		add: function( key, o ){
			var vm = this,
				type = vm.keyToType( key );
			
			if( ! vm.validateModifyPermission() ) {
				return;
			}
			
			if( vm.isInQueue(key, o, 'remove') ) {
				vm.queue_to_remove = _.reject(vm.queue_to_remove, function( item ){
					if( item.type == key && item.id == o.exists_in_module ) {
						return true;
					}

					return false;
				});
				
				return;
			}
			
			vm.queue_to_add.push({
				type: type,
				o: o
			});
		},
		
		remove: function( key, o ){
			var vm = this,
				type = vm.keyToType( key );
			
			if( ! vm.validateModifyPermission() ) {
				return;
			}
			
			switch( key ) {
				case 'value' : 
				case 'value_group' : {
					if( o.exists_in_module ) {
						vm.queue_to_remove.push({
							type: type,
							id: o.exists_in_module
						});
					} else {
						vm.queue_to_add = _.reject(vm.queue_to_add, function( item ){
							if( item.type == type && item.o[type + '_id'] == o[type + '_id'] ) {
								return true;
							}

							return false;
						});
					}
			
					break;
				}
				case 'module_value' :
				case 'module_value_group' : {
					vm.queue_to_remove.push({
						type: type.replace(/^module_/, ''),
						id: o.id
					});
					
					vm.save({
						page: vm.page
					}, function(){
						vm.queue_to_add = [];
						vm.queue_to_remove = [];
					});
					
					break;
				}
			}
		},
		
		isInQueue: function( key, o, queue ){
			var vm = this,
				type = vm.keyToType( key ),
				i, item;
			
			if( queue == 'add' ) {
				for( i = 0; i < vm.queue_to_add.length; i++ ) {
					item = vm.queue_to_add[i];

					if( item.type == type && item.o[type + '_id'] == o[type + '_id'] ) {
						return true;
					}
				}
			}
		
			if( queue == 'remove' ) {
				for( i = 0; i < vm.queue_to_remove.length; i++ ) {
					item = vm.queue_to_remove[i];

					if( item.type == type && item.id == o.exists_in_module ) {
						return true;
					}
				}
			}
			
			return false;
		},
		
		moduleSearch: function( key ) {
			var vm = this,
				k = vm.search_criteria['module_' + key].q;
			
			if( vm.applied_criteria[k] == vm.query[k] ) return;
			
			vm.applied_criteria[k] = vm.query[k];
			
			vm.loadModule( vm.keyToType( key ) );
		},
		
		typeToKey: function( type ) {
			var vm = this;
			
			return type.replace( vm.type, 'value' );
		},
		
		keyToType: function( key ){
			var vm = this;
			
			return key.replace( 'value', vm.type );
		},
		
		search: function( e ){
			var vm = this;
			
			if( typeof e == 'undefined' || e.keyCode == 13 ) {
				vm.load( vm.ltab );
			}
		},
		
		clearSearchCriteria: function( key ){
			var vm = this;
			
			_.forEach(vm.search_criteria[key], function(v){
				vm.query[v] = '';
			});
			
			vm.search();
		},
		
		anySearchCriteria: function(){
			var vm = this,
				key = vm.typeToKey( vm.ltab );
			
			if( ! vm.search_criteria.hasOwnProperty( key ) ) return false;
			
			for( var i = 0; i < vm.search_criteria[key].length; i++ ) {
				if( vm.query[vm.search_criteria[key][i]] !== '' ) {
					return true;
				}
			}
			
			return false;
		},
		
		loadModule: function( type, params, callback ){
			var vm = this,
				key = vm.typeToKey( type );		
			
			if( ! vm.module.module_id ) {
				return;
			}
			
			if( typeof vm['module_' + key] != 'undefined' ) {
				vm['module_' + key].data = [];
			} else {
				return;
			}
			
			var	cnt = jQuery(vm.$refs['cnt_' + key]),
				reset = vm['module_' + key].data.length ? true : false;
			
			if( _.includes( vm.lbusy, 'module:' + type ) ) return;
			
			params = _.extend( {
				data_types: 'module_' + type,
				module_id: function(){ return vm.module.module_id; }
			}, params||{} );
			
			if( params.hasOwnProperty('page') ) {
				vm.page = params.page;
			} else {
				vm.page = 1;
			}
			
			if( params.hasOwnProperty('pagination') ) {
				vm['module_' + key].pagination = true;
			}
			
			_.forEach(vm.search_criteria['module_' + key], function(v,k){
				if( vm.applied_criteria[v] !== '' ) {
					params[k] = vm.applied_criteria[v];
				}
			});
			
			if( vm.latest ) {
				params.latest = 1;
			}
			
			if( vm.min_per_page ) {
				params.min_per_page = vm.min_per_page;
			}
			
			if( cnt.height() ) {
				cnt.css( 'height', cnt.height() + 'px' );
			}
			
			function s() {
				_.forEach( [ vm.type + 's', vm.type + '_groups' ], function( type ){
					if( vm['module_' + vm.typeToKey( type )] ) {
						_.forEach(vm['module_' + vm.typeToKey( type )].data, function(v,k){
							var key = vm.namespace + '.' + vm.type + 's.' + ( type == vm.type + 's' ? 'items.' + v[vm.type][vm.type + '_id'] : 'groups.' + v[vm.type + '_group'][vm.type + '_group_id'] );
							
							if( _.isArray( v.setting ) ) {
								v.setting = {};
							}
							
							ocme.eventHub.$emit('module.set', key, v);
							
							setTimeout(function(){
								ocme.eventHub.$emit('module.emit', 'setValue', key, v);
							}, 15);
							
							//ocme.eventHub.$emit('setModuleSetting', key, v);
							
							//_.set(vm.module.setting, key, v.setting);
						});
					}
				});
				
				//setTimeout(function(){
				//	//console.log(vm.namespace.split('.').slice(1).join('.') + '.' + vm.type + 's');
					//ocme.eventHub.$emit('broadcastModuleSetting', _.get(vm.module, vm.namespace.split('.').slice(1).join('.') + '.' + vm.type + 's'), vm.namespace + '.' + vm.type + 's');
				//}, 20);
				
				cnt.css('height', 'auto');
			}
			
			vm.lbusy.push( 'module:' + type );
			
			vm['module_' + key].data = [];
			vm['module_' + key].loaded = false;
			
			ocme.eventHub.$emit('module.load', 'module_' + type, params, function(){
				vm.lbusy.shift();
				
				if( ! vm['module_' + key].data.length && params.page > 1 ) {
					params.page--;
					
					vm.loadModule(type, params, callback);
					
					return;
				}
				
				if( reset ) {
					var data = vm['module_' + key].data;

					vm['module_' + key].data = [];

					setTimeout(function(){
						vm['module_' + key].data = data;

						s();
					}, 1);
				} else {
					s();
				}
				
				if( typeof callback == 'function' ) {
					callback();
				}
				
				setTimeout(function(){
					//ocme.eventHub.$emit('initializeModuleSetting', 'conditions.' + vm.type + 's.');
					ocme.eventHub.$emit('checkNamespace');
				}, 10);
			});
		},
		
		load: function( type, params ){
			var vm = this;
			
			if( _.includes( vm.lbusy, type ) ) return;
			
			params = _.extend( {
				data_types: type,
				module_id: vm.module.module_id
			}, params||{} );
			
			_.forEach(vm.search_criteria[vm.typeToKey(type)], function(v){
				if( vm.query[v] !== '' ) {
					params[v] = vm.query[v];
				}
			});
			
			vm.lbusy.push( type );
			
			ocme.eventHub.$emit('module.load', type, params, function(){
				vm.lbusy.shift();
			});
		}
		
	}
	
});