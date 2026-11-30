/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-mfp-f-condition-list-item', {
	
	mixins: [ ocme.ext('vue.mixins.f-helper-labelable') ],
	
	template: 
		'<button class="ocme-mfp-f-value-body" type="button" v-on:click="click(source)">' +
			'<span v-if="config.setting.hide_input != 1" class="ocme-mfp-f-value-input"></span>' +

			'<span v-if="canDisplayImage" class="ocme-mfp-f-value-image"><img :src="source.image" :alt="source.label" :width="source.image_width" :height="source.image_height" /></span>' +

			'<span v-if="canDisplayColor" class="ocme-mfp-f-value-color" :style="\'background-color:\' + source.color + \'; width:\' + source.color_width + \'px; height:\' + source.color_height + \'px;\'"></span>' +

			'<span v-if="canDisplayLabel" class="ocme-mfp-f-value-label" v-html="source.label"></span>' +

			'<span v-if="canDisplayCountBadge" class="ocme-mfp-f-value-append">' +
				'<span v-if="config.setting.hide_input == 1 && isActiveFilterValue( source )" class="ocme-mfp-f-value-remove-btn"><i class="ocme-fa ocme-fa-times"></i></span>' +
				'<span v-else class="ocme-mfp-f-value-count" v-html="( source.total_with_conditions !== null ? source.total_with_conditions : source.total )"></span>' +
			'</span>' +
		'</button>',
	
	props: [ 'source', 'config', 'click', 'isActiveFilterValue', 'isWaiting', 'busy' ]
	
});

Vue.component('ocme-mfp-f-value-input', {
	
	template: '<span v-on:click.stop="$parent.toggleSelectAll()" :class="{ \'ocme-mfp-f-value-input\': true, \'ocme-mfp-f-value-active\': $parent.selected_all, \'ocme-mfp-f-value-waiting\': $parent.selecting_all && ( $parent.applying.length || $parent.queue.length || $parent.deleting.length ) }"></span>'
	
});

Vue.component('ocme-mfp-f-condition-list', {
	
	mixins: [ ocme.ext('vue.mixins.f-condition'), ocme.ext('vue.mixins.f-helper-selectable') ],
	
	data: function(){
		var vm = this;
		
		return {
			
			itemComponent: Vue.component('ocme-mfp-f-condition-list-item'),
			
			scrollable: null,
			
			showed_values: null,
			
			phrase: '',
			
			complete: null,
				
			queue: [],
			
			selected_all: false,
			selecting_all: false
			
		};
	},
	
	computed: {
		
		labelBtnToggleShowValues: function(){
			var vm = this;
			
			if( vm.showed_values ) {
				return ocme.trans('text_show_less') + ' <i class="ocme-fa ocme-fa-angle-up"></i>';
			}
			
			return ocme.trans('text_show_more') + ' <i class="ocme-fa ocme-fa-angle-down"></i>';
		},
		
		all_items: function(){
			var vm = this,
				items = vm.basic_values.items;
				
			if( vm.showed_values || ( vm.filtered_values && vm.live_filter.phrase !== '' ) ) {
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
			var vm = this,
				items = vm.all_items;
			
			return items.filter(function( item ){
				if( vm.live_filter.phrase !== '' ) {
					return item.label.toLowerCase().indexOf( vm.live_filter.phrase.toLowerCase() ) > -1;
				}
				
				if( 
					vm.getConfig('setting.calculate_count') == '1' 
						&& 
					vm.getConfig('setting.hide_inactive_values') == '1' 
						&& 
					! vm.isActiveFilterValue( item ) 
				) {
					return ( item.total_with_conditions !== null ? item.total_with_conditions : item.total ) > 0;
				}

				return true;
			});
		},
		
		btnIconSearch: function(){
			var vm = this,
				cls = [];
			
			if( vm.live_filter.loading ) {
				cls.push( 'ocme-mfp-f-spinner' );
			} else if( vm.live_filter.phrase !== '' ) {
				cls.push( 'ocme-fa ocme-fa-times' );
			} else {
				cls.push( 'ocme-fa ocme-fa-filter' );
			}
			
			return '<i class="' + cls.join(' ') + '"></i>';
		},
			
		extraParams: function(){
			var vm = this,
				data = {};
			
			if( vm.items.length > vm.basic_values.pagination.per_page ) {
				data.limit = vm.items.length;
			}
			
			if( vm.live_filter.phrase != '' ) {
				data.phrase = vm.live_filter.phrase;
			}
			
			return _.size( data ) > 0 ? data : null;
		}
	
	},
	
	watch: {
		
		showed_values: function(v){
			var vm = this;
			
			if( v ) {
				vm.initLoader();
			}
		},
		
		applying: function(v){
			var vm = this;
			
			vm.eachSameCondition(function(condition){
				condition.applying = v;
			});
		},
		
		queue: function(v){
			var vm = this;
			
			vm.eachSameCondition(function(condition){
				condition.queue = v;
			});
		},
		
		busy: function(v){
			var vm = this;
			
			if( ! v ) {
				vm.applying = [];
				vm.selecting_all = false;
				
				if( vm.queue.length ) {
					var refresh;
					
					do {
						if( vm.click( vm.queue.shift(), { refresh: false }) ) {
							refresh = true;
						}
					} while( vm.queue.length );

					if( refresh ) {
						vm.$emit('refresh');
					}
				}
				
				if( vm.deleting.length ) {
					vm.deleting = [];
				}
			}
		},
		
		all_items: function(v,o){
			var vm = this,
				selected_all;
				
			if( vm.itself ) {
				selected_all = vm.itself.values.length == vm.all_items.length;

				if( vm.selected_all != selected_all ) {
					vm.selecting_all = true;
					vm.selected_all = selected_all;
				}
			}
		}
		
	},
	
	mounted: function(){
		var vm = this;
		
		vm.complete = vm.options.complete = vm.data.values.pagination.total <= vm.data.values.pagination.per_page;
			
		if( vm.getConfig('setting.display_list_of_items') == 'with_scroll' ) {
			vm.showed_values = true;
		}
		
		//vm.checkScrollableStatus();
	},
	
	methods: {
		
		toggleSelectAll: function(){
			var vm = this;
			
			vm.selected_all = ! vm.selected_all;
			
			_.each(vm.items, function(item){
				if( ( vm.selected_all && ! vm.isActiveFilterValue(item) && vm.canBeActiveFilterValue(item) ) || ( ! vm.selected_all && vm.isActiveFilterValue(item) ) ) {
					vm.click(item, {
						replace: false,
						refresh: false
					});
					
					vm.applying.push(item.id);
				}
			});
			
			if( vm.applying.length ) {
				if( _.get(vm.module_config, 'refresh.mode') == 'immediately' ) {
					vm.$emit('refresh');
				}
				
				vm.selecting_all = true;
			}
		},
		
		click: function( source, options ){
			var vm = this;
			
			if( ! vm.canBeActiveFilterValue( source ) && ! vm.isActiveFilterValue( source ) ) {
				return false;
			}
			
			if( vm.busy ) {
				vm.queue.push( source );
				
				return false;
			}
			
			vm.$emit('change', vm.id, vm.getConfig('type') == 'radio' && vm.isActiveFilterValue( source ) ? [] : source.id, _.extend({
				replace: vm.getConfig('type') == 'radio',
				refresh: vm.refreshDelay == 0,
				delay: vm.refreshDelay
			}, options||{}));

			vm.applying.push( source.id );
			
			return true;
		},
		
		wrapValueCssClasses: function(index){
			var vm = this,
				value = vm.items[index],
				classes = [];
			
			if( _.get(vm.config, 'setting.hide_input') != '1' ) {
				classes.push('ocme-mfp-f-value-with-input');
			} else {
				classes.push('ocme-mfp-f-value-without-input');
			}
			
			if( _.has(vm.config, 'setting.display') && _.contains(_.get(vm.config, 'setting.display'), 'image') && value.image ) {
				classes.push('ocme-mfp-f-value-with-image');
			}
			
			if( _.has(vm.config, 'setting.display') && _.contains(_.get(vm.config, 'setting.display'), 'color') && value.color ) {
				classes.push('ocme-mfp-f-value-with-color');
			}
			
			if( 
				! _.has(vm.config, 'setting.display')
					||
				_.contains(_.get(vm.config, 'setting.display'), 'text')
					||
				(
					! _.contains(classes, 'ocme-mfp-f-value-with-image')
						&&
					! _.contains(classes, 'ocme-mfp-f-value-with-color')
				)
			) {
				classes.push('ocme-mfp-f-value-with-label');
			}
			
			if( _.get(vm.config, 'setting.show_count_badge') == '1' && _.get(vm.config, 'setting.calculate_count') == '1' ) {
				classes.push('ocme-mfp-f-value-with-count-badge');
			} else {
				classes.push('ocme-mfp-f-value-without-count-badge');
			}
			
			if( vm.isActiveFilterValue( value ) ) {
				classes.push('ocme-mfp-f-value-active');
			} else if( ! vm.canBeActiveFilterValue( value ) ) {
				classes.push('ocme-mfp-f-value-disabled');
			}
			
			if( vm.isWaiting( value.id ) ) {
				classes.push('ocme-mfp-f-value-waiting' + ( vm.busy ? '-busy' : '' ));
			}
			
			return classes.join(' ');
		},
		
		isWaiting: function( id ){
			var vm = this;
			
			return _.includes( vm.applying, id ) || _.find(vm.queue, { id: id }) || _.find(vm.deleting, { id: id });
		},
		
		showMoreButton: function(){
			var vm = this;
			
			if( vm.getConfig('setting.display_list_of_items') != 'with_more_button' ) {
				return false;
			}
			
			if( vm.complete ) {
				return false;
			}
			
			if( vm.live_filter.phrase !== '' || vm.live_filter.loading ) {
				return false;
			}
			
			return true;
		},
		
		showLoader: function(){
			var vm = this,
				complete = vm.basic_values.soft_complete;
			
			if( vm.options.loaded ) {
				complete = vm.options.complete;
			}
			
			if( vm.live_filter.loading || vm.options.loading ) {
				return true;
			}
			
			return ! complete && ( vm.showed_values || vm.live_filter.phrase !== '' );
		},
		
		/*checkScrollableStatus: function(){
			var vm = this,
				cls = 'ocme-mfp-f-scrollable-y';
			
			if( ! vm.opened || ! vm.$refs.scrollable.$el.offsetHeight ) return;
			
			jQuery(vm.$refs.scrollable.$el).addClass( cls );
			
			if( false == ( vm.scrollable = vm.$refs.scrollable.$el.scrollHeight > vm.$refs.scrollable.$el.clientHeight ) ) {
				jQuery(vm.$refs.scrollable.$el).removeClass( cls );
			}
		},*/
		
		clearLiveFilter: function(){
			var vm = this;
			
			vm.phrase = '';
			
			vm.applyLiveFilter();
		},
		
		applyLiveFilter: function(e){
			var vm = this,
				reload = true;//! vm.complete;
			
			if( vm.live_filter.phrase != vm.phrase ) {
				if( vm.basic_values.complete ) {
					if( vm.phrase.length > vm.live_filter.phrase.length && vm.phrase.indexOf( vm.live_filter.phrase ) === 0 ) {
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
					vm.loadFilteredValues();
				}
			}
		},
		
		lazyApplyLiveFilter: function(e){
			var vm = this;
			
			if( e.keyCode == 13 ) {
				vm.applyLiveFilter();
			} else {
				clearTimeout( vm.live_filter.lazy );
				
				vm.live_filter.lazy = setTimeout(function(){
					vm.applyLiveFilter();
				}, vm.complete || ( vm.basic_values.complete && vm.live_filter.phrase == '' && vm.phrase.length > vm.live_filter.phrase.length && vm.phrase.indexOf( vm.live_filter.phrase ) === 0 ) ? 0 : 250);
			}
		},
		
		loadFilteredValues: function(){
			var vm = this;
			
			vm.live_filter.loading = true;
			
			ocme.eventHub.$emit('filter.load', 'values', vm.createRequestData({
				ocmef_offset: 0
			}), function( response ){
				vm.live_filter.loading = false;
				
				vm.filtered_values = response.body.data.values;
				
				vm.resetValues();
				vm.checkIfIsReachedEndOfScroll();
			});
		},
		
		checkIfIsReachedEndOfScroll: function(){
			var vm = this;
			
			if( vm.reachedEndOfScroll() ) {
				vm.infiniteHandler();
			}
		},
		
		resetValues: function(){
			var vm = this;
				
			vm.options.items = [];
			vm.options.pagination = null;
			vm.options.complete = vm.basic_values.pagination.total <= vm.basic_values.pagination.per_page;
			vm.options.loaded = false;
			
			vm.options.pagination = {
				current_page: vm.getConfig('setting.display_list_of_items') == 'with_scroll' || vm.live_filter.phrase !== '' ? 1 : 0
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
			
			if( vm.getConfig('setting.display_list_of_items') == 'with_more_button' || vm.reachedEndOfScroll() ) {
				vm.infiniteHandler();
				vm.$nextTick(function(){
					vm.$refs.scrollable.scrollToBottom();
				});
			}
		},
		
		reachedEndOfScroll: function() {
			var vm = this;
			
			return vm.$refs.scrollable.getClientSize()
				&&
			vm.$refs.scrollable.getOffset() + vm.$refs.scrollable.getClientSize() + vm.$refs.scrollable.bottomThreshold >= vm.$refs.scrollable.getScrollSize();
		},
		
		createRequestData: function( params ){
			var vm = this,
				data = vm.createBasicRequestData( params, vm.module_id );
			
			if( vm.live_filter.phrase !== '' ) {
				data.ocmef_phrase = vm.live_filter.phrase;
			}
			
			if( vm.current_filters ) {
				data.ocmef_current = vm.current_filters;
			}
			
			return data;
		},
		
		infiniteHandler: function(){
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
			} else if( vm.getConfig('setting.display_list_of_items') == 'with_more_button' ) {
				data.ocmef_offset = vm.basic_values.items.length;
			}

			if( vm.$filter.filtersToUrl() ) {
				data.ocmef_current = vm.$filter.filtersToUrl();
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
				
				/*if( vm.getConfig('setting.display_list_of_items') == 'with_more_button' ) {
					vm.checkScrollableStatus();
				}*/
			});
		},
		
		toggleValue: function(){
			var vm = this;
		},
		
		toggleShowValues: function(){
			var vm = this;
			
			if( vm.getConfig('setting.display_list_of_items') != 'with_more_button' ) {
				return;
			}
			
			vm.showed_values = ! vm.showed_values;
		},
		
		reset: function( opts ){
			var vm = this;
			
			_.each(vm.values, function(v){
				vm.deleting.push(v);
			});
			
			/*if( vm.itself ) {
				vm.deleting = _.filter(vm.items, function(v){
					return _.find(vm.itself.values, function(vv){
						return vv == v.id;
					});
				});
			}*/

			vm.$emit('change', vm.id, [], _.extend({
				refresh: false
			}, opts||{}));
		}
	
	}
	
});