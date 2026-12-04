<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit(); }
include_once '../config.php';
$orderId = (int)($_GET['id'] ?? $_POST['order_id'] ?? 0);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_order'])) {
    $deliverTo = trim($_POST['deliver_to'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $allowed = ['Pending', 'Confirmed', 'Preparing', 'Delivered', 'Cancelled'];
    if ($orderId < 1 || $deliverTo === '' || !in_array($status, $allowed, true)) {
        $error = 'Please enter valid order details.';
    } else {
        $stmt = $conn->prepare('UPDATE food_orders SET deliver_to=?, instructions=?, status=? WHERE id=?');
        $stmt->bind_param('sssi', $deliverTo, $instructions, $status, $orderId);
        if ($stmt->execute()) { header('Location: restaurant.php'); exit(); }
        $error = 'Could not update the order. Please try again.';
        $stmt->close();
    }
}
$stmt = $conn->prepare('SELECT * FROM food_orders WHERE id=? LIMIT 1');
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) { http_response_code(404); }
include 'header.php';
?>
<style>
.order-edit-page { max-width: 760px; margin: 0 auto; padding: 40px 30px; }
.order-edit-page h1 { margin-bottom: 22px; color: var(--gold-primary); font: 700 1.8rem 'Cinzel', Georgia, serif; }
.order-edit-form { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 16px; padding: 24px; border: 1px solid var(--border-gold); border-radius: 10px; background: var(--bg-card); }
.order-edit-form label { color: #ccc; }
.order-edit-form input,.order-edit-form textarea,.order-edit-form select { width: 100%; margin-top: 7px; padding: 10px; border: 1px solid var(--border-gold); border-radius: 5px; background: #090909; color: white; }
.order-edit-form textarea { min-height: 100px; resize: vertical; }
.order-edit-form .wide { grid-column: 1/-1; }
.order-edit-form button,.order-edit-form a { display: inline-block; padding: 10px 15px; border: 0; border-radius: 5px; background: var(--gold-primary); color: #111; font-weight: 700; text-decoration: none; cursor: pointer; }
.order-edit-error { margin-bottom: 14px; color: #ff9292; }
@media(max-width:640px) { .order-edit-page { padding: 24px 16px; } .order-edit-form { grid-template-columns: 1fr; } .order-edit-form .wide { grid-column: auto; } }
</style>
<div class="order-edit-page"><h1>Edit Food Order #<?= (int)$orderId; ?></h1>
<?php if ($error): ?><p class="order-edit-error"><?= htmlspecialchars($error); ?></p><?php endif; ?>
<?php if ($order): ?><form class="order-edit-form" method="post">
<input type="hidden" name="order_id" value="<?= (int)$orderId; ?>">
<label class="wide">Location / Room<input name="deliver_to" required maxlength="255" value="<?= htmlspecialchars($order['deliver_to'] ?? ''); ?>"></label>
<label>Status<select name="status"><?php foreach (['Pending','Confirmed','Preparing','Delivered','Cancelled'] as $option): ?><option value="<?= $option; ?>" <?= ($order['status'] ?? '') === $option ? 'selected' : ''; ?>><?= $option; ?></option><?php endforeach; ?></select></label>
<label class="wide">Special Instructions<textarea name="instructions"><?= htmlspecialchars($order['instructions'] ?? ''); ?></textarea></label>
<div class="wide"><button type="submit" name="save_order">Save Changes</button> <a href="restaurant.php">Cancel</a></div>
</form><?php else: ?><p>Order not found.</p><?php endif; ?></div>
<?php include 'footer.php'; ?>