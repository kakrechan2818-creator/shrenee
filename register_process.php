<?php
// Application logic.
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
if (file_exists('config.php')) {
    require_once 'config.php';
} else {
    die("Error: config.php was not found.");
}

// Application logic.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit();
}

// Application logic.
$name             = trim($_POST['name'] ?? '');
$email            = trim($_POST['email'] ?? '');
$phone            = trim($_POST['phone'] ?? '');
$password         = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// Application logic.
if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
    header("Location: register.php?error=" . urlencode("Please fill in all required fields."));
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: register.php?error=" . urlencode("Please enter a valid email address."));
    exit();
}

if ($password !== $confirm_password) {
    header("Location: register.php?error=" . urlencode("The password and confirmation do not match."));
    exit();
}

if (strlen($password) < 6) {
    header("Location: register.php?error=" . urlencode("The password must be at least 6 characters long."));
    exit();
}

try {
    // Application logic.
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result && $check_result->num_rows > 0) {
    header("Location: register.php?error=" . urlencode("This email address is already registered. Please log in."));
        exit();
    }
    $check_stmt->close();

    // Application logic.
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $role = 'user'; // Application logic.

    // Application logic.
    $insert_stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
    $insert_stmt->bind_param("sssss", $name, $email, $phone, $hashed_password, $role);

    if ($insert_stmt->execute()) {
        $insert_stmt->close();
        $conn->close();

        // Application logic.
    header("Location: login.php?message=" . urlencode("Registration successful! You can now log in."));
        exit();
    } else {
        throw new Exception("User Insert Error: " . $conn->error);
    }

} catch (Exception $e) {
    header("Location: register.php?error=" . urlencode("A technical error occurred during registration. Please try again."));
    exit();
}
?>
