-- B2Burger database. Import this file in phpMyAdmin, or run: mysql -u root < schema.sql
-- Safe to import again: it never drops tables or overwrites existing rows.

CREATE DATABASE IF NOT EXISTS b2burger CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE b2burger;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    phone         VARCHAR(15)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    street        VARCHAR(150) NOT NULL,
    unit          VARCHAR(50)  NOT NULL,
    city          VARCHAR(100) NOT NULL,
    state         CHAR(2)      NOT NULL,
    zip           VARCHAR(10)  NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug  VARCHAR(30)  NOT NULL UNIQUE,
    name  VARCHAR(50)  NOT NULL,
    image VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS menu_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name        VARCHAR(100) NOT NULL,
    price       DECIMAL(8,2) NOT NULL,
    image       VARCHAR(100) NOT NULL,
    available   TINYINT(1)   NOT NULL DEFAULT 1,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    address        VARCHAR(500) NOT NULL,
    phone          VARCHAR(15)  NOT NULL,
    payment_method ENUM('cod', 'online') NOT NULL,
    payment_status ENUM('pending', 'paid') NOT NULL,
    stripe_session VARCHAR(255) NULL,
    total          DECIMAL(10,2) NOT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Name and price are copied here so old orders stay correct when the menu changes.
CREATE TABLE IF NOT EXISTS order_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     INT UNSIGNED NOT NULL,
    menu_item_id INT UNSIGNED NOT NULL,
    name         VARCHAR(100) NOT NULL,
    unit_price   DECIMAL(8,2) NOT NULL,
    quantity     INT UNSIGNED NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (id, slug, name, image) VALUES
(1, 'burger', 'BURGERS', 'burger.jpg'),
(2, 'dessert', 'DESSERTS', 'desserts.jpg'),
(3, 'drink', 'DRINKS', 'drinks1.jpg'),
(4, 'sides', 'SIDES', 'sides.jpg');

INSERT IGNORE INTO menu_items (id, category_id, name, price, image) VALUES
(1, 1, 'Black Bean Burger', 12.99, 'alootikkiburger.jpg'),
(2, 1, 'Hamburger', 14.99, 'hamburger.jpg'),
(3, 1, 'Falafel Burger', 9.99, 'potatopattyburger.jpg'),
(4, 1, 'Cheese Burger', 9.99, 'veggieburger.jpg'),
(5, 1, 'Chicken Burger', 12.99, 'chickenburger.jpg'),
(6, 2, 'Chocolate Cake', 7.99, 'cake.jpg'),
(7, 2, 'Brownie', 4.99, 'brownie.jpg'),
(8, 2, 'Redvelvet Cupcake', 5.99, 'cupcake.jpg'),
(9, 2, 'Strawberry Icecream', 8.99, 'iceicream.jpg'),
(10, 2, 'Blue Berry Macaroons', 10.99, 'macaroon.jpg'),
(11, 3, 'Iced Coffee', 4.99, 'icecoffee.jpg'),
(12, 3, 'Coco Cola', 3.99, 'cococola.jpg'),
(13, 3, 'Lemon Iced Tea', 3.99, 'lemonicetea.jpg'),
(14, 3, 'Strawberry Shake', 7.99, 'strawberrymilkshake.jpg'),
(15, 3, 'Oreo Thick Shake', 9.99, 'Oreoshake.jpg'),
(16, 4, 'Chicken Nuggets', 8.99, 'chickennuggets.jpg'),
(17, 4, 'French Fries', 4.99, 'frenchfries.jpg'),
(18, 4, 'Garlic Bread', 5.99, 'garlicbread.jpg'),
(19, 4, 'Chicken Wings', 6.99, 'chickenwings.jpg'),
(20, 4, 'Potato Pops', 4.99, 'potatopops.jpg');
