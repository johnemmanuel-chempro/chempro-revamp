/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-sticky', {
	
	props: {
		name: { default: null },
		topSpacing: { default: null },
		bottomSpacing: { default: 0 },
		className: { default: 'is-sticky' },
		wrapperClassName: { default: 'sticky-wrapper' },
		center: { default: false, type: Boolean },
		getWidthForm: { default: '' },
		widthFromWrapper: { default: true, type: Boolean },
		responsiveWidth: { default: false, type: Boolean },
		zIndex: { default: 'inherit' }
	},

	ready: function(){
		var vm = this;
		
		if( vm.topSpacing === null ) {
			vm.topSpacing = $('.header').height();
		}
		
		jQuery(vm.$el).sticky({
			topSpacing: vm.topSpacing,
			bottomSpacing: vm.bottomSpacing,
			className: vm.className,
			wrapperClassName: vm.wrapperClassName + ( vm.name !== null ? ' ' + vm.wrapperClassName + '-' + vm.name : '' ),
			center: vm.center,
			getWidthFrom: vm.getWidthFrom,
			widthFromWrapper: vm.widthFromWrapper,
			responsiveWidth: vm.responsiveWidth,
			zIndex: vm.zIndex
		});
	}
});