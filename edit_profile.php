<?php
session_start();
ob_start();

// Redirect to login page if user is not authenticated
if (!isset($_SESSION['user_id']) && !isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

// Database Connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$message = "";

// 1. Logic to update user profile details and profile picture
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // 1.1 Update text fields in database
    $stmt_info = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
    if ($stmt_info) {
        $stmt_info->bind_param("sssi", $name, $email, $phone, $user_id);
        $stmt_info->execute();
        $stmt_info->close();
    }

    // Update Session variables
    $_SESSION['user_name']  = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_phone'] = $phone;

    // 1.2 Upload image if a new photo is selected
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
        $file = $_FILES['profile_pic'];
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $upload_dir = 'uploads/';
            
            // Automatically create directory if it does not exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Generate a unique filename to prevent overwriting
            $new_name = "profile_" . $user_id . "_" . time() . "." . $ext;
            $upload_path = $upload_dir . $new_name;

            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Update profile picture path in database
                $stmt_pic = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
                $stmt_pic->bind_param("si", $upload_path, $user_id);
                $stmt_pic->execute();
                $stmt_pic->close();
            }
        }
    }

    // Success Thai Gaya Pachi Direct profile.php Ma Redirect Karva Mate
    header("Location: profile.php");
    exit();
}

// 2. Fetch updated user details from database
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile - ShreNee</title>
    <style>
        body { background-color: #0b0c10; color: #fff; font-family: sans-serif; }
        .edit-container { max-width: 500px; margin: 40px auto; background: rgba(20, 20, 20, 0.9); border: 1px solid rgba(212, 175, 55, 0.3); padding: 30px; border-radius: 12px; text-align: center; }
        h2 { color: #d4af37; margin-bottom: 20px; }
        .current-img { width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 2px solid #d4af37; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; text-align: left; }
        .form-group label { display: block; color: #d4af37; font-size: 0.85rem; margin-bottom: 5px; }
        .form-group input { width: 100%; padding: 10px; border-radius: 6px; border: 1px solid rgba(212, 175, 55, 0.4); background: #121212; color: #fff; box-sizing: border-box; }
        input[type="file"] { margin: 10px 0; color: #ccc; width: 100%; }
        .btn-submit { background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); color: #000; padding: 12px 24px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; width: 100%; margin-top: 10px; }
        .btn-back { display: inline-block; margin-top: 18px; color: #d4af37; text-decoration: none; font-size: 0.9rem; }
    </style>
</head>
<body>

<div class="edit-container">
    <h2>Edit Profile</h2>
    
    <img src="<?= !empty($user['profile_pic']) ? htmlspecialchars($user['profile_pic']) : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'; ?>" class="current-img" alt="Profile">

    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Change Profile Photo (Optional)</label>
            <input type="file" name="profile_pic" accept="image/*">
        </div>

        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? $user['username'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? $user['mobile'] ?? ''); ?>" required>
        </div>

        <button type="submit" class="btn-submit">Update Profile</button>
    </form>

    <a href="profile.php" class="btn-back">&larr; Back to Profile</a>
</div>

</body>
</html>
