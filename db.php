<?php
$conn = new mysqli("localhost", "root", "", "shrenee_db");

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Database Connection Failed"]));
}
?>
