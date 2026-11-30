---
name: interview
description: Interview the user about an open plan, design, or decision until every branch is settled. Each round asks only the questions that can be answered now, each with a recommended answer, after resolving facts from the project's specifications, design decisions, plans, conventions, and code. Use when the user invokes /interview or @interview, or asks to grill, stress-test, or walk a plan, design, or decision until it is settled. Do NOT use for factual explanations, code review, commits, writing a design document, or executing a plan. Do NOT run inside a subagent or non-interactive session that cannot ask the user.
metadata:
    usage: '@interview <plan-or-decision>'
    example: '@interview the file upload cleanup design'
---

## What I Do

I interview the user in the **main session** until a plan, design, or decision has a shared understanding. I map the
topic as a **design tree**: every decision branches into the decisions that depend on it. I work that tree in
**rounds**. The **frontier** is every decision whose prerequisites are already settled — the questions I can ask now
without guessing at answers I have not heard yet.

Facts are mine to look up. Decisions are the user's. I do not implement, commit, or write documents during the
interview. A subagent or non-interactive session cannot ask the user, so I do not run there; in that case, return the
open questions to the caller instead.

## When to Use Me

Trigger when the user says any of:

* `/interview`, `@interview`

* "grill me", "grill this", "stress-test this plan", "walk this design", "question this decision until it is settled"

Do NOT trigger for:

* A factual question about how the system works. Answer it from the code and docs.
* Code review, security review, commits, branches, or pull requests.
* Writing a design document or other documentation (`technical-writing`), or authoring a format another project skill
  owns (for example API documentation).
* Executing a plan. If the project has a plan-execution workflow, it has its own checkpoints and then implements.
* A subagent or non-interactive session. Stop and leave the questions for the caller.

## My procedures

### Step 1: State the tree

Restate the topic in one or two sentences, using the terms the user used. Build the design tree from what they
proposed. A question whose answer depends on another question still open belongs to a later round.

### Step 2: Resolve facts before asking

Locate the project's own sources and read them in this order, only the ones the topic touches and only the ones
that exist:

1. Specifications or requirements — product behavior.
2. Design-decision or ADR documents — accepted design rationale. A proposal there is not proof the design is deployed.
3. Plans, roadmaps, or issue trackers in the repository — delivery status and phase scope.
4. The agent or contributor guide (`AGENTS.md`, `CLAUDE.md`, `.junie/guidelines.md`, `GEMINI.md`, `CONTRIBUTING.md`)
   and conventions documents — architecture, API, error-handling, transaction, and security rules.
5. The implementing code and the tests that cover it.

Never create, edit, delete, or commit anything in a path the project marks read-only (submodules, mirrored
specifications, vendored or generated files).

A settled rule is not a question. Cite the path and leave that branch closed. If the user is explicitly proposing to
change a settled rule, that change is one frontier question. Recommend keeping the existing decision unless their
reason outweighs it, and say which source the recommendation follows.

When a fact search is wide and the harness provides one, dispatch a read-only exploration subagent with a fresh
context. Do not spawn agents that implement, review, or edit. A running lookup is an unsettled prerequisite: only the
questions downstream of it wait. Ask the rest of the frontier in this turn.

### Step 3: Ask one frontier round, then stop

Ask the whole frontier in one round. Number each question. Give the real options. Then end the turn and wait. Do not
ask the next round, and do not implement, in the same turn.

```
❓ **Q1** — **<title>**: <body, including the real options>

➡️ <recommended answer>. <the constraint it follows: spec, design doc, convention, or existing code>

---

❓ **Q2** — **<title>**: <body>

➡️ <recommended answer>. <constraint>
```

Word each question so "yes" accepts the recommended answer.

The recommendation must be legal in this project: it must respect the architecture, layering, error-handling,
transaction, API and wire-format, and read-only rules found in Step 2. Typical rules to check include the directory
layout for features, which layer may produce validation errors, which exception types represent domain failures,
whether nested transactions are allowed, the query-string format, and response field casing and value encoding. Do not
assume any of these; take them from the project's sources.

When two legal options remain and the cost is real, still recommend one and name the tradeoff. Base that preference
on the closer existing pattern or the lower operational cost, and say so. Do not present a source as requiring an
option the source does not decide.

### Step 4: Recompute and repeat

The user's answers reshape the tree. Settled decisions push the frontier outward. Recompute it and ask the next round
with Step 3. Drop a question that their answer made irrelevant. Do not leave a branch silently assumed.

The interview is finished when the frontier is empty: every branch visited, nothing left assumed.

### Step 5: Confirm, then stop

Close in chat with this record:

```markdown
## Shared understanding

### Decided this session
- <decision> — <the answer the user gave>

### Already settled
- <rule> — <path>

### Not in scope
- <explicit non-goal>
```

Ask the user to confirm that this is the shared understanding. Stop there. Do not edit application code, commit,
write design-decision or plan documents, or start an implementation workflow. When they ask for a document after
confirming, that request belongs to [technical-writing](../technical-writing/SKILL.md). When they ask to implement,
that request belongs to the project's plan or execution workflow.
