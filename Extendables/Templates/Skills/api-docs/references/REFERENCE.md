# API documentation (Postman collections) — Reference

> Paths such as `{{API_DOCS_PATH}}` and `app/...` are relative to the repository root. The examples use an invented
> `Article` feature in an `admin` HTTP module.

API endpoints are documented as **Postman collections** under `{{API_DOCS_PATH}}`, using Postman's collection schema
3.0.0 ("Native Git") — a directory tree of YAML files rather than a single `collection.json`. See
[Postman Collections schemas](https://learning.postman.com/docs/use/use-collections/collections-schemas).
Documentation-first is the governing principle: every request must be readable as a spec on its own.

`{{API_DOCS_PATH}}` is either a regular directory of this repository or a **git submodule** backed by its own
repository. It is a submodule when `.gitmodules` lists it.

## Layout

```
{{API_DOCS_PATH}}/
├── .gitignore                                               # ignores the local environment files
├── .postman/resources.yaml                                  # workspace binding + Local View registration
└── postman/
    ├── collections/
    │   └── <module>/                                        # one Postman collection per HTTP module
    │       ├── .resources/definition.yaml                   # collection-root metadata ($kind: collection)
    │       └── <endpoint-group>/
    │           ├── .resources/
    │           │   ├── definition.yaml                      # folder metadata ($kind: collection)
    │           │   └── <endpoint>.resources/examples/*.example.yaml  # one file per documented response
    │           └── <endpoint>.request.yaml                  # $kind: http-request
    ├── environments/
    │   └── <module>.environment.yaml                        # committed, public Postman Environment template
    └── globals/workspace.globals.yaml
```

- **One collection per HTTP module**, named after the kebab-case module under `app/Http/{ModuleName}/` (e.g. `admin`
  for `app/Http/Admin/`). Document an endpoint that several modules expose in each of those collections.
- Each `postman/environments/<module>.environment.yaml` holds that module's **public** defaults, such as `baseUrl`. A
  variable that a request or script uses is declared there too, with an empty value and `type: secret` when it holds a
  token. Postman environments are flat: there is no folder-scoped inheritance, so each file is self-contained.
- `postman/environments/<module>.local.environment.yaml` is **gitignored**. Copy it from the committed file and select
  it in Postman when you need local-only overrides or secrets.
- **Filenames mirror the URL path** after the module's route prefix (e.g. `/api/admin`), not the controller class, so
  they stay friendly to front-end developers. `{article}` echoes Laravel's own route-parameter syntax:

  | Route                                        | File in the collection                    |
  |:---------------------------------------------|:------------------------------------------|
  | `GET /api/admin/articles`                    | `articles/articles.request.yaml`          |
  | `GET /api/admin/articles/{article}`          | `articles/{article}.request.yaml`         |
  | `POST /api/admin/articles/{article}/publish` | `articles/{article}/publish.request.yaml` |

    - The index route of an endpoint group reuses the group's folder name.
    - Below the group, a route whose path is also the prefix of longer routes sits beside the folder of the same name:
      `{article}.request.yaml` next to `{article}/`.
    - Routes that share the exact same path and differ only by HTTP method take the lowercase method as a suffix, e.g.
      `articles-get.request.yaml` and `articles-post.request.yaml`. Check `php artisan route:list` for same-path
      siblings before naming a file, even when the sibling is not documented yet.
- One `<endpoint>.request.yaml` file per route — never bundle several requests into a single file.
- `order:` is an integer on every definition, request, and example, counted in steps of 1000 so that a later item can
  be slotted in without renumbering.

## Requests

```yaml
$kind: http-request
name: POST /api/admin/articles/{article}/publish
description: |-
  Publishes a draft article.

  Route name: api.admin.articles.publish
  Route file: app/Http/Admin/Endpoints/Article/admin-article-routes.php
  Controller: App\Http\Admin\Endpoints\Article\AdminArticleController::publish
  Middleware: api, auth:admin
  Authorizer: PublishArticleAuthorizer

  Authentication: an administrator's bearer token.

  Path:
    article (integer) — the article's ID.

  Query: none.

  Body:
    is_pinned (integer, required) — `0` or `1`.

  Response: 200 with `data` as `{id, title, is_pinned, published_at}`.

  Call graph: auth:admin (401) → route model binding (404) → PublishArticleAuthorizer (403) →
  PublishArticleValidator (422) → PublishArticleAction (409 when already published) → ArticleResponder.

  Responses:
    200 success — the article is published.
    401 unauthenticated — the bearer token is missing or invalid.
    403 forbidden — the administrator may not publish articles.
    404 article_not_found — no article has this ID.
    409 article_already_published — the article is already published.
    422 validation_failed — `is_pinned` is missing or invalid.
method: POST
url: "{{baseUrl}}/api/admin/articles/{article}/publish"
order: 1000
headers:
  Accept: application/json
  Content-Type: application/json
  Authorization: "Bearer {{accessToken}}"
body:
  type: json
  content: |-
    {
      "is_pinned": 1
    }
examples: ./.resources/publish.resources/examples
```

- `name:` is `<METHOD> <full path>`. `url:` is the full path on `{{baseUrl}}`. Path parameters keep Laravel's literal
  `{param}` form in both; do not use Postman `:param` path variables.
- `description:` is a literal block (`|-`) with the parts above, in that order. Give each field its type and validation
  rules. Another developer or AI agent must be able to understand the endpoint from the description alone.
- `examples:` points at `./.resources/<endpoint>.resources/examples`, inside the folder's own `.resources/`. Postman
  needs this nesting to resolve each example's parent request. Keep the leading `./`, which Postman's own writer emits.
- Leave `body:` out when the route takes none.
- A query string appears both in `url:` and as a `queryParams:` list of `{key, value}`, with the same names, values, and
  order. List the allowed `filter`, `sort`, `include`, `only`, and `page` values in the description.
- Quote every query value and every value that holds `{{variables}}`.
- Headers:
    - `Accept: application/json` and `Content-Type: application/json` on every request. A `multipart/form-data`
      request leaves `Content-Type` out and uses `body: {type: formdata, content: [{key, type: file|text, …}]}`.
    - `Authorization: "Bearer {{accessToken}}"` on every route that requires a bearer token. Public routes leave it
      out. Do not use an `auth:` block, so that each request shows its own headers. For another scheme, such as a
      session cookie, send what that scheme needs.
    - Every other header that the route's middleware reads (e.g. a tenant or locale header), with its value in an
      environment variable.
- Flag a credential-bearing body at the top of the description (`CREDENTIAL-BEARING BODY — …`).
- Use the reserved `example.com` domain in sample data (e.g. `admin@example.com`). Never write a real credential, token,
  or personal detail into a request, an example, or a committed environment file.

### Scripts

Requests may include `scripts:` so the collection can run in Postman's Runner or the Postman CLI — **not** Newman, which
cannot run 3.0.0 collections. Scripts are additive: never document a behavior only in a script.

`scripts:` is **not** a path like `examples:`. It is an inline sequence. On a request, `type:` is `beforeRequest` or
`afterResponse`; in `.resources/definition.yaml` it is `http:beforeRequest` or `http:afterResponse`. There is no
`$kind: script` file type, and Postman silently drops the `listen:`/`exec:` keys of collection v2.1.

This example on a login request stores the issued token, so that later requests can use it. Adjust the property names
to the project's login response:

```yaml
scripts:
  - type: afterResponse
    language: text/javascript
    code: |-
      if (pm.response.code === 200) {
        pm.environment.set("accessToken", pm.response.json().data.access_token);
      }
```

## Response examples

Document every reachable response code and shape as one file,
`.resources/<endpoint>.resources/examples/<trigger>.example.yaml`:

```yaml
$kind: http-example
request:
  url: "{{baseUrl}}/api/admin/articles/{article}/publish"
  method: POST
response:
  statusCode: 409
  statusText: Conflict
  body:
    type: json
    content: |-
      {
        "status": 409,
        "success": 0,
        "error": {
          "code": "article_already_published",
          "message": "The article is already published."
        }
      }
order: 5000
```

### Coverage

Response coverage is **not limited to what the controller returns**. Trace the call graph from the controller through
the dispatched Action(s) (`app/Features/{FeatureName}/Actions/`) and Port calls (`app/Ports/`,
`app/Extendables/Core/Ports/`), and any further sub-actions or port methods they call. In particular, capture every
`abort(...)` and every `ExtendableException` along the chain. They typically block uniqueness, authorization,
state-machine, and business-rule violations, and produce responses that the controller never returns directly.

Describe a response that every route shares in the same way, such as the 429 of a module-wide rate limit, once in the
collection's `.resources/definition.yaml`. Add an example only on a route that produces it in its own way.

### File names and order

- `<trigger>` is snake_case, and the file name is the example's label; an example has no `name:`.
    - `success` for the 2xx response.
    - `unauthenticated` (401 `unauthenticated`), `forbidden` (403 `unauthorized`), and `validation_failed`
      (422 `unprocessable_entity`) for the shared errors.
    - The error code itself for every other error, e.g. `article_not_found`.
    - A hyphen suffix for a variant of the same outcome, e.g. `success-empty`.
- Order the success first, then the errors by status.

### Response bodies

Take every body from the code. The library's `JsonApiResponseBuilder` and exception handler produce the shapes below;
check the project's copies under `app/Extendables/Core/Http/` before you rely on them, because a project may have
changed them or may hold an older version.

- Success: `{status, success: 1, data}`. A paginated list adds `links` and `meta`.
- Error: `{status, success: 0, error: {code, message}}`. `success` is an integer (`0`/`1`) in the current library; some
  versions send `true`/`false`.
- 422 from a Validator adds `error.details: [{param, errors: [...]}]`. The `errors` entries are the codes in
  `lang/<locale>/validation.php` when the project uses the library's validation template, and Laravel's sentences
  otherwise.
- `Responder::responseNoContent()` answers **200** with `data: null`, not 204.
- `Responder::responseUnauthorized()` answers **403** `unauthorized`, and `responseUnauthenticated()` answers **401**
  `unauthenticated`.
- A model that is not found answers 404 `<model>_not_found`, e.g. `article_not_found`. An unknown route or `abort(404)`
  answers 404 `route_not_found`.
- `abort(<status>)` discards its message. A status without a code of its own, such as 409, answers with the code
  `bad_request`. `abort(<response>)` sends that response unchanged.
- An `ExtendableException` answers with its own status, code, and message.

`response.statusText` is the reason phrase that the API sends. Take it from `Response::$statusTexts` in
`vendor/symfony/http-foundation/Response.php`: the phrase of 422, for example, depends on the installed version.

## Definitions

Each `.resources/definition.yaml`, at a collection root or in a folder, has a short `description:` of what it covers. A
folder for a path parameter is named literally, in quotes: `name: "{article}"`.

```yaml
$kind: collection
name: articles
description: Endpoints that manage articles.
order: 1000
```

## Starting a new docs directory

Create these files under `{{API_DOCS_PATH}}`, then one collection definition and one environment file per HTTP module.

`.gitignore`:

```
postman/environments/*.local.environment.yaml
```

`.postman/resources.yaml`:

```yaml
# Use this workspace to collaborate
#workspace:
#  id: <fill in your Postman workspace id to enable cloud sync>

# All resources in the `postman/` folder are automatically registered in Local View.
```

`postman/globals/workspace.globals.yaml`:

```yaml
name: Globals
values: []
```

`postman/environments/<module>.environment.yaml`:

```yaml
name: admin
values:
  - key: baseUrl
    value: 'http://localhost'
    enabled: true
  - key: accessToken
    value: ''
    type: secret
    enabled: true
```

To use the docs, open the `postman/` folder as a Local Collection in Postman and select the module's environment.

## Checking the files

Run these from `{{API_DOCS_PATH}}` after every change, and fix every error and warning. They need the
[Postman CLI](https://learning.postman.com/docs/postman-cli/postman-cli-overview/).

```shell
postman collection lint postman/collections/<module>
postman environment lint postman/environments
```

## When to add or update a request

Make the docs change in the same change as the code:

- New route: add the matching `<endpoint>.request.yaml` and its examples.
- Changed path, middleware, request body, or response shape: update the request and its examples. When the path
  changes, move the files too.
- Removed route: delete the request and its `.resources/<endpoint>.resources/` directory.

## Committing

- Regular directory: commit the docs together with the code change.
- Submodule: commit the docs in the submodule's own repository first (`git -C {{API_DOCS_PATH}} …`). The parent
  repository then records the new submodule commit. Never commit a submodule pointer whose commit is not pushed.

## Project-specific rules

Record the rules that only this project has here. They take precedence over the general rules above. Typical entries:

- The HTTP modules, their route prefixes, and any collection whose name differs from its module.
- Custom headers, the middleware that reads them, and the environment variables that hold their values.
- The authentication scheme and the request that issues the tokens.
- Shared error responses, and the routes that produce them.
