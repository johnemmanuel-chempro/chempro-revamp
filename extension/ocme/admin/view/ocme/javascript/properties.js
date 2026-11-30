/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-properties', {
	
	template: '<div>' +
		'<ul class="nav nav-tabs tabs-top">' +
			'<li :class="{ active: tab == \'items\' }">' +
				'<a href="#items" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_items') +
				'</a>' +
			'</li>' +
			'<li :class="{ active: tab == \'global\' }">' +
				'<a href="#global" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_global') +
				'</a>' +
			'</li>' +
		'</ul>' +
		'<div class="clearfix"></div>' +
		'<div class="tab-content">' +
			'<div :class="{ \'tab-pane\': true, active: tab == \'items\'}">' +
				'<ocme-condition ' + 
					':busy="busy" ' +
					':condition_type="type" ' +
					':name="property" ' +
					':languages="languages" ' +
					':config="config" ' +
					':namespace="fullName + \'.items\'" ' +
					':inherit_namespaces="conditionInheritNamespaces(property)" ' +
					':title="trans(\'text_\' + property)" ' +
					'v-for="property in properties"' +
				'></ocme-condition>' +
			'</div>' +
			'<div :class="{ \'tab-pane\': true, active: tab == \'global\'}">' +				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_mode') + '</label>' +
					'<div class="col-lg-10">' +
						'<ocme-btn-group name="mode" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_type') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group :namespace="fullName + \'.global\'" name="type"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_slider_mode') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="slider_mode" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_option_available_only_for_range_type') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_collapsed') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="collapsed" type="checkbox" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_option_available_only_for_standard_mode') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_hide_input') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="hide_input" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_calculate_count') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="calculate_count" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_calculate_count_help') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_show_count_badge') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group v-show="calculate_count_is_enabled" name="show_count_badge" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
						'<div v-show="!calculate_count_is_enabled" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_available_only_if_calculate_count_is_enabled') + '</div></div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_hide_inactive_values') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group v-show="calculate_count_is_enabled" name="hide_inactive_values" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
						'<div v-show="!calculate_count_is_enabled" class="ocme-warning"><div class="ocme-warning-text">' + ocme.trans('text_option_available_only_if_calculate_count_is_enabled') + '</div></div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_hide_if_one_value') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="hide_if_one_value" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="col-lg-2 control-label fs-13">' + ocme.trans('text_display_selected_values_first') + '</label>' +
					'<div class="col-lg-10">' +
						'<ocme-btn-group name="display_selected_values_first" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_display_selected_values_first_help') + '</div>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_show_header') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="show_header" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_display') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="display" type="checkbox" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_display_list_of_items') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="display_list_of_items" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
							
						'<div class="form-group m-0 pt-8 pb-10" v-show="can_show_limit_of_items">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_limit_of_items') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<div v-show="can_show_limit_of_items" class="width-150">' +
									'<ocme-input input_class="form-control" :namespace="fullName + \'.global\'" name="limit_of_items" :inherit_namespaces="[namespace + \'.global\',\'global.conditions.setting\']" :step="1" :min="1" type="number" />' +
								'</div>' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2 fs-13 pt-5">' + ocme.trans('text_button_select_deselect_all') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="button_select_deselect_all" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2 pt-8">' + ocme.trans('text_max_height') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="input-group width-150">' +
							'<ocme-input type="number" input_class="form-control" :namespace="fullName + \'.global\'" name="max_height" :inherit_namespaces="[namespace + \'.global\',\'global.conditions.setting\']" :step="10" :min="10" />' +
							'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
						'</div>' +
					'</div>' +
				'</div>' +
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2 pt-8">' + ocme.trans('text_max_items') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="width-150">' +
							'<ocme-input type="number" input_class="form-control" :namespace="fullName + \'.global\'" name="max_items" :inherit_namespaces="[namespace + \'.global\',\'global.conditions.setting\']" :step="1" :min="1" />' +
						'</div>' +
					'</div>' +
				'</div>' +
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_layout') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="layout" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
						
						'<div v-show="can_show_layout_cols" class="pl-10 pr-10 pb-20">' +
							'<hr class="mt-10 mb-10" />' +

							'<ocme-sizes ' +
								':config="config" ' +
								':inherit_namespaces="[namespace + \'.global\',\'global.conditions.setting\']" ' +
								'name="layout_cols" ' +
								':namespace="fullName + \'.global\'" ' +
							'>' +
								'<template v-slot:tab="slotProps">' +
									'<div class="pb-20">' +
										'<ocme-slider ' +
											':namespace="fullName + \'.global.layout_cols\'" ' +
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
						'<ocme-btn-group name="live_filter" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_values_rounding') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="values_rounding" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
					'</div>' +
				'</div>' + 
				
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_values_sort_order') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="values_sort_order" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group> ' +
						'<ocme-btn-group name="values_sort_order_type" type="radio" :namespace="fullName + \'.global\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_values_sort_order_help') + '</div>' +
					'</div>' +
				'</div>' + 
			'</div>' +
		'</div>' +
	'</div>',

	props: [ 'languages', 'config', 'busy', 'properties', 'type', 'name', 'namespace' ],

	data: function(){
		return {
			
			tab: 'items',
			
			can_show_limit_of_items: false,
			can_show_layout_cols: false,
			calculate_count_is_enabled: false
			
		};
	},
	
	mounted: function(){
		var vm = this;
		
		/**
		 * Type
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.fullName + '.global.type', {
			inherit_namespaces: [ vm.namespace + '.global', 'global.conditions' ],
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
				}
			]
		});
		
		/**
		 * Slider mode
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.fullName + '.global.slider_mode', {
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
		 * Collapsed
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.fullName + '.global.collapsed', {
			inherit_namespaces: [ vm.namespace + '.global', 'global.conditions.setting' ],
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
		
		_.forEach(['hide_input', 'calculate_count', 'show_count_badge', 'hide_inactive_values', 'show_header', 'button_select_deselect_all', 'live_filter', 'hide_if_one_value', 'display_selected_values_first'], function(v){
			ocme.eventHub.$emit('registerField', 'field:' + vm.fullName + '.global.' + v, {
				inherit_namespaces: [ vm.namespace + '.global', 'global.conditions.setting' ],
				value: [ null ],
				options: ocme.predefopts.yes_no( true )
			});
		});
		
		/**
		 * Display
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.fullName + '.global.display', {
			inherit_namespaces: [ vm.namespace + '.global', 'global.conditions.setting' ],
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			text_no_value: ocme.trans('text_inherit'),
			value_no_value: null,
			options: ocme.predefopts.display(),
			value: [ null ]
		});
		
		_.forEach(['mode', 'display_list_of_items', 'layout', 'values_rounding', 'values_sort_order', 'values_sort_order_type'], function(v){
			ocme.eventHub.$emit('registerField', 'field:' + vm.fullName + '.global.' + v, {
				inherit_namespaces: [ vm.namespace + '.global', 'global.conditions.setting' ],
				value: [ null ],
				options: ocme.predefopts[v]( true )
			});
		});
		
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
	
	computed: {
		
		ocme: function(){
			return ocme;
		},
		
		fullName: function(){
			var vm = this;
			
			return ( vm.namespace ? vm.namespace + '.' : '' ) + vm.name;
		}
		
	},
	
	methods: {
		
		conditionInheritNamespaces: function( name ){
			var vm = this;
			
			return [ vm.fullName + '.global', vm.namespace + '.global', 'global.conditions.' + name, 'global.conditions' ];
		},
		
		inheritNamespaces: function( name ){
			var vm = this;
			
			return _.map([
				vm.fullName + '.global',
				vm.namespace + '.global',
				'global.conditions.setting'
			], function(v){
				return v + '.' + (name||'');
			});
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
		
		displayTab: function( e ) {
			var vm = this,
				tab = _.isString( e ) ? e : jQuery(e.target).attr('href').split('#')[1];

			vm.tab = tab;
		}
		
	}
	
});