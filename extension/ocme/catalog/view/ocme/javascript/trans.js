/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('trans', function($){
	var public = {},
		protected = {},
		data = {};
		
	// protected functions /////////////////////////////////////////////////////
	
	protected.set = function( o, prefix ) {
		for( var i in o ) {
			if( _.isObject( o[i] ) ) {
				protected.set( o[i], prefix + i + '.' );
			} else {
				data[prefix+i] = o[i];
			}
		}
	};
	
	// public functions ////////////////////////////////////////////////////////
	
	public.set = function( data, prefix ) {
		if( typeof prefix == 'undefined' ) {
			prefix = '';
		}

		protected.set( data, prefix );
	};
	
	public.get = function( key, params ) {
		if( typeof data[key] != 'undefined' ) {
			var value = data[key];

			if( _.isObject( params ) ) {
				for( var i in params ) {
					value = value.replace( ':' + i, params[i] );
				}
			}

			return value;
		}

		return key;
	};
	
	return public;
});

ocme.trans = function( key, params ) {
	return ocmeFramework.extension('trans').get( key, params );
};

ocme.jsTrans = function( key, params ) {
	return ocme.trans( key, params ).replace(/"/g, '%22');
};