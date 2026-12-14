import { Model } from '@/enums';

export interface Workspace {
    id: number;
    title: string;
    taskListsCount: number;
    tasksCount: number;
}

export interface McpConnection {
    clientId: string;
    clientName: string;
    workspaceId: number;
    workspaceTitle: string;
    canWrite: boolean;
    authorizedAt: string | null;
}

export interface Task {
    id: number;
    type: Model;
    title: string;
    state: string;
    plannedFor: string | null;
    deadline: string | null;
    plannedForLabel: string;
    deadlineLabel: string;
    checklist: ChecklistTask[] | null;
    notes: string | null;
    parentListId: number | string | null;
    parentListType: string | null;
    parentListTitle?: string | null;
    listTitle?: string | null;
    groupTitle?: string | null;
    taskListId?: number | null;
}

export interface ChecklistTask {
    id: string;
    title: string;
    state: 'open' | 'closed';
}

export interface List {
    id: number;
    type: Model;
}

export interface TaskList {
    id: number;
    type: Model;
    title: string;
    parentTaskListId: number;
    isArchived: boolean;
    tasksCount: number;
}

export interface TaskListGroup {
    id: number;
    type: Model;
    title: string;
    taskListId: number;
    tasks: Task[];
}

export interface DropItem {
    type: Model;
    id: number;
}

export interface DropTarget {
    type: Model;
    id: number;
}

export interface Settings {
    theme?: 'light' | 'dark';
}

export type Theme = 'light' | 'dark' | 'system';
