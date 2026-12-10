# Vercel and alwaysdata Deployment

The existing XAMPP pages continue to work locally. Vercel routes requests through `api/vercel.php`, which allows only known public pages. Private PHP, SQL, dependency and configuration files cannot be requested through this entry point.

## Database

The application uses MariaDB hosted on alwaysdata. Import the application database schema into the alwaysdata database and run `database/app_sessions.sql` if the session table has not already been created.

The application previously used Aiven MySQL before migrating to alwaysdata MariaDB.

Database connections use TLS encryption with server certificate verification.

Sessions expire after 30 minutes of inactivity. The database session handler uses per-session advisory locks and a separate connection from application transactions.

## Vercel Project

Use Other, root `./`, Node.js 22.x, and leave build/output overrides unset.

`vercel.json` builds one PHP function with the community `vercel-php@0.9.0` runtime (PHP 8.5), plus static assets. Composer dependencies are installed by that runtime.

Verify the deployed application workflows before submission.

Set the following private environment variables in Vercel:

| Environment Variable | Value |
|---|---|
| APP_ENV | production |
| DB_HOST | mysql-nishtha.alwaysdata.net|
| DB_PORT | 3306 |
| DB_NAME | nishtha_maintenance_system |
| DB_USER |nishtha |
| DB_PASSWORD | password |
| APP_URL |     https://maintenance-request-system-ivory.vercel.app |


Configure any additional TLS-related environment variables required by the application's database configuration.

Database and SMTP credentials must be stored securely in Vercel environment variables and must not be committed to GitHub.

Do not commit passwords, private environment files or `config/mail.local.php`.

The `.vercelignore` file excludes local secrets, tests and SQL exports. Preview deployments must not share a production database unless intentionally authorized.

## Database Migration

The application database was migrated from Aiven MySQL to alwaysdata MariaDB.

A complete SQL backup was created and imported into the new database. Row counts were compared across all eight tables to verify that the existing data was preserved.

The database connection was verified using TLS encryption with server certificate and hostname verification.

## After Deployment

- Check the root redirect and CSS styling.
- Verify user registration and login.
- Confirm sessions remain active across multiple requests.
- Create a maintenance request and verify that it appears in the request history.
- Verify logout functionality.
- Check administrator status and priority updates.
- Verify tenant access restrictions and API authorization.
- Test password-reset email using the final `APP_URL`.
- Confirm that `/config/database.php`, `/composer.json` and `/tests/` are not publicly accessible.
- Verify that newly submitted requests are stored in the alwaysdata database.

Existing application data was preserved during the database migration.

## Deployed Website

https://maintenance-request-system-ivory.vercel.app/

## GitHub Repository

https://github.com/nishtha0910/Maintenance-Request-System