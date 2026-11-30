/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-mfp-f-condition-select', {
	
	mixins: [ ocme.ext('vue.mixins.f-condition'), ocme.ext('vue.mixins.f-helper-selectable') ],
	
	props: {
		
		bottomThreshold: {
			type: Number,
			default: 25
		}
		
	},
	
	data: function(){
		var vm = this;
		
		return {
			
			phrase: '',
			
			loading: false,
			
			offset: 0,
			
			complete: null,
			
			popper: null,
			
			queue: []
			
		};
	},
	
	watch: {
	
		items: function(){
			var vm = this;
			
			vm.$nextTick(function(){
				jQuery(vm.$refs.select.getDropdownMenu()).scrollTop( vm.offset );
			});
		},
		
		value: function(v, o){
			var vm = this;
			
			if( vm.popper ) {
				vm.popper.update();
			}
		},
		
		busy: function(v){
			var vm = this;
			
			if( ! v ) {
				vm.applying = [];
				
				if( vm.queue.length ) {
					var refresh;
					
					do {
						if( vm.change( vm.queue.shift(), { refresh: false }) ) {
							refresh = true;
						}
					} while( vm.queue.length );

					if( refresh ) {
						ocme.eventHub.$emit('filter.refresh', vm.module_id);
					}
				}
				
				if( vm.deleting.length ) {
					vm.deleting = [];
				}
			}
		}
			
	},
	
	computed: {
		
		paginated: function(){
			var vm = this;
			
			return vm.items.slice(0, vm.getConfig('setting.max_items'));
		},
		
		hasNextPage: function(){
			var vm = this;
			
			return ! vm.options.complete;
		},
		
		all_items: function(){
			var vm = this,
				items = vm.basic_values.items;
				
			if( vm.options.items.length || ( vm.filtered_values && vm.live_filter.phrase !== '' ) ) {
				items = items.concat(vm.options.items);
			}
				
			if( vm.refreshed_values ) {
				items = items.map(function(value){
					var v = _.find( vm.refreshed_values.items, { id: value.id });
					
					value.total = v ? v.total : 0;
					value.total_with_conditions = v ? v.total_with_conditions : 0;
					
					return value;
				});
			}
			
			return items;
		},
		
		items: function(){
			var vm = this;
			
			return vm.all_items.filter(function( item ){
				if( vm.live_filter.phrase !== '' ) {
					return item.label.toLowerCase().indexOf( vm.live_filter.phrase.toLowerCase() ) > -1;
				}

				return true;
			});
		},
		
		propDeselectFromDropdown: function(){
			var vm = this;
			
			if( vm.getConfig('setting.select.deselect_from_dropdown') == 'default' ) {
				return vm.getConfig('setting.select.multiple') == '1';
			}
			
			return vm.getConfig('setting.select.deselect_from_dropdown') == '1';
		},
		
		propCloseOnSelect: function(){
			var vm = this;
			
			if( vm.getConfig('setting.select.close_on_select') == 'default' ) {
				return vm.getConfig('setting.select.multiple') != '1';
			}
			
			return vm.getConfig('setting.select.close_on_select') == '1';
		},
		
		propMaxHeight: function(){
			var vm = this,
				max_height = vm.getConfig('setting.max_height');
			
			return max_height ? max_height + 'px' : '';
		},

		canDisplayCountBadge: function(){
			var vm = this;

			return _.get(vm.config, 'setting.show_count_badge') == '1' && _.get(vm.config, 'setting.calculate_count') == '1';
		},
			
		extraParams: function(){
			var vm = this;
			
			if( vm.items.length > vm.basic_values.pagination.per_page ) {
				return { limit: vm.items.length };
			}
			
			return null;
		}
	
	},
	
	beforeMount: function(){
		var vm = this;
		
		if( vm.itself && vm.itself.values.length ) {
			vm.value = vm.items.filter(function(item){
				return _.find(vm.itself.values, function(v){
					return v == item.id;
				}) > -1;
			});
		}
	},
	
	mounted: function(){
		var vm = this;
		
		vm.complete = vm.options.complete = vm.data.values.pagination.total <= vm.data.values.pagination.per_page;
		vm.applied = _.map(vm.value, function(v){
			return v.id;
		});
	},
	
	methods: {
		
		input: function(source){
			var vm = this,
				ids = _.isArray(source) ? _.map(source, function(v){
					return v.id;
				}) : ( _.isNull(source) ? [] : [ source.id ] ),
				diff = _.difference(ids, vm.applied);
			
			if( ! diff.length ) {
				diff = _.difference(vm.applied, ids);
				
				if( diff.length ) {
					vm.deleting.push( diff[0] );
				}
			}
			
			if( ! diff.length ) {
				return;
			}
			
			if( vm.busy ) {
				vm.queue.push( ...diff );
				
				return;
			}
			
			vm.change( diff.shift() );
			
			if( diff.length ) {
				vm.queue.push( ...diff );
			}
		},
		
		change: function(id, options){
			var vm = this,
				contains = vm.applied.indexOf( id ) > -1,
				multiple = vm.getConfig('setting.select.multiple') == '1';
			
			vm.applying.push( id );
			
			vm.$emit('change', vm.id, multiple || ! contains ? id : [], _.extend({
				replace: ! multiple,
				refresh: vm.refreshDelay == 0,
				delay: vm.refreshDelay
			}, options||{}));
			
			if( contains ) {
				_.pull(vm.applied, id);
			} else if( ! multiple ) {
				vm.applied = [ id ];
			} else {
				vm.applied.push( id );
			}
			
			return true;
		},

		canDisplayLabel: function(id){
			var vm = this;

			if( 
				! _.has(vm.config, 'setting.display')
					||
				_.contains(_.get(vm.config, 'setting.display'), 'text')
					||
				(
					! vm.canDisplayImage(id)
						&&
					! vm.canDisplayColor(id)
				)
			) {
				return true;
			}

			return false;
		},

		canDisplayImage: function(id){
			var vm = this,
				item;
			
			return _.has(vm.config, 'setting.display') && _.contains(_.get(vm.config, 'setting.display'), 'image') && ( item = _.find(vm.all_items, {id:id}) ) && item.image;
		},

		canDisplayColor: function(id){
			var vm = this,
				item;

			return _.has(vm.config, 'setting.display') && _.contains(_.get(vm.config, 'setting.display'), 'color') && ( item = _.find(vm.all_items, {id:id}) ) && item.color;
		},
		
		onOpen: function() {
			var vm = this,
				root;
			
			setTimeout(function(){
				if( typeof ( root = vm.$refs.select.getDropdownMenu() ) != 'undefined' ) {					
					root.addEventListener('scroll', vm.onScroll, {
						passive: false
					});
				}
				
				if( vm.hasNextPage ) {
					vm.initLoader();
				}
			}, 50);
		},
		
		onClose: function(){
			var vm = this;
			
			//vm.$refs.select.getDropdownMenu().removeEventListener('scroll', vm.onScroll);
		},
		
		selectable: function(option){
			return (option.total_with_conditions !== null ? option.total_with_conditions : option.total) > 0;
		},
		
		reachedEndOfScroll: function() {
			var vm = this,
				offset = vm.getOffset(),
				clientSize = vm.getClientSize(),
				scrollSize = vm.getScrollSize();
			
			return clientSize
				&&
			offset + clientSize + vm.bottomThreshold >= scrollSize;
		},
		
		getOffset: function(){
			var vm = this,
				root = vm.$refs.select.getDropdownMenu();
			
			return root ? Math.ceil( root.scrollTop ) : 0;
		},
		
		getClientSize: function(){
			var vm = this,
				root = vm.$refs.select.getDropdownMenu();
			
			return root ? Math.ceil( root.clientHeight ) : 0;
		},
		
		getScrollSize: function(){
			var vm = this,
				root = vm.$refs.select.getDropdownMenu();
			
			return root ? Math.ceil( root.scrollHeight ) : 0;
		},
		
		onScroll: function(){
			var vm = this,
				offset = vm.getOffset(),
				clientSize = vm.getClientSize(),
				scrollSize = vm.getScrollSize();
			
			vm.offset = offset;
			
			if( offset < 0 || offset + clientSize > scrollSize + 1 || ! scrollSize ) {
				return;
			}
			
			vm.checkIfIsReachedEndOfScroll();
		},
		
		checkIfIsReachedEndOfScroll: ocme.debounce(function(){
			var vm = this;
			
			if( vm.reachedEndOfScroll() ) {
				vm.infiniteHandler();
			}
		}, 100),
		
		resetValues: function(){
			var vm = this;
				
			vm.options.items = [];
			vm.options.pagination = null;
			vm.options.complete = vm.basic_values.pagination.total <= vm.basic_values.pagination.per_page;
			vm.options.loaded = false;
			
			vm.options.pagination = {
				current_page: 1
			};
		},
		
		initLoader: function(){
			var vm = this;
			
			if( vm.options.loaded ) {
				return;
			}
			
			vm.resetValues();
			
			if( vm.options.complete ) {
				return;
			}
			
			if( vm.reachedEndOfScroll() ) {
				vm.infiniteHandler();
			}
		},
		
		infiniteHandler: ocme.debounce(function(){
			var vm = this,
				data = {
					ocmef_page: vm.options.pagination.current_page + 1
				};
				
			if( vm.options.complete || vm.options.loading ) {
				return;
			}
			
			if( ! vm.options.pagination ) {
				vm.options.pagination = {};
			}
			
			if( vm.filtered_values ) {
				data.ocmef_offset = 0;
			} else {
				//data.ocmef_offset = vm.basic_values.items.length;
			}
			
			vm.options.loading = true;
			
			ocme.eventHub.$emit('filter.load', 'values', vm.createRequestData( data ), function( response ){				
				vm.options.loading = false;
				vm.options.loaded = true;
				
				vm.options.items.push(...response.body.data.values.items);				
				vm.options.pagination = response.body.data.values.pagination;
				vm.options.complete = vm.options.pagination.current_page >= vm.options.pagination.last_page;
				
				if( vm.refreshed_values ) {
					vm.refreshed_values.items.push(...response.body.data.values.items);
				}
			
				vm.checkIfIsReachedEndOfScroll();
			});
		}, 50),
		
		applyLiveFilter: function(search, loading){
			var vm = this,
				reload = true;//! vm.complete;
			
			vm.phrase = search;
			
			if( vm.live_filter.phrase != vm.phrase ) {
				if( vm.basic_values.complete ) {
					if( vm.phrase.length > vm.live_filter.phrase.length ) {
						//reload = false;
					}
				}
				
				if( '' === ( vm.live_filter.phrase = vm.phrase ) ) {
					vm.filtered_values = null;
					vm.resetValues();
					vm.checkIfIsReachedEndOfScroll();
					//reload = false;
				}
				
				if( vm.getConfig('setting.display_list_of_items') == 'with_more_button' ) {
					vm.showed_values = false;
				}
				
				if( reload ) {
					vm.loadFilteredValues( loading );
				}
			}
		},
		
		loadFilteredValues: function( loading ) {
			var vm = this;
			
			loading( true );
			
			vm.live_filter.loading = true;
			
			ocme.eventHub.$emit('filter.load', 'values', vm.createRequestData({
				ocmef_offset: 0
			}), function( response ){
				loading( false );
				
				vm.live_filter.loading = false;
				
				vm.filtered_values = response.body.data.values;
				
				vm.resetValues();
				vm.onOpen();
				
				vm.checkIfIsReachedEndOfScroll();
			});
		},
		
		createRequestData: function( params ){
			var vm = this,
				data = vm.createBasicRequestData( params, vm.module_id );
			
			if( vm.phrase !== '' ) {
				data.ocmef_phrase = vm.phrase;
			}
			
			return data;
		},
		
		isSelected: function( id ){
			var vm = this;
			
			if( ! _.isArray( vm.value ) ) {
				return false;
			}
			
			for( var i = 0; i < vm.value.length; i++ ) {
				if( vm.value[i].id == id ) {
					return true;
				}
			}
			
			return false;
		},
		
		isWaiting: function( id ){
			var vm = this;
			
			return _.includes( vm.applying, id ) || _.indexOf(vm.queue, id) > -1;
		},
		
		dropdownShouldOpen: function({ noDrop, open, mutableLoading }){
			var vm = this;
			//return true;
			return noDrop ? false : open && ! mutableLoading;
		},
		
		calculatePosition: function( dropdownList, component, { width } ) {
			var vm = this;
			
			dropdownList.style.width = width;
			
			vm.popper = Popper.createPopper(component.$refs.toggle, dropdownList, {
				placement: 'bottom',
				modifiers: [
					{
						name: 'offset',
						options: {
							offset: [0, 1]
						}
					},
					{
						name: 'toggleClass',
						enabled: true,
						phase: 'write',
						fn: function({ state }) {							
							component.$el.classList.toggle(
								'drop-up',
								state.placement === 'top'
							);
						}
					}
				]
			});
			
			return function(){ vm.popper.destroy(); vm.popper = null; };
		},
		
		reset: function( opts ){
			var vm = this;
			
			vm.value = [];
			vm.applied = [];
			
			vm.$emit('change', vm.id, [], _.extend({
				refresh: false
			}, opts||{}));
		}
	
	}
	
});