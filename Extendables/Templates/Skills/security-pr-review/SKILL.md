---
name: security-pr-review
description: Review the diff between two branches solely for security vulnerabilities — SQL injection, XSS, CSRF, mass assignment, authorization/access control, hardcoded credentials, insecure logging of secrets or PII, insecure client-side storage, and vulnerable dependencies. Use when the user wants a security review of a PR, wants to compare branches for security issues before merging, or wants to audit what a feature branch adds from a security standpoint. Do NOT use for general code quality (logic, formatting, architecture) — use pr-review for that.
metadata:
    usage: '@security-pr-review <source-branch> <target-branch>'
    example: '@security-pr-review p1/feat/#1-login p1/develop'
    conventions: '@ref ../security-review/references/REFERENCE.md'
compatibility: Requires git. Dependency-audit step uses composer audit (Composer/PHP projects) or npm audit (Node projects) when applicable to the project.
allowed-tools: Bash(git:*) Bash(composer:*) Bash(npm:*)
---

## What I Do

Perform a structured, security-only review of the diff between two branches and output a detailed report with a risk-weighted
verdict and status per security category. All review rules and the output report template are defined
in [REFERENCE.md](../security-review/references/REFERENCE.md).

Rate every finding by **severity** and **likelihood of occurring in reality**, and derive the final verdict
(Pass / Pass with comments / Fail) from those ratings as defined in **Risk Assessment & Verdict** in
[REFERENCE.md](../security-review/references/REFERENCE.md). Rare or theoretical issues must not fail otherwise working code — do not chase perfection
or invent findings to appear useful.

Always fetch the latest remote changes before reviewing, then use a dedicated `git worktree` for each PR review. This
keeps the user's active working copy free for their own feature work and lets multiple AI agents review multiple
branches concurrently without checking out over each other.

This skill focuses **solely** on security. For general code quality (logic, formatting, naming, architecture)
of a branch diff, use `pr-review` instead. For a security-only review of uncommitted working-tree changes (no branch
comparison), use `security-review` instead.

## When to Use Me

Trigger when the user says any of:

* "security review of this PR", "security PR review"
* "review `<branch>` against `<branch>` for security issues"
* "audit `<branch>` for security before merging"
* "compare branches for vulnerabilities"

Do NOT trigger for general PR review of logic/formatting/architecture (use `pr-review`), a security review of
uncommitted working-tree changes (use `security-review`), general coding assistance, writing new code, or explaining
concepts.

## My Procedures

### Step 1: Parse Branch Arguments

Extract the **source branch** (feature/PR branch) and **target branch** (base branch, e.g. `develop`) from the user's
message.

If either branch is missing, ask the user:
> Which two branches should I compare? Provide: `<source-branch>` (the PR branch) and `<target-branch>` (the
> base branch).

Do not validate branch existence until after fetching latest remote changes in Step 2.

### Step 2: Fetch Latest Changes

Always fetch the latest remote branch state before validating branches, creating the review worktree, or gathering the
diff:

```bash
git fetch --prune origin
```

After fetching, validate both branches exist locally or on `origin`:

```bash
git branch -a | grep "<source-branch>"
git branch -a | grep "<target-branch>"
```

Use the fetched remote refs for review when they exist:

* `<review-source-ref>` should be `origin/<source-branch>` when that remote ref exists, otherwise
  `<source-branch>`.
* `<review-target-ref>` should be `origin/<target-branch>` when that remote ref exists, otherwise
  `<target-branch>`.

### Step 3: Create an Isolated Review Worktree

Create and use a dedicated worktree for the source branch before gathering the diff or running checks. Name the
directory from the source branch, replacing path separators and unsafe characters with `-`. Use the
`security-pr-review` prefix so this never collides with a concurrent `pr-review` worktree for the same branch.

```bash
git worktree list
git worktree add --detach ../<project-name>-security-pr-review-<safe-source-branch> <review-source-ref>
cd ../<project-name>-security-pr-review-<safe-source-branch>
```

If the worktree path already exists, inspect `git worktree list` and either reuse it only when it already points to the
same source branch, or choose a unique suffix such as `-2`. Do not remove an existing worktree unless the user
explicitly asks.

Run all remaining review commands from inside the review worktree.

### Step 4: Gather Diff Information

Use the **three-dot diff** to show only what the source branch adds since diverging from the target (ignoring unrelated
changes on target):

```bash
git log <review-target-ref>..<review-source-ref> --oneline
git diff <review-target-ref>...<review-source-ref> --name-only
git diff <review-target-ref>...<review-source-ref>
```

Identify all modified files before proceeding.

### Step 5: Check for Project-Specific Security Conventions

Security specifics (which env vars are sensitive, which files must never be committed, which auth stack is in use) vary
per project and are intentionally not hardcoded into this skill, so it stays portable across projects. Read these from
**inside the review worktree** (the checked-out source branch), since the branch under review may itself have changed
these docs:

* A project instructions file (`AGENTS.md`, `CLAUDE.md`, or equivalent) with a "Security" or "Secret Handling"
  section.
* An org-wide conventions doc (e.g. `doc/conventions-and-standards/security.md` or similar) with a security section.

Layer any project-specific rules found on top of the general checklist — see **Section 11 (Project-Specific
Conventions)** in [REFERENCE.md](../security-review/references/REFERENCE.md).

### Step 6: Run Dependency Vulnerability Audit

From inside the review worktree, run whichever applies to the project (skip if neither is present):

```bash
composer audit --locked   # PHP/Composer projects
npm audit                 # Node/npm projects with a lock file
```

A new worktree has no installed packages, so `--locked` makes Composer audit `composer.lock` instead. If an audit cannot
run against the worktree, report it as "not run" with the reason.

Refer to **Section 10 (Dependency Vulnerabilities)** in [REFERENCE.md](../security-review/references/REFERENCE.md).

### Step 7: Review Against Security Conventions & Output Report

Load and apply all rules from [REFERENCE.md](../security-review/references/REFERENCE.md) — Sections 1 through 11 —
against the diff content gathered in Step 4, layered with anything found in Step 5.

Use the **Output Report Template** defined at the bottom of
[REFERENCE.md](../security-review/references/REFERENCE.md), with the heading:

```
## Security PR Review Report: `<source-branch>` → `<target-branch>`
```

### Step 8: Clean Up the Review Worktree

After preparing the review report and before sending the final response, return to the original repository and remove
the dedicated review worktree:

```bash
git worktree remove ../<project-name>-security-pr-review-<safe-source-branch>
```

If cleanup fails because files changed during checks, report the worktree path and the cleanup error in the final
response instead of force-removing it.
