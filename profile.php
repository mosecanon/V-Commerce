<?php
include_once 'inc/dbconn.php';
require_once 'inc/navigation.php';
global $pdo;
?>
			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="page-title">
							<h4>Profile</h4>
							<h6>User Profile</h6>
						</div>
					</div>
					<!-- /product list -->
					<div class="card">
						<div class="card-header">
						<h4>Profile</h4>
						</div>
						<form id="profileForm" enctype="multipart/form-data">
                            <div class="card-body profile-body">
                                <h5 class="mb-2"><i class="ti ti-user text-primary me-1"></i>Basic Information</h5>
                                <div class="profile-pic-upload image-field">
                                    <div class="profile-pic p-2 position-relative" style="width:150px; height:150px;">
                                        <img id="profilePreview" src="" 
                                            class="object-fit-cover h-100 w-100 rounded-1 border" 
                                            alt="Veen">
                                        <button type="button" class="close rounded-1 position-absolute top-0 end-0 m-1 bg-light border" 
                                                style="width:25px; height:25px; line-height:20px; text-align:center; border-radius:50%;"
                                                onclick="resetProfileImage()">
                                        <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>

                                    <div class="mt-2">
                                        <div class="image-upload mb-0 d-inline-flex align-items-center gap-2">
                                        <input type="file" id="profileImageInput" name="profile_image" accept="image/png, image/jpeg" hidden>
                                        <button type="button" class="btn btn-primary fs-13" onclick="document.getElementById('profileImageInput').click()">
                                            Change Image
                                        </button>
                                        <small class="text-muted">Max size: 2MB (JPG, PNG)</small>
                                        </div>
                                    </div>
                                    </div>

                                </div>

                                <div class="row">
                                <div class="col-lg-6 mb-3">
                                    <label class="form-label">Name</label>
                                    <input type="text" id="userName" name="name" class="form-control">
                                </div>
                                <div class="col-lg-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" id="userEmail" name="email" class="form-control" readonly>
                                </div>
                                <div class="col-lg-6 mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="text" id="userPhone" name="phone" class="form-control">
                                </div>
                                <div class="col-lg-6 mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" id="userPassword" name="password" class="form-control">
                                </div>
                                </div>

                                <div class="text-end">
                                <button type="button" id="saveProfileBtn" class="btn btn-primary">Save Changes</button>
                                </div>
                            </div>
                            </form>

					</div>
					<!-- /product list -->
				</div>
				<?php
                include_once 'inc/small-footer.php';
                ?>
			</div>
        </div>

		
		<!-- /Main Wrapper -->
		  
<?php
include_once 'inc/footer.php';
?>
<script src="js/users/profile.js"></script>