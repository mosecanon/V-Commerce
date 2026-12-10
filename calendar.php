<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
include_once 'inc/navigation.php';
include_once 'inc/sms.php';

global $pdo;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
$credits   = getTenantSMSCredits($tenant_id);
?>
<!-- FullCalendar CSS -->
<link rel="stylesheet" href="assets/plugins/fullcalendar/index.global.min.css" onerror="this.onerror=null;this.href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/main.min.css';">

<div class="page-wrapper">
  <div class="content">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
      <div class="page-title">
        <h4 class="fw-bold mb-1"><i class="ti ti-calendar me-2 text-primary"></i>Workspace Calendar &amp; Reminders</h4>
        <h6 class="text-muted">Schedule business meetings, appointments, and client calls with automated Email &amp; SMS alerts.</h6>
      </div>
      <div class="page-btn d-flex gap-2">
        <button class="btn btn-outline-secondary btn-sm" onclick="triggerManualReminderCheck()" title="Check and dispatch pending reminders">
          <i class="ti ti-bell-ringing me-1"></i>Check Reminders
        </button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createEventModal">
          <i class="ti ti-plus me-1"></i>Schedule Meeting
        </button>
      </div>
    </div>

    <!-- Info banner for Reminders -->
    <div class="alert alert-soft-primary alert-dismissible fade show d-flex align-items-center justify-content-between p-3 mb-4 border-0" role="alert" style="background: #eef2ff; border-left: 4px solid #4f46e5 !important; border-radius: 8px;">
      <div class="d-flex align-items-center">
        <i class="ti ti-clock-check fs-24 text-primary me-3"></i>
        <div>
          <strong class="text-dark">Smart Multi-Channel Reminders Active</strong>
          <div class="text-muted small">Choose whether to receive reminder alerts via <strong>Email</strong>, <strong>SMS</strong>, or <strong>Both</strong>. SMS reminders utilize your enterprise SMS quota (Current Balance: <strong><?= (int)$credits['balance'] ?> units</strong>).</div>
        </div>
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>

    <div class="row">
      <!-- Calendar Grid Area -->
      <div class="col-lg-9 col-md-12">
        <div class="card shadow-sm border-0 mb-4">
          <div class="card-body p-3 p-md-4">
            <div id="calendar"></div>
          </div>
        </div>
      </div>

      <!-- Sidebar: Quick Upcoming & Event Categories -->
      <div class="col-lg-3 col-md-12">
        <!-- Upcoming Events Card -->
        <div class="card shadow-sm border-0 mb-4">
          <div class="card-header bg-transparent border-bottom p-3">
            <h5 class="card-title mb-0 fw-bold fs-15"><i class="ti ti-list-check me-2 text-primary"></i>Upcoming Events</h5>
          </div>
          <div class="card-body p-3">
            <div id="upcomingEventsList">
              <div class="text-center py-4 text-muted">
                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                <div class="small">Loading upcoming events...</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Legend / Event Tags Card -->
        <div class="card shadow-sm border-0 mb-4">
          <div class="card-header bg-transparent border-bottom p-3">
            <h5 class="card-title mb-0 fw-bold fs-15"><i class="ti ti-color-swatch me-2 text-primary"></i>Meeting Types</h5>
          </div>
          <div class="card-body p-3">
            <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small">
              <li class="d-flex align-items-center"><span class="badge rounded-circle p-1 me-2" style="background:#0d6efd; width:12px; height:12px;"></span> Client Meetings / Demos</li>
              <li class="d-flex align-items-center"><span class="badge rounded-circle p-1 me-2" style="background:#198754; width:12px; height:12px;"></span> Sales &amp; Revenue Review</li>
              <li class="d-flex align-items-center"><span class="badge rounded-circle p-1 me-2" style="background:#6f42c1; width:12px; height:12px;"></span> Operations &amp; Team Catch-up</li>
              <li class="d-flex align-items-center"><span class="badge rounded-circle p-1 me-2" style="background:#fd7e14; width:12px; height:12px;"></span> Supplier Consultations</li>
              <li class="d-flex align-items-center"><span class="badge rounded-circle p-1 me-2" style="background:#dc3545; width:12px; height:12px;"></span> Urgent Tasks / Deadlines</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ================= CREATE EVENT MODAL ================= -->
<div class="modal fade" id="createEventModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title text-white fw-bold"><i class="ti ti-calendar-plus me-2"></i>Schedule Meeting / Event</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="createEventForm" onsubmit="handleCreateEvent(event)">
        <input type="hidden" name="action" value="create">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-bold">Meeting / Event Title <span class="text-danger">*</span></label>
              <input type="text" name="title" class="form-control form-control-lg" placeholder="e.g. Q4 Strategy Review with Alex" required>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-bold">Start Date &amp; Time <span class="text-danger">*</span></label>
              <input type="datetime-local" name="start_time" id="create_start_time" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-bold">End Date &amp; Time <span class="text-danger">*</span></label>
              <input type="datetime-local" name="end_time" id="create_end_time" class="form-control" required>
            </div>

            <div class="col-md-8">
              <label class="form-label fw-bold">Location or Video Call Link</label>
              <div class="input-group">
                <span class="input-group-text"><i class="ti ti-map-pin"></i></span>
                <input type="text" name="location" class="form-control" placeholder="Boardroom 2, or https://meet.google.com/xyz">
              </div>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold">Color Code</label>
              <select name="color" class="form-select">
                <option value="#0d6efd" selected>🔵 Blue (Client / General)</option>
                <option value="#198754">🟢 Green (Sales / Finance)</option>
                <option value="#6f42c1">🟣 Purple (Team / Strategy)</option>
                <option value="#fd7e14">🟠 Orange (Supplier / Logistics)</option>
                <option value="#dc3545">🔴 Red (Urgent / Deadline)</option>
              </select>
            </div>

            <!-- Reminder Channel Selector -->
            <div class="col-md-6">
              <label class="form-label fw-bold text-primary"><i class="ti ti-bell-ringing me-1"></i>Reminder Channel <span class="text-danger">*</span></label>
              <select name="reminder_channel" class="form-select form-select-md border-primary" required>
                <option value="both" selected>Both Email &amp; SMS (Recommended)</option>
                <option value="email">Email Only</option>
                <option value="sms">SMS Only</option>
                <option value="none">No Reminder</option>
              </select>
              <small class="text-muted">How would you like to receive the automated notification?</small>
            </div>

            <!-- Reminder Timing Selector -->
            <div class="col-md-6">
              <label class="form-label fw-bold text-primary"><i class="ti ti-alarm me-1"></i>Reminder Timing <span class="text-danger">*</span></label>
              <select name="reminder_lead_minutes" class="form-select border-primary" required>
                <option value="15" selected>15 minutes before meeting</option>
                <option value="30">30 minutes before meeting</option>
                <option value="60">1 hour before meeting</option>
                <option value="120">2 hours before meeting</option>
                <option value="1440">1 day before meeting</option>
              </select>
              <small class="text-muted">Lead time before the start of the event.</small>
            </div>

            <div class="col-12">
              <label class="form-label fw-bold">Additional Attendee Emails / Phones (Optional)</label>
              <input type="text" name="attendees" class="form-control" placeholder="alex@example.com, 0712345678, sarah@company.com">
              <small class="text-muted">Separate multiple emails or phone numbers with commas to notify team members or clients.</small>
            </div>

            <div class="col-12">
              <label class="form-label fw-bold">Meeting Notes / Agenda</label>
              <textarea name="description" class="form-control" rows="3" placeholder="Outline the meeting agenda, points of discussion, or action items..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary px-4" id="saveEventBtn">Save &amp; Schedule</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= VIEW / EDIT EVENT MODAL ================= -->
<div class="modal fade" id="viewEventModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header" id="viewEventHeader" style="background:#0d6efd; color:#fff;">
        <h5 class="modal-title text-white fw-bold" id="viewEventTitle"><i class="ti ti-calendar-event me-2"></i>Event Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="editEventForm" onsubmit="handleUpdateEvent(event)">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="edit_event_id">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-bold">Meeting / Event Title <span class="text-danger">*</span></label>
              <input type="text" name="title" id="edit_title" class="form-control form-control-lg" required>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-bold">Start Date &amp; Time <span class="text-danger">*</span></label>
              <input type="datetime-local" name="start_time" id="edit_start_time" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-bold">End Date &amp; Time <span class="text-danger">*</span></label>
              <input type="datetime-local" name="end_time" id="edit_end_time" class="form-control" required>
            </div>

            <div class="col-md-8">
              <label class="form-label fw-bold">Location or Video Call Link</label>
              <input type="text" name="location" id="edit_location" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold">Color Code</label>
              <select name="color" id="edit_color" class="form-select">
                <option value="#0d6efd">🔵 Blue (Client / General)</option>
                <option value="#198754">🟢 Green (Sales / Finance)</option>
                <option value="#6f42c1">🟣 Purple (Team / Strategy)</option>
                <option value="#fd7e14">🟠 Orange (Supplier / Logistics)</option>
                <option value="#dc3545">🔴 Red (Urgent / Deadline)</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-bold text-primary"><i class="ti ti-bell-ringing me-1"></i>Reminder Channel</label>
              <select name="reminder_channel" id="edit_reminder_channel" class="form-select border-primary" required>
                <option value="both">Both Email &amp; SMS</option>
                <option value="email">Email Only</option>
                <option value="sms">SMS Only</option>
                <option value="none">No Reminder</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-bold text-primary"><i class="ti ti-alarm me-1"></i>Reminder Timing</label>
              <select name="reminder_lead_minutes" id="edit_reminder_lead_minutes" class="form-select border-primary" required>
                <option value="15">15 minutes before meeting</option>
                <option value="30">30 minutes before meeting</option>
                <option value="60">1 hour before meeting</option>
                <option value="120">2 hours before meeting</option>
                <option value="1440">1 day before meeting</option>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label fw-bold">Additional Attendee Emails / Phones</label>
              <input type="text" name="attendees" id="edit_attendees" class="form-control">
            </div>

            <div class="col-12">
              <label class="form-label fw-bold">Meeting Notes / Agenda</label>
              <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
            </div>

            <div class="col-12" id="reminderStatusBox"></div>
          </div>
        </div>
        <div class="modal-footer bg-light d-flex justify-content-between">
          <button type="button" class="btn btn-danger" onclick="handleDeleteCurrentEvent()">
            <i class="ti ti-trash me-1"></i>Delete Meeting
          </button>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="updateEventBtn">Update Changes</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- FullCalendar Library Script Fallback -->
<script src="assets/plugins/fullcalendar/index.global.min.js"></script>
<script>
if (typeof FullCalendar === 'undefined') {
    document.write('<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"><\/script>');
}
</script>

<script>
let calendar = null;

document.addEventListener('DOMContentLoaded', function() {
    initCalendar();
    loadUpcomingEvents();
    // Automatically trigger background reminder check on calendar open
    triggerManualReminderCheck(true);

    // Set default dates in create modal to next hour
    let now = new Date();
    now.setMinutes(0, 0, 0);
    now.setHours(now.getHours() + 1);
    let startIso = now.toISOString().slice(0, 16);
    now.setHours(now.getHours() + 1);
    let endIso = now.toISOString().slice(0, 16);
    document.getElementById('create_start_time').value = startIso;
    document.getElementById('create_end_time').value = endIso;
});

function initCalendar() {
    const calendarEl = document.getElementById('calendar');
    if (!calendarEl || typeof FullCalendar === 'undefined') return;

    calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
        },
        themeSystem: 'bootstrap5',
        navLinks: true,
        selectable: true,
        selectMirror: true,
        editable: true,
        dayMaxEvents: true,
        events: 'api/calendar/events.php',
        
        select: function(info) {
            let start = info.startStr;
            let end = info.endStr;
            if (start.length === 10) {
                start += 'T09:00';
                end = (end.length === 10) ? info.startStr + 'T10:00' : end;
            }
            document.getElementById('create_start_time').value = start.slice(0, 16);
            document.getElementById('create_end_time').value = end.slice(0, 16);
            let modal = new bootstrap.Modal(document.getElementById('createEventModal'));
            modal.show();
        },

        eventClick: function(info) {
            openEditEventModal(info.event);
        },

        eventDrop: function(info) {
            handleEventDrop(info);
        },

        eventResize: function(info) {
            handleEventDrop(info);
        }
    });

    calendar.render();
}

function openEditEventModal(event) {
    const props = event.extendedProps || {};
    document.getElementById('edit_event_id').value = event.id;
    document.getElementById('edit_title').value = event.title;
    
    // Format dates for datetime-local
    let s = new Date(event.start);
    let sStr = new Date(s.getTime() - (s.getTimezoneOffset() * 60000)).toISOString().slice(0, 16);
    document.getElementById('edit_start_time').value = sStr;

    if (event.end) {
        let e = new Date(event.end);
        let eStr = new Date(e.getTime() - (e.getTimezoneOffset() * 60000)).toISOString().slice(0, 16);
        document.getElementById('edit_end_time').value = eStr;
    } else {
        document.getElementById('edit_end_time').value = sStr;
    }

    document.getElementById('edit_location').value = props.location || '';
    document.getElementById('edit_color').value = event.backgroundColor || '#0d6efd';
    document.getElementById('edit_reminder_channel').value = props.reminder_channel || 'both';
    document.getElementById('edit_reminder_lead_minutes').value = props.reminder_lead_minutes || 15;
    document.getElementById('edit_attendees').value = props.attendees || '';
    document.getElementById('edit_description').value = props.description || '';

    // Reminder status badge
    let statusBox = document.getElementById('reminderStatusBox');
    let channelLabel = (props.reminder_channel === 'both') ? 'Email & SMS' : (props.reminder_channel === 'email' ? 'Email Only' : (props.reminder_channel === 'sms' ? 'SMS Only' : 'Disabled'));
    let sentBadge = (props.reminder_sent == 1) 
        ? '<span class="badge bg-success"><i class="ti ti-check me-1"></i>Reminder Sent</span>' 
        : '<span class="badge bg-warning text-dark"><i class="ti ti-clock me-1"></i>Reminder Pending Scheduled Dispatch</span>';
    
    statusBox.innerHTML = `
        <div class="p-2 rounded bg-light border d-flex align-items-center justify-content-between small">
            <div><i class="ti ti-bell me-1 text-primary"></i> <strong>Alert Mode:</strong> ${channelLabel} (${props.reminder_lead_minutes || 15}m lead)</div>
            <div>${sentBadge}</div>
        </div>
    `;

    document.getElementById('viewEventHeader').style.background = event.backgroundColor || '#0d6efd';

    let modal = new bootstrap.Modal(document.getElementById('viewEventModal'));
    modal.show();
}

function handleCreateEvent(e) {
    e.preventDefault();
    const btn = document.getElementById('saveEventBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Scheduling...';

    const form = document.getElementById('createEventForm');
    const formData = new FormData(form);

    fetch('api/calendar/events.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = 'Save &amp; Schedule';
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('createEventModal')).hide();
            form.reset();
            calendar.refetchEvents();
            loadUpcomingEvents();
            if (typeof showToast === 'function') {
                showToast(data.message, 'success');
            } else {
                alert(data.message);
            }
        } else {
            alert(data.message || 'Error creating event');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = 'Save &amp; Schedule';
        alert('Request failed: ' + err);
    });
}

function handleUpdateEvent(e) {
    e.preventDefault();
    const btn = document.getElementById('updateEventBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Updating...';

    const form = document.getElementById('editEventForm');
    const formData = new FormData(form);

    fetch('api/calendar/events.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = 'Update Changes';
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('viewEventModal')).hide();
            calendar.refetchEvents();
            loadUpcomingEvents();
            if (typeof showToast === 'function') {
                showToast(data.message, 'success');
            } else {
                alert(data.message);
            }
        } else {
            alert(data.message || 'Error updating event');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = 'Update Changes';
        alert('Update error: ' + err);
    });
}

function handleDeleteCurrentEvent() {
    const id = document.getElementById('edit_event_id').value;
    if (!id) return; return window.AppConfirm('Are you sure you want to cancel and remove this scheduled meeting?').then(function (ok) { if (!ok) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    fetch('api/calendar/events.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('viewEventModal')).hide();
            calendar.refetchEvents();
            loadUpcomingEvents();
            if (typeof showToast === 'function') {
                showToast(data.message, 'success');
            } else {
                alert(data.message);
            }
        } else {
            alert(data.message || 'Error removing event');
        }
    })
    .catch(err => alert('Delete error: ' + err));
    });
}

function handleEventDrop(info) {
    let s = new Date(info.event.start);
    let sStr = s.toISOString().slice(0, 19).replace('T', ' ');
    let eStr = info.event.end ? (new Date(info.event.end)).toISOString().slice(0, 19).replace('T', ' ') : sStr;

    const formData = new FormData();
    formData.append('action', 'reschedule');
    formData.append('id', info.event.id);
    formData.append('start_time', sStr);
    formData.append('end_time', eStr);

    fetch('api/calendar/events.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            info.revert();
            alert(data.message || 'Reschedule failed');
        } else {
            loadUpcomingEvents();
        }
    })
    .catch(() => info.revert());
}

function loadUpcomingEvents() {
    fetch('api/calendar/events.php')
    .then(r => r.json())
    .then(events => {
        const box = document.getElementById('upcomingEventsList');
        if (!Array.isArray(events) || events.length === 0) {
            box.innerHTML = '<div class="text-center py-4 text-muted small"><i class="ti ti-calendar-off fs-24 d-block mb-1"></i>No upcoming meetings scheduled.</div>';
            return;
        }

        // Sort by start date ascending
        events.sort((a,b) => new Date(a.start) - new Date(b.start));
        let html = '<div class="list-group list-group-flush">';
        events.slice(0, 5).forEach(ev => {
            let dt = new Date(ev.start);
            let timeStr = dt.toLocaleDateString('en-KE', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
            let channelIcon = (ev.extendedProps.reminder_channel === 'both') ? '<i class="ti ti-bell-ringing text-primary" title="Email & SMS alert"></i>' : 
                              ((ev.extendedProps.reminder_channel === 'sms') ? '<i class="ti ti-message text-success" title="SMS alert"></i>' : 
                              ((ev.extendedProps.reminder_channel === 'email') ? '<i class="ti ti-mail text-info" title="Email alert"></i>' : ''));

            html += `
                <div class="list-group-item px-0 py-2 border-bottom">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="badge" style="background:${ev.backgroundColor || '#0d6efd'}; font-size:10px;">${timeStr}</span>
                        ${channelIcon}
                    </div>
                    <div class="fw-bold text-dark text-truncate" style="font-size:13px;" title="${ev.title}">${ev.title}</div>
                    ${ev.extendedProps.location ? `<div class="text-muted small text-truncate"><i class="ti ti-map-pin me-1"></i>${ev.extendedProps.location}</div>` : ''}
                </div>
            `;
        });
        html += '</div>';
        box.innerHTML = html;
    })
    .catch(() => {});
}

function triggerManualReminderCheck(silent = false) {
    fetch('api/calendar/send_reminders.php')
    .then(r => r.json())
    .then(data => {
        if (!silent && data.success) {
            let msg = `Reminder engine executed. Processed: ${data.processed_events} events. Emails sent: ${data.emails_sent}, SMS sent: ${data.sms_sent}.`;
            if (typeof showToast === 'function') {
                showToast(msg, 'success');
            } else {
                alert(msg);
            }
        }
    })
    .catch(() => {});
}
</script>

<?php include_once 'inc/footer.php'; ?>
