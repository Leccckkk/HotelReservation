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

$roomObj = new Room($db);
$bookingObj = new Booking($db);
$userObj = new User($db);

$msg = "";
$msg_type = "";

$profile = $userObj->getById($_SESSION['UserID']);

$checkin = "";
$checkout = "";
$contact = clean(isset($profile['Phone']) ? $profile['Phone'] : '');
$guests = "1";
$special = "";
$paymentMethod = "cash";
$promoCode = "";
$discountPercent = 0;

$roomid = get_val('roomid', post_val('hidroomid'));

if (isset($_POST['Book'])) {
    $userid = $_SESSION['UserID'];
    $checkin = $_POST['txtcheckin'];
    $checkout = $_POST['txtcheckout'];
    $contact = isset($_POST['txtcontact']) ? $_POST['txtcontact'] : "";
    $guests = isset($_POST['txtguests']) ? $_POST['txtguests'] : "1";
    $special = isset($_POST['txtspecial']) ? $_POST['txtspecial'] : "";
    $paymentMethod = isset($_POST['payment_method']) ? $_POST['payment_method'] : "cash";
    $agreePolicy = isset($_POST['agree_policy']);
    $promoCode = isset($_POST['applied_promo']) ? clean($_POST['applied_promo']) : "";
    $discountPercent = isset($_POST['applied_discount']) ? (int) $_POST['applied_discount'] : 0;

    if ($checkin == "" || $checkout == "") {
        $msg = "Please choose check-in and check-out dates.";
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
    } else if (!is_numeric($guests) || (int) $guests < 1 || (int) $guests > 10) {
        $msg = "Please enter a valid number of guests (1 to 10).";
        $msg_type = "error";
    } else if (!$agreePolicy) {
        $msg = "Please confirm that you agree to the hotel's booking policies.";
        $msg_type = "error";
    } else if ($paymentMethod !== 'cash' && $_FILES['filepayment']['name'] == "") {
        $msg = "Please upload your proof of payment.";
        $msg_type = "error";
    } else if ($_FILES['fileid']['name'] == "") {
        $msg = "Please upload a valid ID.";
        $msg_type = "error";
    } else if (($paymentMethod !== 'cash' && $_FILES['filepayment']['size'] > 5 * 1024 * 1024) || $_FILES['fileid']['size'] > 5 * 1024 * 1024) {
        $msg = "Each file must be smaller than 5MB.";
        $msg_type = "error";
    } else {
        // Double-booking prevention check
        if (!$roomObj->isAvailable($roomid, $checkin, $checkout)) {
            $msg = "Sorry, this room has already been reserved for these dates by another guest. Please choose different dates or another room.";
            $msg_type = "error";
        } else {
            $payPath = "";
            $idPath = "";
            $allowed = array("jpg", "jpeg", "png", "pdf");

            // Process payment proof if not Cash
            if ($paymentMethod !== 'cash') {
                $payName = time() . "_pay_" . basename($_FILES['filepayment']['name']);
                $payPath = "uploads/payments/" . $payName;
                $ext1 = strtolower(pathinfo($payName, PATHINFO_EXTENSION));
                if (!in_array($ext1, $allowed)) {
                    $msg = "Only JPG, PNG, or PDF files are allowed for proof of payment.";
                    $msg_type = "error";
                }
            }

            if ($msg == "") {
                $idName = time() . "_id_" . basename($_FILES['fileid']['name']);
                $idPath = "uploads/ids/" . $idName;
                $ext2 = strtolower(pathinfo($idName, PATHINFO_EXTENSION));

                if (!in_array($ext2, $allowed)) {
                    $msg = "Only JPG, PNG, or PDF files are allowed for valid ID.";
                    $msg_type = "error";
                } else {
                    if ($paymentMethod !== 'cash') {
                        move_uploaded_file($_FILES['filepayment']['tmp_name'], $payPath);
                    }
                    move_uploaded_file($_FILES['fileid']['tmp_name'], $idPath);

                    $roomForPrice = $roomObj->getById($roomid);
                    $nights = nights_between($checkin, $checkout);
                    $baseAmount = $nights * $roomForPrice['Price'];

                    // Server-side validation of promo code
                    $promoCode = isset($_POST['applied_promo']) ? clean($_POST['applied_promo']) : "";
                    $discountPercent = isset($_POST['applied_discount']) ? (int) $_POST['applied_discount'] : 0;

                    if ($promoCode !== "") {
                        $promoEsc = $db->escape($promoCode);
                        $pr = $db->query("SELECT * FROM promo_codes WHERE Code = '$promoEsc' AND Active = 1");
                        if ($pr && $pr->num_rows > 0) {
                            $prow = $pr->fetch_assoc();
                            $discountPercent = (int) $prow['DiscountPercent'];
                        } else {
                            $promoCode = "";
                            $discountPercent = 0;
                        }
                    }

                    $discountAmount = $baseAmount * ($discountPercent / 100);
                    $totalAmount = $baseAmount - $discountAmount;

                    if ($bookingObj->create($userid, $roomid, $checkin, $checkout, $paymentMethod, $payPath, $idPath, $contact, $guests, $special, $totalAmount, $promoCode, $discountPercent)) {
                        $roomObj->setStatus($roomid, 'reserved');
                        $urow = $userObj->getById($userid);
                        $rmrow = $roomObj->getById($roomid);
                        $mailer->sendBookingConfirmation(
                            $urow['Email'],
                            $urow['FullName'],
                            $rmrow['RoomNumber'],
                            $rmrow['RoomType'],
                            $checkin,
                            $checkout
                        );
                        redirect("mybookings.php?msg=" . urlencode("Booking confirmed! Total due: " . fmt_price($totalAmount) . " for $nights night(s). A confirmation email has been sent.") . "&msg_type=success");
                    } else {
                        $msg = "Something went wrong. Please try again.";
                        $msg_type = "error";
                    }
                }
            }
        }
    }
}

$room = null;
if ($roomid != "") {
    $room = $roomObj->getById($roomid);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve Room - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php echo render_topbar('rooms'); ?>

    <div class="page">

        <div class="breadcrumb">
            <a href="rooms.php">Rooms</a>
            <span>/</span>
            Reserve
        </div>

        <?php echo alert_box($msg, $msg_type); ?>

        <?php if ($room == null): ?>

            <div class="empty-state">
                <div class="empty-state-icon">&#127968;</div>
                <div class="page-title" style="margin-bottom:8px;">No room selected</div>
                <p style="color:var(--text-light); margin-bottom:24px;">Please go back and choose a room to reserve.</p>
                <a href="rooms.php" class="btn btn-primary">Browse Rooms</a>
            </div>

        <?php else: ?>

            <div class="room-detail">

                <div>
                    <div class="room-detail-img">
                        <?php echo room_image($room['ImagePath'], $room['RoomNumber'], '300px', '&#127968;', $room['RoomType']); ?>
                    </div>

                    <div class="page-title">Room <?php echo $room['RoomNumber']; ?></div>
                    <div class="page-title-sub">Grand Reserve Hotel</div>

                    <div class="room-specs">
                        <div class="room-spec">
                            <div class="room-spec-label">Room Type</div>
                            <div class="room-spec-value"><?php echo $room['RoomType']; ?></div>
                        </div>
                        <div class="room-spec">
                            <div class="room-spec-label">Price per Night</div>
                            <div class="room-spec-value"><?php echo fmt_price($room['Price']); ?></div>
                        </div>
                        <div class="room-spec">
                            <div class="room-spec-label">Status</div>
                            <div class="room-spec-value"><?php echo clean(ucfirst($room['Status'])); ?></div>
                        </div>
                    </div>

                    <div class="form-card" style="margin-top:24px; padding:20px 24px;">
                        <div class="form-card-title" style="font-size:16px; margin-bottom:14px;">Booked under</div>
                        <div style="font-size:14px; color:var(--text-mid);">
                            <?php echo clean($profile['FullName']); ?> &nbsp; | &nbsp;
                            <?php echo clean($profile['Email']); ?>
                        </div>
                        <div class="field-hint" style="margin-top:6px;">These come from your account profile.</div>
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
                    <div class="booking-box-price">
                        <?php echo fmt_price($room['Price']); ?>
                        <span>/ night</span>
                    </div>
                    <div style="font-size:13px; color:var(--text-light); margin-bottom:4px;">Room
                        <?php echo $room['RoomNumber']; ?> &bull; <?php echo $room['RoomType']; ?></div>

                    <div class="booking-box-divider"></div>

                    <form action="reserve.php" method="post" enctype="multipart/form-data" name="BOOKFORM">
                        <input type="hidden" name="hidroomid" value="<?php echo $room['RoomID']; ?>">
                        <input type="hidden" id="roomPricePerNight" value="<?php echo $room['Price']; ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label>Check-in Date</label>
                                <input type="date" name="txtcheckin" id="txtcheckin" min="<?php echo date('Y-m-d'); ?>"
                                    value="<?php echo clean($checkin); ?>">
                            </div>
                            <div class="form-group">
                                <label>Check-out Date</label>
                                <input type="date" name="txtcheckout" id="txtcheckout" min="<?php echo date('Y-m-d'); ?>"
                                    value="<?php echo clean($checkout); ?>">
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
                            <label>Promo Code</label>
                            <div style="display:flex; gap:8px;">
                                <input type="text" id="txtpromo" placeholder="e.g. WELCOME10" style="flex:1;"
                                    value="<?php echo clean($promoCode); ?>">
                                <button type="button" id="btnApplyPromo" class="btn btn-outline btn-sm">Apply</button>
                            </div>
                            <div id="promoMsg" style="font-size:11px; margin-top:4px;">
                                <?php if ($promoCode !== "" && $discountPercent > 0): ?>
                                    <span style="color:#2e7d32;"><strong>Promo Applied!</strong>
                                        <?php echo $discountPercent; ?>% discount has been calculated.</span>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" id="appliedPromoCode" name="applied_promo"
                                value="<?php echo clean($promoCode); ?>">
                            <input type="hidden" id="appliedDiscountPercent" name="applied_discount"
                                value="<?php echo (int) $discountPercent; ?>">
                        </div>

                        <div class="form-group">
                            <label>Contact Number</label>
                            <input type="text" name="txtcontact" placeholder="We will text/call you about your booking"
                                value="<?php echo clean($contact); ?>">
                            <div class="field-hint">Pre-filled from your profile, change it if needed.</div>
                        </div>

                        <div class="form-group">
                            <label>Number of Guests</label>
                            <select name="txtguests">
                                <?php for ($g = 1; $g <= 10; $g++) { ?>
                                    <option value="<?php echo $g; ?>" <?php if ((int) $guests === $g)
                                           echo 'selected'; ?>>
                                        <?php echo $g; ?> guest<?php echo $g > 1 ? 's' : ''; ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Special Requests <span
                                    style="color:var(--text-light); font-weight:400;">(optional)</span></label>
                            <textarea name="txtspecial" rows="3"
                                placeholder="e.g. early check-in, extra pillows, allergies..."><?php echo clean($special); ?></textarea>
                        </div>

                        <div class="booking-box-divider"></div>

                        <div class="form-group">
                            <label for="paymentMethodSelect">Payment Method</label>
                            <select name="payment_method" id="paymentMethodSelect" onchange="togglePaymentMethod()">
                                <option value="cash" <?php if ($paymentMethod === 'cash')
                                    echo 'selected'; ?>>Cash on Check-in
                                </option>
                                <option value="gcash" <?php if ($paymentMethod === 'gcash')
                                    echo 'selected'; ?>>GCash</option>
                                <option value="bank" <?php if ($paymentMethod === 'bank')
                                    echo 'selected'; ?>>Bank Transfer
                                </option>
                            </select>
                        </div>

                        <div id="gcashDetails" class="alert alert-info"
                            style="display:none; font-size:13px; line-height:1.5;">
                            <strong>GCash Payment Instructions:</strong><br>
                            1. Send GCash payment to: <strong>0917-123-4567</strong> (Danille C.)<br>
                            2. Make sure to save a screenshot of the receipt.<br>
                            3. Upload the receipt screenshot below as Proof of Payment.
                        </div>

                        <div id="bankDetails" class="alert alert-info"
                            style="display:none; font-size:13px; line-height:1.5;">
                            <strong>Bank Transfer Instructions:</strong><br>
                            1. Transfer payment to:<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;Bank: <strong>BDO Unibank</strong><br>
                            &nbsp;&nbsp;&nbsp;&nbsp;Account Number: <strong>0123-4567-8901</strong><br>
                            &nbsp;&nbsp;&nbsp;&nbsp;Account Name: <strong>Grand Reserve Hotel Inc.</strong><br>
                            2. Save the transaction receipt or deposit slip.<br>
                            3. Upload the receipt/slip below as Proof of Payment.
                        </div>

                        <div class="form-group" id="paymentProofGroup" style="display:none;">
                            <label>Proof of Payment</label>
                            <div class="upload-area">
                                <input type="file" name="filepayment" id="filepayment" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="field-hint">JPG, PNG, or PDF, max 5MB</div>
                        </div>

                        <div class="form-group">
                            <label>Valid Government ID</label>
                            <div class="upload-area">
                                <input type="file" name="fileid" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="field-hint">JPG, PNG, or PDF, max 5MB. Used to confirm your identity.</div>
                        </div>

                        <div class="checkbox-row" style="margin-top:8px; display:block;">
                            <div style="display:flex; align-items:flex-start; gap:10px; margin-bottom:6px;">
                                <input type="checkbox" id="agree_policy" name="agree_policy" value="1">
                                <label for="agree_policy">I agree to the hotel's <a href="javascript:void(0)"
                                        onclick="togglePolicyModal()"
                                        style="color:var(--green-accent); text-decoration:underline;">booking & cancellation
                                        policy</a>.</label>
                            </div>
                            <div id="policyModal"
                                style="display:none; border:1px solid #d8d4cc; background:#faf8f5; padding:12px; border-radius:var(--radius-sm); font-size:12px; color:var(--text-mid); line-height:1.5; margin-bottom:12px;">
                                <strong>Booking & Cancellation Policies:</strong><br>
                                &bull; Cancellation requested 24 hours or more before check-in: <strong>100% full
                                    refund</strong> (pending admin approval).<br>
                                &bull; Cancellation within 24 hours of check-in: Subject to a <strong>1-night penalty
                                    fee</strong>.<br>
                                &bull; No-shows on check-in date: Booking is cancelled and payment is forfeited.<br>
                                &bull; Verification files (valid ID, payment slip) must be legible. Invalid documents will
                                result in cancellation.
                            </div>
                        </div>

                        <button type="submit" name="Book" class="btn btn-primary"
                            style="width:100%; justify-content:center; padding:12px; margin-top:8px;">
                            Confirm Booking
                        </button>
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

        // Availability Calendar Logic
        let bookedDates = [];
        let currentYear = new Date().getFullYear();
        let currentMonth = new Date().getMonth();

        async function fetchBookedDates() {
            const roomId = document.querySelector('input[name="hidroomid"]').value;
            try {
                const response = await fetch(`getbookeddates.php?roomid=${roomId}`);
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

            // Fill empty slots
            for (let i = 0; i < firstDay; i++) {
                const emptyCell = document.createElement('div');
                emptyCell.className = 'calendar-day day-empty';
                daysGrid.appendChild(emptyCell);
            }

            // Fill days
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

                    // Highlight selected range
                    if (checkinDate && checkoutDate && cellDate >= checkinDate && cellDate <= checkoutDate) {
                        cell.classList.add('day-selected');
                    } else if (checkinDate && cellDate.getTime() === checkinDate.getTime()) {
                        cell.classList.add('day-selected');
                    } else if (checkoutDate && cellDate.getTime() === checkoutDate.getTime()) {
                        cell.classList.add('day-selected');
                    }

                    // Clicking a calendar day selects it as checkin or checkout
                    cell.addEventListener('click', () => {
                        if (!checkinEl.value || (checkinEl.value && checkoutEl.value)) {
                            // Start new range
                            checkinEl.value = cellStr;
                            checkoutEl.value = '';

                            // Same-date prevention constraint: minimum checkout is checkin + 1 day
                            const nextDay = new Date(cellDate);
                            nextDay.setDate(nextDay.getDate() + 1);
                            checkoutEl.min = nextDay.toISOString().split('T')[0];
                        } else {
                            // Complete range
                            const inDate = new Date(checkinEl.value);
                            if (cellDate <= inDate) {
                                // If selected date is before check-in, set it as check-in instead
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

        // Month navigation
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

            // Fetch discount values
            var discountPercent = parseInt(document.getElementById('appliedDiscountPercent').value) || 0;
            var discountAmount = baseTotal * (discountPercent / 100);
            var finalTotal = baseTotal - discountAmount;

            // Labels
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
                    // Same-date prevention constraint: minimum checkout is checkin + 1 day
                    const inDate = new Date(checkinEl.value);
                    const nextDay = new Date(inDate);
                    nextDay.setDate(nextDay.getDate() + 1);
                    checkoutEl.min = nextDay.toISOString().split('T')[0];

                    // Adjust checkout date if it is currently invalid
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

        function togglePaymentMethod() {
            var method = document.getElementById('paymentMethodSelect').value;
            var gcashDetails = document.getElementById('gcashDetails');
            var bankDetails = document.getElementById('bankDetails');
            var payGroup = document.getElementById('paymentProofGroup');
            var fileInput = document.getElementById('filepayment');

            if (method === 'gcash') {
                gcashDetails.style.display = 'block';
                bankDetails.style.display = 'none';
                payGroup.style.display = 'block';
                fileInput.required = true;
            } else if (method === 'bank') {
                gcashDetails.style.display = 'none';
                bankDetails.style.display = 'block';
                payGroup.style.display = 'block';
                fileInput.required = true;
            } else {
                gcashDetails.style.display = 'none';
                bankDetails.style.display = 'none';
                payGroup.style.display = 'none';
                fileInput.required = false;
            }
        }

        // Promo Code Logic
        const btnApplyPromo = document.getElementById('btnApplyPromo');
        if (btnApplyPromo) {
            btnApplyPromo.addEventListener('click', async () => {
                const promoInput = document.getElementById('txtpromo');
                const promoMsg = document.getElementById('promoMsg');
                const appliedCode = document.getElementById('appliedPromoCode');
                const appliedPct = document.getElementById('appliedDiscountPercent');

                if (!promoInput || !promoInput.value.trim()) {
                    alert('Please enter a promo code.');
                    return;
                }

                const code = promoInput.value.trim();
                try {
                    const response = await fetch(`verifypromo.php?code=${encodeURIComponent(code)}`);
                    const data = await response.json();

                    if (data.valid) {
                        appliedCode.value = data.code;
                        appliedPct.value = data.discount;
                        promoMsg.style.color = '#2e7d32';
                        promoMsg.innerHTML = `<strong>Promo Applied!</strong> ${data.discount}% discount has been calculated.`;
                        updatePriceSummary();
                        renderCalendar();
                    } else {
                        appliedCode.value = '';
                        appliedPct.value = '0';
                        promoMsg.style.color = '#c62828';
                        promoMsg.innerHTML = 'Invalid or inactive promo code.';
                        updatePriceSummary();
                        renderCalendar();
                    }
                } catch (e) {
                    console.error(e);
                    alert('Error verifying promo code.');
                }
            });
        }

        function togglePolicyModal() {
            var modal = document.getElementById('policyModal');
            if (modal.style.display === 'none') {
                modal.style.display = 'block';
            } else {
                modal.style.display = 'none';
            }
        }

        // Initial triggers
        togglePaymentMethod();
        fetchBookedDates();
    </script>

</body>

</html>