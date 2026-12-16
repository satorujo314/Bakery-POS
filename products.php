
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

include "config.php";

$message = "";

// ADD PRODUCT
if (isset($_POST['add'])) {
    $product_name = trim($_POST['product_name'] ?? '');
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
    $category = trim($_POST['category'] ?? '');

    if (
        $product_name === '' ||
        $price === false || $price < 0 ||
        $stock === false || $stock < 0 ||
        $category === ''
    ) {
        $message = "Please enter valid product information.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO products (product_name, price, stock, category)
             VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sdis",
            $product_name,
            $price,
            $stock,
            $category
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: products.php?added=1");
            exit();
        } else {
            $message = "Unable to add product. Please try again.";
        }

        mysqli_stmt_close($stmt);
    }
}

if (isset($_GET['added'])) {
    $message = "Product added successfully!";
}

// SEARCH PRODUCTS
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM products
         WHERE product_name LIKE ?
         OR category LIKE ?
         ORDER BY product_id DESC"
    );

    $searchTerm = "%$search%";

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $searchTerm,
        $searchTerm
    );

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query(
        $conn,
        "SELECT * FROM products ORDER BY product_id DESC"
    );
}

// SUMMARY
$totalProducts = mysqli_num_rows(
    mysqli_query($conn, "SELECT product_id FROM products")
);

$lowStockResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM products WHERE stock <= 5"
);

$lowStockCount = mysqli_fetch_assoc($lowStockResult)['total'] ?? 0;

$username = htmlspecialchars($_SESSION['username']);
$role = htmlspecialchars($_SESSION['role'] ?? 'User');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Products | Bakery Point of Sale</title>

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
        }

        .brand {
            padding: 0 10px 25px;
            border-bottom: 1px solid #745747;
        }

        .brand h2 {
            font-size: 21px;
            line-height: 1.4;
            font-weight: 800;
            letter-spacing: 0.5px;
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
            transition: 0.2s;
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
            margin-bottom: 28px;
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
            background: white;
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

        /* SECTION HEADINGS */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin: 25px 0 17px;
        }

        .section-heading h2 {
            font-size: 19px;
            color: #503629;
        }

        .section-heading span {
            color: #987763;
            font-size: 12px;
        }

        /* SUMMARY CARDS */

        .summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .summary-card {
            min-width: 0;
            padding: 23px;
            border: 1px solid #eee2d7;
            border-radius: 15px;
            background: white;
            box-shadow: 0 5px 18px rgba(80, 54, 41, 0.04);
            transition: 0.2s;
        }

        .summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 22px rgba(80, 54, 41, 0.09);
        }

        .summary-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 17px;
            border-radius: 12px;
            background: #f6e7d8;
            font-size: 21px;
        }

        .summary-card p {
            margin-bottom: 10px;
            color: #8c786a;
            font-size: 13px;
        }

        .summary-card h2 {
            color: #503629;
            font-size: 29px;
        }

        /* PRODUCT PAGE LAYOUT */

        .layout {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }

        .panel {
            min-width: 0;
            padding: 23px;
            border: 1px solid #eee2d7;
            border-radius: 15px;
            background: white;
            box-shadow: 0 5px 18px rgba(80, 54, 41, 0.04);
        }

        .panel h2 {
            margin-bottom: 20px;
            color: #503629;
            font-size: 19px;
        }

        /* FORMS */

        label {
            display: block;
            margin: 16px 0 8px;
            color: #503629;
            font-size: 13px;
            font-weight: bold;
        }

        input,
        button {
            font-family: Arial, Helvetica, sans-serif;
        }

        input {
            width: 100%;
            min-width: 0;
            padding: 13px;
            border: 1px solid #eadbce;
            border-radius: 9px;
            outline: none;
            background: #fffdfb;
            color: #503629;
            font-size: 14px;
            transition: 0.2s;
        }

        input:focus {
            border-color: #80543f;
            box-shadow: 0 0 0 3px rgba(128, 84, 63, 0.10);
        }

        button {
            border: none;
            border-radius: 9px;
            padding: 13px 17px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: 0.2s;
        }

        .add-button {
            width: 100%;
            margin-top: 22px;
            background: #503629;
            color: white;
        }

        .add-button:hover,
        .search-button:hover {
            background: #80543f;
        }

        /* MESSAGES */

        .message {
            margin-bottom: 22px;
            padding: 15px 17px;
            border: 1px solid #e5cdb9;
            border-radius: 10px;
            background: #f0dfcf;
            color: #503629;
            font-size: 14px;
        }

        /* SEARCH */

        .search-form {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-button {
            flex-shrink: 0;
            background: #503629;
            color: white;
        }

        .clear {
            color: #80543f;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .clear:hover {
            text-decoration: underline;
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

        th {
            background: #f5e9dd;
            color: #503629;
            text-align: left;
            font-size: 13px;
        }

        th,
        td {
            padding: 15px 12px;
            border-bottom: 1px solid #eee5dc;
        }

        td {
            color: #5c4739;
            font-size: 13px;
        }

        tbody tr:hover {
            background: #fffaf5;
        }

        .stock {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .stock.low {
            background: #fde8e5;
            color: #b42318;
        }

        .stock.normal {
            background: #e3f4e8;
            color: #217346;
        }

        .action {
            display: inline-block;
            margin-right: 9px;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
        }

        .edit {
            color: #80543f;
        }

        .delete {
            color: #c0392b;
        }

        .action:hover {
            text-decoration: underline;
        }

        .empty {
            padding: 30px;
            color: #8c786a;
            text-align: center;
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

        @media (max-width: 1200px) {
            .layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 900px) {
            .main {
                padding: 22px;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 20px;
            }

            .brand {
                padding-bottom: 18px;
            }

            .menu-title {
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

            .summary {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
            }

            .page-heading h1 {
                font-size: 24px;
            }

            .search-form {
                flex-wrap: wrap;
            }

            .search-button {
                flex: 1;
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

    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="products.php" class="active">🍞 Products</a>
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
            <h1>Product Management</h1>
            <p>Manage your bakery products, prices, and stock.</p>
        </div>

        <div class="profile">
            <div class="profile-icon">👤</div>

            <div>
                <strong><?php echo $username; ?></strong>
                <span><?php echo $role; ?> Account</span>
            </div>
        </div>

    </header>

    <!-- MESSAGE -->

    <?php if ($message !== ''): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- SUMMARY -->

    <div class="section-heading">
        <h2>Product Overview</h2>
        <span>Product Statistics</span>
    </div>

    <section class="summary">

        <div class="summary-card">
            <div class="summary-icon">🍞</div>
            <p>Total Products</p>
            <h2><?php echo number_format((int)$totalProducts); ?></h2>
        </div>

        <div class="summary-card">
            <div class="summary-icon">📦</div>
            <p>Low Stock Products</p>
            <h2><?php echo number_format((int)$lowStockCount); ?></h2>
        </div>

    </section>

    <!-- PRODUCT MANAGEMENT -->

    <div class="section-heading">
        <h2>Manage Products</h2>
        <span>Add and view your bakery products</span>
    </div>

    <div class="layout">

        <!-- ADD PRODUCT -->

        <section class="panel">

            <h2>➕ Add New Product</h2>

            <form method="POST" action="products.php">

                <label for="product_name">Product Name</label>
                <input
                    type="text"
                    id="product_name"
                    name="product_name"
                    placeholder="e.g. Pandesal"
                    maxlength="255"
                    required
                >

                <label for="price">Price (₱)</label>
                <input
                    type="number"
                    id="price"
                    name="price"
                    placeholder="0.00"
                    min="0"
                    step="0.01"
                    required
                >

                <label for="stock">Stock Quantity</label>
                <input
                    type="number"
                    id="stock"
                    name="stock"
                    placeholder="0"
                    min="0"
                    step="1"
                    required
                >

                <label for="category">Category</label>
                <input
                    type="text"
                    id="category"
                    name="category"
                    placeholder="e.g. Bread"
                    maxlength="100"
                    required
                >

                <button type="submit" name="add" class="add-button">
                    + Add Product
                </button>

            </form>

        </section>

        <!-- PRODUCT LIST -->

        <section class="panel">

            <h2>📋 Product List</h2>

            <form method="GET" action="products.php" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search product or category..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <button type="submit" class="search-button">
                    Search
                </button>

                <?php if ($search !== ''): ?>
                    <a href="products.php" class="clear">Clear</a>
                <?php endif; ?>

            </form>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Category</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result && mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$row['product_id']; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['product_name']); ?>
                                </td>

                                <td>
                                    ₱<?php echo number_format((float)$row['price'], 2); ?>
                                </td>

                                <td>

                                    <?php if ((int)$row['stock'] <= 5): ?>

                                        <span class="stock low">
                                            <?php echo (int)$row['stock']; ?> · Low Stock
                                        </span>

                                    <?php else: ?>

                                        <span class="stock normal">
                                            <?php echo (int)$row['stock']; ?> · In Stock
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['category']); ?>
                                </td>

                                <td>

                                    <a
                                        class="action edit"
                                        href="edit_product.php?id=<?php echo (int)$row['product_id']; ?>"
                                    >Edit</a>

                                    <a
                                        class="action delete"
                                        href="delete_product.php?id=<?php echo (int)$row['product_id']; ?>"
                                        onclick="return confirm('Are you sure you want to delete this product?');"
                                    >Delete</a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                No products found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </div>

    <!-- FOOTER -->

    <footer class="footer">
        © 2026 Bakery Point of Sale | Sales & Inventory Management System
    </footer>

</main>

</body>
</html>
