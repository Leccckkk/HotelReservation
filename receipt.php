<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Receipt - Grand Reserve</title>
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

    $bookingObj = new Booking($db);
    $bookingid = get_val('bookingid');
    $booking = $bookingid != "" ? $bookingObj->getDetails($bookingid) : null;

    // Only the guest who made the booking, or an admin, may view it.
    // If the guest is viewing, the booking must be approved (PaymentVerified == 1 or checked-in or checked-out).
    $allowed = false;
    if ($booking != null) {
        if ($_SESSION['Role'] == 'admin') {
            $allowed = true;
        } else if ((int)$booking['UserID'] === (int)$_SESSION['UserID']) {
            $isApproved = ((int)$booking['PaymentVerified'] === 1 || $booking['Status'] === 'checked-in' || $booking['Status'] === 'checked-out');
            if ($isApproved) {
                $allowed = true;
            }
        }
    }

    $nights = 0;
    if ($booking != null) {
        $nights = nights_between($booking['CheckInDate'], $booking['CheckOutDate']);
    }
    ?>
    <style>
        @media print {
            .topbar, .footer-strip, .no-print { display: none !important; }
            .page { padding: 0 !important; }
        }
    </style>
</head>
<body>

<?php echo render_topbar('receipt', 'no-print'); ?>

<div class="page" style="max-width:700px;">

    <?php if ($booking == null || !$allowed): ?>

        <div class="empty-state">
            <div class="empty-state-icon">&#128683;</div>
            <div class="page-title" style="margin-bottom:8px;">Receipt not available</div>
            <?php if ($booking != null && (int)$booking['UserID'] === (int)$_SESSION['UserID'] && !((int)$booking['PaymentVerified'] === 1 || $booking['Status'] === 'checked-in' || $booking['Status'] === 'checked-out')): ?>
                <p style="color:var(--text-light); margin-bottom:24px;">Your receipt will be available once your booking has been approved/verified by the administrator.</p>
            <?php else: ?>
                <p style="color:var(--text-light); margin-bottom:24px;">This booking doesn't exist, or you don't have permission to view it.</p>
            <?php endif; ?>
            <a href="mybookings.php" class="btn btn-primary">Back to My Bookings</a>
        </div>

    <?php else: ?>

        <div class="form-card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px;">
                <div>
                    <div class="topbar-brand" style="color:var(--green-dark); font-size:22px;">Grand<span style="color:var(--green-accent);">Reserve</span></div>
                    <div style="font-size:12px; color:var(--text-light); margin-top:4px;">Booking Receipt</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:13px; color:var(--text-light);">Booking ID</div>
                    <div style="font-size:18px; font-weight:700;">#<?php echo $booking['BookingID']; ?></div>
                </div>
            </div>

            <div style="border-top:1px solid var(--border); border-bottom:1px solid var(--border); padding:16px 0; margin-bottom:16px; display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                <div>
                    <div class="room-spec-label">Guest</div>
                    <div class="room-spec-value"><?php echo clean($booking['FullName']); ?></div>
                    <div style="font-size:13px; color:var(--text-light);"><?php echo clean($booking['Email']); ?></div>
                </div>
                <div>
                    <div class="room-spec-label">Status</div>
                    <div class="room-spec-value"><?php echo clean(ucfirst($booking['Status'])); ?></div>
                    <?php if (isset($booking['PaymentVerified'])): ?>
                        <div style="font-size:13px; <?php echo $booking['PaymentVerified'] ? 'color:#2e7d32;' : 'color:var(--text-light);'; ?>">
                            <?php echo $booking['PaymentVerified'] ? '✓ Payment verified' : 'Payment pending verification'; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <table style="width:100%; border-collapse:collapse; margin-bottom:20px;">
                <tr>
                    <td style="padding:8px 0; color:var(--text-light); font-size:13px;">Room</td>
                    <td style="padding:8px 0; text-align:right; font-weight:600;">Room <?php echo clean($booking['RoomNumber']); ?> &middot; <?php echo clean($booking['RoomType']); ?></td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:var(--text-light); font-size:13px;">Check-in</td>
                    <td style="padding:8px 0; text-align:right;"><?php echo fmt_date($booking['CheckInDate']); ?></td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:var(--text-light); font-size:13px;">Check-out</td>
                    <td style="padding:8px 0; text-align:right;"><?php echo fmt_date($booking['CheckOutDate']); ?></td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:var(--text-light); font-size:13px;">Nights</td>
                    <td style="padding:8px 0; text-align:right;"><?php echo $nights; ?></td>
                </tr>
                <?php if (isset($booking['Guests']) && $booking['Guests'] != ""): ?>
                <tr>
                    <td style="padding:8px 0; color:var(--text-light); font-size:13px;">Guests</td>
                    <td style="padding:8px 0; text-align:right;"><?php echo (int)$booking['Guests']; ?></td>
                </tr>
                <?php endif; ?>
                <?php if (isset($booking['ContactNumber']) && $booking['ContactNumber'] != ""): ?>
                <tr>
                    <td style="padding:8px 0; color:var(--text-light); font-size:13px;">Contact Number</td>
                    <td style="padding:8px 0; text-align:right;"><?php echo clean($booking['ContactNumber']); ?></td>
                </tr>
                <?php endif; ?>
                <?php if (isset($booking['SpecialRequests']) && $booking['SpecialRequests'] != ""): ?>
                <tr>
                    <td style="padding:8px 0; color:var(--text-light); font-size:13px;">Special Requests</td>
                    <td style="padding:8px 0; text-align:right;"><?php echo clean($booking['SpecialRequests']); ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td style="padding:8px 0; color:var(--text-light); font-size:13px;">Rate per Night</td>
                    <td style="padding:8px 0; text-align:right;"><?php echo fmt_price($booking['Price']); ?></td>
                </tr>
            </table>

            <div style="background:var(--green-light); border-radius:var(--radius-sm); padding:16px 20px; display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
                <div style="font-weight:600; color:var(--green-dark);">Total Amount</div>
                <div style="font-family:var(--font-serif); font-size:24px; font-weight:700; color:var(--green-dark);">
                    <?php
                        $displayTotal = isset($booking['TotalAmount']) && $booking['TotalAmount'] != "" ? $booking['TotalAmount'] : ($nights * $booking['Price']);
                        echo fmt_price($displayTotal);
                    ?>
                </div>
            </div>

            <div class="no-print" style="display:flex; gap:12px;">
                <button onclick="window.print()" class="btn btn-primary" style="flex:1; justify-content:center;">🖨️ Print Receipt</button>
                <a href="mybookings.php" class="btn btn-outline">Back</a>
            </div>

            <div style="text-align:center; font-size:12px; color:var(--text-light); margin-top:20px;">
                This receipt confirms the booking details on file. For payment disputes, please contact the front desk with your Booking ID.
            </div>
        </div>

    <?php endif; ?>

</div>

<?php echo site_footer("no-print"); ?>

<script>
// Auto-trigger print dialog when opened via "Download Receipt" button
if (window.location.search.indexOf('autoprint=1') !== -1) {
    window.addEventListener('load', function () {
        window.print();
    });
}
</script>

</body>
</html>