/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('vue.mixins.f-condition', function($){
	return {
		
		props: {
			
			busy: [ String, Boolean ],

			b64config: String,
			
			users: Array,
			
			b64data: String,
			
			module_config: Object,
			
			with_search_button: Boolean,
			
			with_button_select_deselect_all: Boolean,
			
			isMounted: Boolean

		},
	
		data: function(){
			var vm = this,
				config = JSON.parse( ocme.b64.decode( vm.b64config ) );
				
			return {
				
				id: null,

				config: config,

				data: JSON.parse( ocme.b64.decode( vm.b64data ) ),
				
				module_id: null,

				opened: _.get(config, 'setting.mode') == 'dropdown' ? false : ! _.includes( _.get(config, 'setting.collapsed'), ocme.filter.get('device') ),
				
				lockClosing: false,
				
				value: '',
			
				deleting: [],

				applying: [],
				
				values: [],
				
				changed: false,
				
				sync: null,

				detectChanges: {
					value: undefined,
					timeout: null
				}

			};
		},
		
		computed: {
			
			firstValue: function(){
				return null;
			},
			
			restValues: function(){
				return null;
			},
			
			itself: function(){
				var vm = this;
				
				return vm.$filter.getConditionFilters(vm);
			},
			
			params: function(){
				var vm = this,
					vtype = vm.getConfig('vtype'),
					params = {
						condition_between_values: vm.getConfig('setting.condition_between_values')
					};
				
				switch( vtype ) {
					case 'property' :
					case 'base_attribute' : {
						params.name = vm.getConfig('name');

						break;
					}
					case 'attribute' :
					case 'option' :
					case 'filter_group' : {
						params.name = vtype=='filter_group'?'filter':vtype;
						params.id = vm.getConfig('vid');
						params.type = vm.getConfig('type');
						
						if( vm.hasConfig('values_type') ) {
							params.values_type = vm.getConfig('values_type');
						}
						
						if( vtype == 'option' ) {
							params.option_type = vm.getConfig('option_type');
						}
						
						break;
					}
				}
				
				if( ! params.hasOwnProperty('values_type') ) {
					if( vm.getConfig('type') == 'range' && params.name != 'price' ) {
						params.type = vm.getConfig('type');
						params.values_type = vm.getConfig('values_rounding') == 'integer' ? 'integer' : 'float';
					} else if( _.contains(['text','search'], vm.getConfig('type') ) ) {
						params.type = 'text';
					}
				}
				
				return params;
			},
			
			paramKeyName: function(){
				var vm = this,
					parts = [];
				
				switch( vm.getConfig('vtype') ) {
					case 'base_attribute' :
					case 'property' : return vm.getConfig('name');
					default : return vm.getConfig('vtype') + '_' + vm.getConfig('vid');
				}
				
				return parts.join('_');
			},
			
			extraParams: function(){
				return null;
			},
			
			activeValues: function(){
				var vm = this,
					filter = vm.$filter.getConditionFilters( vm );

				this.applying;
				this.deleting;
					
				if( typeof filter == 'undefined' ) {
					return [];
				}
				
				return filter.values;
			},
			
			hasActiveValues: function(){
				return this.activeValues.length > 0;
			},
			
			hasSoftActiveValues: function(){
				var vm = this;

				return vm.activeValues.length > 0 || vm.deleting.length > 0 || vm.applying.length;
			},
			
			refreshDelay: function(){
				var vm = this;
				
				if( _.get(vm.module_config, 'refresh.mode') == 'with_delay' ) {
					return parseInt( _.get(vm.module_config, 'refresh.delay') );
				}
				
				return 0;
			}
			
		},
	
		watch: {

			opened: function(v){
				var vm = this;

				if( vm.isDropdown() ) {
					jQuery(vm.$el)[v?'addClass':'removeClass']('ocme-mfp-f-mode-dropdown-opened');
				} else {
					jQuery(vm.$el)[v?'removeClass':'addClass']('ocme-mfp-f-collapsed');
				}
			},
			
			busy: function(v){
				var vm = this;
				
				if( ! v && vm.lockClosing ) {
					vm.lockClosing = false;
				}
			},

			value: function(v, o){
				var vm = this;

				if( vm.detectChanges.value === v ) return;

				vm.detectChanges.value = v;

				clearTimeout(vm.detectChanges.timeout);

				vm.detectChanges.timeout = setTimeout(function(){
					ocme.eventHub.$emit('module.changed', vm.module_id, vm.params);
				}, 5);
			},
		
			values: function(v){
				var vm = this;

				if( vm.sync == 'master' ) {
					vm.eachSyncCondition(function(condition){
						condition.values = v;
					});
				}
			},
			
			applying: function(v, o){
				var vm = this;
				
				if( v.length ) {
					vm.lockClosing = true;
				}
			
				if( vm.sync == 'master' ) {
					vm.eachSyncCondition(function(condition){
						condition.applying = v;
					});
				}

				_.each(o, function(v){
					if( ! _.contains(vm.values, v+'') ) {
						vm.values.push( v+'' );
					}
				});
				
				vm.changed = true;
			},
			
			deleting: function(v, o){
				var vm = this;
				
				if( vm.length ) {
					vm.lockClosing = true;
				}
			
				if( vm.sync == 'master' ) {
					vm.eachSyncCondition(function(condition){
						condition.deleting = v;
					});
				}

				_.each(o, function(v){
					vm.values = _.without(vm.values, v+'');
				});
				
				vm.changed = true;
			}

		},
	
		mounted: function(){
			var vm = this;

			vm.$emit('register-condition', vm);
		},
		
		methods: {
			
			is: function( data ) {
				var vm = this;
				
				for( var i in data ) {
					if( vm.getConfig(i) != data[i] && typeof vm.getConfig(i) != 'undefined' ) {
						return false;
					}
				}
				
				return true;
			},
			
			updateData: function( data ){
				var vm = this;
			},
			
			isActiveFilter: function(){
				var vm = this,
					filter = vm.$filter.getConditionFilters( vm );
				
				if( typeof filter == 'undefined' ) {
					return false;
				}
				
				return filter.values.length > 0;
			},
			
			isActiveFilterValue: function( value ) {
				var vm = this,
					filter = vm.$filter.getConditionFilters( vm );
					
				if( typeof filter == 'undefined' ) {
					return false;
				}
				
				return _.contains( filter.values, value.id+'' );
			},
			
			canBeActiveFilterValue: function( value ) {
				var vm = this;
				
				return value.total_with_conditions === null || value.total_with_conditions;
			},
			
			eachSameCondition: function( fn ){
				var vm = this;
				
				_.each(vm.sameConditions(), fn);
			},
			
			sameConditions: function(){
				var vm = this;
				
				return _.filter( vm.$filter.conditions, { params: vm.params } ).filter(function(v){
					return v.id != vm.id;
				});
			},
			
			createBasicRequestData: function( params, module_id ){
				var vm = this,
					key = 'condition_'+(vm.hasConfig('condition_id')?'id':'type'),
					data = vm.$filter.createRequestData( params||{}, module_id );
			
				if( vm.$filter.uri.hasQuery( ocme.config('filter.seo.url_parameter_name') ) ) {
					var query = vm.$filter.uri.query( true );
					
					data[ocme.config('filter.seo.url_parameter_name')] = query[ocme.config('filter.seo.url_parameter_name')];
				}

				_.forEach(['id', 'vid', 'vtype'], function(k){
					if( vm.getConfig(k) ) {
						data['ocmef_' + k] = vm.getConfig(k);
					}
				});

				data['ocmef_' + key] = vm.getConfig(key);
				
				return data;
			},
			
			getConfig: function( key, defaultValue ){
				return _.get(this.config, key, defaultValue);
			},
			
			hasConfig: function( key ){
				return _.has(this.config, key);
			},
			
			setConfig: function( key, value ){
				_.set(this.config, key, value);
			},
			
			getData: function( key, defaultValue ){
				return _.get(this.data, key, defaultValue);
			},
			
			hasData: function( key ){
				return _.has(this.data, key);
			},
			
			setData: function( key, value ){
				_.set(this.data, key, value);
			},
			
			isDropdown: function(){
				var vm = this;

				return vm.getConfig('setting.mode') == 'dropdown';
			},

			toggleOpen: function(){
				var vm = this;
				
				if( vm.lockClosing ) return;

				if( ! vm.opened ) {
					document.body.click();
				}

				vm.opened = ! vm.opened;
			},
		
			close: function(){
				var vm = this;
				
				if( ! vm.opened || ! vm.isDropdown() || vm.lockClosing ) {
					return;
				}

				vm.opened = false;
			},
			
			applyFilters: function(){
				var vm = this;
				
				vm.$emit('apply-filters');
			},
			
			softReset: function(){
				var vm = this;
				
				vm.reset();
			},
		
			reset: function( opts ){
				var vm = this;

				vm.$emit('change', vm.id, [], _.extend({
					refresh: false
				}, opts||{}));
			},
			
			resetAndRefresh: function(){
				var vm = this;
				
				vm.reset();
				vm.$emit('refresh');
			},
			
			softResetAndRefresh: function(){
				var vm = this;
				
				vm.softReset();
				vm.$emit('refresh');
			},
			
			lazyApplyFilters: ocme.debounce(function(e){
				var vm = this;
				
				vm.applyFilters();
			}, 100),
			
			////////////////////////////////////////////////////////////////////
			
			validStatus( status ) {
				switch( status ) {
					case 'customers' : {
						return _.find(this.users, function(v){
							return _.contains(['customer', 'user'], v);
						}) != null;
					}
					case 'guests' : {
						return ! this.validstatus('customers');
					}
					case 'admin' : {
						return _.contains(this.users, 'user');
					}
				}

				return status == '1';
			},
			
			isTextInput: function() {
				return _.includes( [ 'text', 'search' ], this.getConfig('type') );
			},
	
			withAutocomplete: function() {
				return this.validStatus( this.getConfig('setting.autocomplete.status') ) && this.isTextInput();
			},
	
			withAutocompleteCalculateCount: function() {
				return this.getConfig('setting.autocomplete.calculate_count') == '1' && this.withAutocomplete();
			},

			withAutocompleteShowCountBadge: function() {
				return this.getConfig('setting.autocomplete.show_count_badge') == '1' && this.withAutocompleteCalculateCount();
			}
		}
		
	};
});