# Security conventions and standards

These rules apply to all PHP and API code. "Must" marks a requirement and "Should" marks a recommendation. The
examples use an invented `Article` feature; for an example of each class type, see
[Class types](architecture-and-coding.md#class-types).

Project-specific security details, such as the exact list of sensitive `.env` fields and the files that must never be
committed, must be documented in each project's own documentation, such as `README.md` or `SECURITY.md`.

## Input and output handling

### SQL injection

- Must use the query builder or Eloquent parameter binding (or prepared statements) for every query
- Must never concatenate or interpolate raw user input into SQL strings, for example in `DB::raw`, `whereRaw`, or
  `selectRaw`
- Should validate and cast user input to its expected type before using it in a query

Example:

```php
// Before: the search term is interpolated into the SQL string.
$articles = Article::query()
    ->whereRaw("title LIKE '%{$search}%'")
    ->get();

// After: the search term is a bound parameter.
$articles = Article::query()
    ->where(Article::qualifiedColumn(Article::TITLE), 'like', '%'.$search.'%')
    ->get();
```

### XSS (cross-site scripting)

- Must escape or encode user-supplied data rendered in HTML and templates. Blade's `{{ }}` escapes automatically; must
  not use `{!! !!}` with unsanitized input
- Must not reflect raw request input back into API responses or views without sanitizing it
- Should sanitize rich-text and other user-generated content before storing or rendering it, when it will be rendered
  as HTML

### Mass assignment

- Must explicitly define `$fillable` or `$guarded` on every Eloquent model. Prefer the `#[Fillable]` attribute, as
  described in [Models](architecture-and-coding.md#models)

Example:

```php
#[Fillable([
    'title',
    'is_pinned',
])]
class Article extends Model
{
    // ...
}
```

## Requests and access control

### CSRF (cross-site request forgery)

- Must rely on the framework's built-in CSRF protection (e.g. Laravel's `VerifyCsrfToken` middleware) for
  state-changing web routes. Must not disable it without a documented reason
- Must protect state-changing actions on stateless API endpoints with token-based authentication (e.g. Sanctum or
  JWT), not with cookie-only session authentication

### Authorization and access control

- Must enforce an authorization check on every action that reads or modifies data. Authentication alone is not
  sufficient
- Put the check in an Authorizer and call it from the controller; see
  [Classes and constants](architecture-and-coding.md#classes-and-constants) and
  [Controllers](architecture-and-coding.md#controllers)

## Secrets and personal information

### Hardcoded credentials

- Must never hardcode credentials, tokens, or secrets in source code. Must store them in environment variables and
  read them through configuration

Example:

```php
// Before
$client = new TranslationClient(apiKey: 'hardcoded-api-key');

// After: config/services.php reads the key from the environment.
$client = new TranslationClient(apiKey: config('services.translation.api_key'));

// config/services.php
'translation' => [
    'api_key' => env('TRANSLATION_API_KEY'),
],
```

### Logging of secrets

- Must never log secrets, credentials, tokens, or app secrets (passwords, API keys, access tokens, `APP_KEY`, etc.) in
  application logs, exception traces, or third-party logging services
- Must scrub or redact sensitive fields before logging a request or response payload

Example:

```php
// Before: the whole request, including any password or token field, reaches the log.
Log::warning('Article import failed', $request->all());

// After: sensitive fields are removed first.
Log::warning('Article import failed', $request->except(['password', 'access_token']));
```

### Logging of personal info

- Must never log personally identifiable information (PII), such as full names, emails, phone numbers, addresses, or
  other identifying details, in application logs or third-party logging and monitoring services
- Should mask or omit PII fields when logging is needed for debugging or auditing, e.g. log a user ID instead of an
  email or a name

Example:

```php
// Before
Log::info('Article published', ['author_email' => $author->email]);

// After
Log::info('Article published', ['article_id' => $article->id, 'author_id' => $author->id]);
```

### Client-side storage

- Must encrypt secrets, sensitive data, and personal info before storing them in browser local storage or session
  storage
- Should avoid storing such data client-side when it is not strictly necessary, and prefer server-side session or
  state instead

## Dependencies

### Dependency vulnerabilities

- Should regularly audit dependencies for known vulnerabilities and keep them up to date

Example:

```shell
composer audit
npm audit
```
