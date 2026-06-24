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

$code = isset($_GET['code']) ? trim($_GET['code']) : "";
$response = ['valid' => false];

if ($code !== "") {
    $codeEsc = $db->escape($code);
    $sql = "SELECT * FROM promo_codes WHERE Code = '$codeEsc' AND Active = 1 LIMIT 1";
    $result = $db->query($sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $response = [
            'valid' => true,
            'code' => $row['Code'],
            'discount' => (int) $row['DiscountPercent']
        ];
    }
}

echo json_encode($response);
