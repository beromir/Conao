<script lang="ts">
    import type { HTMLTextareaAttributes } from 'svelte/elements';
    import { join } from '@/utils';

    let {
        value = $bindable(''),
        rows = 2,
        ...props
    }: {
        value: string;
        rows: HTMLTextareaAttributes['rows'];
    } & HTMLTextareaAttributes = $props();
</script>

<textarea
    bind:value
    {rows}
    {...props}
    class={join(
        'block min-h-12 w-full rounded-md bg-neutral-200 px-3 py-1.5 text-base ring ring-neutral-300',
        'group-hover:ring-neutral-400/70 hover:ring-neutral-400/70 focus:outline-2 focus:outline-neutral-900 dark:focus:outline-neutral-50',
        'sm:text-sm/6',
        'placeholder:text-neutral-500 dark:bg-neutral-800/60 dark:ring-neutral-700',
        'dark:group-hover:ring-neutral-600 dark:hover:ring-neutral-600',
        props.class,
    )}></textarea>
