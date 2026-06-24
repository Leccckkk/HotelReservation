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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php echo render_topbar('faq'); ?>

    <div class="page">
        <div class="faq-container">
            <div class="page-title" style="text-align:center;">Frequently Asked Questions</div>
            <div class="page-title-sub" style="text-align:center; margin-bottom:40px;">Find quick answers about
                bookings, cancellation policies, and hotel services.</div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>What are the check-in and check-out times?</span>
                    <span class="faq-icon">&#10010;</span>
                </div>
                <div class="faq-answer">
                    Standard check-in time starts at <strong>2:00 PM</strong>, and check-out is until <strong>12:00 PM
                        (Noon)</strong>. Early check-in or late check-out is subject to room availability and may incur
                    additional charges.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>What is the cancellation policy for bookings?</span>
                    <span class="faq-icon">&#10010;</span>
                </div>
                <div class="faq-answer">
                    Cancellations requested <strong>24 hours or more</strong> prior to the check-in date will receive a
                    <strong>100% full refund</strong> of payments verified. Cancellations within 24 hours of check-in
                    will be subject to a <strong>1-night penalty fee</strong>. Cancellations require admin review and
                    approval.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>Can I modify my reservation dates?</span>
                    <span class="faq-icon">&#10010;</span>
                </div>
                <div class="faq-answer">
                    Yes! You can modify reservation dates for your booking, provided its status is still
                    <strong>Pending</strong>. You can do this under "My Bookings" by clicking <strong>Modify
                        Dates</strong>. Once checked in or cancelled, dates cannot be changed.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>What payment options do you support?</span>
                    <span class="faq-icon">&#10010;</span>
                </div>
                <div class="faq-answer">
                    We accept <strong>Cash on Check-in</strong>, <strong>GCash</strong>, and <strong>Bank
                        Transfer</strong>. For GCash and Bank Transfer options, you must upload a copy of your transfer
                    receipt when placing a booking for payment verification.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>Are room rates inclusive of breakfast?</span>
                    <span class="faq-icon">&#10010;</span>
                </div>
                <div class="faq-answer">
                    We offer standard rates and breakfast-inclusive options depending on the room package selected.
                    Complimentary High-Speed WiFi and Free Parking are included in all reservations.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>Are pets allowed in the rooms?</span>
                    <span class="faq-icon">&#10010;</span>
                </div>
                <div class="faq-answer">
                    To maintain a clean and allergen-free environment for all our guests, pets are generally not allowed
                    inside the rooms, except for certified service animals with pre-clearance from our management.
                </div>
            </div>
        </div>
    </div>

    <?php echo site_footer(); ?>

    <script>
        document.querySelectorAll('.faq-question').forEach(item => {
            item.addEventListener('click', () => {
                const parent = item.parentElement;
                parent.classList.toggle('active');
            });
        });
    </script>
</body>

</html>