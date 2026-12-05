# The Malvar Bat Cave Café

A PHP and MySQL website for ordering from the menu and booking the study room, with a staff side for handling orders, reservations and payments.

## What you need

- [XAMPP](https://www.apachefriends.org/) with PHP 8 (Apache and MySQL)
- Windows. The commands below assume XAMPP is installed in `C:\xampp`.

## Run it

1. Download this repository (**Code > Download ZIP**, or `git clone`).
2. Put the folder in `C:\xampp\htdocs` and name it `BatCave`.
3. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
4. Open PowerShell and create the database:

   ```powershell
   cd C:\xampp\htdocs\BatCave
   C:\xampp\php\php.exe database\migrate.php
   ```

5. Create your super admin. Replace `myadmin` with a username of your own. You will be asked for a password of at least 12 characters, which shows on screen as you type.

   ```powershell
   C:\xampp\php\php.exe database\make_superadmin.php myadmin
   ```

6. Open the site:

   | Who | Address |
   |---|---|
   | Customer | http://localhost/BatCave/ |
   | Staff and admin | http://localhost/BatCave/admin/login.php |

If you already have a database called `menu_db`, back it up first: step 4 changes it.

## If MySQL will not start

Another MySQL may be using port 3306. Run these in two terminals, from the project folder, instead of using Apache and MySQL from the Control Panel:

```powershell
C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini --port=3307 --standalone --console
```

```powershell
C:\xampp\php\php.exe -d mysqli.default_port=3307 -S localhost:8000 router.php
```

Add `-d mysqli.default_port=3307` after `php.exe` in steps 4 and 5, and open http://localhost:8000/ instead.

## Accounts and roles

Customers register on the site. Staff and admins cannot register: the super admin creates their accounts on the **Users** page and gives them a temporary password, which they replace at first sign-in.

| Role | Can do |
|---|---|
| Super admin (one) | Everything, including creating and disabling staff and admin accounts |
| Admin | Sales, refunds, prices, menu items, events, customer password resets |
| Staff | Orders, reservations, messages, marking payments paid, stock |

Forgot the super admin password? Run `database\make_superadmin.php --reset`.

## Rules the site follows

- Open daily, 1 PM to 1 AM (Philippine time). Menu orders are refused outside those hours.
- Up to 3 pending orders and 3 pending bookings per account.
- A payment reference number can be used only once.
- Unpaid pending orders are cancelled after 30 minutes, bookings after 24 hours.
- Payments are confirmed by staff by hand. There is no online payment gateway, so check each GCash or card reference before marking it paid.
- No email is sent. Password resets are done by an admin.

## Before putting it online

This setup is for a local computer. For a public server, use HTTPS, give the database user a password (set `BATCAFE_DB_USER` and `BATCAFE_DB_PASS`), and confirm that `/lib`, `/database` and `/.git` cannot be opened in a browser.
