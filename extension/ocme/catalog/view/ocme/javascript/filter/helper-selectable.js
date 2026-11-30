/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('vue.mixins.f-helper-selectable', function($){
	return {
		
		data: function(){
			var vm = this;
			
			return {
				
				filtered_values: null,
			
				refreshed_values: null,
			
				options: {
					complete: false,
					items: [],
					pagination: null
				},

				live_filter: {
					phrase: '',
					lazy: null,
					loading: false
				}
				
			};
		},
	
		watch: {

			opened: function(v){
				var vm = this;

				vm.initTooltips();
			}/*,

			restValues: function(v){
				var vm = this;

				vm.initTooltips();
			}*/

		},
		
		computed: {
						
			firstValue: function(){
				var vm = this,
					item;

				if( ! vm.activeValues.length ) {
					return null;
				}

				if( typeof ( item = _.find(vm.items, function(v){
						return typeof _.find(vm.activeValues, function(vv){
							return vv == v.id;
						}) != 'undefined';
					}) ) == 'undefined' 
				) {
					return null;
				};
				
				return item.label;
			},

			restValues: function(){
				var vm = this;

				if( ! vm.activeValues.length ) {
					return null;
				}

				return _.map(_.filter(vm.items, function(v,k){
					return _.includes(vm.activeValues, v.id+'');
				}), function(v){
					return v.label;
				}).slice(1).join(', ');
			},
		
			basic_values: function(){
				var vm = this;

				if( vm.live_filter.phrase !== '' && vm.filtered_values ) {
					return vm.filtered_values;
				}

				return vm.data.values;
			}
			
		},
		
		mounted: function(){
			var vm = this;
			
			vm.initTooltips();
		},
	
		methods: {
		
			initTooltips: function(){
				var vm = this;
				
				if( ! vm.opened && vm.restValues !== null ) {
					vm.$nextTick(function(){
						jQuery(vm.$el).find('[data-toogle=tooltip]').tooltip();
					});
				}
			},

			updateData: function( data ){
				var vm = this;

				vm.refreshed_values = data ? data.values : {
					items: [],
					pagination: {
						current_page: 1,
						last_page: 1,
						total: 0,
						per_page: 0
					}
				};
			}
			
		}
		
	};
});