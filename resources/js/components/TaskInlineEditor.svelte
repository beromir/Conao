<script lang="ts">
    import { onDestroy, onMount, tick } from 'svelte';
    import { router } from '@inertiajs/svelte';
    import type { Task } from '@/types';
    import type { PersistOptions } from '@/stores/taskDraft.svelte';
    import { TaskDraft } from '@/stores/taskDraft.svelte';
    import type { DraftTarget } from '@/stores/taskEditor.svelte';
    import { taskEditor } from '@/stores/taskEditor.svelte';
    import { refreshTaskLists } from '@/utils';
    import { autosize } from '@/utils/autosize';
    import { backgroundRequest } from '@/utils/backgroundSave';
    import { Model } from '@/enums';
    import TaskChecklist from '@/components/TaskChecklist.svelte';
    import CopyForMcpItem from '@/components/CopyForMcpItem.svelte';
    import Checkbox from '@/components/solior/Checkbox.svelte';
    import DateChip from '@/components/solior/DateChip.svelte';
    import Dropdown from '@/components/solior/Dropdown.svelte';
    import DropdownItem from '@/components/solior/DropdownItem.svelte';
    import ArrowUpRight from '@/icons/16/solid/ArrowUpRight.svelte';
    import EllipsisHorizontal from '@/icons/16/solid/EllipsisHorizontal.svelte';
    import Trash from '@/icons/16/solid/Trash.svelte';

    let {
        task = null,
        draftTarget = null,
    }: {
        task?: Task | null;
        draftTarget?: DraftTarget | null;
    } = $props();

    const uniqueId = $props.id();

    let editorEl: HTMLDivElement;
    let titleEl: HTMLTextAreaElement;

    let creating = $state(false);
    let persistedTaskId = $state<number | null>(null);
    let pendingExpand = false;
    let destroyed = false;

    const draft = new TaskDraft({
        getParentList: () => ({
            parentListId: task ? task.parentListId : (draftTarget?.parentListId ?? null),
            parentListType: task ? task.parentListType : (draftTarget?.parentListType ?? ''),
        }),
        onPersist: (options) => persist(options),
    });

    $effect(() => {
        draft.syncFromTask(task);
    });

    const effectiveTaskId = $derived(task?.id ?? persistedTaskId);
    const isUnsavedDraft = $derived(effectiveTaskId === null);

    function buildTaskSnapshot(id: number): Task {
        const payload = draft.buildPayload();

        return {
            id,
            type: Model.Task,
            title: payload.title || task?.title || '',
            state: task?.state ?? 'open',
            plannedFor: payload.plannedFor,
            deadline: payload.deadline,
            plannedForLabel: task?.plannedForLabel ?? '',
            deadlineLabel: task?.deadlineLabel ?? '',
            checklist: payload.checklist.length ? payload.checklist : null,
            notes: payload.notes,
            parentListId: payload.parentListId,
            parentListType: payload.parentListType,
            listTitle: task?.listTitle ?? draftTarget?.listTitle ?? null,
            groupTitle: task?.groupTitle ?? draftTarget?.groupTitle ?? null,
            taskListId: task?.taskListId ?? draftTarget?.taskListId ?? null,
        };
    }

    function persist(options?: PersistOptions) {
        draft.clearSaveTimer();

        if (!draft.canPersist) {
            return;
        }

        const payload = draft.buildPayload();

        if (effectiveTaskId === null) {
            if (creating) {
                return;
            }

            creating = true;
            draft.dirty = false;

            if (options?.background) {
                backgroundRequest('POST', route('tasks.store'), payload);
                return;
            }

            router.post(route('tasks.store'), payload, {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (page) => {
                    creating = false;
                    refreshTaskLists();

                    const flash = page.props.flash as { createdTaskId?: number } | undefined;
                    const createdId = flash?.createdTaskId;
                    if (!createdId) {
                        return;
                    }

                    persistedTaskId = createdId;

                    if (destroyed) {
                        if (draft.dirty) {
                            persist({ background: true });
                        }
                        return;
                    }

                    taskEditor.markDraftPersisted(createdId);

                    if (pendingExpand) {
                        pendingExpand = false;
                        draft.flush();
                        taskEditor.openDrawer(buildTaskSnapshot(createdId), { skipInlineFlush: true });
                        return;
                    }

                    if (draft.dirty) {
                        persist();
                    }
                },
                onError: () => {
                    creating = false;
                    pendingExpand = false;
                },
            });

            return;
        }

        draft.dirty = false;

        if (options?.background) {
            backgroundRequest('PATCH', route('tasks.update', effectiveTaskId), payload);
            return;
        }

        router.patch(route('tasks.update', effectiveTaskId), payload, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: options?.onSuccess,
        });
    }

    function sendChangeState(taskId: number) {
        router.patch(
            route('tasks.changeState'),
            {
                id: taskId,
                state: (task?.state ?? 'open') === 'open' ? 'closed' : 'open',
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    refreshTaskLists();
                    taskEditor.closeInline();
                },
            },
        );
    }

    function handleStateToggle() {
        if (effectiveTaskId === null) {
            return;
        }

        if (draft.commitPendingNewItem()) {
            draft.dirty = true;
        }

        const taskId = effectiveTaskId;

        if (draft.dirty && draft.canPersist) {
            persist({ onSuccess: () => sendChangeState(taskId) });
            return;
        }

        draft.clearSaveTimer();
        sendChangeState(taskId);
    }

    function handleAddItemBlur(event: FocusEvent) {
        if (!draft.commitPendingNewItem()) {
            return;
        }

        draft.dirty = true;
        const nextTarget = event.relatedTarget as HTMLElement | null;
        if (draft.canPersist && nextTarget && editorEl?.contains(nextTarget)) {
            persist();
        }
    }

    function handleExpand() {
        if (draft.commitPendingNewItem()) {
            draft.dirty = true;
        }

        if (effectiveTaskId === null) {
            if (!draft.canPersist) {
                titleEl?.focus();
                return;
            }

            pendingExpand = true;
            if (!creating) {
                persist();
            }
            return;
        }

        if (draft.dirty && draft.canPersist) {
            persist();
        }

        taskEditor.openDrawer(buildTaskSnapshot(effectiveTaskId), { skipInlineFlush: true });
    }

    function handleDelete() {
        if (effectiveTaskId === null) {
            return;
        }

        draft.clearSaveTimer();
        draft.dirty = false;

        router.delete(route('tasks.destroy', effectiveTaskId), {
            preserveScroll: true,
            onSuccess: () => {
                refreshTaskLists();
                taskEditor.closeInline();
            },
        });
    }

    function handleTitleKeydown(event: KeyboardEvent) {
        if (event.key !== 'Enter' || event.isComposing) {
            return;
        }

        event.preventDefault();

        if (!draft.canPersist) {
            return;
        }

        if (task === null && draftTarget) {
            taskEditor.startCreate({ ...draftTarget });
            return;
        }

        taskEditor.closeInline();
    }

    function handleDocumentClick(event: MouseEvent) {
        const target = event.target as HTMLElement | null;
        if (!target || !editorEl) {
            return;
        }

        if (editorEl.contains(target)) {
            return;
        }

        if (target.closest('[data-task-row], [data-new-task-trigger], dialog')) {
            return;
        }

        const isInteractiveOutside = Boolean(target.closest('a[href], button'));
        taskEditor.closeInline({ background: isInteractiveOutside });
    }

    function handleDocumentKeydown(event: KeyboardEvent) {
        if (event.key !== 'Escape') {
            return;
        }

        if (editorEl?.querySelector(':popover-open')) {
            return;
        }

        if (document.querySelector('dialog[open]')) {
            return;
        }

        event.preventDefault();
        taskEditor.closeInline();
    }

    onMount(async () => {
        taskEditor.registerInlineFlush(draft.flush);

        document.addEventListener('click', handleDocumentClick);
        document.addEventListener('keydown', handleDocumentKeydown);

        await tick();
        if (task === null) {
            titleEl?.focus();
        }
    });

    onDestroy(() => {
        destroyed = true;
        draft.clearSaveTimer();
        taskEditor.registerInlineFlush(null);
        document.removeEventListener('click', handleDocumentClick);
        document.removeEventListener('keydown', handleDocumentKeydown);
    });
</script>

<li class="-mx-3 pt-1 pb-2.5">
    <div
        bind:this={editorEl}
        data-task-inline-editor
        class="flex flex-col gap-3 rounded-inline-editor border border-neutral-900/10 bg-white px-2.75 pt-2.25 pb-2.5 shadow-inline-editor dark:border-white/10 dark:bg-neutral-800 dark:shadow-inline-editor-dark"
    >
        <div class="flex items-start gap-2">
            <div class="flex h-6 w-4.5 shrink-0 items-center">
                <Checkbox
                    checked={task ? task.state === 'closed' : false}
                    disabled={isUnsavedDraft}
                    onchange={handleStateToggle}
                    aria-label="Complete task"
                />
            </div>

            <textarea
                bind:this={titleEl}
                bind:value={draft.title}
                use:autosize={draft.title}
                rows="1"
                placeholder="Task title"
                aria-label="Task title"
                oninput={draft.scheduleSave}
                onkeydown={handleTitleKeydown}
                class="grow resize-none bg-transparent text-base/6 text-neutral-900 placeholder:text-neutral-400 focus:outline-none dark:text-neutral-50 dark:placeholder:text-neutral-500"
            ></textarea>

            <div class="flex shrink-0 items-center gap-0.5">
                <button
                    type="button"
                    popovertarget={`${uniqueId}-task-inline-options`}
                    disabled={isUnsavedDraft}
                    aria-label="Task actions"
                    title="Task actions"
                    class="flex size-6.5 shrink-0 items-center justify-center rounded-md text-neutral-500 transition-colors hover:bg-neutral-900/4 hover:text-neutral-900 focus-visible:focus-outline focus-visible:outline-neutral-600 disabled:opacity-40 dark:text-neutral-400 dark:hover:bg-white/6 dark:hover:text-white dark:focus-visible:outline-neutral-400"
                >
                    <EllipsisHorizontal class="size-4" />
                </button>

                <Dropdown id={`${uniqueId}-task-inline-options`} position="bottom-end">
                    {#if effectiveTaskId !== null}
                        <CopyForMcpItem item={{ id: effectiveTaskId, type: Model.Task, title: draft.title }} />
                    {/if}
                    <DropdownItem onclick={handleDelete} color="danger">
                        <Trash />
                        Delete task
                    </DropdownItem>
                </Dropdown>

                <button
                    type="button"
                    onclick={handleExpand}
                    disabled={isUnsavedDraft && !draft.canPersist}
                    aria-label="Open in drawer"
                    title="Open in drawer"
                    class="flex size-6.5 shrink-0 items-center justify-center rounded-md text-neutral-500 transition-colors hover:bg-neutral-900/4 hover:text-neutral-900 focus-visible:focus-outline focus-visible:outline-neutral-600 disabled:opacity-40 dark:text-neutral-400 dark:hover:bg-white/6 dark:hover:text-white dark:focus-visible:outline-neutral-400"
                >
                    <ArrowUpRight class="size-4" />
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 pl-6.5">
            <DateChip kind="planned" value={draft.plannedFor} onchange={draft.handlePlannedChange} />
            <DateChip kind="deadline" value={draft.deadline} onchange={draft.handleDeadlineChange} />
        </div>

        <div class="flex pt-0.5 pr-2 pl-6.5">
            <textarea
                bind:value={draft.notes}
                use:autosize={draft.notes}
                rows="1"
                placeholder="Notes"
                aria-label="Notes"
                oninput={draft.scheduleSave}
                class="w-full resize-none bg-transparent text-sm/5.5 text-neutral-700 placeholder:text-neutral-400 focus:outline-none dark:text-neutral-300 dark:placeholder:text-neutral-500"
            ></textarea>
        </div>

        <TaskChecklist
            bind:items={draft.checklist}
            bind:newItemTitle={draft.newItemTitle}
            compact
            ontoggle={draft.handleChecklistToggle}
            ondelete={draft.handleChecklistDelete}
            oninput={draft.scheduleSave}
            oncommit={draft.commitNewItem}
            onaddblur={handleAddItemBlur}
        />
    </div>
</li>
