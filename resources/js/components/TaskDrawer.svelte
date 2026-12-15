<script lang="ts">
    import { onDestroy, onMount } from 'svelte';
    import { page, router } from '@inertiajs/svelte';
    import type { Task, TaskList } from '@/types';
    import type { PersistOptions } from '@/stores/taskDraft.svelte';
    import { TaskDraft } from '@/stores/taskDraft.svelte';
    import { taskEditor } from '@/stores/taskEditor.svelte';
    import { dispatchCustomEvent, refreshTaskLists } from '@/utils';
    import { autosize } from '@/utils/autosize';
    import { backgroundRequest } from '@/utils/backgroundSave';
    import { Model } from '@/enums';
    import TaskChecklist from '@/components/TaskChecklist.svelte';
    import Checkbox from '@/components/solior/Checkbox.svelte';
    import DateChip from '@/components/solior/DateChip.svelte';
    import Dropdown from '@/components/solior/Dropdown.svelte';
    import DropdownItem from '@/components/solior/DropdownItem.svelte';
    import CopyForMcpItem from '@/components/CopyForMcpItem.svelte';
    import ChevronRight from '@/icons/16/solid/ChevronRight.svelte';
    import ChevronUpDown from '@/icons/16/solid/ChevronUpDown.svelte';
    import EllipsisHorizontal from '@/icons/16/solid/EllipsisHorizontal.svelte';
    import XMark from '@/icons/16/solid/XMark.svelte';
    import Trash from '@/icons/16/solid/Trash.svelte';
    import FolderArrowDown from '@/icons/16/solid/FolderArrowDown.svelte';

    let { task }: { task: Task } = $props();

    const uniqueId = $props.id();
    let sheetDialog = $state<HTMLDialogElement | null>(null);
    let isDesktop = $state(typeof window !== 'undefined' ? window.matchMedia('(min-width: 768px)').matches : true);

    let isClosed = $state(false);
    let moveListenerController: AbortController | null = null;

    const draft = new TaskDraft({
        getParentList: () => ({
            parentListId: task.parentListId,
            parentListType: task.parentListType,
        }),
        onPersist: (options) => persist(undefined, options),
    });

    const taskLists: TaskList[] = $derived((page.props.taskLists as TaskList[] | undefined) ?? []);

    $effect(() => {
        draft.syncFromTask(task);
    });

    $effect(() => {
        isClosed = task.state === 'closed';
    });

    $effect(() => {
        if (!isDesktop && sheetDialog && !sheetDialog.open) {
            sheetDialog.showModal();
        }
    });

    const listTitle = $derived(task.listTitle ?? null);
    const groupTitle = $derived(task.groupTitle ?? null);
    const phonePathLabel = $derived(groupTitle ?? listTitle ?? 'Inbox');

    function persist(
        overrides?: { parentListId?: number | null; parentListType?: string | null },
        options?: PersistOptions & { reloadLists?: boolean },
    ) {
        draft.clearSaveTimer();

        if (!draft.canPersist) {
            return;
        }

        draft.dirty = false;
        const payload = draft.buildPayload(overrides);

        taskEditor.syncDrawerTask({
            ...task,
            title: payload.title,
            plannedFor: payload.plannedFor,
            deadline: payload.deadline,
            notes: payload.notes,
            checklist: payload.checklist.length ? payload.checklist : null,
            parentListId: payload.parentListId,
            parentListType: payload.parentListType,
        });

        if (options?.background) {
            backgroundRequest('PATCH', route('tasks.update', task.id), payload);
            return;
        }

        router.patch(route('tasks.update', task.id), payload, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                if (options?.reloadLists) {
                    refreshTaskLists();
                }
                options?.onSuccess?.();
            },
        });
    }

    function sendChangeState(taskId: number, nextState: 'open' | 'closed') {
        router.patch(
            route('tasks.changeState'),
            {
                id: taskId,
                state: nextState,
            },
            {
                preserveScroll: true,
                onSuccess: () => refreshTaskLists(),
            },
        );
    }

    function handleStateToggle() {
        if (draft.commitPendingNewItem()) {
            draft.dirty = true;
        }

        const taskId = task.id;
        const nextState = isClosed ? 'open' : 'closed';
        isClosed = !isClosed;
        taskEditor.syncDrawerTask({ ...task, state: nextState });

        if (draft.dirty && draft.canPersist) {
            persist(undefined, { onSuccess: () => sendChangeState(taskId, nextState) });
            return;
        }

        draft.clearSaveTimer();
        sendChangeState(taskId, nextState);
    }

    function handleAddItemBlur(event: FocusEvent) {
        if (!draft.commitPendingNewItem()) {
            return;
        }

        draft.dirty = true;
        const nextTarget = event.relatedTarget as HTMLElement | null;
        if (draft.canPersist && nextTarget?.closest('a[href], button')) {
            persist(undefined, { background: true });
        } else if (draft.canPersist) {
            persist();
        }
    }

    function handleMoveTask() {
        moveListenerController?.abort();
        moveListenerController = new AbortController();

        const selectedId = task.taskListId ?? (task.parentListType === Model.TaskList && task.parentListId ? Number(task.parentListId) : null);

        dispatchCustomEvent('taskLists.select', {
            selected: selectedId,
            options: {
                modalTitle: 'Move to',
                submitButtonTitle: 'Move',
                showDeselectButton: true,
            },
        });

        window.addEventListener(
            'taskLists.closed',
            () => {
                moveListenerController?.abort();
            },
            { once: true, signal: moveListenerController.signal },
        );

        window.addEventListener(
            'taskLists.selected',
            (e) => {
                const targetListId = e.detail ?? null;
                const targetList = targetListId ? taskLists.find((l) => l.id === targetListId) : null;

                taskEditor.syncDrawerTask({
                    ...task,
                    parentListId: targetListId,
                    parentListType: targetListId ? Model.TaskList : null,
                    listTitle: targetList?.title ?? null,
                    groupTitle: null,
                    taskListId: targetListId,
                });

                persist(
                    {
                        parentListId: targetListId,
                        parentListType: targetListId ? Model.TaskList : null,
                    },
                    { reloadLists: true },
                );
            },
            { once: true, signal: moveListenerController.signal },
        );
    }

    function handleDeleteTask() {
        draft.clearSaveTimer();
        draft.dirty = false;

        router.delete(route('tasks.destroy', task.id), {
            preserveScroll: true,
            onSuccess: () => {
                refreshTaskLists();
                taskEditor.closeDrawer();
            },
        });
    }

    function handleClose() {
        taskEditor.closeDrawer();
    }

    function handleSheetClick(event: MouseEvent) {
        if (event.target === sheetDialog) {
            handleClose();
        }
    }

    function handleSheetCancel(event: Event) {
        event.preventDefault();
        handleClose();
    }

    onMount(() => {
        taskEditor.registerDrawerFlush(draft.flush);

        const mq = window.matchMedia('(min-width: 768px)');
        const onChange = (e: MediaQueryListEvent) => {
            isDesktop = e.matches;
        };
        mq.addEventListener('change', onChange);

        return () => {
            mq.removeEventListener('change', onChange);
        };
    });

    onDestroy(() => {
        draft.clearSaveTimer();
        moveListenerController?.abort();
        taskEditor.registerDrawerFlush(null);
    });
</script>

{#snippet drawerContent()}
    <div class={['flex shrink-0 items-center justify-between gap-2', isDesktop ? 'h-15 pr-4 pl-6' : 'h-14 pr-3.5 pl-3']}>
        <button
            type="button"
            onclick={handleMoveTask}
            class="flex h-7 min-w-0 items-center gap-1.5 rounded-md px-2 text-[13px]/4 text-neutral-600 transition-colors hover:bg-neutral-900/4 hover:text-neutral-900 focus-visible:focus-outline focus-visible:outline-neutral-600 dark:text-neutral-400 dark:hover:bg-white/6 dark:hover:text-neutral-100 dark:focus-visible:outline-neutral-400"
        >
            {#if isDesktop}
                {#if listTitle && groupTitle}
                    <span class="truncate">{listTitle}</span>
                    <ChevronRight class="size-3 shrink-0 text-neutral-400 dark:text-neutral-500" />
                    <span class="truncate">{groupTitle}</span>
                {:else}
                    <span class="truncate">{listTitle ?? 'Inbox'}</span>
                {/if}
            {:else}
                <span class="truncate">{phonePathLabel}</span>
            {/if}

            <ChevronUpDown class="size-3.5 shrink-0 text-neutral-500 dark:text-neutral-400" />
        </button>

        <div class={['flex items-center', isDesktop ? 'gap-0.5' : 'gap-3']}>
            <button
                type="button"
                popovertarget={`${uniqueId}-task-drawer-options`}
                aria-label="Task actions"
                class="flex size-8 shrink-0 items-center justify-center rounded-md text-neutral-700 transition-colors hover:bg-neutral-900/4 hover:text-neutral-900 focus-visible:focus-outline focus-visible:outline-neutral-600 dark:text-neutral-300 dark:hover:bg-white/6 dark:hover:text-white dark:focus-visible:outline-neutral-400"
            >
                <EllipsisHorizontal class="size-4" />
            </button>

            <Dropdown id={`${uniqueId}-task-drawer-options`} position="bottom-end">
                <DropdownItem onclick={handleMoveTask}>
                    <FolderArrowDown />
                    Move to…
                </DropdownItem>
                <CopyForMcpItem item={{ ...task, title: draft.title || task.title }} />
                <DropdownItem onclick={handleDeleteTask} color="danger">
                    <Trash />
                    Delete task
                </DropdownItem>
            </Dropdown>

            <button
                type="button"
                onclick={handleClose}
                aria-label="Close"
                class="flex size-8 shrink-0 items-center justify-center rounded-md text-neutral-600 transition-colors hover:bg-neutral-900/4 hover:text-neutral-900 focus-visible:focus-outline focus-visible:outline-neutral-600 dark:text-neutral-400 dark:hover:bg-white/6 dark:hover:text-white dark:focus-visible:outline-neutral-400"
            >
                <XMark class="size-4" />
            </button>
        </div>
    </div>

    <div class={['flex flex-1 flex-col gap-5 overflow-y-auto pb-8', isDesktop ? 'px-8 pt-3' : 'px-5 pt-2']}>
        <div class="flex items-start gap-3">
            <div class="flex h-7.5 w-4.5 shrink-0 items-center">
                <Checkbox checked={isClosed} onchange={handleStateToggle} aria-label="Complete task" />
            </div>

            <textarea
                bind:value={draft.title}
                use:autosize={draft.title}
                rows="1"
                placeholder="Task title"
                aria-label="Task title"
                oninput={draft.scheduleSave}
                onkeydown={draft.handleTitleKeydown}
                class="grow resize-none bg-transparent text-[22px]/7.5 font-medium tracking-[-0.01em] text-neutral-900 placeholder:text-neutral-400 focus:outline-none dark:text-neutral-50 dark:placeholder:text-neutral-500"
            ></textarea>
        </div>

        <div class="flex flex-wrap gap-1.5">
            <DateChip kind="planned" value={draft.plannedFor} onchange={draft.handlePlannedChange} />
            <DateChip kind="deadline" value={draft.deadline} onchange={draft.handleDeadlineChange} />
        </div>

        <div class="pt-1">
            <textarea
                bind:value={draft.notes}
                use:autosize={draft.notes}
                rows="1"
                placeholder="Notes"
                aria-label="Notes"
                oninput={draft.scheduleSave}
                class="w-full resize-none bg-transparent text-[15px]/6 text-neutral-700 placeholder:text-neutral-400 focus:outline-none dark:text-neutral-300 dark:placeholder:text-neutral-500"
            ></textarea>
        </div>

        <TaskChecklist
            bind:items={draft.checklist}
            bind:newItemTitle={draft.newItemTitle}
            ontoggle={draft.handleChecklistToggle}
            ondelete={draft.handleChecklistDelete}
            oninput={draft.scheduleSave}
            oncommit={draft.commitNewItem}
            onaddblur={handleAddItemBlur}
        />
    </div>
{/snippet}

{#if isDesktop}
    <aside
        aria-label="Task details"
        class="sticky top-0 flex h-screen w-105 shrink-0 flex-col border-l border-neutral-900/10 bg-white dark:border-white/10 dark:bg-neutral-950"
    >
        {@render drawerContent()}
    </aside>
{:else}
    <dialog
        bind:this={sheetDialog}
        onclick={handleSheetClick}
        oncancel={handleSheetCancel}
        aria-label="Task details"
        class="m-0 mt-auto h-[calc(100dvh-7.5rem)] max-h-[calc(100dvh-7.5rem)] w-full max-w-none overflow-hidden rounded-t-3xl rounded-b-none bg-white pt-2.5 text-neutral-900 backdrop:bg-neutral-950/25 dark:bg-neutral-950 dark:text-neutral-50 dark:backdrop:bg-neutral-950/50"
    >
        <div class="flex h-full flex-col">
            {@render drawerContent()}
        </div>
    </dialog>
{/if}
