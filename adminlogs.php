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

// NOTE: this used to "echo" the result directly inside <head>, which
// rendered the message above the page (outside <body>) instead of in
// the page content. It now follows the same $msg/alert pattern as the
// rest of the site.
if (isset($_GET['clear'])) {
    $logger->clear();
    $logger->log($adminID, $adminUN, 'CLEAR_LOGS', 'Cleared admin logs');
    $msg = "All logs have been cleared.";
    $msg_type = "success";
}

$search = get_val('search');
$action = get_val('action');

$total = $logger->countAll($search, $action);
$pager = new Pagination($total, 10);
$result = $logger->search($search, $action, $pager->start, $pager->perpage);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Logs - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php echo render_topbar('logs'); ?>

    <div class="page">

        <div class="page-title">Admin Activity Logs</div>
        <div class="page-title-sub">A record of every administrative action taken on the system</div>

        <?php echo alert_box($msg, $msg_type); ?>

        <div class="filter-bar">
            <form action="adminlogs.php" method="get"
                style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; width:100%;">
                <input type="text" name="search" value="<?php echo clean($search); ?>"
                    placeholder="Search admin or details...">
                <select name="action">
                    <option value="">All Actions</option>
                    <option value="LOGIN" <?php if ($action == 'LOGIN')
                        echo 'selected'; ?>>LOGIN</option>
                    <option value="ADD_ROOM" <?php if ($action == 'ADD_ROOM')
                        echo 'selected'; ?>>ADD_ROOM</option>
                    <option value="UPDATE_ROOM" <?php if ($action == 'UPDATE_ROOM')
                        echo 'selected'; ?>>UPDATE_ROOM
                    </option>
                    <option value="DELETE_ROOM" <?php if ($action == 'DELETE_ROOM')
                        echo 'selected'; ?>>DELETE_ROOM
                    </option>
                    <option value="CHECKIN" <?php if ($action == 'CHECKIN')
                        echo 'selected'; ?>>CHECKIN</option>
                    <option value="CHECKOUT" <?php if ($action == 'CHECKOUT')
                        echo 'selected'; ?>>CHECKOUT</option>
                    <option value="CANCEL" <?php if ($action == 'CANCEL')
                        echo 'selected'; ?>>CANCEL</option>
                    <option value="CHANGE_ROLE" <?php if ($action == 'CHANGE_ROLE')
                        echo 'selected'; ?>>CHANGE_ROLE
                    </option>
                    <option value="DELETE_USER" <?php if ($action == 'DELETE_USER')
                        echo 'selected'; ?>>DELETE_USER
                    </option>
                    <option value="CLEAR_LOGS" <?php if ($action == 'CLEAR_LOGS')
                        echo 'selected'; ?>>CLEAR_LOGS</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Search</button>
                <a href="adminlogs.php" class="btn btn-outline btn-sm">Clear Filters</a>
                <a href="adminlogs.php?clear=1" class="btn btn-danger btn-sm" style="margin-left:auto;"
                    onclick="return confirmAction(event, 'This will permanently clear ALL logs. Continue?', true);">Clear All Logs</a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Log ID</th>
                        <th>Date / Time</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows == 0) {
                        echo "<tr><td colspan='5' style='text-align:center; color:var(--text-light);'>No logs found.</td></tr>";
                    }
                    while ($row = $result->fetch_assoc()) {
                        ?>
                        <tr>
                            <td data-label="Log ID">#<?php echo (int) $row['LogID']; ?></td>
                            <td data-label="Date / Time"><?php echo clean($row['CreatedAt']); ?></td>
                            <td data-label="Admin"><?php echo clean($row['AdminUsername']); ?> <span
                                    style="color:var(--text-light); font-size:12px;">(ID
                                    <?php echo (int) $row['AdminID']; ?>)</span></td>
                            <td data-label="Action"><span
                                    class="log-action <?php echo clean($row['Action']); ?>"><?php echo clean($row['Action']); ?></span>
                            </td>
                            <td data-label="Details"><?php echo clean($row['Details']); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <?php
            $extra = "&search=" . urlencode($search) . "&action=" . urlencode($action);
            $pager->render("adminlogs.php", $extra);
            ?>
        </div>

    </div>

    <?php echo site_footer(); ?>


</body>

</html>