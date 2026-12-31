<?php
require 'includes/app.php';
require 'includes/layout.php';

if (!user()) {
    redirect('login.php');
}
$saved = $_SESSION['saved'] ?? '';
unset($_SESSION['saved']);

$error = '';
$form = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $hash = query('SELECT password_hash FROM users WHERE id = ?', [user()['id']])->fetchColumn();

    if (field('action') === 'details') {
        $form = [
            'name' => field('name'),
            'email' => strtolower(field('email')),
            'phone' => field('phone'),
            'address' => field('address'),
        ];
        $phone = clean_phone($form['phone']);
        // Email and phone are used to log in, so changing them needs the password.
        $login_changed = $form['email'] !== user()['email'] || $phone !== user()['phone'];
        $error = details_error($form['name'], $form['email'], $form['phone']);
        if (!$error && mb_strlen($form['address']) > 500) {
            $error = 'Use an address of up to 500 characters.';
        }
        if (!$error && $login_changed && !password_verify($current, $hash)) {
            $error = 'Enter your current password to change your email or phone.';
        }
        if (!$error) {
            try {
                query(
                    'UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?',
                    [$form['name'], $form['email'], $phone, $form['address'], user()['id']]
                );
                $_SESSION['saved'] = 'Your details have been saved.';
                redirect('profile.php');
            } catch (PDOException $e) {
                if (!is_duplicate($e)) {
                    throw $e;
                }
                $error = 'Another account already uses this email or phone.';
            }
        }
    } elseif (field('action') === 'password') {
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        if (!password_verify($current, $hash)) {
            $error = 'Your current password is wrong.';
        } elseif (!valid_password($new)) {
            $error = 'Use a password of 8 to 72 characters.';
        } else {
            query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_BCRYPT), user()['id']]);
            session_regenerate_id(true);
            $_SESSION['saved'] = 'Your password has been changed.';
            redirect('profile.php');
        }
    }
}
page_top('B2BURGER | MY ACCOUNT', 'menu.css', false, '<link rel="stylesheet" href="orders.css">');
?>
        <main class="page">
            <h2 class="headings">MY ACCOUNT:</h2>
            <?= demo_note() ?>
            <?php if ($saved): ?>
            <p class="notice" role="status"><?= e($saved) ?></p>
            <?php endif ?>
            <?php if ($error): ?>
            <p class="notice error" role="alert"><?= e($error) ?></p>
            <?php endif ?>
            <form method="post" class="checkout-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="details">
                <h3>Your details</h3>
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="<?= e($form['name']) ?>" required maxlength="100" autocomplete="name">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="<?= e($form['email']) ?>" required maxlength="190" autocomplete="email">
                <label for="phone">Phone</label>
                <input id="phone" type="tel" name="phone" value="<?= e($form['phone']) ?>" required autocomplete="tel">
                <label for="address">Delivery address (filled in for you at checkout)</label>
                <textarea id="address" name="address" rows="3" maxlength="500" autocomplete="street-address"><?= e($form['address']) ?></textarea>
                <label for="confirm">Current password (only needed to change your email or phone)</label>
                <input id="confirm" type="password" name="current_password" autocomplete="current-password">
                <button class="btn btn-purchase" type="submit">SAVE DETAILS</button>
            </form>
            <form method="post" class="checkout-form order">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <h3>Change password</h3>
                <label for="current">Current password</label>
                <input id="current" type="password" name="current_password" required autocomplete="current-password">
                <label for="new">New password (8 or more characters)</label>
                <input id="new" type="password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password">
                <button class="btn btn-purchase" type="submit">CHANGE PASSWORD</button>
            </form>
        </main>
<?php page_bottom();
