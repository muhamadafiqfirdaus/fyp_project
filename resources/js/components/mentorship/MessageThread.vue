<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    FileText,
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

type MessageAttachment = {
    name: string;
    mime_type: string | null;
    size: number | null;
    is_image: boolean;
    is_pdf: boolean;
    download_url: string;
};

type MentorshipMessage = {
    id: number;
    message: string;
    attachment: MessageAttachment | null;
    created_at: string | null;
    sender: Sender;
};

type ImagePreview = {
    name: string;
    url: string;
};

const props = defineProps<{
    items: MentorshipMessage[];
    currentUserId: number;
    storeUrl: string;
    canReply?: boolean;
}>();

const form = useForm({
    message: '',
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
    () => form.message.trim().length > 0 || form.attachment !== null,
);

const canPanImage = computed(() => imageZoom.value > 1);

const imagePreviewStyle = computed(() => ({
    transform: `translate(${imagePan.value.x}px, ${imagePan.value.y}px) scale(${imageZoom.value})`,
}));

const submit = () => {
    if (!canSubmit.value) {
        return;
    }

    form.post(props.storeUrl, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset('message', 'attachment');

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

const openImagePreview = (attachment: MessageAttachment) => {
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

const timeFormatter = new Intl.DateTimeFormat(undefined, {
    hour: 'numeric',
    minute: '2-digit',
});

const dateTimeFormatter = new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
});

const hasMessages = computed(() => props.items.length > 0);

const senderInitials = (name: string | null) =>
    (name ?? '?')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();

const formatTime = (value: string | null) => {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '' : timeFormatter.format(date);
};

const formatDateTime = (value: string | null) => {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '' : dateTimeFormatter.format(date);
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
</script>

<template>
    <section
        class="flex h-full min-h-0 flex-col overflow-hidden rounded-lg border bg-card"
    >
        <header
            class="flex shrink-0 items-center justify-between gap-3 border-b bg-card px-4 py-3"
        >
            <div>
                <h2 class="text-base font-semibold">Conversation</h2>
                <p class="text-sm text-muted-foreground">
                    Keep mentorship updates and follow-ups in one thread.
                </p>
            </div>
        </header>

        <div
            class="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain bg-muted/20 p-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        >
            <div
                v-if="!hasMessages"
                class="flex min-h-72 flex-col items-center justify-center rounded-lg border border-dashed bg-card/60 p-6 text-center"
            >
                <div
                    class="mb-3 flex size-10 items-center justify-center rounded-full bg-primary/10 text-primary"
                >
                    <MessageCircle class="size-5" />
                </div>
                <p class="text-sm font-medium">No messages yet</p>
                <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                    Start the conversation with a mentorship update, question,
                    or next step.
                </p>
            </div>
            <div v-else class="space-y-4">
                <article
                    v-for="item in items"
                    :key="item.id"
                    :class="{
                        'flex justify-end': item.sender.id === currentUserId,
                        'flex justify-start': item.sender.id !== currentUserId,
                    }"
                >
                    <div
                        class="flex max-w-[88%] items-end gap-2"
                        :class="{
                            'flex-row-reverse':
                                item.sender.id === currentUserId,
                        }"
                    >
                        <div
                            class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10 text-xs font-semibold text-primary"
                        >
                            <img
                                v-if="item.sender.avatar"
                                :src="item.sender.avatar"
                                :alt="item.sender.name || 'Profile picture'"
                                class="size-full object-cover"
                            />
                            <span v-else>
                                {{ senderInitials(item.sender.name) }}
                            </span>
                        </div>

                        <div class="min-w-0 space-y-1">
                            <div
                                class="text-[11px] text-muted-foreground"
                                :class="{
                                    'text-right':
                                        item.sender.id === currentUserId,
                                }"
                            >
                                <span>{{
                                    item.sender.id === currentUserId
                                        ? 'You'
                                        : item.sender.name || 'Unknown'
                                }}</span>
                                <span v-if="item.created_at">
                                    ·
                                    {{ formatDateTime(item.created_at) }}</span
                                >
                            </div>
                            <div
                                class="rounded-2xl px-3.5 py-2.5 text-sm shadow-sm"
                                :class="{
                                    'rounded-br-md bg-primary text-primary-foreground':
                                        item.sender.id === currentUserId,
                                    'rounded-bl-md border bg-card text-foreground':
                                        item.sender.id !== currentUserId,
                                }"
                            >
                                <p
                                    v-if="item.message"
                                    class="whitespace-pre-wrap"
                                >
                                    {{ item.message }}
                                </p>

                                <button
                                    v-if="item.attachment?.is_image"
                                    type="button"
                                    class="mt-2 block overflow-hidden rounded-lg border border-border/70 bg-background/90 p-1"
                                    :class="{
                                        'border-primary-foreground/25 bg-primary-foreground/10':
                                            item.sender.id === currentUserId,
                                    }"
                                    @click="openImagePreview(item.attachment)"
                                >
                                    <img
                                        :src="item.attachment.download_url"
                                        :alt="item.attachment.name"
                                        class="max-h-72 max-w-full rounded-md object-contain"
                                    />
                                </button>

                                <a
                                    v-else-if="item.attachment"
                                    :href="item.attachment.download_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="mt-2 flex items-center gap-3 rounded-lg border border-border/70 bg-background/90 p-3 text-foreground"
                                    :class="{
                                        'border-primary-foreground/25 bg-primary-foreground/10 text-primary-foreground':
                                            item.sender.id === currentUserId,
                                    }"
                                >
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary"
                                        :class="{
                                            'bg-primary-foreground/15 text-primary-foreground':
                                                item.sender.id ===
                                                currentUserId,
                                        }"
                                    >
                                        <FileText class="size-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span
                                            class="block truncate text-sm font-medium"
                                        >
                                            {{ item.attachment.name }}
                                        </span>
                                        <span class="block text-xs opacity-75">
                                            {{
                                                item.attachment.is_pdf
                                                    ? 'PDF'
                                                    : 'File'
                                            }}
                                            <span v-if="item.attachment.size">
                                                ·
                                                {{
                                                    formatFileSize(
                                                        item.attachment.size,
                                                    )
                                                }}
                                            </span>
                                        </span>
                                    </span>
                                </a>

                                <p
                                    v-if="item.created_at"
                                    class="mt-1 text-[10px] opacity-80"
                                    :class="{
                                        'text-right':
                                            item.sender.id === currentUserId,
                                    }"
                                >
                                    {{ formatTime(item.created_at) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>

        <form
            v-if="canReply !== false"
            class="shrink-0 border-t bg-card p-2.5"
            @submit.prevent="submit"
        >
            <div
                v-if="form.attachment"
                class="mb-3 flex items-center justify-between gap-3 rounded-lg border bg-muted/40 px-3 py-2 text-sm"
            >
                <div class="flex min-w-0 items-center gap-2">
                    <Paperclip class="size-4 shrink-0 text-primary" />
                    <span class="truncate">{{ form.attachment.name }}</span>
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
                    v-model="form.message"
                    rows="2"
                    class="min-h-12 w-full resize-none rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none focus:border-ring focus:ring-[3px] focus:ring-ring/50"
                    placeholder="Write a mentorship message..."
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
            <InputError :message="form.errors.message" class="mt-2" />
            <InputError :message="form.errors.attachment" class="mt-2" />
        </form>
        <div
            v-else
            class="shrink-0 border-t bg-card p-3 text-sm text-muted-foreground"
        >
            This mentorship has been completed, so the conversation is
            read-only.
        </div>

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
    </section>
</template>
