
<?php

$host = "127.0.0.1";
$port = 3307;
$username = "root";
$password = "";
$database = "bakery_pos";

// Enable MySQLi error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $conn = new mysqli(
        $host,
        $username,
        $password,
        $database,
        $port
    );

    // Set database character encoding
    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {

    error_log("Database Connection Error: " . $e->getMessage());

    die("Unable to connect to the Bakery POS database. Please check your database server.");

}

?>
