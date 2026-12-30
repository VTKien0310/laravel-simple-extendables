---
name: api-docs
description: Add, update, or delete this project's Postman API documentation under `{{API_DOCS_PATH}}` (collection schema 3.0.0 YAML) whenever a route is added, removed, or its path, middleware, request body, or response shape changes. Use when writing or editing `*.request.yaml`, `*.example.yaml`, `definition.yaml`, or environment files there, or when checking that a route change ships with its docs. Do NOT use for OpenAPI or other documentation formats, for publishing docs to the Postman cloud, for sending requests to a live environment, or for prose documentation (use technical-writing).
metadata:
    usage: '@api-docs route-or-change'
    example: '@api-docs document the new POST /api/admin/articles/{article}/publish endpoint'
    conventions: '@ref ./references/REFERENCE.md'
---

## What I Do

Keep the Postman collections under `{{API_DOCS_PATH}}` in sync with the routes, following
[REFERENCE.md](./references/REFERENCE.md) — the single source of truth for the layout, naming, authoring, and
response-coverage rules. Read it every time before writing anything under `{{API_DOCS_PATH}}`.

## When to Use Me

* A route is added, removed, or its path, middleware, request body, or response shape changes — the docs change
  belongs in the **same change**.
* The user asks to document, fix, or review the Postman docs of an endpoint.

## My procedures

### Step 1: Check the docs directory

* If the docs path in this file is still an unreplaced double-brace placeholder, stop and ask the user for the path.
* If the path is listed in `.gitmodules` and its directory is empty, the submodule is not initialized. Stop and tell
  the user instead of writing the docs elsewhere.
* If the path is not a submodule and has no collections yet, create the files in **Starting a new docs directory** of
  [REFERENCE.md](./references/REFERENCE.md).

### Step 2: Scope the change

* List the affected routes (method, path, route name, controller, middleware), e.g. via `php artisan route:list` or
  the routes files under `app/Http/{ModuleName}/Endpoints/`. Run Artisan where the project runs PHP; the project's
  `AGENTS.md` names the container, if any.
* Find the HTTP module of each route. It decides the collection.
* Map each route to its file path under `{{API_DOCS_PATH}}/postman/collections/<module>/` using the **filenames mirror
  the URL path** rule, and look at a sibling request in the same folder for the local style.

### Step 3: Trace every reachable response

* Follow the call graph from the middleware and the controller through the Validator, Authorizer, dispatched
  Action(s), sub-actions, and Port calls.
* Collect every reachable HTTP status and body shape: 422 from Validators, 401/403 from middleware and Authorizers,
  404 from route model binding, every `abort(...)`, and every `ExtendableException` along the chain.

### Step 4: Write or update the files

* `<endpoint>.request.yaml` with every required key, a complete `description:`, and the headers the route needs.
* One `<trigger>.example.yaml` per response from Step 3, under `.resources/<endpoint>.resources/examples/`.
* The folder's `.resources/definition.yaml`, if the folder is new or its scope changed.
* The module's committed environment file, if a request uses a new variable.
* For a removed route, delete its request file and its `.resources/<endpoint>.resources/` directory.
* Never write a secret into a request, an example, or a committed environment file. Do not read or edit
  `*.local.environment.yaml`.

### Step 5: Lint

Run the commands in **Checking the files** of [REFERENCE.md](./references/REFERENCE.md) and fix what they report. If
the Postman CLI is not installed, say in the report that the files were not linted.

### Step 6: Report

* List the files added, changed, and deleted under `{{API_DOCS_PATH}}`.
* List the responses documented for each route, and any response whose trigger could not be confirmed from the code.
* When `{{API_DOCS_PATH}}` is a submodule, remind the user that its changes must be committed in the submodule's own
  repository, and the parent repository then records the new submodule commit.
