/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-attribute-value-filter', {
	
	template: 
		'<thead>' +
			'<tr>' +
                '<td style="width: 1px;" class="text-center">' +
					'<input type="checkbox" onclick="$(\'input[name*=selected]\').prop(\'checked\', this.checked);" />' +
				'</td>' +
				'<td class="text-left">' +
					'<a :href="sort_name" :class="{ lowerOrder: sort == \'av.name\' }">' + ocme.trans('module::attribute.text_name') + '</a>' +
				'</td>' +
				'<td class="text-left" width="25%">' +
					'<a :href="sort_attribute" :class="{ lowerOrder: sort == \'attribute\' }">' + ocme.trans('module::attribute.text_attribute') + '</a>' +
				'</td>' +
				'<td class="text-right" width="100">' +
					'<a :href="sort_sort_order" :class="{ lowerOrder: sort == \'a.sort_order\' }">' + ocme.trans('module::attribute.text_sort_order') + '</a>' +
				'</td>' +
				'<td class="text-right" width="120">' + ocme.trans('module::attribute.text_action') + '</td>' +
			'</tr>' +
			'<tr class="ocme">' +
				'<td></td>' +
				'<td class="fw-normal">' +
					'<ocme-autocomplete' +
						' v-model="filter_name"' +
						' :data="attribute_values"' +
						' input-group-class=""' +
						' :min-matching-chars="1"' +
						' :serializer="item => item.name"' +
						' :displaySerializer="displaySerializerAutocomplete"' +
						' @change="autocomplete"' +
						' @beforeChange="beforeAutocomplete"' +
						' @hit="search"' +
						' @keyup.enter="search"' +
					'/>' +
				'</td>' +
				'<td class="fw-normal">' +
					'<ocme-vue-select' +
						' v-model="attribute"' +
						' @load="loadAttributes"' +
						' :close-on-select="true"' +
						' placeholder-empty="---"' +
						' placeholder-not-empty="---"' +
						' option-key="attribute_id"' +
					'/>' +
				'</td>' +
				'<td>-</td>' +
				'<td class="text-right">' +
					'<button v-show="hasAnyFilter" type="button" class="btn btn-danger" v-on:click="clear"><i class="fa fa-remove"></i></button> ' +
					'<button type="button" class="btn btn-primary" v-on:click="search"><i class="fa fa-filter"></i></button>' +
				'</td>' +
			'</tr>' +
		'</thead>',
	
	props: [ 'sort', 'order', 'sort_name', 'sort_attribute', 'sort_sort_order' ],
	
	data: function(){
		return {
			filter_name: decodeURIComponent( getURLVar('filter_name') ),
			filter_attribute_id: '',
			attribute: null,
			
			attributes: [],
			attribute_values: [],
			
			busy: false,
			redirecting: false
		};
	},
	
	watch: {
		
		attribute: function(v){
			var vm = this;
			
			vm.filter_attribute_id = v ? v.attribute_id : '';
			
			if( vm.filter_attribute_id != getURLVar('filter_attribute_id') ) {
				vm.search();
			}
		}
		
	},
	
	computed: {
		
		lowerOrder: function(){
			return this.order.toLowerCase();
		},
		
		hasAnyFilter: function(){
			var vm = this;
			
			return vm.filter_name !== '' || vm.filter_attribute_id !== '';
		}
		
	},
	
	methods: {
		
		displaySerializerAutocomplete: function( item ){
			var vm = this;
			
			return item.name + ( vm.filter_attribute_id ? '' : '<small>' + item.attribute.attribute_group.name + ' <i class="fa fa-chevron-right"></i> ' + item.attribute.name + '</small>' );
		},
		
		beforeAutocomplete: function(){
			var vm = this;
			
			vm.busy = 'autocomplete';
		},
		
		autocomplete: _.debounce(function(){
			var vm = this,
				data = {
					filter_name: vm.filter_name
				};
			
			if( vm.filter_attribute_id ) {
				data.filter_attribute_id = vm.filter_attribute_id;
			}
			
			Vue.http.post(ocme.config('url.attribute_values'), data).then(function( response ){
				vm.busy = false;
				
				vm.attribute_values = response.body.data;
			});
		}, 250),
		
		clear: function(){
			var vm = this;
			
			vm.filter_name = vm.filter_attribute_id = '';
			
			vm.search();
		},
		
		search: function(){
			var vm = this,
				url = [],
				params = ['filter_name', 'filter_attribute_id'],
				query = String(document.location).split('?');
			
			if( query[1] ) {
				var parts = query[1].split('&');
				
				for( var i = 0; i < parts.length; i++ ) {
					var data = parts[i].split('='),
						name = data[0],
						value = data[1];
					
					if( ! _.includes(params, name) && typeof value != 'undefined' ) {
						url.push( name + '=' + value );
					}
				}
			}
			
			_.forEach(params, function(v){
				if( vm[v] !== '' ) {
					url.push( v + '=' + encodeURIComponent( vm[v] ) );
				}
			});
			
			vm.redirecting = true;
			
			document.location = String(document.location).split('?')[0] + '?' + url.join('&');
		},
		
		loadAttributes: function( phrase, success, fail ){
			var vm = this,
				data = {},
				filter_attribute_id = getURLVar('filter_attribute_id');
			
			if( vm.redirecting ) return;
			
			if( typeof phrase != 'undefined' && phrase.length > 0 ) {
				data.filter_name = phrase;
			}
			
			if( filter_attribute_id ) {
				data.filter_attribute_id = filter_attribute_id;
			}
			
			Vue.http[_.size(data)?'post':'get']( ocme.config('url.attributes'), data ).then(function( response ){
				if( vm.attribute && ! vm.findAttribute( response.body.data, vm.attribute.attribute_id ) ) {
					response.body.data.unshift( vm.attribute );
				}
				
				success( response );
				
				if( ! vm.attribute ) {
					vm.attribute = vm.findAttribute( response.body.data, filter_attribute_id );
				}
			}).catch(function( response ){
				fail( response );
			});
		},
		
		findAttribute: function( attributes, attribute_id ){
			return _.find(attributes, function(v){
				return v.attribute_id == attribute_id;
			});
		}
		
	}
	
});