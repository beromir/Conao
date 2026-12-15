<script lang="ts">
    import type { Snippet } from 'svelte';
    import { join } from '@/utils';
    import type { HTMLLabelAttributes } from 'svelte/elements';
    import { getFieldId } from '@/components/solior/field';

    let { children, ...props }: { children: Snippet } & HTMLLabelAttributes = $props();

    const fieldId = getFieldId();
</script>

<label for={fieldId?.()} class={join('block text-sm/6 font-medium text-neutral-700 dark:text-neutral-300', props.class)}>
    {@render children?.()}
</label>
