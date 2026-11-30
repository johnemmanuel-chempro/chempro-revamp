/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-filter-configuration', {
	
	template: '<div>' +
		'<ul class="nav nav-tabs">' +
			'<li :class="{ active: tab == \'general\' }"><a href="#general" v-on:click.prevent.stop="displayTab">' + ocme.trans('text_general') + '</a></li>' +
			'<li :class="{ active: tab == \'refresh\' }"><a href="#refresh" v-on:click.prevent.stop="displayTab">' + ocme.trans('text_refresh') + '</a></li>' +
			'<li :class="{ active: tab == \'style\' }"><a href="#style" v-on:click.prevent.stop="displayTab">' + ocme.trans('text_style') + '</a></li>' +
			'<li :class="{ active: tab == \'javascript\' }"><a href="#javascript" v-on:click.prevent.stop="displayTab">' + ocme.trans('text_javascript') + '</a></li>' +
			/*'<li :class="{ active: tab == \'other\' }"><a href="#other" v-on:click.prevent.stop="displayTab">' + ocme.trans('text_other') + '</a></li>' +*/
		'</ul>' +
		'<div class="clearfix"></div>' +
		'<div class="tab-content">' +
			'<div :class="{ \'tab-pane fade in\': true, active: tab == \'general\'}" data-tab="configuration.general">' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_header') + ' - ' + ocme.trans('text_icon') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-icon :namespace="namespace" :inherit_namespaces="[\'global.configuration\']"></ocme-icon>' +
						/*'<div class="row">' +
							'<div class="control-content col-lg-5">' +
								'<ocme-iconpicker name="icon" namespace="namespace" :inherit_namespaces="[\'global.configuration\']" />' +
							'</div>' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_icon_size') + '</label>' +
							'<div class="control-content col-lg-5">' +
								'<div class="input-group">' +
									'<ocme-input type="number" input_class="form-control" :namespace="namespace" :inherit_namespaces="[\'global.configuration\']" name="icon_size" :step="1" :min="1" />' +
									'<span class="input-group-addon">px</span>' +
								'</div>' +
							'</div>' +
						'</div>' +*/
					'</div>' +
				'</div>' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_max_conditions') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="width-150">' +
							'<ocme-input type="number" input_class="form-control" :namespace="namespace" :inherit_namespaces="[\'global.configuration\']" name="max_conditions" :step="1" :min="1" />' +
						'</div>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_max_conditions_help') + '</div>' +
					'</div>' +
				'</div>' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_layout_of_conditions') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="layout" type="radio" :namespace="namespace"></ocme-btn-group>' +
											
						'<div v-show="can_show_layout_cols">' +
							'<hr class="mt-10 mb-10" />' +

							'<ocme-sizes ' +
								':config="config" ' +
								'name="layout_cols" ' +
								':namespace="namespace" ' +
								':inherit_namespaces="[\'global.configuration\']" ' +
							'>' +
								'<template v-slot:tab="slotProps">' +
									'<div class="pb-20">' +
										'<ocme-slider ' +
											':namespace="namespace + \'.layout_cols\'" ' +
											':name="slotProps.id" ' +
											':adsorb="true" ' +
											':data="ocme.predefopts.layout_cols( false, slotProps.value != \'default\', true )" ' +
											':process="false" ' +
											':lazy="true" ' +
											'data-label="label" ' +
										'></ocme-slider>' +
									'</div>' +
								'</template>' +
							'</ocme-sizes>' +
						'</div>' +
					'</div>' +
				'</div>' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_load_results_via_ajax') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="load_results_via_ajax" type="radio" :namespace="namespace"></ocme-btn-group>' +
					'</div>' +
				'</div>' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_theme') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="width-250">' +
							'<ocme-select :options="themes" input_class="form-control" :namespace="namespace" :inherit_namespaces="[\'global.configuration\']" name="theme" />' +
						'</div>' +
					'</div>' +
				'</div>' +
			'</div>' +
			'<div :class="{ \'tab-pane fade in\': true, active: tab == \'refresh\'}" data-tab="configuration.refresh">' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_refresh_mode') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="mode" type="radio" :namespace="namespace + \'.refresh\'"></ocme-btn-group>' +
											
						'<div v-show="can_show_refresh_delay">' +
							'<hr class="mt-10 mb-10" />' +
							
							'<div class="pull-left pr-10 pt-8">' + ocme.trans('text_refresh_delay') + ':</div>' +
							'<div class="pull-left">' +
								'<div class="width-250">' +
									'<div class="input-group">' +
										'<ocme-input type="number" input_class="form-control" :namespace="namespace + \'.refresh\'" :inherit_namespaces="[\'global.configuration.refresh\']" name="delay" :step="1" />' +
										'<span class="input-group-addon">' + ocme.trans('text_milliseconds' ) + '</span>' +
									'</div>' +
								'</div>' +
							'</div>' +
							'<div class="clearfix"></div>' +
						'</div>' +
						
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_refresh_results_help') + '</div>' +
					'</div>' +
				'</div>' +
			'</div>' +
			'<div :class="{ \'tab-pane fade in\': true, active: tab == \'style\'}" data-tab="configuration.style">' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_custom_css_styles') + ':</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-textarea textarea_class="form-control" rows="15" :namespace="namespace + \'.css\'" :inherit_namespaces="[\'global.configuration.css\']" name="custom_styles" />' +
					'</div>' +
				'</div>' +
			'</div>' +
			'<div :class="{ \'tab-pane fade in\': true, active: tab == \'javascript\'}" data-tab="configuration.javascript">' +
				'<div class="ocme-bd-callout ocme-bd-callout-danger">' + ocme.trans('text_please_be_careful') + '</div>' +
				'<div class="form-group">' +
					'<label class="col-lg-12">' + ocme.trans('text_javascript_before_mount') + ':</label>' +
					'<div class="control-content col-lg-12">' +
						'<div class="input-group">' +
							'<span class="input-group-addon">function() {</span>' +
							'<ocme-textarea textarea_class="form-control" rows="10" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="before_mount" />' +
							'<span class="input-group-addon">}</span>' +
						'</div>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_javascript_before_mount_help') + '</div>' +
					'</div>' +
				'</div>' +
				'<div class="form-group">' +
					'<label class="col-lg-12">' + ocme.trans('text_javascript_mounted') + ':</label>' +
					'<div class="control-content col-lg-12">' +
						'<div class="input-group">' +
							'<span class="input-group-addon">function() {</span>' +
							'<ocme-textarea textarea_class="form-control" rows="10" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="mounted" />' +
							'<span class="input-group-addon">}</span>' +
						'</div>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_javascript_mounted_help') + '</div>' +
					'</div>' +
				'</div>' +
				'<div class="form-group">' +
					'<label class="col-lg-12">' + ocme.trans('text_javascript_before_render') + ':</label>' +
					'<div class="control-content col-lg-12">' +
						'<div class="input-group">' +
							'<span class="input-group-addon">function() {</span>' +
							'<ocme-textarea textarea_class="form-control" rows="10" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="before_render" />' +
							'<span class="input-group-addon">}</span>' +
						'</div>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_javascript_before_render_help') + '</div>' +
					'</div>' +
				'</div>' +
				'<div class="form-group">' +
					'<label class="col-lg-12">' + ocme.trans('text_javascript_after_render') + ':</label>' +
					'<div class="control-content col-lg-12">' +
						'<div class="input-group">' +
							'<span class="input-group-addon">function() {</span>' +
							'<ocme-textarea textarea_class="form-control" rows="10" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="after_render" />' +
							'<span class="input-group-addon">}</span>' +
						'</div>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_javascript_after_render_help') + '</div>' +
					'</div>' +
				'</div>' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_content_selectors') + ':</label>' +
					'<div class="control-content col-lg-10">' +
						'<div class="form-group">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_main_selector') + ':</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<span class="input-group-addon">jQuery(</span>' +
									'<ocme-input type="text" input_class="form-control" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="main_selector" />' +
									'<span class="input-group-addon">).first()</span>' +
								'</div>' +
							'</div>' +
						'</div>' +
						'<div class="form-group">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_header_selector') + ':</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<span class="input-group-addon">jQuery(</span>' +
									'<ocme-input type="text" input_class="form-control" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="header_selector" />' +
									'<span class="input-group-addon">).first()</span>' +
								'</div>' +
							'</div>' +
						'</div>' +
						'<div class="form-group">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_pagination_selector') + ':</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<span class="input-group-addon">jQuery(</span>' +
									'<ocme-input type="text" input_class="form-control" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="pagination_selector" />' +
									'<span class="input-group-addon">).first()</span>' +
								'</div>' +
							'</div>' +
						'</div>' +
						'<div class="form-group">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_first_product_selector') + ':</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<span class="input-group-addon">jQuery(</span>' +
									'<ocme-input type="text" input_class="form-control" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="first_product_selector" />' +
									'<span class="input-group-addon">)</span>' +
								'</div>' +
							'</div>' +
						'</div>' +
						'<div class="form-group">' +
							'<label class="control-label col-lg-2">' + ocme.trans('text_breadcrumb_selector') + ':</label>' +
							'<div class="control-content col-lg-10">' +
								'<div class="input-group">' +
									'<span class="input-group-addon">jQuery(</span>' +
									'<ocme-input type="text" input_class="form-control" :namespace="namespace + \'.javascript\'" :inherit_namespaces="[\'global.configuration.javascript\']" name="breadcrumb_selector" />' +
									'<span class="input-group-addon">)</span>' +
								'</div>' +
							'</div>' +
						'</div>' +
					'</div>' +
				'</div>' +
			'</div>' +
			/*'<div :class="{ \'tab-pane fade in\': true, active: tab == \'other\'}" data-tab="configuration.other">' +
				'<div class="form-group">' +
					'<label class="control-label col-lg-2">' + ocme.trans('text_only_available') + '</label>' +
					'<div class="control-content col-lg-10">' +
						'<ocme-btn-group name="only_available" type="radio" :namespace="namespace + \'.other\'"></ocme-btn-group>' +
						'<div class="ocme-bd-callout ocme-bd-callout-info">' + ocme.trans('text_only_available_help') + '</div>' +
					'</div>' +
				'</div>' +
			'</div>' +*/
		'</div>' +
	'</div>',

	props: [ 'namespace', 'config', 'languages', 'busy' ],

	data: function(){
		return {
			
			tab: 'general',
			
			can_show_layout_cols: false,
			
			can_show_refresh_delay: false
			
		};
	},
	
	computed: {
			
		ocme: function(){
			return ocme;
		},
		
		themes: function(){
			var vm = this,
				themes = [{
					label: ocme.trans('text_inherit'),
					value: null
				}];
			
			_.forEach(vm.config.themes||[], function(theme){
				themes.push({
					label: theme,
					value: theme
				});
			});
			
			return themes;
		}
		
	},
	
	mounted: function(){
		var vm = this;
		
		ocme.eventHub.$on('module.tab', function(v){
			if( _.startsWith(v, 'configuration.' ) ) {
				vm.displayTab( v.replace('configuration.', '').split('.')[0]||'general', false );
			}
		});
		
		/**
		 * General
		 */
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.layout', {
			inherit_namespaces: ['global.configuration'],
			value: [ null ],
			options: ocme.predefopts.layout_of_conditions( true )
		});
		
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.load_results_via_ajax', {
			inherit_namespaces: ['global.configuration'],
			value: [ null ],
			options: ocme.predefopts.yes_no( true )
		});
		
		/**
		 * Refresh
		 */		
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.refresh.mode', {
			inherit_namespaces: ['global.configuration.refresh'],
			value: [ null ],
			options: ocme.predefopts.refresh_results( true )
		});
		
		/**
		 * Other
		 */		
		ocme.eventHub.$emit('registerField', 'field:' + vm.namespace + '.other.only_available', {
			inherit_namespaces: ['global.configuration.other'],
			value: [ null ],
			options: ocme.predefopts.yes_no( true )
		});
		
		_.forEach(['setValue', 'changedValue'], function(event){
			ocme.eventHub.$on( event + ':' + vm.namespace + '.layout', vm.checkLayout );
			ocme.eventHub.$on( event + ':' + vm.namespace + '.refresh.mode', vm.checkRefreshMode );
		});
	},

	beforeDestroy: function(){
		var vm = this;
		
		_.forEach(['setValue', 'changedValue'], function(event){
			ocme.eventHub.$off( event + ':' + vm.namespace + '.layout', vm.checkLayout );
			ocme.eventHub.$off( event + ':' + vm.namespace + '.refresh.results', vm.checkRefreshResults );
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
				ocme.eventHub.$emit('module.displayTab', 'configuration.' + tab);
			}
		},
		
		checkLayout: function(v){
			var vm = this;
			
			vm.can_show_layout_cols = v == 'grid';
		},
		
		checkRefreshMode: function(v){
			var vm = this;
			
			vm.can_show_refresh_delay = v == 'with_delay';
		}
		
	}
	
});