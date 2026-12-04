<?php
ob_start();
session_start();

if (!isset($_SESSION['user_id']) && !isset($_SESSION['id']) && !isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; 

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Database Connection Error");
}

$user_id = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id > 0 && $user_id > 0) {
    // Query to delete the order (Alternatively, you can use an UPDATE query to change the status to 'Cancelled' if you prefer)
    $stmt = $conn->prepare("DELETE FROM food_orders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    
    if ($stmt->execute()) {
    header("Location: food_orders.php?success=" . urlencode("The order was cancelled successfully."));
    } else {
    header("Location: food_orders.php?error=" . urlencode("Could not cancel the order."));
    }
    $stmt->close();
} else {
    header("Location: food_orders.php");
}

$conn->close();
ob_end_flush();
?>
