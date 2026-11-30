/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-mfp-filter', {
	
	props: {
		
		id: Number,
		
		index: Number,
		
		b64config: String,
		
		left_filters: Number,
		
		language_direction: String,
		
		b64users: String
		
	},
	
	data: function(){
		var vm = this;
		
		return {

			config: JSON.parse( ocme.b64.decode( vm.b64config ) ),

			users: JSON.parse( ocme.b64.decode( vm.b64users ) ),
			
			lockedClosingOpenedConditions: false,
			
			shownAllFilters: false,
			//hasAnyFilters: false,
		
			hiddenFilters: null,
			
			busy: false,
		
			mobileActive: false,
			
			lastMouseDownX: 0,
			lastMouseDownY: 0,
			lastMouseDownWasOutside: false,
			
			backdrop: null,
			
			isMounted: false
			
		};
	},
	
	computed: {
		
		labelShowMoreFilters: function(){
			var vm = this;
			
			if( vm.shownAllFilters && ! vm.hiddenFilters ) {
				return '<div class="ocme-mfp-f-loading-container" ><div class="ocme-mfp-f-status-prompt"><i class="ocme-mfp-f-loading-default"></i>	' + ocme.trans('text_loading') + '</div></div>';
			}
			
			if( vm.shownAllFilters && vm.hiddenFilters ) {
				return '<i class="ocme-fa ocme-fa-angle-up"></i> ' + ocme.trans('text_hide');
			}
			
			return '<i class="ocme-fa ocme-fa-angle-down"></i> ' + ocme.trans('text_show_more_filters').replace('%s', vm.left_filters);
		},
		
		labelApplyFilters: function(){
			var vm = this,
				label = vm.$filter.filtersToUrl() ? 'text_show_result' + ( vm.$filter.pagination().total > 1 ? 's' : '' ) : 'text_entry_filters',
				icon = 'ocme-fa ocme-fa-filter';
			
			if( _.contains([ 'loading', 'refreshing' ], vm.busy) ) {
				label = 'text_loading';
				icon = 'ocme-mfp-f-spinner';
			}
			
			return '<i class="' + icon + '"></i> ' + ocme.trans( label ).replace('%s', vm.$filter.pagination().total);
		}
	
	},
	
	watch: {
		
		busy: function(v){
			var vm = this;
			
			if( vm.hiddenFilters ) {
				vm.hiddenFilters.busy = v;
			}
			
			if( _.contains([ 'loading', 'resetting' ], v) ) {
				ocme.filter.fireEvents(vm.id, 'before_request', vm);
			}
		},
		
		mobileActive: function(v){
			var vm = this;
			
			if( v ) {
				var classes = [ 'ocme-mfp-f-widget-backdrop' ],
					clickable = _.get(vm.config, 'widget.backdrop.clickable')||[];
				
				switch( _.get(vm.config, 'widget.status') ) {
					case 'auto' :
					case 'always' : {
						classes.push( 'ocme-mfp-f-widget-backdrop-resolution-' + _.get(vm.config, 'widget.status') );
						
						break;
					}
					case 'resolution' : {
						classes.push( 'ocme-mfp-f-widget-backdrop-resolution-' + _.get(vm.config, 'widget.status_resolution') );
						
						break;
					}
				}
				
				vm.backdrop = jQuery('<div class="' + classes.join(' ') + '" style="background: ' + _.get(vm.config, 'widget.backdrop.background_color') + ';"></div>').appendTo( jQuery('body') ).click(function(e){
					e.preventDefault();
					
					if( _.includes( clickable, ocme.filter.get('device') ) || _.includes( clickable, '' ) ) {
						vm.toggleMobile();
					}
					
					return false;
				});
			} else if( vm.backdrop ) {
				vm.backdrop.remove();
				vm.backdrop = null;
			}
		}
		
	},
	
	beforeMount: function(){
		var vm = this;
		
		ocme.filter.fireEvents(vm.id, [ 'before_mount', 'before_render' ], vm);
	},
	
	mounted: function(){
		var vm = this;
		
		ocme.filter.modules.push( vm );
		
		document.body.addEventListener('click', vm.clickOnBody);
		document.addEventListener('mousedown', vm.mouseDownListener);
		
		ocme.eventHub.$on('filter.before-refresh', vm.beforeRefresh);
		ocme.eventHub.$on('filter.after-refresh', vm.afterRefresh);
		
		ocme.eventHub.$on('filter.before-render', vm.beforeRender);
		ocme.eventHub.$on('filter.after-render', vm.afterRender);
		
		if( _.get(vm.config, 'widget.button.position.type') == 'inline' ) {
			ocme.filter.addEvent(vm.id, [ 'mounted', 'after_render' ], function(){
				vm.createMobileFixedButtons();
			});
		} else {
			vm.createMobileFixedButtons();
		}
		
		jQuery('#ocme-mfp-filter-'+vm.id).addClass('ocme-mfp-f-initialized');
		
		switch( _.get(vm.config, 'widget.status') ) {
			case 'resolution' : {
				jQuery('html').addClass('ocme-mfp-f-widget-resolution-' + _.get(vm.config, 'widget.status_resolution'));
				
				break;
			}
			case 'auto' :
			case 'always' : {
				jQuery('html').addClass('ocme-mfp-f-widget-resolution-' + _.get(vm.config, 'widget.status'));
				
				break;
			}
		}
		
		ocme.filter.fireEvents(vm.id, [ 'mounted' ], vm);
		
		vm.isMounted = true;
	},
	
	destroyed: function(){
		var vm = this;
		
		document.body.removeEventListener('click', vm.clickOnBody);
		document.removeEventListener('mousedown', vm.mouseDownListener);
		
		ocme.eventHub.$off('filter.before-refresh', vm.beforeRefresh);
		ocme.eventHub.$off('filter.after-refresh', vm.afterRefresh);
		
		ocme.eventHub.$off('filter.before-render', vm.beforeRender);
		ocme.eventHub.$off('filter.after-render', vm.afterRender);
	},
	
	methods: {
		
		determinePosition: function( position ){
			var vm = this;
			
			if( position == 'auto' ) {
				return vm.language_direction == 'ltr' ? 'left' : 'right';
			}
			
			return position;
		},
		
		createMobileFixedButtons: function(){
			var vm = this,
				classes = [
					'ocme',
					'ocme-mfp-f-widget-buttons',
					'ocme-mfp-f-widget-buttons-' + _.get(vm.config, 'widget.button.position.type')
				],
				extra_class = [], 
				cnt;
			
			if( _.get(vm.config, 'widget.status') == '0' ) {
				return;
			}
			
			if( _.get(vm.config, 'widget.button.position.type') == 'fixed' ) {
				classes.push( 'ocme-mfp-f-widget-buttons-v-' + _.get(vm.config, 'widget.button.position.vertical') );
				classes.push( 'ocme-mfp-f-widget-buttons-h-' + _.get(vm.config, 'widget.button.position.horizontal') );
			} else {
				classes.push( 'ocme-mfp-f-widget-buttons-' + _.get(vm.config, 'widget.button.position.type') + '-' + vm.determinePosition( _.get(vm.config, 'widget.position') ) );
			}
			
			if( _.get(vm.config, 'widget.button.position.type') == 'inline' ) {
				classes.push( 'ocme-mfp-f-widget-buttons-' + vm.id );
			}
			
			cnt = jQuery('.'+classes.join('.'));
			
			if( ! cnt.length ) {
				cnt = jQuery('<div class="' + classes.join(' ') + '">');
				
				var parent = null,
					namespace = 'widget.button.' + ( _.get(vm.config, 'widget.button.position.type') == 'inline' ? 'inline' : 'default' ) + '.',
					position, fn;
				
				if( _.get(vm.config, namespace + 'container') != '' ) {
					try {
						fn = Function( _.get(vm.config, namespace + 'container') );

						parent = fn.call( vm );
					} catch( e ) {
						parent = null;
					}
				}
				
				if( _.isNull( parent ) || typeof parent == 'undefined' ) {
					if( _.get(vm.config, 'widget.button.position.type') == 'inline' ) {
						parent = jQuery( _.get(vm.config, 'ajax.main_selector') );
					} else {
						parent = jQuery('body');
					}
				}
				
				if( _.get(vm.config, 'widget.button.position.type') == 'inline' && _.get(vm.config, 'widget.button.inline.after_creating_btn' ) != '' ) {
					try {
						fn = Function( _.get(vm.config, 'widget.button.inline.after_creating_btn') );
							
						fn.call( vm );
					} catch( e ){};
				}
				
				if( _.get(vm.config, namespace + 'custom_css_classes' ) != '' ) {
					extra_class.push( _.get(vm.config, namespace + 'custom_css_classes' ) );
				}
				
				position = _.get(vm.config, namespace + 'position')||'prepend';
				
				if( ! _.includes( [ 'prepend', 'append', 'before', 'after' ], position ) ) {
					position = 'prepend';
				}
				
				parent[position]( cnt );
			
				if( _.get(vm.config, 'widget.status') == 'resolution' ) {
					extra_class.push( 'ocme-mfp-f-widget-buttons-resolution-' + _.get(vm.config, 'widget.status_resolution') );
				} else if( _.includes( [ 'auto', 'always' ], _.get(vm.config, 'widget.status') ) ) {
					extra_class.push( 'ocme-mfp-f-widget-buttons-resolution-' + _.get(vm.config, 'widget.status') );
				}

				if( extra_class.length ) {
					cnt.addClass( extra_class.join(' ') );
				}
			}
			
			if( ! cnt.find('.ocme-mfp-f-mobile-btn-' + vm.id).length ) {
				var $btn = jQuery(vm.$el).find('.ocme-mfp-f-mobile-btn').clone().removeClass('hidden').appendTo(cnt);
				
				$btn.find('button.ocme-mfp-btn').on('click', function(e){
					e.stopPropagation();

					vm.toggleMobile();
				});
				
				if( _.get(vm.config, 'widget.status') == 'resolution' ) {
					$btn.addClass( 'ocme-mfp-f-widget-button-resolution-' + _.get(vm.config, 'widget.status_resolution') );
				} else if( _.includes( [ 'auto', 'always' ], _.get(vm.config, 'widget.status') ) ) {
					$btn.addClass( 'ocme-mfp-f-widget-button-resolution-' + _.get(vm.config, 'widget.status') );
				}
			}
		},
		
		calcMobileButtonPosition: function(){
			var vm = this,
				margin = parseFloat( _.get(_.find(ocme.filter.modules, function(module){
					return _.get(module.config, 'widget.button.position.type') == _.get(vm.config, 'widget.button.position.type');
				}), 'config.widget.button.margin.top')||0 ),
				$btn, selector;			
			
			for( var i = 0; i < vm.index; i++ ) {
				selector = '.ocme-mfp-filter-index-' + i;
				selector += '.ocme-mfp-f-widget-button-position-' + _.get(vm.config, 'widget.button.position.type');
				
				if( _.get(vm.config, 'widget.button.position.type') == 'fixed' ) {
					selector += '.ocme-mfp-f-widget-button-position-v-' + _.get(vm.config, 'widget.button.position.vertical');
					selector += '.ocme-mfp-f-widget-button-position-h-' + _.get(vm.config, 'widget.button.position.horizontal');
				}
				
				$btn = jQuery(selector + ' .ocme-mfp-f-mobile-btn .ocme-mfp-btn').css({
					position: 'absolute',
					visibility: 'hidden',
					display: 'block!important'
				});
				
				margin += $btn['outer'+(_.get(vm.config, 'widget.button.position.type')=='sticked'?'Width':'Height')]() + 5;
				
				$btn.css({
					position: '',
					visibility: '',
					display: ''
				});
			}
			
			jQuery(vm.$el).find('.ocme-mfp-f-mobile-btn .ocme-mfp-btn').css('margin-' + (
				_.get(vm.config, 'widget.button.position.type') == 'fixed'
					&&
				_.get(vm.config, 'widget.button.position.vertical') == 'bottom'
					?
				'bottom' : 'top'
			), margin + 'px');
		},
		
		mouseDownListener: function(e){
			var vm = this;
			
			vm.lastMouseDownX = e.offsetX;
			vm.lastMouseDownY = e.offsetY;
			vm.lastMouseDownWasOutside = ! jQuery(e.target).closest( jQuery(vm.$el) ).length;
		},
		
		beforeRefresh: function( event ){
			var vm = this;
			
			vm.busy = event||'refreshing';
		},
		
		afterRefresh: function( response ){
			var vm = this;
			
			vm.busy = false;
		},
		
		beforeRender: function(){
			var vm = this;
			
			ocme.filter.fireEvents(vm.id, [ 'before_render' ], vm);
		},
		
		afterRender: function( response ){
			var vm = this;
			
			ocme.filter.fireEvents(vm.id, [ 'after_render' ], vm, response);
		},

		hasUrlFilters: function(){
			var uri = new URI( window.location );

			if( uri.hasQuery( ocme.config('filter.seo.url_parameter_name') ) ) {
				return true;
			}

			return false;
		},
		
		canApplyFilters: function(){
			var vm = this;
			
			if( vm.busy ) return false;

			if( vm.hasUrlFilters() ) return true;
			
			return vm.$filter.filtersToUrl() != null;
		},
		
		canResetFilters: function(){
			var vm = this;
			
			if( vm.busy ) return false;

			if( vm.hasUrlFilters() ) return true;
			
			return typeof _.find(vm.$filter.filters, function(v){
				return v.values.length > 0;
			}) != 'undefined';
		},
		
		registerCondition: function( condition ){
			condition.module_id = this.id;
			
			ocme.eventHub.$emit('filter.register-condition', condition);
		},
		
		change: function( cindex, values, opts ){
			ocme.eventHub.$emit('filter.change', this.id, cindex, values, opts);
		},
		
		refresh: function(){
			ocme.eventHub.$emit('filter.refresh', this.id);
		},
		
		load: function( route, callback, params, fail ) {
			ocme.eventHub.$emit('filter.load', this.id, route, callback, params, fail);
		},
		
		closeMobile: function(){
			var vm = this;
			
			if( ! vm.mobileActive ) {
				return;
			}
			
			vm.toggleMobile();
		},
		
		openMobile: function(){
			var vm = this;
			
			if( vm.mobileActive ) {
				return;
			}
			
			vm.toggleMobile();
		},
		
		toggleMobile: function(){
			var vm = this,
				classes = [ 'ocme-mfp-overflow-hidden' ];
			
			vm.mobileActive = ! vm.mobileActive;
			
			jQuery('#ocme-mfp-filter-'+vm.id)[vm.mobileActive?'addClass':'removeClass']('ocme-mfp-f-mobile-active');
			jQuery('body')[vm.mobileActive?'addClass':'removeClass'](classes.join(' '));
			
			if( vm.mobileActive ) {
				_.each(ocme.filter.modules, function(module){
					if( module.id != vm.id ) {
						module.closeMobile();
					}
				});
			}
		},
		
		toggleShowMoreFilters: function(){
			var vm = this;
			
			if( vm.hiddenFilters === false ) {
				return;
			}
			
			vm.shownAllFilters = ! vm.shownAllFilters;
			
			if( vm.shownAllFilters && vm.hiddenFilters === null ) {
				var data = vm.$filter.createRequestData( {}, vm.id );
				
				vm.hiddenFilters = false;
			
				if( vm.$filter.filtersToUrl() ) {
					data.ocmef_current = vm.$filter.filtersToUrl();
				}
				
				data.ocmef_conditions = (function(){
					var vtypes = {};
					
					_.each(vm.$filter.conditions, function( condition ){
						if( condition.module_id != vm.id ) return;
						
						var vtype = condition.getConfig('vtype');

						(vtypes[vtype] || (vtypes[vtype] = [])).push(_.map(['name', 'vid'], function(k){
							return condition.getConfig(k);
						}).join(':'));
					});
						
					return _.map(vtypes, function( v, k ){
						return k + ',' + v.join(',');
					}).join(';');
				})();

				ocme.eventHub.$emit('filter.load', 'conditions', data, function( response ){
					jQuery(vm.$el).find('#ocme-mfp-f-hidden-conditions-' + vm.id).html( response.data );
					
					vm.hiddenFilters = new Vue({
						el: '#ocme-mfp-f-hidden-conditions-' + vm.id,
						data: {
							busy: vm.busy,
							users: vm.users,
							config: vm.config,
							isMounted: vm.isMounted
						},
						methods: {
							load: vm.load,
							refresh: vm.refresh,
							change: vm.change,
							registerCondition: vm.registerCondition,
							applyFilters: vm.applyFilters
						}
					});
				});
			}
		},
		
		applyFilters: function(){
			var vm = this;
			
			if( _.get(vm.config, 'ajax.active') ) {
				if( vm.mobileActive ) {
					vm.closeMobile();
					
					return;
				}
			}
			
			vm.redirectToFilters();
		},
		
		redirectToFilters: function(){
			var vm = this;
			
			vm.busy = 'loading';
			
			window.location = vm.$filter.urlWithFilters( ocme.filter.get('redirect_url') ).readable();
		},
		
		resetFilters: function(){
			var vm = this;
			
			if( vm.$filter.urlHasFilters() && ! _.get(vm.config, 'ajax.active') ) {
				vm.busy = 'resetting';
				
				window.location = vm.$filter.urlWithoutFilters( ocme.filter.get('redirect_url') ).readable();
				
				return;
			}
			
			_.forEach(vm.$filter.conditions, function( condition ){
				if( condition.module_id == vm.id ) {
					condition.reset();
				}
			});
			
			ocme.eventHub.$emit('filter.refresh', vm.id, {
				busy: 'resetting'
			});
			
			if( _.get(vm.config, 'ajax.active') && vm.mobileActive ) {
				vm.closeMobile();
			}
		},
		
		clickOnBody: function(e){
			var vm = this,
				deltaX = e.offsetX - vm.lastMouseDownX,
				deltaY = e.offsetY - vm.lastMouseDownY,
				distSq = (deltaX * deltaX) + (deltaY * deltaY),
				isDrag = distSq > 3,
				isDragException = isDrag && ! vm.lastMouseDownWasOutside;

			if( vm.mobileActive && ! jQuery.contains(vm.$el, e.target) && ! isDragException ) {
				vm.toggleMobile();
			}
			
			vm.closeOpenedConditions();
		},
		
		closeOpenedConditions: function(){
			var vm = this;
			
			_.forEach(vm.$filter.conditions, function( condition ){
				condition.close();
			});
		},
		
		trans: function( key, params ) {
			return ocme.trans( key, params );
		}
		
	}
	
});

window.addEventListener('load', function () {
	
	Vue.prototype.$filter = new (function($){
		/**
		 * @type self
		 */
		var self = this;
		
		var refresh_timeout = null;
		
		var busy = false;
		
		var filters_to_url = null;
		
		var queue = [];
		
		var loading = false;
		
		self.uri = new URI( window.location );
		
		self.conditions = [];
		
		self.pagination_filters = null;
		
		self.config = {};
		
		self.history = 0;
		
		setTimeout(function(){
			window.onpopstate = function(e){
				if( e.state ) {
					if( _.get( e.state, 'data.module_id' ) ) {
						Vue.set(self, 'filters', self.flushLocalCache().urlToFilters( window.location ));

						self.processRefreshResponse( e.state.data.module_id, e.state.data.response, {
							pushState: false
						});
					}
				} else {
					var module = _.find( ocme.filter.modules, function( module ) { return _.get( module, 'config.ajax.active' ); } );

					if( module ) {
						Vue.set(self, 'filters', self.flushLocalCache().urlToFilters( window.location ));

						self.refresh( module.id, {
							pushState: false
						});
					}
				}

				self.history--;
			};
		}, 1000); // delay due Safari
		
		window.onpageshow = function(e){
			if( e.persisted ) {
				var module = _.find( ocme.filter.modules, function( module ) { return _.get( module, 'config.ajax.active' ); } );
				
				if( module ) {
					setTimeout(function(){
						Vue.set(self, 'filters', self.urlToFilters());
					}, 500);
				}
			}
		};

		// public functions ////////////////////////////////////////////////////////

		self.pagination = function(){
			if( self.pagination_filters ) {
				return self.pagination_filters;
			}
			
			return ocme.filter.get('pagination');
		};

		self.appliedFilters = function(){			
			if( self.uri.hasQuery( ocme.config('filter.seo.url_parameter_name') ) ) {
				var query = self.uri.query( true );

				return query[ocme.config('filter.seo.url_parameter_name')];
			}

			return null;
		};

		self.createRequestData = function( params, module_id, options ){
			var applied_filters;

			if( ! _.isObject( params ) ) {
				params = {};
			}

			if( module_id ) {
				params.ocmef_module_id = module_id;
			} else {
				params.ocmef_module_ids = {};
				
				_.forEach(ocme.filter.modules, function( module, key ){
					params.ocmef_module_ids[key+''] = module.id;
				});
			}

			params.ocmef_module_data = _.zipObject(_.values(params.ocmef_module_ids), _.map(params.ocmef_module_ids, function(){
				return {};
			}));
			
			if( ocme.filter.get('filter_data') ) {
				params.ocmef_filter_data = ocme.b64.encode( ocme.filter.get('filter_data') );
			}
			
			if( ocme.filter.get('url_query') ) {
				params.ocmef_url_query = ocme.filter.get('url_query');
				
				if( options && options.url_query_without_page ) {
					var uri = new URI('/?'+params.ocmef_url_query);
					
					uri.removeQuery('page');
					
					params.ocmef_url_query = uri.query();
				}

				params.ocmef_url_query = ocme.b64.encode( params.ocmef_url_query );
			}

			if( null != ( applied_filters = self.appliedFilters() ) && ! _.find(ocme.filter.modules, function(m){ return _.get(m.config, 'ajax.active'); }) ) {
				params[ocme.config('filter.seo.url_parameter_name')] = applied_filters;
			}

			return params;
		};
		
		self.urlHasFilters = function(){
			return self.uri.hasQuery( ocme.config('filter.seo.url_parameter_name') );
		};
		
		self.urlWithoutFilters = function( redirect_url ){
			var uri = new URI( redirect_url||window.location );

			if( uri.hasQuery( ocme.config('filter.seo.url_parameter_name') ) ) {
				uri.removeQuery( ocme.config('filter.seo.url_parameter_name') );
			}
			
			if( uri.hasQuery( 'page' ) ) {
				uri.removeQuery( 'page' );
			}
			
			return uri;
		},
		
		self.urlWithFilters = function( redirect_url ){
			var filters = self.filtersToUrl(),
				uri = self.urlWithoutFilters( redirect_url );

			if( filters ) {
				uri.addQuery(ocme.config('filter.seo.url_parameter_name'), filters);
			}
			
			return uri;
		},

		self.pushState = function( data ) {
			var uri = self.urlWithFilters( ocme.filter.get('redirect_url') );
			
			window.history.pushState({
				url: window.location+'',
				data: data||{}
			}, null, uri.readable() );
			
			self.history++;
		};

		self.urlToFilters = function( url ){
			var query = ( url ? new URI( url ) : self.uri ).query( true ),
				filters = [];

			if( query.hasOwnProperty( ocme.config('filter.seo.url_parameter_name') ) ) {
				var parts = query[ocme.config('filter.seo.url_parameter_name')].split('F-').map(function(v){
						return v.replace(/-$/, '');
					}).filter(function(v){
						return v !== '';
					}),
					regx = new RegExp('-(ORDT|ORT|ORD|OD|OV|OT|AV|V|I|R|T)'), values, filter;

				for( var i = 0; i < parts.length; i++ ) {
					values = parts[i].split(regx);
					
					filter = {
						name: values.shift(),
						key: values.length ? parts[i].match(regx)[1] : null,
						values: values.filter(function(v,k){
							return k % 2;
						})
					};

					if( /^(attribute|option|filter|feature)-[0-9]+$/.test( filter.name ) ) {
						filter.id = parseInt( filter.name.split('-')[1] );
						filter.name = filter.name.split('-')[0];
					}

					if( filter.values.length ) {
						filters.push( filter );
					}
				}
			}

			return filters;
		};
		
		self.getConditionFilters = function( condition ){
			return _.find( self.filters, function( filter ){
				var opts = _.pickBy(condition.params, function(v,k){
					return _.contains(['name','id'], k);
				});
				
				for( var i in opts ) {
					if( filter[i] != opts[i] ) {
						return false;
					}
				}
				
				return true;
			});
		};
		
		self.flushLocalCache = function(){
			filters_to_url = null;
			
			return self;
		};

		self.filtersToUrl = function(){
			if( filters_to_url !== null ) {
				return filters_to_url;
			}
			
			var filters = _.map(self.filters.filter(function(filter){
					return filter.values.length;
				}).sort(function(a,b){
					var ca = _.findIndex( self.conditions, function(v){
							return v.params.id == a.id && v.params.name == a.name;
						}),
						cb = _.findIndex( self.conditions, function(v){
							return v.params.id == b.id && v.params.name == b.name;
						});
					
					return ca - cb;
				}), function(filter){
					var condition = _.find( self.conditions, function(v){
							return v.params.id == filter.id && v.params.name == filter.name;
						}),
						key = filter.key||'V',
						name = filter.name,
						id = filter.id,
						type = filter.type,
						values_type = filter.values_type;
						
					if( condition ) {
						name = condition.params.name;
						id = condition.params.id;
						type = condition.params.type;
						values_type = condition.params.values_type;
					}

					if( id ) {
						name += '-' + id;
					}
					
					if( ! filter.key ) {
						if( type == 'range' ) {
							switch( values_type ) {
								case 'integer' : {
									key = 'I';

									break;
								}
								case 'float' : {
									key = 'R';

									break;
								}
								case 'date' : {
									key = 'RD';
									
									break;
								}
								case 'time' : {
									key = 'RT';
									
									break;
								}
								case 'datetime' : {
									key = 'RDT';
									
									break;
								}
							}
						} else if( type == 'text' ) {
							key = 'T';
						}

						if( filter.name == 'option' && ! _.contains(['checkbox', 'radio', 'select'], filter.option_type) ) {
							key = 'O' + key;
						}
						
						if( filter.condition_between_values == 'AND' ) {
							key = 'A' + key;
						}
					}

					return name + '-' + key + filter.values.join('-' + key);
				});

			if( ! filters.length ) {
				return null;
			}

			return filters_to_url = 'F-' + filters.join('-F-');
		};

		self.registerCondition = function( condition ){
			condition.id = self.conditions.length;

			self.conditions.push(condition);
		};
		
		self.htmlSpecialCharsDecode = function(text) {
			var map = {
				'&amp;': '&',
				'&#038;': "&",
				'&lt;': '<',
				'&gt;': '>',
				'&quot;': '"',
				'&#039;': "'",
				'&#8217;': "’",
				'&#8216;': "‘",
				'&#8211;': "–",
				'&#8212;': "—",
				'&#8230;': "…",
				'&#8221;': '”'
			};

			return text.replace(/\&[\w\d\#]{2,5}\;/g, function(m) { return map[m]; });
		};

		self.change = function( module_id, cindex, values, opts ){
			var condition = self.conditions[cindex],
				filter = self.getConditionFilters( condition );

			opts = _.extend({
				refresh: true,
				replace: true,
				url_query_without_page: true
			}, opts||{});

			if( typeof filter == 'undefined' ) {
				filter = _.extend({
					values: []
				}, condition.params);

				Vue.set(self, 'filters', self.filters.concat( [ filter ] ));
			}

			if( ! _.isArray( values ) ) {
				values = [ values ];
			}

			if( opts.replace ) {
				Vue.set(filter, 'values', values);
			} else {
				_.forEach(values, function(value){
					if( ! _.contains( filter.values, value + '' ) ) {
						Vue.set(filter, 'values', [ value + '' ].concat( filter.values ));
						
						if( condition.all_items ) {
							filter.values.sort(function(a,b){
								var sa = _.findIndex(condition.all_items, function(item){
										return item.id == a;
									}),
									sb = _.findIndex(condition.all_items, function(item){
										return item.id == b;
									});
									
								return sa - sb;
							});
						}
					} else {
						Vue.set(filter, 'values', _.without( filter.values, value + '' ));
					}
				});
			}
			
			self.flushLocalCache();
			
			if( opts.refresh ) {
				ocme.eventHub.$emit('filter.refresh', module_id, opts);
			} else if( opts.delay ) {
				clearTimeout( refresh_timeout );
				
				refresh_timeout = setTimeout(function(){
					ocme.eventHub.$emit('filter.refresh', module_id, opts);
				}, opts.delay);
			}
		};
		
		self.createWaitingLoader = function( cnt ){
			return '<div class="ocme-mfp-f-waiting-loader"><div class="ocme-mfp-f-waiting-loader-backdrop"></div><div class="ocme-mfp-f-waiting-loader-icon-wrapper"><div class="ocme-mfp-f-waiting-loader-icon-container"><span class="ocme-mfp-f-waiting-loader-icon"><svg viewBox="25 25 50 50"><circle cx="50" cy="50" r="20" stroke-width="2" stroke-miterlimit="10"></circle></svg></span></div></div></div>';
		};
		
		self.getModuleById = function( module_id ){
			return _.find(ocme.filter.modules, { id: module_id});
		};

		self.refresh = function( module_id, opts ){
			if( busy ) return;
			
			busy = 'refresh';
			
			var ajax_config = self.getModuleById( module_id ).config.ajax,
				options = _.extend({
					busy: 'refreshing',
					pushState: true,
					ajax: ajax_config.active == '1'
				}, opts||{}),
				data = self.createRequestData( {}, undefined, options );

			_.forEach(ocme.filter.modules, function(filter){
				data.ocmef_module_data[filter.id].hidden_filters = filter.hiddenFilters === null ? 0 : 1;
				
				if( _.has(filter,'config.other.only_availability') ) {
					data.ocmef_module_data[filter.id].only_availability = _.get(filter,'config.other.only_availability');
				}
			});

			if( self.filtersToUrl() ) {
				data[_.find(ocme.filter.modules, function(m){ return _.get(m.config, 'ajax.active'); }) ? ocme.config('filter.seo.url_parameter_name') : 'ocmef_current'] = self.filtersToUrl();
			}

			_.forEach(self.conditions, function( condition ){
				if( condition.extraParams ) {
					_.set( data, 'ocmef_conditions_params.' + condition.paramKeyName, condition.extraParams );
				}
			});

			ocme.eventHub.$emit('filter.before-refresh', options.busy);
			
			if( _.get(ajax_config, 'active') ) {
				ocme.eventHub.$emit('filter.before-render');
				
				jQuery( _.get( ajax_config, 'main_selector' ) ).addClass('ocme-mfp-f-main-container').addClass('ocme-mfp-f-waiting-for-results').prepend( self.createWaitingLoader() );
			}

			self.load('refresh', data, function( response ){
				busy = false;
				
				self.processRefreshResponse( module_id, response.data, options );
			});
		};
		
		self.processRefreshResponse = function( module_id, response, options ){
			var ajax_config = self.getModuleById( module_id ).config.ajax;
			
			if( typeof response == 'string' ) {
				var start = response.indexOf('{'),
					end = response.lastIndexOf('}');
				
				try {
					response = JSON.parse(response.substring(start, end+1));
				} catch(e) {
					response = {};
				}
			}
			
			if( response.status == 'success' ) {
				self.pagination_filters = response.data.pagination;

				_.forEach(self.conditions, function( condition ){
					var updated = false;

					_.forEach(response.data.modules, function( module ){
						for( var i = 0; i < module.conditions.length; i++ ) {
							if( condition.module_id == module.id && condition.is( module.conditions[i].params ) ) {
								updated = true;

								condition.updateData( module.conditions[i].data );

								break;
							}
						}
					});

					if( ! updated ) {
						condition.updateData();
					}
				});

				if( _.get(ajax_config, 'active') ) {
					if( _.get(response, 'data.ajax') && jQuery( _.get( ajax_config, 'main_selector' ) ).length ) {
						var html = jQuery('<tmp>').html( ocme.b64.decode( response.data.ajax.content ) );

						jQuery('title').text( response.data.ajax.meta.title );

						_.forEach(['main', 'breadcrumb', 'header', 'pagination'], function( name ){
							var selector = _.get( ajax_config, name + '_selector'),
								source = jQuery( selector ),
								destination = html.find( selector );

							if( source.length && destination.length ) {
								source.html( destination.html() );

								if( name == 'main' ) {
									source.removeClass('ocme-mfp-f-waiting-for-results');
								}
							}
						});

						if( options.pushState ) {
							try {
								self.pushState({
									module_id: module_id,
									response: response
								});
							} catch( e ) {};
						}

						ocme.eventHub.$emit('filter.after-render', response);
					} else {
						ocme.filter.modules[0].redirectToFilters();
					}
				}
			}

			ocme.eventHub.$emit('filter.after-refresh', response);
		};

		self.load = function( route, params, success, fail ) {
			if( loading ) {
				queue.push({
					route: route,
					params: params,
					success: success,
					fail: fail
				});
				
				return;
			}
			
			loading = true;
			
			var url = ocme.config('filter.url') + route,
				attempts = 0;

			if( ! _.isObject( params ) ) {
				params = {};
			}

			if( '' != ( params = ocme.utils().url.params( params ) ) ) {
				url += url.indexOf('?') < 0 ? '?' : '&';
				url += params;
			}

			function send() {
				attempts++;
				
				Vue.http.get( url ).then(function( response ){
					loading = false;
					
					if( typeof success == 'function' ) {
						success( response );
					}
					
					if( queue.length ) {
						var next = queue.shift();
						
						self.load( next.route, next.params, next.success, next.fail );
					}
				}).catch(function( response ){
					if( attempts < 3 ) {
						send();
						
						return;
					}
				
					if( typeof fail == 'function' ) {
						fail( response );
					}
				});
			}
			
			send();
		};

		// private functions /////////////////////////////////////////////////////
	
		// register events /////////////////////////////////////////////////////////

		ocme.eventHub.$on('filter.load', self.load);
		ocme.eventHub.$on('filter.change', self.change);
		ocme.eventHub.$on('filter.refresh', self.refresh);
		ocme.eventHub.$on('filter.register-condition', self.registerCondition);
		
		// init ////////////////////////////////////////////////////////////////
		
		self.filters = self.urlToFilters();
		
		return self;
	})(jQuery);
	
	ocme.filter = new function(){
		var data = {},
			events = [],
			initialized = false;
		
		return {
			set: function(d){
				data = _.extend(data,d);
			},
			get: function(n){
				return _.get(data,n);
			},
			modules: [],
			fireEvents: function( id, triggers, self ){
				if( ! _.isArray( triggers ) ) {
					triggers = [ triggers ];
				}
				
				_.each(events, function( event ){
					if( event.id == id && _.contains( triggers, event.trigger ) ) {
						event.callback( event.trigger, self );
					}
				});
			},
			addEvent: function( id, triggers, callback ){
				if( ! _.isArray( triggers ) ) {
					triggers = [ triggers ];
				}
				
				_.each(triggers, function(trigger){
					events.push({
						id: id,
						trigger: trigger,
						callback: function( trigger, self ) {
							try {
								callback( trigger, self );
							} catch (e) {
								console.log(e);
							}
						}
					});
				});
			},
			init: function(){
				if( initialized ) return;
				
				initialized = true;
				
				$('.ocme-mfp-filter').each(function(){
					var id = $(this).attr('id');

					new Vue({

						el: '#' + id

					});
				});
			}
		};
	};
});