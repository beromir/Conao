<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import { join } from '@/utils';
    import { Link } from '@inertiajs/svelte';

    let {
        href,
        current = false,
        type = 'button',
        children,
        ...props
    }: {
        href?: string;
        current?: boolean;
        children: Snippet;
    } & HTMLButtonAttributes = $props();

    const className = $derived(
        join(
            'flex items-center gap-x-3 rounded-md p-2 text-sm text-neutral-900 icon:text-neutral-600 dark:text-neutral-50 dark:icon:text-neutral-300',
            'hover:bg-neutral-900/4 hover:text-neutral-950 hover:icon:text-neutral-800 dark:hover:bg-white/6 dark:hover:text-white dark:hover:icon:text-white',
            current ? 'bg-neutral-900/4 text-neutral-900 icon:text-neutral-800 dark:bg-white/6 dark:text-neutral-50 dark:icon:text-white' : '',
            props.class,
        ),
    );

    // Inertia's Link types its callbacks without the event, so button handlers don't fit its props.
    const linkProps = $derived(props as Record<string, unknown>);
</script>

{#if href}
    <Link {href} prefetch {...linkProps} class={className}>
        {@render children()}
    </Link>
{:else}
    <button {type} {...props} class={className}>
        {@render children()}
    </button>
{/if}
