import { getContext, setContext } from 'svelte';

const key = Symbol('field');

export function setFieldId(id: () => string): void {
    setContext(key, id);
}

export function getFieldId(): (() => string) | undefined {
    return getContext<(() => string) | undefined>(key);
}
