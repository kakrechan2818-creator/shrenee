<?php
// Application logic.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Application logic.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    ob_clean();
    $id = $_POST['item_id'] ?? '';
    
    if ($_POST['action'] === 'update_qty' && isset($_SESSION['cart'][$id])) {
        $change = intval($_POST['change']);
        $_SESSION['cart'][$id]['qty'] += $change;
        
        if ($_SESSION['cart'][$id]['qty'] <= 0) {
            unset($_SESSION['cart'][$id]);
        }
    }
    
    $total = 0;
    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['qty'];
        }
    }
    
    echo json_encode([
        'status' => 'success', 
        'total' => $total, 
        'cart' => $_SESSION['cart']
    ]);
    exit();
}

$cart = $_SESSION['cart'];

// Application logic.
if (file_exists('header.php')) {
    include 'header.php';
}
?>

<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <title>View Order - ShreNee Hotel & Resort</title>
    <style>
        body { background-color: #0b0b0b; color: #fff; font-family: 'Poppins', sans-serif; }
        .order-container { max-width: 650px; margin: 40px auto; padding: 0 20px; }
        .order-card { background: #141414; border: 1px solid rgba(212, 175, 55, 0.4); border-radius: 12px; padding: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.8); }
        .order-title { font-family: 'Cinzel', serif; color: #D4AF37; font-size: 1.4rem; border-bottom: 1px solid rgba(212, 175, 55, 0.3); padding-bottom: 12px; margin-bottom: 20px; }
        .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .item-details h4 { margin: 0 0 5px 0; font-size: 1rem; color: #fff; }
        .item-details p { margin: 0; font-size: 0.85rem; color: #aaa; }
        .qty-controls { display: flex; align-items: center; gap: 10px; background: #222; padding: 4px 10px; border-radius: 6px; }
        .btn-qty { background: #333; color: #fff; border: none; width: 26px; height: 26px; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .btn-qty:hover { background: #D4AF37; color: #000; }
        .total-payable-box { display: flex; justify-content: space-between; align-items: center; margin-top: 25px; padding-top: 15px; border-top: 2px dashed rgba(212, 175, 55, 0.4); font-size: 1.2rem; font-weight: bold; }
        .total-price { color: #D4AF37; font-size: 1.4rem; }
        .form-group { margin-top: 20px; }
        .form-group label { display: block; font-size: 0.85rem; color: #D4AF37; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px; background: #0b0b0b; border: 1px solid rgba(212, 175, 55, 0.3); border-radius: 6px; color: #fff; outline: none; box-sizing: border-box; }
        .btn-place-order { width: 100%; margin-top: 25px; padding: 14px; background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728); border: none; color: #000; font-weight: bold; font-size: 1rem; border-radius: 6px; cursor: pointer; transition: 0.3s; }
        .btn-place-order:hover { opacity: 0.9; transform: translateY(-2px); }
    </style>
</head>
<body>

<div class="order-container">
    <div class="order-card">
        <div class="order-title">Your Order Summary</div>

        <form action="process_food_payment.php" method="POST">
            <div id="cart-items-list">
                <?php 
                $grand_total = 0;
                if (!empty($cart)): 
                    foreach ($cart as $id => $item):
                        $item_total = $item['price'] * $item['qty'];
                        $grand_total += $item_total;
                ?>
                    <div class="cart-item" id="item-row-<?= $id; ?>">
                        <div class="item-details">
                            <h4><?= htmlspecialchars($item['name']); ?></h4>
                            <p>₹ <?= number_format($item['price'], 2); ?> x <span class="item-qty-text"><?= $item['qty']; ?></span></p>
                        </div>
                        <div class="qty-controls">
                            <button type="button" class="btn-qty" onclick="updateQty('<?= $id; ?>', -1)">-</button>
                            <span class="qty-val" id="qty-val-<?= $id; ?>"><?= $item['qty']; ?></span>
                            <button type="button" class="btn-qty" onclick="updateQty('<?= $id; ?>', 1)">+</button>
                        </div>
                    </div>
                <?php 
                    endforeach;
                else: 
                ?>
                    <div style="text-align: center; padding: 30px 0; color: #888;">
    <p>Your cart is empty.</p>
    <a href="food.php" style="color: #D4AF37;">Return to the menu</a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($cart)): ?>
                <div class="form-group">
            <label>Room or Table Number (Deliver To):</label>
            <input type="text" name="deliver_to" class="form-control" placeholder="For example: Room 102 or Table 5" required>
                </div>

                <div class="form-group">
            <label>Payment Method:</label>
                    <select name="payment_method" class="form-control" required>
                        <option value="UPI / Online">UPI / Online Payment</option>
                        <option value="Credit/Debit Card">Credit / Debit Card</option>
                        <option value="Cash on Delivery">Pay at Room (Cash)</option>
                    </select>
                </div>

                <div class="total-payable-box">
                    <span>Total Payable:</span>
                    <span class="total-price" id="grand-total">₹ <?= number_format($grand_total, 2); ?></span>
                </div>

                <button type="submit" class="btn-place-order">Proceed to Payment</button>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
function updateQty(itemId, change) {
    const formData = new FormData();
    formData.append('action', 'update_qty');
    formData.append('item_id', itemId);
    formData.append('change', change);

    fetch('view_order.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            location.reload();
        }
    });
}
</script>

</body>
</html>

<?php 
if (file_exists('footer.php')) {
    include 'footer.php'; 
}
?>
