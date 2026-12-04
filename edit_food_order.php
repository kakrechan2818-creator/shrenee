<?php
ob_start();
session_start();

if (!isset($_SESSION['user_id']) && !isset($_SESSION['id']) && !isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; 

$conn = new mysqli($db_host,$db_user, $db_pass,$db_name);
if ($conn->connect_error) {
    die("Database Connection Error");
}
require_once __DIR__ . '/food_order_helpers.php';
if (!ensureFoodOrderAccounting($conn)) {
    die('Could not initialize food order payment records.');
}

$user_id = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$allowed_delivery_locations = ['Restaurant'];
for ($table_number = 1; $table_number <= 5; $table_number++) {
    $allowed_delivery_locations[] = "Restaurant Table {$table_number}";
}
$delivery_rooms = [];
$delivery_room_stmt = $conn->prepare("SELECT DISTINCT r.room_no, r.category FROM rooms r INNER JOIN bookings b ON TRIM(b.room_type) = CAST(r.id AS CHAR) WHERE b.user_id = ? AND LOWER(b.status) IN ('pending', 'confirmed') AND b.check_out > CURDATE() ORDER BY r.room_no");
if ($delivery_room_stmt) {
    $delivery_room_stmt->bind_param("i", $user_id);
    $delivery_room_stmt->execute();
    $delivery_room_result = $delivery_room_stmt->get_result();
    while ($delivery_room = $delivery_room_result->fetch_assoc()) {
        $room_location = 'Room ' . $delivery_room['room_no'] . ' (' . $delivery_room['category'] . ')';
        $delivery_rooms[] = $room_location;
        $allowed_delivery_locations[] = $room_location;
    }
    $delivery_room_stmt->close();
}

// Application logic.
$menu_items = [
    ['name' => 'Royal Gujarati Thali', 'price' => 450],
    ['name' => 'Kathiyawadi Sev Tameta', 'price' => 220],
    ['name' => 'Special Ringan Bhartu', 'price' => 260],
    ['name' => 'Rajwadi Masala Khichdi & Kadhi', 'price' => 210],
    ['name' => 'Paneer Butter Masala', 'price' => 340],
    ['name' => 'ShreNee Special Dal Makhani', 'price' => 280],
    ['name' => 'Paneer Tikka Lababdar', 'price' => 360],
    ['name' => 'Royal Kaju Curry Masala', 'price' => 380],
    ['name' => 'Butter Garlic Naan Basket', 'price' => 150],
    ['name' => 'Hakka Noodles & Manchurian', 'price' => 290],
    ['name' => 'Triple Schezwan Fried Rice', 'price' => 310],
    ['name' => 'Crispy Chilli Paneer Dry', 'price' => 270],
    ['name' => 'Special Mysore Masala Dosa', 'price' => 220],
    ['name' => 'Cheese Burst Masala Dosa', 'price' => 250],
    ['name' => 'Medu Vada Platter', 'price' => 160],
    ['name' => 'Royal Hara Bhara Kabab', 'price' => 210],
    ['name' => 'Crispy Cheese Corn Balls', 'price' => 240],
    ['name' => 'Tandoori Paneer Tikka Starter', 'price' => 290],
    ['name' => 'Royal Kesar Pista Shrikhand', 'price' => 180],
    ['name' => 'Sizzling Gulab Jamun with Ice Cream', 'price' => 190],
    ['name' => 'Royal Kulhad Masala Chai', 'price' => 80]
];

// Application logic.
$stmt =$conn->prepare("SELECT *, TIMESTAMPDIFF(SECOND, created_at, CURRENT_TIMESTAMP) AS edit_age_seconds FROM food_orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);$stmt->execute();
$result =$stmt->get_result();

if ($result &&$result->num_rows > 0) {
    $order =$result->fetch_assoc();
} else {
    header("Location: food_orders.php");
    exit();
}
$stmt->close();

$food_order_age_seconds = (int)($order['edit_age_seconds'] ?? -1);
if ($food_order_age_seconds < 0 || $food_order_age_seconds > 1800) {
    header("Location: food_orders.php?edit_expired=1");
    exit();
}
$previous_total_amount = (float)($order['total_amount'] ?? 0);
$paid_amount = (float)($order['paid_amount'] ?? 0);

// Application logic.
$items = [];
if (!empty($order['cart_items'])) {
    $decoded = json_decode($order['cart_items'], true);
    if (is_array($decoded)) {
        $items =$decoded;
    }
}

// Application logic.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deliver_to = trim($_POST['deliver_to'] ?? '');
    if (!in_array($deliver_to, $allowed_delivery_locations, true)) {
        die('Please select one of your booked rooms, the restaurant, or a restaurant table.');
    }
    
    $updated_items = [];$new_total = 0;

    if (isset($_POST['item_name']) && is_array($_POST['item_name'])) {
        for ($i = 0; $i < count($_POST['item_name']); $i++) {$name = trim($_POST['item_name'][$i]);
            $price = floatval($_POST['item_price'][$i]);$qty = intval($_POST['item_qty'][$i]);
            
            if ($qty > 0 && !empty($name)) {$updated_items[] = [
                    'name' => $name,
                    'price' => $price,
                    'qty' => $qty
                ];
                $new_total += ($price * $qty);
            }
        }
    }

    $json_food_items = json_encode($updated_items);

    $new_status = $new_total > $paid_amount + 0.005 ? 'Pending' : 'Confirmed';
    $update_stmt =$conn->prepare("UPDATE food_orders SET deliver_to = ?, cart_items = ?, total_amount = ?, previous_total_amount = ?, status = ? WHERE id = ? AND user_id = ?");
    $update_stmt->bind_param("ssddsii", $deliver_to, $json_food_items, $new_total, $previous_total_amount, $new_status, $order_id, $user_id);

    if ($update_stmt->execute()) {
        $update_stmt->close();$conn->close();
    header("Location: food_orders.php?success=" . urlencode("The order was updated successfully!"));
        exit();
    } else {
        $update_stmt->close();
    }
}

include 'header.php';
?>

<style>
    :root {
        --bg-black: #0b0c10;
        --card-bg: rgba(20, 20, 20, 0.9);
        --gold: #d4af37;
        --border-gold: rgba(212, 175, 55, 0.3);
    }
    body { background-color: var(--bg-black); color: #fff; }
    .edit-container { max-width: 900px; margin: 40px auto; padding: 30px; background: var(--card-bg); border: 1px solid var(--border-gold); border-radius: 10px; }
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid var(--border-gold); padding-bottom: 15px; }
    .page-header h2 { font-family: 'Cinzel', serif; color: var(--gold); margin: 0; font-size: 1.6rem; }
    .btn-back { color: var(--gold); border: 1px solid var(--gold); padding: 6px 14px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; }
    .btn-back:hover { background: var(--gold); color: #000; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; margin-bottom: 8px; color: var(--gold); font-weight: bold; }
    .form-control { width: 100%; padding: 10px; background: #1a1a1a; border: 1px solid var(--border-gold); color: #fff; border-radius: 5px; }
    .btn-update { background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); color: #000; padding: 12px 20px; border: none; font-weight: bold; border-radius: 5px; cursor: pointer; width: 100%; font-size: 1rem; }
    table.item-table { width: 100%; margin-bottom: 15px; border-collapse: collapse; }
    table.item-table th, table.item-table td { padding: 8px; border: 1px solid rgba(255,255,255,0.1); text-align: left; font-size: 0.9rem; }
    table.item-table th { background: rgba(212,175,55,0.1); color: var(--gold); }
    .btn-remove-row { background: #dc3545; color: #fff; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; }
    .btn-add-row { background: var(--gold); color: #000; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 0.85rem; margin-top: 5px; }
    .edit-billing-summary { background: rgba(212,175,55,.05); padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px dashed var(--gold); }
    .edit-billing-summary div { margin: 4px 0; }
    .edit-billing-summary .adjustment { border-top: 1px solid rgba(212,175,55,.25); margin-top: 9px; padding-top: 9px; color: var(--gold-light); }
</style>

<div class="edit-container">
    <div class="page-header">
        <h2><i class="fa-solid fa-pen-to-square"></i> Edit Food Order</h2>
        <a href="food_orders.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Back to Orders</a>
    </div>

    <form method="POST" action="">
        <div style="background: rgba(212,175,55,0.05); padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px dashed var(--gold);">
            <strong>Order ID:</strong> #FD-<?= $order['id']; ?><br>
            <strong>Previous food total:</strong> ₹<?= number_format($previous_total_amount, 2); ?><br>
            <strong>Already paid:</strong> ₹<?= number_format($paid_amount, 2); ?><br>
            <strong>Updated food total:</strong> ₹<span id="display_total"><?= number_format($order['total_amount'] ?? 0, 2); ?></span><br>
            <strong id="payment_adjustment"></strong>
        </div>

        <div class="form-group">
            <label><i class="fa-solid fa-utensils"></i> Ordered Items, Prices & Quantities:</label>
            <table class="item-table" id="itemsTable">
                <thead>
                    <tr>
                        <th width="45%">Item Name</th>
                        <th width="20%">Price (₹)</th>
                        <th width="20%">Quantity</th>
                        <th width="15%">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (!empty($items) && is_array($items)) {
                        foreach ($items as$item) {
                            $sel_name =$item['name'] ?? '';
                            $sel_price = floatval($item['price'] ?? 0);
                            $sel_qty = intval($item['qty'] ?? 1);
                            
                            echo "<tr>";
                            echo "<td>";
                            echo "<select name='item_name[]' class='form-control item-select' style='padding:6px;' onchange='updateItemPrice(this)' required>";
                            echo "<option value=''>Select Item</option>";
                            foreach ($menu_items as $m) {$m_name = htmlspecialchars($m['name'], ENT_QUOTES);$m_price = floatval($m['price']);$selected = ($m_name ===$sel_name) ? 'selected' : '';
                                echo "<option value='{$m_name}' data-price='{$m_price}' {$selected}>{$m_name} (₹{$m_price})</option>";
                            }
                            echo "</select>";
                            echo "</td>";
                            
                            echo "<td><input type='text' name='item_price[]' value='{$sel_price}' class='form-control item-price' readonly style='padding:6px;'></td>";
                            echo "<td><input type='number' name='item_qty[]' value='{$sel_qty}' min='1' class='form-control item-qty' style='padding:6px;' oninput='calculateTotal()' required></td>";
                            echo "<td><button type='button' class='btn-remove-row' onclick='removeRow(this)'>X</button></td>";
                            echo "</tr>";
                        }
                    }
                    ?>
                </tbody>
            </table>
            <button type="button" class="btn-add-row" onclick="addRow()"><i class="fa-solid fa-plus"></i> Add New Item</button>
        </div>

        <div class="form-group" style="margin-top: 20px;">
            <label for="deliveryLocation"><i class="fa-solid fa-location-dot"></i> Delivery Location:</label>
            <select id="deliveryLocation" name="deliver_to" class="form-control" required>
                <option value="">-- Choose a delivery location --</option>
                <option value="Restaurant" <?= ($order['deliver_to'] ?? '') === 'Restaurant' ? 'selected' : '' ?>>Restaurant (Dine-in)</option>
                <?php if ($delivery_rooms): ?>
                    <optgroup label="Your Active Booked Rooms">
                        <?php foreach ($delivery_rooms as $room_location): ?>
                            <option value="<?= htmlspecialchars($room_location, ENT_QUOTES, 'UTF-8') ?>" <?= ($order['deliver_to'] ?? '') === $room_location ? 'selected' : '' ?>><?= htmlspecialchars($room_location, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endif; ?>
                <optgroup label="Restaurant Tables">
                    <?php for ($table_number = 1; $table_number <= 5; $table_number++): $table_location = "Restaurant Table {$table_number}"; ?>
                        <option value="<?= htmlspecialchars($table_location, ENT_QUOTES, 'UTF-8') ?>" <?= ($order['deliver_to'] ?? '') === $table_location ? 'selected' : '' ?>>Table <?= $table_number ?></option>
                    <?php endfor; ?>
                </optgroup>
            </select>
        </div>

        <button type="submit" class="btn-update"><i class="fa-solid fa-check"></i> Update Order</button>
    </form>
</div>

<script>
const menuList = <?php echo json_encode($menu_items); ?>;

function updateItemPrice(selectElement) {
    let row = selectElement.closest('tr');
    let selectedOption = selectElement.options[selectElement.selectedIndex];
    let price = selectedOption.getAttribute('data-price') || 0;
    
    row.querySelector('.item-price').value = parseFloat(price).toFixed(2);
    calculateTotal();
}

function calculateTotal() {
    let total = 0;
    let rows = document.querySelectorAll('#itemsTable tbody tr');
    rows.forEach(row => {
        let price = parseFloat(row.querySelector('.item-price').value) || 0;
        let qty = parseInt(row.querySelector('.item-qty').value) || 0;
        total += price * qty;
    });
    document.getElementById('display_total').innerText = total.toFixed(2);
    const balance = total - <?= json_encode($paid_amount) ?>;
    const adjustment = document.getElementById('payment_adjustment');
    adjustment.innerText = balance > 0.005
        ? 'Additional payment online: ₹' + balance.toFixed(2)
        : (balance < -0.005
            ? 'Extra amount paid: ₹' + Math.abs(balance).toFixed(2) + ' (settle at the hotel)'
            : 'No additional payment due.');
}

calculateTotal();

function addRow() {
    let tbody = document.querySelector('#itemsTable tbody');
    let newRow = document.createElement('tr');
    
    let optionsHtml = "<option value=''>Select Item</option>";
    menuList.forEach(m => {
        let name = m.name || '';
        let price = m.price || 0;
        optionsHtml += `<option value='${name}' data-price='${price}'>${name} (₹${price})</option>`;
    });

    newRow.innerHTML = `
        <td><select name='item_name[]' class='form-control item-select' style='padding:6px;' onchange='updateItemPrice(this)' required>${optionsHtml}</select></td>
        <td><input type='text' name='item_price[]' value='0.00' class='form-control item-price' readonly style='padding:6px;'></td>
        <td><input type='number' name='item_qty[]' value='1' min='1' class='form-control item-qty' style='padding:6px;' oninput='calculateTotal()' required></td>
        <td><button type='button' class='btn-remove-row' onclick='removeRow(this)'>X</button></td>
    `;
    tbody.appendChild(newRow);
    calculateTotal();
}

function removeRow(btn) {
    let row = btn.closest('tr');
    let tbody = document.querySelector('#itemsTable tbody');
    if (tbody.rows.length > 1) {
        row.remove();
        calculateTotal();
    } else {
            alert("The order must contain at least one item.");
    }
}
</script>

<?php 
include 'footer.php';
ob_end_flush();
?>
