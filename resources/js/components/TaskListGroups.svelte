<script lang="ts">
    import type { TaskListGroup as TaskListGroupType } from '@/types';
    import TaskListGroup from '@/components/TaskListGroup.svelte';
    import type { SvelteHTMLElements } from 'svelte/elements';
    import { join } from '@/utils';

    let { taskListGroups, listTitle, ...props }: { taskListGroups: TaskListGroupType[]; listTitle?: string } & SvelteHTMLElements['div'] = $props();
</script>

<div {...props} class={join('grid grid-cols-[repeat(auto-fit,minmax(min(100%,26.25rem),1fr))] items-start gap-5.5', props.class)}>
    {#each taskListGroups as taskListGroup (taskListGroup.id)}
        <TaskListGroup {taskListGroup} {listTitle} />
    {/each}
</div>
