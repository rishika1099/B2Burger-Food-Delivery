<?php
function page_top(string $title, string $css, bool $cart = false, string $head = ''): void
{ ?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title><?= e($title) ?></title>
        <meta name="description" content="B2Burger online food delivery">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="<?= $css ?>">
        <?= $head ?>

        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.0.8/css/all.css">
        <link rel="icon" href="images/burger-icon.svg" type="image/svg+xml">
    </head>
    <body>
        <header class="main-header">
            <nav class="main-nav nav">
                <img src="images/B2BLOGO.svg" style="float:left" width="130" alt="B2Burger">
                <a href="index.php">HOME</a>
                <a href="menu.php">MENU</a>
                <?php if (user()): ?>
                <form method="post" action="logout.php" style="float:right">
                    <?= csrf_field() ?>
                    <button class="nav-button" type="submit">LOGOUT</button>
                </form>
                <a href="orders.php" style="float:right">ORDERS</a>
                <a href="profile.php" style="float:right">ACCOUNT</a>
                <?php else: ?>
                <a href="login.php" style="float:right">LOGIN</a>
                <?php endif ?>
                <?php if ($cart): ?>
                <a href="#cart" style="float:right">CART</a>
                <?php endif ?>
            </nav>
        </header>
<?php }

function page_bottom(): void
{ ?>
        <footer class="main-footer">
            <div class="container main-footer-container">
                <div class="row">
                    <div class="col-md-4">
                        <i class="fas fa-phone">  (980)-777-7777</i>
                    </div>
                    <div class="col-md-4">
                        <i class="fas fa-envelope-open">  contact@b2burger.com.np</i>
                    </div>
                    <div class="col-md-4">
                        <div class="social">
                            <a href="https://www.twitter.com" target="_blank"><i class="fab fa-twitter"></i></a>
                            <a href="https://www.facebook.com" target="_blank"><i class="fab fa-facebook"></i></a>
                            <a href="https://www.instagram.com" target="_blank"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
                <div class="container main-footer-copyright" style="text-align:center">
                    Copyright &copy; B2BURGER
                </div>
            </div>
        </footer>
    </body>
</html>
<?php }
