/* No build step: WooCommerce provides the filter registry and WordPress provides React. */
(function () {
    'use strict';
    var fbdBlocks = window.wc && window.wc.blocksCheckout;
    var fbdWP = window.wp;
    if (!fbdBlocks || !fbdWP || !fbdWP.element || !fbdWP.plugins) {
        return;
    }

    function fbdDisplay(extensions, args) {
        var item = args && args.cartItem;
        var data = item && item.extensions ? item.extensions.fbd_trade : null;
        data = data || (extensions && extensions.fbd_trade);
        return !!(data && data.free_display);
    }

    fbdBlocks.registerCheckoutFilters('fbd-trade', {
        showRemoveItemLink: function (value, extensions, args) {
            return fbdDisplay(extensions, args) ? false : value;
        },
        itemName: function (value, extensions, args) {
            return fbdDisplay(extensions, args)
                ? fbdWP.i18n.__('Free counter display unit', 'fbd-trade')
                : value;
        }
    });

    // WooCommerce's OrderMeta slot is shared by the cart and checkout summary.
    var fbdSlot = fbdBlocks.OrderMeta || fbdBlocks.ExperimentalOrderMeta;
    if (!fbdSlot) {
        return;
    }
    var fbdCreate = fbdWP.element.createElement;
    function fbdProgress(props) {
        var extensions = props.extensions || (props.cart && props.cart.extensions) || {};
        var data = extensions.fbd_trade || {};
        var messages = Array.isArray(data.messages) ? data.messages : [];
        if (!messages.length) {
            return null;
        }
        // Text children are escaped by React. Progress re-renders with each Store API response.
        return fbdCreate('div', {className: 'fbd-cart-progress', role: 'status', 'aria-live': 'polite'},
            messages.map(function (message, index) {
                return fbdCreate('p', {key: index}, message);
            })
        );
    }
    fbdWP.plugins.registerPlugin('fbd-trade', {
        scope: 'woocommerce-checkout',
        render: function () {
            return fbdCreate(fbdSlot, null, fbdCreate(fbdProgress));
        }
    });
}());
