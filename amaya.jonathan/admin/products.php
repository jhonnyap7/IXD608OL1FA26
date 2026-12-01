<?php

require_once __DIR__ . '/../../php/auth.php';

sopheaRequireAdmin();

require_once __DIR__ . '/../../php/functions.php';

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$conn = makeConn();

$error = "";
$products = [];

$product = [
    "id" => "",
    "name" => "",
    "description" => "",
    "price" => "",
    "category" => "",
    "scent" => "",
    "size" => "",
    "image" => ""
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? null;

    if (!sopheaVerifyCsrf($token)) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST["action"] ?? "";

    if ($action === "create" || $action === "update") {

        $id = filter_var(
            $_POST["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $name = trim($_POST["name"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $price = trim($_POST["price"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $scent = trim($_POST["scent"] ?? "");
        $size = trim($_POST["size"] ?? "");
        $image = trim($_POST["image"] ?? "");

        $product = [
            "id" => $id ?: "",
            "name" => $name,
            "description" => $description,
            "price" => $price,
            "category" => $category,
            "scent" => $scent,
            "size" => $size,
            "image" => $image
        ];

        if (
            $name === "" ||
            $description === "" ||
            $category === "" ||
            !is_numeric($price) ||
            (float) $price < 0 ||
            strlen($name) > 128 ||
            strlen($category) > 64 ||
            strlen($scent) > 128 ||
            strlen($size) > 32 ||
            strlen($image) > 256
        ) {

            $error = "Please enter valid product information.";

        } elseif ($action === "update" && (!$id || $id < 1)) {

            $error = "Invalid product ID.";

        } else {

            $price = (float) $price;

            if ($action === "create") {

                $query = "
                    INSERT INTO products
                    (
                        name,
                        description,
                        price,
                        category,
                        scent,
                        size,
                        image
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ";

                $stmt = $conn->prepare($query);

                $stmt->bind_param(
                    "ssdssss",
                    $name,
                    $description,
                    $price,
                    $category,
                    $scent,
                    $size,
                    $image
                );

                $stmt->execute();
                $stmt->close();

                header("Location: products.php", true, 303);
                exit;
            }

            if ($action === "update") {

                $query = "
                    UPDATE products
                    SET
                        name = ?,
                        description = ?,
                        price = ?,
                        category = ?,
                        scent = ?,
                        size = ?,
                        image = ?
                    WHERE id = ?
                ";

                $stmt = $conn->prepare($query);

                $stmt->bind_param(
                    "ssdssssi",
                    $name,
                    $description,
                    $price,
                    $category,
                    $scent,
                    $size,
                    $image,
                    $id
                );

                $stmt->execute();
                $stmt->close();

                header("Location: products.php?id=" . $id, true, 303);
                exit;
            }
        }
    }

    if ($action === "delete") {

        $id = filter_var(
            $_POST["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id && $id > 0) {

            $stmt = $conn->prepare(
                "DELETE FROM products WHERE id = ?"
            );

            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            header("Location: products.php", true, 303);
            exit;

        } else {
            $error = "Invalid product ID.";
        }
    }
}

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (
    $id &&
    $_SERVER["REQUEST_METHOD"] !== "POST"
) {

    $stmt = $conn->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $product = $result->fetch_assoc();
    }

    $stmt->close();
}

$result = makeQuery(
    $conn,
    "SELECT * FROM products ORDER BY id ASC"
);

while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

$result->free();
$conn->close();

$isEditing = !empty($product["id"]);

$csrfToken = sopheaCsrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta name="robots" content="noindex, nofollow">

    <title>SOPHEA | Product Admin</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #F4EFE7;
            color: #24211D;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 14px;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .admin-header {
            background: #24211D;
            color: #F4EFE7;
            padding: 25px 40px;
        }

        .admin-header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 400;
            letter-spacing: 5px;
        }

        .admin-nav {
            margin-top: 15px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 25px;
        }

        .admin-nav a,
        .logout-button {
            color: #F4EFE7;
            font-family: inherit;
            font-size: 11px;
            font-weight: 400;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .admin-nav a:hover,
        .logout-button:hover {
            text-decoration: underline;
        }

        .logout-form {
            margin: 0;
        }

        .logout-button {
            padding: 0;
            border: none;
            background: none;
            cursor: pointer;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 50px 30px;
        }

        .page-title {
            font-family: Georgia, serif;
            font-size: 40px;
            font-weight: 400;
            margin: 0 0 10px;
        }

        .page-description {
            color: #77736F;
            margin-bottom: 35px;
        }

        .admin-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            align-items: start;
        }

        .card {
            background: #FFFFFF;
            border: 1px solid #DEDAD4;
            padding: 30px;
        }

        .card h2 {
            font-family: Georgia, serif;
            font-size: 26px;
            font-weight: 400;
            margin: 0 0 25px;
        }

        .product-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .product-list li {
            border-bottom: 1px solid #DEDAD4;
        }

        .product-list li:last-child {
            border-bottom: none;
        }

        .product-list a {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
        }

        .product-list a:hover {
            color: #78604C;
        }

        .product-price {
            color: #77736F;
            white-space: nowrap;
        }

        .form-control {
            margin-bottom: 20px;
        }

        .form-control label {
            display: block;
            margin-bottom: 8px;
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #77736F;
        }

        .form-control input,
        .form-control textarea {
            display: block;
            width: 100%;
            padding: 13px;
            border: 1px solid #DEDAD4;
            background: #F7F5F1;
            color: #24211D;
            font-family: inherit;
            font-size: 14px;
        }

        .form-control textarea {
            min-height: 110px;
            resize: vertical;
        }

        .form-control input:focus,
        .form-control textarea:focus {
            outline: 1px solid #78604C;
        }

        .button {
            display: inline-block;
            padding: 13px 24px;
            background: #24211D;
            border: 1px solid #24211D;
            color: #FFFFFF;
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
        }

        .button:hover {
            background: #78604C;
            border-color: #78604C;
        }

        .button-secondary {
            background: transparent;
            color: #24211D;
            border-color: #DEDAD4;
        }

        .button-secondary:hover {
            background: #F7F5F1;
            color: #24211D;
            border-color: #DEDAD4;
        }

        .button-delete {
            background: transparent;
            color: #A13B32;
            border-color: #A13B32;
        }

        .button-delete:hover {
            background: #A13B32;
            color: #FFFFFF;
            border-color: #A13B32;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .error {
            padding: 15px;
            margin-bottom: 25px;
            background: #FFF1F0;
            color: #A13B32;
        }

        @media (max-width: 768px) {

            .admin-grid {
                grid-template-columns: 1fr;
            }

            .container {
                padding: 35px 20px;
            }

            .card {
                padding: 25px;
            }

            .page-title {
                font-size: 32px;
            }
        }

    </style>

</head>

<body>

    <header class="admin-header">

        <h1>SOPHEA</h1>

        <nav class="admin-nav">

            <a href="index.php">
                Product Administration
            </a>

            <a href="products.php">
                Product List
            </a>

            <a href="products.php#product-form">
                Add New Product
            </a>

            <form
                class="logout-form"
                method="POST"
                action="logout.php"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escape($csrfToken) ?>"
                >

                <button
                    type="submit"
                    class="logout-button"
                >
                    Sign Out
                </button>

            </form>

        </nav>

    </header>

    <main class="container">

        <h1 class="page-title">
            Product Administration
        </h1>

        <p class="page-description">
            Manage the SOPHEA product collection.
        </p>

        <?php if ($error !== ""): ?>

            <div class="error">
                <?= escape($error) ?>
            </div>

        <?php endif; ?>

        <div class="admin-grid">

            <section class="card">

                <h2>Product List</h2>

                <ul class="product-list">

                    <?php foreach ($products as $item): ?>

                        <li>

                            <a href="products.php?id=<?= (int) $item["id"] ?>#product-form">

                                <span>
                                    <?= escape($item["name"]) ?>
                                </span>

                                <span class="product-price">
                                    $<?= number_format((float) $item["price"], 2) ?>
                                </span>

                            </a>

                        </li>

                    <?php endforeach; ?>

                </ul>

                <?php if (count($products) === 0): ?>

                    <p>No products found.</p>

                <?php endif; ?>

            </section>

            <section class="card" id="product-form">

                <h2>
                    <?= $isEditing ? "Edit Product" : "Add New Product" ?>
                </h2>

                <form
                    method="POST"
                    action="products.php<?= $isEditing ? '?id=' . (int) $product['id'] : '' ?>"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escape($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $isEditing ? 'update' : 'create' ?>"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= escape($product["id"]) ?>"
                    >

                    <div class="form-control">

                        <label for="name">
                            Product Name
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="128"
                            value="<?= escape($product["name"]) ?>"
                            required
                        >

                    </div>

                    <div class="form-control">

                        <label for="description">
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            required
                        ><?= escape($product["description"]) ?></textarea>

                    </div>

                    <div class="form-control">

                        <label for="price">
                            Price
                        </label>

                        <input
                            type="number"
                            id="price"
                            name="price"
                            step="0.01"
                            min="0"
                            value="<?= escape($product["price"]) ?>"
                            required
                        >

                    </div>

                    <div class="form-control">

                        <label for="category">
                            Category
                        </label>

                        <input
                            type="text"
                            id="category"
                            name="category"
                            maxlength="64"
                            value="<?= escape($product["category"]) ?>"
                            required
                        >

                    </div>

                    <div class="form-control">

                        <label for="scent">
                            Scent
                        </label>

                        <input
                            type="text"
                            id="scent"
                            name="scent"
                            maxlength="128"
                            value="<?= escape($product["scent"]) ?>"
                            required
                        >

                    </div>

                    <div class="form-control">

                        <label for="size">
                            Size
                        </label>

                        <input
                            type="text"
                            id="size"
                            name="size"
                            maxlength="32"
                            value="<?= escape($product["size"]) ?>"
                            required
                        >

                    </div>

                    <div class="form-control">

                        <label for="image">
                            Image Path
                        </label>

                        <input
                            type="text"
                            id="image"
                            name="image"
                            maxlength="256"
                            value="<?= escape($product["image"]) ?>"
                            placeholder="img/store/sophea-obsidian.png"
                        >

                    </div>

                    <div class="form-actions">

                        <button
                            type="submit"
                            class="button"
                        >
                            <?= $isEditing ? "Save Changes" : "Add Product" ?>
                        </button>

                        <?php if ($isEditing): ?>

                            <a
                                href="products.php#product-form"
                                class="button button-secondary"
                            >
                                Cancel
                            </a>

                        <?php endif; ?>

                    </div>

                </form>

                <?php if ($isEditing): ?>

                    <form
                        method="POST"
                        action="products.php"
                        onsubmit="return confirm('Delete this product?');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escape($csrfToken) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="delete"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $product["id"] ?>"
                        >

                        <div class="form-actions">

                            <button
                                type="submit"
                                class="button button-delete"
                            >
                                Delete Product
                            </button>

                        </div>

                    </form>

                <?php endif; ?>

            </section>

        </div>

    </main>

</body>
</html>