<script lang="ts">
    import type { Snippet } from 'svelte';

    let { heading, children }: { heading: string; children?: Snippet } = $props();
</script>

<div class="container flex items-center justify-between gap-2 border-b border-neutral-900/10 pb-3.5 md:pb-4 dark:border-white/10">
    <h1 class="truncate text-[22px]/7.5 font-medium md:text-2xl">{heading}</h1>

    {@render children?.()}
</div>
