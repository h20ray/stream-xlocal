---
name: ui-design-system
description: 'Use when designing or building user-facing UI, screens, layouts, or visual patterns. Trigger on: UI, design, layout, screen, page, dashboard, responsive, theme, dark mode, design token, spacing, component (visual).'
license: MIT
metadata:
    author: project
---

# UI Design System

## Design every state

Every new user-facing feature should consider: desktop, mobile, loading, empty, error, validation, disabled, permission/authorization states where applicable, keyboard interaction, accessibility, responsive behavior. Do not design only the happy path.

Reuse existing visual patterns. Do not invent a new design language for individual screens.

## Foundation

- **shadcn-vue** is the primary UI component system. Use the priority: existing project component → shadcn-vue → customized shadcn-vue → new reusable → one-off. See [[shadcn-vue-development]].
- **Tailwind v4** for layout, composition, styling. Use project design tokens / utilities over arbitrary values. See [[tailwindcss-development]].
- No competing styling systems.

## Layout consistency (project)

- Admin/settings dashboards: never `max-w-5xl mx-auto` centering. Use `class="space-y-6 p-6"` to align with `/admin/radio/settings` and `/admin/radio/plugins`.
- Group form items in responsive Cards (`Card`, `CardHeader`, `CardTitle`, `CardContent`), not loose divs.
- Put Save/Submit + Restore actions in the top-right header area, next to the title — not floating or bottom-docked.
- When rendering raw HSL color variables dynamically, wrap coordinates in `hsl(...)` live (backend generation + frontend watchers) so Tailwind v4 doesn't discard them as invalid.

## Accessibility

Preserve accessibility, keyboard operation, and responsive behavior. Server remains authoritative for data; UI mirrors server state for UX only.
