import type { Task } from '@/types';

export interface DraftTarget {
    parentListId: number | null;
    parentListType: string;
    listTitle?: string | null;
    groupTitle?: string | null;
    taskListId?: number | null;
}

export interface FlushOptions {
    background?: boolean;
}

type FlushHandler = (options?: FlushOptions) => void;

class TaskEditorStore {
    openTaskId = $state<number | null>(null);
    drawerTaskId = $state<number | null>(null);
    drawerTask = $state<Task | null>(null);
    draftTarget = $state<DraftTarget | null>(null);
    draftPersistedId = $state<number | null>(null);
    draftKey = $state(0);

    private inlineFlush: FlushHandler | null = null;
    private drawerFlush: FlushHandler | null = null;

    registerInlineFlush(handler: FlushHandler | null) {
        this.inlineFlush = handler;
    }

    registerDrawerFlush(handler: FlushHandler | null) {
        this.drawerFlush = handler;
    }

    flushAll(options?: FlushOptions) {
        this.inlineFlush?.(options);
        this.drawerFlush?.(options);
    }

    openInline(task: Task) {
        if (this.drawerTaskId !== null) {
            if (this.drawerTaskId === task.id) {
                return;
            }

            this.drawerFlush?.();
            this.drawerTaskId = task.id;
            this.drawerTask = task;
            this.openTaskId = null;
            this.draftTarget = null;
            this.draftPersistedId = null;
            return;
        }

        if (this.openTaskId === task.id) {
            return;
        }

        this.inlineFlush?.();
        this.draftTarget = null;
        this.draftPersistedId = null;
        this.openTaskId = task.id;
    }

    startCreate(target: DraftTarget) {
        this.flushAll();
        this.drawerTaskId = null;
        this.drawerTask = null;
        this.openTaskId = null;
        this.draftPersistedId = null;
        this.draftTarget = target;
        this.draftKey++;
    }

    markDraftPersisted(taskId: number) {
        if (this.draftTarget !== null) {
            this.draftPersistedId = taskId;
        }
    }

    openDrawer(task: Task, options?: { skipInlineFlush?: boolean }) {
        if (!options?.skipInlineFlush) {
            this.inlineFlush?.();
        }
        this.openTaskId = null;
        this.draftTarget = null;
        this.draftPersistedId = null;
        this.drawerTaskId = task.id;
        this.drawerTask = task;
    }

    syncDrawerTask(task: Task) {
        if (this.drawerTaskId === task.id) {
            this.drawerTask = task;
        }
    }

    closeInline(options?: FlushOptions) {
        this.inlineFlush?.(options);
        this.openTaskId = null;
        this.draftTarget = null;
        this.draftPersistedId = null;
    }

    closeDrawer(options?: FlushOptions) {
        this.drawerFlush?.(options);
        this.drawerTaskId = null;
        this.drawerTask = null;
    }

    resetAll() {
        this.inlineFlush = null;
        this.drawerFlush = null;
        this.openTaskId = null;
        this.drawerTaskId = null;
        this.drawerTask = null;
        this.draftTarget = null;
        this.draftPersistedId = null;
    }

    isDraftIn(parentListId: number | null, parentListType: string): boolean {
        if (!this.draftTarget) {
            return false;
        }

        return this.draftTarget.parentListId === parentListId && this.draftTarget.parentListType === parentListType;
    }
}

export const taskEditor = new TaskEditorStore();
