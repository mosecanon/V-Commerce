/**
 * V-Commerce — Modern Alert System (single source of truth for ALL popups)
 * -----------------------------------------------------------------------------
 * Every notification in the system renders through the one modern SweetAlert2
 * design (.vc-swal-* styles below) — no native browser boxes, no Bootstrap
 * toasts, no Toastr.
 *
 * What this file provides:
 *   1. Shared .vc-swal-* styling (soft card, pill buttons, blurred backdrop).
 *   2. Swal.fire() wrapper so ALL existing Swal calls inherit those defaults.
 *   3. window.alert(...) routed through the modern dialog (legacy upgrade).
 *   4. window.showToast(...) — the canonical implementation. Every local
 *      showToast() definition in the codebase now delegates here. Accepts the
 *      signatures used across the app:
 *          showToast(message, type?)
 *          showToast(type, message)            (older reversed signature)
 *          showToast(message, type, title, duration?)   (templates)
 *          showToast(message, type, duration)            (stock screens)
 *      Completion messages (success/error/warning/info) open the centred
 *      modern dialog. Progress notices ("Preparing export…", "Fetching…")
 *      and explicit short durations open a small auto-dismissing modern
 *      toast with the same styling, so they never block the workflow.
 *   5. window.toastr shim ({success,error,warning,info,clear}) routed to the
 *      same dialogs — legacy toastr.* calls keep working with no Toastr lib.
 *   6. window.AppAlert — preferred API for new code:
 *          AppAlert.success(msg[, title]) / .error / .warning / .info
 *          AppAlert.confirm({ title, text, confirmText, cancelText, icon })
 *   7. window.AppConfirm(message[, opts]) -> Promise<boolean> — async modern
 *      replacement for confirm(). All JS confirm() call sites use this.
 *   8. Inline onclick="return confirm(…)" / onsubmit="return confirm(…)"
 *      guards are intercepted (capture phase) and shown as AppAlert dialogs;
 *      on confirmation the original action runs. Elements can also use
 *      data-confirm="…" for the same behaviour.
 *
 * window.confirm itself is NOT overridden: an async dialog cannot honour the
 * synchronous `if (confirm(...))` contract of any unconverted call site, so
 * those keep working natively instead of silently never running. Convert
 * them with AppConfirm (see above).
 */
(function () {
    'use strict';

    /* ------------------------------------------------------------------ */
    /* 1. Styles                                                           */
    /* ------------------------------------------------------------------ */
    var css = [
        '.swal2-backdrop-show{backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}',
        '.vc-swal-popup{background:#fff!important;border-radius:20px!important;padding:1.9rem 1.75rem 1.6rem!important;',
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
        '.vc-swal-popup.swal2-icon-question{border-top:6px solid #176fb8}',
        /* Small auto-dismissing modern toast (progress / short notices) */
        '.vc-swal-toast-popup{background:#fff!important;border-radius:14px!important;padding:.8rem 1.1rem!important;',
        'width:auto!important;max-width:22rem!important;font-family:inherit;',
        'box-shadow:0 16px 40px rgba(15,23,42,.20)!important;border:1px solid #eef2f7}',
        '.vc-swal-toast-title{font-size:.92rem!important;font-weight:600!important;color:#0f172a!important;',
        'padding:0!important;margin:0!important;line-height:1.45;text-align:left}',
        '.vc-swal-toast-popup .swal2-icon{margin:0 .6rem 0 0!important}'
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
                timer: 3200,
                timerProgressBar: true,
                showConfirmButton: true,
                confirmButtonText: 'OK'
            });
        },

        error: function (msg, title) {
            return fire({ icon: 'error', title: title || 'Something went wrong', text: msg || '', confirmButtonText: 'OK' });
        },

        warning: function (msg, title) {
            return fire({ icon: 'warning', title: title || 'Please check', text: msg || '', confirmButtonText: 'OK' });
        },

        info: function (msg, title) {
            return fire({ icon: 'info', title: title || 'Notice', text: msg || '', confirmButtonText: 'OK' });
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
    /* 4. Canonical notification routing (showToast / toastr)             */
    /* ------------------------------------------------------------------ */
    var TYPE_TOKENS = { success: 1, error: 1, danger: 1, warning: 1, info: 1 };

    function normalizeType(t) {
        t = String(t == null || t === '' ? 'success' : t).toLowerCase();
        if (t === 'danger') return 'error';
        return TYPE_TOKENS[t] ? t : 'info';
    }

    function toastNotify(type, msg, title, duration) {
        if (!hasSwal) return Promise.resolve({ isConfirmed: true });
        var Toast = window.Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: duration || 2500,
            timerProgressBar: true,
            customClass: {
                popup: 'vc-swal-toast-popup',
                title: 'vc-swal-toast-title',
                timerProgressBar: 'vc-swal-timer'
            }
        });
        return Toast.fire({
            icon: type,
            title: title ? String(title) : msg,
            text: title ? msg : undefined
        });
    }

    function notify(type, message, title, duration) {
        var msg = message == null ? '' : String(message);
        type = normalizeType(type);
        title = title ? String(title) : '';

        var isProgressNotice = type === 'info' &&
            /\b(preparing|fetching|loading|exporting|processing|generating|updating|converting|saving|searching|please wait|in progress|loading preview|generating pdf)\b/i.test(msg);
        var transient = isProgressNotice || (typeof duration === 'number' && duration > 0 && duration <= 2500);

        if (transient) {
            return toastNotify(type, msg, title, typeof duration === 'number' && duration > 0 ? duration : 2500);
        }
        if (!hasSwal) {
            window.__vcNativeAlert(msg);
            return Promise.resolve({ isConfirmed: true });
        }
        if (type === 'success') return window.AppAlert.success(msg, title || 'Success');
        if (type === 'error') return window.AppAlert.error(msg, title || 'Something went wrong');
        if (type === 'warning') return window.AppAlert.warning(msg, title || 'Please check');
        return window.AppAlert.info(msg, title || 'Notice');
    }

    function vcShowToast() {
        var a = arguments, message = '', type = 'success', title = '', duration = null;
        if (a.length >= 2 && typeof a[0] === 'string' && TYPE_TOKENS[a[0].toLowerCase()] && typeof a[1] === 'string') {
            // Reversed legacy signature: showToast(type, message[, title|duration])
            type = a[0]; message = a[1];
            if (typeof a[2] === 'string') title = a[2];
            else if (typeof a[2] === 'number') duration = a[2];
            if (typeof a[3] === 'number') duration = a[3];
        } else {
            // Standard signature: showToast(message[, type[, title|duration[, duration]]])
            message = a[0] == null ? '' : a[0];
            if (typeof a[1] === 'string') type = a[1];
            if (typeof a[2] === 'string') title = a[2];
            else if (typeof a[2] === 'number') duration = a[2];
            if (typeof a[3] === 'number') duration = a[3];
        }
        return notify(type, message, title, duration);
    }

    window.showToast = vcShowToast;
    window.__vcShowToast = vcShowToast;

    // Toastr-compatible shim: legacy toastr.success(...) etc. now render the
    // modern dialog. (No Toastr library is loaded by the production app.)
    window.toastr = {
        options: {},
        success: function (msg, title) { return notify('success', msg, title, null); },
        error: function (msg, title) { return notify('error', msg, title, null); },
        warning: function (msg, title) { return notify('warning', msg, title, null); },
        info: function (msg, title) { return notify('info', msg, title, null); },
        clear: function () { if (hasSwal && window.Swal.close) window.Swal.close(); }
    };

    /* ------------------------------------------------------------------ */
    /* 5. AppConfirm — async modern replacement for confirm()             */
    /* ------------------------------------------------------------------ */
    if (!window.__vcNativeConfirm) {
        window.__vcNativeConfirm = window.confirm ? window.confirm.bind(window) : function () { return false; };
    }

    window.AppConfirm = function (message, opts) {
        var title = 'Are you sure?', text = '', o = {};
        if (message && typeof message === 'object') {
            o = message;
            title = o.title || title;
            text = o.text || '';
        } else {
            text = message == null ? '' : String(message);
            o = (opts && typeof opts === 'object') ? opts : {};
            if (o.title) title = o.title;
            if (o.text) text = o.text;
        }
        if (!hasSwal) {
            return Promise.resolve(!!window.__vcNativeConfirm(text || title));
        }
        return window.AppAlert.confirm({
            icon: o.icon || 'question',
            title: title,
            text: text,
            confirmText: o.confirmText || o.confirmButtonText || 'Yes, continue',
            cancelText: o.cancelText || o.cancelButtonText || 'Cancel',
            confirmColor: o.confirmColor
        }).then(function (res) { return !!(res && res.isConfirmed); });
    };

    /* ------------------------------------------------------------------ */
    /* 6. Inline confirm() guards → modern dialog (capture phase)         */
    /*    Handles onclick="return confirm(…)", onsubmit="return          */
    /*    confirm(…)" and data-confirm="…" elements/forms. Only guards    */
    /*    whose sole job is the confirmation are intercepted; handlers    */
    /*    that do more work after confirm(…) keep their native behaviour */
    /*    until converted to AppConfirm.                                  */
    /* ------------------------------------------------------------------ */
    function extractConfirmMessage(code) {
        var m = code.match(/confirm\s*\(\s*(['"`])([\s\S]*?)\1\s*\)/);
        if (m) {
            return m[2]
                .replace(/\\'/g, "'").replace(/\\"/g, '"')
                .replace(/\\n/g, '\n').replace(/\\\\/g, '\\');
        }
        var m2 = code.match(/confirm\s*\(([^)]*)\)/);
        if (m2) return m2[1].replace(/^['"]|['"]$/g, '') || 'Are you sure you want to continue?';
        return 'Are you sure you want to continue?';
    }

    function isSoleConfirmGuard(code) {
        var m = code.match(/confirm\s*\(\s*(['"`])([\s\S]*?)\1\s*\)/);
        if (!m) return false;
        var rest = code.slice(m.index + m[0].length).replace(/^\s*;?\s*$/, '');
        // Anything left after the confirm(...) call (other than the optional
        // "return" prefix before it) means this handler does more than guard.
        var before = code.slice(0, m.index).replace(/^\s*(return\s+)?$/, '');
        return rest === '' && before === '';
    }

    document.addEventListener('click', function (e) {
        if (!hasSwal) return;
        var el = (e.target && e.target.closest) ? e.target.closest('[data-confirm], [onclick]') : null;
        if (!el) return;
        if (el.getAttribute('data-vc-confirmed') === '1') return;

        var msg = el.getAttribute('data-confirm');
        if (!msg) {
            var code = el.getAttribute('onclick') || '';
            if (!/\bconfirm\s*\(/.test(code) || !isSoleConfirmGuard(code)) return;
            msg = extractConfirmMessage(code);
        }

        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        window.AppConfirm(msg).then(function (ok) {
            if (!ok) return;
            el.setAttribute('data-vc-confirmed', '1');
            var hadOnclick = el.hasAttribute('onclick');
            var saved = el.getAttribute('onclick');
            if (hadOnclick) el.removeAttribute('onclick');
            el.click();
            if (hadOnclick) el.setAttribute('onclick', saved);
            el.removeAttribute('data-vc-confirmed');
        });
    }, true);

    document.addEventListener('submit', function (e) {
        if (!hasSwal) return;
        var form = e.target;
        if (!form || form.getAttribute('data-vc-confirmed') === '1') return;

        var msg = form.getAttribute('data-confirm');
        if (!msg) {
            var code = form.getAttribute('onsubmit') || '';
            if (!/\bconfirm\s*\(/.test(code) || !isSoleConfirmGuard(code)) return;
            msg = extractConfirmMessage(code);
        }

        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        window.AppConfirm(msg).then(function (ok) {
            if (!ok) return;
            form.setAttribute('data-vc-confirmed', '1');
            var hadOnsubmit = form.hasAttribute('onsubmit');
            var saved = form.getAttribute('onsubmit');
            if (hadOnsubmit) form.removeAttribute('onsubmit');
            if (form.requestSubmit) form.requestSubmit(); else form.submit();
            if (hadOnsubmit) form.setAttribute('onsubmit', saved);
            form.removeAttribute('data-vc-confirmed');
        });
    }, true);

    /* ------------------------------------------------------------------ */
    /* 7. Native alert() → modern dialog                                   */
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
