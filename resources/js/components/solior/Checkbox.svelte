<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';
    import Logo from '@/components/Logo.svelte';

    let {
        checked = $bindable(false),
        size = 'default',
        ...props
    }: { checked?: boolean; size?: 'default' | 'sm' } & Omit<HTMLInputAttributes, 'size'> = $props();
</script>

<div class={['group grid shrink-0', size === 'sm' ? 'size-4' : 'size-4.5']}>
    <input
        type="checkbox"
        bind:checked
        {...props}
        class={[
            'col-start-1 row-start-1 appearance-none border bg-white bg-clip-padding forced-colors:appearance-auto',
            size === 'sm'
                ? 'rounded-[4px] border-neutral-900/22 dark:border-white/20'
                : 'rounded-checkbox border-neutral-900/15 shadow-xs dark:border-white/10 dark:shadow-control-dark',
            'checked:border-transparent checked:bg-neutral-900 checked:bg-clip-border checked:shadow-checkbox-checked dark:checked:border-transparent dark:checked:bg-neutral-50 dark:checked:shadow-control-dark',
            'hover:border-neutral-900/35 focus-visible:focus-outline focus-visible:outline-neutral-600 dark:focus-visible:outline-neutral-400',
            'dark:bg-white/5',
            'dark:hover:border-white/25',
            props.class,
        ]}
    />
    <Logo
        aria-hidden="true"
        class={[
            'pointer-events-none col-start-1 row-start-1 self-center justify-self-center text-white opacity-0 group-has-checked:opacity-100 dark:text-neutral-900',
            size === 'sm' ? 'w-2.5' : 'w-3',
        ]}
    />
</div>
