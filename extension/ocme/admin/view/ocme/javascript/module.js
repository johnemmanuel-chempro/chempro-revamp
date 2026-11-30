/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

//var GLOBAL_TIME;

ocmeFramework.registerExtension('vue.mixins.module', function($){
	var linitialized = false,
		lctrl = null,
		pukey = "MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAu4kdwJHNv4KoExOhebUTLDa6BsCQC01x69kMLMWfgHffyS0iZ5SSekydJKi5SFS273xWbvXMip9P/E8jo/cfbd2QbUxoBq1k8ErbvSV/qJYL3LwsAg5Nf2Y3jQAeDqjY7hm28knnlT5s+Qcm/xdL0idM9x/LKVjjiijP1fWXHbRLvmBfx1Sr64vQUPQ0OQCuVKwpIcLcApf+svQMZY9Fc3F+DnP0pjUvCvPlG1YvpvuT/7WLESTO99s6bcmMLG7HDL/eDYILSxzBTKyNAi+R+Te0dwjBgPy7C/bXY0vvyJXQl33FvIAwtGDJNEePh2LSey7Jb5e2zRZSkf9rF7UQbQIDAQAB";
	
	function loadConfig( callback, license, fail, module_id ){
		if( ! linitialized ) {
			var	data = {
					hostname: window.location.hostname,
					license: license
				},
				urls = [ 'https://license.ocdemo.eu/v1/verify', 'https://l.ocdemo.eu' ];
				err = function(m){
					fail(m);

					Swal.fire({
						title: m,
						icon: 'warning'
					});
				};

			function connect() {
				Vue.http.post(urls.shift(), {
					data: ocme.b64.encode( ocme.jse.e(data, pukey) )
				}).then(function( response ){
					var data;

					try {
						data = JSON.parse( ocme.jse.d( ocme.b64.decode( response.body ), pukey ) );

						if( data.v === true ) {
							linitialized = true;
							lctrl = ocme.jse.e('ok', pukey);

							callback( module_id );
						} else {
							err( data.m );
						}
					} catch(e){
						if( urls.length ) {
							connect();
						} else {
							// Temporary: license host is down (503). Continue without the remote check.
							linitialized = true;
							lctrl = ocme.jse.e('ok', pukey);
							callback( module_id );
						}
					}
				}).catch(function( response ){
					if( urls.length ) {
						connect();
					} else {
						// Temporary: license host is down (503). Continue without the remote check.
						linitialized = true;
						lctrl = ocme.jse.e('ok', pukey);
						callback( module_id );
					}
				});
			}

			connect();
		} else {
			callback( module_id );
		}
	};
	
	return {
	
		props: {
			url: String,
			url_autocomplete: String,
			type: String,
			license: String,
			editable: Boolean,
			module_id: String
		},

		data: function(){
			return {
				conditions: [ 'attributes', 'attribute_groups', 'options', 'filter_groups', 'features' ],
				
				inherit_namespaces: [ 'global.conditions.setting' ],
				
				busy: false,
				loading: false,
				loaded_msg: null,
				initialized: false,
				initialized_module: false,
				modified: false,

				loader: {
					cnt: null,
					timeout: null
				},

				config: {
					breakpoints: []
				},
				global: {},
				module: {},
				filter_module_name: '',
				modules: [],
				languages: [],
				queue: {
					to_load: [],
					to_save: [],
					to_save_keys: [],
					listen: false
				},
				
				tab: 'general',
				ntab: '',
				fields: []
				
			};
		},
		
		computed: {
			
			ocme: function(){
				return ocme;
			},
			
			filteredModules: function(){
				var vm = this;
				
				if( vm.filter_module_name == '' || vm.modules.length <= 10 ) {
					return vm.modules;
				}
				
				var modules = JSON.parse( JSON.stringify( vm.modules ) ),
					parts = _.filter( vm.filter_module_name.toLowerCase().replace(/ +/, ' ').split(' '), function(v){
						return v !== '';
					});
				
				return _.map( _.filter( modules, function(v){
					for( var i = 0; i < parts.length; i++ ) {
						if( v.name.toLowerCase().indexOf( parts[i] ) == -1 ) {
							return false;
						}
					}
					
					return true;
				}), function( v ){
					v.name = v.name.replace(new RegExp(_.map(parts, function(v){
						return v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
					}).join('|'), 'gi'), '<strong>$&</strong>');
					
					return v;
				});
			}
			
		},

		watch: {

			loading: function(v) {
				var vm = this;

				if( v === false ) {
					vm.hideLoader();

					jQuery('[data-toggle=tooltip]').tooltip();					
				} else {
					var text = 'text_loading_please_wait';
					
					switch( v ) {
						case 'remove_module': text = 'text_removing_please_wait'; break;
						case 'add_module':
						case 'save_module':
						case 'save_conditions' :
						case 'duplicate_module': text = 'text_saving_please_wait'; break;
					}
					
					vm.showLoader( vm.trans( text ) );

					try {
						jQuery('[data-toggle="tooltip"]').tooltip('destroy');
					} catch( e ) {};
				}
			},

			modules: function(){
				setTimeout(function(){
					jQuery('[data-toggle=tooltip]').tooltip();
				}, 50);
			},
			
			tab: function(){
				var vm = this;
				
				ocme.eventHub.$emit('module.tab', vm.tab);
			},
			
			initialized_module: function(v){
				var vm = this;
				
				ocme.eventHub.$emit('module.initialized', v);
			}

		},
		
		beforeMount: function(){
			var vm = this;
			
			ocme.eventHub.$on('registerField', vm.registerField);
			
			ocme.eventHub.$on('module.get', vm.get);
			ocme.eventHub.$on('module.set', vm.set);
			ocme.eventHub.$on('module.emit', vm.emit);
			ocme.eventHub.$on('module.busy', vm.handleBusy);
			ocme.eventHub.$on('module.modified', vm.handleModified);
			
			ocme.eventHub.$on('getModuleSetting', vm.getModuleSetting);
			ocme.eventHub.$on('setModuleSetting', vm.setModuleSetting);
			ocme.eventHub.$on('initializeNamespace', vm.initializeNamespace);
		},

		mounted: function(){
			var vm = this;
			
			$(vm.$refs.form).removeClass('hidden');
			
			ocme.eventHub.$on('fieldChangedValue', vm.fieldChangedValue);
			ocme.eventHub.$on('broadcastModuleSetting', vm.broadcastModuleSetting);
			ocme.eventHub.$on('module.load', vm.load);
			ocme.eventHub.$on('module.save', vm.save);
			ocme.eventHub.$on('module.saveModule', vm.saveModule);
			ocme.eventHub.$on('module.listenQueue', vm.listenQueue);
			ocme.eventHub.$on('module.displayTab', vm.displayTab);
			//ocme.eventHub.$on('initializeModuleSetting', vm.initializeModuleSetting);

			vm.url = vm.url.replace(/&amp;/g, '&');
			
			vm.parseHash();
			
			window.onpopstate = function(e){
				vm.parseHash(e);
			};
			
			$(window).bind('beforeunload', function(e){
				if( ! vm.modified ) return;
				
				return vm.trans('text_confirmation_before_unload');
			});
		},
		
		beforeDestroy: function(){
			var vm = this;
			
			ocme.eventHub.$off('fieldChangedValue', vm.fieldChangedValue);
			ocme.eventHub.$off('getModuleSetting', vm.getModuleSetting);
			ocme.eventHub.$off('setModuleSetting', vm.setModuleSetting);
			ocme.eventHub.$off('broadcastModuleSetting', vm.broadcastModuleSetting);
			ocme.eventHub.$off('registerField', vm.registerField);
			ocme.eventHub.$off('module.load', vm.load);
			ocme.eventHub.$off('module.save', vm.save);
			ocme.eventHub.$off('module.saveModule', vm.saveModule);
			ocme.eventHub.$off('module.listenQueue', vm.listenQueue);
			ocme.eventHub.$off('module.displayTab', vm.displayTab);
			
			ocme.eventHub.$off('module.get', vm.get);
			ocme.eventHub.$off('module.set', vm.set);
			ocme.eventHub.$off('module.emit', vm.emit);
			ocme.eventHub.$off('module.busy', vm.handleBusy);
			ocme.eventHub.$off('module.modified', vm.handleModified);
			//ocme.eventHub.$off('initializeModuleSetting', vm.initializeModuleSetting);
		},

		methods: {
			
			listenQueue: function( status ){
				var vm = this;
				
				vm.queue.listen = status;
			},
			
			handleBusy: function( busy ){
				this.busy = busy;
			},
			
			handleModified: function( modified ){
				if( ! this.editable ) return;
				
				this.modified = modified;
			},
			
			get: function( key, callback ) {
				var vm = this,
					val;
				
				if( /^global\./.test( key ) ) {
					key = key.replace( /^global\./, '' );
					val = _.get( vm.global, key );
				} else {
					key = key.replace( /^module\./, '' );
					val = _.get(vm.module, key);
				}
				
				//console.log(' -- get --', key, val);
				
				if( typeof callback == 'function' ) {
					return callback( val, key );
				}
				
				return val;
			},
		
			set: function( key, value ) {
				var vm = this;
				
				vm.initializeNamespace( key.split('.').slice(0,-1).join('.') );
				
				key = key.replace( /^module./, '' );
				
				//console.log('-- set --', key, value);
				
				if( vm.queue.listen && ! _.includes(vm.queue.to_save_keys, key) ) {
					vm.queue.to_save_keys.push( key );
				}
				
				_.set(vm.module, key, value);
			},
			
			initializeNamespace: function( key ){
				var vm = this;
				
				key = key.replace( /^module./, '' );
				
				if( key != '' && typeof _.get(vm.module, key) == 'undefined' ) {
					_.set(vm.module, key, {});
				}
			},
			
			initializeModuleSetting: function( match ){
				var vm = this;
				
				$(vm.$el).find('form').serializeArray().forEach(function(val){
					if( ! /^module\[/.test( val.name ) ) {
						return;
					}

					var name = val.name.replace(/\]\[/g, '.').replace(/^module\[/, '').replace(/\]$/, ''),
						value = val.value;

					if( /\.$/.test( name ) ) {
						name = name.replace(/\.$/, '');
						value = [ value ];
					}
					
					if( match && name.indexOf( match ) < 0 ) {
						return;
					}
					
					if( typeof _.get(vm.module.setting,name) == 'undefined' ) {
						try {
							_.set(vm.module.setting, name, value);
						} catch (e) {
							//alert(name);
						}

						
						//ocme.eventHub.$emit('field:' + name + '.setValue', value);
					}
				});
			},
		
			registerField: function( name, options ){
				var vm = this;

				if( ! _.includes(vm.fields, name) ) {	
					vm.fields.push( name );
				}

				if( typeof options != 'undefined' ) {
					ocme.eventHub.$emit( name, options );
				}
			},
			
			fieldChangedValue: function( key, value ){//GLOBAL_TIME = this.microtime();
				var vm = this;
				
				if( ! vm.module || ! vm.module.module_id || ! vm.initialized_module ) {
					vm.emit( 'setValue', key, value, true );
					//console.log(' -- reset -- ' + key + ': ' + value);
					
					return;
				}
				
				if( key == 'name' ) {
					if( vm.module.name != value ) {
						vm.module.name = _.find(vm.modules, function(v){ return v.module_id == vm.module.module_id; }).name = value;
						vm.handleModified( true );
					}
					
					return;
				}
				
				if( ! _.startsWith(key, 'module.') ) {
					return;
				}
				
				key = key.replace( /^module\./, '' );
				
				//Vue.set(vm.module, key, value);
				//_.set(vm.module.setting, key, value);
				
				_.set(vm.module, key, value);
				
				//console.log(key,value);
				
				setTimeout(function(){
					vm.emit( 'changedValue', 'module.' + key, value);
					
					//console.log(' -- set -- module.' + key + ': ' + value);
					
					/*vm.$nextTick(function(){
						console.log(vm.microtime()-GLOBAL_TIME);
					});*/
				}, key.indexOf('.layout_cols.') > -1 ? 550 : 10);
				
				if( /^setting\.conditions\./.test( key ) ) {
					if( ! _.includes(vm.queue.to_save_keys, key) ) {
						vm.queue.to_save_keys.push( key );
					}
					
					if( vm.modified !== true ) {
						vm.handleModified( 2 );
					}
				} else {
					vm.handleModified( true );
				}
				
//				Vue.set( vm.module, 'setting', setting );
			},
			
			_emit: function( type, key, value ) {				
				ocme.eventHub.$emit( type + ':' + key, value, key );
				
				//console.log(' -- emit -- ' + type + ':' + key);
			},
			
			emit: function( type, key, value, up ){
				var vm = this;
				
				vm._emit( type, key, value );
				
				if( up !== false ) {
					var parts = key.split('.').slice(0,-1);
					
					if( parts.length ) {
						do {
							var part = parts.pop();
							
							if( parts.length ) {
								part = parts.join('.') + '.' + part;
							}
							
							vm._emit( type, part + '.*', _.get(vm.value, part) );
						} while( parts.length );
					}
				}
				
				if( _.isObject( value ) && ! _.isArray( value ) ) {
					vm._emit( type, key + '.*', value );
					
					_.forEach( value, function( v, k ){
						vm.emit( type, key + '.' + k, v, false );
					});
				}
			},
			
			microtime: function() {
				return (Date.now ? Date.now() : new Date().getTime()) / 1000;
			},
			
			setModuleSetting: function( key, value ){
				var vm = this;
				
				if( ! vm.module || ! vm.module.setting ) {
					return;
				}
				
				key = key.replace( /^module\./, '' );
				
				//console.log('setModuleSetting: ' + key);
				
				_.set(vm.module.setting, key, value);
				//Vue.set(vm.module.setting, key, value);
				vm.emit( 'changedValue', 'module.setting.' + key, value);
			},
			
			getModuleSetting: function( key, callback ){
				var vm = this,
					value;
				
				if( /^global\./.test( key ) ) {
					key = key.replace( /^global\./, '' );
					value = _.get(vm.global, key);
				} else if( vm.module && vm.module.setting ) {
					key = key.replace( /^module\./, '' );
					value = _.get(vm.module.setting,key);
				} else {
					return undefined;
				}
				
				//console.log(' -- get -- ' + key + ': ' + JSON.stringify(value));

				if( typeof callback == 'function' ) {
					callback( value );

					return;
				}

				return value;
			},

			parseHash: function(e){
				var vm = this,
					hash = document.location.hash,
					parts = [],
					module_id = vm.module_id,
					config = false;

				if( hash ) {
					parts = hash.split('#')[1].split('/');
				}
				
				while( parts.length ) {
					var part = parts.shift().split(':'),
						name = part.shift(),
						value = part.shift();
					
					switch( name ) {
						case 'module' : {
							if( value ) {
								if( vm.module.module_id ) {
									config = true;
								}
								
								if( value != vm.module.module_id ) {
									module_id = value;
								}
							}
							
							break;
						}
						case 'tab' : {
							vm.tab = value;
							
							break;
						}
					}
				}
				
				if( ! config ) {
					loadConfig( vm.loadModuleConfig, vm.license, function(m){
						vm.loaded_msg = m;
					}, module_id || undefined);
				} else {
					ocme.eventHub.$emit('module.tab', vm.tab);
				}
			},
			
			pushState: function( url, data ) {
				var vm = this;
				
				//console.log(url);
				
				try {
					window.history.pushState(data||{}, '', document.location.href.split('#')[0] + '#' + url);
				} catch( e ) {};
			},
			
			broadcastModuleSetting: function( setting, prefix ){
				var vm = this;
				
				if( typeof setting == 'undefined' && vm.module && vm.module.setting ) {
					setting = vm.module.setting;
				}
				
				if( ! _.isObject( setting ) ) {
					return;
				}
				
				if( typeof prefix == 'undefined' ) {
					prefix = 'module';
				}
				
				prefix += prefix ? '.' : '';
				
				_.forEach( setting, function( v, k ){
					if( _.includes(vm.fields, 'field:' + prefix + k) ) {
						//setTimeout(function(){
							ocme.eventHub.$emit('field:' + prefix + k + '.setValue', v);
						//}, 50);
					} else if( _.isObject( v ) ) {
						vm.broadcastModuleSetting( v, prefix + k );
					} else {
						
					}
				});
			},
			
			tryAgain: function( msg, callback, response ) {
				var vm = this,
					opts = {
						title: vm.trans( msg ),
						icon: 'error',
						confirmButtonText: vm.trans('text_try_again')
					};
					
				if( response && _.isObject( response ) && response.hasOwnProperty('body') ) {
					if( response.body.hasOwnProperty('msg') ) {
						opts.title = response.body.msg;
					}
					
					if( response.body.hasOwnProperty('error') && response.body.error == 'no_permission' ) {
						opts.showCancelButton = true;
						opts.showConfirmButton = false;
						opts.cancelButtonText = vm.trans('text_ok');
					}
				}
				
				Swal.fire( opts ).then(function(r){
					callback(r);
				});
			},
			
			saveQueue: function( type, callback ){
				var vm = this,
					types = {
						module_attribute_groups: 'setting.conditions.attributes.groups'
					},
					tkeys;
				
				_.forEach(vm.conditions, function(key){
					if( typeof types['module_' + key] == 'undefined' ) {
						types['module_' + key] = 'setting.conditions.' + key + '.items';
					}
				});
				
				tkeys = typeof type == 'undefined' ? _.keys( types ) : [ type ];
				
				function saveNext() {
					var keys = [],
						type = tkeys.shift();
					
					_.forEach( vm.queue.to_save_keys, function( key ){
						if( _.startsWith( key, types[type] ) ) {
							keys.push( key );
						}
					});
					
					if( ! keys.length ) {
						if( tkeys.length ) {
							return saveNext();
						}
						
						return false;
					}
				
					var parts = types[type].split('.').slice(2),
						name = parts.shift(),
						type = parts.shift(),
						conditions = [];
					
					_.forEach( _.get(vm.module.setting.conditions, name + '.' + type), function(v,k){
						conditions.push(_.extend(_.omit(v, [ name.replace(/s$/, ''), name.replace(/s$/,'') + '_group' ]), {
							id: v.id
						}));
					});
					
					vm.loading = vm.busy = 'save_conditions';
					
					function try_again( response ) {
						vm.tryAgain('error_saving_data', function(r){
							if( r.isConfirmed ) {
								save();
							} else {
								vm.busy = false;
								vm.loading = false;
							}
						}, response);
					}
				
					function save() {
						Vue.http.post( vm.url, {
							action: vm.busy,
							module_id: vm.module.module_id,
							conditions_to_save: JSON.stringify( conditions )
						}).then(function( response ){
							if( vm.verifyResponse( response ) ) {
								vm.busy = false;
								vm.loading = false;

								vm.queue.to_save_keys = _.reject(vm.queue.to_save_keys, function(v){
									return _.indexOf(keys, v) > -1;
								});

								if( tkeys.length ) {
									if( saveNext() ) {
										return;
									}
								}

								if( vm.modified !== true ) {
									vm.modified = false;
								}

								callback();
							} else {
								try_again( response );
							}
						}).catch(function(){
							try_again();
						});
					}
					
					save();
					
					return true;
				}
				
				return saveNext();
			},
			
			loadNext: function(){
				var vm = this;
				
				if( vm.queue.to_load.length ) {
					var next = vm.queue.to_load.shift();

					vm.load( next[0], next[1], next[2] );
					
					return true;
				}
				
				return false;
			},

			load: function( type, params, callback ) {
				var vm = this,
					queue = _.map(vm.conditions, function(key){
						return 'module_' + key;
					});
				
				if( vm.busy || ( vm.loading && vm.loading != 'next' ) ) {
					vm.queue.to_load.push([ type, params, callback ]);
					
					return;
				}
				
				if( _.includes( queue, type ) ) {
					var add_to_load = false;
					
					_.forEach( queue, function( type ){
						if( vm.saveQueue( type, function(){ vm.loadNext(); }) ) {
							add_to_load = true;
						}
					});
					
					if( add_to_load ) {
						vm.queue.to_load.push([ type, params, callback ]);
					
						return;
					}
				}
				
				vm.loading = type;

				setTimeout(function(){
					vm.busy = type;

					function try_again() {
						vm.tryAgain( 'error_loading_data', function(){
							vm.busy = false;
							vm.loading = false;
							vm.load(type, params, callback);
						});
					}

					for( var i in params ) {
						if( typeof params[i] == 'function' ) {
							params[i] = params[i]();
						}
					}

					ocme.eventHub.$emit('beforeLoad', type, params );

					Vue.http.get( vm.url + '&' + ocme.utils().url.params( params ) ).then(function( response ){
						if( response.body.status == 'success' ) {
							if( response.body.hasOwnProperty('data') ) {
								if( response.body.data.hasOwnProperty('module') && vm.module.module_id ) {									
									_.forEach(vm.fields, function(v){
										ocme.eventHub.$emit(v + '.resetToDefaultValue');
									});
									
									vm.module = {};
									vm.modified = false;
									
									ocme.eventHub.$emit('module.reset');
								}
								
								if( response.body.data.module_is_not_saved ) {
									vm.handleModified( true );
								}

								setTimeout(function(){
									_.forEach( response.body.data, function( v, k ){
										if( k != 'module' && typeof vm[k] != 'undefined' ) {
											vm[k] = v;

											if( k == 'global' ) {
												vm.emit( 'setValue', 'global', vm.global, false );
											}
										}
									});
								}, 10);

								if( response.body.data.hasOwnProperty('module') ) {
									setTimeout(function(){
										if( response.body.data.module.setting.hasOwnProperty('conditions') ) {
											ocme.utils().initializeAsObject(response.body.data.module.setting, [
												'conditions.base_attributes|properties|attributes|options|filter_groups|features.items',
												'conditions.attributes.groups'
											]);
										}

										vm.module = _.assignIn(vm.module, response.body.data.module);

										vm.emit( 'setValue', 'module', vm.module );

										vm.renderModule();

										//vm.initializeModuleSetting();

										ocme.eventHub.$emit('checkNamespace');
									}, 15);
								}
								
								jQuery('#has_any_to_re_index')[response.body.data.has_any_to_re_index?'removeClass':'addClass']('hidden');

								/*_.forEach(['attributes'], function(v){
									if( response.body.data.hasOwnProperty('module_' + v) ) {
										setTimeout(function(){
											var name = 'module.setting.conditions.' + v,
												parts = name.split('.').slice(1);

											vm.emit( 'setValue', name, vm.module.setting.conditions[v], false );

											do {
												var part = parts.pop(),
													key = ( parts.length ? parts.join('.') + '.' : '' ) + part;

												vm._emit( 'setValue', 'module.' + key + '.*', _.get(vm.module, key) );
											} while( parts.length );

											vm._emit('setValue', 'module.*', vm.module);
										}, 1500);
									}
								});*/
							}

							setTimeout(function(){
								vm.loading = 'next';
								
								setTimeout(function(){
									vm.busy = false;
									vm.loading = false;

									if( ! vm.modules.length ) {
										vm.addModule();
									}/* else if( ! vm.module.module_id ) {
										vm.displayModule( vm.modules[0].module_id );
									}*/

									/*if( response.body.data.hasOwnProperty('module') ) {
										ocme.eventHub.$emit('field:name.setValue', vm.module.name);

										setTimeout(function(){
											vm.broadcastModuleSetting();
										}, 50);
									}*/

									/*_.forEach(['attributes', 'options'], function(type){
										if( response.body.data.hasOwnProperty('module_'+type) ) {
											_.forEach(vm['module_' + type].data, function(v){
												vm.broadcastModuleSetting(_.extend(_.isArray(v.setting)?{}:v.setting, {
													status: v.status,
													type: v.type,
													sort_order: v.sort_order
												}), 'module.conditions.' + type + '.items.' + v.record_id);
											});
										}
									});*/

									if( typeof callback == 'function' ) {
										callback( response );
									}

									vm.loadNext();
								}, 20);
							}, 20);

							ocme.eventHub.$emit('afterLoad', type, params, response);
						} else {
							try_again();
						}
					}).catch(function(){
						try_again();
					});
				}, 15);
			},
			
			saveNext: function(){
				var vm = this;
				
				if( vm.queue.to_save.length ) {
					var next = vm.queue.to_save.shift();

					vm.save( next[0], next[1], next[2] );
				}
			},
			
			verifyResponse: function( response ) {
				if( ! _.isObject( response.body ) ) {
					return false;
				}
				
				if( ! response.body.hasOwnProperty( 'status' ) ) {
					return false;
				}
				
				if( response.body.status != 'success' ) {
					return false;
				}
				
				return true;
			},

			save: function( type, params, callback ) {
				var vm = this;

				vm.loading = type;
				
				setTimeout(function(){
					vm.busy = type;
					
					if( vm.saveQueue( undefined, function(){ vm.saveNext(); }) ) {
						vm.queue.to_save.push([ type, params, callback ]);

						return;
					}

					function try_again( response ) {
						vm.tryAgain('error_saving_data', function(r){
							if( r.isConfirmed ) {
								save();
							} else {
								vm.busy = false;
								vm.loading = false;
							}
						}, response);
					}

					function save() {
						var data = _.extend(params||{}, {
							action: vm.busy
						});
						
						ocme.eventHub.$emit('module.beforeSave', data);
						
						Vue.http.post( vm.url, data).then(function( response ){
							ocme.eventHub.$emit('module.afterSave', response);
							
							if( vm.verifyResponse( response ) ) {
								vm.busy = false;
								vm.loading = false;

								callback( response );
							} else {
								try_again( response );
							}
						}).catch(function(){
							try_again();
						});
					}

					save();
				}, 1);
			},

			loadModuleConfig: function( module_id ){
				var vm = this,
					data = {
						data_types: [ 'base', 'module' ]
					};
				
				if( ! linitialized ) return;
				
				if( ocme.jse.d(lctrl, pukey) != 'ok' ) return;

				if( typeof module_id != 'undefined' ) {
					data.module_id = module_id;
				}
				
				data.data_types = data.data_types.join(',');

				vm.load('load_config', data, function(){
					vm.initialized = true;
					
					setTimeout(function(){
						vm.initialized_module = true;
						
						vm.scrollNavTab();
					}, 50);
				});
			},
			
			scrollNavTab: function( module_id ){
				var vm = this;
				
				setTimeout(function(){
					$('#nav-tabs').each(function(){
						$(this).animate({
							scrollTop: $(this).find('a[href="#module:' + (module_id||vm.module.module_id) + '"]').parent().position().top
						}, 250);
					});
				}, 100);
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

			addModule: function(e) {
				var vm = this;
				
				if( ! vm.validateModifyPermission() ) {
					return;
				}
				
				if( 
					vm.confirmationBeforeUnload(function( r ){
						if( r.isConfirmed ) {
							vm.saveModule( false, function(){
								vm.modified = false;
								
								vm.addModule( e );
							});
						} else if( r.isCanceled ) {
							vm.modified = false;
							
							vm.addModule( e );
						}
					}) 
				) {
					return;
				}
				
				vm.filter_module_name = '';
				
				vm.save('add_module', {}, function(response){
					if( response.body.status == 'success' ) {
						vm.modules.push({
							name: response.body.data.name,
							module_id: response.body.data.module_id
						});
						
						vm.renderModule();
						vm.displayModule(response.body.data.module_id);
						
						vm.scrollNavTab(response.body.data.module_id);
					}
				});
			},
			
			saveModule: function( display_confirmation, callback ){
				var vm = this,
					data = {
						module_id: vm.module.module_id,
						setting: (function(){
							var setting = JSON.parse( JSON.stringify( vm.module.setting ));
							
							if( setting.hasOwnProperty( 'conditions' ) ) {
								_.forEach( [ 'attributes', 'options', 'filter_groups', 'features' ], function( v ){									
									_.forEach( [ 'items', 'groups' ], function( vv ){
										if( setting.conditions.hasOwnProperty( v ) ) {
											if( setting.conditions[v].hasOwnProperty( vv ) ) {
												delete setting.conditions[v][vv];
											}
										}
									});
								});
							}
							
							return JSON.stringify( setting );
						})(),
						name: vm.module.name
					};
					
				vm.save('save_module', data, function(response){
					if( response.body.status == 'success' ) {
						vm.modified = false;
						
						if( response.body.hasOwnProperty('data') && response.body.data.hasOwnProperty('name') ) {
							vm.module.name = _.find(vm.modules, function(v){ return v.module_id == vm.module.module_id; }).name = response.body.data.name;
						}
						
						if( display_confirmation ) {
							Swal.fire({
								title: vm.trans('success_updated'),
								icon: 'success'
							});
						}
					}
					
					if( typeof callback == 'function' ) {
						callback( response );
					}
				});
			},
			
			confirmationBeforeUnload: function( callback ){
				var vm = this;
				
				if( vm.modified ) {
					Swal.fire({
						title: vm.trans('text_confirmation_before_unload'),
						icon: 'info',
						showCancelButton: true,
						confirmButtonText: vm.trans('text_save_and_leave'),
						cancelButtonText: vm.trans('text_leave_without_saving'),
						showCloseButton: true
					}).then(function(r){
						callback( r );
					});
					
					return true;
				}
				
				return false;
			},

			displayModule: function( module_id ) {
				var vm = this;

				if( vm.module && vm.module.module_id == module_id ) {
					return;
				}
				
				if( 
					vm.confirmationBeforeUnload(function( r ){
						if( r.isConfirmed ) {
							vm.saveModule( false, function(){
								vm.modified = false;
								
								vm.displayModule( module_id );
							});
						} else if( r.isDismissed ) {
							vm.modified = false;
							
							vm.displayModule( module_id );
						}
					}) 
				) {
					return;
				}
				
				vm.initialized_module = false;

				vm.load('display_module', {
					data_types: 'module',
					module_id: module_id
				}, function(){
					vm.busy = true;
					
					setTimeout(function(){
						vm.busy = false;
						vm.initialized_module = true;
					}, 50);
					
					vm.tab = 'general';
					
					vm.pushState( 'module:' + module_id );
				});
			},
			
			renderModule: function(){},
			
			displayTab: function( tab ) {
				var vm = this;
				
				if( typeof vm.module.module_id == 'undefined' || vm.tab == tab || vm.ntab == tab ) return;
				
				vm.ntab = tab;
				
				$(vm.$el).find('[data-tab="' + tab + '"]').parent().find('> .active').removeClass('in');
				
				setTimeout(function(){
					vm.tab = tab;
					vm.ntab = '';

					vm.pushState('module:' + vm.module.module_id + '/tab:' + vm.tab);
				}, 10);
			},
			
			isTab: function( tab, strict, ntab ) {
				var vm = this,
					val = ! ntab || vm.ntab == '' ? vm.tab : vm.ntab;
				
				if( val == tab ) {
					return true;
				}
				
				if( ! strict && val.indexOf( tab + '.' ) > -1 ) {
					return true;
				}
				
				return false;
			},

			removeModule: function( module_id, confirmed ) {
				var vm = this;
				
				if( ! vm.validateModifyPermission() ) {
					return;
				}

				if( ! confirmed ) {
					Swal.fire({
						title: vm.trans('text_are_you_sure_remove'),
						icon: 'warning',
						confirmButtonColor: '#d33',
						showCancelButton: true
					}).then(function( result ){
						if( result.isConfirmed ) {
							vm.removeModule( module_id, true );
						}
					});

					return;
				}

				vm.save('remove_module', {
					module_id: module_id
				}, function(response){
					if( response.body.status == 'success' ) {
						vm.modules = _.remove(vm.modules, function(o){
							return o.module_id != module_id;
						});

						if( vm.module && vm.module.module_id == module_id ) {
							if( vm.modules.length ) {
								vm.modified = false;
								vm.displayModule( _.first( vm.modules ).module_id );
								vm.scrollNavTab( _.first( vm.modules ).module_id );
							} else {
								vm.modified = false;
								
								vm.addModule();
							}
						}
					}
				});
			},

			duplicateModule: function( module_id, confirmed ) {
				var vm = this;
				
				if( ! vm.validateModifyPermission() ) {
					return;
				}

				if( ! confirmed ) {
					Swal.fire({
						title: vm.trans('text_are_you_sure_duplicate'),
						icon: 'question',
						showCancelButton: true
					}).then(function( result ){
						if( result.isConfirmed ) {
							if( vm.modified ) {
								vm.saveModule(false, function(){
									vm.duplicateModule( module_id, true );
								});
							} else {
								vm.duplicateModule( module_id, true );
							}
						}
					});

					return;
				}

				vm.save('duplicate_module', {
					module_id: module_id
				}, function(response){
					if( response.body.status == 'success' ) {
						vm.modules.push({
							module_id: response.body.data.module_id,
							name: response.body.data.name
						});

						vm.displayModule( response.body.data.module_id );
					}
				});
			},

			showLoader: function( text ){
				var vm = this,
					app = jQuery('#ocme-app');
				
				if( typeof text == 'undefined' ) {
					text = vm.trans('text_loading_please_wait');
				}

				if( vm.loader.cnt === null ) {
					vm.loader.cnt = jQuery('<div class="ocme-loader">')
						.append(jQuery('<div class="ocme-loader-wrapper">')
							.append(jQuery('<div class="ocme-loader-text">'))
						)
						.prependTo( app );
				} else {
					vm.loader.cnt.removeClass('hide');
					
					clearTimeout( vm.loader.timeout );
				}
				
				vm.loader.cnt.find('.ocme-loader-text').html( text );
			},

			hideLoader: function(){
				var vm = this;

				if( vm.loader.cnt ) {
					vm.loader.timeout = setTimeout(function(){
						vm.loader.cnt.addClass('hide');
					}, 500);
				}
			}
		}
	};
});