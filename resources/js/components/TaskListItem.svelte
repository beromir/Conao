<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import type { Task } from '@/types';
    import { join, refreshTaskLists } from '@/utils';
    import { addDays, parseLocalDate, startOfToday } from '@/utils/dates';
    import { taskEditor } from '@/stores/taskEditor.svelte';
    import Checkbox from '@/components/solior/Checkbox.svelte';
    import TaskInlineEditor from '@/components/TaskInlineEditor.svelte';
    import Flag from '@/icons/16/solid/Flag.svelte';
    import Star from '@/icons/16/solid/Star.svelte';
    import ListBullet from '@/icons/16/solid/ListBullet.svelte';
    import DocumentText from '@/icons/16/solid/DocumentText.svelte';
    import Dropdown from '@/components/solior/Dropdown.svelte';
    import EllipsisHorizontal from '@/icons/16/solid/EllipsisHorizontal.svelte';
    import Button from '@/components/solior/Button.svelte';
    import DropdownItem from '@/components/solior/DropdownItem.svelte';
    import Trash from '@/icons/16/solid/Trash.svelte';
    import { setDragEventData } from '@/events/moveEvent';

    let { task, markClosed = true }: { task: Task; markClosed?: boolean } = $props();

    const isOpen = $derived(task.state === 'open');
    const isExpandedInline = $derived(isOpen && taskEditor.openTaskId === task.id);
    const isInDrawer = $derived(taskEditor.drawerTaskId === task.id);

    const today = $derived(startOfToday());
    const datePlusTwo = $derived(addDays(today, 2));
    const plannedFor = $derived(parseLocalDate(task.plannedFor));
    const deadline = $derived(parseLocalDate(task.deadline));
    const hasChecklist = $derived(Boolean(task.checklist && task.checklist.length > 0));

    const uniqueId = $props.id();

    function handleRowClick(event: MouseEvent) {
        event.stopPropagation();
        taskEditor.openInline(task);
    }

    function changeState(task: Task) {
        const state = task.state;

        router.patch(
            route('tasks.changeState'),
            {
                id: task.id,
                state: state === 'open' ? 'closed' : 'open',
            },
            {
                preserveScroll: true,
                onSuccess: () => refreshTaskLists(),
            },
        );
    }

    function deleteTask(task: Task) {
        router.delete(route('tasks.destroy', task.id), {
            preserveScroll: true,
            onSuccess: () => {
                if (taskEditor.drawerTaskId === task.id) {
                    taskEditor.closeDrawer();
                }
                refreshTaskLists();
            },
        });
    }
</script>

{#if isExpandedInline}
    <TaskInlineEditor {task} />
{:else if isOpen}
    <!-- svelte-ignore a11y_no_noninteractive_element_interactions, a11y_click_events_have_key_events -->
    <li
        data-task-row
        onclick={handleRowClick}
        ondragstart={(event) => setDragEventData(event, { type: task.type, id: task.id })}
        draggable="true"
        class={join(
            '-mx-3 flex min-h-11 items-center gap-x-2 rounded-lg px-3 select-none md:py-1',
            isInDrawer ? 'bg-neutral-900/4 dark:bg-white/6' : 'hover:bg-neutral-100 dark:hover:bg-neutral-800',
            task.parentListTitle ? 'py-1' : '',
        )}
    >
        <div class="min-w-0 grow">
            {#if task.parentListTitle}
                <div class="mb-0.5 text-xs font-semibold tracking-wide text-neutral-600 md:mb-1 dark:text-neutral-400">
                    {task.parentListTitle}
                </div>
            {/if}

            <div class="flex items-center">
                <Checkbox onchange={() => changeState(task)} onclick={(e) => e.stopPropagation()} class="isolate" />
                {#if plannedFor && today >= plannedFor}
                    <Star class="-mr-1 ml-2 size-4 shrink-0 text-amber-500 dark:text-amber-400" />
                {:else if plannedFor && today < plannedFor}
                    <div
                        class="ml-2 shrink-0 rounded-sm bg-neutral-200 px-1.5 py-0.5 text-xs whitespace-nowrap dark:bg-neutral-700 dark:text-neutral-50"
                    >
                        {task.plannedForLabel}
                    </div>
                {/if}

                <div class="ml-2 min-w-0 dark:text-neutral-50">
                    {task.title}
                </div>

                {#if hasChecklist || task.notes}
                    <div class="ml-1.5 flex shrink-0 items-center gap-x-0.5">
                        {#if hasChecklist}
                            <ListBullet class="size-3.5 text-neutral-600 dark:text-neutral-400" />
                        {/if}
                        {#if task.notes}
                            <DocumentText class="size-3.5 text-neutral-600 dark:text-neutral-400" />
                        {/if}
                    </div>
                {/if}
            </div>
        </div>

        {#if deadline}
            <div class="ml-auto flex shrink-0 items-center">
                <div
                    class={join(
                        'flex items-center gap-x-2 text-xs whitespace-nowrap',
                        today >= deadline
                            ? 'text-red-600 dark:text-red-500'
                            : datePlusTwo >= deadline
                              ? 'text-orange-700 dark:text-amber-500'
                              : 'text-neutral-900 dark:text-neutral-50',
                    )}
                >
                    <Flag class="size-3.5 shrink-0" />
                    <p class="flex-none">
                        {task.deadlineLabel}
                    </p>
                </div>
            </div>
        {/if}
    </li>
{:else}
    <li
        class={join(
            '-mx-3 flex min-h-11 items-center rounded-lg px-3 select-none md:py-1',
            isInDrawer ? 'bg-neutral-900/4 dark:bg-white/6' : 'hover:bg-neutral-100 dark:hover:bg-neutral-800',
            task.parentListTitle ? 'py-1' : '',
        )}
    >
        <div>
            {#if task.parentListTitle}
                <div class="mb-0.5 text-xs font-semibold tracking-wide text-neutral-600 md:mb-1 dark:text-neutral-400">
                    {task.parentListTitle}
                </div>
            {/if}
            <div class="flex items-center">
                <Checkbox onchange={() => changeState(task)} checked={!isOpen} />
                <div class={join('ml-2', markClosed ? 'text-neutral-500' : '')}>
                    {task.title}
                </div>
            </div>
        </div>

        <Button plain popovertarget={`${uniqueId}-options`} class="ml-auto">
            <EllipsisHorizontal />
        </Button>

        <Dropdown id={`${uniqueId}-options`}>
            <DropdownItem onclick={() => deleteTask(task)} color="danger">
                <Trash /> Delete
            </DropdownItem>
        </Dropdown>
    </li>
{/if}
