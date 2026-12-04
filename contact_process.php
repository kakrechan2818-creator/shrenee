<?php
session_start();
include_once "config.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    header("Location: contact.php?error=" . urlencode("All fields are required."));
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: contact.php?error=" . urlencode("Invalid email address."));
        exit();
    }

    // Application logic.
    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $subject, $message);

    if ($stmt->execute()) {
        $stmt->close();
    header("Location: contact.php?msg=" . urlencode("Your message was sent successfully. Thank you!"));
        exit();
    } else {
        $stmt->close();
    header("Location: contact.php?error=" . urlencode("Could not send your message. Please try again."));
        exit();
    }
} else {
    header("Location: contact.php");
    exit();
}
?>
