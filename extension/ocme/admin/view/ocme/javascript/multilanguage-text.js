/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-multilanguage-text', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	template: '<div>' +
		'<div v-for="(language, key) in languages" class="input-group mt-2">' +
			'<input type="text" v-model="local_value[language.language_id]" :class="{ \'form-control\': true, \'input-sm\': input_sm }" v-on:keyup="triggerFieldChangedValue()" :name="createInputName(language)" :placeholder="dynamicPlaceholder(language, key)" />' +
			'<span :class="{ \'input-group-addon\': true, \'input-sm\': input_sm }"><img :src="language.image_path" :alt="language.name" /></span>' +
		'</div>' +
	'</div>',

	props: {
			
		value: {
			type: [ Object ],
			default: function() {
				return {};
			}
		},
		
		placeholder: {
			type: String,
			default: ''
		},
		
		languages: Array,
		
		input_sm: Boolean
		
	},
	
	created: function(){
		var vm = this;
		
		vm.local_value = _.transform( vm.languages, function( r, v ){
			r[v.language_id] = '';
		}, {});
	},
	
	methods: {
		
		dynamicPlaceholder: function( language, key ){
			var vm = this;
			
			if( vm.inherit_namespaces.length ) {
				var inherit = vm.inheritValue( vm.name );
				
				if( _.isObject( inherit ) && typeof inherit[language.language_id] != 'undefined' && inherit[language.language_id] !== '' ) {
					return inherit[language.language_id];
				}
			}
			
			if( ! key && typeof vm.placeholder != 'undefined' ) {
				return vm.placeholder;
			}
			
			return undefined;
		},
		
		createInputName: function( language ){
			var vm = this;
			
			return ocme.form.transformName( vm.fullName + '.' + language.language_id );
		}
		
	}
	
});