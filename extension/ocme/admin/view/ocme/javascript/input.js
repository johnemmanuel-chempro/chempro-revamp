/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-input', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	template: '<input :type="local(\'type\')" :class="local(\'input_class\')" ref="input" v-model.lazy="local_value" :name="inputName" :step="local(\'step\')" :min="local(\'min\')" :max="local(\'max\')" :placeholder="dynamicPlaceholder" />',

	props: {
		
		type: {
			type: String,
			default: 'text'
		},
		
		vtype: {
			type: String,
			default: 'text'
		},
		
		step: {
			type: Number,
			default: undefined
		},
		
		min: {
			type: Number,
			default: undefined
		},
		
		max: {
			type: Number,
			default: undefined
		},
		
		input_class: {
			type: String,
			default: 'form-control'
		},
		
		placeholder: {
			type: String,
			default: undefined
		}
		
	},
	
	computed: {
		
		dynamicPlaceholder: function(){
			var vm = this;
			
			if( typeof vm.inherit_value != 'undefined' ) {
				return vm.inherit_value;
			}
			
			return vm.local('placeholder');
		}
		
	},
	
	watch: {
		
		local_value: function(v, o){
			var vm = this;
			
			if( [ 'number', 'integer' ].includes( vm.vtype ) ) {
				if( v !== '' ) {
					if( ! vm.validate( v ) ) {
						v = vm.validate( o ) ? o : '';
					}
					
					if( typeof vm.min != 'undefined' && v < vm.min ) {
						v = vm.min;
					} else if( typeof vm.max != 'undefined' && v > vm.max ) {
						v = vm.max;
					}
					
					vm.local_value = v;
				}
			}
		}
		
	},
	
	methods: {
		
		finderInheritValue: function(v){
			return v !== '' && v !== null && typeof v !== 'undefined';
		},
		
		getValue: function(){
			return this.local_value === '' ? null : this.local_value;
		},
		
		validate: function( v ){
			var vm = this;
			
			if( [ 'integer' ].includes( vm.vtype ) && v != parseInt( v ) ) {
				return false;
			}
			
			if( [ 'number' ].includes( vm.vtype ) && v != parseFloat( v ) ) {
				return false;
			}
			
			return true;
		}
		
	}
	
});