# Sales vs Purchase Dashboard

A PHP + MySQL analytics app for entering sales/purchase transactions and visualizing performance.

## Features

- Enter sales and purchase data
- KPI cards for sales, purchases, gross margin, and units sold
- Daily and monthly sales vs purchase trend charts
- Best-selling items chart
- Mobile-responsive layout and charts

## Tech stack

- PHP 8+
- MySQL 8+
- Chart.js 4

## Setup

1. Create the DB schema:

   ```bash
   mysql -u root -p < schema.sql
   ```

2. Configure DB env vars (optional defaults are in `db.php`):

   - `DB_HOST` (default `127.0.0.1`)
   - `DB_PORT` (default `3306`)
   - `DB_NAME` (default `sales_purchase_dashboard`)
   - `DB_USER` (default `root`)
   - `DB_PASSWORD` (default empty)

3. Run PHP built-in server:

   ```bash
   php -S 0.0.0.0:8000
   ```

4. Open `http://localhost:8000`.
