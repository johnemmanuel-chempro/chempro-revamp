/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-attribute-filter', {
	
	template: 
		'<thead>' +
			'<tr>' +
                '<td style="width: 1px;" class="text-center">' +
					'<input type="checkbox" onclick="$(\'input[name*=selected]\').prop(\'checked\', this.checked);" />' +
				'</td>' +
				'<td class="text-left">' +
					'<a :href="sort_name" :class="{ lowerOrder: sort == \'ad.name\' }">' + ocme.trans('catalog/attribute.column_name') + '</a>' +
				'</td>' +
				'<td class="text-left" width="25%">' +
					'<a :href="sort_attribute_group" :class="{ lowerOrder: sort == \'attribute_group\' }">' + ocme.trans('catalog/attribute.column_attribute_group') + '</a>' +
				'</td>' +
				'<td class="text-right" width="100">' +
					'<a :href="sort_sort_order" :class="{ lowerOrder: sort == \'a.sort_order\' }">' + ocme.trans('catalog/attribute.column_sort_order') + '</a>' +
				'</td>' +
				'<td class="text-right" width="120">' + ocme.trans('catalog/attribute.column_action') + '</td>' +
			'</tr>' +
			'<tr class="ocme">' +
				'<td></td>' +
				'<td class="fw-normal">' +
					'<ocme-autocomplete' +
						' v-model="filter_name"' +
						' :data="attributes"' +
						' input-group-class=""' +
						' :min-matching-chars="1"' +
						' :serializer="item => item.name"' +
						' :displaySerializer="item => item.name + \'<small>\' + item.attribute_group.name + \'</small>\'"' +
						' @change="autocomplete"' +
						' @beforeChange="beforeAutocomplete"' +
						' @hit="search"' +
						' @keyup.enter="search"' +
					'/>' +
				'</td>' +
				'<td class="fw-normal">' +
					'<ocme-vue-select' +
						' v-model="attribute_group"' +
						' @load="loadAttributeGroups"' +
						' :close-on-select="true"' +
						' placeholder-empty="---"' +
						' placeholder-not-empty="---"' +
						' option-key="attribute_group_id"' +
					'/>' +
				'</td>' +
				'<td>-</td>' +
				'<td class="text-right">' +
					'<button v-show="hasAnyFilter" type="button" class="btn btn-danger" v-on:click="clear"><i class="fa fa-remove"></i></button> ' +
					'<button type="button" class="btn btn-primary" v-on:click="search"><i class="fa fa-filter"></i></button>' +
				'</td>' +
			'</tr>' +
		'</thead>',
	
	props: [ 'sort', 'order', 'sort_name', 'sort_attribute_group', 'sort_sort_order' ],
	
	data: function(){
		return {
			filter_name: decodeURIComponent( getURLVar('filter_name') ),
			filter_attribute_group_id: '',
			attribute_group: null,
			
			attributes: [],
			attribute_groups: [],
			
			busy: false
		};
	},
	
	watch: {
		
		attribute_group: function(v){
			var vm = this;
			
			vm.filter_attribute_group_id = v ? v.attribute_group_id : '';
			
			if( vm.filter_attribute_group_id != getURLVar('filter_attribute_group_id') ) {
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
			
			return vm.filter_name !== '' || vm.filter_attribute_group_id !== '';
		}
		
	},
	
	methods: {
		
		beforeAutocomplete: function(){
			var vm = this;
			
			vm.busy = 'autocomplete';
		},
		
		autocomplete: _.debounce(function(){
			var vm = this;
			
			Vue.http.post(ocme.config('url.attributes'), {
				filter_name: vm.filter_name
			}).then(function( response ){
				vm.busy = false;
				
				vm.attributes = response.body.data;
			});
		}, 250),
		
		clear: function(){
			var vm = this;
			
			vm.filter_name = vm.filter_attribute_group_id = '';
			
			vm.search();
		},
		
		search: function(){
			var vm = this,
				url = [],
				params = ['filter_name', 'filter_attribute_group_id'],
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
			
			document.location = String(document.location).split('?')[0] + '?' + url.join('&');
		},
		
		loadAttributeGroups: function( phrase, success, fail ){
			var vm = this,
				data = {},
				filter_attribute_group_id = getURLVar('filter_attribute_group_id');
			
			if( typeof phrase != 'undefined' && phrase.length > 0 ) {
				data.filter_name = phrase;
			}
			
			if( filter_attribute_group_id ) {
				data.filter_attribute_group_id = filter_attribute_group_id;
			}
			
			Vue.http[_.size(data)?'post':'get']( ocme.config('url.attribute_groups'), data ).then(function( response ){
				if( vm.attribute_group && ! vm.findAttributeGroup( response.body.data, vm.attribute_group.attribute_group_id ) ) {
					response.body.data.unshift( vm.attribute_group );
				}
				
				success( response );
				
				if( ! vm.attribute_group ) {
					vm.attribute_group = vm.findAttributeGroup( response.body.data, filter_attribute_group_id );
				}
			}).catch(function( response ){
				fail( response );
			});
		},
		
		findAttributeGroup: function( attribute_groups, attribute_group_id ){
			return _.find(attribute_groups, function(v){
				return v.attribute_group_id == attribute_group_id;
			});
		}
		
	}
	
});