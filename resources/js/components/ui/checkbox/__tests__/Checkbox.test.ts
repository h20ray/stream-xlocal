import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { nextTick, ref } from 'vue';
import Checkbox from '../Checkbox.vue';

describe('Checkbox Component', () => {
    it('renders and toggles in uncontrolled mode', async () => {
        const wrapper = mount(Checkbox, {
            props: {
                id: 'remember',
                name: 'remember',
            },
        });

        const button = wrapper.find('button[role="checkbox"]');
        expect(button.exists()).toBe(true);
        expect(button.attributes('data-state')).toBe('unchecked');

        await button.trigger('click');
        await nextTick();
        expect(button.attributes('data-state')).toBe('checked');

        await button.trigger('click');
        await nextTick();
        expect(button.attributes('data-state')).toBe('unchecked');
    });

    it('supports controlled v-model:checked binding', async () => {
        const TestComponent = {
            components: { Checkbox },
            setup() {
                const checked = ref(false);
                return { checked };
            },
            template: `
                <Checkbox
                    v-model:checked="checked"
                    :key="checked ? 'checked' : 'unchecked'"
                />
            `,
        };

        const wrapper = mount(TestComponent);
        expect(wrapper.find('button[role="checkbox"]').attributes('data-state')).toBe('unchecked');

        await wrapper.find('button[role="checkbox"]').trigger('click');
        await nextTick();
        expect(wrapper.vm.checked).toBe(true);
        expect(wrapper.find('button[role="checkbox"]').attributes('data-state')).toBe('checked');

        await wrapper.find('button[role="checkbox"]').trigger('click');
        await nextTick();
        expect(wrapper.vm.checked).toBe(false);
        expect(wrapper.find('button[role="checkbox"]').attributes('data-state')).toBe('unchecked');
    });

    it('supports controlled v-model (modelValue) binding', async () => {
        const TestComponent = {
            components: { Checkbox },
            setup() {
                const isSelected = ref(true);
                return { isSelected };
            },
            template: `
                <Checkbox v-model="isSelected" />
            `,
        };

        const wrapper = mount(TestComponent);
        const button = wrapper.find('button[role="checkbox"]');
        expect(button.attributes('data-state')).toBe('checked');

        await button.trigger('click');
        expect(button.attributes('data-state')).toBe('unchecked');
        expect(wrapper.vm.isSelected).toBe(false);
    });
});
