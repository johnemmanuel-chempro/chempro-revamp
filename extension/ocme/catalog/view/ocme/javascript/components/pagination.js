/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-pagination', {
	template: 
		'<ul :class="custom_class.container">' +
			'<li :class="{ disabled: current_page == 1 }"><a href="#" v-on:click.prevent="changePage( current_page - 1 )"><span>&laquo;</span></a></li>' +

			'<li v-show="current_page > 5 && last_page > 10">' +
				'<a href="#" v-on:click.prevent="changePage( 1 )">' +
					'<span v-if="show_loading_page && ( loading_page != 1 || ! isBusy )">1</span>' + 
					'<i v-if="show_loading_page && loading_page == 2 && isBusy" class="fa fa-spinner fa-spin"></i>' +
				'</a>' +
			'</li>' +
			'<li v-show="current_page > 6 && last_page > 10">' +
				'<a href="#" v-on:click.prevent="changePage( 2 )">' +
					'<span v-if="show_loading_page && ( loading_page != 2 || ! isBusy )">2</span>' +
					'<i v-if="show_loading_page && loading_page == 2 && isBusy" class="fa fa-spinner fa-spin"></i>' +
				'</a>' +
			'</li>' +
			'<li v-show="current_page > 5 && last_page > 10" class="disabled">' +
					'<span>...</span>' +
			'</li>' +

			'<li v-for="page in paginagePages" :class="{ active: current_page == page && ! isBusy }">' +
				'<a href="#" v-on:click.prevent="changePage( page )" :class="{ active: current_page == page }">' +
					'<span v-if="show_loading_page && ( loading_page != page || ! isBusy )">{{ page }}</span>' +
					'<i v-if="show_loading_page && loading_page == page && isBusy" class="fa fa-spinner fa-spin"></i>' +
				'</a>' +
			'</li>' +

			'<li v-show="last_page - current_page > 5 && last_page > 10" class="disabled">' +
				'<span>...</span>' +
			'</li>' +
			'<li v-show="last_page - current_page > 6 && last_page > 10">' +
				'<a href="#" v-on:click.prevent="changePage( last_page - 1 )">' +
					'<span v-if="show_loading_page && ( loading_page != last_page - 1 || ! isBusy )">{{ last_page - 1 }}</span>' +
					'<i v-if="show_loading_page && loading_page == 2 && isBusy" class="fa fa-spinner fa-spin"></i>' +
				'</a>' +
			'</li>' +
			'<li v-show="last_page - current_page > 5 && last_page > 10">' +
				'<a href="#" v-on:click.prevent="changePage( last_page )">' +
					'<span v-if="show_loading_page && ( loading_page != last_page || ! isBusy )">{{ last_page }}</span>' +
					'<i v-if="show_loading_page && loading_page == 2 && isBusy" class="fa fa-spinner fa-spin"></i>' +
				'</a>' +
			'</li>' +

			'<li :class="{ disabled: current_page == last_page }"><a href="#" v-on:click.prevent="changePage( current_page + 1 )"><span>&raquo;</span></a></li>' +
		'</ul>',
	
	props: {
		current_page: Number,
		
		last_page: Number,
		
		event: String,
		
		busy: [ String, Boolean ],
		
		show_loading_page: {
			type: Boolean,
			default: false
		},
		
		custom_class: {
			type: Object,
			default: function() {
				return { container: 'pagination' };
			}
		}
	},
	
	data: function(){
		return {
			loading_page: null
		};
	},
	
	watch: {
		
		current_page: function(){
			this.loading_page = null;
		}
		
	},
	
	computed: {
		
		isBusy: function(){
			var vm = this;
			
			return vm.busy || ( vm.loading_page !== null && vm.loading_page != vm.current_page );
		},
		
		paginagePages: function(){
			var vm = this,
				pages = [],
				start, end, diff, i;
			
			start = vm.current_page - 4;
			
			if( start < 1 ) {
				start = 1;
			}
			
			end = vm.current_page + 5;
			
			if( end > vm.last_page + 1 ) {
				end = vm.last_page + 1;
			}
			
			diff = end - start;
			
			if( diff < 10 ) {
				end += 10 - diff;
				
				if( end > vm.last_page + 1 ) {
					end = vm.last_page + 1;
					start -= 10 - diff;
					
					if( start < 1 ) {
						start = 1;
					}
				}
			}
			
			if( vm.current_page > 5 && vm.last_page > 10 && start == 1 ) {
				start++;
			}
			
			if( vm.current_page > 6 && start == 2 ) {
				start++;
			}
			
			if( end == vm.last_page && vm.last_page - vm.current_page > 6 && vm.last_page > 10 ) {
				end--;
			}
			
			if( end == vm.last_page+1 && vm.last_page - vm.current_page > 5 && vm.last_page > 10 ) {
				end--;
			}
			
			for( i = start; i < end; i++ ) {
				pages.push( i );
			}
			
			return pages;
		}
		
	},

	/**
	 * The component's methods
	 */
	methods: {
		
		setLoadingPage: function( page ){
			this.loading_page = page;
		},
		
		changePage: function( page ){
			var vm = this;
			
			if( page < 1 ) {
				page = 1;
			}
			
			if( page > vm.last_page ) {
				page = vm.last_page;
			}
			
			if( vm.current_page != page ) {
			//	vm.current_page = page;
				vm.setLoadingPage( page );
				
				ocme.eventHub.$emit(vm.event, page);
			}
		}
		
	}
});
