<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Application logic.
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; // Application logic.

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// Application logic.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
        
        // Application logic.
        if ($new_password !== $confirm_password) {
        $error_msg = "The new password and confirmation do not match.";
        } elseif (strlen($new_password) < 6) {
        $error_msg = "The new password must be at least 6 characters long.";
        } else {
            // Application logic.
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $row = $result->fetch_assoc()) {
                // Application logic.
                if (password_verify($current_password, $row['password']) || $current_password === $row['password']) {
                    
                    // Application logic.
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $hashed_password, $user_id);

                    if ($update_stmt->execute()) {
                $success_msg = "Your password was changed successfully!";
                    } else {
                $error_msg = "Could not update the password. Please try again.";
                    }
                    $update_stmt->close();

                } else {
            $error_msg = "The current password you entered is incorrect.";
                }
            } else {
        $error_msg = "User account not found.";
            }
            $stmt->close();
        }
    } else {
    $error_msg = "Please fill in all fields.";
    }
}
?>

<?php include 'header.php'; ?>

<style>
    .change-password-container {
        padding: 60px 5%;
        min-height: 80vh;
        display: flex;
        justify-content: center;
        align-items: center;
        background: radial-gradient(circle, rgba(20,20,20,1) 0%, rgba(11,11,11,1) 100%);
    }

    .pwd-card {
        background: rgba(20, 20, 20, 0.9);
        border: 1px solid var(--border-gold, rgba(212, 175, 55, 0.3));
        border-radius: 12px;
        padding: 40px;
        width: 100%;
        max-width: 480px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.8);
        backdrop-filter: blur(10px);
    }

    .pwd-card h2 {
        font-family: 'Cinzel', serif;
        font-size: 1.8rem;
        text-align: center;
        margin-bottom: 25px;
        background: var(--gold-gradient, linear-gradient(135deg, #BF953F, #FCF6BA, #B38728, #FBF5B7));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .form-group {
        margin-bottom: 20px;
        position: relative;
    }

    .form-group label {
        display: block;
        color: var(--gold-light, #F3E5AB);
        font-size: 0.85rem;
        margin-bottom: 8px;
    }

    .form-control {
        width: 100%;
        padding: 12px 15px;
        background: rgba(0, 0, 0, 0.6);
        border: 1px solid var(--border-gold, rgba(212, 175, 55, 0.3));
        border-radius: 6px;
        color: #fff;
        font-size: 0.95rem;
        outline: none;
        transition: 0.3s;
    }

    .form-control:focus {
        border-color: var(--gold-primary, #D4AF37);
        box-shadow: 0 0 8px rgba(212, 175, 55, 0.3);
    }

    .btn-submit {
        width: 100%;
        padding: 12px;
        background: var(--gold-gradient, linear-gradient(135deg, #BF953F, #FCF6BA, #B38728, #FBF5B7));
        border: none;
        color: #000;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        font-size: 0.95rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: 0.3s;
        margin-top: 10px;
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(212, 175, 55, 0.4);
    }

    .alert {
        padding: 12px 15px;
        border-radius: 6px;
        font-size: 0.85rem;
        margin-bottom: 20px;
        text-align: center;
    }

    .alert-success {
        background: rgba(46, 213, 115, 0.15);
        color: #2ed573;
        border: 1px solid #2ed573;
    }

    .alert-error {
        background: rgba(255, 71, 87, 0.15);
        color: #ff4757;
        border: 1px solid #ff4757;
    }
</style>

<div class="change-password-container">
    <div class="pwd-card">
        <h2><i class="fa-solid fa-key"></i> Change Password</h2>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success_msg); ?></div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <form method="POST" action="change_password.php">
            <div class="form-group">
                <label><i class="fa-solid fa-lock"></i> Current Password</label>
                <input type="password" name="current_password" class="form-control" placeholder="Enter your current password" required>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-key"></i> New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="Enter a new password" required>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-shield-halved"></i> Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm your new password" required>
            </div>

            <button type="submit" class="btn-submit">Update Password</button>
        </form>
    </div>
</div>

</body>
</html>
