    <?php include_once __DIR__ . '/../../inc/brand-footer.php'; ?>
    </div> <!-- End sa-content-wrapper -->

    <!-- JS Core -->
    <script src="../assets/js/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/plugins/apexchart/apexcharts.min.js"></script>
    <script src="../assets/plugins/chartjs/chart.min.js"></script>
    <script src="../assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
    <script src="../assets/js/jquery.dataTables.min.js"></script>
    <script src="../assets/js/dataTables.bootstrap5.min.js"></script>

    <script>
    // Mobile sidebar toggle
    document.getElementById('sidebarToggleBtn')?.addEventListener('click', function() {
        document.getElementById('saSidebar')?.classList.toggle('show');
    });

    // Ghost Mode (Impersonation) Exit Handler
    function exitGhostMode() {
        Swal.fire({
            title: 'Exit Ghost Mode?',
            text: 'You will return to your platform Super Admin control panel.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Exit',
            confirmButtonColor: '#4f46e5'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('../api/super-admin/actions.php', { action: 'exit_impersonation' }, function(res) {
                    if (res.success) {
                        window.location.href = res.redirect || 'index.php';
                    } else {
                        Swal.fire('Error', res.message || 'Could not exit ghost mode.', 'error');
                    }
                }, 'json');
            }
        });
    }

    // Shared Tenant Status Toggle (Suspend / Activate)
    function setTenantStatus(tenantId, actionType, tenantName) {
        if (actionType === 'suspend') {
            Swal.fire({
                title: 'Suspend ' + tenantName + '?',
                text: 'The tenant will immediately lose access to their store and point-of-sale until re-activated.',
                icon: 'warning',
                input: 'text',
                inputLabel: 'Reason for suspension',
                inputPlaceholder: 'e.g. Terms violation, overdue balance, security lock',
                inputValidator: (val) => {
                    if (!val) return 'Please provide a reason for suspension.';
                },
                showCancelButton: true,
                confirmButtonText: 'Yes, Suspend Tenant',
                confirmButtonColor: '#ef4444'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('../api/super-admin/actions.php', {
                        action: 'suspend_tenant',
                        tenant_id: tenantId,
                        reason: result.value
                    }, function(res) {
                        if (res.success) {
                            Swal.fire('Suspended!', res.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    }, 'json');
                }
            });
        } else {
            Swal.fire({
                title: 'Activate ' + tenantName + '?',
                text: 'This will restore full store operations, POS checkout, and user access for this tenant.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Activate Tenant',
                confirmButtonColor: '#10b981'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('../api/super-admin/actions.php', {
                        action: 'activate_tenant',
                        tenant_id: tenantId
                    }, function(res) {
                        if (res.success) {
                            Swal.fire('Activated!', res.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    }, 'json');
                }
            });
        }
    }

    // Ghost Login / Impersonate Tenant
    function impersonateTenant(tenantId, tenantName) {
        Swal.fire({
            title: 'Ghost Login: ' + tenantName,
            text: 'You will enter this merchant workspace with full access to test, configure, and troubleshoot issues.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Enter Store Workspace',
            confirmButtonColor: '#4f46e5'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('../api/super-admin/actions.php', {
                    action: 'impersonate_tenant',
                    tenant_id: tenantId
                }, function(res) {
                    if (res.success) {
                        window.location.href = res.redirect || '../dashboard.php';
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }, 'json');
            }
        });
    }
    </script>
</body>
</html>
