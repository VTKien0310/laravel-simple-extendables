<!--
Template for a project's README.md. To use it:

1. Copy this file to the project root as README.md.
2. Replace every {{PLACEHOLDER}}. No "{{" may remain.
3. Delete each section that does not apply, and add the project's own. Sections that only some projects need start with
   an "Optional" comment.
4. Delete this comment and every "Optional" comment.
-->

# {{PROJECT_NAME}}

{{ONE_LINE_DESCRIPTION}}

## Project specification

- Laravel {{LARAVEL_VERSION}}
- Composer 2
- Timezone: UTC

## System requirement

- PHP {{PHP_VERSION}}
- {{DATABASE_AND_VERSION, e.g. MySQL, MariaDB, or Postgres}}
- {{CACHE_STORE_AND_VERSION, e.g. Redis or Valkey}}

## Drivers and engines

- Application server: {{APPLICATION_SERVER, e.g. PHP-FPM or FrankenPHP}}
- Authentication: {{AUTHENTICATION, e.g. Laravel Sanctum}}
- Queue driver: {{QUEUE_DRIVER, e.g. Redis}}
- Cache driver: {{CACHE_DRIVER, e.g. Redis}}
- Storage: {{STORAGE, e.g. Amazon S3 or local disk}}
- Logging: {{LOG_DESTINATION}}

## Dependencies

- [PEST for testing](https://pestphp.com/)
- [Laravel Telescope for debugging](https://laravel.com/docs/{{LARAVEL_VERSION}}.x/telescope)
- [Laravel Sail for local development](https://laravel.com/docs/{{LARAVEL_VERSION}}.x/sail)
- [Laravel Sanctum for authentication](https://laravel.com/docs/{{LARAVEL_VERSION}}.x/sanctum)
- [Laravel Horizon for queue management](https://laravel.com/docs/{{LARAVEL_VERSION}}.x/horizon)
- {{OTHER_DEPENDENCIES, each with a link and its purpose}}

## Structure

The architecture principles, inspiration, and the role of each `app/` and `tests/` directory are described in
[Architecture and coding conventions](doc/conventions-and-standards/architecture-and-coding.md).

## Set up the codebase

### Get the documentation submodules

<!-- Optional: keep when the project's documentation lives in git submodules. -->

`{{DOCS_SUBMODULE_PATH}}` is a git submodule backed by its own repository. It is empty after a plain `git clone`. Pull
it in with:

```shell
git submodule update --init --recursive
```

(or clone with `git clone --recurse-submodules <repo-url>` in the first place).

To pull later upstream changes, run:

```shell
git submodule update --remote --merge {{DOCS_SUBMODULE_PATH}}
```

### Config .env

```shell
cp .env.example .env
```

Important fields:

- APP_*
- DB_*
- REDIS_*
- CACHE_*
- QUEUE_*
- LOG_*
- MAIL_*
- FILESYSTEM_*
- AWS_*
- AUTH_*
- PEST_*
- {{PROJECT_SPECIFIC_VARIABLE_GROUPS}}

### Install dependencies

#### For local development environment

```shell
composer install
```

#### For production environment

```shell
composer install --no-dev
```

### Laravel Sail (for local development environment)

<!-- Optional: keep when the project uses Laravel Sail. -->

You can use the pre-installed [Laravel Sail](https://laravel.com/docs/{{LARAVEL_VERSION}}.x/sail) to quickly get
started. Run:

```shell
./vendor/bin/sail up
```

Configure your Laravel Sail instance through the `.env` file. Run the PHP, Composer, and Artisan commands in this
document inside the PHP container, which `./vendor/bin/sail shell` opens.

### Generate secrets

#### JWT RSA key

<!-- Optional: keep when the project signs or verifies JWTs with its own RSA key pair. -->

Generate a key pair once after cloning, then set the paths of both files in `.env`. Make sure that Git ignores both
files, and never commit them.

```shell
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:4096 -out storage/app/jwt_private.key
openssl pkey -in storage/app/jwt_private.key -pubout -out storage/app/jwt_public.key
```

#### Peppers and hash keys

<!-- Optional: keep when the project defines its own peppers, HMAC keys, or similar secrets. -->

Generate a distinct value for each variable below, and add it to your local `.env` or the deployment's secret store.
Never commit these values.

```shell
openssl rand -base64 32
```

- `{{SECRET_VARIABLE}}`: {{WHAT_IT_PROTECTS_AND_WHAT_BREAKS_WHEN_IT_IS_ROTATED_OR_LOST}}

### Initialize

#### For local development environment

> **Warning:** `migrate:fresh` drops every table in the database. Never run it in production.

```shell
php artisan key:generate
php artisan migrate:fresh
php artisan db:seed
php artisan optimize
```

Run `php artisan optimize` again after you change `.env`, a file in `config/`, or a route definition.

#### For production environment

Generate `APP_KEY` once, with `php artisan key:generate --show`, and store it with the other production secrets.
Replacing it makes existing encrypted data and sessions unreadable. Then run:

```shell
php artisan migrate --force
php artisan optimize
```

#### Seed data for local development

<!-- Optional: keep when the project has a DevelopmentSeeder. -->

Run it after `php artisan db:seed`:

```shell
php artisan db:seed --class=DevelopmentSeeder
```

### Laravel Horizon

<!-- Optional: keep when the project manages its queues with Laravel Horizon. Otherwise, describe its queue workers. -->

For the production environment, follow
the [official documentation](https://laravel.com/docs/{{LARAVEL_VERSION}}.x/horizon#deploying-horizon). For a local
development environment, you can start Horizon in the background:

```shell
php artisan horizon &
```

To check Horizon status:

```shell
php artisan horizon:status
```

To stop Horizon, or to restart it when a process monitor keeps it running:

```shell
php artisan horizon:terminate
```

### Scheduler

<!-- Optional: keep when the project uses the Laravel scheduler. Otherwise, describe what starts its scheduled jobs. -->

For the production environment, add this cron entry:

```
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

For a local development environment, you can start the scheduler in the background:

```shell
php artisan schedule:work &
```

## Code quality

Linting, static analysis, and testing are described in [Code quality](doc/conventions-and-standards/code-quality.md).
Before you run the tests, configure the `PEST_*` fields in `.env` following `.env.example`, and create the database
named by `PEST_DB_DATABASE`.

## Filesystem

When you use a shared S3 bucket for local development, set `FILESYSTEM_ROOT_DIR` in `.env` to `local`, so that local
files stay apart from the other environments' files. The `filesystems.root_dir` config reads this variable.

## Macros

Macros are registered in `ExtendableServiceProvider.php`

### Query builder macros

- whereEmpty
- whereNotEmpty

### Str macros

- replaceSlash
- hashSha256
- hashEachByteSha256

### Collection macros

- toEnumValues

## Production deployment

- Hosting: {{HOSTING_AND_SERVICES}}
- Configuration: {{HOW_ENVIRONMENT_VARIABLES_AND_SECRETS_REACH_THE_APPLICATION}}
- Queues: {{QUEUE_WORKERS}}
- Scheduling: {{SCHEDULER}}
- Logging: {{LOG_DESTINATION}}

{{DEPLOYMENT_STEPS, with the branch, command, and checks for each target environment}}

## API documentation

API endpoints are documented in `{{API_DOCS_PATH}}` as {{API_DOCS_FORMAT, e.g. Postman collections or OpenAPI}}.

<!-- Optional: keep when the project documents its API as Postman collections. -->

The authoring rules are in
[`.agents/skills/api-docs/references/REFERENCE.md`](.agents/skills/api-docs/references/REFERENCE.md).

## System specification

<!-- Optional: keep when the repository includes the system's specifications. -->

`{{SPECIFICATION_PATH}}` contains the system's specifications. {{WHERE_AND_HOW_TO_CHANGE_THEM}}

## Conventions and standards

- [Architecture and coding conventions](doc/conventions-and-standards/architecture-and-coding.md)
- [Code quality](doc/conventions-and-standards/code-quality.md)
- [Security](doc/conventions-and-standards/security.md)
- [Git](doc/conventions-and-standards/git.md)

## Design and decision documentation

Documentation for design and decision reasoning is available in the [doc/design-and-decision](doc/design-and-decision)
directory.
