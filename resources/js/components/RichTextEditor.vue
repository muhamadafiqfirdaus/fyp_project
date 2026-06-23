<script setup lang="ts">
import {
    Bold,
    Heading2,
    Italic,
    List,
    ListOrdered,
    Pilcrow,
} from 'lucide-vue-next';
import { nextTick, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        id?: string;
        modelValue: string;
        placeholder?: string;
    }>(),
    {
        id: undefined,
        placeholder: 'Write details...',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const editor = ref<HTMLDivElement | null>(null);

const syncFromEditor = () => {
    emit('update:modelValue', editor.value?.innerHTML ?? '');
};

const setEditorHtml = (value: string) => {
    if (editor.value && editor.value.innerHTML !== value) {
        editor.value.innerHTML = value;
    }
};

const runCommand = (command: string, value?: string) => {
    editor.value?.focus();
    document.execCommand(command, false, value);
    syncFromEditor();
};

const handlePaste = (event: ClipboardEvent) => {
    event.preventDefault();

    const text = event.clipboardData?.getData('text/plain') ?? '';
    document.execCommand('insertText', false, text);
    syncFromEditor();
};

watch(
    () => props.modelValue,
    async (value) => {
        await nextTick();
        setEditorHtml(value);
    },
    { immediate: true },
);
</script>

<template>
    <div class="rounded-md border border-input bg-background">
        <div
            class="flex flex-wrap gap-1 border-b border-border bg-muted/40 p-1.5"
            aria-label="Description formatting toolbar"
        >
            <button
                type="button"
                class="rich-editor-button"
                title="Paragraph"
                @click="runCommand('formatBlock', 'p')"
            >
                <Pilcrow class="size-4" />
            </button>
            <button
                type="button"
                class="rich-editor-button"
                title="Heading"
                @click="runCommand('formatBlock', 'h2')"
            >
                <Heading2 class="size-4" />
            </button>
            <button
                type="button"
                class="rich-editor-button"
                title="Bold"
                @click="runCommand('bold')"
            >
                <Bold class="size-4" />
            </button>
            <button
                type="button"
                class="rich-editor-button"
                title="Italic"
                @click="runCommand('italic')"
            >
                <Italic class="size-4" />
            </button>
            <button
                type="button"
                class="rich-editor-button"
                title="Bullet list"
                @click="runCommand('insertUnorderedList')"
            >
                <List class="size-4" />
            </button>
            <button
                type="button"
                class="rich-editor-button"
                title="Numbered list"
                @click="runCommand('insertOrderedList')"
            >
                <ListOrdered class="size-4" />
            </button>
        </div>

        <div
            :id="id"
            ref="editor"
            class="rich-content rich-editor min-h-40 px-3 py-2 text-sm outline-none"
            contenteditable="true"
            role="textbox"
            aria-multiline="true"
            :data-placeholder="placeholder"
            @input="syncFromEditor"
            @blur="syncFromEditor"
            @paste="handlePaste"
        />
    </div>
</template>
