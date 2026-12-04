<?php
include "header.php";

/* ===================================================
1. Database connection
   =================================================== */
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; // Application logic.

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Application logic.
$check_in   = $_GET['check_in'] ?? date('Y-m-d');
$check_out  = $_GET['check_out'] ?? date('Y-m-d', strtotime('+1 day'));
$room_type  = $_GET['room_type'] ?? ($_GET['type'] ?? 'all');

// Application logic.
$in_date  = new DateTime($check_in);
$out_date = new DateTime($check_out);
$interval = $in_date->diff($out_date);
$total_nights = ($interval->days > 0) ? $interval->days : 1;

/* ===================================================
2. Five main categories and their room groups (matching rooms.php)
   =================================================== */
$category_groups = [
    'all'       => [],
    'standard'  => ['Standard'],
    'deluxe'    => ['Deluxe'],
    'super_deluxe' => ['Super Deluxe'],
    'executive' => ['Executive'],
    'presidential' => ['Presidential']
];

/* ===================================================
3. SQL query to check booked rooms
   =================================================== */
$booked_rooms = [];
$check_sql = "SELECT DISTINCT room_type FROM bookings 
              WHERE status != 'cancelled' 
              AND (check_in < ? AND check_out > ?)";

$stmt_check = $conn->prepare($check_sql);
if ($stmt_check) {
    $stmt_check->bind_param("ss", $check_out, $check_in);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();
    
    while ($row = $res_check->fetch_assoc()) {
        $booked_rooms[] = strtolower(trim($row['room_type']));
    }
    $stmt_check->close();
}

/* ===================================================
4. Query to retrieve rooms from the database (with filters)
   =================================================== */
$sql = "SELECT * FROM rooms WHERE 1=1";
if ($room_type !== 'all' && isset($category_groups[$room_type])) {
    $types = $category_groups[$room_type];
    $types = array_map('strtolower', $types);
    $escaped_types = array_map(function($t) use ($conn) {
        return "'" . $conn->real_escape_string($t) . "'";
    }, $types);
    $sql .= " AND LOWER(TRIM(category)) IN (" . implode(',', $escaped_types) . ")";
}
$sql .= " ORDER BY id ASC";

$result = $conn->query($sql);
?>

<!-- FontAwesome CDN for Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .check-hero {
        padding: 50px 5% 30px;
        text-align: center;
        background: var(--bg-dark-card, #111);
        border-bottom: 1px solid var(--border-gold, #d4af37);
    }

    .check-hero h1 {
        font-family: 'Cinzel', serif;
        color: var(--gold-primary, #d4af37);
        font-size: 2.5rem;
        margin-bottom: 10px;
    }

    .search-filter-box {
        max-width: 950px;
        margin: 20px auto 0;
        background: rgba(0,0,0,0.7);
        border: 1px solid var(--border-gold, #d4af37);
        border-radius: 8px;
        padding: 20px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        text-align: left;
    }

    .filter-group label {
        font-size: 0.8rem;
        color: var(--gold-light, #f3e5ab);
        margin-bottom: 5px;
        text-transform: uppercase;
    }

    .filter-group input, .filter-group select {
        background: #000;
        border: 1px solid var(--border-gold, #d4af37);
        color: #fff;
        padding: 10px;
        border-radius: 4px;
        outline: none;
    }

    /* Date picker calendar icon white color */
    .filter-group input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1);
        cursor: pointer;
    }

    .btn-update {
        background: var(--gold-gradient, linear-gradient(45deg, #d4af37, #f3e5ab));
        color: #000;
        font-weight: 700;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        padding: 10px;
        text-transform: uppercase;
        align-self: flex-end;
    }

    .rooms-container {
        padding: 60px 5%;
        max-width: 1300px;
        margin: 0 auto;
    }

    .rooms-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 35px;
    }

    .check-card {
        background: #121212;
        border: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 12px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: 0.4s ease;
        height: 100%;
    }

    .check-card:hover {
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

    .room-box-link:hover .room-img-wrapper img { transform: scale(1.08); }

    .check-card:hover .room-img-wrapper img {
        transform: scale(1.08);
    }

    .status-badge {
        position: absolute;
        bottom: 15px;
        right: 15px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        z-index: 2;
    }

    .badge-available { background: #28a745; color: #fff; }
    .badge-booked { background: #dc3545; color: #fff; }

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
    }

    .ac-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: rgba(212, 175, 55, 0.9);
        color: #000;
        font-size: .68rem;
        padding: 3px 8px;
        border-radius: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .check-card-body {
        padding: 22px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        justify-content: space-between;
    }

    .room-description {
        color: #bbb;
        font-size: .83rem;
        margin-bottom: 18px;
        line-height: 1.5;
    }

    .check-card-title {
        font-family: 'Cinzel', serif;
        color: #fff;
        font-size: 1.3rem;
        margin-bottom: 8px;
        text-transform: uppercase;
    }

    .price-details {
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(212, 175, 55, 0.2);
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 15px;
    }

    .price-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
        color: #ccc;
        margin-bottom: 5px;
    }

    .price-total {
        display: flex;
        justify-content: space-between;
        font-size: 1.1rem;
        font-weight: bold;
        color: var(--gold-primary, #d4af37);
        border-top: 1px dashed rgba(212, 175, 55, 0.3);
        padding-top: 5px;
        margin-top: 5px;
    }

    .room-amenities {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 10px;
        padding-bottom: 18px;
        border-bottom: 1px solid rgba(255,255,255,.08);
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

    .btn-book {
        display: block;
        text-align: center;
        background: var(--gold-gradient, linear-gradient(45deg, #d4af37, #f3e5ab));
        color: #000;
        font-weight: 700;
        padding: 10px;
        border-radius: 6px;
        text-decoration: none;
        text-transform: uppercase;
        font-size: 0.85rem;
        margin-top: auto;
        transition: 0.3s;
    }

    .btn-book:hover {
        box-shadow: 0 0 15px rgba(212, 175, 55, 0.6);
    }

    .btn-disabled {
        background: #333;
        color: #777;
        cursor: not-allowed;
        text-align: center;
        padding: 10px;
        border-radius: 6px;
        margin-top: auto;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.85rem;
    }
</style>

<section class="check-hero">
    <h1>Available Luxury Suites</h1>
    <p>Showing availability for <?= htmlspecialchars($total_nights) ?> Night(s) (<?= date('d M Y', strtotime($check_in)) ?> to <?= date('d M Y', strtotime($check_out)) ?>)</p>

    <!-- Filter Form -->
    <form action="check.php" method="GET" class="search-filter-box">
        <div class="filter-group">
            <label>Check-In</label>
            <input type="date" name="check_in" value="<?= htmlspecialchars($check_in) ?>" required>
        </div>
        <div class="filter-group">
            <label>Check-Out</label>
            <input type="date" name="check_out" value="<?= htmlspecialchars($check_out) ?>" required>
        </div>
        <div class="filter-group">
            <label>Category</label>
            <select name="room_type">
                <option value="all" <?= ($room_type == 'all') ? 'selected' : '' ?>>All Rooms</option>
                <option value="standard" <?= ($room_type == 'standard') ? 'selected' : '' ?>>Standard</option>
                <option value="deluxe" <?= ($room_type == 'deluxe') ? 'selected' : '' ?>>Deluxe</option>
                <option value="super_deluxe" <?= ($room_type == 'super_deluxe') ? 'selected' : '' ?>>Super Deluxe</option>
                <option value="executive" <?= ($room_type == 'executive') ? 'selected' : '' ?>>Executive</option>
                <option value="presidential" <?= ($room_type == 'presidential') ? 'selected' : '' ?>>Presidential</option>
            </select>
        </div>
        <button type="submit" class="btn-update"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    </form>
</section>

<section class="rooms-container">
    <div class="rooms-grid">
        <?php 
        // Application logic.
        function getRoomImage($room_id) {
            $images = [
                1 => 'img/room1.jpg', 2 => 'img/room2.jpg', 3 => 'img/room3.jpg',
                4 => 'img/room4.jpg', 5 => 'img/room5.jpg', 6 => 'img/room6.jpg',
                7 => 'img/room7.jpg', 8 => 'img/room8.jpg', 9 => 'img/room9.jpg',
                10 => 'img/room10.jpg', 11 => 'img/room11.jpg', 12 => 'img/room12.jpg',
                13 => 'img/delux.jpg', 14 => 'img/room13.jpg', 15 => 'img/Executive.jpg',
                16 => 'img/Presidential.jpg', 17 => 'img/room15.jpg', 18 => 'img/room12.jpg',
                19 => 'img/room13.jpg', 20 => 'img/room3.jpg', 21 => 'img/room4.jpg',
                22 => 'img/room5.jpg', 23 => 'img/room6.jpg', 24 => 'img/room7.jpg',
                25 => 'img/room15.jpg'
            ];

            return $images[(int)$room_id] ?? 'img/delux.jpg';
        }

        function getIconClass($amenity) {
            $a = strtolower(trim($amenity));
            if (strpos($a, 'wifi') !== false) return 'fa-solid fa-wifi';
            if (strpos($a, 'ac') !== false) return 'fa-regular fa-snowflake';
            if (strpos($a, 'tv') !== false) return 'fa-solid fa-tv';
            if (strpos($a, 'breakfast') !== false) return 'fa-solid fa-utensils';
            if (strpos($a, 'balcony') !== false) return 'fa-solid fa-mountain';
            if (strpos($a, 'bar') !== false) return 'fa-solid fa-wine-glass';
            return 'fa-solid fa-circle-check';
        }

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()): 
                // Application logic.
                // Application logic.
                $room_identifier = (string)($row['id'] ?? '');
                $is_booked = in_array($room_identifier, $booked_rooms);
                
                $price_per_night = $row['price'] ?? 3500;
                $total_price = $price_per_night * $total_nights;
                
                // Application logic.
                $amenities_list = !empty(trim($row['amenities'] ?? ''))
                    ? explode(',', $row['amenities'])
                    : ['Free WiFi', $row['ac_type'] ?? 'AC', 'TV', 'Breakfast'];
                $room_name = $row['room_name'] ?? $row['title'] ?? 'Guest Room';
                $room_category = $row['category'] ?? $row['room_type'] ?? 'Room';
                $room_description = 'Room No: ' . ($row['room_no'] ?? 'N/A')
                    . ' | Size: ' . ($row['room_size'] ?? 'N/A')
                    . ' | Bed: ' . ($row['bed_size'] ?? 'N/A')
                    . ' | Guests: ' . ($row['guests'] ?? 'N/A');
        ?>
            <div class="check-card">
                <div class="room-img-wrapper">
                    <img src="<?= htmlspecialchars(!empty($row['image']) ? $row['image'] : getRoomImage($row['id'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($room_name, ENT_QUOTES, 'UTF-8'); ?>" onerror="this.onerror=null;this.src='img/delux.jpg';">
                    <span class="room-badge"><?= htmlspecialchars($room_category, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="ac-badge"><?= htmlspecialchars($row['ac_type'] ?? 'AC', ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php if (!$is_booked): ?>
                        <span class="status-badge badge-available">Available</span>
                    <?php else: ?>
                        <span class="status-badge badge-booked">Unavailable</span>
                    <?php endif; ?>
                </div>

                <div class="check-card-body">
                    <div>
                        <h3 class="check-card-title"><?= htmlspecialchars($room_name, ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="room-description"><?= htmlspecialchars($room_description, ENT_QUOTES, 'UTF-8'); ?></p>
                        
                        <div class="room-amenities">
                            <?php foreach ($amenities_list as $item): ?>
                                <?php if (!empty(trim($item))): ?>
                                    <span><i class="<?= getIconClass($item); ?>"></i> <?= htmlspecialchars(trim($item)); ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <div class="price-details">
                            <div class="price-row">
                                <span>Rate / Night:</span>
                                <span>₹ <?= number_format($price_per_night) ?></span>
                            </div>
                            <div class="price-row">
                                <span>Total Stay:</span>
                                <span><?= $total_nights ?> Night(s)</span>
                            </div>
                            <div class="price-total">
                                <span>Total Payable:</span>
                                <span>₹ <?= number_format($total_price) ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if (!$is_booked): ?>
                        <a href="reserve.php?room=<?= (int)$row['id'] ?>&check_in=<?= urlencode($check_in) ?>&check_out=<?= urlencode($check_out) ?>" class="btn-book">
                            Proceed to Reserve
                        </a>
                    <?php else: ?>
                        <div class="btn-disabled">Currently Unavailable</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php 
            endwhile; 
        } else {
    echo "<div style='grid-column: 1/-1; text-align: center; color: #fff; padding: 40px;'><h3>No rooms are available in this category. Please choose another category.</h3></div>";
        }
        ?>
    </div>
</section>

<?php 
$conn->close();
include "footer.php"; 
?>
