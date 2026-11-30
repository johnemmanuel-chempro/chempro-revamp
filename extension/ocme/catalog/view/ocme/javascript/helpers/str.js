/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('str', function($, self){
	var public = {},
		protected = {},
		camelCache = {},
		snakeCache = {},
		studlyCache = {};
	
	// protected functions /////////////////////////////////////////////////////
	
	// public functions ////////////////////////////////////////////////////////
	
	public.ucwords = function( str ) {
		return (str + '').replace(/^([a-z])|\s+([a-z])/g, function ($1) {
			return $1.toUpperCase();
		});
	};
	
	public.lcfirst = function( str ) {
		str += '';
		
		return str.charAt(0).toLowerCase() + str.substr(1);
	};
	
	public.ucfirst = function( str ) {
		str += '';
		
		return str.charAt(0).toUpperCase() + str.substr(1);
	};
	
	public.camel = function( value ) {
		if( typeof camelCache[value] != 'undefined' ) {
			return camelCache[value];
		}
		
		return camelCache[value] = public.lcfirst( public.studly( value ) );
	};
	
	public.kebab = function( value ) {
		return public.snake( value, '-' );
	};
	
	public.snake = function( value, delimiter ) {
		if( typeof delimiter == 'undefined' ) {
			delimiter = '_';
		}
		
		var key = value + '.' + delimiter;
		
		if( typeof snakeCache[key] != 'undefined' ) {
			return snakeCache[key];
		}
		
		if( value != value.toLowerCase() ) {
			value = value.replace(/\s+/ug, '', public.ucwords( value ));
			value = value.replace(/(.)(?=[A-Z])/ug, '$1' + delimiter, value).toLowerCase();
		}
		
		return snakeCache[key] = value;
	};
	
	public.studly = function( value ) {
		var key = value;
		
		if( typeof studlyCache[key] != 'undefined' ) {
			return studlyCache[key];
		}
		
		value = public.ucwords(value.replace(/-/g, ' ').replace(/_/g, ' '));
		
		return studlyCache[key] = value.replace(/ /g, '');
	};
	
	return public;
});

ocme.str = ocmeFramework.extension('str');