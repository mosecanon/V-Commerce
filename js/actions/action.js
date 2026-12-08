

$(document).on('submit', '#refundForm', function(e) {
  e.preventDefault();

  const $btn = $(this).find('button[type="submit"]');
  $btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i> Submitting...');

  $.ajax({
    url: 'actions/process_refund.php',
    type: 'POST',
    data: $(this).serialize(),
    dataType: 'json',
    success: function(response) {
       // console.log(response)
      $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Submit Refund Request');

      if (response.status === 'success') {
        showToast('Refund request submitted for approval.', 'success');
        $('#refunds-modal').modal('hide');
        $('#refundForm')[0].reset();
      } else if (response.status === 'pending') {
        showToast('Refund request is pending manager approval.', 'info');
        $('#refunds-modal').modal('hide');
        $('#refundForm')[0].reset();
      } else {
        showToast( response.message || 'An error occurred while processing the refund.', 'error' );
      }
    },
    error: function(xhr) {
      $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Submit Refund Request');
      //console.error(xhr.responseText);
      showToast('warning', 'Unexpected error. Please check console or contact support.');
    }
  });
});



$(document).ready(function() {

  // 🔹 Auto-fetch product details on barcode/SKU scan
  $('#product_code').on('change', function() {
    const sku = $(this).val().trim();
    if (!sku) return;

    $.ajax({
      url: 'actions/get_product_by_sku.php',
      type: 'GET',
      data: { sku: sku },
      dataType: 'json',
      success: function(response) {
        if (response.status === 'success') {
          $('#product_name').val(response.product.name);
          showToast('Product found: ' + response.product.name, 'success');
          playSound('success');
        } else {
          $('#product_name').val('');
          showToast('Product not found!', 'error');
          playSound('error');
        }
      },
      error: function() {
        showToast('Error connecting to server.', 'error');
        playSound('error');
      }
    });
  });

  // 🔹 Submit return request
    $(document).on('submit', '#returnForm', function(e) {
        e.preventDefault();

        const $form = $(this);
        const $btn = $form.find('button[type="submit"]');

        $btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i> Submitting...');

        $.ajax({
            url: 'actions/process_return.php',
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',

            success: function(response) {
              //console.log(response)
            $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Submit Return Request');

            if (response.status === 'success') {
                showToast('Return request submitted and pending approval.', 'success');
                //playSound('success');

                // 🔹 Reset form fields
                $form[0].reset();

                // 🔹 Close modal after short delay
                setTimeout(() => {
                $('#returns-modal').modal('hide');
                }, 800);

            } else {
                showToast(response.message || 'Error processing return.', 'error');
                playSound('error');
            }
            },

            error: function(xhr) {
            console.error('AJAX Error:', xhr.responseText);
            showToast('Unexpected error. Check console.', 'error');
            playSound('error');
            $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Submit Return Request');
            }
        });
    });

});


document.getElementById('no_receipt').addEventListener('change', function() {
  const orderInput = document.getElementById('order_no');
  if (this.checked) {
    orderInput.value = '';
    orderInput.disabled = true;
    orderInput.placeholder = 'No receipt (disabled)';
  } else {
    orderInput.disabled = false;
    orderInput.placeholder = 'Enter Order Number';
  }
});

$(document).on('click', '#print-last-receipt-btn', function(e) {
  e.preventDefault();

  const tenant_id = TENANT_ID;
  const location_id = LOCATION_ID;
  const user_id = USER_ID;

  if (!tenant_id || !location_id || !user_id) {
    showToast('Session expired or user not found.', 'error');
    return;
  }

  showToast('Fetching last receipt...', 'info');

  $.ajax({
    url: 'ajax/fetch_last_receipt.php',
    method: 'POST',
    data: { tenant_id, location_id, user_id },
    dataType: 'json',
    success: function(res) {
      if (res.status === 'success' && res.order?.order_no) {
        const frame = document.getElementById('receiptFrame');
        frame.src = `receipt.php?order_no=${encodeURIComponent(res.order.order_no)}`;

        const modal = new bootstrap.Modal(document.getElementById('receiptModal'));
        modal.show();

        frame.onload = function() {
          showToast('Receipt ready.', 'success');
          const iframeWindow = frame.contentWindow;
          setTimeout(() => {
            iframeWindow.focus();
            iframeWindow.print();
          }, 800);
        };
      } else {
        showToast(res.message || 'No recent receipt found.', 'warning');
      }
    },
    error: function(xhr) {
      console.error(xhr.responseText);
      showToast('Error fetching receipt.', 'error');
    }
  });
});

