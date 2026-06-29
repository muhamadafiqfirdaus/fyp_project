<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        title: string;
        mode: 'online' | 'offline';
        compact?: boolean;
    }>(),
    {
        compact: false,
    },
);

const coverClasses = computed(() =>
    props.mode === 'online'
        ? 'from-blue-700 via-cyan-600 to-sky-400'
        : 'from-blue-800 via-violet-700 to-rose-500',
);
</script>

<template>
    <div
        class="relative flex h-full min-h-full w-full overflow-hidden bg-gradient-to-br text-white"
        :class="coverClasses"
    >
        <div class="absolute inset-0 bg-black/10" />
        <div
            class="absolute inset-0 [background-image:linear-gradient(135deg,rgba(255,255,255,.35)_1px,transparent_1px)] [background-size:22px_22px] opacity-25"
        />
        <div
            class="relative z-10 flex h-full w-full flex-col justify-end"
            :class="compact ? 'p-3' : 'p-6 md:p-8'"
        >
            <h2
                class="max-w-xl font-semibold text-balance"
                :class="
                    compact
                        ? 'line-clamp-2 text-sm leading-snug'
                        : 'text-3xl leading-tight md:text-4xl'
                "
            >
                {{ title }}
            </h2>
        </div>
    </div>
</template>
