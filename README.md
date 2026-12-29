# Bus ticketing

Online bus booking in PHP and MySQL. Customers pick a seat, pay with Paystack and get a PDF ticket with a QR code. Staff manage trips, sell at the counter and check passengers in.

## Run it with XAMPP

You need PHP 8.1 or newer. If the project has no `vendor` folder, install [Composer](https://getcomposer.org) and run `composer install` in the project folder first.

1. Put the project in `C:\xampp\htdocs\bus_ticketing`.
2. Start Apache and MySQL in the XAMPP control panel.
3. Open a command prompt in the project folder and run:

   ```
   C:\xampp\php\php.exe setup.php your-email@example.com
   ```

   This creates the `bus_ticketing` database with sample routes, buses and two weeks of trips, and prints your administrator password.
4. Open <http://localhost/bus_ticketing/public/>.

Fares, durations and buses are samples. Correct them under **Staff area**.

## Settings

Copy `config.example.php` to `config.php` and edit the copy. It holds the site name, database login, payment keys, seat hold time and refund rules. Git ignores `config.php`, so secrets stay out of the repository.

## Before taking real payments

1. Host the site over HTTPS, with the web root set to the `public` folder.
2. In `config.php`, set `app_url` to the public address, a database user with its own password, `payment_mode` to `paystack`, and `paystack_secret` to your key. Try your `sk_test_` key first.
3. In the Paystack dashboard, set the webhook URL to `https://your-site/paystack-webhook.php`.
4. Replace the sample buses, routes and trips.

Refunds are not sent automatically. The Refunds page lists what is owed; send the money, then mark it.

## Where things are

| Path | What it holds |
|---|---|
| `public/` | Pages customers open; `public/admin/` is the staff area |
| `src/bookings.php` | Seat holds, cancellations, refunds, trips |
| `src/payments.php` | Paystack and payment confirmation |
| `database/schema.sql` | Tables |
| `tests/run.php` | Checks for seat and money rules: `php tests/run.php` |

The font is Overpass, under the licence in `public/assets/overpass-LICENSE.txt`.
