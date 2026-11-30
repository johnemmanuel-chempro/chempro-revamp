/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

var ocme = {
	eventHub: new Vue(),
	app: null,
	ext: function( name ) {
		return ocmeFramework.extension( name );
	},
	debounce: function(fn, delay) {
		var timeoutID = null;
	
		return function () {
			clearTimeout(timeoutID);
			
			var args = arguments,
				that = this;
			
			timeoutID = setTimeout(function () {
				fn.apply(that, args);
			}, delay);
		};
	}
};

(function(){
	var postType = { 
		'Content-type' : 'application/x-www-form-urlencoded' 
	};
	
	Vue.http.headers.put = postType;
	Vue.http.headers.post = postType;
	Vue.http.headers.patch = postType;
	Vue.http.headers.delete = postType;
	
	Vue.http.interceptors.splice(5, 0, 'beforeHeader');
	Vue.http.interceptor.beforeHeader = function (request, next) {
		if( /^(PUT|PATCH|DELETE|POST)$/i.test( request.method ) ) {
			if( typeof request.body == 'undefined' ) {
				request.body = {};
			}
			
			function build( params, key ) {
				var body = [];
				
				_.forEach( params, function( v, k ){
					if( typeof key != 'undefined' ) {
						k = key + ( _.isArray( params ) ? '[]' : '[' + k + ']' );
					}
					
					if( _.isArray( v ) ) {
						body = body.concat( build( v, k ) );
					} else if( _.isObject( v ) ) {
						body = body.concat( build( v, k ) );
					} else {
						body.push({ name: k, value: v });
					}
				});
				
				return body;
			}
			
			if( ! _.isArray(request.body) && _.isObject( request.body ) ) {
				request.body = build( request.body );
			}
			
			if( ocme.config( 'user_token' ) ) {
				if( _.isArray( request.body ) ) {
					var token = false;

					if( _.isObject( request.body[0] ) ) {
						for( var i = 0; i < request.body.length; i++ ) {
							if( request.body[i].name == '_token' ) {
								token = true; break;
							}
						}

						if( ! token ) {
							request.body.push({
								'name': '_token',
								'value': ocme.config( 'user_token' )
							});
						}
					} else {
						for( var i = 0; i < request.body.length; i++ ) {
							if( request.body[i].indexOf( '_token' ) === 0 ) {
								token = true; break;
							}
						}

						if( ! token ) {
							request.body.push( encodeURIComponent( '_token' ) + '=' + encodeURIComponent( ocme.config( 'user_token' ) ) );
						}
					}
				} else if( _.isString( request.body ) ) {
					request.body += request.body ? '&' : '';
					request.body += encodeURIComponent( '_token' ) + '=' + encodeURIComponent( ocme.config( 'user_token' ) );
				}
			}
		}

		if( _.isArray( request.body ) ) {
			if( _.isObject( request.body[0] ) ) {
				request.body = ocme.utils().url.params( request.body );

				if( /^(GET)$/i.test( request.method ) ) {
					request.url += request.url.indexOf( '?' ) > -1 ? '&' : '?';
					request.url += request.body;
				}
			} else {
				request.body = request.body.join('&');
			}
		}

		next(function( response ){
			if( _.isObject( response.body ) && response.body.hasOwnProperty( '_redirect' ) ) {
				document.location = response.body._redirect;
			}
		});
	};
})();