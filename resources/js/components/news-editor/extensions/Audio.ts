import { Node } from '@tiptap/core';

/**
 * Keeps <audio> players (imported WordPress audio blocks) intact when an
 * old post is opened and saved again. Not offered in the toolbar.
 */
export const Audio = Node.create({
    name: 'newsAudio',
    group: 'block',
    atom: true,

    addAttributes() {
        return {
            src: { default: null },
        };
    },

    parseHTML() {
        return [
            {
                tag: 'audio',
                getAttrs: (element) => {
                    const node = element as HTMLElement;
                    const src =
                        node.getAttribute('src') ??
                        node.querySelector('source[src]')?.getAttribute('src');

                    return src ? { src } : false;
                },
            },
        ];
    },

    renderHTML({ HTMLAttributes }) {
        return ['audio', { src: HTMLAttributes.src, controls: '' }];
    },
});
