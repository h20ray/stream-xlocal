import { mount } from '@vue/test-utils';
import { defineComponent, h, nextTick } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const routerMock = vi.hoisted(() => ({
    callbacks: {} as Record<string, Array<() => void>>,
}));

vi.mock('@inertiajs/vue3', () => ({
    router: {
        on: (event: string, callback: () => void) => {
            (routerMock.callbacks[event] ??= []).push(callback);

            return () => {
                routerMock.callbacks[event] = routerMock.callbacks[
                    event
                ].filter((cb) => cb !== callback);
            };
        },
    },
}));

import SidebarProvider from '../SidebarProvider.vue';
import { useSidebar } from '../utils';

const MobileSidebarHarness = defineComponent({
    setup() {
        const { openMobile, setOpenMobile } = useSidebar();

        return () =>
            h('div', [
                h(
                    'span',
                    { 'data-test': 'state' },
                    openMobile.value ? 'open' : 'closed',
                ),
                h(
                    'button',
                    {
                        'data-test': 'open',
                        onClick: () => setOpenMobile(true),
                    },
                    'open',
                ),
            ]);
    },
});

describe('SidebarProvider', () => {
    beforeEach(() => {
        routerMock.callbacks = {};
    });

    it('closes the mobile sidebar after a successful navigation', async () => {
        const wrapper = mount(SidebarProvider, {
            slots: { default: MobileSidebarHarness },
        });

        await wrapper.get('[data-test="open"]').trigger('click');
        expect(wrapper.get('[data-test="state"]').text()).toBe('open');

        routerMock.callbacks.success?.forEach((callback) => callback());

        await nextTick();

        expect(wrapper.get('[data-test="state"]').text()).toBe('closed');
    });
});
