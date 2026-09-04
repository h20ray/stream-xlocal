---
name: git-workflow
description: "ACTIVATE when the user asks to commit, push, open a PR, merge, or rebase. Also activate when work is complete and the user signals readiness to wrap up. Trigger on: commit, push, PR, pull request, merge, rebase, 'do PR', 'open a PR', 'wrap up', 'ship it', 'that's done', or any phrase about moving work from ongoing to main. This skill governs the two-branch workflow and commit conventions."
license: MIT
metadata:
    author: project
---

# Git Workflow

## No Claude Attribution

- Never add `Co-Authored-By: Claude` or similar AI attribution to commit messages.
- Never add "Generated with Claude Code" or similar watermarks to PR descriptions.
- Commits and PRs are authored by the developer — attribution lines pollute the git log.

## Branch Strategy

This repo uses a two-branch model. **Do not create feature branches for new work.**

| Branch    | Purpose                                                |
| --------- | ------------------------------------------------------ |
| `main`    | Production. Only merge PRs into it.                    |
| `ongoing` | All active work. Every PR originates from this branch. |

## Workflow

### 1. Commit work on `ongoing`

All changes are committed directly to `ongoing`. No feature branches.

### 2. Push and open a PR

```bash
git push origin ongoing && gh pr create --base main --head ongoing --title "..." --body "..."
```

### 3. Do NOT merge

"Open a PR" / "do PR" means **create the pull request only**. Stay on `ongoing`. The user merges when ready. Never merge unless explicitly asked.

### 4. After the PR is merged (by the user)

Rebase `ongoing` onto the updated `main`:

```bash
git checkout ongoing && git fetch origin main && git rebase origin/main && git push origin ongoing --force-with-lease
```

### 5. Continue

Keep working on `ongoing` for the next PR.

## Rules

- **Never** create additional feature branches.
- **Never** open a PR from any branch other than `ongoing`.
- **Never** merge a PR unless explicitly asked.
- Always confirm the current branch is `ongoing` before committing.

## Encoding & Terminal Safety (Windows / PowerShell)

- **Pure ASCII / Conventional Commits**: Keep commit messages, titles, and PR descriptions in pure ASCII. Avoid inserting unescaped emojis (e.g., 🔍, 🛡️, 🚀), typographic quotes (`“`, `”`), or dashes (`—`) directly in shell inline arguments (`git commit -m "..."`, `gh pr create --body "..."`), which Windows PowerShell can mangle into `??` or mojibake.
- **No Unix Pipes in Windows Shell**: Never pipe Git output to Unix utilities (`head`, `tail`, `grep`). Use Git's native arguments (e.g., `git log -n 5`, `git diff -U3`) or PowerShell cmdlets (e.g., `Select-Object -First 10`).
- **Clean Tree Before Rebase**: Always check `git status --short` and ensure unstaged changes are stashed or committed before running `git pull --rebase` to prevent rebase collision errors.
- **Git Config Prerequisites**: Ensure `core.quotepath false` (readable UTF-8 paths), `core.autocrlf input` (no CRLF conversion conflicts with repo `.gitattributes`), and UTF-8 encoding (`i18n.commitEncoding utf-8`).

