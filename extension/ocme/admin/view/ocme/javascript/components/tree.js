/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerExtension('tree.node', function($){
	var global_index = 0;
	
	return {
		render: function( level ){
			var attributes = {
				'v-for': level ? '(node, key) in node.children.nodes' : '(node, key) in nodes',
				':type': 'type',
				':name': 'name',
				':node': 'node',
				':namespace': 'namespace',
				':url': 'url',
				':expanded_all': 'expanded_all',
				':busy': 'busy',
				':select_parent_with_children': 'select_parent_with_children',
				':phrase': 'phrase'
			};
			
			if( level ) {
				attributes[':level'] = 'level+1';
				attributes[':parent_id'] = 'id';
			}
			
			return '<ul' +
				' v-if="' + ( level ? 'node.children.nodes && node.children.nodes.length' : 'nodes.length' ) + '"' +
				' :class="{ \'ocme-associate-panel-node\': true ' + ( level ? ', \'ocme-associate-panel-with-pagination\': node.children.pagination && node.children.pagination.last_page > 1' : '' ) + ' }"' +
			'>' + 
				ocme.html.tag('ocme-tree-node').withAttributes( attributes ).toHtml() + 
			'</ul>' + ( level ? '' : 
				'<center v-else-if="loader">' + ocme.trans('text_loading_please_wait') + '</center>' +
				'<center v-else-if="phrase !== \'\'">' + ocme.trans('text_phrase_not_found') + '</center>' + 
				'<center v-else>' + ocme.trans('text_list_is_empty') + '</center>' 
			);
		},
		getGlobalIndex: function(){
			return global_index++;
		}
	};
});

Vue.component('ocme-tree-node', {
	template: '<li :class="{open: expanded, \'ocme-associate-label-checked\': local_checked}" :style="loading?\'opacity: 0.5\':\'\'">' +
		'<a v-if="node.num_nodes && ( valueIsDefined() || ( node.children.nodes && node.children.nodes.length ) )" v-on:click="toggleExpand" class="ocme-associate-extend-btn">' +
			'<i :class="{fa: true, \'fa-folder\': ! expanded && ! loading, \'fa-folder-open\': expanded && ! loading, \'fa-spinner fa-spin\': loading}"></i>' +
		'</a>' +
		'<span v-else>' +
			'<i class="fa fa-circle"></i>' +
		'</span>' +
		'<label class="control-label">' +
			'<span :class="{ \'text-strike\': disabled }">' +
				'<input' +
					' v-show="! node.num_nodes || selectParentWithChildren() || ( name && valueIsDefined() )"' +
					' :type="node.num_nodes ? \'checkbox\' : type"' +
					' :name="inputName"' +
					' :disabled="disabled || busy"' +
					' ref="input"' +
					' v-on:change="onChange"' +
					' :value="node.value"' +
				' /> <span v-html="node.label"></span><small v-html="createPath( node.path )" v-if="node.path && node.path.length"></small>' +
			'</span>' +
		'</label>' +
		ocme.ext('tree.node').render( true ) +
		'<div v-if="node.children.pagination" v-show="expanded && node.children.pagination.last_page > 1" class="ocme-associate-panel-pagination">' +
			'<ocme-pagination' +
				' :show_loading_page="true"' +
				' :busy="busy"' +
				' :event="namespacePrefix + \'.pagination.\' + node.value"' +
				' :last_page="node.children.pagination.last_page"' +
				' :current_page="node.children.pagination.current_page"' +
				' :custom_class="{ container: \'pagination pagination-sm\' }"' +
			'></ocme-pagination>' +
		'</div>' +
	'</li>',

	props: {
		
		expanded_all: Boolean,
		
		select_parent_with_children: Boolean,
		
		checked: {
			type: Boolean,
			default: false
		},
		
		disabled: {
			type: Boolean,
			default: false
		},
		
		type: String,
		
		name: String,
		
		path: Array,
		
		namespace: String,
		
		url: String,
		
		phrase: String,
		
		level: {
			type: Number,
			default: 1
		},
		
		node: {
			type: Object,
			default: null
		},
		
		parent_id: {
			type: Number,
			default: null
		},
		
		busy: Boolean
		
	},
	
	computed: {
		
		namespacePrefix: function(){
			var vm = this;
			
			return 'field:' + vm.fullName;
		},
		
		fullName: function(){
			var vm = this;
			
			return ( vm.namespace ? vm.namespace + '.' : '' ) + vm.name;
		},
		
		inputName: function(){
			var vm = this;
			
			if( ! vm.valueIsDefined() ) {
				return undefined;
			}
			
			return ocme.form.transformName( vm.fullName ) + ( vm.type == 'checkbox' ? '[]' : '' );
		}
	
	},
	
	data: function(){
		var vm = this;
		
		return {
			
			loaded: false,
			
			loading: false,
			
			expanded: false,
			
			local_checked: false,
			
			id: ocme.ext('tree.node').getGlobalIndex()
			
		};
	},
	
	mounted: function() {
		var vm = this;
		
		ocme.eventHub.$on(vm.namespacePrefix + '.changedStatus', vm.listenerChangedStatus);
		ocme.eventHub.$on(vm.namespacePrefix + '.changeStatus', vm.listenerChangeStatus);
		ocme.eventHub.$on(vm.namespacePrefix + '.expand', vm.listenerExpand);
		ocme.eventHub.$on(vm.namespacePrefix + '.checked', vm.listenerChecked);
		ocme.eventHub.$on(vm.namespacePrefix + '.displayNode', vm.listenerDisplayNode);
		ocme.eventHub.$on(vm.namespacePrefix + '.pagination.' + vm.node.value, vm.listenerPagination);
		
		setTimeout(function(){
			vm.expanded = vm.expanded_all || ! vm.node.num_nodes;
				
			vm.initialized = true;
		}, 255);
			
		vm.loaded = vm.node.children.nodes && vm.node.num_nodes == vm.node.children.nodes.length;
	},
	
	beforeDestroy: function(){
		var vm = this;
		
		ocme.eventHub.$off(vm.namespacePrefix + '.changedStatus', vm.listenerChangedStatus);
		ocme.eventHub.$off(vm.namespacePrefix + '.changeStatus', vm.listenerChangeStatus);
		ocme.eventHub.$off(vm.namespacePrefix + '.expand', vm.listenerExpand);
		ocme.eventHub.$off(vm.namespacePrefix + '.checked', vm.listenerChecked);
		ocme.eventHub.$off(vm.namespacePrefix + '.displayNode', vm.listenerDisplayNode);
		ocme.eventHub.$off(vm.namespacePrefix + '.pagination.' + vm.node.value, vm.listenerPagination);
	},
	
	watch: {
		
		loading: function(v){
			ocme.eventHub.$emit('module.busy', v);
		},
		
		node: function(v, o){
			var vm = this;
			
			ocme.eventHub.$off(vm.namespacePrefix + '.pagination.' + o.value, vm.listenerPagination);
			ocme.eventHub.$on(vm.namespacePrefix + '.pagination.' + v.value, vm.listenerPagination);
			
			vm.loaded = vm.node.children.nodes && vm.node.num_nodes == vm.node.children.nodes.length;
			vm.expanded = false;
			
			setTimeout(function(){
				vm.expanded = vm.expanded_all || ! vm.node.num_nodes;
			}, 250);
		},
		
		expanded: function( v ) {
			var vm = this;
			
			if( vm.disabled || ! vm.initialized ) return;
			
			if( v && ! vm.loaded ) {
				vm.load();
			} else {
				ocme.eventHub.$emit(vm.namespacePrefix + '.checkIfThereIsSomethingToExtend');
			}
			
			if( vm.loaded && vm.node.num_nodes && ! vm.busy ) {
				vm.scrollToItself();
			}
		},
		
		local_checked: function(v) {
			var vm = this,
				input = jQuery(vm.$refs.input);
			
			vm.node.checked = v;
			
			if( input.is(':checked') != v ) {
				input.prop('checked', v);
			}
			
			if( v ) {
				ocme.eventHub.$emit(vm.namespacePrefix + '.addValue', vm.node.value);
			} else {
				ocme.eventHub.$emit(vm.namespacePrefix + '.removeValue', vm.node.value);
			}
		}
		
	},
	
	methods: {
		
		/**
		 * Listeners ///////////////////////////////////////////////////////////
		 */
		
		listenerPagination: function( page, callback ){
			var vm = this;
			
			vm.loading = true;
			
			Vue.http.get( vm.url + '&' + ocme.utils().url.params({
				namespace: vm.namespace,
				name: vm.name,
				page: page,
				parent_id: vm.node.value
			})).then(function( response ){
				vm.loading = false;
				
				if( response.data.status == 'success' ) {
					vm.node.children = response.data.data;
					
					setTimeout(function(){
						ocme.eventHub.$emit(vm.namespacePrefix + '.resetSelectedValues');
					}, 10);
				} else {
					// @todo
				}
				
				if( typeof callback == 'function' ) {
					callback( response );
				}
			});
		},
		
		listenerChangedStatus: function( level ){
			var vm = this;
			
			if( vm.level != level ) return false;
			
			if( vm.node.children.nodes && vm.node.children.nodes.length ) {
				if( vm.selectParentWithChildren() ) {
					vm.local_checked = _.every( vm.node.children.nodes, { checked: true });
				}
			}
			
			if( vm.level > 1 ) {
				setTimeout(function(){
					ocme.eventHub.$emit(vm.namespacePrefix + '.changedStatus', vm.level - 1 );
				}, 5);
			}
		},
		
		listenerChangeStatus: function( level, parent_id, status ){
			var vm = this;
			
			if( vm.level != level || vm.local_checked == status || parent_id != vm.parent_id ) return false;
			
			if( vm.selectParentWithChildren() || ( vm.name && vm.valueIsDefined() ) ) {
				vm.local_checked = status;
			}
			
			if( vm.selectParentWithChildren() ) {
				ocme.eventHub.$emit(vm.namespacePrefix + '.changeStatus', vm.level + 1, vm.id, status);
			}
		},
		
		listenerExpand: function( expand ){
			var vm = this;
			
			vm.expanded = expand;
		},
		
		listenerDisplayNode: function( level, value, node ){
			var vm = this;
			
			if( vm.level != level ) return;
			
			if( vm.node.value == value ) {
				vm.local_checked = true;

				vm.scrollToItself();
			}
			
			if( ! node ) return;
			
			if( vm.node.value == node.value ) return;
			
			if( vm.loaded ) {
				vm.expanded = true;
			} else {
				vm.node.nodes = node.nodes;
				vm.loaded = true;
				vm.expanded = true;
			}
			
			ocme.eventHub.$emit(vm.namespacePrefix + '.displayNode', level + 1, value, node.nodes[0]);
		},
		
		listenerChecked: function( status, value ){
			var vm = this;
			
			if( vm.selectParentWithChildren() || ( vm.name && vm.valueIsDefined() ) ) {
				if( typeof value == 'undefined' || value == vm.node.value ) {
					vm.local_checked = status;
				}
			}
		},
		
		////////////////////////////////////////////////////////////////////////
		
		createPath: function( path ){
			return path.join(' <i class="fa fa-chevron-right"></i> ');
		},
		
		selectParentWithChildren: function(){
			var vm = this;
			
			if( typeof vm.node.select_parent_with_children != 'undefined' ) {
				return vm.node.select_parent_with_children;
			}
			
			return vm.select_parent_with_children;
		},
		
		scrollToItself: function(){
			var vm = this;
			
			setTimeout(function(){
				ocme.eventHub.$emit(vm.namespacePrefix + '.scrollTo', vm.node.value);
			}, 5);
		},
		
		valueIsDefined: function(){
			var vm = this;
			
			return typeof vm.node.value != 'undefined' && vm.node.value !== '' && vm.node.value !== null;
		},
		
		onChange: function(){
			var vm = this,
				checked = jQuery(vm.$refs.input).is(':checked');
			
			if( vm.disabled || checked == vm.local_checked || ( ! vm.selectParentWithChildren() && ! ( vm.name && vm.valueIsDefined() ) ) ) return;
			
			vm.local_checked = checked;
			
			if( vm.selectParentWithChildren() ) {
				ocme.eventHub.$emit(vm.namespacePrefix + '.changeStatus', vm.level + 1, vm.id, checked);
			}

			if( vm.level > 1 ) {
				setTimeout(function(){
					ocme.eventHub.$emit(vm.namespacePrefix + '.changedStatus', vm.level - 1 );
				}, 5);
			}
		},
		
		toggleExpand: function(){
			var vm = this;
			
			vm.expanded = ! vm.expanded;
			//vm.expanded_all = null;
		},
		
		load: function(){
			var vm = this,
				data = {
					parent_id: vm.node.value,
					name: vm.name,
					namespace: vm.namespace
				};
				
			if( ! vm.node.num_nodes ) {
				vm.loaded = true;
				
				ocme.eventHub.$emit(vm.namespacePrefix + '.checkIfThereIsSomethingToExtend' );
				
				return;
			}
				
			vm.loading = true;
			
			ocme.eventHub.$emit(vm.namespacePrefix + '.loading', 1);
			
			Vue.http.get( vm.url + '&' + ocme.utils().url.params( data ) ).then(function( response ){
				vm.loading = false;
				vm.loaded = true;
				
				if( response.body.status == 'success' ) {
					vm.node.children = response.body.data;
					
					ocme.eventHub.$emit(vm.namespacePrefix + '.checkIfThereIsSomethingToExtend' );
					
					setTimeout(function(){					
						ocme.eventHub.$emit('module.get', vm.fullName, function(v){
							_.forEach( v, function( v ){
								ocme.eventHub.$emit(vm.namespacePrefix + '.checked', true, v);
							});
						});
					}, 10);
					
					vm.scrollToItself();
					
					setTimeout(function(){
						ocme.eventHub.$emit(vm.namespacePrefix + '.loading', -1);
					}, 255);
				} else {
					// @todo
				}
			}).catch(function(){
				// @todo
			});
		}
	
	}
});

Vue.component('ocme-tree', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	template: '<div>' +
		'<ul class="nav nav-tabs fs-12 mb-0" v-if="display_selected_nodes">' +
			'<li :class="{ active: tab == \'browse\', disabled: sn_loading }"><a v-on:click.prevent.stop="displayTab" href="#browse" class="pt-5 pb-5 pl-10 pr-10">' + ocme.trans('text_browse') + '</a></li>' +
			'<li :class="{ active: tab == \'list\' }"><a v-on:click.prevent.stop="displayTab" href="#list" class="pt-5 pb-5 pl-10 pr-10">' + ocme.trans('text_list') + '</a></li>' +
		'</ul>' +
		'<div :class="{ \'tab-content\': display_selected_nodes }">' +
			'<div :class="{ \'tab-pane\': display_selected_nodes, active: display_selected_nodes && tab == \'browse\' }">' +
				'<div :class="{\'ocme-associate-panel\': true, \'ocme-associate-panel-with-selected-nodes\': display_selected_nodes}">' +
					'<div class="ocme-associate-panel-heading">' +
						'<div class="pull-left pt-10 pl-10 ocme-associate-panel-value-count" v-if="!display_selected_nodes">' +
							'<span class="pt-3 d-inline-block"><i class="ocme-fa ocme-fa-tasks"></i> {{ local_value.length }}</span>' +
						'</div>' +
						'<div class="pull-right">' +
							'<button :class="{ \'btn btn-default btn-sm\' : true, \'hidden\': !extend_available }" v-on:click="toggleExpand" type="button" :disabled="busy">' +
								'<i class="fa fa-plus-square-o" v-show="has_something_to_extend && ! loading"></i>' +
								'<i class="fa fa-minus-square-o" v-show="!has_something_to_extend && ! loading"></i>' +
								'<i class="fa fa-spinner fa-spin" v-show="loading"></i>' +
								'<span v-show="has_something_to_extend"> ' + ocme.trans( 'text_expand_all' ) + '</span>' +
								'<span v-show="!has_something_to_extend"> ' + ocme.trans( 'text_collapse_all' ) + '</span>' +
							'</button>' +

							'<button class="btn btn-default btn-sm" v-on:click="checkAll" type="button" v-if="type == \'checkbox\'" :disabled="busy">' +
								'<i class="fa fa-check-square-o"></i> ' + ocme.trans( 'text_check_all' ) +
							'</button>' +

							'<button class="btn btn-default btn-sm" v-on:click="uncheckAll" type="button" v-if="type == \'checkbox\'" :disabled="busy">' +
								'<i class="fa fa-square-o"></i> ' + ocme.trans( 'text_uncheck_all' ) +
							'</button>' +

							'<div class="pull-right ocme-associate-panel-search" v-if="shouldDisplaySearchField()">' +
								'<div class="input-group width-250">' +
									'<input class="form-control" ref="search" type="text" v-on:keyup="keyup" v-on:keydown.enter.prevent="$event.preventDefault()" placeholder="' + ocme.trans( 'text_search' ) + '..." :disabled="busy" />' +
									'<div class="input-group-btn">' +
										'<button type="button" class="btn btn-default btn-lg" v-on:click="reset" v-show="phrase !== \'\'" :disabled="busy">' +
											'<i class="fa fa-times-circle"></i>' +
										'</button>' +
										'<button type="button" class="btn btn-default btn-lg" v-on:click="search" :disabled="busy">' +
											'<i :class="{ fa: true, \'fa-spinner fa-spin\': busy, \'fa-search\': ! busy }"></i>' +
										'</button>' +
									'</div>' +
								'</div>' +
							'</div>' +
						'</div>' +
						'<div class="clearfix"></div>' +
					'</div>' +
					'<div class="ocme-associate-panel-messages">' +
						'<ocme-msg :namespace="namespacePrefix + \'.msg\'"></ocme-msg>' +
					'</div>' +
					'<div class="ocme-associate-panel-content">' +
						'<div :class="{ \'ocme-associate-panel-tree\': true, \'ocme-associate-panel-tree-loading\': loader }">' + 
							ocme.ext('tree.node').render() +
						'</div>' +
					'</div>' +
					'<div v-show="pagination.last_page > 1" class="ocme-associate-panel-pagination">' +
						'<ocme-pagination :show_loading_page="true" :busy="busy" :event="namespacePrefix + \'.pagination\'" :last_page="pagination.last_page" :current_page="pagination.current_page" :custom_class="{ container: \'pagination pagination-sm\' }"></ocme-pagination>' +
					'</div>' +
					//'<input type="hidden" :name="\'_\' + name" value="" />' +
				'</div>' +
			'</div>' +
			'<div v-if="display_selected_nodes" :class="{ \'tab-pane pt-10\': true, active: tab == \'list\' }">' +
				'<div class="pb-10" v-show="sn_loading && ! selected_nodes.length">' + ocme.trans('text_loading_please_wait') + '</div>' +
				'<div class="pb-10" v-show="! sn_loading && ! selected_nodes.length">' + ocme.trans('text_list_is_empty') + '</div>' +
				'<div class="ocme-associate-panel-tree">' +
					'<ul>' +
						'<li class="pt-4 pb-4" v-for="node in selected_nodes">' +
							'<button class="btn btn-xs btn-danger" :disabled="sn_loading" type="button" v-on:click="removeValue(node.value)">' +
								'<i class="fa fa-trash"></i>' +
							'</button>' +
							' <span v-html="node.label"></span>' +
							'<small v-if="node.path.length" v-html="\'<i class=&quot;ocme-fas ocme-fa-level-up-alt&quot; style=&quot;transform:rotate(90deg);margin:2px 7px 0 4px;float:left;&quot;></i> \' + node.path.join(\' <i class=&quot;fa fa-chevron-right&quot;></i> \')" class="d-block text-muted pl-25"></small>' +
						'</li>' +
					'</ul>' +
				'</div>' +
				'<div v-show="selected_nodes.length && sn_pagination.last_page > 1" class="ocme-associate-panel-pagination">' +
					'<ocme-pagination ref="list_pagination" :show_loading_page="true" :busy="sn_loading" :event="namespacePrefix + \'.sn_pagination\'" :last_page="sn_pagination.last_page" :current_page="sn_pagination.current_page" :custom_class="{ container: \'pagination pagination-sm\' }"></ocme-pagination>' +
				'</div>' +
			'</div>' +
		'</div>' +
	'</div>',

	props: {
		
		type: {
			type: String,
			default: 'checkbox'
		},
		
		select_parent_with_children: {
			type: Boolean,
			default: false
		},
		
		default_value: {
			type: Array,
			default: function(){
				return [];
			}
		},
		
		value: {
			type: Array,
			default: function(){
				return [];
			}
		},
		
		display_selected_nodes: {
			type: Boolean,
			default: false
		}
		
	},
	
	data: function(){
		return {
			
			local_default_value: null,
			local_value: [],
			
			expanded_all: null,
			phrase: '',
			
			has_something_to_extend: null,
			extend_available: null,
			
			timeout: null,
			searchTimeout: null,
			
			tree: null,
			
			url: null,
			loading: 0,
			busy: false,
			loader: false,
			tab: 'browse',
			
			nodes: [],
			pagination: {
				last_page: 0,
				current_page: 1,
				total: 0,
				per_page: 100
			},
			
			selected_nodes: [],
			sn_loading: false,
			sn_pagination: {
				last_page: 0,
				current_page: 1,
				total: 0,
				per_page: 15
			}
		};
	},
	
	watch: {
		
		busy: function(v){
			var vm = this;
			
			if( ! v && vm.loading ) {
				vm.busy = true;
			}
		},
		
		loader: function(v){
			var vm = this;
			
			vm.busy = v;
		},
		
		nodes: function(){
			var vm = this;
			
			setTimeout(function(){
				//vm.expanded_all = ! vm.refreshHasSomethingToExtendStatus();
				vm.refreshExtendAvailableStatus();
			}, 10);
		},
		
		local_value: function(v){
			var vm = this;
			
			if( vm.sn_loading ) return;
			
			vm.updateSnPagination(1);
			vm.selected_nodes = [];
		},
		
		tab: function(v){
			var vm = this;
			
			if( v == 'list' && vm.local_value.length && ! vm.selected_nodes.length ) {
				vm.listenerSnPagination(1);
			}
		}
		
	},
	
	mounted: function() {
		var vm = this;
		
		vm.tree = $(vm.$el).find('.ocme-associate-panel-tree');
		
		ocme.eventHub.$on(vm.namespacePrefix + '.loading', vm.listenerLoading);
		ocme.eventHub.$on(vm.namespacePrefix + '.addValue', vm.listenerAddValue);
		ocme.eventHub.$on(vm.namespacePrefix + '.removeValue', vm.listenerRemoveValue);
		ocme.eventHub.$on(vm.namespacePrefix + '.checkIfThereIsSomethingToExtend', vm.listenerCheckIfThereIsSomethingToExtend);
		ocme.eventHub.$on(vm.namespacePrefix + '.scrollTo', vm.listenerScrollTo);
		ocme.eventHub.$on(vm.namespacePrefix + '.pagination', vm.listenerPagination);
		ocme.eventHub.$on(vm.namespacePrefix + '.sn_pagination', vm.listenerSnPagination);
		ocme.eventHub.$on(vm.namespacePrefix + '.resetSelectedValues', vm.listenerResetSelectedValues);
	},
	
	beforeDestroy: function(){
		var vm = this;
		
		ocme.eventHub.$off(vm.namespacePrefix + '.loading', vm.listenerLoading);
		ocme.eventHub.$off(vm.namespacePrefix + '.addValue', vm.listenerAddValue);
		ocme.eventHub.$off(vm.namespacePrefix + '.removeValue', vm.listenerRemoveValue);
		ocme.eventHub.$off(vm.namespacePrefix + '.removeValue', vm.listenerCheckIfThereIsSomethingToExtend);
		ocme.eventHub.$off(vm.namespacePrefix + '.scrollTo', vm.listenerScrollTo);
		ocme.eventHub.$off(vm.namespacePrefix + '.pagination', vm.listenerPagination);
		ocme.eventHub.$off(vm.namespacePrefix + '.sn_pagination', vm.listenerSnPagination);
		ocme.eventHub.$off(vm.namespacePrefix + '.resetSelectedValues', vm.listenerResetSelectedValues);
	},
	
	methods: {
		
		/**
		 * Listeners ///////////////////////////////////////////////////////////
		 */
	
		listenerSetProps: function( props ) {
			var vm = this;
			
			vm._listenerSetProps( props );
		},
		
		listenerSetValue: function( value ){
			var vm = this;
			
			vm._listenerSetValue( _.isArray( value ) ? value : [ value ] );
			
			vm.listenerResetSelectedValues();
		},
		
		listenerResetSelectedValues: function(){
			var vm = this;
			
			//vm.trigger_field_changed_value = false;
			
			ocme.eventHub.$emit(vm.namespacePrefix + '.checked', false);
			
			_.forEach( vm.local_value, function( v ){
				ocme.eventHub.$emit(vm.namespacePrefix + '.checked', true, v);
			});
			
			//setTimeout(function(){
			//	vm.trigger_field_changed_value = true;
			//}, 10);
		},
			
		listenerResetToDefaultValue: function(){
			var vm = this;
			
			vm._listenerResetToDefaultValue();
			
			ocme.eventHub.$emit(vm.namespacePrefix + '.checked', false);
		},
		
		listenerLoading: function( status ){
			this.loading += status;
		},
		
		listenerAddValue: function( value ){
			var vm = this;
			
			if( ! _.includes( vm.local_value, value ) ) {
				vm.local_value.push( value );
			}
		},
		
		listenerRemoveValue: function( value ){
			var vm = this;
			
			vm.local_value = _.filter( vm.local_value, function(v){
				return v != value;
			});
		},
		
		listenerCheckIfThereIsSomethingToExtend: function(){
			var vm = this;
			
			//clearTimeout( vm.timeout );
			
			//vm.timeout = setTimeout(function(){
				vm.refreshHasSomethingToExtendStatus();
			//}, 5);
		},
		
		listenerScrollTo: function( value ){
			var vm = this;
			
			vm.tree.find('[value="' + value + '"]:last').each(function(){
				vm.tree.scrollTo( $(this), {
					offset: -10
				});
			});
		},
		
		listenerPagination: function( page, callback ){
			var vm = this,
				data = {
					namespace: vm.namespace,
					name: vm.name,
					page: page
				};
				
			if( vm.phrase !== '' ) {
				data.phrase = vm.phrase;
				data.with_path = 1;
			} else {
				data.parent_id = 0;
			}
			
			vm.loader = true;
			
			ocme.eventHub.$emit( 'msg:' + vm.namespacePrefix + '.msg', [] );
			
			Vue.http.get( vm.url + '&' + ocme.utils().url.params( data )).then(function( response ){
				vm.loader = false;
				
				if( response.data.status == 'success' ) {
					vm.nodes = response.data.data.nodes;
					vm.pagination = response.data.data.pagination;
					
					setTimeout(function(){
						vm.listenerResetSelectedValues();
					}, 10);
				} else {
					// @todo
				}
				
				if( typeof callback == 'function' ) {
					callback( response );
				}
			});
		},
		
		listenerSnPagination: function( page, callback ){
			var vm = this,
				only_ids = function(){
					var start = ( page - 1 ) * vm.sn_pagination.per_page,
						end = start + vm.sn_pagination.per_page;
					
					return vm.local_value.slice(start, end).join(',');
				},
				data = {
					namespace: vm.namespace,
					name: vm.name,
					page: 1,
					per_page: vm.sn_pagination.per_page,
					with_path: 1,
					only_ids: only_ids()
				};
			
			if( data.only_ids == '' ) {
				page--;
				
				data.only_ids = only_ids();
			}
			
			if( ! vm.local_value.length ) {
				vm.sn_loading = false;
				vm.sn_pagination.current_page = page;
				
				if( typeof callback == 'function' ) {
					callback();
				}
				
				return;
			}

			vm.sn_loading = true;

			Vue.http.get( vm.url + '&' + ocme.utils().url.params( data )).then(function( response ){
				if( response.data.status == 'success' ) {
					vm.selected_nodes = response.data.data.nodes;
				}
				
				if( typeof callback == 'function' ) {
					callback( response );
				}
				
				setTimeout(function(){
					vm.sn_loading = false;
					vm.updateSnPagination( page );
					
					if( page > vm.sn_pagination.last_page ) {
						vm.sn_pagination.current_page = vm.sn_pagination.last_page;
					}
				}, 10);
			});
		},
		
		////////////////////////////////////////////////////////////////////////
		
		updateSnPagination: function( page ){
			var vm = this;
			
			vm.sn_pagination.current_page = page;
			vm.sn_pagination.total = vm.local_value.length;
			vm.sn_pagination.last_page = Math.ceil( vm.local_value.length / vm.sn_pagination.per_page );
		},
		
		removeValue: function( value ){
			var vm = this;
			
			vm.sn_loading = true;
			
			vm.listenerRemoveValue( value );
			
			if( vm.selected_nodes.length && vm.sn_pagination.current_page == 1 && vm.local_value.length <= vm.sn_pagination.per_page ) {
				vm.selected_nodes = _.filter(vm.selected_nodes, function(v){
					return v.value != value;
				});
				
				ocme.eventHub.$emit(vm.namespacePrefix + '.checked', false, value);
				
				setTimeout(function(){
					vm.sn_loading = false;
					vm.updateSnPagination(1);
				}, 10);
			} else {
				vm.$refs.list_pagination.setLoadingPage( vm.sn_pagination.current_page );
				
				vm.listenerSnPagination( vm.sn_pagination.current_page, function(){
					ocme.eventHub.$emit(vm.namespacePrefix + '.checked', false, value);
				});
			}
		},
		
		displayTab: function( e ) {
			var vm = this,
				tab = jQuery(e.currentTarget).attr('href').split('#')[1];
			
			if( vm.sn_loading ) return;

			vm.tab = tab;
		},
		
		keyup: function( e ){
			var vm = this;
			
			//clearTimeout( vm.searchTimeout );
			
			if( e.keyCode == 13 ) {
				vm.search();
				
				return;
			}

			/*vm.searchTimeout = setTimeout(function(){
				vm.search();
			}, 500);*/
		},
		
		reset: function(){
			var vm = this,
				search = $(vm.$refs.search);
			
			vm.phrase = '';
			search.val('');
			
			vm.listenerPagination( 1 );
		},
		
		search: function(){
			var vm = this,
				search = $(vm.$refs.search);
			
			if( vm.phrase !== search.val() ) {
				vm.phrase = search.val();
				
				if( vm.phrase === '' ) {
					return;
				}
			} else {
				return;
			}
			
			vm.listenerPagination( 1 );
		},
		
		shouldDisplaySearchField: function(){
			var vm = this;
			
			if( ! vm.url ) {
				return false;
			}
			
			return true;/*
			
			if( vm.nodes.length > 6 || vm.pagination.current_page > 1 ) {
				return true;
			}
			
			for( var i = 0; i < vm.nodes.length; i++ ) {
				if( vm.nodes[i].num_nodes ) {
					return true;
				}
			}
			
			return false;*/
		},
		
		toggleExpand: function(){
			var vm = this;
			
			ocme.eventHub.$emit( vm.namespacePrefix + '.expand', vm.refreshHasSomethingToExtendStatus() );
			
			vm.expanded_all = ! vm.expanded_all;
		},
		
		checkAll: function(){
			var vm = this;
			
			if( vm.pagination.last_page > 1 ) {
				ocme.eventHub.$emit( 'msg:' + vm.namespacePrefix + '.msg', [
					{ message: ocme.trans( 'text_warning_check_all' ), level: 'info' }
				]);
			}
			
			ocme.eventHub.$emit( vm.namespacePrefix + '.checked', true );
		},
		
		uncheckAll: function( id ){
			var vm = this;
			
			if( vm.pagination.last_page > 1 ) {
				ocme.eventHub.$emit( 'msg:' + vm.namespacePrefix + '.msg', [
					{ message: ocme.trans( 'text_warning_uncheck_all' ), level: 'info' }
				]);
			}
			
			ocme.eventHub.$emit( vm.namespacePrefix + '.checked', false );
		},
		
		refreshHasSomethingToExtendStatus: function(){
			var vm = this;
			
			vm.has_something_to_extend = $(vm.$el).find('.ocme-associate-extend-btn > .fa-folder').length > 0 || $(vm.$el).find('.ocme-associate-extend-btn > .fa-spinner' ).length > 0;
			
			return vm.has_something_to_extend;
		},
		
		refreshExtendAvailableStatus: function(){
			var vm = this;
			
			vm.extend_available = $(vm.$el).find('.ocme-associate-extend-btn:first').length > 0;
			
			return vm.extend_available;
		}
	
	}
});