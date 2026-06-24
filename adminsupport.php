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

$adminID = $_SESSION['UserID'];
$adminUN = $_SESSION['Username'];

$msg = "";
$msg_type = "";

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $sql = "DELETE FROM support_messages WHERE MessageID = '$id'";
    if ($db->query($sql)) {
        $logger->log($adminID, $adminUN, 'DELETE_SUPPORT', "Deleted support inquiry ID $id");
        $msg = "Inquiry deleted successfully.";
        $msg_type = "success";
    } else {
        $msg = "Error deleting inquiry: " . $db->lastError();
        $msg_type = "error";
    }
}

// Search & pagination
$search = get_val('search');
$searchEsc = $db->escape($search);

$where = "WHERE 1=1";
if ($search !== "") {
    $where .= " AND (Name LIKE '%$searchEsc%' OR Email LIKE '%$searchEsc%' OR Subject LIKE '%$searchEsc%' OR Message LIKE '%$searchEsc%')";
}

// Pagination setup
$cResult = $db->query("SELECT COUNT(*) AS total FROM support_messages $where");
$cRow = $cResult->fetch_assoc();
$total = $cRow['total'];

$pager = new Pagination($total, 5);
$sql = "SELECT * FROM support_messages $where ORDER BY CreatedAt DESC LIMIT {$pager->start}, {$pager->perpage}";
$result = $db->query($sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guest Inquiries - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php echo render_topbar('support'); ?>

    <div class="page">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <div>
                <div class="page-title">Guest Inquiries</div>
                <div class="page-title-sub">Review and manage guest inquiries and support requests</div>
            </div>
            <div style="display:flex; gap:12px;">
                <a href="admindashboard.php" class="btn btn-outline btn-sm">&larr; Dashboard</a>
            </div>
        </div>

        <?php echo alert_box($msg, $msg_type); ?>

        <div class="filter-bar">
            <form action="adminsupport.php" method="get"
                style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; width:100%;">
                <input type="text" name="search" value="<?php echo clean($search); ?>"
                    placeholder="Search inquiries...">
                <button type="submit" class="btn btn-primary btn-sm">Search</button>
                <a href="adminsupport.php" class="btn btn-outline btn-sm">Clear</a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th style="width: 150px;">Guest</th>
                        <th style="width: 180px;">Subject</th>
                        <th>Message</th>
                        <th style="width: 140px;">Date Received</th>
                        <th style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows == 0) {
                        echo "<tr><td colspan='6' style='text-align:center; color:var(--text-light);'>No inquiries found.</td></tr>";
                    }
                    while ($row = $result->fetch_assoc()) {
                        ?>
                        <tr>
                            <td data-label="ID">#<?php echo (int) $row['MessageID']; ?></td>
                            <td data-label="Guest">
                                <strong><?php echo clean($row['Name']); ?></strong><br>
                                <span
                                    style="font-size:12px; color:var(--text-light);"><?php echo clean($row['Email']); ?></span>
                            </td>
                            <td data-label="Subject"><strong><?php echo clean($row['Subject']); ?></strong></td>
                            <td data-label="Message"
                                style="text-align:left; font-size:13px; line-height:1.5; white-space:pre-wrap;">
                                <?php echo clean($row['Message']); ?></td>
                            <td data-label="Date Received"><?php echo fmt_date($row['CreatedAt']); ?></td>
                            <td data-label="Actions">
                                <div class="action-links">
                                    <a href="adminsupport.php?delete=<?php echo (int) $row['MessageID']; ?>" class="danger"
                                        onclick="return confirmAction(event, 'Delete this inquiry? This cannot be undone.', true)">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <?php
            $extra = "&search=" . urlencode($search);
            $pager->render("adminsupport.php", $extra);
            ?>
        </div>
    </div>

    <?php echo site_footer(); ?>
</body>

</html>