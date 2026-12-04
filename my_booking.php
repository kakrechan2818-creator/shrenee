<?php
// Application logic.
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
if (!isset($_SESSION['user_id']) && !isset($_SESSION['id']) && !isset($_SESSION['user_email']) && !isset($_SESSION['email'])) {
    header("Location: login.php?error=" . urlencode("Please log in to view your bookings."));
    exit();
}

// Application logic.
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
require_once __DIR__ . "/booking_payment_helpers.php";
if (!ensureBookingPaymentAccounting($conn)) {
    die("Could not initialize booking payment records.");
}

// Application logic.
$user_id    = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$user_email = trim($_SESSION['user_email'] ?? $_SESSION['email'] ?? '');
$user_phone = trim($_SESSION['user_phone'] ?? $_SESSION['phone'] ?? '');

// Application logic.
$b_conditions = [];
$b_types = "";
$b_params = [];

if ($user_id > 0) {
    $b_conditions[] = "user_id = ?";
    $b_types .= "i";
    $b_params[] = $user_id;
}
if (!empty($user_email)) {
    $b_conditions[] = "email = ?";
    $b_types .= "s";
    $b_params[] = $user_email;
}
if (!empty($user_phone)) {
    $b_conditions[] = "phone = ?";
    $b_types .= "s";
    $b_params[] = $user_phone;
}

if (empty($b_conditions)) {
    $sql_b = "SELECT bookings.*, rooms.room_name, TIMESTAMPDIFF(SECOND, bookings.created_at, CURRENT_TIMESTAMP) AS edit_age_seconds FROM bookings LEFT JOIN rooms ON bookings.room_type = rooms.id WHERE 1=0 ORDER BY bookings.id DESC";
    $bookings_result = $conn->query($sql_b);
} else {
    $where_b = implode(" OR ", array_map(function($cond) { return "bookings." . $cond; }, $b_conditions));
    $sql_b = "SELECT bookings.*, rooms.room_name, TIMESTAMPDIFF(SECOND, bookings.created_at, CURRENT_TIMESTAMP) AS edit_age_seconds FROM bookings LEFT JOIN rooms ON bookings.room_type = rooms.id WHERE {$where_b} ORDER BY bookings.id DESC";
    $stmt_b = $conn->prepare($sql_b);
    if ($stmt_b) {
        $stmt_b->bind_param($b_types, ...$b_params);
        $stmt_b->execute();
        $bookings_result = $stmt_b->get_result();
        $stmt_b->close();
    } else {
        $bookings_result = false;
    }
}

// Header include karo
include 'header.php';
?>

<style>
    :root {
        --bg-black: #0b0c10;
        --card-bg: rgba(20, 20, 20, 0.9);
        --gold: #d4af37;
        --gold-light: #fcf6ba;
        --text-light: #c5c6c7;
        --border-gold: rgba(212, 175, 55, 0.3);
    }
    body { background-color: var(--bg-black); color: #fff; font-family: 'Poppins', sans-serif; }
    .booking-container { max-width: 1100px; margin: 40px auto; padding: 0 20px; min-height: 70vh; }
    .page-title-box { text-align: center; margin-bottom: 35px; }
    .page-title-box h2 { font-family: 'Cinzel', serif; font-size: 2.2rem; background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 10px; }
    .page-title-box p { color: var(--text-light); font-size: 0.95rem; }
    
    .table-responsive { overflow-x: auto; background: var(--card-bg); border: 1px solid var(--border-gold); border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.8); padding: 15px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 15px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.08); font-size: 0.92rem; }
    th { background-color: rgba(212, 175, 55, 0.12); color: var(--gold); font-weight: bold; font-family: 'Cinzel', serif; letter-spacing: 0.5px; }
    td { color: #fff; }
    
    .status-badge { padding: 5px 10px; border-radius: 4px; font-size: 0.78rem; font-weight: bold; display: inline-block; text-transform: uppercase; }
    .status-confirmed, .status-approved { background: rgba(40, 167, 69, 0.2); color: #28a745; border: 1px solid #28a745; }
    .status-pending { background: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px solid #ffc107; }
    .status-cancelled { background: rgba(220, 53, 69, 0.2); color: #dc3545; border: 1px solid #dc3545; }
    
    .btn-pay-now { background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); color: #000; padding: 6px 14px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.82rem; display: inline-block; margin-bottom: 4px; }
    .btn-view-bill { color: var(--gold); border: 1px solid var(--gold); padding: 5px 12px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; margin-right: 5px; display: inline-block; transition: 0.3s; margin-bottom: 4px; }
    .btn-view-bill:hover { background: var(--gold); color: #000; }
    
    /* Edit Button Styling */
    .btn-edit { color: #17a2b8; border: 1px solid #17a2b8; padding: 5px 12px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; margin-right: 5px; display: inline-block; transition: 0.3s; margin-bottom: 4px; }
    .btn-edit:hover { background: #17a2b8; color: #fff; }

    .btn-cancel { color: #dc3545; border: 1px solid #dc3545; padding: 5px 12px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; transition: 0.3s; display: inline-block; margin-bottom: 4px; }
    .btn-cancel:hover { background: #dc3545; color: #fff; }
    
    .no-bookings { text-align: center; padding: 50px 20px; background: var(--card-bg); border: 1px solid var(--border-gold); border-radius: 12px; }
    .no-bookings i { font-size: 3rem; color: var(--gold); margin-bottom: 15px; }
    .no-bookings p { color: var(--text-light); font-size: 1.1rem; margin-bottom: 20px; }
    .btn-book-now { background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); color: #000; padding: 10px 25px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block; }
</style>

<div class="booking-container">
    <div class="page-title-box">
        <h2>My Bookings</h2>
        <p>View and manage your reservation history with ShreNee Hotel & Resort & Hotel</p>
    </div>

    <?php if ($bookings_result && $bookings_result->num_rows > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Room Details</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    while ($row = $bookings_result->fetch_assoc()): 
                        $booking_id_val = (int)($row['id'] ?? $row['booking_id'] ?? 0);
                        $status = strtolower($row['status'] ?? $row['booking_status'] ?? 'confirmed');
                        $badge_class = ($status === 'confirmed' || $status === 'approved') ? 'status-confirmed' : (($status === 'cancelled') ? 'status-cancelled' : 'status-pending');
                        
                        // Application logic.
                        $booking_age_seconds = (int)($row['edit_age_seconds'] ?? -1);
                        $can_edit = $booking_age_seconds >= 0 && $booking_age_seconds <= 86400;
                    ?>
                        <tr>
                            <td>#BK-<?= $booking_id_val; ?></td>
                           <td><?= htmlspecialchars($row['room_name'] ?? $row['room_type'] ?? 'Standard Room', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= !empty($row['check_in']) ? date('d M Y', strtotime($row['check_in'])) : 'N/A'; ?></td>
                            <td><?= !empty($row['check_out']) ? date('d M Y', strtotime($row['check_out'])) : 'N/A'; ?></td>
                            <td style="color: var(--gold); font-weight: bold;">
                                <?php
                                    $booking_total = (float)($row['total_price'] ?? $row['amount'] ?? 0);
                                    $booking_paid = getBookingPaidAmount($row);
                                    $booking_due = max(0, $booking_total - $booking_paid);
                                    $booking_refund = max(0, $booking_paid - $booking_total);
                                ?>
                                ₹<?= number_format($booking_total, 2); ?><br>
                                <small style="color:#bbb; font-weight:400;">
                                    <?php if ($booking_due > 0.005): ?>
                                        Paid ₹<?= number_format($booking_paid, 2); ?> · Due ₹<?= number_format($booking_due, 2); ?>
                                    <?php elseif ($booking_refund > 0.005): ?>
                                        Refund at hotel ₹<?= number_format($booking_refund, 2); ?>
                                    <?php else: ?>
                                        Paid in full
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td>
                                <span class="status-badge <?= $badge_class; ?>"><?= ucfirst(htmlspecialchars($status, ENT_QUOTES, 'UTF-8')); ?></span>
                            </td>
                            <td>
                                <?php if ($status === 'pending'): ?>
                                    <a href="payment.php?booking_id=<?= $booking_id_val; ?>" class="btn-pay-now">Pay Now</a>
                                    <?php if ($can_edit): ?>
                                        <a href="edit_booking.php?booking_id=<?= $booking_id_val; ?>" class="btn-edit">Edit</a>
                                    <?php endif; ?>
                                <a href="cancel_booking.php?booking_id=<?= $booking_id_val; ?>" class="btn-cancel" onclick="return confirm('Are you sure you want to cancel this booking?');">Cancel</a>
                                <?php else: ?>
                                    <a href="payment_success.php?booking_id=<?= $booking_id_val; ?>" class="btn-view-bill">Invoice</a>
                                    <?php if ($status !== 'cancelled'): ?>
                                        <?php if ($can_edit): ?>
                                            <a href="edit_booking.php?booking_id=<?= $booking_id_val; ?>" class="btn-edit">Edit</a>
                                        <?php endif; ?>
                                <a href="cancel_booking.php?booking_id=<?= $booking_id_val; ?>" class="btn-cancel" onclick="return confirm('Are you sure you want to cancel this booking?');">Cancel</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="no-bookings">
            <i class="fa-solid fa-calendar-xmark"></i>
                        <p>No bookings found yet.</p>
                        <a href="rooms.php" class="btn-book-now">Book a Room</a>
        </div>
    <?php endif; ?>
</div>

<?php 
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
include 'footer.php';
ob_end_flush();
?>
