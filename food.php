<?php
include "header.php";
include "db.php";
require_once "food_menu.php";
ensureFoodMenuTable($conn);
$food_menu_result = $conn->query("SELECT * FROM food_menu_items ORDER BY id ASC");
$food_menu_items = $food_menu_result ? $food_menu_result->fetch_all(MYSQLI_ASSOC) : [];

$delivery_rooms = [];
$food_user_id = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
if ($food_user_id > 0) {
    $delivery_room_stmt = $conn->prepare("SELECT DISTINCT r.room_no, r.category FROM rooms r INNER JOIN bookings b ON TRIM(b.room_type) = CAST(r.id AS CHAR) WHERE b.user_id = ? AND LOWER(b.status) IN ('pending', 'confirmed') AND b.check_out > CURDATE() ORDER BY r.room_no");
    if ($delivery_room_stmt) {
        $delivery_room_stmt->bind_param("i", $food_user_id);
        $delivery_room_stmt->execute();
        $delivery_room_result = $delivery_room_stmt->get_result();
        while ($delivery_room = $delivery_room_result->fetch_assoc()) {
            $delivery_rooms[] = $delivery_room;
        }
        $delivery_room_stmt->close();
    }
}
?>

<!-- Include Canvas Confetti Library for Advanced Sparkle Burst Animation -->
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<!-- Alert Notification Messages -->
<?php if (isset($_GET['success'])): ?>
    <div style="background: #155724; color: #d4edda; padding: 15px; text-align: center; font-weight: bold; border-bottom: 1px solid #c3e6cb;">
        <?php echo htmlspecialchars($_GET['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div style="background: #721c24; color: #f8d7da; padding: 15px; text-align: center; font-weight: bold; border-bottom: 1px solid #f5c6cb;">
        <?php echo htmlspecialchars($_GET['error']); ?>
    </div>
<?php endif; ?>

<style>
    .food-hero {
        background: linear-gradient(rgba(11,11,11,0.75), rgba(11,11,11,0.95)), url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1200&q=80');
        background-size: cover;
        background-position: center;
        padding: 90px 5% 50px 5%;
        text-align: center;
        border-bottom: 1px solid var(--border-gold, #d4af37);
    }

    .food-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 3rem;
        color: var(--gold-primary, #d4af37);
        margin-bottom: 15px;
    }

    .food-hero p {
        color: var(--text-light, #ccc);
        max-width: 700px;
        margin: 0 auto;
        font-size: 1.05rem;
    }

    .menu-categories {
        padding: 40px 5% 20px 5%;
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .cat-btn {
        background: var(--bg-dark-card, #121212);
        border: 1px solid var(--border-gold, #d4af37);
        color: var(--text-light, #ccc);
        padding: 10px 22px;
        border-radius: 30px;
        font-size: 0.9rem;
        cursor: pointer;
        transition: 0.3s;
        outline: none !important;
    }

    .cat-btn.active, .cat-btn:hover {
        background: var(--gold-gradient, linear-gradient(45deg, #d4af37, #f3e5ab));
        color: #000;
        font-weight: 600;
        border-color: transparent;
        box-shadow: 0 4px 15px rgba(212, 175, 55, 0.4);
    }

    .food-section {
        padding: 20px 5% 80px 5%;
        max-width: 1300px;
        margin: 0 auto;
    }

    .food-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 30px;
    }

    .food-card {
        background: var(--bg-dark-card, #121212);
        border: 1px solid var(--border-gold, #d4af37);
        border-radius: 12px;
        overflow: hidden;
        backdrop-filter: blur(12px);
        transition: 0.4s ease;
        display: flex;
        flex-direction: column;
    }

    .food-card:hover {
        transform: translateY(-8px);
        border-color: var(--gold-primary, #d4af37);
        box-shadow: 0 10px 25px rgba(212, 175, 55, 0.25);
    }

    .food-img-box {
        position: relative;
        width: 100%;
        height: 200px;
        overflow: hidden;
        background: #1e1e1e;
        cursor: pointer;
    }

    .food-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .food-card:hover .food-img {
        transform: scale(1.1);
    }

    .food-tag {
        position: absolute;
        top: 12px;
        right: 12px;
        background: rgba(0,0,0,0.8);
        border: 1px solid var(--border-gold, #d4af37);
        color: var(--gold-primary, #d4af37);
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 20px;
        font-weight: 600;
    }

    .food-info {
        padding: 20px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }

    .food-info h3 {
        font-family: 'Cinzel', serif;
        color: #fff;
        font-size: 1.2rem;
        margin-bottom: 8px;
    }

    .food-info p {
        color: #aaa;
        font-size: 0.85rem;
        margin-bottom: 15px;
        height: 40px;
        overflow: hidden;
    }

    .food-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px solid rgba(255,255,255,0.08);
        padding-top: 12px;
        margin-top: auto;
    }

    .food-price {
        color: var(--gold-primary, #d4af37);
        font-weight: 700;
        font-size: 1.2rem;
    }

    .btn-add-cart {
        background: transparent;
        border: 1px solid var(--gold-primary, #d4af37);
        color: var(--gold-primary, #d4af37);
        padding: 8px 16px;
        border-radius: 4px;
        font-size: 0.85rem;
        cursor: pointer;
        transition: 0.3s;
        font-weight: 600;
        position: relative;
        overflow: hidden;
    }

    .btn-add-cart:hover {
        background: var(--gold-gradient, linear-gradient(45deg, #d4af37, #f3e5ab));
        color: #000;
        box-shadow: 0 0 15px rgba(212, 175, 55, 0.6);
    }

    /* Ripple Effect on Button Click */
    .btn-add-cart::after {
        content: "";
        position: absolute;
        width: 20px; height: 20px;
        background: rgba(255, 255, 255, 0.6);
        border-radius: 50%;
        transform: scale(10);
        opacity: 0;
        transition: transform 0.5s, opacity 1s;
    }
    .btn-add-cart:active::after {
        transform: scale(0);
        opacity: 1;
        transition: 0s;
    }

    /* Floating Cart Button & Luxury Glow Pulse */
    .floating-cart-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: var(--gold-gradient, linear-gradient(45deg, #d4af37, #f3e5ab));
        color: #000;
        padding: 15px 25px;
        border-radius: 50px;
        font-weight: 700;
        box-shadow: 0 10px 30px rgba(212, 175, 55, 0.6);
        cursor: pointer;
        z-index: 999;
        display: flex;
        align-items: center;
        gap: 10px;
        border: none;
        transition: transform 0.2s ease;
    }

    @keyframes superGlow {
        0% { transform: scale(1); box-shadow: 0 0 10px #d4af37, 0 0 20px #d4af37; }
        50% { transform: scale(1.15); box-shadow: 0 0 25px #fff, 0 0 45px #d4af37; }
        100% { transform: scale(1); box-shadow: 0 0 10px #d4af37, 0 0 20px #d4af37; }
    }

    .pulse-animation {
        animation: superGlow 0.6s ease-in-out;
    }

    /* Flying Image & Sparkle Animation Styles */
    .flying-img {
        position: fixed;
        z-index: 9999;
        width: 55px;
        height: 55px;
        object-fit: cover;
        border-radius: 50%;
        border: 2px solid #d4af37;
        box-shadow: 0 5px 20px rgba(212, 175, 55, 0.8);
        pointer-events: none;
        transition: all 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    /* Floating Badge (+1 Item Added Popup) */
    .floating-badge {
        position: fixed;
        z-index: 10000;
        background: #d4af37;
        color: #000;
        font-weight: 800;
        font-size: 0.8rem;
        padding: 4px 10px;
        border-radius: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.5);
        pointer-events: none;
        animation: floatUpBadge 0.8s ease-out forwards;
    }

    @keyframes floatUpBadge {
        0% { opacity: 1; transform: translateY(0) scale(0.8); }
        100% { opacity: 0; transform: translateY(-50px) scale(1.2); }
    }

    .cart-count {
        background: #000;
        color: #fff;
        padding: 2px 8px;
        border-radius: 50%;
        font-size: 0.85rem;
    }

    .cart-modal {
        display: none;
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.85);
        z-index: 1000;
        backdrop-filter: blur(8px);
        justify-content: center;
        align-items: center;
    }

    .cart-modal-content {
        background: #121212;
        border: 1px solid var(--border-gold, #d4af37);
        border-radius: 12px;
        width: 90%;
        max-width: 500px;
        padding: 30px;
        color: #fff;
        position: relative;
    }

    .cart-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #333;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }

    .cart-modal-header h2 {
        font-family: 'Cinzel', serif;
        color: var(--gold-primary, #d4af37);
        margin: 0;
    }

    .close-modal {
        font-size: 1.5rem;
        cursor: pointer;
        color: #aaa;
    }

    .cart-items-list {
        max-height: 220px;
        overflow-y: auto;
        margin-bottom: 20px;
        padding-right: 5px;
    }

    .cart-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid rgba(255,255,255,0.08);
    }

    .cart-item-qty {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .qty-btn {
        background: #333;
        color: #fff;
        border: none;
        width: 26px;
        height: 26px;
        border-radius: 4px;
        cursor: pointer;
        font-weight: bold;
    }

    .qty-btn:hover {
        background: var(--gold-primary, #d4af37);
        color: #000;
    }

    .form-group-modal {
        margin-bottom: 15px;
    }

    .form-group-modal label {
        display: block;
        font-size: 0.85rem;
        color: var(--gold-light, #f3e5ab);
        margin-bottom: 5px;
    }

    .form-group-modal input, .form-group-modal select {
        width: 100%;
        padding: 10px;
        background: #000;
        border: 1px solid var(--border-gold, #d4af37);
        color: #fff;
        border-radius: 6px;
        outline: none;
        box-sizing: border-box;
    }

    .btn-place-order {
        width: 100%;
        background: var(--gold-gradient, linear-gradient(45deg, #d4af37, #f3e5ab));
        color: #000;
        padding: 12px;
        border: none;
        border-radius: 6px;
        font-weight: 700;
        text-transform: uppercase;
        cursor: pointer;
    }
</style>

<section class="food-hero">
    <h1>The Royal Dining Experience</h1>
    <p>Order fresh gourmet meals directly to your suite or table at ShreNee Hotel & Resort.</p>
</section>

<!-- Menu Category Filter Buttons -->
<div class="menu-categories">
    <button class="cat-btn active" onclick="filterFood('all', this)">All Menu</button>
    <button class="cat-btn" onclick="filterFood('gujarati', this)">Gujarati Thali</button>
    <button class="cat-btn" onclick="filterFood('punjabi', this)">Punjabi Special</button>
    <button class="cat-btn" onclick="filterFood('chinese', this)">Chinese & Asian</button>
    <button class="cat-btn" onclick="filterFood('south', this)">South Indian</button>
    <button class="cat-btn" onclick="filterFood('starters', this)">Starters & Snacks</button>
    <button class="cat-btn" onclick="filterFood('dessert', this)">Desserts & Drinks</button>
</div>

<!-- Food Menu Grid -->
<section class="food-section">
    <div class="food-grid">

        <?php foreach ($food_menu_items as $food_item):
            $food_category = (string)$food_item['category'];
            $food_label = ['gujarati'=>'Gujarati','punjabi'=>'Punjabi','chinese'=>'Chinese','south'=>'South Indian','starters'=>'Starters','dessert'=>'Dessert'][$food_category] ?? ucfirst($food_category);
            $food_detail_args = htmlspecialchars(json_encode([$food_item['name'], (float)$food_item['price'], $food_item['image'], $food_item['description'], $food_label], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
            $food_cart_args = htmlspecialchars(json_encode([$food_item['name'], (float)$food_item['price'], $food_item['image']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
        ?>
        <div class="food-card" data-category="<?= htmlspecialchars($food_category, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="food-img-box" onclick="openFoodDetail(...<?= $food_detail_args; ?>)">
                <img src="<?= htmlspecialchars($food_item['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($food_item['name'], ENT_QUOTES, 'UTF-8'); ?>" class="food-img">
                <span class="food-tag"><?= htmlspecialchars($food_label, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="food-info">
                <h3><?= htmlspecialchars($food_item['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p><?= htmlspecialchars($food_item['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                <div class="food-footer">
                    <span class="food-price">&#8377; <?= number_format((float)$food_item['price'], 0); ?></span>
                    <button class="btn-add-cart" onclick="addToCart(event, ...<?= $food_cart_args; ?>)"><i class="fa-solid fa-cart-plus"></i> Add to Order</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>    </div>
</section>

<!-- Floating Cart Button -->
<button class="floating-cart-btn" id="floatingCartBtn" onclick="openCartModal()">
    <i class="fa-solid fa-utensils"></i> View Order
    <span class="cart-count" id="cartCount">0</span>
</button>

<!-- Food Item Detail Modal -->
<div class="cart-modal" id="foodDetailModal">
    <div class="cart-modal-content" style="text-align: center;">
        <span class="close-modal" onclick="closeFoodDetailModal()" style="position: absolute; right: 20px; top: 15px;">&times;</span>
        
        <img id="modalFoodImg" src="" alt="Food" style="width: 100%; height: 220px; object-fit: cover; border-radius: 8px; margin-bottom: 15px; border: 1px solid var(--border-gold, #d4af37);">
        
        <span id="modalFoodTag" class="food-tag" style="position: relative; top: 0; right: 0; display: inline-block; margin-bottom: 10px;"></span>
        
        <h2 id="modalFoodTitle" style="font-family: 'Cinzel', serif; color: var(--gold-primary, #d4af37); margin-bottom: 10px;"></h2>
        
        <p id="modalFoodDesc" style="color: #ccc; font-size: 0.9rem; margin-bottom: 20px; text-align: center; height: auto;"></p>
        
        <div style="font-size: 1.4rem; font-weight: bold; color: var(--gold-primary, #d4af37); margin-bottom: 20px;" id="modalFoodPrice"></div>

        <!-- Quantity Selection -->
        <div style="display: flex; justify-content: center; align-items: center; gap: 15px; margin-bottom: 20px;">
            <label style="color: #fff; font-weight: 600;">Quantity:</label>
            <button type="button" class="qty-btn" onclick="changeModalQty(-1)">-</button>
            <span id="modalQty" style="font-size: 1.2rem; font-weight: bold; min-width: 20px;">1</span>
            <button type="button" class="qty-btn" onclick="changeModalQty(1)">+</button>
        </div>

        <button type="button" class="btn-place-order" onclick="addFromModalToCart()">
            <i class="fa-solid fa-cart-plus"></i> Add To Cart
        </button>
    </div>
</div>

<!-- Order Checkout Modal -->
<div class="cart-modal" id="cartModal">
    <div class="cart-modal-content">
        <div class="cart-modal-header">
            <h2>Your Food Order</h2>
            <span class="close-modal" onclick="closeCartModal()">&times;</span>
        </div>

        <div class="cart-items-list" id="cartItemsList">
            <!-- Items filled dynamically via JS -->
        </div>

        <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 1.1rem; margin-bottom: 20px;">
            <span>Total Payable:</span>
            <span style="color: var(--gold-primary, #d4af37);" id="cartTotal">₹ 0</span>
        </div>

        <form action="food_payment.php" method="POST">
            <input type="hidden" name="cart_data" id="cartDataInput">
            <input type="hidden" name="total_amount" id="totalAmountInput">

            <div class="form-group-modal">
                <label>Deliver To (Select Room / Restaurant Table)</label>
                <select name="deliver_to" required>
                    <option value="">-- Choose Location --</option>
                    <option value="Restaurant">Restaurant (Dine-in)</option>
                    <?php if ($delivery_rooms): ?>
                        <optgroup label="Your Active Booked Rooms">
                            <?php foreach ($delivery_rooms as $delivery_room): ?>
                                <?php $delivery_label = 'Room ' . $delivery_room['room_no'] . ' (' . $delivery_room['category'] . ')'; ?>
                                <option value="<?= htmlspecialchars($delivery_label, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($delivery_label, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                    <optgroup label="Restaurant Tables">
                        <?php for ($table_number = 1; $table_number <= 5; $table_number++): ?>
                            <option value="Restaurant Table <?= $table_number; ?>">Table <?= $table_number; ?></option>
                        <?php endfor; ?>
                    </optgroup>
                </select>
            </div>

            <div class="form-group-modal">
                <label>Special Cooking Instruction (Optional)</label>
                <input type="text" name="instructions" placeholder="e.g. Less spicy, extra sauce">
            </div>

            <button type="submit" class="btn-place-order"><i class="fa-solid fa-credit-card"></i> Place Food Order</button>
        </form>
    </div>
</div>

<script>
    let cart = [];
    let currentModalItem = { name: '', price: 0, qty: 1, imgSrc: '' };

    function filterFood(category, btnElement) {
        let cards = document.querySelectorAll('.food-card');
        let buttons = document.querySelectorAll('.cat-btn');

        buttons.forEach(btn => btn.classList.remove('active'));
        if(btnElement) btnElement.classList.add('active');

        cards.forEach(card => {
            if (category === 'all' || card.getAttribute('data-category') === category) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Advanced Luxury Animation: Flying Thumbnail, Sparkle Burst & Floating +1 Badge
    function triggerAdvancedAnimation(event, imgSrc) {
        let targetCart = document.getElementById('floatingCartBtn');
        let cartRect = targetCart.getBoundingClientRect();
        
        let clickX = event.clientX;
        let clickY = event.clientY;

        // 1. Flying Image Animation
        let flyer = document.createElement('img');
        flyer.src = imgSrc;
        flyer.className = 'flying-img';
        flyer.style.left = clickX + 'px';
        flyer.style.top = clickY + 'px';
        document.body.appendChild(flyer);
        
        setTimeout(() => {
            flyer.style.left = (cartRect.left + cartRect.width / 2) + 'px';
            flyer.style.top = (cartRect.top + cartRect.height / 2) + 'px';
            flyer.style.width = '25px';
            flyer.style.height = '25px';
            flyer.style.opacity = '0.3';
        }, 30);

        // 2. Floating "+1 Added" Badge Popup
        let badge = document.createElement('div');
        badge.className = 'floating-badge';
        badge.innerText = '+1 Item Added';
        badge.style.left = clickX + 'px';
        badge.style.top = (clickY - 20) + 'px';
        document.body.appendChild(badge);

        setTimeout(() => {
            badge.remove();
        }, 800);

        // 3. Canvas Confetti Sparkle Burst at Cart Position
        setTimeout(() => {
            flyer.remove();
            targetCart.classList.add('pulse-animation');
            
            // Trigger gold particle confetti right around the cart button
            let xPos = (cartRect.left + cartRect.width / 2) / window.innerWidth;
            let yPos = (cartRect.top + cartRect.height / 2) / window.innerHeight;
            
            confetti({
                particleCount: 25,
                spread: 60,
                origin: { x: xPos, y: yPos },
                colors: ['#d4af37', '#f3e5ab', '#ffffff'],
                zIndex: 99999
            });

            setTimeout(() => {
                targetCart.classList.remove('pulse-animation');
            }, 600);
        }, 800);
    }

    function addToCart(event, name, price, imgSrc) {
        let existing = cart.find(item => item.name === name);
        if (existing) {
            existing.qty += 1;
        } else {
            cart.push({ name: name, price: price, qty: 1 });
        }
        updateCartUI();
        triggerAdvancedAnimation(event, imgSrc);
    }

    function openFoodDetail(name, price, imgSrc, desc, tag) {
        currentModalItem = { name: name, price: price, qty: 1, imgSrc: imgSrc };

        document.getElementById('modalFoodTitle').innerText = name;
        document.getElementById('modalFoodPrice').innerText = '₹ ' + price;
        document.getElementById('modalFoodImg').src = imgSrc;
        document.getElementById('modalFoodDesc').innerText = desc;
        document.getElementById('modalFoodTag').innerText = tag;
        document.getElementById('modalQty').innerText = 1;

        document.getElementById('foodDetailModal').style.display = 'flex';
    }

    function closeFoodDetailModal() {
        document.getElementById('foodDetailModal').style.display = 'none';
    }

    function changeModalQty(change) {
        currentModalItem.qty += change;
        if (currentModalItem.qty < 1) currentModalItem.qty = 1;
        document.getElementById('modalQty').innerText = currentModalItem.qty;
    }

    function addFromModalToCart() {
        let existing = cart.find(item => item.name === currentModalItem.name);
        if (existing) {
            existing.qty += currentModalItem.qty;
        } else {
            cart.push({ 
                name: currentModalItem.name, 
                price: currentModalItem.price, 
                qty: currentModalItem.qty 
            });
        }
        
        updateCartUI();
        
        let modalBtn = document.querySelector('#foodDetailModal .btn-place-order');
        let rect = modalBtn.getBoundingClientRect();
        let mockEvent = { clientX: rect.left + rect.width / 2, clientY: rect.top + rect.height / 2 };
        
        closeFoodDetailModal();
        triggerAdvancedAnimation(mockEvent, currentModalItem.imgSrc);
    }

    function updateQty(index, change) {
        cart[index].qty += change;
        if (cart[index].qty <= 0) {
            cart.splice(index, 1);
        }
        updateCartUI();
    }

    function updateCartUI() {
        let count = 0;
        let total = 0;
        let listHTML = '';

        cart.forEach((item, index) => {
            count += item.qty;
            total += item.price * item.qty;
            listHTML += `
                <div class="cart-item">
                    <div>
                        <div style="font-weight: 600;">${item.name}</div>
                        <div style="font-size: 0.8rem; color: #888;">₹ ${item.price} x ${item.qty}</div>
                    </div>
                    <div class="cart-item-qty">
                        <button type="button" class="qty-btn" onclick="updateQty(${index}, -1)">-</button>
                        <span>${item.qty}</span>
                        <button type="button" class="qty-btn" onclick="updateQty(${index}, 1)">+</button>
                    </div>
                </div>
            `;
        });

        document.getElementById('cartCount').innerText = count;
        document.getElementById('cartTotal').innerText = '₹ ' + total;
        document.getElementById('cartItemsList').innerHTML = listHTML || '<p style="text-align:center; color:#888;">Your cart is empty!</p>';
        document.getElementById('cartDataInput').value = JSON.stringify(cart);
        document.getElementById('totalAmountInput').value = total;
    }

    function openCartModal() {
        if(cart.length === 0) {
            alert('Please add any item to your order first.');
            return;
        }
        document.getElementById('cartModal').style.display = 'flex';
    }

    function closeCartModal() {
        document.getElementById('cartModal').style.display = 'none';
    }
</script>

<?php include "footer.php"; ?>
