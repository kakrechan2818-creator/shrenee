<?php
include "header.php";
require_once dirname(__DIR__) . "/room_descriptions.php";
require_once __DIR__ . "/room_image_helper.php";

$roomId = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $roomId);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    http_response_code(404);
}

$description = trim((string)($room['description'] ?? ''));
if ($room && $description === '') {
    $description = $default_room_descriptions[$roomId] ?? 'A comfortable room with modern amenities, thoughtful details, and a relaxing atmosphere for your stay.';
}
$image = $room ? '../' . admin_room_image_path($room) : '../img/room1.jpg';
$amenities = $room ? array_filter(array_map('trim', explode(',', (string)($room['amenities'] ?? '')))) : [];
?>
<style>
.view-room-wrap { max-width: 1100px; margin: 0 auto; padding: 30px; }
.view-room-card { display: grid; grid-template-columns: minmax(260px, .9fr) minmax(0, 1.1fr); gap: 26px; padding: 24px; border-radius: 10px; background: #fff; box-shadow: 0 3px 14px rgba(20,40,80,.08); }
.view-room-card img { display: block; width: 100%; max-height: 420px; object-fit: cover; border-radius: 8px; }
.view-room-info h1 { margin: 0 0 8px; color: #25324a; font-size: 1.6rem; }
.view-room-info .category { color: #3478f6; font-weight: 600; }
.view-room-price { margin: 14px 0; color: #2467d9; font-size: 1.25rem; font-weight: 700; }
.view-room-price small { color: #7b8798; font-size: .8rem; font-weight: 400; }
.view-room-specs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 18px 0; }
.view-room-specs div { padding: 10px 12px; border-radius: 6px; background: #f4f7fb; }
.view-room-specs span { display: block; margin-bottom: 4px; color: #7b8798; font-size: .78rem; }
.view-room-specs strong { color: #344054; }
.view-room-description { margin-top: 16px; color: #526078; line-height: 1.6; }
.view-room-amenities { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
.view-room-amenities span { padding: 6px 10px; border-radius: 16px; background: #ebf2ff; color: #2467d9; font-size: .82rem; }
.view-room-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
.view-room-actions a { padding: 9px 14px; border: 1px solid #3478f6; border-radius: 6px; color: #2467d9; background: #fff; text-decoration: none; font-weight: 600; }
.view-room-actions a:first-child { color: #fff; background: #3478f6; }
@media(max-width:760px) { .view-room-wrap { padding: 20px 14px; } .view-room-card { grid-template-columns: 1fr; padding: 16px; } }
@media(max-width:440px) { .view-room-specs { grid-template-columns: 1fr; } }
</style>
<div class="view-room-wrap">
    <?php if ($room): ?>
    <article class="view-room-card">
        <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?>" onerror="this.onerror=null;this.src='../img/room1.jpg';">
        <div class="view-room-info">
            <div class="category"><?= htmlspecialchars($room['category'], ENT_QUOTES, 'UTF-8'); ?> · Room #<?= (int)$room['id']; ?></div>
            <h1><?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <div class="view-room-price">₹<?= number_format((float)$room['price'], 2); ?> <small>per night</small></div>
            <div class="view-room-specs">
                <div><span>Room Number</span><strong><?= htmlspecialchars($room['room_no'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div><span>Status</span><strong><?= htmlspecialchars($room['status'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div><span>Floor</span><strong><?= (int)$room['floor']; ?></strong></div>
                <div><span>Maximum Guests</span><strong><?= (int)$room['guests']; ?></strong></div>
                <div><span>Bed Size</span><strong><?= htmlspecialchars($room['bed_size'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div><span>Room Size</span><strong><?= htmlspecialchars($room['room_size'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div><span>AC Type</span><strong><?= htmlspecialchars($room['ac_type'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            </div>
            <h2>Description</h2>
            <p class="view-room-description"><?= nl2br(htmlspecialchars($description, ENT_QUOTES, 'UTF-8')); ?></p>
            <h2 style="margin-top:16px;">Amenities</h2>
            <div class="view-room-amenities"><?php foreach ($amenities as $amenity): ?><span><?= htmlspecialchars($amenity, ENT_QUOTES, 'UTF-8'); ?></span><?php endforeach; ?><?php if (!$amenities): ?><span>No amenities listed</span><?php endif; ?></div>
            <div class="view-room-actions">
                <a href="edit_room.php?id=<?= (int)$room['id']; ?>">Edit Room</a>
                <a href="rooms.php">Back to Rooms</a>
            </div>
        </div>
    </article>
    <?php else: ?>
    <section class="view-room-card"><div><h1>Room not found</h1><p>The selected room could not be found.</p><a href="rooms.php">Back to Rooms</a></div></section>
    <?php endif; ?>
</div>
<?php include "footer.php"; ?>
