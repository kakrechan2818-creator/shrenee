<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/user_account_helpers.php';
ensure_user_account_features($conn);
$error = ''; $message = '';
if (empty($_SESSION['user_forgot_csrf'])) $_SESSION['user_forgot_csrf'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!hash_equals($_SESSION['user_forgot_csrf'], $_POST['csrf_token'] ?? '')) $error = 'Your session expired. Refresh and try again.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address.';
    else {
        $stmt = $conn->prepare('SELECT id, name, email FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->bind_param('s', $email); $stmt->execute(); $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if ($user) {
            $token = bin2hex(random_bytes(32)); $hash = hash('sha256', $token); $expires = date('Y-m-d H:i:s', time() + 1800);
            $save = $conn->prepare('INSERT INTO user_password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), created_at = CURRENT_TIMESTAMP');
            $save->bind_param('iss', $user['id'], $hash, $expires); $save->execute(); $save->close();
            $base = rtrim((string)(getenv('USER_BASE_URL') ?: 'http://localhost/shreNee'), '/');
            send_user_password_reset_email($user['email'], $user['name'], $base . '/reset_password.php?token=' . urlencode($token));
        }
        $message = 'If an account uses that email, a reset link will be sent. Check your inbox and spam folder.';
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Forgot Password - ShreNee</title><style>*{box-sizing:border-box;font-family:Arial,sans-serif}body{min-height:100vh;display:grid;place-items:center;padding:20px;background:#101114;color:#eee}.card{width:min(100%,440px);padding:30px;border:1px solid #d4af3766;border-radius:12px;background:#1b1b1b}h1{color:#d4af37}p{color:#bbb;line-height:1.5}label{display:block;margin:18px 0 6px}input{width:100%;padding:11px;background:#090909;color:#fff;border:1px solid #665a35;border-radius:6px}button{width:100%;margin-top:16px;padding:12px;border:0;border-radius:6px;background:#d4af37;font-weight:bold}.notice,.error{padding:11px;border-radius:6px;margin:12px 0}.notice{background:#163c2c;color:#abf0cb}.error{background:#551b22;color:#ff9292}a{display:inline-block;margin-top:18px;color:#e5c85a}</style></head><body><main class="card"><h1>Forgot Password?</h1><p>Enter your account email and we will send a secure reset link if it exists.</p><?php if ($message): ?><div class="notice"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?><?php if ($error): ?><div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['user_forgot_csrf'], ENT_QUOTES, 'UTF-8'); ?>"><label>Email</label><input type="email" name="email" required autocomplete="email"><button type="submit">Send Reset Link</button></form><a href="login.php">Back to login</a></main></body></html>