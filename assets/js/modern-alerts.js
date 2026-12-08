/**
 * V-Commerce — Modern Alert System
 * -----------------------------------------------------------------------------
 * Replaces the browser's native alert() boxes (which users have learned to
 * click past without reading) with one clean, consistent SweetAlert2 dialog.
 *
 * What this file does:
 *   1. Injects the shared .vc-swal-* styling (soft card, pill buttons,
 *      blurred backdrop) so every dialog in the system looks the same.
 *   2. Wraps Swal.fire() so ALL existing Swal calls inherit those defaults
 *      unless a call site explicitly overrides them.
 *   3. Routes legacy window.alert(...) calls through the modern dialog,
 *      picking a sensible icon/title from the message wording. This upgrades
 *      every historical alert() in the codebase without editing each page.
 *   4. Exposes window.AppAlert — the preferred API for new code:
 *        AppAlert.success(msg) / .error(msg) / .warning(msg) / .info(msg)
 *        AppAlert.confirm({ title, text, confirmText, cancelText, icon })
 *
 * window.confirm() is deliberately NOT overridden: dozens of links use
 * `onclick="return confirm(...)"` as a synchronous navigation guard, and an
 * async dialog cannot honour that contract. Use AppAlert.confirm() instead.
 */
(function () {
    'use strict';

    /* ------------------------------------------------------------------ */
    /* 1. Styles                                                           */
    /* ------------------------------------------------------------------ */
    var css = [
        '.swal2-backdrop-show{backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}',
        '.vc-swal-popup{border-radius:20px!important;padding:1.9rem 1.75rem 1.6rem!important;',
        'font-family:inherit;box-shadow:0 24px 60px rgba(15,23,42,.22)!important;border:1px solid #eef2f7}',
        '.vc-swal-title{font-size:1.32rem!important;font-weight:700!important;color:#0f172a!important;',
        'padding:0!important;margin:0 0 .35rem!important;line-height:1.35}',
        '.vc-swal-html{color:#52627a!important;font-size:.95rem!important;line-height:1.6!important;',
        'padding:0!important;margin:0!important}',
        '.vc-swal-actions{margin-top:1.5rem!important;gap:.6rem!important}',
        '.vc-swal-confirm{border-radius:999px!important;padding:.62rem 1.7rem!important;',
        'font-size:.93rem!important;font-weight:600!important;box-shadow:0 6px 16px rgba(23,111,184,.28)!important;',
        'transition:transform .15s ease,box-shadow .15s ease}',
        '.vc-swal-confirm:hover{transform:translateY(-1px)}',
        '.vc-swal-cancel{border-radius:999px!important;padding:.62rem 1.5rem!important;font-size:.93rem!important;',
        'font-weight:600!important;background:#eef2f7!important;color:#334155!important;box-shadow:none!important}',
        '.vc-swal-cancel:hover{background:#e2e8f0!important}',
        '.vc-swal-deny{border-radius:999px!important;padding:.62rem 1.5rem!important;font-size:.93rem!important;',
        'font-weight:600!important;background:#176fb8!important;color:#fff!important;box-shadow:0 6px 16px rgba(23,111,184,.28)!important}',
        '.vc-swal-icon{margin:0 auto 1.1rem!important}',
        '.vc-swal-timer{height:4px!important;border-radius:99px!important;background:#176fb8!important}',
        '.vc-swal-popup.swal2-icon-warning{border-top:6px solid #f59e0b}',
        '.vc-swal-popup.swal2-icon-error{border-top:6px solid #dc2626}',
        '.vc-swal-popup.swal2-icon-success{border-top:6px solid #16a34a}',
        '.vc-swal-popup.swal2-icon-info{border-top:6px solid #176fb8}',
        '.vc-swal-popup.swal2-icon-question{border-top:6px solid #176fb8}'
    ].join('');

    var styleEl = document.createElement('style');
    styleEl.id = 'vc-modern-alerts-css';
    styleEl.textContent = css;
    (document.head || document.documentElement).appendChild(styleEl);

    /* ------------------------------------------------------------------ */
    /* 2. Shared defaults + Swal.fire wrapper                              */
    /* ------------------------------------------------------------------ */
    function modernDefaults() {
        return {
            width: '26rem',
            padding: '0',
            backdrop: 'rgba(15,23,42,.48)',
            allowOutsideClick: true,
            buttonsStyling: false,
            confirmButtonColor: '#176fb8',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'OK',
            customClass: {
                popup: 'vc-swal-popup',
                title: 'vc-swal-title',
                htmlContainer: 'vc-swal-html',
                actions: 'vc-swal-actions',
                confirmButton: 'vc-swal-confirm',
                denyButton: 'vc-swal-deny',
                cancelButton: 'vc-swal-cancel',
                icon: 'vc-swal-icon',
                timerProgressBar: 'vc-swal-timer'
            }
        };
    }

    var hasSwal = typeof window.Swal !== 'undefined';
    var originalFire = hasSwal ? window.Swal.fire.bind(window.Swal) : null;

    function mergeFireArgs(args) {
        var merged = modernDefaults();
        var opts = {};

        if (args.length === 1 && args[0] && typeof args[0] === 'object') {
            opts = args[0];
        } else if (args.length >= 2) {
            // Legacy Swal.fire(title, text, icon) signature
            opts = { title: args[0], text: args[1], icon: args[2] };
        } else if (args.length === 1) {
            opts = { title: args[0] };
        }

        var out = Object.assign({}, merged, opts);
        out.customClass = Object.assign({}, merged.customClass, opts.customClass || {});
        return out;
    }

    if (hasSwal && !window.Swal.__vcModernWrapped) {
        window.Swal.fire = function () {
            return originalFire(mergeFireArgs(Array.prototype.slice.call(arguments)));
        };
        window.Swal.__vcModernWrapped = true;
    }

    function fire(opts) {
        if (!hasSwal) {
            // Last-resort fallback if the SweetAlert bundle failed to load.
            window.__vcNativeAlert(opts && (opts.text || opts.title) ? (opts.text || opts.title) : '');
            return Promise.resolve({ isConfirmed: true });
        }
        return window.Swal.fire(opts);
    }

    /* ------------------------------------------------------------------ */
    /* 3. AppAlert — preferred API for new code                            */
    /* ------------------------------------------------------------------ */
    window.AppAlert = {
        show: function (opts) { return fire(opts || {}); },

        success: function (msg, title) {
            return fire({
                icon: 'success',
                title: title || 'Success',
                text: msg || '',
                timer: 2400,
                timerProgressBar: true,
                showConfirmButton: false
            });
        },

        error: function (msg, title) {
            return fire({ icon: 'error', title: title || 'Something went wrong', text: msg || '' });
        },

        warning: function (msg, title) {
            return fire({ icon: 'warning', title: title || 'Please check', text: msg || '' });
        },

        info: function (msg, title) {
            return fire({ icon: 'info', title: title || 'Notice', text: msg || '' });
        },

        /**
         * Async confirmation. Resolves with the full Swal result:
         *   AppAlert.confirm({...}).then(function (res) { if (res.isConfirmed) { ... } });
         */
        confirm: function (opts) {
            opts = opts || {};
            return fire({
                icon: opts.icon || 'question',
                title: opts.title || 'Are you sure?',
                text: opts.text || '',
                html: opts.html || undefined,
                showCancelButton: true,
                confirmButtonText: opts.confirmText || 'Yes, continue',
                cancelButtonText: opts.cancelText || 'Cancel',
                confirmButtonColor: opts.confirmColor || '#176fb8',
                reverseButtons: !!opts.reverseButtons
            });
        }
    };

    /* ------------------------------------------------------------------ */
    /* 4. Native alert() → modern dialog                                   */
    /* ------------------------------------------------------------------ */
    if (!window.__vcNativeAlert) {
        window.__vcNativeAlert = window.alert ? window.alert.bind(window) : function () {};
    }

    function inferStyle(raw) {
        var text = String(raw == null ? '' : raw);
        // Strip leading decorative emoji/symbols some legacy messages carry (e.g. "⚠️ Error: ...")
        text = text.replace(/^\s*[\u2600-\u27BF\uFE0F\u200D]+\s*/u, '').trim() || text;

        if (/please (select|fill|enter|choose|provide|add|specify)|at least one|is required|are required|must (be|have|contain|enter)|no items|expired|warning|not enough/i.test(text)) {
            return { icon: 'warning', title: 'Please check', text: text };
        }
        if (/\b(error|failed|failure|unable|could not|cannot|invalid|not found|denied|exception)\b/i.test(text)) {
            return { icon: 'error', title: text.length <= 60 && !/\s{2,}/.test(text) ? undefined : 'Something went wrong', text: text };
        }
        if (/success|saved|created|updated|registered|completed|done|recorded|generated|booked|dispatched|processed/i.test(text)) {
            return { icon: 'success', title: 'Success', text: text };
        }
        return { icon: 'info', title: undefined, text: text };
    }

    window.alert = function (message) {
        if (!hasSwal) {
            window.__vcNativeAlert(message);
            return;
        }
        var style = inferStyle(message);
        fire({
            icon: style.icon,
            title: style.title,
            text: style.text,
            confirmButtonText: 'OK'
        });
    };
})();
