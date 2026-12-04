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

$conn = new mysqli("localhost", "root", "", "shrenee_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Application logic.
$stmt = $conn->prepare("SELECT * FROM food_orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header("Location: food.php");
    exit();
}

$order = $res->fetch_assoc();
$stmt->close();
$conn->close();

$total_amount = $order['total_amount'] ?? $order['total_price'] ?? $order['amount'] ?? 0;

include 'header.php';
?>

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
    }

    .success-icon {
        font-size: 4rem;
        color: #28a745;
        margin-bottom: 20px;
        animation: scaleUp 0.5s ease-in-out;
    }

    @keyframes scaleUp {
        0% { transform: scale(0); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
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
    }

    .btn-home, .btn-view-invoice {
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
</style>

<div class="success-container">
    <div class="success-card">
        <div class="success-icon">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <h2>Food Order Successful!</h2>
        <p>Thank you! Your food order has been successfully placed at ShreNee Hotel & Resort.</p>

        <div class="success-details">
            <div class="detail-row">
                <span>Order ID:</span>
                <span>#ORD-<?= htmlspecialchars($order['id']) ?></span>
            </div>
            <div class="detail-row">
                <span>Status:</span>
                <span><?= htmlspecialchars($order['status'] ?? 'Completed') ?></span>
            </div>
            <div class="detail-row">
                <span>Order Date:</span>
                <span><?= isset($order['created_at']) ? date('d M Y, h:i A', strtotime($order['created_at'])) : date('d M Y') ?></span>
            </div>
            <div class="detail-row">
                <span>Payment Method:</span>
                <span><?= htmlspecialchars($order['payment_method'] ?? 'Online') ?></span>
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
            <a href="food_payment.php?order_id=<?= $order['id'] ?>" class="btn-view-invoice">
                <i class="fa-solid fa-receipt"></i> Invoice
            </a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
