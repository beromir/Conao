<script lang="ts">
    import type { Snippet } from 'svelte';
    import { setFieldId } from '@/components/solior/field';

    let { id, children }: { id?: string; children: Snippet } = $props();

    const uniqueId = $props.id();
    const fieldId = $derived(id ? `${uniqueId}-${id}` : uniqueId);

    setFieldId(() => fieldId);
</script>

<div class="flex items-center gap-x-3 [&>label]:font-normal!">
    {@render children?.()}
</div>
