/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-select', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	template: '<select :class="local(\'input_class\')" v-model="option" :name="inputName" v-on:change="change">' +
			'<option v-for="option in options" :value="option.value">{{ label( option ) }}</option>' +
		'</select>',

	props: {
		
		options: {
			type: Array,
			default: function(){
				return [];
			}
		},
		
		input_class: {
			type: String,
			default: 'form-control'
		}
		
	},
	
	data: function(){
		return {
			
			option: null
			
		};
	},
	
	watch: {
		
		inherit_value: function(){
			this.option = this.local_value||null;
		},
	
		local_value: function(){
			this.option = this.local_value||null;
		}
		
	},
	
	methods: {
		
		change: function(){
			var vm = this;
			
			vm.local_value = vm.option;
		},
		
		label: function( option ) {
			var vm = this,
				label = option.label;

			if( option.value === null && typeof vm.inherit_value != 'undefined' ) {
				var o = _.find( vm.options, { value: vm.inherit_value } );
				
				if( o ) {
					label += ' (' + o.label + ')';
				}
			}

			return label;
		}
		
	}
	
});