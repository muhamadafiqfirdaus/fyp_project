<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        :class="className"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            d="M12 3 1 8l11 5 9-4.091V15h2V8z"
        />
        <path
            fill="currentColor"
            d="M5 10.82V15c0 2.72 3.58 5 7 5s7-2.28 7-5v-4.18l-7 3.18z"
        />
    </svg>
</template>
