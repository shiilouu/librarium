# Librarium

Online bookstore with an inventory system for admins.
BSIT 3-1, Group 2: Web Development + Database Administration (COMP 018) final project.

- Customers browse and search books, log in, add to cart, check out, and track their orders.
- Admins manage books, categories, stock, orders, users, and see reports and low-stock alerts.

**Setup:** PHP website on Vercel, PostgreSQL database on Supabase.

## Read this first

Everything is in the **Final Project Guide PDF** (sent in the GC): your step, your branch name,
the names to use, and the database plan. Please follow the names exactly.

## How we work (one step at a time)

1. Wait until Shelo tags you in the GC. Only the person on the current step pushes code.
2. In GitHub Desktop, switch to `staging`, then Fetch and Pull.
3. Create your branch from `staging`, using the name in the guide (e.g. `lourd-admin-books`).
4. Build and test your step.
5. Push, then open a Pull Request into `staging`. Shelo reviews and merges.

Never push straight to `main` or `staging`, and never push passwords.

## Running it on your laptop

1. Clone the repo into XAMPP's `htdocs` folder.
2. Copy `config/config.local.example.php`, rename the copy to `config.local.php`,
   and fill in the **dev** database login Shelo sends you privately.
3. Turn on PostgreSQL in PHP: XAMPP > Apache > Config > php.ini, remove the `;` before
   `extension=pdo_pgsql` and `extension=pgsql`, then restart Apache.
4. Open http://localhost/librarium/health.php. It should say "Database connected."

## Team

| Name | Role |
|---|---|
| Shelo Resaba | Lead Dev |
| Neo | Data Admin 1 |
| Jersha | Data Admin 2 |
| Kimberly | Front-End 1 |
| Zeejay | Front-End 2 |
| Benedict | Back-End 1 |
| Lourd | Back-End 2 |
| Kenneth | Back-End 3 |
| Ace | Back-End 4 |
