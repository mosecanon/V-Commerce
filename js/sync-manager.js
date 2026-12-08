/**
 * V-COMMERCE OFFLINE & CLOUD SYNC MANAGER
 * Manages connectivity detection, background sync polling, and UI indicators
 */

(function () {
    'use strict';

    let syncState = {
        online: navigator.onLine,
        pending: 0,
        lastSync: 'Checking...',
        cloudUrl: '',
        syncing: false
    };

    function initSyncManager() {
        injectSyncUI();
        bindEvents();
        checkSyncStatus();

        // Background interval check every 25 seconds
        setInterval(checkSyncStatus, 25000);
    }

    function injectSyncUI() {
        // Target container in header / nav
        const headerRight = document.querySelector('.pos-header .d-flex.align-items-center') 
                         || document.querySelector('.header .nav') 
                         || document.querySelector('.navbar-nav')
                         || document.body;

        const pill = document.createElement('div');
        pill.id = 'vpos-sync-indicator';
        pill.className = 'd-inline-flex align-items-center me-3 px-2 py-1 rounded-pill cursor-pointer shadow-sm';
        pill.style.cssText = 'background: #f1f5f9; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; border: 1px solid #cbd5e1;';
        pill.innerHTML = `
            <span id="vpos-sync-dot" class="spinner-grow spinner-grow-sm text-secondary me-1" style="width: 8px; height: 8px;" role="status"></span>
            <span id="vpos-sync-text" class="text-secondary">Checking Sync...</span>
        `;
        pill.title = 'Click to view Offline & Cloud Backup details';

        pill.addEventListener('click', openSyncModal);

        if (headerRight !== document.body && headerRight.firstChild) {
            headerRight.insertBefore(pill, headerRight.firstChild);
        } else {
            pill.style.position = 'fixed';
            pill.style.bottom = '15px';
            pill.style.right = '15px';
            pill.style.zIndex = '9999';
            document.body.appendChild(pill);
        }

        // Modal for Sync Info
        injectSyncModal();
    }

    function injectSyncModal() {
        const modalHtml = `
        <div class="modal fade" id="vposSyncModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow-lg border-0 rounded-3">
                    <div class="modal-header bg-primary text-white py-2">
                        <h6 class="modal-title mb-0"><i class="ti ti-cloud-upload me-2"></i>Offline POS & Cloud Backup</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3">
                        <div class="d-flex align-items-center p-3 mb-3 rounded-2" id="vpos-modal-status-box" style="background:#f8fafc; border: 1px solid #e2e8f0;">
                            <div class="me-3 fs-1" id="vpos-modal-status-icon">☁️</div>
                            <div>
                                <h6 class="mb-0 fw-bold" id="vpos-modal-status-title">System Status</h6>
                                <p class="mb-0 small text-muted" id="vpos-modal-status-desc">Evaluating connection...</p>
                            </div>
                        </div>

                        <div class="list-group list-group-flush small mb-3 border rounded">
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="text-muted">Unsynced Offline Transactions:</span>
                                <span class="badge bg-warning text-dark fs-6" id="vpos-modal-pending">0</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="text-muted">Last Cloud Backup:</span>
                                <span class="fw-semibold" id="vpos-modal-last-sync">Never</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="text-muted">Device Identifier:</span>
                                <code id="vpos-modal-device">-</code>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Cloud Server Backup URL:</label>
                            <input type="text" id="vposCloudUrlInput" class="form-control form-control-sm" placeholder="https://v-commerce.veen.africa/api/sync">
                            <small class="text-muted">Online backup endpoint where transactions are synced.</small>
                        </div>

                        <div id="vposSyncAlert" class="alert d-none py-2 small mb-0"></div>
                    </div>
                    <div class="modal-footer py-2 bg-light">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="vposSaveConfigBtn">Save URL</button>
                        <button type="button" class="btn btn-sm btn-primary" id="vposTriggerSyncBtn">
                            <i class="ti ti-refresh me-1"></i> Sync Now
                        </button>
                    </div>
                </div>
            </div>
        </div>`;

        const wrapper = document.createElement('div');
        wrapper.innerHTML = modalHtml;
        document.body.appendChild(wrapper.firstElementChild);

        document.getElementById('vposTriggerSyncBtn').addEventListener('click', triggerManualSync);
        document.getElementById('vposSaveConfigBtn').addEventListener('click', saveSyncConfig);
    }

    function updateBadge() {
        const dot = document.getElementById('vpos-sync-dot');
        const text = document.getElementById('vpos-sync-text');
        const pill = document.getElementById('vpos-sync-indicator');
        if (!dot || !text || !pill) return;

        if (syncState.syncing) {
            pill.style.borderColor = '#38bdf8';
            pill.style.background = '#e0f2fe';
            dot.className = 'spinner-border spinner-border-sm text-info me-1';
            text.className = 'text-info';
            text.textContent = 'Syncing...';
            return;
        }

        var isOnline = (typeof navigator.onLine !== 'undefined' ? navigator.onLine : true) && (syncState.online !== false || navigator.onLine);

        if (!isOnline) {
            pill.style.borderColor = '#fca5a5';
            pill.style.background = '#fee2e2';
            dot.className = 'badge bg-danger rounded-circle p-1 me-1';
            dot.style.display = 'inline-block';
            text.className = 'text-danger';
            text.textContent = syncState.pending > 0 ? `Offline (${syncState.pending} queued)` : 'Offline Mode';
        } else if (syncState.pending > 0) {
            pill.style.borderColor = '#fcd34d';
            pill.style.background = '#fef3c7';
            dot.className = 'badge bg-warning rounded-circle p-1 me-1';
            text.className = 'text-dark';
            text.textContent = `${syncState.pending} Pending Backup`;
        } else {
            pill.style.borderColor = '#86efac';
            pill.style.background = '#dcfce7';
            dot.className = 'badge bg-success rounded-circle p-1 me-1';
            text.className = 'text-success';
            text.textContent = 'Cloud Synced';
        }
    }

    async function checkSyncStatus() {
        try {
            const res = await fetch('api/sync/status.php');
            const data = await res.json();
            if (data.success) {
                syncState.online = (typeof navigator.onLine !== 'undefined' ? navigator.onLine : true) || Boolean(data.online);
                syncState.pending = data.pending_count;
                syncState.lastSync = data.last_sync || 'Never';
                syncState.cloudUrl = data.cloud_url || '';
                syncState.deviceId = data.device_id || '-';
                syncState.cloudReachable = Boolean(data.cloud_reachable);

                updateBadge();

                // If online and we have pending offline transactions, trigger auto-sync!
                if (syncState.online && syncState.pending > 0 && !syncState.syncing && syncState.cloudReachable) {
                    triggerSyncPush();
                }
            }
        } catch (e) {
            syncState.online = typeof navigator.onLine !== 'undefined' ? navigator.onLine : true;
            updateBadge();
        }
    }

    async function triggerSyncPush() {
        if (syncState.syncing) return;
        syncState.syncing = true;
        updateBadge();

        try {
            const res = await fetch('api/sync/push.php', { method: 'POST' });
            const data = await res.json();
            if (data.success && data.synced > 0) {
                syncState.pending = data.remaining || 0;
                syncState.lastSync = data.timestamp || new Date().toLocaleString();
                if (typeof window.toast === 'function') {
                    window.toast(`Backed up ${data.synced} transactions to cloud!`, 'success');
                }
            }
        } catch (e) {
            console.warn('[Sync] Push failed:', e);
        } finally {
            syncState.syncing = false;
            updateBadge();
        }
    }

    async function triggerManualSync() {
        const btn = document.getElementById('vposTriggerSyncBtn');
        const alert = document.getElementById('vposSyncAlert');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Syncing...';
        alert.className = 'alert d-none';

        try {
            const res = await fetch('api/sync/push.php', { method: 'POST' });
            const data = await res.json();

            alert.classList.remove('d-none');
            if (data.success) {
                alert.className = 'alert alert-success py-2 small';
                alert.textContent = data.message || 'Sync completed successfully.';
                syncState.pending = data.remaining || 0;
                syncState.lastSync = data.timestamp || new Date().toLocaleString();
            } else {
                alert.className = 'alert alert-warning py-2 small';
                alert.textContent = data.message || data.error || 'Sync could not complete.';
            }

            // Also pull catalog updates
            await fetch('api/sync/pull.php');
            await checkSyncStatus();
            populateModalData();

        } catch (e) {
            alert.className = 'alert alert-danger py-2 small';
            alert.textContent = 'Connection error: ' + e.message;
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="ti ti-refresh me-1"></i> Sync Now';
        }
    }

    async function saveSyncConfig() {
        const urlInput = document.getElementById('vposCloudUrlInput');
        const newUrl = urlInput.value.trim();
        if (!newUrl) return;

        try {
            const res = await fetch('api/sync/save_settings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cloud_url: newUrl })
            });
            const data = await res.json();
            if (data.success) {
                syncState.cloudUrl = newUrl;
                const alert = document.getElementById('vposSyncAlert');
                alert.className = 'alert alert-success py-2 small';
                alert.textContent = 'Cloud URL updated successfully.';
                alert.classList.remove('d-none');
            }
        } catch (e) {
            console.error('Failed to save sync config', e);
        }
    }

    function openSyncModal() {
        populateModalData();
        const modal = new bootstrap.Modal(document.getElementById('vposSyncModal'));
        modal.show();
    }

    function populateModalData() {
        const title = document.getElementById('vpos-modal-status-title');
        const desc = document.getElementById('vpos-modal-status-desc');
        const icon = document.getElementById('vpos-modal-status-icon');
        const pending = document.getElementById('vpos-modal-pending');
        const lastSync = document.getElementById('vpos-modal-last-sync');
        const dev = document.getElementById('vpos-modal-device');
        const urlInput = document.getElementById('vposCloudUrlInput');

        pending.textContent = syncState.pending;
        lastSync.textContent = syncState.lastSync;
        dev.textContent = syncState.deviceId || '-';
        if (urlInput && syncState.cloudUrl) {
            urlInput.value = syncState.cloudUrl;
        }

        if (syncState.online) {
            icon.textContent = '🟢';
            title.textContent = 'Online & Connected to Cloud';
            desc.textContent = syncState.pending > 0 
                ? `${syncState.pending} offline transaction(s) queued for backup.`
                : 'All local sales are backed up to the cloud server.';
        } else {
            icon.textContent = '🔴';
            title.textContent = 'Offline Mode Active';
            desc.textContent = 'Transactions are saved locally on this machine and will automatically upload when reconnected.';
        }
    }

    function bindEvents() {
        window.addEventListener('online', () => {
            syncState.online = true;
            updateBadge();
            checkSyncStatus();
            if (syncState.cloudReachable) {
                triggerSyncPush();
            }
        });

        window.addEventListener('offline', () => {
            syncState.online = false;
            updateBadge();
        });
    }

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSyncManager);
    } else {
        initSyncManager();
    }

})();
