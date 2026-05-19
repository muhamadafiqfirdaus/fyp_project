<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    FileText,
    Inbox,
    MessageCircle,
    Paperclip,
    RotateCcw,
    SendHorizontal,
    X,
    ZoomIn,
    ZoomOut,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';

type Sender = {
    id: number | null;
    name: string | null;
    avatar: string | null;
};

type Conversation = {
    id: number;
    type: string;
    title: string;
    participant_role: string | null;
    context_label: string;
    context_title: string | null;
    latest_message: string | null;
    latest_message_at: string | null;
    unread_count: number;
    show_url: string;
    store_url: string;
};

type DirectMessage = {
    id: number;
    body: string;
    attachment: {
        name: string;
        mime_type: string | null;
        size: number | null;
        is_image: boolean;
        is_pdf: boolean;
        download_url: string;
    } | null;
    created_at: string | null;
    sender: Sender;
};

type ImagePreview = {
    name: string;
    url: string;
};

const props = defineProps<{
    conversations: Conversation[];
    selected_conversation: Conversation | null;
    messages: DirectMessage[];
    current_user_id: number;
    start_url: string;
}>();

const form = useForm({
    body: '',
    attachment: null as File | null,
});

const fileInput = ref<HTMLInputElement | null>(null);
const imagePreview = ref<ImagePreview | null>(null);
const imagePreviewOpen = ref(false);
const imageZoom = ref(1);
const imagePan = ref({ x: 0, y: 0 });
const isDraggingImage = ref(false);
const imageDragStart = ref({
    panX: 0,
    panY: 0,
    pointerX: 0,
    pointerY: 0,
});

const canSubmit = computed(
    () =>
        (form.body.trim().length > 0 || form.attachment !== null) &&
        props.selected_conversation !== null,
);

const canPanImage = computed(() => imageZoom.value > 1);

const imagePreviewStyle = computed(() => ({
    transform: `translate(${imagePan.value.x}px, ${imagePan.value.y}px) scale(${imageZoom.value})`,
}));

const submit = () => {
    if (!canSubmit.value || !props.selected_conversation) {
        return;
    }

    form.post(props.selected_conversation.store_url, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset('body', 'attachment');

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
};

const openFilePicker = () => {
    fileInput.value?.click();
};

const setAttachment = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.attachment = target.files?.[0] ?? null;
};

const clearAttachment = () => {
    form.attachment = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const openImagePreview = (
    attachment: NonNullable<DirectMessage['attachment']>,
) => {
    imagePreview.value = {
        name: attachment.name,
        url: attachment.download_url,
    };
    imageZoom.value = 1;
    imagePan.value = { x: 0, y: 0 };
    imagePreviewOpen.value = true;
};

const setImageZoom = (nextZoom: number) => {
    imageZoom.value = Math.min(3, Math.max(0.5, nextZoom));

    if (imageZoom.value <= 1) {
        imagePan.value = { x: 0, y: 0 };
    }
};

const zoomInImage = () => {
    setImageZoom(imageZoom.value + 0.25);
};

const zoomOutImage = () => {
    setImageZoom(imageZoom.value - 0.25);
};

const resetImageZoom = () => {
    imageZoom.value = 1;
    imagePan.value = { x: 0, y: 0 };
};

const handleImageWheel = (event: WheelEvent) => {
    setImageZoom(imageZoom.value + (event.deltaY < 0 ? 0.1 : -0.1));
};

const startImageDrag = (event: PointerEvent) => {
    if (!canPanImage.value) {
        return;
    }

    isDraggingImage.value = true;
    imageDragStart.value = {
        panX: imagePan.value.x,
        panY: imagePan.value.y,
        pointerX: event.clientX,
        pointerY: event.clientY,
    };

    (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
};

const dragImage = (event: PointerEvent) => {
    if (!isDraggingImage.value) {
        return;
    }

    imagePan.value = {
        x:
            imageDragStart.value.panX +
            event.clientX -
            imageDragStart.value.pointerX,
        y:
            imageDragStart.value.panY +
            event.clientY -
            imageDragStart.value.pointerY,
    };
};

const stopImageDrag = () => {
    isDraggingImage.value = false;
};

const senderInitials = (name: string | null) =>
    (name ?? '?')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();

const roleLabel = (role: string | null) => {
    if (!role) {
        return 'User';
    }

    return role.charAt(0).toUpperCase() + role.slice(1);
};

const timeFormatter = new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
});

const formatDateTime = (value: string | null) => {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '' : timeFormatter.format(date);
};

const formatFileSize = (bytes: number | null) => {
    if (bytes === null) {
        return '';
    }

    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Messages',
                href: '/messages',
            },
        ],
    },
});
</script>

<template>
    <Head title="Messages" />

    <div
        class="fixed inset-x-0 top-16 bottom-16 z-10 mx-auto flex w-full max-w-7xl flex-col gap-5 overflow-hidden bg-background p-4 md:p-6"
    >
        <div class="shrink-0">
            <h1 class="text-2xl font-semibold tracking-tight">Messages</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Direct conversations from alumni profiles and job postings.
            </p>
        </div>

        <section
            class="grid min-h-0 flex-1 overflow-hidden rounded-lg border bg-card shadow-sm lg:grid-cols-[340px_minmax(0,1fr)]"
        >
            <aside
                class="flex min-h-0 flex-col border-b bg-muted/20 lg:border-r lg:border-b-0"
            >
                <div class="border-b bg-card px-4 py-3">
                    <h2 class="text-sm font-semibold">Inbox</h2>
                    <p class="text-xs text-muted-foreground">
                        {{ conversations.length }} conversations
                    </p>
                </div>

                <div
                    class="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain p-3"
                >
                    <Link
                        v-for="conversation in conversations"
                        :key="conversation.id"
                        :href="conversation.show_url"
                        class="block rounded-lg border bg-card/70 p-3 text-sm shadow-sm transition hover:border-primary/35 hover:bg-card hover:shadow-md"
                        :class="
                            selected_conversation?.id === conversation.id
                                ? 'border-primary/45 bg-card shadow-md ring-1 ring-primary/15'
                                : 'border-border/70'
                        "
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium">
                                    {{ conversation.title }}
                                </p>
                                <p
                                    class="mt-0.5 truncate text-xs text-muted-foreground"
                                >
                                    {{
                                        conversation.context_title ||
                                        conversation.context_label
                                    }}
                                </p>
                            </div>
                            <span
                                v-if="conversation.unread_count > 0"
                                class="rounded-full bg-primary px-2 py-0.5 text-xs font-semibold text-primary-foreground"
                            >
                                {{ conversation.unread_count }}
                            </span>
                        </div>
                        <p
                            class="mt-3 line-clamp-2 border-t pt-2 text-xs leading-relaxed text-muted-foreground"
                        >
                            {{
                                conversation.latest_message ||
                                'No messages yet.'
                            }}
                        </p>
                        <p
                            v-if="conversation.latest_message_at"
                            class="mt-2 text-[11px] text-muted-foreground"
                        >
                            {{ formatDateTime(conversation.latest_message_at) }}
                        </p>
                    </Link>

                    <div
                        v-if="conversations.length === 0"
                        class="flex min-h-64 flex-col items-center justify-center rounded-lg border border-dashed bg-card p-6 text-center"
                    >
                        <Inbox class="mb-3 size-8 text-primary" />
                        <p class="text-sm font-medium">No messages yet</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Start from an alumni profile or job posting.
                        </p>
                    </div>
                </div>
            </aside>

            <div class="flex min-h-0 flex-col overflow-hidden">
                <template v-if="selected_conversation">
                    <header
                        class="flex shrink-0 items-start justify-between gap-4 border-b bg-card px-4 py-4"
                    >
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-primary">
                                {{ selected_conversation.context_label }}
                            </p>
                            <h2 class="truncate text-lg font-semibold">
                                {{ selected_conversation.title }}
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    selected_conversation.context_title ||
                                    roleLabel(
                                        selected_conversation.participant_role,
                                    )
                                }}
                            </p>
                        </div>
                    </header>

                    <div
                        class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain bg-muted/20 p-4"
                    >
                        <div
                            v-if="messages.length === 0"
                            class="flex min-h-72 flex-col items-center justify-center rounded-lg border border-dashed bg-card/70 p-6 text-center"
                        >
                            <MessageCircle class="mb-3 size-8 text-primary" />
                            <p class="text-sm font-medium">
                                Start the conversation
                            </p>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Send a clear question or follow-up message.
                            </p>
                        </div>

                        <article
                            v-for="message in messages"
                            :key="message.id"
                            :class="{
                                'flex justify-end':
                                    message.sender.id === current_user_id,
                                'flex justify-start':
                                    message.sender.id !== current_user_id,
                            }"
                        >
                            <div
                                class="flex max-w-[88%] items-end gap-2"
                                :class="{
                                    'flex-row-reverse':
                                        message.sender.id === current_user_id,
                                }"
                            >
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10 text-xs font-semibold text-primary"
                                >
                                    <img
                                        v-if="message.sender.avatar"
                                        :src="message.sender.avatar"
                                        :alt="
                                            message.sender.name ||
                                            'Profile picture'
                                        "
                                        class="size-full object-cover"
                                    />
                                    <span v-else>
                                        {{
                                            senderInitials(message.sender.name)
                                        }}
                                    </span>
                                </div>

                                <div class="min-w-0 space-y-1">
                                    <div
                                        class="text-[11px] text-muted-foreground"
                                        :class="{
                                            'text-right':
                                                message.sender.id ===
                                                current_user_id,
                                        }"
                                    >
                                        <span>
                                            {{
                                                message.sender.id ===
                                                current_user_id
                                                    ? 'You'
                                                    : message.sender.name ||
                                                      'Unknown'
                                            }}
                                        </span>
                                        <span v-if="message.created_at">
                                            ·
                                            {{
                                                formatDateTime(
                                                    message.created_at,
                                                )
                                            }}
                                        </span>
                                    </div>
                                    <div
                                        class="rounded-2xl px-3.5 py-2.5 text-sm shadow-sm"
                                        :class="{
                                            'rounded-br-md bg-primary text-primary-foreground':
                                                message.sender.id ===
                                                current_user_id,
                                            'rounded-bl-md border bg-card text-foreground':
                                                message.sender.id !==
                                                current_user_id,
                                        }"
                                    >
                                        <p
                                            v-if="message.body"
                                            class="whitespace-pre-wrap"
                                        >
                                            {{ message.body }}
                                        </p>
                                        <div
                                            v-if="message.attachment?.is_image"
                                            class="mt-2"
                                        >
                                            <button
                                                type="button"
                                                class="block max-w-full rounded-lg text-left"
                                                @click="
                                                    openImagePreview(
                                                        message.attachment,
                                                    )
                                                "
                                            >
                                                <img
                                                    :src="
                                                        message.attachment
                                                            .download_url
                                                    "
                                                    :alt="
                                                        message.attachment.name
                                                    "
                                                    class="max-h-80 max-w-full cursor-zoom-in rounded-lg border border-border/70 object-contain"
                                                />
                                            </button>
                                        </div>
                                        <a
                                            v-else-if="message.attachment"
                                            :href="
                                                message.attachment.download_url
                                            "
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="mt-2 flex items-center gap-3 rounded-lg border border-border/70 bg-background/90 p-3 text-foreground"
                                            :class="{
                                                'border-primary-foreground/25 bg-primary-foreground/10 text-primary-foreground':
                                                    message.sender.id ===
                                                    current_user_id,
                                            }"
                                        >
                                            <span
                                                class="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary"
                                                :class="{
                                                    'bg-primary-foreground/15 text-primary-foreground':
                                                        message.sender.id ===
                                                        current_user_id,
                                                }"
                                            >
                                                <FileText class="size-4" />
                                            </span>
                                            <span class="min-w-0">
                                                <span
                                                    class="block truncate text-sm font-medium"
                                                >
                                                    {{
                                                        message.attachment.name
                                                    }}
                                                </span>
                                                <span
                                                    class="block text-xs opacity-75"
                                                >
                                                    {{
                                                        message.attachment
                                                            .is_pdf
                                                            ? 'PDF'
                                                            : 'File'
                                                    }}
                                                    <span
                                                        v-if="
                                                            message.attachment
                                                                .size
                                                        "
                                                    >
                                                        ·
                                                        {{
                                                            formatFileSize(
                                                                message
                                                                    .attachment
                                                                    .size,
                                                            )
                                                        }}
                                                    </span>
                                                </span>
                                            </span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>

                    <form
                        class="shrink-0 border-t bg-card p-2.5"
                        @submit.prevent="submit"
                    >
                        <div
                            v-if="form.attachment"
                            class="mb-3 flex items-center justify-between gap-3 rounded-lg border bg-muted/40 px-3 py-2 text-sm"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <Paperclip
                                    class="size-4 shrink-0 text-primary"
                                />
                                <span class="truncate">{{
                                    form.attachment.name
                                }}</span>
                                <span class="shrink-0 text-muted-foreground">
                                    {{ formatFileSize(form.attachment.size) }}
                                </span>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-8"
                                @click="clearAttachment"
                            >
                                <X class="size-4" />
                                <span class="sr-only">Remove attachment</span>
                            </Button>
                        </div>
                        <div class="flex items-end gap-2">
                            <textarea
                                v-model="form.body"
                                rows="2"
                                class="min-h-12 w-full resize-none rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none focus:border-ring focus:ring-[3px] focus:ring-ring/50"
                                placeholder="Write a message..."
                            />
                            <input
                                ref="fileInput"
                                type="file"
                                class="hidden"
                                accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.txt"
                                @change="setAttachment"
                            />
                            <Button
                                type="button"
                                variant="secondary"
                                class="h-10 px-3"
                                @click="openFilePicker"
                            >
                                <Paperclip class="size-4" />
                                <span class="sr-only">Attach file</span>
                            </Button>
                            <Button
                                type="submit"
                                :disabled="form.processing || !canSubmit"
                                class="h-10 px-4"
                            >
                                <SendHorizontal class="size-4" />
                                Send
                            </Button>
                        </div>
                        <InputError :message="form.errors.body" class="mt-2" />
                        <InputError
                            :message="form.errors.attachment"
                            class="mt-2"
                        />
                    </form>
                </template>

                <div
                    v-else
                    class="flex flex-1 flex-col items-center justify-center p-8 text-center"
                >
                    <MessageCircle class="mb-3 size-10 text-primary" />
                    <h2 class="text-lg font-semibold">Select a conversation</h2>
                    <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                        Open a conversation from the inbox, or start one from an
                        alumni profile or job posting.
                    </p>
                </div>
            </div>
        </section>

        <Dialog v-model:open="imagePreviewOpen">
            <DialogContent
                class="border-none bg-black/95 p-3 text-white shadow-2xl sm:max-w-[min(94vw,1100px)]"
            >
                <DialogTitle class="sr-only">
                    {{ imagePreview?.name || 'Image preview' }}
                </DialogTitle>
                <div
                    v-if="imagePreview"
                    class="flex max-h-[86vh] min-h-40 flex-col gap-3"
                >
                    <div
                        class="flex items-center justify-center gap-2 rounded-full bg-white/10 px-3 py-2 text-sm backdrop-blur"
                    >
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-full text-white transition hover:bg-white/15 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="imageZoom <= 0.5"
                            aria-label="Zoom out"
                            @click="zoomOutImage"
                        >
                            <ZoomOut class="size-4" />
                        </button>
                        <span class="min-w-12 text-center font-medium">
                            {{ Math.round(imageZoom * 100) }}%
                        </span>
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-full text-white transition hover:bg-white/15 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="imageZoom >= 3"
                            aria-label="Zoom in"
                            @click="zoomInImage"
                        >
                            <ZoomIn class="size-4" />
                        </button>
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-full text-white transition hover:bg-white/15"
                            aria-label="Reset zoom"
                            @click="resetImageZoom"
                        >
                            <RotateCcw class="size-4" />
                        </button>
                    </div>

                    <div
                        class="flex min-h-0 flex-1 items-center justify-center overflow-hidden rounded-md"
                        :class="
                            canPanImage
                                ? isDraggingImage
                                    ? 'cursor-grabbing'
                                    : 'cursor-grab'
                                : 'cursor-default'
                        "
                        @pointerdown="startImageDrag"
                        @pointermove="dragImage"
                        @pointerup="stopImageDrag"
                        @pointercancel="stopImageDrag"
                        @lostpointercapture="stopImageDrag"
                        @wheel.prevent="handleImageWheel"
                    >
                        <img
                            :src="imagePreview.url"
                            :alt="imagePreview.name"
                            class="max-h-[76vh] max-w-full rounded-md object-contain transition-transform select-none"
                            :class="canPanImage ? 'touch-none' : ''"
                            :style="imagePreviewStyle"
                            draggable="false"
                        />
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
