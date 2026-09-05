---
kind: frontend_style
name: Tailwind v4 + shadcn/ui Theme System with CSS Variables
category: frontend_style
scope:
    - '**'
source_files:
    - resources/css/app.css
    - components.json
    - resources/js/composables/useAppearance.ts
    - resources/js/composables/useTheme.ts
    - resources/js/lib/themes-data.ts
    - resources/js/lib/colorPalette.ts
    - package.json
---

The frontend styling system is built on Tailwind CSS v4 (CSS-first configuration) layered over a shadcn/ui component library, driven entirely by CSS custom properties for theming.

Core stack and approach:
- Tailwind CSS v4 via @tailwindcss/vite — configuration lives in resources/css/app.css using the @theme inline directive instead of a separate tailwind.config.js.
- shadcn/ui (style: new-york-v4) configured through components.json, providing a full set of accessible primitives under resources/js/components/ui/ (alert, avatar, badge, breadcrumb, button, card, dialog, dropdown-menu, input, select, sheet, sidebar, tooltip, etc.).
- Reka UI primitives (reka-ui) provide headless Vue components; shadcn/ui wraps them with Tailwind classes.
- Lucide icons (@lucide/vue) are the icon system.
- Class merging via class-variance-authority + clsx + tailwind-merge for composable variant-driven components.

Design tokens and theme architecture:
- All visual tokens are CSS variables defined in resources/css/app.css inside :root and .dark blocks: --background, --foreground, --card, --primary, --muted, --border, --ring, chart colors, and a full sidebar token set.
- The @theme inline block maps these CSS vars to Tailwind semantic names (--color-*, --radius-*, --font-sans).
- Runtime theme switching is handled by two composables:
  - useAppearance.ts toggles the dark class on <html> (with View Transition API support), persists preference in localStorage and a cookie for SSR, and respects prefers-color-scheme.
  - useTheme.ts swaps base color palette and accent color by injecting a <style id="dynamic-theme-vars"> that redefines all CSS variables at runtime. It merges baseColorsData (neutral/zinc/slate/stone/gray/xlocal) with accentColorsData (xlocal/red/rose/orange/green/blue/yellow/violet) from themes-data.ts, plus a configurable border radius.
- A canvas-based artwork palette extractor (lib/colorPalette.ts) computes dominant HSL buckets (vibrant/darkVibrant/lightVibrant/muted/darkMuted/lightMuted) from album art and provides WCAG contrast helpers (ensureContrast, wcagForeground) so player UI adapts to cover art colors.

Styling conventions:
- Utility-first via Tailwind classes only — no per-component scoped CSS beyond global overrides in app.css (scrollbar styling, play/pause icon fill, player slide transitions).
- Dark mode is achieved exclusively through the dark: variant selector combined with the dark class on the document root.
- Global base styles apply border-border outline-ring/50 to every element and bg-background text-foreground to body.
- Custom scrollbar styling uses scrollbar-gutter: stable plus webkit/Firefox fallbacks, themed against --input / --muted-foreground.
- Animations come from tw-animate-css; custom transitions are declared as plain CSS keyframes/classes (e.g., .player-slide-enter-active).

Build and tooling:
- Vite builds both client and SSR bundles (build, build:ssr).
- Prettier with prettier-plugin-tailwindcss enforces utility ordering; ESLint rules include Tailwind config scanning.
- TypeScript strictness via vue-tsc --noEmit.

Rules developers should follow:
- Do not create a tailwind.config.js — configure everything through @theme directives in resources/css/app.css.
- Use shadcn/ui primitives from @/components/ui/* rather than writing raw inputs; compose variants with cva + twMerge.
- Reference design tokens via Tailwind semantic utilities (bg-background, text-primary, border-border, rounded-lg) — never hardcode hex values.
- For dark-mode-aware components, use the dark: variant and rely on the dark class managed by useAppearance.
- To add a new theme or accent color, extend themes-data.ts and update the useTheme composable's type union; do not mutate :root directly outside this composable.
- When deriving colors from artwork, go through extractPalette / ensureContrast in lib/colorPalette.ts to maintain WCAG contrast.