import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';

vi.mock('@/components/ui/select', () => ({
    Select: {
        name: 'Select',
        props: { modelValue: { type: String, default: '' } },
        emits: ['update:modelValue'],
        template:
            '<select data-test="frequency-type-select" :value="modelValue" @change="$emit(\'update:modelValue\', $event.target.value)"><slot /></select>',
    },
    SelectTrigger: { name: 'SelectTrigger', template: '<div><slot /></div>' },
    SelectValue: { name: 'SelectValue', template: '<span><slot /></span>' },
    SelectContent: { name: 'SelectContent', template: '<div><slot /></div>' },
    SelectItem: {
        name: 'SelectItem',
        props: ['value'],
        template: '<option :value="value"><slot /></option>',
    },
}));

import { i18n } from '@/lib/i18n';
import StationFrequencyField from '../StationFrequencyField.vue';

function mountField(form: {
    frequency?: string | null;
    errors?: Record<string, string>;
}) {
    return mount(StationFrequencyField, {
        props: { form },
        global: { plugins: [i18n] },
    });
}

describe('StationFrequencyField', () => {
    it('initializes FM frequency correctly and displays number input', () => {
        const form = reactive({ frequency: '102.4 FM' });
        const wrapper = mountField(form);

        const select = wrapper.find('[data-test="frequency-type-select"]');
        expect((select.element as HTMLSelectElement).value).toBe('FM');

        const input = wrapper.find<HTMLInputElement>('#frequency-value');
        expect(input.exists()).toBe(true);
        expect(input.element.value).toBe('102.4');
    });

    it('initializes AM frequency correctly', () => {
        const form = reactive({ frequency: '1062 AM' });
        const wrapper = mountField(form);

        const select = wrapper.find('[data-test="frequency-type-select"]');
        expect((select.element as HTMLSelectElement).value).toBe('AM');

        const input = wrapper.find<HTMLInputElement>('#frequency-value');
        expect(input.exists()).toBe(true);
        expect(input.element.value).toBe('1062');
    });

    it('initializes Streaming Online correctly and hides number input', () => {
        const form = reactive({ frequency: 'Streaming Online' });
        const wrapper = mountField(form);

        const select = wrapper.find('[data-test="frequency-type-select"]');
        expect((select.element as HTMLSelectElement).value).toBe(
            'Streaming Online',
        );

        const input = wrapper.find('#frequency-value');
        expect(input.exists()).toBe(false);
    });

    it('updates form.frequency when switching to Streaming Online', async () => {
        const form = reactive({ frequency: '102.4 FM' });
        const wrapper = mountField(form);

        const select = wrapper.find('[data-test="frequency-type-select"]');
        await select.setValue('Streaming Online');

        expect(form.frequency).toBe('Streaming Online');
        expect(wrapper.find('#frequency-value').exists()).toBe(false);
    });

    it('auto-converts comma to dot and formats form.frequency', async () => {
        const form = reactive({ frequency: '90.0 FM' });
        const wrapper = mountField(form);

        const input = wrapper.find<HTMLInputElement>('#frequency-value');
        await input.setValue('102,4');
        expect(input.element.value).toBe('102.4');
        expect(form.frequency).toBe('102.4 FM');

        await input.setValue('98,7');
        expect(input.element.value).toBe('98.7');
        expect(form.frequency).toBe('98.7 FM');
    });

    it('filters out non-numeric characters and converts comma to dot', async () => {
        const form = reactive({ frequency: '102.4 FM' });
        const wrapper = mountField(form);

        const input = wrapper.find<HTMLInputElement>('#frequency-value');
        await input.setValue('abc105,9xyz,5');
        expect(input.element.value).toBe('105.95');
        expect(form.frequency).toBe('105.95 FM');
    });

    it('parses imported frequency with comma or dot correctly', () => {
        const form = reactive({ frequency: '102,4 FM' });
        const wrapper = mountField(form);

        const select = wrapper.find('[data-test="frequency-type-select"]');
        expect((select.element as HTMLSelectElement).value).toBe('FM');

        const input = wrapper.find<HTMLInputElement>('#frequency-value');
        expect(input.exists()).toBe(true);
        expect(input.element.value).toBe('102.4');
    });

    it('defaults arbitrary text without frequency numbers to Streaming Online', () => {
        const form = reactive({ frequency: 'text whatever it is' });
        const wrapper = mountField(form);

        const select = wrapper.find('[data-test="frequency-type-select"]');
        expect((select.element as HTMLSelectElement).value).toBe(
            'Streaming Online',
        );

        const input = wrapper.find('#frequency-value');
        expect(input.exists()).toBe(false);
    });

    it('clears form.frequency when input is emptied on FM/AM', async () => {
        const form = reactive({ frequency: '102.4 FM' });
        const wrapper = mountField(form);

        const input = wrapper.find<HTMLInputElement>('#frequency-value');
        await input.setValue('');
        expect(form.frequency).toBe('');
    });
});
