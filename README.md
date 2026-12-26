# Pocket Billing

## Live Demo

- **Website:** [https://pocket-billing.site.je/](https://pocket-billing.site.je/)
- **Demo access password:** `wFXF9e8_pVbdZKseVq9rDc2y`
- **Stack:** Laravel 12, React 19, MySQL

This publicly accessible portfolio demo uses sample data. Please do not enter confidential, personal, or real business data. Demo records may be changed by other visitors.

A compact billing and inventory management application for a full-stack developer portfolio.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![React](https://img.shields.io/badge/React-19-20232A?logo=react&logoColor=61DAFB)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)

## Features

- Dashboard with today's sales, invoices, products and stock alerts.
- Product catalog with SKU, price, opening stock and low-stock thresholds; edit products and adjust stock.
- Billing cart with product selection, quantity controls and automatically calculated totals in INR.
- Laravel validates prices and stock on the server. Database transactions and row locks prevent overselling and partial stock deductions.
- Sales invoices retain the product name, SKU and price as they were at the time of purchase.
- Printable invoices, date-range sales reports, daily sales chart, invoice history and CSV export.
- Password-protected workspace, session authentication, CSRF protection and login rate limiting.
- Responsive React interface built with Vite.

## Architecture

React UI → Laravel JSON endpoints → Eloquent → MySQL

The Laravel application serves the React frontend and API from the same origin. Currency is stored as integer paise, avoiding floating-point pricing calculations in the backend. The database uses MySQL/InnoDB in normal operation; SQLite is used for automated feature tests.

## Local setup

Requirements: PHP 8.2+ with Composer and PHP extensions required by Laravel (including PDO MySQL and mbstring), Node.js 20+ and MySQL 8+.

1. Create a local MySQL database and a user with access to it. Example SQL:

       CREATE DATABASE pocket_billing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

2. From the project folder, run:

       cp .env.example .env
       composer install
       php artisan key:generate
       npm ci
       npm run build

3. Edit the private .env file with your local database host, username, password and name. Set BILLING_ACCESS_PASSWORD to a strong password you choose. Do not commit .env.
4. Run:

       php artisan migrate --seed
       php artisan serve

5. Open http://localhost:8000 and sign in using your configured access password.

To work on the frontend with hot reload, use npm run dev in a separate terminal while Laravel is running.

## Test

Run composer test after installing dependencies. Tests use an in-memory SQLite database and cover authentication, new products, stock adjustments, invoice totals, stock decrement, rollback on insufficient stock and reports. An optional continuous-integration workflow is included in the downloadable source archive; it is not enabled on this repository. The React production build and browser smoke test (with mocked API responses) passed. PHP source syntax was checked with a parser. The Laravel feature tests and MySQL integration have not been executed in the source-generation environment because PHP and MySQL were not installed there.

## Clone or download

Clone this repository to get the Laravel and React source files:

    git clone https://github.com/Thangaarun98/pocket-billing.git
    cd pocket-billing

Alternatively, download [the complete source archive](./pocket-billing-source.zip) and extract it before following local setup. The archive includes prebuilt frontend assets and an optional CI workflow. Never commit your private .env, vendor or node_modules directories.

## Free portfolio hosting: alwaysdata

alwaysdata advertises a personal-use free plan with HTTPS, PHP, SSH and a MySQL-compatible MariaDB database. Its published free plan currently includes 1 GB of disk and 256 MB of RAM. This is a suitable option to evaluate for a small portfolio demonstration, not a guaranteed production service for real businesses.

- Sign up at https://www.alwaysdata.com/en/laravel-hosting/
- In the administration interface, create a MySQL database and user, then record the actual database settings from the MySQL section.
- Use SSH or SFTP to upload the source to your account, e.g. /home/YOUR_ACCOUNT/pocket-billing. You may clone the new public GitHub repository after it has been published. Build frontend assets locally with npm ci and npm run build, and upload public/build to the same location (it is excluded from Git). Do not upload node_modules.
- Select a PHP version compatible with Laravel 12 (8.2+). Install Composer dependencies on the server with composer install --no-dev --optimize-autoloader or upload the vendor directory generated on a compatible environment.
- Copy .env.example to .env on the host. Set APP_ENV=production, APP_DEBUG=false, APP_URL to your HTTPS site address, SESSION_SECURE_COOKIE=true, the database settings from your account, and a strong BILLING_ACCESS_PASSWORD. Keep the file private.
- Run php artisan key:generate once for the new deployment, then php artisan migrate --seed --force for sample data. For later deployments, do not regenerate the application key or reseed unnecessarily.
- Configure a PHP website with its document root set to the project's public directory, not the project root. Ensure storage and bootstrap/cache are writable by the application.
- Run php artisan config:cache, then open your HTTPS URL and verify login, invoices, stock reduction and report export using sample data only.

References: [Laravel hosting](https://www.alwaysdata.com/en/laravel-hosting/), [pricing](https://www.alwaysdata.com/en/offers/), [SSH](https://help.alwaysdata.com/en/docs/web-hosting/remote-access/ssh/), [MariaDB / MySQL](https://help.alwaysdata.com/en/docs/web-hosting/databases/mariadb/).

## Scope

This is a portfolio MVP for a single administrator, not a full accounting or tax-compliant invoicing product. It does not implement GST, payment processing, multi-user permissions, refunds, audit trails or invoice cancellation. Use sample data only until the deployment, security and regulatory requirements have been reviewed. No confidential employer or client data is included.
