---
name: shadcn-vue-development
description: 'Use when working with shadcn-vue or Reka UI components, building UI primitives, forms, dialogs, or any shadcn-vue-based interface. Trigger on: shadcn, shadcn-vue, reka-ui, component, button, dialog, form, card, input, select, checkbox, drawer.'
license: MIT
metadata:
    author: project
---

# shadcn-vue Development

## Priority

When implementing UI, use this order:

1. Existing project component
2. Existing shadcn-vue component
3. Customized shadcn-vue component
4. New reusable project component
5. One-off custom markup

Search the existing component library before creating anything new. Do not introduce another UI library without approval.

## Rules

- shadcn-vue components wrap **Reka UI** primitives. They are project-owned and may be customized.
- Do not blindly overwrite a customized shadcn-vue component. Preserve accessibility, component composition, useful APIs, project design tokens, and responsive behavior.
- Single root element on every Vue component.

## Reka UI wrapper caveats

- `const props = defineProps<SomeRootProps & { class?: HTMLAttributes['class'] }>()`, `const emits = defineEmits<SomeRootEmits>()`, `const forwarded = useForwardPropsEmits(delegatedProps, emits)`.
- Preserve `boolean | 'indeterminate'` when implementing checkbox wrappers; narrow to a boolean only at a feature boundary that cannot be indeterminate.
- **Avoid Computed Setter Trap for Conditional Associations**: When a toggle checkbox conditionally expands a section for linking a relation or foreign key (such as `is_part_of_network`), NEVER derive the toggle checkbox state purely from a computed getter/setter checking `props.form.foreign_id`. If no relation records exist in the database yet, the setter cannot assign an ID, causing the getter to evaluate `false` on the next tick and immediately uncheck itself, locking the user out of the creation UI. Instead, use an independent reactive boolean `ref` synced on load and update handlers that allow opening the UI to create the first record.
- **Uncontrolled & Controlled Support with withDefaults**: In Vue 3, boolean props default to `false` at runtime when omitted. `Checkbox.vue` must use `withDefaults` with `checked: undefined, modelValue: undefined` so uncontrolled checkboxes (e.g. `<Checkbox id="remember" name="remember" />` inside native/Inertia `<Form>`) operate in uncontrolled mode and toggle state without requiring parent `v-model`.
- **Sibling Label / Checkbox Structure**: Always keep `<Checkbox id="xyz" />` and `<Label for="xyz">` as sibling elements in a flex container. Never wrap `<Checkbox>` inside `<Label for="...">`, which causes native event collision and double-toggle cancellation.
- Associate every form control with a `Label` using matching `for` and `id` values.
- Forward `disabled`, `required`, `aria-invalid`, and error-description relationships to the actual interactive element.
- Remember that Inertia forms containing file fields submit multipart data. Every affected Laravel boolean must be normalized before its `boolean` validation rule runs: use `prepareForValidation()` in a Form Request, or merge `$request->boolean('field_name')` before inline validation. Do not validate multipart `"true"`/`"false"` strings first or compensate with fragile UI conversions.

## Design system

Use the project's Tailwind design tokens. Follow `CLAUDE.md` → Modularity and the design/layout consistency rules in the bootstrap. Related: [[tailwindcss-development]], [[architecture-development]].
