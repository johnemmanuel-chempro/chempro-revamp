var elf;
function c_elf(data) {
	this.debug = true;
	this.selector = '#elfinder'; // elfinder element
	this.elfinder = null; // elfinder obj
	this.version = data.version ? data.version : '';
	this.oc = data.oc ? data.oc : '';
	this.token_name = '';
	this.user_token = '';
	this.settings_url = '';
	this.modal = 0;
	this.iframe = 0;
	this.multiple = '';
	this.resizeTimeout = null;
	this.flag_after_init = false;
	this.thumb_image = '';
	this.target_image = '';
	this.target_ckeditor = '';
	this.CKEditorFuncNum = '';
	this.cke = null;
	this.button_cancel = 'Cancel';
	this.button_save = 'Save';
	this.text_confirm_clear_cache = 'Clear cache?';
	this.settings = {};
	this.baseUrl = '../extension/clicker_elfinder/admin/view/js/elfinder/';
	this.elfinder_src = '../extension/clicker_elfinder/admin/view/js/elfinder/js/elfinder.min.js?v=' + encodeURI(this.version);
	this.elfinder_css = '../extension/clicker_elfinder/admin/view/js/elfinder/css/elfinder.min.css?v=' + encodeURI(this.version);
	this.elfinder_theme = '../extension/clicker_elfinder/admin/view/js/elfinder/css/theme.css?v=' + encodeURI(this.version);
	this.alt_jquery_src = '//code.jquery.com/jquery-3.7.1.min.js';
	this.alt_jqueryui_src = '//code.jquery.com/ui/1.13.2/jquery-ui.min.js';
	this.alt_jqueryui_css = '//code.jquery.com/ui/1.13.2/themes/base/jquery-ui.min.css';
	this.alt_bootstrap_src = 'view/javascript/bootstrap/js/bootstrap.bundle.min.js';
	this.alt_bootstrap_css = 'view/stylesheet/bootstrap.css';
	this.alt_opencart_css = 'view/stylesheet/stylesheet.css';
	this.alt_fontawesome_css = 'view/stylesheet/fonts/fontawesome/css/all.css';

	/*this.el_options = {
		'navbar': {
			minWidth : 1500,
			maxWidth : 5000,
			autoHideUA: ['Mobile'],
		}
	};*/

	if (data) {
		for (var prop in data) {
			if (typeof data[prop] == 'object' && typeof this[prop] == 'object') {
				this[prop] = {...this[prop], ...data[prop]};
				// this[prop] = $.extend(true, {}, this[prop], data[prop]);
			} else {
				this[prop] = data[prop];
			}
		}
	}

	this.construct();
}

c_elf.prototype.initIFrame=function(el_options){
	var elf = this;

	parent.$('.elfinder-wr').addClass('fog');

	parent.$('#modal-image').on('hide.bs.modal', function () {
		setTimeout(function() {
			parent.$('#modal-image').remove();
		}, 200);
	});

	el_options['getFileCallback'] = function(file) {
		let callback_error = '';

		if (elf.multiple && typeof parent[elf.multiple] == 'function') {
			parent[elf.multiple](file);

			if (parseInt(elf.settings.select_autoclose)) {
				parent.$('#modal-image').modal('hide');

				setTimeout(function() {
					this.element.elfinder('destroy');
					parent.$('#modal-image').remove();
				}, 300);
			}

			return;
		}

		var emulate_fm = false; // emulate standard file manager events
		var journal2_fm = false; // journal template

		if (elf.CKEditorFuncNum === '') {
			var a_events = parent.$._data(parent.document.querySelector('#modal-image'), "events");

			if (typeof a_events != 'undefined' && a_events.click) {
				for (var idx in a_events.click) {
					if (a_events.click[idx].selector == 'a.thumbnail') {
						emulate_fm = true;
						break;
					}
				}
			}

			/*if (elf.target_image && String(elf.target_image).indexOf('#') === 0) { // remove # symbol
				 elf.target_image = String(elf.target_image).replace('#', '');
			}
			if (elf.thumb_image && String(elf.thumb_image).indexOf('#') === 0) { // remove # symbol
				 elf.thumb_image = String(elf.thumb_image).replace('#', '');
			}*/

			if (elf.target_image != '') {
				if (parent.$(elf.target_image).parent().hasClass('ng-isolate-scope')) {
					emulate_fm = false;
					journal2_fm = true;
				}
			}
		}

		// fix backslash in Windows
		file.path = String(file.path).split("\\").join('/');

		if (file.path && (String(file.path).substring(0, 6) == 'image\\' || String(file.path).substring(0, 6) == 'image/')) {
			// Fix root for image folder if default is not image/catalog
			file.path = String(file.path).substring(6);
		}

		if (parseInt(elf.settings.relative_url)) {
			var file_url = new URL(file.url);
			var file_url = file_url.pathname + '' + file_url.search;
		} else {
			var file_url = file.url;
		}

		if (emulate_fm) {
			console.log('emulate_fm');

			if (file.url == file.baseUrl) {
				console.log('Please wait several seconds! file.url is not filled yet!');
				return;
			}
			parent.$('#modal-image #fm_emulator a.thumbnail:first').attr('href', file_url);
			parent.$('#modal-image #fm_emulator a.thumbnail:first img').attr('src', file.tmb);
			parent.$('#modal-image #fm_emulator a.thumbnail:first').parent().find('input').attr('value', file.path);
			parent.$('#modal-image #fm_emulator a.thumbnail:first').click();


		} else if (journal2_fm) {
			console.log('journal2_fm');

			parent.$(elf.target_image).val(file.path);
			parent.angular.element(elf.target_image).scope().image = file.path;
			parent.$('#modal-image #fm_emulator a.thumbnail:first').click();


		} else if (elf.CKEditorFuncNum !== '' && window.opener) {
			console.log('ckeditor_fm');

			if (file.url == file.baseUrl) {
				console.log('Please wait several seconds! file.url is not filled yet!');
				return;
			}

			window.opener.CKEDITOR.tools.callFunction(elf.CKEditorFuncNum, file_url);

			self.close();


		} else if (elf.cke && String(elf.cke).includes(':') && parent.CKEDITOR) {
			console.log('ckeditor_cke');

			var cke_target = elf.cke.split(':'); //link,txtUrl
			parent.CKEDITOR.dialog.getCurrent().setValueOf(cke_target[0], cke_target[1], file.path);


		} else if (elf.target_ckeditor !== '' && parent.CKEDITOR) {
			// OC4.0 CKEditor instance
			console.log('ckeditor_ckeditor: ' + elf.target_ckeditor);

			if (typeof parent.CKEDITOR.instances[elf.target_ckeditor] != 'undefined') {
				parent.CKEDITOR.instances[elf.target_ckeditor].insertHtml('<img src="' + file_url + '" alt="" title=""/>');
			}


		} else if (parent.CKEDITOR && parent.CKEDITOR.dialog.getCurrent()) { // ANOTHER CKEDITOR METHOD
			console.log('ckeditor enhanced');
			var urlelement = "";
			var obj_target = 'info';
			if (parent.CKEDITOR.dialog.getCurrent()) {
				dialog = parent.CKEDITOR.dialog.getCurrent();
				link = file_url;
				if (dialog.getContentElement('info', 'txtUrl')) {
					urlelement = 'txtUrl';
					obj_target = 'info';
				};
				if (dialog.getContentElement('info', 'src')) {
					urlelement = 'src';
					obj_target = 'info';
				};
				if (dialog.getContentElement('info', 'url')) {
					urlelement = 'url';
					obj_target = 'info';
				};
				if (dialog.getContentElement('slideshowinfoid', 'txturlid')) {
					urlelement = 'txturlid';
					obj_target = 'slideshowinfoid';
				};

				dialog.setValueOf(obj_target, urlelement, link);
			};


		} else if (elf.target_image != '') {
			console.log('target');

			if (elf.thumb_image) {
				// parent.$(elf.thumb_image).attr('src', file.tmb);
				// parent.$(elf.thumb_image).css('width', parent.$(elf.thumb_image).width() + 'px').css('height', parent.$(elf.thumb_image).height() + 'px');
				parent.$(elf.thumb_image).css('width', '100%');
				parent.$(elf.thumb_image).attr('src', file.url);
			}

			// parent.$(elf.target_image).val(file.path);

			if (parent.$(elf.target_image).length) {
				parent.$(elf.target_image).val(file.path).change();
			} else {
				callback_error = 'Target input not found "' + elf.target_image + '"!';

				alert(callback_error);
			}
		} else {
			callback_error = 'Elfinder cannot find target. Contact your seller for support: info@clicker.com.ua!';

			alert(callback_error);
		}

		if (!callback_error) {
			parent.$('#modal-image').modal('hide');

			setTimeout(function() {
				this.element.elfinder('destroy');
				parent.$('#modal-image').remove();
			}, 300);
		}
	};

	return el_options;
}

c_elf.prototype.initModal=function(el_options){
	return el_options;
}














c_elf.prototype.init=function(e){var t=this;if(this.selector||console.log("elfinder selector property is empty"),"undefined"==typeof elFinder)throw i="elFinder.js not loaded!",alert(i),Error(i);this.iframe&&(e=this.initIFrame(e)),(e=this.modal?this.initModal(e):e).baseUrl=this.baseUrl,this.element=$(this.selector);var i,s=this.element.data("connector-url");if(!s&&this.iframe)throw i="Please set connector url for elFinder!",alert(i),Error(i);if(e.url=s,this.el_options)for(var n in this.el_options)e[n]=this.el_options[n];var r=t.settings&&t.settings.custom_json?JSON.parse(t.settings.custom_json):null;if(r)for(var n in r)"object"==typeof r[n]&&"object"==typeof e[n]?e[n]=$.extend(!0,{},e[n],r[n]):e[n]=r[n];this.element.elfinder(e),this.elfinder=this.element.elfinder("instance"),this.iframe&&(parent.window.elf=this),this.autoResize(),setTimeout(function(){t.autoResize()},400)},c_elf.prototype.afterInit=function(e){var t=this;this.element.elfinder&&!this.flag_after_init&&(this.flag_after_init=!0,setTimeout(function(){t.element.elfinder&&($("#elfinder").mouseover(),parseInt(t.settings.search_autofocus)&&$("#elfinder .elfinder-toolbar .elfinder-button-search input:first").focus(),parent.$(".elfinder-wr").removeClass("fog"))},100),t)&&getURLVar("cke")&&(t.cke=decodeURIComponent(getURLVar("cke")))},c_elf.prototype.construct=function(e){var t,r=this;!window.jQuery&&this.alt_jquery_src?((t=document.createElement("script")).src=this.alt_jquery_src,t.onload=function(){r.construct()},document.head.appendChild(t)):($('script[src*="bootstrap."]').length||((t=document.createElement("link")).rel="stylesheet",t.type="text/css",t.href=this.alt_bootstrap_css,t.id="alt_bootstrap_css",document.head.appendChild(t),(t=document.createElement("link")).rel="stylesheet",t.type="text/css",t.href=this.alt_opencart_css,t.id="alt_opencart_css",document.head.appendChild(t),(t=document.createElement("link")).rel="stylesheet",t.type="text/css",t.href=this.alt_fontawesome_css,t.id="alt_fontawesome_css",document.head.appendChild(t),(t=document.createElement("script")).src=this.alt_bootstrap_src,t.id="alt_bootstrap_src",document.head.appendChild(t)),window.jQuery&&!window.jQuery.ui&&this.alt_jqueryui_src?((t=document.createElement("script")).src=this.alt_jqueryui_src,t.onload=function(){r.construct()},document.head.appendChild(t),!$("#el_jqueryui_css").length&&this.alt_jqueryui_css&&((t=document.createElement("link")).rel="stylesheet",t.type="text/css",t.href=this.alt_jqueryui_css,t.id="el_jqueryui_css",document.head.appendChild(t))):"undefined"==typeof elFinder&&!$("#el_script").length&&this.elfinder_src?((t=document.createElement("script")).src=this.elfinder_src,t.id="el_script",t.onload=function(){r.construct()},document.head.appendChild(t),!$("#el_css").length&&this.elfinder_css&&((t=document.createElement("link")).rel="stylesheet",t.type="text/css",t.href=this.elfinder_css,t.id="el_css",document.head.appendChild(t)),!$("#el_theme").length&&this.elfinder_theme&&((t=document.createElement("link")).rel="stylesheet",t.type="text/css",t.href=this.elfinder_theme,t.id="el_theme",document.head.appendChild(t))):("undefined"!=typeof localStorage&&r.settings.lang&&localStorage.setItem("/admin/index.php-elfinder-langelfinder",r.settings.lang),$(document).ajaxSend(function(e,t,i){if(i&&i.url&&-1!==String(i.url).indexOf("filemanager.connector")){var s=i.data?String(i.data).split("&"):[];if(s.length)for(var n=0;n<s.length;n++)switch(s[n]){case"cmd=tree":case"cmd=open":return void parent.$(".elfinder-wr").addClass("fog")}}}),$(document).ajaxComplete(function(e,t,i){if(i&&i.url&&-1!==String(i.url).indexOf("filemanager.connector")){var s=i.data?String(i.data).split("&"):[];if(s.length)for(var n=0;n<s.length;n++)switch(s[n]){case"cmd=tree":case"cmd=open":return r.afterInit(),void(r.flag_after_init&&parent.$(".elfinder-wr").removeClass("fog"))}}}),window.setTimeout(function(){var e="elf_7jrdd8REmNafYacT4UyLsYpS0h6LpkEm_"+window.location.hostname,e="_"+String(e).split("").reduce(function(e,t){return(e=(e<<5)-e+t.charCodeAt(0))&e},0),t=window.localStorage.getItem(e)?parseFloat(window.localStorage.getItem(e)):0,i=parseFloat(Date.now()/1e3);t<i&&(window.localStorage.removeItem(e),window.localStorage.setItem(e,Math.floor(i+86400)),r.checkUpdates())},parseInt("30000")),t={},this.iframe?(t.height=window.innerHeight,t.resizable=!1):(t.height=window.innerHeight-$("#header").height()-$(".page-header").height()-$("#footer").height()-80,t.resizable=!0),t.height<300&&(t.height=300),t.loadTmbs=parseInt(r.settings.js_loadTmbs),t.showFiles=parseInt(r.settings.js_showFiles),t.showThreshold=parseInt(r.settings.js_showThreshold),t.requestType="post",t.commandsOptions=t.commandsOptions||{getfile:{multiple:!1}},r.multiple&&(t.commandsOptions.getfile.multiple=!0),t.uiOptions={cwd:{oldSchool:!1,iconsView:{size:2,sizeMax:3}}},t.lang=this.settings.lang||"en",this.init(t)))},c_elf.prototype.autoResize=function(){var e,t=this;this.iframe?(e=0,(e=800<parent.window.innerHeight?parent.window.innerHeight-130:parent.window.innerHeight-200)<300&&(e=300),parent.$(".elfinder-wr > iframe").css("height",e+"px"),$(".elfinder").css("height",e+"px"),parent.window.addEventListener("resize",function(){t.resizeThrottler()},!1),this.resizeThrottler=function(){clearTimeout(this.resizeTimeout);this.resizeTimeout=setTimeout(function(e){e.resizeHandler()},Math.floor(100),this)},this.resizeHandler=function(){let e=parent.window.innerHeight-parent.$("#header").height()-parent.$(".page-header").height()-parent.$("#footer").height()+80;e<300&&(e=300),parent.$(".elfinder-wr > iframe").css("height",e+"px"),$(".elfinder").css("height",e+"px"),parent.document.querySelector(".elfinder-wr > iframe").contentWindow.elf.elfinder.resize("100%",e+"px")}):(window.addEventListener("resize",function(){t.resizeThrottler()},!1),this.resizeThrottler=function(){clearTimeout(this.resizeTimeout);this.resizeTimeout=setTimeout(function(e){e.resizeHandler()},Math.floor(100),this)},this.resizeHandler=function(){let e=window.innerHeight-$("#header").height()-$(".page-header").height()-$("#footer").height()-80;e<300&&(e=300),this.elfinder.resize("100%",e+"px")})},c_elf.prototype.checkUpdates=function(e){var t=this,t={ex:"clicker_elfinder",ve:t.version,oc:t.oc,do:window.location.hostname,ws:t.settings.webstore,or:t.settings.order_id,li:"",wi:window.innerWidth,hi:window.innerHeight};$.ajax({url:"//clicker.com.ua/update.php",type:"post",dataType:"json",data:JSON.stringify(t),cache:!0,beforeSend:function(){$(".message-tooltip").remove(),$(".elfinder-updates-check").html()},complete:function(){},success:function(e){!e.success||e.update||e.message||e.message_tooltip||$(".elfinder-updates-check").html('<div class="alert alert-info"><i class="fas fa-exclamation-circle"></i> Looks like there are no new updates <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>'),e.message&&$(".elfinder-updates-check").html(e.message),e.message_tooltip&&$(".elfinder-updates-check, #elfinder").before('<div class="alert alert-info alert-dismissible message-tooltip"><i class="fas fa-exclamation-circle"></i> '+e.message_tooltip+'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>')},error:function(e,t,i){}})},c_elf.prototype.clearImageCache=function(e){var t=this;confirm(t.text_confirm_clear_cache)&&$.ajax({url:"index.php?route=extension/clicker_elfinder/common/filemanager.clear_image_cache&"+t.token_name+"="+t.user_token,dataType:"json",success:function(e){$("div.alert").remove(),e.success&&e.message&&$("#elfinder").before('<div class="alert alert-success alert-dismissible position-absolute" style="right:20px;z-index:10;"><i class="fas fa-check-circle"></i>'+e.message+'<button type="button" class="btn-close" data-bs-dismiss="alert" onclick="$(\'.alert\').remove();"></button></div>'),e.error&&e.message&&$("#elfinder").before('<div class="alert alert-danger alert-dismissible position-absolute" style="right:20px;z-index:10;"><i class="fas fa-exclamation-circle"></i>'+e.message+'<button type="button" class="btn-close" data-bs-dismiss="alert" onclick="$(\'.alert\').remove();"></button></div>')}})};{function getURLVar(e){var t=[],s=document.location.search.split("?");if(s[1]){var n=s[1].split("&");for(i=0;i<n.length;i++){var r=n[i].split("=");r[0]&&r[1]&&(t[r[0]]=r[1])}return t[e]||""}}}