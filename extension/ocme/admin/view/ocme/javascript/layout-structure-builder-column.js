/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-layout-structure-builder-column', {
	
	template: 
		'<div :class="classes">' +
			'<div class="ocme-lb-column-menu btn-group">' +
				'<a class="btn btn-xs btn-default ocme-lb-column-move pull-left"><i class="fa fa-arrows"></i></a>' +
				'<button type="button" data-toggle="dropdown" class="btn btn-xs btn-default"><span class="caret"></span></button> ' +
				'<ul class="dropdown-menu pull-right">' +
					//'<li><a href="#" v-on:click.prevent="addRow()"><i class="fa fa-plus-circle"></i> ' + ocme.trans('text_add_row') + '</a></li>' +
					'<li><a href="#" v-on:click.prevent="removeColumn()"><i class="fa fa-minus-circle"></i> ' + ocme.trans('text_remove_column') + '</a></li>' +
					'<li class="divider"></li>' +
					'<li><a href="#" v-on:click.prevent="configuration()"><i class="fa fa-cog"></i> ' + ocme.trans('text_configuration')  +'</a></li>' +
				'</ul>' +
				'<div class="clearfix"></div>' +
			'</div>' +
			'<div class="clearfix"></div>' +
			//'<div class="ocme-lb-column-offset ocme-lb-easing" ref="offset"></div>' +
			'<div class="ocme-lb-column-container">' +
				'<div class="ocme-lb-columns-bg">' +
					'<div class="ocme-lb-col" v-for="i in 12" :key="i">' +
						'<div class="ocme-lb-col-bg"></div>' +
					'</div>' +
				'</div>' +
				'<div class="ocme-lb-offset-handle" v-on:mousedown.prevent.stop="startDrag($event, \'offset\')" v-on:mouseup.prevent.stop="stopDrag"></div>' +
				'<div class="ocme-lb-column-rows" ref="rows">' +
					'<vue-draggable' +
						' class="ocme-lb-column-conditions"' +
						' tag="ul"' +
						' :data-uid="storage.uid"' +
						' v-model="ownConditions"' +
						//' :list="ownConditions"' +
						' animation="0"' +
						' @end="end"' +
						' group="conditions"' +
					'>' +
						'<li v-for="condition in ownConditions" :key="condition.key" :data-id="condition.id"><span v-html="condition.label"></span></li>' +
					'</vue-draggable>' +
					'<ocme-layout-structure-builder-row v-for="row in rows"' +
						' :view="view"' +
						' :views="views"' +
						' :storage="row"' +
						' :conditions="conditions"' +
						' :grid="grid"' +
						' :get_uid="get_uid"' +
						' :initialized="initialized"' +
						' @remove="removeRow"' +
					'></ocme-layout-structure-builder-row>' +
					'<div class="clearfix"></div>' +
				'</div>' +
				'<div class="ocme-lb-width-handle" v-on:mousedown.prevent.stop="startDrag($event, \'width\')" v-on:mouseup.prevent.stop="stopDrag"></div>' +
				'<div class="ocme-lb-column-info" v-html="displayedClasses" :title="displayedClasses"></div>' +
			'</div>' +
		'</div>',
	
	props: {
		
		storage: Object,
		
		parent_storage: Object,
		
		parent_columns: Array,
		
		parent_index: Number,
		
		view: String,
		
		views: Array,
		
		get_uid: Function,
		
		conditions: Array,
		
		grid: Array,
		
		initialized: Boolean
		
	},
	
	data: function(){
		return {
			
			rows: [],
			
			drag: {},
			
			cols: {},
			
			offsets: {},
			
			ownConditions: [],
			
			oneColumnWidth: 8.33333333,
			
			ready: true
			
		};
	},
	
	watch: {
		
		grid: function(){
			var vm = this,
				index = 0;
			
			if( vm.initialized ) {
				_.each(vm.grid, function( item ){
					if( item.type == 'row' && item.parent_id === vm.storage.id ) {
						if( typeof vm.rows[index] == 'undefined' ) {
							vm.addRow( item );
						} else {
							vm.rows[index].id = item.id;
							vm.rows[index].parent_id = vm.storage.id;
						}
						
						index++;
					}
				});
			}
		},
		
		rows: function(){
			var vm = this;
			
			vm.storage.rows = vm.rows;
			
			if( vm.initialized ) {
				ocme.eventHub.$emit('module.modified', true);
			}
		},
		
		cols: function(){
			var vm = this;
			
			vm.storage.cols = vm.cols;
			
			if( vm.initialized ) {
				ocme.eventHub.$emit('module.modified', true);
			}
		},
		
		offsets: function(){
			var vm = this;
			
			vm.storage.offsets = vm.offsets;
			
			if( vm.initialized && vm.ready ) {
				ocme.eventHub.$emit('module.modified', true);
			}
		},
		
		ownConditions: function(){
			var vm = this;
			
			vm.storage.conditions = vm.ownConditions;
			
			if( vm.initialized && vm.ready ) {
				ocme.eventHub.$emit('module.modified', true);
			}
		},
		
		conditions: function(){
			var vm = this;
			
			vm.ready = false;
			
			vm.ownConditions = _.reject(vm.ownConditions, function( condition ){
				return ! _.find(vm.conditions, function(cc){
					return cc.key == condition.key;
				});
			});
			
			_.each(vm.conditions, function( condition ){
				if( ! condition.uid ) {
					if( condition.ocme_filter_grid_id ) {
						if( condition.ocme_filter_grid_id == vm.storage.id ) {
							if( ! _.find(vm.ownConditions, function(c){ return c.key == condition.key; }) ) {
								vm.assignToColumn( condition, vm.storage.uid );
							}
						}
					} else if( 
						vm.parent_storage.parent_id === null
							&&
						vm.parent_index == vm.parent_columns.length - 1
					) {
						vm.assignToColumn( condition, vm.storage.uid );
					}
				}
			});
			
			vm.$nextTick(function(){
				vm.ready = true;
			});
		}
		
	},
	
	computed: {
		
		classes: function(){
			var vm = this,
				classes = [ 'ocme-lb-column', 'ocme-lb-easing' ];
			
			classes.push( ... vm.viewClasses( vm.view ) );
			
			if( vm.storage.classes ) {
				classes.push( vm.storage.classes );
			}
			
			return classes.join(' ');
		},
		
		displayedClasses: function(){
			var vm = this,
				classes = vm.classes.split(' ');
			
			return classes.filter(function(v){
				return /^col-/.test( v ) || v == vm.storage.classes;
			}).join(' ');
		}
		
	},
	
	beforeMount: function(){
		var vm = this;
		
		vm.cols = vm.storage.settings.cols||{};
		vm.offsets = vm.storage.settings.offsets||{};
	},
	
	mounted: function(){
		var vm = this;
		
		_.each(vm.conditions, function( condition ){
			if( 
				( vm.storage.id && vm.storage.id == condition.ocme_filter_grid_id ) 
					||
				( 
					! condition.ocme_filter_grid_id 
						&& 
					( typeof condition.uid == 'undefined' || condition.uid === null )
						&& 
					vm.parent_storage.parent_id === null
						&&
					vm.parent_index == vm.parent_columns.length - 1
				)
			) {
				vm.assignToColumn(condition, vm.storage.uid);
			}
		});
		
		ocme.eventHub.$on('lsb.assignToColumn', vm.assignToColumn);
	},
	
	destroyed: function(){
		var vm = this;
		
		ocme.eventHub.$off('lsb.assignToColumn', vm.assignToColumn);
		
		_.each(vm.ownConditions, function(condition){
			condition.uid = null;
			condition.ocme_filter_grid_id = null;
			
			ocme.eventHub.$emit('lsb.assignToColumn', condition);
		});
	},
	
	methods: {
		
		assignToColumn: function( condition, uid ){
			var vm = this;
			
			if( typeof uid != 'undefined' ) {
				if( vm.storage.uid != uid && uid !== null ) {
					return;
				}
			} else if( condition.uid !== null ) {
				return;
			}
			
			condition.uid = uid;
			
			vm.ownConditions.push( condition );
		},
		
		end: function(e){
			var vm = this;
			
			if( e.from.dataset.uid != e.to.dataset.uid ) {
				_.find(vm.conditions, function(c){
					return c.id == e.item.dataset.id;
				}).uid = e.to.dataset.uid;
				
				//ocme.eventHub.$emit('lsb.updateSortOrder', e.to.dataset.uid);
			}
			
			//ocme.eventHub.$emit('lsb.updateSortOrder', e.from.dataset.uid);
		},
		
		/*updateSortOrder: function( uid ){
			var vm = this;
			
			if( uid != vm.storage.uid ) return;
			
			_.each(vm.ownConditions, function( condition, sort_order ){
				var key;
				
				switch( condition.condition_type ) {
					case 'property' : {
						key = 'properties.items.' + condition.name + '.sort_order';
						
						break;
					}
					case 'base_attribute' : {
						key = 'base_attributes.items.' + condition.name + '.sort_order';
						
						break;
					}
					case 'attribute' : {
						key = 'attributes.items.' + condition.record_id + '.sort_order';
						
						break;
					}
					case 'option' : {
						key = 'options.items.' + condition.record_id + '.sort_order';
						
						break;
					}
					case 'filter_groups' : {
						key = 'filter_groups.items.' + condition.record_id + '.sort_order';
						
						break;
					}
				}
				
				if( key ) {
					key = 'module.setting.conditions.' + key;
					
					//ocme.eventHub.$emit( 'fieldChangedValue', key, sort_order );
					ocme.eventHub.$emit( 'setValue:' + key, sort_order, true );
				}
				
			});
		},*/
		
		viewClasses: function( view ){
			var vm = this,
				views = vm.views.filter(function(v){
					return vm.view == 'default' || vm.view == v.key;
				}),
				classes = [];
			
			
			_.each(views, function(v){
				classes.push( 'col-' + v.key + '-' + (vm.cols[v.key]||12) );
			});
			
			_.each(views, function(v){
				if( typeof vm.offsets[v.key] != 'undefined' ) {
					classes.push( 'col-' + v.key + '-offset-' + vm.offsets[v.key] );
				}
			});
			
			return classes;
		},
		
		startDrag: function(e, type){
			var vm = this,
				offset = jQuery(vm.$refs.rows).offset();
			
			vm.drag.left = offset.left;
			vm.drag.startX = e.pageX - offset.left;
			vm.drag.type = type;
			
			vm.drag.currX = 0;
			vm.drag.offset = jQuery(vm.$el).offset().left - jQuery(vm.$el).parent().offset().left - 5;
			
			vm.drag.width = jQuery(vm.$el).removeClass('ocme-lb-easing').width();
			vm.drag.parentWidth = jQuery(vm.$el).parent().width();
			
			jQuery(vm.$refs.offset).removeClass('ocme-lb-easing');
			
			document.addEventListener('mousemove', vm.mouseMove);
			document.addEventListener('mouseup', vm.stopDrag);
		},
		
		stopDrag: function(e){
			var vm = this,
				views = vm.views.filter(function(v){
					return vm.view == 'default' || vm.view == v.key;
				}),
				cols = _.clone( vm.cols ),
				offsets = _.clone( vm.offsets );
			
			if( vm.drag.dragged ) {
				var c = vm.widthToCols( vm.drag.dragged, vm.drag.parentWidth );
				
				jQuery(vm.$el).addClass('ocme-lb-easing').removeAttr('style');
				
				if( vm.drag.type == 'width' ) {
					_.each(views, function(v){
						cols[v.key] = _.contains(['sm','xs'], v.key) ? 12 : c;
					});
				} else {
					_.each(views, function(v){
						if( c ) {
							offsets[v.key] = c;
						} else {
							delete offsets[v.key];
						}
					});
				}

				vm.cols = cols;
				vm.offsets = vm.checkOffsets( offsets, cols );
			}
			
			vm.drag = {};
			
			document.removeEventListener('mousemove', vm.mouseMove);
			document.removeEventListener('mouseup', vm.stopDrag);
		},
		
		checkOffsets: function( offsets, cols ){
			var vm = this;
			
			for( var i in offsets ) {
				var c = parseInt( cols[i] )||0,
					o = parseInt( offsets[i] );
				
				if( c + o > 12 ) {
					var n = o + ( 12 - c - o );
					
					if( n > 0 ) {
						offsets[i] = n;
					} else {
						delete offsets[i];
					}
				}
			}
			
			return offsets;
		},
		
		mouseMove: function(e){
			var vm = this;
			
			vm.drag.currX = ( e.pageX - vm.drag.left ) - vm.drag.startX;
			
			vm.dragging(e);
		},
		
		dragging: function(e){
			var vm = this,
				dragged = vm.drag.currX;
			
			if( vm.drag.type == 'width' ) {
				dragged = Math.max( ( vm.oneColumnWidth / 100 * vm.drag.parentWidth ) - 30, dragged + vm.drag.width );
				dragged = Math.min( vm.drag.parentWidth - 30 - vm.drag.offset, dragged );
			} else {
				dragged = Math.max( dragged + vm.drag.offset, 0 );
				dragged = Math.min( dragged, vm.drag.parentWidth - vm.drag.width - 30 );
			}
			
			vm.drag.dragged = dragged;
			
			if( vm.drag.type == 'width' ) {
				jQuery(vm.$el).width( dragged );
			} else {
				jQuery(vm.$el).css('margin-left', dragged);
			}
		},
		
		addRow: function( storage ){
			var vm = this;
			
			vm.rows.push(_.extend({
				id: null,
				type: 'row',
				parent_id: null,
				classes: null,
				data: null,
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
		
		removeColumn: function(){
			var vm = this;
			
			vm.$emit('remove', vm.storage.uid);
		},
		
		configuration: function(){
			var vm = this,
				cls = vm.storage.classes ? vm.storage.classes.replace(/ +/g, ' ').split(' ') : [],
				html = '';
			
			if( vm.displayedClasses ) {
				cls.push( ... vm.displayedClasses.split(' ') );
			}
			
			function input( key, type, value, label ) {
				return '<div class="form-group">' +
					'<div class="control-content">' +
						'<div class="input-group">' +
							'<input type="' + type + '"' + ( type == 'number' ? ' min="1" max="12"' : '' ) + ' class="form-control" id="swal-input-' + key + '" value="' + value + '" />' +
							'<span class="input-group-addon">' + label + '</span>' +
						'</div>' +
					'</div>' +
				'</div>';
			}
			
			html += input( 'custom', 'text', vm.storage.classes||'', ocme.trans('text_custom_css_classes') );
			
			html += '<div class="row">';
				html += '<div class="col-lg-6">';
					html += '<legend class="text-center">' + ocme.trans('text_sizes') + '</legend>';
					html += '<div class="row">';
						_.each(vm.views, function(v){
							html += '<div class="col-lg-6">';
							html += input( v.key, 'number', vm.cols[v.key]||12, v.label);
							html += '</div>';
						});
					html += '</div>';
				html += '</div>';
			
				html += '<div class="col-lg-6">';
					html += '<legend class="text-center">' + ocme.trans('text_offsets') + '</legend>';
					html += '<div class="row">';
						_.each(vm.views, function(v){
							html += '<div class="col-lg-6">';
							html += input( 'offset-' + v.key, 'number', vm.offsets[v.key]||'', v.label);
							html += '</div>';
						});
					html += '</div>';
				html += '</div>';
			html += '</div>';
			
			(async () => {
				var cols = {},
					offsets = {};
					
				const { value: val } = await Swal.fire({
					html: html,
					width: '900px',
					preConfirm: function(){
						var data = {
							custom: document.getElementById('swal-input-custom').value
						};
						
						_.each(vm.views, function(v){
							var vc = document.getElementById('swal-input-' + v.key).value,
								vo = document.getElementById('swal-input-offset-' + v.key).value,
								r = /^(1|2|3|4|5|6|7|8|9|10|11|12)$/;
							
							vc = r.test( vc ) ? vc : '12';
							vo = r.test( vo ) ? vo : null;
							
							if( vc ) {
								data[v.key] = vc;
							}
							
							if( vo ) {
								data['offset_'+v.key] = vo;
							}
						});
						
						return data;
					}
				});
				
				vm.storage.classes = val.custom||null;
				
				_.each(vm.views, function(v){
					if( val[v.key] ) {
						cols[v.key] = val[v.key];
					}
					
					if( val['offset_'+v.key] ) {
						offsets[v.key] = val['offset_'+v.key];
					}
				});
				
				vm.cols = cols;
				vm.offsets = vm.checkOffsets( offsets, cols );
			})();
		},
		
		widthToCols: function( width, parentWidth ){
			return Math.min( 12, Math.round( ( parseInt( width ) / ( parentWidth - 30 ) ) * 12 ) );
		}
		
	}
});