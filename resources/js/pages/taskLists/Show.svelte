<script module>
    import App from '@/layouts/App.svelte';

    export const layout = (h, page) => {
        return h(App, { title: page.props.taskList.title }, [page]);
    };
</script>

<script lang="ts">
    import TaskList from '@/components/TaskList.svelte';
    import type { Task, TaskList as TaskListType, TaskListGroup } from '@/types';
    import EllipsisHorizontal from '@/icons/20/solid/EllipsisHorizontal.svelte';
    import Plus from '@/icons/16/solid/Plus.svelte';
    import Button from '@/components/solior/Button.svelte';
    import Dropdown from '@/components/solior/Dropdown.svelte';
    import Header from '@/components/solior/Header.svelte';
    import DropdownItem from '@/components/solior/DropdownItem.svelte';
    import CopyForMcpItem from '@/components/CopyForMcpItem.svelte';
    import PencilSquare from '@/icons/16/solid/PencilSquare.svelte';
    import Trash from '@/icons/16/solid/Trash.svelte';
    import ArchiveBoxArrowDown from '@/icons/16/solid/ArchiveBoxArrowDown.svelte';
    import ArrowDownOnSquare from '@/icons/16/solid/ArrowDownOnSquare.svelte';
    import SquaresPlus from '@/icons/16/solid/SquaresPlus.svelte';
    import DropdownDivider from '@/components/solior/DropdownDivider.svelte';
    import Main from '@/layouts/partials/Main.svelte';
    import { router } from '@inertiajs/svelte';
    import { dispatchCustomEvent, refreshTaskLists } from '@/utils';
    import { taskEditor } from '@/stores/taskEditor.svelte';
    import { Model } from '@/enums';
    import ArchiveBoxXMark from '@/icons/16/solid/ArchiveBoxXMark.svelte';
    import TaskListGroups from '@/components/TaskListGroups.svelte';
    import { handleMoveEvent } from '@/events/moveEvent';

    let { taskList, tasks, taskListGroups }: { taskList: TaskListType; tasks: Task[]; taskListGroups: TaskListGroup[] } = $props();

    const hasRootTasksOrDraft = $derived(tasks.length > 0 || taskEditor.isDraftIn(taskList.id, Model.TaskList));

    function handleMergeInto() {
        dispatchCustomEvent('taskLists.select', {
            disabled: taskList.id,
            options: {
                modalTitle: 'Merge into',
                submitButtonTitle: 'Merge',
                showDeselectButton: false,
            },
        });

        window.addEventListener(
            'taskLists.selected',
            (e) => {
                router.post(
                    route('taskLists.merge'),
                    {
                        sourceTaskListId: taskList.id,
                        targetTaskListId: e.detail ?? '',
                    },
                    {
                        onSuccess: () => {
                            // Flush prefetch cache to render the correct state
                            router.flushAll();
                            refreshTaskLists();
                        },
                    },
                );
            },
            { once: true },
        );
    }

    function handleArchive() {
        router.post(
            '/archive',
            {
                taskListId: taskList.id,
            },
            {
                onSuccess: () => refreshTaskLists(),
            },
        );
    }

    function handleUnarchive() {
        router.post(
            '/unarchive',
            { taskListId: taskList.id },
            {
                onSuccess: () => refreshTaskLists(),
            },
        );
    }

    function handleDelete() {
        router.delete(route('taskLists.destroy', taskList.id), {
            onSuccess: () => refreshTaskLists(),
        });
    }
</script>

<svelte:window ontasks.move={(event) => handleMoveEvent(event.detail, taskList)} />

<Header heading={taskList.title}>
    <div class="-my-1 -mr-1.5 flex items-center gap-1">
        {#if !taskList.isArchived}
            <Button
                plain
                data-new-task-trigger
                aria-label="New task"
                onclick={() =>
                    taskEditor.startCreate({
                        parentListId: taskList.id,
                        parentListType: Model.TaskList,
                        listTitle: taskList.title,
                        groupTitle: null,
                        taskListId: taskList.id,
                    })}
                class="gap-x-2 md:px-3"
            >
                <Plus class="size-4.5 md:size-3.5" />
                <span class="hidden md:inline">New task</span>
            </Button>
        {/if}

        <Button plain popovertarget="header-actions" aria-label="List actions">
            <EllipsisHorizontal />
        </Button>
    </div>

    <Dropdown id="header-actions" position="bottom-end">
        {#if !taskList.isArchived}
            <DropdownItem onclick={() => dispatchCustomEvent('taskLists.edit', taskList)}>
                <PencilSquare />
                Edit
            </DropdownItem>
            <DropdownItem onclick={() => dispatchCustomEvent('taskListGroups.create', taskList.id)}>
                <SquaresPlus />
                Add Group
            </DropdownItem>
            <DropdownDivider />
            <DropdownItem onclick={handleMergeInto}>
                <ArrowDownOnSquare />
                Merge into
            </DropdownItem>
            <DropdownItem onclick={handleArchive}>
                <ArchiveBoxArrowDown />
                Archive
            </DropdownItem>
        {:else}
            <DropdownItem onclick={handleUnarchive}>
                <ArchiveBoxXMark />
                Unarchive
            </DropdownItem>
        {/if}

        <CopyForMcpItem item={taskList} />

        <DropdownDivider />
        <DropdownItem onclick={handleDelete} color="danger">
            <Trash />
            Delete
        </DropdownItem>
    </Dropdown>
</Header>

<Main>
    <TaskList {tasks} {taskList} showEmptyState={taskListGroups.length === 0} />

    {#if taskListGroups.length > 0}
        <TaskListGroups {taskListGroups} listTitle={taskList.title} class={hasRootTasksOrDraft ? 'mt-10' : 'md:mt-3.5'} />
    {/if}
</Main>
