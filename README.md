# Klan Legacy

Website and staff system for Klan Legacy, a restaurant in Masaka, Uganda. Customers order food for delivery or pickup and book tables without an account. Staff run each order from confirmation to kitchen, rider and cash hand-in.

It is plain PHP with MySQL or MariaDB: no framework, no Composer packages and no build step.

![Fried tilapia with chips, tomato, onion and lime](assets/images/restaurant-hero.jpg)

## What it does

**Customers**

- Browse the menu, with sizes, sides, extras, photos and sold-out dishes.
- Order for delivery or pickup. For delivery, they drop a pin on a map and the fee is worked out from the distance.
- Pay in cash, or pay to the restaurant's MoMo merchant code and enter the transaction ID.
- Follow the order on a private tracking link, and cancel it until staff confirm it.
- Request a table for 1 to 10 guests. Requests that would exceed the seat limit are refused, counting each booking as two hours.

**Staff** log in at `/staff/`. Each role sees only its own pages:

| Role | Pages |
| --- | --- |
| `owner` | Orders, phone orders, bookings, menu, end-of-day report, settings and staff logins |
| `cashier` | Orders, phone orders, bookings |
| `kitchen` | Cooking queue, sold-out switches, portions left |
| `rider` | Assigned deliveries and cash held |

The orders, kitchen and rider pages check for changes every 15 seconds and can play an alert sound.

## How an order moves

```mermaid
flowchart LR
    Placed -->|cashier confirms| Confirmed
    Confirmed -->|kitchen starts| Preparing
    Preparing -->|kitchen finishes| Ready
    Ready -->|cashier assigns rider| Out[Out for delivery]
    Out -->|rider| Delivered
    Ready -->|customer picks up| Collected
```

- The owner can do everything the cashier does. Orders that staff enter for a customer start at `Confirmed`.
- Staff can cancel, with a reason, up to `Ready`. Customers can cancel only while the order is `Placed`.
- Tracked portions go down when an order is confirmed and go back up if it is then cancelled.
- After a cash delivery, the rider is shown as holding the money until the cashier marks it handed in.

## Set up

You need PHP 8.1 or newer with `pdo_mysql` and `mbstring`, and MySQL or MariaDB. Add `gd` if you want to upload dish photos. These steps were checked with PHP 8.3 and MariaDB.

1. Get the code.

   ```bash
   git clone https://github.com/RahmanJumong/Klan_Legacy.git
   cd Klan_Legacy
   ```

2. Create an empty database called `klan_legacy` and a user that can access it.

3. Import the SQL files **in this order**. In phpMyAdmin, import them one at a time. Run each file once: stages 3, 4 and 5 fail if repeated.

   ```bash
   for f in database.sql database_stage2.sql database_stage3.sql database_stage4.sql database_stage5.sql database_stage6.sql; do
     mysql -u YOUR_USER -pYOUR_PASSWORD klan_legacy < "$f" || break
   done
   ```

   This also adds four sample dishes.

4. Create `config.php` in the project folder. Git ignores it.

   ```php
   <?php
   return [
       'host' => '127.0.0.1',
       'name' => 'klan_legacy',
       'user' => 'YOUR_USER',
       'pass' => 'YOUR_PASSWORD',
   ];
   ```

   On a live server, save it as `klan_config.php` in the folder **above** the project instead, outside the web root. That file is used first if both exist.

5. Create the first owner login. The script prints an SQL statement; run it on the database.

   ```bash
   php tools/make_admin.php USERNAME PASSWORD
   ```

6. Start the site, then open <http://localhost:8000>, or <http://localhost:8000/staff/> for staff.

   ```bash
   php -S localhost:8000
   ```

## Before going live

- In **Settings**, replace the sample MoMo code (`000000`) and check the map position, delivery fees, hours, seats and contact details. Add the other staff logins there too.
- Delivery fees are `km:fee` pairs. `2:2000,5:4000,10:7000` means UGX 2,000 up to 2 km, 4,000 up to 5 km and 7,000 up to 10 km, which is also the limit. Distance is the straight line plus 30%, not the actual road route.
- Fill in the text still in `[square brackets]`: the About text in Settings, and parts of `terms.php` and `privacy.php`.
- Use HTTPS. Browsers block the "Use my location" button without it.
- Let the web server write to `assets/images/dishes/` so photo uploads work.
- `.htaccess` blocks downloads of the `.sql` files on Apache only. On another server, add an equivalent rule.

## Project layout

| Path | Purpose |
| --- | --- |
| `index.php`, `menu.php`, `about.php`, `contact.php`, `terms.php`, `privacy.php` | Public pages |
| `order.php`, `track.php` | Checkout and order tracking |
| `book.php` | Table bookings |
| `staff/` | Staff pages; `auth.php` holds the role checks and shared helpers |
| `includes/site.php` | Session, settings and helper functions used on every page |
| `includes/header.php`, `includes/footer.php` | Public page layout |
| `db.php` | Database connection |
| `database*.sql` | Database tables and sample data |
| `assets/` | CSS, JavaScript and images |
| `tools/make_admin.php` | Creates an owner login |
| `admin_login.php`, `admin_dashboard.php` | Redirects from the old admin addresses |
| `reservation_details.php`, `update_reservations.php`, `styleup.css` | Left from the earlier admin area; nothing in the current site links to them |

The map uses Leaflet from cdnjs and OpenStreetMap tiles, and the public pages use Google Fonts, so these need an internet connection.

## Known limitations

- **Logging out can fail on some servers.** `admin_logout.php` starts with a blank line, so when PHP's `output_buffering` is off, the user stays logged in. Removing that line fixes it. `update_reservations.php` has the same blank line.
- **MoMo payments are checked by hand.** The site stores the transaction ID but does not verify it, so check that the money arrived before confirming an order.
- **Some of the original requirements are not built.** `Restaurant app requirements.docx` also describes dine-in orders, a waiter role, in-app mobile money, an "Arrived" status and sending orders after a lost connection.
- There are no automated tests.
