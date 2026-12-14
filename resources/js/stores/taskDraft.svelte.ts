import type { FlushOptions } from '@/stores/taskEditor.svelte';
import type { ChecklistTask, Task } from '@/types';

export interface ParentListRef {
    parentListId: number | string | null | undefined;
    parentListType: string | null | undefined;
}

export interface TaskDraftPayload {
    title: string;
    plannedFor: string | null;
    deadline: string | null;
    notes: string | null;
    checklist: ChecklistTask[];
    parentListId: number | null;
    parentListType: string | null;
}

export interface PersistOptions {
    background?: boolean;
    onSuccess?: () => void;
}

export class TaskDraft {
    title = $state('');
    plannedFor = $state('');
    deadline = $state('');
    notes = $state('');
    checklist = $state<ChecklistTask[]>([]);
    newItemTitle = $state('');
    dirty = $state(false);

    canPersist = $derived(this.title.trim().length >= 2);

    private saveTimer: ReturnType<typeof setTimeout> | null = null;
    private syncedTaskId: number | null = null;
    private readonly getParentList: () => ParentListRef;
    private readonly onPersist: (options?: PersistOptions) => void;

    constructor(options: { getParentList: () => ParentListRef; onPersist: (options?: PersistOptions) => void }) {
        this.getParentList = options.getParentList;
        this.onPersist = options.onPersist;
    }

    syncFromTask(task: Task | null) {
        if (task && task.id !== this.syncedTaskId) {
            this.syncedTaskId = task.id;
            this.title = task.title;
            this.plannedFor = task.plannedFor ?? '';
            this.deadline = task.deadline ?? '';
            this.notes = task.notes ?? '';
            this.checklist = (task.checklist ?? []).map((item) => ({ ...item }));
            this.dirty = false;
        }
    }

    buildPayload(overrides?: { parentListId?: number | null; parentListType?: string | null }): TaskDraftPayload {
        const sanitizedChecklist = this.checklist.map((item) => ({ ...item, title: item.title.trim() })).filter((item) => item.title.length > 0);
        const parent = this.getParentList();

        return {
            title: this.title.trim(),
            plannedFor: this.plannedFor || null,
            deadline: this.deadline || null,
            notes: this.notes || null,
            checklist: sanitizedChecklist,
            parentListId:
                overrides && 'parentListId' in overrides
                    ? (overrides.parentListId ?? null)
                    : parent.parentListId
                      ? Number(parent.parentListId)
                      : null,
            parentListType: overrides && 'parentListType' in overrides ? (overrides.parentListType ?? null) : parent.parentListType || null,
        };
    }

    clearSaveTimer = () => {
        if (this.saveTimer) {
            clearTimeout(this.saveTimer);
            this.saveTimer = null;
        }
    };

    commitPendingNewItem(): boolean {
        const trimmed = this.newItemTitle.trim();
        if (!trimmed) {
            return false;
        }

        this.checklist = [
            ...this.checklist,
            {
                id: crypto.randomUUID(),
                title: trimmed,
                state: 'open',
            },
        ];
        this.newItemTitle = '';
        return true;
    }

    scheduleSave = () => {
        this.dirty = true;
        this.clearSaveTimer();

        if (!this.canPersist) {
            return;
        }

        this.saveTimer = setTimeout(() => {
            this.onPersist();
        }, 400);
    };

    flush = (options?: FlushOptions) => {
        if (this.commitPendingNewItem()) {
            this.dirty = true;
        }

        if (this.dirty && this.canPersist) {
            this.onPersist({ background: options?.background });
        } else {
            this.clearSaveTimer();
        }
    };

    handlePlannedChange = (nextValue: string) => {
        this.plannedFor = nextValue;
        this.dirty = true;
        if (this.canPersist) {
            this.onPersist();
        }
    };

    handleDeadlineChange = (nextValue: string) => {
        this.deadline = nextValue;
        this.dirty = true;
        if (this.canPersist) {
            this.onPersist();
        }
    };

    handleChecklistToggle = (id: string) => {
        this.checklist = this.checklist.map((item) => (item.id === id ? { ...item, state: item.state === 'open' ? 'closed' : 'open' } : item));
        this.dirty = true;
        if (this.canPersist) {
            this.onPersist();
        }
    };

    handleChecklistDelete = (id: string) => {
        this.checklist = this.checklist.filter((item) => item.id !== id);
        this.dirty = true;
        if (this.canPersist) {
            this.onPersist();
        }
    };

    commitNewItem = () => {
        if (this.commitPendingNewItem()) {
            this.dirty = true;
            if (this.canPersist) {
                this.onPersist();
            }
        }
    };

    handleTitleKeydown = (event: KeyboardEvent) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            if (this.canPersist) {
                this.onPersist();
            }
        }
    };
}
