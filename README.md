# Kairos

[![tests](https://github.com/Silentt9879/kairos/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Silentt9879/kairos/actions/workflows/tests.yml)

*Pay every bill at the right moment.*

Kairos (καιρός) is the ancient Greek word for "the right moment". It's a small web app for
keeping track of recurring bills and subscriptions: what's due, what's paid and what's overdue.

**Live site: [kairosbills.up.railway.app](https://kairosbills.up.railway.app)**. Click **Try the demo**
to look around with example bills, no sign-up needed. It's on a free plan that sleeps when nobody is
using it, so the first page can be slow to load.

## Video guide

[![A guided tour of Kairos in six steps: start the demo, read the dashboard, add a bill, find a bill, mark a bill paid and check its payment history](docs/video/kairos-tutorial.gif)](docs/video/kairos-tutorial.mp4)

A 1½-minute tour of the live demo, step by step. For the full-quality version, click the animation or
download the [video (MP4, 5 MB)](docs/video/kairos-tutorial.mp4). The same six steps in writing:

1. **Start the demo.** Open the [live site](https://kairosbills.up.railway.app) and click
   **Try the demo**. There's no sign-up: you get your own copy with example bills, deleted after a day.
2. **Read your dashboard.** See what's due this month, what you've paid and what's left to pay.
   Overdue bills are in red, next to the bills due in the next 7 days. Scroll down to see what you
   paid each month and per category.
3. **Add a bill.** Click **Add bill**. Type the name, choose a category and enter the amount. Then set
   the due day and how many days before it you want a reminder email, and click **Save**.
4. **Find any bill.** The **Bills** page lists your bills by next due date, each marked overdue, due
   or paid. Search by name, or filter by category and status.
5. **Mark a bill paid.** Click **Mark paid**, and the bill's next due date moves on to the next month
   (or year). Paid a different amount? Open the bill, click **Mark paid** and type what you really
   paid and when.
6. **Check payment history.** A bill's page lists every payment with its date and amount, and the
   total paid. Marked one paid by mistake? Click **Undo** on the latest payment.

## Screenshots

| Home page | Dashboard |
| --- | --- |
| ![Home page with an example month of bills](docs/screenshots/home.png) | ![Dashboard with this month's totals, overdue and upcoming bills and a spending chart](docs/screenshots/dashboard.png) |
| **Bills** | **Payment history** |
| ![Bills list with due dates and paid, due and overdue statuses](docs/screenshots/bills.png) | ![A bill's page with its payment history and an Undo button](docs/screenshots/bill.png) |

## Features

- Sign up and sign in, with email verification, password reset, two-factor authentication and
  passkeys (from the Laravel Livewire starter kit)
- Add, edit and delete monthly or yearly bills in eight categories, or mark a bill inactive to
  stop tracking it and keep its payment history
- A bills list sorted by next due date (inactive bills last), with a paid, due or overdue
  status, a one-click **Mark paid** button, search, category and status filters, and the
  average monthly cost
- A page for each bill with its payment history and the total paid, where you can enter the
  real amount and date of a payment, or undo the latest one if it was a mistake
- A dashboard with this month's total, how much is paid and left to pay, overdue bills, bills
  due in the next 7 days, and the last 6 months of payments per month and per category
- Reminder emails from a daily scheduled command, a chosen number of days before each bill is
  due, and only one per bill per period
- A REST API with Sanctum tokens to list bills, add a bill and mark a bill paid, with tokens
  created and deleted on a settings page
- Users can only see, change and delete their own bills (a Laravel policy)
- A **Try the demo** button that gives each visitor their own account with example bills, deleted
  after a day by Laravel's `model:prune`

## How due dates work

The rules live in [`app/Models/Bill.php`](app/Models/Bill.php):

- A new bill starts from the first due date on or after the day it was added.
- After a payment, the next due date is in the period after the last paid one, so a missed
  bill stays overdue until it's paid.
- Only the latest payment can be undone, because the next due date is counted from it. Its
  period is then due again.
- A due day past the end of a month falls on the month's last day: the 31st becomes 28 February.
- Each bill can have only one payment per period, enforced by a unique index in the database.

## Tech stack

- PHP 8.4 and Laravel 13
- Livewire 4 with Flux UI, Tailwind CSS and Vite
- MariaDB (MySQL-compatible), with in-memory SQLite for tests
- Laravel Fortify for authentication and Laravel Sanctum for API tokens
- PHPUnit for tests, Pint for code style and PHPStan (Larastan) at level 7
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

To try it with sample data, click **Try the demo** on the home page. For a local account that
isn't deleted, run `php artisan db:seed` and sign in as `test@example.com` with the password
`password`. Don't seed a live site, because everyone can read that password here.

### Reminder emails

`php artisan bills:send-reminders` emails a reminder for each bill whose reminder window has
started. It's scheduled for 08:00 every day: run `php artisan schedule:work` to start the
scheduler locally, or run the command yourself. The emails are written to
`storage/logs/laravel.log`.

The live site's free hosting can't run a scheduler, so a daily GitHub Actions job
([`reminders.yml`](.github/workflows/reminders.yml)) calls `POST /api/reminders` instead, which runs
the same command. The job and the site share a secret token, `REMINDERS_TOKEN`. If an email fails,
the others are still sent, and the failed one is tried again on the next run.

## REST API

Every request needs a token. Sign in, open **Settings > API tokens**, create a token and copy
it: it's shown only once, and it works for 90 days. Send it in an `Authorization: Bearer` header.
Responses are JSON.

| Method and path | What it does |
| --- | --- |
| `GET /api/bills` | Your bills, soonest due first (inactive last), with the next due date and status |
| `POST /api/bills` | Adds a bill (the same fields and rules as the form); answers `201` |
| `POST /api/bills/{id}/payments` | Marks the bill's current period paid; answers `201`, or `422` if nothing is due |

```bash
# List your bills
curl http://localhost:8000/api/bills \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Add a bill
curl http://localhost:8000/api/bills \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name": "Home internet", "category": "internet", "amount": 129, "frequency": "monthly", "due_day": 20}'

# Mark bill 1 paid
curl -X POST http://localhost:8000/api/bills/1/payments \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

(In PowerShell, end the lines with a backtick instead of `\`, or put each command on one line.)

A bill looks like this:

```json
{
  "data": {
    "id": 1,
    "name": "Home internet",
    "category": "internet",
    "amount": "129.00",
    "frequency": "monthly",
    "due_day": 20,
    "due_month": null,
    "remind_days_before": 3,
    "notes": null,
    "is_active": true,
    "next_due_date": "2026-12-20",
    "status": "due"
  }
}
```

Without a valid token the API answers `401`, invalid data gets `422` with the errors,
another user's bill gets `403`, and more than 60 requests a minute get `429`.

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
- [`app/Http/Controllers/Api/SendRemindersController.php`](app/Http/Controllers/Api/SendRemindersController.php):
  the address the daily GitHub job calls
- [`routes/api.php`](routes/api.php), [`app/Http/Controllers/Api`](app/Http/Controllers/Api),
  [`app/Http/Resources`](app/Http/Resources) and [`app/Http/Requests`](app/Http/Requests): the REST API
- [`app/Livewire/Settings/ApiTokens.php`](app/Livewire/Settings/ApiTokens.php): creating and deleting API tokens
- [`app/Policies/BillPolicy.php`](app/Policies/BillPolicy.php): who can see and change a bill
- [`tests/Feature/Bills`](tests/Feature/Bills): tests for due dates, the list, the form and the bill page
- [`tests/Feature/Api`](tests/Feature/Api): tests for the REST API
