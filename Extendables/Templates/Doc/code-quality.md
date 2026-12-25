# Code quality conventions and standards

These rules cover linting, static analysis, and testing for Laravel projects that use Composer, Pint, PHPStan, and
Pest. Run every command from the repository root, inside the environment that runs the project's PHP (for example its
PHP container). The project's own development guide names that environment and any project-specific constraints.

The examples use an invented `Article` feature.

## Composer scripts

Each project defines these scripts in `composer.json`:

| Script                   | Runs                                                                                    |
|:-------------------------|:----------------------------------------------------------------------------------------|
| `composer lint`          | Pint, which fixes the code style in place                                               |
| `composer analysis`      | PHPStan over every path configured in `phpstan.neon`                                    |
| `composer test`          | `bin/pest-suite`: `php artisan optimize:clear`, then Pest, then `php artisan optimize`  |
| `composer test:coverage` | The same sequence in one process, with Pest's `--coverage` flag                         |
| `composer code-quality`  | `test`, `lint`, and `analysis`, in that order                                           |

For example:

```json
{
    "scripts": {
        "lint": "./vendor/bin/pint",
        "analysis": [
            "Composer\\Config::disableProcessTimeout",
            "./vendor/bin/phpstan analyse --memory-limit=1G"
        ],
        "test": [
            "Composer\\Config::disableProcessTimeout",
            "bash bin/pest-suite"
        ],
        "test:coverage": [
            "Composer\\Config::disableProcessTimeout",
            "@php artisan optimize:clear",
            "@php -d memory_limit=1G ./vendor/bin/pest --coverage",
            "@php artisan optimize"
        ],
        "code-quality": [
            "@test",
            "@lint",
            "@analysis"
        ]
    }
}
```

`bin/pest-suite` runs Pest on two parallel workers by default. Before you use it, check that the project meets the
conditions in [Parallel runs](#parallel-runs).

## Linting

Must format and lint PHP with [Pint](https://github.com/laravel/pint), using the Laravel preset:

```shell
composer lint
```

## Static analysis (PHPStan)

Analysing the whole project takes a long time. By default, analyse only the PHP files that you added or modified
inside the paths configured in `phpstan.neon` (usually `app/`):

```shell
./vendor/bin/phpstan analyse --memory-limit=1G app/Features/Article/Actions/PublishArticleAction.php app/Http/Admin/Endpoints/Article
```

- List the changed files with `git diff --name-only --diff-filter=d HEAD -- 'app/*.php'`. Add untracked files from
  `git ls-files --others --exclude-standard -- 'app/*.php'`.
- Do not pass files outside the configured paths, such as tests, configuration, or migrations. PHPStan does not
  analyse them.
- Fix every error reported in the changed files. Do not add `@phpstan-ignore` comments or baseline entries without
  approval from the project's maintainers.
- Run the whole-project analysis (`composer analysis`) only when it is requested.

## Testing

### Prerequisites

Tests run against a dedicated testing database, never the development database. Create that database and configure
its connection in `.env`, following the testing variables in the project's `.env` example file.

### Run the suite

```shell
composer test
```

Use `composer test:coverage` only when you need a coverage report; it is slower. Composer stops a script at the first
command that fails, so when the coverage run fails, run `php artisan optimize` yourself.

### Run Pest directly

When you run Pest without `composer test`, follow the same cache sequence:

1. Run `php artisan optimize:clear` **before** the tests. It clears every cache, including the configuration cache, so
   the testing database configuration is loaded from `.env`.
2. Run `./vendor/bin/pest` (or `./vendor/bin/pest --coverage`).
3. Run `php artisan optimize` **after** the tests, even when they fail. It rebuilds the caches for the local
   development environment.

> **Warning:** If you skip step 1, a cached configuration can point the tests at the development database, which the
> tests then flush. If you skip step 3, the application keeps running with uncached configuration.

### Run only the tests that matter

A full suite can take a long time, so do not run it by default. Run the test files that cover the change: the tests of
each modified class, plus the HTTP tests of the endpoints whose behavior the change can affect.

```shell
php artisan optimize:clear && ./vendor/bin/pest --compact tests/Http/Admin/Article/PublishArticleTest.php tests/Features/Article; php artisan optimize
```

- Locate the tests by mirroring the source path (`app/Features/Article/...` → `tests/Features/Article/...`) and by
  searching `tests/` for the names of the changed classes.
- Use `--filter` to narrow a large test file further.
- Run the full suite (`composer test`) only when it is requested.

### Parallel runs

Run Pest with `--parallel` only when each worker has its own copy of every external state the tests change, for example
its own database and its own cache or Redis database. When a global `beforeEach` flushes a store that the workers share,
they wipe each other's state and fail at random.

Put a test that needs a resource the workers cannot each have, such as a fixed directory, in a Pest group. Exclude that
group from the parallel run and run it afterwards in one process.

`bin/pest-suite` applies these rules. It runs every test outside the `serial` group on up to two workers, then runs the
`serial` group in one process. Define that group in `tests/Pest.php`.

The script does not isolate the workers' Redis databases. `tests/Support/ParallelWorkerRedisDatabases.php` does, and
needs this setup:

- Call it at the top level of `tests/Pest.php`, so that it runs before any test boots the application:

  ```php
  ParallelWorkerRedisDatabases::applyToWorkerEnvironment();
  ```

- In `phpunit.xml`, set `REDIS_DB` to `10` and `REDIS_CACHE_DB` to `11`. A one-process run uses this pair.
- Reserve Redis databases 8 to 11 for tests. Worker 1 uses 8 and 9, and worker 2 uses 10 and 11.

Use one process instead of two workers in these cases:

- The tests flush Redis, and the workers do not each have their own Redis databases. `FLUSHDB` ignores key prefixes, so
  separate prefixes are not enough.
- The workers cannot each have their own SQL database, for example because the test database user may not create the
  `<name>_test_<worker>` databases that Laravel uses for parallel tests.
- Most tests use another shared resource, such as a fixed directory. When only a few do, put those in the `serial` group
  instead.
- The machine does not have enough memory for two workers. Each may use up to 1 GB.
- You are checking whether a random failure comes from running in parallel.

When the reason is permanent, set `MAX_PROCESSES` to `1` in the project's `bin/pest-suite`. For a single run, use
`PEST_PROCESSES=1 composer test`. To use more than two workers, raise `MAX_PROCESSES`, raise `MAX_WORKERS` in
`ParallelWorkerRedisDatabases`, and reserve two more Redis databases for each extra worker.

### Test data

`tests/TestFactory.php` is the base for test data. `new()` returns the factory. `create(array $extra = [])` builds one
record. `times()` returns a collection of records. Use a test model factory when one exists for the model. Do not invent
rows for a table the schema has not defined.

### Test structure

- Wrap the test cases in `describe(ClassName::class, function () { ... })` so the output is grouped by the class under
  test.
- Do not declare a `namespace` in Pest test files. Import the classes they need with `use`.

## Run every check

Run the tests, the linter, and the static analysis in one command:

```shell
composer code-quality
```

Because it includes the full test suite and the whole-project analysis, run it only when it is requested.
