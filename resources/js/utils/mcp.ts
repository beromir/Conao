import { Model } from '@/enums';

export interface McpReferenceable {
    id: number;
    type: Model;
    title: string;
    taskListId?: number | null;
}

export function mcpReference(item: McpReferenceable): string {
    const title = JSON.stringify(item.title.trim());

    switch (item.type) {
        case Model.Task:
            return `Conao task ${title} (task_id: ${item.id})`;
        case Model.TaskList:
            return `Conao list ${title} (task_list_id: ${item.id})`;
        case Model.TaskListGroup:
            return item.taskListId
                ? `Conao group ${title} (task_list_group_id: ${item.id}, task_list_id: ${item.taskListId})`
                : `Conao group ${title} (task_list_group_id: ${item.id})`;
    }
}

export async function copyText(text: string): Promise<boolean> {
    if (navigator.clipboard) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Fall through: the async API is missing or blocked on non-HTTPS origins.
        }
    }

    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.append(textarea);
    textarea.select();

    try {
        return document.execCommand('copy');
    } catch {
        return false;
    } finally {
        textarea.remove();
    }
}
