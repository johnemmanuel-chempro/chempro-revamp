/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerHelper('ocme-status-state', function(){
	return {
		template: '<span v-html="state"></span>',

		props: {
			namespace: String,

			names: Array,
			
			ignore_values: {
				type: Array,
				default: function(){
					return [];
				}
			},
			
			mode: {
				type: String,
				default: 'counts'
			}
		},

		data: function(){
			return {
				state: ''
			};
		},

		created: function(){
			var vm = this;

			_.forEach(vm.names, function( name ){
				ocme.eventHub.$on('setValue:' + vm.namespace + '.' + name, vm.refresh);
				ocme.eventHub.$on('changedValue:' + vm.namespace + '.' + name, vm.refresh);
			});
		},

		destroyed: function(){
			var vm = this;

			_.forEach(vm.names, function( name ){
				ocme.eventHub.$off('setValue:' + vm.namespace + '.' + name, vm.refresh);
				ocme.eventHub.$off('changedValue:' + vm.namespace + '.' + name, vm.refresh);
			});
		},

		methods: {

			refresh: function(){
				var vm = this,
					counts = [];

				_.forEach( vm.names, function( name ){
					ocme.eventHub.$emit('module.get', vm.namespace + '.' + name, function( val ){
						if( _.isArray( val ) ) {
							var count = _.filter(val, function(v){
								return ! _.contains(vm.ignore_values, v);
							}).length;

							if( count ) {
								counts.push( count );
							}
						} else if( val !== '' && val !== null && ! _.contains(vm.ignore_values, val) ) {
							counts.push( 1 );
						}
					});
				});
				
				if( counts.length ) {
					switch( vm.mode ) {
						case 'counts' : vm.state = ' (' + counts.join('/') + ')'; break;
						case 'if_any' : vm.state = ' (*)'; break;
					}
				} else {
					vm.state = '';
				}
			}
			
		}
	};
});

Vue.component('ocme-status', {
	
	components: {
		'ocme-status-state' : ocmeFramework.helper('ocme-status-state')
	},
	
	template: '<div class="ocme-status">' +
		'<ul class="nav nav-tabs fs-12">' +
			'<li :class="{active: tab == \'general\' }">' +
				'<a v-on:click.prevent.stop="displayTab" href="#general" class="pt-5 pb-5 pl-10 pr-10">' +
					'<span>' + ocme.trans('text_general') + '</span>' +
				'</a>' +
			'</li>' +
			'<li :class="{active: tab == \'show_in_categories\' }">' +
				'<a v-on:click.prevent.stop="displayTab" href="#show_in_categories" class="pt-5 pb-5 pl-10 pr-10">' +
					'<span :class="{\'text-strike\': !is_selected_category_layout }">' + ocme.trans('text_show_in_categories') + '<ocme-status-state :namespace="namespace" :names="[ \'show_in_categories\' ]" v-show="is_selected_category_layout" /></span>' +
				'</a>' +
			'</li>' +
			'<li :class="{active: tab == \'hide_in_categories\' }">' +
				'<a v-on:click.prevent.stop="displayTab" href="#hide_in_categories" class="pt-5 pb-5 pl-10 pr-10">' +
					'<span :class="{\'text-strike\': !is_selected_category_layout }">' + ocme.trans('text_hide_in_categories') + '<ocme-status-state :namespace="namespace" :names="[ \'hide_in_categories\' ]" v-show="is_selected_category_layout" /></span>' +
				'</a>' +
			'</li>' +
			'<li :class="{active: tab == \'manufacturers\' }">' +
				'<a v-on:click.prevent.stop="displayTab" href="#manufacturers" class="pt-5 pb-5 pl-10 pr-10">' +
					'<span :class="{\'text-strike\': !is_selected_manufacturer_layout }">' + ocme.trans('text_manufacturers') + '<ocme-status-state :namespace="namespace" :names="[ \'show_in_manufacturers\', \'hide_in_manufacturers\' ]" v-show="is_selected_manufacturer_layout" /></span>' +
				'</a>' +
			'</li>' +
			'<li :class="{active: tab == \'device\' }">' +
				'<a v-on:click.prevent.stop="displayTab" href="#device" class="pt-5 pb-5 pl-10 pr-10">' +
					'<span>' + ocme.trans('text_device') + '<ocme-status-state :namespace="namespace" :names="[ \'devices\' ]" :ignore_values="[ \'-1\' ]" /></span>' +
				'</a>' +
			'</li>' +
			'<li :class="{active: tab == \'customer_groups\' }">' +
				'<a v-on:click.prevent.stop="displayTab" href="#customer_groups" class="pt-5 pb-5 pl-10 pr-10">' +
					'<span>' + ocme.trans('text_customer_groups') + '<ocme-status-state :namespace="namespace" :names="[ \'customer_groups\' ]" /></span>' +
				'</a>' +
			'</li>' +
			'<li :class="{active: tab == \'stores\' }">' +
				'<a v-on:click.prevent.stop="displayTab" href="#stores" class="pt-5 pb-5 pl-10 pr-10">' +
					'<span>' + ocme.trans('text_stores') + '<ocme-status-state :namespace="namespace" :names="[ \'stores\' ]" /></span>' +
				'</a>' +
			'</li>' +
			'<li :class="{active: tab == \'schedule\' }">' +
				'<a v-on:click.prevent.stop="displayTab" href="#schedule" class="pt-5 pb-5 pl-10 pr-10">' +
					'<span>' + ocme.trans('text_schedule') + '<ocme-status-state mode="if_any" :namespace="namespace" :names="[ \'start_date\', \'end_date\' ]" /></span>' +
				'</a>' +
			'</li>' +
		'</ul>' +
		'<div class="tab-content">' +
			'<div :class="{\'tab-pane\': true, active: tab == \'general\'}">' +
				'<ocme-btn-group name="status" :namespace="namespace"></ocme-btn-group>' +
			'</div>' +
			'<div :class="{\'tab-pane\': true, active: tab == \'show_in_categories\'}">' +
				'<div v-show="!is_selected_category_layout" class="bg-warning p-3 pl-5 pr-5 d-inline-block">' + ocme.trans('text_please_select_layout_to_use_this_feature', { layout: ocme.trans('text_category') }) + '</div>' +
				'<ocme-tree :display_selected_nodes="true" name="show_in_categories" :namespace="namespace" v-show="is_selected_category_layout"></ocme-tree>' +
				'<div class="form-group form-group-sm pb-0">' +
					'<label class="control-label col-lg-2">' +
						ocme.trans('text_with_children') +
					'</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group :namespace="namespace" size="sm" name="show_in_categories_with_children" type="radio"></ocme-btn-group>' +
					'</div>' +
				'</div>' +
			'</div>' +
			'<div :class="{\'tab-pane\': true, active: tab == \'hide_in_categories\'}">' +
				'<div v-show="!is_selected_category_layout" class="bg-warning p-3 pl-5 pr-5 d-inline-block">' + ocme.trans('text_please_select_layout_to_use_this_feature', { layout: ocme.trans('text_category') }) + '</div>' +
				'<ocme-tree :display_selected_nodes="true" name="hide_in_categories" :namespace="namespace" v-show="is_selected_category_layout"></ocme-tree>' +
				'<div class="form-group form-group-sm pb-0">' +
					'<label class="control-label col-lg-2">' +
						ocme.trans('text_with_children') +
					'</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group :namespace="namespace" size="sm" name="hide_in_categories_with_children" type="radio"></ocme-btn-group>' +
					'</div>' +
				'</div>' +
			'</div>' +
			'<div :class="{\'tab-pane\': true, active: tab == \'manufacturers\'}">' +
				'<div v-show="!is_selected_manufacturer_layout" class="bg-warning p-3 pl-5 pr-5 d-inline-block">' + ocme.trans('text_please_select_layout_to_use_this_feature', { layout: ocme.trans('text_manufacturer_info') }) + '</div>' +
				'<ul v-show="is_selected_manufacturer_layout" class="nav nav-tabs fs-12">' +
					'<li :class="{active: tab2 == \'show_in_manufacturers\' }">' +
						'<a v-on:click.prevent.stop="displayTab2" href="#show_in_manufacturers" class="pt-5 pb-5 pl-10 pr-10">' +
							'<span>' + ocme.trans('text_show_in_manufacturers') + '<ocme-status-state :namespace="namespace" :names="[ \'show_in_manufacturers\' ]" /></span>' +
						'</a>' +
					'</li>' +
					'<li :class="{active: tab2 == \'hide_in_manufacturers\' }">' +
						'<a v-on:click.prevent.stop="displayTab2" href="#hide_in_manufacturers" class="pt-5 pb-5 pl-10 pr-10">' +
							'<span>' + ocme.trans('text_hide_in_manufacturers') + '<ocme-status-state :namespace="namespace" :names="[ \'hide_in_manufacturers\' ]" /></span>' +
						'</a>' +
					'</li>' +
				'</ul>' +
				'<div v-show="is_selected_manufacturer_layout" class="tab-content">' +
					'<div :class="{\'tab-pane\': true, active: tab2 == \'show_in_manufacturers\'}">' +
						'<ocme-tree name="show_in_manufacturers" :namespace="namespace"></ocme-tree>' +
					'</div>' +
					'<div :class="{\'tab-pane\': true, active: tab2 == \'hide_in_manufacturers\'}">' +
						'<ocme-tree name="hide_in_manufacturers" :namespace="namespace"></ocme-tree>' +
					'</div>' +
				'</div>' +
			'</div>' +
			'<div :class="{\'tab-pane\': true, active: tab == \'device\'}">' +
				'<ocme-btn-group name="devices" type="checkbox" :namespace="namespace"></ocme-btn-group>' +
			'</div>' +
			'<div :class="{\'tab-pane\': true, active: tab == \'customer_groups\'}">' +
				'<ocme-tree name="customer_groups" :namespace="namespace"></ocme-tree>' +
			'</div>' +
			'<div :class="{\'tab-pane\': true, active: tab == \'stores\'}">' +
				'<ocme-tree name="stores" :namespace="namespace"></ocme-tree>' +
			'</div>' +
			'<div :class="{\'tab-pane\': true, active: tab == \'schedule\'}">' +
				'<div class="col-lg-3">' +
					'<ocme-datepicker :namespace="namespace" name="start_date" placeholder="' + ocme.trans('text_start_date') + '" />' +
					'<div class="pull-right pt-6 hidden-xs hidden-sm hidden-md">-</div>' +
				'</div>' +
				'<div class="col-lg-3">' +
					'<ocme-datepicker :namespace="namespace" name="end_date" placeholder="' + ocme.trans('text_end_date') + '" />' +
				'</div>' +
			'</div>' +
		'</div>' +
	'</div>',

	props: {
		
		namespace: String,
		
		module: Object,
		
		config: Object
		
	},

	data: function(){
		return {
			
			tab: '',
			tab2: '',
			
			is_selected_category_layout: true,
			is_selected_manufacturer_layout: true,
			counts: {}
			
		};
	},
	
	computed: {
		
		namespacePrefix: function(){
			var vm = this;
			
			return 'field:' + vm.namespace;
		}
	
	},
	
	created: function(){
		var vm = this;
		
		vm.handleReset();
	},
	
	mounted: function(){
		var vm = this;
		
		ocme.eventHub.$on(vm.namespacePrefix, vm.listenerSetProps);
		
		/**
		 * Status
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.status', {
			allowed_no_value: false,
			options: ocme.predefopts.status( true )
		});
		
		_.forEach(['show_in_categories', 'hide_in_categories'], function(v){
			ocme.eventHub.$emit('field:' + vm.namespace + '.' + v + '_with_children', {
				inherit_namespaces: [ 'global.conditions' ],
				value: [ '0' ],
				options: ocme.predefopts.yes_no()
			});
		});
		
		/**
		 * Device
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.devices', {
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			value_no_value: null,
			options: ocme.predefopts.devices(),
			value: [ null ]
		});
		
		_.forEach(['setValue', 'changedValue'], function( event ){
			ocme.eventHub.$on( event + ':' + vm.namespace + '.layouts', vm.checkLayouts);
		});
		
		ocme.eventHub.$on('module.reset', vm.handleReset);
	},
	
	beforeDestroy: function(){
		var vm = this;
		
		ocme.eventHub.$off(vm.namespacePrefix, vm.listenerSetProps);
		
		_.forEach(['setValue', 'changedValue'], function( event ){
			ocme.eventHub.$off( event + ':' + vm.namespace + '.layouts', vm.checkLayouts);
		});
		
		ocme.eventHub.$on('module.reset', vm.handleReset);
	},

	methods: {
		
		/**
		 * Listeners ///////////////////////////////////////////////////////////
		 */
		
		listenerSetProps: function( props ) {
			var vm = this;
			
			_.forEach( props, function( v, k ){
				if( typeof vm[k] != 'undefined' ) {
					vm[k] = v;
				}
			});
		},
		
		////////////////////////////////////////////////////////////////////////
		
		handleReset: function(){
			var vm = this;
			
			vm.tab = 'general';
			vm.tab2 = 'show_in_manufacturers';
		},
		
		checkLayouts: function( value, key ){
			var vm = this;
			
			setTimeout(function(){
				if( ! vm.config.hasOwnProperty('layouts') ) return;
				
				_.forEach(['category', 'manufacturer'], function(v){
					if( vm.config.layouts.hasOwnProperty(v) ) {
						vm['is_selected_' + v + '_layout'] = false;

						for( var i = 0; i < vm.config.layouts[v].length; i++ ) {
							for( var j = 0; j < value.length; j++ ) {
								if( value[j] == vm.config.layouts[v][i] ) {
									vm['is_selected_' + v + '_layout'] = true;

									break;
								}
							}
						}
					} else {
						vm['is_selected_' + v + '_layout'] = true;
					}
				});
			}, 10);
		},
		
		displayTab: function( e ) {
			var vm = this,
				tab = jQuery(e.currentTarget).attr('href').split('#')[1];

			vm.tab = tab;
		},
		
		displayTab2: function( e ) {
			var vm = this,
				tab = jQuery(e.currentTarget).attr('href').split('#')[1];

			vm.tab2 = tab;
		}
		
	}
	
});