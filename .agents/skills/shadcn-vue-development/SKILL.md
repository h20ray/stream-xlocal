---
name: shadcn-vue-development
description: "Build, modify, and review this project's shadcn-vue and Reka UI components. Activate when working under resources/js/components/ui, adding shadcn-vue components, composing dialogs, sheets, selects, checkboxes, dropdowns, tables, cards, forms, sidebars, tooltips, or popovers, changing components.json, or debugging primitive prop forwarding, v-model bindings, accessibility, variants, data-state styling, portals, and Tailwind classes around UI primitives."
---

# shadcn-vue Development

Use this skill for the repository's source-owned shadcn-vue component library and all feature UI composed from it.

## Coordinate Other Skills

Activate companion skills when applicable:

- `tailwindcss-development` for all styling and responsive layout changes.
- `inertia-vue-development` for pages, forms, navigation, and Inertia state.
- `i18n` whenever user-visible or accessibility text changes.
- `wayfinder-development` when a component or form calls a backend route.

## Project Configuration

This project is already initialized. Read `components.json` and the existing component before changing configuration.

Current conventions:

- shadcn-vue schema with the `new-york-v4` style.
- Neutral base color and CSS variables.
- Tailwind CSS v4 with styles in `resources/css/app.css`.
- UI components under `resources/js/components/ui`.
- Shared class merging through `cn()` in `resources/js/lib/utils.ts`.
- Lucide icons imported from `@lucide/vue` (never use deprecated `lucide-vue-next`).
- Reka UI primitives imported from `reka-ui`.
- Barrel exports in each component directory's `index.ts`.

Do not re-run shadcn initialization, replace the style, change the base color, or add dependencies without approval. Never install or import deprecated `lucide-vue-next`—always use `@lucide/vue`.

## Before Adding a Component

1. Search `resources/js/components/ui` for an existing primitive or composition.
2. Search feature components for a reusable wrapper that already provides the desired behavior.
3. Read sibling shadcn components and their `index.ts` exports.
4. If the component is genuinely missing, inspect current shadcn-vue documentation before using the CLI.
5. Add only the requested component; review generated changes because components are owned source code, not an immutable package.

Never run an unpinned `shadcn-vue@latest` command. If CLI generation is justified, first choose and review an explicit shadcn-vue version compatible with this repository, name the concrete component being added, and inspect the command's generated diff before keeping it. Do not use placeholder component names or the React `shadcn` CLI in this Vue application.

## Primitive Wrapper Pattern

When wrapping a Reka primitive:

- Type props and emits with the matching Reka types, such as `DialogContentProps` and `DialogContentEmits`.
- Add `class?: HTMLAttributes['class']` to wrapper props when accepting classes.
- Remove wrapper-only props before forwarding. Use the established `reactiveOmit`, computed delegation, or an equivalent pattern already used by sibling components.
- Forward primitive props and emits with `useForwardPropsEmits`.
- Preserve required slots and expose scoped slot props when the primitive provides them.
- Use `defineOptions({ inheritAttrs: false })` when attributes must be deliberately merged onto a nested primitive.
- Preserve `as` and `asChild` support on polymorphic primitives.
- Keep portals, overlays, focus management, escape handling, and dismissal behavior supplied by Reka UI instead of reimplementing them.
- Preserve `data-slot` attributes and Reka `data-state`, `data-disabled`, and `aria-*` styling hooks.
- Merge classes with `cn(defaultClasses, props.class)` so consumer classes can override defaults safely.

Do not copy React/Radix APIs verbatim. Verify the Vue and Reka prop, event, and slot names.

## Exports and Variants

- Export every public component from its local `index.ts` and import feature components from the directory barrel where that is the existing convention.
- Define reusable visual variants with `class-variance-authority` (`cva`) and export the corresponding `VariantProps` type.
- Prefer extending an existing variant over scattering repeated conditional class strings through feature pages.
- Do not silently change a base component's default variant, dimensions, focus ring, or disabled behavior; such changes affect the whole application.
- Keep icons decorative by default when adjacent text supplies the label. Give icon-only controls an accessible translated name.

## Forms and Reactive State

- Use native `v-model` for text-like wrappers that emit `update:modelValue`.
- For this project's `Checkbox`, bind with `v-model:checked` or `:checked` as appropriate.
- Always add a reactive checkbox `:key`, for example:

```vue
<Checkbox
    v-model:checked="form.is_enabled"
    :key="form.is_enabled ? 'enabled' : 'disabled'"
/>
```

- Preserve `boolean | 'indeterminate'` when implementing checkbox wrappers; narrow to a boolean only at a feature boundary that cannot be indeterminate.
- **Avoid Computed Setter Trap for Conditional Associations**: When a toggle checkbox conditionally expands a section for linking a relation or foreign key (such as `is_part_of_network`), NEVER derive the toggle checkbox state purely from a computed getter/setter checking `props.form.foreign_id`. If no relation records exist in the database yet, the setter cannot assign an ID, causing the getter to evaluate `false` on the next tick and immediately uncheck itself, locking the user out of the creation UI. Instead, use an independent reactive boolean `ref` synced on load and update handlers that allow opening the UI to create the first record.
- **Uncontrolled & Controlled Support with withDefaults**: In Vue 3, boolean props default to `false` at runtime when omitted. `Checkbox.vue` must use `withDefaults` with `checked: undefined, modelValue: undefined` so uncontrolled checkboxes (e.g. `<Checkbox id="remember" name="remember" />` inside native/Inertia `<Form>`) operate in uncontrolled mode and toggle state without requiring parent `v-model`.
- **Sibling Label / Checkbox Structure**: Always keep `<Checkbox id="xyz" />` and `<Label for="xyz">` as sibling elements in a flex container. Never wrap `<Checkbox>` inside `<Label for="...">`, which causes native event collision and double-toggle cancellation.
- Associate every form control with a `Label` using matching `for` and `id` values.
- Forward `disabled`, `required`, `aria-invalid`, and error-description relationships to the actual interactive element.
- Remember that Inertia forms containing file fields submit multipart data. Every affected Laravel boolean must be normalized before its `boolean` validation rule runs: use `prepareForValidation()` in a Form Request, or merge `$request->boolean('field_name')` before inline validation. Do not validate multipart `"true"`/`"false"` strings first or compensate with fragile UI conversions.

## Accessibility

- Preserve the semantics, keyboard navigation, focus trapping, roving focus, and ARIA behavior provided by Reka UI.
- Dialogs and sheets require a title and should include a description when context is not otherwise clear.
- Dropdown, select, popover, and tooltip triggers must remain keyboard reachable.
- Icon-only buttons require translated screen-reader text or an equivalent translated `aria-label`.
- User-visible and assistive strings must use the project's i18n system; do not hardcode labels such as `Close`, `Open`, `Save`, or `Cancel`.
- Do not remove visible focus styles. Use the existing `focus-visible` ring conventions.
- Maintain adequate disabled, destructive, foreground/background, and dark-mode contrast.

## Feature Composition and Layout

- Compose pages from existing `Card`, `CardHeader`, `CardTitle`, `CardContent`, form, and action components rather than reproducing their visual styles with raw elements.
- Administrative and settings pages use an outer `space-y-6 p-6` wrapper and remain left-aligned.
- Put primary Save/Submit and Restore actions in the top-right page header.
- Group related form fields into responsive Cards instead of long unstructured lists.
- Use `Dialog` for focused modal tasks and `Sheet` for side-panel workflows; do not choose a primitive only for visual appearance.
- Keep feature-specific business behavior out of `resources/js/components/ui`. Build composed components near the owning feature.
- Split large tab panels and forms into focused subcomponents before they become monolithic.

## Safe Base Component Changes

Files under `resources/js/components/ui` are shared application infrastructure. Before editing one:

1. Search all usages of the component and affected prop or event.
2. Decide whether the change belongs in the shared primitive or a feature-local wrapper.
3. Preserve backward-compatible props, emits, slots, defaults, and styling unless a coordinated migration is intentional.
4. Add or update a focused Vitest test for behavior that cannot be proven by static type checking.
5. Check keyboard and screen-reader behavior for interactive changes.

Do not overwrite locally customized components by blindly regenerating them with the CLI.

## Validation

Run the narrowest relevant checks after changes:

```bash
rtk npm run types:check
rtk npm run lint:check
rtk npm run test:frontend -- resources/js/components/ui/sidebar/__tests__/SidebarProvider.test.ts
```

For component behavior, replace the example above with the concrete owning test path and run it through `rtk npm run test:frontend -- path/to/test.ts`. Follow existing examples under `resources/js/components/ui/**/__tests__`; add focused coverage for prop/event forwarding, keyboard behavior, reactive checkbox state, portals, and object-URL cleanup when those behaviors change.

If translations changed, also run:

```bash
rtk node resources/js/build/audit-translations.js
```

For broad base-component changes, inspect all usages and run the wider frontend test suite before finalizing.
