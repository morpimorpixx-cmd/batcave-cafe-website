# Bat Cave Café build plan (2026-12-05)

Backup taken first: `../BACKUP_20261205/` (all files plus `menu_db.sql`).

## 1. Database and shared backend
- `lib/bootstrap.php`: session, DB connection, escaping, CSRF, login/admin checks, JSON helpers.
- `lib/domain.php`: prices, capacity and status rules, computed on the server.
- `database/migrate.php`: safe to re-run; upgrades an existing database and creates a fresh one.
- New: user roles, order/booking status, payment status and reference, owner of each record, menu items (price, sold-out, stock), events, message read state.
- `database/make_superadmin.php`: creates the one super admin from the terminal. No default password.
- `router.php`: stops the dev server from serving SQL, library and plan files.

## 2. Fix the five problems
1. Booking calendar defaults to the current month.
2. Reservation payment method saved as text.
3. Orders and bookings need login; price, payment and capacity checked on the server.
4. `password_hash`; old MD5 passwords are upgraded at next login.
5. CSRF tokens, no database errors shown to visitors, all output escaped.

## 3. Admin side (`admin/`)
Dashboard with daily and weekly sales, orders, reservations, payments (confirm by hand), messages,
menu and stock, events, users (reset password).

## 4. Customer features
My orders and bookings, cancel while pending, change password, printable receipt with queue number.

## 5. Design
Install Impeccable in this project only, telemetry off. Redesign customer and admin pages with one stylesheet.

## 6. Verify (done)
Run against a copy database (`menu_db_test`) so real data gets no test records.

## Not included
- **Email notices and self-service password reset**: need a mail server. Admins reset passwords instead.
- **Online payment gateway**: staff confirm GCash and card references by hand.

Opening hours (confirmed by the owner): daily, 1 PM to 1 AM.

## 7. Roles and abuse protection (added 2026-12-05)
- Staff sign in at `admin/login.php` (no registration). The public sign-in refuses staff accounts.
- One super admin. Only the super admin creates, disables and changes staff and admin accounts, with a temporary password that must be changed at first sign-in.
- Staff: handle orders, bookings, messages, mark paid, update stock. Admin adds refunds, prices, events, sales and customer password resets.
- Up to 3 pending orders and 3 pending bookings per account; a payment reference works once; unpaid pending orders expire after 30 minutes and bookings after 24 hours.
- Sign-in locks for 15 minutes after 5 wrong tries.
