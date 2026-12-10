    </div> <!-- /sa-content-wrapper -->

    <script src="../assets/js/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/plugins/apexchart/apexcharts.min.js"></script>
    <script src="../assets/plugins/chartjs/chart.min.js"></script>
    <script src="../assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
    <script src="../assets/js/modern-alerts.js?v=20261209"></script>
    <script src="../assets/js/jquery.dataTables.min.js"></script>
    <script src="../assets/js/dataTables.bootstrap5.min.js"></script>

    <script>
    (function () {
      var root = document.documentElement;

      /* ---- Restore persisted sidebar state ---- */
      try {
        if (localStorage.getItem('sa-sidebar') === 'collapsed' && window.innerWidth > 991) {
          document.body.classList.add('sa-collapsed');
        }
      } catch (e) {}
      root.classList.remove('sa-pre-collapsed');

      /* ---- Theme toggle (the flip, flawless) ---- */
      var toggle = document.getElementById('saThemeToggle');
      function syncThumbIcon() {
        var dark = root.getAttribute('data-bs-theme') === 'dark';
        var ic = document.getElementById('saThumbIcon');
        if (ic) ic.className = dark ? 'ti ti-moon-stars' : 'ti ti-sun-high';
        if (toggle) toggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      }
      syncThumbIcon();
      toggle && toggle.addEventListener('click', function () {
        var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', next);
        try { localStorage.setItem('sa-theme', next); } catch (e) {}
        syncThumbIcon();
        document.dispatchEvent(new CustomEvent('sa:theme', { detail: { theme: next } }));
      });

      /* ---- Sidebar: mobile drawer + desktop collapse ---- */
      var sidebar = document.getElementById('saSidebar');
      var scrim = document.getElementById('saScrim');
      function closeDrawer() { sidebar && sidebar.classList.remove('show'); scrim && scrim.classList.remove('on'); }
      document.getElementById('sidebarToggleBtn')?.addEventListener('click', function () {
        var open = sidebar.classList.toggle('show');
        scrim && scrim.classList.toggle('on', open);
      });
      scrim && scrim.addEventListener('click', closeDrawer);
      document.getElementById('sidebarCollapseBtn')?.addEventListener('click', function () {
        var collapsed = document.body.classList.toggle('sa-collapsed');
        var ic = this.querySelector('i');
        if (ic) ic.className = collapsed ? 'ti ti-layout-sidebar-left-expand' : 'ti ti-layout-sidebar-left-collapse';
        try { localStorage.setItem('sa-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
      });
      document.querySelectorAll('.sa-nav-item').forEach(function (a) {
        a.addEventListener('click', function () { if (window.innerWidth < 992) closeDrawer(); });
      });

      /* ---- ⌘K / Ctrl+K focuses global search ---- */
      var search = document.getElementById('saGlobalSearch');
      document.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); search && search.focus(); }
        if (e.key === 'Escape') closeDrawer();
      });

      /* ---- Live East Africa clock ---- */
      var clock = document.getElementById('saClock'), dateLine = document.getElementById('saDateLine');
      function tick() {
        if (!clock) return;
        var now = new Date();
        clock.textContent = now.toLocaleTimeString('en-KE', { timeZone: 'Africa/Nairobi', hour12: false });
        if (dateLine) dateLine.textContent = now.toLocaleDateString('en-KE', { timeZone: 'Africa/Nairobi', weekday: 'short', day: 'numeric', month: 'short' }) + ' · EAT';
      }
      tick(); setInterval(tick, 1000);

      /* ---- Page-head treatment for legacy pages ---- */
      var wrap = document.querySelector('.sa-content-wrapper');
      if (wrap && !wrap.querySelector('.sa-hero, .sa-page-head')) {
        var head = wrap.firstElementChild;
        if (head && head.classList.contains('d-flex')) head.classList.add('sa-page-head');
      }

      /* ---- Count-up KPIs ---- */
      var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      document.querySelectorAll('[data-count]').forEach(function (el) {
        var target = parseFloat(el.getAttribute('data-count')) || 0;
        var prefix = el.getAttribute('data-prefix') || '';
        var decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
        function fmt(v) { return prefix + v.toLocaleString('en-KE', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }); }
        if (reduced) { el.textContent = fmt(target); return; }
        var start = null, dur = 1100;
        function step(ts) {
          if (!start) start = ts;
          var p = Math.min((ts - start) / dur, 1);
          var eased = 1 - Math.pow(1 - p, 3);
          el.textContent = fmt(target * eased);
          if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
      });

      /* ---- Ranked bars animate to width ---- */
      requestAnimationFrame(function () {
        document.querySelectorAll('.sa-rank-fill').forEach(function (bar) {
          var w = bar.getAttribute('data-w') || '0%';
          bar.style.setProperty('--rank-w', w);
          bar.style.width = w;
        });
      });

      /* ---- ApexCharts theme bridge (pages register renderers) ---- */
      window.saCharts = window.saCharts || [];
      window.saRegisterChart = function (renderFn) { window.saCharts.push(renderFn); renderFn(root.getAttribute('data-bs-theme')); };
      document.addEventListener('sa:theme', function (e) {
        window.saCharts.forEach(function (fn) { try { fn(e.detail.theme); } catch (err) {} });
      });
      window.saChartTokens = function () {
        var dark = root.getAttribute('data-bs-theme') === 'dark';
        return {
          dark: dark,
          fore: dark ? '#8fa3c4' : '#64748b',
          grid: dark ? 'rgba(148,163,255,.10)' : '#e6ebf5',
          tooltipBg: dark ? '#0d1626' : '#ffffff',
          tooltipColor: dark ? '#eef3ff' : '#0c1527'
        };
      };
    })();

    /* Ghost Mode exit */
    function exitGhostMode() {
        Swal.fire({
            title: 'Exit Ghost Mode?',
            text: 'You will return to your platform Super Admin control panel.',
            icon: 'question', showCancelButton: true,
            confirmButtonText: 'Yes, Exit', confirmButtonColor: '#4f46e5'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('../api/super-admin/actions.php', { action: 'exit_impersonation' }, function(res) {
                    if (res.success) { window.location.href = res.redirect || '<?= saUrl('index') ?>'; }
                    else { Swal.fire('Error', res.message || 'Could not exit ghost mode.', 'error'); }
                }, 'json');
            }
        });
    }

    /* Tenant suspend / activate */
    function setTenantStatus(tenantId, actionType, tenantName) {
        if (actionType === 'suspend') {
            Swal.fire({
                title: 'Suspend ' + tenantName + '?',
                text: 'The tenant will immediately lose access to their store and point-of-sale until re-activated.',
                icon: 'warning', input: 'text',
                inputLabel: 'Reason for suspension',
                inputPlaceholder: 'e.g. Terms violation, overdue balance, security lock',
                inputValidator: (val) => { if (!val) return 'Please provide a reason for suspension.'; },
                showCancelButton: true, confirmButtonText: 'Yes, Suspend Tenant', confirmButtonColor: '#dc2626'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('../api/super-admin/actions.php', { action: 'suspend_tenant', tenant_id: tenantId, reason: result.value }, function(res) {
                        if (res.success) { Swal.fire('Suspended!', res.message, 'success').then(() => location.reload()); }
                        else { Swal.fire('Error', res.message, 'error'); }
                    }, 'json');
                }
            });
        } else {
            Swal.fire({
                title: 'Activate ' + tenantName + '?',
                text: 'This will restore full store operations, POS checkout, and user access for this tenant.',
                icon: 'question', showCancelButton: true,
                confirmButtonText: 'Yes, Activate Tenant', confirmButtonColor: '#059669'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('../api/super-admin/actions.php', { action: 'activate_tenant', tenant_id: tenantId }, function(res) {
                        if (res.success) { Swal.fire('Activated!', res.message, 'success').then(() => location.reload()); }
                        else { Swal.fire('Error', res.message, 'error'); }
                    }, 'json');
                }
            });
        }
    }

    /* Ghost login / impersonate */
    function impersonateTenant(tenantId, tenantName) {
        Swal.fire({
            title: 'Ghost Login: ' + tenantName,
            text: 'You will enter this merchant workspace with full access to test, configure, and troubleshoot issues.',
            icon: 'info', showCancelButton: true,
            confirmButtonText: 'Enter Store Workspace', confirmButtonColor: '#4f46e5'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('../api/super-admin/actions.php', { action: 'impersonate_tenant', tenant_id: tenantId }, function(res) {
                    if (res.success) { window.location.href = res.redirect || '../dashboard.php'; }
                    else { Swal.fire('Error', res.message, 'error'); }
                }, 'json');
            }
        });
    }
    </script>
</body>
</html>
