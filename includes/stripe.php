<?php
/**
 * Online payment on Stripe's own checkout page, in Stripe's test mode only.
 * Live keys are refused, so no real money can move.
 */
function stripe_key(): string
{
    $key = (require __DIR__ . '/config.php')['stripe_key'];
    return preg_match('/^(sk|rk)_test_/', $key) ? $key : '';
}

/** Calls the Stripe API. Returns null, and logs why, when it fails. */
function stripe(string $method, string $path, array $params = []): ?array
{
    $curl = curl_init((require __DIR__ . '/config.php')['stripe_api'] . '/v1/' . $path);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . stripe_key()],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ]);
    if ($params) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($params));
    }
    $body = curl_exec($curl);
    $data = is_string($body) ? json_decode($body, true) : null;
    if (curl_getinfo($curl, CURLINFO_HTTP_CODE) !== 200 || !is_array($data)) {
        error_log('B2Burger Stripe: ' . ($data['error']['message'] ?? curl_error($curl)));
        return null;
    }
    return $data;
}

function site_url(string $page): string
{
    global $https;
    $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return ($https ? 'https' : 'http') . "://{$_SERVER['HTTP_HOST']}$folder/$page";
}

/** Asks Stripe whether this order was paid, and records it. Returns the Stripe session. */
function check_payment(array $order): ?array
{
    if (!$order['stripe_session']) {
        return null;
    }
    $session = stripe('GET', 'checkout/sessions/' . rawurlencode($order['stripe_session']));
    if (($session['payment_status'] ?? '') === 'paid') {
        query("UPDATE orders SET payment_status = 'paid' WHERE id = ?", [$order['id']]);
    }
    return $session;
}

/** Sends the customer to Stripe to pay for an unpaid order. */
function start_payment(array $order): never
{
    // Reuse a page that is already open for this order, so it cannot be paid twice.
    $session = check_payment($order);
    if (($session['payment_status'] ?? '') === 'paid') {
        $_SESSION['placed'] = $order['id'];
        redirect('orders.php');
    }
    if ($order['stripe_session'] && $session === null) {
        $_SESSION['pay_error'] = true;
        redirect('orders.php');
    }
    if (($session['status'] ?? '') !== 'open') {
        $items = [];
        foreach (query('SELECT name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id', [$order['id']]) as $line) {
            $items[] = [
                'quantity' => $line['quantity'],
                'price_data' => [
                    'currency' => 'usd',
                    'unit_amount' => (int) round($line['unit_price'] * 100),
                    'product_data' => ['name' => $line['name']],
                ],
            ];
        }
        $session = stripe('POST', 'checkout/sessions', [
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'client_reference_id' => $order['id'],
            'line_items' => $items,
            'success_url' => site_url('pay.php?order=' . $order['id']),
            'cancel_url' => site_url('orders.php'),
        ]);
        if (!isset($session['id'], $session['url'])) {
            $_SESSION['pay_error'] = true;
            redirect('orders.php');
        }
        query('UPDATE orders SET stripe_session = ? WHERE id = ?', [$session['id'], $order['id']]);
    }
    redirect($session['url']);
}
