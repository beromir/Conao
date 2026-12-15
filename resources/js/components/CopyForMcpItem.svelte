<script lang="ts">
    import type { McpReferenceable } from '@/utils/mcp';
    import { copyText, mcpReference } from '@/utils/mcp';
    import DropdownItem from '@/components/solior/DropdownItem.svelte';
    import Check from '@/icons/16/solid/Check.svelte';
    import ClipboardDocument from '@/icons/16/solid/ClipboardDocument.svelte';

    let { item }: { item: McpReferenceable } = $props();

    let copied = $state(false);

    async function handleClick(event: MouseEvent) {
        // Keep the menu open so "Copied" is visible; it closes itself below.
        event.stopPropagation();
        const popover = (event.currentTarget as HTMLElement).closest<HTMLElement>('[popover]');

        if (!(await copyText(mcpReference(item)))) {
            popover?.hidePopover();
            return;
        }

        copied = true;
        setTimeout(() => {
            copied = false;
            if (popover?.isConnected && popover.matches(':popover-open')) {
                popover.hidePopover();
            }
        }, 800);
    }
</script>

<DropdownItem onclick={handleClick}>
    {#if copied}
        <Check />
        Copied
    {:else}
        <ClipboardDocument />
        Copy for MCP
    {/if}
</DropdownItem>
