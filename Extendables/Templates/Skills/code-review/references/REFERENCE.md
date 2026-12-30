# Code Review Conventions

> **Reusable reference** — used by `skills/code-review/SKILL.md`, `skills/pr-review/SKILL.md`, and any other skill or
> workflow that needs to evaluate code against project standards. Covers Sections 1–9.
>
> Security concerns (SQL injection, XSS, CSRF, hardcoded credentials, insecure logging, vulnerable dependencies,
> etc.) are **not** covered here — use the dedicated `security-review` skill
> (`skills/security-review/references/REFERENCE.md`) for those.

## Review Categories & Rules

### 1. Code Formatting

* Code must follow the formatting rule in
  [Code quality](../../../../doc/conventions-and-standards/code-quality.md#linting). Check the
  changed PHP files with `./vendor/bin/pint --test`, which must report no issues.
* Do **not** auto-fix — only check and report.
* Run `composer code-quality` **only** if explicitly requested.

### 2. Naming Conventions

* Variables/functions → `camelCase`
* Classes/files → `PascalCase`

### 3. Code Style

* Prefer single quotes `' '` over double quotes `" "`
* Enforce strong typing: type hints and return types on **all** functions/methods

### 4. RESTful API

* Query strings must follow the [JSON API specification](https://jsonapi.org/)
* Response fields use `snake_case`
* Routes use `-` as word separator (e.g., `/user/get-user-info`)
* GET endpoints must **not** modify data
* GET endpoints must **not** use a request body

### 5. Architecture

The full rules are in
[Architecture and coding conventions](../../../../doc/conventions-and-standards/architecture-and-coding.md). Check at
least these:

* Domain feature code lives in `app/Features/{FeatureName}/`
* Base/abstract classes live in `app/Extendables/`
* API route definitions live in `app/Http/{ModuleName}/Endpoints/`
* Model sections must follow this order:
    1. Trait `use` statements
    2. Table structure
    3. Configuration
    4. Mutators & Accessors
    5. Relationships

### 6. Git Conventions

* **Branch format:** per **§2 Branch name** in
  [git.md](../../../../doc/conventions-and-standards/git.md)
* **Commit message format:** per **§4 Commit message** in
  [git.md](../../../../doc/conventions-and-standards/git.md)

### 7. Code Smell

* **Long methods**: Flag any method/function exceeding ~30 lines of pure logic (excluding blank lines and comments).
* **Deep nesting**: Flag conditional or loop nesting deeper than 3 levels; suggest early returns or extraction.
* **Dead code**: Flag unreachable branches, unused variables, unused imports, and methods never called within the diff.
* **Magic values**: Flag unexplained numeric or string literals that should be named constants.
* **Too many parameters**: Flag methods with more than 4 parameters; suggest a value object or array.
* **Duplicated blocks**: Flag copy-pasted logic that appears more than once and should be extracted.
* **God objects**: Flag classes or methods that handle too many unrelated responsibilities.

### 8. Logic Issues

* **Conflicting conditions**: Flag if/else branches whose conditions logically contradict each other or can never both
  be true.
* **Unreachable code**: Flag conditions or branches that can never be satisfied given the surrounding context.
* **Complex boolean logic**: Flag double negatives, chains of `&&`/`||` beyond 2–3 operands, and nested ternaries;
  suggest extracted boolean methods or variables.
* **Misleading names**: Flag variables or methods whose names don't match what they actually do or return.
* **Inconsistent return patterns**: Flag methods that sometimes return early and sometimes fall through in a way that
  obscures intent.
* **Logic vs. comments**: Flag any logic that contradicts its own inline comment or docblock.

### 9. Configuration & Service Providers

Config, routes, events, and views are cached by `php artisan optimize`, so:

* `env()` calls only inside `config/*.php` — never in application code, which must go through `config()`
* Event listeners, macros, and container bindings registered only from `boot()`/`register()`, never from
  request-handling code (controllers, actions)

## Risk Assessment & Verdict

There is no perfect code, and most findings are trade-offs. The goal of this review is code that meets its
requirements with only a rare chance of failing in production — not code free of every conceivable flaw. Rate
**every** finding on two axes, then derive the verdict from those ratings, never from the mere presence of a `✗`.

### Severity (impact if it happens)

| Level    | Meaning    |
|:---------|:-----------|
| Critical | Data loss or corruption, security breach, or the main requirement of the change does not work. |
| High     | A requirement or important flow is broken for some users/cases; wrong data returned or persisted.     |
| Medium   | Degraded behavior with a workaround, poor error handling, or notable maintainability cost.   |
| Low      | Style, naming, formatting, readability, or a minor convention deviation with no behavioral impact.      |

### Likelihood (chance of it happening in reality)

| Level       | Meaning                                                                                            |
|:------------|:---------------------------------------------------------------------------------------------------|
| Likely      | Normal, everyday usage triggers it.                                                                |
| Possible    | Triggered by realistic but less common input, state, or usage that will plausibly occur.           |
| Rare        | Needs unusual timing, data, concurrency, or infrastructure conditions seldom seen in production.   |
| Theoretical | Needs conditions not realistically reachable given this stack, infrastructure, callers, or guards. |

For every finding, describe the **concrete trigger scenario** (who/what does what, in which state). If you cannot
describe a realistic one, rate it **Theoretical**. Before rating, account for existing mitigations along the call
path — DB constraints and unique indexes, transactions and locks, middleware, validators, framework defaults, the
actual (single or limited) callers, and deployment context.

### Action (severity × likelihood)

| Severity \ Likelihood | Likely       | Possible     | Rare         | Theoretical |
|:----------------------|:-------------|:-------------|:-------------|:------------|
| Critical              | Blocker      | Blocker      | Should fix   | Note only   |
| High                  | Blocker      | Should fix   | Nice-to-have | Note only   |
| Medium                | Should fix   | Nice-to-have | Nice-to-have | Note only   |
| Low                   | Nice-to-have | Nice-to-have | Note only    | Note only   |

Exception: a failing tool gate (e.g. `pint --test`) is always at least **Should fix**, because CI enforces it —
but it is trivial to fix and never on its own a reason for **Fail**.

### Verdict

* **Fail** — at least one **Blocker**.
* **Pass with comments** — no Blockers, but one or more **Should fix** items.
* **Pass** — only Nice-to-have / Note only items, or no findings at all.

### Reviewer discipline

* Do not invent or inflate findings to appear useful. "No issues found" is a valid, good outcome.
* Prefer working code with minor, unlikely defects over blocking delivery to chase perfection.
* Do not upgrade a rating because a fix is easy; do not downgrade it because a fix is hard. Rate the risk itself.
* Keep Theoretical items brief, and omit them entirely when they add no insight.

## Output Report Template

Return the full review as a Markdown report using this exact structure:

```markdown
## Code Review Report

### Summary

[Pass / Pass with comments / Fail] — Brief overall assessment

**Risk tally**: [N] Blocker, [N] Should fix, [N] Nice-to-have, [N] Note only — one line on why this verdict.

### Findings

| # | Location (file:line) | Issue | Severity | Likelihood | Trigger scenario | Action |
|:--|:---------------------|:------|:---------|:-----------|:-----------------|:-------|
| 1 | ...                  | ...   | ...      | ...        | ...              | ...    |

[Write "No findings." instead of the table when there are none. Every ✗ below must reference a finding #.]

### 1. Code Formatting

- **pint**: [✓/✗] — Status
- **Issues**: [list any violations or "None"]

### 2. Naming Conventions

- **Variables/Functions**: [✓/✗] — camelCase
- **Classes/Files**: [✓/✗] — PascalCase

### 3. Code Style

- **Quotes**: [✓/✗] — Single quotes preferred
- **Typing**: [✓/✗] — Strong typing enforced

### 4. RESTful API

- **JSON API spec**: [✓/✗] — Query string format
- **Response fields**: [✓/✗] — snake_case
- **Route separator**: [✓/✗] — Uses `-`
- **GET safety**: [✓/✗] — No mutations or request body

### 5. Architecture

- **Domain structure**: [✓/✗] — app/Features/{FeatureName}/
- **Model sections**: [✓/✗] — Correct order

### 6. Git Conventions

- **Branch naming**: [✓/✗]
- **Commit message**: [✓/✗]

### 7. Code Smell

- **Long methods**: [✓/✗] — [count or "None"]
- **Deep nesting**: [✓/✗] — [count or "None"]
- **Dead code**: [✓/✗] — [instances or "None"]
- **Magic values**: [✓/✗] — [instances or "None"]
- **Too many parameters**: [✓/✗] — [instances or "None"]
- **Duplication**: [✓/✗] — [instances or "None"]

### 8. Logic Issues

- **Conflicting conditions**: [✓/✗] — [instances or "None"]
- **Unreachable code**: [✓/✗] — [instances or "None"]
- **Complex boolean logic**: [✓/✗] — [instances or "None"]
- **Misleading names**: [✓/✗] — [instances or "None"]
- **Inconsistent returns**: [✓/✗] — [instances or "None"]
- **Logic vs. comments**: [✓/✗] — [instances or "None"]

### 9. Configuration & Service Providers

- **`env()` outside config**: [✓/✗] — [instances or "None"]
- **Listener/binding registration timing**: [✓/✗] — [instances or "None"]

### Commands Run

- `pint --test`: [output summary, or "not run" with the reason]
- `composer code-quality`: [output summary or "not run"]

### Recommendations

[Specific actionable items with file paths and line numbers for every ✗ item above, grouped by Action (Blocker →
Should fix → Nice-to-have) and ordered by Severity within each group. Skip Note-only items. For security-related
findings, run the `security-review` skill instead.]
```
