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
if (isset($_GET['msg'])) { $msg = (string)$_GET['msg']; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_booking'])) {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $msg = "Booking #{$booking_id} deleted successfully.";
    } else {
        $error = 'Could not delete the booking. Please try again.';
    }
    $stmt->close();
}
// Application logic.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = trim($_POST['status']);

    $allowed_statuses = ['Pending', 'Confirmed', 'Cancelled'];
    if (in_array($new_status, $allowed_statuses)) {
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $booking_id);
        
        if ($stmt->execute()) {
        $msg = "Booking #{$booking_id} status changed to '{$new_status}' successfully.";
        } else {
        $error = "Could not update the status. Please try again.";
        }
        $stmt->close();
    }
}

// Application logic.
$sql = "SELECT b.*, COALESCE(NULLIF(b.name, ''), u.name) AS guest_name, r.room_name FROM bookings b LEFT JOIN users u ON b.user_id = u.id LEFT JOIN rooms r ON b.room_type = r.id ORDER BY b.id DESC";

$bookings = $conn->query($sql);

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


    .booking-actions { position: relative; }
    .booking-actions summary { display: inline-block; cursor: pointer; list-style: none; padding: 6px 10px; border: 1px solid var(--border-gold); border-radius: 4px; color: var(--gold-light); white-space: nowrap; }
    .booking-actions summary::-webkit-details-marker { display: none; }
    .booking-actions-menu { position: absolute; z-index: 5; right: 0; top: calc(100% + 4px); min-width: 110px; padding: 4px; border: 1px solid var(--border-gold); border-radius: 5px; background: #171717; box-shadow: 0 8px 20px rgba(0,0,0,.45); }
    .booking-actions-menu a, .booking-actions-menu button { display: block; width: 100%; padding: 8px 10px; border: 0; background: transparent; color: #ddd; text-align: left; text-decoration: none; font: inherit; cursor: pointer; }
    .booking-actions-menu a:hover, .booking-actions-menu button:hover { background: rgba(212,175,55,.14); color: var(--gold-light); }
    .booking-buttons { display: flex; align-items: center; gap: 4px; white-space: nowrap; }
    .booking-buttons a, .booking-buttons button { display: inline-block; padding: 5px 8px; border: 0; border-radius: 4px; color: #fff; font-size: .75rem; text-decoration: none; cursor: pointer; }
    .booking-view { background: #3498db; }
    .booking-edit { background: #16b8c9; }
    .booking-delete { background: #e74c3c; }
    .booking-buttons form { margin: 0; }
    .alert-success {
        background: rgba(40, 167, 69, 0.2);
        border: 1px solid #28a745;
        color: #28a745;
        padding: 10px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .alert-error {
        background: rgba(220, 53, 69, 0.2);
        border: 1px solid #dc3545;
        color: #dc3545;
        padding: 10px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
</style>

<div class="page-container">
    <div class="page-header">
        <h1>Manage Bookings</h1></div>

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
                        <th>Room Name</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Guests</th>
                        <th>Total Amount</th>
                        <th>Current Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bookings && $bookings->num_rows > 0): ?>
                        <?php while ($row = $bookings->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= $row['id']; ?></td>
                                <td><?= htmlspecialchars($row['guest_name'] ?? 'Guest'); ?></td>
                                <td><?= htmlspecialchars($row['room_name'] ?? $row['room'] ?? 'N/A'); ?></td>
                                <td><?= date('d M Y', strtotime($row['check_in'])); ?></td>
                                <td><?= date('d M Y', strtotime($row['check_out'])); ?></td>
                                <td><?= htmlspecialchars($row['guests'] ?? 1); ?> Person</td>
                                <td style="color: var(--gold-primary); font-weight: 600;">₹<?= number_format($row['total_price'], 2); ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['status'] ?? 'Pending'); ?></strong>
                                </td>
                                                                <td>
    <div class="booking-buttons">
        <a class="booking-view" href="view_booking.php?id=<?= (int)$row['id']; ?>">View</a>
        <a class="booking-edit" href="edit_booking.php?id=<?= (int)$row['id']; ?>">Edit</a>
        <form action="bookings.php" method="POST" onsubmit="return confirm('Delete booking #<?= (int)$row['id']; ?>? This cannot be undone.');">
            <input type="hidden" name="booking_id" value="<?= (int)$row['id']; ?>">
            <button class="booking-delete" type="submit" name="delete_booking">Delete</button>
        </form>
    </div>
</td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: #777; padding: 20px;">No bookings found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
