<script setup lang="ts">
import {
    AlignCenter,
    AlignLeft,
    AlignRight,
    Bold,
    Italic,
    Link2,
    Link2Off,
    List,
    ListOrdered,
    Minus,
    Quote,
    Redo2,
    Underline,
    Undo2,
} from '@lucide/vue';
import type { Editor } from '@tiptap/vue-3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    editor: Editor;
}>();

const { t } = useI18n();

type BlockType = 'paragraph' | 'h2' | 'h3' | 'h4';

const blockType = computed<BlockType>(() => {
    for (const level of [2, 3, 4] as const) {
        if (props.editor.isActive('heading', { level })) {
            return `h${level}`;
        }
    }

    return 'paragraph';
});

function setBlockType(event: Event): void {
    const value = (event.target as HTMLSelectElement).value as BlockType;
    const chain = props.editor.chain().focus();

    if (value === 'paragraph') {
        chain.setParagraph().run();

        return;
    }

    chain.setHeading({ level: Number(value.slice(1)) as 2 | 3 | 4 }).run();
}

function editLink(): void {
    const current = props.editor.getAttributes('link').href as
        string | undefined;
    const url = window.prompt(
        t('news_admin.toolbar.link_prompt'),
        current ?? 'https://',
    );

    if (url === null) {
        return;
    }

    if (url.trim() === '' || url.trim() === 'https://') {
        props.editor.chain().focus().extendMarkRange('link').unsetLink().run();

        return;
    }

    props.editor
        .chain()
        .focus()
        .extendMarkRange('link')
        .setLink({ href: url.trim() })
        .run();
}

const buttons = computed(() => [
    {
        key: 'bold',
        icon: Bold,
        label: t('news_admin.toolbar.bold'),
        active: props.editor.isActive('bold'),
        run: () => props.editor.chain().focus().toggleBold().run(),
    },
    {
        key: 'italic',
        icon: Italic,
        label: t('news_admin.toolbar.italic'),
        active: props.editor.isActive('italic'),
        run: () => props.editor.chain().focus().toggleItalic().run(),
    },
    {
        key: 'underline',
        icon: Underline,
        label: t('news_admin.toolbar.underline'),
        active: props.editor.isActive('underline'),
        run: () => props.editor.chain().focus().toggleUnderline().run(),
    },
    {
        key: 'bullet',
        icon: List,
        label: t('news_admin.toolbar.bullet_list'),
        active: props.editor.isActive('bulletList'),
        run: () => props.editor.chain().focus().toggleBulletList().run(),
    },
    {
        key: 'ordered',
        icon: ListOrdered,
        label: t('news_admin.toolbar.ordered_list'),
        active: props.editor.isActive('orderedList'),
        run: () => props.editor.chain().focus().toggleOrderedList().run(),
    },
    {
        key: 'quote',
        icon: Quote,
        label: t('news_admin.toolbar.blockquote'),
        active: props.editor.isActive('blockquote'),
        run: () => props.editor.chain().focus().toggleBlockquote().run(),
    },
    {
        key: 'link',
        icon: Link2,
        label: t('news_admin.toolbar.link'),
        active: props.editor.isActive('link'),
        run: editLink,
    },
    {
        key: 'unlink',
        icon: Link2Off,
        label: t('news_admin.toolbar.unlink'),
        active: false,
        run: () =>
            props.editor
                .chain()
                .focus()
                .extendMarkRange('link')
                .unsetLink()
                .run(),
    },
    {
        key: 'left',
        icon: AlignLeft,
        label: t('news_admin.toolbar.align_left'),
        active: props.editor.isActive({ textAlign: 'left' }),
        run: () => props.editor.chain().focus().unsetTextAlign().run(),
    },
    {
        key: 'center',
        icon: AlignCenter,
        label: t('news_admin.toolbar.align_center'),
        active: props.editor.isActive({ textAlign: 'center' }),
        run: () => props.editor.chain().focus().setTextAlign('center').run(),
    },
    {
        key: 'right',
        icon: AlignRight,
        label: t('news_admin.toolbar.align_right'),
        active: props.editor.isActive({ textAlign: 'right' }),
        run: () => props.editor.chain().focus().setTextAlign('right').run(),
    },
    {
        key: 'hr',
        icon: Minus,
        label: t('news_admin.toolbar.horizontal_rule'),
        active: false,
        run: () => props.editor.chain().focus().setHorizontalRule().run(),
    },
    {
        key: 'undo',
        icon: Undo2,
        label: t('news_admin.toolbar.undo'),
        active: false,
        run: () => props.editor.chain().focus().undo().run(),
    },
    {
        key: 'redo',
        icon: Redo2,
        label: t('news_admin.toolbar.redo'),
        active: false,
        run: () => props.editor.chain().focus().redo().run(),
    },
]);
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-1 border-b bg-muted/60 p-1.5"
        role="toolbar"
        :aria-label="$t('news_admin.toolbar.label')"
    >
        <label class="sr-only" for="news-block-type">{{
            $t('news_admin.toolbar.format')
        }}</label>
        <select
            id="news-block-type"
            class="h-10 rounded-md border border-input bg-background px-2 text-base text-foreground shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
            :value="blockType"
            @change="setBlockType"
        >
            <option value="paragraph">
                {{ $t('news_admin.toolbar.paragraph') }}
            </option>
            <option value="h2">{{ $t('news_admin.toolbar.heading2') }}</option>
            <option value="h3">{{ $t('news_admin.toolbar.heading3') }}</option>
            <option value="h4">{{ $t('news_admin.toolbar.heading4') }}</option>
        </select>

        <button
            v-for="button in buttons"
            :key="button.key"
            type="button"
            class="flex size-10 items-center justify-center rounded-md text-foreground transition-colors outline-none hover:bg-background hover:shadow-xs focus-visible:ring-[3px] focus-visible:ring-ring/50"
            :class="
                button.active
                    ? 'bg-accent text-accent-foreground shadow-inner ring-1 ring-border'
                    : ''
            "
            :title="button.label"
            :aria-label="button.label"
            :aria-pressed="button.active"
            @mousedown.prevent
            @click="button.run"
        >
            <component :is="button.icon" class="size-5" />
        </button>
    </div>
</template>
