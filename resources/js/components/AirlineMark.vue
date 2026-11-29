<script setup lang="ts">
// The airline's logo on a white tile, or its two-letter code in a gold ring when it has none.
defineProps<{
    code: string;
    name?: string;
    logo?: string | null;
    size?: 'sm' | 'md';
}>();
</script>

<template>
    <span
        v-if="logo"
        :title="name"
        class="flex shrink-0 items-center justify-center rounded-xl bg-white px-1.5 ring-1 ring-black/5"
        :class="size === 'sm' ? 'h-8 w-14' : 'h-11 w-20'"
    >
        <img
            :src="logo"
            :alt="name ?? code"
            class="max-h-full max-w-full object-contain"
            loading="lazy"
        />
    </span>
    <span
        v-else
        :title="name"
        class="flex shrink-0 items-center justify-center rounded-full border border-gold/40 bg-gradient-to-br from-cream to-sand font-extrabold tracking-wide text-gold-dark dark:from-secondary dark:to-muted dark:text-gold-light"
        :class="size === 'sm' ? 'size-8 text-[11px]' : 'size-11 text-sm'"
        >{{ code }}</span
    >
</template>
