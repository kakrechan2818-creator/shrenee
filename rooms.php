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

// Active Filter Parameter
$type_filter = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'all';

// Updated Categories mapping matching the database 'category' column
$category_groups = [
    'all'          => [],
    'standard'     => ['Standard'],
    'deluxe'       => ['Deluxe'],
    'super_deluxe' => ['Super Deluxe'],
    'executive'    => ['Executive'],
    'presidential' => ['Presidential']
];

// Query Build based on selected category groups
$sql = "SELECT rooms.*,
               CASE WHEN EXISTS (
                   SELECT 1
                   FROM bookings
                   WHERE TRIM(bookings.room_type) = CAST(rooms.id AS CHAR)
                     AND LOWER(bookings.status) IN ('pending', 'confirmed')
                     AND bookings.check_out > CURDATE()
               ) THEN 1 ELSE 0 END AS is_booked
        FROM rooms
        WHERE 1=1";
if ($type_filter !== 'all' && isset($category_groups[$type_filter])) {
    $types = $category_groups[$type_filter];
    $types = array_map('strtolower', $types);
    $escaped_types = array_map(function($t) use ($conn) {
        return "'" . $conn->real_escape_string($t) . "'";
    }, $types);
    $sql .= " AND LOWER(TRIM(category)) IN (" . implode(',', $escaped_types) . ")";
}
$sql .= " ORDER BY id ASC";

$result = $conn->query($sql);

// Filter Buttons Configuration
$categories = [
    'all'          => 'All Rooms',
    'standard'     => 'Standard Rooms',
    'deluxe'       => 'Deluxe Rooms',
    'super_deluxe' => 'Super Deluxe Rooms',
    'executive'    => 'Executive Rooms',
    'presidential' => 'Presidential Suites'
];
?>

<!-- FontAwesome CDN for Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .rooms-hero {
        background: linear-gradient(rgba(11,11,11,0.7), rgba(11,11,11,0.95)), url('img/bgroom.jpg');
        background-size: cover;
        background-position: center;
        padding: 90px 5% 40px 5%;
        text-align: center;
        border-bottom: 1px solid var(--border-gold, #d4af37);
    }

    .rooms-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 2.8rem;
        color: var(--gold-primary, #d4af37);
        margin-bottom: 15px;
    }

    .filter-container {
        display: flex;
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 25px;
        max-width: 1200px;
        margin-left: auto;
        margin-right: auto;
    }

    .filter-btn {
        padding: 8px 18px;
        background: rgba(0,0,0,0.6);
        border: 1px solid var(--border-gold, #d4af37);
        color: #fff;
        text-decoration: none;
        border-radius: 20px;
        font-size: 0.82rem;
        transition: 0.3s ease;
    }

    .filter-btn.active, .filter-btn:hover {
        background: var(--gold-primary, #d4af37);
        color: #000;
        font-weight: 600;
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.4);
    }

    .rooms-container {
        padding: 60px 5%;
        max-width: 1300px;
        margin: 0 auto;
    }

    .rooms-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 35px;
    }

    .room-box-link {
        text-decoration: none;
        color: inherit;
        display: block;
    }

    .room-box {
        background: #121212;
        border: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 12px;
        overflow: hidden;
        transition: 0.4s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
    }

    .room-box-link:hover .room-box {
        transform: translateY(-8px);
        border-color: #d4af37;
        box-shadow: 0 12px 30px rgba(212, 175, 55, 0.25);
    }

    .room-img-wrapper {
        position: relative;
        height: 220px;
        overflow: hidden;
        background: #000;
    }

    .room-img-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .room-box-link:hover .room-img-wrapper img {
        transform: scale(1.08);
    }

    .room-badge {
        position: absolute;
        top: 15px;
        left: 15px;
        background: rgba(0, 0, 0, 0.85);
        border: 1px solid #d4af37;
        color: #d4af37;
        font-size: 0.7rem;
        padding: 4px 10px;
        border-radius: 20px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .ac-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: rgba(212, 175, 55, 0.9);
        color: #000;
        font-size: 0.68rem;
        padding: 3px 8px;
        border-radius: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }

    /* Status Badge CSS */
    .room-status-badge {
        position: absolute;
        bottom: 15px;
        right: 15px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        z-index: 2;
    }

    .badge-available {
        background-color: rgba(40, 167, 69, 0.9);
        color: #fff;
        border: 1px solid #28a745;
    }

    .badge-unavailable {
        background-color: rgba(220, 53, 69, 0.9);
        color: #fff;
        border: 1px solid #dc3545;
    }

    .room-details {
        padding: 22px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        justify-content: space-between;
    }

    .room-details h3 {
        font-family: 'Cinzel', serif;
        color: #fff;
        font-size: 1.3rem;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .room-details p {
        color: #bbb;
        font-size: 0.83rem;
        margin-bottom: 18px;
        line-height: 1.5;
    }

    .room-amenities {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 10px;
        padding-bottom: 18px;
        border-bottom: 1px solid rgba(255,255,255,0.08);
        margin-bottom: 18px;
    }

    .room-amenities span {
        color: #d4af37;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(212, 175, 55, 0.05);
        padding: 5px 10px;
        border-radius: 6px;
        border: 1px solid rgba(212, 175, 55, 0.25);
    }

    .room-amenities span i {
        color: #d4af37;
        font-size: 0.82rem;
    }

    .room-card-bottom {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: auto;
    }

    .room-price-tag {
        font-size: 1.25rem;
        color: #d4af37;
        font-weight: 700;
    }

    .room-price-tag span {
        font-size: 0.75rem;
        color: #aaa;
        font-weight: 400;
    }

    .btn-book-room {
        background: linear-gradient(45deg, #d4af37, #f3e5ab);
        color: #000;
        font-weight: 600;
        padding: 8px 16px;
        border-radius: 4px;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-decoration: none;
        transition: 0.3s;
        display: inline-block;
    }

    .btn-book-room:hover {
        box-shadow: 0 0 15px rgba(212, 175, 55, 0.6);
        color: #000;
    }
    .btn-book-room:disabled {
        background: #333;
        color: #888;
        box-shadow: none;
        cursor: not-allowed;
        border: 0;
    }
</style>

<section class="rooms-hero">
    <h1>Our Luxury Accommodations</h1>
    <p>Choose from our wide array of premium accommodations designed to suit your taste and need.</p>
    
    <div class="filter-container">
        <?php foreach ($categories as $key => $label): ?>
            <a href="rooms.php?type=<?= $key; ?>" class="filter-btn <?= ($type_filter == $key) ? 'active' : ''; ?>">
                <?= $label; ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<div class="rooms-container">
    <div class="rooms-list">

        <?php 
        // Application logic.
        function getRoomImage($room_id) {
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

        function getIconClass($amenity) {
            $a = strtolower(trim($amenity));
            if (strpos($a, 'wifi') !== false) return 'fa-solid fa-wifi';
            if (strpos($a, 'ac') !== false) return 'fa-regular fa-snowflake';
            if (strpos($a, 'tv') !== false) return 'fa-solid fa-tv';
            if (strpos($a, 'breakfast') !== false) return 'fa-solid fa-utensils';
            if (strpos($a, 'balcony') !== false) return 'fa-solid fa-mountain';
            return 'fa-solid fa-circle-check';
        }

        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()): 
                // Dynamic amenities based on database values
                $amenities_list = !empty(trim($row['amenities'] ?? ''))
                    ? array_filter(array_map('trim', explode(',', $row['amenities'])))
                    : ['Free WiFi', $row['ac_type'], 'TV', 'Breakfast'];
                $room_description = trim((string)($row['description'] ?? ''));
                if ($room_description === '') {
                    $room_description = $default_room_descriptions[(int)$row['id']] ?? 'A comfortable room with modern amenities, thoughtful details, and a relaxing atmosphere for your stay.';
                }
                $row_desc = htmlspecialchars($room_description, ENT_QUOTES, 'UTF-8');
                $room_summary = 'Room No: ' . htmlspecialchars($row['room_no'], ENT_QUOTES, 'UTF-8') . ' | Size: ' . htmlspecialchars($row['room_size'], ENT_QUOTES, 'UTF-8') . ' | Bed: ' . htmlspecialchars($row['bed_size'], ENT_QUOTES, 'UTF-8') . ' | Guests: ' . htmlspecialchars($row['guests'], ENT_QUOTES, 'UTF-8');
                
                // Get Image Path based on room ID
                $image_path = !empty($row['image']) ? $row['image'] : getRoomImage($row['id']);

                // Derive availability from active bookings rather than a stale room status value.
                $is_unavailable = (bool)$row['is_booked'];
                $badge_class = $is_unavailable ? 'badge-unavailable' : 'badge-available';
                $status_text = $is_unavailable ? 'Unavailable' : 'Available';
        ?>
            <div class="room-box">
                <div>
                    <a href="room_details.php?room_id=<?= $row['id']; ?>" class="room-box-link">
                        <div class="room-img-wrapper">
                            <img src="<?= htmlspecialchars($image_path, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($row['room_name'], ENT_QUOTES, 'UTF-8'); ?>" onerror="this.onerror=null;this.src='img/Royal.jpg';">
                            <span class="room-badge"><?= htmlspecialchars($row['category']); ?></span>
                            <span class="ac-badge"><?= htmlspecialchars($row['ac_type']); ?></span>
                            <span class="room-status-badge <?= $badge_class; ?>">
                                <?= $status_text; ?>
                            </span>
                        </div>
                    </a>
                    <div class="room-details" style="padding-bottom: 0;">
                        <a href="room_details.php?room_id=<?= $row['id']; ?>" class="room-box-link">
                            <h3><?= htmlspecialchars($row['room_name']); ?></h3>
                            <p><?= $row_desc; ?></p>
                            <p class="room-summary"><?= $room_summary; ?></p>
                        </a>
                        
                        <div class="room-amenities">
                            <?php foreach($amenities_list as $item): ?>
                                <span>
                                    <i class="<?= getIconClass($item); ?>"></i> 
                                    <?= htmlspecialchars($item); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="room-details" style="padding-top: 0;">
                    <div class="room-card-bottom">
                        <div class="room-price-tag">₹ <?= number_format($row['price']); ?> <span>/ night</span></div>
                        <?php if ($is_unavailable): ?>
                            <button type="button" class="btn-book-room" disabled>BOOKED</button>
                        <?php else: ?>
                            <a href="reserve.php?room_id=<?= $row['id']; ?>&room=<?= urlencode($row['room_name']); ?>" class="btn-book-room">Book Now</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php 
            endwhile; 
        } else {
        echo "<p style='color:#fff; text-align:center; width:100%; grid-column: 1/-1;'>No rooms are currently available in this category.</p>";
        }
        ?>

    </div>
</div>

<?php
$conn->close();
include "footer.php";
?>
