<script lang="ts">
    import type { Snippet } from 'svelte';
    import { Link } from '@inertiajs/svelte';
    import { join } from '@/utils';

    let {
        onclick,
        href,
        color = 'neutral',
        children,
    }: {
        onclick?: (event: MouseEvent) => void;
        href?: string;
        color?: 'neutral' | 'danger';
        children: Snippet;
    } = $props();

    const className = $derived(
        join(
            'group flex items-center gap-x-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-neutral-800',
            'icon:size-4 icon:text-neutral-500',
            'dark:text-white dark:icon:text-neutral-300',
            color === 'neutral'
                ? 'hover:bg-neutral-900 hover:text-white hover:icon:text-white! dark:hover:bg-neutral-50 dark:hover:text-neutral-900 dark:hover:icon:text-neutral-900!'
                : '',
            color === 'danger' ? 'hover:bg-red-700 hover:text-white hover:icon:text-white!' : '',
        ),
    );
</script>

{#if href}
    <!-- Link types onclick without the event, but forwards it to the anchor. -->
    <Link {href} onclick={onclick as (() => void) | undefined} class={className}>{@render children?.()}</Link>
{:else}
    <button type="button" {onclick} class={className}>
        {@render children?.()}
    </button>
{/if}
