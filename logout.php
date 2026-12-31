<?php
require 'includes/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $_SESSION = [];
    save_cart([]);
    session_regenerate_id(true);
}
redirect('index.php');
