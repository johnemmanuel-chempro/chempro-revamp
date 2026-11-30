/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerHelper('ocme.btn-group.label', function(){
	return {
	
		template: '<span v-html="label"></span>',

		props: [ 'option', 'inherit_value', 'options', 'name', 'text_no_value', 'value_no_value', 'text_inherit' ],

		computed: {

			label: function(){
				var vm = this,
					label = vm.option.label,
					options, inherit;

				if( vm.option.value === null && typeof vm.inherit_value != 'undefined' ) {
					inherit = _.isArray( vm.inherit_value ) ? vm.inherit_value : [ vm.inherit_value ];

					if( vm.text_inherit ) {
						options = [ vm.text_inherit ];
					} else {
						options = _.map(_.filter( vm.options, function(o){
							for( var i = 0; i < inherit.length; i++ ) {
								if( inherit[i] == o.value ) {
									return true;
								}
							}

							return false;
						}), function(o){
							return o.label;
						});

						for( var i = 0; i < inherit.length; i++ ) {
							if( inherit[i] == vm.value_no_value ) {
								options.push( vm.text_no_value );
							}
						}
					}

					if( options.length ) {
						label += ' (' + options.join(', ') + ')';
					}
				}

				return label;
			}

		}

	};
});

Vue.component('ocme-btn-group', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	components: {
		'ocme-btn-group-label': ocmeFramework.helper('ocme.btn-group.label')
	},
	
	template: 
		'<div class="btn-group" v-if="options.length">' +
			'<button type="button" :class="optionClass()" v-on:click="selectOption()" v-if="! allowedNoValue && type == \'checkbox\'">' +
				'<input v-if="type==\'checkbox\'" type="checkbox" :name="inputName" v-model="local_value" class="hidden" value="valueNoValue">' +
				'<input v-if="type==\'radio\'" type="radio" :name="inputName" v-model="local_value" class="hidden" value="valueNoValue">' +
				'<span v-if="local(\'inputs\')" class="d-inline-block pr-5">' +
					'<i :class="{ \'ocme-fa ocme-fa-lg ocme-fa-check-square\': isSelected(), \'ocme-far ocme-fa-lg ocme-fa-square\': ! isSelected() }"></i>' +
				'</span>' +
				'<ocme-btn-group-label :text_inherit="text_inherit" :option="{ label: textNoValue, value: valueNoValue }" :inherit_value="inherit_value" :options="options" :name="name" />' +
			'</button>' +
			'<button type="button" :class="optionClass( option )" v-for="option in options" v-on:click="selectOption( option )">' +
				'<input v-if="type==\'checkbox\'" type="checkbox" :name="inputName" :value="option.value" v-model="local_value" class="hidden">' +
				'<input v-if="type==\'radio\'" type="checkbox" :name="inputName" :value="option.value" v-model="local_value" class="hidden">' +
				'<span v-if="local(\'inputs\')" class="d-inline-block pr-5">' +
					'<i :class="{ \'ocme-fa ocme-fa-lg ocme-fa-check-square\': isSelected( option.value ), \'ocme-far ocme-fa-lg ocme-fa-square\': ! isSelected( option.value ) }"></i>' +
				'</span>' +
				'<span v-if="option.icon" class="d-inline-block pl-5 pr-5">' +
					'<i :class="option.icon"></i>' +
				'</span>' +
				'<ocme-btn-group-label :text_inherit="text_inherit" :option="option" :inherit_value="inherit_value" :options="options" :name="name" :text_no_value="textNoValue" :value_no_value="valueNoValue" />' +
				'<span v-if="option.right_icon" class="d-inline-block pl-5">' +
					'<i :class="option.right_icon"></i>' +
				'</span>' +
			'</button>' +
		'</div>',

	props: {
		
		text_no_value: {
			type: String,
			default: ocme.trans('text_all')
		},
		
		text_inherit: {
			type: String,
			default: null
		},
		
		value_no_value: {
			type: String,
			default: ''
		},
		
		type: {
			type: String,
			default: 'radio'
		},
		
		size: {
			type: String,
			default: ''
		},
		
		allowed_no_value: {
			type: [ String, Boolean ],
			default: 'auto'
		},
		
		/**
		 * [ auto, empty, first ]
		 */
		if_no_value: {
			type: String,
			default: 'auto'
		},
		
		inputs: {
			type: Boolean,
			default: false
		},
		
		default_value: {
			type: Array,
			default: function() {
				return [];
			}
		},
			
		value: {
			type: Array,
			default: function(){
				return [];
			}
		},
		
		with_inherit: {
			type: Boolean,
			default: false
		}
		
	},

	data: function(){
		return {
			
			options: [],
			
			checkedNames: []
			
		};
	},
	
	computed: {
		
		valueNoValue: function(){
			return this.local('value_no_value');
		},
		
		textNoValue: function(){
			var vm = this;
			
			return vm.local('text_no_value');
		},
		
		inputName: function(){
			var vm = this,
				parts = [];
			
			if( vm.namespace ) {
				parts.push( vm.namespace );
			}
			
			parts.push( vm.name );
			
			if( vm.type == 'checkbox' ) {
				parts.push( '' );
			}
			
			return ocme.form.transformName( parts.join('.') );
		},
		
		ifNoValue: function(){
			var vm = this;
			
			if( vm.local('if_no_value') == 'auto' ) {
				if( vm.local('default_value') !== undefined ) {
					return 'default';
				}
				
				if( vm.type == 'checkbox' ) {
					return 'all';
				}
				
				return 'first';
			}
			
			return vm.local('if_no_value');
		},
		
		allowedNoValue: function(){
			var vm = this;
			
			return vm.local('allowed_no_value') == 'auto' ? vm.local('type') == 'checkbox' : vm.local('allowed_no_value');
		}
	
	},

	methods: {
			
		/**
		 * Verify field value
		 */
		parseValue: function( v ){
			if( ! _.isArray( v ) ) {
				v = [];
			}
			
			return v;
		},
			
		/**
		 * Get value
		 */
		getValue: function(){
			var vm = this;
			
			if( vm.local_value === null || ! vm.local_value.length ) {
				return null;
			}
			
			if( vm.local('type') == 'radio' ) {
				return vm.local_value[0];
			}
			
			if( vm.local_value.length == 1 && vm.local_value[0] === null ) {
				return null;
			}
			
			return vm.local_value;
		},
		
		/**
		 * Listeners ///////////////////////////////////////////////////////////
		 */
		
		listenerSetProps: function( props ) {
			var vm = this,
				value;
			
			if( props.hasOwnProperty( 'value' ) ) {
				value = props.value;
				
				props = _.pickBy( props, function(v,k){
					return k != 'value';
				});
			}

			vm._listenerSetProps( props );
			
			if( typeof value != 'undefined' ) {
				vm.listenerSetValue( value );
				
				vm.local_props.default_value = value;
			}
			
			vm.checkValues();
		},
		
		listenerSetValue: function( value ){
			var vm = this;
			
			if( ! _.isArray( value ) ) {				
				if( vm.options.length ) {
					value = _.findIndex( vm.options, function(o){ return o.value == value; } ) > -1 ? [ value ] : [];
				} else {
					value = [ value ];
				}
			}
			
			vm._listenerSetValue( value );
			
			vm.checkValues();
		},
		
		////////////////////////////////////////////////////////////////////////
		
		selectOption: function( option ){
			var vm = this,
				value;
			
			if( option && option.disabled ) {
				return;
			}
			
			if( typeof option == 'undefined' ) {
				value = [ vm.valueNoValue ];
			} else if( vm.isSelected( option.value ) ) {
				if( vm.allowedNoValue || vm.type == 'checkbox' ) {
					value = _.filter(vm.local_value, function(v){
						return v != option.value;
					});
				}
			} else if( vm.type == 'radio' ) {
				value = [ option.value ];
			} else {
				value = option.single ? [] : _.reject(vm.local_value, function(v){
					var o = _.find( vm.options, { value: v } );

					return v == vm.valueNoValue || v === null || ( o && o.single );
				});

				value.push( option.value );
			}
			
			if( typeof value == 'undefined' ) return;
			
			vm.local_value = value;
				
			vm.checkValues();
		},
		
		checkValues: function(){
			var vm = this,
				values;
			
			if( ! _.isArray( vm.local_value ) ) {
				vm.local_value = _.findIndex( vm.options, function(o){ o.value == vm.local_value; } ) > -1 ? [ vm.local_value ] : [];
			}
			
			values = _.reject( vm.local_value, function(v){
				var option = _.find(vm.options, { value: v });
				
				if( option && option.disabled ) {
					return true;
				}
				
				return false;
			});
			
			if( vm.local_value.length != values.length ) {
				vm.local_value = values;
			}
			
			if( vm.local_value.length ) {
				return;
			}
			
			if( vm.allowedNoValue ) {
				return;
			}
			
			if( vm.ifNoValue == 'all' ) {
				_.forEach( vm.options, function( o ){
					vm.local_value.push( o.value );
				});
			} else if( vm.ifNoValue == 'first' ) {
				vm.local_value.push( _.first( vm.options ).value );
			} else if( vm.ifNoValue == 'empty' ) {
				vm.local_value = [ vm.valueNoValue ];
			} else {
				vm.selectDefaultValue();
			}
		},
		
		selectDefaultValue: function(){
			var vm = this;
			
			vm.local_value = _.map(_.filter( vm.options, function( o ){
				if( _.isArray( vm.local('default_value') ) ) {
					return _.findIndex( vm.local('default_value'), function( v ){
						return v == o.value;
					}) > -1;
				}

				return o.value == vm.local('default_value');
			}), function( o ){
				return o.value;
			});
		},
		
		isSelected: function( value ){
			var vm = this;
			
			if( typeof value == 'undefined' ) {
				value = vm.valueNoValue;
			}
			
			return _.findIndex( vm.local_value, function( v ){
				return v == value;
			}) > -1;
		},
		
		displayTab: function( e ) {
			var vm = this,
				tab = jQuery(e.target).attr('href').split('#')[1];

			vm.tab = tab;
		},
		
		optionClass: function( option ){
			var vm = this,
				cls = [ 'btn' ],
				disabled = option && option.disabled;
			
			if( vm.local('size') != '' ) {
				cls.push('btn-' + vm.local('size'));
			}
			
			if( ( typeof option == 'undefined' && vm.isSelected() ) || ( option && vm.isSelected( option.value ) ) ) {
				if( option && option.active_class ) {
					cls.push( option.active_class );
				} else {
					cls.push( 'btn-primary' );
				}
				cls.push( 'active' );
			} else {
				cls.push( 'btn-default' );
			}
			
			if( option && option.value === null && typeof vm.inherit_value != 'undefined' ) {
				var inherit_option = _.find(vm.options, { value: vm.inherit_value });
				
				if( inherit_option && typeof inherit_option.disabled != 'undefined' ) {
					disabled = inherit_option.disabled;
				}
			}
			
			if( disabled ) {
				cls.push( 'disabled' );
			}
			
			return cls.join(' ');
		}
		
	}
	
});