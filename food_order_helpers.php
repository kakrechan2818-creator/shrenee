<?php
function ensureFoodOrderAccounting(mysqli $conn): bool
{
    $required_columns = [
        'paid_amount' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
        'previous_total_amount' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00'
    ];

    foreach ($required_columns as $column => $definition) {
        $column_result = $conn->query("SHOW COLUMNS FROM food_orders LIKE '{$column}'");
        if (!$column_result || $column_result->num_rows === 0) {
            if (!$conn->query("ALTER TABLE food_orders ADD COLUMN `{$column}` {$definition}")) {
                return false;
            }
        }
    }

    $conn->query("UPDATE food_orders
        SET paid_amount = CASE
            WHEN LOWER(REPLACE(payment_method, ' ', '')) IN ('payathotel', 'cash', 'atdelivery') THEN 0
            ELSE total_amount
        END
        WHERE paid_amount = 0 AND total_amount > 0
          AND LOWER(status) IN ('confirmed', 'paid', 'completed', 'delivered')");
    $conn->query("UPDATE food_orders SET previous_total_amount = total_amount WHERE previous_total_amount = 0");

    return true;
}
