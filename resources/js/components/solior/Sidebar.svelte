<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { SvelteHTMLElements } from 'svelte/elements';

    let { children, ...props }: { children: Snippet } & SvelteHTMLElements['div'] = $props();
</script>

<div {...props} class="sticky top-0 flex h-full max-h-screen flex-col gap-y-1 px-4 py-2">
    {@render children()}
</div>
