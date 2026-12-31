<?php
require 'includes/app.php';
require 'includes/layout.php';
require 'includes/stripe.php';

$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($posted) {
    check_csrf();
}

// Step 1: the menu page sends the cart as {"item id": quantity}.
if ($posted && field('action') === 'cart') {
    $cart = [];
    foreach ((array) json_decode(field('items'), true) as $id => $quantity) {
        if (is_int($id) && $id > 0 && is_int($quantity) && $quantity > 0) {
            $cart[$id] = min($quantity, MAX_QUANTITY);
        }
    }
    $_SESSION['cart'] = array_slice($cart, 0, 100, true);
    redirect('checkout.php');
}

[$lines, $total] = cart_lines();
if (!$lines) {
    redirect('menu.php#cart');
}
if (!user()) {
    redirect('login.php');
}

// Step 2: the customer confirms the address and payment method.
$error = '';
$address = $posted ? posted_address() : user();
$phone = $posted ? field('phone') : user()['phone'];
$payment = field('payment') ?: 'cod';
$save_address = !$posted || field('save_address') === '1';
if ($posted) {
    if ($error = address_error($address)) {
        // Shown above the form.
    } elseif (!valid_phone(clean_phone($phone))) {
        $error = 'Enter a phone number with 10 to 15 digits.';
    } elseif (!in_array($payment, ['cod', 'online'], true)) {
        $error = 'Choose a payment method.';
    } elseif (field('total') !== $total) {
        $error = 'Your cart or its prices have changed. Check the new total before ordering.';
    } else {
        db()->beginTransaction();
        try {
            // Without a Stripe key there is no payment page, so online orders count as paid.
            $status = $payment === 'online' && !stripe_key() ? 'paid' : 'pending';
            query(
                'INSERT INTO orders (user_id, address, phone, payment_method, payment_status, total) VALUES (?, ?, ?, ?, ?, ?)',
                [user()['id'], format_address($address), clean_phone($phone), $payment, $status, $total]
            );
            $order = db()->lastInsertId();
            if ($save_address) {
                query(
                    'UPDATE users SET street = ?, unit = ?, city = ?, state = ?, zip = ? WHERE id = ?',
                    [...array_values($address), user()['id']]
                );
            }
            foreach ($lines as $line) {
                query(
                    'INSERT INTO order_items (order_id, menu_item_id, name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)',
                    [$order, $line['id'], $line['name'], $line['price'], $line['quantity']]
                );
            }
            db()->commit();
        } catch (Throwable $e) {
            db()->rollBack();
            throw $e;
        }
        unset($_SESSION['cart']);
        if ($payment === 'online' && $status === 'pending') {
            start_payment(['id' => $order, 'stripe_session' => null]);
        }
        $_SESSION['placed'] = $order;
        redirect('orders.php');
    }
}
page_top('B2BURGER | CHECKOUT', 'menu.css', false, '<link rel="stylesheet" href="orders.css">');
?>
        <main class="page">
            <h2 class="headings">CHECKOUT:</h2>
            <?php if ($error): ?>
            <p class="notice error" role="alert"><?= e($error) ?></p>
            <?php endif ?>
            <table class="order-lines">
                <tr><th>ITEM</th><th>PRICE</th><th>QUANTITY</th><th>AMOUNT</th></tr>
                <?php foreach ($lines as $line): ?>
                <tr>
                    <td><img class="cart-item-image" src="images/<?= e($line['image']) ?>" alt=""> <?= e($line['name']) ?></td>
                    <td>$<?= e($line['price']) ?></td>
                    <td><?= $line['quantity'] ?></td>
                    <td>$<?= number_format($line['price'] * $line['quantity'], 2) ?></td>
                </tr>
                <?php endforeach ?>
            </table>
            <p class="order-total"><strong>Total</strong> $<?= e($total) ?></p>
            <p><a href="menu.php#cart">Change cart</a></p>
            <form method="post" class="checkout-form">
                <?= csrf_field() ?>
                <input type="hidden" name="total" value="<?= e($total) ?>">
                <h3>Delivery address</h3>
                <?php address_inputs($address) ?>
                <label><input type="checkbox" name="save_address" value="1" <?= $save_address ? 'checked' : '' ?>> Save this address to my account</label>
                <label for="phone">Phone</label>
                <input id="phone" type="tel" name="phone" value="<?= e($phone) ?>" required autocomplete="tel">
                <fieldset>
                    <legend>Payment</legend>
                    <label><input type="radio" name="payment" value="cod" <?= $payment === 'cod' ? 'checked' : '' ?>> Cash on delivery</label>
                    <label><input type="radio" name="payment" value="online" <?= $payment === 'online' ? 'checked' : '' ?>> Pay online</label>
                </fieldset>
                <button class="btn btn-purchase" type="submit">PLACE ORDER</button>
            </form>
        </main>
<?php page_bottom();
