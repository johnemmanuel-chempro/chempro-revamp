/**
 *   ShippingAddress Model
 */

(function() {

    this.subscribe('shipping_address/update', function(data) {
        const version = this.getState().opencart_version;
        if (version > '4.0.1.1') {
            var url = 'extension/ajax_quick_checkout/ajax_quick_checkout/shipping_address.update';
        } else {
            var url = 'extension/ajax_quick_checkout/ajax_quick_checkout/shipping_address|update';
        }
        clearTimeout(this.payment_address_timer);

        this.setState({ 'session': data }, false);
        var data_to_update = {
            session: {
                shipping_address: this.getSession().shipping_address,
            }
        };

       

        this.payment_address_timer = setTimeout(function() {
            this.send(url, data_to_update, function(json) {
                if (json?.session?.shipping_methods !== undefined) {
                    this.updateState(['session', 'shipping_methods'], json?.session?.shipping_methods, false);
                }
                if (json?.session?.payment_methods !== undefined) {
                    this.updateState(['session', 'payment_methods'], json?.session?.payment_methods, false);
                }
                this.setState(json);
                this.setChange(this.getState());
                if(this.getState().session.shipping_address.country_id != 13 && this.getState().session.number_of_dangerous_goods > 0){
                    Swal.fire({
                        title: 'Restricted Shipping',
                        html: '<p style="letter-spacing:1; font-size: 16px;"> Sorry, As your shopping cart contains a dangerous good/s. There are no available shipping methods. Please remove this item/s from your cart or contact our customer care centre for further assistance </p>',
                        icon: 'warning',
                        iconColor: '#dc3545',
                         width: '400px'
                    })
                }
            }.bind(this));
        }, 20);

    });

    //show/hide shipping address immediately
    /* this.subscribe('payment_address/update', function(data) {
        var state = this.getState();
        if (data.payment_address.shipping_address && state.session.has_shipping) {
            if (data.payment_address.shipping_address == 1) {
                this.updateState(['config', this.getAccount(), 'shipping_address', 'display'], 0);
            } else {
                this.updateState(['config', this.getAccount(), 'shipping_address', 'display'], 1);
            }
        } else if (!state.session.has_shipping) {
            this.updateState(['config', this.getAccount(), 'shipping_address', 'display'], 0);
        }
    }); */

    this.subscribe('shipping_address/edit', function(data) {
        this.setState(data);
    });

})(qc);