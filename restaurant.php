<?php
session_start();

// Application logic.
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Application logic.
include_once "../config.php";

$msg = '';
$error = '';

// Application logic.

// Application logic.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $delete = $conn->prepare("DELETE FROM food_orders WHERE id = ?");
    $delete->bind_param("i", $order_id);
    if ($delete->execute() && $delete->affected_rows > 0) {
        $_SESSION['msg'] = "Order #{$order_id} deleted successfully.";
    } else {
        $_SESSION['error'] = 'Could not delete the order. Please try again.';
    }
    $delete->close();
    header('Location: restaurant.php');
    exit();
}
if (isset($_SESSION['msg'])) {
    $msg = $_SESSION['msg'];
    unset($_SESSION['msg']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Application logic.
$sql = "SELECT fo.*, u.name AS guest_name FROM food_orders fo LEFT JOIN users u ON fo.user_id = u.id ORDER BY fo.id DESC";
$orders_result = $conn->query($sql);

// Application logic.
include "header.php";
?>

<style>
    .page-container {
        padding: 40px 30px;
        max-width: 1200px;
        margin: 0 auto;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .page-header h1 {
        font-family: 'Cinzel', serif;
        color: var(--gold-primary);
        font-size: 1.8rem;
    }

    .filter-box select {
        background: rgba(0, 0, 0, 0.7);
        border: 1px solid var(--border-gold);
        color: #fff;
        padding: 8px 12px;
        border-radius: 5px;
        outline: none;
        cursor: pointer;
    }

    .table-card {
        background: var(--bg-card);
        border: 1px solid var(--border-gold);
        border-radius: 10px;
        padding: 20px;
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5);
    }

    .table-responsive {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    th, td {
        padding: 12px 10px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        font-size: 0.85rem;
        vertical-align: middle;
    }

    th {
        color: var(--gold-light);
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
    }

    td {
        color: #ddd;
    }

    .status-select {
        background: #111;
        border: 1px solid var(--border-gold);
        color: #fff;
        padding: 5px;
        border-radius: 4px;
        font-size: 0.8rem;
    }

    .btn-update {
        background: var(--gold-primary);
        color: #000;
        border: none;
        padding: 5px 10px;
        border-radius: 4px;
        font-weight: 600;
        cursor: pointer;
        font-size: 0.75rem;
        margin-left: 5px;
    }

    .order-buttons { display: flex; align-items: center; gap: 4px; white-space: nowrap; }
    .order-buttons a, .order-buttons button { display: inline-block; padding: 5px 8px; border: 0; border-radius: 4px; color: #fff; font-size: .75rem; text-decoration: none; cursor: pointer; }
    .order-view { background: #3498db; }
    .order-edit { background: #16b8c9; }
    .order-delete { background: #e74c3c; }
    .order-buttons form { margin: 0; }
    .alert-success {
        background: rgba(40, 167, 69, 0.2);
        border: 1px solid #28a745;
        color: #28a745;
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 0.95rem;
        backdrop-filter: blur(10px);
    }

    .alert-error {
        background: rgba(220, 53, 69, 0.2);
        border: 1px solid #dc3545;
        color: #dc3545;
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 0.95rem;
        backdrop-filter: blur(10px);
    }

    .item-list {
        margin: 0;
        padding-left: 18px;
        font-size: 0.85rem;
    }
</style>

<div class="page-container">
    <div class="page-header">
        <h1>Restaurant Food Orders</h1></div>

    <?php if (!empty($msg)): ?>
        <div class="alert-success"><?= htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="table-card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Guest Name</th>
                        <th>Location / Room</th>
                        <th>Items</th>
                        <th>Special Instructions</th>
                        <th>Total Amount</th>
                        <th>Current Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders_result && $orders_result->num_rows > 0): ?>
                        <?php while ($row = $orders_result->fetch_assoc()): ?>
                            <?php 
                                $guest_name = !empty($row['guest_name']) ? $row['guest_name'] : 'Guest #' . ($row['user_id'] ?? 'N/A');
                                $status     = $row['status'] ?? 'Pending';

                                $formatted_items = '';
                                // Application logic.
                                $raw_items = json_decode($row['cart_items'] ?? '', true);

                                if (is_array($raw_items)) {
                                    $formatted_items .= '<ul class="item-list">';
                                    foreach ($raw_items as $item) {
                                        $item_name = htmlspecialchars($item['name'] ?? 'Item');
                                        $item_qty  = intval($item['qty'] ?? 1);
                                        $formatted_items .= "<li>{$item_name} <strong>x{$item_qty}</strong></li>";
                                    }
                                    $formatted_items .= '</ul>';
                                } else {
                                    $clean_text = htmlspecialchars_decode($row['cart_items'] ?? 'N/A');
                                    $formatted_items = '<span style="font-size: 0.85rem;">• ' . htmlspecialchars($clean_text) . '</span>';
                                }
                            ?>
                            <tr>
                                <td>#<?= $row['id']; ?></td>
                                <td style="text-transform: capitalize;"><?= htmlspecialchars($guest_name); ?></td>
                                <!-- Uses the deliver_to column. -->
                                <td style="color: #ccc;"><?= htmlspecialchars($row['deliver_to'] ?? 'N/A'); ?></td>
                                <td><?= $formatted_items; ?></td>
                                <td style="color: #aaa; font-style: italic;"><?= htmlspecialchars($row['instructions'] ?? '-'); ?></td>
                                <td style="color: var(--gold-primary); font-weight: 600;">₹<?= number_format($row['total_amount'], 2); ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($status); ?></strong>
                                </td>
                                <td>
    <div class="order-buttons">
        <a class="order-view" href="view_restaurant_order.php?id=<?= (int)$row['id']; ?>">View</a>
        <a class="order-edit" href="edit_restaurant_order.php?id=<?= (int)$row['id']; ?>">Edit</a>
        <form action="restaurant.php" method="POST" onsubmit="return confirm('Delete order #<?= (int)$row['id']; ?>? This cannot be undone.');">
            <input type="hidden" name="order_id" value="<?= (int)$row['id']; ?>">
            <button class="order-delete" type="submit" name="delete_order">Delete</button>
        </form>
    </div>
</td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #777; padding: 20px;">No food orders found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
