<?php
require_once "classes/adminlogger.php";
require_once "classes/auth.php";
require_once "classes/booking.php";
require_once "classes/database.php";
require_once "classes/mailer.php";
require_once "classes/pagination.php";
require_once "classes/room.php";
require_once "classes/user.php";
require_once "functions.php";

$msg = "";
$msg_type = "";
$showOTPForm = false;

$user = "";
$name = "";
$email = "";
$dob = "";
$phone = "";

if (isset($_POST['VerifyOTP'])) {
    $enteredOTP = $_POST['txtotp'];

    if (!isset($_SESSION['otp']) || !isset($_SESSION['otp_data'])) {
        $msg = "Session expired. Please register again.";
        $msg_type = "error";
    } else if (time() > $_SESSION['otp_expiry']) {
        $msg = "OTP has expired. Please register again.";
        $msg_type = "error";
        unset($_SESSION['otp'], $_SESSION['otp_data'], $_SESSION['otp_expiry']);
    } else if ($enteredOTP == $_SESSION['otp']) {
        $data = $_SESSION['otp_data'];
        $u = new User($db);
        $result = $u->register($data['user'], $data['pass'], $data['name'], $data['email'], $data['dob'], $data['phone']);

        if ($result == "OK") {
            $mailer->sendWelcome($data['email'], $data['name'], $data['user']);
            unset($_SESSION['otp'], $_SESSION['otp_data'], $_SESSION['otp_expiry']);

            // Redirect to Login with credentials pre-filled so the guest
            // just clicks Sign In without retyping anything.
            $redir = "login.php?registered=1&u=" . urlencode($data['user']) . "&p=" . urlencode($data['pass']);
            redirect($redir);
        } else {
            $msg = $result;
            $msg_type = "error";
        }
    } else {
        $msg = "Invalid OTP. Please try again.";
        $msg_type = "error";
        $showOTPForm = true;
    }
}

if (isset($_POST['Register'])) {
    $user = $_POST['txtusername'];
    $pass = $_POST['txtpassword'];
    $confirmpass = isset($_POST['txtconfirmpassword']) ? $_POST['txtconfirmpassword'] : "";
    $name = $_POST['txtfullname'];
    $email = $_POST['txtemail'];
    $dob = isset($_POST['txtdob']) ? $_POST['txtdob'] : "";
    $phone = isset($_POST['txtphone']) ? $_POST['txtphone'] : "";
    $agreeTerms = isset($_POST['agree_terms']);
    $agreeAge = isset($_POST['agree_age']);

    if ($user == "" || $pass == "" || $name == "" || $email == "" || $dob == "" || $phone == "") {
        $msg = "All fields are required.";
        $msg_type = "error";
    } else if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $user)) {
        $msg = "Username must be 3-20 characters: letters, numbers, underscores only.";
        $msg_type = "error";
    } else if (!preg_match('/^.{4,}$/', $pass)) {
        $msg = "Password must be at least 4 characters.";
        $msg_type = "error";
    } else if ($pass !== $confirmpass) {
        $msg = "Passwords do not match. Please re-type your password.";
        $msg_type = "error";
    } else if (!preg_match('/^[a-zA-Z\s]{2,50}$/', $name)) {
        $msg = "Full name must contain only letters and spaces (2 to 50 characters).";
        $msg_type = "error";
    } else if (!valid_email($email)) {
        $msg = "Invalid email format.";
        $msg_type = "error";
    } else if (!valid_phone($phone)) {
        $msg = "Please enter a valid contact number (7 to 15 digits).";
        $msg_type = "error";
    } else if (!valid_date($dob) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $msg = "Please enter a valid date of birth.";
        $msg_type = "error";
    } else if (strtotime($dob) > time()) {
        $msg = "Date of birth cannot be in the future.";
        $msg_type = "error";
    } else if (User::calculateAge($dob) < 18) {
        $msg = "You must be at least 18 years old to create an account.";
        $msg_type = "error";
    } else if (!$agreeAge) {
        $msg = "Please confirm that the details you provided are accurate.";
        $msg_type = "error";
    } else if (!$agreeTerms) {
        $msg = "You must agree to the Terms and Conditions and Privacy Policy to continue.";
        $msg_type = "error";
    } else {
        $u = new User($db);
        if ($u->usernameExists($user)) {
            $msg = "Username already exists.";
            $msg_type = "error";
        } else {
            $otp = rand(100000, 999999);
            $_SESSION['otp'] = $otp;
            $_SESSION['otp_expiry'] = time() + 600;
            $_SESSION['otp_data'] = [
                'user' => $user,
                'pass' => $pass,
                'name' => $name,
                'email' => $email,
                'dob' => $dob,
                'phone' => $phone
            ];

            if ($mailer->sendOTP($email, $name, $otp)) {
                $msg = "A 6-digit verification code has been sent to <strong>$email</strong>.";
                $msg_type = "info";
                $showOTPForm = true;
            } else {
                $msg = "Failed to send verification email. Please try again.";
                $msg_type = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body style="background-image: linear-gradient(135deg, rgba(26,58,46,0.88) 0%, rgba(45,90,69,0.82) 55%, rgba(74,154,116,0.55) 100%), url('images/hotel.png'); background-attachment: scroll; background-size: cover; background-position: center; background-repeat: no-repeat; min-height: 100vh;">

    <?php echo render_topbar('register'); ?>

    <div class="page-narrow">
        <div class="form-card">

            <?php if ($showOTPForm): ?>

                <div class="step-indicator">
                    <div class="step">
                        <div class="step-num">&#10003;</div><span class="step-label">Account Details</span>
                    </div>
                    <div class="step-line"></div>
                    <div class="step active">
                        <div class="step-num">2</div><span class="step-label">Verify Email</span>
                    </div>
                </div>

                <div class="form-card-title">Verify your email</div>
                <div class="form-card-sub">Enter the 6-digit code we sent to your email address</div>

                <?php echo alert_box($msg, $msg_type); ?>

                <form action="register.php" method="POST">
                    <div class="form-group">
                        <label>Verification Code</label>
                        <input type="text" name="txtotp" class="otp-input" placeholder="000000" maxlength="6" required
                            autocomplete="one-time-code" inputmode="numeric" pattern="\d{6}">
                        <div class="field-hint">Didn't get a code? Check your spam folder, or go back and try again.</div>
                    </div>
                    <div class="form-footer">
                        <button type="submit" name="VerifyOTP" class="btn btn-primary"
                            style="width:100%; justify-content:center; padding:12px;">Verify and Create Account</button>
                    </div>
                </form>

                <div style="margin-top: 16px; text-align: center; font-size: 13px; color: var(--text-light);">
                    Wrong email? <a href="register.php" style="color: var(--green-accent); font-weight: 500;">Start over</a>
                </div>

            <?php else: ?>

                <div class="step-indicator">
                    <div class="step active">
                        <div class="step-num">1</div><span class="step-label">Account Details</span>
                    </div>
                    <div class="step-line"></div>
                    <div class="step">
                        <div class="step-num">2</div><span class="step-label">Verify Email</span>
                    </div>
                </div>

                <div class="form-card-title">Create account</div>
                <div class="form-card-sub">Join Grand Reserve to start booking</div>

                <?php echo alert_box($msg, $msg_type); ?>

                <form action="register.php" method="POST" id="registerForm" autocomplete="off">

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="txtusername" placeholder="3 to 20 characters, letters and numbers"
                            value="<?php echo clean($user); ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Password</label>
                            <div class="field-row-inline">
                                <input type="password" name="txtpassword" id="txtpassword"
                                    placeholder="At least 4 characters" style="flex:1;">
                                <span class="show-pass-toggle" onclick="togglePass('txtpassword', this)">Show</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password</label>
                            <div class="field-row-inline">
                                <input type="password" name="txtconfirmpassword" id="txtconfirmpassword"
                                    placeholder="Re-enter your password" style="flex:1;">
                                <span class="show-pass-toggle" onclick="togglePass('txtconfirmpassword', this)">Show</span>
                            </div>
                            <div class="field-hint" id="pwMatchHint"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="txtfullname" placeholder="Your full name"
                            value="<?php echo clean($name); ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="txtdob" max="<?php echo date('Y-m-d'); ?>"
                                value="<?php echo clean($dob); ?>">
                            <div class="field-hint">You must be 18 or older to register.</div>
                        </div>
                        <div class="form-group">
                            <label>Contact Number</label>
                            <input type="text" name="txtphone" placeholder="e.g. 09171234567"
                                value="<?php echo clean($phone); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="txtemail" placeholder="you@email.com"
                            value="<?php echo clean($email); ?>">
                        <div class="field-hint">We will send a 6-digit code here to verify it is really you.</div>
                    </div>

                    <div class="checkbox-row">
                        <input type="checkbox" id="agree_age" name="agree_age" value="1">
                        <label for="agree_age">I confirm that I am at least 18 years old and that the information I provided
                            is true and accurate.</label>
                    </div>

                    <div class="checkbox-row">
                        <input type="checkbox" id="agree_terms" name="agree_terms" value="1">
                        <label for="agree_terms">I agree to Grand Reserve's <a href="#">Terms and Conditions</a> and <a
                                href="#">Privacy Policy</a>.</label>
                    </div>

                    <div class="form-footer">
                        <button type="submit" name="Register" class="btn btn-primary"
                            style="width:100%; justify-content:center; padding:12px;">Create Account</button>
                    </div>
                </form>

                <div style="margin-top: 24px; text-align: center; font-size: 14px; color: var(--text-light);">
                    Already have an account? <a href="login.php" style="color: var(--green-accent); font-weight: 500;">Sign
                        in</a>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <?php echo site_footer(); ?>

    <script>


        function togglePass(id, el) {
            var field = document.getElementById(id);
            if (field.type === "password") {
                field.type = "text";
                el.textContent = "Hide";
            } else {
                field.type = "password";
                el.textContent = "Show";
            }
        }

        var pwField = document.getElementById('txtpassword');
        var confirmField = document.getElementById('txtconfirmpassword');
        var bar = document.getElementById('pwStrengthBar');
        var text = document.getElementById('pwStrengthText');
        var matchHint = document.getElementById('pwMatchHint');

        function scorePassword(pw) {
            var score = 0;
            if (pw.length >= 4) score += 1;
            if (pw.length >= 8) score += 1;
            if (/[A-Z]/.test(pw)) score += 1;
            if (/[0-9]/.test(pw)) score += 1;
            if (/[^A-Za-z0-9]/.test(pw)) score += 1;
            return score;
        }

        if (pwField) {
            pwField.addEventListener('input', function () {
                var score = scorePassword(pwField.value);
                var pct = (score / 5) * 100;
                var color = "#e53935";
                var label = "Weak";
                if (score >= 4) { color = "#43a047"; label = "Strong"; }
                else if (score >= 2) { color = "#fb8c00"; label = "Okay"; }
                if (pwField.value.length === 0) { pct = 0; label = "Password strength"; }
                bar.style.width = pct + "%";
                bar.style.background = color;
                text.textContent = label;
                checkMatch();
            });
        }

        function checkMatch() {
            if (!confirmField.value) { matchHint.textContent = ""; return; }
            if (confirmField.value === pwField.value) {
                matchHint.textContent = "Passwords match.";
                matchHint.style.color = "#2e7d32";
            } else {
                matchHint.textContent = "Passwords do not match.";
                matchHint.style.color = "#c62828";
            }
        }
        if (confirmField) confirmField.addEventListener('input', checkMatch);
    </script>
</body>

</html>