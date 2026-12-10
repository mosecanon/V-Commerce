<!-- Modern notifications are handled centrally by assets/js/modern-alerts.js (loaded in inc/navigation.php): window.showToast / AppAlert / toastr shim / AppConfirm. No local toast UI here. -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <!-- Feather Icon JS -->
		<script src="<?= $base_url ?>assets/js/feather.min.js"></script>

		<!-- Slimscroll JS -->
		<script src="<?= $base_url ?>assets/js/jquery.slimscroll.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

		<!-- Bootstrap Core JS -->
		<script src="<?= $base_url ?>assets/js/bootstrap.bundle.min.js"></script>
		
		<!-- Datetimepicker JS -->
		<script src="<?= $base_url ?>assets/js/moment.min.js"></script>
		<script src="<?= $base_url ?>assets/js/bootstrap-datetimepicker.min.js"></script>

		<!-- Daterangepicker JS -->
		<script src="<?= $base_url ?>assets/plugins/daterangepicker/daterangepicker.js"></script>

		<!-- Select2 JS -->
		<script src="<?= $base_url ?>assets/plugins/select2/js/select2.min.js"></script>

		<!-- Chart JS -->
		<script src="<?= $base_url ?>assets/plugins/apexchart/apexcharts.min.js"></script>
		<script src="<?= $base_url ?>assets/plugins/apexchart/chart-data.js"></script>

		<!-- Color Picker JS -->
		<script src="<?= $base_url ?>assets/plugins/%40simonwep/pickr/pickr.es5.min.js"></script>

		<!-- Custom JS -->
		<script src="<?= $base_url ?>assets/js/script.js"></script>
		<script src="<?= $base_url ?>assets/js/table-export.js"></script>
<?php include_once __DIR__ . '/brand-footer.php'; ?>
</body>

</html>
<script>
	$.fn.dataTable.ext.errMode = 'none';

// showToast() is provided globally by assets/js/modern-alerts.js (window.showToast / window.__vcShowToast).


// Universal Modal jQuery / Bootstrap 5 compatibility bridge
if (typeof jQuery !== 'undefined' && typeof bootstrap !== 'undefined') {
    jQuery.fn.modal = function(action) {
        return this.each(function() {
            var m = bootstrap.Modal.getInstance(this) || new bootstrap.Modal(this);
            if (action === 'show' || !action) m.show();
            else if (action === 'hide') m.hide();
            else if (action === 'toggle') m.toggle();
        });
    };
}

</script>
<script src="js/sync-manager.js"></script>
