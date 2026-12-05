# Optiwire demo

The Optiwire playground (`/`) and docs (`/docs`) as a regular Laravel app. It installs
the package from the parent directory, so it always runs the code in this repository.

This folder is not part of the package: `.gitattributes` keeps it out of what
`composer require mateffy/optiwire` downloads.

## Run it locally

```bash
cd demo
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan serve
```

## How the data works

Every page load reseeds the demo data, so each visit starts fresh. With
`DEMO_ISOLATE=true` (the default in `.env.example`), every visitor gets a SQLite
file of their own in `storage/demo`, copied from a migrated and seeded template, so
people on the public demo don't reset each other. Files nobody touched for six
hours are deleted. Keep the app on a single replica: the files live on its disk.

## Deploying

Composer would normally symlink the package from `..`. On a server, copy it instead,
so the app doesn't depend on the rest of the repository at runtime:

```bash
COMPOSER_MIRROR_PATH_REPOS=1 composer install --no-dev --optimize-autoloader
```

## The package's tests

The package's browser tests (`composer test-browser` in the repository root) run
this same code through Testbench, with `DEMO_ISOLATE` off.
