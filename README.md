# Maintenance Request System

**Capstone — COMP 10202, Mohawk College**

**Author:** Nishtha Chaudhari  
**Student Number:** 000930353

- **Live Website:** https://maintenance-request-system-ivory.vercel.app/login.php
- **GitHub Repository:** https://github.com/nishtha0910/Maintenance-Request-System

## Overview

The Maintenance Request System allows tenants to submit and track maintenance requests while administrators manage those requests.

Tenants can register, sign in, manage their profiles, change or reset passwords, submit requests, view request history and add comments.

Administrators can review requests, update status and priority, add resolution notes, delete requests, manage user roles and review notifications.

The application includes searching, filtering, sorting and pagination.

## Technologies

- PHP, HTML, CSS and JavaScript
- MySQL/MariaDB
- Apache/XAMPP
- Composer
- PHPMailer for SMTP email delivery
- Vercel with the community vercel-php runtime
- alwaysdata for the hosted MariaDB database
- PHPUnit, Postman/Newman and Katalon Recorder
- OWASP ZAP, WAVE and Chrome DevTools
- Python for additional integration tests

## Requirements

- PHP compatible with the supplied Composer dependencies; recorded unit tests used PHP 8.4.28
- Composer 2
- Apache/XAMPP
- MySQL or MariaDB
- Node.js and npm for Newman
- Python 3 for integration tests
- Chrome and Katalon Recorder for browser tests

Required PHP extensions include mysqli, mbstring, openssl, session, DOM, XML, XMLWriter, libxml, tokenizer and ctype.

## Local Setup

### 1. Extract the Project

Place the project in:

```text
C:\xampp\htdocs\maintenance-request-system
```

Open this folder in Visual Studio Code.

### 2. Install Dependencies

Run from the project folder:

```powershell
composer install
```

This installs PHPMailer and PHPUnit using the supplied Composer configuration and lock file.

### 3. Create the Database

1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin.
3. Create an empty database named `maintenance_request_system`.
4. Select it and import `database/schema.sql`.

The schema includes all eight application tables, indexes and foreign keys. It does not include existing user accounts or production records.

The other SQL files are retained for reference. Do not apply them again after importing the complete schema.

### 4. Configure the Database Connection

The default local configuration in `config/database.php` uses:

- Host: `localhost`
- Database: `maintenance_request_system`
- Username: `root`
- Password: empty

Adjust these settings if your local database uses different credentials.

The `.env.example` file documents deployment variables. It does not automatically load environment variables.

### 5. Configure Email

Copy:

```text
config/mail.local.example.php
```

to:

```text
config/mail.local.php
```

Enter your sending email address and email application password.

PHPMailer sends password-reset emails through SMTP. Keep the private configuration file out of Git and the submission ZIP.

### 6. Open the Application

Visit:

```text
http://localhost/maintenance-request-system/login.php
```

Adjust the port if your Apache configuration uses another port.

### 7. Create Local Test Accounts

Register disposable accounts through the application.

In phpMyAdmin, change the intended administrator account's role to `admin`. Leave tenant accounts with the role `tenant`.

The supplied database schema contains no existing accounts.

## Testing

### PHPUnit

Run from the project folder:

```powershell
php vendor/bin/phpunit
```

The `phpunit.xml` configuration discovers the PHP test classes in `tests`.

The recorded run completed:

- 38 tests
- 98 assertions
- All tests passed

### Postman and Newman

The collection and PowerShell runner are located in:

```text
tests/Postman/Maintenance-System-runnable.postman_collection.json
tests/Postman/run-local-postman.ps1
```

Before running:

1. Start the local application and database.
2. Create a local administrator account.
3. Keep at least one existing disposable maintenance request so the sorting test can compare multiple requests.

Run from the project folder:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File ".\tests\Postman\run-local-postman.ps1"
```

Enter the local administrator email and password when prompted. These are application credentials, not database credentials.

The runner:

- Uses `http://localhost/maintenance-request-system`.
- Generates a fresh tenant email and password.
- Creates a test tenant.
- Captures CSRF tokens and the newly created request ID.
- Logs in separately as an administrator.
- Runs 13 API cases plus administrator-login setup.
- Deletes the request created by the run after successful checks.
- Stops when a test fails.
- Saves terminal output to `tests/Postman/postman-results.txt`.

The test tenant remains in the local database after the run. If a run stops early, its request may also remain.

The recorded successful run completed 33 assertions with zero failures and Newman exit code 0.

Use a disposable local database. These tests create, update and delete data.

### Additional Integration Tests

The scripts are located in `tests/Integration`:

- `check-security-http.py`
- `check-comment-password.py`
- `check-user-management.py`
- `check-reliability.py`
- `security-fixture.php`

The HTTP tests use the PHP fixture to create and clean up temporary test data.

Before running, review and adjust:

- The PHP executable path in the Python scripts.
- The application URL and port; the recorded HTTP tests use port 8081.
- The application root path in `check-reliability.py`.
- The local database connection in `security-fixture.php`.

Run from the project folder:

```powershell
python ".\tests\Integration\check-security-http.py"
python ".\tests\Integration\check-comment-password.py"
python ".\tests\Integration\check-user-management.py"
python ".\tests\Integration\check-reliability.py"
```

These scripts check authentication, authorization, request ownership, CSRF rejection, comments, password changes, user management, session expiry and error handling.

Run them only against a disposable local test database.

### Katalon Recorder

The 27 browser test case exports are available in:

```text
tests/Katalon/MaintenanceRequestSystem/
```

The tests cover tenant and administrator workflows, including authentication, registration, profile management and maintenance request management.

Use Katalon Recorder or a compatible importer to execute the browser tests.

Configure appropriate local URLs, disposable test accounts, passwords and request identifiers before execution.

Some exported clickpaths may require additional configuration or assertions from the original recorder suite.

Do not execute destructive browser tests against the production database.

### Security, Accessibility and Responsive Testing

OWASP ZAP was used to inspect application traffic and review potential security findings.

WAVE and manual checks were used to assess accessibility, including keyboard navigation and browser zoom.

Chrome DevTools was used to inspect responsive layouts and record page-load timings.

Results and screenshots are included in the final report.

## Deployment

The website runs on Vercel using the community vercel-php runtime. Its MariaDB database is hosted on alwaysdata.

Configure database and SMTP credentials privately through Vercel environment variables. The `.env.example` file provides the variable names.

The project includes `vercel.json` and public CA certificates for the supported hosted database configurations.

See `DEPLOYMENT.md` for deployment instructions.

## Project Structure

| Location | Contents |
|---|---|
| `api/` | API endpoints and hosted routing |
| `assets/` | CSS and JavaScript |
| `config/` | Database configuration, certificates and email template |
| `database/` | Complete schema and supporting SQL files |
| `includes/` | Shared authentication, validation and application functions |
| `scripts/` | Diagnostic utilities |
| `tests/` | PHPUnit test classes |
| `tests/Postman/` | Newman collection and PowerShell runner |
| `tests/Katalon/` | Browser test exports |
| `tests/Integration/` | Integration scripts and test fixture |
| `composer.json` and `composer.lock` | PHP dependencies |
| `phpunit.xml` | PHPUnit configuration |
| `README.md` | Setup and testing instructions |
| `DEPLOYMENT.md` | Hosted deployment instructions |

## Private Configuration

Do not commit or submit:

- Actual database or SMTP passwords
- `.env` files containing private values
- `config/mail.local.php`
- Production database backups
- Saved authentication cookies or session tokens
- Private keys

Composer dependencies can be restored with `composer install`.

Evaluator credentials are provided separately in the final report.