# Laravel Simple Extendables

## About

A simple and opinionated library contains base code, helpers, and templates for building APIs using
Laravel

## Inspiration

- [Laravel beyond CRUD: Domain oriented Laravel](https://online.fliphtml5.com/pbudi/dfap/#p=6)
- [Laravel beyond CRUD: Working with data](https://online.fliphtml5.com/pbudi/dfap/#p=6)
- [Laravel beyond CRUD: Actions](https://online.fliphtml5.com/pbudi/dfap/#p=6)
- [Laravel beyond CRUD: Models](https://online.fliphtml5.com/pbudi/dfap/#p=6)
- [Laravel beyond CRUD: Testing domains](https://online.fliphtml5.com/pbudi/dfap/#p=7)
- [Effective Eloquent queries](https://laravel-news.com/effective-eloquent)
- [JSON API specification's query string format](https://jsonapi.org/format/#fetching)
- [State machines in Laravel](https://www.youtube.com/watch?v=1A1xFtlDyzU)

## System requirement

PHP 8.3 or above

## Set up a project

These steps set up a Laravel application with the library and its codebase structure. The code targets Laravel 11 or
later; for an older version, see also [Laravel 10 and earlier](#laravel-10-and-earlier). The examples use an invented
`Article` feature and `Admin` HTTP module. Replace them with your own.

### 1. Codebase structure

```text
app/
├── Console/
│   ├── ArtisanCommand/registry.php   directories of the features' Artisan commands
│   ├── Queue/                        queue names
│   └── console.php                   schedule and closure-based commands
├── Constants/, Enums/                application-wide constants and enums
├── Extendables/                      this library
├── Features/{Feature}/               business code: Actions/, Commands/, Models/, Queries/, Validators/, ...
├── Http/
│   ├── MiddlewareConfiguration.php   application-wide middleware
│   ├── {Module}/                     one module per API audience, e.g. Admin, Public, Webhook
│   │   ├── {module}.php              the module's prefix, route name, and middleware
│   │   └── Endpoints/{Resource}/     the resource's controller and routes file
│   └── Sharable/                     controllers shared by several modules
├── Ports/{Service}/                  integrations with external services
└── Providers/                        application-wide service providers
bin/pest-suite                        test runner
doc/
├── conventions-and-standards/        convention documents
└── design-and-decision/              the project's design and decision records
tests/
├── Architecture/, Console/, Extendables/, Features/, Http/, Integration/, Ports/
├── Factories/                        test data factories
└── Support/                          test helpers
```

Create a directory only when the project needs it.
[Architecture and coding conventions](Extendables/Templates/Doc/architecture-and-coding.md) describes every directory,
including those inside a feature, with an example of each class type.

### 2. Install the library

1. Copy the `Extendables` directory, or only the files you need, to `app/Extendables`.
2. Load the helpers in `composer.json`, then run `composer dump-autoload`:

   ```json
   {
       "autoload": {
           "files": [
               "app/Extendables/extendable_helpers.php"
           ]
       }
   }
   ```

3. Register the service provider in `bootstrap/providers.php`:

   ```php
   return [
       App\Providers\AppServiceProvider::class,
       App\Extendables\Providers\ExtendableServiceProvider::class,
   ];
   ```

4. The mail and notification ports expect the user model at `App\Features\User\Models\User`. Move the project's user
   model there and update its references, such as `config/auth.php`. When the project has no such model, change the type
   in `MailPort`, `NotificationPort`, and their implementations.

Install `league/flysystem-aws-s3-v3` when the project stores files on Amazon S3, and also `aws/aws-sdk-php` when it serves
them through CloudFront.

### 3. Connect the application

`bootstrap/app.php` loads the HTTP modules, the console files, the middleware, and the library's exception handler, which
renders every error as JSON:

```php
use App\Extendables\Core\Http\Exception\JsonApiExceptionHandler;
use App\Http\MiddlewareConfiguration;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../app/Console/console.php',
        health: '/up',
        then: function () {
            // One line per HTTP module.
            Route::group([], app_path('Http/Admin/admin.php'));
        }
    )
    ->withCommands(require __DIR__.'/../app/Console/ArtisanCommand/registry.php')
    ->withMiddleware(new MiddlewareConfiguration)
    ->withExceptions(new JsonApiExceptionHandler)
    ->create();
```

This replaces Laravel's `routes/` directory. In an application that still uses it, keep the `web` and `api` arguments of
`withRouting()` until you have moved those routes.

`app/Http/MiddlewareConfiguration.php` holds the application-wide middleware. `EnsureRequestWantJsonMiddleware` adds the
`Accept: application/json` header to incoming requests:

```php
namespace App\Http;

use App\Extendables\Core\Http\Middleware\EnsureRequestWantJsonMiddleware;
use Illuminate\Foundation\Configuration\Middleware;

class MiddlewareConfiguration
{
    public function __invoke(Middleware $middleware): void
    {
        $middleware->append([
            EnsureRequestWantJsonMiddleware::class,
        ]);
    }
}
```

`app/Console/ArtisanCommand/registry.php` lists the directories that hold Artisan commands. Return an empty array until a
feature has one:

```php
return [
    __DIR__.'/../../Features/Article/ArtisanCommands',
];
```

`app/Console/console.php` holds the schedule. Create it even when it is empty, because `bootstrap/app.php` loads it:

```php
use App\Features\Article\ArtisanCommands\PurgeArchivedArticlesArtisanCommand;
use Illuminate\Support\Facades\Schedule;

Schedule::command(PurgeArchivedArticlesArtisanCommand::class)->daily()->onOneServer();
```

When the project uses queues, keep their names in one place. Jobs and mails then call `QueueManager` instead of
repeating a string:

```php
// app/Console/Queue/QueueNameEnum.php
namespace App\Console\Queue;

enum QueueNameEnum: string
{
    case FILE_PROCESSING = 'file-processing';
    case NOTIFICATION = 'notification';
}

// app/Console/Queue/QueueManager.php
namespace App\Console\Queue;

class QueueManager
{
    public static function fileProcessingQueue(): string
    {
        return QueueNameEnum::FILE_PROCESSING->value;
    }

    public static function notificationQueue(): string
    {
        return QueueNameEnum::NOTIFICATION->value;
    }
}
```

Start the workers with every queue name, for example
`php artisan queue:work --queue=notification,file-processing`. When an environment names its queues differently, such as
by URL on Amazon SQS, return a `config()` value from `QueueManager`.

### 4. Add an HTTP module and a feature

1. Create the module's route file and load it in `bootstrap/app.php`, as in step 3:

   ```php
   // app/Http/Admin/admin.php
   use App\Extendables\Core\Http\Route\RouteInvoker;
   use Illuminate\Support\Facades\Route;

   Route::prefix('api/admin')
       ->as('api.admin.')
       ->middleware(['api', 'auth:admin'])
       ->group(function () {
           // Loads app/Http/Admin/Endpoints/Article/admin-article-routes.php
           RouteInvoker::invokeResourceRoute('article', 'Http/Admin', 'admin');
       });
   ```

   Replace `auth:admin` with a guard defined in `config/auth.php`. Without an authentication middleware, the module is
   public.

2. Create the resource's routes file and controller in the module's `Endpoints/` directory:

   ```php
   // app/Http/Admin/Endpoints/Article/admin-article-routes.php
   use App\Http\Admin\Endpoints\Article\AdminArticleController;
   use Illuminate\Support\Facades\Route;

   Route::controller(AdminArticleController::class)
       ->prefix('articles')
       ->name('articles.')
       ->group(function () {
           Route::get('/', 'index')->name('index');
       });
   ```

3. Put the business code in `app/Features/Article/`. The controller calls it and does nothing else:

   | Class                                           | Role in `GET /api/admin/articles`                       |
   |:------------------------------------------------|:--------------------------------------------------------|
   | `AdminArticleController`                        | Authorizes, validates, calls the Action, and responds   |
   | `Features/Article/Actions/ListArticleAction`    | Runs the queries                                        |
   | `Features/Article/Queries/IndexArticleQuery`    | Applies the `filter` and `sort` query strings           |
   | `Features/Article/Responses/ArticleResponder`   | Builds the response                                     |
   | `Features/Article/ApiResources/ArticleResource` | Turns the model into response fields                    |

4. In `AppServiceProvider`, bind the interfaces of `app/Ports/`, and add the models used in polymorphic relationships to
   `Relation::enforceMorphMap()`.

[Class types](Extendables/Templates/Doc/architecture-and-coding.md#class-types) has the code of each of these classes.

`RouteInvoker` adds `Endpoints/` to the module's path. Earlier versions did not. When you update an application that keeps
its routes files elsewhere, move them into `Endpoints/`, or load them with `RouteInvoker::invokeRoute()`, which takes a path
relative to `app/`.

### 5. Configure the application

Add the variables of `Extendables/Templates/.env.template` to `.env` and `.env.example`. Then update these files:

- `config/filesystems.php`: add the keys below at the top level. [Filesystem](#filesystem) describes the other keys.

  ```php
  'root_dir' => env('FILESYSTEM_ROOT_DIR', ''),

  'temp_url_duration' => (int) env('FILESYSTEM_TEMP_URL_DURATION', 30),
  ```

- `config/database.php`: add a `testing` connection. Copy the connection of the project's database, replace its `DB_*`
  variables with `PEST_DB_*`, and remove its `url` key. A database URL overrides the other keys, so it could point the
  tests at the development database.

  ```php
  'testing' => [
      'driver' => 'mysql',
      'host' => env('PEST_DB_HOST', '127.0.0.1'),
      'port' => env('PEST_DB_PORT', '3306'),
      'database' => env('PEST_DB_DATABASE', 'testing'),
      'username' => env('PEST_DB_USERNAME', 'root'),
      'password' => env('PEST_DB_PASSWORD', ''),
      'charset' => 'utf8mb4',
      'collation' => 'utf8mb4_unicode_ci',
      'prefix' => '',
      'strict' => true,
  ],
  ```

- `config/mail.php`: optionally add `'brand' => ['name' => '...']`, which `ExtendableMailable` puts in mail subjects. The
  default is `app.name`.
- `RemoteLogPort` writes to the `slack` log channel. Set `LOG_SLACK_WEBHOOK_URL` in the environments that use it.
- `lang/en/validation.php`: copy `Extendables/Templates/Lang/validation.php` there to return error codes instead of
  sentences for validation errors.

### 6. Set up tests and static analysis

1. Install the tools. Pest brings the PHPUnit version that it needs:

   ```shell
   composer remove --dev phpunit/phpunit --no-update
   composer require --dev pestphp/pest pestphp/pest-plugin-laravel larastan/larastan laravel/pint --with-all-dependencies
   ```

2. Copy `Extendables/Templates/Test/` into `tests/`, and `Extendables/Templates/Bin/pest-suite` to `bin/pest-suite`.
3. Add the Composer scripts listed in
   [Code quality](Extendables/Templates/Doc/code-quality.md#composer-scripts).
4. In `phpunit.xml`, define one test suite per directory of `tests/` that the project uses, and point the tests at their
   own database and Redis databases:

   ```xml
   <testsuites>
       <testsuite name="Features">
           <directory>tests/Features</directory>
       </testsuite>
       <testsuite name="Http">
           <directory>tests/Http</directory>
       </testsuite>
   </testsuites>
   <php>
       <env name="APP_ENV" value="testing"/>
       <env name="CACHE_STORE" value="redis"/>
       <env name="DB_CONNECTION" value="testing"/>
       <env name="MAIL_MAILER" value="array"/>
       <env name="QUEUE_CONNECTION" value="sync"/>
       <env name="REDIS_DB" value="10"/>
       <env name="REDIS_CACHE_DB" value="11"/>
   </php>
   ```

   Remove Laravel's default `DB_DATABASE` and `DB_URL` entries.

5. In `tests/Pest.php`, bind the test case to each directory. The tests flush Redis, so check first that the process uses
   the databases reserved for tests:

   ```php
   use Illuminate\Foundation\Testing\RefreshDatabase;
   use Illuminate\Support\Facades\Redis;
   use Tests\Support\ParallelWorkerRedisDatabases;
   use Tests\TestCase;

   // Must run before any test boots the application.
   ParallelWorkerRedisDatabases::applyToWorkerEnvironment();

   pest()->in('Features', 'Http')
       ->extend(TestCase::class)
       ->use(RefreshDatabase::class)
       ->beforeEach(function (): void {
           $actual = [
               'default' => (string) config('database.redis.default.database'),
               'cache' => (string) config('database.redis.cache.database'),
           ];

           if ($actual !== ParallelWorkerRedisDatabases::expected()) {
               throw new RuntimeException('Refusing to flush Redis: run `php artisan optimize:clear` first.');
           }

           Redis::connection('default')->flushdb();
           Redis::connection('cache')->flushdb();
       });
   ```

6. Create the database named by `PEST_DB_DATABASE`. Its user needs the privilege to create databases, because each
   parallel worker gets its own.
7. Create `phpstan.neon`:

   ```neon
   includes:
       - vendor/larastan/larastan/extension.neon

   parameters:
       level: 8
       paths:
           - app/
       excludePaths:
           analyse:
               - app/Extendables
       # Read enum casts from the model's `casts()` method instead of the column type.
       parseModelCastsMethod: true
   ```

Redis databases 8 to 11 are reserved for the tests, which flush them. When the project does not use Redis, set `CACHE_STORE`
to `array`, and leave out the `REDIS_*` entries, `ParallelWorkerRedisDatabases`, and the `beforeEach`.
[Parallel runs](Extendables/Templates/Doc/code-quality.md#parallel-runs) explains when to run the tests in one process.

### 7. Project documentation and AI agent setup

The project README, the agent guide, and the review skills link to each other and to the convention documents by
relative path. Copy them from `app/Extendables/Templates/` to these locations so the links work unchanged:

| Template             | Copy to                          |
|:---------------------|:---------------------------------|
| `README.template.md` | `README.md`                      |
| `AGENTS.template.md` | `AGENTS.md`                      |
| `Doc/*.md`           | `doc/conventions-and-standards/` |
| `Skills/*`           | `.agents/skills/`                |
| `Bin/pest-suite`     | `bin/pest-suite`                 |

- Replace every `{{PLACEHOLDER}}` in `README.md` and `AGENTS.md`, delete the sections that do not apply, and add the
  project's own content.
- Create `doc/design-and-decision/` for the project's design and decision records, which both files link to.
- Copy `code-review` together with `pr-review`, and `security-review` together with `security-pr-review`. Each pair
  shares one `references/REFERENCE.md`.
- Copy `comment-purge` together with `technical-writing`, whose prose rules it applies.
- `git-branching` and `git-commit` read `doc/conventions-and-standards/git.md` by section number.
- Copy `api-docs` only when the project documents its API as Postman collections. Leave it out for another format, such
  as OpenAPI. The skill is a starting point:
    - Replace every `{{API_DOCS_PATH}}` in its `SKILL.md` and `references/REFERENCE.md` with the same path as in
      `AGENTS.md`, without a trailing slash. Leave `{{baseUrl}}`, `{{accessToken}}`, and `{{variables}}` as they are:
      they are Postman syntax.
    - Add the project's modules, headers, and shared errors to **Project-specific rules** in `references/REFERENCE.md`.
- For Claude Code, link its paths to the same files from the project root. This replaces the `CLAUDE.md` that a new Laravel
  application can contain:

```shell
ln -sf AGENTS.md CLAUDE.md
mkdir -p .claude && ln -s ../.agents/skills .claude/skills
```

When you have copied everything you need, delete `app/Extendables/Templates`. Otherwise Composer, Pint, and PHPStan treat
its files as application code.

### 8. Check the setup

```shell
composer dump-autoload
php artisan route:list
composer test
composer lint
composer analysis
```

`route:list` shows the routes of each module. `composer test` fails while the project has no test, so add the first one
before you run it.

### Laravel 10 and earlier

These versions do not have `Application::configure()`. Make the connections of steps 2 and 3 here instead:

| Purpose          | Location                                                                                                         |
|:-----------------|:-----------------------------------------------------------------------------------------------------------------|
| Service provider | The `providers` array in `config/app.php`                                                                        |
| Module routes    | `$this->routes()` in `app/Providers/RouteServiceProvider.php`: `Route::group([], app_path('Http/Admin/admin.php'))` |
| Middleware       | The `$middleware` array in `app/Http/Kernel.php`                                                                 |
| Artisan commands | `$this->load()` in `commands()` of `app/Console/Kernel.php`, once per directory                                  |
| Schedule         | `schedule()` in `app/Console/Kernel.php`                                                                         |

For the exception handler, replace the default import in `app/Exceptions/Handler.php`:

```php
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
```

With the library's handler class:

```php
use App\Extendables\Core\Http\Exception\JsonApiClassicExceptionHandler as ExceptionHandler;
```

## Library structure

- Core/
    - Cache/
        - CacheHelper.php: helper class to interact with cache storage
        - RedisCacheHelper.php: helper class to interact with Redis cache storage
    - Http/
        - Controllers/: controller templates
        - Enums/: HTTP related enum templates
        - Exception/
            - JsonApiExceptionHandler.php: customized exception handler for Laravel >= 11 (`bootstrap/app.php`)
            - JsonApiClassicExceptionHandler.php: customized exception handler for Laravel < 11 (`app/Exceptions/Handler.php`)
            - HasSideEffectsException.php: base class for custom exceptions that apply side effects (e.g. headers, cookies) to the rendered response
            - ExtendableException.php: interface for making custom exceptions that can be rendered by the library's ExceptionHandler
            - InvalidFilterQueryStringException.php: thrown (HTTP 400) when the `filter` query string is malformed, e.g. `filter[field][]=value`
        - Middleware/: middleware templates
        - Request/
            - States/: manage request data and information
                - QueryString/: states from query string
                    - JsonApi/: query string state following the JSON API specification's query string format
                    - FilterQueryStringState.php: filter query string state
                    - FilterCondition.php: represent a filter condition (field:value) of the query string
                    - OnlyQueryStringState.php: only query string state
                    - PaginateQueryStringState.php: pagination query string state
                    - RelationQueryStringState.php: relationship query string state
                    - SortQueryStringState.php: sort query string state
                    - SortCondition.php: represent a sort condition (field:sort direction) of the query string
        - Resource/: base API resource classes for transforming data for JSON responses
        - Response
            - ResponseBuilder.php: build responses following a format
            - Responder.php: utilize ResponseBuilder to create responses for better code reuse
        - Route
            - RouteInvoker.php: helper class to create modular routing definition; loads
              `{module}/Endpoints/{Resource}/{prefix}-{resource}-routes.php`
        - RouteDocumentation/: attributes to document triggering route in controllers
    - Mail/
        - ExtendableMailable.php: base class for the application's mails
    - Models/
        - Queries/
            - Filters/: base filter classes (exact, partial, created from/to, greater/less than, inclusive/exclusive between `filter[field]=min,max`)
            - Sorts/: base sort classes
            - CountQuery.php: executes count on a query
            - IndexQuery.php: applies filters and sorts to a query based on the query string state
            - OffsetPaginateQuery.php: executes offset (page number) pagination on a query based on the query string state
            - CursorPaginateQuery.php: executes cursor pagination on a query based on the query string state (`page[cursor]`)
        - Traits/: reusable model traits
    - Ports/: external or third party services interaction
        - File/: `FileStoragePort` with S3, S3 + CloudFront and local disk implementations sharing `FlysystemFileStoragePort`
            - Exceptions/: `FileStorageException` (an `ExtendableException`) thrown by the file storage ports
        - Mail/
        - Notification/
    - Utils/
        - Base64Handling/: handling of base64 content sent through HTTP request
        - FileHandling/: handling of basic text file
        - Enum.php: reusable enums
        - ValueObject.php: used to structure data instead of using unstructured and hard to predict arrays
- Providers/
    - ExtendableServiceProvider.php: the library service provider
- Templates/: files to copy into a project; see
  [Set up a project](#set-up-a-project)
    - .env.template: variables to add to the project's `.env`
    - AGENTS.template.md: AI agent development guide template; see
      [Project documentation and AI agent setup](#7-project-documentation-and-ai-agent-setup)
    - Bin/
        - pest-suite: test runner script template (parallel and serial Pest phases); copy to the project's `bin/`
    - Doc/
        - architecture-and-coding.md: architecture and coding conventions template
        - code-quality.md: linting, static analysis, and testing conventions template
        - git.md: Git conventions template
        - security.md: security conventions template
    - Lang/
        - validation.php: validation error code template
    - README.template.md: project README template; see
      [Project documentation and AI agent setup](#7-project-documentation-and-ai-agent-setup)
    - Skills/: project-agnostic agent skills; copy into the project's skills directory (e.g. `.agents/skills/`,
      `.claude/skills/`, `.junie/skills/`)
        - api-docs/: optional; write and maintain API documentation as Postman collections (schema 3.0.0 YAML)
        - code-review/: review uncommitted changes against the project conventions, with a risk-weighted verdict
        - comment-purge/: remove low-value code comments without changing code
        - git-branching/: create a branch named after the Git conventions
        - git-commit/: commit the current changes with a message that follows the Git conventions
        - interview/: interview the user about a plan, design, or decision until every branch is settled
        - pr-review/: review the diff between two branches with the `code-review` rules
        - security-pr-review/: review the diff between two branches with the `security-review` rules
        - security-review/: review uncommitted changes for security vulnerabilities only
        - technical-writing/: write, edit, or review documentation, PR descriptions, and commit messages
    - Test/: test support templates; copy into the project's `tests/`
        - Support/
            - ParallelWorkerRedisDatabases.php: gives each parallel Pest worker its own pair of Redis databases
        - TestFactory.php: base class for test data factories
- extendable_helpers.php: reusable and handy helper functions

## Configuration

### Filesystem

You can set the following configuration keys to config the `FileStorageService` provided
by the library:

- `filesystems.temp_url_duration` to config the duration of files' temporary urls generated by the service
- `filesystems.root_dir` to config the storage root directory used by the service
- `filesystems.disks.s3.cloudfront_key_pair_id` to provide the service with the CloudFront key pair id when serving
  assets through CloudFront
- `filesystems.disks.s3.cloudfront_private_key` to provide the service with the base path to the CloudFront private key
  when serving assets through CloudFront
- `filesystems.default` (`FILESYSTEM_DISK`) set to `local` makes the service use `LocalFileStoragePort` (Laravel's `local`
  disk) instead of S3. Notes for the local disk:
    - temporary URLs require `'serve' => true` on the `local` disk config (default since Laravel 11)
    - download filename / content type options of `makeDownloadUrlForPath()` are ignored; use `download()` to force an
      attachment name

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
