<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; 

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Application logic.
$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if ($booking_id <= 0) {
    echo "Invalid Booking ID!";
    exit();
}

// Application logic.
$id_column = 'id';
$check_col = $conn->query("SHOW COLUMNS FROM `bookings` LIKE 'cancel_id'");
if ($check_col && $check_col->num_rows > 0) {
    $id_column = 'booking_id';
}

// Application logic.
$status_column = 'status';
$check_status_col = $conn->query("SHOW COLUMNS FROM `bookings` LIKE 'booking_status'");
if ($check_status_col && $check_status_col->num_rows > 0) {
    $status_column = 'booking_status';
}

// Application logic.
$sql = "UPDATE `bookings` SET `{$status_column}` = 'cancelled' WHERE `{$id_column}` = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $booking_id);
    
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        // Application logic.
        header("Location: profile.php?msg=cancelled");
        exit();
    } else {
        echo "Query Execution Failed: " . $stmt->error;
    }
} else {
    echo "Query Preparation Failed: " . $conn->error;
}

$conn->close();
ob_end_flush();
?>
