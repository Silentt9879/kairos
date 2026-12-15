# Kairos

*Pay every bill at the right moment.*

Kairos (καιρός) is the ancient Greek word for "the right moment". It's a small web app for
keeping track of recurring bills and subscriptions: what's due, what's paid and what's overdue.

## Features

- Sign up and sign in, with email verification, password reset, two-factor authentication and
  passkeys (from the Laravel Livewire starter kit)
- Add and edit monthly or yearly bills in eight categories, or mark a bill inactive to stop
  tracking it
- A bills list sorted by next due date, with a paid, due or overdue status and a one-click
  **Mark paid** button
- A page for each bill with its payment history and the total paid
- A dashboard with this month's total, how much is paid and left to pay, overdue bills, bills
  due in the next 7 days and a 6-month chart of payments
- Reminder emails from a daily scheduled command, a chosen number of days before each bill is
  due, and only one per bill per period
- Users can only see and change their own bills (a Laravel policy)

### Coming next

- A REST API with Sanctum tokens to list bills, add a bill and mark a bill paid

## How due dates work

The rules live in [`app/Models/Bill.php`](app/Models/Bill.php):

- A new bill starts from the first due date on or after the day it was added.
- After a payment, the next due date is in the period after the last paid one, so a missed
  bill stays overdue until it's paid.
- A due day past the end of a month falls on the month's last day: the 31st becomes 28 February.
- Each bill can have only one payment per period, enforced by a unique index in the database.

## Tech stack

- PHP 8.4 and Laravel 13
- Livewire 4 with Flux UI, Tailwind CSS and Vite
- MariaDB (MySQL-compatible), with in-memory SQLite for tests
- Laravel Fortify for authentication
- Pest for tests, Pint for code style and PHPStan (Larastan) at level 7
- GitHub Actions runs the style check, static analysis and tests on every push

## Running it locally

You need PHP 8.4, Composer, Node.js and MariaDB or MySQL.

1. Create a database and a database user for the app.
2. Install the app:

   ```bash
   git clone https://github.com/Silentt9879/kairos.git
   cd kairos
   composer install
   npm install
   copy .env.example .env
   php artisan key:generate
   ```

   (On macOS or Linux, use `cp` instead of `copy`.)
3. Put your database name, user and password in `.env` (`DB_DATABASE`, `DB_USERNAME`,
   `DB_PASSWORD`).
4. Create the tables and start the app:

   ```bash
   php artisan migrate
   composer run dev
   ```

5. Open http://localhost:8000 and register an account. Emails, such as the verification link,
   are written to `storage/logs/laravel.log`.

To try it with sample data instead, run `php artisan db:seed` on an empty database and sign in
as `test@example.com` with the password `password`.

### Reminder emails

`php artisan bills:send-reminders` emails a reminder for each bill whose reminder window has
started. It's scheduled for 08:00 every day: run `php artisan schedule:work` to start the
scheduler locally, or run the command yourself. The emails are written to
`storage/logs/laravel.log`.

## Tests

```bash
php artisan test   # feature tests
composer test      # code style, static analysis and tests
```

## Where to look

- [`app/Models`](app/Models): `Bill` (due dates and status), `Payment` and `User`
- [`app/Livewire/Bills`](app/Livewire/Bills): the bills list, the add/edit form and the bill page
- [`app/Livewire/Dashboard.php`](app/Livewire/Dashboard.php): this month's totals and the chart data
- [`app/Console/Commands/SendBillReminders.php`](app/Console/Commands/SendBillReminders.php) and
  [`app/Notifications/BillDueReminder.php`](app/Notifications/BillDueReminder.php): the reminder emails
- [`app/Policies/BillPolicy.php`](app/Policies/BillPolicy.php): who can see and change a bill
- [`tests/Feature/Bills`](tests/Feature/Bills): tests for due dates, the list, the form and the bill page
