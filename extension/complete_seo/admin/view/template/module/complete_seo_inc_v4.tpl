<?php if ($gkd_snippet == 'seo_tab') { if ($_config->get('mlseo_enabled') && ($_config->get('mlseo_multistore') || $item_type == 'manufacturer')) { ?>
<div class="container-fluid">
<div class="row">
<div class="col-md-2">
<ul class="nav nav-pills flex-column" id="stores"<?php if (!$_config->get('mlseo_multistore')) echo ' style="display:none"' ?> role="tablist">
  <?php $first=0; foreach ($stores as $store) {
    if (!$store['store_id'] && $item_type != 'manufacturer') continue;
    if ($store['store_id'] && !$_config->get('mlseo_multistore')) continue;
  ?>
    <li class="nav-item"><a class="nav-link<?php if(!$first) { echo ' active'; $first=1;} ?>" href="#gkd-tab-store-<?php echo $store['store_id']; ?>" data-bs-toggle="pill"><?php echo $store['name']; ?></a></li>
  <?php } ?>
</ul>
</div>
<div class="tab-content col-md-<?php echo (!$_config->get('mlseo_multistore') ? 12 : 10); ?> clearfix">
  <?php $first=0; foreach ($stores as $store) {
    if (!$store['store_id'] && $item_type != 'manufacturer') continue;
    if ($store['store_id'] && !$_config->get('mlseo_multistore')) continue;
  ?>
  <div id="gkd-tab-store-<?php echo $store['store_id']; ?>" class="tab-pane<?php if(!$first) { echo ' active'; $first=1;} ?>">
    <ul id="gkd-tab-store-language-<?php echo $store['store_id']; ?>" class="nav nav-tabs" role="tablist">
    <?php $first=0; foreach ($languages as $language) { ?>
    <li class="nav-item"><a class="nav-link<?php if(!$first) { echo ' active'; $first=1;} ?>" href="#gkd-store-tab-language-<?php echo $store['store_id']; ?>-<?php echo $language['language_id']; ?>" data-bs-toggle="tab"><img src="<?php echo $language['image']; ?>"/> <?php echo $language['name']; ?></a></li>
    <?php } ?>
    </ul>
    
    <div class="tab-content" id="storesContent">
      <?php $first=0; foreach ($languages as $language) { ?>
      <div id="gkd-store-tab-language-<?php echo $store['store_id']; ?>-<?php echo $language['language_id']; ?>" class="tab-pane<?php if(!$first) {echo ' active'; $first=1;} ?>">
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-nameinput-seo-name<?php echo $store['store_id'].$language['language_id']; ?>"><?php echo ($_language->get('entry_name') == 'entry_name') ? $_language->get('entry_title') : $_language->get('entry_name'); ?></label>
          <div class="col-sm-10">
            <input type="text" name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][name]" value="<?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['name']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['name'] : ''; ?>" placeholder="<?php echo ($_language->get('entry_name') == 'entry_name') ? $_language->get('entry_title') : $_language->get('entry_name'); ?>" id="input-seo-name<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control" />
          </div>
        </div>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label"for="input-seo-fulldesc<?php echo $store['store_id'].$language['language_id']; ?>"><?php echo $_language->get('entry_description'); ?></label>
          <div class="col-sm-10">
            <textarea name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][description]" placeholder="<?php echo $_language->get('entry_description'); ?>" id="input-seo-fulldesc<?php echo $store['store_id'].$language['language_id']; ?>" data-oc-toggle="ckeditor" data-lang="<?php echo $language['code']; ?>" class="form-control"><?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['description']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['description'] : ''; ?></textarea>
          </div>
        </div>
        <div class="row mb-3">
          <div class="col-sm-2"></div>
          <div class="col-sm-10">
            <btn style="width:100%" class="btn btn-block btn-light btnSeoGen" onClick="seoPackageGen('all', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i> Generate all SEO values</btn>
          </div>
        </div>
        <div class="row mb-3 required">
          <label class="col-sm-2 col-form-label" for="input-meta-title<?php echo $store['store_id'].$language['language_id']; ?>"><?php echo $_language->get('entry_meta_title'); ?></label>
          <div class="col-sm-10">
            <div class="input-group">
              <input type="text" name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][meta_title]" value="<?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['meta_title']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['meta_title'] : ''; ?>" placeholder="<?php echo $_language->get('entry_meta_title'); ?>" id="input-meta-title<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control" />
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('meta_title', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
          </div>
        </div>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-seo-keyword<?php echo $store['store_id'].$language['language_id']; ?>"><?php echo $_language->get('entry_keyword'); ?></label>
          <div class="col-sm-10">
            <div class="input-group">
              <input type="text" name="<?php echo $item_type; ?>_seo_url[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>]" value="<?php echo isset(${$item_type.'_seo_url'}[$store['store_id']][$language['language_id']]) ? ${$item_type.'_seo_url'}[$store['store_id']][$language['language_id']] : ''; ?>" placeholder="<?php echo $_language->get('entry_keyword'); ?>" id="input-seo-keyword<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control" />
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('seo_keyword', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
            <div id="error-keyword-<?php echo $store['store_id']; ?>-<?php echo $_language_id; ?>" class="invalid-feedback"></div>
          </div>
        </div>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-seo-h1<?php echo $store['store_id'].$language['language_id']; ?>">SEO H1</label>
          <div class="col-sm-10">
            <div class="input-group">
              <input type="text" name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][seo_h1]" value="<?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['seo_h1']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['seo_h1'] : ''; ?>" placeholder="SEO H1" id="input-seo-h1<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control" />
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('seo_h1', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
          </div>
        </div>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-seo-h2<?php echo $store['store_id'].$language['language_id']; ?>">SEO H2</label>
          <div class="col-sm-10">
            <div class="input-group">
              <input type="text" name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][seo_h2]" value="<?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['seo_h2']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['seo_h2'] : ''; ?>" placeholder="SEO H2" id="input-seo-h2<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control" />
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('seo_h2', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
          </div>
        </div>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-seo-h3<?php echo $store['store_id'].$language['language_id']; ?>">SEO H3</label>
          <div class="col-sm-10">
            <div class="input-group">
              <input type="text" name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][seo_h3]" value="<?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['seo_h3']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['seo_h3'] : ''; ?>" placeholder="SEO H3" id="input-seo-h3<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control" />
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('seo_h3', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
          </div>
        </div>

        <?php if ($item_type == 'product') { ?>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-image-alt<?php echo $store['store_id'].$language['language_id']; ?>">Image alt</label>
          <div class="col-sm-10">
            <div class="input-group">
              <input type="text" name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][image_alt]" value="<?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['image_alt']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['image_alt'] : ''; ?>" placeholder="Image alt" id="input-image-alt<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control" />
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('image_alt', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
          </div>
        </div>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-image-title<?php echo $store['store_id'].$language['language_id']; ?>">Image title</label>
          <div class="col-sm-10">
            <div class="input-group">
              <input type="text" name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][image_title]" value="<?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['image_title']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['image_title'] : ''; ?>" placeholder="Image title" id="input-image-title<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control" />
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('image_title', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
          </div>
        </div>
        <?php } ?>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-meta-description<?php echo $store['store_id'].$language['language_id']; ?>"><?php echo $_language->get('entry_meta_description'); ?></label>
          <div class="col-sm-10">
            <div class="input-group">
              <textarea name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][meta_description]" rows="5" placeholder="<?php echo $_language->get('entry_meta_description'); ?>" id="input-meta-description<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control"><?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['meta_description']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['meta_description'] : ''; ?></textarea>
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('meta_description', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
          </div>
        </div>
        <div class="row mb-3">
          <label class="col-sm-2 col-form-label" for="input-meta-keyword<?php echo $store['store_id'].$language['language_id']; ?>"><?php echo $_language->get('entry_meta_description'); ?></label>
          <div class="col-sm-10">
            <div class="input-group">
              <textarea name="seo_<?php echo $item_type; ?>_description[<?php echo $store['store_id']; ?>][<?php echo $language['language_id']; ?>][meta_keyword]" rows="5" placeholder="<?php echo $_language->get('entry_meta_keyword'); ?>" id="input-meta-keyword<?php echo $store['store_id'].$language['language_id']; ?>" class="form-control"><?php echo isset(${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['meta_keyword']) ? ${'seo_'.$item_type.'_description'}[$store['store_id']][$language['language_id']]['meta_keyword'] : ''; ?></textarea>
              <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('meta_keyword', '<?php echo $language['language_id']; ?>', '<?php echo $store['store_id']; ?>')"><i class="fa fa-bolt"></i></span>
            </div>
          </div>
        </div>
      </div>
      <?php } ?>
      <?php if ($item_type == 'manufacturer') { ?>
      <script type="text/javascript" src="view/javascript/ckeditor/ckeditor.js"></script>
      <script type="text/javascript" src="view/javascript/ckeditor/adapters/jquery.js"></script>
      <script type="text/javascript"><!--
      $('textarea[data-oc-toggle=\'ckeditor\']').ckeditor({
          language:'en'
      });
      
      $('.btnSeoGen').hover( function(){
        $(this).addClass('btn-primary');
        $(this).removeClass('btn-light');
      }, function(){
        $(this).addClass('btn-light');
        $(this).removeClass('btn-primary');
      });
      
      function seoPackageGen(field, lang, store) {
        $.ajax({
          url: 'index.php?route=extension/complete_seo/module/complete_seo|get_value&type=<?php echo $item_type; ?>&id=<?php echo isset($_GET[$item_type.'_id']) ? $_GET[$item_type.'_id'] : 0; ?>&field='+field+'&store='+store+'&lang='+lang+'&<?php echo $token_type; ?>=<?php echo $token; ?>',
          method: 'POST',
          data: $('form#form-<?php echo $item_type; ?>').serialize(),
          dataType: 'json',
          success: function(values) {
            jQuery.each( values, function( i, val ) {
              if (field == 'description') {
                if (CKEDITOR.status == 'loaded'){
                  var el = $('[name="'+i+'"]').next();
                  var id = $(el).attr('id').replace('cke_','');
                  CKEDITOR.instances[id].setData(val);
                } else if (typeof $('#input-description'+lang).summernote('code') === 'string') {
                  $('[name="'+i+'"]').summernote('code', val);
                } else {
                  $('[name="'+i+'"]').code(val);
                }
              } else {
                $('[name="'+i+'"]').val(val);
              }
              $('[name="'+i+'"]').css('transition', '');
              $('[name="'+i+'"]').css('background-color', '#FCFFC6');
              setTimeout(function(){
                $('[name="'+i+'"]').css('transition', 'all 0.5s ease');
                $('[name="'+i+'"]').css('background-color', '');
              }, 10);
            });
          }
        });
      }
      --></script>
      <?php } ?>
    </div>
  </div>
  <?php } ?>
</div>
</div>
</div>
<?php }} else if ($gkd_snippet == 'snippet_robots') { ?>
  <div class="row mb-3">
    <label class="col-sm-2 col-form-label">Meta Robots</label>
    <div class="col-sm-10">
      <select class="form-select" name="meta_robots">
        <option value="" <?php if($meta_robots == '') echo 'selected="selected"'; ?>>all</option>
        <option value="noindex" <?php if($meta_robots == 'noindex') echo 'selected="selected"'; ?>>noindex, follow</option>
        <option value="nofollow" <?php if($meta_robots == 'nofollow') echo 'selected="selected"'; ?>>index, nofollow</option>
        <option value="none" <?php if($meta_robots == 'none') echo 'selected="selected"'; ?>>none</option>
        <option value="noimageindex" <?php if($meta_robots == 'noimageindex') echo 'selected="selected"'; ?>>noimageindex</option>
      </select>
    </div>
  </div>
<?php } else if ($gkd_snippet == 'seo_canonical') { ?>
<div class="form-group">
  <label class="col-sm-2 control-label" for="input-status"><span data-toggle="tooltip" title="Choose the path you want as canonical for this product - if you just added a new category you need to save product before being able to choose it">Canonical path</span></label>
  <div class="col-sm-10">
    <select name="seo_canonical" id="input-canonical" class="form-control">
      <option value="">- Auto -</option>
      <?php foreach ($product_categories as $product_category) { ?>
        <option value="<?php echo $product_category['category_id']; ?>" <?php echo (isset($seo_canonical) && $seo_canonical == $product_category['category_id']) ? 'selected' : ''; ?>><?php echo $product_category['name']; ?></option>
      <?php } ?>
    </select>
  </div>
</div>
<?php } else if ($gkd_snippet == 'snippet_metas') { ?>
  <?php if ($_config->get('mlseo_enabled')) { ?>
    <div class="row mb-3">
      <div class="col-sm-2"></div>
      <div class="col-sm-10">
        <btn style="width:100%" class="btn btn-block btn-light btnSeoGen" onClick="seoPackageGen('all', '<?php echo $_language_id; ?>', '')"><i class="fa fa-bolt"></i> Generate all SEO values</btn>
        <?php if ($item_type == 'product') { ?>
        <input type="hidden" name="seo_meta_name[<?php echo $_language_id; ?>]" value="<?php echo isset(${$item_type.'_description'}[$_language_id]['name']) ? htmlspecialchars(${$item_type.'_description'}[$_language_id]['name'], ENT_QUOTES, 'UTF-8') : ''; ?>" />
        <?php } ?>
      </div>
    </div>
    <div class="row mb-3">
      <label class="col-sm-2 col-form-label" for="input-seo-keyword<?php echo $_language_id; ?>"><?php echo $_language->get('entry_keyword'); ?></label>
      <div class="col-sm-10">
        <div class="input-group">
          <input type="text" name="<?php echo $item_type; ?>_seo_url[0][<?php echo $_language_id; ?>]" value="<?php echo isset(${$item_type.'_seo_url'}[0][$_language_id]) ? ${$item_type.'_seo_url'}[0][$_language_id] : ''; ?>" placeholder="<?php echo $_language->get('entry_keyword'); ?>" id="input-seo-keyword<?php echo $_language_id; ?>" class="form-control" />
          <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('seo_keyword', '<?php echo $_language_id; ?>', '')"><i class="fa fa-bolt"></i></span>
        </div>
        <div id="error-keyword-0-<?php echo $_language_id; ?>" class="invalid-feedback"></div>
      </div>
    </div>
    <div class="row mb-3">
      <label class="col-sm-2 col-form-label" for="input-seo-h1<?php echo $_language_id; ?>">SEO H1</label>
      <div class="col-sm-10">
        <div class="input-group">
          <input type="text" name="<?php echo $item_type; ?>_description[<?php echo $_language_id; ?>][seo_h1]" value="<?php echo isset(${$item_type.'_description'}[$_language_id]['seo_h1']) ? ${$item_type.'_description'}[$_language_id]['seo_h1'] : ''; ?>" placeholder="SEO H1" id="input-seo-h1<?php echo $_language_id; ?>" class="form-control" />
          <?php if (!empty($master_id)) { ?>
            <div class="input-group-text">
              <div class="form-check form-switch">
                <input type="checkbox" name="override[product_description][<?php echo $_language_id; ?>][seo_h1]" value="1" id="input-variant-seo-h1-<?php echo $_language_id; ?>" data-oc-toggle="switch" data-oc-target="#input-seo-h1<?php echo $_language_id; ?>" class="form-check-input" <?php if (!empty($override['product_description'][$_language_id]['seo_h1'])): ?> checked<?php endif; ?> />
                <label for="input-variant-seo-h1-<?php echo $_language_id; ?>" class="form-check-label"></label>
              </div>
            </div>
          <?php } ?>
          <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('seo_h1', '<?php echo $_language_id; ?>', '')"><i class="fa fa-bolt"></i></span>
        </div>
      </div>
    </div>
    <div class="row mb-3">
      <label class="col-sm-2 col-form-label" for="input-seo-h2<?php echo $_language_id; ?>">SEO H2</label>
      <div class="col-sm-10">
        <div class="input-group">
          <input type="text" name="<?php echo $item_type; ?>_description[<?php echo $_language_id; ?>][seo_h2]" value="<?php echo isset(${$item_type.'_description'}[$_language_id]['seo_h2']) ? ${$item_type.'_description'}[$_language_id]['seo_h2'] : ''; ?>" placeholder="SEO H2" id="input-seo-h2<?php echo $_language_id; ?>" class="form-control" />
          <?php if (!empty($master_id)) { ?>
            <div class="input-group-text">
              <div class="form-check form-switch">
                <input type="checkbox" name="override[product_description][<?php echo $_language_id; ?>][seo_h2]" value="1" id="input-variant-seo-h2-<?php echo $_language_id; ?>" data-oc-toggle="switch" data-oc-target="#input-seo-h2<?php echo $_language_id; ?>" class="form-check-input" <?php if (!empty($override['product_description'][$_language_id]['seo_h2'])): ?> checked<?php endif; ?> />
                <label for="input-variant-seo-h2-<?php echo $_language_id; ?>" class="form-check-label"></label>
              </div>
            </div>
          <?php } ?>
          <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('seo_h2', '<?php echo $_language_id; ?>', '')"><i class="fa fa-bolt"></i></span>
        </div>
      </div>
    </div>
    <div class="row mb-3">
      <label class="col-sm-2 col-form-label" for="input-seo-h3<?php echo $_language_id; ?>">SEO H3</label>
      <div class="col-sm-10">
        <div class="input-group">
          <input type="text" name="<?php echo $item_type; ?>_description[<?php echo $_language_id; ?>][seo_h3]" value="<?php echo isset(${$item_type.'_description'}[$_language_id]['seo_h3']) ? ${$item_type.'_description'}[$_language_id]['seo_h3'] : ''; ?>" placeholder="SEO H3" id="input-seo-h1<?php echo $_language_id; ?>" class="form-control" />
          <?php if (!empty($master_id)) { ?>
            <div class="input-group-text">
              <div class="form-check form-switch">
                <input type="checkbox" name="override[product_description][<?php echo $_language_id; ?>][seo_h3]" value="1" id="input-variant-seo-h3-<?php echo $_language_id; ?>" data-oc-toggle="switch" data-oc-target="#input-seo-h3<?php echo $_language_id; ?>" class="form-check-input" <?php if (!empty($override['product_description'][$_language_id]['seo_h3'])): ?> checked<?php endif; ?> />
                <label for="input-variant-seo-h3-<?php echo $_language_id; ?>" class="form-check-label"></label>
              </div>
            </div>
          <?php } ?>
          <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('seo_h3', '<?php echo $_language_id; ?>', '')"><i class="fa fa-bolt"></i></span>
        </div>
      </div>
      <script type="text/javascript"><!--
      $('.btnSeoGen').hover( function(){
        $(this).addClass('btn-primary');
        $(this).removeClass('btn-light');
      }, function(){
        $(this).addClass('btn-light');
        $(this).removeClass('btn-primary');
      });
      
      function seoPackageGen(field, lang, store) {
        var appliedName = $.trim($('[name="<?php echo $item_type; ?>_description['+lang+'][name]"]').val() || '');
        $.ajax({
          url: 'index.php?route=extension/complete_seo/module/complete_seo|get_value&type=<?php echo $item_type; ?>&id=<?php echo isset($_GET[$item_type.'_id']) ? $_GET[$item_type.'_id'] : 0; ?>&field='+field+'&store='+store+'&lang='+lang+'&<?php echo $token_type; ?>=<?php echo $token; ?>',
          method: 'POST',
          data: $('form#form-<?php echo $item_type; ?>').serialize(),
          dataType: 'json',
          success: function(values) {
            var updatedMeta = false;
            jQuery.each( values, function( i, val ) {
              if (field == 'description') {
                if (CKEDITOR.status == 'loaded'){
                  var el = $('[name="'+i+'"]').next();
                  var id = $(el).attr('id').replace('cke_','');
                  CKEDITOR.instances[id].setData(val);
                } else if (typeof $('#input-description'+lang).summernote('code') === 'string') {
                  $('[name="'+i+'"]').summernote('code', val);
                } else {
                  $('[name="'+i+'"]').code(val);
                }
              } else {
                $('[name="'+i+'"]').val(val);
              }
              if (i.indexOf('[meta_description]') !== -1) {
                updatedMeta = true;
              }
              $('[name="'+i+'"]').css('transition', '');
              $('[name="'+i+'"]').css('background-color', '#FCFFC6');
              setTimeout(function(){
                $('[name="'+i+'"]').css('transition', 'all 0.5s ease');
                $('[name="'+i+'"]').css('background-color', '');
              }, 10);
            });
            if (updatedMeta && appliedName) {
              $('[name="seo_meta_name['+lang+']"]').val(appliedName);
            }
          }
        });
      }
      --></script>
    </div>
    <?php if ($item_type == 'product') { ?>
    <div class="row mb-3">
      <label class="col-sm-2 col-form-label" for="input-image-alt<?php echo $_language_id; ?>">Image alt</label>
      <div class="col-sm-10">
        <div class="input-group">
          <input type="text" name="<?php echo $item_type; ?>_description[<?php echo $_language_id; ?>][image_alt]" value="<?php echo isset(${$item_type.'_description'}[$_language_id]['image_alt']) ? ${$item_type.'_description'}[$_language_id]['image_alt'] : ''; ?>" placeholder="Image alt" id="input-image-alt<?php echo $_language_id; ?>" class="form-control" />
          <?php if (!empty($master_id)) { ?>
            <div class="input-group-text">
              <div class="form-check form-switch">
                <input type="checkbox" name="override[<?php echo $item_type; ?>_description][<?php echo $_language_id; ?>][image_alt]" value="1" id="input-image-alt-<?php echo $_language_id; ?>" data-oc-toggle="switch" data-oc-target="#input-image-alt<?php echo $_language_id; ?>" class="form-check-input" <?php if (!empty($override[$item_type.'_description'][$_language_id]['image_alt'])): ?> checked<?php endif; ?> />
                <label for="input-image-alt-<?php echo $_language_id; ?>" class="form-check-label"></label>
              </div>
            </div>
          <?php } ?>
          <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('image_alt', '<?php echo $_language_id; ?>', '')"><i class="fa fa-bolt"></i></span>
        </div>
      </div>
    </div>
    <div class="row mb-3">
      <label class="col-sm-2 col-form-label" for="input-image-title<?php echo $_language_id; ?>">Image title</label>
      <div class="col-sm-10">
        <div class="input-group">
          <input type="text" name="<?php echo $item_type; ?>_description[<?php echo $_language_id; ?>][image_title]" value="<?php echo isset(${$item_type.'_description'}[$_language_id]['image_title']) ? ${$item_type.'_description'}[$_language_id]['image_title'] : ''; ?>" placeholder="Image title" id="input-image-title<?php echo $_language_id; ?>" class="form-control" />
          <?php if (!empty($master_id)) { ?>
            <div class="input-group-text">
              <div class="form-check form-switch">
                <input type="checkbox" name="override[<?php echo $item_type; ?>_description][<?php echo $_language_id; ?>][image_title]" value="1" id="input-image-title-<?php echo $_language_id; ?>" data-oc-toggle="switch" data-oc-target="#input-image-title<?php echo $_language_id; ?>" class="form-check-input" <?php if (!empty($override[$item_type.'_description'][$_language_id]['image_title'])): ?> checked<?php endif; ?> />
                <label for="input-image-title-<?php echo $_language_id; ?>" class="form-check-label"></label>
              </div>
            </div>
          <?php } ?>
          <span class="input-group-addon btn btn-primary" data-toggle="tooltip" title="Generate value" onClick="seoPackageGen('image_title', '<?php echo $_language_id; ?>', '')"><i class="fa fa-bolt"></i></span>
        </div>
      </div>
    </div>
    <?php } ?>
  <?php } ?>
<?php } ?>