<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/user_account_helpers.php';
ensure_user_account_features($conn);
$token = trim($_GET['token'] ?? $_POST['token'] ?? ''); $hash = $token !== '' ? hash('sha256', $token) : ''; $error = ''; $message = ''; $userId = 0;
if (empty($_SESSION['user_reset_csrf'])) $_SESSION['user_reset_csrf'] = bin2hex(random_bytes(32));
if ($hash !== '') { $lookup = $conn->prepare('SELECT user_id FROM user_password_resets WHERE token_hash = ? AND expires_at > NOW() LIMIT 1'); $lookup->bind_param('s', $hash); $lookup->execute(); $userId = (int)($lookup->get_result()->fetch_assoc()['user_id'] ?? 0); $lookup->close(); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? ''); $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!hash_equals($_SESSION['user_reset_csrf'], $_POST['csrf_token'] ?? '')) $error = 'Your session expired. Refresh and try again.';
    elseif ($userId < 1) $error = 'This reset link is invalid or expired.';
    elseif (strlen($password) < 8 || $password !== $confirm) $error = $password !== $confirm ? 'Passwords do not match.' : 'Password must be at least 8 characters.';
    else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT); $update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?'); $update->bind_param('si', $passwordHash, $userId);
        if ($update->execute()) { $delete = $conn->prepare('DELETE FROM user_password_resets WHERE user_id = ?'); $delete->bind_param('i', $userId); $delete->execute(); $delete->close(); log_user_activity($conn, $userId, 'Password reset by email'); $message = 'Password updated. You can now sign in.'; $userId = 0; }
        else $error = 'Could not update your password. Please request a new reset link.';
        $update->close();
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reset Password - ShreNee</title><style>*{box-sizing:border-box;font-family:Arial,sans-serif}body{min-height:100vh;display:grid;place-items:center;padding:20px;background:#101114;color:#eee}.card{width:min(100%,440px);padding:30px;border:1px solid #d4af3766;border-radius:12px;background:#1b1b1b}h1{color:#d4af37}label{display:block;margin:16px 0 6px}input{width:100%;padding:11px;background:#090909;color:#fff;border:1px solid #665a35;border-radius:6px}button{width:100%;margin-top:16px;padding:12px;border:0;border-radius:6px;background:#d4af37;font-weight:bold}.notice,.error{padding:11px;border-radius:6px;margin:12px 0}.notice{background:#163c2c;color:#abf0cb}.error{background:#551b22;color:#ff9292}a{display:inline-block;margin-top:18px;color:#e5c85a}</style></head><body><main class="card"><h1>Reset Password</h1><?php if ($message): ?><div class="notice"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?><?php if ($error): ?><div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?><?php if ($userId > 0): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['user_reset_csrf'], ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>"><label>New password (at least 8 characters)</label><input type="password" name="password" minlength="8" required autocomplete="new-password"><label>Confirm password</label><input type="password" name="confirm_password" minlength="8" required autocomplete="new-password"><button type="submit">Update Password</button></form><?php endif; ?><a href="login.php">Back to login</a></main></body></html>