<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require a signed-in customer before showing the reservation form.
if (empty($_SESSION['user_id'])) {
    $return_url = 'reserve.php';
    $reservation_params = array_intersect_key($_GET, array_flip(['room', 'room_id', 'check_in', 'check_out', 'promo']));
    if ($reservation_params) {
        $return_url .= '?' . http_build_query($reservation_params);
    }
    header('Location: login.php?redirect=' . urlencode($return_url));
    exit();
}

include "header.php";

// Database Connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db";

$conn = new mysqli($db_host,$db_user, $db_pass,$db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Retrieve auto-passed data from URL securely
$selected_room      = isset($_GET['room_id']) ? trim($_GET['room_id']) : (isset($_GET['room']) ? trim($_GET['room']) : '');
$selected_checkin   = isset($_GET['check_in']) ? trim($_GET['check_in']) : date('Y-m-d');
$selected_checkout  = isset($_GET['check_out']) ? trim($_GET['check_out']) : date('Y-m-d', strtotime('+1 day'));
$selected_promo     = isset($_GET['promo']) ? trim($_GET['promo']) : '';
$error_msg          = isset($_GET['error']) ? trim($_GET['error']) : '';$success_msg        = isset($_GET['msg']) ? trim($_GET['msg']) : '';
?>

<style>
    /* RESERVATION PAGE PREMIUM STYLES */
    .reserve-hero {
        padding: 60px 5% 30px 5%;
        text-align: center;
    }

    .reserve-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 2.8rem;
        color: var(--gold-primary, #d4af37);
        margin-bottom: 10px;
    }

    .reserve-hero p {
        color: var(--text-light, #cccccc);
        font-size: 1rem;
    }

    .reserve-container {
        padding: 30px 5% 80px 5%;
        max-width: 950px;
        margin: 0 auto;
    }

    .reserve-card {
        background: var(--bg-dark-card, #121212);
        border: 1px solid var(--border-gold, #d4af37);
        border-radius: 12px;
        padding: 40px;
        backdrop-filter: blur(12px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.8);
    }

    .alert-msg {
        padding: 12px 20px;
        border-radius: 6px;
        margin-bottom: 20px;
        font-size: 0.95rem;
        text-align: center;
    }
    .alert-error {
        background: rgba(220, 53, 69, 0.2);
        border: 1px solid #dc3545;
        color: #ff6b6b;
    }
    .alert-success {
        background: rgba(40, 167, 69, 0.2);
        border: 1px solid #28a745;
        color: #2ecc71;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        color: var(--gold-light, #f3e5ab);
        font-size: 0.85rem;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group input, .form-group select, .form-group textarea {
        background: rgba(0,0,0,0.7);
        border: 1px solid var(--border-gold, #d4af37);
        color: #fff;
        padding: 12px;
        border-radius: 6px;
        font-size: 0.95rem;
        outline: none !important;
        transition: 0.3s;
    }

    input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1);
        cursor: pointer;
    }

    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        border-color: var(--gold-primary, #d4af37);
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.4);
    }

    /* PREMIUM LIVE PRICE SUMMARY BOX */
    .price-summary-box {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.1) 0%, rgba(0, 0, 0, 0.8) 100%);
        border: 1px solid var(--border-gold, #d4af37);
        border-radius: 8px;
        padding: 20px;
        margin: 25px 0;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 15px;
        text-align: center;
    }

    .summary-item {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .summary-label {
        font-size: 0.75rem;
        color: #aaa;
        text-transform: uppercase;
        margin-bottom: 5px;
    }

    .summary-value {
        font-size: 1.2rem;
        font-weight: 700;
        color: #fff;
    }

    .summary-value.highlight {
        color: var(--gold-primary, #d4af37);
        font-size: 1.6rem;
    }

    .summary-value.discount-text {
        color: #2ecc71;
    }

    /* PAYMENT METHOD SECTIONS STYLES */
    .payment-section {
        margin: 25px 0;
        padding: 20px;
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 8px;
    }

    .payment-section h3 {
        color: var(--gold-primary, #d4af37);
        font-size: 1.1rem;
        margin-bottom: 15px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .payment-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
    }

    .payment-label {
        display: flex;
        align-items: center;
        gap: 10px;
        background: rgba(0,0,0,0.6);
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 12px 15px;
        border-radius: 6px;
        cursor: pointer;
        color: #fff;
        font-size: 0.9rem;
        transition: 0.3s;
    }

    .payment-label:hover {
        border-color: var(--gold-primary, #d4af37);
    }

    .payment-label input[type="radio"] {
        accent-color: var(--gold-primary, #d4af37);
        cursor: pointer;
    }

    .btn-submit-booking {
        width: 100%;
        background: var(--gold-gradient, linear-gradient(45deg, #d4af37, #f3e5ab));
        color: #000;
        font-weight: 700;
        border: none;
        padding: 15px;
        border-radius: 6px;
        font-size: 1rem;
        text-transform: uppercase;
        cursor: pointer;
        transition: 0.3s;
        margin-top: 10px;
        outline: none !important;
    }

    .btn-submit-booking:hover {
        box-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
        transform: translateY(-2px);
    }

    /* MODAL POPUP STYLES FOR ALL METHODS */
    .modal-overlay {
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.85);
        backdrop-filter: blur(8px);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }
    .modal-content-box {
        background: #1a1a1a;
        border: 2px solid var(--gold-primary, #d4af37);
        border-radius: 12px;
        padding: 30px;
        width: 90%;
        max-width: 420px;
        text-align: center;
        box-shadow: 0 15px 35px rgba(0,0,0,0.9);
    }
    .modal-content-box h3 {
        color: var(--gold-primary, #d4af37);
        margin-bottom: 15px;
        font-size: 1.4rem;
    }
    .modal-content-box p {
        color: #ccc;
        font-size: 0.95rem;
        margin-bottom: 20px;
    }
    .qr-box {
        background: #fff;
        padding: 15px;
        border-radius: 8px;
        display: inline-block;
        margin-bottom: 15px;
    }
    .qr-box img {
        width: 180px;
        height: 180px;
        display: block;
    }
    .amount-display-tag {
        font-size: 1.3rem;
        font-weight: bold;
        color: #2ecc71;
        margin-bottom: 20px;
    }
    .modal-input-group {
        text-align: left;
        margin-bottom: 15px;
    }
    .modal-input-group label {
        color: #f3e5ab;
        font-size: 0.85rem;
        display: block;
        margin-bottom: 5px;
        text-transform: uppercase;
    }
    .modal-input-group input, .modal-input-group select {
        width: 100%;
        background: rgba(0,0,0,0.8);
        border: 1px solid var(--border-gold, #d4af37);
        color: #fff;
        padding: 10px;
        border-radius: 6px;
        font-size: 0.95rem;
        outline: none;
    }
    .modal-btn-row {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }
    .btn-confirm-modal {
        flex: 1;
        background: #2ecc71;
        color: #fff;
        border: none;
        padding: 12px;
        border-radius: 6px;
        font-weight: bold;
        cursor: pointer;
    }
    .btn-cancel-modal {
        flex: 1;
        background: #dc3545;
        color: #fff;
        border: none;
        padding: 12px;
        border-radius: 6px;
        font-weight: bold;
        cursor: pointer;
    }
</style>

<section class="reserve-hero">
    <h1>Reserve Your Luxury Stay</h1>
    <p>Book your suite or dining experience at ShreNee Hotel & Resort easily.</p>
</section>

<div class="reserve-container">
    <div class="reserve-card">

        <!-- Notification Alerts -->
        <?php if (!empty($error_msg)): ?>
            <div class="alert-msg alert-error">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
            <div class="alert-msg alert-success">
                <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success_msg) ?>
            </div>
        <?php endif; ?>

        <form action="reserve_process.php" method="POST" id="bookingForm" onsubmit="return handleFormSubmit(event)">
            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required placeholder="Enter your full name" value="<?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['user_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="Enter your email" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>">
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" id="phone" required inputmode="numeric" pattern="[0-9]{10}" minlength="10" maxlength="10" title="Please enter exactly 10 digits" placeholder="Enter your 10-digit phone number" value="<?= htmlspecialchars($_SESSION['phone'] ?? $_SESSION['user_phone'] ?? $_SESSION['mobile'] ?? '') ?>" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)">
                </div>
                <div class="form-group">
                    <label>Select Room Category</label>
                    <select name="room" id="roomType" required onchange="calculateTotal()">
                        <option value="">Select Room Category</option>
                        <?php
                        $room_query = "SELECT * FROM rooms";
                        $room_result = $conn->query($room_query);
                        if ($room_result &&$room_result->num_rows > 0) {
                            while($r = $room_result->fetch_assoc()) {
                                $requested_room_key = strtolower(preg_replace('/[^a-z0-9]/i', '', $selected_room));
                                $room_id_key = strtolower((string)$r['id']);
                                $room_name_key = strtolower(preg_replace('/[^a-z0-9]/i', '', $r['room_name']));
                                $category_key = strtolower(preg_replace('/[^a-z0-9]/i', '', $r['category']));
                                $is_selected = ($requested_room_key !== '' && ($requested_room_key === $room_id_key || $requested_room_key === $room_name_key || $requested_room_key === $category_key)) ? 'selected' : '';
                                echo '<option value="'.$r['id'].'" data-price="'.$r['price'].'" '.$is_selected.'>'.htmlspecialchars($r['room_name']).' ('.htmlspecialchars($r['category']).') - ₹ '.number_format($r['price']).'/night</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Check-In Date</label>
                    <input type="date" name="check_in" id="checkIn" value="<?= htmlspecialchars($selected_checkin) ?>" min="<?= date('Y-m-d') ?>" required onchange="calculateTotal()">
                </div>
                <div class="form-group">
                    <label>Check-Out Date</label>
                    <input type="date" name="check_out" id="checkOut" value="<?= htmlspecialchars($selected_checkout) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required onchange="calculateTotal()">
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Adults</label>
                    <select name="adults" id="adultsCount" onchange="calculateTotal()">
                        <option value="1">1 Adult</option>
                        <option value="2" selected>2 Adults</option>
                        <option value="3">3 Adults (+₹500/night)</option>
                        <option value="4">4 Adults (+₹1000/night)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Children</label>
                    <select name="children" id="childrenCount" onchange="calculateTotal()">
                        <option value="0" selected>0 Children</option>
                        <option value="1">1 Child (+₹300/night)</option>
                        <option value="2">2 Children (+₹600/night)</option>
                    </select>
                </div>
            </div>

            <!-- PREMIUM LIVE PRICE SUMMARY BOX WITH DISCOUNT -->
            <div class="price-summary-box">
                <div class="summary-item">
                    <span class="summary-label">Price / Night</span>
                    <span class="summary-value" id="displayPrice">₹ 0</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Total Stay</span>
                    <span class="summary-value" id="displayNights">1 Night</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Discount</span>
                    <span class="summary-value discount-text" id="displayDiscount">₹ 0</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Total Amount</span>
                    <span class="summary-value highlight" id="displayTotal">₹ 0</span>
                </div>
            </div>

            <!-- Hidden input for total calculated price -->
            <input type="hidden" name="total_price_calculated" id="hiddenTotalPrice" value="0">

            <div class="form-group" style="margin-bottom: 20px;">
                <label>Promo Code (Optional)</label>
                <input type="text" name="promo_code" id="promoCodeInput" value="<?= htmlspecialchars($selected_promo) ?>" placeholder="e.g. EARLY25" oninput="calculateTotal()">
            </div>

            <!-- PAYMENT METHOD SELECTION -->
            <div class="payment-section">
                <h3>Select Payment Method</h3>
                <div class="payment-options">
                    <label class="payment-label">
                        <input type="radio" name="payment_method" value="UPI" checked onchange="updateButtonText()">
                        <span><i class="fa-solid fa-qrcode"></i> UPI / Google Pay / PhonePe</span>
                    </label>
                    <label class="payment-label">
                        <input type="radio" name="payment_method" value="Card" onchange="updateButtonText()">
                        <span><i class="fa-solid fa-credit-card"></i> Credit / Debit Card</span>
                    </label>
                    <label class="payment-label">
                        <input type="radio" name="payment_method" value="NetBanking" onchange="updateButtonText()">
                        <span><i class="fa-solid fa-building-columns"></i> Net Banking</span>
                    </label>
                    <label class="payment-label">
                        <input type="radio" name="payment_method" value="PayAtHotel" onchange="updateButtonText()">
                        <span><i class="fa-solid fa-hotel"></i> Pay at Hotel</span>
                    </label>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label>Special Requests</label>
                <textarea name="special_request" rows="3" placeholder="Any specific requirements (e.g. late arrival, extra bed, room decoration)..."></textarea>
            </div>

            <!-- Dynamic Submit Button -->
            <button type="submit" id="payButton" class="btn-submit-booking"><i class="fa-solid fa-qrcode"></i> Proceed with UPI Payment</button>
        </form>
    </div>
</div>

<!-- 1. UPI MODAL -->
<div class="modal-overlay" id="upiModal">
    <div class="modal-content-box">
        <h3>Scan & Pay via UPI</h3>
        <p>Scan this QR code with your UPI payment app:</p>
        <div class="qr-box">
            <img id="dynamicQrImg" src="" alt="UPI QR">
        </div>
        <div class="amount-display-tag" id="upiAmountText">₹ 0</div>
        <div class="modal-btn-row">
            <button type="button" class="btn-confirm-modal" onclick="submitBookingForm()">Payment Done</button>
            <button type="button" class="btn-cancel-modal" onclick="closeAllModals()">Cancel</button>
        </div>
    </div>
</div>

<!-- 2. CARD DETAILS MODAL -->
<div class="modal-overlay" id="cardModal">
    <div class="modal-content-box">
        <h3>Enter Card Details</h3>
        <p class="amount-display-tag" id="cardAmountText">₹ 0</p>
        <div class="modal-input-group">
            <label>Cardholder Name</label>
            <input type="text" placeholder="e.g. Rahul Sharma">
        </div>
        <div class="modal-input-group">
            <label>Card Number</label>
            <input type="text" maxlength="19" placeholder="4111 2222 3333 4444">
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <div class="modal-input-group">
                <label>Expiry (MM/YY)</label>
                <input type="text" maxlength="5" placeholder="MM/YY">
            </div>
            <div class="modal-input-group">
                <label>CVV</label>
                <input type="password" maxlength="4" placeholder="123">
            </div>
        </div>
        <div class="modal-btn-row">
            <button type="button" class="btn-confirm-modal" onclick="submitBookingForm()">Pay Now</button>
            <button type="button" class="btn-cancel-modal" onclick="closeAllModals()">Cancel</button>
        </div>
    </div>
</div>

<!-- 3. NET BANKING MODAL -->
<div class="modal-overlay" id="netbankingModal">
    <div class="modal-content-box">
        <h3>Select Your Bank</h3>
        <p class="amount-display-tag" id="nbAmountText">₹ 0</p>
        <div class="modal-input-group">
            <label>Choose Bank</label>
            <select>
                <option value="">Select Bank</option>
                <option value="sbi">State Bank of India (SBI)</option>
                <option value="HDFC">HDFC Bank</option>
                <option value="ICICI">ICICI Bank</option>
                <option value="axis">Axis Bank</option>
                <option value="kotak">Kotak Mahindra Bank</option>
            </select>
        </div>
        <div class="modal-btn-row">
            <button type="button" class="btn-confirm-modal" onclick="submitBookingForm()">Proceed to Bank</button>
            <button type="button" class="btn-cancel-modal" onclick="closeAllModals()">Cancel</button>
        </div>
    </div>
</div>

<!-- 4. PAY AT HOTEL MODAL -->
<div class="modal-overlay" id="hotelModal">
    <div class="modal-content-box">
        <h3>Pay at Hotel Confirmation</h3>
        <p>You can pay directly at the hotel reception during check-in.</p>
        <p class="amount-display-tag" id="hotelAmountText">₹ 0</p>
        <div class="modal-btn-row">
            <button type="button" class="btn-confirm-modal" onclick="submitBookingForm()">Confirm Booking</button>
            <button type="button" class="btn-cancel-modal" onclick="closeAllModals()">Cancel</button>
        </div>
    </div>
</div>

<script>
    window.addEventListener('DOMContentLoaded', () => {
        calculateTotal();
        updateButtonText();
    });

    function calculateTotal() {
        const roomSelect = document.getElementById('roomType');
        const selectedOption = roomSelect.options[roomSelect.selectedIndex];
        let basePricePerNight = parseFloat(selectedOption.getAttribute('data-price')) || 0;

        const adultsVal = parseInt(document.getElementById('adultsCount').value) || 2;
        const childrenVal = parseInt(document.getElementById('childrenCount').value) || 0;

        let extraAdultCharge = (adultsVal > 2) ? (adultsVal - 2) * 500 : 0;
        let extraChildCharge = childrenVal * 300;
        let pricePerNight = basePricePerNight + extraAdultCharge + extraChildCharge;

        const checkInVal = document.getElementById('checkIn').value;
        const checkOutVal = document.getElementById('checkOut').value;

        let totalNights = 1;
        if (checkInVal && checkOutVal) {
            const date1 = new Date(checkInVal);
            const date2 = new Date(checkOutVal);
            const timeDiff = date2.getTime() - date1.getTime();
            const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24));
            if (daysDiff > 0) totalNights = daysDiff;
        }

        let subtotal = pricePerNight * totalNights;
        let discountAmount = 0;
        const promoInput = document.getElementById('promoCodeInput').value.trim().toUpperCase();
        if (promoInput === 'EARLY25') discountAmount = subtotal * 0.25;
        else if (promoInput === 'ROMANCE30') discountAmount = subtotal * 0.30;
        else if (promoInput === 'WEEKEND15') discountAmount = subtotal * 0.15;

        let totalPrice = subtotal - discountAmount;
        if (totalPrice < 0) totalPrice = 0;

        document.getElementById('displayPrice').innerText = '₹ ' + pricePerNight.toLocaleString('en-IN');
        document.getElementById('displayNights').innerText = totalNights + (totalNights > 1 ? ' Nights' : ' Night');
        document.getElementById('displayDiscount').innerText = '- ₹ ' + discountAmount.toLocaleString('en-IN');
        document.getElementById('displayTotal').innerText = '₹ ' + totalPrice.toLocaleString('en-IN');
        document.getElementById('hiddenTotalPrice').value = totalPrice.toFixed(2);
    }

    function updateButtonText() {
        const selectedRadio = document.querySelector('input[name="payment_method"]:checked');
        if (!selectedRadio) return;
        const selectedMethod = selectedRadio.value;
        const payButton = document.getElementById('payButton');

        if (selectedMethod === 'UPI') {
            payButton.innerHTML = '<i class="fa-solid fa-qrcode"></i> Proceed with UPI Payment';
        } else if (selectedMethod === 'Card') {
            payButton.innerHTML = '<i class="fa-solid fa-credit-card"></i> Enter Card Details';
        } else if (selectedMethod === 'NetBanking') {
            payButton.innerHTML = '<i class="fa-solid fa-building-columns"></i> Select Bank & Pay';
        } else if (selectedMethod === 'PayAtHotel') {
            payButton.innerHTML = '<i class="fa-solid fa-hotel"></i> Confirm Pay at Hotel';
        }
    }

    function handleFormSubmit(event) {
        event.preventDefault(); 
        const selectedRadio = document.querySelector('input[name="payment_method"]:checked');
        if (!selectedRadio) return false;
        const selectedMethod = selectedRadio.value;
        const finalAmount = document.getElementById('hiddenTotalPrice').value;
        const formattedAmount = '₹ ' + parseFloat(finalAmount).toLocaleString('en-IN');

        if (selectedMethod === 'UPI') {
            const upiId = "shreneelounge@oksbi";
            const merchantName = "ShreNeeLounge";
            const upiData = `upi://pay?pa=${upiId}&pn=${merchantName}&am=${finalAmount}&cu=INR`;
            document.getElementById('dynamicQrImg').src = `https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=` + encodeURIComponent(upiData);
            document.getElementById('upiAmountText').innerText = formattedAmount;
            document.getElementById('upiModal').style.display = 'flex';
        } 
        else if (selectedMethod === 'Card') {
            document.getElementById('cardAmountText').innerText = formattedAmount;
            document.getElementById('cardModal').style.display = 'flex';
        } 
        else if (selectedMethod === 'NetBanking') {
            document.getElementById('nbAmountText').innerText = formattedAmount;
            document.getElementById('netbankingModal').style.display = 'flex';
        } 
        else if (selectedMethod === 'PayAtHotel') {
            document.getElementById('hotelAmountText').innerText = formattedAmount;
            document.getElementById('hotelModal').style.display = 'flex';
        }
        
        return false;
    }

    function closeAllModals() {
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.style.display = 'none';
        });
    }

    function submitBookingForm() {
        document.getElementById('bookingForm').submit();
    }
</script>

<?php 
$conn->close();
include "footer.php"; 
?>
