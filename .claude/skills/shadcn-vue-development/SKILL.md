---
name: shadcn-vue-development
description: >
Use when working with shadcn-vue or Reka UI components, building UI primitives,
forms, dialogs, or any shadcn-vue-based interface. Trigger on: shadcn, shadcn-vue,
reka-ui, component, button, dialog, form, card, input, select, checkbox, drawer.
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
- Checkbox bindings: use `v-model:checked="form.some_bool"` (or `:checked="form.some_bool"`).
- Always append a reactive `:key` prop for checkbox state loaded from Inertia props/async (`:key="form.supports_listeners ? 'enabled' : 'disabled'"`) so re-mount applies the value.
- Multipart forms stringify booleans — FormRequest `prepareForValidation()` must use `$this->boolean('field_name')`.

## Design system

Use the project's Tailwind design tokens. Follow `CLAUDE.md` → Modularity and the design/layout consistency rules in the bootstrap. Related: [[tailwindcss-development]], [[architecture-development]].
