
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

include "config.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: products.php");
    exit();
}

// GET EXISTING PRODUCT
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM products WHERE product_id = ?"
);

if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: products.php");
    exit();
}

$message = "";

// UPDATE PRODUCT
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST['update_product'])) {

    $product_name = trim($_POST['product_name'] ?? '');
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
    $category = trim($_POST['category'] ?? '');

    if (
        $product_name === '' ||
        strlen($product_name) > 255 ||
        $price === false || $price < 0 ||
        $stock === false || $stock < 0 ||
        $category === '' ||
        strlen($category) > 100
    ) {
        $message = "Please enter valid information in all fields.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET product_name = ?,
                 price = ?,
                 stock = ?,
                 category = ?
             WHERE product_id = ?"
        );

        if (!$stmt) {
            $message = "Database error. Please try again.";

        } else {

            mysqli_stmt_bind_param(
                $stmt,
                "sdisi",
                $product_name,
                $price,
                $stock,
                $category,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header("Location: products.php?updated=1");
                exit();

            } else {

                $message = "Unable to update product. Please try again.";
                mysqli_stmt_close($stmt);
            }
        }
    }

    // Keep entered values if validation or update fails
    $product['product_name'] = $product_name;
    $product['price'] = $_POST['price'] ?? $product['price'];
    $product['stock'] = $_POST['stock'] ?? $product['stock'];
    $product['category'] = $category;
}

$username = htmlspecialchars($_SESSION['username'] ?? 'User');
$role = htmlspecialchars($_SESSION['role'] ?? 'User');
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Product | Bakery POS</title>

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
    min-height: 100vh;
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

/* EDIT FORM */

.content-grid {
    display: grid;
    grid-template-columns: minmax(0, 680px);
    justify-content: center;
}

.form-panel {
    padding: 28px;
    background: white;
    border: 1px solid #eee2d7;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(80, 54, 41, .05);
}

.form-heading {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.form-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 55px;
    height: 55px;
    border-radius: 12px;
    background: #f5e9dd;
    font-size: 27px;
}

.form-heading h2 {
    margin: 0;
    font-size: 20px;
    color: #503629;
}

.form-heading p {
    margin: 6px 0 0;
    font-size: 13px;
    color: #8a7567;
}

.product-id {
    display: inline-block;
    padding: 9px 13px;
    margin-bottom: 23px;
    border-radius: 8px;
    background: #f8f0e8;
    color: #80543f;
    font-size: 13px;
    font-weight: bold;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    color: #674a39;
    font-size: 14px;
    font-weight: bold;
}

.hint {
    display: block;
    margin-top: 5px;
    color: #958274;
    font-size: 12px;
    font-weight: normal;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #e4d5c8;
    border-radius: 8px;
    background: #fffdfa;
    color: #463126;
    font-family: inherit;
    font-size: 14px;
    outline: none;
    transition: .2s;
}

input:focus {
    border-color: #80543f;
    box-shadow: 0 0 0 3px rgba(128, 84, 63, .10);
}

/* MESSAGE */

.message {
    padding: 13px 15px;
    margin-bottom: 20px;
    border: 1px solid #edc7be;
    border-radius: 8px;
    background: #fff0ed;
    color: #a33a2b;
    font-size: 14px;
}

/* BUTTONS */

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 28px;
}

button,
.back {
    flex: 1;
    padding: 14px;
    border: none;
    border-radius: 8px;
    text-align: center;
    text-decoration: none;
    font-family: inherit;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

button {
    background: #503629;
    color: white;
}

button:hover {
    background: #80543f;
}

.back {
    background: #f0dfcf;
    color: #503629;
}

.back:hover {
    background: #e5cfba;
}

/* FOOTER */

.footer {
    padding: 20px 0;
    text-align: center;
    color: #9a8575;
    font-size: 12px;
}

/* RESPONSIVE */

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

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .form-panel {
        padding: 20px;
    }

    .form-actions {
        flex-direction: column;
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

    <a href="products.php" class="active">🍞 Products</a>

    <a href="inventory.php">📦 Inventory</a>

    <a href="sales.php">🛒 Sales / POS</a>

    <a href="sales_history.php">📋 Sales History</a>

    <a href="sales_report.php">📊 Sales Report</a>

    <div class="menu-title">ACCOUNT</div>

    <a href="logout.php">🚪 Logout</a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <header class="topbar">

        <div>
            <h1>Edit Product</h1>
            <p>Update your bakery product information.</p>
        </div>

        <div class="profile">
            <strong>👤 <?= $username ?></strong><br>
            <span><?= $role ?></span>
        </div>

    </header>

    <div class="content-grid">

        <section class="form-panel">

            <div class="form-heading">

                <div class="form-icon">🥐</div>

                <div>
                    <h2>Product Information</h2>
                    <p>Modify the details of your selected product.</p>
                </div>

            </div>

            <div class="product-id">
                Product ID: #<?= (int)$product['product_id'] ?>
            </div>

            <?php if ($message !== ''): ?>

                <div class="message">
                    ⚠️ <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="form-group">

                    <label for="product_name">
                        Product Name

                        <span class="hint">
                            Enter the name of your bakery product.
                        </span>
                    </label>

                    <input
                        type="text"
                        id="product_name"
                        name="product_name"
                        value="<?= htmlspecialchars($product['product_name']) ?>"
                        placeholder="e.g. Donut Deluxe"
                        maxlength="255"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="price">
                        Price (₱)

                        <span class="hint">
                            Selling price per product.
                        </span>
                    </label>

                    <input
                        type="number"
                        id="price"
                        name="price"
                        value="<?= htmlspecialchars((string)$product['price']) ?>"
                        placeholder="e.g. 17.00"
                        min="0"
                        step="0.01"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="stock">
                        Stock Quantity

                        <span class="hint">
                            Number of units currently in stock.
                        </span>
                    </label>

                    <input
                        type="number"
                        id="stock"
                        name="stock"
                        value="<?= (int)$product['stock'] ?>"
                        placeholder="e.g. 15"
                        min="0"
                        step="1"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="category">
                        Category

                        <span class="hint">
                            Group this product by type.
                        </span>
                    </label>

                    <input
                        type="text"
                        id="category"
                        name="category"
                        value="<?= htmlspecialchars($product['category']) ?>"
                        placeholder="e.g. Bread, Cake, Pastry"
                        maxlength="100"
                        required
                    >

                </div>

                <div class="form-actions">

                    <button type="submit" name="update_product">
                        💾 Save Changes
                    </button>

                    <a href="products.php" class="back">
                        Cancel
                    </a>

                </div>

            </form>

        </section>

    </div>

    <footer class="footer">
        Bakery Point of Sale & Inventory Management System
    </footer>

</main>

</body>
</html>
