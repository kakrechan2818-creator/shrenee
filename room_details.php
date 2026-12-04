<?php
include "header.php";
require_once __DIR__ . "/room_descriptions.php";

// Database Connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get Room ID from URL safely
$room_id = isset($_GET['room_id']) ? intval($_GET['room_id']) : 1;

// Fetch Room Details
$sql = "SELECT * FROM rooms WHERE id = $room_id";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $room = $result->fetch_assoc();
} else {
    echo "<div style='color:white; text-align:center; padding:100px;'><h2>Room not available.</h2><a href='rooms.php' style='color:#d4af37;'>View all rooms</a></div>";
    include "footer.php";
    exit;
}

// Application logic.
function getDetailRoomImage($room_id) {
    $images = [
        1  => 'img/room1.jpg',
        2  => 'img/room2.jpg',
        3  => 'img/room3.jpg',
        4  => 'img/room4.jpg',
        5  => 'img/room5.jpg',
        6  => 'img/room6.jpg',
        7  => 'img/room7.jpg',
        8  => 'img/room8.jpg',
        9  => 'img/room9.jpg',
        10 => 'img/room10.jpg',
        11 => 'img/room11.jpg',
        12 => 'img/room12.jpg',
        13 => 'img/delux.jpg',
        14 => 'img/room13.jpg',
        15 => 'img/Executive.jpg',
        16 => 'img/Presidential.jpg',
        17 => 'img/room15.jpg',
        18 => 'img/room12.jpg',
        19 => 'img/room13.jpg',
        20 => 'img/room3.jpg',
        21 => 'img/room4.jpg',
        22 => 'img/room5.jpg',
        23 => 'img/room6.jpg',
        24 => 'img/room7.jpg',
        25 => 'img/room15.jpg'
    ];
    return isset($images[$room_id]) ? $images[$room_id] : 'img/Royal.jpg';
}

$room_description = trim((string)($room['description'] ?? ''));
if ($room_description === '') {
    $room_description = $default_room_descriptions[(int)$room['id']] ?? 'A comfortable room with modern amenities, thoughtful details, and a relaxing atmosphere for your stay.';
}
$room_image = !empty($room['image']) ? $room['image'] : getDetailRoomImage($room['id']);
$availability_stmt = $conn->prepare("SELECT EXISTS (SELECT 1 FROM bookings WHERE TRIM(bookings.room_type) = CAST(? AS CHAR) AND LOWER(bookings.status) IN ('pending', 'confirmed') AND bookings.check_out > CURDATE()) AS is_booked");
$availability_stmt->bind_param("i", $room_id);
$availability_stmt->execute();
$room_is_booked = (bool)$availability_stmt->get_result()->fetch_assoc()['is_booked'];
$availability_stmt->close();
?>

<!-- FontAwesome & Custom CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .room-details-container {
        width: min(100% - 64px, 1440px);
        margin: 24px auto 40px;
        padding: 0;
        color: #fff;
    }
    .detail-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
        gap: clamp(28px, 4vw, 56px);
        align-items: center;
    }
    .detail-img-box img {
        display: block;
        width: 100%;
        height: clamp(340px, calc(100vh - 320px), 460px);
        object-fit: cover;
        border-radius: 12px;
        border: 1px solid #d4af37;
    }
    .detail-content h1 {
        font-family: 'Cinzel', serif;
        color: #d4af37;
        font-size: clamp(2rem, 2.7vw, 2.6rem);
        margin: 0 0 8px;
    }
    .detail-price {
        font-size: 1.8rem;
        color: #d4af37;
        margin: 10px 0;
        font-weight: bold;
    }
    .detail-price span { font-size: 0.9rem; color: #aaa; }
    .specs-list {
        list-style: none;
        padding: 0;
        margin: 10px 0;
    }
    .specs-list li {
        padding: 9px 0;
        line-height: 1.25;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        display: flex;
        justify-content: space-between;
        color: #ccc;
    }
    .specs-list li span { color: #d4af37; font-weight: 600; }
    @media (max-width: 800px) {
        .room-details-container {
            width: min(100% - 40px, 640px);
            margin: 36px auto 56px;
        }
        .detail-grid {
            grid-template-columns: 1fr;
            gap: 30px;
        }
        .detail-img-box img { height: clamp(280px, 68vw, 400px); }
    }
    @media (max-width: 480px) {
        .room-details-container { width: calc(100% - 32px); }
        .detail-content h1 { font-size: 1.8rem; }
    }
    .btn-reserve {
        display: inline-block;
        background: linear-gradient(45defs, #d4af37, #f3e5ab);
        background: linear-gradient(45deg, #d4af37, #f3e5ab);
        color: #000;
        padding: 10px 24px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: bold;
        text-transform: uppercase;
        margin-top: 8px;
        transition: 0.3s;
    }
    .btn-reserve:hover {
        box-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
    }
    .btn-reserve:disabled {
        background: #333;
        color: #888;
        box-shadow: none;
        cursor: not-allowed;
        border: 0;
    }
</style>

<div class="room-details-container">
    <div class="detail-grid">
        <div class="detail-img-box">
            <img src="<?= htmlspecialchars($room_image, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?>" onerror="this.onerror=null;this.src='img/Royal.jpg';">
        </div>
        <div class="detail-content">
            <h1><?= htmlspecialchars($room['room_name']); ?></h1>
            <p style="color: #bbb; line-height: 1.6;"><?= htmlspecialchars($room_description, ENT_QUOTES, 'UTF-8'); ?></p>
            
            <div class="detail-price">
                ₹ <?= number_format($room['price']); ?> <span>/ night</span>
            </div>

            <ul class="specs-list">
                <li>Room Number: <span><?= htmlspecialchars($room['room_no']); ?></span></li>
                <li>Category: <span><?= htmlspecialchars($room['category']); ?></span></li>
                <li>AC Type: <span><?= htmlspecialchars($room['ac_type']); ?></span></li>
                <li>Room Size: <span><?= htmlspecialchars($room['room_size']); ?></span></li>
                <li>Bed Type: <span><?= htmlspecialchars($room['bed_size']); ?></span></li>
                <li>Max Guests: <span><?= htmlspecialchars($room['guests']); ?> Persons</span></li>
            </ul>

            <?php if ($room_is_booked): ?>
                <button type="button" class="btn-reserve" disabled>BOOKED</button>
            <?php else: ?>
                <a href="reserve.php?room_id=<?= $room['id']; ?>&room=<?= urlencode($room['room_name']); ?>" class="btn-reserve">Proceed to Book</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php 
$conn->close();
include "footer.php"; 
?>
