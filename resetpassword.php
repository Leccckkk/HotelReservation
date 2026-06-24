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
$token = "";

$token = get_val('token', post_val('hidtoken'));

$validToken = false;
$uid = 0;

if ($token != "") {
    $t = $db->escape($token);
    $r = $db->query("SELECT * FROM password_resets WHERE Token='$t' AND Used=0 AND CreatedAt >= NOW() - INTERVAL 10 MINUTE");
    if ($r->num_rows > 0) {
        $row = $r->fetch_assoc();
        $validToken = true;
        $uid = $row['UserID'];
    }
}

if (isset($_POST['Reset'])) {
    $newpass = $_POST['txtnewpass'];
    $confirm = $_POST['txtconfirm'];

    if ($newpass == "" || $confirm == "") {
        $msg = "Please fill in all fields.";
        $msg_type = "error";
    } else if ($newpass != $confirm) {
        $msg = "Passwords do not match.";
        $msg_type = "error";
    } else if (!preg_match('/^.{4,}$/', $newpass)) {
        $msg = "Password must be at least 4 characters.";
        $msg_type = "error";
    } else if (!$validToken) {
        $msg = "Invalid or expired reset link.";
        $msg_type = "error";
    } else {
        $u = new User($db);
        $u->updatePassword($uid, $newpass);
        $t = $db->escape($token);
        $db->query("UPDATE password_resets SET Used=1 WHERE Token='$t'");
        $msg = "Your password has been reset successfully. <a href='login.php'>Login now</a>";
        $msg_type = "success";
        $validToken = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php echo render_topbar('reset'); ?>

    <div class="page-narrow">
        <div class="form-card">
            <div class="form-card-title">Set new password</div>
            <div class="form-card-sub">Choose a strong password for your account</div>

            <?php echo alert_box($msg, $msg_type); ?>

            <?php if ($validToken): ?>

                <form action="resetpassword.php" method="post" name="RESETFORM">
                    <input type="hidden" name="hidtoken" value="<?php echo clean($token); ?>">

                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="txtnewpass" placeholder="At least 4 characters">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="txtconfirm" placeholder="Re-enter your new password">
                    </div>
                    <div class="form-footer">
                        <button type="submit" name="Reset" class="btn btn-primary"
                            style="width:100%; justify-content:center; padding:12px;">Reset Password</button>
                    </div>
                </form>

            <?php else: ?>

                <p style="color: #c62828; margin-bottom: 12px; font-size: 14px;">
                    This reset session is invalid or has expired.
                </p>
                <a href="forgotpassword.php" class="btn btn-outline"
                    style="display:block; text-align:center; margin-top:8px;">Request a new code</a>

            <?php endif; ?>

            <div style="margin-top: 20px; text-align: center; font-size: 14px; color: var(--text-light);">
                <a href="login.php" style="color: var(--green-accent); font-weight: 500;">Back to Login</a>
            </div>
        </div>
    </div>

    <?php echo site_footer(); ?>

</body>

</html>