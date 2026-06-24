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
header('Content-Type: application/json');

$roomid = isset($_GET['roomid']) ? (int) $_GET['roomid'] : 0;
$excludeBookingID = isset($_GET['exclude_booking_id']) ? (int) $_GET['exclude_booking_id'] : 0;

$booked_dates = [];

if ($roomid > 0) {
    $roomidEsc = $db->escape($roomid);
    $excludeBookingIDEsc = $db->escape($excludeBookingID);

    $sql = "SELECT CheckInDate, CheckOutDate FROM bookings 
            WHERE RoomID = '$roomidEsc' 
            AND Status != 'cancelled' 
            AND BookingID != '$excludeBookingIDEsc'";
    $result = $db->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $start = new DateTime($row['CheckInDate']);
            $end = new DateTime($row['CheckOutDate']);

            // Loop through each day from check-in up to (but not including) check-out
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($start, $interval, $end);

            foreach ($period as $date) {
                $booked_dates[] = $date->format('Y-m-d');
            }
        }
    }
}

// Return list of dates, sorted and unique
$booked_dates = array_values(array_unique($booked_dates));
sort($booked_dates);

echo json_encode($booked_dates);
