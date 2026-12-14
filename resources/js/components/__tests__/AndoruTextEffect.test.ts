import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import AndoruTextEffect from '../AndoruTextEffect.vue';

describe('AndoruTextEffect', () => {
    it('renders curated effect and removes pause class when trigger is always', () => {
        const wrapper = mount(AndoruTextEffect, {
            props: {
                text: 'Radio Neon',
                effect: 'aurora',
                trigger: 'always',
            },
        });

        const stage = wrapper.find('.andoru-fx-stage');
        expect(stage.classes()).toContain('is-active');
        expect(stage.classes()).not.toContain('andoru-fx-paused');
        expect(wrapper.find('.fx-aurora').exists()).toBe(true);
    });

    it('resolves legacy effect IDs seamlessly to their curated fallback', () => {
        const wrapper = mount(AndoruTextEffect, {
            props: {
                text: 'Retro FM',
                effect: 'typewriter',
                trigger: 'always',
            },
        });

        expect(wrapper.find('.fx-scanner').exists()).toBe(true);
    });

    it('pauses animations when trigger is disabled or hover is inactive', () => {
        const disabledWrapper = mount(AndoruTextEffect, {
            props: {
                text: 'Radio Neon',
                effect: 'aurora',
                trigger: 'disabled',
            },
        });

        expect(disabledWrapper.find('.andoru-fx-stage').classes()).toContain(
            'andoru-fx-paused',
        );

        const hoverWrapper = mount(AndoruTextEffect, {
            props: {
                text: 'Radio Neon',
                effect: 'aurora',
                trigger: 'hover',
            },
        });

        expect(hoverWrapper.find('.andoru-fx-stage').classes()).toContain(
            'andoru-fx-paused',
        );
    });

    it('caps stagger index via --i-mod for letters effects on long titles', () => {
        const wrapper = mount(AndoruTextEffect, {
            props: {
                text: 'ABCDEFGHIJK',
                effect: 'wave',
                trigger: 'always',
            },
        });

        const spans = wrapper.findAll('.fx-wave > span');
        expect(spans).toHaveLength(11);
        expect(spans[9].attributes('style')).toContain('--i: 9');
        expect(spans[9].attributes('style')).toContain('--i-mod: 1');
    });
});
