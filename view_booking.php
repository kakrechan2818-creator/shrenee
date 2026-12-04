<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}
include_once '../config.php';
$bookingId = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT b.*, r.room_name FROM bookings b LEFT JOIN rooms r ON b.room_type = r.id WHERE b.id = ? LIMIT 1');
$stmt->bind_param('i', $bookingId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$booking) { http_response_code(404); }
include 'header.php';
?>
<style>
.view-booking-wrap { max-width: 850px; margin: 0 auto; padding: 40px 30px; }
.view-booking-wrap h1 { margin-bottom: 22px; color: var(--gold-primary); font: 700 1.8rem 'Cinzel', Georgia, serif; }
.view-booking-card { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; padding: 24px; border: 1px solid var(--border-gold); border-radius: 10px; background: var(--bg-card); }
.view-booking-card span { display: block; margin-bottom: 5px; color: #999; font-size: .82rem; }
.view-booking-card strong { color: #eee; }
.view-booking-actions { grid-column: 1 / -1; display: flex; gap: 10px; }
.view-booking-actions a { padding: 9px 14px; border-radius: 5px; background: var(--gold-primary); color: #111; font-weight: 700; text-decoration: none; }
@media(max-width:640px) { .view-booking-wrap { padding: 25px 16px; } .view-booking-card { grid-template-columns: 1fr; } }
</style>
<div class="view-booking-wrap">
    <h1>Booking Details</h1>
    <?php if ($booking): ?>
    <div class="view-booking-card">
        <div><span>Booking ID</span><strong>#<?= (int)$booking['id']; ?></strong></div>
        <div><span>Guest Name</span><strong><?= htmlspecialchars($booking['name'] ?? 'Guest'); ?></strong></div>
        <div><span>Email</span><strong><?= htmlspecialchars($booking['email'] ?? ''); ?></strong></div>
        <div><span>Phone</span><strong><?= htmlspecialchars($booking['phone'] ?? ''); ?></strong></div>
        <div><span>Room</span><strong><?= htmlspecialchars($booking['room_name'] ?? $booking['room_type'] ?? 'N/A'); ?></strong></div>
        <div><span>Status</span><strong><?= htmlspecialchars(ucfirst($booking['status'] ?? 'Pending')); ?></strong></div>
        <div><span>Check-In</span><strong><?= htmlspecialchars($booking['check_in'] ?? ''); ?></strong></div>
        <div><span>Check-Out</span><strong><?= htmlspecialchars($booking['check_out'] ?? ''); ?></strong></div>
        <div><span>Adults</span><strong><?= (int)($booking['adults'] ?? 1); ?></strong></div>
        <div><span>Children</span><strong><?= (int)($booking['children'] ?? 0); ?></strong></div>
        <div><span>Total Amount</span><strong>₹<?= number_format((float)($booking['total_price'] ?? 0), 2); ?></strong></div>
        <div class="view-booking-actions"><a href="edit_booking.php?id=<?= (int)$booking['id']; ?>">Edit Booking</a><a href="bookings.php">Back to Bookings</a></div>
    </div>
    <?php else: ?><p>Booking not found.</p><?php endif; ?>
</div>
<?php include 'footer.php'; ?>