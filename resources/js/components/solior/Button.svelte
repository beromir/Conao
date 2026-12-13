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
            ? 'border border-neutral-900/15 bg-white bg-clip-padding shadow-xs hover:bg-neutral-100/60 dark:border-white/10 dark:bg-white/5 dark:shadow-control-dark dark:hover:bg-white/9'
            : '',
        color === 'primary' && !plain
            ? 'border border-transparent bg-neutral-900 text-white hover:bg-neutral-900/90 dark:bg-neutral-50 dark:text-neutral-900 dark:hover:bg-neutral-200'
            : '',
        plain ? 'hover:bg-neutral-900/4 dark:hover:bg-white/6' : '',
    );
</script>

<button
    {type}
    {...props}
    class={join(
        'flex items-center justify-center gap-x-2.5 rounded-md py-1.5 text-sm/6 font-medium',
        plain ? 'px-2' : 'px-3',
        'icon:-mx-0.5 icon:my-1 icon:text-neutral-600 dark:icon:text-neutral-300',
        'hover:icon:text-neutral-900 dark:hover:icon:text-white',
        'focus-visible:focus-outline focus-visible:outline-neutral-600 dark:focus-visible:outline-neutral-400',
        colorClass,
        props.class,
    )}
>
    {@render children?.()}
</button>
