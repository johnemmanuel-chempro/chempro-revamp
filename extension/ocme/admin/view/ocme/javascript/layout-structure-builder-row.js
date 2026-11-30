/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-layout-structure-builder-row', {
	
	template: 
		'<div class="ocme-lb-row">' +
			'<div class="ocme-lb-row-menu">' +
				'<button type="button" class="btn btn-xs btn-danger" v-on:click="remove()"><i class="fa fa-minus-circle"></i></button> ' +
				'<button type="button" class="btn btn-xs btn-primary" v-on:click="addColumn()"><i class="fa fa-plus-circle"></i> ' + ocme.trans('text_add_column') + '</button>' +
			'</div>' +
			'<div class="clearfix"></div>' +
			'<div class="ocme-lb-columns-container">' +
				'<vue-draggable' +
					' class="ocme-lb-columns"' +
					' tag="div"' +
					//' v-model="columns"' +
					' :list="columns"' +
					' animation="0"' +
					' handle=".ocme-lb-column-move"' +
					' @end="updateSortOrder"' +
					' :group="storage.uid+\'\'"' +
				'>' +
					//'<transition-group type="transition" name="flip-list">' +
				//'<div class="ocme-lb-columns">' +
					'<ocme-layout-structure-builder-column v-for="( column, key ) in columns"' +
						' :key="column.uid"' +
						' :view="view"' +
						' :views="views"' +
						' :storage="column"' +
						' :parent_storage="storage"' +
						' :parent_columns="columns"' +
						' :parent_index="key"' +
						' :get_uid="get_uid"' +
						' :conditions="conditions"' +
						' :grid="grid"' +
						' :initialized="initialized"' +
						' @remove="removeColumn"' +
					'></ocme-layout-structure-builder-column>' +
					//'</transition-group>' +
				'</vue-draggable>' +
					'<div class="clearfix"></div>' +
				//'</div>' +
			'</div>' +
		'</div>',
	
	props: {
		
		storage: Object,
		
		view: String,
		
		views: Array,
		
		get_uid: Function,
		
		conditions: Array,
		
		grid: Array,
		
		initialized: Boolean
		
	},
	
	data: function(){
		return {
			
			columns: []
			
		};
	},
	
	watch: {
		
		columns: function(){
			var vm = this;
			
			vm.storage.columns = vm.columns;
			
			if( vm.initialized ) {
				ocme.eventHub.$emit('module.modified', true);
			}
		},
		
		grid: function(){
			var vm = this,
				index = 0;
			
			if( vm.initialized ) {
				_.each(vm.grid, function( item ){
					if( item.type == 'column' && item.parent_id === vm.storage.id ) {
						if( typeof vm.columns[index] == 'undefined' ) {
							vm.addColumn( item );
						} else {
							vm.columns[index].id = item.id;
							vm.columns[index].parent_id = vm.storage.id;
						}
						
						index++;
					}
				});
			}
		}
		
	},
	
	beforeMount: function(){
		var vm = this;
		
		if( vm.storage.id ) {
			_.each(vm.grid, function( item ){
				if( item.parent_id == vm.storage.id && item.type == 'column' ) {
					vm.addColumn({
						id: item.id,
						parent_id: vm.storage.id,
						settings: item.settings||{}
					});
				}
			});
		}
	},
	
	mounted: function(){
		var vm = this;
		
		if( ! vm.columns.length ) {
			vm.addColumn();
		}
	},
	
	methods: {
		
		addColumn: function( storage ){
			var vm = this;
			
			vm.columns.push(_.extend({
				id: null,
				type: 'column',
				parent_id: null,
				uid: vm.get_uid(),
				rows: [],
				conditions: [],
				settings: {}
			}, storage||{}));
		},
		
		removeColumn: function( uid ){
			var vm = this;
			
			vm.columns = vm.columns.filter(function(v,k){
				return v.uid != uid;
			});
		},
		
		updateSortOrder: function(){
			var vm = this;
			
			_.each(vm.columns, function(v,k){
				v.sort_order = k;
			});
		},
	
		remove: function(){
			var vm = this;
			
			vm.$emit('remove', vm.storage.uid);
		}
		
	}
	
});