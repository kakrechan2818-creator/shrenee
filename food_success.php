<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$order_id = $_GET['order_id'] ?? 0;
$total_amount = $_GET['amount'] ?? 0;

$conn = new mysqli("localhost", "root", "", "shrenee_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Application logic.
$stmt = $conn->prepare("SELECT * FROM food_orders WHERE id = ? AND user_id = ?");
if ($stmt) {
    $stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $order = $res->fetch_assoc();
        $total_amount = $order['total_amount'] ?? $total_amount;
        $deliver_to = $order['deliver_to'] ?? 'Room';
        $payment_method = $order['payment_method'] ?? 'Online';
    }
    $stmt->close();
}
$conn->close();

$deliver_to = $deliver_to ?? 'Room 101';
$payment_method = $payment_method ?? 'Online';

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
        margin-bottom: 25px;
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

    .btn-action-group {
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }

    .btn-home, .btn-view-invoice, .btn-feedback {
        flex: 1;
        min-width: 140px;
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
        background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
        color: #000;
        border: none;
    }

    .btn-view-invoice:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }

    .btn-feedback {
        width: 100%;
        background: rgba(212, 175, 55, 0.15);
        color: var(--gold-light);
        border: 1px dashed var(--gold);
        margin-top: 5px;
    }

    .btn-feedback:hover {
        background: rgba(212, 175, 55, 0.3);
        color: #fff;
        transform: translateY(-2px);
    }
</style>

<div class="success-container">
    <div class="success-card">
        <div class="success-icon">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <h2>Order Successful!</h2>
        <p>Thank you! Your food order has been successfully placed at ShreNee Hotel & Resort.</p>

        <div class="success-details">
            <div class="detail-row">
                <span>Order ID:</span>
                <span>#ORD-<?= htmlspecialchars($order_id) ?></span>
            </div>
            <div class="detail-row">
                <span>Deliver To:</span>
                <span><?= htmlspecialchars($deliver_to) ?></span>
            </div>
            <div class="detail-row">
                <span>Payment Method:</span>
                <span><?= htmlspecialchars($payment_method) ?></span>
            </div>
            <div class="detail-row">
                <span>Total Paid:</span>
                <span style="color: var(--gold);">₹<?= number_format($total_amount, 2) ?></span>
            </div>
        </div>

        <div class="btn-action-group">
            <a href="index.php" class="btn-home">
                <i class="fa-solid fa-house"></i> Home
            </a>
            <a href="food.php" class="btn-view-invoice">
                <i class="fa-solid fa-utensils"></i> Order More
            </a>
        </div>

        <!-- Feedback Button -->
        <a href="feedback.php?order_id=<?= htmlspecialchars($order_id) ?>" class="btn-feedback">
            <i class="fa-solid fa-star"></i> Share your feedback / experience
        </a>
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
