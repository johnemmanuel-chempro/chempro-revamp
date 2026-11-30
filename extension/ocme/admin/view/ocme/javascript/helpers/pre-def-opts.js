/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

ocmeFramework.registerHelper('predefopts', function($, self){
	var public = {},
		protected = {};
	
	// protected functions /////////////////////////////////////////////////////
	
	protected.inherit = function( opts, inherit ){
		if( ! inherit ) {
			return opts;
		}
		
		opts.splice( inherit === true ? 0 : inherit, 0, {
			value: null,
			label: ocme.trans('text_inherit'),
			single: true
		});
		
		return opts;
	};
	
	// public functions ////////////////////////////////////////////////////////
	
	public.inherit = function( opts ){
		return protected.inherit( opts, true );
	};
	
	public.layout_cols = function( inherit, with_default, with_one ){
		var cols = [
			{ value: 'slack', label: ocme.trans('text_slack') },
			{ value: '2', label: '2' },
			{ value: '3', label: '3' },
			{ value: '4', label: '4' },
			{ value: '5', label: '5' },
			{ value: '6', label: '6' }
		];
		
		if( with_one ) {
			cols.unshift({ value: '1', label: '1' });
		}
		
		if( with_default !== false && typeof with_default != 'undefined' ) {
			cols.splice( with_default === true ? 0 : with_default, 0, {
				value: 'default',
				label: ocme.trans('text_default')
			});
		}
		
		return protected.inherit(cols, inherit);
	};
	
	public.collapsed = function( inherit ){
		return protected.inherit([
			{
				value: 'desktop',
				label: ocme.trans('text_desktop'),
				right_icon: 'ocme-fa ocme-fa-desktop'
			},
			{
				value: 'phone',
				label: ocme.trans('text_phone'),
				right_icon: 'ocme-fa ocme-fa-mobile-alt'
			},
			{
				value: 'tablet',
				label: ocme.trans('text_tablet'),
				right_icon: 'ocme-fa ocme-fa-tablet-alt'
			}
		], inherit);
	};
	
	public.yes_no = function( inherit ){
		return protected.inherit([
			{
				value: '1',
				label: ocme.trans('text_yes')
			},
			{
				value: '0',
				label: ocme.trans('text_no')
			}
		], inherit);
	};
	
	public.enabled_disabled = function( inherit ){
		return protected.inherit([
			{
				value: '1',
				label: ocme.trans('text_enabled'),
				active_class: 'btn-success'
			},
			{
				value: '0',
				label: ocme.trans('text_disabled'),
				active_class: 'btn-danger'
			}
		], inherit);
	};
	
	public.status = function( only_for_admin, inherit ){
		var opts = [
			{
				value: '1',
				label: ocme.trans('text_enabled'),
				active_class: 'btn-success'
			},
			{
				value: '0',
				label: ocme.trans('text_disabled'),
				active_class: 'btn-danger'
			},
			{
				value: 'customers',
				label: ocme.trans('text_only_customers')
			},
			{
				value: 'guests',
				label: ocme.trans('text_only_guests')
			}
		];
		
		if( only_for_admin ) {
			opts = _.concat( opts, {
				value: 'admin',
				label: ocme.trans('text_only_admin')
			});
		}
		
		return protected.inherit(opts, inherit);
	};
	
	public.display = function( inherit ){
		return protected.inherit([
			{
				value: 'image',
				label: ocme.trans('text_image')
			},
			{
				value: 'color',
				label: ocme.trans('text_color')
			},
			{
				value: 'text',
				label: ocme.trans('text_text')
			}
		], inherit);
	};
	
	public.display_list_of_items = function( inherit ){
		return protected.inherit([
			{
				value: 'with_scroll',
				label: ocme.trans('text_with_scroll')
			},
			{
				value: 'with_more_button',
				label: ocme.trans('text_with_more_button')
			}
		], inherit);
	};
	
	public.mode = function( inherit ){
		return protected.inherit([
			{
				value: 'standard',
				label: ocme.trans('text_standard')
			},
			{
				value: 'dropdown',
				label: ocme.trans('text_dropdown')
			}
		], inherit);
	};
	
	public.layout = function( inherit ){
		return protected.inherit([
			{
				value: 'list',
				label: ocme.trans('text_list')
			},
			{
				value: 'grid',
				label: ocme.trans('text_grid')
			},
			{
				value: 'free',
				label: ocme.trans('text_free')
			}
		], inherit);
	};
	
	public.layout_of_conditions = function( inherit ){
		return protected.inherit([
			{
				value: 'list',
				label: ocme.trans('text_list')
			},
			{
				value: 'grid',
				label: ocme.trans('text_grid')
			}
		], inherit);
	};
	
	public.refresh_results = function( inherit ){
		return protected.inherit([
			{
				value: 'immediately',
				label: ocme.trans('text_immediately')
			},
			{
				value: 'with_delay',
				label: ocme.trans('text_with_delay')
			}
		], inherit);
	};
	
	public.values_rounding = function( inherit ){
		return protected.inherit([
			{
				value: 'integer',
				label: ocme.trans('text_integer')
			},
			{
				value: '1d',
				label: '1 ' + ocme.trans('text_decimal')
			},
			{
				value: '2d',
				label: '2 ' + ocme.trans('text_decimals')
			},
			{
				value: '3d',
				label: '3 ' + ocme.trans('text_decimals')
			},
			{
				value: '4d',
				label: '4 ' + ocme.trans('text_decimals')
			},
			{
				value: 'max',
				label: ocme.trans('text_max')
			}
		], inherit);
	};
	
	public.values_type = function( inherit ){
		return protected.inherit([
			{
				value: 'string',
				label: ocme.trans('text_string')
			},
			{
				value: 'numeric',
				label: ocme.trans('text_numeric')
			}
		], inherit);
	};
	
	public.values_sort_order = function( inherit ){
		return protected.inherit([
			{
				value: 'label',
				label: ocme.trans('text_label')
			},
			{
				value: 'default',
				label: ocme.trans('text_default')
			},
			{
				value: 'number_of_products',
				label: ocme.trans('text_number_of_products')
			}
		], inherit);
	};
	
	public.sort_order_type = function( inherit ){
		return protected.inherit([
			{
				value: 'asc',
				label: ocme.trans('text_asc')
			},
			{
				value: 'desc',
				label: ocme.trans('text_desc')
			}
		], inherit);
	};
	
	public.values_sort_order_type = function( inherit ){
		return public.sort_order_type( inherit );
	};
	
	public.condition_between_values = function( inherit ){
		return protected.inherit([
			{
				value: 'OR',
				label: ocme.trans('text_condition_or')
			},
			{
				value: 'AND',
				label: ocme.trans('text_condition_and')
			}
		], inherit);
	};
	
	public.devices = function( inherit ){
		return protected.inherit([
			{
				value: 'desktop',
				label: ocme.trans('text_desktop'),
				right_icon: 'ocme-fa ocme-fa-desktop'
			},
			{
				value: 'phone',
				label: ocme.trans('text_phone'),
				right_icon: 'ocme-fa ocme-fa-mobile-alt'
			},
			{
				value: 'tablet',
				label: ocme.trans('text_tablet'),
				right_icon: 'ocme-fa ocme-fa-tablet-alt'
			}
		], inherit);
	};
	
	return public;
});

ocme.predefopts = ocmeFramework.helper('predefopts');