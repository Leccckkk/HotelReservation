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

// Pre-fill fields from cookie (remember me) or from registration redirect.
$prefillUser = "";
$prefillPass = "";

if (isset($_COOKIE['remembered_user'])) {
    $prefillUser = $_COOKIE['remembered_user'];
}
// Registration sends the user back here with ?registered=1&u=username&p=password
// so the guest just clicks Sign In without retyping anything.
if (get_val('registered') == "1") {
    $prefillUser = get_val('u', $prefillUser);
    $prefillPass = get_val('p', "");
    $msg = "Account created! Your login details are filled in below. Click Sign In to continue.";
    $msg_type = "success";
}

if (isset($_POST['Login'])) {
    $user = $_POST['txtusername'];
    $pass = $_POST['txtpassword'];
    $remember = isset($_POST['remember']);

    if ($user == "" || $pass == "") {
        $msg = "Please fill in all fields.";
        $msg_type = "error";
    } else {
        $row = Auth::login($db, $user, $pass);
        if ($row != null) {
            $tabToken = bin2hex(random_bytes(16));
            $_SESSION['TabToken'] = $tabToken;
            $_SESSION['RememberMe'] = $remember;

            if ($remember) {
                setcookie("remembered_user", $row['Username'], time() + (30 * 24 * 60 * 60), "/");
                // Persist session cookie for 30 days
                setcookie(session_name(), session_id(), time() + (30 * 24 * 60 * 60), "/");
            } else {
                setcookie("remembered_user", "", time() - 3600, "/");
                // Session cookie expires on browser close
                setcookie(session_name(), session_id(), 0, "/");
            }

            $target = ($row['Role'] == 'admin') ? "admindashboard.php" : "rooms.php";
            if ($row['Role'] == 'admin') {
                $logger->log($row['UserID'], $row['Username'], 'LOGIN', 'Admin logged in');
            }

            echo '<script>
            sessionStorage.setItem("tab_token", "' . $tabToken . '");
            window.location.href = "' . $target . '";
            </script>';
            exit();
        } else {
            $msg = "Invalid username or password.";
            $msg_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body style="background-image: linear-gradient(135deg, rgba(26,58,46,0.88) 0%, rgba(45,90,69,0.82) 55%, rgba(74,154,116,0.55) 100%), url('images/hotel.png'); background-attachment: scroll; background-size: cover; background-position: center; background-repeat: no-repeat; min-height: 100vh;">

    <?php echo render_topbar('login'); ?>

    <div class="page-narrow">
        <div class="form-card">
            <div class="form-card-title">Welcome back</div>
            <div class="form-card-sub">Sign in to your account to continue</div>

            <?php echo alert_box($msg, $msg_type); ?>

            <form action="login.php" method="post" name="LOGINFORM" autocomplete="off">
                <div class="form-group">
                    <label for="txtusername">Username</label>
                    <input type="text" id="txtusername" name="txtusername" placeholder="Enter your username"
                        value="<?php echo clean($prefillUser); ?>">
                </div>
                <div class="form-group">
                    <label for="txtpassword">Password</label>
                    <div class="field-row-inline">
                        <input type="password" id="txtpassword" name="txtpassword" placeholder="Enter your password"
                            style="flex:1;" value="<?php echo clean($prefillPass); ?>">
                        <span class="show-pass-toggle" onclick="toggleLoginPass()">Show</span>
                    </div>
                </div>

                <div class="checkbox-row" style="margin-bottom: 4px;">
                    <input type="checkbox" id="remember" name="remember" value="1" <?php if ($prefillUser != "")
                        echo "checked"; ?>>
                    <label for="remember">Remember my username on this device</label>
                </div>

                <div class="form-footer">
                    <button type="submit" name="Login" class="btn btn-primary"
                        style="width:100%; justify-content:center; padding:12px;">Sign In</button>
                </div>
            </form>

            <div style="margin-top: 24px; text-align: center; font-size: 14px; color: var(--text-light);">
                <a href="register.php" style="color: var(--green-accent); font-weight: 500;">Create an account</a>
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <a href="forgotpassword.php" style="color: var(--green-accent); font-weight: 500;">Forgot password?</a>
            </div>
        </div>
    </div>

    <?php echo site_footer(); ?>

    <script>


        function toggleLoginPass() {
            var field = document.getElementById('txtpassword');
            var toggle = document.querySelector('.show-pass-toggle');
            if (field.type === "password") {
                field.type = "text";
                toggle.textContent = "Hide";
            } else {
                field.type = "password";
                toggle.textContent = "Show";
            }
        }
    </script>
</body>

</html>