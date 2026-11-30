/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-layout-structure-builder', {
	
	template: 
		'<div class="ocme-lb-control-content">' +
			'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_layout_builder_help') + '</div>' +
			'<br />' +
			'<div class="ocme-lb-menu">' +
				'<div class="pull-left ocme-lb-menu-view"></div>' +
				'<div class="pull-right">' +
					'<button type="button" class="btn btn-xs btn-primary" v-on:click="addRow()"><i class="fa fa-plus-circle"></i> ' + ocme.trans('text_add_row') + '</button>' +
				'</div>' +
				'<div class="clearfix"></div>' +
				'<hr />' +
			'</div>' +
			'<div class="ocme-lb-workspace">' +
				'<div class="ocme-lb-columns-bg">' +
					'<div class="ocme-lb-col" v-for="i in 12" :key="i">' +
						'<div class="ocme-lb-col-bg"></div>' +
					'</div>' +
				'</div>' +
				'<div class="ocme-lb-rows" ref="rows">' +
					'<ocme-layout-structure-builder-row v-for="row in rows"' +
						' :view="view"' +
						' :views="views"' +
						' :storage="row"' +
						' :get_uid="get_uid"' +
						' :conditions="conditions"' +
						' :grid="grid"' +
						' :initialized="initialized"' +
						' @remove="removeRow"' +
					'></ocme-layout-structure-builder-row>' +
				'</div>' +
			'</div>' +
		'</div>',

	props: {
		
		module: Object,
		
		busy: [ String, Boolean ],
		
		modified: [ Number, Boolean ],
		
		tab: String
		
	},
	
	data: function(){
		return {
			
			rows: [],
			
			conditions: [],
			
			view: 'default',
			
			grid: [],
			
			uid: 0,
			
			lbusy: false,
			
			lmodified: false,
			
			initialized: false,
			
			opened: false,
			
			views: [
				{
					key: 'lg',
					size: '>= 1200',
					label: 'Large',
					name: 'Large (>= 1200)'
				},
				{
					key: 'md',
					size: '>= 992',
					label: 'Medium',
					name: 'Medium (>= 992)'
				},
				{
					key: 'sm',
					size: '>= 768',
					label: 'Small',
					name: 'Small (>= 768)'
				},
				{
					key: 'xs',
					size: '< 768',
					label: 'Extra small',
					name: 'Extra small (< 768)'
				}
			]
			
		};
	},
	
	watch: {
		
		rows: function(){
			var vm = this;
			
			if( vm.initialized ) {
				ocme.eventHub.$emit('module.modified', true);
			}
		},
		
		grid: function(){
			var vm = this,
				index = 0;
			
			if( vm.initialized ) {
				_.each(vm.grid, function( item ){
					if( item.type == 'row' && item.parent_id === null ) {
						vm.rows[index++].id = item.id;
					}
				});
			}
		},
		
		modified: function(v){
			var vm = this;
			
			if( v ) {
				vm.lmodified = true;
			}
		},
		
		tab: function(){
			var vm = this;
			
			vm.tryToOpen();
		}
		
	},
	
	mounted: function(){
		var vm = this;
			
		ocme.eventHub.$on('module.initialized', vm.initializedModuleListener);
		ocme.eventHub.$on('module.beforeSave', vm.prepareDataToSave);
		ocme.eventHub.$on('module.afterSave', vm.afterSave);
	},
	
	destroyed: function(){
		var vm = this;
			
		ocme.eventHub.$off('module.initialized', vm.initializedModuleListener);
		ocme.eventHub.$off('module.beforeSave', vm.prepareDataToSave);
		ocme.eventHub.$off('module.afterSave', vm.afterSave);
	},
	
	methods: {
		
		prepareDataToSave: function( data ){
			var vm = this;
			
			if( ! vm.initialized ) return;
			
			vm.lmodified = true;
			
			data.lsb_grid = JSON.stringify( vm.rows );
		},
		
		afterSave: function( response ){
			var vm = this;
			
			if( ! vm.initialized || ! response.body.hasOwnProperty('data') ) return;
			
			if( response.body.data.hasOwnProperty('lsb_grid') ) {
				vm.grid = response.body.data.lsb_grid;
			}
			
			if( response.body.data.hasOwnProperty('lsb_conditions') ) {
				vm.updateConditions( response.body.data.lsb_conditions );
			}
		},
		
		initializedModuleListener: function( initialized ){
			var vm = this;
			
			if( initialized ) {
				vm.tryToOpen();
			} else {
				vm.conditions = [];
				vm.rows = [];
				vm.grid = [];
				vm.lmodified = false;
				vm.opened = false;
				vm.initialized = false;
			}
		},
		
		tryToOpen: function(){
			var vm = this;
			
			if( vm.tab != 'layout' || vm.lbusy || ! vm.module.module_id ) return;
			
			if( vm.modified ) {
				ocme.eventHub.$emit( 'module.saveModule', false, function(){
					vm.open();
				});
			} else if( vm.lmodified || ! vm.opened ) {
				vm.open();
			}
		},
		
		updateConditions: function( conditions ){
			var vm = this,
				modified = false;
			
			vm.conditions = _.reject(vm.conditions, function( item ){
				var result = _.find(conditions, function( c ){
					return c.key == item.key;
				});
				
				return ! result;
			});
			
			_.each(conditions, function( item ){
				var condition = _.find(vm.conditions, function( c ){
					return c.key == item.key;
				});

				if( ! condition ) {
					modified = true;
					
					vm.conditions.push( item );
				} else {
					condition.id = item.id;
					condition.ocme_filter_grid_id = item.ocme_filter_grid_id;
				}
			});
			
			if( vm.opened && modified ) {
				vm.$nextTick(function(){
					ocme.eventHub.$emit('module.modified', true);
				});
			}
		},
		
		open: function(){
			var vm = this,
				params = {
					data_types: 'lsb_grid',
					module_id: function(){ return vm.module.module_id; }
				};
				
			vm.lbusy = true;
			vm.initialized = false;
			
			ocme.eventHub.$emit('module.load', 'conditions', params, function( response ){
				var index = 0;
				
				vm.lbusy = false;
				vm.lmodified = false;
				
				vm.grid = response.body.data.lsb_grid;
				
				_.each(vm.grid, function( item ){
					if( item.type == 'row' && item.parent_id === null ) {
						if( typeof vm.rows[index] == 'undefined' ) {
							vm.addRow({
								id: item.id
							});
						} else {
							vm.rows[index].id = item.id;
						}
						
						index++;
					}
				});
				
				vm.updateConditions(response.body.data.lsb_conditions||[]);
				
				vm.$nextTick(function(){
					vm.initialized = true;
					vm.opened = true;
				});
				
				if( ! response.body.data.lsb_conditions.length ) {
					Swal.fire({
						title: ocme.trans('text_layout_builder_empty_conditions_list'),
						icon: 'warning'
					});
				}
			});
		},
		
		addRow: function( storage ){
			var vm = this;
			
			vm.rows.push(_.extend({
				id: null,
				type: 'row',
				parent_id: null,
				uid: vm.get_uid(),
				columns: []
			}, storage||{}));
		},
		
		removeRow: function( uid ){
			var vm = this;
			
			vm.rows = vm.rows.filter(function(v,k){
				return v.uid != uid;
			});
		},
		
		get_uid: function(){
			return this.uid++;
		}
		
	}
	
});