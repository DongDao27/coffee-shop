<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Coffee Shop Laravel Lab

Requires PHP 8.4 (tested with 8.4.25), Composer, Node.js 24, and the PHP extensions `pdo_sqlite`, `sqlite3`, and `fileinfo`.

```powershell
composer install
Copy-Item .env.example .env # First installation only
php artisan key:generate # First installation only
New-Item database/database.sqlite -ItemType File # Only if absent
php artisan migrate
php artisan db:seed
php artisan storage:link
npm ci
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`. The local database is `database/database.sqlite`. For an existing checkout, run `php artisan migrate` to apply new migrations. Keep your existing `.env`, database, and application key.

Run the Section 1 Query Builder demo with `php artisan app:query-builder-playground`. The command compares Query Builder with Eloquent and rolls back its sample inserts and updates.

## REST API

API base URL: `http://127.0.0.1:8000/api/v1`. Categories and products each expose GET list, POST, GET detail, PUT/PATCH, and DELETE. Send `Accept: application/json`; JSON request bodies containing Vietnamese must be encoded as UTF-8 in Windows PowerShell.

Products support `search`, `category_id`, and `sort=price_asc|price_desc`. Both lists paginate 10 rows per page. Successful creation returns 201, deletion 204, missing records 404, invalid input 422, and deleting a product used in a cart or order returns 409. An absent bearer token returns 401. Write requests require a verified administrator and the corresponding Sanctum token ability. Insufficient permissions return 403.

Create the 1,000 pagination demo categories explicitly (repeatable, without duplicate demo names):

```powershell
php artisan db:seed --class=PaginationDemoSeeder
```

This seeder is separate from the default seeds. Compare `/api/v1/categories?page=1` and `?page=2` to see distinct IDs. Local demo data is not included in Git.

Scramble documentation: `/docs/api`, OpenAPI JSON: `/docs/api.json` (local environment). Verify registered URLs with `php artisan route:list --path=docs`.

```powershell
php artisan test
vendor\bin\pint --test
composer validate
```

`tests/Feature/RestApiTest.php` verifies CRUD, validation, search/filter/sort, pagination, and repeatable demo seeds using SQLite `:memory:` configured in `phpunit.xml`. It does not reset the local learning database.

The suite passes **65 tests with 309 assertions**. Import `tests/postman/Coffee-App.postman_collection.json` into Postman and set its token variable using a token you create on `/api-tokens`. Use an administrator's token with all four abilities to run the full CRUD collection. The create requests capture record IDs for follow-up requests.

## Running the completed lab

The UI uses Blade, Tailwind 4, Sass and Livewire 3 with bundled Alpine. The homepage displays categories that contain products. Readding a cart product replaces its quantity. Checkout validates server data, rejects empty carts, and creates signed order pages. The web manifest and icons live under `public/`.

Authentication routes include `/register`, `/login`, `/forgot-password`, `/dashboard`, `/profile`, and `/api-tokens`. Register an account and use the link on the local verification page or in the local mail log. Profile and token management require recent password confirmation. Profile supports password changes, confirmed 2FA with authenticator and recovery codes, and account deletion. Copy API tokens when they are created.

Grant a verified account access to create and edit catalog entries, upload product images, and issue write-enabled API tokens:

```powershell
php artisan coffee:admin admin@example.com
```

Append `--revoke` to remove access. Existing write tokens lose write access when their account loses administrator privileges. Other verified accounts can create read tokens. On `/product-images`, administrators can upload JPEG, PNG or WebP files up to 2 MB.

For local work, run each command in a separate terminal:

```powershell
php artisan serve
npm run dev
php artisan queue:work --tries=3 --timeout=60
```

`MAIL_MAILER=log` sends local emails to the log. Run the queue worker to process order notifications. Daily logs are in `storage/logs/laravel-YYYY-MM-DD.log`. `/telescope` is available locally with development dependencies. To test optional Slack error alerts, set `LOG_CHANNEL=stack`, `LOG_STACK=daily,slack`, and add your webhook to `LOG_SLACK_WEBHOOK_URL` in your private environment.

Queue/scheduler demonstrations:

```powershell
php artisan lab:heartbeat
php artisan lab:heartbeat --queue
php artisan lab:heartbeat --queue --fail # Intentional failed-job example
php artisan queue:work --stop-when-empty --tries=1
php artisan queue:failed
php artisan schedule:list
php artisan schedule:run
```

The heartbeat runs every minute with `withoutOverlapping`. Use `schedule:work` only while observing locally, then stop it. An intentional failure remains visible in `queue:failed` after the demo. Tests use fake notifications and a separate in-memory SQLite database.

The lab's original source by nghuuquyen is the reference for the layouts, components, domain models and tests: https://github.com/nghuuquyen/lab-laravel-framework . This version adapts the code to the current project's schema and adds validation, signed-route enforcement, local-only tooling and security regression tests.

## Deploying on Vercel Hobby

Public demo: [coffee-shop-dongdao27.vercel.app](https://coffee-shop-dongdao27.vercel.app).

The project uses `Dockerfile.vercel` and FrankenPHP to serve only `public/`. Vercel provides HTTPS and a `vercel.app` hostname. The Docker build installs production PHP dependencies and compiles frontend assets.

1. Link the project with `vercel link` and select the Container framework preset. Connect a Neon Free PostgreSQL database and a public Vercel Blob store to Production. Set `DB_USE_DIRECT_URL=true` so Laravel uses Neon's direct connection for PostgreSQL transactions. The database integration supplies `DATABASE_URL_UNPOOLED` or `POSTGRES_URL_NON_POOLING`, and the store supplies `BLOB_READ_WRITE_TOKEN`. Set `APP_URL` to the project's canonical HTTPS URL and store stable, random values for `APP_KEY` and `CRON_SECRET` as secrets.
2. From a trusted terminal with `pdo_pgsql` enabled, set `APP_ENV=production`, `DB_CONNECTION=pgsql`, and `DB_USE_DIRECT_URL=true` for the command session. Run `vercel env run --environment production -- php artisan migrate --force`. For a new database, run `vercel env run --environment production -- php artisan db:seed --force` once to load the sample catalog. Use a separate database and application key for previews.
3. Run `vercel deploy --prod`. Check `/up`, the homepage, and a checkout on the public HTTPS URL.

Production uses PostgreSQL for sessions, cache and jobs, and Vercel Blob for uploaded images. The Hobby cron calls `/internal/vercel-cron` daily at approximately 00:00 UTC and processes up to three jobs per invocation. Use an independent Laravel queue worker with the same production environment when notifications need faster delivery. The local scheduler runs every minute for the lab.

For real verification, password reset and order emails, set `MAIL_MAILER=smtp` and configure the SMTP provider's connection variables and verified sender. The container defaults to an in-memory mail transport until SMTP is configured.

[Vercel Laravel deployment guide](https://vercel.com/kb/guide/laravel-php-with-docker) · [Vercel Cron limits](https://vercel.com/docs/cron-jobs/usage-and-pricing)

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
