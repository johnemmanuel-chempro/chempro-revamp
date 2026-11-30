/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-attribute-group-filter', {
	
	template: 
		'<thead>' +
			'<tr>' +
                '<td style="width: 1px;" class="text-center">' +
					'<input type="checkbox" onclick="$(\'input[name*=selected]\').prop(\'checked\', this.checked);" />' +
				'</td>' +
				'<td class="text-left">' +
					'<a :href="sort_name" :class="{ lowerOrder: sort == \'agd.name\' }">' + ocme.trans('catalog/attribute_group.column_name') + '</a>' +
				'</td>' +
				'<td class="text-right" width="100">' +
					'<a :href="sort_sort_order" :class="{ lowerOrder: sort == \'ag.sort_order\' }">' + ocme.trans('catalog/attribute_group.column_sort_order') + '</a>' +
				'</td>' +
				'<td class="text-right" width="100">' + ocme.trans('catalog/attribute_group.column_action') + '</td>' +
			'</tr>' +
			'<tr class="ocme">' +
				'<td></td>' +
				'<td class="fw-normal">' +
					'<ocme-autocomplete' +
						' v-model="filter_name"' +
						' :data="attribute_groups"' +
						' input-group-class=""' +
						' :min-matching-chars="1"' +
						' :serializer="item => item.name"' +
						' :displaySerializer="item => item.name"' +
						' @change="autocomplete"' +
						' @beforeChange="beforeAutocomplete"' +
						' @hit="search"' +
						' @keyup.enter="search"' +
					'/>' +
				'</td>' +
				'<td>-</td>' +
				'<td class="text-right">' +
					'<button v-show="hasAnyFilter" type="button" class="btn btn-danger" v-on:click="clear"><i class="fa fa-remove"></i></button> ' +
					'<button type="button" class="btn btn-primary" v-on:click="search"><i class="fa fa-filter"></i></button>' +
				'</td>' +
			'</tr>' +
		'</thead>',
	
	props: [ 'sort', 'order', 'sort_name', 'sort_sort_order' ],
	
	data: function(){
		return {
			filter_name: decodeURIComponent( getURLVar('filter_name') ),
			
			attribute_groups: [],
			
			busy: false
		};
	},
	
	computed: {
		
		lowerOrder: function(){
			return this.order.toLowerCase();
		},
		
		hasAnyFilter: function(){
			var vm = this;
			
			return vm.filter_name !== '';
		}
		
	},
	
	methods: {
		
		beforeAutocomplete: function(){
			var vm = this;
			
			vm.busy = 'autocomplete';
		},
		
		autocomplete: _.debounce(function(){
			var vm = this;
			
			Vue.http.post(ocme.config('url.attribute_groups'), {
				filter_name: vm.filter_name
			}).then(function( response ){
				vm.busy = false;
				
				vm.attribute_groups = response.body.data;
			});
		}, 250),
		
		clear: function(){
			var vm = this;
			
			vm.filter_name = '';
			
			vm.search();
		},
		
		search: function(){
			var vm = this,
				url = [],
				params = ['filter_name'],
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
		}
		
	}
	
});