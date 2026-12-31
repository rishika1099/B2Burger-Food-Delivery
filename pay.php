<?php
require 'includes/app.php';
require 'includes/layout.php';

if (!user()) {
    redirect('login.php');
}
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($posted) {
    check_csrf();
}
$id = $posted ? field('order') : ($_GET['order'] ?? '');
$order = query(
    "SELECT * FROM orders WHERE id = ? AND user_id = ? AND payment_method = 'online' AND payment_status = 'pending'",
    [is_string($id) ? (int) $id : 0, user()['id']]
)->fetch();
if (!$order) {
    redirect('orders.php');
}
// The card is checked in the browser by pay.js. Its details are never sent here.
if ($posted) {
    query("UPDATE orders SET payment_status = 'paid' WHERE id = ?", [$order['id']]);
    $_SESSION['placed'] = $order['id'];
    redirect('orders.php');
}
$cards = [
    'visa' => 'Visa', 'mastercard' => 'Mastercard', 'amex' => 'American Express',
    'discover' => 'Discover', 'diners-club' => 'Diners Club', 'jcb' => 'JCB',
];
page_top('B2BURGER | PAYMENT', 'menu.css', false, '<link rel="stylesheet" href="orders.css"><script src="pay.js" defer></script>');
?>
        <main class="page pay">
            <h2 class="headings">PAYMENT:</h2>
            <p>Order #<?= $order['id'] ?></p>
            <p class="pay-total">$<?= e($order['total']) ?></p>
            <p class="notice error" id="card-error" role="alert" hidden></p>
            <noscript><p class="notice error">Turn on JavaScript to pay by card.</p></noscript>
            <?php /* The card inputs have no name, so the browser never sends them. */ ?>
            <form method="post" class="checkout-form" id="pay-form" novalidate autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="order" value="<?= $order['id'] ?>">
                <div class="card-logos">
                    <?php foreach ($cards as $brand => $label): ?>
                    <i class="fab fa-cc-<?= $brand ?>" data-brand="<?= $brand ?>" title="<?= $label ?>"></i>
                    <?php endforeach ?>
                    <span id="card-brand" role="status"></span>
                </div>
                <label for="card-number">Card number</label>
                <input id="card-number" type="text" inputmode="numeric" placeholder="1234 1234 1234 1234" autocomplete="off">
                <div class="address-row card-row">
                    <div>
                        <label for="card-expiry">Expiry date</label>
                        <input id="card-expiry" type="text" inputmode="numeric" placeholder="MM / YY" maxlength="7" autocomplete="off">
                    </div>
                    <div>
                        <label for="card-cvc">Security code</label>
                        <input id="card-cvc" type="text" inputmode="numeric" placeholder="CVC" maxlength="4" autocomplete="off">
                    </div>
                </div>
                <label for="card-name">Name on card</label>
                <input id="card-name" type="text" maxlength="100" autocomplete="off">
                <p class="hint">Test cards only, such as 4242 4242 4242 4242. No money is taken.</p>
                <button class="btn btn-purchase" id="pay-button" type="submit" disabled>PAY $<?= e($order['total']) ?></button>
            </form>
            <p><a href="orders.php">Pay later</a></p>
        </main>
<?php page_bottom();
