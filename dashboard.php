
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

require_once "config.php";

// USER INFORMATION
$username = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
$role = htmlspecialchars($_SESSION['role'] ?? 'User', ENT_QUOTES, 'UTF-8');

// TOTAL INCOME
$total_income_query = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total_amount), 0) AS total_income FROM sales"
);

$total_income_row = mysqli_fetch_assoc($total_income_query);
$total_income = $total_income_row['total_income'] ?? 0;

// TOTAL PRODUCTS
$product_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM products"
);

$product_count = mysqli_fetch_assoc($product_query)['total'] ?? 0;

// TOTAL SALES TRANSACTIONS
$sales_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM sales"
);

$sales_count = mysqli_fetch_assoc($sales_query)['total'] ?? 0;

// TOTAL USERS
$user_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users"
);

$user_count = mysqli_fetch_assoc($user_query)['total'] ?? 0;

// LOW STOCK PRODUCTS
$low_stock_count = 0;

$stock_check = mysqli_query(
    $conn,
    "SHOW COLUMNS FROM products LIKE 'stock'"
);

if ($stock_check && mysqli_num_rows($stock_check) > 0) {

    $low_stock_query = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM products WHERE stock <= 5"
    );

    if ($low_stock_query) {
        $low_stock_count =
            mysqli_fetch_assoc($low_stock_query)['total'] ?? 0;
    }
}

// CURRENT DATE
$current_date = date("l, F d, Y");
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard | Bakery POS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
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
    z-index: 100;
}

.brand {
    padding: 0 10px 25px;
    border-bottom: 1px solid #745747;
}

.brand h2 {
    font-size: 21px;
    line-height: 1.4;
    font-weight: 800;
    letter-spacing: .5px;
}

.brand h2 span {
    display: block;
    color: #f0c99e;
    font-size: 16px;
    letter-spacing: 1.2px;
}

.brand p {
    margin-top: 9px;
    color: #e5cbb8;
    font-size: 12px;
}

.menu-title {
    margin: 28px 10px 12px;
    color: #d6b8a2;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1.5px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 11px;
    margin: 7px 0;
    padding: 13px 12px;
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

.sidebar a.active {
    font-weight: bold;
}

/* MAIN CONTENT */

.main {
    margin-left: 245px;
    padding: 32px;
    min-height: 100vh;
}

/* TOPBAR */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}

.page-heading small {
    display: block;
    margin-bottom: 8px;
    color: #987763;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1.5px;
}

.page-heading h1 {
    font-size: 28px;
    color: #503629;
}

.page-heading p {
    margin-top: 8px;
    color: #8b7769;
    font-size: 14px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 17px;
    border: 1px solid #eadbce;
    border-radius: 12px;
    background: #fff;
}

.profile-icon {
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #f0dfcf;
    font-size: 18px;
}

.profile strong {
    display: block;
    margin-bottom: 4px;
    font-size: 13px;
}

.profile span {
    color: #987763;
    font-size: 11px;
    text-transform: capitalize;
}

/* WELCOME BANNER */

.welcome {
    position: relative;
    overflow: hidden;
    margin-bottom: 30px;
    padding: 34px;
    border: 1px solid #eadbce;
    border-radius: 16px;
    background: linear-gradient(120deg, #f0dfcf, #f8eee4);
}

.welcome::after {
    content: "🥐";
    position: absolute;
    right: 65px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 105px;
    opacity: .65;
}

.welcome-content {
    position: relative;
    z-index: 1;
}

.welcome-label {
    display: inline-block;
    margin-bottom: 13px;
    color: #80543f;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1.5px;
}

.welcome h2 {
    margin-bottom: 10px;
    font-size: 25px;
    color: #503629;
}

.welcome p {
    max-width: 520px;
    color: #806552;
    font-size: 14px;
    line-height: 1.7;
}

/* SECTION HEADINGS */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin: 30px 0 17px;
}

.section-heading h2 {
    font-size: 19px;
    color: #503629;
}

.section-heading span {
    color: #987763;
    font-size: 12px;
}

/* STATISTICS */

.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
}

.card {
    min-width: 0;
    padding: 23px;
    border: 1px solid #eee2d7;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 5px 18px rgba(80,54,41,.04);
    transition: .2s;
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 22px rgba(80,54,41,.09);
}

.card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.card-icon {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #f6e7d8;
    font-size: 22px;
}

.card-label {
    color: #8c786a;
    font-size: 13px;
}

.card h2 {
    margin-top: 10px;
    color: #503629;
    font-size: 27px;
    overflow-wrap: anywhere;
}

.card-description {
    margin-top: 9px;
    color: #a18e80;
    font-size: 11px;
}

/* LOW STOCK NOTICE */

.stock-notice {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 23px;
    padding: 17px 20px;
    background: #fff7ed;
    border: 1px solid #f0d8bd;
    border-radius: 12px;
}

.stock-notice-content {
    display: flex;
    align-items: center;
    gap: 13px;
}

.stock-notice-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f6e7d8;
    border-radius: 10px;
    font-size: 19px;
}

.stock-notice strong {
    display: block;
    color: #68452f;
    font-size: 13px;
    margin-bottom: 4px;
}

.stock-notice p {
    color: #967761;
    font-size: 12px;
}

.stock-notice a {
    color: #80543f;
    font-size: 12px;
    font-weight: bold;
    text-decoration: none;
    white-space: nowrap;
}

.stock-notice a:hover {
    text-decoration: underline;
}

/* QUICK ACTIONS */

.quick-actions {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
}

.action {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 21px;
    border: 1px solid #eadbce;
    border-radius: 13px;
    background: #fff;
    color: #503629;
    text-decoration: none;
    transition: .2s;
}

.action:hover {
    transform: translateY(-3px);
    border-color: #c9a58c;
    box-shadow: 0 8px 20px rgba(80,54,41,.08);
}

.action-icon {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 11px;
    background: #f6e7d8;
    font-size: 20px;
}

.action strong {
    display: block;
    margin: 3px 0 8px;
    font-size: 14px;
}

.action span {
    color: #8c786a;
    font-size: 12px;
    line-height: 1.5;
}

/* FOOTER */

.footer {
    margin-top: 40px;
    padding: 20px 0;
    border-top: 1px solid #eadbce;
    color: #9b897b;
    font-size: 12px;
    text-align: center;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .quick-actions {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 20px;
    }

    .sidebar .brand {
        padding-bottom: 18px;
    }

    .sidebar .menu-title {
        margin-top: 20px;
    }

    .sidebar a {
        display: inline-flex;
        margin: 4px 2px;
        padding: 10px;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .cards {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
    }

    .page-heading h1 {
        font-size: 24px;
    }

    .welcome {
        padding: 25px;
    }

    .welcome::after {
        right: 15px;
        font-size: 55px;
        opacity: .3;
    }

    .welcome h2 {
        font-size: 20px;
        max-width: 80%;
    }

    .stock-notice {
        align-items: flex-start;
        flex-direction: column;
    }
}

</style>

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="brand">
        <h2>
            🥐 BAKERY
            <span>POINT OF SALE</span>
        </h2>

        <p>Sales & Inventory Management</p>
    </div>

    <div class="menu-title">MAIN MENU</div>

    <a href="dashboard.php" class="active">🏠 Dashboard</a>
    <a href="products.php">🍞 Products</a>
    <a href="inventory.php">📦 Inventory</a>
    <a href="sales.php">🛒 Sales / POS</a>
    <a href="sales_history.php">📋 Sales History</a>
    <a href="sales_report.php">📊 Sales Report</a>

    <div class="menu-title">ACCOUNT</div>

    <a href="logout.php">↪ Logout</a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="page-heading">
            <small>BAKERY MANAGEMENT SYSTEM</small>
            <h1>Dashboard</h1>
            <p>Here's an overview of your bakery business.</p>
        </div>

        <div class="profile">

            <div class="profile-icon">👤</div>

            <div>
                <strong><?php echo $username; ?></strong>
                <span><?php echo $role; ?> Account</span>
            </div>

        </div>

    </header>

    <!-- WELCOME BANNER -->

    <section class="welcome">

        <div class="welcome-content">

            <span class="welcome-label">
                YOUR BUSINESS AT A GLANCE
            </span>

            <h2>Welcome back, <?php echo $username; ?>! ☕</h2>

            <p>
                Manage your bakery products, process customer transactions,
                and monitor your inventory all in one convenient place.
            </p>

        </div>

    </section>

    <!-- BUSINESS OVERVIEW -->

    <div class="section-heading">

        <h2>Business Overview</h2>

        <span><?php echo htmlspecialchars($current_date); ?></span>

    </div>

    <section class="cards">

        <div class="card">

            <div class="card-top">
                <div class="card-icon">🍞</div>
            </div>

            <div class="card-label">Total Products</div>

            <h2><?php echo number_format((int)$product_count); ?></h2>

            <div class="card-description">
                Products registered in the system
            </div>

        </div>

        <div class="card">

            <div class="card-top">
                <div class="card-icon">🛒</div>
            </div>

            <div class="card-label">Sales Transactions</div>

            <h2><?php echo number_format((int)$sales_count); ?></h2>

            <div class="card-description">
                Recorded sales transactions
            </div>

        </div>

        <div class="card">

            <div class="card-top">
                <div class="card-icon">💰</div>
            </div>

            <div class="card-label">Total Income</div>

            <h2>₱<?php echo number_format((float)$total_income, 2); ?></h2>

            <div class="card-description">
                Total recorded sales amount
            </div>

        </div>

        <div class="card">

            <div class="card-top">
                <div class="card-icon">📦</div>
            </div>

            <div class="card-label">Low Stock Products</div>

            <h2><?php echo number_format((int)$low_stock_count); ?></h2>

            <div class="card-description">
                Products with 5 or fewer units
            </div>

        </div>

    </section>

    <!-- STOCK NOTICE -->

    <?php if ((int)$low_stock_count > 0): ?>

        <section class="stock-notice">

            <div class="stock-notice-content">

                <div class="stock-notice-icon">⚠️</div>

                <div>
                    <strong>Inventory needs attention</strong>

                    <p>
                        You have <?php echo number_format((int)$low_stock_count); ?>
                        product(s) with 5 or fewer units remaining.
                    </p>
                </div>

            </div>

            <a href="inventory.php">Check Inventory →</a>

        </section>

    <?php endif; ?>

    <!-- QUICK ACTIONS -->

    <div class="section-heading">

        <h2>Quick Actions</h2>

        <span>Frequently used pages</span>

    </div>

    <section class="quick-actions">

        <a href="sales.php" class="action">

            <div class="action-icon">🛒</div>

            <div>
                <strong>Open POS / Sales</strong>
                <span>Process a customer transaction.</span>
            </div>

        </a>

        <a href="products.php" class="action">

            <div class="action-icon">🍞</div>

            <div>
                <strong>Manage Products</strong>
                <span>View and manage bakery products.</span>
            </div>

        </a>

        <a href="sales_report.php" class="action">

            <div class="action-icon">📊</div>

            <div>
                <strong>View Sales Report</strong>
                <span>Review your recorded sales.</span>
            </div>

        </a>

    </section>

    <!-- FOOTER -->

    <footer class="footer">
        © 2026 Bakery Point of Sale | Sales & Inventory Management System
    </footer>

</main>

</body>
</html>
