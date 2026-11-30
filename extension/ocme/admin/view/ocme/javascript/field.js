/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('vue.mixins.field', function($){
	return {
	
		props: {
			
			name: [ String, Number ],
			
			namespace: String,
			
			value: {
				type: [ String, Number, Array, Object ],
				default: ''
			},
		
			default_value: {
				type: [ String, Number, Array, Object ],
				default: undefined
			},
		
			inherit_namespaces: {
				type: Array,
				default: function(){
					return [];
				}
			}
			
		},
		
		model: {
			prop: 'value',
			event: 'changeValue'
		},

		data: function(){
			return {

				trigger_field_changed_value: true,
				timeout_trigger_field_changed_value: null,
				timeout_trigger_field_initialized: null,
				
				is_modified: false,
				
				initialized: false,
				ready: false,
				
				local_value: null,
				local_props: {},
				local_props_keys: [],
				
				inherit_value: null

			};
		},

		computed: {
			
			ocme: function(){
				return ocme;
			},
			
			namespacePrefix: function(){
				var vm = this;

				return 'field:' + vm.fullName;
			},

			inputName: function(){
				var vm = this;

				return ocme.form.transformName( vm.fullName );
			},

			fullName: function(){
				var vm = this;

				return ( vm.namespace ? vm.namespace + '.' : '' ) + vm.name;
			}
			
		},
	
		watch: {

			//value: function( v, o ) {
				//var vm = this;
				
				//vm.local_value = vm.parseValue( v );
				
				//vm.triggerFieldChangedValue( vm.getValue() );
				
				//console.log(v,o,vm.fullName);
			//},
			
			local_value: function(){
				var vm = this;
				
				vm.triggerFieldChangedValue( vm.getValue() );
			}

		},
		
		created: function(){
			var vm = this;
			
			vm.local_props_keys = _.keys( vm.$options.props );
			
			vm.bindInheritNamespaces();
		},
		
		beforeMount: function(){
			var vm = this;
		
			ocme.eventHub.$on('checkNamespace', function(){
				if( vm.namespace != '' ) {
					ocme.eventHub.$emit('initializeNamespace', vm.namespace);
				}

				ocme.eventHub.$emit( 'module.get', vm.fullName, function( v ){
					if( typeof v == 'undefined' ) {							
						vm.initialized = true;

						ocme.eventHub.$emit('module.set', vm.fullName, vm.getValue());

						//console.log('setModuleSetting', vm.fullName, vm.getValue());
					} else {
						//console.log(vm.fullName, vm.value, v);
					}
				});
			});
		},
		
		mounted: function(){
			var vm = this;
			
			vm.checkInheritValue();
		},

		methods: {			
			
			bindInheritNamespaces: function(){
				var vm = this;
				
				_.forEach(vm.inheritNamespaces( vm.name ), function( name ){
					_.forEach(['setValue', 'changedValue'], function(event){
						if( /^module\./.test( name ) ) {
							ocme.eventHub.$on( event + ':' + name, vm.checkInheritValue);
						} else if( /^global\./.test( name ) && event == 'setValue' ) {
							ocme.eventHub.$on( event + ':' + name, vm.checkInheritValue);
						}
					});
				});
			},
			
			unbindInheritNamespaces: function(){
				var vm = this;
				
				_.forEach(vm.inheritNamespaces( vm.name ), function( name ){
					_.forEach(['setValue', 'changedValue'], function(event){
						if( /^module\./.test( name ) ) {
							ocme.eventHub.$off( event + ':' + name, vm.checkInheritValue);
						} else if( /^global\./.test( name ) && event == 'setValue' ) {
							ocme.eventHub.$off( event + ':' + name, vm.checkInheritValue);
						}
					});
				});
			},
			
			checkInheritValue: function(){
				var vm = this;
				
				vm.inherit_value = vm.inheritValue( vm.name );
			},
			
			finderInheritValue: function(v){
				return v !== null && typeof v != 'undefined';
			},
			
			local: function( key ){
				var vm = this;
				
				if( typeof vm.local_props[key] != 'undefined' ) {
					return vm.local_props[key];
				}
				
				if( typeof vm[key] != 'undefined' ) {
					return vm[key];
				}
				
				return undefined;
			},
			
			inheritNamespaces: function( name, namespace ) {
				var vm = this,
					inherit_namespaces = _.map(vm.local('inherit_namespaces'), function(v){
						if( 
							! _.includes([ 'type', 'status', 'sort_order' ], name) 
								&& 
							(
								v == 'global.conditions' 
									||
								( _.startsWith(v, 'global.conditions') && ! /^global\.conditions(\.[^\.]+)?\.setting/.test( v ) )
							)
						) {
							v += '.setting';
						}
						
						return v;
					});
				
				return ocme.utils().inheritNamespaces( name, inherit_namespaces, namespace );
			},

			inheritValue: function( name, callback, namespace ){
				var vm = this,
					keys = vm.inheritNamespaces( name, namespace ),
					value, i;

				for( i = 0; i < keys.length; i++ ) {
					var key = keys[i];
					
					ocme.eventHub.$emit( 'module.get', key, function( v ){
						value = v;
					});
					
					if( typeof value != 'undefined' ) {
						if( typeof callback == 'function' ) {
							if( callback( value ) ) {
								break;
							}
						} else if( vm.finderInheritValue( value ) ) {
							break;
						}
					}
				}

				return value;
			},
			
			/**
			 * Triggers
			 */
			_triggerFieldChangedValue: function( v ){
				var vm = this;
				
				if( ! vm.trigger_field_changed_value || ! vm.initialized ) {
					return;
				}
				
				vm.is_modified = true;
				
				ocme.eventHub.$emit( 'fieldChangedValue', vm.fullName, typeof v == 'undefined' ? vm.getValue() : v );
			},
			
			triggerFieldChangedValue: function( v ){
				this._triggerFieldChangedValue( typeof v == 'undefined' ? this.getValue() : v );
			},
			
			/**
			 * Verify field value
			 */
			parseValue: function( v ) {
				return v;
			},
			
			/**
			 * Get value
			 */
			getValue: function(){
				return this.local_value;
			},
			
			/**
			 * Helpers
			 */
			
			_lockTriggerFieldChangedValue: function(){
				this.trigger_field_changed_value = false;
			},
			
			_unlockTriggerFieldChangedValue: function(){
				var vm = this;
				
				clearTimeout( vm.timeout_trigger_field_changed_value );
				
				vm.timeout_trigger_field_changed_value = setTimeout(function(){
					vm.trigger_field_changed_value = true;
				}, 100);
			},
			
			_initializeField: function(){
				var vm = this;
				
				if( vm.initialized ) return;
				
				clearTimeout( vm.timeout_trigger_field_initialized );
				
				vm.timeout_trigger_field_initialized = setTimeout(function(){
					vm.initialized = true;
				}, 150);
			}
			
		}
	};
});

ocmeFramework.registerExtension('vue.mixins.field.listeners', function($){
	return {
	
		mounted: function(){
			var vm = this;

			ocme.eventHub.$on(vm.namespacePrefix, vm.listenerSetProps);
			//ocme.eventHub.$on(vm.namespacePrefix + '.setValue', vm.listenerSetValue);
			ocme.eventHub.$on(vm.namespacePrefix + '.resetToDefaultValue', vm.listenerResetToDefaultValue);
			ocme.eventHub.$on('setValue:' + vm.fullName, vm.listenerSetValue);
			
			ocme.eventHub.$emit('registerField', 'field:' + vm.fullName);
		},

		beforeDestroy: function(){
			var vm = this;

			ocme.eventHub.$off(vm.namespacePrefix, vm.listenerSetProps);
			//ocme.eventHub.$off(vm.namespacePrefix + '.setValue', vm.listenerSetValue);
			ocme.eventHub.$off(vm.namespacePrefix + '.resetToDefaultValue', vm.listenerResetToDefaultValue);
			ocme.eventHub.$on('setValue:' + vm.fullName, vm.listenerSetValue);
		},

		methods: {

			/**
			 * Listeners ///////////////////////////////////////////////////////////
			 */

			_listenerSetProps: function( props ) {
				var vm = this;

				_.forEach( props, function( v, k ){
					if( k == 'value' ) {
						vm._listenerSetValue( v );
						vm.default_value = _.isObject( v ) ? JSON.parse( JSON.stringify( v ) ) : v;
					} else if( _.includes( vm.local_props_keys, k ) ) {
						if( k == 'inherit_namespaces' ) {
							vm.unbindInheritNamespaces();
						}
						
						vm.local_props[k] = v;
						
						if( k == 'inherit_namespaces' ) {
							vm.bindInheritNamespaces();
							vm.checkInheritValue();
						}
					} else {
						vm[k] = v;
					}
				});
			},

			_listenerSetValue: function( value ){
				var vm = this;
				
				vm._lockTriggerFieldChangedValue();
				vm.initialized = false;
				vm.local_value = value;//vm.parseValue( _.isObject( value ) ? JSON.parse( JSON.stringify( value ) ) : value );
				vm.is_modified = false;
				vm._unlockTriggerFieldChangedValue();
				
				vm._initializeField();
			},
			
			_listenerResetToDefaultValue: function(){
				var vm = this;
				
				if( typeof vm.local('default_value') == 'undefined' ) {
					return;
				}
				
				//vm._lockTriggerFieldChangedValue();
				//vm.initialized = false;
				vm.ready = false;
				vm.local_value = _.isObject( vm.local('default_value') ) ? JSON.parse( JSON.stringify( vm.local('default_value') ) ) : vm.local('default_value');
				vm.is_modified = false;
				//vm._unlockTriggerFieldChangedValue();
			},

			listenerSetProps: function( props ) {
				this._listenerSetProps( props );
			},

			listenerSetValue: function( value ){
				this._listenerSetValue( value );
			},
			
			listenerResetToDefaultValue: function(){
				this._listenerResetToDefaultValue();
			}
		}
	};
});