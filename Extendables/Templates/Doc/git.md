# Git conventions and standards

These rules cover branches, pull requests, and commit messages. The `git-branching`, `git-commit`, and `pr-open` skills
apply them and cite this document by section number, so keep the numbered sections in their current order.

## 1. Git flow

Follow [git flow](https://danielkummer.github.io/git-flow-cheatsheet/) with these main branches:

| Branch           | Holds                                    |
|:-----------------|:-----------------------------------------|
| `master`         | The latest release code                  |
| `develop`        | Code in development                      |
| `testing`        | Development and testing environment code |
| `staging`        | Staging environment code                 |
| `production`     | Production environment code              |
| `release/vX.X.X` | Release code, one branch per version     |

## 2. Branch name

Template:

```text
{phase}/{group}/#{issue-id}-{name}
```

Examples:

- `p2.5/feat/#3-authentication`: implements the authentication feature for issue 3
- `p2.5/conf/update-access-token-lifetime`: configures the API access token lifetime, with no related issue

Parts:

- `phase`: the project phase identifier, e.g. `p1` or `p2.5`. See
  [5. Multiple phases project](#5-multiple-phases-project)
- `group`: the group from the table below that matches the change
- `issue-id`: the related issue's ID in the task management tool (GitHub, Jira, Backlog, etc.,), usually an integer. Can
  be skipped when
  there is no related issue
- `name`: a descriptive name for the branch. Must replace spaces with `-`

| Group    | Use for             |
|:---------|:--------------------|
| `feat`   | Feature code        |
| `fix`    | Bug fix code        |
| `hotfix` | Hotfix code         |
| `ref`    | Refactor code       |
| `test`   | Unit test code      |
| `conf`   | Configuration code  |
| `chore`  | Other kinds of code |

## 3. Pull request

- Must not create a large pull request. Prefer several pull requests with few changes each over one pull request with
  many changes
- Must give setup instructions for the changes in the pull request description when they are necessary, e.g. new
  dependencies or master data updates

## 4. Commit message

You can also share this section with an LLM to help it write commit messages.

Format:

```text
{type}: {Short summary in sentence case}

- {Main change, referencing files or modules if relevant.}
- {Additional changes, improvements, or fixes.}
- {Documentation updates, dependency changes, or clarifications.}
```

| Type     | Use for             |
|:---------|:--------------------|
| `feat`   | Feature code        |
| `fix`    | Bug fix code        |
| `hotfix` | Hotfix code         |
| `ref`    | Refactor code       |
| `test`   | Unit test code      |
| `conf`   | Configuration code  |
| `chore`  | Other kinds of code |
| `doc`    | Documentation       |

Guidelines:

- Use the correct commit type
- Keep the summary concise and in sentence case
- Use clear, specific bullet points, one per change
- Reference files, modules, or dependencies when relevant
- Avoid overly verbose descriptions and unnecessary details
- Do not include unrelated changes in the same commit

Example:

```text
chore: Update queue config to use Redis and revise README

- Set the default queue connection to `redis` in `queue.php`.
- Update system requirements and dependencies in README for Laravel 12, PHP 8.3, Postgres 17, and Redis 7.
- Fix typos and improve phrasing for clarity.
```

## 5. Multiple phases project

When the project has several phases, organize each phase's development branches into a directory named after the
phase. For example, phase 1 has these branches:

- `p1/develop`: the merge branch for all code in development
- `p1/feat/#1-login`: the development branch for the login feature
- `p1/fix/#2-failed-to-login`: the fix branch for the failed-to-login error

## 6. Hotfixes and minor changes

Organize all hotfixes and minor changes that the client orders on one day into one directory. Name the directory in
`yyyymmdd` format, after the date the client ordered the changes and they were developed. For example, hotfixes and
minor changes ordered on 20 April 2024 are organized as follows:

- `20240420/conf/#10-extend-session-time`: the branch that configures the session lifetime
- `20240420/hotfix/#11-unable-to-update-password`: the branch that fixes the unable-to-update-password error
