/**
 * TikTok Pixel Tracking Script
 * Pixel ID: D4SG6QRC77U501MAOIV0
 */

// TikTok Pixel Base Code
!function (w, d, t) {
    w.TiktokAnalyticsObject = t;
    var ttq = w[t] = w[t] || [];
    ttq.methods = ["page", "track", "identify", "instances", "debug", "on", "off", "once", "ready", "alias", "group", "enableCookie", "disableCookie", "holdConsent", "revokeConsent", "grantConsent"];
    ttq.setAndDefer = function (t, e) {
        t[e] = function () {
            t.push([e].concat(Array.prototype.slice.call(arguments, 0)))
        }
    };
    for (var i = 0; i < ttq.methods.length; i++) ttq.setAndDefer(ttq, ttq.methods[i]);
    ttq.instance = function (t) {
        for (var e = ttq._i[t] || [], n = 0; n < ttq.methods.length; n++) ttq.setAndDefer(e, ttq.methods[n]);
        return e
    };
    ttq.load = function (e, n) {
        var r = "https://analytics.tiktok.com/i18n/pixel/events.js", o = n && n.partner;
        ttq._i = ttq._i || {};
        ttq._i[e] = [];
        ttq._i[e]._u = r;
        ttq._t = ttq._t || {};
        ttq._t[e] = +new Date;
        ttq._o = ttq._o || {};
        ttq._o[e] = n || {};
        var a = document.createElement("script");
        a.type = "text/javascript";
        a.async = !0;
        a.src = r + "?sdkid=" + e + "&lib=" + t;
        var s = document.getElementsByTagName("script")[0];
        s.parentNode.insertBefore(a, s);
    };

    // Inicializa o pixel com o ID fornecido
    ttq.load('D4SG6QRC77U501MAOIV0');
    ttq.page();
}(window, document, 'ttq');

/**
 * Helper functions para tracking de eventos
 */
const TikTokPixel = {
    // Track PageView (já chamado automaticamente pelo ttq.page())
    pageView: function () {
        if (typeof ttq !== 'undefined') {
            ttq.page();
        }
    },

    // Track ViewContent - quando usuário vê um produto
    viewContent: function (contentId, contentName, price, currency = 'BRL') {
        if (typeof ttq !== 'undefined') {
            ttq.track('ViewContent', {
                content_type: 'product',
                content_id: contentId,
                content_name: contentName,
                value: price,
                currency: currency
            });
        }
    },

    // Track AddToCart - quando usuário adiciona ao carrinho
    addToCart: function (contentId, contentName, price, quantity = 1, currency = 'BRL') {
        if (typeof ttq !== 'undefined') {
            ttq.track('AddToCart', {
                content_type: 'product',
                content_id: contentId,
                content_name: contentName,
                quantity: quantity,
                value: price * quantity,
                currency: currency
            });
        }
    },

    // Track InitiateCheckout - quando usuário inicia o checkout
    initiateCheckout: function (value, contents = [], currency = 'BRL') {
        if (typeof ttq !== 'undefined') {
            ttq.track('InitiateCheckout', {
                content_type: 'product',
                contents: contents,
                value: value,
                currency: currency
            });
        }
    },

    // Track CompletePayment - quando pagamento é iniciado/completado
    completePayment: function (value, contents = [], currency = 'BRL') {
        if (typeof ttq !== 'undefined') {
            ttq.track('CompletePayment', {
                content_type: 'product',
                contents: contents,
                value: value,
                currency: currency
            });
        }
    },

    // Track Purchase - confirmação de compra
    purchase: function (value, contents = [], orderId = null, currency = 'BRL') {
        if (typeof ttq !== 'undefined') {
            const eventData = {
                content_type: 'product',
                contents: contents,
                value: value,
                currency: currency
            };
            if (orderId) {
                eventData.order_id = orderId;
            }
            ttq.track('Purchase', eventData);
        }
    }
};

// Exporta para uso global
window.TikTokPixel = TikTokPixel;

console.log('[TikTok Pixel] Initialized with ID: D4SG6QRC77U501MAOIV0');
