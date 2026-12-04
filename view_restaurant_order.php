<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit(); }
include_once '../config.php';
$orderId = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT fo.*, u.name AS guest_name FROM food_orders fo LEFT JOIN users u ON fo.user_id=u.id WHERE fo.id=? LIMIT 1');
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) { http_response_code(404); }
$items = json_decode($order['cart_items'] ?? '', true);
include 'header.php';
?>
<style>
.order-view-page { max-width: 850px; margin: 0 auto; padding: 40px 30px; }
.order-view-page h1 { margin-bottom: 22px; color: var(--gold-primary); font: 700 1.8rem 'Cinzel', Georgia, serif; }
.order-view-card { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 18px; padding: 24px; border: 1px solid var(--border-gold); border-radius: 10px; background: var(--bg-card); }
.order-view-card span { display: block; margin-bottom: 5px; color: #999; font-size: .82rem; }
.order-view-card strong { color: #eee; }
.order-view-actions { grid-column: 1/-1; display: flex; gap: 10px; }
.order-view-actions a { padding: 9px 14px; border-radius: 5px; background: var(--gold-primary); color: #111; font-weight: 700; text-decoration: none; }
@media(max-width:640px) { .order-view-page { padding: 24px 16px; } .order-view-card { grid-template-columns: 1fr; } }
</style>
<div class="order-view-page"><h1>Food Order #<?= (int)$orderId; ?></h1>
<?php if ($order): ?><div class="order-view-card">
<div><span>Guest</span><strong><?= htmlspecialchars($order['guest_name'] ?? ('Guest #' . $order['user_id'])); ?></strong></div>
<div><span>Status</span><strong><?= htmlspecialchars($order['status'] ?? ''); ?></strong></div>
<div><span>Location / Room</span><strong><?= htmlspecialchars($order['deliver_to'] ?? ''); ?></strong></div>
<div><span>Total Amount</span><strong>₹<?= number_format((float)$order['total_amount'], 2); ?></strong></div>
<div><span>Payment Method</span><strong><?= htmlspecialchars($order['payment_method'] ?? ''); ?></strong></div>
<div><span>Order Date</span><strong><?= htmlspecialchars($order['created_at'] ?? ''); ?></strong></div>
<div><span>Items</span><strong><?php if (is_array($items)): ?><?php foreach ($items as $item): ?><?= htmlspecialchars($item['name'] ?? 'Item'); ?> × <?= (int)($item['qty'] ?? 1); ?><br><?php endforeach; ?><?php else: ?><?= htmlspecialchars($order['cart_items'] ?? ''); ?><?php endif; ?></strong></div>
<div><span>Special Instructions</span><strong><?= htmlspecialchars($order['instructions'] ?? '—'); ?></strong></div>
<div class="order-view-actions"><a href="edit_restaurant_order.php?id=<?= (int)$orderId; ?>">Edit Order</a><a href="restaurant.php">Back to Orders</a></div>
</div><?php else: ?><p>Order not found.</p><?php endif; ?></div>
<?php include 'footer.php'; ?>