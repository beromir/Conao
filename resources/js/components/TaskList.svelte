<script lang="ts">
    import Button from '@/components/solior/Button.svelte';
    import Plus from '@/icons/16/solid/Plus.svelte';
    import Minus from '@/icons/16/solid/Minus.svelte';
    import type { Task, TaskList, TaskListGroup } from '@/types';
    import TaskListItem from '@/components/TaskListItem.svelte';
    import TaskInlineEditor from '@/components/TaskInlineEditor.svelte';
    import { taskEditor } from '@/stores/taskEditor.svelte';
    import { Model } from '@/enums';
    import XCircle from '@/icons/24/outline/XCircle.svelte';

    interface Props {
        tasks: Task[];
        showCompletedTasks?: boolean;
        showEmptyState?: boolean;
        taskList?: TaskList;
        taskListGroup?: TaskListGroup;
    }

    let { tasks, showCompletedTasks = true, showEmptyState = true, taskList, taskListGroup }: Props = $props();

    let showClosedTasks: boolean = $state(false);

    const openTasks = $derived(tasks.filter((task) => task.state === 'open' && !(isDraftHere && taskEditor.draftPersistedId === task.id)));
    const closedTasks = $derived(tasks.filter((task) => task.state === 'closed'));

    const targetParentId = $derived(taskListGroup ? taskListGroup.id : taskList ? taskList.id : null);
    const targetParentType = $derived(taskListGroup ? Model.TaskListGroup : taskList ? Model.TaskList : '');
    const isDraftHere = $derived(taskEditor.isDraftIn(targetParentId, targetParentType));
</script>

{#if openTasks.length > 0 || isDraftHere || showEmptyState}
    <ul>
        {#if isDraftHere && taskEditor.draftTarget}
            {#key taskEditor.draftKey}
                <TaskInlineEditor draftTarget={taskEditor.draftTarget} />
            {/key}
        {/if}

        {#each openTasks as task (task.id)}
            <TaskListItem {task} />
        {:else}
            {#if showEmptyState && !isDraftHere}
                <li class="flex flex-col items-center gap-y-1.5 py-6">
                    <XCircle class="size-7.5 text-neutral-400" />
                    <span class="text-sm font-medium text-neutral-600 dark:text-neutral-300">No tasks found</span>
                </li>
            {/if}
        {/each}
    </ul>
{/if}

{#if showCompletedTasks && closedTasks.length}
    <div class="flex h-11 items-center justify-center">
        <Button onclick={() => (showClosedTasks = !showClosedTasks)} plain>
            {#if showClosedTasks}
                <Minus class="size-3.5" />
                Hide closed tasks
            {:else}
                <Plus class="size-3.5" />
                Show closed tasks
            {/if}
        </Button>
    </div>

    {#if showClosedTasks}
        <ul class="mt-2">
            {#each closedTasks as task (task.id)}
                <TaskListItem {task} />
            {/each}
        </ul>
    {/if}
{/if}
