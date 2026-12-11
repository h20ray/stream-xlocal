import { mergeAttributes, Node } from '@tiptap/core';

declare module '@tiptap/core' {
    interface Commands<ReturnType> {
        newsEmbed: {
            setEmbed: (attrs: {
                src: string;
                width?: number;
                height?: number;
            }) => ReturnType;
        };
    }
}

/**
 * Block iframe for YouTube / Instagram / X embeds. Rendered as a bare
 * <iframe> because the server sanitizer keeps only allow-listed iframe
 * attributes and hosts.
 */
export const Embed = Node.create({
    name: 'newsEmbed',
    group: 'block',
    atom: true,
    draggable: true,

    addAttributes() {
        return {
            src: { default: null },
            width: { default: 560 },
            height: { default: 315 },
        };
    },

    parseHTML() {
        return [{ tag: 'iframe[src]' }];
    },

    renderHTML({ HTMLAttributes }) {
        return [
            'iframe',
            mergeAttributes(HTMLAttributes, {
                allowfullscreen: 'true',
                allow: 'encrypted-media; picture-in-picture',
            }),
        ];
    },

    addCommands() {
        return {
            setEmbed:
                (attrs) =>
                ({ commands }) =>
                    commands.insertContent({ type: this.name, attrs }),
        };
    },
});
