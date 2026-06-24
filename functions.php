<?php
session_start();

// --- HELPER FUNCTIONS ---

// Group A: Output & Formatting
function clean($v)
{
    return strip_tags(trim($v));
}

function fmt_price($n)
{
    return "PHP " . number_format($n, 2);
}

function fmt_date($d)
{
    return date('F j, Y', strtotime($d));
}

function nights_between($in, $out)
{
    $n = (strtotime($out) - strtotime($in)) / 86400;
    return $n < 1 ? 1 : $n;
}

function status_badge($status)
{
    $st = clean($status);
    $css = "status-" . str_replace(' ', '-', strtolower($st));
    return "<span class=\"tag $css\">" . ucfirst($st) . "</span>";
}

function payment_badge($verified, $paymentMethod = 'cash')
{
    if ($paymentMethod === 'cash') {
        if ($verified) {
            return "<span style=\"color:#2e7d32; font-size:13px;\">✓ Booking Approved</span>";
        } else {
            return "<span style=\"color:var(--text-light); font-size:13px;\">Pending Approval</span>";
        }
    } else {
        if ($verified) {
            return "<span style=\"color:#2e7d32; font-size:13px;\">✓ Payment Verified</span>";
        } else {
            return "<span style=\"color:var(--text-light); font-size:13px;\">Payment Pending Review</span>";
        }
    }
}

// Group B: Input
function get_val($key, $default = "")
{
    return isset($_GET[$key]) ? $_GET[$key] : $default;
}

function post_val($key, $default = "")
{
    return isset($_POST[$key]) ? $_POST[$key] : $default;
}

function redirect($url)
{
    if (!headers_sent()) {
        header("Location: $url");
        exit();
    } else {
        echo "<script>window.location.href='" . addslashes($url) . "';</script>";
        echo "<noscript><meta http-equiv=\"refresh\" content=\"0;url=" . htmlspecialchars($url) . "\"></noscript>";
        exit();
    }
}

// Group C: Validation
function valid_phone($p)
{
    return preg_match('/^[0-9+\-\s]{7,15}$/', $p);
}

function valid_email($e)
{
    return filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
}

function valid_date($d)
{
    $ts = strtotime($d);
    return $ts !== false && $ts > 0;
}

// Group D: HTML Blocks
function room_image($path, $roomNo, $height = '180px', $icon = '&#127968;', $roomType = '')
{
    if (!empty($path) && file_exists($path)) {
        return "<img class=\"actual-photo\" src=\"$path\" alt=\"Room $roomNo\" style=\"height:$height; object-fit:cover; width:100%; border-radius:inherit;\">";
    }

    if (!empty($roomType)) {
        $typeImage = "images/" . strtolower($roomType) . ".png";
        if (file_exists($typeImage)) {
            return "<img class=\"actual-photo\" src=\"$typeImage\" alt=\"$roomType Room\" style=\"height:$height; object-fit:cover; width:100%; border-radius:inherit;\">";
        }
    }

    return "<div class=\"img-placeholder\" style=\"height:$height;\">
                <span class=\"img-placeholder-icon\">$icon</span>
                <span class=\"img-placeholder-label\">Photo coming soon</span>
            </div>";
}

function alert_box($msg, $type)
{
    if (empty($msg))
        return "";
    return "<div class=\"alert alert-$type\">$msg</div>";
}

function site_footer($extra_class = "")
{
    $year = date('Y');
    $footer = '<footer class="site-footer ' . $extra_class . '">
        <div class="footer-main">
            <div class="footer-col-brand">
                <div class="topbar-brand">Grand<span>Reserve</span></div>
                <div class="footer-tagline">A landmark of warm Filipino hospitality in Valenzuela City since 1978. Comfort, tradition, and a stay worth remembering.</div>
            </div>
            <div class="footer-col">
                <div class="footer-col-title">Explore</div>
                <div class="footer-links">
                    <a href="home.php">Home</a>
                    <a href="rooms.php">Rooms</a>
                    <a href="faq.php">FAQ</a>
                    <a href="contact.php">Contact Us</a>
                </div>
            </div>
            <div class="footer-col">
                <div class="footer-col-title">Account</div>
                <div class="footer-links">
                    <a href="login.php">Sign In</a>
                    <a href="register.php">Register</a>
                    <a href="mybookings.php">My Bookings</a>
                </div>
            </div>
            <div class="footer-col">
                <div class="footer-col-title">Contact</div>
                <div class="footer-contact">
                    <div class="footer-contact-item"><span class="icon">📍</span><span>Valenzuela City, Philippines</span></div>
                    <div class="footer-contact-item"><span class="icon">📞</span><span>(02) 8123 4567</span></div>
                    <div class="footer-contact-item"><span class="icon">✉️</span><span>frontdesk@grandreserve.ph</span></div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div>&copy; ' . $year . ' Grand Reserve Hotel. All rights reserved.</div>
            <div><a href="faq.php">FAQ</a> &nbsp;&middot;&nbsp; <a href="contact.php">Contact Us</a></div>
        </div>
    </footer>';

    $footer .= confirm_modal();

    return $footer;
}

// Reusable in-page confirmation modal that replaces window.confirm().
// Any link/button that used onclick="return confirm('...')" should instead
// use onclick="return confirmAction(event, 'Message here')" (add
// confirmAction(event, 'Message', true) for a destructive/red-styled action).
// The link's own href is followed automatically once the user confirms.
function confirm_modal()
{
    return '<!-- Custom Confirmation Modal -->
    <div class="confirm-overlay" id="globalConfirmModal">
        <div class="confirm-box">
            <div class="confirm-icon" id="globalConfirmIcon">❓</div>
            <div class="confirm-message" id="globalConfirmMessage">Are you sure?</div>
            <div class="confirm-actions">
                <button type="button" class="btn btn-outline" onclick="confirmModalCancel()">Cancel</button>
                <button type="button" class="btn btn-primary" id="globalConfirmOkBtn" onclick="confirmModalAccept()">Yes, Continue</button>
            </div>
        </div>
    </div>
    
    <!-- Custom Alert Modal -->
    <div class="confirm-overlay" id="globalAlertModal">
        <div class="confirm-box">
            <div class="confirm-icon" id="globalAlertIcon">⚠️</div>
            <div class="confirm-message" id="globalAlertMessage">Notification</div>
            <div class="confirm-actions">
                <button type="button" class="btn btn-primary" onclick="alertModalDismiss()">OK</button>
            </div>
        </div>
    </div>

    <script>
    var __confirmPendingHref = null;
    var __confirmPendingForm = null;

    function confirmAction(evt, message, isDanger) {
        evt.preventDefault();
        var overlay = document.getElementById("globalConfirmModal");
        var msgEl = document.getElementById("globalConfirmMessage");
        var iconEl = document.getElementById("globalConfirmIcon");
        var okBtn = document.getElementById("globalConfirmOkBtn");

        msgEl.textContent = message;

        if (isDanger) {
            overlay.classList.add("confirm-danger");
            iconEl.textContent = "⚠️";
            okBtn.classList.remove("btn-primary");
            okBtn.classList.add("btn-danger");
        } else {
            overlay.classList.remove("confirm-danger");
            iconEl.textContent = "❓";
            okBtn.classList.remove("btn-danger");
            okBtn.classList.add("btn-primary");
        }

        var target = evt.currentTarget;
        if (target.tagName === "FORM") {
            __confirmPendingForm = target;
            __confirmPendingHref = null;
        } else {
            __confirmPendingHref = target.getAttribute("href");
            __confirmPendingForm = null;
        }

        overlay.classList.add("show");
        return false;
    }

    function confirmModalAccept() {
        document.getElementById("globalConfirmModal").classList.remove("show");
        if (__confirmPendingForm) {
            __confirmPendingForm.submit();
        } else if (__confirmPendingHref) {
            window.location.href = __confirmPendingHref;
        }
        __confirmPendingHref = null;
        __confirmPendingForm = null;
    }

    function confirmModalCancel() {
        document.getElementById("globalConfirmModal").classList.remove("show");
        __confirmPendingHref = null;
        __confirmPendingForm = null;
    }

    // Custom Alert Integration
    function customAlert(message, isDanger = true) {
        var overlay = document.getElementById("globalAlertModal");
        var msgEl = document.getElementById("globalAlertMessage");
        var iconEl = document.getElementById("globalAlertIcon");

        msgEl.textContent = message;

        if (isDanger) {
            overlay.classList.add("confirm-danger");
            iconEl.textContent = "⚠️";
        } else {
            overlay.classList.remove("confirm-danger");
            iconEl.textContent = "ℹ️";
        }

        overlay.classList.add("show");
    }

    function alertModalDismiss() {
        document.getElementById("globalAlertModal").classList.remove("show");
    }

    // Globally override the browser-native alert() dialog
    window.alert = function(message) {
        customAlert(message, true);
    };

    document.addEventListener("DOMContentLoaded", function() {
        var confOverlay = document.getElementById("globalConfirmModal");
        if (confOverlay) {
            confOverlay.addEventListener("click", function(e) {
                if (e.target === confOverlay) {
                    confirmModalCancel();
                }
            });
        }

        var alertOverlay = document.getElementById("globalAlertModal");
        if (alertOverlay) {
            alertOverlay.addEventListener("click", function(e) {
                if (e.target === alertOverlay) {
                    alertModalDismiss();
                }
            });
        }
    });
    </script>';
}

function page_head($title)
{
    return "<!DOCTYPE html>\n<html>\n<head>\n    <title>$title</title>\n    <link rel=\"stylesheet\" href=\"style.css\">\n    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n</head>\n<body>";
}

function render_topbar($activePage = "", $extraClass = "") {
    $username = isset($_SESSION['Username']) ? clean($_SESSION['Username']) : "";
    $role = isset($_SESSION['Role']) ? $_SESSION['Role'] : "";
    
    $out = "";
    if ($username !== "" && isset($_SESSION['RememberMe']) && $_SESSION['RememberMe'] === false) {
        $tabToken = isset($_SESSION['TabToken']) ? $_SESSION['TabToken'] : '';
        $out .= '<script>
        if (sessionStorage.getItem("tab_token") !== "' . $tabToken . '") {
            window.location.href = "logout.php";
        }
        </script>';
    }
    
    $out .= '<nav class="topbar ' . $extraClass . '">
    <div class="topbar-brand">Grand<span>Reserve</span>';
    if ($role === 'admin') {
        $out .= ' <span style="font-size:12px; color:rgba(255,255,255,0.4); font-family:var(--font-sans); font-weight:400; margin-left:8px;">Admin</span>';
    }
    $out .= '</div>
    <button class="hamburger" id="hamburger-btn" aria-label="Toggle Navigation">
        <span></span>
        <span></span>
        <span></span>
    </button>
    <div class="topbar-nav" id="topbar-menu">';

    if ($role === 'admin') {
        $dashAct = $activePage === 'dashboard' ? 'class="active"' : '';
        $roomsAct = $activePage === 'rooms' ? 'class="active"' : '';
        $bookingsAct = $activePage === 'bookings' ? 'class="active"' : '';
        $usersAct = $activePage === 'users' ? 'class="active"' : '';
        $logsAct = $activePage === 'logs' ? 'class="active"' : '';
        $supportAct = $activePage === 'support' ? 'class="active"' : '';

        $out .= "
        <a href=\"admindashboard.php\" $dashAct>Home</a>
        <a href=\"adminrooms.php\" $roomsAct>Rooms</a>
        <a href=\"adminbookings.php\" $bookingsAct>Bookings</a>
        <a href=\"adminusers.php\" $usersAct>Users</a>
        <a href=\"adminsupport.php\" $supportAct>Support</a>
        <a href=\"adminlogs.php\" $logsAct>Logs</a>";
    } else if ($role === 'guest') {
        $homeAct = $activePage === 'home' ? 'class="active"' : '';
        $roomsAct = $activePage === 'rooms' ? 'class="active"' : '';
        $bookingsAct = $activePage === 'bookings' ? 'class="active"' : '';

        $out .= "
        <a href=\"home.php\" $homeAct>Home</a>
        <a href=\"rooms.php\" $roomsAct>Rooms</a>
        <a href=\"mybookings.php\" $bookingsAct>My Bookings</a>";
    } else {
        $homeAct = $activePage === 'home' ? 'class="active"' : '';
        $out .= "
        <a href=\"index.php\" $homeAct>Home</a>";
        if ($activePage === 'login') {
            $out .= "
            <a href=\"register.php\">Register</a>";
        } else if ($activePage === 'register') {
            $out .= "
            <a href=\"login.php\">Sign In</a>";
        } else {
            $loginAct = $activePage === 'login' ? 'class="active"' : '';
            $registerAct = $activePage === 'register' ? 'class="active"' : '';
            $out .= "
            <a href=\"login.php\" $loginAct>Sign In</a>
            <a href=\"register.php\" $registerAct>Register</a>";
        }
    }

    if ($username !== "") {
        $out .= '
        <div class="topbar-user mobile-only">
            Welcome, <strong>' . $username . '</strong>
            &nbsp; <a href="logout.php" style="color:rgba(255,255,255,0.5); font-size:13px;">Log Out</a>
        </div>';
    }

    $out .= '
    </div>';

    if ($username !== "") {
        $out .= '
        <div class="topbar-user desktop-only">';
        if ($role === 'admin') {
            $out .= '<a href="admindashboard.php" style="color:rgba(255,255,255,0.6); font-size:13px; margin-right:12px;">Dashboard</a>';
        }
        $out .= 'Welcome, <strong>' . $username . '</strong>
            &nbsp; <a href="logout.php" style="color:rgba(255,255,255,0.5); font-size:13px;">Log Out</a>
        </div>';
    }

    $out .= '
</nav>
<script>
document.addEventListener("DOMContentLoaded", function() {
    var hb = document.getElementById("hamburger-btn");
    var menu = document.getElementById("topbar-menu");
    if (hb && menu) {
        hb.addEventListener("click", function() {
            hb.classList.toggle("open");
            menu.classList.toggle("open");
        });
    }
});
</script>';
    return $out;
}

// ------------------------

// Auto-create upload folders if they do not exist yet.
// This prevents the move_uploaded_file errors when folders are missing.
$uploadFolders = [
    "uploads",
    "uploads/payments",
    "uploads/ids",
    "uploads/rooms"
];
foreach ($uploadFolders as $folder) {
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
}

$db = new Database();
$mailer = new Mailer();
$logger = new AdminLogger($db);
?>