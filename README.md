# PHP Dynamic CRUD Complete (with Auth)

Deploy this project in a directory served by your webserver (document root should be the `public/` folder).

Steps:
1. Edit `config/db.php` with your MySQL credentials.
2. Ensure `public/uploads/` and `sessions/` are writable by the webserver.
3. Serve the `public/` directory. Example (PHP built-in):
   php -S localhost:8000 -t public
4. Open `/login.php` and use an existing user in table `usuarios`, or run `/seed.php` to create an admin user `admin@localhost` / `admin123` (only if `usuarios` table exists).
5. After login you'll see the dashboard and can manage any table.

Security notes:
- This is a productivity/prototyping tool. Add CSRF, validation, roles and hardened input checks before production.
