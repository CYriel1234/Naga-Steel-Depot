# Naga Steel Depot (NSD)

A complete **E-Commerce Web Application** for a steel products supplier, built with **pure PHP 8 + MySQL (XAMPP)** — no frameworks, no Node.js, no Java.

It ships with a full customer storefront, an admin dashboard, role-based authentication, and an end-to-end commerce workflow:

> browse → cart → checkout → order → confirm → pay → deliver → complete

---

## 1. Requirements

| Component | Version |
|-----------|---------|
| XAMPP     | 8.x (Apache + MySQL/MariaDB + PHP 8.1+) |
| PHP       | 8.1 or newer (with PDO MySQL extension — enabled by default in XAMPP) |
| MySQL / MariaDB | 10.4+ (bundled with XAMPP) |
| Browser   | Any modern browser (Chrome, Edge, Firefox) |

No Composer, npm, or build step is required.

---

## 2. Installation

1. **Install XAMPP** and start **Apache** and **MySQL** from the XAMPP Control Panel.

2. **Copy the project** into the XAMPP web root:

   ```
   C:\xampp\htdocs\NAGA_STEEL_DEPOT
   ```

   (This project is already located at `C:\xampp1\htdocs\NAGA_STEEL_DEPOT` in this setup.)

3. **Import the database** — see the next section.

4. **Configure credentials (if needed)** — open `config/database.php` and set:

   ```php
   $DB_HOST = 'localhost';
   $DB_NAME = 'naga_steel_depot';
   $DB_USER = 'root';
   $DB_PASS = '';        // XAMPP default is an empty password
   ```

5. **Open the app** in your browser:

   ```
   http://localhost/NAGA_STEEL_DEPOT/
   ```

> The application auto-detects its own base URL, so it works from any folder
> name without further configuration.

---

## 3. Database Import

The schema and sample data are in a single SQL file:

```
database/naga_steel_depot.sql
```

### Option A — phpMyAdmin (recommended)

1. Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
2. Click the **Import** tab.
3. Choose the file `database/naga_steel_depot.sql` and click **Go**.

The script runs `DROP DATABASE IF EXISTS naga_steel_depot;` first, so it can be
re-imported at any time for a clean, repeatable install.

### Option B — Command line

```powershell
Get-Content -Raw -Encoding UTF8 .\database\naga_steel_depot.sql |
  & C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4
```

### What gets created

- **16 InnoDB tables:** `users`, `customers`, `administrators`, `categories`,
  `products`, `inventory`, `inventory_transactions`, `carts`, `cart_items`,
  `orders`, `order_items`, `quotations`, `quotation_items`, `payments`,
  `deliveries`, `notifications` — all with foreign keys, indexes and timestamps.
- **Sample data:** 3 users, 6 categories, 24 products, inventory rows and
  stock transactions.

---

## 4. Demo Accounts

| Role     | Email                         | Password      |
|----------|-------------------------------|---------------|
| Admin    | `admin@nagasteeldepot.com`    | `admin123`    |
| Customer | `juan@example.com`            | `customer123` |

> Change these credentials (and disable `APP_ENV = 'development'` in
> `config/config.php`) before any production use.

---

## 5. Project Structure

```
final_NSD/
├── index.php                 # Homepage (hero, categories, featured products)
├── products.php              # Product catalog (filter, sort, paginate)
├── product-details.php       # Single product + add to cart / quotation
├── cart.php                  # Shopping cart
├── checkout.php              # Checkout → creates order, deducts stock
├── quotation.php             # Request-for-quotation builder
│
├── auth/
│   ├── login.php             # Login (throttled)
│   ├── register.php          # Customer registration
│   └── logout.php
│
├── admin/                    # Admin dashboard (RBAC-protected)
│   ├── dashboard.php         # Stats, sales chart, alerts, quick actions
│   ├── products/             # Product & category management
│   ├── inventory/            # Stock levels & transactions
│   ├── orders/               # Order list, detail, printable invoice
│   ├── quotations/           # Quotation review & approval
│   ├── payments/             # Payment records
│   ├── deliveries/           # Delivery tracking
│   ├── customers/            # Customer list & profile
│   ├── reports/              # Reports + CSV export
│   ├── notifications.php
│   └── settings/
│
├── customer/                 # Customer portal
│   ├── profile.php
│   ├── orders.php / order-view.php
│   ├── tracking.php
│   ├── quotations.php / quotation-view.php
│   ├── payments.php
│   └── notifications.php
│
├── api/                      # JSON endpoints
│   ├── cart.php              # AJAX cart (add/update/remove/clear/summary)
│   └── search.php            # Live search suggestions
│
├── config/
│   ├── config.php            # App constants, BASE_URL, session, helpers
│   └── database.php          # PDO connection
│
├── includes/
│   ├── functions.php         # Helper library (auth, CSRF, money, stock, …)
│   ├── header.php / footer.php / navbar.php
│   ├── admin_header.php / admin_footer.php / sidebar.php
│   ├── auth_check.php        # require_login / require_admin / require_customer
│   └── product-card.php      # Reusable product card partial
│
├── assets/
│   ├── css/style.css         # Custom steel-blue theme
│   ├── js/main.js            # AJAX, live search, validation, UI helpers
│   └── images/               # Placeholder + favicon
│
└── database/
    └── naga_steel_depot.sql  # Full schema + sample data
```

---

## 6. Key Features

**Storefront**
- Live product search, category browsing, featured/latest products
- Product details with pricing, specifications and stock status
- AJAX shopping cart with live totals (VAT 12%, shipping rules)
- Guest-friendly browsing; checkout requires login

**Authentication & Security**
- Session-based auth with `password_hash()` / `password_verify()`
- Role-based access control (admin vs. customer)
- CSRF tokens on all state-changing forms
- Output escaping (`e()`) to prevent XSS
- Login brute-force throttling, session regeneration
- Prepared statements (PDO) throughout to prevent SQL injection
- Secure image-upload validation

**Commerce Workflow**
- Cart → checkout → order creation inside a DB transaction
- Row locking (`SELECT … FOR UPDATE`) + stock validation to prevent overselling
- Automatic inventory deduction with an audit trail (`inventory_transactions`)
- Quotation requests (customer) and approval (admin)
- Payments, deliveries and order status tracking

**Admin Dashboard**
- KPIs: sales, orders, customers, low-stock alerts
- Monthly sales chart, recent orders, recent transactions
- Full CRUD for products, categories and inventory
- Order management with printable invoices
- Reports with CSV export
- In-app notifications for admins and customers

---

## 7. Notes

- **Timezone:** `Asia/Manila` (set in `config/config.php`).
- **Currency:** Philippine Peso (`₱`).
- **Uploads:** product images are stored in `assets/uploads/products/`.
- Set `APP_ENV = 'production'` in `config/config.php` to hide PHP error output
  and disable verbose reporting.

---

© Naga Steel Depot — Academic / demonstration project.
