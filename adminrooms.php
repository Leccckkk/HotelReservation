<html>

<head>
    <title>Manage Rooms - Grand Reserve</title>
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
    $adminID = $_SESSION['UserID'];
    $adminUN = $_SESSION['Username'];

    $msg = "";
    $msg_type = "";

    if (isset($_POST['AddRoom'])) {
        $no = $_POST['txtroomno'];
        $type = $_POST['txttype'];
        $price = $_POST['txtprice'];
        if ($no == "" || $type == "" || $price == "") {
            $msg = "All fields are required.";
            $msg_type = "error";
        } else if (!is_numeric($price) || (float) $price <= 0) {
            $msg = "Price must be a positive number.";
            $msg_type = "error";
        } else {
            $imagePath = null;
            if (isset($_FILES['fileimage']) && $_FILES['fileimage']['name'] != "") {
                $allowedImg = array("jpg", "jpeg", "png", "webp");
                $imgExt = strtolower(pathinfo($_FILES['fileimage']['name'], PATHINFO_EXTENSION));
                if (in_array($imgExt, $allowedImg) && $_FILES['fileimage']['size'] <= 5 * 1024 * 1024) {
                    $imgName = time() . "_room_" . $_FILES['fileimage']['name'];
                    $imagePath = "uploads/rooms/" . $imgName;
                    move_uploaded_file($_FILES['fileimage']['tmp_name'], $imagePath);
                }
            }

            if ($roomObj->add($no, $type, $price, $imagePath)) {
                $logger->log($adminID, $adminUN, 'ADD_ROOM', "Added room $no ($type)");
                $msg = "Room added successfully.";
                $msg_type = "success";
            } else {
                $msg = "Error: " . $db->lastError();
                $msg_type = "error";
            }
        }
    }

    if (isset($_POST['UpdateRoom'])) {
        $id = $_POST['hidroomid'];
        $no = $_POST['txtroomno'];
        $type = $_POST['txttype'];
        $price = $_POST['txtprice'];
        $status = $_POST['txtstatus'];

        if (!is_numeric($price) || (float) $price <= 0) {
            $msg = "Price must be a positive number.";
            $msg_type = "error";
        } else {
            $imagePath = null;
            if (isset($_FILES['fileimage']) && $_FILES['fileimage']['name'] != "") {
                $allowedImg = array("jpg", "jpeg", "png", "webp");
                $imgExt = strtolower(pathinfo($_FILES['fileimage']['name'], PATHINFO_EXTENSION));
                if (in_array($imgExt, $allowedImg) && $_FILES['fileimage']['size'] <= 5 * 1024 * 1024) {
                    $imgName = time() . "_room_" . $_FILES['fileimage']['name'];
                    $imagePath = "uploads/rooms/" . $imgName;
                    move_uploaded_file($_FILES['fileimage']['tmp_name'], $imagePath);
                }
            }

            if ($roomObj->update($id, $no, $type, $price, $status, $imagePath)) {
                $logger->log($adminID, $adminUN, 'UPDATE_ROOM', "Updated room ID $id ($no)");
                $msg = "Room updated successfully.";
                $msg_type = "success";
            } else {
                $msg = "Error: " . $db->lastError();
                $msg_type = "error";
            }
        }
    }

    if (isset($_GET['delete'])) {
        $id = $_GET['delete'];
        $roomObj->delete($id);
        $logger->log($adminID, $adminUN, 'DELETE_ROOM', "Deleted room ID $id");
        $msg = "Room deleted.";
        $msg_type = "success";
    }

    $edit = null;
    if (get_val('edit') != "") {
        $edit = $roomObj->getById(get_val('edit'));
    }

    $search = get_val('search');
    $status = get_val('status');

    $total = $roomObj->countAll($search, "", $status);
    $pager = new Pagination($total, 5);
    $result = $roomObj->search($search, "", $status, $pager->start, $pager->perpage);
    ?>
</head>

<body>

    <?php echo render_topbar('rooms'); ?>

    <div class="page">

        <div class="page-title">Manage Rooms</div>
        <div class="page-title-sub">Add, edit, or remove hotel rooms</div>

        <?php echo alert_box($msg, $msg_type); ?>

        <div class="admin-grid-layout">

            <div class="form-card">
                <?php if ($edit == null): ?>
                    <div class="form-card-title">Add New Room</div>
                    <div class="form-card-sub">Fill in the details below</div>
                    <form action="adminrooms.php" method="post" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Room Number</label>
                            <input type="text" name="txtroomno" placeholder="e.g. 101">
                        </div>
                        <div class="form-group">
                            <label>Room Type</label>
                            <input type="text" name="txttype" placeholder="Single / Double / Suite">
                        </div>
                        <div class="form-group">
                            <label>Price per Night (₱)</label>
                            <input type="text" name="txtprice" placeholder="e.g. 2500">
                        </div>
                        <div class="form-group">
                            <label>Room Photo <span
                                    style="color:var(--text-light); font-weight:400;">(optional)</span></label>
                            <div class="upload-area">
                                <input type="file" name="fileimage" accept=".jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="field-hint">JPG, PNG, or WEBP &middot; max 5MB. Leave blank to show a placeholder.
                            </div>
                        </div>
                        <button type="submit" name="AddRoom" class="btn btn-primary"
                            style="width:100%; justify-content:center;">Add Room</button>
                    </form>

                <?php else: ?>
                    <div class="form-card-title">Edit Room</div>
                    <div class="form-card-sub">Update room details</div>
                    <form action="adminrooms.php" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="hidroomid" value="<?php echo clean($edit['RoomID']); ?>">
                        <div class="form-group">
                            <label>Room Number</label>
                            <input type="text" name="txtroomno" value="<?php echo clean($edit['RoomNumber']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Room Type</label>
                            <input type="text" name="txttype" value="<?php echo clean($edit['RoomType']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Price per Night (₱)</label>
                            <input type="text" name="txtprice" value="<?php echo clean($edit['Price']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="txtstatus">
                                <option value="available" <?php if ($edit['Status'] == 'available')
                                    echo 'selected'; ?>>
                                    Available</option>
                                <option value="reserved" <?php if ($edit['Status'] == 'reserved')
                                    echo 'selected'; ?>>Reserved
                                </option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Room Photo <span
                                    style="color:var(--text-light); font-weight:400;">(optional)</span></label>
                            <div
                                style="width:100%; height:100px; border-radius:var(--radius-sm); overflow:hidden; margin-bottom:8px;">
                                <?php echo room_image($edit['ImagePath'], $edit['RoomNumber'], '100px', '&#127968;', $edit['RoomType']); ?>
                            </div>
                            <div class="upload-area">
                                <input type="file" name="fileimage" accept=".jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="field-hint">Upload a new photo to replace the current one, or leave blank to keep
                                it.</div>
                        </div>
                        <div style="display:flex; gap:10px;">
                            <button type="submit" name="UpdateRoom" class="btn btn-primary"
                                style="flex:1; justify-content:center;">Update Room</button>
                            <a href="adminrooms.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <div>
                <div class="filter-bar" style="margin-bottom:16px;">
                    <form action="adminrooms.php" method="get"
                        style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; width:100%;">
                        <input type="text" name="search" value="<?php echo clean($search); ?>"
                            placeholder="Search rooms...">
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="available" <?php if ($status == 'available')
                                echo 'selected'; ?>>Available
                            </option>
                            <option value="reserved" <?php if ($status == 'reserved')
                                echo 'selected'; ?>>Reserved
                            </option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Search</button>
                        <a href="adminrooms.php" class="btn btn-outline btn-sm">Clear</a>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>ID</th>
                                <th>Room No.</th>
                                <th>Type</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result->num_rows == 0) {
                                echo "<tr><td colspan='7' style='text-align:center; color:var(--text-light);'>No rooms found.</td></tr>";
                            }
                            while ($row = $result->fetch_assoc()) {
                                ?>
                                <tr>
                                    <td data-label="Photo">
                                        <div style="width:56px; height:42px; border-radius:6px; overflow:hidden;">
                                            <?php echo room_image($row['ImagePath'], $row['RoomNumber'], '42px', '&#127968;', $row['RoomType']); ?>
                                        </div>
                                    </td>
                                    <td data-label="ID">#<?php echo $row['RoomID']; ?></td>
                                    <td data-label="Room No."><?php echo clean($row['RoomNumber']); ?></td>
                                    <td data-label="Type"><?php echo clean($row['RoomType']); ?></td>
                                    <td data-label="Price"><?php echo fmt_price($row['Price']); ?></td>
                                    <td data-label="Status"><span
                                            class="tag status-<?php echo $row['Status']; ?>"><?php echo clean(ucfirst($row['Status'])); ?></span>
                                    </td>
                                    <td data-label="Actions">
                                        <div class="action-links">
                                            <a href="adminrooms.php?edit=<?php echo $row['RoomID']; ?>">Edit</a>
                                            <a href="adminrooms.php?delete=<?php echo $row['RoomID']; ?>" class="danger"
                                                onclick="return confirmAction(event, 'Delete this room?', true)">Delete</a>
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
                    $pager->render("adminrooms.php", $extra);
                    ?>
                </div>
            </div>
        </div>

    </div>

    <?php echo site_footer(); ?>


</body>

</html>