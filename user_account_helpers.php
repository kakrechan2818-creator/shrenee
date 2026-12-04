<?php
function ensure_user_account_features(mysqli $conn): bool
{
    $column = $conn->query("SHOW COLUMNS FROM users LIKE 'account_status'");
    if (!$column) return false;
    if ($column->num_rows === 0 && !$conn->query("ALTER TABLE users ADD COLUMN account_status ENUM('active','inactive','banned') NOT NULL DEFAULT 'active' AFTER password")) return false;

    $activityTable = "CREATE TABLE IF NOT EXISTS user_activity_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT(11) NOT NULL,
        activity VARCHAR(120) NOT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        user_agent VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), KEY idx_user_activity_user_created (user_id, created_at),
        CONSTRAINT fk_user_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    $resetTable = "CREATE TABLE IF NOT EXISTS user_password_resets (
        user_id INT(11) NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id),
        CONSTRAINT fk_user_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    return (bool)$conn->query($activityTable) && (bool)$conn->query($resetTable);
}
function log_user_activity(mysqli $conn, int $userId, string $activity): void
{
    if ($userId < 1 || !ensure_user_account_features($conn)) return;
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $agent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $stmt = $conn->prepare('INSERT INTO user_activity_logs (user_id, activity, ip_address, user_agent) VALUES (?, ?, ?, ?)');
    if ($stmt) {
        $stmt->bind_param('isss', $userId, $activity, $ip, $agent);
        $stmt->execute();
        $stmt->close();
    }
}

function send_user_password_reset_email(string $email, string $name, string $link): bool
{
    $from = getenv('USER_MAIL_FROM') ?: (getenv('ADMIN_MAIL_FROM') ?: 'no-reply@localhost');
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) return false;
    $subject = 'Reset your ShreNee account password';
    $body = "Hello {$name},\r\n\r\nUse this secure link to reset your password. It expires in 30 minutes:\r\n{$link}\r\n\r\nIf you did not request this, ignore this email.";
    return mail($email, $subject, $body, "From: ShreNee Hotel <{$from}>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
}