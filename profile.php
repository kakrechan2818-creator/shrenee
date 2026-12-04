<?php
// Application logic.
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
if (!isset($_SESSION['user_id']) && !isset($_SESSION['id']) && !isset($_SESSION['user_email'])) {
    header("Location: login.php?error=" . urlencode("Please log in to view your profile."));
    exit();
}

// Application logic.
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; 

$conn = new mysqli($db_host,$db_user, $db_pass,$db_name);

if ($conn->connect_error) {
    die("<div style='color:red; text-align:center; margin-top:50px;'><h3>Database Connection Error!</h3></div>");
}
require_once __DIR__ . '/food_order_helpers.php';
if (!ensureFoodOrderAccounting($conn)) {
    die('Could not initialize food order payment records.');
}

// Application logic.
$user_id    = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);$user_email = trim($_SESSION['user_email'] ?? $_SESSION['email'] ?? '');
$user_phone = trim($_SESSION['user_phone'] ?? $_SESSION['phone'] ?? $_SESSION['mobile'] ?? '');

// Application logic.
$user = [];
if ($user_id > 0) {
    $stmt =$conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);$stmt->execute();
    $user_res =$stmt->get_result();

    if ($user_res &&$user_res->num_rows > 0) {
        $user =$user_res->fetch_assoc();
    }
    $stmt->close();
}

if (!empty($user['email']))  $user_email = trim($user['email']);
if (!empty($user['phone']))  $user_phone = trim($user['phone']);
if (!empty($user['mobile'])) $user_phone = trim($user['mobile']);

function checkColumnExists($conn, $table,$column) {
    $clean_table  = preg_replace('/[^a-zA-Z0-9_]/', '',$table);
    $clean_column =$conn->real_escape_string($column);$query = "SHOW COLUMNS FROM `$clean_table` LIKE '$clean_column'";
    $res   = $conn->query($query);
    
    return ($res &&$res->num_rows > 0);
}

// Application logic.
$has_b_email = checkColumnExists($conn, 'bookings', 'email');
$has_b_phone = checkColumnExists($conn, 'bookings', 'phone');

$b_conditions = [];$b_types = "";
$b_params = [];

if ($user_id > 0) {$b_conditions[] = "user_id = ?";
    $b_types .= "i";
    $b_params[] =$user_id;
}
if ($has_b_email && !empty($user_email)) {$b_conditions[] = "email = ?";
    $b_types .= "s";
    $b_params[] =$user_email;
}
if ($has_b_phone && !empty($user_phone)) {$b_conditions[] = "phone = ?";
    $b_types .= "s";
    $b_params[] =$user_phone;
}

if (empty($b_conditions)) {$sql_b = "SELECT bookings.*, rooms.room_name FROM bookings LEFT JOIN rooms ON bookings.room_type = rooms.id WHERE 1=0 ORDER BY bookings.id DESC";
    $bookings_result = $conn->query($sql_b);
} else {
    $where_b = implode(" OR ", array_map(function($cond) { return "bookings." . $cond; }, $b_conditions));$sql_b = "SELECT bookings.*, rooms.room_name FROM bookings LEFT JOIN rooms ON bookings.room_type = rooms.id WHERE {$where_b} ORDER BY bookings.id DESC";
    $stmt_b = $conn->prepare($sql_b);
    $stmt_b->bind_param($b_types, ...$b_params);$stmt_b->execute();
    $bookings_result =$stmt_b->get_result();
}

// Application logic.
$food_conditions = [];$food_types = "";
$food_params = [];

if ($user_id > 0) {$food_conditions[] = "user_id = ?";
    $food_types .= "i";
    $food_params[] =$user_id;
}

if (checkColumnExists($conn, 'food_orders', 'email') && !empty($user_email)) {$food_conditions[] = "email = ?";
    $food_types .= "s";
    $food_params[] =$user_email;
}

if (empty($food_conditions)) {$sql_food = "SELECT * FROM food_orders WHERE 1=0 ORDER BY id DESC";
    $food_result = $conn->query($sql_food);
} else {
    $where_food = implode(" OR ", $food_conditions);$sql_food = "SELECT * FROM food_orders WHERE {$where_food} ORDER BY id DESC";
    $stmt_f = $conn->prepare($sql_food);
    $stmt_f->bind_param($food_types, ...$food_params);$stmt_f->execute();
    $food_result =$stmt_f->get_result();
}

// Application logic.
$total_bookings = $bookings_result ? $bookings_result->num_rows : 0;
$total_food     = $food_result ? $food_result->num_rows : 0;

// Header 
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

    body { background-color: var(--bg-black); color: #fff; }
    .profile-container { max-width: 1000px; margin: 40px auto; padding: 0 20px; min-height: 80vh; }
    
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .stat-card { background: var(--card-bg); border: 1px solid var(--border-gold); padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 15px; }
    .stat-icon { width: 50px; height: 50px; border-radius: 50%; background: rgba(212, 175, 55, 0.1); border: 1px solid var(--gold); display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: var(--gold); }
    .stat-info h4 { margin: 0; font-size: 0.85rem; color: var(--text-light); }
    .stat-info p { margin: 5px 0 0 0; font-size: 1.4rem; font-weight: bold; color: #fff; }

    .profile-card { background: var(--card-bg); border: 1px solid var(--border-gold); padding: 30px; border-radius: 12px; margin-bottom: 35px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.8); }
    .profile-top-layout { display: flex; align-items: center; gap: 25px; margin-bottom: 25px; border-bottom: 1px solid var(--border-gold); padding-bottom: 20px; flex-wrap: wrap; }
    .avatar-wrapper { position: relative; width: 90px; height: 90px; }
    .avatar-img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 2px solid var(--gold); }
    .avatar-edit-icon { position: absolute; bottom: 0; right: 0; background: var(--gold); color: #000; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 0.75rem; font-weight: bold; }
    .profile-header-flex { display: flex; justify-content: space-between; align-items: center; flex: 1; flex-wrap: wrap; gap: 10px; }
    .profile-card h3, .history-section h3 { font-family: 'Cinzel', serif; font-size: 1.5rem; margin: 0; background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    
    .action-buttons { display: flex; gap: 10px; }
    .btn-home, .btn-edit { padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.88rem; transition: 0.3s; display: inline-flex; align-items: center; gap: 6px; }
    .btn-home { background: transparent; color: var(--gold); border: 1px solid var(--gold); }
    .btn-home:hover { background: var(--gold); color: #000; }
    .btn-edit { background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); color: #000; }
    
    .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
    .info-item label { display: block; font-size: 0.85rem; color: var(--gold-light); margin-bottom: 5px; }
    .info-item span { font-size: 1rem; font-weight: 500; color: #fff; }
    
    .history-section { margin-bottom: 40px; }
    .table-responsive { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; background: var(--card-bg); border-radius: 8px; overflow: hidden; border: 1px solid var(--border-gold); }
    th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.05); font-size: 0.9rem; }
    th { background-color: rgba(212, 175, 55, 0.15); color: var(--gold); font-weight: bold; }
    
    .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; display: inline-block; }
    .status-confirmed, .status-paid, .status-completed { background: rgba(40, 167, 69, 0.2); color: #28a745; border: 1px solid #28a745; }
    .status-pending { background: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px solid #ffc107; }
    .status-cancelled { background: rgba(220, 53, 69, 0.2); color: #dc3545; border: 1px solid #dc3545; }
    
    .btn-pay-now { background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); color: #000; padding: 5px 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.82rem; }
    .btn-view-bill { color: var(--gold); border: 1px solid var(--gold); padding: 4px 10px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; margin-right: 5px; display: inline-block; }
    .btn-cancel { color: #dc3545; border: 1px solid #dc3545; padding: 4px 10px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; transition: 0.3s; display: inline-block; }
    .btn-cancel:hover { background: #dc3545; color: #fff; }
    .no-bookings { text-align: center; padding: 25px; color: var(--text-light); background: var(--card-bg); border: 1px solid var(--border-gold); border-radius: 8px; }
    .food-item-list { margin: 0; padding-left: 18px; font-size: 0.85rem; list-style-type: disc; }
</style>

<div class="profile-container">

    <!-- Dashboard Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-hotel"></i></div>
            <div class="stat-info">
                <h4>Total Bookings</h4>
                <p><?= $total_bookings; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-utensils"></i></div>
            <div class="stat-info">
                <h4>Food Orders</h4>
                <p><?= $total_food; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-user-shield"></i></div>
            <div class="stat-info">
                <h4>Account Status</h4>
                <p style="color: #28a745; font-size: 1.1rem;">Verified</p>
            </div>
        </div>
    </div>

    <!-- User Details Card -->
    <div class="profile-card">
        <div class="profile-top-layout">
            <div class="avatar-wrapper">
                <img src="<?= !empty($user['profile_pic']) ? htmlspecialchars($user['profile_pic'], ENT_QUOTES, 'UTF-8') : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'; ?>" alt="Profile Picture" class="avatar-img">
                <a href="edit_profile.php" class="avatar-edit-icon" title="Change Photo"><i class="fa-solid fa-camera"></i></a>
            </div>
            
            <div class="profile-header-flex">
                <h3><i class="fa-solid fa-id-card"></i> Personal Profile Details</h3>
                <div class="action-buttons">
                    <a href="index.php" class="btn-home"><i class="fa-solid fa-house"></i> Home</a>
                    <a href="edit_profile.php" class="btn-edit"><i class="fa-solid fa-user-pen"></i> Edit Profile</a>
                </div>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-item">
                <label>Full Name</label>
                <span><?= htmlspecialchars($user['name'] ?? $user['username'] ?? $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'User', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="info-item">
                <label>Email Address</label>
                <span><?= htmlspecialchars(!empty($user_email) ?$user_email : 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="info-item">
                <label>Phone Number</label>
                <span><?= htmlspecialchars(!empty($user_phone) ?$user_phone : 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="info-item">
                <label>Member Since</label>
                <span><?= !empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : 'N/A'; ?></span>
            </div>
        </div>
    </div>

    <!-- Room Bookings Section -->
    <div class="history-section">
        <h3><i class="fa-solid fa-hotel"></i> Room Booking History</h3>

        <?php if ($bookings_result &&$bookings_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Room Details</th>
                            <th>Check-In</th>
                            <th>Check-Out</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        while ($row =$bookings_result->fetch_assoc()): 
                            $booking_id_val = (int)($row['id'] ?? $row['booking_id'] ?? 0);$status = strtolower($row['status'] ?? $row['booking_status'] ?? 'confirmed');
                            $badge_class = ($status === 'confirmed' || $status === 'approved') ? 'status-confirmed' : (($status === 'cancelled') ? 'status-cancelled' : 'status-pending');
                        ?>
                            <tr>
                                <td>#BK-<?= $booking_id_val; ?></td>
                                <td><?= htmlspecialchars($row['room_name'] ?? $row['room_type'] ?? 'Standard Room', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?= !empty($row['check_in']) ? date('d M Y', strtotime($row['check_in'])) : 'N/A'; ?></td>
                                <td><?= !empty($row['check_out']) ? date('d M Y', strtotime($row['check_out'])) : 'N/A'; ?></td>
                                <td style="color: var(--gold); font-weight: bold;">
                                    ₹<?= isset($row['total_price']) ? number_format((float)$row['total_price'], 2) : (isset($row['amount']) ? number_format((float)$row['amount'], 2) : '0.00'); ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= $badge_class; ?>"><?= ucfirst(htmlspecialchars($status, ENT_QUOTES, 'UTF-8')); ?></span>
                                </td>
                                <td>
                                    <?php if ($status === 'pending'): ?>
                                        <a href="payment.php?booking_id=<?= $booking_id_val; ?>" class="btn-pay-now">Pay Now</a>
                                        <a href="cancel_booking.php?booking_id=<?= $booking_id_val; ?>" class="btn-cancel" onclick="return confirm('Are you sure you want to cancel this booking?');">Cancel</a>
                                    <?php else: ?>
                                        <a href="payment_success.php?booking_id=<?= $booking_id_val; ?>" class="btn-view-bill">Invoice</a>
                                        <?php if ($status !== 'cancelled'): ?>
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
                <p>No room bookings found.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Food Orders Section -->
    <div class="history-section">
        <h3><i class="fa-solid fa-utensils"></i> Food Orders & Payment</h3>

        <?php if ($food_result &&$food_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Food Items</th>
                            <th>Location</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        while ($f_row =$food_result->fetch_assoc()): 
                            $order_id = (int)$f_row['id'];
                            $amount = (float)($f_row['total_amount'] ?? 0);
                            
                            $pay_status = trim($f_row['status'] ?? 'Pending');
                            $p_status_clean = strtolower($pay_status);
                            
                            $is_paid = ($p_status_clean === 'paid' || $p_status_clean === 'completed' || $p_status_clean === 'confirmed');
                            $badge =$is_paid ? 'status-confirmed' : 'status-pending';
                        ?>
                            <tr>
                                <td>#FD-<?= $order_id; ?></td>
                                <td>
                                    <?php 
                                        $formatted_items = '';
                                        $raw_items = json_decode($f_row['cart_items'] ?? '', true);

                                        if (is_array($raw_items)) {$formatted_items .= '<ul class="food-item-list">';
                                            foreach ($raw_items as $item) {$item_name = htmlspecialchars($item['name'] ?? 'Item', ENT_QUOTES, 'UTF-8');$item_qty  = intval($item['qty'] ?? 1);$formatted_items .= "<li>{$item_name} &nbsp;<strong style='color: var(--gold);'>x{$item_qty}</strong></li>";
                                            }
                                            $formatted_items .= '</ul>';
                                        } else {
                                            $clean_text = htmlspecialchars_decode($f_row['cart_items'] ?? 'Standard Meal');
                                            $formatted_items = '<span>' . htmlspecialchars($clean_text, ENT_QUOTES, 'UTF-8') . '</span>';
                                        }
                                        echo $formatted_items;
                                    ?>
                                </td>
                                <td style="color: #ccc;"><?= htmlspecialchars($f_row['deliver_to'] ?? 'Room/Table', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="color: var(--gold); font-weight: bold;">₹<?= number_format($amount, 2); ?></td>
                                <td>
                                    <span class="status-badge <?= $badge; ?>"><?= ucfirst(htmlspecialchars($pay_status, ENT_QUOTES, 'UTF-8')); ?></span>
                                </td>
                                <td>
                                    <?php if ($is_paid): ?>
                                        <a href="invoice.php?id=<?= $order_id; ?>" class="btn-view-bill">Invoice</a>
                                    <?php else: ?>
                                        <a href="food_payment.php?order_id=<?= $order_id; ?>&total=<?=$amount; ?>" class="btn-pay-now">Pay Online</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-bookings">
                <p>No food orders found.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php
if (isset($stmt_b) && $stmt_b instanceof mysqli_stmt)$stmt_b->close();
if (isset($stmt_f) && $stmt_f instanceof mysqli_stmt)$stmt_f->close();
if (isset($conn) &&$conn instanceof mysqli && $conn->ping()) {$conn->close();
}
include 'footer.php';
ob_end_flush();
?>
