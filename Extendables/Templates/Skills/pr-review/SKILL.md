---
name: pr-review
description: Review the diff between two branches following project conventions. Use when the user wants to review a PR, compare branches before merging, or audit what a feature branch adds on top of a base branch.
metadata:
    usage: '@pr-review <source-branch> <target-branch>'
    example: '@pr-review p1/feat/#1-login p1/develop'
    conventions: '@ref ../code-review/references/REFERENCE.md'
compatibility: Requires git and a PHP project with ./vendor/bin/pint
allowed-tools: Bash(git:*)
---

## What I Do

Perform a structured code review of the diff between two branches and output a detailed report with a risk-weighted verdict and status per
category. All review rules and the output report template are defined
in [REFERENCE.md](../code-review/references/REFERENCE.md).

Rate every finding by **severity** and **likelihood of occurring in reality**, and derive the final verdict
(Pass / Pass with comments / Fail) from those ratings as defined in **Risk Assessment & Verdict** in
[REFERENCE.md](../code-review/references/REFERENCE.md). Rare or theoretical issues must not fail otherwise working code — do not chase perfection
or invent findings to appear useful.

Always fetch the latest remote changes before reviewing, then use a dedicated `git worktree` for each PR review. This
keeps the user's active working copy free for their own feature work and lets multiple AI agents review multiple
branches concurrently without checking out over each other.

## When to Use Me

Trigger when the user says any of:

* "review PR", "PR review", "review pull request"
* "review diff between branches", "compare branches"
* "review `<branch>` against `<branch>`", "review `<branch>` to `<branch>`"
* "review `<branch>` before merging"

Do NOT trigger for general coding assistance, writing new code, explaining concepts, or reviewing uncommitted
working-tree changes (use `code-review` for that).

## My Procedures

### Step 1: Parse Branch Arguments

Extract the **source branch** (feature/PR branch) and **target branch** (base branch, e.g. `develop`) from the user's
message.

If either branch is missing, ask the user:
> Which two branches should I compare? Provide: `<source-branch>` (the PR branch) and `<target-branch>` (the base
> branch).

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

* `<review-source-ref>` should be `origin/<source-branch>` when that remote ref exists, otherwise `<source-branch>`.
* `<review-target-ref>` should be `origin/<target-branch>` when that remote ref exists, otherwise `<target-branch>`.

### Step 3: Create an Isolated Review Worktree

Create and use a dedicated worktree for the source branch before gathering the diff or running checks. Name the
directory from the source branch, replacing path separators and unsafe characters with `-`.

```bash
git worktree list
git worktree add --detach ../<project-name>-pr-review-<safe-source-branch> <review-source-ref>
cd ../<project-name>-pr-review-<safe-source-branch>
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

### Step 5: Run Code Quality Checks

Run Pint against only the PHP files that the diff adds or changes. A new worktree has no `vendor/` directory, so use the
Pint binary of the original repository, by its absolute path, from inside the review worktree:

```bash
git diff <review-target-ref>...<review-source-ref> --name-only -z --diff-filter=d -- '*.php' \
    | xargs -0 -r <original-repository-path>/vendor/bin/pint --test
```

`xargs -r` skips Pint when no PHP file changed; without a file list, Pint checks the whole project.

If Pint cannot run against the worktree, for example because the project's PHP runs in a container that does not mount
it, do not install dependencies in the worktree. Report `pint --test` as "not run" with the reason, and do not count it
as a failure.

Refer to **Section 1 (Code Formatting)** in [REFERENCE.md](../code-review/references/REFERENCE.md) for rules.

### Step 6: Review Against Conventions & Output Report

Load and apply all rules from [REFERENCE.md](../code-review/references/REFERENCE.md) — Sections 1 through 9 — against
the diff content gathered in Step 4. For security-specific review, use the `security-review` skill instead.

Use the **Output Report Template** defined at the bottom of [REFERENCE.md](../code-review/references/REFERENCE.md), with
the heading:

```
## PR Review Report: `<source-branch>` → `<target-branch>`
```

For **Section 6 (Git Conventions)**, verify the source branch name matches the branch-name format in
[git.md](../../../doc/conventions-and-standards/git.md) §2 in addition to checking commit messages.

### Step 7: Clean Up the Review Worktree

After preparing the review report and before sending the final response, return to the original repository and remove
the dedicated review worktree:

```bash
git worktree remove ../<project-name>-pr-review-<safe-source-branch>
```

If cleanup fails because files changed during checks, report the worktree path and the cleanup error in the final
response instead of force-removing it.
