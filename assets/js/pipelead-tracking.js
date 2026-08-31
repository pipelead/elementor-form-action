/**
 * Pipelead Form Action — rastreamento de origem (first-touch / last non-direct touch).
 *
 * Grava em cookie first-party (90 dias) a URL de entrada e o referrer externo,
 * para que a origem real do lead sobreviva à navegação interna e ao cache de página.
 *
 * Debug: abra o console do navegador e digite  Pipelead.debug()
 */
(function () {
    'use strict';

    var COOKIE = 'pipelead_trk';
    var MAX_AGE = 60 * 60 * 24 * 90; // 90 dias
    var VERSION = '0.1.0';
    var TRACKING_RE = /(^|[?&])(utm_[a-z]+|gclid|gbraid|wbraid|fbclid|msclkid|ttclid|ctwa_clid)=/i;

    function readCookie() {
        var m = document.cookie.match(new RegExp('(?:^|;\\s*)' + COOKIE + '=([^;]*)'));
        if (!m) {
            return null;
        }
        try {
            var v = JSON.parse(decodeURIComponent(m[1]));
            return v && typeof v === 'object' ? v : null;
        } catch (e) {
            return null;
        }
    }

    function writeCookie(data) {
        var value = encodeURIComponent(JSON.stringify(data));
        var attrs = '; path=/; max-age=' + MAX_AGE + '; SameSite=Lax';
        if (location.protocol === 'https:') {
            attrs += '; Secure';
        }
        document.cookie = COOKIE + '=' + value + attrs;
        return readCookie() !== null;
    }

    function normalizeHost(host) {
        return String(host || '').toLowerCase().replace(/^www\./, '');
    }

    function externalReferrer() {
        var ref = document.referrer;
        if (!ref) {
            return '';
        }
        try {
            var host = normalizeHost(new URL(ref).hostname);
            if (!host || host === normalizeHost(location.hostname)) {
                return '';
            }
            return ref.slice(0, 2000);
        } catch (e) {
            return '';
        }
    }

    function touch(ref) {
        return { u: location.href.slice(0, 2000), r: ref, t: Math.floor(Date.now() / 1000) };
    }

    var cookieOk = null;

    function capture() {
        var data = readCookie() || {};
        var extRef = externalReferrer();
        var hasTracking = TRACKING_RE.test(location.search);
        var changed = false;

        // First-touch: gravado uma única vez, nunca sobrescrito.
        // Só entra referrer EXTERNO — nunca uma página do próprio site.
        if (!data.ft) {
            data.ft = touch(extRef);
            changed = true;
        }

        // Last non-direct touch: atualizado sempre que o pageview traz um sinal
        // de origem real (referrer externo ou parâmetro de campanha/click id).
        if (extRef || hasTracking) {
            data.lt = touch(extRef);
            changed = true;
        }

        cookieOk = changed ? writeCookie(data) : readCookie() !== null;
        return data;
    }

    capture();

    function fmt(t) {
        if (!t) {
            return null;
        }
        return {
            url: t.u,
            referrer: t.r || '(vazio)',
            quando: t.t ? new Date(t.t * 1000).toLocaleString() : '?'
        };
    }

    var api = {
        version: VERSION,

        /** Dados crus do cookie de rastreamento. */
        data: function () {
            return readCookie();
        },

        /** O que o plugin vai enviar como origem no próximo submit. */
        payloadPreview: function () {
            var d = readCookie() || {};
            var best = d.lt || d.ft || null;
            return {
                current_uri: best ? best.u : location.href,
                referrer_uri: best ? best.r || '' : '',
                page_uri: location.href,
                first_touch_url: d.ft ? d.ft.u : null,
                first_touch_referrer: d.ft ? d.ft.r || null : null
            };
        },

        /** Limpa o cookie de rastreamento (útil para testar). */
        reset: function () {
            document.cookie = COOKIE + '=; path=/; max-age=0';
            cookieOk = null;
            console.info('[Pipelead] cookie ' + COOKIE + ' removido. Recarregue a página para capturar de novo.');
        },

        /** Relatório completo no console. */
        debug: function () {
            var d = readCookie();
            console.group('%c Pipelead Form Action v' + VERSION + ' ', 'background:#149494;color:#fff;border-radius:3px');
            console.log('Plugin rodando: ✅');
            console.log('Cookie (' + COOKIE + '): ' + (d ? '✅ presente' : cookieOk === false ? '❌ não consegui gravar (cookies bloqueados?)' : '❌ ausente'));
            if (d && d.ft) {
                console.log('First-touch (primeira visita):');
                console.table(fmt(d.ft));
            }
            if (d && d.lt) {
                console.log('Last non-direct touch (último acesso com origem identificável):');
                console.table(fmt(d.lt));
            }
            var params = {};
            var found = false;
            new URLSearchParams(location.search).forEach(function (v, k) {
                if (/^(utm_|gclid|gbraid|wbraid|fbclid|msclkid|ttclid|ctwa_clid)/i.test(k)) {
                    params[k] = v;
                    found = true;
                }
            });
            console.log('Parâmetros de origem na URL atual: ' + (found ? '✅' : '— nenhum'));
            if (found) {
                console.table(params);
            }
            console.log('Referrer desta página: ' + (document.referrer || '(vazio)') + (externalReferrer() ? '  → externo ✅' : '  → interno/vazio'));
            console.log('No próximo submit o plugin envia:');
            console.table(api.payloadPreview());
            console.groupEnd();
            return '✅ Pipelead ok';
        }
    };

    if (!window.Pipelead) {
        window.Pipelead = api;
    }
})();
