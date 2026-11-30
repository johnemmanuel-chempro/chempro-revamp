/**
 *   Cart Model
 */

(function() {

    this.subscribe('cart/update', function(data) {

        clearTimeout(this.cart_timer);
        const version = this.getState().opencart_version;
        if (version > '4.0.1.1') {
            var url = 'extension/ajax_quick_checkout/ajax_quick_checkout/cart.update';
        } else {
            var url = 'extension/ajax_quick_checkout/ajax_quick_checkout/cart|update';
        }
        this.cart_timer = setTimeout(function() {
            this.send(url, data, function(json) {
                if (json && json.notifications && typeof json.notifications === 'object') {
                    this.state.notifications = json.notifications;
                    delete json.notifications;
                }
                this.setState(json);
                this.dispatch('setting/updateCommon', json);
            }.bind(this));
        }.bind(this), 500);
    });

    this.subscribe('cart/update_option', function(data) {

        clearTimeout(this.cart_timer);
        const version = this.getState().opencart_version;
        if (version > '4.0.1.1') {
            var url = 'extension/ajax_quick_checkout/ajax_quick_checkout/cart.update';
        } else {
            var url = 'extension/ajax_quick_checkout/ajax_quick_checkout/cart|update';
        }
        this.cart_timer = setTimeout(function() {
            this.send(url, data, function(json) {
                if (json && json.notifications && typeof json.notifications === 'object') {
                    this.state.notifications = json.notifications;
                    delete json.notifications;
                }
                this.setState(json);
                this.updateState(['session', 'cart'],json.session.cart);
                this.dispatch('setting/updateCommon', json);
            }.bind(this));
        }.bind(this), 10);
    });

    this.subscribe('cart/edit', function(data) {
        this.setState(data);
    });
})(qc);
