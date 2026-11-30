<qc_field_text>

    <qc_text_setting if={riot.util.tags.selectTags().search('"qc_text_setting"') && getState().edit} field_id="{opts.field_id}" field="{opts.field}" step="{opts.step}" ondelete="{opts.ondelete}"></qc_text_setting>

    <qc_pro_label if={ riot.util.tags.selectTags().search('"qc_text_setting"') < 0 && getState().edit}></qc_pro_label>

    <div if={ isVisible() } class="field-sortable d-vis ve-clearfix  { (opts.error && isRequired()) ? 've-field--error' : ''}">
        <label class="{ (getStyle() == 'list') ? 'col-half' : 'col-full'} ve-label" for="{ opts.step }_{ opts.field_id }" if={getLanguage()[opts.step][opts.field.text]}>
            { getLanguage()[opts.step][opts.field.text] } 
            <span if={ isRequired() } class="require">*</span>
            <span data-balloon-pos="up" aria-label="{ getLanguage()[opts.step][opts.field.tooltip] } " if={ getLanguage()[opts.step][opts.field.tooltip] }><i class="fa fa-question-circle" ref="tooltip"></i></span>
            
        </label>
        <div  class="{ (getStyle() == 'list') ? 'col-half' : 'col-full'}">
            <input
                if={opts.field_id !== 'address_1' && !getState().edit }
                type="text"
                ref="input"
                id="{ opts.step }_{ opts.field_id }"
                name="{ opts.step }[{opts.field_id}]"
                class="ve-input d-vis validate { isRequired() ? 'qc-required' : 'qc-not-required'} { opts.field.type } { opts.field_id }"
                value="{ opts.riotValue }"
                no-reorder
                autocomplete="{ opts.field.autocomplete }"
                placeholder={ getLanguage()[opts.step][opts.field.placeholder] }
                onchange={ change }
                style={ opts.field_id === 'address_1' ? 'width:80%;' : '' }
                />

                <div if={opts.field_id === 'address_1' && !getState().edit} id="manual_form_group_pay_{ opts.step }" class="input-group" style={ (opts.step === 'payment_address' || opts.step === 'shipping_address') ? 'display:none;' : '' }>
                  <input
                    if={opts.field_id === 'address_1' && !getState().edit}
                    type="text"
                    ref="input"
                    id="{ opts.step }_{ opts.field_id }"
                    name="{ opts.step }[{opts.field_id}]"
                    class="form-control ve-input d-vis validate { isRequired() ? 'qc-required' : 'qc-not-required'} { opts.field.type } { opts.field_id }"
                    value="{ opts.riotValue }"
                    no-reorder
                    autocomplete="{ opts.field.autocomplete }"
                    placeholder={ getLanguage()[opts.step][opts.field.placeholder] }
                    onchange={ change }
                    style="width:75%; font-size:14px!important;"
                  />

                   <button if={opts.field_id === 'address_1' && opts.step === 'payment_address'} style='width:25%;' class="btn btn-autocomplete" type="button" id="auto_address_{ opts.step }">AUTO</button>
                   <button if={opts.field_id === 'address_1' && opts.step === 'shipping_address'} style='width:25%;' class="btn btn-autocomplete" type="button" id="auto_address_shipping">AUTO</button>
                </div>

               <div if={opts.field_id === 'address_1' && !getState().edit} id="auto_form_group_pay_{ opts.step }" class="input-group" style={ (opts.step === 'payment_address' || opts.step === 'shipping_address') ? 'display:flex;' : 'display:none;' }>
                  <input
                    if={opts.field_id === 'address_1' && !getState().edit}
                    type="text"
                    ref="input"
                    id="{ opts.step }_{ opts.field_id }_2"
                    name="{ opts.step }[{opts.field_id}]"
                    class="form-control ve-input d-vis validate { isRequired() ? 'qc-required' : 'qc-not-required'} { opts.field.type } { opts.field_id }"
                    value="{ opts.riotValue }"
                    no-reorder
                    autocomplete="{ opts.field.autocomplete }"
                    placeholder={ getLanguage()[opts.step][opts.field.placeholder] }
                    onchange={ change }
                    style="width:75%; font-size:14px!important;"
                  />
                  <button if={opts.field_id === 'address_1' && opts.step === 'payment_address'} style='width:25%;' class="btn btn-autocomplete" type="button" id="manual_address_{ opts.step }">MANUAL</button>
                  <button if={opts.field_id === 'address_1' && opts.step === 'shipping_address'} style='width:25%;' class="btn btn-autocomplete" type="button" id="manual_address_shipping">MANUAL</button>
                </div>

            <input if={getState().edit } 
                class="ve-input"
                type="text"
                placeholder={ getLanguage()[opts.step][opts.field.placeholder] }
                disabled=true
                />
            <div if={opts.error && isRequired()} class="ve-help ve-text-danger">{ getLanguage()[opts.step][opts.error] }</div>
        </div>
    </div>

    <div class="no-display" if={ (!isVisible() && getState().edit && typeof opts.field.display !== 'undefined') }>
        <label class="col-full" >{ getLanguage()[opts.step][opts.field.text] } <div class="ve-pull-right"><span class="ve-badge ve-badge--warning">{getLanguage().general.text_hidden}<span></div></label>
    </div>

    <script>
        this.mixin({store:ajax_quick_checkout_store});
        var tag = this;

        isVisible(){
            var field = tag.store.getConfig()[tag.opts.step].fields[tag.opts.field_id];

            for (var depend_field_id in field.depends) {
                
                var field_value = tag.store.getSession()[tag.opts.step][depend_field_id];

                for (var depend_field_value_id in field.depends[depend_field_id]){
                    var depend_field_value = field.depends[depend_field_id][depend_field_value_id].value

                    if(depend_field_value == field_value){
                        return (field.depends[depend_field_id][depend_field_value_id].display == 1)
                    }
                }

            }

            return tag.store.getConfig()[tag.opts.step].fields[tag.opts.field_id].display == 1;
        }

        isRequired(){
            var field = tag.store.getConfig()[tag.opts.step].fields[tag.opts.field_id];

            for (var depend_field_id in field.depends) {
                
                var field_value = tag.store.getSession()[tag.opts.step][depend_field_id];

                for (var depend_field_value_id in field.depends[depend_field_id]){
                    var depend_field_value = field.depends[depend_field_id][depend_field_value_id].value

                    if(depend_field_value == field_value){
                        return (field.depends[depend_field_id][depend_field_value_id].require == 1)
                    }
                }

            }

            return tag.store.getConfig()[tag.opts.step].fields[tag.opts.field_id].require == 1;
        }

        change(e){
            error = this.store.validate(e.currentTarget.value, this.opts.field.errors);
            this.store.dispatch(this.opts.step+'/error', { 'field_id' : this.opts.field_id, 'error': error});
            this.store.dispatch(this.opts.step+'/update', serializeJSON(e.currentTarget));
        }

        getStyle(){
            var field = tag.store.getState().config.guest[tag.opts.step].fields[tag.opts.field_id];
            return field.style;
        }

        initMask(){
            if(this.opts.field.mask && document.getElementById(this.opts.step + '_' + this.opts.field_id)){
                IMask(document.getElementById(this.opts.step + '_' + this.opts.field_id), this.opts.field.mask);
            }
        }

        switchAddressMode(isAuto) {
            var step = tag.opts.step;
            var manualForm = document.getElementById("manual_form_group_pay_" + step);
            var autoForm = document.getElementById("auto_form_group_pay_" + step);
            var manualInput = document.getElementById(step + "_address_1");
            var autoInput = document.getElementById(step + "_address_1_2");
            var setGoogleAutocomplete = step === 'payment_address'
                ? window.setPaymentAddressGoogleAutocomplete
                : window.setShippingAddressGoogleAutocomplete;

            if (isAuto) {
                if (manualInput && autoInput && manualInput.value && !autoInput.value) {
                    autoInput.value = manualInput.value;
                }
                if (autoForm) autoForm.style.display = "flex";
                if (manualForm) manualForm.style.display = "none";
                ['city', 'postcode', 'country_id', 'zone_id'].forEach(function(fieldId) {
                    var field = document.getElementById(step + '_' + fieldId);
                    if (!field) return;
                    field.disabled = false;
                    field.removeAttribute('disabled');
                });
                if (setGoogleAutocomplete) {
                    setGoogleAutocomplete(true);
                }
            } else {
                if (manualInput && autoInput && autoInput.value && !manualInput.value) {
                    manualInput.value = autoInput.value;
                }
                if (autoForm) autoForm.style.display = "none";
                if (manualForm) manualForm.style.display = "flex";
                if (setGoogleAutocomplete) {
                    setGoogleAutocomplete(false);
                }
            }
        }

        gbtnaddress(){
            var step = tag.opts.step;
            var btnAuto = document.getElementById(step === 'payment_address' ? 'auto_address_payment_address' : 'auto_address_shipping');
            var btnManual = document.getElementById(step === 'payment_address' ? 'manual_address_payment_address' : 'manual_address_shipping');

            if (btnAuto) {
                btnAuto.onclick = function() {
                    tag.switchAddressMode(true);
                };
            }

            if (btnManual) {
                btnManual.onclick = function() {
                    tag.switchAddressMode(false);
                };
            }
        }

        this.on('mount', function(){
            this.initMask();
            if (tag.opts.field_id === 'address_1' && (tag.opts.step === 'payment_address' || tag.opts.step === 'shipping_address')) {
                tag.gbtnaddress();
                tag.switchAddressMode(true);
            }
        });

        this.on('updated', function(){
            this.initMask();
            if (tag.opts.field_id === 'address_1' && (tag.opts.step === 'payment_address' || tag.opts.step === 'shipping_address')) {
                tag.gbtnaddress();
                var autoForm = document.getElementById("auto_form_group_pay_" + tag.opts.step);
                if (autoForm && autoForm.style.display !== 'none') {
                    tag.switchAddressMode(true);
                }
            }
        });
    </script>
</qc_field_text>
