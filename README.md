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

PHP 8.2 or above

## Installation

- Copy all the library's files (or just the files you need from the library) and put them in `app/Extendables` directory
- Register `extendable_helpers.php` with Composer's Autoload in `composer.json`

```
{
  ...
  "autoload": {
    "files": [
      "app/Extendables/extendable_helpers.php"
    ]
    ...
  }
  ...
}
```

- Register `ExtendableServiceProvider` with Laravel

For Laravel >= 11, register the library's service provider in `bootstrap/providers.php`

```php
return [
    ...
    \App\Extendables\Providers\ExtendableServiceProvider::class,
];
```

For Laravel < 11, register the library's service provider in `config/app.php`

```php
'providers' => [
    ...
    \App\Extendables\Providers\ExtendableServiceProvider::class,
];
```

## Structure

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
            - RouteInvoker.php: helper class to create modular routing definition
        - RouteDocumentation/: attributes to document triggering route in controllers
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
- Templates/
    - AGENTS.template.md: AI agent development guide template; see
      [Project documentation and AI agent setup](#project-documentation-and-ai-agent-setup)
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
      [Project documentation and AI agent setup](#project-documentation-and-ai-agent-setup)
    - Skills/: project-agnostic agent skills; copy into the project's skills directory (e.g. `.agents/skills/`,
      `.claude/skills/`, `.junie/skills/`)
        - api-docs/: optional; write and maintain API documentation as Postman collections (schema 3.0.0 YAML)
        - code-review/: review uncommitted changes against the project conventions, with a risk-weighted verdict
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

### Exception handler

#### For Laravel < 11:

To use the library's exception handler you need to replace the default import in `app/Exceptions/Handler.php`:

```php
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
```

With the library's handler class:

```php
use App\Extendables\Core\Http\Exception\JsonApiClassicExceptionHandler as ExceptionHandler;
```

#### For Laravel >= 11:

To use the library's exception handler, update the configuration in `bootstrap/app.php` to use the library exception
handler:

```php
return Application::configure(basePath: dirname(__DIR__))
    ...
    ->withExceptions(new JsonApiExceptionHandler())
    ...
    ->create();
```

### Auto add accept application/json header for incoming requests

Add the following middleware to the global middleware stack of your Laravel application

```php
\App\Extendables\Core\Http\Middleware\EnsureRequestWantJsonMiddleware::class
```

### Project documentation and AI agent setup

The project README, the agent guide, and the review skills link to each other and to the convention documents by
relative path. Copy them from `app/Extendables/Templates/` to these locations so the links work unchanged:

| Template                    | Copy to                          |
|:----------------------------|:---------------------------------|
| `README.template.md`        | `README.md`                      |
| `AGENTS.template.md`        | `AGENTS.md`                      |
| `Doc/*.md`                  | `doc/conventions-and-standards/` |
| `Skills/*`                  | `.agents/skills/`                |
| `Bin/pest-suite`            | `bin/pest-suite`                 |

- Replace every `{{PLACEHOLDER}}` in `README.md` and `AGENTS.md`, delete the sections that do not apply, and add the
  project's own content.
- Create `doc/design-and-decision/` for the project's design and decision records, which both files link to.
- Copy `code-review` together with `pr-review`, and `security-review` together with `security-pr-review`. Each pair
  shares one `references/REFERENCE.md`.
- Copy `api-docs` only when the project documents its API as Postman collections. Leave it out for another format, such
  as OpenAPI. The skill is a starting point:
    - Replace every `{{API_DOCS_PATH}}` in its `SKILL.md` and `references/REFERENCE.md` with the same path as in
      `AGENTS.md`, without a trailing slash. Leave `{{baseUrl}}`, `{{accessToken}}`, and `{{variables}}` as they are:
      they are Postman syntax.
    - Add the project's modules, headers, and shared errors to **Project-specific rules** in `references/REFERENCE.md`.
- For Claude Code, link its paths to the same files from the project root:

```shell
ln -s AGENTS.md CLAUDE.md
mkdir -p .claude && ln -s ../.agents/skills .claude/skills
```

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
