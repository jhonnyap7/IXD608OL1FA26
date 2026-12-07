<?php
session_start();

require_once __DIR__ . '/php/functions.php';
require_once __DIR__ . '/php/cart_helpers.php';

// Convert older cart entries to the updated format.
sopheaNormalizeCart();

// Redirect if the shopping bag is empty.
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

// Load products and calculate the subtotal.
$cartProducts = [];
$subtotal = 0.0;
$databaseError = false;

try {
    [$cartProducts, $subtotal] = sopheaCartProducts();
} catch (Throwable $e) {
    error_log('Checkout error: ' . $e->getMessage());
    $databaseError = true;
}

// Demonstration shipping rules.
$shipping = $subtotal >= 75 ? 0.00 : 6.99;

// Generate a security token for checkout.
if (empty($_SESSION['checkout_csrf'])) {
    $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
}

function checkoutEscape($value) {
    return sopheaEscape($value);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <title>SOPHEA | Checkout</title>

    <?php include __DIR__ . '/parts/meta.php'; ?>

    <style>
        .sophea-checkout {
            max-width: 1000px;
            margin: 0 auto;
            padding: 80px 30px 120px;
        }

        .sophea-checkout h1 {
            font-family: Georgia, serif;
            font-size: 48px;
            font-weight: 400;
            text-align: center;
            color: #24211D;
        }

        .sophea-checkout-subtitle {
            text-align: center;
            color: #77736F;
            font-size: 13px;
            letter-spacing: 2px;
            margin-bottom: 65px;
        }

        .sophea-checkout-layout {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 60px;
        }

        .sophea-checkout h2 {
            font-family: Georgia, serif;
            font-size: 26px;
            font-weight: 400;
            margin-bottom: 30px;
        }

        .sophea-checkout label {
            display: block;
            font-size: 11px;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
            color: #24211D;
        }

        .sophea-checkout input:not([type="hidden"]),
        .sophea-checkout select {
            width: 100%;
            padding: 14px;
            margin-bottom: 25px;
            border: 1px solid #DEDAD4;
            background: #FFFFFF;
            box-sizing: border-box;
            font-size: 14px;
            color: #24211D;
            border-radius: 0;
        }

        .sophea-checkout input:focus,
        .sophea-checkout select:focus {
            outline: 1px solid #78604C;
            border-color: #78604C;
        }

        .sophea-checkout-summary {
            background: #E8E2D9;
            padding: 35px;
            align-self: start;
            min-width: 0;
        }

        .sophea-checkout-row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 18px 0;
            border-bottom: 1px solid #C9C1B7;
            font-size: 14px;
        }

        .sophea-checkout-row strong {
            white-space: nowrap;
        }

        .sophea-checkout-product-name {
            font-weight: 500;
            color: #24211D;
        }

        .sophea-checkout-product-option {
            display: block;
            font-size: 12px;
            color: #77736F;
            margin-top: 6px;
        }

        .sophea-checkout-costs {
            margin-top: 20px;
        }

        .sophea-checkout-cost-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            font-size: 14px;
        }

        .sophea-checkout-cost-row strong {
            white-space: nowrap;
        }

        .sophea-checkout-total {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            border-top: 1px solid #C9C1B7;
            padding-top: 25px;
            margin-top: 15px;
            font-size: 20px;
            font-weight: 600;
            color: #24211D;
        }

        .sophea-checkout-shipping-note {
            color: #78604C;
            font-size: 12px;
            line-height: 1.6;
            margin-top: 20px;
        }

        .sophea-checkout-button {
            display: block;
            width: 100%;
            padding: 18px;
            background: #24211D;
            color: #FFFFFF;
            border: none;
            cursor: pointer;
            letter-spacing: 2px;
            font-size: 11px;
            margin-top: 30px;
        }

        .sophea-checkout-button:hover {
            background: #78604C;
        }

        .sophea-checkout-note {
            color: #77736F;
            font-size: 12px;
            line-height: 1.7;
            margin-top: 25px;
        }

        .sophea-checkout-back {
            display: inline-block;
            margin-top: 30px;
            color: #24211D;
            text-decoration: none;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .sophea-checkout-layout {
                grid-template-columns: 1fr;
                gap: 35px;
            }

            .sophea-checkout h1 {
                font-size: 38px;
            }
        }

        @media (max-width: 480px) {
            .sophea-checkout {
                padding: 45px 20px 70px;
            }

            .sophea-checkout-summary {
                padding: 24px;
            }

            .sophea-checkout-subtitle {
                font-size: 11px;
                margin-bottom: 40px;
            }

            .sophea-checkout-total {
                font-size: 18px;
            }

            .sophea-checkout input:not([type="hidden"]),
            .sophea-checkout select {
                font-size: 16px;
            }
        }
    </style>

</head>

<body>

<?php include __DIR__ . '/parts/navbar.php'; ?>

<main class="sophea-checkout">

    <h1>Checkout</h1>

    <p class="sophea-checkout-subtitle">
        COMPLETE YOUR SOPHEA EXPERIENCE
    </p>

    <?php if ($databaseError || empty($cartProducts)): ?>

        <p>
            We couldn't load your order.
            Please return to your shopping bag.
        </p>

        <a href="cart.php" class="sophea-checkout-back">
            ← RETURN TO SHOPPING BAG
        </a>

    <?php else: ?>

        <div class="sophea-checkout-layout">

            <!-- CUSTOMER INFORMATION -->

            <section>

                <form
                    action="checkout_process.php"
                    method="POST"
                    id="checkout-form"
                >

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= checkoutEscape($_SESSION['checkout_csrf']) ?>"
                    >

                    <h2>Contact Information</h2>

                    <label for="customer_name">
                        FULL NAME
                    </label>

                    <input
                        type="text"
                        id="customer_name"
                        name="customer_name"
                        autocomplete="name"
                        required
                    >

                    <label for="customer_email">
                        EMAIL ADDRESS
                    </label>

                    <input
                        type="email"
                        id="customer_email"
                        name="customer_email"
                        autocomplete="email"
                        required
                    >

                    <h2>Shipping Information</h2>

                    <label for="address">
                        SHIPPING ADDRESS
                    </label>

                    <input
                        type="text"
                        id="address"
                        name="address"
                        autocomplete="street-address"
                        required
                    >

                    <label for="city">
                        CITY
                    </label>

                    <input
                        type="text"
                        id="city"
                        name="city"
                        autocomplete="address-level2"
                        required
                    >

                    <label for="state">
                        STATE
                    </label>

                    <select
                        id="state"
                        name="state"
                        autocomplete="address-level1"
                        required
                    >
                        <option value="">Select State</option>
                        <option value="AL">Alabama</option>
                        <option value="AK">Alaska</option>
                        <option value="AZ">Arizona</option>
                        <option value="AR">Arkansas</option>
                        <option value="CA">California</option>
                        <option value="CO">Colorado</option>
                        <option value="CT">Connecticut</option>
                        <option value="DE">Delaware</option>
                        <option value="DC">District of Columbia</option>
                        <option value="FL">Florida</option>
                        <option value="GA">Georgia</option>
                        <option value="HI">Hawaii</option>
                        <option value="ID">Idaho</option>
                        <option value="IL">Illinois</option>
                        <option value="IN">Indiana</option>
                        <option value="IA">Iowa</option>
                        <option value="KS">Kansas</option>
                        <option value="KY">Kentucky</option>
                        <option value="LA">Louisiana</option>
                        <option value="ME">Maine</option>
                        <option value="MD">Maryland</option>
                        <option value="MA">Massachusetts</option>
                        <option value="MI">Michigan</option>
                        <option value="MN">Minnesota</option>
                        <option value="MS">Mississippi</option>
                        <option value="MO">Missouri</option>
                        <option value="MT">Montana</option>
                        <option value="NE">Nebraska</option>
                        <option value="NV">Nevada</option>
                        <option value="NH">New Hampshire</option>
                        <option value="NJ">New Jersey</option>
                        <option value="NM">New Mexico</option>
                        <option value="NY">New York</option>
                        <option value="NC">North Carolina</option>
                        <option value="ND">North Dakota</option>
                        <option value="OH">Ohio</option>
                        <option value="OK">Oklahoma</option>
                        <option value="OR">Oregon</option>
                        <option value="PA">Pennsylvania</option>
                        <option value="RI">Rhode Island</option>
                        <option value="SC">South Carolina</option>
                        <option value="SD">South Dakota</option>
                        <option value="TN">Tennessee</option>
                        <option value="TX">Texas</option>
                        <option value="UT">Utah</option>
                        <option value="VT">Vermont</option>
                        <option value="VA">Virginia</option>
                        <option value="WA">Washington</option>
                        <option value="WV">West Virginia</option>
                        <option value="WI">Wisconsin</option>
                        <option value="WY">Wyoming</option>
                    </select>

                    <label for="zip">
                        ZIP CODE
                    </label>

                    <input
                        type="text"
                        id="zip"
                        name="zip"
                        autocomplete="postal-code"
                        inputmode="numeric"
                        maxlength="5"
                        pattern="[0-9]{5}"
                        title="Enter a five-digit ZIP code"
                        required
                    >

                    <button
                        type="submit"
                        class="sophea-checkout-button"
                    >
                        PLACE DEMO ORDER
                    </button>

                    <p class="sophea-checkout-note">
                        This is a demonstration checkout
                        created for an academic project.
                        No payment will be collected,
                        and no real order will be placed.
                    </p>

                </form>

                <a
                    href="cart.php"
                    class="sophea-checkout-back"
                >
                    ← RETURN TO SHOPPING BAG
                </a>

            </section>

            <!-- ORDER SUMMARY -->

            <aside class="sophea-checkout-summary">

                <h2>Order Summary</h2>

                <?php foreach ($cartProducts as $product): ?>

                    <div class="sophea-checkout-row">

                        <div>

                            <span class="sophea-checkout-product-name">
                                <?= checkoutEscape($product['name']) ?>
                            </span>

                            <span class="sophea-checkout-product-option">

                                <?= $product['packaging'] === 'gift'
                                    ? 'Gift Packaging'
                                    : 'Standard Packaging' ?>

                            </span>

                            <span class="sophea-checkout-product-option">
                                Quantity:
                                <?= (int) $product['quantity'] ?>
                            </span>

                        </div>

                        <strong>
                            $<?= number_format(
                                (float) $product['line_total'],
                                2
                            ) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

                <!-- COST BREAKDOWN -->

                <div
                    class="sophea-checkout-costs"
                    aria-live="polite"
                >

                    <div class="sophea-checkout-cost-row">

                        <span>Subtotal</span>

                        <strong>
                            $<?= number_format($subtotal, 2) ?>
                        </strong>

                    </div>

                    <div class="sophea-checkout-cost-row">

                        <span>Standard Shipping</span>

                        <strong id="shipping-amount">
                            <?= $shipping == 0
                                ? 'FREE'
                                : '$' . number_format($shipping, 2) ?>
                        </strong>

                    </div>

                    <div class="sophea-checkout-cost-row">

                        <span id="tax-label">
                            Estimated Tax
                        </span>

                        <strong id="tax-amount">
                            Pending
                        </strong>

                    </div>

                    <div class="sophea-checkout-total">

                        <span id="total-label">
                            Estimated Total
                        </span>

                        <strong id="order-total">
                            $<?= number_format(
                                $subtotal + $shipping,
                                2
                            ) ?>
                        </strong>

                    </div>

                </div>

                <!-- SHIPPING MESSAGE -->

                <?php if ($subtotal >= 75): ?>

                    <p class="sophea-checkout-shipping-note">
                        Your order qualifies for complimentary shipping.
                    </p>

                <?php else: ?>

                    <p class="sophea-checkout-shipping-note">
                        Complimentary shipping on orders of $75 or more.
                    </p>

                <?php endif; ?>

                <p
                    class="sophea-checkout-note"
                    id="tax-message"
                >
                    Select your state and enter your ZIP code
                    to calculate estimated sales tax.
                </p>

                <p class="sophea-checkout-note">
                    Shipping and tax amounts are simulated
                    for this academic demonstration.
                </p>

            </aside>

        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const subtotalCents = <?= (int) round($subtotal * 100) ?>;
                const shippingCents = <?= (int) round($shipping * 100) ?>;

                const stateInput = document.getElementById('state');
                const zipInput = document.getElementById('zip');

                const taxLabel = document.getElementById('tax-label');
                const taxAmount = document.getElementById('tax-amount');
                const orderTotal = document.getElementById('order-total');
                const taxMessage = document.getElementById('tax-message');

                function formatMoney(cents) {
                    return '$' + (cents / 100).toFixed(2);
                }

                function updateOrderSummary() {

                    const state = stateInput.value;
                    const zip = zipInput.value.trim();

                    const validZip = /^[0-9]{5}$/.test(zip);

                    if (!state || !validZip) {

                        taxLabel.textContent = 'Estimated Tax';
                        taxAmount.textContent = 'Pending';

                        orderTotal.textContent = formatMoney(
                            subtotalCents + shippingCents
                        );

                        taxMessage.textContent =
                            'Select your state and enter your ZIP code to calculate estimated sales tax.';

                        return;
                    }

                    // Academic demonstration tax rule.
                    // California base rate only.
                    const taxRate = state === 'CA' ? 0.0725 : 0;

                    const taxCents = Math.round(
                        subtotalCents * taxRate
                    );

                    const totalCents =
                        subtotalCents +
                        shippingCents +
                        taxCents;

                    taxLabel.textContent = state === 'CA'
                        ? 'Estimated Tax (7.25%)'
                        : 'Demo Tax';

                    taxAmount.textContent = formatMoney(taxCents);

                    orderTotal.textContent = formatMoney(totalCents);

                    if (state === 'CA') {

                        taxMessage.textContent =
                            'Estimated using the California base sales tax rate. Local taxes are not included.';

                    } else {

                        taxMessage.textContent =
                            'Tax outside California is not modeled in this demonstration.';

                    }
                }

                stateInput.addEventListener(
                    'change',
                    updateOrderSummary
                );

                zipInput.addEventListener(
                    'input',
                    updateOrderSummary
                );

                window.addEventListener(
                    'pageshow',
                    updateOrderSummary
                );

                updateOrderSummary();

            });
        </script>

    <?php endif; ?>

</main>

</body>
</html>