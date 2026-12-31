SK Nexus
SK Barangay Ong Yiu Document and Records Management System
SK Nexus is a web-based management portal for the Sangguniang Kabataan of Barangay Ong Yiu. It helps council officers organize documents, track compliance requirements, monitor activities and attendance, and record activity budgets and expenses.

The project was developed for the IT101 / Human-Computer Interaction final project using Laravel, Blade, CSS, JavaScript, and MySQL or MariaDB.
## Project Objectives

**General objective:** To provide a centralized digital workspace where SK officials of Barangay Ong Yiu can organize documents, monitor deadlines, manage activities and access important records.

**Specific objectives:**

- Store and retrieve council documents in one place.
- Track compliance requirements, deadlines and supporting documents.
- Manage activities and record attendance digitally.
- Monitor activity budgets, expenses and receipts.
- Limit actions according to each user's role.
- Apply human-computer interaction principles to make the system easy to use.

## Group Members and Contributions

| Name | Contributions | Role
| --- | --- | --- |
| Eljay Cabactulan | Added profile picture upload for user accounts and removed the redundant profile dropdown from the top bar | UI/UX Developer |
| Chryscelle Grace Campos | Enhanced the audit logs with clearer actions, details and filters | Audit Log Developer |
| Richell Jay Colaljo | Added the "Other" document category with a custom name | Feature Developer |
| Jemarie Fernandez | Developed the initial system | 	Lead System Developer |
| Cassandra Mae A. Mataya | Checked the system for errors and enhancements, improved the UI design and SK branding, and added document viewing | UI/UX Designer and Quality Assurance Specialist |

Technology Stack
Component	Technology
Frontend	Blade, HTML, CSS, JavaScript
Backend	Laravel 12, PHP
Database	MySQL / MariaDB
Authentication	Laravel session-based authentication
File Storage	Private Laravel file storage
Version Control	Git and GitHub
1. Requirements
Each team member must have the following installed on their computer:
- Git
- PHP 8.2 or newer
- Composer 2
- MySQL or MariaDB, such as the database included with XAMPP or Laragon
- Visual Studio Code
PHP must have the required Laravel extensions enabled, including PDO, pdo_mysql, mbstring, OpenSSL, fileinfo, XML, ctype, tokenizer, and curl.

Node.js is optional. The project already uses browser-ready CSS and JavaScript, so there is no need to run npm install or npm run dev to start the application.
2. First-Time Installation
Follow these steps only when setting up the project on a new computer.
Step 1: Clone the GitHub repository
Open the SK Nexus repository on GitHub. Click Code, select HTTPS, and copy the repository URL.

Open PowerShell in the location where you want to save the project, such as Documents. Run the following command, replacing the placeholder URL with the URL copied from GitHub.
git clone "PASTE_COPIED_REPOSITORY_URL_HERE" sk-nexus
cd sk-nexus
code .
If the repository is private, make sure the repository owner has granted you access. Sign in to your own GitHub account if prompted.

If code . is not recognized, open VS Code manually and select File > Open Folder, then choose the sk-nexus folder.
Step 2: Verify PHP and Composer
Open Terminal > New Terminal in VS Code. Run each command:
git --version
php -v
composer --version
If PHP or Composer is not recognized, install the missing tool or add its installation directory to Windows PATH, then completely close and reopen VS Code.

For XAMPP, PHP is commonly located at C:\xampp\php\php.exe. If Composer Setup asks for the PHP executable, select the PHP installation you intend to use. For Laragon, you may use its built-in terminal.

Make sure the terminal is inside the project folder where composer.json and artisan are located.
Step 3: Install Laravel dependencies
composer install
This creates the vendor folder. The project does not include this folder in GitHub because Composer installs it locally. Use composer install rather than composer update so that team members use the versions recorded in composer.lock, when that file is committed.
Step 4: Create your local environment file
Copy-Item .env.example .env
Only run this if .env does not already exist. Each computer has its own .env file.
Step 5: Start your database server
- If using XAMPP, open its Control Panel and start MySQL.
- If using Laragon, start its MySQL service.
- If you already have a compatible MySQL or MariaDB server running locally, you may use that instead.
You do not need to run Apache to use SK Nexus because Laravel has its own development server. Apache is only needed if you want to use XAMPP's local phpMyAdmin interface.
Step 6: Create the database
Choose either of the following options.

Option A: Using phpMyAdmin
1. Start Apache and MySQL in XAMPP.
2. Open http://localhost/phpmyadmin, or use the database administration tool provided by your local environment.
3. Click New.
4. Enter sk_nexus as the database name.
5. Choose utf8mb4_unicode_ci as the collation.
6. Click Create.
If you use a custom MySQL port, make sure phpMyAdmin is connected to that same server. Otherwise, use Option B.

Option B: Using PowerShell and the XAMPP database client

This option works even without Apache. Run:
& "C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root -p
Replace the installation path if XAMPP is installed somewhere else. Replace 3306 with 3307 (or your actual port) if you configured a different MySQL port. If the local root account has no password, press Enter when prompted. Otherwise, enter your own MySQL password.

When the MariaDB or MySQL prompt appears, enter:
CREATE DATABASE IF NOT EXISTS sk_nexus
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

SHOW DATABASES;
Confirm that sk_nexus appears in the list, then type:
exit;
Do not create the database tables manually. Laravel will create them during migration.
Step 7: Configure the .env file
Open .env in VS Code and update the database settings to match your computer.
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sk_nexus
DB_USERNAME=root
DB_PASSWORD=
- Use port 3306 if that is the port used by your own database server.
- Use port 3307 if you configured XAMPP to use that port instead.
- Set DB_PASSWORD to your own local database password if one is configured. A blank password is only an example for a local installation.
- Make sure the database was created on the same server and port that Laravel is using.
In the same .env file, configure your own administrator email and password:
SK_ADMIN_EMAIL=chairperson@example.test
SK_ADMIN_PASSWORD="REPLACE_WITH_YOUR_OWN_PASSWORD"
SK_SEED_DEMO=true
Replace the placeholder with your own unique password that contains at least 12 characters. The example is not a default login password. Do not copy another member's password or share your own.

Set SK_SEED_DEMO=true to include fictional sample records for testing. Set it to false before seeding a clean database that should not contain sample records.
Step 8: Generate the application key
php artisan key:generate
Generate the application key once on a new installation. Do not regenerate it each time the project is opened.
Step 9: Create tables and seed the database
php artisan config:clear
php artisan migrate --seed
The migrations create the required database tables. The seeder creates the first administrator account and, if enabled, sample records.

If the migrations finish but the seeder asks for a valid administrator password, update SK_ADMIN_PASSWORD in .env, save it, and run:
php artisan config:clear
php artisan db:seed
After the administrator is created and you have confirmed that you can sign in, remove the temporary seeding password from .env by setting SK_ADMIN_PASSWORD=. The account password is stored as a hash in MySQL.

Changing the seeding password in .env does not automatically change an existing user's password. Use the system's account settings or authorized administrator recovery procedures instead.
Step 10: Start the application
php artisan serve
Open your browser and visit:

http://127.0.0.1:8000

If port 8000 is already in use, Laravel may use a different port. Follow the URL displayed in the terminal, or explicitly run:
php artisan serve --port=8001
Keep MySQL and the Laravel server running while using the application.
Step 11: Sign in
Sign in using the administrator email and password that you selected in Step 7.

The Chairperson account can create accounts for the Secretary, Treasurer, Kagawad, and Budget Monitoring Officer through User Management. Each account should have its own password.
3. Running the Project Again
Once you have completed the first-time setup, you do not need to reinstall everything each time.
1. Start your local MySQL or MariaDB server.
2. Open the cloned project folder in VS Code.
3. Run:
php artisan serve
4. Open the local URL displayed in your terminal.
5. When finished, press Ctrl + C in the terminal to stop Laravel.
Your records remain in your local database after stopping the server.
4. Working Together on GitHub
The GitHub repository shares source code. Each member's local database, environment configuration, passwords, and uploaded files remain separate. Adding a record on one computer does not automatically update the other team members' databases. A shared live database would require a separately configured and authorized deployment.
Get the latest changes
Commit or safely save your own work before updating the local copy. Switch to the project's main branch if using the example branch name below.
git switch main
git pull --ff-only origin main
composer install
php artisan migrate
php artisan config:clear
If your repository uses a different default branch, replace main with the correct branch name. Run migrations when schema changes are introduced. Do not regenerate your application key or run php artisan migrate:fresh simply to pull updates.
Work on a separate branch
Before making changes, create a branch for the task you are assigned:
git switch -c feature/document-management
After implementing and testing the changes:
git status
git add "path/to/changed-file"
git commit -m "Improve document management"
git push -u origin feature/document-management
Replace path/to/changed-file with an actual file path you changed. Repeat git add for other changed files. Open a pull request on GitHub so the group can review changes before merging them into the main branch.
Files to share and files to keep private
Commit to GitHub	Do not commit
Application source code	.env
.env.example with placeholders	Database passwords and application keys
composer.json and composer.lock	vendor/
Migrations and fictional seeders	Private uploaded documents and receipts
Tests, documentation and README	Local logs, sessions and database backups containing private information
Check the project's .gitignore and review git status before committing. Ensure .env and the private attachment storage are ignored. Do not upload real client data or shared credentials to a repository.
5. Project Structure
sk-nexus/
├── app/
│   ├── Http/
│   │   ├── Controllers/      # Backend module logic and validation
│   │   └── Middleware/       # Account and role access checks
│   ├── Models/               # Eloquent database models
│   ├── Providers/
│   └── Services/Portal.php   # Shared audit and checklist logic
├── bootstrap/
├── config/                   # Application and database configuration
├── database/
│   ├── migrations/           # Database structure
│   └── seeders/              # Administrator and sample records
├── docs/
│   ├── ARCHITECTURE.md
│   └── TESTING.md
├── public/
│   ├── css/app.css            # Styles and responsive layouts
│   ├── js/
│   │   ├── core.js           # Requests, state, icons, helpers
│   │   ├── views.js          # Workspace screens
│   │   ├── forms.js          # Forms and dialogs
│   │   ├── export.js         # CSV reports
│   │   └── app.js            # Navigation and startup
│   └── index.php
├── resources/views/          # Blade views
├── routes/web.php            # System routes
├── storage/                  # Private files and application storage
├── tests/                    # Application tests
├── .env.example
├── artisan
├── composer.json
├── composer.lock             # Dependency versions (generated by Composer)
├── phpunit.xml
└── README.md
6. System Features
Module	Features
Authentication	Sign in, sign out, password hashing, access control, inactive account restriction
Dashboard	Document statistics, compliance deadlines, upcoming activities, recent records
Documents	Upload, search, filter, edit, archive, restore, preview and private download
Activities	Activity creation, calendar, officer assignment, budgets, linked documents and checklists
Compliance	Requirements, deadlines, status monitoring, checklist and proof of submission
Attendance	Digital attendance sessions, present/late/absent statuses, duplicate prevention and CSV export
Budget	Allocation, expense tracking, balance and private receipt attachments
Reports	CSV reports for documents, activities, compliance, attendance, expenses and audit history
Notifications	In-app compliance reminders and read status
User Management	Administrator-managed council accounts, roles and active status
Audit Logs	Recorded administrative changes
Settings	Account name and password updates, sign out
The system records submissions and supporting documents. It does not directly send official reports to government agencies or process financial transactions.
7. Troubleshooting
Problem	Solution
PHP or Composer is not recognized	Install the tools or configure Windows PATH, then restart VS Code.
Composer cannot find composer.json	Open the correct project root folder.
MySQL shuts down unexpectedly	Check its error log and whether another service is occupying its port.
Port 3306 is already in use	Use the existing server if authorized, or configure XAMPP MySQL to use an available port such as 3307 in both the client and server settings. Update DB_PORT accordingly.
Connection refused	Confirm MySQL is running and check DB_HOST and DB_PORT.
Database does not exist	Create sk_nexus on the correct server, then verify that Laravel uses that server's port.
Application encryption key missing	Run php artisan key:generate for the first setup.
Could not find driver	Enable pdo_mysql in your PHP installation.
Seeding requires an admin password	Set a unique password of at least 12 characters, clear config, and run php artisan db:seed.
Invalid login credentials	Confirm the seeded account email and password. Changing the seeding password alone does not reset an existing account.
419 / page expired	Sign in again, check session settings and application key, and restart Laravel if needed.
Upload rejected	Check the allowed file type and PHP upload limits.
Environment changes not recognized	Run php artisan config:clear and restart the server.
Port 8000 unavailable	Run php artisan serve --port=8001.
To see which process is using the default MySQL port in Windows:
netstat -ano | findstr :3306
If MySQL fails to start, inspect its error log first. Do not delete the MySQL data folder or stop an unknown database service without checking which application uses it.
8. Testing
Run the frontend smoke test if Node.js is installed:
node tests/frontend-smoke.cjs
Run the Laravel feature tests:
vendor\bin\phpunit
The Laravel test suite uses an in-memory SQLite test database and requires PHP's pdo_sqlite extension. Do not point test configurations at your live or shared database.

After making changes, manually test login, document uploads, attendance, compliance and permissions as applicable. See [TESTING.md](docs/TESTING.md) and [ARCHITECTURE.md](docs/ARCHITECTURE.md).
9. Deployment and Future Improvements
This project is an initial implementation for learning and client validation. Before using real council records, the group should confirm role permissions, record access requirements, document categories and official report formats with the client.

Future enhancements may include QR attendance, password-reset email, scheduled notifications, document version history and official PDF/Excel reports.

For actual deployment, configure HTTPS, secure sessions, restricted database credentials, backups, and a production environment with debugging disabled. Serve only the public/ directory as the web root. Keep private attachments outside publicly accessible storage and do not use php artisan storage:link to expose them.
References
- Laravel installation
- Laravel authentication
- Laravel file storage
- Composer
- Git documentation
