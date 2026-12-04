<?php
// Application logic.
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
if (isset($_SESSION['user_id'])) {
    header("Location: profile.php");
    exit();
}

$error = isset($_GET['error']) ? $_GET['error'] : '';
$message = isset($_GET['message']) ? $_GET['message'] : '';
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
?>
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ShreNee Hotel & Resort</title>
    <style>
        body {
            background-color: #0b0c10;
            color: #fff;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px 0;
        }
        .card {
            background: #1f2833;
            border: 1px solid rgba(212, 175, 55, 0.4);
            padding: 35px;
            border-radius: 8px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.5);
            text-align: center;
            box-sizing: border-box;
        }
        .card h2 {
            color: #d4af37;
            margin-top: 0;
            margin-bottom: 5px;
            font-size: 1.8rem;
        }
        .card p.sub-title {
            color: #c5c6c7;
            font-size: 0.9rem;
            margin-top: 0;
            margin-bottom: 25px;
        }
        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #c5c6c7;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 11px;
            background: #0b0c10;
            border: 1px solid rgba(212, 175, 55, 0.3);
            color: #fff;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
        }
        .form-group input:focus {
            border-color: #d4af37;
            outline: none;
        }
        .btn-action {
            display: block;
            width: 100%;
            padding: 12px;
            background: #d4af37;
            color: #000;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            box-sizing: border-box;
            margin-top: 20px;
            margin-bottom: 10px;
            transition: 0.3s;
            text-align: center;
            font-size: 16px;
        }
        .btn-action:hover {
            background: #f39c12;
        }
        .alert-error {
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            border: 1px solid #dc3545;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: left;
        }
        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border: 1px solid #28a745;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: left;
        }
        .bottom-link {
            margin-top: 20px;
            font-size: 14px;
            color: #c5c6c7;
        }
        .bottom-link a {
            color: #d4af37;
            text-decoration: none;
            font-weight: bold;
        }
        .bottom-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>ShreNee Hotel & Resort</h2>
    <p class="sub-title">Log in to your account</p>

    <?php if (!empty($error)): ?>
        <div class="alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($message)): ?>
        <div class="alert-success">✅ <?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form action="login_process.php" method="POST">
        <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">

        <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="Enter your email address">
        </div>

        <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter your password">
        </div>

        <button type="submit" class="btn-action">Login Now</button>
    </form>

    <div class="bottom-link">
        <p>Don't have an account? <a href="register.php">Create one here</a></p>
        <p><a href="index.php">← Back to Home</a></p>
    </div>
</div>

</body>
</html>
