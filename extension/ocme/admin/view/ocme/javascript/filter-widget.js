/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-filter-widget', {
	
	template: '<div>' +
		'<ul class="nav nav-tabs">' +
			'<li :class="{ active: tab == \'general\' }">' +
				'<a href="#general" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_general') +
				'</a>' +
			'</li>' +
			'<li :class="{ active: tab == \'button\' }">' +
				'<a href="#button" v-on:click.prevent.stop="displayTab">' +
					ocme.trans('text_button') +
				'</a>' +
			'</li>' +
		'</ul>' +
		'<div class="clearfix"></div>' +
		'<div class="tab-content">' +
			'<div :class="{ \'tab-pane fade in\': true, active: tab == \'general\'}" data-tab="widget.general">' +
				'<div class="panel panel-default">' +
					'<div class="panel-body">' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_status') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-btn-group :namespace="namespace" name="status"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<div class="ocme-form-group-wrapper" v-if="statusResolutions.length" v-show="can_show_status_resolutions">' +
							'<label class="control-label col-lg-2"></label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-slider ' +
									'class="mr-40 mb-40" ' +
									':namespace="namespace" ' +
									'name="status_resolution" ' +
									':adsorb="true" ' +
									':data="statusResolutions" ' +
									':process="false" ' +
									':lazy="true" ' +
									'data-value="value" ' +
									'data-label="label" ' +
								'></ocme-slider> ' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_widget_status_depends_on_resolution_help') + '</div>' +
							'</div>' +
						'</div>' +
						'<hr />' +
						/*'<div class="ocme-form-group-wrapper ocme-form-group-wrapper-soon">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_swipe') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-btn-group :namespace="namespace" name="swipe"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<hr />' +*/
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_position') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-btn-group :namespace="namespace" name="position"></ocme-btn-group>' +
							'</div>' +
						'</div>' +
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_margin_top') + '</label>' +
							'<div class="control-content col-lg-2">' +
								'<div class="input-group">' +
									'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.margin\'" :inherit_namespaces="[\'global.widget.margin\']" name="top" :step="1" />' +
									'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
								'</div>' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' +
				'<div class="panel panel-default">' +
					'<div class="panel-heading">' + ocme.trans('text_backdrop') + '</div>' +
					'<div class="panel-body">' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_status') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-btn-group :namespace="namespace + \'.backdrop\'" name="status"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_devices') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-btn-group :namespace="namespace + \'.backdrop\'" name="devices" type="checkbox"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_clickable') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-btn-group :namespace="namespace + \'.backdrop\'" name="clickable" type="checkbox"></ocme-btn-group>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_backdrop_clickable_help') + '</div>' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_background_color') + '</label>' +
							'<div class="control-content col-lg-3">' +
								'<ocme-colorpicker :namespace="namespace + \'.backdrop\'" name="background_color" :inherit_namespaces="[\'global.widget.backdrop\']" />' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' +
			'</div>' +
			'<div :class="{ \'tab-pane fade in\': true, active: tab == \'button\'}" data-tab="widget.button">' +
				'<div class="panel panel-default">' +
					'<div class="panel-body">' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_position') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="ocme-input-group pr-10">' +
									'<ocme-btn-group :namespace="namespace + \'.button.position\'" name="type"></ocme-btn-group>' +
								'</div>' +
								'<div class="ocme-input-group pr-10" v-show="can_show_position_vertical">' +
									'<div class="input-group-addon"><i class="fa fa-arrows-v"></i></div>' +
									'<ocme-btn-group :namespace="namespace + \'.button.position\'" name="vertical"></ocme-btn-group>' +
								'</div>' +
								'<div class="ocme-input-group" v-show="can_show_position_horizontal">' +
									'<div class="input-group-addon"><i class="fa fa-arrows-h"></i></div>' +
									'<ocme-btn-group :namespace="namespace + \'.button.position\'" name="horizontal"></ocme-btn-group>' +
								'</div>' +
								'<div class="clearfix"></div>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_sticked_button_position_help') + '</div>' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper" v-show="can_show_position_inline">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_container') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<span class="input-group-addon">function() {</span>' +
									'<ocme-textarea textarea_class="form-control" rows="1" :namespace="namespace + \'.button.inline\'" :inherit_namespaces="[\'global.widget.button.inline\']" name="container" />' +
									'<span class="input-group-addon">}</span>' +
								'</div>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_widget_inline_container_help') + '</div>' +
								'<div class="ocme-input-group pr-10 pt-10">' +
									'<div class="input-group-addon">' + ocme.trans('text_position') + '</div>' +
									'<ocme-btn-group :namespace="namespace + \'.button.inline\'" name="position"></ocme-btn-group>' +
								'</div>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_widget_inline_position_help') + '</div>' +
								'<div class="input-group pt-10">' +
									'<div class="input-group-addon">' + ocme.trans('text_custom_css_classes') + '</div>' +
									'<ocme-input input_class="form-control" :namespace="namespace + \'.button.inline\'" name="custom_css_classes" />' +
								'</div>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_widget_custom_css_classes_help') + '</div>' +
							'</div>' +
						'</div>' + 
						'<div class="ocme-form-group-wrapper" v-show="!can_show_position_inline">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_container') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<span class="input-group-addon">function() {</span>' +
									'<ocme-textarea textarea_class="form-control" rows="1" :namespace="namespace + \'.button.default\'" :inherit_namespaces="[\'global.widget.button.default\']" name="container" />' +
									'<span class="input-group-addon">}</span>' +
								'</div>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_widget_container_help') + '</div>' +
								'<div class="ocme-input-group pr-10 pt-10">' +
									'<div class="input-group-addon">' + ocme.trans('text_position') + '</div>' +
									'<ocme-btn-group :namespace="namespace + \'.button.default\'" name="position"></ocme-btn-group>' +
								'</div>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_widget_position_help') + '</div>' +
								'<div class="input-group pt-10">' +
									'<div class="input-group-addon">' + ocme.trans('text_custom_css_classes') + '</div>' +
									'<ocme-input input_class="form-control" :namespace="namespace + \'.button.default\'" name="custom_css_classes" />' +
								'</div>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_widget_custom_css_classes_help') + '</div>' +
							'</div>' +
						'</div>' + 
						'<hr v-show="can_show_position_inline" />' +
						'<div class="ocme-form-group-wrapper" v-show="can_show_position_inline">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_after_creating_btn') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<span class="input-group-addon">function() {</span>' +
									'<ocme-textarea textarea_class="form-control" rows="5" :namespace="namespace + \'.button.inline\'" :inherit_namespaces="[\'global.widget.button.inline\']" name="after_creating_btn" />' +
									'<span class="input-group-addon">}</span>' +
								'</div>' +
								'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_widget_inline_after_creating_btn_help') + '</div>' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_margin_top') + '</label>' +
							'<div class="control-content col-lg-4">' +
								'<div class="input-group">' +
									'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.button.margin\'" :inherit_namespaces="[\'global.widget.button.margin\']" name="top" :step="1" />' +
									'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
								'</div>' +
							'</div>' +
							'<label class="control-label col-lg-2" v-show="can_show_margin_bottom">' + ocme.trans('text_margin_bottom') + '</label>' +
							'<div class="control-content col-lg-4" v-show="can_show_margin_bottom">' +
								'<div class="input-group">' +
									'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.button.margin\'" :inherit_namespaces="[\'global.widget.button.margin\']" name="bottom" :step="1" />' +
									'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
								'</div>' +
							'</div>' +
						'</div>' + 
						'<hr v-show="can_show_margin_left || can_show_margin_right" />' +
						'<div class="ocme-form-group-wrapper" v-show="can_show_margin_left || can_show_margin_right">' +
							'<label class="control-label col-lg-2" v-show="can_show_margin_left">' + ocme.trans('text_margin_left') + '</label>' +
							'<div class="control-content col-lg-4" v-show="can_show_margin_left">' +
								'<div class="input-group">' +
									'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.button.margin\'" :inherit_namespaces="[\'global.widget.button.margin\']" name="left" :step="1" />' +
									'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
								'</div>' +
							'</div>' +
							'<label class="control-label col-lg-2" v-show="can_show_margin_right">' + ocme.trans('text_margin_right') + '</label>' +
							'<div class="control-content col-lg-4" v-show="can_show_margin_right">' +
								'<div class="input-group">' +
									'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.button.margin\'" :inherit_namespaces="[\'global.widget.button.margin\']" name="right" :step="1" />' +
									'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
								'</div>' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' +
				'<div class="panel panel-default">' +
					'<div class="panel-heading">' + ocme.trans('text_open_button') + '</div>' +
					'<div class="panel-body">' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_text_size') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.button.open\'" :inherit_namespaces="[\'global.widget.button.open\']" name="text_size" :step="1" />' +
									'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
								'</div>' +
							'</div>' +
						'</div>' +
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_icon') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-icon :namespace="namespace + \'.button.open\'" status="1" :inherit_namespaces="[\'global.widget.button.open\']" />' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_color') + '</label>' +
							'<div class="control-content col-lg-4">' +
								'<ocme-colorpicker :namespace="namespace + \'.button.open\'" name="text_color" :inherit_namespaces="[\'global.widget.button.open\']" />' +
							'</div>' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_background_color') + '</label>' +
							'<div class="control-content col-lg-4">' +
								'<ocme-colorpicker :namespace="namespace + \'.button.open\'" name="background_color" :inherit_namespaces="[\'global.widget.button.open\']" />' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_button_text') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-multilanguage-text :namespace="namespace + \'.button.open\'" :languages="languages" name="text" :inherit_namespaces="[\'global.widget.button.open\']" placeholder="' + ocme.jsTrans('text_change_guide') + '" />' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' +
				'<div class="panel panel-default">' +
					'<div class="panel-heading">' + ocme.trans('text_close_button') + '</div>' +
					'<div class="panel-body">' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_status') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-btn-group :namespace="namespace + \'.button.close\'" :inherit_namespaces="[\'global.widget.button.close\']" name="status"></ocme-btn-group>' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_text_size') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.button.close\'" :inherit_namespaces="[\'global.widget.button.close\']" name="text_size" :step="1" />' +
									'<span class="input-group-addon">' + ocme.trans('text_px') + '</span>' +
								'</div>' +
							'</div>' +
						'</div>' +
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_icon') + '</label>' +
							'<div class="control-content col-lg-10">' +
								'<ocme-icon :namespace="namespace + \'.button.close\'" status="1" :inherit_namespaces="[\'global.widget.button.close\']" />' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_color') + '</label>' +
							'<div class="control-content col-lg-4">' +
								'<ocme-colorpicker :namespace="namespace + \'.button.close\'" name="text_color" :inherit_namespaces="[\'global.widget.button.close\']" />' +
							'</div>' +
						'</div>' + 
						'<hr />' +
						'<div class="ocme-form-group-wrapper">' +
							'<label class="col-lg-2 control-label"><span>' + ocme.trans('text_button_text') + '</span></label>' +
							'<div class="col-lg-10">' +
								'<ocme-multilanguage-text :namespace="namespace + \'.button.close\'" :languages="languages" name="text" :inherit_namespaces="[\'global.widget.button.close\']" placeholder="' + ocme.jsTrans('text_change_guide') + '" />' +
							'</div>' +
						'</div>' + 
					'</div>' +
				'</div>' +
			'</div>' +
		'</div>' +
	'</div>',

	props: [ 'namespace', 'languages', 'busy', 'config' ],

	data: function(){
		return {
			
			tab: 'general',
			
			can_show_margin_left: false,
			can_show_margin_right: false,
			can_show_margin_bottom: false,
			can_show_position_vertical: false,
			can_show_position_horizontal: false,
			can_show_status_resolutions: false,
			can_show_position_inline: false
			
		};
	},
	
	computed: {
		
		statusResolutions: function(){
			var vm = this,
				resolutions = _.map(vm.config.breakpoints.filter(function(v){
					return v.value != 'default';
				}), function(v){
					return {
						value: v.value,
						label: '< ' + v.value + 'px'
					};
				}),
				inherit;
			
			ocme.eventHub.$emit( 'module.get', 'global.widget.status_resolution', function( v ){
				inherit = v;
			});
			
			resolutions.unshift({
				value: null,
				label: ocme.trans('text_inherit') + ( inherit ? ' (< ' + inherit + 'px)' : '' )
			});
			
			return resolutions;
		}
		
	},
	
	mounted: function(){
		var vm = this;
		
		ocme.eventHub.$on('module.tab', function(v){
			if( _.startsWith(v, 'widget.' ) ) {
				vm.displayTab( v.replace('widget.', '').split('.')[0]||'general', false );
			}
		});
		
		/**
		 * Status
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.status', {
			inherit_namespaces: [ 'global.widget' ],
			allowed_no_value: false,
			value: [ null ],
			options: [
				{
					value: null,
					label: ocme.trans('text_inherit')
				},
				{
					value: 'auto',
					label: ocme.trans('text_auto'),
					active_class: 'btn-success'
				},
				{
					value: 'resolution',
					label: ocme.trans('text_depens_on_resolution'),
					active_class: 'btn-success'
				},
				{
					value: '0',
					label: ocme.trans('text_disabled'),
					active_class: 'btn-danger'
				},
				{
					value: 'always',
					label: ocme.trans('text_always_enabled'),
					active_class: 'btn-success'
				}
			]
		});
		
		/**
		 * Swipe
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.swipe', {
			inherit_namespaces: [ 'global.widget' ],
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.inherit([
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
					value: 'open',
					label: ocme.trans('text_only_to_open')
				},
				{
					value: 'close',
					label: ocme.trans('text_only_to_close')
				}
			])
		});
		
		/**
		 * Position
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.position', {
			inherit_namespaces: [ 'global.widget' ],
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.inherit([
				{
					value: 'auto',
					label: ocme.trans('text_auto')
				},
				{
					value: 'left',
					label: ocme.trans('text_left_side')
				},
				{
					value: 'right',
					label: ocme.trans('text_right_side')
				}
			])
		});
		
		/**
		 * Backdrop status
		 */
		ocme.eventHub.$emit('field:' + vm.namespace + '.backdrop.status', {
			inherit_namespaces: [ 'global.widget.backdrop' ],
			options: ocme.predefopts.inherit([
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
			]),
			value: [ null ]
		});
		
		/**
		 * Backdrop devices
		 */
		ocme.eventHub.$emit('field:' + vm.namespace + '.backdrop.devices', {
			inherit_namespaces: [ 'global.widget.backdrop' ],
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			value_no_value: '',
			options: ocme.predefopts.collapsed( true ),
			value: [ null ]
		});
		
		/**
		 * Backdrop clickable
		 */
		ocme.eventHub.$emit('field:' + vm.namespace + '.backdrop.clickable', {
			inherit_namespaces: [ 'global.widget.backdrop' ],
			inputs: true,
			allowed_no_value: false,
			if_no_value: 'empty',
			options: ocme.predefopts.collapsed( true ),
			value: [ null ],
			text_no_value: ocme.trans('text_disabled'),
			value_no_value: '0'
		});
		
		// BUTTON //////////////////////////////////////////////////////////////
		
		/**
		 * Position
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.button.position.type', {
			inherit_namespaces: [ 'global.widget.button.position' ],
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.inherit([
				{
					value: 'sticked',
					label: ocme.trans('text_sticked')
				},
				{
					value: 'fixed',
					label: ocme.trans('text_fixed')
				},
				{
					value: 'inline',
					label: ocme.trans('text_inline')
				}
			])
		});
		
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.button.inline.position', {
			inherit_namespaces: [ 'global.widget.button.inline' ],
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.inherit([
				{
					value: 'prepend',
					label: ocme.trans('text_at_the_beginning')
				},
				{
					value: 'append',
					label: ocme.trans('text_at_the_end')
				},
				{
					value: 'before',
					label: ocme.trans('text_before')
				},
				{
					value: 'after',
					label: ocme.trans('text_after')
				}
			])
		});
		
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.button.default.position', {
			inherit_namespaces: [ 'global.widget.button.default' ],
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.inherit([
				{
					value: 'prepend',
					label: ocme.trans('text_at_the_beginning')
				},
				{
					value: 'append',
					label: ocme.trans('text_at_the_end')
				},
				{
					value: 'before',
					label: ocme.trans('text_before')
				},
				{
					value: 'after',
					label: ocme.trans('text_after')
				}
			])
		});
		
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.button.position.vertical', {
			inherit_namespaces: [ 'global.widget.button.position' ],
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.inherit([
				{
					value: 'top',
					label: ocme.trans('text_top')
				},
				{
					value: 'bottom',
					label: ocme.trans('text_bottom')
				}
			])
		});
		
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.button.position.horizontal', {
			inherit_namespaces: [ 'global.widget.button.position' ],
			allowed_no_value: false,
			value: [ null ],
			options: ocme.predefopts.inherit([
				{
					value: 'left',
					label: ocme.trans('text_left')
				},
				{
					value: 'center',
					label: ocme.trans('text_center')
				},
				{
					value: 'right',
					label: ocme.trans('text_right')
				}
			])
		});
		
		_.forEach(['open', 'close'], function(v){
			ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.button.' + v + '.icon_position', {
				inherit_namespaces: [ 'global.widget.button.' + v ],
				allowed_no_value: false,
				value: [ null ],
				options: ocme.predefopts.inherit([
					{
						value: 'auto',
						label: ocme.trans('text_auto')
					},
					{
						value: 'left',
						label: ocme.trans('text_left')
					},
					{
						value: 'right',
						label: ocme.trans('text_right')
					}
				])
			});
		});
		
		/**
		 * Close button status
		 */
		ocme.eventHub.$emit('field:' + vm.namespace + '.button.close.status', {
			options: ocme.predefopts.inherit([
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
			]),
			value: [ null ]
		});
		
		_.forEach(['setValue', 'changedValue'], function(event){
			ocme.eventHub.$on( event + ':' + vm.namespace + '.status', vm.checkStatus);
			ocme.eventHub.$on( event + ':' + vm.namespace + '.button.position.type', vm.checkPositionType);
		});
	},

	beforeDestroy: function(){
		var vm = this;
		
		_.forEach(['setValue', 'changedValue'], function(event){
			ocme.eventHub.$off( event + ':' + vm.namespace + '.status', vm.checkStatus);
			ocme.eventHub.$off( event + ':' + vm.namespace + '.button.position.type', vm.checkPositionType);
		});
	},
	
	methods: {
		
		displayTab: function( e, emit ) {
			var vm = this,
				tab = _.isString( e ) ? e : jQuery(e.target).attr('href').split('#')[1];

			setTimeout(function(){
				vm.tab = tab;
			}, 150);
			
			if( emit !== false ) {
				ocme.eventHub.$emit('module.displayTab', 'widget.' + tab);
			}
		},
		
		checkStatus: function(v){
			var vm = this;
			
			vm.can_show_status_resolutions = v == 'resolution';
		},
		
		checkPositionType: function(v){
			var vm = this;
			
			vm.can_show_position_vertical =
			vm.can_show_position_horizontal = v == 'fixed';
		
			vm.can_show_margin_left = _.includes([ 'fixed', 'inline' ], v);
			vm.can_show_margin_right = _.includes([ 'fixed', 'inline' ], v);
			vm.can_show_margin_bottom = _.includes([ 'fixed', 'inline' ], v);
		
			vm.can_show_position_inline = v == 'inline';
		}
		
	}
	
});