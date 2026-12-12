<script setup lang="ts">
import Image from '@tiptap/extension-image';
import TextAlign from '@tiptap/extension-text-align';
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { computed, onBeforeUnmount, watch } from 'vue';
import { cleanPastedHtml } from './cleanPastedHtml';
import EditorToolbar from './EditorToolbar.vue';
import { embedFromUrl } from './embedUrl';
import { Audio } from './extensions/Audio';
import { Embed } from './extensions/Embed';

const props = defineProps<{
    modelValue: string;
    placeholder: string;
    editable?: boolean;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
    blur: [];
}>();

const editor = useEditor({
    content: props.modelValue,
    editable: props.editable !== false,
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            code: false,
            codeBlock: false,
            strike: false,
            link: {
                openOnClick: false,
                autolink: true,
                linkOnPaste: true,
                defaultProtocol: 'https',
            },
        }),
        TextAlign.configure({
            types: ['heading', 'paragraph'],
            alignments: ['left', 'center', 'right'],
        }),
        Image.configure({ inline: false, allowBase64: false }),
        Placeholder.configure({ placeholder: () => props.placeholder }),
        Embed,
        Audio,
    ],
    editorProps: {
        attributes: {
            class: 'news-prose min-h-[24rem] px-4 py-4 sm:px-6 focus:outline-none',
            spellcheck: 'true',
        },
        transformPastedHTML: cleanPastedHtml,
        handlePaste: (view, event) => {
            const text = event.clipboardData?.getData('text/plain') ?? '';
            const embed = embedFromUrl(text);
            const { $from } = view.state.selection;

            // A link pasted alone on an empty line becomes an embed (like WordPress).
            if (!embed || $from.parent.textContent.trim() !== '') {
                return false;
            }

            editor.value
                ?.chain()
                .focus()
                .setEmbed({
                    src: embed.src,
                    width: embed.width,
                    height: embed.height,
                })
                .run();

            return true;
        },
    },
    onUpdate: ({ editor: instance }) => {
        emit('update:modelValue', instance.isEmpty ? '' : instance.getHTML());
    },
    onBlur: () => emit('blur'),
});

watch(
    () => props.modelValue,
    (value) => {
        const instance = editor.value;

        if (!instance) {
            return;
        }

        const current = instance.isEmpty ? '' : instance.getHTML();

        if (value !== current) {
            instance.commands.setContent(value, { emitUpdate: false });
        }
    },
);

const wordCount = computed(() => {
    const text = editor.value?.getText() ?? '';
    const words = text.trim().split(/\s+/).filter(Boolean);

    return words.length;
});

function insertImage(src: string, alt: string | null): void {
    editor.value
        ?.chain()
        .focus()
        .setImage({ src, alt: alt ?? '' })
        .run();
}

onBeforeUnmount(() => editor.value?.destroy());

defineExpose({ insertImage });
</script>

<template>
    <div
        class="overflow-hidden rounded-md border border-input bg-card text-card-foreground shadow-xs"
    >
        <EditorToolbar v-if="editor && editable !== false" :editor="editor" />
        <EditorContent :editor="editor" />
        <div
            class="border-t bg-muted/50 px-4 py-2 text-sm text-muted-foreground"
        >
            {{ $t('news_admin.editor.word_count', { count: wordCount }) }}
        </div>
    </div>
</template>

<style scoped>
:deep(.news-prose) {
    font-size: 1.125rem;
    line-height: 1.75;
}

:deep(.news-prose > * + *) {
    margin-top: 0.9em;
}

:deep(.news-prose h2) {
    font-size: 1.6rem;
    font-weight: 700;
    line-height: 1.3;
}

:deep(.news-prose h3) {
    font-size: 1.35rem;
    font-weight: 700;
}

:deep(.news-prose h4) {
    font-size: 1.15rem;
    font-weight: 700;
}

:deep(.news-prose ul) {
    list-style: disc;
    padding-left: 1.5rem;
}

:deep(.news-prose ol) {
    list-style: decimal;
    padding-left: 1.5rem;
}

:deep(.news-prose blockquote) {
    border-left: 4px solid var(--border);
    padding-left: 1rem;
    color: var(--muted-foreground);
    font-style: italic;
}

:deep(.news-prose a) {
    color: var(--primary);
    text-decoration: underline;
}

:deep(.news-prose img) {
    max-width: 100%;
    height: auto;
    border-radius: 0.25rem;
}

:deep(.news-prose img.ProseMirror-selectednode),
:deep(.news-prose iframe.ProseMirror-selectednode) {
    outline: 3px solid var(--ring);
}

:deep(.news-prose iframe) {
    max-width: 100%;
    border: 0;
}

:deep(.news-prose hr) {
    border-top: 2px solid var(--border);
}

:deep(.news-prose p.is-editor-empty:first-child::before) {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    color: var(--muted-foreground);
    pointer-events: none;
}
</style>
