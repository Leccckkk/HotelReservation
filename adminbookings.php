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

$bookingObj = new Booking($db);
$roomObj = new Room($db);
$adminID = $_SESSION['UserID'];
$adminUN = $_SESSION['Username'];

$msg = "";
$msg_type = "";

function notifyGuestStatus($bookingObj, $mailer, $bid, $newStatus) {
    $info = $bookingObj->getDetails($bid);
    if ($info != null) {
        $mailer->sendStatusUpdate($info['Email'], $info['FullName'], $info['RoomNumber'], $newStatus);
    }
}

if (isset($_GET['verify'])) {
    $id = $_GET['verify'];
    $b = $bookingObj->getById($id);
    if ($b != null) {
        $bookingObj->verifyPayment($id);
        $method = isset($b['PaymentMethod']) ? $b['PaymentMethod'] : 'cash';
        if ($method === 'cash') {
            $logger->log($adminID, $adminUN, 'APPROVE_BOOKING', "Approved cash booking ID $id");
            $msg = "Booking approved successfully.";
        } else {
            $logger->log($adminID, $adminUN, 'VERIFY_PAYMENT', "Verified payment for booking ID $id");
            $msg = "Payment verified and booking approved.";
        }
        $msg_type = "success";
    }
}

if (isset($_GET['checkin'])) {
    $id = $_GET['checkin'];
    $bookingObj->setStatus($id, 'checked-in');
    notifyGuestStatus($bookingObj, $mailer, $id, 'checked-in');
    $logger->log($adminID, $adminUN, 'CHECKIN', "Checked in booking ID $id");
    $msg = "Guest checked in. Email notification sent.";
    $msg_type = "success";
}

if (isset($_GET['checkout'])) {
    $id = $_GET['checkout'];
    $b = $bookingObj->getById($id);
    if ($b != null) {
        $bookingObj->setStatus($id, 'checked-out');
        $roomObj->setStatus($b['RoomID'], 'available');
        notifyGuestStatus($bookingObj, $mailer, $id, 'checked-out');
        $logger->log($adminID, $adminUN, 'CHECKOUT', "Checked out booking ID $id");
        $msg = "Guest checked out. Room is now available. Email notification sent.";
        $msg_type = "success";
    }
}

if (isset($_GET['cancel'])) {
    $id = $_GET['cancel'];
    $b = $bookingObj->getById($id);
    if ($b != null) {
        $bookingObj->setStatus($id, 'cancelled');
        $roomObj->setStatus($b['RoomID'], 'available');
        notifyGuestStatus($bookingObj, $mailer, $id, 'cancelled');
        $logger->log($adminID, $adminUN, 'CANCEL', "Cancelled booking ID $id");
        $msg = "Booking cancelled. Email notification sent.";
        $msg_type = "success";
    }
}

if (isset($_GET['approve_cancel'])) {
    $id = $_GET['approve_cancel'];
    $b = $bookingObj->getById($id);
    if ($b != null) {
        $bookingObj->setStatus($id, 'cancelled');
        $roomObj->setStatus($b['RoomID'], 'available');
        notifyGuestStatus($bookingObj, $mailer, $id, 'cancelled (approved)');
        $logger->log($adminID, $adminUN, 'APPROVE_CANCEL', "Approved cancellation request for booking ID $id");
        $msg = "Cancellation request approved. Room is now available. Email sent to guest.";
        $msg_type = "success";
    }
}

if (isset($_GET['reject_cancel'])) {
    $id = $_GET['reject_cancel'];
    $b = $bookingObj->getById($id);
    if ($b != null) {
        $bookingObj->setStatus($id, 'pending');
        notifyGuestStatus($bookingObj, $mailer, $id, 'pending (cancellation rejected)');
        $logger->log($adminID, $adminUN, 'REJECT_CANCEL', "Rejected cancellation request for booking ID $id");
        $msg = "Cancellation request rejected. Booking status reverted to pending. Email sent.";
        $msg_type = "success";
    }
}

$search = get_val('search');
$status = get_val('status');

$total = $bookingObj->countAdmin($search, $status);
$pager = new Pagination($total, 5);
$result = $bookingObj->searchAdmin($search, $status, $pager->start, $pager->perpage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php echo render_topbar('bookings'); ?>

<div class="page">

    <div class="page-title">Manage Bookings</div>
    <div class="page-title-sub">Review and manage guest reservations</div>

    <?php echo alert_box($msg, $msg_type); ?>

    <div class="filter-bar">
        <form action="adminbookings.php" method="get" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; width:100%;">
            <input type="text" name="search" value="<?php echo clean($search); ?>" placeholder="Search by guest or room...">
            <select name="status">
                <option value="">All Status</option>
                <option value="pending" <?php if ($status == 'pending') echo 'selected'; ?>>Pending</option>
                <option value="pending-cancellation" <?php if ($status == 'pending-cancellation') echo 'selected'; ?>>Pending Cancellation</option>
                <option value="checked-in" <?php if ($status == 'checked-in') echo 'selected'; ?>>Checked-in</option>
                <option value="checked-out" <?php if ($status == 'checked-out') echo 'selected'; ?>>Checked-out</option>
                <option value="cancelled" <?php if ($status == 'cancelled') echo 'selected'; ?>>Cancelled</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <a href="adminbookings.php" class="btn btn-outline btn-sm">Clear</a>
        </form>
    </div>

    <div class="table-responsive">
    <table class="data-table">
        <thead>
            <tr>
                <th>Photo</th>
                <th>ID</th>
                <th>Guest</th>
                <th>Room</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Total</th>
                <th>Status / Method</th>
                <th>Files</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($result->num_rows == 0) {
                echo "<tr><td colspan='10' style='text-align:center; color:var(--text-light);'>No bookings found.</td></tr>";
            }
            while ($row = $result->fetch_assoc()) {
                $st = strtolower(str_replace(' ', '-', $row['Status']));
            ?>
                        <tr>
                            <td data-label="Photo">
                                <div style="width:50px; height:38px; border-radius:6px; overflow:hidden;">
                                    <?php echo room_image($row['ImagePath'], $row['RoomNumber'], '38px', '&#127968;', $row['RoomType']); ?>
                                </div>
                            </td>
                            <td data-label="ID">
                                #<?php echo $row['BookingID']; ?><br>
                                <a href="javascript:void(0)" onclick="openDetailsModal(<?php echo htmlspecialchars(json_encode($row)); ?>)" style="font-size:11px; color:var(--green-accent); font-weight:600; text-decoration:underline;">Details</a>
                            </td>
                            <td data-label="Guest">
                                <strong><?php echo clean($row['FullName']); ?></strong><br>
                                <span style="font-size:12px; color:var(--text-light);">@<?php echo clean($row['Username']); ?></span>
                            </td>
                            <td data-label="Room">Room <?php echo clean($row['RoomNumber']); ?></td>
                            <td data-label="Check-in"><?php echo fmt_date($row['CheckInDate']); ?></td>
                            <td data-label="Check-out"><?php echo fmt_date($row['CheckOutDate']); ?></td>
                            <td data-label="Total">
                                <?php if (isset($row['TotalAmount']) && $row['TotalAmount'] != ""): ?>
                                    <?php echo fmt_price($row['TotalAmount']); ?>
                                <?php else: ?>
                                    <span style="color:var(--text-light);">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Status / Method">
                                <span class="tag status-<?php echo $st; ?>"><?php echo clean(ucfirst($row['Status'])); ?></span>
                                <br>
                                <span style="font-size:11px; color:var(--text-light);">Method: <?php echo clean(ucfirst(isset($row['PaymentMethod']) ? $row['PaymentMethod'] : 'cash')); ?></span>
                                <?php if (isset($row['PaymentVerified'])): ?>
                                    <br><?php if ($row['PaymentVerified']): ?>
                                        <span class="badge-verified">✓ Approved</span>
                                    <?php else: ?>
                                        <span style="font-size:11px; color:var(--text-light);">Pending Approval</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td data-label="Files">
                                <div class="action-links">
                                    <?php if (!empty($row['PaymentProof'])): ?>
                                        <a href="<?php echo clean($row['PaymentProof']); ?>" target="_blank">Payment</a>
                                        <a href="<?php echo clean($row['PaymentProof']); ?>" download>⬇</a>
                                    <?php endif; ?>
                                    <?php if (!empty($row['ValidID'])): ?>
                                        <a href="<?php echo clean($row['ValidID']); ?>" target="_blank">ID</a>
                                        <a href="<?php echo clean($row['ValidID']); ?>" download>⬇</a>
                                    <?php endif; ?>
                                    <a href="receipt.php?bookingid=<?php echo $row['BookingID']; ?>" target="_blank">Receipt</a>
                                </div>
                            </td>
                            <td data-label="Actions">
                                <div class="action-links">
                                    <?php if ($row['Status'] == 'pending'): ?>
                                        <?php if (!$row['PaymentVerified']): ?>
                                            <?php if (isset($row['PaymentMethod']) && $row['PaymentMethod'] !== 'cash'): ?>
                                                <a href="adminbookings.php?verify=<?php echo $row['BookingID']; ?>"
                                                   onclick="return confirmAction(event, 'Mark this payment as verified?', false)">Verify Payment</a>
                                            <?php else: ?>
                                                <a href="adminbookings.php?verify=<?php echo $row['BookingID']; ?>"
                                                   onclick="return confirmAction(event, 'Approve this cash booking?', false)">Approve Booking</a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="adminbookings.php?checkin=<?php echo $row['BookingID']; ?>"
                                               onclick="return confirmAction(event, 'Check in this guest?', false)">Check-in</a>
                                        <?php endif; ?>
                                        <a href="adminbookings.php?cancel=<?php echo $row['BookingID']; ?>" class="danger"
                                           onclick="return confirmAction(event, 'Cancel this booking?', true)">Cancel</a>
                                    <?php elseif ($row['Status'] == 'pending-cancellation'): ?>
                                        <a href="adminbookings.php?approve_cancel=<?php echo $row['BookingID']; ?>" style="color:#2e7d32; font-weight:600;"
                                           onclick="return confirmAction(event, 'Approve this cancellation request?', true)">Approve Cancel</a>
                                        <a href="adminbookings.php?reject_cancel=<?php echo $row['BookingID']; ?>" class="danger"
                                           onclick="return confirmAction(event, 'Reject this cancellation request?', true)">Reject</a>
                                    <?php elseif ($row['Status'] == 'checked-in'): ?>
                                        <a href="adminbookings.php?checkout=<?php echo $row['BookingID']; ?>"
                                           onclick="return confirmAction(event, 'Check out this guest?', false)">Check-out</a>
                                        <a href="adminbookings.php?cancel=<?php echo $row['BookingID']; ?>" class="danger"
                                           onclick="return confirmAction(event, 'Cancel this booking?', true)">Cancel</a>
                                    <?php else: ?>
                                        <span style="font-size:12px; color:var(--text-light);">No actions</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
            <?php } ?>
        </tbody>
    </table>
    </div>

    <div class="pagination">
        <?php
        $extra = "&search=" . urlencode($search) . "&status=" . urlencode($status);
        $pager->render("adminbookings.php", $extra);
        ?>
    </div>

</div>

<?php echo site_footer(); ?>

<!-- Booking Details Modal -->
<div id="detailsModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; justify-content:center; align-items:center; backdrop-filter:blur(4px);">
    <div class="modal-content" style="background:#faf8f5; padding:24px; border-radius:var(--radius-lg); width:90%; max-width:650px; border:1px solid var(--border); box-shadow:var(--shadow-lg); max-height:85vh; overflow-y:auto; position:relative;">
        <span onclick="closeDetailsModal()" style="position:absolute; top:16px; right:20px; font-size:24px; cursor:pointer; color:var(--text-light); transition:color 0.2s;" onmouseover="this.style.color='var(--text-dark)'" onmouseout="this.style.color='var(--text-light)'">&times;</span>
        
        <h2 style="font-family:var(--font-serif); color:var(--green-dark); margin-bottom:4px; font-size:22px;">Booking Complete Details</h2>
        <div style="font-size:12px; color:var(--text-light); margin-bottom:20px; border-bottom:1px solid var(--border); padding-bottom:8px;">
            Booking ID: <strong id="modalBookingId" style="color:var(--text-dark);"></strong> &nbsp;&bull;&nbsp; Created on: <span id="modalCreatedAt"></span>
        </div>
        
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <h3 style="font-size:13px; text-transform:uppercase; color:var(--green-accent); margin-bottom:10px; font-weight:600; border-bottom:1px solid rgba(0,0,0,0.05); padding-bottom:4px;">Guest Details</h3>
                <table style="width:100%; border-collapse:collapse; font-size:13px;">
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light); width:90px;">Username:</td>
                        <td id="modalGuestUsername" style="font-weight:600;"></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light);">Full Name:</td>
                        <td id="modalGuestFullName" style="font-weight:600;"></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light);">Email:</td>
                        <td id="modalGuestEmail"></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light);">Phone:</td>
                        <td id="modalGuestPhone" style="font-weight:600;"></td>
                    </tr>
                </table>
            </div>
            
            <div>
                <h3 style="font-size:13px; text-transform:uppercase; color:var(--green-accent); margin-bottom:10px; font-weight:600; border-bottom:1px solid rgba(0,0,0,0.05); padding-bottom:4px;">Room Details</h3>
                <table style="width:100%; border-collapse:collapse; font-size:13px;">
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light); width:90px;">Room Number:</td>
                        <td id="modalRoomNumber" style="font-weight:600;"></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light);">Room Type:</td>
                        <td id="modalRoomType"></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light);">Stay Dates:</td>
                        <td id="modalStayDates" style="font-weight:600; color:var(--green-dark);"></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light);">Duration:</td>
                        <td><span id="modalStayNights" style="font-weight:600;"></span> night(s)</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0; color:var(--text-light);">Total Guests:</td>
                        <td><span id="modalStayGuests" style="font-weight:600;"></span> guest(s)</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <h3 style="font-size:13px; text-transform:uppercase; color:var(--green-accent); margin-bottom:10px; font-weight:600; border-bottom:1px solid rgba(0,0,0,0.05); padding-bottom:4px;">Billing Details</h3>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <tr>
                    <td style="padding:4px 0; color:var(--text-light); width:120px;">Payment Method:</td>
                    <td id="modalPaymentMethod" style="text-transform:capitalize;"></td>
                </tr>
                <tr>
                    <td style="padding:4px 0; color:var(--text-light);">Promo Applied:</td>
                    <td id="modalPromoCode">None</td>
                </tr>
                <tr>
                    <td style="padding:4px 0; color:var(--text-light);">Approval Status:</td>
                    <td id="modalApprovalStatus"></td>
                </tr>
                <tr style="font-size:15px; font-weight:700; border-top:1px dashed var(--border); border-bottom:1px dashed var(--border);">
                    <td style="padding:8px 0; color:var(--text-dark);">Total Amount:</td>
                    <td id="modalTotalAmount" style="color:var(--green-dark); padding:8px 0;"></td>
                </tr>
            </table>
        </div>
        
        <div id="modalSpecialRequestsBlock" style="margin-bottom:20px; display:none; background:#faf3e6; padding:12px 16px; border-left:4px solid var(--gold); border-radius:var(--radius-sm);">
            <div style="font-size:11px; text-transform:uppercase; color:var(--text-mid); font-weight:600; margin-bottom:4px;">📝 Special Requests</div>
            <div id="modalSpecialRequests" style="font-size:13px; font-style:italic; color:var(--text-dark); line-height:1.4;"></div>
        </div>
        
        <div>
            <h3 style="font-size:13px; text-transform:uppercase; color:var(--green-accent); margin-bottom:10px; font-weight:600; border-bottom:1px solid rgba(0,0,0,0.05); padding-bottom:4px;">Uploaded Identification & Documents</h3>
            <div style="display:flex; gap:16px;">
                <div id="modalIdContainer" style="flex:1; border:1px solid var(--border); border-radius:var(--radius-sm); padding:10px; text-align:center; background:#fff;">
                    <div style="font-size:11px; color:var(--text-light); margin-bottom:6px; font-weight:600;">Valid Government ID</div>
                    <div id="modalIdPreview"></div>
                </div>
                <div id="modalPaymentContainer" style="flex:1; border:1px solid var(--border); border-radius:var(--radius-sm); padding:10px; text-align:center; background:#fff; display:none;">
                    <div style="font-size:11px; color:var(--text-light); margin-bottom:6px; font-weight:600;">Proof of Payment</div>
                    <div id="modalPaymentPreview"></div>
                </div>
            </div>
        </div>
        
        <div style="display:flex; gap:12px; margin-top:24px; border-top:1px solid var(--border); padding-top:16px; justify-content:flex-end;">
            <button onclick="closeDetailsModal()" class="btn btn-outline" style="padding:8px 16px; font-size:13px;">Close</button>
        </div>
    </div>
</div>

<script>
function openDetailsModal(booking) {
    document.getElementById('modalBookingId').textContent = '#' + booking.BookingID;
    
    // Parse creation date
    let created = new Date(booking.CreatedAt);
    document.getElementById('modalCreatedAt').textContent = created.toLocaleDateString('en-US', {
        year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
    });
    
    // Guest info
    document.getElementById('modalGuestUsername').textContent = '@' + booking.Username;
    document.getElementById('modalGuestFullName').textContent = booking.FullName;
    document.getElementById('modalGuestEmail').textContent = booking.Email || 'N/A';
    document.getElementById('modalGuestPhone').textContent = booking.ContactNumber || 'None provided';
    
    // Room info
    document.getElementById('modalRoomNumber').textContent = 'Room ' + booking.RoomNumber;
    document.getElementById('modalRoomType').textContent = booking.RoomType || 'Room';
    
    // Stay dates
    let inDate = new Date(booking.CheckInDate);
    let outDate = new Date(booking.CheckOutDate);
    document.getElementById('modalStayDates').textContent = 
        inDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' - ' +
        outDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        
    let nights = Math.round((outDate - inDate) / (1000 * 60 * 60 * 24));
    document.getElementById('modalStayNights').textContent = nights < 1 ? 1 : nights;
    document.getElementById('modalStayGuests').textContent = booking.Guests || 1;
    
    // Billing info
    document.getElementById('modalPaymentMethod').textContent = booking.PaymentMethod === 'cash' ? 'Cash on Check-in' : booking.PaymentMethod;
    
    if (booking.PromoCode && booking.PromoCode !== "") {
        document.getElementById('modalPromoCode').innerHTML = `<code style="background:rgba(0,0,0,0.05); padding:2px 4px; border-radius:3px;">${booking.PromoCode}</code> (${booking.DiscountPercent}% discount)`;
    } else {
        document.getElementById('modalPromoCode').textContent = 'None applied';
    }
    
    // Approval status
    let verified = parseInt(booking.PaymentVerified) === 1;
    if (verified) {
        document.getElementById('modalApprovalStatus').innerHTML = '<span style="color:#2e7d32; font-weight:600;">✓ Approved</span>';
    } else {
        document.getElementById('modalApprovalStatus').innerHTML = '<span style="color:var(--text-light); font-weight:600;">Pending Approval</span>';
    }
    
    // Total price
    let total = parseFloat(booking.TotalAmount);
    document.getElementById('modalTotalAmount').textContent = 'PHP ' + total.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    
    // Special requests
    let reqBlock = document.getElementById('modalSpecialRequestsBlock');
    let reqText = document.getElementById('modalSpecialRequests');
    if (booking.SpecialRequests && booking.SpecialRequests.trim() !== "") {
        reqText.textContent = booking.SpecialRequests;
        reqBlock.style.display = 'block';
    } else {
        reqBlock.style.display = 'none';
    }
    
    // Documents preview
    let idPreview = document.getElementById('modalIdPreview');
    if (booking.ValidID) {
        let isPdf = booking.ValidID.toLowerCase().endsWith('.pdf');
        if (isPdf) {
            idPreview.innerHTML = `<a href="${booking.ValidID}" target="_blank" class="btn btn-outline btn-sm" style="margin-top:10px;">📄 View ID (PDF)</a>`;
        } else {
            idPreview.innerHTML = `<img src="${booking.ValidID}" alt="Valid ID" style="max-width:100%; max-height:180px; border-radius:4px; margin-top:8px; object-fit:contain; border:1px solid #ddd; cursor:pointer;" onclick="window.open(this.src)">`;
        }
    } else {
        idPreview.innerHTML = '<span style="color:var(--text-light); font-style:italic;">No ID uploaded</span>';
    }
    
    let payContainer = document.getElementById('modalPaymentContainer');
    let payPreview = document.getElementById('modalPaymentPreview');
    if (booking.PaymentMethod !== 'cash' && booking.PaymentProof) {
        let isPdf = booking.PaymentProof.toLowerCase().endsWith('.pdf');
        if (isPdf) {
            payPreview.innerHTML = `<a href="${booking.PaymentProof}" target="_blank" class="btn btn-outline btn-sm" style="margin-top:10px;">📄 View Payment (PDF)</a>`;
        } else {
            payPreview.innerHTML = `<img src="${booking.PaymentProof}" alt="Proof of Payment" style="max-width:100%; max-height:180px; border-radius:4px; margin-top:8px; object-fit:contain; border:1px solid #ddd; cursor:pointer;" onclick="window.open(this.src)">`;
        }
        payContainer.style.display = 'block';
    } else {
        payContainer.style.display = 'none';
    }
    
    // Open modal
    let modal = document.getElementById('detailsModal');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeDetailsModal() {
    let modal = document.getElementById('detailsModal');
    modal.style.display = 'none';
    document.body.style.overflow = '';
}

// Close when clicking outside content area
document.getElementById('detailsModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDetailsModal();
    }
});
</script>

</body>
</html>