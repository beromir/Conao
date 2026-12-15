<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';
    import { join } from '@/utils';
    import { getFieldId } from '@/components/solior/field';
    import { textControl } from '@/components/solior/textControl';

    let {
        type = 'text',
        value = $bindable(''),
        invalid = false,
        ...props
    }: {
        invalid?: boolean;
    } & HTMLInputAttributes = $props();

    const fieldId = getFieldId();
</script>

<input id={fieldId?.()} {type} bind:value aria-invalid={invalid || undefined} {...props} class={join(...textControl, props.class)} />
