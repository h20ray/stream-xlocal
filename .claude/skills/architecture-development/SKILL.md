---
name: architecture-development
description: 'Use when making architectural decisions, introducing abstractions, creating services or modules, deciding whether to extract code, discussing microservices, APIs, repositories, domain boundaries, shared logic, DRY, reuse, scalability, or refactoring structure.'
license: MIT
metadata:
    author: project
---

# Architecture Development

## Default

This application is a **modular monolith**.

The default architecture is:

```text
Laravel
├── HTTP / Inertia
├── Application logic
├── Domain logic
├── Eloquent / Database
├── Jobs / Queues
└── Scheduled tasks
```

Keep functionality inside the monolith unless a concrete requirement justifies a separate system.

---

## Monolith First

Do not introduce microservices or distributed infrastructure without a demonstrated need.

Do not create:

- separate backend services
- separate frontend applications
- unnecessary APIs
- message brokers
- additional databases
- event buses
- service-to-service communication

for hypothetical future requirements.

Start simple.

---

## Server First

Prefer Laravel and server-side behavior when appropriate.

Use Inertia to connect the Laravel application to Vue.

Do not create an API simply because APIs are common in modern architectures.

Create an API when there is an actual consumer or product requirement.

---

## DRY

Avoid duplicated business logic.

Before adding code, search for existing implementations.

Look for:

- shared components
- composables
- actions
- services
- policies
- model methods
- query scopes
- validation rules
- helpers
- translation keys
- design tokens

Reuse when appropriate.

---

## Abstraction Test

Before creating an abstraction, answer:

1. What problem does this abstraction solve?
2. Is the behavior reused?
3. Does the abstraction make the code easier to understand?
4. Does it represent a meaningful domain concept?
5. Will the abstraction reduce duplication rather than merely move it?

If these questions cannot be answered clearly, keep the implementation simpler.

---

## Three-Use Heuristic

Use this as a guideline:

```text
1 use
→ keep local

2 uses
→ evaluate whether duplication is meaningful

3+ uses
→ consider extraction

Clear domain concept
→ extract when it improves the design
```

Do not mechanically abstract every repeated line.

---

## Duplication vs Abstraction

A small amount of duplication can be preferable to a premature abstraction.

Avoid abstractions that require:

- complicated configuration
- generic type gymnastics
- many parameters
- indirection through multiple files
- knowledge of implementation details
- explanations longer than the code they replace

Prefer obvious code.

---

## Single Source of Truth

Every important business rule should have one authoritative implementation.

Do not duplicate the same rule across:

- controllers
- models
- services
- Vue components
- composables
- validation
- database logic

Frontend behavior can mirror server behavior for UX, but the server remains authoritative.

---

## Data

Avoid unnecessary duplicate representations of data.

Prefer:

- database relationships
- computed values
- query scopes
- derived frontend state

over storing duplicate state.

Every cache or duplicated state representation must have a clear invalidation strategy.

---

## Refactoring

Refactor when:

- duplication creates meaningful maintenance risk
- complexity obscures behavior
- an abstraction has become clearly justified
- a real domain boundary has emerged
- repeated changes indicate a missing abstraction

Do not refactor merely to make code look architecturally sophisticated.

Keep refactors focused.

---

## Scalability

Do not optimize for hypothetical scale.

First build a correct, simple solution.

Introduce more sophisticated architecture when supported by:

- actual requirements
- measured performance problems
- operational constraints
- team boundaries
- deployment requirements
- data volume
- reliability requirements

Scalability must solve a real problem.

---

## YAGNI

Do not build functionality for hypothetical future requirements.

Avoid:

- unused extension points
- unused interfaces
- speculative APIs
- generic frameworks
- unnecessary configuration
- future-proof abstractions

Build today's requirement well.

---

## Decision Rule

When choosing between two valid architectures:

> Prefer the simpler architecture that satisfies the current requirements while preserving a clean path for future change.

Complexity must be justified.
