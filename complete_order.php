<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "db.php"; // Application logic.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $pay_method = $_POST['pay_method'] ?? 'online';

    if ($order_id == 0) {
        header("Location: food.php?error=" . urlencode("Invalid Order ID."));
        exit();
    }

    // Application logic.
    $stmt = $conn->prepare("UPDATE food_orders SET status = 'Completed' WHERE id = ?");
    
    if ($stmt) {
        $stmt->bind_param("i", $order_id);
        if ($stmt->execute()) {
            $stmt->close();
            
            // Application logic.
            header("Location: food.php?success=" . urlencode("Payment Successful! Your food order (#" . $order_id . ") has been placed successfully via " . strtoupper(str_replace('_', ' ', $pay_method)) . "."));
            exit();
        } else {
            echo "Execute Error: " . $stmt->error;
        }
    } else {
        echo "Prepare Error: " . $conn->error;
    }
} else {
    header("Location: food.php");
    exit();
}
?>	
