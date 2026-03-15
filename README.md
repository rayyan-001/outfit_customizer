# OutfitCraft – Online Outfit Customizer System
### Built with PHP + MySQL + Bootstrap 5 + HTML5 Canvas

---

## 📁 PROJECT FOLDER STRUCTURE

```
outfit-customizer/
│
├── .htaccess                    ← Apache security rules
├── config.php                   ← Database & app configuration
├── index.php                    ← Homepage
├── login.php                    ← User login
├── register.php                 ← User registration
├── logout.php                   ← Session destroy
├── product.php                  ← Product listing with filters
├── cart.php                     ← Shopping cart (AJAX-powered)
├── checkout.php                 ← Order placement
├── database.sql                 ← Full database schema + seed data
│
├── /admin/
│   ├── login.php                ← Admin authentication
│   ├── logout.php               ← Admin session destroy
│   ├── dashboard.php            ← Admin overview with stats
│   ├── manage_products.php      ← Add/Edit/Delete products
│   ├── manage_orders.php        ← View & update order status
│   ├── manage_users.php         ← Manage user accounts
│   ├── manage_categories.php    ← CRUD for categories
│   └── /includes/
│       ├── admin_header.php     ← Admin sidebar + topbar
│       └── admin_footer.php     ← Admin footer + scripts
│
├── /assets/
│   ├── /css/
│   │   ├── style.css            ← Main stylesheet (dark theme)
│   │   └── admin.css            ← Admin-specific styles
│   ├── /js/
│   │   ├── main.js              ← jQuery AJAX cart + UI helpers
│   │   └── customizer.js        ← HTML5 Canvas clothing designer
│   └── /images/                 ← Static images (placeholder)
│
├── /ajax/
│   ├── cart_add.php             ← AJAX add to cart
│   ├── cart_update.php          ← AJAX qty update
│   └── cart_remove.php          ← AJAX remove item
│
├── /includes/
│   ├── db.php                   ← PDO database connection (singleton)
│   ├── auth.php                 ← Session, CSRF, upload, helpers
│   ├── header.php               ← Public navbar + flash messages
│   └── footer.php               ← Footer + Bootstrap/jQuery scripts
│
├── /uploads/
│   ├── /logos/                  ← User-uploaded logos & previews
│   └── /products/               ← Admin-uploaded product images
│
└── /user/
    ├── dashboard.php            ← User home with stats
    ├── customize.php            ← 🎨 Canvas-based clothing designer
    ├── orders.php               ← Order history & detail view
    └── profile.php              ← Profile & password management
```

---

## ⚙️ INSTALLATION ON XAMPP

### Step 1 – Install XAMPP
Download from https://www.apachefriends.org  
Install and start **Apache** and **MySQL** from the XAMPP Control Panel.

### Step 2 – Copy Project Files
Copy the entire `outfit-customizer/` folder into:
```
C:\xampp\htdocs\outfit-customizer\
```

### Step 3 – Create the Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **New** in the left sidebar
3. Create a database named: `outfit_customizer` (UTF-8 Unicode)
4. Click the **Import** tab
5. Choose the file: `outfit-customizer/database.sql`
6. Click **Go** to import all tables and seed data

### Step 4 – Configure Database Connection
Open `config.php` and verify:
```php
define('DB_HOST',   'localhost');
define('DB_USER',   'root');       // XAMPP default
define('DB_PASS',   '');           // XAMPP default (empty)
define('DB_NAME',   'outfit_customizer');
define('APP_URL',   'http://localhost/outfit-customizer');
```
If your MySQL has a password, update `DB_PASS`.

### Step 5 – Set Folder Permissions
Make sure these folders are writable:
- `uploads/logos/`
- `uploads/products/`

In XAMPP on Windows this is usually automatic.  
On Linux/Mac: `chmod -R 755 uploads/`

### Step 6 – Access the Application

| URL | Purpose |
|-----|---------|
| `http://localhost/outfit-customizer/` | Homepage |
| `http://localhost/outfit-customizer/register.php` | Create account |
| `http://localhost/outfit-customizer/login.php` | User login |
| `http://localhost/outfit-customizer/admin/login.php` | Admin panel |

---

## 🔑 DEFAULT CREDENTIALS

### Admin Login
- **Email:** `admin@outfitcustomizer.com`
- **Password:** `password`

> ⚠️ Change the admin password immediately after first login!
> The seeded hash matches `password` (bcrypt). To change it:
> ```sql
> UPDATE admin SET password = '$2y$10$YOUR_NEW_HASH' WHERE id = 1;
> ```
> Generate a hash with PHP: `echo password_hash('YourNewPass', PASSWORD_BCRYPT);`

---

## ✨ FEATURE OVERVIEW

### User Features
- ✅ Register / Login / Logout with session auth
- ✅ Browse products with category filters & search
- ✅ **HTML5 Canvas Clothing Designer**
  - Real-time shirt/hoodie/jacket silhouette rendering
  - Color picker (swatches + custom hex)
  - Custom text with font, size, and color options
  - Drag-and-drop text positioning
  - Logo upload with drag-to-position + resize handle
  - Download preview as PNG
- ✅ AJAX shopping cart (add, update qty, remove)
- ✅ Checkout with shipping form
- ✅ Order history with detail view
- ✅ Profile + password management

### Admin Features
- ✅ Admin dashboard with live stats
- ✅ Product management (add/edit/delete/toggle status/upload image)
- ✅ Category management (CRUD)
- ✅ Order management (view details + update status)
- ✅ User management (view/ban/delete)

---

## 🔐 SECURITY FEATURES

| Feature | Implementation |
|---------|---------------|
| Password hashing | `password_hash()` with bcrypt cost 12 |
| SQL injection | PDO prepared statements throughout |
| XSS prevention | `htmlspecialchars()` on all output |
| CSRF protection | Token-per-session with `hash_equals()` |
| File upload validation | MIME type check + extension whitelist + size limit |
| PHP execution in uploads | `.htaccess` blocks `.php` in uploads folder |
| Session hijacking | `session_regenerate_id(true)` on login |
| Directory listing | `Options -Indexes` in `.htaccess` |

---

## 🗄️ DATABASE TABLES

| Table | Purpose |
|-------|---------|
| `admin` | Admin account(s) |
| `users` | Customer accounts |
| `categories` | Product categories |
| `products` | Clothing items with JSON color/size arrays |
| `customizations` | Saved design state (color, text, logo, canvas) |
| `cart` | Active shopping cart items |
| `orders` | Placed orders with shipping info |
| `order_items` | Line items per order |
| `uploads` | File upload audit log |

---

## 🛠️ TECH STACK SUMMARY

- **Backend:** PHP 8.x (PDO, sessions, file uploads)
- **Frontend:** HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons
- **JavaScript:** jQuery 3.7, HTML5 Canvas API
- **Database:** MySQL / MariaDB
- **Server:** Apache (XAMPP compatible)
- **Fonts:** Syne (display) + DM Sans (body) via Google Fonts

---

## 📝 TROUBLESHOOTING

**Database connection error:**  
→ Ensure XAMPP MySQL is running and credentials in `config.php` are correct.

**Upload not working:**  
→ Check `uploads/logos/` and `uploads/products/` exist and are writable.

**Blank page:**  
→ Enable PHP error display: set `display_errors = On` in `php.ini` or check `config.php`.

**Admin password not working:**  
→ The seeded hash is for `password`. Use phpmyadmin to update with a new bcrypt hash.

**Canvas not rendering:**  
→ Make sure `assets/js/customizer.js` is loading (check browser console).

---

## 📸 SCREENSHOTS DESCRIPTION (for documentation)

1. **Homepage** – Dark-themed hero with animated SVG shirt, category cards, featured products
2. **Product Listing** – Sidebar filters, product grid with color swatches, category badges
3. **Design Studio** – Split canvas / controls layout; real-time shirt/hoodie/jacket rendering
4. **Shopping Cart** – AJAX qty controls, order summary with free-shipping progress
5. **Checkout** – Shipping form, payment method selection, order summary sidebar
6. **User Dashboard** – Stats cards, recent orders table, quick action buttons
7. **Admin Dashboard** – Stat grid, recent orders table, top products list
8. **Admin Products** – Table with inline status toggle, add/edit form with image upload
9. **Admin Orders** – Filterable order list, detail view with status dropdown
10. **Admin Users** – User list with ban/delete controls
