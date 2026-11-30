/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-mfp-f-condition-range', {
	
	mixins: [ ocme.ext('vue.mixins.f-condition') ],
	
	data: function(){
		var vm = this,
			data = JSON.parse( ocme.b64.decode( vm.b64data ) ),
			min = parseFloat( _.get(data, 'range.min') ),
			max = parseFloat( _.get(data, 'range.max') );
		
		return {
			input_min: '',
			input_max: '',
			
			min: min,
			max: max,
			
			rmin: min,
			rmax: max,
			
			vmin: null,
			vmax: null,
			
			smin: min,
			smax: max,
			
			value: [ min+'', max+'' ],
			
			isDragging: false,
			
			duration: 0.5,
			
			resetting: false
		};
	},
	
	computed: {
						
		firstValue: function(){
			var vm = this;
			
			if( vm.disabled ) {
				return null;
			}
			
			if( vm.smin == vm.rmin && vm.smax == vm.rmax ) {
				return null;
			}
			
			return ( vm.getConfig('data.symbol_left') || '' ) + vm.inputHumanValue( vm.smin ) + ' - ' + vm.inputHumanValue( vm.smax ) + ( vm.getConfig('data.symbol_right') || '' );
		},
		
		resetValues: function() {
			return null;
		},
		
		vrange(){
			var vm = this,
				values = [];
			
			if( vm.min == vm.max ) {
				values.push({ id: 's', name: vm.min });
				values.push({ id: 'e', name: vm.max });
			} else {
				return null;
			}
				
			return values;
		},
		
		/*values: function(){
			var vm = this,
				values = [];
			
			if( vm.min == vm.max ) {
				values.push({ id: 's', name: vm.min });
				values.push({ id: 'e', name: vm.max });
			} else {
				return null;
			}
				
			return values;
		},*/
		
		range_min: function(){
			var vm = this;
			
			if( vm.min == vm.max || vm.min === null ) {
				return 0;
			}
			
			return vm.min;
		},
		
		range_max: function(){
			var vm = this;
			
			if( vm.min == vm.max || vm.max === null ) {
				return 1;
			}
			
			return vm.max;
		},
		
		placeholder_vmin: function(){
			var vm = this;
			
			if( vm.min === null ) {
				return '-';
			}
			
			return '';
		},
		
		placeholder_vmax: function(){
			var vm = this;
			
			if( vm.max === null ) {
				return '-';
			}
			
			return '';
		},
		
		marks: function(){
			var vm = this,
				format = function( num ) {
					var units = ['k', 'M', 'G', 'T', 'P', 'E', 'Z', 'Y'],
						decimal;

					for( var i = units.length - 1; i >= 0; i-- ) {
						decimal = Math.pow(1000, i + 1);

						if( num <= -decimal || num >= decimal ) {
							return + (num / decimal).toFixed(1) + units[i];
						}
					}

					return num+'';
				};
			
			if( vm.getConfig('setting.slider.marks') != '1' ) {
				return {};
			}
			
			if( vm.vrange ) {
				return {
					's' : vm.min === null ? '-' : format( vm.min ),
					'e' : vm.max === null ? '-' : format( vm.max )
				};
			}
			
			var marks = {},
				diff = ( vm.max - vm.min ) / ( vm.getConfig('setting.slider.marks_count') - 1 );
			
			marks[vm.min+''] = format( vm.min );
			
			for( var i = vm.min; i < vm.max; i+= diff ) {
				marks[Math.ceil( i )+''] = format( Math.ceil( i ) );
			}

			marks[vm.max+''] = format( vm.max );
			
			return marks;
		},
		
		step: function(){
			var vm = this;
			
			switch( vm.getConfig('values_type') ) {
				case 'date' : return 60 * 60 * 24;
				case 'datetime' :
				case 'time' : return 60;
			}
			
			switch( vm.getConfig('setting.values_rounding') ) {
				case '1d' : return 0.1;
				case '2d' : return 0.01;
				case '3d' : return 0.001;
				case '4d' : return 0.0001;
			}
			
			return 1;
		},
		
		precision: function(){
			var vm = this;
			
			switch( vm.getConfig('setting.values_rounding') ) {
				case '1d' : return 1;
				case '2d' : return 2;
				case '3d' : return 3;
				case '4d' : return 4;
			}
			
			return 0;
		},
		
		disabled: function(){
			var vm = this;
			
			return vm.min === null || vm.max === null;
		}
		
	},
	
	watch: {

		busy: function( v ){
			var vm = this;
			
			if( ! v ) {
				if( vm.deleting.length > 0 ) {
					vm.values = [];
				} else if( ! _.isEqual( vm.applying, [ vm.min, vm.max ] ) ) {
					vm.values = vm.applying;
				}

				if( vm.applying.length > 0 ) {
					vm.applying = [];
				}

				if( vm.deleting.length > 0 ) {
					vm.deleting = [];
				}
			}
		},
		
		vmin: function( v, o ){
			var vm = this;
			
		//	vm.value = [ parseFloat( vm.vmin ), parseFloat( vm.vmax ) ];
		},
		
		vmax: function( v, o ){
			var vm = this;
		
		//	vm.value = [ parseFloat( vm.vmin ), parseFloat( vm.vmax ) ];
		},
		
		input_min: function( v, o ){
			var vm = this;
			
			if( vm.vrange ) {
				var tmp = _.find(vm.vrange, {name: v});
				
				vm.vmin = tmp ? tmp.id : o;
			} else {
				v = parseFloat( vm.inputValue( v ) );
			
				if( v < vm.min ) {
					vm.vmin = vm.min;
				} else if( v > vm.max ) {
					vm.vmin = vm.max;
				} else {
					vm.vmin = v;
				}
			}
		},
		
		input_max: function( v, o ){
			var vm = this;
			
			if( vm.vrange ) {
				var tmp = _.findLast(vm.vrange, {name:v});
				
				vm.vmax = tmp ? tmp.id : o;
			} else {
				v = parseFloat( vm.inputValue( v ) );
				
				if( v > vm.max ) {
					vm.vmax = vm.max;
				} else if( v < vm.min ) {
					vm.vmax = vm.min;
				} else {
					vm.vmax = v;
				}
			}
		}
		
	},
	
	beforeMount: function(){
		var vm = this,
			vmin = vm.getData('range.min'),
			vmax = vm.getData('range.max');
			
		if( vm.itself ) {
			vmin = parseFloat( vm.inputValue( vm.itself.values[0] ) );
			vmax = parseFloat( vm.inputValue( vm.itself.values[1] ) );
			
			vm.smin = vmin;
			vm.smax = vmax;
		}
		
		vm.input_min = vm.inputHumanValue( vmin );
		vm.input_max = vm.inputHumanValue( vmax );
		
		/*vm.updateData({
			range: {
				min: vm.getData('range.min'),
				max: vm.getData('range.max')
			}
		}, true);*/
		vm.value = [ vmin, vmax ];
	},

	mounted(){
		var vm = this;
		
		vm.updateData({
			range: {
				min: vm.getData('range.min'),
				max: vm.getData('range.max')
			}
		}, true);
	},
	
	methods: {
		
		inputValue: function( value ){
			var vm = this;
			
			if( _.includes( [ 'date', 'time', 'datetime' ], vm.getConfig('values_type') ) ) {
				return moment(value).format('X');
			}
			
			return value;
		},
		
		inputHumanValue: function( value ){
			var vm = this;
			
			switch( vm.getConfig('values_type') ) {
				case 'date' : return moment.unix( value ).format('YYYY-MM-DD');
				case 'time' : return moment.unix( value ).format('HH:mm');
				case 'datetime' : return moment.unix( value ).format('YYYY-MM-DD HH:mm');
			}
			
			return parseFloat( value ).toFixed( vm.precision );
		},
		
		setValue: function( value ){
			var vm = this;
			
			vm.value = value;
		},
		
		updateData: function( data, init ){
			var vm = this,
				value = vm.value,
				vmin, vmax;
			
			if( typeof data == 'undefined' ) {
				vm.min = null;
				vm.max = null;
			} else {
				vm.min = _.get(data, 'range.min'),
				vm.max = _.get(data, 'range.max');
			}
		
			if( ! vm.isActiveFilter() ) {
				vmin = vm.min;
				vmax = vm.max;
				
				if( vm.min !== null && vmin < vm.smin ) {
					//vmin = vm.smin;
				}
				
				if( vm.max !== null && vmax > vm.smax ) {
					//vmax = vm.smax;
				}
			} else {
				vmin = vm.smin;
				vmax = vm.smax;
				
				if( vmin < vm.min ) {
					vmin = vm.min;
				} else if( vmin > vm.max ) {
					vmin = vm.max;
				}
				
				if( vmax > vm.max ) {
					vmax = vm.max;
				} else if( vmax < vm.min ) {
					vmax = vm.min;
				}
			}
		
			if( vm.vrange ) {
				if( vm.disabled ) {
					vm.input_min = null;
					vm.input_max = null;
					
					value = [ 's', 'e' ];
				} else {
					vm.input_min = vm.inputHumanValue( vm.min );
					vm.input_max = vm.inputHumanValue( vm.max );
					
					if( vm.itself && typeof vm.itself.values[2] != 'undefined' ) {
						value = [ vm.itself.values[2], vm.itself.values[2] ];
					} else if( ! _.contains( [ 's', 'e' ], value[0] ) ) {
						var tmp_min = _.find(vm.vrange, { name: value[0] }),
							tmp_max = _.findLast(vm.vrange, { name: value[1] });
						
						if( tmp_min && tmp_max ) {
							value = [ tmp_min.id, tmp_max.id ];
						} else {
							value = [ 's', 'e' ];
						}
					}
				}
				
				if( init ) {
					vm.value = value;
				} else {
					vm.$nextTick(function(){
						vm.value = value;
					});
				}
			} else {
				vm.updateInputs( vmin, vmax );
				
				if( init ) {
					vm.value = [ vmin, vmax ];
				} else {
					vm.$nextTick(function(){
						vm.value = [ vmin, vmax ];
					});
				}
			}
		},
		
		updateInputs: function( vmin, vmax ){
			var vm = this;
			
			if( vm.vrange ) {
				vmin = _.find(vm.vrange, {id:vmin}).name;
				vmax = _.findLast(vm.vrange, {id:vmax}).name;
			}
			
			vm.input_min = vm.inputHumanValue( vmin );
			vm.input_max = vm.inputHumanValue( vmax );
		},
		
		dragging: function( v ){
			var vm = this;
			
			vm.vmin = v[0];
			vm.vmax = v[1];
			
			vm.updateInputs( vm.vmin, vm.vmax );
		},
		
		change: function( v ){
			var vm = this;
			
			vm.vmin = v[0];
			vm.vmax = v[1];			
			
			vm.updateInputs( vm.vmin, vm.vmax );
			vm.update();
		},
		
		update: ocme.debounce(function( opts ){
			var vm = this,
				value = [],
				vmin, vmax;
			
			if( vm.isDragging || ( vm.smin == vm.vmin && vm.smax == vm.vmax && vm.smin != vm.smax ) ) return;
			
			if( vm.vrange ) {
				vmin = _.find(vm.vrange, {id:vm.vmin}).name;
				vmax = _.findLast(vm.vrange, {id:vm.vmax}).name;
			} else {
				vmin = vm.vmin;
				vmax = vm.vmax;
			}
			
			vm.smin = parseFloat( vmin );
			vm.smax = parseFloat( vmax );
			
			vm.updateEachSameCondition();
			
			if( vm.min != vmin || vm.max != vmax ) {
				value = [ vm.inputHumanValue( vmin ), vm.inputHumanValue( vmax ) ];
			}
			
			if( vm.vrange && vm.value[0] == vm.value[1] ) {
				value = [ vm.inputHumanValue( vmin ), vm.inputHumanValue( vmax ), vm.value[0] ];
			}

			if( value[0] == vm.min && value[1] == vm.max ) {
				if( vm.values.length > 0 ) {
					vm.deleting = vm.values;
				}
			} else if( ! _.isEqual(vm.values, value) ) {
				vm.applying = value;
			} else if( vm.applying.length > 0 ) {
				vm.applying = [];
			}
			
			vm.$emit('change', vm.id, value, opts);
		}, 100),
		
		updateEachSameCondition: function(){
			var vm = this;
			
			vm.eachSameCondition(function(condition){
				condition.min = vm.min;
				condition.max = vm.max;
				condition.smin = vm.smin;
				condition.smax = vm.smax;
				condition.vmin = parseFloat( vm.vmin ).toFixed( condition.precision );
				condition.vmax = parseFloat( vm.vmax ).toFixed( condition.precision );
				
				condition.$nextTick(function(){
					condition.value = [ parseFloat( vm.vmin ), parseFloat( vm.vmax ) ];
				});
			});
		},
		
		checkValue: function( type ){
			var vm = this,
				value = vm['v'+type];
			
			if( value === '' ) {
				vm['v'+type] = vm[type];
			}
			
			vm.update();
		},
		
		tooltipFormatter: function( v ){
			var vm = this,
				value = _.find(vm.vrange, {id:v});
			
			return vm.inputHumanValue( value ? value.name : v );
		},
		
		dragStart: function(){
			var vm = this;
			
			vm.lockClosing = true;
			vm.isDragging = true;
		},
		
		dragEnd: function(){
			var vm = this;
			
			vm.lockClosing = false;
			vm.isDragging = false;
			
			vm.update();
		},
		
		softReset: function(){
			var vm = this,
				value = [ vm.min, vm.max ];
			
			vm.smin = vm.vmin = vm.min;
			vm.smax = vm.vmax = vm.max;
			
			if( vm.vrange ) {
				value = [ 's', 'e' ];
			}
			
			vm.$nextTick(function(){
				vm.value = value;
			});

			vm.deleting = vm.values;
			
			vm.updateEachSameCondition();
			
			vm.$emit('change', vm.id, [], {
				refresh: false
			});
		},
		
		reset: function( opts ){
			var vm = this;

			if( vm.min !== null && vm.max !== null && !Number.isNaN(vm.rmin) && !Number.isNaN(vm.rmax) ) {
				vm.min = vm.smin = vm.vmin = vm.rmin;
				vm.max = vm.smax = vm.vmax = vm.rmax;
				
				vm.$nextTick(function(){
					vm.value = [ vm.rmin, vm.rmax ];
				});
			}

			vm.deleting = vm.values;
			
			vm.updateEachSameCondition();
			
			vm.$emit('change', vm.id, [], _.extend({
				refresh: false
			}, opts||{}));
		}
	
	}
	
});