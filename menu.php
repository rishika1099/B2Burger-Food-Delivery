<?php
require 'includes/app.php';
require 'includes/layout.php';

$categories = query('SELECT id, slug, name, image FROM categories ORDER BY id')->fetchAll();
$items = [];
foreach (query('SELECT id, category_id, name, price, image FROM menu_items WHERE available = 1 ORDER BY id') as $item) {
    $items[$item['category_id']][] = $item;
}
page_top('B2BURGER | MENU', 'menu.css', true, '<script src="cart.js" defer></script>');
?>
        <section class="container content-section1">
            <div class="shop-items1">
                <?php foreach ($categories as $category): ?>
                <div class="shop-item" id="<?= e($category['slug']) ?>">
                    <a href="#<?= e($category['slug']) ?>1"><img class="shop-item-image" src="images/<?= e($category['image']) ?>" alt="<?= e($category['name']) ?>"></a><br>
                    <b><span class="shop-item-title"><?= e($category['name']) ?></span></b>
                </div>
                <br>
                <?php endforeach ?>
            </div>
        </section>
        <br><br><br>
        <?php foreach ($categories as $category): ?>
        <section class="container content-section" id="<?= e($category['slug']) ?>1">
            <h2 class="headings"><?= e($category['name']) ?>:</h2><br>
            <div class="shop-items">
                <?php foreach ($items[$category['id']] ?? [] as $item): ?>
                <div class="shop-item" data-id="<?= $item['id'] ?>">
                    <span class="shop-item-title1"><?= e($item['name']) ?></span>
                    <img class="shop-item-image1" src="images/<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>">
                    <div class="shop-item-details1">
                        <span class="shop-item-price1">$<?= e($item['price']) ?></span>
                        <button class="btn btn-primary shop-item-button" type="button">ADD TO CART</button>
                    </div>
                </div>
                <?php endforeach ?>
            </div>
        </section>
        <br><br><br>
        <?php endforeach ?>
        <div class="container content-section" id="cart" data-saved="<?= e(json_encode((object) ($_SESSION['cart'] ?? []))) ?>">
            <div class="cart-row">
                <span class="cart-item cart-header cart-column">ITEM</span>
                <span class="cart-price cart-header cart-column">PRICE</span>
                <span class="cart-quantity cart-header cart-column">QUANTITY</span>
            </div>
            <div class="cart-items">
            </div>
            <div class="cart-total">
                <strong class="cart-total-title">Total</strong>
                <span class="cart-total-price">$0</span>
            </div>
            <form method="post" action="checkout.php" id="purchase-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cart">
                <input type="hidden" name="items">
                <button class="btn btn-primary btn-purchase" type="submit">PURCHASE</button>
            </form>
        </div>
<?php page_bottom();
