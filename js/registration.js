$(function(){
    var step = 1;
    var tenantId = $('#tenant_id').val() || '';

    // Industry "Other": reveal the free-text category input
    function toggleIndustryOther() {
        if ($('#industry').val() === 'other') {
            $('#industryOtherWrap').show();
            $('#industry_other').focus();
        } else {
            $('#industryOtherWrap').hide();
        }
    }
    $('#industry').on('change', toggleIndustryOther);
    toggleIndustryOther();
    
    function showStep(n) {
        // Hide all steps
        $('.step').removeClass('active');
        $('.step[data-step="'+n+'"]').addClass('active');
        
        // Update progress bar
        updateProgress(n);
        step = n;
        
        // Auto-populate admin email if entering step 2
        if (n === 2) {
            autoPopulateAdminEmail();
        }
    }

    // Auto-advance if resumed from marketing email or previous session
    if ($('#resumed_mode').val() === '1' && tenantId) {
        showStep(2);
        $('#use_business_email').prop('checked', true);
        autoPopulateAdminEmail();
        showResult('Welcome back! Your store workspace is ready. Enter your administrator details to complete registration.', true);
    }

    function updateProgress(currentStep) {
        $('.progress-step').each(function() {
            const stepNum = parseInt($(this).data('step'));
            $(this).removeClass('active completed');
            
            if (stepNum === currentStep) {
                $(this).addClass('active');
            } else if (stepNum < currentStep) {
                $(this).addClass('completed');
            }
        });
    }

    function showResult(html, success) {
        var $r = $('#reg-result');
        if ($r.length === 0) {
            // Create result element if it doesn't exist - place it at the top of form-content
            $('.form-content').prepend('<div id="reg-result" style="padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; font-weight: 500; display: none;"></div>');
            $r = $('#reg-result');
        }
        
        $r.html(html).show();
        
        if (success) {
            $r.css({
                'background': 'linear-gradient(135deg, #d1fae5, #a7f3d0)',
                'color': '#065f46',
                'border': '1px solid #6ee7b7'
            });
        } else {
            $r.css({
                'background': 'linear-gradient(135deg, #fee2e2, #fecaca)',
                'color': '#991b1b',
                'border': '1px solid #f87171'
            });
        }
        
        // Scroll to result
        $r[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // STEP 1: Business Details - Next button
    $(document).on('click', '.step[data-step="1"] .btn-primary', function(e){
        e.preventDefault();
        
        var isGoogle = $('#via_google').val() === '1';
        var payload = {
            action: 'create_tenant',
            csrf: $('#csrf_token').val(),
            company_name: $('#company_name').val().trim(),
            industry: $('#industry').val(),
            industry_other: $('#industry_other').val().trim(),
            company_phone: $('#company_phone').val().trim(),
            company_email: $('#company_email').val().trim(),
            company_address: $('#company_address').val().trim(),
            country: $('#country').val(),
            currency: $('#currency').val(),
            via_google: isGoogle ? 1 : 0,
            google_name: $('#google_name').val().trim(),
            google_email: $('#google_email').val().trim()
        };
        
        if (!payload.company_name) {
            showResult('Please enter your business / company name.', false);
            return;
        }

        if (!payload.industry) {
            showResult('Please select your business industry.', false);
            return;
        }

        if (payload.industry === 'other' && !payload.industry_other) {
            showResult('Please tell us what your business does, or choose a category from the list above.', false);
            $('#industry_other').focus();
            return;
        }

        if (!payload.company_email) {
            showResult('Business email is compulsory for registration.', false);
            return;
        }
        
        showResult('Saving business details...', true);
        
        $.post('register.php', payload, function(res){
            if (res.success) {
                tenantId = res.tenant_id;
                $('#tenant_id').val(tenantId);
                
                if (res.via_google) {
                    showResult('Business created! Proceed with optional settings or jump straight to plan selection.', true);
                    showStep(3);
                } else {
                    showStep(2);
                    showResult('Business details saved successfully!', true);
                }
            } else {
                console.log(res.error);
                showResult(res.error || 'Failed to save business details', false);
            }
        },'json').fail(function(){ 
            showResult('Server error. Please try again.', false); 
        });
    });

    // STEP 2: Administrator - Back button
    $(document).on('click', '.step[data-step="2"] .btn-secondary', function(e){
        e.preventDefault();
        showStep(1);
    });

    // Handle "Use business email" checkbox
    $(document).on('change', '#use_business_email', function() {
        const $adminEmail = $('#admin_email');
        const $companyEmail = $('#company_email');
        
        if ($(this).is(':checked')) {
            const businessEmail = $companyEmail.val().trim();
            if (businessEmail) {
                $adminEmail.val(businessEmail);
                $adminEmail.prop('readonly', true);
                $adminEmail.css({
                    'background-color': '#f9fafb',
                    'cursor': 'not-allowed'
                });
            } else {
                $(this).prop('checked', false);
                showResult('Please enter a business email in Step 1 first.', false);
            }
        } else {
            $adminEmail.val('');
            $adminEmail.prop('readonly', false);
            $adminEmail.css({
                'background-color': 'white',
                'cursor': 'text'
            });
        }
    });

    // Auto-populate admin email when entering Step 2 if business email exists and checkbox is checked
    function autoPopulateAdminEmail() {
        const $useBusinessEmail = $('#use_business_email');
        const $adminEmail = $('#admin_email');
        const $companyEmail = $('#company_email');
        
        if ($useBusinessEmail.is(':checked')) {
            const businessEmail = $companyEmail.val().trim();
            if (businessEmail) {
                $adminEmail.val(businessEmail);
                $adminEmail.prop('readonly', true);
                $adminEmail.css({
                    'background-color': '#f9fafb',
                    'cursor': 'not-allowed'
                });
            }
        }
    }

    // STEP 2: Administrator - Next button
    $(document).on('click', '.step[data-step="2"] .btn-primary', function(e){
        e.preventDefault();
        
        var name = $('#admin_name').val().trim();
        var email = $('#admin_email').val().trim();
        var pw = $('#password').val();
        var pw2 = $('#admin_password_confirm').val();
        
        if (!name || !email || !pw || !pw2) {
            showResult('Please complete all administrator fields.', false);
            return;
        }
        
        if (pw !== pw2) {
            showResult('Passwords do not match.', false);
            return;
        }
        
        if (pw.length < 8) {
            showResult('Password must be at least 8 characters long.', false);
            return;
        }
        
        if (!tenantId && $('#tenant_id').val()) tenantId = $('#tenant_id').val();
        if (!tenantId) { 
            showResult('Missing tenant reference. Please go back to step 1.', false); 
            return; 
        }

        showResult('Creating administrator account...', true);
        
        $.post('register.php', {
            action: 'create_user',
            csrf: $('#csrf_token').val(),
            tenant_id: tenantId,
            admin_name: name,
            admin_email: email,
            admin_password: pw
        }, function(res){
            if (res.success) {
                showStep(3);
                showResult('Administrator account created successfully!', true);
            } else {
                showResult(res.error || 'Failed to create administrator account', false);
            }
        }, 'json').fail(function(){ 
            showResult('Server error. Please try again.', false); 
        });
    });

    // STEP 3: Business Settings - Back button
    $(document).on('click', '#step3_back_btn, .step[data-step="3"] .btn-secondary.back-btn', function(e){
        e.preventDefault();
        if ($('#via_google').val() === '1') {
            showStep(1);
        } else {
            showStep(2);
        }
    });

    // STEP 3: Skip & Update Later button
    $(document).on('click', '#step3_skip_btn', function(e){
        e.preventDefault();
        showResult('Settings skipped — you can update them anytime in Company Settings.', true);
        showStep(4);
    });

    // STEP 3: Business Settings - Save & Next button
    $(document).on('click', '#step3_next_btn, .step[data-step="3"] .btn-primary', function(e){
        e.preventDefault();
        
        if (!tenantId && $('#tenant_id').val()) tenantId = $('#tenant_id').val();
        if (!tenantId) { 
            showResult('Missing tenant reference. Please go back to step 1.', false); 
            return; 
        }
        
        var selectedGoals = [];
        $('input[name="onboard_goals"]:checked').each(function(){
            selectedGoals.push($(this).val());
        });

        var payload = {
            action: 'save_settings',
            csrf: $('#csrf_token').val(),
            tenant_id: tenantId,
            default_tax: $('#default_tax').val(),
            receipt_prefix: $('#receipt_prefix').val().trim(),
            features: selectedGoals
        };
        
        showResult('Saving business settings...', true);
        
        $.post('register.php', payload, function(res){
            if (res.success) {
                showStep(4);
                showResult('Settings saved successfully!', true);
            } else {
                showResult(res.error || 'Failed to save settings', false);
            }
        }, 'json').fail(function(){ 
            showResult('Server error. Please try again.', false); 
        });
    });

    // STEP 4: Choose Plan - Back button
    $(document).on('click', '.step[data-step="4"] .btn-secondary', function(e){
        e.preventDefault();
        showStep(3);
    });

    // Package card selection
    $(document).on('click', '.package-card', function(){
        $('.package-card').removeClass('selected');
        $(this).addClass('selected');

        var isEnterprise = $(this).data('is-enterprise') == 1 || $(this).find('.package-name').text().toLowerCase().includes('enterprise');
        if (isEnterprise) {
            $('#complete_reg_btn').html('Contact Us &amp; Register <span>→</span>');
        } else {
            $('#complete_reg_btn').html('Complete Registration <span>✓</span>');
        }
    });

    // STEP 4: Billing Cycle Toggle (Monthly vs Annual - Annual default)
    $(document).on('change', '#billingCycleToggle', function(){
        var isYearly = $(this).is(':checked');
        if (isYearly) {
            $('#labelMonthly').removeClass('active');
            $('#labelAnnual').addClass('active');
            $('.package-card').each(function(){
                var isTrial = $(this).data('is-trial') == 1;
                var isEnterprise = $(this).data('is-enterprise') == 1 || $(this).find('.package-name').text().toLowerCase().includes('enterprise');
                if (isEnterprise) {
                    $(this).find('.package-price').text('Custom');
                    $(this).find('.package-period').text('Contact us for further discussion');
                } else if (!isTrial) {
                    var yearlyPrice = parseFloat($(this).data('price-yearly')) || 0;
                    $(this).find('.package-price').text('KES ' + yearlyPrice.toLocaleString('en-US'));
                    $(this).find('.package-period').text('per year (Save 17%)');
                }
            });
        } else {
            $('#labelAnnual').removeClass('active');
            $('#labelMonthly').addClass('active');
            $('.package-card').each(function(){
                var isTrial = $(this).data('is-trial') == 1;
                var isEnterprise = $(this).data('is-enterprise') == 1 || $(this).find('.package-name').text().toLowerCase().includes('enterprise');
                if (isEnterprise) {
                    $(this).find('.package-price').text('Custom');
                    $(this).find('.package-period').text('Contact us for further discussion');
                } else if (!isTrial) {
                    var monthlyPrice = parseFloat($(this).data('price-monthly')) || 0;
                    $(this).find('.package-price').text('KES ' + monthlyPrice.toLocaleString('en-US'));
                    $(this).find('.package-period').text('per month');
                }
            });
        }
    });

    // STEP 4: Complete Registration button
    $(document).on('click', '#complete_reg_btn, .step[data-step="4"] .btn-primary', function(e){
        e.preventDefault();
        
        if (!$('#terms').is(':checked')) {
            showResult('You must agree to Terms of Service and Privacy Policy to continue.', false);
            return;
        }
        
        if (!tenantId && $('#tenant_id').val()) tenantId = $('#tenant_id').val();
        if (!tenantId) { 
            showResult('Missing tenant reference. Please go back and complete step 1.', false); 
            return; 
        }
        
        var selectedPlan = parseInt($('.package-card.selected').data('plan')) || 1;
        var isYearly = $('#billingCycleToggle').is(':checked');
        var billingCycle = isYearly ? 'yearly' : 'monthly';
        
        showResult('Finalizing your account & setting up business workspace...', true);
        
        $.post('register.php', {
            action: 'complete_registration',
            csrf: $('#csrf_token').val(),
            tenant_id: tenantId,
            plan: selectedPlan,
            billing_cycle: billingCycle
        }, function(res){
            if (res.success) {
                showResult('✓ Registration complete! Launching your business platform...', true);
                setTimeout(function(){
                    window.location.href = res.redirect || 'dashboard';
                }, 1200);
            } else {
                showResult(res.error || 'Failed to complete registration', false);
            }
        }, 'json').fail(function(xhr, status, error){ 
            console.error('AJAX Error:', status, error);
            showResult('Server error. Please try again.', false); 
        });
    });

    // Password strength indicator
    $(document).on('input', '#password', function() {
        const password = $(this).val();
        let strength = 0;
        const $strengthBar = $('#strengthBar');

        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;

        $strengthBar.removeClass('strength-weak strength-medium strength-strong');
        
        if (strength === 0) {
            $strengthBar.css('width', '0');
        } else if (strength <= 2) {
            $strengthBar.addClass('strength-weak');
        } else if (strength === 3) {
            $strengthBar.addClass('strength-medium');
        } else {
            $strengthBar.addClass('strength-strong');
        }
    });

    // Initialize - show first step
    showStep(1);
    
    // Add smooth scrolling for better UX
    $('html').css('scroll-behavior', 'smooth');
});