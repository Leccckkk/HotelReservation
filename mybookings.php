<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Grand Reserve</title>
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
    Auth::requireLogin();

    $userid = $_SESSION['UserID'];
    $bookingObj = new Booking($db);

    $msg = get_val('msg');
    $msg_type = get_val('msg_type');

    if (isset($_GET['request_cancel'])) {
        $cancel_id = (int) $_GET['request_cancel'];
        $binfo = $bookingObj->getById($cancel_id);

        if ($binfo && (int) $binfo['UserID'] === (int) $userid && $binfo['Status'] === 'pending') {
            $bookingObj->requestCancellation($cancel_id);
            $logger->log($userid, $_SESSION['Username'], 'REQUEST_CANCEL', "Guest requested cancellation for booking ID $cancel_id");
            redirect("mybookings.php?msg=Cancellation+requested.+Please+wait+for+admin+approval.&msg_type=success");
        } else {
            redirect("mybookings.php?msg=Invalid+booking+or+unable+to+cancel.&msg_type=error");
        }
    }

    $search = get_val('search');
    $status = get_val('status');

    $total = $bookingObj->countUser($userid, $search, $status);
    $pager = new Pagination($total, 5);
    $result = $bookingObj->searchUser($userid, $search, $status, $pager->start, $pager->perpage);
    ?>
</head>

<body>

    <?php echo render_topbar('bookings'); ?>

    <div class="page">

        <div class="page-title">My Bookings</div>
        <div class="page-title-sub">Track your reservation history</div>

        <?php echo alert_box($msg, $msg_type); ?>

        <div class="filter-bar">
            <form action="mybookings.php" method="get"
                style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; width:100%;">
                <label>Search Room</label>
                <input type="text" name="search" value="<?php echo clean($search); ?>"
                    placeholder="Room number or type...">
                <label>Status</label>
                <select name="status">
                    <option value="">All</option>
                    <option value="pending" <?php if ($status == 'pending')
                        echo 'selected'; ?>>Pending</option>
                    <option value="checked-in" <?php if ($status == 'checked-in')
                        echo 'selected'; ?>>Checked-in</option>
                    <option value="checked-out" <?php if ($status == 'checked-out')
                        echo 'selected'; ?>>Checked-out
                    </option>
                    <option value="cancelled" <?php if ($status == 'cancelled')
                        echo 'selected'; ?>>Cancelled</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Search</button>
                <a href="mybookings.php" class="btn btn-outline btn-sm">Clear</a>
            </form>
        </div>

        <?php
        if ($result->num_rows == 0) {
            echo "<div class='empty-state'><div class='empty-state-icon'>&#128203;</div>No bookings found.</div>";
        }
        while ($row = $result->fetch_assoc()) {
            $status_class = "status-" . str_replace(' ', '-', strtolower($row['Status']));
            ?>

            <div class="list-card">
                <div class="list-card-img">
                    <?php echo room_image($row['ImagePath'], $row['RoomNumber'], '180px', '&#127968;', $row['RoomType']); ?>
                </div>
                <div class="list-card-body">
                    <div class="list-card-title">Room <?php echo $row['RoomNumber']; ?></div>
                    <div class="list-card-tags">
                        <span class="tag"><?php echo $row['RoomType']; ?></span>
                        <?php echo status_badge($row['Status']); ?>
                        <?php if (isset($row['PaymentVerified'])): ?>
                            <?php echo payment_badge($row['PaymentVerified'], isset($row['PaymentMethod']) ? $row['PaymentMethod'] : 'cash'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="list-card-features">
                        <div>📅 Check-in: <strong><?php echo fmt_date($row['CheckInDate']); ?></strong></div>
                        <div>📅 Check-out: <strong><?php echo fmt_date($row['CheckOutDate']); ?></strong></div>
                        <div>🔖 Booking ID: #<?php echo $row['BookingID']; ?></div>
                        <?php if (isset($row['Guests']) && $row['Guests'] != ""): ?>
                            <div>👥 Guests: <strong><?php echo (int) $row['Guests']; ?></strong></div>
                        <?php endif; ?>
                        <?php if (isset($row['ContactNumber']) && $row['ContactNumber'] != ""): ?>
                            <div>📞 Contact: <strong><?php echo clean($row['ContactNumber']); ?></strong></div>
                        <?php endif; ?>
                    </div>
                    <?php if (isset($row['SpecialRequests']) && $row['SpecialRequests'] != ""): ?>
                        <div style="font-size:13px; color:var(--text-mid); margin-bottom:8px;">📝
                            <?php echo clean($row['SpecialRequests']); ?></div>
                    <?php endif; ?>
                    <?php if (isset($row['TotalAmount']) && $row['TotalAmount'] != ""): ?>
                        <div style="font-size:14px; font-weight:600; color:var(--text-dark); margin-bottom:8px;">Total:
                            <?php echo fmt_price($row['TotalAmount']); ?></div>
                    <?php endif; ?>
                    <div style="display:flex; gap:12px; margin-top:8px; flex-wrap:wrap; align-items:center;">
                        <?php
                        $isApproved = ((int) $row['PaymentVerified'] === 1 || $row['Status'] === 'checked-in' || $row['Status'] === 'checked-out');
                        if ($isApproved):
                            ?>
                            <a href="receipt.php?bookingid=<?php echo $row['BookingID']; ?>" target="_blank"
                                class="btn btn-outline btn-sm">📄 View Receipt</a>
                            <a href="receipt.php?bookingid=<?php echo $row['BookingID']; ?>&autoprint=1" target="_blank"
                                class="btn btn-outline btn-sm">⬇ Print/Download</a>
                        <?php endif; ?>

                        <?php if ($row['Status'] == 'pending'): ?>
                            <a href="modifybooking.php?bookingid=<?php echo $row['BookingID']; ?>"
                                class="btn btn-primary btn-sm">✏️ Modify Details</a>
                            <a href="mybookings.php?request_cancel=<?php echo $row['BookingID']; ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirmAction(event, 'Are you sure you want to cancel this booking?', true)">❌ Cancel Booking</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        <?php } ?>

        <div class="pagination">
            <?php
            $extra = "&search=" . urlencode($search) . "&status=" . urlencode($status);
            $pager->render("mybookings.php", $extra);
            ?>
        </div>

    </div>

    <?php echo site_footer(); ?>


</body>

</html>