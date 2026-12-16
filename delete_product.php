
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

include "config.php";

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header("Location: products.php?error=invalid_id");
    exit();
}

$id = (int) $_GET['id'];

// Check if product exists
$check = mysqli_prepare(
    $conn,
    "SELECT product_id FROM products WHERE product_id = ?"
);

mysqli_stmt_bind_param($check, "i", $id);
mysqli_stmt_execute($check);

$result = mysqli_stmt_get_result($check);

if (mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($check);
    header("Location: products.php?error=not_found");
    exit();
}

mysqli_stmt_close($check);

// Delete product
$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM products WHERE product_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: products.php?deleted=1");
    exit();
}

mysqli_stmt_close($stmt);

header("Location: products.php?error=delete_failed");
exit();
?>
