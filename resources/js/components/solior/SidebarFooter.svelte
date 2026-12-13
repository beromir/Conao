<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { SvelteHTMLElements } from 'svelte/elements';

    let { children, ...props }: { children: Snippet } & SvelteHTMLElements['div'] = $props();
</script>

<div {...props} class="flex shrink-0 items-center justify-between gap-x-2 border-t border-neutral-300 py-0.5 dark:border-neutral-800">
    {@render children()}
</div>
