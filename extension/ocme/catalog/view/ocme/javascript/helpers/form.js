/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('form', function($, self){
	var public = {},
		protected = {};
	
	/**
	 * 
	 */
	$.extend(ocmeFramework, {
		'form' : function( form ){
			return this.sendForm(form.method().toLowerCase(), form.action(), form);
		},
		
		'post': function( uri, form ){
			return this.sendForm('post', uri, form);
		},
		
		'put': function( uri, form ){
			return this.sendForm('put', uri, form);
		},
		
		'delete': function( uri, form ){
			return this.sendForm('delete', uri, form);
		},
		
		'sendForm': function( method, uri, form ){
			return new Promise(function( resolve, reject ){
				form.start();
				
				Vue.http[method](uri, form.data()).then(function( response ){
					form.finish();
					
					resolve(response.data);
				}).catch(function( errors ){
					form.setErrors( errors.data );
					
					reject( errors.data );
				});
			});
		}
	});
	
	
	/**
	 * Errors class
	 */
	function Errors() {
		this.errors = {};
		
		this.has = function( field ) {
			return util().indexOf( _.keys( this.errors ), field ) > -1;
		};
		
		this.hasErrors = function() {
			return ! _.isEmpty( this.errors );
		};
		
		this.all = function() {
			return this.errors;
		};
		
		this.flatten = function() {
			return _.flatten( _.toArray( this.errors ) );
		};
		
		this.get = function( field ) {
			if( this.has( field ) ) {
				return this.errors[field][0];
			}
		};
		
		this.set = function( errors ) {
			if( typeof errors == 'object' ) {
				this.errors = errors;
			} else {
				this.errors = { 'form' : [ 'Something went wrong. Please try again' ] };
			}
		};
		
		this.reset = function(){
			this.errors = {};
		};
	}
	
	/**
	 * Form class
	 */
	window.ocmeFrameworkForm = function( target, defaults ){
		var _this = this,
			_form = null;
		
		this.defaults = defaults||{};

		this.errors = new Errors();
		
		this.busy = false;
		this.successful = false;
		
		this.form = function(){
			if( _form != null ) {
				return _form;
			}
			
			_form = $(target instanceof Vue ? target.$el : target);
			
			if( _form.prop('tagName').toLowerCase() != 'form' ) {
				_form = _form.find('form:first');
			}
			
			return _form;
		};
		
		this.action = function(){
			return _this.form().attr('action')||'';
		};
		
		this.method = function(){
			var _method = _this.form().find('[name=_method]');
			
			if( _method.length ) {
				return _method.val();
			}
			
			return _this.form().attr('method')||'post';
		};
		
		this.data = function(){
			var data = [];
			
			for( var i in _this.defaults ) {
				data.push({ name: i, value: _this.defaults[i] });
			}
			
			_this.form().serializeArray().forEach(function(val){
				data.push({ name: val.name, value: val.value });
			});			
			
			return data;
		};
		
		this.start = function(){
			_this.errors.reset();
			_this.busy = true;
			_this.successful = false;
		};
		
		this.finish = function(){
			_this.busy = false;
			_this.successful = true;
		};
		
		this.reset = function(){
			_this.errors.reset();
			_this.busy = false;
			_this.successful = false;
		};
		
		this.setErrors = function( errors ) {
			this.busy = false;
			this.errors.set( errors );
		};
	};
	
	// protected functions /////////////////////////////////////////////////////
	
	protected.optionGroup = function( list, label, selected ) {
		var html = [];
		
		_.each(list, function( v ){
			html.push( protected.option( v.name, v.value, selected ) );
		});
		
		return '<optgroup label="' + _.escape( label ) + '">' + html.join('') + '</optgroup>';
	};
	
	protected.option = function( display, value, selected ){
		var attributes = {};
		
		selected = protected.getSelectedValue( value, selected );
		
		if( selected ) {
			attributes['selected'] = 'selected';
		}
		
		if( typeof value != 'undefined' && ! _.isNull( value ) ) {
			attributes['value'] = value;
		}
		
		return '<option' + ocme.html.attributes( attributes ) + '>' + _.escape( display ) + '</option>';
		
	};
	
	protected.getSelectedValue = function( value, selected ) {
		if( _.isArray( selected ) ) {
			return _.contains( selected, value ) ? 'selected' : null;
		}
		
		return value == selected ? 'selected' : null;
	};
	
	protected.setTextAreaSize = function( options ) {
		if( typeof options.size != 'undefined' ) {
			return protected.setQuickTextAreaSize( options );
		}
		
		var cols = typeof options.cols != 'undefined' ? options.cols : 50,
			rows = typeof options.rows != 'undefined' ? options.rows : 10;
		
		return $.extend({
			cols: cols,
			rows: rows
		}, options);
	};
	
	protected.setQuickTextAreaSize = function( options ) {
		var segments = options.size.split('x');
		
		return $.extend({
			cols: segments[0],
			rows: segments[1]
		}, options);
	};
	
	protected.checkable = function(type, name, value, checked, options ) {
		if( ! _.isObject( options ) ) {
			options = {};
		}
		
		if( checked ) {
			options['checked'] = 'checked';
		}
		
		return public.input(type, name, value, options);
	};
	
	// public functions ////////////////////////////////////////////////////////
	
	public.transformName = function( name ) {
		if( typeof name != 'undefined' ) {
			if( name.indexOf('.') > -1 ) {
				var parts = name.split('.');
				
				name = parts.shift() + '[' + parts.join('][') + ']';
			}
		}
		
		return name;
	};
	
	public.open = function( options ) {
		var attributes = {
				'method' : 'post',
				'accept-charset' : 'UTF-8'
			};
		
		if( options.files === true ) {
			attributes['enctype'] = 'multipart/form-data';
			
			delete options.files;
		}
		
		attributes = $.extend( attributes, options );
		
		return '<form' . ocme.html.attributes( attributes ) + '>' + public.token();
	};
	
	public.close = function() {
		return '</form>';
	};
	
	public.token = function() {
		return public.hidden('_token', config('csrf_token'));
	};
	
	public.label = function( name, value, options ) {
		if( value == null ) {
			ocme.html.addClass( options, 'control-label-empty' );
		}
		
		ocme.html.addClass('control-label');
		
		return '<label' + ( name != null ? ' for="' + name + '"' : '' ) + ocme.html.attributes( options || {} ) + '>' + trans( value ) + '</label>';
	};
	
	public.input = function( type, name, value, options ){
		if( ! _.isObject( options ) ) {
			options = {};
		}
		
		if( typeof options.type == 'undefined' ) {
			options['type'] = type;
		}
		
		if( typeof options.name == 'undefined' && typeof name != 'undefined' && name !== null ) {
			options['name'] = name;
		}
		
		if( typeof options.value == 'undefined' && typeof value != 'undefined' && value !== null ) {
			options['value'] = value;
		}
		
		if( typeof options.name != 'undefined' ) {
			options.name = public.transformName( options.name );
		}
		
		return '<input' + ocme.html.attributes( options ) + ' />';
	};
	
	public.text = function( name, value, options ) {
		return public.input('text', name, value, options);
	};
	
	public.password = function( name, options ){
		return public.input('password', name, '', options);
	};
	
	public.hidden = function( name, value, options ) {
		return public.input('hidden', name, value, options);
	};
	
	public.email = function( name, value, options ){
		return public.input('email', name, value, options);
	};
	
	public.url = function( name, value, options ){
		return public.input('url', name, value, options);
	};
	
	public.file = function( name, options ){
		return public.input('file', name, null, options);
	};
	
	public.textarea = function( name, value, options ){
		if( typeof options.name == 'undefined' ) {
			options.name = name;
		}
		
		if( typeof options.name != 'undefined' ) {
			options.name = public.transformName( options.name );
		}
		
		return '<textarea' + ocme.html.attributes( options ) + '>' + _.escape( value ) + '</textarea>';
	};
	
	public.select = function( name, list, selected, options ) {
		var html = [];
		
		if( typeof options.name == 'undefined' && ! _.isNull( name ) ) {
			options.name = name;
		}
		
		if( typeof options.name != 'undefined' ) {
			options.name = public.transformName( options.name );
		}
		
		_.each(list, function(v){
			html.push( public.getSelectOption( v.name, v.value, selected ) );
		});
		
		options = protected.setTextAreaSize( options );
		
		return '<select' + ocme.html.attributes( options ) + '>' + html.join('') + '</select>';
	};
	
	public.getSelectOption = function( display, value, selected ) {
		if( _.isArray( display ) ) {
			return protected.optionGroup( display, value, selected );
		}
		
		return protected.option( display, value, selected );
	};
	
	public.checkbox = function( name, value, checked, options ) {
		if( typeof value == 'undefined' ) {
			value = 1;
		}
		
		if( typeof checked == 'undefined' ) {
			checked = null;
		}
		
		return protected.checkable('checkbox', name, value, checked, options);
	};
	
	public.radio = function( name, value, checked, options ) {
		if( typeof value == 'undefined' ) {
			value = null;
		}
		
		if( _.isNull( value ) ) {
			value = name;
		}
		
		return protected.checkable('radio', name, value, checked, options);
	};
	
	public.reset = function(value, attributes) {
		return public.input('reset', null, value, attributes);
	};
	
	public.image = function(url, name, attributes) {
		attributes['src'] = url;
		
		return public.input('image', name, null, attributes);
	};
	
	public.submit = function(value, options) {
		return public.input('submit', null, value, options);
	};
	
	public.button = function(value, options) {
		if( typeof options.type == 'undefined' ) {
			options.type = 'button';
		}
		
		return '<button' + ocme.html.attributes(options) + '>' + value + '</button>';
	};
	
	public.groupWrapper = function( label, input, options ){
		if( ! _.isObject( options ) ) {
			options = {};
		}
		
		ocme.html.addClass( options, 'form-group-wrapper' );
		
		var labelHtml = '',
			contentHtml = '';
		
		if( label != null ) {
			if( ! _.isObject( options.label ) ) {
				options.label = {};
			}
			
			if( typeof options.label.class == 'undefined' ) {
				ocme.html.addClass( options.label, 'col-lg-2' );
			}
			
			labelHtml = _.isFunction( label ) ? label( options.label ) : public.label( _.isObject( options.label ) ? options.label.name : null, label, options.label );
		}
		
		if( ! _.isFunction( input ) ) {
			if( ! _.isObject( options.content ) ) {
				options.content = {};
			}
			
			if( typeof options.content.class == 'undefined' ) {
				ocme.html.addClass( options.content, 'col-lg-10' );
			}
			
			ocme.html.addClass( options.content, 'control-content' );
			
			contentHtml = '<div' + ocme.html.attributes(options.content) + '>' + input + '</div>';
		}
		
		var group = '<div' + ocme.html.attributes( _.filter( options, function( v, k ){
			return k != 'label' && k != 'content';
		})) + '>' + labelHtml + contentHtml + '</div>';
		
		if( _.isFunction( input ) ) {
			group = $(group);
			
			input( group );
		}
		
		return group;
	};
	
	return public;
});

ocme.form = ocmeFramework.extension('form');