/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

var ocmeBindable = {
	
	bindings: [],
	
	add: function( type, event, callback, fire ) {
		if( typeof this.bindings[type] == 'undefined' ) {
			this.bindings[type] = [];
		}
		
		if( typeof this.bindings[type][event] == 'undefined' ) {
			this.bindings[type][event] = [];
		}
		
		this.bindings[type][event].push( callback );
		
		if( fire ) {
			callback();
		}
		
		return this;
	},
	
	fire: function() {
		var args = $.map(arguments, function(value){
			return value;
		});
		
		var type = args.shift(),
			event = args.shift(),
			i, j;
		
		for( i in this.bindings ) {
			if( i.indexOf( type ) < 0 ) continue;
			
			for( j in this.bindings[i] ) {
				if( j.indexOf( event ) < 0 ) continue;
				
				for( var k = 0; k < this.bindings[i][j].length; k++ ) {
					this.bindings[i][j][k].apply( undefined, args );
				}
			}
		}
		
		return false;
	}
};

var ocmeFramework = new (function($){
	/**
	 * @type self
	 */
	var self = this;
	
	/**
	 * Configuration
	 * 
	 * @var {object}
	 */
	self._config = {};
	
	/**
	 * List of extensions
	 * 
	 * @var {object}
	 */
	self._extensions = [];
	
	/**
	 * List of components
	 * 
	 * @var {array}
	 */
	self._components = [];
	
	/**
	 * List of helpers
	 * 
	 * @var {array}
	 */
	self._helpers = [];
	
	self._extensionsQueue = [];
	
	/**
	 * Map
	 * 
	 * @var {object}
	 */
	self._map = {
		'extensions' : {},
		'components' : {},
		'helpers' : {}
	};
	
	/**
	 * Helper
	 * 
	 * @param {string} name
	 * @param {function} __construct
	 * @returns {void}
	 */
	function Helper( name, __construct ) {
		var _this = this;
		
		/**
		 * @var type {string}
		 */
		_this.name = name;
		
		_this.executed = __construct( $, _this );
	};
	
	/**
	 * Extension
	 * 
	 * @param {string} name
	 * @param {function} __construct
	 * @returns {void}
	 */
	function Extension( name, __construct ) {
		var _this = this;
		
		/**
		 * @var type {string}
		 */
		_this.name = name;
		
		_this.executed = __construct( $, _this );
	};
	
	/**
	 * Component
	 * 
	 * @param {string} name
	 * @param {function} __construct
	 * @returns {void}
	 */
	function Component( name, __construct ) {
		var _this = this;
		
		/**
		 * @type {string}
		 */
		_this.name = name;
		
		/**
		 * @type {bool}
		 */
		_this.initiated = false;
		
		_this.bind = function(){
			var args = $.map( arguments, function( value ){
					return value;
				}),
				event = args.shift(),
				callback = args.shift(),
				fire = args.shift();
			
			ocmeBindable.add( 'app.components.' + _this.name, event, callback, fire );
		};
		
		_this.fire = function(){
			var args = $.map( arguments, function( value ){
					return value;
				});
			
			args.unshift( 'app.components.' + _this.name );
			
			ocmeBindable.fire.apply( ocmeBindable, args );
		};
		
		_this.init = function(){
			if( ! _this.initiated ) {
				__construct( $, _this );
				
				_this.initiated = true;
				_this.fire('init');
			}
		};
	};
	
	function parseRequired( required, key ) {
		var out = [],
			isArray = _.isArray( required );
		
		key = typeof key == 'undefined' ? '' : ( key !== '' ? key + '.' : key );
		
		for( var i in required ) {
			var val = required[i];
			
			if( typeof val == 'object' ) {
				val = parseRequired( val, isArray ? key : key + i );
				
				for( var j in val ) {
					out.push( val[j] );
				}
			} else {			
				out.push( key + val );
			}
		}
		
		return out;
	}
	
	function register( type, name, required, __construct, itself ) {
		var obj, i;
		
		if( typeof required == 'function' ) {
			__construct = required;
		} else {
			required = parseRequired( required );
			
			for( i = 0; i < required.length; i++ ) {
				if( typeof self._map[type+'s'][required[i]] == 'undefined' ) {
					if( itself !== true ) {
						self._extensionsQueue.push([type, name, required, __construct]);
					}
					
					return false;
				}
			}
		}
		
		switch( type ) {
			case 'extension' : obj = new Extension( name, __construct ); break;
			case 'component' : obj = new Component( name, __construct ); break;
			case 'helper' : obj = new Helper( name, __construct ); break;
		}
		
		self._map[type+'s'][name] = self['_'+type+'s'].length;
		self['_'+type+'s'].push( obj );
		
		if( itself !== true ) {
			for( i in self._extensionsQueue ) {
				if( register( self._extensionsQueue[i][0], self._extensionsQueue[i][1], self._extensionsQueue[i][2], self._extensionsQueue[i][3], true ) ) {
					delete self._extensionsQueue[i];
				}
			}
		}
		
		return true;
	}
	
	/**
	 * Add new extension
	 */
	self.registerExtension = function( name, required, __construct ) {
		register( 'extension', name, required, __construct );
	};
	
	/**
	 * Add new component
	 */
	self.registerComponent = function( name, required, __construct ){
		register( 'component', name, required, __construct );
	};
	
	/**
	 * Add new helper
	 */
	self.registerHelper = function( name, required, __construct ){
		register( 'helper', name, required, __construct );
	};
	
	/**
	 * Access to helper
	 */
	self.helper = function( name ) {
		if( typeof self._map.helpers[name] == 'undefined' ) {
			window.console.log( 'Helper ' + name + ' not found' );
			
			return null;
		}
		
		if( typeof self._helpers[self._map.helpers[name]].executed != 'undefined' ) {
			return self._helpers[self._map.helpers[name]].executed;
		}
		
		return self._helpers[self._map.helpers[name]];
	};
	
	/**
	 * Access to component
	 */
	self.component = function( name ) {
		if( typeof self._map.components[name] == 'undefined' ) {
			window.console.log( 'Component ' + name + ' not found' );
			
			return null;
		}
		
		return self._components[self._map.components[name]];
	};
	
	/**
	 * Access to extension
	 */
	self.extension = function( name ) {
		if( typeof self._map.extensions[name] == 'undefined' ) {
			window.console.log( 'Extension ' + name + ' not found' );
			
			return null;
		}
		
		if( typeof self._extensions[self._map.extensions[name]].executed != 'undefined' ) {
			return self._extensions[self._map.extensions[name]].executed;
		}
		
		return self._extensions[self._map.extensions[name]];
	};
	
	$(function(){		
		for( var i = 0; i < self._components.length; i++ ) {
			self._components[i].init();
		}
	});
	
	return self;
})(jQuery);