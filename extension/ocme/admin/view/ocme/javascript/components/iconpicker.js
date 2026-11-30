/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-iconpicker', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	template: 
		'<div class="ocme-iconpicker input-group">' +
			'<span class="input-group-addon" v-show="iconPreview" v-html="iconPreview"></span>' +
			'<input class="form-control" type="text" :name="inputName" v-model="local_value" ref="input" v-on:change="fieldChangedValue" :placeholder="dynamicPlaceholder" />' +
		'</div>',
	
	props: {
		
		default_value: {
			type: String,
			default: ''
		},
		
		skip: {
			type: Array,
			default: function(){
				return [
					'share', 'twitter-square', 'facebook-square', 'linkedin-square', 'pinterest-square', 'google-plus-square',
					'youtube-square', 'xing-square', 'share-alt', 'pinterest-p', 'share-square-o', '500px'
				];
			}
		}
		
	},
	
	computed: {
		
		iconPreview: function(){
			var vm = this;
			
			return '<i class="' + vm.defaultIcon + '"></i>';
		},
		
		defaultIcon: function(){
			var vm = this,
				icon = null;
			
			if( vm.local_value !== '' && vm.local_value !== null ) {
				icon = vm.local_value;
			} else if( vm.value !== '' ) {
				icon = vm.value;
			} else {
				icon = vm.dynamicPlaceholder;
			}
			
			if( ! icon || typeof icon == 'undefined' ) {
				return null;
			}
			
			return icon;
		},
		
		dynamicPlaceholder: function(){
			var vm = this;
			
			if( vm.inherit_namespaces.length ) {
				return vm.inheritValue( vm.name );
			}
			
			if( typeof vm.placeholder != 'undefined' ) {
				return vm.placeholder;
			}
			
			return undefined;
		}
		
	},
	
	watch: {
		
		defaultIcon: function( v ){
			var vm = this;
			
			jQuery(this.$refs.input).data('iconpicker').updateDefaultValue(v);
		},
		
		value: function( v, o ){
			if( v != o ) {
				jQuery(this.$refs.input).data('iconpicker').update( v, true );
			}
		},
		
		local_value: function( v, o ){
			if( v != o ) {
				jQuery(this.$refs.input).data('iconpicker').update( v||'', true );
			}
		}
		
	},
	
	mounted: function(){
		var vm = this;
		
		if( vm.local_value == '' ) {
			vm.local_value = vm.default_value;
		}
		
		jQuery(vm.$refs.input).iconpicker({
			selected: vm.local_value,
			icons: vm.icons()
		}).on('iconpickerSelected', function(e){
			vm.local_value = e.iconpickerValue;
			
			//vm.fieldChangedValue();
		});
		
		if( ( vm.local_value === '' || vm.local_value === null ) && vm.value === '' ) {
			jQuery(this.$refs.input).data('iconpicker').update( vm.dynamicPlaceholder, true );
		}
	},
	
	methods: {
		
		getValue: function(){
			var vm = this;
			
			return vm.local_value === '' ? null : vm.local_value;
		},
		
		fieldChangedValue: function(){
			var vm = this;
			
			ocme.eventHub.$emit( 'fieldChangedValue', vm.fullName, vm.local_value === '' ? null : vm.local_value );
		},
		
		icons: function() {
			if( typeof ocme.config('iconpicker_icons') != 'undefined' ) {
				return ocme.config('iconpicker_icons');
			}
			
			var vm = this,
				icons = [];
			
			function is_icon(text) {
				return text && text.indexOf('ocme-fa-')>-1 && text.indexOf('::before')>-1 /*&& text.indexOf('ocme-fa-')==-1*/;
			}
			
			function add(texts) {
				var parts = texts.split(',');
				
				for( var i = 0; i < parts.length; i++ ) {
					var text = 'ocme-fa ' + parts[i].replace('.', '').replace('::before', '').replace(/^ +| +$/, ''),
						sk = false;

					for( var j = 0; j < vm.skip.length; j++ ) {
						if( text == 'ocme-fa ocme-fa-' + vm.skip[j] ) {
							sk = true;
							break;
						}
					}
					
					if( ! sk ) {
						icons.push({ title: text, searchTerms: [] });
					}
				}
			}
			
			for (let i = 0; i < document.styleSheets.length; i++) {
			  let styleSheet = document.styleSheets[i];
			  try {
				for (let j = 0; j < styleSheet.cssRules.length; j++) {
				  let rule = styleSheet.cssRules[j];
				  if ( is_icon( rule.selectorText ) ) {
					add( rule.selectorText );
				  }
				}
				if (styleSheet.imports) {
				  for (let k = 0; k < styleSheet.imports.length; k++) {
					let imp = styleSheet.imports[k];
					for (let l = 0; l < imp.cssRules.length; l++) {
					  let rule = imp.cssRules[l];
					  if ( is_icon( rule.selectorText ) ) {
						add( rule.selectorText );
					  }
					}
				  }
				}
			  } catch (err) {}
			}
			
			ocmeFramework.extension('config').set({ iconpicker_icons: icons });
			
			return icons;
		}
		
	}
});