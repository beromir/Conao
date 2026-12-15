<script module>
    import App from '@/layouts/App.svelte';

    export const layout = (h, page) => {
        return h(App, { title: 'Inbox' }, [page]);
    };
</script>

<script lang="ts">
    import TaskList from '@/components/TaskList.svelte';
    import type { Task } from '@/types';
    import Header from '@/components/solior/Header.svelte';
    import Main from '@/layouts/partials/Main.svelte';
    import Button from '@/components/solior/Button.svelte';
    import Plus from '@/icons/16/solid/Plus.svelte';
    import { taskEditor } from '@/stores/taskEditor.svelte';

    let { tasks }: { tasks: Task[] } = $props();
</script>

<Header heading="Inbox">
    <Button
        plain
        data-new-task-trigger
        aria-label="New task"
        onclick={() =>
            taskEditor.startCreate({
                parentListId: null,
                parentListType: '',
                listTitle: null,
                groupTitle: null,
                taskListId: null,
            })}
        class="-my-1 -mr-1.5 gap-x-2 md:px-3"
    >
        <Plus class="size-4.5 md:size-3.5" />
        <span class="hidden md:inline">New task</span>
    </Button>
</Header>

<Main>
    <TaskList {tasks} showCompletedTasks={true} />
</Main>
