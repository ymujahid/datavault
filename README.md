![DataVault Preview](datavault.png)
# DataVault

DataVault is a PHP/MySQL subscription portal for monthly city data files. Users create an account, subscribe to city/type data plans through Stripe Checkout, and only see downloadable files that match their active subscriptions. Admins can upload monthly files, delete uploads, view customers, and review recurring revenue.

## Features

- Single-form public home page with sign in, create account, and forgot password modes.
- Subscriber dashboard showing subscribed and unsubscribed plans.
- Stripe Checkout subscription flow.
- File access gated by city, data type, and subscription start month.
- Admin authentication and first-admin setup page.
- Admin upload management for URL files and local attachments.
- Customer and revenue reporting for monthly, quarterly, and annual run-rate totals.
- Logo-based DataVault visual theme using `logo.png`.

## Requirements

- PHP 8.1 or newer.
- MySQL 8 or MariaDB 10.4 or newer.
- Composer.
- A web server such as Laragon, Apache, or Nginx.
- A Stripe account for subscription checkout.

## Project Structure

```text
admin/                 Admin login, dashboard, upload management
storage/uploads/       Local uploaded files, ignored by git
vendor/                Composer dependencies, ignored by git
config.php             Shared configuration, helpers, layout
database.sql           MySQL schema
index.php              Public auth home page
plans.php              Subscriber plans page
files.php              Subscriber file dashboard
checkout.php           Stripe Checkout session creation
success.php            Checkout success activation handler
webhook.php            Stripe webhook handler
styles.css             Shared app styling
logo.png               Product logo and favicon
```

## Environment Setup

Never commit real credentials. Copy the example file and fill in local values:

```bash
cp .env.example .env
```

On Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Required variables:

```env
DB_HOST=127.0.0.1
DB_NAME=datavault
DB_USER=root
DB_PASS=

BASE_URL=http://localhost/datavault

STRIPE_SECRET_KEY=sk_test_replace_me
STRIPE_WEBHOOK_SECRET=whsec_replace_me
```

`config.php` loads `.env` automatically. `.env` is ignored by git.

## Backend Setup

1. Install dependencies:

   ```bash
   composer install
   ```

2. Create the database:

   ```bash
   mysql -u root -p < database.sql
   ```

   Or open Laragon's database tool, create/import `database.sql`, then confirm the `.env` database values match your local database.

3. Make sure `storage/uploads/` is writable by your web server. The folder is required for admin local file attachments.

4. Create the first admin account:

   Open:

   ```text
   http://localhost/datavault/admin/setup.php
   ```

   This page disables itself after the first admin is created.

5. Sign in to the admin panel:

   ```text
   http://localhost/datavault/admin/login.php
   ```

## Frontend Setup

The frontend is server-rendered PHP with shared CSS.

- `index.php` is the default public home page.
- `styles.css` contains the DataVault theme, form styles, plan cards, tables, and responsive layout.
- `logo.png` is used as the top-left product mark and favicon.
- No frontend build step is required.

After placing the project in your web root, open:

```text
http://localhost/datavault/
```

The default view is the sign-in form. The create-account and forgot-password forms are available from links at the bottom of that form.

## Stripe Setup

1. Add your Stripe test secret key to `.env`:

   ```env
   STRIPE_SECRET_KEY=sk_test_...
   ```

2. Configure your local or deployed webhook endpoint in Stripe:

   ```text
   https://your-domain.example/webhook.php
   ```

   For local testing, use the Stripe CLI to forward events:

   ```bash
   stripe listen --forward-to http://localhost/datavault/webhook.php
   ```

3. Add the webhook signing secret to `.env`:

   ```env
   STRIPE_WEBHOOK_SECRET=whsec_...
   ```

4. Subscription activation is handled by both `success.php` and `webhook.php`. The webhook is the more reliable production path.

## Access Rules

Each subscription stores:

- User
- Plan ID
- City
- Data type access, either `A`, `B`, or `A,B`
- Monthly price
- Start month
- Status

Users can only see files where:

- The file city matches an active subscription.
- The file data type is included in the subscription.
- The file month is the subscription start month or later.

## Admin Workflow

Admins can:

- Upload one file per city/type/month by URL or local attachment.
- Replace an existing city/type/month upload by saving that same slot again.
- Delete uploaded files.
- View all registered users.
- View each customer's active subscriptions.
- View monthly, quarterly, and yearly recurring revenue totals.

## Git And Secrets

The repository intentionally ignores:

- `.env` and other local environment files.
- `vendor/`.
- `composer.phar`.
- Local uploaded files in `storage/uploads/`.
- Local `php.ini`.

Commit `composer.json` and `composer.lock`, then install dependencies with Composer after cloning.
