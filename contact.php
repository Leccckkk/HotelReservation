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

$msg = "";
$msg_type = "";

if (isset($_POST['SubmitContact'])) {
    $name = clean($_POST['txtname']);
    $email = clean($_POST['txtemail']);
    $subject = clean($_POST['txtsubject']);
    $message = clean($_POST['txtmessage']);

    if ($name == "" || $email == "" || $subject == "" || $message == "") {
        $msg = "All fields are required.";
        $msg_type = "error";
    } else if (!valid_email($email)) {
        $msg = "Please enter a valid email address.";
        $msg_type = "error";
    } else {
        $nameEsc = $db->escape($name);
        $emailEsc = $db->escape($email);
        $subjEsc = $db->escape($subject);
        $msgEsc = $db->escape($message);

        $sql = "INSERT INTO support_messages (Name, Email, Subject, Message)
                VALUES ('$nameEsc', '$emailEsc', '$subjEsc', '$msgEsc')";

        if ($db->query($sql)) {
            $msg = "Thank you! Your message has been sent. We will get back to you shortly.";
            $msg_type = "success";
            $logger->log(0, 'System', 'SUPPORT_MESSAGE', "Support message sent by $name ($email)");
            $name = $email = $subject = $message = "";
        } else {
            $msg = "Error sending message: " . $db->lastError();
            $msg_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Grand Reserve</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php echo render_topbar('contact'); ?>

    <div class="page">
        <div class="faq-container">
            <div class="page-title" style="text-align:center;">Contact Us</div>
            <div class="page-title-sub" style="text-align:center; margin-bottom:40px;">Have questions or need
                assistance? Send us a message and our team will get in touch.</div>

            <?php echo alert_box($msg, $msg_type); ?>

            <div class="form-card" style="max-width: 600px; margin: 0 auto;">
                <div class="form-card-title">Send a Message</div>
                <form action="contact.php" method="post" autocomplete="off">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="txtname" placeholder="Your name"
                            value="<?php echo isset($name) ? clean($name) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="txtemail" placeholder="you@email.com"
                            value="<?php echo isset($email) ? clean($email) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="txtsubject" placeholder="What is this inquiry about?"
                            value="<?php echo isset($subject) ? clean($subject) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="txtmessage" rows="5"
                            placeholder="Write your message here..."><?php echo isset($message) ? clean($message) : ''; ?></textarea>
                    </div>

                    <div class="form-footer" style="margin-top:20px;">
                        <button type="submit" name="SubmitContact" class="btn btn-primary"
                            style="width:100%; justify-content:center;">Submit Inquiry</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php echo site_footer(); ?>
</body>

</html>