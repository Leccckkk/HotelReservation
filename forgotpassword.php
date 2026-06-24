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
$showCodeForm = false;
$email = "";

// Handle PIN verification
if (isset($_POST['VerifyCode'])) {
    $email = $_POST['hidemail'];
    $code = $_POST['txtcode'];

    if ($code == "") {
        $msg = "Please enter the verification code.";
        $msg_type = "error";
        $showCodeForm = true;
    } else {
        $emailEsc = $db->escape($email);
        $codeEsc = $db->escape($code);

        $r = $db->query("SELECT * FROM password_resets 
                         WHERE Email='$emailEsc' AND Code='$codeEsc' AND Used=0 
                         AND CreatedAt >= NOW() - INTERVAL 10 MINUTE 
                         ORDER BY CreatedAt DESC LIMIT 1");

        if ($r->num_rows > 0) {
            $row = $r->fetch_assoc();
            $token = $row['Token'];
            header("Location: resetpassword.php?token=" . $token);
            exit;
        } else {
            $msg = "Invalid or expired code. Please try again.";
            $msg_type = "error";
            $showCodeForm = true;
        }
    }
}

// Handle sending the code
if (isset($_POST['SendReset'])) {
    $email = $_POST['txtemail'];

    if ($email == "") {
        $msg = "Please enter your email address.";
        $msg_type = "error";
    } else {
        $u = new User($db);
        $row = $u->getByEmail($email);
        if ($row != null) {
            $uid = $row['UserID'];
            $name = $row['FullName'];

            // Generate 6-digit code
            $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $token = md5(uniqid(rand(), true));

            $tokenEsc = $db->escape($token);
            $codeEsc = $db->escape($code);
            $emailEsc = $db->escape($email);

            $db->query("UPDATE password_resets SET Used=1 WHERE UserID='$uid' AND Used=0");

            $db->query("INSERT INTO password_resets (UserID, Token, Code, Email, Used) 
                        VALUES ('$uid', '$tokenEsc', '$codeEsc', '$emailEsc', 0)");

            $mailer->sendResetCode($email, $name, $code);

            $msg = "A 6-digit verification code has been sent to $email.";
            $msg_type = "success";
            $showCodeForm = true;
        } else {
            $msg = "No account found with that email address.";
            $msg_type = "error";
        }
    }
}

// Handle resend code
if (isset($_POST['ResendCode'])) {
    $email = $_POST['hidemail'];

    $u = new User($db);
    $row = $u->getByEmail($email);
    if ($row != null) {
        $uid = $row['UserID'];
        $name = $row['FullName'];

        // Generate new 6-digit code
        $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $token = md5(uniqid(rand(), true));

        $tokenEsc = $db->escape($token);
        $codeEsc = $db->escape($code);
        $emailEsc = $db->escape($email);

        $db->query("UPDATE password_resets SET Used=1 WHERE UserID='$uid' AND Used=0");

        $db->query("INSERT INTO password_resets (UserID, Token, Code, Email, Used) 
                    VALUES ('$uid', '$tokenEsc', '$codeEsc', '$emailEsc', 0)");

        $mailer->sendResetCode($email, $name, $code);

        $msg = "A new verification code has been sent to $email.";
        $msg_type = "success";
        $showCodeForm = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .code-input {
            letter-spacing: 8px;
            font-size: 24px;
            text-align: center;
            font-weight: 600;
        }

        .resend-link {
            color: var(--green-accent);
            cursor: pointer;
            font-weight: 500;
        }

        .resend-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body style="background-image: linear-gradient(135deg, rgba(26,58,46,0.88) 0%, rgba(45,90,69,0.82) 55%, rgba(74,154,116,0.55) 100%), url('images/hotel.png'); background-attachment: scroll; background-size: cover; background-position: center; background-repeat: no-repeat; min-height: 100vh;">

    <?php echo render_topbar('forgot'); ?>

    <div class="page-narrow">
        <div class="form-card">

            <?php if ($showCodeForm): ?>
                <div class="form-card-title">Enter verification code</div>
                <div class="form-card-sub">We sent a 6-digit code to <?php echo clean($email); ?></div>

                <?php echo alert_box($msg, $msg_type); ?>

                <form action="forgotpassword.php" method="post" name="VERIFYFORM">
                    <input type="hidden" name="hidemail" value="<?php echo clean($email); ?>">

                    <div class="form-group">
                        <label>Verification Code</label>
                        <input type="text" name="txtcode" class="code-input" maxlength="6" placeholder="000000"
                            autocomplete="off" inputmode="numeric" pattern="[0-9]*">
                    </div>
                    <div class="form-footer">
                        <button type="submit" name="VerifyCode" class="btn btn-primary"
                            style="width:100%; justify-content:center; padding:12px;">Verify Code</button>
                    </div>
                </form>

                <div style="margin-top: 20px; text-align: center; font-size: 14px; color: var(--text-light);">
                    Didn't receive the code?
                    <form action="forgotpassword.php" method="post" style="display: inline;">
                        <input type="hidden" name="hidemail" value="<?php echo clean($email); ?>">
                        <button type="submit" name="ResendCode" class="resend-link"
                            style="background: none; border: none; padding: 0; font-size: inherit;">
                            Resend
                        </button>
                    </form>
                </div>

                <div style="margin-top: 12px; text-align: center; font-size: 14px; color: var(--text-light);">
                    <a href="forgotpassword.php" style="color: var(--green-accent); font-weight: 500;">Use a different
                        email</a>
                </div>

            <?php else: ?>
                <!-- Email Input Form -->
                <div class="form-card-title">Reset your password</div>
                <div class="form-card-sub">Enter your registered email and we will send you a verification code</div>

                <?php echo alert_box($msg, $msg_type); ?>

                <form action="forgotpassword.php" method="post" name="FORGOTFORM">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="text" name="txtemail" placeholder="you@email.com">
                    </div>
                    <div class="form-footer">
                        <button type="submit" name="SendReset" class="btn btn-primary"
                            style="width:100%; justify-content:center; padding:12px;">Send Verification Code</button>
                    </div>
                </form>
            <?php endif; ?>

            <div style="margin-top: 24px; text-align: center; font-size: 14px; color: var(--text-light);">
                <a href="login.php" style="color: var(--green-accent); font-weight: 500;">Back to Login</a>
            </div>
        </div>
    </div>

    <?php echo site_footer(); ?>

</body>

</html>