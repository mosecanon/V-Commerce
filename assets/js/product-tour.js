/**
 * V-Commerce guided product tour (first login after registration).
 * Lightweight spotlight tour: dims the page, highlights one element at a
 * time, and walks the user through how the system fits together.
 * Auto-starts once per user on the dashboard (server-side seen flag);
 * replay anytime via ?tour=1 (profile menu → Replay Product Tour).
 */
(function () {
    'use strict';
    var cfg = window.VC_TOUR || null;
    if (!cfg || (!cfg.replay && (cfg.seen || !cfg.onDashboard))) return;

    var style = document.createElement('style');
    style.textContent = [
        '.vc-tour-highlight{position:relative!important;z-index:1060!important;border-radius:10px;box-shadow:0 0 0 9999px rgba(10,15,26,.62),0 0 0 3px #fff!important}',
        '[data-theme="dark"] .vc-tour-highlight{box-shadow:0 0 0 9999px rgba(0,0,0,.72),0 0 0 3px #176FB8!important}',
        '.vc-tour-pop{position:fixed;z-index:1070;width:min(360px,92vw);background:#fff;color:#1e293b;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 24px 60px rgba(15,23,42,.35);padding:20px}',
        '[data-theme="dark"] .vc-tour-pop{background:#161b22;color:#e6edf3;border-color:#30363d}',
        '.vc-tour-pop .vc-tour-title{font-weight:800;font-size:16px;margin-bottom:6px}',
        '.vc-tour-pop .vc-tour-text{font-size:13.5px;line-height:1.55;color:#52627a}',
        '[data-theme="dark"] .vc-tour-pop .vc-tour-text{color:#a9b4c0}',
        '.vc-tour-dot{width:7px;height:7px;border-radius:99px;background:#cbd5e1;display:inline-block}',
        '.vc-tour-dot.on{background:#176FB8}'
    ].join('\n');
    document.head.appendChild(style);

    var steps = [
        {
            sel: null,
            title: 'Welcome to V-Commerce',
            text: 'This is your business command centre — sales, stock, invoices, logistics and payments in one place. Take the 1-minute tour to see how it all fits together.'
        },
        {
            sel: '.welcome-wrap',
            title: 'Your business at a glance',
            text: 'The dashboard continuously summarises today: sales, stock levels, cash handling and task alerts — so you always know where the business stands.'
        },
        {
            sel: 'a[href$="/pos"]',
            title: 'Sell at the POS',
            text: 'Tap POS to start selling immediately: ring up products, take Cash or M-Pesa (STK Push once connected, or manual code entry), and print receipts. Stock deducts automatically.'
        },
        {
            sel: '.sidebar',
            title: 'Modules for every part of your business',
            text: 'The sidebar groups everything: Inventory, Sales & CRM, Logistics & Freight, Finance, HR and Reports. Each module feeds the others — customers link to invoices and shipments, tariffs price your deliveries, and payments reconcile everywhere.'
        },
        {
            sel: 'a[href$="/company-profile"]',
            title: 'More features live in Settings',
            text: 'In Settings (gear icon) → Modules, you can activate only the features your business uses — extra modules stay hidden until you switch them on by preference.'
        },
        {
            sel: 'a[href$="/mpesa-setup"]',
            title: 'Get paid instantly with M-Pesa',
            text: 'Connect your PayBill or Till once here: STK Push at checkout and automatic payment verification everywhere — with manual code entry as a fallback.'
        },
        {
            sel: 'a[href$="/support"]',
            title: 'Help is always one click away',
            text: 'The Support Centre has guides on how every module works, plus a chat to our team. You can replay this tour anytime from your profile menu.',
            final: true
        }
    ];

    var idx = -1;
    var pop = null;
    var highlighted = null;
    var finished = false;

    function visibleEl(sel) {
        var els = document.querySelectorAll(sel);
        for (var i = 0; i < els.length; i++) {
            var r = els[i].getBoundingClientRect();
            if (r.width > 0 && r.height > 0 && r.left >= -20 && r.top >= -20) return els[i];
        }
        return null;
    }

    function buildSteps() {
        return steps.filter(function (s) { return !s.sel || visibleEl(s.sel); });
    }
    var activeSteps = [];

    function markComplete() {
        if (finished) return;
        finished = true;
        try {
            var body = new URLSearchParams({ action: 'complete_tour', vc_csrf: cfg.csrf || '' });
            fetch('ajax/tour.php', { method: 'POST', body: body.toString(), headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, keepalive: true }).catch(function () {});
        } catch (e) {}
    }

    function teardown() {
        if (highlighted) { highlighted.classList.remove('vc-tour-highlight'); highlighted = null; }
        if (pop && pop.parentNode) pop.parentNode.removeChild(pop);
        pop = null;
        window.removeEventListener('resize', reposition);
    }

    function reposition() {
        if (!pop || idx < 0 || idx >= activeSteps.length) return;
        var s = activeSteps[idx];
        var pw = pop.offsetWidth, ph = pop.offsetHeight;
        var vw = window.innerWidth, vh = window.innerHeight;
        var target = s.sel ? visibleEl(s.sel) : null;
        if (!target) {
            pop.style.left = Math.max(12, (vw - pw) / 2) + 'px';
            pop.style.top = Math.max(12, (vh - ph) / 2) + 'px';
            return;
        }
        var r = target.getBoundingClientRect();
        var top = r.bottom + 14;
        if (top + ph > vh - 12) top = Math.max(12, r.top - ph - 14);
        var left = Math.min(Math.max(12, r.left), Math.max(12, vw - pw - 12));
        pop.style.left = left + 'px';
        pop.style.top = top + 'px';
    }

    function showStep(n) {
        idx = n;
        if (idx < 0 || idx >= activeSteps.length) { finish(); return; }
        var s = activeSteps[idx];
        if (highlighted) { highlighted.classList.remove('vc-tour-highlight'); highlighted = null; }

        var target = s.sel ? visibleEl(s.sel) : null;
        if (target) {
            target.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
        }

        if (!pop) {
            pop = document.createElement('div');
            pop.className = 'vc-tour-pop';
            document.body.appendChild(pop);
            window.addEventListener('resize', reposition);
        }

        var dots = activeSteps.map(function (_, i) {
            return '<span class="vc-tour-dot' + (i === idx ? ' on' : '') + '"></span>';
        }).join(' ');

        pop.innerHTML =
            '<div class="vc-tour-title">' + s.title + '</div>' +
            '<div class="vc-tour-text">' + s.text + '</div>' +
            '<div class="d-flex align-items-center gap-2 mt-3">' + dots + '<span class="small text-muted ms-1">Step ' + (idx + 1) + ' of ' + activeSteps.length + '</span></div>' +
            '<div class="d-flex justify-content-between align-items-center mt-3">' +
                '<button type="button" class="btn btn-sm btn-link text-muted text-decoration-none p-0" data-tour-skip>Skip tour</button>' +
                '<span class="d-flex gap-2">' +
                    (idx > 0 ? '<button type="button" class="btn btn-sm btn-outline-secondary" data-tour-back>Back</button>' : '') +
                    (s.final
                        ? '<a class="btn btn-sm btn-success" href="' + (cfg.modulesUrl || '#') + '">Open Settings &amp; Modules</a><button type="button" class="btn btn-sm btn-primary" data-tour-done>Done</button>'
                        : '<button type="button" class="btn btn-sm btn-primary" data-tour-next>' + (idx === 0 ? 'Start tour' : 'Next') + '</button>') +
                '</span>' +
            '</div>';

        pop.querySelector('[data-tour-skip]').addEventListener('click', finish);
        var nextBtn = pop.querySelector('[data-tour-next]');
        if (nextBtn) nextBtn.addEventListener('click', function () { showStep(idx + 1); });
        var backBtn = pop.querySelector('[data-tour-back]');
        if (backBtn) backBtn.addEventListener('click', function () { showStep(idx - 1); });
        var doneBtn = pop.querySelector('[data-tour-done]');
        if (doneBtn) doneBtn.addEventListener('click', finish);

        // Wait briefly for smooth scroll, then highlight + position.
        setTimeout(function () {
            if (target && document.body.contains(target)) {
                target.classList.add('vc-tour-highlight');
                highlighted = target;
            }
            reposition();
        }, target ? 380 : 50);
    }

    function finish() {
        markComplete();
        teardown();
    }

    function start() {
        activeSteps = buildSteps();
        if (!activeSteps.length) return;
        showStep(0);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { setTimeout(start, 700); });
    } else {
        setTimeout(start, 700);
    }
})();
