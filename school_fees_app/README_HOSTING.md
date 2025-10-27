Running this app for free — recommended options and step-by-step

Overview
This PHP/MySQL app can't run on GitHub Pages. To run it for free you need a hosting provider that supports PHP+MySQL. Two practical free options are:

1) 000webhost / InfinityFree — shared free PHP hosting (easier for beginners)
2) Render (or Railway/Fly) + PlanetScale (free tiers) — more modern, uses GitHub integration; requires Docker or buildpack

Option A — 000webhost (quick, free, minimal setup)
1. Create an account at https://www.000webhost.com/ and create a new website.
2. Upload files
   - Use their File Manager in the control panel, or connect via FTP (they provide FTP credentials). Upload all project files to the public folder (usually `public_html` or `htdocs`).
3. Create a MySQL database in the 000webhost control panel and note host, DB name, username and password.
4. Copy `config.example.php` to `config.php` and update DB credentials. Alternatively edit `config.php` with the provided values.
5. Import the database schema: open phpMyAdmin (from control panel) and import `db.sql` found in the project root.
6. Open your site URL and run `/pages/migrate.php` (if necessary) to apply additional migrations.

Notes: Free shared hosts impose limits (disk, CPU, sleeping sites). They are simplest to get online fast.

Option B — Render + PlanetScale (git-based, more stable for development)
1. Push the project to GitHub.
2. Create a PlanetScale database (https://planetscale.com/) — free tier available. Create a branch (e.g., `main`) and deploy schema or use their CLI.
3. On PlanetScale, create a password for direct connections or use `pscale connect` during local development. PlanetScale is MySQL-compatible.
4. Add a `Dockerfile` to the repo (example below) so Render can build a predictable image.
5. On Render (https://render.com) create a new Web Service and connect your GitHub repo.
6. In Render service settings, add environment variables DB_HOST, DB_NAME, DB_USER, DB_PASS with values from PlanetScale (or your MySQL host).
7. Deploy. Visit the site and run `pages/migrate.php` to apply schema migrations.

Example minimal Dockerfile (add to repo root)
```
FROM php:8.1-apache
RUN a2enmod rewrite
RUN apt-get update && apt-get install -y libzip-dev unzip default-mysql-client \
  && docker-php-ext-install pdo pdo_mysql
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
CMD ["apache2-foreground"]
```

Final notes
- Don't commit `config.php` with credentials. Use `.gitignore` (provided).
- After deployment, visit `/pages/migrate.php` to add missing columns/tables (if needed).
- If you want, I can create the Dockerfile and `.github/workflows/ci.yml` for automatic deploys, or prepare step-by-step commands for the hosting option you pick.
