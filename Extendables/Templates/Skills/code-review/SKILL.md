---
name: code-review
description: Review code changes following project conventions. Use when the user asks for code review, code analysis, PR review, or wants to check code quality. Do NOT use for general coding tasks unrelated to reviewing existing changes.
metadata:
    usage: '@code-review'
    example: '@code-review current code changes'
    conventions: '@ref ./references/REFERENCE.md'
---

## What I Do

Perform a structured code review against project conventions and output a detailed report with a risk-weighted verdict and status per
category. All review rules and the output report template are defined
in [REFERENCE.md](./references/REFERENCE.md).

Rate every finding by **severity** and **likelihood of occurring in reality**, and derive the final verdict
(Pass / Pass with comments / Fail) from those ratings as defined in **Risk Assessment & Verdict** in
[REFERENCE.md](./references/REFERENCE.md). Rare or theoretical issues must not fail otherwise working code — do not chase perfection
or invent findings to appear useful.

This skill covers logic, formatting, naming, and architecture. For security-specific review (SQL injection,
XSS, CSRF, hardcoded credentials, insecure logging, vulnerable dependencies, etc.), use the `security-review`
skill instead.

Review local changes in the user's current worktree and workspace. Do not create, switch to, or clean up a separate
`git worktree` for this skill; the purpose is to inspect the exact unpushed changes the user is working on before they
push to remote.

## When to Use Me

Trigger when the user says any of:

* "review code", "review this", "code review"

* "analyze code", "analyze changes"

* "check code", "review changes"

Do NOT trigger for general coding assistance, writing new code, or explaining concepts.

## My procedures

### Step 1: Gather Information

Stay in the current repository checkout and workspace. Do not run `git checkout`, `git switch`, or `git worktree`
commands for this review.

Run the following to understand what changed:

```bash
git status --short --untracked-files=all
git diff HEAD
git ls-files --others --exclude-standard
```

`git diff HEAD` covers staged and unstaged changes but not new files. Read each untracked file in full. Identify all
modified and new files before proceeding.

### Step 2: Run Code Quality Checks

Run Pint on the changed and new PHP files only, from the repository root:

```bash
{ git diff HEAD --name-only -z --diff-filter=d -- '*.php'; git ls-files -z --others --exclude-standard -- '*.php'; } \
    | xargs -0 -r ./vendor/bin/pint --test
```

`xargs -r` skips Pint when no PHP file changed; without a file list, Pint checks the whole project. When the project's
PHP runs in a container, list the files on the host and pass them to Pint inside the container. The project's
`AGENTS.md` names that container.

Refer to **Section 1 (Code Formatting)** in [REFERENCE.md](./references/REFERENCE.md) for rules.

### Step 3: Review Against Conventions

Load and apply all rules from [REFERENCE.md](./references/REFERENCE.md) — Sections 1 through 9.

### Step 4: Output Report

Use the **Output Report Template** defined at the bottom of [REFERENCE.md](./references/REFERENCE.md).
