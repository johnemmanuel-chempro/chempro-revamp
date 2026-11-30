/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-colorpicker', {
	
	mixins: [ ocme.ext('vue.mixins.field'), ocme.ext('vue.mixins.field.listeners') ],
	
	template: 
		'<div :class="{ \'ocme-colorpicker\': true, \'ocme-colorpicker-empty\': proxy == \'\' }">' +
			'<div class="input-group">' +
				'<span v-if="inherit_namespaces.length" class="input-group-addon" v-show="inheritPlaceholder && proxy == \'\'">' +
					'<span class="ocme-colorpicker-inherit"><span class="ocme-colorpicker-inherit-bg" v-bind:style="{ \'background-color\': inheritPlaceholder }"></span></span>' +
				'</span>' +
				'<input v-if="name" :name="name" :value="v" type="hidden" />' +
				'<input type="text" class="form-control" v-model="v" v-on:change="handleProxy(undefined, false)" :placeholder="dynamicPlaceholder" />' +
				'<span class="input-group-addon">' +
					'<i class="fa fa-tint fa-lg" v-show="proxy == \'\'"></i>' +
					'<vue-verte ' +
						'ref="verte" ' +
						'theme="light" ' +
						'picker="square" ' +
						'model="rgb" ' +
						':enableAlpha="true" ' +
						':value="color" ' +
						'menuPosition="left" ' +
						'@open="open" ' +
						'@close="close" ' +
						'@input="input" ' +
						'/>' +
				'</span>' +
			'</div>' +
		'</div>',
	
	props: {
		name: {
			type: String,
			default: ''
		}
	},
	
	data: function(){
		return {
			color: '',
			proxy: '',
			v: ''
		};
	},
	
	computed: {
		
		inheritPlaceholder: function(){
			var vm = this;
			
			if( vm.inherit_namespaces.length ) {
				return vm.inheritValue( vm.name );
			}
			
			return undefined;
		},
		
		dynamicPlaceholder: function(){
			var vm = this;
			
			return vm.inheritPlaceholder||vm.placeholder;
		}
		
	},
		
	mounted: function(){
		var vm = this;
		
		if( vm.value ) {
			vm.local_value = vm.value;
		}

		if( vm.local_value ) {
			vm.color = vm.proxy = vm.v = vm.local_value;
		}
	},
	
	watch: {
		
		local_value: function(val){
			var vm = this;
			
			if( vm.color != val ) {
				vm.color = val;
			}
			
			if( vm.proxy != val ) {
				vm.proxy = val;
			}
		},
		
		value: function(v){
			var vm = this;
		},
		
		proxy: function(val){
			var vm = this;
			
			vm.v = val;
		}
		
	},
	
	methods: {
			
		getValue: function(){
			return this.local_value === '' ? null : this.local_value;
		},
		
		parseRgb: function(rgb){
			var match = rgb.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*,*\s*(\d*(?:\.\d+)*)*\)/i);
			
			if( match ) {
				return {
					r: Number(match[1]),
					g: Number(match[2]),
					b: Number(match[3]),
					a: Number(match[4]||1)
				};
			}
			
			return null;
		},
		
		handleProxy: function(v, muted){
			if( this.preventHandleProxy ) return;
			
			var vm = this,
				value = v||vm.v,
				rgb = vm.parseRgb(value),
				reg_hex = /(^#?[0-9A-F]{6}$)|(^#?[0-9A-F]{3}$)/i;
			
			if( value !== '' ) {
				if( rgb ) {
					if( rgb.a == 1 ) {
						value = vm.rgbToHex(rgb.r, rgb.g, rgb.b);
					}
				} else if( reg_hex.test( value ) ) {
					if( ! /^#/.test( value ) ) {
						value = '#' + value;
					}
				} else if( reg_hex.test( vm.color ) ) {
					value = vm.color;
				} else {
					rgb = vm.parseRgb(vm.color);

					value = rgb && rgb.a == 1 ? vm.rgbToHex(rgb.r, rgb.g, rgb.b) : vm.color;
				}
			}
			
			vm.proxy = value;
			
			if( muted === false ) {
				if( value !== '' ) {
					vm.color = value;
				}
				
				vm.local_value = value;
			}
		},

		rgbToHex: function(r,g,b){
			var vm = this;
			
			function toHex(c) {
				var hex = c.toString(16);
				
				return hex.length == 1 ? '0' + hex : hex;
			}
			
			return '#' + toHex(r) + toHex(g) + toHex(b);
		},
		
		input: function(v){
			var vm = this;
			
			vm.handleProxy(v);
			
			vm.local_value = vm.proxy;
		},
		
		close: function(){
			var vm = this,
				el = $(vm.$el).find('.verte__menu-origin');
			
			el.removeAttr('style');
		},
		
		open: function() {
			var vm = this,
				el = $(vm.$el).find('.verte__menu-origin').css('opacity', 0);
			
			setTimeout(function(){
				var w = el.width(),
					h = el.height(),
					doc_w = $(window).width(),
					doc_h = $(window).height(),
					offset = el.offset(),
					x = offset.left - window.scrollX,
					y = offset.top - window.scrollY,
					top = ( ( y + h ) - doc_h ) + 10,
					left = ( ( x + w ) - doc_w ) + 10;
					
				if( top > 0 ) {
					el.css('top', '-' + ( top + 10 ) + 'px' );
				}
				
				if( left > 0 ) {
					el.css('left', '-' + ( left + 60 ) + 'px' );
				}
				
				el.css('opacity', 1);
			}, 1);
		}
		
	}
	
});