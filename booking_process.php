<?php
session_start();
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $user_id         = $_SESSION['user_id'] ?? 0;
    $name            = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email           = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone           = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $room            = isset($_POST['room']) ? trim($_POST['room']) : '';
    $check_in        = isset($_POST['check_in']) ? trim($_POST['check_in']) : '';
    $check_out       = isset($_POST['check_out']) ? trim($_POST['check_out']) : '';
    $adults          = isset($_POST['adults']) ? intval($_POST['adults']) : 1;
    $children        = isset($_POST['children']) ? intval($_POST['children']) : 0;
    $promo_code      = isset($_POST['promo_code']) ? trim($_POST['promo_code']) : NULL;
    $special_request = isset($_POST['special_request']) ? trim($_POST['special_request']) : NULL;

    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($room) || empty($check_in) || empty($check_out)) {
    header("Location: booking.php?error=" . urlencode("Please fill in all required fields."));
        exit();
    }

    $today = date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_in) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_out) || $check_in < $today) {
        header("Location: booking.php?error=" . urlencode("Past or invalid check-in dates cannot be booked."));
        exit();
    }
    if ($check_in >= $check_out) {
        header("Location: booking.php?error=" . urlencode("The check-out date must be after the check-in date."));
        exit();
    }

    // Application logic.
    $room_prices = [
        'Deluxe Room' => 2500,
        'Super Deluxe Room' => 3800,
        'Executive Suite' => 5500,
        'Presidential Suite' => 9000
    ];

    $price_per_night = $room_prices[$room] ?? 2500;
    
    $checkin_date = new DateTime($check_in);
    $checkout_date = new DateTime($check_out);
    $nights = $checkin_date->diff($checkout_date)->days;
    if ($nights <= 0) $nights = 1;

    $total_price = $price_per_night * $nights;

    // Application logic.
    if (!empty($promo_code) && strtoupper($promo_code) === 'ROYAL10') {
        $total_price = $total_price * 0.90;
    }

    // Application logic.
    $sql = "INSERT INTO bookings (user_id, name, email, phone, room, check_in, check_out, adults, children, total_price, promo_code, special_request, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "issssssiidss", 
            $user_id, 
            $name, 
            $email, 
            $phone, 
            $room, 
            $check_in, 
            $check_out, 
            $adults, 
            $children, 
            $total_price, 
            $promo_code, 
            $special_request
        );

        if (mysqli_stmt_execute($stmt)) {
            $booking_id = mysqli_stmt_insert_id($stmt);
            mysqli_stmt_close($stmt);
    header("Location: booking.php?success=" . urlencode("Your room booking #" . $booking_id . " was completed successfully!"));
            exit();
        } else {
            mysqli_stmt_close($stmt);
    header("Location: booking.php?error=" . urlencode("An error occurred while saving the booking."));
            exit();
        }
    } else {
    header("Location: booking.php?error=" . urlencode("There was a database query error."));
        exit();
    }

} else {
    header("Location: booking.php");
    exit();
}
?>
