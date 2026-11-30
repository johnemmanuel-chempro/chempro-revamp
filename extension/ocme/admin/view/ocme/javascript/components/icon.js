/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-icon', {
	
	template: '<div class="ocme-icon">' +
		'<ul class="list-inline d-flex">' +
			'<li v-show="show_status">' +
				'<ocme-btn-group name="status" type="radio" :namespace="fullName" :inherit_namespaces="inheritNamespaces"></ocme-btn-group>' +
			'</li>' +
			'<li class="width-250">' +
				'<ocme-iconpicker name="symbol" :namespace="fullName" :inherit_namespaces="inheritNamespaces" />' +
			'</li>' +
			'<li class="width-150">' +
				'<div class="input-group">' +
					'<ocme-input type="number" input_class="form-control" :namespace="fullName" :inherit_namespaces="inheritNamespaces" name="size" :step="1" :min="1" />' +
					'<span class="input-group-addon">px</span>' +
				'</div>' +
			'</li>' +
		'</ul>' +
		'<ul class="list-inline d-flex pt-10">' +
			'<li class="width-150">' +
				'<ocme-colorpicker name="color" :namespace="fullName" :inherit_namespaces="inheritNamespaces" />' +
			'</li>' +
			'<li v-if="position">' +
				'<div class="input-group">' +
					'<div class="input-group-addon"><i class="ocme-fa ocme-fa-arrows-alt-h"></i></div>' +
					'<ocme-btn-group :namespace="fullName" name="position"></ocme-btn-group>' +
				'</div>' +
			'</li>' +
		'</ul>' +
	'</div>',

	props: {
		
		name: {
			type: String,
			default: 'icon'
		},
		
		show_status: {
			type: Boolean,
			default: true
		},
		
		status: {
			type: String,
			default: '0'
		},
		
		namespace: String,
		
		inherit_namespaces: {
			type: Array,
			default: []
		},
		
		position: {
			type: Boolean,
			default: true
		}
		
	},

	computed: {

		fullName: function(){
			var vm = this;

			return ( vm.namespace ? vm.namespace + '.' : '' ) + vm.name;
		},
		
		inheritNamespaces: function(){
			var vm = this;
			
			return _.map(vm.inherit_namespaces, function(v){
				return v + '.' + vm.name;
			});
		}

	},
	
	mounted: function(){
		var vm = this;
		
		/**
		 * Status
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.fullName + '.status', {
			inherit_namespaces: vm.inheritNamespaces,
			value: [ vm.status ],
			options: ocme.predefopts.enabled_disabled()
		});
		
		if( vm.position ) {
			ocme.eventHub.$emit('registerField', 'field:' + vm.fullName + '.position', {
				inherit_namespaces: vm.inheritNamespaces,
				allowed_no_value: false,
				value: [ null ],
				options: ocme.predefopts.inherit([
					{
						value: 'left',
						label: ocme.trans('text_left')
					},
					{
						value: 'auto',
						label: ocme.trans('text_auto')
					},
					{
						value: 'right',
						label: ocme.trans('text_right')
					}
				])
			});
		}
	}
	
	
});