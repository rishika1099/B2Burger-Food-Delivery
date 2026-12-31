<?php
declare(strict_types=1);

const MAX_QUANTITY = 20;

require __DIR__ . '/address.php';

$https = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || !empty($_SERVER['HTTPS']);
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => $https,
    'use_strict_mode' => true,
]);

// The form token lives in its own cookie, not in the session, so a form that is
// already open still works after the server restarts or the session times out.
if (!is_string($_COOKIE['csrf'] ?? null) || !preg_match('/^[0-9a-f]{64}$/', $_COOKIE['csrf'])) {
    $_COOKIE['csrf'] = bin2hex(random_bytes(32));
    setcookie('csrf', $_COOKIE['csrf'], ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/config.php';
        try {
            $pdo = new PDO(
                "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
                $c['user'],
                $c['pass'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('B2Burger database: ' . $e->getMessage());
            http_response_code(503);
            exit('Cannot reach the database. Start MySQL, import schema.sql, and check includes/config.php.');
        }
    }
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $page): never
{
    header("Location: $page", true, 303);
    exit;
}

/** A text field from the submitted form, trimmed. Anything that is not text becomes ''. */
function field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . $_COOKIE['csrf'] . '">';
}

/** Rejects forms that did not come from this site. */
function check_csrf(): void
{
    if (!hash_equals($_COOKIE['csrf'], field('csrf'))) {
        http_response_code(400);
        exit('This form could not be checked. Make sure cookies are allowed, then <a href="' . e(basename($_SERVER['SCRIPT_NAME'])) . '">open the page again</a>.');
    }
}

function user(): ?array
{
    static $user = false;
    if ($user === false) {
        $id = $_SESSION['user_id'] ?? null;
        $user = $id ? (query('SELECT id, name, email, phone, street, unit, city, state, zip FROM users WHERE id = ?', [$id])->fetch() ?: null) : null;
    }
    return $user;
}

function log_in(int $id): never
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    unset($_SESSION['signed_up']);
    redirect(!cart() ? 'menu.php' : 'checkout.php');
}

/** Keeps digits only, so "98765 43210" and "9876543210" are the same phone. */
function clean_phone(string $phone): string
{
    return preg_replace('/\D/', '', $phone);
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^\d{10,15}$/', $phone);
}

function valid_password(string $password): bool
{
    return strlen($password) >= 8 && strlen($password) <= 72; // bcrypt ignores anything after 72 bytes
}

/** Checks shared by signup and My Account. Returns '' when everything is fine. */
function details_error(string $name, string $email, string $phone): string
{
    if ($name === '' || mb_strlen($name) > 100) {
        return 'Enter your name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        return 'Enter a valid email address.';
    }
    if (!valid_phone(clean_phone($phone))) {
        return 'Enter a phone number with 10 to 15 digits.';
    }
    return '';
}

/** True when a save failed because a UNIQUE column (email or phone) already has the value. */
function is_duplicate(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? 0) === 1062;
}

/** Turns {"item id": quantity} into a clean cart, dropping anything that makes no sense. */
function read_cart(string $json): array
{
    $cart = [];
    foreach ((array) json_decode($json, true) as $id => $quantity) {
        if (is_int($id) && $id > 0 && is_int($quantity) && $quantity > 0) {
            $cart[$id] = min($quantity, MAX_QUANTITY);
        }
    }
    return array_slice($cart, 0, 100, true);
}

/** The cart is a cookie shared with cart.js, so it survives reloads and server restarts. */
function cart(): array
{
    return is_string($_COOKIE['cart'] ?? null) ? read_cart($_COOKIE['cart']) : [];
}

function save_cart(array $cart): void
{
    global $https;
    $_COOKIE['cart'] = json_encode((object) $cart);
    setcookie('cart', $_COOKIE['cart'], ['expires' => $cart ? time() + 604800 : 1, 'path' => '/', 'samesite' => 'Lax', 'secure' => $https]);
}

/** Prices always come from the database, never from the browser. Money is added up in cents. */
function cart_lines(): array
{
    $cart = cart();
    if (!$cart) {
        return [[], '0.00'];
    }
    $marks = implode(',', array_fill(0, count($cart), '?'));
    $lines = query("SELECT id, name, price, image FROM menu_items WHERE available = 1 AND id IN ($marks) ORDER BY id", array_keys($cart))->fetchAll();
    $cents = 0;
    foreach ($lines as &$line) {
        $line['quantity'] = $cart[$line['id']];
        $cents += (int) round($line['price'] * 100) * $line['quantity'];
    }
    return [$lines, number_format($cents / 100, 2, '.', '')];
}
