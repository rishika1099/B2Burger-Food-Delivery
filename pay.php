<?php
require 'includes/app.php';
require 'includes/stripe.php';

if (!user()) {
    redirect('login.php');
}
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($posted) {
    check_csrf();
}
$id = $posted ? field('order') : ($_GET['order'] ?? '');
$order = query(
    "SELECT * FROM orders WHERE id = ? AND user_id = ? AND payment_method = 'online'",
    [is_string($id) ? (int) $id : 0, user()['id']]
)->fetch();
if (!$order || $order['payment_status'] === 'paid' || !stripe_key()) {
    redirect('orders.php');
}
if ($posted) {
    start_payment($order); // the PAY NOW button
}
// Back from Stripe. The address in the browser proves nothing, so ask Stripe itself.
if ((check_payment($order)['payment_status'] ?? '') === 'paid') {
    $_SESSION['placed'] = $order['id'];
}
redirect('orders.php');
