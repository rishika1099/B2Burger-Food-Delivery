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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $error = details_error($name, $email, $phone);
    if (!$error && !valid_password($password)) {
        $error = 'Use a password of 8 to 72 characters.';
    }
    if (!$error) {
        try {
            query(
                'INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)',
                [$name, $email, clean_phone($phone), password_hash($password, PASSWORD_BCRYPT)]
            );
            log_in((int) db()->lastInsertId());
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
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="field">
                        <span class="fa fa-user"></span>
                        <input type="text" name="name" value="<?= e($name) ?>" required maxlength="100" placeholder="Name" autocomplete="name">
                    </div>
                    <div class="field space">
                        <span class="fa fa-envelope"></span>
                        <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" placeholder="Email" autocomplete="email">
                    </div>
                    <div class="field space">
                        <span class="fa fa-phone"></span>
                        <input type="tel" name="phone" value="<?= e($phone) ?>" required placeholder="Phone" autocomplete="tel">
                    </div>
                    <div class="field space">
                        <span class="fa fa-lock"></span>
                        <input type="password" name="password" class="pass-key" required minlength="8" maxlength="72" placeholder="Password (8 or more)" autocomplete="new-password">
                        <span class="show">SHOW</span>
                    </div>
                    <div class="field space">
                        <input type="submit" value="SIGN UP">
                    </div>
                </form>
                <div class="signup space">
                    Already have an account?
                    <a href="login.php">Login</a>
                </div>
<?php account_bottom();
