/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-filter-indexation', {
	
	props: {
		
		url: String,
		
		url_filter: String,
		
		autostart: Boolean,
		
		editable: Boolean
		
	},
	
	data: function(){
		var vm = this;
		
		return {
			config: {},
			panels: [],
			
			queue: [],
			prev: null,
			
			initialized: false,
			
			busy: false,
			stopping: false,
			waiting: false
		};
	},
	
	computed: {
		
		curr: function(){
			var vm = this;
			
			if( ! vm.queue.length ) {
				return {};
			}
			
			return vm.queue[0];
		}
		
	},
	
	mounted: function(){
		var vm = this;
		
		vm.request(['get_panels', 'get_config'], {}, function(){
			vm.initialized = true;
			
			if( vm.autostart && vm.canReindex() ) {
				vm.reindex();
			}
			
			return true;
		});
	},
	
	methods: {
		
		percent: function( panel ){
			var vm = this,
				missing;
			
			if( vm.prev && vm.prev.button.panel.type == panel.type && vm.prev.page == vm.prev.pages && vm.waiting ) {
				return '100%';
			}
			
			if( vm.queue.length && vm.curr.button.panel.type == panel.type ) {
				return Math.round( ( vm.curr.page - 1 ) / vm.curr.pages * 100 ) + '%';
			}
			
			if( null != ( missing = _.find( panel.items, function(o){ return o.missing; } ) ) ) {
				if( missing.total < missing.missing ) {
					return '0%';
				}
				
				return Math.round( ( ( missing.total - missing.missing ) / missing.total ) * 100 ) + '%';
			}
			
			return '100%';
		},
		
		canReindex: function( panel ){
			var vm = this;
			
			function find( p ) {
				return _.filter(p.items, function(item){
					return item.redundant || item.missing;
				}).length > 0;
			}
			
			if( typeof panel == 'undefined' ) {
				return _.filter( vm.panels, function( panel ){
					return find( panel );
				}).length > 0;
			}
			
			if( panel.type == 'product' ) {
				return true;
			}
			
			return find( panel );
		},
			
		validateModifyPermission: function(){
			var vm = this;				

			if( ! vm.editable ) {
				Swal.fire({
					icon: 'error',
					title: ocme.trans('error_permission')
				});

				return false;
			}

			return true;
		},
		
		createQueue: function( button ){
			var vm = this;
			
			function create( btn ) {
				_.forEach( btn.panel.items, function( item ){
					if( ( btn.panel.type == 'product' && btn.key == 'all' ) || item.redundant || item.missing ) {
						var pages = 1;

						if( btn.panel.type == 'product' ) {
							pages = item.total / vm.config.limit;
						} else if( item.missing ) {
							pages = Math.max( 1, item.missing ) / vm.config.limit;
						}

						vm.queue.push({
							button: btn,
							item: item,
							page: 1,
							pages: Math.ceil( pages ),
							params: _.extend( item.params||{}, btn.params||{} )
						});
					}
				});
			}
			
			if( typeof button == 'undefined' ) {
				_.each(vm.panels, function(p){
					_.each(vm.buttons(p), function( button ){
						if( button.key != 'all' && button.type != 'danger' ) {
							create( button );
						}
					});
				});
			} else {
				create( button );
			}
		},
		
		clickButton: function( button ){
			var vm = this,
				type = button.type || 'primary';
			
			if( ! vm.validateModifyPermission() ) {
				return;
			}
			
			if( type == 'danger' ) {
				Swal.fire({
					icon: 'warning',
					title: ocme.trans('text_are_you_sure_remove'),
					showCancelButton: true
				}).then(function(r){
					if( r.isConfirmed ) {
						vm.removeData( button );
					}
				});
				
				return;
			}
			
			return vm.reindex( button );
		},
		
		removeData: function( button ){
			var vm = this;
			
			vm.queue.push({
				button: button,
				item: button.panel,
				page: 1,
				pages: 1
			});
			
			vm.busy = button.panel.type;
			
			vm.request(['remove_data'], {
				type: vm.busy
			}, function(){
				vm.busy = true;
				vm.prev = null;
				vm.queue = [];
				
				vm.request('get_panels', {}, function(){
					vm.busy = false;
				});
			});
		},
		
		reindex: function( button ){
			var vm = this;
			
			vm.createQueue( button );
			//console.log(vm.queue);
			vm.next( undefined, button );
		},
		
		buttons: function( panel ){
			var vm = this,
				buttons = [];
			
			if( panel.type == 'product' ) {
				_.each( panel.items, function( item ){
					buttons.push({
						name: ocme.trans('text_reindex_all'),
						total: item.total,
						panel: panel,
						key: 'all',
						params: item.missing ? { first_new: true } : {}
					});
					
					if( item.missing ) {
						buttons.push({
							name: ocme.trans('text_reindex_new'),
							panel: panel,
							total: item.missing,
							params: {
								only_new: true
							}
						});
					}
				});
			} else {
				buttons.push({
					name: ocme.trans('text_reindex_new'),
					panel: panel
				});
			}
			
			buttons.push({
				name: ocme.trans('text_remove_data'),
				panel: panel,
				type: 'danger'
			});
			
			return buttons;
		},
		
		canClickButton: function( button ){
			var vm = this,
				type = button.type || 'primary';
			
			if( type == 'danger' ) {
				return true;
			}
			
			return vm.canReindex( button.panel );
		},
		
		next: function( prev, button ){
			var vm = this,
				curr;
			
			if( ! vm.queue.length ) {
				return false;
			}
			
			curr = vm.curr;
			
			vm.busy = curr.button.panel.type;
			
			if( prev && prev.button.panel.type == curr.button.panel.type && curr.page == 1 ) {
				vm.waiting = true;
				
				setTimeout(function(){
					vm.waiting = false;
					
					vm.next();
				}, 1000);
				
				return true;
			}
			
			vm.request(['reindex'], {
				type: vm.busy,
				page: curr.page,
				params: curr.params
			}, function( response ){
				var n = false;
				
				if( response.body.status == 'error' ) {
					Swal.fire({
						icon: 'error',
						html: response.body.error.msg + ( response.body.error.details ? '<hr /><code>' + response.body.error.details + '</code>' : '' )
					});
				} else {				
					if( curr.item.redundant ) {
						curr.item.redundant = 0;
					}

					if( curr.item.missing ) {
						curr.item.missing = Math.max( 0, curr.item.missing - vm.config.limit );

						if( curr.params.hasOwnProperty('first_new') || ! curr.item.missing ) {
							delete curr.params.first_new;
						}
					}

					if( curr.page < curr.pages ) {
						curr.page++;
						n = true;
					} else {
						vm.prev = vm.queue.shift();
					}

					vm.busy = false;

					if( vm.stopping ) {
						vm.stopping = false;
						vm.queue = [];
						vm.prev = null;

						return;
					}
				}
				
				if( n ) {					
					vm.next( curr );
				} else {
					vm.busy = curr.button.panel.type;
					
					vm.waiting = true;
					
					vm.request('get_panels', {}, function(){
						vm.busy = false;
						vm.waiting = false;
						vm.queue = [];
						
						if( ! button && vm.canReindex() ) {
							vm.reindex();
						} else if( vm.autostart ) {
							Swal.fire({
								icon: 'success',
								title: ocme.trans('text_indexation_finished')
							}).then(function(){
								document.location = vm.url_filter;
							});
						}
					});
				}
			});
			
			return true;
		},
		
		stop: function(){
			var vm = this;
			
			if( vm.busy ) {
				vm.stopping = true;
			}
		},
		
		request: function( actions, params, callback, fail ){
			var vm = this;
			
			if( ! _.isArray( actions ) ) {
				actions = [ actions ];
			}
			
			if( ! vm.busy ) {
				vm.busy = true;
			}
			
			Vue.http.post( vm.url, _.extend({
				actions: actions
			}, params||{}) ).then(function( response ){
				if( vm.busy === true ) {
					vm.busy = false;
				}
				
				if( response.body.status == 'success' ) {
					if( response.body.hasOwnProperty('data') ) {
						_.forEach( response.body.data, function(v,k){
							if( typeof vm[k] != 'undefined' ) {
								vm[k] = v;
							}
						});
					}
				}
				
				if( typeof callback == 'function' ) {
					if( ! callback( response ) ) {
						return;
					}
				}
			}).catch(function( response ){
				if( typeof fail == 'function' ) {
					fail( response );
				}
			});
		}
	}
	
});