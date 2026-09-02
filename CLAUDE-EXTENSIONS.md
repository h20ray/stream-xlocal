# Agent Extensions in This Project

How the agent framework is configured in `stream-xlocal`. Provider-neutral — same concepts surface across Claude Code, Codex, and Antigravity under different names. Temporary file; delete when done.

> **Multi-provider note.** You may run this repo through Claude Code, OpenAI Codex, or Google Antigravity. Each reads a different bootstrap file and names these concepts differently. Below, each concept is described generically, then mapped to the provider that surfaces it.

---

## 0. The bootstrap instruction file

The file that every agent reads on startup — repo rules, conventions, gates.

| Provider             | File        |
| -------------------- | ----------- |
| Claude Code          | `CLAUDE.md` |
| Codex (OpenAI)       | `AGENTS.md` |
| Antigravity (Google) | `AGENTS.md` |

This project has **`CLAUDE.md`** (Claude) at the repo root. It holds: package versions (Laravel 13, Inertia v3, Vue 3, Tailwind v4…), code-style rules, the test/CI gate table, the branch strategy, and the i18n rule. If you run under Codex/Antigravity you may want an `AGENTS.md` mirror (or a `@codex` / `@antigravity` variant) — consider adding one so the rules apply regardless of provider.

---

## 1. Skills — reusable domain instruction packs

Packaged instruction sets auto-loaded when a task matches a trigger. Each is a markdown file with `name` + `description` frontmatter; the agent reads the content and it overrides default behavior for that domain. The description's trigger keywords tell the agent when to load it.

| Concept | Claude Code                      | Codex                       | Antigravity               |
| ------- | -------------------------------- | --------------------------- | ------------------------- |
| Skill   | `.claude/skills/<name>/SKILL.md` | `skills/` or custom prompts | similar (prompts / rules) |

In this repo, skills are **checked into git** under `.claude/skills/`. Some are project-authored, most are Laravel-authored. "ACTIVATE" in the description = the trigger phrase for Claude.

| Skill                     | Auth    | Purpose / Trigger                                                                                                                                   |
| ------------------------- | ------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ci-gates`                | project | Run every check from `.github/workflows/tests.yml` + `lint.yml` before merge. Triggers: "merge", "do PR", "CI", wrap-up.                            |
| `git-workflow`            | project | Two-branch workflow (`ongoing` → `main`), commit/PR conventions, no AI attribution. Triggers: "commit", "push", "PR", "merge", "rebase", "wrap up". |
| `i18n`                    | project | Enforce no-hardcoded-strings rule + namespaced `resources/js/locales/{en,id}/`. Triggers: any UI text, "translation", "locale", "Indonesian".       |
| `fortify-development`     | laravel | Auth work in Laravel: login, register, password reset, 2FA/TOTP, passkeys, profile updates. Mentions of Fortify / auth.                             |
| `inertia-vue-development` | laravel | Inertia.js v3 + Vue 3 client-side: `<Link>`, `useForm`, `useHttp`, deferred props, prefetching, optimistic updates.                                 |
| `laravel-best-practices`  | laravel | Backend PHP: controllers, models, migrations, form requests, policies, jobs, Eloquent queries, N+1, security.                                       |
| `tailwindcss-development` | laravel | Tailwind utility classes in Vue/Blade: responsive grids, dashboards, dark mode, formatting.                                                         |
| `wayfinder-development`   | laravel | Typed functions for Laravel routes/controllers. Frontend calling backend — `@/actions/`, `@/routes/`, `wayfinder:generate`.                         |

**How the agent loads a skill (two ways):**

1. User invokes it by name (`/<name>`).
2. Agent auto-activates when the description's trigger matches the task. Laravel doc lookups go through `search-docs` (see §5), which targets the installed package versions.

---

## 2. Custom slash commands — `./.claude/commands/*.md`

Named actions invoked with `/<name>`, gated around pre-PR hygiene. The `/pr`, `/pre-pr`, `/commit` triple is the project's release ritual.

| Command   | Action                                                                                                                                |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| `/pre-pr` | **Report only.** Bugs, leaks, races, i18n gaps, CI risks on uncommitted changes. Per-finding: file, line, severity, fix. Never edits. |
| `/pr`     | **Full pass.** Review, fix all valid issues, run complete CI-equivalent validation, re-review diff, propose PR title/body.            |
| `/commit` | **Merge.** Review open PRs, report findings, then (only if resolved + CI passes) merge verified PRs into `main`.                      |

_(Claude Code-specific. Codex/Antigravity expose prompts differently — the project `CLAUDE.md` spells out the same release ritual in prose.)_

---

## 3. Memory — cross-session facts

Persistent, per-project memory that survives between sessions. **Stored outside the repo** (in the user's home config, not git).

| Provider    | Location                                    |
| ----------- | ------------------------------------------- |
| Claude Code | `~/.claude/projects/<project-path>/memory/` |
| Codex       | `~/.codex/` rollouts / AGENTS.md            |
| Antigravity | project context / memory                    |

In this project, Claude memory lives under `C:/Users/Andoru/.claude/projects/c--GitHub-stream-xlocal/memory/`.

- One file = one fact, with frontmatter `name`, `description`, `metadata.type`.
- Index file `MEMORY.md` — loaded every session, one line per memory.
- `metadata.type` meanings:
    - `user` — who the user is (role, expertise, preferences).
    - `feedback` — guidance/corrections on how the agent should work (plus **Why** / **How to apply**).
    - `project` — ongoing work, goals, constraints not derivable from code or git.
    - `reference` — pointers to external resources (URLs, dashboards, tickets).
- **Currently empty** in this project — nothing persisted yet.

**Rule:** never store what the repo already records (code, git history, CLAUDE.md). Update an existing memory over duplicating. A `[[name]]` link to a not-yet-existing memory is fine.

---

## 4. Subagents — parallel / delegated work

When a task is large enough, the agent spawns subagents in separate contexts and receives their final reports (not their tool output). No project-defined subagents exist — `.claude/agents/` is empty — so the built-in types are used.

Built-in subagent types (Claude Code): `claude` (catch-all), `Explore` (read-only fan-out search), `general-purpose`, `Plan` (architecture, read-only), `claude-code-guide` (agent-framework questions), `statusline-setup`.

**Workflow / multi-agent orchestration** (deterministic scripts fanning out many agents) is available but only on explicit opt-in (e.g. "ultracode", "use a workflow"). Codex supports parallel `codex exec`; Antigravity has its own multi-agent mode — same idea, different invocations.

---

## 5. Provider/tooling wiring

- **MCP server `laravel-boost`** — database schema/query access, error + browser logs, version-specific Laravel docs (`search-docs`). Prefer these tools over raw shell/SQL. Enabled in `.claude/settings.local.json`. (Codex + Antigravity both support MCP too.)
- **`settings.json`** (user) — env overrides (proxy model `oc-go/deepseek-v4-flash-vision-exp`, API base `ai.xlocal.id`), `bypassPermissions` mode, and a `PreToolUse` hook running `rtk hook claude`.
- **RTK (Rust Token Killer)** — per user instructions: prefix shell commands with `rtk` to compress output ~60–90% before it hits context. A hook rewrites commands transparently (`git status` → `rtk git status`). `rtk proxy <cmd>` runs raw. This is a Claude-Code hook — provider-specific to this setup.

### Where each piece lives

| Piece           | Location                                                  | In git?        |
| --------------- | --------------------------------------------------------- | -------------- |
| Bootstrap rules | `CLAUDE.md` (repo root)                                   | yes            |
| Skills          | `./.claude/skills/`                                       | yes            |
| Slash commands  | `./.claude/commands/`                                     | yes            |
| Project agents  | `./.claude/agents/`                                       | empty          |
| MCP config      | `./.claude/settings.local.json`                           | yes            |
| Memory          | `~/.claude/projects/c--GitHub-stream-xlocal/memory/`      | no (user home) |
| User settings   | `~/.claude/settings.json` + `RTK.md` + global `CLAUDE.md` | no             |

---

_Flow:_

```
Bootstrap instructions (CLAUDE.md / AGENTS.md)
   │
   ▼  task matches a trigger
Domain skill auto-loads (i18n, git-workflow, ci-gates, ...)
   │
   ▼
Write code following the rules
   │
   ▼
Pre-PR ritual: /pre-pr → /pr → /commit
   │
   ▼
laravel-boost MCP for DB, logs, Laravel docs
   │
   ▼
Subagents (parallel/delegated) for big tasks — no project agents defined
   │
   ▼
RTK hook compresses Bash command output (Claude Code)
   │
   ▼
Per-project memory (empty now) for cross-session facts
```

_Temporary — remove when done reading._
