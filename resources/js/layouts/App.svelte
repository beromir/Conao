<script lang="ts">
    import { onDestroy, type Snippet } from 'svelte';
    import { page } from '@inertiajs/svelte';
    import { dispatchCustomEvent } from '@/utils';
    import TaskListDialog from '@/partials/TaskListDialog.svelte';
    import TaskListSelectDialog from '@/partials/TaskListSelectDialog.svelte';
    import TaskListGroupDialog from '@/partials/TaskListGroupDialog.svelte';
    import WorkspaceDialog from '@/partials/WorkspaceDialog.svelte';
    import DropTarget from '@/components/solior/DropTarget.svelte';
    import { checkDropItemType } from '@/events/moveEvent';
    import { Model } from '@/enums';
    import Bars3 from '@/icons/24/solid/Bars3.svelte';
    import Menu from '@/layouts/partials/Menu.svelte';
    import Drawer from '@/components/solior/Drawer.svelte';
    import TaskDrawer from '@/components/TaskDrawer.svelte';
    import { taskEditor } from '@/stores/taskEditor.svelte';
    import type { Task, TaskListGroup, Workspace } from '@/types';

    let { title, children }: { title: string; children: Snippet } = $props();

    let mobileMenu: Drawer;
    let lastPath: string | null = null;
    let lastWorkspaceId: number | null = null;

    const currentPath = $derived(page.url.split('?')[0]);
    const currentWorkspaceId = $derived((page.props.currentWorkspace as Workspace | null)?.id ?? null);

    $effect(() => {
        if (lastWorkspaceId !== null && currentWorkspaceId !== lastWorkspaceId) {
            taskEditor.resetAll();
        }
        lastWorkspaceId = currentWorkspaceId;
    });

    $effect(() => {
        if (lastPath !== null && lastPath !== currentPath) {
            taskEditor.closeInline({ background: true });

            if (!window.matchMedia('(min-width: 768px)').matches) {
                taskEditor.closeDrawer({ background: true });
            }
        }
        lastPath = currentPath;
    });

    onDestroy(() => {
        taskEditor.resetAll();
    });

    $effect(() => {
        const drawerId = taskEditor.drawerTaskId;
        if (drawerId === null) {
            return;
        }

        const directTasks = (page.props.tasks as Task[] | undefined) ?? [];
        const groups = (page.props.taskListGroups as TaskListGroup[] | undefined) ?? [];

        const found = directTasks.find((t) => t.id === drawerId) ?? groups.flatMap((g) => g.tasks ?? []).find((t) => t.id === drawerId);

        if (found) {
            taskEditor.syncDrawerTask(found);
        }
    });

    function handleMobileMenuButtonClick(): void {
        mobileMenu.open ? mobileMenu.hide() : mobileMenu.show();
    }
</script>

<svelte:head>
    <title>{title} | {page.props.appName}</title>
</svelte:head>

<div class="flex min-h-screen">
    <div class="hidden w-2xs shrink-0 border-r border-neutral-900/10 bg-neutral-100 md:block dark:border-white/10 dark:bg-neutral-950">
        <Menu />
    </div>

    <DropTarget
        accept={(event) => checkDropItemType(event, Model.Task)}
        drop={(event) => dispatchCustomEvent('tasks.move', event)}
        role="main"
        class="min-w-0 grow py-6 md:py-16"
    >
        {@render children?.()}
    </DropTarget>

    {#if taskEditor.drawerTask}
        <TaskDrawer task={taskEditor.drawerTask} />
    {/if}
</div>

<button
    type="button"
    onclick={handleMobileMenuButtonClick}
    aria-label="Open mobile menu"
    class="fixed bottom-12 left-1/2 flex w-54 -translate-x-1/2 justify-center rounded-full bg-white/80 px-4 py-2 ring ring-neutral-200 backdrop-blur-lg md:hidden dark:bg-neutral-950/80 dark:ring-neutral-700/60"
>
    <Bars3 class="size-7" />
</button>

<Drawer bind:this={mobileMenu} class="md:hidden"><Menu /></Drawer>

<TaskListDialog />
<TaskListGroupDialog />
<TaskListSelectDialog />
<WorkspaceDialog />
