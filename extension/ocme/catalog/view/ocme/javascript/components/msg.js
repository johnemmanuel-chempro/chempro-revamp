/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-msg', {
	
	template: '<div :class="cssClassName" v-if="messages.length">' +
		'<div v-for="( message, key ) in messages" :class="msgClassName( message )" v-show="!message.closed">' +
			'<button class="close" type="button" v-on:click="closeMessage( key )">&times;</button>' +
			'{{ message.message }}' +
		'</div>' +
	'</div>',
	
	props: {
		
		namespace: String,
		
		msg: [ Array, String ],
		
		css_class: String
		
	},
	
	data: function(){
		return {
			messages: []
		};
	},
	
	computed: {
		
		cssClassName: function(){
			return 'alert-list' + ( this.css_class ? ' ' + this.css_class : '' );
		}
		
	},
	
	beforeMount: function(){
		var vm = this;
		
		Vue.http.interceptors.push('msg');
		Vue.http.interceptor.msg = function (request, next) {
			next(function( response ){
				if( _.isObject( response.body ) && response.body.hasOwnProperty( '_msg' ) && response.body._msg.hasOwnProperty( vm.namespace ) ) {
					ocme.eventHub.$emit('msg:'+vm.namespace, [ response.body._msg[vm.namespace][0] ]);
					
					delete response.body._msg[vm.namespace];
					
					if( ! _.size( response.body._msg ) ) {
						delete response.body._msg;
					}
				}
			});
		};
	},
	
	mounted: function(){
		var vm = this;
		
		ocme.eventHub.$on('msg:'+vm.namespace, vm.setMsg);
		
		if( typeof vm.msg != 'undefined' ) {
			vm.messages = _.isArray( vm.msg ) ? vm.msg : JSON.parse( vm.msg );
		}
	},
	
	beforeDestroy: function(){
		var vm = this;
		
		ocme.eventHub.$off('msg:'+vm.namespace, vm.setMsg);
	},
	
	methods: {
		
		closeMessage: function( key ){
			var vm = this,
				messages = [];
			
			_.forEach(vm.messages, function(v, k){
				if( k != key ) {
					messages.push(v);
				}
			});
			
			vm.messages = messages;
			
			/*vm.messages = _.remove(vm.messages, function(v,k){
				return k == key;
			});*/
		},
		
		setMsg: function( msg ) {
			var vm = this;
			
			vm.messages = _.isArray( msg ) ? msg : JSON.stringify( msg );
		},
		
		msgClassName: function( message ) {
			return 'alert alert-dismissable alert-' + message.level;
		}
		
	}
	
});