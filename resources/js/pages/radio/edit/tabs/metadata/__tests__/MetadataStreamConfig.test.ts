import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { reactive } from 'vue';

vi.mock('@/components/AutoConfigureMetadataDialog.vue', () => ({
    default: { name: 'AutoConfigureMetadataDialog', template: '<div />' },
}));

vi.mock('@/components/ui/checkbox', () => ({
    Checkbox: {
        name: 'Checkbox',
        template: '<input type="checkbox" />',
    },
}));

vi.mock('@/components/ui/select', () => ({
    Select: {
        name: 'Select',
        props: { modelValue: { type: String, default: '' } },
        emits: ['update:modelValue'],
        template:
            '<select data-test="select" :value="modelValue" @change="$emit(\'update:modelValue\', $event.target.value)"><slot /></select>',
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
import MetadataStreamConfig from '../MetadataStreamConfig.vue';

function makeForm(settingsJson: Record<string, unknown> = {}) {
    return reactive({
        stream_url: 'https://example.test/stream.mp3',
        api_base_url: 'https://example.test',
        station_identifier: 'station1',
        provider: 'azuracast',
        supports_metadata: true,
        supports_history: true,
        supports_listeners: false,
        settings_json: {
            metadata_source: 'api_base_url',
            metadata_method: 'polling',
            custom_title: '',
            custom_artist: '',
            ...settingsJson,
        },
    });
}

function mountConfig(form: Record<string, unknown>) {
    return mount(MetadataStreamConfig, {
        props: { form },
        global: { plugins: [i18n] },
    });
}

describe('MetadataStreamConfig source & method selects', () => {
    it('offers the runtime-supported metadata source options', () => {
        const form = makeForm();
        const wrapper = mountConfig(form);
        const selects = wrapper.findAll('[data-test="select"]');

        expect(selects).toHaveLength(2);

        const sourceOptions = selects[0]
            .findAll('option')
            .map((option) => option.attributes('value'));

        expect(sourceOptions).toEqual([
            'auto',
            'api_base_url',
            'stream_url',
            'custom',
        ]);
        expect((selects[0].element as HTMLSelectElement).value).toBe(
            'api_base_url',
        );
        expect(selects[0].text()).toContain('API Base URL Only');
    });

    it('offers the realtime metadata method options', () => {
        const wrapper = mountConfig(makeForm());
        const methodSelect = wrapper.findAll('[data-test="select"]')[1];
        const methodOptions = methodSelect
            .findAll('option')
            .map((option) => option.attributes('value'));

        expect(methodOptions).toEqual(['auto', 'websocket', 'sse', 'polling']);
        expect((methodSelect.element as HTMLSelectElement).value).toBe(
            'polling',
        );
        expect(methodSelect.text()).toContain('AzuraCast SSE only');
    });

    it('updates the form when a metadata method is chosen', async () => {
        const form = makeForm();
        const wrapper = mountConfig(form);

        await wrapper.findAll('[data-test="select"]')[1].setValue('sse');

        expect(form.settings_json.metadata_method).toBe('sse');
    });

    it('shows custom branding fields only when the source is custom', async () => {
        const wrapper = mountConfig(makeForm());

        expect(wrapper.find('#custom-song-title').exists()).toBe(false);

        await wrapper.findAll('[data-test="select"]')[0].setValue('custom');

        expect(wrapper.find('#custom-song-title').exists()).toBe(true);
        expect(wrapper.find('#custom-artist-name').exists()).toBe(true);
    });
});
