/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('vue.mixins.f-helper-labelable', function($){
	return {
		
		computed: {

			canDisplayLabel: function(){
				var vm = this;

				if( 
					! _.has(vm.config, 'setting.display')
						||
					_.contains(_.get(vm.config, 'setting.display'), 'text')
						||
					(
						! vm.canDisplayImage
							&&
						! vm.canDisplayColor
					)
				) {
					return true;
				}

				return false;
			},

			canDisplayImage: function(){
				var vm = this;

				return _.has(vm.config, 'setting.display') && _.contains(_.get(vm.config, 'setting.display'), 'image') && vm.source.image;
			},

			canDisplayColor: function(){
				var vm = this;

				return _.has(vm.config, 'setting.display') && _.contains(_.get(vm.config, 'setting.display'), 'color') && vm.source.color;
			},

			canDisplayCountBadge: function(){
				var vm = this;

				return _.get(vm.config, 'setting.show_count_badge') == '1' && _.get(vm.config, 'setting.calculate_count') == '1';
			}

		}
		
	};
});