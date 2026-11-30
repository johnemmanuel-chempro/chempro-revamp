/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('config', function($){
	var public = {},
		data = {};
	
	// public functions ////////////////////////////////////////////////////////
	
	public.set = function( o ) {
		data = $.extend(data, o);
	};
	
	public.get = function( name ) {
		return _.get(data, name);
	};
	
	return public;
});

ocme.config = function( name ) {
	return ocmeFramework.extension('config').get( name );
};