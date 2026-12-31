<?php
require 'includes/app.php';
require 'includes/account.php';

if (user()) {
    redirect('menu.php');
}
$error = '';
$name = field('name');
$email = strtolower(field('email'));
$phone = field('phone');
$address = posted_address();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $error = details_error($name, $email, $phone) ?: address_error($address);
    if (!$error && !valid_password($password)) {
        $error = 'Use a password of 8 to 72 characters.';
    }
    if (!$error) {
        try {
            query(
                'INSERT INTO users (name, email, phone, password_hash, street, unit, city, state, zip) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$name, $email, clean_phone($phone), password_hash($password, PASSWORD_BCRYPT), ...array_values($address)]
            );
            $_SESSION['signed_up'] = $email;
            redirect('login.php');
        } catch (PDOException $e) {
            if (!is_duplicate($e)) {
                throw $e;
            }
            $error = 'An account with this email or phone already exists.';
        }
    }
}
account_top('SIGNUP', 'Create your account', $error);
?>
                <form method="post" class="grid">
                    <?= csrf_field() ?>
                    <div class="field half">
                        <span class="fa fa-user"></span>
                        <input type="text" name="name" value="<?= e($name) ?>" required maxlength="100" placeholder="Name" aria-label="Name" autocomplete="name">
                    </div>
                    <div class="field half">
                        <span class="fa fa-phone"></span>
                        <input type="tel" name="phone" value="<?= e($phone) ?>" required placeholder="Phone" aria-label="Phone" autocomplete="tel">
                    </div>
                    <div class="field half">
                        <span class="fa fa-envelope"></span>
                        <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" placeholder="Email" aria-label="Email" autocomplete="email">
                    </div>
                    <div class="field half">
                        <span class="fa fa-lock"></span>
                        <input type="password" name="password" class="pass-key" required minlength="8" maxlength="72" placeholder="Password (8 or more)" aria-label="Password" autocomplete="new-password">
                        <span class="show">SHOW</span>
                    </div>
                    <div class="field two-thirds">
                        <span class="fa fa-home"></span>
                        <input type="text" name="street" value="<?= e($address['street']) ?>" required maxlength="150" placeholder="Street address" aria-label="Street address" autocomplete="address-line1">
                    </div>
                    <div class="field third">
                        <span class="fa fa-building"></span>
                        <input type="text" name="unit" value="<?= e($address['unit']) ?>" maxlength="50" placeholder="Apt (optional)" aria-label="Apartment, suite or unit (optional)" autocomplete="address-line2">
                    </div>
                    <div class="field third">
                        <span class="fa fa-city"></span>
                        <input type="text" name="city" value="<?= e($address['city']) ?>" required maxlength="100" placeholder="City" aria-label="City" autocomplete="address-level2">
                    </div>
                    <div class="field third">
                        <span class="fa fa-flag"></span>
                        <select name="state" required aria-label="State" autocomplete="address-level1"><?= state_options($address['state']) ?></select>
                    </div>
                    <div class="field third">
                        <span class="fa fa-map-marker-alt"></span>
                        <input type="text" name="zip" value="<?= e($address['zip']) ?>" required pattern="\d{5}(-\d{4})?" title="A ZIP code like 10031" placeholder="ZIP code" aria-label="ZIP code" inputmode="numeric" autocomplete="postal-code">
                    </div>
                    <div class="field">
                        <input type="submit" value="SIGN UP">
                    </div>
                </form>
                <div class="signup space">
                    Already have an account?
                    <a href="login.php">Login</a>
                </div>
<?php account_bottom();
