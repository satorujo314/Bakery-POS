
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

include "config.php";

$message = "";
$messageType = "error";

// PROCESS SALE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_sale'])) {

    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    $payment = filter_var(
        $_POST['payment'] ?? '',
        FILTER_VALIDATE_FLOAT
    );

    if (
        !$product_id || $product_id < 1 ||
        !$quantity || $quantity < 1 ||
        $payment === false || $payment < 0
    ) {
        $message = "Please enter a valid product, quantity, and payment.";
    } else {

        mysqli_begin_transaction($conn);

        try {

            // LOCK PRODUCT AND CHECK STOCK
            $stmt = mysqli_prepare(
                $conn,
                "SELECT product_name, price, stock
                 FROM products
                 WHERE product_id = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, "i", $product_id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $product = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$product) {
                throw new Exception("Product not found.");
            }

            $productName = $product['product_name'];
            $price = (float)$product['price'];
            $stock = (int)$product['stock'];

            $total = round($price * $quantity, 2);

            if ($stock <= 0) {
                throw new Exception("This product is out of stock.");
            }

            if ($quantity > $stock) {
                throw new Exception(
                    "Not enough stock. Available quantity: " . $stock
                );
            }

            if ($payment < $total) {
                throw new Exception(
                    "Insufficient payment. Total due: ₱" .
                    number_format($total, 2)
                );
            }

            // SAVE SALE
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO sales
                 (product_id, quantity, total_amount, sale_date)
                 VALUES (?, ?, ?, NOW())"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "iid",
                $product_id,
                $quantity,
                $total
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Could not save the sale.");
            }

            $saleId = mysqli_insert_id($conn);

            mysqli_stmt_close($stmt);

            // DEDUCT STOCK ONCE
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE products
                 SET stock = stock - ?
                 WHERE product_id = ? AND stock >= ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "iii",
                $quantity,
                $product_id,
                $quantity
            );

            if (
                !mysqli_stmt_execute($stmt) ||
                mysqli_stmt_affected_rows($stmt) !== 1
            ) {
                mysqli_stmt_close($stmt);
                throw new Exception("Could not update product stock.");
            }

            mysqli_stmt_close($stmt);

            // RECORD SALE IN INVENTORY MOVEMENT HISTORY
            $movementType = "Sale";
            $previousStock = $stock;
            $newStock = $stock - $quantity;
            $reason = "POS sale";
            $referenceId = (int)$saleId;
            $createdBy = $_SESSION['username'] ?? 'Admin';

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO stock_movements
                 (product_id, movement_type, quantity, previous_stock,
                  new_stock, reason, reference_id, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "isiiisis",
                $product_id,
                $movementType,
                $quantity,
                $previousStock,
                $newStock,
                $reason,
                $referenceId,
                $createdBy
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Could not record inventory movement.");
            }

            mysqli_stmt_close($stmt);

            // COMMIT TRANSACTION
            mysqli_commit($conn);

            $change = round($payment - $total, 2);

            header(
                "Location: sales.php?success=1"
                . "&total=" . urlencode(number_format($total, 2, '.', ''))
                . "&change=" . urlencode(number_format($change, 2, '.', ''))
            );

            exit();

        } catch (Throwable $e) {

            mysqli_rollback($conn);
            $message = $e->getMessage();
        }
    }
}

// SUCCESS MESSAGE
if (isset($_GET['success'])) {

    $messageType = "success";

    $totalMessage = (float)($_GET['total'] ?? 0);
    $changeMessage = (float)($_GET['change'] ?? 0);

    $message = "Sale completed successfully! Total: ₱"
        . number_format($totalMessage, 2)
        . " | Change: ₱"
        . number_format($changeMessage, 2);
}

// LOAD PRODUCTS
$products = mysqli_query(
    $conn,
    "SELECT product_id, product_name, price, stock
     FROM products
     ORDER BY product_name ASC"
);

// LOAD SALES HISTORY
$sales = mysqli_query(
    $conn,
    "SELECT
        sales.sale_id,
        sales.quantity,
        sales.total_amount,
        sales.sale_date,
        products.product_name
     FROM sales
     INNER JOIN products
     ON sales.product_id = products.product_id
     ORDER BY sales.sale_id DESC"
);

$username = htmlspecialchars($_SESSION['username'] ?? 'User');
$role = htmlspecialchars($_SESSION['role'] ?? 'User');
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sales / POS | Bakery POS</title>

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

/* MAIN */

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

/* PANELS */

.panel {
    padding: 25px;
    margin-bottom: 25px;
    background: white;
    border: 1px solid #eee2d7;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(80, 54, 41, .05);
}

.panel h2 {
    margin: 0 0 22px;
    font-size: 19px;
    color: #503629;
}

.pos-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
    align-items: start;
}

/* FORM */

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: bold;
    color: #674a39;
}

select,
input {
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

select:focus,
input:focus {
    border-color: #80543f;
    box-shadow: 0 0 0 3px rgba(128, 84, 63, .10);
}

button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 8px;
    background: #503629;
    color: white;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

button:hover {
    background: #80543f;
}

/* ORDER SUMMARY */

.receipt {
    padding: 24px;
    border-radius: 12px;
    background: linear-gradient(135deg, #f0dfcf, #f8eee4);
}

.receipt h3 {
    margin: 0 0 22px;
    font-size: 18px;
    color: #503629;
}

.receipt-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin: 17px 0;
    font-size: 14px;
}

.receipt-row span:first-child {
    color: #725746;
}

.receipt-row strong {
    color: #503629;
}

.receipt .total {
    padding-top: 17px;
    border-top: 1px dashed #b99b83;
    font-size: 21px;
    font-weight: bold;
}

.receipt .total span {
    color: #503629;
}

/* MESSAGES */

.message {
    padding: 14px 17px;
    margin-bottom: 22px;
    border-radius: 9px;
    font-size: 14px;
}

.success {
    background: #e5f3e8;
    color: #28643a;
}

.error {
    background: #fde5e2;
    color: #a52b22;
}

/* TABLE */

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

.empty {
    padding: 25px;
    text-align: center;
    color: #8a7567;
}

/* RESPONSIVE */

@media (max-width: 1000px) {
    .pos-grid {
        grid-template-columns: 1fr;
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

    .topbar h1 {
        font-size: 23px;
    }

    .profile {
        width: 100%;
    }

    .panel {
        padding: 18px;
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

    <a href="inventory.php">📦 Inventory</a>

    <a href="sales.php" class="active">🛒 Sales / POS</a>

    <a href="sales_history.php">📋 Sales History</a>

    <a href="sales_report.php">📊 Sales Report</a>

    <div class="menu-title">ACCOUNT</div>

    <a href="logout.php">🚪 Logout</a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <header class="topbar">

        <div>
            <h1>Sales / Point of Sale</h1>
            <p>Process bakery orders and manage customer payments.</p>
        </div>

        <div class="profile">
            <strong>👤 <?= $username ?></strong><br>
            <span><?= $role ?></span>
        </div>

    </header>

    <!-- MESSAGE -->

    <?php if ($message !== ''): ?>

        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <!-- POS CHECKOUT -->

    <section class="panel">

        <h2>🛒 New Sale / Checkout</h2>

        <div class="pos-grid">

            <!-- SALE FORM -->

            <div>

                <form method="POST" id="saleForm">

                    <div class="form-group">

                        <label for="product_id">Select Product</label>

                        <select name="product_id" id="product_id" required>

                            <option value="">Choose a product...</option>

                            <?php if ($products): ?>

                                <?php while ($p = mysqli_fetch_assoc($products)): ?>

                                    <option
                                        value="<?= (int)$p['product_id'] ?>"
                                        data-price="<?= htmlspecialchars((string)$p['price']) ?>"
                                        data-stock="<?= (int)$p['stock'] ?>"
                                        <?= (int)$p['stock'] <= 0 ? 'disabled' : '' ?>
                                    >
                                        <?= htmlspecialchars($p['product_name']) ?>
                                        — ₱<?= number_format((float)$p['price'], 2) ?>
                                        (Stock: <?= (int)$p['stock'] ?>)
                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="quantity">Quantity</label>

                        <input
                            type="number"
                            name="quantity"
                            id="quantity"
                            min="1"
                            step="1"
                            value="1"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="payment">Payment Received (₱)</label>

                        <input
                            type="number"
                            name="payment"
                            id="payment"
                            min="0"
                            step="0.01"
                            placeholder="Enter amount received"
                            required
                        >

                    </div>

                    <button type="submit" name="save_sale">
                        Complete Sale
                    </button>

                </form>

            </div>

            <!-- ORDER SUMMARY -->

            <div class="receipt">

                <h3>🧾 Order Summary</h3>

                <div class="receipt-row">
                    <span>Unit Price</span>
                    <strong id="unitPrice">₱0.00</strong>
                </div>

                <div class="receipt-row">
                    <span>Available Stock</span>
                    <strong id="availableStock">—</strong>
                </div>

                <div class="receipt-row">
                    <span>Quantity</span>
                    <strong id="displayQuantity">1</strong>
                </div>

                <div class="receipt-row total">
                    <span>Total Due</span>
                    <span id="totalDue">₱0.00</span>
                </div>

                <div class="receipt-row">
                    <span>Change</span>
                    <strong id="changeDue">₱0.00</strong>
                </div>

            </div>

        </div>

    </section>

    <!-- RECENT SALES -->

    <section class="panel">

        <h2>📋 Recent Sales Transactions</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Sale ID</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Total Amount</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($sales && mysqli_num_rows($sales) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($sales)): ?>

                            <tr>
                                <td>#<?= (int)$row['sale_id'] ?></td>

                                <td>
                                    <?= htmlspecialchars($row['product_name']) ?>
                                </td>

                                <td>
                                    <?= number_format((int)$row['quantity']) ?>
                                </td>

                                <td>
                                    ₱<?= number_format((float)$row['total_amount'], 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['sale_date']) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                No sales transactions recorded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script>

const productSelect = document.getElementById("product_id");
const quantityInput = document.getElementById("quantity");
const paymentInput = document.getElementById("payment");

const unitPriceDisplay = document.getElementById("unitPrice");
const stockDisplay = document.getElementById("availableStock");
const quantityDisplay = document.getElementById("displayQuantity");
const totalDisplay = document.getElementById("totalDue");
const changeDisplay = document.getElementById("changeDue");

function formatPeso(amount) {
    return "₱" + amount.toLocaleString("en-PH", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function updateSummary() {

    const option = productSelect.options[productSelect.selectedIndex];

    const selected = option && option.value !== "";

    const price = selected ? Number(option.dataset.price || 0) : 0;
    const stock = selected ? Number(option.dataset.stock || 0) : 0;

    const quantity = Math.max(0, Number(quantityInput.value) || 0);
    const payment = Math.max(0, Number(paymentInput.value) || 0);

    const total = Math.round(price * quantity * 100) / 100;
    const change = Math.max(0, payment - total);

    unitPriceDisplay.textContent = formatPeso(price);

    stockDisplay.textContent = selected ? stock : "—";

    quantityDisplay.textContent = quantity;

    totalDisplay.textContent = formatPeso(total);

    changeDisplay.textContent = formatPeso(change);

    quantityInput.max = selected && stock > 0 ? stock : "";

    quantityInput.setCustomValidity(
        selected && quantity > stock
            ? "Quantity exceeds available stock."
            : ""
    );

    paymentInput.setCustomValidity(
        selected && payment < total
            ? "Payment must cover the total amount."
            : ""
    );
}

productSelect.addEventListener("change", updateSummary);
quantityInput.addEventListener("input", updateSummary);
paymentInput.addEventListener("input", updateSummary);

document.getElementById("saleForm").addEventListener("submit", function(event) {

    updateSummary();

    if (!this.checkValidity()) {
        event.preventDefault();
        this.reportValidity();
    }

});

updateSummary();

</script>

</body>
</html>
