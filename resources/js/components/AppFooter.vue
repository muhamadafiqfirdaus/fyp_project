<script setup lang="ts">
const currentYear = new Date().getFullYear();
</script>

<template>
    <footer class="border-t border-border bg-card pb-20 md:pb-0">
        <div
            class="mx-auto flex w-full max-w-[1440px] px-4 py-5 text-sm text-muted-foreground md:px-6"
        >
            <p>
                &copy; {{ currentYear }} MMU Connect. Alumni engagement
                platform.
            </p>
        </div>
    </footer>
</template>
