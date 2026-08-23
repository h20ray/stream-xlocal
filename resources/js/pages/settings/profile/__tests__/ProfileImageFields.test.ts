import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@/components/ImageCropper.vue', () => ({
    default: {
        name: 'ImageCropper',
        props: ['open', 'src'],
        emits: ['update:open', 'crop'],
        template:
            '<div data-test="cropper" :data-open="open ? \'1\' : \'0\'"><slot /></div>',
    },
}));

vi.mock('@/components/ui/button', () => ({
    Button: { name: 'Button', template: '<button><slot /></button>' },
}));

vi.mock('@/components/ui/label', () => ({
    Label: { name: 'Label', template: '<label><slot /></label>' },
}));

import { i18n } from '@/lib/i18n';
import ProfileImageFields from '../ProfileImageFields.vue';

class FileReaderStub {
    result: string | null = null;
    onload: (() => void) | null = null;

    readAsDataURL(): void {
        this.result = 'data:image/png;base64,ZmFrZQ==';
        this.onload?.();
    }
}

function makeFile(type: string, size: number): File {
    return new File([new ArrayBuffer(size)], 'photo.png', { type });
}

describe('ProfileImageFields', () => {
    beforeEach(() => {
        vi.stubGlobal('FileReader', FileReaderStub);
    });

    function mountFields(props: Record<string, unknown> = {}) {
        return mount(ProfileImageFields, {
            props: {
                avatarUrl: null,
                bannerUrl: null,
                avatarError: '',
                bannerError: '',
                ...props,
            },
            global: { plugins: [i18n] },
        });
    }

    it('renders avatar and banner sections', () => {
        const wrapper = mountFields();

        expect(wrapper.text()).toContain('Profile Photo');
        expect(wrapper.text()).toContain('Cover Banner');
    });

    it('emits an error when the avatar file type is not allowed', async () => {
        const wrapper = mountFields();

        const input = wrapper.find('input[accept*="image/png"]');
        Object.defineProperty(input.element, 'files', {
            value: [makeFile('text/plain', 100)],
        });
        await input.trigger('change');

        const error = wrapper.emitted('error');
        expect(error).toHaveLength(1);
        expect(error?.[0]?.[0]).toEqual({
            kind: 'avatar',
            message: 'Only PNG, JPG, GIF, and WebP images are allowed.',
        });
    });

    it('emits an error when the banner file exceeds the size limit', async () => {
        const wrapper = mountFields();

        const inputs = wrapper.findAll('input[accept*="image/png"]');
        const input = inputs[1];
        Object.defineProperty(input.element, 'files', {
            value: [makeFile('image/jpeg', 5 * 1024 * 1024)],
        });
        await input.trigger('change');

        const error = wrapper.emitted('error');
        expect(error).toHaveLength(1);
        expect(error?.[0]?.[0]).toEqual({
            kind: 'banner',
            message: 'The image file is too large.',
        });
    });

    it('opens the cropper when a valid avatar is picked', async () => {
        const wrapper = mountFields();

        const input = wrapper.find('input[accept*="image/png"]');
        Object.defineProperty(input.element, 'files', {
            value: [makeFile('image/png', 1024)],
        });
        await input.trigger('change');

        const cropper = wrapper.find('[data-test="cropper"]');
        expect(cropper.exists()).toBe(true);
        expect(cropper.attributes('data-open')).toBe('1');
    });

    it('applies an avatar crop and clears the remove flag', async () => {
        const wrapper = mountFields({
            avatar: null,
            removeAvatar: true,
        });

        const cropper = wrapper.findComponent({ name: 'ImageCropper' });
        cropper.vm.$emit('crop', {
            file: makeFile('image/webp', 1024),
            dataUrl: 'data:image/webp;base64,Y3JvcA==',
        });

        const avatarUpdates = wrapper.emitted('update:avatar');
        const removeUpdates = wrapper.emitted('update:removeAvatar');

        expect(avatarUpdates?.[0]?.[0]).toBeInstanceOf(File);
        expect(removeUpdates?.[0]?.[0]).toBe(false);
    });

    it('removes an existing avatar and marks it for deletion', async () => {
        const wrapper = mountFields({
            avatar: makeFile('image/png', 1024),
            avatarUrl: '/storage/avatars/andoru.png',
        });

        const removeButton = wrapper
            .findAll('button')
            .find((button) => button.text().includes('Remove'));
        expect(removeButton).toBeDefined();

        await removeButton!.trigger('click');

        const avatarUpdates = wrapper.emitted('update:avatar');
        const removeUpdates = wrapper.emitted('update:removeAvatar');

        expect(avatarUpdates?.[0]?.[0]).toBeNull();
        expect(removeUpdates?.[0]?.[0]).toBe(true);
    });

    it('shows server-side validation errors', () => {
        const wrapper = mountFields({
            avatarError: 'Avatar rejected',
        });

        expect(wrapper.text()).toContain('Avatar rejected');
    });
});
