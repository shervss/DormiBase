# How to Run DormiBase

- [A. Start and stop](#a-start-and-stop)
- [B. Install on another computer](#b-install-on-another-computer)
- [C. Add the demo data (optional)](#c-add-the-demo-data-optional)
- [D. Erase all records and start clean](#d-erase-all-records-and-start-clean)
- [E. Update an older database](#e-update-an-older-database)
- [F. If something goes wrong](#f-if-something-goes-wrong)
- [G. Demonstration guide](#g-demonstration-guide)

## A. Start and stop

1. Open `C:\xampp\xampp-control.exe`.
2. Click **Start** beside **Apache**, then **Start** beside **MySQL**. Both names turn green.
3. In a browser, open <http://localhost/dormibase>.
4. Log in. On a new installation, the username is `admin` and the password is `Admin@123`.

To stop, click **Stop** beside MySQL and Apache, then **Quit**. Your data is saved.

To see the database, open <http://localhost/phpmyadmin> and choose `dormibase` on the left.

To share the website online for a short time, see [Cloudflare Tunnel](README.md#cloudflare-tunnel) in the README.

## B. Install on another computer

1. Install XAMPP with PHP 8.2 in `C:\xampp`.
2. Get the project from GitHub. Use **one** of these ways:

   - **With [Git](https://git-scm.com/downloads):** open Command Prompt and run:

     ```
     cd /d C:\xampp\htdocs
     git clone https://github.com/shervss/DormiBase.git dormibase
     ```

   - **Without Git:** open <https://github.com/shervss/DormiBase>, click **Code → Download ZIP**, and extract it. Move the extracted `DormiBase-main` folder to `C:\xampp\htdocs` and rename it to `dormibase`.

   `C:\xampp\htdocs\dormibase\index.php` must now exist. If GitHub shows "Not Found", the repository is private: ask the owner to add your GitHub account.
3. Open `config/config.php` and change `DB_PORT` from `3307` to `3306`.
4. Open `C:\xampp\php\php.ini`, change `;extension=gd` to `extension=gd`, and save. DormiBase needs it for pictures and Dormitory IDs.
5. Start Apache and MySQL in the XAMPP Control Panel.
6. Open **Command Prompt** and run these lines. The first SQL file **erases any existing DormiBase data**.

   ```
   cd /d C:\xampp\htdocs\dormibase\database
   C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 < 01_schema.sql
   C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 < 02_initial_data.sql
   ```

7. Open <http://localhost/dormibase> and log in as `admin`. The system has rooms and beds, but no tenants or payments yet.

Use Command Prompt, not PowerShell (it does not support `<`) or phpMyAdmin (it normally blocks the `DROP DATABASE` line). If the `root` user of your database has a password, add `-p` to each command.

**On the development computer,** the folder is `%USERPROFILE%\OneDrive\Desktop\DormiBase` and the port is `3307`. Use these in every command below.

**To get a newer version later** (only if you used Git), run:

```
cd /d C:\xampp\htdocs\dormibase
git pull
```

This updates the code only. Your database and uploaded files stay the same.

## C. Add the demo data (optional)

This adds 238 fictional tenants with logins, bills, payments, pictures, and sample invoices. Run it only once, right after section B, while there are no tenants yet:

```
cd /d C:\xampp\htdocs\dormibase\database
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 < 03_demo_data.sql
C:\xampp\php\php.exe create_sample_files.php
```

The last line takes about a minute. The demo logins are in the [README](README.md#accounts).

## D. Erase all records and start clean

**This permanently deletes every tenant, payment, receipt, and account.** Back up first if you may need them.

1. Run the commands in step 6 of section B again.
2. Delete the files in `uploads\photos` and `uploads\receipts`, but keep `.gitkeep`.

To return to fresh demo data, continue with section C.

## E. Update an older database

Only for a database made with the first version of DormiBase. All records are kept. Back up the database first, then run:

```
cd /d C:\xampp\htdocs\dormibase\database
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 < 04_update.sql
```

Tenants without a login can get one on their page with **Create login**.

## F. If something goes wrong

| Problem | What to do |
|---|---|
| "This site can't be reached" | Apache is not running. Start it in XAMPP. |
| "DormiBase cannot reach its database" | MySQL is not running, `DB_PORT` in `config/config.php` is wrong, or the SQL files are not imported yet. |
| Apache will not start | Another program is using port 80. Click **Netstat** in XAMPP to see which one, and close it. |
| MySQL will not start | Click **Logs** beside MySQL and read the last lines. |
| "Not Found" page | Check the address, and that the DormiBase folder was not moved or renamed. |
| Pictures or the Dormitory ID do not work | Turn on `extension=gd` in `C:\xampp\php\php.ini`, then restart Apache. |
| Forgot a password | Tenant: open the tenant's page and click **Reset password**. Staff: an administrator uses **User Accounts**. |

## G. Demonstration guide

Use the demo data from section C.

1. Log in as `admin` and show the **Dashboard**.
2. **Tenants → Add tenant:** choose a bed. DormiBase shows the new username and temporary password, and the dashboard's available beds go down by one.
3. **Due & Overdue:** click **Remind** beside an overdue tenant.
4. Click **Record payment** for that tenant, type a 7-digit Cash Invoice No., and attach a receipt (JPG, PNG, or PDF).
5. Open **Reports** and show that the totals changed.
6. Log out, then log in as that tenant to show the reminder, the receipt, and the Dormitory ID in **My Account**. `mdelacruz1000` is usually overdue.
7. Open **Help & User Manual**. Each role sees its own manual and can save it with **Download PDF**.
8. Open phpMyAdmin and show the new rows in `payments` and `receipts`.
