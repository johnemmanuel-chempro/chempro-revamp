/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-vue-select', {
	
	template: 
		'<vue-select' +
			' append-to-body' +
			' v-model="v"' +
			' :placeholder="autoPlaceholder"' +
			' :clear-search-on-blur="clearSearchOnBlur"' +
			' :clear-search-on-select="clearSearchOnSelect"' +
			' :dropdown-should-open="shouldOpen"' +
			' :close-on-select="closeOnSelect"' +
			' :disabled="!filteredOptions.length && phrase === \'\' && ! loading"' +
			' :options="filteredOptions"' +
			' :loading="loading > 0"' +
			' :label="label"' +
			' @search="fetch"' +
			' @open="open"' +
			' @close="close"' +
			' :calculate-position="calculatePosition"' +
			' :get-option-key="getOptionKey"' +
		'>' +
			'<template #option="{ _, name }">' +
				'<slot name="option" v-bind="{ highlight, _, name }">' +
					'<span class="fs-14" v-html="highlight( name )"></span>' +
				'</slot>' +
			'</template>' +
			'<template #no-options="{ search, searching, loading }">' +
				'<slot name="no-options" v-bind="{ search, searching, loading }">' +
					'<span v-if="loading">' + ocme.trans('text_loading_please_wait') + '</span><span v-else>' + ocme.trans('text_no_matching_options') + '</span>' +
				'</slot>' +
			'</template>' +
		'</vue-select>',
	
	props: {
		
		value: {},
		
		label: {
			type: String,
			default: 'name'
		},
		
		optionKey: {
			type: [ String, Function ],
			default: 'id'
		},
		
		clearOnSelect: {
			type: Boolean,
			default: false
		},
		
		clearSearchOnSelect: {
			type: Boolean,
			default: false
		},
		
		closeOnSelect: {
			type: Boolean,
			default: false
		},
		
		filter: {
			type: Function,
			default: function( options ){
				return options;
			}
		},
		
		placeholderNotEmpty: {
			type: String,
			default: ''
		},
		
		placeholderEmpty: {
			type: String,
			default: ''
		},
		
		placeholderLoading: {
			type: String,
			default: ocme.trans('text_loading_please_wait')
		}
		
	},
	
	data: function(){
		return {
			v: undefined,
			filterable: null,
			phrase: '',
			pagination: {
				data: [],
				total: 0,
				per_page: 15,
				current_page: 1,
				last_page: 1
			},
			loading: 0,
			opened: false,
			total: 0
		};
	},
	
	computed: {
		
		autoPlaceholder: function(){
			var vm = this;
			
			if( vm.loading > 0 ) {
				return vm.placeholderLoading;
			}
			
			if( vm.localValue !== null && typeof vm.localValue != 'undefined' ) {
				return _.get(vm.localValue, vm.label);
			}
			
			return vm.filteredOptions.length > 0 ? vm.placeholderNotEmpty : vm.placeholderEmpty;
		},
	
		filteredOptions: function(){
			var vm = this;
			
			return _.map(vm.filter( vm.pagination.data ), function(o){
				if( ! o.hasOwnProperty('_') ) {
					o._ = o;
				}
				
				return o;
			});
		},
		
		localValue: function(){
			var vm = this;
			
			if( typeof vm.v != 'undefined' ) {
				return vm.v;
			}
			
			return vm.value;
		}
		
	},
	
	watch: {
		
		v: function( v, o ){
			var vm = this;
			
			vm.$emit('input', v);
			
			if( v !== null ) {				
				if( vm.clearOnSelect ) {
					vm.v = null;
					
					if( vm.pagination.total > vm.pagination.data.length ) {
						vm.search( vm.phrase );
					}
				}
			}
		},
		
		value: function( v ){
			var vm = this;
			
			vm.v = v;
		},
		
		opened: function( v ){
			var vm = this;
			
			document[v?'addEventListener':'removeEventListener']('click', vm.handleOpen);
		}
		
	},
	
	mounted: function(){
		var vm = this;
		
		vm.load( undefined, function( response ){
			vm.total = response.body.total;
		});
	},
	
	methods: {
		
		getOptionKey: function( option ){
			var vm = this;
			
			if( typeof vm.optionKey == 'function' ) {
				return vm.optionKey( option );
			}
			
			if( typeof option == 'object' && option[vm.optionKey] ) {
				return option[vm.optionKey];
			}
			
			try {
				return JSON.stringify( option );
			} catch(e) {
				return null;
			}
		},
		
		handleOpen: function(){
			var vm = this;
			
			if( ! vm.opened ) return;
			
			vm.opened = false;
		},
		
		open: function(){
			var vm = this;
			
			if( vm.opened ) return;
			
			setTimeout(function(){
				vm.opened = true;
			}, 250);
		},
		
		close: function(){
			var vm = this;
			
			if( vm.loading ) return;
			
			vm.handleOpen();
		},
		
		shouldOpen: function({noDrop, open, mutableLoading}){
			var vm = this;
			
			if( vm.opened ) {
				return true;
			}

			return noDrop ? false : open;
		},
		
		clearSearchOnBlur: function({ clearSearchOnSelect, multiple }){
			return ! multiple;
		},
		
		reload: function( force ){
			var vm = this;
			
			if( force || vm.filterable || vm.total > vm.pagination.data.length ) {
				vm.search( vm.phrase );
			}
		},
		
		load: function( phrase, callback ){
			var vm = this;
			
			vm.loading++;
			
			vm.$emit('load', phrase || '', function( response, filterable ){
				if( vm.loading > 0 ) {
					vm.loading--;
				}
				
				if( ! vm.loading ) {
					vm.filterable = filterable || ( phrase || '' ).length > 0;
					vm.pagination = response.body;
				}
				
				if( typeof callback == 'function' ) {
					callback( response );
				}
			}, function(){
				vm.loading = 0;
			});
		},
		
		fetch: function( phrase, loading ){
			var vm = this;
			
			vm.phrase = phrase || '';
			
			if( ! vm.filterable && vm.total <= vm.pagination.data.length ) {
				return;
			}
			
			if( phrase.length ) {
				loading( true );
				
				vm.search( phrase, function(){
					loading( false );
				});
			} else {
				vm.load();
			}
		},
		
		search: _.debounce(function( phrase, callback ){
			var vm = this;
			
			vm.load( phrase, callback );
		}, 250),
		
		sanitize: function( text ) {
			return text.replace(/</g, '&lt;').replace(/>/g, '&gt;');
		},
		
		escapeRegExp: function( str ) {
			return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
		},
		
		escapedQuery: function(){
			var vm = this;
			
			return this.escapeRegExp(this.sanitize(vm.phrase));
		},
		
		highlight: function( text ) {
			var vm = this;
			
			if( vm.phrase.length === 0 ) {
				return text;
			}
			
			return text.replace( new RegExp(vm.escapedQuery(), 'gi'), '<strong>$&</strong>' );
		},
		
		calculatePosition: function( dropdownList, component, { width } ) {
			var popper;
			
			dropdownList.style.width = width;
			
			popper = Popper.createPopper(component.$refs.toggle, dropdownList, {
				placement: 'bottom',
				modifiers: [
					{
						name: 'offset',
						options: {
							offset: [0, -1]
						}
					},
					{
						name: 'toggleClass',
						enabled: true,
						phase: 'write',
						fn: function({ state }) {							
							component.$el.classList.toggle(
								'drop-up',
								state.placement === 'top'
							);
						}
					}
				]
			});
			
			return function(){ popper.destroy(); };
		}
		
	}
	
});