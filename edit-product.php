<?php
include_once 'inc/dbconn.php';
include_once 'inc/navigation.php';
global $pdo;

// Helper function to safely escape HTML with null handling
function safe_html($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>

		<div class="page-wrapper">
			<div class="content">
				<div class="page-header">
					<div class="add-item d-flex">
						<div class="page-title">
							<h4 class="fw-bold">Edit Product</h4>
							<h6>Edit Your product</h6>
						</div>
					</div>
					<ul class="table-top-head">
						<li>
							<a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
						</li>
						<li>
							<a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
						</li>
					</ul>
					<div class="page-btn mt-0">
						<a href="<?= url('products') ?>" class="btn btn-secondary"><i data-feather="arrow-left" class="me-2"></i>Back to Product</a>
					</div>
				</div>
				
			<?php
			$product_slug = $_GET['params'][0] ?? null;

			if (!$product_slug) {
				die("Product ID is required");
			}

			$stmt = $pdo->prepare("SELECT * FROM products WHERE slug=? AND tenant_id=?");
			$stmt->execute([$product_slug, $_SESSION['tenant_id']]);
			$product = $stmt->fetch(PDO::FETCH_ASSOC);

			if (!$product) {
				die("Product not found.");
			}
			?>

			<form id="editProductForm" enctype="multipart/form-data">
				<input type="hidden" name="product_id" value="<?= safe_html($product['id']) ?>">

				<div class="row g-3">

					<!-- Product Name -->
					<div class="col-md-6">
						<label class="form-label">Product Name <span class="text-danger">*</span></label>
						<input type="text" class="form-control" name="name" value="<?= safe_html($product['name']) ?>" required>
					</div>

					<!-- Slug -->
					<div class="col-md-6">
						<label class="form-label">Slug</label>
						<input type="text" class="form-control" name="slug" value="<?= safe_html($product['slug']) ?>">
					</div>

					<!-- SKU -->
					<div class="col-md-6">
						<label class="form-label">SKU</label>
						<input type="text" class="form-control" name="sku" value="<?= safe_html($product['sku']) ?>">
					</div>

					<div class="col-md-6">
						<label class="form-label">Barcode</label>
						<div class="input-group">
							<input 
								type="text" 
								class="form-control" 
								name="barcode" 
								id="barcodeField"
								value="<?= safe_html($product['barcode']) ?>"
								<?= empty($product['barcode']) ? '' : 'readonly' ?>>
							<?php if (empty($product['barcode'])): ?>
								<button class="btn btn-outline-primary" type="button" id="generateBarcodeBtn">
									Generate
								</button>
							<?php endif; ?>
						</div>
						<div class="mt-2" id="barcodePreview">
							<?php if (!empty($product['barcode'])): ?>
								<img src="/barcode.php?code=<?= urlencode($product['barcode']) ?>" alt="Barcode" height="60">
							<?php endif; ?>
						</div>
					</div>


					<!-- Category -->
					<div class="col-md-6">
						<label class="form-label">Category</label>
						<select class="form-control" name="category_id">
							<option value="">-- Select Category --</option>
							<?php
							$tid = (int)($_SESSION['tenant_id'] ?? 0);
							$cats = $pdo->query("SELECT id, name FROM categories WHERE tenant_id=" . $tid)->fetchAll(PDO::FETCH_ASSOC);
							foreach ($cats as $cat) {
								$sel = ($product['category_id'] == $cat['id']) ? 'selected' : '';
								$catName = htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8');
								echo "<option value='{$cat['id']}' $sel>{$catName}</option>";
							}
							?>
						</select>
					</div>

					<!-- Sub Category -->
					<div class="col-md-6">
						<label class="form-label">Sub Category</label>
						<select class="form-control" name="subcategory_id">
							<option value="">-- Select Sub Category --</option>
							<?php
							$subs = $pdo->query("SELECT id, name FROM subcategories WHERE tenant_id=" . $tid)->fetchAll(PDO::FETCH_ASSOC);
							foreach ($subs as $sub) {
								$sel = ($product['subcategory_id'] == $sub['id']) ? 'selected' : '';
								$subName = htmlspecialchars($sub['name'], ENT_QUOTES, 'UTF-8');
								echo "<option value='{$sub['id']}' $sel>{$subName}</option>";
							}
							?>
						</select>
					</div>

					<!-- Brand -->
					<div class="col-md-6">
						<label class="form-label">Brand</label>
						<select class="form-control" name="brand_id">
							<option value="">-- Select Brand --</option>
							<?php
							$brands = $pdo->query("SELECT id, name FROM brands WHERE tenant_id=" . $tid)->fetchAll(PDO::FETCH_ASSOC);
							foreach ($brands as $brand) {
								$sel = ($product['brand_id'] == $brand['id']) ? 'selected' : '';
								$brandName = htmlspecialchars($brand['name'], ENT_QUOTES, 'UTF-8');
								echo "<option value='{$brand['id']}' $sel>{$brandName}</option>";
							}
							?>
						</select>
					</div>

					<!-- Unit -->
					<div class="col-md-6">
						<label class="form-label">Unit</label>
						<input type="text" class="form-control" name="unit" value="<?= safe_html($product['unit']) ?>">
					</div>

					<!-- Cost & Price -->
					<div class="col-md-6">
						<label class="form-label">Cost Price</label>
						<input type="number" step="0.01" class="form-control" name="cost" value="<?= safe_html($product['cost']) ?>">
					</div>
					<div class="col-md-6">
						<label class="form-label">Selling Price</label>
						<input type="number" step="0.01" class="form-control" name="price" value="<?= safe_html($product['price']) ?>">
					</div>

					<!-- Quantity & Reorder Level -->
					<div class="col-md-6">
						<label class="form-label">Quantity (Stock)</label>
						<input type="number" step="0.01" class="form-control" name="quantity" value="<?= safe_html($product['quantity'] ?? '0') ?>">
					</div>
					<div class="col-md-6">
						<label class="form-label">Reorder Level</label>
						<input type="number" class="form-control" name="reorder_level" value="<?= safe_html($product['reorder_level']) ?>">
					</div>

					<!-- Discount -->
					<div class="col-md-6">
						<label class="form-label">Discount Type</label>
						<select class="form-control" name="discount_type">
							<option value="none" <?= $product['discount_type'] === 'none' ? 'selected' : '' ?>>None</option>
							<option value="percentage" <?= $product['discount_type'] === 'percentage' ? 'selected' : '' ?>>Percentage</option>
							<option value="fixed" <?= $product['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed</option>
						</select>
					</div>

					<div class="col-md-6">
						<label class="form-label">Discount Value</label>
						<input type="number" step="0.01" class="form-control" name="discount_value" value="<?= safe_html($product['discount_value']) ?>">
					</div>

					<!-- Tax -->
					<div class="col-md-6">
						<label class="form-label">Tax Type</label>
						<select class="form-control" name="tax_type">
							<option value="exclusive" <?= $product['tax_type'] === 'exclusive' ? 'selected' : '' ?>>Exclusive</option>
							<option value="inclusive" <?= $product['tax_type'] === 'inclusive' ? 'selected' : '' ?>>Inclusive</option>
						</select>
					</div>

					<div class="col-md-6">
						<label class="form-label">Tax Rate (%)</label>
						<input type="number" step="0.01" class="form-control" name="tax_rate" value="<?= safe_html($product['tax_rate']) ?>">
					</div>

					<!-- Manufacturer -->
					<div class="col-md-6">
						<label class="form-label">Manufacturer</label>
						<input type="text" class="form-control" name="manufacturer" value="<?= safe_html($product['manufacturer']) ?>">
					</div>

					<!-- Warranty -->
					<div class="col-md-6">
						<label class="form-label">Warranty</label>
						<input type="text" class="form-control" name="warranty" value="<?= safe_html($product['warranty']) ?>">
					</div>

					<!-- Manufactured & Expiry Date -->
					<div class="col-md-6">
						<label class="form-label">Manufactured Date</label>
						<input type="date" class="form-control" name="manufactured_date" value="<?= safe_html($product['manufactured_date']) ?>">
					</div>
					<div class="col-md-6">
						<label class="form-label">Expiry Date</label>
						<input type="date" class="form-control" name="expiry_date" value="<?= safe_html($product['expiry_date']) ?>">
					</div>

					<!-- Weight & Dimensions -->
					<div class="col-md-6">
						<label class="form-label">Weight (kg)</label>
						<input type="number" step="0.01" class="form-control" name="weight" value="<?= safe_html($product['weight']) ?>">
					</div>
					<div class="col-md-6">
						<label class="form-label">Dimensions</label>
						<input type="text" class="form-control" name="dimensions" value="<?= safe_html($product['dimensions']) ?>">
					</div>

					<!-- Supplier -->
					<div class="col-md-6">
						<label class="form-label">Supplier</label>
						<select class="form-control" name="supplier_id">
							<option value="">-- Select Supplier --</option>
							<?php
							$suppliers = $pdo->query("SELECT id, name FROM suppliers WHERE tenant_id=" . $tid)->fetchAll(PDO::FETCH_ASSOC);
							foreach ($suppliers as $sup) {
								$sel = ($product['supplier_id'] == $sup['id']) ? 'selected' : '';
								echo "<option value='{$sup['id']}' $sel>{$sup['name']}</option>";
							}
							?>
						</select>
					</div>

					<!-- Tags -->
					<div class="col-12">
						<label class="form-label">Tags (comma separated)</label>
						<input type="text" class="form-control" name="tags" value="<?= safe_html($product['tags']) ?>">
					</div>

					<!-- Description -->
					<div class="col-12">
						<label class="form-label">Description</label>
						<textarea class="form-control" name="description" rows="3"><?= safe_html($product['description']) ?></textarea>
					</div>

					<!-- Images -->
					<div class="col-12 mt-3">
						<label class="form-label">Upload New Images</label>
						<input type="file" class="form-control" name="images[]" multiple>
					</div>

					<!-- Status -->
					<div class="col-md-6 mt-3">
						<label class="form-label">Status</label>
						<select class="form-control" name="status">
							<option value="1" <?= $product['status'] == "1" ? "selected" : "" ?>>Active</option>
							<option value="0" <?= $product['status'] == "0" ? "selected" : "" ?>>Inactive</option>
							<option value="draft" <?= $product['status'] == "draft" ? "selected" : "" ?>>Draft</option>
						</select>
					</div>
				</div>

				<div class="d-flex justify-content-end mt-4">
					<button type="button" class="btn btn-secondary me-2" id="cancelBtn">Cancel</button>
					<button type="submit" class="btn btn-primary">Update Product</button>
				</div>
			</form>


            <!-- Alert -->
            <div id="formAlert" class="mt-3"></div>

			</div>
			<?php
            include_once 'inc/small-footer.php';
            ?>
		</div>
	</div>
	<!-- /Main Wrapper -->

	<!-- Add Adjustment -->
	<div class="modal fade" id="add-variant-attribute">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<div class="page-title">
						<h4>Add Variant Attribute</h4>
					</div>
					<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<div class="row">
						<div class="col-lg-12">
							<div class="mb-3">
								<label class="form-label">Variant Name<span class="text-danger ms-1">*</span></label>
								<input type="text" class="form-control">
							</div>
						</div>
						<div class="col-lg-12">
							<div class="mb-3">
								<label class="form-label">Value<span class="text-danger ms-1">*</span></label>
								<input type="text" class="form-control">
							</div>
						</div>
					</div>
					<p>Enter value separated by comma</p>
				</div>
				<div class="modal-footer">
					<a href="javascript:void(0);" class="btn me-2 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</a>
					<a href="javascript:void(0);" class="btn btn-primary p-2 px-3 text-white" data-bs-dismiss="modal">Submit</a>
				</div>
			</div>
		</div>
	</div>
	<!-- /Add Adjustment -->

	<!-- Add Category -->
	<div class="modal fade" id="add-product-category">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<div class="page-title">
						<h4>Add Category</h4>
					</div>
					<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label">Category<span class="text-danger ms-1">*</span></label>
						<input type="text" class="form-control">
					</div>
			
				</div>
				<div class="modal-footer">
					<a href="javascript:void(0);" class="btn me-2 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</a>
					<a href="add-product.html" class="btn btn-primary p-2 px-3 text-white">Submit</a>
				</div>
			</div>
		</div>
	</div>
	<!-- /Add Category -->

	<!-- delete modal -->
	<div class="modal fade" id="delete-modal">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="page-wrapper-new p-0">
					<div class="content p-5 px-3 text-center">
							<span class="rounded-circle d-inline-flex p-2 bg-danger-transparent mb-2"><i class="ti ti-trash fs-24 text-danger"></i></span>
							<h4 class="fs-20 fw-bold mb-2 mt-1">Delete Attribute</h4>
							<p class="mb-0 fs-16">Are you sure you want to delete Attribute?</p>
							<div class="modal-footer-btn mt-3 d-flex justify-content-center">
								<button type="button" class="btn me-2 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</button>
								<button type="submit" class="btn btn-primary fs-13 fw-medium p-2 px-3">Yes Delete</button>
							</div>						
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Add Variatent -->
	<div class="modal fade" id="add-variation">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<div class="page-title">
						<h4>Add Variant</h4>
					</div>
					<button type="button" class="close bg-danger text-white fs-16" data-bs-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<div class="modal-title-head people-cust-avatar">
						<h6>Variant Thumbnail</h6>
					</div>
					<div class="new-employee-field">
						<div class="profile-pic-upload">
							<div class="profile-pic">
								<span><i data-feather="plus-circle" class="plus-down-add"></i> Add Image</span>
							</div>
							<div class="mb-3">
								<div class="image-upload mb-0">
									<input type="file">
									<div class="image-uploads">
										<h4>Upload Image</h4>
									</div>
									
								</div>
								<p class="mt-2">JPEG, PNG up to 2 MB</p>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-lg-6 pe-0">
							<div class="mb-3">
								<label class="form-label">Barcode Symbology<span class="text-danger ms-1">*</span></label>
								<select class="select">
									<option>Select</option>
									<option selected>Code 128</option>
									<option>Code 39</option>
									<option>UPC-A</option>
									<option>UPC_E</option>
									<option>EAN-8</option>
									<option>EAN-13</option>
								</select>
							</div>
						</div>
						<div class="col-lg-6">
							<div class="mb-3">
								<div class="mb-3 add-product list position-relative">
									<label class="form-label">Item Code<span class="text-danger ms-1">*</span></label>
									<input type="text" class="form-control list" value="">
									<button type="submit" class="btn btn-primaryadd">
										Generate
									</button>
								</div>
							</div>
						</div>
						<div class="col-lg-12">
							<div class="mb-3 image-upload-down">
								<div class="image-upload download">
									<input type="file">
									<div class="image-uploads">
										<img src="assets/img/download-img.png" alt="img">
										<h4>Drag and drop a <span>file to upload</span></h4>
									</div>
								</div>
							</div>
							<div class="accordion-body">
								<div class="text-editor add-list add">
									<div class="col-lg-12">
										<div class="add-choosen mb-3">
											<div class="phone-img ms-0">
												<img src="assets/img/products/laptop.png" alt="image">
												<a href="javascript:void(0);"><i data-feather="x" class="x-square-add remove-product"></i></a>
											</div>

											<div class="phone-img">
												<img src="assets/img/products/laptop-2.png" alt="image">
												<a href="javascript:void(0);"><i data-feather="x" class="x-square-add remove-product"></i></a>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="col-lg-6">
							<div class="mb-3">
								<label class="form-label">Quantity<span class="text-danger ms-1">*</span></label>
								<input type="text" class="form-control">
							</div>
						</div>
						<div class="col-lg-6">
							<div class="mb-3">
								<label class="form-label">Quantity Alert<span class="text-danger ms-1">*</span></label>
								<input type="text" class="form-control">
							</div>
						</div>
						<div class="col-lg-6">
							<div class="mb-3">
								<label class="form-label">Tax Type<span class="text-danger ms-1">*</span></label>
								<select class="select">
									<option>Select</option>
									<option>Direct</option>
									<option>Indirect</option>
								</select>
							</div>
						</div>
						<div class="col-lg-6">
							<div class="mb-3">
								<label class="form-label">Tax<span class="text-danger ms-1">*</span></label>
								<select class="select">
									<option>Select</option>
									<option>Income Tax</option>
									<option>Service Tax</option>
								</select>
							</div>
						</div>
						<div class="col-lg-6">
							<div class="mb-3">
								<label class="form-label">Discount Type<span class="text-danger ms-1">*</span> </label>
								<select class="select">
									<option>Select</option>
									<option>Percentage</option>
									<option>Early Payment</option>
								</select>
							</div>
						</div>
						<div class="col-lg-6">
							<div >
								<label class="form-label">Discount Value<span class="text-danger ms-1">*</span></label>
								<input type="text" class="form-control">
							</div>
						</div>								
					</div>

				</div>
				<div class="modal-footer">
					<a href="javascript:void(0);" class="btn me-1 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</a>
					<a href="add-product.php" class="btn btn-primary fs-13 fw-medium p-2 px-3">Submit</a>
				</div>
			</div>
		</div>
	</div>

<?php
include_once 'inc/footer.php';
?>

<script>
$(document).ready(function(){
  $("#editProductForm").on("submit", function(e){
    e.preventDefault();
    let formData = new FormData(this);
    let $submitBtn = $(this).find('button[type="submit"]');
    let originalBtnText = $submitBtn.html();

    $.ajax({
      url: "<?= url('update_product.php') ?>",
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      dataType: "json",
      beforeSend: function(){
        $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span> Updating...');
        $("#formAlert").html('<div class="alert alert-info d-flex align-items-center"><span class="spinner-border spinner-border-sm me-2"></span> Updating product...</div>');
      },
      success: function(res){
        $submitBtn.prop('disabled', false).html(originalBtnText);
        
        if (typeof res === 'string') {
          try { res = JSON.parse(res); } catch(err) {}
        }

        var isSuccess = (res && (res.status === "success" || res.success === true));
        var msg = (res && (res.message || res.msg || res.error)) ? (res.message || res.msg || res.error) : (isSuccess ? "Product updated successfully." : "Failed to update product.");

        if(isSuccess){
          $("#formAlert").html('<div class="alert alert-success"><i class="ti ti-check me-2"></i>' + msg + '</div>');

          // Check if barcode was regenerated
          if(typeof msg === 'string' && msg.includes('Generated new barcode')) {
            setTimeout(() => {
              window.AppConfirm("A new barcode was generated. Do you want to view the updated product details?").then(function (ok) { if (ok) {
                window.location.href = res.redirect || "<?= url('products') ?>";
              } else {
                window.location.href = "<?= url('products') ?>";
              }
              });
            }, 1000);
          } else {
            setTimeout(() => {
              window.location.href = (res && res.redirect) ? res.redirect : "<?= url('products') ?>";
            }, 1000);
          }
        } else {
          let trace = (res && res.trace) ? `<pre class="mt-2 small text-muted">${res.trace}</pre>` : '';
          $("#formAlert").html('<div class="alert alert-danger"><i class="ti ti-alert-circle me-2"></i>' + msg + trace + '</div>');
        }
      },
      error: function(xhr, status, error){
        $submitBtn.prop('disabled', false).html(originalBtnText);
        console.error("AJAX Error Details:", { status, error, responseText: xhr.responseText });
        
        var errorMsg = error || "Server communication error";
        try {
          var parsed = JSON.parse(xhr.responseText);
          if (parsed && (parsed.message || parsed.error)) {
            errorMsg = parsed.message || parsed.error;
          }
        } catch(e) {
          if (xhr.responseText && xhr.responseText.length < 300) {
            errorMsg = xhr.responseText.replace(/<[^>]*>?/gm, '').trim() || errorMsg;
          }
        }

        $("#formAlert").html(`
          <div class="alert alert-danger">
            <i class="ti ti-alert-circle me-2"></i><strong>Update Failed:</strong> ${errorMsg}
          </div>
        `);
      }
    });
  });

  $("#cancelBtn").on("click", function(){
    window.location.href = "<?= url('products') ?>";
  });
});


document.addEventListener('DOMContentLoaded', function() {
  const btn = document.getElementById('generateBarcodeBtn');
  const field = document.getElementById('barcodeField');
  const preview = document.getElementById('barcodePreview');

  if (btn) {
    btn.addEventListener('click', function() {
      // Generate a random alphanumeric code
      const newCode = 'PRD-' + Math.random().toString(36).substring(2, 10).toUpperCase();
      field.value = newCode;

      // Show barcode preview dynamically
      preview.innerHTML = `<img src="barcode.php?code=${encodeURIComponent(newCode)}" alt="Barcode" height="60">`;
    });
  }
});
</script>