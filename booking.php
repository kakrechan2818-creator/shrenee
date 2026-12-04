<?php
session_start();
include "header.php";
require_once "config.php";

$user_id = $_SESSION['user_id'] ?? 0;
?>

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
    .booking-hero {
        background: linear-gradient(rgba(11,11,11,0.8), rgba(11,11,11,0.9)), url('https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1500&q=80');
        background-size: cover;
        background-position: center;
        padding: 70px 5% 40px 5%;
        text-align: center;
        border-bottom: 1px solid var(--border-gold, #d4af37);
    }

    .booking-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 2.8rem;
        color: var(--gold-primary, #d4af37);
        margin-bottom: 10px;
    }

    .booking-container {
        max-width: 1100px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .booking-card {
        background: var(--bg-dark-card, #121212);
        border: 1px solid var(--border-gold, #d4af37);
        border-radius: 12px;
        padding: 30px;
        color: #fff;
        margin-bottom: 40px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.5);
    }

    .booking-card h2 {
        font-family: 'Cinzel', serif;
        color: var(--gold-primary, #d4af37);
        margin-bottom: 20px;
        border-bottom: 1px solid rgba(212, 175, 55, 0.3);
        padding-bottom: 10px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        color: var(--gold-light, #f3e5ab);
        font-size: 0.9rem;
        margin-bottom: 8px;
    }

    .form-group input, .form-group select, .form-group textarea {
        padding: 12px;
        background: #000;
        border: 1px solid var(--border-gold, #d4af37);
        color: #fff;
        border-radius: 6px;
        font-size: 0.95rem;
    }

    .full-width {
        grid-column: 1 / -1;
    }

    .btn-submit-booking {
        margin-top: 25px;
        background: var(--gold-gradient, linear-gradient(45deg, #d4af37, #f3e5ab));
        color: #000;
        padding: 14px 30px;
        border: none;
        border-radius: 6px;
        font-weight: 700;
        font-size: 1rem;
        cursor: pointer;
        width: 100%;
        text-transform: uppercase;
        transition: 0.3s;
    }

    .btn-submit-booking:hover {
        box-shadow: 0 4px 15px rgba(212, 175, 55, 0.4);
    }

    .booking-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    .booking-table th, .booking-table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .booking-table th {
        background: #1a1a1a;
        color: var(--gold-primary, #d4af37);
    }

    .status-badge {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: bold;
    }

    .status-confirmed { background: #155724; color: #d4edda; }
    .status-pending { background: #856404; color: #fff3cd; }
    .status-cancelled { background: #721c24; color: #f8d7da; }
</style>

<section class="booking-hero">
    <h1>Room Reservation</h1>
    <p>Book your luxury stay at ShreNee Hotel & Resort & Resort</p>
</section>

<div class="booking-container">

    <!-- Room Booking Form -->
    <div class="booking-card">
        <h2><i class="fa-solid fa-bed"></i> Book Your Suite</h2>
        <form action="booking_process.php" method="POST">
            <div class="form-grid">

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" placeholder="Enter your full name" required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter email address" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" placeholder="Enter phone number" required>
                </div>

                <div class="form-group">
                    <label>Select Room Category</label>
                    <select name="room" required>
                        <option value="">-- Choose Room --</option>
                        <option value="Deluxe Room">Deluxe Room (₹ 2,500/night)</option>
                        <option value="Super Deluxe Room">Super Deluxe Room (₹ 3,800/night)</option>
                        <option value="Executive Suite">Executive Suite (₹ 5,500/night)</option>
                        <option value="Presidential Suite">Presidential Suite (₹ 9,000/night)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Check-In Date</label>
                    <input type="date" name="check_in" min="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Check-Out Date</label>
                    <input type="date" name="check_out" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                </div>

                <div class="form-group">
                    <label>Adults</label>
                    <input type="number" name="adults" min="1" max="10" value="1" required>
                </div>

                <div class="form-group">
                    <label>Children</label>
                    <input type="number" name="children" min="0" max="10" value="0">
                </div>

                <div class="form-group">
                    <label>Promo Code (Optional)</label>
                    <input type="text" name="promo_code" placeholder="e.g. ROYAL10">
                </div>

                <div class="form-group full-width">
                    <label>Special Requests (Optional)</label>
                    <textarea name="special_request" rows="3" placeholder="e.g. Late check-in, Airport pickup"></textarea>
                </div>

            </div>

            <button type="submit" class="btn-submit-booking"><i class="fa-solid fa-calendar-check"></i> Book Now</button>
        </form>
    </div>

    <!-- Booking History -->
    <?php if ($user_id > 0): ?>
    <div class="booking-card">
        <h2><i class="fa-solid fa-clock-rotate-left"></i> Your Booking History</h2>
        
        <?php
        $sql = "SELECT * FROM bookings WHERE user_id = ? ORDER BY id DESC";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0):
        ?>
                <div style="overflow-x: auto;">
                    <table class="booking-table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Room</th>
                                <th>Check-In</th>
                                <th>Check-Out</th>
                                <th>Guests</th>
                                <th>Total Price</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td>#<?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['room']); ?></td>
                                    <td><?php echo htmlspecialchars($row['check_in']); ?></td>
                                    <td><?php echo htmlspecialchars($row['check_out']); ?></td>
                                    <td><?php echo $row['adults'] . " Adults, " . $row['children'] . " Kids"; ?></td>
                                    <td>₹ <?php echo number_format($row['total_price'], 2); ?></td>
                                    <td>
                                        <?php 
                                            $status = strtolower($row['status'] ?? 'pending');
                                            $badge_class = 'status-pending';
                                            if ($status == 'confirmed') $badge_class = 'status-confirmed';
                                            if ($status == 'cancelled') $badge_class = 'status-cancelled';
                                        ?>
                                        <span class="status-badge <?php echo $badge_class; ?>">
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
        <?php 
            else:
    echo "<p style='color: #aaa;'>You have not booked a room yet.</p>";
            endif;
            mysqli_stmt_close($stmt);
        }
        ?>
    </div>
    <?php endif; ?>

</div>

<?php include "footer.php"; ?>
