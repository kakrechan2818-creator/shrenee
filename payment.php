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
require_once __DIR__ . "/booking_payment_helpers.php";
if (!ensureBookingPaymentAccounting($conn)) {
    die("Could not initialize booking payment records.");
}

// Single Payment Handling & Direct Success Flow
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proceed_payment'])) {
    $payment_method = $_POST['payment_method'] ?? 'UPI';
    $is_pay_at_hotel = strtolower($payment_method) === 'payathotel';

    if ($is_pay_at_hotel) {
        $update_stmt = $conn->prepare("UPDATE bookings SET status = 'confirmed', payment_method = ? WHERE id = ? AND user_id = ?");
    } else {
        $update_stmt = $conn->prepare("UPDATE bookings SET status = 'confirmed', paid_amount = total_price, payment_method = ? WHERE id = ? AND user_id = ? AND total_price > paid_amount");
    }
    
    if ($update_stmt) {
        $update_stmt->bind_param("sii", $payment_method, $booking_id, $_SESSION['user_id']);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        $fallback_stmt = $conn->prepare("UPDATE bookings SET status = 'Confirmed' WHERE id = ? AND user_id = ?");
        $fallback_stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
        $fallback_stmt->execute();
        $fallback_stmt->close();
    }

    // Record the selected method and show the booking confirmation.
    header("Location: payment_success.php?booking_id=" . $booking_id);
    exit();
}

// Fetch booking details along with room name and room number from rooms table
$stmt = $conn->prepare("SELECT bookings.*, rooms.room_name, rooms.room_no, rooms.price AS room_base_price FROM bookings LEFT JOIN rooms ON bookings.room_type = rooms.id WHERE bookings.id = ? AND bookings.user_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    // Fallback query if join query doesn't match id
    $stmt->close();
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        header("Location: reserve.php");
        exit();
    }
}

$booking = $res->fetch_assoc();
$stmt->close();
$conn->close();

// Room name resolution
$display_room_name = '';
if (!empty($booking['room_name'])) {
    $display_room_name = $booking['room_name'] . (!empty($booking['room_no']) ? ' (' . $booking['room_no'] . ')' : '');
} else {
    $raw_room = $booking['room'] ?? $booking['room_type'] ?? 'deluxe';
    $room_names = [
        'deluxe'       => 'Deluxe Room',
        'super_deluxe' => 'Super Deluxe Room',
        'executive'    => 'Executive Suite',
        'presidential' => 'Presidential Suite'
    ];
    $display_room_name = $room_names[$raw_room] ?? ucwords(str_replace('_', ' ', $raw_room));
}

$total_amount = $booking['total_price'] ?? $booking['amount'] ?? 0;
$check_in_date = new DateTime($booking['check_in']);
$check_out_date = new DateTime($booking['check_out']);
$stay_nights = max(1, (int)$check_in_date->diff($check_out_date)->days);
$average_nightly_rate = (float)$total_amount / $stay_nights;
$paid_amount = getBookingPaidAmount($booking);
$amount_due = max(0, (float)$total_amount - $paid_amount);
$refund_due = max(0, $paid_amount - (float)$total_amount);
$is_paid = $amount_due <= 0.005;
$status = $is_paid ? 'Confirmed' : 'Pending';
$upi_payment_uri = sprintf(
    'upi://pay?pa=%s&pn=%s&am=%.2f&cu=INR',
    'shrenee@upi',
    rawurlencode('ShreNee Hotel'),
    $amount_due
);
$upi_qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . rawurlencode($upi_payment_uri);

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

    .payment-container {
        max-width: 680px;
        margin: 50px auto;
        padding: 0 20px;
    }

    .payment-card {
        background: var(--card-bg);
        border: 1px solid var(--border-gold);
        border-radius: 12px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.8);
        color: #fff;
    }

    .payment-header {
        text-align: center;
        border-bottom: 1px solid var(--border-gold);
        padding-bottom: 20px;
        margin-bottom: 25px;
    }

    .hotel-name {
        color: var(--gold);
        font-family: 'Cinzel', serif;
        font-size: 1.25rem;
        letter-spacing: 1.5px;
        margin-bottom: 10px;
    }

    .invoice-subtitle {
        color: #aaa;
        margin-top: 5px;
        font-size: 0.9rem;
    }

    .payment-card { background: #fff; color: #20242a; border-color: #d8dce2; border-radius: 4px; box-shadow: 0 8px 30px rgba(0,0,0,.2); }
    .payment-header { text-align: center; padding: 0 0 22px; margin-bottom: 24px; border-bottom: 1px solid #d9dde3; }
    .statement-top { display: flex; justify-content: space-between; align-items: center; text-align: left; padding: 4px 0 18px; margin-bottom: 22px; border-bottom: 3px solid var(--gold); }
    .hotel-name { color: #222; font-size: 1.35rem; letter-spacing: 1px; margin: 0; }
    .hotel-contact { text-align: right; color: #555; font-size: .78rem; line-height: 1.6; }
    .hotel-contact i { width: 15px; color: #9b7921; }
    .payment-header h2 { color: #20242a; background: none; -webkit-text-fill-color: #20242a; font-size: 1.5rem; }
    .invoice-subtitle { color: #555; }
    .invoice-section { margin: 22px 0; }
    .invoice-section h3 { color: #303640; font-size: .95rem; margin: 0 0 9px; padding-bottom: 6px; border-bottom: 1px solid #dfe2e7; }
    .invoice-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 28px; }
    .payment-card .bill-row { padding: 8px 0; border-bottom: 1px solid #edf0f3; gap: 15px; }
    .payment-card .bill-row label { color: #626a75; font-size: .85rem; }
    .payment-card .bill-row span { color: #20242a; font-size: .88rem; }
    .billing-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
    .billing-table th { padding: 9px 8px; text-align: left; background: #f1f3f5; color: #444b55; font-weight: 600; }
    .billing-table td { padding: 10px 8px; border-bottom: 1px solid #e5e8ec; color: #303640; }
    .billing-table .numeric { text-align: right; white-space: nowrap; }
    .invoice-totals { width: min(100%, 340px); margin: 14px 0 0 auto; }
    .invoice-totals .bill-row { padding: 7px 0; }
    .payment-card .invoice-totals .bill-row label, .payment-card .invoice-totals .bill-row span { color: #333; }
    .payment-card .invoice-totals .total-row { border-top: 2px solid #424852; border-bottom: 0; margin-top: 5px; }
    .payment-card .invoice-totals .total-row span { color: #111; font-size: 1.15rem; }
    .payment-card .status-paid { color: #14743d !important; border-color: #51a875; background: #edf8f1; }
    .payment-card .status-pending { color: #946b00 !important; border-color: #d5b342; background: #fff9e7; }

    .payment-header h2 {
        font-family: 'Cinzel', serif;
        margin: 0;
        background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .bill-details { margin-bottom: 25px; }

    .bill-row {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }

    .bill-row label {
        color: #aaa;
        font-size: 0.95rem;
        font-weight: 500;
    }

    .bill-row span {
        font-weight: 600;
        text-align: right;
        color: #fff;
    }

    .total-row {
        border-top: 2px dashed var(--border-gold);
        border-bottom: 2px dashed var(--border-gold);
        margin-top: 15px;
        padding: 15px 0;
        font-size: 1.2rem;
        font-weight: bold;
    }

    .total-row label { color: #fff; }

    .total-row span {
        color: var(--gold);
        font-size: 1.4rem;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 0.85rem;
    }

    .status-paid {
        background: rgba(40, 167, 69, 0.2);
        color: #28a745;
        border: 1px solid #28a745;
    }

    .status-pending {
        background: rgba(255, 193, 7, 0.2);
        color: #ffc107;
        border: 1px solid #ffc107;
    }

    .payment-options-sec {
        margin: 25px 0 20px 0;
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid var(--border-gold);
        border-radius: 10px;
        padding: 20px;
    }

    .payment-options-sec h3 {
        font-size: 1.05rem;
        color: var(--gold);
        margin-bottom: 15px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .payment-methods-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        gap: 10px;
        margin-bottom: 20px;
    }

    .method-card {
        background: rgba(0, 0, 0, 0.6);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        padding: 12px;
        text-align: center;
        cursor: pointer;
        transition: 0.3s;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
    }

    .method-card input { display: none; }

    .method-card i {
        font-size: 1.4rem;
        color: #aaa;
    }

    .method-card span {
        font-size: 0.85rem;
        color: #ccc;
    }

    .method-card:hover, .method-card.active {
        border-color: var(--gold);
        background: rgba(212, 175, 55, 0.1);
    }

    .method-card.active i, .method-card.active span {
        color: var(--gold);
        font-weight: bold;
    }

    .method-details-box {
        display: none;
        background: rgba(0, 0, 0, 0.5);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 8px;
        padding: 15px;
        margin-top: 15px;
    }

    .method-details-box.active { display: block; }

    .qr-box { text-align: center; }

    .qr-box img {
        width: 220px;
        height: 220px;
        max-width: 100%;
        object-fit: contain;
        background: #fff;
        padding: 8px;
        box-sizing: border-box;
        border-radius: 8px;
        border: 2px solid var(--gold);
        margin: 10px 0;
    }

    .form-field { margin-bottom: 12px; }

    .form-field label {
        display: block;
        font-size: 0.8rem;
        color: #aaa;
        margin-bottom: 5px;
    }

    .form-field input, .form-field select {
        width: 100%;
        padding: 10px;
        background: rgba(0, 0, 0, 0.8);
        border: 1px solid var(--border-gold);
        border-radius: 5px;
        color: #fff;
        font-size: 0.9rem;
        box-sizing: border-box;
    }

    .input-row { display: flex; gap: 10px; }

    .button-group {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 25px;
    }

    .btn-pay-success {
        width: 100%;
        background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
        color: #000;
        border: none;
        padding: 14px;
        border-radius: 8px;
        font-weight: bold;
        font-size: 1rem;
        cursor: pointer;
        transition: 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-pay-success:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }

    .btn-print {
        width: 100%;
        background: transparent;
        color: var(--gold);
        border: 1px solid var(--gold);
        padding: 12px;
        border-radius: 8px;
        font-size: 0.95rem;
        font-weight: bold;
        cursor: pointer;
        transition: 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-print:hover {
        background: var(--gold);
        color: #000;
    }

    /* Custom Popup Modal CSS */
    .custom-alert-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.8);
        z-index: 9999;
        justify-content: center;
        align-items: center;
    }
    .custom-alert-box {
        background: rgba(20, 20, 20, 0.95);
        border: 1px solid var(--border-gold);
        padding: 30px;
        border-radius: 10px;
        text-align: center;
        color: #fff;
        max-width: 400px;
        width: 90%;
        box-shadow: 0 10px 25px rgba(0,0,0,0.5);
    }
    .custom-alert-box h3 {
        color: var(--gold);
        margin-bottom: 15px;
        font-family: 'Cinzel', serif;
    }
    .custom-alert-box p {
        color: #ccc;
        margin-bottom: 20px;
        font-size: 0.95rem;
    }
    .custom-alert-btn {
        background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
        color: #000;
        border: none;
        padding: 10px 25px;
        font-weight: bold;
        border-radius: 5px;
        cursor: pointer;
    }

    @media print {
        @page { size: A4; margin: 18mm; }
        header, footer, .button-group, .payment-options-sec { display: none !important; }
        body { background: #fff !important; color: #000 !important; overflow: visible !important; }
        .payment-container { max-width: none !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .payment-card { border: 1px solid #333 !important; border-radius: 4px !important; box-shadow: none !important; color: #000 !important; background: #fff !important; padding: 28px !important; }
        .hotel-name { color: #000 !important; }
        .invoice-subtitle { color: #333 !important; }
        .payment-header h2, .total-row span, .bill-row span, .bill-row label { color: #000 !important; -webkit-text-fill-color: #000 !important; }
        .bill-row { border-bottom: 1px solid #ddd !important; break-inside: avoid; }
        .total-row { border-color: #777 !important; }
        .status-badge { color: #000 !important; border-color: #333 !important; background: #fff !important; }
        .button-group { display: none !important; }
    }
    @media (max-width: 600px) { .statement-top { align-items: flex-start; gap: 14px; flex-direction: column; } .hotel-contact { text-align: left; } .invoice-grid { grid-template-columns: 1fr; } .billing-table { font-size: .74rem; } }
</style>

<div class="payment-container">
    <div class="payment-card">
        
        <div class="payment-header">
            <div class="statement-top">
                <div class="hotel-name">SHRENEE HOTEL & RESORT</div>
                <div class="hotel-contact">
                    <div><i class="fa-solid fa-location-dot"></i> Near ISKON Temple, 150ft Road, Rajkot, Gujarat 360015</div>
                    <div><i class="fa-solid fa-phone"></i> +91 98765 43210</div>
                    <div><i class="fa-solid fa-envelope"></i> info@shreneelounge.com</div>
                </div>
            </div>
            <h2><i class="fa-solid fa-receipt"></i> BOOKING INVOICE</h2>
            <p class="invoice-subtitle">Booking ID: #BK-<?= htmlspecialchars((string)$booking['id'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="invoice-section">
            <h3>Customer Information</h3>
            <div class="invoice-grid">
                <div class="bill-row"><label>Name</label><span><?= htmlspecialchars($booking['name'] ?? 'Guest', ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="bill-row"><label>Phone Number</label><span><?= htmlspecialchars($booking['phone'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="bill-row"><label>Email</label><span><?= htmlspecialchars($booking['email'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="bill-row"><label>Payment Status</label><span><?php if ($is_paid): ?><span class="status-badge status-paid">Paid</span><?php else: ?><span class="status-badge status-pending">Unpaid</span><?php endif; ?></span></div>
            </div>
        </div>

        <div class="invoice-section">
            <h3>Reservation Details</h3>
            <div class="invoice-grid">
                <div class="bill-row"><label>Check-In Date</label><span><?= date('d M Y', strtotime($booking['check_in'])) ?></span></div>
                <div class="bill-row"><label>Check-Out Date</label><span><?= date('d M Y', strtotime($booking['check_out'])) ?></span></div>
                <div class="bill-row"><label>Room Type</label><span><?= htmlspecialchars($display_room_name, ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="bill-row"><label>Number of Guests</label><span><?= (int)($booking['adults'] ?? 1) ?> Adults<?= !empty($booking['children']) ? ', ' . (int)$booking['children'] . ' Children' : '' ?></span></div>
                <div class="bill-row"><label>Duration of Stay</label><span><?= $stay_nights ?> <?= $stay_nights === 1 ? 'Night' : 'Nights' ?></span></div>
            </div>
        </div>

        <div class="invoice-section">
            <h3>Billing Details</h3>
            <table class="billing-table">
                <thead><tr><th>Description</th><th class="numeric">Quantity</th><th class="numeric">Unit Price</th><th class="numeric">Total</th></tr></thead>
                <tbody><tr><td><?= htmlspecialchars($display_room_name, ENT_QUOTES, 'UTF-8') ?> stay</td><td class="numeric"><?= $stay_nights ?> night<?= $stay_nights === 1 ? '' : 's' ?></td><td class="numeric">&#8377;<?= number_format($average_nightly_rate, 2) ?></td><td class="numeric">&#8377;<?= number_format($total_amount, 2) ?></td></tr></tbody>
            </table>
            <div class="invoice-totals">
                <div class="bill-row"><label>Subtotal</label><span>&#8377;<?= number_format($total_amount, 2) ?></span></div>
                <?php if ($paid_amount > 0): ?><div class="bill-row"><label>Already Paid</label><span>&#8377;<?= number_format($paid_amount, 2) ?></span></div><?php endif; ?>
                <?php if ($refund_due > 0.005): ?><div class="bill-row"><label>Refund Due at Hotel</label><span>&#8377;<?= number_format($refund_due, 2) ?></span></div><?php endif; ?>
                <div class="bill-row total-row"><label><?= $amount_due > 0.005 ? 'Balance Due' : 'Total Amount' ?></label><span>&#8377;<?= number_format($amount_due > 0.005 ? $amount_due : $total_amount, 2) ?></span></div>
            </div>
        </div>
        <form id="paymentForm" method="POST" action="">
            <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">

            <?php if (!$is_paid): ?>
            <div class="payment-options-sec">
                <h3>Select Payment Method</h3>
                <div class="payment-methods-grid">
                    <label class="method-card active" onclick="selectPayment('UPI', this)" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectPayment('UPI', this)}">
                        <input type="radio" name="payment_method" value="UPI" checked>
                        <i class="fa-solid fa-qrcode"></i>
                        <span>UPI / QR</span>
                    </label>

                    <label class="method-card" onclick="selectPayment('Card', this)" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectPayment('Card', this)}">
                        <input type="radio" name="payment_method" value="Card">
                        <i class="fa-solid fa-credit-card"></i>
                        <span>Card</span>
                    </label>

                    <label class="method-card" onclick="selectPayment('NetBanking', this)" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectPayment('NetBanking', this)}">
                        <input type="radio" name="payment_method" value="NetBanking">
                        <i class="fa-solid fa-building-columns"></i>
                        <span>NetBanking</span>
                    </label>

                    <label class="method-card" onclick="selectPayment('PayAtHotel', this)" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectPayment('PayAtHotel', this)}">
                        <input type="radio" name="payment_method" value="PayAtHotel">
                        <i class="fa-solid fa-hotel"></i>
                        <span>Pay At Hotel</span>
                    </label>
                </div>

                <div id="details-UPI" class="method-details-box active">
                    <div class="qr-box">
                        <p style="font-size: 0.85rem; color: #ccc; margin: 0;">Scan & Pay via Google Pay / PhonePe / Paytm</p>
                        <img src="<?= htmlspecialchars($upi_qr_url, ENT_QUOTES, 'UTF-8') ?>" onerror="this.onerror=null;this.src='payment.jpg';" alt="UPI payment QR code" width="220" height="220">
                        <div class="form-field">
                            <label>Enter UPI ID</label>
                            <input type="text" id="upi_id_input" placeholder="example@upi">
                        </div>
                    </div>
                </div>

                <div id="details-Card" class="method-details-box">
                    <div class="form-field">
                        <label>Cardholder Name</label>
                        <input type="text" id="card_holder" placeholder="John Doe">
                    </div>
                    <div class="form-field">
                        <label>Card Number</label>
                        <input type="text" id="card_number" maxlength="19" placeholder="1234 5678 9012 3456">
                    </div>
                    <div class="input-row">
                        <div class="form-field" style="flex:1;">
                            <label>Expiry Date</label>
                            <input type="text" id="card_expiry" placeholder="MM/YY">
                        </div>
                        <div class="form-field" style="flex:1;">
                            <label>CVV</label>
                            <input type="password" id="card_cvv" maxlength="4" placeholder="***">
                        </div>
                    </div>
                </div>

                <div id="details-NetBanking" class="method-details-box">
                    <div class="form-field">
                        <label>Select Bank</label>
                        <select id="bank_select">
                            <option value="">-- Choose Your Bank --</option>
                            <option value="SBI">State Bank of India</option>
                            <option value="HDFC">HDFC Bank</option>
                            <option value="ICICI">ICICI Bank</option>
                            <option value="AXIS">Axis Bank</option>
                        </select>
                    </div>
                </div>

                <div id="details-PayAtHotel" class="method-details-box">
                    <p style="font-size: 0.9rem; color: #fcf6ba; margin: 0; text-align: center;">
                        <i class="fa-solid fa-circle-info"></i> Pay &#8377;<?= number_format($amount_due, 2) ?> at the hotel front desk during check-in by cash, card, or UPI. This amount will remain due until you pay at the hotel.
                    </p>
                </div>
            </div>
            <?php endif; ?>

            <div class="button-group">
                <?php if (!$is_paid): ?>
                <button type="submit" name="proceed_payment" class="btn-pay-success">
                    <i class="fa-solid fa-shield-halved"></i> Proceed to Secure Payment (₹<?= number_format($amount_due, 2) ?>)
                </button>
                <?php endif; ?>

                <button type="button" onclick="window.print()" class="btn-print">
                    <i class="fa-solid fa-print"></i> Print Invoice
                </button>
            </div>
        </form>

    </div>
</div>

<!-- Custom Popup Modal -->
<div id="customAlert" class="custom-alert-overlay">
    <div class="custom-alert-box">
        <h3>Please Fill The Details</h3>
        <p id="alertMessage">Please fill in all the payment details before proceeding!</p>
        <button type="button" class="custom-alert-btn" onclick="closeCustomAlert()">OK</button>
    </div>
</div>

<script>
    function selectPayment(method, element) {
        document.querySelectorAll('.method-card').forEach(card => card.classList.remove('active'));
        element.classList.add('active');

        element.querySelector('input[type="radio"]').checked = true;

        document.querySelectorAll('.method-details-box').forEach(box => box.classList.remove('active'));
        const targetBox = document.getElementById('details-' + method);
        if (targetBox) {
            targetBox.classList.add('active');
        }
        const submitButton = document.querySelector('.btn-pay-success');
        if (submitButton) {
            submitButton.innerHTML = method === 'PayAtHotel'
                ? '<i class="fa-solid fa-hotel"></i> Confirm Booking — Pay at Hotel (₹<?= number_format($amount_due, 2) ?> due)'
                : '<i class="fa-solid fa-shield-halved"></i> Proceed to Secure Payment (₹<?= number_format($amount_due, 2) ?>)';
        }
    }

    function showCustomAlert(msg) {
        if (msg) {
            document.getElementById('alertMessage').innerText = msg;
        }
        document.getElementById('customAlert').style.display = 'flex';
    }

    function closeCustomAlert() {
        document.getElementById('customAlert').style.display = 'none';
    }

    // Validation on Submit
    const paymentForm = document.getElementById('paymentForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            const selectedMethodInput = document.querySelector('input[name="payment_method"]:checked');
            if (!selectedMethodInput) return;
            
            const method = selectedMethodInput.value;

            if (method === 'UPI') {
                const upiInput = document.getElementById('upi_id_input');
                if (upiInput && upiInput.value.trim() === '') {
                    e.preventDefault();
                    showCustomAlert('Please enter your UPI ID before proceeding!');
                    return false;
                }
            } else if (method === 'Card') {
                const holder = document.getElementById('card_holder');
                const number = document.getElementById('card_number');
                const expiry = document.getElementById('card_expiry');
                const cvv = document.getElementById('card_cvv');

                if (holder.value.trim() === '' || number.value.trim() === '' || expiry.value.trim() === '' || cvv.value.trim() === '') {
                    e.preventDefault();
                    showCustomAlert('Please fill in all card details before proceeding!');
                    return false;
                }
            } else if (method === 'NetBanking') {
                const bankSelect = document.getElementById('bank_select');
                if (bankSelect && bankSelect.value === '') {
                    e.preventDefault();
                    showCustomAlert('Please select your bank before proceeding!');
                    return false;
                }
            }
        });
    }
</script>

<?php include 'footer.php'; ?>
