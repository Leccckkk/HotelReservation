<?php
require_once "classes/database.php";
require_once "classes/auth.php";
require_once "classes/user.php";
require_once "classes/room.php";
require_once "classes/booking.php";
require_once "classes/mailer.php";
require_once "classes/pagination.php";
require_once "classes/adminlogger.php";
if (isset($_SESSION['Username'])) {
    if ($_SESSION['Role'] == 'admin') {
        header("Location:admindashboard.php");
    } else {
        header("Location:rooms.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grand Reserve Hotel</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            height: 100vh;
            overflow: hidden;
            font-family: 'Playfair Display', Georgia, serif;
        }

        .splash {
            position: relative;
            width: 100%;
            height: 100vh;
            background: url('images/grandreserve2.png') center center / cover no-repeat;;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            padding-bottom: 80px;
        }

        .splash-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                to bottom,
                rgba(0, 0, 0, 0.10) 0%,
                rgba(0, 0, 0, 0.15) 40%,
                rgba(0, 0, 0, 0.65) 100%
            );
        }

        .splash-content {
            position: relative;
            z-index: 2;
            text-align: center;
        }

        .splash-tagline {
            font-family: Georgia, serif;
            font-size: 13px;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.70);
            margin-bottom: 10px;
            font-weight: 400;
        }

        .splash-sub {
            font-family: Georgia, serif;
            font-size: 17px;
            color: rgba(255, 255, 255, 0.80);
            margin-bottom: 40px;
            font-style: italic;
            font-weight: 400;
        }

        .splash-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .splash-btn-primary {
            background: #fff;
            color: #1a3a2e;
            padding: 14px 36px;
            border-radius: 50px;
            font-family: Georgia, serif;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            letter-spacing: 0.5px;
            transition: background 0.2s, color 0.2s;
        }

        .splash-btn-primary:hover {
            background: #e8f2ed;
        }

        .splash-btn-outline {
            border: 1.5px solid rgba(255, 255, 255, 0.75);
            color: #fff;
            padding: 14px 36px;
            border-radius: 50px;
            font-family: Georgia, serif;
            font-size: 15px;
            font-weight: 400;
            text-decoration: none;
            letter-spacing: 0.5px;
            transition: border-color 0.2s, background 0.2s;
        }

        .splash-btn-outline:hover {
            border-color: #fff;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }

        .splash-btn-ghost {
            color: rgba(255, 255, 255, 0.60);
            padding: 14px 28px;
            font-family: Georgia, serif;
            font-size: 14px;
            font-weight: 400;
            text-decoration: none;
            letter-spacing: 0.3px;
            transition: color 0.2s;
            border-radius: 50px;
        }

        .splash-btn-ghost:hover {
            color: #fff;
        }

        .splash-footer {
            position: absolute;
            bottom: 24px;
            left: 0;
            right: 0;
            text-align: center;
            font-family: Georgia, serif;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.35);
            letter-spacing: 1px;
            z-index: 2;
        }

        @media (max-width: 480px) {
            .splash { padding-bottom: 60px; }
            .splash-btn-primary,
            .splash-btn-outline,
            .splash-btn-ghost {
                padding: 12px 26px;
                font-size: 14px;
            }
            .splash-sub { font-size: 14px; margin-bottom: 28px; }
        }
    </style>
</head>
<body>

<div class="splash">
    <div class="splash-overlay"></div>

    <div class="splash-content">
        <div class="splash-tagline">Est. 1978 | Valenzuela City, Philippines</div>
        <div class="splash-sub">Warm Filipino hospitality for over four decades</div>

        <div class="splash-buttons">
            <a href="register.php" class="splash-btn-primary">Book Your Stay</a>
            <a href="login.php" class="splash-btn-outline">Sign In</a>
            <a href="home.php" class="splash-btn-ghost">Learn More &rarr;</a>
        </div>
    </div>

    <div class="splash-footer">
        &copy; <?php echo date('Y'); ?> Grand Reserve Hotel | All rights reserved
    </div>
</div>

</body>
</html>