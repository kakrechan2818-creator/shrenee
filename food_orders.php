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
    header("Location: login.php?error=" . urlencode("Please log in to view your food orders."));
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

if (empty($food_conditions)) {$sql_food = "SELECT *, TIMESTAMPDIFF(SECOND, created_at, CURRENT_TIMESTAMP) AS edit_age_seconds FROM food_orders WHERE 1=0 ORDER BY id DESC";
    $food_result = $conn->query($sql_food);
} else {
    $where_food = implode(" OR ", $food_conditions);$sql_food = "SELECT *, TIMESTAMPDIFF(SECOND, created_at, CURRENT_TIMESTAMP) AS edit_age_seconds FROM food_orders WHERE {$where_food} ORDER BY id DESC";
    $stmt_f = $conn->prepare($sql_food);
    $stmt_f->bind_param($food_types, ...$food_params);$stmt_f->execute();
    $food_result =$stmt_f->get_result();
}

// Application logic.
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
    .orders-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; min-height: 70vh; }
    
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid var(--border-gold); padding-bottom: 15px; }
    .page-header h2 { font-family: 'Cinzel', serif; font-size: 1.8rem; margin: 0; background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    
    .btn-back { background: transparent; color: var(--gold); border: 1px solid var(--gold); padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.88rem; transition: 0.3s; display: inline-flex; align-items: center; gap: 6px; }
    .btn-back:hover { background: var(--gold); color: #000; }

    .history-section { margin-bottom: 40px; }
    .table-responsive { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; background: var(--card-bg); border-radius: 8px; overflow: hidden; border: 1px solid var(--border-gold); }
    th, td { padding: 14px 12px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.05); font-size: 0.9rem; vertical-align: middle; }
    th { background-color: rgba(212, 175, 55, 0.15); color: var(--gold); font-weight: bold; }
    
    .status-badge { padding: 5px 10px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; display: inline-block; }
    .status-paid, .status-completed, .status-confirmed { background: rgba(40, 167, 69, 0.2); color: #28a745; border: 1px solid #28a745; }
    .status-pending { background: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px solid #ffc107; }
    
    .action-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    .btn-pay-now { background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); color: #000; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.78rem; display: inline-block; }
    .btn-view-bill { color: var(--gold); border: 1px solid var(--gold); padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 0.78rem; display: inline-block; transition: 0.3s; }
    .btn-view-bill:hover { background: var(--gold); color: #000; }
    
    .btn-edit-order { background: rgba(23, 162, 184, 0.2); color: #17a2b8; border: 1px solid #17a2b8; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 0.78rem; display: inline-block; transition: 0.3s; }
    .btn-edit-order:hover { background: #17a2b8; color: #fff; }
    .edit-window-closed { display: inline-block; padding: 5px 8px; color: #888; font-size: .76rem; }
    
    .btn-cancel-order { background: rgba(220, 53, 69, 0.2); color: #dc3545; border: 1px solid #dc3545; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 0.78rem; display: inline-block; transition: 0.3s; }
    .btn-cancel-order:hover { background: #dc3545; color: #fff; }

    .no-orders { text-align: center; padding: 30px; color: var(--text-light); background: var(--card-bg); border: 1px solid var(--border-gold); border-radius: 8px; }
    .food-item-list { margin: 0; padding-left: 15px; }
    .delivery-note-text { font-style: italic; color: #b0b0b0; font-size: 0.82rem; margin-top: 4px; }
</style>

<div class="orders-container">

    <?php if (isset($_GET['edit_expired'])): ?>
        <div style="margin-bottom: 16px; padding: 12px 16px; border: 1px solid rgba(220,53,69,.5); border-radius: 6px; background: rgba(220,53,69,.12); color: #f1b0b7;">Food orders can only be edited within 30 minutes of being placed.</div>
    <?php endif; ?>

    <div class="page-header">
        <h2><i class="fa-solid fa-utensils"></i> My Food Orders</h2>
        <a href="profile.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <!-- Food Orders Section -->
    <div class="history-section">
        <?php if ($food_result and$food_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Food Items</th>
                            <th>Location & Instructions</th>
                            <th>Payment Method</th>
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
                            $food_order_age = (int)($f_row['edit_age_seconds'] ?? -1);
                            $can_edit_food_order = $food_order_age >= 0 && $food_order_age <= 1800;
                            
                            $pay_status = trim($f_row['status'] ?? 'Pending');
                            $p_status_clean = strtolower($pay_status);
                            
                            // Application logic.
                            $is_paid = ($p_status_clean === 'paid' or $p_status_clean === 'completed' or$p_status_clean === 'confirmed');
                            $badge =$is_paid ? 'status-paid' : 'status-pending';

                            $delivery_location = trim($f_row['deliver_to'] ?? 'Room/Table');
                            $delivery_note = trim($f_row['instructions'] ?? '');
                            $payment_method = trim($f_row['payment_method'] ?? 'Online');
                        ?>
                            <tr>
                                <td>#FD-<?= $order_id; ?></td>
                                <td>
                                    <?php 
                                        $raw_data =$f_row['cart_items'] ?? '';
                                        $json_items = json_decode($raw_data, true);

                                        if (is_array($json_items)) {
                                            echo '<ul class="food-item-list">';
                                            foreach ($json_items as$item) {
                                                $i_name = htmlspecialchars($item['name'] ?? $item['item_name'] ?? 'Item', ENT_QUOTES, 'UTF-8');$i_qty  = intval($item['qty'] ?? $item['quantity'] ?? 1);
                                                echo "<li>{$i_name} <strong style='color: var(--gold);'>x{$i_qty}</strong></li>";
                                            }
                                            echo '</ul>';
                                        } else {
                                            echo htmlspecialchars($raw_data, ENT_QUOTES, 'UTF-8');
                                        }
                                    ?>
                                </td>
                                <td>
                                    <div><strong><?= htmlspecialchars($delivery_location, ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                    <?php if (!empty($delivery_note)): ?>
                                        <div class="delivery-note-text"><i class="fa-regular fa-note-sticky"></i> <?= htmlspecialchars($delivery_note, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="color: var(--text-light); font-weight: 500; font-size: 0.85rem;">
                                        <i class="fa-solid fa-wallet"></i> <?= htmlspecialchars(ucfirst($payment_method), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td style="color: var(--gold); font-weight: bold;">₹<?= number_format($amount, 2); ?></td>
                                <td>
                                    <span class="status-badge <?= $badge; ?>"><?= htmlspecialchars(ucfirst($pay_status), ENT_QUOTES, 'UTF-8'); ?></span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($can_edit_food_order): ?>
                                            <a href="edit_food_order.php?order_id=<?= $order_id; ?>" class="btn-edit-order"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                        <?php else: ?>
                                            <span class="edit-window-closed">Edit period expired</span>
                                        <?php endif; ?>

                                        <?php if ($is_paid): ?>
                                            <a href="order_success.php?order_id=<?= $order_id; ?>&total=<?=$amount; ?>" class="btn-view-bill"><i class="fa-solid fa-file-invoice"></i> Invoice</a>
                                <a href="cancel_food_order.php?order_id=<?= $order_id; ?>" class="btn-cancel-order" onclick="return confirm('Are you sure you want to cancel this order?');"><i class="fa-solid fa-xmark"></i> Cancel</a>
                                        <?php else: ?>
                                            <a href="food_payment.php?order_id=<?= $order_id; ?>&total=<?=$amount; ?>" class="btn-pay-now">Pay Online</a>
                                <a href="cancel_food_order.php?order_id=<?= $order_id; ?>" class="btn-cancel-order" onclick="return confirm('Are you sure you want to cancel this order?');"><i class="fa-solid fa-xmark"></i> Cancel</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <p><i class="fa-solid fa-circle-exclamation"></i> You haven't placed any food orders yet.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php
if (isset($stmt_f) and $stmt_f instanceof mysqli_stmt)$stmt_f->close();
if (isset($conn) and$conn instanceof mysqli and $conn->ping()) {$conn->close();
}
include 'footer.php';
ob_end_flush();
?>
