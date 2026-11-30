/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('html', function($, self){
	var public = {},
		protected = {};
	
	// protected functions /////////////////////////////////////////////////////
	
	protected.listing = function( type, list, attributes ){
		var html = '';
		
		if( _.count( list ) == 0 ) {
			return html;
		}
		
		_.each(list, function(value, key){
			html += protected.listingElement(key, type, value);
		});
		
		return '<' + type + public.attributes( attributes ) + '>' + html + '</' + type + '>';
	};
	
	protected.listingElement = function( key, type, value ){
		if( _.isArray( value ) ) {
			return protected.nestedListing( key, type, value );
		} else {
			return '<li>' + value + '</li>';
		}
	};
	
	protected.nextedListing = function( key, type, value ){
		if( _.isInteger( key ) ) {
			return protected.listing(type, value);
		} else {
			return '<li>' + key + protected.listing(type, value) + '</li>';
		}
	};
	
	protected.attributeElement = function( key, value ){
		if( /^[0-9]+$/.test( key ) ) {
			key = value;
		}
		
		if( ! _.isNull( value ) ) {
			return key + '="' + _.escape( value ) + '"';
		} else {
			return key;
		}
		
		return null;
	};
	
	// public functions ////////////////////////////////////////////////////////
	
    /**
     * Generate an html tag.
     *
     * @param string $tag
     * @param mixed $content
     * @param object $attributes
     *
     * @return string|jQuery
     */
	public.tag = function( tag, content, attributes ) {
		function o( tag, content, attributes ) {
			var _t = this;
			
			_t.tag = tag;
			_t.attributes = attributes||{};
			_t.content = [ content||'' ];
			
			_t.withAttributes = function( attributes ) {
				_.forEach( attributes, function(v,k){
					_t.attributes[k] = v;
				});
				
				return _t;
			};
			
			_t.withAttribute = function( name, value ) {
				_t.attributes[name] = value;
				
				return _t;
			}
			
			_t.withClass = function( classes ) {
				public.addClass(_t.attributes, classes);
				
				return _t;
			};
			
			_t.with = function( content ) {
				if( typeof content == 'function' ) {
					content( _t );
				} else {
					_t.content.push( content );
				}
				
				return _t;
			};
			
			_t.append = function( content ) {
				return _t.with( content );
			};
			
			_t.text = function( text ) {
				return _t.html( _.escape( text ) );
			};
			
			_t.html = function( html ) {
				_t.content = [];
				
				return _t.append( html );
			};
			
			_t.toHtml = function(){
				return _t.toString();
			};
			
			_t.toJquery = function(){
				var start = '<' + this.tag + public.attributes( this.attributes ) + '>',
					end = '</' + this.tag + '>',
					tag = $(start + end);

				_.forEach( this.content, function( v ){
					tag.append( _.isObject( v ) && typeof v.toJquery == 'function' ? v.toJquery() : v );
				});

				return tag;
			};
		}
		
		o.prototype.toString = function(){
			var start = '<' + this.tag + public.attributes( this.attributes ) + '>',
				end = '</' + this.tag + '>',
				html = '';
			
			_.forEach( this.content, function( v ){
				if( _.isString(v) ) {
					html += v;
				} else {
					html += $('<tmp>').html( v.toString() ).html();
				}
			});
			
			return start + html + end;
		};
		
		return new o( tag, content, attributes );
	};
	
	public.icon = function( icon ) {
		return '<i class="ocme-fa ocme-fa-' + icon + '"></i>';
	},
	
	public.image = function( url, alt, attributes ) {
		if( typeof attributes == 'undefined' ) {
			attributes = {};
		}
		
		attributes['alt'] = alt;
		attributes['src'] = url;
		
		return '<img' + public.attributes( attributes ) + ' />';
	};
	
	public.link = function( url, title, attributes ){
		return '<a href="' + url + '"' + public.attributes( attributes ) + '>' + title + '</a>';
	};
	
	public.ol = function( list, attributes ){
		return protected.listing('ol', list, attributes);
	};
	
	public.ul = function( list, attributes ){
		return protected.listing('ul', list, attributes);
	};
	
	public.legend = function( label, attributes ){
		return public.tag( 'legend', label, attributes );
	};
	
	public.attributes = function( attributes ) {
		if( typeof attributes == 'undefined' ) {
			attributes = {};
		}
		
		var html = [];
		
		_.each(attributes, function(value,key){
			var element = protected.attributeElement( key, value );
			
			if( ! _.isNull( element ) ) {
				html.push( element );
			}
		});
		
		return html.length > 0 ? ' ' + html.join(' ') : '';
	};
	
	public.addClass = function( attributes, classes ){
		if( typeof attributes.class == 'undefined' ) {
			attributes.class = '';
		}
		
		attributes.class += attributes.class ? ' ' : '';
		attributes.class += classes;
		
		return attributes;
	};
	
	return public;
});

ocme.html = ocmeFramework.extension('html');