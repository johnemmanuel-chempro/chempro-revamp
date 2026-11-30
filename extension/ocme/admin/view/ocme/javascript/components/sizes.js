/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-sizes', {
	
	template: '<div class="ocme-sizes">' +
		'<ul class="nav nav-tabs fs-12">' +
			'<li :class="{active: tab == breakpoint.id }" v-for="breakpoint in config.breakpoints">' +
				'<a v-on:click.prevent.stop="displayTab(breakpoint.id)" href="#" class="pt-5 pb-5 pl-10 pr-10">{{ breakpoint.name }} ({{ value(breakpoint) }})</a>' +
			'</li>' +
		'</ul>' +
		'<div class="tab-content">' +
			'<div :class="{\'tab-pane\': true, active: tab == breakpoint.id}" v-for="breakpoint in config.breakpoints">' +
				'<small class="ocme-sizes-resolution" v-if="breakpoint.value != \'default\'">' + ocme.trans('text_resolution') + ': {{ breakpoint.value }}px</small>' +
				'<slot name="tab" v-bind:id="breakpoint.id" v-bind:value="breakpoint.value" v-bind:namespace="namespace" v-bind:fullName="fullName">' +
					'{{ tab }}' +
				'</slot>' +
			'</div>' +
		'</div>' +
	'</div>',
	
	props: {
		
		//module: Object,
		
		config: Object,
		
		name: String,
		
		namespace: String,
		
		inherit_namespaces: {
			type: Array,
			default: function(){
				return [];
			}
		}
		
	},
	
	watch: {
		
		config: function(){
			this.init();
		}
		
	},

	computed: {
		
		ocme: function(){
			return ocme;
		},

		fullName: function(){
			var vm = this;

			return ( vm.namespace ? vm.namespace + '.' : '' ) + vm.name;
		}

	},
	
	data: function(){
		return {
			tab: '',
			
			values: {},
			
			watching: []
		};
	},
	
	mounted: function(){
		var vm = this;
		
		_.forEach(['setValue', 'changedValue'], function( event ){
			_.forEach(vm.inheritNamespaces(vm.name), function( name ){
				if( event == 'setValue' || ! /^global\./.test( name ) ) {
					ocme.eventHub.$on( event + ':' + name + ( /^global/.test( name ) ? '' : '.*' ), vm.updateValues);
				}
			});
		});
		
		vm.init();
		
		vm.updateValues();
	},
		
	beforeDestroy: function(){
		var vm = this;

		ocme.eventHub.$off('changedValue:' + vm.fullName + '.*', vm.updateValues);
	},
	
	methods: {
		
		init: function(){
			var vm = this,
				breakpoint = _.first(vm.config.breakpoints),
				watching = [];
			
			vm.tab = breakpoint ? breakpoint.id : '';
			
			_.forEach(vm.config.breakpoints, function(breakpoint){
				var event = vm.fullName + '.' + breakpoint.id;
				
				watching.push( 'setValue:' + event );
				watching.push( 'changedValue:' + event );
			});
			
			_.forEach(watching, function(event){
				if( _.indexOf(vm.watching, event) < 0 ) {
					vm.watching.push( event );
					
					ocme.eventHub.$on( event, vm.updateValues );
				}
			});
			
			vm.watching = _.reject(vm.watching, function(event){
				return _.indexOf(watching, event) < 0;
			});
		},
			
		inheritNamespaces: function( name ) {
			var vm = this;

			return _.map( vm.inherit_namespaces, function( v ){ return v + '.' + name; });
		},

		inheritValue: function( name ){
			var vm = this,
				namespaces = vm.inheritNamespaces( name ),
				value, i;

			for( i = 0; i < namespaces.length; i++ ) {
				var key = namespaces[i];
				
				ocme.eventHub.$emit( 'module.get', key, function( v ){
					value = v;
				});

				if( typeof value != 'undefined' && value !== null && ! _.isObject( value ) ) {
					break;
				}
			}

			return value;
		},
		
		value: function( breakpoint ) {
			var vm = this,
				value = vm.values[breakpoint.id],
				inherit = false;
			
			if( value === null || typeof value == 'undefined' ) {
				value = vm.inheritValue( vm.name + '.' + breakpoint.id );
				inherit = true;
			}
			
			if( value == 'default' ) {
				var id = _.first(vm.config.breakpoints, {value: 'default'}).id;
				
				if( ! inherit ) {
					value = vm.values[id];
				}
				
				if( inherit || value === null || typeof value == 'undefined' ) {
					value = vm.inheritValue( vm.name + '.' + id );
				}
			}
			
			if( value === null || typeof value == 'undefined' ) {
				value = vm.inheritValue( vm.name );
			}
			
			return value;
		},
		
		updateValues: function(){
			var vm = this;
			
			ocme.eventHub.$emit('module.get', vm.fullName, function(v){
				if( v ) {
					vm.values = JSON.parse( JSON.stringify( v ) );
				}
			});
		},
		
		displayTab: function( tab ) {
			var vm = this;
			
			vm.tab = tab;
		}
		
	}
});