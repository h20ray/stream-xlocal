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

## PR Titles, Descriptions & Merge Messages

Every PR must carry a meaningful title and description so the history stays
trackable. The title is what the merge commit ends up named.

- **Give every PR a descriptive title** summarizing the change (conventional
  style, e.g. `fix(player): ...`, `feat(radio): ...`). Avoid generic titles.
- **Write a concise PR body** listing what changed and why (bullet list of
  user-visible behavior, key fixes, tests).
- **When merging a PR into `main`, never keep GitHub's auto-generated merge
  title `Merge pull request #N from h20ray/ongoing`** — that format is
  untrackable. Replace it with the PR's descriptive title before confirming
  the merge. In the GitHub UI: edit the merge title box. If merging via CLI,
  pass the title explicitly (`gh pr merge <n> --merge --subject "<title>"`).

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
