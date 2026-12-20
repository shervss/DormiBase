# DormiBase

A web-based dormitory management system for **De La Misericordia Residences**. DormiBase replaces the manual logbooks for tenants, beds, rent, and receipts with one database.

**Contents:** [Features](#features) · [Technology](#technology) · [Installation](#installation) · [Database](#database) · [Accounts](#accounts) · [Folders](#folders) · [Cloudflare Tunnel](#cloudflare-tunnel) · [User manuals](#user-manuals) · [Scope and limitations](#scope-and-limitations) · [Maintenance](#maintenance) · [Acknowledgments](#acknowledgments)

## Features

- **Dashboard:** occupancy, rental status, collections, and upcoming due dates. It refreshes every 15 seconds.
- **Tenants:** registration, emergency contacts, bed transfer, move-out, and complete stay history
- **Rooms and beds:** 66 rooms and 304 beds on four floors at the start. More can be added.
- **Billing:** monthly bills are created automatically.
- **Payments:** full and partial payments with 7-digit Cash Invoice Numbers. Wrong payments are voided, not deleted.
- **Receipts:** JPG, PNG, or PDF files that only staff and their owner can open
- **Reminders:** messages shown in the tenant's account
- **Reports:** eight reports with filters, charts, CSV files, and printing
- **Tenant accounts:** automatic username and temporary password, profile picture, and Dormitory ID (JPG, PDF, or print)
- **Help & User Manual:** a guide with pictures for each role, also as a PDF

| Task | Administrator | Caretaker | Tenant |
|---|:---:|:---:|:---:|
| Dashboard, reports, due and overdue list | Yes | Yes | |
| Add, edit, transfer, and move out tenants | Yes | Yes | |
| Create tenant logins and reset tenant passwords | Yes | Yes | |
| Record payments, upload receipts, send reminders | Yes | Yes | |
| Add rooms and beds, change default rent, set maintenance | Yes | | |
| Void payments, adjust bills, delete receipts | Yes | | |
| Manage staff accounts, change usernames, disable accounts | Yes | | |
| View own bills, payments, reminders, and receipts | | | Yes |
| Change own profile picture, get own Dormitory ID | | | Yes |
| Read the manual for their role | Yes | Yes | Yes |

## Technology

| Part | Used for it |
|---|---|
| Server | XAMPP: Apache 2.4 and PHP 8.2 |
| Database | MySQL 8.0, or the MariaDB 10.4 that comes with XAMPP |
| Pages | HTML, CSS, JavaScript, and Bootstrap 5 |
| Tables, charts, icons | DataTables, Chart.js, Lucide |
| Pictures and IDs | PHP GD extension |

DormiBase uses plain PHP without a framework. All libraries are in `assets/vendor/`, so the website works without internet.

## Installation

1. Install XAMPP with PHP 8.2.
2. Download the project from GitHub into `C:\xampp\htdocs\dormibase`:

   ```
   cd /d C:\xampp\htdocs
   git clone https://github.com/shervss/DormiBase.git dormibase
   ```

   Without Git, use **Code → Download ZIP** on GitHub, then rename the extracted folder to `dormibase`.
3. In `config/config.php`, change `DB_PORT` to `3306`, the usual port of XAMPP.
4. Turn on `extension=gd` in `C:\xampp\php\php.ini`.
5. Start Apache and MySQL, then import `01_schema.sql` and `02_initial_data.sql`.
6. Open <http://localhost/dormibase> and log in as `admin`.

The exact commands, daily use, and solutions to common problems are in **[HOW_TO_RUN.md](HOW_TO_RUN.md)**.

A new installation is **clean**: it has the rooms, the beds, and one administrator, but no tenants or payments. Sample data for a demonstration is optional.

## Database

### Connection

The settings are in `config/config.php`:

| Setting | Value | Note |
|---|---|---|
| `DB_HOST` | `127.0.0.1` | |
| `DB_PORT` | `3307` | Port of the development computer. Most computers use `3306`. |
| `DB_NAME` | `dormibase` | |
| `DB_USER`, `DB_PASS` | `dormibase_app`, `dormibase_local` | Created by `01_schema.sql`. This user can read and change records, but cannot change the tables. |

### Files

| File in `database/` | When to use it |
|---|---|
| `01_schema.sql` | Always. Creates the tables, views, and billing procedure. **It erases any existing DormiBase data.** |
| `02_initial_data.sql` | Always. Adds 4 floors, 66 rooms, 304 beds, and the first administrator. |
| `03_demo_data.sql` | Optional. Adds 238 fictional tenants with logins, bills, and payments. |
| `create_sample_files.php` | Optional, after `03`. Draws profile pictures and sample invoices for the fictional tenants. |
| `04_update.sql` | Only for a database from the first version of DormiBase. It updates the tables and keeps all records. |

### Tables

| Table | Stores |
|---|---|
| `floors`, `rooms`, `beds` | The building. Bed `A02-B1` is bed 1 of room `A02` on floor A. |
| `tenants`, `emergency_contacts` | Tenant information |
| `bed_assignments` | Who stayed in which bed, from when to when (the logbook) |
| `bills`, `payments`, `receipts` | Monthly rent, money received, and proof of payment |
| `reminders` | Messages shown in the tenant's account |
| `users` | Logins and roles |

Relationships: floors → rooms → beds → bed assignments ← tenants → bills → payments → receipts.

### Design decisions

- **Statuses are computed, not stored.** The views `v_bills` and `v_beds` work out Paid, Due soon, Overdue, Available, and Occupied each time, so they are never out of date.
- **The pages and reports share the same views,** so their numbers match. Expected charges are counted by due date, and payments by the day they were received.
- **Billing can run many times.** The procedure `generate_bills()` creates only the bills that are missing.
- **The database prevents double booking.** Unique keys on `bed_assignments` allow one current tenant per bed and one current bed per tenant.
- **Cash invoice numbers** are `CHAR(7)`, so the zeros in front are kept. A number can be used by only one valid payment, but it can be used again after a wrong payment is voided.
- **Transactions** save related records together, such as a new tenant, the emergency contact, the bed, and the login.

### Security

- Passwords are saved only as hashes. A temporary password is shown once and must be changed at the first login.
- Queries use prepared statements for user input, and every form that changes data has a CSRF token.
- Every page checks the role on the server. Tenants can open only their own records and files.
- `.htaccess` files block direct access to the uploads, settings, SQL files, PDF manuals, and Git history.

## Accounts

A clean installation has only the administrator. The others are fictional and exist only after you import the demo data.

| Role | Username | Password | Available |
|---|---|---|---|
| Administrator | `admin` | `Admin@123` | Always |
| Caretaker | `caretaker` | `Caretaker@123` | Demo data |
| Tenant | `mdelacruz1000`, `jsantos1013`, `areyes1026` | `Tenant@123` | Demo data |

All 238 sample tenants use `Tenant@123`. Their usernames are in **User Accounts**.

**These passwords are public. Change them before real use or before sharing the website online.**

Tenants cannot register by themselves. When staff add a tenant, DormiBase makes the username from the first letter of the first name, the surname, and the last 4 digits of the mobile number.

## Folders

```
DormiBase/
├── *.php                 One file per page, such as tenants.php and payments.php
├── config/config.php     Database connection, dormitory name, and upload limits
├── includes/             Shared PHP code
│   ├── init.php          Session, login, role checks, and form protection
│   ├── db.php            Database connection and query helpers
│   ├── functions.php     Display, input, and billing helpers
│   ├── header.php, footer.php, *_modal.php   Parts shared by the pages
│   ├── dashboard_data.php, report_data.php   Numbers for the dashboard and reports
│   ├── accounts.php, stays.php               Tenant logins and move-in rules
│   ├── images.php, id_card.php               Profile pictures and Dormitory ID
│   └── help/             Text of the Help & User Manual
├── assets/               CSS, JavaScript, fonts, images, libraries, and manual pictures
├── database/             SQL files and the sample picture script
├── docs/manuals/         PDF user manuals and their pictures
├── docs/documentation/   IMRAD project documentation (PDF and editable Word file) and its diagrams
├── tools/                Scripts that make the manual pictures and PDFs
└── uploads/              Receipts and profile pictures (not in Git)
```

Each page file has its PHP code at the top and its HTML below. The website does not need `tools/` to run.

## Cloudflare Tunnel

A tunnel gives the website on this computer a temporary public address. It is optional and useful for a demonstration. The website is online only while Apache, MySQL, and the tunnel are running.

Use port **8081**, not port 80. Port 8081 shows only the DormiBase pages, while port 80 could also expose phpMyAdmin.

**Set up once**

1. Install [cloudflared](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/downloads/).
2. Add this to the end of `C:\xampp\apache\conf\extra\httpd-vhosts.conf`. Change both folder paths if DormiBase is somewhere else.

   ```apache
   Listen 127.0.0.1:8081
   <VirtualHost 127.0.0.1:8081>
       DocumentRoot "C:/xampp/htdocs/dormibase"
       <Directory "C:/xampp/htdocs/dormibase">
           AllowOverride All
           Require all granted
           DirectoryIndex index.php
       </Directory>
       # Only DormiBase pages and the assets folder can be opened
       <LocationMatch "^/(?!([a-z_]+\.php|assets/.*)?$)">
           Require all denied
       </LocationMatch>
       php_admin_flag display_errors off
       php_admin_flag session.cookie_secure on
   </VirtualHost>
   ```

3. Restart Apache, then open <http://127.0.0.1:8081> to check that the login page appears. For normal use on this computer, keep using <http://localhost/dormibase>.

The development computer already has this setup, in `C:\xampp\apache\conf\extra\httpd-dormibase.conf`.

**Every time**

1. Start Apache and MySQL in XAMPP.
2. Run this in Command Prompt and keep the window open:

   ```
   "C:\Program Files (x86)\cloudflared\cloudflared.exe" tunnel --url http://127.0.0.1:8081
   ```

3. Open the `https://....trycloudflare.com` address that it shows. **The address is new each time.**
4. To stop sharing, press **Ctrl+C**.

Anyone with the address can open the login page, so change the demo passwords first.

## User manuals

Each role can read its own guide in **Help & User Manual** and save it with **Download PDF**. The server checks the role, so a tenant cannot open a staff manual.

| File in `docs/manuals/` | For |
|---|---|
| `DormiBase_Administrator_User_Manual.pdf` | Administrators |
| `DormiBase_Caretaker_User_Manual.pdf` | Caretakers |
| `DormiBase_Tenant_User_Manual.pdf` | Tenants |
| `DormiBase_Complete_User_Manual.pdf` | Academic submission, with all three roles |

The website and the PDFs use the same text, in `includes/help/`. After changing it, follow [tools/help-manuals/README.md](tools/help-manuals/README.md) to make the PDFs again. To take new pictures, see [tools/help-screenshots/README.md](tools/help-screenshots/README.md).

## Scope and limitations

**DormiBase covers** tenant records, rooms and beds, monthly rent, recorded payments, uploaded receipts, reminders, reports, and user accounts of one dormitory.

**It does not cover:**

- **Online payment.** Staff record payments that the office has already received.
- **Official receipts.** The paper cash invoice remains the official proof of payment. The uploaded file is a copy.
- **Email and text messages.** Reminders appear only inside DormiBase.
- **Other charges,** such as electricity, water, deposits, and penalties. DormiBase bills only the monthly rent.
- **Tenant self-registration.** Staff create every tenant account.
- **Several dormitories.** The system is for one building.
- **Permanent hosting.** It runs on a local computer. Other people can reach it only through the temporary tunnel.
- **Automatic backups.** Staff must back up the database and the uploaded files.

## Maintenance

**Backup:** export the `dormibase` database in phpMyAdmin **and** copy the `uploads` folder. One without the other is incomplete.

| To change | Edit |
|---|---|
| Days before a bill becomes "Due soon" (10) | `due_soon_days()` in `01_schema.sql` before importing |
| Rooms, beds, and rent | The **Rooms & Beds** page, or `02_initial_data.sql` before importing |
| Bed ID format | `make_bed_id()` in `includes/functions.php`, and the bed inserts in `02_initial_data.sql` |
| Dormitory ID design | `draw_id_card()` in `includes/id_card.php` |
| Dormitory name and upload limits | `config/config.php` |

## Acknowledgments

DormiBase was developed as a final project in Database Management Systems for De La Misericordia Residences.

It uses these open-source works. Their license texts are in `assets/vendor/LICENSES.txt` and `assets/fonts/OFL.txt`.

| Work | License |
|---|---|
| Bootstrap, Popper, Chart.js, DataTables | MIT |
| Lucide Icons | ISC |
| Noto Sans | SIL Open Font License 1.1 |
