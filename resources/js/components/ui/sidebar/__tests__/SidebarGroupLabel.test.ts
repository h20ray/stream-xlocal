import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import SidebarGroupLabel from '../SidebarGroupLabel.vue';

describe('SidebarGroupLabel', () => {
    it('renders label text as non-selectable with a default cursor', () => {
        const wrapper = mount(SidebarGroupLabel, {
            props: { class: 'extra' },
            slots: { default: 'Banner Manager' },
        });

        const classes = wrapper.element.classList;

        expect(classes.contains('select-none')).toBe(true);
        expect(classes.contains('cursor-default')).toBe(true);
        expect(
            classes.contains('group-data-[collapsible=icon]:pointer-events-none'),
        ).toBe(true);
    });
});
