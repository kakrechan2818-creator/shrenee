<?php
include "header.php";
require_once dirname(__DIR__) . "/room_descriptions.php";
require_once __DIR__ . "/room_image_helper.php";

$roomId = (int)($_GET['id'] ?? $_POST['room_id'] ?? 0);
$categories = ["Standard", "Deluxe", "Super Deluxe", "Executive", "Presidential"];
$message = '';
$messageType = 'success';
if (empty($_SESSION['edit_room_csrf'])) {
    $_SESSION['edit_room_csrf'] = bin2hex(random_bytes(32));
}

$roomStmt = $conn->prepare("SELECT * FROM rooms WHERE id = ? LIMIT 1");
$roomStmt->bind_param("i", $roomId);
$roomStmt->execute();
$room = $roomStmt->get_result()->fetch_assoc();
$roomStmt->close();

if (!$room) {
    http_response_code(404);
    $message = 'Room not found.';
    $messageType = 'error';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $category = trim($_POST['category'] ?? '');
    $roomName = trim($_POST['room_name'] ?? '');
    $roomNo = trim($_POST['room_no'] ?? '');
    $floor = (int)($_POST['floor'] ?? -1);
    $guests = (int)($_POST['guests'] ?? 0);
    $bedSize = trim($_POST['bed_size'] ?? '');
    $roomSize = trim($_POST['room_size'] ?? '');
    $acType = trim($_POST['ac_type'] ?? '');
    $price = (float)($_POST['price'] ?? -1);
    $status = trim($_POST['status'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $amenities = trim($_POST['amenities'] ?? '');

    if (!hash_equals($_SESSION['edit_room_csrf'], $csrf)) {
        $message = 'Your session expired. Refresh the page and try again.';
        $messageType = 'error';
    } elseif (!in_array($category, $categories, true) || $roomName === '' || $roomNo === '' || $floor < 0 || $guests < 1 || $bedSize === '' || $roomSize === '' || $acType === '' || $price < 0 || $status === '' || $description === '' || $amenities === '') {
        $message = 'Please complete all room fields with valid values.';
        $messageType = 'error';
    } else {
        $imagePath = $room['image'] ?? '';
        $newImageFile = null;
        if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['room_image']['error'] !== UPLOAD_ERR_OK || $_FILES['room_image']['size'] > 5 * 1024 * 1024) {
                $message = 'Choose an image smaller than 5 MB.';
                $messageType = 'error';
            } else {
                $imageInfo = @getimagesize($_FILES['room_image']['tmp_name']);
                $allowedTypes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
                $imageType = $imageInfo[2] ?? 0;
                if (!$imageInfo || !isset($allowedTypes[$imageType])) {
                    $message = 'Upload a valid JPG, PNG, or WebP image.';
                    $messageType = 'error';
                } else {
                    $uploadDir = dirname(__DIR__) . '/uploads/rooms/';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        $message = 'Could not create the room image folder.';
                        $messageType = 'error';
                    } else {
                        $imageName = 'room_' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$imageType];
                        $newImageFile = $uploadDir . $imageName;
                        $imagePath = 'uploads/rooms/' . $imageName;
                        if (!move_uploaded_file($_FILES['room_image']['tmp_name'], $newImageFile)) {
                            $message = 'Could not save the room image.';
                            $messageType = 'error';
                            $newImageFile = null;
                        }
                    }
                }
            }
        }

        if ($messageType !== 'error') {
            $update = $conn->prepare("UPDATE rooms SET category=?, room_name=?, room_no=?, description=?, amenities=?, floor=?, guests=?, bed_size=?, room_size=?, ac_type=?, price=?, status=?, image=? WHERE id=?");
            $update->bind_param("sssssiisssdssi", $category, $roomName, $roomNo, $description, $amenities, $floor, $guests, $bedSize, $roomSize, $acType, $price, $status, $imagePath, $roomId);
            if ($update->execute()) {
                if ($newImageFile && !empty($room['image'])) {
                    $oldImage = dirname(__DIR__) . '/' . $room['image'];
                    if (is_file($oldImage)) {
                        @unlink($oldImage);
                    }
                }
                $message = 'Room details updated successfully.';
                $roomStmt = $conn->prepare("SELECT * FROM rooms WHERE id = ? LIMIT 1");
                $roomStmt->bind_param("i", $roomId);
                $roomStmt->execute();
                $room = $roomStmt->get_result()->fetch_assoc();
                $roomStmt->close();
            } else {
                if ($newImageFile && is_file($newImageFile)) {
                    @unlink($newImageFile);
                }
                $message = 'Could not update the room details.';
                $messageType = 'error';
            }
            $update->close();
        }
    }
}

$roomDescription = trim((string)($room['description'] ?? ''));
if ($roomDescription === '') {
    $roomDescription = $default_room_descriptions[$roomId] ?? 'A comfortable room with modern amenities, thoughtful details, and a relaxing atmosphere for your stay.';
}
$roomImage = '../' . admin_room_image_path($room);
?>
<style>
.edit-room-wrap { max-width: 1160px; margin: 0 auto; padding: 30px; }
.edit-room-card { padding: 24px; border-radius: 10px; background: #fff; box-shadow: 0 3px 14px rgba(20,40,80,.08); }
.edit-room-card h1 { margin-bottom: 20px; color: #3478f6; font-size: 1.45rem; }
.edit-room-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
.edit-room-grid label { display: block; min-width: 0; color: #526078; font-size: .88rem; }
.edit-room-grid input, .edit-room-grid select, .edit-room-grid textarea { display: block; width: 100%; margin-top: 6px; padding: 10px 11px; border: 1px solid #dbe2ed; border-radius: 6px; background: #fff; color: #344054; }
.edit-room-grid textarea { min-height: 108px; resize: vertical; }
.edit-room-image { display: flex; flex-direction: column; gap: 8px; }
.edit-room-image img { width: 120px; height: 84px; object-fit: cover; border-radius: 6px; }
.edit-room-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
.edit-room-actions a, .edit-room-actions button { display: inline-flex; align-items: center; justify-content: center; padding: 10px 15px; border: 1px solid #3478f6; border-radius: 6px; color: #2467d9; background: #fff; text-decoration: none; font-weight: 600; cursor: pointer; }
.edit-room-actions button { color: #fff; background: #3478f6; }
.edit-room-message { margin-bottom: 16px; padding: 12px; border-radius: 6px; background: #ebfaf4; color: #18835d; }
.edit-room-message.error { background: #fff0f0; color: #c34646; }
@media(max-width:850px) { .edit-room-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media(max-width:560px) { .edit-room-wrap { padding: 20px 14px; } .edit-room-card { padding: 16px; } .edit-room-grid { grid-template-columns: 1fr; } }
</style>
<div class="edit-room-wrap">
    <?php if ($room): ?>
    <section class="edit-room-card">
        <h1>Edit Room #<?= $roomId; ?></h1>
        <?php if ($message !== ''): ?><div class="edit-room-message <?= $messageType === 'error' ? 'error' : ''; ?>" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['edit_room_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="room_id" value="<?= $roomId; ?>">
            <div class="edit-room-grid">
                <label>Room Name<input name="room_name" required value="<?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?>"></label>
                <label>Room Image (optional, JPG/PNG/WebP)<span class="edit-room-image"><input type="file" name="room_image" accept="image/jpeg,image/png,image/webp"><img src="<?= htmlspecialchars($roomImage, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?>"></span></label>
                <label>Category<select name="category" required><?php foreach ($categories as $categoryOption): ?><option value="<?= htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8'); ?>" <?= $room['category'] === $categoryOption ? 'selected' : ''; ?>><?= htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select></label>
                <label>Room Number<input name="room_no" required value="<?= htmlspecialchars($room['room_no'], ENT_QUOTES, 'UTF-8'); ?>"></label>
                <label>Floor<input type="number" name="floor" min="0" required value="<?= (int)$room['floor']; ?>"></label>
                <label>Maximum Guests<input type="number" name="guests" min="1" required value="<?= (int)$room['guests']; ?>"></label>
                <label>Bed Size<input name="bed_size" required value="<?= htmlspecialchars($room['bed_size'], ENT_QUOTES, 'UTF-8'); ?>"></label>
                <label>Room Size<input name="room_size" required value="<?= htmlspecialchars($room['room_size'], ENT_QUOTES, 'UTF-8'); ?>"></label>
                <label>AC Type<input name="ac_type" required value="<?= htmlspecialchars($room['ac_type'], ENT_QUOTES, 'UTF-8'); ?>"></label>
                <label>Price Per Night (₹)<input type="number" step="0.01" min="0" name="price" required value="<?= htmlspecialchars((string)$room['price'], ENT_QUOTES, 'UTF-8'); ?>"></label>
                <label>Status<input name="status" required value="<?= htmlspecialchars($room['status'], ENT_QUOTES, 'UTF-8'); ?>"></label>
                <label>Room Description<textarea name="description" required><?= htmlspecialchars($roomDescription, ENT_QUOTES, 'UTF-8'); ?></textarea></label>
                <label>Amenities (comma separated)<input name="amenities" required value="<?= htmlspecialchars((string)($room['amenities'] ?: ('Free WiFi, ' . $room['ac_type'] . ', TV, Breakfast')), ENT_QUOTES, 'UTF-8'); ?>"></label>
            </div>
            <div class="edit-room-actions">
                <button type="submit">Save Changes</button>
                <a href="view_room.php?id=<?= $roomId; ?>">View Room</a>
                <a href="rooms.php">Back to Rooms</a>
            </div>
        </form>
    </section>
    <?php else: ?>
    <section class="edit-room-card"><h1>Room not found</h1><?php if ($message !== ''): ?><div class="edit-room-message error"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?><a href="rooms.php">Back to Rooms</a></section>
    <?php endif; ?>
</div>
<?php include "footer.php"; ?>
