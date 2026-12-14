<script lang="ts">
    import Checkbox from '@/components/solior/Checkbox.svelte';
    import Plus from '@/icons/16/solid/Plus.svelte';
    import XMark from '@/icons/16/solid/XMark.svelte';
    import type { ChecklistTask } from '@/types';
    import { autosize } from '@/utils/autosize';

    let {
        items = $bindable<ChecklistTask[]>([]),
        newItemTitle = $bindable(''),
        compact = false,
        ontoggle,
        ondelete,
        oninput,
        oncommit,
        onaddblur,
    }: {
        items: ChecklistTask[];
        newItemTitle: string;
        compact?: boolean;
        ontoggle: (id: string) => void;
        ondelete: (id: string) => void;
        oninput: () => void;
        oncommit: () => void;
        onaddblur: (event: FocusEvent) => void;
    } = $props();

    let newItemInputEl = $state<HTMLInputElement | null>(null);

    function handleItemKeydown(event: KeyboardEvent, item: ChecklistTask) {
        if (event.key === 'Enter') {
            event.preventDefault();
            newItemInputEl?.focus();
        } else if (event.key === 'Backspace' && item.title.length === 0) {
            event.preventDefault();
            ondelete(item.id);
        }
    }

    function handleAddKeydown(event: KeyboardEvent) {
        if (event.key === 'Enter') {
            event.preventDefault();
            oncommit();
        }
    }
</script>

<div class={['flex flex-col', compact ? 'pt-0.5 pl-5' : 'pt-1']}>
    {#each items as item (item.id)}
        <div
            class={[
                'group/item flex items-start gap-2.5 rounded-md focus-within:bg-neutral-100 hover:bg-neutral-100 dark:focus-within:bg-white/6 dark:hover:bg-white/6',
                compact ? 'py-1.25 pr-0.75 pl-1.5' : '-mx-1.5 px-1.5 py-1.5',
            ]}
        >
            <div class={['flex shrink-0 items-center', compact ? 'h-5 w-4' : 'h-5.5 w-4.5']}>
                <Checkbox
                    size={compact ? 'sm' : 'default'}
                    checked={item.state === 'closed'}
                    onchange={() => ontoggle(item.id)}
                    aria-label={`Toggle ${item.title || 'checklist item'}`}
                />
            </div>

            <textarea
                bind:value={item.title}
                use:autosize={item.title}
                rows="1"
                aria-label="Checklist item"
                {oninput}
                onkeydown={(e) => handleItemKeydown(e, item)}
                class={[
                    'grow resize-none bg-transparent focus:outline-none',
                    compact ? 'text-sm/5' : 'text-[15px]/5.5',
                    item.state === 'closed' ? 'text-neutral-500 dark:text-neutral-400' : 'text-neutral-900 dark:text-neutral-50',
                ]}></textarea>

            <button
                type="button"
                onclick={() => ondelete(item.id)}
                aria-label="Remove checklist item"
                class={[
                    'flex shrink-0 items-center justify-center rounded text-neutral-500 opacity-0 transition-opacity group-focus-within/item:opacity-100 group-hover/item:opacity-100 hover:text-neutral-900 focus-visible:opacity-100 focus-visible:focus-outline focus-visible:outline-neutral-600 dark:text-neutral-400 dark:hover:text-white dark:focus-visible:outline-neutral-400',
                    compact ? 'size-5' : 'size-5.5',
                ]}
            >
                <XMark class="size-3.5" />
            </button>
        </div>
    {/each}

    <div class={['flex gap-2.5 rounded-md', compact ? 'items-start py-1.25 pr-0.75 pl-1.5' : '-mx-1.5 items-center px-1.5 py-1.5']}>
        <div class={['flex shrink-0 items-center justify-center', compact ? 'h-5 w-4' : 'h-5.5 w-4.5']}>
            <Plus class="size-3.5 text-neutral-500 dark:text-neutral-400" />
        </div>

        <input
            bind:this={newItemInputEl}
            type="text"
            bind:value={newItemTitle}
            placeholder={items.length > 0 ? 'Add item' : 'Checklist'}
            aria-label={items.length > 0 ? 'Add checklist item' : 'Add first checklist item'}
            onkeydown={handleAddKeydown}
            onblur={onaddblur}
            class={[
                'grow bg-transparent text-neutral-900 focus:outline-none dark:text-neutral-50',
                compact ? 'text-sm/5' : 'text-[15px]/5.5',
                items.length > 0
                    ? 'placeholder:text-neutral-500 dark:placeholder:text-neutral-400'
                    : 'placeholder:text-neutral-400 dark:placeholder:text-neutral-500',
            ]}
        />
    </div>
</div>
