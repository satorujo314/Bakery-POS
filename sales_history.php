
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

include "config.php";

// FETCH SALES HISTORY
$result = mysqli_query($conn, "
    SELECT
        sales.sale_id,
        products.product_name,
        sales.quantity,
        sales.total_amount,
        sales.sale_date
    FROM sales
    INNER JOIN products
        ON sales.product_id = products.product_id
    ORDER BY sales.sale_id DESC
");

if (!$result) {
    die("Error fetching sales history: " . mysqli_error($conn));
}

// SUMMARY
$totalTransactions = mysqli_num_rows($result);
$totalSales = 0;
$salesRows = [];

while ($row = mysqli_fetch_assoc($result)) {
    $salesRows[] = $row;
    $totalSales += (float)$row['total_amount'];
}

$username = htmlspecialchars($_SESSION['username'] ?? 'User');
$role = htmlspecialchars($_SESSION['role'] ?? 'User');
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sales History | Bakery POS</title>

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

/* SUMMARY CARDS */

.summary-cards {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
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

.card-icon {
    margin-bottom: 12px;
    font-size: 25px;
}

.card-label {
    margin-bottom: 10px;
    font-size: 13px;
    color: #8a7567;
}

.card h2 {
    margin: 0;
    font-size: 29px;
    color: #503629;
}

/* TABLE PANEL */

.panel {
    padding: 25px;
    background: white;
    border: 1px solid #eee2d7;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(80, 54, 41, .05);
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 22px;
}

.panel-header h2 {
    margin: 0;
    font-size: 19px;
    color: #503629;
}

.panel-header p {
    margin: 6px 0 0;
    font-size: 13px;
    color: #8a7567;
}

.search-box {
    width: 280px;
    max-width: 100%;
    padding: 12px 14px;
    border: 1px solid #e4d5c8;
    border-radius: 8px;
    background: #fffdfa;
    color: #463126;
    font-family: inherit;
    font-size: 14px;
    outline: none;
}

.search-box:focus {
    border-color: #80543f;
    box-shadow: 0 0 0 3px rgba(128, 84, 63, .10);
}

/* TABLE */

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    white-space: nowrap;
}

th {
    padding: 14px 12px;
    background: #f8f0e8;
    color: #674a39;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #eee2d7;
    text-align: left;
    font-size: 13px;
}

tbody tr:hover {
    background: #fffaf5;
}

.sale-id {
    color: #80543f;
    font-weight: bold;
}

.amount {
    color: #503629;
    font-weight: bold;
}

.empty-message {
    padding: 30px;
    text-align: center;
    color: #8a7567;
}

/* SEARCH RESULT MESSAGE */

#noSearchResults {
    display: none;
    padding: 25px;
    text-align: center;
    color: #8a7567;
    font-size: 14px;
}

/* FOOTER */

.footer {
    padding: 20px 0;
    text-align: center;
    color: #9a8575;
    font-size: 12px;
}

/* RESPONSIVE */

@media (max-width: 850px) {

    .summary-cards {
        grid-template-columns: 1fr 1fr;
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

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .summary-cards {
        grid-template-columns: 1fr;
    }

    .search-box {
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

    <a href="sales.php">🛒 Sales / POS</a>

    <a href="sales_history.php" class="active">📋 Sales History</a>

    <a href="sales_report.php">📊 Sales Report</a>

    <div class="menu-title">ACCOUNT</div>

    <a href="logout.php">🚪 Logout</a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div>
            <h1>Sales History</h1>
            <p>View and monitor all recorded bakery sales transactions.</p>
        </div>

        <div class="profile">
            <strong>👤 <?= $username ?></strong><br>
            <span><?= $role ?></span>
        </div>

    </header>

    <!-- SUMMARY CARDS -->

    <section class="summary-cards">

        <div class="card">

            <div class="card-icon">🧾</div>

            <div class="card-label">
                Total Transactions
            </div>

            <h2>
                <?= number_format($totalTransactions) ?>
            </h2>

        </div>

        <div class="card">

            <div class="card-icon">💰</div>

            <div class="card-label">
                Total Sales
            </div>

            <h2>
                ₱<?= number_format($totalSales, 2) ?>
            </h2>

        </div>

    </section>

    <!-- SALES TABLE -->

    <section class="panel">

        <div class="panel-header">

            <div>
                <h2>📋 Transaction Records</h2>
                <p>Search through your recorded sales transactions.</p>
            </div>

            <input
                type="text"
                id="searchInput"
                class="search-box"
                placeholder="🔍 Search sales records..."
                autocomplete="off"
            >

        </div>

        <div class="table-container">

            <table id="salesTable">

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

                    <?php if (count($salesRows) > 0): ?>

                        <?php foreach ($salesRows as $row): ?>

                            <tr>

                                <td class="sale-id">
                                    #<?= (int)$row['sale_id'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['product_name']) ?>
                                </td>

                                <td>
                                    <?= number_format((int)$row['quantity']) ?>
                                </td>

                                <td class="amount">
                                    ₱<?= number_format((float)$row['total_amount'], 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['sale_date']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty-message">
                                No sales transactions recorded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

            <div id="noSearchResults">
                No matching sales transactions found.
            </div>

        </div>

    </section>

    <footer class="footer">
        Bakery Point of Sale & Inventory Management System
    </footer>

</main>

<script>

// SEARCH SALES RECORDS

document.getElementById("searchInput").addEventListener("input", function() {

    const searchValue = this.value.toLowerCase().trim();

    const rows = document.querySelectorAll("#salesTable tbody tr");

    let visibleRows = 0;

    rows.forEach(function(row) {

        const rowText = row.textContent.toLowerCase();

        const matches = rowText.includes(searchValue);

        row.style.display = matches ? "" : "none";

        if (matches) {
            visibleRows++;
        }

    });

    const noResults = document.getElementById("noSearchResults");

    const hasRecords = rows.length > 0 &&
        !rows[0].querySelector(".empty-message");

    noResults.style.display =
        hasRecords && visibleRows === 0 ? "block" : "none";

});

</script>

</body>
</html>
