<script lang="ts">
    import type { HTMLTextareaAttributes } from 'svelte/elements';
    import { join } from '@/utils';
    import { getFieldId } from '@/components/solior/field';
    import { textControl } from '@/components/solior/textControl';

    let { value = $bindable(''), rows = 2, ...props }: HTMLTextareaAttributes = $props();

    const fieldId = getFieldId();
</script>

<textarea id={fieldId?.()} bind:value {rows} {...props} class={join(...textControl, 'min-h-12', props.class)}></textarea>
