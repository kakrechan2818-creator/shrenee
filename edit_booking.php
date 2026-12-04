<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) && !isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

// Application logic.
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; 

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Database Connection Error: " . $conn->connect_error);
}
require_once __DIR__ . "/booking_payment_helpers.php";
if (!ensureBookingPaymentAccounting($conn)) {
    die("Could not initialize booking payment records.");
}

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$user_id = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$msg = "";
$error = "";

if ($booking_id <= 0) {
    header("Location: my_booking.php");
    exit();
}

// Application logic.
$stmt = $conn->prepare("SELECT *, TIMESTAMPDIFF(SECOND, created_at, CURRENT_TIMESTAMP) AS edit_age_seconds FROM bookings WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("<h3 style='color:white; text-align:center;'>Booking Record Not Found!</h3>");
}

$booking = $result->fetch_assoc();
// Application logic.
$current_room_val = $booking['room_type'] ?? $booking['room'] ?? $booking['room_name'] ?? '';
$stmt->close();

// Application logic.
$rooms_result = $conn->query("SELECT id, room_name, room_no, price FROM rooms");
$rooms_list = [];
$room_rates = []; 
while ($row = $rooms_result->fetch_assoc()) {
    $rooms_list[] = $row;
    // Application logic.
    $room_rates[$row['id']] = $row['price'];
}

// Application logic.
$booking_age_seconds = (int)($booking['edit_age_seconds'] ?? -1);
$can_edit_booking = $booking_age_seconds >= 0 && $booking_age_seconds <= 86400;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$can_edit_booking) {
    http_response_code(403);
    die('This booking can only be edited within 24 hours of being placed.');
}

// Application logic.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id  = trim($_POST['room_id']); 
    $check_in  = trim($_POST['check_in']);
    $check_out = trim($_POST['check_out']);

    if (!empty($room_id) && !empty($check_in) && !empty($check_out)) {
        
        // Application logic.
        if (strtotime($check_out) <= strtotime($check_in)) {
        $error = "The check-out date must be after the check-in date.";
        } else {
            // Application logic.
            $datetime1 = new DateTime($check_in);
            $datetime2 = new DateTime($check_out);
            $interval = $datetime1->diff($datetime2);
            $nights = $interval->days;
            if ($nights <= 0) $nights = 1;

            // Application logic.
            if (!isset($room_rates[$room_id])) {
                $error = "Please select a valid room.";
            } else {
            $price_per_night = (float)$room_rates[$room_id];
            $total_price = $nights * $price_per_night;

            // Application logic.
            $paid_amount = getBookingPaidAmount($booking);
            $new_status = $total_price > $paid_amount + 0.005 ? 'pending' : 'confirmed';
            $payment_method = $new_status === 'pending' ? null : ($booking['payment_method'] ?? null);
            $stmt_update = $conn->prepare("UPDATE bookings SET room_type = ?, check_in = ?, check_out = ?, total_price = ?, status = ?, payment_method = ? WHERE id = ? AND user_id = ?");
            $stmt_update->bind_param("sssdssii", $room_id, $check_in, $check_out, $total_price, $new_status, $payment_method, $booking_id, $user_id);

            if ($stmt_update->execute()) {
            header("Location: my_booking.php?msg=" . urlencode("The booking was updated successfully."));
                exit();
            } else {
            $error = "Could not update the booking: " . $stmt_update->error;
            }
            $stmt_update->close();
            }
        }
    } else {
        $error = "Please fill in all required information.";
    }
}
?>

<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <title>Edit Booking - ShreNee Hotel & Resort</title>
    <style>
        body { background-color: #0b0c10; color: #fff; font-family: Arial, sans-serif; }
        .edit-container { max-width: 500px; margin: 40px auto; background: rgba(20, 20, 20, 0.95); padding: 30px; border: 1px solid rgba(212, 175, 55, 0.4); border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.5); }
        h2 { text-align: center; color: #d4af37; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; color: #fcf6ba; margin-bottom: 5px; font-size: 0.9rem; }
        
        input[type="date"], input[type="number"], select {
            width: 100%; padding: 10px; border-radius: 5px; border: 1px solid #d4af37; background: #111; color: #fff; box-sizing: border-box;
            color-scheme: dark;
        }

        /* Application styles. */
        input[type="date"]::-webkit-calendar-picker-indicator {
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="%23ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>') no-repeat center;
            width: 20px;
            height: 20px;
            cursor: pointer;
            filter: none !important;
        }

        .btn-submit { width: 100%; padding: 12px; background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); color: #000; border: none; font-weight: bold; border-radius: 5px; cursor: pointer; margin-top: 10px; font-size: 1rem; }
        .btn-submit:hover { opacity: 0.9; }
        .btn-cancel { display: block; text-align: center; margin-top: 10px; color: #aaa; text-decoration: none; font-size: 0.9rem; }
        .alert-error { color: #dc3545; background: rgba(220, 53, 69, 0.1); padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 0.85rem; border: 1px solid rgba(220, 53, 69, 0.3); }
        .alert-info { color: #17a2b8; background: rgba(23, 162, 184, 0.1); padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 0.85rem; border: 1px solid rgba(23, 162, 184, 0.3); }
    </style>
    <script>
        const roomRates = <?= json_encode($room_rates); ?>;

        function calculatePrice() {
            const roomId = document.getElementById('room_id').value;
            const checkIn = document.getElementById('check_in').value;
            const checkOut = document.getElementById('check_out').value;
            const totalPriceInput = document.getElementById('total_price');

            if (roomId && checkIn && checkOut) {
                const date1 = new Date(checkIn);
                const date2 = new Date(checkOut);
                const diffTime = date2 - date1;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

                if (diffDays > 0) {
                    const rate = roomRates[roomId] || 3000;
                    totalPriceInput.value = (diffDays * rate).toFixed(2);
                } else {
                    totalPriceInput.value = 0;
                }
            }
        }
    </script>
</head>
<body>

<div class="edit-container">
    <h2>Edit Booking (#SRN-<?= str_pad($booking_id, 4, '0', STR_PAD_LEFT); ?>)</h2>

    <?php if ($can_edit_booking): ?>
            <div class="alert-info">This booking can be edited within 24 hours of placement.</div>
    <?php else: ?>
            <div class="alert-error">The 24-hour editing period for this booking has expired.</div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($can_edit_booking): ?>
    <form action="" method="POST">
        <div class="form-group">
            <label>Select Room (from Database)</label>
            <select name="room_id" id="room_id" onchange="calculatePrice()" required>
                    <option value="">-- Select a room --</option>
                <?php foreach ($rooms_list as $rm): ?>
                    <option value="<?= $rm['id']; ?>" <?= ($current_room_val == $rm['id'] || $current_room_val == $rm['room_name']) ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($rm['room_name'] . " (" . $rm['room_no'] . ") - ₹" . $rm['price'] . "/night"); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Check-In Date</label>
            <input type="date" name="check_in" id="check_in" value="<?= htmlspecialchars($booking['check_in'] ?? ''); ?>" onchange="calculatePrice()" required>
        </div>

        <div class="form-group">
            <label>Check-Out Date</label>
            <input type="date" name="check_out" id="check_out" value="<?= htmlspecialchars($booking['check_out'] ?? ''); ?>" onchange="calculatePrice()" required>
        </div>

        <div class="form-group">
                <label>Total Price (₹) - Updates automatically</label>
            <input type="number" step="0.01" name="total_price" id="total_price" value="<?= htmlspecialchars($booking['total_price'] ?? '0'); ?>" required readonly style="background: #222; cursor: not-allowed;">
        </div>

        <button type="submit" class="btn-submit">Update Booking</button>
        <a href="my_booking.php" class="btn-cancel">Cancel & Go Back</a>
    </form>
    <?php else: ?>
        <a href="my_booking.php" class="btn-cancel">Back to My Bookings</a>
    <?php endif; ?>
</div>

</body>
</html>
<?php 
$conn->close();
ob_end_flush();
?>
