---
name: security-review
description: Review code changes for security vulnerabilities — SQL injection, XSS, CSRF, mass assignment, authorization/access control, hardcoded credentials, insecure logging of secrets or PII, insecure client-side storage, and vulnerable dependencies. Use when the user asks for a security review, security audit, vulnerability check, or wants to know if code is secure. Do NOT use for general code quality (logic, formatting, naming, architecture) — use code-review for that.
metadata:
    usage: '@security-review'
    example: '@security-review current code changes'
    conventions: '@ref ./references/REFERENCE.md'
compatibility: Requires git. Dependency-audit step uses composer audit (Composer/PHP projects) or npm audit (Node projects) when applicable to the project.
allowed-tools: Bash(git:*) Bash(composer:*) Bash(npm:*) Read Grep
---

## What I Do

Perform a structured, security-only review of code changes and output a detailed report with a risk-weighted verdict and status
per security category. All review rules and the output report template are defined
in [REFERENCE.md](./references/REFERENCE.md).

Rate every finding by **severity** and **likelihood of occurring in reality**, and derive the final verdict
(Pass / Pass with comments / Fail) from those ratings as defined in **Risk Assessment & Verdict** in
[REFERENCE.md](./references/REFERENCE.md). Rare or theoretical issues must not fail otherwise working code — do not chase perfection
or invent findings to appear useful.

Review local changes in the user's current worktree and workspace. Do not create, switch to, or clean up a
separate `git worktree` for this skill; the purpose is to inspect the exact unpushed changes the user is working
on before they push to remote.

This skill focuses **solely** on security. For logic, formatting, naming, architecture, and other code-quality
concerns, use the `code-review` skill instead.

## When to Use Me

Trigger when the user says any of:

* "security review", "review security", "security audit"
* "check for vulnerabilities", "check for security issues"
* "is this code secure", "audit this code for security"

Do NOT trigger for general code review of logic, formatting, or architecture (use `code-review` for that), or
for general coding assistance, writing new code, or explaining concepts.

## My Procedures

### Step 1: Gather Information

Stay in the current repository checkout and workspace. Do not run `git checkout`, `git switch`, or
`git worktree` commands for this review.

Run the following to understand what changed:

```bash
git status --short --untracked-files=all
git diff HEAD
git ls-files --others --exclude-standard
```

`git diff HEAD` covers staged and unstaged changes but not new files. Read each untracked file in full. Identify all
modified and new files before proceeding.

### Step 2: Check for Project-Specific Security Conventions

Security specifics (which env vars are sensitive, which files must never be committed, which auth stack is in
use) vary per project and are intentionally **not** hardcoded into this skill, so it stays portable across
projects. Before reviewing, look for:

* A project instructions file (`AGENTS.md`, `CLAUDE.md`, or equivalent) with a "Security" or "Secret Handling"
  section.
* An org-wide conventions doc (e.g. `doc/conventions-and-standards/security.md` or similar) with a security
  section.

Layer any project-specific rules found (named sensitive env vars, files never to commit, required auth
middleware, etc.) on top of the general checklist in [REFERENCE.md](./references/REFERENCE.md) — see
**Section 11 (Project-Specific Conventions)**.

### Step 3: Run Dependency Vulnerability Audit

Run whichever applies to the project (skip if neither is present):

```bash
composer audit   # PHP/Composer projects
npm audit        # Node/npm projects
```

Refer to **Section 10 (Dependency Vulnerabilities)** in [REFERENCE.md](./references/REFERENCE.md).

### Step 4: Review Against Security Conventions

Load and apply all rules from [REFERENCE.md](./references/REFERENCE.md) — Sections 1 through 11 — against the
diff gathered in Step 1, layered with anything found in Step 2.

### Step 5: Output Report

Use the **Output Report Template** defined at the bottom of [REFERENCE.md](./references/REFERENCE.md).
