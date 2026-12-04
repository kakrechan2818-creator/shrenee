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
if (!$booking_id) {
    header("Location: reserve.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "shrenee_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header("Location: reserve.php");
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

include 'header.php';
?>

<style>
    :root {
        --bg-black: #0b0c10;
        --card-bg: rgba(20, 20, 20, 0.95);
        --gold: #d4af37;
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
        animation: scaleUp 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) both;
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

    .detail-row span:first-child { color: #aaa; }
    .detail-row span:last-child { font-weight: bold; color: #fff; }

    .btn-action-group {
        display: flex;
        gap: 15px;
        justify-content: center;
    }

    .btn-home, .btn-view-invoice {
        flex: 1;
        padding: 12px 20px;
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
    .btn-home:hover { background: var(--gold); color: #000; }

    .btn-view-invoice {
        background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
        color: #000;
        border: none;
    }
    .btn-view-invoice:hover { opacity: 0.9; transform: translateY(-2px); }
</style>

<div class="success-container">
    <div class="success-card">
        <div class="success-icon">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <h2>Booking Successful!</h2>
        <p>Congratulations! Your room has been successfully booked at ShreNee Hotel & Resort.</p>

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
            <?php if (!empty($booking['check_out'])): ?>
            <div class="detail-row">
                <span>Check-Out:</span>
                <span><?= date('d M Y', strtotime($booking['check_out'])) ?></span>
            </div>
            <?php endif; ?>
            <div class="detail-row">
                <span>Payment Status:</span>
                <span style="color: #28a745;"><i class="fa-solid fa-check"></i> Confirmed / Paid</span>
            </div>
            <div class="detail-row">
                <span>Total Amount:</span>
                <span style="color: var(--gold);">₹<?= number_format($total_amount, 2) ?></span>
            </div>
        </div>

        <div class="btn-action-group">
            <a href="index.php" class="btn-home">
                <i class="fa-solid fa-house"></i> Go to Home
            </a>
            <a href="payment.php?booking_id=<?= $booking['id'] ?>" class="btn-view-invoice">
                <i class="fa-solid fa-receipt"></i> View Invoice
            </a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
