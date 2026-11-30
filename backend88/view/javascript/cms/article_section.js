$(function() {
  var configElement = document.getElementById('article-section-config');

  if (!configElement || !$('#form-article').length) {
    return;
  }

  var articleSectionConfig = JSON.parse(configElement.textContent);
  var articleSectionDrag = null;

  function articleSectionText(template, value) {
    return String(template).replace('%s', value);
  }

  function articleSectionUpdateSort($list) {
    $list.children('.article-section').each(function(index) {
      $(this).find('.article-section-sort').val(index);
    });
  }

  function articleSectionInitEditors($root) {
    if (typeof CKEDITOR === 'undefined') {
      return;
    }

    $root.find('textarea.article-section-editor').each(function() {
      if (!this.id || CKEDITOR.instances[this.id]) {
        return;
      }

      $(this).ckeditor({
        language: articleSectionConfig.ckeditor,
        height: 300
      });
    });
  }

  function articleSectionDestroyEditors($root) {
    if (typeof CKEDITOR === 'undefined') {
      return;
    }

    $root.find('textarea.article-section-editor').each(function() {
      if (this.id && CKEDITOR.instances[this.id]) {
        CKEDITOR.instances[this.id].destroy();
      }
    });
  }

  function articleSectionActions() {
    var $actions = $('<div class="article-section-actions"></div>');
    var $css = $('<button type="button" class="btn btn-outline-secondary btn-sm article-section-css-toggle"></button>');

    $css.attr({
      title: articleSectionConfig.addCss,
      'aria-label': articleSectionConfig.addCss
    }).append('<i class="fa-solid fa-code"></i>');
    var $duplicate = $('<button type="button" class="btn btn-outline-secondary btn-sm article-section-duplicate"></button>').text(articleSectionConfig.duplicate);
    var $remove = $('<button type="button" class="btn btn-outline-danger btn-sm article-section-remove"></button>');

    $remove.attr({
      title: articleSectionConfig.remove,
      'aria-label': articleSectionConfig.remove
    }).append('<i class="fa-regular fa-trash-can"></i>');

    $actions.append($css, $duplicate, $remove);

    return $actions;
  }

  function articleSectionCssField(languageId, index) {
    var id = 'input-section-css-' + languageId + '-' + index;
    var $wrap = $('<div class="article-section-css"></div>');
    var $label = $('<label class="form-label"></label>').attr('for', id).text(articleSectionConfig.css);
    var $input = $('<textarea class="form-control article-section-css-input" rows="8"></textarea>');
    var $help = $('<div class="form-text"></div>').text(articleSectionConfig.cssHelp);
    var $message = $('<div class="article-section-css-message" role="alert"></div>');

    $input.attr({
      name: 'article_section[' + languageId + '][' + index + '][css]',
      id: id,
      placeholder: 'color: #005faa;'
    });

    $wrap.append($label, $message, $input, $help);

    return $wrap;
  }

  function articleSectionBuild(languageId, index, columns) {
    var $section = $('<div class="article-section"></div>');
    var $toolbar = $('<div class="article-section-toolbar"></div>');
    var $handle = $('<button type="button" class="article-section-handle"></button>');
    var $layout = $('<span class="article-section-layout"></span>');
    var $type = $('<input type="hidden"/>');
    var $count = $('<input type="hidden"/>');
    var $sort = $('<input type="hidden" class="article-section-sort"/>');
    var $columns = $('<div class="article-section-columns"></div>');
    var column;

    $handle.attr({
      title: articleSectionConfig.drag,
      'aria-label': articleSectionConfig.drag
    }).append('<i class="fa-solid fa-grip-vertical"></i>');

    $layout.text(columns === 1 ? articleSectionConfig.column1 : articleSectionText(articleSectionConfig.columns, columns));

    $toolbar.append($handle, $layout, articleSectionActions());

    $type.attr('name', 'article_section[' + languageId + '][' + index + '][section_type]').val('content');
    $count.attr('name', 'article_section[' + languageId + '][' + index + '][column_count]').val(columns);
    $sort.attr('name', 'article_section[' + languageId + '][' + index + '][sort_order]').val(0);
    $columns.addClass('cols-' + columns);

    for (column = 1; column <= columns; column++) {
      var contentId = 'input-section-content-' + languageId + '-' + index + '-' + column;
      var $column = $('<div class="article-section-column"></div>');
      var $title = $('<div class="article-section-column-title"></div>').text(articleSectionText(articleSectionConfig.column, column));
      var $contentLabel = $('<label class="form-label"></label>').attr('for', contentId).text(articleSectionConfig.content);
      var $content = $('<textarea class="form-control article-section-editor"></textarea>');

      $content.attr({
        name: 'article_section[' + languageId + '][' + index + '][column][' + column + '][content]',
        id: contentId,
        placeholder: articleSectionConfig.content,
        'data-oc-toggle': 'ckeditor',
        'data-lang': articleSectionConfig.ckeditor
      });

      $column.append($title, $contentLabel, $content);
      $columns.append($column);
    }

    $section.append($toolbar, $type, $count, $sort, articleSectionCssField(languageId, index), $columns);

    return $section;
  }

  function articleSectionBuildProduct(languageId, index) {
    var $section = $('<div class="article-section"></div>');
    var $toolbar = $('<div class="article-section-toolbar"></div>');
    var $handle = $('<button type="button" class="article-section-handle"></button>');
    var $layout = $('<span class="article-section-layout"></span>').html('<i class="fa-solid fa-chevron-left"></i><i class="fa-solid fa-chevron-right"></i> ').append(document.createTextNode(articleSectionConfig.products));
    var $type = $('<input type="hidden"/>');
    var $count = $('<input type="hidden"/>');
    var $sort = $('<input type="hidden" class="article-section-sort"/>');
    var $products = $('<div class="article-section-products"></div>');
    var inputId = 'input-product-' + languageId + '-' + index;
    var menuId = 'autocomplete-product-' + languageId + '-' + index;
    var $label = $('<label class="form-label"></label>').attr('for', inputId).text(articleSectionConfig.product);
    var $input = $('<input type="text" class="form-control article-product-input" autocomplete="off"/>');
    var $menu = $('<ul class="dropdown-menu"></ul>').attr('id', menuId);
    var $tableWrap = $('<div class="form-control p-0 mt-2" style="height: 150px; overflow: auto;"></div>');
    var $table = $('<table class="table m-0 article-product-table"><tbody></tbody></table>');
    var $help = $('<div class="form-text"></div>').text(articleSectionConfig.productHelp);

    $handle.attr({
      title: articleSectionConfig.drag,
      'aria-label': articleSectionConfig.drag
    }).append('<i class="fa-solid fa-grip-vertical"></i>');

    $toolbar.append($handle, $layout, articleSectionActions());
    $type.attr('name', 'article_section[' + languageId + '][' + index + '][section_type]').val('product');
    $count.attr('name', 'article_section[' + languageId + '][' + index + '][column_count]').val(1);
    $sort.attr('name', 'article_section[' + languageId + '][' + index + '][sort_order]').val(0);

    $input.attr({
      name: 'product',
      value: '',
      placeholder: articleSectionConfig.product,
      id: inputId,
      'data-oc-target': menuId
    });

    $tableWrap.append($table);
    $products.append($label, $input, $menu, $tableWrap, $help);
    $section.append($toolbar, $type, $count, $sort, articleSectionCssField(languageId, index), $products);

    return $section;
  }

  function articleSectionDragEnd(e, restore) {
    if (!articleSectionDrag || (e && e.pointerId !== undefined && !restore && e.pointerId !== articleSectionDrag.pointerId)) {
      return;
    }

    var $section = articleSectionDrag.section;
    var $list = articleSectionDrag.list;

    if (restore && articleSectionDrag.originalNext) {
      $(articleSectionDrag.originalNext).before($section);
    } else if (restore) {
      $list.children('.article-section-add').before($section);
    }

    $section.removeClass('is-dragging').css('min-height', '');
    articleSectionUpdateSort($list);
    articleSectionInitEditors($section);
    articleSectionDrag = null;
  }

  $('#modal-article-structure').on('show.bs.modal', function(e) {
    var languageId = $(e.relatedTarget).attr('data-language-id');

    $(this).data('language-id', languageId);
  });

  $(document).on('click', '.article-structure-choice', function() {
    var languageId = parseInt($('#modal-article-structure').data('language-id'), 10);
    var columns = parseInt($(this).attr('data-columns'), 10);
    var sectionType = $(this).attr('data-section-type') === 'product' ? 'product' : 'content';
    var $list = $('#article-sections-' + languageId);
    var index = parseInt($list.attr('data-next-index'), 10) || 0;
    var $section;
    var modalElement = document.getElementById('modal-article-structure');

    if (!languageId || !$list.length) {
      return;
    }

    if (sectionType === 'product') {
      columns = 1;
    } else if (columns < 1 || columns > 3) {
      return;
    }

    $list.attr('data-next-index', index + 1);
    $section = sectionType === 'product' ? articleSectionBuildProduct(languageId, index) : articleSectionBuild(languageId, index, columns);
    $list.children('.article-section-add').before($section);
    articleSectionUpdateSort($list);

    if (sectionType === 'product') {
      articleSectionInitProduct($section.find('.article-product-input'));
    } else {
      articleSectionInitEditors($section);
    }

    if (window.bootstrap && bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modalElement).hide();
    }
  });

  function articleSectionIdentity($section) {
    var name = $section.find('input[name$="[section_type]"]').attr('name') || '';
    var match = name.match(/^article_section\[(\d+)\]\[(\d+)\]/);

    if (!match) {
      return null;
    }

    return {
      languageId: match[1],
      index: match[2]
    };
  }

  function articleSectionRemapId(id, languageId, oldIndex, newIndex) {
    if (!id) {
      return id;
    }

    return String(id)
      .replace('input-section-content-' + languageId + '-' + oldIndex + '-', 'input-section-content-' + languageId + '-' + newIndex + '-')
      .replace('input-section-css-' + languageId + '-' + oldIndex, 'input-section-css-' + languageId + '-' + newIndex)
      .replace('input-product-' + languageId + '-' + oldIndex, 'input-product-' + languageId + '-' + newIndex)
      .replace('autocomplete-product-' + languageId + '-' + oldIndex, 'autocomplete-product-' + languageId + '-' + newIndex);
  }

  function articleSectionRename($section, languageId, oldIndex, newIndex) {
    var oldPrefix = 'article_section[' + languageId + '][' + oldIndex + ']';
    var newPrefix = 'article_section[' + languageId + '][' + newIndex + ']';

    $section.find('[name]').each(function() {
      if (this.name && this.name.indexOf(oldPrefix) === 0) {
        this.name = newPrefix + this.name.substring(oldPrefix.length);
      }
    });

    $section.find('[id]').each(function() {
      this.id = articleSectionRemapId(this.id, languageId, oldIndex, newIndex);
    });

    $section.find('[for]').each(function() {
      $(this).attr('for', articleSectionRemapId($(this).attr('for'), languageId, oldIndex, newIndex));
    });

    $section.find('[data-oc-target]').each(function() {
      $(this).attr('data-oc-target', articleSectionRemapId($(this).attr('data-oc-target'), languageId, oldIndex, newIndex));
    });
  }

  function articleSectionCssInstance(textarea) {
    return (textarea && textarea.nextSibling && textarea.nextSibling.CodeMirror) ? textarea.nextSibling.CodeMirror : null;
  }

  function articleSectionSaveCss($root) {
    $root.find('textarea.article-section-css-input').each(function() {
      var editor = articleSectionCssInstance(this);

      if (editor) {
        editor.save();
      }
    });
  }

  function articleSectionCssStripComments(css) {
    var text = '';
    var index = 0;

    while (index < css.length) {
      if (css.charAt(index) === '/' && css.charAt(index + 1) === '*') {
        var end = css.indexOf('*/', index + 2);

        if (end === -1) {
          return null;
        }

        text += ' ';
        index = end + 2;
        continue;
      }

      text += css.charAt(index);
      index++;
    }

    return text;
  }

  function articleSectionCssDeclarations(body) {
    var text = String(body || '').trim();
    var parts = [];
    var current = '';
    var quote = '';
    var paren = 0;
    var escaped = false;
    var index;
    var character;
    var part;
    var name;
    var value;

    if (!text) {
      return '';
    }

    if (/[{}]/.test(text)) {
      return articleSectionConfig.cssErrorBrace;
    }

    for (index = 0; index < text.length; index++) {
      character = text.charAt(index);

      if (quote) {
        current += character;

        if (escaped) {
          escaped = false;
          continue;
        }

        if (character === '\\') {
          escaped = true;
          continue;
        }

        if (character === quote) {
          quote = '';
        }

        continue;
      }

      if (character === '"' || character === "'") {
        quote = character;
        current += character;
        continue;
      }

      if (character === '(') {
        paren++;
      }

      if (character === ')' && paren) {
        paren--;
      }

      if (character === ';' && paren === 0) {
        parts.push(current);
        current = '';
        continue;
      }

      current += character;
    }

    if (quote) {
      return articleSectionConfig.cssErrorQuote;
    }

    parts.push(current);

    if (parts[parts.length - 1].trim() !== '') {
      return articleSectionConfig.cssErrorSemicolon;
    }

    parts.pop();

    if (!parts.length) {
      return articleSectionConfig.cssErrorExtraSemicolon;
    }

    for (index = 0; index < parts.length; index++) {
      part = parts[index].trim();

      if (!part) {
        return articleSectionConfig.cssErrorExtraSemicolon;
      }

      if (part.indexOf(':') === -1) {
        return articleSectionConfig.cssErrorDeclaration;
      }

      name = part.slice(0, part.indexOf(':')).trim();
      value = part.slice(part.indexOf(':') + 1).trim();

      if (!name || !value || !/^-{0,2}[A-Za-z_][A-Za-z0-9_-]*$/.test(name)) {
        return articleSectionConfig.cssErrorDeclaration;
      }
    }

    return '';
  }

  function articleSectionCssMessage(css) {
    var source = String(css || '');
    var text;

    if (!source.trim()) {
      return '';
    }

    if (/<\s*\/?\s*style\b/i.test(source) || /<\/?[A-Za-z!]/.test(source)) {
      return articleSectionConfig.cssErrorTag;
    }

    text = articleSectionCssStripComments(source);

    if (text === null) {
      return articleSectionConfig.cssErrorComment;
    }

    if (/[{}]/.test(text)) {
      return articleSectionConfig.cssErrorBrace;
    }

    return articleSectionCssDeclarations(text);
  }

  function articleSectionShowCssMessage($panel, message) {
    var $message = $panel.children('.article-section-css-message');

    if (!$message.length) {
      $message = $('<div class="article-section-css-message" role="alert"></div>');
      $panel.children('label').first().after($message);
    }

    $panel.toggleClass('is-invalid', message !== '');
    $message.text(message);
  }

  function articleSectionValidateCssPanel($panel) {
    var $input = $panel.find('textarea.article-section-css-input').first();
    var editor = $input.length ? articleSectionCssInstance($input[0]) : null;
    var value = editor ? editor.getValue() : ($input.length ? $input.val() : '');
    var message = articleSectionCssMessage(value);

    articleSectionShowCssMessage($panel, message);

    return message === '';
  }

  function articleSectionValidateAllCss() {
    var valid = true;
    var $first = null;

    $('#form-article .article-section-css').each(function() {
      var $panel = $(this);

      if (!articleSectionValidateCssPanel($panel)) {
        valid = false;
        $panel.addClass('is-open');
        articleSectionInitCss($panel);

        if (!$first) {
          $first = $panel;
        }
      }
    });

    if ($first && $first.length) {
      var editor = articleSectionCssInstance($first.find('textarea.article-section-css-input')[0]);

      $first[0].scrollIntoView({block: 'center'});

      if (editor) {
        editor.focus();
      }
    }

    return valid;
  }

  function articleSectionInitCss($root) {
    if (typeof CodeMirror === 'undefined') {
      $root.find('textarea.article-section-css-input').each(function() {
        articleSectionValidateCssPanel($(this).closest('.article-section-css'));
      });
      return;
    }

    $root.find('textarea.article-section-css-input').each(function() {
      var editor = articleSectionCssInstance(this);
      var $panel = $(this).closest('.article-section-css');

      if (editor) {
        editor.refresh();
        articleSectionValidateCssPanel($panel);
        return;
      }

      editor = CodeMirror.fromTextArea(this, {
        mode: 'text/css',
        theme: 'monokai',
        lineNumbers: true,
        lineWrapping: true,
        indentUnit: 2,
        tabSize: 2
      });

      editor.on('change', function(instance) {
        instance.save();
        articleSectionValidateCssPanel($(instance.getTextArea()).closest('.article-section-css'));
      });
      editor.refresh();
      articleSectionValidateCssPanel($panel);
    });
  }

  $('#button-article-css').on('click', function() {
    var $panel = $('#article-css');

    $panel.toggleClass('is-open');

    if ($panel.hasClass('is-open')) {
      articleSectionInitCss($panel);

      var editor = articleSectionCssInstance($panel.find('textarea.article-section-css-input')[0]);

      if (editor) {
        editor.focus();
      }
    }
  });

  $(document).on('click', '.article-section-css-toggle', function() {
    if (this.id === 'button-article-css') {
      return;
    }

    var $panel = $(this).closest('.article-section').children('.article-section-css');

    $panel.toggleClass('is-open');

    if ($panel.hasClass('is-open')) {
      articleSectionInitCss($panel);
      var editor = articleSectionCssInstance($panel.find('textarea.article-section-css-input')[0]);

      if (editor) {
        editor.focus();
      }
    }
  });

  articleSectionInitCss($('.article-section-css.is-open'));

  var previewButton = document.getElementById('button-article-preview');

  if (previewButton) {
  previewButton.addEventListener('click', function(e) {
    articleSectionSaveCss($('#form-article'));

    if (!articleSectionValidateAllCss()) {
      e.preventDefault();
      e.stopPropagation();
    }
  }, true);
  }

  $('#form-article').on('submit', function(e) {
    articleSectionSaveCss($('#form-article'));

    if (!articleSectionValidateAllCss()) {
      e.preventDefault();
      e.stopImmediatePropagation();
    }
  });

  $(document).on('click', '.article-section-duplicate', function() {
    var $section = $(this).closest('.article-section');
    var $list = $section.parent();
    var identity = articleSectionIdentity($section);
    var nextIndex = parseInt($list.attr('data-next-index'), 10) || 0;
    var $clone;

    if (!identity) {
      return;
    }

    if (window.CKEDITOR) {
      $section.find('textarea.article-section-editor').each(function() {
        if (this.id && CKEDITOR.instances[this.id]) {
          CKEDITOR.instances[this.id].updateElement();
        }
      });
    }

    articleSectionSaveCss($section);

    $clone = $section.clone();
    $clone.find('.cke, .CodeMirror').remove();
    $clone.find('textarea.article-section-editor, textarea.article-section-css-input').removeAttr('style');
    articleSectionRename($clone, identity.languageId, identity.index, nextIndex);
    $section.after($clone);
    $list.attr('data-next-index', nextIndex + 1);
    articleSectionUpdateSort($list);

    if ($clone.find('.article-product-input').length) {
      articleSectionInitProduct($clone.find('.article-product-input'));
    } else {
      articleSectionInitEditors($clone);
    }

    if ($clone.children('.article-section-css').hasClass('is-open')) {
      articleSectionInitCss($clone);
    }
  });

  $(document).on('click', '.article-section-remove', function() {
    var $section = $(this).closest('.article-section');
    var $list = $section.parent();

    if (!window.confirm(articleSectionConfig.confirmRemove)) {
      return;
    }

    articleSectionDestroyEditors($section);
    $section.remove();
    articleSectionUpdateSort($list);
  });

  $(document).on('pointerdown', '.article-section-handle', function(e) {
    var $section;

    if (e.pointerType === 'mouse' && e.button !== 0) {
      return;
    }

    $section = $(this).closest('.article-section');
    $section.css('min-height', $section.outerHeight());
    articleSectionDestroyEditors($section);
    $section.addClass('is-dragging');

    articleSectionDrag = {
      section: $section,
      list: $section.parent(),
      pointerId: e.pointerId,
      originalNext: $section.next()[0] || null
    };

    if (this.setPointerCapture) {
      try {
        this.setPointerCapture(e.pointerId);
      } catch (ignore) {}
    }

    e.preventDefault();
  });

  $(document).on('pointermove', function(e) {
    var $section;
    var moved = false;

    if (!articleSectionDrag || e.pointerId !== articleSectionDrag.pointerId) {
      return;
    }

    $section = articleSectionDrag.section;

    articleSectionDrag.list.children('.article-section').not($section).each(function() {
      var rect = this.getBoundingClientRect();
      var mid;

      if (e.clientY < rect.top || e.clientY > rect.bottom) {
        return;
      }

      mid = rect.top + (rect.height / 2);

      if (e.clientY < mid) {
        if (this.previousElementSibling !== $section[0]) {
          $(this).before($section);
          moved = true;
        }
      } else if (this.nextElementSibling !== $section[0]) {
        $(this).after($section);
        moved = true;
      }

      return false;
    });

    if (moved) {
      articleSectionUpdateSort(articleSectionDrag.list);
    }
  });

  $(document).on('pointerup pointercancel', function(e) {
    articleSectionDragEnd(e);
  });

  $(document).on('keydown', function(e) {
    if (e.key === 'Escape' && articleSectionDrag) {
      articleSectionDragEnd(e, true);
    }
  });

  $(document).on('shown.bs.tab', 'a[data-bs-toggle="tab"]', function() {
    var id;

    if (typeof CKEDITOR === 'undefined') {
      return;
    }

    for (id in CKEDITOR.instances) {
      if (CKEDITOR.instances[id]) {
        CKEDITOR.instances[id].resize();
      }
    }
  });

  function articleProductAdd($section, productId, name) {
    var safeName = $('<div>').text(name).html();
    var inputName = $section.find('input[name$="[section_type]"]').attr('name').replace('[section_type]', '[product][]');
    var $table = $section.find('.article-product-table');
    var html = '';

    $table.find('tr[data-product-id="' + productId + '"]').remove();

    html += '<tr data-product-id="' + productId + '">';
    html += '<td>' + safeName + '<input type="hidden" name="' + inputName + '" value="' + productId + '"/></td>';
    html += '<td class="text-end"><button type="button" class="btn btn-danger btn-sm article-product-remove"><i class="fa-solid fa-minus-circle"></i></button></td>';
    html += '</tr>';

    $table.find('tbody').append(html);
  }

  function articleSectionInitProduct($input) {
    $input.autocomplete({
      source: function(request, response) {
        $.ajax({
          url: 'index.php?route=catalog/product.autocomplete&user_token=' + encodeURIComponent(articleSectionConfig.userToken) + '&filter_name=' + encodeURIComponent(request),
          dataType: 'json',
          success: function(json) {
            response($.map(json, function(item) {
              return {
                label: item['name'],
                value: item['product_id']
              };
            }));
          }
        });
      },
      select: function(item) {
        var productId = parseInt(item['value'], 10);

        $(this).val('');

        if (productId > 0) {
          articleProductAdd($(this).closest('.article-section'), productId, item['label']);
        }
      }
    });
  }

  $('.article-product-input').each(function() {
    articleSectionInitProduct($(this));
  });

  $(document).on('click', '.article-product-remove', function() {
    $(this).closest('tr').remove();
  });
});
