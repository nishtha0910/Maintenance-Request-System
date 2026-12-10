Maintenance Request System
Capstone — COMP 10202, Mohawk College

Author: Nishtha Chaudhari (000930353)
- Live website: https://maintenance-request-system-ivory.vercel.app/login.php
- Repository: https://github.com/nishtha0910/Maintenance-Request-System
Overview
Tenants register, sign in, manage profiles, submit maintenance requests, view history and comment. Administrators review requests, change status and priority, add resolution notes, delete requests, manage roles and review notifications. The application uses PHP, HTML, CSS, JavaScript and MySQL/MariaDB; Vercel and alwaysdata provide hosted deployment.
Requirements
- PHP 8.4 recommended (PHPUnit 11 requires PHP 8.2 or later; check Composer platform requirements). Enable mysqli, mbstring, openssl, session, DOM, XML, XMLWriter, libxml, tokenizer and ctype.
- Apache/XAMPP, MySQL or MariaDB, Composer 2, and Chrome. Node.js/npm are needed for Newman.
Local setup (Windows / XAMPP)
1. Extract the project to C:\xampp\htdocs\maintenance-request-system. Open this directory in VS Code.
2. In the terminal run composer install. Dependencies are restored from composer.lock.
3. Start Apache and MySQL. In phpMyAdmin create an empty database maintenance_request_system with utf8mb4 collation. Select it and import database/schema.sql once. This is a fresh-schema reconstruction from the supplied migrations and application queries; it contains no user records. Do not also run the individual migrations on the same database.
4. The default local DB connection is localhost/root with no password, as in standard XAMPP. If different, configure LOCAL_DB_HOST, LOCAL_DB_USER, LOCAL_DB_PASSWORD, LOCAL_DB_NAME in the Apache environment or configure config/database.php locally without committing secrets. .env.example is a reference, not an automatically loaded file.
5. For email features, copy config/mail.local.example.php to config/mail.local.php and enter your own SMTP email/app password. Do not commit that file. For safe testing use a dedicated mailbox.
6. Open http://localhost/maintenance-request-system/login.php (adjust port if Apache uses 8081). Register two disposable accounts. In phpMyAdmin set the intended administrator's users.role to admin; leave the tenant role as tenant. No accounts are seeded.
Testing
PHPUnit
Run vendor\bin\phpunit.bat on Windows or php vendor/bin/phpunit on Linux/macOS. phpunit.xml discovers the supplied PHP test classes.
Postman / Newman
The supplied historical collections are retained with credentials and saved responses sanitized. They are not guaranteed to replay unchanged. tests/Postman/Local_Regression.postman_collection.json is a new local regression template with separate tenant and admin login, dynamically captured CSRF tokens/request IDs, and deletion of its own disposable request. It was not execution-tested here and is not the exact collection that produced the final report's 33 assertions.
Use a disposable database, not the live site. In PowerShell set TEST_ADMIN_EMAIL, TEST_ADMIN_PASSWORD, and TEST_TENANT_PASSWORD as session environment variables with your local test credentials. Optionally set TEST_BASE_URL to the localhost project URL. Run powershell -ExecutionPolicy Bypass -File tests/Postman/run-newman.ps1. The runner creates a unique tenant account, and the suite deletes its own request at the end; remove the disposable tenant afterward. Do not save passwords in the repository. Alternatively import the local collection in Postman and supply those variables manually.
Katalon Recorder
All 27 individual clickpath JSON exports are in tests/Katalon/MaintenanceRequestSystem/. These are preserved browser interaction exports, not necessarily native importable Katalon suites; use your existing recorder suite or a compatible clickpath importer. Re-enter test passwords and adjust account emails, URLs and request IDs for your disposable database. Some exports omit assertions, so retain the original recorder suite privately for full regression testing. Tests change passwords and delete requests: never run against production data.
Deployment
vercel.json and the public CA certificates are included. Set the hosted DB and SMTP environment variables listed in .env.example privately in Vercel. The supplied DEPLOYMENT.md describes the earlier Aiven deployment; the final database is alwaysdata MariaDB. Use the actual provider host, port, database and TLS CA configuration, and never commit credentials.
Project layout
- Root PHP pages: browser workflows
- api/: JSON endpoints and hosted router
- includes/: validation, authentication, sessions and helpers
- assets/: styles and scripts
- config/: database connection, public CA certificates and mail template
- database/: original SQL migrations and clean combined schema
- tests/: PHPUnit, Katalon and Postman files
- scripts/: diagnostic scripts
Submission verification
This copy excludes Git history, dependency cache/vendor, local SMTP configuration and an unrelated terminal-output file. No original Newman result text or full integration runner was present in the uploaded project; the report contains the supplied testing evidence separately. The combined schema, new API template and runner require local execution to verify.