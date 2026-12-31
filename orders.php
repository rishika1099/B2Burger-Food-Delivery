<?php
require 'includes/app.php';
require 'includes/layout.php';
require 'includes/stripe.php';

if (!user()) {
    redirect('login.php');
}
$placed = $_SESSION['placed'] ?? null;
$pay_error = $_SESSION['pay_error'] ?? false;
unset($_SESSION['placed'], $_SESSION['pay_error']);

$orders = query('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [user()['id']])->fetchAll();
$lines = [];
$rows = query('SELECT i.* FROM order_items i JOIN orders o ON o.id = i.order_id WHERE o.user_id = ? ORDER BY i.id', [user()['id']]);
foreach ($rows as $row) {
    $lines[$row['order_id']][] = $row;
}
page_top('B2BURGER | ORDERS', 'menu.css', false, '<link rel="stylesheet" href="orders.css">');
?>
        <main class="page">
            <h2 class="headings">YOUR ORDERS:</h2>
            <?php if ($placed): ?>
            <p class="notice" role="status">Thank you for your purchase. Order #<?= e($placed) ?> has been placed.</p>
            <?php endif ?>
            <?php if ($pay_error): ?>
            <p class="notice error" role="alert">The payment page could not be opened. Your order is saved, so you can try again below.</p>
            <?php endif ?>
            <?php if (!$orders): ?>
            <p>No orders yet. <a href="menu.php">See the menu</a></p>
            <?php endif ?>
            <?php foreach ($orders as $order): ?>
            <section class="order">
                <h3>Order #<?= $order['id'] ?></h3>
                <p><?= e(date('j M Y, H:i', strtotime($order['created_at']))) ?>, <?= $order['payment_method'] === 'cod' ? 'cash on delivery' : ($order['payment_status'] === 'paid' ? 'paid online' : 'waiting for payment') ?></p>
                <p class="address">Deliver to: <?= e($order['address']) ?></p>
                <table class="order-lines">
                    <tr><th>ITEM</th><th>PRICE</th><th>QUANTITY</th><th>AMOUNT</th></tr>
                    <?php foreach ($lines[$order['id']] ?? [] as $line): ?>
                    <tr>
                        <td><?= e($line['name']) ?></td>
                        <td>$<?= e($line['unit_price']) ?></td>
                        <td><?= $line['quantity'] ?></td>
                        <td>$<?= number_format($line['unit_price'] * $line['quantity'], 2) ?></td>
                    </tr>
                    <?php endforeach ?>
                </table>
                <p class="order-total"><strong>Total</strong> $<?= e($order['total']) ?></p>
                <?php if ($order['payment_method'] === 'online' && $order['payment_status'] === 'pending'): ?>
                <form method="post" action="pay.php" class="checkout-form pay-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order" value="<?= $order['id'] ?>">
                    <button class="btn btn-purchase" type="submit">PAY NOW</button>
                </form>
                <?php endif ?>
            </section>
            <?php endforeach ?>
        </main>
<?php page_bottom();
