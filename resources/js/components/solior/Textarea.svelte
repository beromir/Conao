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
        'block min-h-12 w-full rounded-md border border-neutral-900/15 bg-white bg-clip-padding px-3 py-1.5 text-base shadow-xs',
        'group-hover:border-neutral-900/35 hover:border-neutral-900/35 focus:input-focus-border focus:border-neutral-600 focus:outline-none dark:focus:border-neutral-400',
        'sm:text-sm/6',
        'placeholder:text-neutral-600 dark:border-white/10 dark:bg-white/5 dark:shadow-control-dark dark:placeholder:text-neutral-400',
        'dark:group-hover:border-white/25 dark:hover:border-white/25',
        props.class,
    )}></textarea>
