/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-datepicker', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	template: '<vue-date-picker' +
		' v-model="local_value"' +
		' format="YYYY-MM-DD"' +
		' value-type="format"' +
		' ref="input"' +
		' :name="inputName"' +
		' :type="local(\'type\')"' +
		' :placeholder="dynamicPlaceholder"' +
		' :input-class="local(\'input_class\')"' +
		' :editable="false"' +
	' ></vue-date-picker>',

	props: {
		
		type: {
			type: String,
			default: 'date'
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
	
	methods: {
		
		finderInheritValue: function(v){
			return v !== '' && v !== null && typeof v !== 'undefined';
		},
		
		getValue: function(){
			return this.local_value === '' ? null : this.local_value;
		}
		
	}
	
});