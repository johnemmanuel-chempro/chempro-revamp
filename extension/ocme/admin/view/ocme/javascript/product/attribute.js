/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-product-attribute', {
	
	template: 
		'<tr>' +
			'<td><i class="fa fa-align-justify handle" style="cursor: move"></i>' +
			'<td><button type="button" class="btn btn-xs btn-danger" v-on:click="remove"><i class="fa fa-trash"></i></button></td>' +
			'<td class="fs-14">' +
				'{{ attribute.name }}' + 
				'<div class="text-muted fs-13">{{ attribute.attribute_group.name }}</div>' + 
				'<input type="hidden" :name="\'ocme_product_attribute[\' + attribute.attribute_id + \'][attribute_id]\'" :value="attribute.attribute_id" />' +
				'<input type="hidden" :name="\'ocme_product_attribute[\' + attribute.attribute_id + \'][sort_order]\'" :value="attribute.sort_order" />' +
			'</td>' +
			'<td>' +
				'<vue-draggable' +
					' class="ocme-product-attribute-values"' +
					' tag="ul"' +
					' v-model="values"' +
					' v-bind="dragOptions"' +
					' v-show="values.length"' +
					' :group="attribute.attribute_id"' +
				'>' +
					//'<transition-group type="transition" name="flip-list">' +
						'<li v-for="value in values" :key="value.attribute_value_id" class="ocme-product-attribute-values-item">' +
							'<input type="hidden" :name="\'ocme_product_attribute[\' + attribute.attribute_id + \'][values][]\'" :value="value.attribute_value_id" />' +
							'<span v-html="value.name"></span>' +
							'<button class="btn btn-xs btn-default pull-right" type="button" v-on:click="removeValue( value )"><i class="fa fa-remove"></i></button>' +
						'</li>' +
					//'</transition-group>' +
				'</vue-draggable>' +
				'<span v-show="!values.length">' + ocme.trans('text_na') + '</span>' +
			'</td>' +
			'<td width="25%">' +
				'<div class="input-group">' +
					'<div class="btn-group form-control ocme-v-select">' +
						'<ocme-vue-select' +
							' ref="list_of_values"' +
							' :filter="filterListOfValues"' +
							' :clear-on-select="true"' +
							' @input="addValue"' +
							' @load="loadListOfValues"' +
							' placeholder-empty="--- ' + ocme.trans('text_no_values_available').toLowerCase() + ' ---"' +
							' placeholder-not-empty="' + ocme.trans('text_add_new') + '"' +
							' option-key="attribute_value_id"' +
						'/>' +
					'</div>' +
					'<div class="input-group-btn">' +
						'<button type="button" class="btn btn-primary" v-on:click="create">' +
							'<i class="fa fa-plus-circle"></i>' +
						'</button>' +
					'</div>' +
				'</div>' +
			'</td>' +
		'</tr>',
	
	props: {
		attribute: Object,
		
		attributes: {},
		
		displayed_values_separator: String,
		
		tableAttribute: Function
	},
	
	data: function(){
		var vm = this;
		
		return {
			values: []
		};	
	},
	
	watch: {
		
		values: function(){
			var vm = this,
				sep = vm.displayed_values_separator,
				trans = {};
			
			if( sep == 'PHP_EOL' ) {
				sep = "\n";
			}
			
			_.forEach(vm.values, function(v){
				_.forEach(v.descriptions, function(d){
					if( typeof trans[d.language_id] == 'undefined' ) {
						trans[d.language_id] = [];
					}
					
					trans[d.language_id].push( d.name );
				});
			});
			
			vm.oldAttributeRowFinder().find('textarea[name^="product_attribute"][name*="text"]').val('');
			
			_.forEach(trans, function(vals, language_id){
				vm.oldAttributeRowFinder().find('textarea[name^="product_attribute"][name*="][' + language_id + '][text]"]').val( vals.join(sep) );
			});
		}
		
	},
	
	computed: {
		dragOptions: function(){
			return {
				animation: 0,
				group: 'description',
				disabled: false,
				ghostClass: 'ocme-product-attribute-values-ghost'
			};
		}
	},
	
	mounted: function(){
		var vm = this;
		
		_.forEach(vm.attribute.values, function(v){
			vm.addValue(v);
		});
		
		if( ! vm.oldAttributeRowFinder().length ) {
			if( typeof addAttribute == 'function' ) {
				addAttribute();
			} else if( jQuery('#button-attribute').length ) {
				jQuery('#button-attribute').trigger('click');
			}
			
			vm.tableAttribute().find('> tbody > tr:last').each(function(){
				jQuery(this).find('input[type=text][name^="product_attribute"][name*="name"]').val(vm.attribute.name);
				jQuery(this).find('input[type=hidden][name^="product_attribute"][name*="attribute_id"]').val(vm.attribute.attribute_id);
			});
		}
		
		vm.oldAttributeRowFinder().find('.btn-danger').each(function(){
			var _t = jQuery(this),
				js = _t.attr('onclick');
			
			_t.click(function(){
				eval(js);
				
				vm.remove();
			});
		}).removeAttr('onclick');
		
		vm.oldAttributeRowFinder().find('input[type=text][name^="product_attribute"][name*="name"],textarea[name^="product_attribute"][name*="text"]').prop('readonly', true);
	},
	
	destroyed: function(){
		var vm = this;
		
		vm.oldAttributeRowFinder().remove();
	},
	
	methods: {
		
		filterListOfValues: function( options ){
			var vm = this;
			
			return options.filter(function( value ){
				return ! _.find(vm.values, { attribute_value_id: value.attribute_value_id });
			});
		},
		
		oldAttributeRowFinder: function(){
			var vm = this;
			
			return jQuery('input[type=hidden][name^="product_attribute"][name*="attribute_id"][value="' + vm.attribute.attribute_id + '"]').closest('tr[id^=attribute]');
		},
		
		create: function(){
			var vm = this,
				url = ocme.config('url.attribute_value_add') + '&filter_attribute_id=' + vm.attribute.attribute_id + '&format=json';
			
			function updateBody( body ) {
				jQuery( Swal.getContainer() ).addClass('ocme ocme-bootstrap');
				jQuery( Swal.getHtmlContainer() ).addClass('text-left').html( body ).parent().css('z-index',2).find('div.col-sm-2').removeClass('col-sm-2').addClass('col-sm-10');
				
				new Vue({ el: '#swal2-content' });
			}
			
			function save() {
				var $form = jQuery( Swal.getHtmlContainer() ).find('form'),
					data = $form.serialize();

				return Vue.http.post( $form.attr('action') + "&format=json", data ).then(function( response ){
					if( response.body.status == 'success' ) {
						vm.addValue(response.body.attribute_value);
						
						if( response.body.msg ) {
							vm.$refs.list_of_values.reload( true );

							Swal.fire({
								text: response.body.msg,
								showCancelButton: true,
								cancelButtonText: ocme.trans('text_add_new')
							}).then(function(r){
								if( ! r.isConfirmed ) {
									vm.create();
								}
							});
						}

						return true;
					}

					updateBody( response.body.view );

					return false;
				});
			}
			
			Swal.fire({
				title: vm.attribute.name + ' - ' + ocme.trans('text_add_new_value'),
				html: '&nbsp;',
				width: 800,
				confirmButtonText: ocme.trans('text_save'),
				showCancelButton: true,
				showLoaderOnConfirm: true,
				didOpen: function(){
					Swal.showLoading();
					
					Vue.http.get( url ).then(function( response ){
						Swal.hideLoading();
						
						updateBody( response.body.view );
					});
				},
				preConfirm: save,
				preDeny: save,
				allowOutsideClick: function(){
					return ! Swal.isLoading();
				}
			}).then(function(){
				Swal.showLoading();
			});
		},
		
		remove: function() {
			this.$emit('remove', this.attribute);
		},
		
		addValue: function( value ){
			var vm = this;
			
			if( value != null ) {
				vm.values.push({
					product_attribute_value_id: value.product_attribute_value_id,
					attribute_value_id: value.attribute_value_id,
					name: value.name,
					descriptions: value.descriptions
				});
				
				vm.$emit('addValue', vm.attribute, value);
			}
		},
		
		removeValue: function( value ){
			var vm = this;
			
			vm.values = _.reject(vm.values, { attribute_value_id: value.attribute_value_id });
			
			vm.$emit('removeValue', vm.attribute, value);
				
			vm.$refs.list_of_values.reload();
		},
		
		loadListOfValues: function( phrase, success, fail ){
			var vm = this,
				data = {
					filter_attribute_id: vm.attribute.attribute_id
				};
			
			if( typeof phrase != 'undefined' && phrase.length > 0 ) {
				data.filter_name = phrase;
			}
			
			if( vm.values.length ) {
				data.filter_except_attribute_value_ids = _.map(vm.values, function( value ){
					return value.attribute_value_id;
				});
			}
			
			vm.$emit('loadAttributeValues', data, function( response ){
				success( response, data.filter_except_attribute_value_ids && data.filter_except_attribute_value_ids.length );
			}, function( response ){
				fail( response );
			});
			
			/*Vue.http.post( ocme.config('url.attribute_values'), data ).then(function( response ){
				success( response, data.filter_except_attribute_value_ids && data.filter_except_attribute_value_ids.length );
			}).catch(function( response ){
				fail( response );
			});*/
		}
		
	}
	
});