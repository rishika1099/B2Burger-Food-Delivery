<?php
require 'includes/app.php';
require 'includes/account.php';

if (user()) {
    redirect('menu.php');
}
$error = '';
$login = field('login');
$new = $_SESSION['signed_up'] ?? ''; // the email of an account made a moment ago
if ($login === '') {
    $login = $new;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $password = $_POST['password'] ?? '';
    $account = query('SELECT id, password_hash FROM users WHERE email = ? OR phone = ?', [strtolower($login), clean_phone($login)])->fetch();
    if ($account && is_string($password) && password_verify($password, $account['password_hash'])) {
        log_in((int) $account['id']);
    }
    $error = 'Wrong email, phone or password.';
}
account_top('LOGIN', 'Login to your account', $error, $new ? 'Account created. Log in to continue.' : '');
?>
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="field">
                        <span class="fa fa-user"></span>
                        <input type="text" name="login" value="<?= e($login) ?>" required placeholder="Email or Phone" autocomplete="username">
                    </div>
                    <div class="field space">
                        <span class="fa fa-lock"></span>
                        <input type="password" name="password" class="pass-key" required placeholder="Password" autocomplete="current-password">
                        <span class="show">SHOW</span>
                    </div>
                    <div class="pass">
                        <a href="#">Forgot Password?</a>
                    </div>
                    <div class="field">
                        <input type="submit" value="LOGIN">
                    </div>
                </form>
                <div class="login">
                    Or login with
                </div>
                <div class="links">
                    <div class="facebook">
                        <i class="fab fa-facebook-f"><span>Facebook</span></i>
                    </div>
                    <div class="instagram">
                        <i class="fab fa-instagram"><span>Instagram</span></i>
                    </div>
                </div>
                <div class="signup">
                    Don't have account?
                    <a href="signup.php">Signup Now</a>
                </div>
<?php account_bottom();
