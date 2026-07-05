<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    message: string;
    icon?: Component;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-border px-4 py-8 text-center"
    >
        <component
            :is="icon"
            v-if="icon"
            class="size-5 text-muted-foreground"
        />
        <p class="text-sm text-muted-foreground">{{ message }}</p>
    </div>
</template>
