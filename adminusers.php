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

$userObj = new User($db);
$adminID = $_SESSION['UserID'];
$adminUN = $_SESSION['Username'];

$msg = "";
$msg_type = "";

// NOTE: this used to "echo" the result directly inside <head>, which
// rendered the message above the page (outside <body>) instead of in
// the page content. It now follows the same $msg/alert pattern as the
// rest of the site.
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $userObj->delete($id);
    $logger->log($adminID, $adminUN, 'DELETE_USER', "Deleted user ID $id");
    $msg = "User deleted.";
    $msg_type = "success";
}

if (isset($_POST['ChangeRole'])) {
    $id = $_POST['hiduserid'];
    $role = $_POST['txtrole'];
    $userObj->changeRole($id, $role);
    $logger->log($adminID, $adminUN, 'CHANGE_ROLE', "Set user ID $id to role '$role'");
    $msg = "Role updated.";
    $msg_type = "success";
}

$search = get_val('search');
$role = get_val('role');

$total = $userObj->countAll($search, $role);
$pager = new Pagination($total, 5);
$result = $userObj->search($search, $role, $pager->start, $pager->perpage);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php echo render_topbar('users'); ?>

    <div class="page">

        <div class="page-title">Manage Users</div>
        <div class="page-title-sub">View accounts, change roles, or remove users</div>

        <?php echo alert_box($msg, $msg_type); ?>

        <div class="filter-bar">
            <form action="adminusers.php" method="get"
                style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; width:100%;">
                <input type="text" name="search" value="<?php echo clean($search); ?>"
                    placeholder="Search by username, name, or email...">
                <select name="role">
                    <option value="">All Roles</option>
                    <option value="guest" <?php if ($role == 'guest')
                        echo 'selected'; ?>>Guest</option>
                    <option value="admin" <?php if ($role == 'admin')
                        echo 'selected'; ?>>Admin</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Search</button>
                <a href="adminusers.php" class="btn btn-outline btn-sm">Clear</a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Contact / Age</th>
                        <th>Role</th>
                        <th>Change Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows == 0) {
                        echo "<tr><td colspan='8' style='text-align:center; color:var(--text-light);'>No users found.</td></tr>";
                    }
                    while ($row = $result->fetch_assoc()) {
                        ?>
                        <tr>
                            <td data-label="ID">#<?php echo (int) $row['UserID']; ?></td>
                            <td data-label="Username"><?php echo clean($row['Username']); ?></td>
                            <td data-label="Full Name"><?php echo clean($row['FullName']); ?></td>
                            <td data-label="Email"><?php echo clean($row['Email']); ?></td>
                            <td data-label="Contact / Age">
                                <?php if (isset($row['Phone']) && $row['Phone'] != ""): ?>
                                    <div>📞 <?php echo clean($row['Phone']); ?></div>
                                <?php endif; ?>
                                <?php if (isset($row['DateOfBirth']) && $row['DateOfBirth'] != ""): ?>
                                    <div class="badge-verified">✓ Age verified
                                        (<?php echo User::calculateAge($row['DateOfBirth']); ?>)</div>
                                <?php elseif (!isset($row['DateOfBirth'])): ?>
                                    <span style="color:var(--text-light); font-size:12px;">&mdash;</span>
                                <?php else: ?>
                                    <span style="color:var(--text-light); font-size:12px;">Not provided</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Role"><span
                                    class="badge-role <?php echo clean($row['Role']); ?>"><?php echo clean($row['Role']); ?></span>
                            </td>
                            <td data-label="Change Role">
                                <form action="adminusers.php" method="post" style="display:flex; gap:6px;">
                                    <input type="hidden" name="hiduserid" value="<?php echo (int) $row['UserID']; ?>">
                                    <select name="txtrole"
                                        style="padding:6px 8px; border:1px solid var(--border); border-radius:6px; font-size:13px;">
                                        <option value="guest" <?php if ($row['Role'] == 'guest')
                                            echo 'selected'; ?>>guest
                                        </option>
                                        <option value="admin" <?php if ($row['Role'] == 'admin')
                                            echo 'selected'; ?>>admin
                                        </option>
                                    </select>
                                    <button type="submit" name="ChangeRole" class="btn btn-outline btn-sm">Save</button>
                                </form>
                            </td>
                            <td data-label="Action">
                                <div class="action-links">
                                    <a href="adminusers.php?delete=<?php echo (int) $row['UserID']; ?>" class="danger"
                                        onclick="return confirmAction(event, 'Delete this user? This cannot be undone.', true)">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <?php
            $extra = "&search=" . urlencode($search) . "&role=" . urlencode($role);
            $pager->render("adminusers.php", $extra);
            ?>
        </div>

    </div>

    <?php echo site_footer(); ?>


</body>

</html>