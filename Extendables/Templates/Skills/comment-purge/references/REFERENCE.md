# Comment Purge Rules

Classify every in-scope comment as **keep**, **remove**, **rewrite** or **uncertain**. Then check the prose of every
comment that stays, under **Writing**. The lists below are not exhaustive: judge any other comment by the same test,
*would a future maintainer lose something they can't get from the code, the docs or git history if this comment went
away?*

## Keep

| Category | Examples |
|---|---|
| **Why** | intent, business rule, trade-off, the reason for a workaround or an unusual choice, a pitfall a reader would otherwise fall into |
| **How** | a non-obvious algorithm, protocol or invariant: what the code relies on, not a restatement of each line |
| **Up-to-date document reference** | a pointer into the project's specification, if it has one, or into `doc/design-and-decision/`, when the file exists and the cited section still says what the comment claims |
| **Reference to other code** | `@see`, "mirrors `X`", "kept in sync with `Y`", "the same rule as `Z::handle()`", when the target still exists |
| **Open TODO / FIXME** | work or a decision still pending: the code doesn't do it yet, or the person who owns the decision hasn't answered |
| **PHPDoc and similar** | docblocks with `@param`, `@return`, `@var`, `@throws`, `@property`, `@mixin`, `@template`, generics (`array<int, string>`), class or method summaries that state a contract; JSDoc / TSDoc |
| **Tool directives** | `@phpstan-ignore*`, `@codeCoverageIgnore*`, `@noinspection`, `phpcs:`, `@psalm-*`, `eslint-disable`, `# shellcheck`, `# syntax=` in Dockerfiles, shebangs, `# -*- … -*-`, license / copyright headers |

## Remove

| Category | Examples |
|---|---|
| **What** | narration that restates the code: `// Get the user`, `// Loop over the items`, `// Return the response`, `/** Constructor. */`, a docblock that only repeats the method name with no `@` tags or contract |
| **Plan reference** | any pointer to a temporary working document (an agent plan file, a scratch note, a chat): these are not lasting documentation |
| **Stale reference** | the cited document or section no longer exists, or no longer says what the comment claims |
| **Handled TODO** | the code now does what the TODO asked, or an answered decision has settled it |
| **Commented-out code** | old implementations, disabled calls, debug output |
| **Noise** | section banners with no information (`// ----- Helpers -----` in a short class), changelog or author notes (`// Added by …`, `// Changed in round 2`), notes to the reviewer or to another agent |

## Rewrite (instead of removing)

A comment that mixes kinds keeps its valuable part:

* Drop only the plan pointer and keep the why. For example, `Archive before deleting (plan step 7).` becomes
  `Archive before deleting.`
* If the plan was the **only** place a why that still matters was written down, put that why into the comment in one
  or two sentences, without the pointer. Point to the specification or `doc/design-and-decision/` instead when it covers
  the same reason.
* Drop the what-part of a comment and keep its why-part.
* Fix a stale reference only when the new location is certain (same page, renumbered section). Otherwise it is
  **uncertain**.
* A TODO that is partly handled: shorten it to the part still pending.
* After dropping the worthless part, the remaining sentence must pass **Writing**. Report a wording-only edit as
  **prose**. When the edit also drops a plan pointer, a what-part, or a handled portion of a TODO, report that
  category.

## Writing

Classify for value first. Clearer wording does not keep a **what** comment, a plan pointer, a stale reference,
a handled TODO, or commented-out code. Remove them anyway.

Then check every comment that will remain. Read
[technical-writing](../../technical-writing/SKILL.md) and apply only these parts:

* **Establish the task and evidence.** Use real symbols and paths and the project's existing terms. Do not invent a
  reason, present a proposal as current behavior, or make an uncertain claim sound certain.
* **Write clear, precise prose.** Lead with the point. Use familiar words, active voice, and concrete subjects. Put
  a condition or warning before the action it governs. Keep one instruction per sentence. Place "only" and "not"
  beside the words they modify. Remove filler, idioms, and "easy" or "simple". Never change a literal path or
  command to satisfy style.

On a code comment, leave the rest of that skill unused. Do not turn the comment into a tutorial, how-to, reference,
or explanation, and do not add a file, heading, or table. Skip its API documentation and pull-request
guidance. Apply its runtime guidance (scheduling, queues, configuration) only when the comment itself states that
behavior.

Judge the remaining prose as follows:

* Rewrite a valuable comment whose wording hides the point, and report the category **prose**. The comment stays,
  because it still carries the point.
* A comment that is already precise stays **keep**. Do not restyle it for voice alone.
* Preserve the claim, identifiers, paths, commands, and citations. When a clearer sentence would change the meaning,
  the comment is **uncertain**. Put the proposed sentence in the options.
* Leave tool directives, shebangs, license headers, and PHPDoc tags and types as they are. A PHPDoc summary that
  states a contract is prose, so check it.
* Keep the file's comment marker and line width. Add a Markdown heading, a table, or "you" only when the surrounding
  comments already use them. Prefer a direct command or a plain statement.

Examples:

* `// We basically just archive it first since you can't get a deleted article back` becomes
  `Archive before deleting: a deleted article cannot be restored.` (**prose**).
* `// Simply returns the user` is **what**. Remove it.

## Uncertain

Leave the comment untouched and ask, or report it where asking is not possible:

* why or what? The comment might hold intent that isn't obvious from the code.
* A TODO whose resolution I can't confirm from the code, or that waits on a decision by someone else.
* A document reference whose section changed meaning.
* A comment that refers to an external system, ticket or person I can't verify.
* Removing it would leave a non-obvious piece of code with no explanation at all.
* A clearer sentence would change the claim, or I can't tell whether it would. Quote the proposed sentence in the
  options.

## Not comments: never touch

* PHP attributes `#[...]`
* `//`, `#`, `/*` inside strings, heredocs / nowdocs, regular expressions, URLs, SQL, YAML values
* Docker `ARG` / `LABEL` values, Pint / PHPStan config values

## After editing

* No empty docblocks, lone `*` lines, double blank lines or a blank line left before a closing `}`.
* Keep the remaining comments in the file's style (marker, wrap width, capitalisation).
* Remaining prose passes **Writing**: the point is explicit, and identifiers, paths, commands, and citations are
  unchanged.
* Only comment lines change: the token hash of every PHP file stays identical (SKILL.md Step 5).
