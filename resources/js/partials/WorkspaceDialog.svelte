<script lang="ts">
    import { page, router, useForm } from '@inertiajs/svelte';
    import Dialog from '@/components/solior/Dialog.svelte';
    import DialogFooter from '@/components/solior/DialogFooter.svelte';
    import Button from '@/components/solior/Button.svelte';
    import FieldGroup from '@/components/solior/FieldGroup.svelte';
    import Field from '@/components/solior/Field.svelte';
    import Label from '@/components/solior/Label.svelte';
    import Input from '@/components/solior/Input.svelte';
    import Trash from '@/icons/16/solid/Trash.svelte';
    import type { Workspace } from '@/types';

    let dialog: Dialog;
    let isEditing = $state(false);
    let confirmingDelete = $state(false);
    let deleting = $state(false);
    let workspace = $state<Workspace | null>(null);

    let workspaces: Workspace[] = $derived((page.props.workspaces as Workspace[] | undefined) ?? []);
    let canDelete = $derived(isEditing && workspace !== null && workspaces.length > 1);

    const form = useForm<{
        title: string;
    }>({
        title: '',
    });

    function handleCreateWorkspace() {
        isEditing = false;
        confirmingDelete = false;
        workspace = null;
        form.resetAndClearErrors();

        dialog.show();
    }

    function handleEditWorkspace(workspaceToEdit: Workspace) {
        form.title = workspaceToEdit.title;
        form.clearErrors();

        isEditing = true;
        confirmingDelete = false;
        workspace = workspaceToEdit;

        dialog.show();
    }

    function handleSubmit(e: Event) {
        e.preventDefault();

        if (isEditing && workspace) {
            form.patch(route('workspaces.update', workspace.id), {
                onSuccess: () => {
                    router.flushAll();
                    reset();
                },
            });

            return;
        }

        form.post(route('workspaces.store'), {
            onSuccess: () => {
                router.flushAll();
                reset();
            },
        });
    }

    function handleDelete() {
        if (!workspace || deleting) {
            return;
        }

        deleting = true;

        router.flushAll();
        router.delete(route('workspaces.destroy', workspace.id), {
            onFinish: () => {
                deleting = false;
            },
            onSuccess: () => {
                reset();
            },
        });
    }

    function formatCount(count: number, singular: string, plural: string): string {
        return `${count} ${count === 1 ? singular : plural}`;
    }

    function reset() {
        dialog.hide();

        form.resetAndClearErrors();
        isEditing = false;
        confirmingDelete = false;
        deleting = false;
        workspace = null;
    }
</script>

<svelte:window onworkspaces.create={handleCreateWorkspace} onworkspaces.edit={(e) => handleEditWorkspace(e.detail)} />

<Dialog bind:this={dialog} title={confirmingDelete ? 'Delete Workspace' : isEditing ? 'Edit Workspace' : 'New Workspace'} cancel={reset}>
    {#if confirmingDelete && workspace}
        <p class="text-sm leading-6 text-neutral-700 dark:text-neutral-300">
            {#if workspace.taskListsCount > 0 || workspace.tasksCount > 0}
                Deleting <span class="font-semibold text-neutral-950 dark:text-white">{workspace.title}</span> will permanently remove
                <span class="font-semibold text-neutral-950 dark:text-white">
                    {formatCount(workspace.taskListsCount, 'list', 'lists')}
                </span>
                and
                <span class="font-semibold text-neutral-950 dark:text-white">
                    {formatCount(workspace.tasksCount, 'task', 'tasks')}
                </span>. This cannot be undone.
            {:else}
                Are you sure you want to delete
                <span class="font-semibold text-neutral-950 dark:text-white">{workspace.title}</span>? This cannot be undone.
            {/if}
        </p>

        <DialogFooter>
            <Button plain onclick={() => (confirmingDelete = false)} disabled={deleting}>Cancel</Button>
            <Button
                onclick={handleDelete}
                disabled={deleting}
                class="border-transparent! bg-red-600! text-white! hover:bg-red-500! dark:bg-red-600! dark:hover:bg-red-500!"
            >
                Delete Workspace
            </Button>
        </DialogFooter>
    {:else}
        <form onsubmit={handleSubmit}>
            <FieldGroup>
                <Field id="workspace-title">
                    <Label>Title</Label>
                    <Input type="text" bind:value={form.title} required placeholder="Workspace title" invalid={!!form.errors.title} />
                    {form.errors.title && form.errors.title}
                </Field>
            </FieldGroup>

            <DialogFooter>
                {#if canDelete}
                    <Button
                        plain
                        onclick={() => (confirmingDelete = true)}
                        class="mr-auto text-red-600 hover:text-red-700 dark:text-red-400 icon:text-red-600 hover:icon:text-red-700 dark:icon:text-red-400"
                    >
                        <Trash /> Delete
                    </Button>
                {/if}
                <Button type="submit" disabled={form.processing}>{isEditing ? 'Save' : 'Create'}</Button>
            </DialogFooter>
        </form>
    {/if}
</Dialog>
