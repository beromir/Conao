<script lang="ts">
    import type { Snippet } from 'svelte';

    let {
        title,
        cancel,
        children,
    }: {
        title?: string;
        cancel?: () => void;
        children: Snippet;
    } = $props();

    let dialog: HTMLDialogElement;

    export function show() {
        dialog.showModal();
    }

    export function hide() {
        dialog.close();
    }

    function handleCLick(event: Event) {
        if (event.target === dialog) {
            cancel ? cancel() : hide();
        }
    }

    function handleCancel(event: Event) {
        event.preventDefault();

        cancel ? cancel() : hide();
    }
</script>

<dialog
    bind:this={dialog}
    onclick={handleCLick}
    oncancel={handleCancel}
    class="m-0 mt-auto max-h-[calc(100dvh-5rem)] w-full max-w-none overflow-hidden rounded-t-3xl rounded-b-none bg-transparent backdrop:bg-neutral-950/25 md:m-auto md:max-h-[calc(100dvh-2rem)] md:w-md md:max-w-full md:rounded-xl md:shadow-xl md:ring md:ring-neutral-200 md:backdrop:bg-neutral-200/50 dark:backdrop:bg-neutral-950/50 dark:md:ring-neutral-800"
>
    <div
        class="max-h-[calc(100dvh-5rem)] overflow-y-auto bg-neutral-50 px-5 pt-7 pb-8.5 text-black md:max-h-[calc(100dvh-2rem)] md:p-8 dark:bg-black dark:text-white"
    >
        {#if title}
            <h2 class="mb-6 text-xl font-semibold">{title}</h2>
        {/if}

        {@render children?.()}
    </div>
</dialog>
