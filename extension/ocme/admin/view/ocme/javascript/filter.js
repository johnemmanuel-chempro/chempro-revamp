/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-filter', {
	
	mixins: [ ocme.ext('vue.mixins.module') ],
	
	data: function(){
		var vm = this;
		
		function createTree() {
			return {
				nodes: [],
				pagination: {
					per_page: 15,
					total: 0,
					last_page: 1,
					current_page: 1
				},
				loaded: false
			};
		}
		
		function createEmptyPagination() {
			return {
				data: [],
				per_page: 100,
				total: 0,
				last_page: 1,
				current_page: 1,
				loaded: false,
				reset: function(){
					
				}
			};
		}
		
		ocme.eventHub.$on('beforeLoad', function( type, params ){
			if( type == 'display_module' ) {
				if( vm.attributes.current_page != 1 ) {
					vm.attributes = createEmptyPagination();
				}
				
				if( vm.options.current_page != 1 ) {
					vm.options = createEmptyPagination();
				}
				
				if( vm.filter_groups.current_page != 1 ) {
					vm.filter_groups = createEmptyPagination();
				}
				
				vm.module_attributes = createEmptyPagination();
				vm.module_options = createEmptyPagination();
				vm.module_filter_groups = createEmptyPagination();
				vm.attributes = createEmptyPagination();
				vm.attribute_groups = createEmptyPagination();
				vm.options = createEmptyPagination();
				vm.filter_groups = createEmptyPagination();
			}
		});
		
		return {
			manufacturers: createTree(),
			show_in_categories: createTree(),
			hide_in_categories: createTree(),
			layouts: createTree(),
			stores: createTree(),
			show_in_manufacturers: createTree(),
			hide_in_manufacturers: createTree(),
			customer_groups: createTree(),
			attributes: createEmptyPagination(),
			attribute_groups: createEmptyPagination(),
			options: createEmptyPagination(),
			filter_groups: createEmptyPagination(),
			module_attributes: createEmptyPagination(),
			module_attribute_groups: createEmptyPagination(),
			module_options: createEmptyPagination(),
			module_filter_groups: createEmptyPagination(),
			
			can_show_layout_cols: false,
			can_show_limit_of_items: false,
			calculate_count_is_enabled: false,
			can_show_image_size: false,
			can_show_color_size: false
		};
	},
	
	watch: {
		
		layouts: function( v ){
			var vm = this;
			
			vm.registerField('field:module.setting.layouts', {
				nodes: v.nodes,
				pagination: v.pagination,
				url: vm.url
			});
		},
		
		show_in_categories: function( v ){
			var vm = this;
			
			vm.registerField('field:module.setting.show_in_categories', {
				nodes: v.nodes,
				pagination: v.pagination,
				url: vm.url
			});
		},
		
		hide_in_categories: function( v ){
			var vm = this;
			
			vm.registerField('field:module.setting.hide_in_categories', {
				nodes: v.nodes,
				pagination: v.pagination,
				url: vm.url
			});
		},

		show_in_manufacturers: function( v ){
			var vm = this;
			
			vm.registerField('field:module.setting.show_in_manufacturers', {
				nodes: v.nodes,
				pagination: v.pagination,
				url: vm.url
			});
		},

		hide_in_manufacturers: function( v ){
			var vm = this;
			
			vm.registerField('field:module.setting.hide_in_manufacturers', {
				nodes: v.nodes,
				pagination: v.pagination,
				url: vm.url
			});
		},

		customer_groups: function( v ){
			var vm = this;
			
			vm.registerField('field:module.setting.customer_groups', {
				nodes: v.nodes,
				pagination: v.pagination,
				url: vm.url
			});
		},

		stores: function( v ){
			var vm = this;
			
			vm.registerField('field:module.setting.stores', {
				nodes: v.nodes,
				pagination: v.pagination,
				url: vm.url
			});
		}
		
	},
	
	mounted: function(){
		var vm = this;
		
		_.forEach([ 'setValue', 'changedValue' ], function( event ){
			_.forEach(['module.setting.conditions.global', 'global.conditions.setting'], function( name ){
				if( event == 'setValue' || ! /^global\./.test( name ) ) {
					ocme.eventHub.$on(event + ':' + name + '.display_list_of_items', function( v ){
						vm.can_show_limit_of_items = ( v === null ? _.get(vm.global, 'conditions.setting.display_list_of_items') : v ) == 'with_more_button';
					});
					
					ocme.eventHub.$on(event + ':' + name + '.display', function( v ){
						var vals = v === null ? _.get(vm.global, 'conditions.setting.display') : v;
						
						vm.can_show_image_size = _.includes(vals, 'image');
						vm.can_show_color_size = _.includes(vals, 'color');
					});

					ocme.eventHub.$on(event + ':' + name + '.layout', function( v ){
						vm.can_show_layout_cols = ( v === null ? _.get(vm.global, 'conditions.setting.layout') : v ) == 'grid';
					});

					ocme.eventHub.$on(event + ':' + name + '.calculate_count', function( v ){
						vm.calculate_count_is_enabled = ( v === null ? _.get(vm.global, 'conditions.setting.calculate_count') : v ) == '1';
					});
				}
			});
		});
		
		// General /////////////////////////////////////////////////////////////

		/**
		 * Position
		 */
		vm.registerField('field:module.setting.position', {
			value: [ 'column_left' ],
			options: [
				{
					value: 'column_left',
					label: ocme.trans('text_column_left')
				},
				{
					value: 'column_right',
					label: ocme.trans('text_column_right')
				},
				{
					value: 'content_top',
					label: ocme.trans('text_content_top')
				},
				{
					value: 'content_bottom',
					label: ocme.trans('text_content_bottom')
				}
			]
		});

		/**
		 * Collapsed
		 */
		vm.registerField('field:module.setting.collapsed', {
			inputs: true,
			options: [
				{
					value: 'desktop',
					label: ocme.trans('text_desktop'),
					right_icon: 'ocme-fa ocme-fa-desktop'
				},
				{
					value: 'phone',
					label: ocme.trans('text_phone'),
					right_icon: 'ocme-fa ocme-fa-mobile-alt'
				},
				{
					value: 'tablet',
					label: ocme.trans('text_tablet'),
					right_icon: 'ocme-fa ocme-fa-tablet-alt'
				}
			]
		});

		/**
		 * Display selected filters
		 */
		vm.registerField('field:module.setting.display_selected_filters', {
			inputs: true,
			options: [
				{
					value: 'over_filter',
					label: ocme.trans('text_over_filter')
				},
				{
					value: 'over_results',
					label: ocme.trans('text_over_results')
				}
			]
		});
		
		// Conditions //////////////////////////////////////////////////////////
		
		/**
		 * Mode
		 */
		vm.registerField('field:module.setting.conditions.global.mode', {
			inherit_namespaces: vm.inherit_namespaces,
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.mode( true )
		});
		
		/**
		 * Type
		 */
		vm.registerField('field:module.setting.conditions.global.type', {
			inherit_namespaces: [ 'global.conditions' ],
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.inherit([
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
			])
		});
		
		/**
		 * Slider mode
		 */
		ocme.eventHub.$emit('registerField', 'field:module.setting.conditions.global.slider_mode', {
			inherit_namespaces: [ 'global.conditions' ],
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
		vm.registerField('field:module.setting.conditions.global.collapsed', {
			inherit_namespaces: vm.inherit_namespaces,
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			text_no_value: ocme.trans('text_disabled'),
			value_no_value: '0',
			options: ocme.predefopts.collapsed( true ),
			value: [ null ]
		});
		
		_.forEach(['calculate_count', 'hide_inactive_values', 'show_count_badge', 'show_header', 'hide_input', 'live_filter', 'hide_if_one_value', 'display_selected_values_first', 'button_select_deselect_all'], function(v){
			vm.registerField('field:module.setting.conditions.global.' + v, {
				inherit_namespaces: vm.inherit_namespaces,
				value: [ null ],
				options: ocme.predefopts.yes_no( true )
			});
		});
		
		/**
		 * Display
		 */
		vm.registerField('field:module.setting.conditions.global.display', {
			inherit_namespaces: vm.inherit_namespaces,
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			text_no_value: ocme.trans('text_inherit'),
			value_no_value: null,
			options: ocme.predefopts.display(),
			value: [ null ]
		});
		/*vm.registerField('field:module.setting.conditions.global.display', {
			inherit_namespaces: vm.inherit_namespaces,
			value: [ null ],
			options: ocme.predefopts.display( true )
		});*/
		
		/**
		 * Display list of items
		 */
		vm.registerField('field:module.setting.conditions.global.display_list_of_items', {
			inherit_namespaces: vm.inherit_namespaces,
			value: [ null ],
			options: ocme.predefopts.display_list_of_items( true )
		});
		
		/**
		 * Layout
		 */
		vm.registerField('field:module.setting.conditions.global.layout', {
			inherit_namespaces: vm.inherit_namespaces,
			value: [ null ],
			options: ocme.predefopts.layout( true )
		});
		
		/**
		 * Rounding of values
		 */
		vm.registerField('field:module.setting.conditions.global.values_rounding', {
			inherit_namespaces: vm.inherit_namespaces,
			value: [ null ],
			options: ocme.predefopts.values_rounding( true )
		});
		
		/**
		 * Values sort order
		 */
		vm.registerField('field:module.setting.conditions.global.values_sort_order', {
			inherit_namespaces: vm.inherit_namespaces,
			value: [ null ],
			options: ocme.predefopts.values_sort_order( true )
		});
		
		/**
		 * Values sort order type
		 */
		vm.registerField('field:module.setting.conditions.global.values_sort_order_type', {
			inherit_namespaces: vm.inherit_namespaces,
			value: [ null ],
			options: ocme.predefopts.sort_order_type( true )
		});
	}
	
});