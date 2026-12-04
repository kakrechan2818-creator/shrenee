<?php
function ensureBookingPaymentAccounting(mysqli $conn): bool
{
    $column = $conn->query("SHOW COLUMNS FROM bookings LIKE 'paid_amount'");
    if (!$column) {
        return false;
    }

    if ($column->num_rows === 0 && !$conn->query("ALTER TABLE bookings ADD COLUMN paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_price")) {
        $column = $conn->query("SHOW COLUMNS FROM bookings LIKE 'paid_amount'");
        if (!$column || $column->num_rows === 0) {
            return false;
        }
    }

    if (!$conn->query("UPDATE bookings SET paid_amount = total_price WHERE LOWER(status) IN ('confirmed', 'paid') AND paid_amount = 0 AND total_price > 0")) {
        return false;
    }

    // Keep the reservation status consistent when its full amount is already recorded as paid.
    return (bool)$conn->query("UPDATE bookings SET status = 'confirmed' WHERE LOWER(status) = 'pending' AND total_price > 0 AND paid_amount >= total_price");
}

function getBookingPaidAmount(array $booking): float
{
    if (array_key_exists('paid_amount', $booking)) {
        return max(0, (float)$booking['paid_amount']);
    }

    $status = strtolower((string)($booking['status'] ?? ''));
    return in_array($status, ['confirmed', 'paid'], true)
        ? max(0, (float)($booking['total_price'] ?? 0))
        : 0;
}