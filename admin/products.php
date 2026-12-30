
<?php
session_start();
require_once '../db.php';

// Check admin access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = "";

// DELETE PRODUCT
if (isset($_POST['delete_product'])) {

    $product_id = (int)$_POST['product_id'];

    $stmt = $conn->prepare(
        "DELETE FROM products WHERE product_id = ?"
    );

    $stmt->bind_param("i", $product_id);

    if ($stmt->execute()) {
        header("Location: products.php?message=deleted");
        exit();
    } else {
        $message = "Unable to delete product.";
    }

    $stmt->close();
}

// ADD OR UPDATE PRODUCT
if (isset($_POST['save_product'])) {

    $product_id = (int)($_POST['product_id'] ?? 0);
    $category_id = trim($_POST['category_id'] ?? '') === ''
        ? null
        : (int)$_POST['category_id'];

    $product_name = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $image = trim($_POST['image'] ?? '');
    $stock = (int)($_POST['stock'] ?? 0);
    $status = $_POST['status'] ?? 'available';

    if (
        $product_name === '' ||
        $price < 0 ||
        $stock < 0 ||
        !in_array($status, ['available', 'unavailable'], true)
    ) {
        $message = "Please enter valid product information.";
    } else {

        if ($product_id > 0) {

            // UPDATE PRODUCT
            $stmt = $conn->prepare(
                "UPDATE products
                 SET category_id = ?,
                     product_name = ?,
                     description = ?,
                     price = ?,
                     image = ?,
                     stock = ?,
                     status = ?
                 WHERE product_id = ?"
            );

            $stmt->bind_param(
                "issdsisi",
                $category_id,
                $product_name,
                $description,
                $price,
                $image,
                $stock,
                $status,
                $product_id
            );

            $successMessage = "Product updated successfully!";

        } else {

            // ADD NEW PRODUCT
            $stmt = $conn->prepare(
                "INSERT INTO products
                (category_id, product_name, description,
                 price, image, stock, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "issdsis",
                $category_id,
                $product_name,
                $description,
                $price,
                $image,
                $stock,
                $status
            );

            $successMessage = "New product added successfully!";
        }

        if ($stmt->execute()) {
            $stmt->close();

            header("Location: products.php?message=" .
                urlencode($successMessage));
            exit();
        } else {
            $message = "Database error: " . $stmt->error;
            $stmt->close();
        }
    }
}

// SUCCESS MESSAGE
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}

// GET PRODUCT FOR EDITING
$editProduct = null;

if (isset($_GET['edit'])) {

    $product_id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM products WHERE product_id = ?"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $editProduct = $result->fetch_assoc();

    $stmt->close();
}

// GET ALL PRODUCTS
$result = $conn->query(
    "SELECT * FROM products ORDER BY product_id DESC"
);

$totalProducts = $result->num_rows;

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Products | Paris Baguette Admin</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #F8F6F1;
    color: #203963;
}

/* HEADER */

.navbar {
    background: #203963;
    min-height: 100px;
    padding: 0 8%;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.navbar h2 {
    color: white;
    font-size: 27px;
    letter-spacing: 1.5px;
}

.navbar a {
    color: white;
    text-decoration: none;
    background: #C7A56A;
    padding: 10px 20px;
    border-radius: 6px;
    font-size: 13px;
}

/* MAIN */

.container {
    max-width: 1450px;
    margin: auto;
    padding: 45px 5%;
}

.page-heading {
    margin-bottom: 30px;
}

.page-heading h1 {
    font-size: 32px;
    margin-bottom: 8px;
}

.page-heading p {
    color: #777;
    font-size: 14px;
}

/* MESSAGE */

.message {
    background: #E4F5E8;
    color: #26713B;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
}

/* FORM CARD */

.form-card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 35px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.form-card h2 {
    font-size: 22px;
    margin-bottom: 25px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 13px;
    border: 1px solid #DDD;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #203963;
}

.form-group textarea {
    height: 100px;
    resize: vertical;
}

.full-width {
    grid-column: 1 / -1;
}

/* BUTTONS */

.btn {
    border: none;
    padding: 12px 22px;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #203963;
    color: white;
}

.btn-primary:hover {
    background: #C7A56A;
}

.btn-cancel {
    background: #EAEAEA;
    color: #333;
}

/* PRODUCT TABLE */

.table-card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.table-heading h2 {
    font-size: 22px;
}

.total-badge {
    background: #EEE5D5;
    color: #203963;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

th {
    background: #203963;
    color: white;
    padding: 15px;
    text-align: left;
    font-size: 12px;
}

td {
    padding: 15px;
    border-bottom: 1px solid #EEE;
    font-size: 12px;
}

tr:hover {
    background: #FAF9F6;
}

.product-image {
    width: 65px;
    height: 60px;
    object-fit: cover;
    border-radius: 7px;
}

.status {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
}

.available {
    background: #E4F5E8;
    color: #26713B;
}

.unavailable {
    background: #FCE8E8;
    color: #B52B2B;
}

.action-edit {
    background: #EEE5D5;
    color: #203963;
    text-decoration: none;
    padding: 7px 12px;
    border-radius: 5px;
}

.action-delete {
    background: #FCE8E8;
    color: #B52B2B;
    padding: 7px 12px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-family: inherit;
}

.action-form {
    display: inline;
}

/* RESPONSIVE */

@media(max-width: 768px) {

    .navbar {
        padding: 20px 5%;
        flex-direction: column;
        gap: 15px;
    }

    .navbar h2 {
        font-size: 22px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full-width {
        grid-column: auto;
    }

    .table-heading {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .container {
        padding: 30px 4%;
    }

}

</style>

</head>

<body>

<!-- HEADER -->

<nav class="navbar">

    <h2>PARIS BAGUETTE</h2>

    <a href="dashboard.php">
        Back to Dashboard
    </a>

</nav>


<main class="container">

    <!-- PAGE TITLE -->

    <div class="page-heading">

        <h1>Manage Products</h1>

        <p>
            Add, edit, delete and manage your bakery products.
        </p>

    </div>


    <!-- MESSAGE -->

    <?php if ($message != ""): ?>

        <div class="message">
            <?= clean($message) ?>
        </div>

    <?php endif; ?>


    <!-- ADD / EDIT PRODUCT FORM -->

    <div class="form-card">

        <h2>
            <?= $editProduct ? 'Edit Product' : 'Add New Product' ?>
        </h2>

        <form method="POST" action="products.php">

            <input
                type="hidden"
                name="product_id"
                value="<?= clean($editProduct['product_id'] ?? 0) ?>"
            >

            <div class="form-grid">

                <div class="form-group">

                    <label>Product Name *</label>

                    <input
                        type="text"
                        name="product_name"
                        placeholder="Enter product name"
                        value="<?= clean($editProduct['product_name'] ?? '') ?>"
                        maxlength="150"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Category ID</label>

                    <input
                        type="number"
                        name="category_id"
                        placeholder="Enter category ID (optional)"
                        value="<?= clean($editProduct['category_id'] ?? '') ?>"
                    >

                </div>


                <div class="form-group">

                    <label>Price (RM) *</label>

                    <input
                        type="number"
                        name="price"
                        step="0.01"
                        min="0"
                        placeholder="Example: 13.90"
                        value="<?= clean($editProduct['price'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Stock Quantity *</label>

                    <input
                        type="number"
                        name="stock"
                        min="0"
                        placeholder="Enter available stock"
                        value="<?= clean($editProduct['stock'] ?? 0) ?>"
                        required
                    >

                </div>


                <div class="form-group full-width">

                    <label>Product Description</label>

                    <textarea
                        name="description"
                        placeholder="Enter product description"
                    ><?= clean($editProduct['description'] ?? '') ?></textarea>

                </div>


                <div class="form-group full-width">

                    <label>Product Image Path</label>

                    <input
                        type="text"
                        name="image"
                        placeholder="Example: images/croissant.jpg"
                        value="<?= clean($editProduct['image'] ?? '') ?>"
                    >

                    <small>
                        Enter an image path or image URL.
                    </small>

                </div>


                <div class="form-group">

                    <label>Product Status</label>

                    <select name="status">

                        <option value="available"
                            <?= ($editProduct['status'] ?? 'available') == 'available' ? 'selected' : '' ?>>
                            Available
                        </option>

                        <option value="unavailable"
                            <?= ($editProduct['status'] ?? '') == 'unavailable' ? 'selected' : '' ?>>
                            Unavailable
                        </option>

                    </select>

                </div>


                <div class="form-group full-width">

                    <button
                        type="submit"
                        name="save_product"
                        class="btn btn-primary"
                    >
                        <?= $editProduct ? 'Update Product' : 'Add Product' ?>
                    </button>

                    <?php if ($editProduct): ?>

                        <a href="products.php" class="btn btn-cancel">
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>


    <!-- PRODUCT LIST -->

    <div class="table-card">

        <div class="table-heading">

            <h2>Product List</h2>

            <span class="total-badge">
                <?= $totalProducts ?> Products
            </span>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if ($totalProducts > 0): ?>

                        <?php while ($product = $result->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= clean($product['product_id']) ?>
                                </td>


                                <td>

                                    <?php

                                    $imagePath = trim($product['image'] ?? '');

                                    if (
                                        $imagePath !== '' &&
                                        !preg_match('/^(https?:\/\/|\/)/i', $imagePath)
                                    ) {
                                        $imagePath = '../' . $imagePath;
                                    }

                                    ?>

                                    <?php if ($imagePath != '../'): ?>

                                        <img
                                            src="<?= clean($imagePath) ?>"
                                            class="product-image"
                                            alt="<?= clean($product['product_name']) ?>"
                                        >

                                    <?php else: ?>

                                        No Image

                                    <?php endif; ?>

                                </td>


                                <td>
                                    <strong>
                                        <?= clean($product['product_name']) ?>
                                    </strong>
                                </td>


                                <td>
                                    <?= clean($product['category_id'] ?? '-') ?>
                                </td>


                                <td>
                                    RM <?= number_format((float)$product['price'], 2) ?>
                                </td>


                                <td>
                                    <?= clean($product['stock'] ?? 0) ?>
                                </td>


                                <td>

                                    <span class="status <?= $product['status'] == 'available' ? 'available' : 'unavailable' ?>">

                                        <?= ucfirst(clean($product['status'])) ?>

                                    </span>

                                </td>


                                <td>

                                    <a
                                        href="products.php?edit=<?= (int)$product['product_id'] ?>"
                                        class="action-edit"
                                    >
                                        Edit
                                    </a>


                                    <form
                                        method="POST"
                                        action="products.php"
                                        class="action-form"
                                        onsubmit="return confirm('Are you sure you want to delete this product?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= (int)$product['product_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_product"
                                            class="action-delete"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="8" style="text-align:center;">
                                No products found.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

</body>
</html>
