
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

include "config.php";

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$salesRows = [];
$grand_total = 0;
$total_transactions = 0;
$total_items = 0;
$error = '';

$hasReport = ($from !== '' && $to !== '');

// GENERATE REPORT
if ($hasReport) {

    $fromDate = DateTime::createFromFormat('Y-m-d', $from);
    $toDate = DateTime::createFromFormat('Y-m-d', $to);

    if (
        !$fromDate ||
        !$toDate ||
        $fromDate->format('Y-m-d') !== $from ||
        $toDate->format('Y-m-d') !== $to
    ) {
        $error = "Please select valid dates.";

    } elseif ($from > $to) {

        $error = "The starting date cannot be later than the ending date.";

    } else {

        $stmt = mysqli_prepare($conn, "
            SELECT
                sales.sale_id,
                sales.product_id,
                products.product_name,
                sales.quantity,
                sales.total_amount,
                sales.sale_date
            FROM sales
            INNER JOIN products
                ON sales.product_id = products.product_id
            WHERE DATE(sales.sale_date) BETWEEN ? AND ?
            ORDER BY sales.sale_date DESC
        ");

        if (!$stmt) {
            die("Database error: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "ss", $from, $to);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {

            $salesRows[] = $row;

            $grand_total += (float)$row['total_amount'];
            $total_transactions++;
            $total_items += (int)$row['quantity'];
        }

        mysqli_stmt_close($stmt);
    }
}

$username = htmlspecialchars($_SESSION['username'] ?? 'User');
$role = htmlspecialchars($_SESSION['role'] ?? 'User');
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sales Report | Bakery POS</title>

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
    white-space: nowrap;
}

.profile strong {
    font-size: 14px;
}

.profile span {
    font-size: 12px;
    color: #8a7567;
}

/* GENERAL PANELS */

.filter-panel,
.panel {
    padding: 24px;
    background: white;
    border: 1px solid #eee2d7;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(80, 54, 41, .05);
}

.filter-panel {
    margin-bottom: 25px;
}

.filter-panel h2 {
    margin: 0 0 20px;
    font-size: 19px;
    color: #503629;
}

/* DATE FILTER */

.filter-form {
    display: flex;
    align-items: end;
    flex-wrap: wrap;
    gap: 15px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    font-size: 13px;
    font-weight: bold;
    color: #674a39;
}

.form-group input {
    min-width: 190px;
    padding: 12px 13px;
    border: 1px solid #e4d5c8;
    border-radius: 8px;
    background: #fffdfa;
    color: #463126;
    font-family: inherit;
    font-size: 14px;
    outline: none;
}

.form-group input:focus {
    border-color: #80543f;
    box-shadow: 0 0 0 3px rgba(128, 84, 63, .10);
}

/* BUTTONS */

button {
    padding: 12px 18px;
    border: none;
    border-radius: 8px;
    font-family: inherit;
    font-size: 14px;
    cursor: pointer;
    transition: .2s;
}

.generate-btn {
    background: #503629;
    color: white;
}

.generate-btn:hover {
    background: #80543f;
}

.print-btn {
    background: #f0dfcf;
    color: #503629;
}

.print-btn:hover {
    background: #e5cfba;
}

.print-btn:disabled {
    opacity: .5;
    cursor: not-allowed;
}

/* SUMMARY CARDS */

.summary-cards {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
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
    font-size: 27px;
    color: #503629;
}

/* REPORT TABLE */

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
}

.panel-header h2 {
    margin: 0;
    font-size: 19px;
}

.report-period {
    padding: 8px 12px;
    border-radius: 8px;
    background: #f8f0e8;
    color: #80543f;
    font-size: 12px;
    font-weight: bold;
}

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    white-space: nowrap;
}

table th {
    padding: 14px 12px;
    background: #f8f0e8;
    color: #674a39;
    text-align: left;
    font-size: 13px;
}

table td {
    padding: 14px 12px;
    border-bottom: 1px solid #eee2d7;
    font-size: 13px;
}

tbody tr:hover td {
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

.grand-total td {
    background: #f5e9dd;
    color: #503629;
    font-weight: bold;
}

.empty-message {
    padding: 30px;
    text-align: center;
    color: #8a7567;
}

/* MESSAGES */

.error-message {
    padding: 14px 16px;
    margin-bottom: 20px;
    border: 1px solid #edc7be;
    border-radius: 8px;
    background: #fff0ed;
    color: #a33a2b;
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

@media (max-width: 1000px) {

    .summary-cards {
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

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .summary-cards {
        grid-template-columns: 1fr;
    }

    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }

    .form-group input {
        width: 100%;
    }

    .filter-form button {
        width: 100%;
    }

    .filter-panel,
    .panel {
        padding: 18px;
    }

}

/* PRINT */

@media print {

    body {
        background: white;
    }

    .sidebar,
    .profile,
    .filter-panel,
    .footer,
    .no-print {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 0;
    }

    .topbar {
        margin-bottom: 20px;
    }

    .panel,
    .card {
        box-shadow: none;
        border: 1px solid #ddd;
    }

    .summary-cards {
        grid-template-columns: repeat(3, 1fr);
    }

    table {
        min-width: 0;
    }

    table th,
    table td {
        padding: 8px;
        font-size: 11px;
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

    <a href="sales_history.php">📋 Sales History</a>

    <a href="sales_report.php" class="active">📊 Sales Report</a>

    <div class="menu-title">ACCOUNT</div>

    <a href="logout.php">🚪 Logout</a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div>
            <h1>Sales Report</h1>
            <p>Generate and review bakery sales reports by date range.</p>
        </div>

        <div class="profile">
            <strong>👤 <?= $username ?></strong><br>
            <span><?= $role ?></span>
        </div>

    </header>

    <!-- DATE FILTER -->

    <section class="filter-panel">

        <h2>📅 Generate Sales Report</h2>

        <form method="GET" class="filter-form">

            <div class="form-group">
                <label for="from">Starting Date</label>

                <input
                    type="date"
                    id="from"
                    name="from"
                    value="<?= htmlspecialchars($from) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="to">Ending Date</label>

                <input
                    type="date"
                    id="to"
                    name="to"
                    value="<?= htmlspecialchars($to) ?>"
                    required
                >
            </div>

            <button type="submit" class="generate-btn">
                Generate Report
            </button>

            <button
                type="button"
                class="print-btn"
                onclick="window.print()"
                <?= !$hasReport || $error !== '' ? 'disabled' : '' ?>
            >
                🖨️ Print Report
            </button>

        </form>

    </section>

    <!-- ERROR MESSAGE -->

    <?php if ($error !== ''): ?>

        <div class="error-message">
            ⚠️ <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($hasReport && $error === ''): ?>

        <!-- SUMMARY CARDS -->

        <section class="summary-cards">

            <div class="card">

                <div class="card-icon">🧾</div>

                <div class="card-label">
                    Total Transactions
                </div>

                <h2>
                    <?= number_format($total_transactions) ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-icon">🍞</div>

                <div class="card-label">
                    Items Sold
                </div>

                <h2>
                    <?= number_format($total_items) ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-icon">💰</div>

                <div class="card-label">
                    Grand Total Sales
                </div>

                <h2>
                    ₱<?= number_format($grand_total, 2) ?>
                </h2>

            </div>

        </section>

        <!-- REPORT TABLE -->

        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2>📊 Sales Report Records</h2>
                </div>

                <span class="report-period">
                    <?= htmlspecialchars($from) ?>
                    to
                    <?= htmlspecialchars($to) ?>
                </span>

            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Sale ID</th>
                            <th>Product</th>
                            <th>Product ID</th>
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
                                        <?= (int)$row['product_id'] ?>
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

                            <tr class="grand-total">
                                <td colspan="4">GRAND TOTAL</td>

                                <td colspan="2">
                                    ₱<?= number_format($grand_total, 2) ?>
                                </td>
                            </tr>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty-message">
                                    No sales transactions found for the selected date range.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php elseif ($error === ''): ?>

        <section class="panel">

            <div class="empty-message">
                <div style="font-size:35px; margin-bottom:12px;">📊</div>

                <strong>No Report Generated Yet</strong>

                <p>
                    Select a starting date and ending date,
                    then click Generate Report to view your sales records.
                </p>
                
            </div>

        </section>

    <?php endif; ?>

    <footer class="footer">
        Bakery Point of Sale & Inventory Management System
    </footer>

</main>

</body>
</html>
