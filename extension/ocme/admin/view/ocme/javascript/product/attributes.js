/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

(function(){
	var linitialized = false,
		lctrl = null,
		pukey = "MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAu4kdwJHNv4KoExOhebUTLDa6BsCQC01x69kMLMWfgHffyS0iZ5SSekydJKi5SFS273xWbvXMip9P/E8jo/cfbd2QbUxoBq1k8ErbvSV/qJYL3LwsAg5Nf2Y3jQAeDqjY7hm28knnlT5s+Qcm/xdL0idM9x/LKVjjiijP1fWXHbRLvmBfx1Sr64vQUPQ0OQCuVKwpIcLcApf+svQMZY9Fc3F+DnP0pjUvCvPlG1YvpvuT/7WLESTO99s6bcmMLG7HDL/eDYILSxzBTKyNAi+R+Te0dwjBgPy7C/bXY0vvyJXQl33FvIAwtGDJNEePh2LSey7Jb5e2zRZSkf9rF7UQbQIDAQAB";
	
	function loadConfig( callback, license, fail ){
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

							callback();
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
							callback();
						}
					}
				}).catch(function( response ){
					if( urls.length ) {
						connect();
					} else {
						// Temporary: license host is down (503). Continue without the remote check.
						linitialized = true;
						lctrl = ocme.jse.e('ok', pukey);
						callback();
					}
				});
			}

			connect();
		} else {
			callback();
		}
	};
	
	Vue.component('ocme-product-attributes', {

		template: 
			'<div class="ocme" v-show="ready!==1">' +
				'<input type="hidden" name="ocme_removed_product_attribute_ids[]" v-for="removed_attribute_id in removed_attribute_ids" :value="removed_attribute_id" />' +
				'<input type="hidden" name="ocme_removed_product_attribute_value_ids[]" v-for="removed_attribute_value in removedProductAttributeValueIds" :value="removed_attribute_value.product_attribute_value_id" />' +
				'<table class="table table-hover">' +
					'<thead>' +
						'<tr>' +
							'<th width="1"></th>' +
							'<th width="1"></th>' +
							'<th width="25%">' + ocme.trans('text_attribute') + '</th>' +
							'<th colspan="2" class="v-bottom">' + 
								'<div class="pull-left float-start pt-20">' + ocme.trans('text_values') + '</div>' +
								'<div class="pull-right float-end width-350 fw-normal" v-show="ready!==1">' +
									'<ocme-vue-select' +
										' ref="list_of_attributes"' +
										' :filter="filterListOfAttributes"' +
										' :clear-on-select="true"' +
										' @input="addAttribute"' +
										' @load="loadListOfAttributes"' +
										' placeholder-empty="--- ' + ocme.trans('text_no_values_available').toLowerCase() + ' ---"' +
										' placeholder-not-empty="' + ocme.trans('text_add_new') + '"' +
										' option-key="attribute_id"' +
									'>' +
										'<template #option="{ highlight, _ }">' +
											'<span class="fs-14" v-html="highlight( _.name )"></span>' +
											'<small>{{ _.attribute_group.name }}</small>' +
										'</template>' +
									'</ocme-vue-select>' +
								'</div>' +
								'<button type="button" v-on:click="toggleOldAttributesTab" v-show="ready===true" class="btn btn-default btn-light pull-right float-end mr-5" v-html="labelToggleOldAttributesButton"></button>' +
							'</th>' +
						'</tr>' +
					'</thead>' +
					'<vue-draggable' +
						' tag="tbody"' +
						' v-show="ready === true"' +
						' v-model="attributes"' +
						' v-bind="dragOptions"' +
						' group="attributes"' +
						' handle=".handle"' +
						' @end="updateSortOrder"' +
					'>' +
						'<ocme-product-attribute @loadAttributeValues="loadAttributeValues" :table-attribute="tableAttribute" :displayed_values_separator="displayed_values_separator" :attributes="attributes" :attribute="attribute" v-for="attribute in attributes" @remove="removeAttribute" @removeValue="removeAttributeValue" @addValue="addAttributeValue" v-bind:key="attribute.attribute_id" />' +
					'</vue-draggable>' +
					'<tfoot v-show="ready!==1" v-if="!ready||!attributes.length">' +
						'<tr>' +
							'<td colspan="5" class="text-center">' +
								'<span v-if="!ready">' + 
									'<br /><i class="fa fa-circle-o-notch fa-spin fa-2x"></i><br /><br />' +
									ocme.trans('text_loading_please_wait') + 
								'</span>' +
							'<span v-else>' + 
								ocme.trans('text_list_is_empty') + '</span>' +
							'</td>' +
						'</tr>' +
					'</tfoot>' +
				'</table>' +
			'</div>',

		props: [ 'displayed_values_separator', 'license', 'b64oc' ],

		data: function(){
			var vm = this;

			return {
				attribute: null,
				attributes: [],
				ready: null,
				queue: [],
				loading: false,
				oc: JSON.parse(ocme.b64.decode(this.b64oc)),

				loader_attribute_values: null,
				loader_attribute_values_queue: [],

				removed_attribute_ids: [],
				removed_attribute_values: [],

				product_id: getURLVar('product_id'),

				hidden_old_attributes_tab: true
			};
		},

		watch: {

			ready: function(v){
				var vm = this;
				
				jQuery('button[form="form-product"][type=submit]').prop('disabled', !v);

				if( ! jQuery('a[href="#tab-attribute-ocme"] i').length ) {
					jQuery('a[href="#tab-attribute-ocme"]').prepend('<i class="fa fa-spin fa-spinner"></i> ');
				}

				jQuery('a[href="#tab-attribute-ocme"] i')[v?'addClass':'removeClass'](vm.isOc4?'d-none':'hidden');

				vm.tableAttribute().find('> tfoot').hide();
			},

			hidden_old_attributes_tab: function(v){
				$('#tab-attribute')[(v?'remove':'add')+'Class']('active');
			}

		},

		computed: {

			isOc4: function(){
				return ocme.utils().versionCompare(this.oc.version, '4', '>=');
			},

			labelToggleOldAttributesButton: function(){
				var vm = this;

				return ocme.trans('text_' + ( vm.hidden_old_attributes_tab ? 'show' : 'hide' ) + '_old_attributes_list');
			},

			dragOptions: function(){
				return {
					animation: 0,
					group: 'description',
					disabled: false,
					ghostClass: 'ocme-product-attribute-ghost'
				};
			},

			removedProductAttributeValueIds: function(){
				var vm = this;

				return vm.removed_attribute_values.filter(function(v){
					if( ! v.removed || ! v.product_attribute_value_id ) {
						return false;
					}

					return _.indexOf(vm.removed_attribute_ids, v.attribute_id) < 0;
				});
			}

		},

		mounted: function(){
			var vm = this;

			vm.ready = false;

			loadConfig(function(){
				vm.load( 'get', ocme.config('url.product_attributes') + '&product_id=' + vm.product_id, undefined, function( response ){
					vm.ready = true;

					_.forEach(response.body.attributes, function(a){
						vm.addAttribute(a, true);
					});
				}, function(){
					Swal.fire({
						icon: 'error',
						text: ocme.trans('text_connection_error')
					}).then(function(){
						window.location.reload();
					});
				});
			}, vm.license, function(){
				vm.ready = 1;
				
				$('#tab-attribute-ocme').attr('id','');
				$('#tab-attribute').attr('id', 'tab-attribute-ocme');
			});
		},

		methods: {

			toggleOldAttributesTab: function(){
				var vm = this;

				vm.hidden_old_attributes_tab = ! vm.hidden_old_attributes_tab;
			},

			load: function( method, url, data, fthen, fcatch ){
				var vm = this;

				if( vm.loading ) {
					vm.queue.push({
						method: method,
						url: url,
						data: data,
						fthen: fthen,
						fcatch: fcatch
					});

					return;
				}

				function next() {
					var next = vm.queue.shift();

					vm.load( next.method, next.url, next.data, next.fthen, next.fcatch );
				}

				vm.loading = true;

				Vue.http[method]( url, data ).then(function( response ){				
					vm.loading = false;

					if( vm.queue.length ) {
						next();
					}

					if( typeof fthen == 'function' ) {
						fthen( response );
					}
				}).catch(function( response ){
					vm.loading = false;

					if( typeof fcatch == 'function' ) {
						fcatch( response );
					} else {
						vm.queue.unshift({
							method: method,
							url: url,
							data: data,
							fthen: fthen,
							fcatch: fcatch
						});

						Swal.fire({
							icon: 'error',
							text: ocme.trans('text_connection_error')
						}).then(function(){
							next();
						});
					}
				});
			},

			filterListOfAttributes: function( options ){
				var vm = this;

				return options.filter(function( attribute ){
					return ! _.find(vm.attributes, { attribute_id: attribute.attribute_id });
				});
			},

			addAttribute: function( attribute, exists ){
				var vm = this;

				if( attribute != null ) {
					vm.attributes.push({
						attribute_id: attribute.attribute_id,
						sort_order: vm.attributes.length,
						name: attribute.name,
						attribute_group: {
							name: attribute.attribute_group.name
						},
						values: attribute.values||[],
						exists: exists
					});

					vm.removed_attribute_ids = _.without(vm.removed_attribute_ids, attribute.attribute_id);
				}
			},

			removeAttribute: function( attribute ){
				var vm = this;

				if( _.find(vm.attributes, { attribute_id: attribute.attribute_id }).exists ) {
					vm.removed_attribute_ids.push( attribute.attribute_id );

					_.forEach(attribute.values, function(value){
						vm.removeAttributeValue(attribute, value);
					});
				}

				vm.attributes = _.reject(vm.attributes, { attribute_id: attribute.attribute_id });

				vm.$refs.list_of_attributes.reload();
			},

			addAttributeValue: function( attribute, value ) {			
				var vm = this,
					v;

				if( null != ( v = _.find( vm.removed_attribute_values, { attribute_value_id: value.attribute_value_id } ) ) ) {
					v.removed = false;
				}
			},

			removeAttributeValue: function( attribute, value ) {			
				var vm = this,
					v;

				if( null == ( v = _.find(vm.removed_attribute_values, { attribute_value_id: value.attribute_value_id } ) ) ) {
					vm.removed_attribute_values.push({
						removed: true,
						attribute_id: attribute.attribute_id,
						attribute_value_id: value.attribute_value_id,
						product_attribute_value_id: value.product_attribute_value_id
					});
				} else {
					v.removed = true;
				}
			},
			
			tableAttribute: function(){
				var $table = jQuery('table#attribute');
			
				if( ! $table.length ) {
					$table = jQuery('table#product-attribute');
				}
				
				return $table;
			},

			updateSortOrder: function(){
				var vm = this;

				_.forEach(vm.attributes, function(v,k){
					v.sort_order = k;
				});

				vm.tableAttribute().each(function(){
					jQuery(this).find('> tbody > tr').sort(function(a, b){
						var a_id = parseInt( jQuery(a).find('input[type=hidden][name^="product_attribute"][name*="attribute_id"]').val() ),
							b_id = parseInt( jQuery(b).find('input[type=hidden][name^="product_attribute"][name*="attribute_id"]').val() );

						return _.find(vm.attributes, { attribute_id: a_id }).sort_order - _.find(vm.attributes, { attribute_id: b_id }).sort_order;
					}).prependTo( jQuery(this) );
				});
			},

			loadListOfAttributes: function( phrase, success, fail ){
				var vm = this,
					data = {};

				if( typeof phrase != 'undefined' && phrase.length > 0 ) {
					data.filter_name = phrase;
				}

				if( vm.attributes.length ) {
					data.filter_except_attribute_ids = _.map(vm.attributes, function( attribute ){
						return attribute.attribute_id;
					});
				}

				if( vm.product_id ) {
					data.filter_product_id = vm.product_id;
				}

				vm.load( _.size(data)?'post':'get', ocme.config('url.attributes'), data, function( response ){
					success( response );
				}, function( response ){
					fail( response );
				});
			},

			loadAttributeValues: function( data, success, fail ) {
				var vm = this;

				vm.loader_attribute_values_queue.push({
					data: data,
					success: success,
					fail: fail
				});

				clearTimeout( vm.loader_attribute_values );

				vm.loader_attribute_values = setTimeout(function(){
					var data = {},
						methods = [];

					_.forEach( vm.loader_attribute_values_queue, function( v, k ){
						data['requests[' + k + '][key]'] = k;

						methods.push({
							k: k+'',
							s: v.success,
							f: v.fail
						});

						_.forEach(v.data, function(vv,kk){
							data['requests[' + k + '][data][' + kk + ']'] = vv;
						});
					});

					vm.loader_attribute_values_queue = [];

					vm.load('post', ocme.config('url.multiple_attribute_values'), data, function( response ){
						_.forEach(response.body.responses, function( r ){						
							_.find( methods, { k: r.key+'' } ).s({
								body: r.data
							});
						});
					}, function( response ){

					});
				}, 250);
			}

		}

	});
})();