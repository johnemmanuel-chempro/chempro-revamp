/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerHelper('ocme-slider-props', function(){
	return [ 
		'dotSize', 'width', 'height', 'silent', 'contained', 'direction', 'data', 'data-value', 'data-label', 'min', 'max', 'interval', 'disabled', 'clickable',
		'dragOnClick', 'duration', 'absorb', 'lazy', 'tooltip', 'tooltipPlacement', 'tooltipFormatter', 'useKeyboard', 'keydownHook', 'enableCross', 'fixed',
		'minRange', 'maxRange', 'order', 'marks', 'included', 'dotOptions', 'dotAttrs', 'process', 'zoom', 'dotStyle', 'railStyle', 'processStyle', 'tooltipStyle',
		'stepStyle', 'stepActiveStyle', 'labelStyle', 'labelActiveStyle'
	];
});

Vue.component('ocme-slider', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	template: '<vue-slider ' +
		'v-model="local_value" ' +
		':name="namespace + \'.\' + name" ' +
		ocme.html.attributes(_.zipObject(_.map(ocmeFramework.helper('ocme-slider-props'), function(v){
			return ':' + v;
		}), _.map(ocmeFramework.helper('ocme-slider-props'), function(v){
			return _.camelCase(v);
		}))) +
	'></vue-slider>',
	
	props: _.map(ocmeFramework.helper('ocme-slider-props'), function(v){
		return _.camelCase(v);
	}),
	
	beforeMount: function(){
		var vm = this;
		
		if( typeof vm.min != 'undefined' && vm.local_value < vm.min ) {
			vm.local_value = vm.min;
		}
		
		if( ! vm.local_value ) {
			if( _.isArray( vm.data ) ) {
				vm.local_value = vm.data.length ? _.first( vm.data )[vm.dataValue||'value'] : null;
				
				if( vm.namespace != '' ) {
					//ocme.eventHub.$emit('initializeNamespace', vm.namespace);
				}
				
				ocme.eventHub.$emit('module.set', vm.fullName, vm.local_value);
			}
		}
	},
	
	methods: {
		
		/**
		 * Verify field value
		 */
		parseValue: function( v ) {
			return v+'';
		}
		
	}
														
});