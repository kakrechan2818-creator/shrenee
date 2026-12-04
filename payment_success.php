<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$booking_id = $_GET['booking_id'] ?? 0;

$conn = new mysqli("localhost", "root", "", "shrenee_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
require_once __DIR__ . "/booking_payment_helpers.php";
if (!ensureBookingPaymentAccounting($conn)) {
    die("Could not initialize booking payment records.");
}

// Application logic.
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header("Location: booking_success.php");
    exit();
}

$booking = $res->fetch_assoc();
$stmt->close();
$conn->close();

$raw_room = $booking['room'] ?? $booking['room_type'] ?? 'deluxe';
$room_names = [
    'deluxe'        => 'Deluxe Room',
    'super_deluxe' => 'Super Deluxe Room',
    'executive'     => 'Executive Suite',
    'presidential' => 'Presidential Suite'
];
$display_room_name = $room_names[$raw_room] ?? ucwords(str_replace('_', ' ', $raw_room));
$total_amount = $booking['total_price'] ?? $booking['amount'] ?? 0;
$paid_amount = getBookingPaidAmount($booking);
$refund_due = max(0, $paid_amount - (float)$total_amount);

include 'header.php';
?>

<!-- Confetti JS Library for Celebration Animation -->
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<style>
    :root {
        --bg-black: #0b0c10;
        --card-bg: rgba(20, 20, 20, 0.95);
        --gold: #d4af37;
        --gold-light: #fcf6ba;
        --border-gold: rgba(212, 175, 55, 0.4);
    }

    .success-container {
        max-width: 600px;
        margin: 60px auto;
        padding: 0 20px;
        text-align: center;
    }

    .success-card {
        background: var(--card-bg);
        border: 1px solid var(--border-gold);
        border-radius: 12px;
        padding: 40px 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.8);
        color: #fff;
        animation: cardEntrance 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    @keyframes cardEntrance {
        0% { transform: scale(0.8); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }

    .success-icon {
        font-size: 4.5rem;
        color: #28a745;
        margin-bottom: 20px;
        animation: bounceIcon 1s infinite alternate;
    }

    @keyframes bounceIcon {
        0% { transform: translateY(0); }
        100% { transform: translateY(-8px); }
    }

    .success-card h2 {
        font-family: 'Cinzel', serif;
        color: var(--gold);
        margin-bottom: 10px;
        font-size: 2rem;
    }

    .success-card p {
        color: #ccc;
        font-size: 0.95rem;
        margin-bottom: 25px;
    }

    .success-details {
        background: rgba(0, 0, 0, 0.6);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        text-align: left;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        font-size: 0.9rem;
    }

    .detail-row:last-child {
        border-bottom: none;
    }

    .detail-row span:first-child {
        color: #aaa;
    }

    .detail-row span:last-child {
        font-weight: bold;
        color: #fff;
    }

    /* Feedback Link Box Style inside Success Card */
    .feedback-link-box {
        text-align: center;
        background: rgba(212, 175, 55, 0.05);
        border: 1px dashed rgba(212, 175, 55, 0.4);
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 25px;
        transition: 0.3s;
    }

    .feedback-link-box:hover {
        background: rgba(212, 175, 55, 0.1);
        border-color: #d4af37;
    }

    .feedback-link-box a {
        color: #d4af37;
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .feedback-link-box a:hover {
        text-decoration: underline;
    }

    .btn-action-group {
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn-home, .btn-view-invoice, .btn-next {
        flex: 1;
        min-width: 120px;
        padding: 12px 15px;
        border-radius: 6px;
        font-weight: bold;
        text-decoration: none;
        font-size: 0.9rem;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-home {
        background: transparent;
        color: var(--gold);
        border: 1px solid var(--gold);
    }

    .btn-home:hover {
        background: var(--gold);
        color: #000;
    }

    .btn-view-invoice {
        background: transparent;
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .btn-view-invoice:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: #fff;
    }

    .btn-next {
        background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
        color: #000;
        border: none;
    }

    .btn-next:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }
</style>

<div class="success-container">
    <div class="success-card">
        <div class="success-icon">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <h2>Payment Successful!</h2>
        <p>Thank you! Your booking has been successfully confirmed at ShreNee Hotel & Resort.</p>

        <div class="success-details">
            <div class="detail-row">
                <span>Booking ID:</span>
                <span>#BK-<?= $booking['id'] ?></span>
            </div>
            <div class="detail-row">
                <span>Room:</span>
                <span><?= htmlspecialchars($display_room_name) ?></span>
            </div>
            <div class="detail-row">
                <span>Check-In:</span>
                <span><?= date('d M Y', strtotime($booking['check_in'])) ?></span>
            </div>
            <div class="detail-row">
                <span>Payment Method:</span>
                <span><?= htmlspecialchars($booking['payment_method'] ?? 'Online') ?></span>
            </div>
            <div class="detail-row">
                <span>Amount Paid:</span>
                <span style="color: var(--gold);">₹<?= number_format($paid_amount, 2) ?></span>
            </div>
            <div class="detail-row">
                <span>Updated Booking Total:</span>
                <span>₹<?= number_format($total_amount, 2) ?></span>
            </div>
            <?php if ($refund_due > 0.005): ?>
            <div class="detail-row">
                <span>Refund Due at Hotel:</span>
                <span style="color: var(--gold);">₹<?= number_format($refund_due, 2) ?></span>
            </div>
            <?php endif; ?>
            </div>
        </div>

        <!-- Feedback Link Added Here -->
        <div class="feedback-link-box">
            <a href="feedback.php?booking_id=<?= $booking['id']; ?>">
                <i class="fa-regular fa-comment-dots"></i> Share your feedback / experience
            </a>
        </div>

        <div class="btn-action-group">
            <a href="index.php" class="btn-home">
                <i class="fa-solid fa-house"></i> Home
            </a>
            <a href="payment.php?booking_id=<?= $booking['id'] ?>" class="btn-view-invoice">
                <i class="fa-solid fa-receipt"></i> Invoice
            </a>
        </div>
    </div>
</div>

<script>
    // Trigger Confetti Animation on Page Load
    window.addEventListener('DOMContentLoaded', () => {
        if (typeof confetti === 'function') {
            confetti({
                particleCount: 120,
                spread: 70,
                origin: { y: 0.6 }
            });
            
            setTimeout(() => {
                confetti({
                    particleCount: 80,
                    angle: 60,
                    spread: 55,
                    origin: { x: 0 }
                });
                confetti({
                    particleCount: 80,
                    angle: 120,
                    spread: 55,
                    origin: { x: 1 }
                });
            }, 300);
        }
    });
</script>

<?php include 'footer.php'; ?>
