/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.mixin({
	methods: {
		trans: function( key, params ) {
			return ocme.trans( key, params );
		}
	}
});

ocme.app = new Vue({
	
	el: '#ocme-app',

	mounted: function(){
		console.log('OCME App is Ready');
	}

});