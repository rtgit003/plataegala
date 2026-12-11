/*!
 * PlataEgala cookie banner — egov design system (modal + overlay).
 *
 * Saves the user's choice in a cookie (read by both PHP and JS) and pushes
 * Google Consent Mode v2 updates through gtag() when Site Kit is present.
 * Other scripts can listen for the `plataegala:consent` CustomEvent to gate
 * their behavior.
 */
(function () {
    'use strict';

    var cfg = window.PE_COOKIE || {};
    var COOKIE = cfg.cookieName || 'plataegala_cookie_consent';
    var TTL_DAYS = cfg.ttlDays || 365;

    var DEFAULT_MAP = {
        statistics: ['analytics_storage'],
        functional: ['functionality_storage', 'security_storage'],
        preferences: ['personalization_storage']
    };

    function getMap() {
        return (window._googlesitekitConsentCategoryMap && typeof window._googlesitekitConsentCategoryMap === 'object')
            ? window._googlesitekitConsentCategoryMap
            : DEFAULT_MAP;
    }

    function writeCookie(value) {
        var d = new Date();
        d.setTime(d.getTime() + TTL_DAYS * 24 * 60 * 60 * 1000);
        var parts = [
            COOKIE + '=' + encodeURIComponent(JSON.stringify(value)),
            'expires=' + d.toUTCString(),
            'path=/',
            'SameSite=Lax'
        ];
        if (location.protocol === 'https:') parts.push('Secure');
        document.cookie = parts.join('; ');
    }

    function pushConsent(categories) {
        if (typeof window.gtag !== 'function') return;
        var map = getMap();
        var signals = {};
        Object.keys(map).forEach(function (cat) {
            var granted = categories.indexOf(cat) !== -1;
            (map[cat] || []).forEach(function (sig) {
                signals[sig] = granted ? 'granted' : 'denied';
            });
        });
        try { window.gtag('consent', 'update', signals); } catch (e) {}
    }

    function dispatch(categories) {
        try {
            window.dispatchEvent(new CustomEvent('plataegala:consent', {
                detail: { categories: categories.slice() }
            }));
        } catch (e) {}
    }

    function recordOutcome(decision, picked) {
        if (!window.plataegalaStats) return;
        window.plataegalaStats.send('consent', decision);
        if (decision === 'partial') {
            if (picked.indexOf('functional') !== -1) window.plataegalaStats.send('consent', 'cat_functional');
            if (picked.indexOf('statistics') !== -1) window.plataegalaStats.send('consent', 'cat_statistics');
        }

        // GDPR proof-of-consent log — separate endpoint with full payload.
        try {
            var b = new FormData();
            b.append('action',     'plataegala_consent_log');
            b.append('nonce',      window.plataegalaStats.nonce);
            b.append('decision',   decision);
            b.append('categories', picked.join(','));
            b.append('url',        location.href);
            fetch(window.plataegalaStats.url, {
                method: 'POST', credentials: 'same-origin', body: b, keepalive: true
            });
        } catch (e) {}
    }

    function save(categories, decision) {
        var unique = ['necessary'];
        categories.forEach(function (c) { if (unique.indexOf(c) === -1) unique.push(c); });
        writeCookie({ v: 1, categories: unique, ts: Math.floor(Date.now() / 1000) });
        pushConsent(unique);
        dispatch(unique);
        recordOutcome(decision, unique);
    }

    document.addEventListener('DOMContentLoaded', function () {
        var overlay = document.getElementById('plataegala-cookie-overlay');
        var banner  = document.getElementById('plataegala-cookie-banner');
        if (!overlay || !banner) return;

        var previouslyFocused = null;

        function focusable() {
            return banner.querySelectorAll(
                'button, [href], input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])'
            );
        }

        function trapFocus(e) {
            if (e.key !== 'Tab') return;
            var items = focusable();
            if (!items.length) return;
            var first = items[0];
            var last  = items[items.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }

        function show() {
            previouslyFocused = document.activeElement;
            overlay.classList.add('is-visible');
            overlay.setAttribute('aria-hidden', 'false');
            document.body.classList.add('has-cookie-banner');
            document.addEventListener('keydown', trapFocus);
            // Move focus into the dialog (a11y).
            setTimeout(function () {
                var first = focusable()[0];
                if (first) first.focus();
            }, 50);
        }
        function hide() {
            overlay.classList.remove('is-visible');
            overlay.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('has-cookie-banner');
            banner.classList.remove('is-prefs-open');
            document.removeEventListener('keydown', trapFocus);
            // Restore focus to whatever was active before opening.
            if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
                try { previouslyFocused.focus(); } catch (e) {}
            }
        }
        function openPrefs()    { banner.classList.add('is-prefs-open'); }
        function closePrefs()   { banner.classList.remove('is-prefs-open'); }

        function pickedCategories() {
            var checked = banner.querySelectorAll('.plataegala-cookie-toggle input[type="checkbox"]:checked');
            return Array.prototype.map.call(checked, function (cb) { return cb.dataset.category; });
        }

        banner.addEventListener('click', function (e) {
            var btn = e.target.closest && e.target.closest('[data-action]');
            if (!btn) return;
            var act = btn.getAttribute('data-action');

            if (act === 'accept') {
                save(['necessary', 'functional', 'statistics'], 'accepted_all');
                hide();
            } else if (act === 'reject') {
                save(['necessary'], 'rejected_all');
                hide();
            } else if (act === 'prefs') {
                openPrefs();
            } else if (act === 'collapse') {
                closePrefs();
            } else if (act === 'save') {
                var picked = pickedCategories();
                // Detect the real intent — if all optional categories are
                // selected this is effectively "accept all"; if none, it's
                // "reject all"; otherwise truly partial.
                var optional = ['functional', 'statistics'];
                var hasAll  = optional.every(function (c) { return picked.indexOf(c) !== -1; });
                var hasNone = optional.every(function (c) { return picked.indexOf(c) === -1; });
                var decision = hasAll ? 'accepted_all' : (hasNone ? 'rejected_all' : 'partial');
                save(picked, decision);
                hide();
            }
        });

        // Block clicks/keys outside the modal while it is open (overlay
        // already blocks pointer-events, but trap focus + ESC explicitly).
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                // Do nothing — user must pick an option.
                e.stopPropagation();
            }
        });

        // Floating reopen button — show the banner again so the user can
        // change/withdraw their consent at any time.
        var fab = document.getElementById('plataegala-cookie-fab');
        if (fab) {
            fab.addEventListener('click', function () {
                show();
                openPrefs();
            });
        }

        // Re-sync gtag on subsequent page loads when a decision already exists.
        if (cfg.set && Array.isArray(cfg.categories)) {
            pushConsent(cfg.categories);
            dispatch(cfg.categories);
        }

        // If the banner is server-rendered as visible (first visit), wire up
        // focus trap and move focus into the dialog.
        if (overlay.classList.contains('is-visible')) {
            document.body.classList.add('has-cookie-banner');
            document.addEventListener('keydown', trapFocus);
            setTimeout(function () {
                var first = focusable()[0];
                if (first) first.focus();
            }, 60);
        }
    });
})();
