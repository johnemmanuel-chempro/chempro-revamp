<qc_shipping_address_setting>
    <!-- Nav Settings -->
    <qc_step_setting 
    if={getState().edit} 
    setting_id={setting_id}
    step="shipping_address">
        <label 
        class="ve-btn ve-btn--default { (getConfig().shipping_address.display == 1) ? 'active' : ''}" 
        for="shipping_address_display" 
        onclick="{parent.editCheckbox}">
            <input 
            name="config[{getAccount()}][shipping_address][display]" 
            type="hidden" 
            value="0">
            <input 
            name="config[{getAccount()}][shipping_address][display]" 
            id="shipping_address_display" 
            type="checkbox" 
            value="1" 
            checked={ (getConfig().shipping_address.display == 1) }>
            <i class="fa fa-eye"></i>
        </label>
    </qc_step_setting>

    <!-- Sidebar Settings -->
    <qc_setting 
    if={getState().edit} 
    setting_id={setting_id}
    title={getLanguage().shipping_address.heading_title}>
        <div class="ve-editor__setting__content__section">
            <div class="ve-field">
                <label class="ve-label">{getLanguage().general.text_display}</label>
                <table class="ve-table ve-table--bordered">
                    <thead>
                        <tr>
                            <th>{getLanguage().general.text_guest}</th>
                            <th>{getLanguage().general.text_register}</th>
                            <th>{getLanguage().general.text_logged}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><qc_switcher 
                                onclick="{parent.edit}" 
                                name="config[guest][shipping_address][display]" 
                                data-label-text="Enabled" 
                                value={ getState().config.guest.shipping_address.display } 
                            /></td>
                            <td><qc_switcher 
                                onclick="{parent.edit}" 
                                name="config[register][shipping_address][display]" 
                                data-label-text="Enabled" 
                                value={ getState().config.register.shipping_address.display } 
                            /></td>
                            <td><qc_switcher 
                                onclick="{parent.edit}" 
                                name="config[logged][shipping_address][display]" 
                                data-label-text="Enabled" 
                                value={ getState().config.logged.shipping_address.display } 
                            /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="ve-field">
                <label class="ve-label">{getLanguage().general.text_style}</label>
                <br/>
                <div class="ve-btn-group" data-toggle="buttons">

                    <label class="ve-btn ve-btn--white { getState().config.guest.shipping_address.style == 'clear' ? 'active' : '' }" onclick="{parent.editStyle}" >
                        <input name="config[guest][shipping_address][style]" type="checkbox" value="clear" checked={ (getState().config.guest.shipping_address.style == 'clear') }> 
                        <i class="fa fa-window-minimize"></i>
                    </label>

                    <label class="ve-btn ve-btn--white { getState().config.guest.shipping_address.style == 'card' ? 'active' : '' }" onclick="{parent.editStyle}" >
                        <input name="config[guest][shipping_address][style]" type="checkbox" value="card" checked={ (getState().config.guest.shipping_address.style == 'card') }> 
                        <i class="fa fa-window-maximize"></i>
                    </label>
                    <input type="hidden" name="config[guest][shipping_address][style]" value={getState().config.guest.shipping_address.style}/>
                </div>
            </div>
            <div class="ve-field">
                <label class="ve-label">{getLanguage().general.text_title}</label>
                <div class="ve-input-group">
                    <span class="ve-input-group__addon">
                        <img src="{getLanguage().general.img}">
                    </span>
                    <input onchange="{parent.edit}" type="text" class="ve-input" name="language[shipping_address][heading_title]" value={ getLanguage().shipping_address.heading_title } />
                </div>
            </div>
            <div class="ve-field">
                <label class="ve-label">{getLanguage().general.text_description}</label>
                <div class="ve-input-group">
                    <span class="ve-input-group__addon">
                        <img src="{getLanguage().general.img}">
                    </span>
                    <input onchange="{parent.edit}" type="text" class="ve-input" name="language[shipping_address][text_description]" value={ getLanguage().shipping_address.text_description } />
                </div>
            </div>
            <div class="ve-field">
                <label class="ve-label">{getLanguage().general.text_logged} {getLanguage().shipping_address.text_address_style}</label>
                <br/>
                <div class="ve-btn-group" data-toggle="buttons">

                    <label class="ve-btn ve-btn--white { getState().config.guest.shipping_address.address_style == 'radio' ? 'active' : '' }" onclick="{parent.editAddressStyle}" >
                        <input name="config[guest][shipping_address][address_style]" type="checkbox" value="radio" checked={ (getState().config.guest.shipping_address.address_style == 'radio') }> 
                        {getLanguage().general.entry_radio} 
                    </label>

                    <label class="ve-btn ve-btn--white { getState().config.guest.shipping_address.address_style == 'select' ? 'active' : '' }" onclick="{parent.editAddressStyle}" >
                        <input name="config[guest][shipping_address][address_style]" type="checkbox" value="select" checked={ (getState().config.guest.shipping_address.address_style == 'select') }> 
                        {getLanguage().general.entry_select} 
                    </label>
                    <input type="hidden" name="config[guest][shipping_address][address_style]" value={getState().config.guest.shipping_address.address_style}/>
                </div>
            </div>
        </div>
    </qc_setting>
    <script>
        this.mixin({store:ajax_quick_checkout_store});
        this.setting_id = 'qc_shipping_address_setting';

        var tag = this;

        tag.fields = this.store.getFieldIds('shipping_address');

        var initFieldSortable = false;

        updateFields(){
            tag.fields = this.store.getFieldIds('shipping_address');
            this.store.render();
        }

        editCheckbox(e){
            e.currentTarget.querySelector('input[type=checkbox]').checked = !e.currentTarget.querySelector('input[type=checkbox]').checked;
            this.store.dispatch('setting/edit', serializeJSON(tag.root.querySelector('.step-setting')));
            initFieldSortable = true;
        }

        editAddressStyle(e){
            var data = serializeJSON(document.getElementById(tag.setting_id).getElementsByTagName('form'));
            data.config.guest.shipping_address.address_style = e.currentTarget.getElementsByTagName('input')[0].value;
            e.currentTarget.parentNode.querySelector('input[type="hidden"]').value = e.currentTarget.getElementsByTagName('input')[0].value;
            this.store.dispatch('setting/edit', data);
        }

        editStyle(e){
            var data = serializeJSON(document.getElementById(tag.setting_id).getElementsByTagName('form'));
            data.config.guest.shipping_address.style = e.currentTarget.getElementsByTagName('input')[0].value;
            e.currentTarget.parentNode.querySelector('input[type="hidden"]').value = e.currentTarget.getElementsByTagName('input')[0].value;
            this.store.dispatch('setting/edit', data);
        }

        edit(e){
            this.store.dispatch('setting/edit', serializeJSON(document.getElementById(tag.setting_id).getElementsByTagName('form')));
        }

        this.on('updated', function(){
            if(initFieldSortable){
                setTimeout(function(){
                    tag.store.initFieldSortable('shipping_address');
                    initFieldSortable = false;
                }, 300);
                
            }
        })
    </script>
</qc_shipping_address_setting>