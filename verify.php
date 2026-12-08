<?php
include_once 'inc/page_head.php';
?>
<link rel="stylesheet" href="assets/css/style.css">

    <body class="account-page">

        <div id="global-loader" >
			<div class="whirly-loader"> </div>
		</div>
	
		<!-- Main Wrapper -->
        <div class="main-wrapper">
			<div class="account-content">
				<div class="login-wrapper bg-img">
                    <div class="login-content authent-content">
                        <form id="otpForm" class="digit-group">
                            <div class="login-userset">
                                <div class="login-logo logo-normal">
                                    <img src="images/veenlogo.webp" alt="<?= $site_name ?>" loading="lazy">
                                </div>
                                <a href="index.php" class="login-logo logo-white">
                                    <img src="images/v-commerce-white-logo.webp" alt="<?= $site_name ?>" loading="lazy">
                                </a>


                                <?php
                                $email = $_SESSION['2fa_user_email'] ?? $_SESSION['user_email'] ?? 'your email';

                                // Function to mask email
                                function maskEmail($email) {
                                    $parts = explode("@", $email);
                                    $name = $parts[0];
                                    $domain = $parts[1];

                                    // Keep first and last character of name
                                    $maskedName = substr($name, 0, 1) . str_repeat("*", max(strlen($name) - 2, 2)) . substr($name, -1);
                                    
                                    return $maskedName . "@" . $domain;
                                }

                                $maskedEmail = maskEmail($email);
                                ?>
                                <div class="login-userheading">
                                    <h3>2 Step Verification</h3>
                                    <h4>
                                        Please enter the OTP received to confirm your account ownership. 
                                        <br>
                                        A verification code has been sent to <strong><?= htmlspecialchars($maskedEmail) ?></strong>.
                                    </h4>
                                </div>


                                <div class="text-center otp-input">
                                    <div class="d-flex align-items-center mb-3">
                                        <input type="text" id="digit-1" maxlength="1" class="otp-digit rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-2">
                                        <input type="text" id="digit-2" maxlength="1" class="otp-digit rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-2">
                                        <input type="text" id="digit-3" maxlength="1" class="otp-digit rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-2">
                                        <input type="text" id="digit-4" maxlength="1" class="otp-digit rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-2">
                                        <input type="text" id="digit-5" maxlength="1" class="otp-digit rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-2">
                                        <input type="text" id="digit-6" maxlength="1" class="otp-digit rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold">
                                    </div>
                                </div>


                                <div class="mb-3">
                                    <button type="submit" class="btn btn-primary w-100">Submit</button>
                                </div>

                                <div id="otpMessage" class="text-center mt-2"></div>

                                <div class="my-4 d-flex justify-content-center align-items-center copyright-text">
                                    <p>Copyright &copy; <?= date('Y') ?> <a href="https://veen.africa" target="_blank"> Veen Africa</a></p>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
			</div>
        </div>
          
		
		<!-- /Main Wrapper -->
		<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
		<!-- jQuery -->
        <script data-cfasync="false" src="cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script><script src="assets/js/jquery-3.7.1.min.js" type="60838c7ef80775f3ed531983-text/javascript"></script>

         <!-- Feather Icon JS -->
		<script src="assets/js/feather.min.js" type="60838c7ef80775f3ed531983-text/javascript"></script>
		
		<!-- Bootstrap Core JS -->
        <script src="assets/js/bootstrap.bundle.min.js" type="60838c7ef80775f3ed531983-text/javascript"></script>
		
		<!-- Custom JS -->
        <script src="assets/js/script.js" type="60838c7ef80775f3ed531983-text/javascript"></script>

	
    <script src="cdn-cgi/scripts/7d0fa10a/cloudflare-static/rocket-loader.min.js" data-cf-settings="60838c7ef80775f3ed531983-|49" defer></script><script defer src="https://static.cloudflareinsights.com/beacon.min.js/vcd15cbe7772f49c399c6a5babf22c1241717689176015" integrity="sha512-ZpsOmlRQV6y907TI0dKBHq9Md29nnaEIPlkf84rnaERnq6zvWvPUqr2ft8M1aS28oN72PdrCzSjY4U6VaAw1EQ==" data-cf-beacon='{"rayId":"980715e11ca073fa","version":"2025.8.0","serverTiming":{"name":{"cfExtPri":true,"cfEdge":true,"cfOrigin":true,"cfL4":true,"cfSpeedBrain":true,"cfCacheStatus":true}},"token":"3ca157e612a14eccbb30cf6db6691c29","b":1}' crossorigin="anonymous"></script>
<?php include_once __DIR__ . '/inc/brand-footer.php'; ?>
</body>

</html>
<script>
    /*
$(".otp-digit").on("keyup", function() {
    if (this.value.length === this.maxLength) {
        $(this).next(".otp-digit").focus();
    }
});*/

$(document).on("input", ".otp-digit", function() {
    let $this = $(this);

    if ($this.val().length === 1) {
        // Jump to the next input
        $this.next(".otp-digit").focus();
    }
});

$(document).on("keydown", ".otp-digit", function(e) {
    let $this = $(this);

    if (e.key === "Backspace" && !$this.val()) {
        // If backspace on empty field, go back
        $this.prev(".otp-digit").focus();
    }
});


$("#otpForm").submit(function(e) {
    e.preventDefault();

    let code = $("#digit-1").val() + $("#digit-2").val() + $("#digit-3").val() + $("#digit-4").val() + $("#digit-5").val() + $("#digit-6").val();

    $.ajax({
        url: "verify-otp.php",
        type: "POST",
        data: { code: code },
        dataType: "json",
        success: function(response) {
            if (response.status === "success") {
                window.location.href = "dashboard.php";
            } else {
                $("#otpMessage").html('<span class="text-danger">' + response.message + '</span>');
            }
        }
    });
});
</script>
