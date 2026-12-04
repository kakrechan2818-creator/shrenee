<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "shrenee_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
require_once __DIR__ . '/food_order_helpers.php';
if (!ensureFoodOrderAccounting($conn)) {
    die('Could not initialize food order payment records.');
}

$food_user_id = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$existing_order_id = (int)($_GET['order_id'] ?? 0);

$allowed_delivery_locations = ['Restaurant'];
for ($table_number = 1; $table_number <= 5; $table_number++) {
    $allowed_delivery_locations[] = "Restaurant Table {$table_number}";
}

$delivery_room_stmt = $conn->prepare("SELECT DISTINCT r.room_no, r.category FROM rooms r INNER JOIN bookings b ON TRIM(b.room_type) = CAST(r.id AS CHAR) WHERE b.user_id = ? AND LOWER(b.status) IN ('pending', 'confirmed') AND b.check_out > CURDATE() ORDER BY r.room_no");
if ($delivery_room_stmt) {
    $delivery_room_stmt->bind_param("i", $food_user_id);
    $delivery_room_stmt->execute();
    $delivery_room_result = $delivery_room_stmt->get_result();
    while ($delivery_room = $delivery_room_result->fetch_assoc()) {
        $allowed_delivery_locations[] = 'Room ' . $delivery_room['room_no'] . ' (' . $delivery_room['category'] . ')';
    }
    $delivery_room_stmt->close();
}

// Order Form Post Thaya Pachi Processing ane Database Ma Save Karva Mate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proceed_payment'])) {
    $payment_method = $_POST['payment_method'] ?? 'UPI';
    $user_id = $food_user_id;

    if ($existing_order_id > 0) {
        $existing_stmt = $conn->prepare("SELECT id, total_amount, paid_amount FROM food_orders WHERE id = ? AND user_id = ?");
        $existing_stmt->bind_param("ii", $existing_order_id, $user_id);
        $existing_stmt->execute();
        $existing_result = $existing_stmt->get_result();
        $existing_order = $existing_result ? $existing_result->fetch_assoc() : null;
        $existing_stmt->close();

        if (!$existing_order) {
            http_response_code(404);
            die('Food order not found.');
        }

        $existing_total = (float)$existing_order['total_amount'];
        $existing_paid = (float)$existing_order['paid_amount'];
        $existing_due = max(0, $existing_total - $existing_paid);
        if ($existing_due <= 0.005) {
            header("Location: order_success.php?order_id=" . $existing_order_id);
            exit();
        }

        $updated_paid = $existing_paid + $existing_due;
        $pay_update = $conn->prepare("UPDATE food_orders SET paid_amount = ?, payment_method = ?, status = 'Confirmed' WHERE id = ? AND user_id = ?");
        $pay_update->bind_param("dsii", $updated_paid, $payment_method, $existing_order_id, $user_id);
        if (!$pay_update->execute()) {
            $pay_update->close();
            die('Could not update the food order payment. Please try again.');
        }
        $pay_update->close();
        header("Location: order_success.php?order_id=" . $existing_order_id);
        exit();
    }

    $cart_data      = $_POST['cart_data'] ?? '[]';
    $total_amount   = max(0, (float)($_POST['total_amount'] ?? 0));
    $deliver_to     = trim($_POST['deliver_to'] ?? '');
    $instructions   = $_POST['instructions'] ?? '';

    if (!in_array($deliver_to, $allowed_delivery_locations, true)) {
        header("Location: food.php?error=" . urlencode("Please choose one of your booked rooms or a restaurant table."));
        exit();
    }

    $initial_paid_amount = strtolower($payment_method) === 'payathotel' ? 0 : $total_amount;
    $initial_status = $initial_paid_amount + 0.005 >= $total_amount ? 'Confirmed' : 'Pending';
    $insert_stmt = $conn->prepare("INSERT INTO food_orders (user_id, cart_items, total_amount, paid_amount, previous_total_amount, deliver_to, instructions, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($insert_stmt) {
        $insert_stmt->bind_param("isdddssss", $user_id, $cart_data, $total_amount, $initial_paid_amount, $total_amount, $deliver_to, $instructions, $payment_method, $initial_status);
        $insert_stmt->execute();
        $order_id = $conn->insert_id;
        $insert_stmt->close();
    } else {
        $order_id = rand(1000, 9999);
    }

    $conn->close();

    header("Location: food_success.php?order_id=" . $order_id . "&amount=" . $total_amount);
    exit();
}

// --- Dynamic Support for both GET (order_id) and POST (cart checkout) ---
$order_id = $existing_order_id;
$cart_items = [];
$total_amount = 0;
$paid_amount = 0;
$previous_total_amount = 0;
$amount_due = 0;
$refund_due = 0;
$is_existing_order = false;
$deliver_to = '';
$instructions = '';
$cart_data_json = '[]';

if ($order_id > 0) {
    // Jo URL ma order_id aayo hoy toh database mathi fetch karo
    $stmt = $conn->prepare("SELECT * FROM food_orders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $order_row = $res->fetch_assoc();
        $is_existing_order = true;
        $total_amount   = $order_row['total_amount'];
        $paid_amount = (float)($order_row['paid_amount'] ?? 0);
        $previous_total_amount = (float)($order_row['previous_total_amount'] ?? $total_amount);
        $amount_due = max(0, (float)$total_amount - $paid_amount);
        $refund_due = max(0, $paid_amount - (float)$total_amount);
        $deliver_to     = $order_row['deliver_to'] ?? '';
        $instructions   = $order_row['instructions'] ?? '';
        $cart_data_json = $order_row['cart_items'] ?? '[]';
        
        $decoded = json_decode($cart_data_json, true);
        if (is_array($decoded)) {
            $cart_items = $decoded;
        } else {
            $cart_items = [['name' => $cart_data_json ?: 'Food Item', 'qty' => 1, 'price' => $total_amount]];
        }
    }
    $stmt->close();
} else {
    // Jo food.php mathi POST thi aayo hoy
    $cart_data_json = $_POST['cart_data'] ?? '[]';
    $total_amount   = $_POST['total_amount'] ?? 0;
    $deliver_to     = trim($_POST['deliver_to'] ?? '');
    $instructions   = $_POST['instructions'] ?? '';
    $cart_items     = json_decode($cart_data_json, true) ?? [];

    if (!in_array($deliver_to, $allowed_delivery_locations, true)) {
        header("Location: food.php?error=" . urlencode("Please choose one of your booked rooms or a restaurant table."));
        exit();
    }
}

$payable_amount = $is_existing_order ? $amount_due : (float)$total_amount;
$upi_payment_uri = sprintf(
    'upi://pay?pa=%s&pn=%s&am=%.2f&cu=INR',
    'shrenee@upi',
    rawurlencode('ShreNee Hotel'),
    $payable_amount
);
$upi_qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . rawurlencode($upi_payment_uri);
if ($is_existing_order && $amount_due <= 0.005) {
    header("Location: order_success.php?order_id=" . $order_id);
    exit();
}

if (empty($cart_items) && $total_amount <= 0) {
    header("Location: food.php");
    exit();
}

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
        padding: 10px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        font-size: 0.9rem;
    }

    .bill-row label {
        color: #aaa;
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
        header, footer, .button-group, .payment-options-sec { display: none !important; }
        body { background: #fff !important; color: #000 !important; }
        .payment-card { border: 1px solid #000 !important; box-shadow: none !important; color: #000 !important; background: #fff !important; }
        .payment-header h2, .total-row span, .bill-row span, .bill-row label { color: #000 !important; -webkit-text-fill-color: #000 !important; }
    }
</style>

<div class="payment-container">
    <div class="payment-card">
        
        <div class="payment-header">
            <h2><i class="fa-solid fa-utensils"></i> FOOD ORDER INVOICE</h2>
            <p style="color: #aaa; margin-top: 5px; font-size: 0.9rem;">ShreNee Hotel & Resort Dining Checkout</p>
        </div>

        <div class="bill-details">
            <div style="font-weight: bold; color: var(--gold); margin-bottom: 10px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;">Ordered Items:</div>
            
            <?php foreach ($cart_items as $item): ?>
            <div class="bill-row">
                <label><?= htmlspecialchars($item['name'] ?? 'Item') ?> (x<?= $item['qty'] ?? 1 ?>)</label>
                <span>₹<?= number_format(($item['price'] ?? 0) * ($item['qty'] ?? 1), 2) ?></span>
            </div>
            <?php endforeach; ?>

            <div class="bill-row" style="margin-top: 15px;">
                <label>Delivery Location:</label>
                <span style="color: var(--gold-light);"><?= htmlspecialchars($deliver_to) ?></span>
            </div>

            <?php if (!empty($instructions)): ?>
            <div class="bill-row">
                <label>Instructions:</label>
                <span><?= htmlspecialchars($instructions) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($is_existing_order): ?>
            <div class="bill-row"><label>Previous Food Total:</label><span>&#8377;<?= number_format($previous_total_amount, 2) ?></span></div>
            <div class="bill-row"><label>Updated Food Total:</label><span>&#8377;<?= number_format($total_amount, 2) ?></span></div>
            <div class="bill-row"><label>Already Paid:</label><span>&#8377;<?= number_format($paid_amount, 2) ?></span></div>
            <?php if ($amount_due > 0.005): ?>
                <div class="bill-row total-row"><label>Additional Amount to Pay Online:</label><span>&#8377;<?= number_format($amount_due, 2) ?></span></div>
            <?php elseif ($refund_due > 0.005): ?>
                <div class="bill-row"><label>Refund / Adjustment at Hotel:</label><span>&#8377;<?= number_format($refund_due, 2) ?></span></div>
            <?php else: ?>
                <div class="bill-row"><label>Payment Status:</label><span>Paid in full</span></div>
            <?php endif; ?>
            <?php endif; ?>

            <div class="bill-row total-row">
                <label>Total Payable:</label>
                <span>₹<?= number_format($total_amount, 2) ?></span>
            </div>
        </div>

        <form id="paymentForm" method="POST" action="">
            <input type="hidden" name="cart_data" value="<?= htmlspecialchars($cart_data_json) ?>">
            <input type="hidden" name="total_amount" value="<?= $total_amount ?>">
            <input type="hidden" name="deliver_to" value="<?= htmlspecialchars($deliver_to) ?>">
            <input type="hidden" name="instructions" value="<?= htmlspecialchars($instructions) ?>">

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

                    <?php if (!$is_existing_order): ?>
                    <label class="method-card" onclick="selectPayment('PayAtHotel', this)" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectPayment('PayAtHotel', this)}">
                        <input type="radio" name="payment_method" value="PayAtHotel">
                        <i class="fa-solid fa-hotel"></i>
                        <span>Pay At Room</span>
                    </label>
                    <?php endif; ?>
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

                <?php if (!$is_existing_order): ?>
                <div id="details-PayAtHotel" class="method-details-box">
                    <p style="font-size: 0.9rem; color: #fcf6ba; margin: 0; text-align: center;">
                        <i class="fa-solid fa-circle-info"></i> Pay &#8377;<?= number_format($payable_amount, 2) ?> with your room bill or directly to the delivery person. This order will remain unpaid until then.
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <div class="button-group">
                <button type="submit" name="proceed_payment" class="btn-pay-success">
                    <i class="fa-solid fa-shield-halved"></i> <?= $is_existing_order ? 'Pay Online Difference' : 'Confirm Food Order' ?> (&#8377;<?= number_format($payable_amount, 2) ?>)
                </button>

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
                ? '<i class="fa-solid fa-hotel"></i> Confirm Order — Pay at Room (₹<?= number_format($payable_amount, 2) ?> due)'
                : '<i class="fa-solid fa-shield-halved"></i> <?= $is_existing_order ? 'Pay Online Difference' : 'Confirm Food Order' ?> (₹<?= number_format($payable_amount, 2) ?>)';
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
