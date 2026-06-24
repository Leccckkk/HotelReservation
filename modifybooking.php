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
$roomObj = new Room($db);
$userObj = new User($db);

$msg = "";
$msg_type = "";
$bookingid = isset($_GET['bookingid']) ? (int) $_GET['bookingid'] : (isset($_POST['hidbookingid']) ? (int) $_POST['hidbookingid'] : 0);

$booking = $bookingid > 0 ? $bookingObj->getById($bookingid) : null;
$room = $booking ? $roomObj->getById($booking['RoomID']) : null;

// Guest verification check: booking must exist, belong to this guest, and status must be 'pending'
$allowed = false;
if ($booking && (int) $booking['UserID'] === (int) $_SESSION['UserID'] && $booking['Status'] === 'pending') {
    $allowed = true;
}

if ($allowed && isset($_POST['ModifyBooking'])) {
    $checkin = $_POST['txtcheckin'];
    $checkout = $_POST['txtcheckout'];
    $contact = clean($_POST['txtcontact']);
    $guests = (int) $_POST['txtguests'];
    $special = clean($_POST['txtspecial']);

    if ($checkin == "" || $checkout == "") {
        $msg = "Please select check-in and check-out dates.";
        $msg_type = "error";
    } else if ($checkin < date('Y-m-d')) {
        $msg = "Check-in date cannot be in the past.";
        $msg_type = "error";
    } else if ($checkin >= $checkout) {
        $msg = "Check-out date must be after check-in date.";
        $msg_type = "error";
    } else if ($contact == "" || !valid_phone($contact)) {
        $msg = "Please enter a valid contact number.";
        $msg_type = "error";
    } else if ($guests < 1 || $guests > 10) {
        $msg = "Please enter a valid number of guests (1 to 10).";
        $msg_type = "error";
    } else {
        // Double-booking check: exclude current booking from check
        if (!$roomObj->isAvailable($booking['RoomID'], $checkin, $checkout, $bookingid)) {
            $msg = "The room is not available for these dates. Please choose different dates.";
            $msg_type = "error";
        } else {
            $nights = nights_between($checkin, $checkout);
            $baseAmount = $nights * $room['Price'];

            // Reapply original discount if any
            $discountPercent = (int) $booking['DiscountPercent'];
            $discountAmount = $baseAmount * ($discountPercent / 100);
            $totalAmount = $baseAmount - $discountAmount;

            $contactEsc = $db->escape($contact);
            $specialEsc = $db->escape($special);
            $sql = "UPDATE bookings 
                    SET CheckInDate='$checkin', CheckOutDate='$checkout', ContactNumber='$contactEsc', Guests='$guests', SpecialRequests='$specialEsc', TotalAmount='$totalAmount' 
                    WHERE BookingID='$bookingid'";
            if ($db->query($sql)) {
                $logger->log($_SESSION['UserID'], $_SESSION['Username'], 'MODIFY_BOOKING', "Modified booking ID $bookingid: dates to $checkin to $checkout, guests: $guests, total: PHP $totalAmount");

                $urow = $userObj->getById($_SESSION['UserID']);
                $mailer->sendBookingModification(
                    $urow['Email'],
                    $urow['FullName'],
                    $room['RoomNumber'],
                    $checkin,
                    $checkout,
                    $guests,
                    $contact,
                    $totalAmount,
                    $nights
                );

                redirect("mybookings.php?msg=Booking+modified+successfully.&msg_type=success");
            } else {
                $msg = "Error updating booking: " . $db->lastError();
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
    <title>Modify Booking - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php echo render_topbar('bookings'); ?>

    <div class="page">
        <div class="breadcrumb">
            <a href="mybookings.php">My Bookings</a>
            <span>/</span>
            Modify Dates
        </div>

        <?php echo alert_box($msg, $msg_type); ?>

        <?php if (!$allowed): ?>
            <div class="empty-state">
                <div class="empty-state-icon">&#128683;</div>
                <div class="page-title" style="margin-bottom:8px;">Modification not allowed</div>
                <p style="color:var(--text-light); margin-bottom:24px;">This booking doesn't exist, is checked-in or
                    cancelled, or you don't have permission to modify it.</p>
                <a href="mybookings.php" class="btn btn-primary">Back to My Bookings</a>
            </div>
        <?php else: ?>
            <div class="room-detail">
                <div>
                    <div class="room-detail-img">
                        <?php echo room_image($room['ImagePath'], $room['RoomNumber'], '260px', '&#127968;', $room['RoomType']); ?>
                    </div>

                    <div class="page-title">Room <?php echo $room['RoomNumber']; ?></div>
                    <div class="page-title-sub">Grand Reserve Hotel &bull; <?php echo $room['RoomType']; ?></div>

                    <div style="margin-top: 16px; font-size:14px; color:var(--text-mid); line-height: 1.6;">
                        Current Dates: <strong><?php echo fmt_date($booking['CheckInDate']); ?></strong> to
                        <strong><?php echo fmt_date($booking['CheckOutDate']); ?></strong><br>
                        Current Total: <strong><?php echo fmt_price($booking['TotalAmount']); ?></strong>
                        <?php if ((int) $booking['DiscountPercent'] > 0): ?>
                            <span style="color:#c62828;">(<?php echo (int) $booking['DiscountPercent']; ?>% promo discount will
                                be reapplied)</span>
                        <?php endif; ?>
                    </div>

                    <!-- Room Availability Calendar -->
                    <div class="form-card" style="margin-top:24px; padding:20px 24px;">
                        <div class="form-card-title" style="font-size:15px; margin-bottom:4px;">Room Availability Calendar
                        </div>
                        <div class="form-card-sub" style="margin-bottom:14px; font-size:12px; color:var(--text-light);">View
                            booked (red) and available (green) dates</div>

                        <div id="calendar-container">
                            <div
                                style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                <button type="button" id="prev-month" class="btn btn-outline btn-sm"
                                    style="padding:4px 8px; font-size:12px;">&larr;</button>
                                <span id="calendar-month-year"
                                    style="font-weight:600; font-size:13px; color:var(--text-dark);"></span>
                                <button type="button" id="next-month" class="btn btn-outline btn-sm"
                                    style="padding:4px 8px; font-size:12px;">&rarr;</button>
                            </div>

                            <div
                                style="display:grid; grid-template-columns: repeat(7, 1fr); gap:4px; text-align:center; font-size:11px; font-weight:600; color:var(--text-light); margin-bottom:8px;">
                                <div>Su</div>
                                <div>Mo</div>
                                <div>Tu</div>
                                <div>We</div>
                                <div>Th</div>
                                <div>Fr</div>
                                <div>Sa</div>
                            </div>
                            <div id="calendar-days-grid"
                                style="display:grid; grid-template-columns: repeat(7, 1fr); gap:4px;"></div>

                            <div
                                style="display:flex; gap:12px; justify-content:center; margin-top:16px; font-size:11px; color:var(--text-mid);">
                                <div style="display:flex; align-items:center; gap:4px;">
                                    <span
                                        style="display:inline-block; width:10px; height:10px; background:#e8f5e9; border:1px solid #c8e6c9; border-radius:3px;"></span>
                                    Available
                                </div>
                                <div style="display:flex; align-items:center; gap:4px;">
                                    <span
                                        style="display:inline-block; width:10px; height:10px; background:#ffebee; border:1px solid #ffcdd2; border-radius:3px;"></span>
                                    Booked
                                </div>
                                <div style="display:flex; align-items:center; gap:4px;">
                                    <span
                                        style="display:inline-block; width:10px; height:10px; background:var(--green-accent); border-radius:3px;"></span>
                                    Selected
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="booking-box">
                    <div class="form-card-title" style="font-size:16px; margin-bottom:6px;">Modify Booking Details</div>
                    <div class="form-card-sub" style="margin-bottom:20px; font-size:13px;">Update your check-in dates,
                        contact number, or special requests below.</div>

                    <form action="modifybooking.php" method="post">
                        <input type="hidden" name="hidbookingid" value="<?php echo $bookingid; ?>">
                        <input type="hidden" id="roomPricePerNight" value="<?php echo $room['Price']; ?>">
                        <input type="hidden" id="excludeBookingID" value="<?php echo $bookingid; ?>">
                        <input type="hidden" id="appliedDiscountPercent"
                            value="<?php echo (int) $booking['DiscountPercent']; ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label>New Check-in Date</label>
                                <input type="date" name="txtcheckin" id="txtcheckin" min="<?php echo date('Y-m-d'); ?>"
                                    value="<?php echo $booking['CheckInDate']; ?>">
                            </div>
                            <div class="form-group">
                                <label>New Check-out Date</label>
                                <input type="date" name="txtcheckout" id="txtcheckout" min="<?php echo date('Y-m-d'); ?>"
                                    value="<?php echo $booking['CheckOutDate']; ?>">
                            </div>
                        </div>

                        <div id="priceSummary"
                            style="display:none; font-size:13px; color:var(--green-dark); margin-bottom:16px; border:1px solid var(--border); padding:12px; border-radius:var(--radius-sm); background:#faf8f5;">
                            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                <span>Base Rate:</span>
                                <span id="baseLabel"></span>
                            </div>
                            <div id="promoBreakdown"
                                style="display:none; justify-content:space-between; margin-bottom:4px; color:#c62828;">
                                <span>Discount (<span id="discountPercentLabel">0</span>%):</span>
                                <span id="discountLabel"></span>
                            </div>
                            <div
                                style="display:flex; justify-content:space-between; font-weight:700; font-size:14px; border-top:1px solid var(--border); padding-top:6px; margin-top:6px;">
                                <span>Final Total:</span>
                                <span id="totalLabel"></span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Contact Number</label>
                            <input type="text" name="txtcontact" placeholder="Contact number"
                                value="<?php echo clean($booking['ContactNumber']); ?>">
                        </div>

                        <div class="form-group">
                            <label>Number of Guests</label>
                            <select name="txtguests">
                                <?php for ($g = 1; $g <= 10; $g++) { ?>
                                    <option value="<?php echo $g; ?>" <?php if ((int) $booking['Guests'] == $g)
                                           echo 'selected'; ?>><?php echo $g; ?> guest<?php echo $g > 1 ? 's' : ''; ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Special Requests <span
                                    style="color:var(--text-light); font-weight:400;">(optional)</span></label>
                            <textarea name="txtspecial" rows="3"
                                placeholder="e.g. early check-in, extra pillows, allergies..."><?php echo clean($booking['SpecialRequests']); ?></textarea>
                        </div>

                        <div style="display:flex; gap:12px; margin-top:20px;">
                            <button type="submit" name="ModifyBooking" class="btn btn-primary"
                                style="flex:1; justify-content:center;">Save Changes</button>
                            <a href="mybookings.php" class="btn btn-outline" style="text-align:center;">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php echo site_footer(); ?>

    <script>
        var checkinEl = document.getElementById('txtcheckin');
        var checkoutEl = document.getElementById('txtcheckout');
        var priceEl = document.getElementById('roomPricePerNight');
        var summaryEl = document.getElementById('priceSummary');
        var totalLbl = document.getElementById('totalLabel');

        let bookedDates = [];
        let currentYear = new Date().getFullYear();
        let currentMonth = new Date().getMonth();

        async function fetchBookedDates() {
            const roomId = <?php echo $booking ? $booking['RoomID'] : 0; ?>;
            const excludeId = document.getElementById('excludeBookingID').value;
            try {
                const response = await fetch(`getbookeddates.php?roomid=${roomId}&exclude_booking_id=${excludeId}`);
                bookedDates = await response.json();
                renderCalendar();
            } catch (e) {
                console.error("Failed to load booked dates", e);
            }
        }

        function renderCalendar() {
            const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
            const monthYearLbl = document.getElementById('calendar-month-year');
            const daysGrid = document.getElementById('calendar-days-grid');
            if (!monthYearLbl || !daysGrid) return;

            monthYearLbl.textContent = `${monthNames[currentMonth]} ${currentYear}`;
            daysGrid.innerHTML = '';

            const firstDay = new Date(currentYear, currentMonth, 1).getDay();
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

            for (let i = 0; i < firstDay; i++) {
                const emptyCell = document.createElement('div');
                emptyCell.className = 'calendar-day day-empty';
                daysGrid.appendChild(emptyCell);
            }

            const today = new Date();
            today.setHours(0, 0, 0, 0);

            const checkinVal = checkinEl.value;
            const checkoutVal = checkoutEl.value;
            const checkinDate = checkinVal ? new Date(checkinVal) : null;
            const checkoutDate = checkoutVal ? new Date(checkoutVal) : null;
            if (checkinDate) checkinDate.setHours(0, 0, 0, 0);
            if (checkoutDate) checkoutDate.setHours(0, 0, 0, 0);

            for (let day = 1; day <= daysInMonth; day++) {
                const cellDate = new Date(currentYear, currentMonth, day);
                cellDate.setHours(0, 0, 0, 0);

                const cellStr = cellDate.getFullYear() + '-' +
                    String(cellDate.getMonth() + 1).padStart(2, '0') + '-' +
                    String(cellDate.getDate()).padStart(2, '0');

                const cell = document.createElement('div');
                cell.className = 'calendar-day';
                cell.textContent = day;

                if (cellDate < today) {
                    cell.classList.add('day-past');
                } else if (bookedDates.includes(cellStr)) {
                    cell.classList.add('day-booked');
                } else {
                    cell.classList.add('day-available');

                    if (checkinDate && checkoutDate && cellDate >= checkinDate && cellDate <= checkoutDate) {
                        cell.classList.add('day-selected');
                    } else if (checkinDate && cellDate.getTime() === checkinDate.getTime()) {
                        cell.classList.add('day-selected');
                    } else if (checkoutDate && cellDate.getTime() === checkoutDate.getTime()) {
                        cell.classList.add('day-selected');
                    }

                    cell.addEventListener('click', () => {
                        if (!checkinEl.value || (checkinEl.value && checkoutEl.value)) {
                            checkinEl.value = cellStr;
                            checkoutEl.value = '';

                            const nextDay = new Date(cellDate);
                            nextDay.setDate(nextDay.getDate() + 1);
                            checkoutEl.min = nextDay.toISOString().split('T')[0];
                        } else {
                            const inDate = new Date(checkinEl.value);
                            if (cellDate <= inDate) {
                                checkinEl.value = cellStr;
                                const nextDay = new Date(cellDate);
                                nextDay.setDate(nextDay.getDate() + 1);
                                checkoutEl.min = nextDay.toISOString().split('T')[0];
                            } else {
                                checkoutEl.value = cellStr;
                            }
                        }
                        updatePriceSummary();
                        renderCalendar();
                    });
                }
                daysGrid.appendChild(cell);
            }
        }

        document.getElementById('prev-month').addEventListener('click', () => {
            currentMonth--;
            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            renderCalendar();
        });

        document.getElementById('next-month').addEventListener('click', () => {
            currentMonth++;
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }
            renderCalendar();
        });

        function updatePriceSummary() {
            if (!checkinEl || !checkoutEl || !checkinEl.value || !checkoutEl.value) {
                summaryEl.style.display = 'none';
                return;
            }
            var inDate = new Date(checkinEl.value);
            var outDate = new Date(checkoutEl.value);
            var nights = Math.round((outDate - inDate) / (1000 * 60 * 60 * 24));

            if (nights < 1) {
                summaryEl.style.display = 'none';
                return;
            }

            var price = parseFloat(priceEl.value);
            var baseTotal = nights * price;

            var discountPercent = parseInt(document.getElementById('appliedDiscountPercent').value) || 0;
            var discountAmount = baseTotal * (discountPercent / 100);
            var finalTotal = baseTotal - discountAmount;

            document.getElementById('baseLabel').textContent = 'PHP ' + baseTotal.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' (' + nights + ' night' + (nights > 1 ? 's' : '') + ')';

            if (discountPercent > 0) {
                document.getElementById('discountPercentLabel').textContent = discountPercent;
                document.getElementById('discountLabel').textContent = '- PHP ' + discountAmount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                document.getElementById('promoBreakdown').style.display = 'flex';
            } else {
                document.getElementById('promoBreakdown').style.display = 'none';
            }

            totalLbl.textContent = 'PHP ' + finalTotal.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            summaryEl.style.display = 'block';
        }

        function onDateInputsChange() {
            updatePriceSummary();
            renderCalendar();
        }

        if (checkinEl) {
            checkinEl.addEventListener('change', () => {
                if (checkinEl.value) {
                    const inDate = new Date(checkinEl.value);
                    const nextDay = new Date(inDate);
                    nextDay.setDate(nextDay.getDate() + 1);
                    checkoutEl.min = nextDay.toISOString().split('T')[0];

                    if (checkoutEl.value && new Date(checkoutEl.value) <= inDate) {
                        checkoutEl.value = nextDay.toISOString().split('T')[0];
                    }
                }
                onDateInputsChange();
            });
        }
        if (checkoutEl) {
            checkoutEl.addEventListener('change', onDateInputsChange);
        }

        // Initial calls
        updatePriceSummary();
        fetchBookedDates();
    </script>
</body>

</html>