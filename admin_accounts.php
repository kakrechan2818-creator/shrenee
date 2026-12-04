<?php
include "header.php";
require_once __DIR__ . '/account_helpers.php';

$adminId = (int)($_SESSION['admin_id'] ?? 0);
$message = '';
$messageType = 'success';
if (empty($_SESSION['admin_accounts_csrf'])) {
    $_SESSION['admin_accounts_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $targetId = (int)($_POST['admin_id'] ?? 0);
    $newStatus = strtolower(trim($_POST['account_status'] ?? ''));
    if (!hash_equals($_SESSION['admin_accounts_csrf'], $csrf)) {
        $message = 'Your session expired. Refresh the page and try again.';
        $messageType = 'error';
    } elseif ($targetId < 1 || !in_array($newStatus, ['active', 'inactive', 'banned'], true)) {
        $message = 'Choose a valid account and status.';
        $messageType = 'error';
    } elseif ($targetId === $adminId) {
        $message = 'You cannot change your own account status here.';
        $messageType = 'error';
    } else {
        $targetStmt = $conn->prepare('SELECT id, account_status FROM admins WHERE id = ? LIMIT 1');
        $targetStmt->bind_param('i', $targetId);
        $targetStmt->execute();
        $target = $targetStmt->get_result()->fetch_assoc();
        $targetStmt->close();

        if (!$target) {
            $message = 'Admin account not found.';
            $messageType = 'error';
        } else {
            $activeCount = (int)($conn->query("SELECT COUNT(*) AS total FROM admins WHERE account_status = 'active'")->fetch_assoc()['total'] ?? 0);
            if (strtolower($target['account_status']) === 'active' && $newStatus !== 'active' && $activeCount <= 1) {
                $message = 'At least one active admin account must remain.';
                $messageType = 'error';
            } else {
                $update = $conn->prepare('UPDATE admins SET account_status = ? WHERE id = ?');
                $update->bind_param('si', $newStatus, $targetId);
                if ($update->execute()) {
                    $message = 'Admin account status updated.';
                    log_admin_activity($conn, $targetId, 'Account status changed to ' . ucfirst($newStatus));
                    log_admin_activity($conn, $adminId, 'Updated account status for admin #' . $targetId);
                    $_SESSION['admin_accounts_csrf'] = bin2hex(random_bytes(32));
                } else {
                    $message = 'Could not update account status.';
                    $messageType = 'error';
                }
                $update->close();
            }
        }
    }
}

$admins = $conn->query('SELECT id, username, full_name, email, phone, account_status, created_at FROM admins ORDER BY id ASC');
?>
<style>
.admin-accounts-wrap{max-width:1100px;margin:0 auto;padding:30px}.admin-accounts-card{padding:22px;border-radius:10px;background:#fff;box-shadow:0 3px 14px rgba(20,40,80,.08)}
.admin-accounts-card h1{margin-bottom:8px;color:#25324a;font-size:1.45rem}.admin-accounts-note{margin-bottom:18px;color:#7b8798;font-size:.88rem}
.admin-accounts-alert{padding:11px 13px;margin-bottom:15px;border-radius:6px;background:#ebfaf4;color:#18835d}.admin-accounts-alert.error{background:#fff0f0;color:#c34646}
.admin-accounts-table{width:100%;border-collapse:collapse}.admin-accounts-table th,.admin-accounts-table td{padding:11px 9px;border-bottom:1px solid #edf1f6;text-align:left;font-size:.86rem;color:#354158}
.admin-accounts-table th{color:#65738a;text-transform:uppercase;font-size:.74rem}.admin-status-form{display:flex;gap:7px;align-items:center}.admin-status-form select{padding:7px;border:1px solid #dbe2ed;border-radius:5px;background:#fff;color:#344054}.admin-status-form button{padding:7px 10px;border:0;border-radius:5px;background:#3478f6;color:#fff;cursor:pointer}
.status-badge{display:inline-block;padding:4px 8px;border-radius:14px;font-size:.74rem;text-transform:capitalize}.status-active{color:#18835d;background:#ebfaf4}.status-inactive{color:#a76b00;background:#fff8e8}.status-banned{color:#c34646;background:#fff0f0}
@media(max-width:760px){.admin-accounts-wrap{padding:20px 12px}.admin-accounts-table{min-width:780px}.admin-accounts-scroll{overflow-x:auto}}
</style>
<div class="admin-accounts-wrap">
    <section class="admin-accounts-card">
        <h1>Admin Accounts</h1>
        <p class="admin-accounts-note">Approve new accounts or set existing accounts to inactive or banned. At least one active admin is required.</p>
        <?php if ($message !== ''): ?><div class="admin-accounts-alert <?= $messageType === 'error' ? 'error' : ''; ?>" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <div class="admin-accounts-scroll"><table class="admin-accounts-table">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Username</th><th>Status</th><th>Created</th><th>Update</th></tr></thead>
            <tbody>
                <?php if ($admins): while ($row = $admins->fetch_assoc()): ?>
                <tr>
                    <td>#<?= (int)$row['id']; ?></td>
                    <td><?= htmlspecialchars($row['full_name'] ?: $row['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><span class="status-badge status-<?= htmlspecialchars(strtolower($row['account_status']), ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($row['account_status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td><?= htmlspecialchars(date('d M Y', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <?php if ((int)$row['id'] !== $adminId): ?>
                        <form class="admin-status-form" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_accounts_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="admin_id" value="<?= (int)$row['id']; ?>">
                            <select name="account_status" aria-label="Account status">
                                <?php foreach (['active', 'inactive', 'banned'] as $statusOption): ?>
                                <option value="<?= $statusOption; ?>" <?= strtolower($row['account_status']) === $statusOption ? 'selected' : ''; ?>><?= ucfirst($statusOption); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Save</button>
                        </form>
                        <?php else: ?>Current account<?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; else: ?><tr><td colspan="7">No admin accounts found.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
</div>
<?php include 'footer.php'; ?>
