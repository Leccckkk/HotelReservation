<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Rooms - Grand Reserve</title>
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

    $search = get_val('search');
    $type = get_val('type');
    $status = get_val('status');
    $minPrice = get_val('min_price');
    $maxPrice = get_val('max_price');
    $sort = get_val('sort');

    $room = new Room($db);
    $total = $room->countAll($search, $type, $status, $minPrice, $maxPrice);
    $pager = new Pagination($total, 6);
    $result = $room->search($search, $type, $status, $pager->start, $pager->perpage, $minPrice, $maxPrice, $sort);
    ?>
</head>

<body>

    <?php echo render_topbar('rooms'); ?>

    <div class="hero" style="background-image:linear-gradient(135deg, rgba(26,58,46,0.93) 0%, rgba(45,90,69,0.86) 55%, rgba(74,154,116,0.6) 100%), url('images/hotel.png'); background-size:cover; background-position:center;">
        <div class="hero-title">Find Your Perfect Room</div>
        <div class="hero-sub">Browse our selection of available rooms</div>

        <form action="rooms.php" method="get">
            <div class="search-bar">
                <input type="text" name="search" value="<?php echo clean($search); ?>"
                    placeholder="Search by room number or type...">
                <div class="divider"></div>
                <select name="type">
                    <option value="">All Types</option>
                    <option value="Single" <?php if ($type == 'Single')
                        echo 'selected'; ?>>Single</option>
                    <option value="Double" <?php if ($type == 'Double')
                        echo 'selected'; ?>>Double</option>
                    <option value="Suite" <?php if ($type == 'Suite')
                        echo 'selected'; ?>>Suite</option>
                    <option value="Deluxe" <?php if ($type == 'Deluxe')
                        echo 'selected'; ?>>Deluxe</option>
                    <option value="Family" <?php if ($type == 'Family')
                        echo 'selected'; ?>>Family</option>
                    <option value="Penthouse" <?php if ($type == 'Penthouse')
                        echo 'selected'; ?>>Penthouse</option>
                    <option value="Executive" <?php if ($type == 'Executive')
                        echo 'selected'; ?>>Executive</option>
                </select>
                <div class="divider"></div>
                <select name="status">
                    <option value="">All Status</option>
                    <option value="available" <?php if ($status == 'available')
                        echo 'selected'; ?>>Available</option>
                    <option value="reserved" <?php if ($status == 'reserved')
                        echo 'selected'; ?>>Reserved</option>
                </select>
                <button type="submit" class="btn-search">&#128269; Search</button>
            </div>

            <div class="filter-bar" style="max-width:650px; margin:14px auto 0; background:rgba(255,255,255,0.97);">

                <div class="price-filter">
                    <label>Price Range</label>

                    <div class="range-values">
                        <span id="minPriceValue">
                            ₱<?php echo number_format($minPrice != '' ? $minPrice : 1000); ?>
                        </span>

                        <span id="maxPriceValue">
                            ₱<?php echo number_format($maxPrice != '' ? $maxPrice : 20000); ?>
                        </span>
                    </div>

                    <div class="range-slider">
                        <input
                            type="range"
                            id="minPrice"
                            name="min_price"
                            min="1000"
                            max="20000"
                            step="500"
                            value="<?php echo $minPrice != '' ? $minPrice : 1000; ?>">

                        <input
                            type="range"
                            id="maxPrice"
                            name="max_price"
                            min="1000"
                            max="20000"
                            step="500"
                            value="<?php echo $maxPrice != '' ? $maxPrice : 20000; ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-outline btn-sm">
                    Apply Filters
                </button>

            </div>
        </form>
    </div>

    <div class="page">

        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:24px;">
            <div>
                <div class="page-title">Available Rooms</div>
                <div class="page-title-sub"><?php echo $total; ?> room<?php echo $total != 1 ? 's' : ''; ?> found</div>
            </div>
            <?php if ($search != "" || $type != "" || $status != "" || $minPrice != "" || $maxPrice != "" || $sort != ""): ?>
                <a href="rooms.php" class="btn btn-outline btn-sm">Clear Filters</a>
            <?php endif; ?>
        </div>

        <div class="card-grid">
            <?php
            $room_icons = [
                'Single' => '🛏️',
                'Double' => '🛏️',
                'Suite' => '🏨',
                'Deluxe' => '✨',
                'Family' => '👨‍👩‍👧‍👦',
                'Executive' => '💼',
                'Penthouse' => '🏙️'
            ];
            if ($result->num_rows == 0) {
                echo "<div class='empty-state' style='grid-column:1/-1;'><div class='empty-state-icon'>&#128269;</div>No rooms found matching your search.</div>";
            }
            while ($row = $result->fetch_assoc()) {
                $icon = isset($room_icons[$row['RoomType']]) ? $room_icons[$row['RoomType']] : '🏨';
                $badge_class = $row['Status'] == 'available' ? 'available' : 'reserved';
                
                $room_descs = [
                    'Single' => 'Our Single Rooms offer a comfortable bed, a private bathroom, and a work desk, all within a smart compact layout.',
                    'Double' => 'Double Rooms feature two comfortable beds, with extra room to move and unwind.',
                    'Deluxe' => 'Our Deluxe Rooms add upgraded furnishings and a larger bathroom, set in a quiet corner away from the main hallway traffic.',
                    'Suite' => 'Suites include a distinct living area separate from the bedroom, perfect for entertaining guests or simply having more breathing room.',
                    'Family' => 'Family Rooms are designed with extra beds and floor space to comfortably fit parents and children together.',
                    'Executive' => 'Executive Rooms come with a dedicated work desk and a quiet workspace area near the lobby.',
                    'Penthouse' => 'Located on our top wing, the Penthouse offers the highest level of comfort at Grand Reserve, with a private terrace and a full living and dining area.'
                ];
                $info = ['desc' => isset($room_descs[$row['RoomType']]) ? $room_descs[$row['RoomType']] : ''];
                ?>
                <div class="card">
                    <div class="card-img" style="position:relative; padding:0; overflow:hidden;">
                        <?php echo room_image($row['ImagePath'], $row['RoomNumber'], '180px', $icon, $row['RoomType']); ?>
                        <div class="card-badge <?php echo $badge_class; ?>"><?php echo clean(ucfirst($row['Status'])); ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="card-location">&#128205; Grand Reserve Hotel</div>
                        <div class="card-title">Room <?php echo $row['RoomNumber']; ?></div>
                        <div class="card-meta">
                            <div class="card-meta-item">🏠 <?php echo $row['RoomType']; ?></div>
                        </div>
                        <?php if (!empty($info['desc'])): ?>
                            <div style="font-size:13px; color:var(--text-light); line-height:1.6; margin-bottom:10px;">
                                <?php echo $info['desc']; ?>
                            </div>
                        <?php endif; ?>
                        <div class="card-footer">
                            <div class="card-price">
                                <?php echo fmt_price($row['Price']); ?>
                                <span>/ night</span>
                            </div>
                            <?php if ($row['Status'] == 'available'): ?>
                                <a href="reserve.php?roomid=<?php echo $row['RoomID']; ?>"
                                    class="btn btn-primary btn-sm">Reserve &rarr;</a>
                            <?php else: ?>
                                <span style="font-size:13px; color:var(--text-light);">Unavailable</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <div class="pagination">
            <?php
            $extra = "&search=" . urlencode($search)
                . "&type=" . urlencode($type)
                . "&status=" . urlencode($status)
                . "&min_price=" . urlencode($minPrice)
                . "&max_price=" . urlencode($maxPrice)
                . "&sort=" . urlencode($sort);

            $pager->render("rooms.php", $extra);
            ?>
        </div>

    </div>

    <?php echo site_footer(); ?>

<script>
const minSlider = document.getElementById("minPrice");
const maxSlider = document.getElementById("maxPrice");

const minValue = document.getElementById("minPriceValue");
const maxValue = document.getElementById("maxPriceValue");

function updateRange() {
    let min = parseInt(minSlider.value);
    let max = parseInt(maxSlider.value);

    if (min > max) {
        minSlider.value = max;
        min = max;
    }

    minValue.textContent = "₱" + min.toLocaleString();
    maxValue.textContent = "₱" + max.toLocaleString();
}

minSlider.addEventListener("input", updateRange);
maxSlider.addEventListener("input", updateRange);

updateRange();
</script>

</body>

</html>