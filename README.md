# B2Burger: Online Food Delivery System

A burger restaurant website where customers browse a menu, fill a cart, create an account and place orders. HTML, CSS and JavaScript in front, PHP and MySQL behind.

## What is original and what is new

- **Original:** the front end (home, menu with cart, login design) is a mini project made at VIT Vellore, recreated from the project report.
- **New work, added in December 2026:** the whole backend. Accounts, the database menu, checkout, saved orders and `schema.sql` were not part of the original submission. The food pictures and the redrawn logo are also new.

## Features

- Sign up, then log in with an email or phone number. Passwords are stored as bcrypt hashes.
- 20 menu items in four categories, read from the database
- Cart with quantities from 1 to 20, kept if you have to log in at checkout
- US delivery address, saved at signup and filled in at checkout
- Cash on delivery, or a practice card payment page that detects the card type
- My Account page to edit name, email, phone, saved address and password. Changing the email, phone or password needs the current password.
- Order history that only the customer who ordered can see
- Prices and totals are calculated on the server. Forms carry a CSRF token and all queries use prepared statements.

## Run it with XAMPP

1. Copy this folder into `htdocs` as `B2Burger`.
2. Start Apache and MySQL.
3. In phpMyAdmin, import `schema.sql`. It creates the `b2burger` database and the menu.
4. Open http://localhost/B2Burger/

If you imported an older `schema.sql`, delete the `b2burger` database in phpMyAdmin and import again. This erases local accounts and orders.

The defaults in `includes/config.php` match a fresh XAMPP install (user `root`, no password). To change them, edit that file or set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS`.

## Online payment

`pay.php` is a practice payment page. It recognizes Visa, Mastercard, American Express, Discover, Diners Club and JCB as the number is typed, and checks the number, expiry date and security code. The card details stay in the browser: they are never sent to the server or saved. No money moves, and only the card networks' published test numbers are accepted:

- `4242 4242 4242 4242` (Visa), `5555 5555 5555 4444` (Mastercard), `3782 822463 10005` (American Express), `6011 1111 1111 1117` (Discover), `3056 9300 0902 0004` (Diners Club), `3566 0020 2036 0505` (JCB)
- `4000 0000 0000 0002` shows a declined card
- Use any future expiry date, and any security code of 3 digits (4 for American Express)

## Hosted demo

`Dockerfile` and `start.sh` run Apache and MariaDB in one container for Render's free plan. That plan has no permanent disk, so accounts and orders are erased whenever the container restarts.

## Database

`users`, `categories`, `menu_items`, `orders` and `order_items`. Each order line keeps the name and price at the time of ordering, so later menu changes do not alter old orders.

## Limits

The layout is designed for a desktop window about 1520px wide. The home page also adapts to phones; the menu page is best on a desktop. The icons and login fonts need an internet connection.

## Image credits

The photos are from Unsplash, under the [Unsplash License](https://unsplash.com/license), except the menu banner (`Menu.jpg`) and login background, which come from the original project and belong to their photographers. The 20 menu items were cut out and placed on the same wooden table, also an Unsplash photo. The macaroons were recoloured to look like blueberry. The home photo is mirrored and cropped.

- `alootikkiburger.jpg`: https://images.unsplash.com/photo-1767065703793-7012f5fced19
- `brownie.jpg`: https://images.unsplash.com/photo-1605190557072-1fe6a230ee65
- `burger.jpg`: https://images.unsplash.com/photo-1551782450-a2132b4ba21d
- `cake.jpg`: https://images.unsplash.com/photo-1606890737304-57a1ca8a5b62
- `chickenburger.jpg`: https://images.unsplash.com/photo-1637710847214-f91d99669e18
- `chickennuggets.jpg`: https://images.unsplash.com/photo-1627662055487-551888db3aa8
- `chickenwings.jpg`: https://images.unsplash.com/photo-1637273484026-11d51fb64024
- `cococola.jpg`: https://images.unsplash.com/photo-1629654613528-5d0a2e4166de
- `cupcake.jpg`: https://images.unsplash.com/photo-1614707267537-b85aaf00c4b7
- `frenchfries.jpg`: https://images.unsplash.com/photo-1630384060421-cb20d0e0649d
- `garlicbread.jpg`: https://images.unsplash.com/photo-1619535860434-ba1d8fa12536
- `hamburger.jpg`: https://images.unsplash.com/photo-1611309454921-16cef3438ee0
- `Homepage2.jpg`: https://images.unsplash.com/photo-1610614991969-ceeb293e7ff5
- `icecoffee.jpg`: https://images.unsplash.com/photo-1642647391072-6a2416f048e5
- `iceicream.jpg`: https://images.unsplash.com/photo-1724805053611-54c999f9c70c
- `lemonicetea.jpg`: https://images.unsplash.com/photo-1556679343-c7306c1976bc
- `macaroon.jpg`: https://images.unsplash.com/photo-1680814774075-f810a763df78
- `Oreoshake.jpg`: https://images.unsplash.com/photo-1572490122747-3968b75cc699
- `potatopattyburger.jpg`: https://images.unsplash.com/photo-1520073201527-6b044ba2ca9f
- `potatopops.jpg`: https://images.unsplash.com/photo-1690642109209-18176b898182
- `sides.jpg`: https://images.unsplash.com/photo-1709164632728-8a943456dd0a
- `strawberrymilkshake.jpg`: https://images.unsplash.com/photo-1611928237590-087afc90c6fd
- `veggieburger.jpg`: https://images.unsplash.com/photo-1603064752734-4c48eff53d05
- `desserts.jpg`: https://images.unsplash.com/photo-1605807646983-377bc5a76493
- `drinks1.jpg`: https://images.unsplash.com/photo-1556679343-c7306c1976bc
- Wooden table: https://images.unsplash.com/photo-1659259396550-c34facca2277
