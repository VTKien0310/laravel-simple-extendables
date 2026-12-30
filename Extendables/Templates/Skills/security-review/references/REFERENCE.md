# Security Review Conventions

> **Reusable reference** — used by `skills/security-review/SKILL.md` and `skills/security-pr-review/SKILL.md`.
> Covers general, stack-agnostic security categories so this skill stays portable across projects.
> Framework/language examples (Laravel, Blade, Eloquent, etc.) are illustrative only — apply the underlying
> principle to whatever stack the project actually uses.

## Review Categories & Rules

### 1. SQL Injection

* Must use parameter binding, an ORM, or a query builder (e.g. Eloquent, Doctrine, Prisma) for all queries.
* Must never concatenate or interpolate raw user input into a SQL string (e.g. raw `whereRaw`/`selectRaw` or
  string-built queries with unescaped input).
* Should validate and cast user input types before using them in queries.

### 2. XSS (Cross-Site Scripting)

* Must escape/encode user-supplied data before rendering it in HTML/templates (e.g. Blade's `{{ }}`, React's
  default JSX escaping).
* Must avoid raw/unescaped output helpers (`{!! !!}`, `dangerouslySetInnerHTML`, `v-html`) with unsanitized
  input.
* Must not reflect raw request input back into API responses or views without sanitization.
* Should sanitize rich-text/user-generated content before storage or rendering if it will be rendered as HTML.

### 3. CSRF (Cross-Site Request Forgery)

* Must rely on the framework's built-in CSRF protection for state-changing, cookie/session-authenticated
  routes (e.g. Laravel's `VerifyCsrfToken` middleware); must not disable it without a documented reason.
* Must use proper token-based authentication (e.g. bearer tokens, signed API tokens, Sanctum/JWT) for stateless
  API endpoints instead of cookie-only session auth for state-changing actions.

### 4. Mass Assignment / Over-Posting

* Must explicitly whitelist assignable fields (e.g. Eloquent `$fillable`/`$guarded`, an explicit DTO, or
  request-validation rules) rather than blindly persisting an entire request payload.

### 5. Authorization / Access Control

* Must enforce authorization checks (e.g. policies, gates, guards, middleware) on every action that accesses or
  modifies data — authentication alone is not sufficient.
* Should verify checks exist at the resource-instance level, not just the route/role level, wherever a request
  can act on a specific record (e.g. "does this user own this record?").

### 6. Hardcoded Credentials & Secrets

* Must never hardcode credentials, tokens, API keys, or other secrets in source code; must load them from
  environment variables / configuration instead.
* Must never commit `.env` files, private keys (`*.pem`, `*.key`), or other files containing secrets.

### 7. Logging of Secrets

* Must never log secrets, credentials, tokens, or API keys in application logs, exception traces, or
  third-party logging services.
* Must scrub/redact sensitive fields before logging request/response payloads.

### 8. Logging of Personal Info (PII)

* Must never log personally identifiable information (full names, emails, phone numbers, addresses, etc.) in
  application logs or third-party logging/monitoring services.
* Should mask or omit PII fields (e.g. log a user ID instead of an email/name) when logging is needed for
  debugging or audit purposes.

### 9. Client-Side Storage of Sensitive Data

* Must encrypt any secrets, sensitive data, or personal info before storing it in browser local storage or
  session storage.
* Should avoid storing such data client-side at all when it is not strictly necessary, preferring server-side
  session/state instead.

### 10. Dependency Vulnerabilities

* Should regularly audit dependencies for known vulnerabilities (e.g. `composer audit`, `npm audit`,
  `pip-audit`) and keep them up to date.

### 11. Project-Specific Conventions

* Apply any additional security/secret-handling rules documented in this project's own instructions file
  (`AGENTS.md`, `CLAUDE.md`, or equivalent) or org-wide conventions doc — e.g. named sensitive environment
  variables, files that must never be committed, or a required auth stack. These are looked up per-project
  (see Step 2 of `SKILL.md`), not hardcoded here, so this skill stays portable across projects.

## Risk Assessment & Verdict

There is no perfect code, and most findings are trade-offs. The goal of this review is code that meets its
requirements with only a rare chance of failing in production — not code free of every conceivable flaw. Rate
**every** finding on two axes, then derive the verdict from those ratings, never from the mere presence of a `✗`.

### Severity (impact if it happens)

| Level    | Meaning    |
|:---------|:-----------|
| Critical | Remote compromise, auth bypass, leaked secrets/credentials, or mass exposure of personal data. |
| High     | Unauthorized access to or modification of other users' data; exposure of limited sensitive data.     |
| Medium   | Weakness that needs chaining with another flaw, or exposes low-sensitivity information.   |
| Low      | Hardening or defense-in-depth gap with no direct exploit path.      |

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

For security findings, likelihood is **exploitability**: who can reach the code (anonymous internet, any
authenticated user, admin only, internal queue/scheduler only), what an attacker must already know or control,
and whether the input is actually attacker-controlled.

### Action (severity × likelihood)

| Severity \ Likelihood | Likely       | Possible     | Rare         | Theoretical |
|:----------------------|:-------------|:-------------|:-------------|:------------|
| Critical              | Blocker      | Blocker      | Should fix   | Note only   |
| High                  | Blocker      | Should fix   | Nice-to-have | Note only   |
| Medium                | Should fix   | Nice-to-have | Nice-to-have | Note only   |
| Low                   | Nice-to-have | Nice-to-have | Note only    | Note only   |

Exceptions: hardcoded secrets, committed key/secret files, and secrets written to logs are always
**Critical + Likely** (Blocker), since exposure cannot be undone once pushed. Known-vulnerable dependencies take
the advisory's severity, and their likelihood depends on whether the vulnerable code path is actually used.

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
## Security Review Report

### Summary

[Pass / Pass with comments / Fail] — Brief overall assessment

**Risk tally**: [N] Blocker, [N] Should fix, [N] Nice-to-have, [N] Note only — one line on why this verdict.

### Findings

| # | Location (file:line) | Issue | Severity | Likelihood | Trigger scenario | Action |
|:--|:---------------------|:------|:---------|:-----------|:-----------------|:-------|
| 1 | ...                  | ...   | ...      | ...        | ...              | ...    |

[Write "No findings." instead of the table when there are none. Every ✗ below must reference a finding #.]

### 1. SQL Injection

- **Parameterized queries**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 2. XSS

- **Output escaping**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 3. CSRF

- **CSRF/token protection**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 4. Mass Assignment / Over-Posting

- **Field whitelisting**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 5. Authorization / Access Control

- **Authorization checks**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 6. Hardcoded Credentials & Secrets

- **No hardcoded secrets**: [✓/✗]
- **No committed secret files**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 7. Logging of Secrets

- **No secrets in logs**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 8. Logging of Personal Info (PII)

- **No PII in logs**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 9. Client-Side Storage

- **Encrypted at rest (client-side)**: [✓/✗]
- **Issues**: [list any violations or "None"]

### 10. Dependency Vulnerabilities

- **Audit run**: [✓/✗] — [tool used, e.g. composer audit, or "not applicable"]
- **Vulnerable packages found**: [list or "None"]

### 11. Project-Specific Conventions

- **Source(s) consulted**: [e.g. AGENTS.md § Security & Secret Handling, or "None found"]
- **Issues**: [list any violations or "None"]

### Commands Run

- `composer audit` / `npm audit`: [output summary, "not applicable", or "not run" with the reason]

### Recommendations

[Specific actionable items with file paths and line numbers for every ✗ item above, grouped by Action (Blocker →
Should fix → Nice-to-have) and ordered by Severity within each group. Skip Note-only items.]
```
