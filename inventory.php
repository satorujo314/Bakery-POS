
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

include "config.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_movement'])) {

    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $movementType = $_POST['movement_type'] ?? '';
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $reason = trim($_POST['reason'] ?? '');

    $allowedTypes = ['Stock In', 'Stock Out'];

    if (!$productId || !in_array($movementType, $allowedTypes, true) || !$quantity || $quantity <= 0) {
        $message = "Please enter valid product and quantity details.";
        $messageType = "error";
    } elseif (strlen($reason) > 255) {
        $message = "Reason must not exceed 255 characters.";
        $messageType = "error";
    } else {

        mysqli_begin_transaction($conn);

        try {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT stock FROM products WHERE product_id = ? FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, "i", $productId);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $product = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$product) {
                throw new Exception("Product not found.");
            }

            $previousStock = (int)$product['stock'];

            if ($movementType === 'Stock In') {
                $newStock = $previousStock + $quantity;
            } else {
                if ($quantity > $previousStock) {
                    throw new Exception(
                        "Insufficient stock. Available stock: " . $previousStock
                    );
                }

                $newStock = $previousStock - $quantity;
            }

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE products SET stock = ? WHERE product_id = ?"
            );

            mysqli_stmt_bind_param($stmt, "ii", $newStock, $productId);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Unable to update product stock.");
            }

            mysqli_stmt_close($stmt);

            $createdBy = $_SESSION['username'] ?? 'Admin';

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO stock_movements
                (product_id, movement_type, quantity, previous_stock, new_stock, reason, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "isiiiss",
                $productId,
                $movementType,
                $quantity,
                $previousStock,
                $newStock,
                $reason,
                $createdBy
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Unable to save stock movement.");
            }

            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            header("Location: inventory.php?success=" . urlencode($movementType));
            exit();

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}

if (isset($_GET['success'])) {
    $successType = $_GET['success'];

    if (in_array($successType, ['Stock In', 'Stock Out'], true)) {
        $message = $successType . " recorded successfully!";
        $messageType = "success";
    }
}

$totalProducts = 0;
$totalStock = 0;
$lowStock = 0;
$outOfStock = 0;

$summaryQuery = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(stock), 0) AS total_stock,
        COALESCE(SUM(CASE WHEN stock > 0 AND stock <= 5 THEN 1 ELSE 0 END), 0) AS low_stock,
        COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock
     FROM products"
);

if ($summaryQuery) {
    $summary = mysqli_fetch_assoc($summaryQuery);

    $totalProducts = (int)$summary['total_products'];
    $totalStock = (int)$summary['total_stock'];
    $lowStock = (int)$summary['low_stock'];
    $outOfStock = (int)$summary['out_of_stock'];
}

$products = mysqli_query(
    $conn,
    "SELECT product_id, product_name, price, stock, category
     FROM products
     ORDER BY product_name ASC"
);

$history = mysqli_query(
    $conn,
    "SELECT
        sm.*,
        COALESCE(p.product_name, 'Deleted Product') AS product_name
     FROM stock_movements sm
     LEFT JOIN products p ON sm.product_id = p.product_id
     ORDER BY sm.created_at DESC, sm.movement_id DESC
     LIMIT 100"
);

function inventoryStatus($stock) {
    if ($stock == 0) {
        return '<span class="status out">Out of Stock</span>';
    }

    if ($stock <= 5) {
        return '<span class="status low">Low Stock</span>';
    }

    return '<span class="status available">Available</span>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Inventory Management | Bakery POS</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #faf6f0;
    color: #463126;
}

/* SIDEBAR */

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 245px;
    height: 100vh;
    padding: 28px 18px;
    background: #503629;
    color: #fff8ef;
    overflow-y: auto;
}

.brand {
    margin-bottom: 38px;
}

.brand h2 {
    margin: 0;
    font-size: 23px;
    font-weight: bold;
    letter-spacing: 1px;
}

.brand h3 {
    margin: 4px 0 0;
    font-size: 15px;
    letter-spacing: 2px;
    color: #f0c99e;
}

.brand p {
    margin-top: 9px;
    font-size: 12px;
    color: #e0cbbb;
}

.menu-title {
    margin: 25px 0 12px;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1.5px;
    color: #d6b8a2;
}

.sidebar a {
    display: block;
    padding: 13px 12px;
    margin: 7px 0;
    border-radius: 8px;
    color: #fff8ef;
    text-decoration: none;
    font-size: 14px;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #80543f;
}

/* MAIN CONTENT */

.main {
    margin-left: 245px;
    padding: 32px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h1 {
    margin: 0;
    font-size: 28px;
}

.topbar p {
    margin: 7px 0 0;
    color: #8a7567;
    font-size: 14px;
}

.profile {
    padding: 11px 17px;
    border: 1px solid #eadbce;
    border-radius: 12px;
    background: white;
}

.profile strong {
    font-size: 14px;
}

.profile span {
    font-size: 12px;
    color: #8a7567;
}

/* SUMMARY CARDS */

.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.card {
    padding: 23px;
    background: white;
    border: 1px solid #eee2d7;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(80, 54, 41, .05);
    transition: .2s;
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 18px rgba(80, 54, 41, .09);
}

.card-label {
    font-size: 13px;
    color: #8a7567;
}

.card h2 {
    margin: 12px 0 0;
    font-size: 29px;
    color: #503629;
}

.card-icon {
    font-size: 25px;
    margin-bottom: 12px;
}

/* SECTIONS */

.section {
    padding: 25px;
    margin-bottom: 25px;
    background: white;
    border: 1px solid #eee2d7;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(80, 54, 41, .04);
}

.section-title {
    margin: 0 0 20px;
    font-size: 19px;
    color: #503629;
}

/* FORM */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: bold;
    color: #674a39;
}

input,
select,
textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #e4d5c8;
    border-radius: 8px;
    background: #fffdfa;
    color: #463126;
    font-family: inherit;
    font-size: 14px;
    outline: none;
}

input:focus,
select:focus,
textarea:focus {
    border-color: #80543f;
    box-shadow: 0 0 0 3px rgba(128, 84, 63, .10);
}

textarea {
    min-height: 85px;
    resize: vertical;
}

.full {
    grid-column: 1 / -1;
}

button {
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    background: #503629;
    color: white;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

button:hover {
    background: #80543f;
}

/* TABLES */

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    white-space: nowrap;
}

th,
td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #eee2d7;
    font-size: 13px;
}

th {
    background: #f8f0e8;
    color: #674a39;
    font-weight: bold;
}

tbody tr:hover {
    background: #fffaf5;
}

/* STOCK STATUS */

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.available {
    background: #e5f3e8;
    color: #28643a;
}

.low {
    background: #fff0d8;
    color: #986000;
}

.out {
    background: #fde5e2;
    color: #a52b22;
}

.stock-in {
    color: #23733b;
    font-weight: bold;
}

.stock-out {
    color: #b33b2d;
    font-weight: bold;
}

/* MESSAGES */

.message {
    padding: 14px 17px;
    margin-bottom: 22px;
    border-radius: 9px;
    font-size: 14px;
}

.message.success {
    background: #e5f3e8;
    color: #28643a;
}

.message.error {
    background: #fde5e2;
    color: #a52b22;
}

.empty {
    padding: 25px;
    text-align: center;
    color: #8a7567;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .cards,
    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }

    .section {
        padding: 18px;
    }

    .topbar h1 {
        font-size: 23px;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="brand">
        <h2>🥐 BAKERY</h2>
        <h3>POINT OF SALE</h3>
        <p>Sales & Inventory Management</p>
    </div>

    <div class="menu-title">MAIN MENU</div>

    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="products.php">🍞 Products</a>
    <a href="inventory.php" class="active">📦 Inventory</a>
    <a href="sales.php">🛒 Sales / POS</a>
    <a href="sales_history.php">📋 Sales History</a>
    <a href="sales_report.php">📊 Sales Report</a>

    <div class="menu-title">ACCOUNT</div>

    <a href="logout.php">🚪 Logout</a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>
            <h1>Inventory Management</h1>
            <p>Monitor product stocks and record inventory movements.</p>
        </div>

        <div class="profile">
            <strong>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong><br>
            <span>Bakery POS Administrator</span>
        </div>

    </div>

    <!-- MESSAGE -->

    <?php if ($message): ?>

        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <!-- SUMMARY CARDS -->

    <div class="cards">

        <div class="card">
            <div class="card-icon">🍞</div>
            <div class="card-label">Total Products</div>
            <h2><?= number_format($totalProducts) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">📦</div>
            <div class="card-label">Total Stock Units</div>
            <h2><?= number_format($totalStock) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">⚠️</div>
            <div class="card-label">Low Stock Products</div>
            <h2><?= number_format($lowStock) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">🚫</div>
            <div class="card-label">Out of Stock</div>
            <h2><?= number_format($outOfStock) ?></h2>
        </div>

    </div>

    <!-- RECORD STOCK MOVEMENT -->

    <section class="section">

        <h2 class="section-title">➕ Record Stock Movement</h2>

        <form method="POST" onsubmit="return confirm('Are you sure you want to save this stock movement?');">

            <div class="form-grid">

                <div class="form-group">

                    <label>Select Product</label>

                    <select name="product_id" required>

                        <option value="">Choose a product</option>

                        <?php if ($products): ?>

                            <?php while ($product = mysqli_fetch_assoc($products)): ?>

                                <option value="<?= (int)$product['product_id'] ?>">

                                    <?= htmlspecialchars($product['product_name']) ?>
                                    (Stock: <?= (int)$product['stock'] ?>)

                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label>Movement Type</label>

                    <select name="movement_type" required>

                        <option value="">Select movement</option>
                        <option value="Stock In">Stock In - Add Quantity</option>
                        <option value="Stock Out">Stock Out - Remove Quantity</option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Quantity</label>

                    <input
                        type="number"
                        name="quantity"
                        min="1"
                        step="1"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Reason</label>

                    <input
                        type="text"
                        name="reason"
                        maxlength="255"
                        placeholder="e.g. New delivery, damaged, expired"
                    >

                </div>

                <div class="full">

                    <button type="submit" name="save_movement">
                        Save Stock Movement
                    </button>

                </div>

            </div>

        </form>

    </section>

    <!-- CURRENT PRODUCT STOCKS -->

    <section class="section">

        <h2 class="section-title">📦 Current Product Stocks</h2>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Available Stock</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                <?php

                $stockProducts = mysqli_query(
                    $conn,
                    "SELECT product_id, product_name, category, price, stock
                     FROM products
                     ORDER BY product_name ASC"
                );

                ?>

                <?php if ($stockProducts && mysqli_num_rows($stockProducts) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($stockProducts)): ?>

                        <tr>

                            <td><?= (int)$row['product_id'] ?></td>

                            <td><?= htmlspecialchars($row['product_name']) ?></td>

                            <td><?= htmlspecialchars($row['category']) ?></td>

                            <td>₱<?= number_format((float)$row['price'], 2) ?></td>

                            <td><?= number_format((int)$row['stock']) ?></td>

                            <td><?= inventoryStatus((int)$row['stock']) ?></td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">No products found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- STOCK MOVEMENT HISTORY -->

    <section class="section">

        <h2 class="section-title">📋 Stock Movement History</h2>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Date & Time</th>
                        <th>Product</th>
                        <th>Movement</th>
                        <th>Quantity</th>
                        <th>Previous Stock</th>
                        <th>New Stock</th>
                        <th>Reason</th>
                        <th>Recorded By</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($history && mysqli_num_rows($history) > 0): ?>

                    <?php while ($movement = mysqli_fetch_assoc($history)): ?>

                        <tr>

                            <td><?= htmlspecialchars($movement['created_at']) ?></td>

                            <td><?= htmlspecialchars($movement['product_name']) ?></td>

                            <td>

                                <?php if ($movement['movement_type'] === 'Stock In'): ?>

                                    <span class="stock-in">Stock In</span>

                                <?php elseif ($movement['movement_type'] === 'Stock Out'): ?>

                                    <span class="stock-out">Stock Out</span>

                                <?php else: ?>

                                    <strong>
                                        <?= htmlspecialchars($movement['movement_type']) ?>
                                    </strong>

                                <?php endif; ?>

                            </td>

                            <td><?= number_format((int)$movement['quantity']) ?></td>

                            <td><?= number_format((int)$movement['previous_stock']) ?></td>

                            <td><?= number_format((int)$movement['new_stock']) ?></td>

                            <td><?= htmlspecialchars($movement['reason'] ?? '') ?></td>

                            <td><?= htmlspecialchars($movement['created_by'] ?? '') ?></td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8" class="empty">
                            No stock movement records yet.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
