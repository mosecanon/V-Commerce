class CategoriesManager {
    constructor() {
        this.filters = { search: '', status: '' };
        this.selectedCategories = [];
        this.isExporting = false;

        this.pagination = {
            current_page: 1,
            per_page: 20,
            total_items: 0,
            total_pages: 0,
            has_next: false,
            has_prev: false,
        };

        // Request token — used to ignore stale responses
        this._reqSeq = 0;
        this._currentReqId = 0;

        this.init();
    }

    init() {
        this.bindEvents();
        this.loadCategories();
    }

    // =========================================================
    //  Slugify helper — used by add AND edit forms
    // =========================================================
    static slugify(text) {
        return String(text || '')
            .trim()
            .toLowerCase()
            .replace(/\s+/g, '-')
            .replace(/[^a-z0-9\-]/g, '')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');
    }

    // Attach slug auto-generation to a name input + slug input pair
    attachSlugAutoGen($form) {
        const $name = $form.find('input[name="name"]');
        const $slug = $form.find('input[name="slug"]');

        // When user edits the slug manually, stop auto-syncing
        $slug.on('input', function () {
            $(this).data('manually-edited', true);
        });

        // On name change, auto-fill slug unless user touched it
        $name.on('input keyup change', function () {
            if ($slug.data('manually-edited')) return;
            $slug.val(CategoriesManager.slugify($(this).val()));
        });

        // When modal opens, reset the "manually edited" flag
        $form.closest('.modal').on('shown.bs.modal', function () {
            $slug.data('manually-edited', false);
        });
    }

    bindEvents() {
        // ---- Search ------------------------------------------------------
        let searchTimeout;
        $('.category-search').on('input', (e) => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.filters.search = e.target.value.trim();
                this.pagination.current_page = 1;
                this.loadCategories();
            }, 300);
        });

        // ---- Status filter ----------------------------------------------
        $(document).on('click', '.dropdown-menu a[data-status]', (e) => {
            e.preventDefault();
            const $t = $(e.currentTarget);
            const status = $t.data('status');

            $('.dropdown-menu a').removeClass('active');
            $t.addClass('active');
            $('.dropdown-toggle').text(
                status === '' ? 'Status' : status == 1 ? 'Active' : 'Inactive'
            );

            this.filters.status = status;
            this.pagination.current_page = 1;
            this.loadCategories();
        });

        // ---- Export ------------------------------------------------------
        $(document).on('click', '.export-excel-btn', (e) => {
            e.preventDefault();
            if (!this.isExporting) this.exportToExcel();
        });

        // ---- Select all --------------------------------------------------
        $(document).on('change', '#select-all', (e) => {
            const checked = $(e.target).is(':checked');
            $('.category-checkbox').prop('checked', checked);
            this.updateSelectedCategories();
            this.updateExportButtonText();
        });

        $(document).on('change', '.category-checkbox', () => {
            this.updateSelectedCategories();
            this.updateExportButtonText();
        });

        // ---- Pagination --------------------------------------------------
        $(document).on('click', '.pagination .page-link[data-page]', (e) => {
            e.preventDefault();
            const page = parseInt($(e.currentTarget).data('page'), 10);
            if (!isNaN(page) && page >= 1 && page !== this.pagination.current_page) {
                this.pagination.current_page = page;
                this.loadCategories();
            }
        });

        // ---- Slug autogen -------------------------------------------------
        this.attachSlugAutoGen($('#addCategoryForm'));
        this.attachSlugAutoGen($('#editCategoryForm'));

        // ---- Add Category submit -----------------------------------------
        $('#addCategoryForm').on('submit', (e) => {
            e.preventDefault();
            this.submitAddCategory();
        });

        // ---- Edit Category: open modal & fill fields ---------------------
        $(document).on('click', '.edit-category-btn', (e) => {
            const id = $(e.currentTarget).data('id');
            $.ajax({
                url: 'get_category.php',
                type: 'POST',
                data: { id },
                dataType: 'json',
            })
            .done((res) => {
                if (!res.success) {
                    this.showToast('error', res.message || 'Category not found');
                    return;
                }
                const c = res.data;
                const $f = $('#editCategoryForm');
                $f.find('input[name="id"]').val(c.id);
                $f.find('input[name="name"]').val(c.name);
                $f.find('input[name="slug"]').val(c.slug);
                $f.find('input[name="status"]').prop('checked', c.status == 1);

                // Reset manual-edit flag so user can re-generate
                $f.find('input[name="slug"]').data('manually-edited', false);

                $('#edit-category').modal('show');
            })
            .fail(() => this.showToast('error', 'Error fetching category details'));
        });

        // ---- Edit Category submit ----------------------------------------
        $('#editCategoryForm').on('submit', (e) => {
            e.preventDefault();
            const $btn = $(e.currentTarget).find('button[type="submit"]');
            const original = $btn.html();
            $btn.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm me-1"></span> Updating...'
            );

            $.ajax({
                url: 'update_category.php',
                type: 'POST',
                data: $(e.currentTarget).serialize(),
                dataType: 'json',
            })
            .done((res) => {
                if (res.success) {
                    this.showToast('success', 'Category updated successfully!');
                    $('#edit-category').modal('hide');
                    this.loadCategories();     // reload without page refresh
                } else {
                    this.showToast('error', res.message || 'Failed to update category');
                }
            })
            .fail((xhr) => this.showToast('error', 'Error: ' + xhr.responseText))
            .always(() => $btn.prop('disabled', false).html(original));
        });

        // ---- Delete ------------------------------------------------------
        let categoryToDelete = null;

        $(document).on('click', '.delete-category-btn', function () {
            categoryToDelete = $(this).data('id');
            $('#deleteCategoryModal').modal('show');
        });

        $('#confirmDeleteCategory').on('click', () => {
            const password = $('#deletePassword').val().trim();
            if (!password) {
                this.showToast('error', 'Please enter your password');
                return;
            }
            $.ajax({
                url: 'delete_category.php',
                type: 'POST',
                data: { id: categoryToDelete, password },
                dataType: 'json',
            })
            .done((res) => {
                if (res.success) {
                    this.showToast('success', 'Category deleted successfully!');
                    $('#deleteCategoryModal').modal('hide');
                    $('#deletePassword').val('');
                    this.loadCategories();
                } else {
                    this.showToast('error', res.message);
                }
            })
            .fail((xhr) => this.showToast('error', 'Error: ' + xhr.responseText));
        });
    }

    // =========================================================
    //  ADD CATEGORY — always reloads the table on success
    // =========================================================
    submitAddCategory() {
        const $form = $('#addCategoryForm');
        const $btn  = $form.find('button[type="submit"]');
        const original = $btn.html();

        $btn.prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm me-1"></span> Adding...'
        );

        $.ajax({
            url: 'add_category.php',
            method: 'POST',
            data: {
                name:   $form.find("[name='name']").val(),
                slug:   $form.find("[name='slug']").val(),
                status: $('#categoryStatus').is(':checked') ? 1 : 0,
            },
            dataType: 'json',
            cache: false,
        })
        .done((response) => {
            if (response.success) {
                // 1. Reset + close modal
                $form[0].reset();
                $form.find('input[name="slug"]').data('manually-edited', false);
                $('#add-category').modal('hide');

                // 2. Toast
                this.showToast('success', 'Category added successfully!');

                // 3. Force a fresh reload (page 1, bypass any lock)
                this.filters.search = '';
                this.filters.status = '';
                this.pagination.current_page = 1;

                // Nudge by appending a timestamp so the browser & any
                // intermediate cache can't return the previous response
                this._forceFresh = Date.now();
                this.loadCategories();
            } else {
                this.showToast('error', response.message || 'Failed to add category');
            }
        })
        .fail((xhr, status, error) => {
            console.error('AJAX error:', status, error, xhr.responseText);
            this.showToast('error', 'Failed, please try again!');
        })
        .always(() => {
            $btn.prop('disabled', false).html(original);
        });
    }

    // =========================================================
    //  LOAD / RENDER
    // =========================================================
    async loadCategories() {
        // Each call gets its own id — the most recent call wins
        const myReqId = ++this._reqSeq;
        this._currentReqId = myReqId;

        this.showLoading();

        try {
            const params = new URLSearchParams({
                page:     this.pagination.current_page,
                per_page: this.pagination.per_page,
                _t:       this._forceFresh || Date.now(),
            });
            Object.keys(this.filters).forEach((key) => {
                if (this.filters[key] !== null && this.filters[key] !== '') {
                    params.append(key, this.filters[key]);
                }
            });

            const response = await fetch(
                `api/products/get_categories.php?${params}`,
                { cache: 'no-store' }
            );
            const data = await response.json();

            // Ignore stale responses
            if (myReqId !== this._currentReqId) return;

            if (data.success) {
                // IMPORTANT: apply pagination BEFORE rendering
                this.pagination = data.pagination;
                this.allCategories = data.data;
                this.renderCategories(data.data);
                this.renderPagination();
                this.updateExportButtonText();
            } else {
                this.showError(data.error || 'Failed to load categories');
            }
        } catch (err) {
            if (myReqId !== this._currentReqId) return;
            console.error(err);
            this.showError('Network error occurred');
        } finally {
            if (myReqId === this._currentReqId) {
                this.hideLoading();
            }
        }
    }

    showLoading() {
        $('#categoriesTableBody').html(`
            <tr class="loading-row">
                <td colspan="6" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Loading categories...</span>
                </td>
            </tr>
        `);
    }

    hideLoading() {
        $('#categoriesTableBody .loading-row').remove();
    }

    renderCategories(categories) {
        const tbody = $('#categoriesTableBody').empty();

        if (!categories.length) {
            tbody.html(`
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        <i class="feather-folder" style="font-size:2rem;opacity:.5;"></i>
                        <p class="mt-2">No categories found</p>
                    </td>
                </tr>
            `);
            return;
        }

        const fragment = document.createDocumentFragment();
        categories.forEach((cat) => {
            const statusBadge = cat.status
                ? '<span class="badge bg-success fw-medium fs-10">Active</span>'
                : '<span class="badge bg-danger fw-medium fs-10">Inactive</span>';

            const row = document.createElement('tr');
            row.setAttribute('data-id', cat.id);
            row.innerHTML = `
                <td>
                    <label class="checkboxs">
                        <input type="checkbox" value="${cat.id}" class="category-checkbox">
                        <span class="checkmarks"></span>
                    </label>
                </td>
                <td><span class="text-gray-9">${this.escapeHtml(cat.name)}</span></td>
                <td>${this.escapeHtml(cat.slug)}</td>
                <td>${this.formatDate(cat.created_at)}</td>
                <td>${statusBadge}</td>
                <td class="action-table-data">
                    <div class="edit-delete-action">
                        <a class="me-2 p-2 edit-category-btn" href="javascript:void(0);" data-id="${cat.id}">
                            <i data-feather="edit" class="feather-edit"></i>
                        </a>
                        <a class="p-2 delete-category-btn" href="javascript:void(0);" data-id="${cat.id}">
                            <i data-feather="trash-2" class="feather-trash-2"></i>
                        </a>
                    </div>
                </td>
            `;
            fragment.appendChild(row);
        });

        tbody.append(fragment);
        if (typeof feather !== 'undefined') feather.replace();
    }

    renderPagination() {
        $('.pagination-container').remove();
        const p = this.pagination;
        if (p.total_items === 0) return;

        const start = (p.current_page - 1) * p.per_page + 1;
        const end   = Math.min(p.current_page * p.per_page, p.total_items);

        const pages = [];
        const cur = p.current_page, total = p.total_pages, win = 2;
        pages.push(1);
        for (let i = cur - win; i <= cur + win; i++) {
            if (i > 1 && i < total) pages.push(i);
        }
        if (total > 1) pages.push(total);

        const unique = [...new Set(pages)].sort((a, b) => a - b);
        let html = '';
        let prev = 0;
        unique.forEach((n) => {
            if (prev && n - prev > 1) html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
            html += `<li class="page-item ${n === cur ? 'active' : ''}">
                        <a class="page-link" href="#" data-page="${n}">${n}</a>
                     </li>`;
            prev = n;
        });

        $('.card-body').append(`
            <div class="pagination-container mt-3 p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">
                    Showing ${start.toLocaleString()}–${end.toLocaleString()} of ${p.total_items.toLocaleString()}
                </div>
                <nav>
                    <ul class="pagination mb-0">
                        <li class="page-item ${!p.has_prev ? 'disabled' : ''}">
                            <a class="page-link" href="#" data-page="${cur - 1}">Prev</a>
                        </li>
                        ${html}
                        <li class="page-item ${!p.has_next ? 'disabled' : ''}">
                            <a class="page-link" href="#" data-page="${cur + 1}">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        `);
    }

    updateSelectedCategories() {
        this.selectedCategories = [];
        $('.category-checkbox:checked').each((i, cb) => {
            const id = $(cb).val();
            if (id) this.selectedCategories.push(id);
        });
    }

    updateExportButtonText() {
        if (this.isExporting) return;
        const btn = $('.export-excel-btn');
        const selected = this.selectedCategories.length;
        const total = this.pagination.total_items;
        const hasFilters = this.filters.search || this.filters.status !== '';

        let text = 'Export Excel';
        if (selected > 0) text = `Export Selected (${selected})`;
        else if (hasFilters && total > 0) text = `Export Filtered (${total.toLocaleString()})`;
        else if (total > 0) text = `Export All (${total.toLocaleString()})`;

        btn.html(`
            <img src="assets/img/icons/excel.svg" alt="Excel"
                 style="width:20px;height:20px;margin-right:5px;">
            ${text}
        `);
    }

    exportToExcel() {
        if (this.isExporting) return;
        this.isExporting = true;

        const btn = $('.export-excel-btn');
        const original = btn.html();
        btn.prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm me-1"></span> Preparing export...'
        );

        const params = new URLSearchParams({ action: 'export_excel', page: 1, per_page: 10000 });
        Object.keys(this.filters).forEach((k) => {
            if (this.filters[k] !== null && this.filters[k] !== '') params.append(k, this.filters[k]);
        });
        if (this.selectedCategories.length) {
            params.append('selected_ids', this.selectedCategories.join(','));
        }

        const iframe = document.createElement('iframe');
        iframe.style.display = 'none';
        iframe.id = 'exportFrame';
        iframe.onload = () => {
            setTimeout(() => {
                this.isExporting = false;
                btn.prop('disabled', false).html(original);
                this.updateExportButtonText();
                if (document.body.contains(iframe)) document.body.removeChild(iframe);
            }, 800);
        };
        iframe.src = `actions/export_categories.php?${params}`;
        document.body.appendChild(iframe);
    }

    // =========================================================
    //  Utilities
    // =========================================================
    escapeHtml(text) {
        if (text == null) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    formatDate(d) {
        try {
            const date = new Date(d);
            return date.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        } catch { return d; }
    }

    showError(msg) {
        $('#categoriesTableBody').html(`
            <tr>
                <td colspan="6" class="text-center text-danger py-4">
                    <i class="feather-alert-circle" style="font-size:2rem;"></i>
                    <p class="mt-2">${this.escapeHtml(msg)}</p>
                    <button class="btn btn-outline-primary btn-sm mt-2" onclick="categoriesManager.loadCategories()">
                        <i class="feather-refresh-cw me-1"></i> Try Again
                    </button>
                </td>
            </tr>
        `);
    }

    showToast(type, message) {
        $('.toast-container').remove();
        const bg   = type === 'success' ? 'bg-success' : type === 'warning' ? 'bg-warning' : 'bg-danger';
        const icon = type === 'success' ? 'check-circle' : type === 'warning' ? 'alert-triangle' : 'alert-circle';

        const toast = $(`
            <div class="toast align-items-center text-white ${bg} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body"><i class="feather-${icon} me-2"></i> ${this.escapeHtml(message)}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `);
        const container = $('<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:9999;"></div>');
        container.append(toast);
        $('body').append(container);

        new bootstrap.Toast(toast[0], { delay: type === 'success' ? 3000 : 5000 }).show();
        toast.on('hidden.bs.toast', function () {
            $(this).closest('.toast-container').remove();
        });
    }
}

$(document).ready(function () {
    if (typeof feather !== 'undefined') feather.replace();
    window.categoriesManager = new CategoriesManager();
});

function cleanupExportFrame() {
    const f = document.getElementById('exportFrame');
    if (f && document.body.contains(f)) document.body.removeChild(f);
}
$(window).on('beforeunload', cleanupExportFrame);