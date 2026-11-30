/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerHelper('attribute-condition-loading', function($){
	return {
		template: function( vif ) {
			return '<div class="panel panel-default panel-loading" v-for="i in [0,1]" v-if="' + vif + '">' +
				'<div class="panel-heading">' +
					'<div class="panel-heading-title pull-left">###################</div>' +
					'<div class="clearfix"></div>' +
				'</div>' +
				'<div class="panel-body form-horizontal p-0">' +
					'<div class="form-group m-0 pt-3 pb-10" v-for="width in [250,350,150]">' +
						'<label class="col-lg-2 control-label"><span>######</span></label>' +
						'<div class="col-lg-10 pt-5">' +
							'<div class="pull-left" :style="\'width:\' + width + \'px\'"><input type="text" class="form-control input-sm"></div>' +
						'</div>' +
					'</div>' +
				'</div>' +
			'</div>';
		}
	};
});

Vue.component('ocme-attributes', {
	
	template: '<div>' +
		'<div class="pull-left">' +
			'<button class="btn btn-sm btn-primary pull-left mt-10 mr-5" type="button" v-show="! adding && tab != \'global\'" v-on:click="adding = true"><i class="fa fa-plus-circle"></i> {{ labelOfAddButton }}</button>' +
			'<button class="btn btn-sm btn-primary pull-left mt-10 mr-5" type="button" v-show="adding && tab != \'global\'" v-on:click="adding = false"><i class="fa fa-chevron-left"></i> ' + ocme.trans('text_back') + '</button>' +
			'<button class="btn btn-sm btn-primary pull-left mt-10" type="button" v-show="adding && tab != \'global\' && ( queue_to_add.length || queue_to_remove.length )" v-on:click="save()"><i class="fa fa-save"></i> ' + ocme.trans('text_save_and_close') + '</button>' +
		'</div>' +
		'<ul class="nav nav-tabs tabs-top">' +
			'<li :class="{ active: tab == \'attributes\' }">' +
				'<a href="#attributes" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_items') +
				'</a>' +
			'</li>' +
			'<li :class="{ active: tab == \'attribute_groups\' }">' +
				'<a href="#attribute_groups" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_groups') +
				'</a>' +
			'</li>' +
			'<li :class="{ active: tab == \'global\' }">' +
				'<a href="#global" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_global') +
				'</a>' +
			'</li>' +
		'</ul>' +
		'<div class="pull-right pt-8 pr-20">' +
			'<ocme-autocomplete' +
				' v-show="! adding && tab == \'attributes\'"' +
				' v-model="query.attribute"' +
				' :data="autocomplete_module_attributes"' +
				' class="width-300"' +
				' input-class="input-sm"' +
				' slot-append-class="input-group-btn"' +
				' placeholder="' + ocme.trans('text_search_attributes') + '"' +
				' min-matching-chars="1"' +
				' :serializer="item => item.name"' +
				' :displaySerializer="item => item.name + \'<small>\' + item.attribute_group.name + \'</small>\'"' +
				' @change="autocomplete(\'module_attributes\')"' +
				' @before="beforeAutocomplete(\'module_attributes\')"' +
				' @hit="moduleSearch(\'attributes\')"' +
				' @keyup.enter="moduleSearch(\'attributes\')"' +
			'>' +
				'<template slot="append">' +
					'<button v-on:click="moduleSearch(\'attributes\')" type="button" class="btn btn-default btn-sm" :disabled="busy_autocomplete == \'module_attributes\'"><i :class="{ fa: true, \'fa-search\': busy_autocomplete != \'module_attributes\', \'fa-spin fa-spinner\': busy_autocomplete == \'module_attributes\' }"></i></button>' +
					'<button type="button" class="btn btn-default btn-sm" :disabled="busy_autocomplete == \'module_attributes\'" v-on:click="query.attribute = \'\'; moduleSearch(\'attributes\')" v-show="applied_criteria.attribute"><i class="fa fa-remove"></i></button>' +
				'</template>' +
			'</ocme-autocomplete>' +
			'<ocme-autocomplete' +
				' v-show="! adding && tab == \'attribute_groups\'"' +
				' v-model="query.attribute_group"' +
				' :data="autocomplete_module_attribute_groups"' +
				' class="width-300"' +
				' input-class="input-sm"' +
				' slot-append-class="input-group-btn"' +
				' placeholder="' + ocme.trans('text_search_groups') + '"' +
				' min-matching-chars="1"' +
				' :serializer="item => item.name"' +
				' :displaySerializer="item => item.name"' +
				' @change="autocomplete(\'module_attribute_groups\')"' +
				' @before="beforeAutocomplete(\'module_attribute_groups\')"' +
				' @hit="moduleSearch(\'attribute_groups\')"' +
				' @keyup.enter="moduleSearch(\'attribute_groups\')"' +
			'>' +
				'<template slot="append">' +
					'<button v-on:click="moduleSearch(\'attribute_groups\')" type="button" class="btn btn-default btn-sm" :disabled="busy_autocomplete == \'module_attribute_groups\'"><i :class="{ fa: true, \'fa-search\': busy_autocomplete != \'module_attribute_groups\', \'fa-spin fa-spinner\': busy_autocomplete == \'module_attribute_groups\' }"></i></button>' +
					'<button type="button" class="btn btn-default btn-sm" :disabled="busy_autocomplete == \'module_attribute_groups\'" v-on:click="query.attribute_group = \'\'; moduleSearch(\'attribute_groups\')" v-show="applied_criteria.attribute_group"><i class="fa fa-remove"></i></button>' +
				'</template>' +
			'</ocme-autocomplete>' +
		'</div>' +
		'<div class="clearfix"></div>' +
		'<div class="tab-content">' +
			'<div :class="{ \'tab-pane\': true, active: tab == \'attributes\'}">' +
				'<div v-show="!adding" ref="cnt_module_attributes">' +
					ocmeFramework.helper('attribute-condition-loading').template( '!module_attributes.loaded' ) +
					'<ocme-condition ' + 
						'@remove="remove(\'module_attribute\', module_attribute)" ' +
						'condition_type="attribute" ' +
						':name="module_attribute.attribute.attribute_id" ' +
						':languages="languages" ' +
						'namespace="module.conditions.attributes.items" ' +
						':inherit_namespaces="[\'module.conditions.attributes.groups.\' + module_attribute.attribute.attribute_group_id + \'.setting\', \'module.conditions.attributes.groups.\' + module_attribute.attribute.attribute_group_id,\'module.conditions.attributes.global\',\'module.conditions.global\']" ' +
						':title="module_attribute.attribute.name + \' [\' + module_attribute.attribute.attribute_group.name + \']\'" ' +
						'v-for="module_attribute in module_attributes.data"' +
					'></ocme-condition>' +
					'<ocme-pagination' +
						' v-if="module_attributes.last_page > 1"' +
						' v-show="module_attributes.data.length"' +
						' :show_loading_page="true"' +
						' :busy="busy"' +
						' event="module_attributes.pagination"' +
						' :last_page="module_attributes.last_page"' +
						' :current_page="module_attributes.current_page"' +
					'></ocme-pagination>' +
					'<center v-if="module_attributes.loaded && ! module_attributes.total">' + ocme.trans('text_list_is_empty') + '</center>' +
				'</div>' +
				'<table class="table table-hover" v-show="adding">' +
					'<thead>' +
						'<tr>' +
							'<th>' + ocme.trans('text_name') + '</th>' +
							'<th>' + ocme.trans('text_group') + '</th>' +
							'<th width="90"></th>' +
						'</tr>' +
						'<tr>' +
							'<td class="fw-normal"><input type="text" class="form-control" v-model="query.attribute_name" v-on:keydown.enter.prevent="void(0);" v-on:keyup="search(\'attributes\', $event)" /></td>' +
							'<td class="fw-normal"><input type="text" class="form-control" v-model="query.attribute_group_name" v-on:keydown.enter.prevent="void(0);" v-on:keyup="search(\'attributes\', $event)" /></td>' +
							'<td class="text-center v-middle">' +
								'<button class="btn btn-xs btn-danger mr-3" type="button" v-show="anySearchCriteria(\'attributes\')" v-on:click="clearSearchCriteria(\'attributes\')"><i class="fa fa-remove"></i></button>' +
								'<button class="btn btn-xs btn-primary" type="button" v-on:click="search(\'attributes\')"><i class="fa fa-filter"></i></button>' +
							'</td>' +
						'</tr>' +
					'</thead>' +
					'<tbody>' +
						'<tr v-for="attribute in attributes.data">' +
							'<td>{{ attribute.name }}</td>' +
							'<td>{{ attribute.attribute_group.name }}</td>' +
							'<td class="text-center">' +
								'<button v-show="canAdd(\'attribute\', attribute)" class="btn btn-xs btn-primary" type="button" v-on:click="add(\'attribute\', attribute)"><i class="fa fa-plus-circle"></i> ' + ocme.trans('text_add') + '</button>' +
								'<button v-show="canRemove(\'attribute\', attribute)" class="btn btn-xs btn-danger" type="button" v-on:click="remove(\'attribute\', attribute)"><i class="fa fa-minus-circle"></i> ' + ocme.trans('text_remove') + '</button>' +
							'</td>' +
						'</tr>' +
						'<tr v-if="! attributes.total && attributes.loaded && ! busy">' +
							'<td colspan="3" class="text-center">' +
								'<span v-if="anySearchCriteria(\'attributes\')">' + 
									ocme.trans('text_there_is_no_results') + 
									'<br /><br />' +
									'<button class="btn btn-xs btn-normal" v-on:click="clearSearchCriteria(\'attributes\')" type="button">' + ocme.trans('text_clear_search_criteria') + '</button>' +
								'</span>' +
								'<span v-else>' + ocme.trans('text_list_is_empty') + '</span>' +
							'</td>' +
						'</tr>' +
					'</tbody>' +
					'<tfoot v-if="attributes.last_page > 1">' +
						'<tr>' +
							'<td colspan="2">' +
								'<ocme-pagination' +
									' v-if="attributes.last_page > 1"' +
									' :show_loading_page="true"' +
									' :busy="busy"' +
									' event="attributes.pagination"' +
									' :last_page="attributes.last_page"' +
									' :current_page="attributes.current_page"' +
								'></ocme-pagination>' +
							'</td>' +
						'</tr>' +
					'</tfoot>' +
				'</table>' +
			'</div>' +
			'<div :class="{ \'tab-pane\': true, active: tab == \'attribute_groups\'}">' +
				'<div v-show="!adding" ref="cnt_module_attribute_groups">' +
					ocmeFramework.helper('attribute-condition-loading').template('!module_attribute_groups.loaded') +
					'<ocme-condition ' + 
						'@remove="remove(\'module_attribute_group\', module_attribute_group)" ' +
						'condition_type="attribute_group" ' +
						':name="module_attribute_group.attribute_group.attribute_group_id" ' +
						':languages="languages" ' +
						'namespace="module.conditions.attributes.groups" ' +
						':inherit_namespaces="[\'module.conditions.attributes.global\',\'module.conditions.global\']" ' +
						':title="module_attribute_group.attribute_group.name" ' +
						'v-for="module_attribute_group in module_attribute_groups.data"' +
					'></ocme-condition>' +
					'<ocme-pagination' +
						' v-if="module_attribute_groups.last_page > 1"' +
						' v-show="module_attribute_groups.data.length"' +
						' :show_loading_page="true"' +
						' :busy="busy"' +
						' event="module_attribute_groups.pagination"' +
						' :last_page="module_attribute_groups.last_page"' +
						' :current_page="module_attribute_groups.current_page"' +
					'></ocme-pagination>' +
					'<center v-if="module_attribute_groups.loaded && ! module_attribute_groups.total">' + ocme.trans('text_list_is_empty') + '</center>' +
				'</div>' +
				'<table class="table table-hover" v-show="adding">' +
					'<thead>' +
						'<tr>' +
							'<th>' + ocme.trans('text_name') + '</th>' +
							'<th width="90"></th>' +
						'</tr>' +
						'<tr>' +
							'<td class="fw-normal"><input type="text" class="form-control" v-model="query.attribute_group_name" v-on:keydown.enter.prevent="void(0);" v-on:keyup="search(\'attributes\', $event)" /></td>' +
							'<td class="text-center v-middle">' +
								'<button class="btn btn-xs btn-danger mr-3" type="button" v-show="anySearchCriteria(\'attribute_groups\')" v-on:click="clearSearchCriteria(\'attribute_groups\')"><i class="fa fa-remove"></i></button>' +
								'<button class="btn btn-xs btn-primary" type="button" v-on:click="search(\'attribute_groups\')"><i class="fa fa-filter"></i></button>' +
							'</td>' +
						'</tr>' +
					'</thead>' +
					'<tbody>' +
						'<tr v-for="attribute_group in attribute_groups.data">' +
							'<td>{{ attribute_group.name }}</td>' +
							'<td class="text-center">' +
								'<button v-show="canAdd(\'attribute_group\', attribute_group)" class="btn btn-xs btn-primary" type="button" v-on:click="add(\'attribute_group\', attribute_group)"><i class="fa fa-plus-circle"></i> ' + ocme.trans('text_add') + '</button>' +
								'<button v-show="canRemove(\'attribute_group\', attribute_group)" class="btn btn-xs btn-danger" type="button" v-on:click="remove(\'attribute_group\', attribute_group)"><i class="fa fa-minus-circle"></i> ' + ocme.trans('text_remove') + '</button>' +
							'</td>' +
						'</tr>' +
						'<tr v-if="! attribute_groups.total && attribute_groups.loaded && ! busy">' +
							'<td colspan="3" class="text-center">' +
								'<span v-if="anySearchCriteria(\'attribute_groups\')">' + 
									ocme.trans('text_there_is_no_results') + 
									'<br /><br />' +
									'<button class="btn btn-xs btn-normal" v-on:click="clearSearchCriteria(\'attribute_groups\')" type="button">' + ocme.trans('text_clear_search_criteria') + '</button>' +
								'</span>' +
								'<span v-else>' + ocme.trans('text_list_is_empty') + '</span>' +
							'</td>' +
						'</tr>' +
					'</tbody>' +
					'<tfoot v-if="attribute_groups.last_page > 1">' +
						'<tr>' +
							'<td colspan="2">' +
								'<ocme-pagination' +
									' v-if="attribute_groups.last_page > 1"' +
									' :show_loading_page="true"' +
									' :busy="busy"' +
									' event="attribute_groups.pagination"' +
									' :last_page="attribute_groups.last_page"' +
									' :current_page="attribute_groups.current_page"' +
								'></ocme-pagination>' +
							'</td>' +
						'</tr>' +
					'</tfoot>' +
				'</table>' +
			'</div>' +
			'<div :class="{ \'tab-pane\': true, active: tab == \'global\'}">' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_status') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group namespace="module.conditions.attributes.global" name="status"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_type') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group  namespace="module.conditions.attributes.global" name="type"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_display_in_groups') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group namespace="module.conditions.attributes.global" name="display_in_groups"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_collapsed') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="collapsed" type="checkbox" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_hide_input') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="hide_input" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_show_count_badge') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="show_count_badge" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_show_header') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="show_header" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_display') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="display" type="checkbox" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_display_list_of_items') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="display_list_of_items" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2 fs-13 pt-5">' + ocme.trans('text_button_select_deselect_all') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="button_select_deselect_all" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2 pt-8">' + ocme.trans('text_max_height') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="input-group width-150">' +
							'<ocme-input type="number" input_class="form-control input-sm" namespace="module.conditions.attributes.global" name="max_height" step="10" min="10" />' +
							'<span class="input-group-addon input-sm">' + ocme.trans('text_px') + '</span>' +
						'</div>' +
					'</div>' +
				'</div>' +
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2 pt-8">' + ocme.trans('text_max_items') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="width-150">' +
							'<ocme-input type="number" input_class="form-control input-sm" namespace="module.conditions.attributes.global" name="max_items" step="1" min="1" />' +
						'</div>' +
					'</div>' +
				'</div>' +
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_layout') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="layout" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_live_filter') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="live_filter" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_hide_if_one_value') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="hide_if_one_value" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				'<hr />' +
				'<div class="ocme-form-group-wrapper">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_values_sort_order') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="values_sort_order" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group> ' +
						'<ocme-btn-group name="values_sort_order_type" type="radio" namespace="module.conditions.attributes.global"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
			'</div>' +
		'</div>' +
	'</div>',

	props: [ 'url_autocomplete', 'busy', 'languages', 'module', 'module_attributes', 'module_attribute_groups', 'attributes', 'attribute_groups' ],

	data: function(){
		return {
			
			tab: '',
			page: 1,
			
			busy_autocomplete: false,
			lbusy: [],
			
			autocomplete_module_attributes: [],
			autocomplete_module_attribute_groups: [],
			
			adding: false,
			latest: false,
			
			attribute_name: '',
			attribute_group_name: '',
			
			query: {
				attribute_name: '',
				attribute_group_name: '',
				
				attribute: '',
				attribute_group: ''
			},
			
			search_criteria: {
				attributes: [ 'attribute_name', 'attribute_group_name' ],
				attribute_groups: [ 'attribute_group_name' ],
				module_attributes: {
					q: 'attribute'
				},
				module_attribute_groups: {
					q: 'attribute_group'
				}
			},
			
			applied_criteria: {},
			
			queue_to_add: [],
			queue_to_remove: []
			
		};
	},
	
	computed: {
		
		labelOfAddButton: function(){
			var vm = this;
			
			if( vm.tab == 'attribute_groups' ) {
				return ocme.trans('text_add_new_group');
			}
			
			return ocme.trans('text_add_new_attribute');
		}
	
	},
	
	watch: {
		
		adding: function(){
			var vm = this;
			
			if( vm.adding ) {
				if( ! vm[vm.tab].loaded ) {
					vm.load( vm.tab );
				}
			} else {
				vm.queue_to_add = [];
				vm.queue_to_remove = [];
			}
		},
		
		module: function(){
			var vm = this;
			
			vm.resetSearchCriteria();
		},
		
		tab: function( tab, old ){
			var vm = this;
			
			if( ! _.includes( [ 'attributes', 'attribute_groups', 'global' ], tab ) ) {
				vm.tab = tab = old;
			}
				
			if( typeof vm['module_' + tab] != 'undefined' && ! vm['module_' + tab].loaded ) {
				vm['module_' + tab].data = [];
				
				vm.loadModule( tab );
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
			if( _.startsWith(v, 'conditions.attributes' ) ) {
				vm.tab = v.replace('conditions.attributes', '').split('.')[1]||'attributes';
			}
		});
		
		ocme.eventHub.$on('attributes.pagination', function( page ){
			vm.load( 'attributes', {
				page: page
			});
		});
		
		ocme.eventHub.$on('attribute_groups.pagination', function( page ){
			vm.load( 'attribute_groups', {
				page: page
			});
		});
		
		ocme.eventHub.$on('module_attributes.pagination', function( page ){
			vm.loadModule('attributes', {
				page: page
			});
		});
		
		ocme.eventHub.$on('module_attribute_groups.pagination', function( page ){
			vm.loadModule( 'attribute_groups', {
				page: page
			});
		});
		
		/**
		 * Type
		 */
		ocme.eventHub.$emit('registerField', 'field:module.conditions.attributes.global.type', {
			inherit_namespaces: ['module.conditions.global'],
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
		 * Status
		 */
		ocme.eventHub.$emit('registerField', 'field:module.conditions.attributes.global.status', {
			allowed_no_value: false,
			value: [ '0' ],
			options: ocme.predefopts.status()
		});
		
		/**
		 * Collapsed
		 */
		ocme.eventHub.$emit('registerField', 'field:module.conditions.attributes.global.collapsed', {
			//inherit_namespaces: ['module.conditions.global'],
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
		
		_.forEach(['display_in_groups'], function(v){
			ocme.eventHub.$emit('registerField', 'field:module.conditions.attributes.global.' + v, {
				value: [ '0' ],
				options: ocme.predefopts.yes_no()
			});
		});
		
		_.forEach(['hide_input', 'show_count_badge', 'show_header', 'button_select_deselect_all', 'live_filter', 'hide_if_one_value'], function(v){
			ocme.eventHub.$emit('registerField', 'field:module.conditions.attributes.global.' + v, {
				inherit_namespaces: ['module.conditions.global'],
				value: [ null ],
				options: ocme.predefopts.yes_no( true )
			});
		});
		
		/**
		 * Display
		 */
		ocme.eventHub.$emit('registerField', 'field:module.conditions.attributes.global.display', {
			inherit_namespaces: ['module.conditions.global'],
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			text_no_value: ocme.trans('text_inherit'),
			value_no_value: null,
			options: ocme.predefopts.display(),
			value: [ null ]
		});
		
		_.forEach(['display_list_of_items', 'layout', 'values_sort_order', 'values_sort_order_type'], function(v){
			ocme.eventHub.$emit('registerField', 'field:module.conditions.attributes.global.' + v, {
				inherit_namespaces: ['module.conditions.global'],
				value: [ null ],
				options: ocme.predefopts[v]( true )
			});
		});
		
		/**
		 * Keep current settings in the object `module_attributes` and `module_attribute_groups`
		 */
		ocme.eventHub.$on('fieldChangedValue', function(key, value){
			if( ! _.startsWith( key, 'module.conditions.attributes.' ) ) return;
			
			var parts = key.replace('module.conditions.attributes.', '').split('.'),
				type = parts.shift(),
				id = parts.shift(),
				name = parts.shift(),
				key = type == 'items' ? 'attribute' : 'attribute_group',
				index = _.findIndex( vm['module_' + key + 's'].data, function(v){
					return v.attribute[key + '_id'] == id;
				}),
				keys = parts;

			// if the key doesn't exists in the [main object], it should be updated in [main object].setting
			if( typeof vm['module_' + key + 's'].data[index][name] == 'undefined' ) {
				keys.unshift( 'setting' );
			}

			keys.unshift( name );

			_.set(vm['module_' + key + 's'].data, index + '.' + keys.join('.'), value);
		});
	},
	
	methods: {
		
		resetSearchCriteria: function(){
			var vm = this;
			
			_.forEach(vm.search_criteria, function(v, k){
				_.forEach(v, function(v){
					vm.query[v] = '';
					vm.applied_criteria[v] = '';
				});
			});
		},
		
		beforeAutocomplete: function( type ){
			var vm = this;alert(type);
			
			vm.busy_autocomplete = type;
		},
		
		autocomplete: _.debounce(function( type ){
			var vm = this;
			
			Vue.http.get(vm.url_autocomplete + '&type=' + type + '&q=' + vm.query[vm.search_criteria[type].q]).then(function( response ){
				vm.busy_autocomplete = false;
				
				vm['autocomplete_' + type] = response.body.data;
			});
		}, 250),
		
		displayTab: function( e ) {
			var vm = this,
				tab = _.isString( e ) ? e : jQuery(e.target).attr('href').split('#')[1];

			vm.tab = tab;
			
			ocme.eventHub.$emit('module.displayTab', 'conditions.attributes.' + tab);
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
			var vm = this;
			
			if( vm.queue_to_add.length || vm.queue_to_remove.length ) {
				ocme.eventHub.$emit('module.save', 'save_filter_conditions', {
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
					}
					
					if( vm.queue_to_remove.length ) {
						_.forEach(vm.queue_to_remove, function(o){
							if( o.type == 'attribute_group' ) {
								var item = _.find(vm.module_attribute_groups.data, { id: o.id });
								
								if( typeof item != 'undefined' ) {
									_.set(vm.module.setting, 'conditions.attributes.groups.' + item.attribute_group.attribute_group_id, {});
								}
							}
						});
					}
					
					if( typeof callback == 'function' ) {
						callback();
					}

					vm.loadModule( vm.tab, params, function(){
						vm.adding = false;

						vm[vm.tab].loaded = false;
						vm[vm.tab].data = [];
					});
				});
			}
		},
		
		add: function( type, o ){
			var vm = this;
			
			if( vm.isInQueue(type, o, 'remove') ) {
				vm.queue_to_remove = _.reject(vm.queue_to_remove, function( item ){
					if( item.type == type && item.id == o.exists_in_module ) {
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
		
		remove: function( type, o ){
			var vm = this;
			
			switch( type ) {
				case 'attribute' : 
				case 'attribute_group' : {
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
				case 'module_attribute' :
				case 'module_attribute_group' : {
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
		
		isInQueue: function( type, o, queue ){
			var vm = this,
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
		
		moduleSearch: function( type ) {
			var vm = this,
				key = vm.search_criteria['module_' + type].q;
			
			if( vm.applied_criteria[key] == vm.query[key] ) return;
			
			vm.applied_criteria[key] = vm.query[key];
			
			vm.loadModule( type );
		},
		
		search: function( type, e ){
			var vm = this;
			
			if( typeof e == 'undefined' || e.keyCode == 13 ) {
				vm.load( type );
			}
		},
		
		clearSearchCriteria: function( type ){
			var vm = this;
			
			_.forEach(vm.search_criteria[type], function(v){
				vm.query[v] = '';
			});
			
			vm.search( type );
		},
		
		anySearchCriteria: function( type ){
			var vm = this;
			
			for( var i = 0; i < vm.search_criteria[type].length; i++ ) {
				if( vm.query[vm.search_criteria[type][i]] !== '' ) {
					return true;
				}
			}
			
			return false;
		},
		
		loadModule: function( type, params, callback ){
			var vm = this,
				cnt = jQuery(vm.$refs['cnt_' + type]),
				reset = vm['module_' + type].data.length ? true : false;
			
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
			
			_.forEach(vm.search_criteria['module_' + type], function(v,k){
				if( vm.applied_criteria[v] !== '' ) {
					params[k] = vm.applied_criteria[v];
				}
			});
			
			if( vm.latest ) {
				params.latest = 1;
			}
			
			if( cnt.height() ) {
				cnt.css( 'height', cnt.height() + 'px' );
			}
			
			function s() {
				_.forEach( [ 'attributes', 'attribute_groups' ], function( type ){
					_.forEach(vm['module_' + type].data, function(v,k){
						if( _.isArray( v.setting ) ) {
							v.setting = {};
						}

						_.set(vm.module.setting, 'conditions.attributes.' + ( type == 'attributes' ? 'items.' + v.attribute.attribute_id : 'groups.' + v.attribute_group.attribute_group_id ), v);
					});
				});
				
				setTimeout(function(){
					ocme.eventHub.$emit('broadcastModuleSetting', vm.module.setting.conditions.attributes, 'module.conditions.attributes');
				}, 20);
				
				cnt.css('height', 'auto');
			}
			
			vm.lbusy.push( 'module:' + type );
			
			ocme.eventHub.$emit('module.load', 'module_' + type, params, function(){
				vm.lbusy.shift();
				
				if( ! vm['module_' + type].data.length && params.page > 1 ) {
					params.page--;
					
					vm.loadModule(type, params, callback);
					
					return;
				}
				
				if( reset ) {
					var data = vm['module_' + type].data;

					vm['module_' + type].data = [];

					setTimeout(function(){
						vm['module_' + type].data = data;

						s();
					}, 1);
				} else {
					s();
				}
				
				if( typeof callback == 'function' ) {
					callback();
				}
				
				setTimeout(function(){
					ocme.eventHub.$emit('initializeModuleSetting', 'conditions.attributes.');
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
			
			_.forEach(vm.search_criteria[type], function(v){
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