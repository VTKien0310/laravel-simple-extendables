---
name: technical-writing
description: Write, edit, or review project documentation, including README files, design decisions (ADRs), reference docs, and operational guides, and draft PR descriptions or commit messages. Use for documentation clarity and technical accuracy. Defer to a dedicated project skill or tool when one owns the format (for example API collections or OpenAPI docs, commits, pull requests). Not for product UI copy or for files the project marks read-only.
---

# Technical writing

Help the reader understand the system or complete a concrete task on the first read. Adapt the depth to the reader
and purpose. Preserve the user's scope and existing document language.

## Find the project's sources first

This skill carries no project facts. Before writing, locate the sources the project already has, and read only the
ones the topic touches:

- The agent or contributor guide: `AGENTS.md`, `CLAUDE.md`, `.junie/guidelines.md`, `GEMINI.md`, `CONTRIBUTING.md`.
- `README*` files and documentation directories such as `doc/` or `docs/`.
- Conventions and standards documents (architecture, coding, API, Git, security).
- Design-decision or ADR documents, specifications, and plan or roadmap directories.
- The implementing code, configuration, and the tests that cover it.

When a source is missing, do not invent it. Fall back to the code and configuration, and say which claims you could
not ground in a document.

## Establish the task and evidence

- Infer the reader, goal, and expected result from the request and nearby documentation. Ask only when unresolved
  ambiguity materially changes the document.
- Read the relevant implementation, configuration, and existing documentation before stating how the system works.
  Use real symbols, paths, flags, and commands. Keep established domain terms instead of inventing synonyms.
- Consult the project's design-decision documentation, if any, for architectural rationale. Distinguish implemented
  behavior, accepted decisions, and proposals. A proposal does not prove that its design is deployed.
- When sources disagree, trace the relevant code and configuration and report the discrepancy. Do not invent the
  reason for a decision or silently present a specification as current behavior. Mark unverified claims explicitly.
- Update the existing document where readers expect the information. Keep edits focused and link to authoritative
  guidance rather than copying rules or rewriting unrelated sections.

## Choose a useful structure

Use the Diátaxis modes as a guide, not a requirement to reorganize the repository:

| Reader's need   | Structure                                                                                              |
|:----------------|:-------------------------------------------------------------------------------------------------------|
| Learn by doing  | Tutorial: state what the reader will build, give bounded steps, and show observable results.           |
| Complete a task | How-to: state prerequisites, give direct steps, explain relevant branches, and verify success.         |
| Look up facts   | Reference: mirror the interface or configuration, with exact names, constraints, defaults, and errors. |
| Understand why  | Explanation: describe the problem, decision, constraints, alternatives, and consequences.              |

Keep each section focused on its purpose. Existing documents may combine modes in clearly separated sections.
Split and link only when that improves navigation; do not force new files or a fixed template onto a small edit.
For design decisions, follow nearby documents and retain the reasoning as well as the resulting behavior.

## Write clear, precise prose

- Lead with the outcome or main point. Use familiar words, active voice, and concrete subjects. Address the reader as
  “you” when giving instructions; use direct commands for steps and plain statements for facts.
- Put prerequisites, conditions, and consequential warnings before the action they govern. Put the common case first.
- Keep one instruction per sentence. Split sentences that carry unrelated thoughts, but vary sentence length and
  retain words needed for precision. Sentence length is a diagnostic, not a numerical limit.
- Keep each technical term consistent. Place “only” and “not” beside the words they modify. Replace ambiguous
  pronouns and long noun chains with explicit nouns and relationships.
- Remove filler, unsupported claims, idioms, and unnecessary jargon. Avoid describing a task as easy or simple.
  Preserve uncertainty when the evidence warrants it; do not make a claim sound certain for stylistic reasons.
- Use numbered lists for ordered steps, bullets for parallel points, and tables for comparisons or mappings.
  Use descriptive links, sentence-case headings, and a coherent heading hierarchy that fits the existing document.
- Put identifiers and paths in code font. Use fenced examples with language labels, repository-relative links, and
  the indentation of the source language and nearby files. Never alter a literal path or command to satisfy prose rules.

## Respect the project's documentation boundaries

- Treat any path the project marks read-only as strictly read-only: submodules, mirrored specifications, vendored or
  generated files, `vendor/`, `node_modules/`, and anything the agent guide names. Do not create, edit, delete,
  format, or commit files there, fetch their remote changes, or run their scripts. Read them for context and record
  discrepancies in writable documentation or the response.
- When the project has a dedicated skill, tool, or workflow for a documentation format (for example an API
  collection, OpenAPI spec, or changelog generator), use it for that format. Prose guidance does not replace it. If
  the project requires documentation changes alongside contract changes, keep them in the same change.
- Consult the project's agent guide and conventions rather than duplicating their rules. For API examples, verify
  the actual wire names and values against the code: field casing, boolean and date encoding, and error shapes.
- For PR and commit drafts, read the project's Git conventions, if any (for example `doc/conventions-and-standards/git.md`
  or a section of the agent guide). Explain the problem, resulting behavior, and relevant validation. Do not impose a
  documentation template on those formats or invent test results. When the user requests the commit or pull request
  itself, use the project's dedicated Git skill or workflow if one exists.
- A writing request authorizes the requested document work, not commits, publication, deployment, or messages to others.
  Apply the relevant workflow and existing authorization before performing those actions.

## Make operational instructions reproducible

Identify the execution context: repository root or another directory, host or container, and local or deployed
environment. Name prerequisites and the expected output or observable success condition. Include meaningful failure
and recovery guidance when a partial operation can leave state behind. Use placeholders for credentials and personal
information, following the project's security conventions if it has them.

Runtime facts often differ from a stock framework guide. When one of these affects the topic, read the project's
configuration and decision documents instead of assuming framework defaults:

- Application server and process model: whether state survives between requests, how workers are started and
  reloaded.
- Scheduling and queues: what triggers scheduled work in each environment, which queues and workers process it, and
  whether local behavior matches deployed behavior.
- Configuration and secrets: how values reach the runtime (environment files, parameter stores, task or deployment
  definitions) and what a new environment-specific value requires.
- Logging and observability: where output actually goes in each environment. A local log file does not necessarily
  reach the deployed log system.
- Tests: the project's documented test command, required setup or cache steps before and after a run, the container
  or service it runs in, and any limits on parallel runs. Do not suggest a hand-written variant that skips those
  steps.

Inspect commands and their implementation before recommending them. Do not execute deployment, migration, destructive,
or externally mutating commands merely to validate prose. For documentation-only changes, checking paths, configuration,
and command definitions is usually sufficient; application tests are unnecessary unless behavior also changes.

For example, replace vague prose:

> The scheduler processes jobs automatically in production.

With a statement grounded in the project's actual design:

> `<trigger>` sends a message to `<queue>` on schedule. The worker for that queue runs the scheduled job.

## Review the result

Check that links and paths resolve, examples match the implementation, and commands identify their execution context.
Check that proposals and current behavior are distinguishable and that no secret or personal information appears.
For procedures, verify the prerequisite-to-result sequence and failure handling by inspection or authorized safe checks.
Inspect the diff for accidental changes outside the requested scope. Report what changed, the checks actually performed,
and any unresolved factual discrepancy.
