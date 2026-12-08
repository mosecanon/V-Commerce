$(function () {
    const API = 'api/v1/';
    let step = 1, tenantId = $('#tenant_id').val() || '', viaGoogle = false, resendTimer = null;

    /* ---------- populate all countries + currencies ---------- */
    const $country = $('#country');
    COUNTRIES.forEach(c => $country.append(`<option value="${c[0]}">${c[1]}</option>`));
    const $currency = $('#currency');
    CURRENCIES.forEach(c => $currency.append(`<option value="${c[0]}">${c[0]} - ${c[1]}</option>`));
    $currency.val('KES');
    $country.val('KE');

    /* ---------- Google onboarding prefill (set by api/v1/google.php callback) ---------- */
    const params = new URLSearchParams(location.search);
    if (params.get('onboard') === '1') {
        viaGoogle = params.get('via') === 'google';
        const email = params.get('email') || '';
        const nm    = params.get('name') || '';
        if (nm) {
            $('#admin_name').val(nm);
            if ($('#company_name').val() === '') $('#company_name').attr('placeholder', `${nm}'s Business`);
        }
        if (email) {
            $('#admin_email').val(email).prop('readonly', true);
            $('#use_business_email').prop('checked', true).prop('disabled', true);
        }
        if (viaGoogle) $('#passwordFields').hide();
    }

    /* ---------- step navigation ---------- */
    function showStep(n) {
        $('.step').removeClass('active');
        $(`.step[data-step="${n}"]`).addClass('active');
        $('.progress-step').each(function () {
            const s = parseInt($(this).data('step'), 10);
            $(this).removeClass('active completed');
            if (s === n) $(this).addClass('active');
            else if (s < n) $(this).addClass('completed');
        });
        step = n;
        if (n === 2) autoFillBusinessEmail();
        if (n === 3) $('#otp-digit-1').trigger('focus');
        $('.form-content').get(0).scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function showResult(html, ok) {
        const $r = $('#reg-result');
        $r.html(html).removeClass('ok bad').addClass(ok ? 'ok' : 'bad').show();
    }

    function post(action, data) {
        return $.ajax({
            url: API + 'register.php', type: 'POST', dataType: 'json',
            data: Object.assign({ action, csrf: $('#csrf_token').val() }, data || {})
        });
    }

    function startResendCountdown($btn, $label) {
        let s = 60;
        $btn.prop('disabled', true);
        clearInterval(resendTimer);
        $label.text(`Resend available in ${s}s`);
        resendTimer = setInterval(() => {
            s--;
            if (s <= 0) { clearInterval(resendTimer); $btn.prop('disabled', false); $label.text(''); }
            else $label.text(`Resend available in ${s}s`);
        }, 1000);
    }

    /* ---------- Google button ---------- */
    $(document).on('click', '#googleBtn', () => { window.location.href = API + 'google.php?action=redirect'; });

    /* ================= STEP 1 : business ================= */
    $(document).on('click', '#btnStep1Next', function (e) {
        e.preventDefault();
        const payload = {
            company_name: $('#company_name').val().trim(),
            industry: $('#industry').val(),
            company_phone: $('#company_phone').val().trim(),
            company_email: $('#company_email').val().trim(),
            company_address: $('#company_address').val().trim(),
            country: $('#country').val() ? $('#country option:selected').text() : '',  // tenants.country is varchar(100) — store the NAME
            currency: $('#currency').val()
        };
        if (!payload.company_name) return showResult('Please enter your business / company name.', false);
        showResult('Saving business details...', true);
        post('create_tenant', payload).done(res => {
            if (res.success) {
                tenantId = res.tenant_id;
                $('#tenant_id').val(tenantId);
                showStep(2);
                showResult('Business details saved.', true);
            } else showResult(res.error || 'Failed to save business details.', false);
        }).fail(() => showResult('Server error. Please try again.', false));
    });

    /* ================= STEP 2 : admin ================= */
    function autoFillBusinessEmail() {
        if ($('#use_business_email').is(':checked')) {
            const be = $('#company_email').val().trim();
            if (be) $('#admin_email').val(be).prop('readonly', true);
        }
    }
    $(document).on('change', '#use_business_email', function () {
        if ($(this).is(':checked')) {
            const be = $('#company_email').val().trim();
            if (be) $('#admin_email').val(be).prop('readonly', true);
            else { $(this).prop('checked', false); showResult('Enter a business email in Step 1 first.', false); }
        } else {
            $('#admin_email').val('').prop('readonly', false);
        }
    });

    $(document).on('click', '#btnStep2Back', e => { e.preventDefault(); showStep(1); });

    $(document).on('click', '#btnStep2Next', function (e) {
        e.preventDefault();
        const name  = $('#admin_name').val().trim();
        const email = $('#admin_email').val().trim().toLowerCase();
        const pw    = $('#password').val();
        const pw2   = $('#admin_password_confirm').val();

        if (!name || !email) return showResult('Please complete the administrator name and email.', false);
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showResult('Enter a valid email address.', false);
        if (!viaGoogle) {
            if (!pw || !pw2) return showResult('Please enter and confirm your password.', false);
            if (pw !== pw2) return showResult('Passwords do not match.', false);
            if (pw.length < 8) return showResult('Password must be at least 8 characters.', false);
        }
        if (!tenantId) return showResult('Missing tenant reference. Please redo Step 1.', false);

        showResult('Creating your administrator account...', true);
        post('create_user', {
            tenant_id: tenantId, admin_name: name, admin_email: email, admin_password: viaGoogle ? '' : pw
        }).done(res => {
            if (res.success) {
                $('#otpEmailLabel').text(email);
                showStep(3);
                showResult('Account created! We sent a 6-digit code to your email.', true);
                startResendCountdown($('#btnResendReg'), $('#resendTimerReg'));
            } else showResult(res.error || 'Failed to create administrator account.', false);
        }).fail(() => showResult('Server error. Please try again.', false));
    });

    /* ================= STEP 3 : email OTP ================= */
    $(document).on('input', '.otp-digit', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 1);
        if (this.value) $(this).next('.otp-digit').focus();
    });
    $(document).on('keydown', '.otp-digit', function (e) {
        if (e.key === 'Backspace' && !this.value) $(this).prev('.otp-digit').focus();
    });
    $(document).on('paste', '.otp-row', function (e) {
        const digits = ((e.originalEvent.clipboardData || window.clipboardData).getData('text') || '').replace(/\D/g, '').slice(0, 6);
        if (digits.length) {
            e.preventDefault();
            $('.otp-digit').each((i, el) => { el.value = digits[i] || ''; });
            $(`.otp-digit`).eq(Math.min(digits.length, 5)).focus();
        }
    });
    const regCode = () => $('.otp-digit').map((_, el) => el.value).get().join('');

    $(document).on('click', '#btnStep3Back', e => { e.preventDefault(); showStep(2); });

    $(document).on('click', '#btnVerifyEmail', function (e) {
        e.preventDefault();
        const code = regCode();
        if (code.length !== 6) return showResult('Enter the 6-digit code from your email.', false);
        showResult('Verifying code...', true);
        post('verify_email', { code }).done(res => {
            if (res.success) { showStep(4); showResult('Email verified! A few optional settings remain — or skip them.', true); }
            else showResult(res.error || 'Verification failed.', false);
        }).fail(() => showResult('Server error. Please try again.', false));
    });

    $(document).on('click', '#btnResendReg', function (e) {
        e.preventDefault();
        post('resend_otp', {}).done(res => {
            if (res.success) {
                showResult('A new code has been sent.', true);
                startResendCountdown($('#btnResendReg'), $('#resendTimerReg'));
            } else showResult(res.error || 'Could not resend right now.', false);
        }).fail(() => showResult('Server error. Please try again.', false));
    });

    /* ================= STEP 4 : settings (skippable) ================= */
    $(document).on('click', '#btnStep4Back', e => { e.preventDefault(); showStep(3); });

    function saveSettings(then) {
        showResult('Saving settings...', true);
        post('save_settings', {
            tenant_id: tenantId,
            default_tax: $('#default_tax').val(),
            receipt_prefix: $('#receipt_prefix').val().trim()
        }).done(res => {
            if (res.success) then();
            else showResult(res.error || 'Failed to save settings.', false);
        }).fail(() => showResult('Server error. Please try again.', false));
    }
    $(document).on('click', '#btnStep4Next', e => { e.preventDefault(); saveSettings(() => { showStep(5); showResult('Settings saved. Choose a plan — or skip and start free.', true); }); });
    $(document).on('click', '#btnSkipSettings', e => { e.preventDefault(); showStep(5); showResult('No problem — you can change these later in Settings.', true); });

    /* ================= STEP 5 : plan (skippable) ================= */
    $(document).on('click', '#btnStep5Back', e => { e.preventDefault(); showStep(4); });
    $(document).on('click', '.package-card', function () {
        $('.package-card').removeClass('selected');
        $(this).addClass('selected');
    });

    function complete(planId) {
        if (!$('#terms').is(':checked')) return showResult('Please agree to the Terms of Service and Privacy Policy.', false);
        showResult('Finalizing your workspace...', true);
        post('complete_registration', { tenant_id: tenantId, plan: planId }).done(res => {
            if (res.success) {
                showResult('Registration complete! Redirecting to sign in...', true);
                setTimeout(() => { window.location.href = res.redirect || 'signin.php?registered=1'; }, 1400);
            } else showResult(res.error || 'Failed to complete registration.', false);
        }).fail(() => showResult('Server error. Please try again.', false));
    }
    $(document).on('click', '#btnComplete', e => { e.preventDefault(); complete(parseInt($('.package-card.selected').data('plan'), 10) || 1); });
    $(document).on('click', '#btnSkipPlan', e => { e.preventDefault(); $('.package-card[data-plan="1"]').addClass('selected'); complete(1); });

    /* ---------- password strength ---------- */
    $(document).on('input', '#password', function () {
        const pw = $(this).val();
        let s = 0;
        if (pw.length >= 8) s++;
        if (pw.match(/[a-z]/) && pw.match(/[A-Z]/)) s++;
        if (pw.match(/[0-9]/)) s++;
        if (pw.match(/[^a-zA-Z0-9]/)) s++;
        const $b = $('#strengthBar');
        $b.removeClass('strength-weak strength-medium strength-strong');
        if (s <= 2 && s > 0) $b.addClass('strength-weak');
        else if (s === 3) $b.addClass('strength-medium');
        else if (s >= 4) $b.addClass('strength-strong');
    });

    showStep(1);
});