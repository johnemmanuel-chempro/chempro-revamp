/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-attribute-form', {
	
	props: [ 'b64attribute', 'b64descriptions', 'attribute_group_id', 'b64config', 'b64oc', 'form_action' ],
	
	data: function(){
		var vm = this,
			languages = ocme.config('languages'),
			attribute = JSON.parse(ocme.b64.decode(this.b64attribute))||{},
			descriptions = JSON.parse(ocme.b64.decode(this.b64descriptions))||{};
			
		return {
			attribute: attribute,
			descriptions: descriptions,
			config: JSON.parse(ocme.b64.decode(this.b64config)),
			oc: JSON.parse(ocme.b64.decode(this.b64oc)),

			attribute_id: getURLVar('attribute_id'),
			attribute_group: null,
			attribute_group_id: '0',
			
			languages: languages,
			
			attribute_groups: [],
			
			v_with_image: attribute.with_image == '1',
			v_with_color: attribute.with_color == '1',
			v_displayed_values_separator: attribute.displayed_values_separator,
			v_values_type: attribute.values_type || 'string',
			v_descriptions: _.reduce(languages, function(result, language) {
				var desc = _.find(descriptions, function( desc ){
					return desc.language_id == language.language_id;
				});
				
				result[language.language_id] = desc ? desc.name : '';
				
				return result;
			}, {}),
			v_sort_order: attribute.sort_order||'',
			
			busy: false
		};
	},
	
	computed: {
		
		hasSortOrder: function(){
			return this.attribute.hasOwnProperty('sort_order');
		},

		isOc4: function(){
			return ocme.utils().versionCompare(this.oc.version, '4', '>=');
		}
		
	},
	
	watch: {
		attribute_group: function(v){
			this.attribute_group_id = v ? v.attribute_group_id : '0';
		}
	},
	
	methods: {
		
		loadAttributeGroups: function( phrase, success, fail ){
			var vm = this,
				data = {};
			
			if( typeof phrase != 'undefined' && phrase.length > 0 ) {
				data.filter_name = phrase;
			}
			
			if( vm.attribute_group_id ) {
				data.filter_attribute_group_id = vm.attribute_group_id;
			}
			
			Vue.http[_.size(data)?'post':'get']( ocme.config('url.attribute_groups'), data ).then(function( response ){
				if( vm.attribute_group && ! vm.findAttributeGroup( response.body.data, vm.attribute_group.attribute_group_id ) ) {
					response.body.data.unshift( vm.attribute_group );
				}
				
				success( response );
				
				if( ! vm.attribute_group ) {
					vm.attribute_group = vm.findAttributeGroup( response.body.data, vm.attribute_group_id );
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