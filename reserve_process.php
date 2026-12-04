<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: login.php?error=" . urlencode("Please log in to make a booking."));
    exit();
}

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $user_id         = (int)$_SESSION['user_id'];
    
    // Application logic.
    $user_check = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $user_check->bind_param("i", $user_id);
    $user_check->execute();
    $user_res = $user_check->get_result();

    if ($user_res->num_rows === 0) {
        $user_check->close();
        $conn->close();
        session_destroy(); 
        header("Location: login.php?error=" . urlencode("Your account is not valid. Please log in again."));
        exit();
    }
    $user_check->close();

    // Application logic.
    $name             = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $room_type_val    = trim($_POST['room'] ?? ''); // Application logic.
    $check_in         = trim($_POST['check_in'] ?? '');
    $check_out        = trim($_POST['check_out'] ?? '');
    $adults           = (int)($_POST['adults'] ?? 1);
    $children         = (int)($_POST['children'] ?? 0);
    $total_price      = (float)($_POST['total_price_calculated'] ?? 0);
    $promo_code       = trim($_POST['promo_code'] ?? '');
    $special_request  = trim($_POST['special_request'] ?? '');
    $status           = 'pending';

    // Application logic.
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        header('Location: reserve.php?error=' . urlencode('Please enter a valid 10-digit phone number.'));
        exit();
    }

    if (empty($name) || empty($email) || empty($phone) || empty($check_in) || empty($check_out)) {
        header("Location: reserve.php?error=" . urlencode("Please fill in all required fields."));
        exit();
    }

    $today = date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_in) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_out) || $check_in < $today) {
        header("Location: reserve.php?error=" . urlencode("Past or invalid check-in dates cannot be booked."));
        exit();
    }

    if ($check_in >= $check_out) {
        header("Location: reserve.php?error=" . urlencode("The check-out date must be after the check-in date."));
        exit();
    }

    // Application logic.
    $sql = "INSERT INTO bookings (user_id, name, email, phone, room_type, check_in, check_out, adults, children, total_price, promo_code, special_request, status, created_at)  
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        // bind_param: i (user_id), s (name), s (email), s (phone), s (room_type), s (check_in), s (check_out), i (adults), i (children), d (total_price), s (promo_code), s (special_request), s (status)
        $stmt->bind_param(
            "issssssiidsss",  
            $user_id,  
            $name,  
            $email,  
            $phone,  
            $room_type_val,  
            $check_in,  
            $check_out,  
            $adults,  
            $children,  
            $total_price,  
            $promo_code,  
            $special_request,  
            $status
        );

        if ($stmt->execute()) {
            $booking_id = $stmt->insert_id;
            $stmt->close();
            $conn->close();

            header("Location: payment.php?booking_id=" . $booking_id);
            exit();
        } else {
            $error = $stmt->error;
            $stmt->close();
            $conn->close();
            header("Location: reserve.php?error=" . urlencode("Booking error: " . $error));
            exit();
        }
    } else {
        $conn->close();
        header("Location: reserve.php?error=" . urlencode("The database query could not be processed: " . $conn->error));
        exit();
    }

} else {
    header("Location: reserve.php");
    exit();
}
ob_end_flush();
?>
