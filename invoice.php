<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$booking_id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Application logic.
$sql = "SELECT b.*, u.username, u.email, u.phone 
        FROM bookings b 
        LEFT JOIN users u ON b.user_id = u.id 
        WHERE b.id = ? AND b.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Invoice not found or you do not have permission to view it.");
}

$booking = $result->fetch_assoc();

// Application logic.
$check_in = new DateTime($booking['check_in']);
$check_out = new DateTime($booking['check_out']);
$nights = $check_in->diff($check_out)->days ?: 1;

$room_name = ucwords(str_replace('_', ' ', $booking['room'] ?? $booking['room_type'] ?? 'Standard Room'));
?>

<?php include 'header.php'; ?>

<style>
    .invoice-wrapper {
        padding: 50px 20px;
        background: radial-gradient(circle, rgba(20,20,20,1) 0%, rgba(11,11,11,1) 100%);
        min-height: 80vh;
    }
    .invoice-card {
        max-width: 800px;
        margin: 0 auto;
        background: #141414;
        border: 1px solid rgba(212, 175, 55, 0.4);
        border-radius: 12px;
        padding: 40px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.8);
        color: #e0e0e0;
    }
    .invoice-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid rgba(212, 175, 55, 0.2);
        padding-bottom: 20px;
        margin-bottom: 30px;
    }
    .brand-title {
        font-family: 'Cinzel', serif;
        font-size: 28px;
        color: #d4af37;
        font-weight: bold;
        letter-spacing: 1px;
    }
    .invoice-title {
        text-align: right;
    }
    .invoice-title h2 {
        margin: 0;
        color: #f3e5ab;
        font-size: 22px;
    }
    .invoice-title p {
        margin: 5px 0 0;
        color: #888;
        font-size: 14px;
    }
    .details-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }
    .info-box h4 {
        color: #d4af37;
        margin-bottom: 8px;
        text-transform: uppercase;
        font-size: 13px;
        letter-spacing: 1px;
    }
    .info-box p {
        margin: 4px 0;
        font-size: 14px;
        color: #ccc;
    }
    .invoice-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 30px;
    }
    .invoice-table th {
        background: rgba(212, 175, 55, 0.1);
        color: #d4af37;
        text-align: left;
        padding: 12px;
        font-size: 14px;
        border-bottom: 1px solid rgba(212, 175, 55, 0.3);
    }
    .invoice-table td {
        padding: 14px 12px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        font-size: 14px;
    }
    .total-section {
        text-align: right;
        font-size: 18px;
        font-weight: bold;
        color: #f3e5ab;
        margin-top: 20px;
    }
    .badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }
    .badge-confirmed { background: rgba(46, 213, 115, 0.15); color: #2ed573; border: 1px solid #2ed573; }
    .badge-cancelled { background: rgba(255, 71, 87, 0.15); color: #ff4757; border: 1px solid #ff4757; }
    .badge-pending { background: rgba(255, 171, 0, 0.15); color: #ffab00; border: 1px solid #ffab00; }
    
    .actions {
        margin-top: 30px;
        display: flex;
        justify-content: space-between;
    }
    .btn-invoice {
        padding: 10px 20px;
        border-radius: 5px;
        text-decoration: none;
        font-weight: bold;
        cursor: pointer;
        border: none;
        transition: 0.3s;
    }
    .btn-print { background: #d4af37; color: #000; }
    .btn-print:hover { background: #f3e5ab; }
    .btn-back { background: transparent; color: #aaa; border: 1px solid #444; }
    .btn-back:hover { color: #fff; border-color: #888; }

    /* Print styling to hide header, footer, and buttons during print */
    @media print {
        header, footer, .actions, .btn-invoice { 
            display: none !important; 
        }
        body { background: #fff !important; color: #000 !important; }
        .invoice-wrapper { padding: 0; background: none; }
        .invoice-card { border: none; box-shadow: none; background: #fff; color: #000; width: 100%; max-width: 100%; }
        .brand-title, .invoice-title h2, .info-box h4, .invoice-table th, .total-section { color: #000 !important; }
        .invoice-table th { background: #f0f0f0 !important; }
    }
</style>

<div class="invoice-wrapper">
    <div class="invoice-card">
        <div class="invoice-header">
            <div class="brand-title">ShreNee Hotel & Resort</div>
            <div class="invoice-title">
                <h2>INVOICE</h2>
                <p>Invoice No: #INV-<?= str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></p>
                <p>Date: <?= date('d M, Y', strtotime($booking['created_at'] ?? 'now')); ?></p>
            </div>
        </div>

        <div class="details-grid">
            <div class="info-box">
                <h4>Billed To:</h4>
                <p><strong><?= htmlspecialchars($booking['username'] ?? 'Guest'); ?></strong></p>
                <p>Email: <?= htmlspecialchars($booking['email'] ?? 'N/A'); ?></p>
                <p>Phone: <?= htmlspecialchars($booking['phone'] ?? 'N/A'); ?></p>
            </div>
            <div class="info-box" style="text-align: right;">
                <h4>Booking Status:</h4>
                <p>
                    <?php 
                        $st = strtolower($booking['status'] ?? 'pending');
                        $cls = 'badge-pending';
                        if ($st === 'confirmed') $cls = 'badge-confirmed';
                        if ($st === 'cancelled') $cls = 'badge-cancelled';
                    ?>
                    <span class="badge <?= $cls; ?>"><?= ucfirst($st); ?></span>
                </p>
                <p style="margin-top: 10px;">Booking Ref: <strong>#BK-<?= $booking['id']; ?></strong></p>
            </div>
        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th>Room Type</th>
                    <th>Check-In</th>
                    <th>Check-Out</th>
                    <th>Duration</th>
                    <th style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= htmlspecialchars($room_name); ?></td>
                    <td><?= date('d M, Y', strtotime($booking['check_in'])); ?></td>
                    <td><?= date('d M, Y', strtotime($booking['check_out'])); ?></td>
                    <td><?= $nights; ?> Night(s)</td>
                    <td style="text-align: right;">₹<?= number_format($booking['total_price'] ?? 0, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="total-section">
            Grand Total: ₹<?= number_format($booking['total_price'] ?? 0, 2); ?>
        </div>

        <div class="actions">
            <a href="profile.php" class="btn-invoice btn-back"><i class="fa-solid fa-arrow-left"></i> Back to Profile</a>
            <button onclick="window.print()" class="btn-invoice btn-print"><i class="fa-solid fa-print"></i> Print Invoice</button>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
