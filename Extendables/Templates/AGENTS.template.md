<!--
Template for a project's AGENTS.md. To use it:

1. Copy this file to the project root as AGENTS.md.
2. Replace every {{PLACEHOLDER}}. No "{{" may remain.
3. Delete each section that does not apply, and add the project's own rules.
4. Delete this comment.
-->

# {{PROJECT_NAME}} development guide

## Project overview

- **Name**: {{PROJECT_NAME}} – {{ONE_LINE_DESCRIPTION}}
- **Stack**: {{STACK, e.g. Laravel, PHP, database, and cache, each with its version}}

## Development environment

### PHP environment

Run this from the repository root on the host. It opens a shell in the PHP container:

```bash
docker compose exec -u {{CONTAINER_USER}} {{PHP_SERVICE}} bash
```

Run PHP, Composer, Artisan, Pint, PHPStan, and Pest in that container.

### Local URL

- **API**: {{LOCAL_API_URL}}

## Architecture and code conventions

Read these before you write or review code:

- [Architecture and coding conventions](doc/conventions-and-standards/architecture-and-coding.md) — domain and feature
  layout, the role of each `app/` and `tests/` directory, naming, models (property access, accessors, section order,
  configuration), enums, single-public-method classes, constant visibility, regular expressions, exceptions and HTTP
  status, transactions, RESTful API rules, and an example of each class type.
- [Code quality](doc/conventions-and-standards/code-quality.md) — linting, static analysis (PHPStan), and testing (Pest
  cache sequence, focused test runs, test structure).

`app/Extendables/` holds the shared base classes. Check it for an existing base class, port, or helper before you write
a new one.

## API documentation

API endpoints are documented in `{{API_DOCS_PATH}}` as {{API_DOCS_FORMAT, e.g. Postman collections or OpenAPI}}. Write
each request so a reader can use it as a specification on its own.

- When you add, remove, or change a route (path, middleware, request body, or response shape), add, delete, or update
  its documentation and examples in the same change.
<!-- Optional: keep the next rule when the project documents its API as Postman collections. Delete this comment. -->
- Before you create or edit anything under `{{API_DOCS_PATH}}`, use the [`api-docs`](.agents/skills/api-docs/SKILL.md)
  skill. It holds the layout, naming, authoring, and response-coverage rules.

## Design and decision documentation

Design and decision records are in [`doc/design-and-decision`](doc/design-and-decision). Read the relevant record before
you change architecture, business logic, or a convention that record explains.

## Schema dumps

`php artisan schema:dump` generates the SQL files under `database/schema/` when migrations are squashed. Do not hand-edit
them unless you are told to. To change the schema, add a migration.

## Security and secret handling

See [Security conventions](doc/conventions-and-standards/security.md) for the shared rules on SQL injection, XSS, CSRF,
mass assignment, authorization, logging, and dependency audits. The rules below are specific to this project.

- Do not commit `.env`, `*.pem`, `*.key`, or any other file that contains a secret.
- Store secrets in environment variables. Call Laravel's `env()` only in config files. Read `config()` in application
  code.
- Use [`.env.example`](.env.example) as the template, with placeholder values only.
- Do not log secrets, credentials, or personal information. Follow the logging rules in the security conventions.
- Do not hardcode credentials.
- Treat these variables as secrets: `APP_KEY`, `DB_PASSWORD`, `PEST_DB_PASSWORD`, `REDIS_PASSWORD`, `MAIL_PASSWORD`,
  `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `LOG_SLACK_WEBHOOK_URL`, and {{OTHER_SECRET_VARIABLES}}.

## Code quality (linting, static analysis, testing)

Before you lint, analyse, or test, read [Code quality](doc/conventions-and-standards/code-quality.md). In this project:

- Run those commands inside the PHP container. See [PHP environment](#php-environment).
- When you invoke Pest directly, run `php artisan optimize:clear` first and `php artisan optimize` afterward, including
  when the tests fail. `composer test` runs that sequence for you. Skipping the clear can leave a cached configuration
  that points the tests at the development database, which the tests then flush.
- The full test suite takes a long time. Run only the tests that cover the change.
- `composer test` runs the suite in two phases: every test outside the Pest group `serial` on up to 2 parallel workers,
  then the `serial` group in one process. `PEST_PROCESSES=1` runs everything in one process. See
  [`bin/pest-suite`](bin/pest-suite).
- Add a test to the `serial` group in `tests/Pest.php` only when it uses a resource that the workers share and that
  cannot be split per worker, such as a fixed directory.
- When you pass `--parallel` to Pest yourself, also pass `--processes=2` or fewer and `--exclude-group=serial`, and set
  `LARAVEL_PARALLEL_TESTING=1`.
- Tests use the database named by `PEST_DB_DATABASE`, with the other `PEST_DB_*` fields in `.env`. Parallel worker `<n>`
  uses `<PEST_DB_DATABASE>_test_<n>`. Redis databases 8 to 11 are reserved for tests.
- Analyse only the PHP files you added or modified under `app/`. Run `composer analysis` only when the user asks for it.
- Fix every PHPStan error reported in the changed files. Do not add `@phpstan-ignore` or baseline entries without the
  user's approval.

## Production environment

- **Hosting**: {{HOSTING_AND_SERVICES}}
- **Deployment**: {{DEPLOYMENT_PROCESS_AND_FILES}}
- **Configuration**: {{HOW_ENVIRONMENT_VARIABLES_AND_SECRETS_REACH_THE_APPLICATION}}
- **Queues and scheduling**: {{QUEUE_WORKERS_AND_SCHEDULER}}
- **Logging**: {{LOG_DESTINATION}}

Before you plan or run a deployment, state the target environment. After it, report the outcome and the checks you
completed.

## Git conventions

Branch names, commit messages, and pull requests follow [Git conventions](doc/conventions-and-standards/git.md).
