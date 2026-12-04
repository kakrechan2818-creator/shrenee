<?php
function ensure_admin_activity_logs_table(mysqli $conn): bool
{
    return (bool)$conn->query("CREATE TABLE IF NOT EXISTS admin_activity_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        admin_id INT(11) NOT NULL,
        activity VARCHAR(120) NOT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        user_agent VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_admin_activity_admin_created (admin_id, created_at),
        CONSTRAINT fk_admin_activity_admin FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function log_admin_activity(mysqli $conn, int $adminId, string $activity): void
{
    if ($adminId < 1 || !ensure_admin_activity_logs_table($conn)) {
        return;
    }

    $ipAddress = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $stmt = $conn->prepare('INSERT INTO admin_activity_logs (admin_id, activity, ip_address, user_agent) VALUES (?, ?, ?, ?)');
    if ($stmt) {
        $stmt->bind_param('isss', $adminId, $activity, $ipAddress, $userAgent);
        $stmt->execute();
        $stmt->close();
    }
}

function send_admin_password_reset_email(string $email, string $name, string $resetLink): bool
{
    $from = getenv('ADMIN_MAIL_FROM') ?: 'no-reply@localhost';
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $subject = 'Reset your ShreNee admin password';
    $message = "Hello {$name},\r\n\r\nUse this secure link to reset your admin password. It expires in 30 minutes:\r\n{$resetLink}\r\n\r\nIf you did not request this, ignore this email.";
    $headers = "From: ShreNee Admin <{$from}>\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    return mail($email, $subject, $message, $headers);
}