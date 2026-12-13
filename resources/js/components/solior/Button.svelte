<script lang="ts">
    import type { Snippet } from 'svelte';
    import { join } from '@/utils';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    let {
        type = 'button',
        color = 'neutral',
        plain = false,
        children,
        ...props
    }: {
        type?: HTMLButtonAttributes['type'];
        plain?: boolean;
        color?: 'neutral' | 'primary';
        children: Snippet;
    } & HTMLButtonAttributes = $props();

    const colorClass = join(
        color === 'neutral' && !plain
            ? 'bg-white ring ring-neutral-300 shadow-xs hover:bg-white/50 hover:shadow-2xs dark:bg-neutral-800 dark:ring-neutral-700 dark:shadow-none dark:hover:bg-neutral-700/50'
            : '',
        color === 'primary' && !plain
            ? 'text-white bg-neutral-900 hover:bg-neutral-800 dark:bg-neutral-50 dark:text-neutral-900 dark:hover:bg-neutral-200'
            : '',
        plain ? 'hover:bg-neutral-200/80 dark:hover:bg-neutral-700/40' : '',
    );
</script>

<button
    {type}
    {...props}
    class={join(
        'flex items-center justify-center gap-x-2.5 rounded-md py-1.5 text-sm/6 font-semibold',
        plain ? 'px-2' : 'px-3',
        'icon:-mx-0.5 icon:my-1 icon:text-neutral-600 dark:icon:text-neutral-300',
        'hover:icon:text-neutral-900 dark:hover:icon:text-white',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 dark:focus-visible:outline-neutral-50',
        colorClass,
        props.class,
    )}
>
    {@render children?.()}
</button>
