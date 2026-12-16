<?php

$host = "127.0.0.1";
$port = 3307;
$username = "root";
$password = "";
$database = "bakery_pos";

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database,
    $port
);

if ($conn->connect_error) {
    die("DATABASE CONNECTION FAILED: " . $conn->connect_error);
}

echo "DATABASE CONNECTION SUCCESSFUL!";

?>