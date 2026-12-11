# Maintenance Request System

**Capstone — COMP 10202, Mohawk College**

**Author:** Nishtha Chaudhari (000930353)

- **Live Website:** https://maintenance-request-system-ivory.vercel.app/login.php
- **GitHub Repository:** https://github.com/nishtha0910/Maintenance-Request-System

## Overview

The Maintenance Request System is a web application that allows tenants to submit and track maintenance requests and administrators to manage and resolve reported issues.

Tenants can register, sign in, manage their profiles, submit maintenance requests, view request history and add comments.

Administrators can review requests, update status and priority, add resolution notes, delete requests, manage user roles and review notifications.

The application uses PHP, HTML, CSS, JavaScript and MySQL/MariaDB. Vercel provides application hosting, while alwaysdata provides the hosted MariaDB database.

## Technologies Used

- PHP
- HTML5
- CSS3
- JavaScript
- MySQL/MariaDB
- Apache/XAMPP
- Composer
- Vercel
- alwaysdata
- PHPUnit
- Postman and Newman
- Katalon Recorder
- OWASP ZAP

## Requirements

- PHP 8.2 or later, subject to Composer dependency requirements
- Apache/XAMPP
- MySQL or MariaDB
- Composer 2
- Google Chrome
- Node.js and npm for Newman testing

Required PHP extensions include mysqli, mbstring, openssl, session, DOM, XML, XMLWriter, libxml, tokenizer and ctype.

## Local Setup (Windows / XAMPP)

### 1. Set Up the Project

Extract or clone the project into:

`C:\xampp\htdocs\maintenance-request-system`

Open the project folder in Visual Studio Code.

### 2. Install Dependencies

Run the following command in the terminal:

`composer install`

Composer installs the required dependencies using the supplied composer.lock file.

### 3. Configure the Database

1. Start Apache and MySQL using the XAMPP Control Panel.
2. Open phpMyAdmin.
3. Create an empty database named `maintenance_request_system` using utf8mb4 encoding.
4. Select the database and import `database/schema.sql`.

The schema contains the database structure exported from the hosted MariaDB database, including all eight tables, primary keys, foreign keys and indexes. Existing user records, password hashes, session data and other private records have been excluded.

The individual SQL migration files are retained for reference. Do not execute them again after importing the complete schema.

### 4. Configure the Database Connection

The default local database configuration uses localhost, the root username and an empty password, as commonly configured in XAMPP.

If different settings are required, configure the local database environment variables or update the local database configuration without committing private credentials.

The `.env.example` file provides a reference for environment variables. It does not automatically load environment variables.

### 5. Configure Email Functionality

Copy:

`config/mail.local.example.php`

To:

`config/mail.local.php`

Enter your own email address and email application password in the local configuration file.

The private configuration file must not be committed to GitHub or included in the source code submission.

### 6. Launch the Application

Open:

http://localhost/maintenance-request-system/login.php

Adjust the port if Apache uses a different port.

### 7. Create Test Accounts

Register two disposable accounts through the application.

Using phpMyAdmin, update the intended administrator's role in the users table to `admin`. Keep the tenant account's role as `tenant`.

No existing user accounts are included in the database schema.

## Application Features

### Tenant Features

- Account registration and authentication
- Profile management
- Password management and recovery
- Maintenance request submission
- Request history
- Request status tracking
- Comments on maintenance requests

### Administrator Features

- View maintenance requests
- Filter and sort maintenance requests
- Update request status and priority
- Add resolution notes
- Delete maintenance requests
- Manage user roles
- View maintenance request notifications

### Security Features

- Password hashing
- Session management
- Account lockout
- CSRF protection
- Input validation
- Role-based authorization
- Prepared SQL statements
- Password reset tokens
- Security headers
- Session revocation following role changes

## Testing

### PHPUnit

PHPUnit is used to test application logic, validation and security-related functionality.

The supplied `phpunit.xml` configuration discovers the PHP test classes within the tests directory.

Run the tests on Windows:

`vendor\bin\phpunit.bat`

On Linux or macOS:

`php vendor/bin/phpunit`

### Postman and Newman

API testing collections are available in:

`tests/Postman/`

The updated final collection is:

`Maintenance_Request_System_Final.postman_collection.json`

Import the collection into Postman and configure the following variables:

| Variable | Description |
|---|---|
| base_url | Local application URL |
| password | Disposable tenant account password |
| admin_email | Local administrator email |
| admin_password | Local administrator password |
| tenant_email | Generated test tenant email |
| csrf_token | Captured during authentication |
| request_id | Captured during request creation |

The final collection includes the original API request workflows and a separate administrator authentication request.

The collection supports dynamic CSRF tokens and maintenance request IDs instead of relying on previously recorded security tokens and fixed identifiers.

Newman can also be used to execute the collection from the command line by supplying the required test variables privately.

Use a disposable local database when running automated API tests. Some tests create, update and delete maintenance requests.

The revised collection requires local execution to confirm its results. Historical testing results are documented separately in the final project report.

### Katalon Recorder

The 27 browser test case exports are available in:

`tests/Katalon/MaintenanceRequestSystem/`

The tests cover tenant and administrator workflows, including authentication, registration, profile management and maintenance request management.

Use Katalon Recorder or a compatible importer to execute the browser tests.

Configure appropriate local URLs, disposable test accounts, passwords and request identifiers before execution.

Some exported clickpaths may require additional configuration or assertions from the original recorder suite.

Do not execute destructive browser tests against the production database.

### OWASP ZAP

OWASP ZAP was used to assess application security and identify potential web application vulnerabilities.

Security testing findings and supporting evidence are documented in the final project report.

## Deployment

The application is deployed using Vercel, with MariaDB hosted on alwaysdata.

### Live Application

https://maintenance-request-system-ivory.vercel.app/login.php

### Database Hosting

- Provider: alwaysdata
- Database engine: MariaDB

### Environment Configuration

The `.env.example` file documents the required deployment environment variables.

Actual database and SMTP credentials must be configured privately through Vercel environment variables.

The project includes `vercel.json` and public CA certificates required for supported deployment configurations.

Additional deployment information is available in `DEPLOYMENT.md`.

## Project Structure

| Directory or File | Description |
|---|---|
| api/ | API endpoints and hosted request routing |
| assets/ | CSS, JavaScript and application assets |
| config/ | Database configuration, public certificates and email configuration template |
| database/ | Database schema and original SQL migration files |
| includes/ | Authentication, validation, session management and reusable functions |
| scripts/ | Diagnostic and testing scripts |
| tests/ | PHPUnit, Postman and Katalon test files |
| .env.example | Environment configuration reference |
| .gitignore | Git exclusion rules |
| composer.json | PHP dependency configuration |
| composer.lock | Locked dependency versions |
| phpunit.xml | PHPUnit test configuration |
| vercel.json | Vercel deployment configuration |
| DEPLOYMENT.md | Deployment documentation |
| README.md | Project documentation |

## Security and Source Code Submission

Private database credentials, SMTP credentials, application passwords and other sensitive configuration values must not be included in the public repository or source code submission.

Composer dependencies can be restored using `composer install`.

The database schema allows the application database to be recreated without including existing user information or production records.

Testing evidence, security assessment findings and project development details are provided separately in the final project report.

## Author

**Nishtha Chaudhari**

Student ID: 000930353

Computer Systems Technology — Software Development

Mohawk College

Capstone — COMP 10202