<?php

require_once __DIR__ . '/../../php/auth.php';

sopheaRequireAdmin();

require_once __DIR__ . '/../../php/functions.php';

$products = [];
$error = '';

try {
    $conn = makeConn();

    $result = makeQuery(
        $conn,
        "SELECT id, name, price, category
         FROM products
         ORDER BY id ASC"
    );

    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }

    $result->free();
    $conn->close();

} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Unable to load products.';
}

function escapeAdmin($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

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

    <title>SOPHEA | Product Administration</title>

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

        .navbar {
            background: #24211D;
            color: #F4EFE7;
            padding: 25px 40px;
        }

        .navbar h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 400;
            letter-spacing: 5px;
        }

        .nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 30px;
            list-style: none;
            padding: 0;
            margin: 20px 0 0;
        }

        .nav a,
        .logout-button {
            color: #F4EFE7;
            font-family: inherit;
            font-size: 12px;
            font-weight: 400;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .nav a:hover,
        .logout-button:hover {
            text-decoration: underline;
        }

        .logout-form {
            margin: 0;
        }

        .logout-button {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 30px;
        }

        .page-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 38px;
            font-weight: 400;
            margin: 0 0 15px;
        }

        .page-description {
            color: #77736F;
            line-height: 1.8;
            margin-bottom: 35px;
        }

        .button {
            display: inline-block;
            padding: 14px 24px;
            background: #24211D;
            color: #FFFFFF;
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .button:hover {
            background: #78604C;
        }

        .product-section {
            background: #FFFFFF;
            border: 1px solid #DEDAD4;
            margin-top: 35px;
        }

        .section-heading {
            padding: 25px 30px;
            border-bottom: 1px solid #DEDAD4;
        }

        .section-heading h2 {
            font-family: Georgia, serif;
            font-size: 26px;
            font-weight: 400;
            margin: 0;
        }

        .product-list {
            list-style: none;
            padding: 0;
            margin: 0;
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
            align-items: center;
            gap: 20px;
            padding: 22px 30px;
        }

        .product-list a:hover {
            background: #FAF8F5;
        }

        .product-name {
            font-weight: 600;
        }

        .product-category {
            display: block;
            color: #77736F;
            font-size: 12px;
            margin-top: 5px;
        }

        .product-details {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .product-price {
            white-space: nowrap;
        }

        .edit-link {
            color: #78604C;
            font-size: 12px;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .message {
            padding: 20px 30px;
            color: #77736F;
        }

        .error {
            color: #A13B32;
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 25px 20px;
            }

            .nav {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .container {
                padding: 35px 20px;
            }

            .page-title {
                font-size: 30px;
            }

            .product-list a {
                padding: 20px;
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <header class="navbar">

        <h1>SOPHEA</h1>

        <nav>
            <ul class="nav">

                <li>
                    <a href="index.php">
                        Product Administration
                    </a>
                </li>

                <li>
                    <a href="products.php">
                        Product List
                    </a>
                </li>

                <li>
                    <a href="products.php#product-form">
                        Add New Product
                    </a>
                </li>

                <li>
                    <form
                        class="logout-form"
                        method="POST"
                        action="logout.php"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escapeAdmin($csrfToken) ?>"
                        >

                        <button
                            type="submit"
                            class="logout-button"
                        >
                            Sign Out
                        </button>
                    </form>
                </li>

            </ul>
        </nav>

    </header>

    <main class="container">

        <h1 class="page-title">
            Product Administration
        </h1>

        <p class="page-description">
            Manage products in the SOPHEA collection.
        </p>

        <a
            href="products.php#product-form"
            class="button"
        >
            Add New Product
        </a>

        <section class="product-section">

            <div class="section-heading">
                <h2>Product List</h2>
            </div>

            <?php if ($error !== ''): ?>

                <p class="message error">
                    <?= escapeAdmin($error) ?>
                </p>

            <?php elseif (empty($products)): ?>

                <p class="message">
                    No products found.
                </p>

            <?php else: ?>

                <ul class="product-list">

                    <?php foreach ($products as $product): ?>

                        <li>
                            <a href="products.php?id=<?= (int) $product['id'] ?>#product-form">

                                <div>
                                    <span class="product-name">
                                        <?= escapeAdmin($product['name']) ?>
                                    </span>

                                    <span class="product-category">
                                        <?= escapeAdmin($product['category']) ?>
                                    </span>
                                </div>

                                <div class="product-details">

                                    <span class="product-price">
                                        $<?= number_format(
                                            (float) $product['price'],
                                            2
                                        ) ?>
                                    </span>

                                    <span class="edit-link">
                                        Edit
                                    </span>

                                </div>

                            </a>
                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

        </section>

    </main>

</body>
</html>