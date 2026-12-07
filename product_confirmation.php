<?php
session_start();

if (
    empty($_SESSION['demo_order_complete']) ||
    empty($_SESSION['demo_order'])
) {
    header('Location: product_list.php');
    exit;
}

$order = $_SESSION['demo_order'];

$subtotal = (float) $order['subtotal'];
$shipping = (float) $order['shipping'];
$taxRate = (float) $order['tax_rate'];
$tax = (float) $order['tax'];
$total = (float) $order['total'];

function confirmationEscape($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function confirmationMoney($value): string {
    return '$' . number_format((float) $value, 2);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <title>SOPHEA | Order Confirmation</title>

    <?php include __DIR__ . '/parts/meta.php'; ?>

    <style>

        .sophea-confirmation {
            max-width: 750px;
            margin: 0 auto;
            padding: 100px 30px 140px;
            text-align: center;
        }

        .sophea-confirmation-label {
            font-size: 11px;
            letter-spacing: 3px;
            color: #78604C;
            text-transform: uppercase;
            margin-bottom: 25px;
        }

        .sophea-confirmation h1 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(40px, 6vw, 64px);
            font-weight: 400;
            color: #24211D;
            margin-bottom: 25px;
        }

        .sophea-confirmation-message {
            max-width: 500px;
            margin: 0 auto 40px;
            font-size: 15px;
            line-height: 1.9;
            color: #77736F;
        }

        .sophea-confirmation-summary {
            max-width: 550px;
            margin: 45px auto;
            padding: 35px;
            background: #E8E2D9;
            text-align: left;
        }

        .sophea-confirmation-summary h2 {
            font-family: Georgia, serif;
            font-size: 25px;
            font-weight: 400;
            margin: 0 0 25px;
        }

        .sophea-confirmation-item {
            padding: 20px 0;
            border-bottom: 1px solid #C9C1B7;
        }

        .sophea-confirmation-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding: 12px 0;
            font-size: 14px;
        }

        .sophea-confirmation-row strong {
            flex-shrink: 0;
            white-space: nowrap;
        }

        .sophea-confirmation-option {
            display: block;
            color: #77736F;
            font-size: 12px;
            margin-top: 6px;
        }

        .sophea-confirmation-packaging {
            color: #78604C;
            font-size: 13px;
        }

        .sophea-confirmation-breakdown {
            margin-top: 15px;
        }

        .sophea-confirmation-total {
            font-size: 19px;
            font-weight: 700;
            margin-top: 15px;
            padding-top: 22px;
            border-top: 1px solid #C9C1B7;
            color: #24211D;
        }

        .sophea-confirmation-button {
            display: inline-block;
            padding: 17px 38px;
            background: #24211D;
            color: #FFFFFF;
            text-decoration: none;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-top: 15px;
        }

        .sophea-confirmation-button:hover {
            background: #78604C;
            color: #FFFFFF;
            text-decoration: none;
        }

        .sophea-confirmation-note {
            margin-top: 35px;
            font-size: 12px;
            color: #77736F;
            line-height: 1.8;
        }

        @media (max-width: 768px) {

            .sophea-confirmation {
                padding: 70px 20px 100px;
            }

            .sophea-confirmation-summary {
                padding: 25px;
            }
        }

        @media (max-width: 480px) {

            .sophea-confirmation {
                padding: 55px 16px 80px;
            }

            .sophea-confirmation-summary {
                padding: 22px 18px;
                margin: 35px auto;
            }

            .sophea-confirmation-summary h2 {
                font-size: 23px;
            }

            .sophea-confirmation-row {
                gap: 12px;
                font-size: 13px;
            }

            .sophea-confirmation-total {
                font-size: 17px;
            }

            .sophea-confirmation-button {
                max-width: 100%;
                padding: 17px 25px;
            }
        }

    </style>

</head>

<body>

<?php include __DIR__ . '/parts/navbar.php'; ?>

<main class="sophea-confirmation">

    <p class="sophea-confirmation-label">
        SOPHEA SPATIAL FRAGRANCE
    </p>

    <h1>Thank You</h1>

    <p class="sophea-confirmation-message">
        Your demonstration order has been completed successfully.

        <br><br>

        Thank you for exploring Sophea.
        Each fragrance is designed to bring intention,
        warmth, and atmosphere into everyday spaces.
    </p>

    <section class="sophea-confirmation-summary">

        <h2>Your Order Summary</h2>

        <?php foreach ($order['items'] as $product): ?>

            <?php
            $quantity = (int) $product['quantity'];
            $basePrice = (float) $product['base_price'];
            $lineTotal = (float) $product['line_total'];

            $candleTotal = round(
                $basePrice * $quantity,
                2
            );

            $packagingTotal = round(
                $lineTotal - $candleTotal,
                2
            );

            $isGift = $product['packaging'] === 'gift';
            ?>

            <div class="sophea-confirmation-item">

                <div class="sophea-confirmation-row">

                    <div>

                        <strong>
                            <?= confirmationEscape($product['name']) ?>
                        </strong>

                        <span class="sophea-confirmation-option">
                            Quantity: <?= $quantity ?>
                        </span>

                        <span class="sophea-confirmation-option">
                            <?= confirmationMoney($basePrice) ?> each
                        </span>

                    </div>

                    <strong>
                        <?= confirmationMoney($candleTotal) ?>
                    </strong>

                </div>

                <div class="sophea-confirmation-row sophea-confirmation-packaging">

                    <div>

                        <?php if ($isGift): ?>

                            Gift Packaging

                            <span class="sophea-confirmation-option">
                                <?= confirmationMoney(
                                    $quantity > 0
                                        ? $packagingTotal / $quantity
                                        : 0
                                ) ?>
                                × <?= $quantity ?>
                            </span>

                        <?php else: ?>

                            Standard Packaging

                        <?php endif; ?>

                    </div>

                    <strong>
                        <?= $isGift
                            ? confirmationMoney($packagingTotal)
                            : 'Included' ?>
                    </strong>

                </div>

            </div>

        <?php endforeach; ?>

        <div class="sophea-confirmation-breakdown">

            <div class="sophea-confirmation-row">

                <span>Subtotal</span>

                <strong>
                    <?= confirmationMoney($subtotal) ?>
                </strong>

            </div>

            <div class="sophea-confirmation-row">

                <span>Standard Shipping</span>

                <strong>
                    <?= $shipping == 0
                        ? 'FREE'
                        : confirmationMoney($shipping) ?>
                </strong>

            </div>

            <div class="sophea-confirmation-row">

                <span>
                    Estimated Tax
                    (<?= number_format($taxRate * 100, 2) ?>%)
                </span>

                <strong>
                    <?= confirmationMoney($tax) ?>
                </strong>

            </div>

        </div>

        <div class="sophea-confirmation-row sophea-confirmation-total">

            <span>Order Total</span>

            <strong>
                <?= confirmationMoney($total) ?>
            </strong>

        </div>

    </section>

    <a href="product_list.php"
       class="sophea-confirmation-button">

        CONTINUE SHOPPING

    </a>

    <p class="sophea-confirmation-note">

        This was a demonstration checkout for an academic project.
        No payment was collected, and no real order was placed.

    </p>

</main>

</body>
</html>