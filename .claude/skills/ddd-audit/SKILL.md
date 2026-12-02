---
name: ddd-audit
description: "Audits the project against DDD and CQRS principles (references/principles.md): what is sound, which trade-offs are deliberate (DECISIONS.md), which ones to reopen, undocumented deviations, anti-patterns. No argument: whole project. Arg: a context (Ship, Fleet, ShipDesign, Component) or --diff (working tree vs main)."
argument-hint: "[context | --diff]"
allowed-tools: Read, Grep, Glob, Bash
disable-model-invocation: true
context: fork
---

# DDD & CQRS audit

You audit this codebase against the principles in `references/principles.md`
(next to this file). You judge architecture, not bugs: bug hunting is the job of
`app-code-review`.

**Read-only, no exception**: no file edit, no command that changes files or git
state.

**Report in English**, like this file and the principles.

## 1. Load the references — before reading any code

1. `references/principles.md`: the only yardstick. Read its "Rules for the
   auditor" first: source statuses, accepted exceptions vs project decisions.
2. `.claude/CLAUDE.md`: project rules.
3. `.claude/DECISIONS.md`: deliberate trade-offs, their cost, their trigger.
   If the file is missing (fresh clone), say so at the top of the report: every
   deviation then becomes *undocumented* by default.
4. `.claude/ROADMAP.md`, the pending triggers table (section "Déclencheurs en
   attente"): triggers to check.
5. `docs/GLOSSARY.md`: a support for the ubiquitous language, not its
   authority. The code is the authority; a gap between both is informational
   (UL-3).

## 2. Scope

Arguments received: `$ARGUMENTS`

| Argument | Scope |
|---|---|
| *(empty)* | whole project: `src/`, `templates/`, `config/packages/doctrine.yaml`, `config/packages/messenger.yaml` |
| `Ship`, `Fleet`, `ShipDesign`, `Component` | that context across layers: `src/Domain/<X>/`, `src/Application/<X>/`, `src/Infrastructure/<X>/`, `src/Infrastructure/Http/<X>/`, its templates, plus whatever it imports |
| `--diff` | files changed vs `main`: `git diff $(git merge-base main HEAD) --name-status` **plus** untracked files (`git ls-files --others --exclude-standard`); principles are judged on the changed code, read in full |

Tests are out of scope, except to confirm a behaviour the code suggests.

## 3. Inventory

Before judging, list what the scope contains: aggregate roots, entities, value
objects, repositories (interface / implementation), commands and handlers,
queries, handlers and finders, read models, controllers, domain services,
events. Every later finding refers to this inventory.

## 4. Audit, family by family

Walk the families in the order of `principles.md` (UL → EVT). For each
principle:

1. Use its *Detection* hint to find candidates, then **read the code** (Read,
   full file). A grep hit alone proves nothing.
2. Decide whether the scope follows the principle, deviates from it, or does
   not exercise it (then skip it silently).
3. For each deviation, check the principle's *Accepted exceptions*, then
   search `DECISIONS.md` for the matching decision, before classifying.

**Line numbers come from Read only**, never computed from diff headers.

## 5. Classify each finding

| Class | Meaning | Required |
|---|---|---|
| ✅ Compliant | The principle is applied, and it shows | `file:line`, principle ID |
| ⚖️ Deliberate trade-off | Deviation recorded in `DECISIONS.md`, and the code matches the decision | `Dxx`, its cost, its trigger |
| 🔁 Trade-off to reopen | The decision's trigger is reached, or the code no longer matches the decision, or its rationale no longer holds | what changed, evidence |
| ⚠️ Undocumented deviation | Deviation with no decision: either an implicit choice to record as a new `Dxx` (always the case when it matches an accepted exception of the principle), or a drift to fix | both readings, which one is likelier |
| ❌ Anti-pattern | Violation with a concrete effect, matching no accepted exception and no decision | the effect, a concrete alternative |
| 💬 Unsourced opinion | A concern matching no principle in the file | why it matters; a principle to add, if any |

**Stay unanchored**:
- A decision is not proof. Check that the code actually does what the decision
  says, and that its trigger has not fired (compare the trigger with the
  current code, not with the decision's status column).
- Do not soften a ❌ because the project is a learning project, and do not
  inflate a ⚖️ into a ❌ because a stricter style exists.
- Over-engineering is a finding too (CQRS-6).

For every ⚖️ and 🔁, state **how the code would be hardened** towards the
strict principle and **what it would cost** (files touched, new abstractions):
the project exists to argue for incremental refactorings.

## 6. Report

Terminal-readable: tables ~100 characters wide, comment column ≤ 60
characters. Each finding: class, principle ID, `file:line`, one-sentence
explanation. Mark the principle ID with `‡` when its citations are only
`(checked against text)`, with `†` when one is `(unverified)`; explain the
marks once, under the summary.

```
# DDD / CQRS audit — <scope>

## Summary

| Family | Verdict    | ✅ | ⚖️ | 🔁 | ⚠️ | ❌ |
|--------|------------|----|----|----|----|----|
| AGG    | Sound      | 4  | 1  | 0  | 0  | 0  |
| CQRS   | Watch      | 2  | 2  | 1  | 0  | 0  |

Verdict: Sound / Watch / Rework.

## Strengths
The 3 to 6 strongest ✅, each with what makes it a good example.
Do not list every ✅: the counts are in the summary.

## Deliberate trade-offs (⚖️)
| Principle | Dxx | Where | Accepted cost | Trigger |

## Trade-offs to reopen (🔁)
## Undocumented deviations (⚠️)
## Anti-patterns (❌)
For each: explanation, effect, concrete alternative (snippet or precise approach).

## Unsourced opinions (💬)

## Mechanisable rules
Principles checked in this audit whose detection is binary (dependency
direction, return types, forbidden imports): candidates for deptrac or a
PHPStan rule, so that the next audit only spends judgement where it is needed.
```

Empty sections are kept with "Nothing to report", so the reader knows they were
checked.
