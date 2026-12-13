<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';
    import Logo from '@/components/Logo.svelte';

    let { checked = $bindable(false), ...props }: { checked: boolean } & HTMLInputAttributes = $props();
</script>

<div class="group grid size-4.5">
    <input
        type="checkbox"
        bind:checked
        {...props}
        class={[
            'col-start-1 row-start-1 appearance-none rounded-checkbox border border-neutral-900/15 bg-white bg-clip-padding shadow-xs forced-colors:appearance-auto',
            'checked:border-transparent checked:bg-neutral-900 checked:bg-clip-border checked:shadow-checkbox-checked dark:checked:border-transparent dark:checked:bg-neutral-50 dark:checked:shadow-control-dark',
            'hover:border-neutral-900/35 focus-visible:focus-outline focus-visible:outline-neutral-600 dark:focus-visible:outline-neutral-400',
            'dark:border-white/10 dark:bg-white/5 dark:shadow-control-dark',
            'dark:hover:border-white/25',
        ]}
    />
    <Logo
        aria-hidden="true"
        class="pointer-events-none col-start-1 row-start-1 w-3 self-center justify-self-center text-white opacity-0 group-has-checked:opacity-100 dark:text-neutral-900"
    />
</div>
