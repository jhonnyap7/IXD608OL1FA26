<?php

function print_p($v) {

    echo "<pre>", print_r($v), "</pre>";
}

function file_get_json($filename) {

    $file = file_get_contents($filename);

    return json_decode($file);
}

function makeConn() {

    $config = require __DIR__ . '/db_config.php';

    $conn = new mysqli(
        $config['host'],
        $config['username'],
        $config['password'],
        $config['database']
    );

    if ($conn->connect_error) {

        throw new RuntimeException(
            'Database connection failed.'
        );
    }

    $conn->set_charset('utf8mb4');

    return $conn;
}

function makeQuery($conn, $query) {

    $result = $conn->query($query);

    if ($result === false) {

        throw new RuntimeException(
            'Database query failed.'
        );
    }

    return $result;
}

function recommendedProducts($a) {

    require_once __DIR__ . '/../parts/templates.php';

    $productImages = [
        'current'  => 'img/store/sophea-current.png',
        'obsidian' => 'img/store/sophea-obsidian.png',
        'dune'     => 'img/store/sophea-dune.jpg',
        'verdant'  => 'img/store/sophea-verdant.jpg',
        'still'    => 'img/store/sophea-still.jpg',
        'vapor'    => 'img/store/sophea-vapor.jpg'
    ];

    $fallbackImage = 'img/store/sophea-candles.png';

    $products = [];

    foreach ($a as $product) {

        if (is_object($product)) {
            $product = (array) $product;
        }

        $productName = strtolower(
            trim((string) $product['name'])
        );

        $productName = preg_replace(
            '/^sophea\s+/',
            '',
            $productName
        );

        $product['image'] =
            $productImages[$productName]
            ?? (
                !empty($product['image'])
                    ? $product['image']
                    : $fallbackImage
            );

        $products[] = (object) $product;
    }

    if (empty($products)) {
        return '';
    }

    $output = '<div class="sophea-product-grid">';

    foreach ($products as $product) {

        $output .= productListTemplate($product);
    }

    $output .= '</div>';

    return $output;
}

function recommendedCategory($cat, $limit = 3) {

    $conn = makeConn();

    $limit = max(1, (int) $limit);

    $stmt = $conn->prepare(
        "SELECT *
         FROM products
         WHERE category = ?
         ORDER BY id DESC
         LIMIT ?"
    );

    $stmt->bind_param(
        "si",
        $cat,
        $limit
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $products = [];

    while ($row = $result->fetch_assoc()) {

        $products[] = $row;
    }

    $stmt->close();
    $conn->close();

    return recommendedProducts($products);
}

function recommendedSimilar($cat, $id, $limit = 3) {

    $conn = makeConn();

    $id = (int) $id;
    $limit = max(1, (int) $limit);

    $stmt = $conn->prepare(
        "SELECT *
         FROM products
         WHERE category = ?
         AND id != ?
         ORDER BY id DESC
         LIMIT ?"
    );

    $stmt->bind_param(
        "sii",
        $cat,
        $id,
        $limit
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $products = [];

    while ($row = $result->fetch_assoc()) {

        $products[] = $row;
    }

    $stmt->close();
    $conn->close();

    return recommendedProducts($products);
}