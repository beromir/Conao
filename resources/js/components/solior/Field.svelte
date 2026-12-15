<script lang="ts">
    import type { Snippet } from 'svelte';
    import { join } from '@/utils';
    import type { SvelteHTMLElements } from 'svelte/elements';
    import { setFieldId } from '@/components/solior/field';

    let { id, children, ...props }: { id?: string; children: Snippet<[string]> } & SvelteHTMLElements['div'] = $props();

    const uniqueId = $props.id();
    const fieldId = $derived(id ? `${uniqueId}-${id}` : uniqueId);

    setFieldId(() => fieldId);
</script>

<div {...props} class={join('group *:[label]:pb-2', props.class)}>
    {@render children?.(fieldId)}
</div>
