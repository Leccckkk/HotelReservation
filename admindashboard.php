<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">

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

    Auth::requireAdmin();

    $roomObj = new Room($db);
    $userObj = new User($db);
    $bookingObj = new Booking($db);

    $totalRooms = $roomObj->countAll("", "", "");
    $availableRooms = $roomObj->countAll("", "", "available");
    $reservedRooms = $roomObj->countAll("", "", "reserved");

    $totalUsers = $userObj->countAll("", "");
    $totalGuests = $userObj->countAll("", "guest");
    $totalAdmins = $userObj->countAll("", "admin");

    $totalBookings = $bookingObj->countAdmin("", "");
    $pendingBookings = $bookingObj->countAdmin("", "pending");
    $activeBookings = $bookingObj->countAdmin("", "checked-in");

    $revenue = $bookingObj->totalRevenue();

    $occupancy = 0;
    if ($totalRooms > 0) {
        $occupancy = round(($reservedRooms / $totalRooms) * 100);
    }
    ?>
</head>

<body>

<?php echo render_topbar('dashboard'); ?>

<div class="admin-hero"
     style="background-image:
     linear-gradient(135deg,
     rgba(26,58,46,0.95) 0%,
     rgba(32,73,57,0.90) 50%,
     rgba(74,154,116,0.65) 100%),
     url('images/hotel.png')">

    <div class="admin-hero-content">

        <div class="admin-hero-badge">
            Grand Reserve Administration
        </div>

        <div class="admin-hero-title">
            Welcome back,
            <?php echo clean($_SESSION['Username']); ?>
        </div>

        <div class="admin-hero-sub">
            Monitor reservations, occupancy, guests, revenue, and hotel operations from one central dashboard.
        </div>

    </div>

</div>

<div class="page">

    <div class="analytics-strip">

        <div class="analytics-box">
            <div class="analytics-box-label">Revenue</div>
            <div class="analytics-box-value">
                <?php echo fmt_price($revenue); ?>
            </div>
        </div>

        <div class="analytics-box">
            <div class="analytics-box-label">Bookings</div>
            <div class="analytics-box-value">
                <?php echo $totalBookings; ?>
            </div>
        </div>

        <div class="analytics-box">
            <div class="analytics-box-label">Guests</div>
            <div class="analytics-box-value">
                <?php echo $totalGuests; ?>
            </div>
        </div>

        <div class="analytics-box">
            <div class="analytics-box-label">Rooms</div>
            <div class="analytics-box-value">
                <?php echo $totalRooms; ?>
            </div>
        </div>

    </div>


    <div class="dashboard-split">

        <div class="dashboard-panel">

            <div class="dashboard-panel-title">
                Room Analytics
            </div>

            <div class="dashboard-stat">
                <span>Available Rooms</span>
                <strong><?php echo $availableRooms; ?></strong>
            </div>

            <div class="dashboard-stat">
                <span>Reserved Rooms</span>
                <strong><?php echo $reservedRooms; ?></strong>
            </div>

            <div class="dashboard-stat">
                <span>Total Rooms</span>
                <strong><?php echo $totalRooms; ?></strong>
            </div>

        </div>

        <div class="dashboard-panel">

            <div class="dashboard-panel-title">
                Booking Analytics
            </div>

            <div class="dashboard-stat">
                <span>Pending Bookings</span>
                <strong><?php echo $pendingBookings; ?></strong>
            </div>

            <div class="dashboard-stat">
                <span>Checked-In Guests</span>
                <strong><?php echo $activeBookings; ?></strong>
            </div>

            <div class="dashboard-stat">
                <span>Total Bookings</span>
                <strong><?php echo $totalBookings; ?></strong>
            </div>

        </div>

    </div>


    <div class="dashboard-panel" style="margin-top:25px;">

        <div class="dashboard-panel-title">
            Hotel Summary
        </div>

        <div class="dashboard-summary-grid">

            <div>
                <div class="summary-number">
                    <?php echo $totalGuests; ?>
                </div>
                <div class="summary-label">
                    Registered Guests
                </div>
            </div>

            <div>
                <div class="summary-number">
                    <?php echo $totalAdmins; ?>
                </div>
                <div class="summary-label">
                    Administrators
                </div>
            </div>

            <div>
                <div class="summary-number">
                    <?php echo $availableRooms; ?>
                </div>
                <div class="summary-label">
                    Ready Rooms
                </div>
            </div>

            <div>
                <div class="summary-number">
                    <?php echo $pendingBookings; ?>
                </div>
                <div class="summary-label">
                    Awaiting Review
                </div>
            </div>

        </div>

    </div>


    <div class="page-title-sub"
         style="margin-top:40px;margin-bottom:20px;font-weight:600;">
        Management Shortcuts
    </div>

    <div class="dashboard-cards">

        <a href="adminrooms.php" class="dash-card">
            <div class="dash-card-icon">🛏️</div>
            <div class="dash-card-label">Manage</div>
            <div class="dash-card-title">Rooms</div>
        </a>

        <a href="adminbookings.php" class="dash-card">
            <div class="dash-card-icon">📖</div>
            <div class="dash-card-label">Manage</div>
            <div class="dash-card-title">Bookings</div>
        </a>

        <a href="adminusers.php" class="dash-card">
            <div class="dash-card-icon">👥</div>
            <div class="dash-card-label">Manage</div>
            <div class="dash-card-title">Users</div>
        </a>

        <a href="adminsupport.php" class="dash-card">
            <div class="dash-card-icon">💬</div>
            <div class="dash-card-label">Review</div>
            <div class="dash-card-title">Support</div>
        </a>

        <a href="adminlogs.php" class="dash-card">
            <div class="dash-card-icon">🗂️</div>
            <div class="dash-card-label">View</div>
            <div class="dash-card-title">Logs</div>
        </a>

    </div>

</div>

<?php echo site_footer(); ?>

</body>
</html>
